const menuSelector = '#desktop-sidebar-shell [data-sidebar-hover-label]';

let flyout = null;
let activeMenu = null;
let showFrame = 0;

function getFlyout() {
    if (flyout) return flyout;

    flyout = document.createElement('div');
    flyout.className = 'sidebar-hover-label';
    flyout.setAttribute('aria-hidden', 'true');
    document.body.appendChild(flyout);
    return flyout;
}

function hideFlyout() {
    if (showFrame) cancelAnimationFrame(showFrame);
    showFrame = 0;
    activeMenu = null;
    flyout?.classList.remove('is-visible');
}

function showFlyout(menu) {
    const sidebar = menu.closest('#desktop-sidebar-shell');
    if (window.innerWidth < 1024 || sidebar?.dataset.collapsed !== 'true') {
        hideFlyout();
        return;
    }

    const bounds = menu.getBoundingClientRect();
    if (!bounds.width || !bounds.height) return;

    const zoom = Number.parseFloat(getComputedStyle(document.body).zoom) || 1;
    const label = getFlyout();
    const isNewMenu = activeMenu !== menu;

    activeMenu = menu;
    label.textContent = menu.dataset.sidebarHoverLabel || '';
    label.style.left = `${(bounds.right - 14) / zoom}px`;
    label.style.top = `${bounds.top / zoom}px`;
    label.style.height = `${bounds.height / zoom}px`;

    if (isNewMenu) {
        label.classList.remove('is-visible');
        if (showFrame) cancelAnimationFrame(showFrame);
        showFrame = requestAnimationFrame(() => {
            showFrame = requestAnimationFrame(() => {
                if (activeMenu === menu) label.classList.add('is-visible');
                showFrame = 0;
            });
        });
    }
}

document.addEventListener('pointerover', (event) => {
    if (event.pointerType === 'touch') return;
    const menu = event.target.closest?.(menuSelector);
    if (menu && !menu.contains(event.relatedTarget)) showFlyout(menu);
});

document.addEventListener('pointerout', (event) => {
    const menu = event.target.closest?.(menuSelector);
    if (menu && !menu.contains(event.relatedTarget)) hideFlyout();
});

document.addEventListener('focusin', (event) => {
    const menu = event.target.closest?.(menuSelector);
    if (menu) showFlyout(menu);
});

document.addEventListener('focusout', (event) => {
    const menu = event.target.closest?.(menuSelector);
    if (menu && !menu.contains(event.relatedTarget)) hideFlyout();
});

document.addEventListener('click', hideFlyout, true);
document.addEventListener('scroll', () => {
    if (activeMenu && document.activeElement === activeMenu) {
        showFlyout(activeMenu);
    } else {
        hideFlyout();
    }
}, true);
window.addEventListener('resize', hideFlyout);
