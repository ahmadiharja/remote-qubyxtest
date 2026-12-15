<?php

namespace App\Services\Operations;

use App\Models\ScheduleType;
use App\Support\ViewerClock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Resolve only evidence already linked by sync. Never infer a run from a nearby timestamp. */
final class PerfectLumRunReport
{
    /** @return array<int,array> keyed by native task ID. Legacy QA IDs are a separate namespace. */
    public static function forTasks(Collection $rows, ?array $owners = null): array
    {
        $tasks = $rows->filter(fn ($row) => ($row->record_type ?? 'task') === 'task'
            && !empty($row->perfectlum) && TaskSyncPresentation::timestamp($row->lastrun ?? null))
            ->keyBy('id');
        if ($tasks->isEmpty()) return [];

        $owners ??= app(TaskScheduleSource::class)->forRows($tasks);
        // Limit each batch to the relevant run window, allowing a day either side
        // for legacy client wall clocks. Exact matching below uses decoded timestamps.
        $min = (int) $tasks->min('lastrun') - 2 * 86400;
        $max = (int) $tasks->max('lastrun') + 2 * 86400;
        $links = DB::table('native_history_task_links as l')
            ->join('histories as h', fn ($q) => $q->on('h.id', '=', 'l.history_id')->on('h.display_id', '=', 'l.display_id'))
            ->whereIntegerInRaw('l.task_id', $tasks->keys())->whereNull('h.deleted_at')
            ->where('h.disabled', 0)->whereIn('h.result', [2, 3])->whereBetween('h.time', [max(1, $min), $max])
            ->select(['l.task_id', 'h.id', 'h.name', 'h.type', 'h.display_id', 'h.header', 'h.result', 'h.time'])
            ->lazyById(250, 'h.id', 'id');

        $reports = [];
        foreach ($links as $link) {
            $task = $tasks->get($link->task_id);
            if (!$task || (int) $task->display_id !== (int) $link->display_id) continue;
            // Legacy OEM links can match "Calibration" inside "Calibration Conformance".
            // The two native conformance types identify their task in both directions.
            $taskKey = $task->task_type_key ?? $task->type ?? '';
            $compatible = match ((int) $link->type) {
                3 => $taskKey === 'con',
                11 => $taskKey === 'vwl',
                default => !in_array($taskKey, ['con', 'vwl'], true),
            };
            if (!$compatible) continue;
            $sourceZone = TaskSyncPresentation::timezone($task->fac_timezone ?? null);
            $at = ViewerClock::historyTimestamp($link, $sourceZone);
            $created = TaskSyncPresentation::timestamp($task->created_at ?? null);
            if ($at <= 0 || $at < ($created ?? 0)) continue;

            // Once calibrations can finish later than the report, when the operator clicks Finish.
            $once = (int) ($task->schedule_type_id ?? $task->schtype ?? -1) === ScheduleType::ONCE;
            $cal = in_array($taskKey, ['cal','awl'], true);
            $window = $once && $cal ? (($owners[$task->id]['key'] ?? '') === 'policy' ? 1800 : 120) : 10;
            $delay = (int) $task->lastrun - $at;
            if ($delay < 0 || $delay > $window) continue;
            if (($reports[$task->id]['timestamp'] ?? 0) > $at) continue;
            $reports[$task->id] = [
                'id' => (int) $link->id, 'name' => $link->name, 'timestamp' => $at,
                'at' => TaskSyncPresentation::time($at, $sourceZone, true),
                'result' => (int) $link->result === 2
                    ? ['label' => 'Passed', 'tone' => 'success']
                    : ['label' => 'Failed', 'tone' => 'danger'],
                'url' => url('history-reports?history_id='.$link->id),
                'pdf' => url('histories/'.$link->id.'/preview?download=1'),
            ];
        }
        return $reports;
    }

    /** QA schedules report pass/fail directly. Their IDs must never be joined to native task IDs. */
    public static function qaOutcome(object $row, array $states): ?array
    {
        if (($row->record_type ?? '') !== 'qa_task' || !$states['lastRun']) return null;
        return match ($states['execution']['key']) {
            'completed' => ['label' => 'Passed', 'tone' => 'success'],
            'failed' => ['label' => 'Failed', 'tone' => 'danger'],
            'error' => ['label' => 'Run error', 'tone' => 'danger'],
            default => null,
        };
    }
}
