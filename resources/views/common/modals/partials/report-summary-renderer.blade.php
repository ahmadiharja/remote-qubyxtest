{{-- Shared by History, Dashboard recent activity and the display history drawer. --}}
@include('common.modals.partials.report-chart-assets')
@include('common.modals.partials.report-customizer')
@include('histories.partials.report-dialog-style')
@php
    $reportSummaryLabels = ['facility' => __('Facility'), 'workgroup' => __('Workgroup'), 'workstation' => __('Workstation'), 'score' => __('Score'), 'limit' => __('Limit'), 'measured' => __('Measured'), 'status' => __('Status'), 'comment' => __('Comment'), 'empty' => __('No structured summary is available for this history report.')];
@endphp
<script>
(() => {
    if (window.PerfectlumReportSummary) return;
    const labels = @json($reportSummaryLabels);
    const displayPage = @js(route('lum.display.show', ['id' => 'DISPLAY_ID']));
    const openDisplay = @js(__('Open display'));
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
        const displayId = Number(display.id);
        const displayUrl = Number.isSafeInteger(displayId) && displayId > 0 ? displayPage.replace('DISPLAY_ID', displayId) : '';
        const sections = [...(payload.sections || [])].sort((a,b)=>sectionRank(a)-sectionRank(b));
        const hidden = new Set(['facility','workgroup','workstation','display','displaylabel','performedat','result','reportname','performeddate',...['facility','workgroup','workstation'].map(label=>key(labels[label]))]);
        const seen = new Set();
        const header = (payload.header || []).filter(item=> { const label=key(item.label); if(!label || hidden.has(label) || seen.has(label)) return false; seen.add(label); return true; });
        const factOrder = ['model','displayserialnumber','typeofdisplay','manufacturer','displaytechnology','displaycategory','lutinterface','sensormodel','sensorserial','sensormanufacturer','softwareversion'];
        const rank = item => {const index=factOrder.indexOf(key(item.label)); return index<0 ? factOrder.length : index;};
        header.sort((a,b)=>rank(a)-rank(b));
        const facts=header.map(item=>`<div><dt>${text(item.label)}</dt><dd>${text(item.value)}</dd></div>`).join('');
        const displayTitle = [header.find(item=>key(item.label)==='manufacturer')?.value,header.find(item=>key(item.label)==='model')?.value].filter(Boolean).map(plain).join(' ') || display.displayName || display.display;
        const checks=sections.flatMap(section=>[...(section.scores || []).map(score=>score.statusTone),...(section.questions || []).map(question=>question.tone)]);
        const failed=checks.filter(value=>value==='danger').length, passed=checks.filter(value=>value==='success').length;
        const resolution=payload.syncResolution;
        const preview = document.body.classList.contains('theme-lum')
            ? window.PerfectlumReportPreview?.build(sections, graphHtml, text, displayTitle)
            : null;
        const overview = preview ? sections.filter(section => section.scores?.length || section.questions?.length || section.comment)
            .map(section => ({...section, graphs:[]})) : sections;
        return `<div class="rr-report${preview ? ' rr-with-preview' : ''}">
            <div class="rr-titlebar">
                <div>
                    <h3 class="rr-title">${text(payload.name)}</h3>
                    <p>${text(payload.performedAt)}${payload.timezone ? ` · ${text(payload.timezone)}` : ''}</p>
                </div>
                <span class="rr-result rr-tone-${tone(payload.resultTone)}">${text(payload.resultLabel)}</span>
            </div>
            ${preview?.header || ''}
            <div class="rr-layout" ${preview?.overviewAttributes || ''}>
                <section class="rr-summary">
                    <div class="rr-display-heading">
                        <img src="{{ asset('images/modal-consistency/report-display.svg') }}" alt="">
                        <strong>${text(displayTitle)}</strong>
                    </div>
                    <p class="rr-context">${[display.facility,display.workgroup,display.workstation].filter(value=>value && value!=='-').map(text).join(' / ')}</p>
                    ${!header.some(item=>key(item.label)==='displayserialnumber') ? `<p class="rr-context">${text(display.display)}</p>` : ''}
                    ${displayUrl ? `<a class="rr-open-display" href="${escape(displayUrl)}" data-desktop-spa="off">${escape(openDisplay)} <span aria-hidden="true">→</span></a>` : ''}
                    ${facts ? `<dl class="rr-facts">${facts}</dl>` : ''}
                </section>
                <div class="rr-sections">
                    ${resolution && resolution.method!=='exact'?`<aside class="rr-resolution">${text(resolution.method)}${resolution.confidence?` · ${text(resolution.confidence)}`:''}${resolution.notes?`<br>${text(resolution.notes)}`:''}${resolution.requestedClientId?`<br>Client display id: ${text(resolution.requestedClientId)}`:''}</aside>`:''}
                    ${checks.length?`<div class="rr-checks"><span>${passed} passed · ${failed} failed${checks.length-failed-passed?` · ${checks.length-failed-passed} unscored`:''}</span><label><input type="checkbox" data-failed-checks-only ${failed?'':'disabled'}>Failed only</label></div>`:''}
                    ${overview.length?overview.map(sectionHtml).join(''):preview ? '' :`<p>${text(labels.empty)}</p>`}
                </div>
            </div>
            ${preview?.panels || ''}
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
