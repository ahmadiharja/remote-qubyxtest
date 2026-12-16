import assert from 'node:assert/strict';
import { test } from 'node:test';
import { openDesktopLink, revealDesktopContent } from '../../resources/js/lib/lum-desktop-navigation.js';

function setup(t) {
    globalThis.window = {
        location: new URL('https://remote.test/displays-scheduler'),
        matchMedia: () => ({ matches: false }),
    };
    t.after(() => { delete globalThis.window; });
}

test('Scheduler and search links use the router and preserve the selected display', async t => {
    setup(t);
    const requests = [];
    const navigate = async url => requests.push(url);
    window.PerfectlumModalNavigation = { openUrl: url => new URL(url).searchParams.has('modal_id') };
    await openDesktopLink('/histories-reports?display_id=47#history', navigate);
    await openDesktopLink('/history-reports?modal_type=history&modal_id=19', navigate);
    await openDesktopLink('/displays/47?tab=log', navigate);
    await openDesktopLink('https://other.test/histories-reports', navigate);
    assert.deepEqual(requests, [
        'https://remote.test/history-reports?display_id=47#history',
        'https://remote.test/displays/47?tab=log',
        'https://other.test/histories-reports',
    ]);
    assert.equal(window.location.pathname, '/displays-scheduler');
});

test('A rejected page fetch retains the normal navigation fallback', async t => {
    setup(t);
    await openDesktopLink('/due-tasks', async () => { throw new Error('Offline'); });
    assert.equal(window.location.pathname, '/due-tasks');
});

test('Detail navigation fades only the tab body, skipping refresh, history and reduced motion', t => {
    setup(t);
    const calls = [];
    const body = { animate: frames => calls.push(frames) };
    const content = {
        querySelector: selector => selector === '.pl-entity-detail .pl-entity-body' ? body : null,
        animate: () => assert.fail('Sticky header should stay still'),
    };
    revealDesktopContent(content, {});
    revealDesktopContent(content, { preserveScroll: true });
    revealDesktopContent(content, { fromHistory: true });
    window.matchMedia = query => ({ matches: query === '(prefers-reduced-motion: reduce)' });
    revealDesktopContent(content, {});
    assert.deepEqual(calls, [[{ opacity: 0.9 }, { opacity: 1 }]]);
});
