@php
    $name = $station->name ?: 'Workstation #'.$station->id;
    $tabs = ['overview'=>'Overview', 'tasks'=>'Tasks & schedule', 'history'=>'History', 'client'=>'Client details', 'log'=>'Event log'];
    $reportScope = ['workstation_id'=>$station->id, 'facility_id'=>$facility->id];
    $pageUrl = fn($section) => route('lum.workstation.show', ['id'=>$station->id, 'tab'=>$section === 'overview' ? null : $section]);
    $reportUrl = fn($id) => \App\Support\ModalNavigation::url('history', $id);
    $reportsUrl = route('history.reports', $reportScope);
    $scheduleUrl = route('displays.scheduler', $reportScope + ['status_scope'=>'all']);
@endphp
@include('common.navigations.header')

<article class="lum-display-workspace lum-workstation-workspace pl-entity-detail" data-live-fragment="workstation-{{ $station->id }}-{{ $tab }}"
         data-facility="{{ $facility->id }}" data-workgroup="{{ $station->workgroup->id }}"
         data-workstation="{{ $station->id }}" data-tasks-url="{{ $pageUrl('tasks') }}">
    <header class="pl-entity-header">
        <div class="ld-identity">
            <div class="ld-id">
                <nav class="ld-path" aria-label="{{ __('Workstation location') }}">
                    <a class="ld-back-list" href="{{ route('workstations.management') }}"
                       aria-label="{{ __('Back to Workstations') }}" title="{{ __('Back to Workstations') }}">
                        <i data-lucide="chevron-left" aria-hidden="true"></i>{{ __('Workstations') }}
                    </a>
                    <i data-lucide="chevron-right"></i>
                    <a href="{{ \App\Support\ModalNavigation::url('facility', $facility->id) }}">{{ $facility->name }}</a>
                    <i data-lucide="chevron-right"></i>
                    <a href="{{ \App\Support\ModalNavigation::url('workgroup', $station->workgroup->id) }}">{{ $station->workgroup->name }}</a>
                </nav>
                <div class="ld-device-title">
                    <h1>{{ $name }}</h1>
                    <span class="ld-badge" data-tone="{{ $connection['tone'] }}" title="{{ $connection['explanation'] }}">
                        <i data-lucide="{{ $connection['state'] === 'online' ? 'circle-check' : 'circle-dashed' }}"></i>{{ __($connection['label']) }}
                    </span>
                </div>
                <div class="ld-meta">
                    <span>{{ $facts['Application'] }} {{ $version }} · {{ $displays->count() }} {{ $displays->count() === 1 ? __('display') : __('displays') }}</span>
                    <span title="{{ $timezone }}">{{ __('Last contact') }} <b>{{ $connection['lastContactFormatted'] ?: __('Not reported') }}</b></span>
                </div>
            </div>
            <div class="ld-actions">
                <div class="ld-group">
                    @if($canManage && !$previewScreens)
                        <a class="ld-btn" data-ws-configure href="{{ \App\Support\ModalNavigation::url('workstation', $station->id, 'edit') }}">
                            <i data-lucide="sliders-horizontal"></i>{{ __('Configure') }}
                        </a>
                    @endif
                    <button type="button" class="ld-btn" data-pl-map="workstation" aria-haspopup="dialog" title="{{ __('Open structure map') }}">
                        <i data-lucide="workflow" aria-hidden="true"></i>{{ __('Map') }}
                    </button>
                    <a class="ld-btn" href="{{ $reportsUrl }}">{{ __('Reports') }} <i data-lucide="files"></i></a>
                </div>
                @if($canSchedule && !$previewScreens)
                    <div class="ld-group">
                        @if($canCalibrate)
                            <button type="button" class="ld-btn" data-ws-action="calibrate"
                                    data-url="{{ route('displays.calibration', ['facility_id'=>$facility->id]) }}"
                                    data-art="{{ asset('images/illustrations/calibration-pane-cutout-v1.webp') }}">
                                <i data-lucide="scan-line"></i>{{ __('Calibrate') }}
                            </button>
                        @endif
                        <button type="button" class="ld-btn ld-primary" data-ws-action="qa">
                            <i data-lucide="shield-check"></i>{{ __('Run QA') }}
                        </button>
                    </div>
                @endif
            </div>
        </div>
        <nav class="pl-folder-tabs" aria-label="{{ __('Workstation sections') }}">
            @foreach($tabs as $key=>$label)
                <a href="{{ $pageUrl($key) }}" @if($tab===$key) aria-current="page" @endif><span data-label="{{ __($label) }}">{{ __($label) }}</span></a>
            @endforeach
        </nav>
    </header>

    <div class="pl-entity-body">
        @if($tab === 'overview')
            @include('workstations.workspace-overview')
            @include('workstations.workspace-history')
        @elseif($tab === 'history')
            @include('workstations.workspace-history')
        @elseif($tab === 'tasks')
            @include('displays.workspace-tasks')
        @elseif($tab === 'client')
            @include('workstations.workspace-client')
        @elseif($tab === 'log')
            @include('workstations.workspace-events')
        @endif
    </div>
    @if($tab === 'overview')
        @include('common.partials.lum-all-tasks', ['taskDisplayNames'=>$displayNames, 'identity'=>['name'=>$name]])
    @endif
    @if($canSchedule && !$previewScreens)
        <dialog class="ws-picker" aria-labelledby="ws-picker-title">
            <div class="ld-panel-head">
                <h2 id="ws-picker-title">{{ __('Choose a display') }}</h2>
                <button type="button" data-ws-dismiss aria-label="{{ __('Close') }}"><i data-lucide="x"></i></button>
            </div>
            @foreach($eligible as $screen)
                <button type="button" data-ws-target="{{ $screen->id }}" data-ws-label="{{ $displayNames[$screen->id] }} · {{ $screen->serial }}">
                    <i data-lucide="monitor"></i>
                    <span>{{ $displayNames[$screen->id] }} <small>{{ $screen->serial ?: __('Unknown serial') }}</small></span>
                    <i data-lucide="chevron-right"></i>
                </button>
            @endforeach
        </dialog>
    @endif
</article>
@include('common.navigations.footer')
