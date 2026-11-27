// Each header owns its listener; Alpine removes it when the SPA replaces the shell.
window.appFullscreen = () => ({
    active: false,
    available: false,
    busy: false,
    error: '',

    init() {
        this.onFullscreenChange = () => this.sync();
        document.addEventListener('fullscreenchange', this.onFullscreenChange);
        this.sync();
    },

    destroy() {
        document.removeEventListener('fullscreenchange', this.onFullscreenChange);
    },

    sync() {
        this.active = Boolean(document.fullscreenElement);
        this.available = Boolean(document.fullscreenEnabled
            && document.documentElement.requestFullscreen
            && document.exitFullscreen);
    },

    async toggle() {
        if (this.busy || !this.available) return;

        this.busy = true;
        this.error = '';
        try {
            // Call directly from the click to preserve the browser's user activation.
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                await document.documentElement.requestFullscreen();
            }
        } catch {
            this.error = this.$root.dataset.fullscreenError;
        } finally {
            this.sync();
            this.busy = false;
        }
    },
});
