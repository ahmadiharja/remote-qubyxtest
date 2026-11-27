<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\OperationsDisplayUse;
use App\Models\OperationsPolicy;
use App\Models\OperationsPolicyAssignment;
use App\Models\OperationsPolicyRevision;
use App\Services\Operations\EventRecorder;
use App\Services\Operations\PolicyResolver;
use App\Services\Operations\ScopeAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PolicyController extends Controller
{
    public function __construct(private readonly PolicyResolver $resolver, private readonly EventRecorder $events)
    {
    }

    public function index(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $facilityId = $request->filled('facility_id') ? (int) $scope->requireFacility($request->query('facility_id'))->id : null;
        $policies = OperationsPolicy::query()
            ->whereIn('facility_id', $scope->facilities()->select('id'))
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->when($request->filled('kind'), fn ($q) => $q->where('kind', $request->query('kind')))
            ->withCount('assignments')->orderBy('name')->paginate(25)->withQueryString();
        $selected = $request->filled('policy_id')
            ? OperationsPolicy::query()->whereIn('facility_id', $scope->facilities()->select('id'))->with(['revisions' => fn ($q) => $q->orderByDesc('version'), 'assignments'])->findOrFail($request->query('policy_id'))
            : null;
        $displays = $scope->displays($facilityId)->with('workstation.workgroup.facility')->orderBy('id')->limit(500)->get();
        $uses = OperationsDisplayUse::query()->whereIn('display_id', $displays->pluck('id'))->pluck('clinical_use', 'display_id');
        $preview = null;
        if ($selected && $request->filled('preview_scope_type') && $request->filled('preview_scope_id')) {
            $target = $this->target($scope, $selected, $request->query('preview_scope_type'), $request->query('preview_scope_id'));
            $use = (string) $request->query('preview_use', '*');
            abort_unless($use === '*' || in_array($use, PolicyResolver::USES, true), 422);
            $candidates = $scope->displays((int) $selected->facility_id)->with('workstation.workgroup.facility')->cursor();
            $affected = collect();
            foreach ($candidates as $display) {
                $ids = [
                    'facility' => $display->workstation?->workgroup?->facility_id,
                    'workgroup' => $display->workstation?->workgroup_id,
                    'workstation' => $display->workstation_id,
                    'display' => $display->id,
                ];
                if ((int) ($ids[$target['type']] ?? 0) !== $target['id'] || ($use !== '*' && $this->resolver->clinicalUse($display) !== $use)) {
                    continue;
                }
                $current = $this->resolver->effectiveForDisplay($display, $selected->kind);
                $rank = ['facility' => 1, 'workgroup' => 2, 'workstation' => 3, 'display' => 4];
                $candidateRank = $rank[$target['type']] * 2 + ($use === '*' ? 0 : 1);
                $currentRank = $current ? $rank[$current['scope_type']] * 2 + ($current['assignment_use'] === '*' ? 0 : 1) : 0;
                if ($candidateRank >= $currentRank && (!$current || (int) $current['policy_id'] !== (int) $selected->id || $current['scope_type'] !== $target['type'] || (int) $current['scope_id'] !== $target['id'] || $current['assignment_use'] !== $use)) {
                    $affected->push($display);
                }
            }
            $preview = ['count' => $affected->count(), 'sample' => $affected->take(12), 'scope_type' => $target['type'], 'scope_id' => $target['id'], 'use' => $use];
        }

        return view('operations.policies', [
            'title' => 'Policies', 'activeMenu' => 'Policies', 'canWrite' => $scope->canWrite(),
            'facilities' => $scope->facilities()->orderBy('name')->get(),
            'workgroups' => $scope->workgroups($facilityId)->orderBy('id')->get(),
            'workstations' => $scope->workstations($facilityId)->orderBy('id')->get(),
            'displays' => $displays, 'displayUses' => $uses, 'policies' => $policies,
            'selectedPolicy' => $selected, 'preview' => $preview, 'filterFacilityId' => $facilityId,
            'resolver' => $this->resolver,
        ]);
    }

    public function create(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $data = $request->validate([
            'facility_id' => ['required', 'integer'], 'kind' => ['required', Rule::in(PolicyResolver::KINDS)],
            'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $facility = $scope->requireFacility($data['facility_id']);
        $definition = $this->definitionFromRequest($request, $data['kind']);

        $policy = DB::transaction(function () use ($data, $facility, $scope, $definition) {
            $policy = OperationsPolicy::create([
                'facility_id' => $facility->id, 'kind' => $data['kind'], 'name' => $data['name'],
                'description' => $data['description'] ?? null, 'current_version' => 1,
                'created_by' => $scope->user()->id,
            ]);
            OperationsPolicyRevision::create([
                'policy_id' => $policy->id, 'version' => 1, 'definition' => $definition,
                'created_by' => $scope->user()->id, 'created_at' => now(),
            ]);
            $this->events->record((int) $facility->id, (int) $scope->user()->id, 'web', 'policy.created', 'policy', (int) $policy->id, 'Policy created', ['policy_id' => (int) $policy->id, 'policy_version' => 1, 'policy_kind' => $data['kind']]);
            return $policy;
        });

        return redirect()->route('operations.policies', ['policy_id' => $policy->id])->with('status', 'Policy created. Assign it to a scope to make it effective.');
    }

    public function revision(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $policy = $this->policy($scope, $id);
        abort_if($policy->archived_at, 422, 'Archived policies cannot be edited.');
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:2000']]);
        $definition = $this->definitionFromRequest($request, $policy->kind);
        $this->addRevision($policy, $definition, $data, $scope);

        return redirect()->route('operations.policies', ['policy_id' => $id])->with('status', 'New policy revision saved. Connected agents must acknowledge the new desired state.');
    }

    public function duplicate(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $source = $this->policy($scope, $id);
        $definition = $source->revisions()->where('version', $source->current_version)->firstOrFail()->definition;
        $copy = DB::transaction(function () use ($scope, $source, $definition) {
            $copy = OperationsPolicy::create([
                'facility_id' => $source->facility_id, 'kind' => $source->kind, 'name' => mb_substr($source->name.' copy', 0, 120),
                'description' => $source->description, 'current_version' => 1, 'created_by' => $scope->user()->id,
            ]);
            OperationsPolicyRevision::create(['policy_id' => $copy->id, 'version' => 1, 'definition' => $definition, 'created_by' => $scope->user()->id, 'created_at' => now()]);
            $this->events->record((int) $copy->facility_id, (int) $scope->user()->id, 'web', 'policy.duplicated', 'policy', (int) $copy->id, 'Policy duplicated', ['policy_id' => (int) $copy->id, 'policy_version' => 1]);
            return $copy;
        });

        return redirect()->route('operations.policies', ['policy_id' => $copy->id])->with('status', 'Policy duplicated. The copy has no assignments.');
    }

    public function restore(Request $request, int $id, int $version)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $policy = $this->policy($scope, $id);
        abort_if($policy->archived_at, 422, 'Archived policies cannot be restored.');
        $definition = $policy->revisions()->where('version', $version)->firstOrFail()->definition;
        $this->addRevision($policy, $definition, ['name' => $policy->name, 'description' => $policy->description], $scope);

        return back()->with('status', 'Earlier definition restored as a new revision.');
    }

    public function archive(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $policy = $this->policy($scope, $id);
        DB::transaction(function () use ($policy, $scope) {
            $locked = OperationsPolicy::query()->lockForUpdate()->findOrFail($policy->id);
            $locked->update(['archived_at' => now()]);
            $this->events->record((int) $locked->facility_id, (int) $scope->user()->id, 'web', 'policy.archived', 'policy', (int) $locked->id, 'Policy archived', ['policy_id' => (int) $locked->id]);
        });

        return back()->with('status', 'Policy archived. Its assignments no longer resolve.');
    }

    public function assign(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $policy = $this->policy($scope, $id);
        abort_if($policy->archived_at, 422, 'Archived policies cannot be assigned.');
        $data = $request->validate([
            'scope_type' => ['required', Rule::in(PolicyResolver::SCOPES)],
            'scope_id' => ['required', 'integer', 'min:1'],
            'clinical_use' => ['required', Rule::in(array_merge(['*'], PolicyResolver::USES))],
            'confirm_impact' => ['accepted'],
        ]);
        $target = $this->target($scope, $policy, $data['scope_type'], $data['scope_id']);
        DB::transaction(function () use ($scope, $policy, $target, $data) {
            $locked = OperationsPolicy::query()->lockForUpdate()->findOrFail($policy->id);
            abort_if($locked->archived_at, 422, 'Archived policies cannot be assigned.');
            $row = OperationsPolicyAssignment::query()->updateOrCreate([
                'facility_id' => $policy->facility_id, 'kind' => $policy->kind,
                'scope_type' => $target['type'], 'scope_id' => $target['id'], 'clinical_use' => $data['clinical_use'],
            ], ['policy_id' => $policy->id, 'created_by' => $scope->user()->id]);
            $this->events->record((int) $policy->facility_id, (int) $scope->user()->id, 'web', 'policy.assigned', 'assignment', (int) $row->id, 'Policy assignment saved', [
                'policy_id' => (int) $policy->id, 'assignment_id' => (int) $row->id, 'scope_type' => $target['type'], 'policy_kind' => $policy->kind,
            ]);
        });

        return redirect()->route('operations.policies', ['policy_id' => $id])->with('status', 'Assignment saved. Check effective policy on the affected displays.');
    }

    public function unassign(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $row = OperationsPolicyAssignment::query()->whereIn('facility_id', $scope->facilities()->select('id'))->findOrFail($id);
        DB::transaction(function () use ($row, $scope) {
            $this->events->record((int) $row->facility_id, (int) $scope->user()->id, 'web', 'policy.unassigned', 'assignment', (int) $row->id, 'Policy assignment removed', [
                'policy_id' => (int) $row->policy_id, 'assignment_id' => (int) $row->id,
            ]);
            $row->delete();
        });

        return back()->with('status', 'Assignment removed.');
    }

    public function setDisplayUse(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $data = $request->validate([
            'display_id' => ['required', 'integer', 'min:1'],
            'clinical_use' => ['required', Rule::in(PolicyResolver::USES)],
            'confirm_nonclinical' => ['accepted_if:clinical_use,nonclinical'],
        ]);
        $display = $scope->requireDisplay($data['display_id']);
        $facilityId = (int) $display->workstation->workgroup->facility_id;
        DB::transaction(function () use ($display, $facilityId, $scope, $data) {
            OperationsDisplayUse::query()->updateOrCreate(['display_id' => $display->id], [
                'facility_id' => $facilityId, 'clinical_use' => $data['clinical_use'], 'selected_by' => $scope->user()->id,
            ]);
            $this->events->record($facilityId, (int) $scope->user()->id, 'web', 'display.use_changed', 'display', (int) $display->id, 'Display clinical use selected', ['display_id' => (int) $display->id]);
        });

        return back()->with('status', 'Display use saved. Effective policies and desired agent state will update.');
    }

    private function policy(ScopeAccess $scope, int $id): OperationsPolicy
    {
        return OperationsPolicy::query()->whereIn('facility_id', $scope->facilities()->select('id'))->findOrFail($id);
    }

    private function target(ScopeAccess $scope, OperationsPolicy $policy, string $type, int|string $id): array
    {
        $facilityId = (int) $policy->facility_id;
        $model = match ($type) {
            'facility' => $scope->requireFacility($id),
            'workgroup' => $scope->requireWorkgroup($id, $facilityId),
            'workstation' => $scope->requireWorkstation($id, $facilityId),
            'display' => $scope->requireDisplay($id, $facilityId),
            default => abort(422, 'Invalid scope type.'),
        };
        abort_unless($type !== 'facility' || (int) $model->id === $facilityId, 422);

        return ['type' => $type, 'id' => (int) $model->id];
    }

    private function definitionFromRequest(Request $request, string $kind): array
    {
        $input = match ($kind) {
            'qa' => ['tests' => $request->input('tests', [])],
            'calibration' => $request->only(['target_luminance_cd_m2', 'target_white_kelvin', 'interval_days', 'sensor']),
            'ambient' => $request->only(['maximum_lux', 'interval_days', 'sensor']),
        };

        return $this->resolver->validateDefinition($kind, $input);
    }

    private function addRevision(OperationsPolicy $policy, array $definition, array $data, ScopeAccess $scope): void
    {
        DB::transaction(function () use ($policy, $definition, $data, $scope) {
            $locked = OperationsPolicy::query()->lockForUpdate()->findOrFail($policy->id);
            abort_if($locked->archived_at, 422, 'Archived policies cannot be revised.');
            $version = (int) $locked->current_version + 1;
            OperationsPolicyRevision::create([
                'policy_id' => $locked->id, 'version' => $version, 'definition' => $definition,
                'created_by' => $scope->user()->id, 'created_at' => now(),
            ]);
            $locked->update(['name' => $data['name'], 'description' => $data['description'] ?? null, 'current_version' => $version]);
            $this->events->record((int) $locked->facility_id, (int) $scope->user()->id, 'web', 'policy.revised', 'policy', (int) $locked->id, 'Policy revision saved', ['policy_id' => (int) $locked->id, 'policy_version' => $version]);
        });
    }
}
