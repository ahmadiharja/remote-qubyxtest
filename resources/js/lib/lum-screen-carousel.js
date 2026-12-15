// Each SPA or live refresh gets a fresh element. The outer workstation survives live refreshes.
class ScreenCarousel extends HTMLElement {
    connectedCallback() {
        if (!this.classList.contains('ws-carousel')) return;
        this.setup = requestAnimationFrame(() => this.mount());
    }

    disconnectedCallback() {
        cancelAnimationFrame(this.setup);
        this.resize?.disconnect();
        this.listeners?.abort();
    }

    mount() {
        const viewport = this.querySelector('.ws-screens');
        const screens = [...viewport.children];
        const prev = this.querySelector('.ws-slide-prev');
        const next = this.querySelector('.ws-slide-next');
        const position = this.querySelector('.ws-position');
        const workspace = this.closest('.lum-workstation-workspace');
        const last = screens.length - 1;
        const saved = screens.findIndex(item => item.dataset.screen === workspace.dataset.focusScreen);
        let current = saved < 0 ? Math.floor(last / 2) : saved;
        let step = 0;
        this.listeners = new AbortController();
        const { signal } = this.listeners;

        const update = () => {
            if (!step) return;
            const offset = viewport.scrollLeft / step;
            current = Math.min(last, Math.max(0, Math.round(offset)));
            for (const [index, screen] of screens.entries()) {
                const distance = Math.min(2, Math.abs(index - offset));
                screen.style.setProperty('--distance', distance.toFixed(3));
            }
            prev.disabled = current === 0;
            next.disabled = current === last;
            const key = screens[current].dataset.screen;
            if (position.dataset.key !== key) {
                workspace.dataset.focusScreen = position.dataset.key = key;
                position.textContent = (current + 1) + ' / ' + screens.length;
                const label = screens[current].querySelector('strong').textContent;
                const serial = screens[current].querySelector('small').textContent;
                position.setAttribute('aria-label', [position.textContent, label, serial].join(' · '));
            }
        };
        const go = (index, instant = false) => {
            const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
            viewport.scrollTo({ left: step * Math.max(0, Math.min(last, index)),
                behavior: instant || reduced ? 'instant' : 'smooth' });
        };
        const measure = () => {
            // Use layout pixels throughout. The desktop shell may be zoomed independently.
            const size = (viewport.scrollWidth - viewport.clientWidth) / last;
            if (!size || size === step) return;
            step = size;
            go(current, true);
            update();
        };
        this.resize = new ResizeObserver(measure);
        this.resize.observe(viewport);
        this.resize.observe(screens[0]);
        measure();
        viewport.addEventListener('scroll', update, { passive: true, signal });
        prev.addEventListener('click', () => go(current - 1), { signal });
        next.addEventListener('click', () => go(current + 1), { signal });
        viewport.addEventListener('keydown', event => {
            if (event.altKey || event.metaKey || event.ctrlKey || event.shiftKey) return;
            const index = { ArrowRight: current + 1, ArrowLeft: current - 1, Home: 0, End: last }[event.key];
            if (index == null) return;
            event.preventDefault();
            viewport.focus({ preventScroll: true });
            go(index);
        }, { signal });
        viewport.addEventListener('focusin', event => {
            const item = event.target.closest('.ws-screen');
            if (item && event.target.matches(':focus-visible')) go(screens.indexOf(item), true);
        }, { signal });

        // Native horizontal scrolling handles swipes and touchpads. Release vertical wheels at either end.
        let lastTick = -Infinity;
        viewport.addEventListener('wheel', event => {
            if (event.ctrlKey || event.shiftKey || event.deltaX || !event.deltaY) return;
            const target = current + Math.sign(event.deltaY);
            if (target < 0 || target > last) return;
            event.preventDefault();
            if (event.timeStamp - lastTick < 260) return;
            lastTick = event.timeStamp;
            go(target);
        }, { passive: false, signal });
    }
}

if (!customElements.get('pl-screen-carousel')) customElements.define('pl-screen-carousel', ScreenCarousel);
