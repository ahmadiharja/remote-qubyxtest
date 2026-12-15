    const historyFilterState = {
        options: null,
        optionsPromise: null,
        applied: { locations: @json($initialLocationNodes), displays: @json($initialDisplayId ? [(string) $initialDisplayId] : []) },
        draft: { locations: [], displays: [] },
        expanded: new Set(),
        previewTimer: null,
        previewToken: 0,
        closeTimer: null,
        focusReturn: null,
    };

    function historyFilterCopy(filters) {
        return { locations: [...filters.locations], displays: [...filters.displays] };
    }

    function clearHistoryDisplayDeepLink() {
        const url = new URL(window.location.href);
        for (const key of ['display_id', 'workstation_id', 'workgroup_id', 'facility_id']) url.searchParams.delete(key);
        window.history.replaceState(window.history.state, document.title, `${url.pathname}${url.search}${url.hash}`);
    }

    function historyFilterLabel(key) {
        const [kind, id] = String(key).split(':');
        const options = historyFilterState.options;
        const collection = kind === 'facility' ? options?.facilities
            : kind === 'workgroup' ? options?.workgroups : options?.workstations;
        return collection?.find((item) => String(item.id) === id)?.name || key;
    }

    function historyDisplayLabel(id) {
        const item = historyFilterState.options?.displays?.find((display) => String(display.id) === String(id));
        const label = item && [item.manufacturer, item.model].filter(Boolean).join(' ');
        return label ? label + (item.serial ? ` (${item.serial})` : '') : `Display #${id}`;
    }

    function historyFilterScopeDisplays() {
        const options = historyFilterState.options;
        if (!options) return [];
        const locations = historyFilterState.draft.locations;
        if (!locations.length) return options.displays;
        const workstations = new Map(options.workstations.map((item) => [String(item.id), item]));
        const workgroups = new Map(options.workgroups.map((item) => [String(item.id), item]));
        return options.displays.filter((display) => {
            const workstation = workstations.get(String(display.workstation_id));
            const workgroup = workgroups.get(String(workstation?.workgroup_id));
            return locations.some((key) =>
                key === `facility:${workgroup?.facility_id}`
                || key === `workgroup:${workstation?.workgroup_id}`
                || key === `workstation:${display.workstation_id}`);
        });
    }

    function historyFilterReconcileDisplays() {
        const allowed = new Set(historyFilterScopeDisplays().map((item) => String(item.id)));
        historyFilterState.draft.displays = historyFilterState.draft.displays.filter((id) => allowed.has(String(id)));
    }

    function renderHistoryFilterTree() {
        const options = historyFilterState.options;
        const host = document.getElementById('history-location-options');
        if (!host) return;
        const scrollTop = host.scrollTop;
        const focused = host.contains(document.activeElement)
            ? { location: document.activeElement.dataset.filterLocation, expand: document.activeElement.dataset.filterExpand }
            : null;
        if (!options) {
            host.innerHTML = '<div data-pl-skeleton="list" role="status" aria-label="Loading locations...">Loading locations...</div>';
            return;
        }
        const search = (document.getElementById('history-location-search')?.value || '').trim().toLowerCase();
        const selected = new Set(historyFilterState.draft.locations);
        const groupsByFacility = new Map();
        const stationsByGroup = new Map();
        options.workgroups.forEach((item) => {
            const id = String(item.facility_id);
            if (!groupsByFacility.has(id)) groupsByFacility.set(id, []);
            groupsByFacility.get(id).push(item);
        });
        options.workstations.forEach((item) => {
            const id = String(item.workgroup_id);
            if (!stationsByGroup.has(id)) stationsByGroup.set(id, []);
            stationsByGroup.get(id).push(item);
        });

        function node(kind, item, depth, inheritedSelection = false, inheritedMatch = false) {
            const key = `${kind}:${item.id}`;
            const children = kind === 'facility' ? groupsByFacility.get(String(item.id)) || []
                : kind === 'workgroup' ? stationsByGroup.get(String(item.id)) || [] : [];
            const childKind = kind === 'facility' ? 'workgroup' : 'workstation';
            const ownMatch = !search || String(item.name).toLowerCase().includes(search);
            const childMarkup = children.map((child) => node(childKind, child, depth + 1, inheritedSelection || selected.has(key), inheritedMatch || ownMatch)).filter(Boolean);
            if (search && !ownMatch && !inheritedMatch && !childMarkup.length) return '';
            const expanded = search || historyFilterState.expanded.has(key);
            const checked = selected.has(key) || inheritedSelection;
            const label = Perfectlum.escapeHtml(item.name || '-');
            const control = children.length
                ? `<button type="button" class="history-filter-expand" data-filter-expand="${key}" aria-label="Toggle ${label}" aria-expanded="${expanded ? 'true' : 'false'}">${expanded ? '&#8722;' : '&#43;'}</button>`
                : '<span class="history-filter-expand" aria-hidden="true"></span>';
            return `<div class="history-filter-node">
                <div class="history-filter-option ${checked ? 'is-selected' : ''}" style="padding-left:${Math.min(depth * 16 + 6, 54)}px">
                    ${control}
                    <label class="flex min-w-0 flex-1 items-center gap-2 cursor-pointer">
                        <input type="checkbox" data-filter-location="${key}" ${checked ? 'checked' : ''} ${inheritedSelection ? 'disabled title="Included by selected parent"' : ''}>
                        <span class="history-filter-option-label">${label}</span>
                    </label>
                </div>
                ${expanded ? childMarkup.join('') : ''}
            </div>`;
        }
        const matchingRoots = options.facilities.map((item) => node('facility', item, 0)).filter(Boolean);
        const html = matchingRoots.join('');
        host.innerHTML = html || '<div class="history-filter-empty">No locations found</div>';
        host.scrollTop = scrollTop;
        if (focused) {
            const control = Array.from(host.querySelectorAll('[data-filter-location], [data-filter-expand]'))
                .find((item) => (focused.location && item.dataset.filterLocation === focused.location)
                    || (focused.expand && item.dataset.filterExpand === focused.expand));
            control?.focus({ preventScroll: true });
        }
        document.getElementById('history-location-count').textContent =
            historyFilterState.draft.locations.length ? `${historyFilterState.draft.locations.length} selected` : (search ? `${matchingRoots.length} matching` : `${options.facilities.length} facilities`);
        renderHistoryFilterSelectionSummary();
    }

    function renderHistoryFilterDisplays() {
        const host = document.getElementById('history-display-options');
        if (!host) return;
        const scrollTop = host.scrollTop;
        const focusedId = host.contains(document.activeElement) ? document.activeElement.dataset.filterDisplay : null;
        if (!historyFilterState.options) {
            host.innerHTML = '<div data-pl-skeleton="list" role="status" aria-label="Loading displays...">Loading displays...</div>';
            return;
        }
        const search = (document.getElementById('history-display-search')?.value || '').trim().toLowerCase();
        const options = historyFilterState.options;
        const workstations = new Map(options.workstations.map((item) => [String(item.id), item]));
        const workgroups = new Map(options.workgroups.map((item) => [String(item.id), item]));
        const facilities = new Map(options.facilities.map((item) => [String(item.id), item]));
        const scopedDisplays = historyFilterScopeDisplays();
        const selected = new Set(historyFilterState.draft.displays.map(String));
        const rows = scopedDisplays.map((item) => {
            const workstation = workstations.get(String(item.workstation_id));
            const workgroup = workgroups.get(String(workstation?.workgroup_id));
            const facility = facilities.get(String(workgroup?.facility_id));
            const name = [item.manufacturer, item.model].filter(Boolean).join(' ') || `Display #${item.id}`;
            const serial = String(item.serial || '').trim();
            const workstationName = String(workstation?.name || '').trim();
            const searchText = [name, serial, workstationName, workgroup?.name, facility?.name].filter(Boolean).join(' ').toLowerCase();
            return { item, name, serial, workstationName, searchText };
        }).filter((row) => row.searchText.includes(search));
        host.innerHTML = rows.length ? rows.map(({ item, name, serial, workstationName }) => {
            const meta = [serial, workstationName].filter(Boolean).join(' · ');
            return `<label class="history-filter-option cursor-pointer ${selected.has(String(item.id)) ? 'is-selected' : ''}">
                <input type="checkbox" data-filter-display="${item.id}" ${selected.has(String(item.id)) ? 'checked' : ''}>
                <span class="history-filter-display-copy">
                    <span class="history-filter-display-name">${Perfectlum.escapeHtml(name)}</span>
                    ${meta ? `<span class="history-filter-display-meta">${Perfectlum.escapeHtml(meta)}</span>` : ''}
                </span>
            </label>`;
        }).join('') : '<div class="history-filter-empty">No displays found</div>';
        host.scrollTop = scrollTop;
        if (focusedId) {
            const control = Array.from(host.querySelectorAll('[data-filter-display]'))
                .find((item) => item.dataset.filterDisplay === focusedId);
            control?.focus({ preventScroll: true });
        }
        document.getElementById('history-display-count').textContent =
            selected.size ? `${selected.size} selected · ${search ? `${rows.length} shown` : `${scopedDisplays.length} available`}` : (search ? `${rows.length} shown · ${scopedDisplays.length} available` : `${scopedDisplays.length} available`);
        renderHistoryFilterSelectionSummary();
    }

    function renderHistoryFilterSelectionSummary() {
        const summary = document.getElementById('history-filter-selection-summary');
        if (!summary) return;
        const locations = historyFilterState.draft.locations.length;
        const displays = historyFilterState.draft.displays.length;
        const locationText = locations ? `${locations} location${locations === 1 ? '' : 's'}` : 'All locations';
        const displayText = displays ? `${displays} display${displays === 1 ? '' : 's'}` : (locations ? 'All displays in selected locations' : 'All displays');
        summary.textContent = `${locationText} · ${displayText}`;
    }

    function renderHistoryFilterChips() {
        const host = document.getElementById('history-active-filters');
        const badge = document.getElementById('history-filter-badge');
        if (!host || !badge) return;
        const applied = historyFilterState.applied;
        const count = applied.locations.length + applied.displays.length + (historiesTableState.search ? 1 : 0);
        badge.textContent = count ? String(count) : '';
        document.getElementById('reset-history-filters').hidden = !count;
        document.getElementById('history-filter-open')?.classList.toggle('is-active', count > 0);
        const chips = applied.locations.map((key) => ({ type: 'location', value: key, label: historyFilterLabel(key) }));
        if (applied.displays.length === 1) {
            chips.push({ type: 'display', value: applied.displays[0], label: historyDisplayLabel(applied.displays[0]) });
        } else if (applied.displays.length > 1) {
            chips.push({ type: 'displays', value: 'all', label: `${applied.displays.length} displays selected` });
        }
        host.hidden = !chips.length;
        host.innerHTML = chips.map((chip) => `<button type="button" class="history-filter-chip" data-filter-chip-type="${chip.type}" data-filter-chip-value="${Perfectlum.escapeHtml(chip.value)}" aria-label="Remove ${Perfectlum.escapeHtml(chip.label)}">
            <span>${Perfectlum.escapeHtml(chip.label)}</span><i data-lucide="x" class="h-3 w-3 flex-none"></i>
        </button>`).join('');
        if (window.lucide) window.lucide.createIcons();
    }

    function scheduleHistoryFilterPreview() {
        if (document.getElementById('history-filter-modal')?.hidden) return;
        clearTimeout(historyFilterState.previewTimer);
        const token = ++historyFilterState.previewToken;
        const apply = document.getElementById('history-filter-apply');
        const message = document.getElementById('history-filter-message');
        apply.textContent = 'Checking results...';
        message.textContent = '';
        historyFilterState.previewTimer = window.setTimeout(async () => {
            const url = new URL(@json(url('api/histories')), window.location.origin);
            appendHistoryFilterParams(url, { filters: historyFilterState.draft, includePaging: false });
            url.searchParams.set('limit', '1');
            try {
                const response = await fetch(url, { credentials: 'same-origin' });
                if (!response.ok) throw new Error('Unable to count results');
                const payload = await response.json();
                if (token !== historyFilterState.previewToken) return;
                apply.textContent = `Show ${Number(payload.total || 0)} results`;
            } catch (_) {
                if (token !== historyFilterState.previewToken) return;
                apply.textContent = 'Show results';
                message.textContent = 'Result count is unavailable. You can still apply the filters.';
            }
        }, 300);
    }

    async function loadHistoryFilterOptions() {
        if (historyFilterState.options) return historyFilterState.options;
        if (!historyFilterState.optionsPromise) {
            historyFilterState.optionsPromise = fetch(@json(url('api/histories/filter-options')), { credentials: 'same-origin' })
                .then((response) => {
                    if (!response.ok) throw new Error('Unable to load filter options');
                    return response.json();
                }).then((payload) => {
                    historyFilterState.options = payload;
                    renderHistoryFilterChips();
                    return payload;
                }).finally(() => { historyFilterState.optionsPromise = null; });
        }
        return historyFilterState.optionsPromise;
    }

    async function openHistoryFilter() {
        const modal = document.getElementById('history-filter-modal');
        if (!modal) return;
        if (!modal.hidden) { closeHistoryFilter(); return; }
        closeHistoryColumns(false);
        clearTimeout(historyFilterState.closeTimer);
        document.getElementById('history-filter-apply').disabled = !historyFilterState.options;
        historyFilterState.focusReturn = document.activeElement;
        historyFilterState.draft = historyFilterCopy(historyFilterState.applied);
        document.getElementById('history-location-search').value = '';
        document.getElementById('history-display-search').value = '';
        document.getElementById('history-location-options').scrollTop = 0;
        document.getElementById('history-display-options').scrollTop = 0;
        renderHistoryFilterSelectionSummary();
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.getElementById('history-filter-open')?.setAttribute('aria-expanded', 'true');
        requestAnimationFrame(() => modal.classList.add('is-open'));
        renderHistoryFilterTree();
        renderHistoryFilterDisplays();
        document.getElementById('history-location-search')?.focus();
        try {
            await loadHistoryFilterOptions();
            if (modal.hidden) return;
            document.getElementById('history-filter-apply').disabled = false;
            renderHistoryFilterTree();
            renderHistoryFilterDisplays();
            scheduleHistoryFilterPreview();
        } catch (_) {
            document.getElementById('history-filter-message').textContent = 'Unable to load filter options. Please try again.';
            document.getElementById('history-filter-apply').disabled = true;
        }
    }

    function closeHistoryFilter() {
        const modal = document.getElementById('history-filter-modal');
        if (!modal || modal.hidden) return;
        clearTimeout(historyFilterState.previewTimer);
        historyFilterState.previewToken += 1;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.getElementById('history-filter-open')?.setAttribute('aria-expanded', 'false');
        historyFilterState.focusReturn?.focus?.();
        modal.hidden = true;
    }

    function initHistoryFilterDrawer() {
        const modal = document.getElementById('history-filter-modal');
        document.getElementById('history-filter-open')?.addEventListener('click', openHistoryFilter);
        document.querySelectorAll('[data-history-filter-close]').forEach((node) => node.addEventListener('click', closeHistoryFilter));
        modal?.addEventListener('keydown', event => { if(event.key==='Escape'){event.preventDefault();closeHistoryFilter();} });
        document.getElementById('history-location-search')?.addEventListener('input', renderHistoryFilterTree);
        document.getElementById('history-display-search')?.addEventListener('input', renderHistoryFilterDisplays);
        document.getElementById('history-location-options')?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-filter-expand]');
            if (!button) return;
            const key = button.dataset.filterExpand;
            if (historyFilterState.expanded.has(key)) historyFilterState.expanded.delete(key);
            else historyFilterState.expanded.add(key);
            renderHistoryFilterTree();
        });
        document.getElementById('history-location-options')?.addEventListener('change', (event) => {
            const key = event.target.dataset.filterLocation;
            if (!key) return;
            const chosen = new Set(historyFilterState.draft.locations);
            if (event.target.checked) {
                chosen.add(key);
                const [kind, id] = key.split(':');
                const options = historyFilterState.options;
                if (kind === 'facility') {
                    const groups = options.workgroups.filter((item) => String(item.facility_id) === id).map((item) => String(item.id));
                    options.workgroups.forEach((item) => { if (groups.includes(String(item.id))) chosen.delete(`workgroup:${item.id}`); });
                    options.workstations.forEach((item) => { if (groups.includes(String(item.workgroup_id))) chosen.delete(`workstation:${item.id}`); });
                } else if (kind === 'workgroup') {
                    const group = options.workgroups.find((item) => String(item.id) === id);
                    chosen.delete(`facility:${group?.facility_id}`);
                    options.workstations.forEach((item) => { if (String(item.workgroup_id) === id) chosen.delete(`workstation:${item.id}`); });
                } else {
                    const workstation = options.workstations.find((item) => String(item.id) === id);
                    const group = options.workgroups.find((item) => String(item.id) === String(workstation?.workgroup_id));
                    chosen.delete(`workgroup:${workstation?.workgroup_id}`);
                    chosen.delete(`facility:${group?.facility_id}`);
                }
            } else chosen.delete(key);
            historyFilterState.draft.locations = [...chosen];
            historyFilterReconcileDisplays();
            renderHistoryFilterTree();
            renderHistoryFilterDisplays();
            scheduleHistoryFilterPreview();
        });
        document.getElementById('history-display-options')?.addEventListener('change', (event) => {
            const id = event.target.dataset.filterDisplay;
            if (!id) return;
            const chosen = new Set(historyFilterState.draft.displays.map(String));
            if (event.target.checked) chosen.add(id);
            else chosen.delete(id);
            historyFilterState.draft.displays = [...chosen];
            renderHistoryFilterDisplays();
            scheduleHistoryFilterPreview();
        });
        document.getElementById('history-filter-clear')?.addEventListener('click', () => {
            historyFilterState.draft = { locations: [], displays: [] };
            document.getElementById('history-location-search').value = '';
            document.getElementById('history-display-search').value = '';
            document.getElementById('history-location-options').scrollTop = 0;
            document.getElementById('history-display-options').scrollTop = 0;
            renderHistoryFilterTree();
            renderHistoryFilterDisplays();
            scheduleHistoryFilterPreview();
        });
        document.getElementById('history-filter-apply')?.addEventListener('click', () => {
            clearTimeout(historiesTableState.searchTimer);
            historiesTableState.search = document.getElementById('history-table-search').value.trim();
            historyFilterState.applied = historyFilterCopy(historyFilterState.draft);
            clearHistoryDisplayDeepLink();
            renderHistoryFilterChips();
            closeHistoryFilter();
            refreshHistoriesGrid();
        });
        document.getElementById('history-active-filters')?.addEventListener('click', (event) => {
            const chip = event.target.closest('[data-filter-chip-type]');
            if (!chip) return;
            if (chip.dataset.filterChipType === 'location') historyFilterState.applied.locations = historyFilterState.applied.locations.filter((key) => key !== chip.dataset.filterChipValue);
            else if (chip.dataset.filterChipType === 'displays') historyFilterState.applied.displays = [];
            else historyFilterState.applied.displays = historyFilterState.applied.displays.filter((id) => String(id) !== chip.dataset.filterChipValue);
            clearHistoryDisplayDeepLink();
            renderHistoryFilterChips();
            refreshHistoriesGrid();
        });
        renderHistoryFilterChips();
        if (historyFilterState.applied.displays.length || historyFilterState.applied.locations.length) {
            loadHistoryFilterOptions().catch(() => {});
        }
    }
