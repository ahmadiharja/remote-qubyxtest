import '../../css/sync-information.css';

const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
const badge = state => `<span class="sync-state" data-tone="${escape(state?.tone || 'neutral')}">${escape(state?.label || 'Not reported')}</span>`;
const fact = (label, value, fallback = 'Not reported') => `<div><dt>${escape(label)}</dt><dd>${escape(value || fallback)}</dd></div>`;
let dialog, active, opener, controller, closeTimer, previousOverflow;

function mount() {
    if (dialog?.isConnected) return;
    dialog = document.createElement('dialog');
    dialog.id = 'task-information-drawer';
    dialog.className = 'sync-drawer';
    const lum = document.body.classList.contains('theme-lum');
    dialog.setAttribute('aria-labelledby', 'task-information-title');
    dialog.innerHTML = `<header><div><p class="sync-eyebrow">Task information</p><h2 id="task-information-title">Loading task…</h2><p data-task-subtitle></p></div><button type="button" data-task-close aria-label="Close task information">${lum ? '<img src="/images/modal-consistency/close.svg" alt="">' : '×'}</button></header><div class="sync-drawer-body" aria-live="polite"></div><footer><span data-task-timezone></span><button type="button" data-task-refresh>Refresh</button><button type="button" data-task-close>Close</button></footer>`;
    document.body.append(dialog);
    dialog.addEventListener('cancel', event => {event.preventDefault(); close();});
    dialog.addEventListener('click', event => {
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
    if (!silent) body.innerHTML = window.PerfectlumLoading?.markup('detail', 'Loading task and client information…') || '<p class="sync-message">Loading task and client information…</p>';
    try {
        const response = await fetch(`/api/task-information/${active.kind}/${active.id}`, {headers:{Accept:'application/json'},signal:request.signal});
        if (!response.ok) throw new Error(response.status === 404 ? 'This task is no longer available in your facility.' : 'Unable to load task information. Please try again.');
        const data = await response.json();
        dialog.dataset.livePending = (['pending','sent'].includes(data.states?.delivery?.key) || data.states?.current?.key === 'awaiting') ? '1' : '0';
        if (request.signal.aborted) return;
        if (!silent) window.RemoteRefresh?.wake();
        dialog.querySelector('h2').textContent = data.name || 'Task information';
        const subtitle = dialog.querySelector('[data-task-subtitle]');
        const displayLabel = [data.display, data.serial].filter(Boolean).join(' · ');
        if (document.body.classList.contains('theme-lum')) {
            subtitle.innerHTML = `<img src="/images/modal-consistency/task-display.svg" alt=""><span>${escape(displayLabel)}</span>`;
        } else subtitle.textContent = displayLabel;
        dialog.querySelector('[data-task-timezone]').textContent = data.states.timezone;
        const {delivery, execution, schedule} = data.states;
        const deliveryHelp = delivery.key === 'reported' ? 'The client has reported task data. Execution is shown separately.'
            : delivery.key === 'no_pending' ? 'No server changes are waiting to be sent. A separate task confirmation is not recorded.'
            : delivery.key === 'sent' ? 'The server sent this task. A matching response from the client has not arrived yet.'
            : delivery.key === 'pending' ? 'This change will be sent when the workstation next connects.'
            : 'No delivery confirmation is available for this client-managed task.';
        body.innerHTML = `<section class="sync-state-overview" aria-label="Current task status">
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
        <section class="sync-detail-section"><h3>Run evidence</h3>${data.history ? `<a class="sync-evidence-link" href="${escape(data.history.url)}">${document.body.classList.contains('theme-lum') ? `<span class="sync-evidence-copy"><strong>${escape(data.history.name)}</strong><span>${escape(data.history.at)}</span></span><span class="sync-evidence-action">View result <img src="/images/modal-consistency/task-arrow.svg" alt=""></span>` : `<strong>${escape(data.history.name)}</strong><span>${escape(data.history.at)} · View result →</span>`}</a>` : `<p class="sync-help">No linked result is recorded for this task.</p><a class="sync-text-link" href="${escape(data.historyUrl)}">View this display’s history →</a>`}</section>
        <section class="sync-detail-section"><h3>Location</h3><ol class="sync-location">${(data.location || []).map((name, index) => `<li><span>${['Facility','Workgroup','Workstation'][index]}</span><strong>${escape(name)}</strong></li>`).join('')}</ol><p class="sync-help">Created ${escape(data.createdAt || 'date not recorded')}</p></section>`;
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
