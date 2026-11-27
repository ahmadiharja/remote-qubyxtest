<?php

namespace App\Services\Operations;

use App\Models\Task;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Creation provenance is independent of the latest editor and sync receipt. */
final class TaskCreationOrigin
{
    public function record(Task $task, string $origin, ?int $actor = null): void
    {
        if (!in_array($origin, ['web', 'pc_client'], true)) throw new \InvalidArgumentException('Invalid task origin.');
        if (!Schema::hasTable('operations_events')) return;
        $task->loadMissing('display.workstation.workgroup');
        $station = $task->display?->workstation;
        $facilityId = $station?->workgroup?->facility_id;
        if (!$facilityId) return;
        // Callers hold the workstation lock inside the creation transaction.
        if (DB::table('operations_events')->where('subject_type', 'task')->where('subject_id', $task->id)
            ->where('event_type', 'task.created')->exists()) return;
        app(EventRecorder::class)->record((int) $facilityId, $actor, $origin, 'task.created', 'task', (int) $task->id,
            $origin === 'web' ? 'Manual task created in the web portal' : 'Manual task first uploaded by the PC client', [
                'task_id' => (int) $task->id, 'display_id' => (int) $task->display_id, 'workstation_id' => (int) $station->id,
            ]);
    }

    public function forRows(Collection $rows): array
    {
        if ($rows->isEmpty()) return [];
        $out = []; $rows = $rows->keyBy('id');
        if (Schema::hasTable('operations_events')) {
            $events = DB::table('operations_events')->where('subject_type', 'task')->whereIn('subject_id', $rows->keys())
                ->whereIn('event_type', ['task.created', 'calibration.additional_requested'])->orderBy('id')->get();
            foreach ($events as $event) {
                $row = $rows[$event->subject_id]; $meta = json_decode($event->metadata ?? '{}', true);
                if (isset($out[$row->id]) || (int) $event->facility_id !== (int) $row->fac_id || !is_array($meta)
                    || (int) ($meta['display_id'] ?? 0) !== (int) $row->display_id
                    || (int) ($meta['workstation_id'] ?? 0) !== (int) $row->ws_id) continue;
                if ($event->source === 'web') $out[$row->id] = $this->origin('web');
                elseif ($event->source === 'pc_client' && $event->event_type === 'task.created') $out[$row->id] = $this->origin('pc_client');
            }
        }
        // Existing web creations retain their creator ID after native receipts.
        // A native ID or sync flag alone cannot prove where a legacy task began.
        if (Schema::hasColumn('tasks', 'user_id')) {
            foreach (DB::table('tasks')->whereIn('id', $rows->keys())->where('user_id', '>', 0)->get(['id','display_id']) as $task) {
                if (!isset($out[$task->id]) && (int) $task->display_id === (int) $rows[$task->id]->display_id) $out[$task->id] = $this->origin('web');
            }
        }
        foreach ($rows as $row) $out[$row->id] ??= $this->origin('unknown');
        return $out;
    }

    private function origin(string $key): array
    {
        return match ($key) {
            'web' => ['key'=>'web', 'label'=>'Web', 'note'=>'Created in the web portal. Later PC sync or edits do not change its origin.'],
            'pc_client' => ['key'=>'pc_client', 'label'=>'PC client', 'note'=>'Created in the PC client. Later web edits do not change its origin.'],
            default => ['key'=>'unknown', 'label'=>'Origin not recorded', 'note'=>'Creation origin was not recorded for this existing task. Sync status does not establish its origin.'],
        };
    }
}
