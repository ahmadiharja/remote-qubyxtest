<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Task;
use App\Models\QATask;
use App\Models\History;
use App\Services\PerfectLumCalendarClock;
use App\Models\ScheduleType;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\TaskSyncPresentation;
use App\Services\Operations\PerfectLumOnceStop;
use App\Support\PerfectLumClient;

class CalendarController extends Controller
{
    protected function positiveInt($value, int $fallback = 0): int
    {
        $value = (int) $value;

        return $value > 0 ? $value : $fallback;
    }

    protected function taskDayOfWeekList(Task $task): array
    {
        return collect((array) $task->dayofweek)
            ->map(fn ($value) => (int) $value)
            ->filter(fn ($value) => $value >= 1 && $value <= 7)
            ->values()
            ->all();
    }

    protected function taskMonthList(Task $task): array
    {
        return collect((array) $task->lmonthes)
            ->map(fn ($value) => (int) $value)
            ->filter(fn ($value) => $value >= 1 && $value <= 12)
            ->values()
            ->all();
    }

    protected function taskOccursOnDate(Task $task, Carbon $date, Carbon $startDate): bool
    {
        if ($date->lt($startDate)) {
            return false;
        }

        switch ((int) $task->schtype) {
            case ScheduleType::STARTUP:
                return false;

            case ScheduleType::ONCE:
                return $date->isSameDay($startDate);

            case ScheduleType::DAILY:
                if ((int) $task->nthflag === 0) {
                    $interval = $this->positiveInt($task->ndays, 1);
                    return $startDate->diffInDays($date) % $interval === 0;
                }

                $days = $this->taskDayOfWeekList($task);
                return empty($days) || in_array($date->dayOfWeekIso, $days, true);

            case ScheduleType::WEEKLY:
                $days = $this->taskDayOfWeekList($task);
                if (!empty($days) && !in_array($date->dayOfWeekIso, $days, true)) {
                    return false;
                }

                $interval = $this->positiveInt($task->nweeks, 1);
                $startWeek = $startDate->copy()->startOfWeek(Carbon::MONDAY);
                $currentWeek = $date->copy()->startOfWeek(Carbon::MONDAY);
                $weeksDiff = intdiv($startWeek->diffInDays($currentWeek), 7);

                return $weeksDiff % $interval === 0;

            case ScheduleType::MONTHLY:
                $allowedMonths = $this->taskMonthList($task);
                if (!empty($allowedMonths) && !in_array($date->month, $allowedMonths, true)) {
                    return false;
                }

                if ((int) $task->nthflag === 1) {
                    $dayOfMonth = $this->positiveInt($task->monthday, $startDate->day);
                    return $date->day === min($dayOfMonth, $date->daysInMonth);
                }

                $monthWeek = $this->positiveInt($task->monthweek, 0);
                $days = $this->taskDayOfWeekList($task);
                if ($monthWeek <= 0 || empty($days)) {
                    return false;
                }

                return $date->weekOfMonth === $monthWeek && in_array($date->dayOfWeekIso, $days, true);

            case ScheduleType::QUARTERLY:
            case ScheduleType::SEMIANNUAL:
            case ScheduleType::ANNUAL:
                $monthStep = match ((int) $task->schtype) {
                    ScheduleType::QUARTERLY => 3,
                    ScheduleType::SEMIANNUAL => 6,
                    ScheduleType::ANNUAL => 12,
                    default => 1,
                };

                $monthsDiff = (($date->year - $startDate->year) * 12) + ($date->month - $startDate->month);
                if ($monthsDiff < 0 || $monthsDiff % $monthStep !== 0) {
                    return false;
                }

                return $date->day === min($startDate->day, $date->daysInMonth);

            default:
                return false;
        }
    }

    protected function scheduledTaskOccurrenceTimestamps(Task $task, int $rangeStart, int $rangeEnd, string $displayTimezone): array
    {
        $startDateTime = $task->startdatetime?->copy();
        if (!$startDateTime) {
            return [];
        }

        $startDateTime = $startDateTime->setTimezone($displayTimezone);
        $rangeStartDay = Carbon::createFromTimestampUTC($rangeStart)->setTimezone($displayTimezone)->startOfDay();
        $rangeEndDay = Carbon::createFromTimestampUTC($rangeEnd)->setTimezone($displayTimezone)->endOfDay();

        if ((int) $task->schtype === ScheduleType::STARTUP) {
            return [];
        }

        if ((int) $task->schtype === ScheduleType::ONCE) {
            $due = (int) $task->nextrun ?: $startDateTime->getTimestamp();
            if ((int) $task->lastrun >= $due) return [];
            return $due >= $rangeStart && $due < $rangeEnd ? [$due] : [];
        }

        $cursor = $rangeStartDay->copy();
        $occurrences = [];
        $startDate = $startDateTime->copy()->startOfDay();

        while ($cursor->lte($rangeEndDay)) {
            if ($this->taskOccursOnDate($task, $cursor, $startDate)) {
                $occurrenceAt = $cursor->copy()->setTime($startDateTime->hour, $startDateTime->minute, $startDateTime->second);

                if ($occurrenceAt->timestamp >= max($rangeStart, (int) $task->nextrun) && $occurrenceAt->timestamp < $rangeEnd) {
                    $occurrences[] = $occurrenceAt->getTimestamp();
                }
            }

            $cursor->addDay();
        }

        return $occurrences;
    }

    protected function formatAbsoluteIso(?int $timestamp): ?string
    {
        if (!$timestamp || (int) $timestamp <= 0) {
            return null;
        }

        return Carbon::createFromTimestampUTC((int) $timestamp)->toIso8601String();
    }

    protected function formatClientWallClockIso(?int $timestamp): ?string
    {
        if (!$timestamp || (int) $timestamp <= 0) {
            return null;
        }

        return Carbon::createFromTimestampUTC((int) $timestamp)->format('Y-m-d\TH:i:s');
    }

    protected function staleQaTaskCutoff(): string
    {
        return now()->subDays(60)->toDateTimeString();
    }

    protected function resultLabel(?int $result): string
    {
        return match ((int) $result) {
            2 => 'Passed',
            3 => 'Failed',
            4 => 'Skipped',
            5 => 'Canceled',
            default => 'Unknown',
        };
    }

    protected function resultTone(?int $result): string
    {
        return match ((int) $result) {
            2 => 'success',
            3 => 'danger',
            4, 5 => 'warning',
            default => 'neutral',
        };
    }

    protected function latestDisplayHistorySummary(int $displayId, string $timezone, array &$cache): ?array
    {
        if (array_key_exists($displayId, $cache)) {
            return $cache[$displayId];
        }

        $history = History::query()
            ->where('display_id', $displayId)
            ->where('disabled', 0)->whereNull('deleted_at')
            ->orderByDesc('time')
            ->orderByDesc('id')
            ->first(['id', 'name', 'time', 'result', 'regulation', 'classification']);

        if (!$history) {
            return $cache[$displayId] = null;
        }

        return $cache[$displayId] = $this->buildHistorySummaryPayload($history, $timezone);
    }

    protected function buildHistorySummaryPayload(History $history, string $timezone): array
    {
        return [
            'id' => (int) $history->id,
            'name' => trim((string) $history->name) !== '' ? $history->name : 'History Report',
            'performedAtTs' => (int) $history->time,
            'performedAtIso' => $this->formatAbsoluteIso((int) $history->time),
            'performedAt' => Carbon::createFromTimestampUTC((int) $history->time)->setTimezone($timezone)->format('d M Y H:i'),
            'timezone' => $timezone,
            'resultLabel' => $this->resultLabel((int) $history->result),
            'resultTone' => $this->resultTone((int) $history->result),
            'regulation' => trim((string) $history->regulation) !== '' ? $history->regulation : null,
            'classification' => trim((string) $history->classification) !== '' ? $history->classification : null,
            'reportUrl' => \App\Support\ModalNavigation::url('history', $history->id),
            'printUrl' => url('histories/' . $history->id . '/preview'),
        ];
    }

    /** Keep a display's other runs separate from the scheduled task's evidence. */
    protected function perfectLumCalendarDetails(Collection $tasks): Collection
    {
        $candidates = $tasks;
        if ($candidates->isEmpty()) return collect();
        foreach ($candidates as $task) $task->ws_id = $task->display->workstation_id;
        TaskSyncPresentation::markPerfectLum($candidates);
        $verified = $candidates->where('perfectlum', true)->keyBy('id');
        if ($verified->isEmpty()) return collect();

        foreach ($verified as $task) {
            $task->fac_timezone = $task->display->workstation->workgroup->facility->timezone ?: 'UTC';
            $task->fac_id = $task->display->workstation->workgroup->facility_id;
        }
        $evidence = DB::table('native_task_deliveries')->whereIntegerInRaw('task_id', $verified->keys())
            ->where('deleted', 0)->get(['task_id', 'display_id', 'workstation_id', 'observed_at'])->keyBy('task_id');
        $links = \App\Services\Operations\PerfectLumRunReport::forTasks($verified);
        $reports = History::query()->whereIntegerInRaw('id', array_column($links, 'id'))
            ->get(['id', 'display_id', 'name', 'time', 'header', 'result', 'regulation', 'classification'])->keyBy('id');
        $presentation = app(TaskSyncPresentation::class);

        return $verified->map(function (Task $task) use ($evidence, $reports, $presentation, $links) {
            $receipt = $evidence->get($task->id);
            $task->delivery_observed_at = (int) $receipt?->workstation_id === (int) $task->ws_id
                && (int) $receipt?->display_id === (int) $task->display_id ? $receipt?->observed_at : null;
            $states = $presentation->states($task);
            $report = $reports->get($links[$task->id]['id'] ?? null);
            $summary = null;
            if ($states['lastRun'] && $report && (int) $report->display_id === (int) $task->display_id) {
                $report->time = \App\Support\ViewerClock::historyTimestamp($report, $task->fac_timezone);
                $summary = $this->buildHistorySummaryPayload($report, $states['timezone']);
            }

            return ['current'=>$states['current'], 'lastRun'=>$states['lastRun'], 'history'=>$summary,
                'note'=>$states['executionNote']];
        });
    }

    protected function perfectLumOccurrence(array $details, int $nextRun, int $occurrence): array
    {
        // Only the actual client reminder can be awaiting a result. Later dates are projections.
        $state = $occurrence === $nextRun ? $details['current']
            : ['key'=>'scheduled', 'label'=>'Scheduled', 'tone'=>'neutral'];

        return ['statusKey'=>$state['key'], 'status'=>$state['label'], 'statusLabel'=>$state['label'],
            'statusTone'=>$state['tone'], 'statusNote'=>$state['key'] === 'awaiting' ? $details['note'] : null,
            'lastRunLabel'=>$details['lastRun'] ?? 'Not recorded'];
    }

    public function index()
    {
        return view("calendar.index");
    }

    public function events(Request $request) {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $user = $scope->user();
        $role = $scope->isSuper() ? 'super' : $user->role;
        $request->validate(['start'=>['required','date'], 'end'=>['required','date','after:start'], 'task_family'=>['nullable','in:caltasks,qatasks'], 'display_id'=>['nullable','integer','min:1']]);

        // get timezone
        $timezone = $user->timezone;
        $start = Carbon::parse($request->input('start'),  $timezone)->getTimestamp();
        $end = Carbon::parse($request->input('end'),  $timezone)->getTimestamp();
        abort_if($end - $start > 366 * 86400, 422, 'Choose a calendar range of at most one year.');
        $displayIds = $scope->displays()->where('active', 1)->select('displays.id');

        if ($request->filled('display_id')) $displayIds->where('displays.id', (int) $request->input('display_id'));

        $res = [];
        $historySummaryCache = [];
        $clock = PerfectLumCalendarClock::forRequest($request);
        if ($role!='super') {
            //$tasksNextrun = auth()->user()->facility->tasks()->whereBetween('nextrun', [$start, $end])->whereNotIn('schtype', [2])->get();
            $tasksNextrun = $user->facility->tasks()
                ->has('display')
                ->where('tasks.deleted', 0)
                ->whereNull('tasks.deleted_at')->whereIn('tasks.display_id', clone $displayIds)
                ->where('tasks.disabled', 0)->where('tasks.activation_known', 1)
                ->where('tasks.nextrun', '>', 0)->where('tasks.nextrun', '<', $end)
                ->get();
        } else {
            //$tasksNextrun = Task::whereBetween('nextrun', [$start, $end])->whereNotIn('schtype', [2])->get();
            $tasksNextrun = Task::has('display')
                ->where('tasks.deleted', 0)
                ->whereNull('tasks.deleted_at')->whereIn('tasks.display_id', clone $displayIds)
                ->where('tasks.disabled', 0)->where('tasks.activation_known', 1)
                ->where('tasks.nextrun', '>', 0)->where('tasks.nextrun', '<', $end)
                ->get();
        }
        $tasksNextrun = $tasksNextrun->filter(function($task) {
            return (int) $task->display->preference('exclude') === 0;
        });
        $perfectLum = $this->perfectLumCalendarDetails($tasksNextrun);
        foreach ($tasksNextrun as $task) {
            if($task->taskType==NULL) Log::info('TaskType NULL for Task ID: '.$task->id);
            $displayTimezone = $task->display->workstation->workgroup->facility->timezone ?: $timezone;
            $details = $perfectLum[$task->id] ?? null;
            $lastRun = $details && !$details['lastRun'] ? null : $task->lastrun;
            $latestHistory = $details ? $details['history']
                : $this->latestDisplayHistorySummary((int) $task->display->id, $displayTimezone, $historySummaryCache);
            $data = [
                'display' => $task->display->serial,
                'workstation' => $task->display->workstation->name,
                'workgroup' => $task->display->workstation->workgroup->name,
                'facility' => $task->display->workstation->workgroup->facility->name,
                'tasktype' => $task->taskType?->title ?: $task->type,
                'testpattern' => $task->testPattern?->title ?? '',
                'schtype' => $task->scheduleType?->title ?? 'Unknown schedule',
                'startdate' => $task->startdate,
                'lastrun' => $lastRun,
                'nextrun' => $task->getNextrunString(),
                'disabled' => $task->disabledText,
                'status' => $task->statusText,
                'taskid' => $task->id,
                'isqa' => 0,
                'eventKind' => 'scheduled',
                'eventKindLabel' => 'Scheduled Task',
                'scheduleLabel' => $task->scheduleType->title ?? 'Manual',
                'lastRunTs' => (int) ($lastRun ?? 0),
                'lastRunIso' => $this->formatAbsoluteIso((int) ($lastRun ?? 0)),
                'nextRunTs' => (int) ($task->nextrun ?? 0),
                'nextRunIso' => $this->formatAbsoluteIso((int) ($task->nextrun ?? 0)),
                'lastRunLabel' => (int) $lastRun > 0
                    ? Carbon::createFromTimestampUTC((int) $lastRun)->setTimezone($displayTimezone)->format('d M Y H:i')
                    : 'Not recorded',
                'nextRunLabel' => $task->getNextrunString(),
                'statusLabel' => strip_tags((string) $task->statusText) ?: 'Unknown',
                'statusTone' => $this->resultTone((int) ($task->status ?? 0) === 0 ? 2 : 3),
                'historySummary' => $latestHistory,
                'historyReportsUrl' => $details ? route('history.reports', ['display_id'=>$task->display_id])
                    : url('histories-reports?display_id=' . $task->display->id),
                'schedulerUrl' => url('scheduler?display_id=' . $task->display->id),
                'displayUrl' => $details || PerfectLumClient::matches($task->display->workstation->app)
                    ? route('lum.display.show', ['id' => $task->display_id]) : null,
                'displayCalibrationUrl' => $details ? route('displays.calibration', ['display_id'=>$task->display_id])
                    : url('display-calibration?display_id=' . $task->display->id),

            ];
            if ($task->display && $task->display->preference('exclude') ) continue;
            $ws_info = $user->hasRole('super')?"\n(".$task->display->workstation->name."/".$task->display->model.")":'';
            $occurrenceTimestamps = $this->scheduledTaskOccurrenceTimestamps($task, $start, $end, $displayTimezone);

            foreach ($occurrenceTimestamps as $occurrenceTimestamp) {
                $occurrenceData = $details
                    ? $this->perfectLumOccurrence($details, (int) $task->nextrun, $occurrenceTimestamp) + $data
                    : $data;
                $occurrenceData['nextRunTs'] = $occurrenceTimestamp;
                $occurrenceData['nextRunIso'] = $this->formatAbsoluteIso($occurrenceTimestamp);
                $occurrenceData['nextRunLabel'] = Carbon::createFromTimestampUTC($occurrenceTimestamp)
                    ->setTimezone($displayTimezone)
                    ->format('d M Y H:i');

                $res[] = [
                    'id' => 'task_next_' . $task->id . '_' . $occurrenceTimestamp,
                    'title' => ($task->taskType?->title ?: $task->type).$ws_info,
                    'start' => $this->formatAbsoluteIso($occurrenceTimestamp),
                    'allDay' => false,
                    'editable' => false,
                    'className'=> $details ? ($occurrenceData['statusKey'] === 'due' ? 'event-red' : 'event-blue') : $task->statusEventColor,
                    'data' => $occurrenceData,
                ];
            }
        }

        /*if (auth()->user()->hasRole('admin')) {
            $tasksLastrun = auth()->user()->facility->tasks()->whereBetween('lastrun', [date($start), date($end)])->whereNotIn('schtype', [2])->get();
        } else {
            $tasksLastrun = Task::whereBetween('lastrun', [date($start), date($end)])->whereNotIn('schtype', [2])->get();
        }
        
        foreach ($tasksLastrun as $task) {
            $data = [
                'display' => $task->display->serial,
                'workstation' => $task->display->workstation->name,
                'workgroup' => $task->display->workstation->workgroup->name,
                'facility' => $task->display->workstation->workgroup->facility->name,
                'tasktype' => $task->taskType->title,
                'testpattern' => $task->testPattern->title,
                'schtype' => $task->scheduleType->title,
                'startdate' => $task->startdate,
                'lastrun' => $task->lastrun,
                'nextrun' => $task->nextrun,
                'disabled' => $task->disabledText,
                'status' => $task->statusText,


            ];
            $res[] = [
                'id' => 'task_last_' . $task->id,
                'title' => $task->taskType->title,
                'start' => $task->lastrun,
                'allDay' => false,
                'editable' => false,
                'url' => '/tasks/'.$task->id,
                'className'=> 'event-blue',
                'display' => $task->display->serial,
                'data' => $data,
            ];
        }*/

        $qaTaskCutoff = $this->staleQaTaskCutoff();

        // Get QA Tasks
        if ($role!='super') {
            $qatasks = $user->facility->qatasks()
                ->has('display')
                ->where('qa_tasks.deleted', 0)
                ->whereNull('qa_tasks.deleted_at')
                ->whereIn('qa_tasks.display_id', clone $displayIds)
                ->where('qa_tasks.nextdate', '>=', $start)->where('qa_tasks.nextdate', '<', $end)
                ->where(function ($query) use ($qaTaskCutoff) {
                    $query->where('qa_tasks.updated_at', '>=', $qaTaskCutoff)
                        ->orWhereHas('display.workstation', function ($workstationQuery) use ($qaTaskCutoff) {
                            $workstationQuery->whereNotNull('last_connected')
                                ->where('last_connected', '>=', $qaTaskCutoff);
                        });
                })
                ->get();
        } else {
            $qatasks = QATask::has('display')
                ->where('qa_tasks.deleted', 0)
                ->whereNull('qa_tasks.deleted_at')
                ->whereIn('qa_tasks.display_id', clone $displayIds)
                ->where('qa_tasks.nextdate', '>=', $start)->where('qa_tasks.nextdate', '<', $end)
                ->where(function ($query) use ($qaTaskCutoff) {
                    $query->where('qa_tasks.updated_at', '>=', $qaTaskCutoff)
                        ->orWhereHas('display.workstation', function ($workstationQuery) use ($qaTaskCutoff) {
                            $workstationQuery->whereNotNull('last_connected')
                                ->where('last_connected', '>=', $qaTaskCutoff);
                        });
                })
                ->get();
        }
        $qatasks = $qatasks->filter(function($task) {
            return (int) $task->display->preference('exclude') === 0;
        });
        foreach ($qatasks as $task) $task->ws_id = $task->display->workstation_id;
        TaskSyncPresentation::markPerfectLum($qatasks);
        foreach ($qatasks as $task) {
            $displayTimezone = $task->display->workstation->workgroup->facility->timezone ?: $timezone;
            $dateOnly = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $task->lastrundate) === 1;
            $lastRun = TaskSyncPresentation::timestamp($task->lastrundate, $displayTimezone);
            $lastLabel = $lastRun ? Carbon::createFromTimestampUTC($lastRun)->setTimezone($displayTimezone)->format($dateOnly ? 'd M Y' : 'd M Y H:i') : 'Not recorded';
            if ($lastRun && $dateOnly) $lastLabel .= ' · time not reported';
            // Legacy QA is scored by its own client status, with no native task/report foreign key.
            $latestHistory = $task->perfectlum ? null : $this->latestDisplayHistorySummary((int) $task->display->id, $displayTimezone, $historySummaryCache);
            $data = [
                'display' => $task->display->serial,
                'workstation' => $task->display->workstation->name,
                'workgroup' => $task->display->workstation->workgroup->name,
                'facility' => $task->display->workstation->workgroup->facility->name,
                'tasktype' => $task->name,
                'testpattern' => '',
                'schtype' => $task->freq,
                'startdate' => Carbon::createFromTimeStamp($task->nextdate, $timezone)->format('Y-m-d'),
                'lastrun' => $task->lastrundate,
                'nextrun' => $task->nextrun,
                'disabled' => $task->disabledText,
                'status' => $task->statusText,
                'taskid' => $task->id,
                'isqa' => 1,
                'eventKind' => 'scheduled',
                'eventKindLabel' => 'Scheduled Task',
                'scheduleLabel' => $task->freq ?: 'QA Task',
                'lastRunTs' => $dateOnly ? null : $lastRun,
                'lastRunIso' => $dateOnly ? null : $this->formatAbsoluteIso($lastRun),
                'nextRunTs' => (int) ($task->nextdate ?? 0),
                'nextRunIso' => $this->formatAbsoluteIso((int) ($task->nextdate ?? 0)),
                'lastRunLabel' => $lastLabel,
                'nextRunLabel' => Carbon::createFromTimestampUTC((int) $task->nextdate)->setTimezone($displayTimezone)->format('d M Y'),
                'statusLabel' => strip_tags((string) $task->statusText) ?: 'Unknown',
                'statusTone' => $this->resultTone((int) ($task->taskStatus ?? 0) === 0 ? 2 : 3),
                'historySummary' => $latestHistory,
                'historyReportsUrl' => url('histories-reports?display_id=' . $task->display->id),
                'schedulerUrl' => url('scheduler?display_id=' . $task->display->id),
                'displayUrl' => PerfectLumClient::matches($task->display->workstation->app)
                    ? route('lum.display.show', ['id' => $task->display->id]) : null,
                'displayCalibrationUrl' => url('display-calibration?display_id=' . $task->display->id),
            ];
            $res[] = [
                'id' => 'qa_task_' . $task->id,
                'title' => $task->name,
                'start' => Carbon::createFromTimeStamp($task->nextdate, $timezone)->format('Y-m-d'),
                'allDay' => true,
                'editable' => false,
               // 'url' => '/qatasks/'.$task->id,
                'className'=> 'event-blue',
                'backgroundColor' => 'blue',
                'display' => $task->display->serial,
                'data' => $data,
            ];
        }

        $historyQuery = History::query()
            ->has('display')
            ->whereIn('display_id', clone $displayIds)
            ->where('disabled', 0)->whereNull('deleted_at')
            ->whereIn('result', [2, 3, 4, 5]);
        $clock->constrain($historyQuery, $start, $end, legacyInclusiveEnd: false);

        if ($role != 'super') {
            $historyQuery->whereHas('display.workstation.workgroup.facility', function ($query) use ($user) {
                $query->where('id', $user->facility_id);
            });
        }

        $historyItems = $historyQuery
            ->with('display.workstation.workgroup.facility')
            ->orderBy('time')
            ->get()
            ->filter(function ($history) {
                return $history->display && (int) $history->display->preference('exclude') === 0;
            });

        $finishes = PerfectLumOnceStop::forRequest($request)?->calendarFinishes($historyItems) ?? [];
        foreach ($historyItems as $history) {
            $display = $history->display;
            $displayTimezone = $display->workstation->workgroup->facility->timezone ?: $timezone;
            $pilot = $clock->applies($display->workstation);
            if ($pilot) {
                $history = $clock->forDisplay($history, $displayTimezone);
            }
            if ($history->time < $start || $history->time >= $end) continue;
            $historySummary = $this->buildHistorySummaryPayload($history, $displayTimezone);
            $finish = $finishes[$history->id] ?? null;
            $last = $finish ?? (int) $history->time;
            $locationBits = [
                $display->workstation->workgroup->facility->name,
                $display->workstation->workgroup->name,
                $display->workstation->name,
                $display->serial,
            ];

            $res[] = [
                'id' => 'history_' . $history->id,
                'title' => $historySummary['name'],
                'start' => $this->formatAbsoluteIso((int) $history->time),
                'allDay' => false,
                'editable' => false,
                'className' => match ((int) $history->result) {
                    2 => 'event-green',
                    3 => 'event-red',
                    4, 5 => 'event-yellow',
                    default => 'event-blue',
                },
                'data' => [
                    'display' => $display->serial,
                    'workstation' => $display->workstation->name,
                    'workgroup' => $display->workstation->workgroup->name,
                    'facility' => $display->workstation->workgroup->facility->name,
                    'tasktype' => trim((string) $history->name) !== '' ? $history->name : 'History Report',
                    'testpattern' => '',
                    'schtype' => 'Completed',
                    'startdate' => Carbon::createFromTimestampUTC((int) $history->time)->setTimezone($displayTimezone)->format('Y-m-d'),
                    'lastrun' => $finish ?? $history->time,
                    'nextrun' => null,
                    'disabled' => $finish ? 'Disabled' : 'Enabled',
                    'status' => $historySummary['resultLabel'],
                    'taskid' => $history->id,
                    'isqa' => 1,
                    'eventKind' => 'completed',
                    'eventKindLabel' => 'Completed Task',
                    'scheduleLabel' => 'Completed',
                    'lastRunTs' => $last,
                    'lastRunIso' => $this->formatAbsoluteIso($last),
                    'lastRunLabel' => $finish
                        ? Carbon::createFromTimestampUTC($finish)->setTimezone($displayTimezone)->format('d M Y H:i:s')
                        : $historySummary['performedAt'],
                    'nextRunLabel' => 'Not scheduled',
                    'statusLabel' => $historySummary['resultLabel'],
                    'statusTone' => $historySummary['resultTone'],
                    'historySummary' => $historySummary,
                    'historyReportsUrl' => url('histories-reports?display_id=' . $display->id),
                    'schedulerUrl' => url('scheduler?display_id=' . $display->id),
                    'displayUrl' => PerfectLumClient::matches($display->workstation->app)
                        ? route('lum.display.show', ['id' => $display->id]) : null,
                    'displayCalibrationUrl' => url('display-calibration?display_id=' . $display->id),
                    'locationLabel' => implode(' / ', array_filter($locationBits)),
                ],
            ];
        }

        // The family tabs show schedules, keeping completed reports in History & Reports.
        if ($request->filled('task_family')) {
            $qaFamily = $request->input('task_family') === 'qatasks';
            $res = array_values(array_filter($res, static fn ($event) =>
                ($event['data']['eventKind'] ?? '') === 'scheduled'
                && (bool) ($event['data']['isqa'] ?? false) === $qaFamily
            ));
        }

        return $res;
    }
}
