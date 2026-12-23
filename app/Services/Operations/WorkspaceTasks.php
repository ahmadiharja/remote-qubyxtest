<?php

namespace App\Services\Operations;

use App\Models\ScheduleType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** One consistent task list for either a display or all displays on a single authorized workstation. */
final class WorkspaceTasks
{
    public function __construct(
        private readonly TaskSyncPresentation $presentation,
        private readonly TaskScheduleSource $sources,
    ) {}

    public function forDisplays(
        array $displayIds, int $workstationId, int $facilityId, string $sourceZone, string $timezone, bool $details,
    ): Collection {
        if (!$displayIds) return collect();

        $rows = DB::table('tasks as t')
            ->leftJoin('task_types as tt', 'tt.key', '=', 't.type')
            ->leftJoin('schedule_types as st', 'st.client_id', '=', 't.schtype')
            ->leftJoin('native_task_deliveries as d', fn ($q) => $q->on('d.task_id', '=', 't.id')
                ->on('d.display_id', '=', 't.display_id')->where('d.workstation_id', $workstationId))
            ->whereIn('t.display_id', $displayIds)->where('t.deleted', 0)->whereNull('t.deleted_at')
            ->whereNotNull('t.type')->whereNotNull('t.schtype')
            ->where(fn ($q) => $q->where('t.nextrun', '>', 0)->orWhere('t.lastrun', '>', 0)
                ->orWhere('t.schtype', ScheduleType::STARTUP)->orWhere('t.activation_known', 0)->orWhere('t.disabled', 1)
                ->orWhere(fn ($start) => $start->where('t.startdate', '!=', '')->where('t.starttime', '!=', '')))
            ->get(['t.*', 'tt.title as name', 'st.title as frequency', 'd.last_sent_at as delivery_sent_at', 'd.observed_at as delivery_observed_at']);

        foreach ($rows as $row) {
            $row->record_type = 'task';
            $row->ws_id = $workstationId;
            $row->fac_id = $facilityId;
            $row->perfectlum = true; // Both callers restrict the parent workstation to PerfectLum.
        }
        PerfectLumOnceStop::forRequest(request())?->markStopped($rows);
        $owners = $details ? $this->sources->forRows($rows) : [];
        foreach ($rows as $row) $row->fac_timezone = $sourceZone;
        $linked = $details ? PerfectLumRunReport::forTasks($rows, $owners) : [];
        $qa = ScheduledTaskSummary::visibleQaTasks(DB::table('qa_tasks')
            ->join('displays', 'displays.id', '=', 'qa_tasks.display_id')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id'))
            ->whereIn('qa_tasks.display_id', $displayIds)->where('qa_tasks.deleted', 0)->whereNull('qa_tasks.deleted_at')
            ->where(fn ($q) => $q->whereBetween('qa_tasks.nextdate', [1, 4294967294])
                ->orWhere(fn ($r) => $r->whereNotNull('qa_tasks.lastrundate')
                    ->whereNotIn('qa_tasks.lastrundate', ['', '0', '0000-00-00'])))
            ->get(['qa_tasks.id', 'qa_tasks.display_id', 'qa_tasks.name', 'qa_tasks.freq as frequency', 'qa_tasks.lastrundate as lastrun',
                'qa_tasks.nextdate as nextrun', 'qa_tasks.taskStatus as status', 'qa_tasks.created_at', 'qa_tasks.sync']);
        foreach ($qa as $row) $row->record_type = 'qa_task';

        return $rows->concat($qa)->map(function ($row) use ($owners, $linked, $sourceZone, $timezone) {
            $native = $row->record_type === 'task';
            $row->fac_timezone = $sourceZone;
            $owner = $native ? ($owners[$row->id] ?? null) : $this->sources->manual('qa_task');
            $state = $this->presentation->states($row);
            $status = $state['current'];
            if ($status['key'] === 'none' && !$state['lastRun']) {
                $status = ['key' => 'not_run', 'tone' => 'neutral', 'label' => match ($state['delivery']['key']) {
                    'pending' => 'Awaiting sync', 'sent' => 'Sent · unconfirmed', default => 'Not run',
                }];
            }
            $lastRun = $state['lastRun'];
            if ($lastRun && TaskSyncPresentation::isMeasurement($row)) {
                $lastRun = CarbonImmutable::createFromTimestampUTC((int) $row->lastrun)->setTimezone($timezone)->format('d M Y, H:i:s');
            }
            $report = $native && $lastRun ? ($linked[$row->id] ?? null) : null;
            $schedulerUrl = route('displays.scheduler', $native
                ? ['task_id' => $row->id, 'status_scope' => 'all', 'task_family' => 'caltasks']
                : ['display_id' => $row->display_id, 'task_family' => 'qatasks']);

            return [
                'id' => (int) $row->id, 'kind' => $row->record_type, 'displayId' => (int) $row->display_id,
                'name' => $row->name ?: (NativeDisplayProgram::TASKS[$row->type ?? ''] ?? 'Task'),
                'frequency' => $row->frequency ?: 'Not reported',
                'source' => $owner['name'] ?? $owner['label'] ?? null, 'status' => $status,
                'result' => $state['execution'], 'activation' => $state['activation'], 'delivery' => $state['delivery'],
                'lastTimestamp' => $lastRun ? TaskSyncPresentation::timestamp($row->lastrun, $sourceZone) : null,
                'lastRun' => $lastRun, 'nextRun' => $state['nextRun'], 'historyId' => $report['id'] ?? null,
                'outcome' => $report['result'] ?? PerfectLumRunReport::qaOutcome($row, $state),
                'schedulerUrl' => $schedulerUrl, 'dueTimestamp' => TaskSyncPresentation::pendingTimestamp($row),
                'created' => TaskSyncPresentation::timestamp($row->created_at ?? null) ?? 0,
            ];
        })->sortBy([['created', 'desc'], ['id', 'desc']])->values();
    }
}
