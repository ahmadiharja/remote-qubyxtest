@include('common.navigations.header')

@php
    $type = request('type', '');
    $role = session('role');
    $canManageDisplays = in_array($role, ['super', 'admin'], true);
    $initialDisplayStatus = in_array($type, ['ok', 'failed', 'past_issue'], true) ? $type : '';
    $displayText = [
        'allFacilities' => __('All facilities'),
        'allWorkgroups' => __('All workgroups'),
        'allWorkstations' => __('All workstations'),
        'allLocations' => __('All locations'),
        'location' => __('Location'),
        'useFacility' => __('Use this facility'),
        'useWorkgroup' => __('Use this workgroup'),
        'useWorkstation' => __('Use this workstation'),
        'useAllLocations' => __('Use all locations'),
        'chooseFacilityToContinue' => __('Choose a facility to continue'),
        'chooseWorkgroupToContinue' => __('Choose a workgroup to continue'),
        'chooseWorkstationToContinue' => __('Choose a workstation to continue'),
        'readyToApply' => __('Ready to filter displays'),
        'selectFacility' => __('Select facility'),
        'selectWorkgroup' => __('Select workgroup'),
        'selectWorkstation' => __('Select workstation'),
        'option' => __('option'),
        'options' => __('options'),
        'noOptionsFound' => __('No options found'),
        'display' => __('Display'),
        'displayName' => __('Display Name'),
        'inventoryNumber' => __('Inventory Number'),
        'workstation' => __('Workstation'),
        'workgroup' => __('Workgroup'),
        'facility' => __('Facility'),
        'issue' => __('Attention'),
        'displayHours' => __('Runtime'),
        'updated' => __('Updated'),
        'lastActivity' => __('Server last contact'),
        'added' => __('Added'),
        'noRecordedActivity' => __('No sync recorded'),
        'status' => __('Status'),
        'actions' => __('Actions'),
        'noActiveIssue' => __('No active alert'),
        'noAlertDetail' => __('No alert detail'),
        'needsAttention' => __('Needs review'),
        'noFailureDetail' => __('No failure detail recorded'),
        'runningHours' => __('Reported runtime'),
        'hoursSync' => __('Runtime sync'),
        'noHoursData' => __('No runtime reported'),
        'noHoursSync' => __('No runtime sync recorded'),
        'online' => __('Online'),
        'offline' => __('Offline'),
        'unknown' => __('Unknown'),
        'missedSync' => __('The expected sync window has passed without another server contact.'),
        'latestIssue' => __('Attention now'),
        'latestFailedCheck' => __('Latest failed check'),
        'latestFailedRun' => __('Latest failed run'),
        'liveState' => __('Current state'),
        'searchDisplays' => __('Search displays...'),
        'searchFacilities' => __('Search facilities...'),
        'searchWorkgroups' => __('Search workgroups...'),
        'searchWorkstations' => __('Search workstations...'),
        'previous' => __('Previous'),
        'next' => __('Next'),
        'showing' => __('Showing'),
        'of' => __('of'),
        'page' => __('Page'),
        'results' => __('results'),
        'loading' => __('Loading...'),
        'updatingResults' => __('Updating...'),
        'noMatchingRecordsFound' => __('No matching records found'),
        'unableToLoadData' => __('Unable to load data'),
        'saveChanges' => __('Save Changes'),
        'saving' => __('Saving...'),
        'deleteDisplay' => __('Delete Display'),
        'quickDisplayUpdate' => __('Quick display update'),
        'loadingDisplayForm' => __('Loading display form...'),
        'generalSettings' => __('General settings'),
        'calibration' => __('Calibration'),
        'manufacturer' => __('Manufacturer'),
        'model' => __('Model'),
        'serialNumber' => __('Serial Number'),
        'typeOfDisplay' => __('Type of Display'),
        'displayTechnology' => __('Display Technology'),
        'screenSize' => __('Screen Size'),
        'currentLutIndex' => __('Current LUT Index'),
        'resolutionHorizontal' => __('Resolution Horizontal'),
        'resolutionVertical' => __('Resolution Vertical'),
        'installationDate' => __('Installation Date'),
        'calibrationOptions' => __('Calibration Options'),
        'excludeDisplayFromTesting' => __('Exclude display from testing / calibration'),
        'excluded' => __('Excluded'),
        'useGraphicboardLutsOnly' => __('Use graphicboard LUTs only'),
        'useInternalSensorIfPossible' => __('Use internal sensor if possible'),
        'financial' => __('Financial'),
        'lifecycleValues' => __('Lifecycle values'),
        'purchaseDate' => __('Purchase Date'),
        'expectedReplacementDate' => __('Expected Replacement Date'),
        'initialValue' => __('Initial Value'),
        'expectedValue' => __('Expected Value'),
        'annualStraightLine' => __('Annual Straight Line'),
        'monthlyStraightLine' => __('Monthly Straight Line'),
        'currentValue' => __('Current Value'),
        'deleteThisDisplay' => __('Delete this display?'),
        'thisActionWillPermanentlyRemove' => __('This action will permanently remove'),
        'unableToLoadDisplayForm' => __('Unable to load display form.'),
        'unableToUpdateDisplay' => __('Unable to update display.'),
        'unableToDeleteDisplay' => __('Unable to delete display.'),
    ];
@endphp

<style>
    .desktop-display-filter-panel {
        border: 1px solid rgba(226, 232, 240, 0.95);
        background:
            linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.94));
        box-shadow: 0 18px 60px -36px rgba(15, 23, 42, 0.2);
    }

    .desktop-display-filter-head {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.1rem;
    }

    .desktop-display-panel-kicker {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #94a3b8;
    }

    .desktop-display-panel-title {
        margin-top: 0.38rem;
        font-size: var(--type-card);
        font-weight: var(--type-weight-strong);
        line-height: 1.2;
        letter-spacing: -0.02em;
        color: #0f172a;
    }

    .desktop-display-panel-copy {
        margin-top: 0.38rem;
        font-size: var(--type-small);
        line-height: 1.45;
        color: #64748b;
    }

    .desktop-display-filter-grid {
        display: grid;
        gap: 1rem;
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .desktop-display-table-block {
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }

    .desktop-display-grid-shell {
        position: relative;
    }

    .desktop-display-grid-shell.is-loading {
        min-height: 34rem;
    }

    .desktop-display-grid-shell.is-loading #displays-grid,
    .desktop-display-grid-shell.is-loading .gridjs-head,
    .desktop-display-grid-shell.is-loading .gridjs-footer {
        opacity: 0.26;
        filter: saturate(0.9);
        transition: opacity 180ms ease, filter 180ms ease;
        pointer-events: none;
    }

    .desktop-display-grid-loading {
        position: absolute;
        inset: 0;
        z-index: 20;
        display: flex;
        align-items: stretch;
        justify-content: stretch;
        padding: 0.28rem;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 180ms ease, visibility 180ms ease;
    }

    .desktop-display-grid-shell.is-loading .desktop-display-grid-loading {
        opacity: 1;
        visibility: visible;
    }

    .desktop-display-grid-loading-surface {
        width: 100%;
        min-height: 34rem;
        border: 1px solid rgba(226, 232, 240, 0.94);
        border-radius: 1.65rem;
        background:
            linear-gradient(180deg, rgba(255, 255, 255, 0.96), rgba(248, 250, 252, 0.95));
        backdrop-filter: blur(12px);
        box-shadow:
            inset 0 1px 0 rgba(255, 255, 255, 0.78),
            0 18px 44px -34px rgba(15, 23, 42, 0.22);
        padding: 1.05rem 1.2rem 1.25rem;
    }

    .desktop-display-grid-skeleton-toolbar {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 1rem;
    }

    .desktop-display-grid-skeleton-search {
        width: 15.5rem;
        height: 2.6rem;
        border-radius: 999px;
    }

    .desktop-display-grid-skeleton-head,
    .desktop-display-grid-skeleton-row {
        display: grid;
        grid-template-columns: minmax(0, 1.8fr) minmax(220px, 0.9fr) 144px 132px 96px 68px;
        column-gap: 1rem;
        align-items: center;
    }

    .desktop-display-grid-skeleton-head {
        margin-bottom: 0.55rem;
        padding: 0 0 0.75rem;
        border-bottom: 1px solid rgba(226, 232, 240, 0.96);
    }

    .desktop-display-grid-skeleton-row {
        min-height: 6.05rem;
        padding: 0.92rem 0;
        border-bottom: 1px solid rgba(226, 232, 240, 0.9);
    }

    .desktop-display-grid-skeleton-cell {
        min-width: 0;
    }

    .desktop-display-grid-skeleton-display,
    .desktop-display-grid-skeleton-issue {
        display: flex;
        flex-direction: column;
        gap: 0.42rem;
    }

    .desktop-display-grid-skeleton-updated,
    .desktop-display-grid-skeleton-hours,
    .desktop-display-grid-skeleton-status,
    .desktop-display-grid-skeleton-actions {
        display: flex;
        align-items: center;
        justify-content: flex-start;
    }

    .desktop-display-skeleton-block {
        display: block;
        border-radius: 999px;
        background:
            linear-gradient(90deg, rgba(226, 232, 240, 0.58) 0%, rgba(255, 255, 255, 0.94) 50%, rgba(226, 232, 240, 0.58) 100%);
        background-size: 200% 100%;
        animation: desktop-display-skeleton-shimmer 1.18s linear infinite;
    }

    .desktop-display-skeleton-headline {
        height: 0.86rem;
        width: 7.5rem;
    }

    .desktop-display-skeleton-title {
        height: 1.06rem;
        width: 68%;
        border-radius: 0.7rem;
    }

    .desktop-display-skeleton-meta {
        height: 0.82rem;
        width: 48%;
        border-radius: 0.68rem;
    }

    .desktop-display-skeleton-issue-title {
        height: 0.82rem;
        width: 6.6rem;
    }

    .desktop-display-skeleton-issue-main {
        height: 1rem;
        width: 72%;
        border-radius: 0.7rem;
    }

    .desktop-display-skeleton-issue-note {
        height: 0.82rem;
        width: 42%;
        border-radius: 0.68rem;
    }

    .desktop-display-skeleton-hours-main {
        height: 1rem;
        width: 5.8rem;
        border-radius: 0.7rem;
    }

    .desktop-display-skeleton-hours-note {
        height: 0.82rem;
        width: 6.8rem;
        margin-top: 0.28rem;
        border-radius: 0.68rem;
    }

    .desktop-display-skeleton-date {
        height: 0.96rem;
        width: 6rem;
        border-radius: 0.68rem;
    }

    .desktop-display-skeleton-time {
        height: 0.8rem;
        width: 3rem;
        margin-top: 0.28rem;
        border-radius: 0.68rem;
    }

    .desktop-display-skeleton-pill {
        width: 3.2rem;
        height: 1.55rem;
        border-radius: 999px;
    }

    .desktop-display-skeleton-circle {
        width: 2.35rem;
        height: 2.35rem;
        border-radius: 999px;
    }

    @keyframes desktop-display-skeleton-shimmer {
        0% {
            background-position: 200% 0;
        }

        100% {
            background-position: -200% 0;
        }
    }

    #displays-grid .gridjs-wrapper,
    #displays-grid .gridjs-table,
    #displays-grid .gridjs-thead,
    #displays-grid .gridjs-tbody {
        border: 0;
        box-shadow: none;
        background: transparent;
    }

    #displays-grid .gridjs-table {
        display: block;
        width: 100% !important;
        border-collapse: separate;
        border-spacing: 0;
        table-layout: fixed;
    }

    #displays-grid .gridjs-thead,
    #displays-grid .gridjs-tbody {
        display: block;
        width: 100%;
    }

    #displays-grid .gridjs-thead .gridjs-tr,
    #displays-grid .gridjs-tbody .gridjs-tr {
        display: grid;
        grid-template-columns: minmax(0, 1.8fr) minmax(220px, 0.94fr) 144px 132px 96px 68px;
        column-gap: 1rem;
        width: 100%;
        align-items: start;
    }

    #displays-grid .gridjs-th {
        border-bottom: 0;
        background: transparent;
        padding: 0 0.25rem 0.8rem;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #94a3b8;
        white-space: nowrap;
    }

    #displays-grid .gridjs-td {
        border-bottom: 0;
        background: transparent;
        padding: 0.92rem 0.25rem;
        vertical-align: top;
    }

    #displays-grid .gridjs-thead .gridjs-tr {
        position: relative;
        padding: 0 0.15rem 0.55rem;
    }

    #displays-grid .gridjs-thead .gridjs-tr::after {
        content: '';
        position: absolute;
        inset: auto 0 0;
        height: 1px;
        background: rgba(226, 232, 240, 0.95);
    }

    #displays-grid .gridjs-th:first-child,
    #displays-grid .gridjs-td:first-child {
        padding-left: 0;
    }

    #displays-grid .gridjs-th:last-child,
    #displays-grid .gridjs-td:last-child {
        padding-right: 0;
    }

    #displays-grid .gridjs-head {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 1rem;
        padding: 0.45rem 0.4rem 0.9rem !important;
    }

    #displays-grid .gridjs-search {
        margin-left: auto;
    }

    #displays-grid .gridjs-search-input {
        width: 100% !important;
        min-width: 16rem;
        max-width: 16rem;
        border-color: rgba(203, 213, 225, 0.9) !important;
        background: rgba(248, 250, 252, 0.96) !important;
        padding: 0.82rem 1rem !important;
        font-size: var(--type-small) !important;
        color: #334155 !important;
    }

    .desktop-display-table-shell {
        padding: 0.28rem;
    }

    .desktop-display-table-shell .gridjs-head,
    .desktop-display-table-shell .gridjs-wrapper,
    .desktop-display-table-shell .gridjs-footer {
        border-radius: 1.55rem;
    }

    .desktop-display-table-shell .gridjs-wrapper {
        padding: 0 0.2rem;
    }

    .desktop-display-table-shell .gridjs-footer {
        padding-top: 0.45rem !important;
    }

    #displays-grid .gridjs-tbody .gridjs-tr {
        position: relative;
        padding: 0.22rem 0.15rem;
        border-radius: 1.3rem;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.86), rgba(248, 250, 252, 0.72));
        border: 1px solid transparent;
        transition: border-color 180ms ease, box-shadow 180ms ease, background 180ms ease;
    }

    #displays-grid .gridjs-tbody .gridjs-tr::after {
        content: '';
        position: absolute;
        inset: auto 0.15rem 0;
        height: 1px;
        background: rgba(226, 232, 240, 0.78);
    }

    #displays-grid .gridjs-tbody .gridjs-tr:last-child::after {
        opacity: 0;
    }

    #displays-grid .gridjs-tbody .gridjs-tr:hover {
        border-color: rgba(226, 232, 240, 0.92);
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.94));
        box-shadow: 0 16px 36px -28px rgba(15, 23, 42, 0.18);
    }

    .desktop-display-summary {
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-width: 0;
        min-height: 4.2rem;
        padding-block: 0;
        max-width: 28rem;
    }

    .desktop-display-heading {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        min-width: 0;
    }

    .desktop-display-kicker-dot {
        height: 0.5rem;
        width: 0.5rem;
        flex: 0 0 auto;
        border-radius: 999px;
        background: #94a3b8;
        margin-top: 0.12rem;
    }

    .desktop-display-kicker-dot.healthy {
        background: #10b981;
    }

    .desktop-display-kicker-dot.alert {
        background: #f43f5e;
    }

    .desktop-display-title {
        margin-top: 0;
        display: inline-block;
        max-width: 100%;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        line-height: 1.24;
        letter-spacing: -0.02em;
        color: #0f172a;
    }

    .desktop-display-title:hover {
        color: #0284c7;
    }

    .desktop-display-tooltip {
        position: relative;
        display: inline-flex;
        align-items: center;
        max-width: 100%;
        min-width: 0;
        vertical-align: middle;
    }

    .desktop-display-tooltip-bubble {
        position: absolute;
        left: 0;
        bottom: calc(100% + 10px);
        z-index: 80;
        min-width: 220px;
        max-width: min(420px, 70vw);
        padding: 10px 12px;
        border-radius: 10px;
        background: #0f172a;
        color: #fff;
        box-shadow: 0 18px 38px rgba(15, 23, 42, 0.22);
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.45;
        letter-spacing: 0;
        white-space: pre-line;
        overflow-wrap: anywhere;
        opacity: 0;
        pointer-events: none;
        transform: translateY(4px);
        transition: opacity .16s ease, transform .16s ease;
    }

    .desktop-display-tooltip-bubble::after {
        content: '';
        position: absolute;
        left: 18px;
        top: 100%;
        border: 6px solid transparent;
        border-top-color: #0f172a;
    }

    .desktop-display-tooltip:hover .desktop-display-tooltip-bubble,
    .desktop-display-tooltip:focus-within .desktop-display-tooltip-bubble,
    .desktop-display-tooltip:focus .desktop-display-tooltip-bubble {
        opacity: 1;
        transform: translateY(0);
    }

    .desktop-display-meta {
        margin-top: 0.28rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.2rem 0.36rem;
        font-size: var(--type-caption);
        color: #94a3b8;
    }

    .desktop-display-meta-button {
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

    .desktop-display-meta-button:hover {
        color: #0284c7;
    }
    .desktop-display-meta-badge {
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
        letter-spacing: 0;
        line-height: 1;
        opacity: 0;
        transform: translateX(-6px);
        overflow: hidden;
        margin-right: 0;
        transition: width 180ms ease, opacity 180ms ease, transform 180ms ease, margin-right 180ms ease;
        flex: 0 0 auto;
    }
    .desktop-display-meta-button:hover .desktop-display-meta-badge,
    .desktop-display-meta-button:focus-visible .desktop-display-meta-badge {
        width: 18px;
        opacity: 1;
        transform: translateX(0);
        margin-right: 6px;
    }
    .desktop-display-meta-label {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .desktop-display-separator {
        color: #cbd5e1;
        font-weight: var(--type-weight-strong);
    }

    .desktop-display-detail {
        margin-top: 0.24rem;
        font-size: var(--type-caption);
        line-height: 1.4;
        color: #475569;
    }

    .desktop-display-detail.problem {
        color: #334155;
    }

    .desktop-display-updated {
        display: inline-flex;
        white-space: nowrap;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        color: #475569;
    }

    .desktop-display-issue {
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-width: 0;
        min-height: 4.2rem;
        max-width: 14.5rem;
        padding-top: 0;
    }

    .desktop-display-issue-kicker {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #94a3b8;
    }

    .desktop-display-issue-kicker::before {
        content: '';
        width: 0.4rem;
        height: 0.4rem;
        border-radius: 999px;
        background: #cbd5e1;
        flex: 0 0 auto;
    }

    .desktop-display-issue-kicker.healthy::before {
        background: #10b981;
    }

    .desktop-display-issue-kicker.alert::before {
        background: #f43f5e;
    }

    .desktop-display-issue-kicker.past::before {
        background: #f59e0b;
    }

    .desktop-display-issue-text {
        margin-top: 0.24rem;
        display: -webkit-box;
        overflow: hidden;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.42;
        color: #0f172a;
    }

    .desktop-display-issue-tooltip {
        position: relative;
        display: block;
        max-width: 100%;
    }

    .desktop-display-issue-tooltip-bubble {
        position: absolute;
        left: 0;
        bottom: calc(100% + 10px);
        z-index: 80;
        min-width: 220px;
        max-width: min(420px, 70vw);
        padding: 10px 12px;
        border-radius: 10px;
        background: #0f172a;
        color: #fff;
        box-shadow: 0 18px 38px rgba(15, 23, 42, 0.22);
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.45;
        letter-spacing: 0;
        white-space: pre-line;
        overflow-wrap: anywhere;
        opacity: 0;
        pointer-events: none;
        transform: translateY(4px);
        transition: opacity .16s ease, transform .16s ease;
    }

    .desktop-display-issue-tooltip-bubble::after {
        content: '';
        position: absolute;
        left: 18px;
        top: 100%;
        border: 6px solid transparent;
        border-top-color: #0f172a;
    }

    .desktop-display-issue-tooltip:hover .desktop-display-issue-tooltip-bubble,
    .desktop-display-issue-tooltip:focus .desktop-display-issue-tooltip-bubble,
    .desktop-display-issue-tooltip:focus-within .desktop-display-issue-tooltip-bubble {
        opacity: 1;
        transform: translateY(0);
    }

    .desktop-display-issue-text.muted {
        color: #334155;
    }

    .desktop-display-issue-text.past {
        color: #b45309;
    }

    .desktop-display-issue-text.placeholder {
        margin-top: 0;
        color: #94a3b8;
        font-weight: var(--type-weight-medium);
    }

    .desktop-display-issue-button {
        border: 0;
        background: transparent;
        padding: 0;
        text-align: left;
        cursor: pointer;
        color: inherit;
    }

    .desktop-display-issue-button:hover .desktop-display-issue-text,
    .desktop-display-issue-button:focus .desktop-display-issue-text {
        color: #0369a1;
        text-decoration: underline;
        text-decoration-thickness: 1px;
        text-underline-offset: 3px;
    }

    .desktop-display-issue-note {
        margin-top: 0.16rem;
        font-size: var(--type-caption);
        line-height: 1.4;
        color: #64748b;
    }

    .display-attention-modal-card {
        border-radius: 22px;
        border: 1px solid #dbe7f3;
        background: #ffffff;
        overflow: hidden;
    }

    .display-attention-modal-row {
        display: grid;
        grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.2fr);
        gap: 18px;
        border-top: 1px solid #e7eef6;
        padding: 13px 16px;
    }

    .display-attention-modal-row:first-child {
        border-top: 0;
    }

    .display-attention-task-link {
        color: #0f172a;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        line-height: 1.35;
        text-align: left;
        transition: color .16s ease;
    }

    .display-attention-task-link:hover,
    .display-attention-task-link:focus {
        color: #0284c7;
        text-decoration: underline;
        text-underline-offset: 3px;
    }

    .display-attention-detail-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .display-attention-detail-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border-radius: 999px;
        border: 1px solid #dbe7f3;
        background: #f8fbff;
        padding: 7px 9px 7px 12px;
        color: #334155;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.3;
    }

    .display-attention-status {
        flex: 0 0 auto;
        border-radius: 999px;
        border: 1px solid #fecdd3;
        background: #fff1f2;
        color: #e11d48;
        padding: 3px 9px;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .desktop-display-hours {
        display: flex;
        min-width: 0;
        flex-direction: column;
        justify-content: center;
        min-height: 4.2rem;
        gap: 0.16rem;
        padding-top: 0;
    }

    .desktop-display-hours-kicker {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #94a3b8;
    }

    .desktop-display-hours-text {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.35;
        color: #0f172a;
    }

    .desktop-display-hours-text.empty {
        color: #334155;
        font-weight: var(--type-weight-strong);
    }

    .desktop-display-hours-note {
        font-size: var(--type-caption);
        line-height: 1.4;
        color: #64748b;
    }

    .desktop-display-updated-block {
        display: inline-flex;
        min-width: 5.9rem;
        flex-direction: column;
        align-items: flex-start;
        justify-content: center;
        min-height: 4.2rem;
        gap: 0.1rem;
    }

    .desktop-display-updated-date {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.2;
        color: #334155;
    }

    .desktop-display-updated-time {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.2;
        color: #94a3b8;
    }

    .desktop-display-status-cell,
    .desktop-display-actions-cell {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 4.2rem;
    }

    .desktop-display-status-pill {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        padding: 0.32rem 0.66rem;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1;
        letter-spacing: 0.02em;
    }

    @media (max-width: 1439px) {
        #displays-grid .gridjs-thead .gridjs-tr,
        #displays-grid .gridjs-tbody .gridjs-tr {
            grid-template-columns: minmax(0, 1.65fr) minmax(210px, 0.92fr) 114px 88px 60px;
        }
    }

    .desktop-display-status-pill.success {
        background: #dcfce7;
        color: #047857;
    }

    .desktop-display-status-pill.danger {
        background: #ffe4e6;
        color: #e11d48;
    }

    .desktop-display-status-pill.excluded {
        background: #e2e8f0;
        color: #334155;
    }

    .desktop-display-status-tooltip {
        position: absolute;
        left: 50%;
        bottom: calc(100% + 10px);
        transform: translateX(-50%) translateY(6px);
        min-width: 12rem;
        max-width: 16rem;
        border-radius: 0.85rem;
        background: rgba(15, 23, 42, 0.96);
        color: #f8fafc;
        padding: 0.65rem 0.75rem;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.45;
        text-align: left;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.24);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s ease;
        z-index: 30;
    }

    .desktop-display-status-tooltip::after {
        content: '';
        position: absolute;
        left: 50%;
        top: 100%;
        width: 10px;
        height: 10px;
        background: rgba(15, 23, 42, 0.96);
        transform: translateX(-50%) rotate(45deg);
    }

    .desktop-display-status-pill.danger:hover .desktop-display-status-tooltip,
    .desktop-display-status-pill.danger:focus .desktop-display-status-tooltip,
    .desktop-display-status-pill.danger:focus-within .desktop-display-status-tooltip {
        opacity: 1;
        visibility: visible;
        transform: translateX(-50%) translateY(0);
    }

    @media (max-width: 1279px) {
        .desktop-display-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767px) {
        .desktop-display-filter-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    /* Stable editorial ledger override */
    #displays-grid .gridjs-table {
        display: table !important;
        width: 100% !important;
        table-layout: fixed;
        border-collapse: separate;
        border-spacing: 0;
    }

    #displays-grid .gridjs-thead {
        display: table-header-group !important;
        width: auto !important;
    }

    #displays-grid .gridjs-tbody {
        display: table-row-group !important;
        width: auto !important;
    }

    #displays-grid .gridjs-thead .gridjs-tr,
    #displays-grid .gridjs-tbody .gridjs-tr {
        display: table-row !important;
        width: auto !important;
        position: static;
        padding: 0 !important;
        background: transparent !important;
        border: 0 !important;
        box-shadow: none !important;
    }

    #displays-grid .gridjs-thead .gridjs-tr::after,
    #displays-grid .gridjs-tbody .gridjs-tr::after {
        display: none !important;
    }

    #displays-grid .gridjs-th,
    #displays-grid .gridjs-td {
        display: table-cell !important;
    }

    #displays-grid .gridjs-th {
        padding: 0 0.8rem 0.9rem !important;
        border-bottom: 1px solid rgba(226, 232, 240, 0.95) !important;
        vertical-align: bottom;
    }

    #displays-grid .gridjs-th-content {
        display: inline-flex;
        align-items: center;
        min-height: 1rem;
        vertical-align: middle;
    }

    #displays-grid .gridjs-sort {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        vertical-align: middle;
        margin-left: 0.32rem;
        color: #94a3b8 !important;
    }

    #displays-grid .gridjs-td {
        padding: 0.95rem 0.8rem !important;
        border-bottom: 1px solid rgba(226, 232, 240, 0.9) !important;
        vertical-align: top;
    }

    #displays-grid .gridjs-th:first-child,
    #displays-grid .gridjs-td:first-child {
        width: 47%;
        padding-left: 0 !important;
    }

    #displays-grid .gridjs-th:nth-child(2),
    #displays-grid .gridjs-td:nth-child(2) {
        width: 25%;
    }

    #displays-grid .gridjs-th:nth-child(3),
    #displays-grid .gridjs-td:nth-child(3) {
        width: 12%;
    }

    #displays-grid .gridjs-th:nth-child(4),
    #displays-grid .gridjs-td:nth-child(4) {
        width: 8%;
    }

    #displays-grid .gridjs-th:nth-child(5),
    #displays-grid .gridjs-td:nth-child(5) {
        width: 8%;
        padding-right: 0 !important;
    }

    #displays-grid .gridjs-tr:hover .gridjs-td {
        background: rgba(248, 250, 252, 0.88) !important;
    }

    .desktop-display-table-shell .gridjs-wrapper {
        padding: 0 !important;
    }

    .desktop-display-table-shell .gridjs-head {
        padding: 0.2rem 0 0.85rem !important;
    }

    #displays-grid .gridjs-search-input {
        min-width: 15rem;
        max-width: 15rem;
    }

    .desktop-display-summary {
        max-width: none;
        min-height: 4rem;
    }

    .desktop-display-issue {
        max-width: none;
        min-height: 4rem;
    }

    .desktop-display-heading {
        gap: 0.45rem;
    }

    .desktop-display-title {
        font-size: var(--type-body);
    }

    .desktop-display-meta {
        margin-top: 0.24rem;
        gap: 0.18rem 0.34rem;
    }

    .desktop-display-detail {
        margin-top: 0.18rem;
    }

    .desktop-display-issue-text {
        margin-top: 0.2rem;
    }

    .desktop-display-issue-note {
        margin-top: 0.14rem;
    }

    .desktop-display-updated-block {
        min-width: 0;
        min-height: 4rem;
    }

    .desktop-display-status-cell,
    .desktop-display-actions-cell {
        align-items: center;
        justify-content: flex-start;
        min-height: 4rem;
    }

    .desktop-display-hours {
        min-height: 4rem;
    }

    /* Final header/table normalization */
    #displays-grid table.gridjs-table,
    #displays-grid .gridjs-table {
        display: table !important;
        width: 100% !important;
        table-layout: fixed;
        border-collapse: separate;
        border-spacing: 0;
    }

    #displays-grid thead.gridjs-thead,
    #displays-grid .gridjs-thead {
        display: table-header-group !important;
        width: auto !important;
    }

    #displays-grid tbody.gridjs-tbody,
    #displays-grid .gridjs-tbody {
        display: table-row-group !important;
        width: auto !important;
    }

    #displays-grid tr.gridjs-tr,
    #displays-grid .gridjs-thead .gridjs-tr,
    #displays-grid .gridjs-tbody .gridjs-tr {
        display: table-row !important;
        width: auto !important;
        position: static !important;
        padding: 0 !important;
        background: transparent !important;
        border: 0 !important;
        box-shadow: none !important;
    }

    #displays-grid tr.gridjs-tr::after,
    #displays-grid .gridjs-thead .gridjs-tr::after,
    #displays-grid .gridjs-tbody .gridjs-tr::after {
        display: none !important;
    }

    #displays-grid th.gridjs-th,
    #displays-grid td.gridjs-td {
        display: table-cell !important;
    }

    #displays-grid th.gridjs-th {
        position: relative;
        padding: 0 0.8rem 0.9rem !important;
        border-bottom: 1px solid rgba(226, 232, 240, 0.95) !important;
        background: transparent !important;
        vertical-align: bottom;
    }

    #displays-grid td.gridjs-td {
        padding: 0.95rem 0.8rem !important;
        border-bottom: 1px solid rgba(226, 232, 240, 0.9) !important;
        background: transparent !important;
        vertical-align: top;
    }

    #displays-grid tr.gridjs-tr:hover td.gridjs-td {
        background: rgba(248, 250, 252, 0.88) !important;
    }

    #displays-grid th.gridjs-th:first-child,
    #displays-grid td.gridjs-td:first-child {
        width: 39%;
        padding-left: 0 !important;
    }

    #displays-grid th.gridjs-th:nth-child(2),
    #displays-grid td.gridjs-td:nth-child(2) {
        width: 22%;
    }

    #displays-grid th.gridjs-th:nth-child(3),
    #displays-grid td.gridjs-td:nth-child(3) {
        width: 13%;
    }

    #displays-grid th.gridjs-th:nth-child(4),
    #displays-grid td.gridjs-td:nth-child(4) {
        width: 11%;
    }

    #displays-grid th.gridjs-th:nth-child(5),
    #displays-grid td.gridjs-td:nth-child(5) {
        width: 7%;
    }

    #displays-grid th.gridjs-th:nth-child(6),
    #displays-grid td.gridjs-td:nth-child(6) {
        width: 8%;
        padding-right: 0 !important;
    }

    #displays-grid th.gridjs-th .gridjs-th-content {
        display: block !important;
        width: auto !important;
        float: none !important;
        overflow: visible !important;
        text-overflow: clip !important;
        white-space: nowrap;
        line-height: 1.1;
    }

    #displays-grid th.gridjs-th-sort {
        padding-right: 1.7rem !important;
    }

    #displays-grid th.gridjs-th-sort button.gridjs-sort {
        float: none !important;
        position: absolute;
        top: 50%;
        right: 0.65rem;
        transform: translateY(-48%);
        margin: 0 !important;
    }

    #displays-grid .gridjs-head {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 1rem;
        padding: 0.2rem 0 0.85rem !important;
    }

    .desktop-display-table-shell .gridjs-wrapper {
        padding: 0 !important;
    }

    /* Ultimate sortable table stabilization */
    #displays-grid .gridjs-table,
    #displays-grid table.gridjs-table {
        table-layout: fixed !important;
        width: 100% !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }

    #displays-grid .gridjs-head {
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        padding: 0.2rem 0 0.85rem !important;
    }

    #displays-grid th.gridjs-th,
    #displays-grid td.gridjs-td {
        position: relative;
        vertical-align: middle !important;
    }

    #displays-grid th.gridjs-th {
        padding: 0 1rem 0.9rem !important;
        border-bottom: 1px solid rgba(226, 232, 240, 0.95) !important;
    }

    #displays-grid td.gridjs-td {
        padding: 1rem 1rem !important;
        border-bottom: 1px solid rgba(226, 232, 240, 0.9) !important;
        vertical-align: middle !important;
    }

    #displays-grid th.gridjs-th:first-child,
    #displays-grid td.gridjs-td:first-child {
        width: 40% !important;
        padding-left: 0 !important;
    }

    #displays-grid th.gridjs-th:nth-child(2),
    #displays-grid td.gridjs-td:nth-child(2) {
        width: 16% !important;
    }

    #displays-grid th.gridjs-th:nth-child(3),
    #displays-grid td.gridjs-td:nth-child(3) {
        width: 14% !important;
    }

    #displays-grid th.gridjs-th:nth-child(4),
    #displays-grid td.gridjs-td:nth-child(4) {
        width: 12% !important;
    }

    #displays-grid th.gridjs-th:nth-child(5),
    #displays-grid td.gridjs-td:nth-child(5) {
        width: 8% !important;
    }

    #displays-grid th.gridjs-th:nth-child(6),
    #displays-grid td.gridjs-td:nth-child(6) {
        width: 6% !important;
        padding-right: 0 !important;
    }

    #displays-grid th.gridjs-th .gridjs-th-content {
        display: inline-flex !important;
        align-items: center !important;
        min-height: 1.1rem !important;
        line-height: 1 !important;
        white-space: nowrap !important;
        float: none !important;
        overflow: visible !important;
        text-overflow: clip !important;
    }

    #displays-grid th.gridjs-th-sort {
        padding-right: 2rem !important;
    }

    #displays-grid th.gridjs-th:nth-child(4).gridjs-th-sort {
        padding-right: 2.4rem !important;
    }

    #displays-grid th.gridjs-th:nth-child(4) .gridjs-th-content {
        padding-right: 0.15rem;
    }

    #displays-grid th.gridjs-th-sort .gridjs-sort,
    #displays-grid th.gridjs-th-sort button.gridjs-sort {
        position: absolute !important;
        top: 50% !important;
        right: 0.7rem !important;
        transform: translateY(-50%) !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
        float: none !important;
        color: #94a3b8 !important;
    }

    #displays-grid th.gridjs-th-sort .gridjs-sort svg,
    #displays-grid th.gridjs-th-sort button.gridjs-sort svg {
        display: block;
    }

    #displays-grid th.gridjs-th-sort .gridjs-sort:focus-visible,
    #displays-grid th.gridjs-th-sort button.gridjs-sort:focus-visible {
        outline: 2px solid rgba(14, 165, 233, 0.35);
        outline-offset: 2px;
        border-radius: 999px;
    }

    #displays-grid .gridjs-tr:hover .gridjs-td {
        background: rgba(248, 250, 252, 0.88) !important;
    }

    .desktop-display-updated-label {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.15;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #94a3b8;
    }

    .desktop-display-updated-date.empty {
        color: #64748b;
        font-weight: var(--type-weight-strong);
    }

    .display-directory-shell {
        border-radius: 2rem;
        border: 1px solid #d5e0ec;
        background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
        box-shadow: 0 26px 64px -46px rgba(15, 23, 42, 0.34);
        overflow: hidden;
    }
    .display-table-controlbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 18px;
        border-bottom: 1px solid #e3ecf5;
        background: linear-gradient(180deg, #f4f9ff 0%, #ffffff 100%);
    }
    .display-controls-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .display-filter-picker {
        position: relative;
        min-width: 220px;
    }
    .display-filter-trigger {
        width: 100%;
        height: 36px;
        border-radius: 999px;
        border: 1px solid #d3dfec;
        background: #ffffff;
        color: #4b6078;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        padding: 0 12px;
    }
    .display-filter-panel {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        width: min(360px, calc(100vw - 48px));
        z-index: 40;
        border-radius: 16px;
        border: 1px solid #d3dfec;
        background: #ffffff;
        box-shadow: 0 24px 50px -26px rgba(15, 23, 42, 0.32);
        padding: 10px;
    }
    .display-location-breadcrumb {
        display: flex;
        align-items: center;
        gap: 4px;
        min-height: 28px;
        overflow: hidden;
        white-space: nowrap;
    }
    .display-location-breadcrumb button {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        color: #52708d;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        padding: 4px 5px;
        border-radius: 6px;
    }
    .display-location-breadcrumb button:hover { background: #eff6fd; color: #0369a1; }
    .display-location-option {
        display: flex;
        align-items: stretch;
        gap: 2px;
        border-radius: 9px;
    }
    .display-location-option:hover { background: #f0f9ff; }
    .display-location-option.is-selected { background: #eaf6ff; }
    .display-location-option > button:first-child {
        flex: 1 1 auto;
        min-width: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 9px 10px;
        text-align: left;
    }
    .display-location-finish {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 9px;
        padding-top: 9px;
        border-top: 1px solid #e5ebf2;
    }
    .display-location-finish button {
        flex: 0 0 auto;
        border: 1px solid #94c9ef;
        border-radius: 8px;
        background: #e1f2ff;
        color: #0369a1;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        padding: 8px 11px;
    }
    .display-location-finish button:hover { background: #dff1ff; }
    .display-filter-search {
        width: 100%;
        height: 34px;
        border-radius: 10px;
        border: 1px solid #d7e3ef;
        padding: 0 10px;
        font-size: var(--type-caption);
        color: #334155;
    }
    .display-filter-search:focus {
        outline: none;
        border-color: #1d9bf0;
        box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.14);
    }
    .display-status-group {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 14px;
        height: 36px;
        box-sizing: border-box;
        padding: 0 2px;
        border: 0;
        background: transparent;
        white-space: nowrap;
    }
    .display-status-indicator {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 2px;
        border-radius: 2px;
        background: #1598dc;
        pointer-events: none;
        will-change: transform, width;
    }
    .display-status-group.is-ready .display-status-indicator {
        transition: transform .32s cubic-bezier(.22, 1, .36, 1), width .32s cubic-bezier(.22, 1, .36, 1);
    }
    .display-status-pill {
        position: relative;
        z-index: 1;
        height: 36px;
        border: 0;
        border-radius: 0;
        padding: 0 2px;
        background: transparent;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        color: #64778e;
        transition: color .2s ease;
    }
    .display-status-pill svg { color: #91a4bb; transition: color .2s ease, transform .25s ease; }
    .display-status-pill:hover { color: #1b496b; }
    .display-status-pill:hover svg { transform: translateY(-1px); }
    .display-status-pill:focus-visible { outline: 2px solid #8bd5ff; outline-offset: -2px; border-radius: 5px; }
    .display-status-pill[class*="is-active"] { color: #153e60; font-weight: var(--type-weight-strong); }
    .display-status-pill.is-active-all svg { color: #1689ce; }
    .display-status-pill.is-active-ok svg { color: #0aaf86; }
    .display-status-pill.is-active-failed svg { color: #e65771; }
    .display-status-pill.is-active-past-issue svg { color: #d18b21; }
    .display-status-pill[class*="is-active"] svg { animation: display-status-icon .26s cubic-bezier(.22, 1, .36, 1) both; }
    @keyframes display-status-icon {
        from { opacity: .6; transform: scale(.82); }
        to { opacity: 1; transform: scale(1); }
    }
    .display-table-meta {
        display: inline-flex;
        align-items: center;
        min-height: 18px;
        white-space: nowrap;
        transition: color .2s ease;
    }
    .display-table-meta.is-loading { color: #7890a8; }
    .display-table-meta::before {
        content: '';
        display: inline-block;
        width: 11px;
        height: 11px;
        box-sizing: border-box;
        margin-right: 6px;
        border: 1.5px solid #c9e4f7;
        border-top-color: #0e95d8;
        border-radius: 50%;
        opacity: 0;
    }
    .display-table-meta.is-loading::before {
        animation: display-meta-reveal .2s ease-out .12s both, display-meta-spin .8s linear infinite;
    }
    @keyframes display-meta-reveal { from { opacity: 0; } to { opacity: 1; } }
    @keyframes display-meta-spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) {
        .display-table-meta.is-loading::before { animation: none; opacity: 1; }
        .display-table-meta { transition: none; }
        .display-status-group.is-ready .display-status-indicator,
        .display-status-pill svg { transition: none; }
        .display-status-pill[class*="is-active"] svg { animation: none; }
    }
    .display-reset-btn {
        height: 36px;
        border-radius: 999px;
        border: 1px solid #d3dfec;
        background: #fff;
        color: #4b6078;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        padding: 0 14px;
        transition: all .18s ease;
    }
    .display-reset-btn:hover {
        border-color: #9ec6ea;
        color: #1f4f80;
        background: #f3f9ff;
    }
    .display-table-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 14px 18px;
        border-bottom: 1px solid #e3ecf5;
        background: #f8fbff;
    }
    .display-table-search-wrap {
        position: relative;
        width: min(440px, 100%);
    }
    .display-table-search {
        width: 100%;
        height: 42px;
        border-radius: 999px;
        border: 1px solid #c9d8e8;
        padding: 0 46px 0 16px;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        color: #12263a;
        background: #fff;
    }
    .display-table-search:focus {
        outline: none;
        border-color: #1d9bf0;
        box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.16);
    }
    .display-table-search-clear {
        position: absolute;
        top: 50%;
        right: 8px;
        display: inline-flex;
        width: 28px;
        height: 28px;
        align-items: center;
        justify-content: center;
        transform: translateY(-50%);
        border: 0;
        border-radius: 999px;
        color: #64748b;
        background: transparent;
        transition: background .18s ease, color .18s ease;
    }
    .display-table-search-clear:hover,
    .display-table-search-clear:focus {
        color: #0f172a;
        background: #e8f2fb;
        outline: none;
    }
    .display-table-search-clear[hidden] {
        display: none;
    }
    .display-table-wrap {
        overflow-x: auto;
        background: #fff;
    }
    .display-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 1180px;
        table-layout: fixed;
    }
    .display-table th {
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
    .display-table td {
        padding: 12px 16px;
        border-bottom: 1px solid #edf2f8;
        font-size: var(--type-body);
        color: #334155;
        vertical-align: middle;
        background: #fff;
    }
    .display-table tbody tr:hover td {
        background: #f7fbff;
    }
    .display-table tbody tr.display-row-excluded td {
        background: #f1f5f9;
    }
    .display-table tbody tr.display-row-excluded td:not(:last-child) {
        filter: grayscale(1);
    }
    .display-sort-btn {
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
    .display-sort-btn:hover {
        background: #f2f7fd;
        color: #2f4d6a;
    }
    .display-sort-btn.is-active {
        background: #e2edf9;
        color: #24486b;
    }
    .display-sort-indicator {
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
    .display-sort-btn.is-active .display-sort-indicator {
        background: #2f6fae;
        color: #ffffff;
    }
    .display-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px 14px;
        border-top: 1px solid #dbe7f3;
        background: #f7fbff;
    }
    .display-pager {
        display: inline-flex;
        gap: 8px;
        align-items: center;
    }
    .display-page-btn {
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
    .display-page-btn:hover:not(:disabled) {
        border-color: #1d9bf0;
        color: #0f5f9f;
        background: #f0f8ff;
    }
    .display-page-btn:disabled {
        opacity: .45;
        cursor: not-allowed;
    }
    .display-row-action {
        width: 36px;
        height: 36px;
        border-radius: 9999px;
        border: 1px solid #d6dee8;
        background: #fff;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .display-row-clickable {
        cursor: pointer;
    }
    .display-empty {
        padding: 24px 16px;
        text-align: center;
        color: #5f7388;
        font-size: var(--type-body);
        border-bottom: 1px solid #edf2f8;
    }
    .display-table th:nth-child(1),
    .display-table td:nth-child(1) {
        width: 30%;
        overflow: visible;
    }
    .display-table th:nth-child(2),
    .display-table td:nth-child(2) {
        width: 22%;
    }
    .display-table th:nth-child(3),
    .display-table td:nth-child(3) {
        width: 14%;
    }
    .display-table th:nth-child(4),
    .display-table td:nth-child(4) {
        width: 10%;
    }
    .display-table th:nth-child(5),
    .display-table td:nth-child(5) {
        width: 6%;
        white-space: nowrap;
    }
    .display-table th:nth-child(6),
    .display-table td:nth-child(6) {
        width: 8%;
        text-align: center;
    }
    .display-table th:nth-child(4),
    .display-table td:nth-child(4),
    .display-table th:nth-child(5),
    .display-table td:nth-child(5) {
        text-align: center;
    }
    .display-table th:nth-child(2),
    .display-table td:nth-child(2) {
        padding-right: 20px;
        overflow: visible;
    }
    .display-table th:nth-child(3),
    .display-table td:nth-child(3),
    .display-table th:nth-child(4),
    .display-table td:nth-child(4) {
        padding-left: 12px;
        padding-right: 12px;
    }
    .display-table th:nth-child(5),
    .display-table td:nth-child(5) {
        padding-left: 10px;
        padding-right: 10px;
    }
    .display-table th:nth-child(6),
    .display-table td:nth-child(6) {
        padding-left: 12px;
        padding-right: 12px;
    }
    .display-table td {
        padding: 10px 16px;
    }
    .display-table .desktop-display-summary,
    .display-table .desktop-display-issue,
    .display-table .desktop-display-hours,
    .display-table .desktop-display-updated-block {
        min-height: auto;
        max-width: none;
    }
    .display-table .desktop-display-issue {
        overflow: visible;
    }
    .display-table .desktop-display-summary {
        gap: 2px;
        overflow: visible;
    }
    .display-table .desktop-display-title {
        font-size: var(--type-body);
        line-height: 1.25;
    }
    .display-table .desktop-display-meta {
        margin-top: 2px;
        flex-wrap: nowrap;
        gap: 4px;
        overflow: visible;
        white-space: nowrap;
    }
    .display-table .desktop-display-meta .desktop-display-tooltip {
        flex: 0 1 auto;
        min-width: 0;
        max-width: 132px;
    }
    .display-table .desktop-display-heading .desktop-display-tooltip {
        display: inline-flex;
        max-width: 100%;
        flex: 1 1 auto;
    }
    .display-table .desktop-display-meta-button {
        min-width: 0;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .display-table .desktop-display-detail {
        margin-top: 2px;
        font-size: var(--type-caption);
        line-height: 1.25;
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 1;
        overflow: hidden;
    }
    .display-table .desktop-display-issue-kicker,
    .display-table .desktop-display-hours-kicker {
        font-size: var(--type-caption);
        letter-spacing: .06em;
    }
    .display-table .desktop-display-issue-text,
    .display-table .desktop-display-hours-text {
        margin-top: 2px;
        font-size: var(--type-caption);
        line-height: 1.25;
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 1;
        overflow: hidden;
    }
    .display-table .desktop-display-issue-note,
    .display-table .desktop-display-hours-note {
        margin-top: 2px;
        font-size: var(--type-caption);
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .display-table .desktop-display-updated-date,
    .display-table .desktop-display-updated-time,
    .display-table .desktop-display-updated-label {
        font-size: var(--type-caption);
        line-height: 1.2;
    }
    .display-table .desktop-display-updated-block {
        gap: 2px;
    }
    .display-table .desktop-display-status-cell {
        justify-content: center;
    }
    .display-table .desktop-display-status-pill {
        padding: 0.28rem 0.62rem;
        font-size: var(--type-caption);
    }
    .display-table .display-row-action {
        margin-inline: auto;
    }
    @media (max-width: 1300px) {
        .display-table-controlbar {
            flex-wrap: wrap;
            align-items: stretch;
        }
        .display-controls-left {
            flex-wrap: wrap;
            width: 100%;
        }
        .display-filter-picker {
            min-width: 100%;
        }
        .display-status-group {
            width: 100%;
            justify-content: space-between;
        }
        .display-status-pill {
            flex: 1 1 0;
            padding: 0 10px;
        }
        .display-reset-btn {
            width: 100%;
            justify-content: center;
        }
    }
    @media (max-width: 768px) {
        .display-table-toolbar {
            flex-direction: column;
            align-items: stretch;
        }
        .display-table-search-wrap {
            width: 100%;
        }
        .display-table-footer {
            flex-direction: column;
            align-items: stretch;
        }
        .display-pager {
            justify-content: flex-end;
        }
        .display-table .desktop-display-meta-button {
            max-width: 100px;
        }
    }
</style>

<div class="flex flex-col gap-6 pb-8">
    <x-page-header title="{{ __('All Displays') }}" description="{{ __('Manage and monitor all diagnostic displays across facilities.') }}" icon="monitor">
        <x-slot name="actions">
            <x-export-dropdown
                id="display-export-dropdown"
                excel-url="{{ url('reports/displays?export_type=excel&type=' . $type) }}"
                pdf-url="{{ url('reports/displays?export_type=pdf&type=' . $type) }}"
                label="{{ __('Export') }}" />
        </x-slot>
    </x-page-header>

    <section class="display-directory-shell mb-10">
        <div class="directory-controls">
        <div class="display-table-controlbar">
            <div class="display-controls-left">
                <div class="display-filter-picker">
                    <button id="display-location-trigger" type="button" class="display-filter-trigger inline-flex items-center justify-between gap-2" aria-expanded="false" aria-controls="display-location-panel" aria-label="{{ __('Location') }}">
                        <span id="display-location-label" class="truncate">{{ __('All locations') }}</span>
                        <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
                    </button>
                    <div id="display-location-panel" class="display-filter-panel hidden">
                        <div id="display-location-breadcrumb" class="display-location-breadcrumb mb-2"></div>
                        <input id="display-location-search" type="search" placeholder="{{ __('Search facilities, workgroups, workstations...') }}" aria-label="{{ __('Search locations') }}" class="display-filter-search">
                        <p id="display-location-hint" class="mb-2 mt-2 text-[11px] font-medium text-slate-400"></p>
                        <div id="display-location-options" class="max-h-64 space-y-1 overflow-y-auto"></div>
                        <div id="display-location-finish" class="display-location-finish hidden">
                            <span id="display-location-finish-hint" class="min-w-0 text-[11px] leading-4 text-slate-500"></span>
                            <button id="display-location-finish-button" type="button"></button>
                        </div>
                    </div>
                </div>

                <div class="display-status-group">
                    <span id="display-status-indicator" class="display-status-indicator directory-status-indicator" aria-hidden="true"></span>
                    <button id="display-status-all" type="button" data-status="" class="display-status-pill">
                        <span class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="layers-3" class="h-4 w-4"></i>
                            <span>{{ __('All') }}</span>
                        </span>
                    </button>
                    <button id="display-status-ok" type="button" data-status="ok" class="display-status-pill">
                        <span class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="badge-check" class="h-4 w-4"></i>
                            <span>{{ __('OK') }}</span>
                        </span>
                    </button>
                    <button id="display-status-failed" type="button" data-status="failed" class="display-status-pill">
                        <span class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="triangle-alert" class="h-4 w-4"></i>
                            <span>{{ __('Not OK') }}</span>
                        </span>
                    </button>
                    <button id="display-status-past-issue" type="button" data-status="past_issue" class="display-status-pill">
                        <span class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="history" class="h-4 w-4"></i>
                            <span>{{ __('Past issue') }}</span>
                        </span>
                    </button>
                </div>
            </div>

            <div class="directory-controls-right">
            <div class="display-table-meta text-[12px] font-semibold text-slate-500" id="display-table-meta" role="status" aria-live="polite" aria-atomic="true" aria-busy="false"></div>
            <button id="reset-display-filters" type="button" class="display-reset-btn inline-flex items-center gap-2">
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                {{ __('Reset Filters') }}
            </button>
            </div>
        </div>

        <div class="display-table-toolbar">
            <div class="display-table-search-wrap">
                <input id="display-table-search" type="text" class="display-table-search" placeholder="{{ __('Search displays...') }}">
                <button id="display-table-search-clear" type="button" class="display-table-search-clear" aria-label="{{ __('Clear search') }}" hidden>
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
        </div>

        </div>

        <div class="display-table-wrap">
            <table class="display-table">
                <thead>
                    <tr>
                        <th><button type="button" data-display-sort="display_name" class="display-sort-btn"><span>{{ __('Display') }}</span><span class="display-sort-indicator" data-display-sort-indicator="display_name">↓</span></button></th>
                        <th>{{ __('Attention') }}</th>
                        <th><button type="button" data-display-sort="updated_at" class="display-sort-btn"><span>{{ __('Server last contact') }}</span><span class="display-sort-indicator" data-display-sort-indicator="updated_at">↕</span></button></th>
                        <th><button type="button" data-display-sort="status" class="display-sort-btn"><span>{{ __('Status') }}</span><span class="display-sort-indicator" data-display-sort-indicator="status">↕</span></button></th>
                        <th class="text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="displays-table-body" @display-record-saved.window="window.displaysPage?.refreshSavedDisplay($event.detail.id)"></tbody>
            </table>
        </div>

        <div class="display-table-footer">
            <div class="text-[12px] font-semibold text-slate-500" id="display-table-summary"></div>
            <div class="display-pager">
                <button id="display-page-prev" type="button" class="display-page-btn">{{ __('Previous') }}</button>
                <span id="display-page-label" class="text-[12px] font-semibold text-slate-500"></span>
                <button id="display-page-next" type="button" class="display-page-btn">{{ __('Next') }}</button>
            </div>
        </div>
    </section>
</div>

<div id="display-action-overlay" class="pointer-events-none fixed inset-0 z-[1200] hidden">
    <div id="display-action-menu" class="pointer-events-auto fixed hidden w-56 rounded-2xl border border-slate-200 bg-white p-2 shadow-[0_20px_60px_-28px_rgba(15,23,42,0.35)]">
        @if($canManageDisplays)
            <button id="display-action-edit" type="button" class="grid w-full grid-cols-[1rem_1fr] items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-sky-50 hover:text-sky-700">
                <i data-lucide="settings" class="h-4 w-4"></i>
                <span>{{ __('Display Settings') }}</span>
            </button>
            <button id="display-action-delete" type="button" class="grid w-full grid-cols-[1rem_1fr] items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                <i data-lucide="trash-2" class="h-4 w-4"></i>
                <span>{{ __('Delete Display') }}</span>
            </button>
        @endif
    </div>
</div>

<div id="display-attention-modal" data-feedback-root="details" class="fixed inset-0 z-[1300] hidden items-center justify-center bg-slate-950/40 p-6">
    <div data-feedback-surface="details" role="dialog" aria-modal="true" aria-labelledby="display-attention-title" class="flex max-h-[86vh] w-full max-w-4xl flex-col overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-[0_28px_90px_-44px_rgba(15,23,42,0.55)]">
        <div data-feedback-header class="flex shrink-0 items-start justify-between border-b border-slate-200 px-6 py-5">
            <div>
                <p id="display-attention-eyebrow" data-feedback-eyebrow class="text-[11px] font-semibold uppercase tracking-[0.24em] text-amber-500">{{ __('Attention') }}</p>
                <h3 id="display-attention-title" class="mt-2 text-2xl font-semibold text-slate-900"></h3>
                <p id="display-attention-subtitle" class="mt-2 text-sm text-slate-500"></p>
            </div>
            <button id="display-attention-close" data-feedback-close type="button" aria-label="{{ __('Close') }}" class="rounded-full border border-slate-200 p-2 text-slate-500 transition hover:bg-slate-50 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div data-feedback-body class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
            <div id="display-attention-empty" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm font-semibold text-emerald-700">
                {{ __('No attention details are available for this display.') }}
            </div>
            <div id="display-attention-body" class="display-attention-modal-card"></div>
        </div>

        <div data-feedback-actions class="flex shrink-0 justify-end gap-3 border-t border-slate-200 px-6 py-5">
            <button id="display-attention-open-display" type="button" class="inline-flex h-11 items-center rounded-2xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                {{ __('Open Display Detail') }}
            </button>
            <button id="display-attention-done" data-feedback-action="primary" type="button" class="inline-flex h-11 items-center rounded-2xl bg-sky-500 px-4 text-sm font-semibold text-white transition hover:bg-sky-400">
                {{ __('Close') }}
            </button>
        </div>
    </div>
</div>

<div id="display-edit-modal" class="fixed inset-0 z-[1300] hidden items-center justify-center bg-slate-950/40 p-6">
    <div class="flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-[0_28px_90px_-44px_rgba(15,23,42,0.55)]">
        <div class="flex shrink-0 items-start justify-between border-b border-slate-200 px-6 py-5">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-slate-400">{{ __('Display Settings') }}</p>
                <h3 class="mt-2 text-2xl font-semibold text-slate-900">{{ __('Display Settings') }}</h3>
                <p id="display-edit-subtitle" class="mt-2 text-sm text-slate-500"></p>
            </div>
            <button id="display-edit-close" type="button" class="rounded-full border border-slate-200 p-2 text-slate-500 transition hover:bg-slate-50 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <form id="display-edit-form" class="flex min-h-0 flex-1 flex-col px-6 py-6">
            <div id="display-edit-loading" class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-10 text-center text-sm text-slate-500">
                <div data-pl-skeleton="form" role="status" aria-label="{{ __('Loading display form...') }}">{{ __('Loading display form...') }}</div>
            </div>
            <div id="display-edit-error" class="hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4 text-sm text-rose-700"></div>

            <div id="display-edit-body" class="hidden min-h-0 flex-1 space-y-5 overflow-y-auto pr-1">
                <section class="rounded-[1.5rem] border border-slate-200 bg-slate-50/60 p-5">
                    <div class="space-y-5">
                        <div class="space-y-3">
                            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700">
                                <input name="exclude" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                <span>{{ __('Exclude display from testing / calibration') }}</span>
                            </label>
                            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700">
                                <input name="graphicboardOnly" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                <span>{{ __('Use graphicboard LUTs only') }}</span>
                            </label>
                            <p id="display-communication-missing" class="hidden text-xs text-slate-500">{{ __('No communication modes available for this display.') }}</p>
                            <label id="display-hardware-communication" class="hidden space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Display communication mode') }}</span>
                                <select name="hardwareCommunicationMode" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm"></select>
                            </label>
                            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700">
                                <input name="InternalSensor" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                <span>{{ __('Use internal sensor if possible') }}</span>
                            </label>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Display Model') }}</span>
                                <input id="display-model-field" name="Model" type="text" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                            </label>
                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Display Serial Number') }}</span>
                                <input id="display-serial-field" name="SerialNumber" type="text" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                            </label>

                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Display Manufacturer') }}</span>
                                <input id="display-manufacturer-field" name="Manufacturer" type="text" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                            </label>
                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Inventory Number') }}</span>
                                <input id="display-inventory-field" name="InventoryNumber" type="text" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                            </label>

                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Type of Display') }}</span>
                                <select id="display-type-field" name="TypeOfDisplay" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10"></select>
                            </label>
                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Display Technology') }}</span>
                                <select id="display-technology-field" name="DisplayTechnology" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10"></select>
                            </label>

                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Screen Size') }}</span>
                                <select id="display-size-field" name="ScreenSize" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10"></select>
                            </label>
                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Backlight Stabilization') }}</span>
                                <select id="display-backlight-field" name="BacklightStabilization" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10"></select>
                            </label>

                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Installation Date') }}</span>
                                <input id="display-installation-field" name="InstalationDate" type="date" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                            </label>
                            <label class="space-y-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Current LUT Index') }}</span>
                                <select id="display-lut-field" name="CurrentLUTIndex" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10"></select>
                            </label>

                            <div class="space-y-2 md:col-span-2">
                                <span class="block text-sm font-medium text-slate-600">{{ __('Resolution (h/v)') }}</span>
                                <div class="flex items-center gap-2">
                                    <input name="ResolutionHorizontal" type="text" class="h-11 min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                                    <span class="text-sm font-semibold text-slate-500">x</span>
                                    <input name="ResolutionVertical" type="text" class="h-11 min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                                    <span class="shrink-0 text-sm text-slate-500">{{ __('pixels') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="rounded-[1.5rem] border border-slate-200 bg-slate-50/60 p-5">
                    <div class="mb-4">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-slate-400">{{ __('Financial') }}</p>
                        <h4 class="mt-1 text-base font-semibold text-slate-900">{{ __('Lifecycle values') }}</h4>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <label class="space-y-2">
                            <span class="block text-sm font-medium text-slate-700">{{ __('Purchase Date') }}</span>
                            <input name="purchase_date" type="date" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                        </label>
                        <label class="space-y-2">
                            <span class="block text-sm font-medium text-slate-700">{{ __('Expected Replacement Date') }}</span>
                            <input name="expected_replacement_date" type="date" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                        </label>
                        <label class="space-y-2">
                            <span class="block text-sm font-medium text-slate-700">{{ __('Initial Value') }}</span>
                            <input name="initial_value" type="number" step="0.01" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                        </label>
                        <label class="space-y-2">
                            <span class="block text-sm font-medium text-slate-700">{{ __('Expected Value') }}</span>
                            <input name="expected_value" type="number" step="0.01" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                        </label>
                        <label class="space-y-2">
                            <span class="block text-sm font-medium text-slate-700">{{ __('Annual Straight Line') }}</span>
                            <input name="annual_straight_line" type="number" step="0.01" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                        </label>
                        <label class="space-y-2">
                            <span class="block text-sm font-medium text-slate-700">{{ __('Monthly Straight Line') }}</span>
                            <input name="monthly_straight_line" type="number" step="0.01" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                        </label>
                        <label class="space-y-2 xl:col-span-1">
                            <span class="block text-sm font-medium text-slate-700">{{ __('Current Value') }}</span>
                            <input name="current_value" type="number" step="0.01" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10">
                        </label>
                    </div>
                </section>

                <section class="rounded-[1.5rem] border border-slate-200 bg-slate-50/60 p-5">
                    <div class="mb-4">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-slate-400">{{ __('Firmware') }}</p>
                        <h4 class="mt-1 text-base font-semibold text-slate-900">{{ __('Firmware Updates') }}</h4>
                    </div>
                    <p class="text-sm text-slate-600">{{ __('Upload a vetted firmware bundle to the backend, then let clients pull the file for local execution.') }}</p>
                    <div id="display-firmware-current" class="hidden mt-3 flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5">
                        <i data-lucide="file" class="h-4 w-4 shrink-0 text-sky-500"></i>
                        <span id="display-firmware-name" class="truncate text-sm text-slate-700"></span>
                        <a id="display-firmware-link" href="#" target="_blank" class="ml-auto shrink-0 text-xs font-semibold text-sky-500 hover:underline">{{ __('Download') }}</a>
                    </div>
                    <div class="mt-4">
                        <input
                            type="file"
                            id="firmware_package"
                            name="firmware_package"
                            class="block w-full rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-sky-500 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-sky-400"
                        >
                    </div>
                </section>
            </div>

            <div class="mt-5 flex shrink-0 justify-end gap-3 border-t border-slate-200 pt-5">
                <button id="display-edit-cancel" type="button" class="inline-flex h-11 items-center rounded-2xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    {{ __('Cancel') }}
                </button>
                <button id="display-edit-save" type="submit" class="inline-flex h-11 items-center rounded-2xl bg-sky-500 px-4 text-sm font-semibold text-white transition hover:bg-sky-400 disabled:cursor-not-allowed disabled:opacity-60">
                    {{ __('Save Changes') }}
                </button>
            </div>
        </form>
    </div>
</div>

<div id="display-delete-modal" class="fixed inset-0 z-[1300] hidden items-center justify-center bg-slate-950/40 p-6">
    <div class="w-full max-w-lg rounded-[2rem] border border-slate-200 bg-white shadow-[0_28px_90px_-44px_rgba(15,23,42,0.55)]">
        <div class="border-b border-slate-200 px-6 py-5">
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-rose-400">{{ __('Delete Display') }}</p>
            <h3 class="mt-2 text-2xl font-semibold text-slate-900">{{ __('Delete this display?') }}</h3>
            <p class="mt-3 text-sm text-slate-500">
                {{ __('This action will permanently remove') }} <span id="display-delete-name" class="font-semibold text-slate-700"></span>.
            </p>
        </div>

        <div class="flex justify-end gap-3 px-6 py-5">
            <button id="display-delete-cancel" type="button" class="inline-flex h-11 items-center rounded-2xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                {{ __('Cancel') }}
            </button>
            <button id="display-delete-confirm" type="button" class="inline-flex h-11 items-center rounded-2xl bg-rose-500 px-4 text-sm font-semibold text-white transition hover:bg-rose-400 disabled:cursor-not-allowed disabled:opacity-60">
                {{ __('Delete Display') }}
            </button>
        </div>
    </div>
</div>

<script id="display-filters-data" type="application/json">@json($filters)</script>
<script>
(function () {
    const text = @json($displayText);
    const canManageDisplays = @json($canManageDisplays);
    const initialOpenDisplayId = Number(@json(request('display_id') ?? request('open_display_id') ?? 0)) || 0;
    let initialized = false;
    let initialDisplayModalOpened = false;
    const state = {
        config: { canChooseFacility: false, facilities: [], workgroupsByFacility: {}, workstationsByWorkgroup: {}, selectedFacilityId: '', selectedWorkgroupId: '', selectedWorkstationId: '' },
        selectedFacilityId: '',
        selectedWorkgroupId: '',
        selectedWorkstationId: '',
        defaultStatus: @json($initialDisplayStatus),
        selectedStatus: @json($initialDisplayStatus),
        sortKey: 'updated_at',
        sortOrder: 'desc',
        displayRows: [],
        displayPage: 1,
        displayLimit: 10,
        displayTotal: 0,
        displayLoading: false,
        displaySearch: '',
        displaySearchTimer: null,
        displayRequestSeq: 0,
        displayRenderedSeq: 0,
        locationSearch: '',
        locationLevel: 'facility',
        browseFacilityId: '',
        browseWorkgroupId: '',
        browseWorkstationId: '',
        actionTarget: null,
        deleteTarget: null,
        editTarget: null,
        attentionTarget: null,
    };

    const els = {};

    function init() {
        if (initialized) return;
        if (!window.Perfectlum) {
            window.setTimeout(init, 50);
            return;
        }

        initialized = true;
        try {
            state.config = JSON.parse(document.getElementById('display-filters-data')?.textContent || '{}');
        } catch (error) {
            state.config = { canChooseFacility: false, facilities: [], workgroupsByFacility: {}, workstationsByWorkgroup: {}, selectedFacilityId: '', selectedWorkgroupId: '', selectedWorkstationId: '' };
        }

        state.selectedFacilityId = state.config.selectedFacilityId || '';
        state.selectedWorkgroupId = state.config.selectedWorkgroupId || '';
        state.selectedWorkstationId = state.config.selectedWorkstationId || '';

        bindElements();
        const restorePosition = Perfectlum.bindListContext?.('display', state, els);
        portalDisplayLayersToBody();
        bindEvents();
        renderFilters();
        updateDisplaySortIndicators();
        updateSearchClearButton();
        updateExportUrls();
        loadDisplays().then(restorePosition);
        window.displaysPage = { toggleActionMenu, openEditModal, openDeleteModal, refreshSavedDisplay };
        window.openDisplayModal = function (displayId, options = {}) {
            window.dispatchEvent(new CustomEvent('open-hierarchy', {
                detail: { type: 'display', id: displayId, ...options }
            }));
        };
        if (initialOpenDisplayId > 0 && !initialDisplayModalOpened) {
            initialDisplayModalOpened = true;
            window.setTimeout(() => {
                window.openDisplayModal(initialOpenDisplayId);
                const cleanUrl = new URL(window.location.href);
                cleanUrl.searchParams.delete('display_id');
                cleanUrl.searchParams.delete('open_display_id');
                window.history.replaceState(window.history.state, document.title, `${cleanUrl.pathname}${cleanUrl.search}${cleanUrl.hash}`);
            }, 120);
        }
        window.lucide?.createIcons();
    }

    function bindElements() {
        els.locationTrigger = document.getElementById('display-location-trigger');
        els.locationLabel = document.getElementById('display-location-label');
        els.locationPanel = document.getElementById('display-location-panel');
        els.locationSearch = document.getElementById('display-location-search');
        els.locationBreadcrumb = document.getElementById('display-location-breadcrumb');
        els.locationHint = document.getElementById('display-location-hint');
        els.locationOptions = document.getElementById('display-location-options');
        els.locationFinish = document.getElementById('display-location-finish');
        els.locationFinishHint = document.getElementById('display-location-finish-hint');
        els.locationFinishButton = document.getElementById('display-location-finish-button');

        els.statusButtons = [
            document.getElementById('display-status-all'),
            document.getElementById('display-status-ok'),
            document.getElementById('display-status-failed'),
            document.getElementById('display-status-past-issue'),
        ].filter(Boolean);
        els.statusGroup = document.querySelector('.display-status-group');
        els.statusIndicator = document.getElementById('display-status-indicator');

        els.resetFilters = document.getElementById('reset-display-filters');
        els.tableSearch = document.getElementById('display-table-search');
        els.tableSearchClear = document.getElementById('display-table-search-clear');
        els.tableMeta = document.getElementById('display-table-meta');
        els.tableBody = document.getElementById('displays-table-body');
        els.tableSummary = document.getElementById('display-table-summary');
        els.pagePrev = document.getElementById('display-page-prev');
        els.pageNext = document.getElementById('display-page-next');
        els.pageLabel = document.getElementById('display-page-label');
        els.sortButtons = Array.from(document.querySelectorAll('[data-display-sort]'));

        els.actionOverlay = document.getElementById('display-action-overlay');
        els.actionMenu = document.getElementById('display-action-menu');
        els.actionEdit = document.getElementById('display-action-edit');
        els.actionDelete = document.getElementById('display-action-delete');

        els.attentionModal = document.getElementById('display-attention-modal');
        els.attentionEyebrow = document.getElementById('display-attention-eyebrow');
        els.attentionTitle = document.getElementById('display-attention-title');
        els.attentionSubtitle = document.getElementById('display-attention-subtitle');
        els.attentionClose = document.getElementById('display-attention-close');
        els.attentionDone = document.getElementById('display-attention-done');
        els.attentionOpenDisplay = document.getElementById('display-attention-open-display');
        els.attentionEmpty = document.getElementById('display-attention-empty');
        els.attentionBody = document.getElementById('display-attention-body');

        els.editModal = document.getElementById('display-edit-modal');
        els.editSubtitle = document.getElementById('display-edit-subtitle');
        els.editClose = document.getElementById('display-edit-close');
        els.editCancel = document.getElementById('display-edit-cancel');
        els.editForm = document.getElementById('display-edit-form');
        els.editBody = document.getElementById('display-edit-body');
        els.editLoading = document.getElementById('display-edit-loading');
        els.editError = document.getElementById('display-edit-error');
        els.editSave = document.getElementById('display-edit-save');
        els.firmwareCurrent = document.getElementById('display-firmware-current');
        els.firmwareName = document.getElementById('display-firmware-name');
        els.firmwareLink = document.getElementById('display-firmware-link');

        els.deleteModal = document.getElementById('display-delete-modal');
        els.deleteName = document.getElementById('display-delete-name');
        els.deleteCancel = document.getElementById('display-delete-cancel');
        els.deleteConfirm = document.getElementById('display-delete-confirm');
    }

    function portalDisplayLayersToBody() {
        const nodes = [
            els.actionOverlay,
            els.attentionModal,
            els.editModal,
            els.deleteModal,
        ].filter(Boolean);

        nodes.forEach((node) => {
            if (node.parentElement !== document.body) {
                document.body.appendChild(node);
            }
        });
    }

    function bindEvents() {
        els.locationTrigger?.addEventListener('click', toggleLocationDropdown);
        els.locationSearch?.addEventListener('input', (event) => { state.locationSearch = event.target.value || ''; renderLocationOptions(); });
        els.locationPanel?.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeDropdown();
                els.locationTrigger.focus();
            }
        });
        els.locationOptions?.addEventListener('click', onLocationOptionClick);
        els.locationBreadcrumb?.addEventListener('click', onLocationBreadcrumbClick);
        els.locationFinishButton?.addEventListener('click', applyLocationSelection);
        els.statusButtons.forEach((button) => {
            button.addEventListener('click', () => {
                state.selectedStatus = button.dataset.status || '';
                state.displayPage = 1;
                renderStatusFilter();
                updateExportUrls();
                loadDisplays();
            });
        });
        window.addEventListener('resize', () => window.requestAnimationFrame(positionDisplayStatusIndicator));
        els.resetFilters?.addEventListener('click', resetFilters);

        els.tableSearch?.addEventListener('input', (event) => {
            const value = String(event.target.value || '').trim();
            updateSearchClearButton();
            if (state.displaySearchTimer) {
                window.clearTimeout(state.displaySearchTimer);
            }
            state.displaySearchTimer = window.setTimeout(() => {
                state.displaySearch = value;
                state.displayPage = 1;
                updateExportUrls();
                loadDisplays();
            }, 260);
        });

        els.tableSearchClear?.addEventListener('click', () => {
            if (!els.tableSearch) return;

            if (state.displaySearchTimer) {
                window.clearTimeout(state.displaySearchTimer);
                state.displaySearchTimer = null;
            }

            const hadSearch = els.tableSearch.value.length > 0 || state.displaySearch.length > 0;
            els.tableSearch.value = '';
            state.displaySearch = '';
            state.displayPage = 1;
            updateSearchClearButton();
            els.tableSearch.focus();

            if (hadSearch) {
                updateExportUrls();
                loadDisplays();
            }
        });

        els.sortButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const key = button.dataset.displaySort;
                if (!key) return;
                if (state.sortKey === key) {
                    state.sortOrder = state.sortOrder === 'asc' ? 'desc' : 'asc';
                } else {
                    state.sortKey = key;
                    state.sortOrder = key === 'updated_at' ? 'desc' : 'asc';
                }
                state.displayPage = 1;
                updateDisplaySortIndicators();
                updateExportUrls();
                loadDisplays();
            });
        });

        els.pagePrev?.addEventListener('click', () => {
            if (state.displayPage <= 1 || state.displayLoading) return;
            state.displayPage -= 1;
            loadDisplays();
        });
        els.pageNext?.addEventListener('click', () => {
            const totalPages = Math.max(1, Math.ceil(state.displayTotal / state.displayLimit));
            if (state.displayPage >= totalPages || state.displayLoading) return;
            state.displayPage += 1;
            loadDisplays();
        });

        els.tableBody?.addEventListener('click', (event) => {
            const attentionButton = event.target.closest('[data-display-attention]');
            if (attentionButton) {
                event.preventDefault();
                event.stopPropagation();
                openAttentionModal(Number(attentionButton.dataset.displayId || 0), attentionButton.dataset.displayAttention || 'attention');
                return;
            }

            const actionButton = event.target.closest('[data-action="menu"]');
            if (actionButton) {
                toggleActionMenu(event, Number(actionButton.dataset.displayId || 0), decodeURIComponent(actionButton.dataset.displayName || ''), actionButton);
                return;
            }

            const row = event.target.closest('tr[data-action="open-display-row"]');
            if (!row) {
                return;
            }

            if (event.target.closest('button, a, input, select, textarea, [role="button"]')) {
                return;
            }

            const displayId = Number(row.dataset.displayId || 0);
            if (displayId > 0) {
                window.openDisplayModal(displayId);
            }
        });

        document.addEventListener('click', (event) => {
            if (!els.locationPanel.classList.contains('hidden') && !els.locationPanel.contains(event.target) && !els.locationTrigger.contains(event.target)) closeDropdown();
            const clickedToggle = event.target.closest('[data-action="menu"]');
            if (!clickedToggle && els.actionMenu && !els.actionMenu.contains(event.target)) closeActionMenu();
        });

        els.actionOverlay?.addEventListener('click', closeActionMenu);
        els.actionEdit?.addEventListener('click', () => {
            if (!state.actionTarget) return;
            openEditModal(state.actionTarget.id, state.actionTarget.name);
        });
        els.actionDelete?.addEventListener('click', () => state.actionTarget && openDeleteModal(state.actionTarget.id, state.actionTarget.name));

        els.attentionClose?.addEventListener('click', closeAttentionModal);
        els.attentionDone?.addEventListener('click', closeAttentionModal);
        els.attentionModal?.addEventListener('click', (event) => {
            if (event.target === els.attentionModal) closeAttentionModal();
        });
        els.attentionOpenDisplay?.addEventListener('click', () => {
            if (!state.attentionTarget?.id) return;
            window.openDisplayModal(state.attentionTarget.id);
        });
        els.attentionBody?.addEventListener('click', (event) => {
            const reportButton = event.target.closest('[data-display-report-id]');
            if (!reportButton) return;
            const historyId = Number(reportButton.dataset.displayReportId || 0);
            if (historyId > 0) {
                window.PerfectlumModalNavigation?.open({type:'history',id:Number(historyId)});
            }
        });

        els.editClose?.addEventListener('click', closeEditModal);
        els.editCancel?.addEventListener('click', closeEditModal);
        els.editModal?.addEventListener('click', (event) => {
            if (event.target === els.editModal) closeEditModal();
        });
        els.editForm?.addEventListener('submit', submitEditForm);

        els.deleteCancel?.addEventListener('click', closeDeleteModal);
        els.deleteConfirm?.addEventListener('click', confirmDelete);
        els.deleteModal?.addEventListener('click', (event) => {
            if (event.target === els.deleteModal) closeDeleteModal();
        });
    }

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function updateSearchClearButton() {
        if (!els.tableSearchClear || !els.tableSearch) return;

        if (String(els.tableSearch.value || '').length > 0) {
            els.tableSearchClear.removeAttribute('hidden');
        } else {
            els.tableSearchClear.setAttribute('hidden', 'hidden');
        }
    }

    function getFacilityOptions() {
        return Array.isArray(state.config.facilities) ? state.config.facilities : [];
    }

    function getWorkgroupOptions() {
        if (!state.selectedFacilityId) return [];
        return Array.isArray(state.config.workgroupsByFacility?.[String(state.selectedFacilityId)]) ? state.config.workgroupsByFacility[String(state.selectedFacilityId)] : [];
    }

    function getWorkstationOptions() {
        if (!state.selectedWorkgroupId) return [];
        return Array.isArray(state.config.workstationsByWorkgroup?.[String(state.selectedWorkgroupId)]) ? state.config.workstationsByWorkgroup[String(state.selectedWorkgroupId)] : [];
    }

    function findOptionLabel(options, value, fallback) {
        const match = options.find((item) => String(item.id) === String(value));
        return match?.name || fallback;
    }

    function renderFilters() {
        const facilities = getFacilityOptions();
        const workgroups = getWorkgroupOptions();
        const workstations = getWorkstationOptions();
        const path = [
            state.selectedFacilityId ? findOptionLabel(facilities, state.selectedFacilityId, text.selectFacility) : '',
            state.selectedWorkgroupId ? findOptionLabel(workgroups, state.selectedWorkgroupId, text.selectWorkgroup) : '',
            state.selectedWorkstationId ? findOptionLabel(workstations, state.selectedWorkstationId, text.selectWorkstation) : '',
        ].filter(Boolean);
        els.locationTrigger.disabled = !state.config.canChooseFacility && !workgroups.length;
        els.locationLabel.textContent = !state.config.canChooseFacility && !state.selectedWorkgroupId && !state.selectedWorkstationId
            ? @json(__('All workgroups')) : path.length ? path[path.length - 1] : text.allLocations;
        els.locationTrigger.title = path.length ? path.join(' / ') : text.allLocations;
        renderLocationOptions();
        renderStatusFilter();
    }

    function renderStatusFilter() {
        els.statusButtons.forEach((button) => {
            const status = button.dataset.status || '';
            const active = status === (state.selectedStatus || '');
            button.className = 'display-status-pill';
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            if (active) {
                if (status === 'ok') {
                    button.classList.add('is-active-ok');
                } else if (status === 'failed') {
                    button.classList.add('is-active-failed');
                } else if (status === 'past_issue') {
                    button.classList.add('is-active-past-issue');
                } else {
                    button.classList.add('is-active-all');
                }
                return;
            }
        });

        window.lucide?.createIcons();
        window.requestAnimationFrame(() => {
            positionDisplayStatusIndicator();
            els.statusGroup?.classList.add('is-ready');
        });
    }

    function positionDisplayStatusIndicator() {
        const active = els.statusButtons.find((button) => button.getAttribute('aria-pressed') === 'true');
        if (!active || !els.statusIndicator) return;
        els.statusIndicator.style.width = `${active.offsetWidth}px`;
        els.statusIndicator.style.transform = `translate3d(${active.offsetLeft}px, 0, 0)`;
    }

    function getWorkgroupsForFacility(facilityId) {
        const options = state.config.workgroupsByFacility?.[String(facilityId)];
        return Array.isArray(options) ? options : [];
    }

    function getWorkstationsForWorkgroup(workgroupId) {
        const options = state.config.workstationsByWorkgroup?.[String(workgroupId)];
        return Array.isArray(options) ? options : [];
    }

    function locationOption(item, isSelected = false) {
        const facilityId = Perfectlum.escapeHtml(String(item.facilityId || ''));
        const workgroupId = Perfectlum.escapeHtml(String(item.workgroupId || ''));
        const workstationId = Perfectlum.escapeHtml(String(item.workstationId || ''));
        const attrs = `data-location-type="${item.type}" data-facility-id="${facilityId}" data-workgroup-id="${workgroupId}" data-workstation-id="${workstationId}"`;
        const canBrowse = item.type === 'facility' ? getWorkgroupsForFacility(item.facilityId).length > 0 : item.type === 'workgroup' && getWorkstationsForWorkgroup(item.workgroupId).length > 0;
        return `<div class="display-location-option ${isSelected ? 'is-selected' : ''}">
            <button type="button" data-location-action="select" ${attrs} title="${Perfectlum.escapeHtml(item.name)}">
                <span class="min-w-0">
                    <span class="block truncate text-[12px] font-semibold text-slate-700">${Perfectlum.escapeHtml(item.name)}</span>
                    ${item.path ? `<span class="block truncate text-[10px] text-slate-500">${Perfectlum.escapeHtml(item.path)}</span>` : ''}
                </span>
                ${canBrowse ? '<span aria-hidden="true" class="shrink-0 text-slate-400">›</span>' : ''}
            </button>
        </div>`;
    }

    function renderLocationOptions() {
        const facilityName = findOptionLabel(getFacilityOptions(), state.browseFacilityId, text.selectFacility);
        const workgroupName = findOptionLabel(getWorkgroupsForFacility(state.browseFacilityId), state.browseWorkgroupId, text.selectWorkgroup);
        const crumb = [];
        if (state.config.canChooseFacility) crumb.push(`<button type="button" data-browse-level="facility">${Perfectlum.escapeHtml(text.allFacilities)}</button>`);
        if (state.browseFacilityId) crumb.push(`<span class="text-slate-300">›</span><button type="button" data-browse-level="workgroup">${Perfectlum.escapeHtml(facilityName)}</button>`);
        if (state.browseWorkgroupId) crumb.push(`<span class="text-slate-300">›</span><button type="button" data-browse-level="workstation">${Perfectlum.escapeHtml(workgroupName)}</button>`);
        els.locationBreadcrumb.innerHTML = crumb.join('') || `<span class="px-1 text-[11px] font-bold text-slate-600">${Perfectlum.escapeHtml(text.location)}</span>`;

        const query = state.locationSearch.trim().toLocaleLowerCase();
        let options = [];
        if (query) {
            const facilities = state.config.canChooseFacility ? getFacilityOptions() : getFacilityOptions().filter((item) => String(item.id) === String(state.selectedFacilityId));
            facilities.forEach((facility) => {
                const facilityId = String(facility.id);
                if (state.config.canChooseFacility && facility.name.toLocaleLowerCase().includes(query)) options.push({ type: 'facility', facilityId, name: facility.name, path: text.facility });
                getWorkgroupsForFacility(facilityId).forEach((workgroup) => {
                    const workgroupId = String(workgroup.id);
                    if (workgroup.name.toLocaleLowerCase().includes(query)) options.push({ type: 'workgroup', facilityId, workgroupId, name: workgroup.name, path: facility.name });
                    getWorkstationsForWorkgroup(workgroupId).forEach((workstation) => {
                        if (workstation.name.toLocaleLowerCase().includes(query)) options.push({ type: 'workstation', facilityId, workgroupId, workstationId: String(workstation.id), name: workstation.name, path: `${facility.name} / ${workgroup.name}` });
                    });
                });
            });
        } else if (state.locationLevel === 'facility' && state.config.canChooseFacility) {
            options = [{ type: 'facility', facilityId: '', name: text.allLocations }, ...getFacilityOptions().map((item) => ({ type: 'facility', facilityId: String(item.id), name: item.name }))];
        } else if (state.locationLevel === 'workgroup' || !state.config.canChooseFacility && state.locationLevel === 'facility') {
            const facilityId = state.browseFacilityId || state.selectedFacilityId;
            options = [{ type: 'workgroup', facilityId, workgroupId: '', name: text.allWorkgroups }, ...getWorkgroupsForFacility(facilityId).map((item) => ({ type: 'workgroup', facilityId, workgroupId: String(item.id), name: item.name }))];
        } else {
            options = [{ type: 'workstation', facilityId: state.browseFacilityId, workgroupId: state.browseWorkgroupId, workstationId: '', name: text.allWorkstations }, ...getWorkstationsForWorkgroup(state.browseWorkgroupId).map((item) => ({ type: 'workstation', facilityId: state.browseFacilityId, workgroupId: state.browseWorkgroupId, workstationId: String(item.id), name: item.name }))];
        }
        els.locationHint.textContent = options.length ? `${options.length} ${options.length === 1 ? text.option : text.options}` : text.noOptionsFound;
        els.locationOptions.innerHTML = options.length ? options.map((item) => locationOption(item,
            item.type === 'facility' && String(item.facilityId) === String(state.browseFacilityId) && !state.browseWorkgroupId ||
            item.type === 'workgroup' && String(item.workgroupId) === String(state.browseWorkgroupId) && !state.browseWorkstationId && String(item.facilityId) === String(state.browseFacilityId) ||
            item.type === 'workstation' && String(item.workstationId) === String(state.browseWorkstationId) && String(item.workgroupId) === String(state.browseWorkgroupId)
        )).join('') : `<div class="rounded-lg bg-slate-50 px-3 py-3 text-sm text-slate-500">${Perfectlum.escapeHtml(text.noOptionsFound)}</div>`;
        const atFacilityScope = state.locationLevel === 'workgroup' && Boolean(state.browseFacilityId);
        const atWorkgroupScope = state.locationLevel === 'workstation' && Boolean(state.browseWorkgroupId);
        const atAllLocations = state.locationLevel === 'facility' && state.config.canChooseFacility;
        els.locationFinish.classList.toggle('hidden', !atFacilityScope && !atWorkgroupScope && !atAllLocations);
        els.locationFinishHint.textContent = atAllLocations ? text.chooseFacilityToContinue :
            atFacilityScope ? text.chooseWorkgroupToContinue :
            state.browseWorkstationId ? text.readyToApply : text.chooseWorkstationToContinue;
        els.locationFinishButton.textContent = atAllLocations ? text.useAllLocations :
            atFacilityScope ? text.useFacility :
            state.browseWorkstationId ? text.useWorkstation : text.useWorkgroup;
    }

    function onLocationOptionClick(event) {
        const button = event.target.closest('button[data-location-action]');
        if (!button) return;
        event.stopPropagation();
        const { locationType, facilityId, workgroupId, workstationId } = button.dataset;
        state.browseFacilityId = facilityId || '';
        state.browseWorkgroupId = locationType === 'facility' ? '' : workgroupId || '';
        state.browseWorkstationId = locationType === 'workstation' ? workstationId || '' : '';
        if (locationType === 'facility') state.locationLevel = state.browseFacilityId ? 'workgroup' : 'facility';
        else if (locationType === 'workgroup') state.locationLevel = state.browseWorkgroupId ? 'workstation' : 'workgroup';
        else state.locationLevel = 'workstation';
        state.locationSearch = '';
        els.locationSearch.value = '';
        renderLocationOptions();
        els.locationSearch.focus();
    }

    function applyLocationSelection() {
        state.selectedFacilityId = state.config.canChooseFacility ? (state.locationLevel === 'facility' ? '' : state.browseFacilityId) : state.config.selectedFacilityId || state.browseFacilityId;
        state.selectedWorkgroupId = state.locationLevel === 'workstation' ? state.browseWorkgroupId : '';
        state.selectedWorkstationId = state.locationLevel === 'workstation' ? state.browseWorkstationId : '';
        state.displayPage = 1;
        closeDropdown();
        renderFilters();
        updateExportUrls();
        loadDisplays();
        els.locationTrigger.focus();
    }

    function onLocationBreadcrumbClick(event) {
        const button = event.target.closest('button[data-browse-level]');
        if (!button) return;
        event.stopPropagation();
        state.locationLevel = button.dataset.browseLevel;
        if (state.locationLevel === 'facility') {
            state.browseFacilityId = '';
            state.browseWorkgroupId = '';
            state.browseWorkstationId = '';
        } else if (state.locationLevel === 'workgroup') {
            state.browseWorkgroupId = '';
            state.browseWorkstationId = '';
        }
        state.locationSearch = '';
        els.locationSearch.value = '';
        renderLocationOptions();
        els.locationSearch.focus();
    }

    function toggleLocationDropdown() {
        if (els.locationTrigger.disabled) return;
        if (!els.locationPanel.classList.contains('hidden')) {
            closeDropdown();
            return;
        }
        state.browseFacilityId = state.selectedFacilityId;
        state.browseWorkgroupId = state.selectedWorkgroupId;
        state.browseWorkstationId = state.selectedWorkstationId;
        state.locationLevel = state.selectedWorkgroupId ? 'workstation' : state.selectedFacilityId ? 'workgroup' : 'facility';
        state.locationSearch = '';
        els.locationSearch.value = '';
        renderLocationOptions();
        els.locationPanel.classList.remove('hidden');
        els.locationTrigger.setAttribute('aria-expanded', 'true');
        els.locationSearch.focus();
    }

    function closeDropdown() {
        els.locationPanel.classList.add('hidden');
        els.locationTrigger.setAttribute('aria-expanded', 'false');
        state.locationSearch = '';
        els.locationSearch.value = '';
    }

    function resetFilters() {
        state.selectedFacilityId = state.config.canChooseFacility ? '' : (getFacilityOptions()[0] ? String(getFacilityOptions()[0].id) : '');
        state.selectedWorkgroupId = '';
        state.selectedWorkstationId = '';
        state.selectedStatus = state.defaultStatus || '';
        state.locationSearch = '';
        state.displaySearch = '';
        state.displayPage = 1;
        if (els.locationSearch) els.locationSearch.value = '';
        if (els.tableSearch) els.tableSearch.value = '';
        if (state.displaySearchTimer) {
            window.clearTimeout(state.displaySearchTimer);
            state.displaySearchTimer = null;
        }
        updateSearchClearButton();
        closeDropdown();
        renderFilters();
        updateExportUrls();
        loadDisplays();
    }

    function buildDisplaysUrl(extra = {}) {
        const url = new URL('/api/displays', window.location.origin);
        const params = {
            type: state.selectedStatus || '',
            include_excluded: state.selectedStatus ? '' : '1',
            facility_id: state.selectedFacilityId || '',
            workgroup_id: state.selectedWorkgroupId || '',
            workstation_id: state.selectedWorkstationId || '',
            sort: state.sortKey || 'updated_at',
            order: state.sortOrder || 'desc',
            search: state.displaySearch || '',
            page: state.displayPage,
            limit: state.displayLimit,
            ...extra,
        };

        Object.entries(params).forEach(([key, value]) => {
            if (value !== undefined && value !== null && value !== '') {
                url.searchParams.set(key, value);
            } else {
                url.searchParams.delete(key);
            }
        });

        return `${url.pathname}${url.search}`;
    }

    function buildDisplaysExportUrl(exportType) {
        const url = new URL('/reports/displays', window.location.origin);
        const params = {
            export_type: exportType,
            type: state.selectedStatus || '',
            facility_id: state.selectedFacilityId || '',
            workgroup_id: state.selectedWorkgroupId || '',
            workstation_id: state.selectedWorkstationId || '',
            sort: state.sortKey || 'updated_at',
            order: state.sortOrder || 'desc',
            search: state.displaySearch || '',
        };

        Object.entries(params).forEach(([key, value]) => {
            if (value !== undefined && value !== null && value !== '') {
                url.searchParams.set(key, value);
            } else {
                url.searchParams.delete(key);
            }
        });

        return `${url.pathname}${url.search}`;
    }

    function updateExportUrls() {
        const exportDropdown = document.getElementById('display-export-dropdown');
        const exportExcel = exportDropdown?.querySelector('[data-export-kind="excel"]');
        const exportPdf = exportDropdown?.querySelector('[data-export-kind="pdf"]');

        if (exportExcel) {
            exportExcel.href = buildDisplaysExportUrl('excel');
        }

        if (exportPdf) {
            exportPdf.href = buildDisplaysExportUrl('pdf');
        }
    }

    function extractErrorText(errors) {
        if (!Array.isArray(errors) || !errors.length) {
            return '';
        }

        const latest = errors[errors.length - 1];
        if (typeof latest === 'string') {
            return latest;
        }

        if (latest && typeof latest === 'object') {
            return latest.text || latest.error || latest.message || latest.name || '';
        }

        return '';
    }

    function renderHierarchyMetaButton(type, id, label) {
        if (!label || label === '-') {
            return '';
        }

        const badgeByType = {
            facility: 'F',
            workgroup: 'WG',
            workstation: 'WS',
        };
        const badge = badgeByType[type] || '';

        return `
            <span class="desktop-display-tooltip">
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-hierarchy',{detail:{type:'${type}',id:${Number(id) || 0}}}))" class="desktop-display-meta-button">
                    <span class="desktop-display-meta-badge">${Perfectlum.escapeHtml(badge)}</span>
                    <span class="desktop-display-meta-label">${Perfectlum.escapeHtml(label)}</span>
                </button>
                <span class="desktop-display-tooltip-bubble" role="tooltip">${Perfectlum.escapeHtml(label)}</span>
            </span>
        `;
    }

    function buildUniqueTextParts(parts = []) {
        const seen = new Set();

        return parts.filter((part) => {
            const value = String(part || '').trim();
            if (!value || value === '-') {
                return false;
            }

            const key = value.toLowerCase();
            if (seen.has(key)) {
                return false;
            }

            seen.add(key);
            return true;
        });
    }

    function isDisplayHealthy(item) {
        return Number(item.status || 0) === 1;
    }

    function renderDisplayOverviewCell(item) {
        const healthy = isDisplayHealthy(item);
        const workstation = renderHierarchyMetaButton('workstation', item.wsId, item.wsName);
        const workgroup = renderHierarchyMetaButton('workgroup', item.wgId, item.wgName);
        const facility = renderHierarchyMetaButton('facility', item.facId, item.facName);
        const contextParts = [workstation, workgroup, facility].filter(Boolean);
        const detailParts = buildUniqueTextParts([
            item.location && String(item.location).trim().toLowerCase() !== String(item.facName || '').trim().toLowerCase() ? item.location : '',
        ]);

        return `
            <div class="desktop-display-summary">
                <div class="desktop-display-heading">
                    <span class="desktop-display-kicker-dot ${healthy ? 'healthy' : 'alert'}"></span>
                    <span class="desktop-display-tooltip">
                        <a href="{{ url('displays') }}/${Number(item.id)}" class="desktop-display-title text-left">
                            ${Perfectlum.displayIdentity(item.displayName)}
                        </a>
                        <span class="desktop-display-tooltip-bubble" role="tooltip">${Perfectlum.escapeHtml(item.displayName)}</span>
                    </span>
                </div>
                ${contextParts.length ? `
                    <div class="desktop-display-meta">
                        ${contextParts.join('<span class="desktop-display-separator">•</span>')}
                    </div>
                ` : ''}
                ${detailParts.length ? `
                    <div class="desktop-display-detail ${healthy ? '' : 'problem'}">
                        ${Perfectlum.escapeHtml(detailParts.join(' • '))}
                    </div>
                ` : ''}
            </div>
        `;
    }

    function normalizeAttentionDetails(details) {
        return (Array.isArray(details) ? details : [])
            .map((detail) => String(detail || '').trim())
            .filter(Boolean);
    }

    function buildDisplayAttentionItems(item, kind) {
        const baseItems = Array.isArray(item.attentionItems) && item.attentionItems.length
            ? item.attentionItems
            : (Array.isArray(item.unresolvedHistoryItems) ? item.unresolvedHistoryItems : []);

        const mapped = baseItems.map((entry) => ({
            title: String(entry?.title || '').trim(),
            details: normalizeAttentionDetails(entry?.details),
            historyId: Number(entry?.historyId || 0) || null,
            performedAt: String(entry?.performedAt || '').trim(),
        })).filter((entry) => entry.title !== '');

        if (kind === 'latest_failed') {
            const latestTitle = String(item.latestFailedHistoryName || item.attentionText || '').replace(/^Current failed test:\s*/i, '').trim();
            const latestDetail = String(item.latestFailedCheckText || '').trim();
            const latestDate = String(item.latestFailedHistoryAt || '').trim();
            if (latestTitle || latestDetail) {
                return [{
                    title: latestTitle || latestDetail,
                    details: latestDetail && latestDetail !== latestTitle ? [latestDetail] : [],
                    historyId: mapped[0]?.historyId || null,
                    performedAt: latestDate || mapped[0]?.performedAt || '',
                }];
            }
        }

        return mapped;
    }

    function renderAttentionDetailItems(details) {
        if (!details.length) {
            return `
                <div class="display-attention-detail-item">
                    <span>${Perfectlum.escapeHtml(text.noAlertDetail || 'No detail recorded')}</span>
                    <span class="display-attention-status">Not OK</span>
                </div>
            `;
        }

        return details.map((detail) => `
            <div class="display-attention-detail-item">
                <span>${Perfectlum.escapeHtml(detail)}</span>
                <span class="display-attention-status">Not OK</span>
            </div>
        `).join('');
    }

    function openAttentionModal(displayId, kind = 'attention') {
        const item = state.displayRows.find((row) => Number(row.id || 0) === Number(displayId || 0));
        if (!item || !els.attentionModal) {
            return;
        }

        const isPast = kind === 'past_issue';
        const items = buildDisplayAttentionItems(item, isPast ? 'past_issue' : 'latest_failed');
        state.attentionTarget = item;

        if (els.attentionEyebrow) {
            els.attentionEyebrow.textContent = isPast ? 'Past Issue' : 'Latest Failed';
            els.attentionEyebrow.classList.toggle('text-amber-500', isPast);
            els.attentionEyebrow.classList.toggle('text-rose-500', !isPast);
        }
        if (els.attentionTitle) els.attentionTitle.textContent = item.displayName || '-';
        if (els.attentionSubtitle) {
            els.attentionSubtitle.textContent = [item.facName, item.wgName, item.wsName].filter(Boolean).join(' • ');
        }

        if (els.attentionEmpty) {
            els.attentionEmpty.classList.toggle('hidden', items.length > 0);
        }
        if (els.attentionBody) {
            els.attentionBody.classList.toggle('hidden', items.length === 0);
            els.attentionBody.innerHTML = items.map((entry) => {
                const titleHtml = entry.historyId
                    ? `<button type="button" class="display-attention-task-link" data-display-report-id="${entry.historyId}">${Perfectlum.escapeHtml(entry.title)}</button>`
                    : `<div class="display-attention-task-link">${Perfectlum.escapeHtml(entry.title)}</div>`;
                const dateHtml = entry.performedAt && entry.performedAt !== '-'
                    ? `<div class="mt-1 text-[11px] font-semibold text-slate-500">${Perfectlum.escapeHtml(entry.performedAt)}</div>`
                    : '';

                return `
                    <div class="display-attention-modal-row">
                        <div>
                            ${titleHtml}
                            ${dateHtml}
                        </div>
                        <div class="display-attention-detail-list">
                            ${renderAttentionDetailItems(entry.details)}
                        </div>
                    </div>
                `;
            }).join('');
        }

        els.attentionModal.classList.remove('hidden');
        els.attentionModal.classList.add('flex');
        window.lucide?.createIcons();
    }

    function closeAttentionModal() {
        if (!els.attentionModal) return;
        els.attentionModal.classList.add('hidden');
        els.attentionModal.classList.remove('flex');
        state.attentionTarget = null;
    }

    function renderDisplayIssueCell(item) {
        if (item.excluded) return '<span aria-hidden="true">—</span>';
        const healthy = isDisplayHealthy(item);
        const attentionText = String(item.attentionText || '').trim();
        const attentionMode = String(item.attentionMode || '').trim();
        const hasPastIssue = healthy && attentionMode === 'past_issue' && attentionText !== '';
        const issueText = extractErrorText(item.errors);
        const failedCheckText = String(item.latestFailedCheckText || '').trim();
        const failedHistoryText = String(item.latestFailedHistoryName || '').trim();
        const connection = displayConnection(item);
        const connectionState = connection.label;
        const detailParts = buildUniqueTextParts([
            item.location && String(item.location).trim().toLowerCase() !== String(item.facName || '').trim().toLowerCase() ? item.location : '',
            connectionState,
        ]);

        if (!healthy && attentionMode === 'placeholder') {
            return `
                <div class="desktop-display-issue">
                    <div class="desktop-display-issue-text placeholder">
                        ${Perfectlum.escapeHtml(attentionText || text.noAlertDetail)}
                    </div>
                </div>
            `;
        }

        if (!healthy && !issueText && !failedCheckText && !failedHistoryText) {
            return `
                <div class="desktop-display-issue">
                    <div class="desktop-display-issue-text placeholder">
                        ${Perfectlum.escapeHtml(text.noAlertDetail)}
                    </div>
                </div>
            `;
        }

        const primary = hasPastIssue
            ? attentionText
            : (healthy
                ? text.noActiveIssue
                : (attentionText || issueText || failedCheckText || failedHistoryText));
        const kicker = hasPastIssue
            ? 'Past issue'
            : (healthy
                ? text.liveState
                : ({
                    live: text.latestIssue,
                    failed_check: text.latestFailedCheck,
                    failed_history: text.latestFailedRun,
                }[attentionMode] || (issueText
                    ? text.latestIssue
                    : (failedCheckText ? text.latestFailedCheck : text.latestFailedRun))));
        const note = detailParts.map((part) => part === connectionState
            ? `<span data-display-connection-id="${Number(item.id || 0)}" title="${Perfectlum.escapeHtml(connection.explanation)}">${Perfectlum.escapeHtml(part)}</span>`
            : Perfectlum.escapeHtml(part)).join(' • ');

        const issueTooltip = primary
            ? `<span class="desktop-display-issue-tooltip-bubble" role="tooltip">${Perfectlum.escapeHtml(primary)}</span>`
            : '';
        const actionKind = hasPastIssue
            ? 'past_issue'
            : (!healthy && ['failed_check', 'failed_history'].includes(attentionMode) ? 'latest_failed' : '');
        const issueContent = `
            <span class="desktop-display-issue-tooltip" tabindex="0" aria-label="${Perfectlum.escapeHtml(primary)}">
                <div class="desktop-display-issue-text ${hasPastIssue ? 'past' : (healthy ? 'muted' : '')}">
                    ${Perfectlum.escapeHtml(primary)}
                </div>
                ${issueTooltip}
            </span>
        `;

        return `
            <div class="desktop-display-issue">
                ${!healthy || hasPastIssue ? `<div class="desktop-display-issue-kicker ${hasPastIssue ? 'past' : (healthy ? 'healthy' : 'alert')}">
                    ${Perfectlum.escapeHtml(kicker)}
                </div>` : ''}
                ${actionKind
                    ? `<button type="button" class="desktop-display-issue-button" data-display-attention="${actionKind}" data-display-id="${Number(item.id || 0)}">${issueContent}</button>`
                    : issueContent}
                ${note ? `<div class="desktop-display-issue-note">${note}</div>` : ''}
            </div>
        `;
    }

    function renderDisplayHoursCell(item) {
        const hasHours = item.latestHoursDuration !== null && item.latestHoursDuration !== undefined && item.latestHoursDuration !== '';
        const primary = hasHours ? (item.latestHoursFormatted || '-') : text.noHoursData;
        const runtimeSyncedAt = item.latestHoursSyncedAt || item.latestHoursAt;
        const note = runtimeSyncedAt && runtimeSyncedAt !== '-'
            ? `${text.hoursSync}: ${runtimeSyncedAt}`
            : text.noHoursSync;

        return `
            <div class="desktop-display-hours">
                <div class="desktop-display-hours-kicker">${Perfectlum.escapeHtml(text.runningHours)}</div>
                <div class="desktop-display-hours-text ${hasHours ? '' : 'empty'}">${Perfectlum.escapeHtml(primary)}</div>
                <div class="desktop-display-hours-note">${Perfectlum.escapeHtml(note)}</div>
            </div>
        `;
    }

    function renderUpdatedCell(value) {
        const payload = value && typeof value === 'object'
            ? value
            : { mode: 'activity', updatedAt: value };

        if (payload.mode === 'none') {
            return `
                <div class="desktop-display-updated-block">
                    <span class="desktop-display-updated-date empty">${Perfectlum.escapeHtml(text.noRecordedActivity)}</span>
                </div>
            `;
        }

        const raw = String(payload.mode === 'created' ? (payload.createdAt || payload.updatedAt || '') : (payload.updatedAt || '')).trim();
        const normalized = raw || '-';
        const match = normalized.match(/^(.*)\s(\d{2}:\d{2})$/);
        const date = match ? match[1] : normalized;
        const time = match ? match[2] : '';
        const label = payload.mode === 'created' ? `${text.added} - ` : '';
        const dateLine = `${label}${date || '-'}`;

        return `
            <div class="desktop-display-updated-block">
                <span class="desktop-display-updated-date">${Perfectlum.escapeHtml(dateLine)}</span>
                ${time ? `<span class="desktop-display-updated-time">${Perfectlum.escapeHtml(time)}</span>` : ''}
            </div>
        `;
    }

    function renderStatusCell(item) {
        if (item.excluded) {
            return `<div class="desktop-display-status-cell"><span class="desktop-display-status-pill excluded">${Perfectlum.escapeHtml(text.excluded)}</span></div>`;
        }
        const healthy = isDisplayHealthy(item);
        const detail = String(item.attentionText || '').trim() || text.noAlertDetail;

        return `
            <div class="desktop-display-status-cell">
                <span class="desktop-display-status-pill ${healthy ? 'success' : 'danger'}" ${healthy ? '' : `tabindex="0" aria-label="${Perfectlum.escapeHtml(detail)}"`}>
                    ${Perfectlum.escapeHtml(healthy ? 'OK' : 'Not OK')}
                    ${healthy ? '' : `<span class="desktop-display-status-tooltip" role="tooltip">${Perfectlum.escapeHtml(detail)}</span>`}
                </span>
            </div>
        `;
    }

    function updateDisplaySortIndicators() {
        document.querySelectorAll('[data-display-sort]').forEach((button) => {
            const key = button.getAttribute('data-display-sort');
            button.classList.toggle('is-active', key === state.sortKey);
        });
        document.querySelectorAll('[data-display-sort-indicator]').forEach((node) => {
            const key = node.getAttribute('data-display-sort-indicator');
            if (key === state.sortKey) {
                node.textContent = state.sortOrder === 'asc' ? '↑' : '↓';
            } else {
                node.textContent = '↕';
            }
        });
    }

    function renderDisplayPager() {
        const totalPages = Math.max(1, Math.ceil(state.displayTotal / state.displayLimit));
        const current = Math.min(state.displayPage, totalPages);
        if (els.pageLabel) {
            els.pageLabel.textContent = `${text.page || 'Page'} ${current} / ${totalPages}`;
        }
        if (els.pagePrev) els.pagePrev.disabled = state.displayLoading || current <= 1;
        if (els.pageNext) els.pageNext.disabled = state.displayLoading || current >= totalPages;

        const from = state.displayTotal === 0 ? 0 : ((current - 1) * state.displayLimit) + 1;
        const to = Math.min(state.displayTotal, current * state.displayLimit);
        if (els.tableSummary) {
            els.tableSummary.textContent = `${text.showing || 'Showing'} ${from}-${to} ${text.of || 'of'} ${state.displayTotal} ${text.results || 'results'}`;
        }
        if (els.tableMeta) {
            els.tableMeta.textContent = state.displayLoading
                ? `${state.displayRenderedSeq ? text.updatingResults : text.loading}`
                : `${state.displayTotal} ${text.results || 'results'}`;
            els.tableMeta.classList.toggle('is-loading', state.displayLoading);
            els.tableMeta.setAttribute('aria-busy', state.displayLoading ? 'true' : 'false');
        }
    }

    function displayConnection(item) {
        const connection = item.connection || {};
        const elapsed = Math.max(0, Date.now() / 1000 - Number(item.connectionReceivedAt || Date.now() / 1000));
        const expired = connection.state === 'online' && Number(connection.deadline) > 0
            && Number(connection.serverNow) + elapsed > Number(connection.deadline);
        const connectionState = expired ? 'offline' : (connection.state || 'unknown');
        return {
            label: ({ online: text.online, offline: text.offline, unknown: text.unknown })[connectionState] || text.unknown,
            explanation: expired ? text.missedSync : String(connection.explanation || ''),
        };
    }

    function refreshDisplayConnectionLabels() {
        if (!els.tableBody || state.displayLoading) return;
        const rows = new Map(state.displayRows.map((item) => [Number(item.id), item]));
        els.tableBody.querySelectorAll('[data-display-connection-id]').forEach((node) => {
            const item = rows.get(Number(node.dataset.displayConnectionId));
            if (!item) return;
            const connection = displayConnection(item);
            node.textContent = connection.label;
            node.title = connection.explanation;
        });
    }

    window.setInterval(refreshDisplayConnectionLabels, 60000);

    function mapDisplayRows(rows) {
        return rows.map((r) => ({
            id: r.id,
            displayName: r.displayName,
            wsName: r.wsName,
            wsId: r.wsId,
            wgName: r.wgName,
            wgId: r.wgId,
            facName: r.facName,
            facId: r.facId,
            status: r.status,
            excluded: Boolean(r.excluded),
            connected: r.connected,
            connection: r.connection || null,
            connectionReceivedAt: Date.now() / 1000,
            location: r.location,
            updatedAt: r.lastContactAt ?? r.updatedAt,
            createdAt: r.createdAt,
            latestActivityMode: r.latestActivityMode || r.latestActivitySource || 'activity',
            errors: r.errors,
            attentionText: r.attentionText,
            attentionMode: r.attentionMode,
            attentionItems: Array.isArray(r.attentionItems) ? r.attentionItems : [],
            hasPastIssue: Boolean(r.hasPastIssue),
            pastIssueText: r.pastIssueText,
            latestFailedCheckText: r.latestFailedCheckText,
            latestFailedHistoryName: r.latestFailedHistoryName,
            latestFailedHistoryAt: r.latestFailedHistoryAt,
            latestHoursDuration: r.latestHoursDuration,
            latestHoursFormatted: r.latestHoursFormatted,
            latestHoursAt: r.latestHoursAt,
            latestHoursSyncedAt: r.latestHoursSyncedAt,
            unresolvedTestsCount: r.unresolvedTestsCount,
            unresolvedHistoryItems: Array.isArray(r.unresolvedHistoryItems) ? r.unresolvedHistoryItems : [],
        }));
    }

    function renderDisplayRows() {
        if (!els.tableBody) return;
        if (state.displayLoading) {
            els.tableBody.innerHTML = `<tr><td colspan="5" class="display-empty"><div data-pl-skeleton="table" role="status" aria-label="${Perfectlum.escapeHtml(text.loading || 'Loading...')}">${Perfectlum.escapeHtml(text.loading || 'Loading...')}</div></td></tr>`;
            return;
        }

        if (!state.displayRows.length) {
            els.tableBody.innerHTML = `<tr><td colspan="5" class="display-empty">${Perfectlum.escapeHtml(text.noMatchingRecordsFound || 'No matching records found')}</td></tr>`;
            return;
        }

        els.tableBody.innerHTML = state.displayRows.map((item) => {
            const encodedName = encodeURIComponent(String(item.displayName || '-'));
            return `
                <tr class="display-row-clickable${item.excluded ? ' display-row-excluded' : ''}" data-action="open-display-row" data-display-id="${Number(item.id || 0)}">
                    <td>${renderDisplayOverviewCell(item)}</td>
                    <td>${renderDisplayIssueCell(item)}</td>
                    <td>${renderUpdatedCell({ updatedAt: item.updatedAt, createdAt: item.createdAt, mode: item.latestActivityMode })}</td>
                    <td>${renderStatusCell(item)}</td>
                    <td class="text-center">${!canManageDisplays ? '' : `<button type="button" data-action="menu" aria-label="Actions for ${Perfectlum.escapeHtml(item.displayName || item.name || 'display')}" data-display-id="${Number(item.id || 0)}" data-display-name="${encodedName}" class="display-row-action mx-auto transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg></button>`}</td>
                </tr>
            `;
        }).join('');
    }

    window.RemoteRefresh?.register('table-display', {root: () => els.tableBody, clock: true, blocked: () => Boolean(state.actionTarget), refresh: () => loadDisplays({silent:true})});

    function refreshSavedDisplay(id) {
        if (!document.body.classList.contains('theme-lum') || !els.tableBody?.isConnected ||
            !state.displayRows.some(row => Number(row.id) === Number(id))) return;
        loadDisplays({ silent: true }).catch(() => window.notify?.('failed', text.unableToLoadData));
    }

    async function loadDisplays(options = {}) {
        const silent = Boolean(options.silent);
        if (silent && state.displayLoading) return false;
        if (!silent) closeActionMenu();
        const requestSeq = ++state.displayRequestSeq;
        if (!silent) {
        state.displayLoading = true;
        renderDisplayPager();
        renderDisplayRows();
        }
        let hasError = false;
        try {
            const tableWorkspaceUrl = buildDisplaysUrl();
            const payload = await Perfectlum.request(tableWorkspaceUrl);
            if (requestSeq !== state.displayRequestSeq) {
                return;
            }

            window.TableWorkspace?.record('displays', tableWorkspaceUrl, payload);
            const incoming = Array.isArray(payload?.data) ? payload.data : [];
            state.displayRows = mapDisplayRows(incoming);
            state.displayTotal = Number(payload?.total || 0);
            if (!Number.isFinite(state.displayTotal) || state.displayTotal < state.displayRows.length) {
                state.displayTotal = state.displayRows.length;
            }
            state.displayRenderedSeq = requestSeq;

            const totalPages = Math.max(1, Math.ceil(state.displayTotal / state.displayLimit));
            if (state.displayPage > totalPages) {
                state.displayPage = totalPages;
                return loadDisplays();
            }
        } catch (error) {
            if (silent) { hasError = true; throw error; }
            if (requestSeq !== state.displayRequestSeq) {
                return;
            }
            hasError = true;
            state.displayRows = [];
            state.displayTotal = 0;
            if (els.tableBody) {
                els.tableBody.innerHTML = `<tr><td colspan="5" class="display-empty text-rose-600">${Perfectlum.escapeHtml(error.message || text.unableToLoadData)}</td></tr>`;
            }
        } finally {
            if (requestSeq !== state.displayRequestSeq) {
                return;
            }
            state.displayLoading = false;
            if (!hasError) {
                renderDisplayRows();
            }
            renderDisplayPager();
            window.lucide?.createIcons();
        }
    }

    let actionMenuUntether = null;
    let actionMenuButton = null;

    function toggleActionMenu(event, id, name, triggerEl) {
        if (!canManageDisplays) return;
        event.preventDefault();
        event.stopPropagation();
        const anchor = triggerEl instanceof Element ? triggerEl : (event.currentTarget instanceof Element ? event.currentTarget : event.target.closest('[data-action="menu"]'));
        if (!anchor) return;
        const nextOpen = !(state.actionTarget && state.actionTarget.id === id && !els.actionMenu.classList.contains('hidden'));
        state.actionTarget = nextOpen ? { id, name } : null;
        if (!nextOpen) {
            closeActionMenu();
            return;
        }
        els.actionOverlay.classList.remove('hidden');
        els.actionMenu.classList.remove('hidden');
        actionMenuUntether?.();
        Perfectlum.setActionMenuButtonActive(actionMenuButton, false);
        actionMenuButton = anchor;
        Perfectlum.setActionMenuButtonActive(actionMenuButton, true);
        actionMenuUntether = Perfectlum.tetherFixedPopover(anchor, els.actionMenu, { placement: 'left-start', onAnchorHidden: closeActionMenu });
        window.lucide?.createIcons();
    }

    function closeActionMenu() {
        actionMenuUntether?.();
        actionMenuUntether = null;
        Perfectlum.setActionMenuButtonActive(actionMenuButton, false);
        actionMenuButton = null;
        els.actionOverlay.classList.add('hidden');
        els.actionMenu.classList.add('hidden');
    }

    function fillSelect(select, options, selectedValue) {
        if (!select) return;
        const items = (Array.isArray(options) ? [...options] : []).filter((item) => {
            const value = String(item?.value ?? '').trim();
            const label = String(item?.label ?? item?.value ?? '').trim();
            if (!value || !label) return false;
            if (value === '0' && label === '0') return false;
            return true;
        });
        const normalizedSelected = String(selectedValue ?? '').trim();
        if (normalizedSelected && !items.some((item) => String(item?.value ?? '') === normalizedSelected)) {
            if (normalizedSelected === '0' && String(select.name || '') === 'BacklightStabilization') {
                items.push({ value: '0', label: 'No' });
            } else {
                items.push({ value: normalizedSelected, label: normalizedSelected });
            }
        }
        items.sort((a, b) => String(a.label || a.value).localeCompare(String(b.label || b.value), undefined, { sensitivity: 'base', numeric: true }));
        select.innerHTML = items.map((item) => {
            const value = String(item.value ?? '');
            const label = Perfectlum.escapeHtml(item.label ?? item.value ?? '');
            const selected = String(selectedValue ?? '') === value ? ' selected' : '';
            return `<option value="${Perfectlum.escapeHtml(value)}"${selected}>${label}</option>`;
        }).join('');
    }

    function setFieldValue(name, value) {
        const field = els.editForm?.querySelector(`[name="${name}"]`);
        if (!field) return;
        if (field.type === 'checkbox') {
            field.checked = !!value;
            return;
        }
        field.value = value ?? '';
    }

    async function openEditModal(id, name) {
        if (!canManageDisplays || !els.tableBody?.isConnected) return;
        closeActionMenu();
        const navigation = window.PerfectlumModalNavigation;
        const settings = { type: 'display', id: Number(id), tab: 'settings' };
        if (navigation?.isSettings?.(settings) && window.PerfectlumHierarchyModalLoader) {
            state.actionTarget = null;
            return navigation.open(settings);
        }

        // Keep the original editor available to shells without the desktop Lum drawer.
        state.editTarget = { id, name };
        els.editSubtitle.textContent = name || '';
        els.editModal.classList.remove('hidden');
        els.editModal.classList.add('flex');
        els.editBody.classList.add('hidden');
        els.editLoading.classList.remove('hidden');
        els.editError.classList.add('hidden');
        els.editError.textContent = '';
        els.editSave.disabled = false;
        els.editSave.textContent = text.saveChanges;

        try {
            const payload = await Perfectlum.request(`/api/display-modal/${id}/edit`);
            const fields = payload.fields || {};
            let currency=els.editForm.querySelector('[name=asset_currency]');
            if(!currency){currency=document.createElement('input');currency.type='hidden';currency.name='asset_currency';els.editForm.append(currency);}
            currency.value=payload.assetCurrency?.currency||'';
            let currencyNote=els.editForm.querySelector('[data-asset-currency-note]');
            if(!currencyNote){currencyNote=document.createElement('p');currencyNote.dataset.assetCurrencyNote='';currencyNote.className='text-xs text-slate-500';els.editForm.prepend(currencyNote);}
            currencyNote.textContent=currency.value?'Asset currency: '+currency.value:'Set the default asset currency in Facility settings before entering monetary values.';
            fillSelect(els.editForm.querySelector('[name="TypeOfDisplay"]'), payload.options?.TypeOfDisplay || [], fields.TypeOfDisplay);
            fillSelect(els.editForm.querySelector('[name="DisplayTechnology"]'), payload.options?.DisplayTechnology || [], fields.DisplayTechnology);
            fillSelect(els.editForm.querySelector('[name="ScreenSize"]'), payload.options?.ScreenSize || [], fields.ScreenSize);
            const lutOptions = payload.options?.lut_names || [];
            const currentLutValue = String(fields.CurrentLUTIndex ?? '').trim() || (lutOptions.length === 1 && String(lutOptions[0]?.value ?? '') === 'N/A' ? 'N/A' : '');
            fillSelect(els.editForm.querySelector('[name="CurrentLUTIndex"]'), lutOptions, currentLutValue);
            fillSelect(els.editForm.querySelector('[name="BacklightStabilization"]'), payload.options?.BacklightStabilization || [], fields.BacklightStabilization);

            [
                'Manufacturer',
                'Model',
                'SerialNumber',
                'InventoryNumber',
                'BacklightStabilization',
                'ResolutionHorizontal',
                'ResolutionVertical',
                'InstalationDate',
                'purchase_date',
                'initial_value',
                'expected_value',
                'annual_straight_line',
                'monthly_straight_line',
                'current_value',
                'expected_replacement_date',
            ].forEach((field) => setFieldValue(field, fields[field]));

            setFieldValue('exclude', fields.exclude);
            const communication = fields.communicationMode;
            const graphicboard = els.editForm.querySelector('[name="graphicboardOnly"]');
            const hardware = els.editForm.querySelector('[name="hardwareCommunicationMode"]');
            const hardwareLabel = document.getElementById('display-hardware-communication');
            setFieldValue('graphicboardOnly', communication?.checked === true);
            const hardwareModes = communication?.hardware || [];
            graphicboard.disabled = communication?.graphicboard == null || (graphicboard.checked && hardwareModes.length === 0);
            graphicboard.dataset.graphicboardMode = communication?.graphicboard ?? '';
            hardware.dataset.originalMode = communication?.selected ?? '';
            document.getElementById('display-communication-missing').classList.toggle('hidden', communication?.graphicboard != null || hardwareModes.length > 0);
            hardware.replaceChildren(new Option(@js(__('Select a mode')), ''));
            for (const mode of hardwareModes) hardware.add(new Option(mode.label, mode.value));
            hardware.value = graphicboard.checked ? '' : hardware.dataset.originalMode;
            const internalSensor = els.editForm.querySelector('[name="InternalSensor"]');
            setFieldValue('InternalSensor', !graphicboard.checked && fields.InternalSensor);
            const updateHardwareVisibility = () => hardwareLabel.classList.toggle('hidden', graphicboard.checked || hardwareModes.length === 0);
            const defaultHardwareMode = hardwareModes.find(mode => mode.value === '3')?.value
                ?? (hardwareModes.length === 1 ? hardwareModes[0].value : '');
            internalSensor.disabled = hardwareModes.length === 0;
            graphicboard.onchange = () => {
                if (graphicboard.checked) {
                    internalSensor.checked = false;
                } else if (!hardware.value) {
                    hardware.value = defaultHardwareMode;
                }
                updateHardwareVisibility();
            };
            internalSensor.onchange = () => {
                if (!internalSensor.checked) return;
                graphicboard.checked = false;
                graphicboard.onchange();
            };
            updateHardwareVisibility();

            if (fields.firmware_name && fields.firmware_url) {
                els.firmwareName.textContent = fields.firmware_name;
                els.firmwareLink.href = fields.firmware_url;
                els.firmwareCurrent.classList.remove('hidden');
            } else {
                els.firmwareCurrent.classList.add('hidden');
            }

            els.editLoading.classList.add('hidden');
            els.editBody.classList.remove('hidden');
        } catch (error) {
            els.editLoading.classList.add('hidden');
            els.editError.textContent = error.message || text.unableToLoadDisplayForm;
            els.editError.classList.remove('hidden');
        }
    }

    function closeEditModal() {
        state.editTarget = null;
        els.editModal.classList.add('hidden');
        els.editModal.classList.remove('flex');
        els.editBody.classList.add('hidden');
        els.editLoading.classList.add('hidden');
        els.editError.classList.add('hidden');
        els.editError.textContent = '';
        els.editSubtitle.textContent = '';
        els.editForm.reset();
        els.firmwareCurrent.classList.add('hidden');
        els.firmwareName.textContent = '';
        els.firmwareLink.href = '#';
        fillSelect(els.editForm.querySelector('[name="TypeOfDisplay"]'), [], '');
        fillSelect(els.editForm.querySelector('[name="DisplayTechnology"]'), [], '');
        fillSelect(els.editForm.querySelector('[name="ScreenSize"]'), [], '');
        fillSelect(els.editForm.querySelector('[name="CurrentLUTIndex"]'), [], '');
        fillSelect(els.editForm.querySelector('[name="BacklightStabilization"]'), [], '');
        els.editSave.disabled = false;
        els.editSave.textContent = text.saveChanges;
    }

    async function submitEditForm(event) {
        event.preventDefault();
        if (!state.editTarget?.id || els.editSave.disabled) return;

        els.editSave.disabled = true;
        els.editSave.textContent = text.saving;
        els.editError.classList.add('hidden');
        els.editError.textContent = '';

        try {
            const formData = new FormData(els.editForm);
            formData.append('_token', csrfToken());
            const graphicboard = els.editForm.querySelector('[name="graphicboardOnly"]');
            const hardware = els.editForm.querySelector('[name="hardwareCommunicationMode"]');
            const mode = graphicboard.checked ? graphicboard.dataset.graphicboardMode : hardware.value;
            if (!mode && hardware.dataset.originalMode === graphicboard.dataset.graphicboardMode && graphicboard.dataset.graphicboardMode !== '') {
                throw new Error(@js(__('Select a display communication mode.')));
            }
            if (mode && mode !== hardware.dataset.originalMode) {
                formData.set('CommunicationType', mode);
            }
            formData.delete('hardwareCommunicationMode');
            formData.set('exclude', els.editForm.querySelector('[name="exclude"]')?.checked ? '1' : '0');
            formData.set('InternalSensor', els.editForm.querySelector('[name="InternalSensor"]')?.checked ? '1' : '0');
            if (String(formData.get('CurrentLUTIndex') || '').trim() === 'N/A') {
                formData.set('CurrentLUTIndex', '');
            }
            formData.delete('graphicboardOnly');

            const payload = await Perfectlum.postForm(`/api/display-modal/${state.editTarget.id}/save`, formData);
            if (!payload.success) throw new Error(payload.message || text.unableToUpdateDisplay);
            closeEditModal();
            window.notify?.('success', payload.message || 'Display settings updated successfully.');
            loadDisplays();
        } catch (error) {
            els.editError.textContent = error.message || text.unableToUpdateDisplay;
            els.editError.classList.remove('hidden');
            els.editSave.disabled = false;
            els.editSave.textContent = text.saveChanges;
        }
    }

    function openDeleteModal(id, name) {
        if (!canManageDisplays) return;
        closeActionMenu();
        state.deleteTarget = { id, name };
        els.deleteName.textContent = name || '';
        els.deleteModal.classList.remove('hidden');
        els.deleteModal.classList.add('flex');
    }

    function closeDeleteModal() {
        state.deleteTarget = null;
        els.deleteModal.classList.add('hidden');
        els.deleteModal.classList.remove('flex');
        els.deleteConfirm.disabled = false;
        els.deleteConfirm.textContent = text.deleteDisplay;
    }

    async function confirmDelete() {
        if (!state.deleteTarget?.id || els.deleteConfirm.disabled) return;
        els.deleteConfirm.disabled = true;
        els.deleteConfirm.textContent = text.saving;
        try {
            const formData = new FormData();
            formData.append('_token', csrfToken());
            formData.append('id', state.deleteTarget.id);
            const payload = await Perfectlum.postForm('/delete-display', formData);
            if (!payload.success) throw new Error(payload.msg || text.unableToDeleteDisplay);
            closeDeleteModal();
            loadDisplays();
        } catch (error) {
            if (window.PerfectlumNotice?.open) {
                await window.PerfectlumNotice.open({
                    title: text.unableToDeleteDisplay,
                    message: error.message || text.unableToDeleteDisplay,
                    tone: 'error',
                    closeLabel: 'Close',
                });
            } else {
                window.alert(error.message || text.unableToDeleteDisplay);
            }
            els.deleteConfirm.disabled = false;
            els.deleteConfirm.textContent = text.deleteDisplay;
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
</script>

@include('common.navigations.footer')
