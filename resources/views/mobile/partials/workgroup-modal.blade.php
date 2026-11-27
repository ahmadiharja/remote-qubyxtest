@once
        <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/js/intlTelInput.min.js"></script>
        <style>
            .mobile-workgroup-global-overlay {
                position: fixed;
                inset: 0;
                z-index: 9950;
                visibility: hidden;
                opacity: 0;
                background: rgba(15,23,42,0.38);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                pointer-events: none;
                transition: opacity 260ms ease, visibility 260ms ease;
            }

            .mobile-workgroup-global-overlay.is-open {
                visibility: visible;
                opacity: 1;
                pointer-events: auto;
            }

            .mobile-workgroup-global-sheet {
                position: fixed;
                left: 50%;
                bottom: 0;
                z-index: 9951;
                width: min(100vw, 440px);
                height: min(78dvh, 680px);
                max-height: 84dvh;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                border-radius: 1.05rem 1.05rem 0 0;
                background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
                box-shadow: 0 -22px 60px rgba(15,23,42,0.18);
                transform: translate3d(-50%, 105%, 0);
                transition: transform 360ms cubic-bezier(0.32, 0.72, 0, 1);
            }

            .mobile-workgroup-global-overlay.is-open .mobile-workgroup-global-sheet {
                transform: translate3d(-50%, 0, 0);
            }

            .mobile-workgroup-global-handle {
                width: 2.4rem;
                height: 0.24rem;
                margin: 0.64rem auto 0.48rem;
                border-radius: 999px;
                background: #cbd5e1;
            }

            .mobile-workgroup-global-head {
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

            .mobile-workgroup-global-title {
                margin: 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                font-size: var(--type-card);
                font-weight: var(--type-weight-strong);
                letter-spacing: -0.05em;
                color: #111827;
            }

            .mobile-workgroup-global-close {
                display: inline-flex;
                width: 2.65rem;
                height: 2.65rem;
                align-items: center;
                justify-content: center;
                border: 1px solid rgba(203,213,225,0.74);
                border-radius: 0.78rem;
                background: rgba(255,255,255,0.94);
                color: #475569;
                box-shadow: 0 8px 22px rgba(15,23,42,0.06);
            }

            .mobile-workgroup-global-body {
                display: grid;
                gap: 0.54rem;
                align-content: start;
                grid-auto-rows: max-content;
                min-height: 0;
                flex: 1;
                overflow-y: auto;
                overscroll-behavior: contain;
                padding: 0.86rem 1.1rem calc(1.2rem + env(safe-area-inset-bottom));
            }

            .mobile-workgroup-global-overlay.is-editing .mobile-workgroup-global-body {
                padding-bottom: calc(5.2rem + env(safe-area-inset-bottom));
            }

            .mwg-card {
                border: 1px solid rgba(203,213,225,0.78);
                border-radius: 0.78rem;
                background: rgba(255,255,255,0.96);
                padding: 0.72rem;
            }

            .mwg-hero {
                display: grid;
                gap: 0.58rem;
                padding: 0.86rem;
                background: radial-gradient(circle at 100% 0%, rgba(14,165,233,0.13), transparent 42%), linear-gradient(180deg, #ffffff, #f8fbff);
            }

            .mwg-main {
                display: grid;
                grid-template-columns: auto minmax(0,1fr);
                gap: 0.66rem;
                align-items: center;
            }

            .mwg-icon {
                display: inline-flex;
                width: 2.58rem;
                height: 2.58rem;
                align-items: center;
                justify-content: center;
                border-radius: 0.72rem;
                background: rgba(14,165,233,0.1);
                color: #0284c7;
            }

            .mwg-titlebar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.7rem;
            }

            .mwg-kicker {
                display: block;
                font-size: var(--type-caption);
                font-weight: var(--type-weight-medium);
                letter-spacing: .06em;
                text-transform: uppercase;
                color: #94a3b8;
            }

            .mwg-title {
                display: block;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                font-size: var(--type-section);
                font-weight: var(--type-weight-strong);
                letter-spacing: -0.045em;
                color: #111827;
            }

            .mwg-scope {
                display: -webkit-box;
                margin-top: 0.12rem;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: normal;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                line-clamp: 2;
                font-size: var(--type-caption);
                font-weight: var(--type-weight-medium);
                line-height: 1.32;
                color: #64748b;
            }

            .mwg-actions {
                display: inline-flex;
                flex: 0 0 auto;
                align-items: center;
                gap: 0.34rem;
                margin-left: auto;
            }

            .mwg-icon-action {
                display: inline-flex;
                width: 1.72rem;
                height: 1.72rem;
                align-items: center;
                justify-content: center;
                border: 0;
                border-radius: 999px;
                background: transparent;
                color: #64748b;
            }

            .mwg-icon-action.danger { color: #e11d48; }

            .mwg-chips {
                display: flex;
                flex-wrap: nowrap;
                align-items: center;
                gap: 0.36rem;
                overflow-x: auto;
                scrollbar-width: none;
            }

            .mwg-chip,
            .mwg-pill {
                display: inline-flex;
                flex: 0 0 auto;
                align-items: center;
                gap: 0.28rem;
                border-radius: 999px;
                background: rgba(2,132,199,0.08);
                padding: 0.28rem 0.52rem;
                font-size: var(--type-caption);
                font-weight: var(--type-weight-medium);
                color: #0284c7;
            }

            .mwg-chip.ok,
            .mwg-pill.ok { background: rgba(16,185,129,0.1); color: #059669; }
            .mwg-chip.warn,
            .mwg-pill.past { background: rgba(245,158,11,0.12); color: #b45309; }
            .mwg-chip.danger,
            .mwg-pill.failed { background: rgba(244,63,94,0.09); color: #e11d48; }

            .mwg-metrics {
                display: grid;
                grid-template-columns: repeat(4,minmax(0,1fr));
                gap: 1px;
                margin-top: 0.58rem;
                overflow: hidden;
                border: 1px solid rgba(226,232,240,0.95);
                border-radius: 0.78rem;
                background: rgba(226,232,240,0.95);
            }

            .mwg-metric {
                min-width: 0;
                background: rgba(255,255,255,0.96);
                padding: 0.58rem 0.42rem;
            }

            .mwg-metric strong {
                display: block;
                font-size: var(--type-section);
                font-weight: var(--type-weight-strong);
                letter-spacing: -0.05em;
                color: #111827;
            }

            .mwg-metric span {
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

            .mwg-section-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.7rem;
                margin: 0.72rem 0 0.42rem;
            }

            .mwg-section-head h3 {
                margin: 0;
                font-size: var(--type-small);
                font-weight: var(--type-weight-strong);
                letter-spacing: -0.03em;
                color: #111827;
            }

            .mwg-section-head span {
                font-size: var(--type-caption);
                font-weight: var(--type-weight-medium);
                color: #64748b;
            }

            .mwg-station-list {
                display: grid;
                gap: 0.4rem;
            }

            .mwg-station-row {
                display: grid;
                grid-template-columns: auto minmax(0,1fr) auto;
                gap: 0.58rem;
                align-items: center;
                min-height: 3.2rem;
                border: 1px solid rgba(226,232,240,0.86);
                border-radius: 0.72rem;
                background: rgba(255,255,255,0.94);
                padding: 0.46rem 0.58rem;
            }

            .mwg-station-icon {
                display: inline-flex;
                width: 2rem;
                height: 2rem;
                align-items: center;
                justify-content: center;
                border-radius: 0.6rem;
                background: rgba(14,165,233,0.08);
                color: #0284c7;
            }

            .mwg-station-name,
            .mwg-station-meta {
                display: block;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .mwg-station-name {
                font-size: var(--type-small);
                font-weight: var(--type-weight-strong);
                color: #111827;
            }

            .mwg-station-meta {
                margin-top: 0.08rem;
                font-size: var(--type-caption);
                font-weight: var(--type-weight-medium);
                color: #64748b;
            }

            .mwg-empty {
                border-radius: 0.78rem;
                border: 1px dashed rgba(148,163,184,0.28);
                background: rgba(255,255,255,0.78);
                padding: 0.9rem;
                text-align: center;
                color: #64748b;
                font-size: var(--type-caption);
                font-weight: var(--type-weight-medium);
            }

            .mwg-edit-form {
                display: grid;
                gap: 0.72rem;
                min-height: calc(78dvh - 7.6rem);
                grid-template-rows: repeat(4, max-content) 1fr;
                padding-bottom: 0;
            }

            .mwg-field {
                display: grid;
                gap: 0.36rem;
            }

            .mwg-field span {
                font-size: var(--type-caption);
                font-weight: var(--type-weight-medium);
                color: #64748b;
            }

            .mwg-field input,
            .mwg-picker-button {
                width: 100%;
                height: 2.72rem;
                border: 1px solid rgba(203,213,225,0.82);
                border-radius: 0.78rem;
                background: #fff;
                padding: 0 0.82rem;
                font-size: var(--type-small);
                font-weight: var(--type-weight-strong);
                color: #111827;
                outline: 0;
            }

            .mwg-picker-button {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.6rem;
            }

            .mwg-picker-button span {
                min-width: 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                color: #111827;
                font-size: var(--type-small);
                font-weight: var(--type-weight-strong);
                letter-spacing: -0.01em;
            }

            .mwg-phone {
                display: grid;
                grid-template-columns: 6.15rem minmax(0,1fr);
                overflow: hidden;
                height: 2.72rem;
                border: 1px solid rgba(203,213,225,0.82);
                border-radius: 0.78rem;
                background: #fff;
            }

            .mwg-phone input {
                height: 100%;
                border: 0;
                border-radius: 0;
                padding-left: 0.92rem;
            }

            .mwg-phone-code {
                height: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 0.35rem;
                border-right: 1px solid rgba(203,213,225,0.82);
                background: #f8fafc;
                padding: 0 0.5rem;
                color: #111827;
            }

            .mwg-phone-code span {
                font-size: var(--type-caption);
                font-weight: var(--type-weight-medium);
            }

            .mwg-edit-footer {
                position: fixed;
                left: 50%;
                bottom: 0;
                z-index: 5;
                width: min(100vw, 440px);
                transform: translateX(-50%);
                display: grid;
                grid-template-columns: minmax(0, 0.86fr) minmax(0, 1.14fr);
                gap: 0.58rem;
                border-top: 1px solid rgba(226,232,240,0.92);
                background: rgba(255,255,255,0.96);
                padding: 0.72rem 1rem calc(0.72rem + env(safe-area-inset-bottom));
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
            }

            .mwg-cancel,
            .mwg-submit {
                width: 100%;
                min-height: 2.82rem;
                border-radius: 0.78rem;
                font-size: var(--type-small);
                font-weight: var(--type-weight-strong);
            }

            .mwg-cancel {
                background: rgba(248,250,252,0.96);
                color: #475569;
            }

            .mwg-submit {
                background: linear-gradient(135deg, #0284c7, #0ea5e9);
                color: #fff;
            }

            .mwg-picker-overlay {
                position: fixed;
                inset: 0;
                z-index: 9960;
                visibility: hidden;
                opacity: 0;
                pointer-events: none;
                background: rgba(15,23,42,0.32);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
                transition: opacity 220ms ease, visibility 220ms ease;
            }

            .mwg-picker-overlay.is-open {
                visibility: visible;
                opacity: 1;
                pointer-events: auto;
            }

            .mwg-picker-sheet {
                position: fixed;
                left: 50%;
                bottom: 0;
                width: min(100vw, 440px);
                max-height: 64dvh;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                border-radius: 1.05rem 1.05rem 0 0;
                background: #fff;
                box-shadow: 0 -18px 46px rgba(15,23,42,0.18);
                transform: translate3d(-50%, 104%, 0);
                transition: transform 320ms cubic-bezier(0.32, 0.72, 0, 1);
            }

            .mwg-picker-overlay.is-open .mwg-picker-sheet {
                transform: translate3d(-50%, 0, 0);
            }

            .mwg-picker-head {
                display: grid;
                gap: 0.68rem;
                border-bottom: 1px solid rgba(226,232,240,0.88);
                padding: 0.64rem 1rem 0.82rem;
            }

            .mwg-picker-titlebar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.8rem;
            }

            .mwg-picker-titlebar strong {
                font-size: var(--type-section);
                font-weight: var(--type-weight-strong);
                letter-spacing: -0.04em;
                color: #111827;
            }

            .mwg-picker-close {
                display: inline-flex;
                width: 2.35rem;
                height: 2.35rem;
                align-items: center;
                justify-content: center;
                border: 1px solid rgba(203,213,225,0.76);
                border-radius: 0.74rem;
                background: #fff;
                color: #64748b;
            }

            .mwg-picker-search {
                width: 100%;
                height: 2.58rem;
                border: 1px solid rgba(203,213,225,0.82);
                border-radius: 0.82rem;
                background: #f8fafc;
                padding: 0 0.82rem;
                font-size: var(--type-small);
                font-weight: var(--type-weight-strong);
                color: #111827;
                outline: 0;
            }

            .mwg-picker-list {
                overflow-y: auto;
                overscroll-behavior: contain;
                padding: 0.48rem 0.82rem calc(0.92rem + env(safe-area-inset-bottom));
            }

            .mwg-picker-option {
                width: 100%;
                display: grid;
                grid-template-columns: minmax(0,1fr) auto;
                gap: 0.8rem;
                align-items: center;
                border: 0;
                border-radius: 0.78rem;
                background: transparent;
                padding: 0.68rem 0.7rem;
                text-align: left;
            }

            .mwg-picker-option.is-selected,
            .mwg-picker-option:active {
                background: rgba(14,165,233,0.1);
            }

            .mwg-picker-option strong,
            .mwg-picker-option span {
                display: block;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .mwg-picker-option strong {
                font-size: var(--type-small);
                font-weight: var(--type-weight-strong);
                color: #111827;
            }

            .mwg-picker-option span {
                margin-top: 0.12rem;
                font-size: var(--type-caption);
                font-weight: var(--type-weight-medium);
                color: #64748b;
            }

            .mwg-picker-check {
                color: #0284c7;
            }
        </style>

        <div class="mobile-workgroup-global-overlay" id="mobileWorkgroupGlobalModal" aria-hidden="true">
            <section class="mobile-workgroup-global-sheet" role="dialog" aria-modal="true" aria-labelledby="mobileWorkgroupGlobalTitle">
                <div class="mobile-workgroup-global-handle"></div>
                <header class="mobile-workgroup-global-head">
                    <h2 class="mobile-workgroup-global-title" id="mobileWorkgroupGlobalTitle">Workgroup detail</h2>
                    <button type="button" class="mobile-workgroup-global-close" data-close-global-workgroup aria-label="Close workgroup detail">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </header>
                <div class="mobile-workgroup-global-body" id="mobileWorkgroupGlobalBody"></div>
            </section>
        </div>

        <div class="mwg-picker-overlay" id="mobileWorkgroupGlobalPicker" aria-hidden="true">
            <section class="mwg-picker-sheet" role="dialog" aria-modal="true">
                <div class="mobile-workgroup-global-handle"></div>
                <header class="mwg-picker-head">
                    <span class="mwg-picker-titlebar">
                        <strong id="mobileWorkgroupGlobalPickerTitle">Select option</strong>
                        <button type="button" class="mwg-picker-close" data-close-mwg-picker aria-label="Close picker">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </span>
                    <input type="search" class="mwg-picker-search" id="mobileWorkgroupGlobalPickerSearch" placeholder="Search..." autocomplete="off" inputmode="search">
                </header>
                <div class="mwg-picker-list" id="mobileWorkgroupGlobalPickerList"></div>
            </section>
        </div>

        <script>
            (function () {
                const modal = document.getElementById('mobileWorkgroupGlobalModal');
                const title = document.getElementById('mobileWorkgroupGlobalTitle');
                const body = document.getElementById('mobileWorkgroupGlobalBody');
                const picker = document.getElementById('mobileWorkgroupGlobalPicker');
                const pickerTitle = document.getElementById('mobileWorkgroupGlobalPickerTitle');
                const pickerSearch = document.getElementById('mobileWorkgroupGlobalPickerSearch');
                const pickerList = document.getElementById('mobileWorkgroupGlobalPickerList');
                let currentPayload = null;
                let afterChange = null;
                let activePicker = null;

                const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
                const n = (value) => Number(value || 0);
                const fallbackCountryCodes = [
                    { iso: 'US', name: 'United States', code: '+1' },
                    { iso: 'CA', name: 'Canada', code: '+1' },
                    { iso: 'GB', name: 'United Kingdom', code: '+44' },
                    { iso: 'ID', name: 'Indonesia', code: '+62' },
                    { iso: 'NL', name: 'Netherlands', code: '+31' },
                    { iso: 'DE', name: 'Germany', code: '+49' },
                    { iso: 'FR', name: 'France', code: '+33' },
                    { iso: 'AU', name: 'Australia', code: '+61' },
                    { iso: 'SG', name: 'Singapore', code: '+65' },
                ];
                const countryCodes = (() => {
                    const pluginData = window.intlTelInputGlobals?.getCountryData?.() || window.intlTelInput?.getCountryData?.();
                    const displayNames = typeof Intl !== 'undefined' && Intl.DisplayNames
                        ? new Intl.DisplayNames(['en'], { type: 'region' })
                        : null;
                    if (Array.isArray(pluginData) && pluginData.length) {
                        return pluginData
                            .map((country) => ({
                                iso: String(country.iso2 || '').toUpperCase(),
                                name: displayNames?.of?.(String(country.iso2 || '').toUpperCase()) || country.name || String(country.iso2 || '').toUpperCase(),
                                code: `+${String(country.dialCode || '').replace(/\D+/g, '')}`,
                            }))
                            .filter((country) => country.iso && country.code !== '+')
                            .sort((a, b) => a.name.localeCompare(b.name));
                    }
                    return fallbackCountryCodes;
                })();

                function setOpen(open) {
                    if (!open) modal?.classList.remove('is-editing');
                    if (!open) closePicker();
                    modal?.classList.toggle('is-open', open);
                    modal?.setAttribute('aria-hidden', open ? 'false' : 'true');
                    document.documentElement.style.overflow = open ? 'hidden' : '';
                    document.body.style.overflow = open ? 'hidden' : '';
                }

                function setPickerOpen(open) {
                    picker?.classList.toggle('is-open', open);
                    picker?.setAttribute('aria-hidden', open ? 'false' : 'true');
                }

                function closePicker() {
                    activePicker = null;
                    setPickerOpen(false);
                    if (pickerSearch) pickerSearch.value = '';
                    if (pickerList) pickerList.innerHTML = '';
                }

                function renderPickerOptions() {
                    if (!activePicker || !pickerList) return;
                    const query = String(pickerSearch?.value || '').trim().toLowerCase();
                    const items = (activePicker.items || []).filter((item) => {
                        if (!query) return true;
                        return `${item.label || ''} ${item.meta || ''} ${item.value || ''}`.toLowerCase().includes(query);
                    });
                    pickerList.innerHTML = items.length ? items.map((item) => `
                        <button type="button" class="mwg-picker-option ${String(item.value) === String(activePicker.value) ? 'is-selected' : ''}" data-mwg-picker-value="${esc(item.value)}">
                            <span class="min-w-0">
                                <strong>${esc(item.label || '-')}</strong>
                                ${item.meta ? `<span>${esc(item.meta)}</span>` : ''}
                            </span>
                            ${String(item.value) === String(activePicker.value) ? '<i data-lucide="check" class="mwg-picker-check h-4 w-4"></i>' : ''}
                        </button>
                    `).join('') : '<div class="mwg-empty">No option found.</div>';
                    window.lucide?.createIcons();
                }

                function openPicker(config) {
                    activePicker = { items: [], value: '', ...config };
                    if (pickerTitle) pickerTitle.textContent = activePicker.title || 'Select option';
                    if (pickerSearch) {
                        pickerSearch.value = '';
                        pickerSearch.placeholder = activePicker.placeholder || 'Search...';
                    }
                    renderPickerOptions();
                    setPickerOpen(true);
                    setTimeout(() => pickerSearch?.focus({ preventScroll: true }), 120);
                }

                function parsePhone(rawValue) {
                    const rawPhone = String(rawValue || '').trim();
                    const phoneDigits = rawPhone.replace(/\D+/g, '');
                    let selectedCode = '+1';
                    let localPhone = phoneDigits;
                    countryCodes.forEach((country) => {
                        const digits = country.code.replace(/\D+/g, '');
                        if (rawPhone.startsWith(country.code)) {
                            selectedCode = country.code;
                            localPhone = rawPhone.slice(country.code.length).replace(/\D+/g, '').replace(/^0+/, '');
                        } else if (phoneDigits.startsWith(digits) && digits.length > selectedCode.replace(/\D+/g, '').length) {
                            selectedCode = country.code;
                            localPhone = phoneDigits.slice(digits.length).replace(/^0+/, '');
                        }
                    });
                    const selectedCountry = countryCodes.find((country) => country.code === selectedCode) || countryCodes[0];
                    return { selectedCode, selectedCountry, localPhone };
                }

                function renderDetail(payload) {
                    const summary = payload.summary || {};
                    const stations = Array.isArray(payload.workstations) ? payload.workstations : [];
                    const attention = n(summary.attentionCount);
                    const healthy = n(summary.healthyCount);
                    const statusTone = attention > 0 ? 'danger' : (healthy > 0 ? 'ok' : 'warn');
                    const statusLabel = attention > 0 ? `${attention} Not OK` : (healthy > 0 ? 'Healthy' : 'No displays');
                    const canEdit = !!payload.permissions?.edit;
                    const canDelete = !!payload.permissions?.delete;
                    return `
                        <section class="mwg-card mwg-hero">
                            <div class="mwg-main">
                                <span class="mwg-icon"><i data-lucide="network" class="h-5 w-5"></i></span>
                                <span class="min-w-0">
                                    <span class="mwg-titlebar">
                                        <span class="mwg-kicker">Workgroup</span>
                                        ${(canEdit || canDelete) ? `
                                            <span class="mwg-actions">
                                                ${canEdit ? `<button type="button" class="mwg-icon-action" data-mwg-edit aria-label="Edit workgroup"><i data-lucide="pencil" class="h-4 w-4"></i></button>` : ''}
                                                ${canDelete ? `<button type="button" class="mwg-icon-action danger" data-mwg-delete aria-label="Delete workgroup"><i data-lucide="trash-2" class="h-4 w-4"></i></button>` : ''}
                                            </span>
                                        ` : ''}
                                    </span>
                                    <strong class="mwg-title">${esc(payload.name || '-')}</strong>
                                    <span class="mwg-scope">${esc([payload.facility?.name, payload.address].filter((value) => value && value !== '-').join(' | ') || '-')}</span>
                                </span>
                            </div>
                            <div class="mwg-chips">
                                <span class="mwg-chip ${statusTone}">${esc(statusLabel)}</span>
                                <span class="mwg-chip"><i data-lucide="building-2" class="h-3 w-3"></i>${esc(payload.facility?.name || '-')}</span>
                                ${payload.phone && payload.phone !== '-' ? `<span class="mwg-chip"><i data-lucide="phone" class="h-3 w-3"></i>${esc(payload.phone)}</span>` : ''}
                            </div>
                        </section>
                        <section class="mwg-metrics">
                            <div class="mwg-metric"><strong>${n(summary.workstationCount)}</strong><span>Stations</span></div>
                            <div class="mwg-metric"><strong>${n(summary.displayCount)}</strong><span>Displays</span></div>
                            <div class="mwg-metric"><strong>${healthy}</strong><span>OK</span></div>
                            <div class="mwg-metric"><strong>${attention}</strong><span>Not OK</span></div>
                        </section>
                        <div class="mwg-section-head">
                            <h3>Workstations</h3>
                            <span>${stations.length} shown</span>
                        </div>
                        <section class="mwg-station-list">
                            ${stations.length ? stations.map((item) => `
                                <div class="mwg-station-row">
                                    <span class="mwg-station-icon"><i data-lucide="hard-drive" class="h-4 w-4"></i></span>
                                    <span class="min-w-0">
                                        <strong class="mwg-station-name">${esc(item.name || '-')}</strong>
                                        <span class="mwg-station-meta">${n(item.displayCount)} displays${item.lastConnected && item.lastConnected !== '-' ? ` | ${esc(item.lastConnected)}` : ''}</span>
                                    </span>
                                    <span class="mwg-pill ${n(item.currentIssueCount) ? 'failed' : (n(item.pastIssueCount) ? 'past' : 'ok')}">${n(item.currentIssueCount) ? n(item.currentIssueCount) + ' Not OK' : (n(item.pastIssueCount) ? n(item.pastIssueCount) + ' Past' : 'OK')}</span>
                                </div>
                            `).join('') : '<div class="mwg-empty">No workstations in this workgroup.</div>'}
                        </section>
                    `;
                }

                function renderEdit(payload) {
                    const settings = payload.settings || {};
                    const facilities = Array.isArray(settings.facilities) ? settings.facilities : [];
                    const phone = parsePhone(settings.phone || payload.phone || '');
                    const selectedFacilityId = String(settings.facility_id || payload.facility?.id || '');
                    const selectedFacility = facilities.find((facility) => String(facility.id) === selectedFacilityId);
                    return `
                        <form class="mwg-edit-form" id="mobileWorkgroupGlobalEditForm">
                            <label class="mwg-field"><span>Workgroup Name</span><input name="name" required maxlength="100" value="${esc(settings.name || payload.name || '')}"></label>
                            <label class="mwg-field"><span>Address</span><input name="address" maxlength="255" value="${esc(settings.address || payload.address || '')}"></label>
                            <label class="mwg-field"><span>Phone Number</span><span class="mwg-phone"><input type="hidden" name="phone_country_code" value="${esc(phone.selectedCode)}"><button type="button" class="mwg-phone-code" data-mwg-open-picker="country" aria-label="Select country code"><span data-mwg-country-label>${esc(phone.selectedCountry.iso)} ${esc(phone.selectedCode)}</span><i data-lucide="chevron-down" class="h-3 w-3"></i></button><input type="tel" name="phone_local" inputmode="tel" maxlength="20" placeholder="Phone number" value="${esc(phone.localPhone)}"></span></label>
                            <label class="mwg-field"><span>Facility</span><button type="button" class="mwg-picker-button text-left" ${payload.permissions?.changeFacility ? 'data-mwg-open-picker="facility"' : 'disabled data-fixed-facility aria-readonly="true"'}><span data-mwg-facility-label>${esc(selectedFacility?.name || payload.facility?.name || 'Facility')}</span>${payload.permissions?.changeFacility ? '<i data-lucide="chevron-down" class="h-4 w-4"></i>' : ''}</button><input type="hidden" name="facility_id" value="${esc(selectedFacilityId)}"></label>
                            <div class="mwg-edit-footer"><button type="button" class="mwg-cancel" data-mwg-cancel>Cancel</button><button type="submit" class="mwg-submit">Save changes</button></div>
                        </form>
                    `;
                }

                async function open(id, options = {}) {
                    if (!id) return;
                    afterChange = typeof options.afterChange === 'function' ? options.afterChange : null;
                    body.innerHTML = '<div data-pl-skeleton="detail" role="status" aria-label="Loading workgroup details…">Loading workgroup details…</div>';
                    setOpen(true);
                    try {
                        const response = await fetch(`{{ url('api/workgroup-modal') }}/${Number(id)}`, { headers: { 'Accept': 'application/json' } });
                        const payload = await response.json();
                        if (!response.ok) throw new Error(payload.message || 'Unable to load workgroup detail.');
                        currentPayload = payload;
                        title.textContent = payload.name || 'Workgroup detail';
                        if (options.mode === 'edit') {
                            modal.classList.add('is-editing');
                            title.textContent = `Edit ${payload.name || 'workgroup'}`;
                            body.innerHTML = renderEdit(payload);
                        } else {
                            modal.classList.remove('is-editing');
                            body.innerHTML = renderDetail(payload);
                        }
                    } catch (error) {
                        currentPayload = null;
                        title.textContent = 'Workgroup detail';
                        body.innerHTML = `<div class="mwg-empty">${esc(error.message || 'Unable to load workgroup detail.')}</div>`;
                    } finally {
                        window.lucide?.createIcons();
                    }
                }

                async function save(form) {
                    if (!currentPayload?.id) return;
                    const response = await fetch(`{{ url('api/workgroup-modal') }}/${Number(currentPayload.id)}/save`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: new FormData(form),
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || payload.success === false) throw new Error(payload.message || 'Failed to update workgroup.');
                    return payload;
                }

                async function remove() {
                    if (!currentPayload?.id) return;
                    const confirmed = await window.mobileConfirmDelete?.({
                        title: 'Delete workgroup?',
                        message: `Delete "${currentPayload.name || 'this workgroup'}"? This cannot be undone.`,
                        confirmLabel: 'Delete',
                    });
                    if (!confirmed) return;
                    const formData = new FormData();
                    formData.append('id', Number(currentPayload.id));
                    const response = await fetch('{{ url('delete-workgroup') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || Number(payload.success || 0) !== 1) throw new Error(payload.msg || payload.message || 'Failed to delete workgroup.');
                    window.notify?.('success', payload.msg || 'Workgroup deleted successfully.');
                    setOpen(false);
                    afterChange?.();
                }

                body?.addEventListener('click', async (event) => {
                    if (event.target.closest('[data-mwg-edit]')) {
                        if (!currentPayload) return;
                        modal.classList.add('is-editing');
                        title.textContent = `Edit ${currentPayload.name || 'workgroup'}`;
                        body.innerHTML = renderEdit(currentPayload);
                        window.lucide?.createIcons();
                        return;
                    }
                    const pickerButton = event.target.closest('[data-mwg-open-picker]');
                    if (pickerButton) {
                        const form = pickerButton.closest('#mobileWorkgroupGlobalEditForm');
                        if (!form) return;
                        const type = pickerButton.dataset.mwgOpenPicker;
                        if (type === 'country') {
                            const current = form.elements.phone_country_code?.value || '+1';
                            openPicker({
                                title: 'International number',
                                placeholder: 'Search country or code...',
                                value: current,
                                items: countryCodes.map((country) => ({
                                    value: country.code,
                                    label: `${country.iso} ${country.code}`,
                                    meta: country.name,
                                })),
                                onPick(item) {
                                    if (form.elements.phone_country_code) form.elements.phone_country_code.value = item.value;
                                    const label = form.querySelector('[data-mwg-country-label]');
                                    if (label) label.textContent = item.label;
                                },
                            });
                            return;
                        }
                        if (type === 'facility') {
                            if (!currentPayload?.permissions?.changeFacility) return;
                            const settings = currentPayload?.settings || {};
                            const options = Array.isArray(settings.facilities) ? settings.facilities : [];
                            const current = form.elements.facility_id?.value || '';
                            openPicker({
                                title: 'Select facility',
                                placeholder: 'Search facilities...',
                                value: current,
                                items: options.map((facility) => ({
                                    value: String(facility.id || ''),
                                    label: facility.name || '-',
                                    meta: facility.timezone || 'Facility',
                                })),
                                onPick(item) {
                                    if (form.elements.facility_id) form.elements.facility_id.value = item.value;
                                    const label = form.querySelector('[data-mwg-facility-label]');
                                    if (label) label.textContent = item.label;
                                },
                            });
                        }
                        return;
                    }
                    if (event.target.closest('[data-mwg-cancel]')) {
                        if (!currentPayload) return;
                        modal.classList.remove('is-editing');
                        title.textContent = currentPayload.name || 'Workgroup detail';
                        body.innerHTML = renderDetail(currentPayload);
                        window.lucide?.createIcons();
                        return;
                    }
                    if (event.target.closest('[data-mwg-delete]')) {
                        try { await remove(); } catch (error) { window.notify?.('failed', error.message || 'Failed to delete workgroup.'); }
                    }
                });

                body?.addEventListener('submit', async (event) => {
                    const form = event.target.closest('#mobileWorkgroupGlobalEditForm');
                    if (!form) return;
                    event.preventDefault();
                    try {
                        await save(form);
                        window.notify?.('success', 'Workgroup updated successfully.');
                        await open(currentPayload.id, { afterChange });
                        afterChange?.();
                    } catch (error) {
                        window.notify?.('failed', error.message || 'Failed to update workgroup.');
                    }
                });

                document.querySelector('[data-close-global-workgroup]')?.addEventListener('click', () => setOpen(false));
                modal?.addEventListener('click', (event) => { if (event.target === modal) setOpen(false); });
                document.querySelector('[data-close-mwg-picker]')?.addEventListener('click', closePicker);
                picker?.addEventListener('click', (event) => { if (event.target === picker) closePicker(); });
                pickerSearch?.addEventListener('input', renderPickerOptions);
                pickerList?.addEventListener('click', (event) => {
                    const option = event.target.closest('[data-mwg-picker-value]');
                    if (!option || !activePicker) return;
                    const item = activePicker.items.find((candidate) => String(candidate.value) === String(option.dataset.mwgPickerValue));
                    if (!item) return;
                    activePicker.onPick?.(item);
                    closePicker();
                });

                window.MobileWorkgroupModal = { open, close: () => setOpen(false) };
            })();
        </script>
@endonce
