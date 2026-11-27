import { GridStack } from 'gridstack';
import 'gridstack/dist/gridstack.min.css';

const DESKTOP_QUERY = '(min-width: 1051px)';
const mounted = new WeakMap();

function mountDashboardLayout(root = document.querySelector('[data-my-dashboard]')) {
    if (!root || mounted.has(root)) return;
    const element = root.querySelector('[data-dashboard-grid]');
    if (!element) return;

    const arrangeButton = document.querySelector('[data-layout-arrange]');
    const actions = document.querySelector('[data-arrange-actions]');
    const cancelButton = document.querySelector('[data-layout-cancel]');
    const saveButton = document.querySelector('[data-layout-save]');
    const error = root.querySelector('[data-dashboard-error]');
    const status = root.querySelector('[data-layout-status]');
    const media = window.matchMedia(DESKTOP_QUERY);
    let grid = null;
    let arranging = false;
    let saving = false;
    let snapshot = null;
    let disposed = false;
    let pressedHandle = null;

    const getLayout = () => {
        if (!grid) return [];
        return grid.engine.nodes.map(node => ({
            id: String(node.id || node.el?.dataset.widgetId || ''),
            x: node.x, y: node.y, w: node.w, h: node.h,
        })).sort((a, b) => a.id.localeCompare(b.id));
    };
    const showError = message => {
        error.textContent = message;
        error.hidden = false;
        error.focus();
    };
    const setArranging = enabled => {
        arranging = enabled;
        root.toggleAttribute('data-arranging', enabled);
        arrangeButton.hidden = enabled;
        actions.hidden = !enabled;
        if (grid) {
            grid.enableMove(enabled);
            grid.enableResize(enabled);
        }
    };
    const cancel = () => {
        if (saving) return;
        if (snapshot && grid) grid.load(snapshot, false);
        snapshot = null;
        setArranging(false);
        error.hidden = true;
        status.textContent = 'Dashboard layout changes cancelled.';
        arrangeButton.focus();
    };
    const initGrid = () => {
        if (grid || !media.matches) return;
        grid = GridStack.init({
            column: 12,
            cellHeight: root.matches('[data-dashboard-page]') ? 72 : 80,
            margin: root.matches('[data-dashboard-page]') ? 6.3 : 7,
            float: true,
            animate: true,
            alwaysShowResizeHandle: true,
            disableDrag: true,
            disableResize: true,
            draggable: { handle: '[data-layout-handle]' },
            resizable: { handles: 'se' },
        }, element);
        // The grid is active for layout, while interactions are available only in Arrange mode.
        root.dashboardGrid = grid;
    };
    const syncViewport = () => {
        if (disposed) return;
        if (media.matches) {
            initGrid();
        } else if (grid && !saving) {
            if (arranging) cancel();
            grid.destroy(false);
            grid = null;
            root.dashboardGrid = null;
        }
    };
    const onArrange = () => {
        if (!grid || saving) return;
        error.hidden = true;
        snapshot = getLayout();
        setArranging(true);
        status.textContent = 'Arrange mode. Drag a handle to move a widget, or use arrow keys. Hold Shift and use arrow keys to resize.';
        element.querySelector('[data-layout-handle]')?.focus();
    };
    const onSave = async () => {
        if (!grid || !arranging || saving || !media.matches) return;
        const layout = getLayout();
        const visibleIds = Array.from(element.querySelectorAll('[data-widget-id]'), item => item.dataset.widgetId);
        if (layout.length !== visibleIds.length || layout.some(item => !item.id || !visibleIds.includes(item.id))) {
            showError('The widget layout could not be read. Please reload and try again.');
            return;
        }
        saving = true;
        grid.enableMove(false);
        grid.enableResize(false);
        saveButton.disabled = true;
        cancelButton.disabled = true;
        saveButton.textContent = 'Saving…';
        error.hidden = true;
        try {
            const response = await fetch(element.dataset.layoutUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': element.dataset.csrf,
                },
                body: JSON.stringify({ operation: 'layout', layout }),
            });
            if (!response.ok) {
                const payload = await response.json().catch(() => null);
                const messages = Object.values(payload?.errors || {}).flat().filter(Boolean);
                throw new Error(messages.join(' ') || payload?.message || 'Unable to save the dashboard layout.');
            }
            if (response.redirected || !(response.headers.get('content-type') || '').includes('application/json')) {
                throw new Error('Your session may have expired. Please reload and sign in again.');
            }
            await response.json();
            grid.engine.nodes
                .slice()
                .sort((a, b) => a.y - b.y || a.x - b.x)
                .forEach(node => { if (node.el) element.appendChild(node.el); });
            snapshot = null;
            setArranging(false);
            status.textContent = 'Dashboard layout saved.';
            arrangeButton.focus();
        } catch (reason) {
            showError(reason.message || 'Unable to save the dashboard layout. Please try again.');
        } finally {
            saving = false;
            if (arranging && grid) {
                grid.enableMove(true);
                grid.enableResize(true);
            }
            saveButton.disabled = false;
            cancelButton.disabled = false;
            saveButton.textContent = 'Save layout';
            if (!media.matches) syncViewport();
        }
    };
    const onHandleKeydown = event => {
        const handle = event.target.closest('[data-layout-handle]');
        if (!handle || !arranging || saving || !grid) return;
        const delta = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[event.key];
        if (!delta) return;
        event.preventDefault();
        const item = handle.closest('[data-widget-id]');
        const node = item?.gridstackNode;
        if (!node) return;
        if (event.shiftKey) {
            const w = Math.max(3, Math.min(12 - node.x, node.w + delta[0]));
            const h = Math.max(3, Math.min(12, node.h + delta[1]));
            grid.update(item, { w, h });
        } else {
            const x = Math.max(0, Math.min(12 - node.w, node.x + delta[0]));
            const y = Math.max(0, Math.min(500, node.y + delta[1]));
            grid.update(item, { x, y });
        }
        handle.setAttribute('aria-description', `Column ${item.gridstackNode?.x + 1}, row ${item.gridstackNode?.y + 1}, width ${item.gridstackNode?.w}, height ${item.gridstackNode?.h}`);
    };
    const onPointerDown = event => {
        if (!arranging || saving) return;
        pressedHandle = event.target.closest('[data-layout-handle]');
    };
    const onPointerUp = () => {
        const handle = pressedHandle;
        pressedHandle = null;
        if (!handle) return;
        // GridStack's drag controller can leave focus on body after a click or drag.
        requestAnimationFrame(() => {
            if (arranging && !saving && handle.isConnected) handle.focus({ preventScroll: true });
        });
    };
    const cleanup = () => {
        if (disposed) return;
        disposed = true;
        arrangeButton.removeEventListener('click', onArrange);
        cancelButton.removeEventListener('click', cancel);
        saveButton.removeEventListener('click', onSave);
        element.removeEventListener('keydown', onHandleKeydown);
        element.removeEventListener('pointerdown', onPointerDown, true);
        window.removeEventListener('pointerup', onPointerUp);
        window.removeEventListener('pointercancel', onPointerUp);
        media.removeEventListener('change', syncViewport);
        observer.disconnect();
        if (grid) grid.destroy(false);
        grid = null;
        root.dashboardGrid = null;
        mounted.delete(root);
    };
    const observer = new MutationObserver(() => {
        if (!root.isConnected) cleanup();
    });
    observer.observe(document.body, { childList: true, subtree: true });
    arrangeButton.addEventListener('click', onArrange);
    cancelButton.addEventListener('click', cancel);
    saveButton.addEventListener('click', onSave);
    element.addEventListener('keydown', onHandleKeydown);
    element.addEventListener('pointerdown', onPointerDown, true);
    window.addEventListener('pointerup', onPointerUp);
    window.addEventListener('pointercancel', onPointerUp);
    media.addEventListener('change', syncViewport);
    mounted.set(root, cleanup);
    root.dashboardLayoutCleanup = cleanup;
    syncViewport();
}

window.dashboardLayoutMount = mountDashboardLayout;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => mountDashboardLayout(), { once: true });
} else {
    mountDashboardLayout();
}
