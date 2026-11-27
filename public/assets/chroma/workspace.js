/* Product-isolated PerfectChroma workspace. All native values are escaped before display. */
'use strict';
const D=window.CHROMA_DATA,C=window.CHROMA_CONFIG,H=D.history;
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const plain=v=>String(v??'').replace(/<sup>2<\/sup>/g,'²').replace(/&le;/g,'≤').replace(/&Delta;/g,'Δ').replace(/<[^>]*>/g,'');
const icon=n=>`<svg aria-hidden="true"><use href="#i-${n}"/></svg>`;

// Original vector artwork: coloured rear planes, translucent fronts and fine edge light.
let glassSequence=0;
function glassIcon(kind='display'){
 const id='cg'+(++glassSequence),colour=({studio:'#38b9ab',workgroup:'#7d86e8',workstation:'#498dde',display:'#359fdf',report:'#de994e',overview:'#459fc4',schedule:'#e7a45d',conformance:'#52b69d',targets:'#7e8fdd',sync:'#4baebd','calibration-task':'#548fd6','scheduler-task':'#dfa05b',account:'#709fc7',guide:'#9891ce'})[kind]||'#498dde';
 const calendar=`<rect x="22" y="19" width="60" height="62" rx="10" transform="rotate(-12 52 50)" fill="${colour}"/><rect x="19" y="29" width="66" height="57" rx="9" fill="url(#${id}f)" stroke="url(#${id}e)"/><path d="M22 46h59" stroke="#fff" stroke-opacity=".6" stroke-width="3"/><path d="M35 22v15m33-15v15" stroke="#f2f9ff" stroke-width="6" stroke-linecap="round"/><g fill="#f8fcff"><circle cx="35" cy="58" r="3.5"/><circle cx="51" cy="58" r="3.5"/><circle cx="67" cy="58" r="3.5"/><circle cx="35" cy="72" r="3.5"/><circle cx="51" cy="72" r="3.5"/></g>`;
 const plusBadge=`<circle cx="78" cy="76" r="14" fill="#f3faff" fill-opacity=".92" stroke="url(#${id}e)"/><path d="M78 69v14m-7-7h14" stroke="${colour}" stroke-width="3.2" stroke-linecap="round"/>`;
 const shapes={
 overview:`<rect x="21" y="18" width="62" height="59" rx="10" transform="rotate(-11 52 47)" fill="${colour}"/><rect x="15" y="28" width="70" height="57" rx="9" fill="url(#${id}f)" stroke="url(#${id}e)"/><path d="M18 41h64" stroke="#fff" stroke-opacity=".55" stroke-width="2"/><circle cx="25" cy="35" r="2" fill="#f7fcff"/><circle cx="32" cy="35" r="2" fill="#f7fcff"/><rect x="25" y="50" width="21" height="25" rx="4" fill="url(#${id}s)" stroke="#eafbff" stroke-opacity=".7"/><rect x="53" y="50" width="22" height="9" rx="3" fill="#fff" fill-opacity=".85"/><path d="M55 69h17" stroke="#fff" stroke-opacity=".8" stroke-width="5" stroke-linecap="round"/>`,
 schedule:calendar,
 conformance:`<path d="M47 14 82 29v23c0 20-16 30-30 35C38 82 22 72 22 52V29Z" transform="rotate(-10 52 50)" fill="${colour}"/><path d="m51 24 32 13v21c0 16-15 26-32 32-16-6-31-16-31-32V37Z" fill="url(#${id}f)" stroke="url(#${id}e)"/><path d="m35 55 11 11 23-24" fill="none" stroke="#f6ffff" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>`,
 targets:`<rect x="25" y="17" width="58" height="64" rx="11" transform="rotate(-12 54 49)" fill="${colour}"/><circle cx="49" cy="56" r="33" fill="url(#${id}f)" stroke="url(#${id}e)"/><circle cx="49" cy="56" r="22" fill="none" stroke="#eaf4ff" stroke-opacity=".85" stroke-width="3"/><circle cx="49" cy="56" r="10" fill="url(#${id}s)" stroke="#fff" stroke-width="2"/><path d="m51 54 25-26m-10 1 10-1-1 10" fill="none" stroke="#f8fcff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>`,
 sync:`<rect x="22" y="18" width="60" height="63" rx="13" transform="rotate(-12 52 49)" fill="${colour}"/><circle cx="50" cy="55" r="34" fill="url(#${id}f)" stroke="url(#${id}e)"/><path d="M32 48a19 19 0 0 1 32-7l5 6m-1-13 1 13-13-1M68 62a19 19 0 0 1-32 7l-5-6m1 13-1-13 13 1" fill="none" stroke="#f5ffff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>`,
 'calibration-task':`<rect x="20" y="19" width="63" height="45" rx="7" transform="rotate(-12 52 42)" fill="${colour}"/><path d="M46 68v13M29 84h34" stroke="#deefff" stroke-width="5" stroke-linecap="round"/><rect x="12" y="29" width="70" height="43" rx="7" fill="url(#${id}f)" stroke="url(#${id}e)"/><path d="M25 59c13 0 20-19 37-19" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round"/>${plusBadge}`,
 'scheduler-task':calendar+plusBadge,
 account:`<circle cx="55" cy="45" r="32" fill="${colour}"/><circle cx="47" cy="56" r="33" fill="url(#${id}f)" stroke="url(#${id}e)"/><circle cx="47" cy="46" r="10" fill="#f2f9ff" fill-opacity=".88"/><path d="M29 76v-3a18 16 0 0 1 36 0v3" fill="#f2f9ff" fill-opacity=".8"/>`,
 guide:`<rect x="24" y="16" width="55" height="68" rx="7" transform="rotate(-12 51 50)" fill="${colour}"/><rect x="25" y="25" width="59" height="63" rx="7" fill="url(#${id}f)" stroke="url(#${id}e)"/><path d="M36 27v58" stroke="#fff" stroke-opacity=".45" stroke-width="3"/><circle cx="59" cy="43" r="3.5" fill="#fff"/><path d="M59 54v16m-4 0h8" stroke="#fff" stroke-width="5" stroke-linecap="round"/>`,
 display:`<rect x="21" y="17" width="65" height="44" rx="7" transform="rotate(-12 54 39)" fill="${colour}"/><path d="M50 69v12M32 84h36" stroke="#dcefff" stroke-width="6" stroke-linecap="round"/><rect x="13" y="27" width="74" height="45" rx="7" fill="url(#${id}f)" stroke="url(#${id}e)"/><rect x="20" y="34" width="60" height="29" rx="3" fill="url(#${id}s)"/><path d="M22 36h44" stroke="#fff" stroke-opacity=".65"/>`,
 workstation:`<rect x="16" y="25" width="49" height="34" rx="5" transform="rotate(-10 40 43)" fill="${colour}"/><rect x="72" y="18" width="20" height="60" rx="5" transform="rotate(-6 82 48)" fill="${colour}"/><rect x="67" y="25" width="24" height="59" rx="5" fill="url(#${id}f)" stroke="url(#${id}e)"/><path d="M73 36h12m-12 6h12" stroke="#fff" stroke-opacity=".8" stroke-width="2" stroke-linecap="round"/><circle cx="79" cy="71" r="3" fill="#edfaff"/><path d="M35 65v15M24 83h22" stroke="#dcefff" stroke-width="4" stroke-linecap="round"/><rect x="8" y="35" width="54" height="34" rx="5" fill="url(#${id}f)" stroke="url(#${id}e)"/><rect x="13" y="40" width="44" height="23" rx="2" fill="url(#${id}s)"/><path d="M15 42h31" stroke="#fff" stroke-opacity=".65"/>`,
 workgroup:`<rect x="20" y="17" width="59" height="65" rx="12" transform="rotate(-14 50 49)" fill="${colour}"/><rect x="24" y="25" width="63" height="61" rx="11" fill="url(#${id}f)" stroke="url(#${id}e)"/><g fill="#fff" fill-opacity=".85"><rect x="36" y="38" width="14" height="14" rx="4"/><rect x="60" y="38" width="14" height="14" rx="4"/><rect x="36" y="62" width="14" height="14" rx="4"/><rect x="60" y="62" width="14" height="14" rx="4"/></g>`,
 studio:`<rect x="27" y="17" width="57" height="62" rx="4" transform="rotate(-10 55 48)" fill="${colour}"/><rect x="18" y="26" width="64" height="58" rx="4" fill="url(#${id}f)" stroke="url(#${id}e)"/><path d="M19 35h62" stroke="#fff" stroke-opacity=".65" stroke-width="2"/><rect x="26" y="43" width="48" height="20" rx="1" fill="url(#${id}s)"/><path d="M42 43v20m16-20v20" stroke="#f3ffff" stroke-opacity=".8" stroke-width="2"/><path d="M58 84V69h15v15" fill="#efffff" fill-opacity=".6" stroke="#f3ffff" stroke-opacity=".7"/><path d="M27 71h19m-19 6h19M17 85h66" stroke="#eaffff" stroke-width="2" stroke-linecap="round" stroke-opacity=".8"/>`,
 report:`<rect x="22" y="15" width="56" height="67" rx="10" transform="rotate(-13 50 48)" fill="${colour}"/><rect x="29" y="24" width="56" height="65" rx="10" fill="url(#${id}f)" stroke="url(#${id}e)"/><path d="M41 40h30M41 49h20" stroke="#fff" stroke-opacity=".8" stroke-width="4" stroke-linecap="round"/><path d="M44 74v-9m12 9V57m12 17V63" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>`
 };
 return `<svg class="glass-entity" data-icon="${kind}" viewBox="0 0 100 100" fill="none" aria-hidden="true"><defs><linearGradient id="${id}f" x1="15" y1="20" x2="90" y2="96" gradientUnits="userSpaceOnUse"><stop stop-color="#fff" stop-opacity=".73"/><stop offset=".48" stop-color="${colour}" stop-opacity=".35"/><stop offset="1" stop-color="#e6f6ff" stop-opacity=".84"/></linearGradient><linearGradient id="${id}e" x2=".8" y2="1"><stop stop-color="#fff" stop-opacity=".95"/><stop offset="1" stop-color="#fff" stop-opacity=".25"/></linearGradient><linearGradient id="${id}s" x2="1" y2="1"><stop stop-color="#c6f2ff" stop-opacity=".9"/><stop offset="1" stop-color="${colour}" stop-opacity=".65"/></linearGradient><filter id="${id}d" x="-40%" y="-40%" width="180%" height="190%"><feDropShadow dx="0" dy="5" stdDeviation="4" flood-color="#264862" flood-opacity=".19"/></filter></defs><g filter="url(#${id}d)">${shapes[kind]||shapes.display}</g></svg>`;
}

const entityKinds={Studio:'studio',Workgroups:'workgroup',Workstations:'workstation',Displays:'display'};
function entityIcon(kind,size='row'){return `<span class="entity-icon entity-icon--${size}" data-entity-icon="${kind}" aria-hidden="true">${glassIcon(kind)}</span>`;}

const steps=Array.isArray(H?.steps)?H.steps:[];
const scores=steps.flatMap(s=>Array.isArray(s?.scores)?s.scores:[]).filter(s=>s&&typeof s==='object');
const graphs=steps.flatMap(s=>Array.isArray(s?.graphs)?s.graphs:[]);
function normalizedGraph(g,minLines){
 if(!g||!Array.isArray(g.lines))return null;
 const lines=g.lines.filter(l=>Array.isArray(l?.points)).map(l=>({...l,points:l.points.filter(p=>p&&Number.isFinite(Number(p.x))&&Number.isFinite(Number(p.y))).map(p=>({x:Number(p.x),y:Number(p.y)})).sort((a,b)=>a.x-b.x)})).filter(l=>l.points.length);
 if(lines.length<minLines)return null;
 return {...g,lines,horizontals:(Array.isArray(g.horizontals)?g.horizontals:[]).filter(h=>h&&Number.isFinite(Number(h.level))).map(h=>({level:Number(h.level)}))};
}
const lum=normalizedGraph(graphs.find(g=>g?.name==='luminance'),2),de=normalizedGraph(graphs.find(g=>/2000\s*L/i.test(String(g?.name))),1);
const state={chart:lum?'luminance':'de',table:'results',target:true,measured:true,point:0};
const main=document.getElementById('main'),dialog=document.getElementById('inspector');
const status=r=>({'2':'Client pass','3':'Outside limits','4':'Skipped','5':'Cancelled'}[r]||'Not reported');
const visual=d=>entityIcon('display','context');
const defs=rows=>`<dl class="definition-list">${rows.map(([k,v])=>`<div><dt>${esc(k)}</dt><dd>${esc(v||'Not reported')}</dd></div>`).join('')}</dl>`;
const queryKeys=['workstation','filter_display','filter_status','date_from','date_to','q','page','report_category','report_type','report_task','inv_q','inv_group','inv_station'];
function workspaceUrl(hash,changes={}){
 const url=new URL(C.base,location.href),current=new URLSearchParams(location.search);
 for(const key of queryKeys)if(current.has(key))url.searchParams.set(key,current.get(key));
 if(D.workstation.id)url.searchParams.set('workstation',String(D.workstation.id));
 for(const [key,value]of Object.entries(changes))value===null||value===''?url.searchParams.delete(key):url.searchParams.set(key,String(value));
 url.hash=hash;return url.toString();
}
const validReturn=value=>/^(overview|history-reports|calibrations|conformance|tasks(?:-calibration|-scheduler)?|workstation-\d+(?:-(?:results|targets|sync))?|display-\d+(?:-(?:calibration|conformance|profiles))?)$/.test(value||'');
function reportUrl(id){const url=new URL(workspaceUrl('report'));url.searchParams.set('history',String(id));const from=location.hash.slice(1);const prior=new URLSearchParams(location.search).get('from');url.searchParams.set('from',validReturn(from)?from:validReturn(prior)?prior:'overview');return url.toString();}
const displayUrl=id=>`#display-${encodeURIComponent(id)}`;
const stationUrl=id=>workspaceUrl(`workstation-${id}`,{workstation:id,filter_display:null,page:null,q:null,filter_status:null,date_from:null,date_to:null});
const fleetDisplayUrl=d=>String(d.workstationId)===String(D.workstation.id)?displayUrl(d.id):workspaceUrl(`display-${d.id}`,{workstation:d.workstationId,filter_display:null,page:null,q:null,filter_status:null,date_from:null,date_to:null});
const historyUrl=(kind,changes={},hash=null)=>workspaceUrl(hash||(kind==='calibration'?'calibrations':'conformance'),changes);
function reportBack(){const from=new URLSearchParams(location.search).get('from');return workspaceUrl(validReturn(from)?from:`display-${H?.displayid||''}`);}
const hierarchy=D.hierarchy||{facility:{name:D.facility,timezone:D.source.timezone,workgroupCount:0,workstationCount:D.stations.length,displayCount:D.displays.length},workgroups:[],displays:[]};
const groups=Array.isArray(hierarchy.workgroups)?hierarchy.workgroups:[];
const fleetDisplays=Array.isArray(hierarchy.displays)?hierarchy.displays:[];
function inventoryNav(active){
 const links=[['studio','Studio'],['workgroups','Workgroups'],['workstations','Workstations'],['displays','Displays']];
 return `<nav class="inventory-nav" aria-label="Inventory hierarchy">${links.map(([key,label])=>`<a href="#${key}" ${active===key?'aria-current="page"':''}>${entityIcon(entityKinds[label],'nav')}${label}</a>`).join('')}</nav>`;
}
function scopePath(parts){return `<nav class="scope-path" aria-label="Inventory location">${parts.map(([label,url],i)=>url?`<a href="${esc(url)}">${esc(label)}</a>`:`<span aria-current="page">${esc(label)}</span>`).join('<span class="scope-separator" aria-hidden="true">›</span>')}</nav>`;}
function groupLink(id){return `#workgroup-${encodeURIComponent(id)}`;}
const kindOf=h=>h?.kind||(String(h?.type)==='2'?'calibration':String(h?.type)==='3'?'conformance':'event');
const kindLabel=h=>h?.label||({'calibration':'Calibration','conformance':'Conformance','awl':'Luminance calibration','vwl':'Luminance conformance','vun':'Uniformity conformance','dtp':'Display test pattern','event':'Client event'}[kindOf(h)]||'Client report');
const records=Array.isArray(D.reports)?D.reports:[];
const reportCounts=D.reportCounts||{calibration:records.filter(h=>kindOf(h)==='calibration').length,conformance:records.filter(h=>kindOf(h)==='conformance').length};
const reportsOf=kind=>records.filter(h=>kindOf(h)===kind);
const latestOf=kind=>reportsOf(kind)[0]||null;
const reportDisplay=h=>D.displays.find(d=>String(d.id)===String(h?.displayid));
const quality=H?.dataQuality||{};
const score=name=>scores.find(s=>s.name===name);
const scoreValue=name=>plain(score(name)?.measured)||'—';
const currentDisplay=D.displays.find(d=>d.id===H?.displayid);
const dims=d=>[d.ScreenSize,d.ResolutionHorizontal&&d.ResolutionVertical?`${d.ResolutionHorizontal} × ${d.ResolutionVertical}`:null,d.DisplayTechnology].filter(Boolean).join(' · ')||'Specifications not reported';

const briefDate=h=>String(h?.date||'No result').replace(' · client time','').replace(' · stored time fallback',' (stored)');
const resultLabel=r=>({'2':'Passed','3':'Review','4':'Skipped','5':'Cancelled'}[r]||'No result');
function resultPill(h){return `<span class="op-status ${h?.result==='2'?'is-pass':h?.result==='3'?'is-review':'is-muted'}">${icon(h?.result==='2'?'check':h?.result==='3'?'alert':'clock')}${resultLabel(h?.result)}</span>`;}
function operatorHeading(title,context='',actions='',kind=entityKinds[title]||null){return `<div class="op-heading"><div class="op-heading-title">${kind?entityIcon(kind,'heading'):''}<div class="op-heading-copy"><h1>${esc(title)}</h1>${context?`<p>${esc(context)}</p>`:''}</div></div>${actions?`<div class="op-heading-actions">${actions}</div>`:''}</div>`;}
function workstationPicker(){return D.stations.length>1?`<label class="station-picker">Workstation <select id="station-picker">${D.stations.map(w=>`<option value="${w.id}" ${String(w.id)===String(D.workstation.id)?'selected':''}>${esc(w.name)}</option>`).join('')}</select></label>`:'';}
function deviceRow(d){return `<a class="op-device-row" data-entity="display" data-id="${d.id}" href="${displayUrl(d.id)}"><span class="op-device-name">${entityIcon('display')}<span><strong>${esc(d.Model||'Display '+d.id)}</strong><small>${esc(d.Manufacturer||'Display')}${d.SerialNumber?' · '+esc(d.SerialNumber):''}</small></span></span><span class="op-device-result"><small>Calibration</small>${resultPill(d.calibration)}</span><span class="op-device-result"><small>Conformance</small>${resultPill(d.conformance)}</span>${icon('chevron')}</a>`;}
function deviceTable(items){return `<div class="op-device-table">${items.map(deviceRow).join('')||'<p class="empty-state">No displays yet. Sync PerfectChroma to add this workstation’s displays.</p>'}</div>`;}
function taskActions(){const pending=targetEditor().delivery?.state==='pending';return `<div class="op-actions"><button data-action="task-guide"><span class="op-action-icon">${icon('chart')}</span><span><strong>Calibration & conformance</strong><small>Task steps and expected results</small></span>${icon('chevron')}</button><button data-action="targets"><span class="op-action-icon">${icon('sliders')}</span><span><strong>Workstation targets</strong><small>${pending?'Changes waiting for client sync':esc([D.workstation.CalibrationType,D.workstation.WhiteLevel?D.workstation.WhiteLevel+' cd/m²':null].filter(Boolean).join(' · ')||'View settings')}</small></span>${icon('chevron')}</button><button data-action="activity"><span class="op-action-icon">${icon('sync')}</span><span><strong>Client sync</strong><small>${esc(D.source.lastSync||'No sync received')}</small></span>${icon('chevron')}</button></div>`;}

function softDeviceTile(d){return `<a class="ss-tile ss-device" data-entity="display" data-id="${d.id}" href="${displayUrl(d.id)}"><div class="ss-device-preview"><span class="ss-device-manufacturer">${esc(d.Manufacturer||'Display')}</span>${entityIcon('display','preview')}<span class="ss-resolution">${esc(d.ResolutionHorizontal&&d.ResolutionVertical?d.ResolutionHorizontal+' × '+d.ResolutionVertical:d.DisplayTechnology||'Synced display')}</span></div><div class="ss-tile-footer"><h3>${esc(d.Model||'Display '+d.id)}</h3><div class="ss-device-states"><span>Calibration</span>${resultPill(d.calibration)}<span>Conformance</span>${resultPill(d.conformance)}</div></div></a>`;}
function softTargetTile(label,value,unit,graphic,detail){return `<button class="ss-target-tile" data-action="targets"><span class="ss-target-top"><span>${label}</span>${icon('sliders')}</span><strong>${esc(value||'—')}<small>${esc(unit||'')}</small></strong><span class="ss-target-foot">${esc(detail)}${icon('chevron')}</span></button>`;}
function overview(){
 const w=D.workstation, latest=D.latestReport, pending=targetEditor().delivery?.state==='pending';
 const nativeScores=(latest?.steps||[]).flatMap(t=>Array.isArray(t.scores)?t.scores:[]);
 const colour=nativeScores.find(v=>v.name==='DeltaE ab 2000 (average)');
 const latestValue=colour?plain(colour.measured):latest?resultLabel(latest.result):'—';
 const time=String(D.source.lastSync||'').match(/\b\d{2}:\d{2}\b/)?.[0]||'—';
 const curve=targetValue('CalibrationType')||w.CalibrationType;
 const whitePoint=targetOptionLabel('ColorTemperatureAdjustment');
 const temp=String(whitePoint||'').replace(/^CIE\s+/,'');
 const gamut=targetOptionLabel('gamut_name');
 return `<div class="page operator-page ss-overview"><div class="ss-workspace-layout"><section class="ss-main-column"><header class="ss-section-heading"><div><span class="ss-overline">${esc(D.facility)}</span><h1>Your displays</h1><p>${esc(w.WorkstationName||'Connect a workstation')}</p></div>${workstationPicker()}</header>
 <nav class="ss-section-tabs" aria-label="Workspace shortcuts"><a class="selected" href="#overview" aria-current="page">Workspace</a><a href="#displays">Displays <span>${D.displays.length}</span></a><a href="#workstations">Workstations</a><a href="#tasks">Tasks</a><button data-action="report-library">Reports</button></nav>
 <div class="ss-device-grid">${D.displays.map(softDeviceTile).join('')||'<div class="ss-empty-tile">No displays yet.<button class="text-button" data-action="activity">Connect PerfectChroma</button></div>'}
 ${latest?`<a class="ss-tile ss-latest-tile" data-report="${latest.id}" href="${esc(reportUrl(latest.id))}"><span class="ss-target-top"><span>Latest result</span>${icon(latest.result==='2'?'check':latest.result==='3'?'alert':'clock')}</span><div class="ss-latest-value"><strong>${esc(latestValue)}</strong><span>${colour?'Average colour ΔE 2000':esc(kindLabel(latest))}</span></div><div class="ss-latest-bottom"><strong>${esc(reportDisplay(latest)?.Model||'Display')}</strong><span>${esc(briefDate(latest))}</span>${resultPill(latest)}</div></a>`:''}
 </div><div class="ss-quick-actions"><button class="ss-tile ss-utility-tile" data-action="report-library"><span class="ss-utility-symbol">${icon('chart')}</span><strong class="ss-utility-value">${D.reportCount}<small>reports</small></strong><div class="ss-tile-footer"><h3>Result history</h3><p>${reportCounts.calibration} calibration · ${reportCounts.conformance} conformance</p>${icon('chevron')}</div></button>
 <button class="ss-tile ss-utility-tile" data-action="activity"><span class="ss-utility-symbol">${icon('sync')}</span><strong class="ss-utility-value">${esc(time)}<small>last sync · ${esc(D.source.timezone||'UTC')}</small></strong><div class="ss-tile-footer"><h3>Client connection</h3><p>${canViewConnection()?'Connection details and sync status':D.source.lastSync?'View sync details':'Waiting for first sync'}</p>${icon('chevron')}</div></button>
 <button class="ss-tile ss-utility-tile" data-action="task-guide"><span class="ss-utility-symbol">${icon('sliders')}</span><span class="ss-workflow-symbol" aria-hidden="true">${icon('display')}<span></span>${icon('check')}</span><div class="ss-tile-footer"><h3>Calibration workflow</h3><p>Set targets, measure, verify</p>${icon('chevron')}</div></button></div>
 <section class="op-surface ss-recent-results"><header class="op-section-heading"><h2>Recent results</h2><button class="text-button" data-action="report-library">All reports ${icon('arrow')}</button></header>${reportList(records.slice(0,3),'No reports received.')}</section></section>
 <aside class="ss-target-column"><header class="ss-section-heading"><div><span class="ss-overline">WORKSTATION</span><h2>Current targets</h2><p>${esc(w.WorkstationName||'Not selected')}</p></div><button class="ss-round-button" data-action="targets" aria-label="Open workstation target settings">${icon('sliders')}</button></header>
 <div class="ss-delivery"><span class="ss-delivery-dot ${pending?'pending':''}"></span><span>${pending?'Changes waiting for client sync':w.id?'Last received target values':'No targets received'}</span></div>
 <div class="ss-target-grid">${softTargetTile('Response curve',curve==='Gamma'?'Gamma '+targetValue('Gamma'):curve,'','curve','Calibration response')}${softTargetTile('White luminance',targetValue('WhiteLevel'),'cd/m²','luminance','Calibration target')}${softTargetTile('White point',temp||'Not reported','','temperature','Colour temperature target')}${softTargetTile('Gamut',gamut==='native'?'Native':gamut,'','gamut','Calibration colour space')}</div>
 <div class="ss-target-actions"><button class="button primary" data-action="${targetEditor().canManage?'edit-targets':'targets'}">${targetEditor().canManage?'Edit targets':'View targets'} ${icon('arrow')}</button><button class="text-button" data-action="task-guide">How calibration works ${icon('info')}</button></div>
 <div class="ss-scope-note">${icon('display')}<span>Applies to ${esc(w.WorkstationName||'the selected workstation')}${D.displays.length?' · '+D.displays.length+' '+(D.displays.length===1?'display':'displays'):''}</span></div></aside></div></div>`;
}
function reportMetricPreview(report){
 const values=(report?.steps||[]).flatMap(t=>Array.isArray(t.scores)?t.scores:[]);
 const colour=values.find(v=>v.name==='DeltaE ab 2000 (average)');
 const peak=values.find(v=>v.name==='Result Max Luminance');
 if(!colour&&!peak)return '';
 return `<div class="op-mini-metrics">${colour?`<div><strong>${esc(plain(colour.measured))}</strong><span>Average colour ΔE 2000</span></div>`:''}${peak?`<div><strong>${esc(plain(peak.measured).split(' (')[0])}</strong><span>Peak luminance</span></div>`:''}</div>`;
}

function calibrationDetail(){
 if(!H)return `<div class="page"><h1>Report unavailable</h1><p class="empty-state">No calibration or conformance report is available for this workstation. Run a task in PerfectChroma, sync the client, then refresh this page.</p><a class="button" href="#calibrations">View history</a></div>`;
 const hasColour=!!score('DeltaE ab 2000 (average)');
 const metrics=hasColour?[["Average colour ΔE 2000",'DeltaE ab 2000 (average)'],["Maximum colour ΔE 2000",'DeltaE ab 2000 (max)'],['White temperature','Color Temperature'],['Peak luminance','Result Max Luminance']]:[['Average ΔE 2000 L','DeltaE L (average)'],['Maximum ΔE 2000 L','DeltaE L (max)'],['Peak luminance','Result Max Luminance'],['Contrast ratio','Result Contrast Ratio']];
 return `<div class="page"><a class="back-link" href="${esc(reportBack())}">${icon('arrow')}Back to previous view</a><div class="page-heading detail-heading"><div><span class="eyebrow">${esc(kindLabel(H).toUpperCase())} / REPORT ${esc(H.id)}</span><h1>${esc(kindLabel(H))} report</h1><p class="subtitle">${esc(currentDisplay?.Model||'Display')} / ${esc(H.date||'Date not reported')}</p></div><div class="heading-actions"><a class="button ghost" href="#${kindOf(H)==='calibration'?'calibrations':'conformance'}">All ${kindLabel(H).toLowerCase()} reports</a><a class="button" href="${esc(reportPdfUrl(H.id))}">${icon('download')}Download PDF</a><button class="button ghost" data-action="export">JSON</button></div></div><div class="result-banner ${H.result==='2'?'passed':''}">${icon(H.result==='3'?'alert':'info')}<div><strong>${esc(status(H.result))}</strong><p>${scores.some(s=>String(s.answer)==='0')?'Outside limits: '+esc(scores.filter(s=>String(s.answer)==='0').map(s=>plain(s.name)).slice(0,3).join(', '))+'.':'Client-reported result for the available measurements and limits.'}</p></div></div>
 ${quality.tristimulusAvailable===false?`<details class="op-help"><summary>Colour measurement limitations</summary><p>${esc(quality.note||'The synced measurements contain luminance but incomplete colour coordinates. A native pass does not establish full-colour accuracy, white point or gamut coverage.')}</p></details>`:''}
 ${reportTaskContext(H)}${reportQuestions(H)}${hasColour?'<p class="result-note">Colour scores below are reported by PerfectChroma. Gamut coverage is not supplied by this report.</p>':''}
 <div class="report-metrics">${metrics.map(([label,key])=>{const s=score(key);return `<div class="report-metric ${String(s?.answer)==='0'?'alert':''}"><span class="metric-label">${label}</span><div><strong>${esc(scoreValue(key).split(' (')[0])}</strong></div><small>${s?.limit?'Limit / target '+esc(plain(s.limit)):'Reported by native client'}</small></div>`;}).join('')}</div>
 <div class="detail-layout"><div><section class="chart-panel"><div class="chart-top"><div><h2 id="chart-title">Report measurements</h2><p id="chart-subtitle">Native report data</p></div><div class="segmented" role="group" aria-label="Chart type"><button data-action="chart" data-chart="luminance">Luminance</button><button data-action="chart" data-chart="de">ΔE 2000 L</button></div></div><div class="chart-legend" id="chart-legend"></div><div class="graph-wrapper" id="graph-wrapper"></div><div class="chart-foot"><span id="chart-foot-label"></span><span>Hover or use ← → to inspect</span></div></section>
 <div class="data-tabs" role="tablist" aria-label="Report data"><button role="tab" id="tab-results" data-action="table" data-table="results" aria-controls="report-table">Test results <span>${scores.length}</span></button><button role="tab" id="tab-measurements" data-action="table" data-table="measurements" aria-controls="report-table">Measurements <span>${Array.isArray(H.measurements)?H.measurements.length:0}</span></button></div><div id="report-table" role="tabpanel"></div><p class="result-note">${icon('info')}ΔE 2000 L describes luminance deviation. It does not represent full colour accuracy or gamut coverage.</p></div><aside class="context-panel"><h2>Test context</h2><div class="context-device">${currentDisplay?visual(currentDisplay):''}<div><h3>${esc(currentDisplay?.Model||'Display')}</h3><p>${esc(currentDisplay?.Manufacturer||'')}</p></div></div>${defs([['Workstation',D.workstation.WorkstationName],['Display category',H.header['Display Category']],['Technology',H.header['Display Technology']],['Sensor',[H.header['Sensor Manufacturer'],H.header['Sensor Model']].filter(Boolean).join(' ')],['LUT interface',H.header['LUT Interface']],['Performed',H.date]])}<div class="context-divider"></div><p class="context-note">Current targets may differ from the settings used for this test.</p><button class="text-button" data-action="targets">Workstation targets ${icon('arrow')}</button></aside></div></div>`;
}

function reportList(items,empty){return items.length?`<div class="op-report-list">${items.map(h=>`<a class="op-report-row" data-report="${h.id}" href="${esc(reportUrl(h.id))}"><span class="op-report-symbol">${glassIcon('report')}</span><span class="op-report-name"><strong>${esc(kindLabel(h))}</strong><small>${esc(reportDisplay(h)?.Model||'Display '+h.displayid)}</small></span><time title="${esc(h.date)}">${esc(briefDate(h))}</time>${resultPill(h)}${icon('chevron')}</a>`).join('')}</div>`:`<p class="empty-state">${esc(empty)}</p>`;}

const inventoryState={q:new URLSearchParams(location.search).get('inv_q')||'',group:new URLSearchParams(location.search).get('inv_group')||'',station:new URLSearchParams(location.search).get('inv_station')||''};
const textMatches=(text,q=inventoryState.q)=>String(text).toLocaleLowerCase().includes(q.toLocaleLowerCase().trim());
const stationMatches=w=>(!inventoryState.group||String(w.workgroupId)===inventoryState.group)&&(!inventoryState.station||String(w.id)===inventoryState.station);
function inventoryToolbar(level){
 return `<form class="inventory-toolbar" id="inventory-filter"><label class="filter-search"><span>Search ${level==='workgroup'?'workstations':level}</span><input name="inv_q" type="search" maxlength="120" value="${esc(inventoryState.q)}" placeholder="Name, model or serial"></label>
 ${['workstations','displays'].includes(level)?`<label><span>Workgroup</span><select name="inv_group"><option value="">All workgroups</option>${groups.map(g=>`<option value="${g.id}" ${String(g.id)===inventoryState.group?'selected':''}>${esc(g.name)}</option>`).join('')}</select></label>`:''}
 ${level==='displays'?`<label><span>Workstation</span><select name="inv_station"><option value="">All workstations</option>${D.stations.map(w=>`<option value="${w.id}" ${String(w.id)===inventoryState.station?'selected':''}>${esc(w.name)}</option>`).join('')}</select></label>`:''}
 <button class="button" type="submit">Apply</button><button class="text-button" type="button" data-action="clear-inventory">Clear</button></form>`;
}
const noMatches='<p class="empty-state">No matching devices or groups. Clear the filters to see this studio’s inventory.</p>';
function groupRow(group){return `<a class="entity-row" data-entity="workgroup" data-id="${group.id}" href="${groupLink(group.id)}">${entityIcon('workgroup')}<span class="entity-main"><strong>${esc(group.name)}</strong><small>${group.workstationCount} workstation${group.workstationCount===1?'':'s'}</small></span><span class="entity-count">${group.displayCount} displays</span>${icon('chevron')}</a>`;}
function stationRow(w){return `<a class="entity-row" data-entity="workstation" data-id="${w.id}" href="${esc(stationUrl(w.id))}">${entityIcon('workstation')}<span class="entity-main"><strong>${esc(w.name||'Workstation '+w.id)}</strong><small>${esc(w.workgroupName)} · ${w.lastSync?'Last sync '+esc(w.lastSync):'No sync received'}</small></span><span class="entity-count">${w.displayCount} displays</span>${icon('chevron')}</a>`;}

function studioPage(){const f=hierarchy.facility;return `<div class="page operator-page">${operatorHeading('Studio',f.name,`<button class="button" data-entity="studio">${icon('info')}Details</button>`)}${inventoryNav('studio')}<div class="op-summary op-summary-three"><a href="#workgroups"><span>Workgroups</span><strong>${groups.length}</strong></a><a href="#workstations"><span>Workstations</span><strong>${D.stations.length}</strong></a><a href="#displays"><span>Displays</span><strong>${fleetDisplays.length}</strong></a></div><section class="op-surface"><header class="op-section-heading"><h2>Workgroups</h2></header><div class="entity-list">${groups.map(groupRow).join('')||noMatches}</div></section></div>`;}
function workgroupsPage(){const items=groups.filter(g=>textMatches(g.name));return `<div class="page operator-page">${operatorHeading('Workgroups',D.facility)}${inventoryNav('workgroups')}${inventoryToolbar('workgroups')}<section class="op-surface"><header class="op-section-heading"><h2>${items.length} ${items.length===1?'workgroup':'workgroups'}</h2></header><div class="entity-list">${items.map(groupRow).join('')||noMatches}</div></section></div>`;}
function workgroupDetailPage(id){const g=groups.find(g=>String(g.id)===String(id));if(!g)return unavailable('Workgroup','workgroups');return `<div class="page operator-page">${operatorHeading(g.name,D.facility,`<button class="button" data-entity="workgroup" data-id="${g.id}">Details ${icon('info')}</button>`,'workgroup')}${inventoryNav('workgroups')}<section class="op-surface"><header class="op-section-heading"><h2>Workstations</h2><span>${g.workstationCount}</span></header><div class="entity-list">${D.stations.filter(w=>String(w.workgroupId)===String(id)).map(stationRow).join('')||noMatches}</div></section></div>`;}
function workstationsPage(){const items=D.stations.filter(w=>stationMatches(w)&&textMatches(w.name+' '+w.workgroupName));return `<div class="page operator-page">${operatorHeading('Workstations',D.facility)}${inventoryNav('workstations')}${inventoryToolbar('workstations')}<section class="op-surface"><header class="op-section-heading"><h2>${items.length} ${items.length===1?'workstation':'workstations'}</h2><span>Select to inspect</span></header><div class="entity-list">${items.map(stationRow).join('')||noMatches}</div></section></div>`;}

function unavailable(type,back){return `<div class="page">${inventoryNav(back)}<h1>${type} unavailable</h1><p class="empty-state">This item is not available in the selected PerfectChroma workspace.</p><a class="text-button" href="#${back}">Back to ${back} ${icon('arrow')}</a></div>`;}
function entityTabs(items,active){return `<nav class="entity-tabs" aria-label="Detail sections">${items.map(([key,label,url])=>`<a href="${esc(url)}" ${key===active?'aria-current="page"':''}>${esc(label)}</a>`).join('')}</nav>`;}
function canViewConnection(){
 return C.syncAvailable===true && typeof C.connectionUrl==='string' && C.connectionUrl.length>0;
}
function syncSummary(inPanel=false){
 const connection = !canViewConnection()
  ? '<p class="chroma-connection-note">Desktop connection details are unavailable for this account.</p>'
  : inPanel
   ? `<section class="chroma-connection" aria-labelledby="chroma-connection-title">
       <h3 id="chroma-connection-title">Desktop connection details</h3>
       <p>Open <strong>Remote Management</strong> in the PerfectChroma desktop app, enter these details, then choose <strong>Enable Remote Management</strong>.</p>
       <button type="button" class="button" data-action="load-connection" aria-controls="chroma-connection-fields" aria-expanded="false">Show connection details</button>
       <div id="chroma-connection-fields" hidden></div>
       <p class="chroma-connection-feedback" role="status" aria-live="polite"></p>
      </section>`
   : '<button type="button" class="button" data-action="activity">View connection details</button>';
 return `<div class="sync-summary"><h2>Client synchronization</h2>${connection}<p class="subtitle">If Remote Management is already enabled, select <strong>Sync Now</strong> in PerfectChroma, then refresh this page.</p>${defs([['Workstation',D.workstation.WorkstationName],['Server',D.source.host],['Last received sync',D.source.lastSync],['Client version',D.workstation.appversion]])}<p class="result-note">Last sync records a past connection. It does not establish that the workstation is online or a calibration has completed.</p><button class="button" data-action="refresh">Refresh server data</button></div>`;
}

const connectionFields = [
 ['serverAddress','Server address'],
 ['username','Username'],
 ['password','Password'],
];
let connectionRequest;

function clearConnection(){
 connectionRequest?.abort();
 connectionRequest=undefined;
 const panel=dialog.querySelector('.chroma-connection');
 if(!panel)return;
 const fields=panel.querySelector('#chroma-connection-fields');
 fields.replaceChildren();
 fields.hidden=true;
 panel.querySelector('.chroma-connection-feedback').textContent='';
 const toggle=panel.querySelector('[data-action="load-connection"]');
 toggle.removeAttribute('aria-disabled');
 toggle.textContent='Show connection details';
 toggle.setAttribute('aria-expanded','false');
}

async function loadConnection(button){
 if(!canViewConnection() || !dialog.open || !dialog.contains(button) || connectionRequest)return;
 if(button.getAttribute('aria-expanded')==='true'){
  clearConnection();
  return;
 }
 const panel=button.closest('.chroma-connection');
 const fields=panel.querySelector('#chroma-connection-fields');
 const feedback=panel.querySelector('.chroma-connection-feedback');
 const request=new AbortController();
 connectionRequest=request;
 button.setAttribute('aria-disabled','true');
 feedback.textContent='Loading connection details…';
 try{
  const endpoint=new URL(C.connectionUrl,location.href);
  if(endpoint.origin!==location.origin)throw new Error('Invalid connection endpoint');
  const response=await fetch(endpoint,{credentials:'same-origin',cache:'no-store',redirect:'error',headers:{Accept:'application/json'},signal:request.signal});
  if(!dialog.open || !panel.isConnected || request.signal.aborted)return;
  if(response.status===401 || response.status===419){
   feedback.textContent='Sign in again to view connection details.';
   return;
  }
  if(response.status===403 || response.status===404){
   feedback.textContent='Desktop connection details are unavailable for this account.';
   return;
  }
  if(!response.ok)throw new Error('Connection details unavailable');
  const credentials=await response.json();
  if(!dialog.open || !panel.isConnected || request.signal.aborted)return;
  if(!connectionFields.every(([name])=>typeof credentials?.[name]==='string' && credentials[name].length))throw new Error('Invalid connection details');
  fields.innerHTML=connectionFields.map(([name,label])=>`<div class="chroma-connection-field">
   <label for="chroma-connection-${name}">${label}</label>
   <div class="chroma-connection-value"><input id="chroma-connection-${name}" type="${name==='password'?'password':'text'}" readonly autocomplete="off" spellcheck="false">
   ${name==='password'?'<button type="button" class="button" data-action="reveal-connection-password" aria-controls="chroma-connection-password">Show password</button>':''}
   <button type="button" class="button" data-action="copy-connection" data-connection-field="${name}" aria-label="Copy ${label.toLowerCase()}">Copy</button></div>
  </div>`).join('');
  for(const [name] of connectionFields)fields.querySelector(`#chroma-connection-${name}`).value=credentials[name];
  fields.hidden=false;
  button.textContent='Hide connection details';
  button.setAttribute('aria-expanded','true');
  feedback.textContent='Connection details loaded.';
 }catch{
  if(!request.signal.aborted && dialog.open && panel.isConnected)feedback.textContent='Could not load connection details. Try again.';
 }finally{
  if(connectionRequest===request){
   connectionRequest=undefined;
   button.removeAttribute('aria-disabled');
  }
 }
}

function revealConnectionPassword(button){
 const input=dialog.querySelector('#chroma-connection-password');
 if(!input)return;
 const reveal=input.type==='password';
 input.type=reveal?'text':'password';
 button.textContent=reveal?'Hide password':'Show password';
}

async function copyConnection(button){
 const field=connectionFields.find(([name])=>name===button.dataset.connectionField);
 if(!field)return;
 const [name,label]=field;
 const panel=button.closest('.chroma-connection');
 const input=panel.querySelector(`#chroma-connection-${name}`);
 const feedback=panel.querySelector('.chroma-connection-feedback');
 if(!input?.value || !dialog.open)return;
 try{
  await navigator.clipboard.writeText(input.value);
  if(dialog.open && input.isConnected)feedback.textContent=`${label} copied.`;
 }catch{
  if(!dialog.open || !input.isConnected)return;
  if(input.type==='password'){
   feedback.textContent='Clipboard unavailable. Show the password to copy it manually.';
   return;
  }
  input.select();
  feedback.textContent='Clipboard unavailable. Copy the selected text manually.';
 }
}

function workstationDetailPage(id,section='displays'){
 const w=D.stations.find(w=>String(w.id)===String(id));if(!w)return unavailable('Workstation','workstations');
 if(String(id)!==String(D.workstation.id))return `<div class="page">${operatorHeading(w.name,'','','workstation')}<a class="button" href="${esc(stationUrl(id))}">Open workstation</a></div>`;
 const tabs=entityTabs([['displays','Displays',`#workstation-${id}`],['targets','Targets',`#workstation-${id}-targets`],['results','Results',`#workstation-${id}-results`],['sync','Sync',`#workstation-${id}-sync`]],section);
 let content=section==='targets'?`<section class="op-surface op-detail-surface station-targets">${targetSummary()}</section>`:section==='sync'?`<section class="op-surface op-detail-surface">${syncSummary()}</section>`:section==='results'?`<section class="op-surface"><header class="op-section-heading"><h2>Recent results</h2><div class="history-links"><a class="text-button" href="${esc(historyUrl('calibration',{page:1,filter_display:null}))}">Calibration</a><a class="text-button" href="${esc(historyUrl('conformance',{page:1,filter_display:null}))}">Conformance</a></div></header>${reportList(records.slice(0,10),'No reports received.')}</section>`:`<div class="op-layout"><section class="op-surface"><header class="op-section-heading"><h2>Displays <span class="count">${D.displays.length}</span></h2><a class="text-button" href="#displays">All displays ${icon('arrow')}</a></header>${deviceTable(D.displays)}</section><aside class="op-surface"><header class="op-section-heading"><h2>Workstation actions</h2></header>${taskActions()}</aside></div>`;
 return `<div class="page operator-page"><a class="back-link" href="#workstations">${icon('arrow')}Workstations</a>${operatorHeading(w.name,w.workgroupName,`<button class="button" data-entity="workstation" data-id="${id}">Details ${icon('info')}</button>`,'workstation')}${tabs}${content}</div>`;
}
function displaysPage(){const items=fleetDisplays.filter(d=>{const w=D.stations.find(w=>String(w.id)===String(d.workstationId));return w&&stationMatches(w)&&textMatches([d.model,d.manufacturer,d.serial,w.name,w.workgroupName].join(' '));});return `<div class="page operator-page">${operatorHeading('Displays',D.facility)}${inventoryNav('displays')}${inventoryToolbar('displays')}<section class="op-surface"><header class="op-section-heading"><h2>${items.length} ${items.length===1?'display':'displays'}</h2><span>Select to inspect</span></header><div class="entity-list">${items.map(d=>{const w=D.stations.find(w=>String(w.id)===String(d.workstationId));const local=D.displays.find(v=>String(v.id)===String(d.id));return `<a class="entity-row" data-entity="display" data-id="${d.id}" href="${esc(fleetDisplayUrl(d))}">${entityIcon('display')}<span class="entity-main"><strong>${esc(d.model||'Display '+d.id)}</strong><small>${esc(w.name)} · ${esc(d.serial||d.manufacturer)}</small></span><span class="entity-count">${local?resultPill(local.latest):esc(w.workgroupName)}</span>${icon('chevron')}</a>`;}).join('')||noMatches}</div></section></div>`;}

function resultCard(label,h){return `<section class="device-result-card"><span class="eyebrow">${label}</span>${h?`<div class="section-title"><h2>${esc(status(h.result))}</h2><span class="status-chip ${h.result==='2'?'passed':''}">${esc(kindLabel(h))}</span></div><p>${esc(h.date||'Date not reported')}</p><a class="text-button" href="${esc(reportUrl(h.id))}">Open report ${icon('arrow')}</a>`:'<h2>No result received</h2><p>Run this test in PerfectChroma and sync the client.</p>'}</section>`;}

function displayDetailPage(id,section='overview'){
 const d=D.displays.find(d=>String(d.id)===String(id));if(!d)return unavailable('Display','displays');
 const tabs=entityTabs([['overview','Overview',displayUrl(id)],['calibration','Calibration',historyUrl('calibration',{filter_display:id,page:1},`display-${id}-calibration`)],['conformance','Conformance',historyUrl('conformance',{filter_display:id,page:1},`display-${id}-conformance`)],['profiles','Profile events',historyUrl('profile',{filter_display:id,page:1},`display-${id}-profiles`)]],section);
 let content;
 if(section!=='overview')content=String(D.historyFilters?.display)!==String(id)?`<a class="button" href="${esc(historyUrl(section==='profiles'?'profile':section,{filter_display:id,page:1},`display-${id}-${section}`))}">Load display history</a>`:`<section class="op-history-surface">${historyContent(section==='profiles'?'profile':section,id)}</section>`;
 else content=`<div class="op-layout"><div class="op-primary"><section class="op-surface"><header class="op-section-heading"><h2>Latest results</h2></header><div class="op-display-results">${drawerResult('Calibration',d.calibration)}${drawerResult('Conformance',d.conformance)}</div></section><section class="op-surface"><header class="op-section-heading"><h2>Recent results</h2></header>${reportList(d.recentReports||[],'No reports received.')}</section></div><aside class="op-surface op-detail-surface"><h2 class="op-spec-title">Display information</h2>${defs([['Manufacturer',d.Manufacturer],['Serial',d.SerialNumber],['Resolution',d.ResolutionHorizontal?d.ResolutionHorizontal+' × '+d.ResolutionVertical:null],['Size',d.ScreenSize],['Technology',d.DisplayTechnology]])}<button class="button op-drawer-link" data-action="targets">Workstation targets ${icon('arrow')}</button></aside></div>`;
 return `<div class="page operator-page"><a class="back-link" href="#displays">${icon('arrow')}Displays</a>${operatorHeading(d.Model||'Display '+id,D.workstation.WorkstationName,`<button class="button" data-entity="display" data-id="${id}">Details ${icon('info')}</button>`,'display')}${tabs}${content}</div>`;
}
function historyContent(kind,displayId=null){
 const f=D.historyFilters||{display:'',status:'',q:'',from:'',to:''},p=D.historyPages?.[kind]||{items:[],total:0,page:1,lastPage:1,perPage:25};
 const route=displayId?`display-${displayId}-${kind==='profile'?'profiles':kind}`:kind==='calibration'?'calibrations':'conformance';
 const from=p.total?(p.page-1)*p.perPage+1:0,to=Math.min(p.page*p.perPage,p.total);
 return `<form id="history-filter" class="history-toolbar" data-route="${route}"><label class="filter-search"><span>Search reports</span><input name="q" type="search" maxlength="120" value="${esc(f.q)}" placeholder="Report, model or serial"></label>
 ${displayId?`<input type="hidden" name="filter_display" value="${displayId}">`:`<label><span>Display</span><select name="filter_display"><option value="">All workstation displays</option>${D.displays.map(d=>`<option value="${d.id}" ${String(d.id)===f.display?'selected':''}>${esc(d.Model||d.id)}</option>`).join('')}</select></label>`}
 <label><span>Result</span><select name="filter_status"><option value="">All results</option>${['2','3','4','5'].map(v=>`<option value="${v}" ${v===f.status?'selected':''}>${status(v)}</option>`).join('')}</select></label><label><span>From</span><input type="date" name="date_from" value="${esc(f.from)}"></label><label><span>To</span><input type="date" name="date_to" value="${esc(f.to)}"></label><button class="button" type="submit">Apply filters</button><a class="text-button" href="${esc(historyUrl(kind,{filter_display:displayId,filter_status:null,q:null,date_from:null,date_to:null,page:1},route))}">Clear</a></form>
 <div class="section-title"><h2>${kind==='profile'?'Profile events':'Results'} <span class="count">${p.total}</span></h2><span class="list-range">${from}–${to} of ${p.total}</span></div>
 ${kind==='profile'?(p.items.length?`<div class="history-list">${p.items.map(h=>`<div class="profile-event-row"><strong>${esc(h.name||'Profile creation')}</strong><time>${esc(h.date)}</time></div>`).join('')}</div>`:'<p class="empty-state">No profile events match these filters.</p>'):reportList(p.items,'No results match these filters. Clear the filters or sync a new client report.')}
 <div class="pagination" aria-label="History pages">${p.page>1?`<a class="button" href="${esc(historyUrl(kind,{page:p.page-1},route))}">Previous</a>`:'<span></span>'}<span>Page ${p.page} of ${p.lastPage}</span>${p.page<p.lastPage?`<a class="button" href="${esc(historyUrl(kind,{page:p.page+1},route))}">Next</a>`:'<span></span>'}</div>
 <details class="op-help"><summary>About report dates</summary><p>${esc(D.historyTimeNote)}</p></details>${kind==='profile'?'<p class="result-note">These events are client metadata. No ICC or LUT file is available for download.</p>':''}`;
}


// History is the client's execution evidence. Scheduled definitions remain in Tasks.
const reportsUrl=(changes={})=>workspaceUrl('history-reports',changes);
function reportEndpoint(id,suffix=''){
 const url=new URL(C.base,location.href);url.pathname+='/reports/'+encodeURIComponent(id)+suffix;url.search='';
 if(D.workstation.id)url.searchParams.set('workstation',D.workstation.id);return url.toString();
}
const reportPdfUrl=id=>reportEndpoint(id,'/pdf');
function reportsExportUrl(format){const url=new URL(reportsUrl());url.pathname+='/reports/export';url.hash='';url.searchParams.delete('page');url.searchParams.set('format',format);return url.toString();}
function reportExportChooser(){openPanel('Export reports',`<p class="op-drawer-subtitle">${D.reportSummary?.total??0} results · ${esc(D.workstation.WorkstationName||'No workstation')}</p><div class="report-library"><a href="${esc(reportsExportUrl('csv'))}">${icon('download')}<span><strong>CSV spreadsheet</strong><small>All results matching the current filters</small></span>${icon('chevron')}</a><a href="${esc(reportsExportUrl('pdf'))}">${icon('download')}<span><strong>PDF summary</strong><small>Report list with dates, devices and results</small></span>${icon('chevron')}</a></div>`,'HISTORY & REPORTS');}
function reportTaskContext(h){
 const t=h?.task,labels=['Start-up','Once','Daily','Weekly','Monthly','Quarterly','Semiannually','Annually'];
 return `<div class="report-task-context"><span>${icon(t?'calendar':'info')}${t?`Task #${t.id} · ${esc(labels[Number(t.scheduleType)]||'Schedule')}`:'No linked task'}</span>${t?`<a class="text-button" href="${esc(reportsUrl({report_task:t.id,report_type:null,report_category:null,filter_status:null,q:null,date_from:null,date_to:null,page:1}))}">Task history ${icon('arrow')}</a>${t.available&&taskRows().some(row=>String(row.id)===String(t.id))?`<button class="text-button" data-action="task-details" data-task-id="${t.id}">View task</button>`:''}`:'<small>The client report has no associated remote task.</small>'}</div>`;
}
function reportQuestions(h){
 const sections=(h?.steps||[]).filter(s=>Array.isArray(s?.questions)&&s.questions.length);
 return sections.map(s=>`<section class="report-checks"><h3>${esc(plain(s.name)||'Visual checks')}</h3>${s.questions.filter(q=>q&&typeof q==='object').map(q=>{const answer=String(q.answer??''),lower=answer.toLowerCase().trim(),reverse=['yes','1','true'].includes(String(q.reverse??'').toLowerCase()),ok=(lower==='yes')!==reverse;return `<div class="report-check"><span>${esc(plain(q.text||q.name))}</span><strong>${esc(answer||'Not answered')}</strong><small>${['yes','no'].includes(lower)?(ok?'Passed':'Outside limits'):'Reported'}</small></div>`;}).join('')}</section>`).join('');
}
function detail(){
 if(!H||['calibration','conformance','awl','vwl'].includes(kindOf(H)))return calibrationDetail();
 return `<div class="page operator-page"><a class="back-link" href="${esc(reportBack())}">${icon('arrow')}Back to history</a>${operatorHeading(kindLabel(H)+' report',`${currentDisplay?.Model||'Display'} · ${briefDate(H)}`,`<a class="button" href="${esc(reportPdfUrl(H.id))}">${icon('download')}Download PDF</a><button class="button ghost" data-action="export">JSON</button>`)}<section class="op-surface generic-report"><div class="op-drawer-report-status">${resultPill(H)}<span>Report #${H.id}</span></div><h2>${esc(H.name)}</h2>${reportTaskContext(H)}${reportQuestions(H)}${scores.length?`<table class="step-table"><thead><tr><th>Metric</th><th>Measured</th><th>Limit</th><th>Result</th></tr></thead><tbody>${scores.map(s=>`<tr><td>${esc(plain(s.name))}</td><td>${esc(plain(s.measured))}</td><td>${esc(plain(s.limit))}</td><td>${String(s.answer)==='1'?'Passed':String(s.answer)==='0'?'Outside limits':'Reported'}</td></tr>`).join('')}</tbody></table>`:''}${!scores.length&&!steps.some(s=>s.questions?.length)?'<p class="empty-state">The client supplied a result without measurement or question details.</p>':''}</section></div>`;
}
function reportsPage(){
 const f=D.historyFilters||{},p=D.historyPages?.all||{items:[],total:0,page:1,lastPage:1,perPage:25},summary=D.reportSummary||{total:0,passed:0,review:0,other:0};
 const active=f.category||'all',from=p.total?(p.page-1)*p.perPage+1:0,to=Math.min(p.page*p.perPage,p.total);
 const advancedCount=[f.type,f.from,f.to].filter(Boolean).length,hasFilters=[f.q,f.display,f.status,f.type,f.from,f.to,f.task].some(Boolean),linked=true;
 return `<div class="page operator-page reports-page">${operatorHeading('History & Reports',D.workstation.WorkstationName,'')}${workstationPicker()}
 <div class="reports-category-bar"><nav class="entity-tabs reports-tabs" aria-label="Report category">${[['all','All reports',reportCounts.all??D.reportCount],['calibration','Calibration',reportCounts.calibration],['scheduler','Conformance & tests',reportCounts.scheduler??reportCounts.conformance]].map(([key,label,count])=>`<a href="${esc(reportsUrl({report_category:key==='all'?null:key,report_type:null,report_task:null,page:1}))}" ${active===key?'aria-current="page"':''}>${label}<span>${count||0}</span></a>`).join('')}</nav><a class="text-button" href="#tasks">Tasks & schedules ${icon('arrow')}</a></div>
 <form id="history-filter" data-route="history-reports" class="history-toolbar reports-toolbar"><div class="reports-primary-filters"><label class="filter-search"><span>Search reports</span><input name="q" type="search" maxlength="120" value="${esc(f.q||'')}" placeholder="Report, model or serial"></label><label><span>Display</span><select name="filter_display"><option value="">All displays</option>${D.displays.map(d=>`<option value="${d.id}" ${String(d.id)===f.display?'selected':''}>${esc(d.Model||d.id)}</option>`).join('')}</select></label><label><span>Result</span><select name="filter_status"><option value="">All results</option>${['2','3','4','5'].map(key=>`<option value="${key}" ${key===f.status?'selected':''}>${resultLabel(key)}</option>`).join('')}</select></label><button class="button filter-toggle" type="button" data-action="report-filters" aria-controls="report-extra-filters" aria-expanded="${advancedCount>0}">${icon('sliders')}More filters${advancedCount?`<span>${advancedCount}</span>`:''}</button><button class="button primary" type="submit">Apply</button>${hasFilters?`<a class="text-button" href="${esc(reportsUrl({filter_display:null,filter_status:null,report_type:null,report_task:null,q:null,date_from:null,date_to:null,page:1}))}">Clear</a>`:''}</div>
 <div id="report-extra-filters" class="reports-extra-filters" ${advancedCount?'':'hidden'}><label><span>Test type</span><select name="report_type"><option value="">All types</option>${Object.entries(D.reportTypes||{}).filter(([key])=>!f.category||(f.category==='calibration'?key==='cal':key!=='cal')).map(([key,label])=>`<option value="${key}" ${key===f.type?'selected':''}>${esc(label)}</option>`).join('')}</select></label><label><span>From</span><input type="date" name="date_from" value="${esc(f.from||'')}"></label><label><span>To</span><input type="date" name="date_to" value="${esc(f.to||'')}"></label></div></form>
 ${f.task?`<div class="report-filter-chip">Task #${esc(f.task)}<a href="${esc(reportsUrl({report_task:null,page:1}))}" aria-label="Remove task filter">${icon('close')}</a></div>`:''}
 <div class="reports-summary"><strong>${summary.total} results</strong><span>${icon('check')}${summary.passed} passed</span><span>${icon('alert')}${summary.review} to review</span>${summary.other?`<span>${summary.other} skipped / cancelled</span>`:''}<small>${from}–${to} of ${p.total}</small></div>
 <section class="op-surface reports-results" aria-label="Report results"><div class="reports-table-scroll"><table data-tw-table="chroma-history" data-tw-total="${p.total}" data-tw-title="History & Reports" class="reports-table"><thead><tr><th scope="col">Report</th><th scope="col">Display</th><th scope="col">Performed</th><th scope="col">Result</th>${linked?'<th scope="col">Linked task</th>':''}<th scope="col"><span class="visually-hidden">Open</span></th></tr></thead><tbody>${p.items.map(h=>{const d=reportDisplay(h),secondary=d?.SerialNumber&&d.SerialNumber!==d.Model?d.SerialNumber:d?.Manufacturer;return `<tr><td class="report-cell-type"><a class="report-title-link" data-report="${h.id}" href="${esc(reportUrl(h.id))}" title="${esc(h.name)}"><strong>${esc(kindLabel(h))}</strong><small>#${h.id}</small></a></td><td class="report-cell-display"><a class="text-button report-device-link" data-entity="display" data-id="${h.displayid}" href="${displayUrl(h.displayid)}">${esc(d?.Model||h.displayid)}</a>${secondary?`<small>${esc(secondary)}</small>`:''}</td><td class="report-cell-date"><time title="${esc(h.date)}">${esc(briefDate(h))}</time></td><td class="report-cell-status">${resultPill(h)}</td>${linked?`<td class="report-cell-task">${h.task?`<a class="text-button" href="${esc(reportsUrl({report_task:h.task.id,report_category:null,report_type:null,page:1}))}">#${h.task.id}</a><small>${esc(['Start-up','Once','Daily','Weekly','Monthly','Quarterly','Semiannually','Annually'][Number(h.task.scheduleType)]||'')}</small>`:'<span class="reports-unlinked">—</span>'}</td>`:''}<td class="report-cell-open"><a class="report-open" data-report="${h.id}" href="${esc(reportUrl(h.id))}" aria-label="Open report ${h.id}">${icon('chevron')}</a></td></tr>`;}).join('')||`<tr><td colspan="${linked?6:5}"><div class="reports-empty"><h2>No reports found</h2><p>Clear the filters or sync a completed task from PerfectChroma.</p></div></td></tr>`}</tbody></table></div></section>
 <div class="pagination" aria-label="History pages">${p.page>1?`<a class="button" href="${esc(reportsUrl({page:p.page-1}))}">Previous</a>`:'<span></span>'}<span>Page ${p.page} of ${p.lastPage}</span>${p.page<p.lastPage?`<a class="button" href="${esc(reportsUrl({page:p.page+1}))}">Next</a>`:'<span></span>'}</div><details class="op-help reports-help"><summary>About report dates and linked tasks</summary><p>${esc(D.historyTimeNote)} Conformance &amp; tests includes conformance, luminance and test-pattern results, whether run manually or by a scheduler. A result is linked to a task only when the sync record identifies it.</p></details></div>`;
}

function historyPage(kind){return `<div class="page operator-page">${operatorHeading(kind==='calibration'?'Calibration history':'Conformance',D.workstation.WorkstationName,`<button class="button" data-action="task-guide">${icon('info')}Task guide</button>`)}${workstationPicker()}<section class="op-history-surface">${historyContent(kind)}</section></div>`;}

function drawTable(){
 document.querySelectorAll('[data-table]').forEach(b=>{const active=b.dataset.table===state.table;b.classList.toggle('active',active);b.setAttribute('aria-selected',active);b.tabIndex=active?0:-1;});
 const panel=document.getElementById('report-table');panel.setAttribute('aria-labelledby',`tab-${state.table}`);
 if(state.table==='results')panel.innerHTML=scores.length?`<div class="table-scroll"><table class="step-table"><thead><tr><th>METRIC</th><th>RESULT</th><th>LIMIT / TARGET</th><th>STATUS</th></tr></thead><tbody>${scores.map(s=>`<tr><td>${esc(plain(s.name).replace('DeltaE L','ΔE 2000 L'))}</td><td>${esc(plain(s.measured))}</td><td>${esc(plain(s.limit))||'—'}</td><td class="${String(s.answer)==='0'?'outside':'reported'}">${String(s.answer)==='0'?'Outside limit':String(s.answer)==='1'?'Passed':'Reported'}</td></tr>`).join('')}</tbody></table></div>`:'<p class="empty-state">No scores were included in this report.</p>';
 else panel.innerHTML=lum?`<p class="table-caption">${Array.isArray(H.measurements)?H.measurements.length:0} native measurement records. Chart values paired by RGB level; luminance in cd/m².</p><div class="table-scroll"><table class="measurement-table"><thead><tr><th>RGB LEVEL</th><th>TARGET Y</th><th>MEASURED Y</th><th>ΔE 2000 L</th></tr></thead><tbody>${lum.lines[0].points.map(p=>{const m=lum.lines[1].points.find(q=>q.x===p.x),v=de?.lines[0].points.find(q=>q.x===p.x);return `<tr><td>${p.x}</td><td>${p.y.toFixed(3)}</td><td>${m?m.y.toFixed(3):'—'}</td><td>${v?v.y.toFixed(3):'—'}</td></tr>`;}).join('')}</tbody></table></div>`:'<p class="empty-state">Paired luminance curves were not included. Export data to inspect available native records.</p>';
}
// Product-scoped task workspace; the existing client CALTASKS channel handles delivery.
const taskWorkspace=()=>D.taskWorkspace||{items:[],types:{},schedules:{},patterns:{},canManage:false};
const taskRows=()=>taskWorkspace().items||[];
const taskDisplay=t=>D.displays.find(d=>String(d.id)===String(t.displayId));
const scheduleLabel=t=>taskWorkspace().schedules?.[t.scheduleType]||'Client schedule';
const taskBadge=s=>`<span class="task-state tone-${esc(s?.tone||'neutral')}">${esc(s?.label||'Not reported')}</span>`;
function tasksPage(filter='all'){
 const ws=taskWorkspace(),items=taskRows().filter(t=>filter==='all'||t.kind===filter);
 return `<div class="page operator-page">${operatorHeading('Tasks & schedules',D.workstation.WorkstationName||'No workstation selected',`<button class="button" data-action="refresh-tasks">${icon('sync')}Refresh tasks</button>`)}
 <nav class="task-tabs" aria-label="Task categories">${[['all','All tasks','#tasks'],['calibration','Calibration','#tasks-calibration'],['scheduler','Scheduler','#tasks-scheduler']].map(([key,label,url])=>`<a href="${url}" ${filter===key?'aria-current="page"':''}>${label}<span>${key==='all'?taskRows().length:taskRows().filter(t=>t.kind===key).length}</span></a>`).join('')}</nav>
 <div class="task-toolbar-note"><span>${icon('clock')} Studio time · ${esc(ws.timezone||D.source.timezone)}</span><span>Tasks run in the PerfectChroma client after sync.</span></div>
 ${ws.schedulerEnabled===false?'<p class="task-notice">The client scheduler is off. Enable it in PerfectChroma to run scheduled tasks.</p>':''}
 <section class="op-surface task-list"><div class="task-list-heading"><span>Task / Display</span><span>Schedule</span><span>Next run</span><span>Client sync</span><span></span></div>${items.map(t=>`<button class="task-list-row" data-action="task-details" data-task-id="${t.id}"><span class="task-identity"><span class="task-list-icon">${icon(t.kind==='calibration'?'chart':'calendar')}</span><span><strong>${esc(t.label)}</strong><small>${esc(taskDisplay(t)?.Model||'Display '+t.displayId)}</small></span></span><span class="task-schedule"><strong>${esc(scheduleLabel(t))}</strong><small>${esc(t.startTime)} · ${t.activationKnown?(t.enabled?'Enabled':'Disabled'):'Activation unknown'}</small></span><span class="task-next">${esc(t.schedule?.key==='startup'?'At client start-up':t.nextRun||'—')}</span><span class="task-delivery">${taskBadge(t.delivery)}</span>${icon('chevron')}</button>`).join('')||`<div class="task-empty">${icon('calendar')}<h2>No ${filter==='all'?'':filter+' '}tasks yet</h2><p>Create a task for this workstation’s displays.</p>${ws.canManage?'<button class="button" data-action="add-task">Add task</button>':''}</div>`}</section></div>`;
}
function taskChooser(){
 const ws=taskWorkspace();
 if(!D.workstation.id||!ws.canManage){openPanel('Task creation unavailable','<p class="op-drawer-note">A synced PerfectChroma workstation and task management access are required.</p>','TASKS');return;}
 openPanel('Add task',`<p class="op-drawer-subtitle">${esc(D.workstation.WorkstationName)}</p><div class="task-choice"><button data-action="new-calibration-task" ${ws.types?.cal?'':'disabled'}><span class="task-choice-icon">${icon('chart')}</span><span><strong>Calibration task</strong><small>Schedule display calibration</small></span>${icon('chevron')}</button><button data-action="new-scheduler-task" ${Object.keys(ws.types||{}).some(k=>k!=='cal')?'':'disabled'}><span class="task-choice-icon">${icon('calendar')}</span><span><strong>Scheduler task</strong><small>Conformance, luminance or test pattern</small></span>${icon('chevron')}</button></div>`,'ADD TASK');
}
function taskForm(kind='calibration',task=null){
 const ws=taskWorkspace();if(!ws.canManage)return;
 const types=Object.entries(ws.types||{}).filter(([k])=>kind==='calibration'?k==='cal':k!=='cal');
 if(!types.length){openPanel('Task unavailable','<p class="op-drawer-note">This task is not reported in the selected client’s catalog.</p>','TASKS');return;}
 const type=task?.type||types[0][0],date=task?.startDate||ws.defaultDate,time=task?.startTime||ws.defaultTime||'09:00';
 const pilotDisplay=ws.pilotDisplayId;
 const displays=pilotDisplay?D.displays.filter(display=>String(display.id)===String(pilotDisplay)):D.displays;
 const scopedDisplay=pilotDisplay||location.hash.match(/^#display-(\d+)/)?.[1];
 const options=(rows,value)=>rows.map(([key,label])=>`<option value="${esc(key)}" ${String(key)===String(value)?'selected':''}>${esc(label)}</option>`).join('');
 const title=(task?'Edit ':'Add ')+(kind==='calibration'?'calibration task':'scheduler task');
 openPanel(title,`<div class="task-form-context"><strong>${esc(D.workstation.WorkstationName)}</strong><span>${esc(ws.timezone)} · runs in the desktop client</span></div><form id="chroma-task-form" data-task-id="${task?.id||''}" data-kind="${kind}">
 <label class="target-field"><span>Display</span><select name="display_id" ${task?'disabled':''}>${!task&&displays.length>1?`<option value="all" ${scopedDisplay?'':'selected'}>All ${displays.length} displays</option>`:''}${options(displays.map(d=>[d.id,d.Model||'Display '+d.id]),task?.displayId||scopedDisplay||(displays.length>1?'all':displays[0]?.id))}</select></label>
 <label class="target-field"><span>Task type</span><select name="type" required>${options(types,type)}</select></label>
 <label class="target-field" data-task-pattern><span>Test pattern</span><select name="pattern">${options(Object.entries(ws.patterns||{}),task?.pattern||Object.keys(ws.patterns||{})[0])}</select></label>
 <label class="target-field"><span>Schedule</span><select name="schedule_type" required>${options(Object.entries(ws.schedules||{}),task?.scheduleType||'1')}</select></label>
 <div class="task-date-row" data-task-start><label class="target-field"><span>Start date</span><input type="date" name="start_date" value="${esc(date)}" required></label><fieldset class="task-time-field"><legend>Start time</legend><div><select name="start_hour" aria-label="Start hour">${options(Array.from({length:24},(_,i)=>[String(i).padStart(2,'0'),String(i).padStart(2,'0')]),time.slice(0,2))}</select><span aria-hidden="true">:</span><select name="start_minute" aria-label="Start minute">${options(Array.from({length:60},(_,i)=>[String(i).padStart(2,'0'),String(i).padStart(2,'0')]),time.slice(3,5))}</select></div></fieldset></div>
 <label class="target-field" data-task-week><span>Day of week</span><select name="day_of_week">${options(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'].map((v,i)=>[i+1,v]),task?.dayOfWeek||'1')}</select></label>
 <label class="target-field" data-task-month><span>Day of month</span><select name="day_of_month">${options(Array.from({length:31},(_,i)=>[i+1,i+1]),task?.dayOfMonth||'1')}</select></label>
 <label class="task-enabled"><input type="checkbox" name="enabled" ${pilotDisplay?'disabled':(task&&!task.enabled?'':'checked')}><span>Enable task</span></label><p class="task-form-note">Saved tasks wait for Sync Now. Client receipt and execution are shown separately.</p><p class="task-form-error" id="task-form-error" role="alert" hidden></p><div class="task-form-actions"><button type="button" class="button" data-action="close-dialog">Cancel</button><button class="button primary" type="submit">${task?'Save changes':'Create task'}</button></div></form>`,'TASK SETTINGS');
 updateTaskFields();
}
function updateTaskFields(){const form=document.getElementById('chroma-task-form');if(!form)return;const schedule=String(form.elements.schedule_type.value),type=form.elements.type.value;form.querySelector('[data-task-pattern]').hidden=type!=='dtp';form.querySelector('[data-task-week]').hidden=schedule!=='3';form.querySelector('[data-task-month]').hidden=schedule!=='4';form.querySelector('[data-task-start]').hidden=schedule==='0';}
function taskDetails(id){const t=taskRows().find(t=>String(t.id)===String(id));if(!t)return;const ws=taskWorkspace();
 openPanel(t.label,`<p class="op-drawer-subtitle">${esc(taskDisplay(t)?.Model||'Display '+t.displayId)} · #${t.id}</p><div class="task-detail-states"><div><span>Client sync</span>${taskBadge(t.delivery)}</div><div><span>Schedule</span>${taskBadge(t.schedule)}</div><div><span>Last execution</span>${taskBadge(t.execution)}</div></div>${defs([['Workstation',D.workstation.WorkstationName],['Schedule',scheduleLabel(t)],['Start',t.scheduleType==='0'?'Client start-up':t.startDate+' · '+t.startTime],['Next run',t.nextRun],['Last run',t.lastRun],['Timezone',ws.timezone],...(t.type==='dtp'?[['Pattern',ws.patterns?.[t.pattern]||t.pattern]]:[])])}<a class="task-report-link" href="${esc(reportsUrl({report_task:t.id,report_category:null,report_type:null,filter_display:t.displayId,filter_status:null,q:null,date_from:null,date_to:null,page:1}))}">${icon('chart')}History & Reports <strong>${D.taskReportCounts?.[t.id]||0}</strong>${icon('arrow')}</a>${t.activationNote?`<p class="task-form-note">${esc(t.activationNote)}</p>`:''}<p class="task-form-note">Client sync confirms delivery. Only a client result confirms execution.</p>${ws.canManage?`<div class="task-detail-actions"><button class="button primary" data-action="edit-task" data-task-id="${t.id}">Edit task</button>${ws.pilotDisplayId?'':`<button class="button" data-action="toggle-task" data-task-id="${t.id}">${t.enabled?'Disable':'Enable'}</button>`}<button class="text-button task-delete" data-action="delete-task" data-task-id="${t.id}">Remove task</button></div>`:''}`,'SCHEDULED TASK');
}
async function requestTasks(payload=null,id=null){
 const ws=taskWorkspace(),url=new URL(ws.endpoint,location.href);if(url.origin!==location.origin)throw new Error('Invalid task endpoint.');if(id)url.pathname+='/'+encodeURIComponent(id);
 const options={method:payload?'POST':'GET',credentials:'same-origin',redirect:'error',headers:{Accept:'application/json'}};
 if(payload){options.headers['Content-Type']='application/json';options.headers['X-CSRF-TOKEN']=document.querySelector('meta[name="csrf-token"]')?.content||'';options.body=JSON.stringify(payload);}
 const response=await fetch(url,options),data=await response.json().catch(()=>null);
 if(!response.ok||!data?.ok)throw new Error(Object.values(data?.errors||{}).flat()[0]||data?.message||'Unable to save tasks. Refresh and try again.');
 D.taskWorkspace=data.taskWorkspace;return data.taskWorkspace;
}
document.addEventListener('submit',async e=>{
 if(e.target.id!=='chroma-task-form')return;e.preventDefault();const form=e.target,fields=new FormData(form),id=form.dataset.taskId,task=taskRows().find(t=>String(t.id)===id),button=form.querySelector('[type=submit]'),error=form.querySelector('#task-form-error');
 const selected=task?.displayId||fields.get('display_id'),payload={type:fields.get('type'),display_ids:selected==='all'?D.displays.map(d=>Number(d.id)):[Number(selected)],schedule_type:Number(fields.get('schedule_type')),start_date:fields.get('start_date'),start_time:fields.get('start_hour')+':'+fields.get('start_minute'),enabled:fields.has('enabled')};
 if(payload.type==='dtp')payload.pattern=fields.get('pattern');if(payload.schedule_type===3)payload.day_of_week=Number(fields.get('day_of_week'));if(payload.schedule_type===4)payload.day_of_month=Number(fields.get('day_of_month'));if(task){payload.action='edit';payload.version=task.version;}
 button.disabled=true;error.hidden=true;try{await requestTasks(payload,id||null);dialog.close();if(location.hash==='#tasks')render();else location.hash='tasks';toast(task?'Task changes saved. Waiting for client sync.':'Task created. Waiting for client sync.');}catch(err){error.textContent=err.message;error.hidden=false;}finally{button.disabled=false;}
});
document.addEventListener('change',e=>{if(e.target.closest('#chroma-task-form'))updateTaskFields();});
document.addEventListener('click',async e=>{
 const el=e.target.closest('[data-action]');if(!el)return;const action=el.dataset.action,id=el.dataset.taskId,t=taskRows().find(t=>String(t.id)===String(id));
 if(action==='add-task')taskChooser();
 if(action==='new-calibration-task')taskForm('calibration');if(action==='new-scheduler-task')taskForm('scheduler');
 if(action==='task-details')taskDetails(id);if(action==='edit-task'&&t)taskForm(t.kind,t);
 if(action==='delete-task'&&t)openPanel('Remove task?',`<p class="op-drawer-subtitle">${esc(t.label)} · ${esc(taskDisplay(t)?.Model)}</p><p class="task-form-note">Removal is queued for the next client sync.</p><div class="task-form-actions"><button class="button" data-action="task-details" data-task-id="${t.id}">Cancel</button><button class="button primary" data-action="confirm-delete-task" data-task-id="${t.id}">Remove task</button></div>`,'TASK ACTION');
 if((action==='toggle-task'||action==='confirm-delete-task')&&t){el.disabled=true;try{await requestTasks({action:action==='toggle-task'?'toggle':'delete',version:t.version,...(action==='toggle-task'?{enabled:!t.enabled}:{})},t.id);dialog.close();render();toast('Task change queued for client sync.');}catch(err){toast(err.message);}finally{el.disabled=false;}}
 if(action==='refresh-tasks'){el.disabled=true;try{await requestTasks();render();toast('Tasks refreshed.');}catch(err){toast(err.message);}finally{el.disabled=false;}}
});

function render(){
 const hash=location.hash.slice(1),displayMatch=hash.match(/^display-(\d+)(?:-(calibration|conformance|profiles))?$/),stationMatch=hash.match(/^workstation-(\d+)(?:-(targets|results|sync))?$/);
 const page=hash.startsWith('display-')?'display':hash.startsWith('workgroup-')?'workgroup':hash.startsWith('workstation-')?'workstation':
  (['overview','history-reports','studio','workgroups','workstations','displays','calibrations','conformance','report','tasks','tasks-calibration','tasks-scheduler'].includes(hash)?hash:'overview');
 main.innerHTML=page==='history-reports'?reportsPage():page==='overview'?overview():page==='studio'?studioPage():page==='workgroups'?workgroupsPage():
  page==='workgroup'?workgroupDetailPage(hash.slice(10)):page==='workstations'?workstationsPage():
  page==='workstation'?workstationDetailPage(stationMatch?.[1]||hash.slice(12),stationMatch?.[2]||'displays'):page==='displays'?displaysPage():
  page.startsWith('tasks')?tasksPage(page==='tasks-calibration'?'calibration':page==='tasks-scheduler'?'scheduler':'all'):page==='display'?displayDetailPage(displayMatch?.[1]||hash.slice(8),displayMatch?.[2]||'overview'):page==='calibrations'?historyPage('calibration'):
  page==='conformance'?historyPage('conformance'):detail();
 const activePage=page.startsWith('tasks')?'tasks':['studio','workgroups','workgroup','workstations','workstation','displays','display'].includes(page)?'displays':['report','calibrations'].includes(page)?'history-reports':page;
 document.querySelectorAll('[data-nav]').forEach(el=>{const active=el.dataset.nav===activePage;el.classList.toggle('active',active);if(active)el.setAttribute('aria-current','page');else el.removeAttribute('aria-current');});
 const title={'history-reports':'History & Reports',tasks:'Tasks & schedules','tasks-calibration':'Calibration tasks','tasks-scheduler':'Scheduler tasks',overview:'Overview',studio:'Studio',workgroups:'Workgroups',workgroup:'Workgroup details',workstations:'Workstations',workstation:'Workstation details',displays:'Displays',display:'Display details',calibrations:'Calibration history',conformance:'Conformance',report:kindLabel(H)+' report'}[page];
 document.getElementById('breadcrumb-current').textContent=typeof D.facility==='string'?D.facility:(D.facility?.name||'Workspace');
 document.title=title+' — PerfectChroma';document.querySelector('.header-add-task').hidden=!taskWorkspace().canManage;
 if(page==='report'&&H&&document.getElementById('graph-wrapper')){drawChart();drawTable();}
 main.scrollTo({top:0,behavior:'instant'});
}const targetFields=['CalibrationType','Gamma','gamut_name','WhiteLevel','ColorTemperatureAdjustment'];
const targetEditor=()=>D.targetEditor&&typeof D.targetEditor==='object'?D.targetEditor:{};
const targetValue=key=>targetEditor().values?.[key]??D.workstation?.[key]??'';
function targetOptionLabel(key){
 const value=targetValue(key),choices=targetEditor().options?.[key]||{};
 return choices[value]||value||null;
}
function targetContext(){return `<div class="target-context"><span>WORKSTATION TARGET</span><strong>${esc(D.workstation.WorkstationName||'No workstation selected')}</strong><p>${esc(D.facility)} / ${esc(D.workstation.workgroupName||'Workgroup')} · ${D.displays.length} registered displays</p><small>Applies to this workstation’s displays.</small></div>`;}
function targetSummary(){
 const w=D.workstation||{},editor=targetEditor(),delivery=editor.delivery||{};
 const pending=delivery.state==='pending';
 const rows=[['Calibration type',targetOptionLabel('CalibrationType')],['Gamma',targetValue('Gamma')],
  ['Gamut target',targetOptionLabel('gamut_name')],['White luminance',targetValue('WhiteLevel')?targetValue('WhiteLevel')+' cd/m²':null],
  ['Colour temperature adjustment',targetOptionLabel('ColorTemperatureAdjustment')],['Black level',w.BlackLevel],
  ['Client white temperature',w.ColorTemperature?w.ColorTemperature+' K':null],
  ['Client white chromaticity',w.ColorX&&w.ColorY?'x '+w.ColorX+' / y '+w.ColorY:null]];
 if(w.CreateICCICMProfile!==undefined)rows.push(['ICC profile setting',w.CreateICCICMProfile]);
 return `${targetContext()}
 <div class="target-delivery ${pending?'pending':''}" role="status"><strong>${pending?'Pending client sync':'Current target values'}</strong><p>${esc(delivery.note||(pending?'Saved on the server. Use Sync Now in PerfectChroma to deliver these targets.':'Last reported by the desktop client.'))}</p></div>
 ${defs(rows)}
 ${editor.canManage&&editor.endpoint?`<div class="target-actions"><button type="button" class="button primary" data-action="edit-targets">Edit targets</button></div>`:''}
 <details class="op-help"><summary>About these targets</summary><p>Saving queues targets for client sync; it does not start calibration. Historical reports keep their original settings. Black level and ICC creation are read-only.</p></details>`;
}
function targetSelect(key,label){
 const value=String(targetValue(key)),choices=targetEditor().options?.[key]||{};
 const options=Object.entries(choices).map(([keyValue,text])=>`<option value="${esc(keyValue)}" ${keyValue===value?'selected':''}>${esc(text)}</option>`).join('');
 return `<label class="target-field"><span>${esc(label)}</span><select name="${esc(key)}" required>${choices[value]?'':`<option value="" selected disabled>Select a supported value</option>`}${options}</select></label>`;
}
function targetEditForm(){
 if(targetEditor().pilotGammaOnly)return `${targetContext()}
 <form id="target-form"><div class="target-form-grid">
 <label class="target-field"><span>Gamma</span><input type="number" inputmode="decimal" min="1" max="2.8" step="any" name="Gamma" value="${esc(targetValue('Gamma'))}" required></label>
 </div><p id="target-form-error" class="target-form-error" role="alert" hidden></p>
 <div class="target-actions"><button type="button" class="button ghost" data-action="cancel-targets">Cancel</button><button type="submit" class="button primary">Save targets</button></div></form>`;
 return `${targetContext()}<p class="intro">Set targets for a future desktop calibration. Saving queues these values for the next PerfectChroma Sync Now; it does not run calibration.</p>
 <form id="target-form"><div class="target-form-grid">
 ${targetSelect('CalibrationType','Calibration type')}
 <label class="target-field"><span>Gamma <small id="gamma-note">Used for Gamma calibration</small></span><input type="number" inputmode="decimal" min="1" max="2.8" step="any" name="Gamma" value="${esc(targetValue('Gamma'))}" required></label>
 ${targetSelect('gamut_name','Gamut target')}
 <label class="target-field"><span>White luminance <small>cd/m²</small></span><input type="number" inputmode="numeric" min="50" max="1000" step="1" name="WhiteLevel" value="${esc(targetValue('WhiteLevel'))}" required></label>
 ${targetSelect('ColorTemperatureAdjustment','Colour temperature adjustment')}
 </div><p class="target-footnote">Existing calibration reports stay unchanged. Black level and ICC creation remain read-only in this workspace.</p>
 <p id="target-form-error" class="target-form-error" role="alert" hidden></p>
 <div class="target-actions"><button type="button" class="button ghost" data-action="cancel-targets">Cancel</button><button type="submit" class="button primary">Save targets</button></div></form>`;
}
function showTargets(edit=false){
 const editor=targetEditor();
 if(edit&&(!editor.canManage||!editor.endpoint))return;
 openPanel(edit?'Edit calibration targets':'Current calibration targets',edit?targetEditForm():targetSummary(),edit?'CALIBRATION SETTINGS':'CURRENT TARGETS');
 if(edit){updateGammaField();requestAnimationFrame(()=>dialog.querySelector('#target-form .pc-control-button, #target-form input:not([hidden])')?.focus({preventScroll:true}));}
}
function updateGammaField(){const form=document.getElementById('target-form');if(!form||!form.elements.namedItem('CalibrationType'))return;const gamma=form.elements.namedItem('Gamma'),type=form.elements.namedItem('CalibrationType').value;gamma.readOnly=type!=='Gamma';document.getElementById('gamma-note').textContent=type==='Gamma'?'Used for Gamma calibration':'Retained; this curve uses its own response';}
function openPanel(title,body,eyebrow='WORKSPACE DETAILS',entity=null){clearConnection();dialog.dataset.layout=['REPORTS','HISTORY & REPORTS','ACCOUNT','ADD TASK','TASK ACTION'].includes(eyebrow)?'compact':'drawer';dialog.dataset.entityKind=entity||'';const slot=document.getElementById('dialog-entity-icon');slot.hidden=!entity;slot.innerHTML=entity?entityIcon(entity,'heading'):'';document.getElementById('dialog-title').textContent=title;document.getElementById('dialog-eyebrow').textContent=eyebrow;document.getElementById('dialog-body').innerHTML=body;if(!dialog.open)dialog.showModal();dialog.scrollTop=0;dialog.querySelector('.dialog-header button').focus({preventScroll:true});}
let toastTimer;
function toast(message){const el=document.getElementById('toast');el.textContent=message;el.classList.add('show');clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove('show'),3000);}
document.addEventListener('click',e=>{const el=e.target.closest('[data-action]');if(!el)return;switch(el.dataset.action){
case 'refresh':location.reload();break;
case 'clear-inventory':inventoryState.q='';inventoryState.group='';inventoryState.station='';history.replaceState(null,'',workspaceUrl(location.hash.slice(1),{inv_q:null,inv_group:null,inv_station:null}));render();break;
case 'close-dialog':dialog.close();break;
case 'chart':state.chart=el.dataset.chart;state.point=0;drawChart();document.querySelector(`[data-chart="${state.chart}"]`).focus();break;
case 'legend':{const k=el.dataset.series;if(state[k]&&!state[k==='target'?'measured':'target']){toast('Keep at least one curve visible.');break;}state[k]=!state[k];drawChart();document.querySelector(`[data-series="${k}"]`).focus();break;}
case 'table':state.table=el.dataset.table;drawTable();break;
case 'displays':location.hash='#displays';break;
case 'device':{const d=D.displays.find(d=>d.id===el.dataset.id);if(!d)break;openPanel(d.Model||'Display',`<div class="entity-context"><strong>${esc(d.Manufacturer)}</strong><p>${esc(dims(d))}</p></div>${defs([['Technology',d.DisplayTechnology],['Internal sensor',d.InternalSensor==='true'?'Yes':d.InternalSensor==='false'?'No':null],['Workstation',D.workstation.WorkstationName],['Conformance',d.conformance?status(d.conformance.result):'No report received']])}${d.conformance?`<a class="button primary" href="${esc(reportUrl(d.conformance.id))}">Open conformance ${icon('arrow')}</a>`:''}`,'DISPLAY','display');break;}
case 'targets':showTargets();break;
case 'edit-targets':showTargets(true);break;
case 'cancel-targets':showTargets();break;
case 'activity':openPanel('Sync activity',syncSummary(true),'WORKSTATION SYNC');break;
case 'load-connection':void loadConnection(el);break;
case 'reveal-connection-password':revealConnectionPassword(el);break;
case 'copy-connection':void copyConnection(el);break;
case 'reports':location.href=reportsUrl();break;
case 'report-library':location.href=reportsUrl({report_category:null,report_type:null,report_task:null,page:1});break;
case 'export-history':reportExportChooser();break;
case 'about':openPanel('PerfectChroma workspace',`${defs([['Studio',D.facility],['Product','PerfectChroma'],['Data loaded',D.source.loadedAt]])}<div class="banner-buttons"><a class="button" href="${esc(C.switch)}">Switch workspace</a><a class="button" href="${esc(C.logout)}">Sign out</a></div>`,'ACCOUNT');break;
case 'export':if(H){const url=URL.createObjectURL(new Blob([JSON.stringify({source:D.source,history:H},null,2)],{type:'application/json'}));const a=document.createElement('a');a.href=url;a.download=`perfectchroma-${kindOf(H)}-${H.id}.json`;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);toast('Client report data exported.');}break;
}});
document.addEventListener('submit',async e=>{
 if(e.target.id==='inventory-filter'){e.preventDefault();const f=new FormData(e.target);inventoryState.q=String(f.get('inv_q')||'');inventoryState.group=String(f.get('inv_group')||'');inventoryState.station=String(f.get('inv_station')||'');history.replaceState(null,'',workspaceUrl(location.hash.slice(1),{inv_q:inventoryState.q,inv_group:inventoryState.group,inv_station:inventoryState.station}));render();main.focus({preventScroll:true});return;}
 if(e.target.id==='history-filter'){e.preventDefault();const f=new FormData(e.target),changes={page:1};for(const key of ['q','filter_display','filter_status','date_from','date_to','report_type'])changes[key]=String(f.get(key)||'');const to=e.target.elements.namedItem('date_to');to.setCustomValidity(changes.date_from&&changes.date_to&&changes.date_from>changes.date_to?'End date must be on or after the start date.':'');if(!e.target.reportValidity())return;location.href=workspaceUrl(e.target.dataset.route,changes);return;}
 if(e.target.id!=='target-form')return;
 e.preventDefault();
 const form=e.target,editor=targetEditor(),error=form.querySelector('#target-form-error'),button=form.querySelector('button[type="submit"]');
 const fail=message=>{error.textContent=String(message).slice(0,300);error.hidden=false;};
 if(!editor.canManage||!editor.endpoint){fail('Target editing is unavailable for this account.');return;}
 const csrf=document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
 if(!csrf){fail('Session token is missing. Reload this page and try again.');return;}
 const fields=new FormData(form),payload={};
 for(const key of editor.pilotGammaOnly?['Gamma']:targetFields)payload[key]=String(fields.get(key)??'').trim();
 let endpoint;
 try{endpoint=new URL(editor.endpoint,location.href);if(endpoint.origin!==location.origin)throw new Error('Invalid endpoint');}
 catch{fail('Target editing endpoint is unavailable. Reload this page.');return;}
 button.disabled=true;button.textContent='Saving…';error.hidden=true;
 try{
  const response=await fetch(endpoint.toString(),{method:'POST',credentials:'same-origin',redirect:'error',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(payload)});
  const data=await response.json().catch(()=>null);
  if(!response.ok||data?.ok!==true||!data.targetEditor){
   const first=Object.values(data?.errors||{}).flat().find(value=>typeof value==='string');
   fail(response.status===419?'Session expired. Reload this page and try again.':response.status===403?'You cannot edit these targets.':first||data?.message||'Could not save targets. Check the values and try again.');
   return;
  }
  D.targetEditor=data.targetEditor;
  for(const key of targetFields)if(Object.prototype.hasOwnProperty.call(data.targetEditor.values||{},key))D.workstation[key]=data.targetEditor.values[key];
  render();showTargets();
  toast('Targets saved for '+D.workstation.WorkstationName+'. Use Sync Now in PerfectChroma to deliver them.');
 }catch{fail('Could not reach the server. Try again without closing this form.');}
 finally{button.disabled=false;button.textContent='Save targets';}
});
document.addEventListener('click',e=>{const button=e.target.closest('[data-action=report-filters]');if(!button)return;const panel=document.getElementById('report-extra-filters');if(!panel)return;panel.hidden=!panel.hidden;button.setAttribute('aria-expanded',String(!panel.hidden));});

document.addEventListener('change',e=>{if(e.target.name==='CalibrationType')updateGammaField();if(e.target.name==='date_from'||e.target.name==='date_to')document.querySelector('[name="date_to"]')?.setCustomValidity('');if(e.target.id==='station-picker'){const hash=['#history-reports','#calibrations','#conformance'].includes(location.hash)?location.hash.slice(1):'overview';location.href=workspaceUrl(hash,{workstation:e.target.value,filter_display:null,report_task:null,page:1});}});
document.addEventListener('click',e=>{const a=e.target.closest('a');if(!a)return;if(a.classList.contains('skip-link')){e.preventDefault();main.focus();main.scrollIntoView({block:'start'});return;}if(dialog.open&&dialog.contains(a)&&!a.hasAttribute('data-report')&&!a.hasAttribute('data-entity'))dialog.close();if(a.hasAttribute('data-entity')||a.hasAttribute('data-report'))return;const href=a.getAttribute('href');if(href?.startsWith('#')&&href!=='#report'){const url=new URL(location.href);url.searchParams.delete('history');url.searchParams.delete('from');history.replaceState(null,'',url.toString());}});
document.addEventListener('keydown',e=>{if(e.target.matches('[role="tab"]')&&['ArrowLeft','ArrowRight','Home','End'].includes(e.key)){e.preventDefault();state.table=e.key==='Home'?'results':e.key==='End'?'measurements':state.table==='results'?'measurements':'results';drawTable();document.getElementById(`tab-${state.table}`).focus();}});
dialog.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();}});
dialog.addEventListener('close',()=>{if(!dialog.open)clearConnection();});
window.addEventListener('pagehide',clearConnection);
window.addEventListener('hashchange',()=>{if(dialog.open)dialog.close();render();main.focus({preventScroll:true});});
function drawChart() {
  if (!lum && !de) {document.getElementById('graph-wrapper').innerHTML='<p class=empty-state>No graph data was included in this report.</p>';return;}
  if(state.chart==='luminance'&&!lum)state.chart='de';if(state.chart==='de'&&!de)state.chart='luminance';
  const isLum=state.chart==='luminance', W=700,HH=300,L=48,R=20,T=19,B=39, ymax=isLum?Math.max(1,...lum.lines.flatMap(l=>l.points.map(p=>p.y)))*1.08:Math.max(6,...de.lines[0].points.map(p=>p.y),...de.horizontals.map(h=>h.level))*1.12;
  const x=v=>L+v/255*(W-L-R), y=v=>T+(1-v/ymax)*(HH-T-B);
  document.getElementById('chart-title').textContent=isLum?'Luminance response':'Luminance deviation';
  document.getElementById('chart-subtitle').textContent=isLum?'Target curve and measured response':'ΔE 2000 L across the measured grey levels';
  document.getElementById('chart-foot-label').textContent=`${isLum?lum.lines[0].points.length:de.lines[0].points.length} grey levels · native report data`;
  document.querySelectorAll('[data-chart]').forEach(b=>{b.classList.toggle('active',b.dataset.chart===state.chart);b.setAttribute('aria-pressed',b.dataset.chart===state.chart);b.disabled=b.dataset.chart==='luminance'?!lum:!de;});
  document.getElementById('chart-legend').innerHTML=isLum?`<button data-action="legend" data-series="target" aria-pressed="${state.target}"><i class="legend-line"></i>Target</button><button data-action="legend" data-series="measured" aria-pressed="${state.measured}"><i class="legend-line measured"></i>Measured</button>`:de.horizontals.map(h=>`<span><i class="legend-line limit"></i>Limit ${h.level}</span>`).join('');
  let svg='';
  [0,ymax/4,ymax/2,ymax*3/4,ymax].map(v=>Number(v.toFixed(1))).forEach(v=>{svg+=`<line class="grid-line" x1="${L}" x2="${W-R}" y1="${y(v)}" y2="${y(v)}"/><text x="${L-10}" y="${y(v)+3}" text-anchor="end">${v}</text>`;});
  [0,45,90,135,180,225,255].forEach(v=>{svg+=`<text x="${x(v)}" y="${HH-21}" text-anchor="middle">${v}</text>`;});
  svg+=`<text x="${L}" y="10">${isLum?'cd/m²':'ΔE L'}</text><text x="${W-R}" y="${HH-3}" text-anchor="end">RGB level</text>`;
  if(isLum) {
    lum.lines.forEach((line,i)=>{const series=i===0?'target':'measured';if(state[series])svg+=`<path class="series ${series}" d="${line.points.map((p,j)=>`${j?'L':'M'}${x(p.x)},${y(p.y)}`).join(' ')}"/>`;});
  } else {
    de.lines[0].points.forEach(p=>{svg+=`<rect x="${x(p.x)-9}" y="${y(p.y)}" width="18" height="${Math.max(1,y(0)-y(p.y))}" rx="2" fill="${'#a7d6bd'}" stroke="none"/>`;});
    de.horizontals.map((h,i)=>[h.level,i?'#f7a598':'#dbca95']).forEach(([v,c])=>{svg+=`<line x1="${L}" x2="${W-R}" y1="${y(v)}" y2="${y(v)}" stroke="${c}" stroke-width="1" stroke-dasharray="5 5"/><text x="${L+3}" y="${y(v)-5}" style="fill:${c}">Limit ${v}</text>`;});
  }
  const wrapper=document.getElementById('graph-wrapper');
  wrapper.innerHTML=`<svg class="graph" viewBox="0 0 ${W} ${HH}" role="img" tabindex="0" aria-label="${isLum?'Target and measured luminance response':'Luminance deviation with client-reported reference limits'}. Use left and right arrow keys to inspect data."><title>${isLum?'Luminance response':'ΔE 2000 L'}</title><desc>Native PerfectChroma ${esc(kindLabel(H).toLowerCase())} report. Consult the test results table for reported scores and limits.</desc>${svg}<g id="chart-cursor" hidden><line class="hover-line" y1="${T}" y2="${HH-B}"/><circle class="hover-dot" r="4"/></g></svg><div class="chart-tooltip" role="status" hidden></div>`;
  const graph=wrapper.querySelector('svg'), points=isLum?lum.lines[0].points:de.lines[0].points, tooltip=wrapper.querySelector('.chart-tooltip'),cursor=wrapper.querySelector('#chart-cursor');
  const inspect=index=>{
    state.point=Math.max(0,Math.min(points.length-1,index));const p=points[state.point],value=isLum?(lum.lines[1].points.find(q=>q.x===p.x)?.y ?? p.y):p.y;
    cursor.removeAttribute('hidden');cursor.style.display='block';cursor.children[0].setAttribute('x1',x(p.x));cursor.children[0].setAttribute('x2',x(p.x));cursor.children[1].setAttribute('cx',x(p.x));cursor.children[1].setAttribute('cy',y(value));
    tooltip.hidden=false;tooltip.innerHTML=`<b>RGB ${p.x}</b>${isLum?`Target ${p.y.toFixed(3)} cd/m²<br>Measured ${value.toFixed(3)} cd/m²`:`ΔE 2000 L ${p.y.toFixed(3)}`}`;
    tooltip.style.left=`${Math.max(0,Math.min(wrapper.clientWidth-155,x(p.x)/W*wrapper.clientWidth+10))}px`;tooltip.style.top='25px';
  };
  const hide=()=>{cursor.style.display='none';tooltip.hidden=true;};hide();
  graph.addEventListener('pointermove',e=>{const b=graph.getBoundingClientRect();const value=((e.clientX-b.left)/b.width*W-L)/(W-L-R)*255;inspect(points.reduce((best,p,i)=>Math.abs(p.x-value)<Math.abs(points[best].x-value)?i:best,0));});
  graph.addEventListener('pointerleave',hide);graph.addEventListener('blur',hide);
  graph.addEventListener('keydown',e=>{if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();inspect(state.point+(e.key==='ArrowRight'?1:-1));}else if(e.key==='Escape')hide();});
}


function openEntity(type,id){
 if(type==='studio'){const f=hierarchy.facility;openPanel(f.name,`${defs([['Workgroups',String(f.workgroupCount)],['Workstations',String(f.workstationCount)],['Displays',String(f.displayCount)],['Timezone',f.timezone]])}<p class="op-drawer-note">Studio is the facility assigned to your account. Its workgroups are shared through client sync.</p>`,'STUDIO','studio');return;}
 if(type==='workgroup'){const g=groups.find(v=>String(v.id)===String(id));if(!g)return;openPanel(g.name,`<p class="op-drawer-subtitle">${esc(D.facility)} · ${g.workstationCount} workstations · ${g.displayCount} displays</p><div class="entity-list">${D.stations.filter(w=>String(w.workgroupId)===String(id)).map(stationRow).join('')}</div><a class="button op-drawer-link" href="${groupLink(id)}">Open workgroup ${icon('arrow')}</a>`,'WORKGROUP','workgroup');return;}
 if(type==='workstation'){const w=D.stations.find(v=>String(v.id)===String(id));if(!w)return;openPanel(w.name,`<p class="op-drawer-subtitle">${esc(D.facility)} / ${esc(w.workgroupName)}</p>${defs([['Displays',String(w.displayCount)],['Last sync',w.lastSync],['Product','PerfectChroma']])}<a class="button primary op-drawer-link" href="${esc(stationUrl(id))}">Open workstation ${icon('arrow')}</a>${String(id)===String(D.workstation.id)?`<h3 class="op-drawer-section">Displays</h3>${deviceTable(D.displays)}<h3 class="op-drawer-section">Actions</h3>${taskActions()}`:''}`,'WORKSTATION','workstation');return;}
 const local=D.displays.find(v=>String(v.id)===String(id)),fleet=fleetDisplays.find(v=>String(v.id)===String(id));if(!fleet)return;
 const w=D.stations.find(v=>String(v.id)===String(fleet.workstationId));
 openPanel(local?.Model||fleet.model||'Display',`<div class="entity-context"><strong>${esc(fleet.manufacturer)}</strong><p>${esc(w?.name)}</p></div>${local?`<div class="op-drawer-results">${drawerResult('Calibration',local.calibration)}${drawerResult('Conformance',local.conformance)}</div>`:''}${defs([['Serial',local?.SerialNumber||fleet.serial],['Workgroup',w?.workgroupName],['Resolution',local?.ResolutionHorizontal?local.ResolutionHorizontal+' × '+local.ResolutionVertical:null],['Technology',local?.DisplayTechnology]])}<a class="button primary op-drawer-link" href="${esc(fleetDisplayUrl(fleet))}">Open display ${icon('arrow')}</a>${local?`<h3 class="op-drawer-section">Recent results</h3>${reportList((local.recentReports||[]).slice(0,3),'No reports received.')}<button class="text-button op-drawer-link" data-action="targets">Workstation targets ${icon('arrow')}</button>`:''}`,'DISPLAY','display');
}
function drawerResult(label,h){return `<div><span>${label}</span>${resultPill(h)}<small>${esc(briefDate(h))}</small>${h?`<a class="text-button" data-report="${h.id}" href="${esc(reportUrl(h.id))}">Inspect ${icon('arrow')}</a>`:''}</div>`;}
const reportCache=new Map([H,D.latestReport].filter(Boolean).map(h=>[String(h.id),h]));
let reportRequest=0;
function reportDrawer(found,full=null,loading=false,error=false){
 const d=reportDisplay(found),failed=(full?.steps||[]).flatMap(t=>t.scores||[]).filter(v=>String(v.answer)==='0');
 openPanel(kindLabel(found)+' report',`<div class="op-drawer-report-status">${resultPill(found)}<span>Report #${found.id}</span></div><h3 class="op-report-native-name">${esc(found.name)}</h3><p class="op-drawer-subtitle">${esc(d?.Model||'Display')} · ${esc(briefDate(found))}</p>${reportMetricPreview(full)}${failed.length?`<div class="op-failure"><strong>Outside limits</strong><ul>${failed.slice(0,5).map(v=>`<li>${esc(plain(v.name))}: ${esc(plain(v.measured))}</li>`).join('')}</ul></div>`:''}${reportTaskContext(full||found)}${full?reportQuestions(full):''}${defs([['Workstation',D.workstation.WorkstationName],['Display',d?.Model],['Performed',found.date],['Result',status(found.result)]])}${loading?'<p class="report-loading" role="status">Loading report details…</p>':''}${error?`<p class="report-load-error" role="alert">Details could not be loaded. <button class="text-button" data-report="${found.id}">Retry</button></p>`:''}<div class="report-drawer-actions"><a class="button primary" href="${esc(reportUrl(found.id))}">Open full report ${icon('arrow')}</a><a class="button" href="${esc(reportPdfUrl(found.id))}">${icon('download')}PDF</a></div>${d?`<button class="text-button op-drawer-link" data-entity="display" data-id="${d.id}">Display details ${icon('arrow')}</button>`:''}`,'RESULT');
 dialog.dataset.reportId=String(found.id);
}
async function openReport(id){
 const full=reportCache.get(String(id));
 const found=full||[...records,...Object.values(D.historyPages||{}).flatMap(p=>p.items)].find(h=>String(h.id)===String(id));if(!found)return;
 const request=++reportRequest;reportDrawer(found,full,!full);if(full)return;
 try{
  const response=await fetch(reportEndpoint(id),{credentials:'same-origin',redirect:'error',headers:{Accept:'application/json'}});
  if(!response.ok)throw new Error('Report unavailable');const data=await response.json();
  if(!data.report||String(data.report.id)!==String(id))throw new Error('Report unavailable');
  reportCache.set(String(id),data.report);
  if(request===reportRequest&&dialog.open&&dialog.dataset.reportId===String(id)&&document.getElementById('dialog-eyebrow').textContent==='RESULT')reportDrawer(data.report,data.report);
 }catch{if(request===reportRequest&&dialog.open&&dialog.dataset.reportId===String(id))reportDrawer(found,null,false,true);}
}
function taskGuide(){openPanel('Calibration & conformance',`<p class="op-drawer-subtitle">${esc(D.workstation.WorkstationName||'Connect a workstation first')}</p><div class="op-task-step"><span>1</span><div><h3>Set the targets</h3><p>Choose the response curve, gamut and white luminance for this workstation.</p><button class="text-button" data-action="targets">View targets ${icon('arrow')}</button></div></div><div class="op-task-step"><span>2</span><div><h3>Schedule in Remote</h3><p>Create a calibration or conformance task. Sync PerfectChroma and position the measuring sensor before the scheduled run.</p><button class="text-button" data-action="add-task">Add task ${icon('arrow')}</button></div></div><div class="op-task-step"><span>3</span><div><h3>Sync & review</h3><p>Use Sync Now in the client. Refresh this workspace to inspect the new report.</p><button class="text-button" data-action="refresh">Refresh reports ${icon('arrow')}</button></div></div><details class="op-help"><summary>What can the remote workspace do?</summary><p>View devices and reports, and save workstation targets for client sync. Create calibration and scheduler tasks here, then sync PerfectChroma. The desktop client executes the task and reports its result.</p></details>`,'TASK GUIDE');}
document.addEventListener('click',e=>{
 if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;
 const entity=e.target.closest('[data-entity]'),report=e.target.closest('[data-report]');
 if(entity){e.preventDefault();openEntity(entity.dataset.entity,entity.dataset.id);return;}
 if(report){e.preventDefault();openReport(report.dataset.report);return;}
 const action=e.target.closest('[data-action]')?.dataset.action;
 if(action==='task-guide')taskGuide();
 if(action==='review-displays'){const items=D.displays.filter(d=>d.calibration?.result==='3'||d.conformance?.result==='3');openPanel('Displays to review',(items.length?deviceTable(items):'<p class="op-drawer-note">No failed latest calibration or conformance result.</p>'),'LATEST RESULTS');}
});
const menu=document.getElementById('navigation-menu'),menuToggle=document.getElementById('menu-toggle');
menu.querySelectorAll('[data-launcher-entity]').forEach(slot=>{slot.innerHTML=entityIcon(slot.dataset.launcherEntity,'launcher');});
const menuSearch=document.getElementById('launcher-search'),menuItems=[...menu.querySelectorAll('.launcher-item')];
document.getElementById('launcher-workspace-name').textContent=(typeof D.facility==='string'?D.facility:D.facility?.name)||'Workspace account';
function filterMenu(){
 const words=menuSearch.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
 menuItems.forEach(item=>{const allowed=!item.classList.contains('launcher-create')||taskWorkspace().canManage;const text=(item.textContent+' '+(item.dataset.keywords||'')).toLowerCase();item.hidden=!allowed||!words.every(word=>text.includes(word));});
 document.getElementById('launcher-empty').hidden=menuItems.some(item=>!item.hidden);
 menu.classList.toggle('is-searching',words.length>0);
}
function closeMenu(){if(menu.open)menu.close();menuToggle.setAttribute('aria-expanded','false');}
menuToggle.addEventListener('click',()=>{if(menu.open){closeMenu();return;}if(dialog.open)dialog.close();const hash=location.hash;const activeHash=hash.startsWith('#workstation-')?'#workstations':hash.startsWith('#workgroup-')?'#workgroups':hash.startsWith('#display-')?'#displays':hash.startsWith('#tasks-')?'#tasks':['#calibrations','#report'].includes(hash)?'#history-reports':hash;menu.querySelectorAll('a').forEach(a=>{if(a.hash===activeHash||(a.hash==='#overview'&&!activeHash))a.setAttribute('aria-current','page');else a.removeAttribute('aria-current');});menuSearch.value='';filterMenu();menu.showModal();menuToggle.setAttribute('aria-expanded','true');menuSearch.focus({preventScroll:true});});
menu.addEventListener('close',()=>menuToggle.setAttribute('aria-expanded','false'));
menu.addEventListener('click',e=>{if(e.target.closest('.launcher-item,.launcher-footer button,[data-menu-close]'))closeMenu();else if(e.target===menu){const r=menu.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)closeMenu();}});
menuSearch.addEventListener('input',filterMenu);
menuSearch.addEventListener('keydown',e=>{const first=menuItems.find(item=>!item.hidden);if(e.key==='ArrowDown'&&first){e.preventDefault();first.focus();}else if(e.key==='Enter'&&first){e.preventDefault();first.click();}});
menu.querySelector('.launcher-grid').addEventListener('keydown',e=>{
 if(!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End'].includes(e.key))return;
 const visible=menuItems.filter(item=>!item.hidden),index=visible.indexOf(document.activeElement);if(index<0)return;
 const columns=getComputedStyle(menu.querySelector('.launcher-grid')).gridTemplateColumns.split(' ').length;
 const next=e.key==='Home'?0:e.key==='End'?visible.length-1:index+({ArrowLeft:-1,ArrowRight:1,ArrowUp:-columns,ArrowDown:columns}[e.key]);
 e.preventDefault();visible[Math.max(0,Math.min(visible.length-1,next))]?.focus();
});
window.addEventListener('hashchange',closeMenu);
render();

/* Progressive controls: native values remain the single source for FormData and validation. */
(()=>{
 let serial=0,active=null;
 const controllers=new WeakMap();
 const pad=n=>String(n).padStart(2,'0');
 const iso=d=>`${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;
 const parse=s=>/^\d{4}-\d{2}-\d{2}/.test(s)?new Date(Number(s.slice(0,4)),Number(s.slice(5,7))-1,Number(s.slice(8,10)),12):null;
 const today=()=>{
   try{
     const parts=new Intl.DateTimeFormat('en-CA',{timeZone:D.source.timezone||'UTC',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
     const part=type=>parts.find(p=>p.type===type).value;
     return parse(part('year')+'-'+part('month')+'-'+part('day'));
   }catch{
     return parse(D.source.today||new Date().toISOString().slice(0,10));
   }
 };
 const labelOf=el=>el.getAttribute('aria-label')||el.labels?.[0]?.querySelector(':scope > span')?.textContent?.trim()||(el.id==='station-picker'?'Workstation':el.name.replace(/_/g,' '));
 function close(restore=false){if(!active)return;const {panel,button}=active;active=null;if(panel.matches(':popover-open'))panel.hidePopover();panel.remove();button.setAttribute('aria-expanded','false');if(restore&&button.isConnected)button.focus();}
 function place(){if(!active)return;const {panel,button}=active,r=button.getBoundingClientRect(),gap=7;panel.style.width=(panel.classList.contains('pc-calendar')?Math.min(310,innerWidth-24):Math.min(Math.max(r.width,220),innerWidth-24))+'px';panel.style.maxHeight=Math.max(180,innerHeight-24)+'px';const h=panel.offsetHeight,w=panel.offsetWidth;panel.style.left=Math.max(12,Math.min(r.left,innerWidth-w-12))+'px';panel.style.top=Math.max(12,r.bottom+gap+h<=innerHeight-12?r.bottom+gap:r.top-h-gap)+'px';}
 function open(button,className,role,label){close();const panel=document.createElement('div');panel.className='pc-popover '+className;panel.id='pc-popup-'+(++serial);panel.setAttribute('popover','manual');panel.setAttribute('role',role);panel.setAttribute('aria-label',label);(button.closest('dialog')||document.body).append(panel);button.setAttribute('aria-controls',panel.id);button.setAttribute('aria-expanded','true');active={panel,button};if(panel.showPopover)panel.showPopover();return panel;}
 function enhance(native){
  if(controllers.has(native))return;
  const select=native.tagName==='SELECT',label=labelOf(native),wrap=document.createElement('span'),button=document.createElement('button'),error=document.createElement('span');
  wrap.className='pc-control';native.before(wrap);wrap.append(native,button,error);native.hidden=true;native.tabIndex=-1;native.setAttribute('aria-hidden','true');
  button.type='button';button.className='pc-control-button';button.setAttribute('aria-label',label);button.setAttribute('aria-expanded','false');button.setAttribute('aria-haspopup',select?'listbox':'dialog');if(select){button.setAttribute('role','combobox');button.setAttribute('aria-required',String(native.required));}
  error.className='pc-control-error';error.id='pc-error-'+(++serial);error.hidden=true;error.setAttribute('role','alert');button.setAttribute('aria-describedby',error.id);
  function sync(){if(native.validity.valid){error.hidden=true;button.removeAttribute('aria-invalid');}const value=select?native.selectedOptions[0]?.textContent:(native.value?parse(native.value)?.toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'}):'Choose date');button.innerHTML=`<span>${esc(value||'Select an option')}</span><svg viewBox="0 0 24 24" aria-hidden="true">${select?'<path d="m7 10 5 5 5-5"/>':'<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4m8-4v4M4 10h16m-11 5h2m3 0h2"/>'}</svg>`;button.disabled=native.disabled;button.classList.toggle('is-placeholder',!native.value);}
  function commit(value){native.value=value;native.setCustomValidity('');error.hidden=true;button.removeAttribute('aria-invalid');native.dispatchEvent(new Event('input',{bubbles:true}));native.dispatchEvent(new Event('change',{bubbles:true}));sync();if(native.name==='date_from'){const to=native.form?.elements.namedItem('date_to');if(to)controllers.get(to)?.sync();}}
  native.addEventListener('invalid',e=>{e.preventDefault();error.textContent=native.validationMessage;error.hidden=false;button.setAttribute('aria-invalid','true');button.focus();});
  native.addEventListener('change',()=>{sync();if(native.validity.valid){error.hidden=true;button.removeAttribute('aria-invalid');}});
  function dropdown(){
   const panel=open(button,'pc-options','listbox',label),options=Array.from(native.options);let typeahead='',lastKey=0;
   options.forEach(o=>{const item=document.createElement('div');item.className='pc-option';item.setAttribute('role','option');item.setAttribute('aria-selected',String(o.selected));item.setAttribute('aria-disabled',String(o.disabled));item.tabIndex=-1;item.innerHTML=`<span>${esc(o.textContent)}</span>${o.selected?'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>':''}`;item.addEventListener('click',()=>{if(o.disabled)return;commit(o.value);close(true);});panel.append(item);});
   const available=()=>Array.from(panel.querySelectorAll('[role=option]:not([aria-disabled=true])'));
   panel.addEventListener('keydown',e=>{const items=available(),i=items.indexOf(document.activeElement);let index;
    if(e.key==='ArrowDown')index=(i+1)%items.length;else if(e.key==='ArrowUp')index=(i-1+items.length)%items.length;else if(e.key==='Home')index=0;else if(e.key==='End')index=items.length-1;
    else if(e.key==='Enter'||e.key===' '){e.preventDefault();document.activeElement.click();return;}
    else if(e.key.length===1&&!e.ctrlKey&&!e.metaKey){typeahead=Date.now()-lastKey>700?e.key:typeahead+e.key;lastKey=Date.now();index=items.findIndex(v=>v.textContent.trim().toLowerCase().startsWith(typeahead.toLowerCase()));}
    if(index!==undefined){e.preventDefault();items[index]?.focus();}
   });place();(panel.querySelector('[aria-selected=true]:not([aria-disabled=true])')||available()[0])?.focus();
  }
  function calendar(){
   const panel=open(button,'pc-calendar','dialog',label+' calendar');let cursor=parse(native.value)||today(),view='days';
   const allowed=d=>(!native.min||iso(d)>=native.min)&&(!native.max||iso(d)<=native.max);
   function choose(d){if(!allowed(d))return;commit(iso(d));close(true);}
   function render(focusDate=null){
    const year=cursor.getFullYear(),month=cursor.getMonth(),monthName=cursor.toLocaleDateString('en-GB',{month:'long'});
    panel.innerHTML=`<div class="pc-calendar-head"><button type="button" data-cal="prev" aria-label="Previous ${view==='years'?'12 years':view==='months'?'year':'month'}">‹</button><div><button type="button" data-cal="months" aria-label="Choose month">${monthName}</button><button type="button" data-cal="years" aria-label="Choose year">${year}</button></div><button type="button" data-cal="next" aria-label="Next ${view==='years'?'12 years':view==='months'?'year':'month'}">›</button></div><div class="pc-calendar-content"></div><div class="pc-calendar-foot"><button type="button" data-cal="clear">Clear</button><button type="button" data-cal="done">Done</button><button type="button" data-cal="today">Today</button></div>`;
    const grid=panel.querySelector('.pc-calendar-content');
    if(view==='days'){
     grid.innerHTML=`<div class="pc-weekdays" aria-hidden="true">${['Mo','Tu','We','Th','Fr','Sa','Su'].map(v=>`<span>${v}</span>`).join('')}</div><div class="pc-days" role="group" aria-label="${monthName} ${year}"></div>`;
     const days=grid.querySelector('.pc-days'),first=new Date(year,month,1,12),offset=(first.getDay()+6)%7;
     for(let i=0;i<42;i++){const day=new Date(year,month,1-offset+i,12),value=iso(day),b=document.createElement('button');b.type='button';b.textContent=day.getDate();b.dataset.date=value;b.setAttribute('aria-label',day.toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long',year:'numeric'}));b.setAttribute('aria-pressed',String(value===native.value));if(value===iso(today()))b.setAttribute('aria-current','date');b.classList.toggle('outside-month',day.getMonth()!==month);b.disabled=!allowed(day);b.tabIndex=value===iso(cursor)?0:-1;b.addEventListener('click',()=>choose(day));days.append(b);}
    }else{
     grid.classList.add('pc-calendar-grid');const start=view==='years'?year-5:0,count=12;
     for(let i=0;i<count;i++){const b=document.createElement('button');b.type='button';const val=start+i;b.textContent=view==='years'?val:new Date(year,i,1).toLocaleDateString('en-GB',{month:'short'});b.setAttribute('aria-pressed',String(view==='years'?val===year:i===month));b.addEventListener('click',()=>{cursor=new Date(view==='years'?val:year,view==='months'?i:month,1,12);view=view==='years'?'months':'days';render();gridFocus();});grid.append(b);}
    }
    panel.querySelectorAll('[data-cal]').forEach(b=>b.addEventListener('click',()=>{const action=b.dataset.cal;if(action==='done'){close(true);}else if(action==='clear'){commit('');close(true);}else if(action==='today')choose(today());else if(action==='months'||action==='years'){view=action;render();gridFocus();}else{const dir=action==='prev'?-1:1;cursor=new Date(year+(view==='years'?12*dir:view==='months'?dir:0),month+(view==='days'?dir:0),1,12);render();panel.querySelector(`[data-cal="${action}"]`).focus();}}));
    panel.querySelector('[data-cal=today]').disabled=!allowed(today());place();if(focusDate)panel.querySelector(`[data-date="${focusDate}"]`)?.focus();
   }
   function gridFocus(){(panel.querySelector('.pc-calendar-content [aria-pressed=true]')||panel.querySelector('.pc-days [tabindex="0"]')||panel.querySelector('.pc-calendar-content button:not(:disabled)'))?.focus();}
   panel.addEventListener('keydown',e=>{if(!e.target.dataset.date)return;let d=parse(e.target.dataset.date),delta=({ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7})[e.key];if(delta!==undefined)d.setDate(d.getDate()+delta);else if(e.key==='Home')d.setDate(d.getDate()-((d.getDay()+6)%7));else if(e.key==='End')d.setDate(d.getDate()+6-((d.getDay()+6)%7));else if(e.key==='PageUp'||e.key==='PageDown'){const targetMonth=d.getMonth()+(e.key==='PageUp'?-1:1),day=d.getDate();d=new Date(d.getFullYear(),targetMonth,1,12);d.setDate(Math.min(day,new Date(d.getFullYear(),d.getMonth()+1,0).getDate()));}else return;e.preventDefault();if(allowed(d)){cursor=d;render(iso(d));}});
   render();gridFocus();
  }
  button.addEventListener('click',()=>{if(active?.button===button){close(true);return;}select?dropdown():calendar();});
  button.addEventListener('keydown',e=>{if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();select?dropdown():calendar();}});
  native.form?.addEventListener('reset',()=>setTimeout(sync,0));controllers.set(native,{sync});sync();
 }
 function scan(){document.querySelectorAll('#main select,#dialog-body select,#main input[type=date],#dialog-body input[type=date]').forEach(enhance);if(active&&!active.button.isConnected)close();}
 new MutationObserver(records=>{if(records.some(r=>r.type==='childList'))scan();for(const r of records)if(r.type==='attributes')controllers.get(r.target)?.sync();}).observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['disabled']});
 document.addEventListener('pointerdown',e=>{if(active&&!active.panel.contains(e.target)&&!active.button.contains(e.target))close();},true);
 document.addEventListener('keydown',e=>{if(!active)return;if(e.key==='Escape'){e.preventDefault();e.stopImmediatePropagation();close(true);}else if(e.key==='Tab'){if(active.panel.classList.contains('pc-calendar')){const items=Array.from(active.panel.querySelectorAll('button:not(:disabled):not([tabindex="-1"])'));const i=items.indexOf(document.activeElement);e.preventDefault();items[(i+(e.shiftKey?-1:1)+items.length)%items.length]?.focus();}else{const button=active.button;close();button.focus();}}},true);
 document.addEventListener('scroll',e=>{if(active&&!active.panel.contains(e.target))place();},true);window.addEventListener('resize',place);window.addEventListener('hashchange',()=>close());document.getElementById('inspector').addEventListener('close',()=>close());scan();
})();
