@php
 $summary = $data['scheduledTasks'];
 $hasAwaiting = !empty($summary['counts']['awaiting']);
 $taskStates = ['overdue'=>'Overdue'];
 if ($hasAwaiting) $taskStates['awaiting'] = 'Awaiting result';
 $taskStates += ['due_today'=>'Due today','upcoming'=>'Upcoming'];
@endphp
<div class="md-scheduled-summary" aria-label="{{ __('Pending task counts') }}" @style(['grid-template-columns:repeat(2,minmax(0,1fr))' => $hasAwaiting])>
 @foreach($taskStates as $state=>$label)
 <div><span>{{ __($label) }}</span><strong data-task-count="{{ $state }}" @class(['text-sky-700' => $state === 'awaiting'])>{{ $summary['counts'][$state] }}</strong></div>
 @endforeach
</div>
<ul class="md-scheduled-list">@forelse($summary['rows'] as $task)<li>
 @if($canWrite)<a href="{{ $task['url'] }}" class="md-scheduled-row">@else<div class="md-scheduled-row">@endif
 <div class="md-scheduled-main"><span class="md-scheduled-name">{{ __($task['name']) }}</span><span class="md-scheduled-display">{{ $task['display'] }} · {{ $task['serial'] }}</span><small>{{ __($task['kind']) }} · {{ $task['workstation'] }}</small></div><div class="md-scheduled-due"><span @class(['md-scheduled-state','text-sky-700' => $task['state'] === 'awaiting']) data-state="{{ $task['state'] }}">{{ __($taskStates[$task['state']]) }}</span><time datetime="{{ $task['due_iso'] }}">{{ $task['due_label'] }}</time></div>
 @if($canWrite)</a>@else</div>@endif
 </li>@empty<li class="md-empty-copy">{{ __('No pending scheduled tasks.') }}</li>@endforelse</ul>
@if($summary['total']>8)<p class="md-note">{{ __('Showing the earliest 8 of :count tasks.',['count'=>$summary['total']]) }}</p>@endif
@if($summary['startup'])<p class="md-note">{{ __(':count tasks run when the PC starts.',['count'=>$summary['startup']]) }}</p>@endif
@if($summary['unknown'])<p class="md-note">{{ __(':count tasks have no reported due date.',['count'=>$summary['unknown']]) }}</p>@endif
@if($summary['activation_unknown']??0)<p class="md-note">{{ __(':count tasks have an unconfirmed enabled state.',['count'=>$summary['activation_unknown']]) }}</p>@endif
