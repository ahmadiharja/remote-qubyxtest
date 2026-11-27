import { Chart, LineController, BarController, LineElement, BarElement, PointElement, LinearScale, CategoryScale, Tooltip, Legend } from 'chart.js';
import { normalizeInvestigationGraph, investigationChartConfig } from './investigation-chart-config';

Chart.register(LineController, BarController, LineElement, BarElement, PointElement, LinearScale, CategoryScale, Tooltip, Legend);

// Reuse the report/modal chart configuration. Rendering is browser-side; no server worker.
async function prepare(report, options) {
    const sizes = { A4: [595.28, 841.89], A3: [841.89, 1190.55], Letter: [612, 792] };
    const grids = { '2x3': [2, 3], '1x2': [1, 2], '2x2': [2, 2] };
    const [short, long] = sizes[options.paper || 'A4'];
    const landscape = (options.orientation || 'landscape') === 'landscape';
    const [width, height] = landscape ? [long, short] : [short, long];
    const scale = width / (landscape ? 841.89 : 595.28);
    const sidebar = (landscape ? 257 : 205.6) * scale;
    const [columns, rows] = grids[options.grid || '2x3'];
    const gap = 9 * scale;
    const canvasWidth = Math.round(((width - sidebar - 46 * scale - (columns - 1) * gap) / columns - 16 * scale) * 4 / 3);
    const canvasHeight = Math.round(((height - 71.28 * scale - (rows - 1) * gap) / rows - 32 * scale) * 4 / 3);
    await document.fonts.load('12px "PerfectLum Report"');
    const charts = {};
    for (const [sectionIndex, section] of (report.sections || []).entries()) {
        for (const [graphIndex, raw] of (section.graphs || []).entries()) {
            const graph = normalizeInvestigationGraph(raw);
            if (!graph) continue;
            if (Object.keys(charts).length >= 32) throw new Error('This report contains too many charts for one PDF export.');
            const canvas = document.createElement('canvas');
            canvas.width = canvasWidth; canvas.height = canvasHeight;
            canvas.setAttribute('aria-hidden', 'true');
            canvas.style.cssText = 'position:fixed;left:-10000px;top:0;pointer-events:none;';
            document.body.append(canvas);
            let chart;
            try {
                const config = investigationChartConfig(graph, '"PerfectLum Report", Inter, sans-serif');
                Object.assign(config.options, { responsive: false, animation: false, devicePixelRatio: Math.min(3, 2400 / Math.max(canvasWidth, canvasHeight)) });
                config.options.plugins.tooltip.enabled = false;
                config.options.plugins.legend.labels.font.size = 10;
                config.options.plugins.legend.labels.padding = 12;
                // Draw the solid red correction first, then the green/blue dashes.
                // Chart.js draws equal-order datasets in reverse index order.
                for (const dataset of config.data.datasets) {
                    const order = {'red correction':3,'green correction':2,'blue correction':1}[dataset.label.toLowerCase().trim()];
                    if (order) dataset.order = order;
                }
                config.options.plugins.legend.labels.sort = (a,b) => a.datasetIndex-b.datasetIndex;
                if (graph.type === 'hist') config.options.scales.x.ticks.callback = function(value) { return this.getLabelForValue(value); };
                for (const axis of Object.values(config.options.scales)) axis.ticks.font = { family: '"PerfectLum Report", Inter, sans-serif', size: 9.5, weight: '400' };
                config.plugins = [{ id: 'pdfWhiteBackground', beforeDraw(instance) {
                    const ctx = instance.ctx; ctx.save(); ctx.globalCompositeOperation = 'destination-over';
                    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, instance.width, instance.height); ctx.restore();
                } }];
                chart = new Chart(canvas, config);
                chart.update('none');
                charts[`${sectionIndex}:${graphIndex}`] = canvas.toDataURL('image/png');
            } finally { chart?.destroy(); canvas.remove(); }
        }
    }
    return charts;
}

window.PerfectlumReportPdfCharts = { prepare, version: Chart.version };
