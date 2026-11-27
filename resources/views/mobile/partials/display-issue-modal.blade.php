@once
    <style>
        .mobile-display-issue-overlay {
            position: fixed;
            inset: 0;
            z-index: 9970;
            visibility: hidden;
            opacity: 0;
            pointer-events: none;
            background: rgba(15,23,42,0.38);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: opacity 260ms ease, visibility 260ms ease;
        }

        .mobile-display-issue-overlay.is-open {
            visibility: visible;
            opacity: 1;
            pointer-events: auto;
        }

        .mobile-display-issue-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            width: min(100vw, 440px);
            max-height: 82dvh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border-radius: 1.05rem 1.05rem 0 0;
            background: linear-gradient(180deg, #fff, #f8fafc);
            box-shadow: 0 -22px 60px rgba(15,23,42,0.18);
            transform: translate3d(-50%, 105%, 0);
            transition: transform 360ms cubic-bezier(0.32,0.72,0,1);
        }

        .mobile-display-issue-overlay.is-open .mobile-display-issue-sheet {
            transform: translate3d(-50%, 0, 0);
        }

        .mdi-handle {
            width: 2.4rem;
            height: 0.24rem;
            margin: 0.64rem auto 0.48rem;
            border-radius: 999px;
            background: #cbd5e1;
        }

        .mdi-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            border-bottom: 1px solid rgba(226,232,240,0.9);
            background: rgba(255,255,255,0.96);
            padding: 0.16rem 1rem 0.68rem;
        }

        .mdi-title {
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mdi-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.2rem;
            border-radius: 999px;
            background: rgba(241,245,249,0.94);
            padding: 0.34rem 0.58rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mdi-close {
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

        .mdi-body {
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 0.82rem 1rem calc(1rem + env(safe-area-inset-bottom));
        }

        .mdi-empty {
            border-radius: 0.78rem;
            border: 1px dashed rgba(148,163,184,0.28);
            background: rgba(255,255,255,0.78);
            padding: 0.9rem;
            color: #64748b;
            text-align: center;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mdi-current-list,
        .mdi-past-list {
            display: grid;
            gap: 0.42rem;
            align-content: start;
            grid-auto-rows: max-content;
        }

        .mdi-current-card {
            overflow: hidden;
            align-self: start;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.74rem;
            background: rgba(255,255,255,0.98);
            box-shadow: 0 7px 16px rgba(15,23,42,0.035);
        }

        .mdi-current-card[open] {
            border-color: rgba(14,165,233,0.28);
            box-shadow: 0 0 0 3px rgba(14,165,233,0.06), 0 8px 20px rgba(15,23,42,0.04);
        }

        .mdi-current-summary {
            display: grid;
            grid-template-columns: auto minmax(0,1fr) auto;
            gap: 0.54rem;
            align-items: center;
            min-height: 2.75rem;
            padding: 0.52rem 0.62rem;
            list-style: none;
            cursor: pointer;
        }

        .mdi-current-summary::-webkit-details-marker { display: none; }

        .mdi-chevron {
            display: inline-flex;
            width: 1.35rem;
            height: 1.35rem;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            color: #94a3b8;
            transition: transform 180ms ease, background 180ms ease;
        }

        .mdi-current-card[open] .mdi-chevron {
            transform: rotate(180deg);
            background: rgba(14,165,233,0.08);
            color: #0284c7;
        }

        .mdi-title-text,
        .mdi-past-title,
        .mdi-issue-title {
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

        .mdi-serial {
            margin-left: 0.2rem;
            color: #94a3b8;
            font-weight: var(--type-weight-strong);
        }

        .mdi-context,
        .mdi-date,
        .mdi-meta {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mdi-side {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.22rem;
            min-width: 5.2rem;
        }

        .mdi-date {
            max-width: 5.4rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #8aa0bd;
        }

        .mdi-pill {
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

        .mdi-pill.failed,
        .mdi-status {
            background: rgba(244,63,94,0.09);
            color: #e11d48;
        }

        .mdi-pill.past {
            background: rgba(245,158,11,0.12);
            color: #b45309;
        }

        .mdi-current-body {
            display: grid;
            gap: 0.48rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.58rem 0.72rem 0.7rem;
            background: linear-gradient(180deg, rgba(248,250,252,0.72), rgba(255,255,255,0.98));
        }

        .mdi-scope {
            display: grid;
            grid-template-columns: repeat(3,minmax(0,1fr));
            gap: 0.5rem;
        }

        .mdi-kicker {
            display: block;
            margin-bottom: 0.18rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mdi-scope b {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
        }

        .mdi-detail-list {
            display: grid;
            gap: 1px;
            overflow: hidden;
            border: 1px solid rgba(226,232,240,0.9);
            border-radius: 0.58rem;
            background: rgba(226,232,240,0.9);
        }

        .mdi-detail {
            display: grid;
            grid-template-columns: minmax(0,1fr) auto auto;
            gap: 0.44rem;
            align-items: center;
            min-height: 2.2rem;
            background: rgba(248,250,252,0.96);
            padding: 0.36rem 0.48rem;
        }

        .mdi-detail span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mdi-value {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mdi-status {
            border-radius: 999px;
            padding: 0.22rem 0.44rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mdi-related,
        .mdi-past-main,
        .mdi-past-issue {
            display: grid;
            grid-template-columns: minmax(0,1fr) auto;
            gap: 0.62rem;
            align-items: center;
        }

        .mdi-button {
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

        .mdi-button.pdf {
            width: 2.25rem;
            padding: 0;
        }

        .mdi-past-card {
            display: grid;
            gap: 0.62rem;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.74rem;
            background: rgba(255,255,255,0.98);
            padding: 0.72rem;
            box-shadow: 0 7px 16px rgba(15,23,42,0.035);
        }
    </style>

    <div class="mobile-display-issue-overlay" id="mobileDisplayIssueModal" aria-hidden="true">
        <section class="mobile-display-issue-sheet" role="dialog" aria-modal="true" aria-labelledby="mobileDisplayIssueTitle">
            <div class="mdi-handle"></div>
            <header class="mdi-head">
                <h2 class="mdi-title" id="mobileDisplayIssueTitle">Displays</h2>
                <span class="mdi-count" id="mobileDisplayIssueCount">0</span>
                <button type="button" class="mdi-close" data-close-display-issue aria-label="Close display issue modal">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </header>
            <div class="mdi-body" id="mobileDisplayIssueBody"></div>
        </section>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('mobileDisplayIssueModal');
            const title = document.getElementById('mobileDisplayIssueTitle');
            const count = document.getElementById('mobileDisplayIssueCount');
            const body = document.getElementById('mobileDisplayIssueBody');
            const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
            const n = (value) => Number(value || 0);

            function setOpen(open) {
                if (modal && modal.parentElement !== document.body) document.body.appendChild(modal);
                modal?.classList.toggle('is-open', open);
                modal?.setAttribute('aria-hidden', open ? 'false' : 'true');
                document.documentElement.style.overflow = open ? 'hidden' : '';
                document.body.style.overflow = open ? 'hidden' : '';
            }

            function sortRows(rows) {
                return [...rows].sort((a, b) => String(b.updatedAt || b.latestFailedHistoryAt || '').localeCompare(String(a.updatedAt || a.latestFailedHistoryAt || '')));
            }

            function displayParts(item) {
                const label = String(item.displayName || item.name || '-');
                const match = label.match(/^(.*?)\s*\(([^()]*)\)\s*$/);
                return {
                    name: match ? match[1] : label,
                    serial: match ? match[2] : '',
                };
            }

            function detailsFor(item) {
                const issueItems = Array.isArray(item.attentionItems) ? item.attentionItems : [];
                const detailRows = issueItems.flatMap((issue) => {
                    const details = Array.isArray(issue.details) ? issue.details : [];
                    return details.map((detail) => ({ label: detail, value: '-', status: 'Not OK' }));
                }).filter((entry) => entry.label);
                const readableErrorRows = Array.isArray(item.errors)
                    ? item.errors.map((entry) => {
                        if (typeof entry === 'string') return entry;
                        return entry?.text || entry?.error || entry?.message || entry?.name || '';
                    }).map((entry) => String(entry || '').trim())
                        .filter((entry) => entry && !/^[0-9]+$/.test(entry))
                        .map((label) => ({ label, value: '-', status: 'Not OK' }))
                    : [];
                const fallbackRows = [item.latestFailedCheckText, item.attentionText]
                    .filter((value, pos, arr) => value && arr.indexOf(value) === pos)
                    .map((raw) => {
                        const text = String(raw || '').trim();
                        const parts = text.includes(':') ? text.split(':') : [];
                        return {
                            label: parts.length > 1 ? parts.shift().trim() : text,
                            value: parts.length ? parts.join(':').trim() : '-',
                            status: 'Not OK',
                        };
                    });
                const mergedRows = detailRows.concat(readableErrorRows).filter((entry, index, source) => {
                    const label = String(entry.label || '').trim();
                    return label && source.findIndex((candidate) => String(candidate.label || '').trim() === label) === index;
                });
                return mergedRows.length ? mergedRows : fallbackRows;
            }

            function renderPast(rows) {
                return `
                    <section class="mdi-past-list" aria-label="Past issue displays">
                        ${sortRows(rows).map((item) => {
                            const issues = Array.isArray(item.attentionItems) && item.attentionItems.length
                                ? item.attentionItems
                                : [{
                                    title: item.latestFailedHistoryName || item.pastIssueText || item.attentionText || 'Past issue on record',
                                    performedAt: item.latestFailedHistoryAt || item.updatedAt || '-',
                                    details: item.unresolvedHistoryNames || [],
                                }];
                            const primaryIssue = issues[0] || {};
                            const detailItems = issues.flatMap((issue) => Array.isArray(issue.details) ? issue.details : []).filter(Boolean);
                            const fallbackDetails = detailItems.length ? detailItems : [item.latestFailedCheckText || item.pastIssueText || item.attentionText || 'Unresolved issue'];
                            const historyId = n(primaryIssue.historyId || item.latestFailedHistoryId);
                            const displayId = n(item.id || item.displayId);
                            return `
                                <article class="mdi-past-card">
                                    <div class="mdi-past-main">
                                        <span class="min-w-0">
                                            <span class="mdi-kicker">Display</span>
                                            <button type="button" class="mdi-past-title" data-mdi-open-display="${displayId}">${esc(item.displayName || item.name || '-')}</button>
                                            <span class="mdi-meta">${esc([item.facName, item.wgName, item.wsName].filter(Boolean).join(' - ') || '-')}</span>
                                            <span class="mdi-meta">Last Sync: ${esc(item.updatedAt || '-')}</span>
                                        </span>
                                        <span class="mdi-pill past">Past</span>
                                    </div>
                                    <div class="mdi-past-issue">
                                        <span class="min-w-0">
                                            <span class="mdi-kicker">Past issue</span>
                                            <strong class="mdi-issue-title">${esc(primaryIssue.title || item.latestFailedHistoryName || 'Past issue')}</strong>
                                            <span class="mdi-date">${esc(primaryIssue.performedAt || item.latestFailedHistoryAt || '-')}</span>
                                        </span>
                                        ${historyId ? `<a class="mdi-button" href="/histories/${historyId}/preview" target="_blank" rel="noopener">Full Report</a>` : ''}
                                    </div>
                                    <div class="mdi-detail-list">
                                        <span class="mdi-kicker" style="padding:.44rem .5rem 0">Unresolved details</span>
                                        ${fallbackDetails.slice(0, 5).map((detail) => `
                                            <div class="mdi-detail">
                                                <span>${esc(detail || '-')}</span>
                                                <b class="mdi-status">Not OK</b>
                                            </div>
                                        `).join('')}
                                    </div>
                                </article>
                            `;
                        }).join('')}
                    </section>
                `;
            }

            function renderCurrent(rows) {
                return `
                    <section class="mdi-current-list" aria-label="Current Not OK displays">
                        ${sortRows(rows).map((item) => {
                            const parts = displayParts(item);
                            const issueItems = Array.isArray(item.attentionItems) ? item.attentionItems : [];
                            const latestIssue = issueItems.find((issue) => n(issue?.historyId)) || issueItems[0] || null;
                            const reportId = n(latestIssue?.historyId || item.latestFailedHistoryId);
                            const details = detailsFor(item);
                            const relatedName = item.latestFailedHistoryName || latestIssue?.title || item.attentionText || 'Latest failed result';
                            const relatedAt = item.latestFailedHistoryAt || latestIssue?.performedAt || item.updatedAt || '-';
                            const context = [item.facName, item.wgName, item.wsName].filter(Boolean).join(' - ') || '-';
                            const displayId = n(item.id || item.displayId);
                            return `
                                <details class="mdi-current-card">
                                    <summary class="mdi-current-summary">
                                        <span class="mdi-chevron"><i data-lucide="chevron-down" class="h-4 w-4"></i></span>
                                        <span class="min-w-0">
                                            <span class="mdi-title-text">${esc(parts.name)}${parts.serial ? `<span class="mdi-serial">${esc(parts.serial)}</span>` : ''}</span>
                                            <span class="mdi-context">${esc(context)}</span>
                                        </span>
                                        <span class="mdi-side">
                                            <span class="mdi-date">${esc(item.updatedAt || item.latestFailedHistoryAt || '-')}</span>
                                            <span class="mdi-pill failed">Not OK</span>
                                        </span>
                                    </summary>
                                    <div class="mdi-current-body">
                                        <div class="mdi-scope">
                                            <span><span class="mdi-kicker">Facility</span><b>${esc(item.facName || '-')}</b></span>
                                            <span><span class="mdi-kicker">Workgroup</span><b>${esc(item.wgName || '-')}</b></span>
                                            <span><span class="mdi-kicker">Workstation</span><b>${esc(item.wsName || '-')}</b></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="mdi-kicker">Evidence - Reported reason</span>
                                            <span class="mdi-pill">${details.length || 1} item${details.length === 1 ? '' : 's'}</span>
                                        </div>
                                        <div class="mdi-detail-list">
                                            ${(details.length ? details : [{ label: 'Display status requires review.', value: '-', status: 'Not OK' }]).slice(0, 6).map((detail) => `
                                                <div class="mdi-detail">
                                                    <span>${esc(detail.label || '-')}</span>
                                                    <b class="mdi-value">${esc(detail.value || '-')}</b>
                                                    <b class="mdi-status">${esc(detail.status || 'Not OK')}</b>
                                                </div>
                                            `).join('')}
                                        </div>
                                        <div class="mdi-related">
                                            <span class="min-w-0">
                                                <span class="mdi-kicker">Latest related result</span>
                                                <b class="mdi-title-text">${esc(relatedName)}</b>
                                                <span class="mdi-context">${esc(relatedAt)}</span>
                                            </span>
                                            <span class="flex shrink-0 items-center gap-2">
                                                ${reportId ? `<a class="mdi-button pdf" href="/histories/${reportId}/preview" target="_blank" rel="noopener" aria-label="Open PDF report"><i data-lucide="file-text" class="h-4 w-4"></i></a>` : ''}
                                                <button type="button" class="mdi-button" data-mdi-open-display="${displayId}">Open Display</button>
                                            </span>
                                        </div>
                                    </div>
                                </details>
                            `;
                        }).join('')}
                    </section>
                `;
            }

            async function open(options = {}) {
                const scope = String(options.scope || '').trim();
                const id = n(options.id);
                const mode = options.mode === 'past_issue' ? 'past_issue' : 'failed';
                const label = options.name || options.scopeName || 'Scope';
                if (!scope || !id) return;

                title.textContent = `${mode === 'past_issue' ? 'Past issue' : 'Not OK'} - ${label}`;
                count.textContent = options.count ? String(options.count) : '...';
                body.innerHTML = '<div data-pl-skeleton="list" role="status" aria-label="Preparing display data…">Preparing display data…</div>';
                setOpen(true);

                try {
                    const url = new URL('{{ url('api/displays') }}', window.location.origin);
                    const scopeParam = {
                        facility: 'facility_id',
                        workgroup: 'workgroup_id',
                        workstation: 'workstation_id',
                        display: 'display_ids',
                    }[scope] || `${scope}_id`;
                    url.searchParams.set(scopeParam, id);
                    url.searchParams.set('type', mode);
                    url.searchParams.set('sort', 'updated_at');
                    url.searchParams.set('order', 'desc');
                    url.searchParams.set('limit', Math.max(10, n(options.count) || 10));
                    url.searchParams.set('page', 1);
                    const response = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load displays.');
                    const rows = Array.isArray(payload.data) ? payload.data : [];
                    count.textContent = String(rows.length || n(options.count) || 0);
                    body.innerHTML = rows.length ? (mode === 'past_issue' ? renderPast(rows) : renderCurrent(rows)) : '<div class="mdi-empty">No displays found.</div>';
                } catch (error) {
                    count.textContent = '0';
                    body.innerHTML = `<div class="mdi-empty">${esc(error.message || 'Unable to load displays.')}</div>`;
                } finally {
                    window.lucide?.createIcons();
                }
            }

            body?.addEventListener('click', (event) => {
                const trigger = event.target.closest('[data-mdi-open-display]');
                if (!trigger) return;
                const id = n(trigger.dataset.mdiOpenDisplay);
                if (!id) return;
                if (window.MobileDisplayModal?.open) {
                    window.MobileDisplayModal.open(id);
                    return;
                }
                window.dispatchEvent(new CustomEvent('mobile:open-display-detail', { detail: { id } }));
            });
            document.querySelector('[data-close-display-issue]')?.addEventListener('click', () => setOpen(false));
            modal?.addEventListener('click', (event) => { if (event.target === modal) setOpen(false); });

            window.MobileDisplayIssueModal = { open, close: () => setOpen(false) };
        })();
    </script>
@endonce
