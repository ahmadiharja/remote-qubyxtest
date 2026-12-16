import { openEntityMap } from './lum-entity-map';

// One persistent desktop shell serves both detail pages, including Back and Forward.
function observeDetail() {
    const main = document.getElementById('desktop-main-content');
    const scroll = document.getElementById('desktop-scroll-area');
    if (!main || !scroll || !document.body.classList.contains('theme-lum')) return;

    let current;
    const size = new ResizeObserver(([entry]) => {
        if (entry.target !== current) return;
        scroll.style.setProperty('--pl-sticky-height', current.offsetHeight + 'px');
        const tabs = current.querySelector('.pl-folder-tabs');
        const active = tabs?.querySelector('[aria-current="page"]');
        if (!active) return;
        const inset = 15;
        const left = active.offsetLeft - tabs.scrollLeft;
        const right = left + active.offsetWidth;
        if (left < inset) tabs.scrollLeft += left - inset;
        else if (right > tabs.clientWidth - inset) tabs.scrollLeft += right - tabs.clientWidth + inset;
    });
    const bind = () => {
        const next = main.querySelector('.pl-entity-detail .pl-entity-header');
        if (current === next) return;
        size.disconnect();
        scroll.style.removeProperty('--pl-sticky-height');
        current = next;
        if (current) size.observe(current);
    };
    new MutationObserver(bind).observe(main, { childList: true, subtree: true });
    bind();
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', observeDetail, { once: true });
else observeDetail();

function filterTimeline(dialog, filter) {
    for (const item of dialog.querySelectorAll('[data-pl-kind]')) {
        item.setAttribute('aria-pressed', String(item.dataset.plKind === filter));
    }
    for (const row of dialog.querySelectorAll('[data-pl-timeline]')) {
        row.hidden = filter !== 'all' && row.dataset.plTimeline !== filter;
    }
    dialog.querySelector('.pl-task-empty').hidden = !!dialog.querySelector('[data-pl-timeline]:not([hidden])');
    dialog.querySelector('.pl-task-stream').scrollTop = 0;
}

document.addEventListener('click', event => {
    const root = event.target.closest('.pl-entity-detail');
    if (!root || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
    const map = event.target.closest('[data-pl-map]');
    if (map) {
        event.preventDefault();
        void openEntityMap(root, map);
        return;
    }
    const trigger = root.querySelector('[data-pl-all-tasks]');
    const dialog = root.querySelector('.pl-task-drawer');
    if (!trigger || !dialog) return;
    if (trigger.contains(event.target)) {
        event.preventDefault();
        dialog.dataset.liveEditing = 'true';
        dialog.addEventListener('close', () => { delete dialog.dataset.liveEditing; }, { once: true });
        dialog.showModal();
        filterTimeline(dialog, 'all');
        return;
    }
    if (!dialog.open || !dialog.contains(event.target)) return;
    const button = event.target.closest('button, a');
    if (button?.hasAttribute('data-pl-kind')) {
        filterTimeline(dialog, button.dataset.plKind);
    } else if (button?.hasAttribute('data-pl-inspect')) {
        dialog.close();
        window.TaskInformation.open(button.dataset.plInspect, button.dataset.taskKind, trigger);
    } else if (button || (event.target === dialog && event.clientX < dialog.getBoundingClientRect().left)) {
        dialog.close();
    }
}, true);

// The regular delegated listener is now responsible for all subsequent clicks.
if (document.body.classList.contains('theme-lum')) window.takePendingLumMap?.(openEntityMap);
