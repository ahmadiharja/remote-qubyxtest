<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\Workstation;
use App\Support\PerfectLumStagingControls;
use Illuminate\Support\Facades\DB;

/** Operator-only resolution. Release the override without replaying baselines or claiming an acknowledgement. */
final class RetainClientCalibration
{
    public function __construct(
        private readonly NativePolicyResolver $resolver,
        private readonly NativePolicyMapper $mapper,
        private readonly NativePolicyMaterializer $materializer,
        private readonly NativeDisplayProgram $programs,
        private readonly EventRecorder $events,
    ) {}

    public function preview(int $workstationId, int $facilityId): array
    {
        return DB::transaction(fn () => $this->inspect($workstationId, $facilityId));
    }

    public function apply(int $workstationId, int $facilityId, string $token): void
    {
        DB::transaction(function () use ($workstationId, $facilityId, $token) {
            $plan = $this->inspect($workstationId, $facilityId);
            abort_unless(hash_equals($plan['token'], $token), 409, 'The preview changed. Review the current settings again.');

            $removed = DB::table('operations_policy_assignments')->where('id', $plan['assignment_id'])
                ->where('facility_id', $facilityId)->where('scope_type', 'workstation')->where('scope_id', $workstationId)
                ->where('policy_id', $plan['policy_id'])->where('kind', 'calibration')->delete();
            abort_unless($removed === 1, 409, 'The direct assignment changed.');
            DB::table('operations_native_keys')->where('workstation_id', $workstationId)->where('kind', 'calibration')->delete();
            DB::table('operations_native_targets')->where('id', $plan['target_id'])->update([
                'policy_id' => null, 'policy_version' => null, 'assignment_id' => null, 'desired_hash' => null,
                'state' => 'released', 'reason' => 'Operator retained client calibration and removed the workstation override.',
                'sent_at' => null, 'observed_at' => null, 'updated_at' => now(),
            ]);
            $this->resolver->invalidate();
            $this->events->record($facilityId, null, 'cli', 'policy.client_calibration_retained',
                'workstation', $workstationId, 'Direct calibration override removed. Client settings retained.', [
                    'workstation_id' => $workstationId, 'policy_id' => $plan['policy_id'],
                    'assignment_id' => $plan['assignment_id'], 'policy_version' => $plan['version'],
                    'policy_kind' => 'calibration', 'scope_type' => 'workstation',
                ]);
        }, 3);
    }

    private function inspect(int $workstationId, int $facilityId): array
    {
        DB::table('facilities')->where('id', $facilityId)->lockForUpdate()->first();
        $station = Workstation::with('workgroup.facility')->whereKey($workstationId)->lockForUpdate()->first();
        abort_unless($station && (int) $station->workgroup?->facility_id === $facilityId
            && strcasecmp(trim((string) $station->app), 'PerfectLum') === 0
            && PerfectLumStagingControls::permits($station), 409, 'Check the facility and PerfectLum workstation.');
        $connected = $station->getRawOriginal('last_connected');
        abort_unless($connected && $connected >= now('UTC')->subMinutes(15)->toDateTimeString()
            && $connected <= now('UTC')->addMinute()->toDateTimeString(), 409, 'Sync the workstation first.');

        $target = DB::table('operations_native_targets')->where('workstation_id', $workstationId)
            ->where('facility_id', $facilityId)->where('kind', 'calibration')->lockForUpdate()->first();
        $cutoff = PerfectLumStagingControls::cutoff($station);
        abort_unless($target && $target->state === 'conflict' && (!$cutoff || $target->created_at >= $cutoff),
            409, 'No current calibration conflict.');
        DB::table('operations_policy_assignments')->where('id', $target->assignment_id)->lockForUpdate()->first();
        DB::table('operations_policies')->where('id', $target->policy_id)->lockForUpdate()->first();
        $this->resolver->invalidate();
        $policy = $this->resolver->effectiveForWorkstation($station, 'calibration');
        abort_unless($policy && $policy['scope_type'] === 'workstation'
            && $policy['assignment_id'] === (int) $target->assignment_id
            && $policy['policy_id'] === (int) $target->policy_id && $policy['version'] === (int) $target->policy_version,
            409, 'A current direct workstation assignment is required.');
        abort_if($this->resolver->effectiveForWorkstation($station, 'calibration', skipDirect: true) !== null,
            409, 'An inherited calibration policy would replace this override.');

        $this->guardSchedules($station, $policy['definition']);
        $mapping = $this->mapper->forWorkstation($station, 'calibration', $policy['definition']);
        $keys = DB::table('operations_native_keys')->where('workstation_id', $workstationId)
            ->where('kind', 'calibration')->orderBy('name')->lockForUpdate()->get();
        $owned = $keys->pluck('owned_value', 'name')->all();
        ksort($owned);
        abort_unless($mapping['ok'] && $owned && count($owned) === $keys->count()
            && $owned === $mapping['bundle'], 409, 'The managed calibration settings are incomplete or stale.');
        $prefs = DB::table('workstation_preferences')->where('workstation_id', $workstationId)
            ->whereIn('name', array_keys($owned))->orderBy('name')->lockForUpdate()->get();
        $values = $prefs->pluck('value', 'name')->all();
        abort_unless($prefs->count() === count($owned) && !array_diff_key($owned, $values)
            && $prefs->every(fn ($p) => (int) $p->sync === 1 && $p->value !== null), 409,
            'Sync pending, missing or duplicate calibration settings before proceeding.');
        $changes = [];
        foreach ($owned as $name => $value) {
            if (!$this->materializer->sameValue($name, $value, (string) $values[$name])) {
                $changes[$name] = ['managed' => $value, 'retained' => $values[$name]];
            }
        }
        abort_unless($changes, 409, 'No synced calibration difference to retain.');

        $plan = [
            'facility_id' => $facilityId, 'workstation_id' => $workstationId, 'target_id' => (int) $target->id,
            'assignment_id' => $policy['assignment_id'], 'policy_id' => $policy['policy_id'], 'version' => $policy['version'],
            'changes' => $changes,
        ];
        $plan['token'] = hash('sha256', json_encode([$plan, $target->desired_hash, $owned, $values], JSON_THROW_ON_ERROR));
        return $plan;
    }

    private function guardSchedules(Workstation $station, array $definition): void
    {
        abort_if(($definition['schedule']['type'] ?? 'none') !== 'none'
            || DB::table('operations_native_schedule_targets')->where('workstation_id', $station->id)
                ->whereNotIn('state', ['released', 'removal_unconfirmed'])->exists(),
            409, 'Review managed calibration schedules before releasing this override.');

        // The next native sync may resume blocked program rules, even on another display.
        $displays = Display::with('workstation.workgroup.facility')->where('workstation_id', $station->id)->get();
        abort_if(DB::table('operations_native_program_targets as p')->join('tasks as t', 't.id', '=', 'p.task_id')
            ->whereIn('p.display_id', $displays->modelKeys())->whereNotIn('p.state', ['released', 'removal_unconfirmed'])
            ->where('t.deleted', 0)->where(fn ($q) => $q->where('t.lastrun', 0)->orWhere('t.nextrun', '>', 0)
                ->orWhereNull('t.lastrun')->orWhereNull('t.nextrun'))->exists(),
            409, 'Review outstanding program tasks before releasing this override.');
        foreach ($displays as $display) {
            foreach (array_keys(NativeDisplayProgram::KINDS) as $kind) {
                $program = $this->programs->effective($display, null, $kind);
                if (!$program) continue;
                foreach ($this->programs->rules($program) as $rule) {
                    abort_if($rule['frequency'] !== 'once' || $this->programs->start($display, $rule)->isFuture(),
                        409, 'Review future or recurring display programs before releasing this override.');
                }
            }
        }
    }
}
