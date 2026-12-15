import '../../css/sync-information.css';
import '../../css/lum-task-information.css';

const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
const badge = state => `<span class="sync-state" data-tone="${escape(state?.tone || 'neutral')}">${escape(state?.label || 'Not reported')}</span>`;
const fact = (label, value, fallback = 'Not reported') => `<div><dt>${escape(label)}</dt><dd>${escape(value || fallback)}</dd></div>`;
let dialog, active, opener, controller, closeTimer, previousOverflow, rendered;

// The desktop workspace keeps execution and the linked measurement in the first view.
// All dates and status decisions come from TaskSyncPresentation, including legacy echoes.
function lumTaskBody(data, deliveryHelp) {
    const {states, history, source, location = []} = data;
    const {current, schedule, execution, activation, delivery} = states;
    const disabled = activation?.key === 'disabled';
    const next = disabled ? 'Disabled' : states.atStartup ? 'At client start-up' : states.nextRun;
    const nextLabel = current?.key === 'due' ? 'Due since' : current?.key === 'awaiting' ? 'Due at' : states.activationKnown ? 'Next run' : 'Client-reported next run';
    const noNext = schedule?.key === 'none' && states.lastRun ? 'No next run' : 'Not reported';
    const clientNote = states.clientDisplayEcho
        ? 'PerfectLum copied a different measurement while this schedule was disabled.'
        : 'The client timestamp is from a measurement before this task was created.';
    const reportInfo = data.kind === 'qa_task'
        ? 'The PC reports the QA result directly. It provides no report link.'
        : states.lastRun
            ? 'No verified report for this execution. Check the display history for other measurements.'
            : 'No execution recorded for this schedule.';
    const notes = [states.activationNote, states.executionNote].filter(Boolean);
    const displayLink = `<a data-task-display href="${escape(data.displayUrl)}">${escape([data.display, data.serial].filter(Boolean).join(' · ') || 'Display')}</a>`;
    const subtitle = dialog.querySelector('[data-task-subtitle]');
    subtitle.innerHTML = `<img src="/images/modal-consistency/task-display.svg" alt="">${displayLink}`;
    return `
        <dl class="lum-run" aria-label="Task status and execution">
            <div><dt>Current status</dt><dd>${badge(current || schedule)}</dd></div>
            ${fact('Last execution', states.lastRunExact || states.lastRun, 'Never reported')}
            <div><dt>Execution status</dt><dd>${badge(execution)}</dd></div>
            ${fact(nextLabel, next, noNext)}
        </dl>
        ${notes.map(note => `<p class="lum-note" role="note">${escape(note)}</p>`).join('')}
        ${states.clientLastExecution ? `<p class="lum-note" role="note"><strong>Client Last Execution · ${escape(states.clientLastExecution)}</strong> ${clientNote}</p>` : ''}
        <section class="lum-report">
            <div>
                <h3>${data.kind === 'qa_task' ? 'QA result' : 'Measurement result'} ${data.outcome ? badge(data.outcome) : ''}</h3>
                <p>${history ? escape([history.name, history.at].filter(Boolean).join(' · ')) : reportInfo}</p>
            </div>
            <div class="lum-task-links">
                <a data-task-history href="${escape(data.historyUrl)}">Display history</a>
                ${history ? `${history.pdf ? `<a data-task-pdf href="${escape(history.pdf)}" download>Download PDF</a>` : ''}
                    <a data-task-report href="${escape(history.url)}">View report <img alt="" src="/images/modal-consistency/task-arrow.svg"></a>` : ''}
            </div>
        </section>
        <div class="lum-task-panels">
            <section>
                <h3>Schedule</h3>
                <dl class="lum-task-facts">
                    ${fact('Frequency', data.scheduleName)}
                    ${fact('Activation', activation?.label)}
                    ${fact('Configured start', states.atStartup ? 'Not applicable' : data.startsAt)}
                    ${fact('Created', data.createdAt)}
                    ${fact('Source', source?.label)}
                    ${source?.name ? fact('Policy revision', `${source.name} · r${source.version}`) : ''}
                </dl>
                ${source?.note ? `<p class="lum-caption">${escape(source.note)}</p>` : ''}
                <a data-task-schedule href="${escape(source?.policyUrl || data.schedulerUrl)}">${source?.policyUrl ? 'View policy' : 'View in Scheduler'} →</a>
            </section>
            <section>
                <h3>Client communication ${badge(delivery)}</h3>
                <p class="lum-caption">${escape(deliveryHelp)}</p>
                <details class="lum-delivery">
                <summary>Delivery details</summary>
                <dl class="lum-task-facts">
                    ${fact('Last contact', data.lastContact)}
                    ${fact('Last sent', data.lastSent, 'No delivery record')}
                    ${fact('Matching response', data.lastReported, 'Not recorded')}
                    ${fact('Delivery attempts', data.attempts == null ? null : String(data.attempts))}
                </dl>
                </details>
            </section>
        </div>
        <dl class="lum-task-location" aria-label="Display location">
            ${fact('Facility', location[0])}${fact('Workgroup', location[1])}${fact('Workstation', location[2])}
        </dl>`;
}

function renderTaskBody(data, deliveryHelp) {
    if (dialog.id === 'task-information-dialog') return lumTaskBody(data, deliveryHelp);
    const {delivery, execution, schedule} = data.states;
    return `<section class="sync-state-overview" aria-label="Current task status">
            <div><span>Current status</span>${badge(data.states.current || schedule)}</div>
        </section>
        ${data.states.activationNote ? `<p class="sync-help" role="note">${escape(data.states.activationNote)}</p>` : ''}
        <section class="sync-detail-section"><h3>Schedule management</h3><dl class="sync-facts">${fact('Source', data.source?.label || 'Manual')}${data.source?.name ? fact('Policy revision', `${data.source.name} · r${data.source.version}`) : ''}</dl><p class="sync-help">${escape(data.source?.note || '')}</p><a class="sync-text-link" href="${escape(data.source?.policyUrl || data.schedulerUrl)}">${data.source?.key === 'policy' ? 'View policy →' : 'View in Scheduler →'}</a></section>
        <section class="sync-detail-section"><h3>Schedule & execution</h3><dl class="sync-facts">
            ${fact('Schedule type', data.scheduleName)}${fact('Enabled state', data.states.activation?.label)}
            ${fact('Configured start', data.states.atStartup ? 'Not applicable' : data.startsAt)}
            ${fact(data.states.current?.key === 'awaiting' ? 'Due at' : (data.states.activationKnown ? 'Next run' : 'Client-reported next run'), data.states.atStartup ? 'At client start-up' : data.states.nextRun, 'No next run reported')}
            ${fact(data.states.clientLastExecution ? 'Task execution' : 'Last execution', data.states.lastRunExact || data.states.lastRun, 'Never reported')}
            ${data.states.clientLastExecution ? fact('Client Last Execution', data.states.clientLastExecution) : ''}
            <div><dt>Last result</dt><dd>${badge(execution)}</dd></div>
        </dl><p class="sync-help">Next run uses the latest task state received by the server. The client does not report a reason for reminder changes.</p></section>
        ${data.states.clientDisplayEcho ? '<p class="sync-help" role="note">PerfectLum copied another measurement from this display while the schedule was disabled. Task execution shows only this task’s own run.</p>'
            : data.states.clientLastExecution ? '<p class="sync-help" role="note">PerfectLum reported a time before this task was created. It belongs to an earlier display measurement.</p>' : ''}
        ${data.states.executionNote ? `<p class="sync-help" role="note">${escape(data.states.executionNote)}</p>` : ''}
        <section class="sync-detail-section"><h3>Client communication</h3>
        <p class="sync-help">${badge(delivery)} ${escape(deliveryHelp)}</p><dl class="sync-facts">
            ${fact('Last workstation contact', data.lastContact)}${fact('Task last sent', data.lastSent, 'No delivery record')}
            ${fact('Last matching task response', data.lastReported, 'Not recorded')}${fact('Recorded delivery attempts', data.attempts === null ? null : String(data.attempts))}
        </dl></section>
        <section class="sync-detail-section"><h3>Run evidence</h3>${data.history ? `<a class="sync-evidence-link" href="${escape(data.history.url)}"><strong>${escape(data.history.name)}</strong><span>${escape(data.history.at)} · View result →</span></a>` : `<p class="sync-help">No linked result is recorded for this task.</p><a class="sync-text-link" href="${escape(data.historyUrl)}">View this display’s history →</a>`}</section>
        <section class="sync-detail-section"><h3>Location</h3><ol class="sync-location">${(data.location || []).map((name, index) => `<li><span>${['Facility','Workgroup','Workstation'][index]}</span><strong>${escape(name)}</strong></li>`).join('')}</ol><p class="sync-help">Created ${escape(data.createdAt || 'date not recorded')}</p></section>`;
}

function mount() {
    if (dialog?.isConnected) return;
    dialog = document.createElement('dialog');
    const lum = document.body.classList.contains('theme-lum');
    dialog.id = lum ? 'task-information-dialog' : 'task-information-drawer';
    dialog.className = 'sync-drawer';
    dialog.setAttribute('aria-labelledby', 'task-information-title');
    dialog.innerHTML = `<header><div><p class="sync-eyebrow">Task information</p><h2 id="task-information-title">Loading task…</h2><p data-task-subtitle></p></div><button type="button" data-task-close aria-label="Close task information">${lum ? '<img src="/images/modal-consistency/close.svg" alt="">' : '×'}</button></header><div class="sync-drawer-body" aria-live="polite"></div><footer><span data-task-timezone></span><button type="button" data-task-refresh>Refresh</button><button type="button" data-task-close>Close</button></footer>`;
    document.body.append(dialog);
    window.addEventListener('popstate', () => { if (dialog.open) close(); });
    dialog.addEventListener('cancel', event => {event.preventDefault(); close();});
    // A desktop SPA navigation replaces the page but leaves body-level dialogs mounted.
    dialog.addEventListener('click', event => {
        if (event.target.closest('a[href]:not([download])') && event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) close();
        if (event.target.closest('[data-task-close]')) close();
        if (event.target.closest('[data-task-refresh]') && active) load();
        if (event.target.closest('[data-task-retry]') && active) load();
        if (event.target === dialog) {
            const box = dialog.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) close();
        }
    });
}

function close() {
    controller?.abort();
    dialog?.classList.remove('is-open');
    clearTimeout(closeTimer);
    closeTimer = setTimeout(() => {
        dialog?.close();
        document.body.style.overflow = previousOverflow || '';
        const replacement = active && document.querySelector(`[data-task-information="${active.id}"][data-task-kind="${active.kind}"]`);
        const target = opener?.isConnected ? opener : replacement || (active && document.querySelector(`[data-task-information="${active.id}"]`));
        target?.focus();
    }, matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180);
}

async function load(options = {}) {
    const silent = Boolean(options.silent);
    if (silent && (!dialog?.open || dialog.querySelector('[data-task-refresh]')?.disabled)) return false;
    controller?.abort();
    const request = new AbortController();
    controller = request;
    const body = dialog.querySelector('.sync-drawer-body');
    const refresh = dialog.querySelector('[data-task-refresh]');
    refresh.disabled = true;
    body.setAttribute('aria-busy', 'true');
    if (!silent) rendered = null;
    if (!silent) body.innerHTML = window.PerfectlumLoading?.markup('detail', 'Loading task and client information…') || '<p class="sync-message">Loading task and client information…</p>';
    try {
        const response = await fetch(`/api/task-information/${active.kind}/${active.id}`, {headers:{Accept:'application/json'},signal:request.signal});
        if (!response.ok) throw new Error(response.status === 404 ? 'This task is no longer available in your facility.' : 'Unable to load task information. Please try again.');
        const data = await response.json();
        if (request.signal.aborted) return;
        const revision = JSON.stringify(data);
        if (silent && revision === rendered) return true;
        const expanded = silent && body.querySelector('.lum-delivery')?.open;
        const focused = ['data-task-display','data-task-report','data-task-pdf','data-task-history','data-task-schedule']
            .find(attr => document.activeElement?.hasAttribute(attr));
        dialog.dataset.livePending = (['pending','sent'].includes(data.states?.delivery?.key) || data.states?.current?.key === 'awaiting') ? '1' : '0';
        if (!silent) window.RemoteRefresh?.wake();
        dialog.querySelector('h2').textContent = data.name || 'Task information';
        const subtitle = dialog.querySelector('[data-task-subtitle]');
        const displayLabel = [data.display, data.serial].filter(Boolean).join(' · ');
        if (dialog.id !== 'task-information-dialog') subtitle.textContent = displayLabel;
        dialog.querySelector('[data-task-timezone]').textContent = data.states.timezone;
        const {delivery} = data.states;
        const deliveryHelp = delivery.key === 'reported' ? 'The client has reported task data. Execution is shown separately.'
            : delivery.key === 'no_pending' ? 'No server changes are waiting to be sent. A separate task confirmation is not recorded.'
            : delivery.key === 'sent' ? 'The server sent this task. A matching response from the client has not arrived yet.'
            : delivery.key === 'pending' ? 'This change will be sent when the workstation next connects.'
            : 'No delivery confirmation is available for this client-managed task.';
        body.innerHTML = renderTaskBody(data, deliveryHelp);
        if (expanded) body.querySelector('.lum-delivery')?.setAttribute('open', '');
        rendered = revision;
        if (focused) dialog.querySelector(`[${focused}]`)?.focus({preventScroll:true});
    } catch (error) {
        if (error.name === 'AbortError') return;
        if (silent) throw error;
        body.innerHTML = `<div class="sync-message" role="alert"><p>${escape(error.message)}</p><button type="button" data-task-retry>Try again</button></div>`;
    } finally {
        if (controller === request) { refresh.disabled = false; body.setAttribute('aria-busy','false'); }
    }
}

window.TaskInformation = {
    open(id, kind = 'task', trigger = document.activeElement) {
        if (!Number.isSafeInteger(Number(id)) || Number(id) < 1 || !['task','qa_task'].includes(kind)) return;
        mount(); clearTimeout(closeTimer);
        active = {id:Number(id),kind}; opener = trigger;
        dialog.querySelector('.sync-drawer-body').scrollTop = 0;
        dialog.dataset.livePending = '0';
        window.RemoteRefresh?.register('task-information', {root:()=>dialog?.open ? dialog : null, clock:true, pending:()=>dialog?.dataset.livePending==='1', refresh:()=>load({silent:true})});
        if (!dialog.open) { previousOverflow = document.body.style.overflow; dialog.showModal(); document.body.style.overflow = 'hidden'; }
        dialog.querySelector('h2').textContent = 'Task information';
        dialog.querySelector('[data-task-subtitle]').textContent = '';
        dialog.querySelector('[data-task-timezone]').textContent = '';
        requestAnimationFrame(() => dialog.classList.add('is-open'));
        dialog.querySelector('[data-task-close]').focus();
        load();
    },
    renderExecution(row) {
        const {lastRun, execution, outcome, report} = row.information || {};
        // Regulation QA may have a date only. Do not replace it with a synthetic midnight.
        const time = row.type === 'qa_task' ? lastRun : (row.lastExecutionAt || lastRun);
        const label = execution?.label || 'Not reported';
        return `<div class="lum-task-execution">
            ${lastRun ? `<span>${escape(time)}</span>` : ''}
            <span data-tone="${escape(execution?.tone || 'neutral')}">${escape(label)}</span>
            ${outcome ? `<div class="lum-measurement" aria-label="Measurement result">
                ${badge(outcome)}
                ${report ? `<a href="${escape(report.url)}">View report</a><a href="${escape(report.pdf)}" download>PDF</a>` : ''}
            </div>` : ''}
        </div>`;
    },
    renderStates(info) {
        if (!info) return '';
        const current = info.current || info.schedule;
        return `<div class="sync-row-states"><span title="${escape(info.activationNote || 'Current schedule')}">${badge(current)}</span></div>`;
    }
};

document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-task-information]');
    if (!trigger) return;
    event.preventDefault(); event.stopPropagation();
    window.TaskInformation.open(trigger.dataset.taskInformation, trigger.dataset.taskKind || 'task', trigger);
});
