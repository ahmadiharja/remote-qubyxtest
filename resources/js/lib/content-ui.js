// Delegation survives server-fragment navigation without per-page listeners.
document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const toggle = event.target.closest('[data-ui-disclosure]');
    const close = event.target.closest('[data-ui-disclosure-close]');
    if (!toggle && !close) return;
    const id = toggle?.dataset.uiDisclosure || close.dataset.uiDisclosureClose;
    const panel = document.getElementById(id);
    if (!panel?.hasAttribute('data-ui-disclosure-panel')) return;
    const control = toggle || [...document.querySelectorAll('[data-ui-disclosure]')].find(node => node.dataset.uiDisclosure === id);
    const open = toggle ? panel.hidden : false;
    panel.hidden = !open;
    control?.setAttribute('aria-expanded', String(open));
    if (close) control?.focus();
});
