@php
    $summary = $report['summary'] ?? [];
    $dateLabel = $report['date_label'] ?? now()->format('d M Y');
    $notOkDisplays = $report['not_ok_displays'] ?? [];
    $dueTasks = $report['due_tasks'] ?? [];
@endphp
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; }
        h1 { font-size: 22px; margin: 0 0 6px; }
        h2 { font-size: 14px; margin: 22px 0 10px; color: #2563eb; text-transform: uppercase; letter-spacing: 1px; }
        .meta { color: #64748b; margin-bottom: 16px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .summary td { border: 1px solid #dbe5ef; padding: 10px; }
        .label { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #64748b; }
        .value { font-size: 18px; font-weight: bold; margin-top: 4px; }
        table.report { width: 100%; border-collapse: collapse; }
        table.report th { background: #eff6fb; color: #475569; padding: 8px; border: 1px solid #dbe5ef; text-align: left; font-size: 10px; text-transform: uppercase; }
        table.report td { padding: 8px; border: 1px solid #e2e8f0; vertical-align: top; }
        .muted { color: #64748b; }
        .danger { color: #d92d20; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Daily Report: {{ $facilityName }}</h1>
    <div class="meta">Operational summary for {{ $dateLabel }}</div>

    <table class="summary">
        <tr>
            <td><div class="label">Displays monitored</div><div class="value">{{ (int) ($summary['total_displays'] ?? 0) }}</div></td>
            <td><div class="label">Displays OK</div><div class="value">{{ (int) ($summary['ok'] ?? 0) }}</div></td>
            <td><div class="label">Displays not OK</div><div class="value">{{ (int) ($summary['not_ok'] ?? 0) }}</div></td>
            <td><div class="label">Due tasks</div><div class="value">{{ (int) ($summary['due'] ?? 0) }}</div></td>
        </tr>
    </table>

    <div class="meta">{{ (int) ($summary['no_result'] ?? 0) }} No result · {{ (int) ($summary['not_applicable'] ?? 0) }} Not applicable. Times use {{ $report['timezone'] ?? 'UTC' }}.</div>

    <h2>Displays Needing Attention</h2>
    @if(count($notOkDisplays))
    <table class="report">
        <tr><th>Display</th><th>Scope</th><th>Attention</th></tr>
        @foreach($notOkDisplays as $display)
        <tr>
            <td><strong>{{ $display['serial'] ?? '-' }}</strong><br><span class="muted">{{ $display['model'] ?? 'Unknown model' }}</span></td>
            <td>{{ $display['facility'] ?? '-' }}<br>{{ $display['workgroup'] ?? '-' }}<br><strong>{{ $display['workstation'] ?? '-' }}</strong></td>
            <td><span class="danger">{{ $display['last_error_task'] ?? '-' }}</span><br>{{ implode(', ', $display['errors'] ?? []) ?: 'No error detail available' }}</td>
        </tr>
        @endforeach
    </table>
    @else
    <div class="muted">No displays are currently marked as not OK in this facility.</div>
    @endif

    <h2>Due Tasks</h2>
    @if(count($dueTasks))
    <table class="report">
        <tr><th>Task</th><th>Display</th><th>Scope</th><th>Due Date</th></tr>
        @foreach($dueTasks as $task)
        <tr>
            <td class="danger">{{ $task['task_name'] ?? '-' }}</td>
            <td>{{ $task['display'] ?? '-' }}</td>
            <td>{{ $task['facility'] ?? '-' }}<br>{{ $task['workgroup'] ?? '-' }}<br><strong>{{ $task['workstation'] ?? '-' }}</strong></td>
            <td>{{ $task['due_at'] ?? '-' }}</td>
        </tr>
        @endforeach
    </table>
    @else
    <div class="muted">No due tasks are currently queued for this facility.</div>
    @endif
</body>
</html>
