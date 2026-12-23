@include('common.navigations.header')

@php
    $canManageSchedulerDesktop = in_array(($role ?? session('role')), ['super', 'admin'], true);
    $showCalibrationAction = session('platform', 'perfectlum') === 'perfectlum';
    $selectedDisplayId = (int) request('display_id', 0);
    $schedulerText = [
        'pleaseSelect' => __('Please select'),
        'selectFacilityFirst' => __('Select facility first'),
        'selectWorkgroupFirst' => __('Select workgroup first'),
        'selectWorkstationFirst' => __('Select workstation first'),
        'noFacilitiesFound' => __('No facilities found'),
        'noWorkgroupsFound' => __('No workgroups found'),
        'noWorkstationsFound' => __('No workstations found'),
        'noDisplaysFound' => __('No displays found'),
        'allDisplaysInScope' => __('All displays in scope'),
        'display' => __('Display'),
        'displays' => __('Displays'),
        'workstation' => __('Workstation'),
        'workgroup' => __('Workgroup'),
        'facility' => __('Facility'),
        'selected' => __('selected'),
        'scheduleTask' => __('Schedule Task'),
        'deleteTask' => __('Delete Task'),
        'failedToDeleteTask' => __('Failed to delete task.'),
        'taskDeletedSuccessfully' => __('Task deleted successfully.'),
        'noActions' => __('No actions'),
        'searchSchedulerTasks' => __('Search scheduler tasks...'),
        'task' => __('Task'),
        'schedule' => __('Schedule'),
        'created' => __('Created'),
        'dueDate' => __('Due Date'),
        'status' => __('Status'),
        'enabled' => __('Enabled'),
        'actions' => __('Actions'),
    ];
@endphp

<style>
    @media (min-width: 701px) {
        #scheduler-create-shell .scheduler-with-calibration {
            flex-wrap: wrap;
        }
        #scheduler-create-shell .scheduler-with-calibration .task-workflow-form {
            flex-basis: 510px;
        }
        #scheduler-create-shell .scheduler-with-calibration .task-create-steps {
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) max-content;
        }
    }
    #tasks-grid .gridjs-th {
        vertical-align: middle !important;
        height: 64px !important;
        padding: 0 1.75rem !important;
    }

    #tasks-grid .gridjs-th-content {
        display: flex !important;
        align-items: center !important;
        width: 100%;
        min-height: 64px;
        line-height: 1 !important;
        justify-content: flex-start !important;
        white-space: nowrap;
        padding: 0 !important;
        margin: 0 !important;
    }

    #tasks-grid .gridjs-th:last-child .gridjs-th-content {
        justify-content: flex-end !important;
    }

    #tasks-grid .gridjs-th > div {
        display: flex !important;
        align-items: center !important;
        min-height: 64px;
        height: 64px !important;
    }

    #tasks-grid .gridjs-td {
        vertical-align: middle !important;
        padding: 1.1rem 1.75rem !important;
        overflow: visible !important;
    }

    #tasks-grid .scheduler-cell {
        display: flex;
        min-height: 0;
        align-items: center;
        line-height: 1.35;
    }

    #tasks-grid .scheduler-cell-stack {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        justify-content: center;
        gap: 0.25rem;
        line-height: 1.35;
    }

    #tasks-grid .scheduler-cell-action {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        line-height: 1;
    }

    #tasks-grid .scheduler-cell-action > button {
        display: inline-flex;
        align-items: center;
    }

    .scheduler-task-cell,
    .scheduler-display-cell {
        max-width: 100%;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .scheduler-task-title-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        min-width: 0;
        justify-content: flex-start;
    }

    .scheduler-task-title,
    .scheduler-display-title {
        display: block;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        line-height: 1.2;
        color: #0f172a;
    }

    .scheduler-task-title.is-overdue {
        color: #dc2626;
    }

    .scheduler-task-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.1;
        white-space: nowrap;
        text-transform: none;
        flex: 0 0 auto;
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .scheduler-task-pill--startup {
        border-color: #cbd5e1;
        background: #f8fafc;
        color: #475569;
    }

    .scheduler-task-pill--once {
        border-color: #ddd6fe;
        background: #f5f3ff;
        color: #6d28d9;
    }

    .scheduler-task-pill--daily {
        border-color: #bae6fd;
        background: #f0f9ff;
        color: #0369a1;
    }

    .scheduler-task-pill--weekly {
        border-color: #bbf7d0;
        background: #f0fdf4;
        color: #15803d;
    }

    .scheduler-task-pill--monthly {
        border-color: #fde68a;
        background: #fffbeb;
        color: #b45309;
    }

    .scheduler-task-pill--quarterly {
        border-color: #fecaca;
        background: #fef2f2;
        color: #b91c1c;
    }

    .scheduler-task-pill--semiannually {
        border-color: #fbcfe8;
        background: #fdf2f8;
        color: #be185d;
    }

    .scheduler-task-pill--annually {
        border-color: #bfdbfe;
        background: #eef2ff;
        color: #4338ca;
    }

    .scheduler-task-kind-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        white-space: nowrap;
        flex: 0 0 auto;
        line-height: 1;
    }

    .scheduler-task-kind-pill--qa {
        color: #1e40af;
    }

    .scheduler-task-kind-icon {
        position: relative;
        width: 20px;
        height: 20px;
        flex: 0 0 20px;
        border-radius: 999px;
        background: linear-gradient(180deg, #38bdf8 0%, #0284c7 100%);
        box-shadow: 0 1px 3px rgba(14, 165, 233, 0.24);
    }

    .scheduler-task-kind-icon svg {
        display: none;
    }

    .scheduler-task-kind-label {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1;
        letter-spacing: 0.05em;
        color: #ffffff;
    }

    .scheduler-task-meta {
        margin-top: 0.18rem;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.35rem 0.5rem;
        min-width: 0;
        font-size: var(--type-caption);
        line-height: 1.55;
        color: #64748b;
        font-weight: var(--type-weight-medium);
    }

    .scheduler-task-meta-separator {
        color: #cbd5e1;
        font-weight: var(--type-weight-strong);
    }

    .scheduler-task-status {
        color: #64748b;
        font-weight: var(--type-weight-strong);
    }

    .scheduler-floating-menu button:disabled {
        opacity: 0.45;
        cursor: not-allowed;
        pointer-events: none;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-day-number {
        padding: 0.6rem 0.7rem 0.25rem;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0.01em;
        color: #475569;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-day-frame {
        position: relative;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-more-link {
        pointer-events: none;
        cursor: default;
        user-select: none;
    }

    .scheduler-day-eye-button {
        all: unset;
        position: absolute;
        top: 0.34rem;
        right: 0.34rem;
        z-index: 4;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        line-height: 1;
        cursor: pointer;
        transition: color 180ms ease, transform 180ms ease, opacity 180ms ease;
        opacity: 0.76;
    }

    .scheduler-day-eye-button:hover {
        color: #0369a1;
        transform: scale(1.08);
        opacity: 1;
    }

    .scheduler-day-eye-button:focus,
    .scheduler-day-eye-button:focus-visible,
    .scheduler-day-eye-button:active {
        outline: none;
        border: 0;
        box-shadow: none;
        background: transparent;
    }

    .scheduler-day-eye-button svg {
        width: 0.78rem;
        height: 0.78rem;
        stroke-width: 2.1;
    }

    .scheduler-day-panel {
        position: fixed;
        width: min(360px, calc(100vw - 1rem));
        max-height: min(58vh, 420px);
        border: 1px solid rgba(203, 213, 225, 0.9);
        border-radius: 0.95rem;
        background: rgba(255, 255, 255, 0.98);
        box-shadow: 0 22px 54px rgba(15, 23, 42, 0.16);
        backdrop-filter: blur(12px);
        overflow: hidden;
    }

    .scheduler-day-panel-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.72rem 0.82rem 0.58rem;
        border-bottom: 1px solid rgba(226, 232, 240, 0.9);
    }

    .scheduler-day-panel-kicker {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #94a3b8;
    }

    .scheduler-day-panel-title {
        margin-top: 0.18rem;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        line-height: 1.08;
        color: #0f172a;
    }

    .scheduler-day-panel-caption {
        margin-top: 0.14rem;
        font-size: var(--type-caption);
        line-height: 1.15;
        color: #64748b;
    }

    .scheduler-day-panel-close {
        all: unset;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        cursor: pointer;
        line-height: 1;
        transition: color 180ms ease, transform 180ms ease;
    }

    .scheduler-day-panel-close:hover {
        color: #334155;
        transform: scale(1.04);
    }

    .scheduler-day-panel-close svg {
        width: 0.9rem;
        height: 0.9rem;
        stroke-width: 2.25;
    }

    .scheduler-day-panel-body {
        max-height: min(46vh, 320px);
        overflow-y: auto;
        padding: 0.62rem;
        overscroll-behavior: contain;
    }

    .scheduler-day-panel-body::-webkit-scrollbar {
        width: 7px;
    }

    .scheduler-day-panel-body::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.55);
        border-radius: 999px;
    }

    .scheduler-day-panel-list {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }

    .scheduler-day-tasks-modal-card {
        display: flex;
        flex-direction: column;
        gap: 0.14rem;
        padding: 0.4rem 0.46rem;
        border-radius: 0.62rem;
        border: 1px solid rgba(203, 213, 225, 0.72);
        background: #ffffff;
        box-shadow: 0 3px 8px rgba(15, 23, 42, 0.035);
    }

    .scheduler-day-tasks-modal-card.is-red {
        background: linear-gradient(135deg, #fff3f5, #ffe9ed);
        border-color: rgba(251, 113, 133, 0.2);
    }

    .scheduler-day-tasks-modal-card.is-green {
        background: linear-gradient(135deg, #f1fcf4, #e4fbe9);
        border-color: rgba(74, 222, 128, 0.2);
    }

    .scheduler-day-tasks-modal-card.is-blue {
        background: linear-gradient(135deg, #f3faff, #e7f6ff);
        border-color: rgba(56, 189, 248, 0.2);
    }

    .scheduler-day-tasks-modal-title-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.42rem;
    }

    .scheduler-day-tasks-modal-title {
        min-width: 0;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.06;
        color: #0f172a;
    }

    .scheduler-day-tasks-modal-time {
        flex: 0 0 auto;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        color: #475569;
        white-space: nowrap;
        line-height: 1.05;
    }

    .scheduler-day-tasks-modal-display {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.02;
        color: #64748b;
    }

    .scheduler-day-tasks-modal-meta {
        display: flex;
        align-items: center;
        gap: 0.38rem;
        min-width: 0;
        overflow: hidden;
        flex-wrap: nowrap;
    }

    .scheduler-day-tasks-modal-meta-item {
        min-width: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.22rem;
        flex: 1 1 0;
        overflow: hidden;
    }

    .scheduler-day-tasks-modal-meta-label {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 1rem;
        height: 1rem;
        padding: 0 0.2rem;
        border-radius: 999px;
        background: #0ea5e9;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0.01em;
        line-height: 1;
        text-transform: uppercase;
        color: #ffffff;
    }

    .scheduler-day-tasks-modal-meta-value {
        display: block;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.02;
        color: #334155;
    }
    .scheduler-calendar-shell .fc .fc-daygrid-day-top {
        justify-content: flex-end;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-day-frame {
        min-height: 0;
        height: auto !important;
    }

    .scheduler-calendar-shell .fc .fc-scrollgrid,
    .scheduler-calendar-shell .fc .fc-scrollgrid-section,
    .scheduler-calendar-shell .fc .fc-scrollgrid-section table,
    .scheduler-calendar-shell .fc .fc-scrollgrid-sync-table,
    .scheduler-calendar-shell .fc .fc-daygrid-body,
    .scheduler-calendar-shell .fc .fc-daygrid-body table {
        height: auto !important;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-day-events {
        min-height: 0 !important;
        margin-bottom: 0.2rem;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-body-balanced .fc-daygrid-day-events,
    .scheduler-calendar-shell .fc .fc-daygrid-body-unbalanced .fc-daygrid-day-events {
        position: static;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-event-harness {
        margin-top: 0.35rem;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-event {
        margin: 0.22rem 0.5rem;
    }

    .scheduler-calendar-shell .fc .scheduler-month-event {
        border: 1px solid rgba(148, 163, 184, 0.72) !important;
        border-radius: 0.35rem !important;
        box-shadow: none !important;
        overflow: hidden;
        color: #4b5563 !important;
        min-height: 0 !important;
    }

    .scheduler-calendar-shell .fc .scheduler-month-event.event-red {
        background: #ffd9de !important;
    }

    .scheduler-calendar-shell .fc .scheduler-month-event.event-green {
        background: #d8f8df !important;
    }

    .scheduler-calendar-shell .fc .scheduler-month-event.event-blue {
        background: #dff3ff !important;
    }

    .scheduler-calendar-shell .fc .scheduler-month-event .fc-event-main {
        padding: 0 !important;
        font-size: inherit !important;
        line-height: 1 !important;
        border-radius: 0.35rem !important;
    }

    .scheduler-month-event-card {
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        gap: 0.12rem;
        padding: 0.26rem 0.36rem;
        border-radius: 0.34rem;
        min-height: 0;
    }

    .scheduler-month-event-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.08rem;
        align-self: stretch;
        justify-content: flex-start;
        flex: 0 0 auto;
    }

    .scheduler-month-event-title,
    .scheduler-month-event-subtitle {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .scheduler-month-event-title {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: -0.01em;
        line-height: 1;
        color: #3f3f46;
    }

    .scheduler-month-event-subtitle {
        min-width: 0;
        flex: 1 1 auto;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 0.96;
        color: #7c8597;
    }

    .scheduler-month-event-time {
        flex: 0 0 auto;
        align-self: auto;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: -0.01em;
        line-height: 0.96;
        color: #6b7280;
        white-space: nowrap;
        padding-bottom: 0;
        text-align: right;
    }


    .scheduler-month-event-meta {
        display: flex;
        align-items: center;
        gap: 0.18rem;
        min-width: 0;
        width: 100%;
        flex: 0 0 auto;
    }

    .scheduler-calendar-shell {
        overflow: hidden !important;
        position: relative;
        z-index: 1;
        border-radius: 1.75rem;
    }

    .scheduler-calendar-shell .fc,
    .scheduler-calendar-shell .fc .fc-view-harness,
    .scheduler-calendar-shell .fc .fc-view-harness-active,
    .scheduler-calendar-shell .fc .fc-daygrid,
    .scheduler-calendar-shell .fc .fc-daygrid-body,
    .scheduler-calendar-shell .fc .fc-scroller-harness,
    .scheduler-calendar-shell .fc .fc-scroller,
    .scheduler-calendar-shell .fc .fc-scrollgrid {
        overflow: hidden !important;
        border-radius: inherit;
    }

    .scheduler-calendar-shell .fc .fc-scrollgrid {
        border-bottom-left-radius: 1.4rem !important;
        border-bottom-right-radius: 1.4rem !important;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-body tr:last-child .fc-daygrid-day:first-child,
    .scheduler-calendar-shell .fc .fc-daygrid-body tr:last-child .fc-daygrid-day:first-child .fc-daygrid-day-frame {
        border-bottom-left-radius: 1.25rem;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-body tr:last-child .fc-daygrid-day:last-child,
    .scheduler-calendar-shell .fc .fc-daygrid-body tr:last-child .fc-daygrid-day:last-child .fc-daygrid-day-frame {
        border-bottom-right-radius: 1.25rem;
    }

    .scheduler-calendar-shell .fc .fc-popover {
        z-index: 80 !important;
        min-width: 280px;
        border: 1px solid rgba(203, 213, 225, 0.95) !important;
        border-radius: 0.85rem !important;
        background: #ffffff !important;
        box-shadow: 0 22px 50px rgba(15, 23, 42, 0.18) !important;
        overflow: hidden;
    }

    .scheduler-calendar-shell .fc .fc-popover-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.75rem 0.9rem 0.55rem;
        background: #ffffff !important;
        border-bottom: 1px solid rgba(226, 232, 240, 0.9);
    }

    .scheduler-calendar-shell .fc .fc-popover-title {
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        color: #0f172a;
    }

    .scheduler-calendar-shell .fc .fc-popover-close {
        color: #64748b;
        font-size: 1.15rem;
        line-height: 1;
        opacity: 1;
    }

    .scheduler-calendar-shell .fc .fc-popover-body {
        padding: 0.4rem 0.45rem 0.5rem;
        background: #ffffff !important;
        max-height: 20rem;
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    .scheduler-calendar-shell .fc .fc-popover-body .fc-daygrid-event-harness {
        margin: 0.18rem 0;
    }

    .scheduler-calendar-shell .fc .fc-popover-body::-webkit-scrollbar {
        width: 7px;
    }

    .scheduler-calendar-shell .fc .fc-popover-body::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.65);
        border-radius: 999px;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-more-link {
        position: relative;
        z-index: 2;
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 0.08rem 0.34rem;
        margin: 0.1rem 0.5rem 0.18rem;
        background: rgba(248, 250, 252, 0.95);
        color: #475569;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.1;
        text-decoration: none;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-day.fc-day-today {
        background: rgba(14, 165, 233, 0.04);
    }

    .scheduler-calendar-shell .fc .fc-daygrid-day.scheduler-day-focus-pulse {
        animation: schedulerDayFocusPulse 1.15s ease-out;
    }

    .scheduler-calendar-shell .fc .fc-daygrid-day.scheduler-day-focus-pulse .fc-daygrid-day-frame {
        box-shadow: inset 0 0 0 2px rgba(14, 165, 233, 0.24), 0 0 0 3px rgba(14, 165, 233, 0.08);
        transition: box-shadow 240ms ease;
    }

    @keyframes schedulerDayFocusPulse {
        0% {
            background: rgba(14, 165, 233, 0.18);
        }
        100% {
            background: rgba(14, 165, 233, 0.04);
        }
    }

    .scheduler-display-meta {
        margin-top: 0.2rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.2rem 0.36rem;
        min-width: 0;
        font-size: var(--type-caption);
        color: #94a3b8;
    }

    .scheduler-display-meta-button {
        display: inline-flex;
        align-items: center;
        gap: 0;
        border: 0;
        background: transparent;
        padding: 0;
        font: inherit;
        font-weight: var(--type-weight-strong);
        color: #64748b;
        transition: color 160ms ease;
        min-width: 0;
        cursor: pointer;
    }

    .scheduler-display-meta-button:hover,
    .scheduler-display-meta-button:focus-visible {
        color: #0284c7;
        outline: none;
    }

    .scheduler-display-meta-badge {
        width: 0;
        height: 18px;
        border-radius: 999px;
        background: #1d9bf0;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1;
        opacity: 0;
        transform: translateX(-6px);
        overflow: hidden;
        margin-right: 0;
        transition: width 180ms ease, opacity 180ms ease, transform 180ms ease, margin-right 180ms ease;
        flex: 0 0 auto;
    }

    .scheduler-display-meta-button:hover .scheduler-display-meta-badge,
    .scheduler-display-meta-button:focus-visible .scheduler-display-meta-badge {
        width: 18px;
        opacity: 1;
        transform: translateX(0);
        margin-right: 6px;
    }

    .scheduler-display-meta-label {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .scheduler-display-separator {
        color: #cbd5e1;
        font-weight: var(--type-weight-strong);
    }

    .scheduler-create-shell {
        position: relative;
        overflow: visible;
        isolation: isolate;
        border-radius: 1.5rem;
        border: 1px solid #dce8f4;
        background: linear-gradient(180deg, #f9fcff 0%, #ffffff 100%);
        box-shadow: 0 14px 38px -28px rgba(15, 23, 42, 0.22);
    }

    .scheduler-create-shell.is-overlay-active {
        z-index: 220;
    }

    .scheduler-hierarchy-field {
        position: relative;
        z-index: 10;
    }

    .scheduler-hierarchy-field:focus-within {
        z-index: 120;
    }

    .scheduler-hierarchy-panel {
        z-index: 140;
    }

    .scheduler-jobs-shell {
        position: relative;
        border-radius: 2rem;
        border: 1px solid #d5e0ec;
        background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
        box-shadow: 0 26px 64px -46px rgba(15, 23, 42, 0.34);
        overflow: visible;
    }

    .scheduler-jobs-shell.is-overlay-active {
        z-index: 220;
    }

    .scheduler-jobs-head {
        position: relative;
        z-index: 12;
        padding: 18px 18px 12px;
    }

    .scheduler-table-toolbar {
        position: relative;
        z-index: 18;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 14px 18px;
        border-top: 1px solid #e3ecf5;
        border-bottom: 1px solid #e3ecf5;
        background: #f8fbff;
    }

    .scheduler-table-toolbar-side {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        flex: 1 1 auto;
        min-width: 0;
    }

    .scheduler-table-filters {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        flex-wrap: wrap;
    }

    .scheduler-table-filter-picker {
        position: relative;
    }

    .scheduler-table-scope-toggle {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 44px;
        padding: 4px;
        border-radius: 999px;
        border: 1px solid #d3dfec;
        background: #f3f8fe;
    }

    .scheduler-table-scope-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 68px;
        height: 36px;
        padding: 0 14px;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: #4c6077;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0.04em;
        transition: background-color .18s ease, color .18s ease, box-shadow .18s ease;
    }

    .scheduler-table-scope-button:hover {
        color: #243b53;
        background: #eff6fd;
    }

    .scheduler-table-search {
        width: min(440px, 100%);
        height: 42px;
        border-radius: 999px;
        border: 1px solid #c9d8e8;
        padding: 0 16px;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        color: #12263a;
        background: #fff;
    }

    .scheduler-table-search:focus {
        outline: none;
        border-color: #1d9bf0;
        box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.16);
    }

    .scheduler-table-filter-control {
        height: 42px;
        min-width: 0;
        border-radius: 999px;
        border: 1px solid #c9d8e8;
        padding: 0 14px;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        color: #12263a;
        background: #fff;
    }

    .scheduler-table-filter-control--select {
        width: 190px;
        padding-right: 34px;
    }

    .scheduler-table-filter-control:focus {
        outline: none;
        border-color: #1d9bf0;
        box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.16);
    }

    .scheduler-table-filter-trigger {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        width: 190px;
        height: 44px;
        border-radius: 999px;
        border: 1px solid #c9d8e8;
        padding: 0 16px;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        color: #12263a;
        background: #ffffff;
        text-align: left;
        transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease;
    }

    .scheduler-table-filter-trigger:hover {
        border-color: #b7cbe0;
        background: #fbfdff;
    }

    .scheduler-table-filter-trigger:focus {
        outline: none;
        border-color: #1d9bf0;
        box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.16);
    }

    .scheduler-table-filter-trigger-label {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .scheduler-table-filter-panel {
        position: absolute;
        bottom: calc(100% + 0.55rem);
        right: 0;
        z-index: 180;
        width: 220px;
        border-radius: 16px;
        border: 1px solid #d3dfec;
        background: #ffffff;
        box-shadow: 0 24px 50px -26px rgba(15, 23, 42, 0.32);
        padding: 10px;
    }

    .scheduler-table-filter-option {
        display: flex;
        width: 100%;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border-radius: 12px;
        padding: 10px 12px;
        text-align: left;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        color: #12263a;
        transition: background-color .18s ease, color .18s ease;
    }

    .scheduler-table-filter-option:hover {
        background: #eff6fd;
        color: #0f3f6d;
    }

    .scheduler-table-filter-option.is-active {
        background: #eff6fd;
        color: #0f3f6d;
        box-shadow: inset 0 0 0 1px rgba(14, 165, 233, 0.18);
    }

    .scheduler-table-wrap {
        overflow-x: auto;
        overflow-y: hidden;
        background: #fff;
        position: relative;
        z-index: 1;
    }

    .scheduler-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 900px;
        table-layout: fixed;
    }

    .scheduler-table th {
        padding: 13px 16px;
        text-align: left;
        border-bottom: 1px solid #d8e4f0;
        background: #e9f1fa;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #4d647d;
        white-space: nowrap;
    }

    .scheduler-sort-btn {
        border: 0;
        background: transparent;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #5a7087;
        font: inherit;
        letter-spacing: inherit;
        text-transform: inherit;
        cursor: pointer;
        border-radius: 999px;
        padding: 2px 8px;
        margin-left: -8px;
        transition: all .18s ease;
    }

    .scheduler-sort-btn:hover {
        background: #f2f7fd;
        color: #2f4d6a;
    }

    .scheduler-sort-btn.is-active {
        background: #e2edf9;
        color: #24486b;
    }

    .scheduler-sort-indicator {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #d4e3f4;
        color: #2f5477;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1;
        letter-spacing: 0;
        transition: all .18s ease;
    }

    .scheduler-sort-btn.is-active .scheduler-sort-indicator {
        background: #2f6fae;
        color: #ffffff;
    }

    .scheduler-table td {
        padding: 12px 16px;
        border-bottom: 1px solid #edf2f8;
        font-size: var(--type-body);
        color: #334155;
        vertical-align: middle;
        background: #fff;
    }

    .scheduler-floating-menu {
        position: fixed;
        z-index: 29950;
        width: 11rem;
        overflow: hidden;
        border-radius: 1rem;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 0.25rem 0;
        box-shadow: 0 18px 45px rgba(15, 23, 42, 0.14);
    }

    .scheduler-table tbody tr:hover td {
        background: #f7fbff;
    }

    .scheduler-table th:nth-child(1),
    .scheduler-table td:nth-child(1) { width: 21%; }
    .scheduler-table th:nth-child(2),
    .scheduler-table td:nth-child(2) { width: 27%; }
    .scheduler-table th:nth-child(3), .scheduler-table td:nth-child(3) { width: 13%; }
    .scheduler-table th:nth-child(4), .scheduler-table td:nth-child(4) { width: 16%; text-align: center; }
    .scheduler-table th:nth-child(5), .scheduler-table td:nth-child(5) { width: 16%; text-align: center; }
    .scheduler-table th:nth-child(6), .scheduler-table td:nth-child(6) { width: 7%; text-align: center; }
    .scheduler-source-badge { display:inline-flex;padding:3px 9px;border:1px solid #d8e2ea;border-radius:999px;background:#f8fafc;font-size:var(--type-caption);font-weight:600 }
    .scheduler-source-badge[data-source="policy"] { color:#075985;background:#f0f9ff;border-color:#bae6fd }
    .scheduler-source-copy { display:block;font-size:var(--type-caption);color:#64748b;line-height:1.5;margin-top:5px;overflow-wrap:anywhere }
    .scheduler-source-select { max-width:150px;min-width:120px;height:36px;border:1px solid #d8e2ea;border-radius:9px;background:#fff;font-size:12px;padding:5px 8px }

    .scheduler-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px 14px;
        border-top: 1px solid #dbe7f3;
        background: #f7fbff;
    }

    .scheduler-pager {
        display: inline-flex;
        gap: 8px;
        align-items: center;
    }

    .scheduler-page-btn {
        height: 32px;
        min-width: 32px;
        border-radius: 999px;
        border: 1px solid #c7d6e7;
        background: #ffffff;
        color: #2c4158;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        cursor: pointer;
        padding: 0 12px;
        transition: all .18s ease;
    }

    .scheduler-page-btn:hover:not(:disabled) {
        border-color: #1d9bf0;
        color: #0f5f9f;
        background: #f0f8ff;
    }

    .scheduler-page-btn:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    .scheduler-empty {
        padding: 24px 16px;
        text-align: center;
        color: #5f7388;
        font-size: var(--type-body);
        border-bottom: 1px solid #edf2f8;
    }

    @media (max-width: 768px) {
        .scheduler-table-toolbar {
            flex-direction: column;
            align-items: stretch;
        }
        .scheduler-table-search {
            width: 100%;
        }
        .scheduler-table-footer {
            flex-direction: column;
            align-items: stretch;
        }
        .scheduler-pager {
            justify-content: flex-end;
        }

        .scheduler-table-toolbar {
            align-items: stretch;
            flex-direction: column;
        }

        .scheduler-table-toolbar-side {
            width: 100%;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .scheduler-table-filters {
            justify-content: flex-start;
        }
    }
</style>

<div class="scheduler-workspace space-y-6" x-data="schedulerPage()">
    <x-page-header title="{{ __('Task Scheduler') }}" description="{{ __('Create calibration and additional tasks, or review regulation QA schedules reported by PerfectLum.') }}" icon="calendar-days">
        <x-slot name="actions">
            <x-export-dropdown
                id="scheduler-export-dropdown"
                excel-url="{{ url('reports/all-tasks?export_type=excel') }}"
                pdf-url="{{ url('reports/all-tasks?export_type=pdf') }}"
                label="{{ __('Export') }}" />
        </x-slot>
    </x-page-header>
    @if(request('task_id'))<div class="ui-active-filter"><span>Showing task #{{ (int)request('task_id') }}</span><a class="sync-text-link" href="{{ route('displays.scheduler') }}">Show all tasks →</a></div>@endif

    <div class="ws-page-toolbar ws-scheduler-toolbar">
    <nav class="ws-toolbar-tabs" aria-label="Schedule family">
        @foreach(['caltasks'=>'Calibration & Other Tasks','qatasks'=>'Regulation QA'] as $family=>$label)
        <a href="{{ route('displays.scheduler',array_filter(['task_family'=>$family,'display_id'=>request('display_id')])) }}" class="rounded-lg border px-4 py-2 text-sm font-semibold {{ request('task_family','caltasks')===$family ? 'border-sky-500 bg-sky-50 text-sky-700' : 'border-slate-200 bg-white text-slate-600' }}" @if(request('task_family','caltasks')===$family) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="ws-toolbar-actions ws-scheduler-view" role="group" aria-label="Schedule view">
        <button type="button" @click="activeTab = 'tasks'" class="ws-view-tab" :class="activeTab === 'tasks' ? 'is-active' : ''" :aria-pressed="activeTab === 'tasks'">{{ __('Schedule Tasks') }}</button>
        <button type="button" @click="activateCalendar()" class="ws-view-tab" :class="activeTab === 'calendar' ? 'is-active' : ''" :aria-pressed="activeTab === 'calendar'">{{ __('Calendar') }}</button>
    </div>
    </div>
    @if(request('task_family')==='qatasks')
    <div class="rounded-lg border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600">These schedules are generated by the PC regulation workflow. Manage the regulation in <a class="text-sky-700 underline" href="{{ route('operations.policies',['kind'=>'qa']) }}">QA Policies</a>. Acceptance steps may require an operator on the PC. An empty list means no active QA schedule has been reported.</div>
    @endif

    <section class="scheduler-workspace-surface rounded-[2rem] border border-slate-200 bg-white p-6">
        <div x-show="activeTab === 'tasks'" x-cloak>
            @if($canManageSchedulerDesktop && request('task_family','caltasks')!=='qatasks')
            <div id="scheduler-create-shell" class="scheduler-create-shell task-workflow-shell task-workflow-compact mb-6 p-5">
                <div class="task-workflow-heading">
                    <div class="task-workflow-heading-copy">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900">{{ __('Schedule tasks by hierarchy') }}</h2>
                    </div>
                <div class="task-workflow-controls{{ $showCalibrationAction ? ' scheduler-with-calibration' : '' }}">
                    <div class="task-workflow-row">
                        @include('scheduler.partials.jobs_toolbar')
                    </div>
                <form id="scheduler-create-form" class="task-workflow-form" onsubmit="event.preventDefault(); this.elements.manual_task_group.value = event.submitter?.value || 'scheduler'; window.create_task(this)">
                    @csrf
                    <input type="hidden" name="manual_task_group" value="scheduler">
                    <div class="task-create-steps grid grid-cols-1 gap-4 lg:grid-cols-[minmax(260px,1.4fr)_minmax(260px,1.4fr)_minmax(160px,.8fr)]">
                        <x-location-picker id="scheduler-location" label="{{ __('Location') }}" :require-workstation="true" />
                        <label class="location-legacy-field block scheduler-hierarchy-field">
                            <span class="mb-2 block text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Facility') }}</span>
                            <select name="facility2" id="schedule_facility_field"
                                onchange="fetch_schedule_workgroups(this)"
                                class="hidden">
                                <option value="">{{ __('Please select') }}</option>
                                @if(($role ?? session('role')) !== 'super')
                                    @foreach($facilities as $fc)
                                        <option value="{{ $fc['id'] }}">{{ $fc['name'] }}</option>
                                    @endforeach
                                @else
                                    @foreach($facilities as $fc)
                                        <option value="{{ $fc->id }}">{{ $fc->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                            <div class="relative">
                                <button type="button" id="schedule-facility-trigger" onclick="window.openScheduleHierarchyDropdown && window.openScheduleHierarchyDropdown('facility')"
                                    class="flex h-12 w-full items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 text-left text-sm text-slate-900 outline-none transition hover:border-slate-300 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                                    <span id="schedule-facility-label" class="truncate">{{ __('Please select') }}</span>
                                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
                                </button>
                                <div id="schedule-facility-panel" class="scheduler-hierarchy-panel absolute left-0 right-0 top-[calc(100%+0.5rem)] hidden rounded-[1.25rem] border border-slate-200 bg-white p-3 shadow-[0_18px_45px_rgba(15,23,42,0.14)]">
                                    <input id="schedule-facility-search" type="text" placeholder="{{ __('Search facilities...') }}" class="mb-2 h-10 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                                    <p id="schedule-facility-hint" class="mb-2 text-[11px] font-medium text-slate-400"></p>
                                    <div id="schedule-facility-options" class="max-h-56 space-y-1 overflow-y-auto"></div>
                                </div>
                            </div>
                        </label>

                        <label class="location-legacy-field block scheduler-hierarchy-field">
                            <span class="mb-2 block text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Workgroup') }}</span>
                            <select name="workgroup2" id="schedule_workgroups_field"
                                onchange="fetch_schedule_workstations(this)"
                                class="hidden">
                                <option value="">{{ __('Select facility first') }}</option>
                            </select>
                            <div class="relative">
                                <button type="button" id="schedule-workgroup-trigger" onclick="window.openScheduleHierarchyDropdown && window.openScheduleHierarchyDropdown('workgroup')"
                                    class="flex h-12 w-full items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 text-left text-sm text-slate-900 outline-none transition hover:border-slate-300 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400">
                                    <span id="schedule-workgroup-label" class="truncate">{{ __('Select facility first') }}</span>
                                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
                                </button>
                                <div id="schedule-workgroup-panel" class="scheduler-hierarchy-panel absolute left-0 right-0 top-[calc(100%+0.5rem)] hidden rounded-[1.25rem] border border-slate-200 bg-white p-3 shadow-[0_18px_45px_rgba(15,23,42,0.14)]">
                                    <input id="schedule-workgroup-search" type="text" placeholder="{{ __('Search workgroups...') }}" class="mb-2 h-10 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                                    <p id="schedule-workgroup-hint" class="mb-2 text-[11px] font-medium text-slate-400"></p>
                                    <div id="schedule-workgroup-options" class="max-h-56 space-y-1 overflow-y-auto"></div>
                                </div>
                            </div>
                        </label>

                        <label class="location-legacy-field block scheduler-hierarchy-field">
                            <span class="mb-2 block text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Workstation') }}</span>
                            <select name="workstation2" id="schedule_workstations_field"
                                onchange="fetch_schedule_displays(this)"
                                class="hidden">
                                <option value="">{{ __('Select workgroup first') }}</option>
                            </select>
                            <div class="relative">
                                <button type="button" id="schedule-workstation-trigger" onclick="window.openScheduleHierarchyDropdown && window.openScheduleHierarchyDropdown('workstation')"
                                    class="flex h-12 w-full items-center justify-between rounded-2xl border border-slate-200 bg-white px-4 text-left text-sm text-slate-900 outline-none transition hover:border-slate-300 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400">
                                    <span id="schedule-workstation-label" class="truncate">{{ __('Select workgroup first') }}</span>
                                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
                                </button>
                                <div id="schedule-workstation-panel" class="scheduler-hierarchy-panel absolute left-0 right-0 top-[calc(100%+0.5rem)] hidden rounded-[1.25rem] border border-slate-200 bg-white p-3 shadow-[0_18px_45px_rgba(15,23,42,0.14)]">
                                    <input id="schedule-workstation-search" type="text" placeholder="{{ __('Search workstations...') }}" class="mb-2 h-10 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                                    <p id="schedule-workstation-hint" class="mb-2 text-[11px] font-medium text-slate-400"></p>
                                    <div id="schedule-workstation-options" class="max-h-56 space-y-1 overflow-y-auto"></div>
                                </div>
                            </div>
                        </label>

                        <div class="task-display-field relative scheduler-hierarchy-field">
                            <span class="mb-2 block text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Displays') }}</span>
                            <div class="task-display-control">
                                <button type="button" disabled onclick="window.openScheduleHierarchyDropdown && window.openScheduleHierarchyDropdown('displays')"
                                    id="schedule_displays_dropdown"
                                    class="flex h-12 items-center justify-between rounded-lg border border-slate-200 bg-white px-4 text-left text-sm text-slate-900 outline-none transition hover:border-slate-300 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                                    <span id="schedule_displays_label" class="truncate">{{ __('Displays') }}</span>
                                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400 transition-transform duration-200"></i>
                                </button>
                                <button type="button" id="schedule-displays-eye" class="task-display-eye hidden" aria-label="{{ __('View selected displays') }}" title="{{ __('View selected displays') }}" onclick="window.openScheduleHierarchyDropdown && window.openScheduleHierarchyDropdown('displays')"><i data-lucide="eye" class="h-4 w-4"></i></button>
                            </div>
                            <div id="schedule_displays_field"
                                class="scheduler-hierarchy-panel absolute left-0 right-0 mt-2 max-h-72 overflow-auto rounded-[1.25rem] border border-slate-200 bg-white p-2 shadow-[0_20px_45px_rgba(15,23,42,0.14)]"
                                style="display:none;">
                                <div id="schedule-selected-summary" class="task-display-summary hidden"></div>
                                <div class="border-b border-slate-100 p-1 pb-3">
                                    <input id="schedule-displays-search" type="text" placeholder="{{ __('Search displays...') }}" class="h-10 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                                </div>
                                <div id="schedule-displays-options" class="pt-2">
                                    <div class="px-3 py-2 text-sm text-slate-500">{{ __('Select workstation first') }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-end gap-2">
                            <button type="submit" id="schedule-submit-btn" value="scheduler" disabled
                                class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-full bg-sky-500 px-6 text-sm font-semibold text-white shadow-[0_16px_30px_rgba(14,165,233,0.24)] transition hover:bg-sky-400 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-white/80 disabled:shadow-none">
                                <i data-lucide="plus" class="h-4 w-4"></i>
                                {{ __('Add Schedule') }}
                            </button>
                            @if($showCalibrationAction)
                            <button type="submit" id="schedule-calibration-btn" value="calibration" disabled
                                class="inline-flex items-center justify-center rounded-lg border border-sky-200 bg-white text-sky-700 hover:bg-sky-50 disabled:cursor-not-allowed disabled:opacity-50">
                                <i data-lucide="plus" class="h-4 w-4"></i>
                                {{ __('Calibration') }}
                            </button>
                            @endif
                        </div>
                    </div>
                </form>
                </div>
                </div>
            </div>
            @endif

            <div id="scheduler-jobs-shell" class="scheduler-jobs-shell">
                @unless($canManageSchedulerDesktop && request('task_family','caltasks')!=='qatasks')
                <div class="scheduler-jobs-head">
                    <div class="space-y-2">
                        <h2 class="text-lg font-bold tracking-tight text-slate-900">{{ request('task_family')==='qatasks' ? 'Regulation QA schedules' : 'Calibration and additional tasks' }}</h2>
                        <p class="mt-1 max-w-3xl text-sm text-slate-500">{{ __('Nearest due schedules are shown first so upcoming work is easier to prioritize.') }}</p>
                    </div>
                </div>
                @include('scheduler.partials.jobs_toolbar')
                @endunless
                <div class="scheduler-table-wrap">
                    <table class="scheduler-table">
                        <thead>
                            <tr>
                                <th><button type="button" data-scheduler-sort="task_name" class="scheduler-sort-btn"><span>{{ __('Task') }}</span><span class="scheduler-sort-indicator" data-scheduler-sort-indicator="task_name">↕</span></button></th>
                                <th><button type="button" data-scheduler-sort="display_name" class="scheduler-sort-btn"><span>{{ __('Display') }}</span><span class="scheduler-sort-indicator" data-scheduler-sort-indicator="display_name">↕</span></button></th>
                                <th>{{ __('Source') }}</th>
                                <th>{{ __('Last execution') }}</th>
                                <th><button type="button" data-scheduler-sort="due_at" class="scheduler-sort-btn"><span>{{ __('Next run') }}</span><span class="scheduler-sort-indicator" data-scheduler-sort-indicator="due_at">↕</span></button></th>
                                <th class="text-center">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="scheduler-tasks-body"></tbody>
                    </table>
                </div>
                <div class="scheduler-table-footer">
                    <div id="scheduler-table-summary" class="text-[12px] font-semibold text-slate-500"></div>
                    <div class="scheduler-pager">
                        <button id="scheduler-page-prev" type="button" class="scheduler-page-btn">{{ __('Previous') }}</button>
                        <span id="scheduler-page-label" class="text-[12px] font-semibold text-slate-500"></span>
                        <button id="scheduler-page-next" type="button" class="scheduler-page-btn">{{ __('Next') }}</button>
                    </div>
                </div>
            </div>
        </div>

        <div x-show="activeTab === 'calendar'" x-cloak class="space-y-4">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">{{ __('Task calendar overview') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Browse scheduled tasks by month. Completed and disabled tasks have no upcoming run.') }}</p>
            </div>

            <div class="scheduler-calendar-shell overflow-visible rounded-[1.75rem] border border-slate-200 bg-white p-4 shadow-[0_16px_44px_rgba(15,23,42,0.06)]">
                <div id="scheduler-calendar"></div>
            </div>
        </div>
    </section>
</div>

<div x-data="schedulerCalendarEventModal()"
    x-init="mount($root)"
    @scheduler-event.window="if ($event.detail?.statusKey) openFromEvent($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-cloak>
    <div x-show="open" x-cloak class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm" style="z-index: 49990;"></div>
    <div x-show="open" x-cloak class="fixed inset-0 flex items-center justify-center p-4" style="z-index: 50000;">
        <div @click.away="close()"
            class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-[2rem] border border-slate-200 bg-white shadow-[0_30px_80px_rgba(15,23,42,0.18)]">
            <div class="border-b border-slate-200 px-6 py-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-black uppercase tracking-[0.24em] text-slate-400">{{ __('Task Detail') }}</p>
                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-bold"
                        :class="resultToneClass(event?.statusTone)" x-text="event?.statusLabel"></span>
                </div>
                <h3 class="mt-2 text-2xl font-bold tracking-tight text-slate-900" x-text="event?.title || '-'"></h3>
                <p x-show="event?.statusNote" class="mt-2 text-sm text-slate-600" x-text="event?.statusNote"></p>
            </div>
            <div class="grid grid-cols-1 gap-4 px-6 py-5 md:grid-cols-2">
                <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('When') }}</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900" x-text="event?.dateLabel || '-'"></p>
                </div>
                <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Task Type') }}</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900" x-text="event?.badgeLabel || '-'"></p>
                </div>
                <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Schedule') }}</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900" x-text="event?.scheduleLabel || '-'"></p>
                </div>
                <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Last Execution') }}</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900" x-text="event?.lastRunLabel || '-'"></p>
                </div>
                <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4 md:col-span-2">
                    <p class="text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Location') }}</p>
                    <p class="mt-2 text-sm font-semibold text-slate-900" x-text="event?.locationLabel || '-'"></p>
                </div>
            </div>
            <div class="border-t border-slate-200 px-6 py-5">
                <div class="rounded-[1.5rem] border border-slate-200 bg-slate-50 px-5 py-4">
                    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                        <div>
                            <p class="text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Latest report for this schedule') }}</p>
                            <template x-if="event?.historySummary">
                                <div class="mt-2 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-bold"
                                            :class="resultToneClass(event?.historySummary?.resultTone)"
                                            x-text="event?.historySummary?.resultLabel || '-'"></span>
                                        <span class="text-sm font-semibold text-slate-900" x-text="event?.historySummary?.name || '-'"></span>
                                    </div>
                                    <p class="text-sm text-slate-500" x-text="event?.historySummary?.performedAt || '-'"></p>
                                </div>
                            </template>
                            <template x-if="!event?.historySummary">
                                <p class="mt-2 text-sm text-slate-500">{{ __('No report is linked to this schedule yet.') }}</p>
                            </template>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button"
                                x-show="event?.historySummary?.reportUrl"
                                @click="openUrl(event?.historySummary?.reportUrl)"
                                class="inline-flex h-10 items-center justify-center rounded-full border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
                                {{ __('Open Report') }}
                            </button>
                            <button type="button"
                                x-show="event?.historyReportsUrl"
                                @click="openUrl(event?.historyReportsUrl)"
                                class="inline-flex h-10 items-center justify-center rounded-full border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
                                {{ __('History List') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                <button type="button" x-show="event?.displayUrl" @click="openUrl(event?.displayUrl)"
                    class="inline-flex h-11 items-center justify-center rounded-full border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
                    {{ __('Open Display') }}
                </button>
                <button type="button" @click="close()"
                    class="inline-flex h-11 items-center justify-center rounded-full border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>
</div>

<div x-data="schedulerCalendarDayModal()"
    x-init="mount($root)"
    @scheduler-day-tasks.window="openFromDay($event.detail)"
    x-cloak
    x-show="open"
    @keydown.escape.window="close()"
    class="pointer-events-none fixed inset-0"
    style="z-index: 50050;">
    <div x-ref="panel"
        @click.stop
        class="scheduler-day-panel pointer-events-auto"
        :style="panelStyle">
        <div class="scheduler-day-panel-header">
            <div class="min-w-0">
                <p class="scheduler-day-panel-kicker">{{ __('Daily Task List') }}</p>
                <h3 class="scheduler-day-panel-title" x-text="label || '-' "></h3>
                <p class="scheduler-day-panel-caption" x-text="items.length ? `${items.length} task${items.length === 1 ? '' : 's'} scheduled on this date.` : @js(__('No tasks are available for this date.'))"></p>
            </div>
            <button type="button" @click="close()" class="scheduler-day-panel-close" aria-label="{{ __('Close') }}">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div class="scheduler-day-panel-body">
            <div class="scheduler-day-panel-list" x-show="items.length">
                <template x-for="item in items" :key="item.id">
                    <article class="scheduler-day-tasks-modal-card" :class="item.toneClass">
                        <div class="scheduler-day-tasks-modal-title-row">
                            <div class="scheduler-day-tasks-modal-title" x-text="item.title"></div>
                            <div class="scheduler-day-tasks-modal-time" x-text="item.time"></div>
                        </div>
                        <div class="scheduler-day-tasks-modal-display" x-text="item.display"></div>
                        <div class="scheduler-day-tasks-modal-meta">
                            <template x-if="item.facility !== null">
                                <div class="scheduler-day-tasks-modal-meta-item" :title="`Facility: ${item.facility}`">
                                    <span class="scheduler-day-tasks-modal-meta-label">F</span>
                                    <span class="scheduler-day-tasks-modal-meta-value" x-text="item.facility"></span>
                                </div>
                            </template>
                            <div class="scheduler-day-tasks-modal-meta-item" :title="`Workgroup: ${item.workgroup}`">
                                <span class="scheduler-day-tasks-modal-meta-label">WG</span>
                                <span class="scheduler-day-tasks-modal-meta-value" x-text="item.workgroup"></span>
                            </div>
                            <div class="scheduler-day-tasks-modal-meta-item" :title="`Workstation: ${item.workstation}`">
                                <span class="scheduler-day-tasks-modal-meta-label">WS</span>
                                <span class="scheduler-day-tasks-modal-meta-value" x-text="item.workstation"></span>
                            </div>
                        </div>
                    </article>
                </template>
            </div>
            <div x-show="!items.length" class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-5 text-center text-[12px] font-medium text-slate-500">
                {{ __('No tasks are available for this date.') }}
            </div>
        </div>
    </div>
</div>

<script>
    function schedulerCalendarEventModal() {
        return {
            open: false,
            event: null,
            mount(root) {
                if (root && root.parentElement !== document.body) {
                    document.body.appendChild(root);
                }
                this.toggleShellScroll(false);
                this.$watch('open', (value) => {
                    this.toggleShellScroll(value);
                });
            },
            openFromEvent(event) {
                this.event = event || null;
                this.open = true;
            },
            destroy() {
                if (this.open) this.toggleShellScroll(false);
            },
            close() {
                this.open = false;
            },
            openUrl(url) {
                if (!url) return;
                if (window.Perfectlum?.openDesktopLink) {
                    this.close();
                    return window.Perfectlum.openDesktopLink(url);
                }
                window.location.href = url;
            },
            resultToneClass(tone) {
                return {
                    success: 'border-emerald-200 bg-emerald-50 text-emerald-700',
                    danger: 'border-rose-200 bg-rose-50 text-rose-700',
                    warning: 'border-amber-200 bg-amber-50 text-amber-700',
                    info: 'border-sky-200 bg-sky-50 text-sky-700',
                    neutral: 'border-slate-200 bg-white text-slate-700',
                }[tone || 'neutral'] || 'border-slate-200 bg-white text-slate-700';
            },
            toggleShellScroll(locked) {
                const method = locked ? 'add' : 'remove';
                document.documentElement.classList[method]('overflow-hidden');
                document.body.classList[method]('overflow-hidden');
                document.getElementById('desktop-page-stage')?.classList[method]('overflow-hidden');
                document.getElementById('desktop-scroll-area')?.classList[method]('overflow-hidden');
            }
        };
    }

    function schedulerCalendarDayModal() {
        return {
            open: false,
            label: '',
            items: [],
            panelStyle: 'top: 0; left: 0; opacity: 0;',
            anchorDateKey: '',
            mount(root) {
                if (root && root.parentElement !== document.body) {
                    document.body.appendChild(root);
                }

                const reposition = () => {
                    if (!this.open) {
                        return;
                    }
                    this.updatePositionFromAnchor();
                };

                this._repositionHandler = () => window.requestAnimationFrame(reposition);
                this._pointerDownHandler = (event) => {
                    if (!this.open) {
                        return;
                    }
                    const panel = this.$refs.panel;
                    const trigger = this.anchorDateKey ? document.querySelector(`.scheduler-day-eye-button[data-date-key="${this.anchorDateKey}"]`) : null;
                    if (panel?.contains(event.target) || trigger?.contains(event.target)) {
                        return;
                    }
                    this.close();
                };

                window.addEventListener('resize', this._repositionHandler, { passive: true });
                window.addEventListener('scroll', this._repositionHandler, { passive: true, capture: true });
                document.addEventListener('pointerdown', this._pointerDownHandler, true);
            },
            destroy() {
                window.removeEventListener('resize', this._repositionHandler);
                window.removeEventListener('scroll', this._repositionHandler, true);
                document.removeEventListener('pointerdown', this._pointerDownHandler, true);
            },
            openFromDay(detail) {
                this.label = detail?.label || '-';
                this.items = Array.isArray(detail?.items) ? detail.items : [];
                this.anchorDateKey = detail?.dateKey || '';
                this.anchorRowIndex = Number(detail?.rowIndex || 0);
                this.open = true;
                this.$nextTick(() => {
                    window.lucide?.createIcons();
                    this.updatePositionFromAnchor(detail?.triggerEl || null);
                });
            },
            updatePositionFromAnchor(triggerEl = null) {
                const trigger = triggerEl || (this.anchorDateKey ? document.querySelector(`.scheduler-day-eye-button[data-date-key="${this.anchorDateKey}"]`) : null);
                const panel = this.$refs.panel;
                if (!trigger || !panel) {
                    return;
                }

                const dayCell = trigger.closest('.fc-daygrid-day');
                const row = dayCell?.closest('tr');
                const tbody = row?.parentElement;
                const rows = tbody ? Array.from(tbody.children).filter((node) => node.tagName === 'TR') : [];
                const rowIndex = this.anchorRowIndex || (row ? rows.indexOf(row) + 1 : 0);
                const preferTop = rowIndex > 0 && rowIndex <= 2;
                const { left, top } = Perfectlum.positionFixedPopover(trigger, panel, {
                    gap: 8,
                    padding: 8,
                    preferAbove: !preferTop,
                });
                this.panelStyle = `top: ${Math.round(top)}px; left: ${Math.round(left)}px; opacity: 1;`;
            },
            close() {
                this.open = false;
                this.anchorDateKey = '';
                this.panelStyle = 'top: 0; left: 0; opacity: 0;';
            }
        };
    }

    function schedulerPage() {
        return {
            init() {
                window.RemoteRefresh?.register('scheduler-calendar', {root:()=>this.activeTab==='calendar' ? this.$el : null, clock:true,
                    refresh:()=>{this.calendarInstance?.refetchEvents?.();}});
            },
            activeTab: 'tasks',
            calendarReady: false,
            calendarInstance: null,
            lastMoreAnchor: null,
            calendarPopoverObserver: null,
            calendarResizeObserver: null,
            calendarResizeTimer: null,
            activateCalendar() {
                this.activeTab = 'calendar';
                this.$nextTick(() => {
                    this.initCalendarIfNeeded();
                });
            },
            renderCalendarEventContent(arg) {
                if (arg.view?.type !== 'dayGridMonth') {
                    return true;
                }

                const rawData = arg.event.extendedProps?.rawData || {};
                const root = document.createElement('div');
                root.className = 'scheduler-month-event-card';

                const copy = document.createElement('div');
                copy.className = 'scheduler-month-event-copy';

                const title = document.createElement('div');
                title.className = 'scheduler-month-event-title';
                title.textContent = arg.event.title || rawData.tasktype || 'Scheduled task';
                title.title = title.textContent;
                copy.appendChild(title);

                const meta = document.createElement('div');
                meta.className = 'scheduler-month-event-meta';

                const subtitle = document.createElement('div');
                subtitle.className = 'scheduler-month-event-subtitle';
                subtitle.textContent = rawData.display || rawData.workstation || rawData.workgroup || rawData.facility || 'Display task';
                subtitle.title = subtitle.textContent;
                meta.appendChild(subtitle);

                const time = document.createElement('div');
                time.className = 'scheduler-month-event-time';
                const eventDate = arg.event.start instanceof Date ? arg.event.start : null;
                const dueTimeLabel = eventDate
                    ? eventDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false })
                    : '';
                time.textContent = dueTimeLabel;
                meta.appendChild(time);

                root.appendChild(copy);
                root.appendChild(meta);

                const classNames = Array.isArray(arg.event.classNames) ? arg.event.classNames : [];
                const eventEl = arg.el;
                if (eventEl) {
                    eventEl.classList.add('scheduler-month-event');
                    if (classNames.includes('event-red')) {
                        eventEl.style.background = '#ffd9de';
                        eventEl.style.color = '#4b5563';
                    } else if (classNames.includes('event-green')) {
                        eventEl.style.background = '#d8f8df';
                        eventEl.style.color = '#4b5563';
                    } else {
                        eventEl.style.background = '#dff3ff';
                        eventEl.style.color = '#4b5563';
                    }
                }

                return { domNodes: [root] };
            },
            formatDateKey(date) {
                if (!(date instanceof Date)) return '';
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            },
            formatDayTaskTime(event) {
                const raw = event.extendedProps?.rawData || {};
                const eventDate = event.start instanceof Date ? event.start : null;
                if (eventDate) {
                    return eventDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false });
                }
                const nextRunLabel = String(raw.nextRunLabel || '').trim();
                const parts = nextRunLabel ? nextRunLabel.split(/\s+/) : [];
                return parts.length >= 4 ? parts.slice(3).join(' ') : '--:--';
            },
            formatDayModalLabel(dateKey) {
                if (!dateKey) return '-';
                const [year, month, day] = dateKey.split('-').map((value) => parseInt(value, 10));
                const date = new Date(year, (month || 1) - 1, day || 1);
                return date.toLocaleDateString([], { month: 'long', day: 'numeric', year: 'numeric' });
            },
            buildDayTaskList(dateKey) {
                const role = @json($role ?? session('role'));
                const events = this.calendarInstance?.getEvents?.() || [];
                return events
                    .filter((event) => this.formatDateKey(event.start) === dateKey)
                    .sort((a, b) => (a.start?.getTime?.() || 0) - (b.start?.getTime?.() || 0))
                    .map((event) => {
                        const raw = event.extendedProps?.rawData || {};
                        const classNames = Array.isArray(event.classNames) ? event.classNames : [];
                        const toneClass = classNames.includes('event-red')
                            ? 'is-red'
                            : classNames.includes('event-green')
                                ? 'is-green'
                                : 'is-blue';

                        return {
                            id: event.id,
                            title: event.title || raw.tasktype || 'Scheduled task',
                            display: raw.display || '-',
                            time: this.formatDayTaskTime(event),
                            facility: role === 'super' ? (raw.facility || '-') : null,
                            workgroup: raw.workgroup || '-',
                            workstation: raw.workstation || '-',
                            toneClass,
                        };
                    });
            },
            openDayTasks(dateKey, triggerEl = null) {
                const items = this.buildDayTaskList(dateKey);
                const dayCell = triggerEl?.closest?.('.fc-daygrid-day') || null;
                const row = dayCell?.closest?.('tr') || null;
                const tbody = row?.parentElement || null;
                const rows = tbody ? Array.from(tbody.children).filter((node) => node.tagName === 'TR') : [];
                const rowIndex = row ? rows.indexOf(row) + 1 : 0;
                window.dispatchEvent(new CustomEvent('scheduler-day-tasks', {
                    detail: {
                        label: this.formatDayModalLabel(dateKey),
                        items,
                        dateKey,
                        rowIndex,
                        triggerEl,
                    }
                }));
            },
            decorateCalendarDayEyes() {
                const shell = document.querySelector('.scheduler-calendar-shell');
                if (!shell) return;

                shell.querySelectorAll('.scheduler-day-eye-button').forEach((button) => button.remove());

                shell.querySelectorAll('.fc-daygrid-day[data-date]').forEach((dayCell) => {
                    const dateKey = dayCell.getAttribute('data-date') || '';
                    const items = this.buildDayTaskList(dateKey);
                    if (!items.length) {
                        return;
                    }

                    const frame = dayCell.querySelector('.fc-daygrid-day-frame');
                    if (!frame) {
                        return;
                    }

                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'scheduler-day-eye-button';
                    button.setAttribute('data-date-key', dateKey);
                    button.setAttribute('aria-label', `View all tasks for ${this.formatDayModalLabel(dateKey)}`);
                    button.innerHTML = '<i data-lucide="eye"></i>';
                    frame.appendChild(button);
                });

                if (!shell.dataset.dayEyeBound) {
                    shell.dataset.dayEyeBound = '1';
                    shell.addEventListener('click', (event) => {
                        const button = event.target.closest('.scheduler-day-eye-button');
                        if (!button) {
                            return;
                        }

                        event.preventDefault();
                        event.stopPropagation();
                        const dateKey = button.getAttribute('data-date-key') || '';
                        if (dateKey) {
                            this.openDayTasks(dateKey, button);
                        }
                    }, true);
                }

                window.lucide?.createIcons();
            },
            focusTodayCell() {
                const shell = document.querySelector('.scheduler-calendar-shell');
                const todayCell = shell?.querySelector('.fc-daygrid-day.fc-day-today');
                if (!todayCell) {
                    return;
                }

                todayCell.classList.remove('scheduler-day-focus-pulse');
                todayCell.offsetWidth;
                todayCell.classList.add('scheduler-day-focus-pulse');

                const scrollTarget = document.getElementById('desktop-scroll-area') || window;
                if (scrollTarget && typeof scrollTarget.scrollTo === 'function' && scrollTarget !== window) {
                    const scrollRect = scrollTarget.getBoundingClientRect();
                    const cellRect = todayCell.getBoundingClientRect();
                    const scale = Perfectlum.desktopUiScale();
                    const nextTop = scrollTarget.scrollTop + (cellRect.top - scrollRect.top) / scale - Math.max(32, (scrollRect.height / scale) * 0.18);
                    scrollTarget.scrollTo({ top: Math.max(0, nextTop), behavior: 'smooth' });
                } else {
                    todayCell.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
                }

                window.setTimeout(() => {
                    todayCell.classList.remove('scheduler-day-focus-pulse');
                }, 1400);
            },
            bindCalendarToolbarBehavior() {
                const shell = document.querySelector('.scheduler-calendar-shell');
                if (!shell) {
                    return;
                }

                shell.querySelectorAll('.fc-timeGridWeek-button, .fc-timeGridDay-button, .fc-dayGridMonth-button').forEach((button) => {
                    button.remove();
                });

                shell.querySelectorAll('.fc-daygrid-more-link').forEach((link) => {
                    link.setAttribute('aria-disabled', 'true');
                    link.setAttribute('tabindex', '-1');
                });

                const toolbar = shell.querySelector('.fc-header-toolbar');
                const todayButton = shell.querySelector('.fc-today-button, .fc-todayFocus-button');
                if (toolbar && todayButton) {
                    let rightChunk = toolbar.querySelector('.fc-toolbar-chunk:last-child');
                    if (!rightChunk) {
                        rightChunk = document.createElement('div');
                        rightChunk.className = 'fc-toolbar-chunk';
                        toolbar.appendChild(rightChunk);
                    }
                    rightChunk.appendChild(todayButton);

                    todayButton.disabled = false;
                    todayButton.removeAttribute('disabled');
                    todayButton.setAttribute('aria-disabled', 'false');
                    todayButton.classList.remove('fc-button-disabled');

                    if (todayButton.dataset.todayFocusBound !== '1') {
                        todayButton.dataset.todayFocusBound = '1';
                        todayButton.addEventListener('click', (event) => {
                            event.preventDefault();
                            event.stopPropagation();

                            this.calendarInstance?.today?.();
                            this.calendarInstance?.changeView?.('dayGridMonth');
                            this.calendarInstance?.updateSize?.();
                            this.calendarInstance?.refetchEvents?.();

                            window.setTimeout(() => this.focusTodayCell(), 90);
                            window.setTimeout(() => this.focusTodayCell(), 260);
                            window.setTimeout(() => this.focusTodayCell(), 520);
                        }, true);
                    }
                }
            },
            bindCalendarResizeBehavior() {
                const shell = document.querySelector('.scheduler-calendar-shell');
                const observedTarget = shell?.parentElement || shell;
                if (!shell || !observedTarget || typeof ResizeObserver === 'undefined') {
                    return;
                }

                if (this.calendarResizeObserver) {
                    this.calendarResizeObserver.disconnect();
                    this.calendarResizeObserver = null;
                }

                this.calendarResizeObserver = new ResizeObserver(() => {
                    if (this.calendarResizeTimer) {
                        window.clearTimeout(this.calendarResizeTimer);
                    }

                    this.calendarResizeTimer = window.setTimeout(() => {
                        this.calendarInstance?.updateSize?.();
                        this.calendarInstance?.render?.();
                        this.positionCalendarPopover();
                        this.bindCalendarToolbarBehavior();
                        this.decorateCalendarDayEyes();
                        window.__schedulerCalendarResizeTimer = null;
                    }, 120);
                    window.__schedulerCalendarResizeTimer = this.calendarResizeTimer;
                });

                this.calendarResizeObserver.observe(observedTarget);
                window.__schedulerCalendarResizeObserver = this.calendarResizeObserver;
                window.__schedulerCalendarResizeTimer = this.calendarResizeTimer;
            },
            bindCalendarMoreLinkBehavior() {
                const shell = document.querySelector('.scheduler-calendar-shell');
                if (!shell || shell.dataset.moreBindingReady === '1') {
                    return;
                }

                shell.dataset.moreBindingReady = '1';

                shell.addEventListener('click', (event) => {
                    const moreLink = event.target.closest('.fc-daygrid-more-link');
                    if (!moreLink) {
                        return;
                    }

                    const dayCell = moreLink.closest('.fc-daygrid-day');
                    const row = dayCell?.closest('tr');
                    const tbody = row?.parentElement;
                    const rows = tbody ? Array.from(tbody.children).filter((node) => node.tagName === 'TR') : [];
                    const rowIndex = row ? rows.indexOf(row) + 1 : 0;

                    this.lastMoreAnchor = {
                        shell,
                        dayCell,
                        rowIndex,
                    };

                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => this.positionCalendarPopover());
                    });
                }, true);

                this.calendarPopoverObserver = new MutationObserver(() => {
                    this.positionCalendarPopover();
                });
                this.calendarPopoverObserver.observe(shell, { childList: true, subtree: true });

                window.addEventListener('resize', () => this.positionCalendarPopover());
            },
            positionCalendarPopover() {
                const anchor = this.lastMoreAnchor;
                const popover = document.querySelector('.scheduler-calendar-shell .fc-popover');
                if (!anchor || !popover || !anchor.dayCell || !anchor.shell) {
                    return;
                }

                const shellRect = anchor.shell.getBoundingClientRect();
                const cellRect = anchor.dayCell.getBoundingClientRect();
                const popoverRect = popover.getBoundingClientRect();
                const scale = Perfectlum.desktopUiScale();
                const horizontalPadding = 8;
                const topOffset = 4;
                const bottomOffset = 4;
                const preferTop = anchor.rowIndex > 0 && anchor.rowIndex <= 2;

                let left = (cellRect.left - shellRect.left) / scale + horizontalPadding;
                left = Math.max(horizontalPadding, Math.min(left, (shellRect.width - popoverRect.width) / scale - horizontalPadding));

                popover.style.position = 'absolute';
                popover.style.left = `${left}px`;
                popover.style.right = 'auto';

                if (preferTop) {
                    let top = (cellRect.top - shellRect.top) / scale + topOffset;
                    top = Math.max(8, Math.min(top, (shellRect.height - popoverRect.height) / scale - 8));
                    popover.style.top = `${top}px`;
                    popover.style.bottom = 'auto';
                } else {
                    let bottom = (shellRect.bottom - cellRect.bottom) / scale + bottomOffset;
                    bottom = Math.max(8, Math.min(bottom, (shellRect.height - popoverRect.height) / scale - 8));
                    popover.style.top = 'auto';
                    popover.style.bottom = `${bottom}px`;
                }
            },
            async initCalendarIfNeeded() {
                if (this.calendarReady) {
                    this.$nextTick(() => {
                        requestAnimationFrame(() => {
                            this.calendarInstance?.updateSize?.();
                            this.calendarInstance?.refetchEvents?.();
                            this.positionCalendarPopover();
                            this.bindCalendarToolbarBehavior();
                            window.setTimeout(() => this.decorateCalendarDayEyes(), 120);
                        });
                    });
                    return;
                }
                this.calendarReady = true;
                const el = document.getElementById('scheduler-calendar');
                if (!el) return;

                this.calendarInstance = await window.Perfectlum.createSchedulerCalendar({
                    element: el,
                    eventsUrl: @json(url('/calendar/events').'?'.http_build_query(array_filter(['task_family'=>request('task_family','caltasks'),'display_id'=>request('display_id')]))),
                    onEventClick(event) {
                        window.dispatchEvent(new CustomEvent('scheduler-event', { detail: event }));
                    },
                    onTodayClick: () => {
                        requestAnimationFrame(() => {
                            requestAnimationFrame(() => this.focusTodayCell());
                        });
                    }
                });

                this.calendarInstance?.setOption?.('eventClassNames', (arg) => {
                    return arg.view?.type === 'dayGridMonth' ? ['scheduler-month-event'] : [];
                });
                this.calendarInstance?.setOption?.('eventContent', this.renderCalendarEventContent.bind(this));
                this.bindCalendarMoreLinkBehavior();
                this.bindCalendarToolbarBehavior();
                this.bindCalendarResizeBehavior();
                this.calendarInstance?.setOption?.('moreLinkClick', () => false);

                requestAnimationFrame(() => {
                    this.calendarInstance?.updateSize?.();
                    this.calendarInstance?.refetchEvents?.();
                    this.positionCalendarPopover();
                    this.bindCalendarToolbarBehavior();
                    window.setTimeout(() => this.decorateCalendarDayEyes(), 120);
                });
            }
        };
    }

    (function () {
        const text = @json($schedulerText);
        const schedulerPageParams = new URLSearchParams(window.location.search || '');
        const initialDueScope = schedulerPageParams.get('due_scope') === 'due' ? 'due' : 'all';
        const initialTaskType = String(schedulerPageParams.get('task_type') || '').trim().toLowerCase();
        const scheduleHierarchyState = {
            activeDropdown: null,
            facilitySearch: '',
            workgroupSearch: '',
            workstationSearch: '',
        };
        const canManageTasks = @json($canManageSchedulerDesktop && request('task_family','caltasks')!=='qatasks');
        const schedulerTableState = {
            disposed: false,
            page: 1,
            limit: 25,
            total: 0,
            loading: false,
        errorMessage: '',
            fetching: false,
            pendingRefresh: false,
            totalPending: true,
            fetchController: null,
            search: '',
            searchTimer: null,
            rows: [],
            sortKey: '',
            sortOrder: 'asc',
            autoRefreshTimer: null,
            autoRefreshIntervalVisibleMs: 15000,
            autoRefreshIntervalHiddenMs: 45000,
            autoRefreshTicks: 0,
            dueScope: initialDueScope,
            taskType: initialTaskType,
            taskSource: ['manual','policy'].includes(schedulerPageParams.get('task_source')) ? schedulerPageParams.get('task_source') : '',
            statusScope: ['active','completed','all'].includes(schedulerPageParams.get('status_scope')) ? schedulerPageParams.get('status_scope') : 'all',
            taskId: Number(schedulerPageParams.get('task_id')) || 0,
        };

        const schedulerTaskTypeFilterState = {
            open: false,
        };

        function ensureSchedulerDesktopMenuState() {
            const appRoot = document.querySelector('body[x-data]');
            const alpineData = window.Alpine?.$data ? window.Alpine.$data(appRoot) : appRoot?.__x?.$data;
            if (!alpineData) {
                return;
            }

            alpineData.activeMenu = 'Scheduler';
            alpineData.settingsExpanded = false;
        }

        function setScheduleSubmitDisabled(disabled) {
            document.querySelectorAll('#scheduler-create-form button[type="submit"]').forEach(button => {
                button.disabled = disabled;
            });
        }

        function updateScheduleSubmitState() {
            if (!document.getElementById('scheduler-create-form')) return;
            const facility = document.getElementById('schedule_facility_field')?.value || '';
            const workgroup = document.getElementById('schedule_workgroups_field')?.value || '';
            const workstation = document.getElementById('schedule_workstations_field')?.value || '';
            document.getElementById('schedule_displays_dropdown').disabled = !workstation;
            const field = document.getElementById('schedule-displays-options');
            let hasDisplay = false;
            if (field) {
                const regular = Array.from(field.querySelectorAll('input[name="displays[]"]:not([data-select-all="1"])'));
                const selected = regular.filter((item) => item.checked);
                const selectAll = field.querySelector('input[data-select-all="1"]');
                hasDisplay = selected.length > 0 || (selectAll && selectAll.checked && regular.length > 0);
            }
            setScheduleSubmitDisabled(!(facility && workgroup && workstation && hasDisplay));
        }

        function updateScheduleDisplaysLabel() {
            const field = document.getElementById('schedule-displays-options');
            const label = document.getElementById('schedule_displays_label');
            if (!field || !label) return;
            const selectAll = field.querySelector('input[data-select-all="1"]');
            const regularItems = Array.from(field.querySelectorAll('input[name="displays[]"]:not([data-select-all="1"])'));

            if (regularItems.length && selectAll) {
                const allChecked = regularItems.every((item) => item.checked);
                selectAll.checked = allChecked;
            }

            const selectedRegular = regularItems.filter((item) => item.checked);
            const workstation = document.getElementById('schedule_workstations_field')?.value || '';
            const eye = document.getElementById('schedule-displays-eye');
            const summary = document.getElementById('schedule-selected-summary');
            label.textContent = !workstation ? text.displays : !regularItems.length ? text.noDisplaysFound : !selectedRegular.length ? text.displays : selectedRegular.length === 1
                ? selectedRegular[0].dataset.label : `${selectedRegular.length} ${text.displays.toLowerCase()} ${text.selected}`;
            eye?.classList.toggle('hidden', selectedRegular.length < 2);
            if (summary) {
                summary.replaceChildren();
                selectedRegular.forEach((item) => {
                    const row = document.createElement('div');
                    row.textContent = item.dataset.label || text.display;
                    summary.appendChild(row);
                });
                summary.classList.toggle('hidden', selectedRegular.length < 2);
            }
            updateScheduleSubmitState();
        }

        function resetScheduleDisplays(message) {
            const field = document.getElementById('schedule-displays-options');
            const label = document.getElementById('schedule_displays_label');
            if (field) {
                field.innerHTML = `<div class="px-3 py-2 text-sm text-slate-500">${message}</div>`;
            }
            if (label) {
                label.textContent = message === text.selectWorkstationFirst ? text.displays : message;
            }
            document.getElementById('schedule-displays-eye')?.classList.add('hidden');
            document.getElementById('schedule-selected-summary')?.classList.add('hidden');
            updateScheduleSubmitState();
        }

        function parseScheduleSelectOptions(selectId) {
            const select = document.getElementById(selectId);
            if (!select) return [];
            return Array.from(select.options || []).map((option) => ({
                value: option.value,
                label: option.textContent.trim(),
            }));
        }

        function renderScheduleNativeOptions(selectId, optionsId, hintId, query, onPick, emptyText) {
            const options = parseScheduleSelectOptions(selectId).filter((item, index) => index > 0);
            const filtered = options.filter((item) => item.label.toLowerCase().includes((query || '').trim().toLowerCase()));
            const box = document.getElementById(optionsId);
            const hint = document.getElementById(hintId);
            if (hint) hint.textContent = filtered.length ? `${filtered.length} option${filtered.length === 1 ? '' : 's'}` : emptyText;
            if (!box) return;
            box.innerHTML = filtered.length
                ? filtered.map((item) => `<button type="button" data-value="${Perfectlum.escapeHtml(item.value)}" class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm text-slate-700 hover:bg-sky-50 hover:text-sky-700">${Perfectlum.escapeHtml(item.label)}</button>`).join('')
                : `<div class="rounded-xl bg-slate-50 px-3 py-3 text-sm text-slate-500">${emptyText}</div>`;
            box.querySelectorAll('button[data-value]').forEach((button) => {
                button.addEventListener('click', () => onPick(button.dataset.value));
            });
        }

        function refreshScheduleFacilityOptions() {
            renderScheduleNativeOptions(
                'schedule_facility_field',
                'schedule-facility-options',
                'schedule-facility-hint',
                scheduleHierarchyState.facilitySearch,
                (value) => {
                    const select = document.getElementById('schedule_facility_field');
                    select.value = value;
                    document.getElementById('schedule-facility-label').textContent = select.options[select.selectedIndex]?.textContent || text.pleaseSelect;
                    fetch_schedule_workgroups(select);
                    closeScheduleDropdowns();
                },
                text.noFacilitiesFound
            );
        }

        function refreshScheduleWorkgroupOptions() {
            renderScheduleNativeOptions(
                'schedule_workgroups_field',
                'schedule-workgroup-options',
                'schedule-workgroup-hint',
                scheduleHierarchyState.workgroupSearch,
                (value) => {
                    const select = document.getElementById('schedule_workgroups_field');
                    select.value = value;
                    document.getElementById('schedule-workgroup-label').textContent = select.options[select.selectedIndex]?.textContent || text.workgroup;
                    fetch_schedule_workstations(select);
                    closeScheduleDropdowns();
                },
                text.noWorkgroupsFound
            );
        }

        function refreshScheduleWorkstationOptions() {
            renderScheduleNativeOptions(
                'schedule_workstations_field',
                'schedule-workstation-options',
                'schedule-workstation-hint',
                scheduleHierarchyState.workstationSearch,
                (value) => {
                    const select = document.getElementById('schedule_workstations_field');
                    select.value = value;
                    document.getElementById('schedule-workstation-label').textContent = select.options[select.selectedIndex]?.textContent || text.workstation;
                    fetch_schedule_displays(select);
                    closeScheduleDropdowns();
                },
                text.noWorkstationsFound
            );
        }

        window.fetch_schedule_workgroups = function (th) {
            const formData = new FormData();
            formData.append('_token', @json(csrf_token()));
            formData.append('id', th.value || '');

            return fetch(@json(url('fetch-groups2')), {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
                .then((res) => res.json())
                .then((data) => {
                    if (!data.success) return;
                    const workgroups = document.getElementById('schedule_workgroups_field');
                    const workstations = document.getElementById('schedule_workstations_field');
                    if (workgroups) workgroups.innerHTML = data.content;
                    if (workstations) workstations.innerHTML = `<option value="">${text.selectWorkgroupFirst}</option>`;
                    document.getElementById('schedule-workgroup-label').textContent = text.workgroup;
                    document.getElementById('schedule-workstation-label').textContent = text.selectWorkgroupFirst;
                    scheduleHierarchyState.workgroupSearch = '';
                    scheduleHierarchyState.workstationSearch = '';
                    const workgroupSearch = document.getElementById('schedule-workgroup-search');
                    const workstationSearch = document.getElementById('schedule-workstation-search');
                    if (workgroupSearch) workgroupSearch.value = '';
                    if (workstationSearch) workstationSearch.value = '';
                    resetScheduleDisplays(text.selectWorkstationFirst);
                    refreshScheduleWorkgroupOptions();
                    updateScheduleSubmitState();
                });
        };

        window.fetch_schedule_workstations = function (th) {
            const formData = new FormData();
            formData.append('_token', @json(csrf_token()));
            formData.append('id', th.value || '');

            return fetch(@json(url('fetch-workstations2')), {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
                .then((res) => res.json())
                .then((data) => {
                    if (!data.success) return;
                    const workstations = document.getElementById('schedule_workstations_field');
                    if (workstations) workstations.innerHTML = data.content;
                    document.getElementById('schedule-workstation-label').textContent = text.workstation;
                    scheduleHierarchyState.workstationSearch = '';
                    const workstationSearch = document.getElementById('schedule-workstation-search');
                    if (workstationSearch) workstationSearch.value = '';
                    resetScheduleDisplays(text.selectWorkstationFirst);
                    refreshScheduleWorkstationOptions();
                    updateScheduleSubmitState();
                });
        };

        window.fetch_schedule_displays = function (th) {
            const formData = new FormData();
            formData.append('_token', @json(csrf_token()));
            formData.append('id', th.value || '');

            return fetch(@json(url('fetch-displays-checklist2')), {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
                .then((res) => res.json())
                .then((data) => {
                    if (!data.success) return;

                    const field = document.getElementById('schedule-displays-options');
                    if (!field) return;

                    let content = data.content || '';
                    if (!content.trim()) {
                        resetScheduleDisplays(text.noDisplaysFound);
                        return;
                    }

                    content = content
                        .replace(/form-check-input flex-shrink-0/g, 'h-4 w-4 rounded border-slate-300 text-sky-500 focus:ring-sky-500/30 cursor-pointer')
                        .replace(/form-check-label flex-grow-1/g, 'ml-3 flex-1 cursor-pointer select-none text-sm text-slate-700')
                        .replace(/form-check mb-0 py-1 px-4/g, 'flex items-center rounded-xl px-3 py-2 hover:bg-slate-50 transition border-b border-slate-100 last:border-0');

                    field.innerHTML = content;

                    const inputs = field.querySelectorAll('input[name="displays[]"], input[name="displays2[]"]');
                    inputs.forEach((input, index) => {
                        if (!input.hasAttribute('value')) {
                            input.dataset.selectAll = '1';
                            input.removeAttribute('name');
                        } else {
                            input.name = 'displays[]';
                            const labelEl = input.parentElement?.querySelector('label');
                            input.dataset.label = (labelEl?.textContent || text.display).trim();
                        }

                        input.addEventListener('change', function () {
                            if (this.dataset.selectAll === '1') {
                                const checked = this.checked;
                                field.querySelectorAll('input[name="displays[]"]:not([data-select-all="1"])').forEach((item) => {
                                    item.checked = checked;
                                });
                            }
                            updateScheduleDisplaysLabel();
                        });
                    });

                    updateScheduleDisplaysLabel();
                    updateScheduleSubmitState();
                });
        };

        function filterScheduleDisplays() {
            const query = (document.getElementById('schedule-displays-search')?.value || '').trim().toLowerCase();
            document.querySelectorAll('#schedule-displays-options > div').forEach((row) => {
                row.style.display = !query || row.textContent.toLowerCase().includes(query) ? '' : 'none';
            });
        }

        function toggleScheduleDropdown(type) {
            const panels = {
                facility: document.getElementById('schedule-facility-panel'),
                workgroup: document.getElementById('schedule-workgroup-panel'),
                workstation: document.getElementById('schedule-workstation-panel'),
                displays: document.getElementById('schedule_displays_field'),
            };
            scheduleHierarchyState.activeDropdown = scheduleHierarchyState.activeDropdown === type ? null : type;
            const createShell = document.getElementById('scheduler-create-shell');
            Object.entries(panels).forEach(([key, panel]) => {
                if (!panel) return;
                const shouldHide = scheduleHierarchyState.activeDropdown !== key;
                panel.classList.toggle('hidden', shouldHide);
                if (key === 'displays') {
                    panel.style.display = shouldHide ? 'none' : '';
                }
            });
            createShell?.classList.toggle('is-overlay-active', scheduleHierarchyState.activeDropdown !== null);
            if (scheduleHierarchyState.activeDropdown !== null) {
                closeSchedulerTaskTypeDropdown();
            }
        }

        function closeScheduleDropdowns() {
            scheduleHierarchyState.activeDropdown = null;
            ['schedule-facility-panel', 'schedule-workgroup-panel', 'schedule-workstation-panel', 'schedule_displays_field'].forEach((id) => {
                const node = document.getElementById(id);
                node?.classList.add('hidden');
                if (id === 'schedule_displays_field' && node) {
                    node.style.display = 'none';
                }
            });
            if (!schedulerTaskTypeFilterState.open) {
                document.getElementById('scheduler-create-shell')?.classList.remove('is-overlay-active');
            }
        }

        window.openScheduleHierarchyDropdown = function (type) {
            if (type === 'facility') {
                refreshScheduleFacilityOptions();
            } else if (type === 'workgroup') {
                refreshScheduleWorkgroupOptions();
            } else if (type === 'workstation') {
                refreshScheduleWorkstationOptions();
            }
            toggleScheduleDropdown(type);
        };

        function renderSchedulerTaskActions(row) {
            if (!canManageTasks) {
                return `<div class="scheduler-cell-action"><span class="text-xs text-slate-400">${Perfectlum.escapeHtml(text.noActions)}</span></div>`;
            }

            if(row.source?.key==='policy')return `<div class="scheduler-cell-action"><a class="sync-text-link" href="${Perfectlum.escapeHtml(row.source.policyUrl)}">View policy</a></div>`;
            if(String(row.type)==='qa_task')return `<div class="scheduler-cell-action"><span class="sync-help">PC client</span></div>`;
            return `
                <div class="scheduler-cell-action">
                    <button type="button"
                        data-scheduler-task-toggle="${row.id}" aria-label="Actions for ${Perfectlum.escapeHtml(row.taskName || 'task')}"
                        data-scheduler-task-record-type="${Perfectlum.escapeHtml(String(row.type || ''))}"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700">
                        <i data-lucide="more-vertical" class="h-4 w-4"></i>
                    </button>
                </div>
            `;
        }

        function openSchedulerHierarchy(type, id) {
            const numericId = Number(id) || 0;
            if (!numericId) return;
            window.dispatchEvent(new CustomEvent('open-hierarchy', {
                detail: { type, id: numericId }
            }));
        }

        async function deleteSchedulerTask(id) {
            const formData = new FormData();
            formData.append('_token', @json(csrf_token()));
            formData.append('id', id);

            try {
                const payload = await Perfectlum.postForm(@json(url('delete-task')), formData);
                if (!payload.success) {
                    notify('failed', payload.msg || text.failedToDeleteTask);
                    return;
                }

                notify('success', payload.msg || text.taskDeletedSuccessfully);
                reloadSchedulerGrid();
            } catch (error) {
                notify('failed', text.failedToDeleteTask);
            }
        }

        let schedulerMenuUntether = null;
        let schedulerMenuButton = null;

        function ensureSchedulerFloatingMenu() {
            let menu = document.getElementById('scheduler-floating-action-menu');
            if (menu) {
                return menu;
            }

            menu = document.createElement('div');
            menu.id = 'scheduler-floating-action-menu';
            menu.className = 'scheduler-floating-menu hidden';
            menu.innerHTML = `
                <button type="button" data-scheduler-task-details-action class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="info" class="h-4 w-4 text-sky-500"></i>
                    ${Perfectlum.escapeHtml(@json(__('View details')))}
                </button>
                <button type="button" data-scheduler-task-edit-action class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="calendar-clock" class="h-4 w-4 text-sky-500"></i>
                    ${Perfectlum.escapeHtml(text.scheduleTask)}
                </button>
                <button type="button" data-scheduler-task-delete-action class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    ${Perfectlum.escapeHtml(text.deleteTask)}
                </button>
            `;

            document.body.appendChild(menu);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            return menu;
        }

        function closeSchedulerTaskMenus() {
            schedulerMenuUntether?.();
            schedulerMenuUntether = null;
            window.Perfectlum?.setActionMenuButtonActive?.(schedulerMenuButton, false);
            schedulerMenuButton = null;
            const menu = document.getElementById('scheduler-floating-action-menu');
            if (menu) {
                menu.classList.add('hidden');
                delete menu.dataset.taskId;
            }
        }

        function openSchedulerTaskMenu(trigger, taskId) {
            schedulerMenuUntether?.();
            Perfectlum.setActionMenuButtonActive(schedulerMenuButton, false);
            schedulerMenuButton = trigger;
            Perfectlum.setActionMenuButtonActive(schedulerMenuButton, true);
            const menu = ensureSchedulerFloatingMenu();
            const recordType = String(trigger.getAttribute('data-scheduler-task-record-type') || '');
            const isQaTask = recordType === 'qa_task';
            menu.dataset.taskId = String(taskId);
            menu.dataset.recordType = recordType;
            menu.classList.remove('hidden');
            schedulerMenuUntether = Perfectlum.tetherFixedPopover(trigger, menu, { placement: 'left-start', onAnchorHidden: closeSchedulerTaskMenus });
            menu.querySelectorAll('button').forEach((button) => {
                button.disabled = isQaTask;
            });
        }

        function reloadSchedulerGrid() {
            schedulerTableState.autoRefreshTicks = 0;
            loadSchedulerTasks();
            queueSchedulerAutoRefresh();
        }

        function schedulerTasksUrl(options = {}) {
            const withoutTotal = Boolean(options.withoutTotal);
            const url = new URL('/api/tasks', window.location.origin);
            url.searchParams.set('exclude_calibration', '0');
            url.searchParams.set('task_family', @json(request('task_family','caltasks')));
            url.searchParams.set('status_scope', schedulerTableState.statusScope);
            if(schedulerTableState.taskSource)url.searchParams.set('task_source',schedulerTableState.taskSource);
            if(schedulerTableState.taskId)url.searchParams.set('task_id',String(schedulerTableState.taskId));
            if (schedulerTableState.sortKey) {
                url.searchParams.set('sort', schedulerTableState.sortKey);
                url.searchParams.set('order', schedulerTableState.sortOrder);
            } else {
                url.searchParams.set('sort_mode', 'due');
            }
            @if($selectedDisplayId)
            url.searchParams.set('display_id', '{{ $selectedDisplayId }}');
            @endif
            url.searchParams.set('page', String(schedulerTableState.page));
            url.searchParams.set('limit', String(schedulerTableState.limit));
            if (schedulerTableState.search) {
                url.searchParams.set('search', schedulerTableState.search);
            }
            if (schedulerTableState.dueScope && schedulerTableState.dueScope !== 'all') {
                url.searchParams.set('due_scope', schedulerTableState.dueScope);
            }
            if (schedulerTableState.taskType) {
                url.searchParams.set('task_type', schedulerTableState.taskType);
            }
            if (withoutTotal) {
                url.searchParams.set('without_total', '1');
            }
            return `${url.pathname}${url.search}`;
        }

        function schedulerExportUrl(exportType) {
            const url = new URL('/reports/all-tasks', window.location.origin);
            url.searchParams.set('export_type', exportType);
            url.searchParams.set('exclude_calibration', '0');
            url.searchParams.set('task_family', @json(request('task_family','caltasks')));
            url.searchParams.set('status_scope', schedulerTableState.statusScope);
            if(schedulerTableState.taskSource)url.searchParams.set('task_source',schedulerTableState.taskSource);
            if(schedulerTableState.taskId)url.searchParams.set('task_id',String(schedulerTableState.taskId));
            if (schedulerTableState.sortKey) {
                url.searchParams.set('sort', schedulerTableState.sortKey);
                url.searchParams.set('order', schedulerTableState.sortOrder);
            } else {
                url.searchParams.set('sort_mode', 'due');
            }
            @if($selectedDisplayId)
            url.searchParams.set('display_id', '{{ $selectedDisplayId }}');
            @endif
            if (schedulerTableState.search) {
                url.searchParams.set('search', schedulerTableState.search);
            }
            if (schedulerTableState.dueScope && schedulerTableState.dueScope !== 'all') {
                url.searchParams.set('due_scope', schedulerTableState.dueScope);
            }
            if (schedulerTableState.taskType) {
                url.searchParams.set('task_type', schedulerTableState.taskType);
            }
            return `${url.pathname}${url.search}`;
        }

        function updateSchedulerExportUrls() {
            const exportDropdown = document.getElementById('scheduler-export-dropdown');
            const exportExcel = exportDropdown?.querySelector('[data-export-kind="excel"]');
            const exportPdf = exportDropdown?.querySelector('[data-export-kind="pdf"]');

            if (exportExcel) {
                exportExcel.href = schedulerExportUrl('excel');
            }

            if (exportPdf) {
                exportPdf.href = schedulerExportUrl('pdf');
            }
        }

        function updateSchedulerScopeButtons() {
            document.querySelectorAll('[data-scheduler-scope]').forEach((button) => {
                const scope = String(button.getAttribute('data-scheduler-scope') || 'all');
                const active = scope === schedulerTableState.dueScope;
                button.className = 'scheduler-table-scope-button';
                if (active) {
                    if (scope === 'due') {
                        button.classList.add('bg-rose-50', 'text-rose-700', 'shadow-[inset_0_0_0_1px_rgba(244,63,94,0.22)]');
                    } else {
                        button.classList.add('bg-sky-50', 'text-sky-700', 'shadow-[inset_0_0_0_1px_rgba(14,165,233,0.18)]');
                    }
                    return;
                }
                button.classList.add('text-slate-600', 'hover:bg-slate-50', 'hover:text-slate-900');
            });
        }

        function closeSchedulerTaskTypeDropdown() {
            schedulerTaskTypeFilterState.open = false;
            const panel = document.getElementById('scheduler-task-type-panel');
            panel?.classList.add('hidden');
            if (scheduleHierarchyState.activeDropdown === null) {
                panel?.closest('.scheduler-create-shell, .scheduler-jobs-shell')?.classList.remove('is-overlay-active');
            }
        }

        function renderSchedulerTaskTypeOptions() {
            const select = document.getElementById('scheduler-table-task-type');
            const label = document.getElementById('scheduler-task-type-label');
            const optionsBox = document.getElementById('scheduler-task-type-options');
            if (!select || !label || !optionsBox) {
                return;
            }

            const options = Array.from(select.options || []);
            const selectedValue = String(schedulerTableState.taskType || '');
            const selectedOption = options.find((option) => String(option.value || '') === selectedValue) || options[0];
            label.textContent = selectedOption?.textContent?.trim() || '{{ __('All task types') }}';

            optionsBox.innerHTML = options.map((option) => {
                const value = String(option.value || '');
                const text = String(option.textContent || '').trim();
                const active = value === selectedValue;
                return `
                    <button type="button" data-scheduler-task-type-option="${Perfectlum.escapeHtml(value)}" class="scheduler-table-filter-option${active ? ' is-active' : ''}">
                        <span>${Perfectlum.escapeHtml(text)}</span>
                    </button>
                `;
            }).join('');

            optionsBox.querySelectorAll('[data-scheduler-task-type-option]').forEach((button) => {
                button.addEventListener('click', () => {
                    const value = String(button.getAttribute('data-scheduler-task-type-option') || '').trim().toLowerCase();
                    if (select) {
                        select.value = value;
                    }
                    schedulerTableState.taskType = value;
                    schedulerTableState.page = 1;
                    schedulerTableState.autoRefreshTicks = 0;
                    renderSchedulerTaskTypeOptions();
                    closeSchedulerTaskTypeDropdown();
                    updateSchedulerExportUrls();
                    loadSchedulerTasks();
                    queueSchedulerAutoRefresh();
                });
            });
        }

        function toggleSchedulerTaskTypeDropdown(forceOpen = null) {
            const panel = document.getElementById('scheduler-task-type-panel');
            if (!panel) {
                return;
            }
            const nextOpen = forceOpen === null ? !schedulerTaskTypeFilterState.open : Boolean(forceOpen);
            schedulerTaskTypeFilterState.open = nextOpen;
            panel.classList.toggle('hidden', !nextOpen);
            panel.closest('.scheduler-create-shell, .scheduler-jobs-shell')?.classList.toggle('is-overlay-active', nextOpen);
            if (nextOpen) {
                renderSchedulerTaskTypeOptions();
            }
        }
        function renderSchedulerMetaButton(type, id, label, badge) {
            const safeLabel = String(label || '').trim();
            const numericId = Number(id) || 0;
            if (!numericId || !safeLabel || safeLabel === '-') {
                return '';
            }

            return `
                <button type="button" data-scheduler-open="${Perfectlum.escapeHtml(type)}" data-scheduler-id="${numericId}" class="scheduler-display-meta-button">
                    <span class="scheduler-display-meta-badge">${Perfectlum.escapeHtml(badge)}</span>
                    <span class="scheduler-display-meta-label">${Perfectlum.escapeHtml(safeLabel)}</span>
                </button>
            `;
        }

        function renderSchedulerDisplayCell(row) {
            const facility = renderSchedulerMetaButton('facility', row.facId, row.facName, 'F');
            const workgroup = renderSchedulerMetaButton('workgroup', row.wgId, row.wgName, 'WG');
            const workstation = renderSchedulerMetaButton('workstation', row.wsId, row.wsName, 'WS');
            const meta = [facility, workgroup, workstation]
                .filter(Boolean)
                .join('<span class="scheduler-display-separator">•</span>');

            return `
                <div class="scheduler-display-cell">
                    <a href="{{ url('displays') }}/${Number(row.displayId)}" title="${Perfectlum.escapeHtml(row.displayName || '-')}" class="scheduler-display-title text-left transition hover:text-sky-600 hover:underline">${Perfectlum.displayIdentity(row.displayName)}</a>
                    <div class="scheduler-display-meta">${meta}</div>
                </div>
            `;
        }

        function renderSchedulerDateTimeCell(value, dateClass = 'text-xs text-slate-600', timeClass = 'type-data-secondary') {
            const raw = String(value || '').trim();
            if (!raw || raw === '-' || raw === 'Not recorded') {
                return `<div class="type-data-date flex flex-col items-center text-center"><span class="${Perfectlum.escapeHtml(dateClass)}">${Perfectlum.escapeHtml(raw || '-')}</span></div>`;
            }

            const normalized = raw.replace(/\s+/g, ' ').trim();
            const parts = normalized.split(' ');
            let datePart = normalized;
            let timePart = '';

            if (parts.length >= 4) {
                datePart = parts.slice(0, 3).join(' ');
                timePart = parts.slice(3).join(' ');
            } else if (parts.length === 2 && /^\d{1,2}:\d{2}(:\d{2})?$/.test(parts[1])) {
                datePart = parts[0];
                timePart = parts[1];
            }

            return `
                <div class="type-data-date flex flex-col items-center text-center">
                    <span class="${Perfectlum.escapeHtml(dateClass)}">${Perfectlum.escapeHtml(datePart)}</span>
                    ${timePart ? `<span class="${Perfectlum.escapeHtml(timeClass)}">${Perfectlum.escapeHtml(timePart)}</span>` : ''}
                </div>
            `;
        }

        function getSchedulerTaskPillClass(scheduleName) {
            const key = String(scheduleName || '').trim().toLowerCase();

            switch (key) {
                case 'start-up':
                case 'startup':
                    return 'scheduler-task-pill--startup';
                case 'once':
                    return 'scheduler-task-pill--once';
                case 'daily':
                    return 'scheduler-task-pill--daily';
                case 'weekly':
                    return 'scheduler-task-pill--weekly';
                case 'monthly':
                    return 'scheduler-task-pill--monthly';
                case 'quarterly':
                    return 'scheduler-task-pill--quarterly';
                case 'semiannually':
                case 'semi-annual':
                case 'semiannual':
                    return 'scheduler-task-pill--semiannually';
                case 'annually':
                case 'annual':
                    return 'scheduler-task-pill--annually';
                default:
                    return '';
            }
        }

        function renderSchedulerQaBadge() {
            return `
                <span class="scheduler-task-kind-pill scheduler-task-kind-pill--qa" aria-label="QA Task">
                    <span class="scheduler-task-kind-icon" aria-hidden="true">
                        <span class="scheduler-task-kind-label">QA</span>
                    </span>
                </span>
            `;
        }

        function sanitizeSchedulerTaskName(name, scheduleName) {
            const taskName = String(name || '').trim();
            const schedule = String(scheduleName || '').trim();
            if (!taskName || !schedule) return taskName;

            const escaped = schedule.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const cleaned = taskName
                .replace(new RegExp(`\\s+${escaped}(?=\\s*(?:\\([^)]*\\))?\\s*$)`, 'i'), '')
                .replace(/\s{2,}/g, ' ')
                .trim();

            return cleaned || taskName;
        }

        function renderSchedulerRows() {
            const body = document.getElementById('scheduler-tasks-body');
            if (!body) return;

            if (schedulerTableState.loading) {
                body.innerHTML = `<tr><td colspan="6" class="scheduler-empty"><div data-pl-skeleton="table" role="status" aria-label="Loading...">Loading...</div></td></tr>`;
                return;
            }

            if (schedulerTableState.errorMessage) {
                body.innerHTML = `<tr><td colspan="6" class="scheduler-empty">${Perfectlum.tableMessage('Unable to load records', schedulerTableState.errorMessage, { retry: true, error: true })}</td></tr>`;
                return;
            }

            if (!schedulerTableState.rows.length) {
                body.innerHTML = `<tr><td colspan="6" class="scheduler-empty">${Perfectlum.tableMessage('No matching tasks', 'Adjust the search or filters to see other records.')}</td></tr>`;
                return;
            }

            body.innerHTML = schedulerTableState.rows.map((row) => {
                const isQaTask = String(row.type || '') === 'qa_task';
                const dueCls = { danger: 'text-red-600 font-semibold', warning: 'text-amber-700 font-semibold' }[row.dueColor] || 'text-slate-700 font-medium';
                const taskTitleCls = row.isOverdue ? 'is-overdue' : '';
                const cleanTaskName = sanitizeSchedulerTaskName(row.taskName || '-', row.scheduleName || '-');
                const taskPillCls = getSchedulerTaskPillClass(row.scheduleName);

                const taskMeta = `<span class="scheduler-task-pill ${taskPillCls}">${Perfectlum.escapeHtml(row.scheduleName || '-')}</span>`;
                const syncStates = window.TaskInformation?.renderStates(row.information) || '';

                return `
                    <tr class="${isQaTask ? 'scheduler-row--qa' : ''}">
                        <td>
                            <div class="scheduler-task-cell">
                                <div class="scheduler-task-title-row">
                                    <button type="button" class="scheduler-task-title sync-task-link ${taskTitleCls}" aria-haspopup="dialog" data-task-information="${Number(row.id)}" data-task-kind="${isQaTask ? 'qa_task' : 'task'}" aria-label="View task information: ${Perfectlum.escapeHtml(cleanTaskName)}">${Perfectlum.escapeHtml(cleanTaskName || '-')}</button>
                                    ${isQaTask ? renderSchedulerQaBadge() : ''}
                                </div>
                                <div class="scheduler-task-meta">${taskMeta}${syncStates}</div>
                            </div>
                        </td>
                        <td>${renderSchedulerDisplayCell(row)}</td>
                        <td><span class="scheduler-source-badge" data-source="${Perfectlum.escapeHtml(row.source?.key || 'manual')}" title="${Perfectlum.escapeHtml(row.source?.note || '')}">${Perfectlum.escapeHtml(row.source?.label || 'Origin not recorded')}</span>${row.source?.name ? `<span class="scheduler-source-copy">${Perfectlum.escapeHtml(row.source.name)} · r${Number(row.source.version) || 0}${row.source.historical ? ' · retained' : ''}</span>` : (row.source?.key === 'manual' ? '<span class="scheduler-source-copy">Manual</span>' : '')}</td>
                        <td>${window.TaskInformation.renderExecution(row)}</td>
                        <td>${row.information?.current?.key === 'due' ? '<span class="sync-help">Due since</span>' : ''}${renderSchedulerDateTimeCell(row.dueAt || '-', `text-xs ${dueCls}`)}<span class="sync-help">${Perfectlum.escapeHtml(row.information?.timezone || '')}</span></td>
                        <td>${renderSchedulerTaskActions(row)}</td>
                    </tr>
                `;
            }).join('');

            window.lucide?.createIcons();
        }

        function renderSchedulerPager() {
            const totalPages = Math.max(1, Math.ceil(schedulerTableState.total / schedulerTableState.limit));
            const currentPage = Math.min(schedulerTableState.page, totalPages);
            const from = schedulerTableState.total === 0 ? 0 : ((currentPage - 1) * schedulerTableState.limit) + 1;
            const to = Math.min(schedulerTableState.total, currentPage * schedulerTableState.limit);

            const meta = document.getElementById('scheduler-table-meta');
            const summary = document.getElementById('scheduler-table-summary');
            const label = document.getElementById('scheduler-page-label');
            const prev = document.getElementById('scheduler-page-prev');
            const next = document.getElementById('scheduler-page-next');

            if (meta) {
                meta.textContent = schedulerTableState.errorMessage ? 'Unable to load' : schedulerTableState.loading ? 'Loading tasks…' : schedulerTableState.totalPending ? 'Counting tasks…' : `${schedulerTableState.total} results`;
                meta.setAttribute('role', 'status');
                meta.setAttribute('aria-live', 'polite');
                meta.setAttribute('aria-busy', String(schedulerTableState.loading || schedulerTableState.totalPending));
            }
            if (summary) summary.textContent = schedulerTableState.errorMessage ? 'Records unavailable' : (schedulerTableState.loading || schedulerTableState.totalPending) ? 'Loading page…' : `Showing ${from}-${to} of ${schedulerTableState.total} results`;
            if (label) label.textContent = `Page ${currentPage} / ${totalPages}`;
            if (prev) prev.disabled = schedulerTableState.loading || schedulerTableState.fetching || schedulerTableState.totalPending || Boolean(schedulerTableState.errorMessage) || currentPage <= 1;
            if (next) next.disabled = schedulerTableState.loading || schedulerTableState.fetching || schedulerTableState.totalPending || Boolean(schedulerTableState.errorMessage) || currentPage >= totalPages;
        }

        function updateSchedulerSortIndicators() {
            document.querySelectorAll('[data-scheduler-sort]').forEach((button) => {
                const key = button.getAttribute('data-scheduler-sort');
                button.classList.toggle('is-active', key === schedulerTableState.sortKey);
            });
            document.querySelectorAll('[data-scheduler-sort-indicator]').forEach((node) => {
                const key = node.getAttribute('data-scheduler-sort-indicator');
                if (key === schedulerTableState.sortKey) {
                    node.textContent = schedulerTableState.sortOrder === 'asc' ? String.fromCharCode(8593) : String.fromCharCode(8595);
                } else {
                    node.textContent = String.fromCharCode(8597);
                }
            });
        }

        function queueSchedulerAutoRefresh() {
            if (schedulerTableState.disposed) return;
            if (window.RemoteRefresh) {
                clearTimeout(schedulerTableState.autoRefreshTimer);
                schedulerTableState.autoRefreshTimer = null;
                window.RemoteRefresh.register('scheduler-tasks-body', {root:'#scheduler-tasks-body', clock:true, blocked:()=>schedulerTableState.fetching, refresh:()=>loadSchedulerTasks({silent:true})});
                return;
            }
            if (schedulerTableState.autoRefreshTimer) {
                clearTimeout(schedulerTableState.autoRefreshTimer);
                schedulerTableState.autoRefreshTimer = null;
            }
            const interval = document.visibilityState === 'visible'
                ? schedulerTableState.autoRefreshIntervalVisibleMs
                : schedulerTableState.autoRefreshIntervalHiddenMs;

            schedulerTableState.autoRefreshTimer = window.setTimeout(async () => {
                if (!document.body?.contains(document.getElementById('scheduler-tasks-body'))) return;
                const shouldIncludeTotal = schedulerTableState.autoRefreshTicks % 4 === 0;
                schedulerTableState.autoRefreshTicks += 1;
                await loadSchedulerTasks({
                    withoutTotal: !shouldIncludeTotal,
                    silent: true,
                }).catch(() => {});
                queueSchedulerAutoRefresh();
            }, interval);
        }

        window.schedulerPageCleanup = function () {
            schedulerTableState.disposed = true;
            // The calendar moves its panels outside the replaceable SPA content.
            document.querySelectorAll('body > [x-data="schedulerCalendarEventModal()"], body > [x-data="schedulerCalendarDayModal()"]').forEach(panel => {
                window.Alpine?.destroyTree(panel);
                panel.remove();
            });
            if (schedulerTableState.autoRefreshTimer) {
                clearTimeout(schedulerTableState.autoRefreshTimer);
                schedulerTableState.autoRefreshTimer = null;
            }
            if (schedulerTableState.searchTimer) {
                clearTimeout(schedulerTableState.searchTimer);
                schedulerTableState.searchTimer = null;
            }
            schedulerTableState.fetching = false;
            schedulerTableState.loading = false;
            if (schedulerTableState.fetchController) {
                schedulerTableState.fetchController.abort();
                schedulerTableState.fetchController = null;
            }

            if (window.__schedulerOutsideClickHandler) {
                document.removeEventListener('click', window.__schedulerOutsideClickHandler);
                window.__schedulerOutsideClickHandler = null;
            }
            if (window.__schedulerVisibilityHandler) {
                document.removeEventListener('visibilitychange', window.__schedulerVisibilityHandler);
                window.__schedulerVisibilityHandler = null;
            }
            if (window.__schedulerFocusHandler) {
                window.removeEventListener('focus', window.__schedulerFocusHandler);
                window.__schedulerFocusHandler = null;
            }
            if (window.__schedulerBeforeUnloadHandler) {
                window.removeEventListener('beforeunload', window.__schedulerBeforeUnloadHandler);
                window.__schedulerBeforeUnloadHandler = null;
            }
            if (window.__schedulerTaskSavedHandler) {
                window.removeEventListener('task-saved', window.__schedulerTaskSavedHandler);
                window.__schedulerTaskSavedHandler = null;
            }
            if (window.__schedulerDocumentClickHandler) {
                document.removeEventListener('click', window.__schedulerDocumentClickHandler);
                window.__schedulerDocumentClickHandler = null;
            }
            if (window.__schedulerResizeHandler) {
                window.removeEventListener('resize', window.__schedulerResizeHandler);
                window.__schedulerResizeHandler = null;
            }
            if (window.__schedulerCalendarResizeObserver) {
                window.__schedulerCalendarResizeObserver.disconnect();
                window.__schedulerCalendarResizeObserver = null;
            }
            if (window.__schedulerCalendarResizeTimer) {
                clearTimeout(window.__schedulerCalendarResizeTimer);
                window.__schedulerCalendarResizeTimer = null;
            }
            if (window.__schedulerScrollHandler) {
                document.getElementById('desktop-scroll-area')?.removeEventListener('scroll', window.__schedulerScrollHandler);
                window.__schedulerScrollHandler = null;
            }
        };

        async function loadSchedulerTasks(options = {}) {
            if (schedulerTableState.disposed) return false;
            const withoutTotal = Boolean(options.withoutTotal);
            const silent = Boolean(options.silent);
            if (schedulerTableState.fetching) {
                if (!silent) schedulerTableState.pendingRefresh = true;
                return;
            }

            schedulerTableState.fetching = true;
            schedulerTableState.fetchController = new AbortController();
            if (!silent) {
                schedulerTableState.loading = true;
                schedulerTableState.errorMessage = '';
                schedulerTableState.totalPending = withoutTotal;
                renderSchedulerPager();
                renderSchedulerRows();
            }

            schedulerTableState.errorMessage = '';
            try {
                const tableWorkspaceUrl = schedulerTasksUrl({ withoutTotal });
                const payload = await Perfectlum.request(tableWorkspaceUrl, {
                    signal: schedulerTableState.fetchController.signal,
                });
                if (schedulerTableState.disposed) return false;
                schedulerTableState.rows = Array.isArray(payload?.data) ? payload.data : [];
                if (typeof payload?.total === 'number' && Number.isFinite(payload.total)) {
                    schedulerTableState.total = Number(payload.total);
                    schedulerTableState.totalPending = false;
                } else if (!withoutTotal) {
                    schedulerTableState.total = Number(schedulerTableState.rows.length || 0);
                    schedulerTableState.totalPending = false;
                }

                window.TableWorkspace?.record('scheduler', tableWorkspaceUrl, {...payload, total:schedulerTableState.totalPending ? (schedulerTableState.rows.length ? undefined : 0) : schedulerTableState.total});
                const totalPages = Math.max(1, Math.ceil(schedulerTableState.total / schedulerTableState.limit));
                if (!schedulerTableState.totalPending && schedulerTableState.page > totalPages) {
                    schedulerTableState.page = totalPages;
                    schedulerTableState.pendingRefresh = true;
                    return;
                }
            } catch (error) {
                if (schedulerTableState.disposed || error?.name === 'AbortError') return false;
                if (silent) throw error;
                schedulerTableState.rows = [];
                schedulerTableState.total = 0;
                schedulerTableState.errorMessage = error.message || 'Check your connection and try again.';
            } finally {
                schedulerTableState.fetchController = null;
                schedulerTableState.fetching = false;
                schedulerTableState.loading = false;
                if (!schedulerTableState.disposed) {
                    renderSchedulerRows();
                    renderSchedulerPager();
                    if (schedulerTableState.pendingRefresh) {
                        schedulerTableState.pendingRefresh = false;
                        loadSchedulerTasks();
                    }
                }
            }
        }

        function init() {
            ensureSchedulerDesktopMenuState();
            const body = document.getElementById('scheduler-tasks-body');
            if (!body || body.dataset.schedulerInitialized === '1') {
                return;
            }
            body.dataset.schedulerInitialized = '1';
        body.addEventListener('click', (event) => {
            if (event.target.closest('[data-table-retry]')) loadSchedulerTasks();
        });

            if (canManageTasks) {
            refreshScheduleFacilityOptions();
            updateScheduleSubmitState();
            const schedulerLocationRoot = document.getElementById('scheduler-location');
            if (schedulerLocationRoot && window.PerfectlumLocationPicker) {
                new window.PerfectlumLocationPicker(schedulerLocationRoot, {
                    facilitySelectId: 'schedule_facility_field',
                    workgroupSelectId: 'schedule_workgroups_field',
                    workstationSelectId: 'schedule_workstations_field',
                    groupsUrl: @json(url('fetch-groups2')),
                    workstationsUrl: @json(url('fetch-workstations2')),
                    csrfToken: @json(csrf_token()),
                    placeholder: @json(__('Select location')),
                    allowAll: false,
                    requireWorkstation: true,
                    entityLabels: { facility: @json(__('Facility')), workgroup: @json(__('Workgroup')), workstation: @json(__('Workstation')) },
                    onApply: async ({ facility, workgroup, workstation }) => {
                        closeScheduleDropdowns();
                        document.getElementById('schedule-displays-search').value = '';
                        const facilitySelect = document.getElementById('schedule_facility_field');
                        const workgroupSelect = document.getElementById('schedule_workgroups_field');
                        const workstationSelect = document.getElementById('schedule_workstations_field');
                        setScheduleSubmitDisabled(true);
                        document.getElementById('schedule_displays_dropdown').disabled = true;
                        document.getElementById('schedule-displays-options').replaceChildren();
                        document.getElementById('schedule_displays_label').textContent = @json(__('Loading displays...'));
                        document.getElementById('schedule-displays-eye').classList.add('hidden');
                        document.getElementById('schedule-selected-summary').classList.add('hidden');
                        facilitySelect.value = facility;
                        document.getElementById('schedule-facility-label').textContent = facilitySelect.selectedOptions[0]?.textContent || text.pleaseSelect;
                        await fetch_schedule_workgroups(facilitySelect);
                        workgroupSelect.value = workgroup || '';
                        if (workgroup && workgroupSelect.value !== workgroup) throw new Error('Workgroup is no longer available.');
                        document.getElementById('schedule-workgroup-label').textContent = workgroupSelect.selectedOptions[0]?.textContent || text.workgroup;
                        if (workgroup) await fetch_schedule_workstations(workgroupSelect);
                        workstationSelect.value = workstation || '';
                        if (workstation && workstationSelect.value !== workstation) throw new Error('Workstation is no longer available.');
                        document.getElementById('schedule-workstation-label').textContent = workstationSelect.selectedOptions[0]?.textContent || text.workstation;
                        if (workstation) await fetch_schedule_displays(workstationSelect);
                        updateScheduleSubmitState();
                    },
                });
            }

            const facilitySearchInput = document.getElementById('schedule-facility-search');
            if (facilitySearchInput?.__schedulerInputHandler) {
                facilitySearchInput.removeEventListener('input', facilitySearchInput.__schedulerInputHandler);
            }
            facilitySearchInput.__schedulerInputHandler = (e) => {
                scheduleHierarchyState.facilitySearch = e.target.value || '';
                refreshScheduleFacilityOptions();
            };
            facilitySearchInput?.addEventListener('input', facilitySearchInput.__schedulerInputHandler);

            const workgroupSearchInput = document.getElementById('schedule-workgroup-search');
            if (workgroupSearchInput?.__schedulerInputHandler) {
                workgroupSearchInput.removeEventListener('input', workgroupSearchInput.__schedulerInputHandler);
            }
            workgroupSearchInput.__schedulerInputHandler = (e) => {
                scheduleHierarchyState.workgroupSearch = e.target.value || '';
                refreshScheduleWorkgroupOptions();
            };
            workgroupSearchInput?.addEventListener('input', workgroupSearchInput.__schedulerInputHandler);

            const workstationSearchInput = document.getElementById('schedule-workstation-search');
            if (workstationSearchInput?.__schedulerInputHandler) {
                workstationSearchInput.removeEventListener('input', workstationSearchInput.__schedulerInputHandler);
            }
            workstationSearchInput.__schedulerInputHandler = (e) => {
                scheduleHierarchyState.workstationSearch = e.target.value || '';
                refreshScheduleWorkstationOptions();
            };
            workstationSearchInput?.addEventListener('input', workstationSearchInput.__schedulerInputHandler);

            const displaysSearchInput = document.getElementById('schedule-displays-search');
            if (displaysSearchInput?.__schedulerInputHandler) {
                displaysSearchInput.removeEventListener('input', displaysSearchInput.__schedulerInputHandler);
            }
            displaysSearchInput.__schedulerInputHandler = filterScheduleDisplays;
            displaysSearchInput?.addEventListener('input', displaysSearchInput.__schedulerInputHandler);
            }

            if (window.__schedulerOutsideClickHandler) {
                document.removeEventListener('click', window.__schedulerOutsideClickHandler);
            }
            window.__schedulerOutsideClickHandler = (event) => {
                if (
                    !document.getElementById('schedule-facility-panel')?.contains(event.target) &&
                    !document.getElementById('schedule-facility-trigger')?.contains(event.target) &&
                    !document.getElementById('schedule-workgroup-panel')?.contains(event.target) &&
                    !document.getElementById('schedule-workgroup-trigger')?.contains(event.target) &&
                    !document.getElementById('schedule-workstation-panel')?.contains(event.target) &&
                    !document.getElementById('schedule-workstation-trigger')?.contains(event.target) &&
                    !document.getElementById('schedule_displays_field')?.contains(event.target) &&
                    !document.getElementById('schedule_displays_dropdown')?.contains(event.target) &&
                    !document.getElementById('schedule-displays-eye')?.contains(event.target) &&
                    !document.getElementById('scheduler-task-type-trigger')?.contains(event.target) &&
                    !document.getElementById('scheduler-task-type-panel')?.contains(event.target)
                ) {
                    closeScheduleDropdowns();
                }
                if (
                    !document.getElementById('scheduler-task-type-panel')?.contains(event.target) &&
                    !document.getElementById('scheduler-task-type-trigger')?.contains(event.target)
                ) {
                    closeSchedulerTaskTypeDropdown();
                }
            };
            document.addEventListener('click', window.__schedulerOutsideClickHandler);

            [['scheduler-source-filter','taskSource'],['scheduler-status-filter','statusScope']].forEach(([id,key])=>{
                const select=document.getElementById(id);if(!select)return;select.value=schedulerTableState[key];
                select.addEventListener('change',()=>{schedulerTableState[key]=select.value;schedulerTableState.page=1;updateSchedulerExportUrls();loadSchedulerTasks({withoutTotal:false,silent:false});});
            });
            const searchInput = document.getElementById('scheduler-table-search');
            if (searchInput?.__schedulerSearchHandler) {
                searchInput.removeEventListener('input', searchInput.__schedulerSearchHandler);
            }
            searchInput.__schedulerSearchHandler = (event) => {
                clearTimeout(schedulerTableState.searchTimer);
                schedulerTableState.searchTimer = window.setTimeout(() => {
                    schedulerTableState.search = String(event.target.value || '').trim();
                    schedulerTableState.page = 1;
                    schedulerTableState.autoRefreshTicks = 0;
                    updateSchedulerExportUrls();
                    loadSchedulerTasks();
                    queueSchedulerAutoRefresh();
                }, 350);
            };
            searchInput?.addEventListener('input', searchInput.__schedulerSearchHandler);

            const taskTypeTrigger = document.getElementById('scheduler-task-type-trigger');
            if (taskTypeTrigger?.__schedulerTaskTypeTriggerHandler) {
                taskTypeTrigger.removeEventListener('click', taskTypeTrigger.__schedulerTaskTypeTriggerHandler);
            }
            taskTypeTrigger.__schedulerTaskTypeTriggerHandler = () => {
                toggleSchedulerTaskTypeDropdown();
            };
            taskTypeTrigger?.addEventListener('click', taskTypeTrigger.__schedulerTaskTypeTriggerHandler);
            renderSchedulerTaskTypeOptions();

            document.querySelectorAll('[data-scheduler-scope]').forEach((button) => {
                if (button.__schedulerScopeHandler) {
                    button.removeEventListener('click', button.__schedulerScopeHandler);
                }
                button.__schedulerScopeHandler = () => {
                    const scope = String(button.getAttribute('data-scheduler-scope') || 'all');
                    if (scope === schedulerTableState.dueScope) {
                        return;
                    }
                    schedulerTableState.dueScope = scope;
                    schedulerTableState.page = 1;
                    schedulerTableState.autoRefreshTicks = 0;
                    updateSchedulerScopeButtons();
                    updateSchedulerExportUrls();
                    loadSchedulerTasks();
                    queueSchedulerAutoRefresh();
                };
                button.addEventListener('click', button.__schedulerScopeHandler);
            });
            updateSchedulerScopeButtons();

            document.querySelectorAll('[data-scheduler-sort]').forEach((button) => {
                if (button.__schedulerSortHandler) {
                    button.removeEventListener('click', button.__schedulerSortHandler);
                }
                button.__schedulerSortHandler = (event) => {
                    event.preventDefault();
                    const key = button.getAttribute('data-scheduler-sort');
                    if (!key) return;
                    if (schedulerTableState.sortKey === key) {
                        schedulerTableState.sortOrder = schedulerTableState.sortOrder === 'asc' ? 'desc' : 'asc';
                    } else {
                        schedulerTableState.sortKey = key;
                        schedulerTableState.sortOrder = (key === 'due_at' || key === 'created_at') ? 'desc' : 'asc';
                    }
                    schedulerTableState.page = 1;
                    updateSchedulerSortIndicators();
                    schedulerTableState.autoRefreshTicks = 0;
                    updateSchedulerExportUrls();
                    loadSchedulerTasks();
                    queueSchedulerAutoRefresh();
                };
                button.addEventListener('click', button.__schedulerSortHandler);
            });

            const prevButton = document.getElementById('scheduler-page-prev');
            if (prevButton?.__schedulerPageHandler) {
                prevButton.removeEventListener('click', prevButton.__schedulerPageHandler);
            }
            prevButton.__schedulerPageHandler = () => {
                if (schedulerTableState.page <= 1 || schedulerTableState.loading || schedulerTableState.fetching) return;
                schedulerTableState.page -= 1;
                schedulerTableState.autoRefreshTicks = 0;
                loadSchedulerTasks({ withoutTotal: false, silent: false });
                queueSchedulerAutoRefresh();
            };
            prevButton?.addEventListener('click', prevButton.__schedulerPageHandler);

            const nextButton = document.getElementById('scheduler-page-next');
            if (nextButton?.__schedulerPageHandler) {
                nextButton.removeEventListener('click', nextButton.__schedulerPageHandler);
            }
            nextButton.__schedulerPageHandler = () => {
                const totalPages = Math.max(1, Math.ceil(schedulerTableState.total / schedulerTableState.limit));
                if (schedulerTableState.page >= totalPages || schedulerTableState.loading || schedulerTableState.fetching) return;
                schedulerTableState.page += 1;
                schedulerTableState.autoRefreshTicks = 0;
                loadSchedulerTasks({ withoutTotal: false, silent: false });
                queueSchedulerAutoRefresh();
            };
            nextButton?.addEventListener('click', nextButton.__schedulerPageHandler);

            updateSchedulerSortIndicators();
            updateSchedulerExportUrls();
            loadSchedulerTasks();
            queueSchedulerAutoRefresh();
            if (window.__schedulerVisibilityHandler) {
                document.removeEventListener('visibilitychange', window.__schedulerVisibilityHandler);
            }
            window.__schedulerVisibilityHandler = queueSchedulerAutoRefresh;
            document.addEventListener('visibilitychange', window.__schedulerVisibilityHandler);

            if (window.__schedulerFocusHandler) {
                window.removeEventListener('focus', window.__schedulerFocusHandler);
            }
            window.__schedulerFocusHandler = queueSchedulerAutoRefresh;
            window.addEventListener('focus', window.__schedulerFocusHandler);

            if (window.__schedulerBeforeUnloadHandler) {
                window.removeEventListener('beforeunload', window.__schedulerBeforeUnloadHandler);
            }
            window.__schedulerBeforeUnloadHandler = () => {
                if (schedulerTableState.autoRefreshTimer) {
                    clearTimeout(schedulerTableState.autoRefreshTimer);
                    schedulerTableState.autoRefreshTimer = null;
                }
            };
            window.addEventListener('beforeunload', window.__schedulerBeforeUnloadHandler);
        }

        if (window.__schedulerDocumentClickHandler) {
            document.removeEventListener('click', window.__schedulerDocumentClickHandler);
        }
        window.__schedulerDocumentClickHandler = (event) => {
            const openButton = event.target.closest('[data-scheduler-open]');
            if (openButton) {
                event.preventDefault();
                event.stopPropagation();
                openSchedulerHierarchy(openButton.dataset.schedulerOpen, openButton.dataset.schedulerId);
                return;
            }

            const toggle = event.target.closest('[data-scheduler-task-toggle]');
            if (toggle) {
                event.preventDefault();
                event.stopPropagation();
                const id = toggle.dataset.schedulerTaskToggle;
                const menu = document.getElementById('scheduler-floating-action-menu');
                const willOpen = !menu || menu.classList.contains('hidden') || menu.dataset.taskId !== String(id);
                closeSchedulerTaskMenus();
                if (willOpen) {
                    openSchedulerTaskMenu(toggle, id);
                }
                return;
            }

            const detailsButton = event.target.closest('[data-scheduler-task-details-action]');
            if (detailsButton) {
                event.preventDefault();
                event.stopPropagation();
                const menu = document.getElementById('scheduler-floating-action-menu');
                const taskId = menu?.dataset.taskId;
                const kind = menu?.dataset.recordType === 'qa_task' ? 'qa_task' : 'task';
                const opener = schedulerMenuButton;
                closeSchedulerTaskMenus();
                if (taskId) window.TaskInformation?.open(taskId, kind, opener);
                return;
            }

            const editButton = event.target.closest('[data-scheduler-task-edit-action]');
            if (editButton) {
                event.preventDefault();
                event.stopPropagation();
                const taskId = document.getElementById('scheduler-floating-action-menu')?.dataset.taskId;
                closeSchedulerTaskMenus();
                if (taskId) {
                    window.edit_task(null, taskId);
                }
                return;
            }

            const deleteButton = event.target.closest('[data-scheduler-task-delete-action]');
            if (deleteButton) {
                event.preventDefault();
                event.stopPropagation();
                const taskId = document.getElementById('scheduler-floating-action-menu')?.dataset.taskId;
                closeSchedulerTaskMenus();
                if (taskId) {
                    window.openTaskDeleteConfirm?.({
                        onConfirm: () => deleteSchedulerTask(taskId)
                    });
                }
                return;
            }

            if (!event.target.closest('#scheduler-floating-action-menu')) {
                closeSchedulerTaskMenus();
            }
        };
        document.addEventListener('click', window.__schedulerDocumentClickHandler);

        if (window.__schedulerResizeHandler) {
            window.removeEventListener('resize', window.__schedulerResizeHandler);
        }
        window.__schedulerResizeHandler = closeSchedulerTaskMenus;
        window.addEventListener('resize', window.__schedulerResizeHandler);

        if (window.__schedulerScrollHandler) {
            document.getElementById('desktop-scroll-area')?.removeEventListener('scroll', window.__schedulerScrollHandler);
        }
        window.__schedulerScrollHandler = closeSchedulerTaskMenus;
        document.getElementById('desktop-scroll-area')?.addEventListener('scroll', window.__schedulerScrollHandler, { passive: true });

        if (window.__schedulerTaskSavedHandler) {
            window.removeEventListener('task-saved', window.__schedulerTaskSavedHandler);
        }
        window.__schedulerTaskSavedHandler = reloadSchedulerGrid;
        window.addEventListener('task-saved', window.__schedulerTaskSavedHandler);

        let schedulerInitQueued = false;
        function queueSchedulerInit() {
            if (schedulerInitQueued) {
                return;
            }

            schedulerInitQueued = true;
            const raf = window.requestAnimationFrame || ((callback) => window.setTimeout(callback, 16));
            raf(() => {
                window.setTimeout(() => {
                    schedulerInitQueued = false;
                    init();
                }, 0);
            });
        }

        window.schedulerPageMount = function () {
            ensureSchedulerDesktopMenuState();
            queueSchedulerInit();
            window.dispatchEvent(new Event('scheduler-page-mounted'));
        };

        document.readyState === 'loading'
            ? document.addEventListener('DOMContentLoaded', queueSchedulerInit)
            : queueSchedulerInit();
    })();
</script>


{{-- PerfectLum keeps a single editor in the persistent shell footer. --}}
@includeUnless(session('platform', 'perfectlum') === 'perfectlum', 'tasks.schedule_task_modal')
@include('tasks.delete_task_confirm_modal')
@include('common.navigations.footer')
