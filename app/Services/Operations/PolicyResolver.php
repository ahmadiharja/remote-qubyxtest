<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\OperationsDisplayUse;
use App\Models\OperationsPolicyAssignment;
use App\Models\OperationsPolicyRevision;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/** Selects the whole policy at the closest scope; exact display use wins at that scope. */
final class PolicyResolver
{
    public const KINDS = ['qa', 'calibration', 'ambient'];
    public const USES = ['general_radiology', 'mammography', 'dental', 'pathology', 'nonclinical', 'unassigned'];
    public const SCOPES = ['facility', 'workgroup', 'workstation', 'display'];
    private ?array $warmUses = null;
    private ?array $warmAssignments = null;

    public function warm(Collection $displays): void
    {
        $ids = $displays->pluck('id')->all();
        $facilityIds = $displays->map(fn ($display) => $display->workstation?->workgroup?->facility_id)->filter()->unique()->all();
        $this->warmUses = $ids ? OperationsDisplayUse::query()->whereIn('display_id', $ids)->get(['display_id', 'facility_id', 'clinical_use'])
            ->mapWithKeys(fn ($row) => [$row->display_id => ['facility_id' => (int) $row->facility_id, 'clinical_use' => $row->clinical_use]])->all() : [];
        $this->warmAssignments = [];
        if (!$facilityIds) {
            return;
        }
        $rows = DB::table('operations_policy_assignments as a')
            ->join('operations_policies as p', function ($join) {
                $join->on('p.id', '=', 'a.policy_id')->on('p.facility_id', '=', 'a.facility_id')->on('p.kind', '=', 'a.kind');
            })
            ->join('operations_policy_revisions as r', function ($join) {
                $join->on('r.policy_id', '=', 'p.id')->on('r.version', '=', 'p.current_version');
            })
            ->whereIn('a.facility_id', $facilityIds)->whereNull('p.archived_at')->where('p.native_mode', 0)
            ->select('a.*', 'p.name as policy_name', 'p.current_version', 'r.definition')->get();
        foreach ($rows as $row) {
            $this->warmAssignments[$row->facility_id][$row->kind][] = $row;
        }
    }

    public function clinicalUse(Display $display): string
    {
        $facilityId = $display->workstation?->workgroup?->facility_id;
        if ($this->warmUses !== null && $facilityId) {
            $row = $this->warmUses[$display->id] ?? null;
            return $row && $row['facility_id'] === (int) $facilityId ? $row['clinical_use'] : 'unassigned';
        }
        return $facilityId
            ? (OperationsDisplayUse::query()->where('display_id', $display->id)->where('facility_id', $facilityId)->value('clinical_use') ?? 'unassigned')
            : 'unassigned';
    }

    public function effectiveForDisplay(Display $display, string $kind): ?array
    {
        if (!in_array($kind, self::KINDS, true)) {
            throw new \InvalidArgumentException('Unsupported policy kind.');
        }

        $display->loadMissing('workstation.workgroup.facility');
        $workstation = $display->workstation;
        $group = $workstation?->workgroup;
        $facility = $group?->facility;
        if (!$workstation || !$group || !$facility || $workstation->deleted_at || $group->deleted_at || $display->deleted_at || $display->is_deleted) {
            return null;
        }

        $use = $this->clinicalUse($display);
        if ($kind === 'qa' && $use === 'nonclinical') {
            return null;
        }
        $scopeIds = [
            'facility' => (int) $facility->id,
            'workgroup' => (int) $group->id,
            'workstation' => (int) $workstation->id,
            'display' => (int) $display->id,
        ];

        if ($this->warmAssignments !== null) {
            $assignments = null;
            $bestRank = 0;
            $ranks = ['facility' => 1, 'workgroup' => 2, 'workstation' => 3, 'display' => 4];
            foreach ($this->warmAssignments[$facility->id][$kind] ?? [] as $row) {
                if (($scopeIds[$row->scope_type] ?? null) !== (int) $row->scope_id || !in_array($row->clinical_use, ['*', $use], true)) {
                    continue;
                }
                $rank = ($ranks[$row->scope_type] ?? 0) * 2 + ($row->clinical_use === '*' ? 0 : 1);
                if ($rank > $bestRank) {
                    $bestRank = $rank;
                    $assignments = $row;
                }
            }
            $revisionDefinition = $assignments ? json_decode($assignments->definition, true) : null;
        } else {
        $assignments = OperationsPolicyAssignment::query()
            ->join('operations_policies as policy', 'policy.id', '=', 'operations_policy_assignments.policy_id')
            ->where('operations_policy_assignments.facility_id', $facility->id)
            ->where('operations_policy_assignments.kind', $kind)
            ->where('policy.facility_id', $facility->id)
            ->where('policy.kind', $kind)
            ->whereNull('policy.archived_at')
            ->where('policy.native_mode', 0)
            ->whereIn('operations_policy_assignments.clinical_use', ['*', $use])
            ->where(function ($query) use ($scopeIds) {
                foreach ($scopeIds as $type => $id) {
                    $query->orWhere(fn ($q) => $q->where('operations_policy_assignments.scope_type', $type)->where('operations_policy_assignments.scope_id', $id));
                }
            })
            ->orderByRaw("CASE operations_policy_assignments.scope_type WHEN 'display' THEN 4 WHEN 'workstation' THEN 3 WHEN 'workgroup' THEN 2 ELSE 1 END DESC")
            ->orderByRaw("CASE WHEN operations_policy_assignments.clinical_use = '*' THEN 0 ELSE 1 END DESC")
            ->select('operations_policy_assignments.*', 'policy.name as policy_name', 'policy.current_version')
            ->first();
        $revisionDefinition = null;
        }

        if (!$assignments) {
            return null;
        }

        if ($revisionDefinition === null) {
            $revision = OperationsPolicyRevision::query()
                ->where('policy_id', $assignments->policy_id)
                ->where('version', $assignments->current_version)
                ->first();
            $revisionDefinition = $revision?->definition;
        }
        if (!$revisionDefinition) {
            return null;
        }

        return [
            'policy_id' => (int) $assignments->policy_id,
            'policy_name' => $assignments->policy_name,
            'version' => (int) $assignments->current_version,
            'definition' => $revisionDefinition,
            'assignment_id' => (int) $assignments->id,
            'scope_type' => $assignments->scope_type,
            'scope_id' => (int) $assignments->scope_id,
            'clinical_use' => $use,
            'assignment_use' => $assignments->clinical_use,
            'inherited' => $assignments->scope_type !== 'display',
        ];
    }

    /** Accept only bounded declarative parameters; no expressions or client payloads. */
    public function validateDefinition(string $kind, array $definition): array
    {
        if (!in_array($kind, self::KINDS, true)) {
            throw ValidationException::withMessages(['kind' => 'Choose a supported policy kind.']);
        }

        if ($kind === 'qa') {
            $validated = Validator::make($definition, [
                'tests' => ['required', 'array', 'min:1', 'max:16'],
                'tests.*.key' => ['required', 'string', 'alpha_dash:ascii', 'max:64'],
                'tests.*.name' => ['required', 'string', 'max:120'],
                'tests.*.interval_days' => ['required', 'integer', 'between:1,3650'],
                'tests.*.sensor' => ['required', 'in:internal,external,either'],
                'tests.*.minimum' => ['nullable', 'numeric', 'between:-1000000,1000000'],
                'tests.*.maximum' => ['nullable', 'numeric', 'between:-1000000,1000000'],
                'tests.*.unit' => ['nullable', 'string', 'max:24', 'regex:/\A[a-zA-Z0-9%°\/_ -]*\z/u'],
            ])->validate();
            $keys = array_column($validated['tests'], 'key');
            if (count($keys) !== count(array_unique($keys))) {
                throw ValidationException::withMessages(['definition' => 'QA test keys must be unique.']);
            }
            foreach ($validated['tests'] as $test) {
                if (isset($test['minimum'], $test['maximum']) && $test['minimum'] > $test['maximum']) {
                    throw ValidationException::withMessages(['definition' => 'A QA minimum exceeds its maximum.']);
                }
            }

            return ['tests' => array_map(fn (array $test) => [
                'key' => $test['key'], 'name' => $test['name'], 'interval_days' => (int) $test['interval_days'],
                'sensor' => $test['sensor'], 'minimum' => isset($test['minimum']) ? (float) $test['minimum'] : null,
                'maximum' => isset($test['maximum']) ? (float) $test['maximum'] : null,
                'unit' => $test['unit'] ?? null,
            ], $validated['tests'])];
        }

        if ($kind === 'calibration') {
            $data = Validator::make($definition, [
                'target_luminance_cd_m2' => ['required', 'numeric', 'between:1,10000'],
                'target_white_kelvin' => ['required', 'integer', 'between:1000,12000'],
                'interval_days' => ['required', 'integer', 'between:1,3650'],
                'sensor' => ['required', 'in:internal,external,either'],
            ])->validate();

            return [
                'target_luminance_cd_m2' => (float) $data['target_luminance_cd_m2'],
                'target_white_kelvin' => (int) $data['target_white_kelvin'],
                'interval_days' => (int) $data['interval_days'],
                'sensor' => $data['sensor'],
            ];
        }

        $data = Validator::make($definition, [
            'maximum_lux' => ['required', 'numeric', 'between:0,100000'],
            'interval_days' => ['required', 'integer', 'between:1,3650'],
            'sensor' => ['required', 'in:internal,external,either'],
        ])->validate();

        return ['maximum_lux' => (float) $data['maximum_lux'], 'interval_days' => (int) $data['interval_days'], 'sensor' => $data['sensor']];
    }
}
