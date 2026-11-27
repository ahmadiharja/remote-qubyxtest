<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\DB;

/** Explicit bridge for scheduler QA; displaying a pattern is never QA evidence. */
final class NativeQaEvidence
{
    public function forDisplays(array $ids): array
    {
        if (!$ids) return [];
        $result = [];
        $tasks = DB::table('tasks')->whereIn('display_id', $ids)->where('type', 'tqq')->where('deleted', 0)->get();
        foreach ($tasks as $task) {
            if (!empty($task->deleted_at)) continue;
            $result[$task->display_id]['expected'] = 1;
            if ((bool) ($task->activation_known ?? true) && empty($task->disabled) && (int) $task->nextrun > 0) {
                $result[$task->display_id]['due'][] = (int) $task->nextrun;
            }
        }
        $histories = DB::table('histories')->whereIn('display_id', $ids)->where('disabled', 0)->whereNull('deleted_at')
            ->where('time', '>', 0)->whereIn('result', [2, 3])
            ->where(fn ($q) => $q->where('name', 'like', '%TG18%')->orWhere('regulation', 'like', '%TG18%'))
            ->orderByRaw('CAST(time AS SIGNED) DESC')->orderByDesc('result')->orderByDesc('id')
            ->get(['id', 'display_id', 'name', 'regulation', 'time', 'result']);
        foreach ($histories as $history) {
            if (isset($result[$history->display_id]['evidence'])) continue;
            if (!preg_match('/\btg18[\s-]*qc\s+qa\s+test\b/i', $history->name.' '.$history->regulation)) continue;
            // Only completed status-bearing results qualify; skipped/cancelled never establish a pass.
            $result[$history->display_id]['expected'] = 1;
            $result[$history->display_id]['evidence'] = [
                'source' => 'native_history', 'id' => (int) $history->id, 'task_type' => 'tqq',
                'result' => match ((int) $history->result) { 2 => 'pass', 3 => 'failed', default => 'unknown' },
                'observed_at' => (int) $history->time, 'name' => $history->name,
            ];
        }
        return $result;
    }
}
