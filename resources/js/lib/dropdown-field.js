// Existing pickers keep their own choices and handlers; share their field skin
// and derive expanded state from the actual panel, including SPA/modal content.
const bound = new WeakSet();
let sequence = 0;

const fieldSelector = [
    '.location-picker-trigger', '[data-dropdown-field]',
    'button[class*="-filter-trigger"]', 'button[class*="-facility-trigger"]',
    '[data-facility-trigger]', '[data-phone-trigger]',
    '#scheduler-task-type-trigger',
    '#schedule-facility-trigger', '#schedule-workgroup-trigger', '#schedule-workstation-trigger',
    '#calibrate-facility-trigger', '#calibrate-workgroup-trigger', '#calibrate-workstation-trigger',
    'button[id^="displays-dropdown"]', '.task-display-control > button:first-child',
    '.signup-timezone-trigger', '.auth-timezone-trigger',
    '[data-searchable-select="facility"] > [data-role="trigger"]',
    '.mws-picker-button', '.mwg-picker-button', '.mfg-picker-button',
    '.mobile-workstations-picker-button', '.mobile-workgroup-picker-button', '.mobile-facility-picker-button',
].join(',');

function panelFor(trigger) {
    const id = trigger.getAttribute('aria-controls') || trigger.dataset.dropdownPanel;
    if (id && document.getElementById(id)) return document.getElementById(id);
    if (trigger.matches('[data-phone-trigger]')) return trigger.closest('[data-workgroup-phone]')?.querySelector('[data-phone-panel]');
    if (trigger.matches('[data-facility-trigger]')) return trigger.closest('[data-workgroup-facility-select]')?.querySelector('[data-facility-panel]');
    if (trigger.matches('[data-searchable-select="facility"] > [data-role="trigger"]')) return trigger.closest('[data-searchable-select="facility"]')?.querySelector('[data-role="panel"]');
    if (trigger.id === 'displays-dropdown') return document.getElementById('displays_field');
    if (trigger.id === 'displays-dropdown2') return document.getElementById('displays_field2');
    if (trigger.closest('.task-display-control')) return trigger.closest('.task-display-field')?.querySelector('[id$="displays_field"], [id="displays_field"]');
    const next = trigger.nextElementSibling;
    return next?.matches('div[id$="-panel"], [x-show], .signup-timezone-menu, .auth-timezone-menu') ? next : null;
}

function isOpen(panel) {
    return !!panel?.getClientRects().length && !panel.hidden && !panel.classList.contains('hidden') && getComputedStyle(panel).display !== 'none';
}

function fitFieldPanel(trigger, panel) {
    if (!document.body.matches('.theme-lum[data-compact-desktop], .auth-page[data-compact-desktop]') || !isOpen(panel)) return;
    // The prefix button is one segment of a single phone control. Its searchable
    // country menu follows that whole control so names and dial codes stay usable.
    const anchor = trigger.matches('[data-phone-trigger]') ? trigger.parentElement : trigger;
    const rect = anchor.getBoundingClientRect();
    const bounds = panel.getBoundingClientRect();
    if (!rect.width || !bounds.width) return;
    const style = getComputedStyle(panel);
    const cssWidth = Number.parseFloat(style.width);
    const measuredScale = bounds.width / cssWidth;
    const scale = Number.isFinite(measuredScale) && measuredScale > 0 ? measuredScale : 1;
    const viewport = window.visualViewport;
    const edge = viewport?.offsetLeft || 0;
    const available = Math.max(0, (viewport?.width || window.innerWidth) - 16);
    const visualWidth = Math.min(rect.width, available);
    const px = (value) => `${Math.round(value * 1000) / 1000}px`;
    const setStyle = (property, value) => {
        if (panel.style.getPropertyValue(property) !== value || panel.style.getPropertyPriority(property) !== 'important') panel.style.setProperty(property, value, 'important');
    };
    setStyle('box-sizing', 'border-box');
    setStyle('min-width', '0px');
    setStyle('max-width', 'none');
    setStyle('width', px(visualWidth / scale));

    // Retain the original absolute/fixed/portal positioning model and adjust its
    // used offset in that element's CSS coordinate system, including CSS zoom.
    if (style.position !== 'static') {
        const placed = panel.getBoundingClientRect();
        const desiredLeft = Math.max(edge + 8, Math.min(rect.left, edge + available + 8 - visualWidth));
        const correction = desiredLeft - placed.left;
        if (Math.abs(correction) > .25) {
            const currentLeft = Number.parseFloat(getComputedStyle(panel).left);
            const baseLeft = Number.isFinite(currentLeft) ? currentLeft : panel.offsetLeft;
            setStyle('left', px(baseLeft + correction / scale));
            setStyle('right', 'auto');
        }
    }
}

function sync(trigger) {
    const panel = panelFor(trigger);
    if (!panel) return; // Mobile sheet launchers retain their sheet interaction.
    if (!panel.classList.contains('qbx-dropdown-panel')) panel.classList.add('qbx-dropdown-panel');
    if (!panel.id) panel.id = `qbx-dropdown-panel-${++sequence}`;
    if (trigger.getAttribute('aria-controls') !== panel.id) trigger.setAttribute('aria-controls', panel.id);
    const expanded = String(isOpen(panel));
    if (trigger.getAttribute('aria-expanded') !== expanded) trigger.setAttribute('aria-expanded', expanded);
    fitFieldPanel(trigger, panel);
}

export function scanDropdownFields() {
    const fields = new Set(document.querySelectorAll(fieldSelector));
    // Alpine's searchable workstation settings and move forms use inline pickers.
    document.querySelectorAll('button').forEach((trigger) => {
        if (/^toggleInlineSelect\(/.test(trigger.getAttribute('@click') || '')) fields.add(trigger);
    });
    for (const trigger of fields) {
        if (trigger.hasAttribute('data-fixed-facility')) {
            trigger.classList.remove('qbx-select-field');
            trigger.removeAttribute('aria-expanded');
            trigger.removeAttribute('aria-haspopup');
            continue;
        }
        const fieldClass = trigger.matches('[data-phone-trigger]') ? 'qbx-select-segment' : 'qbx-select-field';
        if (!trigger.classList.contains(fieldClass)) trigger.classList.add(fieldClass);
        if (!bound.has(trigger)) {
            bound.add(trigger);
            trigger.addEventListener('pointerdown', (event) => {
                // Keep focused search inputs from closing the picker before its
                // existing click handler can process a second click on the field.
                if (event.button === 0 && isOpen(panelFor(trigger))) event.preventDefault();
            });
            trigger.addEventListener('click', () => {
                queueMicrotask(() => {
                    sync(trigger);
                    if (trigger.getAttribute('aria-expanded') === 'false') trigger.focus({ preventScroll: true });
                });
            });
            trigger.parentElement?.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && isOpen(panelFor(trigger))) {
                    event.preventDefault();
                    event.stopPropagation();
                    trigger.click();
                }
            });
        }
        sync(trigger);
    }
}

let resizeFrame = 0;
window.addEventListener('resize', () => {
    if (!resizeFrame) resizeFrame = requestAnimationFrame(() => { resizeFrame = 0; scanDropdownFields(); });
}, { passive: true });
