import '../../css/additional-calibration.css';

const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const monitorIcon = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M12 17v4m-4 0h8"/></svg>`;
let dialog, request, trigger, busy = false;

function close() {
    if (busy) return;
    dialog?.close();
    trigger?.focus?.();
}

function mount() {
    if (dialog?.isConnected) return;
    dialog = document.createElement('dialog');
    dialog.className = 'additional-calibration-dialog';
    dialog.setAttribute('aria-labelledby', 'additional-calibration-title');
    dialog.innerHTML = `
        <header class="calibration-pane-header">
            <span class="calibration-pane-icon">${monitorIcon}</span>
            <div><p>Additional calibration</p><h2 id="additional-calibration-title">Queue a calibration</h2></div>
            <button type="button" data-additional-close aria-label="Close calibration pane">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="m5 5 10 10M15 5 5 15"/></svg>
            </button>
        </header>
        <div class="additional-calibration-body">
            <section class="calibration-preview">
                <div><span class="calibration-timing">One-time request</span><h3>At the next PC sync</h3>
                <p>PerfectLum uses the current calibration targets for each selected display.</p></div>
                <img class="calibration-illustration" data-calibration-art alt="" decoding="async">
            </section>
            <section class="calibration-targets" aria-labelledby="calibration-targets-title">
                <div class="calibration-target-heading"><h3 id="calibration-targets-title">Selected displays</h3><span data-additional-count></span></div>
                <ul data-additional-displays></ul>
            </section>
            <p class="additional-calibration-help">Keep the sensor ready. Finish each calibration on the PC before starting another. Routine policy schedules stay in place.</p>
            <p data-additional-error role="alert" hidden></p>
        </div>
        <footer><button type="button" data-additional-cancel>Cancel</button><button type="button" data-additional-start>Queue calibration</button></footer>`;
    document.body.append(dialog);
    dialog.addEventListener('cancel', event => {event.preventDefault(); close();});
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) close();
    });
    dialog.querySelector('[data-additional-close]').addEventListener('click', close);
    dialog.querySelector('[data-additional-cancel]').addEventListener('click', close);
    dialog.querySelector('[data-additional-start]').addEventListener('click', submit);
}

async function submit() {
    if (busy || !request) return;
    busy = true;
    const start = dialog.querySelector('[data-additional-start]');
    const cancel = dialog.querySelector('[data-additional-cancel]');
    const closeButton = dialog.querySelector('[data-additional-close]');
    const error = dialog.querySelector('[data-additional-error]');
    start.disabled = cancel.disabled = closeButton.disabled = true; start.textContent = 'Queuing…'; error.hidden = true;
    try {
        const body = new FormData();body.append('_token', request.csrf);body.append('calibrate', '1');
        request.displays.forEach(id => body.append('displays[]', String(id)));
        const response = await fetch(request.url, {method:'POST', headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}, body});
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || 'Unable to queue calibration.');
        busy = false;close();
        window.notify?.('success', data.message || 'Calibration queued for the next client sync.');
        request.onQueued?.(data);
    } catch (failure) {
        error.textContent = failure.message || 'Unable to queue calibration. Please try again.';error.hidden = false;
    } finally {
        busy = false;start.disabled = cancel.disabled = closeButton.disabled = false;start.textContent = 'Queue calibration';
    }
}

window.AdditionalCalibration = {
    open(options) {
        if (busy || !Array.isArray(options?.displays) || !options.displays.length) return;
        mount();request = options;trigger = document.activeElement;
        dialog.querySelector('[data-additional-count]').textContent = options.displays.length;
        dialog.querySelector('[data-additional-displays]').innerHTML = options.displays.map((id, index) => `<li>${monitorIcon}<span>${escape(options.names?.[index] || `Display #${id}`)}</span></li>`).join('');
        dialog.querySelector('[data-additional-error]').hidden = true;
        dialog.querySelector('[data-calibration-art]').src = options.illustration;
        dialog.showModal();
        dialog.querySelector('.additional-calibration-body').scrollTop = 0;
        dialog.querySelector('[data-additional-cancel]').focus({preventScroll:true});
    }
};
