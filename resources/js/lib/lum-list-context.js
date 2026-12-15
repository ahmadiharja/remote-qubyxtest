// Only the current table → detail → explicit return trip is retained, in this tab.
// Never put a search term in a detail URL or cache a row or an API response.
let origin;
const keys = {
    display: ['selectedWorkstationId', 'displaySearch', 'displayPage', 'sortKey', 'sortOrder'],
    workstation: ['workstationSearch', 'workstationPage', 'workstationSortKey', 'workstationSortDir'],
};

function plainClick(event) {
    return !event.defaultPrevented && !event.button && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
}

document.addEventListener('click', event => {
    if (!origin || !plainClick(event)) return;
    const link = event.target.closest('.pl-entity-detail a.ld-back-list');
    origin.returning = !!link && link.pathname === origin.list && location.pathname === origin.detail;
}, true);

window.addEventListener('popstate', () => { origin = null; });

window.Perfectlum.bindListContext = (kind, state, { tableBody, tableSearch }) => {
    const shell = document.body.dataset.desktopShellSignature;
    const main = document.getElementById('desktop-main-content');
    if (!shell || !main || !tableBody || !document.body.classList.contains('theme-lum')) return;
    const previous = origin;
    origin = null;
    const viewport = tableBody.closest('table').parentElement;
    const page = document.getElementById('desktop-scroll-area');

    tableBody.addEventListener('click', event => {
        if (!plainClick(event) || event.target.closest('button, input, select, textarea, [role="button"]')) return;
        const row = event.target.closest(`tr[data-action="open-${kind}-row"]`);
        const detail = row?.querySelector('a[href]')?.pathname;
        if (!detail) return;
        const fields = ['selectedFacilityId', 'selectedWorkgroupId', 'selectedStatus', ...keys[kind]];
        const entry = {
            shell, list: location.pathname, detail,
            filters: Object.fromEntries(fields.map(key => [key, state[key]])),
            top: viewport.scrollTop, left: viewport.scrollLeft, pageTop: page.scrollTop,
        };
        origin = entry;
        // The shell remounts the detail on tab changes. Keep the context only for that entity.
        const observer = new MutationObserver(() => {
            if (origin === entry && location.pathname === entry.detail) return;
            if (origin === entry && !(entry.returning && location.pathname === entry.list)) origin = null;
            observer.disconnect();
        });
        observer.observe(main, { childList: true });
    }, true);

    if (!previous?.returning || previous.shell !== shell || previous.list !== location.pathname) return;
    Object.assign(state, previous.filters);
    if (tableSearch) tableSearch.value = state[kind + 'Search'];
    return () => requestAnimationFrame(() => {
        if (!tableBody.isConnected) return;
        viewport.scrollTo(previous.left, previous.top);
        page.scrollTop = previous.pageTop;
    });
};
