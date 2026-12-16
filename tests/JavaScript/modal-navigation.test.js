import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { setImmediate as nextTurn } from 'node:timers/promises';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../../public/assets/modal-navigation.js', import.meta.url), 'utf8');
const edit = { type: 'workstation', id: 3101, tab: 'edit' };
const settings = { type: 'display', id: 47, tab: 'settings', settingsTab: 'asset' };

function shell({ path = '/workstations/3101', lum = true, editorLoaded = false } = {}) {
    const location = new URL(path, 'https://remote.test');
    const calls = [];
    const window = new EventTarget();
    const document = new EventTarget();
    let mounted = false;
    let autoOpen;
    document.body = { classList: { contains: name => lum && name === 'theme-lum' } };
    document.querySelector = selector => selector === '[data-hierarchy-modal-root]' && mounted;
    const installEditor = () => {
        window.PerfectlumWorkstationPatch = {};
        window.PerfectlumWorkstationEditor = {
            open: (id, options) => calls.push(['edit', id, options?.settingsTab]),
            close: () => calls.push(['close']),
        };
    };
    if (editorLoaded) installEditor();
    const loader = window.PerfectlumHierarchyModalLoader = {
        hasModal: () => mounted,
        async load({ quiet = false } = {}) {
            calls.push(['load', quiet]);
            mounted = true;
            this.editorReady ??= Promise.resolve().then(installEditor);
        },
    };
    window.MobileWorkstationModal = { open: id => calls.push(['mobile', id]) };
    window.notify = (type, message) => calls.push([type, message]);
    runInNewContext(script, {
        document, window, location, URL, CustomEvent,
        history: { replaceState: (_, __, url) => { location.href = url.href; } },
        MutationObserver: class { observe() {} },
        setTimeout: fn => { autoOpen = fn; },
    });
    const nav = window.PerfectlumModalNavigation;
    window.addEventListener('open-hierarchy', event => nav.routeSettings(event));
    window.addEventListener('open-hierarchy', ({ detail }) => {
        calls.push(['hierarchy', detail.type, detail.id, detail.tab, detail.settingsTab]);
    });
    const fire = (name, detail) => window.dispatchEvent(new CustomEvent(name, { detail }));
    return { calls, nav, loader, location, fire, autoOpen, installEditor, document };
}

test('Configure loads the editor quietly and never opens the old details panel', async () => {
    const { nav, calls, document } = shell();
    const link = { href: nav.url(edit), hasAttribute: () => false };
    document.closest = selector => selector === 'a[href]' && link;
    const click = new Event('click', { cancelable: true });
    click.button = 0;
    document.dispatchEvent(click);
    assert.equal(click.defaultPrevented, true);
    await nextTurn();
    assert.deepEqual(calls, [['load', true], ['edit', edit.id, undefined]]);
});

test('Workstations list and direct events reuse the editor and preserve settings options', async () => {
    const { fire, calls } = shell({ editorLoaded: true });
    fire('open-hierarchy', { ...edit, settingsTab: 'application' });
    await nextTurn();
    assert.deepEqual(calls, [['edit', edit.id, 'application']]);
});

test('Display settings open the selected tab exactly once without an intermediate pane', async () => {
    const { fire, calls } = shell();
    fire('open-hierarchy', settings);
    await nextTurn();
    assert.deepEqual(calls, [['load', true], ['hierarchy', 'display', settings.id, 'settings', 'asset']]);
});

test('A superseded or abandoned settings request cannot open an editor after loading', async () => {
    const { nav, loader, installEditor, calls, location } = shell();
    const pending = Promise.withResolvers();
    loader.editorReady = pending.promise.then(installEditor);
    const first = nav.open(edit);
    const second = nav.open({ ...edit, id: 15 });
    pending.resolve();
    await Promise.all([first, second]);
    assert.deepEqual(calls.filter(([type]) => type === 'edit'), [['edit', 15, undefined]]);
    const display = nav.open(settings);
    location.pathname = '/dashboard';
    await display;
    assert(!calls.some(([type]) => type === 'hierarchy'));
});

test('Back cancels a delayed editor even when the URL is unchanged', async () => {
    const { nav, loader, installEditor, fire, calls } = shell();
    const pending = Promise.withResolvers();
    loader.editorReady = pending.promise.then(installEditor);
    const open = nav.open(edit);
    fire('popstate');
    pending.resolve();
    await open;
    assert.deepEqual(calls, [['load', true]]);
});

test('Closing a bookmarked settings editor clears only its own modal parameters', async () => {
    const { fire, location, autoOpen, calls } = shell({
        path: '/workstations-management?scope=all&modal_type=workstation&modal_id=3101&modal_tab=edit',
    });
    autoOpen();
    await nextTurn();
    assert.deepEqual(calls, [['load', true], ['edit', edit.id, undefined]]);
    fire('workstation-editor-closed', { id: 15 });
    assert.equal(location.searchParams.get('modal_id'), String(edit.id));
    fire('workstation-editor-closed', { id: edit.id });
    assert.equal(location.search, '?scope=all');
});

test('Mobile, non-Lum and move actions retain their existing routes', async () => {
    const mobile = shell({ path: '/m/workstations' });
    await mobile.nav.open(edit);
    assert.deepEqual(mobile.calls, [['mobile', edit.id]]);
    const chroma = shell({ lum: false });
    await chroma.nav.open(edit);
    assert.deepEqual(chroma.calls, [['load', false], ['hierarchy', edit.type, edit.id, 'edit', undefined]]);
    const desktop = shell();
    await desktop.nav.open({ ...edit, tab: 'move' });
    assert.deepEqual(desktop.calls, [['load', false], ['hierarchy', edit.type, edit.id, 'move', undefined]]);
});
