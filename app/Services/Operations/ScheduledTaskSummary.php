<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\ScheduleType;
use Illuminate\Database\Query\Builder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pending schedules, counted as tasks rather than display-level QA results. */
final class ScheduledTaskSummary
{
    /** Apply to QA rows joined to their current workstation. */
    public static function visibleQaTasks(Builder $query): Builder
    {
        $cutoff = now()->subDays(60)->toDateTimeString();

        return $query->where(fn ($q) => $q->where('workstations.last_connected', '>=', $cutoff)
            ->orWhere('qa_tasks.updated_at', '>=', $cutoff));
    }

    public function forScope(ScopeAccess $scope, array $filters): array
    {
        $displays = $scope->displays($filters['facility_id'], $filters['workgroup_id'], $filters['workstation_id'])
            ->where('active', 1)->when($filters['display_id'] ?? null,fn($q,$id)=>$q->whereKey($id))->with('workstation.workgroup.facility')->get()->keyBy('id');
        $timezone = \App\Support\ViewerClock::timezone($scope->user()->facility?->timezone ?: 'UTC');
        return $this->forDisplays($displays, $timezone);
    }

    public function forDisplays(\Illuminate\Support\Collection $displays, string $timezone = 'UTC', int $limit = 8): array
    {
        $displays = $displays->keyBy('id');
        $now = CarbonImmutable::now('UTC');
        $rows = collect();
        $startup = 0;
        $unknown = 0;
        $activationUnknown = 0;
        if ($displays->isNotEmpty()) {
            $query = DB::table('tasks as t')->leftJoin('task_types as tt', 'tt.key', '=', 't.type')
                ->whereIn('t.display_id', $displays->keys())->whereNotIn('t.display_id', Display::testingExclusions())
                ->where('t.deleted', 0)->whereNull('t.deleted_at')->where('t.disabled', 0)
                ->select(['t.activation_known', 't.id', 't.display_id', 't.type', 't.schtype', 't.nextrun', 't.lastrun', 't.startdate', 't.starttime', 'tt.title']);
            $hasReceipts = Schema::hasTable('native_task_deliveries');
            if ($hasReceipts) {
                $query->leftJoin('native_task_deliveries as receipt', 'receipt.task_id', '=', 't.id')
                    ->addSelect('t.sync', 'receipt.observed_at as delivery_observed_at');
            }
            $tasks = $query->get();
            if ($hasReceipts) {
                foreach ($tasks as $task) $task->ws_id = $displays[$task->display_id]->workstation_id;
                TaskSyncPresentation::markPerfectLum($tasks);
            }
            foreach ($tasks as $task) {
                if (TaskSyncPresentation::completedOnce($task)) continue;
                if (!(bool) ($task->activation_known ?? true)) { $activationUnknown++; continue; }
                if ((int) $task->schtype === ScheduleType::STARTUP) { $startup++; continue; }
                $due = TaskSyncPresentation::pendingTimestamp($task,
                    $displays[$task->display_id]->workstation?->workgroup?->facility?->timezone);
                if ($due <= 0) { $unknown++; continue; }
                $calibration = $task->type === 'cal';
                $rows->push($this->row($displays[$task->display_id], $task->id, $task->title ?: 'Scheduled task',
                    $calibration ? 'Calibration' : 'Scheduler', $due, $now,
                    route($calibration ? 'displays.calibration' : 'displays.scheduler', ['display_id' => $task->display_id,'task_family'=>'caltasks']), $timezone,
                    $hasReceipts && TaskSyncPresentation::awaitingResult($task, $due, $now->timestamp)));
            }
            $qa = self::visibleQaTasks(DB::table('qa_tasks')
                ->join('displays', 'displays.id', '=', 'qa_tasks.display_id')
                ->join('workstations', 'workstations.id', '=', 'displays.workstation_id'))
                ->whereIn('qa_tasks.display_id', $displays->keys())->whereNotIn('qa_tasks.display_id', Display::testingExclusions())
                ->whereNull('qa_tasks.deleted_at')->where('qa_tasks.deleted', 0)
                ->get(['qa_tasks.id', 'qa_tasks.display_id', 'qa_tasks.name', 'qa_tasks.nextdate']);
            foreach ($qa as $task) {
                if ((int) $task->nextdate <= 0 || (int) $task->nextdate >= 4294967295) { $unknown++; continue; }
                $rows->push($this->row($displays[$task->display_id], $task->id, $task->name ?: 'QA task', 'QA', (int) $task->nextdate, $now,
                    route('displays.scheduler', ['display_id' => $task->display_id,'task_family'=>'qatasks']), $timezone));
            }
        }
        return [
            'counts' => array_replace(['overdue' => 0, 'due_today' => 0, 'upcoming' => 0], $rows->countBy('state')->all()),
            'rows' => $rows->sortBy('due_timestamp')->take($limit)->values()->all(),
            'total' => $rows->count(), 'startup' => $startup, 'unknown' => $unknown, 'activation_unknown'=>$activationUnknown,
            'timezone' => $timezone,
            'observed_at' => $now,
        ];
    }

    private function row($display, int $id, string $name, string $kind, int $due, CarbonImmutable $now, string $url, string $viewerTimezone, bool $awaiting = false): array
    {
        $timezone = $display->workstation?->workgroup?->facility?->timezone ?: 'UTC';
        $local = CarbonImmutable::createFromTimestampUTC($due)->setTimezone($timezone);
        $state = $due <= $now->timestamp ? ($awaiting ? 'awaiting' : 'overdue')
            : ($local->toDateString() === $now->setTimezone($timezone)->toDateString() ? 'due_today' : 'upcoming');
        return ['id' => $id, 'display_id' => (int) $display->id, 'name' => $name, 'kind' => $kind, 'state' => $state,
            'display' => trim($display->manufacturer.' '.$display->model) ?: 'Display #'.$display->id,
            'serial' => $display->serial, 'workstation' => $display->workstation?->name,
            'facility' => $display->workstation?->workgroup?->facility?->name,
            'workgroup' => $display->workstation?->workgroup?->name,
            'due_timestamp' => $due, 'due_iso' => $local->setTimezone($viewerTimezone)->toIso8601String(), 'due_label' => $local->setTimezone($viewerTimezone)->format('d M Y · H:i'), 'url' => $url];
    }
}
