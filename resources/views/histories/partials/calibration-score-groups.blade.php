@php
    $__scores = collect($scores ?? []);
    $__isPassFail = function ($s) {
        return in_array(($s['statusTone'] ?? 'neutral'), ['success', 'danger'], true);
    };
    $__passFail = $__scores->filter($__isPassFail)->values();
    $__informational = $__scores->reject($__isPassFail)->values();
    $__statusBadge = function ($tone) {
        if ($tone === 'success') {
            return '<span style="background:#dcfce7; color:#15803d; font-weight: var(--type-weight-medium); font-size: var(--type-caption); padding:2px 8px;">PASS</span>';
        }
        if ($tone === 'danger') {
            return '<span style="background:#fee2e2; color:#b91c1c; font-weight: var(--type-weight-medium); font-size: var(--type-caption); padding:2px 8px;">FAIL</span>';
        }
        return '<span style="color:#94a3b8;">-</span>';
    };
    $__showLegend = $showLegend ?? false;
@endphp

@if($__showLegend && ($__passFail->isNotEmpty() || $__informational->isNotEmpty()))
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:12px; background:#f8fafc; border:1px solid #e2e8f0;">
        <tr>
            <td style="padding:6px 9px; font-size: var(--type-caption); color:#475569;">
                <span style="letter-spacing:0.14em; text-transform:uppercase; font-weight: var(--type-weight-strong); color:#64748b;">Legend</span>
                &nbsp;&nbsp;<span style="background:#dcfce7; color:#15803d; font-weight: var(--type-weight-strong); padding:1px 7px;">PASS</span> meets criterion
                &nbsp;&nbsp;<span style="background:#fee2e2; color:#b91c1c; font-weight: var(--type-weight-strong); padding:1px 7px;">FAIL</span> outside limit
                &nbsp;&nbsp;blank = not applicable
            </td>
        </tr>
    </table>
@endif

@if($__passFail->isNotEmpty())
    <div style="font-size: var(--type-caption); letter-spacing: .06em; text-transform:uppercase; color:#1d4ed8; font-weight: var(--type-weight-medium); margin-bottom:8px;">Pass / Fail Criteria</div>
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:16px;">
        <tr>
            <td style="padding:7px 8px; border:1px solid #94a3b8; background:#eef2f7; font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#0f172a;" width="42%">Metric</td>
            <td style="padding:7px 8px; border:1px solid #94a3b8; background:#eef2f7; font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#0f172a;" width="18%">Limit</td>
            <td style="padding:7px 8px; border:1px solid #94a3b8; background:#eef2f7; font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#0f172a;" width="20%">Measured</td>
            <td style="padding:7px 8px; border:1px solid #94a3b8; background:#eef2f7; font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#0f172a;" width="20%">Status</td>
        </tr>
        @foreach($__passFail as $score)
            <tr>
                <td style="padding:7px 8px; border:1px solid #cbd5e1; font-size: var(--type-caption);">{{ $score['name'] ?? '-' }}</td>
                <td style="padding:7px 8px; border:1px solid #cbd5e1; font-size: var(--type-caption);">{{ $score['limit'] ?? '-' }}</td>
                <td style="padding:7px 8px; border:1px solid #cbd5e1; font-size: var(--type-caption);">{{ $score['measured'] ?? '-' }}</td>
                <td style="padding:7px 8px; border:1px solid #cbd5e1; font-size: var(--type-caption);">{!! $__statusBadge($score['statusTone'] ?? 'neutral') !!}</td>
            </tr>
        @endforeach
    </table>
@endif

@if($__informational->isNotEmpty())
    <div style="font-size: var(--type-caption); letter-spacing: .06em; text-transform:uppercase; color:#64748b; font-weight: var(--type-weight-medium); margin-bottom:8px;">Measurements <span style="color:#94a3b8; font-weight: var(--type-weight-regular); letter-spacing:0;">&middot; informational</span></div>
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse; margin-bottom:16px;">
        <tr>
            <td style="padding:7px 8px; border:1px solid #94a3b8; background:#eef2f7; font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#0f172a;" width="46%">Metric</td>
            <td style="padding:7px 8px; border:1px solid #94a3b8; background:#eef2f7; font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#0f172a;" width="27%">Target / reference</td>
            <td style="padding:7px 8px; border:1px solid #94a3b8; background:#eef2f7; font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#0f172a;" width="27%">Measured</td>
        </tr>
        @foreach($__informational as $score)
            <tr>
                <td style="padding:7px 8px; border:1px solid #cbd5e1; font-size: var(--type-caption);">{{ $score['name'] ?? '-' }}</td>
                <td style="padding:7px 8px; border:1px solid #cbd5e1; font-size: var(--type-caption);">{{ $score['limit'] ?? '' }}</td>
                <td style="padding:7px 8px; border:1px solid #cbd5e1; font-size: var(--type-caption);">{{ $score['measured'] ?? '' }}</td>
            </tr>
        @endforeach
    </table>
@endif
