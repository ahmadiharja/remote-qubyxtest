(() => {
    'use strict';

    if (window.PerfectlumLoading) return;

    const defaultDelay = 150;
    const marker = '[data-pl-skeleton]';
    const lum = '.theme-lum, [data-product="perfectlum"], [data-pl-loading-product="perfectlum"]';
    const chroma = '.theme-chroma, [data-product="perfectchroma"], [data-pl-loading-product="perfectchroma"]';
    const runs = new WeakMap();
    let liveStatus;
    let statusOwner;
    const labels = {
        table: 'Loading table',
        dashboard: 'Loading dashboard',
        form: 'Loading form',
        detail: 'Loading details',
        report: 'Loading report',
        list: 'Loading list',
        chart: 'Loading chart',
    };

    function isPerfectLum(node = document.body) {
        if (document.body?.matches(chroma) || document.documentElement.matches(chroma) || node?.closest(chroma)) return false;
        return !!(document.body?.matches(lum) || document.documentElement.matches(lum) || node?.closest(lum));
    }

    function typeOf(type) {
        return Object.hasOwn(labels, type) ? type : 'detail';
    }

    function escapeAttribute(value) {
        return String(value).replace(/[&<>"']/g, char => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        })[char]);
    }

    function markup(type, label) {
        const kind = typeOf(type);
        return `<div data-pl-skeleton="${kind}" role="status" aria-label="${escapeAttribute(label || labels[kind])}"></div>`;
    }

    function line(width = 'medium', extra = '') {
        return `<span class="pl-skeleton-line ${extra}" data-pl-width="${width}"></span>`;
    }

    function repeat(count, build) {
        return Array.from({ length: count }, (_, index) => build(index)).join('');
    }

    function panel(body, extra = '') {
        return `<div class="pl-skeleton-panel ${extra}">${body}</div>`;
    }

    function list(count = 6) {
        return panel(repeat(count, index => `<div class="pl-skeleton-list-row">
            <span class="pl-skeleton-square"></span>${line(index % 2 ? 'medium' : 'wide')}${line('short', 'pl-skeleton-end')}
        </div>`), 'pl-skeleton-flush');
    }

    function chart() {
        return `<div class="pl-skeleton-plot">${repeat(5, () => '<span></span>')}</div>`;
    }

    function shape(type) {
        const heading = `<div class="pl-skeleton-heading">${line('short', 'pl-skeleton-title')}${line('medium')}</div>`;

        switch (type) {
            case 'table': {
                const columns = (offset = 0) => repeat(5, index =>
                    line(['wide', 'medium', 'short'][(index + offset) % 3]));
                const header = `<div class="pl-skeleton-table-row pl-skeleton-table-header">${columns()}</div>`;
                const rows = repeat(6, index => `<div class="pl-skeleton-table-row">${columns(index % 2)}</div>`);
                return heading + panel(header + rows, 'pl-skeleton-flush');
            }
            case 'dashboard': {
                const metrics = repeat(4, () => panel(line('medium') + line('short', 'pl-skeleton-metric')));
                return heading + `<div class="pl-skeleton-metrics">${metrics}</div>
                    <div class="pl-skeleton-dashboard-grid">
                        ${panel(line('short') + chart())}
                        ${list(4)}
                    </div>`;
            }
            case 'form': {
                const fields = repeat(6, index => `<div class="pl-skeleton-field">
                    ${line(index % 2 ? 'short' : 'medium')}<span class="pl-skeleton-control"></span>
                </div>`);
                return panel(`<div class="pl-skeleton-fields">${fields}</div>`, 'pl-skeleton-form');
            }
            case 'report': {
                const metadata = repeat(3, () => `<div class="pl-skeleton-field">${line('short')}${line('medium')}</div>`);
                return panel(`<div class="pl-skeleton-metadata">${metadata}</div>`) + panel(line('short') + chart());
            }
            case 'list':
                return list();
            case 'chart':
                return panel(line('short') + chart());
            default: {
                const fields = repeat(4, () => `<div class="pl-skeleton-field">${line('short')}${line('wide')}</div>`);
                return panel(`<div class="pl-skeleton-fields">${fields}</div>`) + list(3);
            }
        }
    }

    function hydrateMarker(node) {
        if (node.hasAttribute('data-pl-skeleton-ready') || !isPerfectLum(node)) return;

        const type = typeOf(node.getAttribute('data-pl-skeleton'));
        const label = node.getAttribute('aria-label') || labels[type];
        node.classList.add('pl-skeleton');
        node.setAttribute('data-pl-skeleton', type);
        node.setAttribute('data-pl-skeleton-ready', '');
        node.setAttribute('role', 'status');
        node.setAttribute('aria-label', label);
        node.removeAttribute('aria-busy');

        const announcement = document.createElement('span');
        announcement.className = 'pl-skeleton-sr';
        announcement.textContent = label;
        const pattern = document.createElement('div');
        pattern.className = 'pl-skeleton-pattern';
        pattern.setAttribute('aria-hidden', 'true');
        pattern.innerHTML = shape(type);
        node.replaceChildren(announcement, pattern);
    }

    function hydrate(root = document) {
        if (!root) return;
        if (root.nodeType === Node.ELEMENT_NODE && root.matches(marker)) hydrateMarker(root);
        root.querySelectorAll?.(marker).forEach(hydrateMarker);
    }

    function restoreAttribute(node, attribute, value) {
        if (value === null) node.removeAttribute(attribute);
        else node.setAttribute(attribute, value);
    }

    function announceNavigation(owner, label) {
        if (!liveStatus?.isConnected) {
            liveStatus = document.createElement('span');
            liveStatus.className = 'pl-skeleton-sr';
            liveStatus.setAttribute('role', 'status');
            liveStatus.setAttribute('aria-live', 'polite');
            document.body.append(liveStatus);
        }

        statusOwner = owner;
        liveStatus.textContent = '';
        // Let the empty live region render before publishing the status.
        window.requestAnimationFrame(() => {
            window.requestAnimationFrame(() => {
                if (statusOwner === owner) liveStatus.textContent = label;
            });
        });
    }

    function clearNavigationAnnouncement(owner) {
        if (statusOwner !== owner) return;
        statusOwner = null;
        liveStatus.textContent = '';
    }

    function start(target, options = {}) {
        if (!target?.isConnected || !isPerfectLum(target)) return () => {};

        runs.get(target)?.();
        const { type, label, delay = defaultDelay, viewport = false } = options;
        const statusLabel = label || 'Loading page';
        let timer;
        let overlay;
        let observer;
        let restore;
        let announced = false;
        const syncGeometry = () => {
            let top = Math.max(0, target.scrollTop);
            let height = target.clientHeight;
            if (viewport) {
                const clientTop = target.getBoundingClientRect().top + target.clientTop;
                const visibleTop = Math.max(0, clientTop);
                const visibleBottom = Math.min(window.innerHeight, clientTop + height);
                top += visibleTop - clientTop;
                height = Math.max(0, visibleBottom - visibleTop);
                overlay.style.display = height ? '' : 'none';
            }

            overlay.style.top = `${top}px`;
            overlay.style.left = `${target.scrollLeft}px`;
            overlay.style.width = `${target.clientWidth}px`;
            overlay.style.height = `${height}px`;
            if (!announced && height > 0 && target.clientWidth > 0) {
                announced = true;
                announceNavigation(stop, statusLabel);
            }
        };

        function stop() {
            if (runs.get(target) !== stop) return;
            runs.delete(target);
            window.clearTimeout(timer);
            if (!overlay) return;

            observer?.disconnect();
            target.removeEventListener('scroll', syncGeometry);
            window.removeEventListener('resize', syncGeometry);
            if (viewport) window.removeEventListener('scroll', syncGeometry);
            overlay.remove();
            clearNavigationAnnouncement(stop);
            restore();
        }

        function show() {
            if (runs.get(target) !== stop) return;
            if (!target.isConnected || !isPerfectLum(target)) {
                stop();
                return;
            }

            const previousBusy = target.getAttribute('aria-busy');
            const children = Array.from(target.children, node => [node, node.getAttribute('inert')]);
            const previousFocus = target.contains(document.activeElement) ? document.activeElement : null;
            const computed = window.getComputedStyle(target);
            const previousStyle = target.getAttribute('style');
            const position = target.style.getPropertyValue('position');
            const priority = target.style.getPropertyPriority('position');
            const needsPosition = computed.position === 'static';
            if (needsPosition) target.style.setProperty('position', 'relative', 'important');
            const temporaryStyle = target.getAttribute('style');

            target.setAttribute('aria-busy', 'true');
            for (const [child] of children) child.setAttribute('inert', '');
            restore = () => {
                restoreAttribute(target, 'aria-busy', previousBusy);
                for (const [child, value] of children) restoreAttribute(child, 'inert', value);
                if (needsPosition && target.getAttribute('style') === temporaryStyle) {
                    restoreAttribute(target, 'style', previousStyle);
                } else if (needsPosition && target.style.getPropertyValue('position') === 'relative'
                    && target.style.getPropertyPriority('position') === 'important') {
                    if (position) target.style.setProperty('position', position, priority);
                    else target.style.removeProperty('position');
                    if (previousStyle === null && !target.style.length) target.removeAttribute('style');
                }

                if (previousFocus?.isConnected && document.activeElement === document.body && !previousFocus.closest('[inert]')) {
                    previousFocus.focus({ preventScroll: true });
                }
            };

            overlay = document.createElement('div');
            overlay.className = 'pl-loading-overlay';
            overlay.style.padding = computed.padding;
            overlay.innerHTML = markup(type, statusLabel);
            target.append(overlay);
            hydrate(overlay);
            syncGeometry();
            target.addEventListener('scroll', syncGeometry, { passive: true });
            window.addEventListener('resize', syncGeometry);
            if (viewport) window.addEventListener('scroll', syncGeometry, { passive: true });
            if (typeof ResizeObserver === 'function') {
                observer = new ResizeObserver(syncGeometry);
                observer.observe(target);
            }
        }

        runs.set(target, stop);
        timer = window.setTimeout(show, Number.isFinite(delay) ? Math.max(0, delay) : defaultDelay);
        return stop;
    }

    function pane({ type = 'detail', label = labels.detail, delay = defaultDelay } = {}) {
        let timer;
        let lifetime;
        let dialog;
        let previousFocus;
        let stopped = false;
        let cancelled = false;

        function stop() {
            if (stopped) return;
            stopped = true;
            window.clearTimeout(timer);
            lifetime?.abort();
            if (dialog?.open) dialog.close();
            dialog?.remove();
        }

        function cancel(restoreFocus = false) {
            if (stopped) return;
            cancelled = true;
            stop();
            if (restoreFocus && previousFocus?.isConnected) previousFocus.focus({ preventScroll: true });
        }

        function cancelOnLink(event) {
            if (event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            const link = event.target.closest?.('a[href]');
            if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
            const href = link.getAttribute('href')?.trim();
            if (!href || href.startsWith('#')) return;

            const current = new URL(window.location.href);
            const destination = new URL(link.href, current);
            if (destination.origin !== current.origin) return;
            if (destination.hash && destination.pathname === current.pathname && destination.search === current.search) return;
            cancel();
        }

        function show() {
            if (stopped || !isPerfectLum()) return;
            const candidate = document.createElement('dialog');
            if (typeof candidate.showModal !== 'function') return;

            previousFocus = document.activeElement;
            dialog = candidate;
            dialog.className = 'pl-loading-pane';
            dialog.setAttribute('aria-label', label);

            const header = document.createElement('header');
            header.className = 'pl-loading-pane-header';
            const title = document.createElement('h2');
            title.textContent = label;
            const close = document.createElement('button');
            close.className = 'pl-loading-pane-close';
            close.type = 'button';
            close.setAttribute('aria-label', 'Close loading pane');
            close.autofocus = true;
            close.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="m18 6-12 12M6 6l12 12"/></svg>';
            close.addEventListener('click', () => cancel(true));
            header.append(title, close);

            const body = document.createElement('div');
            body.className = 'pl-loading-pane-body';
            body.innerHTML = markup(type, label);
            dialog.append(header, body);
            dialog.addEventListener('cancel', event => {
                event.preventDefault();
                cancel(true);
            });
            document.body.append(dialog);
            hydrate(body);
            dialog.showModal();
        }

        if (document.body && isPerfectLum()) {
            lifetime = new AbortController();
            const listenerOptions = { signal: lifetime.signal };
            window.addEventListener('popstate', () => cancel(), listenerOptions);
            window.addEventListener('pagehide', () => cancel(), listenerOptions);
            document.addEventListener('click', cancelOnLink, { ...listenerOptions, capture: true });
            timer = window.setTimeout(show, Number.isFinite(delay) ? Math.max(0, delay) : defaultDelay);
        }

        return { stop, get cancelled() { return cancelled; } };
    }

    window.PerfectlumLoading = { start, markup, hydrate, pane };

    function observe() {
        hydrate();
        const observer = new MutationObserver(records => {
            for (const { addedNodes } of records) {
                for (const node of addedNodes) {
                    if (node.nodeType === Node.ELEMENT_NODE && isPerfectLum(node)) hydrate(node);
                }
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.body) observe();
    else document.addEventListener('DOMContentLoaded', observe, { once: true });
})();
