<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\AgentProtocolService;
use App\Services\Operations\RemoteActionService;
use App\Services\Operations\IncidentService;
use App\Models\Display;
use Illuminate\Http\Request;

class AgentApiController extends Controller
{
    public function __construct(private readonly AgentProtocolService $protocol, private readonly RemoteActionService $actions, private readonly IncidentService $incidents)
    {
    }

    public function enroll(Request $request)
    {
        $this->limitBody($request);
        $data = $request->validate([
            'grant' => ['required', 'string', 'size:64'],
            'version' => ['required', 'string', 'max:80'],
        ]);

        return $this->json($this->protocol->enroll($data['grant'], $data['version']), 201);
    }

    public function heartbeat(Request $request)
    {
        $this->limitBody($request);
        return $this->json($this->protocol->heartbeat($this->protocol->authenticate($request), $request->all()));
    }

    public function displays(Request $request)
    {
        $this->limitBody($request);
        return $this->json($this->protocol->discoverDisplays($this->protocol->authenticate($request), $request->all()));
    }

    public function desiredState(Request $request)
    {
        return $this->json($this->protocol->desiredState($this->protocol->authenticate($request)));
    }

    public function acknowledge(Request $request)
    {
        $this->limitBody($request);
        return $this->json($this->protocol->acknowledge($this->protocol->authenticate($request), $request->all()));
    }

    public function commands(Request $request)
    {
        return $this->json($this->actions->poll($this->protocol->authenticate($request)));
    }

    public function commandAck(Request $request, int $id)
    {
        $this->limitBody($request);
        $data = $request->validate(['lease_token' => ['required', 'string'], 'state' => ['required', 'string']]);
        return $this->json($this->actions->acknowledge($this->protocol->authenticate($request), $id, $data['lease_token'], $data['state']));
    }

    public function results(Request $request)
    {
        $this->limitBody($request);
        $agent = $this->protocol->authenticate($request);
        $result = $this->protocol->recordResult($agent, $request->all());
        $display = Display::query()->with('workstation.workgroup.facility')->find($request->input('display_id'));
        if ($display && (int) $display->workstation_id === (int) $agent->workstation_id) {
            $this->incidents->refreshDisplay($display);
        }
        return $this->json($result, 201);
    }

    private function limitBody(Request $request): void
    {
        abort_if(strlen($request->getContent()) > 65536, 413, 'Agent request exceeds 64 KiB.');
    }

    private function json(array $data, int $status = 200)
    {
        return response()->json($data, $status)->header('Cache-Control', 'private, no-store');
    }
}
