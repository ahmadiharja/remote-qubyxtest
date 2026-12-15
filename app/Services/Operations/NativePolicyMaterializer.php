<?php

namespace App\Services\Operations;

use App\Models\Workstation;
use App\Support\IntegrationSafety;
use App\Support\PerfectLumStagingControls;
use Illuminate\Support\Facades\DB;

/** Coordinates native workstation preference ownership with the legacy sync channel. */
final class NativePolicyMaterializer
{
    private const QA_SCHEDULING_MARKERS = ['UsedRegulationForLastScheduling', 'UsedClassificationForLastScheduling'];
    private const QA_RESPONSE_KEYS = ['UsedRegulation', 'UsedClassification', 'bodyRegion', 'AutoDailyTests'];
    private const BOOLEAN_KEYS = ['AutoDailyTests', 'AdjustGamut', 'CreateICCICMProfile',
        'SetWhiteLevel', 'SetBlackLevel', 'AdjustColorTemperature'];
    private const DECIMAL_KEYS = ['Gamma', 'WhiteLevel', 'BlackLevel', 'WhiteLevel_u', 'BlackLevel_u', 'ColorTemperature', 'ColorX', 'ColorY'];
    private const LEGACY_DIN_RECEIVER_BUILDS = ['2267', '4.1.27.b2610270_feature_auto-update'];

    public function __construct(private readonly NativePolicyResolver $resolver, private readonly NativePolicyMapper $mapper,
        private readonly NativeCalibrationScheduleService $schedules)
    {
    }

    public function reconcileWorkstation(int $workstationId, string $reason = 'policy_change'): void
    {
        // Mutations must not reuse a preview/status resolver snapshot.
        $this->resolver->invalidate();
        DB::transaction(function () use ($workstationId, $reason) {
            $workstation = Workstation::query()->whereKey($workstationId)->lockForUpdate()->first();
            if (!$workstation) return;
            $workstation->load('workgroup.facility');
            if (!$workstation->workgroup || !$workstation->workgroup->facility || $workstation->deleted_at
                || $workstation->workgroup->deleted_at || $workstation->workgroup->facility->deleted_at) return;
            $modes=app(FacilityQualityMode::class);
            if (!$modes->policy((int)$workstation->workgroup->facility_id)) { $modes->pauseLocked($workstation); return; }
            foreach (NativePolicyMapper::KINDS as $kind) {
                $this->reconcileKind($workstation, $kind, $reason);
            }
            $this->schedules->reconcileLocked($workstation);
        }, 3);
    }

    public function reconcileFacility(int $facilityId, string $reason = 'policy_change'): void
    {
        $ids = DB::table('workstations as w')->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
            ->join('facilities as f', 'f.id', '=', 'g.facility_id')
            ->where('g.facility_id', $facilityId)->whereNull('w.deleted_at')->whereNull('g.deleted_at')->whereNull('f.deleted_at')
            ->orderBy('w.id')->pluck('w.id');
        foreach ($ids as $id) $this->reconcileWorkstation((int) $id, $reason);
    }

    /** Explicit operator override of a changed managed value, limited to the effective policy and kind. */
    public function reapplyWorkstation(int $workstationId, string $kind, int $policyId, int $version): void
    {
        DB::transaction(function () use ($workstationId, $kind, $policyId, $version) {
            $station = Workstation::query()->whereKey($workstationId)->lockForUpdate()->firstOrFail();
            $station->load('workgroup.facility');
            abort_unless($station->workgroup && $station->workgroup->facility && !$station->deleted_at
                && !$station->workgroup->deleted_at && !$station->workgroup->facility->deleted_at, 404);
            $effective = $this->resolver->effectiveForWorkstation($station, $kind);
            abort_unless(app(FacilityQualityMode::class)->policy((int)$station->workgroup->facility_id),409,'Policies are inactive in Classic mode.');
            abort_unless($effective && $effective['policy_id'] === $policyId && $effective['version'] === $version,
                409, 'Effective policy changed. Review the target before reapplying.');
            if ($kind === 'calibration') $this->schedules->reapplyLocked($station);
            $this->reconcileKind($station, $kind, 'operator_reapply', true);
            $this->schedules->reconcileLocked($station);
        }, 3);
    }

    /** These observed builds receive and echo the legacy DIN token. Persist
     * the public catalog value so aliases cannot become settings conflicts. */
    public function canonicalIncomingPreferences(int $workstationId, array $incoming): array
    {
        if (($incoming['UsedRegulation'] ?? null) === 'E DIN 6868-157'
            && $this->usesLegacyDinReceiver($workstationId, $incoming)) {
            $incoming['UsedRegulation'] = 'DIN 6868-157';
        }
        return $incoming;
    }

    private function usesLegacyDinReceiver(int $workstationId, array $incoming): bool
    {
        $version = $incoming['appversion'] ?? DB::table('workstation_preferences')
            ->where('workstation_id', $workstationId)->where('name', 'appversion')->value('value');
        return in_array($version, self::LEGACY_DIN_RECEIVER_BUILDS, true);
    }

    /** Call while the same workstation row is locked by PREFERENCES, before server-wins suppression. */
    public function observeIncoming(int $workstationId, array $incoming): array
    {
        $station=Workstation::with('workgroup')->find($workstationId);
        if ($station && !app(FacilityQualityMode::class)->policy((int)$station->workgroup->facility_id)) return ['managed'=>[], 'matched'=>[]];
        $cutoff = $station ? PerfectLumStagingControls::cutoff($station) : null;
        $owned = DB::table('operations_native_keys')->where('workstation_id', $workstationId)
            ->when($cutoff, fn ($query) => $query->whereIn('kind', DB::table('operations_native_targets')
                ->where('workstation_id', $workstationId)->where('created_at', '>=', $cutoff)->select('kind')))
            ->get()->keyBy('name');
        $regulation = $owned['UsedRegulation'] ?? null;
        $reportedRegulation = $incoming['UsedRegulation'] ?? ($regulation?->observed_at ? $regulation->observed_value : null);
        $qaRegulationMatches = $regulation && $reportedRegulation !== null
            && $this->sameValue('UsedRegulation', (string) $reportedRegulation, (string) $regulation->owned_value);
        if ($regulation && array_key_exists('UsedRegulation', $incoming) && !$qaRegulationMatches) {
            // A class observed under another regulation cannot acknowledge this bundle.
            DB::table('operations_native_keys')->where('workstation_id', $workstationId)->where('kind', 'qa')
                ->update(['observed_value' => null, 'observed_at' => null]);
        }
        $matched = [];
        foreach ($owned as $name => $key) {
            if ($key->kind === 'qa' && $name !== 'UsedRegulation' && !$qaRegulationMatches) continue;
            if (!array_key_exists($name, $incoming)) continue;
            $reported = is_bool($incoming[$name]) ? ($incoming[$name] ? 'true' : 'false') : (string) $incoming[$name];
            $pref = DB::table('workstation_preferences')->where('workstation_id', $workstationId)->where('name', $name)->first();
            if ($this->sameValue($name, $reported, (string) $key->owned_value)
                && $pref && $this->sameValue($name, (string) $pref->value, (string) $key->owned_value)) {
                DB::table('operations_native_keys')->where('id', $key->id)->update(['observed_value' => $reported, 'observed_at' => now(), 'updated_at' => now()]);
                $matched[$name] = true;
            } elseif ($pref && (int) $pref->sync === 1) {
                DB::table('operations_native_targets')->where('workstation_id', $workstationId)->where('kind', $key->kind)
                    ->update(['state' => 'conflict', 'reason' => 'Client reported a different value for '.$name, 'updated_at' => now()]);
            }
        }
        $this->updateMatchedTargets($workstationId, $cutoff);
        $station = Workstation::query()->with('workgroup.facility')->find($workstationId);
        if ($station) $this->schedules->reconcileLocked($station);
        return ['managed' => $owned->keys()->all(), 'matched' => $matched];
    }

    /** Send related QA values together. Incoming observations still acknowledge each owned value. */
    public function outboundPreferences(int $workstationId, \Illuminate\Support\Collection $pending, array $incoming,
        ?\Illuminate\Support\Collection $eligible = null, array $blocked = []): \Illuminate\Support\Collection
    {
        $cutoff = IntegrationSafety::permitsWorkstation($workstationId) ? null : IntegrationSafety::perfectLumSyncOpenedAt();
        $target = DB::table('operations_native_targets')->where('workstation_id', $workstationId)->where('kind', 'qa')
            ->when($cutoff, fn ($query) => $query->where('created_at', '>=', $cutoff))->first();
        if ($cutoff && !$target) return $pending;
        $keys = DB::table('operations_native_keys')->where('workstation_id', $workstationId)->where('kind', 'qa')->get()->keyBy('name');
        if (!isset($keys['UsedRegulation'])) return $pending;
        $isQa = static fn ($pref) => in_array($pref->name, self::QA_RESPONSE_KEYS, true);
        if (!$pending->contains($isQa)) return $pending;
        $other = $pending->reject($isQa)->values();
        if (array_intersect(self::QA_RESPONSE_KEYS, $blocked) || in_array($target?->state, ['blocked', 'conflict'], true)) return $other;

        // Include previously confirmed companions when only part of the bundle is pending.
        // The controller already excluded conflicts and rows outside the workstation cutoff.
        $rows = ($eligible ?? $pending)->filter($isQa)->groupBy('name');
        $regulation = (string) $keys['UsedRegulation']->owned_value;
        $bundle = collect();
        foreach (self::QA_RESPONSE_KEYS as $name) {
            $candidates = $rows->get($name, collect());
            if ($candidates->count() > 1) return $other;
            $row = $candidates->first();
            if (!isset($keys[$name]) && $name === 'bodyRegion') {
                // An unset DIN region must not override the client's current region.
                if ($row) $bundle->push($row);
                elseif ($regulation !== 'DIN 6868-157') $bundle->push((object) ['id' => null, 'name' => $name, 'value' => '']);
                continue;
            }
            if (!isset($keys[$name]) || !$row || !$this->sameValue($name, (string) $row->value, (string) $keys[$name]->owned_value)) {
                return $other;
            }
            $bundle->push($row);
        }
        // These builds advertise the canonical DIN name, but their receivers check
        // a legacy regulation list. Keep ownership/catalog values canonical.
        $legacyDinReceiver = $regulation === 'DIN 6868-157' && $this->usesLegacyDinReceiver($workstationId, $incoming);
        return $other->concat($bundle->map(function ($pref) use ($legacyDinReceiver) {
            if ($legacyDinReceiver && $pref->name === 'UsedRegulation') {
                $pref = clone $pref;
                $pref->value = 'E DIN 6868-157';
            }
            return $pref;
        }));
    }

    /** Called under the workstation lock after the outbound response values are selected. */
    public function markSent(int $workstationId, array $names): void
    {
        if (!$names) return;
        $cutoff = IntegrationSafety::permitsWorkstation($workstationId) ? null : IntegrationSafety::perfectLumSyncOpenedAt();
        $kinds = DB::table('operations_native_keys')->where('workstation_id', $workstationId)->whereIn('name', $names)
            ->distinct()->pluck('kind');
        foreach ($kinds as $kind) {
            DB::table('operations_native_targets')->where('workstation_id', $workstationId)->where('kind', $kind)
                ->whereIn('state', ['queued', 'sent'])
                ->when($cutoff, fn ($query) => $query->where('created_at', '>=', $cutoff))
                ->update(['state' => 'sent', 'sent_at' => now(), 'updated_at' => now()]);
        }
        $this->updateMatchedTargets($workstationId, $cutoff);
    }

    private function reconcileKind(Workstation $workstation, string $kind, string $reason, bool $force = false): void
    {
        $effective = $this->resolver->effectiveForWorkstation($workstation, $kind);
        $facilityId = (int) $workstation->workgroup->facility_id;
        $existingTarget = DB::table('operations_native_targets')->where('workstation_id', $workstation->id)->where('kind', $kind)->first();
        $cutoff = PerfectLumStagingControls::cutoff($workstation);
        if ($cutoff && $existingTarget && (string) $existingTarget->created_at < $cutoff) return;
        if (!$effective) {
            if ($existingTarget) $this->release($workstation, $kind, $existingTarget);
            return;
        }
        $mapping = $this->mapper->forWorkstation($workstation, $kind, $effective['definition']);
        if (!$mapping['ok']) {
            // Catalogs may disappear after a prior revision was queued. Do not
            // dispatch that stale bundle while the new target is blocked.
            $staleKeys = DB::table('operations_native_keys')->where('workstation_id', $workstation->id)
                ->where('kind', $kind)->get();
            foreach ($staleKeys as $key) {
                $pref = DB::table('workstation_preferences')->where('workstation_id', $workstation->id)
                    ->where('name', $key->name)->first();
                if ($pref && (int) $pref->sync === 0 && $this->sameValue($key->name, (string) $pref->value, (string) $key->owned_value)) {
                    DB::table('workstation_preferences')->where('id', $pref->id)->update(['sync' => 1, 'updated_at' => now()]);
                }
            }
            $this->saveTarget($workstation->id, $kind, $facilityId, $effective, null, 'blocked', $mapping['reason']);
            return;
        }
        $bundle = $mapping['bundle'];
        $hash = hash('sha256', json_encode([$effective['policy_id'], $effective['version'], $bundle], JSON_UNESCAPED_SLASHES));
        $owned = DB::table('operations_native_keys')->where('workstation_id', $workstation->id)->where('kind', $kind)->get()->keyBy('name');
        $names = array_unique(array_merge(array_keys($bundle), $owned->keys()->all()));
        $prefRows = DB::table('workstation_preferences')->where('workstation_id', $workstation->id)->whereIn('name', $names)
            ->orderBy('id')->get()->groupBy('name');
        foreach ($prefRows as $name => $rows) {
            if ($rows->count() > 1) {
                $this->saveTarget($workstation->id, $kind, $facilityId, $effective, $hash, 'blocked', 'Duplicate native preference rows for '.$name);
                return;
            }
        }
        foreach ($owned as $name => $key) {
            $row = $prefRows[$name][0] ?? null;
            if ($kind === 'qa' && in_array($name, self::QA_SCHEDULING_MARKERS, true)) continue;
            if (!$force && (!$row || !$this->sameValue($name, (string) $row->value, (string) $key->owned_value))) {
                $this->saveTarget($workstation->id, $kind, $facilityId, $effective, $hash, 'conflict', 'A manual or client edit changed '.$name);
                return;
            }
        }
        if (!$force && $existingTarget && $existingTarget->desired_hash === $hash && !in_array($existingTarget->state, ['blocked', 'conflict'], true)) return;
        // A revision can change only labels or the schedule. Reusing the same
        // complete native bundle must not replay preference callbacks on the PC
        // or erase real observations that its delta upload will not repeat.
        $sameBundle = !$force && $existingTarget
            && !in_array($existingTarget->state, ['blocked', 'conflict'], true)
            && $owned->count() === count($bundle)
            && collect($bundle)->every(function ($value, $name) use ($owned, $prefRows): bool {
                $key = $owned[$name] ?? null;
                $row = $prefRows[$name][0] ?? null;
                return $key && $row
                    && $this->sameValue($name, (string) $key->owned_value, (string) $value)
                    && $this->sameValue($name, (string) $row->value, (string) $value);
            });
        if ($sameBundle) {
            $matching = $owned->isNotEmpty() && $owned->every(fn ($key) => $key->observed_at
                && $this->sameValue($key->name, (string) $key->observed_value, (string) $key->owned_value));
            $this->saveTarget($workstation->id, $kind, $facilityId, $effective, $hash,
                $matching ? 'matching' : ($existingTarget->state === 'sent' ? 'sent' : 'queued'),
                'Native settings unchanged; previous client observations retained');
            DB::table('operations_native_targets')->where('workstation_id', $workstation->id)->where('kind', $kind)
                ->update(['sent_at' => $existingTarget->sent_at,
                    'observed_at' => $matching ? ($existingTarget->observed_at ?? $owned->max('observed_at')) : null]);
            return;
        }
        foreach ($owned as $name => $key) {
            if (!array_key_exists($name, $bundle)) $this->restoreOrReleaseKey($key, $prefRows[$name][0] ?? null);
        }
        foreach ($bundle as $name => $value) {
            $value = (string) $value;
            $row = $prefRows[$name][0] ?? null;
            $old = $owned[$name] ?? null;
            if (!$row) {
                DB::table('workstation_preferences')->insert([
                    'workstation_id' => $workstation->id, 'name' => $name, 'value' => $value,
                    'sync' => 0, 'created_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                DB::table('workstation_preferences')->where('id', $row->id)->update(['value' => $value, 'sync' => 0, 'updated_at' => now()]);
            }
            DB::table('operations_native_keys')->updateOrInsert(['workstation_id' => $workstation->id, 'name' => $name], [
                'kind' => $kind, 'baseline_exists' => $old ? $old->baseline_exists : (bool) $row,
                'baseline_value' => $old ? $old->baseline_value : ($row?->value),
                'owned_value' => $value, 'observed_value' => null, 'observed_at' => null,
                'updated_at' => now(), 'created_at' => $old?->created_at ?? now(),
            ]);
        }
        $this->saveTarget($workstation->id, $kind, $facilityId, $effective, $hash, 'queued', 'Native settings queued after '.$reason);
    }

    private function release(Workstation $workstation, string $kind, object $target): void
    {
        if ($target->policy_id === null) return;
        if ($kind === 'qa') {
            // Ending management retains the latest settings and native QA evidence.
            // Cancel only unsent values still owned by this assignment.
            foreach (DB::table('operations_native_keys')->where('workstation_id',$workstation->id)->where('kind',$kind)->get() as $key) {
                DB::table('workstation_preferences')->where('workstation_id',$workstation->id)->where('name',$key->name)
                    ->where('value',$key->owned_value)->where('sync',0)->update(['sync'=>1,'updated_at'=>now()]);
            }
            DB::table('operations_native_keys')->where('workstation_id',$workstation->id)->where('kind',$kind)->delete();
            DB::table('operations_native_targets')->where('id',$target->id)->update(['policy_id'=>null,'policy_version'=>null,
                'assignment_id'=>null,'desired_hash'=>null,'state'=>'released','reason'=>'QA management removed; current settings retained.',
                'updated_at'=>now()]);
            return;
        }

        if ($target->policy_id === null) return; // A pending baseline restoration must keep its observations.
        $keys = DB::table('operations_native_keys')->where('workstation_id', $workstation->id)->where('kind', $kind)->get();
        $conflicts = [];
        $noBaseline = [];
        $restored = [];
        foreach ($keys as $key) {
            $rows = DB::table('workstation_preferences')->where('workstation_id', $workstation->id)->where('name', $key->name)->get();
            if ($rows->count() !== 1 || !$this->sameValue($key->name, (string) $rows[0]->value, (string) $key->owned_value)) {
                $conflicts[] = $key->name;
                // The operator/client now owns this value. The bridge must stop
                // suppressing its normal legacy synchronization after detach.
                DB::table('operations_native_keys')->where('id', $key->id)->delete();
                continue;
            }
            if (!$key->baseline_exists) {
                $noBaseline[] = $key->name;
                if (!$target->sent_at && (int) $rows[0]->sync === 0) {
                    DB::table('workstation_preferences')->where('id', $rows[0]->id)->delete();
                } else {
                    // No delete command exists in the native protocol. Stop a stale
                    // dirty row from dispatching after this assignment is gone.
                    DB::table('workstation_preferences')->where('id', $rows[0]->id)->update(['sync' => 1, 'updated_at' => now()]);
                }
                DB::table('operations_native_keys')->where('id', $key->id)->delete();
                continue;
            }
            $baseline = (string) $key->baseline_value;
            DB::table('workstation_preferences')->where('id', $rows[0]->id)->update(['value' => $baseline, 'sync' => 0, 'updated_at' => now()]);
            DB::table('operations_native_keys')->where('id', $key->id)->update([
                'owned_value' => $baseline, 'observed_value' => null, 'observed_at' => null, 'updated_at' => now(),
            ]);
            $restored[] = $key->name;
        }
        $state = $restored ? 'restore_queued' : ($conflicts ? 'conflict' : 'released');
        $reason = $conflicts ? 'Manual/client changes preserved for '.implode(', ', $conflicts)
            : ($noBaseline ? 'No previous value to restore for '.implode(', ', $noBaseline) : 'Previous values restored or no owned values');
        DB::table('operations_native_targets')->where('id', $target->id)->update([
            'policy_id' => null, 'policy_version' => null, 'assignment_id' => null, 'desired_hash' => null,
            'state' => $state, 'reason' => mb_substr($reason, 0, 240), 'observed_at' => null, 'updated_at' => now(),
        ]);
    }

    private function restoreOrReleaseKey(object $key, ?object $pref): void
    {
        if (!$pref) return;
        if (in_array($key->name, self::QA_SCHEDULING_MARKERS, true)) {
            // Remove ownership introduced by older bridge versions without
            // claiming that a QA suite was generated, or restoring a stale marker.
            if ((int) $pref->sync === 0 && (string) $pref->value === (string) $key->owned_value) {
                DB::table('workstation_preferences')->where('id', $pref->id)->update(['sync' => 1, 'updated_at' => now()]);
            }
        } elseif ($key->baseline_exists) {
            DB::table('workstation_preferences')->where('id', $pref->id)->update(['value' => $key->baseline_value, 'sync' => 0, 'updated_at' => now()]);
        }
        DB::table('operations_native_keys')->where('id', $key->id)->delete();
    }

    private function saveTarget(int $workstationId, string $kind, int $facilityId, array $effective, ?string $hash, string $state, string $reason): void
    {
        DB::table('operations_native_targets')->updateOrInsert(['workstation_id' => $workstationId, 'kind' => $kind], [
            'facility_id' => $facilityId, 'policy_id' => $effective['policy_id'], 'policy_version' => $effective['version'],
            'assignment_id' => $effective['assignment_id'] ?? null, 'desired_hash' => $hash, 'state' => $state,
            'reason' => mb_substr($reason, 0, 240), 'sent_at' => null, 'observed_at' => null, 'updated_at' => now(),
            'created_at' => DB::table('operations_native_targets')->where('workstation_id', $workstationId)->where('kind', $kind)->value('created_at') ?? now(),
        ]);
    }

    private function updateMatchedTargets(int $workstationId, ?string $cutoff = null): void
    {
        foreach (NativePolicyMapper::KINDS as $kind) {
            $target = DB::table('operations_native_targets')->where('workstation_id', $workstationId)->where('kind', $kind)->first();
            if (!$target || ($cutoff && (string) $target->created_at < $cutoff)
                || !in_array($target->state, ['queued', 'sent', 'restore_queued'], true)) continue;
            $keys = DB::table('operations_native_keys')->where('workstation_id', $workstationId)->where('kind', $kind)->get();
            if ($keys->isNotEmpty() && $keys->every(fn ($key) => $key->observed_at && $this->sameValue($key->name, (string) $key->observed_value, (string) $key->owned_value))) {
                DB::table('operations_native_targets')->where('id', $target->id)->update([
                    'state' => $target->state === 'restore_queued' ? 'released' : 'matching',
                    'reason' => $target->state === 'restore_queued'
                        ? ($target->reason && str_contains($target->reason, 'preserved') ? $target->reason.'; previous values reported' : 'Previous values reported by client')
                        : 'Client reported matching native settings',
                    'observed_at' => now(), 'updated_at' => now(),
                ]);
                if ($target->state === 'restore_queued') {
                    DB::table('operations_native_keys')->where('workstation_id', $workstationId)->where('kind', $kind)->delete();
                }
            }
        }
    }

    public function sameValue(string $name, string $a, string $b): bool
    {
        if (in_array($name, self::BOOLEAN_KEYS, true)) {
            $bool = static function (string $value): ?bool {
                return match (strtolower(trim($value))) {
                    '1', 'true', 'yes', 'on' => true,
                    '0', 'false', 'no', 'off' => false,
                    default => null,
                };
            };
            $left = $bool($a);
            $right = $bool($b);
            return $left !== null && $right !== null && $left === $right;
        }
        if (in_array($name, self::DECIMAL_KEYS, true) && is_numeric($a) && is_numeric($b)) {
            return (float) $a === (float) $b;
        }
        return $a === $b;
    }
}
