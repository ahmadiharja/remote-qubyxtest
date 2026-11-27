(() => {
    'use strict';

    const page = document.querySelector('.asset-page');
    const pane = document.getElementById('asset-pane');
    if (!page || !pane || pane.dataset.assetRuntimeMounted) return;

    const content = document.getElementById('asset-pane-content');
    const title = document.getElementById('asset-pane-title');
    const save = document.getElementById('asset-save');
    const status = document.getElementById('asset-save-status');
    const help = document.getElementById('asset-help');
    const filter = document.getElementById('asset-filter');
    const lifetime = new AbortController();
    const listenerOptions = { signal: lifetime.signal };
    let detailRequest = null;
    let dirty = false;
    let busy = false;
    let trigger = null;
    let pendingNavigation = null;
    let refreshOnDisplayClose = false;

    pane.dataset.assetRuntimeMounted = 'true';

    function isMounted() {
        return !lifetime.signal.aborted && page.isConnected && pane.isConnected;
    }

    function message(text) {
        const note = document.createElement('p');
        note.className = 'asset-note';
        note.textContent = text;
        content.replaceChildren(note);
    }

    async function open(button) {
        trigger = button;
        dirty = false;
        save.hidden = true;
        status.textContent = '';
        title.textContent = 'Display details';
        detailRequest?.abort();
        const request = new AbortController();
        detailRequest = request;

        if (!pane.open) pane.showModal();
        if (window.PerfectlumLoading) content.innerHTML = window.PerfectlumLoading.markup('form', 'Loading asset details…');
        else message('Loading asset details…');

        try {
            const id = encodeURIComponent(button.dataset.assetOpen);
            const response = await fetch(`/asset-records/${id}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                signal: request.signal,
            });
            if (!response.ok || response.redirected) {
                throw new Error('Unable to load this asset. Check your access or sign in again.');
            }

            const html = await response.text();
            if (!isMounted() || detailRequest !== request || request.signal.aborted) return;

            content.innerHTML = html;
            save.hidden = !content.querySelector('[data-asset-permission="write"]');
            save.disabled = true;
            title.textContent = content.querySelector('.asset-identity h3')?.textContent || 'Display details';
        } catch (error) {
            if (isMounted() && detailRequest === request && error.name !== 'AbortError') {
                message(error.message);
            }
        } finally {
            if (detailRequest === request) detailRequest = null;
        }
    }

    function close() {
        if (busy) return;
        if (dirty) {
            status.textContent = 'Save your changes, or choose Discard.';
            if (!pane.querySelector('[data-asset-discard]')) {
                const discard = document.createElement('button');
                discard.type = 'button';
                discard.className = 'asset-button';
                discard.dataset.assetDiscard = '';
                discard.textContent = 'Discard';
                discard.addEventListener('click', () => {
                    dirty = false;
                    close();
                }, listenerOptions);
                pane.querySelector('footer').prepend(discard);
            }
            return;
        }

        detailRequest?.abort();
        detailRequest = null;
        if (pane.open) pane.close();
        pane.querySelector('[data-asset-discard]')?.remove();
        if (trigger?.isConnected) trigger.focus({ preventScroll: true });

        const next = pendingNavigation;
        pendingNavigation = null;
        if (next) requestAnimationFrame(() => {
            if (isMounted()) next();
        });
    }

    function refresh() {
        if (!isMounted()) return;
        if (typeof window.PerfectlumDesktopNavigate !== 'function') {
            location.reload();
            return;
        }

        window.PerfectlumDesktopNavigate(location.href, { push: false, preserveScroll: true }).catch(() => {
            if (isMounted()) location.reload();
        });
    }

    const assetPane = {
        navigate(action) {
            pendingNavigation = action;
            close();
        },
        canLeave() {
            if (busy) return false;
            if (!dirty) return true;
            if (!window.confirm('Discard unsaved changes to this asset?')) return false;
            dirty = false;
            return true;
        },
    };
    window.PerfectlumAssetPane = assetPane;

    window.displayAssetsPageCleanup = function cleanup() {
        lifetime.abort();
        detailRequest?.abort();
        detailRequest = null;
        pendingNavigation = null;
        if (pane.open) pane.close();
        if (help?.open) help.close();
        delete pane.dataset.assetRuntimeMounted;
        if (window.PerfectlumAssetPane === assetPane) delete window.PerfectlumAssetPane;
        if (window.displayAssetsPageCleanup === cleanup) delete window.displayAssetsPageCleanup;
    };

    page.addEventListener('click', (event) => {
        const button = event.target.closest('[data-asset-open]');
        if (button && !busy && !dirty) void open(button);
        if (event.target.closest('[data-asset-help]') && help && !help.open) help.showModal();
    }, listenerOptions);

    pane.addEventListener('click', (event) => {
        if (event.target.closest('[data-asset-close]')) close();
    }, listenerOptions);
    help?.addEventListener('click', (event) => {
        if (event.target.closest('[data-help-close]')) help.close();
    }, listenerOptions);
    pane.addEventListener('cancel', (event) => {
        event.preventDefault();
        close();
    }, listenerOptions);

    function markDirty(event) {
        if (!event.target.closest('#asset-edit')) return;
        dirty = true;
        pendingNavigation = null;
        save.disabled = false;
        status.textContent = 'Unsaved changes';
    }

    content.addEventListener('input', markDirty, listenerOptions);
    content.addEventListener('change', markDirty, listenerOptions);
    content.addEventListener('submit', async (event) => {
        if (event.target.id !== 'asset-edit') return;
        event.preventDefault();
        if (busy || !dirty) return;

        const form = event.target;
        const alert = form.querySelector('.asset-form-error');
        const body = Object.fromEntries(new FormData(form));
        alert.hidden = true;
        busy = true;
        save.disabled = true;
        status.textContent = 'Saving…';

        try {
            const response = await fetch(form.action, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': body._token },
                body: JSON.stringify(body),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message || 'Unable to save.');
            if (!isMounted()) return;

            dirty = false;
            busy = false;
            sessionStorage.setItem('assets.saved', '1');
            refresh();
        } catch (error) {
            if (!isMounted()) return;
            alert.textContent = error.message;
            alert.hidden = false;
            alert.scrollIntoView({ block: 'nearest' });
            status.textContent = 'Changes not saved';
            save.disabled = false;
        } finally {
            busy = false;
        }
    }, listenerOptions);

    filter?.addEventListener('submit', (event) => {
        if (event.defaultPrevented || typeof window.PerfectlumDesktopNavigate !== 'function') return;

        const target = new URL(filter.action, location.href);
        target.search = new URLSearchParams(new FormData(filter, event.submitter)).toString();
        target.hash = '';
        event.preventDefault();
        window.PerfectlumDesktopNavigate(target.href).catch(() => {
            if (isMounted()) location.assign(target.href);
        });
    }, listenerOptions);

    window.addEventListener('beforeunload', (event) => {
        if (!dirty && !busy) return;
        event.preventDefault();
        event.returnValue = '';
    }, listenerOptions);
    window.addEventListener('display-record-saved', () => {
        refreshOnDisplayClose = true;
    }, listenerOptions);
    window.addEventListener('hierarchy-closed', (event) => {
        if (event.detail?.type !== 'display' || !refreshOnDisplayClose) return;
        refreshOnDisplayClose = false;
        // The shell may be closing this overlay as part of a different navigation.
        queueMicrotask(refresh);
    }, listenerOptions);

    if (sessionStorage.getItem('assets.saved')) {
        sessionStorage.removeItem('assets.saved');
        const note = document.createElement('p');
        note.className = 'asset-note';
        note.setAttribute('role', 'status');
        note.textContent = 'Asset details saved.';
        page.querySelector('.asset-heading')?.append(note);
    }
})();
