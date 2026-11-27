@pushOnce('head')
    <style>
        .mobile-task-card {
            display: grid;
            gap: 0.5rem;
            overflow: hidden;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.96);
            padding: 0.72rem 0.78rem;
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
            text-align: left;
        }

        .mobile-task-card:active {
            transform: scale(0.992);
        }

        .mobile-task-card.is-due {
            border-color: rgba(244,63,94,0.26);
            background:
                radial-gradient(circle at 100% 0%, rgba(244,63,94,0.045), transparent 38%),
                rgba(255,255,255,0.96);
        }

        .mobile-task-card-head,
        .mobile-task-card-foot {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.72rem;
            align-items: start;
            min-width: 0;
        }

        .mobile-task-title,
        .mobile-task-display,
        .mobile-task-scope,
        .mobile-task-meta {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-task-title {
            display: block;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.03em;
            color: #111827;
        }

        .mobile-task-display {
            display: block;
            margin-top: 0.18rem;
            border: 0;
            background: transparent;
            padding: 0;
            text-align: left;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-task-scope {
            display: flex;
            align-items: center;
            gap: 0.42rem;
            border-top: 1px solid rgba(203,213,225,0.82);
            padding-top: 0.42rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-task-scope-text {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-task-scope-dot {
            width: 0.34rem;
            height: 0.34rem;
            flex: 0 0 auto;
            border-radius: 999px;
            background: #94a3b8;
            opacity: 0.9;
        }

        .mobile-task-meta {
            display: block;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-task-date {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            max-width: 7.8rem;
            border-radius: 999px;
            background: rgba(14,165,233,0.08);
            padding: 0.32rem 0.58rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #0284c7;
            white-space: nowrap;
        }

        .mobile-task-date.danger {
            background: rgba(244,63,94,0.09);
            color: #e11d48;
        }

        .mobile-task-date.warning {
            background: rgba(245,158,11,0.12);
            color: #b45309;
        }

        .mobile-task-status-row {
            display: flex;
            gap: 0.36rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .mobile-task-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: rgba(241,245,249,0.92);
            padding: 0.28rem 0.5rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-task-pill.sky,
        .mobile-task-pill.success,
        .mobile-task-pill.emerald {
            background: rgba(14,165,233,0.09);
            color: #0284c7;
        }

        .mobile-task-pill.danger {
            background: rgba(244,63,94,0.09);
            color: #e11d48;
        }

        .mobile-task-pill.slate {
            background: rgba(100,116,139,0.09);
            color: #64748b;
        }
    </style>
@endPushOnce

@pushOnce('scripts')
    <script>
        window.MobileTaskCard = window.MobileTaskCard || (() => {
            const esc = (value) => window.Perfectlum?.escapeHtml
                ? window.Perfectlum.escapeHtml(value ?? '')
                : String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
            const n = (value) => Number(value || 0);
            const titleCase = (value) => String(value || '').toLowerCase().replace(/\b\w/g, (char) => char.toUpperCase());
            const formatDate = (value) => {
                const raw = String(value || '').trim();
                if (!raw || raw === '-') return '-';
                const match = raw.match(/^(\d{1,2})\s+([A-Za-z]{3})\s+(\d{4})(?:\s+(\d{2}:\d{2}))?/);
                if (!match) return raw;
                return `${match[1].padStart(2, '0')} ${titleCase(match[2])} ${match[3]}${match[4] ? ` ${match[4]}` : ''}`;
            };
            const pillTone = (value) => {
                const tone = String(value || '').toLowerCase();
                if (['danger', 'failed', 'fail', 'overdue'].includes(tone)) return 'danger';
                if (['success', 'emerald', 'sky'].includes(tone)) return 'sky';
                if (['slate', 'disabled', 'inactive'].includes(tone)) return 'slate';
                return 'sky';
            };

            const render = (item = {}, options = {}) => {
                const dueColor = String(item.dueColor || '').toLowerCase();
                const isDue = dueColor === 'danger';
                const scopeParts = Array.isArray(options.scopeParts)
                    ? options.scopeParts.filter(Boolean)
                    : [item.facName, item.wgName, item.wsName].filter(Boolean);
                const scope = options.scope || scopeParts.join('  •  ') || '-';
                const scopeHtml = scopeParts.length
                    ? scopeParts.map((part) => `<span class="mobile-task-scope-text">${esc(part)}</span>`).join('<span class="mobile-task-scope-dot"></span>')
                    : `<span class="mobile-task-scope-text">${esc(scope)}</span>`;
                const displayId = n(item.displayId);
                const displayAttr = options.displayAttr || 'data-open-task-display';
                const meta = item.lastExecutionAt && item.lastExecutionAt !== '-'
                    ? `Last : ${formatDate(item.lastExecutionAt)}`
                    : '';
                const statusLabel = item.information?.execution?.label || item.status || item.statusLabel || 'Not reported';
                const enabledLabel = item.enabledLabel || 'Enabled';
                const cardClass = ['mobile-task-card', isDue ? 'is-due' : '', options.className || ''].filter(Boolean).join(' ');

                return `
                    <article class="${esc(cardClass)}" data-task-card-id="${n(item.id)}">
                        <div class="mobile-task-card-head">
                            <span>
                                <button type="button" class="mobile-task-title sync-task-link" data-task-information="${n(item.id)}" data-task-kind="${item.type === 'qa_task' ? 'qa_task' : 'task'}">${esc(item.taskName || options.fallbackTitle || 'Scheduled task')}</button>
                                <button type="button" class="mobile-task-display" ${esc(displayAttr)}="${displayId}">${esc(item.displayName || '-')}</button>
                            </span>
                            <span class="mobile-task-date ${esc(dueColor)}">${esc(formatDate(item.dueAt))}</span>
                        </div>
                        <span class="mobile-task-scope">${scopeHtml}</span>${window.TaskInformation?.renderStates(item.information) || ''}
                        <div class="mobile-task-card-foot">
                            <span class="mobile-task-status-row">
                                <span class="mobile-task-pill">${esc(item.scheduleName || '-')}</span>
                                ${item.information ? '' : `<span class="mobile-task-pill ${pillTone(item.statusColor || item.statusTone)}">${esc(statusLabel)}</span>`}
                                <span class="mobile-task-pill ${pillTone(item.enabledColor)}">${esc(enabledLabel)}</span>
                            </span>
                            ${meta ? `<span class="mobile-task-meta">${esc(meta)}</span>` : '<span></span>'}
                        </div>
                    </article>
                `;
            };

            return { render, formatDate, pillTone };
        })();
    </script>
@endPushOnce
