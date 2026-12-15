<div class="dashboard-workspace dashboard-page dashboard-overview" data-dashboard-page="overview">
    @include('dashboard.partials.navigation', ['dashboardPage' => 'overview'])
    @php
        $facilityScope = ['facility_id' => $displayFacilityId];
        $monitored = $facilityScope + ['monitored' => 1];
    @endphp
    <section class="lum-fleet" data-live-fragment="dashboard-summary" aria-label="{{ __('Fleet summary') }}">
        <div class="lum-fleet-inventory">
            <a href="{{ route('displays.management', $facilityScope) }}">{{ __(':total total · :monitored monitored · :excluded excluded', [
                'total' => number_format($displayTotal), 'monitored' => number_format($d_ok + $d_fail), 'excluded' => number_format($displayExcluded),
            ]) }}</a>
            <button type="button" onclick="window.openDashboardStatModal('workstations')">{{ number_format($workstations) }} {{ __('workstations') }}</button>
            <div class="lum-fleet-device">
                <span>{{ __('Device status') }}</span>
                <button type="button" onclick="window.openDashboardStatModal('displays_ok')">{{ number_format($d_ok) }} {{ __('OK') }}</button>
                <button type="button" onclick="window.openDashboardStatModal('displays_failed')">{{ number_format($d_fail) }} {{ __('Not OK') }}</button>
            </div>
        </div>
        <div class="lum-fleet-metrics">
            <a href="{{ route('operations.overview', $monitored + ['result' => 'issue']) }}" data-tone="danger">
                <span>{{ __('QA failed') }}</span><strong>{{ number_format($qaCounts['issue'] ?? 0) }}</strong>
                <small>{{ __('Failed checks or run errors') }}</small>
            </a>
            <button type="button" onclick="window.openDashboardStatModal('due_tasks', true)" data-tone="warning">
                <span>{{ __('Tasks overdue') }}</span><strong>{{ number_format($overdueTasks ?? 0) }}</strong>
                <small>{{ __('Calibration and QA') }}</small>
            </button>
            <a href="{{ route('workstations.management', $facilityScope + ['type'=>'offline']) }}">
                <span>{{ __('Clients offline') }}</span><strong>{{ number_format($offlineClients ?? 0) }}</strong>
                <small>{{ __('Missed sync window') }}</small>
            </a>
            <a href="{{ route('operations.overview', $monitored + ['result' => 'pass']) }}" data-tone="success">
                <span>{{ __('QA passed') }}</span><strong>{{ number_format($qaCounts['pass'] ?? 0) }}</strong>
                <small>{{ __('Monitored displays') }}</small>
            </a>
        </div>
    </section>
    <div class="lum-fleet-grid">
        <div class="lum-fleet-action">
        <section class="dashboard-feed-card dashboard-feed-attention" data-live-fragment="dashboard-action">
            <header>
                <h2>{{ __('Displays that need attention') }} <span class="dashboard-feed-count" data-tone="danger">{{ count($attentionRows ?? []) }}</span></h2>
                <a class="dashboard-feed-all" href="{{ route('operations.overview', $monitored) }}">{{ __('QA overview') }} <span aria-hidden="true">→</span></a>
            </header>
            <div class="dashboard-feed-content">
                @forelse($attentionRows ?? [] as $entry)
                    <a class="lum-action-row" href="{{ route('lum.display.show', ['id' => $entry['id']] + ($entry['openTasks'] ? ['tab' => 'tasks'] : [])) }}">
                        <span><strong>{{ $entry['display'] }}</strong> <small>{{ $entry['serial'] }}</small>
                        <small class="lum-action-path" title="{{ $entry['path'] }}">{{ $entry['path'] }}</small></span>
                        <span class="lum-action-reason" data-tone="{{ $entry['openTasks'] ? 'warning' : 'danger' }}">{{ $entry['reason'] }}</span>
                        <span aria-hidden="true">›</span>
                    </a>
                @empty
                    <div class="dashboard-feed-empty">{{ __('No device alerts, QA failures or overdue tasks') }}</div>
                @endforelse
            </div>
        </section>
        <section class="dashboard-feed-card dashboard-feed-due">
            <header><h2>{{ __('Due tasks') }} <span id="due_tasks_stats" class="dashboard-feed-count" data-live-fragment="dashboard-feed-count-2">{{ $due_tasks }}</span></h2><button type="button" class="dashboard-feed-all" onclick="window.openDashboardStatModal('due_tasks')">{{ __('View all') }}<img src="{{ asset('images/dashboard/view-all.svg') }}" alt=""></button></header>
            <div id="due-tasks-grid" data-live-feed="due-tasks-grid" class="dashboard-feed-content" data-dashboard-feed="due" data-tw-no-search aria-live="polite"></div>
        </section>
        <section class="dashboard-feed-card dashboard-feed-past">
            <header><div><h2>{{ __('Displays awaiting a retest') }} <span class="dashboard-feed-count" data-tone="danger" data-live-fragment="dashboard-feed-count-3">{{ $d_past_issue }}</span></h2><p><a class="underline" href="{{ route('operations.incidents', ['facility_id' => $displayFacilityId]) }}#client-evidence">{{ __('Failure history') }}</a></p></div><button type="button" class="dashboard-feed-all" onclick="window.openDashboardStatModal('past_issues')">{{ __('View all') }}<img src="{{ asset('images/dashboard/view-all.svg') }}" alt=""></button></header>
            <div id="past-issues-grid" data-live-feed="past-issues-grid" class="dashboard-feed-content" data-dashboard-feed="past" data-tw-no-search aria-live="polite"></div>
        </section>
        </div>
        <section class="dashboard-feed-card dashboard-feed-recent">
            <header><h2>{{ __('Recent reports') }}</h2><a class="dashboard-feed-all" href="{{ route('history.reports', $facilityScope) }}">{{ __('View all') }}<img src="{{ asset('images/dashboard/view-all.svg') }}" alt=""></a></header>
            <div id="latest-performed-grid" data-live-feed="latest-performed-grid" class="dashboard-feed-content" data-dashboard-feed="activity" data-tw-no-search aria-live="polite"></div>
        </section>
    </div>
</div>
