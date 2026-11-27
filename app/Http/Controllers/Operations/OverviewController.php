<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\QaStatusService;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\ScopeSelection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class OverviewController extends Controller
{
    public function __construct(private readonly QaStatusService $status)
    {
    }

    public function index(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $filters = ScopeSelection::fromRequest($request, $scope);
        $query = $scope->displays($filters['facility_id'], $filters['workgroup_id'], $filters['workstation_id'])
            ->where('active', 1)->with('workstation.workgroup.facility');
        $allDisplays = $query->orderBy('id')->get();
        $this->status->warm($allDisplays);
        $allRows = $allDisplays->map(fn ($display) => ['display' => $display, 'status' => $this->status->forDisplay($display)]);
        $counts = array_count_values($allRows->pluck('status.result')->all());
        $needsAttention = static fn ($row) => in_array($row['status']['result'], ['failed', 'run_error'], true)
            || ($row['status']['result'] === 'no_result' && $row['status']['expected_count'] > 0)
            || in_array($row['status']['schedule'], ['overdue', 'due_today'], true)
            || in_array($row['status']['connection'], ['stale', 'unknown'], true)
            || $row['status']['policy_application'] === 'native_blocked'
            || collect($row['status']['program_tasks'] ?? [])->contains(fn ($task) => in_array($task['state'], ['blocked', 'conflict', 'needs_reschedule', 'web_override'], true));
        $attentionCount = $allRows->filter($needsAttention)->count();
        $request->validate(['attention' => ['nullable', 'in:1']]);
        $attention = $request->query('attention') === '1';
        $resultFilter = $request->query('result');
        abort_if($resultFilter !== null && !in_array($resultFilter, ['pass', 'failed', 'run_error', 'issue', 'no_result', 'not_applicable'], true), 422);
        $attentionRows = $attention ? $allRows->filter($needsAttention) : $allRows;
        $filteredRows = $resultFilter ? $attentionRows->filter(fn ($row) => $resultFilter === 'issue'
            ? in_array($row['status']['result'], ['failed', 'run_error'], true)
            : $row['status']['result'] === $resultFilter)->values() : $attentionRows->values();
        // Internal read-only table export: evaluate the scope once. A public
        // query parameter cannot change the ordinary page size.
        $perPage = $request->attributes->get('table_workspace_export') === true ? 10000 : 10;
        $page = min(LengthAwarePaginator::resolveCurrentPage(), max(1, (int) ceil($filteredRows->count() / $perPage)));
        $rows = $filteredRows->forPage($page, $perPage)->values();
        $displays = new LengthAwarePaginator($rows->pluck('display'), $filteredRows->count(), $perPage, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        $qaStations = $allDisplays->pluck('workstation')->unique('id');
        $resolver = app(\App\Services\Operations\NativePolicyResolver::class);
        $resolver->warm($qaStations);
        $qaPreferences = \Illuminate\Support\Facades\DB::table('workstation_preferences')->whereIn('workstation_id',$qaStations->pluck('id'))
            ->whereIn('name',['UsedRegulation','UsedClassification'])->get()->groupBy('workstation_id');
        $qaTargets = \Illuminate\Support\Facades\DB::table('operations_native_targets')->whereIn('workstation_id',$qaStations->pluck('id'))->where('kind','qa')->get()->keyBy('workstation_id');
        $qaCounts = \Illuminate\Support\Facades\DB::table('qa_tasks')->whereIn('display_id',$allDisplays->pluck('id'))->where('deleted',0)->whereNull('deleted_at')
            ->selectRaw('display_id, COUNT(*) as total')->groupBy('display_id')->pluck('total','display_id');
        $nativeQa = $rows->map(function($row) use($resolver,$qaPreferences,$qaTargets,$qaCounts) {
            $d=$row['display']; $w=$d->workstation; $p=$resolver->effectiveForWorkstation($w,'qa');
            return ['display'=>$d,'policy'=>$p,'regulation'=>($qaPreferences[$w->id] ?? collect())->firstWhere('name','UsedRegulation')?->value,
                'delivery'=>$p ? ($qaTargets[$w->id]->state ?? 'queued') : 'unmanaged','schedules'=>(int)($qaCounts[$d->id] ?? 0)];
        });

        return view('operations.overview', [
            'nativeQa' => $nativeQa, 'title' => 'QA Overview', 'activeMenu' => 'QA Overview', 'canWrite' => $scope->canWrite(),
            'filters' => $filters, 'facilities' => $scope->facilities()->orderBy('name')->get(),
            'workgroups' => $scope->workgroups($filters['facility_id'])->orderBy('name')->get(),
            'workstations' => $scope->workstations($filters['facility_id'])->orderBy('name')->get(),
            'rows' => $rows, 'displays' => $displays, 'counts' => $counts, 'scopeTotal' => $allDisplays->count(), 'resultFilter' => $resultFilter,
            'attention' => $attention, 'attentionCount' => $attentionCount,
        ]);
    }
}
