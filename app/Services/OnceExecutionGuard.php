<?php

namespace App\Services;

use App\Models\ScheduleType;
use App\Models\Workstation;
use Illuminate\Support\Facades\DB;

/** Resolve display-wide timestamps before either delivery or scheduling consumes them. */
final class OnceExecutionGuard
{
    public const TYPES = ['cal', 'con', 'awl', 'vwl'];
    public const FINISH_DELAY = 10;

    public static function finishWindow(string $type): int
    {
        return match ($type) {
            'cal', 'awl' => 120,
            'con' => 30,
            default => self::FINISH_DELAY,
        };
    }

    public static function reportType(array $history): ?string
    {
        return match ((string) ($history['type'] ?? '')) {
            '2' => 'cal', '3' => 'con', '10' => 'awl', '11' => 'vwl',
            default => null,
        };
    }

    public static function filter(Workstation $station, array $batch): array
    {
        $hasRun = false;
        foreach ($batch as $row) {
            if (is_array($row) && empty($row['deleted']) && (int) ($row['lastrun'] ?? 0) > 0) {
                $hasRun = true;
                break;
            }
        }
        if (!$hasRun) return $batch;

        // One immutable snapshot for the whole upload. The owner can arrive last.
        $known = DB::table('tasks as t')->join('displays as d', 'd.id', '=', 't.display_id')
            ->where('d.workstation_id', $station->id)->whereNull('d.deleted_at')
            ->where('t.deleted', 0)->whereNull('t.deleted_at')
            ->whereIn('t.type', self::TYPES)->where('t.schtype', ScheduleType::ONCE)
            ->get(['t.id','t.type','t.client_id','t.lastrun','t.nextrun','t.disabled',
                't.startdate','t.starttime','d.client_id as screen']);
        $keys = $finished = $sameTime = $stops = $pending = $firstDue = [];
        foreach ($known as $task) {
            $prefix = $task->screen.':';
            $keys[$prefix.'s'.$task->id] = $task;
            if ($task->client_id) $keys[$prefix.'c'.$task->client_id] = $task;
            if (!$task->disabled && $task->nextrun > 0) {
                $group = $prefix.$task->type;
                $firstDue[$group] = min($firstDue[$group] ?? PHP_INT_MAX, (int) $task->nextrun);
            }
            if (!$task->nextrun && $task->lastrun && !$task->disabled) {
                $finished[$task->screen][$task->lastrun][$task->id] = true;
            }
        }
        foreach ($batch as $i => $row) {
            if (!is_array($row) || !empty($row['deleted']) || empty($row['lastrun'])) continue;
            $screen = (int) ($row['displayId'] ?? 0);
            $key = !empty($row['serverTaskId']) ? 's'.$row['serverTaskId'] : 'c'.($row['taskId'] ?? '');
            $task = $keys[$screen.':'.$key] ?? null;
            if (!$task || $task->disabled || (isset($row['type']) && $row['type'] !== $task->type)
                || (int) ($row['schtype'] ?? ScheduleType::ONCE) !== ScheduleType::ONCE
                || ($task->client_id && !empty($row['taskId']) && (int) $row['taskId'] !== (int) $task->client_id)
                || (isset($row['startdate']) && str_replace('.', '-', $row['startdate']) !== str_replace('.', '-', (string) $task->startdate))
                || (isset($row['starttime']) && substr($row['starttime'], 0, 5) !== substr((string) $task->starttime, 0, 5))) continue;

            $at = (int) $row['lastrun'];
            $sameTime[$screen][$at][$task->id] = true;
            if (!$task->nextrun || $at <= (int) $task->lastrun) continue;
            $pending[$i] = $task;
            if (isset($row['nextrun']) && (int) $row['nextrun'] === 0 && !filter_var($row['disabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $stops[$screen][$at][$task->id] = true;
            }
        }

        foreach ($pending as $i => $task) {
            $at = (int) $batch[$i]['lastrun'];
            $screen = $task->screen;
            $stop = $stops[$screen][$at] ?? [];
            $duplicate = count($sameTime[$screen][$at]) > 1;
            $uniqueStop = count($stop) === 1 && isset($stop[$task->id]);
            // A report is commonly saved a few seconds before Finish. A later
            // task-specific stop or a previously stored Finish owns that run.
            // A sibling can be uploaded alone before the actual Finish. If its
            // next run is still in the future and another schedule was due,
            // the display timestamp alone cannot identify an early execution.
            $otherDue = ($firstDue[$screen.':'.$task->type] ?? PHP_INT_MAX) <= $at;
            $copy = !$uniqueStop && ($duplicate || ($otherDue && $at < $task->nextrun
                && (int) ($batch[$i]['nextrun'] ?? 0) === (int) $task->nextrun));
            $window = $uniqueStop ? self::FINISH_DELAY : self::finishWindow($task->type);
            for ($offset = 0; !$copy && $offset <= $window; $offset++) {
                $other = $finished[$screen][$at + $offset] ?? [];
                if (!$uniqueStop || $offset > 0) $other += $stops[$screen][$at + $offset] ?? [];
                unset($other[$task->id]);
                $copy = (bool) $other;
            }
            if (!$copy) continue;
            $batch[$i]['lastrun'] = (int) $task->lastrun;
            unset($batch[$i]['status']);
            if (!filter_var($batch[$i]['disabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) $batch[$i]['nextrun'] = (int) $task->nextrun;
        }
        return $batch;
    }
}
