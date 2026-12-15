<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\Workstation;
use App\Support\DisplayConnectionStatus;
use App\Support\PerfectLumClient;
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

    public function forWorkstation(ScopeAccess $scope, int $id, bool $log = false): array
    {
        $query = $scope->workstations();
        PerfectLumClient::workstations($query);
        $station = $query->with(['workgroup.facility', 'preferences' => fn ($q) => $q->whereIn('name', [
            ...self::GPU_KEYS, 'appname', 'appversion', 'RunTaskMode', 'DataBaseSynchronizationInterval',
            'DataBaseSynchronizationInterval_LastTime', 'Cal_license', 'QA_license', 'Credits',
        ])])->findOrFail($id);
        $facility = $station->workgroup->facility;
        $timezone = ViewerClock::timezone($facility->timezone ?: 'UTC');
        $canManage = $scope->canWrite();
        $connection = $this->connections->forWorkstation($station, timezone: $timezone);
        $prefs = $station->preferences->pluck('value', 'name');
        $sync = $prefs->get('DataBaseSynchronizationInterval_LastTime');
        $clientSync = ctype_digit((string) $sync) && (int) $sync <= 4102444800
            ? TaskSyncPresentation::time($sync, $timezone) : null;

        $displays = $scope->displays(workstationId: $id)
            ->with(['preferences' => fn ($q) => $q->whereIn('name', self::GPU_KEYS)])
            ->orderBy('model')->orderBy('serial')->orderBy('id')->get();
        $displays->each(fn ($display) => $display->setRelation('workstation', $station));
        $excluded = Display::testingExclusions()->whereIn('display_id', $displays->modelKeys())->pluck('display_id')->flip();
        $rows = $log ? collect() : $this->qa->forDisplays($displays);
        $events = $log ? $this->events($station, $displays, $timezone, $connection['lastContact'], $clientSync ? (int) $sync : null) : collect();

        $adapters = $prefs->only(self::GPU_KEYS)->values();
        foreach ($displays as $display) {
            $adapters = $adapters->concat($display->preferences->pluck('value'));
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
        if (!$log) {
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
            'facts', 'policies', 'rows', 'excluded', 'log', 'events');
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
