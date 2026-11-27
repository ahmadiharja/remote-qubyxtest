@once
    <style>
        .mobile-entity-card {
            box-sizing: border-box;
            display: flex;
            align-items: flex-start;
            gap: 0.76rem;
            min-width: 0;
            max-width: 100%;
            overflow: hidden;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.96);
            padding: 0.78rem;
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
            text-align: left;
        }

        button.mobile-entity-card,
        article.mobile-entity-card {
            width: 100%;
        }

        .mobile-entity-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.45rem;
            height: 2.45rem;
            border-radius: 0.72rem;
            background: rgba(14,165,233,0.09);
            color: #0284c7;
            flex: 0 0 auto;
        }

        .mobile-entity-main {
            min-width: 0;
            flex: 1;
            overflow: hidden;
        }

        .mobile-entity-title,
        .mobile-entity-scope,
        .mobile-entity-meta {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-entity-title {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.025em;
            color: #111827;
        }

        .mobile-entity-scope {
            margin-top: 0.16rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-entity-meta {
            margin-top: 0.42rem;
            border-top: 1px solid rgba(203,213,225,0.82);
            padding-top: 0.42rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-entity-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
            min-width: 0;
            max-width: 100%;
            overflow: hidden;
            margin-top: 0.42rem;
            border-top: 1px solid rgba(203,213,225,0.82);
            padding-top: 0.42rem;
        }

        .mobile-entity-meta-row .mobile-entity-meta {
            min-width: 0;
            flex: 1 1 0;
            margin-top: 0;
            border-top: 0;
            padding-top: 0;
        }

        .mobile-entity-meta-row .mobile-entity-meta:last-child {
            flex: 0 1 46%;
            text-align: right;
        }

        .mobile-entity-badges {
            display: flex;
            align-items: center;
            gap: 0.36rem;
            flex-wrap: wrap;
            margin-top: 0.56rem;
        }

        .mobile-entity-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            background: rgba(241,245,249,0.92);
            padding: 0.28rem 0.5rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-entity-badge.ok {
            background: rgba(16,185,129,0.11);
            color: #047857;
        }

        .mobile-entity-badge.failed {
            background: rgba(225,29,72,0.08);
            color: #e11d48;
        }

        .mobile-entity-badge.past {
            background: rgba(245,158,11,0.12);
            color: #c2410c;
        }
    </style>
    <script>
        window.MobileEntityCard = window.MobileEntityCard || (() => {
            const esc = (value) => window.Perfectlum?.escapeHtml
                ? window.Perfectlum.escapeHtml(value ?? '')
                : String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));

            const toneClass = (tone) => {
                const value = String(tone || '').toLowerCase();
                if (['failed', 'danger', 'not_ok'].includes(value)) return 'failed';
                if (['past', 'warning', 'past_issue'].includes(value)) return 'past';
                if (['ok', 'success', 'healthy'].includes(value)) return 'ok';
                return '';
            };

            const attrs = (attributes = {}) => Object.entries(attributes)
                .filter(([, value]) => value !== undefined && value !== null && value !== false)
                .map(([key, value]) => `${esc(key)}="${esc(value === true ? '' : value)}"`)
                .join(' ');

            const badge = (item = {}) => {
                if (item.html) return item.html;
                const tag = item.tag || 'span';
                const typeAttr = tag === 'button' ? ' type="button"' : '';
                return `<${tag}${typeAttr} class="mobile-entity-badge ${toneClass(item.tone)} ${esc(item.class || '')}" ${attrs(item.attrs || {})}>${esc(item.label || '')}</${tag}>`;
            };

            const render = (config = {}) => {
                const tag = config.tag || 'article';
                const icon = config.icon || 'box';
                const className = ['mobile-entity-card', config.className || ''].filter(Boolean).join(' ');
                const metaRow = Array.isArray(config.metaRow) && config.metaRow.length
                    ? `<span class="mobile-entity-meta-row">${config.metaRow.map((item) => `<span class="mobile-entity-meta">${esc(item)}</span>`).join('')}</span>`
                    : (config.meta ? `<span class="mobile-entity-meta">${esc(config.meta)}</span>` : '');
                return `
                    <${tag} class="${esc(className)}" ${attrs(config.attrs || {})}>
                        <span class="mobile-entity-icon"><i data-lucide="${esc(icon)}" class="h-4 w-4"></i></span>
                        <span class="mobile-entity-main">
                            <strong class="mobile-entity-title">${esc(config.title || '-')}</strong>
                            ${config.scope ? `<span class="mobile-entity-scope">${esc(config.scope)}</span>` : ''}
                            ${metaRow}
                            <span class="mobile-entity-badges">
                                ${(config.badges || []).map(badge).join('') || badge({ label: config.statusLabel || 'OK', tone: config.statusTone || 'ok' })}
                            </span>
                        </span>
                    </${tag}>
                `;
            };

            return { render, badge };
        })();
    </script>
@endonce
