<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\Workstation;
use App\Support\CalibrationSettings;
use App\Support\DisplayConnectionStatus;
use App\Support\PerfectLumClient;
use App\Support\PerfectLumStagingControls;
use App\Support\ViewerClock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** A read-only view of one PerfectLum PC and its currently attached displays. */
final class WorkstationWorkspace
{
    private const GPU_KEYS = ['VideoAdapter', 'VideoAdapterName', 'GraphicsAdapter', 'Graphics', 'GPU', 'AdapterName'];

    public function __construct(
        private readonly DisplayConnectionStatus $connections,
        private readonly QaOverviewRows $qa,
        private readonly NativePolicyResolver $policies,
    ) {}

    public function forWorkstation(ScopeAccess $scope, int $id, string $tab = 'overview'): array
    {
        if (!in_array($tab, ['tasks', 'history', 'client', 'log'], true)) $tab = 'overview';
        $query = $scope->workstations();
        PerfectLumClient::workstations($query);
        $station = $query->with(['workgroup.facility', 'preferences' => fn ($q) => $q->whereIn('name', [
            ...self::GPU_KEYS, 'appname', 'appversion', 'RunTaskMode', 'DataBaseSynchronizationInterval',
            'DataBaseSynchronizationInterval_LastTime', 'Cal_license', 'QA_license', 'Credits',
        ])])->findOrFail($id);
        $facility = $station->workgroup->facility;
        $sourceZone = TaskSyncPresentation::timezone($facility->timezone);
        $timezone = ViewerClock::timezone($sourceZone);
        $canManage = $scope->canWrite();
        $connection = $this->connections->forWorkstation($station, timezone: $timezone);
        $prefs = $station->preferences->pluck('value', 'name');
        $sync = $prefs->get('DataBaseSynchronizationInterval_LastTime');
        $clientSync = ctype_digit((string) $sync) && (int) $sync <= 4102444800
            ? TaskSyncPresentation::time($sync, $timezone) : null;

        $displays = $scope->displays(workstationId: $id)
            ->with(['preferences' => fn ($q) => $q->whereIn('name', [...self::GPU_KEYS, 'exclude'])])
            ->orderBy('model')->orderBy('serial')->orderBy('id')->get();
        $displays->each(fn ($display) => $display->setRelation('workstation', $station));
        $excluded = $displays->filter(fn (Display $display) => $display->preferences->contains(
            fn ($pref) => $pref->name === 'exclude' && CalibrationSettings::boolean($pref->value)
        ))->pluck('id')->flip();
        $displayNames = $displays->mapWithKeys(fn (Display $display) => [
            $display->id => trim($display->manufacturer.' '.$display->model) ?: 'Display #'.$display->id,
        ]);
        // Workstation actions must respect the very same per-display gates as the display page.
        $eligible = $displays->filter(fn (Display $display) => $display->active && !$excluded->has($display->id));
        $mode = app(FacilityQualityMode::class);
        $policyMode = $mode->enabled() && $mode->policy((int) $facility->id);
        $app = trim((string) $station->app) ?: trim((string) $prefs->get('appname'));
        $canSchedule = $canManage && $eligible->isNotEmpty() && !$policyMode && strcasecmp($app, 'PerfectLum') === 0;
        $canCalibrate = $canSchedule && strcasecmp((string) $station->app, 'PerfectLum') === 0
            && PerfectLumStagingControls::permits($station);

        $rows = $tab === 'client' ? $this->qa->forDisplays($displays) : collect();
        $tasks = in_array($tab, ['tasks', 'overview'], true)
            ? app(WorkspaceTasks::class)->forDisplays($displays->modelKeys(), $id, (int) $facility->id, $sourceZone, $timezone, $tab === 'tasks')
            : collect();
        $upcoming = $tasks->whereIn('displayId', $eligible->modelKeys())->whereNotNull('dueTimestamp')->sortBy('dueTimestamp')->first();
        [$history, $historyCount] = in_array($tab, ['overview', 'history'], true)
            ? app(WorkspaceHistory::class)->forDisplays($displays->modelKeys(), $sourceZone, $timezone, $tab, pageSize: $tab === 'overview' ? 4 : 25)
            : [collect(), 0];
        $latestTests = $tab === 'overview' ? $this->latestTests($displays->modelKeys(), $sourceZone) : collect();
        $events = $tab === 'log' ? $this->events($station, $displays, $timezone, $connection['lastContact'], $clientSync ? (int) $sync : null) : collect();

        $adapters = $prefs->only(self::GPU_KEYS)->values();
        foreach ($displays as $display) {
            $adapters = $adapters->concat($display->preferences->whereIn('name', self::GPU_KEYS)->pluck('value'));
        }
        $adapters = $adapters->map(fn ($value) => trim((string) $value))
            ->reject(fn ($value) => in_array($value, ['', '-', '0'], true))->unique()->implode(', ');
        // License keys must never be rendered, even for administrators.
        $licenses = collect(['Cal_license' => 'Calibration', 'QA_license' => 'QA'])
            ->filter(fn ($label, $key) => !in_array(strtolower(trim((string) $prefs->get($key))), ['', '-', '0', 'false'], true))
            ->implode(' · ');
        $facts = [
            'Application' => $prefs->get('appname') ?: $station->app,
            'Graphics board' => $adapters,
            'Task mode' => ucfirst(trim((string) $prefs->get('RunTaskMode'))),
            'Reported licenses' => $licenses,
            'Sync interval' => $connection['intervalMinutes'] ? $connection['intervalMinutes'].' min' : null,
            'Credits' => ctype_digit((string) $prefs->get('Credits')) ? $prefs->get('Credits') : null,
        ];
        $policies = [];
        if ($tab === 'client') {
            foreach (['qa' => 'QA policy', 'calibration' => 'Calibration policy'] as $kind => $label) {
                $policy = $this->policies->effectiveForWorkstation($station, $kind);
                $policies[$label] = $policy ? $policy['policy_name'].' · '.match ($policy['scope_type']) {
                    'facility' => 'Facility / '.$facility->name,
                    'workgroup' => 'Workgroup / '.$station->workgroup->name,
                    'managed_default' => 'Managed default',
                    default => 'This workstation',
                } : null;
            }
        }
        $version = $prefs->get('appversion');
        return compact('station', 'facility', 'timezone', 'canManage', 'connection', 'clientSync', 'version',
            'facts', 'policies', 'displays', 'rows', 'latestTests', 'excluded', 'tab', 'events', 'displayNames', 'tasks', 'upcoming',
            'eligible', 'policyMode', 'canSchedule', 'canCalibrate', 'history', 'historyCount');
    }

    /** Latest completed measurement, independent of QA program credit or another screen's activity. */
    private function latestTests(array $displayIds, string $sourceZone): Collection
    {
        if (!$displayIds) return collect();

        $recent = DB::table('histories')->whereIn('display_id', $displayIds)->whereNull('deleted_at')
            ->where('disabled', 0)->where('time', '>', 0)->whereIn('result', [2, 3]);
        $bounds = (clone $recent)->groupBy('display_id')
            ->selectRaw('display_id as screen_id, MAX(time) as latest_time');

        // As in HistoryChronology, include the clock-offset window before ordering by the viewer timestamp.
        return $recent->joinSub($bounds, 'bounds', 'bounds.screen_id', '=', 'histories.display_id')
            ->whereRaw('histories.time + 172800 >= bounds.latest_time')
            ->get(['histories.id', 'display_id', 'time', 'header', 'name', 'result'])
            ->map(fn ($report) => [
                'displayId' => $report->display_id, 'id' => $report->id, 'name' => $report->name,
                'timestamp' => ViewerClock::historyTimestamp($report, $sourceZone), 'passed' => (int) $report->result === 2,
            ])->sortBy([['timestamp', 'desc'], ['id', 'desc']])->unique('displayId')->keyBy('displayId');
    }

    private function events(Workstation $station, Collection $displays, string $timezone, ?int $lastContact, ?int $lastSync): Collection
    {
        $ids = $displays->pluck('id');
        $events = DB::table('operations_events')->where('facility_id', $station->workgroup->facility_id)
            ->where(fn ($q) => $q->where(fn ($ws) => $ws->where('subject_type', 'workstation')->where('subject_id', $station->id))
                ->orWhere(fn ($d) => $d->where('subject_type', 'display')->whereIn('subject_id', $ids))
                ->orWhere(fn ($t) => $t->where('subject_type', 'task')->where('metadata->workstation_id', $station->id)
                    ->whereIn('metadata->display_id', $ids)))
            ->orderByDesc('occurred_at')->orderByDesc('id')->limit(50)->get(['occurred_at', 'subject_type', 'summary'])
            ->map(fn ($row) => ['timestamp' => TaskSyncPresentation::timestamp($row->occurred_at),
                'name' => ucfirst($row->subject_type), 'detail' => $row->summary, 'historyId' => null]);
        foreach (['Server last contact' => $lastContact, 'Client last sync' => $lastSync] as $name => $timestamp) {
            if ($timestamp) $events->push(['timestamp' => $timestamp, 'name' => $name, 'detail' => $station->name, 'historyId' => null]);
        }
        $byId = $displays->keyBy('id');
        $reports = DB::table('histories')->whereIn('display_id', $ids)->whereNull('deleted_at')
            ->where('disabled', 0)->where('time', '>', 0)->whereIn('result', [2, 3])
            ->orderByDesc('time')->orderByDesc('id')->limit(50)->get(['id', 'display_id', 'time', 'header', 'name', 'result']);
        foreach ($reports as $report) {
            $display = $byId[$report->display_id];
            $events->push([
                'timestamp' => ViewerClock::historyTimestamp($report, $station->workgroup->facility->timezone ?: 'UTC'),
                'name' => $report->name ?: 'Measurement',
                'detail' => implode(' · ', array_filter([$display->model, $display->serial, (int) $report->result === 2 ? 'Passed' : 'Failed'])),
                'historyId' => $report->id,
            ]);
        }
        return $events->where('timestamp', '>', 0)->sortByDesc('timestamp')->take(50)
            ->map(fn ($event) => $event + ['at' => TaskSyncPresentation::time($event['timestamp'], $timezone)]);
    }
}
