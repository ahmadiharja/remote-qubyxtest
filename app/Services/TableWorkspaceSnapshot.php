<?php

namespace App\Services;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\Operations\OverviewController;
use App\Http\Controllers\Operations\IncidentController;
use App\Http\Controllers\Operations\NativeDisplayProgramController;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\ScopeSelection;
use App\Support\ViewerClock;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Reuses the list's read APIs and presentation; it never creates or reapplies a task. */
final class TableWorkspaceSnapshot
{
    private bool $includeFacility = false;
    public const SCHEMAS = [
        'displays' => ['Displays', ['Display', 'Attention', 'Last Sync', 'Status']],
        'workstations' => ['Workstations', ['Name', 'Workgroup', 'Facility', 'Sleep Time', 'Displays', 'Last Connected']],
        'workgroups' => ['Workgroups', ['Name', 'Address', 'Phone Number', 'Facility', 'Workstations', 'Displays']],
        'facilities' => ['Facilities', ['Name', 'Location', 'Timezone', 'Workgroups', 'Users', 'Displays']],
        'users' => ['Users', ['Username', 'Full Name', 'Email', 'Facility', 'Role', 'Status']],
        'scheduler' => ['Scheduler', ['Task', 'Display', 'Source', 'Last execution', 'Next run']],
        'calibration' => ['Calibrate Display', ['Display', 'Task Type', 'Schedule Type', 'Last execution', 'Next run', 'Created']],
        'qa-regulation' => ['Regulation QA', ['Display', 'QA policy / configured regulation', 'Assignment', 'Settings delivery', 'QA schedules']],
        'qa-results' => ['Additional Check Results', ['Display', 'Location', 'Clinical use', 'Recorded result', 'Schedule', 'Connection', 'Additional test plan / settings']],
        'policy-delivery' => ['Display Deployment', ['Display / PC', 'Display use', 'Applied test plan', 'Delivery & results']],
        'incidents' => ['Findings', ['Finding', 'Subject / evidence', 'Severity', 'State', 'First / latest observed']],
        'events' => ['Event Log', ['Time', 'Event', 'Subject', 'Source / actor', 'Summary / details']],
        'due-tasks' => ['Upcoming Tasks', ['Display', 'Workstation', 'Workgroup', 'Task', 'Schedule', 'Due', 'Status']],
    ];

    public function report(Request $request, string $key): array
    {
        abort_unless(isset(self::SCHEMAS[$key]), 404);
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $this->includeFacility = $scope->isSuper();
        ScopeSelection::fromRequest($request, $scope);
        [$title, $labels] = self::SCHEMAS[$key];
        $allowed = array_map(fn ($i) => 'c'.$i, array_keys($labels));
        // Retain stable column IDs for saved layouts while matching the role-specific table.
        $hidden = $key === 'qa-results' ? ['c1'] : [];
        if (!$scope->isSuper()) {
            $facilityColumn = ['workstations' => 'c2', 'workgroups' => 'c3', 'users' => 'c3'][$key] ?? null;
            if ($facilityColumn !== null) $hidden[] = $facilityColumn;
        }
        $allowed = array_values(array_diff($allowed, $hidden));
        $selection = $request->input('columns', implode(',', $allowed));
        abort_unless(is_string($selection) && strlen($selection) <= 100, 422, 'Invalid table columns.');
        $columns = explode(',', $selection);
        abort_if(!$columns || count($columns) !== count(array_unique($columns))
            || !in_array('c0', $columns, true) || array_diff($columns, $allowed), 422, 'Invalid table columns.');
        $rows = in_array($key, ['qa-regulation','qa-results','policy-delivery','incidents','events'], true)
            ? $this->presentedRows($request, $key)
            : $this->apiRows($request, $key);
        abort_if(count($rows) > 10000, 422, 'Narrow the filters to export at most 10,000 records.');
        $timezone = ViewerClock::timezone();
        return [
            'eyebrow' => 'Table Export', 'title' => $title,
            'subtitle' => 'Matching records in the current visible column order. Times: '.$timezone.'.',
            'generatedAt' => now()->setTimezone($timezone)->format('d M Y H:i'),
            'total' => count($rows), 'columns' => array_map(fn ($c) => __($labels[(int) substr($c, 1)]), $columns),
            'rows' => array_map(fn ($row) => array_map(fn ($c) => $row[(int) substr($c, 1)] ?? '—', $columns), $rows),
        ];
    }

    private function apiRows(Request $request, string $key): array
    {
        $method = ['displays'=>'api_displays','workstations'=>'api_workstations','workgroups'=>'api_workgroups',
            'facilities'=>'api_facilities','scheduler'=>'api_tasks','calibration'=>'api_calibration_tasks','due-tasks'=>'api_due_tasks'][$key] ?? null;
        $controller = $key === 'users' ? app(UsersController::class) : app(DashboardController::class);
        $method ??= 'users_list';
        $result = []; $page = 1;
        do {
            $copy = clone $request;
            $copy->query->set('page', $page++); $copy->query->set('limit', 100);
            if ($key === 'displays') $copy->query->set('include_excluded', '1');
            $copy->query->remove('withoutTotal');
            $copy->query->remove('without_total');
            $response = $controller->$method($copy);
            abort_unless($response->getStatusCode() === 200, $response->getStatusCode(), 'This list is unavailable.');
            $payload = $response->getData(true);
            $total = (int) ($payload['total'] ?? 0);
            abort_if($total > 10000, 422, 'Narrow the filters to export at most 10,000 records.');
            $batch = $payload['data'] ?? [];
            foreach ($batch as $row) $result[] = $this->cells($key, $row);
        } while ($batch && count($result) < $total && count($result) <= 10000);
        return $result;
    }

    private function cells(string $key, array $r): array
    {
        $health = static function ($count, array $r): string {
            $summary = [];
            if ((int) ($r['currentIssueCount'] ?? 0)) $summary[] = $r['currentIssueCount'].' current issue(s)';
            if ((int) ($r['pastIssueCount'] ?? 0)) $summary[] = $r['pastIssueCount'].' past issue(s)';
            return (string) $count.($summary ? "\n".implode(' · ', $summary) : '');
        };
        $displayName = (string) ($r['displayName'] ?? '—');
        $title = preg_replace('/\s*\([^()]*\)\s*$/u', '', $displayName) ?: $displayName;
        $location = [$r['wgName']??'—', $r['wsName']??'—'];
        if ($this->includeFacility) $location[] = $r['facName']??'—';
        $display = $title."\n".implode(' / ', $location);
        return match ($key) {
            'displays' => [$display, !empty($r['excluded']) ? '—' : ($r['attentionText'] ?: ($r['pastIssueText'] ?: 'No active issue')),
                $this->date($r['updatedAt'] ?? null), !empty($r['excluded']) ? __('Excluded')
                    : ((int)($r['status']??0)===1?'OK':'Not OK')."\n".(!empty($r['connected'])?'Online':'Offline')],
            'workstations' => [$r['name'],$r['wgName'],$r['facName'],$r['sleepTime'],
                $health($r['displaysCount'],$r),$r['lastConnected']],
            'workgroups' => [$r['name'],$r['address'],$r['phone'],$r['facName'],$r['workstationsCount'],$health($r['displaysCount'],$r)],
            'facilities' => [$r['name'],$r['location'],$r['timezone'],$r['workgroupsCount'],$r['usersCount'],$health($r['displaysCount'],$r)],
            'users' => [$r['username'],$r['fullname'],$r['email'],$r['facility'],$r['roleLabel'],!empty($r['enabled'])?'Active':'Inactive'],
            'scheduler' => [($r['taskName']??'—')."\n".($r['scheduleName']??'')."\n".($r['enabledLabel']??''),$display,
                $this->source($r['source']??''),$this->lastExecution($r),($r['dueAt']??'—')."\n".($r['status']??'')],
            'calibration' => [$displayName,$r['taskName'],$r['scheduleName'],$this->lastExecution($r),$r['dueAt'],$r['createdAt']],
            'due-tasks' => [$r['displayName'],$r['wsName'],$r['wgName'],$r['taskName'],$r['scheduleName'],$r['dueAt'],$r['status']],
        };
    }

    private function lastExecution(array $row): string
    {
        $state = $row['information'];
        if (empty($state['lastRun'])) return 'Not run';
        $time = ($row['type'] ?? 'task') === 'qa_task' ? $state['lastRun'] : $row['lastExecutionAt'];
        return $time."\n".$state['execution']['label'];
    }

    private function date($value): string
    {
        if (!$value) return '—';
        try { return Carbon::parse($value)->setTimezone(ViewerClock::timezone())->format('d M Y H:i'); }
        catch (\Throwable) { return (string) $value; }
    }

    private function source(string|array $source): string
    {
        if (is_array($source)) return ($source['label'] ?? 'Manual').(!empty($source['name']) ? "\n".$source['name'].' · r'.($source['version'] ?? 0).(!empty($source['historical']) ? ' · retained' : '') : "\nWeb / PC client");
        return match ($source) { 'policy'=>'Policy', 'manual'=>'Manual', default=>ucfirst(str_replace('_',' ',$source)) ?: 'Manual' };
    }

    /** Render the same read-only cells as the screen, including QA's separate delivery/result states. */
    private function presentedRows(Request $request, string $key): array
    {
        $original = app('request'); $out = []; $page = 1;
        try {
            do {
                $copy = clone $request;
                $copy->query->set('page', $page); $copy->query->set('event_page', $page++);
                $copy->attributes->set('table_workspace_export', true);
                app()->instance('request', $copy);
                if (str_starts_with($key, 'qa-')) {
                    $data = app(OverviewController::class)->index($copy)->getData();
                    $total = $data['displays']->total();
                    $html = view('operations.overview', $data)->render();
                } elseif ($key === 'policy-delivery') {
                    $data = app(NativeDisplayProgramController::class)->assignments($copy)->getData();
                    $total = $data['displayRows']->count();
                    $html = view('operations.display-programs', $data)->render();
                } else {
                    $copy->query->set('tab', $key === 'events' ? 'events' : 'incidents');
                    $data = app(IncidentController::class)->index($copy)->getData();
                    $paginator = $data[$key === 'events' ? 'events' : 'incidents']; $total = $paginator->total();
                    $html = '<table data-tw-table="'.$key.'"><tbody>'.view('operations.partials.'.($key === 'events' ? 'event-rows' : 'incident-rows'), $data)->render().'</tbody></table>';
                }
                abort_if($total > 10000, 422, 'Narrow the filters to export at most 10,000 records.');
                $batch = $this->htmlRows($html, $key, count(self::SCHEMAS[$key][1]));
                $out = array_merge($out, $batch);
            } while ($key !== 'policy-delivery' && $batch && count($out) < $total && count($out) <= 10000);
        } finally { app()->instance('request', $original); }
        return $out;
    }

    private function htmlRows(string $html, string $key, int $columns): array
    {
        $dom = new \DOMDocument(); $previous = libxml_use_internal_errors(true);
        try { $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING); }
        finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
        $xpath = new \DOMXPath($dom); $out = [];
        foreach ($xpath->query('//table[@data-tw-table="'.$key.'"]/tbody/tr[not(@data-ui-disclosure-panel)]') as $row) {
            $cells = $xpath->query('./td', $row);
            if ($cells->length < $columns || $cells->item(0)?->hasAttribute('colspan')) continue;
            $values = [];
            for ($i=0; $i<$columns; $i++) {
                $cell = $cells->item($i);
                foreach (iterator_to_array($xpath->query('.//form|.//button|.//script|.//style|.//summary|.//input|.//select|.//textarea|.//*[@aria-hidden="true"]', $cell)) as $node) $node->parentNode?->removeChild($node);
                foreach (iterator_to_array($xpath->query('.//br|.//small|.//div|.//time', $cell)) as $node) $node->appendChild($dom->createTextNode("\n"));
                $values[] = trim(preg_replace('/[ \t]+/u', ' ', $cell->textContent)) ?: '—';
            }
            $out[] = $values;
        }
        return $out;
    }
}
