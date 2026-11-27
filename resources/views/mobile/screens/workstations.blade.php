@extends('mobile.layouts.app')

@php
    $filters = $workstationFilters ?? [];
@endphp

@push('head')
    <style>
        .mobile-workstations-screen {
            display: grid;
            gap: 0.64rem;
            align-content: start;
            grid-auto-rows: max-content;
            min-height: calc(100vh - 5rem);
            padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;
        }

        .mobile-workstations-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 0;
        }

        .mobile-workstations-title {
            margin: 0;
            font-size: var(--type-page);
            line-height: 1;
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.065em;
            color: #111827;
        }

        .mobile-workstations-actions {
            display: inline-flex;
            align-items: center;
            gap: 0.56rem;
        }

        .mobile-workstations-icon-btn {
            display: inline-flex;
            width: 2.7rem;
            height: 2.7rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.76);
            border-radius: 0.84rem;
            background: rgba(255,255,255,0.86);
            color: #475569;
            box-shadow: 0 8px 22px rgba(15,23,42,0.06);
        }

        .mobile-workstations-search {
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

        .mobile-workstations-search input {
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

        .mobile-workstations-search i {
            position: static;
            transform: none;
            flex: 0 0 auto;
            color: #64748b;
        }

        .mobile-workstations-control-row {
            display: grid;
            grid-template-columns: minmax(0,1fr) minmax(0,1fr);
            gap: 0.46rem;
        }

        .mobile-workstations-picker-button {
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

        .mobile-workstations-picker-button span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-workstations-filters {
            display: flex;
            gap: 0.44rem;
            align-items: center;
            overflow-x: auto;
            padding: 0.04rem 0 0.12rem;
            scrollbar-width: none;
        }

        .mobile-workstations-filters::-webkit-scrollbar { display: none; }

        .mobile-workstations-filter {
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

        .mobile-workstations-filter.is-active {
            border-color: rgba(14,165,233,0.44);
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mobile-workstations-list {
            display: grid;
            gap: 0.56rem;
            align-content: start;
        }

        .mobile-workstations-card {
            display: grid;
            grid-template-columns: auto minmax(0,1fr);
            gap: 0.62rem;
            align-items: start;
            min-height: 0;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
            padding: 0.62rem 0.68rem;
        }

        .mobile-workstations-card:active {
            transform: scale(0.992);
        }

        .mobile-workstations-card.has-issues {
            border-color: rgba(251,113,133,0.38);
            background:
                radial-gradient(circle at 100% 0%, rgba(244,63,94,0.05), transparent 38%),
                rgba(255,255,255,0.96);
        }

        .mobile-workstations-icon {
            display: inline-flex;
            width: 2.28rem;
            height: 2.28rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.64rem;
            background: rgba(14,165,233,0.08);
            color: #0284c7;
        }

        .mobile-workstations-name,
        .mobile-workstations-meta,
        .mobile-workstations-subtle {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-workstations-name {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.03em;
            color: #111827;
        }

        .mobile-workstations-meta {
            margin-top: 0.14rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-workstations-divider {
            display: block;
            height: 1px;
            margin: 0.44rem 0 0.36rem;
            background: rgba(203,213,225,0.86);
        }

        .mobile-workstations-subtle {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-workstations-compact-row {
            display: grid;
            grid-template-columns: minmax(0, auto) minmax(0, 1fr);
            gap: 0.56rem;
            align-items: center;
        }

        .mobile-workstations-compact-row .mobile-workstations-subtle:last-child {
            min-width: 0;
            text-align: right;
            font-weight: var(--type-weight-strong);
            color: #94a3b8;
        }

        .mobile-workstations-badges {
            display: flex;
            align-items: center;
            gap: 0.38rem;
            flex-wrap: wrap;
            margin-top: 0.46rem;
        }

        .mobile-workstations-pill {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            border-radius: 999px;
            border: 0;
            padding: 0.28rem 0.56rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-workstations-pill.ok { background: rgba(16,185,129,0.1); color: #059669; }
        .mobile-workstations-pill.failed { background: rgba(244,63,94,0.09); color: #e11d48; }
        .mobile-workstations-pill.past { background: rgba(245,158,11,0.12); color: #b45309; }

        .mobile-workstations-loading,
        .mobile-workstations-empty,
        .mobile-workstations-skeleton {
            border-radius: 0.82rem;
            border: 1px dashed rgba(148,163,184,0.28);
            background: rgba(255,255,255,0.78);
            padding: 0.9rem;
            color: #64748b;
            text-align: center;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-workstations-skeleton {
            min-height: 7.1rem;
            border-style: solid;
            background: linear-gradient(90deg, rgba(255,255,255,0.82), rgba(226,232,240,0.82), rgba(255,255,255,0.82));
            background-size: 220% 100%;
            animation: mobileWorkstationsShimmer 1.15s linear infinite;
        }

        @keyframes mobileWorkstationsShimmer {
            to { background-position: -220% 0; }
        }

        .mobile-workstations-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 9930;
            display: none;
            background: rgba(15,23,42,0.38);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .mobile-workstations-modal-overlay.is-open {
            display: block;
        }

        .mobile-workstations-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            width: min(100vw, 440px);
            max-height: 78dvh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border-radius: 1.05rem 1.05rem 0 0;
            background: linear-gradient(180deg, #fff, #f8fafc);
            box-shadow: 0 -22px 60px rgba(15,23,42,0.18);
            transform: translate3d(-50%, 105%, 0);
            transition: transform 340ms cubic-bezier(0.32, 0.72, 0, 1);
        }

        .mobile-workstations-modal-overlay.is-open .mobile-workstations-sheet {
            transform: translate3d(-50%, 0, 0);
        }

        .mobile-workstations-sheet-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(226,232,240,0.9);
            padding: 0.78rem 1rem;
        }

        .mobile-workstations-sheet-title {
            margin: 0;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mobile-workstations-close {
            display: inline-flex;
            width: 2.55rem;
            height: 2.55rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.76);
            border-radius: 0.78rem;
            background: #fff;
            color: #64748b;
        }

        .mobile-workstations-sheet-body {
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 0.82rem 1rem calc(1rem + env(safe-area-inset-bottom));
        }

        .mobile-workstations-sheet-body .mobile-workstations-search {
            margin-bottom: 0.68rem;
        }

        .mobile-workstations-picker-option,
        .mobile-workstations-attention-card {
            width: 100%;
            display: grid;
            gap: 0.28rem;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0.72rem;
            text-align: left;
        }

        .mobile-workstations-picker-option.is-active {
            background: rgba(14,165,233,0.1);
            border-color: rgba(14,165,233,0.34);
        }

        .mobile-workstations-picker-list,
        .mobile-workstations-attention-list {
            display: grid;
            gap: 0.48rem;
        }

        .mobile-facility-attention-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            padding: 0.28rem 0.58rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .mobile-facility-attention-pill.failed {
            background: rgba(244,63,94,0.09);
            color: #e11d48;
        }

        .mobile-facility-attention-pill.past_issue,
        .mobile-facility-attention-pill.past {
            background: rgba(245,158,11,0.12);
            color: #b45309;
        }

        .mobile-facility-current-list,
        .mobile-facility-past-list {
            display: grid;
            gap: 0.42rem;
            align-content: start;
            grid-auto-rows: max-content;
        }

        .mobile-facility-current-card {
            overflow: hidden;
            align-self: start;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.74rem;
            background: rgba(255,255,255,0.98);
            box-shadow: 0 7px 16px rgba(15,23,42,0.035);
        }

        .mobile-facility-current-card[open] {
            border-color: rgba(14,165,233,0.28);
            box-shadow: 0 0 0 3px rgba(14,165,233,0.06), 0 8px 20px rgba(15,23,42,0.04);
        }

        .mobile-facility-current-summary {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            gap: 0.54rem;
            align-items: center;
            min-height: 2.75rem;
            padding: 0.52rem 0.62rem;
            list-style: none;
            cursor: pointer;
        }

        .mobile-facility-current-summary::-webkit-details-marker {
            display: none;
        }

        .mobile-facility-current-chevron {
            display: inline-flex;
            width: 1.35rem;
            height: 1.35rem;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            color: #94a3b8;
            transition: transform 180ms ease, background 180ms ease;
        }

        .mobile-facility-current-card[open] .mobile-facility-current-chevron {
            transform: rotate(180deg);
            background: rgba(14,165,233,0.08);
            color: #0284c7;
        }

        .mobile-facility-current-title,
        .mobile-facility-past-title,
        .mobile-facility-past-issue-title {
            display: block;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
            text-align: left;
        }

        .mobile-facility-current-serial {
            margin-left: 0.2rem;
            color: #94a3b8;
            font-weight: var(--type-weight-strong);
        }

        .mobile-facility-current-side {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.22rem;
            min-width: 5.2rem;
        }

        .mobile-facility-current-date,
        .mobile-facility-past-date,
        .mobile-facility-past-meta,
        .mobile-facility-current-context {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-current-date {
            max-width: 5.4rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #8aa0bd;
        }

        .mobile-facility-current-body {
            display: grid;
            gap: 0.48rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.58rem 0.72rem 0.7rem;
            background: linear-gradient(180deg, rgba(248,250,252,0.72), rgba(255,255,255,0.98));
        }

        .mobile-facility-current-scope {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .mobile-facility-current-scope span {
            min-width: 0;
        }

        .mobile-facility-current-scope b {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
        }

        .mobile-facility-past-kicker {
            display: block;
            margin-bottom: 0.18rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-facility-current-detail-list,
        .mobile-facility-past-detail-list {
            display: grid;
            gap: 1px;
            overflow: hidden;
            border: 1px solid rgba(226,232,240,0.9);
            border-radius: 0.58rem;
            background: rgba(226,232,240,0.9);
        }

        .mobile-facility-current-detail,
        .mobile-facility-past-detail {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto auto;
            gap: 0.44rem;
            align-items: center;
            min-height: 2.2rem;
            background: rgba(248,250,252,0.96);
            padding: 0.36rem 0.48rem;
        }

        .mobile-facility-current-detail span,
        .mobile-facility-past-detail span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-facility-current-value {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-past-status {
            border-radius: 999px;
            background: rgba(244,63,94,0.09);
            padding: 0.22rem 0.44rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #e11d48;
        }

        .mobile-facility-current-related,
        .mobile-facility-past-issue,
        .mobile-facility-past-main {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.62rem;
            align-items: center;
        }

        .mobile-facility-current-open,
        .mobile-facility-report-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.25rem;
            border: 1px solid rgba(148,163,184,0.34);
            border-radius: 0.68rem;
            background: rgba(255,255,255,0.96);
            padding: 0 0.7rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-facility-current-open.pdf {
            width: 2.25rem;
            padding: 0;
        }

        .mobile-facility-past-card {
            display: grid;
            gap: 0.62rem;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.74rem;
            background: rgba(255,255,255,0.98);
            padding: 0.72rem;
            box-shadow: 0 7px 16px rgba(15,23,42,0.035);
        }
    </style>
@endpush

@section('content')
<section class="mobile-workstations-screen">
    <header class="mobile-workstations-header">
        <h1 class="mobile-workstations-title">Workstations</h1>
        <span class="mobile-workstations-actions">
            <button type="button" class="mobile-workstations-icon-btn" id="mobileWorkstationMenuBtn" aria-label="Open menu"><i data-lucide="menu" class="h-5 w-5"></i></button>
            <button type="button" class="mobile-workstations-icon-btn" onclick="window.notify && window.notify('success', 'No new notifications')" aria-label="Notifications"><i data-lucide="bell" class="h-5 w-5"></i></button>
        </span>
    </header>

    <label class="mobile-workstations-search">
        <i data-lucide="search" class="h-4 w-4"></i>
        <input id="mobileWorkstationSearch" type="search" placeholder="Search workstations..." autocomplete="off">
    </label>

    <div class="mobile-workstations-control-row">
        <button type="button" class="mobile-workstations-picker-button" id="mobileWsFacilityButton" @if(empty($filters['canChooseFacility'])) disabled data-fixed-facility aria-readonly="true" @endif>
            <span id="mobileWsFacilityLabel">{{ ($filters['selectedFacilityName'] ?? '') !== '' ? $filters['selectedFacilityName'] : 'All facilities' }}</span>
            @if(!empty($filters['canChooseFacility']))<i data-lucide="chevron-down" class="h-4 w-4"></i>@endif
        </button>
        <button type="button" class="mobile-workstations-picker-button" id="mobileWsWorkgroupButton">
            <span id="mobileWsWorkgroupLabel">{{ ($filters['selectedWorkgroupName'] ?? '') !== '' ? $filters['selectedWorkgroupName'] : 'All workgroups' }}</span>
            <i data-lucide="chevron-down" class="h-4 w-4"></i>
        </button>
    </div>

    <nav class="mobile-workstations-filters" aria-label="Workstation filters">
        <button type="button" class="mobile-workstations-filter is-active" data-workstation-filter="all">All</button>
        <button type="button" class="mobile-workstations-filter" data-workstation-filter="ok">OK</button>
        <button type="button" class="mobile-workstations-filter" data-workstation-filter="failed">Not OK</button>
        <button type="button" class="mobile-workstations-filter" data-workstation-filter="past_issue">Past issue</button>
    </nav>

    <div id="mobileWorkstationList" class="mobile-workstations-list">
        <div class="mobile-workstations-skeleton"></div>
        <div class="mobile-workstations-skeleton"></div>
        <div class="mobile-workstations-skeleton"></div>
    </div>
    <div id="mobileWorkstationLoading" class="mobile-workstations-loading" hidden>Loading workstations...</div>
    <div id="mobileWorkstationSentinel" class="h-px" aria-hidden="true"></div>
</section>

<div class="mobile-workstations-modal-overlay" id="mobileWorkstationPicker" aria-hidden="true">
    <section class="mobile-workstations-sheet" role="dialog" aria-modal="true">
        <div class="mws-handle"></div>
        <header class="mobile-workstations-sheet-head">
            <h2 class="mobile-workstations-sheet-title" id="mobileWorkstationPickerTitle">Select option</h2>
            <button type="button" class="mobile-workstations-close" data-close-workstation-picker><i data-lucide="x" class="h-5 w-5"></i></button>
        </header>
        <div class="mobile-workstations-sheet-body">
            <label class="mobile-workstations-search">
                <i data-lucide="search" class="h-4 w-4"></i>
                <input id="mobileWorkstationPickerSearch" type="search" placeholder="Search..." autocomplete="off">
            </label>
            <div class="mobile-workstations-picker-list" id="mobileWorkstationPickerList"></div>
        </div>
    </section>
</div>

@endsection

@push('scripts')
    <script>
        (() => {
            const list = document.getElementById('mobileWorkstationList');
            const loading = document.getElementById('mobileWorkstationLoading');
            const sentinel = document.getElementById('mobileWorkstationSentinel');
            const search = document.getElementById('mobileWorkstationSearch');
            const picker = document.getElementById('mobileWorkstationPicker');
            const pickerTitle = document.getElementById('mobileWorkstationPickerTitle');
            const pickerSearch = document.getElementById('mobileWorkstationPickerSearch');
            const pickerList = document.getElementById('mobileWorkstationPickerList');
            const facilityButton = document.getElementById('mobileWsFacilityButton');
            const facilityLabel = document.getElementById('mobileWsFacilityLabel');
            const workgroupButton = document.getElementById('mobileWsWorkgroupButton');
            const workgroupLabel = document.getElementById('mobileWsWorkgroupLabel');
            const attentionModal = document.getElementById('mobileWorkstationAttentionModal');
            const attentionTitle = document.getElementById('mobileWorkstationAttentionTitle');
            const attentionBody = document.getElementById('mobileWorkstationAttentionBody');
            const filters = @json($filters);
            const facilities = [
                ...((filters.canChooseFacility ? [{ id: '', name: 'All facilities' }] : [])),
                ...((filters.facilities || []).map((item) => ({ id: String(item.id || ''), name: item.name || '-' })))
            ];
            const workgroupsByFacility = filters.workgroupsByFacility || {};
            const state = {
                page: 1,
                limit: 10,
                total: 0,
                hasMore: true,
                loading: false,
                search: '',
                filter: 'all',
                facilityId: String(filters.selectedFacilityId || ''),
                workgroupId: String(filters.selectedWorkgroupId || ''),
                picker: null,
                pickerSearch: '',
                timer: null,
            };
            const typeMap = { all: '', ok: 'ok', failed: 'failed', past_issue: 'past_issue' };
            const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
            const n = (value) => Number(value || 0);
            const titleCase = (value) => String(value || '').toLowerCase().replace(/\b\w/g, (char) => char.toUpperCase());
            const formatSync = (value) => {
                const raw = String(value || '').trim();
                if (!raw || raw === '-') return '-';
                const match = raw.match(/^(\d{1,2})\s+([A-Za-z]{3})\s+(\d{4})\s+(\d{2}:\d{2})/);
                if (!match) return raw;
                return `${match[1].padStart(2, '0')} ${titleCase(match[2])} ${match[3]} ${match[4]}`;
            };

            function setSheetOpen(modal, open) {
                if (modal && modal.parentElement !== document.body) document.body.appendChild(modal);
                modal?.classList.toggle('is-open', open);
                modal?.setAttribute('aria-hidden', open ? 'false' : 'true');
            }

            function availableWorkgroups() {
                const all = Object.values(workgroupsByFacility).flat().map((item) => ({ id: String(item.id || ''), name: item.name || '-' }));
                const rows = state.facilityId ? (workgroupsByFacility[state.facilityId] || []) : all;
                return [{ id: '', name: 'All workgroups' }, ...rows.map((item) => ({ id: String(item.id || ''), name: item.name || '-' }))];
            }

            function selectedFacilityName() {
                return facilities.find((item) => String(item.id) === String(state.facilityId))?.name || 'All facilities';
            }

            function selectedWorkgroupName() {
                return availableWorkgroups().find((item) => String(item.id) === String(state.workgroupId))?.name || 'All workgroups';
            }

            function syncLabels() {
                if (facilityLabel) facilityLabel.textContent = selectedFacilityName();
                if (workgroupLabel) workgroupLabel.textContent = selectedWorkgroupName();
            }

            function renderPicker() {
                if (!state.picker || !pickerList) return;
                const source = state.picker === 'facility' ? facilities : availableWorkgroups();
                const query = String(state.pickerSearch || '').toLowerCase();
                const current = state.picker === 'facility' ? state.facilityId : state.workgroupId;
                const rows = source.filter((item) => !query || String(item.name || '').toLowerCase().includes(query));
                pickerList.innerHTML = rows.length ? rows.map((item) => `
                    <button type="button" class="mobile-workstations-picker-option ${String(item.id) === String(current) ? 'is-active' : ''}" data-picker-id="${esc(item.id)}">
                        <strong class="mobile-workstations-name">${esc(item.name)}</strong>
                        <span class="mobile-workstations-meta">${state.picker === 'facility' ? 'Facility scope' : 'Workgroup scope'}</span>
                    </button>
                `).join('') : '<div class="mobile-workstations-empty">No option found.</div>';
            }

            function openPicker(type) {
                if (type === 'facility' && !filters.canChooseFacility) return;
                state.picker = type;
                state.pickerSearch = '';
                if (pickerTitle) pickerTitle.textContent = type === 'facility' ? 'Select facility' : 'Select workgroup';
                if (pickerSearch) {
                    pickerSearch.value = '';
                    pickerSearch.placeholder = type === 'facility' ? 'Search facilities...' : 'Search workgroups...';
                }
                renderPicker();
                setSheetOpen(picker, true);
                setTimeout(() => pickerSearch?.focus({ preventScroll: true }), 120);
            }

            function choosePicker(id) {
                if (state.picker === 'facility') {
                    state.facilityId = String(id || '');
                    const allowed = availableWorkgroups().some((item) => String(item.id) === String(state.workgroupId));
                    if (!allowed) state.workgroupId = '';
                } else if (state.picker === 'workgroup') {
                    state.workgroupId = String(id || '');
                }
                const url = new URL(window.location.href);
                state.facilityId ? url.searchParams.set('facility_id', state.facilityId) : url.searchParams.delete('facility_id');
                state.workgroupId ? url.searchParams.set('workgroup_id', state.workgroupId) : url.searchParams.delete('workgroup_id');
                window.history.replaceState({}, '', url.toString());
                syncLabels();
                setSheetOpen(picker, false);
                fetchWorkstations({ reset: true });
            }

            function issueBadges(item) {
                const failed = n(item.currentIssueCount);
                const past = n(item.pastIssueCount);
                const badges = [];
                if (failed) badges.push({ tag: 'button', label: `${failed} Not OK`, tone: 'failed', attrs: { 'data-open-workstation-attention': 'failed', 'data-workstation-id': n(item.id), 'data-workstation-name': item.name, 'data-count': failed } });
                if (past) badges.push({ tag: 'button', label: `${past} Past issue`, tone: 'past', attrs: { 'data-open-workstation-attention': 'past_issue', 'data-workstation-id': n(item.id), 'data-workstation-name': item.name, 'data-count': past } });
                return badges.length ? badges : [{ label: 'OK', tone: 'ok' }];
            }

            function renderCard(item) {
                const hasIssues = n(item.currentIssueCount) || n(item.pastIssueCount);
                return window.MobileEntityCard.render({
                    icon: 'hard-drive',
                    title: item.name || '-',
                    scope: [item.facName, item.wgName].filter(Boolean).join('  |  ') || '-',
                    metaRow: [
                        `${n(item.displaysCount)} Displays, ${n(item.okDisplaysCount)} OK, ${n(item.failedDisplaysCount)} Not OK`,
                        `Last Sync : ${formatSync(item.lastConnected)}`,
                    ],
                    badges: issueBadges(item),
                    className: hasIssues ? 'has-issues' : '',
                    attrs: { 'data-open-workstation-card': n(item.id) },
                });
            }

            async function fetchWorkstations({ reset = false } = {}) {
                if (state.loading) return;
                if (reset) {
                    state.page = 1;
                    state.hasMore = true;
                    list.innerHTML = '<div class="mobile-workstations-skeleton"></div><div class="mobile-workstations-skeleton"></div><div class="mobile-workstations-skeleton"></div>';
                }
                if (!state.hasMore) return;
                state.loading = true;
                loading.hidden = false;
                try {
                    const url = new URL('{{ url('api/workstations') }}', window.location.origin);
                    url.searchParams.set('page', state.page);
                    url.searchParams.set('limit', state.limit);
                    url.searchParams.set('sort', 'name');
                    url.searchParams.set('order', 'asc');
                    if (state.facilityId) url.searchParams.set('facility_id', state.facilityId);
                    if (state.workgroupId) url.searchParams.set('workgroup_id', state.workgroupId);
                    if (typeMap[state.filter]) url.searchParams.set('type', typeMap[state.filter]);
                    if (state.search) url.searchParams.set('search', state.search);
                    const response = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load workstations.');
                    const rows = Array.isArray(payload.data) ? payload.data : [];
                    state.total = n(payload.total);
                    if (reset) list.innerHTML = '';
                    list.insertAdjacentHTML('beforeend', rows.map(renderCard).join(''));
                    state.hasMore = (state.page * state.limit) < state.total;
                    state.page += 1;
                    if (!list.children.length) list.innerHTML = '<div class="mobile-workstations-empty">No workstations found.</div>';
                    window.lucide?.createIcons();
                } catch (error) {
                    list.innerHTML = `<div class="mobile-workstations-empty">${esc(error.message || 'Unable to load workstations.')}</div>`;
                    state.hasMore = false;
                } finally {
                    state.loading = false;
                    loading.hidden = true;
                }
            }

            function renderAttentionRows(rows, mode) {
                if (!rows.length) return '<div class="mobile-workstations-empty">No displays found.</div>';
                return `<section class="mobile-workstations-attention-list">${rows.map((item) => `
                    <article class="mobile-workstations-attention-card">
                        <span class="mobile-workstations-name">${esc(item.name || item.displayName || '-')}</span>
                        <span class="mobile-workstations-meta">${esc([item.facName, item.wgName, item.wsName].filter(Boolean).join(' - ') || '-')}</span>
                        <span class="mobile-workstations-divider" aria-hidden="true"></span>
                        <span class="mobile-workstations-subtle">${esc(item.attentionText || item.pastIssueText || item.latestFailedHistoryName || 'Display issue')}</span>
                        <span class="mobile-workstations-badges"><span class="mobile-workstations-pill ${mode === 'past_issue' ? 'past' : 'failed'}">${mode === 'past_issue' ? 'Past issue' : 'Not OK'}</span></span>
                    </article>
                `).join('')}</section>`;
            }

            async function openAttention(id, name, mode, total) {
                loading.hidden = false;
                try {
                    const url = new URL('{{ url('api/displays') }}', window.location.origin);
                    url.searchParams.set('workstation_id', n(id));
                    url.searchParams.set('type', mode === 'past_issue' ? 'past_issue' : 'failed');
                    url.searchParams.set('sort', 'updated_at');
                    url.searchParams.set('order', 'desc');
                    url.searchParams.set('limit', Math.max(10, n(total) || 10));
                    url.searchParams.set('page', 1);
                    const response = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load displays.');
                    const rows = Array.isArray(payload.data) ? payload.data : [];
                    attentionTitle.textContent = `${mode === 'past_issue' ? 'Past issue' : 'Not OK'} - ${name || 'Workstation'}`;
                    attentionBody.innerHTML = renderAttentionRows(rows, mode);
                    setSheetOpen(attentionModal, true);
                } catch (error) {
                    attentionTitle.textContent = mode === 'past_issue' ? 'Past issue displays' : 'Displays not OK';
                    attentionBody.innerHTML = `<div class="mobile-workstations-empty">${esc(error.message || 'Unable to load displays.')}</div>`;
                    setSheetOpen(attentionModal, true);
                } finally {
                    loading.hidden = true;
                    window.lucide?.createIcons();
                }
            }

            document.getElementById('mobileWorkstationMenuBtn')?.addEventListener('click', () => document.getElementById('mobile-menu-button')?.click());
            search?.addEventListener('input', function () {
                state.search = this.value || '';
                window.clearTimeout(state.timer);
                state.timer = window.setTimeout(() => fetchWorkstations({ reset: true }), 220);
            });
            facilityButton?.addEventListener('click', () => openPicker('facility'));
            workgroupButton?.addEventListener('click', () => openPicker('workgroup'));
            pickerSearch?.addEventListener('input', function () {
                state.pickerSearch = this.value || '';
                renderPicker();
            });
            pickerList?.addEventListener('click', (event) => {
                const option = event.target.closest('[data-picker-id]');
                if (option) choosePicker(option.dataset.pickerId || '');
            });
            document.querySelector('[data-close-workstation-picker]')?.addEventListener('click', () => setSheetOpen(picker, false));
            document.querySelector('[data-close-workstation-attention]')?.addEventListener('click', () => setSheetOpen(attentionModal, false));
            document.querySelectorAll('[data-workstation-filter]').forEach((button) => {
                button.addEventListener('click', function () {
                    state.filter = this.dataset.workstationFilter || 'all';
                    document.querySelectorAll('[data-workstation-filter]').forEach((item) => item.classList.toggle('is-active', item === this));
                    fetchWorkstations({ reset: true });
                });
            });
            list?.addEventListener('click', (event) => {
                const attention = event.target.closest('[data-open-workstation-attention]');
                if (attention) {
                    event.preventDefault();
                    event.stopPropagation();
                    window.MobileDisplayIssueModal?.open?.({
                        scope: 'workstation',
                        id: attention.dataset.workstationId,
                        name: attention.dataset.workstationName,
                        mode: attention.dataset.openWorkstationAttention,
                        count: attention.dataset.count,
                    });
                    return;
                }
                const card = event.target.closest('[data-open-workstation-card]');
                if (card) window.MobileWorkstationModal?.open(card.dataset.openWorkstationCard);
            });
            const observer = 'IntersectionObserver' in window && sentinel ? new IntersectionObserver((entries) => {
                if (!entries.some((entry) => entry.isIntersecting)) return;
                if (document.querySelector('.mobile-workstations-modal-overlay.is-open') || document.querySelector('.mobile-ws-global-overlay.is-open')) return;
                fetchWorkstations();
            }, { root: null, rootMargin: '280px 0px', threshold: 0 }) : null;
            observer?.observe(sentinel);
            window.addEventListener('scroll', () => {
                if (observer) return;
                if (document.querySelector('.mobile-workstations-modal-overlay.is-open') || document.querySelector('.mobile-ws-global-overlay.is-open')) return;
                if ((window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 220)) fetchWorkstations();
            }, { passive: true });
            [picker, attentionModal].forEach((modal) => modal?.addEventListener('click', (event) => {
                if (event.target === modal) setSheetOpen(modal, false);
            }));
            [picker, attentionModal].forEach((modal) => {
                if (modal && modal.parentElement !== document.body) document.body.appendChild(modal);
            });

            syncLabels();
            fetchWorkstations({ reset: true });
        })();
    </script>
@endpush
