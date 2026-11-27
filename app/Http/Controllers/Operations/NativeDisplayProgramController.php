<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\EventRecorder;
use App\Services\Operations\NativeDisplayProgram;
use App\Services\Operations\ScopeAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class NativeDisplayProgramController extends Controller
{
    public function __construct(private readonly NativeDisplayProgram $programs, private readonly EventRecorder $events) {}

    private function scope(Request $request, bool $write = false): ScopeAccess
    {
        abort_unless($this->programs->enabled(), 404);
        $scope = ScopeAccess::fromRequest($request);
        $write ? $scope->authorizeWrite() : $scope->authorizeRead();
        return $scope;
    }

    public function index(Request $request)
    {
        $scope = $this->scope($request);
        return $this->page($request, $scope);
    }

    public function assignments(Request $request)
    {
        return $this->page($request, $this->scope($request), null, 'assignments');
    }

    private function page(Request $request, ScopeAccess $scope, ?array $preview = null, string $section = 'programs')
    {
        $facility = $request->filled('facility_id') ? $scope->requireFacility($request->input('facility_id'))
            : $scope->facilities()->orderBy('id')->first();
        abort_unless($facility, 404);
        $displays = $scope->displays((int) $facility->id)->whereHas('workstation', fn ($q) => $q->where('app', 'PerfectLum'))
            ->with('workstation.workgroup.facility')->orderBy('id')->limit(500)->get();
        $library = DB::table('operations_native_programs')->where('facility_id', $facility->id)->orderBy('name')->get();
        $revisions = DB::table('operations_native_program_revisions')->whereIn('program_id', $library->pluck('id'))
            ->orderByDesc('version')->get();
        $selected = $request->filled('program_id') ? $library->firstWhere('id', (int) $request->input('program_id')) : null;
        abort_if($request->filled('program_id') && !$selected, 404);
        $kind = $selected?->kind ?? $request->input('kind', $preview['change']['kind'] ?? 'qa');
        abort_unless(isset(NativeDisplayProgram::KINDS[$kind]), 422);
        $definition = $selected ? json_decode($revisions->where('program_id', $selected->id)->first()?->definition ?? '{}', true) : null;
        $targets = DB::table('operations_native_program_targets')->where('facility_id', $facility->id)
            ->whereIn('display_id', $displays->pluck('id'))->get()->groupBy('display_id');
        $displayRows = $displays->map(function ($display) use ($targets, $kind) {
            $effective = $this->programs->effective($display, null, $kind);
            return ['display' => $display, 'use' => $this->programs->clinicalUse($display),
                'effective' => $effective,
                'targets' => ($targets[$display->id] ?? collect())->filter(fn ($row) => $effective
                    && (int) $row->program_id === $effective['program_id'] && (int) $row->version === $effective['version']
                    && array_key_exists($row->task_type, $this->programs->tasks($kind)))->map(fn ($row) => ['row' => $row, 'evidence' => $this->programs->evidence($row)])];
        });
        return view('operations.display-programs', [
            'title' => 'Policies', 'activeMenu' => 'Policies', 'operationsHeaderIcon' => 'shield-check', 'kind' => $kind,
            'section' => $section,
            'scope' => $scope, 'facility' => $facility, 'facilities' => $scope->facilities()->orderBy('name')->get(),
            'canWrite' => $scope->canWrite(), 'library' => $library->where('kind', $kind), 'revisions' => $revisions,
            'selected' => $selected, 'definition' => $definition, 'displayRows' => $displayRows,
            'assignments' => DB::table('operations_native_program_assignments as a')->join('operations_native_programs as p', 'p.id', '=', 'a.program_id')
                ->where('a.facility_id', $facility->id)->where('p.facility_id', $facility->id)->where('a.kind', $kind)->orderBy('a.id')
                ->get(['a.*', 'p.name']),
            'workgroups' => $scope->workgroups((int) $facility->id)->orderBy('name')->get(),
            'workstations' => $scope->workstations((int) $facility->id)->where('app', 'PerfectLum')->orderBy('name')->get(),
            'preview' => $preview,
        ]);
    }

    public function publish(Request $request)
    {
        $scope = $this->scope($request, true);
        $data = $request->validate(['facility_id' => ['required', 'integer', 'min:1'],
            'program_id' => ['nullable', 'integer', 'min:1'], 'expected_version' => ['required', 'integer', 'min:0'],
            'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:2000'],
            'kind' => ['sometimes', Rule::in(array_keys(NativeDisplayProgram::KINDS))], 'rules' => ['required', 'array']]);
        $data['kind'] = $data['kind'] ?? 'qa';
        $facility = $scope->requireFacility($data['facility_id']);
        $definition = $this->programs->definition($data['rules'], $data['kind']);
        $id = DB::transaction(function () use ($data, $definition, $scope, $facility) {
            $row = isset($data['program_id']) ? DB::table('operations_native_programs')->where('facility_id', $facility->id)
                ->where('id', $data['program_id'])->lockForUpdate()->first() : null;
            abort_if(isset($data['program_id']) && !$row, 404);
            abort_if($row && $row->kind !== $data['kind'], 422, 'A program kind cannot change. Create a separate program.');
            abort_unless((int) ($row?->latest_version ?? 0) === (int) $data['expected_version'], 409, 'Program changed. Reload before publishing.');
            $version = (int) ($row?->latest_version ?? 0) + 1;
            $values = ['name' => $data['name'], 'description' => $data['description'] ?? null,
                'latest_version' => $version, 'updated_at' => now()];
            if ($row) { $id = $row->id; DB::table('operations_native_programs')->where('id', $id)->update($values); }
            else $id = DB::table('operations_native_programs')->insertGetId($values + ['kind' => $data['kind'], 'facility_id' => $facility->id, 'created_by' => $scope->user()->id, 'created_at' => now()]);
            DB::table('operations_native_program_revisions')->insert(['program_id' => $id, 'version' => $version,
                'definition' => json_encode($definition), 'created_by' => $scope->user()->id, 'created_at' => now()]);
            $this->events->record((int) $facility->id, (int) $scope->user()->id, 'web', 'policy.program_published',
                'native_program', (int) $id, 'Native display program revision published; assignments remain pinned', ['revision' => $version]);
            return $id;
        }, 3);
        return redirect()->route('operations.programs', ['facility_id' => $facility->id, 'program_id' => $id])
            ->with('status', 'Revision published. Existing assignments keep their pinned revision until you preview and apply an update.');
    }

    private function change(Request $request, ScopeAccess $scope, ?array $input = null): array
    {
        $data = validator($input ?? $request->all(), [
            'facility_id' => ['required', 'integer', 'min:1'], 'operation' => ['required', 'in:assign,detach,use'],
            'scope_type' => ['required', Rule::in(NativeDisplayProgram::SCOPES)], 'scope_id' => ['required', 'integer', 'min:1'],
            'clinical_use' => ['required', Rule::in(array_merge(['*'], array_keys(NativeDisplayProgram::USES)))],
            'kind' => ['sometimes', Rule::in(array_keys(NativeDisplayProgram::KINDS))],
            'selected_use' => ['required_if:operation,use', 'nullable', Rule::in(array_keys(NativeDisplayProgram::USES))],
            'program_id' => ['required_if:operation,assign', 'nullable', 'integer', 'min:1'],
            'version' => ['required_if:operation,assign', 'nullable', 'integer', 'min:1'],
        ])->validate();
        $data['kind'] = $data['kind'] ?? 'qa';
        foreach (['facility_id', 'scope_id', 'program_id', 'version'] as $key) if (isset($data[$key])) $data[$key] = (int) $data[$key];
        $facility = $scope->requireFacility($data['facility_id']);
        $entity = match ($data['scope_type']) {
            'facility' => $scope->requireFacility($data['scope_id']),
            'workgroup' => $scope->requireWorkgroup($data['scope_id'], $facility->id),
            'workstation' => $scope->requireWorkstation($data['scope_id'], $facility->id),
            'display' => $scope->requireDisplay($data['scope_id'], $facility->id),
        };
        abort_if($data['scope_type'] === 'facility' && (int) $entity->id !== (int) $facility->id, 404);
        if ($data['scope_type'] === 'workstation') abort_unless(strtolower(trim((string) $entity->app)) === 'perfectlum', 422);
        if ($data['scope_type'] === 'display') abort_unless(strtolower(trim((string) $entity->workstation?->app)) === 'perfectlum', 422);
        abort_if($data['operation'] === 'use' && $data['scope_type'] !== 'display', 422);
        if ($data['operation'] === 'assign') {
            abort_unless(DB::table('operations_native_program_revisions as r')->join('operations_native_programs as p', 'p.id', '=', 'r.program_id')
                ->where('p.facility_id', $facility->id)->where('p.kind', $data['kind'])->where('p.id', $data['program_id'])->where('r.version', $data['version'])->exists(), 404);
        }
        ksort($data);
        return $data;
    }

    private function affected(ScopeAccess $scope, array $data)
    {
        return $scope->displays($data['facility_id'])
            ->whereHas('workstation', fn ($q) => $q->where('app', 'PerfectLum'))
            ->when($data['scope_type'] === 'workgroup', fn ($q) => $q->whereHas('workstation', fn ($w) => $w->where('workgroup_id', $data['scope_id'])))
            ->when($data['scope_type'] === 'workstation', fn ($q) => $q->where('workstation_id', $data['scope_id']))
            ->when($data['scope_type'] === 'display', fn ($q) => $q->where('displays.id', $data['scope_id']))
            ->with('workstation.workgroup.facility')->orderBy('id')->get();
    }

    private function impact(ScopeAccess $scope, array $data): array
    {
        $rows = []; $fingerprints = []; $displays = $this->affected($scope, $data);
        abort_if($displays->count() > 500, 422, 'Choose a smaller scope for this staged rollout.');
        foreach ($displays as $display) {
            $before = $this->programs->effective($display, null, $data['kind']); $after = $this->programs->effective($display, $data, $data['kind']);
            $checks = [];
            foreach ($after ? $this->programs->rules($after) : [] as $type => $rule) {
                $owned = DB::table('operations_native_program_targets')->where('display_id', $display->id)->where('task_type', $type)->first();
                $problem = $this->programs->assessment($display, $type, $rule, $owned);
                if (!$problem && $rule['frequency'] === 'once' && $this->programs->start($display, $rule)->timestamp <= now()->timestamp + 60
                    && (!$owned || $owned->desired_hash !== $this->programs->hash($display, $rule))) $problem = 'Choose a future start time.';
                $checks[] = ['task' => $type, 'rule' => $rule, 'reason' => $problem];
            }
            $rows[] = ['display' => $display, 'before' => $before, 'after' => $after, 'checks' => $checks];
            if ($data['operation'] === 'use') {
                $otherKind = $data['kind'] === 'qa' ? 'calibration' : 'qa';
                $other = $this->programs->effective($display, $data, $otherKind);
                $rows[array_key_last($rows)]['other_program'] = $other;
                $otherBefore = $this->programs->effective($display, null, $otherKind);
                $rows[array_key_last($rows)]['other_before'] = $otherBefore;
                $fingerprints[] = [$otherKind, $otherBefore, $other];
            }
            $fingerprints[] = [$display->id, $display->workstation_id, $display->active, $display->connected, $display->workstation->workgroup_id,
                $this->programs->clinicalUse($display), $before, $after,
                DB::table('settings_names')->where('workstation_id', $display->workstation_id)->where('setting_name', 'taskName')->orderBy('id')->get(['setting_value'])->all(),
                DB::table('display_preferences')->where('display_id', $display->id)->where('name', 'exclude')->orderBy('id')->get(['value'])->all(),
                DB::table('tasks')->where('display_id', $display->id)->whereIn('type', array_keys(NativeDisplayProgram::TASKS))->orderBy('id')
                    ->get(['id', 'startdate', 'starttime', 'schtype', 'disabled', 'deleted', 'nextrun', 'lastrun'])->all(),
                DB::table('operations_native_targets')->where('workstation_id', $display->workstation_id)->orderBy('kind')->get(['kind', 'state', 'policy_id', 'policy_version'])->all()];
        }
        return ['rows' => $rows, 'fingerprint' => hash('sha256', json_encode($fingerprints)), 'station_ids' => $displays->pluck('workstation_id')->unique()->sort()->values()->all()];
    }

    private function token(array $data, array $impact, int $expires, int $actor): string
    {
        return hash_hmac('sha256', json_encode([$data, $impact['fingerprint'], $expires, $actor]), (string) config('app.key'));
    }

    public function preview(Request $request)
    {
        $scope = $this->scope($request, true); $data = $this->change($request, $scope); $impact = $this->impact($scope, $data);
        $expires = now()->timestamp + 600;
        $preview = $impact + ['change' => $data, 'expires' => $expires, 'token' => $this->token($data, $impact, $expires, (int) $scope->user()->id)];
        return $this->page($request, $scope, $preview, 'assignments');
    }

    public function apply(Request $request)
    {
        $scope = $this->scope($request, true);
        $input = $request->validate(['change' => ['required', 'json', 'max:4000'], 'expires' => ['required', 'integer'], 'token' => ['required', 'string', 'size:64']]);
        $data = $this->change($request, $scope, json_decode($input['change'], true));
        abort_if($input['expires'] < now()->timestamp || $input['expires'] > now()->timestamp + 600, 409, 'Preview expired. Preview the change again.');
        DB::transaction(function () use ($scope, $data, $input) {
            // Shared lock order with native sync: workstation IDs in ascending order.
            $ids = $this->affected($scope, $data)->pluck('workstation_id')->unique()->sort()->all();
            DB::table('workstations')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get(['id']);
            $impact = $this->impact($scope, $data);
            abort_unless(hash_equals($this->token($data, $impact, (int) $input['expires'], (int) $scope->user()->id), $input['token']), 409, 'Targets changed. Preview the change again.');
            $key = array_intersect_key($data, array_flip(['facility_id', 'scope_type', 'scope_id', 'clinical_use', 'kind']));
            if ($data['operation'] === 'use') {
                DB::table('operations_display_uses')->updateOrInsert(['display_id' => $data['scope_id']], [
                    'facility_id' => $data['facility_id'], 'clinical_use' => $data['selected_use'], 'selected_by' => $scope->user()->id,
                    'created_at' => now(), 'updated_at' => now()]);
            } elseif ($data['operation'] === 'detach') DB::table('operations_native_program_assignments')->where($key)->delete();
            else DB::table('operations_native_program_assignments')->updateOrInsert($key, [
                'program_id' => $data['program_id'], 'version' => $data['version'], 'created_by' => $scope->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($ids as $id) $this->programs->reconcileWorkstation((int) $id);
            $this->events->record($data['facility_id'], (int) $scope->user()->id, 'web', 'policy.program_'.$data['operation'],
                $data['scope_type'], $data['scope_id'], 'Reviewed native display program change applied', [
                    'affected_count' => count($impact['rows']), 'scope_type' => $data['scope_type'],
                    'policy_id' => $data['program_id'] ?? null, 'policy_version' => $data['version'] ?? null]);
        }, 3);
        return redirect()->route('operations.programs.assignments', ['facility_id' => $data['facility_id'], 'kind' => $data['kind']])
            ->with('status', 'Reviewed change applied. Native sync and execution evidence are tracked separately below.');
    }
}
