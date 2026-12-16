import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';
import { openEntityMap } from '../../resources/js/lib/lum-entity-map.js';

function setup(t, type = 'workstation') {
    const calls = [];
    const page = { dataset: { workstation: '3101', displayId: '47' }, isConnected: true };
    const button = {
        attributes: new Map(),
        dataset: { plMap: type },
        isConnected: true,
        hasAttribute(key) { return this.attributes.has(key); },
        setAttribute(key, value) { this.attributes.set(key, value); },
        removeAttribute(key) { this.attributes.delete(key); },
    };
    const modal = {
        openPageStructureMap: context => calls.push(['map', context]),
    };
    globalThis.location = { href: 'https://remote.test/' + type + 's/' + (type === 'display' ? 47 : 3101) };
    globalThis.document = {
        body: { classList: { contains: name => name === 'theme-lum' } },
        getElementById: () => null,
        querySelector: selector => selector === '[data-hierarchy-modal-root]' ? {} : null,
    };
    const structure = { facility: { id: 1 }, workgroup: { id: 2 } };
    globalThis.window = {
        Alpine: { $data: () => modal },
        PerfectlumHierarchyModalLoader: { load: options => calls.push(['load', options]) },
        Perfectlum: { request: url => {
            calls.push(['request', url]);
            return { id: type === 'display' ? 47 : 3101, structure };
        } },
        notify: severity => calls.push(['notification', severity]),
    };
    t.after(() => {
        delete globalThis.window;
        delete globalThis.document;
        delete globalThis.location;
        delete globalThis.MutationObserver;
    });
    return { page, button, modal, calls, structure };
}

const startup = readFileSync(new URL('../../resources/views/common/partials/lum-map-startup.blade.php', import.meta.url),
    'utf8').split('<script>')[1].split('</script>')[0];

function beforeBundle(t, type) {
    const context = setup(t, type);
    const { page, button } = context;
    let capture, expire;
    button.closest = () => page;
    document.addEventListener = (_, handler) => { capture = handler; };
    document.removeEventListener = (_, handler) => { if (handler === capture) capture = null; };
    runInNewContext(startup, {
        document, window, location,
        setTimeout: fn => { expire = fn; },
        clearTimeout: () => { expire = null; },
    });
    return {
        ...context,
        click: () => capture?.({ target: { closest: () => button }, preventDefault() {} }),
        expire: () => expire?.(),
    };
}

for (const type of ['display', 'workstation']) {
    test(type + ' responds before the bundle is ready and opens exactly once on startup', async t => {
        const { button, calls, click, expire } = beforeBundle(t, type);
        click();
        click();
        assert.equal(button.hasAttribute('aria-busy'), true);
        assert.equal(button.dataset.liveEditing, 'true');
        assert.deepEqual(calls, []);
        let opened;
        window.takePendingLumMap((...args) => { opened = openEntityMap(...args); });
        await opened;
        click();
        expire();
        assert.deepEqual(calls.map(([kind]) => kind), ['load', 'request', 'map']);
        assert.equal(window.takePendingLumMap, undefined);
        assert.equal(button.hasAttribute('aria-busy'), false);
        assert.equal(button.dataset.liveEditing, undefined);
    });
}

test('an expired activation is cleared and navigation cancels any subsequent queued click', t => {
    const { button, calls, click, expire } = beforeBundle(t, 'display');
    click();
    expire();
    assert.equal(button.hasAttribute('aria-busy'), false);
    assert.equal(button.dataset.liveEditing, undefined);
    click();
    location.href += '?tab=log';
    window.takePendingLumMap(openEntityMap);
    assert.deepEqual(calls, [['notification', 'failed']]);
});

for (const type of ['workstation', 'display']) {
    for (const same of [true, false]) {
        test(type + ' during SPA loading ' + (same ? 'opens on the replacement header' : 'ignores another entity'), async t => {
            const { page, button, calls } = setup(t, type);
            const owner = { dataset: same ? { ...page.dataset } : { workstation: '8', displayId: '9' }, isConnected: true };
            const next = { ...button, attributes: new Map(), dataset: { plMap: type }, closest: () => owner };
            let busy = true, changed;
            const stage = { getAttribute: () => String(busy), querySelector: () => next };
            document.getElementById = id => id === 'desktop-page-stage' ? stage : null;
            globalThis.MutationObserver = class {
                constructor(fn) { changed = fn; }
                observe() {}
                disconnect() { changed = null; }
            };
            const opening = openEntityMap(page, button);
            await openEntityMap(page, button);
            assert.equal(button.hasAttribute('aria-busy'), true);
            assert.deepEqual(calls, []);
            page.isConnected = button.isConnected = busy = false;
            location.href += '?tab=history';
            changed();
            await opening;
            assert.equal(changed, null);
            assert.deepEqual(calls.map(([kind]) => kind), same ? ['load', 'request', 'map'] : []);
            if (same) assert.equal(calls.at(-1)[1].button, next);
            assert.equal(next.hasAttribute('aria-busy'), false);
            assert.equal(button.hasAttribute('aria-busy'), false);
        });
    }
}

for (const [type, id] of [['workstation', 3101], ['display', 47]]) {
    test(type + ' uses one quiet map load for the selected entity, including on double click', async t => {
        const { page, button, calls, structure } = setup(t, type);
        await Promise.all([openEntityMap(page, button), openEntityMap(page, button)]);
        assert.deepEqual(calls, [
            ['load', { quiet: true }],
            ['request', '/api/' + type + '-modal/' + id],
            ['map', { type, id, structure, button }],
        ]);
        assert.equal(button.hasAttribute('aria-busy'), false);
        assert.equal(button.dataset.liveEditing, undefined);
    });
}

test('a late response cannot open a map after SPA navigation or on top of settings', async t => {
    const { page, button, calls, modal } = setup(t);
    const pending = openEntityMap(page, button);
    page.isConnected = false;
    await pending;
    page.isConnected = true;
    modal.isOpen = true;
    await openEntityMap(page, button);
    assert.equal(calls.filter(([kind]) => kind === 'map').length, 0);
    assert.equal(button.hasAttribute('aria-busy'), false);
});

test('a failed or mismatched request leaves the control usable without showing unrelated data', async t => {
    const { page, button, calls } = setup(t);
    window.Perfectlum.request = async () => { throw new Error('Not found'); };
    await openEntityMap(page, button);
    window.Perfectlum.request = async () => ({ id: 999, structure: {} });
    await openEntityMap(page, button);
    assert.deepEqual(calls.map(([kind]) => kind), ['load', 'notification', 'load', 'notification']);
    assert.equal(button.hasAttribute('aria-busy'), false);
    assert.equal(button.dataset.liveEditing, undefined);
});

test('a non-Lum page cannot open the PerfectLum map', async t => {
    const { page, button, calls } = setup(t);
    document.body.classList.contains = () => false;
    await openEntityMap(page, button);
    assert.deepEqual(calls, []);
});
