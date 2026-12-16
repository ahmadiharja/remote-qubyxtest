<script>
// A direct visit can paint the header before the deferred desktop bundle runs.
(() => {
    let pending;
    function clear() {
        if (!pending) return;
        clearTimeout(pending.timer);
        pending.button.removeAttribute('aria-busy');
        delete pending.button.dataset.liveEditing;
        pending = null;
    }
    function capture(event) {
        const button = event.target.closest?.('[data-pl-map]');
        const page = button?.closest('.pl-entity-detail');
        if (!page || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
        event.preventDefault();
        if (pending) return;
        button.setAttribute('aria-busy', 'true');
        button.dataset.liveEditing = 'true';
        const timer = setTimeout(() => {
            clear();
            window.notify?.('failed', 'Still loading the page. Please try Map again.');
        }, 20000);
        pending = { button, page, href: location.href, timer };
    }
    document.addEventListener('click', capture, true);
    window.takePendingLumMap = open => {
        document.removeEventListener('click', capture, true);
        delete window.takePendingLumMap;
        if (!pending) return;
        const { page, button, href } = pending;
        clear();
        if (page.isConnected && button.isConnected && location.href === href) open(page, button);
    };
})();
</script>
