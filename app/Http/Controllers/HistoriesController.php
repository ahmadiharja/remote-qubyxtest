<?php

namespace App\Http\Controllers;
use App\Support\ViewerClock;
use App\Services\PerfectLumCalendarClock;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\ScopeSelection;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use App\Services\Reports\HistoryReportOptions;
use App\Services\Reports\HistoryReportDocument;

class HistoriesController extends Controller
{
    public function filterOptions(Request $request)
    {
        $user = \App\Models\User::find($request->session()->get('id'));
        if (!$user) return response()->json(['message' => 'Unauthenticated'], 401);

        $facilityId = $request->session()->get('role') === 'super' ? null : (int) $user->facility_id;
        if ($request->session()->get('role') !== 'super' && !$facilityId) {
            return response()->json(['facilities' => [], 'workgroups' => [], 'workstations' => [], 'displays' => []]);
        }
        $facilities = DB::table('facilities')->whereNull('deleted_at')
            ->when($facilityId, fn ($query) => $query->where('id', $facilityId))
            ->orderBy('name')->get(['id', 'name']);
        $workgroups = DB::table('workgroups')->whereNull('deleted_at')
            ->when($facilityId, fn ($query) => $query->where('facility_id', $facilityId))
            ->orderBy('name')->get(['id', 'name', 'facility_id']);
        $workstations = DB::table('workstations')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->whereNull('workstations.deleted_at')->whereNull('workgroups.deleted_at')
            ->when($facilityId, fn ($query) => $query->where('workgroups.facility_id', $facilityId))
            ->orderBy('workstations.name')->get(['workstations.id', 'workstations.name', 'workstations.workgroup_id']);
        $displays = DB::table('displays')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->whereNull('displays.deleted_at')->whereNull('workstations.deleted_at')->whereNull('workgroups.deleted_at')
            ->when($facilityId, fn ($query) => $query->where('workgroups.facility_id', $facilityId))
            ->orderBy('displays.manufacturer')->orderBy('displays.model')->orderBy('displays.serial')
            ->get(['displays.id', 'displays.manufacturer', 'displays.model', 'displays.serial', 'displays.workstation_id']);

        return response()->json(compact('facilities', 'workgroups', 'workstations', 'displays'));
    }

    private function resolveHistoryTaskTypeKey(\App\Models\History $history): ?string
    {
        $name = mb_strtolower(trim((string) ($history->name ?? '')));
        $regulation = mb_strtolower(trim((string) ($history->regulation ?? '')));

        $candidates = array_values(array_filter([$name, $regulation]));
        foreach ($candidates as $value) {
            if (str_contains($value, 'tg18-qc qa test')) return 'tqq';
            if (str_contains($value, 'display test pattern')) return 'dtp';
            if (str_contains($value, 'mqsa')) return 'mmi';
            if (str_contains($value, 'everlight')) return 'ela';
            if (str_contains($value, 'full black')) return 'fbs';
            if (str_contains($value, 'smpte us rad')) return 'sur';
            if ($value === 'smpte') return 'dtp';
            if (str_contains($value, 'calibration conformance') || str_contains($value, 'display conformance')) return 'con';
            if (str_contains($value, 'luminance calibration')) return 'awl';
            if (str_contains($value, 'luminance conformance')) return 'vwl';
            if (str_contains($value, 'create icc')) return 'icc';
            if (str_contains($value, 'calibration')) return 'cal';
        }

        return null;
    }

    public function histories(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        foreach (['facility_id', 'workgroup_id', 'workstation_id', 'display_id'] as $key) {
            abort_if($request->filled($key) && !is_scalar($request->input($key)), 404);
        }
        $location = ScopeSelection::fromRequest($request, $scope);
        $displayId = $request->filled('display_id')
            ? $scope->requireDisplay($request->input('display_id'), $location['facility_id'], $location['workgroup_id'], $location['workstation_id'])->id
            : null;

        // A single most-specific node scopes both the results and their exports.
        // The location filter combines separate nodes with OR, not AND.
        $nodes = [];
        if (!$displayId) {
            foreach (['workstation', 'workgroup', 'facility'] as $kind) {
                if ($request->filled($kind.'_id')) {
                    $nodes[] = $kind.':'.$location[$kind.'_id'];
                    break;
                }
            }
        }
        return view('histories.index', [
            'title' => 'History & Reports',
            'initialDisplayId' => $displayId,
            'initialLocationNodes' => $nodes,
            'initialExport' => in_array($request->query('export'), ['pdf', 'excel'], true) ? $request->query('export') : null,
        ]);
    }
    
    public function view_histories(Request $request, $id)
    {
        $item = $this->resolveAuthorizedHistory($request, $id);
        $item = PerfectLumCalendarClock::forRequest($request)->directReport($item);
        $graph = $request->input('graph');
        if ($graph) {
            $graph = json_decode($graph, true);
        } else {
            $graph = [];
        }
        return view('histories.view', ['title'=>'History Information'])->with('item', $item);
    }

    public function api_history_modal(Request $request, $id)
    {
        $history = $this->resolveAuthorizedHistory($request, $id);
        return response()->json($this->buildHistoryPayload($history));
    }

    
public function print_preview(Request $request, $id)
    {
        $history = $this->resolveAuthorizedHistory($request, $id);
        abort_if((int) $request->server('CONTENT_LENGTH') > 6291456, 413);
        $options = HistoryReportOptions::fromInput($request->all());
        if ($request->query('format') === 'html' && !$request->boolean('download')) {
            $payload = $this->printablePayload($this->buildHistoryPayload($history), $options);
            return response()->view($options['template'] === 'template2' ? 'histories.print_preview_panels' : $this->historyReportTemplate($payload), [
                ...$this->historyReportViewData($payload),
                'reportOptions' => $options,
                'reportDocument' => app(HistoryReportDocument::class)->build($payload, $options),
                'browserPreview' => true,
                'downloadUrl' => $request->fullUrlWithQuery(['download' => 1]),
            ], 200, ['Cache-Control' => 'private, no-store']);
        }

        $request->validate(['charts' => ['sometimes', 'array', 'max:32'], 'charts.*' => ['string', 'max:1048576']]);
        $report = $this->generatePrintableHistoryPdfPackage($history, $options, $request->input('charts', []));

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($report['bytes'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $report['filename'] . '"',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }

    public function generatePrintableHistoryPdfPackage(\App\Models\History $history, ?array $options = null, array $chartInput = []): array
    {
        // Background/email callers retain the original report unless options are supplied.
        $options ??= HistoryReportOptions::defaults('template1');
        $payload = $this->printablePayload($this->buildHistoryPayload($history), $options);
        $chartImages = app(\App\Services\Reports\HistoryReportChartImages::class)->validate($chartInput, $payload);
        $tempDir = storage_path('app/mpdf-temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $modern = $options['template'] === 'template2';
        $html = view($modern ? 'histories.print_preview_panels' : $this->historyReportTemplate($payload), [
            ...$this->historyReportViewData($payload),
            'reportOptions' => $options,
            'reportDocument' => app(HistoryReportDocument::class)->build($payload, $options, $chartImages),
        ])->render();

        $fontDefaults = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $fontData = (new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'];
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $options['paper'],
            'orientation' => $options['orientation'] === 'landscape' ? 'L' : 'P',
            'margin_left' => $modern ? 0 : 14,
            'margin_right' => $modern ? 0 : 14,
            'margin_top' => $modern ? 0 : 16,
            'margin_bottom' => $modern ? 0 : 16,
            'margin_header' => 0,
            'margin_footer' => 8,
            'default_font' => $modern ? 'interreport' : 'dejavusans',
            'fontDir' => array_merge($fontDefaults['fontDir'], [resource_path('fonts/report')]),
            'fontdata' => $fontData + ['interreport' => ['R' => 'Inter-Regular.ttf', 'B' => 'Inter-Bold.ttf']],
            'tempDir' => $tempDir,
        ]);
        $mpdf->SetTitle($payload['name'] . ' Report');
        $mpdf->SetAuthor('PerfectLum');
        $mpdf->SetDisplayMode('fullwidth');
        $mpdf->SetAutoPageBreak(true, 16);
        $mpdf->showImageErrors = false;
        if (!$modern) $mpdf->SetHTMLFooter('
            <div style="border-top:1px solid #d7dee8; padding-top:6px; font-size:9px; color:#667085;">
                <table width="100%" style="border-collapse:collapse;">
                    <tr>
                        <td style="font-size:9px; color:#667085;">www.qubyx.com | QUBYX Software Technologies LLC</td>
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
            if ($modern) {
                app(\App\Services\Reports\HistoryReportPdf::class)->write($mpdf, $payload,
                    app(HistoryReportDocument::class)->build($payload, $options, $chartImages), $options,
                    $this->historyReportViewData($payload), $html);
            } else {
                $mpdf->WriteHTML($html);
            }

            $filename = $this->buildHistoryReportFilename($payload);

            return [
                'payload' => $payload,
                'filename' => $filename,
                'bytes' => $mpdf->Output($filename, Destination::STRING_RETURN),
            ];
        } finally {
            error_reporting($previousErrorReporting);
            ini_set('display_errors', $previousDisplayErrors === false ? '0' : (string) $previousDisplayErrors);
        }
    }

    private function printablePayload(array $payload, array $options): array
    {
        $enabled = array_flip($options['sections']);
        $payload['sections'] = collect($payload['sections'])->map(function ($section) use ($enabled) {
            foreach (['graphs' => 'charts', 'scores' => 'measurements', 'questions' => 'questions'] as $key => $option) {
                if (!isset($enabled[$option])) $section[$key] = [];
            }
            if (!isset($enabled['comments'])) $section['comment'] = '';
            return $section;
        })->all();
        if (!isset($enabled['questions'])) $payload['summaryRows'] = [];
        return $payload;
    }

    private function historyReportTemplate(array $payload): string
    {
        return $this->useCalibrationHistoryTemplate($payload)
            ? 'histories.print_preview_calibration'
            : 'histories.print_preview_task';
    }

    private function historyReportViewData(array $payload): array
    {
        return [
            'title' => 'History Print Preview',
            'historyReport' => $payload,
            'logoPerfectLum' => $this->embedPublicImage('assets/images/perfectlum-logo.png'),
            'logoQubyx' => $this->embedPublicImage('assets/images/qubyx-black.png'),
        ];
    }

    private function buildHistoryReportFilename(array $payload): string
    {
        $taskName = trim((string) ($payload['name'] ?? 'report'));
        $safeTaskName = preg_replace('/[^A-Za-z0-9]+/', '_', $taskName !== '' ? $taskName : 'report');
        $safeTaskName = trim((string) $safeTaskName, '_');

        $performedDate = null;
        $performedAt = trim((string) ($payload['performedAt'] ?? ''));

        if ($performedAt !== '') {
            try {
                $performedDate = \Carbon\Carbon::createFromFormat('d/m/Y H:i', $performedAt);
            } catch (\Throwable $exception) {
                $performedDate = null;
            }
        }

        if (!$performedDate && !empty($payload['performedAtTs'])) {
            $performedDate = \Carbon\Carbon::createFromTimestampUTC((int) $payload['performedAtTs']);
        }

        $dateLabel = ($performedDate ?: now())->format('d-M-Y');

        return ($safeTaskName !== '' ? $safeTaskName : 'report') . '_' . $dateLabel . '.pdf';
    }

    private function resolveAuthorizedHistory(Request $request, $id)
    {
        $userId = $request->session()->get('id');
        $user = \App\Models\User::find($userId);
        $userRole = $request->session()->get('role');

        $history = \App\Models\History::with('display.workstation.workgroup.facility', 'syncResolution.display')->findOrFail($id);
        $facility = optional(optional(optional($history->display)->workstation)->workgroup)->facility;

        if ($userRole !== 'super' && (!$user || !$facility || (int) $facility->id !== (int) $user->facility_id)) {
            abort(404);
        }

        return $history;
    }

    private function buildHistoryPayload(\App\Models\History $history)
    {
        $display = $history->display;
        $workstation = optional($display)->workstation;
        $workgroup = optional($workstation)->workgroup;
        $facility = optional($workgroup)->facility;
        $syncResolution = $history->syncResolution;
        $taskTypeKey = $this->resolveHistoryTaskTypeKey($history);
        $timezone = ViewerClock::timezone(optional($facility)->timezone ?: 'UTC');
        $performedAt = ViewerClock::historyAt($history, optional($facility)->timezone ?: 'UTC');
        $printedAt = now()->setTimezone($timezone);

        $displayPreference = function (string $name, string $fallback = '-') use ($display) {
            $value = trim((string) optional($display)->preference($name));
            return $value !== '' ? $value : $fallback;
        };

        $workstationPreference = function (string $name, string $fallback = '-') use ($workstation) {
            $value = trim((string) optional($workstation)->preference($name));
            return $value !== '' ? $value : $fallback;
        };

        $softwareVersion = trim((string) optional($workstation)->client_version);
        if ($softwareVersion === '') {
            $appName = trim((string) $workstationPreference('appname', 'PerfectLum'));
            $appVersion = trim((string) $workstationPreference('appversion', ''));
            $softwareVersion = trim($appName . ($appVersion !== '' ? ' ' . $appVersion : ''));
        }

        $displayCategory = $displayPreference('display_type', '-');
        if ($displayCategory === '-') {
            $displayCategory = $displayPreference('TypeOfDisplay', '-');
        }

        $videoAdapter = collect([
            $displayPreference('VideoAdapter', ''),
            $displayPreference('VideoAdapterName', ''),
            $displayPreference('GraphicsAdapter', ''),
            $displayPreference('Graphics', ''),
            $displayPreference('GPU', ''),
            $workstationPreference('VideoAdapter', ''),
            $workstationPreference('VideoAdapterName', ''),
            $workstationPreference('GraphicsAdapter', ''),
            $workstationPreference('Graphics', ''),
            $workstationPreference('GPU', ''),
            $workstationPreference('AdapterName', ''),
        ])->first(function ($value) {
            return trim((string) $value) !== '';
        }) ?: '-';

        $siteAddress = collect([$workstationPreference('ResponsiblePersonCity', ''), $workstationPreference('ResponsiblePersonAddress', '')])->map(fn ($v) => trim((string) $v))->filter()->implode(', ') ?: '-';

        $reportFactsLeft = collect([
            ['label' => 'Facility', 'value' => optional($facility)->name ?: '-'],
            ['label' => 'Department', 'value' => $workstationPreference('Department', '-')],
            ['label' => 'Room', 'value' => $workstationPreference('Room', '-')],
            ['label' => 'Workstation Name', 'value' => optional($workstation)->name ?: '-'],
            ['label' => 'Responsible Person Name', 'value' => $workstationPreference('ResponsiblePersonName', '-')],
            ['label' => 'Address', 'value' => $siteAddress],
            ['label' => 'Email', 'value' => $workstationPreference('ActivationEmailAddress', '-')],
            ['label' => 'Phone Number', 'value' => $workstationPreference('ResponsiblePersonPhoneNumber', '-')],
        ])->values();

        $reportFactsRight = collect([
            ['label' => 'Manufacturer', 'value' => $displayPreference('Manufacturer', optional($display)->manufacturer ?: '-')],
            ['label' => 'Model', 'value' => $displayPreference('Model', optional($display)->model ?: '-')],
            ['label' => 'Display Technology', 'value' => $displayPreference('DisplayTechnology', '-')],
            ['label' => 'Type Of Display', 'value' => $displayPreference('TypeOfDisplay', optional($display)->type_of_display ?: '-')],
            ['label' => 'Serial Number', 'value' => $displayPreference('SerialNumber', optional($display)->serial ?: '-')],
            ['label' => 'Display Category', 'value' => $displayCategory],
            ['label' => 'Display Inventory Number', 'value' => $displayPreference('InventoryNumber', $displayPreference('Inventarnummer', '-'))],
            ['label' => 'Video Adapter', 'value' => $videoAdapter],
        ])->values();

        $reportFactsFooter = collect([
            ['label' => 'Date of test', 'value' => $performedAt->format('d/m/Y H:i')],
            ['label' => 'Date of print', 'value' => $printedAt->format('d/m/Y H:i')],
            ['label' => 'Test Image Source', 'value' => 'PerfectLum'],
            ['label' => 'Software Version', 'value' => $softwareVersion !== '' ? $softwareVersion : 'PerfectLum'],
        ])->values();

        $header = collect($history->header)->filter(function ($value) {
            return trim((string) $value) !== '';
        })->map(function ($value, $key) {
            return [
                'label' => $key === 'Serial Number' ? 'Display Serial Number' : $key,
                'value' => $value ?: '-',
            ];
        })->values();

        $sections = collect($history->steps)->map(function ($step, $stepIndex) use ($history) {
            $scores = collect($step['scores'] ?? [])->map(function ($score) {
                $rawAnswer = $score['answer'] ?? null;
                $answer = is_numeric((string) $rawAnswer) ? (int) $rawAnswer : null;

                $name = $this->normalizeGraphText((string) ($score['name'] ?? '-'));
                $value = fn (string $field) => \App\Support\ReportScore::withUnit(
                    $name, $this->normalizeGraphText((string) ($score[$field] ?? '-'))
                );

                return [
                    'name' => $name,
                    'limit' => $value('limit'),
                    'measured' => $value('measured'),
                    'statusLabel' => $answer === 1 ? 'PASSED' : ($answer === 0 ? 'FAILED' : '-'),
                    'statusTone' => $answer === 1 ? 'success' : ($answer === 0 ? 'danger' : 'neutral'),
                ];
            })->values();

            $questions = collect($step['questions'] ?? [])->map(function ($question) {
                $answer = (string) ($question['answer'] ?? '');
                $reverse = strtolower((string) ($question['reverse'] ?? ''));
                $tone = 'neutral';
                $statusLabel = '-';

                if ($answer !== '') {
                    $answerLower = strtolower($answer);
                    $isReverseQuestion = in_array($reverse, ['yes', '1', 'true'], true);
                    $isOk = (($isReverseQuestion && $answerLower === 'no') || (!$isReverseQuestion && $answerLower === 'yes'));
                    $tone = $isOk
                        ? 'success'
                        : 'danger';
                    $statusLabel = $isOk ? 'PASSED' : 'FAILED';
                }

                return [
                    'text' => $this->normalizeGraphText((string) ($question['text'] ?? '-')),
                    'answer' => $answer ?: '-',
                    'statusLabel' => $statusLabel,
                    'tone' => $tone,
                ];
            })->values();

            $graphs = collect($step['graphs'] ?? [])->map(function ($graph, $graphIndex) use ($history, $stepIndex) {
                $type = $graph['type'] ?? 'image';
                $lines = collect($graph['lines'] ?? [])->map(function ($line) {
                    return [
                        'name' => $line['name'] ?? '',
                        'color' => $line['color'] ?? '#0ea5e9',
                        'type' => $line['type'] ?? 'line',
                        // Missing readings must not appear as measured zeros.
                        'points' => collect($line['points'] ?? [])
                            ->filter(fn ($point) => is_numeric($point['x'] ?? null) && is_finite((float) $point['x'])
                                && is_numeric($point['y'] ?? null) && is_finite((float) $point['y']))
                            ->map(fn ($point) => ['x' => (float) $point['x'], 'y' => (float) $point['y']])
                            ->values(),
                    ];
                })->values();

                $normalizedGraph = [
                    'name' => $this->normalizeGraphText((string) ($graph['name'] ?? ('Graph ' . ($graphIndex + 1)))),
                    'type' => $type,
                    'url' => $type === 'spect'
                        ? url("/graph/spect/{$history->id}/{$stepIndex}/{$graphIndex}")
                        : null,
                    'chart' => in_array($type, ['line', 'hist', 'chhist'], true) && $lines->isNotEmpty(),
                    'lines' => $lines,
                    'horizontals' => collect($graph['horizontals'] ?? [])
                        ->filter(fn ($horizontal) => is_numeric($horizontal['level'] ?? null) && is_finite((float) $horizontal['level']))
                        ->map(fn ($horizontal) => [
                            'color' => $horizontal['color'] ?? '#ef4444',
                            'level' => (float) $horizontal['level'],
                        ])->values(),
                    'xMin' => $lines->flatMap(fn($line) => $line['points'])->min('x') ?? 0,
                    'xMax' => $lines->flatMap(fn($line) => $line['points'])->max('x') ?? 100,
                    'yMin' => isset($graph['ymin']) ? (float) $graph['ymin'] : ($lines->flatMap(fn($line) => $line['points'])->min('y') ?? 0),
                    'yMax' => isset($graph['ymax']) ? (float) $graph['ymax'] : ($lines->flatMap(fn($line) => $line['points'])->max('y') ?? 100),
                ];

                $normalizedGraph['svg'] = $type === 'spect' || !$lines->contains(fn ($line) => $line['points']->isNotEmpty())
                    ? null : $this->renderHistoryGraphSvg($normalizedGraph);

                return $normalizedGraph;
            })->values();

            $comment = $this->normalizeGraphText((string) ($step['comment'] ?? ''));

            if ($scores->isEmpty() && $questions->isEmpty() && $graphs->isEmpty() && $comment === '') {
                return null;
            }

            return [
                'name' => $this->normalizeGraphText((string) ($step['name'] ?? ('Step ' . ($stepIndex + 1)))),
                'scores' => $scores,
                'questions' => $questions,
                'comment' => $comment,
                'graphs' => $graphs,
            ];
        })->filter()->values();

        $summaryRows = $sections->flatMap(function ($section) {
            return collect($section['questions'] ?? [])->map(function ($question) use ($section) {
                return [
                    'section' => $section['name'] ?? '-',
                    'question' => $question['text'] ?? '-',
                    'answer' => $question['statusLabel'] ?? '-',
                    'tone' => $question['tone'] ?? 'neutral',
                ];
            });
        })->values();

        return [
            'id' => $history->id,
            'name' => $history->name,
            'performedAtTs' => $performedAt->timestamp,
            'performedAtIso' => $performedAt->toIso8601String(),
            'timezone' => $timezone,
            'displayTimezone' => $timezone,
            'performedAt' => $performedAt->format('d/m/Y H:i'),
            'resultLabel' => match ((int) $history->result) {
                2 => 'Passed',
                3 => 'Failed',
                default => $history->result_desc ?? 'Unknown',
            },
            'resultTone' => match ((int) $history->result) {
                2 => 'success',
                3 => 'danger',
                4, 5 => 'warning',
                default => 'neutral',
            },
            'display' => [
                'id' => optional($display)->id,
                'facility' => optional($facility)->name ?? '-',
                'workgroup' => optional($workgroup)->name ?? '-',
                'workstation' => optional($workstation)->name ?? '-',
                'display' => optional($display)->treetext ?? '-',
            ],
            'reschedule' => [
                'taskTypeKey' => $taskTypeKey,
                'displayId' => optional($display)->id,
                'facilityId' => optional($facility)->id,
                'workgroupId' => optional($workgroup)->id,
                'workstationId' => optional($workstation)->id,
                'startDate' => $performedAt->format('Y-m-d'),
                'startTime' => $performedAt->format('H:i'),
                'dayOfMonth' => max(1, (int) $performedAt->format('j')),
                'monthNumber' => max(1, (int) $performedAt->format('n')),
                'dayOfWeek' => max(1, (int) $performedAt->isoWeekday()),
            ],
            'header' => $header->values(),
            'sections' => $sections,
            'summaryRows' => $summaryRows,
            'reportFactsLeft' => $reportFactsLeft,
            'reportFactsRight' => $reportFactsRight,
            'reportFactsFooter' => $reportFactsFooter,
            'printedAt' => $printedAt->format('d/m/Y H:i'),
            'softwareVersion' => $softwareVersion !== '' ? $softwareVersion : 'PerfectLum',
            'printUrl' => url('histories/' . $history->id . '/preview') . '?template=template2',
            'syncResolution' => $syncResolution ? [
                'method' => $syncResolution->method,
                'confidence' => $syncResolution->confidence,
                'notes' => $syncResolution->notes,
                'requestedClientId' => $syncResolution->requested_client_id,
                'resolvedDisplay' => optional($syncResolution->display)->treetext ?: optional($display)->treetext ?: '-',
                'context' => $syncResolution->context ?? [],
            ] : null,
        ];
    }

    private function useCalibrationHistoryTemplate(array $payload): bool
    {
        $taskTypeKey = (string) data_get($payload, 'reschedule.taskTypeKey', '');
        if (in_array($taskTypeKey, ['cal', 'con', 'awl', 'vwl', 'icc'], true)) {
            return true;
        }

        $name = mb_strtolower(trim((string) ($payload['name'] ?? '')));
        if ($name !== '' && str_contains($name, 'calibration')) {
            return true;
        }

        $sections = collect($payload['sections'] ?? []);
        return $sections->contains(function ($section) {
            $sectionName = trim(html_entity_decode(strip_tags((string) ($section['name'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            return strcasecmp($sectionName, 'Target & Results') === 0;
        });
    }

    private function renderHistoryGraphSvg(array $graph): ?string
    {
        $type = (string) ($graph['type'] ?? 'line');

        return match ($type) {
            'hist' => $this->renderHistoryBarChartSvg($graph),
            'chhist' => $this->renderHistoryHorizontalBarChartSvg($graph),
            default => $this->renderHistoryLineChartSvg($graph),
        };
    }

    private function renderHistoryLineChartSvg(array $graph): string
    {
        $width = 760;
        $height = 420;
        $left = 68;
        $right = 18;
        $top = 18;
        $bottom = 62;
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $xMin = (float) ($graph['xMin'] ?? 0);
        $xMax = (float) ($graph['xMax'] ?? 100);
        $yMin = (float) ($graph['yMin'] ?? 0);
        $yMax = (float) ($graph['yMax'] ?? 100);
        if ($xMax <= $xMin) {
            $xMax = $xMin + 1;
        }
        if ($yMax <= $yMin) {
            $yMax = $yMin + 1;
        }

        $sx = fn (float $x): float => $left + (($x - $xMin) / ($xMax - $xMin)) * $plotWidth;
        $sy = fn (float $y): float => $top + $plotHeight - (($y - $yMin) / ($yMax - $yMin)) * $plotHeight;

        $parts = [];
        $parts[] = '<svg xmlns="http://www.w3.org/2000/svg" width="760" height="420" viewBox="0 0 760 420">';
        $parts[] = '<rect x="0" y="0" width="760" height="420" fill="#ffffff"/>';
        $parts[] = '<rect x="'.$left.'" y="'.$top.'" width="'.$plotWidth.'" height="'.$plotHeight.'" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>';

        for ($i = 0; $i <= 6; $i++) {
            $x = $left + ($plotWidth * $i / 6);
            $parts[] = '<line x1="'.$x.'" y1="'.$top.'" x2="'.$x.'" y2="'.($top + $plotHeight).'" stroke="#dbe4ee" stroke-width="1" stroke-dasharray="2 3"/>';
        }
        for ($i = 0; $i <= 5; $i++) {
            $y = $top + ($plotHeight * $i / 5);
            $parts[] = '<line x1="'.$left.'" y1="'.$y.'" x2="'.($left + $plotWidth).'" y2="'.$y.'" stroke="#dbe4ee" stroke-width="1" stroke-dasharray="2 3"/>';
        }

        foreach (($graph['horizontals'] ?? []) as $horizontal) {
            $level = (float) ($horizontal['level'] ?? 0);
            if ($level < $yMin || $level > $yMax) {
                continue;
            }
            $y = $sy($level);
            $parts[] = '<line x1="'.$left.'" y1="'.$y.'" x2="'.($left + $plotWidth).'" y2="'.$y.'" stroke="'.$this->sanitizeSvgColor((string) ($horizontal['color'] ?? '#ef4444')).'" stroke-width="2"/>';
        }

        foreach (($graph['lines'] ?? []) as $line) {
            $points = collect($line['points'] ?? []);
            if ($points->isEmpty()) {
                continue;
            }
            $correction = $this->correctionChannel((string) ($line['name'] ?? ''));
            $color = $correction['color'] ?? $this->sanitizeSvgColor((string) ($line['color'] ?? '#2563eb'));
            $lineType = (string) ($line['type'] ?? 'line');
            $polyline = [];
            foreach ($points as $point) {
                $polyline[] = round($sx((float) $point['x']), 2).','.round($sy((float) $point['y']), 2);
            }
            if ($lineType !== 'dot') {
                $width = $correction['width'] ?? '2.4';
                $dash = $correction['dash'] ?? '';
                $parts[] = '<polyline fill="none" stroke="'.$color.'" stroke-width="'.$width.'"'.$dash.' points="'.implode(' ', $polyline).'"/>';
            }
            if ($correction && $lineType !== 'dot') {
                continue;
            }
            foreach ($points as $point) {
                $cx = round($sx((float) $point['x']), 2);
                $cy = round($sy((float) $point['y']), 2);
                $parts[] = '<circle cx="'.$cx.'" cy="'.$cy.'" r="'.($lineType === 'dot' ? '3.2' : '1.8').'" fill="'.$color.'" stroke="#ffffff" stroke-width="0.8"/>';
            }
        }

        for ($i = 0; $i <= 6; $i++) {
            $value = $xMin + (($xMax - $xMin) * $i / 6);
            $x = $left + ($plotWidth * $i / 6);
            $parts[] = '<text x="'.$x.'" y="'.($top + $plotHeight + 18).'" text-anchor="middle" font-family="DejaVu Sans" font-size="10" fill="#64748b">'.$this->formatGraphTick($value).'</text>';
        }
        for ($i = 0; $i <= 5; $i++) {
            $value = $yMax - (($yMax - $yMin) * $i / 5);
            $y = $top + ($plotHeight * $i / 5) + 3;
            $parts[] = '<text x="'.($left - 8).'" y="'.$y.'" text-anchor="end" font-family="DejaVu Sans" font-size="10" fill="#64748b">'.$this->formatGraphTick($value).'</text>';
        }

        $legendX = $left;
        $legendY = $height - 18;
        foreach (($graph['lines'] ?? []) as $line) {
            $label = $this->normalizeGraphText((string) ($line['name'] ?? 'Series'));
            if ($label === '') {
                continue;
            }
            $correction = $this->correctionChannel((string) ($line['name'] ?? ''));
            $color = $correction['color'] ?? $this->sanitizeSvgColor((string) ($line['color'] ?? '#2563eb'));
            $parts[] = '<rect x="'.$legendX.'" y="'.($legendY - 9).'" width="10" height="10" fill="'.$color.'" rx="2"/>';
            $parts[] = '<text x="'.($legendX + 16).'" y="'.$legendY.'" font-family="DejaVu Sans" font-size="10" fill="#475569">'.e($label).'</text>';
            $legendX += 16 + (mb_strlen($label) * 6) + 18;
        }

        $parts[] = '</svg>';
        return implode('', $parts);
    }

    private function correctionChannel(string $label): ?array
    {
        return match (strtolower($this->normalizeGraphText($label))) {
            'red correction' => ['color' => '#b91c1c', 'width' => '2', 'dash' => ''],
            'green correction' => ['color' => '#15803d', 'width' => '2', 'dash' => ' stroke-dasharray="9 7"'],
            'blue correction' => ['color' => '#1d4ed8', 'width' => '2', 'dash' => ' stroke-dasharray="4 12" stroke-dashoffset="4"'],
            default => null,
        };
    }

    private function renderHistoryBarChartSvg(array $graph): string
    {
        $width = 760;
        $height = 420;
        $left = 68;
        $right = 18;
        $top = 18;
        $bottom = 62;
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $line = collect($graph['lines'] ?? [])->first() ?? ['points' => [], 'color' => '#22c55e'];
        $points = collect($line['points'] ?? [])->values();
        $yMax = max((float) ($graph['yMax'] ?? 0), (float) ($points->max('y') ?? 0), 1);
        $yMin = min(0, (float) ($graph['yMin'] ?? 0));
        if ($yMax <= $yMin) {
            $yMax = $yMin + 1;
        }
        $count = max($points->count(), 1);
        $slot = $plotWidth / $count;
        $barWidth = max(10, $slot * 0.62);
        $sy = fn (float $y): float => $top + $plotHeight - (($y - $yMin) / ($yMax - $yMin)) * $plotHeight;
        $parts = [];
        $parts[] = '<svg xmlns="http://www.w3.org/2000/svg" width="760" height="420" viewBox="0 0 760 420">';
        $parts[] = '<rect x="0" y="0" width="760" height="420" fill="#ffffff"/>';
        $parts[] = '<rect x="'.$left.'" y="'.$top.'" width="'.$plotWidth.'" height="'.$plotHeight.'" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>';
        for ($i = 0; $i <= 5; $i++) {
            $y = $top + ($plotHeight * $i / 5);
            $parts[] = '<line x1="'.$left.'" y1="'.$y.'" x2="'.($left + $plotWidth).'" y2="'.$y.'" stroke="#dbe4ee" stroke-width="1" stroke-dasharray="2 3"/>';
        }
        foreach (($graph['horizontals'] ?? []) as $horizontal) {
            $level = (float) ($horizontal['level'] ?? 0);
            if ($level < $yMin || $level > $yMax) {
                continue;
            }
            $y = $sy($level);
            $parts[] = '<line x1="'.$left.'" y1="'.$y.'" x2="'.($left + $plotWidth).'" y2="'.$y.'" stroke="'.$this->sanitizeSvgColor((string) ($horizontal['color'] ?? '#ef4444')).'" stroke-width="2"/>';
        }
        $fill = $this->sanitizeSvgColor((string) ($line['color'] ?? '#22c55e'));
        foreach ($points as $index => $point) {
            $x = $left + ($slot * $index) + (($slot - $barWidth) / 2);
            $y = $sy((float) $point['y']);
            $baseY = $sy(0);
            $barHeight = max(1, $baseY - $y);
            $parts[] = '<rect x="'.round($x,2).'" y="'.round($y,2).'" width="'.round($barWidth,2).'" height="'.round($barHeight,2).'" fill="'.$fill.'" rx="1"/>';
            $parts[] = '<text x="'.round($x + ($barWidth/2),2).'" y="'.($top + $plotHeight + 18).'" text-anchor="middle" font-family="DejaVu Sans" font-size="10" fill="#64748b">'.$this->formatGraphTick((float) $point['x']).'</text>';
        }
        for ($i = 0; $i <= 5; $i++) {
            $value = $yMax - (($yMax - $yMin) * $i / 5);
            $y = $top + ($plotHeight * $i / 5) + 3;
            $parts[] = '<text x="'.($left - 8).'" y="'.$y.'" text-anchor="end" font-family="DejaVu Sans" font-size="10" fill="#64748b">'.$this->formatGraphTick($value).'</text>';
        }
        $parts[] = '</svg>';
        return implode('', $parts);
    }

    private function renderHistoryHorizontalBarChartSvg(array $graph): string
    {
        $width = 760;
        $height = 420;
        $left = 120;
        $right = 24;
        $top = 18;
        $bottom = 28;
        $plotWidth = $width - $left - $right;
        $plotHeight = $height - $top - $bottom;
        $lines = collect($graph['lines'] ?? [])->values();
        $max = max((float) $lines->flatMap(fn($line) => collect($line['points'] ?? [])->pluck('y'))->max(), 1);
        $count = max($lines->count(), 1);
        $slot = $plotHeight / $count;
        $barHeight = max(10, $slot * 0.55);
        $parts = [];
        $parts[] = '<svg xmlns="http://www.w3.org/2000/svg" width="760" height="420" viewBox="0 0 760 420">';
        $parts[] = '<rect x="0" y="0" width="760" height="420" fill="#ffffff"/>';
        $parts[] = '<rect x="'.$left.'" y="'.$top.'" width="'.$plotWidth.'" height="'.$plotHeight.'" fill="#ffffff" stroke="#cbd5e1" stroke-width="1"/>';
        for ($i = 0; $i <= 5; $i++) {
            $x = $left + ($plotWidth * $i / 5);
            $parts[] = '<line x1="'.$x.'" y1="'.$top.'" x2="'.$x.'" y2="'.($top + $plotHeight).'" stroke="#dbe4ee" stroke-width="1" stroke-dasharray="2 3"/>';
            $parts[] = '<text x="'.$x.'" y="'.($top + $plotHeight + 16).'" text-anchor="middle" font-family="DejaVu Sans" font-size="10" fill="#64748b">'.$this->formatGraphTick(($max * $i / 5)).'</text>';
        }
        foreach ($lines as $index => $line) {
            $value = (float) (collect($line['points'] ?? [])->first()['y'] ?? 0);
            $y = $top + ($slot * $index) + (($slot - $barHeight) / 2);
            $barWidth = $max > 0 ? ($value / $max) * $plotWidth : 0;
            $color = $this->sanitizeSvgColor((string) ($line['color'] ?? '#2563eb'));
            $parts[] = '<text x="'.($left - 10).'" y="'.($y + ($barHeight / 2) + 3).'" text-anchor="end" font-family="DejaVu Sans" font-size="10" fill="#475569">'.e($this->normalizeGraphText((string) ($line['name'] ?? ''))).'</text>';
            $parts[] = '<rect x="'.$left.'" y="'.round($y,2).'" width="'.round($barWidth,2).'" height="'.round($barHeight,2).'" fill="'.$color.'" rx="2"/>';
        }
        $parts[] = '</svg>';
        return implode('', $parts);
    }

    private function normalizeGraphText(?string $value): string
    {
        $source = html_entity_decode((string) ($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $source = preg_replace('/<sup>\s*([^<]+?)\s*<\/sup>/i', '$1', $source);
        $source = preg_replace('/<sub>\s*([^<]+?)\s*<\/sub>/i', '$1', $source);
        $source = strip_tags((string) $source);
        $source = preg_replace('/\s+/u', ' ', (string) $source);
        return trim((string) $source);
    }

    private function formatGraphTick(float $value): string
    {
        if (abs($value) >= 1000) {
            return number_format($value, 0, '.', '');
        }
        if (abs($value) >= 100) {
            return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
        }
        if (abs($value) >= 10) {
            return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
        }
        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
    }

    private function sanitizeSvgColor(string $value): string
    {
        return preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) ? $value : '#2563eb';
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
