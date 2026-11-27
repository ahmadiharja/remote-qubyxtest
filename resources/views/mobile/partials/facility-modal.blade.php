@php
    $mobileFacilityTimezones = collect(\DateTimeZone::listIdentifiers())
        ->map(fn ($timezone) => ['value' => $timezone, 'label' => $timezone])
        ->values()
        ->all();
@endphp

@once
    <style>
        .mobile-facility-global-overlay {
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

        .mobile-facility-global-overlay.is-open {
            visibility: visible;
            opacity: 1;
            pointer-events: auto;
        }

        .mobile-facility-global-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            width: min(100vw, 440px);
            height: min(80dvh, 700px);
            max-height: 86dvh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border-radius: 1.05rem 1.05rem 0 0;
            background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
            box-shadow: 0 -22px 60px rgba(15,23,42,0.18);
            transform: translate3d(-50%, 105%, 0);
            transition: transform 360ms cubic-bezier(0.32,0.72,0,1);
        }

        .mobile-facility-global-overlay.is-open .mobile-facility-global-sheet {
            transform: translate3d(-50%, 0, 0);
        }

        .mfg-handle {
            width: 2.4rem;
            height: 0.24rem;
            margin: 0.62rem auto 0.36rem;
            border-radius: 999px;
            background: #cbd5e1;
            flex: 0 0 auto;
        }

        .mfg-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            border-bottom: 1px solid rgba(226,232,240,0.9);
            background: rgba(255,255,255,0.96);
            padding: 0.34rem 1rem 0.72rem;
            flex: 0 0 auto;
        }

        .mfg-title {
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mfg-close {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.55rem;
            height: 2.55rem;
            border: 1px solid rgba(203,213,225,0.8);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.94);
            color: #64748b;
            flex: 0 0 auto;
        }

        .mfg-body {
            flex: 1;
            overflow-y: auto;
            padding: 0.92rem 0.82rem calc(1rem + env(safe-area-inset-bottom));
            scrollbar-width: thin;
        }

        .mobile-facility-global-overlay.is-editing .mfg-body {
            padding-bottom: calc(5.4rem + env(safe-area-inset-bottom));
        }

        .mfg-stack {
            display: grid;
            gap: 0.62rem;
        }

        .mfg-card {
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.96);
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
            overflow: hidden;
        }

        .mfg-hero {
            padding: 0.92rem;
            background: linear-gradient(135deg, rgba(240,249,255,0.98), rgba(255,255,255,0.98));
        }

        .mfg-main {
            display: flex;
            gap: 0.76rem;
            min-width: 0;
        }

        .mfg-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.65rem;
            height: 2.65rem;
            border-radius: 0.74rem;
            background: rgba(14,165,233,0.1);
            color: #0284c7;
            flex: 0 0 auto;
        }

        .mfg-titlebar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            min-width: 0;
        }

        .mfg-kicker,
        .mfg-cell span,
        .mfg-field > span {
            display: block;
            margin: 0;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mfg-name {
            display: block;
            margin-top: 0.14rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mfg-meta {
            display: -webkit-box;
            margin-top: 0.2rem;
            overflow: hidden;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.35;
            color: #64748b;
        }

        .mfg-actions {
            display: inline-flex;
            align-items: center;
            gap: 0.36rem;
            flex: 0 0 auto;
        }

        .mfg-icon-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.8rem;
            height: 1.8rem;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #64748b;
        }

        .mfg-icon-action.danger {
            color: #e11d48;
        }

        .mfg-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .mfg-cell {
            min-height: 3.5rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.7rem 0.76rem;
        }

        .mfg-cell:nth-child(1),
        .mfg-cell:nth-child(2) {
            border-top: 0;
        }

        .mfg-cell:nth-child(even) {
            border-left: 1px solid rgba(226,232,240,0.92);
        }

        .mfg-cell strong {
            display: block;
            margin-top: 0.34rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mfg-workgroup-list {
            display: grid;
            gap: 0.42rem;
            padding: 0.72rem;
        }

        .mfg-workgroup-row {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
            border: 1px solid rgba(226,232,240,0.86);
            border-radius: 0.68rem;
            background: #fff;
            padding: 0.58rem 0.64rem;
            text-align: left;
        }

        .mfg-workgroup-row strong,
        .mfg-workgroup-row span {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mfg-workgroup-row strong {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mfg-workgroup-row span {
            margin-top: 0.16rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mfg-empty {
            border: 1px dashed rgba(148,163,184,0.36);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.72);
            padding: 0.86rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mfg-edit-form {
            display: grid;
            gap: 0.78rem;
        }

        .mfg-field {
            display: grid;
            gap: 0.42rem;
        }

        .mfg-field input,
        .mfg-field textarea,
        .mfg-picker-button {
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

        .mfg-field textarea {
            min-height: 4.8rem;
            resize: vertical;
        }

        .mfg-picker-button {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
            text-align: left;
        }

        .mfg-picker-button span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mfg-edit-footer {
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

        .mfg-cancel,
        .mfg-submit {
            min-height: 2.8rem;
            border: 0;
            border-radius: 0.78rem;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .mfg-cancel {
            background: rgba(248,250,252,0.96);
            color: #475569;
        }

        .mfg-submit {
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            color: #fff;
        }

        .mfg-picker-overlay {
            position: fixed;
            inset: 0;
            z-index: 10020;
            visibility: hidden;
            opacity: 0;
            pointer-events: none;
            background: rgba(15,23,42,0.26);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            transition: opacity 220ms ease, visibility 220ms ease;
        }

        .mfg-picker-overlay.is-open {
            visibility: visible;
            opacity: 1;
            pointer-events: auto;
        }

        .mfg-picker-sheet {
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

        .mfg-picker-overlay.is-open .mfg-picker-sheet {
            transform: translate3d(-50%, 0, 0);
        }

        .mfg-picker-head {
            padding: 0.76rem 0.92rem;
            border-bottom: 1px solid rgba(226,232,240,0.9);
        }

        .mfg-picker-search {
            width: 100%;
            height: 2.55rem;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 999px;
            padding: 0 0.9rem;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .mfg-picker-list {
            overflow-y: auto;
            padding: 0.62rem;
        }

        .mfg-picker-option {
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

        .mfg-picker-option + .mfg-picker-option {
            margin-top: 0.42rem;
        }

        .mfg-picker-option.is-active {
            border-color: rgba(14,165,233,0.45);
            background: rgba(224,242,254,0.72);
            color: #0284c7;
        }

        .mfg-skeleton {
            height: 5.5rem;
            border-radius: 0.82rem;
            background: linear-gradient(90deg, #f1f5f9, #fff, #f1f5f9);
            background-size: 200% 100%;
            animation: mfgPulse 1.15s ease-in-out infinite;
        }

        @keyframes mfgPulse {
            0% { background-position: 100% 0; }
            100% { background-position: -100% 0; }
        }
    </style>
@endonce

<div class="mobile-facility-global-overlay" id="mobileFacilityGlobalModal" aria-hidden="true">
    <section class="mobile-facility-global-sheet" role="dialog" aria-modal="true" aria-label="Facility detail">
        <span class="mfg-handle" aria-hidden="true"></span>
        <header class="mfg-head">
            <h2 class="mfg-title" data-mfg-title>Facility detail</h2>
            <button type="button" class="mfg-close" data-mfg-close aria-label="Close facility detail">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </header>
        <div class="mfg-body" data-mfg-body>
            <div class="mfg-stack">
                <div class="mfg-skeleton"></div>
                <div class="mfg-skeleton"></div>
            </div>
        </div>
    </section>
</div>

<div class="mfg-picker-overlay" id="mobileFacilityGlobalPicker" aria-hidden="true">
    <section class="mfg-picker-sheet" role="dialog" aria-modal="true" aria-label="Select timezone">
        <span class="mfg-handle" aria-hidden="true"></span>
        <header class="mfg-picker-head">
            <input type="search" class="mfg-picker-search" data-mfg-picker-search placeholder="Search timezone..." autocomplete="off">
        </header>
        <div class="mfg-picker-list" data-mfg-picker-list></div>
    </section>
</div>

<script>
    (() => {
        const modal = document.getElementById('mobileFacilityGlobalModal');
        const picker = document.getElementById('mobileFacilityGlobalPicker');
        if (!modal || modal.dataset.ready === '1') return;
        modal.dataset.ready = '1';

        const title = modal.querySelector('[data-mfg-title]');
        const body = modal.querySelector('[data-mfg-body]');
        const pickerSearch = picker?.querySelector('[data-mfg-picker-search]');
        const pickerList = picker?.querySelector('[data-mfg-picker-list]');
        const timezones = @json($mobileFacilityTimezones);
        let currentPayload = null;
        let afterChange = null;
        let activePickerForm = null;
        let previousOverflow = '';

        const esc = (value) => window.Perfectlum?.escapeHtml
            ? window.Perfectlum.escapeHtml(value ?? '')
            : String(value ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
        const n = (value) => Number(value || 0);

        function setOpen(open) {
            modal.classList.toggle('is-open', open);
            modal.setAttribute('aria-hidden', open ? 'false' : 'true');
            if (open) {
                previousOverflow = document.body.style.overflow || '';
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = previousOverflow;
                modal.classList.remove('is-editing');
            }
        }

        function setPickerOpen(open) {
            picker?.classList.toggle('is-open', open);
            picker?.setAttribute('aria-hidden', open ? 'false' : 'true');
        }

        function renderPicker() {
            if (!pickerList) return;
            const query = String(pickerSearch?.value || '').trim().toLowerCase();
            const current = activePickerForm?.elements.timezone?.value || '';
            const filtered = timezones.filter((item) => !query || String(item.label).toLowerCase().includes(query)).slice(0, 80);
            pickerList.innerHTML = filtered.length ? filtered.map((item) => `
                <button type="button" class="mfg-picker-option ${item.value === current ? 'is-active' : ''}" data-mfg-pick-timezone="${esc(item.value)}">
                    <span>${esc(item.label)}</span>
                    ${item.value === current ? '<i data-lucide="check" class="h-4 w-4"></i>' : ''}
                </button>
            `).join('') : '<div class="mfg-empty">No timezone found.</div>';
            window.lucide?.createIcons();
        }

        function renderDetail(payload) {
            const workgroups = Array.isArray(payload.workgroups) ? payload.workgroups : [];
            const canEdit = !!payload.permissions?.edit;
            const canDelete = !!payload.permissions?.delete;
            return `
                <div class="mfg-stack">
                    <section class="mfg-card mfg-hero">
                        <div class="mfg-main">
                            <span class="mfg-icon"><i data-lucide="building-2" class="h-5 w-5"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="mfg-titlebar">
                                    <span class="mfg-kicker">Facility</span>
                                    ${(canEdit || canDelete) ? `
                                        <span class="mfg-actions">
                                            ${canEdit ? `<button type="button" class="mfg-icon-action" data-mfg-edit aria-label="Edit facility"><i data-lucide="pencil" class="h-4 w-4"></i></button>` : ''}
                                            ${canDelete ? `<button type="button" class="mfg-icon-action danger" data-mfg-delete aria-label="Delete facility"><i data-lucide="trash-2" class="h-4 w-4"></i></button>` : ''}
                                        </span>
                                    ` : ''}
                                </span>
                                <strong class="mfg-name">${esc(payload.name || '-')}</strong>
                                <span class="mfg-meta">${esc(payload.location || payload.timezone || '-')}</span>
                            </span>
                        </div>
                    </section>
                    <section class="mfg-card mfg-grid">
                        <div class="mfg-cell"><span>Location</span><strong>${esc(payload.location || '-')}</strong></div>
                        <div class="mfg-cell"><span>Timezone</span><strong>${esc(payload.timezone || '-')}</strong></div>
                        <div class="mfg-cell"><span>Workgroups</span><strong>${n(payload.summary?.workgroupCount || workgroups.length)}</strong></div>
                        <div class="mfg-cell"><span>Permission</span><strong>${payload.permissions?.edit ? 'Editable' : 'Read only'}</strong></div>
                    </section>
                    <section class="mfg-card" style="padding:.82rem">
                        <p class="mfg-kicker">Description</p>
                        <p class="mfg-meta" style="-webkit-line-clamp:4">${esc(payload.description || 'No description provided.')}</p>
                    </section>
                    <section class="mfg-card">
                        <div style="padding:.76rem .82rem 0"><p class="mfg-kicker">Workgroups</p></div>
                        <div class="mfg-workgroup-list">
                            ${workgroups.length ? workgroups.map((item) => `
                                <button type="button" class="mfg-workgroup-row" data-mfg-workgroup="${n(item.id)}">
                                    <span class="min-w-0 flex-1">
                                        <strong>${esc(item.name || '-')}</strong>
                                        <span>${esc(item.address || '-')} ${item.phone && item.phone !== '-' ? ' | ' + esc(item.phone) : ''}</span>
                                    </span>
                                    <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-slate-400"></i>
                                </button>
                            `).join('') : '<div class="mfg-empty">No workgroups in this facility.</div>'}
                        </div>
                    </section>
                </div>
            `;
        }

        function renderEdit(payload) {
            return `
                <form class="mfg-edit-form" id="mobileFacilityGlobalEditForm">
                    <input type="hidden" name="id" value="${n(payload.id)}">
                    <label class="mfg-field"><span>Name</span><input name="name" required maxlength="100" value="${esc(payload.name || '')}"></label>
                    <label class="mfg-field">
                        <span>Timezone</span>
                        <input type="hidden" name="timezone" required maxlength="255" value="${esc(payload.timezone || '')}">
                        <button type="button" class="mfg-picker-button" data-mfg-open-timezone><span data-mfg-timezone-label>${esc(payload.timezone || 'Select timezone')}</span><i data-lucide="chevron-down" class="h-4 w-4"></i></button>
                    </label>
                    <label class="mfg-field"><span>Location</span><input name="location" maxlength="255" value="${esc(payload.location || '')}"></label>
                    <label class="mfg-field"><span>Description</span><textarea name="description" maxlength="255">${esc(payload.description || '')}</textarea></label>
                    <div class="mfg-edit-footer"><button type="button" class="mfg-cancel" data-mfg-cancel>Cancel</button><button type="submit" class="mfg-submit">Save changes</button></div>
                </form>
            `;
        }

        async function open(id, options = {}) {
            if (!id) return;
            afterChange = typeof options.afterChange === 'function' ? options.afterChange : null;
            title.textContent = options.name || 'Facility detail';
            body.innerHTML = '<div class="mfg-stack"><div class="mfg-skeleton"></div><div class="mfg-skeleton"></div></div>';
            setOpen(true);
            try {
                const response = await fetch(`{{ url('api/facility-modal') }}/${Number(id)}`, { headers: { 'Accept': 'application/json' } });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Unable to load facility detail.');
                currentPayload = payload;
                title.textContent = payload.name || 'Facility detail';
                if (options.mode === 'edit') {
                    modal.classList.add('is-editing');
                    title.textContent = `Edit ${payload.name || 'facility'}`;
                    body.innerHTML = renderEdit(payload);
                } else {
                    modal.classList.remove('is-editing');
                    body.innerHTML = renderDetail(payload);
                }
            } catch (error) {
                currentPayload = null;
                title.textContent = 'Facility detail';
                body.innerHTML = `<div class="mfg-empty">${esc(error.message || 'Unable to load facility detail.')}</div>`;
            } finally {
                window.lucide?.createIcons();
            }
        }

        async function save(form) {
            if (!currentPayload?.id) return;
            const response = await fetch(`{{ url('api/facility-modal') }}/${Number(currentPayload.id)}/save`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: new FormData(form),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload.success === false) throw new Error(payload.message || 'Failed to update facility.');
            return payload;
        }

        async function remove() {
            if (!currentPayload?.id) return;
            const confirmed = await window.mobileConfirmDelete?.({
                title: 'Delete facility?',
                message: `Delete "${currentPayload.name || 'this facility'}"? This cannot be undone.`,
                confirmLabel: 'Delete',
            });
            if (!confirmed) return;

            const formData = new FormData();
            formData.append('id', Number(currentPayload.id));
            const response = await fetch('{{ url('delete-facility') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData,
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || Number(payload.success || 0) !== 1) throw new Error(payload.msg || payload.message || 'Failed to delete facility.');
            window.notify?.('success', payload.msg || 'Facility deleted successfully.');
            setOpen(false);
            afterChange?.();
        }

        body?.addEventListener('click', async (event) => {
            if (event.target.closest('[data-mfg-edit]')) {
                if (!currentPayload) return;
                modal.classList.add('is-editing');
                title.textContent = `Edit ${currentPayload.name || 'facility'}`;
                body.innerHTML = renderEdit(currentPayload);
                window.lucide?.createIcons();
                return;
            }
            if (event.target.closest('[data-mfg-delete]')) {
                try { await remove(); } catch (error) { window.notify?.('failed', error.message || 'Failed to delete facility.'); }
                return;
            }
            if (event.target.closest('[data-mfg-cancel]')) {
                if (!currentPayload) return;
                modal.classList.remove('is-editing');
                title.textContent = currentPayload.name || 'Facility detail';
                body.innerHTML = renderDetail(currentPayload);
                window.lucide?.createIcons();
                return;
            }
            const timezoneButton = event.target.closest('[data-mfg-open-timezone]');
            if (timezoneButton) {
                activePickerForm = timezoneButton.closest('#mobileFacilityGlobalEditForm');
                if (pickerSearch) pickerSearch.value = '';
                renderPicker();
                setPickerOpen(true);
                setTimeout(() => pickerSearch?.focus({ preventScroll: true }), 120);
                return;
            }
            const workgroupButton = event.target.closest('[data-mfg-workgroup]');
            if (workgroupButton) {
                const workgroupId = Number(workgroupButton.dataset.mfgWorkgroup || 0);
                window.MobileWorkgroupModal?.open(workgroupId, {
                    afterChange: () => currentPayload?.id && open(currentPayload.id, { afterChange }),
                });
            }
        });

        body?.addEventListener('submit', async (event) => {
            const form = event.target.closest('#mobileFacilityGlobalEditForm');
            if (!form) return;
            event.preventDefault();
            try {
                await save(form);
                window.notify?.('success', 'Facility updated successfully.');
                await open(currentPayload.id, { afterChange });
                afterChange?.();
            } catch (error) {
                window.notify?.('failed', error.message || 'Failed to update facility.');
            }
        });

        pickerSearch?.addEventListener('input', renderPicker);
        pickerList?.addEventListener('click', (event) => {
            const option = event.target.closest('[data-mfg-pick-timezone]');
            if (!option || !activePickerForm) return;
            const value = option.dataset.mfgPickTimezone || '';
            if (activePickerForm.elements.timezone) activePickerForm.elements.timezone.value = value;
            const label = activePickerForm.querySelector('[data-mfg-timezone-label]');
            if (label) label.textContent = value || 'Select timezone';
            setPickerOpen(false);
        });

        picker?.addEventListener('click', (event) => { if (event.target === picker) setPickerOpen(false); });
        modal.querySelector('[data-mfg-close]')?.addEventListener('click', () => setOpen(false));
        modal.addEventListener('click', (event) => { if (event.target === modal) setOpen(false); });

        window.MobileFacilityModal = { open, close: () => setOpen(false) };
    })();
</script>
