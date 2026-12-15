<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Display;
use App\Services\Operations\QaOverviewRows;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\ScopeSelection;
use App\Support\PerfectLumClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OverviewController extends Controller
{
    public function __construct(private readonly QaOverviewRows $overview)
    {
    }

    public function index(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $filters = ScopeSelection::fromRequest($request, $scope);
        $request->validate([
            'attention' => ['nullable', 'in:1'],
            'monitored' => ['nullable', 'in:1'],
            'schedule' => ['nullable', 'in:overdue'],
            'connection' => ['nullable', 'in:offline'],
        ]);
        $resultFilter = $request->query('result');
        abort_if($resultFilter !== null && !in_array($resultFilter, [
            'pass', 'failed', 'run_error', 'issue', 'no_result', 'not_tested', 'not_applicable',
        ], true), 422);

        $monitorOnly = $request->boolean('monitored');
        $selected = array_filter([
            'result' => $resultFilter, 'schedule' => $request->query('schedule'),
            'connection' => $request->query('connection'), 'attention' => $request->query('attention'),
        ]);
        $allDisplays = $scope->displays($filters['facility_id'], $filters['workgroup_id'], $filters['workstation_id'])
            ->where('active', 1)->whereHas('workstation', PerfectLumClient::workstations(...))
            ->when($monitorOnly, fn ($q) => $q->whereNotIn('displays.id', Display::testingExclusions()))
            ->with('workstation.workgroup.facility')->orderBy('id')->get();

        $allRows = $this->overview->forDisplays($allDisplays);
        $counts = $this->overview->counts($allRows);
        $filteredRows = $allRows;
        foreach ($selected as $key => $value) {
            $filteredRows = $filteredRows->filter(fn ($row) => $this->overview->matches($row, $key === 'attention' ? 'attention' : $value));
        }
        // Only the internal export request can override normal pagination.
        $perPage = $request->attributes->get('table_workspace_export') === true ? 10000 : 10;
        $page = min(LengthAwarePaginator::resolveCurrentPage(), max(1, (int) ceil($filteredRows->count() / $perPage)));
        $rows = $filteredRows->forPage($page, $perPage)->values();
        $displays = new LengthAwarePaginator($rows->pluck('display'), $filteredRows->count(), $perPage, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        // Reuse the status resolver's assignment and schedule counts for both summary and detail.
        $regulations = DB::table('workstation_preferences')->whereIn('workstation_id', $rows->pluck('display.workstation_id'))
            ->where('name', 'UsedRegulation')->pluck('value', 'workstation_id');
        $excluded = Display::testingExclusions()->whereIn('display_id', $rows->pluck('display.id'))->pluck('display_id')->flip();
        $nativeQa = $rows->mapWithKeys(function ($row) use ($regulations, $excluded) {
            $display = $row['display'];
            $status = $row['status'];
            $native = str_starts_with($status['policy_application'], 'native_');
            return [$display->id => [
                'display' => $display,
                'policy' => $native ? $status['effective_policy'] : null,
                'regulation' => $regulations[$display->workstation_id] ?? null,
                'delivery' => match ($status['policy_application']) {
                    'native_client_reported_matching' => 'matching',
                    'native_queued', 'native_pending' => 'queued',
                    'native_sent_unconfirmed' => 'sent',
                    'native_blocked' => 'blocked',
                    default => 'unmanaged',
                },
                'schedules' => $status['legacy_task_count'],
                'excluded' => $excluded->has($display->id),
            ]];
        });

        return view('operations.overview', [
            'nativeQa' => $nativeQa, 'title' => 'QA Overview', 'activeMenu' => 'QA Overview', 'canWrite' => $scope->canWrite(),
            'filters' => $filters, 'facilities' => $scope->facilities()->orderBy('name')->get(),
            'workgroups' => $scope->workgroups($filters['facility_id'])->orderBy('name')->get(),
            'workstations' => $scope->workstations($filters['facility_id'])
                ->where(PerfectLumClient::workstations(...))->orderBy('name')->get(),
            'rows' => $rows, 'displays' => $displays, 'counts' => $counts,
            'selected' => $selected, 'monitorOnly' => $monitorOnly,
        ]);
    }
}
