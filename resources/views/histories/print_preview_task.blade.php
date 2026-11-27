<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $historyReport['name'] ?? 'History Report' }}</title>
    @if($browserPreview ?? false)
        @include('histories.partials.browser-preview-style')
    @endif
</head>
<body style="margin:0; padding:0; font-family: dejavusans, sans-serif; color:#0f172a; font-size:9.6px; line-height:1.34; background:#ffffff;">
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

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:10px;">
        <tr>
            <td width="56%" valign="middle">
                @if(!empty($logoPerfectLum))
                    <img src="{{ $logoPerfectLum }}" alt="PerfectLum" style="height:36px; display:block;">
                @else
                    <div style="font-size:22px; font-weight:700; color:#0f172a;">PerfectLum</div>
                @endif
            </td>
            <td width="44%" align="right" valign="middle">
                @if(!empty($logoQubyx))
                    <img src="{{ $logoQubyx }}" alt="QUBYX" style="height:24px; display:inline-block;">
                @else
                    <div style="font-size:18px; font-weight:700; color:#111827;">QUBYX</div>
                @endif
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:12px;">
        <tr>
            <td width="68%" valign="top" style="padding-right:14px;">
                <div style="font-size:8px; letter-spacing:0.22em; color:#64748b; text-transform:uppercase; margin-bottom:6px;">Task Report</div>
                <div style="font-size:18px; font-weight:700; line-height:1.16; color:#0f172a; margin-bottom:6px;">{{ $report['name'] ?? 'History Report' }}</div>
                <div style="font-size:9px; color:#475569; line-height:1.4;">Compact execution summary prepared from the synchronized client report.</div>
            </td>
            <td width="32%" valign="top" align="right">
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; background:{{ $resultBg }}; border:1px solid {{ $resultBorder }};">
                    <tr>
                        <td style="padding:10px 12px 0 12px; font-size:14px; color:#111827; text-transform:uppercase;" align="right">Result</td>
                    </tr>
                    <tr>
                        <td style="padding:2px 12px 8px 12px;" align="right">
                            <table cellpadding="0" cellspacing="0" border="0" align="right" style="border-collapse:collapse;">
                                <tr>
                                    <td style="font-size:23px; font-weight:800; color:{{ $resultColor }}; line-height:24px; padding:0 6px 0 0;" valign="middle">{{ $resultLabel }}</td>
                                    <td style="padding:0;" valign="middle">{!! $statusBadge($resultTone) !!}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 12px 12px 12px; font-size:11px; color:#111827;" align="right">
                            Performed: {{ $report['performedAt'] ?? '-' }}<br>
                            Printed: {{ $report['printedAt'] ?? '-' }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:10px;">
        <tr>
            <td width="50%" valign="top" style="padding-right:6px;">
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
                    @foreach($leftFacts as $fact)
                        <tr>
                            <td width="42%" style="padding:4px 7px; border:1px solid #e5e7eb; font-size:8.8px; color:#334155;">{{ $fact['label'] ?? '-' }}</td>
                            <td width="58%" style="padding:4px 7px; border:1px solid #e5e7eb; background:#f8fafc; font-size:8.8px; color:#0f172a;">{{ $fact['value'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
            <td width="50%" valign="top" style="padding-left:6px;">
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
                    @foreach($rightFacts as $fact)
                        <tr>
                            <td width="42%" style="padding:4px 7px; border:1px solid #e5e7eb; font-size:8.8px; color:#334155;">{{ $fact['label'] ?? '-' }}</td>
                            <td width="58%" style="padding:4px 7px; border:1px solid #e5e7eb; background:#f8fafc; font-size:8.8px; color:#0f172a;">{{ $fact['value'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                    @foreach($footerFacts as $fact)
                        <tr>
                            <td width="42%" style="padding:4px 7px; border:1px solid #e5e7eb; font-size:8.8px; color:#334155;">{{ $fact['label'] ?? '-' }}</td>
                            <td width="58%" style="padding:4px 7px; border:1px solid #e5e7eb; background:#f8fafc; font-size:8.8px; color:#0f172a;">{{ $fact['value'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    @if($summaryRows->isNotEmpty())
        <div style="font-size:8px; letter-spacing:0.2em; text-transform:uppercase; color:#64748b; margin:0 0 6px 0;">Summary</div>
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:10px;">
            <tr>
                <td style="padding:6px 7px; border:1px solid #94a3b8; background:#eef2f7; font-size:8.8px; font-weight:700; color:#0f172a;" width="66%">Test</td>
                <td style="padding:6px 7px; border:1px solid #94a3b8; background:#eef2f7; font-size:8.8px; font-weight:700; color:#0f172a;" width="17%" align="center">Section</td>
                <td style="padding:6px 7px; border:1px solid #94a3b8; background:#eef2f7; font-size:8.8px; font-weight:700; color:#0f172a;" width="17%" align="center">Result</td>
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
                    <td style="padding:6px 7px; border:1px solid #cbd5e1; font-size:8.8px; color:#0f172a;">{{ $row['question'] ?? '-' }}</td>
                    <td style="padding:6px 7px; border:1px solid #cbd5e1; font-size:8.5px; color:#64748b;" align="center">{{ $row['section'] ?? '-' }}</td>
                    <td style="padding:6px 7px; border:1px solid #cbd5e1; font-size:8.8px; font-weight:700; color:{{ $answerColor }};" align="center">{{ $tone === 'danger' ? 'NOT OK' : ($tone === 'success' ? 'OK' : strtoupper((string) ($row['answer'] ?? '-'))) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @php
        $hasDetails = $sections->contains(function ($section) {
            return !empty($section['questions']) || !empty($section['comment']);
        });
    @endphp

    @if($hasDetails)
        <div style="page-break-before:always;">
            <div style="font-size:8px; letter-spacing:0.2em; text-transform:uppercase; color:#64748b; margin:0 0 8px 0;">Detailed Responses</div>

            @foreach($sections as $sectionIndex => $section)
                @php
                    $sectionQuestions = $section['questions'] ?? [];
                    $sectionComment = $section['comment'] ?? null;
                @endphp

                @if(!empty($sectionQuestions))
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:9px;">
                        @foreach($sectionQuestions as $question)
                            @php
                                $tone = $question['tone'] ?? 'neutral';
                                $answerColor = match ($tone) {
                                    'success' => '#15803d',
                                    'danger' => '#b91c1c',
                                    'warning' => '#b45309',
                                    default => '#334155',
                                };
                            @endphp
                            <tr>
                                <td width="84%" style="padding:6px 7px; border:1px solid #94a3b8; background:#f8fafc; font-size:8.8px; color:#0f172a;">{{ $question['text'] ?? '-' }}</td>
                                <td width="16%" align="center" style="padding:6px 7px; border:1px solid #94a3b8; background:#f8fafc; font-size:8.8px; font-weight:700; color:{{ $answerColor }};">{{ strtoupper((string) ($question['answer'] ?? '-')) }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif

                @if(!empty($sectionComment))
                    <div style="background:#fff7ed; border:1px solid #fed7aa; padding:6px 8px; font-size:8.8px; color:#7c2d12; margin-bottom:8px;">
                        <span style="font-weight:700;">Comment:</span> {{ $sectionComment }}
                    </div>
                @endif
            @endforeach

            @if(in_array('signature', $reportOptions['sections'] ?? ['signature'], true))
    <table width="56%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-top:34px; border:1px solid #cbd5e1; background:#f8fafc;">
                <tr>
                    <td width="38%" style="padding:12px 14px; font-size:7.8px; letter-spacing:0.16em; text-transform:uppercase; color:#64748b; font-weight:700;">
                        Tester Signature
                    </td>
                    <td width="62%" style="padding:12px 14px;">
                        <div style="height:26px; border-bottom:1.3px solid #0f172a;">&nbsp;</div>
                    </td>
                </tr>
            </table>
        </div>
    @endif
    @endif
</body>
</html>
