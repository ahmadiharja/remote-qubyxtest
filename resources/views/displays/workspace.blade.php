@php
    $activeMenu = 'Displays';
    $tabs = ['overview'=>'Overview', 'tasks'=>'Tasks & schedule', 'history'=>'History',
        'cal'=>'Calibration settings', 'asset'=>'Display & asset', 'log'=>'Event log'];
    $tab = request()->query('tab');
    $tab = is_string($tab) && isset($tabs[$tab]) ? $tab : 'overview';
    $displayId = (int) $identity['id'];
    $pageUrl = fn($section) => route('lum.display.show', ['id'=>$displayId, 'tab'=>$section === 'overview' ? null : $section]);
    $reportsUrl = route('history.reports', ['display_id'=>$displayId]);
    $exportUrl = route('history.reports', ['display_id'=>$displayId, 'export'=>'pdf']);
    $reportUrl = fn($id) => \App\Support\ModalNavigation::url('history', $id);
    $location = array_filter([
        'facility' => $identity['facility'], 'workgroup' => $identity['workgroup'], 'workstation' => $identity['workstation'],
    ]);
    $scheduleUrl = route('displays.scheduler', ['display_id'=>$displayId, 'status_scope'=>'all']);
    $title = $identity['model'].' · '.__($tabs[$tab]);
@endphp
@include('common.navigations.header')

<article class="lum-display-workspace pl-entity-detail" data-live-fragment="display-{{ $displayId }}-{{ $tab }}"
         data-display-id="{{ $displayId }}" data-display-name="{{ $identity['model'] }} · {{ $identity['serial'] }}"
         data-facility="{{ $identity['facilityId'] }}" data-workgroup="{{ $identity['workgroupId'] }}"
         data-workstation="{{ $identity['workstationId'] }}" data-tasks-url="{{ $pageUrl('tasks') }}">
    <header class="pl-entity-header">
        <div class="ld-identity">
            @include('common.partials.lum-monitor', ['model'=>$identity['model'], 'brand'=>$display->manufacturer ?? null])
            <div class="ld-id">
                <nav class="ld-path" aria-label="{{ __('Display location') }}">
                    <a href="{{ route('displays.management') }}">{{ __('Displays') }}</a>
                    @foreach($location as $type=>$label)
                        <i data-lucide="chevron-right"></i>
                        @if($identity[$type.'Id'])
                            <a href="{{ $type === 'workstation' ? route('lum.workstation.show', ['id'=>$identity['workstationId']]) : \App\Support\ModalNavigation::url($type, $identity[$type.'Id']) }}">{{ $label }}</a>
                        @else
                            <span>{{ $label }}</span>
                        @endif
                    @endforeach
                </nav>
                <div class="ld-device-title">
                    <h1>{{ $identity['model'] }}</h1>
                    <span class="ld-badge" data-tone="{{ $connection['tone'] }}" title="{{ $connection['explanation'] }}">
                        <i data-lucide="{{ $connection['state'] === 'online' ? 'circle-check' : 'circle-dashed' }}"></i>{{ __($connection['label']) }}
                    </span>
                </div>
                <div class="ld-meta">
                    <span>{{ __('Serial') }} <b>{{ $identity['serial'] ?: __('Unknown') }}</b></span>
                    <span>{{ __('Last contact') }} <b>{{ $connection['lastContactFormatted'] ?: __('Not reported') }}</b></span>
                    @if($excluded)<span class="ld-badge" data-tone="neutral">{{ __('Excluded from testing and calibration') }}</span>@endif
                </div>
            </div>
            <div class="ld-actions">
                <div class="ld-group">
                    <a class="ld-btn" href="{{ $canManage ? \App\Support\ModalNavigation::url('display', $displayId, 'settings') : $pageUrl('cal') }}">
                        <i data-lucide="sliders-horizontal"></i>{{ __('Display settings') }}
                    </a>
                    <a class="ld-btn" href="{{ $historyCount ? $exportUrl : $reportsUrl }}" title="{{ $historyCount ? __('Create a PDF report for this display') : __('Reports') }}">
                        <i data-lucide="file-text"></i>{{ __('Report') }}
                    </a>
                </div>
                @if($canSchedule || $canCalibrate)
                    <div class="ld-group">
                        @if($canCalibrate)
                            <button type="button" class="ld-btn" data-ld-calibrate
                                    data-url="{{ route('displays.calibration', ['facility_id'=>$identity['facilityId']]) }}"
                                    data-art="{{ asset('images/illustrations/calibration-pane-cutout-v1.webp') }}">
                                <i data-lucide="scan-line"></i>{{ __('Calibrate') }}
                            </button>
                        @endif
                        @if($canSchedule)
                            <button type="button" class="ld-btn ld-primary" data-ld-create="qa" title="{{ __('Configure a QA check for this display') }}">
                                <i data-lucide="shield-check"></i>{{ __('Run QA') }}
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        <nav class="pl-folder-tabs" aria-label="{{ __('Display sections') }}">
            @foreach($tabs as $key=>$label)
                @continue($key === 'cal')
                <a href="{{ $pageUrl($key) }}" @if($tab===$key || ($tab === 'cal' && $key === 'asset')) aria-current="page" @endif><span data-label="{{ __($label) }}">{{ __($label) }}</span></a>
            @endforeach
        </nav>
    </header>

    <div class="pl-entity-body">
    @if($tab === 'overview')
        <section class="ld-panel ld-health">
            <h2><i data-lucide="activity"></i>{{ __('Current Device Health') }}</h2>
            @include('displays.workspace-badge', ['badge'=>$health])
            <span>{{ __($health['summary']) }}</span>
            <span class="ld-zone" title="{{ __('Client last sync') }}"><i data-lucide="refresh-cw"></i>{{ __('Last sync') }} {{ $lastSync ?: __('Not reported') }} · {{ $timezone }}</span>
        </section>
        <div class="ld-overview">
            @include('displays.workspace-trends')
            @php
                $nextTask = $upcoming->first();
                $lastTask = $tasks->whereNotNull('lastTimestamp')->sortByDesc('lastTimestamp')->first();
            @endphp
            <section class="ld-panel ld-agenda">
                <div class="ld-panel-head">
                    <h2>{{ __('Tasks & schedule') }}</h2>
                    <a class="ld-link" data-pl-all-tasks href="{{ $pageUrl('tasks') }}"><i data-lucide="panel-right-open"></i>{{ __('All tasks') }}</a>
                </div>
                <div class="ld-rows">
                    @if(!$excluded)
                        <div><span>{{ __('QA program') }}</span> @include('displays.workspace-badge', ['badge'=>$qa])</div>
                        @if($nextDue || $schedule['tone'] !== 'neutral')
                            <div><span>{{ __('QA schedule') }}</span><strong>{{ $nextDue }} @include('displays.workspace-badge',['badge'=>$schedule])</strong></div>
                        @endif
                        <div>
                            <span>{{ ($nextTask['status']['key'] ?? '') === 'due' ? __('Due since') : __('Next run') }}</span>
                            @if($nextTask)
                                <button type="button" class="ld-link" data-task-information="{{ $nextTask['id'] }}" data-task-kind="{{ $nextTask['kind'] }}" title="{{ $nextTask['name'] }}">
                                    {{ $nextTask['nextRun'] ?: $nextTask['status']['label'] }}
                                </button>
                            @else
                                <strong>{{ __('Not scheduled') }}</strong>
                            @endif
                        </div>
                        <div><span>{{ __('QA policy') }}</span><strong title="{{ $policy['source'] }}">{{ $policy['name'] }}</strong></div>
                    @else
                        <p class="ld-note">{{ __('Testing is disabled for this display.') }}</p>
                    @endif
                </div>
                <div class="ld-last-task">
                    <div><span>{{ __('Last execution') }}</span><span>{{ $lastTask['lastRun'] ?? __('Not reported') }}</span></div>
                    @if($lastTask)
                        <button type="button" class="ld-link" data-task-information="{{ $lastTask['id'] }}" data-task-kind="{{ $lastTask['kind'] }}">{{ $lastTask['name'] }} <i data-lucide="chevron-right"></i></button>
                    @endif
                </div>
                <div class="ld-actions">
                    @if($canSchedule)
                        <button type="button" class="ld-btn" data-pl-add-task data-ld-create="scheduler"><i data-lucide="plus"></i>{{ __('Add task') }}</button>
                    @endif
                    <a class="ld-link" href="{{ $pageUrl('tasks') }}">{{ $canManage ? __('Manage tasks') : __('View tasks') }} <i data-lucide="arrow-right"></i></a>
                </div>
            </section>
        </div>
        @if($standalone && !$excluded)
            <div class="ld-context"><strong>{{ __('Standalone check') }}</strong>
                <a class="ld-link" href="{{ $reportUrl($standalone['historyId']) }}">{{ $standalone['name'] }}</a>
                @include('displays.workspace-badge',['badge'=>$standalone['result']])
                <span>{{ $standalone['at'] }} · {{ __('Outside the assigned QA program') }}</span>
            </div>
        @endif
        @if($qaEvidence && !$excluded && (!$standalone || $qaEvidence['historyId'] !== $standalone['historyId']))
            <div class="ld-context"><strong>{{ __('QA evidence') }}</strong>
                @if($qaEvidence['historyId'])<a class="ld-link" href="{{ $reportUrl($qaEvidence['historyId']) }}">{{ $qaEvidence['name'] }}</a>
                @else<span>{{ $qaEvidence['name'] }}</span>@endif
                <span>{{ $qaEvidence['at'] }}</span>
                @include('displays.workspace-badge', ['badge'=>$qaEvidence['result']])
            </div>
        @endif
    @endif
    @if($tab === 'overview' || $tab === 'history')
        <section class="ld-panel">
            <div class="ld-panel-head">
                <h2>{{ $tab === 'overview' ? __('Recent reports') : __('Measurement history') }} <span class="ld-total">{{ number_format($historyCount) }}</span></h2>
                <div class="ld-actions">
                    @if($tab === 'history' && $historyCount)
                        <button class="ld-link" type="button" data-ld-trends><i data-lucide="chart-no-axes-combined"></i>{{ __('Measurement trends') }}</button>
                    @endif
                    <a class="ld-link" href="{{ $reportsUrl }}">{{ __('All reports') }} <i data-lucide="arrow-right"></i></a>
                </div>
            </div>
            @if($history->isNotEmpty())
                <div class="ld-scroll">
                    <table class="ld-adaptive" aria-label="{{ __('Display reports') }}">
                        <thead><tr>
                            <th>{{ __('Measurement') }}</th><th>{{ __('GSDF deviation') }}</th><th>{{ __('L max') }}</th>
                            <th>{{ __('Result') }}</th><th><span class="sr-only">{{ __('Report') }}</span></th>
                        </tr></thead>
                        <tbody>
                        @foreach(($tab === 'overview' ? $history->take(4) : $history) as $row)
                            <tr>
                                <td data-label="{{ __('Measurement') }}">
                                    <a class="ld-link ld-test-name" href="{{ $reportUrl($row['id']) }}">{{ $row['name'] }}</a>
                                    <small>{{ $row['at'] }} @if($row['regulation']) · {{ $row['regulation'] }} @endif</small>
                                </td>
                                <td data-label="{{ __('GSDF deviation') }}">{{ $row['gsdf'] ?? '—' }}</td>
                                <td data-label="{{ __('L max') }}">{{ $row['lmax'] ?? '—' }}</td>
                                <td data-label="{{ __('Result') }}">@include('displays.workspace-badge',['badge'=>$row['result']])</td>
                                <td data-label="{{ __('Report') }}"><div class="ld-actions">
                                    <a class="ld-link" href="{{ $reportUrl($row['id']) }}">{{ __('View report') }} <i data-lucide="arrow-up-right"></i></a>
                                    <a class="ld-link" href="{{ url('histories/'.$row['id'].'/preview?download=1') }}" download aria-label="{{ __('Download PDF') }} · {{ $row['name'] }} · {{ $row['at'] }}"><i data-lucide="download"></i> PDF</a>
                                </div></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($tab === 'history' && $historyCount > $history->count())
                    <a class="ld-link ld-more" href="{{ $reportsUrl }}">{{ __('See all :count reports', ['count'=>number_format($historyCount)]) }} <i data-lucide="arrow-right"></i></a>
                @endif
            @else
                <p class="ld-empty">{{ __('No reports for this display yet.') }}</p>
            @endif
        </section>
    @elseif($tab === 'tasks')
        @include('displays.workspace-tasks')
    @elseif($tab === 'cal' || $tab === 'asset')
        @php($cal = $tab === 'cal')
        <section class="ld-panel">
            <div class="ld-panel-head">
                <h2>{{ $cal ? __('Calibration settings') : __('Display & asset') }}</h2>
                <div class="ld-actions">
                    <a class="ld-link" href="{{ $pageUrl($cal ? 'asset' : 'cal') }}">{{ $cal ? __('Display & asset') : __('Calibration settings') }} <i data-lucide="arrow-right"></i></a>
                    @if($cal && $settingsPending)<span class="ld-badge" data-tone="warning">{{ __('Changes pending sync') }}</span>@endif
                    @if(!$cal)<a class="ld-link" href="{{ route('assets.index', ['section'=>'inventory', 'workstation_id'=>$identity['workstationId'], 'search'=>$identity['serial']]) }}">{{ __('Asset inventory') }} <i data-lucide="arrow-up-right"></i></a>@endif
                    @if($canManage && (!$cal || !$calibrationPolicy['source']))
                        <a class="ld-btn" href="{{ \App\Support\ModalNavigation::url($cal ? 'workstation' : 'display', $cal ? $identity['workstationId'] : $displayId, $cal ? 'edit' : 'settings') }}">
                            <i data-lucide="settings-2"></i>{{ $cal ? __('Workstation settings') : __('Display settings') }}
                        </a>
                    @endif
                </div>
            </div>
            @if($cal)
                <div class="ld-context"><strong>{{ __('Calibration policy') }}</strong><span>{{ $calibrationPolicy['name'] }}</span>
                    @if($calibrationPolicy['source'])<span>{{ $calibrationPolicy['source'] }}</span>@endif
                    <a class="ld-link" href="{{ route('lum.workstation.show', ['id'=>$identity['workstationId']]) }}">{{ $identity['workstation'] }}</a>
                    @if($calibrationPolicy['source'])<span>{{ __('Managed by policy') }}</span>@endif
                </div>
            @endif
            <dl class="ld-facts">
                @foreach(($cal ? $settings : $asset) as $label=>$value)
                    <div><dt>{{ __($label) }}</dt><dd>{{ $value ?? '—' }}</dd></div>
                @endforeach
            </dl>
        </section>
        @if(!$cal)
            <section class="ld-panel">
                <div class="ld-panel-head"><h2>{{ __('Daily usage') }}</h2><span class="ld-total">{{ __('Last 30 days') }}</span></div>
                @if($usage)
                    <figure class="ld-usage">
                        <div class="ld-levels" aria-hidden="true"><span>24 h</span><span>12 h</span><span>0 h</span></div>
                        <div class="ld-days">
                            @foreach($usage as $day=>$hours)
                                <span style="--height:{{ round(($hours ?? 0) * 100 / 24, 3) }}%" @class(['ld-missing'=>$hours === null])
                                      title="{{ $day }} · {{ $hours === null ? __('Not reported') : $hours.' h' }}">
                                    <span class="sr-only">{{ $day }} · {{ $hours === null ? __('Not reported') : $hours.' h' }}</span>
                                </span>
                            @endforeach
                        </div>
                        <figcaption><span>{{ array_key_first($usage) }}</span><span>{{ count(array_filter($usage, 'is_numeric')) }} {{ __('days reported') }}</span><span>{{ array_key_last($usage) }}</span></figcaption>
                    </figure>
                @else
                    <p class="ld-note">{{ __('No valid daily readings in the last 30 days.') }}</p>
                @endif
            </section>
        @endif
    @elseif($tab === 'log')
        <section class="ld-panel">
            <div class="ld-panel-head"><h2>{{ __('Recent events') }}</h2></div>
            @if($events->isNotEmpty())
                <div class="ld-scroll">
                    <table aria-label="{{ __('Display event log') }}">
                        <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Event') }}</th><th>{{ __('Details') }}</th></tr></thead>
                        <tbody>
                        @foreach($events as $event)
                            <tr>
                                <td class="ld-date">{{ $event['at'] }}</td><td>{{ $event['name'] }}</td>
                                <td>@if($event['historyId'])<a class="ld-link" href="{{ $reportUrl($event['historyId']) }}">{{ $event['detail'] }} <i data-lucide="file-text"></i></a>
                                @else{{ $event['detail'] }}@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="ld-empty">{{ __('No events recorded for this display.') }}</p>
            @endif
        </section>
    @endif
    </div>
    @if($tab === 'overview')
        @include('common.partials.lum-all-tasks')
    @endif
</article>
@include('common.navigations.footer')
