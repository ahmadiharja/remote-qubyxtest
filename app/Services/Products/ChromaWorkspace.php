<?php

namespace App\Services\Products;

use App\Models\User;
use App\Services\Operations\NativeHistoryTimestamp;
use App\Services\Operations\TaskSyncPresentation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only presentation. Scope by persisted facility AND native product before selecting IDs. */
final class ChromaWorkspace
{
    public function __construct(private readonly NativeHistoryTimestamp $historyTimestamps) {}

    public function data(User $user, Request $request, bool $export = false): array
    {
        $facility = DB::table('facilities')->where('id', $user->facility_id)->whereNull('deleted_at')->first();
        abort_unless($facility, 403);
        // The workspace is scoped to the accessing account's facility, even for super admins.
        $timezone = TaskSyncPresentation::timezone($facility->timezone);
        $viewerNow = now()->setTimezone($timezone);
        $stations = DB::table('workstations as w')->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
            ->where('g.facility_id', $user->facility_id)->whereNull('g.deleted_at')->whereNull('w.deleted_at')
            ->whereRaw('LOWER(TRIM(w.app)) = ?', ['perfectchroma'])
            ->orderBy('w.name')->get(['w.id', 'w.name', 'w.last_connected', 'w.workgroup_id', 'g.name as workgroup_name']);
        // Include the desktop enrollment destination before the first station syncs.
        $groupIds = $stations->pluck('workgroup_id');
        $connectionGroup = ChromaClientConnection::group($user);
        if ($connectionGroup) {
            $groupIds->push($connectionGroup->id);
        }
        $workgroups = DB::table('workgroups')->where('facility_id', $user->facility_id)
            ->whereIn('id', $groupIds->unique())->whereNull('deleted_at')
            ->orderBy('name')->get(['id', 'name']);
        $requested = $request->query('workstation');
        abort_if($requested !== null && (!is_scalar($requested) || !ctype_digit((string) $requested)), 404);
        $station = $requested !== null ? $stations->firstWhere('id', (int) $requested) : $stations->first();
        abort_if($requested !== null && !$station, 404);
        $allDisplayRows = DB::table('displays')->whereIn('workstation_id', $stations->pluck('id'))
            ->whereNull('deleted_at')->where('is_deleted', 0)->orderBy('id')->get();
        $displayRows = $station ? $allDisplayRows->where('workstation_id', $station->id)->values() : collect();
        $displayIds = $displayRows->pluck('id');
        // Classify native creative results; CALTASKS client_id is not a history type.
        $histories = DB::table('histories')->whereIn('histories.display_id', $displayIds)
            ->where('histories.disabled', 0);
        $historyIndexColumns = ['histories.id', 'histories.name', 'histories.display_id',
            'histories.time', 'histories.result', 'histories.type', 'histories.header'];
        $historyDetailColumns = ['histories.*'];
        if (Schema::hasTable('history_sync_resolutions')) {
            $histories->leftJoin('history_sync_resolutions as resolution', 'resolution.history_id', '=', 'histories.id');
            $historyIndexColumns[] = 'resolution.context as timestamp_context';
            $historyDetailColumns[] = 'resolution.context as timestamp_context';
        }
        if (Schema::hasColumn('histories', 'deleted_at')) {
            $histories->whereNull('histories.deleted_at');
        }
        $profileHistories = (clone $histories)->where('histories.type', 31);
        $historyId = $request->query('history');
        abort_if($historyId !== null && (!is_scalar($historyId) || !ctype_digit((string) $historyId)), 404);
        $preferences = $station ? DB::table('workstation_preferences')->where('workstation_id', $station->id)
            ->whereIn('name', ['Gamma','CalibrationType','gamut_name','WhiteLevel','BlackLevel','ColorTemperature','ColorX','ColorY','appversion'])
            ->pluck('value', 'name')->all() : [];
        $displayPrefs = DB::table('display_preferences')->whereIn('display_id', $displayIds)
            ->whereIn('name', ['Manufacturer','Model','SerialNumber','ResolutionHorizontal','ResolutionVertical','ScreenSize','DisplayTechnology','InternalSensor'])
            ->get()->groupBy('display_id');
        $date = static function ($value, bool $epoch = false) use ($timezone): ?string {
            if (!$value) return null;
            try { return ($epoch ? Carbon::createFromTimestampUTC((int) $value) : Carbon::parse($value, 'UTC'))->setTimezone($timezone)->format('d M Y · H:i T'); }
            catch (\Exception $e) { return null; }
        };
        $decode = static function ($value): array { $v = json_decode((string) $value, true); return is_array($v) ? $v : []; };
        // Older imported rows and newer native rows can use different epoch
        // encodings. Order by the same validated report clock that we display.
        // Only compact metadata is scanned; full measurements are loaded for
        // the selected report and the independent overview summary.
        $reportDate = fn ($row) => $this->timing($row, $timezone)['date'];
        $summarize = function ($h) use ($timezone) {
            return [
                'id'=>(int)$h->id, 'name'=>$h->name, 'displayid'=>(string)$h->display_id,
                'result'=>(string)$h->result, 'type'=>(string)$h->type,
                'time'=>(int)$h->time,
            ] + (ChromaReportCatalog::describe($h) ?? ['kind'=>'profile','category'=>'profile','taskType'=>null,'label'=>'Profile event'])
                + $this->timing($h, $timezone);
        };
        $sort = fn ($a, $b) => [$b['sortKey'], $b['time'], $b['id']] <=> [$a['sortKey'], $a['time'], $a['id']];
        $index = (clone $histories)->get($historyIndexColumns)
            ->filter(fn($h)=>ChromaReportCatalog::describe($h)!==null)->map($summarize)->sort($sort)->values();
        $links=$this->taskLinks($index->pluck('id')->all(),$displayIds->all());
        $index=$index->map(fn($h)=>$h+['task'=>$links[$h['id']]??null])->values();
        $profiles = $profileHistories->get($historyIndexColumns)
            ->map(fn ($h) => $summarize($h) + ['fileAvailable'=>false])->sort($sort)->values();
        $latestId = $index->first(fn($h)=>in_array($h['kind'],['calibration','conformance'],true))['id'] ?? null;
        $selectedId = $historyId !== null ? (int)$historyId : $latestId;
        $history = $selectedId && $index->contains('id',$selectedId) ? (clone $histories)->where('histories.id', $selectedId)->first($historyDetailColumns) : null;
        abort_if($historyId !== null && !$history, 404);
        $buildReport = function ($history) use ($decode, $reportDate, $links) {
            if (!$history) return null;
            $header = $decode($history->header)['elements'] ?? [];
            $measurements = $decode($history->measurements);
            $hasLuminance = false;
            $hasTristimulus = false;
            foreach ($measurements as $measurement) {
                if (!is_array($measurement)) continue;
                $x = $measurement['X'] ?? $measurement['x'] ?? null;
                $y = $measurement['Y'] ?? $measurement['y'] ?? null;
                $z = $measurement['Z'] ?? $measurement['z'] ?? null;
                if (is_numeric($y) && (float) $y > 0) $hasLuminance = true;
                if (is_numeric($x) && is_numeric($y) && is_numeric($z)
                    && (float) $x > 0 && (float) $y > 0 && (float) $z > 0) $hasTristimulus = true;
            }
            return [
                'id' => $history->id, 'displayid' => (string) $history->display_id, 'name' => $history->name,
                'type' => (string) $history->type,
                'result' => (string) $history->result, 'time' => $history->time,
                'date' => $reportDate($history),
                'task' => $links[$history->id]??null,
                'header' => array_intersect_key(is_array($header) ? $header : [], array_flip(['Display Category','Display Technology','LUT Interface','Manufacturer','Model','Sensor Manufacturer','Sensor Model','Software Version'])),
                'steps' => $decode($history->steps), 'measurements' => $measurements,
                'dataQuality' => [
                    'luminanceAvailable' => $hasLuminance,
                    'tristimulusAvailable' => $hasTristimulus,
                    'fullColorAccuracyAvailable' => false,
                    'note' => $hasTristimulus
                        ? 'Chromaticity channels are present; full-colour accuracy and gamut have not been validated for this report.'
                        : 'The received measurements do not contain usable X/Z colour channels. Luminance results may be reviewed, but full-colour accuracy and gamut cannot be verified.',
                ],
            ] + ChromaReportCatalog::describe($history);
        };
        $report = $buildReport($history);
        $latestReport = $selectedId === $latestId ? $report
            : $buildReport($latestId ? (clone $histories)->where('histories.id', $latestId)->first($historyDetailColumns) : null);
        $reportCounts = [
            'calibration'=>$index->where('kind','calibration')->count(),
            'conformance'=>$index->where('kind','conformance')->count(),
            'scheduler'=>$index->where('category','scheduler')->count(),
            'all'=>$index->count(),
        ];
        $filters = $this->filters($request, $displayIds->all());
        $labels = $displayRows->keyBy('id');
        $matches = function ($item) use ($filters, $labels) {
            if ($filters['display'] !== '' && $item['displayid'] !== $filters['display']) return false;
            if ($filters['status'] !== '' && $item['result'] !== $filters['status']) return false;
            if ($filters['from'] !== '' && $item['dateKey'] < $filters['from']) return false;
            if ($filters['to'] !== '' && $item['dateKey'] > $filters['to']) return false;
            $d = $labels->get($item['displayid']);
            $text = $item['name'].' '.($d->model ?? '').' '.($d->manufacturer ?? '').' '.($d->serial ?? '');
            return $filters['q'] === '' || mb_stripos($text, $filters['q']) !== false;
        };
        $filtered=$index->filter($matches)->filter(function($h)use($filters){
            return ($filters['category']===''||$h['category']===$filters['category'])
                &&($filters['type']===''||$h['taskType']===$filters['type'])
                &&($filters['task']===''||(string)($h['task']['id']??'')===$filters['task']);
        })->values();
        $historyPages = [];
        foreach (['all','scheduler','calibration','conformance','profile'] as $type) {
            $items = match($type){
                'all'=>$filtered,'scheduler'=>$index->where('category','scheduler')->filter($matches)->values(),
                'profile'=>$profiles->filter($matches)->values(),default=>$index->where('kind',$type)->filter($matches)->values(),
            };
            $lastPage = max(1, (int)ceil($items->count()/25));
            $page = min($filters['page'], $lastPage);
            $historyPages[$type] = [
                'items'=>$items->slice(($page-1)*25,25)->values()->all(),
                'total'=>$items->count(), 'page'=>$page, 'lastPage'=>$lastPage, 'perPage'=>25,
            ];
        }
        $latestByDisplay = [];
        foreach ($displayRows as $display) {
            $items = $index->where('displayid',(string)$display->id);
            $latestByDisplay[$display->id] = [
                'calibration'=>$items->firstWhere('kind','calibration'),
                'conformance'=>$items->firstWhere('kind','conformance'),
                'latest'=>$items->first(),
                'recentReports'=>$items->take(5)->values()->all(),
                'reportCounts'=>[
                    'calibration'=>$items->where('kind','calibration')->count(),
                    'conformance'=>$items->where('kind','conformance')->count(),
                    'profile'=>$profiles->where('displayid',(string)$display->id)->count(),
                ],
            ];
        }
        return [
            'source' => ['host'=>$request->getHost(), 'timezone'=>$timezone, 'lastSync'=>$date($station?->last_connected), 'loadedAt'=>$viewerNow->format('d M Y · H:i T'), 'today'=>$viewerNow->format('Y-m-d')],
            'facility' => $facility->name,
            'hierarchy' => [
                'facility' => [
                    'id' => (int) $facility->id, 'name' => $facility->name, 'timezone' => $timezone,
                    'workgroupCount' => $workgroups->count(), 'workstationCount' => $stations->count(),
                    'displayCount' => $allDisplayRows->count(),
                ],
                'workgroups' => $workgroups->map(fn ($g) => [
                    'id' => (int) $g->id, 'name' => $g->name,
                    'workstationCount' => $stations->where('workgroup_id', $g->id)->count(),
                    'displayCount' => $allDisplayRows->whereIn('workstation_id', $stations->where('workgroup_id', $g->id)->pluck('id'))->count(),
                ])->all(),
                'displays' => $allDisplayRows->map(fn ($d) => [
                    'id' => (string) $d->id, 'workstationId' => (int) $d->workstation_id,
                    'manufacturer' => $d->manufacturer, 'model' => $d->model, 'serial'=>data_get($d,'serial'),
                ])->all(),
            ],
            'stations' => $stations->map(fn ($w) => [
                'id'=>$w->id, 'name'=>$w->name, 'lastSync'=>$date($w->last_connected),
                'workgroupId'=>(int)$w->workgroup_id, 'workgroupName'=>$w->workgroup_name,
                'displayCount'=>$allDisplayRows->where('workstation_id', $w->id)->count(),
            ])->all(),
            'workstation' => $preferences + [
                'id'=>$station?->id, 'WorkstationName'=>$station?->name,
                'workgroupId'=>$station?->workgroup_id, 'workgroupName'=>$station?->workgroup_name,
            ],
            'displays' => $displayRows->map(function ($d) use ($displayPrefs, $latestByDisplay) {
                $p = ($displayPrefs->get($d->id) ?? collect())->pluck('value','name')->all();
                $latest = $latestByDisplay[$d->id];
                return $p + ['id'=>(string)$d->id,'Manufacturer'=>$d->manufacturer,'Model'=>$d->model,
                    'SerialNumber'=>data_get($d, 'serial'),
                    'connectedAtLastSync'=>data_get($d, 'connected'),
                    'calibration'=>$latest['calibration'], 'conformance'=>$latest['conformance'], 'latest'=>$latest['latest'],
                    'recentReports'=>$latest['recentReports'], 'reportCounts'=>$latest['reportCounts']];
            })->all(),
            'history' => $report, 'latestReport'=>$latestReport, 'reports' => $index->take(20)->all(), 'reportCounts'=>$reportCounts,
            'historyPages'=>$historyPages, 'historyFilters'=>$filters,
            'historyTimeNote'=>'Dates, times, and date filters use your account’s facility timezone. When the client report date is missing, the stored timestamp is marked as a fallback.',
            'reportCount' => $index->count(),
            'reportTypes'=>ChromaReportCatalog::TYPES,
            'taskReportCounts'=>$index->filter(fn($h)=>$h['task']!==null)->groupBy(fn($h)=>$h['task']['id'])->map->count()->all(),
            'reportSummary'=>['total'=>$filtered->count(),'passed'=>$filtered->where('result','2')->count(),
                'review'=>$filtered->where('result','3')->count(),'other'=>$filtered->whereIn('result',['4','5'])->count()],
            'profileEvents'=>$profiles->take(20)->all(),
            'attentionCount' => count(array_filter($latestByDisplay, fn ($h) =>
                ($h['calibration']['result'] ?? null) === '3' || ($h['conformance']['result'] ?? null) === '3')),
        ] + ($export?['historyExport'=>$filtered->all()]:[]);
    }

    private function taskLinks(array $historyIds,array $displayIds): array
    {
        if (!$historyIds||!Schema::hasTable('native_history_task_links')||!Schema::hasTable('tasks')) return [];
        $rows=DB::table('native_history_task_links as l')->join('tasks as t','t.id','=','l.task_id')
            ->join('histories as h','h.id','=','l.history_id')
            ->whereIn('l.history_id',$historyIds)->whereIn('l.display_id',$displayIds)
            ->whereColumn('t.display_id','l.display_id')->whereColumn('h.display_id','l.display_id')
            ->whereIn('t.type',array_keys(ChromaReportCatalog::TYPES))
            ->get(['l.history_id','t.id','t.type','t.schtype','t.deleted','t.deleted_at','h.type as history_type','h.name']);
        $result=[];
        foreach($rows as $row){
            $meta=ChromaReportCatalog::describe((object)['type'=>$row->history_type,'name'=>$row->name]);
            if (($meta['taskType']??null)!==$row->type) continue;
            $result[$row->history_id]=['id'=>(int)$row->id,'type'=>$row->type,'label'=>ChromaReportCatalog::TYPES[$row->type],
                'scheduleType'=>(string)$row->schtype,'available'=>!(bool)$row->deleted&&!$row->deleted_at];
        }
        return $result;
    }

    private function timing(object $row, string $timezone): array
    {
        $header = json_decode((string) $row->header, true);
        $reported = data_get($header, 'elements.Date Report Created');
        $wallTime = null;
        if (is_string($reported) && preg_match('/^\d{4}\.\d{2}\.\d{2} \d{2}:\d{2}(?::\d{2})?$/', $reported)) {
            $format = strlen($reported) === 19 ? 'Y.m.d H:i:s' : 'Y.m.d H:i';
            $parsed = \DateTimeImmutable::createFromFormat('!'.$format, $reported, new \DateTimeZone('UTC'));
            if ($parsed && $parsed->format($format) === $reported) {
                $wallTime = $parsed;
            }
        }

        $stored = (int) $row->time;
        $provenance = data_get(json_decode((string) ($row->timestamp_context ?? ''), true), 'timestamp');
        $accepted = $stored > 0 && (int) data_get($provenance, 'timestamp') === $stored
            && in_array(data_get($provenance, 'encoding'), ['utc', 'local_wall_clock'], true);
        $sourceTimezone = TaskSyncPresentation::timezone(data_get($provenance, 'timezone') ?: $timezone);
        // Preserve accepted instants across facility timezone changes. Older
        // imports may only have a usable report date, or an uncorrected legacy
        // wall-clock epoch. A difference over 24 hours cannot be a zone offset.
        if ($accepted || ($stored > 0 && (!$wallTime || abs($stored - $wallTime->getTimestamp()) <= 86400))) {
            $instant = $accepted ? $stored : $this->historyTimestamps->resolve(
                ['time' => $stored, 'header' => $header], $sourceTimezone
            )['timestamp'];
        } elseif ($wallTime) {
            $local = \DateTimeImmutable::createFromFormat('!'.$format, $reported, new \DateTimeZone($sourceTimezone));
            $instant = $local && $local->format($format) === $reported ? $local->getTimestamp() : 0;
        } else {
            $instant = 0;
        }

        if ($instant <= 0) {
            return ['date'=>null, 'dateKey'=>'', 'sortKey'=>0, 'dateSource'=>'unavailable'];
        }
        $date = Carbon::createFromTimestampUTC($instant)->setTimezone($timezone);
        return [
            'date' => $date->format('d M Y · H:i T').($wallTime ? ' · client time' : ' · stored time fallback'),
            'dateKey' => $date->format('Y-m-d'),
            'sortKey' => $instant,
            'dateSource' => $wallTime ? 'client_report' : 'stored_timestamp',
        ];
    }

    private function filters(Request $request, array $displayIds): array
    {
        $read = static function ($key, $max = 120) use ($request): string {
            $value = $request->query($key, '');
            abort_unless(is_scalar($value) && mb_strlen((string)$value) <= $max, 422);
            return trim((string)$value);
        };
        $display = $read('filter_display', 20);
        abort_if($display !== '' && (!ctype_digit($display) || !in_array($display, array_map('strval',$displayIds),true)), 404);
        $status = $read('filter_status', 1);
        abort_if($status !== '' && !in_array($status,['2','3','4','5'],true), 422);
        $from = $read('date_from',10); $to = $read('date_to',10);
        foreach ([$from,$to] as $value) {
            if ($value === '') continue;
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d',$value);
            abort_unless($date && $date->format('Y-m-d') === $value, 422);
        }
        abort_if($from !== '' && $to !== '' && $from > $to, 422);
        $page = $read('page',7);
        abort_if($page !== '' && (!ctype_digit($page) || (int)$page < 1 || (int)$page > 1000000), 422);
        $category=$read('report_category',20);$type=$read('report_type',8);$task=$read('report_task',20);
        abort_if($category!==''&&!in_array($category,['calibration','scheduler'],true),422);
        abort_if($type!==''&&!array_key_exists($type,ChromaReportCatalog::TYPES),422);
        abort_if($task!==''&&(!ctype_digit($task)||(int)$task<1),422);
        return ['display'=>$display,'status'=>$status,'from'=>$from,'to'=>$to,'q'=>$read('q'),
            'category'=>$category,'type'=>$type,'task'=>$task,'page'=>$page === '' ? 1 : (int)$page];
    }

}
