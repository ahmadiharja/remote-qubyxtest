// Only installed by PerfectLum's desktop shell. Keep modal deep links in their
// existing handler, and keep the display filter when resolving the legacy route.
export function openDesktopLink(href, navigate) {
    const url = new URL(href, window.location.href);
    if (url.origin === window.location.origin && url.pathname === '/histories-reports') {
        url.pathname = '/history-reports';
    }
    if (window.PerfectlumModalNavigation?.openUrl(url.href)) return;
    return navigate(url.href).catch(() => { window.location.href = url.href; });
}

// Do not wait for an animation to commit history or accept another click.
export function revealDesktopContent(content, { preserveScroll, fromHistory }) {
    if (preserveScroll || fromHistory || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const region = content.querySelector('.pl-entity-detail .pl-entity-body') || content;
    return region.animate?.([{ opacity: 0.9 }, { opacity: 1 }], { duration: 120, easing: 'ease-out' });
}
