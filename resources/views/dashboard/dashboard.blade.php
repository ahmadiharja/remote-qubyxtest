@include('common.navigations.header')
@include('common.modals.partials.report-summary-renderer')


@php
    $dashboardRole = session('role');
    $isSuperDashboard = $dashboardRole === 'super';
    $isAdminDashboard = $dashboardRole === 'admin';
    $isUserDashboard = $dashboardRole === 'user';

    $dashboardDescription = $isSuperDashboard
        ? __('Monitor cross-facility display health, fleet activity, and upcoming tasks from one operational surface.')
        : ($isAdminDashboard
            ? __('Track display health, recent activity, and schedule pressure inside your assigned facility.')
            : __('Review display health, recent activity, and upcoming tasks in a read-only workspace.'));

    $dueTasksFullUrl = $isUserDashboard ? url('due-tasks') : route('displays.scheduler');

    $failedSectionDescription = $isUserDashboard
        ? __('Latest displays requiring follow-up in your scope.')
        : __('Latest displays requiring follow-up.');

    $pastIssueSectionDescription = __('Displays marked OK with a failed test that has yet to pass again.');

    $recentSectionDescription = $isUserDashboard
        ? __('Latest completed test results available to your account.')
        : __('Latest completed test results.');

    $dueSectionDescription = $isUserDashboard
        ? __('Due and overdue tasks in your scope.')
        : __('Due and overdue QA and calibration tasks.');

    $dashboardText = [
        'healthy' => __('Healthy'),
        'displaysOk' => __('Displays OK'),
        'displaysNotOk' => __('Displays Not OK'),
        'dueTasks' => __('Due Tasks'),
        'displaysNeedAttention' => __('Displays that need attention'),
        'pastIssues' => __('Past Issues'),
        'displaysWithPastIssues' => __('Displays awaiting a retest'),
        'noActions' => __('No actions'),
        'healthyDisplays' => __('Healthy displays'),
        'displaysNeedFollowUp' => __('Displays requiring follow-up'),
        'upcomingDueTasks' => __('Due and overdue tasks'),
    ];

    $dashboardJs = [
        'historiesUrl' => route('history.reports'),
        'canManageDashboardTasks' => in_array(session('role'), ['super', 'admin'], true),
        'noActions' => __('No actions'),
        'scheduleTask' => __('Schedule Task'),
        'deleteTask' => __('Delete Task'),
        'csrfToken' => csrf_token(),
        'deleteTaskUrl' => url('delete-task'),
        'modals' => [
            'displays_ok' => [
                'eyebrow' => __('Displays OK'),
                'title' => $dashboardText['healthyDisplays'],
                'description' => __('Review the latest ten displays that are currently reported as healthy.'),
                'fullUrl' => route('displays.management', ['type' => 'ok']),
            ],
            'displays_failed' => [
                'eyebrow' => __('Displays Not OK'),
                'title' => $dashboardText['displaysNeedFollowUp'],
                'description' => __('Review the latest ten displays whose current status from the desktop client is Not OK.'),
                'fullUrl' => route('displays.management', ['type' => 'failed']),
            ],
            'past_issues' => [
                'eyebrow' => __('Past Issue'),
                'title' => $dashboardText['displaysWithPastIssues'],
                'description' => $pastIssueSectionDescription,
                'fullUrl' => route('displays.management', ['type' => 'past_issue']),
            ],
            'workstations' => [
                'eyebrow' => __('Workstations'),
                'title' => __('Workstation fleet overview'),
                'description' => __('Scan workstation identity, hierarchy scope, connected state, and display coverage from one compact view.'),
                'fullUrl' => route('workstations.management'),
            ],
            'due_tasks' => [
                'eyebrow' => __('Due Tasks'),
                'title' => $dashboardText['upcomingDueTasks'],
                'description' => __('Review due and overdue items with their target display, hierarchy scope, cadence, due date, and current status.'),
                'fullUrl' => $dueTasksFullUrl,
            ],
        ],
        'historySummary' => [
            'eyebrow' => __('Report Summary'),
            'loadingTitle' => __('Loading report...'),
            'loadingSubtitle' => __('Preparing history summary.'),
            'loadingBody' => __('Loading history summary...'),
            'printPreview' => __('Print Preview'),
            'close' => __('Close'),
            'summaryTitle' => __('Report Summary'),
            'loadingReportSummary' => __('Loading report summary...'),
            'failedToLoadHistorySummary' => __('Failed to load history summary.'),
            'detailedSummaryForTask' => __('Detailed summary for the selected task execution.'),
            'noStructuredSummary' => __('No structured summary is available for this history record.'),
            'facility' => __('Facility'),
            'workgroup' => __('Workgroup'),
            'workstation' => __('Workstation'),
            'displayLabel' => __('Display'),
            'performedAt' => __('Performed At'),
            'result' => __('Result'),
            'syncResolution' => __('Sync Resolution'),
            'historyMatchedByServer' => __('This history was matched by the web server because the client reported a virtual or unmapped display id.'),
            'resolutionConfidence' => __('Confidence'),
            'section' => __('Section'),
            'reviewScoredChecks' => __('Review scored checks, question answers, and comments captured for this task.'),
            'score' => __('Score'),
            'limit' => __('Limit'),
            'measured' => __('Measured'),
            'status' => __('Status'),
            'comment' => __('Comment'),
        ],
        'grid' => [
            'display' => __('Display'),
            'workstation' => __('Workstation'),
            'workgroup' => __('Workgroup'),
            'facility' => __('Facility'),
            'status' => __('Status'),
            'task' => __('Task'),
            'taskName' => __('Task Name'),
            'schedule' => __('Schedule'),
            'scheduleType' => __('Schedule Type'),
            'dueDate' => __('Due Date'),
            'actions' => __('Actions'),
            'lastUpdate' => __('Latest activity'),
            'errorDetails' => __('Attention'),
            'result' => __('Result'),
            'performed' => __('Performed'),
            'ok' => __('OK'),
            'fail' => __('Fail'),
            'pass' => __('Pass'),
            'overdue' => __('Overdue'),
            'awaitingResult' => __('Awaiting result'),
            'today' => __('Today'),
            'upcoming' => __('Upcoming'),
            'inService' => __('in service'),
            'requireFollowUp' => __('require follow-up'),
            'fleet' => __('Fleet'),
            'activeRecords' => __('active records'),
            'pipeline' => __('Pipeline'),
            'scheduledItems' => __('scheduled items'),
            'displayNotOk' => __('Display Not OK'),
            'viewAll' => __('View All'),
            'noFailedDisplaysDetected' => __('No failed displays detected'),
            'failedDisplaysEmptyDescription' => __('This area will list displays with recent errors as soon as any issue is reported.'),
            'latestPerformed' => __('Latest Performed'),
            'recentActivity' => __('Recent activity'),
            'openScheduler' => __('Open Scheduler'),
            'upcomingMaintenancePipeline' => __('Due maintenance tasks'),
            'facility' => __('Facility'),
            'assignedFacility' => __('Assigned facility'),
            'recordsToReview' => __('records to review'),
            'recentDueTasks' => __('Recent Due Tasks'),
            'upcomingItems' => __('upcoming items'),
            'readOnlyWorkspace' => __('Read-only Workspace'),
            'dashboardDesignedForMonitoring' => __('This dashboard is designed for monitoring'),
            'readOnlyScopeDescription' => __('You can review workstation health, schedule pressure, and recent activity, but task management and configuration actions stay hidden.'),
        ],
    ];
@endphp

@include('dashboard.partials.overview')

@include('tasks.delete_task_confirm_modal')

<style>
    .dashboard-table-badge[data-state="info"] { background:#eaf3ff; color:#245d99; }
    #dashboard-task-detail-modal[data-urgency="info"] {
        --task-tone:#245d99; --task-tint:#f1f7ff; --task-line:#cfdef1;
        --task-card-start:#e1edfe; --task-card-end:#f1f7ff; --task-shape:#abcdf0;
        --task-badge:#d6e8ff; --task-button-end:#3977b7;
    }
    .dashboard-calibrate-card {
        border-radius: 12px;
        border: 1px solid #dce5ef;
        background: #fff;
        box-shadow: none;
    }

    .dashboard-calibrate-table-shell {
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #fff;
        padding: 0;
        overflow: hidden;
        box-shadow: none;
    }

    .dashboard-top-dual {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
    }

    .dashboard-top-dual > .dashboard-calibrate-card,
    .dashboard-top-dual .dashboard-calibrate-table-shell,
    .dashboard-top-dual .dashboard-editorial-scroll {
        display: flex;
        flex-direction: column;
    }

    .dashboard-top-dual .dashboard-calibrate-table-shell,
    .dashboard-top-dual #failed-displays-grid,
    .dashboard-top-dual #latest-performed-grid,
    .dashboard-top-dual .dashboard-editorial-scroll {
        flex: 1;
    }

    .dashboard-top-dual #failed-displays-grid,
    .dashboard-top-dual #latest-performed-grid {
        display: flex;
        flex-direction: column;
    }

    .dashboard-top-dual .dashboard-editorial-table {
        height: 100%;
    }

    @media (min-width: 1600px) {
        .dashboard-top-dual {
            grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        }
    }

    .dashboard-editorial-scroll {
        overflow: auto;
    }

    .dashboard-editorial-scroll::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    .dashboard-editorial-scroll::-webkit-scrollbar-thumb {
        background: rgb(203 213 225 / 0.95);
        border-radius: 999px;
    }

    .dashboard-editorial-scroll::-webkit-scrollbar-track {
        background: rgb(248 250 252 / 0.95);
    }

    .dashboard-editorial-table {
        border-collapse: separate;
        border-spacing: 0;
    }

    .dashboard-editorial-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f8fbff;
        border-bottom: 1px solid rgb(226 232 240 / 0.9);
        padding: 0.65rem 0.85rem;
        text-align: left;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        text-transform: uppercase;
        color: rgb(71 85 105);
        white-space: nowrap;
    }

    .dashboard-editorial-table thead th.text-center {
        text-align: center;
    }

    .dashboard-editorial-table tbody td {
        border-bottom: 1px solid rgb(226 232 240 / 0.75);
        padding: 0.6rem 0.85rem;
        vertical-align: middle;
        background: transparent;
    }

    .dashboard-editorial-table tbody tr:hover td {
        background: #f8fbff;
    }

    .dashboard-task-modal-open .dashboard-editorial-table thead th {
        position: static !important;
    }

.dashboard-attention-tooltip-cell {
    position: relative;
    display: block;
}
.dashboard-attention-tooltip-bubble {
    position: absolute;
    left: 0;
    bottom: calc(100% + 10px);
    z-index: 80;
    width: min(320px, 74vw);
    border-radius: 12px;
    background: #0f172a;
    color: #fff;
    box-shadow: 0 18px 38px rgba(15, 23, 42, 0.22);
    opacity: 0;
    pointer-events: none;
    transform: translateY(4px);
    transition: opacity .16s ease, transform .16s ease;
    overflow: hidden;
}
.dashboard-attention-tooltip-bubble::after {
    content: '';
    position: absolute;
    left: 18px;
    top: 100%;
    border: 6px solid transparent;
    border-top-color: #0f172a;
}
.dashboard-attention-tooltip-cell.is-open .dashboard-attention-tooltip-bubble {
    opacity: 1;
    transform: translateY(0);
}
.dashboard-attention-tooltip-row {
    padding: 8px 10px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}
.dashboard-attention-tooltip-row:last-child {
    border-bottom: 0;
}
.dashboard-attention-tooltip-name {
    font-size: var(--type-caption);
    font-weight: var(--type-weight-medium);
    line-height: 1.45;
    color: #ffffff;
}
.dashboard-attention-tooltip-time {
    margin-top: 4px;
    font-size: var(--type-caption);
    line-height: 1.4;
    color: #cbd5e1;
}
.dashboard-attention-tooltip-text {
    margin-top: 4px;
    font-size: var(--type-caption);
    line-height: 1.45;
    color: #fda4af;
    white-space: normal;
    overflow-wrap: anywhere;
}

</style>

<div
    id="dashboard-stat-modal"
    class="pointer-events-none fixed inset-0 hidden opacity-0 transition duration-200"
    style="z-index: 2147482500;"
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-labelledby="dashboard-stat-modal-title"
    aria-describedby="dashboard-stat-modal-description"
>
    <div id="dashboard-stat-modal-overlay" class="absolute inset-0 bg-slate-950/45" style="z-index: 2147482500;"></div>
    <div class="dashboard-stat-frame flex min-h-full items-center justify-center px-4 py-8">
        <div
            id="dashboard-stat-modal-panel"
            class="relative flex max-h-[88vh] w-full max-w-7xl translate-y-3 scale-[0.985] flex-col overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-2xl transition duration-200"
            style="z-index: 2147482501;"
        >
            <div class="dashboard-stat-header flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-5">
                <div class="dashboard-stat-heading min-w-0">
                    <p id="dashboard-stat-modal-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-400">{{ __('Dashboard Detail') }}</p>
                    <h3 id="dashboard-stat-modal-title" class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ __('Stat Detail') }}</h3>
                    <p id="dashboard-stat-modal-description" class="mt-1 text-[13px] text-slate-500">{{ __('Review the latest records related to this dashboard metric.') }}</p>
                </div>
                <div class="dashboard-stat-header-actions flex items-center gap-3">
                    <button
                        type="button"
                        id="dashboard-stat-modal-close"
                        aria-label="{{ __('Close dashboard detail') }}"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-slate-200 text-slate-500 transition hover:bg-slate-50"
                    >
                        <i data-lucide="x" class="h-5 w-5"></i>
                        <img class="due-only-icon" src="{{ asset('images/modal-consistency/close.svg') }}" width="14.391" height="14.391" alt="">
                    </button>
                </div>
                <div id="dashboard-stat-header-search" class="hidden"></div>
            </div>

            <div id="dashboard-stat-search-slot">
            <div id="dashboard-stat-modal-search-wrap" class="hidden border-b border-slate-200 bg-slate-50/70 px-6 py-4">
                <label for="dashboard-stat-modal-search" class="sr-only">{{ __('Search displays') }}</label>
                <div class="relative max-w-xl">
                    <i data-lucide="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <img class="due-only-icon due-search-icon" src="{{ asset('images/modal-consistency/due-search.svg') }}" width="14.391" height="14.391" alt="">
                    <input
                        id="dashboard-stat-modal-search"
                        type="search"
                        autocomplete="off"
                        placeholder="{{ __('Search display, workstation, workgroup, or facility...') }}"
                        class="h-11 w-full rounded-xl border border-slate-200 bg-white pl-11 pr-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
                    >
                </div>
            </div>
            </div>

            <div class="dashboard-stat-content min-h-0 flex-1 overflow-y-auto px-6 py-4">
                <div class="workstation-table-shell overflow-hidden tw-compact-frame">
                    <div id="dashboard-stat-modal-grid" class="w-full"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="dashboard-history-summary-modal" class="dashboard-investigation-modal fixed inset-0 hidden" style="z-index: 2147482800;">
    <div data-dashboard-history-summary-overlay class="dashboard-investigation-backdrop absolute inset-0 opacity-0 transition-opacity duration-200" style="z-index: 2147482800;"></div>
    <aside data-dashboard-history-summary-panel role="dialog" aria-modal="true" aria-labelledby="dashboard-history-summary-title" class="rr-panel dashboard-investigation-panel translate-x-full transition-transform duration-200" style="z-index: 2147482801;">
        <div class="dashboard-investigation-header rr-toolbar">
            <div class="min-w-0">
                <p class="dashboard-investigation-eyebrow">{{ $dashboardJs['historySummary']['eyebrow'] }}</p>
                <h3 id="dashboard-history-summary-title">{{ $dashboardJs['historySummary']['loadingTitle'] }}</h3>
                <p id="dashboard-history-summary-subtitle" class="rr-hidden-subtitle">{{ $dashboardJs['historySummary']['loadingSubtitle'] }}</p>
            </div>
            <button type="button" data-dashboard-history-summary-close class="dashboard-investigation-close" aria-label="Close report summary">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <div id="dashboard-history-summary-body" class="dashboard-investigation-body rr-scroll">
            <section class="dashboard-investigation-section text-sm font-medium text-slate-500">
                <div data-pl-skeleton="report" role="status" aria-label="{{ $dashboardJs['historySummary']['loadingBody'] }}">{{ $dashboardJs['historySummary']['loadingBody'] }}</div>
            </section>
        </div>
        <footer class="dashboard-investigation-footer rr-footer">
            @include('common.modals.partials.report-actions', ['prefix' => 'dashboard-history-summary'])
        </footer>
    </aside>
</div>

<div id="dashboard-investigate-drawer" class="dashboard-investigation-modal fixed inset-0 hidden" style="z-index: 2147482700;">
    <div data-dashboard-investigate-overlay class="dashboard-investigation-backdrop absolute inset-0 opacity-0 transition-opacity duration-200" style="z-index: 2147482700;"></div>
    <aside data-dashboard-investigate-panel class="dashboard-investigation-panel translate-x-full transition-transform duration-200" role="dialog" aria-modal="true" aria-labelledby="dashboard-investigate-title" style="z-index: 2147482701;">
        <div class="dashboard-investigation-header">
            <div class="min-w-0">
                <p class="dashboard-investigation-eyebrow">{{ __('Investigation') }}</p>
                <div class="dashboard-investigation-title-row"><img src="{{ asset('images/modal-consistency/investigate-display.svg') }}" alt=""><h3 id="dashboard-investigate-title">Display Investigation</h3></div>
                <p id="dashboard-investigate-subtitle">Operational summary for this display.</p>
            </div>
            <button type="button" data-dashboard-investigate-close class="dashboard-investigation-close" aria-label="Close investigation">
                <img src="{{ asset('images/modal-consistency/close.svg') }}" alt="">
            </button>
        </div>
        <div id="dashboard-investigate-body" class="dashboard-investigation-body">
            <div data-pl-skeleton="detail" role="status" aria-label="Loading investigation data...">Loading investigation data...</div>
        </div>
        <footer id="dashboard-investigate-footer" class="dashboard-investigation-footer" hidden>
            <button type="button" data-dashboard-investigate-open-display="0" class="dashboard-investigation-footer-secondary">
                {{ __('Open display detail') }}
            </button>
            <button type="button" data-dashboard-investigate-open-history="0" class="dashboard-investigation-footer-primary">
                {{ __('Open history') }} <i data-lucide="arrow-right" aria-hidden="true"></i>
            </button>
        </footer>
    </aside>
</div>

<style>
    .dashboard-investigation-backdrop {
        background: rgba(15, 23, 42, 0.35);
        -webkit-backdrop-filter: blur(4px);
        backdrop-filter: blur(4px);
    }

    .dashboard-investigation-panel {
        position: absolute;
        top: 0;
        right: 0;
        bottom: 0;
        display: flex;
        width: min(440px, calc(100vw - 40px));
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 0;
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 8px 40px rgba(15, 23, 42, 0.14);
    }

    [data-dashboard-history-summary-panel].dashboard-investigation-panel {
        inset: 12px 12px 12px auto;
        width: min(960px, calc(100% - 24px));
        border-radius: 16px;
    }

    .dashboard-history-report-chart > svg {
        display: block;
        max-width: 100%;
        height: auto;
    }

    #dashboard-investigate-drawer[data-investigation-view="history"] .dashboard-investigation-panel {
        width: min(502px, calc(100vw - 16px));
    }

    @media (min-width: 1024px) {
        body[data-compact-desktop] #dashboard-investigate-drawer[data-investigation-view="history"] .dashboard-investigation-panel {
            width: min(557.7778px, calc(100vw - 16px));
        }

        body[data-compact-desktop] #dashboard-investigate-drawer .dashboard-investigation-inline-content {
            zoom: 1.111111111;
        }
    }

    #dashboard-investigate-drawer .dashboard-investigation-inline-content {
        padding: 0 clamp(14px, 4.3%, 21px) 24px clamp(14px, 5.7%, 28px);
    }

    .dashboard-investigation-inline-section + .dashboard-investigation-inline-section {
        margin-top: 16px;
    }

    .dashboard-investigation-inline-section h4 {
        margin: 0;
        padding: 5px 8px;
        border-radius: 5px;
        background: #f1f0ff;
        color: #0f172a;
        text-align: center;
        font-size: 12px;
        font-weight: 700;
        line-height: 18px;
    }

    #dashboard-investigate-drawer .dashboard-investigation-past-section { padding: 14px 5px 24px 15px; }
    #dashboard-investigate-drawer:has(.dashboard-investigation-past-section) .dashboard-investigation-header {
        background: #f3f1ff;
    }
    #dashboard-investigate-drawer:has(.dashboard-investigation-past-section) .dashboard-investigation-header::before,
    #dashboard-investigate-drawer:has(.dashboard-investigation-past-section) .dashboard-investigation-location ol::before,
    #dashboard-investigate-drawer:has(.dashboard-investigation-past-section) .dashboard-investigation-location ol > li::before {
        display: none;
    }
    #dashboard-investigate-drawer .dashboard-investigation-past-heading {
        padding: 10px 15px; border-radius: 5px; background: #2f406b; gap: 12px;
    }
    #dashboard-investigate-drawer .dashboard-investigation-past-heading .dashboard-investigation-section-label {
        color: #b1b1b1; font-size: 10.8px; line-height: 16.2px;
    }
    #dashboard-investigate-drawer .dashboard-investigation-past-heading h4 {
        margin: 5px 0 0; color: #fff; font-size: 13.5px; font-weight: 600; line-height: 20.25px;
    }
    #dashboard-investigate-drawer .dashboard-investigation-past-heading button {
        flex: none; padding: 0; color: #efefef; font-size: 10.8px; line-height: 16.2px;
    }
    #dashboard-investigate-drawer .dashboard-investigation-past-list { display: grid; gap: 12px; margin-top: 12px; border: 0; }
    #dashboard-investigate-drawer .dashboard-investigation-past-task {
        padding: 0; overflow: hidden; border: .5px solid #dadada; border-radius: 5px; background: #fafbfb;
    }
    .dashboard-investigation-past-card-header {
        display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px;
        background: rgba(232,230,255,.56);
    }
    .dashboard-investigation-past-card-copy { min-width: 0; flex: 1; }
    #dashboard-investigate-drawer .dashboard-investigation-past-card-title {
        display: block; margin-top: 4px; color: #0f172a; font-size: 11px; font-weight: 600; line-height: 16.96px;
    }
    #dashboard-investigate-drawer .dashboard-investigation-past-task-time {
        margin: 0; color: #64748b; font-size: 9px; line-height: 16.2px;
    }
    #dashboard-investigate-drawer .dashboard-investigation-past-card-copy > .dashboard-investigation-status-badge {
        display: inline-flex; width: 62px; height: 18px; align-items: center; justify-content: center; padding: 0;
        border: .5px solid #b0193b; border-radius: 4.5px; font-size: 9px; line-height: 14px;
    }
    .dashboard-investigation-show-report {
        flex: none; width: 75px; height: 26px; border: 0; border-radius: 5px;
        background: rgba(50,90,147,.56); color: #fff; font-size: 10px; font-weight: 500;
    }
    .dashboard-investigation-show-report:hover { background: #325a93; }
    .dashboard-investigation-past-disclosure { position: relative; padding-bottom: 15px; }
    .dashboard-investigation-past-disclosure > summary {
        position: absolute; bottom: 0; left: 0; right: 0; height: 15px; display: flex;
        align-items: center; justify-content: center; background: #9295b5; color: #fff; cursor: pointer; list-style: none;
    }
    .dashboard-investigation-past-disclosure > summary::-webkit-details-marker { display: none; }
    .dashboard-investigation-past-disclosure > summary svg { width: 13px; height: 13px; }
    .dashboard-investigation-past-disclosure[open] > summary svg { transform: rotate(180deg); }
    #dashboard-investigate-drawer .dashboard-investigation-past-details { margin: 0; padding: 14px; border: 0; }
    #dashboard-investigate-drawer .dashboard-investigation-past-detail-row {
        min-height: 18px; padding: 0; border: 0; gap: 10px; margin-top: 5px;
        font-size: 10.8px; font-weight: 500; line-height: 15.66px;
    }
    #dashboard-investigate-drawer .dashboard-investigation-past-detail-row:first-child { margin-top: 0; }
    #dashboard-investigate-drawer .dashboard-investigation-past-detail-row span:first-child { font-size: 10.8px; line-height: 15.66px; }
    #dashboard-investigate-drawer .dashboard-investigation-past-detail-row .dashboard-investigation-status-badge {
        width: 62px; min-width: 62px; padding: 0; border-radius: 4.5px;
        display: inline-flex; align-items: center; justify-content: center;
        height: 18px; font-size: 9px; line-height: 1; text-align: center; text-transform: none;
    }
    @media (min-width: 1024px) {
        body[data-compact-desktop] #dashboard-investigate-drawer .dashboard-investigation-past-section { zoom: 1.111111111; }
    }

    .dashboard-investigation-inline-table {
        width: 100%;
        margin-top: 12px;
        table-layout: fixed;
        border-collapse: collapse;
        color: #0f172a;
        font-size: 11px;
        font-weight: 600;
        line-height: 17.5px;
        text-align: center;
    }

    #dashboard-investigate-drawer .dashboard-investigation-inline-table :is(th, td) {
        padding: 2.5px 3px;
        overflow-wrap: anywhere;
        /* Override the compact workspace's forced table typography for this report. */
        font-size: 11px !important;
        font-weight: 600 !important;
        line-height: 17.5px !important;
        letter-spacing: 0 !important;
        color: #0f172a !important;
    }

    .dashboard-investigation-inline-table th:first-child {
        padding-left: 0;
        text-align: left;
    }

    #dashboard-investigate-drawer .dashboard-investigation-inline-table thead th {
        padding-bottom: 8px;
        color: #94a3b8 !important;
        font-size: 10.8px !important;
        font-weight: 500 !important;
        letter-spacing: .08em !important;
        line-height: 16.2px !important;
        text-transform: uppercase;
    }

    .dashboard-investigation-inline-table thead th:nth-child(1) { width: 36%; }
    .dashboard-investigation-inline-table thead th:nth-child(2) { width: 13%; }
    .dashboard-investigation-inline-table thead th:nth-child(3) { width: 38%; }
    .dashboard-investigation-inline-table thead th:nth-child(4) { width: 13%; }

    #dashboard-investigate-drawer .dashboard-investigation-inline-table :is(th:first-child, td:last-child) {
        padding-inline: 0;
    }

    #dashboard-investigate-drawer .dashboard-investigation-inline-table .dashboard-investigation-status-badge {
        display: inline-block;
        width: min(100%, 58px);
        padding: 2px 0;
        font-size: 10px;
        line-height: 14px;
    }

    #dashboard-investigate-drawer .dashboard-investigation-inline-table .dashboard-investigation-status-badge.neutral {
        width: 24px;
    }

    .dashboard-investigation-inline-chart {
        display: grid;
        place-items: center;
        min-width: 0;
        min-height: 0;
        aspect-ratio: 1.6;
        margin: 8px 0 0;
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        background: #fbfbfb;
    }

    .dashboard-investigation-inline-chart > :is(svg, img) {
        display: block;
        width: 100%;
        height: auto;
    }


    [data-dashboard-history-summary-panel].translate-x-full {
        --tw-translate-x: calc(100% + 12px);
    }

    .dashboard-investigation-header {
        display: flex;
        flex-shrink: 0;
        position: sticky;
        top: 0;
        z-index: 2;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 22px 24px 20px;
    }

    .dashboard-investigation-eyebrow,
    .dashboard-investigation-section-label {
        color: #64748b;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .dashboard-investigation-header h3 {
        margin: 6px 0 5px;
        color: #0f172a;
        font-size: var(--type-card);
        font-weight: var(--type-weight-strong);
        letter-spacing: -0.01em;
        line-height: 1.25;
        overflow-wrap: anywhere;
    }

    .dashboard-investigation-header p:not(.dashboard-investigation-eyebrow) {
        margin: 0;
        color: #64748b;
        font-size: var(--type-small);
        font-weight: var(--type-weight-medium);
    }

    .dashboard-investigation-online-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        margin-right: 6px;
        border-radius: 50%;
        background: #10b981;
    }

    .dashboard-investigation-online-dot.is-offline {
        background: #f59e0b;
    }

    .dashboard-investigation-online-dot.is-unknown {
        background: #94a3b8;
    }

    .dashboard-investigation-close {
        display: inline-flex;
        width: 34px;
        height: 34px;
        flex-shrink: 0;
        align-items: center;
        justify-content: center;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #94a3b8;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
    }

    .dashboard-investigation-close:hover {
        background: #f1f5f9;
        color: #475569;
    }

    .dashboard-investigation-body {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
    }

    .dashboard-investigation-section {
        flex-shrink: 0;
        border-bottom: 1px solid #e2e8f0;
        padding: 20px 24px;
    }

    .dashboard-investigation-section-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }

    .dashboard-investigation-health-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 10px;
    }

    .dashboard-investigation-health-row strong {
        color: #0f172a;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
    }

    .dashboard-investigation-time {
        color: #64748b;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        white-space: nowrap;
    }

    .dashboard-investigation-scope-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 16px;
        margin-top: 4px;
    }

    .dashboard-investigation-scope-grid.is-current-scope {
        margin-top: 20px;
        border-top: 1px solid #e2e8f0;
        padding-top: 18px;
    }

    .dashboard-investigation-scope-grid.is-current-scope > :first-child {
        grid-column: 1 / -1;
    }

    .dashboard-investigation-scope-label {
        display: block;
        margin-bottom: 4px;
        color: #64748b;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .dashboard-investigation-scope-grid strong {
        display: block;
        color: #0f172a;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        line-height: 1.45;
        overflow-wrap: anywhere;
    }

    .dashboard-investigation-status-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 4px;
        padding: 2px 8px;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .dashboard-investigation-status-badge.danger {
        background: #fef2f2;
        color: #991b1b;
    }

    .dashboard-investigation-status-badge.success {
        background: #ecfdf5;
        color: #047857;
    }

    .dashboard-investigation-status-badge.neutral {
        background: #f1f5f9;
        color: #475569;
    }

    .dashboard-investigation-count-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 4px;
        background: #f1f5f9;
        color: #64748b;
        padding: 2px 8px;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        white-space: nowrap;
    }

    .dashboard-investigation-evidence-table {
        margin-top: 14px;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }

    .dashboard-investigation-evidence-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px 12px;
        align-items: start;
    }

    .dashboard-investigation-evidence-row {
        border-bottom: 1px solid #f1f5f9;
        padding: 14px 0;
        color: #0f172a;
        font-size: var(--type-body);
        font-weight: var(--type-weight-medium);
        line-height: 1.5;
    }

    .dashboard-investigation-evidence-row:last-child {
        border-bottom: none;
    }

    .dashboard-investigation-evidence-row strong {
        display: block;
        margin-top: 3px;
        font-weight: var(--type-weight-strong);
        overflow-wrap: anywhere;
    }

    .dashboard-investigation-evidence-value {
        grid-column: 1 / -1;
        color: #64748b;
        font-size: var(--type-caption);
    }

    .dashboard-investigation-evidence-value strong {
        display: inline;
        margin: 0 0 0 5px;
        color: #334155;
        font-size: var(--type-caption);
    }

    .dashboard-investigation-related {
        display: flex;
        align-items: flex-start;
        flex-direction: column;
        gap: 16px;
    }

    .dashboard-investigation-related strong {
        display: block;
        margin-top: 8px;
        color: #0f172a;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        line-height: 1.4;
    }

    .dashboard-investigation-related p {
        margin: 4px 0 0;
        color: #64748b;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
    }

    .dashboard-investigation-outline-btn {
        flex-shrink: 0;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        color: #475569;
        cursor: pointer;
        padding: 7px 14px;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        white-space: nowrap;
        transition: border-color 0.15s, background 0.15s, color 0.15s;
    }

    .dashboard-investigation-outline-btn:hover {
        border-color: #93c5fd;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .dashboard-investigation-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        flex-shrink: 0;
        margin-top: auto;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 16px 24px;
    }

    .dashboard-investigation-footer[hidden] {
        display: none;
    }

    .dashboard-investigation-footer [hidden] {
        display: none;
    }

    .dashboard-investigation-footer button,
    .dashboard-investigation-footer a {
        display: inline-flex;
        min-height: 38px;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #334155;
        cursor: pointer;
        padding: 8px 12px;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        text-decoration: none;
        transition: background 0.15s, border-color 0.15s, color 0.15s;
    }

    .dashboard-investigation-footer button:hover,
    .dashboard-investigation-footer a:hover {
        border-color: #94a3b8;
        background: #f8fafc;
        color: #0f172a;
    }

    .dashboard-investigation-footer .dashboard-investigation-footer-primary {
        border-color: #0284c7;
        background: #0284c7;
        color: #ffffff;
    }

    .dashboard-investigation-footer .dashboard-investigation-footer-primary:hover {
        border-color: #0369a1;
        background: #0369a1;
        color: #ffffff;
    }

    .dashboard-investigation-footer a[aria-disabled="true"] {
        pointer-events: none;
        opacity: 0.5;
    }

    .dashboard-investigation-report-empty {
        margin: 24px;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        padding: 24px;
    }

    .dashboard-investigation-report-empty strong {
        display: block;
        color: #1e293b;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
    }

    .dashboard-investigation-report-empty p {
        margin: 6px 0 0;
        color: #64748b;
        font-size: var(--type-small);
        line-height: 1.5;
    }

    .dashboard-investigation-section-action {
        border: 0;
        background: transparent;
        color: #0369a1;
        cursor: pointer;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        padding: 0;
        text-transform: uppercase;
        transition: color 0.15s;
    }

    .dashboard-investigation-section-action:hover {
        color: #0f172a;
    }

    .dashboard-investigation-past-list {
        margin-top: 14px;
        border-top: 1px solid #e2e8f0;
    }

    .dashboard-investigation-past-task {
        border-bottom: 1px solid #e2e8f0;
        padding: 14px 0;
    }

    .dashboard-investigation-past-task:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .dashboard-investigation-past-task-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 12px;
        align-items: start;
    }

    .dashboard-investigation-past-task-title {
        border: 0;
        background: transparent;
        color: #0f172a;
        cursor: pointer;
        display: block;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        line-height: 1.45;
        padding: 0;
        text-align: left;
        transition: color 0.15s;
    }

    .dashboard-investigation-past-task-title:hover {
        color: #0369a1;
    }

    .dashboard-investigation-past-task-time {
        margin-top: 4px;
        color: #64748b;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
    }

    .dashboard-investigation-past-details {
        margin-top: 12px;
        border-top: 1px solid #e2e8f0;
    }

    .dashboard-investigation-past-detail-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 12px;
        align-items: center;
        border-bottom: 1px solid #f1f5f9;
        padding: 10px 0;
    }

    .dashboard-investigation-past-detail-row:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .dashboard-investigation-past-detail-row span:first-child {
        color: #334155;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.45;
    }

    .dashboard-investigation-empty-state {
        border-top: 1px solid #e2e8f0;
        color: #047857;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        margin-top: 14px;
        padding-top: 14px;
    }

    .dashboard-investigation-report-intro {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #64748b;
        font-size: var(--type-small);
        font-weight: var(--type-weight-medium);
        line-height: 1.6;
    }

    .dashboard-investigation-report-section h4 {
        margin: 8px 0 0;
        color: #0f172a;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        line-height: 1.35;
    }

    .dashboard-investigation-report-row,
    .dashboard-investigation-score-row {
        display: grid;
        align-items: center;
        gap: 12px;
        border-top: 1px solid #e2e8f0;
        color: #0f172a;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
    }

    .dashboard-investigation-report-row {
        grid-template-columns: minmax(0, 1fr) auto;
        padding: 12px 0;
    }

    .dashboard-investigation-score-row {
        grid-template-columns: minmax(0, 1.2fr) minmax(70px, 0.5fr) minmax(70px, 0.5fr) auto;
        padding: 10px 0;
    }

    .dashboard-investigation-score-row.is-head {
        color: #94a3b8;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .dashboard-investigation-download-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        background: #fff;
        color: #475569;
        padding: 9px 14px;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0.08em;
        text-decoration: none;
        text-transform: uppercase;
        transition: border-color 0.15s, background 0.15s, color 0.15s;
    }

    .dashboard-investigation-download-btn:hover {
        border-color: #94a3b8;
        background: #f8fafc;
        color: #0f172a;
    }

    @media (max-width: 540px) {
        .dashboard-investigation-panel {
            inset: 0;
            width: auto;
            border-radius: 0;
        }

        [data-dashboard-history-summary-panel].dashboard-investigation-panel {
            inset: 8px;
            width: auto;
        }

        .dashboard-investigation-scope-grid {
            grid-template-columns: 1fr 1fr;
        }

        .dashboard-investigation-footer > * {
            flex: 1;
        }
    }

    body > [x-data="hierarchyModal()"] .fixed.inset-0 {
        z-index: 2147483100 !important;
    }
</style>

<div id="dashboard-task-detail-modal" class="fixed inset-0 hidden" style="z-index: 2147483600;" aria-hidden="true">
    <div data-dashboard-task-overlay class="absolute inset-0 opacity-0 transition-opacity duration-200" style="z-index: 2147483600;"></div>
    <aside data-dashboard-task-panel class="dashboard-task-detail-panel" role="dialog" aria-modal="true" aria-labelledby="dashboard-task-title" style="z-index: 2147483601;">
        <header class="dashboard-task-detail-header">
            <button type="button" data-dashboard-task-close class="dashboard-task-detail-close" aria-label="{{ __('Close task detail') }}"><img src="{{ asset('images/modal-consistency/close.svg') }}" width="14.391" height="14.391" alt=""></button>
            <span class="dashboard-task-detail-symbol" aria-hidden="true"><img src="{{ asset('images/modal-consistency/due-symbol.svg') }}" width="18.891" height="18.891" alt=""></span>
            <p class="dashboard-task-detail-label">{{ __('Due task detail') }}</p>
            <h3 id="dashboard-task-title"></h3>
            <p id="dashboard-task-subtitle" class="dashboard-task-detail-subtitle"></p>
        </header>
        <div class="dashboard-task-detail-body">
            <section class="dashboard-task-detail-section">
                <div class="dashboard-task-urgency">
                    <div class="dashboard-task-urgency-heading"><span class="dashboard-task-detail-label">{{ __('Task status') }}</span><span id="dashboard-task-status"></span></div>
                    <div class="dashboard-task-urgency-details">
                        <div class="dashboard-task-due"><img src="{{ asset('images/modal-consistency/due-calendar.svg') }}" width="21.594" height="21.594" alt=""><div><span class="dashboard-task-detail-label">{{ __('Due date') }}</span><strong id="dashboard-task-due"></strong></div></div>
                        <div class="dashboard-task-schedule"><span class="dashboard-task-detail-label">{{ __('Schedule') }}</span><div><img src="{{ asset('images/modal-consistency/due-recurrence.svg') }}" width="15.297" height="15.297" alt=""><span id="dashboard-task-schedule"></span></div></div>
                    </div>
                </div>
            </section>
            <section class="dashboard-task-detail-section">
                <h4 class="dashboard-task-detail-label">{{ __('Display') }}</h4>
                <div class="dashboard-task-display">
                    <img class="due-display-icon" src="{{ asset('images/modal-consistency/due-display.svg') }}" width="33.4375" height="27.1877" alt="">
                    <div class="dashboard-task-display-copy">
                        <strong id="dashboard-task-display"></strong>
                        <div class="dashboard-due-scope">
                            <button type="button" id="dashboard-task-workgroup-link"><img src="{{ asset('images/modal-consistency/due-workgroup.svg') }}" width="13.1235" height="11.6708" alt=""><span id="dashboard-task-workgroup"></span></button>
                            <button type="button" id="dashboard-task-workstation-link"><span class="due-workstation-icon" aria-hidden="true"><img src="{{ asset('images/modal-consistency/due-workstation-top.svg') }}" width="9.71735" height="7.03671" alt=""><img src="{{ asset('images/modal-consistency/due-workstation-bottom.svg') }}" width="9.71735" height="7.03659" alt=""></span><span id="dashboard-task-workstation"></span></button>
                        </div>
                        <span id="dashboard-task-facility" class="sr-only"></span>
                    </div>
                </div>
            </section>
        </div>
        <footer class="dashboard-task-detail-footer"><button type="button" data-dashboard-task-close>{{ __('Close') }}</button><button type="button" id="dashboard-task-display-link">{{ __('Open display detail') }}<img src="{{ asset('images/modal-consistency/due-arrow.svg') }}" width="12.594" height="12.594" alt=""></button></footer>
    </aside>
</div>

@if ($welcomeRelease)
    @include('dashboard.partials.release-welcome')
@endif

<script>
    (function () {
    function dashboardHistoryUrl(displayId, historyId = null) {
        if (historyId) {
            return `/histories/${historyId}`;
        }

        const url = new URL(@json($dashboardJs['historiesUrl']), window.location.origin);
        if (displayId) {
            url.searchParams.set('display_id', displayId);
        }
        return `${url.pathname}${url.search}`;
    }

    function dashboardEscapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function dashboardDisplayErrorText(errors) {
        if (Array.isArray(errors) && errors.length) {
            const latest = errors[errors.length - 1];
            if (latest && typeof latest === 'object') {
                return latest.message || @json(__('Display requires attention'));
            }

            return String(latest ?? @json(__('Display requires attention')));
        }

        if (typeof errors === 'string' && errors.trim() !== '') {
            return errors;
        }

        return @json(__('Display requires attention'));
    }

    function dashboardHierarchyButton(type, id, label, icon) {
        return `
            <button
                type="button"
                onclick="window.dashboardOpenHierarchyFromFleet('${type}', ${id})"
                class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-500 transition hover:text-sky-600"
            >
                ${icon}
                ${dashboardEscapeHtml(label)}
            </button>
        `;
    }

    function dashboardScopeBadgeButton(type, id, label, shortCode) {
        return `
            <button
                type="button"
                onclick="window.dashboardOpenHierarchyFromFleet('${type}', ${id})"
                class="inline-flex items-center gap-2 text-[11px] font-semibold text-slate-600 transition hover:text-sky-600"
            >
                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sky-500 text-[8px] font-black leading-none tracking-tight text-white">${dashboardEscapeHtml(shortCode)}</span>
                <span class="truncate">${dashboardEscapeHtml(label)}</span>
            </button>
        `;
    }

    function dashboardScopeInlineButton(type, id, label, shortCode) {
        return `
            <button
                type="button"
                onclick="window.dashboardOpenHierarchyFromFleet('${type}', ${id})"
                class="inline-flex w-full min-w-0 items-center gap-2 text-[11px] font-semibold text-slate-600 transition hover:text-sky-600"
                title="${dashboardEscapeHtml(label)}"
            >
                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sky-500 text-[8px] font-black leading-none tracking-tight text-white">${dashboardEscapeHtml(shortCode)}</span>
                <span class="min-w-0 flex-1 truncate text-left">${dashboardEscapeHtml(label)}</span>
            </button>
        `;
    }

    function dashboardScopeMiniButton(type, id, label, shortCode) {
        return `
            <button
                type="button"
                onclick="window.dashboardOpenHierarchyFromFleet('${type}', ${id})"
                class="inline-flex max-w-[10rem] min-w-0 items-center gap-1.5 text-[11px] font-semibold text-slate-500 transition hover:text-sky-600"
                title="${dashboardEscapeHtml(label)}"
            >
                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-sky-500 text-[8px] font-black leading-none tracking-tight text-white">${dashboardEscapeHtml(shortCode)}</span>
                <span class="min-w-0 truncate text-left">${dashboardEscapeHtml(label)}</span>
            </button>
        `;
    }

    function dashboardScopePath(item) {
        const entries = [
            ['facility', item.facId, item.facName, @json(__('Facility')), 'F'],
            ['workgroup', item.wgId, item.wgName, @json(__('Workgroup')), 'WG'],
            ['workstation', item.wsId, item.wsName, @json(__('Workstation')), 'WS'],
        ];
        const scopeIcons = {
            facility: '<path d="M4 21V3h16v18M9 21v-4h6v4M8 7h1m6 0h1M8 11h1m6 0h1"/>',
            workgroup: '<path d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5M3 16l9 5 9-5"/>',
            workstation: '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
        };
        const fullPath = dashboardEscapeHtml([item.facName, item.wgName, item.wsName].filter(Boolean).join(' / '));
        return `<div class="dashboard-scope-path" title="${fullPath}">${entries.map(([type, id, name, kind, code]) => {
            const original = String(name || '-');
            const demo = original.match(/^Sample (?:Facility|Workgroup|Workstation) (\d+)$/i);
            const compact = demo ? demo[1] : (original.length > 24 ? `${original.slice(0, 13)}…${original.slice(-8)}` : original);
            const description = dashboardEscapeHtml(`${kind}: ${original}`);
            const label = `<span class="dashboard-scope-prefix" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">${scopeIcons[type]}</svg></span><span class="dashboard-scope-name">${dashboardEscapeHtml(compact)}</span>`;
            const attrs = `class="dashboard-scope-link" data-scope-kind="${type}" title="${description}" aria-label="${description}"`;
            return Number(id || 0) > 0
                ? `<button type="button" onclick="window.dashboardOpenHierarchyFromFleet('${type}', ${Number(id)})" ${attrs} data-dashboard-scope-key="${type}:${Number(id)}">${label}</button>`
                : `<span ${attrs}>${label}</span>`;
        }).join('')}</div>`;
    }

    function dashboardScopeCompactButton(type, id, label, shortCode) {
        const iconMap = {
            facility: hierarchyIcons.facility,
            workgroup: hierarchyIcons.workgroup,
            workstation: hierarchyIcons.workstation,
        };

        return `
            <button
                type="button"
                onclick="window.dashboardOpenHierarchyFromFleet('${type}', ${id})"
                class="group inline-flex min-w-0 items-center gap-1.5 text-[11px] font-semibold text-slate-500 transition hover:text-sky-600"
                title="${dashboardEscapeHtml(label)}"
            >
                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-sky-500 text-[8px] font-black leading-none tracking-tight text-white transition duration-200 group-hover:-translate-x-0.5 group-hover:bg-sky-600">${dashboardEscapeHtml(shortCode)}</span>
                <span class="min-w-0 truncate text-left">${dashboardEscapeHtml(label)}</span>
                <span class="shrink-0 text-slate-300 transition duration-200 group-hover:translate-x-0.5 group-hover:text-sky-500">${iconMap[type] || ''}</span>
            </button>
        `;
    }

    function dashboardRenderInvestigateAction(item, mode = 'past') {
        const normalizedMode = mode === 'current' ? 'current' : 'past';
        const label = normalizedMode === 'current' ? @json(__('Review')) : @json(__('Investigate'));
        return `
            <button
                type="button"
                data-dashboard-investigate="${Number(item.id || 0)}"
                data-dashboard-investigate-name="${dashboardEscapeHtml(item.displayName || '-')}"
                data-dashboard-investigate-mode="${normalizedMode}"
                class="dashboard-row-action"
                aria-label="${dashboardEscapeHtml(`${label}: ${item.displayName || '-'}`)}"
            >
                ${label}
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m9 5 7 7-7 7"/></svg>
            </button>
        `;
    }

    function dashboardActionButton({ href = null, onClick = null, tone = 'blue', icon = '' }) {
        const tones = {
            blue: 'bg-sky-50 text-sky-600 hover:bg-sky-100',
            amber: 'bg-amber-50 text-amber-600 hover:bg-amber-100',
            rose: 'bg-rose-50 text-amber-700 hover:bg-rose-100',
        };

        const attrs = href ? `href="${href}"` : `href="javascript:void(0)" onclick="${onClick}"`;
        return `
            <a ${attrs} class="inline-flex h-8 w-8 items-center justify-center rounded-lg ${tones[tone]} transition">
                ${icon}
            </a>
        `;
    }

    function dashboardPaginationItems(currentPage, totalPages) {
        if (totalPages <= 1) {
            return [1];
        }

        const pages = new Set([1, totalPages, currentPage, currentPage - 1, currentPage + 1]);
        const ordered = [...pages].filter((page) => page >= 1 && page <= totalPages).sort((a, b) => a - b);
        const items = [];

        ordered.forEach((page, index) => {
            items.push(page);
            const next = ordered[index + 1];
            if (next && next - page > 1) {
                items.push('ellipsis');
            }
        });

        return items;
    }

    function dashboardWorkstationConnectionMeta(color, timestamp) {
        if (!timestamp || timestamp === '-') {
            return {
                pill: 'border-slate-200 bg-slate-50 text-slate-600',
                label: 'No sync data',
                helper: 'This workstation has not reported a recent connection timestamp.'
            };
        }

        if (color === 'danger') {
            return {
                pill: 'border-amber-200 bg-amber-50 text-amber-700',
                label: 'Connection looks stale',
                helper: 'Connection looks stale and may require a health check.'
            };
        }

        if (color === 'warning') {
            return {
                pill: 'border-amber-200 bg-amber-50 text-amber-700',
                label: 'Aging signal',
                helper: 'Seen recently, but this workstation should be checked soon.'
            };
        }

        return {
            pill: 'border-emerald-200 bg-emerald-50 text-emerald-700',
            label: 'Connected recently',
            helper: 'The PerfectLum PC client has synced recently.'
        };
    }

    function dashboardFormatBrowserDateTime(value, fallback = '-') {
        if (!value) return { date: fallback, time: '' };
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return { date: fallback, time: '' };

        const parts = new Intl.DateTimeFormat(undefined, {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
        }).formatToParts(date);

        const datePart = [
            parts.find((part) => part.type === 'day')?.value,
            parts.find((part) => part.type === 'month')?.value,
            parts.find((part) => part.type === 'year')?.value
        ].filter(Boolean).join(' ');

        const timePart = [
            parts.find((part) => part.type === 'hour')?.value,
            parts.find((part) => part.type === 'minute')?.value
        ].filter(Boolean).join(':');

        return {
            date: datePart || fallback,
            time: timePart || '',
        };
    }

    function renderDashboardConnectionWatchlistItem(item) {
        const connection = dashboardWorkstationConnectionMeta(item.lcColor, item.lastConnected);
        const displayLabel = item.displaysCount === 1 ? '1 display' : `${item.displaysCount} displays`;

        return `
            <article class="rounded-[1.4rem] border border-slate-200 bg-slate-50/70 px-4 py-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <button
                            type="button"
                            onclick="window.dashboardOpenHierarchyFromFleet('workstation', ${item.id})"
                            class="block truncate text-left text-[13px] font-bold text-slate-900 transition hover:text-sky-600"
                        >
                            ${dashboardEscapeHtml(item.name)}
                        </button>
                        <div class="mt-1 flex items-center gap-2 whitespace-nowrap text-[11px] leading-5 text-slate-500">
                            ${dashboardHierarchyButton('workgroup', item.wgId, item.wgName, hierarchyIcons.workgroup)}
                            <span class="h-1 w-1 rounded-full bg-slate-300"></span>
                            ${dashboardHierarchyButton('facility', item.facId, item.facName, hierarchyIcons.facility)}
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center justify-center rounded-full border px-2.5 py-1 text-[11px] font-bold ${connection.pill}">
                            ${dashboardEscapeHtml(connection.label)}
                        </span>
                        ${dashboardActionButton({
                            onClick: `window.dispatchEvent(new CustomEvent('open-hierarchy', { detail: { type: 'workstation', id: ${item.id} } }))`,
                            tone: 'blue',
                            icon: hierarchyIcons.workstation
                        })}
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-3 text-[12px]">
                    <p class="truncate text-slate-500">
                        ${dashboardEscapeHtml(item.lastSeenRelative)} ·
                        <span class="font-semibold text-slate-700">${dashboardEscapeHtml(item.lastConnected || '-')}</span>
                    </p>
                    <span class="shrink-0 rounded-full bg-white px-2.5 py-1 font-semibold text-slate-600 ring-1 ring-slate-200">${dashboardEscapeHtml(displayLabel)}</span>
                </div>
            </article>
        `;
    }

    async function renderDashboardConnectionWatchlist(limit = 5) {
        const holder = document.getElementById('connection-watchlist-widget');
        const stats = document.getElementById('connection_watchlist_stats');
        if (!holder) {
            return;
        }

        if (!holder.childElementCount) {
            holder.innerHTML = `
                <div data-pl-skeleton="list" role="status" aria-label="${dashboardEscapeHtml(@json(__('Loading connection watchlist...')))}">${dashboardEscapeHtml(@json(__('Loading connection watchlist...')))}</div>
            `;
        }

        try {
            const response = await fetch(`/api/connection-watchlist?limit=${limit}&without_total=1`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const payload = await response.json();
            const items = payload.data || [];
            const total = Number(payload.total || 0);

            if (stats) {
                stats.textContent = total;
            }

            if (!items.length) {
                holder.innerHTML = `
                    <div class="flex min-h-[12rem] flex-col items-center justify-center rounded-[1.5rem] border border-dashed border-emerald-200 bg-emerald-50/60 px-5 py-10 text-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-emerald-600 shadow-sm">
                            <i data-lucide="wifi" class="h-6 w-6"></i>
                        </div>
                        <h4 class="mt-4 text-base font-bold text-slate-900">${@json(__('All workstations reported recently'))}</h4>
                        <p class="mt-2 max-w-sm text-sm text-slate-500">${@json(__('No stale connection records were found in the current dashboard scope.'))}</p>
                    </div>
                `;
                if (window.lucide) window.lucide.createIcons();
                return;
            }

            holder.innerHTML = `
                <div class="mb-3 flex items-center justify-between gap-3 rounded-[1.4rem] border border-slate-200 bg-slate-50/70 px-4 py-3">
                    <p class="text-[12px] font-medium text-slate-500">${@json(__('Showing the most stale workstation sync records first.'))}</p>
                    <span class="shrink-0 rounded-full bg-white px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.12em] text-slate-600 ring-1 ring-slate-200">${total} ${@json(__('flagged'))}</span>
                </div>
                <div class="space-y-3">${items.map(renderDashboardConnectionWatchlistItem).join('')}</div>
            `;
            if (window.lucide) window.lucide.createIcons();
        } catch (error) {
            holder.innerHTML = `
                <div class="flex min-h-[12rem] items-center justify-center rounded-[1.5rem] border border-dashed border-amber-200 bg-amber-50/60 px-4 py-10 text-center text-sm font-medium text-amber-700">
                    ${@json(__('Failed to load connection watchlist.'))}
                </div>
            `;
        }
    }
window.dashboardWorkstationModalState = window.dashboardWorkstationModalState || {
    page: 1,
    limit: 12,
    search: '',
    facilityId: '',
    workgroupId: '',
    facilities: [],
    workgroups: []
};
window.dashboardWorkstationSearchTimer = null;
window.dashboardWorkstationAttentionPreviewCache = window.dashboardWorkstationAttentionPreviewCache || new Map();

async function loadDashboardWorkstationFacilities() {
    const state = window.dashboardWorkstationModalState;
    if (state.facilities.length) {
        return state.facilities;
    }

    try {
        const response = await fetch('/api/facilities?page=1&limit=500', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        const payload = await response.json();
        state.facilities = payload.data || [];
    } catch (error) {
        state.facilities = [];
    }

    return state.facilities;
}

async function loadDashboardWorkstationWorkgroups(facilityId = '') {
    const state = window.dashboardWorkstationModalState;
    const query = new URLSearchParams({ page: 1, limit: 1000 });
    if (facilityId) {
        query.set('facility_id', facilityId);
    }

    try {
        const response = await fetch(`/api/workgroups?${query.toString()}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        const payload = await response.json();
        state.workgroups = payload.data || [];
    } catch (error) {
        state.workgroups = [];
    }

    return state.workgroups;
}





let dashboardHierarchyOpener = null;

window.dashboardOpenHierarchyFromFleet = function dashboardOpenHierarchyFromFleet(type, id) {
    const numericId = Number(id || 0);
    if (!type || !numericId) return;

    const active = document.activeElement;
    if (active instanceof HTMLElement && active !== document.body) dashboardHierarchyOpener = active;
    if (active && typeof active.blur === 'function') {
        active.blur();
    }

    const modal = document.getElementById('dashboard-stat-modal');
    const overlay = document.getElementById('dashboard-stat-modal-overlay');
    const panel = document.getElementById('dashboard-stat-modal-panel');
    if (modal) {
        modal.dataset.backgroundOpen = '1';
        modal.setAttribute('aria-hidden', 'true');
        modal.style.zIndex = '8800';
    }
    if (overlay) {
        overlay.style.zIndex = '8800';
    }
    if (panel) {
        panel.style.zIndex = '8801';
    }

    window.dispatchEvent(new CustomEvent('open-hierarchy', {
        detail: { type, id: numericId }
    }));
};

function dashboardOpenDisplayDetail(displayId, tab = 'overview') {
    const numericId = Number(displayId || 0);
    if (!numericId) return;

    window.dispatchEvent(new CustomEvent('open-hierarchy', {
        detail: {
            type: 'display',
            id: numericId,
            tab: tab === 'history' ? 'history' : 'overview',
        },
    }));

}

async function loadDashboardWorkstationAttentionPreview(workstationId) {
    const key = String(workstationId || '');
    if (!key) return [];
    const cache = window.dashboardWorkstationAttentionPreviewCache;
    if (cache.has(key)) {
        return cache.get(key);
    }

    const response = await fetch(`/api/displays?workstation_id=${encodeURIComponent(key)}&type=failed&sort=updated_at&order=desc&page=1&limit=3`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    });
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }

    const payload = await response.json();
    const rows = Array.isArray(payload?.data) ? payload.data : [];
    cache.set(key, rows);
    return rows;
}

function renderDashboardWorkstationAttentionPopoverRows(rows) {
    if (!rows.length) {
        return `<div class="dashboard-attention-tooltip-row"><div class="dashboard-attention-tooltip-text text-slate-100">${@json(__('No displays currently need attention in this workstation.'))}</div></div>`;
    }

    return `${rows.map((row) => `
        <div class="dashboard-attention-tooltip-row">
            <div style="display:flex;align-items:baseline;justify-content:space-between;gap:8px;min-width:0;">
                <div class="dashboard-attention-tooltip-name">${dashboardEscapeHtml(row.displayName || '-')}</div>
                <div class="dashboard-attention-tooltip-time">${dashboardEscapeHtml(row.updatedAt || '-')}</div>
            </div>
            <div class="dashboard-attention-tooltip-text">${dashboardEscapeHtml(row.attentionText || 'No alert detail')}</div>
        </div>
    `).join('')}<div class="dashboard-attention-tooltip-row" style="padding-top:7px;padding-bottom:7px;"><div class="dashboard-attention-tooltip-time" style="margin-top:0;font-size: var(--type-caption);color:#94a3b8;">${@json(__('Open workstation drawer to load more.'))}</div></div>`;
}


function attachDashboardWorkstationAttentionPopovers(holder) {
    if (!holder) return;

    holder.querySelectorAll('[data-attention-popover-anchor]').forEach((anchor) => {
        if (anchor.dataset.popoverBound === '1') return;
        anchor.dataset.popoverBound = '1';

        const body = anchor.querySelector('[data-attention-popover-body]');
        const workstationId = anchor.getAttribute('data-workstation-id');
        if (!body || !workstationId) return;

        const load = async () => {
            if (body.dataset.loaded === '1' || body.dataset.loading === '1') return;
            body.dataset.loading = '1';
            body.innerHTML = `<div class="dashboard-attention-tooltip-row"><div class="dashboard-attention-tooltip-time">${@json(__('Loading attention details...'))}</div></div>`;
            try {
                const rows = await loadDashboardWorkstationAttentionPreview(workstationId);
                body.innerHTML = renderDashboardWorkstationAttentionPopoverRows(rows);
                body.dataset.loaded = '1';
            } catch (error) {
                body.innerHTML = `<div class="dashboard-attention-tooltip-row"><div class="dashboard-attention-tooltip-text">${@json(__('Failed to load attention details.'))}</div></div>`;
            } finally {
                body.dataset.loading = '0';
            }
        };

        anchor.addEventListener('mouseenter', load);
        anchor.addEventListener('focusin', load);
        const trigger = anchor.querySelector('[data-attention-popover-trigger]');
        trigger?.addEventListener('click', () => {
            const open = anchor.classList.toggle('is-open');
            trigger.setAttribute('aria-expanded', String(open));
            const bubble = anchor.querySelector('.dashboard-attention-tooltip-bubble');
            if (bubble) bubble.hidden = !open;
            if (open) load();
        });
        trigger?.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                anchor.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
                const bubble = anchor.querySelector('.dashboard-attention-tooltip-bubble');
                if (bubble) bubble.hidden = true;
                event.stopPropagation();
            }
        });
    });
}








function renderDashboardWorkstationCard(item) {
    const connection = item.connection || {};
    const fallback = dashboardWorkstationConnectionMeta(item.lcColor, item.lastConnected);
    const state = connection.state || (item.lcColor === 'success' ? 'online' : 'offline');
    const label = connection.label || fallback.label;
    const lastContact = connection.lastContactFormatted || item.lastConnected || '-';
    const attentionCount = Number(item.attentionCount || 0);
    const hasAttention = attentionCount > 0;
    const name = String(item.name || '').trim() || @json(__('Unnamed workstation'));
    return `<article class="dashboard-fleet-card">
        <header class="dashboard-fleet-card-heading">
            <img src="{{ asset('images/entity-details/workstation-row-glass.webp') }}" width="32" height="28" alt="">
            <button type="button" class="dashboard-fleet-name" title="${dashboardEscapeHtml(name)}" onclick="window.dashboardOpenHierarchyFromFleet('workstation', ${Number(item.id)})">${dashboardEscapeHtml(name)}</button>
            <span class="dashboard-fleet-connection" data-state="${dashboardEscapeHtml(state)}" title="${dashboardEscapeHtml(connection.explanation || fallback.helper)}">${dashboardEscapeHtml(label)}</span>
        </header>
        <div class="dashboard-fleet-scope">
            ${dashboardHierarchyButton('workgroup',Number(item.wgId || 0),item.wgName || '-',hierarchyIcons.workgroup)}
            ${dashboardHierarchyButton('facility',Number(item.facId || 0),item.facName || '-',hierarchyIcons.facility)}
        </div>
        <div class="dashboard-fleet-metrics">
            <dl><dt>{{ __('Attached displays') }}</dt><dd>${Number(item.displaysCount || 0)}</dd></dl>
            <div class="dashboard-attention-tooltip-cell" ${hasAttention ? `data-attention-popover-anchor="1" data-workstation-id="${Number(item.id)}"` : ''}>
                <${hasAttention ? `button type="button" data-attention-popover-trigger aria-expanded="false" aria-controls="dashboard-ws-attention-${Number(item.id)}"` : 'div'} class="dashboard-fleet-attention" data-has-attention="${hasAttention}">
                    <span>{{ __('Displays needing attention') }}</span><strong>${attentionCount}</strong>
                </${hasAttention ? 'button' : 'div'}>
                ${hasAttention ? `<div id="dashboard-ws-attention-${Number(item.id)}" role="region" aria-label="{{ __('Attention details') }}" class="dashboard-attention-tooltip-bubble" hidden><div data-attention-popover-body></div></div>` : ''}
            </div>
        </div>
        <footer class="dashboard-fleet-card-footer">
            <div><span>{{ __('Last Connected') }}</span><time>${dashboardEscapeHtml(lastContact)}</time></div>
            <button type="button" class="dashboard-fleet-open" onclick="window.dashboardOpenHierarchyFromFleet('workstation', ${Number(item.id)})">{{ __('Open workstation') }}<span aria-hidden="true">→</span></button>
        </footer>
    </article>`;
}

    async function renderDashboardWorkstationModalPage(page = 1, limit = 10, silent = false) {
        const holder = document.getElementById('dashboard-stat-modal-grid');
        if (!holder) {
            return;
        }

        const state = window.dashboardWorkstationModalState;
        state.page = page;
        state.limit = limit;
        const generation = state.requestId = (state.requestId || 0) + 1;
        const searchAtStart = state.search;

        await loadDashboardWorkstationFacilities();
        await loadDashboardWorkstationWorkgroups(state.facilityId);

        const query = new URLSearchParams({
            page: String(page),
            limit: String(limit)
        });
        if (state.search) {
            query.set('search', state.search);
        }
        if (state.facilityId) {
            query.set('facility_id', state.facilityId);
        }
        if (state.workgroupId) {
            query.set('workgroup_id', state.workgroupId);
        }

        if (!silent) holder.innerHTML = `
            <div data-pl-skeleton="list" role="status" aria-label="${dashboardEscapeHtml(@json(__('Loading workstation records...')))}">${dashboardEscapeHtml(@json(__('Loading workstation records...')))}</div>
        `;

        try {
            const response = await fetch(`/api/workstations?${query.toString()}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const payload = await response.json();
            if (generation !== state.requestId || searchAtStart !== state.search || window.currentDashboardStatModalKey !== 'workstations') return false;
            const items = payload.data || [];
            const total = Number(payload.total || 0);
            const totalPages = Math.max(1, Math.ceil(total / limit));
            const currentPage = Math.min(Math.max(page, 1), totalPages);
            const from = total === 0 ? 0 : ((currentPage - 1) * limit) + 1;
            const to = total === 0 ? 0 : Math.min(currentPage * limit, total);
            const paginationItems = dashboardPaginationItems(currentPage, totalPages);
            const facilities = state.facilities || [];
            const workgroups = state.workgroups || [];

            const markup = `
                <div class="dashboard-fleet-body">
                    <div class="dashboard-fleet-filters">
                        <div class="dashboard-fleet-filter-fields">
                            <label class="block">
                                <span class="mb-2 block text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Search') }}</span>
                                <input data-workstation-modal-search type="text" value="${dashboardEscapeHtml(state.search)}" placeholder="Search workstation name..." class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-sky-300 focus:ring-2 focus:ring-sky-100">
                            </label>
                            <label class="block">
                                <span class="mb-2 block text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Facility') }}</span>
                                @if(!$isSuperDashboard)
                                    <input type="text" readonly data-fixed-facility value="${dashboardEscapeHtml(@json(optional($user->facility)->name))}" class="fixed-facility-field h-11 w-full rounded-xl border border-slate-200 px-4 text-sm font-medium text-slate-700">
                                @endif
                                <select data-workstation-modal-facility @if(!$isSuperDashboard) hidden data-custom-select="off" @endif class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 outline-none transition focus:border-sky-300 focus:ring-2 focus:ring-sky-100">
                                    <option value="">{{ __('All facilities') }}</option>
                                    ${facilities.map((facility) => `<option value="${facility.id}" ${String(state.facilityId) === String(facility.id) ? 'selected' : ''}>${dashboardEscapeHtml(facility.name)}</option>`).join('')}
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-2 block text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Workgroup') }}</span>
                                <select data-workstation-modal-workgroup class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 outline-none transition focus:border-sky-300 focus:ring-2 focus:ring-sky-100">
                                    <option value="">{{ __('All workgroups') }}</option>
                                    ${workgroups.map((workgroup) => `<option value="${workgroup.id}" ${String(state.workgroupId) === String(workgroup.id) ? 'selected' : ''}>${dashboardEscapeHtml(workgroup.name)}</option>`).join('')}
                                </select>
                            </label>
                            <button type="button" data-workstation-modal-reset class="dashboard-fleet-reset">{{ __('Reset filters') }}</button>
                        </div>
                    </div>
                    <div data-fleet-records>${items.length
                        ? `<div class="dashboard-fleet-cards">${items.map(renderDashboardWorkstationCard).join('')}</div>`
                        : `<div class="dashboard-metric-empty" role="status"><strong>{{ __('No workstation records found') }}</strong><span>{{ __('There are no workstation records available in the current dashboard scope.') }}</span></div>`
                    }</div>
                </div>
                <div class="dashboard-fleet-pagination" data-fleet-pagination>
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs font-medium text-slate-500">${@json(__('Showing'))} ${from} ${@json(__('to'))} ${to} ${@json(__('of'))} ${total} ${@json(__('results'))}</p>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="button" ${currentPage === 1 ? 'disabled' : ''} data-workstation-modal-page="${currentPage - 1}" class="inline-flex h-9 items-center justify-center rounded-full px-4 text-sm font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 disabled:pointer-events-none disabled:opacity-40">${@json(__('Prev'))}</button>
                            ${paginationItems.map((item) => {
                                if (item === 'ellipsis') {
                                    return '<span class="px-1 text-sm font-semibold text-slate-400">...</span>';
                                }
                                const active = item === currentPage;
                                return `<button type="button" data-workstation-modal-page="${item}" class="inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-full border px-3 text-sm font-semibold transition ${active ? 'border-sky-500 bg-sky-500 text-white shadow-sm' : 'border-transparent text-slate-600 hover:border-slate-200 hover:bg-slate-50 hover:text-slate-900'}">${item}</button>`;
                            }).join('')}
                            <button type="button" ${currentPage >= totalPages ? 'disabled' : ''} data-workstation-modal-page="${currentPage + 1}" class="inline-flex h-9 items-center justify-center rounded-full px-4 text-sm font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 disabled:pointer-events-none disabled:opacity-40">${@json(__('Next'))}</button>
                        </div>
                    </div>
                </div>
            `;

            const existingRecords = holder.querySelector('[data-fleet-records]');
            const keepFilters = silent && existingRecords;
            if (keepFilters) {
                const next = document.createElement('template'); next.innerHTML = markup;
                existingRecords.innerHTML = next.content.querySelector('[data-fleet-records]').innerHTML;
                holder.querySelector('[data-fleet-pagination]').innerHTML = next.content.querySelector('[data-fleet-pagination]').innerHTML;
            } else holder.innerHTML = markup;

            attachDashboardWorkstationAttentionPopovers(holder);

            holder.querySelectorAll('[data-workstation-modal-page]').forEach((button) => {
                button.addEventListener('click', () => {
                    const nextPage = Number(button.getAttribute('data-workstation-modal-page'));
                    if (!Number.isNaN(nextPage) && nextPage >= 1 && nextPage <= totalPages) {
                        renderDashboardWorkstationModalPage(nextPage, limit);
                    }
                });
            });

            if (!keepFilters) {
            const searchInput = holder.querySelector('[data-workstation-modal-search]');
            const facilitySelect = holder.querySelector('[data-workstation-modal-facility]');
            const workgroupSelect = holder.querySelector('[data-workstation-modal-workgroup]');
            const resetButton = holder.querySelector('[data-workstation-modal-reset]');

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    clearTimeout(window.dashboardWorkstationSearchTimer);
                    window.dashboardWorkstationModalState.search = searchInput.value.trim();
                    window.dashboardWorkstationSearchTimer = setTimeout(() => {
                        renderDashboardWorkstationModalPage(1, limit, true);
                    }, 250);
                });
            }

            if (facilitySelect) {
                facilitySelect.addEventListener('change', async () => {
                    window.dashboardWorkstationModalState.facilityId = facilitySelect.value;
                    window.dashboardWorkstationModalState.workgroupId = '';
                    await loadDashboardWorkstationWorkgroups(facilitySelect.value);
                    renderDashboardWorkstationModalPage(1, limit);
                });
            }

            if (workgroupSelect) {
                workgroupSelect.addEventListener('change', () => {
                    window.dashboardWorkstationModalState.workgroupId = workgroupSelect.value;
                    renderDashboardWorkstationModalPage(1, limit);
                });
            }

            if (resetButton) {
                resetButton.addEventListener('click', async () => {
                    window.dashboardWorkstationModalState.search = '';
                    window.dashboardWorkstationModalState.facilityId = '';
                    window.dashboardWorkstationModalState.workgroupId = '';
                    await loadDashboardWorkstationWorkgroups('');
                    renderDashboardWorkstationModalPage(1, limit);
                });
            }

            }

            if (window.lucide) {
                window.lucide.createIcons();
            }
        } catch (error) {
            if (generation !== state.requestId) return false;
            if (silent) throw error;
            holder.innerHTML = `
                <div class="flex min-h-[16rem] flex-col items-center justify-center px-6 py-12 text-center">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-amber-700 shadow-sm">
                        <i data-lucide="triangle-alert" class="h-7 w-7"></i>
                    </div>
                    <h4 class="mt-4 text-lg font-bold text-slate-900">${@json(__('Unable to load workstation records'))}</h4>
                    <p class="mt-2 max-w-md text-sm text-slate-500">${@json(__('Please try again or open the full workstation page for a broader view.'))}</p>
                </div>
            `;
            if (window.lucide) {
                window.lucide.createIcons();
            }
        }
    }

    const dashboardPageRuntime = {
        active: true,
        timeoutIds: new Set(),
        idleIds: new Set(),
        listeners: [],
        abortControllers: new Set(),
    };

    function dashboardAddListener(target, type, handler, options) {
        if (!target || typeof target.addEventListener !== 'function' || typeof handler !== 'function') {
            return;
        }

        target.addEventListener(type, handler, options);
        dashboardPageRuntime.listeners.push(() => {
            try {
                target.removeEventListener(type, handler, options);
            } catch (_) {}
        });
    }

    function dashboardDeferRender(fn, timeout = 160) {
        if (typeof fn !== 'function') {
            return;
        }

        const wrapped = () => {
            if (!dashboardPageRuntime.active) {
                return;
            }
            fn();
        };

        if (typeof window.requestIdleCallback === 'function') {
            const idleId = window.requestIdleCallback(() => {
                dashboardPageRuntime.idleIds.delete(idleId);
                wrapped();
            }, { timeout });
            dashboardPageRuntime.idleIds.add(idleId);
            return;
        }

        const timeoutId = window.setTimeout(() => {
            dashboardPageRuntime.timeoutIds.delete(timeoutId);
            wrapped();
        }, Math.min(timeout, 120));
        dashboardPageRuntime.timeoutIds.add(timeoutId);
    }

    window.dashboardGridsRendered = false;
    window.dashboardRefreshInFlight = false;
    window.currentDashboardStatModalKey = null;
    const canManageDashboardTasks = @json($dashboardJs['canManageDashboardTasks']);
    const dashboardNoActionsLabel = @json($dashboardJs['noActions']);
    const dashboardScheduleTaskLabel = @json($dashboardJs['scheduleTask']);
    const dashboardDeleteTaskLabel = @json($dashboardJs['deleteTask']);
    const dashboardGridText = @json($dashboardJs['grid']);
    const dashboardHistorySummaryText = @json($dashboardJs['historySummary']);

    function dashboardEnsureSingletonRoot(id, root) {
        if (!id || !root) return root;
        document.querySelectorAll(`#${id}`).forEach((node) => {
            if (node !== root) {
                node.remove();
            }
        });
        return root;
    }

    const dashboardHistorySummaryModal = {
        activeId: null,
        init() {
            this.root = document.getElementById('dashboard-history-summary-modal');
            this.root = dashboardEnsureSingletonRoot('dashboard-history-summary-modal', this.root);
            if (!this.root || this.initialized) return;
            if (this.root.parentElement !== document.body) {
                document.body.appendChild(this.root);
            }
            this.initialized = true;
            this.overlay = this.root.querySelector('[data-dashboard-history-summary-overlay]');
            this.panel = this.root.querySelector('[data-dashboard-history-summary-panel]');
            this.body = document.getElementById('dashboard-history-summary-body');
            this.title = document.getElementById('dashboard-history-summary-title');
            this.subtitle = document.getElementById('dashboard-history-summary-subtitle');
            this.printLink = document.getElementById('dashboard-history-summary-print');
            this.downloadLink = document.getElementById('dashboard-history-summary-download');

            this.root.querySelectorAll('[data-dashboard-history-summary-close]').forEach((button) => {
                button.addEventListener('click', () => this.close());
            });
            this.overlay?.addEventListener('click', () => this.close());
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && this.root && !this.root.classList.contains('hidden')) {
                    this.close();
                }
            });
        },
        openSkeleton(id, name) {
            this.activeId = id;
            this.opener = document.activeElement;
            this.parentInvestigation = document.getElementById('dashboard-investigate-drawer');
            if (this.parentInvestigation?.classList.contains('hidden')) this.parentInvestigation = null;
            if (this.parentInvestigation) this.parentInvestigation.inert = true;
            this.title.textContent = name || dashboardHistorySummaryText.summaryTitle;
            this.subtitle.textContent = dashboardHistorySummaryText.loadingReportSummary;
            this.body.innerHTML = `<div data-pl-skeleton="report" role="status" aria-label="${dashboardEscapeHtml(dashboardHistorySummaryText.loadingReportSummary)}">${dashboardEscapeHtml(dashboardHistorySummaryText.loadingReportSummary)}</div>`;
            this.printLink.setAttribute('href', '#');
            this.downloadLink?.setAttribute('href', '#');
            [this.printLink, this.downloadLink].forEach((link) => {
                link?.setAttribute('aria-disabled', 'true');
                link?.setAttribute('tabindex', '-1');
            });
            this.root.classList.remove('hidden');
            requestAnimationFrame(() => {
                this.overlay?.classList.remove('opacity-0');
                this.panel?.classList.remove('translate-x-full');
                this.root.querySelector('[data-dashboard-history-summary-close]')?.focus({preventScroll:true});
            });
            document.body.classList.add('overflow-hidden');
            if (window.lucide) window.lucide.createIcons();
        },
        close() {
            if (!this.root || this.root.classList.contains('hidden')) return;
            this.overlay?.classList.add('opacity-0');
            this.panel?.classList.add('translate-x-full');
            window.setTimeout(() => {
                this.root.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                if (this.parentInvestigation) this.parentInvestigation.inert = false;
                if (this.opener?.isConnected) this.opener.focus({preventScroll:true});
            }, 200);
        },
        renderBadge(label, tone) {
            const map = {
                success: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                danger: 'bg-rose-50 text-rose-700 ring-rose-200',
                warning: 'bg-amber-50 text-amber-700 ring-amber-200',
                neutral: 'bg-slate-100 text-slate-600 ring-slate-200',
            };
            const cls = map[tone] || map.neutral;
            return `<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ${cls}">${dashboardEscapeHtml(label || '-')}</span>`;
        },
        renderSyncResolution(resolution) {
            if (!resolution || resolution.method === 'exact') {
                return '';
            }

            const methodLabelMap = {
                single_display_fallback: 'Single-display fallback',
                stored_mapping: 'Stored workstation mapping',
                signal_match: 'Signal match',
                unresolved: 'Unresolved',
            };

            const confidenceTone = {
                high: 'success',
                medium: 'warning',
                low: 'danger',
            };

            const methodLabel = methodLabelMap[resolution.method] || resolution.method || 'Fallback';
            const confidenceLabel = resolution.confidence
                ? `${dashboardHistorySummaryText.resolutionConfidence}: ${resolution.confidence}`
                : dashboardHistorySummaryText.resolutionConfidence;

            return `
                <section class="dashboard-investigation-section">
                    <div class="flex flex-wrap items-center gap-2">
                        ${this.renderBadge(dashboardHistorySummaryText.syncResolution, 'warning')}
                        ${this.renderBadge(methodLabel, 'warning')}
                        ${this.renderBadge(confidenceLabel, confidenceTone[resolution.confidence] || 'neutral')}
                    </div>
                    <p class="mt-3 text-sm leading-6 text-amber-900">${dashboardEscapeHtml(resolution.notes || dashboardHistorySummaryText.historyMatchedByServer)}</p>
                    ${resolution.requestedClientId ? `<p class="mt-2 text-xs font-medium text-amber-800">Client display id: ${dashboardEscapeHtml(String(resolution.requestedClientId))}</p>` : ''}
                </section>
            `;
        },
        renderInfoGrid(items) {
            if (!items?.length) return '';
            return `<section class="dashboard-investigation-section">
                <div class="dashboard-investigation-scope-grid">${items.map((item) => `
                    <div>
                        <span class="dashboard-investigation-scope-label">${dashboardEscapeHtml(item.label || '-')}</span>
                        <strong>${dashboardEscapeHtml(item.value || '-')}</strong>
                    </div>`).join('')}
                </div>
            </section>`;
        },
        normalizeInfoLabel(value) {
            return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, '');
        },
        filterHeaderInfo(items) {
            if (!Array.isArray(items) || !items.length) return [];

            const hiddenLabels = new Set([
                dashboardHistorySummaryText.facility,
                dashboardHistorySummaryText.workgroup,
                dashboardHistorySummaryText.workstation,
                dashboardHistorySummaryText.displayLabel,
                dashboardHistorySummaryText.performedAt,
                dashboardHistorySummaryText.result,
                'Report Name',
                'Performed Date',
            ].map((label) => this.normalizeInfoLabel(label)));
            const seen = new Set();

            return items.filter((item) => {
                const labelKey = this.normalizeInfoLabel(item?.label);
                const valueKey = String(item?.value || '').trim().toLowerCase();
                const pairKey = `${labelKey}:${valueKey}`;

                if (!labelKey || hiddenLabels.has(labelKey) || seen.has(pairKey)) {
                    return false;
                }

                seen.add(pairKey);
                return true;
            });
        },
        renderSection(section) {
            const scores = Array.isArray(section.scores) ? section.scores : [];
            const questions = Array.isArray(section.questions) ? section.questions : [];
            const comment = section.comment || '';
            const graphs = Array.isArray(section.graphs) ? section.graphs : [];
            return `
                <section class="dashboard-investigation-section dashboard-investigation-report-section">
                    <div class="dashboard-investigation-section-label">Detailed responses</div>
                    <h4>${dashboardEscapeHtml(section.name || dashboardHistorySummaryText.section)}</h4>
                    ${scores.length ? `
                        <div class="mt-4">
                            <div class="dashboard-investigation-score-row is-head">
                                <span>${dashboardEscapeHtml(dashboardHistorySummaryText.score)}</span>
                                <span>${dashboardEscapeHtml(dashboardHistorySummaryText.limit)}</span>
                                <span>${dashboardEscapeHtml(dashboardHistorySummaryText.measured)}</span>
                                <span>${dashboardEscapeHtml(dashboardHistorySummaryText.status)}</span>
                            </div>
                            ${scores.map((score) => `
                                <div class="dashboard-investigation-score-row">
                                    <span>${dashboardEscapeHtml(score.name || '-')}</span>
                                    <span>${dashboardEscapeHtml(score.limit || '-')}</span>
                                    <span>${dashboardEscapeHtml(score.measured || '-')}</span>
                                    <span>${this.renderBadge(score.statusLabel || '-', score.statusTone || 'neutral')}</span>
                                </div>
                            `).join('')}
                        </div>` : ''}
                    ${questions.length ? `<div class="mt-4">${questions.map((question) => `
                        <div class="dashboard-investigation-report-row">
                            <span>${dashboardEscapeHtml(question.text || '-')}</span>
                            <span>${this.renderBadge(question.answer || '-', question.tone || 'neutral')}</span>
                        </div>`).join('')}</div>` : ''}
                    ${comment ? `
                        <div class="mt-4 border-t border-slate-200 pt-3">
                            <div class="dashboard-investigation-section-label">${dashboardEscapeHtml(dashboardHistorySummaryText.comment)}</div>
                            <p class="mt-2 text-sm font-medium leading-6 text-slate-600">${dashboardEscapeHtml(comment)}</p>
                        </div>` : ''}
                    ${graphs.map((graph) => `
                        <figure class="dashboard-history-report-chart mt-4 overflow-hidden">
                            <figcaption class="text-sm font-semibold text-slate-600">${dashboardEscapeHtml(graph.name || '')}</figcaption>
                            ${graph.url ? `<img src="${dashboardEscapeHtml(graph.url)}" class="mt-2 w-full" alt="">` : (graph.svg || '')}
                        </figure>`).join('')}
                </section>`;
        },
        render(payload) {
            this.title.textContent = payload.name || dashboardHistorySummaryText.summaryTitle;
            this.subtitle.innerHTML = `${dashboardEscapeHtml(payload.performedAt || '-')} &middot; ${dashboardEscapeHtml(payload.display?.display || '-')}`;
            const printUrl = payload.printUrl || '#';
            const downloadUrl = printUrl && printUrl !== '#'
                ? `${printUrl}${String(printUrl).includes('?') ? '&' : '?'}download=1`
                : '#';
            this.printLink.setAttribute('href', printUrl);
            this.downloadLink?.setAttribute('href', downloadUrl);
            [[this.printLink, printUrl], [this.downloadLink, downloadUrl]].forEach(([link, url]) => {
                if (!link) return;
                const unavailable = !url || url === '#';
                link.setAttribute('aria-disabled', String(unavailable));
                if (unavailable) link.setAttribute('tabindex', '-1');
                else link.removeAttribute('tabindex');
            });
            this.body.innerHTML = window.PerfectlumReportSummary.render(payload);
            if (window.lucide) window.lucide.createIcons();
        },
        async load(id, name) {
            this.openSkeleton(id, name);
            try {
                const payload = await Perfectlum.request(`/api/history-modal/${id}`);
                if (this.activeId !== id) return;
                this.render(payload);
            } catch (error) {
                this.body.innerHTML = `<div class="rounded-[1.5rem] border border-amber-200 bg-amber-50 px-4 py-8 text-center text-sm text-amber-700">${dashboardEscapeHtml(dashboardHistorySummaryText.failedToLoadHistorySummary)}</div>`;
            }
        }
    };

    window.refreshDashboardGrids = function () {
        if (window.dashboardRefreshInFlight) {
            return;
        }
        window.dashboardRefreshInFlight = true;
        const button = document.getElementById('dashboard-refresh-button');
        const icon = document.getElementById('dashboard-refresh-icon');
        const label = document.getElementById('dashboard-refresh-label');
        const status = document.getElementById('dashboard-refresh-status');

        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        }
        icon?.classList.add('animate-spin');
        if (label) label.textContent = @json(__('Refreshing...'));
        if (status) {
            status.textContent = @json(__('Refreshing dashboard data...'));
            status.classList.remove('text-emerald-600', 'text-rose-600');
            status.classList.add('text-slate-500');
        }

        try {
            window.sessionStorage.setItem('perfectlum.dashboard.refreshPending', String(Date.now()));
        } catch (_) {}

        window.setTimeout(() => window.location.reload(), 80);
    };

    function renderDashboardDueTaskActions(row) {
        const detailPayload = JSON.stringify({
            id: Number(row?.id || 0),
            type: row?.type,
            taskName: row?.taskName || '-',
            scheduleName: row?.scheduleName || '-',
            dueAt: row?.dueAt || '-',
            dueColor: row?.dueColor || row?.statusColor || '',
            displayId: Number(row?.displayId || 0),
            displayName: row?.displayName || '-',
            wsId: Number(row?.wsId || 0),
            wsName: row?.wsName || '-',
            wgId: Number(row?.wgId || 0),
            wgName: row?.wgName || '-',
            facId: Number(row?.facId || 0),
            facName: row?.facName || '-',
            reschedule: row?.reschedule || null,
        });

        return `
            <div class="flex items-center justify-center gap-2">
                <button
                    type="button"
                    data-dashboard-task-menu="${Number(row.id)}"
                    data-dashboard-task-record="${dashboardEscapeHtml(detailPayload)}"
                    class="dashboard-task-icon-action"
                    title="${@json(__('More actions'))}"
                    aria-label="${dashboardEscapeHtml(`${@json(__('More actions'))}: ${row?.taskName || '-'} — ${row?.displayName || '-'}`)}"
                    aria-haspopup="menu" aria-expanded="false" aria-controls="dashboard-task-actions-menu"
                >
                    <img src="{{ asset('images/modal-consistency/due-list-menu.svg') }}" width="14.391" height="14.391" alt="">
                </button>
            </div>
        `;
    }

    function dashboardCloseTaskMenu() {
        const menu = document.getElementById('dashboard-task-actions-menu');
        if (menu?.matches(':popover-open')) menu.hidePopover();
    }

    function dashboardOpenTaskMenu(trigger) {
        let menu = document.getElementById('dashboard-task-actions-menu');
        if (!menu) {
            menu = document.createElement('div');
            menu.id = 'dashboard-task-actions-menu';
            menu.className = 'dashboard-task-actions-menu';
            menu.setAttribute('role', 'menu');
            menu.setAttribute('popover', 'auto');
            menu.setAttribute('aria-label', @json(__('Task actions')));
            document.body.appendChild(menu);
            dashboardAddListener(menu, 'toggle', () => {
                if (!menu.matches(':popover-open')) menu.opener?.setAttribute('aria-expanded', 'false');
            });
        }
        const sameTrigger = menu.opener === trigger;
        if (menu.matches(':popover-open')) {
            dashboardCloseTaskMenu();
            if (sameTrigger) return;
        }
        menu.opener = trigger;
        trigger.popoverTargetElement = menu;
        menu.innerHTML = `<button type="button" role="menuitem" data-dashboard-task-detail="${dashboardEscapeHtml(trigger.dataset.dashboardTaskRecord || '{}')}"><img src="{{ asset('images/modal-consistency/due-arrow.svg') }}" width="12.594" height="12.594" alt="">${dashboardEscapeHtml(@json(__('View details')))}</button>`
            + (canManageDashboardTasks ? `<button type="button" role="menuitem" data-dashboard-due-task-delete="${Number(trigger.dataset.dashboardTaskMenu)}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6m4-6v6"/></svg>${dashboardEscapeHtml(dashboardDeleteTaskLabel)}</button>` : '');
        const rect = trigger.getBoundingClientRect();
        menu.style.left = '0px';
        menu.style.top = '0px';
        trigger.setAttribute('aria-expanded', 'true');
        menu.showPopover({ source: trigger });
        // The desktop shell uses CSS zoom; viewport coordinates need its rendered scale.
        const bounds = menu.getBoundingClientRect();
        const scale = bounds.width / menu.offsetWidth || 1;
        const left = Math.max(8, Math.min(rect.right - bounds.width, window.innerWidth - bounds.width - 8));
        const top = rect.bottom + bounds.height + 6 > window.innerHeight
            ? Math.max(8, rect.top - bounds.height - 6)
            : rect.bottom + 6;
        menu.style.left = `${(left - bounds.left) / scale}px`;
        menu.style.top = `${(top - bounds.top) / scale}px`;
        menu.querySelector('button').focus({ preventScroll: true });
    }

    async function deleteDashboardDueTask(id) {
        const formData = new FormData();
        formData.append('_token', @json($dashboardJs['csrfToken']));
        formData.append('id', id);

        try {
            const payload = await Perfectlum.postForm(@json($dashboardJs['deleteTaskUrl']), formData);
            if (!payload.success) {
                notify('failed', payload.msg || 'Failed to delete task.');
                return;
            }

            notify('success', payload.msg || 'Task deleted successfully.');
            if (window.currentDashboardStatModalKey === 'due_tasks') {
                window.openDashboardStatModal('due_tasks');
            }
            window.refreshDashboardGrids?.();
        } catch (error) {
            notify('failed', 'Failed to delete task.');
        }
    }

    window.hierarchyIcons = window.hierarchyIcons || {
        workstation: '<svg class="h-3.5 w-3.5 opacity-60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>',
        workgroup: '<svg class="h-3.5 w-3.5 opacity-60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        facility: '<svg class="h-3.5 w-3.5 opacity-60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M8 10h.01"/><path d="M16 10h.01"/><path d="M8 14h.01"/><path d="M16 14h.01"/></svg>',
        display: '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
        history: '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
    };
    const hierarchyIcons = window.hierarchyIcons;

    const dashboardNativeModalConfig = {
        displays_ok: {
            endpoint: (page = 1, limit = 10, search = '') => `/api/displays?type=ok&page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`,
            fullUrl: @json($dashboardJs['modals']['displays_ok']['fullUrl']),
            eyebrow: @json($dashboardJs['modals']['displays_ok']['eyebrow']),
            title: @json($dashboardJs['modals']['displays_ok']['title']),
            description: @json($dashboardJs['modals']['displays_ok']['description']),
        },
        displays_failed: {
            endpoint: (page = 1, limit = 10, search = '') => `/api/displays?type=failed&sort=updated_at&order=desc&page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`,
            fullUrl: @json($dashboardJs['modals']['displays_failed']['fullUrl']),
            eyebrow: @json($dashboardJs['modals']['displays_failed']['eyebrow']),
            title: @json($dashboardJs['modals']['displays_failed']['title']),
            description: @json($dashboardJs['modals']['displays_failed']['description']),
        },
        past_issues: {
            endpoint: (page = 1, limit = 10, search = '') => `/api/displays?type=past_issue&sort=updated_at&order=desc&page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`,
            fullUrl: @json($dashboardJs['modals']['past_issues']['fullUrl']),
            eyebrow: @json($dashboardJs['modals']['past_issues']['eyebrow']),
            title: @json($dashboardJs['modals']['past_issues']['title']),
            description: @json($dashboardJs['modals']['past_issues']['description']),
        },
        due_tasks: {
            endpoint: (page = 1, limit = 10, search = '') => `/api/due-tasks?page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`,
            fullUrl: @json($dashboardJs['modals']['due_tasks']['fullUrl']),
            eyebrow: @json($dashboardJs['modals']['due_tasks']['eyebrow']),
            title: @json($dashboardJs['modals']['due_tasks']['title']),
            description: @json($dashboardJs['modals']['due_tasks']['description']),
        },
        workstations: {
            fullUrl: @json($dashboardJs['modals']['workstations']['fullUrl']),
            eyebrow: @json($dashboardJs['modals']['workstations']['eyebrow']),
            title: @json($dashboardJs['modals']['workstations']['title']),
            description: @json($dashboardJs['modals']['workstations']['description']),
            custom: true,
        }
    };

    window.dashboardNativeModalState = { key: null, page: 1, limit: 10, total: 0 };

    function dashboardNativeTable(columns, rows, maxHeightClass = 'max-h-[30rem]') {
        return `
            <div class="dashboard-editorial-scroll ${maxHeightClass}">
                <table class="dashboard-editorial-table min-w-full">
                    <thead><tr>${columns.map((col) => {
                        const label = typeof col === 'string' ? col : (col.label || '');
                        const center = typeof col === 'object' && !!col.center;
                        return `<th scope="col" class="${center ? 'text-center' : ''}">${dashboardEscapeHtml(label)}</th>`;
                    }).join('')}</tr></thead>
                    <tbody>${rows.join('')}</tbody>
                </table>
            </div>
        `;
    }

    function dashboardNativeEmpty(message) {
        return `<div class="dashboard-metric-empty" role="status">${dashboardEscapeHtml(message)}</div>`;
    }

    function dashboardFailedDisplayRow(item) {
        return `<tr>
            <td class="w-[46%]">${dashboardDisplayIdentity(item)}</td>
            <td class="w-[42%]">${dashboardAttentionSummary(item)}</td>
            <td class="w-[12%] text-center"><div class="flex items-center justify-center">${dashboardRenderInvestigateAction(item, 'current')}</div></td>
        </tr>`;
    }

    function dashboardFetchJsonNative(url) {
        const controller = typeof AbortController === 'function' ? new AbortController() : null;
        if (controller) {
            dashboardPageRuntime.abortControllers.add(controller);
        }

        return fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            ...(controller ? { signal: controller.signal } : {}),
        })
            .then((r) => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then((payload) => {
                if (!dashboardPageRuntime.active) {
                    throw new Error('Dashboard runtime is inactive');
                }
                return payload;
            })
            .finally(() => {
                if (controller) {
                    dashboardPageRuntime.abortControllers.delete(controller);
                }
            });
    }

    function dashboardResultBadgeNative(result) {
        const key = String(result || '').toLowerCase();
        const label = {ok: dashboardGridText.pass, fail: dashboardGridText.fail, skipped: @json(__('Skipped')), cancelled: @json(__('Cancelled'))}[key] || @json(__('Not scored'));
        const tone = key === 'ok' ? 'pass' : (key === 'fail' ? 'issue' : 'neutral');
        return `<span class="dashboard-table-badge" data-state="${tone}">${dashboardEscapeHtml(label)}</span>`;
    }

    function dashboardDueBadgeNative(color) {
        if (color === 'info') return `<span class="dashboard-table-badge" data-state="info">${dashboardEscapeHtml(dashboardGridText.awaitingResult)}</span>`;
        if (color === 'danger') return `<span class="dashboard-table-badge" data-state="issue">${dashboardEscapeHtml(dashboardGridText.overdue)}</span>`;
        if (color === 'warning') return `<span class="dashboard-table-badge" data-state="due">${dashboardEscapeHtml(dashboardGridText.today)}</span>`;
        return `<span class="dashboard-table-badge" data-state="pass">${dashboardEscapeHtml(dashboardGridText.upcoming)}</span>`;
    }

    function dashboardDisplayIdentity(item, showSync = false) {
        const displayId = Number(item.displayId || item.id || 0);
        const name = dashboardEscapeHtml(item.displayName || '-');
        const parts = String(item.displayName || '-').match(/^(.*?)\s+\(([^()]+)\)$/);
        const model = dashboardEscapeHtml(parts ? parts[1] : (item.displayName || '-'));
        return `<div class="dashboard-table-identity">
            <img class="dashboard-entity-tile" src="{{ asset('images/entity-details/display-row-glass.webp') }}" width="34" height="30" alt="">
            <div class="dashboard-identity-copy">
                <div class="dashboard-identity-heading">
                    <button type="button" onclick="window.dashboardOpenHierarchyFromFleet('display', ${displayId})" class="dashboard-primary-link" title="${name}" aria-label="${name}">${model}</button>
                    ${parts ? `<span class="dashboard-device-code" title="${dashboardEscapeHtml(parts[2])}">${dashboardEscapeHtml(parts[2])}</span>` : ''}
                </div>
                ${dashboardScopePath(item)}
                ${showSync ? `<div class="dashboard-row-meta">${dashboardEscapeHtml(@json(__('Last Sync')))}: ${dashboardEscapeHtml(dashboardDisplayTimestamp(item.updatedAt))}</div>` : ''}
            </div>
        </div>`;
    }

    function dashboardActivityLabel(name) {
        const original = String(name || '-');
        // Only known local demo metadata is shortened; persisted and client task names stay intact.
        return original.replace(/^LOCAL-DASHBOARD-REVIEW-V\d+\s+/i, '') || original;
    }

    function dashboardDueDisplayIdentity(item) {
        const id = Number(item.displayId || 0);
        const original = String(item.displayName || '-');
        const model = original.replace(/\s+\([^()]+\)$/, '');
        return `<div class="dashboard-due-identity">
            <img class="due-display-icon" src="{{ asset('images/modal-consistency/due-list-display.svg') }}" width="33.4375" height="27.1877" alt="">
            <div class="dashboard-task-display-copy">
                <button type="button" class="dashboard-due-display-link" onclick="window.dashboardOpenHierarchyFromFleet('display', ${id})" title="${dashboardEscapeHtml(original)}">${dashboardEscapeHtml(model)}</button>
                <div class="dashboard-due-scope">
                    <button type="button" onclick="window.dashboardOpenHierarchyFromFleet('workgroup', ${Number(item.wgId || 0)})"><img src="{{ asset('images/modal-consistency/due-list-workgroup.svg') }}" width="13.1235" height="11.6708" alt="">${dashboardEscapeHtml(item.wgName || '-')}</button>
                    <button type="button" onclick="window.dashboardOpenHierarchyFromFleet('workstation', ${Number(item.wsId || 0)})"><span class="due-workstation-icon" aria-hidden="true"><img src="{{ asset('images/modal-consistency/due-list-workstation-top.svg') }}" width="9.71735" height="7.03671" alt=""><img src="{{ asset('images/modal-consistency/due-list-workstation-bottom.svg') }}" width="9.71735" height="7.03659" alt=""></span>${dashboardEscapeHtml(item.wsName || '-')}</button>
                </div>
            </div>
        </div>`;
    }

    function dashboardDisplayTimestamp(value) {
        const original = String(value || '-');
        const parts = original.match(/^(\d{4})-(\d{2})-(\d{2})\s+(\d{2}:\d{2})$/);
        if (parts) {
            const month = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][Number(parts[2]) - 1];
            if (month) return `${parts[3]} ${month} ${parts[1]} · ${parts[4]}`;
        }
        return original.replace(/^(\d{1,2} [A-Za-z]{3} \d{4})\s+(\d{2}:\d{2})$/, '$1 · $2').replace(/^(Today|Yesterday),\s+/, '$1 · ');
    }

    function dashboardAttentionSummary(item, past = false) {
        const original = item.attentionText || dashboardDisplayErrorText(item.errors);
        const historySummary = ['failed_history', 'past_issue'].includes(item.attentionMode) && item.latestFailedHistoryName;
        let text = historySummary ? dashboardActivityLabel(item.latestFailedHistoryName) : original;
        if (historySummary && Number(item.unresolvedTestsCount) > 1) {
            text += ` (+${Number(item.unresolvedTestsCount) - 1} ${@json(__('more'))})`;
        }
        const summary = dashboardEscapeHtml(text);
        const label = past ? @json(__('Past issue')) : @json(__('Needs attention'));
        const failedAt = past && item.latestFailedHistoryAt && item.latestFailedHistoryAt !== '-';
        const timestamp = failedAt ? item.latestFailedHistoryAt : item.updatedAt;
        const dateLabel = failedAt ? @json(__('Failed At')) : (past ? @json(__('Last Activity')) : @json(__('Updated')));
        return `<div class="dashboard-attention-summary">
            <div class="dashboard-attention-meta">
                <span class="dashboard-table-badge" data-state="${past ? 'due' : 'issue'}">${dashboardEscapeHtml(label)}</span>
                <span class="dashboard-table-date" title="${dashboardEscapeHtml(`${dateLabel}: ${timestamp || '-'}`)}">${dashboardEscapeHtml(dashboardDisplayTimestamp(timestamp))}</span>
            </div>
            <div class="dashboard-issue-text" title="${dashboardEscapeHtml(original)}">${summary}</div>
        </div>`;
    }

    function renderDashboardNativeModalPage(page = 1, limit = 10, silent = false) {
        const state = window.dashboardNativeModalState;
        const config = dashboardNativeModalConfig[state.key];
        const holder = document.getElementById('dashboard-stat-modal-grid');
        if (!holder || !config) return;
        if (config.custom) {
            holder.innerHTML = '<div class="w-full"></div>';
            return renderDashboardWorkstationModalPage(page, limit, silent);
        }

        if (!silent) holder.innerHTML = `<div data-pl-skeleton="table" role="status" aria-label="${dashboardEscapeHtml(@json(__('Loading records...')))}">${dashboardEscapeHtml(@json(__('Loading records...')))}</div>`;
        const requestId = Number(state.requestId || 0) + 1;
        state.requestId = requestId;
        return dashboardFetchJsonNative(config.endpoint(page, limit, state.search || '')).then((payload) => {
            if (requestId !== state.requestId || state !== window.dashboardNativeModalState) return;
            const items = payload.data || [];
            const total = Number(payload.total || items.length || 0);
            state.page = page;
            state.limit = limit;
            state.total = total;
            let columns = [];
            let rows = [];

            if (state.key === 'displays_ok') {
                columns = [@json(__('Display')), {label:@json(__('Status')), center:true}];
                rows = items.map((item) => `<tr>
                    <td>${dashboardDisplayIdentity(item)}</td>
                    <td class="text-center"><span class="dashboard-table-badge" data-state="pass">${dashboardGridText.ok}</span></td>
                </tr>`);
            } else if (state.key === 'displays_failed') {
                columns = [dashboardGridText.display, dashboardGridText.errorDetails, { label: dashboardGridText.actions, center: true }];
                rows = items.map(dashboardFailedDisplayRow);
            } else if (state.key === 'past_issues') {
                columns = [dashboardGridText.display, dashboardGridText.errorDetails, { label: dashboardGridText.actions, center: true }];
                rows = items.map((item) => `<tr>
                    <td>${dashboardDisplayIdentity(item)}</td>
                    <td>${dashboardAttentionSummary(item, true)}</td>
                    <td class="text-center"><div class="flex items-center justify-center">${dashboardRenderInvestigateAction(item, 'past')}</div></td>
                </tr>`);
            } else if (state.key === 'due_tasks') {
                columns = [dashboardGridText.taskName, dashboardGridText.display, dashboardGridText.dueDate, { label: dashboardGridText.actions, center: true }];
                rows = items.map((item) => `<tr>
                    <td><div class="dashboard-due-task-name">${dashboardEscapeHtml(item.taskName || '-')}</div><div class="dashboard-schedule-label">${dashboardEscapeHtml(item.scheduleName || '-')}</div></td>
                    <td>${dashboardDueDisplayIdentity(item)}</td>
                    <td><div class="dashboard-attention-summary">${dashboardDueBadgeNative(item.dueColor || item.statusColor)}<span class="dashboard-table-date" title="${dashboardEscapeHtml(item.dueAt || '-')}">${dashboardEscapeHtml(dashboardDisplayTimestamp(item.dueAt))}</span></div></td>
                    <td class="text-center">${renderDashboardDueTaskActions(item)}</td>
                </tr>`);
            }

            const totalPages = Math.max(1, Math.ceil(total / limit));
            holder.innerHTML = dashboardNativeTable(columns, rows.length ? rows : [`<tr><td colspan="${columns.length}" class="px-6 py-8">${dashboardNativeEmpty(@json(__('No records found')))}</td></tr>`], 'max-h-[58vh]') + `
                <div class="dashboard-stat-pagination mt-4 flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500">${total ? ((page - 1) * limit) + 1 : 0}-${Math.min(page * limit, total)} / ${total}</p>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="window.changeDashboardNativeModalPage(-1)" ${page <= 1 ? 'disabled' : ''} class="inline-flex h-9 items-center rounded-full border border-slate-200 px-3 text-xs font-bold uppercase tracking-[0.12em] text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">Prev</button>
                        <span class="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">${page} / ${totalPages}</span>
                        <button type="button" onclick="window.changeDashboardNativeModalPage(1)" ${page >= totalPages ? 'disabled' : ''} class="inline-flex h-9 items-center rounded-full border border-slate-200 px-3 text-xs font-bold uppercase tracking-[0.12em] text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40">Next</button>
                    </div>
                </div>
            `;
            if (window.lucide) window.lucide.createIcons();
        }).catch(error => {
            if (silent) throw error;
            if (requestId !== state.requestId || state !== window.dashboardNativeModalState) return;
            holder.innerHTML = dashboardNativeEmpty(@json(__('Unable to load records. Please try again.')));
        });
    }

    window.changeDashboardNativeModalPage = function (delta) {
        const state = window.dashboardNativeModalState;
        const totalPages = Math.max(1, Math.ceil((state.total || 0) / (state.limit || 10)));
        const nextPage = Math.min(totalPages, Math.max(1, state.page + delta));
        if (nextPage === state.page) return;
        renderDashboardNativeModalPage(nextPage, state.limit);
    };

    const dashboardInvestigate = {
        activeDisplayId: null,
        displayName: '',
        activeMode: 'overview',
        investigationMode: 'past',
        overviewPayload: null,
        init() {
            this.root = document.getElementById('dashboard-investigate-drawer');
            this.root = dashboardEnsureSingletonRoot('dashboard-investigate-drawer', this.root);
            if (!this.root || this.initialized) return;
            if (this.root.parentElement !== document.body) {
                document.body.appendChild(this.root);
            }
            this.initialized = true;
            this.overlay = this.root.querySelector('[data-dashboard-investigate-overlay]');
            this.panel = this.root.querySelector('[data-dashboard-investigate-panel]');
            this.title = document.getElementById('dashboard-investigate-title');
            this.subtitle = document.getElementById('dashboard-investigate-subtitle');
            this.body = document.getElementById('dashboard-investigate-body');
            this.footer = document.getElementById('dashboard-investigate-footer');

            this.overlay?.addEventListener('click', () => this.close());
            this.root.querySelectorAll('[data-dashboard-investigate-close]').forEach((btn) => {
                btn.addEventListener('click', () => this.close());
            });
        },
        openSkeleton(displayId, displayName, mode = 'past') {
            this.activeDisplayId = Number(displayId || 0);
            this.activeMode = 'overview';
            this.investigationMode = mode === 'current' ? 'current' : 'past';
            this.overviewPayload = null;
            this.displayName = displayName || 'Display Investigation';
            this.setTitle(this.displayName);
            this.root.dataset.investigationView = 'overview';
            this.subtitle.textContent = this.investigationMode === 'current'
                ? 'Loading current device status and latest evidence...'
                : 'Loading latest sync, hierarchy, and recent results...';
            this.body.innerHTML = `<div data-pl-skeleton="detail" role="status" aria-label="${dashboardEscapeHtml(@json(__('Loading investigation…')))}">${dashboardEscapeHtml(@json(__('Loading investigation…')))}</div>`;
            this.footer.hidden = true;
            this.root.classList.remove('hidden');
            requestAnimationFrame(() => {
                this.overlay?.classList.remove('opacity-0');
                this.panel?.classList.remove('translate-x-full');
            });
            if (window.lucide) window.lucide.createIcons();
        },
        close() {
            if (!this.root || this.root.classList.contains('hidden')) return;
            this.overlay?.classList.add('opacity-0');
            this.panel?.classList.add('translate-x-full');
            setTimeout(() => this.root.classList.add('hidden'), 200);
        },
        updateFooter(showHistory = false) {
            if (!this.footer) return;
            const displayButton = this.footer.querySelector('[data-dashboard-investigate-open-display]');
            const historyButton = this.footer.querySelector('[data-dashboard-investigate-open-history]');
            displayButton.dataset.dashboardInvestigateOpenDisplay = String(this.activeDisplayId || 0);
            historyButton.dataset.dashboardInvestigateOpenHistory = String(this.activeDisplayId || 0);
            historyButton.hidden = !showHistory;
            this.footer.hidden = false;
        },
        setTitle(name) {
            const original = String(name || 'Display Investigation');
            this.title.textContent = original;
            this.title.title = original;
        },
        renderLocationSection(hierarchy = {}) {
            return `<section class="dashboard-investigation-section dashboard-investigation-location-section">
                <ol class="dashboard-investigation-location" aria-label="${dashboardEscapeHtml(@json(__('Display location')))}">
                    ${[['facility', @json(__('Facility'))], ['workgroup', @json(__('Workgroup'))], ['workstation', @json(__('Workstation'))]].reduceRight((children, [kind, label]) => `<li><div class="dashboard-investigation-location-node">${kind === 'workstation' ? `<span class="investigation-workstation-icon" aria-hidden="true"><img src="{{ asset('images/modal-consistency/workstation-top.svg') }}" alt=""><img src="{{ asset('images/modal-consistency/workstation-bottom.svg') }}" alt=""></span>` : `<img class="investigation-location-icon" data-kind="${kind}" src="{{ asset('images/modal-consistency') }}/${kind}.svg" alt="">`}<span class="dashboard-investigation-location-copy"><strong>${dashboardEscapeHtml(hierarchy?.[kind]?.name || '-')}</strong><span class="dashboard-investigation-location-kind">${dashboardEscapeHtml(label)}</span></span></div>${children ? `<ol>${children}</ol>` : ''}</li>`, '')}
                </ol>
            </section>`;
        },
        resultBadge(tone, label) {
            const map = {
                success: 'border-emerald-200 bg-emerald-50 text-emerald-700',
                danger: 'border-amber-200 bg-amber-50 text-amber-700',
                warning: 'border-amber-200 bg-amber-50 text-amber-700',
            };
            const cls = map[tone] || 'border-slate-200 bg-slate-50 text-slate-700';
            return `<span class="inline-flex items-center rounded-full border px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.12em] ${cls}">${dashboardEscapeHtml(label || '-')}</span>`;
        },
        renderUnresolvedIssue(item, index = 0) {
            const details = Array.isArray(item?.details) ? item.details : [];
            return `
                <article class="dashboard-investigation-past-task">
                    <div class="dashboard-investigation-past-card-header">
                        <div class="dashboard-investigation-past-card-copy">
                            <span class="dashboard-investigation-status-badge danger">Failed</span>
                            <strong class="dashboard-investigation-past-card-title">${dashboardEscapeHtml(item?.title || '-')}</strong>
                            <p class="dashboard-investigation-past-task-time">${dashboardEscapeHtml(item?.performedAt || '-')}</p>
                        </div>
                        <button
                            type="button"
                            data-dashboard-investigate-history-open="${Number(item?.historyId || 0)}"
                            data-dashboard-investigate-history-name="${dashboardEscapeHtml(item?.title || dashboardHistorySummaryText.summaryTitle)}"
                            class="dashboard-investigation-show-report"
                        >
                            Show Report
                        </button>
                    </div>
                    <details name="dashboard-investigation-failed-tasks" class="dashboard-investigation-past-disclosure" ${index === 0 ? 'open' : ''}>
                        <summary aria-label="${dashboardEscapeHtml('Toggle failed checks for ' + (item?.title || 'task'))}"><img class="investigation-chevron-down" src="{{ asset('images/modal-consistency/chevron-down.svg') }}" alt=""><img class="investigation-chevron-up" src="{{ asset('images/modal-consistency/chevron-up.svg') }}" alt=""></summary>
                    <div class="dashboard-investigation-past-details">
                        ${details.length ? details.map((detail) => `
                            <div class="dashboard-investigation-past-detail-row">
                                <span>${dashboardEscapeHtml(detail)}</span>
                                <span class="dashboard-investigation-status-badge danger">Not OK</span>
                            </div>
                        `).join('') : `
                            <div class="dashboard-investigation-past-detail-row">
                                <span>Failed result recorded. No structured question detail was found for this task.</span>
                                <span class="dashboard-investigation-status-badge danger">Not OK</span>
                            </div>
                        `}
                    </div>
                    </details>
                </article>
            `;
        },
        renderCurrentStatus(payload) {
            const history = payload?.history || {};
            const latestFailed = history.latestFailed || null;
            const latestEvaluation = history.latestEvaluation || null;
            const links = payload?.links || {};
            const hierarchy = payload?.hierarchy || {};
            const liveErrors = Array.isArray(payload?.liveErrors) ? payload.liveErrors : [];
            const unresolved = Array.isArray(history.unresolved) ? history.unresolved : [];
            const matchingFailedIssue = unresolved.find((item) => Number(item?.historyId || 0) === Number(latestFailed?.id || 0)) || unresolved[0] || null;
            const failedDetailRows = Array.isArray(matchingFailedIssue?.detailRows)
                ? matchingFailedIssue.detailRows.map((entry) => ({
                    label: String(entry?.label || '').trim(),
                    value: String(entry?.value || '').trim() || '-',
                    status: String(entry?.status || 'Not OK').trim(),
                })).filter((entry) => entry.label !== '')
                : [];
            const failedDetails = Array.isArray(matchingFailedIssue?.details)
                ? matchingFailedIssue.details.map((entry) => String(entry || '').trim()).filter(Boolean)
                : [];
            const failedMetricHighlights = Array.isArray(latestEvaluation?.highlights)
                ? latestEvaluation.highlights.map((item) => {
                    const name = String(item?.name || '').trim();
                    const measured = String(item?.measured || '').trim();
                    const limit = String(item?.limit || '').trim();
                    return {
                        label: name,
                        value: measured && measured !== '-' ? measured : (limit && limit !== '-' ? `Limit ${limit}` : '-'),
                        status: 'Not OK',
                    };
                }).filter(Boolean)
                : [];
            const rawReason = payload?.latestError || (liveErrors.length ? liveErrors[liveErrors.length - 1] : '');
            const readableErrors = liveErrors
                .map((entry) => String(entry || '').trim())
                .filter((entry) => entry !== '' && !/^[0-9]+$/.test(entry));
            const statusLabel = payload?.statusLabel || 'Live Device Alert';
            const statusTone = payload?.statusTone || 'danger';
            const statusBadgeLabel = statusTone === 'success' ? 'OK' : 'Not OK';
            const reasonItems = failedDetailRows.length
                ? failedDetailRows
                : (failedDetails.length
                ? failedDetails.map((entry) => ({ label: entry, value: '-', status: 'Not OK' }))
                : (failedMetricHighlights.length
                    ? failedMetricHighlights
                    : readableErrors.map((entry) => ({ label: entry, value: '-', status: 'Not OK' }))));
            if (!reasonItems.length) {
                const fallback = String(rawReason || '').trim();
                reasonItems.push({
                    label: fallback && !/^[0-9]+$/.test(fallback) ? fallback : 'Display health status',
                    value: payload?.statusLabel || 'Not OK',
                    status: 'Not OK',
                });
            }

            const connectionLabel = String(payload?.connectedLabel || '-');
            const connectionTone = /offline|disconnected/i.test(connectionLabel)
                ? 'is-offline'
                : (/online|connected/i.test(connectionLabel) ? '' : 'is-unknown');
            this.subtitle.innerHTML = `<span class="dashboard-investigation-connection"><span class="dashboard-investigation-online-dot ${connectionTone}"></span>${dashboardEscapeHtml(connectionLabel)}</span><span class="dashboard-investigation-sync" title="${dashboardEscapeHtml(payload?.lastSync || '-')}">Last sync ${dashboardEscapeHtml(dashboardDisplayTimestamp(payload?.lastSync || '-').replace(' · ', ' '))}</span>`;
            this.body.innerHTML = `
                <section class="dashboard-investigation-section dashboard-investigation-device-section">
                    <div class="dashboard-investigation-section-label">${dashboardEscapeHtml(@json(__('Device health')))}</div>
                    <div class="dashboard-investigation-health-summary" data-tone="${dashboardEscapeHtml(statusTone)}">
                        <strong>${dashboardEscapeHtml(statusLabel)}</strong>
                        <span class="dashboard-investigation-status-badge ${dashboardEscapeHtml(statusTone)}">${dashboardEscapeHtml(statusBadgeLabel)}</span>
                    </div>
                </section>
                ${this.renderLocationSection(hierarchy)}

                <section class="dashboard-investigation-section dashboard-investigation-evidence-section">
                    <div class="dashboard-investigation-section-top">
                        <h4 class="dashboard-investigation-section-label">${dashboardEscapeHtml(@json(__('Evidence · Reported reason')))}</h4>
                        <span class="dashboard-investigation-count-pill">${reasonItems.length} item${reasonItems.length === 1 ? '' : 's'}</span>
                    </div>

                    <div class="dashboard-investigation-evidence-table">
                        ${reasonItems.slice(0, 8).map((entry) => `
                            <div class="dashboard-investigation-evidence-row">
                                <div>
                                    <span class="dashboard-investigation-scope-label">${dashboardEscapeHtml(@json(__('Check')))}</span>
                                    <strong>${dashboardEscapeHtml(entry.label || '-')}</strong>
                                </div>
                                <span class="dashboard-investigation-status-badge danger">${dashboardEscapeHtml(entry.status || 'Not OK')}</span>
                                ${entry.value && entry.value !== '-' && String(entry.value).trim().toLowerCase() !== String(statusLabel).trim().toLowerCase() ? `<div class="dashboard-investigation-evidence-value">Value <strong>${dashboardEscapeHtml(entry.value)}</strong></div>` : ''}
                            </div>
                        `).join('')}
                    </div>
                    ${reasonItems.length > 8 ? `<p class="mt-2 text-xs font-semibold text-slate-500">+${reasonItems.length - 8} more evidence item${reasonItems.length - 8 === 1 ? '' : 's'} in the full report</p>` : ''}
                </section>

                <section class="dashboard-investigation-section dashboard-investigation-related">
                    <div class="dashboard-investigation-report-copy">
                        <h4 class="dashboard-investigation-section-label">${dashboardEscapeHtml(@json(__('Latest related result')))}</h4>
                        <strong>${dashboardEscapeHtml(latestFailed?.name || latestEvaluation?.name || 'No related failed report found')}</strong>
                        <span class="dashboard-investigation-report-date">${dashboardEscapeHtml(dashboardDisplayTimestamp(latestFailed?.performedAt || latestEvaluation?.performedAt || '-').replace(' · ', ' '))}</span>
                    </div>
                    ${latestFailed?.id ? `<button type="button" class="dashboard-investigation-outline-btn" data-dashboard-investigate-history-open="${Number(latestFailed.id)}" data-dashboard-investigate-history-name="${dashboardEscapeHtml(latestFailed.name || dashboardHistorySummaryText.summaryTitle)}">${dashboardEscapeHtml(@json(__('Open report')))} <i data-lucide="arrow-right" aria-hidden="true"></i></button>` : ''}
                </section>

            `;
            this.updateFooter(true);
            if (window.lucide) window.lucide.createIcons();
        },
        render(payload) {
            this.activeMode = 'overview';
            this.root.dataset.investigationView = 'overview';
            this.setTitle(this.displayName);
            this.overviewPayload = payload || {};
            if (this.investigationMode === 'current') {
                this.renderCurrentStatus(payload || {});
                return;
            }
            const history = payload?.history || {};
            const unresolved = Array.isArray(history.unresolved) ? history.unresolved : [];
            const lastSync = payload?.lastSync || '-';
            const wsConnected = payload?.connectedLabel || '-';

            this.subtitle.innerHTML = `<span class="dashboard-investigation-connection">${dashboardEscapeHtml(wsConnected)}</span><span class="dashboard-investigation-sync">Last sync ${dashboardEscapeHtml(dashboardDisplayTimestamp(lastSync))}</span>`;
            this.body.innerHTML = `
                <div>
                    ${this.renderLocationSection(payload?.hierarchy || {})}
                    <section class="dashboard-investigation-section dashboard-investigation-past-section">
                        <div class="dashboard-investigation-section-top dashboard-investigation-past-heading">
                            <div>
                                <div class="dashboard-investigation-section-label">Past issue</div>
                                <h4 class="mt-2 text-[15px] font-bold text-slate-900">Unresolved failed tasks</h4>
                            </div>
                            <button
                                type="button"
                                data-dashboard-investigate-open-history="${Number(this.activeDisplayId || 0)}"
                                class="dashboard-investigation-section-action"
                            >
                                Open history
                            </button>
                        </div>
                        <div class="${unresolved.length ? 'dashboard-investigation-past-list' : 'dashboard-investigation-empty-state'}">
                            ${unresolved.length ? unresolved.map((item, index) => this.renderUnresolvedIssue(item, index)).join('') : 'No unresolved failed tasks for this display.'}
                        </div>
                    </section>

                </div>
            `;
            this.updateFooter(false);
            if (window.lucide) window.lucide.createIcons();
        },
        async loadHistoryInline(id, name) {
            const historyId = Number(id || 0);
            if (!historyId) return;
            // Reuse the same report pane as Recent activity and History & Reports.
            // Closing it returns to the investigation with its accordion state intact.
            await dashboardHistorySummaryModal.load(historyId, name || dashboardHistorySummaryText.summaryTitle);
        },
        backToOverview() {
            if (this.overviewPayload) {
                this.render(this.overviewPayload);
            }
        },
        inlineBadge(label, tone = 'neutral') {
            const cls = tone === 'success'
                ? 'success'
                : (tone === 'danger' || tone === 'warning' ? 'danger' : 'neutral');
            return `<span class="dashboard-investigation-status-badge ${cls}">${dashboardEscapeHtml(label || '-')}</span>`;
        },
        renderInlineReportSection(section, title, scoredFirst) {
            const scores = [...(section?.scores || [])];
            if (scoredFirst) {
                const unscored = (score) => !score.statusTone || score.statusTone === 'neutral';
                scores.sort((a, b) => Number(unscored(a)) - Number(unscored(b)));
            }
            const questions = Array.isArray(section?.questions) ? section.questions : [];
            const comment = section?.comment || '';
            const graphs = (section?.graphs || []).filter((graph) => graph.url || graph.svg);
            const heading = title || section?.name || dashboardHistorySummaryText.section;
            return `
                <section class="dashboard-investigation-inline-section">
                    <h4>${dashboardEscapeHtml(heading)}</h4>
                    ${scores.length ? `
                        <table class="dashboard-investigation-inline-table" aria-label="${dashboardEscapeHtml(heading)}">
                            <thead><tr>
                                <th scope="col">${dashboardEscapeHtml(dashboardHistorySummaryText.score)}</th>
                                <th scope="col">${dashboardEscapeHtml(dashboardHistorySummaryText.limit)}</th>
                                <th scope="col">${dashboardEscapeHtml(dashboardHistorySummaryText.measured)}</th>
                                <th scope="col">${dashboardEscapeHtml(dashboardHistorySummaryText.status)}</th>
                            </tr></thead>
                            <tbody>${scores.map((score) => `
                                <tr>
                                    <th scope="row">${dashboardEscapeHtml(score.name || '-')}</th>
                                    <td>${dashboardEscapeHtml(score.limit || '-')}</td>
                                    <td>${dashboardEscapeHtml(score.measured || '-')}</td>
                                    <td>${this.inlineBadge(score.statusLabel || '-', score.statusTone || 'neutral')}</td>
                                </tr>
                            `).join('')}</tbody>
                        </table>
                    ` : ''}
                    ${questions.length ? `
                        <div class="mt-4">
                            ${questions.map((question) => `
                                <div class="dashboard-investigation-report-row">
                                    <span>${dashboardEscapeHtml(question.text || '-')}</span>
                                    <span>${this.inlineBadge(question.answer || '-', question.tone || 'neutral')}</span>
                                </div>
                            `).join('')}
                        </div>
                    ` : ''}
                    ${comment ? `
                        <div class="mt-4 border-t border-slate-200 pt-3">
                            <div class="dashboard-investigation-section-label">${dashboardEscapeHtml(dashboardHistorySummaryText.comment)}</div>
                            <p class="mt-2 text-sm font-medium leading-6 text-slate-600">${dashboardEscapeHtml(comment)}</p>
                        </div>
                    ` : ''}
                    ${graphs.map((graph) => `
                        <figure class="dashboard-investigation-inline-chart" aria-label="${dashboardEscapeHtml(graph.name || heading)}" ${!graph.url ? `data-investigation-chart="${dashboardEscapeHtml(JSON.stringify({name:graph.name,type:graph.type,lines:graph.lines,horizontals:graph.horizontals,xMin:graph.xMin,xMax:graph.xMax,yMin:graph.yMin,yMax:graph.yMax}))}"` : ''}>
                            ${graph.url ? `<img src="${dashboardEscapeHtml(graph.url)}" alt="${dashboardEscapeHtml(graph.name || heading)}">` : graph.svg}
                        </figure>
                    `).join('')}
                </section>
            `;
        },
        async load(displayId, displayName, mode = 'past') {
            this.openSkeleton(displayId, displayName, mode);
            try {
                const payload = await dashboardFetchJsonNative(`/api/display-modal/${Number(displayId || 0)}`);
                if (this.activeDisplayId !== Number(displayId || 0)) return;
                this.render(payload || {});
            } catch (error) {
                this.body.innerHTML = '<div data-feedback-error role="alert" class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-8 text-center text-sm text-amber-700">Unable to load investigation details.</div>';
            }
        }
    };

    const dashboardTaskDetailModal = {
        init() {
            this.root = document.getElementById('dashboard-task-detail-modal');
            this.root = dashboardEnsureSingletonRoot('dashboard-task-detail-modal', this.root);
            if (!this.root || this.initialized) return;
            if (this.root.parentElement !== document.body) {
                document.body.appendChild(this.root);
            }
            this.initialized = true;
            this.overlay = this.root.querySelector('[data-dashboard-task-overlay]');
            this.panel = this.root.querySelector('[data-dashboard-task-panel]');
            this.overlay?.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                this.close();
            });
            this.root.querySelectorAll('[data-dashboard-task-close]').forEach((btn) => {
                btn.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    this.close();
                });
            });
        },
        statusBadge(color) {
            return dashboardDueBadgeNative(color);
        },
        bindScopeButton(id, type, value) {
            const btn = document.getElementById(id);
            if (!btn) return;
            btn.onclick = () => {
                if (!value?.id) return;
                window.dispatchEvent(new CustomEvent('open-hierarchy', { detail: { type, id: value.id } }));
            };
        },
        open(item, opener = document.activeElement) {
            if (!this.root || !this.panel) return;
            this.opener = opener;
            const dueColor = item.dueColor || item.statusColor;
            this.root.dataset.urgency = ['danger', 'warning', 'info'].includes(dueColor) ? dueColor : 'success';
            delete this.root.dataset.drawerOpen;
            document.getElementById('dashboard-task-title').textContent = item.taskName || 'Task detail';
            document.getElementById('dashboard-task-subtitle').textContent = item.taskName === 'Display Uniformity Check'
                ? @json(__('Uniformity verification task')) : @json(__('Scheduled display task'));
            document.getElementById('dashboard-task-schedule').textContent = item.scheduleName || '-';
            document.getElementById('dashboard-task-due').textContent = item.dueAt || '-';
            document.getElementById('dashboard-task-status').innerHTML = this.statusBadge(dueColor);
            document.getElementById('dashboard-task-display').textContent = item.displayName || '-';
            document.getElementById('dashboard-task-facility').textContent = item.facName || '-';
            document.getElementById('dashboard-task-workgroup').textContent = item.wgName || '-';
            document.getElementById('dashboard-task-workstation').textContent = item.wsName || '-';

            const displayBtn = document.getElementById('dashboard-task-display-link');
            if (displayBtn) {
                displayBtn.onclick = () => {
                    if (!item.displayId) return;
                    window.dispatchEvent(new CustomEvent('open-hierarchy', { detail: { type: 'display', id: item.displayId } }));
                };
            }
            this.bindScopeButton('dashboard-task-workgroup-link', 'workgroup', { id: item.wgId });
            this.bindScopeButton('dashboard-task-workstation-link', 'workstation', { id: item.wsId });

            this.root.classList.remove('hidden');
            this.root.setAttribute('aria-hidden', 'false');
            const statModal = document.getElementById('dashboard-stat-modal');
            if (statModal && !statModal.classList.contains('hidden')) statModal.setAttribute('aria-hidden', 'true');
            document.body.classList.add('overflow-hidden', 'dashboard-task-modal-open');
            this.panel.getBoundingClientRect();
            requestAnimationFrame(() => {
                this.root.dataset.drawerOpen = '1';
                this.overlay?.classList.remove('opacity-0');
                this.root.querySelector('[data-dashboard-task-close]')?.focus();
            });
            if (window.lucide) window.lucide.createIcons();
        },
        close() {
            if (!this.root || this.root.classList.contains('hidden')) return;
            this.overlay?.classList.add('opacity-0');
            delete this.root.dataset.drawerOpen;
            this.root.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('dashboard-task-modal-open');
            setTimeout(() => {
                this.root.classList.add('hidden');
                const statModal = document.getElementById('dashboard-stat-modal');
                if (statModal && !statModal.classList.contains('hidden')) {
                    statModal.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('overflow-hidden');
                } else document.body.classList.remove('overflow-hidden');
                if (this.opener?.isConnected) this.opener.focus({ preventScroll: true });
                this.opener = null;
            }, 200);
        }
    };

    const dashboardNestedDialogIds = [
        'dashboard-investigate-drawer',
        'dashboard-history-summary-modal',
        'dashboard-task-detail-modal',
        'task-delete-confirm-modal',
    ];
    let dashboardHierarchyOwnsFocus = false;
    const dashboardHierarchyLoweredDialogs = new Map();
    const dashboardHierarchyChildObservers = new Map();
    const dashboardHierarchyChildSpecs = [
        { show: 'historyReportOpen', close: 'closeHistoryReport', zIndex: 2147483400 },
        { show: 'workstationMoveConfirmOpen', close: 'closeWorkstationMoveConfirm', zIndex: 2147483210 },
        { show: 'displayStructureMapOpen || workstationStructureMapOpen || workgroupStructureMapOpen', close: 'closeDisplayStructureMap', zIndex: 2147483180 },
        { show: 'settingsConfirmOpen', close: 'closeSettingsSaveConfirm', zIndex: 2147483150 },
    ];

    function dashboardActiveNestedDialog() {
        return dashboardNestedDialogIds
            .map((id) => document.getElementById(id))
            .filter((root) => root && !root.classList.contains('hidden'))
            .sort((a, b) => Number.parseInt(getComputedStyle(b).zIndex, 10) - Number.parseInt(getComputedStyle(a).zIndex, 10))[0] || null;
    }

    function dashboardActiveHierarchyDialog() {
        const root = document.querySelector('[data-hierarchy-modal-root]');
        if (!root) return null;
        const state = window.Alpine?.$data?.(root) || root._x_dataStack?.[0];
        return state?.isOpen ? root : null;
    }

    function dashboardHierarchyChildRoot(spec) {
        return [...document.body.children].find((element) => element.getAttribute('x-show') === spec.show) || null;
    }

    function dashboardActiveHierarchyChildDialog(hierarchy) {
        const state = window.Alpine?.$data?.(hierarchy) || hierarchy._x_dataStack?.[0];
        return dashboardHierarchyChildSpecs.map((spec) => ({ ...spec, root: dashboardHierarchyChildRoot(spec) }))
            .sort((a, b) => b.zIndex - a.zIndex)
            .find((spec) => spec.root && (spec.show.split(' || ').some((name) => state?.[name]) || spec.root.getClientRects().length > 0)) || null;
    }

    function dashboardRestoreHierarchyBackgroundStack() {
        dashboardHierarchyLoweredDialogs.forEach((zIndex, root) => {
            if (root.isConnected) root.style.zIndex = zIndex;
        });
        dashboardHierarchyLoweredDialogs.clear();
    }

    function dashboardWatchHierarchyChildren(hierarchy) {
        dashboardHierarchyChildSpecs.forEach((spec) => {
            const root = dashboardHierarchyChildRoot(spec);
            if (!root || dashboardHierarchyChildObservers.has(root)) return;
            let wasVisible = root.getClientRects().length > 0;
            let opener = null;
            const observer = new MutationObserver(() => {
                const visible = root.getClientRects().length > 0;
                if (visible === wasVisible) return;
                wasVisible = visible;
                if (visible) {
                    const candidate = document.activeElement;
                    if (candidate instanceof HTMLElement && candidate !== document.body && !root.contains(candidate)) opener = candidate;
                    requestAnimationFrame(() => {
                        if (dashboardActiveHierarchyDialog() && root.getClientRects().length) dashboardDialogFocusables(root)[0]?.focus();
                    });
                } else if (dashboardActiveHierarchyDialog()) {
                    const target = opener?.isConnected && opener.getClientRects().length ? opener : dashboardDialogFocusables(hierarchy)[0];
                    target?.focus();
                    opener = null;
                }
            });
            observer.observe(root, { attributes: true, attributeFilter: ['style'] });
            dashboardHierarchyChildObservers.set(root, observer);
        });
    }

    function dashboardDialogFocusables(root) {
        return [...root.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')]
            .filter((element) => element.getClientRects().length > 0);
    }

    window.RemoteRefresh?.register('dashboard-record-modal', {
        root:()=>{const root=document.getElementById('dashboard-stat-modal');return root && !root.classList.contains('hidden') ? root : null;}, clock:true,
        refresh:()=>{
            const state=window.dashboardNativeModalState;if(!state)return false;
            if(dashboardNativeModalConfig[state.key]?.custom){const ws=window.dashboardWorkstationModalState;return renderDashboardWorkstationModalPage(ws?.page||1,ws?.limit||12,true);}
            return renderDashboardNativeModalPage(state.page,state.limit,true);
        }
    });
    window.RemoteRefresh?.register('dashboard-investigation', {
        root:()=>dashboardInvestigate.root && !dashboardInvestigate.root.classList.contains('hidden') ? dashboardInvestigate.root : null, clock:true,
        blocked:()=>dashboardInvestigate.activeMode!=='overview',
        refresh:async()=>{
            const id=dashboardInvestigate.activeDisplayId;if(!id)return false;
            const payload=await dashboardFetchJsonNative(`/api/display-modal/${id}`);
            if(dashboardInvestigate.activeDisplayId!==id || dashboardInvestigate.activeMode!=='overview' || dashboardInvestigate.root.classList.contains('hidden'))return false;
            const open=new Set([...dashboardInvestigate.body.querySelectorAll('article:has(details[open])')].map(node=>node.querySelector('[data-dashboard-investigate-history-open]')?.dataset.dashboardInvestigateHistoryOpen));
            dashboardInvestigate.render(payload);
            dashboardInvestigate.body.querySelectorAll('article:has(details)').forEach(node=>{node.querySelector('details').open=open.has(node.querySelector('[data-dashboard-investigate-history-open]')?.dataset.dashboardInvestigateHistoryOpen);});
        }
    });

    window.openDashboardStatModal = function (key) {
        window.clearTimeout(window.dashboardStatCloseTimer);
        const config = dashboardNativeModalConfig[key];
        const modal = document.getElementById('dashboard-stat-modal');
        const overlay = document.getElementById('dashboard-stat-modal-overlay');
        const panel = document.getElementById('dashboard-stat-modal-panel');
        const holder = document.getElementById('dashboard-stat-modal-grid');
        const searchWrap = document.getElementById('dashboard-stat-modal-search-wrap');
        const searchInput = document.getElementById('dashboard-stat-modal-search');
        if (!config || !modal || !panel || !holder) return;
        modal.dataset.metric = key;
        const isDisplayDrawer = ['displays_ok', 'displays_failed', 'past_issues', 'due_tasks'].includes(key);
        if (isDisplayDrawer) modal.dataset.displayDrawer = '1';
        else delete modal.dataset.displayDrawer;
        delete modal.dataset.drawerOpen;
        window.dashboardStatModalOpener = document.activeElement;

        window.currentDashboardStatModalKey = key;
        const modalLimit = key === 'workstations' ? 12 : 10;
        const searchable = key === 'displays_ok' || isDisplayDrawer;
        window.dashboardNativeModalState = { key, page: 1, limit: modalLimit, total: 0, search: '', searchTimer: null, requestId: 0 };
        const headerSearch = document.getElementById('dashboard-stat-header-search');
        const searchSlot = document.getElementById('dashboard-stat-search-slot');
        headerSearch?.classList.toggle('hidden', !isDisplayDrawer);
        if (searchWrap) (isDisplayDrawer ? headerSearch : searchSlot)?.appendChild(searchWrap);
        searchWrap?.classList.toggle('hidden', !searchable);
        if (searchInput) {
            searchInput.value = '';
            searchInput.disabled = !searchable;
            searchInput.setAttribute('aria-label', key === 'due_tasks' ? @json(__('Search tasks')) : @json(__('Search displays')));
            searchInput.dataset.defaultPlaceholder ||= searchInput.placeholder;
            searchInput.placeholder = key === 'due_tasks' ? @json(__('Search tasks or locations...'))
                : (isDisplayDrawer ? @json(__('Search displays or locations...')) : searchInput.dataset.defaultPlaceholder);
        }
        document.getElementById('dashboard-stat-modal-eyebrow').textContent = config.eyebrow;
        document.getElementById('dashboard-stat-modal-title').textContent = config.title;
        const description = document.getElementById('dashboard-stat-modal-description');
        description.textContent = isDisplayDrawer ? '' : config.description;
        description.hidden = isDisplayDrawer;
        if (isDisplayDrawer) modal.removeAttribute('aria-describedby');
        else modal.setAttribute('aria-describedby', 'dashboard-stat-modal-description');
        renderDashboardNativeModalPage(1, modalLimit);

        modal.classList.remove('hidden', 'pointer-events-none', 'opacity-0');
        modal.classList.add('opacity-100');
        modal.setAttribute('aria-hidden', 'false');
        modal.style.zIndex = '2147482500';
        if (overlay) overlay.style.zIndex = '2147482500';
        if (panel) panel.style.zIndex = '2147482501';
        delete modal.dataset.backgroundOpen;
        document.body.classList.add('overflow-hidden');
        // Establish the drawer's offscreen position before its entrance transition.
        if (isDisplayDrawer) panel.getBoundingClientRect();
        requestAnimationFrame(() => {
            if (isDisplayDrawer) modal.dataset.drawerOpen = '1';
            overlay?.classList.remove('opacity-0');
            panel.classList.remove('translate-y-3', 'scale-[0.985]');
            panel.classList.add('translate-y-0', 'scale-100');
            if (window.lucide) window.lucide.createIcons();
            document.getElementById('dashboard-stat-modal-close')?.focus();
        });
    };

    window.closeDashboardStatModal = function () {
        const modal = document.getElementById('dashboard-stat-modal');
        const overlay = document.getElementById('dashboard-stat-modal-overlay');
        const panel = document.getElementById('dashboard-stat-modal-panel');
        if (!modal || modal.classList.contains('hidden')) return;

        const state = window.dashboardNativeModalState;
        if (state?.searchTimer) {
            window.clearTimeout(state.searchTimer);
            state.searchTimer = null;
        }

        overlay?.classList.add('opacity-0');
        delete modal.dataset.drawerOpen;
        panel?.classList.remove('translate-y-0', 'scale-100');
        panel?.classList.add('translate-y-3', 'scale-[0.985]');
        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        document.body.classList.remove('overflow-hidden');

        modal.setAttribute('aria-hidden', 'true');
        window.dashboardStatCloseTimer = setTimeout(() => {
            modal.classList.add('hidden', 'pointer-events-none');
            modal.style.zIndex = '2147482500';
            if (overlay) overlay.style.zIndex = '2147482500';
            if (panel) panel.style.zIndex = '2147482501';
            delete modal.dataset.backgroundOpen;
            if (window.dashboardStatModalOpener?.isConnected) window.dashboardStatModalOpener.focus();
            window.dashboardStatModalOpener = null;
        }, 200);
    };

    @include('dashboard.partials.overview-renderer')

    window.RemoteRefresh?.register('dashboard-feeds', {
        root:'[data-dashboard-page="overview"]', clock:true,
        refresh:async()=>{
            const lists=[['failed-displays-grid','attention','/api/displays?type=failed&sort=updated_at&order=desc&limit=7&page=1'],['past-issues-grid','past','/api/displays?type=past_issue&sort=updated_at&order=desc&limit=6&page=1'],['latest-performed-grid','activity','/api/latest-performed?limit=7'],['due-tasks-grid','due','/api/due-tasks?limit=8&without_total=1']];
            for(const [id,kind,url]of lists){
                const target=document.getElementById(id);if(!target)continue;
                const payload=await dashboardFetchJsonNative(url);
                if(target.isConnected)target.innerHTML=dashboardOverviewList(kind,Array.isArray(payload) ? payload : (payload.data || []));
            }
            window.lucide?.createIcons?.();
        }
    });

    window.renderDashboardGrids = function () {
        if (window.dashboardGridsRendered) return;

        const failedTarget = document.getElementById('failed-displays-grid');
        const pastIssueTarget = document.getElementById('past-issues-grid');
        const latestTarget = document.getElementById('latest-performed-grid');
        const dueTarget = document.getElementById('due-tasks-grid');

        if (failedTarget) {
            dashboardDeferRender(() => {
                dashboardFetchJsonNative('/api/displays?type=failed&sort=updated_at&order=desc&limit=7&page=1').then((payload) => {
                    const items = payload.data || [];
                    const columns = [
                        dashboardGridText.display,
                        dashboardGridText.errorDetails,
                        { label: dashboardGridText.actions, center: true },
                    ];
                    const rows = items.map(dashboardFailedDisplayRow);
                    failedTarget.innerHTML = dashboardOverviewList('attention', items);
                    if (window.lucide) window.lucide.createIcons();
                }).catch(() => { failedTarget.innerHTML = dashboardNativeEmpty(@json(__('Unable to load failed displays'))); });
            }, 220);
        }

        if (pastIssueTarget) {
            dashboardDeferRender(() => {
                dashboardFetchJsonNative('/api/displays?type=past_issue&sort=updated_at&order=desc&limit=6&page=1').then((payload) => {
                    const items = payload.data || [];
                    window.dashboardPastIssuesCache = payload;
                    const columns = [
                        dashboardGridText.display,
                        @json(__('Past Issue')),
                        @json(__('Last Sync')),
                        { label: dashboardGridText.actions, center: true },
                    ];
                    const rows = items.map((item) => `<tr>
                        <td class="w-[42%]">
                            ${dashboardDisplayIdentity(item)}
                        </td>
                        <td class="w-[44%]">
                            ${dashboardAttentionSummary(item, true)}
                        </td>
                        <td><span class="dashboard-table-date" title="${dashboardEscapeHtml(item.updatedAt || '-')}">${dashboardEscapeHtml(dashboardDisplayTimestamp(item.updatedAt))}</span></td>
                        <td class="w-[14%] text-center">
                            <div class="flex items-center justify-center">
                                ${dashboardRenderInvestigateAction(item, 'past')}
                            </div>
                        </td>
                    </tr>`);
                    pastIssueTarget.innerHTML = dashboardOverviewList('past', items);
                    if (window.lucide) window.lucide.createIcons();
                }).catch(() => { pastIssueTarget.innerHTML = dashboardNativeEmpty(@json(__('Unable to load past issues'))); });
            }, 260);
        }

        if (latestTarget) {
            dashboardDeferRender(() => {
                dashboardFetchJsonNative('/api/latest-performed?limit=7').then((payload) => {
                    const items = Array.isArray(payload) ? payload : [];
                    const columns = [
                        dashboardGridText.task,
                        dashboardGridText.result,
                    ];
                    const rows = items.map((item) => `<tr>
                        <td class="w-[66%]">
                            <div class="dashboard-table-identity">
                                <span class="dashboard-entity-tile" data-kind="history" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg></span>
                                <div class="dashboard-identity-copy">
                                    <button type="button" data-dashboard-history-open="${Number(item.historyId || 0)}" data-dashboard-history-name="${dashboardEscapeHtml(item.name || '-')}" class="dashboard-recent-title" title="${dashboardEscapeHtml(item.name || '-')}" aria-label="${dashboardEscapeHtml(`${@json(__('Open report'))}: ${item.name || '-'}`)}">${dashboardEscapeHtml(dashboardActivityLabel(item.name))}</button>
                                    <p class="dashboard-row-meta truncate" title="${dashboardEscapeHtml(item.displayName || '-')}">${dashboardEscapeHtml(item.displayName || '-')}</p>
                                </div>
                            </div>
                        </td>
                        <td class="w-[34%] text-left">
                            <div class="dashboard-activity-result">
                                ${dashboardResultBadgeNative(item.result)}
                                <span class="dashboard-table-date" title="${dashboardEscapeHtml(item.timeFormatted || '-')}">${dashboardEscapeHtml(dashboardDisplayTimestamp(item.timeFormatted))}</span>
                            </div>
                        </td>
                    </tr>`);
                    latestTarget.innerHTML = dashboardOverviewList('activity', items);
                }).catch(() => { latestTarget.innerHTML = dashboardNativeEmpty(@json(__('Unable to load recent activity'))); });
            }, 300);
        }

        if (dueTarget) {
            dashboardDeferRender(() => {
                dashboardFetchJsonNative('/api/due-tasks?limit=8&without_total=1').then((payload) => {
                    const items = payload.data || [];
                    const columns = [
                        dashboardGridText.taskName,
                        dashboardGridText.display,
                        { label: dashboardGridText.scheduleType, center: true },
                        { label: dashboardGridText.dueDate, center: true },
                        { label: dashboardGridText.status, center: true },
                        { label: dashboardGridText.actions, center: true },
                    ];
                    const rows = items.map((item) => `<tr>
                        <td><div class="dashboard-due-task-name" title="${dashboardEscapeHtml(item.taskName || '-')}">${dashboardEscapeHtml(item.taskName || '-')}</div></td>
                        <td>
                            ${dashboardDisplayIdentity(item)}
                        </td>
                        <td class="text-center"><span class="dashboard-schedule-label">${dashboardEscapeHtml(item.scheduleName || '-')}</span></td>
                        <td class="text-center"><span class="dashboard-table-date" title="${dashboardEscapeHtml(item.dueAt || '-')}">${dashboardEscapeHtml(dashboardDisplayTimestamp(item.dueAt))}</span></td>
                        <td class="text-center">${dashboardDueBadgeNative(item.dueColor || item.statusColor)}</td>
                        <td class="text-center">
                            ${renderDashboardDueTaskActions(item)}
                        </td>
                    </tr>`);
                    dueTarget.innerHTML = dashboardOverviewList('due', items);
                    if (window.lucide) window.lucide.createIcons();
                }).catch(() => { dueTarget.innerHTML = dashboardNativeEmpty(@json(__('Unable to load due tasks'))); });
            }, 420);
        }

        const overview = document.querySelector('[data-dashboard-page="overview"]');
        if (overview && !overview.dataset.actionsMounted) {
            overview.dataset.actionsMounted = 'true';
            overview.addEventListener('click', event => {
                const entity = event.target.closest('[data-dashboard-entity]');
                if (entity) {
                    const id = Number(entity.dataset.dashboardEntityId || 0);
                    if (id > 0) window.dispatchEvent(new CustomEvent('open-hierarchy', { detail: {type: entity.dataset.dashboardEntity, id} }));
                    return;
                }
                const row = event.target.closest('.dashboard-feed-row');
                if (row && !event.target.closest('a,button,input,summary')) row.querySelector('[data-dashboard-history-open],[data-dashboard-task-detail],[data-dashboard-investigate],button')?.click();
            });
        }
        window.dashboardGridsRendered = true;
    };

    function initDashboardPage() {
        const gridRoot = document.getElementById('failed-displays-grid')
            || document.getElementById('past-issues-grid')
            || document.getElementById('latest-performed-grid')
            || document.getElementById('due-tasks-grid');

        if (!gridRoot || gridRoot.dataset.dashboardInitialized === '1') {
            return;
        }
        gridRoot.dataset.dashboardInitialized = '1';

        dashboardHistorySummaryModal.init();
        dashboardInvestigate.init();
        dashboardTaskDetailModal.init();
        const modal = document.getElementById('dashboard-stat-modal');
        const overlay = document.getElementById('dashboard-stat-modal-overlay');
        const closeButton = document.getElementById('dashboard-stat-modal-close');
        const modalSearch = document.getElementById('dashboard-stat-modal-search');
        const refreshStatus = document.getElementById('dashboard-refresh-status');

        dashboardNestedDialogIds.forEach((id) => {
            const root = document.getElementById(id);
            if (!root) return;
            let wasOpen = !root.classList.contains('hidden');
            let opener = null;
            const observer = new MutationObserver(() => {
                const isOpen = !root.classList.contains('hidden');
                if (isOpen === wasOpen) return;
                wasOpen = isOpen;
                if (isOpen) {
                    opener = document.activeElement;
                    if (modal && !modal.classList.contains('hidden')) modal.setAttribute('aria-hidden', 'true');
                    dashboardDialogFocusables(root)[0]?.focus();
                    return;
                }
                if (dashboardActiveHierarchyDialog()) {
                    opener = null;
                    return;
                }
                const top = dashboardActiveNestedDialog();
                if (modal && !modal.classList.contains('hidden') && !top && modal.dataset.backgroundOpen !== '1') {
                    modal.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('overflow-hidden');
                }
                if (opener?.isConnected && (!top || top.contains(opener))) opener.focus();
                opener = null;
            });
            observer.observe(root, { attributes: true, attributeFilter: ['class'] });
            dashboardPageRuntime.listeners.push(() => observer.disconnect());
        });

        try {
            if (window.sessionStorage.getItem('perfectlum.dashboard.refreshPending')) {
                window.sessionStorage.removeItem('perfectlum.dashboard.refreshPending');
                if (refreshStatus) {
                    refreshStatus.textContent = @json(__('Dashboard refreshed.'));
                    refreshStatus.classList.remove('text-slate-500', 'text-rose-600');
                    refreshStatus.classList.add('text-emerald-600');
                }
            }
        } catch (_) {}

        if (modal) {
            dashboardEnsureSingletonRoot('dashboard-stat-modal', modal);
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        }

        if (overlay) {
            dashboardAddListener(overlay, 'click', () => window.closeDashboardStatModal && window.closeDashboardStatModal());
        }

        if (closeButton) {
            dashboardAddListener(closeButton, 'click', () => window.closeDashboardStatModal && window.closeDashboardStatModal());
        }

        if (modalSearch) {
            dashboardAddListener(modalSearch, 'input', (event) => {
                const state = window.dashboardNativeModalState;
                if (!state || !['displays_ok', 'displays_failed', 'past_issues', 'due_tasks'].includes(state.key)) return;
                if (state.searchTimer) window.clearTimeout(state.searchTimer);
                state.searchTimer = window.setTimeout(() => {
                    state.search = String(event.target.value || '').trim();
                    state.page = 1;
                    renderDashboardNativeModalPage(1, state.limit || 10);
                }, 320);
            });
        }
        dashboardAddListener(window, 'open-hierarchy', () => {
            const candidate = document.activeElement;
            if (candidate instanceof HTMLElement && candidate !== document.body && !dashboardActiveHierarchyDialog()) dashboardHierarchyOpener = candidate;
            requestAnimationFrame(() => requestAnimationFrame(() => {
                const hierarchy = dashboardActiveHierarchyDialog();
                if (!hierarchy) return;
                dashboardHierarchyOwnsFocus = true;
                dashboardNestedDialogIds.forEach((id) => {
                    const root = document.getElementById(id);
                    if (!root || root.classList.contains('hidden')) return;
                    if (Number.parseInt(getComputedStyle(root).zIndex, 10) >= 2147483100) {
                        if (!dashboardHierarchyLoweredDialogs.has(root)) dashboardHierarchyLoweredDialogs.set(root, root.style.zIndex);
                        root.style.zIndex = '2147483000';
                    }
                });
                dashboardWatchHierarchyChildren(hierarchy);
                if (modal && !modal.classList.contains('hidden')) modal.setAttribute('aria-hidden', 'true');
                dashboardNestedDialogIds.forEach((id) => {
                    const root = document.getElementById(id);
                    if (root && !root.classList.contains('hidden')) root.setAttribute('aria-hidden', 'true');
                });
                const focusables = dashboardDialogFocusables(hierarchy);
                (focusables.find((element) => element.getAttribute('@click') === 'close()') || focusables[0])?.focus();
            }));
        }, true);

        dashboardAddListener(window, 'hierarchy-modal-closed', () => {
            if (dashboardActiveHierarchyDialog()) return;
            dashboardHierarchyOwnsFocus = false;
            dashboardRestoreHierarchyBackgroundStack();
            const statModal = document.getElementById('dashboard-stat-modal');
            const statOverlay = document.getElementById('dashboard-stat-modal-overlay');
            const statPanel = document.getElementById('dashboard-stat-modal-panel');
            if (statModal?.dataset.backgroundOpen === '1') {
                statModal.style.zIndex = '2147482500';
                if (statOverlay) statOverlay.style.zIndex = '2147482500';
                if (statPanel) statPanel.style.zIndex = '2147482501';
                delete statModal.dataset.backgroundOpen;
            }
            const nested = dashboardActiveNestedDialog();
            dashboardNestedDialogIds.forEach((id) => {
                const root = document.getElementById(id);
                if (root && !root.classList.contains('hidden')) root.setAttribute('aria-hidden', root === nested ? 'false' : 'true');
            });
            if (statModal && !statModal.classList.contains('hidden')) {
                statModal.setAttribute('aria-hidden', nested ? 'true' : 'false');
                document.body.classList.add('overflow-hidden');
            }
            const opener = dashboardHierarchyOpener;
            dashboardHierarchyOpener = null;
            requestAnimationFrame(() => {
                if (opener?.isConnected && opener.getClientRects().length) opener.focus();
                else (nested ? dashboardDialogFocusables(nested)[0] : statModal && !statModal.classList.contains('hidden') ? document.getElementById('dashboard-stat-modal-close') : null)?.focus();
            });
        });

        const dashboardEscapeHandler = (event) => {
            // The shared task editor owns its keyboard navigation above detail drawers.
            const taskEditor = document.getElementById('task-editor-panel');
            if (taskEditor && !taskEditor.classList.contains('hidden')) return;
            const taskMenu = document.getElementById('dashboard-task-actions-menu');
            if (taskMenu?.matches(':popover-open')) {
                if (['Escape', 'ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    if (event.key === 'Escape') {
                        dashboardCloseTaskMenu();
                        taskMenu.opener?.focus({ preventScroll: true });
                    } else taskMenu.querySelector('button')?.focus();
                    return;
                }
                if (event.key === 'Tab') {
                    dashboardCloseTaskMenu();
                    taskMenu.opener?.focus({ preventScroll: true });
                    return;
                }
            }
            const hierarchy = dashboardActiveHierarchyDialog();
            if (hierarchy) {
                const child = dashboardActiveHierarchyChildDialog(hierarchy);
                if (child && (event.key === 'Escape' || event.key === 'Tab')) {
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        event.stopImmediatePropagation();
                        const state = window.Alpine?.$data?.(hierarchy) || hierarchy._x_dataStack?.[0];
                        if (child.show.split(' || ').some((name) => state?.[name])) state?.[child.close]?.();
                    } else {
                        const focusables = dashboardDialogFocusables(child.root);
                        const first = focusables[0];
                        const last = focusables[focusables.length - 1];
                        if (!first) {
                            event.preventDefault();
                        } else if (event.shiftKey ? document.activeElement === first || !child.root.contains(document.activeElement) : document.activeElement === last || !child.root.contains(document.activeElement)) {
                            event.preventDefault();
                            (event.shiftKey ? last : first).focus();
                        }
                    }
                    return;
                }
                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    const state = window.Alpine?.$data?.(hierarchy) || hierarchy._x_dataStack?.[0];
                    state?.close?.();
                } else if (event.key === 'Tab') {
                    const focusables = dashboardDialogFocusables(hierarchy);
                    const first = focusables[0];
                    const last = focusables[focusables.length - 1];
                    if (first && (event.shiftKey ? document.activeElement === first || !hierarchy.contains(document.activeElement) : document.activeElement === last || !hierarchy.contains(document.activeElement))) {
                        event.preventDefault();
                        (event.shiftKey ? last : first).focus();
                    }
                }
                return;
            }
            if (dashboardHierarchyOwnsFocus && (event.key === 'Escape' || event.key === 'Tab')) {
                event.preventDefault();
                event.stopImmediatePropagation();
                return;
            }
            const attentionTrigger = event.target.closest?.('[data-attention-popover-trigger]');
            if (event.key === 'Escape' && attentionTrigger?.getAttribute('aria-expanded') === 'true') {
                event.preventDefault();
                event.stopImmediatePropagation();
                attentionTrigger.closest('.dashboard-attention-tooltip-cell')?.classList.remove('is-open');
                attentionTrigger.setAttribute('aria-expanded', 'false');
                const bubble = attentionTrigger.closest('.dashboard-attention-tooltip-cell')?.querySelector('.dashboard-attention-tooltip-bubble');
                if (bubble) bubble.hidden = true;
                return;
            }
            const nested = dashboardActiveNestedDialog();
            if (nested && modal?.dataset.backgroundOpen !== '1') {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    if (nested.id === 'task-delete-confirm-modal') window.closeTaskDeleteConfirm?.();
                    else if (nested.id === 'dashboard-task-detail-modal') dashboardTaskDetailModal.close();
                    else if (nested.id === 'dashboard-history-summary-modal') dashboardHistorySummaryModal.close();
                    else if (nested.id === 'dashboard-investigate-drawer') dashboardInvestigate.close();
                }
                if (event.key === 'Tab') {
                    const focusables = dashboardDialogFocusables(nested);
                    const first = focusables[0];
                    const last = focusables[focusables.length - 1];
                    if (first && (event.shiftKey ? document.activeElement === first || !nested.contains(document.activeElement) : document.activeElement === last || !nested.contains(document.activeElement))) {
                        event.preventDefault();
                        (event.shiftKey ? last : first).focus();
                    }
                }
                return;
            }
            if (event.key === 'Tab' && modal && !modal.classList.contains('hidden') && modal.dataset.backgroundOpen !== '1') {
                const focusables = dashboardDialogFocusables(modal);
                if (focusables.length) {
                    const first = focusables[0];
                    const last = focusables[focusables.length - 1];
                    if (event.shiftKey && (document.activeElement === first || !modal.contains(document.activeElement))) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && (document.activeElement === last || !modal.contains(document.activeElement))) {
                        event.preventDefault();
                        first.focus();
                    }
                }
            }
            if (event.key === 'Escape' && modal && !modal.classList.contains('hidden') && modal.dataset.backgroundOpen !== '1') {
                window.closeDashboardStatModal && window.closeDashboardStatModal();
            }
        };
        dashboardAddListener(document, 'keydown', dashboardEscapeHandler, true);

        const dashboardClickHandler = (event) => {
            const taskMenuTrigger = event.target.closest('[data-dashboard-task-menu]');
            const investigateOpenDisplay = event.target.closest('[data-dashboard-investigate-open-display]');
            const investigateOpenHistory = event.target.closest('[data-dashboard-investigate-open-history]');
            const investigateHistoryTrigger = event.target.closest('[data-dashboard-investigate-history-open]');
            const investigateBackButton = event.target.closest('[data-dashboard-investigate-back]');
            const historyTrigger = event.target.closest('[data-dashboard-history-open]');
            const deleteButton = event.target.closest('[data-dashboard-due-task-delete]');
            const investigateButton = event.target.closest('[data-dashboard-investigate]');
            const taskDetailButton = event.target.closest('[data-dashboard-task-detail]');

            if (taskMenuTrigger) {
                event.preventDefault();
                const menu = document.getElementById('dashboard-task-actions-menu');
                if (menu?.skipTrigger === taskMenuTrigger) {
                    menu.skipTrigger = null;
                    dashboardCloseTaskMenu();
                    return;
                }
                dashboardOpenTaskMenu(taskMenuTrigger);
                return;
            }
            if (investigateOpenDisplay) {
                event.preventDefault();
                event.stopPropagation();
                const displayId = Number(investigateOpenDisplay.dataset.dashboardInvestigateOpenDisplay || 0);
                if (!displayId) return;
                dashboardOpenDisplayDetail(displayId);
                return;
            }

            if (investigateOpenHistory) {
                event.preventDefault();
                event.stopPropagation();
                const displayId = Number(investigateOpenHistory.dataset.dashboardInvestigateOpenHistory || 0);
                if (!displayId) return;
                dashboardOpenDisplayDetail(displayId, 'history');
                return;
            }

            if (investigateBackButton) {
                event.preventDefault();
                event.stopPropagation();
                dashboardInvestigate.backToOverview();
                return;
            }

            if (investigateHistoryTrigger) {
                event.preventDefault();
                event.stopPropagation();
                dashboardInvestigate.loadHistoryInline(
                    Number(investigateHistoryTrigger.dataset.dashboardInvestigateHistoryOpen || 0),
                    investigateHistoryTrigger.dataset.dashboardInvestigateHistoryName || dashboardHistorySummaryText.summaryTitle
                );
                return;
            }

            if (historyTrigger) {
                event.preventDefault();
                event.stopPropagation();
                dashboardHistorySummaryModal.load(Number(historyTrigger.dataset.dashboardHistoryOpen), historyTrigger.dataset.dashboardHistoryName || dashboardHistorySummaryText.summaryTitle);
                return;
            }

            if (investigateButton) {
                event.preventDefault();
                event.stopPropagation();
                dashboardInvestigate.load(
                    Number(investigateButton.dataset.dashboardInvestigate || 0),
                    investigateButton.dataset.dashboardInvestigateName || 'Display Investigation',
                    investigateButton.dataset.dashboardInvestigateMode || 'past'
                );
                return;
            }

            if (taskDetailButton) {
                event.preventDefault();
                event.stopPropagation();
                try {
                    const payload = JSON.parse(taskDetailButton.dataset.dashboardTaskDetail || '{}');
                    const menu = taskDetailButton.closest('#dashboard-task-actions-menu');
                    const opener = menu?.opener || taskDetailButton;
                    dashboardCloseTaskMenu();
                    if (payload.id && ['task', 'qa_task'].includes(payload.type) && window.TaskInformation) {
                        window.TaskInformation.open(payload.id, payload.type, opener);
                    } else {
                        dashboardTaskDetailModal.open(payload, opener);
                    }
                } catch (_e) {}
                return;
            }

            if (deleteButton) {
                const menuOpener = document.getElementById('dashboard-task-actions-menu')?.opener;
                dashboardCloseTaskMenu();
                menuOpener?.focus({ preventScroll: true });
                window.openTaskDeleteConfirm?.({
                    onConfirm: () => deleteDashboardDueTask(deleteButton.dataset.dashboardDueTaskDelete)
                });
                return;
            }
        };
        dashboardAddListener(document, 'click', dashboardClickHandler);
        dashboardAddListener(document, 'pointerdown', (event) => {
            const menu = document.getElementById('dashboard-task-actions-menu');
            if (!menu) return;
            const trigger = event.target.closest('[data-dashboard-task-menu]');
            // Remember the invoker before the browser performs popover light-dismiss.
            menu.skipTrigger = trigger && menu.opener === trigger && menu.matches(':popover-open') ? trigger : null;
        }, true);

        let hoveredScopeKey = '';
        const highlightScope = (key = '') => document.querySelectorAll('.dashboard-page [data-dashboard-scope-key]').forEach((chip) => chip.classList.toggle('is-related', !!key && chip.dataset.dashboardScopeKey === key));
        dashboardAddListener(document, 'pointerover', (event) => {
            const chip = event.target.closest('[data-dashboard-scope-key]');
            if (chip) { hoveredScopeKey = chip.dataset.dashboardScopeKey; highlightScope(hoveredScopeKey); }
        });
        dashboardAddListener(document, 'pointerout', (event) => {
            const chip = event.target.closest('[data-dashboard-scope-key]');
            if (chip && !chip.contains(event.relatedTarget)) {
                hoveredScopeKey = '';
                highlightScope(document.activeElement?.dataset?.dashboardScopeKey || '');
            }
        });
        dashboardAddListener(document, 'focusin', (event) => {
            const chip = event.target.closest('[data-dashboard-scope-key]');
            if (chip) highlightScope(chip.dataset.dashboardScopeKey);
        });
        dashboardAddListener(document, 'focusout', (event) => {
            if (event.target.closest('[data-dashboard-scope-key]')) highlightScope(event.relatedTarget?.dataset?.dashboardScopeKey || hoveredScopeKey);
        });
        dashboardAddListener(window, 'resize', dashboardCloseTaskMenu);
        dashboardAddListener(document, 'scroll', (event) => {
            if (!document.getElementById('dashboard-task-actions-menu')?.contains(event.target)) dashboardCloseTaskMenu();
        }, true);

        const dashboardTaskSavedHandler = () => {
            if (window.currentDashboardStatModalKey === 'due_tasks') {
                window.openDashboardStatModal('due_tasks');
            }
        };
        dashboardAddListener(window, 'task-saved', dashboardTaskSavedHandler);

        window.renderDashboardGrids();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboardPage, { once: true });
    } else {
        initDashboardPage();
    }

    window.dashboardPageMount = function () {
        dashboardPageRuntime.active = true;
        initDashboardPage();
    };
    window.dashboardPageCleanup = function () {
        document.getElementById('dashboard-task-actions-menu')?.remove();
        dashboardPageRuntime.active = false;
        dashboardHierarchyOwnsFocus = false;
        dashboardHierarchyOpener = null;
        dashboardRestoreHierarchyBackgroundStack();
        dashboardHierarchyChildObservers.forEach((observer) => observer.disconnect());
        dashboardHierarchyChildObservers.clear();
        window.dashboardGridsRendered = false;
        window.currentDashboardStatModalKey = null;

        dashboardPageRuntime.timeoutIds.forEach((id) => window.clearTimeout(id));
        dashboardPageRuntime.timeoutIds.clear();

        if (typeof window.cancelIdleCallback === 'function') {
            dashboardPageRuntime.idleIds.forEach((id) => window.cancelIdleCallback(id));
        }
        dashboardPageRuntime.idleIds.clear();
        dashboardPageRuntime.abortControllers.forEach((controller) => {
            try {
                controller.abort();
            } catch (_) {}
        });
        dashboardPageRuntime.abortControllers.clear();
        dashboardPageRuntime.listeners.forEach((cleanup) => {
            try {
                cleanup();
            } catch (_) {}
        });
        dashboardPageRuntime.listeners = [];

        document.body.classList.remove('overflow-hidden', 'dashboard-task-modal-open');

        const statModal = document.getElementById('dashboard-stat-modal');
        if (statModal) {
            statModal.classList.add('hidden', 'pointer-events-none', 'opacity-0');
        }

        const statPanel = document.getElementById('dashboard-stat-modal-panel');
        if (statPanel) {
            statPanel.classList.add('translate-y-3', 'scale-[0.985]');
            statPanel.classList.remove('translate-y-0', 'scale-100');
        }

        const historySummaryRoot = document.getElementById('dashboard-history-summary-modal');
        if (historySummaryRoot) {
            historySummaryRoot.classList.add('hidden');
            if (historySummaryRoot.parentElement === document.body) {
                historySummaryRoot.remove();
            }
        }

        const investigateRoot = document.getElementById('dashboard-investigate-drawer');
        if (investigateRoot) {
            investigateRoot.classList.add('hidden');
            if (investigateRoot.parentElement === document.body) {
                investigateRoot.remove();
            }
        }

        const taskRoot = document.getElementById('dashboard-task-detail-modal');
        if (taskRoot) {
            taskRoot.classList.add('hidden');
            if (taskRoot.parentElement === document.body) {
                taskRoot.remove();
            }
        }
    };
    })();
</script>

@include('common.navigations.footer')
