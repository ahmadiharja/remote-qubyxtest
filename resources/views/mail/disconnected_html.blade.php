@php
    $product = $productName ?? config('app.name', 'PerfectLum');
    $items = collect($workstations ?? []);
@endphp
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Disconnected Workstation Alert</title></head>
<body style="margin:0;padding:0;background:#eef3f8;font-family:Arial,Helvetica,sans-serif;color:#102033;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef3f8;padding:32px 16px;"><tr><td align="center"><table role="presentation" width="680" cellpadding="0" cellspacing="0" style="width:100%;max-width:680px;background:#ffffff;border:1px solid #d9e5ef;border-radius:24px;overflow:hidden;">
    <tr><td style="padding:32px 36px;background:#102033;color:#ffffff;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="vertical-align:top;padding-right:16px;"><div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#9fc2df;font-weight: var(--type-weight-medium);">Disconnected Workstation Alert</div><div style="font-size:32px;line-height:1.2;font-weight: var(--type-weight-strong);margin-top:10px;">Workstations not connected</div><div style="font-size: var(--type-body);line-height:1.7;color:#d1deea;margin-top:10px;">The following workstations have not connected for more than {{ $daysNotConnected ?? 15 }} days.</div></td><td align="right" style="width:140px;vertical-align:top;"><img src="{{ asset('site_logo/2026-04-15-07-35-27-ndepzg3l.png') }}" alt="Site Logo" style="display:block;max-width:120px;width:100%;height:auto;"></td></tr></table></td></tr>
    <tr><td style="padding:28px 36px 24px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #dbe7f1;border-radius:18px;overflow:hidden;border-collapse:separate;border-spacing:0;"><tr><td style="padding:13px 16px;background:#eff5fa;font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#607891;font-weight: var(--type-weight-medium);">Workstation</td><td style="padding:13px 16px;background:#eff5fa;font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#607891;font-weight: var(--type-weight-medium);">Scope</td><td style="padding:13px 16px;background:#eff5fa;font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#607891;font-weight: var(--type-weight-medium);">Last Connected</td></tr>
      @forelse($items as $ws)
        @php
          $facility = data_get($ws, 'workgroup.facility.name', '-');
          $workgroup = data_get($ws, 'workgroup.name', '-');
          $name = data_get($ws, 'workstation_name', data_get($ws, 'name', '-'));
          $last = data_get($ws, 'last_connected', '-');
          $link = data_get($ws, 'link');
        @endphp
        <tr><td style="padding:14px 16px;border-top:1px solid #edf2f7;font-size: var(--type-body);font-weight: var(--type-weight-strong);">@if($link)<a href="{{ $link }}" style="color:#0f6fae;text-decoration:none;">{{ $name }}</a>@else{{ $name }}@endif</td><td style="padding:14px 16px;border-top:1px solid #edf2f7;font-size: var(--type-small);line-height:1.7;color:#475569;">{{ $facility }} / {{ $workgroup }}</td><td style="padding:14px 16px;border-top:1px solid #edf2f7;font-size: var(--type-small);line-height:1.7;color:#be123c;font-weight: var(--type-weight-strong);">{{ $last }}</td></tr>
      @empty
        <tr><td colspan="3" style="padding:16px;border-top:1px solid #edf2f7;font-size: var(--type-body);color:#475569;">No disconnected workstation was provided.</td></tr>
      @endforelse
    </table><div style="font-size: var(--type-small);line-height:1.7;color:#6b7f95;margin-top:16px;">This alert is generated from the disconnected workstation monitoring process.</div></td></tr>
    <tr><td style="padding:20px 36px 30px;border-top:1px solid #e4edf5;font-size: var(--type-small);line-height:1.7;color:#667b8f;">Automated connectivity monitoring alert.<table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:16px;"><tr><td style="font-size: var(--type-caption);color:#667b8f;vertical-align:middle;padding-right:8px;">Powered by</td><td style="vertical-align:middle;"><img src="{{ asset('assets/images/qubyx-black.png') }}" alt="Qubyx" style="display:block;max-width:88px;height:auto;"></td></tr></table></td></tr>
  </table></td></tr></table>
</body>
</html>
