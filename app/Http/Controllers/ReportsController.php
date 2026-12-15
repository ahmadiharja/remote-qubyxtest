<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Exports\DisplayCalibrationExport;
use App\Exports\AllDisplaysExport;
use App\Exports\WorkgroupsExport;
use App\Exports\WorkstationsExport;
use App\Exports\AllTasksExport;
use App\Exports\HistoriesReportsExport;
use App\Exports\HistoryTableExport;
use Carbon\Carbon;
use DB;
use Excel;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class ReportsController extends Controller
{
    private function authorizeExportScope(Request $request): void
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        \App\Services\Operations\ScopeSelection::fromRequest($request, $scope);
    }

    protected function loadSiteSettings(): array
    {
        if (!Schema::hasTable('settings')) {
            return [
                'Site logo' => public_path('assets/images/perfectlum-logo.png'),
            ];
        }

        $settings = \App\Models\Setting::pluck('value', 'title')->toArray();

        if (empty($settings['Site logo'])) {
            $settings['Site logo'] = public_path('assets/images/perfectlum-logo.png');
        }

        return $settings;
    }

    public function exportDisplayCalibration(Request $request)
    {
        $this->authorizeExportScope($request);
        $from = $request->input('date_from');
        $to = $request->input('date_to');
        $export_type = $request->input('export_type');
        $rows = collect();
        $page = 1;
        do {
            $apiRequest = clone $request;
            $apiRequest->query->set('page', $page++);
            $apiRequest->query->set('limit', 100);
            $payload = app(DashboardController::class)->api_calibration_tasks($apiRequest)->getData(true);
            $batch = collect($payload['data'] ?? []);
            $total = (int) ($payload['total'] ?? 0);
            abort_if($total > 10000, 422, 'Narrow the filters to export at most 10,000 calibration tasks.');
            $rows = $rows->concat($batch);
        } while ($batch->isNotEmpty() && $rows->count() < $total);

        $data = $rows->map(function (array $row) {
            return (object) [
                'display_name' => $row['displayName'] ?? '-',
                'ws_name' => $row['wsName'] ?? '-',
                'wg_name' => $row['wgName'] ?? '-',
                'fac_name' => $row['facName'] ?? '-',
                'task_name' => $row['taskName'] ?? 'Calibration',
                'schedule_name' => $row['scheduleName'] ?? 'Manual',
                'due_at_formatted' => $row['dueAt'] ?? '-',
            ];
        })->values();

        $fileName = $this->buildCalibrationExportFileStem($request) . '.xlsx';


        if($export_type == 'pdf'){
            $fileName = substr($fileName,0,strlen($fileName)-5);
            return $this->exportPdf($fileName, $data, 'reports.display_calibration_pdf');
        }

        // die(json_encode($data));
        $site=$this->loadSiteSettings();
        return Excel::download(new DisplayCalibrationExport($data, $from, $to, $site), $fileName);
    }

    public function exportDisplays(Request $request)
    {
        $this->authorizeExportScope($request);
        $from = $request->input('date_from');
        $to = $request->input('date_to');
        $export_type = $request->input('export_type');
        $apiRequest = clone $request;
        $apiRequest->query->set('page', 1);
        $apiRequest->query->set('limit', 100000);
        $apiRequest->query->set('include_excluded', '1');

        $payload = app(DashboardController::class)
            ->api_displays($apiRequest)
            ->getData(true);

        $data = collect($payload['data'] ?? [])->map(function (array $row) {
            return (object) [
                'display_name' => $row['displayName'] ?? '-',
                'ws_name' => $row['wsName'] ?? '-',
                'wg_name' => $row['wgName'] ?? '-',
                'fac_name' => $row['facName'] ?? '-',
                'updated_at_formatted' => $row['updatedAt'] ?? '-',
                'status' => (int) ($row['status'] ?? 0),
                'excluded' => !empty($row['excluded']),
                'has_past_issue' => !empty($row['hasPastIssue']),
            ];
        })->values();

        $fileName = $this->buildDisplayExportFileStem($request) . '.xlsx';


        if($export_type == 'pdf'){
            $fileName = substr($fileName,0,strlen($fileName)-5);
            return $this->exportPdf($fileName, $data, 'reports.displays_pdf');
        }

        // die(json_encode($data));
        $site=$this->loadSiteSettings();
        return Excel::download(new AllDisplaysExport($data, $from, $to, $site), $fileName);
    }

    public function exportWorkgroups(Request $request)
    {
        $this->authorizeExportScope($request);
        $from = $request->input('date_from');
        $to = $request->input('date_to');
        $export_type = $request->input('export_type');
        $apiRequest = clone $request;
        $apiRequest->query->set('page', 1);
        $apiRequest->query->set('limit', 100000);

        $payload = app(DashboardController::class)
            ->api_workgroups($apiRequest)
            ->getData(true);

        $data = collect($payload['data'] ?? [])->map(function (array $row) {
            return (object) [
                'name' => $row['name'] ?? '-',
                'address' => $row['address'] ?? '-',
                'phone' => $row['phone'] ?? '-',
                'fac_name' => $row['facName'] ?? '-',
                'workstations_count' => (int) ($row['workstationsCount'] ?? 0),
                'displays_count' => (int) ($row['displaysCount'] ?? 0),
                'current_issue_count' => (int) ($row['currentIssueCount'] ?? 0),
                'past_issue_count' => (int) ($row['pastIssueCount'] ?? 0),
                'ok_displays_count' => (int) ($row['okDisplaysCount'] ?? 0),
            ];
        })->values();

        $fileName = $this->buildWorkgroupExportFileStem($request) . '.xlsx';


        if($export_type == 'pdf'){
            $fileName = substr($fileName,0,strlen($fileName)-5);
            return $this->exportPdf($fileName, $data, 'reports.workgroups_pdf');
        }

        // die(json_encode($data));
        $site=$this->loadSiteSettings();
        return Excel::download(new WorkgroupsExport($data, $from, $to, $site), $fileName);
    }

    public function exportWorkstations(Request $request)
    {
        $this->authorizeExportScope($request);
        $from = $request->input('date_from');
        $to = $request->input('date_to');
        $export_type = $request->input('export_type');
        $apiRequest = clone $request;
        $apiRequest->query->set('page', 1);
        $apiRequest->query->set('limit', 100000);

        $payload = app(DashboardController::class)
            ->api_workstations($apiRequest)
            ->getData(true);

        $data = collect($payload['data'] ?? [])->map(function (array $row) {
            return (object) [
                'name' => $row['name'] ?? '-',
                'wg_name' => $row['wgName'] ?? '-',
                'fac_name' => $row['facName'] ?? '-',
                'sleep_time' => $row['sleepTime'] ?? '-',
                'displays_count' => (int) ($row['displaysCount'] ?? 0),
                'last_connected_formatted' => $row['lastConnected'] ?? '-',
                'ok_displays_count' => (int) ($row['okDisplaysCount'] ?? 0),
                'failed_displays_count' => (int) ($row['failedDisplaysCount'] ?? 0),
                'current_issue_count' => (int) ($row['currentIssueCount'] ?? 0),
                'past_issue_count' => (int) ($row['pastIssueCount'] ?? 0),
            ];
        })->values();

        $fileName = $this->buildWorkstationExportFileStem($request) . '.xlsx';


        if($export_type == 'pdf'){
            $fileName = substr($fileName,0,strlen($fileName)-5);
            return $this->exportPdf($fileName, $data, 'reports.workstations_pdf');
        }

        // die(json_encode($data));
        $site=$this->loadSiteSettings();
        return Excel::download(new WorkstationsExport($data, $from, $to, $site), $fileName);
    }

    public function exportAllTasks(Request $request)
    {
        $this->authorizeExportScope($request);

        $from = $request->input('date_from');
        $to = $request->input('date_to');
        $export_type = $request->input('export_type');
        $page = 1;
        $rows = collect();
        do {
            $apiRequest = clone $request;
            $apiRequest->query->set('page', $page++);
            $apiRequest->query->set('limit', 100);
            $payload = app(DashboardController::class)->api_tasks($apiRequest)->getData(true);
            $batch = collect($payload['data'] ?? []);
            $total = (int) ($payload['total'] ?? 0);
            abort_if($total > 10000, 422, 'Narrow the filters to export at most 10,000 tasks.');
            $rows = $rows->concat($batch);
        } while ($batch->isNotEmpty() && $rows->count() < $total);

        $data = $rows->map(function (array $row) {
            return [
                'type' => $row['type'] ?? '-',
                'id' => $row['id'] ?? 0,
                'name' => $row['taskName'] ?? '-',
                'schtype' => $row['scheduleName'] ?? '-',
                'display_model' => $row['displayName'] ?? '-',
                'workstation' => $row['wsName'] ?? '-',
                'workgroup' => $row['wgName'] ?? '-',
                'facility' => $row['facName'] ?? '-',
                'duedate' => $row['dueAt'] ?? '-',
            ];
        })->values();

        $fileName = $this->buildSchedulerExportFileStem($request) . '.xlsx';


        if($export_type == 'pdf')
        {
            $fileName = substr($fileName,0,strlen($fileName)-5);
            return $this->exportPdf($fileName, $data, 'reports.all_tasks_pdf');
        }

        // die(json_encode($data));
        $site=$this->loadSiteSettings();
        return Excel::download(new AllTasksExport($data, $from, $to, $site), $fileName);
    }

    public function exportHistoriesReports(Request $request)
    {
        $this->authorizeExportScope($request);

        $tableColumns = null;
        if ($request->has('history_columns')) {
            $selection = $request->input('history_columns');
            abort_unless(is_string($selection) && strlen($selection) <= 160, 422, 'Invalid history columns.');
            $tableColumns = explode(',', $selection);
            abort_if(count($tableColumns) > 8 || count($tableColumns) !== count(array_unique($tableColumns))
                || !in_array('name', $tableColumns, true)
                || array_diff($tableColumns, array_keys(HistoryTableExport::COLUMNS)), 422, 'Invalid history columns.');
        }

        $from = $request->input('date_from');
        $to = $request->input('date_to');
        $export_type = $request->input('export_type');
        $page = 1;
        $limit = 100;
        $total = null;
        $data = collect();
        $tableData = collect();

        do {
            $apiRequest = clone $request;
            $apiRequest->query->set('page', $page);
            $apiRequest->query->set('limit', $limit);

            $payload = app(DashboardController::class)
                ->api_histories($apiRequest)
                ->getData(true);

            $rows = collect($payload['data'] ?? []);
            $total = $total ?? (int) ($payload['total'] ?? 0);
            abort_if($total > 10000, 422, 'Narrow the filters to export at most 10,000 histories.');

            if ($tableColumns !== null) {
                $tableData = $tableData->concat($rows);
            }

            $data = $data->concat($rows->map(function (array $row) {
                return (object) [
                    'name' => $row['name'] ?? '-',
                    'pattern' => $row['pattern'] ?? '-',
                    'display_name' => $row['displayName'] ?? '-',
                    'ws_name' => $row['wsName'] ?? '-',
                    'wg_name' => $row['wgName'] ?? '-',
                    'fac_name' => $row['facName'] ?? '-',
                    'time_formatted' => $row['time'] ?? '-',
                    'result' => ((string) ($row['result'] ?? '')) === 'passed' ? 'OK' : 'Not OK',
                ];
            }));

            $page++;
        } while ($rows->isNotEmpty() && $data->count() < $total);

        $fileName = $this->buildReportsExportFileStem($request) . '.xlsx';

        if ($tableColumns !== null) {
            $export = new HistoryTableExport($tableData, $tableColumns);
            if ($export_type === 'pdf') {
                return $this->exportPdf(substr($fileName, 0, -5), $data,
                    'reports.histories_reports_pdf', $export->tableReport());
            }

            return Excel::download($export, $fileName);
        }

        if($export_type == 'pdf')
        {
            $fileName = substr($fileName,0,strlen($fileName)-5);
            return $this->exportPdf($fileName, $data, 'reports.histories_reports_pdf');
        }

        // die(json_encode($data));
        $site=$this->loadSiteSettings();
        return Excel::download(new HistoriesReportsExport($data, $from, $to, $site), $fileName);
    }

    public function exportPdf($name, $data, $view, ?array $report = null)
    {
        $report ??= $this->buildTablePdfReport($view, $data);
        $tempDir = storage_path('app/mpdf-temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $html = view('reports.table_pdf', [
            'report' => $report,
            'logoPerfectLum' => $this->embedPublicImage('assets/images/perfectlum-logo.png'),
            'logoQubyx' => $this->embedPublicImage('assets/images/qubyx-black.png'),
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 14,
            'margin_bottom' => 16,
            'margin_header' => 0,
            'margin_footer' => 8,
            'default_font' => 'dejavusans',
            'tempDir' => $tempDir,
        ]);

        $title = $report['title'] ?? $name;
        $mpdf->SetTitle($title);
        $mpdf->SetAuthor('PerfectLum');
        $mpdf->SetDisplayMode('fullwidth');
        $mpdf->SetAutoPageBreak(true, 16);
        $mpdf->showImageErrors = false;
        $mpdf->SetHTMLFooter('
            <div style="border-top:1px solid #d7dee8; padding-top:6px; font-size:9px; color:#667085; letter-spacing:0.12em; text-transform:uppercase;">
                <table width="100%" style="border-collapse:collapse;">
                    <tr>
                        <td style="font-size:9px; color:#667085;">PerfectLum · qubyx.com</td>
                        <td align="right" style="font-size:9px; color:#667085;">Page {PAGENO} of {nbpg}</td>
                    </tr>
                </table>
            </div>
        ');

        $previousErrorReporting = error_reporting();
        $previousDisplayErrors = ini_get('display_errors');
        error_reporting($previousErrorReporting & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        ini_set('display_errors', '0');

        try {
            foreach ($this->chunkPdfHtml($html) as $index => $chunk) {
                $mpdf->WriteHTML($chunk, $index === 0 ? \Mpdf\HTMLParserMode::DEFAULT_MODE : \Mpdf\HTMLParserMode::HTML_BODY);
            }
            $filename = preg_replace('/[^A-Za-z0-9\\-_]+/', '-', $name ?: 'report') . '.pdf';

            return response($mpdf->Output($filename, Destination::STRING_RETURN), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            ]);
        } finally {
            error_reporting($previousErrorReporting);
            ini_set('display_errors', $previousDisplayErrors === false ? '0' : (string) $previousDisplayErrors);
        }
    }

    private function buildTablePdfReport(string $view, $data): array
    {
        $rows = collect($data);

        return match ($view) {
            'reports.displays_pdf' => [
                'eyebrow' => 'Inventory Report',
                'title' => 'All Connected Displays',
                'subtitle' => 'Connected display inventory exported from the current workspace scope.',
                'generatedAt' => now()->format('d M Y H:i'),
                'total' => $rows->count(),
                'columns' => ['Display', 'Workstation', 'Workgroup', 'Facility', 'Last Sync', 'Status'],
                'rows' => $rows->map(fn($display) => [
                    $display->display_name ?? $this->displayName($display),
                    $display->ws_name ?? (optional($display->workstation)->name ?: '-'),
                    $display->wg_name ?? (optional(optional($display->workstation)->workgroup)->name ?: '-'),
                    $display->fac_name ?? (optional(optional(optional($display->workstation)->workgroup)->facility)->name ?: '-'),
                    $display->updated_at_formatted ?? '-',
                    $this->statusCell($this->displayStatusLabel($display)),
                ])->values(),
            ],
            'reports.workgroups_pdf' => [
                'eyebrow' => 'Workspace Report',
                'title' => 'Workgroups',
                'subtitle' => 'Department and workgroup list exported from the current workspace scope.',
                'generatedAt' => now()->format('d M Y H:i'),
                'total' => $rows->count(),
                'columns' => ['Name', 'Address', 'Phone', 'Facility', 'Total Workstations', 'Total Displays', 'Status'],
                'rows' => $rows->map(fn($workgroup) => [
                    $workgroup->name ?? '-',
                    $workgroup->address ?? '-',
                    $workgroup->phone ?? '-',
                    $workgroup->fac_name ?? optional($workgroup->facility)->name ?? '-',
                    $workgroup->workstations_count ?? 0,
                    $workgroup->displays_count ?? 0,
                    $this->statusCell($this->workgroupStatusLabel($workgroup)),
                ])->values(),
            ],
            'reports.workstations_pdf' => [
                'eyebrow' => 'Hardware Report',
                'title' => 'Workstations',
                'subtitle' => 'Client workstation list exported from the current workspace scope.',
                'generatedAt' => now()->format('d M Y H:i'),
                'total' => $rows->count(),
                'columns' => ['Name', 'Workgroup', 'Facility', 'Sleep Time', 'Displays', 'Last Connected'],
                'rows' => $rows->map(fn($workstation) => [
                    $workstation->name ?? '-',
                    $workstation->wg_name ?? optional($workstation->workgroup)->name ?: '-',
                    $workstation->fac_name ?? optional(optional($workstation->workgroup)->facility)->name ?: '-',
                    $workstation->sleep_time ?? '-',
                    $workstation->displays_count ?? (method_exists($workstation, 'displays') ? $workstation->displays()->count() : '-'),
                    $workstation->last_connected_formatted ?? ($workstation->last_connected ?? '-'),
                ])->values(),
            ],
            'reports.display_calibration_pdf' => [
                'eyebrow' => 'Scheduler Report',
                'title' => 'Display Calibration Schedules',
                'subtitle' => 'Calibration tasks exported from the selected display scope.',
                'generatedAt' => now()->format('d M Y H:i'),
                'total' => $rows->count(),
                'columns' => ['Display', 'Workstation', 'Workgroup', 'Facility', 'Task Type', 'Schedule Type', 'Due Date'],
                'rows' => $rows->map(fn($task) => [
                    $task->display_name ?? $this->displayName($task->display),
                    $task->ws_name ?? (optional(optional($task->display)->workstation)->name ?: '-'),
                    $task->wg_name ?? (optional(optional(optional($task->display)->workstation)->workgroup)->name ?: '-'),
                    $task->fac_name ?? (optional(optional(optional(optional($task->display)->workstation)->workgroup)->facility)->name ?: '-'),
                    $task->task_name ?? (optional($task->taskType)->title ?: ($task->type ?? '-')),
                    $task->schedule_name ?? (optional($task->ScheduleType)->title ?: ($task->schtype ?? '-')),
                    $task->due_at_formatted ?? $this->dueDateForTask($task),
                ])->values(),
            ],
            'reports.all_tasks_pdf' => [
                'eyebrow' => 'Scheduler Report',
                'title' => 'All Calibration and QA Schedules',
                'subtitle' => 'Scheduled task list exported from the current workspace scope.',
                'generatedAt' => now()->format('d M Y H:i'),
                'total' => $rows->count(),
                'columns' => ['Display', 'Workstation', 'Workgroup', 'Facility', 'Task Type', 'Schedule Type', 'Due Date'],
                'rows' => $rows->map(fn($task) => [
                    $task['display_model'] ?? '-',
                    $task['workstation'] ?? '-',
                    $task['workgroup'] ?? '-',
                    $task['facility'] ?? '-',
                    $task['name'] ?? '-',
                    $task['schtype'] ?? '-',
                    $this->formatReportDate($task['duedate'] ?? ($task['due_date_sort'] ?? null)),
                ])->values(),
            ],
            'reports.histories_reports_pdf' => [
                'eyebrow' => 'History Report',
                'title' => 'History & Reports',
                'subtitle' => 'Completed calibration and QA history exported from the current workspace scope.',
                'generatedAt' => now()->format('d M Y H:i'),
                'total' => $rows->count(),
                'columns' => ['Task Name', 'Pattern', 'Display', 'Workstation', 'Workgroup', 'Performed Date/Time', 'Result'],
                'rows' => $rows->map(fn($history) => [
                    $history->name ?? '-',
                    $history->pattern ?? '-',
                    $history->display_name ?? '-',
                    $history->ws_name ?? '-',
                    $history->wg_name ?? '-',
                    $history->time_formatted ?? '-',
                    $this->statusCell($history->result ?? '-'),
                ])->values(),
            ],
            default => [
                'eyebrow' => 'PerfectLum Report',
                'title' => 'Report',
                'subtitle' => 'Exported workspace report.',
                'generatedAt' => now()->format('d M Y H:i'),
                'total' => $rows->count(),
                'columns' => ['Name'],
                'rows' => $rows->map(fn($row) => [$this->plainValue($row->name ?? '-')])->values(),
            ],
        };
    }

    private function chunkPdfHtml(string $html, int $maxLength = 200000): array
    {
        if (strlen($html) <= $maxLength) {
            return [$html];
        }

        $chunks = [];
        $offset = 0;
        $length = strlen($html);

        while ($offset < $length) {
            $remainingLength = $length - $offset;
            if ($remainingLength <= $maxLength) {
                $chunks[] = substr($html, $offset);
                break;
            }

            $slice = substr($html, $offset, $maxLength);
            $splitAt = max(
                (int) strrpos($slice, '</tr>'),
                (int) strrpos($slice, '<tr'),
                (int) strrpos($slice, "\n")
            );

            if ($splitAt <= 0) {
                $splitAt = $maxLength;
            }

            $chunks[] = substr($html, $offset, $splitAt);
            $offset += $splitAt;
        }

        return array_values(array_filter($chunks, static fn ($chunk) => $chunk !== ''));
    }

    private function displayName($display): string
    {
        if (!$display) {
            return '-';
        }

        $manufacturer = trim((string) ($display->manufacturer ?? $this->preferenceValue($display, 'Manufacturer', '')));
        $model = trim((string) ($display->model ?? $this->preferenceValue($display, 'Model', '')));
        $serial = trim((string) ($display->serial ?? $this->preferenceValue($display, 'SerialNumber', '')));
        $name = trim($manufacturer . ' ' . $model);

        return trim($name . ($serial !== '' ? ' (' . $serial . ')' : '')) ?: '-';
    }

    private function preferenceValue($model, string $key, string $fallback = '-'): string
    {
        if ($model && method_exists($model, 'preference')) {
            $value = trim((string) $model->preference($key));
            return $value !== '' ? $value : $fallback;
        }

        return $fallback;
    }

    private function statusCell(string $value): array
    {
        $normalized = strtolower($value);
        $tone = str_contains($normalized, 'not ok') || str_contains($normalized, 'fail') || str_contains($normalized, 'cancel')
            ? 'danger'
            : (str_contains($normalized, 'past issue') || str_contains($normalized, 'warning') || str_contains($normalized, 'skipped')
                ? 'warning'
                : (str_contains($normalized, 'ok') ? 'success' : 'neutral'));

        return ['value' => $value, 'tone' => $tone];
    }

    private function workgroupStatusLabel(object $workgroup): string
    {
        $labels = [];

        if ((int) ($workgroup->current_issue_count ?? 0) > 0) {
            $labels[] = 'Not OK';
        }

        if ((int) ($workgroup->past_issue_count ?? 0) > 0) {
            $labels[] = 'Past Issue';
        }

        if (!empty($labels)) {
            return implode(', ', $labels);
        }

        $displaysCount = (int) ($workgroup->displays_count ?? 0);
        $okDisplaysCount = (int) ($workgroup->ok_displays_count ?? 0);

        if ($displaysCount > 0 && $okDisplaysCount === $displaysCount) {
            return 'OK';
        }

        return 'Unknown';
    }

    private function buildWorkgroupExportFileStem(Request $request): string
    {
        $userId = $request->session()->get('id');
        $userRole = (string) $request->session()->get('role');
        $user = $userId ? \App\Models\User::find($userId) : null;

        $requestedFacilityId = $request->input('facility_id');
        $effectiveFacilityId = $userRole === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? (int) $requestedFacilityId : null)
            : (int) ($user->facility_id ?? 0);

        $facilityLabel = 'all-facilities';
        if ($effectiveFacilityId > 0) {
            $facility = \App\Models\Facility::find($effectiveFacilityId);
            $facilityLabel = $this->exportSlug($facility->name ?? '', 'facility');
        }

        $statusLabel = match ((string) $request->input('type', '')) {
            'ok' => 'ok-status',
            'failed' => 'not-ok-status',
            'past_issue' => 'past-issue-status',
            default => 'all-status',
        };

        return sprintf(
            'workgroup_%s_%s_%s',
            $facilityLabel,
            $statusLabel,
            now()->format('d-m-Y-H-i')
        );
    }

    private function buildWorkstationExportFileStem(Request $request): string
    {
        $userId = $request->session()->get('id');
        $userRole = (string) $request->session()->get('role');
        $user = $userId ? \App\Models\User::find($userId) : null;

        $requestedFacilityId = $request->input('facility_id');
        $effectiveFacilityId = $userRole === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? (int) $requestedFacilityId : null)
            : (int) ($user->facility_id ?? 0);

        $facilityLabel = 'all-facilities';
        if ($effectiveFacilityId > 0) {
            $facility = \App\Models\Facility::find($effectiveFacilityId);
            $facilityLabel = $this->exportSlug($facility->name ?? '', 'facility');
        }

        $segments = ['workstation', $facilityLabel];

        $workgroupId = (int) $request->input('workgroup_id', 0);
        if ($workgroupId > 0) {
            $workgroup = \App\Models\Workgroup::find($workgroupId);
            $segments[] = $this->exportSlug($workgroup->name ?? '', 'workgroup');
        }

        $segments[] = match ((string) $request->input('type', '')) {
            'ok' => 'ok-status',
            'failed' => 'not-ok-status',
            'past_issue' => 'past-issue-status',
            default => 'all-status',
        };

        $segments[] = now()->format('d-m-Y-H-i');

        return implode('_', $segments);
    }

    private function buildDisplayExportFileStem(Request $request): string
    {
        $userId = $request->session()->get('id');
        $userRole = (string) $request->session()->get('role');
        $user = $userId ? \App\Models\User::find($userId) : null;

        $requestedFacilityId = $request->input('facility_id');
        $effectiveFacilityId = $userRole === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? (int) $requestedFacilityId : null)
            : (int) ($user->facility_id ?? 0);

        $segments = ['displays'];

        $facilityLabel = 'all-facilities';
        if ($effectiveFacilityId > 0) {
            $facility = \App\Models\Facility::find($effectiveFacilityId);
            $facilityLabel = $this->exportSlug($facility->name ?? '', 'facility');
        }
        $segments[] = $facilityLabel;

        $workgroupId = (int) $request->input('workgroup_id', 0);
        if ($workgroupId > 0) {
            $workgroup = \App\Models\Workgroup::find($workgroupId);
            $segments[] = $this->exportSlug($workgroup->name ?? '', 'workgroup');
        }

        $workstationId = (int) $request->input('workstation_id', 0);
        if ($workstationId > 0) {
            $workstation = \App\Models\Workstation::find($workstationId);
            $segments[] = $this->exportSlug($workstation->name ?? '', 'workstation');
        }

        $segments[] = match ((string) $request->input('type', '')) {
            'ok' => 'ok-status',
            'failed' => 'not-ok-status',
            'past_issue' => 'past-issue-status',
            default => 'all-status',
        };

        $segments[] = now()->format('d-m-Y-H-i');

        return implode('_', $segments);
    }

    private function buildSchedulerExportFileStem(Request $request): string
    {
        $segments = ['Scheduler'];

        $dueScope = (string) $request->input('due_scope', '');
        $segments[] = $dueScope === 'due' ? 'due' : 'all';

        $taskType = trim((string) $request->input('task_type', ''));
        $segments[] = $taskType !== '' ? $this->exportSlug($taskType, 'task-type') : 'all-task-types';

        $segments[] = now()->format('d-m-Y-H-i');

        return implode('_', $segments);
    }

    private function buildCalibrationExportFileStem(Request $request): string
    {
        $segments = ['Calibration'];
        $segments[] = ((string) $request->input('due_scope', '')) === 'due' ? 'due' : 'all';
        $segments[] = now()->format('d-m-Y-H-i');

        return implode('_', $segments);
    }

    private function buildReportsExportFileStem(Request $request): string
    {
        $userId = $request->session()->get('id');
        $userRole = (string) $request->session()->get('role');
        $user = $userId ? \App\Models\User::find($userId) : null;

        $requestedFacilityId = $request->input('facility_id');
        $effectiveFacilityId = $userRole === 'super'
            ? ($requestedFacilityId !== null && $requestedFacilityId !== '' ? (int) $requestedFacilityId : null)
            : (int) ($user->facility_id ?? 0);

        $segments = ['Reports'];

        $facilityLabel = 'all-facilities';
        if ($effectiveFacilityId > 0) {
            $facility = \App\Models\Facility::find($effectiveFacilityId);
            $facilityLabel = $this->exportSlug($facility->name ?? '', 'facility');
        }
        $segments[] = $facilityLabel;

        $workgroupId = (int) $request->input('workgroup_id', 0);
        if ($workgroupId > 0) {
            $workgroup = \App\Models\Workgroup::find($workgroupId);
            $segments[] = $this->exportSlug($workgroup->name ?? '', 'workgroup');
        }

        $workstationId = (int) $request->input('workstation_id', 0);
        if ($workstationId > 0) {
            $workstation = \App\Models\Workstation::find($workstationId);
            $segments[] = $this->exportSlug($workstation->name ?? '', 'workstation');
        }

        $displayId = (int) $request->input('display_id', 0);
        $displayIds = collect(explode(',', (string) $request->input('display_ids', '')))
            ->filter(fn ($value) => trim((string) $value) !== '')
            ->map(fn ($value) => (int) $value)
            ->filter(fn (int $value) => $value > 0)
            ->values();

        if ($displayId > 0) {
            $display = \App\Models\Display::find($displayId);
            $segments[] = $this->exportSlug($this->displayName($display), 'display');
        } elseif ($displayIds->count() === 1) {
            $display = \App\Models\Display::find((int) $displayIds->first());
            $segments[] = $this->exportSlug($this->displayName($display), 'display');
        } elseif ($displayIds->count() > 1) {
            $segments[] = 'selected-displays';
        }

        $segments[] = now()->format('d-m-Y-H-i');

        return implode('_', $segments);
    }

    private function displayStatusLabel(object $display): string
    {
        if (!empty($display->excluded)) return __('Excluded');
        $labels = [];

        if ((int) ($display->status ?? 0) !== 1) {
            $labels[] = 'Not OK';
        }

        if (!empty($display->has_past_issue)) {
            $labels[] = 'Past Issue';
        }

        if (!empty($labels)) {
            return implode(', ', $labels);
        }

        if ((int) ($display->status ?? 0) === 1) {
            return 'OK';
        }

        return 'Unknown';
    }

    private function exportSlug(?string $value, string $fallback): string
    {
        $slug = Str::of((string) $value)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '-')
            ->trim('-');

        return $slug->isNotEmpty() ? (string) $slug : $fallback;
    }

    private function dueDateForTask($task): string
    {
        if (!$task || empty($task->nextrun) || (int) $task->nextrun <= 0) {
            return 'Never';
        }

        $timezone = optional(optional(optional(optional($task->display)->workstation)->workgroup)->facility)->timezone
            ?: config('app.timezone', 'UTC');

        return Carbon::createFromTimestamp((int) $task->nextrun, $timezone)->format('d M Y H:i');
    }

    private function formatHistoryTime($history): string
    {
        if (!$history || empty($history->time)) {
            return '-';
        }

        $timezone = optional(optional(optional(optional($history->display)->workstation)->workgroup)->facility)->timezone
            ?: config('app.timezone', 'UTC');

        return Carbon::createFromTimestampUTC((int) $history->time)->setTimezone($timezone)->format('d M Y H:i');
    }

    private function formatReportDate($value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('d M Y H:i');
        }

        $value = trim((string) $value);
        if ($value === '' || $value === '0') {
            return '-';
        }

        if (is_numeric($value)) {
            return Carbon::createFromTimestamp((int) $value)->format('d M Y H:i');
        }

        try {
            return Carbon::parse($value)->format('d M Y H:i');
        } catch (\Throwable $e) {
            return $value;
        }
    }

    private function plainValue($value): string
    {
        if (is_array($value)) {
            $value = $value['value'] ?? '';
        }

        return trim(strip_tags((string) $value)) ?: '-';
    }

    private function embedPublicImage(string $relativePath): string
    {
        $fullPath = public_path($relativePath);
        if (!is_file($fullPath)) {
            return '';
        }

        $extension = strtolower((string) pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'svg' => 'image/svg+xml',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullPath));
    }
}
