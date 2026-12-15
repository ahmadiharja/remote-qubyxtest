@php
    $assetSections = [
        'Display details' => [
            'icon' => 'monitor',
            'fields' => ['Model', 'Serial number', 'Resolution', 'Clinical use', 'Internal sensor', 'PerfectLum version'],
            'link' => 'Calibration settings',
            'url' => $pageUrl('cal'),
        ],
        'Asset record' => [
            'icon' => 'box',
            'fields' => ['Inventory number', 'Workstation', 'Backlight counter', 'Purchase date', 'Installation date', 'Warranty end'],
            'link' => 'Asset inventory',
            'url' => route('assets.index', ['section'=>'inventory', 'workstation_id'=>$identity['workstationId'], 'search'=>$identity['serial']]),
        ],
    ];
@endphp
<div class="ld-asset">
    <div class="ld-panel ld-asset-summary">
        @foreach($assetSections as $heading=>$section)
            <section>
                <div class="ld-asset-head">
                    <h2><i data-lucide="{{ $section['icon'] }}" aria-hidden="true"></i>{{ __($heading) }}</h2>
                    <a class="ld-link" href="{{ $section['url'] }}">{{ __($section['link']) }} <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
                </div>
                <dl>
                    @foreach($section['fields'] as $label)
                        @php
                            $value = $label === 'Workstation' ? $identity['workstation'] : $asset[$label];
                            if (blank($value)) $value = 'Not reported';
                            $missing = in_array($value, ['Not reported', 'Not recorded', 'Unassigned', '—'], true);
                        @endphp
                        <div>
                            <dt>{{ __($label) }}</dt>
                            <dd @class(['ld-asset-muted'=>$missing])>
                                @if($label === 'Workstation' && !$missing)
                                    <a class="ld-link" href="{{ route('lum.workstation.show', ['id'=>$identity['workstationId']]) }}">
                                        {{ $value }} <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                                    </a>
                                @else
                                    {{ $missing ? __($value) : $value }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>
    <section class="ld-panel ld-asset-usage">
        <div class="ld-asset-head">
            <h2><i data-lucide="activity" aria-hidden="true"></i>{{ __('Daily usage') }}</h2>
            <span class="ld-total">{{ __('Last 30 days') }}</span>
        </div>
        @if($usage)
            <figure class="ld-usage">
                <div class="ld-levels" aria-hidden="true"><span>24 h</span><span>12 h</span><span>0 h</span></div>
                <div class="ld-days" role="group" aria-label="{{ __('Daily display usage in hours') }}"
                     x-data="{ active: $el.firstElementChild }"
                     x-on:focusin="active.tabIndex = -1; active = $event.target; active.tabIndex = 0"
                     x-on:keydown.left.prevent="$event.target.previousElementSibling?.focus()"
                     x-on:keydown.right.prevent="$event.target.nextElementSibling?.focus()"
                     x-on:keydown.home.prevent="$el.firstElementChild.focus()"
                     x-on:keydown.end.prevent="$el.lastElementChild.focus()">
                    @foreach($usage as $day=>$hours)
                        <span role="img" tabindex="{{ $loop->first ? 0 : -1 }}" @class(['ld-missing'=>$hours === null])
                              aria-label="{{ $day }} · {{ $hours === null ? __('Not reported') : $hours.' h' }}"
                              style="--height:{{ round(($hours ?? 0) * 100 / 24, 3) }}%"></span>
                    @endforeach
                </div>
                <figcaption>
                    <span>{{ array_key_first($usage) }}</span>
                    <b>{{ trans_choice('{1} :count day reported|[2,*] :count days reported', count(array_filter($usage, 'is_numeric'))) }}</b>
                    <span>{{ array_key_last($usage) }}</span>
                </figcaption>
            </figure>
        @else
            <p class="ld-note"><i data-lucide="info" aria-hidden="true"></i>{{ __('No valid daily readings in the last 30 days.') }}</p>
        @endif
    </section>
</div>
