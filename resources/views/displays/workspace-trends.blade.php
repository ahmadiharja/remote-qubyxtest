@php
    $initialTrend = $trends['gsdf'] ? 'gsdf' : ($trends['lmax'] ? 'lmax' : 'results');
    $max = collect($months)->max(fn($m) => $m['passed'] + $m['failed']);
@endphp
<pl-display-trends class="ld-panel ld-trends">
    <div class="ld-panel-head">
        <h2>{{ __('Display trends') }}</h2>
        <div class="ld-trend-select" role="group" aria-label="{{ __('Display trends') }}">
            @foreach(['gsdf'=>'GSDF','lmax'=>'Luminance','results'=>'Pass & fail'] as $key=>$label)
                <button type="button" data-ld-metric="{{ $key }}" aria-pressed="{{ $initialTrend === $key ? 'true' : 'false' }}">{{ __($label) }}</button>
            @endforeach
        </div>
    </div>
    @foreach($trends as $key=>$trend)
        @php($metric = $key === 'gsdf' ? __('GSDF deviation') : __('Maximum luminance'))
        <div data-trend="{{ $key }}" @if($initialTrend !== $key) hidden @endif>
            @if($trend)
                <div class="ld-reading">
                    <div><strong>{{ $trend['latest']['label'] }}</strong>{{ $metric }}</div>
                    <div><b>{{ $trend['latest']['at'] }}</b>{{ trans_choice('{1} :count reading|[2,*] :count readings', count($trend['points'])) }}</div>
                </div>
                <div class="ld-plot" role="group" aria-label="{{ $metric }}">
                    @for($i = 0; $i <= 4; $i++)
                        <span class="ld-tick" style="top:{{ $i*25 }}%" aria-hidden="true">{{ round((4-$i)*$trend['step'], 2) }}{{ $key === 'gsdf' ? '%' : '' }}</span>
                    @endfor
                    @if(count($trend['points']) > 1)
                        <svg class="ld-trace" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                            <defs>
                                <linearGradient id="ld-area-{{ $displayId }}-{{ $key }}" x1="0%" x2="0%" y1="0%" y2="100%">
                                    <stop offset="0%" stop-color="#0088c4" stop-opacity=".2"/>
                                    <stop offset="100%" stop-color="#0088c4" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                            <polygon points="0,100 {{ implode(' ', $trend['line']) }} 100,100" fill="url(#ld-area-{{ $displayId }}-{{ $key }})"/>
                            <polyline points="{{ implode(' ', $trend['line']) }}" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke" fill="none"/>
                        </svg>
                    @endif
                    @foreach($trend['points'] as $point)
                        @php($reading = $metric.' · '.$point['label'].' · '.$point['at'])
                        <a class="ld-point" href="{{ $reportUrl($point['id']) }}" style="left:{{ $point['x'] }}%;top:{{ $point['y'] }}%"
                           aria-label="{{ __('View report') }} · {{ $reading }}" title="{{ $reading }}"></a>
                        <span class="ld-time" style="left:{{ $point['x'] }}%" aria-hidden="true">{{ $point['day'] }}<br>{{ $point['time'] }}</span>
                    @endforeach
                </div>
            @else
                <p class="ld-empty">{{ __('No :metric readings in recent reports.', ['metric'=>$metric]) }}</p>
            @endif
        </div>
    @endforeach
    <div data-trend="results" @if($initialTrend !== 'results') hidden @endif>
        @if($max)
            <div class="ld-legend"><span>{{ __('Passed') }}</span><span>{{ __('Failed') }}</span></div>
            <div class="ld-chart" role="list" aria-label="{{ __('Monthly results') }}">
                @foreach($months as $month)
                    @php($total = $month['passed'] + $month['failed'])
                    <div role="listitem" aria-label="{{ $month['label'] }} · {{ $month['passed'] }} {{ __('passed') }}, {{ $month['failed'] }} {{ __('failed') }}">
                        <div class="ld-column">
                            <strong>{{ $month['passed'] }}<span> / {{ $total }}</span></strong>
                            <span class="ld-fail" style="height:{{ 100*$month['failed']/$max }}%"></span>
                            <span class="ld-pass" style="height:{{ 100*$month['passed']/$max }}%"></span>
                        </div>
                        <span>{{ $month['label'] }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="ld-empty">{{ __('No scored results in the last four months.') }}</p>
        @endif
    </div>
</pl-display-trends>
