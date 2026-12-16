const entityId = (page, type) => Number(type === 'display' ? page.dataset.displayId : page.dataset.workstation);

// A tab switch keeps the old header clickable but replaces it on commit.
// Wait for that swap, then bind the request and return focus to the new button.
function afterTabSwap(stage) {
    return new Promise((resolve, reject) => {
        const observer = new MutationObserver(() => {
            if (stage.getAttribute('aria-busy') === 'true') return;
            clearTimeout(timer);
            observer.disconnect();
            resolve();
        });
        const timer = setTimeout(() => {
            observer.disconnect();
            reject(new Error('Navigation timed out'));
        }, 20000);
        observer.observe(stage, { attributes: true, attributeFilter: ['aria-busy'] });
    });
}

// Both entity pages use the existing, permission-checked hierarchy payload.
// Loading the map must never push a view onto the legacy detail drawer stack.
export async function openEntityMap(page, button) {
    const type = button.dataset.plMap;
    const id = entityId(page, type);
    if (!['display', 'workstation'].includes(type) || !Number.isSafeInteger(id) || id < 1 ||
        !document.body.classList.contains('theme-lum') || button.hasAttribute('aria-busy')) return;

    let source = location.href;
    const active = () => page.isConnected && button.isConnected && location.href === source &&
        document.body.classList.contains('theme-lum');
    button.setAttribute('aria-busy', 'true');
    button.dataset.liveEditing = 'true';
    try {
        const stage = document.getElementById('desktop-page-stage');
        if (stage?.getAttribute('aria-busy') === 'true') {
            await afterTabSwap(stage);
            const next = stage.querySelector(`.pl-entity-detail [data-pl-map="${type}"]`);
            const owner = next?.closest('.pl-entity-detail');
            if (!owner || entityId(owner, type) !== id || !document.body.classList.contains('theme-lum')) return;
            if (next !== button) return openEntityMap(owner, next);
            source = location.href;
        }
        const [, detail] = await Promise.all([
            window.PerfectlumHierarchyModalLoader.load({ quiet: true }),
            window.Perfectlum.request(`/api/${type}-modal/${id}`),
        ]);
        if (!active()) return;
        const root = document.querySelector('[data-hierarchy-modal-root]');
        const modal = root && window.Alpine?.$data(root);
        if (!modal?.openPageStructureMap || !detail?.structure || Number(detail.id) !== id) {
            throw new Error('Map unavailable');
        }
        // A user may have opened a different editor while the lazy load was in flight.
        if (modal.isOpen || modal.historyReportOpen || document.querySelector('dialog[open], [data-workstation-editor]:not(.hidden)')) return;
        await modal.openPageStructureMap({ type, id, structure: detail.structure, button });
    } catch {
        if (active()) window.notify?.('failed', 'Unable to load the structure map. Please try again.');
    } finally {
        button.removeAttribute('aria-busy');
        delete button.dataset.liveEditing;
    }
}
