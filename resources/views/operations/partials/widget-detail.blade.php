@php
 $resultLabels=['pass'=>'Passed','failed'=>'Failed','run_error'=>'Run error','no_result'=>'No result','not_applicable'=>'Not applicable','skipped'=>'Skipped','canceled'=>'Cancelled','excluded'=>'Excluded','unknown'=>'Not reported'];
 $scheduleLabels=['on_time'=>'Upcoming','due_today'=>'Due today','awaiting'=>'Awaiting result','overdue'=>'Overdue','no_schedule'=>'No schedule','completed'=>'Completed','not_applicable'=>'Not applicable'];
@endphp
<div class="md-detail-intro"><p>{{ $scopeLabel }}</p><small>{{ $timezone }}</small></div>
@if(in_array($widget['key'],['workstation_status','display_status'],true))
 @php $entries=$data[$widget['key']==='workstation_status'?'workstations':'displays']['entries']; @endphp
 <table class="md-detail-table"><thead><tr><th>{{ __('Device') }}</th><th>{{ __('Client-reported status') }}</th><th>{{ __('Last Sync') }}</th></tr></thead><tbody>
 @forelse($entries as $entry)<tr><td>{{ $entry['name'] }}<small>{{ $entry['serial'] }}</small></td><td>{{ __($entry['status']) }}</td><td>{{ $entry['last_sync'] ? \Carbon\CarbonImmutable::parse($entry['last_sync'])->setTimezone($timezone)->format('d M Y H:i') : __('No sync recorded') }}</td></tr>@empty<tr><td colspan="3">{{ __('No devices for this location.') }}</td></tr>@endforelse
 </tbody></table>
@elseif($widget['key']==='models_uses')
 <table class="md-detail-table"><thead><tr><th>{{ __('Display') }}</th><th>{{ __('Workstation') }}</th><th>{{ __('Usage') }}</th></tr></thead><tbody>
 @foreach($data['rows'] as $row) @php $d=$row['display']; @endphp <tr><td><a href="{{ route('lum.display.show', $d->id) }}">{{ trim($d->manufacturer.' '.$d->model) }}</a><small>{{ $d->serial }}</small></td><td>{{ $d->workstation?->name }}</td><td>{{ __(ucwords(str_replace('_',' ',$row['status']['clinical_use']))) }}</td></tr>@endforeach
 </tbody></table>
@elseif($widget['key']==='result_trend')
 <p>{{ $from }} — {{ $to }} · {{ __(':count results', ['count'=>$data['records']->count()]) }}</p>
 <table class="md-detail-table"><thead><tr><th>{{ __('Performed at') }}</th><th>{{ __('Display / Task') }}</th><th>{{ __('Result') }}</th></tr></thead><tbody>
 @forelse($data['records'] as $row)<tr><td>{{ $row->time }}</td><td><a href="{{ url('history-reports?history_id='.$row->id) }}">{{ $row->name }}</a><small>@if($row->display_id ?? null)<a href="{{ route('lum.display.show', $row->display_id) }}">{{ $row->display }}</a>@else{{ $row->display }}@endif</small></td><td>{{ __($resultLabels[$row->result]) }}</td></tr>@empty<tr><td colspan="3">{{ __('No results for these filters.') }}</td></tr>@endforelse
 </tbody></table>
@elseif($widget['key']==='usage_hours')
 <p>{{ __('Daily usage reported by PerfectLum; not hardware backlight lifetime.') }}</p>
 <table class="md-detail-table"><thead><tr><th>{{ __('Display') }}</th><th>{{ __('Usage date') }}</th><th>{{ __('Hours') }}</th></tr></thead><tbody>
 @foreach($data['rows'] as $row) @php $d=$row['display']; $usage=$data['usageByDisplay'][$d->id]??null; @endphp
 <tr><td><a href="{{ route('lum.display.show', $d->id) }}">{{ trim($d->manufacturer.' '.$d->model) }}</a><small>{{ $d->serial }}</small></td><td>{{ $usage['date']??'—' }}</td><td>{{ isset($usage['duration']) ? number_format($usage['duration'],1) : __('Not reported') }}</td></tr>
 @endforeach</tbody></table>
@elseif($widget['key']==='latest_incidents')
 <p>{{ __('Latest issues for this location (up to 30).') }}</p>
 <table class="md-detail-table"><thead><tr><th>{{ __('Issue') }}</th><th>{{ __('Status') }}</th><th>{{ __('Last reported') }}</th></tr></thead><tbody>
 @forelse($data['latestIncidents'] as $issue)<tr><td>{{ $issue->summary }}<small>{{ __(ucfirst($issue->severity)) }}</small></td><td>{{ __(ucfirst($issue->state)) }}</td><td>{{ $issue->last_seen_at ? \Carbon\CarbonImmutable::parse($issue->last_seen_at,'UTC')->setTimezone($timezone)->format('d M Y H:i') : '—' }}</td></tr>@empty<tr><td colspan="3">{{ __('No issues reported for this location.') }}</td></tr>@endforelse
 </tbody></table>
@elseif($widget['key']==='scheduled_tasks')
 <p>{{ __('Pending tasks, earliest due first. Up to 8 shown.') }}</p>
 <table class="md-detail-table"><thead><tr><th>{{ __('Task / Display') }}</th><th>{{ __('Due date') }}</th><th>{{ __('Status') }}</th></tr></thead><tbody>
 @forelse($data['scheduledTasks']['rows'] as $task)<tr><td>@if($canWrite)<a href="{{ $task['url'] }}">{{ __($task['name']) }}</a>@else{{ __($task['name']) }}@endif<small>{{ $task['display'] }} · {{ $task['serial'] }}</small></td><td>{{ $task['due_label'] }}</td><td @class(['text-sky-700' => $task['state'] === 'awaiting'])>{{ __($scheduleLabels[$task['state']] ?? 'Upcoming') }}</td></tr>@empty<tr><td colspan="3">{{ __('No pending scheduled tasks.') }}</td></tr>@endforelse
 </tbody></table>
@else
 <table class="md-detail-table"><thead><tr><th>{{ __('Display') }}</th><th>{{ __('QA Test Results') }}</th><th>{{ __('QA Schedule by Display') }}</th><th>{{ __('Last Sync') }}</th></tr></thead><tbody>
 @forelse($data['rows'] as $row) @php $d=$row['display'];$s=$row['status'];$schedule=$s['program_completed']&&$s['schedule']==='no_schedule'?'completed':$s['schedule']; @endphp
 <tr><td><a href="{{ route('lum.display.show', $d->id) }}">{{ trim($d->manufacturer.' '.$d->model) }}</a><small>{{ $d->serial }}</small></td><td>{{ __($resultLabels[$s['result']]??'Not reported') }}</td><td>{{ __($scheduleLabels[$schedule]??'Not reported') }}</td><td>{{ $s['last_connected_at'] ? \Carbon\CarbonImmutable::parse($s['last_connected_at'])->setTimezone($timezone)->format('d M Y H:i') : __('No sync recorded') }}</td></tr>
 @empty<tr><td colspan="4">{{ __('No active displays for this location.') }}</td></tr>@endforelse</tbody></table>
 <p>{{ __('Recorded checks do not certify completion of the full Acceptance or Constancy test suite.') }}</p>
@endif
