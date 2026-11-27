<?php

namespace App\Services\Operations;

use App\Models\ScheduleType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Pending schedules, counted as tasks rather than display-level QA results. */
final class ScheduledTaskSummary
{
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
            $tasks = DB::table('tasks as t')->leftJoin('task_types as tt', 'tt.key', '=', 't.type')
                ->whereIn('t.display_id', $displays->keys())->where('t.deleted', 0)->where('t.disabled', 0)
                ->get(['t.activation_known', 't.id', 't.display_id', 't.type', 't.schtype', 't.nextrun', 't.lastrun', 't.startdate', 't.starttime', 'tt.title']);
            foreach ($tasks as $task) {
                $due = (int) $task->nextrun;
                if ((int) $task->schtype === ScheduleType::ONCE && $due > 0 && (int) $task->lastrun >= $due) continue;
                if ($due <= 0 && (int) $task->lastrun > 0 && (int) $task->schtype === ScheduleType::ONCE) continue;
                if (!(bool) ($task->activation_known ?? true)) { $activationUnknown++; continue; }
                if ((int) $task->schtype === ScheduleType::STARTUP) { $startup++; continue; }
                if ($due <= 0 && (int) $task->lastrun <= 0 && $task->startdate && $task->starttime) {
                    try {
                        $due = CarbonImmutable::createFromFormat('!Y-m-d H:i', str_replace('.', '-', $task->startdate).' '.substr($task->starttime, 0, 5),
                            $displays[$task->display_id]->workstation?->workgroup?->facility?->timezone ?: 'UTC')->timestamp;
                    } catch (\Throwable) { $due = 0; }
                }
                if ($due <= 0) { $unknown++; continue; }
                $calibration = $task->type === 'cal';
                $rows->push($this->row($displays[$task->display_id], $task->id, $task->title ?: 'Scheduled task',
                    $calibration ? 'Calibration' : 'Scheduler', $due, $now,
                    route($calibration ? 'displays.calibration' : 'displays.scheduler', ['display_id' => $task->display_id,'task_family'=>'caltasks']), $timezone));
            }
            $qa = DB::table('qa_tasks')->whereIn('display_id', $displays->keys())->whereNull('deleted_at')
                ->where(fn ($q) => $q->whereNull('deleted')->orWhere('deleted', 0))->get(['id', 'display_id', 'name', 'nextdate']);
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

    private function row($display, int $id, string $name, string $kind, int $due, CarbonImmutable $now, string $url, string $viewerTimezone): array
    {
        $timezone = $display->workstation?->workgroup?->facility?->timezone ?: 'UTC';
        $local = CarbonImmutable::createFromTimestampUTC($due)->setTimezone($timezone);
        $state = $due <= $now->timestamp ? 'overdue'
            : ($local->toDateString() === $now->setTimezone($timezone)->toDateString() ? 'due_today' : 'upcoming');
        return ['id' => $id, 'name' => $name, 'kind' => $kind, 'state' => $state,
            'display' => trim($display->manufacturer.' '.$display->model) ?: 'Display #'.$display->id,
            'serial' => $display->serial, 'workstation' => $display->workstation?->name,
            'facility' => $display->workstation?->workgroup?->facility?->name,
            'workgroup' => $display->workstation?->workgroup?->name,
            'due_timestamp' => $due, 'due_iso' => $local->setTimezone($viewerTimezone)->toIso8601String(), 'due_label' => $local->setTimezone($viewerTimezone)->format('d M Y · H:i'), 'url' => $url];
    }
}
