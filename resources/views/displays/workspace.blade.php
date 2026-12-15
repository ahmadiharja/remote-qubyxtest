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

<article class="lum-display-workspace" data-live-fragment="display-{{ $displayId }}-{{ $tab }}"
         data-display-id="{{ $displayId }}" data-display-name="{{ $identity['model'] }} · {{ $identity['serial'] }}"
         data-facility="{{ $identity['facilityId'] }}" data-workgroup="{{ $identity['workgroupId'] }}"
         data-workstation="{{ $identity['workstationId'] }}" data-tasks-url="{{ $pageUrl('tasks') }}">
    <nav class="ld-path" aria-label="{{ __('Display location') }}">
        <a href="{{ route('displays.management') }}"><i data-lucide="arrow-left"></i>{{ __('Displays') }}</a>
        @foreach($location as $type=>$label)
            <i data-lucide="chevron-right"></i>
            @if($identity[$type.'Id'])
                <a href="{{ $type === 'workstation' ? route('lum.workstation.show', ['id'=>$identity['workstationId']]) : \App\Support\ModalNavigation::url($type, $identity[$type.'Id']) }}">{{ $label }}</a>
            @else
                <span>{{ $label }}</span>
            @endif
        @endforeach
    </nav>
    <div class="ld-heading">
        <div class="ld-id">
            <h1>{{ $identity['model'] }}</h1>
            <div class="ld-meta">
                <span>{{ __('Serial') }} <b>{{ $identity['serial'] ?: __('Unknown') }}</b></span>
                <span class="ld-contact" data-tone="{{ $connection['tone'] }}">{{ $connection['label'] }}</span>
                <span>{{ __('Server last contact') }} {{ $connection['lastContactFormatted'] ?: __('Not reported') }}</span>
                <span>{{ __('Client last sync') }} {{ $lastSync ?: __('Not reported') }}</span>
            </div>
        </div>
        <div class="ld-actions">
            @if($canCalibrate)
                <button type="button" class="ld-btn ld-primary" data-ld-calibrate
                        data-url="{{ route('displays.calibration', ['facility_id'=>$identity['facilityId']]) }}"
                        data-art="{{ asset('images/illustrations/calibration-pane-cutout-v1.webp') }}">
                    <i data-lucide="crosshair"></i>{{ __('Calibrate') }}
                </button>
            @endif
            @if($canSchedule)
                <button type="button" class="ld-btn" data-ld-create="qa" title="{{ __('Configure a QA check for this display') }}">
                    <i data-lucide="shield-check"></i>{{ __('Run QA') }}
                </button>
            @endif
            @if($historyCount)
                <a class="ld-btn {{ $canCalibrate ? '' : 'ld-primary' }}" href="{{ $exportUrl }}" title="{{ __('Create a PDF report for this display') }}">
                    <i data-lucide="file-text"></i>{{ __('Report') }}
                </a>
            @else
                <a class="ld-btn" href="{{ $reportsUrl }}"><i data-lucide="files"></i>{{ __('Reports') }}</a>
            @endif
        </div>
    </div>
    <div class="ld-statuses">
        @if($excluded)
            <span class="ld-badge" data-tone="neutral">{{ __('Excluded from testing and calibration') }}</span>
        @else
            <span>{{ __('QA result') }} @include('displays.workspace-badge', ['badge'=>$qa])</span>
            <span>{{ __('QA schedule') }} @include('displays.workspace-badge', ['badge'=>$schedule])</span>
            @if($nextDue)<span>{{ __('Next QA') }} <strong>{{ $nextDue }}</strong></span>@endif
        @endif
        <span class="ld-zone"><i data-lucide="clock-3"></i>{{ $timezone }}</span>
    </div>
    <nav class="ld-tabs" aria-label="{{ __('Display sections') }}">
        @foreach($tabs as $key=>$label)
            <a href="{{ $pageUrl($key) }}" @if($tab===$key) aria-current="page" @endif>{{ __($label) }}</a>
        @endforeach
    </nav>

    @if($tab === 'overview')
        <div class="ld-overview">
            <section class="ld-panel">
                <div class="ld-panel-head">
                    <h2>{{ __('Calibration and QA results') }}</h2>
                    <div class="ld-legend"><span>{{ __('Passed') }}</span><span>{{ __('Failed') }}</span></div>
                </div>
                @php($max = collect($months)->max(fn($m) => $m['passed']+$m['failed']))
                @if($max)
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
            </section>
            <section class="ld-panel ld-agenda">
                <div class="ld-panel-head"><h2>{{ __('Next tasks') }}</h2>
                    <a class="ld-link" href="{{ $pageUrl('tasks') }}">{{ __('All tasks') }} <i data-lucide="arrow-right"></i></a>
                </div>
                <div class="ld-rows">
                    @forelse($upcoming->take(3) as $task)
                        <div>
                            <button type="button" class="ld-link" data-task-information="{{ $task['id'] }}" data-task-kind="{{ $task['kind'] }}">{{ $task['name'] }}</button>
                            <span data-tone="{{ $task['status']['tone'] }}">@if($task['status']['key'] === 'due'){{ __('Due since') }} @endif{{ $task['nextRun'] ?: $task['status']['label'] }}</span>
                        </div>
                    @empty
                        <p class="ld-note">{{ $excluded ? __('Testing is disabled for this display.') : __('No upcoming tasks reported.') }}</p>
                    @endforelse
                </div>
                <div class="ld-policy">
                    <i data-lucide="list-checks"></i><div><span>{{ __('QA policy') }}</span><strong>{{ $policy['name'] }}</strong>
                    @if($policy['source'])<small>{{ $policy['source'] }}</small>@endif</div>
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
                <h2>{{ $tab === 'overview' ? __('Recent results') : __('Measurement history') }}</h2>
                <div class="ld-actions">
                    @if($tab === 'history' && $historyCount)
                        <button class="ld-link" type="button" data-ld-trends><i data-lucide="chart-no-axes-combined"></i>{{ __('Measurement trends') }}</button>
                    @endif
                    <a class="ld-link" href="{{ $reportsUrl }}">{{ __('All reports') }} ({{ number_format($historyCount) }}) <i data-lucide="arrow-right"></i></a>
                </div>
            </div>
            @if($history->isNotEmpty())
                <div class="ld-scroll">
                    <table class="ld-adaptive" aria-label="{{ __('Display reports') }}">
                        <thead><tr><th>{{ __('Performed') }}</th><th>{{ __('Test') }}</th><th>{{ __('Result') }}</th>
                            @if($tab === 'history')<th>{{ __('L max') }}</th><th>{{ __('GSDF deviation') }}</th>@endif
                            <th>{{ __('Report') }}</th>
                        </tr></thead>
                        <tbody>
                        @foreach(($tab === 'overview' ? $history->take(4) : $history) as $row)
                            <tr>
                                <td data-label="{{ __('Performed') }}" class="ld-date">{{ $row['at'] }}</td>
                                <td data-label="{{ __('Test') }}"><a class="ld-link" href="{{ $reportUrl($row['id']) }}">{{ $row['name'] }}</a>
                                    @if($tab === 'history' && $row['regulation'])<small>{{ $row['regulation'] }}</small>@endif
                                </td>
                                <td data-label="{{ __('Result') }}">@include('displays.workspace-badge',['badge'=>$row['result']])</td>
                                @if($tab === 'history')<td data-label="{{ __('L max') }}">{{ $row['lmax'] ?? '—' }}</td><td data-label="{{ __('GSDF deviation') }}">{{ $row['gsdf'] ?? '—' }}</td>@endif
                                <td data-label="{{ __('Report') }}"><div class="ld-actions">
                                    <a class="ld-link" href="{{ $reportUrl($row['id']) }}">{{ __('View report') }}</a>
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
        <section class="ld-panel">
            <div class="ld-panel-head">
                <h2>{{ __('Tasks & schedule') }} <span class="ld-total">{{ number_format($tasks->count()) }}</span></h2>
                <div class="ld-actions">
                    @if($canManage && !$policyMode)<a class="ld-link" href="{{ $scheduleUrl }}">{{ __('Open Scheduler') }} <i data-lucide="arrow-up-right"></i></a>@endif
                    @if($canSchedule)<button type="button" class="ld-btn" data-ld-create="scheduler"><i data-lucide="plus"></i>{{ __('Add task') }}</button>@endif
                </div>
            </div>
            @if($tasks->isNotEmpty())
                <div class="ld-scroll">
                    <table class="ld-adaptive" aria-label="{{ __('Tasks & schedule') }}">
                        <thead><tr><th>{{ __('Task') }}</th><th>{{ __('Schedule') }}</th><th>{{ __('Status') }}</th><th>{{ __('Last execution') }}</th><th>{{ __('Next run') }}</th><th>{{ __('Measurement') }}</th></tr></thead>
                        <tbody>
                        @foreach($tasks as $task)
                            <tr>
                                <td data-label="{{ __('Task') }}"><button type="button" class="ld-link" data-task-information="{{ $task['id'] }}" data-task-kind="{{ $task['kind'] }}">{{ $task['name'] }}</button>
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
                                    @if($task['historyId'])
                                        <div class="ld-actions">
                                            <a class="ld-link" href="{{ $reportUrl($task['historyId']) }}">{{ __('View report') }}</a>
                                            <a class="ld-link" href="{{ url('histories/'.$task['historyId'].'/preview?download=1') }}" download aria-label="{{ __('Download PDF') }} · {{ $task['name'] }}">PDF</a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="ld-empty">{{ __('No tasks for this display yet.') }}</p>
            @endif
        </section>
    @elseif($tab === 'cal' || $tab === 'asset')
        @php($cal = $tab === 'cal')
        <section class="ld-panel">
            <div class="ld-panel-head">
                <h2>{{ $cal ? __('Calibration settings') : __('Display & asset') }}</h2>
                <div class="ld-actions">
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
</article>
@include('common.navigations.footer')
