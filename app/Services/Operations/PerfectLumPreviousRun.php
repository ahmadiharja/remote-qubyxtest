<?php

namespace App\Services\Operations;

use App\Models\Task;
use App\Models\Workstation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Diagnostic only. Never a task outcome, a report link, or an input to recurrence. */
final class PerfectLumPreviousRun
{
    private const EVENT = 'task.previous_display_run';

    public static function observe(Task $task, Workstation $station, int $previous): void
    {
        $facility = (int) $station->workgroup?->facility_id;
        if (!$facility || !Schema::hasTable('operations_events')) return;
        // CALTASKS holds the workstation lock. Repeated echoes must not add events.
        if (self::events($task->id, $facility)->exists()) return;
        if (!DB::table('native_task_deliveries')->where('task_id', $task->id)
            ->where('display_id', $task->display_id)->where('workstation_id', $station->id)
            ->whereNotNull('observed_at')->whereNull('execution_observed_at')->where('deleted', 0)->exists()) return;

        app(EventRecorder::class)->record($facility, null, 'pc_client', self::EVENT, 'task', (int) $task->id,
            'PerfectLum reported a display measurement from before this task was created.', [
                'display_id' => (int) $task->display_id, 'workstation_id' => (int) $station->id,
                'previous_display_run' => $previous,
            ]);
    }

    public static function forTask(object $row): ?int
    {
        if (!Schema::hasTable('operations_events')) return null;
        $meta = json_decode(self::events($row->id, $row->fac_id)->value('metadata') ?? '{}', true);
        if ((int) ($meta['display_id'] ?? 0) !== (int) $row->display_id
            || (int) ($meta['workstation_id'] ?? 0) !== (int) $row->ws_id) return null;
        $at = TaskSyncPresentation::timestamp($meta['previous_display_run'] ?? null);
        return $at && $at < TaskSyncPresentation::timestamp($row->created_at) ? $at : null;
    }

    private static function events(int $taskId, int $facility): \Illuminate\Database\Query\Builder
    {
        return DB::table('operations_events')->where('facility_id', $facility)
            ->where('subject_type', 'task')->where('subject_id', $taskId)
            ->where('source', 'pc_client')->where('event_type', self::EVENT);
    }
}
