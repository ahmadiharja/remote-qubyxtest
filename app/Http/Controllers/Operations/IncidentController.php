<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\EventRecorder;
use App\Services\Operations\IncidentEvidence;
use App\Services\Operations\IncidentService;
use App\Services\Operations\NativeClientActivity;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\ScopeSelection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class IncidentController extends Controller
{
    public function __construct(private readonly IncidentService $incidents, private readonly EventRecorder $events)
    {
    }

    public function index(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $filters = ScopeSelection::fromRequest($request, $scope);
        abort_if($request->filled('workgroup_id') || $request->filled('workstation_id'), 422, 'Incidents and events can be filtered by facility.');
        $request->validate([
            'tab' => ['nullable', 'in:incidents,events'], 'state' => ['nullable', 'in:open,acknowledged,resolved'],
            'severity' => ['nullable', 'in:critical,warning,info'], 'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $perPage = $request->attributes->get('table_workspace_export') === true ? 1000 : 30;
        $incidents = $this->incidentQuery($scope, $request, $filters)->orderByDesc('last_seen_at')->paginate($perPage)->withQueryString();
        $events = $this->eventQuery($scope, $request, $filters)->orderByDesc('occurred_at')->paginate($perPage, ['*'], 'event_page')->withQueryString();
        $tab = $request->query('tab', 'incidents');
        $evidence = null;
        $actors = collect();
        if ($tab === 'incidents' && !$request->attributes->get('table_workspace_export')) {
            $evidence = app(IncidentEvidence::class)->forScope($scope, $filters['facility_id']);
            $rows = $evidence['rows'];
            $page = min(LengthAwarePaginator::resolveCurrentPage('evidence_page'), max(1, (int) ceil($rows->count() / 10)));
            $evidence['rows'] = new LengthAwarePaginator($rows->forPage($page, 10), $rows->count(), 10, $page, [
                'path' => $request->url(), 'query' => $request->query(), 'pageName' => 'evidence_page',
            ]);
        }
        if ($tab === 'events') {
            $actors = DB::table('users')->whereIn('id', $events->pluck('actor_user_id')->filter()->unique())
                ->whereNull('deleted_at')
                ->when(!$scope->isSuper(), fn ($q) => $q->where('facility_id', $scope->user()->facility_id))
                ->get(['id', 'fullname', 'name'])->mapWithKeys(fn ($actor) => [
                    $actor->id => trim((string) $actor->fullname) ?: trim((string) $actor->name),
                ])->filter();
        }
        $lastRefresh = DB::table('operations_reconciliations')
            ->whereIn('facility_id', $scope->facilities()->select('id'))
            ->when($filters['facility_id'], fn ($q) => $q->where('facility_id', $filters['facility_id']))
            ->max('observed_at');

        return view('operations.incidents', [
            'title' => 'Incidents & Event Log', 'activeMenu' => 'Incidents & Event Log', 'canWrite' => $scope->canWrite(),
            'filters' => $filters, 'facilities' => $scope->facilities()->orderBy('name')->get(),
            'workgroups' => $scope->workgroups($filters['facility_id'])->orderBy('name')->get(),
            'workstations' => $scope->workstations($filters['facility_id'])->orderBy('name')->get(),
            'incidents' => $incidents, 'events' => $events, 'lastRefresh' => $lastRefresh,
            'tab' => $tab, 'evidence' => $evidence, 'actors' => $actors,
        ]);
    }

    public function refresh(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $facilityIds = $request->filled('facility_id')
            ? [(int) $scope->requireFacility($request->input('facility_id'))->id]
            : $scope->facilities()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $observed = 0;
        foreach ($facilityIds as $id) {
            $observed += $this->incidents->refreshFacility($id)['observed'];
        }

        return back()->with('status', "Findings refreshed across ".count($facilityIds)." facility scope(s); $observed current condition(s) observed.");
    }

    public function acknowledge(Request $request, int $id)
    {
        return $this->changeState($request, $id, 'acknowledged');
    }

    public function resolve(Request $request, int $id)
    {
        return $this->changeState($request, $id, 'resolved');
    }

    public function exportEvents(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $filters = ScopeSelection::fromRequest($request, $scope);
        abort_if($request->filled('workgroup_id') || $request->filled('workstation_id'), 422, 'Event export can be filtered by facility.');
        $request->validate(['q' => ['nullable', 'string', 'max:100'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $query = $this->eventQuery($scope, $request, $filters)->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['ID', 'Facility ID', 'Occurred UTC', 'Source', 'Event type', 'Subject type', 'Subject ID', 'Summary', 'Metadata']);
            foreach ($query->cursor() as $event) {
                fputcsv($output, array_map([$this, 'csvCell'], [
                    $event->id, $event->facility_id, $event->occurred_at, $event->source, $event->event_type,
                    $event->subject_type, $event->subject_id, $event->summary, $event->metadata,
                ]));
            }
            fclose($output);
        }, 'operations-events.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function changeState(Request $request, int $id, string $state)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $data = $request->validate(['note' => [$state === 'resolved' ? 'required' : 'nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($scope, $id, $state, $data) {
            $incident = NativeClientActivity::incidents(DB::table('operations_incidents'))->whereIn('facility_id', $scope->facilities()->select('id'))->where('id', $id)->lockForUpdate()->first();
            abort_unless($incident, 404);
            abort_if($incident->state === 'resolved', 422, 'Incident is already resolved.');
            $fields = $state === 'resolved'
                ? ['state' => 'resolved', 'resolved_by' => $scope->user()->id, 'resolved_at' => now(), 'resolution_note' => $data['note']]
                : ['state' => 'acknowledged', 'acknowledged_by' => $scope->user()->id, 'acknowledged_at' => now(), 'acknowledgement_note' => $data['note'] ?? null];
            DB::table('operations_incidents')->where('id', $id)->update($fields + ['updated_at' => now()]);
            $this->events->record((int) $incident->facility_id, (int) $scope->user()->id, 'web', 'incident.'.$state, 'incident', $id, 'Incident '.$state, ['incident_id' => $id]);
        });

        return back()->with('status', 'Incident '.$state.'.');
    }

    private function incidentQuery(ScopeAccess $scope, Request $request, array $filters)
    {
        return NativeClientActivity::incidents(DB::table('operations_incidents'))
            ->whereIn('facility_id', $scope->facilities()->select('id'))
            ->when($filters['facility_id'], fn ($q) => $q->where('facility_id', $filters['facility_id']))
            ->when($request->filled('state'), fn ($q) => $q->where('state', $request->query('state')))
            ->when($request->filled('severity'), fn ($q) => $q->where('severity', $request->query('severity')))
            ->when($request->filled('q'), fn ($q) => $q->where('summary', 'like', '%'.$request->query('q').'%'));
    }

    private function eventQuery(ScopeAccess $scope, Request $request, array $filters)
    {
        return NativeClientActivity::events(DB::table('operations_events'))
            ->where(fn ($q) => $q->whereIn('facility_id', $scope->facilities()->select('id'))
                ->when($scope->isSuper() && !$filters['facility_id'], fn ($q) => $q->orWhereNull('facility_id')))
            ->when($filters['facility_id'], fn ($q) => $q->where('facility_id', $filters['facility_id']))
            ->when($request->filled('from'), fn ($q) => $q->where('occurred_at', '>=', \Carbon\Carbon::parse($request->query('from'), \App\Support\ViewerClock::timezone())->startOfDay()->utc()->format('Y-m-d H:i:s')))
            ->when($request->filled('to'), fn ($q) => $q->where('occurred_at', '<', \Carbon\Carbon::parse($request->query('to'), \App\Support\ViewerClock::timezone())->startOfDay()->addDay()->utc()->format('Y-m-d H:i:s')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($nested) => $nested
                ->where('summary', 'like', '%'.$request->query('q').'%')
                ->orWhere('event_type', 'like', '%'.$request->query('q').'%')
                ->orWhereRaw("LOWER(REPLACE(REPLACE(REPLACE(event_type, '.', ' '), '_', ' '), '-', ' ')) LIKE ?", ['%'.mb_strtolower($request->query('q')).'%'])));
    }

    private function csvCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');
        return preg_match('/^\s*[=+\-@]/u', $cell) ? "'".$cell : $cell;
    }
}
