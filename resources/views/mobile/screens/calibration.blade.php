@extends('mobile.layouts.app')

@php
    $filters = $calibrationFilters ?? [];
@endphp

@push('head')
    <style>
        #mobile-main-content {
            padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
            background:
                radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
                linear-gradient(180deg, #f9fbfd 0%, #eef5fa 46%, #f8fafc 100%) !important;
        }

        .mobile-Calibration-screen {
            box-sizing: border-box;
            display: grid;
            gap: 0.64rem;
            align-content: start;
            grid-auto-rows: max-content;
            width: min(100%, 440px);
            max-width: 100vw;
            min-height: calc(100vh - 5rem);
            padding: calc(max(1.1rem, env(safe-area-inset-top)) + 7.72rem) 20px 1rem;
            overflow-x: hidden;
        }

        .mobile-Calibration-screen > * {
            box-sizing: border-box;
            min-width: 0;
            max-width: 100%;
        }

        .mobile-Calibration-sticky-top {
            position: fixed;
            top: 0;
            left: 50%;
            z-index: 940;
            display: grid;
            gap: 1rem;
            width: min(100vw, 440px);
            max-width: 440px;
            box-sizing: border-box;
            margin: 0;
            padding: max(1.1rem, env(safe-area-inset-top)) 20px 0.72rem;
            background:
                radial-gradient(circle at 88% 0%, rgba(14,165,233,0.15), transparent 38%),
                linear-gradient(180deg, rgba(249,251,253,0.99) 0%, rgba(238,245,250,0.97) 100%);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(203,213,225,0.42);
            transform: translateX(-50%);
        }

        .mobile-Calibration-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 0;
        }

        .mobile-Calibration-title {
            margin: 0;
            font-size: var(--type-page);
            line-height: 1;
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.065em;
            color: #111827;
        }

        .mobile-Calibration-actions {
            display: inline-flex;
            align-items: center;
            gap: 0.56rem;
        }

        .mobile-Calibration-icon-btn {
            position: relative;
            display: inline-flex;
            width: 2.7rem;
            height: 2.7rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.76);
            border-radius: 0.84rem;
            background: rgba(255,255,255,0.88);
            color: #475569;
            box-shadow: 0 8px 22px rgba(15,23,42,0.06);
        }

        .mobile-Calibration-icon-btn .notif-dot {
            position: absolute;
            top: 0.52rem;
            right: 0.5rem;
            width: 0.42rem;
            height: 0.42rem;
            border: 1.5px solid #fff;
            border-radius: 999px;
            background: #e11d48;
        }

        .mobile-Calibration-search-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto auto;
            gap: 0.5rem;
            align-items: center;
        }

        .mobile-Calibration-search {
            display: flex;
            align-items: center;
            gap: 0.56rem;
            height: 2.72rem;
            border: 1px solid rgba(203,213,225,0.74);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0 0.78rem;
            box-shadow: 0 8px 20px rgba(15,23,42,0.028);
            color: #64748b;
        }

        .mobile-Calibration-search input {
            min-width: 0;
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            padding: 0;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-Calibration-action-btn {
            display: inline-flex;
            width: 2.72rem;
            height: 2.72rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.76);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.92);
            color: #64748b;
            box-shadow: 0 8px 20px rgba(15,23,42,0.028);
        }

        .mobile-Calibration-action-btn.primary {
            border-color: rgba(14,165,233,0.28);
            background: linear-gradient(180deg, #38bdf8, #0284c7);
            color: #fff;
            box-shadow: 0 10px 22px rgba(14,165,233,0.2);
        }

        .mobile-Calibration-control-row {
            display: grid;
            grid-template-columns: minmax(0,1fr);
            gap: 0.46rem;
        }

        .mobile-Calibration-control-row.two {
            grid-template-columns: minmax(0,1fr) minmax(0,1fr);
        }

        .mobile-Calibration-picker-button {
            min-width: 0;
            height: 2.58rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 999px;
            background: rgba(255,255,255,0.88);
            padding: 0 0.82rem;
            color: #475569;
            box-shadow: 0 8px 20px rgba(15,23,42,0.025);
        }

        .mobile-Calibration-picker-button span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-Calibration-filters {
            display: flex;
            gap: 0.44rem;
            align-items: center;
            overflow-x: auto;
            padding: 0.04rem 0 0.12rem;
            scrollbar-width: none;
        }

        .mobile-Calibration-filters::-webkit-scrollbar { display: none; }

        .mobile-Calibration-filter {
            flex: 0 0 auto;
            height: 2rem;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 999px;
            background: rgba(255,255,255,0.9);
            padding: 0.42rem 0.7rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #64748b;
        }

        .mobile-Calibration-filter.is-active {
            border-color: rgba(14,165,233,0.44);
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mobile-Calibration-list {
            display: grid;
            gap: 0.56rem;
            align-content: start;
            overflow: hidden;
        }

        .mobile-Calibration-loading,
        .mobile-Calibration-empty,
        .mobile-Calibration-skeleton {
            border-radius: 0.82rem;
            border: 1px dashed rgba(148,163,184,0.28);
            background: rgba(255,255,255,0.78);
            padding: 0.9rem;
            color: #64748b;
            text-align: center;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-Calibration-skeleton {
            min-height: 6.5rem;
            border-style: solid;
            background: linear-gradient(90deg, rgba(255,255,255,0.82), rgba(226,232,240,0.82), rgba(255,255,255,0.82));
            background-size: 220% 100%;
            animation: mobileCalibrationShimmer 1.15s linear infinite;
        }

        @keyframes mobileCalibrationShimmer {
            to { background-position: -220% 0; }
        }

        .mobile-Calibration-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 9930;
            display: none;
            background: rgba(15,23,42,0.38);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .mobile-Calibration-modal-overlay.is-open {
            display: block;
        }

        .mobile-Calibration-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            width: min(100vw, 440px);
            max-height: 78dvh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border-radius: 0.82rem 0.82rem 0 0;
            background: linear-gradient(180deg, #fff, #f8fafc);
            box-shadow: 0 -22px 60px rgba(15,23,42,0.18);
            transform: translate3d(-50%, 105%, 0);
            transition: transform 340ms cubic-bezier(0.32, 0.72, 0, 1);
        }

        .mobile-Calibration-modal-overlay.is-open .mobile-Calibration-sheet {
            transform: translate3d(-50%, 0, 0);
        }

        .mobile-Calibration-sheet-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(226,232,240,0.9);
            padding: 0.78rem 1rem;
        }

        .mobile-Calibration-sheet-title {
            margin: 0;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mobile-Calibration-close {
            display: inline-flex;
            width: 2.55rem;
            height: 2.55rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.76);
            border-radius: 0.62rem;
            background: #fff;
            color: #64748b;
        }

        .mobile-Calibration-sheet-body {
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 0.82rem 1rem calc(1rem + env(safe-area-inset-bottom));
        }

        .mobile-Calibration-sheet-body .mobile-Calibration-search {
            margin-bottom: 0.68rem;
        }

        .mobile-Calibration-picker-list {
            display: grid;
            gap: 0.48rem;
        }

        .mobile-Calibration-picker-option {
            width: 100%;
            display: grid;
            gap: 0.28rem;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0.72rem;
            text-align: left;
        }

        .mobile-Calibration-picker-option.is-active {
            background: rgba(14,165,233,0.1);
            border-color: rgba(14,165,233,0.34);
        }

        .mobile-Calibration-picker-option strong,
        .mobile-Calibration-picker-option span {
            display: block;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-Calibration-picker-option strong {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-Calibration-picker-option span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-Calibration-filter-body {
            display: grid;
            gap: 0.9rem;
        }

        .mobile-Calibration-filter-section {
            display: grid;
            gap: 0.42rem;
        }

        .mobile-Calibration-filter-title {
            margin: 0;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-Calibration-choice-row {
            display: flex;
            gap: 0.44rem;
            width: calc(100% + 2rem);
            max-width: none;
            margin-right: -1rem;
            overflow-x: auto;
            overflow-y: hidden;
            padding: 0 1rem 0.12rem 0;
            overscroll-behavior-x: contain;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-x;
            scrollbar-width: none;
        }

        .mobile-Calibration-choice-row.is-draggable {
            cursor: grab;
            user-select: none;
        }

        .mobile-Calibration-choice-row::-webkit-scrollbar { display: none; }

        .mobile-Calibration-choice {
            flex: 0 0 auto;
            min-height: 2.16rem;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.62rem;
            background: rgba(255,255,255,0.94);
            padding: 0.52rem 0.76rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-Calibration-choice.is-active {
            border-color: rgba(14,165,233,0.42);
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mobile-Calibration-scope-grid {
            display: grid;
            gap: 0.48rem;
        }

        .mobile-Calibration-scope-button {
            display: flex;
            min-width: 0;
            min-height: 2.7rem;
            align-items: center;
            justify-content: space-between;
            gap: 0.72rem;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.62rem;
            background: rgba(255,255,255,0.94);
            padding: 0.58rem 0.72rem;
            color: #475569;
            text-align: left;
        }

        .mobile-Calibration-scope-button span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-Calibration-sheet-footer {
            position: sticky;
            bottom: 0;
            display: grid;
            grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.2fr);
            gap: 0.58rem;
            margin: 1.24rem -1rem calc(-1rem - env(safe-area-inset-bottom));
            border-top: 1px solid rgba(226,232,240,0.94);
            background: rgba(248,250,252,0.96);
            padding: 0.72rem 1rem calc(0.72rem + env(safe-area-inset-bottom));
        }

        .mobile-Calibration-footer-btn {
            display: inline-flex;
            min-height: 2.72rem;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 0.62rem;
            background: rgba(241,245,249,0.98);
            color: #475569;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-Calibration-footer-btn.primary {
            background: linear-gradient(180deg, #38bdf8, #0284c7);
            color: #fff;
        }

        .mobile-Calibration-add-body {
            display: grid;
            gap: 0.72rem;
            padding-bottom: 5.3rem;
        }

        .mobile-Calibration-add-step {
            display: grid;
            gap: 0.34rem;
        }

        .mobile-Calibration-add-label {
            margin: 0;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-Calibration-add-button {
            display: flex;
            min-height: 2.92rem;
            min-width: 0;
            align-items: center;
            justify-content: space-between;
            gap: 0.72rem;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.74rem;
            background: rgba(255,255,255,0.96);
            padding: 0.62rem 0.78rem;
            color: #111827;
            text-align: left;
            box-shadow: 0 8px 20px rgba(15,23,42,0.025);
        }

        .mobile-Calibration-add-button:disabled {
            background: rgba(248,250,252,0.9);
            color: #94a3b8;
        }

        .mobile-Calibration-add-button span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-Calibration-display-panel {
            overflow: hidden;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
        }

        .mobile-Calibration-display-toolbar {
            display: grid;
            grid-template-columns: minmax(0,1fr) auto;
            gap: 0.5rem;
            align-items: center;
            border-bottom: 1px solid rgba(226,232,240,0.92);
            padding: 0.62rem;
        }

        .mobile-Calibration-display-search {
            display: flex;
            min-width: 0;
            height: 2.34rem;
            align-items: center;
            gap: 0.48rem;
            border: 1px solid rgba(203,213,225,0.76);
            border-radius: 0.62rem;
            background: #fff;
            padding: 0 0.64rem;
            color: #64748b;
        }

        .mobile-Calibration-display-search input {
            min-width: 0;
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
        }

        .mobile-Calibration-select-all {
            min-height: 2.34rem;
            border: 0;
            border-radius: 0.62rem;
            background: rgba(14,165,233,0.1);
            padding: 0 0.68rem;
            color: #0284c7;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-Calibration-display-list {
            display: grid;
            max-height: 14.5rem;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 0.36rem;
        }

        .mobile-Calibration-display-option {
            display: grid;
            grid-template-columns: auto minmax(0,1fr);
            gap: 0.62rem;
            align-items: center;
            border-radius: 0.64rem;
            padding: 0.56rem 0.5rem;
            color: #111827;
        }

        .mobile-Calibration-display-option input {
            width: 1.05rem;
            height: 1.05rem;
            accent-color: #0284c7;
        }

        .mobile-Calibration-display-option span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-Calibration-add-summary {
            min-height: 2.4rem;
            border-radius: 0.7rem;
            background: rgba(14,165,233,0.08);
            padding: 0.62rem 0.72rem;
            color: #0369a1;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-Calibration-add-footer {
            position: sticky;
            bottom: 0;
            display: grid;
            grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.2fr);
            gap: 0.58rem;
            margin: 0 -1rem calc(-1rem - env(safe-area-inset-bottom));
            border-top: 1px solid rgba(226,232,240,0.94);
            background: rgba(248,250,252,0.98);
            padding: 0.72rem 1rem calc(0.72rem + env(safe-area-inset-bottom));
        }
    </style>
@endpush

@section('content')
@include('mobile.partials.task-card')

<section class="mobile-Calibration-screen">
    <div class="mobile-Calibration-sticky-top">
        <header class="mobile-Calibration-header">
            <h1 class="mobile-Calibration-title">Calibration</h1>
            <span class="mobile-Calibration-actions">
                <button type="button" class="mobile-Calibration-icon-btn" id="mobileCalibrationMenuBtn" aria-label="Open menu"><i data-lucide="menu" class="h-5 w-5"></i></button>
                <button type="button" class="mobile-Calibration-icon-btn" onclick="window.notify && window.notify('success', 'No new notifications')" aria-label="Notifications">
                    <i data-lucide="bell" class="h-5 w-5"></i>
                    <span class="notif-dot"></span>
                </button>
            </span>
        </header>

        <div class="mobile-Calibration-search-row">
            <label class="mobile-Calibration-search">
                <i data-lucide="search" class="h-4 w-4"></i>
                <input id="mobileCalibrationSearch" type="search" placeholder="Search calibration..." autocomplete="off">
            </label>
            <button type="button" class="mobile-Calibration-action-btn" id="mobileCalibrationFilterBtn" aria-label="Filter Calibration">
                <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
            </button>
            <button type="button" class="mobile-Calibration-action-btn primary" id="mobileCalibrationAddBtn" aria-label="Add Calibration">
                <i data-lucide="plus" class="h-5 w-5"></i>
            </button>
        </div>
    </div>

    <div id="mobileCalibrationList" class="mobile-Calibration-list">
        <div class="mobile-Calibration-skeleton"></div>
        <div class="mobile-Calibration-skeleton"></div>
        <div class="mobile-Calibration-skeleton"></div>
    </div>
    <div id="mobileCalibrationLoading" class="mobile-Calibration-loading" hidden>Loading calibration...</div>
    <div id="mobileCalibrationSentinel" class="h-px" aria-hidden="true"></div>
</section>

<div class="mobile-Calibration-modal-overlay" id="mobileCalibrationFilterSheet" aria-hidden="true">
    <section class="mobile-Calibration-sheet" role="dialog" aria-modal="true" aria-label="Calibration filters">
        <div class="mobile-native-sheet-handle"></div>
        <header class="mobile-Calibration-sheet-head">
            <h2 class="mobile-Calibration-sheet-title">Filter calibration</h2>
            <button type="button" class="mobile-Calibration-close" data-close-calibration-filter><i data-lucide="x" class="h-5 w-5"></i></button>
        </header>
        <div class="mobile-Calibration-sheet-body">
            <div class="mobile-Calibration-filter-body">
                @if(!empty($filters['canChooseFacility']))
                    <section class="mobile-Calibration-filter-section">
                        <h3 class="mobile-Calibration-filter-title">Scope</h3>
                        <div class="mobile-Calibration-scope-grid">
                            <button type="button" class="mobile-Calibration-scope-button" data-open-calibration-scope="facility">
                                <span id="mobileCalibrationFilterFacilityLabel">All facilities</span>
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </button>
                            <button type="button" class="mobile-Calibration-scope-button" data-open-calibration-scope="workgroup">
                                <span id="mobileCalibrationFilterWorkgroupLabel">All workgroups</span>
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </button>
                            <button type="button" class="mobile-Calibration-scope-button" data-open-calibration-scope="workstation">
                                <span id="mobileCalibrationFilterWorkstationLabel">All workstations</span>
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </section>
                @endif

                <section class="mobile-Calibration-filter-section">
                    <h3 class="mobile-Calibration-filter-title">Status</h3>
                    <div class="mobile-Calibration-choice-row">
                        <button type="button" class="mobile-Calibration-choice" data-filter-due="all">All</button>
                        <button type="button" class="mobile-Calibration-choice" data-filter-due="due">Due</button>
                    </div>
                </section>

                <section class="mobile-Calibration-filter-section">
                    <h3 class="mobile-Calibration-filter-title">Sort</h3>
                    <div class="mobile-Calibration-choice-row is-draggable" id="mobileCalibrationSortScroller">
                        <button type="button" class="mobile-Calibration-choice" data-filter-sort="default">Default order</button>
                        <button type="button" class="mobile-Calibration-choice" data-filter-sort="nearest">Nearest due</button>
                        <button type="button" class="mobile-Calibration-choice" data-filter-sort="farthest">Farthest due</button>
                        <button type="button" class="mobile-Calibration-choice" data-filter-sort="created_newest">Created newest</button>
                        <button type="button" class="mobile-Calibration-choice" data-filter-sort="created_oldest">Created oldest</button>
                    </div>
                </section>
            </div>

            <footer class="mobile-Calibration-sheet-footer">
                <button type="button" class="mobile-Calibration-footer-btn" id="mobileCalibrationResetFilters">Reset</button>
                <button type="button" class="mobile-Calibration-footer-btn primary" id="mobileCalibrationApplyFilters">Apply filters</button>
            </footer>
        </div>
    </section>
</div>

<div class="mobile-Calibration-modal-overlay" id="mobileCalibrationScopePicker" aria-hidden="true">
    <section class="mobile-Calibration-sheet" role="dialog" aria-modal="true" aria-label="Select scope">
        <div class="mobile-native-sheet-handle"></div>
        <header class="mobile-Calibration-sheet-head">
            <h2 class="mobile-Calibration-sheet-title" id="mobileCalibrationScopePickerTitle">Select scope</h2>
            <button type="button" class="mobile-Calibration-close" data-close-calibration-scope><i data-lucide="x" class="h-5 w-5"></i></button>
        </header>
        <div class="mobile-Calibration-sheet-body">
            <label class="mobile-Calibration-search">
                <i data-lucide="search" class="h-4 w-4"></i>
                <input id="mobileCalibrationScopeSearch" type="search" placeholder="Search..." autocomplete="off">
            </label>
            <div class="mobile-Calibration-picker-list" id="mobileCalibrationScopeList"></div>
        </div>
    </section>
</div>

<div class="mobile-Calibration-modal-overlay" id="mobileCalibrationAddSheet" aria-hidden="true">
    <section class="mobile-Calibration-sheet" role="dialog" aria-modal="true" aria-label="Add Calibration">
        <div class="mobile-native-sheet-handle"></div>
        <header class="mobile-Calibration-sheet-head">
            <h2 class="mobile-Calibration-sheet-title">Add calibration</h2>
            <button type="button" class="mobile-Calibration-close" data-close-calibration-add><i data-lucide="x" class="h-5 w-5"></i></button>
        </header>
        <div class="mobile-Calibration-sheet-body">
            <div class="mobile-Calibration-add-body">
                <section class="mobile-Calibration-add-step">
                    <p class="mobile-Calibration-add-label">Facility</p>
                    <button type="button" class="mobile-Calibration-add-button" data-open-add-scope="facility" @disabled(empty($filters['canChooseFacility'])) @if(empty($filters['canChooseFacility'])) data-fixed-facility aria-readonly="true" @endif>
                        <span id="mobileCalibrationAddFacilityLabel">{{ empty($filters['canChooseFacility']) ? optional(optional($mobileUser ?? $user ?? null)->facility)->name : 'Select facility' }}</span>
                        @if(!empty($filters['canChooseFacility']))<i data-lucide="chevron-right" class="h-4 w-4"></i>@endif
                    </button>
                </section>
                <section class="mobile-Calibration-add-step">
                    <p class="mobile-Calibration-add-label">Workgroup</p>
                    <button type="button" class="mobile-Calibration-add-button" data-open-add-scope="workgroup" id="mobileCalibrationAddWorkgroupBtn">
                        <span id="mobileCalibrationAddWorkgroupLabel">Select facility first</span>
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                    </button>
                </section>
                <section class="mobile-Calibration-add-step">
                    <p class="mobile-Calibration-add-label">Workstation</p>
                    <button type="button" class="mobile-Calibration-add-button" data-open-add-scope="workstation" id="mobileCalibrationAddWorkstationBtn">
                        <span id="mobileCalibrationAddWorkstationLabel">Select workgroup first</span>
                        <i data-lucide="chevron-right" class="h-4 w-4"></i>
                    </button>
                </section>

                <section class="mobile-Calibration-add-step">
                    <p class="mobile-Calibration-add-label">Displays</p>
                    <div class="mobile-Calibration-display-panel">
                        <div class="mobile-Calibration-display-toolbar">
                            <label class="mobile-Calibration-display-search">
                                <i data-lucide="search" class="h-4 w-4"></i>
                                <input id="mobileCalibrationAddDisplaySearch" type="search" placeholder="Search displays..." autocomplete="off">
                            </label>
                            <button type="button" class="mobile-Calibration-select-all" id="mobileCalibrationAddSelectAll">Select all</button>
                        </div>
                        <div class="mobile-Calibration-display-list" id="mobileCalibrationAddDisplayList">
                            <div class="mobile-Calibration-empty">Select a workstation first.</div>
                        </div>
                    </div>
                </section>

                <div class="mobile-Calibration-add-summary" id="mobileCalibrationAddSummary">No displays selected.</div>
            </div>
            <footer class="mobile-Calibration-add-footer">
                <button type="button" class="mobile-Calibration-footer-btn" data-close-calibration-add>Cancel</button>
                <button type="button" class="mobile-Calibration-footer-btn primary" id="mobileCalibrationAddContinue">Continue</button>
            </footer>
        </div>
    </section>
</div>

<div class="mobile-Calibration-modal-overlay" id="mobileCalibrationAddPicker" aria-hidden="true">
    <section class="mobile-Calibration-sheet" role="dialog" aria-modal="true" aria-label="Select Calibration scope">
        <div class="mobile-native-sheet-handle"></div>
        <header class="mobile-Calibration-sheet-head">
            <h2 class="mobile-Calibration-sheet-title" id="mobileCalibrationAddPickerTitle">Select scope</h2>
            <button type="button" class="mobile-Calibration-close" data-close-calibration-add-picker><i data-lucide="x" class="h-5 w-5"></i></button>
        </header>
        <div class="mobile-Calibration-sheet-body">
            <label class="mobile-Calibration-search">
                <i data-lucide="search" class="h-4 w-4"></i>
                <input id="mobileCalibrationAddPickerSearch" type="search" placeholder="Search..." autocomplete="off">
            </label>
            <div class="mobile-Calibration-picker-list" id="mobileCalibrationAddPickerList"></div>
        </div>
    </section>
</div>

@endsection

@push('scripts')
    <script>
        (() => {
            const list = document.getElementById('mobileCalibrationList');
            const loading = document.getElementById('mobileCalibrationLoading');
            const sentinel = document.getElementById('mobileCalibrationSentinel');
            const search = document.getElementById('mobileCalibrationSearch');
            const stickyTop = document.querySelector('.mobile-Calibration-sticky-top');
            const filterSheet = document.getElementById('mobileCalibrationFilterSheet');
            const scopePicker = document.getElementById('mobileCalibrationScopePicker');
            const scopePickerTitle = document.getElementById('mobileCalibrationScopePickerTitle');
            const scopeSearch = document.getElementById('mobileCalibrationScopeSearch');
            const scopeList = document.getElementById('mobileCalibrationScopeList');
            const addSheet = document.getElementById('mobileCalibrationAddSheet');
            const addPicker = document.getElementById('mobileCalibrationAddPicker');
            const addPickerTitle = document.getElementById('mobileCalibrationAddPickerTitle');
            const addPickerSearch = document.getElementById('mobileCalibrationAddPickerSearch');
            const addPickerList = document.getElementById('mobileCalibrationAddPickerList');
            const addFacilityLabel = document.getElementById('mobileCalibrationAddFacilityLabel');
            const addWorkgroupLabel = document.getElementById('mobileCalibrationAddWorkgroupLabel');
            const addWorkstationLabel = document.getElementById('mobileCalibrationAddWorkstationLabel');
            const addWorkgroupBtn = document.getElementById('mobileCalibrationAddWorkgroupBtn');
            const addWorkstationBtn = document.getElementById('mobileCalibrationAddWorkstationBtn');
            const addDisplaySearch = document.getElementById('mobileCalibrationAddDisplaySearch');
            const addDisplayList = document.getElementById('mobileCalibrationAddDisplayList');
            const addSelectAll = document.getElementById('mobileCalibrationAddSelectAll');
            const addSummary = document.getElementById('mobileCalibrationAddSummary');
            const filterFacilityLabel = document.getElementById('mobileCalibrationFilterFacilityLabel');
            const filterWorkgroupLabel = document.getElementById('mobileCalibrationFilterWorkgroupLabel');
            const filterWorkstationLabel = document.getElementById('mobileCalibrationFilterWorkstationLabel');
            const filters = @json($filters);
            const canChooseFacility = !!filters.canChooseFacility;
            const facilities = [
                ...(canChooseFacility ? [{ id: '', name: 'All facilities' }] : []),
                ...((filters.facilities || []).map((item) => ({ id: String(item.id || ''), name: item.name || '-' })))
            ];
            const workgroupsByFacility = filters.workgroupsByFacility || {};
            const workstationsByWorkgroup = filters.workstationsByWorkgroup || {};
            const state = {
                page: 1,
                limit: 10,
                total: 0,
                hasMore: true,
                loading: false,
                search: '',
                dueScope: 'all',
                taskType: '',
                sortMode: 'default',
                facilityId: '',
                workgroupId: '',
                workstationId: '',
                timer: null,
            };
            const draft = { ...state, scopePicker: null, scopeSearch: '' };
            const addState = {
                facilityId: String(filters.selectedFacilityId || ''),
                workgroupId: '',
                workstationId: '',
                picker: null,
                pickerSearch: '',
                displaySearch: '',
                displays: [],
                selectedDisplays: new Set(),
                loadingDisplays: false,
            };
            const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
            const n = (value) => Number(value || 0);

            if (stickyTop && stickyTop.parentElement !== document.body) {
                document.querySelectorAll('[data-mobile-floating-page="calibration"]').forEach((node) => {
                    if (node !== stickyTop) node.remove();
                });
                stickyTop.dataset.mobileFloatingPage = 'calibration';
                document.body.appendChild(stickyTop);
            }

            function setSheetOpen(modal, open) {
                if (modal) {
                    modal.dataset.mobileFloatingPage = 'calibration';
                    if (modal.parentElement !== document.body) document.body.appendChild(modal);
                }
                modal?.classList.toggle('is-open', open);
                modal?.setAttribute('aria-hidden', open ? 'false' : 'true');
            }

            function allWorkgroups() {
                return Object.entries(workgroupsByFacility).flatMap(([facilityId, rows]) => (rows || []).map((item) => ({
                    id: String(item.id || ''),
                    name: item.name || '-',
                    facilityId: String(facilityId || ''),
                })));
            }

            function availableWorkgroups(source = draft) {
                const rows = source.facilityId
                    ? (workgroupsByFacility[source.facilityId] || []).map((item) => ({ id: String(item.id || ''), name: item.name || '-', facilityId: source.facilityId }))
                    : allWorkgroups();
                return [{ id: '', name: 'All workgroups', facilityId: source.facilityId }, ...rows];
            }

            function allWorkstationsForWorkgroups(workgroups) {
                return workgroups.flatMap((group) => (workstationsByWorkgroup[String(group.id)] || []).map((item) => ({
                    id: String(item.id || ''),
                    name: item.name || '-',
                    workgroupId: String(group.id || ''),
                })));
            }

            function availableWorkstations(source = draft) {
                if (source.workgroupId) {
                    return [
                        { id: '', name: 'All workstations', workgroupId: source.workgroupId },
                        ...(workstationsByWorkgroup[source.workgroupId] || []).map((item) => ({ id: String(item.id || ''), name: item.name || '-', workgroupId: source.workgroupId })),
                    ];
                }
                const groups = availableWorkgroups(source).filter((item) => item.id);
                return [{ id: '', name: 'All workstations', workgroupId: '' }, ...allWorkstationsForWorkgroups(groups)];
            }

            function selectedName(rows, id, fallback) {
                return rows.find((item) => String(item.id) === String(id))?.name || fallback;
            }

            function addWorkgroups() {
                if (!addState.facilityId) return [{ id: '', name: 'Select facility first', facilityId: '' }];
                return (workgroupsByFacility[addState.facilityId] || []).map((item) => ({
                    id: String(item.id || ''),
                    name: item.name || '-',
                    facilityId: addState.facilityId,
                }));
            }

            function addWorkstations() {
                if (!addState.workgroupId) return [{ id: '', name: 'Select workgroup first', workgroupId: '' }];
                return (workstationsByWorkgroup[addState.workgroupId] || []).map((item) => ({
                    id: String(item.id || ''),
                    name: item.name || '-',
                    workgroupId: addState.workgroupId,
                }));
            }

            function syncFilterUi() {
                document.querySelectorAll('[data-filter-due]').forEach((button) => {
                    button.classList.toggle('is-active', String(button.dataset.filterDue || '') === String(draft.dueScope || 'all'));
                });
                document.querySelectorAll('[data-filter-task-type]').forEach((button) => {
                    button.classList.toggle('is-active', String(button.dataset.filterTaskType || '') === String(draft.taskType || ''));
                });
                document.querySelectorAll('[data-filter-sort]').forEach((button) => {
                    button.classList.toggle('is-active', String(button.dataset.filterSort || '') === String(draft.sortMode || 'default'));
                });
                if (filterFacilityLabel) filterFacilityLabel.textContent = selectedName(facilities, draft.facilityId, 'All facilities');
                if (filterWorkgroupLabel) filterWorkgroupLabel.textContent = selectedName(availableWorkgroups(draft), draft.workgroupId, 'All workgroups');
                if (filterWorkstationLabel) filterWorkstationLabel.textContent = selectedName(availableWorkstations(draft), draft.workstationId, 'All workstations');
            }

            function openFilters() {
                Object.assign(draft, {
                    dueScope: state.dueScope,
                    taskType: state.taskType,
                    sortMode: state.sortMode,
                    facilityId: state.facilityId,
                    workgroupId: state.workgroupId,
                    workstationId: state.workstationId,
                    scopePicker: null,
                    scopeSearch: '',
                });
                syncFilterUi();
                setSheetOpen(filterSheet, true);
                window.lucide?.createIcons();
            }

            function resetDraftFilters() {
                Object.assign(draft, {
                    dueScope: 'all',
                    taskType: '',
                    sortMode: 'default',
                    facilityId: '',
                    workgroupId: '',
                    workstationId: '',
                    scopePicker: null,
                    scopeSearch: '',
                });
                syncFilterUi();
            }

            function applyDraftFilters() {
                Object.assign(state, {
                    dueScope: draft.dueScope,
                    taskType: draft.taskType,
                    sortMode: draft.sortMode,
                    facilityId: canChooseFacility ? draft.facilityId : '',
                    workgroupId: canChooseFacility ? draft.workgroupId : '',
                    workstationId: canChooseFacility ? draft.workstationId : '',
                });
                setSheetOpen(filterSheet, false);
                fetchCalibration({ reset: true });
            }

            function scopeSource() {
                if (draft.scopePicker === 'facility') return facilities.map((item) => ({ ...item, meta: 'Facility scope' }));
                if (draft.scopePicker === 'workgroup') return availableWorkgroups(draft).map((item) => ({ ...item, meta: item.id ? 'Workgroup scope' : 'All workgroups' }));
                return availableWorkstations(draft).map((item) => ({ ...item, meta: item.id ? 'Workstation scope' : 'All workstations' }));
            }

            function renderScopePicker() {
                if (!scopeList || !draft.scopePicker) return;
                const current = draft.scopePicker === 'facility' ? draft.facilityId : (draft.scopePicker === 'workgroup' ? draft.workgroupId : draft.workstationId);
                const query = String(draft.scopeSearch || '').toLowerCase();
                const rows = scopeSource().filter((item) => !query || `${item.name || ''} ${item.meta || ''}`.toLowerCase().includes(query));
                scopeList.innerHTML = rows.length ? rows.map((item) => `
                    <button type="button" class="mobile-Calibration-picker-option ${String(item.id) === String(current) ? 'is-active' : ''}" data-scope-id="${esc(item.id)}">
                        <strong>${esc(item.name)}</strong>
                        <span>${esc(item.meta || '')}</span>
                    </button>
                `).join('') : '<div class="mobile-Calibration-empty">No option found.</div>';
                window.lucide?.createIcons();
            }

            function openScopePicker(type) {
                draft.scopePicker = type;
                draft.scopeSearch = '';
                if (scopePickerTitle) scopePickerTitle.textContent = type === 'facility' ? 'Select facility' : (type === 'workgroup' ? 'Select workgroup' : 'Select workstation');
                if (scopeSearch) {
                    scopeSearch.value = '';
                    scopeSearch.placeholder = type === 'facility' ? 'Search facilities...' : (type === 'workgroup' ? 'Search workgroups...' : 'Search workstations...');
                }
                renderScopePicker();
                setSheetOpen(scopePicker, true);
                setTimeout(() => scopeSearch?.focus({ preventScroll: true }), 120);
            }

            function chooseScope(id) {
                if (draft.scopePicker === 'facility') {
                    draft.facilityId = String(id || '');
                    const groups = availableWorkgroups(draft);
                    if (!groups.some((item) => String(item.id) === String(draft.workgroupId))) draft.workgroupId = '';
                    const stations = availableWorkstations(draft);
                    if (!stations.some((item) => String(item.id) === String(draft.workstationId))) draft.workstationId = '';
                } else if (draft.scopePicker === 'workgroup') {
                    draft.workgroupId = String(id || '');
                    const stations = availableWorkstations(draft);
                    if (!stations.some((item) => String(item.id) === String(draft.workstationId))) draft.workstationId = '';
                } else if (draft.scopePicker === 'workstation') {
                    draft.workstationId = String(id || '');
                }
                setSheetOpen(scopePicker, false);
                syncFilterUi();
            }

            function syncAddUi() {
                if (addFacilityLabel) addFacilityLabel.textContent = selectedName(facilities.filter((item) => item.id), addState.facilityId, canChooseFacility ? 'Select facility' : 'Current facility');
                if (addWorkgroupLabel) addWorkgroupLabel.textContent = selectedName(addWorkgroups(), addState.workgroupId, addState.facilityId ? 'Select workgroup' : 'Select facility first');
                if (addWorkstationLabel) addWorkstationLabel.textContent = selectedName(addWorkstations(), addState.workstationId, addState.workgroupId ? 'Select workstation' : 'Select workgroup first');
                if (addWorkgroupBtn) addWorkgroupBtn.disabled = !addState.facilityId;
                if (addWorkstationBtn) addWorkstationBtn.disabled = !addState.workgroupId;
                renderAddDisplays();
            }

            function resetAddDisplays(message = 'Select a workstation first.') {
                addState.displays = [];
                addState.selectedDisplays = new Set();
                if (addDisplayList) addDisplayList.innerHTML = `<div class="mobile-Calibration-empty">${esc(message)}</div>`;
                updateAddSummary();
            }

            function updateAddSummary() {
                const count = addState.selectedDisplays.size;
                if (addSummary) addSummary.textContent = count ? `${count} display${count === 1 ? '' : 's'} selected.` : 'No displays selected.';
                if (addSelectAll) {
                    addSelectAll.textContent = addState.displays.length && count === addState.displays.length ? 'Clear' : 'Select all';
                    addSelectAll.disabled = !addState.displays.length;
                }
            }

            function renderAddDisplays() {
                if (!addDisplayList) return;
                if (addState.loadingDisplays) {
                    addDisplayList.innerHTML = '<div class="mobile-Calibration-skeleton"></div>';
                    return;
                }
                if (!addState.workstationId) {
                    resetAddDisplays('Select a workstation first.');
                    return;
                }
                const query = String(addState.displaySearch || '').trim().toLowerCase();
                const rows = addState.displays.filter((item) => !query || String(item.label || '').toLowerCase().includes(query));
                addDisplayList.innerHTML = rows.length ? rows.map((item) => `
                    <label class="mobile-Calibration-display-option">
                        <input type="checkbox" value="${esc(item.id)}" ${addState.selectedDisplays.has(String(item.id)) ? 'checked' : ''}>
                        <span>${esc(item.label)}</span>
                    </label>
                `).join('') : '<div class="mobile-Calibration-empty">No displays found.</div>';
                updateAddSummary();
            }

            async function loadAddDisplays() {
                if (!addState.workstationId) {
                    resetAddDisplays('Select a workstation first.');
                    return;
                }
                addState.loadingDisplays = true;
                renderAddDisplays();
                try {
                    const formData = new FormData();
                    formData.append('_token', @json(csrf_token()));
                    formData.append('id', addState.workstationId);
                    const response = await fetch(@json(url('fetch-displays-checklist2')), {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        body: formData,
                    });
                    const payload = await response.json();
                    if (!response.ok || !payload.success) throw new Error(payload.message || 'Unable to load displays.');
                    const doc = new DOMParser().parseFromString(payload.content || '', 'text/html');
                    addState.displays = Array.from(doc.querySelectorAll('input[name="displays[]"]'))
                        .filter((input) => input.value)
                        .map((input) => {
                            const label = doc.querySelector(`label[for="${CSS.escape(input.id || '')}"]`);
                            return { id: String(input.value), label: (label?.textContent || `Display ${input.value}`).trim() };
                        });
                    addState.selectedDisplays = new Set();
                } catch (error) {
                    addState.displays = [];
                    addState.selectedDisplays = new Set();
                    if (addDisplayList) addDisplayList.innerHTML = `<div class="mobile-Calibration-empty">${esc(error.message || 'Unable to load displays.')}</div>`;
                } finally {
                    addState.loadingDisplays = false;
                    renderAddDisplays();
                    window.lucide?.createIcons();
                }
            }

            function openAddSheet() {
                if (!canChooseFacility && !addState.facilityId && facilities.length) {
                    addState.facilityId = String(facilities[0].id || '');
                }
                addState.workgroupId = '';
                addState.workstationId = '';
                addState.picker = null;
                addState.pickerSearch = '';
                addState.displaySearch = '';
                if (addDisplaySearch) addDisplaySearch.value = '';
                resetAddDisplays();
                syncAddUi();
                setSheetOpen(addSheet, true);
                window.lucide?.createIcons();
            }

            function addScopeSource() {
                if (addState.picker === 'facility') return facilities.filter((item) => item.id).map((item) => ({ ...item, meta: 'Facility' }));
                if (addState.picker === 'workgroup') return addWorkgroups().filter((item) => item.id).map((item) => ({ ...item, meta: 'Workgroup' }));
                return addWorkstations().filter((item) => item.id).map((item) => ({ ...item, meta: 'Workstation' }));
            }

            function renderAddPicker() {
                if (!addPickerList || !addState.picker) return;
                const current = addState.picker === 'facility' ? addState.facilityId : (addState.picker === 'workgroup' ? addState.workgroupId : addState.workstationId);
                const query = String(addState.pickerSearch || '').toLowerCase();
                const rows = addScopeSource().filter((item) => !query || `${item.name || ''} ${item.meta || ''}`.toLowerCase().includes(query));
                addPickerList.innerHTML = rows.length ? rows.map((item) => `
                    <button type="button" class="mobile-Calibration-picker-option ${String(item.id) === String(current) ? 'is-active' : ''}" data-add-scope-id="${esc(item.id)}">
                        <strong>${esc(item.name)}</strong>
                        <span>${esc(item.meta || '')}</span>
                    </button>
                `).join('') : '<div class="mobile-Calibration-empty">No option found.</div>';
            }

            function openAddPicker(type) {
                if (type === 'facility' && !canChooseFacility && addState.facilityId) return;
                addState.picker = type;
                addState.pickerSearch = '';
                if (addPickerTitle) addPickerTitle.textContent = type === 'facility' ? 'Select facility' : (type === 'workgroup' ? 'Select workgroup' : 'Select workstation');
                if (addPickerSearch) {
                    addPickerSearch.value = '';
                    addPickerSearch.placeholder = type === 'facility' ? 'Search facilities...' : (type === 'workgroup' ? 'Search workgroups...' : 'Search workstations...');
                }
                renderAddPicker();
                setSheetOpen(addPicker, true);
                setTimeout(() => addPickerSearch?.focus({ preventScroll: true }), 120);
            }

            function chooseAddScope(id) {
                if (addState.picker === 'facility') {
                    addState.facilityId = String(id || '');
                    addState.workgroupId = '';
                    addState.workstationId = '';
                    resetAddDisplays('Select a workstation first.');
                } else if (addState.picker === 'workgroup') {
                    addState.workgroupId = String(id || '');
                    addState.workstationId = '';
                    resetAddDisplays('Select a workstation first.');
                } else if (addState.picker === 'workstation') {
                    addState.workstationId = String(id || '');
                    loadAddDisplays();
                }
                setSheetOpen(addPicker, false);
                syncAddUi();
            }

            function continueAddCalibration() {
                const selected = Array.from(addState.selectedDisplays);
                if (!addState.facilityId || !addState.workgroupId || !addState.workstationId) {
                    window.notify?.('failed', 'Please select facility, workgroup, and workstation.');
                    return;
                }
                if (!selected.length) {
                    window.notify?.('failed', 'Please select at least one display.');
                    return;
                }
                setSheetOpen(addSheet, false);
                if (typeof window.openTaskEditorWithPayload !== 'function') {
                    window.notify?.('failed', 'Calibration editor is not ready.');
                    return;
                }
                window.openTaskEditorWithPayload({
                    id: 0,
                    displays: selected,
                    quick_calibration: 1,
                    lock_tasktype: 1,
                }, {
                    title: 'Calibration Task',
                    subtitle: `${selected.length} display${selected.length === 1 ? '' : 's'} selected`,
                });
            }

            function renderCard(item) {
                const scopeParts = [item.facName, item.wgName, item.wsName].filter(Boolean);
                return window.MobileTaskCard.render(item, {
                    scopeParts,
                    displayAttr: 'data-open-calibration-display',
                    fallbackTitle: 'Calibration task',
                });
            }

            async function fetchCalibration({ reset = false } = {}) {
                if (state.loading) return;
                if (reset) {
                    state.page = 1;
                    state.hasMore = true;
                    list.innerHTML = '<div class="mobile-Calibration-skeleton"></div><div class="mobile-Calibration-skeleton"></div><div class="mobile-Calibration-skeleton"></div>';
                }
                if (!state.hasMore) return;
                state.loading = true;
                loading.hidden = false;
                try {
                    const url = new URL('{{ url('api/calibration-tasks') }}', window.location.origin);
                    url.searchParams.set('page', state.page);
                    url.searchParams.set('limit', state.limit);
                    if (state.sortMode === 'nearest' || state.sortMode === 'farthest') {
                        url.searchParams.set('sort', 'due_at');
                        url.searchParams.set('order', state.sortMode === 'farthest' ? 'desc' : 'asc');
                    } else if (state.sortMode === 'created_newest' || state.sortMode === 'created_oldest') {
                        url.searchParams.set('sort', 'created_at');
                        url.searchParams.set('order', state.sortMode === 'created_oldest' ? 'asc' : 'desc');
                    } else {
                        url.searchParams.set('sort_mode', 'due');
                    }
                    if (state.search) url.searchParams.set('search', state.search);
                    if (state.dueScope === 'due') url.searchParams.set('due_scope', 'due');
                    if (canChooseFacility && state.facilityId) url.searchParams.set('facility_id', state.facilityId);
                    if (canChooseFacility && state.workgroupId) url.searchParams.set('workgroup_id', state.workgroupId);
                    if (canChooseFacility && state.workstationId) url.searchParams.set('workstation_id', state.workstationId);
                    const response = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load Calibration.');
                    const rows = Array.isArray(payload.data) ? payload.data : [];
                    if (payload.total !== null && payload.total !== undefined) state.total = n(payload.total);
                    if (reset) list.innerHTML = '';
                    list.insertAdjacentHTML('beforeend', rows.map(renderCard).join(''));
                    state.hasMore = payload.total === null || payload.total === undefined ? rows.length >= state.limit : (state.page * state.limit) < state.total;
                    state.page += 1;
                    if (!list.children.length) list.innerHTML = '<div class="mobile-Calibration-empty">No calibration tasks found.</div>';
                    window.lucide?.createIcons();
                } catch (error) {
                    list.innerHTML = `<div class="mobile-Calibration-empty">${esc(error.message || 'Unable to load Calibration.')}</div>`;
                    state.hasMore = false;
                } finally {
                    state.loading = false;
                    loading.hidden = true;
                }
            }

            stickyTop?.querySelector('#mobileCalibrationMenuBtn')?.addEventListener('click', () => window.openMobileNativeMenu?.());
            stickyTop?.querySelector('#mobileCalibrationFilterBtn')?.addEventListener('click', openFilters);
            stickyTop?.querySelector('#mobileCalibrationAddBtn')?.addEventListener('click', openAddSheet);
            document.querySelector('[data-close-calibration-filter]')?.addEventListener('click', () => setSheetOpen(filterSheet, false));
            document.querySelector('[data-close-calibration-scope]')?.addEventListener('click', () => setSheetOpen(scopePicker, false));
            document.querySelectorAll('[data-close-calibration-add]').forEach((button) => {
                button.addEventListener('click', () => setSheetOpen(addSheet, false));
            });
            document.querySelector('[data-close-calibration-add-picker]')?.addEventListener('click', () => setSheetOpen(addPicker, false));
            filterSheet?.addEventListener('click', (event) => {
                if (event.target === filterSheet) setSheetOpen(filterSheet, false);
                const due = event.target.closest('[data-filter-due]');
                if (due) {
                    draft.dueScope = due.dataset.filterDue || 'all';
                    syncFilterUi();
                    return;
                }
                const type = event.target.closest('[data-filter-task-type]');
                if (type) {
                    draft.taskType = type.dataset.filterTaskType || '';
                    syncFilterUi();
                    return;
                }
                const sort = event.target.closest('[data-filter-sort]');
                if (sort) {
                    draft.sortMode = sort.dataset.filterSort || 'default';
                    syncFilterUi();
                    return;
                }
                const scope = event.target.closest('[data-open-calibration-scope]');
                if (scope) openScopePicker(scope.dataset.openCalibrationScope || 'facility');
            });
            scopePicker?.addEventListener('click', (event) => {
                if (event.target === scopePicker) setSheetOpen(scopePicker, false);
                const option = event.target.closest('[data-scope-id]');
                if (option) chooseScope(option.dataset.scopeId || '');
            });
            addSheet?.addEventListener('click', (event) => {
                if (event.target === addSheet) setSheetOpen(addSheet, false);
                const scope = event.target.closest('[data-open-add-scope]');
                if (scope) openAddPicker(scope.dataset.openAddScope || 'facility');
            });
            addPicker?.addEventListener('click', (event) => {
                if (event.target === addPicker) setSheetOpen(addPicker, false);
                const option = event.target.closest('[data-add-scope-id]');
                if (option) chooseAddScope(option.dataset.addScopeId || '');
            });
            scopeSearch?.addEventListener('input', function () {
                draft.scopeSearch = this.value || '';
                renderScopePicker();
            });
            addPickerSearch?.addEventListener('input', function () {
                addState.pickerSearch = this.value || '';
                renderAddPicker();
            });
            addDisplaySearch?.addEventListener('input', function () {
                addState.displaySearch = this.value || '';
                renderAddDisplays();
            });
            addDisplayList?.addEventListener('change', (event) => {
                const input = event.target.closest('input[type="checkbox"]');
                if (!input) return;
                const id = String(input.value || '');
                if (!id) return;
                if (input.checked) addState.selectedDisplays.add(id);
                else addState.selectedDisplays.delete(id);
                updateAddSummary();
            });
            addSelectAll?.addEventListener('click', () => {
                if (!addState.displays.length) return;
                const allSelected = addState.selectedDisplays.size === addState.displays.length;
                addState.selectedDisplays = new Set(allSelected ? [] : addState.displays.map((item) => String(item.id)));
                renderAddDisplays();
            });
            document.getElementById('mobileCalibrationAddContinue')?.addEventListener('click', continueAddCalibration);
            document.getElementById('mobileCalibrationResetFilters')?.addEventListener('click', resetDraftFilters);
            document.getElementById('mobileCalibrationApplyFilters')?.addEventListener('click', applyDraftFilters);
            document.querySelectorAll('.mobile-Calibration-choice-row.is-draggable').forEach((scroller) => {
                let active = false;
                let startX = 0;
                let startLeft = 0;
                scroller.addEventListener('pointerdown', (event) => {
                    active = true;
                    startX = event.clientX;
                    startLeft = scroller.scrollLeft;
                    scroller.setPointerCapture?.(event.pointerId);
                });
                scroller.addEventListener('pointermove', (event) => {
                    if (!active) return;
                    scroller.scrollLeft = startLeft - (event.clientX - startX);
                });
                const endDrag = (event) => {
                    active = false;
                    scroller.releasePointerCapture?.(event.pointerId);
                };
                scroller.addEventListener('pointerup', endDrag);
                scroller.addEventListener('pointercancel', endDrag);
                scroller.addEventListener('pointerleave', endDrag);
            });
            search?.addEventListener('input', function () {
                state.search = this.value || '';
                window.clearTimeout(state.timer);
                state.timer = window.setTimeout(() => fetchCalibration({ reset: true }), 220);
            });
            list?.addEventListener('click', (event) => {
                const display = event.target.closest('[data-open-calibration-display]');
                if (display) {
                    event.preventDefault();
                    event.stopPropagation();
                    window.MobileDisplayModal?.open?.(display.dataset.openCalibrationDisplay);
                }
            });
            const observer = 'IntersectionObserver' in window && sentinel ? new IntersectionObserver((entries) => {
                if (!entries.some((entry) => entry.isIntersecting)) return;
                if (document.querySelector('.mobile-display-global-overlay.is-open')) return;
                fetchCalibration();
            }, { root: null, rootMargin: '280px 0px', threshold: 0 }) : null;
            observer?.observe(sentinel);
            window.addEventListener('scroll', () => {
                if (observer) return;
                if (document.querySelector('.mobile-display-global-overlay.is-open')) return;
                if ((window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 220)) fetchCalibration();
            }, { passive: true });
            window.addEventListener('task-saved', () => fetchCalibration({ reset: true }));
            fetchCalibration({ reset: true });
        })();
    </script>
@endpush
