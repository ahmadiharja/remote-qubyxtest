<?php

namespace App\Services\Operations;

use App\Models\Workstation;
use App\Support\PerfectLumClient;
use App\Support\ViewerClock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** One independent result per scored check. Calibration and patterns are not QA passes. */
final class NativeQaEvidence
{
    /** Resolve legacy appname preferences once for the stations missing an application label. */
    public static function perfectLumDisplays(Collection $displays): Collection
    {
        $missing = $displays->filter(fn ($display) => trim((string) $display->workstation?->app) === '')
            ->pluck('workstation_id')->filter()->unique();
        $fallback = [];
        if ($missing->isNotEmpty()) {
            $stations = Workstation::query()->whereKey($missing->all());
            PerfectLumClient::workstations($stations);
            $fallback = array_fill_keys($stations->pluck('id')->all(), true);
        }
        return $displays->filter(fn ($display) => PerfectLumClient::matches($display->workstation?->app)
            || isset($fallback[$display->workstation_id]));
    }

    public function forDisplays(Collection $displays): array
    {
        $displays = $displays->keyBy('id');
        if ($displays->isEmpty()) return [];
        $ids = $displays->keys();
        $lum = self::perfectLumDisplays($displays);
        $result = [];
        $tasks = DB::table('tasks')->whereIn('display_id', $ids)->whereIn('type', ['con', 'vwl', 'tqq'])
            ->where('deleted', 0)->whereNull('deleted_at')->where('disabled', 0)->where('activation_known', 1)
            ->get(['id', 'display_id', 'type', 'schtype', 'lastrun', 'nextrun', 'startdate', 'starttime', 'disabled', 'activation_known']);
        foreach ($tasks as $task) {
            if ($task->type !== 'tqq' && !$lum->has($task->display_id)) continue;
            if (TaskSyncPresentation::completedOnce($task)) continue;
            $result[$task->display_id][$task->type] ??= [];
            $timezone = $displays[$task->display_id]->workstation?->workgroup?->facility?->timezone;
            $due = TaskSyncPresentation::pendingTimestamp($task, $timezone);
            $current = $result[$task->display_id][$task->type]['due'] ?? null;
            if ($due !== null && ($current === null || $due < $current)) {
                $result[$task->display_id][$task->type] = [
                    'due' => $due, 'task_id' => (int) $task->id,
                    'frequency' => array_search((int) $task->schtype, NativeDisplayProgram::FREQUENCIES, true) ?: null,
                ];
            }
        }
        $query = DB::table('histories')->whereIn('display_id', $ids)->where('disabled', 0)->whereNull('deleted_at')
            ->where('time', '>', 0)->whereIn('result', [2, 3])
            ->where(fn ($q) => $q->whereIn('type', [3, 11])->orWhere('name', 'like', '%TG18%')->orWhere('regulation', 'like', '%TG18%'))
            ->select(['id', 'display_id', 'type', 'name', 'regulation', 'time', 'header', 'result']);
        $cutoff = now()->timestamp + 300;
        foreach ($query->lazyById(500) as $history) {
            $type = match ((int) $history->type) {
                3 => 'con', 11 => 'vwl',
                1, 2, 10, 41 => null,
                default => preg_match('/\btg18[\s-]*qc\s+qa\s+test\b/i', $history->name.' '.$history->regulation) ? 'tqq' : null,
            };
            if (!$type || ($type !== 'tqq' && !$lum->has($history->display_id))) continue;
            $timezone = TaskSyncPresentation::timezone($displays[$history->display_id]->workstation?->workgroup?->facility?->timezone);
            $at = ViewerClock::historyTimestamp($history, $timezone);
            $old = $result[$history->display_id][$type]['evidence'] ?? null;
            // A simultaneous pass cannot establish recovery from a failure.
            if ($at > $cutoff || ($old && [$old['observed_at'], $old['result'] === 'failed', $old['id']]
                >= [$at, (int) $history->result === 3, (int) $history->id])) continue;
            $result[$history->display_id][$type]['evidence'] = [
                'source' => 'native_history', 'id' => (int) $history->id, 'task_type' => $type,
                'result' => (int) $history->result === 2 ? 'pass' : 'failed',
                'observed_at' => $at, 'name' => $history->name ?: NativeDisplayProgram::TASKS[$type],
            ];
        }
        return $result;
    }
}
