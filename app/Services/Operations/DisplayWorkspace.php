<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\ScheduleType;
use App\Services\DisplayAssets;
use App\Services\HistoryChronology;
use App\Support\CalibrationSettings;
use App\Support\DisplayConnectionStatus;
use App\Support\PerfectLumStagingControls;
use App\Support\ReportScore;
use App\Support\ViewerClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** A read-only view of one PerfectLum display. Opening a tab never queues work. */
final class DisplayWorkspace
{
    private const CALIBRATION_KEYS = [
        'CalibrationPresents', 'CalibrationType', 'Gamma', 'WhiteLevel', 'SetWhiteLevel',
        'BlackLevel', 'SetBlackLevel', 'AdjustColorTemperature', 'ColorTemperatureAdjustment',
        'ColorTemperature', 'gamut_name', 'AdjustGamut', 'CreateICCICMProfile',
    ];

    public function __construct(
        private readonly DisplayAssets $assets,
        private readonly QaStatusService $qaStatus,
        private readonly NativePolicyResolver $nativePolicies,
        private readonly PolicyResolver $policies,
        private readonly TaskSyncPresentation $presentation,
        private readonly TaskScheduleSource $sources,
    ) {}

    public function forDisplay(ScopeAccess $scope, int $id, string $tab = 'overview'): array
    {
        if (!in_array($tab, ['tasks', 'history', 'cal', 'asset', 'log'], true)) $tab = 'overview';

        // Same persisted roles, ancestor checks, deleted flags and product scope as Assets.
        $display = $this->assets->query($scope)->with([
            'preferences' => fn ($q) => $q->whereIn('name', [
                'exclude', 'InventoryNumber', 'Inventarnummer', 'InstalationDate',
                'ResolutionHorizontal', 'ResolutionVertical', 'InternalSensor',
            ]),
            'workstation.workgroup.facility',
            'workstation.preferences' => fn ($q) => $q->whereIn('name', [
                ...self::CALIBRATION_KEYS, 'DataBaseSynchronizationInterval', 'DataBaseSynchronizationInterval_LastTime', 'appname', 'appversion',
            ]),
        ])->findOrFail($id);
        $station = $display->workstation;
        $group = $station->workgroup;
        $facility = $group->facility;
        $sourceZone = TaskSyncPresentation::timezone($facility->timezone);
        $timezone = ViewerClock::timezone($sourceZone);
        $identity = [
            'id' => $id, 'model' => trim($display->manufacturer.' '.$display->model) ?: 'Display #'.$id,
            'serial' => $display->serial ?: '',
            'facilityId' => (int) $facility->id, 'facility' => $facility->name,
            'workgroupId' => (int) $group->id, 'workgroup' => $group->name,
            'workstationId' => (int) $station->id, 'workstation' => $station->name,
        ];
        $excluded = $display->preferences->contains(fn ($row) => $row->name === 'exclude' && CalibrationSettings::boolean($row->value));
        $canManage = $scope->canWrite();
        $mode = app(FacilityQualityMode::class);
        $policyMode = $mode->enabled() && $mode->policy((int) $facility->id);
        $app = trim((string) $station->app) ?: trim((string) $station->preferences->firstWhere('name', 'appname')?->value);
        $canSchedule = $canManage && !$excluded && $display->active && !$policyMode && strcasecmp($app, 'PerfectLum') === 0;
        $canCalibrate = $canSchedule && strcasecmp((string) $station->app, 'PerfectLum') === 0
            && PerfectLumStagingControls::permits($station);

        $connection = app(DisplayConnectionStatus::class)->forDisplay($display, $station, timezone: $timezone);
        if ($connection['tone'] === 'muted') $connection['tone'] = 'neutral';
        $sync = (string) $station->preferences->firstWhere('name', 'DataBaseSynchronizationInterval_LastTime')?->value;
        $lastSync = ctype_digit($sync) && (int) $sync <= 4102444800 ? TaskSyncPresentation::time($sync, $timezone, true) : null;
        $status = $this->qaStatus->forDisplay($display);
        $qa = $this->qaResult($status['result']);
        $qa['label'] = QaOverviewRows::resultLabel($status);
        $qaEvidence = $this->evidence($status['evidence'], $timezone);
        $standalone = $this->evidence($status['standalone_reports'][0] ?? null, $timezone);
        $schedule = match ($status['schedule']) {
            'overdue' => $this->badge('Overdue', 'danger'),
            'due_today' => $this->badge('Due today', 'warning'),
            'on_time' => $this->badge('On time', 'success'),
            'not_applicable' => $this->badge('Not applicable'),
            default => $status['program_completed'] ? $this->badge('Program completed', 'success') : $this->badge('No schedule'),
        };
        $nextDue = TaskSyncPresentation::time($status['next_due_at'], $timezone);
        $policy = $this->policy($status['effective_program'] ?? $status['effective_policy'], $identity);
        // Only read the active panel. In particular, the overview never downloads
        // the large steps/graph payloads that back the history metrics.
        $calibrationPolicy = $settings = [];
        if ($tab === 'cal') {
            $programs = app(NativeDisplayProgram::class);
            $calibrationPolicy = $this->policy(
                ($programs->enabled() ? $programs->effective($display, null, 'calibration') : null)
                    ?? $this->nativePolicies->effectiveForWorkstation($station, 'calibration')
                    ?? $this->policies->effectiveForDisplay($display, 'calibration'), $identity
            );
            $settings = $this->settings($display);
        }
        $settingsPending = $station->preferences->whereIn('name', self::CALIBRATION_KEYS)
            ->contains(fn ($row) => $row->sync !== null && !$row->sync);
        $asset = $tab === 'asset' ? $this->asset($display, $identity, $status['clinical_use']) : [];
        $usage = $tab === 'asset' ? $this->dailyUsage($id, $timezone) : [];
        $tasks = in_array($tab, ['tasks', 'overview'], true)
            ? $this->tasks($identity, $sourceZone, $timezone, $tab === 'tasks') : collect();
        $upcoming = $excluded ? collect() : $tasks->whereNotNull('dueTimestamp')->sortBy('dueTimestamp')->values();
        [$history, $historyCount] = $this->history($id, $sourceZone, $timezone, $tab);
        $months = $tab === 'overview' ? $this->months($display, $timezone) : [];
        $events = $tab === 'log' ? $this->events($identity, $history, $timezone, $connection['lastContact'], $lastSync ? (int) $sync : null) : collect();

        return compact('display', 'identity', 'excluded', 'canManage', 'policyMode', 'canSchedule', 'canCalibrate',
            'timezone', 'lastSync', 'connection', 'qa', 'qaEvidence', 'standalone', 'schedule', 'nextDue', 'policy',
            'calibrationPolicy', 'settings', 'settingsPending', 'asset', 'usage', 'tasks', 'upcoming', 'history', 'historyCount', 'months', 'events');
    }

    private function badge(string $label, string $tone = 'neutral'): array
    {
        return compact('label', 'tone');
    }

    private function qaResult(string $result): array
    {
        return match ($result) {
            'pass' => $this->badge('Passed', 'success'),
            'failed' => $this->badge('Failed', 'danger'),
            'run_error' => $this->badge('Run error', 'danger'),
            'not_applicable' => $this->badge('Not applicable'),
            default => $this->badge('No result'),
        };
    }

    private function evidence(?array $evidence, string $timezone): ?array
    {
        if (!$evidence) return null;
        $report = $evidence['source'] === 'native_history';

        return [
            'name' => $evidence['name'] ?: 'QA check',
            'at' => CarbonImmutable::createFromTimestampUTC($evidence['observed_at'])->setTimezone($report ? $timezone : 'UTC')
                ->format($report ? 'd M Y, H:i' : 'd M Y'),
            'historyId' => $report ? (int) $evidence['id'] : null,
            'result' => $this->qaResult($evidence['result']),
        ];
    }

    private function policy(?array $policy, array $identity): array
    {
        if (!$policy) return ['name' => 'None assigned', 'source' => ''];
        $scope = $policy['scope_type'];
        $source = match ($scope) {
            'managed_default' => 'Managed default',
            'display' => 'This display',
            default => ucfirst($scope).' · '.$identity[$scope],
        };
        return ['name' => $policy['name'] ?? $policy['policy_name'], 'source' => $source];
    }

    private function settings(Display $display): array
    {
        $station = $display->workstation;
        $data = $station->preferences->whereNotNull('value')->pluck('value', 'name')->all();
        $catalog = $station->settings_names()->whereIn('setting_name', [
            'CalibrationType', 'CalibrationPresents', 'ColorTemperatureAdjustment', 'gamut_name',
        ])->pluck('setting_value', 'setting_name')->all();
        $options = CalibrationSettings::editorOptions($catalog, $data);
        $data = CalibrationSettings::editorData($data);
        $choice = static function (string $key) use ($data, $options): string {
            $value = trim((string) ($data[$key] ?? ''));
            $labels = json_decode($options[$key] ?? '{}', true);
            return $value === '' ? 'Not reported' : ($labels[$value] ?? $value);
        };
        $luminance = static fn ($value) => is_numeric($value) ? $value.' cd/m²' : ($value === 'native' ? 'Native' : 'Not reported');
        $response = $choice('CalibrationType');
        if (($data['CalibrationType'] ?? '') === 'Gamma') {
            $response = is_numeric($data['Gamma'] ?? null) ? 'Gamma '.$data['Gamma'] : 'Gamma';
        }
        $temperature = $choice('ColorTemperatureAdjustment');
        if (($data['ColorTemperatureAdjustment'] ?? '') === '20' && is_numeric($data['ColorTemperatureAdjustment_ext'])) {
            $temperature = $data['ColorTemperatureAdjustment_ext'].' K';
        }

        return [
            'Preset' => $choice('CalibrationPresents'),
            'Luminance response' => $response,
            'White point' => $temperature,
            'Maximum luminance' => $luminance($data['WhiteLevel_u_extcombo']),
            'Minimum luminance' => $luminance($data['BlackLevel_u_extcombo']),
            'Gamut' => isset($data['AdjustGamut']) && !CalibrationSettings::boolean($data['AdjustGamut']) ? 'Native' : $choice('gamut_name'),
            'Create ICC profile' => isset($data['CreateICCICMProfile']) ? (CalibrationSettings::boolean($data['CreateICCICMProfile']) ? 'Yes' : 'No') : 'Not reported',
        ];
    }

    private function asset(Display $display, array $identity, string $use): array
    {
        $prefs = $display->preferences->pluck('value', 'name');
        $record = $this->assets->present($display, DB::table('display_asset_profiles')->where('display_id', $display->id)->first());
        $width = $prefs->get('ResolutionHorizontal') ?: $display->width;
        $height = $prefs->get('ResolutionVertical') ?: $display->height;

        return [
            'Model' => $identity['model'], 'Serial number' => $identity['serial'],
            'Inventory number' => $record['inventory'] ?: 'Not recorded',
            'Clinical use' => NativeDisplayProgram::USES[$use] ?? 'Unassigned',
            'Resolution' => $width && $height ? "$width × $height" : 'Not reported',
            'Internal sensor' => $prefs->has('InternalSensor') ? (CalibrationSettings::boolean($prefs['InternalSensor']) ? 'Yes' : 'No') : 'Not reported',
            'Purchase date' => $record['purchase_date'] ?: 'Not recorded',
            'Installation date' => $record['installation_date'] ?: 'Not recorded',
            'Warranty end' => $this->assets->date($record['warranty_end']) ?: 'Not recorded',
            'Backlight counter' => is_numeric($record['runtime_hours']) ? $record['runtime_hours'].' h' : 'Not recorded',
            'PerfectLum version' => $record['client_version'] ?: 'Not reported',
        ];
    }

    /** Preserve missing days. A PC duration in seconds is not a backlight lifetime reading. */
    private function dailyUsage(int $displayId, string $zone): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('display_hours')) return [];
        $today = CarbonImmutable::now($zone)->startOfDay();
        $first = $today->subDays(29);
        $latest = DB::table('display_hours')->where('display_id', $displayId)
            ->where('start', '>=', $first->toDateString())->where('start', '<', $today->addDay()->toDateString())
            ->selectRaw('MAX(id)')->groupByRaw('DATE(start)');
        $seconds = DB::table('display_hours')->whereIn('id', $latest)->whereBetween('duration', [0, 86400])
            ->selectRaw('DATE(start) as usage_day, duration')->pluck('duration', 'usage_day');
        if ($seconds->isEmpty()) return [];
        $days = [];
        for ($day = $first; $day <= $today; $day = $day->addDay()) {
            $value = $seconds->get($day->toDateString());
            $days[$day->format('d M')] = $value === null ? null : round($value / 3600, 2);
        }
        return $days;
    }

    private function tasks(array $identity, string $sourceZone, string $timezone, bool $details): Collection
    {
        $id = $identity['id'];
        $rows = DB::table('tasks as t')
            ->leftJoin('task_types as tt', 'tt.key', '=', 't.type')
            ->leftJoin('schedule_types as st', 'st.client_id', '=', 't.schtype')
            ->leftJoin('native_task_deliveries as d', fn ($q) => $q->on('d.task_id', '=', 't.id')
                ->on('d.display_id', '=', 't.display_id')->where('d.workstation_id', $identity['workstationId']))
            ->where('t.display_id', $id)->where('t.deleted', 0)->whereNull('t.deleted_at')
            ->whereNotNull('t.type')->whereNotNull('t.schtype')
            ->where(fn ($q) => $q->where('t.nextrun', '>', 0)->orWhere('t.lastrun', '>', 0)
                ->orWhere('t.schtype', ScheduleType::STARTUP)->orWhere('t.activation_known', 0)->orWhere('t.disabled', 1)
                ->orWhere(fn ($start) => $start->where('t.startdate', '!=', '')->where('t.starttime', '!=', '')))
            ->get(['t.*', 'tt.title as name', 'st.title as frequency', 'd.last_sent_at as delivery_sent_at', 'd.observed_at as delivery_observed_at']);

        foreach ($rows as $row) {
            $row->record_type = 'task';
            $row->ws_id = $identity['workstationId'];
            $row->fac_id = $identity['facilityId'];
            $row->perfectlum = true; // Already restricted by DisplayAssets::query.
        }
        $owners = $details ? $this->sources->forRows($rows) : [];
        foreach ($rows as $row) $row->fac_timezone = $sourceZone;
        $linked = $details ? PerfectLumRunReport::forTasks($rows, $owners) : [];
        $qa = ScheduledTaskSummary::visibleQaTasks(DB::table('qa_tasks')
            ->join('displays', 'displays.id', '=', 'qa_tasks.display_id')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id'))
            ->where('qa_tasks.display_id', $id)->where('qa_tasks.deleted', 0)->whereNull('qa_tasks.deleted_at')
            ->where(fn ($q) => $q->whereBetween('qa_tasks.nextdate', [1, 4294967294])
                ->orWhere(fn ($r) => $r->whereNotNull('qa_tasks.lastrundate')
                    ->whereNotIn('qa_tasks.lastrundate', ['', '0', '0000-00-00'])))
            ->get(['qa_tasks.id', 'qa_tasks.name', 'qa_tasks.freq as frequency', 'qa_tasks.lastrundate as lastrun',
                'qa_tasks.nextdate as nextrun', 'qa_tasks.taskStatus as status', 'qa_tasks.created_at', 'qa_tasks.sync']);
        foreach ($qa as $row) $row->record_type = 'qa_task';

        return $rows->concat($qa)->map(function ($row) use ($owners, $linked, $sourceZone, $timezone, $id) {
            $native = $row->record_type === 'task';
            $row->fac_timezone = $sourceZone;
            $owner = $native ? ($owners[$row->id] ?? null) : $this->sources->manual('qa_task');
            $state = $this->presentation->states($row);
            $status = $state['current'];
            if ($status['key'] === 'none' && !$state['lastRun']) {
                $status = $this->badge(match ($state['delivery']['key']) {
                    'pending' => 'Awaiting sync', 'sent' => 'Sent · unconfirmed', default => 'Not run',
                });
            }
            $lastRun = $state['lastRun'];
            if ($lastRun && TaskSyncPresentation::isMeasurement($row)) {
                $lastRun = CarbonImmutable::createFromTimestampUTC((int) $row->lastrun)->setTimezone($timezone)->format('d M Y, H:i:s');
            }
            $report = $native && $lastRun ? ($linked[$row->id] ?? null) : null;
            $schedulerUrl = route('displays.scheduler', $native
                ? ['task_id' => $row->id, 'status_scope' => 'all', 'task_family' => 'caltasks']
                : ['display_id' => $id, 'task_family' => 'qatasks']);

            return [
                'id' => (int) $row->id, 'kind' => $row->record_type,
                'name' => $row->name ?: (NativeDisplayProgram::TASKS[$row->type ?? ''] ?? 'Task'),
                'frequency' => $row->frequency ?: 'Not reported',
                'source' => $owner['name'] ?? $owner['label'] ?? null, 'status' => $status,
                'result' => $state['execution'], 'activation' => $state['activation'], 'delivery' => $state['delivery'],
                'lastRun' => $lastRun, 'nextRun' => $state['nextRun'], 'historyId' => $report['id'] ?? null,
                'outcome' => $report['result'] ?? PerfectLumRunReport::qaOutcome($row, $state),
                'schedulerUrl' => $schedulerUrl, 'dueTimestamp' => TaskSyncPresentation::pendingTimestamp($row),
                'created' => TaskSyncPresentation::timestamp($row->created_at ?? null) ?? 0,
            ];
        })->sortBy([['created', 'desc'], ['id', 'desc']])->values();
    }

    private function history(int $id, string $sourceZone, string $timezone, string $tab): array
    {
        $count = DB::table('histories')->where('display_id', $id)->whereNull('deleted_at')->count();
        $limit = match ($tab) { 'overview' => 4, 'history', 'log' => 25, default => 0 };
        if (!$count || !$limit) return [collect(), $count];
        $query = DB::table('histories')
            ->join('displays', 'displays.id', '=', 'histories.display_id')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->where('histories.display_id', $id)->whereNull('histories.deleted_at')
            ->select(['histories.id', 'histories.name', 'histories.regulation', 'histories.header', 'histories.time',
                'histories.result', 'histories.disabled', 'facilities.timezone as fac_timezone']);
        $rows = app(HistoryChronology::class)->page($query, 'desc', 0, $limit, $count);
        // Graphs can be large. Decode one record at a time and retain just the two readings.
        $metrics = [];
        if ($tab === 'history') {
            foreach (DB::table('histories')->where('display_id', $id)->whereIn('id', $rows->pluck('id'))
                ->select('id', 'steps')->cursor() as $row) {
                $metrics[$row->id] = $this->metrics($row->steps);
            }
        }
        $history = $rows->map(function ($row) use ($sourceZone, $timezone, $metrics) {
            $timestamp = ViewerClock::historyTimestamp($row, $sourceZone);
            return [
                'id' => (int) $row->id, 'name' => $row->name ?: 'Display test',
                'regulation' => $row->regulation, 'timestamp' => $timestamp,
                'at' => TaskSyncPresentation::time($timestamp, $timezone, true) ?: 'Not recorded',
                'result' => $row->disabled ? $this->badge('Excluded') : match ((int) $row->result) {
                    2 => $this->badge('Passed', 'success'), 3 => $this->badge('Failed', 'danger'),
                    4 => $this->badge('Skipped', 'warning'), 5 => $this->badge('Canceled'),
                    default => $this->badge('Unknown'),
                },
            ] + ($metrics[$row->id] ?? ['lmax' => null, 'gsdf' => null]);
        });
        return [$history, $count];
    }

    private function metrics(?string $steps): array
    {
        $values = ['lmax' => null, 'gsdf' => null];
        $sections = json_decode((string) $steps, true);
        if (!is_array($sections)) return $values;
        foreach ($sections as $step) {
            if (!is_array($step['scores'] ?? null)) continue;
            foreach ($step['scores'] as $score) {
                if (!is_string($score['name'] ?? null) || !is_scalar($score['measured'] ?? null)) continue;
                $name = strtolower(trim(strip_tags($score['name'])));
                $value = trim(strip_tags(str_ireplace('<sup>2</sup>', '²', html_entity_decode((string) $score['measured']))));
                if (!preg_match('/\d/', $value)) continue;
                if ($name === 'result max luminance') {
                    $values['lmax'] ??= preg_match('/^\d+(?:[.,]\d+)?$/', $value) ? $value.' cd/m²' : $value;
                } elseif (in_array($name, ['aapm gsdf deviation', 'gsdf deviation', 'deviation from dicom gsdf'], true)) {
                    $values['gsdf'] ??= ReportScore::withUnit($name, $value);
                }
            }
        }
        return $values;
    }

    private function months(Display $display, string $timezone): array
    {
        $end = CarbonImmutable::now($timezone);
        $start = $end->startOfMonth()->subMonths(3);
        $records = app(WidgetHistory::class)->records(collect([$display]), $start, $end)
            ->where('type', '!=', 41) // Display test patterns are unscored.
            ->groupBy(fn ($row) => substr($row->day, 0, 7));
        $months = [];
        for ($month = $start; $month <= $end; $month = $month->addMonth()) {
            $counts = $records->get($month->format('Y-m'), collect())->countBy('result');
            $months[] = ['label' => $month->format('M'), 'passed' => $counts->get('pass', 0), 'failed' => $counts->get('failed', 0)];
        }
        return $months;
    }

    private function events(array $identity, Collection $history, string $timezone, ?int $lastContact, ?int $clientSync): Collection
    {
        $events = $history->where('timestamp', '>', 0)->map(fn ($row) => [
            'timestamp' => $row['timestamp'], 'name' => $row['name'], 'detail' => $row['result']['label'], 'historyId' => $row['id'],
        ]);
        if ($clientSync) {
            $events->push(['timestamp' => $clientSync, 'name' => 'Client sync',
                'detail' => $identity['workstation'], 'historyId' => null]);
        }
        if ($lastContact) {
            $events->push(['timestamp' => $lastContact, 'name' => 'Workstation contact',
                'detail' => $identity['workstation'], 'historyId' => null]);
        }
        $audit = DB::table('operations_events')->where('facility_id', $identity['facilityId'])
            ->where(fn ($q) => $q->where(fn ($d) => $d->where('subject_type', 'display')->where('subject_id', $identity['id']))
                ->orWhere(fn ($t) => $t->where('subject_type', 'task')->where('metadata->display_id', $identity['id'])
                    ->where('metadata->workstation_id', $identity['workstationId'])))
            ->orderByDesc('occurred_at')->limit(25)->get(['occurred_at', 'subject_type', 'summary']);
        foreach ($audit as $row) {
            $events->push(['timestamp' => TaskSyncPresentation::timestamp($row->occurred_at),
                'name' => ucfirst($row->subject_type), 'detail' => $row->summary, 'historyId' => null]);
        }
        return $events->sortByDesc('timestamp')->take(25)->values()->map(fn ($event) => $event + [
            'at' => TaskSyncPresentation::time($event['timestamp'], $timezone, true) ?: 'Not recorded',
        ]);
    }
}
