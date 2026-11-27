/* Shared, bounded, foreground-only refresh. No page reloads and no persistent connection. */
(() => {
    'use strict';
    if (window.RemoteRefresh) return;
    const configNode = document.getElementById('remote-live-refresh-config');
    if (!configNode) return;
    const config = JSON.parse(configNode.textContent);
    const interval = Math.max(60000, Number(config.interval) || 120000);
    const idleInterval = Math.max(interval, Number(config.idleInterval) || 180000);
    const pendingInterval = Math.max(15000, Number(config.pendingInterval) || 18000);
    const pendingWindow = Math.min(120000, Number(config.pendingWindow) || 120000);
    const entries = new Map(), id = `${Date.now()}-${Math.random().toString(36).slice(2)}`;
    const key = `remote-refresh:${config.scope}`, leaseKey = `${key}:lease`, stateKey = `${key}:state`;
    const nativeFetch = window.fetch.bind(window);
    let snapshot = config, timer, controller, stopped = false, busy = false, draining = false;
    let failures = 0, lastActivity = Date.now(), lastRequest = 0, etag = '', pagePromise = null;
    const visible = root => root?.isConnected && root.getClientRects().length > 0;
    const rootOf = entry => typeof entry.root === 'function' ? entry.root() : document.querySelector(entry.root);
    const storageGet = key => { try { return JSON.parse(localStorage.getItem(key) || 'null'); } catch { return null; } };
    const storageSet = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* Single-tab fallback. */ } };
    function release() {
        if (storageGet(leaseKey)?.owner === id) { try { localStorage.removeItem(leaseKey); } catch {} }
    }
    function delay() {
        const now = Date.now();
        let fast = false;
        for (const entry of entries.values()) {
            if (!visible(rootOf(entry)) || !entry.pending?.()) { entry.pendingSince = null; continue; }
            entry.pendingSince ??= now;
            if (now - entry.pendingSince < pendingWindow) fast = true;
        }
        const normal = now - lastActivity > 120000 ? idleInterval : interval;
        return Math.min(600000, (fast ? pendingInterval : normal) * 2 ** Math.min(failures, 3));
    }
    function schedule(ms = delay()) {
        clearTimeout(timer);
        if (!stopped && !document.hidden && navigator.onLine !== false) {
            timer = setTimeout(check, ms + Math.floor(Math.random() * Math.min(10000, ms * .08)));
        }
    }
    function safe(root, entry) {
        if (!visible(root) || entry.blocked?.()) return false;
        if (document.activeElement?.matches('input,textarea,select,[contenteditable="true"]')) return false;
        // Keep editing forms, confirmations and open action menus stable.
        if (document.querySelector('dialog[open] form, [data-live-editing="true"], [role="menu"]:not([hidden]):focus-within')) return false;
        return true;
    }
    const scrollState = () => [...document.querySelectorAll('#desktop-scroll-area,.tw-viewport,[data-live-scroll],.sync-drawer-body')]
        .filter(visible).map(node => [node, node.scrollTop, node.scrollLeft]);
    async function drain() {
        if (draining || stopped || document.hidden) return;
        draining = true;
        pagePromise = null;
        try {
            for (const entry of entries.values()) {
                const dataChanged = entry.revision !== snapshot.revision;
                const clockChanged = entry.clock && entry.clockValue !== snapshot.clock;
                if ((!dataChanged && !clockChanged) || !safe(rootOf(entry), entry)) continue;
                const expected = snapshot, scroll = scrollState();
                try {
                    if (await entry.refresh({dataChanged, clockChanged}) === false) continue;
                    entry.revision = expected.revision;
                    entry.clockValue = expected.clock;
                } catch { /* Keep old data and retry on the next bounded check. */ }
                finally { scroll.forEach(([node, top, left]) => { if (node.isConnected) { node.scrollTop = top; node.scrollLeft = left; } }); }
                if (document.hidden) break;
            }
        } finally { draining = false; pagePromise = null; }
    }
    async function accept(value) {
        if (!value || value.scope !== config.scope || typeof value.revision !== 'string') return;
        snapshot = value;
        await drain();
    }
    async function check(locked = false) {
        clearTimeout(timer);
        timer = null;
        if (stopped || document.hidden || navigator.onLine === false) return;
        if (!locked && navigator.locks?.request) {
            let acquired = false;
            await navigator.locks.request(key, {ifAvailable:true}, async lock => {
                if (lock) { acquired = true; await check(true); }
            });
            if (!acquired) schedule(10000);
            return;
        }
        if (busy) return;
        busy = true;
        try {
            const lease = storageGet(leaseKey), cached = storageGet(stateKey);
            if (lease?.owner !== id && lease?.expires > Date.now()) {
                if (cached && cached.at > lastRequest) await accept(cached.value);
                return;
            }
            storageSet(leaseKey, {owner: id, expires: Date.now() + delay() + 20000});
            lastRequest = Date.now();
            controller = new AbortController();
            const timeout = setTimeout(() => controller?.abort(), 8000);
            let response;
            try {
                response = await nativeFetch(config.endpoint, {credentials: 'same-origin', cache: 'no-store', signal: controller.signal,
                    headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(etag ? {'If-None-Match': etag} : {})}});
            } finally { clearTimeout(timeout); controller = null; }
            if ([401,403,404].includes(response.status)) { stopped = true; release(); document.documentElement.dataset.liveRefreshState = 'stopped'; return; }
            if (response.status === 429) {
                failures++;
                schedule(Math.max(delay(), Math.min(600000, (Number(response.headers.get('Retry-After')) || 120) * 1000)));
                return;
            }
            if (!response.ok && response.status !== 304) throw new Error('Refresh unavailable');
            failures = 0;
            document.documentElement.dataset.liveRefreshState = 'active';
            if (response.status !== 304) {
                etag = response.headers.get('ETag') || '';
                const value = await response.json();
                storageSet(stateKey, {at: Date.now(), value});
                await accept(value);
            } else await drain();
        } catch { if (!document.hidden) failures++; }
        finally { busy = false; if (!timer) schedule(); }
    }
    async function pageDocument() {
        pagePromise ??= (async () => {
            const control = new AbortController(), timeout = setTimeout(() => control.abort(), 12000);
            try {
                const response = await nativeFetch(location.href, {credentials: 'same-origin', cache: 'no-store', signal: control.signal,
                    headers: {'X-Requested-With': 'XMLHttpRequest', 'X-Remote-Refresh': '1'}});
                if (!response.ok || response.redirected) throw new Error('Page no longer available');
                return new DOMParser().parseFromString(await response.text(), 'text/html');
            } finally { clearTimeout(timeout); }
        })();
        return pagePromise;
    }
    async function serverTable(table) {
        const tableKey = table.dataset.twTable;
        const doc = await pageDocument();
        const next = doc.querySelector(`[data-tw-table="${CSS.escape(tableKey)}"]`);
        if (!table.isConnected || !next || !safe(table, {}) || table.querySelector('[data-ui-disclosure][aria-expanded="true"]')) return false;
        const oldBody = table.tBodies[0], newBody = next.tBodies[0];
        if (!oldBody || !newBody) return false;
        oldBody.innerHTML = newBody.innerHTML;
        table.dataset.twTotal = next.dataset.twTotal || '';
        const currentFooter = table.closest('.tw-workspace')?.querySelector('.enterprise-table-pagination,.asset-table-footer');
        const nextFooter = next.closest('section')?.querySelector('.enterprise-table-pagination,.asset-table-footer');
        if (currentFooter && nextFooter) currentFooter.innerHTML = nextFooter.innerHTML;
        window.TableWorkspace?.refresh?.();
        window.lucide?.createIcons?.();
        return true;
    }
    window.RemoteRefresh = {
        register(name, spec) {
            entries.set(name, {...spec, revision: config.revision, clockValue: config.clock});
            schedule();
            return () => entries.delete(name);
        },
        changed() { if (!stopped && !document.hidden) { release(); schedule(1000); } },
        wake() { schedule(Math.min(delay(), 2500)); },
        drain,
        async fragment(selector) {
            const current = document.querySelector(selector), doc = await pageDocument(), next = doc.querySelector(selector);
            if (!current || !next || current.querySelector('form,input,textarea,select')) return false;
            current.innerHTML = next.innerHTML;
            window.lucide?.createIcons?.();
            window.TableWorkspace?.refresh?.();
            return true;
        },
        status() { return {interval: delay(), failures, stopped, entries: entries.size, inFlight: busy}; }
    };
    // Existing requests keep their original result. Only the server's successful mutation header wakes the coordinator.
    window.fetch = async (...args) => {
        const response = await nativeFetch(...args);
        if (response.headers.get('X-Remote-Changed') === '1') window.RemoteRefresh.changed();
        return response;
    };
    window.addEventListener('storage', event => {
        if (event.key === stateKey && !document.hidden) {
            try { const value = JSON.parse(event.newValue); if (value?.at > lastRequest) accept(value.value); } catch {}
        }
        if (event.key === leaseKey && !event.newValue && !document.hidden) schedule(2500);
    });
    let activityTimer;
    const activity = () => {
        lastActivity = Date.now();
        clearTimeout(activityTimer);
        activityTimer = setTimeout(() => { if (!document.hidden) drain(); }, 800);
    };
    ['pointerdown','keydown','input','change'].forEach(name => document.addEventListener(name, activity, {passive:true}));
    document.addEventListener('visibilitychange', () => {
        clearTimeout(timer); timer = null;
        if (document.hidden) { controller?.abort(); release(); }
        else schedule(Math.max(1500, Math.min(delay(), lastRequest ? delay() - (Date.now() - lastRequest) : delay())));
    });
    window.addEventListener('online', () => schedule(2500));
    window.addEventListener('offline', () => { clearTimeout(timer); timer = null; controller?.abort(); release(); });
    window.addEventListener('pagehide', () => { clearTimeout(timer); timer = null; controller?.abort(); release(); });
    window.addEventListener('pageshow', () => schedule());
    const mounted = new WeakSet();
    function fragments() {
        // Read-only bodies only. Filter forms, column layouts and widget positions stay mounted.
        document.querySelectorAll('[data-live-fragment]').forEach(node => {
            if (mounted.has(node)) return;
            mounted.add(node);
            const selector = `[data-live-fragment="${CSS.escape(node.dataset.liveFragment)}"]`;
            window.RemoteRefresh.register(`fragment:${node.dataset.liveFragment}`, {root: selector, clock: true, refresh: () => window.RemoteRefresh.fragment(selector)});
        });
        document.querySelectorAll('[data-tw-table]').forEach(table => {
            if (mounted.has(table) || table.closest('dialog,[role="dialog"]')) return;
            const name = table.dataset.twTable;
            if (!/^(qa-regulation|qa-results|policy-delivery|incidents|events|assets-(inventory|lifecycle|planning|reports))$/.test(name)) return;
            mounted.add(table);
            window.RemoteRefresh.register(`server-table:${name}`, {root:()=>table, clock:true, refresh:()=>serverTable(table)});
        });
    }
    const policyState = () => {
        const root = document.querySelector('[data-native-policy-workbench]');
        return root && window.Alpine?.$data ? {root, state:window.Alpine.$data(root)} : {};
    };
    const policyBusy = state => !state || ['createOpen','pickerOpen','impactOpen','removeOpen','detailOpen','dirty','saving','persistBusy','configurationBusy','dragPolicy'].some(key=>Boolean(state[key]));
    window.RemoteRefresh.register('policy-map', {
        root:()=>policyState().root,
        blocked:()=>policyBusy(policyState().state),
        async refresh() {
            const doc = await pageDocument(), next = doc.getElementById('live-policy-snapshot');
            const {root,state} = policyState();
            if (!next || !safe(root,{}) || policyBusy(state)) return false;
            const value = JSON.parse(next.textContent);
            // Update read-only delivery/assignment state; never replace an editor or the map viewport.
            for (const key of ['policies','nodes','assignments','managedDefaults','states']) state[key] = value[key];
            state.refreshPolicyMap?.();
            return true;
        }
    });
    const hierarchy = () => {
        const root = document.querySelector('[data-hierarchy-modal-root]');
        return root && window.Alpine?.$data ? {root, state:window.Alpine.$data(root)} : {};
    };
    window.RemoteRefresh.register('hierarchy-detail', {
        root:()=>{const {root,state}=hierarchy();return state?.isOpen ? root : null;}, clock:true,
        blocked:()=>{const {state}=hierarchy();return !state?.isOpen || state.activeDisplayTab==='settings' && state.current?.type==='display' || state.facilityEditing || state.workgroupSettingsEditing || state.isEditingDisplaySettings;},
        refresh:()=>hierarchy().state?.refreshLiveDetail?.()
    });
    document.addEventListener('DOMContentLoaded', () => {
        fragments(); schedule();
        let frame;
        new MutationObserver(() => { if (!frame) frame=requestAnimationFrame(()=>{frame=null;fragments();}); })
            .observe(document.getElementById('desktop-main-content') || document.body, {childList:true,subtree:true});
    });
    document.documentElement.dataset.liveRefreshState = 'active';
    schedule();
})();
