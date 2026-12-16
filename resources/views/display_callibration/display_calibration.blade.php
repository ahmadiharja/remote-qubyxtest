@include('common.navigations.header')

@php
    $canManageDisplayCalibration = in_array(($role ?? session('role')), ['super', 'admin'], true);
@endphp

<style>
    .calibration-directory-shell {
        border-radius: 2rem;
        border: 1px solid #d5e0ec;
        background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
        box-shadow: 0 26px 64px -46px rgba(15, 23, 42, 0.34);
    }
    .calibration-create-shell {
        position: relative;
        overflow: visible;
        isolation: isolate;
        z-index: 60;
        border-radius: 1.5rem;
        border: 1px solid #dce8f4;
        background: linear-gradient(180deg, #f9fcff 0%, #ffffff 100%);
        box-shadow: 0 14px 38px -28px rgba(15, 23, 42, 0.22);
    }

    .calibration-hierarchy-field {
        position: relative;
        z-index: 10;
    }

    .calibration-hierarchy-field:focus-within {
        z-index: 120;
    }

    .calibration-hierarchy-panel {
        z-index: 140;
    }
    .calibration-jobs-shell {
        position: relative;
        z-index: 1;
        border-radius: 2rem;
        border: 1px solid #d5e0ec;
        background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
        box-shadow: 0 26px 64px -46px rgba(15, 23, 42, 0.34);
        overflow: hidden;
    }
    .calibration-jobs-head {
        padding: 18px 18px 12px;
    }
    .calibration-table-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 14px 18px;
        border-top: 1px solid #e3ecf5;
        border-bottom: 1px solid #e3ecf5;
        background: #f8fbff;
    }
    .calibration-table-toolbar-side {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        flex: 1 1 auto;
        min-width: 0;
    }
    .calibration-table-scope-toggle {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 44px;
        padding: 4px;
        border-radius: 999px;
        border: 1px solid #d3dfec;
        background: #f3f8fe;
    }
    .calibration-table-scope-button {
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
    .calibration-table-scope-button:hover {
        color: #243b53;
        background: #eff6fd;
    }
    .calibration-table-search-wrap {
        position: relative;
        width: min(440px, 100%);
    }
    .calibration-table-search {
        width: 100%;
        height: 42px;
        border-radius: 999px;
        border: 1px solid #c9d8e8;
        padding: 0 44px 0 16px;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        color: #12263a;
        background: #fff;
    }
    .calibration-table-search:focus {
        outline: none;
        border-color: #1d9bf0;
        box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.16);
    }
    .calibration-table-search-clear {
        position: absolute;
        top: 50%;
        right: 10px;
        display: inline-flex;
        width: 26px;
        height: 26px;
        transform: translateY(-50%);
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        color: #64748b;
        transition: background 0.15s ease, color 0.15s ease;
    }
    .calibration-table-search-clear:hover {
        background: #e8f2fb;
        color: #0f172a;
    }
    .calibration-table-search-clear[hidden] {
        display: none;
    }
    .calibration-table-wrap {
        overflow-x: auto;
        background: #fff;
    }
    .calibration-action-menu {
        position: fixed;
        z-index: 29950;
        width: 11rem;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        padding: 0.25rem 0;
        background: #fff;
        box-shadow: 0 18px 45px rgba(15, 23, 42, 0.14);
    }
    .calibration-task-type {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 10px;
    }
    .calibration-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 1180px;
        table-layout: fixed;
    }
    .calibration-table th:nth-child(1),
    .calibration-table td:nth-child(1) {
        width: 25%;
    }
    .calibration-table th:nth-child(2),
    .calibration-table td:nth-child(2) {
        width: 14%;
        text-align: center;
    }
    .calibration-table th:nth-child(3),
    .calibration-table td:nth-child(3) {
        width: 14%;
        text-align: center;
    }
    .calibration-table th:nth-child(4),
    .calibration-table td:nth-child(4) {
        width: 12%;
        text-align: center;
    }
    .calibration-table th:nth-child(5),
    .calibration-table td:nth-child(5) {
        width: 12%;
        text-align: center;
    }
    .calibration-table th:nth-child(6),
    .calibration-table td:nth-child(6) {
        width: 15%;
        text-align: center;
    }
    .calibration-table th:nth-child(7),
    .calibration-table td:nth-child(7) {
        width: 8%;
        text-align: center;
    }
    .calibration-table th {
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
    .calibration-table th:nth-child(4),
    .calibration-table th:nth-child(5) {
        text-align: center;
    }
    .calibration-table th:nth-child(4) [data-calibration-sort],
    .calibration-table th:nth-child(5) [data-calibration-sort] {
        width: 100%;
        justify-content: center;
        margin-left: 0;
    }
    .calibration-table td {
        padding: 12px 16px;
        border-bottom: 1px solid #edf2f8;
        font-size: var(--type-body);
        color: #334155;
        vertical-align: middle;
        background: #fff;
    }
    .calibration-table tbody tr:hover td {
        background: #f7fbff;
    }
    .calibration-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px 14px;
        border-top: 1px solid #dbe7f3;
        background: #f7fbff;
    }
    .calibration-pager {
        display: inline-flex;
        gap: 8px;
        align-items: center;
    }
    .calibration-page-btn {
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
    .calibration-page-btn:hover:not(:disabled) {
        border-color: #1d9bf0;
        color: #0f5f9f;
        background: #f0f8ff;
    }
    .calibration-page-btn:disabled {
        opacity: .45;
        cursor: not-allowed;
    }
    .calibration-empty {
        padding: 24px 16px;
        text-align: center;
        color: #5f7388;
        font-size: var(--type-body);
        border-bottom: 1px solid #edf2f8;
    }
    #tasks-grid .gridjs-head {
        display: none !important;
    }
    #tasks-grid .gridjs-wrapper,
    #tasks-grid .gridjs-table,
    #tasks-grid .gridjs-thead,
    #tasks-grid .gridjs-tbody {
        border: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
    }
    #tasks-grid .gridjs-table {
        width: 100% !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }
    #tasks-grid .gridjs-th {
        padding: 13px 16px !important;
        text-align: left !important;
        border-bottom: 1px solid #d8e4f0 !important;
        background: #e9f1fa !important;
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
        letter-spacing: .06em !important;
        text-transform: uppercase !important;
        color: #4d647d !important;
        white-space: nowrap !important;
    }
    #tasks-grid [data-calibration-sort],
    .calibration-table [data-calibration-sort],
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
    #tasks-grid [data-calibration-sort]:hover,
    .calibration-table [data-calibration-sort]:hover,
    .display-sort-btn:hover {
        background: #f2f7fd;
        color: #2f4d6a;
    }
    #tasks-grid [data-calibration-sort].is-active,
    .calibration-table [data-calibration-sort].is-active,
    .display-sort-btn.is-active {
        background: #e2edf9;
        color: #24486b;
    }
    #tasks-grid [data-calibration-sort-indicator],
    .calibration-table [data-calibration-sort-indicator],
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
    #tasks-grid [data-calibration-sort].is-active [data-calibration-sort-indicator],
    .calibration-table [data-calibration-sort].is-active [data-calibration-sort-indicator],
    .display-sort-btn.is-active .display-sort-indicator {
        background: #2f6fae;
        color: #ffffff;
    }
    #tasks-grid .gridjs-th:last-child,
    #tasks-grid .gridjs-td:last-child {
        text-align: center !important;
    }
    #tasks-grid .gridjs-td {
        padding: 12px 16px !important;
        border-bottom: 1px solid #edf2f8 !important;
        font-size: var(--type-body) !important;
        color: #334155 !important;
        vertical-align: middle !important;
        background: #fff !important;
    }
    .calibration-display-cell {
        max-width: 100%;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .calibration-display-title {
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
    .calibration-display-meta {
        margin-top: 0.28rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.2rem 0.36rem;
        min-width: 0;
        font-size: var(--type-caption);
        color: #94a3b8;
    }
    .calibration-display-meta-button {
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
    .calibration-display-meta-button:hover,
    .calibration-display-meta-button:focus-visible {
        color: #0284c7;
        outline: none;
    }
    .calibration-display-meta-badge {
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
    .calibration-display-meta-button:hover .calibration-display-meta-badge,
    .calibration-display-meta-button:focus-visible .calibration-display-meta-badge {
        width: 18px;
        opacity: 1;
        transform: translateX(0);
        margin-right: 6px;
    }
    .calibration-display-meta-label {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .calibration-display-separator {
        color: #cbd5e1;
        font-weight: var(--type-weight-strong);
    }
    .calibration-cell-center {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 100%;
        text-align: center;
    }
    .calibration-date-text {
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        color: #0f172a;
        white-space: nowrap;
    }
    .calibration-date-text.is-overdue {
        color: #e11d48;
    }
    .calibration-created-text {
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        color: #0f172a;
        white-space: nowrap;
    }
    .calibration-created-text.is-muted {
        color: #94a3b8;
        font-weight: var(--type-weight-medium);
    }
    #tasks-grid .gridjs-tr:hover .gridjs-td {
        background: #f7fbff !important;
    }
    #tasks-grid .gridjs-footer {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 10px !important;
        padding: 12px 16px 14px !important;
        border-top: 1px solid #dbe7f3 !important;
        background: #f7fbff !important;
    }
    #tasks-grid .gridjs-pagination .gridjs-pages button {
        height: 32px !important;
        min-width: 32px !important;
        border-radius: 999px !important;
        border: 1px solid #c7d6e7 !important;
        background: #ffffff !important;
        color: #2c4158 !important;
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
        padding: 0 12px !important;
    }
    #tasks-grid .gridjs-pagination .gridjs-pages button:hover:not(:disabled) {
        border-color: #1d9bf0 !important;
        color: #0f5f9f !important;
        background: #f0f8ff !important;
    }
    #tasks-grid .gridjs-pagination .gridjs-pages button.gridjs-currentPage {
        border-color: #1d9bf0 !important;
        background: #e7f4ff !important;
        color: #0f5f9f !important;
    }
    #tasks-grid .gridjs-pagination .gridjs-pages button:disabled {
        opacity: .45 !important;
        cursor: not-allowed !important;
    }
    #tasks-grid .gridjs-pagination .gridjs-summary {
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
        color: #64748b !important;
    }
    @media (max-width: 960px) {
        .calibration-table-toolbar {
            flex-direction: column;
            align-items: stretch;
        }
        .calibration-table-search {
            width: 100%;
        }
    }
</style>

{{-- ===================== DISPLAY CALIBRATION PAGE ===================== --}}
<div class="space-y-6 pb-8 font-inter theme-lum">
    <x-page-header title="{{ __('Calibrate Display') }}" description="{{ __('Schedule calibration and verification tasks using current client settings.') }}" icon="monitor-play">
        <x-slot name="actions">
            <x-export-dropdown
                id="calibration-export-dropdown"
                excel-url="{{ url('reports/display-calibration?export_type=excel') }}"
                pdf-url="{{ url('reports/display-calibration?export_type=pdf') }}"
                label="{{ __('Export') }}" />
        </x-slot>
    </x-page-header>

    <section class="calibration-directory-shell p-6">

    @if($canManageDisplayCalibration)
    {{-- ── NEW CALIBRATION TASK FORM ── --}}
    <div class="calibration-create-shell task-workflow-shell task-workflow-compact mb-6 p-5">
    <div class="task-workflow-heading">
        <div class="task-workflow-heading-copy">
            <h2 class="text-lg font-bold tracking-tight text-slate-900">{{ __('Schedule calibration tasks') }}</h2>
        </div>
    <div class="task-workflow-controls">
        <div class="task-workflow-row">
            @include('display_callibration.partials.jobs_toolbar')
        </div>
    <form method="post" action="" class="task-workflow-form w-full" id="display-calibration-quick-form">
        {{csrf_field()}}
        <input type="hidden" name="calibrate" value="1">

        {{-- Top Filter Row --}}
        <div class="task-create-steps grid grid-cols-1 gap-4 lg:grid-cols-[minmax(260px,1.4fr)_minmax(260px,1.4fr)_minmax(160px,.8fr)]">
            <x-location-picker id="calibration-location" label="{{ __('Location') }}" :require-workstation="true" />
            
            {{-- 1. Facility --}}
            <div class="location-legacy-field flex flex-col gap-1.5 calibration-hierarchy-field">
                <label class="mb-2 block text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Facility') }}</label>
                <div class="relative">
                    <select name="facility" id="calibrate-facility-native" required class="hidden" onchange="fetch_workgroups(this);">
                        <option value="">{{ __('Please select') }}</option>
                        @if (!$user->hasRole('super'))
                            @foreach($facilities as $fc)
                            <option value="{{$fc['id']}}">{{$fc['name']}}</option>
                            @endforeach
                        @else
                            @foreach($facilities as $fc)
                            <option value="{{$fc->id}}">{{$fc->name}}</option>
                            @endforeach
                        @endif
                    </select>
                    <button type="button" id="calibrate-facility-trigger" onclick="window.openCalibrateHierarchyDropdown && window.openCalibrateHierarchyDropdown('facility')"
                            class="flex w-full h-[42px] items-center justify-between rounded-lg border border-gray-200 bg-white px-4 text-[13px] text-gray-700 shadow-sm transition-all hover:border-gray-300 focus:border-sky-500 focus:ring-1 focus:ring-sky-500 cursor-pointer">
                        <span id="calibrate-facility-label" class="truncate">{{ __('Please select') }}</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400"></i>
                    </button>
                    <div id="calibrate-facility-panel" class="calibration-hierarchy-panel absolute left-0 right-0 top-[calc(100%+0.5rem)] hidden rounded-2xl border border-gray-200 bg-white p-3 shadow-xl">
                        <input id="calibrate-facility-search" type="text" placeholder="{{ __('Search facilities...') }}" class="mb-2 h-10 w-full rounded-xl border border-gray-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                        <p id="calibrate-facility-hint" class="mb-2 text-[11px] font-medium text-slate-400"></p>
                        <div id="calibrate-facility-options" class="max-h-56 space-y-1 overflow-y-auto"></div>
                    </div>
                </div>
            </div>

            {{-- 2. Workgroup --}}
            <div class="location-legacy-field flex flex-col gap-1.5 calibration-hierarchy-field">
                <label class="mb-2 block text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Workgroup') }}</label>
                <div class="relative">
                    <select name="workgroup" id="workgroups_field" onchange="fetch_workstations(this)" class="hidden">
                        <option value="">{{ __('Select Facility first') }}</option>
                    </select>
                    <button type="button" id="calibrate-workgroup-trigger" onclick="window.openCalibrateHierarchyDropdown && window.openCalibrateHierarchyDropdown('workgroup')"
                            class="flex w-full h-[42px] items-center justify-between rounded-lg border border-gray-200 bg-white px-4 text-[13px] text-gray-700 shadow-sm transition-all hover:border-gray-300 focus:border-sky-500 focus:ring-1 focus:ring-sky-500 cursor-pointer disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-400">
                        <span id="calibrate-workgroup-label" class="truncate">{{ __('Select Facility first') }}</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400"></i>
                    </button>
                    <div id="calibrate-workgroup-panel" class="calibration-hierarchy-panel absolute left-0 right-0 top-[calc(100%+0.5rem)] hidden rounded-2xl border border-gray-200 bg-white p-3 shadow-xl">
                        <input id="calibrate-workgroup-search" type="text" placeholder="{{ __('Search workgroups...') }}" class="mb-2 h-10 w-full rounded-xl border border-gray-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                        <p id="calibrate-workgroup-hint" class="mb-2 text-[11px] font-medium text-slate-400"></p>
                        <div id="calibrate-workgroup-options" class="max-h-56 space-y-1 overflow-y-auto"></div>
                    </div>
                </div>
            </div>

            {{-- 3. Workstation --}}
            <div class="location-legacy-field flex flex-col gap-1.5 calibration-hierarchy-field">
                <label class="mb-2 block text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Workstation') }}</label>
                <div class="relative">
                    <select name="workstation" id="workstations_field" onchange="fetch_displays_checklist(this)" class="hidden">
                        <option value="">{{ __('Select Workgroup first') }}</option>
                    </select>
                    <button type="button" id="calibrate-workstation-trigger" onclick="window.openCalibrateHierarchyDropdown && window.openCalibrateHierarchyDropdown('workstation')"
                            class="flex w-full h-[42px] items-center justify-between rounded-lg border border-gray-200 bg-white px-4 text-[13px] text-gray-700 shadow-sm transition-all hover:border-gray-300 focus:border-sky-500 focus:ring-1 focus:ring-sky-500 cursor-pointer disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-400">
                        <span id="calibrate-workstation-label" class="truncate">{{ __('Select Workgroup first') }}</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400"></i>
                    </button>
                    <div id="calibrate-workstation-panel" class="calibration-hierarchy-panel absolute left-0 right-0 top-[calc(100%+0.5rem)] hidden rounded-2xl border border-gray-200 bg-white p-3 shadow-xl">
                        <input id="calibrate-workstation-search" type="text" placeholder="{{ __('Search workstations...') }}" class="mb-2 h-10 w-full rounded-xl border border-gray-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                        <p id="calibrate-workstation-hint" class="mb-2 text-[11px] font-medium text-slate-400"></p>
                        <div id="calibrate-workstation-options" class="max-h-56 space-y-1 overflow-y-auto"></div>
                    </div>
                </div>
            </div>

            {{-- 4. Display (Checklist Dropdown) --}}
            <div class="task-display-field flex flex-col gap-1.5 relative calibration-hierarchy-field">
                <label class="mb-2 block text-[11px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Displays') }}</label>
                <div class="task-display-control">
                    <button type="button" id="displays-dropdown" disabled onclick="window.openCalibrateHierarchyDropdown && window.openCalibrateHierarchyDropdown('displays')"
                            class="h-[42px] px-4 flex items-center justify-between rounded-lg text-[13px] outline-none border border-gray-200 bg-white text-gray-700 focus:border-sky-500 focus:ring-1 focus:ring-sky-500 shadow-sm transition-all cursor-pointer">
                        <span id="calibrate-displays-label" class="truncate">{{ __('Displays') }}</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400"></i>
                    </button>
                    <button type="button" id="calibrate-displays-eye" class="task-display-eye hidden" aria-label="{{ __('View selected displays') }}" title="{{ __('View selected displays') }}" onclick="window.openCalibrateHierarchyDropdown && window.openCalibrateHierarchyDropdown('displays')"><i data-lucide="eye" class="h-4 w-4"></i></button>
                </div>
                <div class="calibration-hierarchy-panel absolute top-[calc(100%+0.5rem)] left-0 w-full bg-white border border-gray-200 rounded-2xl shadow-xl hidden"
                     id="displays_field">
                    <div id="calibrate-selected-summary" class="task-display-summary hidden"></div>
                    <div class="p-3 border-b border-gray-100">
                        <input id="calibrate-displays-search" type="text" placeholder="{{ __('Search displays...') }}" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                    </div>
                    <div id="calibrate-displays-options" class="max-h-60 overflow-y-auto">
                        <div class="px-4 py-3 text-[13px] text-gray-500">{{ __('Select Workstation first') }}</div>
                    </div>
                </div>
            </div>

            <div class="flex items-end">
                <button type="submit" id="submit_btn" disabled
                        class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-full bg-sky-500 px-6 text-sm font-semibold text-white shadow-[0_16px_30px_rgba(14,165,233,0.24)] transition hover:bg-sky-400 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-white/80 disabled:shadow-none">
                    <i data-lucide="play" class="h-4 w-4"></i>
                    {{ __('Calibrate') }}
                </button>
            </div>
        </div>
    </form>
    </div>
    </div>
    </div>
    @endif

    <div id="calibration-tasks-shell" class="calibration-jobs-shell">
        @unless($canManageDisplayCalibration)
        <div class="calibration-jobs-head">
            <div class="space-y-2">
                <h2 class="text-lg font-bold tracking-tight text-slate-900">{{ __('Recent calibration jobs') }}</h2>
            </div>
        </div>
        @include('display_callibration.partials.jobs_toolbar')
        @endunless

        {{-- Tasks Table Wrapper --}}
        <div class="calibration-table-wrap">
            <table class="calibration-table">
                <thead>
                    <tr>
                        <th><button type="button" data-calibration-sort="display_name"><span>{{ __('Display') }}</span><span data-calibration-sort-indicator="display_name">↕</span></button></th>
                        <th><button type="button" data-calibration-sort="task_name"><span>{{ __('Task Type') }}</span><span data-calibration-sort-indicator="task_name">↕</span></button></th>
                        <th><button type="button" data-calibration-sort="schedule_name"><span>{{ __('Schedule Type') }}</span><span data-calibration-sort-indicator="schedule_name">↕</span></button></th>
                        <th>{{ __('Last execution') }}</th>
                        <th><button type="button" data-calibration-sort="due_at"><span>{{ __('Next run') }}</span><span data-calibration-sort-indicator="due_at">↕</span></button></th>
                        <th><button type="button" data-calibration-sort="created_at"><span>{{ __('Created') }}</span><span data-calibration-sort-indicator="created_at">↓</span></button></th>
                        <th class="text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="calibration-tasks-body"></tbody>
            </table>
            <div class="calibration-table-footer">
                <div id="calibration-table-summary" class="text-[12px] font-semibold text-slate-500"></div>
                <div class="calibration-pager">
                    <button id="calibration-page-prev" type="button" class="calibration-page-btn">{{ __('Previous') }}</button>
                    <span id="calibration-page-label" class="text-[12px] font-semibold text-slate-500"></span>
                    <button id="calibration-page-next" type="button" class="calibration-page-btn">{{ __('Next') }}</button>
                </div>
            </div>
        </div>
    </div>

</section>
</div>

<div id="calibration-job-modal" class="fixed inset-0 z-[9200] hidden">
    <div id="calibration-job-backdrop" data-calibration-job-dismiss="1" class="absolute inset-0 bg-slate-900/45 backdrop-blur-sm"></div>
    <div class="pointer-events-none absolute inset-0 flex items-center justify-center p-4 sm:p-6">
        <div class="pointer-events-auto relative w-full max-w-4xl overflow-hidden rounded-[1.75rem] border border-slate-200 bg-[#F8FAFC] shadow-[0_24px_80px_rgba(15,23,42,0.24)]">
            <div class="relative overflow-hidden bg-gradient-to-r from-[#1175FF] to-[#0A62F0] px-8 py-7 text-white">
                <div class="absolute inset-0 opacity-[0.18]" style="background-image: radial-gradient(rgba(255,255,255,1) 1.4px, transparent 1.4px); background-size: 16px 16px;"></div>
                <button type="button" id="calibration-job-close" data-calibration-job-dismiss="1" class="absolute right-6 top-6 z-20 inline-flex h-10 w-10 items-center justify-center rounded-full bg-black/10 text-white transition hover:bg-black/20">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
                <div class="relative z-10 flex items-start gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl border border-white/20 bg-white/10 backdrop-blur-sm">
                        <i data-lucide="shield-check" class="h-6 w-6"></i>
                    </div>
                    <div class="space-y-2">
                        <p class="text-[11px] font-black uppercase tracking-[0.28em] text-white/80">{{ __('Calibration Job') }}</p>
                        <h3 id="calibration-job-title" class="text-3xl font-extrabold tracking-tight">{{ __('Loading…') }}</h3>
                        <p id="calibration-job-subtitle" class="max-w-2xl text-sm text-white/80"></p>
                    </div>
                </div>
            </div>

            <div class="grid gap-6 p-8 lg:grid-cols-[1.4fr_0.9fr]">
                <div class="space-y-6">
                    <div class="rounded-[1.5rem] border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-[11px] font-black uppercase tracking-[0.24em] text-slate-400">{{ __('Job Summary') }}</p>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Task') }}</p>
                                <p id="calibration-job-task" class="mt-2 text-base font-bold text-slate-900"></p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Schedule') }}</p>
                                <p id="calibration-job-schedule" class="mt-2 text-base font-bold text-slate-900"></p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Due') }}</p>
                                <p id="calibration-job-due" class="mt-2 text-base font-bold text-slate-900"></p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Created') }}</p>
                                <p id="calibration-job-created" class="mt-2 text-base font-bold text-slate-900"></p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[1.5rem] border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-[11px] font-black uppercase tracking-[0.24em] text-slate-400">{{ __('Selected Scope') }}</p>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            <button type="button" id="calibration-job-display-link" class="rounded-[1.25rem] border border-sky-200 bg-sky-50 px-4 py-4 text-left transition hover:border-sky-300 hover:bg-sky-100/70">
                                <p class="text-[10px] font-black uppercase tracking-[0.22em] text-sky-500">{{ __('Display') }}</p>
                                <p id="calibration-job-display" class="mt-2 text-sm font-bold text-slate-900"></p>
                            </button>
                            <button type="button" id="calibration-job-workstation-link" class="rounded-[1.25rem] border border-emerald-200 bg-emerald-50 px-4 py-4 text-left transition hover:border-emerald-300 hover:bg-emerald-100/70">
                                <p class="text-[10px] font-black uppercase tracking-[0.22em] text-emerald-500">{{ __('Workstation') }}</p>
                                <p id="calibration-job-workstation" class="mt-2 text-sm font-bold text-slate-900"></p>
                            </button>
                            <button type="button" id="calibration-job-workgroup-link" class="rounded-[1.25rem] border border-violet-200 bg-violet-50 px-4 py-4 text-left transition hover:border-violet-300 hover:bg-violet-100/70">
                                <p class="text-[10px] font-black uppercase tracking-[0.22em] text-violet-500">{{ __('Workgroup') }}</p>
                                <p id="calibration-job-workgroup" class="mt-2 text-sm font-bold text-slate-900"></p>
                            </button>
                            <button type="button" id="calibration-job-facility-link" class="rounded-[1.25rem] border border-amber-200 bg-amber-50 px-4 py-4 text-left transition hover:border-amber-300 hover:bg-amber-100/70">
                                <p class="text-[10px] font-black uppercase tracking-[0.22em] text-amber-500">{{ __('Facility') }}</p>
                                <p id="calibration-job-facility" class="mt-2 text-sm font-bold text-slate-900"></p>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="rounded-[1.5rem] border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-[11px] font-black uppercase tracking-[0.24em] text-slate-400">{{ __('Execution Context') }}</p>
                        <div class="mt-5 space-y-4">
                            <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4">
                                <p class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Status') }}</p>
                                <p id="calibration-job-status" class="mt-2 text-sm font-bold text-slate-900"></p>
                            </div>
                            <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4">
                                <p class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Created by') }}</p>
                                <p id="calibration-job-created-by" class="mt-2 text-sm font-bold text-slate-900"></p>
                            </div>
                            <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4">
                                <p class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-400">{{ __('Start window') }}</p>
                                <p id="calibration-job-start-at" class="mt-2 text-sm font-bold text-slate-900"></p>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-[1.5rem] border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="text-[11px] font-black uppercase tracking-[0.24em] text-slate-400">{{ __('Notes') }}</p>
                        <p class="mt-4 text-sm leading-6 text-slate-600">{{ __('Shows the saved schedule details for this calibration task.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $calibrationText = [
        'display' => __('Display'),
        'workstation' => __('Workstation'),
        'workgroup' => __('Workgroup'),
        'facility' => __('Facility'),
        'taskType' => __('Task Type'),
        'scheduleType' => __('Schedule Type'),
        'dueDate' => __('Due Date'),
        'created' => __('Created'),
        'actions' => __('Actions'),
        'viewDetails' => __('View details'),
        'deleteTask' => __('Delete Task'),
        'deleteCalibrationTitle' => __('Remove this calibration task?'),
        'notRecorded' => __('Not recorded'),
        'system' => __('System'),
        'status' => __('Status'),
        'createdBy' => __('Created by'),
        'startWindow' => __('Start window'),
        'searchCalibrationTasks' => __('Search calibration jobs...'),
        'previous' => __('Previous'),
        'next' => __('Next'),
        'showing' => __('Showing'),
        'results' => __('results'),
        'loading' => __('Loading...'),
        'noMatchingRecordsFound' => __('No matching records found'),
        'unableToLoadData' => __('Unable to load data'),
        'selectWorkstation' => __('Select Workstation'),
        'selectWorkgroupFirst' => __('Select Workgroup first'),
        'selectWorkstationFirst' => __('Select Workstation first'),
        'pleaseSelect' => __('Please select'),
        'noOptionsFound' => __('No options found'),
        'noWorkstationsFound' => __('No workstations found'),
        'deletionFailed' => __('Deletion failed'),
        'taskDeletedSuccessfully' => __('Task deleted successfully'),
    ];
@endphp
<script>
    (function () {
    const calibrationText = @json($calibrationText);
    const calibrateHierarchyState = {
        facilitySearch: '',
        workgroupSearch: '',
        workstationSearch: '',
        displaysSearch: '',
        activeDropdown: null,
    };
    const canManageCalibrationTasks = @json($canManageDisplayCalibration);
    const calibrationTaskRows = new Map();
    const calibrationGridState = {
        sortKey: 'created_at',
        sortOrder: 'desc',
    };
    const calibrationPageParams = new URLSearchParams(window.location.search);
    const initialCalibrationDueScope = calibrationPageParams.get('due_scope') === 'due' ? 'due' : 'all';
    const calibrationTableState = {
        disposed: false,
        page: 1,
        limit: 10,
        total: 0,
        loading: false,
        errorMessage: '',
        fetching: false,
        fetchController: null,
        pendingRefresh: false,
        search: '',
        dueScope: initialCalibrationDueScope,
        searchTimer: null,
    };

    function calibrationTasksUrl(keyword = '', page = null, limit = null) {
        const url = new URL('{{ url("api/calibration-tasks") }}', window.location.origin);
        url.searchParams.set('task_family','calibration');
        if (keyword) {
            url.searchParams.set('search', keyword);
        }
        url.searchParams.set('sort', calibrationGridState.sortKey);
        url.searchParams.set('order', calibrationGridState.sortOrder);
        if (calibrationTableState.dueScope && calibrationTableState.dueScope !== 'all') {
            url.searchParams.set('due_scope', calibrationTableState.dueScope);
        }
        if (page !== null && page !== undefined) {
            url.searchParams.set('page', String(page));
        }
        if (limit !== null && limit !== undefined) {
            url.searchParams.set('limit', String(limit));
        }
        return `${url.pathname}${url.search}`;
    }

    function calibrationExportUrl(exportType) {
        const url = new URL('{{ url("reports/display-calibration") }}', window.location.origin);
        url.searchParams.set('export_type', exportType);
        url.searchParams.set('sort', calibrationGridState.sortKey);
        url.searchParams.set('order', calibrationGridState.sortOrder);
        if (calibrationTableState.dueScope && calibrationTableState.dueScope !== 'all') {
            url.searchParams.set('due_scope', calibrationTableState.dueScope);
        }
        if (calibrationTableState.search) {
            url.searchParams.set('search', calibrationTableState.search);
        }
        return `${url.pathname}${url.search}`;
    }

    function updateCalibrationExportUrls() {
        const exportDropdown = document.getElementById('calibration-export-dropdown');
        const exportExcel = exportDropdown?.querySelector('[data-export-kind="excel"]');
        const exportPdf = exportDropdown?.querySelector('[data-export-kind="pdf"]');

        if (exportExcel) {
            exportExcel.href = calibrationExportUrl('excel');
        }

        if (exportPdf) {
            exportPdf.href = calibrationExportUrl('pdf');
        }
    }

    function updateCalibrationSortIndicators() {
        document.querySelectorAll('[data-calibration-sort]').forEach((button) => {
            const key = button.getAttribute('data-calibration-sort');
            button.classList.toggle('is-active', key === calibrationGridState.sortKey);
        });
        document.querySelectorAll('[data-calibration-sort-indicator]').forEach((node) => {
            const key = node.getAttribute('data-calibration-sort-indicator');
            if (key === calibrationGridState.sortKey) {
                node.textContent = calibrationGridState.sortOrder === 'asc' ? '↑' : '↓';
            } else {
                node.textContent = '↕';
            }
        });
    }

    function updateCalibrationScopeButtons() {
        document.querySelectorAll('[data-calibration-scope]').forEach((button) => {
            const scope = String(button.getAttribute('data-calibration-scope') || 'all');
            const active = scope === calibrationTableState.dueScope;
            button.className = 'calibration-table-scope-button';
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

    function openHierarchyEntity(type, id) {
        const numericId = Number(id) || 0;
        if (!numericId) return;
        window.dispatchEvent(new CustomEvent('open-hierarchy', { detail: { type, id: numericId } }));
    }

    function openCalibrationJobModal(taskId) {
        const item = calibrationTaskRows.get(String(taskId));
        const modal = document.getElementById('calibration-job-modal');
        if (!item || !modal) return;

        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }

        document.getElementById('calibration-job-title').textContent = item.displayName || calibrationText.display;
        document.getElementById('calibration-job-subtitle').textContent = `${item.taskName || '-'} • ${item.scheduleName || '-'}`;
        document.getElementById('calibration-job-task').textContent = item.taskName || '-';
        document.getElementById('calibration-job-schedule').textContent = item.scheduleName || '-';
        document.getElementById('calibration-job-due').textContent = item.dueAt || calibrationText.notRecorded;
        document.getElementById('calibration-job-created').textContent = item.createdAt || calibrationText.notRecorded;
        document.getElementById('calibration-job-display').textContent = item.displayName || '-';
        document.getElementById('calibration-job-workstation').textContent = item.wsName || '-';
        document.getElementById('calibration-job-workgroup').textContent = item.wgName || '-';
        document.getElementById('calibration-job-facility').textContent = item.facName || '-';
        document.getElementById('calibration-job-status').textContent = item.statusLabel || 'Active';
        document.getElementById('calibration-job-created-by').textContent = item.createdBy || calibrationText.system;
        document.getElementById('calibration-job-start-at').textContent = item.startAt || calibrationText.notRecorded;

        document.getElementById('calibration-job-display-link').onclick = () => openHierarchyEntity('display', item.displayId);
        document.getElementById('calibration-job-workstation-link').onclick = () => openHierarchyEntity('workstation', item.workstationId);
        document.getElementById('calibration-job-workgroup-link').onclick = () => openHierarchyEntity('workgroup', item.workgroupId);
        document.getElementById('calibration-job-facility-link').onclick = () => openHierarchyEntity('facility', item.facilityId);

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        window.lucide?.createIcons();
    }

    function closeCalibrationJobModal() {
        const modal = document.getElementById('calibration-job-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function parseNativeSelectOptions(selectId) {
        const select = document.getElementById(selectId);
        if (!select) return [];
        return Array.from(select.options || []).map((option) => ({
            value: option.value,
            label: option.textContent.trim(),
        }));
    }

    function toggleCalibrateDropdown(type) {
        const panels = {
            facility: document.getElementById('calibrate-facility-panel'),
            workgroup: document.getElementById('calibrate-workgroup-panel'),
            workstation: document.getElementById('calibrate-workstation-panel'),
            displays: document.getElementById('displays_field'),
        };
        calibrateHierarchyState.activeDropdown = calibrateHierarchyState.activeDropdown === type ? null : type;
        Object.entries(panels).forEach(([key, panel]) => {
            if (!panel) return;
            panel.classList.toggle('hidden', calibrateHierarchyState.activeDropdown !== key);
        });
    }

    function closeCalibrateDropdowns() {
        calibrateHierarchyState.activeDropdown = null;
        ['calibrate-facility-panel', 'calibrate-workgroup-panel', 'calibrate-workstation-panel', 'displays_field']
            .forEach((id) => document.getElementById(id)?.classList.add('hidden'));
    }

    window.openCalibrateHierarchyDropdown = function (type) {
        if (type === 'facility') {
            renderCalibrateNativeOptions('calibrate-facility-native', 'calibrate-facility-options', 'calibrate-facility-hint', calibrateHierarchyState.facilitySearch, (value) => {
                const select = document.getElementById('calibrate-facility-native');
                select.value = value;
                document.getElementById('calibrate-facility-label').textContent = select.options[select.selectedIndex]?.textContent || 'Please select';
                fetch_workgroups(select);
                closeCalibrateDropdowns();
            }, 'No facilities found');
        } else if (type === 'workgroup') {
            renderCalibrateNativeOptions('workgroups_field', 'calibrate-workgroup-options', 'calibrate-workgroup-hint', calibrateHierarchyState.workgroupSearch, (value) => {
                const select = document.getElementById('workgroups_field');
                select.value = value;
                document.getElementById('calibrate-workgroup-label').textContent = select.options[select.selectedIndex]?.textContent || 'Select Workgroup';
                fetch_workstations(select);
                closeCalibrateDropdowns();
            }, 'No workgroups found');
        } else if (type === 'workstation') {
            renderCalibrateNativeOptions('workstations_field', 'calibrate-workstation-options', 'calibrate-workstation-hint', calibrateHierarchyState.workstationSearch, (value) => {
                const select = document.getElementById('workstations_field');
                select.value = value;
                document.getElementById('calibrate-workstation-label').textContent = select.options[select.selectedIndex]?.textContent || 'Select Workstation';
                fetch_displays_checklist(select);
                closeCalibrateDropdowns();
            }, 'No workstations found');
        }

        toggleCalibrateDropdown(type);
    };

    function renderCalibrationTaskActions(taskId) {
        return `
            <div class="flex items-center justify-center">
                <button type="button" data-calibration-task-toggle="${Number(taskId)}"
                    aria-label="${Perfectlum.escapeHtml(calibrationText.actions)}"
                    aria-expanded="false" aria-controls="calibration-floating-action-menu"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700">
                    <i data-lucide="more-vertical" class="h-4 w-4"></i>
                </button>
            </div>
        `;
    }

    let calibrationMenuUntether = null;
    let calibrationMenuButton = null;
    let calibrationMenu = null;
    let calibrationActionEvents = null;

    function closeCalibrationTaskMenus() {
        calibrationMenuUntether?.();
        calibrationMenuUntether = null;
        Perfectlum.setActionMenuButtonActive(calibrationMenuButton, false);
        calibrationMenuButton = null;
        calibrationMenu?.classList.add('hidden');
    }

    function openCalibrationTaskMenu(toggle, task) {
        if (!calibrationMenu) {
            calibrationMenu = document.createElement('div');
            calibrationMenu.id = 'calibration-floating-action-menu';
            calibrationMenu.className = 'calibration-action-menu hidden';
            calibrationMenu.innerHTML = `
                <button type="button" data-calibration-task-details class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="file-text" class="h-4 w-4 text-sky-500"></i>
                    ${Perfectlum.escapeHtml(calibrationText.viewDetails)}
                </button>
                <button type="button" data-calibration-task-delete class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    ${Perfectlum.escapeHtml(calibrationText.deleteTask)}
                </button>
            `;
            document.body.appendChild(calibrationMenu);
            window.lucide?.createIcons();
        }

        calibrationMenuButton = toggle;
        Perfectlum.setActionMenuButtonActive(toggle, true);
        calibrationMenu.querySelector('[data-calibration-task-delete]').classList.toggle('hidden', !task.canDelete);
        calibrationMenu.classList.remove('hidden');
        calibrationMenuUntether = Perfectlum.tetherFixedPopover(toggle, calibrationMenu, { placement: 'left-start', onAnchorHidden: closeCalibrationTaskMenus });
        calibrationMenu.querySelector('button').focus({ preventScroll: true });
    }

    function resetCalibrationQuickForm() {
        const facility = document.getElementById('calibrate-facility-native');
        const workgroup = document.getElementById('workgroups_field');
        const workstation = document.getElementById('workstations_field');
        const displaysBox = document.getElementById('calibrate-displays-options');
        const locationRoot = document.getElementById('calibration-location');
        if (!locationRoot) return;

        if (facility) facility.value = locationRoot.dataset.lockedFacilityId || '';
        if (workgroup) workgroup.innerHTML = '<option value="">Select Facility first</option>';
        if (workstation) workstation.innerHTML = '<option value="">Select Workgroup first</option>';

        document.getElementById('calibrate-facility-label').textContent = calibrationText.pleaseSelect;
        document.getElementById('calibrate-workgroup-label').textContent = calibrationText.selectWorkgroupFirst ? 'Select Facility first' : 'Select Facility first';
        document.getElementById('calibrate-workstation-label').textContent = calibrationText.selectWorkgroupFirst;
        document.getElementById('calibrate-displays-label').textContent = @json(__('Displays'));
        if (displaysBox) {
            displaysBox.innerHTML = `<div class="px-4 py-3 text-[13px] text-gray-500">${calibrationText.selectWorkstationFirst}</div>`;
        }

        calibrateHierarchyState.facilitySearch = '';
        calibrateHierarchyState.workgroupSearch = '';
        calibrateHierarchyState.workstationSearch = '';
        calibrateHierarchyState.displaysSearch = '';
        ['calibrate-facility-search', 'calibrate-workgroup-search', 'calibrate-workstation-search', 'calibrate-displays-search']
            .forEach((id) => {
                const input = document.getElementById(id);
                if (input) input.value = '';
            });

        closeCalibrateDropdowns();
        locationRoot.locationPicker?.syncFromNative();
        updateCalibrateSubmitState();
    }

    function renderCalibrateNativeOptions(selectId, optionsId, hintId, query, onPick, emptyText = calibrationText.noOptionsFound) {
        const items = parseNativeSelectOptions(selectId).filter((item, index) => index > 0);
        const filtered = items.filter((item) => item.label.toLowerCase().includes((query || '').trim().toLowerCase()));
        const hint = document.getElementById(hintId);
        const box = document.getElementById(optionsId);
        if (hint) hint.textContent = filtered.length ? `${filtered.length} option${filtered.length === 1 ? '' : 's'}` : emptyText;
        if (!box) return;
        box.innerHTML = filtered.length
            ? filtered.map((item) => `<button type="button" data-value="${Perfectlum.escapeHtml(item.value)}" class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm text-slate-700 hover:bg-sky-50 hover:text-sky-700">${Perfectlum.escapeHtml(item.label)}</button>`).join('')
            : `<div class="rounded-xl bg-slate-50 px-3 py-3 text-sm text-slate-500">${emptyText}</div>`;

        box.querySelectorAll('button[data-value]').forEach((button) => {
            button.addEventListener('click', () => onPick(button.dataset.value));
        });
    }

    function updateCalibrateSubmitState() {
        const button = document.getElementById('submit_btn');
        if (!button) return;
        const facility = document.getElementById('calibrate-facility-native')?.value || '';
        const workgroup = document.getElementById('workgroups_field')?.value || '';
        const workstation = document.getElementById('workstations_field')?.value || '';
        document.getElementById('displays-dropdown').disabled = !workstation;
        if (!workstation) {
            document.getElementById('calibrate-displays-eye')?.classList.add('hidden');
            document.getElementById('calibrate-selected-summary')?.classList.add('hidden');
        }
        const box = document.getElementById('calibrate-displays-options');
        let hasDisplay = false;
        if (box) {
            const regular = Array.from(box.querySelectorAll('input[name="displays[]"]:not([data-select-all="1"])'));
            const selected = regular.filter((item) => item.checked);
            const selectAll = box.querySelector('input[name="displays[]"][data-select-all="1"]');
            hasDisplay = selected.length > 0 || (selectAll && selectAll.checked && regular.length > 0);
        }
        button.disabled = !(facility && workgroup && workstation && hasDisplay);
    }

    function updateCalibrateDisplaysLabel() {
        const list = Array.from(document.querySelectorAll('#calibrate-displays-options input[name="displays[]"]:not([data-select-all="1"])'));
        const checked = list.filter((item) => item.checked);
        const label = document.getElementById('calibrate-displays-label');
        if (!label) return;
        const workstation = document.getElementById('workstations_field')?.value || '';
        const eye = document.getElementById('calibrate-displays-eye');
        const summary = document.getElementById('calibrate-selected-summary');
        label.textContent = !workstation ? @json(__('Displays')) : !list.length ? 'No displays found' : !checked.length ? @json(__('Displays')) : checked.length === 1
            ? (checked[0].dataset.label || '1 display selected') : `${checked.length} displays selected`;
        eye?.classList.toggle('hidden', checked.length < 2);
        if (summary) {
            summary.replaceChildren();
            checked.forEach((item) => {
                const row = document.createElement('div');
                row.textContent = item.dataset.label || 'Display';
                summary.appendChild(row);
            });
            summary.classList.toggle('hidden', checked.length < 2);
        }
        updateCalibrateSubmitState();
    }

    function fetch_workgroups(th) {
        var formData = new FormData();
        formData.append('_token', '{{csrf_token()}}');
        formData.append('id', th.value || '');

        return fetch("{{ url('fetch-groups') }}", {
            method: "POST",
            headers: { "X-Requested-With": "XMLHttpRequest" },
            body: formData
        })
            .then((res) => res.json())
            .then((data) => {
                if (data.success) {
                    document.getElementById('workgroups_field').innerHTML = data.content;
                    document.getElementById('workstations_field').innerHTML = '<option value="">Select Workgroup first</option>';
                    document.getElementById('calibrate-workgroup-label').textContent = 'Select Workgroup';
                    document.getElementById('calibrate-workstation-label').textContent = 'Select Workgroup first';
                    document.getElementById('calibrate-displays-options').innerHTML = '<div class="px-4 py-3 text-[13px] text-gray-500">Select Workstation first</div>';
                    document.getElementById('calibrate-displays-label').textContent = @json(__('Displays'));
                    updateCalibrateSubmitState();
                    renderCalibrateNativeOptions('workgroups_field', 'calibrate-workgroup-options', 'calibrate-workgroup-hint', calibrateHierarchyState.workgroupSearch, (value) => {
                        const select = document.getElementById('workgroups_field');
                        select.value = value;
                        document.getElementById('calibrate-workgroup-label').textContent = select.options[select.selectedIndex]?.textContent || 'Select Workgroup';
                        fetch_workstations(select);
                        closeCalibrateDropdowns();
                    }, 'No workgroups found');
                }
            });
    }

    function fetch_workstations(th) {
        const formData = new FormData();
        formData.append('_token', '{{csrf_token()}}');
        formData.append('id', th.value || '');

        return fetch("{{ url('fetch-workstations') }}", {
            method: "POST",
            headers: { "X-Requested-With": "XMLHttpRequest" },
            body: formData
        })
            .then((res) => res.json())
            .then((data) => {
                if (data.success) {
                    document.getElementById('workstations_field').innerHTML = data.content;
                    document.getElementById('calibrate-workstation-label').textContent = 'Select Workstation';
                    document.getElementById('calibrate-displays-options').innerHTML = '<div class="px-4 py-3 text-[13px] text-gray-500">Select Workstation first</div>';
                    document.getElementById('calibrate-displays-label').textContent = @json(__('Displays'));
                    updateCalibrateSubmitState();
                    renderCalibrateNativeOptions('workstations_field', 'calibrate-workstation-options', 'calibrate-workstation-hint', calibrateHierarchyState.workstationSearch, (value) => {
                        const select = document.getElementById('workstations_field');
                        select.value = value;
                        document.getElementById('calibrate-workstation-label').textContent = select.options[select.selectedIndex]?.textContent || 'Select Workstation';
                        fetch_displays_checklist(select);
                        closeCalibrateDropdowns();
                    }, 'No workstations found');
                }
            });
    }

    function fetch_displays_checklist(th) {
        var formData = new FormData();
        formData.append('_token', '{{csrf_token()}}');
        formData.append('id', th.value || '');

        return fetch("{{ url('fetch-displays-checklist') }}", {
            method: "POST",
            headers: { "X-Requested-With": "XMLHttpRequest" },
            body: formData
        })
            .then((res) => res.json())
            .then((data) => {
                if (data.success) {
                    let content = data.content;
                    if(content === '') content = '<div class="px-4 py-3 text-[13px] text-gray-500">No displays found.</div>';

                    content = content.replace(/form-check-input/g, "w-4 h-4 text-sky-500 border-gray-300 rounded focus:ring-sky-500 cursor-pointer");
                    content = content.replace(/form-check-label/g, "ml-3 text-[13px] text-gray-700 cursor-pointer select-none flex-1");
                    content = content.replace(/form-check mb-0 py-1 px-4/g, "flex items-center px-4 py-2.5 hover:bg-gray-50 transition-colors border-b border-gray-100 last:border-0");

                    const box = document.getElementById('calibrate-displays-options');
                    box.innerHTML = content;

                    box.querySelectorAll('input[name="displays[]"], input[name="displays2[]"]').forEach((input) => {
                        if (!input.hasAttribute('value')) {
                            input.setAttribute('data-select-all', '1');
                            input.removeAttribute('name');
                        } else {
                            input.setAttribute('name', 'displays[]');
                            const label = input.parentElement?.querySelector('label')?.textContent?.trim() || 'Display';
                            input.dataset.label = label;
                        }
                        input.addEventListener('change', function () {
                            if (this.dataset.selectAll === '1') {
                                const checked = this.checked;
                                box.querySelectorAll('input[name="displays[]"]:not([data-select-all="1"])').forEach((item) => {
                                    item.checked = checked;
                                });
                            }
                            updateCalibrateDisplaysLabel();
                        });
                    });

                    updateCalibrateDisplaysLabel();
                    updateCalibrateSubmitState();
                }
            });
    }

    function filterCalibrateDisplays() {
        const query = (document.getElementById('calibrate-displays-search')?.value || '').trim().toLowerCase();
        const rows = document.querySelectorAll('#calibrate-displays-options > div');
        rows.forEach((row) => {
            const label = row.textContent.toLowerCase();
            row.style.display = !query || label.includes(query) ? '' : 'none';
        });
    }

    function initCalibrateSearchableDropdowns() {
        const facilityTrigger = document.getElementById('calibrate-facility-trigger');
        const workgroupTrigger = document.getElementById('calibrate-workgroup-trigger');
        const workstationTrigger = document.getElementById('calibrate-workstation-trigger');
        const displaysTrigger = document.getElementById('displays-dropdown');

        document.getElementById('calibrate-facility-search')?.addEventListener('input', (e) => {
            calibrateHierarchyState.facilitySearch = e.target.value || '';
            renderCalibrateNativeOptions('calibrate-facility-native', 'calibrate-facility-options', 'calibrate-facility-hint', calibrateHierarchyState.facilitySearch, (value) => {
                const select = document.getElementById('calibrate-facility-native');
                select.value = value;
                document.getElementById('calibrate-facility-label').textContent = select.options[select.selectedIndex]?.textContent || 'Please select';
                fetch_workgroups(select);
                closeCalibrateDropdowns();
            }, 'No facilities found');
        });
        document.getElementById('calibrate-workgroup-search')?.addEventListener('input', (e) => {
            calibrateHierarchyState.workgroupSearch = e.target.value || '';
            renderCalibrateNativeOptions('workgroups_field', 'calibrate-workgroup-options', 'calibrate-workgroup-hint', calibrateHierarchyState.workgroupSearch, (value) => {
                const select = document.getElementById('workgroups_field');
                select.value = value;
                document.getElementById('calibrate-workgroup-label').textContent = select.options[select.selectedIndex]?.textContent || 'Select Workgroup';
                fetch_workstations(select);
                closeCalibrateDropdowns();
            }, 'No workgroups found');
        });
        document.getElementById('calibrate-workstation-search')?.addEventListener('input', (e) => {
            calibrateHierarchyState.workstationSearch = e.target.value || '';
            renderCalibrateNativeOptions('workstations_field', 'calibrate-workstation-options', 'calibrate-workstation-hint', calibrateHierarchyState.workstationSearch, (value) => {
                const select = document.getElementById('workstations_field');
                select.value = value;
                document.getElementById('calibrate-workstation-label').textContent = select.options[select.selectedIndex]?.textContent || calibrationText.selectWorkstation;
                fetch_displays_checklist(select);
                closeCalibrateDropdowns();
            }, calibrationText.noWorkstationsFound);
        });
        document.getElementById('calibrate-displays-search')?.addEventListener('input', filterCalibrateDisplays);

        // SPA navigation replaces these controls. Remove the previous page's
        // listener so its detached triggers cannot close the current dropdown.
        if (window.__calibrateOutsideClickHandler) {
            document.removeEventListener('click', window.__calibrateOutsideClickHandler);
        }
        window.__calibrateOutsideClickHandler = (event) => {
            if (
                !document.getElementById('calibrate-facility-panel')?.contains(event.target) &&
                !facilityTrigger?.contains(event.target) &&
                !document.getElementById('calibrate-workgroup-panel')?.contains(event.target) &&
                !workgroupTrigger?.contains(event.target) &&
                !document.getElementById('calibrate-workstation-panel')?.contains(event.target) &&
                !workstationTrigger?.contains(event.target) &&
                !document.getElementById('displays_field')?.contains(event.target) &&
                !displaysTrigger?.contains(event.target) &&
                !document.getElementById('calibrate-displays-eye')?.contains(event.target)
            ) {
                closeCalibrateDropdowns();
            }
        };
        document.addEventListener('click', window.__calibrateOutsideClickHandler);
    }

    // Legacy Grid.js implementation (disabled after custom table migration)
    if (false) {
    document.addEventListener("DOMContentLoaded", function () {
        initCalibrateSearchableDropdowns();
        updateCalibrateSubmitState();
        const quickCalibrationForm = document.getElementById('display-calibration-quick-form');
        const customSearchParams = new URLSearchParams(window.location.search);
        const searchInput = document.getElementById('gridjs-custom-search');
        if (customSearchParams.has('keywords')) {
            searchInput.value = customSearchParams.get('keywords');
        }

        quickCalibrationForm?.addEventListener('submit', function (event) {
            event.preventDefault();

            if (typeof window.openTaskEditorWithPayload !== 'function') {
                return;
            }

            const facilityId = document.getElementById('calibrate-facility-native')?.value || '';
            const workgroupId = document.getElementById('workgroups_field')?.value || '';
            const workstationId = document.getElementById('workstations_field')?.value || '';
            const checkedDisplays = Array.from(document.querySelectorAll('#calibrate-displays-options input[name="displays[]"]:checked:not([data-select-all="1"])'))
                .map((input) => String(input.value || '').trim())
                .filter(Boolean);

            if (!facilityId) {
                window.notify?.('failed', 'Please select a facility first.');
                return;
            }

            if(!checkedDisplays.length){window.notify?.('failed','Select at least one display.');return;}
            window.openTaskEditorWithPayload({
                id: 0, displays: checkedDisplays, manual_task_group: 'calibration',
                facility2: facilityId, workgroup2: workgroupId, workstation2: workstationId
            }, { title: @json(__('Add Calibration task')) });
        });

        window.grid = Perfectlum.createGrid('tasks-grid', {
            columns: [
                {
                    name: gridjs.html(`<button type="button" data-calibration-sort="display_name"><span>${Perfectlum.escapeHtml(calibrationText.display)}</span><span data-calibration-sort-indicator="display_name">↕</span></button>`),
                    width: '40%',
                    formatter: (cell, row) => gridjs.html(`
                        <div data-calibration-row-trigger="${Perfectlum.escapeHtml(row.cells[9].data)}" class="calibration-display-cell cursor-pointer rounded-2xl px-1 py-1 transition hover:bg-slate-50">
                            <button type="button" onclick="event.stopPropagation(); openHierarchyEntity('display', ${Number(row.cells[10].data) || 0})" class="calibration-display-title text-left transition hover:text-sky-600 hover:underline">${Perfectlum.escapeHtml(cell)}</button>
                            <div class="calibration-display-meta">
                                <button type="button" onclick="event.stopPropagation(); openHierarchyEntity('workstation', ${Number(row.cells[11].data) || 0})" class="meta-link transition hover:text-emerald-600 hover:underline">${Perfectlum.escapeHtml(row.cells[1].data)}</button>
                                <span class="shrink-0">•</span>
                                <button type="button" onclick="event.stopPropagation(); openHierarchyEntity('workgroup', ${Number(row.cells[12].data) || 0})" class="meta-link transition hover:text-violet-600 hover:underline">${Perfectlum.escapeHtml(row.cells[2].data)}</button>
                                <span class="shrink-0">•</span>
                                <button type="button" onclick="event.stopPropagation(); openHierarchyEntity('facility', ${Number(row.cells[13].data) || 0})" class="meta-link transition hover:text-amber-600 hover:underline">${Perfectlum.escapeHtml(row.cells[3].data)}</button>
                            </div>
                        </div>
                    `)
                },
                { name: calibrationText.workstation, hidden: true },
                { name: calibrationText.workgroup, hidden: true },
                { name: calibrationText.facility, hidden: true },
                {
                    name: gridjs.html(`<button type="button" data-calibration-sort="task_name"><span>${Perfectlum.escapeHtml(calibrationText.taskType)}</span><span data-calibration-sort-indicator="task_name">↕</span></button>`),
                    width: '14%',
                    formatter: (cell, row) => gridjs.html(`<div data-calibration-row-trigger="${Perfectlum.escapeHtml(row.cells[9].data)}" class="cursor-pointer rounded-2xl px-1 py-1 transition hover:bg-slate-50"><span class="inline-flex rounded-full bg-sky-100 px-3 py-1 text-xs font-semibold text-sky-700">${Perfectlum.escapeHtml(cell)}</span></div>`)
                },
                {
                    name: gridjs.html(`<button type="button" data-calibration-sort="schedule_name"><span>${Perfectlum.escapeHtml(calibrationText.scheduleType)}</span><span data-calibration-sort-indicator="schedule_name">↕</span></button>`),
                    width: '14%',
                    formatter: (cell, row) => gridjs.html(`<div data-calibration-row-trigger="${Perfectlum.escapeHtml(row.cells[9].data)}" class="cursor-pointer rounded-2xl px-1 py-1 transition hover:bg-slate-50"><span class="ui-status-badge" data-tone="neutral">${Perfectlum.escapeHtml(cell)}</span></div>`)
                },
                {
                    name: gridjs.html(`<button type="button" data-calibration-sort="due_at"><span>${Perfectlum.escapeHtml(calibrationText.dueDate)}</span><span data-calibration-sort-indicator="due_at">↕</span></button>`),
                    width: '12%',
                    formatter: (cell, row) => {
                        const value = String(cell || '-');
                        return gridjs.html(`<div data-calibration-row-trigger="${Perfectlum.escapeHtml(row.cells[9].data)}" class="cursor-pointer rounded-2xl px-1 py-1 transition hover:bg-slate-50"><span class="text-sm font-semibold text-slate-900 whitespace-nowrap">${Perfectlum.escapeHtml(value)}</span></div>`);
                    }
                },
                {
                    name: gridjs.html(`<button type="button" data-calibration-sort="created_at"><span>${Perfectlum.escapeHtml(calibrationText.created)}</span><span data-calibration-sort-indicator="created_at">↓</span></button>`),
                    width: '12%',
                    formatter: (cell, row) => {
                        const value = String(cell || 'Not recorded');
                        const textClass = value === 'Not recorded' ? 'text-sm text-slate-400 whitespace-nowrap' : 'text-sm font-semibold text-slate-900 whitespace-nowrap';
                        return gridjs.html(`<div data-calibration-row-trigger="${Perfectlum.escapeHtml(row.cells[9].data)}" class="cursor-pointer rounded-2xl px-1 py-1 transition hover:bg-slate-50"><span class="${textClass}">${Perfectlum.escapeHtml(value)}</span></div>`);
                    }
                },
                {
                    name: calibrationText.actions,
                    width: '92px',
                    sort: false,
                    formatter: (_, row) => gridjs.html(renderCalibrationTaskActions(row.cells[9].data))
                },
                {
                    name: 'id', // Hidden column for ID
                    hidden: true
                },
                {
                    name: 'display_id',
                    hidden: true
                },
                {
                    name: 'workstation_id',
                    hidden: true
                },
                {
                    name: 'workgroup_id',
                    hidden: true
                },
                {
                    name: 'facility_id',
                    hidden: true
                }
            ],
            server: {
                url: calibrationTasksUrl(searchInput.value || ''),
                then: data => {
                    setTimeout(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); }, 50);
                    setTimeout(updateCalibrationSortIndicators, 0);
                    
                    if (data && data.data) {
                        calibrationTaskRows.clear();
                        data.data.forEach((item) => calibrationTaskRows.set(String(item.id), item));
                        return data.data.map(item => [
                            item.displayName,
                            item.wsName,
                            item.wgName,
                            item.facName,
                            item.taskName,
                            item.scheduleName,
                            item.dueAt,
                            item.createdAt,
                            '', // Actions
                            item.id, // Hidden task ID
                            item.displayId,
                            item.workstationId,
                            item.workgroupId,
                            item.facilityId
                        ]);
                    }
                    return [];
                },
                total: data => data.total || 0,
                handle: (res) => {
                    if (res.status === 404) return {data: []};
                    if (res.ok) return res.json();
                    throw Error(calibrationText.unableToLoadData);
                }
            },
            pagination: {
                enabled: true,
                limit: 10,
                server: {
                    url: (prev, page, limit) => {
                        const params = new URLSearchParams(prev.split('?')[1] || '');
                        const keyword = params.get('search') || (searchInput.value || '');
                        return calibrationTasksUrl(keyword, page + 1, limit);
                    }
                }
            },
            sort: false,
            search: false,
            className: {
                table: 'w-full text-sm text-left',
                thead: 'bg-gray-50/50',
                th: 'px-7 py-4 text-xs font-black uppercase tracking-wider text-gray-400 border-b border-gray-100 bg-transparent align-middle',
                td: 'px-7 py-5 border-b border-gray-50 bg-transparent align-middle',
                container: 'group',
                pagination: 'flex justify-between items-center text-xs font-medium text-gray-500'
            },
            language: {
                search: { placeholder: calibrationText.searchCalibrationTasks },
                pagination: {
                    previous: calibrationText.previous,
                    next: calibrationText.next,
                    showing: calibrationText.showing,
                    results: () => calibrationText.results,
                },
                loading: calibrationText.loading,
                noRecordsFound: calibrationText.noMatchingRecordsFound,
                error: calibrationText.unableToLoadData,
            }
        });

        // Hide default gridjs search completely since we are using custom one 
        const defaultSearch = document.querySelector('.gridjs-search');
        if(defaultSearch) defaultSearch.style.display = 'none';
        updateCalibrationSortIndicators();

        document.addEventListener('click', function (event) {
            const sortButton = event.target.closest('[data-calibration-sort]');
            if (!sortButton) return;
            event.preventDefault();

            const key = sortButton.getAttribute('data-calibration-sort');
            if (!key) return;
            if (calibrationGridState.sortKey === key) {
                calibrationGridState.sortOrder = calibrationGridState.sortOrder === 'asc' ? 'desc' : 'asc';
            } else {
                calibrationGridState.sortKey = key;
                calibrationGridState.sortOrder = (key === 'due_at' || key === 'created_at') ? 'desc' : 'asc';
            }
            updateCalibrationSortIndicators();
            window.grid.updateConfig({
                server: {
                    url: calibrationTasksUrl(searchInput.value || ''),
                    then: window.grid.config.server.then,
                    handle: window.grid.config.server.handle
                }
            }).forceRender();
        });

        // Connect custom search input to Grid.js
        let searchTimeout;
        searchInput.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const keyword = e.target.value;
                const url = new URL(window.location);
                if (keyword) {
                    url.searchParams.set('keywords', keyword);
                } else {
                    url.searchParams.delete('keywords');
                }
                window.history.replaceState(window.history.state, '', url);

                // Re-fetch data
                window.grid.updateConfig({
                    server: {
                        url: calibrationTasksUrl(keyword),
                        then: window.grid.config.server.then,
                        handle: window.grid.config.server.handle
                    }
                }).forceRender();
            }, 500);
        });
    });
    }

    function renderCalibrationPager() {
        const totalPages = Math.max(1, Math.ceil(calibrationTableState.total / calibrationTableState.limit));
        const currentPage = Math.min(calibrationTableState.page, totalPages);
        const from = calibrationTableState.total === 0 ? 0 : ((currentPage - 1) * calibrationTableState.limit) + 1;
        const to = Math.min(calibrationTableState.total, currentPage * calibrationTableState.limit);

        const summary = document.getElementById('calibration-table-summary');
        const meta = document.getElementById('calibration-table-meta');
        const pageLabel = document.getElementById('calibration-page-label');
        const prevBtn = document.getElementById('calibration-page-prev');
        const nextBtn = document.getElementById('calibration-page-next');

        if (summary) {
            summary.textContent = calibrationTableState.errorMessage ? calibrationText.unableToLoadData : calibrationTableState.loading ? calibrationText.loading : `${calibrationText.showing} ${from}-${to} of ${calibrationTableState.total} ${calibrationText.results}`;
        }
        if (meta) {
            meta.textContent = calibrationTableState.errorMessage ? calibrationText.unableToLoadData : calibrationTableState.loading ? calibrationText.loading : `${calibrationTableState.total} ${calibrationText.results}`;
            meta.setAttribute('role', 'status');
            meta.setAttribute('aria-live', 'polite');
            meta.setAttribute('aria-busy', String(calibrationTableState.loading));
        }
        if (pageLabel) {
            pageLabel.textContent = `Page ${currentPage} / ${totalPages}`;
        }
        if (prevBtn) prevBtn.disabled = calibrationTableState.loading || Boolean(calibrationTableState.errorMessage) || currentPage <= 1;
        if (nextBtn) nextBtn.disabled = calibrationTableState.loading || Boolean(calibrationTableState.errorMessage) || currentPage >= totalPages;
    }

    function renderCalibrationDateTimeCell(value, primaryClass, secondaryClass = 'type-data-secondary whitespace-nowrap') {
        const raw = String(value || '').trim();
        if (!raw || raw === '-') {
            return `<span class="${primaryClass}">-</span>`;
        }

        const match = raw.match(/^(.*?)(?:\s+(\d{1,2}:\d{2}(?::\d{2})?))$/);
        if (!match) {
            return `<span class="${primaryClass}">${Perfectlum.escapeHtml(raw)}</span>`;
        }

        const datePart = (match[1] || '').trim();
        const timePart = (match[2] || '').trim();

        return `
            <span class="type-data-date flex flex-col items-center text-center">
                <span class="${primaryClass}">${Perfectlum.escapeHtml(datePart || raw)}</span>
                <span class="${secondaryClass}">${Perfectlum.escapeHtml(timePart)}</span>
            </span>
        `;
    }

    function renderCalibrationMetaButton(type, id, label, badge) {
        const safeLabel = String(label || '').trim();
        const numericId = Number(id) || 0;
        if (!numericId || !safeLabel || safeLabel === '-') {
            return '';
        }

        return `
            <button type="button" onclick="event.stopPropagation(); openHierarchyEntity('${Perfectlum.escapeHtml(type)}', ${numericId})" title="${Perfectlum.escapeHtml(safeLabel)}" class="calibration-display-meta-button">
                <span class="calibration-display-meta-badge">${Perfectlum.escapeHtml(badge)}</span>
                <span class="calibration-display-meta-label">${Perfectlum.escapeHtml(safeLabel)}</span>
            </button>
        `;
    }

    function renderCalibrationDisplayCell(item) {
        const workstation = renderCalibrationMetaButton('workstation', item.workstationId, item.wsName, 'WS');
        const workgroup = renderCalibrationMetaButton('workgroup', item.workgroupId, item.wgName, 'WG');
        const facility = renderCalibrationMetaButton('facility', item.facilityId, item.facName, 'F');
        const meta = [workstation, workgroup, facility]
            .filter(Boolean)
            .join('<span class="calibration-display-separator">•</span>');

        return `
            <div class="calibration-display-cell">
                <a href="{{ url('displays') }}/${Number(item.displayId)}" title="${Perfectlum.escapeHtml(item.displayName || '-')}" class="calibration-display-title text-left transition hover:text-sky-600 hover:underline">${Perfectlum.displayIdentity(item.displayName)}</a>
                <div class="calibration-display-meta">${meta}</div>
            </div>
        `;
    }

    function renderCalibrationRows() {
        const body = document.getElementById('calibration-tasks-body');
        if (!body) return;

        if (calibrationTableState.loading) {
            body.innerHTML = `<tr><td colspan="7" class="calibration-empty"><div data-pl-skeleton="table" role="status" aria-label="${Perfectlum.escapeHtml(calibrationText.loading)}">${Perfectlum.escapeHtml(calibrationText.loading)}</div></td></tr>`;
            return;
        }

        const items = Array.from(calibrationTaskRows.values());
        if (calibrationTableState.errorMessage) {
            body.innerHTML = `<tr><td colspan="7" class="calibration-empty">${Perfectlum.tableMessage(calibrationText.unableToLoadData, calibrationTableState.errorMessage, { retry: true, error: true })}</td></tr>`;
            return;
        }

        if (!items.length) {
            body.innerHTML = `<tr><td colspan="7" class="calibration-empty">${Perfectlum.tableMessage(calibrationText.noMatchingRecordsFound, 'Select a location and display to create a calibration task, or adjust the search.')}</td></tr>`;
            return;
        }

        body.innerHTML = items.map((item) => {
            const createdValue = String(item.createdAt || calibrationText.notRecorded);
            const dueCritical = item.dueColor === 'danger';
            const createdClass = (createdValue === calibrationText.notRecorded || createdValue === 'Not recorded')
                ? 'text-sm text-slate-400 whitespace-nowrap'
                : 'text-sm font-semibold text-slate-900 whitespace-nowrap';
            const dueClass = dueCritical
                ? 'text-xs font-semibold text-red-600 whitespace-nowrap'
                : item.dueColor === 'warning'
                    ? 'text-xs font-semibold text-amber-700 whitespace-nowrap'
                    : 'text-xs font-medium text-slate-700 whitespace-nowrap';

            return `
                <tr>
                    <td>${renderCalibrationDisplayCell(item)}</td>
                    <td><div class="calibration-task-type"><button type="button" class="sync-task-link font-semibold" aria-haspopup="dialog" data-task-information="${Number(item.id)}" data-task-kind="task" aria-label="View task information: ${Perfectlum.escapeHtml(item.taskName || 'Calibration')}">${Perfectlum.escapeHtml(item.taskName || 'Calibration')}</button>${item.statusLabel ? Perfectlum.badge(item.statusLabel, item.statusTone) : ''}</div></td>
                    <td><div data-calibration-row-trigger="${Perfectlum.escapeHtml(item.id)}" class="calibration-cell-center cursor-pointer rounded-2xl px-1 py-1 transition hover:bg-slate-50"><span class="ui-status-badge" data-tone="neutral">${Perfectlum.escapeHtml(item.scheduleName || '-')}</span></div></td>
                    <td>${window.TaskInformation.renderExecution(item)}</td>
                    <td data-calibration-row-trigger="${Number(item.id)}" class="cursor-pointer">
                        ${item.information?.current?.key === 'due' ? '<span class="sync-help text-center">Due since</span>' : ''}
                        <div class="type-data-date text-center">${renderCalibrationDateTimeCell(item.dueAt || '-', dueClass)}</div>
                        <span class="sync-help text-center">${Perfectlum.escapeHtml(item.information?.timezone || '')}</span>
                    </td>
                    <td><div data-calibration-row-trigger="${Perfectlum.escapeHtml(item.id)}" class="calibration-cell-center cursor-pointer rounded-2xl px-1 py-1 transition hover:bg-slate-50">${renderCalibrationDateTimeCell(createdValue, createdClass)}</div></td>
                    <td>${renderCalibrationTaskActions(item.id)}</td>
                </tr>
            `;
        }).join('');

        window.lucide?.createIcons();
    }

    window.RemoteRefresh?.register('table-calibration', {root:'.calibration-jobs-shell', clock:true, blocked:()=>calibrationTableState.fetching, refresh:()=>loadCalibrationTasks({silent:true})});

    async function loadCalibrationTasks(options = {}) {
        if (calibrationTableState.disposed) return false;
        const silent = Boolean(options.silent);
        if (silent && calibrationTableState.fetching) return false;
        if (calibrationTableState.fetching) { calibrationTableState.pendingRefresh = true; return; }
        calibrationTableState.fetching = true;
        calibrationTableState.fetchController = new AbortController();
        calibrationTableState.errorMessage = '';
        if (!silent) {
        calibrationTableState.loading = true;
        renderCalibrationPager();
        renderCalibrationRows();
        }

        calibrationTableState.errorMessage = '';
        try {
            const tableWorkspaceUrl = calibrationTasksUrl(calibrationTableState.search, calibrationTableState.page, calibrationTableState.limit);
            const payload = await Perfectlum.request(tableWorkspaceUrl, {
                signal: calibrationTableState.fetchController.signal,
            });
            if (calibrationTableState.disposed) return false;
            window.TableWorkspace?.record('calibration', tableWorkspaceUrl, payload);
            const rows = Array.isArray(payload?.data) ? payload.data : [];
            calibrationTaskRows.clear();
            rows.forEach((item) => calibrationTaskRows.set(String(item.id), item));
            calibrationTableState.total = Number(payload?.total || rows.length || 0);

            const totalPages = Math.max(1, Math.ceil(calibrationTableState.total / calibrationTableState.limit));
            if (calibrationTableState.page > totalPages) {
                calibrationTableState.page = totalPages;
                calibrationTableState.pendingRefresh = true;
                return;
            }
        } catch (error) {
            if (calibrationTableState.disposed || error?.name === 'AbortError') return false;
            if (silent) throw error;
            calibrationTaskRows.clear();
            calibrationTableState.total = 0;
            calibrationTableState.errorMessage = error.message || calibrationText.unableToLoadData;
        } finally {
            calibrationTableState.fetchController = null;
            calibrationTableState.fetching = false;
            calibrationTableState.loading = false;
            if (!calibrationTableState.disposed) {
                renderCalibrationRows();
                renderCalibrationPager();
                if (calibrationTableState.pendingRefresh) {
                    calibrationTableState.pendingRefresh = false;
                    loadCalibrationTasks();
                }
            }
        }
    }

    function updateCalibrationSearchClearButton() {
        const searchInput = document.getElementById('gridjs-custom-search');
        const clearButton = document.getElementById('calibration-table-search-clear');
        if (!searchInput || !clearButton) return;
        clearButton.hidden = !String(searchInput.value || '').trim();
    }

    function initCalibrationPage() {
        const body = document.getElementById('calibration-tasks-body');
        if (!body || body.dataset.calibrationInitialized === '1') {
            return;
        }
        body.dataset.calibrationInitialized = '1';
        bindCalibrationTaskActions();
        body.addEventListener('click', (event) => {
            if (event.target.closest('[data-table-retry]')) loadCalibrationTasks();
        });

        const calibrationJobModal = document.getElementById('calibration-job-modal');
        if (calibrationJobModal && calibrationJobModal.dataset.dismissBound !== '1') {
            calibrationJobModal.dataset.dismissBound = '1';
            calibrationJobModal.querySelectorAll('[data-calibration-job-dismiss="1"]').forEach((node) => {
                node.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    closeCalibrationJobModal();
                });
            });
        }

        initCalibrateSearchableDropdowns();
        const quickCalibrationForm = document.getElementById('display-calibration-quick-form');
        const calibrationLocationRoot = document.getElementById('calibration-location');
        if (calibrationLocationRoot && window.PerfectlumLocationPicker) {
            calibrationLocationRoot.locationPicker = new window.PerfectlumLocationPicker(calibrationLocationRoot, {
                facilitySelectId: 'calibrate-facility-native',
                workgroupSelectId: 'workgroups_field',
                workstationSelectId: 'workstations_field',
                groupsUrl: @json(url('fetch-groups')),
                workstationsUrl: @json(url('fetch-workstations')),
                csrfToken: @json(csrf_token()),
                placeholder: @json(__('Select location')),
                allowAll: false,
                requireWorkstation: true,
                entityLabels: { facility: @json(__('Facility')), workgroup: @json(__('Workgroup')), workstation: @json(__('Workstation')) },
                onApply: async ({ facility, workgroup, workstation }) => {
                    closeCalibrateDropdowns();
                    document.getElementById('calibrate-displays-search').value = '';
                    const facilitySelect = document.getElementById('calibrate-facility-native');
                    const workgroupSelect = document.getElementById('workgroups_field');
                    const workstationSelect = document.getElementById('workstations_field');
                    document.getElementById('submit_btn').disabled = true;
                    document.getElementById('displays-dropdown').disabled = true;
                    document.getElementById('calibrate-displays-options').replaceChildren();
                    document.getElementById('calibrate-displays-label').textContent = 'Loading displays...';
                    document.getElementById('calibrate-displays-eye').classList.add('hidden');
                    document.getElementById('calibrate-selected-summary').classList.add('hidden');
                    facilitySelect.value = facility;
                    document.getElementById('calibrate-facility-label').textContent = facilitySelect.selectedOptions[0]?.textContent || 'Please select';
                    await fetch_workgroups(facilitySelect);
                    workgroupSelect.value = workgroup || '';
                    if (workgroup && workgroupSelect.value !== workgroup) throw new Error('Workgroup is no longer available.');
                    document.getElementById('calibrate-workgroup-label').textContent = workgroupSelect.selectedOptions[0]?.textContent || 'Select Workgroup';
                    if (workgroup) await fetch_workstations(workgroupSelect);
                    workstationSelect.value = workstation || '';
                    if (workstation && workstationSelect.value !== workstation) throw new Error('Workstation is no longer available.');
                    document.getElementById('calibrate-workstation-label').textContent = workstationSelect.selectedOptions[0]?.textContent || 'Select Workstation';
                    if (workstation) await fetch_displays_checklist(workstationSelect);
                    updateCalibrateSubmitState();
                },
            });
        }
        const searchInput = document.getElementById('gridjs-custom-search');
        const customSearchParams = new URLSearchParams(window.location.search);
        const initialKeyword = customSearchParams.get('keywords') || '';
        if (searchInput) {
            searchInput.value = initialKeyword;
        }
        calibrationTableState.search = initialKeyword;
        calibrationTableState.dueScope = customSearchParams.get('due_scope') === 'due' ? 'due' : 'all';
        updateCalibrationSearchClearButton();
        updateCalibrationScopeButtons();

        quickCalibrationForm?.addEventListener('submit', function (event) {
            event.preventDefault();

            if (typeof window.openTaskEditorWithPayload !== 'function') {
                return;
            }

            const facilityId = document.getElementById('calibrate-facility-native')?.value || '';
            const workgroupId = document.getElementById('workgroups_field')?.value || '';
            const workstationId = document.getElementById('workstations_field')?.value || '';
            const checkedDisplays = Array.from(document.querySelectorAll('#calibrate-displays-options input[name="displays[]"]:checked:not([data-select-all="1"])'))
                .map((input) => String(input.value || '').trim())
                .filter(Boolean);

            if (!facilityId) {
                window.notify?.('failed', 'Please select a facility first.');
                return;
            }

            if(!checkedDisplays.length){window.notify?.('failed','Select at least one display.');return;}
            window.openTaskEditorWithPayload({
                id: 0, displays: checkedDisplays, manual_task_group: 'calibration',
                facility2: facilityId, workgroup2: workgroupId, workstation2: workstationId
            }, { title: @json(__('Add Calibration task')) });
        });

        document.querySelectorAll('[data-calibration-sort]').forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                const key = button.getAttribute('data-calibration-sort');
                if (!key) return;
                if (calibrationGridState.sortKey === key) {
                    calibrationGridState.sortOrder = calibrationGridState.sortOrder === 'asc' ? 'desc' : 'asc';
                } else {
                    calibrationGridState.sortKey = key;
                    calibrationGridState.sortOrder = (key === 'due_at' || key === 'created_at') ? 'desc' : 'asc';
                }
                calibrationTableState.page = 1;
                updateCalibrationSortIndicators();
                updateCalibrationExportUrls();
                loadCalibrationTasks();
            });
        });

        searchInput?.addEventListener('input', function (e) {
            updateCalibrationSearchClearButton();
            clearTimeout(calibrationTableState.searchTimer);
            calibrationTableState.searchTimer = setTimeout(() => {
                calibrationTableState.searchTimer = null;
                const keyword = String(e.target.value || '').trim();
                const url = new URL(window.location);
                if (keyword) {
                    url.searchParams.set('keywords', keyword);
                } else {
                    url.searchParams.delete('keywords');
                }
                if (calibrationTableState.dueScope === 'due') {
                    url.searchParams.set('due_scope', 'due');
                } else {
                    url.searchParams.delete('due_scope');
                }
                window.history.replaceState(window.history.state, '', url);
                calibrationTableState.search = keyword;
                calibrationTableState.page = 1;
                updateCalibrationExportUrls();
                loadCalibrationTasks();
            }, 400);
        });

        document.getElementById('calibration-table-search-clear')?.addEventListener('click', () => {
            if (!searchInput) return;
            clearTimeout(calibrationTableState.searchTimer);
            calibrationTableState.searchTimer = null;
            searchInput.value = '';
            updateCalibrationSearchClearButton();
            const url = new URL(window.location);
            url.searchParams.delete('keywords');
            if (calibrationTableState.dueScope === 'due') {
                url.searchParams.set('due_scope', 'due');
            } else {
                url.searchParams.delete('due_scope');
            }
            window.history.replaceState(window.history.state, '', url);
            calibrationTableState.search = '';
            calibrationTableState.page = 1;
            updateCalibrationExportUrls();
            loadCalibrationTasks();
            searchInput.focus();
        });

        document.getElementById('calibration-page-prev')?.addEventListener('click', () => {
            if (calibrationTableState.page <= 1 || calibrationTableState.loading) return;
            calibrationTableState.page -= 1;
            loadCalibrationTasks();
        });

        document.getElementById('calibration-page-next')?.addEventListener('click', () => {
            const totalPages = Math.max(1, Math.ceil(calibrationTableState.total / calibrationTableState.limit));
            if (calibrationTableState.page >= totalPages || calibrationTableState.loading) return;
            calibrationTableState.page += 1;
            loadCalibrationTasks();
        });

        document.querySelectorAll('[data-calibration-scope]').forEach((button) => {
            button.addEventListener('click', () => {
                const scope = String(button.getAttribute('data-calibration-scope') || 'all');
                if (scope === calibrationTableState.dueScope) {
                    return;
                }
                calibrationTableState.dueScope = scope;
                calibrationTableState.page = 1;
                const url = new URL(window.location);
                if (scope === 'due') {
                    url.searchParams.set('due_scope', 'due');
                } else {
                    url.searchParams.delete('due_scope');
                }
                window.history.replaceState(window.history.state, '', url);
                updateCalibrationScopeButtons();
                updateCalibrationExportUrls();
                loadCalibrationTasks();
            });
        });

        updateCalibrationSortIndicators();
        updateCalibrationScopeButtons();
        updateCalibrationExportUrls();
        loadCalibrationTasks();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCalibrationPage, { once: true });
    } else {
        initCalibrationPage();
    }

    window.calibrationPageCleanup = function () {
        calibrationTableState.disposed = true;
        clearTimeout(calibrationTableState.searchTimer);
        calibrationTableState.searchTimer = null;
        calibrationTableState.fetchController?.abort();
        document.removeEventListener('click', window.__calibrateOutsideClickHandler);
        window.__calibrateOutsideClickHandler = null;
        window.removeEventListener('task-saved', window.__calibrateTaskSavedHandler);
        window.__calibrateTaskSavedHandler = null;
        closeCalibrateDropdowns();
        closeCalibrationTaskMenus();
        calibrationActionEvents?.abort();
        calibrationMenu?.remove();
        calibrationMenu = null;
        closeCalibrationJobModal();
    };
    window.calibrationPageMount = initCalibrationPage;

    async function deleteCalibrationTask(id) {
        const formData = new FormData();
        formData.append('_token', @json(csrf_token()));
        formData.append('id', id);

        try {
            const payload = await Perfectlum.postForm(@json(url('delete-task')), formData);
            if (!payload.success) {
                notify('failed', payload.msg || calibrationText.deletionFailed);
                return;
            }
            notify('success', payload.msg || calibrationText.taskDeletedSuccessfully);
            loadCalibrationTasks();
        } catch (error) {
            notify('failed', calibrationText.deletionFailed);
        }
    }

    function bindCalibrationTaskActions() {
        calibrationActionEvents?.abort();
        calibrationActionEvents = new AbortController();
        const options = { signal: calibrationActionEvents.signal };
        document.addEventListener('click', (event) => {
            const toggle = event.target.closest('[data-calibration-task-toggle]');
            if (toggle) {
                const task = calibrationTaskRows.get(toggle.dataset.calibrationTaskToggle);
                const willOpen = task && calibrationMenuButton !== toggle;
                closeCalibrationTaskMenus();
                if (willOpen) openCalibrationTaskMenu(toggle, task);
                return;
            }

            if (calibrationMenu?.contains(event.target)) {
                const trigger = calibrationMenuButton;
                const task = calibrationTaskRows.get(trigger?.dataset.calibrationTaskToggle);
                if (!task) return;
                if (event.target.closest('[data-calibration-task-details]')) {
                    closeCalibrationTaskMenus();
                    window.TaskInformation?.open(task.id, 'task', trigger);
                } else if (task.canDelete && event.target.closest('[data-calibration-task-delete]')) {
                    closeCalibrationTaskMenus();
                    trigger.focus({ preventScroll: true });
                    window.openTaskDeleteConfirm?.({
                        title: calibrationText.deleteCalibrationTitle,
                        onConfirm: () => deleteCalibrationTask(task.id),
                    });
                }
                return;
            }

            closeCalibrationTaskMenus();
            const rowTrigger = event.target.closest('[data-calibration-row-trigger]');
            if (rowTrigger) {
                window.TaskInformation?.open(rowTrigger.dataset.calibrationRowTrigger, 'task', rowTrigger);
            }
        }, options);

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !calibrationMenuButton) return;
            const trigger = calibrationMenuButton;
            closeCalibrationTaskMenus();
            trigger.focus({ preventScroll: true });
        }, options);
    }

    if (window.__calibrateTaskSavedHandler) {
        window.removeEventListener('task-saved', window.__calibrateTaskSavedHandler);
    }
    window.__calibrateTaskSavedHandler = () => {
        resetCalibrationQuickForm();
        loadCalibrationTasks();
    };
    window.addEventListener('task-saved', window.__calibrateTaskSavedHandler);

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-calibration-job-dismiss="1"]')) {
            event.preventDefault();
            closeCalibrationJobModal();
        }
    });

    window.fetch_workgroups = fetch_workgroups;
    window.fetch_workstations = fetch_workstations;
    window.fetch_displays_checklist = fetch_displays_checklist;
    window.openHierarchyEntity = openHierarchyEntity;
    })();
</script>

{{-- PerfectLum keeps a single editor in the persistent shell footer. --}}
@includeUnless(session('platform', 'perfectlum') === 'perfectlum', 'tasks.schedule_task_modal')
@include('tasks.delete_task_confirm_modal')
@include('common.navigations.footer')
