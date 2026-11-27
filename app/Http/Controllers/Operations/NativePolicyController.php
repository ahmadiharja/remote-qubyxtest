<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\OperationsPolicy;
use App\Models\OperationsPolicyAssignment;
use App\Models\OperationsPolicyRevision;
use App\Models\Workstation;
use App\Services\Operations\EventRecorder;
use App\Services\Operations\NativePolicyMapper;
use App\Services\Operations\NativePolicyMaterializer;
use App\Services\Operations\NativePolicyResolver;
use App\Services\Operations\ScopeAccess;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

final class NativePolicyController extends Controller
{
    public function __construct(
        private readonly NativePolicyMapper $mapper,
        private readonly NativePolicyResolver $resolver,
        private readonly NativePolicyMaterializer $materializer,
        private readonly EventRecorder $events,
    ) {
    }

    public function index(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $facilityId = $request->filled('facility_id') ? (int) $scope->requireFacility($request->query('facility_id'))->id : null;
        $requestedKind = $request->query('kind');
        abort_if($requestedKind !== null && !in_array($requestedKind, NativePolicyMapper::KINDS, true), 422);
        $selected = $request->filled('policy_id')
            ? $this->visiblePolicies($scope)
                ->when($facilityId, fn ($q) => $q->where(fn ($q) => $q->whereNull('facility_id')->orWhere('facility_id', $facilityId)))
                ->with(['revisions' => fn ($q) => $q->orderByDesc('version'),
                    'assignments' => fn ($q) => $q->whereIn('facility_id', $scope->facilities()->select('id'))
                        ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))])
                ->findOrFail($request->query('policy_id'))
            : null;
        abort_if($selected && $requestedKind && $selected->kind !== $requestedKind, 404);
        $kind = $requestedKind ?? $selected?->kind;
        $queryText = $request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? '';
        $policies = $this->visiblePolicies($scope)
            ->when($facilityId, fn ($q) => $q->where(fn ($q) => $q->whereNull('facility_id')->orWhere('facility_id', $facilityId)))
            ->when($kind, fn ($q) => $q->where('kind', $kind))
            ->when($queryText !== '', fn ($q) => $q->where('name', 'like', '%'.$queryText.'%'))
            ->withCount(['assignments' => fn ($q) => $q->whereIn('facility_id', $scope->facilities()->select('id'))
                ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))])
            ->orderBy('name')->paginate(30)->withQueryString();
        $nativeDefinition = $selected && $selected->native_mode && $selected->current_version > 0
            ? $selected->revisions->firstWhere('version', $selected->current_version)?->definition : null;
        $showTree = !$scope->isSuper() || $facilityId !== null;
        $workstations = $showTree
            ? $scope->workstations($facilityId)->with('workgroup.facility')->orderBy('name')->get()
            : collect();
        $editorWorkstations = $selected
            ? ($showTree
                ? $workstations->filter(fn ($station) => $selected->facility_id === null
                    || (int) $station->workgroup?->facility_id === (int) $selected->facility_id)
                : ($selected->facility_id !== null
                    ? $scope->workstations((int) $selected->facility_id)->with('workgroup')->orderBy('name')->get()
                    : $scope->workstations()->with('workgroup.facility')->orderBy('name')->limit(100)->get()))
            : collect();
        $targetStates = [];
        if ($workstations->isNotEmpty()) {
            foreach (DB::table('operations_native_targets as t')
                ->join('workstations as w', 'w.id', '=', 't.workstation_id')
                ->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
                ->whereColumn('t.facility_id', 'g.facility_id')
                ->whereIn('t.workstation_id', $workstations->pluck('id'))
                ->get(['t.*']) as $row) {
                $targetStates[$row->workstation_id][$row->kind] = (array) $row;
            }
        }
        $treeAssignments = $showTree ? DB::table('operations_policy_assignments as a')
            ->join('operations_policies as p', fn ($join) => $join->on('p.id', '=', 'a.policy_id')
                ->on('p.kind', '=', 'a.kind')
                ->where(fn ($q) => $q->whereNull('p.facility_id')->orWhereColumn('p.facility_id', 'a.facility_id')))
            ->where('p.native_mode', 1)->whereNull('p.archived_at')->where('p.current_version', '>', 0)
            ->whereIn('a.facility_id', $scope->facilities()->select('id'))
            ->when($facilityId, fn ($q) => $q->where('a.facility_id', $facilityId))
            ->where('a.clinical_use', '*')
            ->get(['a.id', 'a.facility_id', 'a.policy_id', 'a.kind', 'a.scope_type', 'a.scope_id', 'p.name as policy_name', 'p.current_version as policy_version'])
            : collect();
        $referenceWorkstationId = $request->filled('reference_workstation_id')
            ? (int) $scope->requireWorkstation($request->query('reference_workstation_id'),
                $selected && $selected->facility_id !== null ? (int) $selected->facility_id : null)->id : null;
        $referenceStation = $referenceWorkstationId
            ? ($workstations->firstWhere('id', $referenceWorkstationId)
                ?? $scope->requireWorkstation($referenceWorkstationId,
                    $selected && $selected->facility_id !== null ? (int) $selected->facility_id : null))
            : null;
        if ($selected && $selected->facility_id === null && $referenceStation
            && !$editorWorkstations->contains('id', $referenceStation->id)) {
            $editorWorkstations->push($referenceStation);
        }
        $catalogs = $referenceStation ? $this->mapper->catalogs($referenceStation) : [];
        $qaTasks = collect();
        $qaStepCatalogs = [];
        $calibrationScheduleTargets = collect();
        if ($selected && $selected->native_mode && $selected->kind === 'qa' && $selected->current_version > 0) {
            $authorizedIds = $scope->workstations($selected->facility_id ?? $facilityId)->pluck('workstations.id');
            $stationIds = DB::table('operations_native_targets as t')
                ->join('workstations as w', 'w.id', '=', 't.workstation_id')
                ->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
                ->whereColumn('t.facility_id', 'g.facility_id')
                ->when($facilityId, fn ($q) => $q->where('t.facility_id', $facilityId))
                ->where('t.kind', 'qa')->where('t.policy_id', $selected->id)
                ->whereIn('t.workstation_id', $authorizedIds)->pluck('t.workstation_id');
            if ($stationIds->isNotEmpty()) {
                $qaTasks = DB::table('qa_tasks as q')->join('displays as d', 'd.id', '=', 'q.display_id')
                    ->join('workstations as w', 'w.id', '=', 'd.workstation_id')
                    ->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
                    ->join('facilities as f', 'f.id', '=', 'g.facility_id')
                    ->whereIn('w.id', $stationIds)->whereNull('q.deleted_at')->where('q.deleted', 0)
                    ->whereNull('d.deleted_at')->where('d.is_deleted', 0)->whereNull('w.deleted_at')
                    ->whereNull('g.deleted_at')->whereNull('f.deleted_at')
                    ->orderBy('w.name')->orderBy('d.id')->orderBy('q.name')->limit(100)
                    ->get(['q.id', 'q.display_id', 'q.name', 'q.taskKey', 'q.freq', 'q.nextdate', 'q.sync',
                        'q.stepsIds', 'w.id as workstation_id', 'w.name as workstation_name',
                        'd.model as display_model', 'f.timezone as facility_timezone']);
                foreach (DB::table('workstation_preferences')->whereIn('workstation_id', $stationIds)
                    ->where('name', 'QA_steps_catalog')->get(['workstation_id', 'value']) as $row) {
                    $decoded = json_decode((string) $row->value, true);
                    $steps = $decoded['steps'] ?? [];
                    $qaStepCatalogs[(int) $row->workstation_id] = [
                        'received_at' => is_string($decoded['received_at'] ?? null) ? $decoded['received_at'] : null,
                        'count' => is_array($steps) ? count($steps) : 0,
                    ];
                }
            }
        }
        if ($selected && $selected->native_mode && $selected->kind === 'calibration') {
            $authorizedIds = $scope->workstations($selected->facility_id ?? $facilityId)->pluck('workstations.id');
            if ($authorizedIds->isNotEmpty()) {
                $calibrationScheduleTargets = DB::table('operations_native_schedule_targets as s')
                    ->join('workstations as w', 'w.id', '=', 's.workstation_id')
                    ->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
                    ->leftJoin('displays as d', function ($join) {
                        $join->on('d.id', '=', 's.display_id')->on('d.workstation_id', '=', 'w.id');
                    })
                    ->leftJoin('tasks as t', 't.id', '=', 's.task_id')
                    ->whereColumn('s.facility_id', 'g.facility_id')->where('s.policy_id', $selected->id)
                    ->whereIn('s.workstation_id', $authorizedIds)
                    ->orderBy('w.name')->orderBy('s.display_id')->limit(100)
                    ->get(['s.workstation_id', 's.display_id', 's.policy_version', 's.state', 's.reason',
                        's.task_id', 's.sent_at', 's.updated_at', 'w.name as workstation_name',
                        'd.model as display_model', 't.nextrun', 't.startdate', 't.starttime', 't.status as task_status']);
            }
        }

        $managedDefaults = OperationsPolicy::query()->where('native_mode', 1)->where('managed_default', 1)
            ->whereNull('facility_id')->whereNull('archived_at')->where('current_version', '>', 0)
            ->get()->keyBy('kind');
        // Fetch only the published revision of presets already authorized above.
        $libraryIds = $policies->pluck('id')->merge($managedDefaults->pluck('id'));
        if ($selected) $libraryIds->push($selected->id);
        $libraryDefinitions = OperationsPolicyRevision::query()
            ->join('operations_policies as p', 'p.id', '=', 'operations_policy_revisions.policy_id')
            ->whereIn('p.id', $libraryIds->unique())
            ->whereColumn('operations_policy_revisions.version', 'p.current_version')
            ->get(['operations_policy_revisions.*'])->keyBy('policy_id')
            ->map(fn ($revision) => $revision->definition);

        return view('operations.policies', [
            'title' => 'Policies', 'activeMenu' => 'Policies', 'canWrite' => $scope->canWrite(), 'isSuper' => $scope->isSuper(),
            'facilities' => $scope->facilities()->orderBy('name')->get(),
            'workgroups' => $showTree ? $scope->workgroups($facilityId)->orderBy('name')->get() : collect(),
            'workstations' => $workstations, 'editorWorkstations' => $editorWorkstations, 'policies' => $policies,
            'selectedPolicy' => $selected, 'nativeDefinition' => $nativeDefinition,
            'managedDefaults' => $managedDefaults, 'libraryDefinitions' => $libraryDefinitions,
            'canEditSelectedPolicy' => $selected ? ($scope->canWrite() && ($selected->facility_id !== null || $scope->isSuper())) : false,
            'canEditSelected' => $selected ? ($scope->canWrite() && ($selected->facility_id !== null || $scope->isSuper())) : false,
            'targetStates' => $targetStates, 'treeAssignments' => $treeAssignments,
            'catalogs' => $catalogs, 'referenceWorkstationId' => $referenceWorkstationId,
            'qaTasks' => $qaTasks, 'qaStepCatalogs' => $qaStepCatalogs,
            'calibrationScheduleTargets' => $calibrationScheduleTargets,
            'filterFacilityId' => $facilityId,
            'legacyPolicies' => OperationsPolicy::query()->where('native_mode', 0)
                ->whereIn('facility_id', $scope->facilities()->select('id'))
                ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
                ->orderBy('name')->limit(40)->get(),
        ]);
    }

    public function catalog(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $data = $request->validate(['workstation_id' => ['required', 'integer', 'min:1']]);
        $station = $scope->requireWorkstation($data['workstation_id']);
        $names = ['CalibrationPresents', 'CalibrationType', 'Gamma', 'gamut_name', 'AdjustGamut',
            'CreateICCICMProfile', 'SetWhiteLevel', 'WhiteLevel', 'SetBlackLevel', 'BlackLevel',
            'AdjustColorTemperature', 'ColorTemperatureAdjustment', 'ColorTemperature', 'ColorX', 'ColorY',
            'UsedRegulation', 'UsedClassification', 'UsedRegulationForLastScheduling',
            'UsedClassificationForLastScheduling', 'bodyRegion', 'AutoDailyTests'];
        return response()->json([
            'workstation_id' => (int) $station->id,
            'catalogs' => $this->mapper->catalogs($station),
            'current' => DB::table('workstation_preferences')->where('workstation_id', $station->id)
                ->whereIn('name', $names)->orderBy('id')->get(['name', 'value'])->unique('name')->pluck('value', 'name'),
        ]);
    }

    public function referenceWorkstations(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $data = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $query = $scope->workstations()->with('workgroup.facility');
        $search = trim($data['q'] ?? '');
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('workstations.name', 'like', '%'.$search.'%')
                ->orWhereHas('workgroup', fn ($g) => $g->where('name', 'like', '%'.$search.'%'))
                ->orWhereHas('workgroup.facility', fn ($f) => $f->where('name', 'like', '%'.$search.'%')));
        }
        $stations = $query->orderBy('workstations.name')->limit(30)->get();

        return response()->json(['workstations' => $stations->map(fn ($station) => [
            'id' => (int) $station->id,
            'name' => $station->name,
            'facility_id' => (int) $station->workgroup->facility_id,
            'facility_name' => $station->workgroup->facility->name,
            'workgroup_name' => $station->workgroup->name,
        ])->values()]);
    }

    public function create(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $legacyDraft = !$request->has('settings');
        $data = $request->validate([
            'facility_id' => ['bail', Rule::prohibitedIf($request->boolean('managed_default')), $legacyDraft ? 'required' : 'nullable', 'integer', 'min:1'],
            'kind' => ['required', Rule::in(NativePolicyMapper::KINDS)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'settings' => [$legacyDraft ? 'prohibited' : 'required', 'array'],
            'managed_default' => ['nullable', 'boolean'],
            'schedule' => ['nullable', 'array'],
            'reference_workstation_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $managed = (bool) ($data['managed_default'] ?? false);
        if ($managed && (!$scope->isSuper() || $legacyDraft)) {
            throw ValidationException::withMessages(['managed_default' => 'Only a super admin can create a ready managed default.']);
        }
        if (isset($data['reference_workstation_id'])) {
            $scope->requireWorkstation($data['reference_workstation_id']);
        }
        // The submitted owner is always checked against persisted account scope.
        // Omitting it preserves shared presets for super admins and own-Facility
        // presets for admins. Managed defaults must remain global.
        $facility = isset($data['facility_id'])
            ? $scope->requireFacility($data['facility_id'])
            : ($scope->isSuper() ? null : $scope->requireFacility((int) $scope->user()->facility_id));
        $definition = $legacyDraft ? null : $this->mapper->validateDefinition($data['kind'], $data['settings'], $data['schedule'] ?? []);
        try {
            $policy = DB::transaction(function () use ($scope, $facility, $data, $definition, $managed) {
                if ($facility) DB::table('facilities')->where('id', $facility->id)->lockForUpdate()->first();
                $policy = OperationsPolicy::create([
                    'facility_id' => $facility?->id, 'kind' => $data['kind'], 'name' => $data['name'],
                    'description' => $data['description'] ?? null, 'native_mode' => 1, 'managed_default' => $managed,
                    'current_version' => $definition ? 1 : 0,
                    'created_by' => $scope->user()->id,
                ]);
                if ($definition) {
                    OperationsPolicyRevision::create(['policy_id' => $policy->id, 'version' => 1,
                        'definition' => $definition, 'created_by' => $scope->user()->id, 'created_at' => now()]);
                }
                $facilityIds = $managed ? $this->lockAllFacilityWorkstations() : [];
                $this->events->record($facility?->id, (int) $scope->user()->id, 'web', 'policy.created', 'policy', (int) $policy->id,
                    $definition ? 'Native policy created' : 'Native policy draft created',
                    ['policy_id' => (int) $policy->id, 'policy_version' => $definition ? 1 : 0, 'policy_kind' => $policy->kind]);
                foreach ($facilityIds as $facilityId) $this->materializer->reconcileFacility($facilityId, 'managed_default_create');
                return $policy;
            }, 3);
        } catch (QueryException $error) {
            if ($managed && in_array($error->getCode(), ['23000', '23505', '19'], true)
                && (str_contains($error->getMessage(), 'operations_one_active_managed_kind')
                    || str_contains($error->getMessage(), 'active_managed_kind'))) {
                throw ValidationException::withMessages(['managed_default' => 'An active managed default already exists for this kind.']);
            }
            throw $error;
        }
        return redirect()->route('operations.policies', ['kind' => $policy->kind, 'policy_id' => $policy->id,
            'facility_id' => $policy->facility_id,
            'reference_workstation_id' => $data['reference_workstation_id'] ?? null])
            ->with('status', $managed ? 'Managed default published for every Facility. Individual workstations may be blocked until compatible.'
                : ($definition ? 'Policy saved and ready to attach.' : 'Draft created. Add native settings before attaching it.'));
    }

    public function revision(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $policy = $this->editablePolicy($scope, $id);
        abort_if($policy->archived_at, 422, 'Archived policies cannot be edited.');
        $data = $request->validate([
            'expected_version' => ['required', 'integer', 'min:0'],
            'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:2000'],
            'settings' => ['required', 'array'], 'schedule' => ['nullable', 'array'],
        ]);
        $definition = $this->mapper->validateDefinition($policy->kind, $data['settings'], $data['schedule'] ?? []);
        DB::transaction(function () use ($scope, $policy, $data, $definition) {
            [$locked, $facilityIds] = $this->lockPolicyAndAffectedFacilities($policy);
            abort_if($locked->archived_at, 422);
            abort_unless((int) $locked->current_version === (int) $data['expected_version'], 409, 'Policy changed. Reload the draft before saving.');
            $version = (int) $locked->current_version + 1;
            OperationsPolicyRevision::create(['policy_id' => $policy->id, 'version' => $version,
                'definition' => $definition, 'created_by' => $scope->user()->id, 'created_at' => now()]);
            $locked->update(['name' => $data['name'], 'description' => $data['description'] ?? null, 'current_version' => $version]);
            $this->events->record($policy->facility_id, (int) $scope->user()->id, 'web', 'policy.revised', 'policy', (int) $policy->id, 'Native policy revision saved', ['policy_id' => (int) $policy->id, 'policy_version' => $version]);
            foreach ($facilityIds as $facilityId) $this->materializer->reconcileFacility($facilityId, 'policy_revision');
        }, 3);
        return redirect()->route('operations.policies', ['policy_id' => $policy->id])->with('status', 'Native settings revision saved. Assigned workstations have been reevaluated.');
    }

    public function impact(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $policy = $this->policy($scope, $id);
        abort_if($policy->managed_default, 422, 'Managed defaults apply automatically and cannot be attached.');
        $data = $request->validate([
            'scope_type' => ['required', 'in:facility,workgroup,workstation'],
            'scope_id' => ['required', 'integer', 'min:1'],
        ]);
        return response()->json($this->impactData($scope, $policy, $data['scope_type'], (int) $data['scope_id']));
    }

    public function assign(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $policy = $this->policy($scope, $id);
        abort_if($policy->managed_default, 422, 'Managed defaults apply automatically and cannot be attached.');
        $data = $request->validate([
            'scope_type' => ['required', 'in:facility,workgroup,workstation'],
            'scope_id' => ['required', 'integer', 'min:1'],
            'expected_policy_version' => ['required', 'integer', 'min:1'],
            'impact_token' => ['required', 'regex:/\A[a-f0-9]{64}\z/'],
            'confirm_impact' => ['accepted'],
        ]);
        // Resolve once before the transaction. No consistent-read snapshot may
        // be opened inside the transaction before locking current rows.
        $targetFacilityId = $this->targetFacilityId($scope, $policy, $data['scope_type'], (int) $data['scope_id']);
        DB::transaction(function () use ($scope, $policy, $data, $targetFacilityId) {
            $locked = null;
            if ($policy->facility_id === null) {
                $locked = OperationsPolicy::query()->whereKey($policy->id)->lockForUpdate()->firstOrFail();
            }
            DB::table('facilities')->where('id', $targetFacilityId)->lockForUpdate()->firstOrFail();
            $this->lockFacilityWorkstations($targetFacilityId);
            $locked ??= OperationsPolicy::query()->whereKey($policy->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->targetFacilityId($scope, $locked, $data['scope_type'],
                (int) $data['scope_id'], true) === $targetFacilityId, 409, 'Target moved. Review impact again.');
            abort_unless((int) $locked->current_version === (int) $data['expected_policy_version'], 409, 'Policy changed. Review impact again.');
            $impact = $this->impactData($scope, $locked, $data['scope_type'], (int) $data['scope_id']);
            abort_unless(hash_equals($impact['impact_token'], $data['impact_token']), 409, 'Scope or client support changed. Review impact again.');
            $row = OperationsPolicyAssignment::query()->updateOrCreate([
                'facility_id' => $targetFacilityId, 'kind' => $policy->kind,
                'scope_type' => $data['scope_type'], 'scope_id' => $data['scope_id'], 'clinical_use' => '*',
            ], ['policy_id' => $policy->id, 'created_by' => $scope->user()->id]);
            if (\App\Support\IntegrationSafety::perfectLumSyncOpenedAt() && !$row->wasRecentlyCreated) {
                // Attaching the same copied policy again is an explicit staging choice.
                $row->touch();
            }
            $this->events->record($targetFacilityId, (int) $scope->user()->id, 'web', 'policy.assigned', 'assignment', (int) $row->id, 'Native policy assigned', [
                'policy_id' => (int) $policy->id, 'assignment_id' => (int) $row->id, 'scope_type' => $data['scope_type'], 'policy_kind' => $policy->kind,
            ]);
            $this->materializer->reconcileFacility($targetFacilityId, 'policy_assignment');
        }, 3);
        return redirect()->route('operations.policies', ['policy_id' => $policy->id])->with('status', 'Assignment saved. Native target status is shown in the tree.');
    }

    public function unassign(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $row = OperationsPolicyAssignment::query()->whereIn('facility_id', $scope->facilities()->select('id'))->findOrFail($id);
        $policy = $this->policy($scope, (int) $row->policy_id);
        $data = $request->validate(['expected_policy_id' => ['required', 'integer', 'min:1'],
            'expected_policy_version' => ['required', 'integer', 'min:1']]);
        $global = $policy->facility_id === null;
        DB::transaction(function () use ($scope, $row, $data, $global) {
            $current = null;
            if ($global) {
                $current = OperationsPolicy::query()->whereKey($row->policy_id)->lockForUpdate()->firstOrFail();
            }
            DB::table('facilities')->where('id', $row->facility_id)->lockForUpdate()->firstOrFail();
            $this->lockFacilityWorkstations((int) $row->facility_id);
            $locked = OperationsPolicyAssignment::query()->whereKey($row->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $locked->policy_id === (int) $data['expected_policy_id'], 409, 'Assignment changed. Reload before removing.');
            if (!$global) {
                $current = OperationsPolicy::query()->whereKey($locked->policy_id)->lockForUpdate()->firstOrFail();
            }
            abort_unless((int) $current->current_version === (int) $data['expected_policy_version'], 409, 'Policy changed. Reload before removing.');
            $locked->delete();
            $this->events->record((int) $row->facility_id, (int) $scope->user()->id, 'web', 'policy.unassigned', 'assignment', (int) $row->id, 'Native policy assignment removed', ['policy_id' => (int) $row->policy_id, 'assignment_id' => (int) $row->id]);
            $this->materializer->reconcileFacility((int) $row->facility_id, 'policy_detach');
        }, 3);
        return back()->with('status', 'Override removed. Ancestor settings, if assigned, now take effect.');
    }

    public function archive(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $policy = $this->editablePolicy($scope, $id);
        abort_if($policy->managed_default && !$policy->archived_at, 409,
            'An active managed default cannot be archived.');
        DB::transaction(function () use ($scope, $policy) {
            [$locked, $facilityIds] = $this->lockPolicyAndAffectedFacilities($policy);
            abort_if($locked->managed_default && !$locked->archived_at, 409,
                'An active managed default cannot be archived.');
            $locked->update(['archived_at' => now()]);
            $this->events->record($policy->facility_id, (int) $scope->user()->id, 'web', 'policy.archived', 'policy', (int) $policy->id, 'Native policy archived', ['policy_id' => (int) $policy->id]);
            foreach ($facilityIds as $facilityId) $this->materializer->reconcileFacility($facilityId, 'policy_archive');
        }, 3);
        return back()->with('status', 'Policy archived. Descendants were reevaluated.');
    }

    public function duplicate(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $source = $this->editablePolicy($scope, $id);
        $copy = DB::transaction(function () use ($scope, $source) {
            if ($source->facility_id !== null) DB::table('facilities')->where('id', $source->facility_id)->lockForUpdate()->first();
            $copy = OperationsPolicy::create(['facility_id' => $source->facility_id, 'kind' => $source->kind,
                'name' => mb_substr($source->name.' copy', 0, 120), 'description' => $source->description,
                'native_mode' => 1, 'current_version' => $source->current_version ? 1 : 0, 'created_by' => $scope->user()->id]);
            if ($source->current_version) {
                $definition = $source->revisions()->where('version', $source->current_version)->firstOrFail()->definition;
                OperationsPolicyRevision::create(['policy_id' => $copy->id, 'version' => 1, 'definition' => $definition,
                    'created_by' => $scope->user()->id, 'created_at' => now()]);
            }
            $this->events->record($copy->facility_id, (int) $scope->user()->id, 'web', 'policy.duplicated', 'policy', (int) $copy->id, 'Native policy duplicated', ['policy_id' => (int) $copy->id, 'policy_version' => (int) $copy->current_version]);
            return $copy;
        });
        return redirect()->route('operations.policies', ['policy_id' => $copy->id])->with('status', 'Copy created without assignments.');
    }

    public function restore(Request $request, int $id, int $version)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $policy = $this->editablePolicy($scope, $id);
        abort_if($policy->archived_at, 422);
        $definition = $policy->revisions()->where('version', $version)->firstOrFail()->definition;
        $data = $request->validate(['expected_version' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($scope, $policy, $definition, $data) {
            [$locked, $facilityIds] = $this->lockPolicyAndAffectedFacilities($policy);
            abort_if($locked->archived_at, 422);
            abort_unless((int) $locked->current_version === (int) $data['expected_version'], 409, 'Policy changed. Reload before restoring.');
            $next = (int) $locked->current_version + 1;
            OperationsPolicyRevision::create(['policy_id' => $policy->id, 'version' => $next,
                'definition' => $definition, 'created_by' => $scope->user()->id, 'created_at' => now()]);
            $locked->update(['current_version' => $next]);
            $this->events->record($policy->facility_id, (int) $scope->user()->id, 'web', 'policy.revised', 'policy', (int) $policy->id, 'Native policy revision restored', ['policy_id' => (int) $policy->id, 'policy_version' => $next]);
            foreach ($facilityIds as $facilityId) $this->materializer->reconcileFacility($facilityId, 'policy_restore');
        }, 3);
        return back()->with('status', 'Earlier settings restored as a new revision.');
    }

    public function reapply(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $data = $request->validate(['workstation_id' => ['required', 'integer', 'min:1'],
            'expected_version' => ['required', 'integer', 'min:1'], 'confirm_override' => ['accepted']]);
        $policy = $this->policy($scope, $id);
        $station = $scope->requireWorkstation($data['workstation_id'], $policy->facility_id);
        $facilityId = $this->stationFacilityId($station);
        DB::transaction(function () use ($scope, $policy, $station, $data, $facilityId) {
            if ($policy->facility_id === null) {
                DB::table('operations_policies')->where('id', $policy->id)->lockForUpdate()->firstOrFail();
            }
            DB::table('facilities')->where('id', $facilityId)->lockForUpdate()->firstOrFail();
            $locked = OperationsPolicy::query()->whereKey($policy->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->archived_at, 422);
            abort_unless((int) $locked->current_version === (int) $data['expected_version'], 409, 'Policy changed. Review before reapplying.');
            $this->materializer->reapplyWorkstation((int) $station->id, $locked->kind, (int) $locked->id, (int) $data['expected_version']);
            $this->events->record($facilityId, (int) $scope->user()->id, 'web', 'policy.reapplied', 'policy', (int) $policy->id,
                'Native settings explicitly reapplied', ['policy_id' => (int) $policy->id, 'policy_version' => (int) $data['expected_version'], 'workstation_id' => (int) $station->id]);
        }, 3);
        return back()->with('status', 'Reapply requested. Review the target status before assuming settings matched.');
    }

    /** Edit only the next run of a client-discovered QA task; the client owns test definitions. */
    public function qaNextdate(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $data = $request->validate([
            'policy_id' => ['required', 'integer', 'min:1'],
            'expected_nextdate' => ['nullable', 'regex:/\A[0-9]{1,12}\z/'],
            'next_date' => ['required', 'date_format:Y-m-d'],
            'next_time' => ['required', 'date_format:H:i'],
        ]);
        $policy = $this->policy($scope, (int) $data['policy_id']);
        abort_unless($policy->kind === 'qa' && !$policy->archived_at && $policy->current_version > 0, 422);
        $candidate = DB::table('qa_tasks')->where('id', $id)->whereNull('deleted_at')->where('deleted', 0)->first(['display_id']);
        abort_unless($candidate, 404);
        $display = $scope->requireDisplay((int) $candidate->display_id, $policy->facility_id);
        $station = $display->workstation;
        abort_unless($station, 404);
        $facilityId = $this->stationFacilityId($station);
        DB::transaction(function () use ($scope, $policy, $station, $display, $id, $data, $facilityId) {
            if ($policy->facility_id === null) {
                DB::table('operations_policies')->where('id', $policy->id)->lockForUpdate()->firstOrFail();
            }
            DB::table('facilities')->where('id', $facilityId)->lockForUpdate()->firstOrFail();
            DB::table('workstations')->where('id', $station->id)->lockForUpdate()->first();
            $currentStation = $scope->requireWorkstation((int) $station->id, $facilityId);
            $currentDisplay = $scope->requireDisplay((int) $display->id, $facilityId, null, (int) $currentStation->id);
            $effective = $this->resolver->effectiveForWorkstation($currentStation, 'qa');
            abort_unless($effective && $effective['policy_id'] === (int) $policy->id, 409, 'This policy no longer governs the workstation.');
            $timezone = $currentStation->workgroup?->facility?->timezone ?: 'UTC';
            try {
                $next = CarbonImmutable::createFromFormat('!Y-m-d H:i', $data['next_date'].' '.$data['next_time'], $timezone);
                abort_unless($next && $next->format('Y-m-d H:i') === $data['next_date'].' '.$data['next_time'], 422);
            } catch (\Throwable) {
                abort(422, 'Choose a valid date and time in the facility timezone.');
            }
            abort_unless($next->timestamp > now()->timestamp, 422, 'Choose a future next run.');
            $task = DB::table('qa_tasks')->where('id', $id)->where('display_id', $currentDisplay->id)
                ->whereNull('deleted_at')->where('deleted', 0)->lockForUpdate()->first();
            abort_unless($task, 404);
            abort_unless((string) ($task->nextdate ?? '') === (string) ($data['expected_nextdate'] ?? ''), 409, 'The client task changed. Reload before rescheduling.');
            DB::table('qa_tasks')->where('id', $id)->update([
                'nextdate' => (string) $next->timestamp,
                'nextdateFixed' => (string) CarbonImmutable::createFromTimestampUTC($next->timestamp)->startOfDay()->timestamp,
                'sync' => 0, 'updated_at' => now(),
            ]);
            DB::table('operations_native_qa_nextdate_overrides')->updateOrInsert(['task_id' => $id], [
                'facility_id' => $facilityId, 'workstation_id' => (int) $currentStation->id,
                'policy_id' => (int) $policy->id, 'policy_version' => (int) $effective['version'],
                'requested_nextdate' => $next->timestamp, 'state' => 'queued',
                'sent_at' => null, 'observed_at' => null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->events->record($facilityId, (int) $scope->user()->id, 'web', 'qa.nextdate_requested', 'task', $id,
                'Client QA task next date requested', ['policy_id' => (int) $policy->id, 'policy_version' => (int) $effective['version'],
                'workstation_id' => (int) $currentStation->id, 'display_id' => (int) $currentDisplay->id, 'task_id' => $id]);
        }, 3);
        return back()->with('status', 'Next run queued for the existing client task. Client execution is unconfirmed.');
    }

    private function policy(ScopeAccess $scope, int $id): OperationsPolicy
    {
        return $this->visiblePolicies($scope)->findOrFail($id);
    }

    private function visiblePolicies(ScopeAccess $scope): \Illuminate\Database\Eloquent\Builder
    {
        return OperationsPolicy::query()->where('native_mode', 1)
            ->where(fn ($q) => $q->whereNull('facility_id')
                ->orWhereIn('facility_id', $scope->facilities()->select('id')));
    }

    private function editablePolicy(ScopeAccess $scope, int $id): OperationsPolicy
    {
        $policy = $this->policy($scope, $id);
        abort_if($policy->facility_id === null && !$scope->isSuper(), 403, 'Only a super admin can edit global policies.');

        return $policy;
    }

    /** Lock every Facility currently using this policy in ascending ID order. */
    private function lockPolicyAndAffectedFacilities(OperationsPolicy $policy): array
    {
        if ($policy->facility_id === null) {
            // Global assignment also takes this policy lock first, preventing
            // a newly attached Facility from missing a concurrent revision.
            $locked = OperationsPolicy::query()->whereKey($policy->id)->lockForUpdate()->firstOrFail();
            $facilityIds = $locked->managed_default
                ? $this->lockAllFacilityWorkstations()
                : DB::table('operations_policy_assignments')->where('policy_id', $policy->id)
                    ->orderBy('facility_id')->orderBy('id')->lockForUpdate()->pluck('facility_id')
                    ->map(fn ($id) => (int) $id)->unique()->values()->all();
        } else {
            $facilityIds = [(int) $policy->facility_id];
        }
        if (!$policy->managed_default) foreach ($facilityIds as $facilityId) {
            DB::table('facilities')->where('id', $facilityId)->lockForUpdate()->firstOrFail();
            $this->lockFacilityWorkstations($facilityId);
        }
        $locked ??= OperationsPolicy::query()->whereKey($policy->id)->lockForUpdate()->firstOrFail();

        return [$locked, $facilityIds];
    }

    /** Global defaults affect every Facility, including those with no assignment rows. */
    private function lockAllFacilityWorkstations(): array
    {
        $facilityIds = DB::table('facilities')->whereNull('deleted_at')->orderBy('id')
            ->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach ($facilityIds as $facilityId) $this->lockFacilityWorkstations($facilityId);

        return $facilityIds;
    }

    private function stationFacilityId(Workstation $station): int
    {
        $station->loadMissing('workgroup');
        abort_unless($station->workgroup && !$station->workgroup->deleted_at, 404);

        return (int) $station->workgroup->facility_id;
    }

    private function lockFacilityWorkstations(int $facilityId): void
    {
        // Both enumerations must be locking/current reads. A plain SELECT here
        // would establish a stale repeatable-read snapshot before waiting for
        // an editor holding a workstation lock.
        $groupIds = DB::table('workgroups')->where('facility_id', $facilityId)->whereNull('deleted_at')
            ->orderBy('id')->lockForUpdate()->pluck('id');
        if ($groupIds->isNotEmpty()) {
            DB::table('workstations')->whereIn('workgroup_id', $groupIds)->whereNull('deleted_at')
                ->orderBy('id')->lockForUpdate()->get(['id']);
        }
    }

    private function targetFacilityId(ScopeAccess $scope, OperationsPolicy $policy, string $type, int $id, bool $locking = false): int
    {
        if ($locking) {
            $facilityId = match ($type) {
                'facility' => (int) $scope->facilities()->whereKey($id)->lockForUpdate()->firstOrFail()->id,
                'workgroup' => (int) $scope->workgroups($policy->facility_id)->whereKey($id)
                    ->lockForUpdate()->firstOrFail()->facility_id,
                'workstation' => $this->lockedWorkstationFacilityId($scope, $policy, $id),
                default => abort(422, 'Native policies attach only to facilities, workgroups, or workstations.'),
            };
        } else {
            $facilityId = match ($type) {
                'facility' => (int) $scope->requireFacility($id)->id,
                'workgroup' => (int) $scope->requireWorkgroup($id, $policy->facility_id)->facility_id,
                'workstation' => $this->stationFacilityId($scope->requireWorkstation($id, $policy->facility_id)),
                default => abort(422, 'Native policies attach only to facilities, workgroups, or workstations.'),
            };
        }
        abort_if($policy->facility_id !== null && $facilityId !== (int) $policy->facility_id, 422,
            'Target is outside this policy facility.');

        return $facilityId;
    }

    private function lockedWorkstationFacilityId(ScopeAccess $scope, OperationsPolicy $policy, int $id): int
    {
        $station = $scope->workstations($policy->facility_id)->whereKey($id)
            ->lockForUpdate()->firstOrFail();
        $group = $scope->workgroups($policy->facility_id)->whereKey($station->workgroup_id)
            ->lockForUpdate()->firstOrFail();

        return (int) $group->facility_id;
    }

    private function impactData(ScopeAccess $scope, OperationsPolicy $policy, string $type, int $id): array
    {
        abort_if($policy->archived_at || !$policy->current_version, 422, 'Finish native settings before attaching this policy.');
        $targetFacilityId = $this->targetFacilityId($scope, $policy, $type, $id);
        $definition = $policy->revisions()->where('version', $policy->current_version)->firstOrFail()->definition;
        abort_unless(($definition['schema'] ?? null) === NativePolicyMapper::SCHEMA, 422);
        $query = $scope->workstations($targetFacilityId);
        if ($type === 'workgroup') $query->where('workgroup_id', $id);
        if ($type === 'workstation') $query->whereKey($id);
        $stations = $query->with('workgroup.facility')->orderBy('id')->get();
        $rank = ['managed_default' => 0, 'facility' => 1, 'workgroup' => 2, 'workstation' => 3];
        $sample = [];
        $snapshot = [];
        $counts = ['total' => 0, 'inherited' => 0, 'overridden' => 0, 'blocked' => 0];
        foreach ($stations as $station) {
            $current = $this->resolver->effectiveForWorkstation($station, $policy->kind);
            $mapping = $this->mapper->forWorkstation($station, $policy->kind, $definition);
            $owned = DB::table('operations_native_keys')->where('workstation_id', $station->id)
                ->where('kind', $policy->kind)->orderBy('name')->get(['name', 'owned_value', 'baseline_exists', 'baseline_value']);
            $names = array_values(array_unique(array_merge(array_keys($mapping['bundle'] ?? []), $owned->pluck('name')->all())));
            $preferences = $names ? DB::table('workstation_preferences')->where('workstation_id', $station->id)
                ->whereIn('name', $names)->orderBy('name')->orderBy('id')->get(['name', 'value', 'sync']) : collect();
            $grouped = $preferences->groupBy('name');
            $integrityReason = null;
            foreach ($grouped as $name => $rows) {
                if ($rows->count() !== 1) $integrityReason = 'Duplicate native preference rows for '.$name;
            }
            foreach ($owned as $key) {
                $rows = $grouped[$key->name] ?? collect();
                if ($rows->count() !== 1 || !$this->materializer->sameValue($key->name, (string) $rows->first()->value, (string) $key->owned_value)) {
                    $integrityReason = 'Existing managed setting changed: '.$key->name;
                }
            }
            $overridden = $current && $rank[$current['scope_type']] > $rank[$type];
            $status = $overridden ? 'overridden' : ($mapping['ok'] && !$integrityReason ? 'supported' : 'blocked');
            $counts['total']++;
            if ($type !== 'workstation' && !$overridden) $counts['inherited']++;
            if ($overridden) $counts['overridden']++;
            if (!$mapping['ok'] || $integrityReason) $counts['blocked']++;
            $item = ['workstation_id' => (int) $station->id, 'name' => $station->name,
                'status' => $status, 'reason' => $integrityReason ?? ($mapping['reason'] ?? null),
                'replaced_policy_name' => $current && !$overridden && $current['policy_id'] !== (int) $policy->id ? $current['policy_name'] : null];
            if (count($sample) < 12) $sample[] = $item;
            $snapshot[] = [$item['workstation_id'], $current['policy_id'] ?? null, $current['version'] ?? null,
                $current['assignment_id'] ?? null, $mapping['ok'] ? hash('sha256', json_encode($mapping['bundle'])) : $mapping['reason'],
                $owned->toArray(), $preferences->toArray()];
        }
        $tokenPayload = [$scope->user()->id, $policy->id, $policy->current_version, $policy->kind,
            hash('sha256', json_encode($definition)), $targetFacilityId, $type, $id, $snapshot];
        return $counts + ['facility_id' => $targetFacilityId, 'scope_type' => $type, 'scope_id' => $id, 'expected_policy_version' => (int) $policy->current_version,
            'impact_token' => hash_hmac('sha256', json_encode($tokenPayload), (string) config('app.key')), 'sample' => $sample];
    }
}
