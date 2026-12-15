@php
    $count = $previewScreens ? 9 : $displays->count();
    $carousel = $count > 2;
@endphp
<section class="ld-panel ws-connected">
    <div class="ld-panel-head">
        <h2 id="ws-connected-title">{{ __('Connected displays') }}</h2>
        @if($previewScreens)
            <span class="ws-preview">{{ __(':count simulated displays', ['count'=>$count]) }}</span>
            <a class="ld-link" href="{{ $pageUrl('overview') }}">{{ __('Exit preview') }} <i data-lucide="x"></i></a>
        @else
            <div class="ws-connected-actions">
                @if($canPreviewScreens)
                    <a class="ld-link" href="{{ route('lum.workstation.show', ['id'=>$station->id, 'preview'=>'displays']) }}">
                        {{ __('Preview 9 displays') }}
                    </a>
                @endif
                <a class="ld-link" href="{{ route('assets.index', ['section'=>'inventory'] + $reportScope) }}">{{ __('Asset inventory') }} <i data-lucide="arrow-right"></i></a>
            </div>
        @endif
    </div>
    @if($count)
        <pl-screen-carousel @class(['ws-network', 'ws-carousel'=>$carousel]) aria-labelledby="ws-connected-title"
                            @if($carousel) role="group" aria-roledescription="{{ __('carousel') }}" @endif>
            <div class="ws-hub"><i data-lucide="computer"></i>{{ $name }}</div>
            <div class="ws-screens" data-count="{{ $count }}"
                 @if($carousel) tabindex="0" role="group" aria-label="{{ __('Browse displays with left and right arrows') }}" @endif>
                @for($index = 0; $index < $count; $index++)
                    @php
                        $screen = $displays[$index % $displays->count()];
                        $label = $displayNames[$screen->id];
                        $test = $latestTests->get($screen->id);
                    @endphp
                    <div class="ws-screen" data-screen="{{ $previewScreens ? 'demo-'.$index : $screen->id }}">
                        <div class="ws-screen-body">
                            @if($previewScreens)
                                <div class="ws-display">
                                    @include('common.partials.lum-monitor', ['model'=>$label, 'brand'=>$screen->manufacturer])
                                    <strong>{{ $label }}</strong>
                                    <small>{{ __('Demo') }} · {{ sprintf('%02d', $index + 1) }}</small>
                                </div>
                                <div class="ws-test">
                                    {{ __('Sample test') }}
                                    <span class="ld-badge" data-tone="success"><i data-lucide="circle-check"></i>{{ __('Passed') }}</span>
                                </div>
                            @else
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
                            @endif
                        </div>
                    </div>
                @endfor
            </div>
            @if($carousel)
                <button type="button" class="ws-slide-prev" aria-label="{{ __('Previous display') }}"><i data-lucide="chevron-left"></i></button>
                <button type="button" class="ws-slide-next" aria-label="{{ __('Next display') }}"><i data-lucide="chevron-right"></i></button>
                <output class="ws-position" aria-atomic="true"></output>
            @endif
        </pl-screen-carousel>
    @else
        <p class="ld-empty">{{ __('No displays have been reported by this workstation.') }}</p>
    @endif
</section>
