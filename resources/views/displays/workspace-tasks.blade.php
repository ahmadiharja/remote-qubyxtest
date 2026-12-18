<section class="ld-panel" data-pl-task-list>
    <div class="ld-panel-head">
        <h2>{{ __('Tasks & schedule') }} <span class="ld-total">{{ number_format($tasks->count()) }}</span></h2>
        <div class="ld-actions">
            @if($canManage && !$policyMode)<a class="ld-link" href="{{ $scheduleUrl }}">{{ __('Open Scheduler') }} <i data-lucide="arrow-up-right"></i></a>@endif
            @if($canSchedule)<button type="button" class="ld-btn" data-pl-add-task @if(isset($displayNames)) data-ws-action="scheduler" @else data-ld-create="scheduler" @endif><i data-lucide="plus"></i>{{ __('Add task') }}</button>@endif
        </div>
    </div>
    @if($tasks->isNotEmpty())
        @php($hasReports = $tasks->contains(fn ($task) => !empty($task['historyId'])))
        <div class="ld-scroll">
            <table class="ld-adaptive" aria-label="{{ __('Tasks & schedule') }}">
                <thead><tr><th>{{ __('Task') }}</th><th>{{ __('Schedule') }}</th><th>{{ __('Status') }}</th><th>{{ __('Last execution') }}</th><th>{{ __('Next run') }}</th><th>{{ __('Measurement') }}</th>
                    @if($hasReports)<th class="ld-report-cell">{{ __('Report') }}</th>@endif
                </tr></thead>
                <tbody>
                @foreach($tasks as $task)
                    <tr>
                        <td data-label="{{ __('Task') }}"><button type="button" class="ld-link" data-task-information="{{ $task['id'] }}" data-task-kind="{{ $task['kind'] }}">{{ $task['name'] }}</button>
                            @if(isset($displayNames))<small>{{ $displayNames[$task['displayId']] ?? __('Unknown display') }}</small>@endif
                            <small>{{ $task['source'] }} · #{{ $task['id'] }}</small></td>
                        <td data-label="{{ __('Schedule') }}">{{ $task['frequency'] }} <small>{{ $task['activation']['label'] }}</small></td>
                        <td data-label="{{ __('Status') }}">@include('displays.workspace-badge',['badge'=>$task['status']])</td>
                        <td data-label="{{ __('Last execution') }}" class="ld-date">{{ $task['lastRun'] ?: '—' }}
                            <small>{{ $task['result']['label'] }}</small>
                        </td>
                        <td data-label="{{ __('Next run') }}" class="ld-date">
                            @if($task['status']['key'] === 'due')<small>{{ __('Due since') }}</small>@endif
                            {{ $task['nextRun'] ?: '—' }}
                        </td>
                        <td data-label="{{ __('Measurement') }}">
                            @if($task['outcome'])
                                @include('displays.workspace-badge',['badge'=>$task['outcome']])
                            @elseif($task['lastRun'])
                                <small>{{ __('No linked report') }}</small>
                            @else
                                —
                            @endif
                        </td>
                        @if($hasReports)
                            <td class="ld-report-cell" data-label="{{ __('Report') }}">@if($task['historyId'])
                                @include('displays.report-row-actions', ['historyId' => $task['historyId'], 'label' => $task['name']])
                            @endif</td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="ld-empty">{{ __('No tasks for this display yet.') }}</p>
    @endif
</section>
