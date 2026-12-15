// Live refresh replaces the inside of the display workspace. Store the operator's
// selection on the surviving root, scoped to that display and this page only.
class DisplayTrends extends HTMLElement {
    connectedCallback() {
        const page = this.closest('.lum-display-workspace[data-display-id]');
        if (!page) return;
        const buttons = this.querySelectorAll('[data-ld-metric]');
        const charts = this.querySelectorAll('[data-trend]');
        const select = metric => {
            for (const button of buttons) {
                button.setAttribute('aria-pressed', String(button.dataset.ldMetric === metric));
            }
            for (const chart of charts) chart.hidden = chart.dataset.trend !== metric;
        };
        if (page.dataset.selectedTrend) select(page.dataset.selectedTrend);
        for (const button of buttons) {
            button.onclick = () => {
                page.dataset.selectedTrend = button.dataset.ldMetric;
                select(page.dataset.selectedTrend);
            };
        }
    }
}

if (!customElements.get('pl-display-trends')) customElements.define('pl-display-trends', DisplayTrends);
