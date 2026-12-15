@once
    <style>
        .mobile-display-global-overlay {
            position: fixed;
            inset: 0;
            z-index: 9990;
            visibility: hidden;
            opacity: 0;
            pointer-events: none;
            background: rgba(15,23,42,0.38);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: opacity 260ms ease, visibility 260ms ease;
        }

        .mobile-display-global-overlay.is-open {
            visibility: visible;
            opacity: 1;
            pointer-events: auto;
        }

        .mobile-display-global-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            width: min(100vw, 440px);
            height: min(86dvh, 760px);
            max-height: 88dvh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border-radius: 1.05rem 1.05rem 0 0;
            background: linear-gradient(180deg, #ffffff 0%, #f7fafc 100%);
            box-shadow: 0 -22px 60px rgba(15,23,42,0.2);
            transform: translate3d(-50%, 105%, 0);
            transition: transform 360ms cubic-bezier(0.32,0.72,0,1);
        }

        .mobile-display-global-overlay.is-open .mobile-display-global-sheet {
            transform: translate3d(-50%, 0, 0);
        }

        .mdg-handle {
            width: 2.4rem;
            height: 0.24rem;
            margin: 0.58rem auto 0.34rem;
            border-radius: 999px;
            background: #cbd5e1;
            flex: 0 0 auto;
        }

        .mdg-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
            min-height: 3.3rem;
            border-bottom: 1px solid rgba(203,213,225,0.82);
            background: rgba(255,255,255,0.96);
            padding: 0.34rem 1rem 0.68rem;
            flex: 0 0 auto;
        }

        .mdg-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #0369a1;
        }

        .mdg-title {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.045em;
            color: #111827;
        }

        .mdg-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 3.1rem;
            border-radius: 999px;
            background: rgba(241,245,249,0.92);
            padding: 0.36rem 0.64rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mdg-status.is-danger {
            background: rgba(225,29,72,0.08);
            color: #e11d48;
        }

        .mdg-status.is-ok {
            background: rgba(16,185,129,0.1);
            color: #047857;
        }

        .mdg-tabs {
            display: grid;
            grid-template-columns: repeat(3, minmax(0,1fr));
            border-bottom: 1px solid rgba(203,213,225,0.82);
            background: rgba(255,255,255,0.98);
            flex: 0 0 auto;
        }

        .mdg-tab {
            position: relative;
            min-height: 2.58rem;
            border: 0;
            background: transparent;
            color: #64748b;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mdg-tab.is-active {
            color: #0284c7;
        }

        .mdg-tab.is-active::after {
            content: '';
            position: absolute;
            left: 28%;
            right: 28%;
            bottom: 0;
            height: 2px;
            border-radius: 999px;
            background: #0284c7;
        }

        .mdg-body {
            flex: 1 1 auto;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 0.86rem 0.82rem calc(5.6rem + env(safe-area-inset-bottom));
            scrollbar-width: thin;
        }

        .mdg-panel-stack {
            display: grid;
            gap: 0.68rem;
        }

        .mdg-card {
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.96);
            box-shadow: 0 8px 18px rgba(15,23,42,0.03);
            overflow: hidden;
        }

        .mdg-hero {
            padding: 0.9rem;
            background: linear-gradient(135deg, rgba(240,249,255,0.96), rgba(255,255,255,0.98));
        }

        .mdg-hero-row {
            display: flex;
            align-items: center;
            gap: 0.72rem;
            min-width: 0;
        }

        .mdg-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.55rem;
            height: 2.55rem;
            border-radius: 0.72rem;
            background: rgba(14,165,233,0.1);
            color: #0284c7;
            flex: 0 0 auto;
        }

        .mdg-kicker,
        .mdg-spec-key,
        .mdg-section-label {
            margin: 0;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mdg-name {
            margin: 0.14rem 0 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.045em;
            color: #111827;
        }

        .mdg-sub {
            margin: 0.2rem 0 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mdg-badges,
        .mdg-path {
            display: flex;
            align-items: center;
            gap: 0.36rem;
            flex-wrap: wrap;
        }

        .mdg-badges {
            margin-top: 0.72rem;
        }

        .mdg-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.26rem;
            border-radius: 999px;
            padding: 0.32rem 0.54rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
            background: rgba(241,245,249,0.92);
        }

        .mdg-badge.ok { background: rgba(16,185,129,0.1); color: #047857; }
        .mdg-badge.blue { background: rgba(14,165,233,0.1); color: #0284c7; }
        .mdg-badge.warn { background: rgba(245,158,11,0.11); color: #c2410c; }
        .mdg-badge.danger { background: rgba(225,29,72,0.08); color: #e11d48; }

        .mdg-path {
            border-radius: 0.72rem;
            padding: 0.44rem;
        }

        .mdg-node {
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.42rem;
            background: #fff;
            padding: 0.24rem 0.48rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mdg-node.current {
            border-color: rgba(14,165,233,0.35);
            background: rgba(14,165,233,0.08);
            color: #0284c7;
        }

        .mdg-metrics {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 0.42rem;
        }

        .mdg-metric {
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.68rem;
            background: linear-gradient(180deg, #fff, #f8fafc);
            padding: 0.58rem 0.62rem;
        }

        .mdg-metric strong {
            display: block;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            line-height: 1;
            letter-spacing: -0.06em;
            color: #111827;
        }

        .mdg-metric span {
            display: block;
            margin-top: 0.44rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mdg-section-label {
            display: flex;
            align-items: center;
            gap: 0.32rem;
            margin: 0.7rem 0 0.38rem;
        }

        .mdg-spec-grid {
            display: block;
            overflow: hidden;
        }

        .mdg-spec-cell {
            display: grid;
            grid-template-columns: minmax(0,0.86fr) minmax(0,1.14fr);
            align-items: center;
            gap: 0.68rem;
            min-height: 2.42rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.48rem 0.62rem;
        }

        .mdg-spec-cell:first-child {
            border-top: 0;
        }

        .mdg-spec-val {
            overflow: hidden;
            text-align: right;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
        }

        .mdg-trend {
            padding: 0.82rem;
        }

        .mdg-trend-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.7rem;
        }

        .mdg-trend-title {
            margin: 0.22rem 0 0;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.03em;
            color: #111827;
        }

        .mdg-muted {
            margin: 0.2rem 0 0;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.45;
            color: #64748b;
        }

        .mdg-trend-bars {
            height: 9.4rem;
            display: flex;
            align-items: end;
            gap: 0.42rem;
            margin-top: 0.8rem;
            border-radius: 0.72rem;
            background: #f8fafc;
            padding: 0.86rem 0.72rem;
        }

        .mdg-trend-bar {
            flex: 1;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: end;
            overflow: hidden;
            border-radius: 0.3rem;
            background: rgba(226,232,240,0.85);
        }

        .mdg-trend-pass { background: #10b981; }
        .mdg-trend-fail { background: #f43f5e; }
        .mdg-trend-other { background: #f59e0b; }

        .mdg-trend-labels {
            display: grid;
            grid-template-columns: repeat(4, minmax(0,1fr));
            gap: 0.4rem;
            margin-top: 0.48rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #94a3b8;
            text-align: center;
        }

        .mdg-month-list,
        .mdg-list {
            display: grid;
            gap: 0.36rem;
        }

        .mdg-month-row,
        .mdg-list-row {
            display: flex;
            align-items: center;
            gap: 0.56rem;
            border: 1px solid rgba(226,232,240,0.92);
            border-radius: 0.58rem;
            background: #fff;
            padding: 0.52rem 0.6rem;
        }

        .mdg-month-label,
        .mdg-month-count {
            width: 3.1rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mdg-month-track {
            height: 0.44rem;
            flex: 1;
            display: flex;
            overflow: hidden;
            border-radius: 999px;
            background: #e2e8f0;
        }

        .mdg-runtime-hero {
            padding: 1rem;
            text-align: center;
        }

        .mdg-runtime-big {
            font-size: 32px;
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.08em;
            color: #0284c7;
        }

        .mdg-history-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0,1fr));
            gap: 0.34rem;
        }

        .mdg-history-summary .mdg-metric {
            padding: 0.52rem 0.4rem;
        }

        .mdg-history-summary .mdg-metric strong {
            font-size: var(--type-body);
        }

        .mdg-list-row {
            width: 100%;
            border: 1px solid rgba(203,213,225,0.74);
            text-align: left;
        }

        .mdg-list-row strong,
        .mdg-list-row span {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mdg-list-row strong {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mdg-list-row span {
            margin-top: 0.18rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mdg-footer {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 4;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
            border-top: 1px solid rgba(203,213,225,0.82);
            background: rgba(255,255,255,0.96);
            padding: 0.48rem 0.58rem calc(0.48rem + env(safe-area-inset-bottom));
            backdrop-filter: blur(18px);
        }

        .mdg-footer button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.36rem;
            min-height: 2.55rem;
            border: 0;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mdg-footer .secondary {
            background: transparent;
            color: #475569;
        }

        .mdg-footer .primary {
            border-radius: 0.68rem;
            background: #0284c7;
            color: #fff;
        }

        .mdg-empty {
            border: 1px dashed rgba(148,163,184,0.34);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.76);
            padding: 0.95rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mdg-skeleton {
            height: 5.6rem;
            border-radius: 0.82rem;
            background: linear-gradient(90deg, #f1f5f9, #fff, #f1f5f9);
            background-size: 200% 100%;
            animation: mdgPulse 1.15s ease-in-out infinite;
        }

        @keyframes mdgPulse {
            0% { background-position: 100% 0; }
            100% { background-position: -100% 0; }
        }
    </style>
@endonce

<div class="mobile-display-global-overlay" id="mobileDisplayGlobalModal" aria-hidden="true">
    <section class="mobile-display-global-sheet" role="dialog" aria-modal="true" aria-label="Display detail">
        <span class="mdg-handle" aria-hidden="true"></span>
        <header class="mdg-head">
            <button type="button" class="mdg-back" data-mdg-close aria-label="Back">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
            </button>
            <h2 class="mdg-title" data-mdg-title>Display detail</h2>
            <span class="mdg-status" data-mdg-status>...</span>
        </header>
        <nav class="mdg-tabs" aria-label="Display detail tabs">
            <button type="button" class="mdg-tab" data-mdg-tab="overview">Overview</button>
            <button type="button" class="mdg-tab" data-mdg-tab="calibration">Calibration</button>
            <button type="button" class="mdg-tab" data-mdg-tab="runtime">Runtime</button>
        </nav>
        <div class="mdg-body" data-mdg-body>
            <div class="mdg-panel-stack">
                <div class="mdg-skeleton"></div>
                <div class="mdg-skeleton"></div>
            </div>
        </div>
        <footer class="mdg-footer" data-mdg-footer>
            <button type="button" class="secondary" data-mdg-close><i data-lucide="arrow-left" class="h-4 w-4"></i><span>Back</span></button>
            <button type="button" class="primary" data-mdg-history><i data-lucide="history" class="h-4 w-4"></i><span>History</span></button>
        </footer>
    </section>
</div>

<script>
    (() => {
        const overlay = document.getElementById('mobileDisplayGlobalModal');
        if (!overlay || overlay.dataset.ready === '1') return;
        overlay.dataset.ready = '1';

        const title = overlay.querySelector('[data-mdg-title]');
        const status = overlay.querySelector('[data-mdg-status]');
        const body = overlay.querySelector('[data-mdg-body]');
        const tabs = Array.from(overlay.querySelectorAll('[data-mdg-tab]'));
        const footer = overlay.querySelector('[data-mdg-footer]');
        const footerPrimaryText = overlay.querySelector('[data-mdg-history] span');
        const cache = new Map();
        let activePayload = null;
        let activeTab = 'overview';
        let previousOverflow = '';

        const esc = (value) => window.Perfectlum?.escapeHtml
            ? window.Perfectlum.escapeHtml(value ?? '')
            : String(value ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));

        const fmtDate = (value) => {
            if (!value) return '';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return String(value);
            return date.toLocaleString('en-GB', {
                day: '2-digit',
                month: '2-digit',
                year: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false,
            }).replace(',', '');
        };

        const request = async (url) => {
            if (window.Perfectlum?.request) return window.Perfectlum.request(url);
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(payload.message || 'Unable to load display.');
            return payload;
        };

        const setOpen = (open) => {
            overlay.classList.toggle('is-open', open);
            overlay.setAttribute('aria-hidden', open ? 'false' : 'true');
            if (open) {
                previousOverflow = document.body.style.overflow || '';
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = previousOverflow;
            }
        };

        const setStatus = (payload, label = null) => {
            const text = label || (payload?.statusTone === 'success' ? 'OK' : 'Not OK');
            status.textContent = text;
            status.classList.toggle('is-ok', text === 'OK');
            status.classList.toggle('is-danger', text === 'Not OK');
        };

        const skeleton = () => `
            <div class="mdg-panel-stack">
                <div class="mdg-skeleton"></div>
                <div class="mdg-skeleton"></div>
                <div class="mdg-skeleton"></div>
            </div>
        `;

        const specGrid = (items) => `
            <section class="mdg-card mdg-spec-grid">
                ${items.map((item) => `
                    <div class="mdg-spec-cell">
                        <p class="mdg-spec-key">${esc(item.label)}</p>
                        <strong class="mdg-spec-val">${esc(item.value || '-')}</strong>
                    </div>
                `).join('')}
            </section>
        `;

        const metrics = (items) => `
            <section class="mdg-metrics">
                ${items.map((item) => `
                    <div class="mdg-metric">
                        <strong>${esc(item.value)}</strong>
                        <span>${esc(item.label)}</span>
                    </div>
                `).join('')}
            </section>
        `;

        const hero = (payload) => {
            const running = payload.runningHours || {};
            const hierarchy = payload.hierarchy || {};
            return `
                <section class="mdg-card mdg-hero">
                    <div class="mdg-hero-row">
                        <span class="mdg-icon"><i data-lucide="monitor" class="h-5 w-5"></i></span>
                        <div class="min-w-0">
                            <p class="mdg-kicker">Display settings</p>
                            <h3 class="mdg-name">${esc(payload.name || 'Display detail')}</h3>
                            <p class="mdg-sub">${esc(payload.serial || payload.model || '-')}</p>
                        </div>
                    </div>
                    <div class="mdg-badges">
                        <span class="mdg-badge ${payload.connectedTone === 'success' ? 'ok' : 'warn'}"><i data-lucide="circle" class="h-2.5 w-2.5"></i>${esc(payload.connectedLabel || 'Online')}</span>
                        <span class="mdg-badge blue"><i data-lucide="refresh-cw" class="h-3 w-3"></i>Synced</span>
                        <span class="mdg-badge warn"><i data-lucide="clock" class="h-3 w-3"></i>${esc(running.latestReported || '0 h')}</span>
                        <span class="mdg-badge ${payload.statusTone === 'success' ? 'ok' : 'danger'}">${esc(payload.statusTone === 'success' ? 'OK' : 'Not OK')}</span>
                    </div>
                </section>
                <section class="mdg-card mdg-path">
                    <span class="mdg-node">${esc(hierarchy.facility?.name || '-')}</span>
                    <span class="mdg-muted">›</span>
                    <span class="mdg-node">${esc(hierarchy.workgroup?.name || '-')}</span>
                    <span class="mdg-muted">›</span>
                    <span class="mdg-node">${esc(hierarchy.workstation?.name || '-')}</span>
                    <span class="mdg-muted">›</span>
                    <span class="mdg-node current">${esc(payload.model || payload.name || '-')}</span>
                </section>
            `;
        };

        const trend = (payload) => {
            const history = payload.history || {};
            const timeline = Array.isArray(history.timeline) ? history.timeline.slice(-4) : [];
            const maxTotal = Math.max(1, ...timeline.map((item) => Number(item.total || 0)));
            if (!timeline.length) {
                return `<section class="mdg-card mdg-trend"><p class="mdg-muted">No history data available yet.</p></section>`;
            }
            return `
                <section class="mdg-card mdg-trend">
                    <div class="mdg-trend-head">
                        <div>
                            <p class="mdg-kicker">Performance trend</p>
                            <h3 class="mdg-trend-title">${esc(history.timelineTitle || 'Recent calibration history')}</h3>
                            <p class="mdg-muted">Stacked bars show run volume by outcome.</p>
                        </div>
                        <span class="mdg-badge blue">${esc(history.bucket || 'month')}</span>
                    </div>
                    <div class="mdg-trend-bars">
                        ${timeline.map((bucket) => {
                            const total = Math.max(1, Number(bucket.total || 0));
                            const height = Math.max(18, Math.round((total / maxTotal) * 100));
                            const passPct = Math.round((Number(bucket.passed || 0) / total) * height);
                            const failPct = Math.round((Number(bucket.failed || 0) / total) * height);
                            const otherPct = Math.max(0, height - passPct - failPct);
                            return `
                                <div class="mdg-trend-bar">
                                    <span class="mdg-trend-fail" style="height:${failPct}%"></span>
                                    <span class="mdg-trend-other" style="height:${otherPct}%"></span>
                                    <span class="mdg-trend-pass" style="height:${passPct}%"></span>
                                </div>
                            `;
                        }).join('')}
                    </div>
                    <div class="mdg-trend-labels">
                        ${timeline.map((bucket) => `<span>${esc(bucket.label || '-')}</span>`).join('')}
                    </div>
                </section>
            `;
        };

        const renderInvestigation = (payload) => {
            const hierarchy = payload.hierarchy || {};
            const history = payload.history || {};
            const latestFailed = history.latestFailed || null;
            const latestEvaluation = history.latestEvaluation || null;
            const unresolved = Array.isArray(history.unresolved) ? history.unresolved : [];
            const liveErrors = Array.isArray(payload.liveErrors) ? payload.liveErrors : [];
            const matchingIssue = unresolved.find((item) => Number(item?.historyId || 0) === Number(latestFailed?.id || 0)) || unresolved[0] || null;
            const detailRows = Array.isArray(matchingIssue?.detailRows)
                ? matchingIssue.detailRows.map((entry) => ({
                    label: String(entry?.label || '').trim(),
                    value: String(entry?.value || '').trim() || '-',
                    status: String(entry?.status || 'Not OK').trim(),
                })).filter((entry) => entry.label)
                : [];
            const rows = detailRows.length
                ? detailRows
                : (liveErrors.length
                    ? liveErrors.map((message) => ({ label: message, value: 'Yes', status: 'Not OK' }))
                    : [{ label: payload.latestError || latestEvaluation?.highlights?.[0]?.name || 'No active issue detail was reported.', value: '-', status: 'Not OK' }]);
            const relatedName = latestFailed?.name || latestEvaluation?.name || 'No related failed report found';
            const relatedTime = latestFailed?.performedAt || latestEvaluation?.performedAt || '-';
            const relatedUrl = latestFailed?.url || latestEvaluation?.url || '';

            return `
                <section class="mdg-panel-stack">
                    <section class="mdg-card mdg-hero">
                        <p class="mdg-kicker">Investigation</p>
                        <h3 class="mdg-name">${esc(payload.name || 'Display detail')}</h3>
                        <p class="mdg-sub">${esc(payload.connectedLabel || 'Online')} · Last sync ${esc(fmtDate(payload.lastSync || '') || payload.lastSync || '-')}</p>
                    </section>
                    <section class="mdg-card mdg-trend">
                        <div class="mdg-trend-head">
                            <div>
                                <p class="mdg-kicker">Device health</p>
                                <h3 class="mdg-trend-title">${esc(payload.statusLabel || 'Live Device Alert')}</h3>
                            </div>
                            <span class="mdg-badge danger">Not OK</span>
                        </div>
                        ${metrics([
                            { label: 'Facility', value: hierarchy.facility?.name || '-' },
                            { label: 'Workgroup', value: hierarchy.workgroup?.name || '-' },
                            { label: 'Workstation', value: hierarchy.workstation?.name || '-' },
                            { label: 'Last sync', value: fmtDate(payload.lastSync || '') || payload.lastSync || '-' },
                        ])}
                    </section>
                    <section class="mdg-card mdg-trend">
                        <div class="mdg-trend-head">
                            <p class="mdg-kicker">Evidence · Reported reason</p>
                            <span class="mdg-badge blue">${rows.length} item${rows.length === 1 ? '' : 's'}</span>
                        </div>
                        <div class="mdg-list mt-3">
                            ${rows.slice(0, 8).map((entry) => `
                                <div class="mdg-list-row">
                                    <span class="min-w-0 flex-1">
                                        <strong>${esc(entry.label || '-')}</strong>
                                        <span>${esc(entry.value || '-')}</span>
                                    </span>
                                    <span class="mdg-badge danger">${esc(entry.status || 'Not OK')}</span>
                                </div>
                            `).join('')}
                        </div>
                    </section>
                    <section class="mdg-card mdg-trend">
                        <div class="mdg-trend-head">
                            <div class="min-w-0">
                                <p class="mdg-kicker">Latest related result</p>
                                <h3 class="mdg-trend-title">${esc(relatedName)}</h3>
                                <p class="mdg-muted">${esc(fmtDate(relatedTime) || relatedTime)}</p>
                            </div>
                            ${relatedUrl ? `<a class="mdg-badge blue" href="${esc(relatedUrl)}" target="_blank" rel="noopener">Open report</a>` : ''}
                        </div>
                    </section>
                </section>
            `;
        };

        const renderOverview = (payload) => {
            const history = payload.history || {};
            const settingsUrl = new URL(@js(route('displays.management')));
            settingsUrl.search = new URLSearchParams({ modal_type: 'display', modal_id: payload.id, modal_tab: 'settings', surface: 'desktop' });
            return `
                <section class="mdg-panel-stack">
                    ${hero(payload)}
                    ${metrics([
                        { label: 'Passed', value: String(history.passed ?? 0) },
                        { label: 'Failed', value: String(history.failed ?? 0) },
                        { label: 'Pass rate', value: `${history.passRate ?? 0}%` },
                        { label: 'Records', value: String(history.total ?? 0) },
                    ])}
                    <p class="mdg-section-label"><i data-lucide="cpu" class="h-3 w-3"></i>Technical Summary</p>
                    ${specGrid([
                        { label: 'Manufacturer', value: payload.manufacturer || '-' },
                        { label: 'Model', value: payload.model || '-' },
                        { label: 'Serial', value: payload.serial || '-' },
                        { label: 'Inventory', value: payload.inventoryNumber || '-' },
                        { label: 'Resolution', value: payload.resolution || '-' },
                        { label: 'Type', value: payload.typeOfDisplay || '-' },
                        { label: 'Technology', value: payload.displayTechnology || '-' },
                        { label: 'Screen size', value: payload.screenSize || '-' },
                    ])}
                    <p class="mdg-section-label"><i data-lucide="settings" class="h-3 w-3"></i>Display Options</p>
                    ${specGrid([
                        { label: 'Exclude', value: payload.exclude ? 'Yes' : 'No' },
                        { label: 'Graphicboard LUTs', value: payload.graphicboardOnly ? 'Enabled' : 'Disabled' },
                        { label: 'Internal Sensor', value: payload.internalSensor ? 'Enabled' : 'Disabled' },
                        { label: 'Current LUT', value: payload.currentLut || '-' },
                        { label: 'Backlight Stabilization', value: payload.backlightStabilization || '-' },
                        { label: 'Installation Date', value: payload.installationDate || '-' },
                    ])}
                    ${payload.exclude && payload.permissions?.edit ? `<a class="text-sm font-semibold text-sky-700 underline" href="${esc(settingsUrl.href)}">${esc(@js(__('Edit display settings')))}</a>` : ''}
                </section>
            `;
        };

        const renderCalibration = (payload) => {
            const history = payload.history || {};
            const rows = Array.isArray(history.timeline) ? history.timeline.slice(-8) : [];
            return `
                <section class="mdg-panel-stack">
                    ${trend(payload)}
                    ${metrics([
                        { label: 'Pass rate', value: `${history.passRate ?? 0}%` },
                        { label: 'Total', value: String(history.total ?? 0) },
                        { label: 'Passed', value: String(history.passed ?? 0) },
                        { label: 'Failed', value: String(history.failed ?? 0) },
                    ])}
                    <p class="mdg-section-label"><i data-lucide="bar-chart-3" class="h-3 w-3"></i>Monthly Breakdown</p>
                    <section class="mdg-month-list">
                        ${rows.length ? rows.map((row) => {
                            const total = Math.max(1, Number(row.total || 0));
                            const passPct = Math.round((Number(row.passed || 0) / total) * 100);
                            return `
                                <div class="mdg-month-row">
                                    <span class="mdg-month-label">${esc(row.label || '-')}</span>
                                    <span class="mdg-month-track">
                                        <span class="mdg-trend-pass" style="width:${passPct}%"></span>
                                        <span class="mdg-trend-fail" style="width:${100 - passPct}%"></span>
                                    </span>
                                    <span class="mdg-month-count">${Number(row.total || 0)}</span>
                                </div>
                            `;
                        }).join('') : `<div class="mdg-empty">No monthly calibration data available.</div>`}
                    </section>
                </section>
            `;
        };

        const renderRuntime = (payload) => {
            const running = payload.runningHours || {};
            return `
                <section class="mdg-panel-stack">
                    <section class="mdg-card mdg-runtime-hero">
                        <p class="mdg-kicker">Latest reported runtime</p>
                        <div class="mdg-runtime-big">${esc(String(running.latestReported || '0 h'))}</div>
                        <p class="mdg-muted">Latest synced device runtime.</p>
                    </section>
                    ${metrics([
                        { label: 'Peak', value: running.peakReported || '-' },
                        { label: 'Entries', value: String(running.recordCount ?? 0) },
                        { label: 'Last report', value: fmtDate(running.lastReportedAt || '') || running.lastReportedAt || '-' },
                        { label: 'Last sync', value: fmtDate(running.lastSyncUpdate || '') || running.lastSyncUpdate || '-' },
                    ])}
                    <p class="mdg-section-label"><i data-lucide="clock" class="h-3 w-3"></i>Sync Info</p>
                    ${specGrid([
                        { label: 'Tracking Window', value: running.trackingWindow || '-' },
                        { label: 'Purchase Date', value: payload.purchaseDate || '-' },
                        { label: 'Replacement', value: payload.expectedReplacementDate || '-' },
                        { label: 'Initial Value', value: payload.initialValue || '-' },
                        { label: 'Expected Value', value: payload.expectedValue || '-' },
                        { label: 'Annual Straight Line', value: payload.annualStraightLine || '-' },
                        { label: 'Monthly Straight Line', value: payload.monthlyStraightLine || '-' },
                        { label: 'Current Value', value: payload.currentValue || '-' },
                    ])}
                </section>
            `;
        };

        const renderHistory = (payload) => {
            const history = payload.history || {};
            const recent = Array.isArray(history.recent) ? history.recent : [];
            const unresolved = Array.isArray(history.unresolved) ? history.unresolved : [];
            return `
                <section class="mdg-panel-stack">
                    <section class="mdg-history-summary">
                        ${[
                            { label: 'Passed', value: String(history.passed ?? 0) },
                            { label: 'Failed', value: String(history.failed ?? 0) },
                            { label: 'Pass rate', value: `${history.passRate ?? 0}%` },
                            { label: 'Records', value: String(history.total ?? 0) },
                        ].map((item) => `
                            <div class="mdg-metric">
                                <strong>${esc(item.value)}</strong>
                                <span>${esc(item.label)}</span>
                            </div>
                        `).join('')}
                    </section>
                    <section class="mdg-card mdg-trend">
                        <p class="mdg-kicker">Recent results</p>
                        <div class="mdg-list mt-3">
                            ${recent.length ? recent.slice(0, 14).map((item) => `
                                <button type="button" class="mdg-list-row" ${item.url ? `onclick="window.open('${esc(item.url)}','_blank')"` : ''}>
                                    <span class="min-w-0 flex-1">
                                        <strong>${esc(item.name || '-')}</strong>
                                        <span>${esc(item.performedAt || '-')}</span>
                                    </span>
                                    <span class="mdg-badge ${item.resultTone === 'success' ? 'ok' : 'danger'}">${esc(item.resultLabel || '-')}</span>
                                </button>
                            `).join('') : `<div class="mdg-empty">No recent history is available.</div>`}
                        </div>
                    </section>
                    <section class="mdg-card mdg-trend">
                        <p class="mdg-kicker">Unresolved failed tasks</p>
                        <div class="mdg-list mt-3">
                            ${unresolved.length ? unresolved.slice(0, 8).map((item) => `
                                <button type="button" class="mdg-list-row" ${item.url ? `onclick="window.open('${esc(item.url)}','_blank')"` : ''}>
                                    <span class="min-w-0 flex-1">
                                        <strong>${esc(item.title || '-')}</strong>
                                        <span>${esc(item.performedAt || '-')}</span>
                                    </span>
                                    <span class="mdg-badge danger">Open</span>
                                </button>
                            `).join('') : `<div class="mdg-empty">No unresolved failed tasks for this display.</div>`}
                        </div>
                    </section>
                </section>
            `;
        };

        const render = (tab = activeTab) => {
            if (!activePayload) return;
            activeTab = tab;
            tabs.forEach((button) => button.classList.toggle('is-active', button.dataset.mdgTab === activeTab));
            footer.hidden = false;
            if (footerPrimaryText) footerPrimaryText.textContent = activeTab === 'history' ? 'Display' : 'History';
            if (activeTab === 'overview') body.innerHTML = renderOverview(activePayload);
            if (activeTab === 'calibration') body.innerHTML = renderCalibration(activePayload);
            if (activeTab === 'runtime') body.innerHTML = renderRuntime(activePayload);
            if (activeTab === 'history') body.innerHTML = renderHistory(activePayload);
            body.scrollTop = 0;
            if (window.lucide) window.lucide.createIcons();
        };

        const open = async (displayId, options = {}) => {
            const id = Number(displayId || 0);
            if (!id) return;
            setOpen(true);
            title.textContent = options.name || 'Display detail';
            status.textContent = '...';
            status.classList.remove('is-ok', 'is-danger');
            body.innerHTML = skeleton();
            footer.hidden = false;
            activeTab = options.tab || 'overview';

            try {
                const key = String(id);
                const payload = cache.has(key) ? cache.get(key) : await request(`/api/display-modal/${id}`);
                cache.set(key, payload || {});
                activePayload = payload || {};
                title.textContent = activePayload.name || options.name || 'Display detail';
                setStatus(activePayload, activeTab === 'history' ? 'History' : null);
                render(activeTab);
            } catch (error) {
                title.textContent = 'Display detail';
                status.textContent = 'Error';
                status.classList.remove('is-ok', 'is-danger');
                body.innerHTML = `<div class="mdg-empty">${esc(error.message || 'Unable to load display detail.')}</div>`;
            }
        };

        overlay.addEventListener('click', (event) => {
            if (event.target === overlay || event.target.closest('[data-mdg-close]')) {
                setOpen(false);
                return;
            }
            const tab = event.target.closest('[data-mdg-tab]');
            if (tab) {
                render(tab.dataset.mdgTab || 'overview');
                setStatus(activePayload, null);
            }
            if (event.target.closest('[data-mdg-history]')) {
                const next = activeTab === 'history' ? 'overview' : 'history';
                render(next);
                setStatus(activePayload, next === 'history' ? 'History' : null);
            }
        });

        window.addEventListener('mobile:open-display-detail', (event) => {
            open(event.detail?.id || event.detail?.displayId, event.detail || {});
        });

        window.MobileDisplayModal = {
            open,
            close: () => setOpen(false),
            history: (displayId) => open(displayId, { tab: 'history' }),
            clearCache: () => cache.clear(),
        };
    })();
</script>
