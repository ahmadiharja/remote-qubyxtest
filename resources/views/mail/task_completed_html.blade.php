@php
    $product = $productName ?? config('app.name', 'PerfectLum');
    $taskName = $history->name ?? data_get($payload ?? [], 'taskName', 'Task');
    $recipient = $recipientName ?? 'Recipient';
    $displayName = data_get($displayMeta ?? [], 'name') ?: data_get($displayMeta ?? [], 'display')
        ?: data_get($payload ?? [], 'display.name') ?: data_get($payload ?? [], 'display.display', '-');
    $workstationName = data_get($displayMeta ?? [], 'workstation') ?: data_get($payload ?? [], 'scope.workstation', '-');
    $facilityName = data_get($displayMeta ?? [], 'facility') ?: data_get($payload ?? [], 'scope.facility', '-');
    $workgroupName = data_get($displayMeta ?? [], 'workgroup') ?: data_get($payload ?? [], 'scope.workgroup', '-');
    $performedAt = data_get($payload ?? [], 'performedAt') ?: ($history->getTimeDisplay() ?? '-');
    $tone = $resultTone ?? data_get($payload ?? [], 'resultTone', 'neutral');
    $isOk = in_array(strtolower((string) $tone), ['success', 'ok', 'passed', 'pass'], true);
    $resultLabel = strtoupper((string) ($resultText ?? data_get($payload ?? [], 'resultText', $isOk ? 'OK' : 'FAILED')));
    $resultColor = $isOk ? '#008f3f' : '#d3163a';
    $resultBg = $isOk ? '#dcfce7' : '#ffe4e9';
    $resultBorder = $isOk ? '#86efac' : '#fecdd3';
    $actionUrl = $actionUrl ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Task Completed / Report Attached</title>
</head>
<body style="margin:0;padding:0;background:#eef3f8;font-family:Arial,Helvetica,sans-serif;color:#102033;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef3f8;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="680" cellpadding="0" cellspacing="0" style="width:100%;max-width:680px;background:#ffffff;border:1px solid #d9e5ef;border-radius:24px;overflow:hidden;">
          <tr>
            <td style="padding:32px 36px;background:#102033;color:#ffffff;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td style="vertical-align:top;padding-right:16px;">
                    <div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#9fc2df;font-weight: var(--type-weight-medium);">Task Completed</div>
                    <div style="font-size:32px;line-height:1.2;font-weight: var(--type-weight-strong);margin-top:10px;">{{ $taskName }}</div>
                    <div style="font-size: var(--type-body);line-height:1.7;color:#d1deea;margin-top:10px;">A synchronized task finished on the client. The detailed PDF report is attached for review.</div>
                  </td>
                  <td align="right" style="width:140px;vertical-align:top;">
                    <img src="{{ asset('site_logo/2026-04-15-07-35-27-ndepzg3l.png') }}" alt="Site Logo" style="display:block;max-width:120px;width:100%;height:auto;">
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 36px 12px;">
              <div style="border:1px solid {{ $resultBorder }};background:{{ $resultBg }};border-radius:18px;padding:18px;margin-bottom:14px;">
                <div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#6c8298;font-weight: var(--type-weight-medium);">Result</div>
                <div style="font-size:26px;line-height:1.2;font-weight:800;color:{{ $resultColor }};margin-top:10px;">{{ $resultLabel }}</div>
                <div style="font-size: var(--type-small);line-height:1.6;color:#5f7489;margin-top:8px;">Performed: {{ $performedAt }}</div>
              </div>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td style="width:50%;padding:0 8px 14px 0;vertical-align:top;">
                    <div style="border:1px solid #dbe7f1;background:#f8fbfd;border-radius:18px;padding:18px;">
                      <div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#6c8298;font-weight: var(--type-weight-medium);">Display</div>
                      <div style="font-size: var(--type-card);line-height:1.4;font-weight: var(--type-weight-strong);margin-top:10px;">{{ $displayName }}</div>
                      <div style="font-size: var(--type-small);line-height:1.6;color:#5f7489;margin-top:8px;">{{ $workstationName }}</div>
                    </div>
                  </td>
                  <td style="width:50%;padding:0 0 14px 8px;vertical-align:top;">
                    <div style="border:1px solid #dbe7f1;background:#f8fbfd;border-radius:18px;padding:18px;">
                      <div style="font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#6c8298;font-weight: var(--type-weight-medium);">Scope</div>
                      <div style="font-size: var(--type-card);line-height:1.4;font-weight: var(--type-weight-strong);margin-top:10px;">{{ $facilityName }}</div>
                      <div style="font-size: var(--type-small);line-height:1.6;color:#5f7489;margin-top:8px;">{{ $workgroupName }}</div>
                    </div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:0 36px 24px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #dbe7f1;border-radius:18px;overflow:hidden;border-collapse:separate;border-spacing:0;">
                <tr>
                  <td style="width:34%;padding:13px 16px;background:#eff5fa;border-bottom:1px solid #dbe7f1;font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#607891;font-weight: var(--type-weight-medium);">Field</td>
                  <td style="padding:13px 16px;background:#eff5fa;border-bottom:1px solid #dbe7f1;font-size: var(--type-caption);letter-spacing: .06em;text-transform:uppercase;color:#607891;font-weight: var(--type-weight-medium);">Value</td>
                </tr>
                <tr><td style="padding:14px 16px;border-bottom:1px solid #edf2f7;font-size: var(--type-body);font-weight: var(--type-weight-strong);">Recipient</td><td style="padding:14px 16px;border-bottom:1px solid #edf2f7;font-size: var(--type-body);line-height:1.6;color:#475569;">{{ $recipient }}</td></tr>
                <tr><td style="padding:14px 16px;border-bottom:1px solid #edf2f7;font-size: var(--type-body);font-weight: var(--type-weight-strong);">Task</td><td style="padding:14px 16px;border-bottom:1px solid #edf2f7;font-size: var(--type-body);line-height:1.6;color:#475569;">{{ $taskName }}</td></tr>
                <tr><td style="padding:14px 16px;border-bottom:1px solid #edf2f7;font-size: var(--type-body);font-weight: var(--type-weight-strong);">Report</td><td style="padding:14px 16px;border-bottom:1px solid #edf2f7;font-size: var(--type-body);line-height:1.6;color:#475569;">PDF report attached from History &amp; Reports.</td></tr>
                <tr><td style="padding:14px 16px;font-size: var(--type-body);font-weight: var(--type-weight-strong);">Web action</td><td style="padding:14px 16px;font-size: var(--type-body);line-height:1.6;color:#475569;">{{ $actionUrl ? 'Open the linked report in the web remote.' : 'External recipient: report is available from the PDF attachment.' }}</td></tr>
              </table>
              @if($actionUrl)
                <div style="margin-top:22px;">
                  <a href="{{ $actionUrl }}" style="display:inline-block;background:#102033;color:#ffffff;text-decoration:none;border-radius:999px;padding:13px 20px;font-size: var(--type-small);font-weight: var(--type-weight-strong);letter-spacing:.08em;text-transform:uppercase;">Open History</a>
                </div>
              @endif
            </td>
          </tr>
          <tr>
            <td style="padding:20px 36px 30px;border-top:1px solid #e4edf5;font-size: var(--type-small);line-height:1.7;color:#667b8f;">
              Best regards,<br><strong style="color:#102033;">{{ $product }}</strong>
              <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:16px;"><tr><td style="font-size: var(--type-caption);color:#667b8f;vertical-align:middle;padding-right:8px;">Powered by</td><td style="vertical-align:middle;"><img src="{{ asset('assets/images/qubyx-black.png') }}" alt="Qubyx" style="display:block;max-width:88px;height:auto;"></td></tr></table>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
