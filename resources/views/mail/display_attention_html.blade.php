@php
    $headline = $headline ?? 'Display status notification';
    $subheadline = $subheadline ?? 'A display status update was received from the remote platform.';
    $displayName = $displayLabel ?? 'Display';
    $status = strtoupper((string) ($statusText ?? 'OK'));
    $previous = strtoupper((string) ($oldStatusText ?? '-'));
    $tone = $statusTone ?? (str_contains(strtolower($status), 'fail') ? 'danger' : 'success');
    $isOk = $tone === 'success';
    $statusColor = $isOk ? '#008f3f' : '#d3163a';
    $statusBg = $isOk ? '#dcfce7' : '#ffe4e9';
    $statusBorder = $isOk ? '#86efac' : '#fecdd3';
    $details = array_values(array_filter((array) ($detailLines ?? [])));
    $errors = array_values(array_filter((array) ($errorLines ?? [])));
    $actionUrl = $actionUrl ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Display Status Changed / Display Attention</title></head>
<body style="margin:0;padding:0;background:#eef3f8;font-family:Arial,Helvetica,sans-serif;color:#102033;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef3f8;padding:32px 16px;"><tr><td align="center">
    <table role="presentation" width="680" cellpadding="0" cellspacing="0" style="width:100%;max-width:680px;background:#ffffff;border:1px solid #d9e5ef;border-radius:24px;overflow:hidden;">
      <tr><td style="padding:32px 36px;background:#102033;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:top;padding-right:16px;"><div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#9fc2df;font-weight: var(--type-weight-medium);">{{ $sourceLabel ?? 'Assessment Update' }}</div><div style="font-size:32px;line-height:1.2;font-weight: var(--type-weight-strong);margin-top:10px;">{{ $headline }}</div><div style="font-size: var(--type-body);line-height:1.7;color:#d1deea;margin-top:10px;">{{ $subheadline }}</div></td><td align="right" style="width:140px;vertical-align:top;"><img src="{{ asset('site_logo/2026-04-15-07-35-27-ndepzg3l.png') }}" alt="Site Logo" style="display:block;max-width:120px;width:100%;height:auto;"></td></tr></table></td></tr>
      <tr><td style="padding:28px 36px 12px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
          <td style="width:58%;padding:0 8px 14px 0;vertical-align:top;"><div style="border:1px solid #dbe7f1;background:#f8fbfd;border-radius:18px;padding:18px;"><div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#6c8298;font-weight: var(--type-weight-medium);">Display</div><div style="font-size: var(--type-modal);line-height:1.3;font-weight: var(--type-weight-strong);margin-top:10px;">{{ $displayName }}</div><div style="font-size: var(--type-small);line-height:1.6;color:#5f7489;margin-top:8px;">Serial: {{ $serial ?: '-' }}@if(!empty($model))<br>Model: {{ $model }}@endif</div></div></td>
          <td style="width:42%;padding:0 0 14px 8px;vertical-align:top;"><div style="border:1px solid {{ $statusBorder }};background:{{ $statusBg }};border-radius:18px;padding:18px;"><div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#6c8298;font-weight: var(--type-weight-medium);">Current Status</div><div style="font-size:24px;line-height:1.3;font-weight:800;color:{{ $statusColor }};margin-top:10px;">{{ $status }}</div><div style="font-size: var(--type-small);line-height:1.6;color:#5f7489;margin-top:8px;">Previous: {{ $previous }}@if($performedAt)<br>Performed: {{ $performedAt }}@endif</div></div></td>
        </tr></table>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
          <td style="width:33.33%;padding:0 8px 14px 0;vertical-align:top;"><div style="border:1px solid #dbe7f1;background:#ffffff;border-radius:18px;padding:16px;"><div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#6c8298;font-weight: var(--type-weight-medium);">Facility</div><div style="font-size: var(--type-body);line-height:1.5;font-weight: var(--type-weight-strong);margin-top:8px;">{{ $facilityName ?? '-' }}</div></div></td>
          <td style="width:33.33%;padding:0 8px 14px;vertical-align:top;"><div style="border:1px solid #dbe7f1;background:#ffffff;border-radius:18px;padding:16px;"><div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#6c8298;font-weight: var(--type-weight-medium);">Workgroup</div><div style="font-size: var(--type-body);line-height:1.5;font-weight: var(--type-weight-strong);margin-top:8px;">{{ $workgroupName ?? '-' }}</div></div></td>
          <td style="width:33.33%;padding:0 0 14px 8px;vertical-align:top;"><div style="border:1px solid #dbe7f1;background:#ffffff;border-radius:18px;padding:16px;"><div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#6c8298;font-weight: var(--type-weight-medium);">Workstation</div><div style="font-size: var(--type-body);line-height:1.5;font-weight: var(--type-weight-strong);margin-top:8px;">{{ $workstationName ?? '-' }}</div></div></td>
        </tr></table>
      </td></tr>
      <tr><td style="padding:0 36px 24px;"><div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#0f6fae;font-weight: var(--type-weight-medium);">Assessment Details</div><div style="margin-top:12px;border:1px solid #dbe7f1;border-radius:18px;overflow:hidden;"><div style="padding:13px 16px;background:#eff5fa;font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#607891;font-weight: var(--type-weight-medium);">Latest Detail</div><div style="padding:16px;font-size: var(--type-body);line-height:1.7;color:#475569;">
        @forelse($details as $line)<div>{{ $line }}</div>@empty<div>No additional detail was provided.</div>@endforelse
        @if(count($errors))<div style="margin-top:12px;color:#be123c;font-weight: var(--type-weight-strong);">{{ implode(' | ', $errors) }}</div>@endif
      </div></div>@if($actionUrl)<div style="margin-top:22px;"><a href="{{ $actionUrl }}" style="display:inline-block;background:#102033;color:#ffffff;text-decoration:none;border-radius:999px;padding:13px 20px;font-size: var(--type-small);font-weight: var(--type-weight-strong);letter-spacing:.08em;text-transform:uppercase;">{{ $actionLabel ?? 'Open Display' }}</a></div>@endif</td></tr>
      <tr><td style="padding:20px 36px 30px;border-top:1px solid #e4edf5;font-size: var(--type-small);line-height:1.7;color:#667b8f;">Automated display assessment notification.<table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:16px;"><tr><td style="font-size: var(--type-caption);color:#667b8f;vertical-align:middle;padding-right:8px;">Powered by</td><td style="vertical-align:middle;"><img src="{{ asset('assets/images/qubyx-black.png') }}" alt="Qubyx" style="display:block;max-width:88px;height:auto;"></td></tr></table></td></tr>
    </table>
  </td></tr></table>
</body>
</html>
