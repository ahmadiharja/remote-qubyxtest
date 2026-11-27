@once
    <style>
        .mobile-ws-global-overlay {
            position: fixed;
            inset: 0;
            z-index: 9940;
            visibility: hidden;
            opacity: 0;
            pointer-events: none;
            background: rgba(15,23,42,0.38);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: opacity 260ms ease, visibility 260ms ease;
        }

        .mobile-ws-global-overlay.is-open {
            visibility: visible;
            opacity: 1;
            pointer-events: auto;
        }

        .mobile-ws-global-overlay.is-editing .mws-body {
            padding-bottom: calc(5.4rem + env(safe-area-inset-bottom));
        }

        .mobile-ws-global-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            width: min(100vw, 440px);
            height: min(78dvh, 680px);
            max-height: 84dvh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border-radius: 1.05rem 1.05rem 0 0;
            background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
            box-shadow: 0 -22px 60px rgba(15,23,42,0.18);
            transform: translate3d(-50%, 105%, 0);
            transition: transform 360ms cubic-bezier(0.32, 0.72, 0, 1);
        }

        .mobile-ws-global-overlay.is-open .mobile-ws-global-sheet {
            transform: translate3d(-50%, 0, 0);
        }

        .mws-handle {
            width: 2.4rem;
            height: 0.24rem;
            margin: 0.64rem auto 0.48rem;
            border-radius: 999px;
            background: #cbd5e1;
        }

        .mws-head {
            position: sticky;
            top: 0;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(226,232,240,0.9);
            background: rgba(255,255,255,0.96);
            padding: 0.16rem 1rem 0.66rem;
        }

        .mws-title {
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mws-close {
            display: inline-flex;
            width: 2.65rem;
            height: 2.65rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.74);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.94);
            color: #475569;
        }

        .mws-body {
            display: grid;
            gap: 0.54rem;
            align-content: start;
            min-height: 0;
            flex: 1;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 0.86rem 1.1rem calc(1.2rem + env(safe-area-inset-bottom));
        }

        .mws-card {
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0.78rem;
        }

        .mws-hero {
            display: grid;
            gap: 0.58rem;
            background: radial-gradient(circle at 100% 0%, rgba(14,165,233,0.13), transparent 42%), linear-gradient(180deg, #ffffff, #f8fbff);
        }

        .mws-main {
            display: grid;
            grid-template-columns: auto minmax(0,1fr);
            gap: 0.66rem;
            align-items: start;
        }

        .mws-titlebar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.58rem;
            min-width: 0;
        }

        .mws-actions {
            display: inline-flex;
            align-items: center;
            gap: 0.32rem;
            flex: 0 0 auto;
        }

        .mws-icon-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.78rem;
            height: 1.78rem;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #64748b;
        }

        .mws-icon-action.danger {
            color: #e11d48;
        }

        .mws-icon {
            display: inline-flex;
            width: 2.58rem;
            height: 2.58rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.72rem;
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mws-kicker {
            display: block;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mws-name,
        .mws-display-name {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.04em;
            color: #111827;
        }

        .mws-scope {
            display: block;
            margin-top: 0.12rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mws-chips {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.36rem;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .mws-chip,
        .mws-pill {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            border-radius: 999px;
            background: rgba(2,132,199,0.08);
            padding: 0.28rem 0.52rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #0284c7;
        }

        .mws-chip.ok,
        .mws-pill.ok { background: rgba(16,185,129,0.1); color: #059669; }
        .mws-chip.danger,
        .mws-pill.failed { background: rgba(244,63,94,0.09); color: #e11d48; }
        .mws-chip.warn,
        .mws-pill.past { background: rgba(245,158,11,0.12); color: #b45309; }

        .mws-metrics {
            display: grid;
            grid-template-columns: repeat(3,minmax(0,1fr));
            gap: 1px;
            overflow: hidden;
            border: 1px solid rgba(226,232,240,0.95);
            border-radius: 0.78rem;
            background: rgba(226,232,240,0.95);
        }

        .mws-metric {
            min-width: 0;
            background: rgba(255,255,255,0.96);
            padding: 0.58rem 0.42rem;
        }

        .mws-metric strong {
            display: block;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mws-metric span {
            display: block;
            margin-top: 0.08rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mws-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 0.22rem;
        }

        .mws-section-head h3 {
            margin: 0;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mws-section-head span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mws-display-list {
            display: grid;
            gap: 0.42rem;
        }

        .mws-display-row {
            display: grid;
            grid-template-columns: auto minmax(0,1fr) auto;
            gap: 0.58rem;
            align-items: center;
            border: 1px solid rgba(226,232,240,0.86);
            border-radius: 0.72rem;
            background: rgba(255,255,255,0.86);
            padding: 0.58rem;
        }

        .mws-display-icon {
            display: inline-flex;
            width: 2rem;
            height: 2rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.62rem;
            background: rgba(14,165,233,0.08);
            color: #0284c7;
        }

        .mws-display-name {
            font-size: var(--type-small);
            text-align: left;
        }

        .mws-display-meta {
            display: block;
            margin-top: 0.08rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
            text-align: left;
        }

        .mws-empty {
            border-radius: 0.78rem;
            border: 1px dashed rgba(148,163,184,0.28);
            background: rgba(255,255,255,0.78);
            padding: 0.9rem;
            text-align: center;
            color: #64748b;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mws-edit-form {
            display: grid;
            gap: 0.78rem;
        }

        .mws-field {
            display: grid;
            gap: 0.42rem;
        }

        .mws-field > span {
            display: block;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mws-field input,
        .mws-picker-button {
            width: 100%;
            min-height: 2.72rem;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.78rem;
            background: #fff;
            padding: 0.66rem 0.82rem;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
            outline: none;
        }

        .mws-picker-button {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
            text-align: left;
        }

        .mws-picker-button span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mws-edit-footer {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 4;
            display: grid;
            grid-template-columns: minmax(0, 0.86fr) minmax(0, 1.14fr);
            gap: 0.58rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            background: rgba(255,255,255,0.96);
            padding: 0.72rem 1rem calc(0.72rem + env(safe-area-inset-bottom));
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .mws-cancel,
        .mws-submit {
            min-height: 2.8rem;
            border: 0;
            border-radius: 0.78rem;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .mws-cancel {
            background: rgba(248,250,252,0.96);
            color: #475569;
        }

        .mws-submit {
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            color: #fff;
        }

        .mobile-ws-picker-overlay {
            position: fixed;
            inset: 0;
            z-index: 10030;
            visibility: hidden;
            opacity: 0;
            pointer-events: none;
            background: rgba(15,23,42,0.26);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            transition: opacity 220ms ease, visibility 220ms ease;
        }

        .mobile-ws-picker-overlay.is-open {
            visibility: visible;
            opacity: 1;
            pointer-events: auto;
        }

        .mws-picker-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            width: min(100vw, 440px);
            max-height: 66dvh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border-radius: 1rem 1rem 0 0;
            background: #fff;
            transform: translate3d(-50%, 105%, 0);
            transition: transform 300ms cubic-bezier(0.32,0.72,0,1);
        }

        .mobile-ws-picker-overlay.is-open .mws-picker-sheet {
            transform: translate3d(-50%, 0, 0);
        }

        .mws-picker-head {
            padding: 0.76rem 0.92rem;
            border-bottom: 1px solid rgba(226,232,240,0.9);
        }

        .mws-picker-search {
            width: 100%;
            height: 2.55rem;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 999px;
            padding: 0 0.9rem;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .mws-picker-list {
            overflow-y: auto;
            padding: 0.62rem;
        }

        .mws-picker-option {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            border: 1px solid rgba(226,232,240,0.84);
            border-radius: 0.74rem;
            background: #fff;
            padding: 0.62rem 0.72rem;
            text-align: left;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mws-picker-option + .mws-picker-option {
            margin-top: 0.42rem;
        }

        .mws-picker-option.is-active {
            border-color: rgba(14,165,233,0.45);
            background: rgba(224,242,254,0.72);
            color: #0284c7;
        }
    </style>

    <div class="mobile-ws-global-overlay" id="mobileWorkstationGlobalModal" aria-hidden="true">
        <section class="mobile-ws-global-sheet" role="dialog" aria-modal="true" aria-labelledby="mobileWorkstationGlobalTitle">
            <div class="mws-handle"></div>
            <header class="mws-head">
                <h2 class="mws-title" id="mobileWorkstationGlobalTitle">Workstation detail</h2>
                <button type="button" class="mws-close" data-close-global-workstation aria-label="Close workstation detail">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </header>
            <div class="mws-body" id="mobileWorkstationGlobalBody"></div>
        </section>
    </div>

    <div class="mobile-ws-picker-overlay" id="mobileWorkstationGlobalPicker" aria-hidden="true">
        <section class="mws-picker-sheet" role="dialog" aria-modal="true" aria-label="Select option">
            <div class="mws-handle"></div>
            <header class="mws-picker-head">
                <input type="search" class="mws-picker-search" id="mobileWorkstationGlobalPickerSearch" placeholder="Search..." autocomplete="off">
            </header>
            <div class="mws-picker-list" id="mobileWorkstationGlobalPickerList"></div>
        </section>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('mobileWorkstationGlobalModal');
            const title = document.getElementById('mobileWorkstationGlobalTitle');
            const body = document.getElementById('mobileWorkstationGlobalBody');
            const picker = document.getElementById('mobileWorkstationGlobalPicker');
            const pickerSearch = document.getElementById('mobileWorkstationGlobalPickerSearch');
            const pickerList = document.getElementById('mobileWorkstationGlobalPickerList');
            const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
            const n = (value) => Number(value || 0);
            let currentPayload = null;
            let afterChange = null;
            let activePicker = null;

            function setOpen(open) {
                modal?.classList.toggle('is-open', open);
                modal?.setAttribute('aria-hidden', open ? 'false' : 'true');
                document.documentElement.style.overflow = open ? 'hidden' : '';
                document.body.style.overflow = open ? 'hidden' : '';
                if (!open) modal?.classList.remove('is-editing');
            }

            function setPickerOpen(open) {
                picker?.classList.toggle('is-open', open);
                picker?.setAttribute('aria-hidden', open ? 'false' : 'true');
            }

            function renderPicker() {
                if (!pickerList || !activePicker) return;
                const query = String(pickerSearch?.value || '').trim().toLowerCase();
                const filtered = activePicker.items.filter((item) => !query || `${item.label} ${item.meta || ''}`.toLowerCase().includes(query)).slice(0, 80);
                pickerList.innerHTML = filtered.length ? filtered.map((item) => `
                    <button type="button" class="mws-picker-option ${String(item.value) === String(activePicker.value) ? 'is-active' : ''}" data-mws-picker-value="${esc(item.value)}">
                        <span class="min-w-0">
                            <strong class="block truncate">${esc(item.label)}</strong>
                            ${item.meta ? `<small class="block truncate text-[10px] font-bold text-slate-500">${esc(item.meta)}</small>` : ''}
                        </span>
                        ${String(item.value) === String(activePicker.value) ? '<i data-lucide="check" class="h-4 w-4"></i>' : ''}
                    </button>
                `).join('') : '<div class="mws-empty">No option found.</div>';
                window.lucide?.createIcons();
            }

            function openPicker(config) {
                activePicker = config;
                if (pickerSearch) {
                    pickerSearch.value = '';
                    pickerSearch.placeholder = config.placeholder || 'Search...';
                }
                renderPicker();
                setPickerOpen(true);
                setTimeout(() => pickerSearch?.focus({ preventScroll: true }), 120);
            }

            function render(payload) {
                const displays = Array.isArray(payload.displays) ? payload.displays : [];
                const failed = displays.filter((item) => item.statusTone === 'danger').length;
                const past = displays.filter((item) => item.statusTone === 'warning' || item.hasPastIssue).length;
                const ok = Math.max(0, displays.length - failed - past);
                const statusTone = failed ? 'danger' : (past ? 'warn' : 'ok');
                const statusLabel = failed ? `${failed} Not OK` : (past ? `${past} Past` : 'Healthy');
                const canEdit = !!payload.permissions?.edit;
                const canDelete = !!payload.permissions?.delete;
                return `
                    <section class="mws-card mws-hero">
                        <div class="mws-main">
                            <span class="mws-icon"><i data-lucide="hard-drive" class="h-5 w-5"></i></span>
                            <span class="min-w-0">
                                <span class="mws-titlebar">
                                    <span class="mws-kicker">Workstation</span>
                                    ${(canEdit || canDelete) ? `
                                        <span class="mws-actions">
                                            ${canEdit ? `<button type="button" class="mws-icon-action" data-mws-edit aria-label="Edit workstation"><i data-lucide="pencil" class="h-4 w-4"></i></button>` : ''}
                                            ${canDelete ? `<button type="button" class="mws-icon-action danger" data-mws-delete aria-label="Delete workstation"><i data-lucide="trash-2" class="h-4 w-4"></i></button>` : ''}
                                        </span>
                                    ` : ''}
                                </span>
                                <strong class="mws-name">${esc(payload.name || '-')}</strong>
                                <span class="mws-scope">${esc([payload.facility?.name, payload.workgroup?.name].filter(Boolean).join(' | ') || '-')}</span>
                            </span>
                        </div>
                        <div class="mws-chips">
                            <span class="mws-chip ${statusTone}">${esc(statusLabel)}</span>
                            <span class="mws-chip">${esc(payload.lastConnected || 'No sync')}</span>
                            ${payload.clientVersion && payload.clientVersion !== '-' ? `<span class="mws-chip">${esc(payload.clientVersion)}</span>` : ''}
                        </div>
                    </section>
                    <section class="mws-card" data-client-information>
                        <h3 class="text-sm font-semibold text-slate-900">Client & sync</h3>
                        <dl class="mt-3 grid grid-cols-1 gap-3 text-sm">
                            ${[
                                ['Task mode', payload.clientInfo?.runMode],
                                ['Sync interval', payload.clientInfo?.intervalMinutes ? `${payload.clientInfo.intervalMinutes} min` : null],
                                ['Server last contact', [payload.clientInfo?.serverContact, payload.clientInfo?.contactAge].filter(Boolean).join(' · ')],
                                ['Client last sync', payload.clientInfo?.clientSync],
                            ].map(([label, value]) => `<div><dt class="text-xs text-slate-500">${esc(label)}</dt><dd class="mt-1 break-words font-medium text-slate-800">${esc(value || 'Not reported')}</dd></div>`).join('')}
                        </dl>
                        <p class="mt-3 text-xs text-slate-500">${esc(payload.clientInfo?.timezone || 'UTC')} · Client time is reported by the PC.</p><details class="client-capabilities"><summary>Task catalog · ${payload.clientInfo?.reportedTasks?.length || 0} reported</summary><ul class="client-task-catalog">${(payload.clientInfo?.reportedTasks || []).map(name => `<li>${esc(name)}</li>`).join('')}</ul></details>
                    </section>
                    <section class="mws-metrics">
                        <div class="mws-metric"><strong>${displays.length}</strong><span>Displays</span></div>
                        <div class="mws-metric"><strong>${ok}</strong><span>OK</span></div>
                        <div class="mws-metric"><strong>${failed}</strong><span>Not OK</span></div>
                    </section>
                    <div class="mws-section-head">
                        <h3>Displays</h3>
                        <span>${displays.length} shown</span>
                    </div>
                    <section class="mws-display-list">
                        ${displays.length ? displays.map((item) => `
                            <button type="button" class="mws-display-row" data-mws-display-id="${n(item.id)}">
                                <span class="mws-display-icon"><i data-lucide="monitor" class="h-4 w-4"></i></span>
                                <span class="min-w-0">
                                    <strong class="mws-display-name">${esc(item.name || '-')}</strong>
                                    <span class="mws-display-meta">${esc(item.attentionText || item.model || '-')}</span>
                                </span>
                                <span class="mws-pill ${item.statusTone === 'danger' ? 'failed' : (item.statusTone === 'warning' || item.hasPastIssue ? 'past' : 'ok')}">${item.statusTone === 'danger' ? 'Not OK' : (item.statusTone === 'warning' || item.hasPastIssue ? 'Past' : 'OK')}</span>
                            </button>
                        `).join('') : '<div class="mws-empty">No displays in this workstation.</div>'}
                    </section>
                `;
            }

            function renderEdit(payload) {
                const settings = payload.settings || {};
                const facilities = Array.isArray(settings.facilities) ? settings.facilities : [];
                const currentFacilityId = String(settings.facility_id || payload.facility?.id || '');
                const workgroupsByFacility = settings.workgroupsByFacility || {};
                const workgroups = Array.isArray(workgroupsByFacility[currentFacilityId]) ? workgroupsByFacility[currentFacilityId] : [];
                const currentWorkgroupId = String(settings.workgroup_id || payload.workgroup?.id || '');
                const currentFacility = facilities.find((item) => String(item.id) === currentFacilityId);
                const currentWorkgroup = workgroups.find((item) => String(item.id) === currentWorkgroupId);
                return `
                    <form class="mws-edit-form" id="mobileWorkstationGlobalEditForm">
                        <input type="hidden" name="id" value="${n(payload.id)}">
                        <label class="mws-field"><span>Workstation Name</span><input name="name" required maxlength="255" value="${esc(settings.name || payload.name || '')}"></label>
                        <label class="mws-field">
                            <span>Facility</span>
                            <button type="button" class="mws-picker-button" ${payload.permissions?.changeFacility ? 'data-mws-open-picker="facility"' : 'disabled data-fixed-facility aria-readonly="true"'}><span data-mws-facility-label>${esc(currentFacility?.name || payload.facility?.name || 'Facility')}</span>${payload.permissions?.changeFacility ? '<i data-lucide="chevron-down" class="h-4 w-4"></i>' : ''}</button>
                            <input type="hidden" name="facility_id" value="${esc(currentFacilityId)}">
                        </label>
                        <label class="mws-field">
                            <span>Workgroup</span>
                            <button type="button" class="mws-picker-button" data-mws-open-picker="workgroup"><span data-mws-workgroup-label>${esc(currentWorkgroup?.name || payload.workgroup?.name || 'Select workgroup')}</span><i data-lucide="chevron-down" class="h-4 w-4"></i></button>
                            <input type="hidden" name="workgroup_id" required value="${esc(currentWorkgroupId)}">
                        </label>
                        <div class="mws-edit-footer"><button type="button" class="mws-cancel" data-mws-cancel>Cancel</button><button type="submit" class="mws-submit">Save changes</button></div>
                    </form>
                `;
            }

            async function open(id, options = {}) {
                if (!id) return;
                afterChange = typeof options.afterChange === 'function' ? options.afterChange : null;
                body.innerHTML = '<div data-pl-skeleton="detail" role="status" aria-label="Loading workstation details…">Loading workstation details…</div>';
                setOpen(true);
                try {
                    const response = await fetch(`{{ url('api/workstation-modal') }}/${Number(id)}`, { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load workstation detail.');
                    currentPayload = payload;
                    if (options.mode === 'edit') {
                        modal.classList.add('is-editing');
                        title.textContent = `Edit ${payload.name || 'workstation'}`;
                        body.innerHTML = renderEdit(payload);
                    } else {
                        modal.classList.remove('is-editing');
                        title.textContent = payload.name || 'Workstation detail';
                        body.innerHTML = render(payload);
                    }
                } catch (error) {
                    currentPayload = null;
                    title.textContent = 'Workstation detail';
                    body.innerHTML = `<div class="mws-empty">${esc(error.message || 'Unable to load workstation detail.')}</div>`;
                } finally {
                    window.lucide?.createIcons();
                }
            }

            async function save(form) {
                if (!currentPayload?.id) return;
                const response = await fetch('{{ route('workstations.management') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: new FormData(form),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || Number(payload.success || 0) !== 1) throw new Error(payload.message || 'Failed to update workstation.');
                return payload;
            }

            async function remove() {
                if (!currentPayload?.id) return;
                const confirmed = await window.mobileConfirmDelete?.({
                    title: 'Delete workstation?',
                    message: `Delete "${currentPayload.name || 'this workstation'}"? Related displays will be marked deleted.`,
                    confirmLabel: 'Delete',
                });
                if (!confirmed) return;
                const formData = new FormData();
                formData.append('id', Number(currentPayload.id));
                const response = await fetch('{{ url('delete-workstation') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || Number(payload.success || 0) !== 1) throw new Error(payload.msg || payload.message || 'Failed to delete workstation.');
                window.notify?.('success', payload.msg || 'Workstation deleted successfully.');
                setOpen(false);
                afterChange?.();
            }

            document.querySelector('[data-close-global-workstation]')?.addEventListener('click', () => setOpen(false));
            modal?.addEventListener('click', (event) => { if (event.target === modal) setOpen(false); });
            body?.addEventListener('click', async (event) => {
                if (event.target.closest('[data-mws-edit]')) {
                    if (!currentPayload) return;
                    modal.classList.add('is-editing');
                    title.textContent = `Edit ${currentPayload.name || 'workstation'}`;
                    body.innerHTML = renderEdit(currentPayload);
                    window.lucide?.createIcons();
                    return;
                }
                if (event.target.closest('[data-mws-delete]')) {
                    try { await remove(); } catch (error) { window.notify?.('failed', error.message || 'Failed to delete workstation.'); }
                    return;
                }
                if (event.target.closest('[data-mws-cancel]')) {
                    if (!currentPayload) return;
                    modal.classList.remove('is-editing');
                    title.textContent = currentPayload.name || 'Workstation detail';
                    body.innerHTML = render(currentPayload);
                    window.lucide?.createIcons();
                    return;
                }
                const displayButton = event.target.closest('[data-mws-display-id]');
                if (displayButton) {
                    window.MobileDisplayModal?.open(Number(displayButton.dataset.mwsDisplayId || 0));
                    return;
                }
                const pickerButton = event.target.closest('[data-mws-open-picker]');
                if (pickerButton) {
                    const form = pickerButton.closest('#mobileWorkstationGlobalEditForm');
                    if (!form || !currentPayload) return;
                    const settings = currentPayload.settings || {};
                    const type = pickerButton.dataset.mwsOpenPicker;
                    if (type === 'facility') {
                        if (!currentPayload.permissions?.changeFacility) return;
                        const facilities = Array.isArray(settings.facilities) ? settings.facilities : [];
                        openPicker({
                            value: form.elements.facility_id?.value || '',
                            placeholder: 'Search facilities...',
                            items: facilities.map((item) => ({ value: String(item.id || ''), label: item.name || '-', meta: 'Facility' })),
                            onPick(item) {
                                if (form.elements.facility_id) form.elements.facility_id.value = item.value;
                                const facilityLabel = form.querySelector('[data-mws-facility-label]');
                                if (facilityLabel) facilityLabel.textContent = item.label;
                                const groups = settings.workgroupsByFacility?.[item.value] || [];
                                const first = groups[0] || null;
                                if (form.elements.workgroup_id) form.elements.workgroup_id.value = first ? String(first.id) : '';
                                const wgLabel = form.querySelector('[data-mws-workgroup-label]');
                                if (wgLabel) wgLabel.textContent = first ? first.name : 'Select workgroup';
                            },
                        });
                        return;
                    }
                    if (type === 'workgroup') {
                        const facilityId = form.elements.facility_id?.value || settings.facility_id || '';
                        const groups = settings.workgroupsByFacility?.[facilityId] || [];
                        openPicker({
                            value: form.elements.workgroup_id?.value || '',
                            placeholder: 'Search workgroups...',
                            items: groups.map((item) => ({ value: String(item.id || ''), label: item.name || '-', meta: 'Workgroup' })),
                            onPick(item) {
                                if (form.elements.workgroup_id) form.elements.workgroup_id.value = item.value;
                                const label = form.querySelector('[data-mws-workgroup-label]');
                                if (label) label.textContent = item.label;
                            },
                        });
                    }
                }
            });

            body?.addEventListener('submit', async (event) => {
                const form = event.target.closest('#mobileWorkstationGlobalEditForm');
                if (!form) return;
                event.preventDefault();
                try {
                    await save(form);
                    window.notify?.('success', 'Workstation updated successfully.');
                    await open(currentPayload.id, { afterChange });
                    afterChange?.();
                } catch (error) {
                    window.notify?.('failed', error.message || 'Failed to update workstation.');
                }
            });

            pickerSearch?.addEventListener('input', renderPicker);
            pickerList?.addEventListener('click', (event) => {
                const option = event.target.closest('[data-mws-picker-value]');
                if (!option || !activePicker) return;
                const item = activePicker.items.find((candidate) => String(candidate.value) === String(option.dataset.mwsPickerValue));
                if (!item) return;
                activePicker.onPick?.(item);
                setPickerOpen(false);
            });
            picker?.addEventListener('click', (event) => { if (event.target === picker) setPickerOpen(false); });

            window.MobileWorkstationModal = { open, close: () => setOpen(false) };
        })();
    </script>
@endonce
