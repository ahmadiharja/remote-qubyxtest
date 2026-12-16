// Only use readings and limits from this report. A workstation may have changed
// its calibration targets or the panel since the recorded measurement.
const key = value => String(value || '').toLowerCase().replace(/δ/g, 'delta').replace(/[^a-z0-9]/g, '');
const isNumber = value => typeof value === 'number' && Number.isFinite(value);
const temperatureKeys = ['temperature', 'colortemperature', 'colourtemperature'];
const deltaKeys = ['deltae2000ab', 'deltaeab2000', 'deltae2000'];
const units = { temperature: 'K', luminance: 'cd/m²' };
const chartKinds = {
    delta: ['ΔE 2000', 'DDL'],
    temperature: ['Colour temperature', 'DDL · K'],
    luminance: ['Luminance', 'DDL · cd/m²'],
    dicom: ['DICOM GSDF', ''],
    jnd: ['JND', ''],
    corrections: ['RGB corrections', 'DDL'],
};
function kindOf(graph) {
    const name = key(graph.name);
    if (temperatureKeys.includes(name)) return 'temperature';
    if (deltaKeys.includes(name)) return 'delta';
    return name;
}

export function headlineMetrics(sections) {
    const scores = sections.find(section => key(section.name) === 'targetresults')?.scores || [];
    const metrics = [
        ['Average ΔE', ['deltaeab2000average', 'deltae2000abaverage'], '', 2],
        ['Maximum ΔE', ['deltaeab2000max', 'deltae2000abmax'], '', 2],
        ['White point', ['colortemperature', 'colourtemperature'], 'K', 0],
        ['White luminance', ['resultmaxluminance'], 'cd/m²', 1],
        ['GSDF deviation', ['aapmgsdfdeviation'], '%', 2],
        ['Black luminance', ['resultminluminance'], 'cd/m²', 2],
    ];
    return metrics.flatMap(([label, keys, unit, precision]) => {
        const score = scores.find(item => keys.includes(key(item.name)));
        const reading = /^\s*(\d+(?:[.,]\d+)?)\s*(K|cd\s*\/\s*m[²2]|%)?(?:\s*\([^)]*\))?\s*$/i.exec(score?.measured || '');
        if (!reading) return [];
        const value = Number(reading[1].replace(',', '.'));
        const provided = reading[2]?.replace('²','2').replace(/\s/g, '').toLowerCase();
        if (!isNumber(value) || (provided && provided !== unit.replace('²','2').toLowerCase())) return [];
        return [{label, value:value.toFixed(precision), unit, failed:score.statusTone === 'danger'}];
    }).slice(0, 4);
}

// The client can sample "Before" at different DDLs. Never zip arrays or
// infer a missing sample from adjacent levels. 0 is a valid measurement.
export function readingRows(graphs) {
    const series = {};
    for (const graph of graphs) {
        const kind = kindOf(graph);
        if (!['luminance','temperature','delta'].includes(kind)) continue;
        for (const line of graph.lines || []) {
            const name = key(line.name);
            const after = ['after','measured','result','actual'].includes(name);
            let column;
            if (kind === 'luminance') {
                if (name === 'target') column = 'target';
                if (name === 'before') column = 'before';
                if (after) column = 'measured';
            } else if (after || (graph.lines.length === 1 &&
                (!name || name === key(graph.name) || name === 'deltae' || name === 'series1'))) {
                column = kind;
            }
            if (!column || !line.points?.length) continue;
            // Do not combine repeated tests or conflicting point sets.
            if (series[column]) return [];
            const map = new Map();
            for (const {x,y} of line.points) {
                if (!Number.isSafeInteger(x) || x < 0 || !isNumber(y)) continue;
                if (map.has(x)) return [];
                map.set(x, y);
            }
            if (map.size) series[column] = map;
        }
    }
    const levels = new Set(Object.values(series).flatMap(map => [...map.keys()]));
    return [...levels].sort((a,b) => a-b).map(ddl => {
        const row = {ddl};
        for (const [column, map] of Object.entries(series)) row[column] = map.get(ddl);
        if (row.target > 0 && isNumber(row.measured)) row.deviation = (row.measured - row.target) / row.target * 100;
        return row;
    });
}

function format(value, decimals, signed = false) {
    if (!isNumber(value)) return '—';
    const rounded = Number(value.toFixed(decimals));
    return (signed && rounded > 0 ? '+' : '') + rounded.toFixed(decimals);
}

function measurements(rows) {
    const columns = [
        ['ddl', 'DDL', 0], ['before','Before (cd/m²)',2], ['target','Target (cd/m²)',2],
        ['measured','Measured (cd/m²)',2], ['deviation','Deviation (%)',1],
        ['delta','ΔE 2000',2], ['temperature','Temperature (K)',0],
    ].filter(([id]) => rows.some(row => id in row));
    const header = columns.map(([,label]) => `<th scope="col">${label}</th>`).join('');
    const body = rows.map(row => `<tr>${columns.map(([id,,precision]) => id === 'ddl'
        ? `<th scope="row">${row.ddl}</th>`
        : `<td>${format(row[id],precision,id === 'deviation')}</td>`).join('')}</tr>`).join('');
    return `<div class="rr-reading-wrap" tabindex="0" role="region" aria-label="Measurements by digital driving level">
        <table class="rr-readings"><caption>Measurements by digital driving level</caption>
        <thead><tr>${header}</tr></thead><tbody>${body}</tbody></table></div>
        <p class="rr-reading-note">DDL = digital driving level. — = no reading or comparison available.${columns.some(([id]) => id==='deviation') ? ' Deviation is the difference from target luminance as a percentage of the target.' : ''}</p>`;
}

function chartMarkup(graph, graphHtml, text) {
    const kind = kindOf(graph);
    const [title, axes] = Object.hasOwn(chartKinds,kind) ? chartKinds[kind] : [graph.name,''];
    const levels = (graph.horizontals || []).map(h => h.level).filter(isNumber);
    const reference = levels.length
        ? (kind === 'temperature' ? 'Target ' : kind === 'delta' ? 'Limits ' : 'Reference ') +
            levels.map(v => Number(v.toFixed(4))).join(' / ') + (units[kind] ? ' ' + units[kind] : '') : '';
    // Keep the raw export payload intact and include all measured outliers in the plot.
    const plot = {...graph, name:title, lines:(graph.lines || []).map(line => ({
        ...line, name:({after:'Measured', before:'Before', target:'Target', measured:'Measured', jnd:'JND'})[key(line.name)] || line.name || (graph.lines.length === 1 ? title : ''),
    }))};
    if (kind === 'delta' || kind === 'temperature') {
        plot.horizontals = (graph.horizontals || []).map((h,i) => ({
            ...h, color: kind === 'temperature' ? '#128361' : i === 0 ? '#bd7200' : '#d14349'
        }));
        if (kind === 'delta' && plot.lines.length === 1) {
            plot.lines[0].color = '#0877b5';
            plot.yMin = 0;
            plot.yMax = Math.max(0,...levels, ...plot.lines[0].points.map(p=>p.y)) * 1.08 || 1;
        }
        if (kind === 'temperature') {
            plot.yMin = 4000;
            plot.yMax = 8000;
        }
    }
    const figure = graphHtml(plot);
    if (!figure) return '';
    const wide = graph.type === 'chhist' ? ' rr-wide-plot' : '';
    return `<section class="rr-plot${wide}">
        <header><h4>${text(title)}${axes ? ` <small>${axes}</small>` : ''}</h4>${reference ? `<span>${text(reference)}</span>` : ''}</header>
        ${figure}</section>`;
}

let sequence = 0;
export function build(sections, graphHtml, text, device) {
    const graphs = sections.flatMap(s => s.graphs || []).filter(g =>
        g.url || g.lines?.some(line => line.points?.some(p => isNumber(p.x) && isNumber(p.y))) || (!g.lines?.length && g.svg));
    if (!graphs.length) return null;
    const order = Object.keys(chartKinds);
    const rank = g => order.includes(kindOf(g)) ? order.indexOf(kindOf(g)) : order.length;
    const plots = graphs.slice().sort((a,b) => rank(a)-rank(b)).map(graph => chartMarkup(graph, graphHtml, text)).filter(Boolean);
    if (!plots.length) return null;
    const rows = readingRows(graphs);
    const metrics = headlineMetrics(sections);
    const prefix = 'rr-detail-' + ++sequence;
    const tabs = [['overview','Overview']];
    if (rows.length) tabs.push(['measurements','Measurements',rows.length]);
    tabs.push(['charts','Charts',plots.length]);
    const button = ([id, label, count]) => `<button type="button" role="tab" data-rr-tab="${id}"
        id="${prefix}-tab-${id}" aria-controls="${prefix}-${id}" aria-selected="${id==='overview'}"
        tabindex="${id==='overview' ? 0 : -1}">${label}${count ? ` <span aria-hidden="true">${count}</span>` : ''}</button>`;
    const panel = id => `id="${prefix}-${id}" data-rr-view="${id}" role="tabpanel" tabindex="0" aria-labelledby="${prefix}-tab-${id}"`;
    return {
        header: `${metrics.length ? `<dl class="rr-metrics">${metrics.map(item =>
            `<div><dt>${item.label}</dt><dd${item.failed?' class="rr-metric-failed"':''}>${item.value}${item.unit ? ` <small>${item.unit}</small>` : ''}</dd></div>`).join('')}</dl>` : ''}
            <div class="rr-switch"><div role="tablist" aria-label="Report views">${tabs.map(button).join('')}</div>
            ${device ? `<span class="rr-source" title="${text(device)}">${text(device)}</span>` : ''}</div>`,
        overviewAttributes: panel('overview'),
        panels: `${rows.length ? `<div ${panel('measurements')} hidden>${measurements(rows)}</div>` : ''}
            <div ${panel('charts')} hidden class="rr-plots">${plots.join('')}</div>`,
    };
}

function selectTab(button) {
    const report = button.closest('.rr-with-preview');
    const scroller = report.closest('.rr-scroll');
    for (const tab of report.querySelectorAll('[data-rr-tab]')) {
        tab.setAttribute('aria-selected', String(tab === button));
        tab.tabIndex = tab === button ? 0 : -1;
    }
    for (const panel of report.querySelectorAll('[data-rr-view]')) {
        panel.hidden = button.dataset.rrTab !== panel.dataset.rrView;
    }
    if (scroller) scroller.scrollTop = 0;
    button.focus({preventScroll:true});
    window.PerfectlumReportCharts?.refresh();
}

if (typeof window !== 'undefined') {
    window.PerfectlumReportPreview = {build};
    // The nested report modal stops bubbling at its panel.
    document.addEventListener('click', event => {
        const tab = event.target.closest?.('.rr-with-preview [data-rr-tab]');
        if (tab) selectTab(tab);
    }, true);
    document.addEventListener('keydown', event => {
        const tab = event.target.closest?.('.rr-with-preview [data-rr-tab]');
        if (!tab || event.altKey || event.ctrlKey || event.metaKey) return;
        const tabs = [...tab.parentElement.querySelectorAll('[data-rr-tab]')];
        const index = tabs.indexOf(tab);
        const choices = {Home:0, End:tabs.length-1, ArrowLeft:(index+tabs.length-1)%tabs.length, ArrowRight:(index+1)%tabs.length};
        if (!Object.hasOwn(choices,event.key)) return;
        event.preventDefault();
        selectTab(tabs[choices[event.key]]);
    }, true);
}
