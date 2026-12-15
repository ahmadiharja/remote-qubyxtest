<div class="ws-overview">
    @include('workstations.connected-displays')
    <section class="ld-panel ws-activity">
        <div class="ld-panel-head">
            <h2>{{ __('Client activity') }}</h2>
            <a class="ld-link" href="{{ $pageUrl('log') }}">{{ __('Event log') }} <i data-lucide="arrow-right"></i></a>
        </div>
        <dl>
            <div><dt>{{ __('Last sync') }}</dt><dd title="{{ $timezone }}">{{ $clientSync ?: __('Not reported') }}</dd></div>
            @foreach(['Sync interval', 'Task mode', 'Graphics board'] as $fact)
                @if($fact !== 'Graphics board' || filled($facts[$fact]))
                    <div><dt>{{ __($fact) }}</dt><dd>{{ filled($facts[$fact]) ? $facts[$fact] : __('Not reported') }}</dd></div>
                @endif
            @endforeach
            <div>
                <dt>{{ $upcoming && $upcoming['dueTimestamp'] < now()->timestamp ? __('Due since') : __('Next run') }}</dt>
                <dd>
                    @if($upcoming)
                        <button type="button" class="ld-link" title="{{ $upcoming['name'] }} · {{ $displayNames[$upcoming['displayId']] }}"
                                data-task-information="{{ $upcoming['id'] }}" data-task-kind="{{ $upcoming['kind'] }}">
                            {{ \App\Services\Operations\TaskSyncPresentation::time($upcoming['dueTimestamp'], $timezone, true) }}
                        </button>
                    @else
                        {{ __('Not scheduled') }}
                    @endif
                </dd>
            </div>
        </dl>
        <div class="ld-actions">
            @if($canSchedule && !$previewScreens)
                <button type="button" class="ld-btn ld-primary" data-pl-add-task data-ws-action="scheduler"><i data-lucide="plus"></i>{{ __('Add task') }}</button>
            @endif
            <a class="ld-link" data-pl-all-tasks href="{{ $pageUrl('tasks') }}"><i data-lucide="panel-right-open"></i>{{ __('All tasks') }}</a>
        </div>
    </section>
</div>
