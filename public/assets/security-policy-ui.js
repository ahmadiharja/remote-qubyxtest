(() => {
    if (window.remoteQaSecurityUi) return;
    window.remoteQaSecurityUi = true;
    let destination = null;
    const storage = (action, key, value) => { try { return localStorage[action](key, value); } catch { return null; } };
    const dialog = () => document.getElementById('quality-compatibility');
    const key = () => `remoteqa.policy-compatibility.20261104.${dialog()?.dataset.account}`;
    const open = (anchor = null) => {
        const pane = dialog();
        if (!pane) return;
        destination = anchor;
        pane.querySelector('[data-quality-dismiss]').checked = storage('getItem', key()) === 'hidden';
        pane.showModal();
    };
    document.addEventListener('click', event => {
        if (!(event.target instanceof Element) || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (link) {
            const url = new URL(link.href, location.href);
            if (url.origin === location.origin && url.pathname === '/logout') {
                event.preventDefault(); event.stopImmediatePropagation();
                const form = document.createElement('form');
                form.method = 'POST'; form.action = url.href;
                const csrf = document.createElement('input'); csrf.type = 'hidden'; csrf.name = '_token';
                csrf.value = document.querySelector('meta[name="csrf-token"]')?.content || '';
                form.append(csrf); document.body.append(form); form.submit(); return;
            }
        }
        // Some pages do not mount the compatibility dialog. Keep their QA links navigable.
        if (!dialog()) return;
        if (event.target.closest('[data-quality-compatibility-open]')) {
            event.preventDefault(); open(); return;
        }
        if (link?.hasAttribute('data-quality-assurance-entry') && storage('getItem', key()) !== 'hidden') {
            event.preventDefault(); event.stopImmediatePropagation(); open(link.href); return;
        }
        if (event.target.closest('[data-quality-close]')) { dialog().close(); destination = null; }
        if (event.target.closest('[data-quality-continue]')) {
            storage('setItem', key(), dialog().querySelector('[data-quality-dismiss]').checked ? 'hidden' : 'show');
            // Avoid two welcome dialogs in succession. The detailed guide stays available manually.
            const account = dialog().dataset.account;
            try { sessionStorage.setItem(`perfectlum.policy-guide.v1.${account}.seen`, 'yes'); } catch {}
            dialog().close();
            const target = destination;
            destination = null;
            if (target) {
                if (document.body.classList.contains('theme-lum') && window.PerfectlumDesktopNavigate) {
                    window.PerfectlumDesktopNavigate(target).catch(() => location.assign(target));
                } else location.assign(target);
            }
        }
    }, true);
})();
