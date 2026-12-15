@extends('mobile.layouts.app')

@php
    $filters = $displayFilters ?? [];
@endphp

@push('head')
    <style>
        #mobile-main-content {
            padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
            background:
                radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
                linear-gradient(180deg, #f9fbfd 0%, #eef5fa 46%, #f8fafc 100%) !important;
        }

        .mobile-displays-screen {
            box-sizing: border-box;
            display: grid;
            gap: 0.64rem;
            align-content: start;
            grid-auto-rows: max-content;
            width: min(100%, 440px);
            max-width: 100vw;
            min-height: calc(100vh - 5rem);
            padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;
            overflow-x: hidden;
        }

        .mobile-displays-screen > * {
            box-sizing: border-box;
            min-width: 0;
            max-width: 100%;
        }

        .mobile-displays-screen .mobile-entity-card {
            max-width: 100%;
        }

        .mobile-displays-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .mobile-displays-title {
            margin: 0;
            font-size: var(--type-page);
            line-height: 1;
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.065em;
            color: #111827;
        }

        .mobile-displays-actions {
            display: inline-flex;
            align-items: center;
            gap: 0.56rem;
        }

        .mobile-displays-icon-btn {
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

        .mobile-displays-icon-btn .notif-dot {
            position: absolute;
            top: 0.52rem;
            right: 0.5rem;
            width: 0.42rem;
            height: 0.42rem;
            border: 1.5px solid #fff;
            border-radius: 999px;
            background: #e11d48;
        }

        .mobile-displays-search {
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

        .mobile-displays-search input {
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

        .mobile-displays-control-row {
            display: grid;
            grid-template-columns: minmax(0,1fr);
            gap: 0.46rem;
        }

        .mobile-displays-control-row.two {
            grid-template-columns: minmax(0,1fr) minmax(0,1fr);
        }

        .mobile-displays-picker-button {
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

        .mobile-displays-picker-button span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-displays-filters {
            display: flex;
            gap: 0.44rem;
            align-items: center;
            overflow-x: auto;
            padding: 0.04rem 0 0.12rem;
            scrollbar-width: none;
        }

        .mobile-displays-filters::-webkit-scrollbar { display: none; }

        .mobile-displays-filter {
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

        .mobile-displays-filter.is-active {
            border-color: rgba(14,165,233,0.44);
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mobile-displays-list {
            display: grid;
            gap: 0.56rem;
            align-content: start;
            overflow: hidden;
        }

        .mobile-displays-list .mobile-entity-card.is-excluded {
            background: #f1f5f9;
            filter: grayscale(1);
        }

        .mobile-displays-loading,
        .mobile-displays-empty,
        .mobile-displays-skeleton {
            border-radius: 0.82rem;
            border: 1px dashed rgba(148,163,184,0.28);
            background: rgba(255,255,255,0.78);
            padding: 0.9rem;
            color: #64748b;
            text-align: center;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-displays-skeleton {
            min-height: 6.2rem;
            border-style: solid;
            background: linear-gradient(90deg, rgba(255,255,255,0.82), rgba(226,232,240,0.82), rgba(255,255,255,0.82));
            background-size: 220% 100%;
            animation: mobileDisplaysShimmer 1.15s linear infinite;
        }

        @keyframes mobileDisplaysShimmer {
            to { background-position: -220% 0; }
        }

        .mobile-displays-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 9930;
            display: none;
            background: rgba(15,23,42,0.38);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .mobile-displays-modal-overlay.is-open {
            display: block;
        }

        .mobile-displays-sheet {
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

        .mobile-displays-modal-overlay.is-open .mobile-displays-sheet {
            transform: translate3d(-50%, 0, 0);
        }

        .mobile-displays-sheet-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(226,232,240,0.9);
            padding: 0.78rem 1rem;
        }

        .mobile-displays-sheet-title {
            margin: 0;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mobile-displays-close {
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

        .mobile-displays-sheet-body {
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 0.82rem 1rem calc(1rem + env(safe-area-inset-bottom));
        }

        .mobile-displays-sheet-body .mobile-displays-search {
            margin-bottom: 0.68rem;
        }

        .mobile-displays-picker-list {
            display: grid;
            gap: 0.48rem;
        }

        .mobile-displays-picker-option {
            width: 100%;
            display: grid;
            gap: 0.28rem;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0.72rem;
            text-align: left;
        }

        .mobile-displays-picker-option.is-active {
            background: rgba(14,165,233,0.1);
            border-color: rgba(14,165,233,0.34);
        }

        .mobile-displays-picker-option strong,
        .mobile-displays-picker-option span {
            display: block;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-displays-picker-option strong {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-displays-picker-option span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }
    </style>
@endpush

@section('content')
<section class="mobile-displays-screen">
    <header class="mobile-displays-header">
        <h1 class="mobile-displays-title">Displays</h1>
        <span class="mobile-displays-actions">
            <button type="button" class="mobile-displays-icon-btn" id="mobileDisplaysMenuBtn" aria-label="Open menu"><i data-lucide="menu" class="h-5 w-5"></i></button>
            <button type="button" class="mobile-displays-icon-btn" onclick="window.notify && window.notify('success', 'No new notifications')" aria-label="Notifications">
                <i data-lucide="bell" class="h-5 w-5"></i>
                <span class="notif-dot"></span>
            </button>
        </span>
    </header>

    <label class="mobile-displays-search">
        <i data-lucide="search" class="h-4 w-4"></i>
        <input id="mobileDisplaySearch" type="search" placeholder="Search displays..." autocomplete="off">
    </label>

    <div class="mobile-displays-control-row">
        <button type="button" class="mobile-displays-picker-button" id="mobileDisplayFacilityButton" @if(empty($filters['canChooseFacility'])) disabled data-fixed-facility aria-readonly="true" @endif>
            <span id="mobileDisplayFacilityLabel">All facilities</span>
            @if(!empty($filters['canChooseFacility']))<i data-lucide="chevron-down" class="h-4 w-4"></i>@endif
        </button>
    </div>

    <div class="mobile-displays-control-row two">
        <button type="button" class="mobile-displays-picker-button" id="mobileDisplayWorkgroupButton">
            <span id="mobileDisplayWorkgroupLabel">All workgroups</span>
            <i data-lucide="chevron-down" class="h-4 w-4"></i>
        </button>
        <button type="button" class="mobile-displays-picker-button" id="mobileDisplayWorkstationButton">
            <span id="mobileDisplayWorkstationLabel">All workstations</span>
            <i data-lucide="chevron-down" class="h-4 w-4"></i>
        </button>
    </div>

    <nav class="mobile-displays-filters" aria-label="Display filters">
        <button type="button" class="mobile-displays-filter is-active" data-display-filter="all">All</button>
        <button type="button" class="mobile-displays-filter" data-display-filter="ok">OK</button>
        <button type="button" class="mobile-displays-filter" data-display-filter="failed">Not OK</button>
        <button type="button" class="mobile-displays-filter" data-display-filter="past_issue">Past issue</button>
    </nav>

    <div id="mobileDisplayList" class="mobile-displays-list">
        <div class="mobile-displays-skeleton"></div>
        <div class="mobile-displays-skeleton"></div>
        <div class="mobile-displays-skeleton"></div>
    </div>
    <div id="mobileDisplayLoading" class="mobile-displays-loading" hidden>Loading displays...</div>
    <div id="mobileDisplaySentinel" class="h-px" aria-hidden="true"></div>
</section>

<div class="mobile-displays-modal-overlay" id="mobileDisplayPicker" aria-hidden="true">
    <section class="mobile-displays-sheet" role="dialog" aria-modal="true">
        <div class="mobile-native-sheet-handle"></div>
        <header class="mobile-displays-sheet-head">
            <h2 class="mobile-displays-sheet-title" id="mobileDisplayPickerTitle">Select option</h2>
            <button type="button" class="mobile-displays-close" data-close-display-picker><i data-lucide="x" class="h-5 w-5"></i></button>
        </header>
        <div class="mobile-displays-sheet-body">
            <label class="mobile-displays-search">
                <i data-lucide="search" class="h-4 w-4"></i>
                <input id="mobileDisplayPickerSearch" type="search" placeholder="Search..." autocomplete="off">
            </label>
            <div class="mobile-displays-picker-list" id="mobileDisplayPickerList"></div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script>
        (() => {
            const list = document.getElementById('mobileDisplayList');
            const loading = document.getElementById('mobileDisplayLoading');
            const sentinel = document.getElementById('mobileDisplaySentinel');
            const search = document.getElementById('mobileDisplaySearch');
            const picker = document.getElementById('mobileDisplayPicker');
            const pickerTitle = document.getElementById('mobileDisplayPickerTitle');
            const pickerSearch = document.getElementById('mobileDisplayPickerSearch');
            const pickerList = document.getElementById('mobileDisplayPickerList');
            const facilityButton = document.getElementById('mobileDisplayFacilityButton');
            const facilityLabel = document.getElementById('mobileDisplayFacilityLabel');
            const workgroupButton = document.getElementById('mobileDisplayWorkgroupButton');
            const workgroupLabel = document.getElementById('mobileDisplayWorkgroupLabel');
            const workstationButton = document.getElementById('mobileDisplayWorkstationButton');
            const workstationLabel = document.getElementById('mobileDisplayWorkstationLabel');
            const filters = @json($filters);
            const facilities = [
                ...((filters.canChooseFacility ? [{ id: '', name: 'All facilities' }] : [])),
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
                filter: 'all',
                facilityId: String(filters.selectedFacilityId || ''),
                workgroupId: String(filters.selectedWorkgroupId || ''),
                workstationId: String(filters.selectedWorkstationId || ''),
                picker: null,
                pickerSearch: '',
                timer: null,
            };
            const typeMap = { all: '', ok: 'ok', failed: 'failed', past_issue: 'past_issue' };
            const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
            const n = (value) => Number(value || 0);
            const titleCase = (value) => String(value || '').toLowerCase().replace(/\b\w/g, (char) => char.toUpperCase());
            const formatDate = (value) => {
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

            function allWorkgroups() {
                return Object.entries(workgroupsByFacility).flatMap(([facilityId, rows]) => (rows || []).map((item) => ({
                    id: String(item.id || ''),
                    name: item.name || '-',
                    facilityId: String(facilityId || ''),
                })));
            }

            function availableWorkgroups() {
                const rows = state.facilityId
                    ? (workgroupsByFacility[state.facilityId] || []).map((item) => ({ id: String(item.id || ''), name: item.name || '-', facilityId: state.facilityId }))
                    : allWorkgroups();
                return [{ id: '', name: 'All workgroups', facilityId: state.facilityId }, ...rows];
            }

            function allWorkstationsForWorkgroups(workgroups) {
                return workgroups.flatMap((group) => (workstationsByWorkgroup[String(group.id)] || []).map((item) => ({
                    id: String(item.id || ''),
                    name: item.name || '-',
                    workgroupId: String(group.id || ''),
                })));
            }

            function availableWorkstations() {
                if (state.workgroupId) {
                    return [
                        { id: '', name: 'All workstations', workgroupId: state.workgroupId },
                        ...(workstationsByWorkgroup[state.workgroupId] || []).map((item) => ({ id: String(item.id || ''), name: item.name || '-', workgroupId: state.workgroupId })),
                    ];
                }
                const groups = availableWorkgroups().filter((item) => item.id);
                return [{ id: '', name: 'All workstations', workgroupId: '' }, ...allWorkstationsForWorkgroups(groups)];
            }

            function selectedName(rows, id, fallback) {
                return rows.find((item) => String(item.id) === String(id))?.name || fallback;
            }

            function syncLabels() {
                if (facilityLabel) facilityLabel.textContent = selectedName(facilities, state.facilityId, 'All facilities');
                if (workgroupLabel) workgroupLabel.textContent = selectedName(availableWorkgroups(), state.workgroupId, 'All workgroups');
                if (workstationLabel) workstationLabel.textContent = selectedName(availableWorkstations(), state.workstationId, 'All workstations');
            }

            function pickerSource() {
                if (state.picker === 'facility') return facilities.map((item) => ({ ...item, meta: 'Facility scope' }));
                if (state.picker === 'workgroup') return availableWorkgroups().map((item) => ({ ...item, meta: item.id ? 'Workgroup scope' : 'All workgroups' }));
                return availableWorkstations().map((item) => ({ ...item, meta: item.id ? 'Workstation scope' : 'All workstations' }));
            }

            function renderPicker() {
                if (!state.picker || !pickerList) return;
                const current = state.picker === 'facility' ? state.facilityId : (state.picker === 'workgroup' ? state.workgroupId : state.workstationId);
                const query = String(state.pickerSearch || '').toLowerCase();
                const rows = pickerSource().filter((item) => !query || `${item.name || ''} ${item.meta || ''}`.toLowerCase().includes(query));
                pickerList.innerHTML = rows.length ? rows.map((item) => `
                    <button type="button" class="mobile-displays-picker-option ${String(item.id) === String(current) ? 'is-active' : ''}" data-picker-id="${esc(item.id)}">
                        <strong>${esc(item.name)}</strong>
                        <span>${esc(item.meta || '')}</span>
                    </button>
                `).join('') : '<div class="mobile-displays-empty">No option found.</div>';
                window.lucide?.createIcons();
            }

            function openPicker(type) {
                if (type === 'facility' && !filters.canChooseFacility) return;
                state.picker = type;
                state.pickerSearch = '';
                if (pickerTitle) pickerTitle.textContent = type === 'facility' ? 'Select facility' : (type === 'workgroup' ? 'Select workgroup' : 'Select workstation');
                if (pickerSearch) {
                    pickerSearch.value = '';
                    pickerSearch.placeholder = type === 'facility' ? 'Search facilities...' : (type === 'workgroup' ? 'Search workgroups...' : 'Search workstations...');
                }
                renderPicker();
                setSheetOpen(picker, true);
                setTimeout(() => pickerSearch?.focus({ preventScroll: true }), 120);
            }

            function choosePicker(id) {
                if (state.picker === 'facility') {
                    state.facilityId = String(id || '');
                    const groups = availableWorkgroups();
                    if (!groups.some((item) => String(item.id) === String(state.workgroupId))) state.workgroupId = '';
                    const stations = availableWorkstations();
                    if (!stations.some((item) => String(item.id) === String(state.workstationId))) state.workstationId = '';
                } else if (state.picker === 'workgroup') {
                    state.workgroupId = String(id || '');
                    const stations = availableWorkstations();
                    if (!stations.some((item) => String(item.id) === String(state.workstationId))) state.workstationId = '';
                } else if (state.picker === 'workstation') {
                    state.workstationId = String(id || '');
                }
                const url = new URL(window.location.href);
                state.facilityId ? url.searchParams.set('facility_id', state.facilityId) : url.searchParams.delete('facility_id');
                state.workgroupId ? url.searchParams.set('workgroup_id', state.workgroupId) : url.searchParams.delete('workgroup_id');
                state.workstationId ? url.searchParams.set('workstation_id', state.workstationId) : url.searchParams.delete('workstation_id');
                window.history.replaceState({}, '', url.toString());
                syncLabels();
                setSheetOpen(picker, false);
                fetchDisplays({ reset: true });
            }

            function issueBadges(item) {
                if (item.excluded) return [{ label: @js(__('Excluded')) }];
                const failed = n(item.status) !== 1;
                const past = !failed && !!item.hasPastIssue;
                if (failed) {
                    return [{ tag: 'button', label: 'Not OK', tone: 'failed', attrs: { 'data-open-display-issue': 'failed', 'data-display-id': n(item.id), 'data-display-name': item.displayName || item.name || '-', 'data-count': 1 } }];
                }
                if (past) {
                    return [{ tag: 'button', label: 'Past Issue', tone: 'past', attrs: { 'data-open-display-issue': 'past_issue', 'data-display-id': n(item.id), 'data-display-name': item.displayName || item.name || '-', 'data-count': 1 } }];
                }
                return [{ label: 'OK', tone: 'ok' }];
            }

            function renderCard(item) {
                const failed = n(item.status) !== 1;
                const past = !failed && !!item.hasPastIssue;
                const connected = item.connected ? 'Online' : 'Offline';
                return window.MobileEntityCard.render({
                    icon: 'monitor',
                    title: item.displayName || item.name || '-',
                    scope: [item.facName, item.wgName, item.wsName].filter(Boolean).join('  |  ') || '-',
                    metaRow: [
                        item.excluded ? connected : `${connected} · ${failed ? 'Not OK' : (past ? 'Past issue' : 'OK')}`,
                        `Last Sync : ${formatDate(item.updatedAt)}`,
                    ],
                    badges: issueBadges(item),
                    className: item.excluded ? 'is-excluded' : (failed || past ? 'has-issues' : ''),
                    attrs: { 'data-open-display-card': n(item.id) },
                });
            }

            async function fetchDisplays({ reset = false } = {}) {
                if (state.loading) return;
                if (reset) {
                    state.page = 1;
                    state.hasMore = true;
                    list.innerHTML = '<div class="mobile-displays-skeleton"></div><div class="mobile-displays-skeleton"></div><div class="mobile-displays-skeleton"></div>';
                }
                if (!state.hasMore) return;
                state.loading = true;
                loading.hidden = false;
                try {
                    const url = new URL('{{ url('api/displays') }}', window.location.origin);
                    url.searchParams.set('page', state.page);
                    url.searchParams.set('limit', state.limit);
                    url.searchParams.set('sort', 'display_name');
                    url.searchParams.set('order', 'asc');
                    if (state.facilityId) url.searchParams.set('facility_id', state.facilityId);
                    if (state.workgroupId) url.searchParams.set('workgroup_id', state.workgroupId);
                    if (state.workstationId) url.searchParams.set('workstation_id', state.workstationId);
                    if (typeMap[state.filter]) url.searchParams.set('type', typeMap[state.filter]);
                    else url.searchParams.set('include_excluded', '1');
                    if (state.search) url.searchParams.set('search', state.search);
                    const response = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load displays.');
                    const rows = Array.isArray(payload.data) ? payload.data : [];
                    state.total = n(payload.total);
                    if (reset) list.innerHTML = '';
                    list.insertAdjacentHTML('beforeend', rows.map(renderCard).join(''));
                    state.hasMore = (state.page * state.limit) < state.total;
                    state.page += 1;
                    if (!list.children.length) list.innerHTML = '<div class="mobile-displays-empty">No displays found.</div>';
                    window.lucide?.createIcons();
                } catch (error) {
                    list.innerHTML = `<div class="mobile-displays-empty">${esc(error.message || 'Unable to load displays.')}</div>`;
                    state.hasMore = false;
                } finally {
                    state.loading = false;
                    loading.hidden = true;
                }
            }

            document.getElementById('mobileDisplaysMenuBtn')?.addEventListener('click', () => document.getElementById('mobile-menu-button')?.click());
            search?.addEventListener('input', function () {
                state.search = this.value || '';
                window.clearTimeout(state.timer);
                state.timer = window.setTimeout(() => fetchDisplays({ reset: true }), 220);
            });
            facilityButton?.addEventListener('click', () => openPicker('facility'));
            workgroupButton?.addEventListener('click', () => openPicker('workgroup'));
            workstationButton?.addEventListener('click', () => openPicker('workstation'));
            pickerSearch?.addEventListener('input', function () {
                state.pickerSearch = this.value || '';
                renderPicker();
            });
            pickerList?.addEventListener('click', (event) => {
                const option = event.target.closest('[data-picker-id]');
                if (option) choosePicker(option.dataset.pickerId || '');
            });
            document.querySelector('[data-close-display-picker]')?.addEventListener('click', () => setSheetOpen(picker, false));
            document.querySelectorAll('[data-display-filter]').forEach((button) => {
                button.addEventListener('click', function () {
                    state.filter = this.dataset.displayFilter || 'all';
                    document.querySelectorAll('[data-display-filter]').forEach((item) => item.classList.toggle('is-active', item === this));
                    fetchDisplays({ reset: true });
                });
            });
            list?.addEventListener('click', (event) => {
                const issue = event.target.closest('[data-open-display-issue]');
                if (issue) {
                    event.preventDefault();
                    event.stopPropagation();
                    window.MobileDisplayIssueModal?.open?.({
                        scope: 'display',
                        id: issue.dataset.displayId,
                        name: issue.dataset.displayName,
                        mode: issue.dataset.openDisplayIssue,
                        count: issue.dataset.count,
                    });
                    return;
                }
                const card = event.target.closest('[data-open-display-card]');
                if (card) window.MobileDisplayModal?.open?.(card.dataset.openDisplayCard);
            });
            const observer = 'IntersectionObserver' in window && sentinel ? new IntersectionObserver((entries) => {
                if (!entries.some((entry) => entry.isIntersecting)) return;
                if (document.querySelector('.mobile-displays-modal-overlay.is-open') || document.querySelector('.mobile-display-global-overlay.is-open')) return;
                fetchDisplays();
            }, { root: null, rootMargin: '280px 0px', threshold: 0 }) : null;
            observer?.observe(sentinel);
            window.addEventListener('scroll', () => {
                if (observer) return;
                if (document.querySelector('.mobile-displays-modal-overlay.is-open') || document.querySelector('.mobile-display-global-overlay.is-open')) return;
                if ((window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 220)) fetchDisplays();
            }, { passive: true });
            picker?.addEventListener('click', (event) => { if (event.target === picker) setSheetOpen(picker, false); });
            if (picker && picker.parentElement !== document.body) document.body.appendChild(picker);

            syncLabels();
            fetchDisplays({ reset: true });
        })();
    </script>
@endpush
