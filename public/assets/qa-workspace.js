// Page-local help. Reading the guide never creates a policy or sends a task.
(() => {
    const dialog = document.getElementById('qa-policy-guide');
    if (!dialog) return;
    const key = `perfectlum.policy-guide.v1.${dialog.dataset.account}`;
    const sessionKey = `${key}.seen`;
    const preference = dialog.querySelector('[data-guide-dismiss]');
    const pages = [...dialog.querySelectorAll('[data-guide-page]')];
    const steps = [...dialog.querySelectorAll('[data-guide-step]')];
    const previous = dialog.querySelector('[data-guide-previous]');
    const next = dialog.querySelector('[data-guide-next]');
    let index = 0, opener;
    const read = (store, name) => { try { return window[store].getItem(name); } catch { return null; } };
    const write = (store, name, value) => { try { window[store].setItem(name, value); } catch {} };
    function show(step) {
        index = Math.max(0, Math.min(pages.length - 1, step));
        pages.forEach((page, i) => { page.hidden = i !== index; });
        steps.forEach((button, i) => { button.setAttribute('aria-current', i === index ? 'step' : 'false'); });
        previous.disabled = index === 0;
        next.textContent = index === pages.length - 1 ? 'Finish guide' : 'Next';
        dialog.querySelector('[data-guide-progress]').textContent = `${index + 1} / ${pages.length}`;
        dialog.querySelector('.qaw-guide-body').scrollTop = 0;
    }
    function open(event) {
        opener = event?.currentTarget || document.querySelector('[data-policy-guide-open]');
        preference.checked = read('localStorage', key) === 'hidden';
        show(0);
        if (!dialog.open) dialog.showModal();
    }
    function close() {
        write('localStorage', key, preference.checked ? 'hidden' : 'show');
        write('sessionStorage', sessionKey, 'yes');
        dialog.close();
        opener?.focus();
    }
    document.querySelectorAll('[data-policy-guide-open]').forEach(button => button.addEventListener('click', open));
    dialog.querySelectorAll('[data-guide-close]').forEach(button => button.addEventListener('click', close));
    steps.forEach((button, i) => button.addEventListener('click', () => show(i)));
    previous.addEventListener('click', () => show(index - 1));
    next.addEventListener('click', () => index === pages.length - 1 ? close() : show(index + 1));
    dialog.addEventListener('cancel', event => { event.preventDefault(); close(); });
    if (dialog.dataset.auto === 'true' && read('localStorage', key) !== 'hidden' && !read('sessionStorage', sessionKey)) open();
})();
