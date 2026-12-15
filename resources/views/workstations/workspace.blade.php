@php
    $name = $station->name ?: 'Workstation #'.$station->id;
    $reportScope = ['workstation_id' => $station->id, 'facility_id' => $facility->id];
    $page = route('lum.workstation.show', ['id' => $station->id]);
@endphp
@include('common.navigations.header')

<article class="lum-display-workspace lum-workstation-workspace" data-live-fragment="workstation-{{ $station->id }}-{{ $log ? 'log' : 'overview' }}">
    <nav class="ld-path" aria-label="{{ __('Workstation location') }}">
        <a href="{{ route('workstations.management') }}"><i data-lucide="arrow-left"></i>{{ __('Workstations') }}</a>
        <i data-lucide="chevron-right"></i>
        <a href="{{ \App\Support\ModalNavigation::url('facility', $facility->id) }}">{{ $facility->name }}</a>
        <i data-lucide="chevron-right"></i>
        <a href="{{ \App\Support\ModalNavigation::url('workgroup', $station->workgroup->id) }}">{{ $station->workgroup->name }}</a>
    </nav>
    <div class="ld-heading">
        <div class="ld-id">
            <h1>{{ $name }}</h1>
            <div class="ld-meta">
                <span class="ld-contact" data-tone="{{ $connection['tone'] }}" title="{{ $connection['explanation'] }}">{{ __($connection['label']) }}</span>
                <span>{{ __('Client version') }} <b>{{ $version ?: __('Not reported') }}</b></span>
            </div>
        </div>
        <div class="ld-actions">
            @if($canManage)
                <a class="ld-btn" href="{{ \App\Support\ModalNavigation::url('workstation', $station->id, 'move') }}">
                    <i data-lucide="move-horizontal"></i>{{ __('Move') }}
                </a>
                <a class="ld-btn" href="{{ \App\Support\ModalNavigation::url('workstation', $station->id, 'edit') }}">
                    <i data-lucide="settings-2"></i>{{ __('Configure') }}
                </a>
            @endif
            <a class="ld-btn ld-primary" href="{{ route('history.reports', $reportScope) }}">
                <i data-lucide="files"></i>{{ __('History & Reports') }}
            </a>
        </div>
    </div>
    <div class="ld-statuses">
        <span>{{ __('Server last contact') }} <strong>{{ $connection['lastContactFormatted'] ?: __('Not reported') }}</strong></span>
        <span>{{ __('Client last sync') }} <strong>{{ $clientSync ?: __('Not reported') }}</strong></span>
        <span class="ld-zone"><i data-lucide="clock-3"></i>{{ $timezone }}</span>
    </div>
    <nav class="ld-tabs" aria-label="{{ __('Workstation sections') }}">
        <a href="{{ $page }}" @if(!$log) aria-current="page" @endif>{{ __('Overview') }}</a>
        <a href="{{ $page }}?tab=log" @if($log) aria-current="page" @endif>{{ __('Event log') }}</a>
    </nav>
    @if(!$log)
        <section class="ld-panel mb-4">
            <div class="ld-panel-head">
                <h2>{{ __('Attached displays') }} <small>{{ $rows->count() }}</small></h2>
                @if($rows->isNotEmpty())
                    <a class="ld-link" href="{{ route('history.reports', $reportScope + ['export' => 'pdf']) }}">
                        <i data-lucide="file-text"></i>{{ __('PDF report') }}
                    </a>
                @endif
            </div>
            @if($rows->isNotEmpty())
                <div class="ld-scroll">
                    <table class="ld-adaptive">
                        <thead><tr>
                            <th>{{ __('Display') }}</th><th>{{ __('QA result') }}</th><th>{{ __('QA schedule') }}</th>
                            <th>{{ __('Connection') }}</th><th>{{ __('History') }}</th>
                        </tr></thead>
                        <tbody>
                            @foreach($rows as $row)
                                @php
                                    $display = $row['display'];
                                    $qa = $row['status'];
                                    $skip = $excluded->has($display->id);
                                    $resultTone = match ($qa['result']) { 'pass' => 'success', 'failed', 'run_error' => 'danger', default => 'neutral' };
                                    $scheduleTone = match ($qa['schedule']) { 'overdue' => 'danger', 'due_today' => 'warning', 'on_time' => 'success', default => 'neutral' };
                                @endphp
                                <tr>
                                    <td data-label="{{ __('Display') }}">
                                        <a class="ld-link" href="{{ route('lum.display.show', $display->id) }}">{{ trim($display->manufacturer.' '.$display->model) ?: 'Display #'.$display->id }}</a>
                                        <small>{{ $display->serial ?: __('Unknown serial') }}</small>
                                    </td>
                                    <td data-label="{{ __('QA result') }}">
                                        <span class="ld-badge" data-tone="{{ $skip ? 'neutral' : $resultTone }}">{{ $skip ? __('Excluded') : __(\App\Services\Operations\QaOverviewRows::resultLabel($qa)) }}</span>
                                    </td>
                                    <td data-label="{{ __('QA schedule') }}">
                                        @if($skip)
                                            —
                                        @else
                                            <span class="ld-badge" data-tone="{{ $scheduleTone }}">{{ __(\App\Services\Operations\QaOverviewRows::scheduleLabel($qa)) }}</span>
                                            @if($qa['next_due_at'])<small>{{ \App\Services\Operations\TaskSyncPresentation::time($qa['next_due_at'], $timezone) }}</small>@endif
                                        @endif
                                    </td>
                                    <td data-label="{{ __('Connection') }}"><span class="ld-contact" title="{{ $row['connection']['explanation'] }}" data-tone="{{ $row['connection']['tone'] }}">{{ __($row['connection']['label']) }}</span></td>
                                    <td data-label="{{ __('History') }}"><a class="ld-link" href="{{ route('lum.display.show', ['id' => $display->id, 'tab' => 'history']) }}">{{ __('View results') }} <i data-lucide="arrow-right"></i></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="ld-empty">{{ __('No displays have been reported by this workstation.') }}</p>
            @endif
        </section>
        <section class="ld-panel">
            <div class="ld-panel-head"><h2>{{ __('Client & hardware') }}</h2></div>
            <dl class="ld-facts">
                @foreach($facts + $policies as $label => $value)
                    <div><dt>{{ __($label) }}</dt><dd>{{ filled($value) ? $value : (array_key_exists($label, $policies) ? __('None assigned') : '—') }}</dd></div>
                @endforeach
            </dl>
        </section>
    @else
        <section class="ld-panel">
            <div class="ld-panel-head"><h2>{{ __('Recent events') }}</h2><span>{{ $timezone }}</span></div>
            @if($events->isNotEmpty())
                <div class="ld-scroll">
                    <table class="ld-adaptive">
                        <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Event') }}</th><th>{{ __('Details') }}</th></tr></thead>
                        <tbody>
                            @foreach($events as $event)
                                <tr>
                                    <td class="ld-date" data-label="{{ __('Time') }}">{{ $event['at'] }}</td>
                                    <td data-label="{{ __('Event') }}">{{ $event['name'] }}</td>
                                    <td data-label="{{ __('Details') }}">
                                        @if($event['historyId'])
                                            <a class="ld-link" href="{{ \App\Support\ModalNavigation::url('history', $event['historyId']) }}">{{ $event['detail'] }} <i data-lucide="arrow-up-right"></i></a>
                                        @else
                                            {{ $event['detail'] }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="ld-empty">{{ __('No events recorded for this workstation.') }}</p>
            @endif
        </section>
    @endif
</article>
@include('common.navigations.footer')
