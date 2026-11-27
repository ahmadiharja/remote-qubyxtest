@component('mail::message')
# Daily report: {{ $facilityName }}

@php
    $summary = $report['summary'] ?? [];
    $dateLabel = $report['date_label'] ?? now()->format('d M Y');
    $okCount = (int) ($summary['ok'] ?? 0);
    $notOkCount = (int) ($summary['not_ok'] ?? 0);
    $performedCount = (int) ($summary['performed'] ?? 0);
    $pendingCount = (int) ($summary['pending'] ?? 0);
    $dueCount = (int) ($summary['due'] ?? 0);
    $totalDisplays = (int) ($summary['total_displays'] ?? ($okCount + $notOkCount));
    $notOkDisplays = $report['not_ok_displays'] ?? [];
    $performedTasks = $report['performed_tasks'] ?? [];
    $pendingTasks = $report['pending_tasks'] ?? [];
    $dueTasks = $report['due_tasks'] ?? [];
@endphp

Hello,

Here is your daily operational snapshot for **{{ $facilityName }}** on **{{ $dateLabel }}**.

@component('mail::panel')
**Displays monitored:** {{ $totalDisplays }}  
**Displays OK:** {{ $okCount }}  
**Displays not OK:** {{ $notOkCount }}  
**Tasks currently due:** {{ $dueCount }}  
**Tasks performed today:** {{ $performedCount }}  
**Tasks still pending today:** {{ $pendingCount }}
@endcomponent

@if($notOkCount > 0)
## Displays needing attention
@foreach($notOkDisplays as $display)
- **{{ $display['serial'] ?? '-' }}** ({{ $display['model'] ?? 'Unknown model' }})  
  Facility: {{ $display['facility'] ?? '-' }}  
  Workgroup: {{ $display['workgroup'] ?? '-' }}  
  Workstation: {{ $display['workstation'] ?? '-' }}  
  Last error task: {{ $display['last_error_task'] ?? '-' }}  
  Errors: {{ implode(', ', $display['errors'] ?? []) ?: 'No error detail available' }}
@endforeach
@else
## Displays needing attention
No displays are currently marked as not OK in this facility.
@endif

@if(count($dueTasks))
## Due tasks
@component('mail::table')
| Task | Display | Scope | Due date |
| :--- | :------ | :---- | :------- |
@foreach($dueTasks as $task)
| {{ $task['task_name'] ?? '-' }} | {{ $task['display'] ?? '-' }} | {{ ($task['workgroup'] ?? '-') . ' / ' . ($task['workstation'] ?? '-') }} | {{ $task['due_at'] ?? '-' }} |
@endforeach
@endcomponent
@else
## Due tasks
No due tasks are currently queued for this facility.
@endif

@if(count($performedTasks))
## Tasks completed today
@component('mail::table')
| Task | Display | Workstation | Performed | Next due |
| :--- | :------ | :---------- | :-------- | :------- |
@foreach($performedTasks as $task)
| {{ $task['task_name'] ?? '-' }} | {{ $task['display'] ?? '-' }} | {{ $task['workstation'] ?? '-' }} | {{ $task['performed_on'] ?? '-' }} | {{ $task['next_due'] ?? '-' }} |
@endforeach
@endcomponent
@else
## Tasks completed today
No completed calibration or QA tasks were recorded today.
@endif

@if(count($pendingTasks))
## Tasks still pending
@component('mail::table')
| Task | Display | Workstation | Scheduled for |
| :--- | :------ | :---------- | :------------ |
@foreach($pendingTasks as $task)
| {{ $task['task_name'] ?? '-' }} | {{ $task['display'] ?? '-' }} | {{ $task['workstation'] ?? '-' }} | {{ $task['scheduled_for'] ?? '-' }} |
@endforeach
@endcomponent
@else
## Tasks still pending
No overdue or still-pending tasks were found for today.
@endif

Regards,  
PerfectLum
@endcomponent
