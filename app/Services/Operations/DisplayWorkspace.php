<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Services\DisplayAssets;
use App\Support\CalibrationSettings;
use App\Support\DisplayConnectionStatus;
use App\Support\PerfectLumStagingControls;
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
        $health = $this->deviceHealth($display, $connection['state']);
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
        // Load full policy and asset details only on their respective tabs.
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
            ? app(WorkspaceTasks::class)->forDisplays([$id], $identity['workstationId'], $identity['facilityId'], $sourceZone, $timezone, $tab === 'tasks') : collect();
        $upcoming = $excluded ? collect() : $tasks->whereNotNull('dueTimestamp')->sortBy('dueTimestamp')->values();
        [$history, $historyCount] = app(WorkspaceHistory::class)->forDisplays([$id], $sourceZone, $timezone, $tab);
        $trends = $tab === 'overview' ? [
            'gsdf' => $this->trend($history, 'gsdf', $timezone),
            'lmax' => $this->trend($history, 'lmax', $timezone),
        ] : [];
        $months = $tab === 'overview' ? $this->months($display, $timezone) : [];
        $events = $tab === 'log' ? $this->events($identity, $history, $timezone, $connection['lastContact'], $lastSync ? (int) $sync : null) : collect();

        return compact('display', 'identity', 'excluded', 'canManage', 'policyMode', 'canSchedule', 'canCalibrate',
            'timezone', 'lastSync', 'connection', 'health', 'trends', 'qa', 'qaEvidence', 'standalone', 'schedule', 'nextDue', 'policy',
            'calibrationPolicy', 'settings', 'settingsPending', 'asset', 'usage', 'tasks', 'upcoming', 'history', 'historyCount', 'months', 'events');
    }

    private function badge(string $label, string $tone = 'neutral'): array
    {
        return compact('label', 'tone');
    }

    private function deviceHealth(Display $display, string $connection): array
    {
        $status = $display->getRawOriginal('status');
        if ($status === null || $status === '') {
            return $this->badge('Not reported') + ['summary' => 'No device health report has been received.'];
        }
        if ((int) $status === Display::STATUS_OK) {
            return $this->badge('Healthy', 'success') + ['summary' => 'No active alert in the latest device report.'];
        }
        return $this->badge($connection === 'online' ? 'Live Device Alert' : 'Last Reported Alert', 'danger')
            + ['summary' => 'The latest device report indicates an alert.'];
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

    /** Plot measured values only. Missing or skipped readings must not appear as zeroes. */
    private function trend(Collection $history, string $key, string $timezone): ?array
    {
        $points = [];
        foreach ($history as $row) {
            if (!$row['timestamp'] || !in_array($row['result']['tone'], ['success', 'danger'], true)) continue;
            if (!preg_match('/^(\d+(?:[.,]\d+)?)\s*(?:%|cd\/m²)?$/iu', trim((string) $row[$key]), $match)) continue;
            $date = CarbonImmutable::createFromTimestampUTC($row['timestamp'])->setTimezone($timezone);
            $points[] = [
                'id' => $row['id'], 'label' => $row[$key], 'value' => (float) str_replace(',', '.', $match[1]),
                'at' => $row['at'], 'day' => $date->format('d M'), 'time' => $date->format('H:i'),
            ];
            if (count($points) >= 8) break;
        }
        if (!$points) return null;
        $latest = $points[0];
        $points = array_reverse($points);
        $max = max(0.04, max(array_column($points, 'value')) * 1.05);
        $magnitude = 10 ** floor(log10($max / 4));
        $step = ceil($max / (4 * $magnitude)) * $magnitude;
        $line = [];
        foreach ($points as $i => &$point) {
            $point['x'] = count($points) === 1 ? 50 : round(100 * $i / (count($points) - 1), 3);
            $point['y'] = round(100 - 100 * $point['value'] / (4 * $step), 3);
            $line[] = $point['x'].','.$point['y'];
        }
        unset($point);
        return compact('latest', 'points', 'line', 'step');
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
