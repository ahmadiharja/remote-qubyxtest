<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\Facility;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Daily mail and attachments share the web's QA evidence and pending-task rules. */
final class DailyOperationsReport
{
    public function forFacility(int $facilityId): array
    {
        $facility = Facility::query()->whereNull('deleted_at')->findOrFail($facilityId);
        $timezone = TaskSyncPresentation::timezone($facility->timezone);
        $displays = Display::query()->where('active', 1)->where('is_deleted', 0)->whereNull('deleted_at')
            ->whereHas('workstation', fn ($w) => $w->whereNull('deleted_at')->whereHas('workgroup', fn ($g) => $g
                ->where('facility_id', $facilityId)->whereNull('deleted_at')))
            ->with('workstation.workgroup.facility')->get()->keyBy('id');
        $qa = app(QaStatusService::class);
        $qa->warm($displays);
        $states = $displays->map(fn ($d) => $qa->forDisplay($d));
        $counts = $states->countBy('result');
        $notOk = $displays->filter(fn ($d) => in_array($states[$d->id]['result'], ['failed', 'run_error'], true))
            ->map(fn ($d) => ['name'=>trim($d->manufacturer.' '.$d->model),'serial'=>$d->serial,
                'model'=>$d->model,'workstation'=>$d->workstation->name,'workgroup'=>$d->workstation->workgroup->name,
                'facility'=>$facility->name,'last_error_task'=>$states[$d->id]['result'] === 'failed' ? 'Failed QA evidence' : 'QA run error',
                'reason'=>$states[$d->id]['result'] === 'failed' ? 'Failed QA evidence' : 'QA run error'])->values()->all();
        $schedule = app(ScheduledTaskSummary::class)->forDisplays($displays, $timezone, PHP_INT_MAX);
        $today = CarbonImmutable::now($timezone)->toDateString();
        $due = []; $pending = []; $performed = [];
        foreach ($schedule['rows'] as $row) {
            $item = ['task_name'=>$row['name'],'display'=>$row['serial'],'workstation'=>$row['workstation'],
                'workgroup'=>$row['workgroup'],'facility'=>$row['facility'],'due_at'=>$row['due_label'],'scheduled_for'=>$row['due_label']];
            if ($row['due_timestamp'] <= now()->timestamp) $due[] = $item;
            elseif (substr($row['due_iso'], 0, 10) === $today) $pending[] = $item;
        }
        $histories = DB::table('histories')->whereIn('display_id', $displays->keys())->where('disabled', 0)->whereNull('deleted_at')
            ->where('time', '>=', CarbonImmutable::now($timezone)->startOfDay()->timestamp)
            ->where('time', '<', CarbonImmutable::now($timezone)->addDay()->startOfDay()->timestamp)->get();
        foreach ($histories as $history) {
            $d = $displays[$history->display_id];
            $performed[] = ['task_name'=>$history->name,'display'=>$d->serial,'workstation'=>$d->workstation->name,
                'performed_on'=>TaskSyncPresentation::time($history->time, $timezone, true),'next_due'=>'-'];
        }
        $linkedTasks = DB::table('native_history_task_links')->whereIn('history_id', $histories->pluck('id'))->pluck('task_id')->all();
        foreach (['tasks', 'qa_tasks'] as $table) {
            $rows = DB::table($table)->whereIn('display_id', $displays->keys())->where('deleted', 0)->whereNull('deleted_at')->get();
            foreach ($rows as $row) {
                if ($table === 'tasks' && in_array($row->id, $linkedTasks)) continue;
                $isQa = $table === 'qa_tasks';
                $last = $isQa ? $row->lastrundate : $row->lastrun;
                $ts = TaskSyncPresentation::timestamp($last, $timezone);
                if (!$ts || CarbonImmutable::createFromTimestampUTC($ts)->setTimezone($timezone)->toDateString() !== $today) continue;
                $d = $displays[$row->display_id];
                $row->record_type = $isQa ? 'qa_task' : 'task'; $row->fac_timezone = $timezone;
                if ($isQa) { $row->lastrun=$last; $row->nextrun=$row->nextdate; $row->status=$row->taskStatus; }
                $presentation = app(TaskSyncPresentation::class)->states($row);
                $performed[] = ['task_name'=>$isQa ? $row->name : (DB::table('task_types')->where('key', $row->type)->value('title') ?: $row->type),
                    'display'=>$d->serial,'workstation'=>$d->workstation->name,'performed_on'=>$presentation['lastRun'],'next_due'=>$presentation['nextRun'] ?: '-'];
            }
        }
        return ['date_label'=>CarbonImmutable::now($timezone)->format('d. M Y'),'timezone'=>$timezone,
            'summary'=>['total_displays'=>$displays->count(),'ok'=>$counts['pass'] ?? 0,
                'not_ok'=>($counts['failed'] ?? 0)+($counts['run_error'] ?? 0),'no_result'=>$counts['no_result'] ?? 0,
                'not_applicable'=>$counts['not_applicable'] ?? 0,'performed'=>count($performed),'pending'=>count($pending),'due'=>count($due)],
            'not_ok_displays'=>$notOk,'performed_tasks'=>$performed,'pending_tasks'=>$pending,'due_tasks'=>$due,
            'signals'=>['overdue'=>$schedule['counts']['overdue'],'dueToday'=>$schedule['counts']['due_today']]];
    }
}
