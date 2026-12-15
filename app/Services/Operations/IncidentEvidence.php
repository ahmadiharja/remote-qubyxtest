<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Support\PerfectLumClient;
use App\Support\ViewerClock;
use Illuminate\Support\Facades\DB;

/** Read-only client evidence, independent of the incident review workflow. */
final class IncidentEvidence
{
    public const REPORT_TYPES = [2, 3, 10, 11];

    public static function testKey(object $report): string
    {
        $name = trim((string) $report->name) ?: trim((string) $report->regulation);
        return $report->display_id.'|'.$report->type.'|'.mb_strtolower($name ?: 'history:'.$report->id);
    }

    public function __construct(private readonly ScheduledTaskSummary $schedules)
    {
    }

    public function forScope(ScopeAccess $scope, ?int $facilityId): array
    {
        // Resolve the authorized devices first. Combining the product and exclusion
        // subqueries can make MariaDB rescan preferences for each candidate.
        $displays = $scope->displays($facilityId)->where('active', 1)
            ->whereHas('workstation', fn ($query) => PerfectLumClient::workstations($query))
            ->with('workstation.workgroup.facility')->get()->keyBy('id');
        if ($displays->isNotEmpty()) {
            $excluded = Display::testingExclusions()->whereIntegerInRaw('display_id', $displays->keys())
                ->pluck('display_id');
            $displays = $displays->toBase()->except($excluded->all());
        }
        $schedule = $this->schedules->forDisplays($displays, ViewerClock::timezone(), PHP_INT_MAX);
        $rows = [];
        foreach ($schedule['rows'] as $task) {
            if ($task['state'] !== 'overdue') continue;
            $rows[] = [
                'state' => 'overdue', 'display' => $displays[$task['display_id']], 'name' => $task['name'],
                'at' => $task['due_timestamp'], 'url' => $task['url'], 'task_id' => $task['id'],
            ];
        }

        // Calibration and conformance are different tests, even when the client
        // gives them the same regulation. A skipped or excluded run clears neither.
        $tests = [];
        $cutoff = now()->timestamp + 300;
        $query = DB::table('histories')->whereIn('display_id', $displays->keys())
            ->whereNull('deleted_at')->where('disabled', 0)->where('time', '>', 0)
            ->whereIn('type', self::REPORT_TYPES)->whereIn('result', [2, 3])
            ->select(['id', 'display_id', 'type', 'name', 'regulation', 'result', 'time', 'header']);
        foreach ($query->lazyById(500) as $report) {
            $display = $displays[$report->display_id];
            $at = ViewerClock::historyTimestamp($report, TaskSyncPresentation::timezone($display->workstation->workgroup->facility->timezone));
            if ($at > $cutoff) continue;
            $name = trim((string) $report->name) ?: trim((string) $report->regulation);
            $key = self::testKey($report);
            $outcome = (int) $report->result === 3 ? 'failure' : 'pass';
            $old = $tests[$key][$outcome] ?? null;
            if ($outcome === 'failure') $tests[$key]['count'] = ($tests[$key]['count'] ?? 0) + 1;
            if (!$old || [$at, (int) $report->id] > [$old['at'], $old['id']]) {
                $tests[$key][$outcome] = ['at' => $at, 'id' => (int) $report->id, 'name' => $name, 'display' => $display];
            }
        }

        $failedRuns = 0;
        foreach ($tests as $test) {
            if (!isset($test['failure'])) continue;
            $failedRuns += $test['count'];
            $failure = $test['failure'];
            $pass = $test['pass'] ?? null;
            $recovered = $pass && $pass['at'] > $failure['at'];
            $rows[] = $failure + [
                'state' => $recovered ? 'passed_since' : 'failed', 'count' => $test['count'],
                'pass' => $recovered ? $pass : null,
                'url' => route('history.reports', ['history_id' => $failure['id']]),
            ];
        }
        $ordered = collect($rows)->sortBy(fn ($row) => match ($row['state']) {
            'failed' => [0, -$row['at']], 'overdue' => [1, $row['at']], default => [2, -$row['at']],
        })->values();

        return [
            'rows' => $ordered, 'failed_runs' => $failedRuns,
            'counts' => $ordered->countBy('state')->all() + ['failed' => 0, 'overdue' => 0, 'passed_since' => 0],
        ];
    }
}
