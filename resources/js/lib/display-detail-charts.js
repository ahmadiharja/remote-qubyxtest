import Alpine from 'alpinejs';

let rendererModule;
const loadRenderer = () => rendererModule ||= import('./display-detail-chart-renderer');

// The renderer lives outside Alpine's reactive graph. Every x-if owns and
// disposes its canvas; hidden tabs defer rendering until they become visible.
Alpine.directive('display-chart', (element, { expression }, { effect, evaluateLater, cleanup }) => {
    const evaluate = evaluateLater(expression);
    let renderer;
    let pending;
    let disposed = false;
    let frame;
    let revision = 0;

    effect(() => evaluate((value) => {
        pending = {
            ...value,
            points: JSON.parse(JSON.stringify(value.points || [])),
        };
        const current = ++revision;
        cancelAnimationFrame(frame);
        if (!pending.active) {
            renderer?.pause();
            return;
        }
        frame = requestAnimationFrame(async () => {
            try {
                const module = await loadRenderer();
                if (disposed || current !== revision || !element.isConnected) return;
                renderer ||= module.mountDisplayChart(element, pending);
                renderer.update(pending);
                element.dataset.chartState = 'ready';
            } catch (error) {
                if (disposed) return;
                element.dataset.chartState = 'error';
                element.parentElement.querySelector('[data-chart-error]')?.removeAttribute('hidden');
                console.error('Display chart could not load', error);
            }
        });
    }));

    cleanup(() => {
        disposed = true;
        revision++;
        cancelAnimationFrame(frame);
        renderer?.destroy();
    });
});
