import {
    Chart, BarController, LineController, BarElement, LineElement, PointElement,
    CategoryScale, LinearScale, Tooltip, Filler,
} from 'chart.js';

Chart.register(BarController, LineController, BarElement, LineElement, PointElement,
    CategoryScale, LinearScale, Tooltip, Filler);

const palette = { passed: '#269c87', failed: '#df6981', other: '#dfb15b', line: '#387ce1' };
const number = new Intl.NumberFormat('en-US', { maximumFractionDigits: 1 });
const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

function configuration(canvas, input) {
    const outcomes = input.kind === 'outcomes';
    const runtime = input.kind === 'runtime';
    const points = input.points;
    const style = getComputedStyle(canvas);
    const font = { family: style.fontFamily, size: parseFloat(style.fontSize), weight: '400' };
    const muted = style.getPropertyValue('--type-color-muted').trim() || '#5f6f85';
    const compact = canvas.parentElement.clientWidth < 420;
    const ticks = { color: muted, font, padding: 8, maxTicksLimit: compact ? 4 : 6 };
    const axis = {
        border: { display: false },
        grid: { color: '#edf1f6', drawTicks: false },
        ticks: { ...ticks, maxTicksLimit: 5 },
    };
    const dataset = (label, key, color) => ({
        type: 'bar', label, data: points.map(point => Number(point[key]) || 0),
        backgroundColor: points.map(point => input.selected && point.key !== input.selected ? `${color}55` : color),
        hoverBackgroundColor: color, borderRadius: 0, borderWidth: 0, borderSkipped: false,
        maxBarThickness: compact ? 24 : 32, categoryPercentage: .7, barPercentage: .92,
        stack: 'runs', yAxisID: 'runs', order: 2,
    });
    const line = {
        type: 'line', label: outcomes ? 'Pass rate' : runtime ? 'Reported hours' : input.label,
        data: points.map(point => Number(outcomes ? point.passRate : point.value)),
        borderColor: palette.line, borderWidth: 2, tension: .28,
        cubicInterpolationMode: 'monotone', pointRadius: context => !outcomes && context.dataIndex === points.length - 1 ? 3 : 0,
        pointHoverRadius: 5, pointHitRadius: 12, pointBorderWidth: 2,
        pointBackgroundColor: palette.line, pointBorderColor: '#fff',
        yAxisID: outcomes ? 'rate' : 'value', order: 1,
        fill: !outcomes,
        backgroundColor: context => {
            const { chart } = context;
            if (!chart.chartArea) return 'rgba(56,124,225,.08)';
            const gradient = chart.ctx.createLinearGradient(0, chart.chartArea.top, 0, chart.chartArea.bottom);
            gradient.addColorStop(0, 'rgba(56,124,225,.17)');
            gradient.addColorStop(1, 'rgba(56,124,225,.005)');
            return gradient;
        },
    };
    const values = points.map(point => Number(point.value)).filter(Number.isFinite);
    const unit = runtime ? 'h' : input.unit || '';
    return {
        type: outcomes ? 'bar' : 'line',
        data: {
            labels: points.map(point => point.label),
            datasets: outcomes ? [dataset('Passed', 'passed', palette.passed), dataset('Failed', 'failed', palette.failed), dataset('Skipped / cancelled', 'other', palette.other), line] : [line],
        },
        options: {
            // A delayed resize can outlive an Alpine canvas when the display changes.
            responsive: true, maintainAspectRatio: false, resizeDelay: 0,
            // A pane can be hidden or resized while its charts are mounting.
            // Render the complete evidence immediately rather than stopping a
            // line partway through its reveal when the user changes tabs.
            animation: false,
            interaction: { mode: 'index', intersect: false },
            layout: { padding: { top: 8, right: 4 } },
            onClick: (_, elements) => {
                if (outcomes && elements.length) input.select?.(points[elements[0].index]);
            },
            onHover: (_, elements) => { canvas.style.cursor = outcomes && elements.length ? 'pointer' : 'default'; },
            plugins: {
                tooltip: {
                    backgroundColor: '#ffffff', titleColor: '#26354f', bodyColor: muted,
                    borderColor: '#dfe6f0', borderWidth: 1, cornerRadius: 8, padding: 12,
                    titleFont: { ...font, weight: '500' }, bodyFont: font,
                    titleMarginBottom: 8, bodySpacing: 6, caretSize: 5,
                    usePointStyle: true, boxWidth: 6, boxHeight: 6,
                    callbacks: {
                        title: items => {
                            const point = points[items[0]?.dataIndex];
                            return point?.rangeLabel || point?.fullLabel || point?.label || '';
                        },
                        label: item => `${item.dataset.label}: ${number.format(item.parsed.y)}${item.dataset.yAxisID === 'rate' ? '%' : outcomes ? '' : unit ? ` ${unit}` : ''}`,
                    },
                },
            },
            scales: {
                x: { border: { display: false }, grid: { display: false }, stacked: outcomes,
                    ticks: { ...ticks, maxRotation: 0, minRotation: 0, autoSkip: true }, offset: outcomes },
                ...(outcomes ? {
                    runs: { ...axis, position: 'left', stacked: true, beginAtZero: true,
                        suggestedMax: Math.max(3, ...points.map(point => Number(point.total) || 0)) + 1,
                        ticks: { ...axis.ticks, precision: 0 },
                        title: { display: true, text: 'Runs', color: muted, font } },
                    rate: { ...axis, position: 'right', min: 0, max: 100,
                        grid: { display: false }, ticks: { ...ticks, maxTicksLimit: 3, callback: value => `${value}%` } },
                } : {
                    value: { ...axis, grace: '12%',
                        ticks: { ...axis.ticks, callback: value => `${number.format(value)}${runtime ? ' h' : ''}` },
                        suggestedMin: values.length ? Math.min(...values) * .97 : 0,
                        suggestedMax: values.length ? Math.max(...values) * 1.03 : 1 },
                }),
            },
        },
    };
}

export function mountDisplayChart(canvas, input) {
    const chart = new Chart(canvas, configuration(canvas, input));
    let signature = JSON.stringify([input.points, input.selected]);
    return {
        update(next) {
            const nextSignature = JSON.stringify([next.points, next.selected]);
            if (nextSignature !== signature) {
                const config = configuration(canvas, next);
                chart.data = config.data;
                chart.options = config.options;
                chart.update(reducedMotion() ? 'none' : undefined);
                signature = nextSignature;
            }
            chart.resize();
        },
        pause() { chart.stop(); chart.setActiveElements([]); chart.tooltip?.setActiveElements([], { x: 0, y: 0 }); },
        destroy() { chart.destroy(); },
    };
}
