@php
    // Use the same scoped records and viewer clock as Tasks & schedule.
    $timeline = $tasks->sortBy(fn ($task) => [
        $task['dueTimestamp'] ?? PHP_INT_MAX,
        -($task['lastTimestamp'] ?? 0),
        -$task['id'],
    ]);
@endphp
<dialog class="pl-task-drawer" aria-labelledby="pl-task-heading">
    <header>
        <div>
            <h2 id="pl-task-heading">{{ __('Tasks & schedule') }}</h2>
            <p>{{ $identity['model'] ?? $identity['name'] ?? '' }}</p>
        </div>
        <button type="button" autofocus data-pl-close aria-label="{{ __('Close') }}"><i data-lucide="x"></i></button>
    </header>
    <div class="pl-task-filters" role="group" aria-label="{{ __('Filter tasks') }}">
        @foreach(['all'=>'All', 'task'=>'Calibration & scheduler', 'qa_task'=>'QA program'] as $kind=>$caption)
            <button type="button" data-pl-kind="{{ $kind }}" aria-pressed="{{ $kind === 'all' ? 'true' : 'false' }}">{{ __($caption) }}</button>
        @endforeach
    </div>
    <div class="pl-task-stream">
        <ol>
            @foreach($timeline as $task)
            <li data-pl-timeline="{{ $task['kind'] }}">
                <button type="button" data-pl-inspect="{{ $task['id'] }}" data-task-kind="{{ $task['kind'] }}">
                    <span class="pl-task-time">
                        @if($task['dueTimestamp'] && $task['nextRun'])
                            {{ $task['status']['key'] === 'due' ? __('Due since') : __('Next run') }}
                            <strong>{{ $task['nextRun'] }}</strong>
                        @elseif($task['lastRun'])
                            {{ __('Last execution') }}
                            <strong>{{ $task['lastRun'] }}</strong>
                        @else
                            {{ __('No execution') }}
                        @endif
                    </span>
                    <span class="pl-task-title">
                        <strong>{{ $task['name'] }}</strong>
                        @if(isset($taskDisplayNames[$task['displayId']]))
                            <span>{{ $taskDisplayNames[$task['displayId']] }}</span>
                        @endif
                        <span>{{ __($task['frequency']) }} · {{ __($task['activation']['label']) }} · #{{ $task['id'] }}</span>
                        @include('displays.workspace-badge', ['badge'=>$task['status']])
                    </span>
                    <i data-lucide="chevron-right"></i>
                </button>
            </li>
            @endforeach
        </ol>
        <p class="pl-task-empty" role="status" @if($tasks->isNotEmpty()) hidden @endif>{{ __('No matching tasks') }}</p>
    </div>
    <footer>
        <button type="button" data-pl-close>{{ __('Close') }}</button>
        <a href="{{ $pageUrl('tasks') }}">{{ __('Manage tasks') }} <i data-lucide="arrow-right"></i></a>
    </footer>
</dialog>
