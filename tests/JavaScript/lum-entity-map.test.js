import assert from 'node:assert/strict';
import { test } from 'node:test';
import { openEntityMap } from '../../resources/js/lib/lum-entity-map.js';

function setup(t, type = 'workstation') {
    const calls = [];
    const page = { dataset: { workstation: '3101', displayId: '47' }, isConnected: true };
    const attributes = new Map();
    const button = {
        dataset: { plMap: type },
        isConnected: true,
        hasAttribute: key => attributes.has(key),
        setAttribute: (key, value) => attributes.set(key, value),
        removeAttribute: key => attributes.delete(key),
    };
    const modal = {
        openPageStructureMap: context => calls.push(['map', context]),
    };
    globalThis.location = { href: 'https://remote.test/' + type + 's/' + (type === 'display' ? 47 : 3101) };
    globalThis.document = {
        body: { classList: { contains: name => name === 'theme-lum' } },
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
    });
    return { page, button, modal, calls, structure };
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
