<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $historyReport['name'] ?? 'History Report' }}</title>
    @if($browserPreview ?? false)
        @include('histories.partials.browser-preview-style')
    @endif
</head>
<body style="margin:0; padding:0; font-family: dejavusans, sans-serif; color:#0f172a; font-size:10.5px; line-height:1.42; background:#ffffff;">
    @if($browserPreview ?? false)
        <nav class="report-preview-toolbar" aria-label="{{ __('Report actions') }}">
            <button type="button" onclick="window.print()">{{ __('Print') }}</button>
            <a href="{{ $downloadUrl ?? request()->fullUrlWithQuery(['download' => 1]) }}">{{ __('Download PDF') }}</a>
        </nav>
    @endif
    @php
        $report = $historyReport ?? [];
        $leftFacts = collect($report['reportFactsLeft'] ?? []);
        $rightFacts = collect($report['reportFactsRight'] ?? []);
        $footerFacts = collect($report['reportFactsFooter'] ?? []);
        $summaryRows = collect($report['summaryRows'] ?? []);
        $sections = collect($report['sections'] ?? []);
        $targetResultSection = $sections->first(function ($section) {
            $name = trim(html_entity_decode(strip_tags((string) ($section['name'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            return strcasecmp($name, 'Target & Results') === 0;
        });
        $sectionSortRank = function ($section) {
            $name = mb_strtolower(trim(html_entity_decode(strip_tags((string) ($section['name'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

            return match (true) {
                str_contains($name, 'dicom') => 10,
                str_contains($name, 'measured'), str_contains($name, 'jnd') => 20,
                str_contains($name, 'delta'), str_contains($name, '∆'), str_contains($name, 'Δ') => 30,
                str_contains($name, 'luminance log') => 50,
                str_contains($name, 'luminance') => 40,
                str_contains($name, 'correction') => 60,
                str_contains($name, 'temperature') => 70,
                str_contains($name, 'cie') => 80,
                str_contains($name, 'color') => 90,
                str_contains($name, 'rgb') => 100,
                str_contains($name, 'gamut') => 110,
                default => 1000,
            };
        };
        $formatStatus = function ($tone, $label = null) {
            if ($tone === 'success') {
                return 'OK';
            }

            if ($tone === 'danger') {
                return 'NOT OK';
            }

            $label = strtoupper(trim((string) ($label ?? '')));
            return $label !== '' ? $label : '-';
        };
        $detailSections = $sections->reject(function ($section) {
            $name = trim(html_entity_decode(strip_tags((string) ($section['name'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            return strcasecmp($name, 'Target & Results') === 0;
        })->sortBy(function ($section, $index) use ($sectionSortRank) {
            return sprintf('%04d-%04d', $sectionSortRank($section), $index);
        })->values();
        $resultLabel = strtoupper((string) ($report['resultLabel'] ?? 'UNKNOWN'));
        $resultTone = (string) ($report['resultTone'] ?? 'neutral');
        $resultColor = match ($resultTone) {
            'success' => '#009b2f',
            'danger' => '#ff1515',
            'warning' => '#b45309',
            default => '#334155',
        };
        $resultBg = match ($resultTone) {
            'success' => '#dcffe1',
            'danger' => '#ffdfe1',
            'warning' => '#fff7ed',
            default => '#f8fafc',
        };
        $resultBorder = match ($resultTone) {
            'success' => '#b7f5c0',
            'danger' => '#ffc3c8',
            'warning' => '#fed7aa',
            default => '#dbe3ee',
        };
        $statusBadge = function ($tone) {
            $color = match ($tone) {
                'success' => '#009b2f',
                'danger' => '#ff1515',
                default => null,
            };

            if (!$color) {
                return '';
            }

            $mark = $tone === 'success'
                ? '<path d="M7.2 12.2l3 3.1 6.7-7.2" fill="none" stroke="' . $color . '" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>'
                : '<path d="M8.2 8.2l7.6 7.6M15.8 8.2l-7.6 7.6" fill="none" stroke="' . $color . '" stroke-width="2.8" stroke-linecap="round"/>';
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="none" stroke="' . $color . '" stroke-width="2.4"/>' . $mark . '</svg>';

            return '<img src="data:image/svg+xml;base64,' . base64_encode($svg) . '" alt="" style="display:block; width:24px; height:24px;">';
        };
    @endphp

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:14px;">
        <tr>
            <td width="56%" valign="middle">
                @if(!empty($logoPerfectLum))
                    <img src="{{ $logoPerfectLum }}" alt="PerfectLum" style="height:42px; display:block;">
                @else
                    <div style="font-size:24px; font-weight:700; color:#0f172a;">PerfectLum</div>
                @endif
            </td>
            <td width="44%" align="right" valign="middle">
                @if(!empty($logoQubyx))
                    <img src="{{ $logoQubyx }}" alt="QUBYX" style="height:28px; display:inline-block;">
                @else
                    <div style="font-size:20px; font-weight:700; color:#111827;">QUBYX</div>
                @endif
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:18px;">
        <tr>
            <td width="64%" valign="top" style="padding-right:18px;">
                <div style="font-size:8.5px; letter-spacing:0.24em; color:#64748b; text-transform:uppercase; margin-bottom:7px;">Display QA Report</div>
                <div style="font-size:20px; font-weight:700; line-height:1.18; color:#0f172a; margin-bottom:8px;">
                    {{ $report['name'] ?? 'History Report' }}
                </div>
                <div style="font-size:9.5px; color:#475569; max-width:340px; line-height:1.45;">
                    Structured verification summary prepared from the synchronized client report for printing and review.
                </div>
            </td>
            <td width="36%" valign="top" align="right">
                <table width="90%" align="right" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; background:{{ $resultBg }}; border:1px solid {{ $resultBorder }};">
                    <tr>
                        <td style="padding:12px 14px 0 14px; font-size:15px; color:#111827; text-transform:uppercase;" align="right">Result</td>
                    </tr>
                    <tr>
                        <td style="padding:3px 14px 9px 14px;" align="right">
                            <table cellpadding="0" cellspacing="0" border="0" align="right" style="border-collapse:collapse;">
                                <tr>
                                    <td style="font-size:25px; font-weight:800; color:{{ $resultColor }}; line-height:26px; padding:0 6px 0 0;" valign="middle">{{ $resultLabel }}</td>
                                    <td style="padding:0;" valign="middle">{!! $statusBadge($resultTone) !!}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 14px 14px 14px; font-size:11px; color:#111827;" align="right">
                            Performed: {{ $report['performedAt'] ?? '-' }}<br>
                            Printed: {{ $report['printedAt'] ?? '-' }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:18px;">
        <tr>
            <td width="48%" valign="top">
                <div style="display:block; margin:0 0 10px 0;">
                    <span style="display:inline-block; padding:6px 10px; background:#eef4fb; border:1px solid #dbe7f3; font-size:8.5px; letter-spacing:0.24em; color:#334155; text-transform:uppercase; font-weight:700;">
                        Site Information
                    </span>
                </div>
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
                    @foreach($leftFacts as $fact)
                        <tr>
                            <td width="48%" style="padding:6px 10px; border-bottom:1px solid #e5e7eb; font-size:9.5px; color:#334155;">{{ $fact['label'] ?? '-' }}</td>
                            <td width="52%" style="padding:6px 10px; border-bottom:1px solid #e5e7eb; background:#f8fafc; font-size:9.5px; color:#0f172a;">{{ $fact['value'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
            <td width="4%"></td>
            <td width="48%" valign="top">
                <div style="display:block; margin:0 0 10px 0;">
                    <span style="display:inline-block; padding:6px 10px; background:#eef4fb; border:1px solid #dbe7f3; font-size:8.5px; letter-spacing:0.24em; color:#334155; text-transform:uppercase; font-weight:700;">
                        Display Information
                    </span>
                </div>
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
                    @foreach($rightFacts as $fact)
                        <tr>
                            <td width="48%" style="padding:6px 10px; border-bottom:1px solid #e5e7eb; font-size:9.5px; color:#334155;">{{ $fact['label'] ?? '-' }}</td>
                            <td width="52%" style="padding:6px 10px; border-bottom:1px solid #e5e7eb; background:#f8fafc; font-size:9.5px; color:#0f172a;">{{ $fact['value'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                    @foreach($footerFacts as $fact)
                        <tr>
                            <td width="48%" style="padding:6px 10px; border-bottom:1px solid #e5e7eb; font-size:9.5px; color:#334155;">{{ $fact['label'] ?? '-' }}</td>
                            <td width="52%" style="padding:6px 10px; border-bottom:1px solid #e5e7eb; background:#f8fafc; font-size:9.5px; color:#0f172a;">{{ $fact['value'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <div style="border-top:1px solid #cbd5e1; margin-bottom:12px;"></div>
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:8px;">
        <tr>
            <td width="72%" style="font-size:17px; font-weight:700; color:#0f172a;">{{ $report['name'] ?? 'History Report' }}</td>
            <td width="28%" align="right" style="font-size:8.5px; letter-spacing:0.2em; text-transform:uppercase; color:#64748b;">Result <span style="font-size:13px; font-weight:700; color:{{ $resultColor }}; margin-left:8px;">{{ $resultLabel }}</span></td>
        </tr>
    </table>

    @if($targetResultSection || $summaryRows->isNotEmpty())
        <pagebreak />
        @if($targetResultSection)
            @php
                $pageTwoScores = $targetResultSection['scores'] ?? [];
            @endphp
            @include('histories.partials.calibration-score-groups', ['scores' => $pageTwoScores, 'showLegend' => true])
        @else
            <div style="font-size:8.5px; letter-spacing:0.22em; text-transform:uppercase; color:#64748b; margin-bottom:8px;">Summary</div>
            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:16px;">
                <tr>
                    <td style="padding:7px 8px; border:1px solid #94a3b8; background:#eef2f7; font-size:9.5px; font-weight:700; color:#0f172a;" width="70%">Test</td>
                    <td style="padding:7px 8px; border:1px solid #94a3b8; background:#eef2f7; font-size:9.5px; font-weight:700; color:#0f172a;" width="30%" align="center">Result</td>
                </tr>
                @foreach($summaryRows as $row)
                    @php
                        $tone = $row['tone'] ?? 'neutral';
                        $answerColor = match ($tone) {
                            'success' => '#15803d',
                            'danger' => '#b91c1c',
                            'warning' => '#b45309',
                            default => '#334155',
                        };
                    @endphp
                    <tr>
                        <td style="padding:7px 8px; border:1px solid #cbd5e1; font-size:9.5px; color:#0f172a;">{{ $row['question'] ?? '-' }}</td>
                        <td style="padding:7px 8px; border:1px solid #cbd5e1; font-size:9.5px; font-weight:700; color:{{ $answerColor }};" align="center">{{ $formatStatus($tone, $row['answer'] ?? '-') }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endif

    @if($detailSections->isNotEmpty())
        @foreach($detailSections as $sectionIndex => $section)
            @php
                $sectionScores = $section['scores'] ?? [];
                $sectionGraphs = $section['graphs'] ?? [];
                $sectionComment = $section['comment'] ?? null;
                $graphOnlySection = empty($sectionScores) && empty($sectionComment) && !empty($sectionGraphs);
                $normalizedSectionName = trim(html_entity_decode(strip_tags((string) ($section['name'] ?? ('Section ' . ($sectionIndex + 1)))), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $graphPageSection = !empty($sectionGraphs);
            @endphp
            @if($graphPageSection)
                <pagebreak />
            @endif
            <div style="{{ $graphOnlySection ? 'page-break-inside:avoid;' : '' }} margin-bottom:12px;">
                <div style="font-size:8.5px; letter-spacing:0.18em; text-transform:uppercase; color:#64748b; margin-bottom:6px; margin-top:{{ $sectionIndex === 0 ? '0' : '12px' }};">{{ $section['name'] ?? ('Section ' . ($sectionIndex + 1)) }}</div>

                @if(!empty($sectionComment))
                    <div style="background:#fff7ed; border:1px solid #fed7aa; padding:7px 9px; font-size:9.5px; color:#7c2d12; margin-bottom:10px;">
                        <span style="font-weight:700;">Comment:</span> {{ $sectionComment }}
                    </div>
                @endif

                @if(!empty($sectionScores) && count($sectionScores))
                    @include('histories.partials.calibration-score-groups', ['scores' => $sectionScores, 'showLegend' => false])
                @endif

                @if(!empty($sectionGraphs) && count($sectionGraphs))
                    @foreach($sectionGraphs as $graph)
                        @php
                            $normalizedGraphName = trim(html_entity_decode(strip_tags((string) ($graph['name'] ?? 'Graph')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                            $showGraphTitle = $normalizedGraphName !== '' && strcasecmp($normalizedGraphName, $normalizedSectionName) !== 0;
                        @endphp
                        <div style="margin-bottom:14px; page-break-inside:avoid;">
                            @if($showGraphTitle)
                                <div style="background:#eef4fb; border:1px solid #dbe7f3; padding:6px 10px; font-size:8.5px; letter-spacing:0.18em; color:#334155; text-transform:uppercase; font-weight:700; margin-bottom:8px;">{{ $graph['name'] ?? 'Graph' }}</div>
                            @endif
                            @if(!empty($graph['url']))
                                <img src="{{ $graph['url'] }}" alt="{{ $graph['name'] ?? 'Graph' }}" style="width:100%; height:auto; display:block; border:1px solid #e5e7eb;">
                            @elseif(!empty($graph['svg']))
                                {!! $graph['svg'] !!}
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>
        @endforeach
    @endif

    @if(in_array('signature', $reportOptions['sections'] ?? ['signature'], true))
    <table width="56%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-top:34px; border:1px solid #cbd5e1; background:#f8fafc; page-break-inside:avoid;">
        <tr>
            <td width="38%" style="padding:12px 14px; font-size:7.8px; letter-spacing:0.16em; text-transform:uppercase; color:#64748b; font-weight:700;">
                Tester Signature
            </td>
            <td width="62%" style="padding:12px 14px;">
                <div style="height:26px; border-bottom:1.3px solid #0f172a;">&nbsp;</div>
            </td>
        </tr>
    </table>
    @endif
</body>
</html>
