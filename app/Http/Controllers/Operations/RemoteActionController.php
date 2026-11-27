<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\RemoteActionService;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\ScopeSelection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class RemoteActionController extends Controller
{
    public function __construct(private readonly RemoteActionService $actions)
    {
    }

    public function index(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $filters = ScopeSelection::fromRequest($request, $scope);
        $availableDisplays = $scope->displays($filters['facility_id'], $filters['workgroup_id'], $filters['workstation_id'])
            ->where('active', 1)->with('workstation.workgroup.facility')->orderBy('id')->limit(500)->get();
        $selected = $request->filled('display_id') ? $scope->requireDisplay($request->query('display_id'), $filters['facility_id'], $filters['workgroup_id'], $filters['workstation_id']) : null;
        $availability = [];
        if ($selected) {
            foreach (RemoteActionService::TYPES as $type) {
                $availability[$type] = $this->actions->availability($selected, $type);
            }
        }
        $actions = DB::table('operations_remote_actions as a')
            ->where('a.transport', 'legacy')
            ->join('workstations as w', 'w.id', '=', 'a.workstation_id')
            ->leftJoin('displays as d', 'd.id', '=', 'a.display_id')
            ->whereIn('a.facility_id', $scope->facilities()->select('id'))
            ->when($filters['facility_id'], fn ($q) => $q->where('a.facility_id', $filters['facility_id']))
            ->when($filters['workgroup_id'], fn ($q) => $q->where('w.workgroup_id', $filters['workgroup_id']))
            ->when($filters['workstation_id'], fn ($q) => $q->where('a.workstation_id', $filters['workstation_id']))
            ->when($request->filled('state'), fn ($q) => $q->where('a.state', $request->query('state')))
            ->select('a.*', 'w.name as workstation_name', 'd.model as display_model')
            ->orderByDesc('a.id')->paginate(30)->withQueryString();
        $selectedAction = $request->filled('action_id')
            ? DB::table('operations_remote_actions')->where('transport', 'legacy')->whereIn('facility_id', $scope->facilities()->select('id'))->find($request->query('action_id'))
            : null;
        $timeline = $selectedAction ? DB::table('operations_action_transitions')->where('action_id', $selectedAction->id)->orderBy('id')->get() : collect();

        return view('operations.remote-actions', [
            'title' => 'Remote Actions', 'activeMenu' => 'Remote Actions', 'canWrite' => $scope->canWrite(),
            'filters' => $filters, 'facilities' => $scope->facilities()->orderBy('name')->get(),
            'workgroups' => $scope->workgroups($filters['facility_id'])->orderBy('name')->get(),
            'workstations' => $scope->workstations($filters['facility_id'])->orderBy('name')->get(),
            'availableDisplays' => $availableDisplays, 'selectedDisplay' => $selected,
            'availability' => $availability, 'actions' => $actions,
            'selectedAction' => $selectedAction, 'timeline' => $timeline,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function create(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $data = $request->validate([
            'display_id' => ['required', 'integer', 'min:1'],
            'action_type' => ['required', Rule::in(RemoteActionService::TYPES)],
            'test_key' => ['nullable', 'string', 'max:64'],
            'idempotency_key' => ['required', 'string', 'max:80'],
            'confirm_target' => ['accepted'],
        ]);
        $display = $scope->requireDisplay($data['display_id']);
        $action = $this->actions->request($display, $data['action_type'], $data['test_key'] ?? null, $data['idempotency_key'], (int) $scope->user()->id);

        return redirect()->route('operations.remote-actions', ['display_id' => $display->id, 'action_id' => $action->id])->with('status', 'Action recorded. Follow its delivery and reported state below.');
    }

    public function cancel(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $row = DB::table('operations_remote_actions')->where('transport', 'legacy')->whereIn('facility_id', $scope->facilities()->select('id'))->find($id);
        abort_unless($row, 404);
        $this->actions->cancel($row, (int) $scope->user()->id);

        return back()->with('status', 'Cancellation request recorded.');
    }

    public function closeUnconfirmed(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $request->validate(['acknowledge_risk' => ['accepted']]);
        $row = DB::table('operations_remote_actions')->where('transport', 'legacy')->whereIn('facility_id', $scope->facilities()->select('id'))->find($id);
        abort_unless($row, 404);
        $this->actions->closeUnconfirmed($row, (int) $scope->user()->id);

        return back()->with('status', 'Unknown outcome acknowledged. This does not confirm execution or success.');
    }
}
