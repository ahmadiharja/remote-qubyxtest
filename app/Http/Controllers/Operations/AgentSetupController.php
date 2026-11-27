<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\AgentProtocolService;
use App\Services\Operations\EventRecorder;
use App\Services\Operations\ScopeAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgentSetupController extends Controller
{
    public function __construct(private readonly AgentProtocolService $protocol, private readonly EventRecorder $events)
    {
    }

    public function index(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeAgentSetup();
        $facilityId = $request->filled('facility_id') ? (int) $scope->requireFacility($request->query('facility_id'))->id : null;
        $installations = DB::table('operations_agent_installations as a')
            ->join('workstations as w', 'w.id', '=', 'a.workstation_id')
            ->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
            ->whereNull('w.deleted_at')->whereNull('g.deleted_at')
            ->when($facilityId, fn ($q) => $q->where('a.facility_id', $facilityId))
            ->select('a.*', 'w.name as workstation_name', 'g.name as workgroup_name')
            ->orderByDesc('a.id')->paginate(25)->withQueryString();
        $selected = $request->filled('installation_id')
            ? DB::table('operations_agent_installations')->where('id', $request->query('installation_id'))->first()
            : null;
        if ($selected) {
            $scope->requireWorkstation($selected->workstation_id, $selected->facility_id);
        }
        $currentHash = $selected && !$selected->revoked_at ? $this->protocol->currentSnapshotHash($selected) : null;
        $grants = DB::table('operations_enrollment_grants')
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->orderByDesc('id')->limit(20)
            ->get(['id', 'facility_id', 'workgroup_id', 'workstation_id', 'proposed_name', 'expires_at', 'consumed_at']);
        $legacyStations = $scope->workstations($facilityId)->orderByDesc('last_connected')->limit(10)
            ->get(['id', 'name', 'workgroup_id', 'last_connected']);

        return response()->view('operations.agent-setup', [
            'title' => 'Agent Setup', 'activeMenu' => 'Agent Setup', 'canWrite' => true,
            'facilities' => $scope->facilities()->orderBy('name')->get(),
            'workgroups' => $scope->workgroups($facilityId)->orderBy('name')->get(),
            'workstations' => $scope->workstations($facilityId)->orderBy('name')->get(),
            'installations' => $installations, 'selectedInstallation' => $selected,
            'grants' => $grants,
            'legacyStations' => $legacyStations, 'currentUser' => $scope->user(),
            'currentHash' => $currentHash, 'filterFacilityId' => $facilityId,
            'oneTimeGrant' => $request->session()->pull('operations_one_time_grant'),
            'oneTimeToken' => $request->session()->pull('operations_one_time_token'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function grant(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeAgentSetup();
        $data = $request->validate([
            'facility_id' => ['required', 'integer', 'min:1'], 'workgroup_id' => ['required', 'integer', 'min:1'],
            'workstation_id' => ['nullable', 'integer', 'min:1'],
            'proposed_name' => ['required_without:workstation_id', 'nullable', 'string', 'max:120'],
            'expires_minutes' => ['nullable', 'integer', 'between:5,60'],
        ]);
        $facility = $scope->requireFacility($data['facility_id']);
        $group = $scope->requireWorkgroup($data['workgroup_id'], $facility->id);
        $stationId = isset($data['workstation_id']) ? (int) $scope->requireWorkstation($data['workstation_id'], $facility->id, $group->id)->id : null;
        abort_if($stationId && !$request->boolean('confirm_recovery'), 422, 'Confirm that enrollment will replace the existing agent credential.');
        $grant = $this->protocol->issueGrant((int) $facility->id, (int) $group->id, $stationId, $stationId ? null : $data['proposed_name'], (int) $scope->user()->id, (int) ($data['expires_minutes'] ?? 30));
        $request->session()->put('operations_one_time_grant', $grant);

        return redirect()->route('operations.agent-setup')->with('status', 'One-time enrollment grant issued. Copy it now; it will not be shown again.');
    }

    public function rotate(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeAgentSetup();
        $request->validate(['confirm_rotate' => ['accepted']]);
        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use ($scope, $id, $token) {
            $row = DB::table('operations_agent_installations')->where('id', $id)->lockForUpdate()->first();
            abort_unless($row && !$row->revoked_at, 404);
            $scope->requireWorkstation($row->workstation_id, $row->facility_id);
            DB::table('operations_agent_installations')->where('id', $id)->update(['token_hash' => hash('sha256', $token), 'updated_at' => now()]);
            $this->events->record((int) $row->facility_id, (int) $scope->user()->id, 'web', 'agent.token_rotated', 'agent_installation', $id, 'Agent token rotated', ['workstation_id' => (int) $row->workstation_id]);
        });
        $request->session()->put('operations_one_time_token', $token);

        return redirect()->route('operations.agent-setup', ['installation_id' => $id])->with('status', 'Replacement token issued. Copy it now; the old token is invalid.');
    }

    public function revoke(Request $request, int $id)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeAgentSetup();
        $request->validate(['confirm_revoke' => ['accepted']]);
        DB::transaction(function () use ($scope, $id) {
            $row = DB::table('operations_agent_installations')->where('id', $id)->lockForUpdate()->first();
            abort_unless($row, 404);
            $scope->requireWorkstation($row->workstation_id, $row->facility_id);
            if (!$row->revoked_at) {
                DB::table('operations_agent_installations')->where('id', $id)->update(['revoked_at' => now(), 'updated_at' => now()]);
                $this->events->record((int) $row->facility_id, (int) $scope->user()->id, 'web', 'agent.revoked', 'agent_installation', $id, 'Agent installation revoked', ['workstation_id' => (int) $row->workstation_id]);
            }
        });

        return redirect()->route('operations.agent-setup')->with('status', 'Agent installation revoked.');
    }

    public function protocol(Request $request)
    {
        ScopeAccess::fromRequest($request)->authorizeAgentSetup();
        return response()->file(base_path('docs/operations-agent-v1.md'), ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }
}
