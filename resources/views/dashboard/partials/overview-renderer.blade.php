    // Overview shares the existing scoped APIs and modal actions. Only the page list presentation differs.
    function dashboardOverviewIdentity(item, compact = false) {
        const id = Number(item.displayId || item.id || 0);
        const label = [item.displayName || '-', item.serial].filter(Boolean).join(' · ');
        const name = String(item.displayName || "-").replace(/\s+\([^()]+\)$/, '').trim() || label;
        const display = `<button type="button" class="dashboard-feed-name" data-dashboard-entity="display" data-dashboard-entity-id="${id}" title="${dashboardEscapeHtml(label)}">${dashboardEscapeHtml(name)}</button>`;
        const location = (type, label, entityId, icon) => entityId
            ? `<button type="button" data-dashboard-entity="${type}" data-dashboard-entity-id="${Number(entityId)}" title="${dashboardEscapeHtml(label || '-')}">${icon}${dashboardEscapeHtml(label || '-')}</button>`
            : `<span title="${dashboardEscapeHtml(label || '-')}">${icon}${dashboardEscapeHtml(label || '-')}</span>`;
        const groupIcon = '<img src="{{ asset('images/dashboard/workgroup.svg') }}" alt="">';
        const stationIcon = '<span class="dashboard-feed-station-icon"><img src="{{ asset('images/dashboard/workstation-top.svg') }}" alt=""><img src="{{ asset('images/dashboard/workstation-bottom.svg') }}" alt=""></span>';
        return `<div class="dashboard-feed-identity"><img class="dashboard-feed-display-icon" src="{{ asset('images/dashboard/display.svg') }}" alt=""><div class="dashboard-feed-identity-copy">${display}${compact ? '' : `<div class="dashboard-feed-location" title="${dashboardEscapeHtml([item.facName,item.wgName,item.wsName].filter(Boolean).join(' / '))}">${location('workgroup', item.wgName, item.wgId, groupIcon)}${location('workstation', item.wsName, item.wsId, stationIcon)}</div>`}</div></div>`;
    }

    function dashboardOverviewList(kind, items) {
        if (!items.length) {
            const labels = {
                past: @json(__('No unresolved past issues')),
                activity: @json(__('No recent activity')),
                due: @json(__('No due tasks found')),
            };
            return `<div class="dashboard-feed-empty">${dashboardEscapeHtml(labels[kind])}</div>`;
        }
        return `<ul class="dashboard-feed-list">${items.map(item => {
            if (kind === 'activity') {
                const result = String(item.result || 'unknown');
                const icon = result === 'ok' ? 'result-pass.svg' : result === 'fail' ? 'result-failed.svg' : null;
                const resultLabel = {ok: dashboardGridText.pass, fail: dashboardGridText.fail, skipped: @json(__('Skipped')), cancelled: @json(__('Cancelled'))}[result] || @json(__('Not scored'));
                return `<li class="dashboard-feed-row dashboard-feed-activity" data-result="${dashboardEscapeHtml(result)}"><button type="button" class="dashboard-feed-report" data-dashboard-history-open="${Number(item.historyId || 0)}" data-dashboard-history-name="${dashboardEscapeHtml(item.name || '-')}" aria-label="${dashboardEscapeHtml(@json(__('Open report')) + ': ' + (item.name || '-') + ' · ' + resultLabel)}" title="${dashboardEscapeHtml(resultLabel)}">${icon ? `<img src="{{ asset('images/dashboard') }}/${icon}" alt="">` : `<span class="dashboard-feed-result-neutral">${dashboardEscapeHtml(resultLabel)}</span>`}<span><strong title="${dashboardEscapeHtml(item.name || '-')}">${dashboardEscapeHtml(dashboardActivityLabel(item.name))}</strong><time>${dashboardEscapeHtml(dashboardDisplayTimestamp(item.timeFormatted))}</time></span></button>${dashboardOverviewIdentity(item)}<button type="button" class="lum-report-open" data-dashboard-history-open="${Number(item.historyId || 0)}" data-dashboard-history-name="${dashboardEscapeHtml(item.name || '-')}">${dashboardEscapeHtml(@json(__('View report')))}</button></li>`;
            }
            if (kind === 'due') {
                const task = dashboardEscapeHtml(JSON.stringify(item));
                return `<li class="dashboard-feed-row dashboard-feed-due-row"><button type="button" class="dashboard-feed-task" data-dashboard-task-detail="${task}"><strong title="${dashboardEscapeHtml(item.taskName || '-')}">${dashboardEscapeHtml(item.taskName || '-')}</strong><time>${item.isPast ? @json(__('Due since')) + ' ' : ''}${dashboardEscapeHtml(dashboardDisplayTimestamp(item.dueAt))}</time></button>${dashboardOverviewIdentity(item)}<button type="button" class="dashboard-feed-due-status" data-dashboard-task-detail="${task}">${dashboardDueBadgeNative(item.dueColor || item.statusColor)}</button></li>`;
            }
            const summary = item.latestFailedHistoryName || item.attentionText || dashboardDisplayErrorText(item.errors);
            const action = dashboardRenderInvestigateAction(item, 'past');
            return `<li class="dashboard-feed-row dashboard-feed-past-row"><div class="dashboard-feed-past-identity"><img class="dashboard-feed-display-icon" src="{{ asset('images/dashboard/display.svg') }}" alt=""><div><button type="button" class="dashboard-feed-past-title" data-dashboard-investigate="${Number(item.id || 0)}" data-dashboard-investigate-name="${dashboardEscapeHtml(item.displayName || '-')}" data-dashboard-investigate-mode="past" title="${dashboardEscapeHtml(summary)}">${dashboardEscapeHtml(dashboardActivityLabel(summary))}</button><button type="button" class="dashboard-feed-name" data-dashboard-entity="display" data-dashboard-entity-id="${Number(item.id || 0)}">${dashboardEscapeHtml(String(item.displayName || '-').replace(/\s+\([^()]+\)$/, '').trim() || item.displayName || '-')}</button></div></div>${action}</li>`;
        }).join('')}</ul>`;
    }
