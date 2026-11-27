<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\PolicyResolver;
use App\Services\Operations\QaStatusService;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\ScopeSelection;
use App\Services\Operations\NativeClientActivity;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class InsightsController extends Controller
{
    public const WIDGETS = ['qa_results', 'qa_schedule', 'scheduled_tasks', 'connectivity', 'models_uses', 'usage_hours', 'result_trend', 'workstation_status', 'display_status', 'latest_incidents'];
    private const MAX_WIDGETS = 16;
    private const WIDGET_NAMES = [
        'qa_results' => 'QA Test Results', 'qa_schedule' => 'QA Schedule by Display', 'connectivity' => 'Last Sync',
        'scheduled_tasks' => 'Scheduled Tasks',
        'models_uses' => 'Display Models & Usage', 'usage_hours' => 'Display Usage Hours',
        'result_trend' => 'Calibration & Test Results',
        'workstation_status' => 'Workstation Status', 'display_status' => 'Display Status', 'latest_incidents' => 'Recent Issues',
    ];

    public function __construct(private readonly QaStatusService $qa, private readonly PolicyResolver $policies)
    {
    }

    public function index(Request $request)
    {
        $data = $this->build($request, false);
        $scope = ScopeAccess::fromRequest($request);
        $ownFacilityId = $scope->isSuper() ? null : (int) $scope->user()->facility_id;
        $widgets = $this->widgetSettings((int) $scope->user()->id, $ownFacilityId);
        $from = CarbonImmutable::parse($data['from'], $data['timezone'])->startOfDay();
        $to = CarbonImmutable::parse($data['to'], $data['timezone'])->endOfDay();
        $analyticData = [];
        $statusData = [];
        $scheduledData = [];
        foreach ($widgets as &$widget) {
            $widget['data'] = [];
            $widget['scope_unavailable'] = false;
            $widget['facility_required'] = false;
            if ($scope->isSuper() && empty($widget['facility_id'])) {
                $widget['scope_unavailable'] = true;
                $widget['facility_required'] = true;
                $widget['scope_label'] = 'Choose a Facility';
                continue;
            }
            try {
                $filters = $this->authorizedWidgetScope($scope, $widget);
                $widget['scope_label'] = $this->scopeLabel($scope, $filters);
                if (!$widget['visible']) {
                    continue;
                }
                $widgetFrom = $request->filled('from') ? $from : CarbonImmutable::now($data['timezone'])->subDays(($widget['period_days'] ?? 30)-1)->startOfDay();
                $widgetTo = $to;
                $scopeKey = implode(':', array_map(fn ($id) => $id ?? 'all', $filters));
                $metricKey = $scopeKey.':'.$widgetFrom->toDateString().':'.$widgetTo->toDateString();
                if (in_array($widget['key'], ['workstation_status', 'display_status'], true)) {
                    $statusData[$scopeKey] ??= $this->statusSummary($scope, $filters);
                }
                $widget['data'] = match ($widget['key']) {
                    'workstation_status' => ['workstationStatus' => $statusData[$scopeKey]['workstations']],
                    'display_status' => ['displayStatus' => $statusData[$scopeKey]['displays']],
                    'latest_incidents' => ['latestIncidents' => $this->latestIncidents($scope, $filters)],
                    'scheduled_tasks' => ['scheduledTasks' => $scheduledData[$scopeKey]
                        ??= app(\App\Services\Operations\ScheduledTaskSummary::class)->forScope($scope, $filters)],
                    default => $analyticData[$metricKey]
                        ??= $this->buildScope($scope, $filters, $widgetFrom, $widgetTo),
                };
            } catch (ModelNotFoundException|HttpExceptionInterface $exception) {
                // An organization move can make an old saved scope inaccessible.
                $widget['scope_unavailable'] = true;
                $widget['scope_label'] = 'Scope unavailable';
            }
        }
        unset($widget);

        return view('operations.insights', $data + [
            'title' => 'My Dashboard', 'activeMenu' => 'My Dashboard', 'widgets' => $widgets,
            'widgetCatalog' => self::WIDGET_NAMES,
            'widgetRequiresFacility' => $scope->isSuper(),
            'widgetOwnFacilityId' => $ownFacilityId,
            'widgetOwnFacilityName' => $ownFacilityId ? $scope->requireFacility($ownFacilityId)->name : null,
        ]);
    }

    public function legacyIndex(Request $request)
    {
        ScopeAccess::fromRequest($request)->authorizeRead();
        return redirect()->route('operations.my-dashboard', $request->query());
    }

    public function detail(Request $request, string $id)
    {
        $scope=ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $widget=collect($this->widgetSettings((int)$scope->user()->id,$scope->isSuper()?null:(int)$scope->user()->facility_id))->firstWhere('id',$id);
        abort_unless($widget,404);
        $filters=$this->authorizedWidgetScope($scope,$widget);
        abort_if($scope->isSuper() && !$filters['facility_id'],422);
        $request->validate(['from'=>['nullable','date_format:Y-m-d'],'to'=>['nullable','date_format:Y-m-d','after_or_equal:from'],'day'=>['nullable','date_format:Y-m-d'],'category'=>['nullable','string','max:255'],'result'=>['nullable','in:pass,failed,skipped,canceled,excluded,unknown']]);
        $timezone=\App\Support\ViewerClock::timezone($scope->user()->facility?->timezone ?: 'UTC');
        $from=CarbonImmutable::now($timezone)->subDays(($widget['period_days'] ?? 30)-1)->startOfDay();
        $to=CarbonImmutable::now($timezone)->endOfDay();
        if($request->filled('from')) $from=CarbonImmutable::parse($request->input('from'),$timezone)->startOfDay();
        if($request->filled('to')) $to=CarbonImmutable::parse($request->input('to'),$timezone)->endOfDay();
        abort_if($from->greaterThan($to) || $from->diffInDays($to)>366,422);
        $data=[];
        if(in_array($widget['key'],['workstation_status','display_status'],true)) {
            $data=$this->statusSummary($scope,$filters);
        } elseif($widget['key']==='latest_incidents') {
            $data['latestIncidents']=$this->latestIncidents($scope,$filters);
        } elseif($widget['key']==='scheduled_tasks') {
            $data['scheduledTasks']=app(\App\Services\Operations\ScheduledTaskSummary::class)->forScope($scope,$filters);
        } else {
            $data=$this->buildScope($scope,$filters,$from,$to);
            $data['records']=$data['records']->filter(fn($row)=>(!$request->filled('day') || $row->day===$request->day)
                && (!$request->filled('category') || $row->name===$request->category)
                && (!$request->filled('result') || $row->result===$request->result));
        }
        return response()->view($request->ajax() ? 'operations.partials.widget-detail' : 'operations.widget-detail',[
            'title'=>$widget['title'],'activeMenu'=>'My Dashboard','widget'=>$widget,'data'=>$data,
            'scopeLabel'=>$this->scopeLabel($scope,$filters),'timezone'=>$timezone,'canWrite'=>$scope->canWrite(),
            'from'=>$from->toDateString(),'to'=>$to->toDateString(),
        ])->header('X-Widget-Detail','1');
    }

    public function widgets(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $data = $request->validate([
            'id' => ['nullable', 'string', 'max:40'],
            'widget' => ['nullable', Rule::in(self::WIDGETS)],
            'operation' => ['required', 'in:create,update,remove,hide,show,up,down,reset,layout'],
            'title' => ['nullable', 'string', 'max:80'],
            'facility_id' => [Rule::requiredIf($scope->isSuper() && in_array($request->input('operation'), ['create', 'update'], true)), 'nullable', 'integer', 'min:1'],
            'workgroup_id' => ['nullable', 'integer', 'min:1'],
            'workstation_id' => ['nullable', 'integer', 'min:1'],
            'display_id' => ['nullable', 'integer', 'min:1'],
            'period_days' => ['nullable', Rule::in([7,30,90,365])],
            'layout' => ['required_if:operation,layout', 'array', 'max:16'],
            'layout.*' => ['array:id,x,y,w,h'],
            'layout.*.id' => ['required', 'string', 'max:40', 'distinct:strict'],
            'layout.*.x' => ['required', 'integer', 'min:0', 'max:11'],
            'layout.*.y' => ['required', 'integer', 'min:0', 'max:500'],
            'layout.*.w' => ['required', 'integer', 'min:3', 'max:12'],
            'layout.*.h' => ['required', 'integer', 'min:3', 'max:12'],
        ]);
        $ownFacilityId = $scope->isSuper() ? null : (int) $scope->user()->facility_id;
        $widgets = $this->widgetSettings((int) $scope->user()->id, $ownFacilityId);
        if ($data['operation'] === 'layout') {
            $widgets = $this->applyLayout($widgets, $data['layout']);
        } elseif ($data['operation'] === 'reset') {
            $widgets = $this->defaults($ownFacilityId);
        } elseif ($data['operation'] === 'create') {
            abort_unless(isset($data['widget']), 422);
            abort_if(count($widgets) >= self::MAX_WIDGETS, 422, 'Maximum widget count reached.');
            $filters = $this->authorizedWidgetScope($scope, $data);
            $widgets[] = $this->newWidget($data['widget'], $data['title'] ?? null, $filters);
            $widgets[array_key_last($widgets)]['period_days'] = (int)($data['period_days'] ?? 30);
        } else {
            $index = isset($data['id']) ? array_search($data['id'], array_column($widgets, 'id'), true) : false;
            // Forms saved before widgets had instance IDs can still address a unique type.
            if ($index === false && isset($data['widget'])) {
                $matches = array_keys(array_column($widgets, 'key'), $data['widget'], true);
                $index = count($matches) === 1 ? $matches[0] : false;
            }
            abort_if($index === false, 422);
            if ($data['operation'] === 'update') {
                $filters = $this->authorizedWidgetScope($scope, $data);
                $widgets[$index] = array_merge($widgets[$index], $filters);
                $widgets[$index]['period_days'] = (int)($data['period_days'] ?? $widgets[$index]['period_days'] ?? 30);
                $widgets[$index]['title'] = trim($data['title'] ?? '') ?: self::WIDGET_NAMES[$widgets[$index]['key']];
            } elseif ($data['operation'] === 'remove') {
                array_splice($widgets, $index, 1);
            } elseif (in_array($data['operation'], ['hide', 'show'], true)) {
                $widgets[$index]['visible'] = $data['operation'] === 'show';
                if ($data['operation'] === 'show') {
                    $widgets[$index]['layout'] = null;
                }
            } else {
                $other = $index + ($data['operation'] === 'up' ? -1 : 1);
                if (isset($widgets[$other])) {
                    [$widgets[$index], $widgets[$other]] = [$widgets[$other], $widgets[$index]];
                    // The menu's reorder action returns to automatic placement.
                    foreach ($widgets as &$widget) {
                        $widget['layout'] = null;
                    }
                    unset($widget);
                }
            }
        }
        DB::table('operations_widget_preferences')->updateOrInsert(['user_id' => $scope->user()->id], [
            'widgets' => json_encode(array_values($widgets)), 'updated_at' => now(),
        ]);
        if ($data['operation'] === 'layout' && $request->expectsJson()) {
            return response()->json(['message' => 'Your dashboard layout was saved.']);
        }
        return redirect()->route('operations.my-dashboard')->with('status', 'Your dashboard was saved.');
    }

    private function applyLayout(array $widgets, array $layout): array
    {
        $expectedIds = array_column(array_filter($widgets, fn ($widget) => $widget['visible']), 'id');
        $providedIds = array_column($layout, 'id');
        sort($expectedIds);
        sort($providedIds);
        if ($expectedIds !== $providedIds) {
            throw ValidationException::withMessages(['layout' => 'Your widgets changed. Reload the dashboard before arranging them again.']);
        }
        $positions = [];
        foreach ($layout as $item) {
            $position = array_map('intval', array_intersect_key($item, array_flip(['x', 'y', 'w', 'h'])));
            if ($position['x'] + $position['w'] > 12) {
                throw ValidationException::withMessages(['layout' => 'A widget extends beyond the dashboard grid.']);
            }
            foreach ($positions as $other) {
                if ($position['x'] < $other['x'] + $other['w'] && $position['x'] + $position['w'] > $other['x']
                    && $position['y'] < $other['y'] + $other['h'] && $position['y'] + $position['h'] > $other['y']) {
                    throw ValidationException::withMessages(['layout' => 'Widgets must not overlap.']);
                }
            }
            $positions[$item['id']] = $position;
        }
        foreach ($widgets as &$widget) {
            if (isset($positions[$widget['id']])) {
                $widget['layout'] = $positions[$widget['id']];
            }
        }
        unset($widget);
        // Keep the reading order on smaller screens aligned with the saved grid.
        $visible = array_values(array_filter($widgets, fn ($widget) => $widget['visible']));
        usort($visible, fn ($a, $b) => [$a['layout']['y'], $a['layout']['x']] <=> [$b['layout']['y'], $b['layout']['x']]);
        $nextVisible = 0;
        foreach ($widgets as &$widget) {
            if ($widget['visible']) {
                $widget = $visible[$nextVisible++];
            }
        }
        unset($widget);
        return $widgets;
    }

    public function export(Request $request)
    {
        $data = $this->build($request);
        $rows = $data['rows'];
        $hours = $data['usageByDisplay'];

        return response()->streamDownload(function () use ($rows, $hours) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Display ID', 'Workstation ID', 'Model', 'Clinical use', 'QA result (current)', 'Schedule (recorded task due date)', 'Connection (15 min)', 'Evidence source', 'Evidence observed Unix time', 'Latest reported usage hours', 'Usage date', 'Usage source']);
            foreach ($rows as $row) {
                $display = $row['display'];
                $status = $row['status'];
                fputcsv($output, array_map([$this, 'csvCell'], [
                    $display->id, $display->workstation_id, $display->model ?: 'Unknown', $status['clinical_use'],
                    $status['result'], ($status['program_completed'] && $status['schedule']==='no_schedule' ? 'completed' : $status['schedule']), $status['connection'], $status['evidence']['source'] ?? 'none',
                    $status['evidence']['observed_at'] ?? '', $hours[$display->id]['duration'] ?? '', $hours[$display->id]['date'] ?? '',
                    isset($hours[$display->id]) ? 'display_hours reported usage' : 'unknown',
                ]));
            }
            fclose($output);
        }, 'my-dashboard.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function build(Request $request, bool $includeMetrics = true): array
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $validated = $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $timezone = \App\Support\ViewerClock::timezone($scope->user()->facility?->timezone ?: 'UTC');
        $from = CarbonImmutable::parse($validated['from'] ?? CarbonImmutable::now($timezone)->subDays(29)->toDateString(), $timezone)->startOfDay();
        $to = CarbonImmutable::parse($validated['to'] ?? CarbonImmutable::now($timezone)->toDateString(), $timezone)->endOfDay();
        abort_if($from->greaterThan($to) || $from->diffInDays($to) > 366, 422, 'Choose a valid period of at most one year.');
        $filters = ScopeSelection::fromRequest($request, $scope);

        $data = [
            'canWrite' => $scope->canWrite(), 'filters' => $filters,
            'facilities' => $scope->facilities()->orderBy('name')->get(),
            'workgroups' => $scope->workgroups()->orderBy('name')->get(),
            'workstations' => $scope->workstations()->orderBy('name')->get(),
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'timezone' => $timezone, 'observedAt' => CarbonImmutable::now($timezone),
            'widgetDisplays' => $scope->displays()->where('active',1)->get(['id','workstation_id','manufacturer','model','serial']),
        ];
        return $includeMetrics ? $this->buildScope($scope, $filters, $from, $to) + $data : $data;
    }

    private function buildScope(ScopeAccess $scope, array $filters, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $displays = $scope->displays($filters['facility_id'], $filters['workgroup_id'], $filters['workstation_id'])
            ->where('active', 1)->when($filters['display_id'] ?? null, fn($q,$id)=>$q->whereKey($id))->with('workstation.workgroup.facility')->orderBy('id')->get();
        $this->qa->warm($displays);
        $rows = $displays->map(fn ($display) => ['display' => $display, 'status' => $this->qa->forDisplay($display)]);
        $resultCounts = array_count_values($rows->pluck('status.result')->all());
        $scheduleCounts = array_count_values($rows->map(fn($row)=>$row['status']['program_completed'] && $row['status']['schedule']==='no_schedule' ? 'completed' : $row['status']['schedule'])->all());
        $connectionCounts = array_count_values($rows->pluck('status.connection')->all());
        $modelCounts = $displays->groupBy(fn ($display) => trim((string) $display->manufacturer.' '.(string) $display->model) ?: 'Unknown')
            ->map->count()->sortDesc();
        $useCounts = array_count_values($rows->pluck('status.clinical_use')->all());

        $reader = app(\App\Services\Operations\WidgetHistory::class);
        $usageByDisplay = $reader->usage($displays);
        $records = $reader->records($displays, $from, $to);
        $trend = $reader->groups($records);

        return [
            'from' => $from->toDateString(), 'to' => $to->toDateString(), 'rows' => $rows,
            'resultCounts' => $resultCounts, 'scheduleCounts' => $scheduleCounts,
            'connectionCounts' => $connectionCounts, 'modelCounts' => $modelCounts,
            'useCounts' => $useCounts, 'usageByDisplay' => $usageByDisplay,
            'trend' => $trend, 'records' => $records, 'timezone' => $from->timezoneName,
        ];
    }

    private function defaults(?int $facilityId): array
    {
        if ($facilityId === null) {
            return [];
        }
        $filters = ['facility_id' => $facilityId];
        return [
            $this->newWidget('workstation_status', null, $filters, 'default-workstation-status'),
            $this->newWidget('display_status', null, $filters, 'default-display-status'),
            $this->newWidget('latest_incidents', null, $filters, 'default-latest-incidents'),
        ];
    }

    private function widgetSettings(int $userId, ?int $facilityId): array
    {
        $stored = DB::table('operations_widget_preferences')->where('user_id', $userId)->value('widgets');
        if ($stored === null) {
            return $this->defaults($facilityId);
        }
        $decoded = json_decode($stored ?: '[]', true);
        if (!is_array($decoded) || !array_is_list($decoded)) {
            return $this->defaults($facilityId);
        }
        $widgets = [];
        $ids = [];
        foreach ($decoded as $position => $item) {
            if (!is_array($item) || !isset($item['key']) || !in_array($item['key'], self::WIDGETS, true)) {
                continue;
            }
            $id = is_string($item['id'] ?? null) && preg_match('/^[a-zA-Z0-9_-]{1,40}$/', $item['id'])
                ? $item['id'] : 'legacy-'.$position.'-'.$item['key'];
            if (isset($ids[$id])) {
                continue;
            }
            $ids[$id] = true;
            $widgets[] = [
                'id' => $id, 'key' => $item['key'],
                'title' => mb_substr(trim((string) ($item['title'] ?? '')) ?: self::WIDGET_NAMES[$item['key']], 0, 80),
                'visible' => (bool) ($item['visible'] ?? true),
                'facility_id' => $item['facility_id'] ?? null,
                'workgroup_id' => $item['workgroup_id'] ?? null,
                'workstation_id' => $item['workstation_id'] ?? null,
                'display_id' => $item['display_id'] ?? null,
                'period_days' => in_array((int)($item['period_days'] ?? 30),[7,30,90,365],true) ? (int)($item['period_days'] ?? 30) : 30,
                'layout' => $this->storedLayout($item['layout'] ?? null),
            ];
            if (count($widgets) >= self::MAX_WIDGETS) {
                break;
            }
        }
        return $widgets;
    }

    private function newWidget(string $key, ?string $title = null, array $scope = [], ?string $id = null): array
    {
        return [
            'id' => $id ?? bin2hex(random_bytes(12)), 'key' => $key,
            'title' => trim($title ?? '') ?: self::WIDGET_NAMES[$key], 'visible' => true,
            'facility_id' => $scope['facility_id'] ?? null,
            'workgroup_id' => $scope['workgroup_id'] ?? null,
            'workstation_id' => $scope['workstation_id'] ?? null,
            'display_id' => $scope['display_id'] ?? null, 'period_days'=>30,
            'layout' => null,
        ];
    }

    private function storedLayout(mixed $layout): ?array
    {
        if (!is_array($layout)) {
            return null;
        }
        $position = [];
        foreach (['x' => [0, 11], 'y' => [0, 500], 'w' => [3, 12], 'h' => [3, 12]] as $field => [$min, $max]) {
            $value = $layout[$field] ?? null;
            if (!is_int($value) || $value < $min || $value > $max) {
                return null;
            }
            $position[$field] = $value;
        }
        return $position['x'] + $position['w'] <= 12 ? $position : null;
    }

    private function authorizedWidgetScope(ScopeAccess $scope, array $item): array
    {
        foreach (['facility_id', 'workgroup_id', 'workstation_id', 'display_id'] as $field) {
            if (isset($item[$field]) && !is_int($item[$field]) && !is_string($item[$field])) {
                throw new ModelNotFoundException();
            }
        }
        $facilityId = !empty($item['facility_id'])
            ? (int) $scope->requireFacility($item['facility_id'])->id
            : ($scope->isSuper() ? null : (int) $scope->user()->facility_id);
        $workgroup = !empty($item['workgroup_id'])
            ? $scope->requireWorkgroup($item['workgroup_id'], $facilityId) : null;
        $workgroupId = $workgroup ? (int) $workgroup->id : null;
        if ($workgroup && $facilityId === null) {
            $facilityId = (int) $workgroup->facility_id;
        }
        $workstation = !empty($item['workstation_id'])
            ? $scope->requireWorkstation($item['workstation_id'], $facilityId, $workgroupId) : null;
        if ($workstation && !$workgroupId) {
            $workgroupId = (int) $workstation->workgroup_id;
            $facilityId = (int) $scope->requireWorkgroup($workgroupId, $facilityId)->facility_id;
        }

        $display = !empty($item['display_id']) ? $scope->requireDisplay($item['display_id'],$facilityId,$workgroupId,$workstation?->id) : null;
        if ($display && !$workstation) {
            $workstation = $scope->requireWorkstation($display->workstation_id,$facilityId,$workgroupId);
            $workgroupId = (int)$workstation->workgroup_id;
            $facilityId = (int)$scope->requireWorkgroup($workgroupId)->facility_id;
        }
        return ['facility_id' => $facilityId, 'workgroup_id' => $workgroupId,
            'workstation_id' => $workstation ? (int) $workstation->id : null, 'display_id'=>$display ? (int)$display->id : null];
    }

    private function scopeLabel(ScopeAccess $scope, array $filters): string
    {
        if ($filters['display_id'] ?? null) {
            $display=$scope->requireDisplay($filters['display_id']);
            return trim($display->manufacturer.' '.$display->model).' ('.$display->serial.')';
        }
        if ($filters['workstation_id']) {
            return $scope->requireWorkstation($filters['workstation_id'])->name ?: 'Workstation #'.$filters['workstation_id'];
        }
        if ($filters['workgroup_id']) {
            return $scope->requireWorkgroup($filters['workgroup_id'])->name ?: 'Workgroup #'.$filters['workgroup_id'];
        }
        if ($filters['facility_id']) {
            return $scope->requireFacility($filters['facility_id'])->name ?: 'Facility #'.$filters['facility_id'];
        }
        return 'All authorized organizations';
    }

    private function statusSummary(ScopeAccess $scope, array $filters): array
    {
        $stations = $scope->workstations($filters['facility_id'], $filters['workgroup_id'])
            ->when($filters['workstation_id'], fn ($query) => $query->whereKey($filters['workstation_id']))
            ->get(['id', 'name', 'last_connected']);
        $empty = ['recent' => 0, 'stale' => 0, 'unknown' => 0, 'total' => 0,
            'matrix' => ['ok' => ['recent' => 0, 'stale' => 0, 'unknown' => 0],
                'not_ok' => ['recent' => 0, 'stale' => 0, 'unknown' => 0],
                'unreported' => ['recent'=>0,'stale'=>0,'unknown'=>0]],
            'unclassified' => 0, 'entries'=>[]];
        $stationCounts = $empty;
        $displayCounts = $empty;
        $displays = $scope->displays($filters['facility_id'], $filters['workgroup_id'], $filters['workstation_id'])
            ->where('active', 1)->when($filters['display_id'] ?? null,fn($q,$id)=>$q->whereKey($id))->get(['id', 'workstation_id', 'status','manufacturer','model','serial'])->groupBy('workstation_id');
        $cutoff = now('UTC')->subMinutes(15);
        foreach ($stations as $station) {
            $last = $station->getRawOriginal('last_connected');
            $lastSeen = $last ? CarbonImmutable::parse($last, 'UTC') : null;
            $connection = $lastSeen ? ($lastSeen->greaterThanOrEqualTo($cutoff) ? 'recent' : 'stale') : 'unknown';
            $stationCounts[$connection]++;
            $stationCounts['total']++;
            $stationDisplays = $displays->get($station->id, collect());
            $reportedStatuses = [];
            foreach ($stationDisplays as $display) {
                $reported = (int) $display->status;
                $reportedStatuses[] = $reported;
                $displayCounts['entries'][]=['name'=>trim($display->manufacturer.' '.$display->model),'serial'=>$display->serial,'status'=>match($reported){1=>'OK',2=>'Not OK',default=>'Not reported'},'last_sync'=>$lastSeen?->toIso8601String()];
                $displayCounts[$connection]++;
                $displayCounts['total']++;
                $result = match ($reported) { 1 => 'ok', 2 => 'not_ok', default => null };
                if ($result) {
                    $displayCounts['matrix'][$result][$connection]++;
                } else {
                    $displayCounts['unclassified']++;
                    $displayCounts['matrix']['unreported'][$connection]++;
                }
            }
            // Follow the existing Overview's client-reported status convention.
            // An empty workstation or an unreported display status never implies OK.
            $stationResult = in_array(2, $reportedStatuses, true) ? 'not_ok'
                : ($reportedStatuses !== [] && count(array_diff($reportedStatuses, [1])) === 0 ? 'ok' : null);
            $stationCounts['entries'][]=['name'=>$station->name,'serial'=>'','status'=>match($stationResult){'ok'=>'OK','not_ok'=>'Not OK',default=>'Not reported'},'last_sync'=>$lastSeen?->toIso8601String()];
            if ($stationResult) {
                $stationCounts['matrix'][$stationResult][$connection]++;
            } else {
                $stationCounts['unclassified']++;
                $stationCounts['matrix']['unreported'][$connection]++;
            }
        }
        return ['workstations' => $stationCounts, 'displays' => $displayCounts];
    }

    private function latestIncidents(ScopeAccess $scope, array $filters)
    {
        $query = NativeClientActivity::incidents(DB::table('operations_incidents'))
            ->whereIn('facility_id', $scope->facilities()->select('id'));
        if ($filters['facility_id']) {
            $query->where('facility_id', $filters['facility_id']);
        }
        if ($filters['workgroup_id'] || $filters['workstation_id'] || ($filters['display_id'] ?? null)) {
            $stationIds = $scope->workstations($filters['facility_id'], $filters['workgroup_id'])
                ->when($filters['workstation_id'], fn ($q) => $q->whereKey($filters['workstation_id']))
                ->pluck('id');
            $displayIds = $scope->displays($filters['facility_id'], $filters['workgroup_id'], $filters['workstation_id'])->when($filters['display_id'] ?? null,fn($q,$id)=>$q->whereKey($id))->pluck('id');
            $actionIds = DB::table('operations_remote_actions')->whereIn('workstation_id', $stationIds)
                ->where('transport', 'legacy')
                ->whereIn('facility_id', $scope->facilities()->select('id'))->select('id');
            $query->where(fn ($q) => $q->where(fn ($nested) => $nested->where('subject_type', 'workstation')->whereIn('subject_id', $stationIds))
                ->orWhere(fn ($nested) => $nested->where('subject_type', 'display')->whereIn('subject_id', $displayIds))
                ->orWhere(fn ($nested) => $nested->where('subject_type', 'remote_action')->whereIn('subject_id', $actionIds)));
        }
        return $query->orderByDesc('last_seen_at')->orderByDesc('id')->limit(30)
            ->get(['id', 'summary', 'severity', 'state', 'last_seen_at', 'subject_type', 'subject_id']);
    }

    private function csvCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');
        return preg_match('/^\s*[=+\-@]/u', $cell) ? "'".$cell : $cell;
    }
}
