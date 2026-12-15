<?php

namespace App\Http\Controllers;
use App\Support\ViewerClock;

use Illuminate\Http\Request;
use DB;

class DashboardController extends Controller
{
    protected function applyCompletedOneShotTaskVisibilityGuard($query)
    {
        $createdEpoch = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%s', tasks.created_at) AS INTEGER)"
            : "TIMESTAMPDIFF(SECOND, '1970-01-01 00:00:00', tasks.created_at)";
        return $query->where(function ($q) use ($createdEpoch) {
            $q->whereNotIn('tasks.schtype', [
                    \App\Models\ScheduleType::STARTUP,
                    \App\Models\ScheduleType::ONCE,
                ])
                ->orWhere(function ($newDisabled) use ($createdEpoch) {
                    $newDisabled->where('tasks.disabled', 1)->whereNotNull('tasks.created_at')
                        ->whereRaw('tasks.lastrun < '.$createdEpoch);
                })
                ->orWhere('tasks.activation_known', 0)
                ->orWhereNull('tasks.lastrun')
                ->orWhere('tasks.lastrun', '<=', 0)
                ->orWhere(function ($activeOneShot) {
                    $activeOneShot->whereIn('tasks.schtype', [
                            \App\Models\ScheduleType::STARTUP,
                            \App\Models\ScheduleType::ONCE,
                        ])
                        ->where('tasks.nextrun', '>', 0);
                });
        });
    }

    protected function staleQaTaskCutoff(): string
    {
        return now()->subDays(60)->toDateTimeString();
    }

    protected function applyQaTaskVisibilityGuard($query)
    {
        $cutoff = $this->staleQaTaskCutoff();

        return $query->where(function ($q) use ($cutoff) {
            $q->where(function ($recentWorkstation) use ($cutoff) {
                $recentWorkstation->whereNotNull('workstations.last_connected')
                    ->where('workstations.last_connected', '>=', $cutoff);
            })->orWhere('qa_tasks.updated_at', '>=', $cutoff);
        });
    }

    protected function resolveRecordDueTimestamp($record): int
    {
        if (!(bool) ($record->activation_known ?? true) || (bool) ($record->disabled ?? false)) return 0;
        if (($record->record_type ?? null) === 'task' && (int) ($record->nextrun ?? 0) <= 0) {
            $startdate = trim((string) ($record->startdate ?? $record->startdate1 ?? ''));
            $starttime = trim((string) ($record->starttime ?? ''));
            if ($startdate !== '' && $starttime !== '') {
                try {
                    return \Carbon\Carbon::createFromFormat(
                        'Y-m-d H:i',
                        str_replace('.', '-', $startdate) . ' ' . substr($starttime, 0, 5),
                        $record->fac_timezone ?: config('app.timezone', 'UTC')
                    )->utc()->timestamp;
                } catch (\Throwable $e) {
                    // Fall through to the stored timestamp if the client payload is malformed.
                }
            }
        }

        $rawDueAt = (int) ($record->due_at ?? 0);
        if ($rawDueAt > 0) {
            return $rawDueAt;
        }

        if (($record->record_type ?? null) !== 'task') {
            return 0;
        }

        $startdate = trim((string) ($record->startdate ?? $record->startdate1 ?? ''));
        $starttime = trim((string) ($record->starttime ?? ''));
        if ($startdate === '' || $starttime === '') {
            return 0;
        }

        try {
            return \Carbon\Carbon::createFromFormat(
                'Y-m-d H:i',
                str_replace('.', '-', $startdate) . ' ' . substr($starttime, 0, 5),
                $record->fac_timezone ?: config('app.timezone', 'UTC')
            )->utc()->timestamp;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function formatRecordDueAt($record, int $timestamp): string
    {
        if (!(bool) ($record->activation_known ?? true)) return 'Activation not reported';
        if ((bool) ($record->disabled ?? false)) return 'Disabled';
        if ($timestamp <= 0) {
            return '-';
        }

        return \Carbon\Carbon::createFromTimestampUTC($timestamp)
            ->setTimezone(ViewerClock::timezone())
            ->format('d M Y H:i');
    }

    protected function hasCompletedSchedulerRun($record): bool
    {
        return ($record->record_type ?? '') === 'task'
            && in_array((int) ($record->schedule_type_id ?? $record->schtype ?? -1), [\App\Models\ScheduleType::STARTUP, \App\Models\ScheduleType::ONCE], true)
            && (int) ($record->lastrun ?? 0) > 0
            && (int) ($record->nextrun ?? 0) === 0;
    }

    /** Next due timestamp and display label shared by Scheduler and Calibrate Display. */
    protected function schedulerDuePresentation($record, string $displayTimezone): array
    {
        if ($this->hasCompletedSchedulerRun($record)) {
            return [0, 'Completed'];
        }

        // Display native schedule evidence without treating unknown activation as
        // enabled, due, or disabled. Never substitute configured start for nextrun.
        if (!(bool) ($record->activation_known ?? true)) {
            if ((int) ($record->schedule_type_id ?? $record->schtype ?? -1) === \App\Models\ScheduleType::STARTUP) {
                return [0, 'Client start-up'];
            }
            $reported = \App\Services\Operations\TaskSyncPresentation::timestamp($record->nextrun ?? null);
            return $reported
                ? [$reported, \Carbon\Carbon::createFromTimestampUTC($reported)->setTimezone($displayTimezone)->format('d M Y H:i')]
                : [0, 'Next run not reported'];
        }

        $timestamp = $this->resolveRecordDueTimestamp($record);
        $label = $this->formatRecordDueAt($record, $timestamp);
        if (($record->record_type ?? null) === 'task'
            && (int) ($record->schedule_type_id ?? $record->schtype ?? -1) === \App\Models\ScheduleType::STARTUP
            && (bool) ($record->activation_known ?? true) && !(bool) ($record->disabled ?? false) && !empty($record->startdate)
        ) {
            try {
                $label = \Carbon\Carbon::createFromFormat(
                    'Y-m-d',
                    str_replace('.', '-', (string) $record->startdate),
                    $record->fac_timezone ?: 'UTC'
                )->setTimezone($displayTimezone)->format('d M Y');
            } catch (\Throwable $e) {
                // Keep the standard due label if the stored start date is invalid.
            }
        }

        return [$timestamp, $label];
    }

    protected function shouldShowSchedulerLastExecution($record): bool
    {
        return in_array($record->record_type ?? null, ['task', 'qa_task'], true);
    }

    protected function schedulerLastRunTimestamp($record): int
    {
        $value = $record->lastrun ?? 0;
        if (is_numeric($value)) return max(0, (int) $value);
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}:\d{2})?\z/', (string) $value)) return 0;
        try { return max(0, \Carbon\Carbon::parse($value, 'UTC')->timestamp); }
        catch (\Throwable) { return 0; }
    }

    protected function formatSchedulerLastExecutionAt($record): ?string
    {
        if (!$this->shouldShowSchedulerLastExecution($record)) {
            return null;
        }

        $lastRun = $this->schedulerLastRunTimestamp($record);
        if ($lastRun <= 0) {
            return 'Never';
        }

        return \Carbon\Carbon::createFromTimestampUTC($lastRun)
            ->setTimezone(ViewerClock::timezone($record->fac_timezone ?: 'UTC'))
            ->format('d M Y H:i');
    }

    protected function resolveTaskTypeLabel(?string $taskTypeKey, ?string $taskName, ?string $recordType = null): string
    {
        $resolvedName = trim((string) ($taskName ?? ''));
        if ($resolvedName !== '') {
            return $resolvedName;
        }

        $fallbackMap = [
            'cal' => 'Calibration',
            'con' => 'Display Conformance',
            'awl' => 'Display Luminance Calibration',
            'vwl' => 'Display Luminance Conformance',
            'vun' => 'Display Verify Uniformity',
            'dtp' => 'Display Test Pattern',
            'ovt' => 'Online Visual Display Test',
            'mmi' => 'MQSA Monitor Inspection',
            'fbs' => 'Full Black Surface Test',
            'ela' => 'Everlight ANZ QA',
            'sur' => 'SMPTE US Rad',
            'icc' => 'Create ICC Profile',
        ];

        $key = trim((string) ($taskTypeKey ?? ''));
        if ($key !== '' && isset($fallbackMap[$key])) {
            return $fallbackMap[$key];
        }

        return trim((string) ($recordType ?? '')) !== '' ? (string) $recordType : 'Task';
    }

    protected function resolveReschedulableTaskTypeKey(?string $taskTypeKey, ?string $taskName): ?string
    {
        $key = trim((string) ($taskTypeKey ?? ''));
        if ($key !== '') {
            return $key;
        }

        $value = strtolower(trim((string) ($taskName ?? '')));
        if ($value === '') {
            return null;
        }

        if (str_contains($value, 'display test pattern')) return 'dtp';
        if (str_contains($value, 'mqsa')) return 'mmi';
        if (str_contains($value, 'everlight')) return 'ela';
        if (str_contains($value, 'full black surface')) return 'fbs';
        if (str_contains($value, 'smpte')) return 'sur';
        if (str_contains($value, 'create icc')) return 'icc';
        if (str_contains($value, 'calibration conformance') || str_contains($value, 'display conformance')) return 'con';
        if (str_contains($value, 'luminance calibration')) return 'awl';
        if (str_contains($value, 'luminance conformance')) return 'vwl';
        if (str_contains($value, 'uniformity')) return 'vun';
        if (str_contains($value, 'calibration')) return 'cal';

        return null;
    }

    protected function resolveSchedulerStatus($record, int $timestamp, bool $isPast): array
    {
        if (!(bool) ($record->activation_known ?? true)) return ['label' => 'Enabled state not reported', 'tone' => 'neutral'];
        if ((int) ($record->disabled ?? 0) === 1) return ['label' => 'Disabled', 'tone' => 'muted'];
        $lastRun = $this->schedulerLastRunTimestamp($record);
        if ($timestamp > 0 && $isPast) return ['label' => 'Due', 'tone' => 'danger'];
        if ($lastRun <= 0) {
            return ['label' => isset($record->sync) && !(int) $record->sync
                ? (!empty($record->delivery_sent_at) ? 'Sent · unconfirmed' : 'Awaiting sync') : 'Not run', 'tone' => 'muted'];
        }
        $status = (int) ($record->status ?? 0);
        return ['label' => [0 => 'Completed', 1 => 'Failed', 2 => 'Run Error'][$status] ?? 'Unknown',
            'tone' => $status === 0 ? 'success' : 'danger'];
    }

    protected function unresolvedFailedDisplaySummaries(array $displayRows): array
    {
        if (empty($displayRows)) {
            return [];
        }

        $displayIds = collect($displayRows)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($displayIds)) {
            return [];
        }

        $timezoneByDisplayId = collect($displayRows)
            ->mapWithKeys(function ($row) {
                $data = (array) $row;

                return [(int) ($data['id'] ?? 0) => $data['fac_timezone'] ?? config('app.timezone', 'UTC')];
            });

        $summaries = [];
        $seenTests = [];

        $historyRows = DB::table('histories')
            ->select(['id', 'display_id', 'name', 'regulation', 'result', 'time', 'header', 'steps', 'disabled'])
            ->whereIn('display_id', $displayIds)
            ->whereNull('deleted_at')
            ->where('time', '>', 0)
            ->orderBy('display_id')
            ->orderByDesc('time')
            ->orderByDesc('id')
            ->get();

        $historyRows = $historyRows->filter(fn ($row) => !$row->disabled && in_array((int) $row->result, [2, 3], true))->sortByDesc(fn ($row) => sprintf('%020d-%020d',
            ViewerClock::historyTimestamp($row, $timezoneByDisplayId->get((int) $row->display_id) ?: 'UTC'), $row->id));

        foreach ($historyRows as $history) {
            $displayId = (int) $history->display_id;
            $testKey = trim((string) ($history->regulation ?? ''));
            if ($testKey === '') {
                $testKey = trim((string) ($history->name ?? ''));
            }
            if ($testKey === '') {
                $testKey = 'history:' . (int) $history->id;
            }

            $compoundKey = $displayId . '|' . mb_strtolower($testKey);
            if (isset($seenTests[$compoundKey])) {
                continue;
            }
            $seenTests[$compoundKey] = true;

            if ((int) $history->result !== 3) {
                continue;
            }

            if (!isset($summaries[$displayId])) {
                $summaries[$displayId] = [
                    'display_id' => $displayId,
                    'unresolved_tests_count' => 0,
                    'latest_failed_history_name' => trim((string) ($history->name ?? '')) ?: $testKey,
                    'latest_failed_test_key' => $testKey,
                    'latest_failed_history_time' => ViewerClock::historyTimestamp($history, $timezoneByDisplayId->get($displayId) ?: 'UTC'),
                    'latest_failed_history_id' => (int) $history->id,
                    'unresolved_history_names' => [],
                    'unresolved_history_items' => [],
                ];
            }

            $summaries[$displayId]['unresolved_tests_count']++;
            $historyName = trim((string) ($history->name ?? '')) ?: $testKey;
            if ($historyName !== '') {
                $summaries[$displayId]['unresolved_history_names'][] = $historyName;
            }

            $steps = $history->steps;
            if (is_string($steps) && $steps !== '') {
                $decodedSteps = json_decode($steps, true);
                $steps = json_last_error() === JSON_ERROR_NONE ? $decodedSteps : [];
            }
            if (!is_array($steps)) {
                $steps = [];
            }

            $failedChecks = [];
            foreach ($steps as $step) {
                foreach (($step['questions'] ?? []) as $question) {
                    $answer = mb_strtolower(trim((string) ($question['answer'] ?? '')));
                    $reverse = mb_strtolower(trim((string) ($question['reverse'] ?? 'no')));
                    $isReverseQuestion = in_array($reverse, ['yes', '1', 'true'], true);
                    $isFailedAnswer = $isReverseQuestion ? $answer === 'yes' : $answer === 'no';
                    if (!$isFailedAnswer) {
                        continue;
                    }

                    $questionText = trim(html_entity_decode(strip_tags((string) ($question['text'] ?? $step['name'] ?? ''))));
                    if ($questionText !== '') {
                        $failedChecks[] = $questionText;
                    }
                }

                foreach (($step['scores'] ?? []) as $score) {
                    if (($score['answer'] ?? null) != 0) {
                        continue;
                    }

                    $questionText = trim(html_entity_decode(strip_tags((string) ($score['name'] ?? ''))));
                    if ($questionText !== '') {
                        $failedChecks[] = $questionText;
                    }
                }
            }

            $failedChecks = array_values(array_unique(array_map(function ($value) {
                $text = trim((string) $value);
                $text = preg_replace('/\s*[-\x{2013}\x{2014}]\s*(?:No|Not OK)$/u', '', $text);

                return trim((string) $text);
            }, $failedChecks)));

            $summaries[$displayId]['unresolved_history_items'][] = [
                'title' => $historyName !== '' ? $historyName : $testKey,
                'details' => $failedChecks,
                'historyId' => (int) $history->id,
                'performedAt' => (int) $history->time > 0
                    ? ViewerClock::historyAt($history, $timezoneByDisplayId->get($displayId) ?: 'UTC')
                        ->format('d M Y H:i')
                    : '-',
            ];

            if (ViewerClock::historyTimestamp($history, $timezoneByDisplayId->get($displayId) ?: 'UTC') > (int) $summaries[$displayId]['latest_failed_history_time']) {
                $summaries[$displayId]['latest_failed_history_name'] = $historyName;
                $summaries[$displayId]['latest_failed_test_key'] = $testKey;
                $summaries[$displayId]['latest_failed_history_time'] = ViewerClock::historyTimestamp($history, $timezoneByDisplayId->get($displayId) ?: 'UTC');
                $summaries[$displayId]['latest_failed_history_id'] = (int) $history->id;
            }
        }

        return $summaries;
    }

    protected function scopedDisplayRowsForDashboard(?int $facilityId = null): array
    {
        return DB::table('displays')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->join('display_preferences', function ($join) {
                $join->on('display_preferences.display_id', '=', 'displays.id')
                    ->where('display_preferences.name', '=', 'exclude')
                    ->where('display_preferences.value', '=', '0');
            })
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')
            ->when($facilityId, fn($q) => $q->where('workgroups.facility_id', $facilityId))
            ->select([
                'displays.id',
                'displays.manufacturer',
                'displays.model',
                'displays.serial',
                'displays.status',
                'displays.errors',
                'displays.updated_at',
                'displays.workstation_id',
                'workstations.name as ws_name',
                'workstations.workgroup_id as wg_id',
                'workgroups.name as wg_name',
                'workgroups.facility_id as fac_id',
                'facilities.name as fac_name',
                'facilities.timezone as fac_timezone',
            ])
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    protected function applyDashboardFailedDisplayMode(array $displayRows): array
    {
        $summaries = $this->unresolvedFailedDisplaySummaries($displayRows);

        return collect($displayRows)
            ->map(function (array $row) use ($summaries) {
                $summary = $summaries[(int) $row['id']] ?? null;
                $row['has_unresolved_failure'] = $summary !== null;
                $row['latest_failed_history_name'] = $summary['latest_failed_history_name'] ?? null;
                $row['latest_failed_history_time'] = $summary['latest_failed_history_time'] ?? null;
                $row['latest_failed_history_id'] = $summary['latest_failed_history_id'] ?? null;
                $row['unresolved_tests_count'] = $summary['unresolved_tests_count'] ?? 0;
                $row['unresolved_history_names'] = $summary['unresolved_history_names'] ?? [];
                $row['unresolved_history_items'] = $summary['unresolved_history_items'] ?? [];

                return $row;
            })
            ->all();
    }

    public function dashboard(Request $request){

        //$request->session()->put('id', '32');
        
        $data=array();
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role = $request->session()->get('role');
        
        //$workgroups_ids=\App\Models\Workgroup::where('user_id', $user_id)->pluck('id');
        //$workstations_ids=\App\Models\Workstation::whereIn('workgroup_id', $workgroups_ids)->pluck('id');
        
        //$displays_id=\App\Models\Display::whereIn('workstation_id', $workstations_ids)->pluck('id');

        $requestedFacilityId = $request->get('facility_id');
        $facility_id = $role === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;

        $dashboardDisplayRows = app(\App\Services\Operations\LiveRevision::class)->remember(
            'dashboard.display_rows.v2.' . md5(implode('|', [
                $user_id,
                $role ?: 'guest',
                $facility_id ?: 'all',
            ])),
            $facility_id ? (int) $facility_id : null,
            fn () => $this->applyDashboardFailedDisplayMode(
                $this->scopedDisplayRowsForDashboard($facility_id ? (int) $facility_id : null)
            )
        );
        $totalVisibleDisplays = count($dashboardDisplayRows);
        $d_fail = collect($dashboardDisplayRows)->filter(fn ($row) => (int) ($row['status'] ?? 0) !== 1)->count();
        $d_past_issue = collect($dashboardDisplayRows)->filter(fn ($row) => (int) ($row['status'] ?? 0) === 1 && !empty($row['has_unresolved_failure']))->count();
        $d_ok = max($totalVisibleDisplays - $d_fail, 0);
        
        $d_fail_recent=array(); $i=0;
            
        //$workstations=\App\Models\Workstation::whereIn('workgroup_id', $workgroups_ids)->count();
        $workstations = \App\Models\Workstation::when($facility_id, function ($q) use ($facility_id) {
            return $q->join('workgroups', 'workgroups.id', '=', 'workgroup_id')
                ->where('workgroups.facility_id', '=', $facility_id);
        })
            ->whereNull('workstations.deleted_at')
            ->count();

        $staleThreshold = now()->subDays(7);
        $stale_workstations = \App\Models\Workstation::query()
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->whereNull('workstations.deleted_at')
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', '=', $facility_id))
            ->where(function ($q) use ($staleThreshold) {
                $q->whereNull('workstations.last_connected')
                    ->orWhere('workstations.last_connected', '<', $staleThreshold);
            })
            ->count();
        
        //$display_ids=\App\Models\Display::whereIn('workstation_id', $workstations_ids)->pluck('id');
        
        
        //total due tasks
        $ids = request()->input('id') ? explode(',', request()->input('id')) : [];
        $nowTimestamp = now()->timestamp;

        $taskFallbackDueExpression = "COALESCE(
            UNIX_TIMESTAMP(CONVERT_TZ(
                STR_TO_DATE(CONCAT(REPLACE(tasks.startdate, '.', '-'), ' ', LEFT(tasks.starttime, 5)), '%Y-%m-%d %H:%i'),
                COALESCE(facilities.timezone, 'UTC'),
                '+00:00'
            )),
            UNIX_TIMESTAMP(STR_TO_DATE(CONCAT(REPLACE(tasks.startdate, '.', '-'), ' ', LEFT(tasks.starttime, 5)), '%Y-%m-%d %H:%i'))
        )";

        
        // Calculate due tasks count using direct joins so shared hosting does not
        // spend time on nested EXISTS chains for every dashboard hit.
        $tasksBase = DB::table('tasks')
            ->join('displays', 'displays.id', '=', 'tasks.display_id')
            ->join('display_preferences', function ($join) {
                $join->on('display_preferences.display_id', '=', 'displays.id')
                    ->where('display_preferences.name', '=', 'exclude')
                    ->where('display_preferences.value', '=', '0');
            })
            ->leftJoin('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->leftJoin('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->leftJoin('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->where('tasks.deleted', 0)
            ->where('tasks.disabled', 0)->where('tasks.activation_known', 1)
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')
            ->when($facility_id, function ($q) use ($facility_id) {
                return $q->where('workgroups.facility_id', '=', $facility_id);
            });

        $tasksBase = $this->applyCompletedOneShotTaskVisibilityGuard($tasksBase);

        $taskCountFast = (clone $tasksBase)
            ->where('tasks.nextrun', '>', 0)
            ->where('tasks.nextrun', '<=', $nowTimestamp)
            ->distinct('tasks.id')
            ->count('tasks.id');

        $taskCountFallback = (clone $tasksBase)
            ->where('tasks.nextrun', 0)
            ->whereNotNull('tasks.startdate')
            ->whereNotNull('tasks.starttime')
            ->where('tasks.startdate', '!=', '')
            ->where('tasks.starttime', '!=', '')
            ->select([
                DB::raw("'task' as record_type"),
                'tasks.id',
                'tasks.startdate',
                'tasks.starttime',
                'tasks.nextrun',
                DB::raw('0 as due_at'),
                'facilities.timezone as fac_timezone',
            ])
            ->get()
            ->filter(function ($task) use ($nowTimestamp) {
                $timestamp = $this->resolveRecordDueTimestamp($task);

                return $timestamp > 0 && $timestamp <= $nowTimestamp;
            })
            ->pluck('id')
            ->unique()
            ->count();

        $qaTasksCount = DB::table('qa_tasks')
            ->join('displays', 'displays.id', '=', 'qa_tasks.display_id')
            ->join('display_preferences', function ($join) {
                $join->on('display_preferences.display_id', '=', 'displays.id')
                    ->where('display_preferences.name', '=', 'exclude')
                    ->where('display_preferences.value', '=', '0');
            })
            ->leftJoin('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->leftJoin('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->where('qa_tasks.deleted', 0)
            ->whereNull('qa_tasks.deleted_at')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')
            ->where('qa_tasks.nextdate', '>', 0)
            ->where('qa_tasks.nextdate', '<=', $nowTimestamp)
            ->when($facility_id, function ($q) use ($facility_id) {
                return $q->where('workgroups.facility_id', '=', $facility_id);
            });

        $qaTasksCount = $this->applyQaTaskVisibilityGuard($qaTasksCount)
            ->distinct('qa_tasks.id')
            ->count('qa_tasks.id');

        $due_tasks = $taskCountFast + $taskCountFallback + $qaTasksCount;
        $due_tasks_recents = $due_tasks;
            
        $greetingName = explode(' ', trim($user->name ?? 'Administrator'))[0] ?: 'Administrator';

        return view('dashboard.dashboard', [
            'user' => $user,
            'welcomeRelease' => \App\Support\ReleaseWelcome::forUser($request, (int) $user->id),
            'greetingName' => $greetingName,
            'd_ok' => $d_ok,
            'd_fail' => $d_fail,
            'd_past_issue' => $d_past_issue,
            'workstations' => $workstations,
            'stale_workstations' => $stale_workstations,
            'due_tasks' => $due_tasks,
            'title' => 'Dashboard',
            'd_fail_recent' => $d_fail_recent,
            'due_tasks_recents' => $due_tasks_recents,
        ]);
    }

    public function hierarchy_modal_partial(Request $request)
    {
        return response()
            ->view('common.modals.hierarchical-location-modal')
            ->header('Cache-Control', 'private, max-age=120');
    }

    public function search(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        $role = $request->session()->get('role');

        $facilities = $role === 'super'
            ? \App\Models\Facility::orderBy('name')->get()
            : collect([$user->facility])->filter();

        return view('dashboard.search', [
            'title' => 'Search',
            'role' => $role,
            'facilities' => $facilities,
        ]);
    }

    public function api_global_search(Request $request)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $user = $scope->user();
        $user_id = (int) $user->id;
        $role = $scope->isSuper() ? 'super' : 'user';

        $query = trim((string) $request->get('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        $limit = max(4, min((int) $request->get('limit', 12), 20));
        $perType = max(2, (int) ceil($limit / 4));
        $like = '%'.$query.'%';
        $facilityId = $role === 'super' ? null : $user->facility_id;

        $facilities = DB::table('facilities')->whereNull('facilities.deleted_at')
            ->select([
                'facilities.id',
                'facilities.name',
                'facilities.location',
                'facilities.timezone',
            ])
            ->when($facilityId, fn ($q) => $q->where('facilities.id', $facilityId))
            ->where('facilities.name', 'like', $like)
            ->orderBy('facilities.name')
            ->limit($perType)
            ->get()
            ->map(fn ($item) => [
                'id' => 'facility-'.$item->id,
                'recordId' => (int) $item->id,
                'facilityId' => (int) $item->id,
                'type' => 'facility',
                'title' => $item->name,
                'subtitle' => collect([$item->location, $item->timezone])->filter()->implode(' • '),
                'url' => \App\Support\ModalNavigation::url('facility', $item->id),
            ]);

        $workgroups = DB::table('workgroups')->whereNull('workgroups.deleted_at')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')->whereNull('facilities.deleted_at')
            ->select([
                'workgroups.id',
                'workgroups.name',
                'workgroups.facility_id',
                'facilities.name as facility_name',
            ])
            ->when($facilityId, fn ($q) => $q->where('workgroups.facility_id', $facilityId))
            ->where('workgroups.name', 'like', $like)
            ->orderBy('workgroups.name')
            ->limit($perType)
            ->get()
            ->map(fn ($item) => [
                'id' => 'workgroup-'.$item->id,
                'recordId' => (int) $item->id,
                'facilityId' => (int) $item->facility_id,
                'facilityName' => $item->facility_name,
                'type' => 'workgroup',
                'title' => $item->name,
                'subtitle' => $item->facility_name,
                'url' => \App\Support\ModalNavigation::url('workgroup', $item->id),
            ]);

        $workstations = DB::table('workstations')->whereNull('workstations.deleted_at')->whereNull('workgroups.deleted_at')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')->whereNull('facilities.deleted_at')
            ->select([
                'workstations.id',
                'workstations.name',
                'workstations.workgroup_id',
                'workgroups.id as workgroup_id',
                'workgroups.name as workgroup_name',
                'facilities.id as facility_id',
                'facilities.name as facility_name',
            ])
            ->when($facilityId, fn ($q) => $q->where('workgroups.facility_id', $facilityId))
            ->where('workstations.name', 'like', $like)
            ->orderBy('workstations.name')
            ->limit($perType)
            ->get()
            ->map(fn ($item) => [
                'id' => 'workstation-'.$item->id,
                'recordId' => (int) $item->id,
                'facilityId' => (int) $item->facility_id,
                'facilityName' => $item->facility_name,
                'workgroupId' => (int) $item->workgroup_id,
                'workgroupName' => $item->workgroup_name,
                'type' => 'workstation',
                'title' => $item->name,
                'subtitle' => $item->workgroup_name.' • '.$item->facility_name,
                'url' => \App\Support\ModalNavigation::url('workstation', $item->id),
            ]);

        $displays = DB::table('displays')->whereNull('displays.deleted_at')->where('displays.is_deleted', 0)
            ->whereNull('workstations.deleted_at')->whereNull('workgroups.deleted_at')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')->whereNull('facilities.deleted_at')
            ->leftJoin('display_preferences as excluded_pref', function ($join) {
                $join->on('excluded_pref.display_id', '=', 'displays.id')
                    ->where('excluded_pref.name', '=', 'exclude')
                    ->where('excluded_pref.value', '=', '1');
            })
            ->select([
                'displays.id',
                'displays.manufacturer',
                'displays.model',
                'displays.serial',
                'workstations.name as workstation_name',
                'workgroups.name as workgroup_name',
                'facilities.name as facility_name',
            ])
            ->when($facilityId, fn ($q) => $q->where('workgroups.facility_id', $facilityId))
            ->where(function ($q) use ($like) {
                $q->where('displays.manufacturer', 'like', $like)
                    ->orWhere('displays.model', 'like', $like)
                    ->orWhere('displays.serial', 'like', $like);
            })
            ->whereNull('excluded_pref.id')
            ->orderBy('displays.manufacturer')
            ->orderBy('displays.model')
            ->orderBy('displays.serial')
            ->limit($perType)
            ->get()
            ->map(function ($item) {
                $title = trim(
                    collect([$item->manufacturer, $item->model])
                        ->filter()
                        ->implode(' ')
                );

                if ($item->serial) {
                    $title .= ($title ? ' ' : '').'('.$item->serial.')';
                }

                return [
                    'id' => 'display-'.$item->id,
                    'recordId' => (int) $item->id,
                    'facilityName' => $item->facility_name,
                    'workgroupName' => $item->workgroup_name,
                    'workstationName' => $item->workstation_name,
                    'type' => 'display',
                    'title' => $title ?: 'Display #'.$item->id,
                    'subtitle' => collect([$item->workstation_name, $item->workgroup_name, $item->facility_name])->filter()->implode(' • '),
                    'url' => \App\Support\ModalNavigation::url('display', $item->id, 'settings'),
                ];
            });

        $results = collect()
            ->merge($facilities)
            ->merge($workgroups)
            ->merge($workstations)
            ->merge($displays)
            ->take($limit)
            ->values();

        return response()->json([
            'data' => $results,
        ]);
    }
    
    public function update_sidebar(Request $request)
    {
        $user_id=$request->session()->get('id');
        $sidebar=$request->input('sidebar');
        
        $user=\App\Models\User::find($user_id);
        $user->sidebar=$sidebar;
        $user->save();
    }
   
    public function d_fail(Request $request)
    {
        return view('dashboard.d_fail', ['title' => 'Display Not Ok']);
    }
    
    public function d_ok(Request $request)
    {
        return view('dashboard.d_ok', ['title' => 'Display Ok']);
    }
    
    public function due_tasks(Request $request)
    {
        return view('dashboard.due_tasks', [
            'title' => 'Schedule Tasks',
            'role' => $request->session()->get('role'),
        ]);
    }

    public function client_monitor(Request $request)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        abort_unless($scope->isSuper(), 403);
        $role = 'super';

        return view('dashboard.client_monitor', [
            'title' => 'Client Monitor',
            'role' => $role,
        ]);
    }

    public function api_client_monitor(Request $request)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        abort_unless($scope->isSuper(), 403);

        $requestedFacilityId = $request->get('facility_id');
        $facilityId = ($requestedFacilityId !== null && $requestedFacilityId !== '') ? (int) $requestedFacilityId : null;
        $lineLimit = max(20, min((int) $request->get('line_limit', 48), 120));
        $staleMinutes = max(5, min((int) $request->get('stale_minutes', 15), 180));
        $now = now();
        $staleThreshold = (clone $now)->subMinutes($staleMinutes);

        $workstationsBase = DB::table('workstations')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->whereNull('workstations.deleted_at')
            ->whereNull('workgroups.deleted_at')
            ->whereNull('facilities.deleted_at')
            ->when($facilityId, fn($q) => $q->where('facilities.id', $facilityId));

        $displaysBase = DB::table('displays')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->whereNull('displays.deleted_at')
            ->where('displays.is_deleted', 0)
            ->whereNull('workstations.deleted_at')
            ->whereNull('workgroups.deleted_at')
            ->whereNull('facilities.deleted_at')
            ->when($facilityId, fn($q) => $q->where('facilities.id', $facilityId));

        $workstationsTotal = (int) (clone $workstationsBase)->count();
        $workstationsOnline = (int) (clone $workstationsBase)->where('workstations.last_connected', '>=', $staleThreshold)->count();
        $workstationsOffline = max(0, $workstationsTotal - $workstationsOnline);
        $displaysTotal = (int) (clone $displaysBase)->count();
        $displaysConnected = (int) (clone $displaysBase)->where('displays.connected', 1)->count();
        $displaysDisconnected = (int) (clone $displaysBase)->where('displays.connected', 0)->count();
        $displaysFailed = (int) (clone $displaysBase)->where('displays.status', 2)->count();

        $historyBase = DB::table('histories')
            ->join('displays', 'displays.id', '=', 'histories.display_id')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->whereNull('histories.deleted_at')
            ->whereNull('displays.deleted_at')
            ->where('displays.is_deleted', 0)
            ->whereNull('workstations.deleted_at')
            ->whereNull('workgroups.deleted_at')
            ->whereNull('facilities.deleted_at')
            ->when($facilityId, fn($q) => $q->where('facilities.id', $facilityId));

        $throughput = (clone $historyBase)
            ->whereBetween('histories.created_at', [$now->copy()->subMinutes(10), $now])
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN histories.result = 2 THEN 1 ELSE 0 END) as success_count,
                SUM(CASE WHEN histories.result <> 2 THEN 1 ELSE 0 END) as failed_count
            ')
            ->first();

        $oneThird = max(8, (int) ceil($lineLimit / 3));
        $oneQuarter = max(6, (int) ceil($lineLimit / 4));

        $events = collect();

        $heartbeatRows = (clone $workstationsBase)
            ->select([
                DB::raw('UNIX_TIMESTAMP(workstations.last_connected) as ts'),
                'workstations.id as workstation_id',
                'workstations.name as workstation_name',
                'workgroups.name as workgroup_name',
                'facilities.name as facility_name',
            ])
            ->whereNotNull('workstations.last_connected')
            ->orderBy('workstations.last_connected', 'desc')
            ->limit($oneThird)
            ->get();

        $events = $events->concat($heartbeatRows->map(function ($row) {
            return [
                'timestamp' => (int) ($row->ts ?? 0),
                'level' => 'INFO',
                'line' => sprintf(
                    '[HEARTBEAT] ws=%s(%d) wg=%s fac=%s',
                    $row->workstation_name ?: '-',
                    (int) $row->workstation_id,
                    $row->workgroup_name ?: '-',
                    $row->facility_name ?: '-'
                ),
            ];
        }));

        $displayRows = (clone $displaysBase)
            ->select([
                DB::raw('UNIX_TIMESTAMP(displays.updated_at) as ts'),
                'displays.id as display_id',
                'displays.connected',
                'displays.status',
                'displays.manufacturer',
                'displays.model',
                'displays.serial',
                'workstations.name as workstation_name',
                'workgroups.name as workgroup_name',
                'facilities.name as facility_name',
            ])
            ->whereNotNull('displays.updated_at')
            ->orderBy('displays.updated_at', 'desc')
            ->limit($oneThird)
            ->get();

        $events = $events->concat($displayRows->map(function ($row) {
            $connected = (int) $row->connected === 1;
            $failed = (int) $row->status === 2;
            $level = $connected ? ($failed ? 'WARN' : 'INFO') : 'WARN';
            $state = $connected ? 'CONNECTED' : 'DISCONNECTED';
            $status = $failed ? 'NOT_OK' : 'OK';
            $displayName = trim(($row->manufacturer ?? '') . ' ' . ($row->model ?? '') . ' (' . ($row->serial ?? '-') . ')');

            return [
                'timestamp' => (int) ($row->ts ?? 0),
                'level' => $level,
                'line' => sprintf(
                    '[DISPLAY] state=%s status=%s display=%d "%s" ws=%s wg=%s fac=%s',
                    $state,
                    $status,
                    (int) $row->display_id,
                    $displayName,
                    $row->workstation_name ?: '-',
                    $row->workgroup_name ?: '-',
                    $row->facility_name ?: '-'
                ),
            ];
        }));

        $historyRows = (clone $historyBase)
            ->select([
                'histories.id as history_id',
                'histories.time',
                'facilities.timezone as fac_timezone',
                'histories.result',
                'histories.name as history_name',
                'histories.header',
                'histories.levels',
                'histories.steps',
                'histories.measurements',
                'displays.id as display_id',
                'displays.manufacturer',
                'displays.model',
                'displays.serial',
                'workstations.name as workstation_name',
                'workgroups.name as workgroup_name',
                'facilities.name as facility_name',
            ])
            ->orderBy('histories.created_at', 'desc')
            ->orderBy('histories.id', 'desc')
            ->limit($oneQuarter)
            ->get();

        $events = $events->concat($historyRows->flatMap(function ($row) {
            $isOk = (int) $row->result === 2;
            $displayName = trim(($row->manufacturer ?? '') . ' ' . ($row->model ?? '') . ' (' . ($row->serial ?? '-') . ')');
            $payload = $row->measurements ?: ($row->steps ?: ($row->header ?: $row->levels));

            return collect([
                [
                    'timestamp' => \App\Support\ViewerClock::historyTimestamp($row, $row->fac_timezone ?: 'UTC'),
                    'level' => $isOk ? 'INFO' : 'WARN',
                    'line' => sprintf(
                        '[RESULT_%s] history=%d test="%s" display=%d "%s" ws=%s',
                        $isOk ? 'PASSED' : 'NOT_PASSED',
                        (int) $row->history_id,
                        $row->history_name ?: '-',
                        (int) $row->display_id,
                        $displayName,
                        $row->workstation_name ?: '-'
                    ),
                ],
                [
                    'timestamp' => \App\Support\ViewerClock::historyTimestamp($row, $row->fac_timezone ?: 'UTC'),
                    'level' => 'INFO',
                    'line' => sprintf(
                        '[STORED_REPORT] history=%d bytes~%d %s',
                        (int) $row->history_id,
                        strlen((string) $payload),
                        'stored data; not a network trace'
                    ),
                ],
            ]);
        }));

        $jobRows = DB::table('jobs')
            ->select([
                'created_at as ts',
                'id',
                'queue',
                'payload',
                'attempts',
            ])
            ->orderBy('id', 'desc')
            ->limit(max(4, (int) ceil($lineLimit / 8)))
            ->get();

        $events = $events->concat($jobRows->map(function ($row) {
            $payload = (string) ($row->payload ?? '');
            return [
                'timestamp' => (int) ($row->ts ?? 0),
                'level' => 'INFO',
                'line' => sprintf(
                    '[QUEUED_JOB] job=%d queue=%s attempts=%d bytes=%d %s',
                    (int) $row->id,
                    $row->queue ?: '-',
                    (int) $row->attempts,
                    strlen($payload),
                    'delivery not confirmed'
                ),
            ];
        }));

        $failedJobRows = DB::table('failed_jobs')
            ->select([
                DB::raw('UNIX_TIMESTAMP(failed_at) as ts'),
                'id',
                'queue',
                'payload',
            ])
            ->orderBy('id', 'desc')
            ->limit(4)
            ->get();

        $events = $events->concat($failedJobRows->map(function ($row) {
            $payload = (string) ($row->payload ?? '');
            return [
                'timestamp' => (int) ($row->ts ?? 0),
                'level' => 'ERROR',
                'line' => sprintf(
                    '[FAILED_JOB] failed_job=%d queue=%s bytes=%d %s',
                    (int) $row->id,
                    $row->queue ?: '-',
                    strlen($payload),
                    'delivery not confirmed'
                ),
            ];
        }));

        $notificationRows = DB::table('notifications')
            ->select([
                DB::raw('UNIX_TIMESTAMP(created_at) as ts'),
                'id',
                'type',
                'notifiable_id',
                'data',
            ])
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        $events = $events->concat($notificationRows->map(function ($row) {
            $payload = (string) ($row->data ?? '');
            return [
                'timestamp' => (int) ($row->ts ?? 0),
                'level' => 'INFO',
                'line' => sprintf(
                    '[STORED_NOTIFICATION] notif=%s user=%d type=%s bytes=%d %s',
                    $row->id ?: '-',
                    (int) ($row->notifiable_id ?? 0),
                    $row->type ?: '-',
                    strlen($payload),
                    'delivery not confirmed'
                ),
            ];
        }));

        $events->push([
            'timestamp' => $now->timestamp,
            'level' => 'INFO',
            'line' => sprintf(
                '[QUEUE_SNAPSHOT] jobs=%d failed_jobs=%d notifications=%d',
                $jobRows->count(),
                $failedJobRows->count(),
                $notificationRows->count()
            ),
        ]);

        $events = $events
            ->filter(fn($event) => (int) ($event['timestamp'] ?? 0) > 0)
            ->sort(function ($a, $b) {
                return ((int) ($b['timestamp'] ?? 0)) <=> ((int) ($a['timestamp'] ?? 0));
            })
            ->take($lineLimit)
            ->values()
            ->map(function ($event) {
                $timeLabel = \Carbon\Carbon::createFromTimestampUTC((int) $event['timestamp'])
                    ->setTimezone(\App\Support\ViewerClock::timezone())
                    ->format('Y-m-d H:i:s');

                return [
                    'timestamp' => (int) $event['timestamp'],
                    'level' => $event['level'],
                    'line' => sprintf('%s %-5s %s', $timeLabel, $event['level'], $event['line']),
                ];
            });

        return response()->json([
            'generated_at' => $now->toIso8601String(),
            'timezone' => \App\Support\ViewerClock::timezone(),
            'source' => 'Stored database activity; not a network trace or email delivery confirmation.',
            'summary' => [
                'workstations_total' => $workstationsTotal,
                'workstations_online' => $workstationsOnline,
                'workstations_offline' => $workstationsOffline,
                'displays_total' => $displaysTotal,
                'displays_connected' => $displaysConnected,
                'displays_disconnected' => $displaysDisconnected,
                'displays_failed' => $displaysFailed,
                'reports_received_10m_total' => (int) ($throughput->total ?? 0),
                'reports_received_10m_ok' => (int) ($throughput->success_count ?? 0),
                'reports_received_10m_fail' => (int) ($throughput->failed_count ?? 0),
            ],
            'terminal_lines' => $events->pluck('line'),
        ]);
    }

    public function api_due_tasks(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        $role = $request->session()->get('role');

        if (!$user) {
            return response()->json(['data' => [], 'total' => 0]);
        }

        $requestedFacilityId = $request->get('facility_id');
        $facility_id = $role === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;
        $display_id = $request->get('display_id');
        $search = trim((string) $request->get('search', ''));
        $terms = $search !== '' ? preg_split('/\s+/', $search) : [];
        $dueDate = trim((string) $request->get('due_date', ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            $dueDate = '';
        }
        $taskTypeFilter = mb_strtolower(trim((string) $request->get('task_type', '')));
        $taskTypeAliases = [
            'startup' => 'start-up',
            'start-up' => 'start-up',
            'once' => 'once',
            'daily' => 'daily',
            'weekly' => 'weekly',
            'monthly' => 'monthly',
            'quarterly' => 'quarterly',
            'semiannual' => 'semiannually',
            'semi-annually' => 'semiannually',
            'semiannually' => 'semiannually',
            'annually' => 'annually',
            'annual' => 'annually',
        ];
        $taskTypeFilter = $taskTypeAliases[$taskTypeFilter] ?? '';
        $limit = max(1, min((int) $request->get('limit', 10), 100));
        $page = max(1, (int) $request->get('page', 1));
        $offset = ($page - 1) * $limit;
        $nowTimestamp = now()->timestamp;
        $withoutTotal = $request->boolean('without_total');
        $cacheKey = null;

        if ($withoutTotal && $page === 1 && $limit <= 10 && !$display_id && $search === '' && $dueDate === '' && $taskTypeFilter === '') {
            $cacheKey = 'dashboard.api_due_tasks.v1.' . md5(implode('|', [
                $user_id,
                $role ?: 'guest',
                $facility_id ?: 'all',
                $limit,
            ]));

            $liveCacheRevision = app(\App\Services\Operations\LiveRevision::class)->stamp($facility_id ? (int) $facility_id : null);
            if ($cachedPayload = app(\App\Services\Operations\LiveRevision::class)->cached($cacheKey, $liveCacheRevision)) {
                return response()->json($cachedPayload);
            }
        }

        $taskFallbackDueExpression = "COALESCE(
            UNIX_TIMESTAMP(CONVERT_TZ(
                STR_TO_DATE(CONCAT(REPLACE(tasks.startdate, '.', '-'), ' ', LEFT(tasks.starttime, 5)), '%Y-%m-%d %H:%i'),
                COALESCE(facilities.timezone, 'UTC'),
                '+00:00'
            )),
            UNIX_TIMESTAMP(STR_TO_DATE(CONCAT(REPLACE(tasks.startdate, '.', '-'), ' ', LEFT(tasks.starttime, 5)), '%Y-%m-%d %H:%i'))
        )";
        $taskDueDateLocalExpression = "DATE(CONVERT_TZ(FROM_UNIXTIME(tasks.nextrun), '+00:00', COALESCE(facilities.timezone, 'UTC')))";
        $taskFallbackDueDateLocalExpression = "DATE(CONVERT_TZ(FROM_UNIXTIME({$taskFallbackDueExpression}), '+00:00', COALESCE(facilities.timezone, 'UTC')))";
        $qaDueDateLocalExpression = "DATE(CONVERT_TZ(FROM_UNIXTIME(qa_tasks.nextdate), '+00:00', COALESCE(facilities.timezone, 'UTC')))";

        $taskBase = DB::table('tasks')
            ->join('displays', 'tasks.display_id', '=', 'displays.id')
            ->join('workstations', 'displays.workstation_id', '=', 'workstations.id')
            ->join('workgroups', 'workstations.workgroup_id', '=', 'workgroups.id')
            ->join('facilities', 'workgroups.facility_id', '=', 'facilities.id')
            ->join('task_types', 'tasks.type', '=', 'task_types.key')
            ->join('schedule_types', 'tasks.schtype', '=', 'schedule_types.client_id')
            ->where('tasks.deleted', 0)
            ->where('tasks.disabled', 0)->where('tasks.activation_known', 1)
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->when($display_id, fn($q) => $q->where('tasks.display_id', $display_id))
            ->when(!empty($terms), function ($query) use ($terms) {
                $query->where(function ($query) use ($terms) {
                    foreach ($terms as $term) {
                        $query->where(function ($q) use ($term) {
                            $q->where('task_types.title', 'like', "%{$term}%")
                                ->orWhere('displays.manufacturer', 'like', "%{$term}%")
                                ->orWhere('displays.model', 'like', "%{$term}%")
                                ->orWhere('displays.serial', 'like', "%{$term}%")
                                ->orWhere('schedule_types.title', 'like', "%{$term}%")
                                ->orWhere('facilities.name', 'like', "%{$term}%")
                                ->orWhere('workstations.name', 'like', "%{$term}%")
                                ->orWhere('workgroups.name', 'like', "%{$term}%");
                        });
                    }
                });
            })
            ->when($taskTypeFilter !== '', function ($query) use ($taskTypeFilter) {
                $query->whereRaw('LOWER(schedule_types.title) = ?', [$taskTypeFilter]);
            });

        $taskBase = $this->applyCompletedOneShotTaskVisibilityGuard($taskBase);

        $qaBase = DB::table('qa_tasks')
            ->join('displays', 'qa_tasks.display_id', '=', 'displays.id')
            ->join('workstations', 'displays.workstation_id', '=', 'workstations.id')
            ->join('workgroups', 'workstations.workgroup_id', '=', 'workgroups.id')
            ->join('facilities', 'workgroups.facility_id', '=', 'facilities.id')
            ->where('qa_tasks.deleted', 0)
            ->whereNull('qa_tasks.deleted_at')
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->when($display_id, fn($q) => $q->where('qa_tasks.display_id', $display_id))
            ->when(!empty($terms), function ($query) use ($terms) {
                $query->where(function ($query) use ($terms) {
                    foreach ($terms as $term) {
                        $query->where(function ($q) use ($term) {
                            $q->where('qa_tasks.name', 'like', "%{$term}%")
                                ->orWhere('displays.manufacturer', 'like', "%{$term}%")
                                ->orWhere('displays.model', 'like', "%{$term}%")
                                ->orWhere('displays.serial', 'like', "%{$term}%")
                                ->orWhere('facilities.name', 'like', "%{$term}%")
                                ->orWhere('workstations.name', 'like', "%{$term}%")
                                ->orWhere('workgroups.name', 'like', "%{$term}%");
                        });
                    }
                });
            })
            ->when($taskTypeFilter !== '', function ($query) use ($taskTypeFilter) {
                $query->whereRaw('LOWER(qa_tasks.freq) = ?', [$taskTypeFilter]);
            });

        $qaBase = $this->applyQaTaskVisibilityGuard($qaBase);

        $taskDueFast = (clone $taskBase)
            ->where('tasks.nextrun', '>', 0)
            ->where('tasks.nextrun', '<=', $nowTimestamp)
            ->select([
                DB::raw("'task' as record_type"),
                'tasks.id', 'tasks.display_id',
                'tasks.type as task_type_key',
                'tasks.lastrun',
                'tasks.nextrun',
                'task_types.title as task_name',
                'schedule_types.title as schedule_name',
                DB::raw('NULL as startdate1'),
                DB::raw('NULL as startdate'),
                DB::raw('NULL as starttime'),
                DB::raw('tasks.nextrun as due_at'),
                DB::raw('tasks.nextrun as due_date_sort'),
                'displays.manufacturer', 'displays.model', 'displays.serial', 'displays.workstation_id',
                'workstations.id as ws_id', 'workstations.name as ws_name',
                'workgroups.id as wg_id', 'workgroups.name as wg_name',
                'facilities.id as fac_id',
                'facilities.name as fac_name',
                'facilities.timezone as fac_timezone',
                DB::raw('tasks.nextrun as computed_due_at'),
            ]);

        $taskDueFallback = (clone $taskBase)
            ->where('tasks.nextrun', 0)
            ->whereNotNull('tasks.startdate')
            ->whereNotNull('tasks.starttime')
            ->where('tasks.startdate', '!=', '')
            ->where('tasks.starttime', '!=', '')
            ->whereRaw($taskFallbackDueExpression . ' > 0')
            ->select([
                DB::raw("'task' as record_type"),
                'tasks.id', 'tasks.display_id',
                'tasks.type as task_type_key',
                'tasks.lastrun',
                'tasks.nextrun',
                'task_types.title as task_name',
                'schedule_types.title as schedule_name',
                DB::raw('NULL as startdate1'),
                'tasks.startdate',
                'tasks.starttime',
                DB::raw($taskFallbackDueExpression . ' as due_at'),
                DB::raw($taskFallbackDueExpression . ' as due_date_sort'),
                'displays.manufacturer', 'displays.model', 'displays.serial', 'displays.workstation_id',
                'workstations.id as ws_id', 'workstations.name as ws_name',
                'workgroups.id as wg_id', 'workgroups.name as wg_name',
                'facilities.id as fac_id',
                'facilities.name as fac_name',
                'facilities.timezone as fac_timezone',
                DB::raw($taskFallbackDueExpression . ' as computed_due_at'),
            ]);

        $qaDueRows = (clone $qaBase)
            ->where('qa_tasks.nextdate', '>', 0)
            ->where('qa_tasks.nextdate', '<=', $nowTimestamp)
            ->select([
                DB::raw("'qa_task' as record_type"),
                'qa_tasks.id', 'qa_tasks.display_id',
                DB::raw('NULL as task_type_key'),
                DB::raw('0 as lastrun'),
                DB::raw('qa_tasks.nextdate as nextrun'),
                'qa_tasks.name as task_name',
                'qa_tasks.freq as schedule_name',
                DB::raw("'2019-08-27 00:00' as startdate1"),
                DB::raw('NULL as startdate'),
                DB::raw('NULL as starttime'),
                'qa_tasks.nextdate as due_at',
                'qa_tasks.nextdate as due_date_sort',
                'displays.manufacturer', 'displays.model', 'displays.serial', 'displays.workstation_id',
                'workstations.id as ws_id', 'workstations.name as ws_name',
                'workgroups.id as wg_id', 'workgroups.name as wg_name',
                'facilities.id as fac_id',
                'facilities.name as fac_name',
                'facilities.timezone as fac_timezone',
                DB::raw('qa_tasks.nextdate as computed_due_at'),
            ]);

        $taskDueRows = DB::query()
            ->fromSub($taskDueFast->unionAll($taskDueFallback), 'task_due_rows');

        $qaDueRowsScoped = DB::query()
            ->fromSub($qaDueRows, 'qa_due_rows');

        $allDueRows = (clone $taskDueRows)->unionAll(clone $qaDueRowsScoped);

        $rows = DB::query()
            ->fromSub($allDueRows, 'all_due_rows')
            ->orderByDesc('computed_due_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($record) {
                $timestamp = $this->resolveRecordDueTimestamp($record);
                $record->computed_due_at = $timestamp;
                $record->due_at = $timestamp;

                return $record;
            })
            ->filter(function ($record) use ($nowTimestamp, $dueDate) {
                $timestamp = (int) ($record->computed_due_at ?? 0);
                if ($timestamp <= 0 || $timestamp > $nowTimestamp) {
                    return false;
                }

                if ($dueDate === '') {
                    return true;
                }

                $timezone = $record->fac_timezone ?: config('app.timezone', 'UTC');

                return \Carbon\Carbon::createFromTimestampUTC($timestamp)
                    ->setTimezone($timezone)
                    ->toDateString() === $dueDate;
            })
            ->sort(function ($a, $b) {
                $dueA = (int) ($a->computed_due_at ?? 0);
                $dueB = (int) ($b->computed_due_at ?? 0);
                if ($dueA === $dueB) {
                    return (int) ($b->id ?? 0) <=> (int) ($a->id ?? 0);
                }

                return $dueB <=> $dueA;
            })
            ->values();

        $total = $withoutTotal ? null : $rows->count();
        $rows = $rows->slice($offset, $limit)->values();

        $formattedData = $rows->map(function ($record) {
            $mfg = $record->manufacturer ?? '';
            $mod = $record->model ?? '';
            $ser = $record->serial ?? '';
            $displayName = trim($mfg . ' ' . $mod . ' (' . $ser . ')');

            $dueAtTimestamp = (int) ($record->computed_due_at ?? 0);
            $dueAtFormatted = $this->formatRecordDueAt($record, $dueAtTimestamp);

            $isPast = false;
            $isToday = false;
            $diffForHumans = '-';
            if ($dueAtTimestamp) {
                $dueObj = \Carbon\Carbon::createFromTimestampUTC($dueAtTimestamp)
                    ->setTimezone($record->fac_timezone ?: config('app.timezone', 'UTC'));
                $isPast = $dueObj->isPast();
                $isToday = $dueObj->isToday();
                $diffForHumans = $isPast ? $dueObj->diffForHumans() : 'Not overdue';
            }

            $rescheduleTaskTypeKey = $this->resolveReschedulableTaskTypeKey(
                $record->task_type_key ?? null,
                $record->task_name ?? null
            );

            $dueColor = $isPast ? 'danger' : ($isToday ? 'warning' : 'success');
            $status = $isPast ? 'Overdue' : ($isToday ? 'Today' : 'Upcoming');

            return [
                'id'         => $record->id,
                'type'       => $record->record_type,
                'displayId'  => $record->display_id,
                'wsId'       => $record->ws_id ?? $record->workstation_id,
                'wgId'       => $record->wg_id,
                'facId'      => $record->fac_id,
                'displayName' => $displayName,
                'wsName'     => $record->ws_name ?? '-',
                'wgName'     => $record->wg_name ?? '-',
                'facName'    => $record->fac_name ?? '-',
                'task'       => $this->resolveTaskTypeLabel($record->task_type_key ?? null, $record->task_name ?? null, $record->record_type ?? null),
                'taskName'   => $this->resolveTaskTypeLabel($record->task_type_key ?? null, $record->task_name ?? null, $record->record_type ?? null),
                'schedule'   => $record->schedule_name ?? '-',
                'scheduleName' => $record->schedule_name ?? '-',
                'dueAt'      => $dueAtFormatted,
                'timestamp'  => $dueAtTimestamp,
                'isPast'     => $isPast,
                'isToday'    => $isToday,
                'overdue'    => $diffForHumans,
                'dueColor'   => $dueColor,
                'status'     => $status,
                'statusColor' => $dueColor,
                'reschedule' => ($rescheduleTaskTypeKey && $dueAtTimestamp)
                    ? [
                        'taskTypeKey' => $rescheduleTaskTypeKey,
                        'displayId' => (int) ($record->display_id ?? 0),
                        'facilityId' => (int) ($record->fac_id ?? 0),
                        'workgroupId' => (int) ($record->wg_id ?? 0),
                        'workstationId' => (int) ($record->ws_id ?? $record->workstation_id ?? 0),
                        'startDate' => $dueObj?->format('Y-m-d') ?? '',
                        'startTime' => $dueObj?->format('H:i') ?? '',
                        'dayOfMonth' => $dueObj ? max(1, (int) $dueObj->format('j')) : 1,
                        'monthNumber' => $dueObj ? max(1, (int) $dueObj->format('n')) : 1,
                        'dayOfWeek' => $dueObj ? max(1, (int) $dueObj->isoWeekday()) : 1,
                    ]
                    : null,
            ];
        })->values();

        $payload = [
            'data' => $formattedData,
            'total' => $total ?? $formattedData->count(),
        ];

        if ($cacheKey) {
            app(\App\Services\Operations\LiveRevision::class)->cache($cacheKey, $payload, $liveCacheRevision);
        }

        return response()->json($payload);
    }

    public function api_displays_failed(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        
        if (!$user) {
            return response()->json([]);
        }

        $facility_id = $user->facility_id;
        $limit = max(1, min((int) $request->get('limit', 10), 50));

        // Single JOIN query — no Eloquent eager loading chains
        $query = DB::table('displays')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->join('display_preferences', function ($join) {
                $join->on('display_preferences.display_id', '=', 'displays.id')
                     ->where('display_preferences.name', '=', 'exclude')
                     ->where('display_preferences.value', '=', '0');
            })
            ->where('displays.status', 2)
            ->select([
                'displays.id',
                'displays.manufacturer',
                'displays.model',
                'displays.serial',
                'displays.errors',
                'displays.updated_at',
                'displays.workstation_id',
                'workstations.name as ws_name',
                'workstations.workgroup_id as wg_id',
                'workgroups.name as wg_name',
                'workgroups.facility_id as fac_id',
                'facilities.name as fac_name',
            ])
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->orderBy('displays.updated_at', 'desc')
            ->limit($limit)
            ->get();

        $formattedData = $query->map(function ($record) {
            $mfg = $record->manufacturer ?? '';
            $mod = $record->model ?? '';
            $ser = $record->serial ?? '';
            $displayName = trim($mfg . ' ' . $mod . ' (' . $ser . ')');

            $msg = 'Calibration Verification Failed';
            if ($record->errors) {
                $errors = json_decode($record->errors, true);
                if (is_array($errors) && count($errors) > 0) {
                    $latest = end($errors);
                    $msg = is_array($latest) ? ($latest['message'] ?? 'Display requires attention') : $latest;
                } else {
                    $msg = 'Calibration/QA Check Failed';
                }
            }

            return [
                'displayId' => $record->id,
                'wsId'      => $record->workstation_id,
                'wgId'      => $record->wg_id,
                'facId'     => $record->fac_id,
                'displayName' => $displayName,
                'wsName'    => $record->ws_name ?? '-',
                'wgName'    => $record->wg_name ?? '-',
                'facName'   => $record->fac_name ?? '-',
                'updatedAt' => $record->updated_at ? \Carbon\Carbon::parse($record->updated_at)->format('d M Y H:i') : '-',
                'errorMsg'  => $msg,
            ];
        });

        return response()->json($formattedData);
    }

    public function api_latest_performed(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        
        if (!$user) {
            return response()->json([]);
        }

        $role = $request->session()->get('role');
        $requestedFacilityId = $request->get('facility_id');
        $facility_id = $role === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;
        $limit = max(1, min((int) $request->get('limit', 10), 50));

        // Single JOIN query — no Eloquent eager loading chains
        $query = DB::table('histories')
            ->join('displays', 'displays.id', '=', 'histories.display_id')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->select([
                'histories.id', 'histories.id as history_id',
                'histories.result',
                'histories.name',
                'histories.time', 'histories.header',
                'displays.id as display_id',
                'displays.manufacturer',
                'displays.model',
                'workstations.name as ws_name',
                'workgroups.name as wg_name',
                'facilities.name as fac_name',
                'facilities.timezone as fac_timezone',
            ])
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->whereNull('histories.deleted_at')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')
            ->whereNull('workgroups.deleted_at');
        $rows = app(\App\Services\HistoryChronology::class)->page(
            $query, 'desc', 0, $limit, (clone $query)->count());

        $formattedData = $rows->map(function ($history) {
            $displayName = trim(($history->manufacturer ?? '') . ' ' . ($history->model ?? '')) ?: 'Unknown Display';

            $timeObj = ViewerClock::historyAt($history, $history->fac_timezone ?: 'UTC');
            $nowInClientClock = \Carbon\Carbon::now(ViewerClock::timezone());
            if ($timeObj->isSameDay($nowInClientClock)) {
                $timeFormatted = 'Today, ' . $timeObj->format('H:i');
            } elseif ($timeObj->isSameDay($nowInClientClock->copy()->subDay())) {
                $timeFormatted = 'Yesterday, ' . $timeObj->format('H:i');
            } else {
                $timeFormatted = $timeObj->format('Y-m-d H:i');
            }

            return [
                'historyId'     => $history->history_id,
                'displayId'     => $history->display_id,
                'result'        => match ((int) $history->result) { 2 => 'ok', 3 => 'fail', 4 => 'skipped', 5 => 'cancelled', default => 'unknown' },
                'name'          => $history->name ?? 'Calibration',
                'displayName'   => $displayName,
                'wsName'        => $history->ws_name ?? '-',
                'wgName'        => $history->wg_name ?? '-',
                'facName'       => $history->fac_name ?? '-',
                'timeFormatted' => $timeFormatted,
            ];
        });

        return response()->json($formattedData);
    }

    public function api_connection_watchlist(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        if (!$user) {
            return response()->json(['data' => [], 'total' => 0]);
        }

        $role = $request->session()->get('role');
        $requestedFacilityId = $request->get('facility_id');
        $facility_id = $role === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;
        $limit = max(1, min((int) $request->get('limit', 5), 20));
        $withoutTotal = $request->boolean('without_total');
        $staleThreshold = now()->subDays(7);

        $query = DB::table('workstations')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->leftJoin(DB::raw('(
                SELECT workstation_id, COUNT(*) as cnt
                FROM displays
                GROUP BY workstation_id
            ) dc'), 'dc.workstation_id', '=', 'workstations.id')
            ->select([
                'workstations.id',
                'workstations.name',
                'workstations.last_connected',
                'workgroups.id as wg_id',
                'workgroups.name as wg_name',
                'facilities.id as fac_id',
                'facilities.name as fac_name',
                DB::raw('COALESCE(dc.cnt, 0) as displays_count'),
            ])
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->where(function ($q) use ($staleThreshold) {
                $q->whereNull('workstations.last_connected')
                    ->orWhere('workstations.last_connected', '<', $staleThreshold);
            });

        $rows = (clone $query)
            ->orderByRaw('CASE WHEN workstations.last_connected IS NULL THEN 0 ELSE 1 END')
            ->orderBy('workstations.last_connected', 'asc')
            ->orderBy('workstations.id', 'asc')
            ->limit($limit)
            ->get();

        $total = $withoutTotal ? $rows->count() : (clone $query)->count();

        $data = $rows->map(function ($row) {
            $lastConnected = $row->last_connected ? \Carbon\Carbon::parse($row->last_connected) : null;
            $daysSince = $lastConnected ? $lastConnected->diffInDays(\Carbon\Carbon::now()) : null;
            $lcColor = $lastConnected === null ? 'danger' : ($daysSince > 15 ? 'danger' : 'warning');

            return [
                'id' => $row->id,
                'name' => $row->name,
                'wgId' => $row->wg_id,
                'wgName' => $row->wg_name ?? '-',
                'facId' => $row->fac_id,
                'facName' => $row->fac_name ?? '-',
                'displaysCount' => (int) $row->displays_count,
                'lastConnected' => $lastConnected ? $lastConnected->format('d M Y H:i') : '-',
                'lastSeenRelative' => $lastConnected ? $lastConnected->diffForHumans() : 'No sync data',
                'lcColor' => $lcColor,
            ];
        })->values();

        return response()->json([
            'data' => $data,
            'total' => $total,
        ]);
    }

    // ─── API: DISPLAYS ───────────────────────────────────────────────────────
    public function api_displays(Request $request)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $user = $scope->user();
        $user_id = (int) $user->id;
        $role = $scope->isSuper() ? 'super' : 'user';

        $requestedFacilityId = $request->get('facility_id');
        $facility_id = $role === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;
        $workstation_id = $request->get('workstation_id');
        $workgroup_id   = $request->get('workgroup_id');
        $display_ids    = collect(explode(',', (string) $request->get('display_ids', '')))->filter()->values()->all();
        $type    = $request->get('type');
        $status  = $request->get('status');
        $search  = $request->get('search', '');
        $sort    = $request->get('sort', 'updated_at');
        $order   = strtolower((string) $request->get('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $limit   = (int)$request->get('limit', 25);
        $page    = (int)$request->get('page', 1);
        $offset  = ($page - 1) * $limit;
        $cacheKey = null;
        $requiresGlobalFailureMode = in_array($type, ['failed', 'ok', 'past_issue'], true);
        $includeExcluded = $request->boolean('include_excluded') && !$requiresGlobalFailureMode
            && ($status === null || $status === '');

        if (
            $page === 1 &&
            $limit <= 10 &&
            in_array($type, ['failed', 'ok', 'past_issue'], true) &&
            !$workstation_id &&
            !$workgroup_id &&
            empty($display_ids) &&
            ($status === null || $status === '') &&
            trim((string) $search) === ''
        ) {
            $cacheKey = 'dashboard.api_displays.v3.' . md5(implode('|', [
                $user_id,
                $role ?: 'guest',
                $facility_id ?: 'all',
                $type,
                $sort,
                $order,
                $limit,
            ]));

            $liveCacheRevision = app(\App\Services\Operations\LiveRevision::class)->stamp($facility_id ? (int) $facility_id : null);
            if ($cachedPayload = app(\App\Services\Operations\LiveRevision::class)->cached($cacheKey, $liveCacheRevision)) {
                return response()->json($cachedPayload);
            }
        }

        // Health lists filter exclusions before pagination. The Displays
        // inventory keeps them and only checks preferences for the rows returned.
        $excludedPreferences = DB::table('display_preferences')->where('name', 'exclude')->where('value', '1');
        $excludedDisplayIds = $includeExcluded ? [] : $excludedPreferences->pluck('display_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $baseQuery = DB::table('displays')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups',   'workgroups.id',   '=', 'workstations.workgroup_id')
            ->join('facilities',   'facilities.id',   '=', 'workgroups.facility_id')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')
            ->when(!empty($excludedDisplayIds), fn($q) => $q->whereNotIn('displays.id', $excludedDisplayIds))
            ->when($facility_id,    fn($q) => $q->where('workgroups.facility_id',  $facility_id))
            ->when($workstation_id, fn($q) => $q->where('displays.workstation_id', $workstation_id))
            ->when($workgroup_id,   fn($q) => $q->where('workstations.workgroup_id', $workgroup_id))
            ->when(!empty($display_ids), fn($q) => $q->whereIn('displays.id', $display_ids))
            ->when($status !== null && $status !== '', fn($q) => $q->where('displays.status', $status))
            ->when($search, fn($q) => $q->where(function($q2) use ($search) {
                $q2->where('displays.manufacturer', 'like', "%$search%")
                   ->orWhere('displays.model',      'like', "%$search%")
                   ->orWhere('displays.serial',     'like', "%$search%")
                   ->orWhere('workstations.name',   'like', "%$search%")
                   ->orWhere('workgroups.name',     'like', "%$search%")
                   ->orWhere('facilities.name',     'like', "%$search%");
            }));

        $baseSelect = [
            'displays.id', 'displays.manufacturer', 'displays.model', 'displays.serial',
            'displays.status', 'displays.connected', 'displays.workstation_id',
            'displays.created_at', 'displays.updated_at', 'displays.errors',
            'workstations.name as ws_name', 'workstations.workgroup_id as wg_id', 'workstations.last_connected as ws_last_connected',
            'workgroups.name as wg_name', 'workgroups.facility_id as fac_id',
            'workgroups.address as wg_address', 'workgroups.city as wg_city', 'workgroups.state as wg_state',
            'facilities.name as fac_name', 'facilities.timezone as fac_timezone',
        ];

        if (!$requiresGlobalFailureMode) {
            $fastRowsQuery = (clone $baseQuery)
                ->select($baseSelect);

            switch ($sort) {
                case 'id':
                    $fastRowsQuery->orderBy('displays.id', $order);
                    break;
                case 'manufacturer':
                case 'display_name':
                    $fastRowsQuery->orderByRaw(
                        "LOWER(CONCAT(COALESCE(displays.manufacturer,''), ' ', COALESCE(displays.model,''), ' ', COALESCE(displays.serial,''))) {$order}"
                    );
                    break;
                case 'status':
                    $fastRowsQuery->orderBy('displays.status', $order);
                    break;
                case 'updated_at':
                default:
                    $fastRowsQuery->orderBy('workstations.last_connected', $order);
                    break;
            }

            $total = (clone $baseQuery)->count();
            $rows = $fastRowsQuery
                ->orderBy('displays.id', $order === 'asc' ? 'asc' : 'desc')
                ->offset($offset)
                ->limit($limit)
                ->get()
                ->map(function ($row) {
                    $row->latest_history_at = null;
                    $row->latest_hours_at = null;
                    $row->latest_hours_duration = null;
                    $row->latest_hours_synced_at = null;
                    $row->latest_activity_at = $row->latest_history_at ?: ($row->updated_at ?: ($row->ws_last_connected ?: $row->created_at));
                    $row->latest_activity_source = $row->latest_history_at ? 'history' : ($row->updated_at ? 'sync' : ($row->ws_last_connected ? 'workstation' : 'created'));
                    $row->latest_failed_history_name = null;
                    $row->latest_failed_history_at = null;
                    $row->latest_failed_history_time = null;
                    $row->has_unresolved_failure = false;
                    $row->unresolved_tests_count = 0;

                    return $row;
                });

            $rows = collect($this->applyDashboardFailedDisplayMode(
                $rows->map(fn ($row) => (array) $row)->all()
            ))->map(function (array $row) {
                return (object) $row;
            })->values();
        } else {
            $rows = (clone $baseQuery)
                ->select($baseSelect)
                ->get();

            $displayIds = $rows->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();

            $historyActivityMap = $displayIds->isEmpty()
                ? []
                : DB::table('histories')
                    ->selectRaw('display_id, MAX(updated_at) as latest_history_at')
                    ->whereNull('deleted_at')
                    ->whereIn('display_id', $displayIds->all())
                    ->groupBy('display_id')
                    ->pluck('latest_history_at', 'display_id')
                    ->map(fn ($value) => $value ? (string) $value : null)
                    ->all();

            $rows = $rows->map(function ($row) use ($historyActivityMap) {
                $historyAt = $historyActivityMap[$row->id] ?? null;
                $displayUpdatedAt = $row->updated_at ? (string) $row->updated_at : null;
                $workstationLastConnected = $row->ws_last_connected ? (string) $row->ws_last_connected : null;
                $createdAt = $row->created_at ? (string) $row->created_at : null;

                $activityCandidates = collect([
                    ['source' => 'history', 'value' => $historyAt],
                    ['source' => 'sync', 'value' => $displayUpdatedAt],
                    ['source' => 'workstation', 'value' => $workstationLastConnected],
                ])->filter(fn ($item) => !empty($item['value']))
                    ->sortByDesc('value')
                    ->values();

                $latestActivity = $activityCandidates->first();
                $latestActivityAt = $latestActivity['value'] ?? $createdAt;
                $latestActivitySource = $latestActivity['source'] ?? ($createdAt ? 'created' : 'none');

                $row->latest_history_at = $historyAt;
                $row->latest_hours_at = null;
                $row->latest_hours_duration = null;
                $row->latest_hours_synced_at = null;
                $row->latest_activity_at = $latestActivityAt;
                $row->latest_activity_source = $latestActivitySource;
                $row->latest_failed_history_name = null;
                $row->latest_failed_history_at = null;
                $row->latest_failed_history_time = null;
                $row->has_unresolved_failure = false;
                $row->unresolved_tests_count = 0;

                return $row;
            })->values();

            $rows = collect($this->applyDashboardFailedDisplayMode(
                $rows->map(fn ($row) => (array) $row)->all()
            ))->map(function (array $row) {
                return (object) $row;
            })->values();

            if ($type === 'failed') {
                $rows = $rows->filter(fn ($row) => (int) ($row->status ?? 0) !== 1)->values();
            } elseif ($type === 'ok') {
                $rows = $rows->filter(fn ($row) => (int) ($row->status ?? 0) === 1)->values();
            } elseif ($type === 'past_issue') {
                $rows = $rows->filter(fn ($row) => (int) ($row->status ?? 0) === 1 && !empty($row->has_unresolved_failure))->values();
            }

            switch ($sort) {
                case 'id':
                    $rows = $rows->sortBy('id', SORT_NATURAL, $order === 'desc')->values();
                    break;
                case 'manufacturer':
                    $rows = $rows->sortBy(fn ($row) => mb_strtolower(trim(($row->manufacturer ?? '') . ' ' . ($row->model ?? '') . ' ' . ($row->serial ?? ''))), SORT_NATURAL, $order === 'desc')->values();
                    break;
                case 'status':
                    $rows = $rows->sortBy('status', SORT_NATURAL, $order === 'desc')->values();
                    break;
                case 'display_name':
                    $rows = $rows->sortBy(fn ($row) => mb_strtolower(trim(($row->manufacturer ?? '') . ' ' . ($row->model ?? '') . ' ' . ($row->serial ?? ''))), SORT_NATURAL, $order === 'desc')->values();
                    break;
                case 'updated_at':
                default:
                    $rows = $rows->sortBy(fn ($row) => $row->ws_last_connected ?? '', SORT_NATURAL, $order === 'desc')->values();
                    break;
            }

            $total = $rows->count();
            $rows = $rows->slice($offset, $limit)->values();
        }

        $failedHistorySummaryMap = [];
        $pageDisplayIds = $rows->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $pageExclusions = $includeExcluded && $pageDisplayIds->isNotEmpty()
            ? $excludedPreferences->whereIn('display_id', $pageDisplayIds)->pluck('display_id')->flip()->all()
            : [];
        $pageHoursSummaryMap = [];

        if ($pageDisplayIds->isNotEmpty()) {
            $expectedDisplayCount = $pageDisplayIds->count();

            foreach (
                DB::table('display_hours')
                    ->select(['id', 'display_id', 'start', 'duration', 'updated_at'])
                    ->whereIn('display_id', $pageDisplayIds->all())
                    ->orderBy('display_id')
                    ->orderByDesc('start')
                    ->orderByDesc('id')
                    ->cursor() as $row
            ) {
                $displayId = (int) $row->display_id;

                if (isset($pageHoursSummaryMap[$displayId])) {
                    continue;
                }

                $pageHoursSummaryMap[$displayId] = [
                    'latest_hours_at' => $row->start ? (string) $row->start : null,
                    'latest_hours_duration' => $row->duration !== null ? (float) $row->duration / 3600 : null,
                    'latest_hours_synced_at' => $row->updated_at ? (string) $row->updated_at : null,
                ];

                if (count($pageHoursSummaryMap) >= $expectedDisplayCount) {
                    break;
                }
            }
        }

        if ($pageDisplayIds->isNotEmpty()) {
            $failedHistories = \App\Models\History::query()
                ->whereNull('deleted_at')
                ->where('result', 3)
                ->where('time', '>', 0)
                ->whereIn('display_id', $pageDisplayIds->all())
                ->orderBy('display_id')
                ->orderByDesc('time')
                ->orderByDesc('id')
                ->get()
                ->groupBy('display_id');

            foreach ($failedHistories as $displayId => $group) {
                $displayRow = $rows->firstWhere('id', (int) $displayId);
                $group = $group->filter(fn ($history) => !$history->disabled)
                    ->sortByDesc(fn ($history) => sprintf('%020d-%020d', ViewerClock::historyTimestamp($history, $displayRow->fac_timezone ?? 'UTC'), $history->id));
                $latestFailedHistory = !empty($displayRow->latest_failed_history_id)
                    ? $group->firstWhere('id', (int) $displayRow->latest_failed_history_id)
                    : $group->first();
                if (!$latestFailedHistory) continue;
                $latestFailedCheckText = null;

                foreach (($latestFailedHistory->steps ?? []) as $step) {
                    foreach (($step['scores'] ?? []) as $score) {
                        if (($score['answer'] ?? null) != 0) {
                            continue;
                        }

                        $name = trim(strip_tags((string) ($score['name'] ?? '')));
                        $measured = trim(html_entity_decode(strip_tags((string) ($score['measured'] ?? ''))));

                        if ($name && $measured && $measured !== '-') {
                            $latestFailedCheckText = $name . ': ' . $measured;
                        } elseif ($name) {
                            $latestFailedCheckText = $name;
                        }

                        break 2;
                    }
                }

                $failedHistorySummaryMap[(int) $displayId] = [
                    'history' => $latestFailedHistory,
                    'latest_failed_history_id' => (int) $latestFailedHistory->id,
                    'latest_failed_history_name' => trim((string) ($latestFailedHistory->name ?? '')) ?: null,
                    'latest_failed_check_text' => $latestFailedCheckText,
                ];
            }
        }

        $formatHours = function ($value) {
            if ($value === null || $value === '') {
                return '-';
            }

            $hours = (float) $value;
            $formatted = floor($hours) == $hours
                ? number_format($hours, 0)
                : number_format($hours, 1);

            return $formatted . ' h';
        };

        $extractLatestErrorText = function ($errors): string {
            if (!is_array($errors) || count($errors) === 0) {
                return '';
            }

            $latest = end($errors);

            if (is_string($latest)) {
                return trim($latest);
            }

            if (is_array($latest)) {
                return trim((string) ($latest['text'] ?? $latest['error'] ?? $latest['message'] ?? $latest['name'] ?? ''));
            }

            return '';
        };

        $connectionByDisplay = app(\App\Support\DisplayConnectionStatus::class)->forInventoryRows($rows);
        $data = $rows->map(function ($r) use ($role, $formatHours, $failedHistorySummaryMap, $extractLatestErrorText, $pageHoursSummaryMap, $connectionByDisplay, $pageExclusions) {
            $parts = array_filter([$r->wg_address, $r->wg_city, $r->wg_state]);
            $errors = json_decode($r->errors ?? '[]', true);
            $hoursMeta = $pageHoursSummaryMap[(int) $r->id] ?? [
                'latest_hours_at' => null,
                'latest_hours_duration' => null,
                'latest_hours_synced_at' => null,
            ];
            $hoursAt = $hoursMeta['latest_hours_at'] ?? null;
            $hoursSyncedAt = $hoursMeta['latest_hours_synced_at'] ?? null;
            $hoursDuration = $hoursMeta['latest_hours_duration'] ?? null;
            $connection = $connectionByDisplay[(int) $r->id];
            $displayTimezone = ViewerClock::timezone($r->fac_timezone ?: 'UTC');
            $syncFormatted = $connection['lastContactFormatted'] ?? '-';
            $createdFormatted = $r->created_at ? \Carbon\Carbon::parse($r->created_at)->setTimezone($displayTimezone)->format('d M Y H:i') : '-';
            $failedSummary = $failedHistorySummaryMap[(int) $r->id] ?? [];
            $issueText = $extractLatestErrorText($errors);
            $failedCheckText = trim((string) ($failedSummary['latest_failed_check_text'] ?? ''));
            $failedHistoryText = trim((string) ($failedSummary['latest_failed_history_name'] ?? ($r->latest_failed_history_name ?: '')));
            $unresolvedTestsCount = (int) ($failedSummary['unresolved_tests_count'] ?? ($r->unresolved_tests_count ?? 0));
            $unresolvedHistoryNames = collect($r->unresolved_history_names ?? [])
                ->map(fn ($name) => trim((string) $name))
                ->filter()
                ->values()
                ->all();
            $unresolvedHistoryItems = collect($r->unresolved_history_items ?? [])
                ->map(function ($item) {
                    $title = trim((string) ($item['title'] ?? ''));
                    $details = collect($item['details'] ?? [])
                        ->map(fn ($detail) => trim((string) $detail))
                        ->filter()
                        ->values()
                        ->all();

                    return [
                        'title' => $title,
                        'details' => $details,
                        'historyId' => isset($item['historyId']) ? (int) $item['historyId'] : null,
                        'performedAt' => trim((string) ($item['performedAt'] ?? '-')) ?: '-',
                    ];
                })
                ->filter(fn ($item) => $item['title'] !== '')
                ->values()
                ->all();
            $currentFailed = (int) $r->status !== 1;
            $hasPastIssue = !empty($r->has_unresolved_failure);
            $pastIssueText = '';
            $attentionItems = [];

            if ($currentFailed) {
                if ($issueText !== '') {
                    $attentionText = $issueText;
                    $attentionMode = 'live';
                } elseif ($failedCheckText !== '') {
                    $attentionText = $failedCheckText;
                    $attentionMode = 'failed_check';
                } elseif ($failedHistoryText !== '') {
                    $attentionText = __('Current failed test: :test', ['test' => $failedHistoryText]);
                    if ($unresolvedTestsCount > 1) {
                        $attentionText .= ' ' . __('(+:count more)', ['count' => $unresolvedTestsCount - 1]);
                    }
                    $attentionMode = 'failed_history';
                } else {
                    $attentionText = __('Display needs attention');
                    $attentionMode = 'placeholder';
                }
                $attentionItems = !empty($unresolvedHistoryItems)
                    ? $unresolvedHistoryItems
                    : (!empty($unresolvedHistoryNames)
                        ? array_map(fn ($name) => ['title' => $name, 'details' => [], 'historyId' => null, 'performedAt' => '-'], $unresolvedHistoryNames)
                        : ($failedHistoryText !== ''
                            ? [['title' => $failedHistoryText, 'details' => [], 'historyId' => null, 'performedAt' => '-']]
                            : []));
            } elseif ($hasPastIssue && $failedHistoryText !== '') {
                $pastIssueText = __('Past issue: :test', ['test' => $failedHistoryText]);
                if ($unresolvedTestsCount > 1) {
                    $pastIssueText .= ' ' . __('(+:count more)', ['count' => $unresolvedTestsCount - 1]);
                }
                $attentionText = $pastIssueText;
                $attentionMode = 'past_issue';
                $attentionItems = !empty($unresolvedHistoryItems)
                    ? $unresolvedHistoryItems
                    : (!empty($unresolvedHistoryNames)
                        ? array_map(fn ($name) => ['title' => $name, 'details' => [], 'historyId' => null, 'performedAt' => '-'], $unresolvedHistoryNames)
                        : [['title' => $pastIssueText, 'details' => [], 'historyId' => null, 'performedAt' => '-']]);
            } elseif ($hasPastIssue) {
                $pastIssueText = __('Past issue on record');
                $attentionText = $pastIssueText;
                $attentionMode = 'past_issue';
                $attentionItems = !empty($unresolvedHistoryItems)
                    ? $unresolvedHistoryItems
                    : (!empty($unresolvedHistoryNames)
                        ? array_map(fn ($name) => ['title' => $name, 'details' => [], 'historyId' => null, 'performedAt' => '-'], $unresolvedHistoryNames)
                        : [['title' => $pastIssueText, 'details' => [], 'historyId' => null, 'performedAt' => '-']]);
            } else {
                $attentionText = __('No active alert');
                $attentionMode = 'healthy';
            }

            return [
                'id'          => $r->id,
                'displayName' => trim(($r->manufacturer ?? '') . ' ' . ($r->model ?? '')) . ' (' . ($r->serial ?? '') . ')',
                'wsName'      => $r->ws_name  ?? '-',
                'wgName'      => $r->wg_name  ?? '-',
                'facName'     => $r->fac_name ?? '-',
                'wsId'        => $r->workstation_id,
                'wgId'        => $r->wg_id,
                'facId'       => $r->fac_id,
                'status'      => $r->status,
                'excluded'    => isset($pageExclusions[(int) $r->id]),
                'connected'   => (bool) $r->connected,
                'connection'  => $connection,
                'lastContactAt' => $connection['lastContactFormatted'],
                'location'    => count($parts) ? implode(', ', $parts) : '-',
                'updatedAt'   => $syncFormatted,
                'createdAt'   => $createdFormatted,
                'latestHistoryAt' => $r->latest_history_at ? \Carbon\Carbon::parse($r->latest_history_at)->setTimezone($displayTimezone)->format('d M Y H:i') : '-',
                'latestHoursAt' => $hoursAt ? \Carbon\Carbon::parse($hoursAt)->setTimezone($displayTimezone)->format('d M Y H:i') : '-',
                'latestHoursSyncedAt' => $hoursSyncedAt ? \Carbon\Carbon::parse($hoursSyncedAt)->setTimezone($displayTimezone)->format('d M Y H:i') : '-',
                'latestHoursDuration' => $hoursDuration !== null ? (float) $hoursDuration : null,
                'latestHoursFormatted' => $formatHours($hoursDuration),
                'latestActivityMode' => 'sync',
                'latestActivitySource' => 'sync',
                'attentionText' => $attentionText,
                'attentionMode' => $attentionMode,
                'attentionItems' => $attentionItems,
                'hasPastIssue' => $hasPastIssue,
                'pastIssueText' => $pastIssueText !== '' ? $pastIssueText : null,
                'latestFailedHistoryName' => $failedSummary['latest_failed_history_name'] ?? ($r->latest_failed_history_name ?: null),
                'latestFailedHistoryId' => $failedSummary['latest_failed_history_id'] ?? ($r->latest_failed_history_id ?? null),
                'latestFailedCheckText' => $failedSummary['latest_failed_check_text'] ?? null,
                'unresolvedTestsCount' => $unresolvedTestsCount,
                'unresolvedHistoryNames' => $unresolvedHistoryNames,
                'unresolvedHistoryItems' => $unresolvedHistoryItems,
                'latestFailedHistoryAt' => isset($failedSummary['history'])
                    ? ViewerClock::historyAt($failedSummary['history'], $r->fac_timezone ?: 'UTC')->format('d M Y H:i')
                    : ($r->latest_failed_history_at
                    ? \Carbon\Carbon::parse($r->latest_failed_history_at)->setTimezone($displayTimezone)->format('d M Y H:i')
                    : ($r->latest_failed_history_time
                        ? \Carbon\Carbon::createFromTimestamp($r->latest_failed_history_time, 'UTC')->setTimezone($displayTimezone)->format('d M Y H:i')
                        : '-')),
                'errors'      => is_array($errors) ? $errors : [],
                'canManage'   => in_array($role, ['super', 'admin'], true),
                'canDelete'   => in_array($role, ['super', 'admin'], true),
            ];
        });

        $payload = ['data' => $data, 'total' => $total];

        if ($cacheKey) {
            app(\App\Services\Operations\LiveRevision::class)->cache($cacheKey, $payload, $liveCacheRevision);
        }

        return response()->json($payload);
    }

    // ─── API: WORKSTATIONS ───────────────────────────────────────────────────
    public function api_workstations(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        $role = $request->session()->get('role');
        if (!$user) return response()->json(['data' => [], 'total' => 0]);

        $userRole = $request->session()->get('role');
        $requestedFacilityId = $request->get('facility_id');
        $facility_id = $userRole === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;
        $workgroup_id = $request->get('workgroup_id');
        $type = $request->get('type');
        $staleOnly = $request->boolean('stale');
        $staleThreshold = now()->subDays(7);
        $search = $request->get('search', '');
        $sort = (string) $request->get('sort', ($staleOnly ? 'lastConnected' : 'name'));
        $order = strtolower((string) $request->get('order', ($staleOnly ? 'asc' : 'asc'))) === 'desc' ? 'desc' : 'asc';
        $limit  = (int)$request->get('limit', 25);
        $page   = (int)$request->get('page', 1);
        $offset = ($page - 1) * $limit;

        $query = DB::table('workstations')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->leftJoin(DB::raw('(
                SELECT
                    workstation_id,
                    COUNT(*) as cnt,
                    SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as ok_cnt,
                    SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as failed_cnt
                FROM displays
                WHERE deleted_at IS NULL
                GROUP BY workstation_id
            ) dc'),
                'dc.workstation_id', '=', 'workstations.id')
            ->select([
                'workstations.id', 'workstations.name', 'workstations.last_connected', 'workstations.sleep_time', 'workstations.workgroup_id as wg_id',
                'workgroups.name as wg_name', 'workgroups.facility_id as fac_id',
                'facilities.name as fac_name',
                DB::raw('COALESCE(dc.cnt, 0) as displays_count'),
                DB::raw('COALESCE(dc.ok_cnt, 0) as ok_displays_count'),
                DB::raw('COALESCE(dc.failed_cnt, 0) as failed_displays_count'),
            ])
            ->whereNull('workstations.deleted_at')
            ->when($facility_id,  fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->when($workgroup_id, fn($q) => $q->where('workstations.workgroup_id', $workgroup_id))
            ->when($type === 'ok', fn($q) => $q->whereRaw('COALESCE(dc.failed_cnt, 0) = 0 AND COALESCE(dc.ok_cnt, 0) = COALESCE(dc.cnt, 0) AND COALESCE(dc.cnt, 0) > 0'))
            ->when($type === 'failed', fn($q) => $q->whereRaw('COALESCE(dc.failed_cnt, 0) > 0'))
            ->when($staleOnly, fn($q) => $q->where(function ($q2) use ($staleThreshold) {
                $q2->whereNull('workstations.last_connected')
                    ->orWhere('workstations.last_connected', '<', $staleThreshold);
            }))
            ->when($search, fn($q) => $q->where(function($q2) use ($search) {
                $q2->where('workstations.name', 'like', "%$search%")
                   ->orWhere('workgroups.name', 'like', "%$search%")
                   ->orWhere('facilities.name', 'like', "%$search%");
            }));

        $requiresPastIssueSlice = $type === 'past_issue';
        $total = $requiresPastIssueSlice ? 0 : $query->count();
        $rowsQuery = (clone $query);
        $sortableMap = [
            'name' => 'workstations.name',
            'wgName' => 'workgroups.name',
            'facName' => 'facilities.name',
            'sleepTime' => 'workstations.sleep_time',
            'displaysCount' => DB::raw('COALESCE(dc.cnt, 0)'),
            'lastConnected' => 'workstations.last_connected',
        ];
        $sortColumn = $sortableMap[$sort] ?? 'workstations.name';

        if ($sort === 'lastConnected') {
            $nullRankExpr = $staleOnly
                ? "CASE WHEN workstations.last_connected IS NULL THEN 0 ELSE 1 END ASC"
                : "CASE WHEN workstations.last_connected IS NULL THEN 1 ELSE 0 END ASC";
            $rowsQuery->orderByRaw($nullRankExpr);
        }
        $rowsQuery
            ->orderBy($sortColumn, $order)
            ->orderBy('workstations.id', 'asc');

        $rows = $requiresPastIssueSlice
            ? $rowsQuery->get()
            : $rowsQuery->offset($offset)->limit($limit)->get();

        $attentionCounts = [];
        $pastIssueCounts = [];
        $pageWorkstationIds = $rows->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (!empty($pageWorkstationIds)) {
            $attentionDisplayRows = DB::table('displays')
                ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
                ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
                ->leftJoin('display_preferences as excluded_pref', function ($join) {
                    $join->on('excluded_pref.display_id', '=', 'displays.id')
                        ->where('excluded_pref.name', '=', 'exclude')
                        ->where('excluded_pref.value', '=', '1');
                })
                ->whereNull('excluded_pref.id')
                ->whereNull('displays.deleted_at')
                ->whereNull('workstations.deleted_at')
                ->whereIn('workstations.id', $pageWorkstationIds)
                ->select([
                    'displays.id',
                    'displays.workstation_id',
                    'displays.status',
                    'displays.errors',
                    'displays.updated_at',
                ])
                ->get()
                ->map(fn ($row) => (array) $row)
                ->all();

            $attentionDisplayRows = $this->applyDashboardFailedDisplayMode($attentionDisplayRows);

            $pastIssueCounts = collect($attentionDisplayRows)
                ->filter(fn ($row) => (int) ($row['status'] ?? 0) === 1 && !empty($row['has_unresolved_failure']))
                ->groupBy(fn ($row) => (int) ($row['workstation_id'] ?? 0))
                ->map(fn ($group) => $group->count())
                ->all();

            $attentionCounts = collect($attentionDisplayRows)
                ->filter(fn ($row) => (int) ($row['status'] ?? 0) !== 1)
                ->groupBy(fn ($row) => (int) ($row['workstation_id'] ?? 0))
                ->map(fn ($group) => $group->count())
                ->all();
        }

        // Use the same expected-sync window as entity details; an old contact is not online for seven days.
        $connectionByWorkstation = app(\App\Support\DisplayConnectionStatus::class)->forInventoryRows(
            $rows->map(fn ($r) => (object) ['id'=>$r->id, 'workstation_id'=>$r->id, 'ws_last_connected'=>$r->last_connected, 'connected'=>null])
        );
        $data = $rows->map(function($r) use ($role, $attentionCounts, $pastIssueCounts, $connectionByWorkstation) {
            $connection = $connectionByWorkstation[(int) $r->id];
            $lc = $connection['lastContact'] ? \Carbon\Carbon::createFromTimestampUTC($connection['lastContact']) : null;
            $lcFormatted = $connection['lastContactFormatted'] ?? '-';
            $lcColor = $connection['state'] === 'online' ? 'success' : ($connection['state'] === 'offline' ? 'danger' : 'warning');
            $attentionCount = (int) ($attentionCounts[(int) $r->id] ?? 0);
            $pastIssueCount = (int) ($pastIssueCounts[(int) $r->id] ?? 0);
            return [
                'id'            => $r->id,
                'name'          => $r->name,
                'wgId'          => $r->wg_id,
                'wgName'        => $r->wg_name  ?? '-',
                'facId'         => $r->fac_id,
                'facName'       => $r->fac_name ?? '-',
                'sleepTime'     => $r->sleep_time ?: 'Off',
                'lastConnected' => $lcFormatted,
                'lastConnectedAt' => $lc ? $lc->copy()->utc()->toIso8601String() : null,
                'lastSeenRelative' => $lc ? $lc->diffForHumans() : 'No sync data',
                'lcColor'       => $lcColor,
                'connection'    => $connection,
                'displaysCount' => (int)$r->displays_count,
                'okDisplaysCount' => (int)$r->ok_displays_count,
                'failedDisplaysCount' => (int)$r->failed_displays_count,
                'attentionCount' => $attentionCount,
                'currentIssueCount' => $attentionCount,
                'pastIssueCount' => $pastIssueCount,
                'displayHealth' => (int)$r->failed_displays_count > 0
                    ? 'failed'
                    : (((int)$r->displays_count > 0) && ((int)$r->ok_displays_count === (int)$r->displays_count) ? 'ok' : 'unknown'),
                'canManage'     => in_array($role, ['super', 'admin'], true),
                'canDelete'     => in_array($role, ['super', 'admin'], true),
            ];
        });

        if ($requiresPastIssueSlice) {
            $data = collect($data)
                ->filter(fn ($row) => (int) ($row['failedDisplaysCount'] ?? 0) === 0 && (int) ($row['pastIssueCount'] ?? 0) > 0)
                ->values();
            $total = $data->count();
            $data = $data->slice($offset, $limit)->values();
        }

        return response()->json(['data' => $data, 'total' => $total]);
    }

    // ─── API: WORKGROUPS ─────────────────────────────────────────────────────
    public function api_workgroups(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        $role = $request->session()->get('role');
        if (!$user) return response()->json(['data' => [], 'total' => 0]);

        $userRole = $request->session()->get('role');
        $requestedFacilityId = $request->get('facility_id');
        $facility_id = $userRole === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;
        $type = $request->get('type');
        $search = $request->get('search', '');
        $sort = (string) $request->get('sort', 'name');
        $order = strtolower((string) $request->get('order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $limit  = (int)$request->get('limit', 25);
        $page   = (int)$request->get('page', 1);
        $offset = ($page - 1) * $limit;

        $query = DB::table('workgroups')->whereNull('workgroups.deleted_at')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->leftJoin(DB::raw('(SELECT workgroup_id, COUNT(*) as cnt FROM workstations WHERE deleted_at IS NULL GROUP BY workgroup_id) wsc'),'wsc.workgroup_id', '=', 'workgroups.id')
            ->leftJoin(DB::raw('(
                SELECT workgroups.id as wg_id, COUNT(displays.id) as cnt,
                    SUM(CASE WHEN displays.status = 1 THEN 1 ELSE 0 END) as ok_cnt,
                    SUM(CASE WHEN displays.status = 2 THEN 1 ELSE 0 END) as failed_cnt
                FROM displays
                JOIN workstations ON workstations.id = displays.workstation_id
                JOIN workgroups ON workgroups.id = workstations.workgroup_id
                WHERE displays.deleted_at IS NULL AND workstations.deleted_at IS NULL
                GROUP BY workgroups.id
            ) dsc'),'dsc.wg_id', '=', 'workgroups.id')
            ->select([
                'workgroups.id', 'workgroups.name', 'workgroups.address', 'workgroups.phone', 'workgroups.facility_id as fac_id',
                'facilities.name as fac_name',
                DB::raw('COALESCE(wsc.cnt, 0) as workstations_count'),
                DB::raw('COALESCE(dsc.cnt, 0) as displays_count'),
                DB::raw('COALESCE(dsc.ok_cnt, 0) as ok_displays_count'),
                DB::raw('COALESCE(dsc.failed_cnt, 0) as failed_displays_count'),
            ])
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->when($type === 'ok', fn($q) => $q->whereRaw('COALESCE(dsc.failed_cnt, 0) = 0 AND COALESCE(dsc.ok_cnt, 0) = COALESCE(dsc.cnt, 0) AND COALESCE(dsc.cnt, 0) > 0'))
            ->when($type === 'failed', fn($q) => $q->whereRaw('COALESCE(dsc.failed_cnt, 0) > 0'))
            ->when($search, fn($q) => $q->where(function($q2) use ($search) {
                $q2->where('workgroups.name', 'like', "%$search%")
                   ->orWhere('facilities.name', 'like', "%$search%");
            }));

        $sortableMap = [
            'name' => 'workgroups.name',
            'address' => 'workgroups.address',
            'phone' => 'workgroups.phone',
            'facName' => 'facilities.name',
            'workstationsCount' => DB::raw('COALESCE(wsc.cnt, 0)'),
            'displaysCount' => DB::raw('COALESCE(dsc.cnt, 0)'),
        ];
        $sortColumn = $sortableMap[$sort] ?? 'workgroups.name';

        $pastIssueCounts = [];
        $attentionCounts = [];
        $rows = collect();
        $total = 0;

        $computeCounts = function (array $groupIds) use (&$pastIssueCounts, &$attentionCounts) {
            if (empty($groupIds)) return;
            $attentionDisplayRows = DB::table('displays')
                ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
                ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
                ->leftJoin('display_preferences as excluded_pref', function ($join) {
                    $join->on('excluded_pref.display_id', '=', 'displays.id')->where('excluded_pref.name', '=', 'exclude')->where('excluded_pref.value', '=', '1');
                })
                ->whereNull('excluded_pref.id')
                ->whereNull('displays.deleted_at')
                ->whereNull('workstations.deleted_at')
                ->whereIn('workgroups.id', $groupIds)
                ->select(['displays.id', DB::raw('workgroups.id as workgroup_id'), 'displays.status', 'displays.errors', 'displays.updated_at'])
                ->get()->map(fn ($row) => (array) $row)->all();
            $attentionDisplayRows = $this->applyDashboardFailedDisplayMode($attentionDisplayRows);
            $pastIssueCounts = collect($attentionDisplayRows)->filter(fn ($row) => (int) ($row['status'] ?? 0) === 1 && !empty($row['has_unresolved_failure']))->groupBy(fn ($row) => (int) ($row['workgroup_id'] ?? 0))->map(fn ($group) => $group->count())->all();
            $attentionCounts = collect($attentionDisplayRows)->filter(fn ($row) => (int) ($row['status'] ?? 0) !== 1)->groupBy(fn ($row) => (int) ($row['workgroup_id'] ?? 0))->map(fn ($group) => $group->count())->all();
        };

        if ($type === 'past_issue') {
            $allRows = (clone $query)->orderBy($sortColumn, $order)->orderBy('workgroups.id', 'asc')->get();
            $allIds = $allRows->pluck('id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
            $computeCounts($allIds);
            $filteredRows = $allRows->filter(fn ($r) => (int) ($pastIssueCounts[(int) $r->id] ?? 0) > 0)->values();
            $total = $filteredRows->count();
            $rows = $filteredRows->slice($offset, $limit)->values();
        } else {
            $total = $query->count();
            $rows = (clone $query)->orderBy($sortColumn, $order)->orderBy('workgroups.id', 'asc')->offset($offset)->limit($limit)->get();
            $pageIds = $rows->pluck('id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
            $computeCounts($pageIds);
        }

        $data = collect($rows)->map(function($r) use ($role, $attentionCounts, $pastIssueCounts) {
            $attentionCount = (int) ($attentionCounts[(int) $r->id] ?? 0);
            $pastIssueCount = (int) ($pastIssueCounts[(int) $r->id] ?? 0);
            return [
                'id' => $r->id,
                'name' => $r->name,
                'address' => $r->address ?? '-',
                'phone' => $r->phone ?? '-',
                'facId' => $r->fac_id,
                'facName' => $r->fac_name ?? '-',
                'workstationsCount' => (int)$r->workstations_count,
                'displaysCount' => (int)$r->displays_count,
                'okDisplaysCount' => (int)$r->ok_displays_count,
                'failedDisplaysCount' => (int)$r->failed_displays_count,
                'currentIssueCount' => $attentionCount,
                'pastIssueCount' => $pastIssueCount,
                'displayHealth' => $attentionCount > 0 ? 'failed' : (((int)$r->displays_count > 0) && ((int)$r->ok_displays_count === (int)$r->displays_count) ? 'ok' : 'unknown'),
                'canManage' => in_array($role, ['super', 'admin'], true),
                'canDelete' => in_array($role, ['super', 'admin'], true),
            ];
        });

        return response()->json(['data' => $data, 'total' => $total]);
    }

    public function api_histories(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        if (!$user) return response()->json(['data' => [], 'total' => 0]);

        $role = $request->session()->get('role');
        $requestedFacilityId = $request->get('facility_id');
        $facility_id = $role === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;
        $workgroup_id   = $request->get('workgroup_id');
        $workstation_id = $request->get('workstation_id');
        $display_id     = $request->get('display_id');
        $display_ids    = collect(explode(',', (string) $request->get('display_ids', '')))
            ->filter(fn ($id) => ctype_digit($id) && (int) $id > 0)->map(fn ($id) => (int) $id)->unique()->take(1000)->values()->all();
        $locationNodes = collect(explode(',', (string) $request->get('location_nodes', '')))
            ->filter(fn ($node) => preg_match('/^(facility|workgroup|workstation):[1-9][0-9]*$/', $node))
            ->unique()->take(200)->values();
        $search = $request->get('search', '');
        $sort = (string) $request->get('sort', 'time');
        $order = strtolower((string) $request->get('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $limit  = max(1, min((int)$request->get('limit', 25), 100));
        $page   = max(1, (int)$request->get('page', 1));
        $offset = ($page - 1) * $limit;

        $query = DB::table('histories')
            ->join('displays',    'displays.id',    '=', 'histories.display_id')
            ->join('workstations','workstations.id','=', 'displays.workstation_id')
            ->join('workgroups',  'workgroups.id',  '=', 'workstations.workgroup_id')
            ->join('facilities',  'facilities.id',  '=', 'workgroups.facility_id')
            ->select([
                'histories.header', 'histories.id', 'histories.disabled', 'histories.result', 'histories.name', 'histories.time', 'histories.regulation',
                'displays.manufacturer', 'displays.model', 'displays.serial',
                'histories.display_id',
                'workstations.id as ws_id',
                'workgroups.id as wg_id',
                'workstations.name as ws_name',
                'workgroups.name as wg_name',
                'facilities.name as fac_name',
                'facilities.timezone as fac_timezone',
            ])
            ->whereNull('histories.deleted_at')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')
            ->when($facility_id,    fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->when($workgroup_id,   fn($q) => $q->where('workstations.workgroup_id', $workgroup_id))
            ->when($workstation_id, fn($q) => $q->where('displays.workstation_id', $workstation_id))
            ->when($display_id,     fn($q) => $q->where('histories.display_id', $display_id))
            ->when($locationNodes->isNotEmpty(), function ($q) use ($locationNodes) {
                $q->where(function ($locations) use ($locationNodes) {
                    foreach ($locationNodes as $node) {
                        [$type, $id] = explode(':', $node, 2);
                        $column = match ($type) {
                            'facility' => 'workgroups.facility_id',
                            'workgroup' => 'workstations.workgroup_id',
                            default => 'displays.workstation_id',
                        };
                        $locations->orWhere($column, (int) $id);
                    }
                });
            })
            ->when($display_ids, fn ($q) => $q->whereIn('histories.display_id', $display_ids))
            ->when($search, fn($q) => $q->where(function($q2) use ($search) {
                $q2->where('histories.name',        'like', "%$search%")
                   ->orWhere('histories.regulation','like', "%$search%")
                   ->orWhere('displays.manufacturer', 'like', "%$search%")
                   ->orWhere('displays.model',      'like', "%$search%")
                   ->orWhere('displays.serial',     'like', "%$search%")
                   ->orWhere('workstations.name',   'like', "%$search%")
                   ->orWhere('workgroups.name',     'like', "%$search%")
                   ->orWhere('facilities.name',     'like', "%$search%");
            }));

        $total = $query->count();
        $rowsQuery = clone $query;
        $chronological = false;
        switch ($sort) {
            case 'name':
                $rowsQuery->orderBy('histories.name', $order);
                break;
            case 'pattern':
                $rowsQuery->orderBy('histories.regulation', $order);
                break;
            case 'display_name':
                $rowsQuery->orderBy('displays.manufacturer', $order)
                    ->orderBy('displays.model', $order)
                    ->orderBy('displays.serial', $order);
                break;
            case 'ws_name':
                $rowsQuery->orderBy('workstations.name', $order);
                break;
            case 'wg_name':
                $rowsQuery->orderBy('workgroups.name', $order);
                break;
            case 'result':
                $rowsQuery->orderBy('histories.result', $order);
                break;
            case 'time':
            default:
                $chronological = true;
                break;
        }
        $rows = $chronological
            ? app(\App\Services\HistoryChronology::class)->page($rowsQuery, $order, $offset, $limit, $total)
            : $rowsQuery->orderBy('histories.id', 'desc')->offset($offset)->limit($limit)->get();

        $data = $rows->map(function ($r) {
            $timeObj = $r->time ? ViewerClock::historyAt($r, $r->fac_timezone ?: 'UTC') : null;

            return [
            'id'          => $r->id,
            'displayId'   => $r->display_id,
            'wsId'        => $r->ws_id,
            'wgId'        => $r->wg_id,
            'name'        => $r->name,
            'pattern'     => $r->regulation ?? '-',
            'displayName' => trim(($r->manufacturer ?? '') . ' ' . ($r->model ?? '')) . ' (' . ($r->serial ?? '') . ')',
            'wsName'      => $r->ws_name  ?? '-',
            'wgName'      => $r->wg_name  ?? '-',
            'facName'     => $r->fac_name ?? '-',
            'result' => $r->disabled ? 'excluded' : match((int) $r->result) { 2 => 'passed', 3 => 'failed', 4 => 'skipped', 5 => 'canceled', default => 'unknown' },
            'timeTs'      => $r->time ? (int) $r->time : null,
            'timeIso'     => $timeObj ? $timeObj->toIso8601String() : null,
            'timezone' => ViewerClock::timezone($r->fac_timezone ?: 'UTC'),
            'time'        => $timeObj ? $timeObj->format('Y-m-d H:i') : '-',
        ];
        });

        return response()->json(['data' => $data, 'total' => $total]);
    }

    // ─── API: TASKS ──────────────────────────────────────────────────────────
    public function api_tasks(Request $request)
    {
        $request->validate(['task_family'=>['nullable','in:caltasks,qatasks'],'task_source'=>['nullable','in:manual,policy'],'status_scope'=>['nullable','in:active,completed,all'],'task_id'=>['nullable','integer','min:1']]);
        $taskFamily=(string)$request->query('task_family','');
        $taskSource=(string)$request->query('task_source','');
        $statusScope=(string)$request->query('status_scope','active');
        $selectedTaskId=$request->integer('task_id');
        $sources=app(\App\Services\Operations\TaskScheduleSource::class);
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $user = $scope->user();
        $user_id = (int) $user->id;
        $role = $scope->isSuper() ? 'super' : 'user';

        $requestedFacilityId = $request->get('facility_id');
        $facility_id    = $role === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;
        $workgroup_id   = $request->get('workgroup_id');
        $workstation_id = $request->get('workstation_id');
        $display_id     = $request->get('display_id');
        $display_ids    = collect(explode(',', (string) $request->get('display_ids', '')))->filter()->values()->all();
        $search = $request->get('search', '');
        $sortMode = $request->get('sort_mode', 'due');
        $sort = (string) $request->get('sort', '');
        $order = strtolower((string) $request->get('order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $dueScope = $request->get('due_scope');
        $dueDate = trim((string) $request->get('due_date', ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            $dueDate = '';
        }
        $taskTypeFilter = mb_strtolower(trim((string) $request->get('task_type', '')));
        $taskTypeAliases = [
            'startup' => 'start-up',
            'start-up' => 'start-up',
            'once' => 'once',
            'daily' => 'daily',
            'weekly' => 'weekly',
            'monthly' => 'monthly',
            'quarterly' => 'quarterly',
            'semiannual' => 'semiannually',
            'semi-annually' => 'semiannually',
            'semiannually' => 'semiannually',
            'annually' => 'annually',
            'annual' => 'annually',
        ];
        $taskTypeFilter = $taskTypeAliases[$taskTypeFilter] ?? '';
        $excludeCalibration = $request->has('exclude_calibration') ? $request->boolean('exclude_calibration') : true;
        $nowTimestamp = now()->timestamp;
        $withoutTotal = $request->boolean('without_total');
        $limit  = max(1, min((int)$request->get('limit', 25), 100));
        $page   = max(1, (int)$request->get('page', 1));
        $offset = ($page - 1) * $limit;

        $taskFallbackDueExpression = "COALESCE(
            UNIX_TIMESTAMP(CONVERT_TZ(
                STR_TO_DATE(CONCAT(REPLACE(tasks.startdate, '.', '-'), ' ', LEFT(tasks.starttime, 5)), '%Y-%m-%d %H:%i'),
                COALESCE(facilities.timezone, 'UTC'),
                '+00:00'
            )),
            UNIX_TIMESTAMP(STR_TO_DATE(CONCAT(REPLACE(tasks.startdate, '.', '-'), ' ', LEFT(tasks.starttime, 5)), '%Y-%m-%d %H:%i'))
        )";
        $taskDueExpression = "COALESCE(NULLIF(tasks.nextrun, 0), {$taskFallbackDueExpression})";
        $taskDueDateLocalExpression = "DATE(CONVERT_TZ(FROM_UNIXTIME({$taskDueExpression}), '+00:00', COALESCE(facilities.timezone, 'UTC')))";
        $qaDueDateLocalExpression = "DATE(CONVERT_TZ(FROM_UNIXTIME(qa_tasks.nextdate), '+00:00', COALESCE(facilities.timezone, 'UTC')))";

        $taskRows = DB::table('tasks')
            ->join('displays', 'tasks.display_id', '=', 'displays.id')
            ->join('workstations', 'displays.workstation_id', '=', 'workstations.id')
            ->join('workgroups', 'workstations.workgroup_id', '=', 'workgroups.id')
            ->join('facilities', 'workgroups.facility_id', '=', 'facilities.id')
            ->leftJoin('task_types', 'tasks.type', '=', 'task_types.key')
            ->leftJoin('schedule_types', 'tasks.schtype', '=', 'schedule_types.client_id')
            ->where('tasks.deleted', 0)->whereNull('tasks.deleted_at')
            ->whereNotNull('tasks.type')
            ->when($excludeCalibration, fn ($q) => $q->where('tasks.type', '!=', 'cal'))
            ->whereNotNull('tasks.schtype')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')->whereNull('workgroups.deleted_at')->whereNull('facilities.deleted_at')->where('displays.is_deleted',0)
            ->when($statusScope === 'active', fn ($q) => $this->applyCompletedOneShotTaskVisibilityGuard($q))
            ->when($statusScope === 'completed', fn ($q) => $q->whereIn('tasks.schtype',[0,1])->where('tasks.lastrun','>',0)->where('tasks.nextrun',0))
            ->where(fn ($q) => $q->whereRaw($taskDueExpression . ' > 0')->orWhere('tasks.activation_known', 0)->orWhere('tasks.disabled', 1)
                ->when($statusScope !== 'active',fn($q)=>$q->orWhere('tasks.lastrun','>',0)))
            ->when($selectedTaskId,fn($q)=>$q->where('tasks.id',$selectedTaskId))
            ->when($excludeCalibration, fn ($q) => $q->whereRaw("COALESCE(LOWER(task_types.title), '') != ?", ['calibration']))
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->when($workgroup_id, fn($q) => $q->where('workgroups.id', $workgroup_id))
            ->when($workstation_id, fn($q) => $q->where('workstations.id', $workstation_id))
            ->when($display_id, fn($q) => $q->where('tasks.display_id', $display_id))
            ->when(!empty($display_ids), fn($q) => $q->whereIn('tasks.display_id', $display_ids))
            ->when($search, fn($q) => $q->where(function ($q2) use ($search) {
                $q2->where('displays.manufacturer', 'like', "%$search%")
                    ->orWhere('displays.model', 'like', "%$search%")
                    ->orWhere('displays.serial', 'like', "%$search%")
                    ->orWhere('workstations.name', 'like', "%$search%")
                    ->orWhere('workgroups.name', 'like', "%$search%")
                    ->orWhere('facilities.name', 'like', "%$search%")
                    ->orWhere('task_types.title', 'like', "%$search%")
                    ->orWhere('schedule_types.title', 'like', "%$search%");
            }))
            ->when($taskTypeFilter !== '', fn($q) => $q->whereRaw("LOWER(COALESCE(schedule_types.title, '')) = ?", [$taskTypeFilter]))
            ->when($dueDate !== '', fn($q) => $q->whereRaw($taskDueDateLocalExpression . ' = ?', [$dueDate]))
            ->select([
                DB::raw("'task' as record_type"),
                'tasks.id',
                'tasks.display_id',
                'tasks.type as task_type_key',
                'tasks.schtype as schedule_type_id',
                'tasks.status',
                'tasks.lastrun',
                'tasks.nextrun',
                'tasks.disabled', 'tasks.activation_known',
                'tasks.sync',
                DB::raw('(SELECT last_sent_at FROM native_task_deliveries WHERE task_id = tasks.id) as delivery_sent_at'),
                DB::raw('(SELECT observed_at FROM native_task_deliveries WHERE task_id = tasks.id) as delivery_observed_at'),
                'tasks.deleted',
                'task_types.title as task_name',
                'schedule_types.title as schedule_name',
                DB::raw($taskDueExpression . ' as due_at'),
                DB::raw($taskDueExpression . ' as computed_due_at'),
                'tasks.startdate',
                'tasks.starttime',
                'tasks.created_at as created_at',
                'displays.manufacturer',
                'displays.model',
                'displays.serial',
                'displays.workstation_id',
                'workstations.id as ws_id',
                'workgroups.id as wg_id',
                'facilities.id as fac_id',
                'workstations.name as ws_name',
                'workgroups.name as wg_name',
                'facilities.name as fac_name',
                'facilities.timezone as fac_timezone',
            ]);

        $qaRows = DB::table('qa_tasks')
            ->when($selectedTaskId || $statusScope === 'completed',fn($q)=>$q->whereRaw('1=0'))
            ->join('displays', 'qa_tasks.display_id', '=', 'displays.id')
            ->join('workstations', 'displays.workstation_id', '=', 'workstations.id')
            ->join('workgroups', 'workstations.workgroup_id', '=', 'workgroups.id')
            ->join('facilities', 'workgroups.facility_id', '=', 'facilities.id')
            ->where('qa_tasks.deleted', 0)
            ->whereNull('qa_tasks.deleted_at')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')->whereNull('workgroups.deleted_at')->whereNull('facilities.deleted_at')->where('displays.is_deleted',0)
            ->where('qa_tasks.nextdate', '>', 0)
            ->where('qa_tasks.nextdate', '<', 4294967295)
            ->when($excludeCalibration, fn ($q) => $q->whereRaw("COALESCE(LOWER(qa_tasks.name), '') != ?", ['calibration']))
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->when($workgroup_id, fn($q) => $q->where('workgroups.id', $workgroup_id))
            ->when($workstation_id, fn($q) => $q->where('workstations.id', $workstation_id))
            ->when($display_id, fn($q) => $q->where('qa_tasks.display_id', $display_id))
            ->when(!empty($display_ids), fn($q) => $q->whereIn('qa_tasks.display_id', $display_ids))
            ->when($search, fn($q) => $q->where(function ($q2) use ($search) {
                $q2->where('displays.manufacturer', 'like', "%$search%")
                    ->orWhere('displays.model', 'like', "%$search%")
                    ->orWhere('displays.serial', 'like', "%$search%")
                    ->orWhere('workstations.name', 'like', "%$search%")
                    ->orWhere('workgroups.name', 'like', "%$search%")
                    ->orWhere('facilities.name', 'like', "%$search%")
                    ->orWhere('qa_tasks.name', 'like', "%$search%");
            }))
            ->when($taskTypeFilter !== '', fn($q) => $q->whereRaw("LOWER(COALESCE(qa_tasks.freq, '')) = ?", [$taskTypeFilter]))
            ->when($dueDate !== '', fn($q) => $q->whereRaw($qaDueDateLocalExpression . ' = ?', [$dueDate]));

        $qaRows = $this->applyQaTaskVisibilityGuard($qaRows)
            ->select([
                DB::raw("'qa_task' as record_type"),
                'qa_tasks.id',
                'qa_tasks.display_id',
                DB::raw('NULL as task_type_key'),
                DB::raw('0 as schedule_type_id'),
                DB::raw('qa_tasks.taskStatus as status'),
                DB::raw('qa_tasks.lastrundate as lastrun'),
                DB::raw('qa_tasks.nextdate as nextrun'),
                DB::raw('0 as disabled'), DB::raw('1 as activation_known'),
                DB::raw('qa_tasks.sync as sync'),
                DB::raw('NULL as delivery_sent_at'),
                DB::raw('NULL as delivery_observed_at'),
                DB::raw('0 as deleted'),
                'qa_tasks.name as task_name',
                'qa_tasks.freq as schedule_name',
                'qa_tasks.nextdate as due_at',
                'qa_tasks.nextdate as computed_due_at',
                DB::raw('NULL as startdate'),
                DB::raw('NULL as starttime'),
                'qa_tasks.created_at as created_at',
                'displays.manufacturer',
                'displays.model',
                'displays.serial',
                'displays.workstation_id',
                'workstations.id as ws_id',
                'workgroups.id as wg_id',
                'facilities.id as fac_id',
                'workstations.name as ws_name',
                'workgroups.name as wg_name',
                'facilities.name as fac_name',
                'facilities.timezone as fac_timezone',
            ]);

        $buildAllRowsQuery = function () use ($taskRows, $qaRows, $sources, $taskSource, $taskFamily) {
            $query=DB::query()->fromSub((clone $taskRows)->unionAll(clone $qaRows), 'all_scheduler_rows');
            if ($taskFamily) $query->where('all_scheduler_rows.record_type',$taskFamily === 'qatasks' ? 'qa_task' : 'task');
            $sources->filter($query,$taskSource);
            return $query;
        };

        $rowsQuery = $buildAllRowsQuery();
        if ($sort !== '') {
            switch ($sort) {
                case 'task_name':
                    $rowsQuery->orderBy('task_name', $order);
                    break;
                case 'display_name':
                    $rowsQuery->orderBy('manufacturer', $order)
                        ->orderBy('model', $order)
                        ->orderBy('serial', $order);
                    break;
                case 'schedule_name':
                    $rowsQuery->orderBy('schedule_name', $order);
                    break;
                case 'due_at':
                    $rowsQuery->orderBy('computed_due_at', $order);
                    break;
                case 'created_at':
                    $rowsQuery->orderBy('created_at', $order);
                    break;
                default:
                    break;
            }
            $rowsQuery->orderBy('id', $order === 'asc' ? 'asc' : 'desc');
        } else {
            switch ($sortMode) {
                case 'latest':
                    $rowsQuery->orderBy('created_at', 'desc')->orderBy('id', 'desc');
                    break;
                case 'due_desc':
                    $rowsQuery->orderBy('computed_due_at', 'desc')->orderBy('id', 'desc');
                    break;
                default:
                    $rowsQuery
                        ->orderByRaw('CASE WHEN computed_due_at >= ? THEN 0 ELSE 1 END', [$nowTimestamp])
                        ->orderByRaw('CASE WHEN computed_due_at >= ? THEN computed_due_at END ASC', [$nowTimestamp])
                        ->orderByRaw('CASE WHEN computed_due_at < ? THEN computed_due_at END DESC', [$nowTimestamp])
                        ->orderBy('id', 'desc');
                    break;
            }
        }

        $countCacheKey = 'scheduler:tasks:count:' . md5(json_encode([
            'task_family'=>$taskFamily,'task_source'=>$taskSource,'status_scope'=>$statusScope,'task_id'=>$selectedTaskId,'exclude_calibration'=>$excludeCalibration,
            'facility_id' => $facility_id,
            'workgroup_id' => $workgroup_id,
            'workstation_id' => $workstation_id,
            'display_id' => $display_id,
            'display_ids' => $display_ids,
            'search' => $search,
            'due_scope' => $dueScope,
            'due_date' => $dueDate,
            'task_type' => $taskTypeFilter,
        ]));

        if ($dueScope === 'due') {
            $dueRows = $rowsQuery->get()
                ->filter(function ($row) use ($nowTimestamp) {
                    if ($this->hasCompletedSchedulerRun($row)) return false;
                    $timestamp = $this->resolveRecordDueTimestamp($row);
                    if ($timestamp <= 0 || !(bool) ($row->activation_known ?? true) || (int) ($row->disabled ?? 0) === 1 || (int) ($row->deleted ?? 0) === 1) {
                        return false;
                    }

                    return $timestamp <= $nowTimestamp
                        || \Carbon\Carbon::createFromTimestampUTC($timestamp)
                            ->setTimezone($row->fac_timezone ?: config('app.timezone', 'UTC'))
                            ->isToday();
                })
                ->values();

            $total = $withoutTotal ? null : $dueRows->count();
            $rows = $dueRows->slice($offset, $limit)->values();
        } else {
            $total = $withoutTotal
                ? null
                : app(\App\Services\Operations\LiveRevision::class)->remember($countCacheKey, $scope->isSuper() ? null : (int) $scope->user()->facility_id, function () use ($buildAllRowsQuery) {
                    return $buildAllRowsQuery()->count();
                });
            $rows = $rowsQuery->offset($offset)->limit($limit)->get();
        }

        $origins=$sources->forRows($rows);
        $data = $rows->map(function($r) use($origins,$sources) {
            $displayTimezone = ViewerClock::timezone($r->fac_timezone ?: 'UTC');
            [$ts, $dueFormatted] = $this->schedulerDuePresentation($r, $displayTimezone);
            $createdFormatted = $r->created_at
                ? \Carbon\Carbon::parse($r->created_at, config('app.timezone', 'UTC'))->setTimezone($displayTimezone)->format('d M Y H:i')
                : 'Not recorded';
            $lastExecutionFormatted = $this->formatSchedulerLastExecutionAt($r);
            $dueObj = $ts
                ? \Carbon\Carbon::createFromTimestampUTC($ts)->setTimezone($displayTimezone)
                : null;
            $isPast = $dueObj ? $dueObj->isPast() : false;
            $isDue = $dueObj ? ($isPast || $dueObj->isToday()) : false;
            $isSoon = $dueObj ? (!$isDue && $dueObj->diffInDays(\Carbon\Carbon::now($displayTimezone)) <= 7) : false;
            $derivedStatus = $this->resolveSchedulerStatus($r, $ts, $isPast);
            $enabled = (bool) ($r->activation_known ?? true) && ((int) ($r->disabled ?? 0) !== 1) && ((int) ($r->deleted ?? 0) !== 1);
            return [
                'id'          => $r->id,
                'source'      => ($r->record_type ?? '')==='task' ? ($origins[$r->id] ?? $sources->manual()) : $sources->manual('qa_task'),
                'type'        => $r->record_type,
                'displayId'   => $r->display_id,
                'displayName' => trim(($r->manufacturer ?? '') . ' ' . ($r->model ?? '')) . ' (' . ($r->serial ?? '') . ')',
                'wsId'        => $r->ws_id ?? $r->workstation_id,
                'wgId'        => $r->wg_id ?? null,
                'facId'       => $r->fac_id ?? null,
                'wsName'      => $r->ws_name  ?? '-',
                'wgName'      => $r->wg_name  ?? '-',
                'facName'     => $r->fac_name ?? '-',
                'taskName'    => $this->resolveTaskTypeLabel($r->task_type_key ?? null, $r->task_name ?? null, $r->record_type ?? null),
                'scheduleName'=> $r->schedule_name ?? '-',
                'lastExecutionAt' => $lastExecutionFormatted,
                'information' => app(\App\Services\Operations\TaskSyncPresentation::class)->states($r),
                'createdAt'   => $createdFormatted,
                'dueAt'       => $dueFormatted,
                'dueColor'    => !$enabled ? 'neutral' : ($isDue ? 'danger' : ($isSoon ? 'warning' : 'neutral')),
                'isOverdue'   => $enabled && $isPast,
                'status'      => $derivedStatus['label'],
                'statusColor' => $derivedStatus['tone'],
                'enabledLabel'=> !(bool) ($r->activation_known ?? true) ? 'Enabled state not reported' : ($enabled ? 'Enabled' : 'Disabled'),
                'enabledColor'=> $enabled ? 'success' : 'slate',
            ];
        });

        return response()->json([
            'data' => $data,
            'total' => $total,
        ]);
    }

    public function api_calibration_tasks(Request $request)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $user = $scope->user();
        $user_id = (int) $user->id;
        $role = $scope->isSuper() ? 'super' : 'user';

        $facility_id = $scope->isSuper() ? $request->get('facility_id') : $user->facility_id;
        $workgroup_id   = $request->get('workgroup_id');
        $workstation_id = $request->get('workstation_id');
        $display_id     = $request->get('display_id');
        $display_ids    = collect(explode(',', (string) $request->get('display_ids', '')))->filter()->values()->all();
        $search = $request->get('search', '');
        $dueScope = $request->get('due_scope');
        $sort   = (string) $request->get('sort', 'created_at');
        $order  = strtolower((string) $request->get('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $limit  = max(1, min((int) $request->get('limit', 25), 100));
        $page   = max(1, (int) $request->get('page', 1));
        $offset = ($page - 1) * $limit;
        $nowTimestamp = now()->timestamp;

        $query = DB::table('tasks')
            ->when($request->boolean('additional_only'),fn($q)=>$q->whereExists(fn($sub)=>$sub->selectRaw('1')->from('operations_events as additional_request')
                ->where('additional_request.subject_type','task')->where('additional_request.event_type','calibration.additional_requested')
                ->whereColumn('additional_request.subject_id','tasks.id')))
            ->join('displays', 'tasks.display_id', '=', 'displays.id')
            ->join('workstations', 'displays.workstation_id', '=', 'workstations.id')
            ->join('workgroups', 'workstations.workgroup_id', '=', 'workgroups.id')
            ->join('facilities', 'workgroups.facility_id', '=', 'facilities.id')
            ->leftJoin('users', 'tasks.user_id', '=', 'users.id')
            ->leftJoin('task_types', 'tasks.type', '=', 'task_types.key')
            ->leftJoin('schedule_types', 'tasks.schtype', '=', 'schedule_types.client_id')
            ->whereIn('tasks.type', TasksController::MANUAL_CALIBRATION_TASK_TYPES)
            ->where('tasks.deleted', 0)->whereNull('tasks.deleted_at')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')->whereNull('workgroups.deleted_at')->whereNull('facilities.deleted_at')->where('displays.is_deleted',0)
            ->where(function ($query) {
                $query->where('tasks.nextrun', '>', 0)->orWhere('tasks.disabled', 1)->orWhere('tasks.activation_known', 0)
                    ->orWhere(function ($fallback) {
                        $fallback->where('tasks.nextrun', 0)
                            ->whereNotNull('tasks.startdate')
                            ->whereNotNull('tasks.starttime')
                            ->where('tasks.startdate', '!=', '')
                            ->where('tasks.starttime', '!=', '');
                    });
            })
            ->when($facility_id, fn($q) => $q->where('workgroups.facility_id', $facility_id))
            ->when($workgroup_id, fn($q) => $q->where('workgroups.id', $workgroup_id))
            ->when($workstation_id, fn($q) => $q->where('workstations.id', $workstation_id))
            ->when($display_id, fn($q) => $q->where('displays.id', $display_id))
            ->when(!empty($display_ids), fn($q) => $q->whereIn('displays.id', $display_ids))
            ->when($search, fn($q) => $q->where(function($q2) use ($search) {
                $q2->where('displays.manufacturer', 'like', "%$search%")
                    ->orWhere('displays.model', 'like', "%$search%")
                    ->orWhere('displays.serial', 'like', "%$search%")
                    ->orWhere('workstations.name', 'like', "%$search%")
                    ->orWhere('workgroups.name', 'like', "%$search%")
                    ->orWhere('facilities.name', 'like', "%$search%")
                    ->orWhere('task_types.title', 'like', "%$search%")
                    ->orWhere('schedule_types.title', 'like', "%$search%");
            }))
              ->select([
                  DB::raw("'task' as record_type"),
                  'tasks.id',
                  'tasks.display_id',
                  'workstations.id as ws_id',
                  'workgroups.id as wg_id',
                  'facilities.id as fac_id',
                  'tasks.nextrun as due_at',
                  'tasks.nextrun',
                  'tasks.created_at',
                  'tasks.status',
                  'tasks.lastrun',
                  'tasks.sync',
                  DB::raw('(SELECT last_sent_at FROM native_task_deliveries WHERE task_id = tasks.id) as delivery_sent_at'),
                DB::raw('(SELECT observed_at FROM native_task_deliveries WHERE task_id = tasks.id) as delivery_observed_at'),
                  'tasks.disabled', 'tasks.activation_known',
                  'tasks.deleted',
                  'tasks.schtype',
                  'tasks.user_id',
                  'tasks.startdate',
                  'tasks.starttime',
                  'task_types.title as task_name',
                  'schedule_types.title as schedule_name',
                  'displays.manufacturer',
                  'displays.model',
                  'displays.serial',
                  'workstations.name as ws_name',
                  'workgroups.name as wg_name',
                  'facilities.name as fac_name',
                  'facilities.timezone as fac_timezone',
                  'users.fullname as created_by_fullname',
                  'users.name as created_by_name',
                  'users.email as created_by_email',
              ]);

        $rowsQuery = (clone $query);
        switch ($sort) {
            case 'display_name':
                $rowsQuery->orderByRaw(
                    "LOWER(CONCAT(COALESCE(displays.manufacturer,''), ' ', COALESCE(displays.model,''), ' ', COALESCE(displays.serial,''))) {$order}"
                );
                break;
            case 'task_name':
                $rowsQuery->orderBy('task_types.title', $order);
                break;
            case 'schedule_name':
                $rowsQuery->orderBy('schedule_types.title', $order);
                break;
            case 'due_at':
                $rowsQuery->orderBy('tasks.nextrun', $order);
                break;
            case 'created_at':
            default:
                $rowsQuery->orderBy('tasks.created_at', $order);
                break;
        }

        if ($dueScope === 'due') {
            $filteredRows = $rowsQuery
                ->orderBy('tasks.id', $order === 'asc' ? 'asc' : 'desc')
                ->get()
                ->filter(function ($row) use ($nowTimestamp) {
                    if ($this->hasCompletedSchedulerRun($row)) return false;
                    $timestamp = $this->resolveRecordDueTimestamp($row);
                    if ($timestamp <= 0 || !(bool) ($row->activation_known ?? true) || (int) ($row->disabled ?? 0) === 1 || (int) ($row->deleted ?? 0) === 1) {
                        return false;
                    }

                    return $timestamp <= $nowTimestamp
                        || \Carbon\Carbon::createFromTimestampUTC($timestamp)
                            ->setTimezone($row->fac_timezone ?: config('app.timezone', 'UTC'))
                            ->isToday();
                })
                ->values();

            $total = $filteredRows->count();
            $rows = $filteredRows->slice($offset, $limit)->values();
        } else {
            $total = $query->count();
            $rows = $rowsQuery
                ->orderBy('tasks.id', $order === 'asc' ? 'asc' : 'desc')
                ->offset($offset)
                ->limit($limit)
                ->get();
        }

        $canManage = $scope->canWrite();
        $sources = $canManage ? app(\App\Services\Operations\TaskScheduleSource::class)->forRows($rows) : [];
        $mode = app(\App\Services\Operations\FacilityQualityMode::class);
        $policyFacilities = $canManage && $mode->enabled()
            ? $rows->pluck('fac_id')->unique()->filter(fn ($id) => $mode->policy((int) $id))->flip()
            : collect();

        $data = $rows->map(function ($r) use ($canManage, $sources, $policyFacilities) {
            $displayTimezone = ViewerClock::timezone($r->fac_timezone ?: 'UTC');
            [$ts, $dueAt] = $this->schedulerDuePresentation($r, $displayTimezone);
            $due = $ts ? \Carbon\Carbon::createFromTimestampUTC($ts)->setTimezone($displayTimezone) : null;
            $isInactive = !(bool) ($r->activation_known ?? true) || (int) ($r->disabled ?? 0) === 1 || (int) ($r->deleted ?? 0) === 1;
            $isDue = $due && ($due->isPast() || $due->isToday());
            $isSoon = $due && !$isDue && $due->diffInDays(\Carbon\Carbon::now($displayTimezone)) <= 7;
            return [
                  'id' => $r->id,
                  'canDelete' => $canManage && ($sources[$r->id]['key'] ?? null) === 'manual' && !$policyFacilities->has($r->fac_id),
                  'displayId' => $r->display_id,
                  'workstationId' => $r->ws_id,
                  'workgroupId' => $r->wg_id,
                  'facilityId' => $r->fac_id,
                  'displayName' => trim(($r->manufacturer ?? '') . ' ' . ($r->model ?? '')) . ' (' . ($r->serial ?? '') . ')',
                  'wsName' => $r->ws_name ?? '-',
                  'wgName' => $r->wg_name ?? '-',
                  'facName' => $r->fac_name ?? '-',
                  'taskName' => $r->task_name ?: 'Calibration',
                  'scheduleName' => $r->schedule_name ?: 'Manual',
                  'dueAt' => $dueAt,
                  'dueAtTs' => $ts ?: null,
                  'dueColor' => $isInactive ? 'neutral' : ($isDue ? 'danger' : ($isSoon ? 'warning' : 'neutral')),
                  'createdAt' => $r->created_at ? \Carbon\Carbon::parse($r->created_at, config('app.timezone'))->setTimezone($displayTimezone)->format('d M Y H:i') : 'Not recorded',
                  'createdBy' => $r->created_by_fullname ?: ($r->created_by_name ?: ($r->created_by_email ?: 'System')),
                  'information' => app(\App\Services\Operations\TaskSyncPresentation::class)->states($r),
                  'statusLabel' => app(\App\Services\Operations\TaskSyncPresentation::class)->states($r)['execution']['label'],
                  'statusTone' => app(\App\Services\Operations\TaskSyncPresentation::class)->states($r)['execution']['tone'],
                  'startAt' => trim(($r->startdate ?? '') . ' ' . ($r->starttime ?? '')),
              ];
          });

        return response()->json(['data' => $data, 'total' => $total]);
    }

    // ─── API: ALERTS ─────────────────────────────────────────────────────────
    public function api_alerts(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        if (!$user) return response()->json(['data' => [], 'total' => 0]);

        $requestedFacilityId = $request->get('facility_id');
        $userRole    = \App\Helpers\AuthHelper::getCurrentUserRole();
        $facility_id = $userRole === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? $requestedFacilityId : null)
            : $user->facility_id;
        $search = $request->get('search', '');
        $limit  = (int)$request->get('limit', 25);
        $page   = (int)$request->get('page', 1);
        $offset = ($page - 1) * $limit;

        $query = DB::table('alerts')
            ->leftJoin('facilities', 'facilities.id', '=', 'alerts.facility_id')
            ->select(['alerts.id', 'alerts.email', 'alerts.actived', 'alerts.daily_report',
                      'alerts.facility_id', 'facilities.name as fac_name'])
            ->when($facility_id, fn($q) => $q->where('alerts.facility_id', $facility_id))
            ->when($search, fn($q) => $q->where(function($q2) use ($search) {
                $q2->where('alerts.email',    'like', "%$search%")
                   ->orWhere('facilities.name','like', "%$search%");
            }));

        $total = $query->count();
        $rows  = (clone $query)->orderBy('alerts.email')->offset($offset)->limit($limit)->get();

        $data = $rows->map(fn($r) => [
            'id'           => $r->id,
            'email'        => $r->email,
            'facilityId'   => $r->facility_id,
            'facName'      => $r->fac_name ?? '-',
            'dailyReport'  => (bool)$r->daily_report,
            'active'       => (bool)$r->actived,
        ]);

        return response()->json(['data' => $data, 'total' => $total]);
    }

    // ─── API: ALERTS TOGGLE ──────────────────────────────────────────────────
    public function api_alerts_toggle(Request $request, $id)
    {
        $userId = $request->session()->get('id');
        $user = \App\Models\User::find($userId);
        $userRole = \App\Helpers\AuthHelper::getCurrentUserRole();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!in_array($userRole, ['super', 'admin'], true)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $alert = \App\Models\Alert::findOrFail($id);

        if ($userRole !== 'super' && (int) $alert->facility_id !== (int) $user->facility_id) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $alert->update(['actived' => !$alert->actived]);
        return response()->json(['success' => true, 'active' => (bool) $alert->actived]);
    }

    // ─── API: FACILITIES ─────────────────────────────────────────────────────
    public function api_facilities(Request $request)
    {
        $user_id = $request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        $role = $request->session()->get('role');
        if (!$user) return response()->json(['data' => [], 'total' => 0]);

        $type = $request->get('type');
        $search = $request->get('search', '');
        $sort = (string) $request->get('sort', 'name');
        $order = strtolower((string) $request->get('order', 'asc')) === 'desc' ? 'desc' : 'asc';
        $limit  = (int)$request->get('limit', 25);
        $page   = (int)$request->get('page', 1);
        $offset = ($page - 1) * $limit;

        $query = DB::table('facilities')
            ->leftJoin(DB::raw('(SELECT facility_id, COUNT(*) as cnt FROM workgroups WHERE deleted_at IS NULL GROUP BY facility_id) wgc'),'wgc.facility_id', '=', 'facilities.id')
            ->leftJoin(DB::raw('(SELECT facility_id, COUNT(*) as cnt FROM users GROUP BY facility_id) uc'),'uc.facility_id', '=', 'facilities.id')
            ->leftJoin(DB::raw('(
                SELECT w2.facility_id, COUNT(d.id) as cnt,
                    SUM(CASE WHEN d.status = 1 THEN 1 ELSE 0 END) as ok_cnt,
                    SUM(CASE WHEN d.status = 2 THEN 1 ELSE 0 END) as failed_cnt
                FROM displays d
                JOIN workstations ws ON ws.id = d.workstation_id
                JOIN workgroups w2 ON w2.id = ws.workgroup_id
                WHERE d.deleted_at IS NULL AND ws.deleted_at IS NULL
                GROUP BY w2.facility_id
            ) dc'),'dc.facility_id', '=', 'facilities.id')
            ->select([
                'facilities.id', 'facilities.name', 'facilities.location', 'facilities.timezone',
                DB::raw('COALESCE(wgc.cnt, 0) as workgroups_count'),
                DB::raw('COALESCE(uc.cnt, 0) as users_count'),
                DB::raw('COALESCE(dc.cnt, 0) as displays_count'),
                DB::raw('COALESCE(dc.ok_cnt, 0) as ok_displays_count'),
                DB::raw('COALESCE(dc.failed_cnt, 0) as failed_displays_count'),
            ])
            ->whereNull('facilities.deleted_at')
            ->when($role !== 'super', fn($q) => $q->where('facilities.id', $user->facility_id))
            ->when($type === 'ok', fn($q) => $q->whereRaw('COALESCE(dc.failed_cnt, 0) = 0 AND COALESCE(dc.ok_cnt, 0) = COALESCE(dc.cnt, 0) AND COALESCE(dc.cnt, 0) > 0'))
            ->when($type === 'failed', fn($q) => $q->whereRaw('COALESCE(dc.failed_cnt, 0) > 0'))
            ->when($search, fn($q) => $q->where(function($q2) use ($search) {
                $q2->where('facilities.name', 'like', "%$search%")
                   ->orWhere('facilities.timezone','like', "%$search%");
            }));

        $sortableMap = [
            'name' => 'facilities.name',
            'location' => 'facilities.location',
            'timezone' => 'facilities.timezone',
            'workgroupsCount' => DB::raw('COALESCE(wgc.cnt, 0)'),
            'usersCount' => DB::raw('COALESCE(uc.cnt, 0)'),
            'displaysCount' => DB::raw('COALESCE(dc.cnt, 0)'),
        ];
        $sortColumn = $sortableMap[$sort] ?? 'facilities.name';

        $pastIssueCounts = [];
        $attentionCounts = [];
        $rows = collect();
        $total = 0;

        $computeCounts = function (array $facilityIds) use (&$pastIssueCounts, &$attentionCounts) {
            if (empty($facilityIds)) return;
            $attentionDisplayRows = DB::table('displays')
                ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
                ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
                ->leftJoin('display_preferences as excluded_pref', function ($join) {
                    $join->on('excluded_pref.display_id', '=', 'displays.id')->where('excluded_pref.name', '=', 'exclude')->where('excluded_pref.value', '=', '1');
                })
                ->whereNull('excluded_pref.id')
                ->whereNull('displays.deleted_at')
                ->whereNull('workstations.deleted_at')
                ->whereIn('facilities.id', $facilityIds)
                ->select(['displays.id', DB::raw('facilities.id as facility_id'), 'displays.status', 'displays.errors', 'displays.updated_at'])
                ->get()->map(fn ($row) => (array) $row)->all();
            $attentionDisplayRows = $this->applyDashboardFailedDisplayMode($attentionDisplayRows);
            $pastIssueCounts = collect($attentionDisplayRows)->filter(fn ($row) => (int) ($row['status'] ?? 0) === 1 && !empty($row['has_unresolved_failure']))->groupBy(fn ($row) => (int) ($row['facility_id'] ?? 0))->map(fn ($group) => $group->count())->all();
            $attentionCounts = collect($attentionDisplayRows)->filter(fn ($row) => (int) ($row['status'] ?? 0) !== 1)->groupBy(fn ($row) => (int) ($row['facility_id'] ?? 0))->map(fn ($group) => $group->count())->all();
        };

        if ($type === 'past_issue') {
            $allRows = (clone $query)->orderBy($sortColumn, $order)->orderBy('facilities.id', 'asc')->get();
            $allIds = $allRows->pluck('id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
            $computeCounts($allIds);
            $filteredRows = $allRows->filter(fn ($r) => (int) ($pastIssueCounts[(int) $r->id] ?? 0) > 0)->values();
            $total = $filteredRows->count();
            $rows = $filteredRows->slice($offset, $limit)->values();
        } else {
            $total = $query->count();
            $rows = (clone $query)->orderBy($sortColumn, $order)->orderBy('facilities.id', 'asc')->offset($offset)->limit($limit)->get();
            $pageIds = $rows->pluck('id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
            $computeCounts($pageIds);
        }

        $data = collect($rows)->map(function($r) use ($role, $attentionCounts, $pastIssueCounts) {
            $attentionCount = (int) ($attentionCounts[(int) $r->id] ?? 0);
            $pastIssueCount = (int) ($pastIssueCounts[(int) $r->id] ?? 0);
            return [
                'id' => $r->id,
                'name' => $r->name,
                'location' => $r->location ?? '-',
                'timezone' => $r->timezone ?? '-',
                'workgroupsCount' => (int)$r->workgroups_count,
                'usersCount' => (int)$r->users_count,
                'displaysCount' => (int)$r->displays_count,
                'okDisplaysCount' => (int)$r->ok_displays_count,
                'failedDisplaysCount' => (int)$r->failed_displays_count,
                'currentIssueCount' => $attentionCount,
                'pastIssueCount' => $pastIssueCount,
                'displayHealth' => $attentionCount > 0 ? 'failed' : (((int)$r->displays_count > 0) && ((int)$r->ok_displays_count === (int)$r->displays_count) ? 'ok' : 'unknown'),
                'canManage' => in_array($role, ['super', 'admin'], true),
                'canDelete' => $role === 'super',
            ];
        });

        return response()->json(['data' => $data, 'total' => $total]);
    }
}
