{{-- Shared by History, Dashboard recent activity and the display history drawer. --}}
@include('common.modals.partials.report-chart-assets')
@include('common.modals.partials.report-customizer')
<style>
    /* Figma 155:3915 / 155:4551. Shared by all report entry points. */
    body .rr-panel,
    body.theme-lum #history-summary-modal [data-history-summary-panel].rr-panel,
    body [data-dashboard-history-summary-panel].rr-panel,
    body .hierarchy-report-overlay > .rr-panel {
        position:fixed!important;inset:12px 12px 12px auto!important;width:min(736px,calc(100vw - 24px))!important;max-width:none!important;
        height:calc(100dvh - 24px)!important;max-height:none!important;margin:0!important;display:flex;flex-direction:column;overflow:hidden;
        border:.5px solid #e2e8f0;border-radius:8px!important;background:#fff;color:#0f172a;
        font-family:'DM Sans Variable',sans-serif;font-optical-sizing:none;font-variation-settings:'opsz' 14;
    }
    @media(min-width:1024px){body[data-compact-desktop] .rr-panel{zoom:1.111111111;}}
    .rr-panel .rr-toolbar{flex:none;display:flex;align-items:center;justify-content:space-between;min-height:54px;padding:13.5px 22px;border:0;background:#fff!important;}
    .rr-panel .rr-toolbar>div>p:first-child,.rr-panel .rr-toolbar>p:first-child{margin:0;font-size:10.8px;font-weight:500;line-height:16.2px;letter-spacing:.86px;color:#64748b;text-transform:uppercase;}
    .rr-panel .rr-toolbar h2,.rr-panel .rr-toolbar h3,.rr-panel .rr-toolbar .rr-hidden-subtitle{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap;padding:0;margin:-1px;}
    .rr-panel .rr-toolbar button{position:static;display:grid;place-items:center;width:27px;height:27px;min-height:27px;padding:0;margin:0;border:1px solid #d9e2eb;border-radius:7.2px;background:#fff;color:#70809a;}
    .rr-panel .rr-toolbar button svg{display:none;}
    .rr-panel .rr-toolbar button::after{content:'';display:block;width:14.391px;height:14.391px;background:url('/images/modal-consistency/close.svg') center/contain no-repeat;}
    .rr-panel .rr-scroll{flex:1;min-height:0;padding:0!important;overflow:auto;overscroll-behavior:contain;background:#fff;scrollbar-width:none;}
    .rr-panel .rr-scroll::-webkit-scrollbar{display:none;}
    .rr-report{padding:1px 21px 0 23px;}
    .rr-titlebar{display:flex;align-items:center;min-height:52px;padding:12px 22px;margin:0 0 13px;border-radius:5px;background:linear-gradient(90deg,#2d4371,#567fd7);}
    .rr-titlebar .rr-title{margin:0;color:#fff;font-size:16.2px;font-weight:600;line-height:20.25px;letter-spacing:-.324px;overflow-wrap:anywhere;}
    .rr-summary{display:grid;grid-template-columns:274px minmax(0,1fr);gap:24px;min-height:348px;padding:20px 22px;border:0;border-radius:5px;background:#f1faff;}
    .rr-overview{display:flex;flex-direction:column;justify-content:space-between;min-width:0;min-height:302px;}
    .rr-result{display:inline-flex;align-items:center;justify-content:center;align-self:flex-start;min-width:62px;min-height:30px;padding:6px 12px;border:0;border-radius:5px;font-size:10.8px;font-weight:600;line-height:16.2px;}
    .rr-display-context{display:flex;flex-direction:column;gap:17px;min-width:0;}
    .rr-display-heading{display:flex;align-items:center;gap:14px;min-width:0;}
    .rr-display-icon{display:block;width:33.4375px;height:27.1877px;max-width:none;flex:none;}
    .rr-display-copy{min-width:0;}
    .rr-display-copy>strong{display:block;color:#007c9c;font-size:12px;font-weight:500;line-height:17px;overflow-wrap:anywhere;}
    .rr-context{display:flex;flex-wrap:wrap;gap:4px 10px;margin:3px 0 0;}
    .rr-context>span{display:inline-flex;align-items:center;gap:5px;min-width:0;color:#607184;font-size:11px;line-height:15px;overflow-wrap:anywhere;}
    .rr-workgroup-icon{width:13.1235px;height:11.6708px;flex:none;}
    .rr-workstation-icon{display:inline-block;position:relative;width:14.407px;height:11.457px;flex:none;}
    .rr-workstation-icon img{position:absolute;display:block;width:9.71735px;height:7.0367px;max-width:none;}
    .rr-workstation-icon img:first-child{left:4.69px;top:0;}.rr-workstation-icon img:last-child{left:0;top:4.42px;}
    .rr-summary .rr-subtitle{margin:0;font-size:11.7px;font-weight:400;line-height:17.55px;color:#64748b;overflow-wrap:anywhere;}
    .rr-facts{min-width:0;margin:0;align-self:start;}
    .rr-facts>div{display:grid;grid-template-columns:minmax(0,185.359px) minmax(0,1fr);gap:12px;padding:3px 0;min-height:24.266px;}
    .rr-facts>div.rr-fact-break{position:relative;margin-top:5px;padding-top:3px;border-top:0;}
    .rr-facts>div.rr-fact-break::before{content:'';position:absolute;inset:0 0 auto;height:.5px;background:#cbd5e1;}
    .rr-facts dt{color:#64748b;font-size:10.8px;font-weight:500;line-height:18.266px;letter-spacing:.5px;text-transform:uppercase;overflow-wrap:anywhere;}
    .rr-facts dd{margin:0;color:#0f172a;font-size:10.8px;font-weight:400;line-height:18.266px;overflow-wrap:anywhere;font-variation-settings:'opsz' 9;}
    .rr-facts dd.rr-fact-truncate{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .rr-sections{padding:28px 0 24px;}.rr-section+.rr-section{margin-top:26px;}
    .rr-panel .rr-section>h4{display:flex;align-items:center;justify-content:center;min-height:28px;margin:0 0 15px;padding:4px 10px;border-radius:5px;background:#e3e4e7;color:#0f172a;font-size:11px;font-weight:600;line-height:16.5px;}
    .rr-panel .rr-table{width:100%;table-layout:fixed;border-collapse:collapse;text-align:center;}
    .rr-panel .rr-table :is(th,td){padding:3px 4px;color:#0f172a!important;font-size:10.8px!important;font-weight:400!important;line-height:17.55px!important;letter-spacing:0!important;background:transparent;border:0;overflow-wrap:anywhere;}
    .rr-panel .rr-table thead th{padding-bottom:10px;color:#64748b!important;font-size:10.8px!important;font-weight:500!important;line-height:16.2px!important;letter-spacing:.86px!important;text-transform:uppercase;}
    .rr-table th:first-child{width:34%;text-align:left;padding-left:0;}.rr-table th:nth-child(2){width:17%;}.rr-table th:nth-child(3){width:35%;}.rr-table th:nth-child(4){width:14%;}
    .rr-badge{display:inline-flex;align-items:center;justify-content:center;min-width:58px;padding:2px 5px;border-radius:4.5px;font-size:10.8px;font-weight:500;line-height:14px;white-space:nowrap;}
    .rr-tone-success{background:#ecfdf5;color:#047857;}.rr-tone-danger{background:#fce7ed;color:#b0193b;}.rr-tone-warning{background:#fffbeb;color:#92400e;}.rr-tone-neutral{background:#f1f5f9;color:#64748b;}.rr-badge.rr-unscored{min-width:24px;}
    .rr-graph{margin:15px 0 0;min-width:0;border:.5px solid #cbd5e1;border-radius:5px;overflow:hidden;background:#fff;}
    .rr-graph>img,.rr-graph>svg{display:block;width:100%;max-width:100%;height:auto;}
    .rr-questions{display:grid;gap:8px;margin-top:14px;}.rr-question{display:flex;align-items:start;justify-content:space-between;gap:14px;padding:10px;border-bottom:.5px solid #e2e8f0;font-size:10.8px;line-height:16.2px;}.rr-question p{margin:0;}
    .rr-comment,.rr-resolution{margin-top:14px;padding:12px;border:.5px solid #e2e8f0;border-radius:5px;font-size:10.8px;line-height:16.2px;white-space:pre-wrap;overflow-wrap:anywhere;}.rr-comment p{margin:4px 0 0;}.rr-resolution{margin:16px 0 0;background:#fffbeb;border-color:#fde68a;color:#92400e;}
    .rr-panel .rr-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;flex:none;min-height:65px;padding:14px 22px;border-top:.5px solid #cbd5e1;background:#fff;}
    .rr-panel .rr-footer :is(a,button){display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:36px;padding:8px 14px;border:1px solid #cbd5e1;border-radius:999px;background:#fff;color:#475569;font-size:10.8px;font-weight:500;line-height:16.2px;text-transform:uppercase;letter-spacing:.5px;box-shadow:none;}
    .rr-panel .rr-footer svg{width:14px;height:14px;}.rr-panel .rr-footer [data-lucide=download],.rr-panel .rr-footer [data-lucide=printer]{width:14px;height:14px;stroke:transparent;background:center/contain no-repeat;}
    .rr-panel .rr-footer [data-lucide=download]{background-image:url('/images/modal-consistency/download.svg');}.rr-panel .rr-footer [data-lucide=printer]{background-image:url('/images/modal-consistency/printer.svg');}
    .rr-panel :is(button,a,input):focus-visible{outline:2px solid #159bd5;outline-offset:3px;}
    .rr-checks{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 18px;color:#64748b;font-size:10.8px;line-height:16px;}.rr-checks label{display:flex;align-items:center;gap:5px;white-space:nowrap;}.rr-checks input{width:13px;height:13px;}.rr-panel [hidden]{display:none!important;}
    @media(max-width:700px){.rr-summary{grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);gap:18px;min-height:0;padding:18px;}.rr-facts>div{grid-template-columns:1fr 1fr;gap:8px;}.rr-overview{min-height:290px;}.rr-context{flex-direction:column;}}
    @media(max-width:520px){.rr-report{padding:2px 14px 0;}.rr-titlebar{padding:12px 14px;}.rr-summary{grid-template-columns:1fr;gap:20px;padding:16px;}.rr-overview{min-height:0;gap:22px;}.rr-display-context{gap:12px;}.rr-context{flex-direction:row;}.rr-facts>div{grid-template-columns:1.15fr 1fr;}.rr-panel .rr-table :is(th,td){font-size:10px!important;padding-inline:2px;}.rr-badge{min-width:0;font-size:9px;padding:2px 3px;}.rr-panel .rr-footer{padding:12px 14px;}}
</style>
@php
    $reportSummaryLabels = ['facility' => __('Facility'), 'workgroup' => __('Workgroup'), 'workstation' => __('Workstation'), 'score' => __('Score'), 'limit' => __('Limit'), 'measured' => __('Measured'), 'status' => __('Status'), 'comment' => __('Comment'), 'empty' => __('No structured summary is available for this history report.')];
@endphp
<script>
(() => {
    if (window.PerfectlumReportSummary) return;
    const labels = @json($reportSummaryLabels);
    const plain = value => {
        const node = document.createElement('div');
        node.innerHTML = String(value ?? '').replace(/<(sup|sub)>\s*([^<]+?)\s*<\/(sup|sub)>/gi, '$2');
        return (node.textContent || '').replace(/\u00a0/g, ' ').trim();
    };
    const escape = value => String(value ?? '').replace(/[&<>"']/g, character => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[character]));
    const text = value => escape(plain(value) || '-');
    const key = value => plain(value).toLowerCase().replace(/δ/g,'delta').replace(/[^a-z0-9]+/g,'');
    const tone = value => ['success','danger','warning'].includes(value) ? value : 'neutral';
    const badge = (label, state) => `<span class="rr-badge rr-tone-${tone(state)}${!state || state === 'neutral' ? ' rr-unscored' : ''}">${text(label)}</span>`;
    const titles = {targetresults:'Target & Results',dicom:'DICOM',jnd:'JND',luminance:'Luminance',temperature:'Temperature',deltae2000ab:'ΔE 2000 ab'};
    const order = Object.keys(titles);
    const sectionRank = section => { const index=order.indexOf(key(section.name)); return index<0 ? order.length : index; };
    const graphHtml = graph => {
        if (graph.url) {
            // Only report image URLs; never allow script URLs in image attributes.
            try { if (!['http:','https:'].includes(new URL(graph.url, location.href).protocol)) return ''; } catch { return ''; }
            return `<figure class="rr-graph" aria-label="${text(graph.name || 'Graph')}"><img src="${escape(graph.url)}" alt="${text(graph.name || 'Graph')}"></figure>`;
        }
        // Numeric data is shared with Investigation; SVG remains the no-JavaScript fallback.
        const data = escape(JSON.stringify({name:graph.name,type:graph.type,lines:graph.lines,horizontals:graph.horizontals,xMin:graph.xMin,xMax:graph.xMax,yMin:graph.yMin,yMax:graph.yMax}));
        return graph.svg || graph.lines?.length ? `<figure class="rr-graph" aria-label="${text(graph.name || 'Graph')}" data-report-chart="${data}">${graph.svg || ''}</figure>` : '';
    };
    function sectionHtml(section) {
        const scores = [...(section.scores || [])];
        if(key(section.name)==='targetresults') scores.sort((a,b)=>Number(!a.statusTone || a.statusTone==='neutral')-Number(!b.statusTone || b.statusTone==='neutral'));
        const questions = section.questions || [];
        const failed = scores.some(score=>score.statusTone==='danger') || questions.some(question=>question.tone==='danger');
        return `<section class="rr-section" data-history-section data-has-failures="${failed}">
            <h4>${text(titles[key(section.name)] || section.name)}</h4>
            ${scores.length ? `<table class="rr-table" aria-label="${text(section.name)}"><thead><tr>${['score','limit','measured','status'].map(label=>`<th scope="col">${text(labels[label])}</th>`).join('')}</tr></thead><tbody>${scores.map(score=>`<tr data-history-check data-check-failed="${score.statusTone==='danger'}"><th scope="row">${text(score.name)}</th><td>${text(score.limit)}</td><td>${text(score.measured)}</td><td>${badge(score.statusLabel,score.statusTone)}</td></tr>`).join('')}</tbody></table>` : ''}
            ${questions.length ? `<div class="rr-questions">${questions.map(question=>`<div class="rr-question" data-history-check data-check-failed="${question.tone==='danger'}"><p>${text(question.text)}</p>${badge(question.answer,question.tone)}</div>`).join('')}</div>` : ''}
            ${section.comment ? `<div class="rr-comment"><strong>${text(labels.comment)}</strong><p>${text(section.comment)}</p></div>` : ''}
            ${(section.graphs || []).map(graphHtml).join('')}
        </section>`;
    }
    function render(payload) {
        window.PerfectlumReportActions?.remember(payload);
        const display = payload.display || {};
        const sections = [...(payload.sections || [])].sort((a,b)=>sectionRank(a)-sectionRank(b));
        const hidden = new Set(['facility','workgroup','workstation','display','displaylabel','performedat','result','reportname','performeddate',...['facility','workgroup','workstation'].map(label=>key(labels[label]))]);
        const seen = new Set();
        const header = (payload.header || []).filter(item=> { const label=key(item.label); if(!label || hidden.has(label) || seen.has(label)) return false; seen.add(label); return true; });
        const factOrder = ['model','displayserialnumber','typeofdisplay','manufacturer','displaytechnology','displaycategory','lutinterface','sensormodel','sensorserial','sensormanufacturer','softwareversion'];
        const rank = item => {const index=factOrder.indexOf(key(item.label)); return index<0 ? factOrder.length : index;};
        header.sort((a,b)=>rank(a)-rank(b));
        const facts=header.map(item=>`<div class="${['displaycategory','lutinterface','sensormodel'].includes(key(item.label))?'rr-fact-break':''}"><dt>${text(item.label)}</dt><dd${key(item.label)==='softwareversion'?` class="rr-fact-truncate" title="${text(item.value)}"`:''}>${text(item.value)}</dd></div>`).join('');
        const displayTitle = [header.find(item=>key(item.label)==='manufacturer')?.value,header.find(item=>key(item.label)==='model')?.value].filter(Boolean).map(plain).join(' ') || display.displayName || display.display;
        const checks=sections.flatMap(section=>[...(section.scores || []).map(score=>score.statusTone),...(section.questions || []).map(question=>question.tone)]);
        const failed=checks.filter(value=>value==='danger').length, passed=checks.filter(value=>value==='success').length;
        const resolution=payload.syncResolution;
        return `<div class="rr-report">
            <div class="rr-titlebar"><h3 class="rr-title">${text(payload.name)}</h3></div>
            <section class="rr-summary">
                <div class="rr-overview">
                    <div class="rr-result rr-tone-${tone(payload.resultTone)}">${text(payload.resultLabel)}</div>
                    <div class="rr-display-context">
                        <div class="rr-display-heading">
                            <img class="rr-display-icon" src="{{ asset('images/modal-consistency/report-display.svg') }}" alt="">
                            <div class="rr-display-copy"><strong title="${text(display.display)}">${text(displayTitle)}</strong>
                                <div class="rr-context">
                                    <span title="${text(labels.workgroup)}"><img class="rr-workgroup-icon" src="{{ asset('images/modal-consistency/report-workgroup.svg') }}" alt="">${text(display.workgroup)}</span>
                                    <span title="${text(labels.workstation)}"><span class="rr-workstation-icon" aria-hidden="true"><img src="{{ asset('images/modal-consistency/report-workstation-top.svg') }}" alt=""><img src="{{ asset('images/modal-consistency/report-workstation-bottom.svg') }}" alt=""></span>${text(display.workstation)}</span>
                                </div>
                            </div>
                        </div>
                        <p class="rr-subtitle">${text(payload.performedAt)}${payload.timezone?` · ${text(payload.timezone)}`:''} · ${text(display.display)}</p>
                    </div>
                </div>
                ${facts?`<dl class="rr-facts">${facts}</dl>`:''}
            </section>
            ${resolution && resolution.method!=='exact'?`<aside class="rr-resolution">${text(resolution.method)}${resolution.confidence?` · ${text(resolution.confidence)}`:''}${resolution.notes?`<br>${text(resolution.notes)}`:''}${resolution.requestedClientId?`<br>Client display id: ${text(resolution.requestedClientId)}`:''}</aside>`:''}
            <div class="rr-sections">
                ${checks.length?`<div class="rr-checks"><span>${failed} failed · ${passed} passed${checks.length-failed-passed?` · ${checks.length-failed-passed} unscored`:''}</span><label><input type="checkbox" data-failed-checks-only ${failed?'':'disabled'}>Failed only</label></div>`:''}
                ${sections.length?sections.map(sectionHtml).join(''):`<p>${text(labels.empty)}</p>`}
            </div>
        </div>`;
    }
    document.addEventListener('change',event=> {
        if(!event.target.matches('[data-failed-checks-only]') || !event.target.closest('.rr-report')) return;
        const root=event.target.closest('.rr-report'), only=event.target.checked;
        root.querySelectorAll('[data-history-check]').forEach(row=>row.hidden=only && row.dataset.checkFailed!=='true');
        root.querySelectorAll('[data-history-section]').forEach(section=>section.hidden=only && section.dataset.hasFailures!=='true');
    });
    window.PerfectlumReportSummary = {render, graph:graphHtml};
})();
</script>
