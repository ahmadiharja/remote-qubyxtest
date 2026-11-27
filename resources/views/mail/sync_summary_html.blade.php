<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Synchronization summary</title></head>
<body style="margin:0;background:#eef3f8;font-family:Arial,Helvetica,sans-serif;color:#102033;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px;">
<table role="presentation" width="720" cellpadding="0" cellspacing="0" style="width:100%;max-width:720px;background:#fff;border:1px solid #dbe7f1;border-radius:20px;">
<tr><td style="padding:28px 32px;background:#102033;color:#fff;border-radius:20px 20px 0 0;">
    <p style="margin:0;font-size:12px;letter-spacing:2px;">SYNCHRONIZATION SUMMARY</p>
    <h1 style="margin:12px 0;font-size:26px;">{{ $summary['workstation'] }}</h1>
    <p style="margin:0;line-height:1.6;">{{ $summary['report_count'] }} report(s) received &middot; {{ $summary['facility'] }}</p>
</td></tr>
<tr><td style="padding:24px 32px;line-height:1.6;">
    <p>Hello {{ $summary['recipient'] }},</p>
    <p>Results received together have been combined into this email. Each report remains saved in History &amp; Reports.</p>
    @if($summary['report_count'] > 0)
    <h2 style="font-size:18px;">Received reports</h2>
    <table width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
        <thead><tr style="background:#eff5fa;text-align:left;"><th>Display / task</th><th>Performed</th><th>Result</th></tr></thead>
        <tbody>@foreach($summary['reports'] as $report)
            <tr><td style="border-bottom:1px solid #dbe7f1;"><strong>{{ $report['display'] }}</strong><br>{{ $report['name'] }}<br>
                @if($report['url'])<a href="{{ $report['url'] }}" style="color:#0075b9;">Open report #{{ $report['id'] }}</a>@else Report #{{ $report['id'] }} @endif
            </td><td style="border-bottom:1px solid #dbe7f1;">{{ $report['performed_at'] }}</td>
            <td style="border-bottom:1px solid #dbe7f1;font-weight:bold;color:{{ $report['result'] === 'OK' ? '#008f3f' : '#c02636' }};">{{ $report['result'] }}</td></tr>
        @endforeach</tbody>
    </table>
    @endif
    <h2 style="font-size:18px;margin-top:24px;">Latest display status</h2>
    @foreach($summary['statuses'] as $display)
        <p><strong>{{ $display['name'] }}</strong> &mdash; {{ $display['status'] }}
        @foreach($display['errors'] as $error)<br><span style="color:#5f7489;">{{ $error }}</span>@endforeach</p>
    @endforeach
    <p style="font-size:12px;color:#5f7489;">Times use the facility time zone. Sign in to the remote portal to review full reports.</p>
</td></tr>
<tr><td style="padding:20px 32px;border-top:1px solid #dbe7f1;color:#5f7489;">Best regards,<br>{{ config('app.name') }}</td></tr>
</table></td></tr></table>
</body></html>
