<div class="dashboard-workspace dashboard-page dashboard-overview" data-dashboard-page="overview">
    @include('dashboard.partials.navigation', ['dashboardPage' => 'overview'])
    <section class="dashboard-summary" data-live-fragment="dashboard-summary" aria-label="{{ __('Fleet summary') }}">
        <article class="dashboard-summary-display">
            <img class="dashboard-summary-surface" src="{{ asset('images/dashboard/display-status-surface.webp') }}" alt="">
            <img class="dashboard-summary-display-art" src="{{ asset('images/dashboard/display-status.webp') }}" width="153" height="153" alt="">
            <h2>{{ __('Display status') }}</h2>
            <a class="dashboard-inventory-link" href="{{ route('displays.management', ['facility_id' => $displayFacilityId]) }}">
                {{ __(':total total · :monitored monitored · :excluded excluded', [
                    'total' => number_format($displayTotal), 'monitored' => number_format($d_ok + $d_fail),
                    'excluded' => number_format($displayExcluded),
                ]) }}
            </a>
            <div class="dashboard-display-counts">
                <button type="button" onclick="window.openDashboardStatModal('displays_ok')" aria-label="{{ __('Displays OK') }}: {{ $d_ok }}">
                    <strong>{{ number_format($d_ok) }}</strong>
                    <span><img src="{{ asset('images/dashboard/status-ok.svg') }}" alt="">{{ __('Display OK') }}<img class="dashboard-card-arrow" src="{{ asset('images/dashboard/card-arrow.svg') }}" alt=""></span>
                </button>
                <img class="dashboard-count-divider" src="{{ asset('images/dashboard/count-divider.svg') }}" alt="">
                <button type="button" class="dashboard-display-failed" onclick="window.openDashboardStatModal('displays_failed')" aria-label="{{ __('Displays Not OK') }}: {{ $d_fail }}">
                    <strong>{{ number_format($d_fail) }}</strong>
                    <span><img src="{{ asset('images/dashboard/status-failed.svg') }}" alt="">{{ __('Display Not OK') }}<img class="dashboard-card-arrow" src="{{ asset('images/dashboard/card-arrow.svg') }}" alt=""></span>
                </button>
            </div>
        </article>
        <button type="button" class="dashboard-summary-workstations" onclick="window.openDashboardStatModal('workstations')">
            <img class="dashboard-summary-small-art" src="{{ asset('images/dashboard/workstations.webp') }}" width="90" height="90" alt="">
            <h2>{{ __('Workstations') }}</h2><strong>{{ number_format($workstations) }}</strong>
            <span class="dashboard-summary-caption"><img src="{{ asset('images/dashboard/status-workstation.svg') }}" alt="">{{ __('Active Records') }}<img class="dashboard-card-arrow" src="{{ asset('images/dashboard/card-arrow.svg') }}" alt=""></span>
        </button>
        <button type="button" class="dashboard-summary-due" onclick="window.openDashboardStatModal('due_tasks')">
            <span class="dashboard-summary-calendar"><img src="{{ asset('images/dashboard/due-tasks.webp') }}" width="90" height="90" alt=""></span>
            <h2>{{ __('Due Tasks') }}</h2><strong id="due_tasks_stats">{{ number_format($due_tasks) }}</strong>
            <span class="dashboard-summary-schedule">{{ __('Open Schedule') }}<img class="dashboard-card-arrow" src="{{ asset('images/dashboard/card-arrow.svg') }}" alt=""></span>
        </button>
    </section>
    <section class="dashboard-summary-row dashboard-summary-primary">
        <section class="dashboard-feed-card dashboard-feed-attention">
            <header><h2>{{ __('Displays that need attention') }} <span class="dashboard-feed-count" data-tone="danger" data-live-fragment="dashboard-feed-count-1">{{ $d_fail }}</span></h2><button type="button" class="dashboard-feed-all" onclick="window.openDashboardStatModal('displays_failed')">{{ __('View all') }}<img src="{{ asset('images/dashboard/view-all.svg') }}" alt=""></button></header>
            <div id="failed-displays-grid" data-live-feed="failed-displays-grid" class="dashboard-feed-content" data-dashboard-feed="attention" data-tw-no-search aria-live="polite"></div>
        </section>
        <section class="dashboard-feed-card dashboard-feed-recent">
            <header><h2>{{ __('Recent Activity') }}</h2><a class="dashboard-feed-all" href="{{ route('history.reports') }}">{{ __('View all') }}<img src="{{ asset('images/dashboard/view-all.svg') }}" alt=""></a></header>
            <div id="latest-performed-grid" data-live-feed="latest-performed-grid" class="dashboard-feed-content" data-dashboard-feed="activity" data-tw-no-search aria-live="polite"></div>
        </section>
    </section>
    <section class="dashboard-summary-row dashboard-summary-secondary">
        <section class="dashboard-feed-card dashboard-feed-due">
            <header><h2>{{ __('Due maintenance tasks') }} <span class="dashboard-feed-count" data-live-fragment="dashboard-feed-count-2">{{ $due_tasks }}</span></h2><button type="button" class="dashboard-feed-all" onclick="window.openDashboardStatModal('due_tasks')">{{ __('View all') }}<img src="{{ asset('images/dashboard/view-all.svg') }}" alt=""></button></header>
            <div id="due-tasks-grid" data-live-feed="due-tasks-grid" class="dashboard-feed-content" data-dashboard-feed="due" data-tw-no-search aria-live="polite"></div>
        </section>
        <section class="dashboard-feed-card dashboard-feed-past">
            <header><div><h2>{{ __('Displays awaiting a retest') }} <span class="dashboard-feed-count" data-tone="danger" data-live-fragment="dashboard-feed-count-3">{{ $d_past_issue }}</span></h2><p>{{ $pastIssueSectionDescription }} <a class="underline" href="{{ route('operations.incidents', ['facility_id' => $displayFacilityId]) }}#client-evidence">{{ __('Failure history') }}</a></p></div><button type="button" class="dashboard-feed-all" onclick="window.openDashboardStatModal('past_issues')">{{ __('View all') }}<img src="{{ asset('images/dashboard/view-all.svg') }}" alt=""></button></header>
            <div id="past-issues-grid" data-live-feed="past-issues-grid" class="dashboard-feed-content" data-dashboard-feed="past" data-tw-no-search aria-live="polite"></div>
        </section>
    </section>
</div>
