// Both entity pages use the existing, permission-checked hierarchy payload.
// Loading the map must never push a view onto the legacy detail drawer stack.
export async function openEntityMap(page, button) {
    const type = button.dataset.plMap;
    const id = Number(type === 'display' ? page.dataset.displayId : page.dataset.workstation);
    if (!['display', 'workstation'].includes(type) || !Number.isSafeInteger(id) || id < 1 ||
        !document.body.classList.contains('theme-lum') || button.hasAttribute('aria-busy')) return;

    const source = location.href;
    const active = () => page.isConnected && button.isConnected && location.href === source;
    button.setAttribute('aria-busy', 'true');
    button.dataset.liveEditing = 'true';
    try {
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
