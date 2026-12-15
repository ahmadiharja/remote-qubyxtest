<?php

namespace App\Services\Operations;

use App\Models\Workstation;
use App\Support\PerfectLumStagingControls;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/** Full-definition inheritance for native workstation settings. */
final class NativePolicyResolver
{
    private ?array $warmAssignments = null;
    private ?array $warmManagedDefaults = null;
    private array $warmFacilityIds = [];

    public function invalidate(): void
    {
        $this->warmAssignments = null;
        $this->warmManagedDefaults = null;
        $this->warmFacilityIds = [];
    }

    public function warm(Collection $workstations): void
    {
        $facilityIds = $workstations->map(fn ($station) => $station->workgroup?->facility_id)->filter()->unique()->all();
        $this->warmAssignments = [];
        $this->warmManagedDefaults = $this->managedDefaults();
        $this->warmFacilityIds = array_map('intval', $facilityIds);
        if (!$facilityIds) return;
        $rows = DB::table('operations_policy_assignments as a')
            ->join('operations_policies as p', function ($join) {
                $join->on('p.id', '=', 'a.policy_id')->on('p.kind', '=', 'a.kind')
                    ->where(fn ($q) => $q->whereNull('p.facility_id')->orWhereColumn('p.facility_id', 'a.facility_id'));
            })
            ->join('operations_policy_revisions as r', function ($join) {
                $join->on('r.policy_id', '=', 'p.id')->on('r.version', '=', 'p.current_version');
            })
            ->whereIn('a.facility_id', $facilityIds)->whereIn('a.kind', NativePolicyMapper::KINDS)
            ->where('a.clinical_use', '*')->where('p.native_mode', 1)->whereNull('p.archived_at')
            ->get(['a.facility_id', 'a.id as assignment_id', 'a.kind', 'a.scope_type', 'a.scope_id',
                'p.id as policy_id', 'p.name as policy_name', 'p.current_version as version', 'r.definition',
                'a.updated_at as assignment_updated_at']);
        foreach ($rows as $row) $this->warmAssignments[$row->facility_id][$row->kind][] = $row;
    }

    public function effectiveForWorkstation(Workstation $workstation, string $kind, bool $skipDirect = false): ?array
    {
        abort_unless(in_array($kind, NativePolicyMapper::KINDS, true), 422);
        $workstation->loadMissing('workgroup.facility');
        $group = $workstation->workgroup;
        $facility = $group?->facility;
        if (!$group || !$facility || $workstation->deleted_at || $group->deleted_at || $facility->deleted_at) return null;
        if (!app(FacilityQualityMode::class)->policy((int)$facility->id)) return null;
        $cutoff = PerfectLumStagingControls::cutoff($workstation);
        $scope = ['facility' => (int) $facility->id, 'workgroup' => (int) $group->id, 'workstation' => (int) $workstation->id];
        foreach (['workstation', 'workgroup', 'facility'] as $level) {
            if ($skipDirect && $level === 'workstation') continue;
            if ($this->warmAssignments !== null && in_array((int) $facility->id, $this->warmFacilityIds, true)) {
                $row = collect($this->warmAssignments[$facility->id][$kind] ?? [])->first(fn ($candidate) =>
                    $candidate->scope_type === $level && (int) $candidate->scope_id === $scope[$level]
                    && ($cutoff === null || ($candidate->assignment_updated_at !== null
                        && $candidate->assignment_updated_at >= $cutoff)));
            } else {
                $row = DB::table('operations_policy_assignments as a')
                ->join('operations_policies as p', function ($join) {
                    $join->on('p.id', '=', 'a.policy_id')->on('p.kind', '=', 'a.kind')
                        ->where(fn ($q) => $q->whereNull('p.facility_id')->orWhereColumn('p.facility_id', 'a.facility_id'));
                })
                ->join('operations_policy_revisions as r', function ($join) {
                    $join->on('r.policy_id', '=', 'p.id')->on('r.version', '=', 'p.current_version');
                })
                ->where('a.facility_id', $facility->id)->where('a.kind', $kind)
                ->where('a.scope_type', $level)->where('a.scope_id', $scope[$level])
                ->where('a.clinical_use', '*')->whereNull('p.archived_at')->where('p.native_mode', 1)
                ->when($cutoff !== null, fn ($query) => $query->where('a.updated_at', '>=', $cutoff))
                ->select('a.id as assignment_id', 'a.scope_type', 'a.scope_id', 'p.id as policy_id', 'p.name as policy_name',
                    'p.current_version as version', 'r.definition')->first();
            }
            if (!$row) continue;
            $definition = json_decode($row->definition, true);
            if (($definition['schema'] ?? null) !== NativePolicyMapper::SCHEMA) continue;
            return [
                'policy_id' => (int) $row->policy_id, 'policy_name' => $row->policy_name,
                'version' => (int) $row->version, 'assignment_id' => (int) $row->assignment_id,
                'scope_type' => $row->scope_type, 'scope_id' => (int) $row->scope_id,
                'inherited' => $level !== 'workstation', 'managed_default' => false, 'definition' => $definition,
            ];
        }
        // Newly admitted test stations must receive an explicit staging assignment.
        if ($cutoff !== null) return null;
        $default = $this->warmManagedDefaults !== null
            ? ($this->warmManagedDefaults[$kind] ?? null)
            : ($this->managedDefaults($kind)[$kind] ?? null);
        if (!$default) return null;
        $definition = json_decode($default->definition, true);
        if (($definition['schema'] ?? null) !== NativePolicyMapper::SCHEMA) return null;
        return [
            'policy_id' => (int) $default->policy_id, 'policy_name' => $default->policy_name,
            'version' => (int) $default->version, 'assignment_id' => null,
            'scope_type' => 'managed_default', 'scope_id' => null,
            'inherited' => true, 'managed_default' => true, 'definition' => $definition,
        ];
    }

    private function managedDefaults(?string $kind = null): array
    {
        return DB::table('operations_policies as p')
            ->join('operations_policy_revisions as r', function ($join) {
                $join->on('r.policy_id', '=', 'p.id')->on('r.version', '=', 'p.current_version');
            })
            ->whereNull('p.facility_id')->where('p.native_mode', 1)->where('p.managed_default', 1)
            ->whereNull('p.archived_at')->where('p.current_version', '>', 0)
            ->when($kind, fn ($query) => $query->where('p.kind', $kind))
            ->get(['p.kind', 'p.id as policy_id', 'p.name as policy_name', 'p.current_version as version', 'r.definition'])
            ->keyBy('kind')->all();
    }
}
