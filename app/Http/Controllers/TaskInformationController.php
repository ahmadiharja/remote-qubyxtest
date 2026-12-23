<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Operations\TaskSyncPresentation;
use App\Services\Operations\PerfectLumRunReport;
use App\Support\ViewerClock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class TaskInformationController extends Controller
{
    public function show(Request $request, string $kind, int $id, TaskSyncPresentation $presentation)
    {
        $user = User::find($request->session()->get('id'));
        abort_unless($user && $user->enabled && $user->status, 403);
        abort_unless(in_array($kind, ['task', 'qa_task'], true), 404);
        $qa = $kind === 'qa_task';
        $table = $qa ? 'qa_tasks' : 'tasks';
        $query = DB::table($table.' as t')->join('displays as d', 'd.id', '=', 't.display_id')
            ->join('workstations as w', 'w.id', '=', 'd.workstation_id')
            ->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')->join('facilities as f', 'f.id', '=', 'g.facility_id')
            ->where('t.id', $id)->where('t.deleted', 0)->whereNull('t.deleted_at')
            ->whereNull('d.deleted_at')->where('d.is_deleted', 0)->whereNull('w.deleted_at')->whereNull('g.deleted_at')->whereNull('f.deleted_at');
        if (!$user->hasRole('super')) {
            abort_unless((int) $user->facility_id > 0, 403);
            $query->where('f.id', $user->facility_id);
        }
        $row = $query->select(['t.*', 'f.id as fac_id', 'w.id as ws_id', 'f.timezone as fac_timezone', 'f.name as facility', 'g.name as workgroup', 'w.name as workstation', 'w.last_connected', 'd.manufacturer', 'd.model', 'd.serial'])->first();
        abort_unless($row, 404);
        $receipt = $qa ? null : DB::table('native_task_deliveries')->where('task_id', $id)->where('display_id', $row->display_id)->first();
        $row->record_type = $kind;
        TaskSyncPresentation::markPerfectLum(collect([$row]));
        // Older single-product schemas predate the workstation product column.
        $row->perfectlum ??= true;
        $row->delivery_sent_at = $receipt?->last_sent_at;
        $row->delivery_observed_at = $receipt?->observed_at;
        if (!$qa) \App\Services\Operations\PerfectLumOnceStop::forRequest($request)?->markStopped(collect([$row]));
        if ($qa) { $row->lastrun = $row->lastrundate; $row->nextrun = $row->nextdate; $row->status = $row->taskStatus; }
        $states = $presentation->states($row);
        $tz = $states['timezone'];
        if (TaskSyncPresentation::isMeasurement($row) && $states['lastRun']) {
            $states['lastRunExact'] = \Carbon\CarbonImmutable::createFromTimestampUTC((int) $row->lastrun)
                ->setTimezone($tz)->format('d M Y, H:i:s');
        } elseif (TaskSyncPresentation::isMeasurement($row) && $receipt?->observed_at && $row->user_id) {
            $previous = \App\Services\Operations\PerfectLumPreviousRun::forTask($row);
            if ($previous) {
                $states['clientLastExecution'] = \Carbon\CarbonImmutable::createFromTimestampUTC($previous)
                    ->setTimezone($tz)->format('d M Y, H:i:s');
            }
        }
        if (TaskSyncPresentation::isMeasurement($row) && $row->type === 'con' && $row->disabled && $row->user_id
            && $receipt?->observed_at && $receipt->execution_observed_at
            && (int) $receipt->last_observed_lastrun > (int) $row->lastrun
            && ($copy = \App\Services\Operations\PerfectLumConformanceEcho::forTask($row))) {
            $states['clientLastExecution'] = \Carbon\CarbonImmutable::createFromTimestampUTC($copy)
                ->setTimezone($tz)->format('d M Y, H:i:s');
            $states['clientDisplayEcho'] = true;
        }
        $owners = $qa ? [] : app(\App\Services\Operations\TaskScheduleSource::class)->forRows(collect([$row]));
        $history = $row->perfectlum
            ? ($states['lastRun'] ? (PerfectLumRunReport::forTasks(collect([$row]), $owners)[$id] ?? null) : null)
            : $this->legacyHistory($qa, $id, $row, $tz);
        $start = trim(($row->startdate ?? '').' '.($row->starttime ?? ''));
        $configured = TaskSyncPresentation::timestamp(str_replace('.', '-', $start), TaskSyncPresentation::timezone($row->fac_timezone));
        return response()->json([
            'id' => $id, 'kind' => $kind,
            'source' => $qa ? app(\App\Services\Operations\TaskScheduleSource::class)->manual('qa_task')
                : $owners[$id],
            'displayUrl' => route('lum.display.show', ['id' => $row->display_id]),
            'schedulerUrl' => route('displays.scheduler', $qa ? ['display_id'=>$row->display_id,'task_family'=>'qatasks'] : ['task_id'=>$id,'status_scope'=>'all']),
            'name' => $qa ? $row->name : (DB::table('task_types')->where('key', $row->type)->value('title') ?: $row->type),
            'display' => trim($row->manufacturer.' '.$row->model), 'serial' => $row->serial,
            'location' => [$row->facility, $row->workgroup, $row->workstation], 'states' => $states,
            'scheduleName' => $qa ? $row->freq : DB::table('schedule_types')->where('client_id', $row->schtype)->value('title'),
            'startsAt' => $qa ? null : ($row->perfectlum ? (TaskSyncPresentation::time($configured, $tz, true) ?? $start) : $start),
            'createdAt' => TaskSyncPresentation::time($row->created_at, $tz),
            'lastContact' => TaskSyncPresentation::time($row->last_connected, $tz),
            'lastSent' => TaskSyncPresentation::time($receipt?->last_sent_at, $tz),
            'lastReported' => TaskSyncPresentation::time($receipt?->observed_at, $tz),
            'attempts' => $receipt ? (int) $receipt->attempts : null,
            'history' => $history,
            ...($row->perfectlum ? ['outcome' => $history['result'] ?? PerfectLumRunReport::qaOutcome($row, $states)] : []),
            'historyUrl' => url('history-reports?display_id='.$row->display_id),
        ]);
    }

    /** Preserve the existing response for clients outside the PerfectLum workspace. */
    private function legacyHistory(bool $qa, int $id, object $row, string $tz): ?array
    {
        $history = $qa ? null : DB::table('native_history_task_links as l')->join('histories as h', 'h.id', '=', 'l.history_id')
            ->where('l.task_id', $id)->where('h.display_id', $row->display_id)->where('h.disabled', 0)->whereNull('h.deleted_at')
            ->orderByRaw('CAST(h.time AS UNSIGNED) DESC')->first(['h.id', 'h.name', 'h.time', 'h.header']);
        $historyTimestamp = $history
            ? ViewerClock::historyTimestamp($history, TaskSyncPresentation::timezone($row->fac_timezone))
            : null;
        return $history ? ['name' => $history->name, 'at' => TaskSyncPresentation::time($historyTimestamp, $tz, true), 'url' => url('history-reports?history_id='.$history->id)] : null;
    }
}
