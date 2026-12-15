<div class="ws-overview">
    <section class="ld-panel">
        <div class="ld-panel-head">
            <h2>{{ __('Connected displays') }}</h2>
            <a class="ld-link" href="{{ route('assets.index', ['section'=>'inventory'] + $reportScope) }}">{{ __('Asset inventory') }} <i data-lucide="arrow-right"></i></a>
        </div>
        @if($displays->isNotEmpty())
            <div class="ws-network">
                <div class="ws-hub"><i data-lucide="computer"></i>{{ $name }}</div>
                <div class="ws-screens" data-count="{{ $displays->count() }}">
                    @foreach($displays as $screen)
                        @php
                            $test = $latestTests->get($screen->id);
                            $label = $displayNames[$screen->id];
                        @endphp
                        <div class="ws-screen">
                            <a class="ws-display" href="{{ route('lum.display.show', $screen->id) }}">
                                @include('common.partials.lum-monitor', ['model'=>$label, 'brand'=>$screen->manufacturer])
                                <strong>{{ $label }}</strong>
                                <small>{{ $screen->serial ?: __('Unknown serial') }}</small>
                            </a>
                            <div class="ws-test">
                                @if($excluded->has($screen->id))
                                    <span class="ld-badge" data-tone="neutral">{{ __('Excluded') }}</span>
                                @elseif($test)
                                    {{ __('Latest test') }}
                                    <a class="ld-badge" href="{{ $reportUrl($test['id']) }}" data-tone="{{ $test['passed'] ? 'success' : 'danger' }}"
                                       title="{{ $test['name'] }} · {{ \App\Services\Operations\TaskSyncPresentation::time($test['timestamp'], $timezone, true) }}">
                                        <i data-lucide="{{ $test['passed'] ? 'circle-check' : 'circle-alert' }}"></i>{{ $test['passed'] ? __('Passed') : __('Failed') }}
                                    </a>
                                @else
                                    <span class="ld-badge" data-tone="neutral">{{ __('No test results') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <p class="ld-empty">{{ __('No displays have been reported by this workstation.') }}</p>
        @endif
    </section>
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
            @if($canSchedule)
                <button type="button" class="ld-btn ld-primary" data-pl-add-task data-ws-action="scheduler"><i data-lucide="plus"></i>{{ __('Add task') }}</button>
            @endif
            <a class="ld-link" data-pl-all-tasks href="{{ $pageUrl('tasks') }}"><i data-lucide="panel-right-open"></i>{{ __('All tasks') }}</a>
        </div>
    </section>
</div>
