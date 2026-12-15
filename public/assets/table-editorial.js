/* Figma page 73:4: page-table presentation only. Existing data and event handlers stay authoritative. */
(() => {
    'use strict';
    const main = document.getElementById('desktop-main-content');
    if (!main || !document.body.classList.contains('theme-lum')) return;
    const showFacility = document.body.dataset.tableFacilityContext === 'true';
    const designs = {"dashboard-attention":{"columns":[{"label":"Display","align":"left","width":355.96},{"label":"Attention","align":"left","width":332},{"label":"Actions","align":"center","width":112}],"rowHeight":54},"dashboard-past-issues":{"columns":[{"label":"Display","align":"left","width":480},{"label":"Past Issue","align":"left","width":539.42},{"label":"Last Sync","align":"center","width":200},{"label":"Actions","align":"center","width":112}],"rowHeight":54},"dashboard-recent-activity":{"columns":[{"label":"Task","align":"left","width":347.46},{"label":"Result","align":"left","width":168}],"rowHeight":54},"dashboard-due-tasks":{"columns":[{"label":"Task Name","align":"left","width":292.52},{"label":"Display","align":"left","width":537.51},{"label":"Schedule Type","align":"center","width":144},{"label":"Due Date","align":"center","width":183.39},{"label":"Status","align":"left","width":112},{"label":"Actions","align":"center","width":62}],"rowHeight":54},"due-tasks":{"columns":[{"label":"Display","align":"left","width":351.91},{"label":"Workstation","align":"left","width":146},{"label":"Workgroup","align":"left","width":161.92},{"label":"Task","align":"left","width":275.14},{"label":"Schedule","align":"center","width":118},{"label":"Due","align":"center","width":183.03},{"label":"Status","align":"left","width":124},{"label":"Actions","align":"center","width":62}],"rowHeight":54},"facilities":{"columns":[{"label":"Name","align":"left","width":369.96},{"label":"Location","align":"left","width":389.05},{"label":"Timezone","align":"center","width":223.11},{"label":"Workgroups","align":"center","width":90},{"label":"Users","align":"center","width":80},{"label":"Displays","align":"center","width":80},{"label":"Actions","align":"center","width":62}],"rowHeight":71},"workgroups":{"columns":[{"label":"Name","align":"left","width":264.58},{"label":"Address","align":"left","width":295.4},{"label":"Phone Number","align":"center","width":179.34},{"label":"Facility","align":"left","width":180},{"label":"Workstations","align":"center","width":100},{"label":"Displays","align":"center","width":80},{"label":"Actions","align":"center","width":62}],"rowHeight":56},"workstations":{"columns":[{"label":"Name","align":"left","width":256.07},{"label":"Workgroup","align":"left","width":217.64},{"label":"Facility","align":"left","width":180},{"label":"Sleep Time","align":"center","width":160},{"label":"Displays","align":"center","width":90},{"label":"Last Connected","align":"center","width":204.19},{"label":"Actions","align":"center","width":62}],"rowHeight":54},"displays":{"columns":[{"label":"Display","align":"left","width":492.45},{"label":"Attention","align":"left","width":404.57},{"label":"Last Sync","align":"center","width":199.11},{"label":"Status","align":"left","width":136},{"label":"Actions","align":"center","width":62}],"rowHeight":54},"scheduler-tasks":{"columns":[{"label":"Task","align":"left","width":260},{"label":"Display","align":"left","width":334},{"label":"Source","align":"left","width":172},{"label":"Last execution","align":"left","width":210},{"label":"Next run","align":"left","width":195},{"label":"Actions","align":"left","width":78}],"rowHeight":54},"calibration-tasks":{"columns":[{"label":"Display","align":"left","width":330},{"label":"Task Type","align":"left","width":246},{"label":"Schedule Type","align":"center","width":126},{"label":"Last execution","align":"center","width":210},{"label":"Next run","align":"center","width":182},{"label":"Created","align":"center","width":165},{"label":"Actions","align":"center","width":68}],"rowHeight":54},"users":{"columns":[{"label":"Username","align":"left","width":160},{"label":"Full Name","align":"left","width":179.18},{"label":"Email","align":"left","width":294.24},{"label":"Facility","align":"left","width":180},{"label":"Role","align":"center","width":140},{"label":"Status","align":"left","width":126},{"label":"Actions","align":"center","width":62}],"rowHeight":44},"alert-recipients":{"columns":[{"label":"Recipient","align":"left","width":966.71},{"label":"Daily Report","align":"center","width":130},{"label":"Active","align":"center","width":112},{"label":"Actions","align":"center","width":88}],"rowHeight":54},"search-displays":{"columns":[{"label":"Display","align":"left","width":533.41},{"label":"Workstation","align":"left","width":270},{"label":"Workgroup","align":"left","width":264},{"label":"Status","align":"left","width":132},{"label":"Actions","align":"center","width":96}],"rowHeight":54},"search-tasks":{"columns":[{"label":"Display","align":"left","width":258.07},{"label":"Workstation","align":"left","width":154},{"label":"Workgroup","align":"left","width":132},{"label":"Facility","align":"left","width":180},{"label":"Task","align":"left","width":270.72},{"label":"Schedule","align":"center","width":114},{"label":"Due","align":"center","width":156},{"label":"Actions","align":"center","width":62}],"rowHeight":54},"search-calibration":{"columns":[{"label":"Display","align":"left","width":332.3},{"label":"Workstation","align":"left","width":171.48},{"label":"Workgroup","align":"left","width":173.39},{"label":"Task","align":"left","width":267.13},{"label":"Schedule","align":"center","width":124},{"label":"Due","align":"center","width":163.83},{"label":"Actions","align":"center","width":62}],"rowHeight":54},"history-records":{"columns":[{"label":"Task Name","align":"left","width":328},{"label":"Pattern","align":"left","width":130},{"label":"Display Scope","align":"left","width":390},{"label":"Performed Date/Time","align":"left","width":280},{"label":"Result","align":"left","width":164.45}],"rowHeight":54},"facility-info-workgroups":{"columns":[{"label":"Name","align":"left","width":350},{"label":"Address","align":"left","width":476.13},{"label":"Phone","align":"left","width":244},{"label":"Workstations","align":"center","width":120},{"label":"Displays","align":"center","width":100},{"label":"","align":"left","width":48}],"rowHeight":44},"workgroup-info-workstations":{"columns":[{"label":"Name","align":"left","width":610},{"label":"Sleep Time","align":"center","width":220},{"label":"Displays","align":"center","width":100},{"label":"Last Connected","align":"center","width":360.13},{"label":"","align":"left","width":48}],"rowHeight":44},"workstation-info-displays":{"columns":[{"label":"Display Name","align":"left","width":536.13},{"label":"Workgroup","align":"left","width":310},{"label":"Facility","align":"left","width":180},{"label":"Status","align":"left","width":134},{"label":"","align":"left","width":48}],"rowHeight":54},"history-criteria":{"columns":[{"label":"Metric","align":"left","width":440},{"label":"Limit","align":"center","width":260},{"label":"Measured","align":"center","width":280},{"label":"Status","align":"left","width":120}],"rowHeight":42},"history-measurements":{"columns":[{"label":"Metric","align":"left","width":500},{"label":"Target / reference","align":"center","width":300},{"label":"Measured","align":"center","width":300}],"rowHeight":42},"history-questions":{"columns":[{"label":"Question","align":"left","width":640},{"label":"Answer","align":"left","width":460}],"rowHeight":42},"qa-regulation":{"columns":[{"label":"Display","align":"left","width":300},{"label":"QA policy / configured regulation","align":"left","width":326.1},{"label":"Assignment","align":"left","width":180},{"label":"Settings delivery","align":"left","width":350},{"label":"QA schedules","align":"center","width":133}],"rowHeight":54},"qa-check-results":{"columns":[{"label":"Display","align":"left","width":233.78},{"label":"Location","align":"left","width":180},{"label":"Clinical use","align":"left","width":140},{"label":"Recorded result","align":"left","width":160},{"label":"Schedule","align":"left","width":176},{"label":"Connection","align":"left","width":183.3},{"label":"Additional test plan / settings","align":"left","width":274.55},{"label":"Evidence details","align":"left","width":112}],"rowHeight":54},"qa-assigned-tasks":{"columns":[{"label":"Assigned task","align":"left","width":570},{"label":"Delivery","align":"left","width":235},{"label":"Recorded result","align":"left","width":225},{"label":"Report","align":"left","width":215}],"rowHeight":42},"policy-template-library":{"columns":[{"label":"Select","align":"center","width":40},{"label":"Kind","align":"left","width":156},{"label":"Template","align":"left","width":882.13},{"label":"Schedule","align":"left","width":260}],"rowHeight":42},"program-direct-assignments":{"columns":[{"label":"Direct target","align":"left","width":540},{"label":"Display use","align":"left","width":270},{"label":"Assigned version","align":"left","width":528.13}],"rowHeight":42},"program-display-deployment":{"columns":[{"label":"Display / PC","align":"left","width":340},{"label":"Display use","align":"left","width":172},{"label":"Applied test plan","align":"left","width":286},{"label":"Delivery & results","align":"left","width":496.13}],"rowHeight":84},"program-change-preview":{"columns":[{"label":"Display","align":"left","width":300},{"label":"Current program","align":"left","width":240},{"label":"Proposed program","align":"left","width":250},{"label":"Task checks","align":"left","width":548.13}],"rowHeight":54},"remote-actions":{"columns":[{"label":"Request","align":"left","width":144},{"label":"Target","align":"left","width":247},{"label":"Delivery state","align":"left","width":221.08},{"label":"Requested \u00c2\u00b7 {viewer timezone}","align":"center","width":156}],"rowHeight":68},"incidents":{"columns":[{"label":"Finding","align":"left","width":270},{"label":"Subject / evidence","align":"left","width":472.35},{"label":"Severity","align":"left","width":108},{"label":"State","align":"left","width":132},{"label":"First / latest observed","align":"left","width":244},{"label":"Review","align":"center","width":80}],"rowHeight":54},"events":{"columns":[{"label":"Time \u00c2\u00b7 {viewer timezone}","align":"center","width":184},{"label":"Event","align":"left","width":246},{"label":"Subject","align":"left","width":176},{"label":"Source / actor","align":"left","width":180},{"label":"Summary / details","align":"left","width":508.13}],"rowHeight":54},"widget-workstation-status":{"columns":[{"label":"Status","align":"left","width":105},{"label":"Within 15 min","align":"center","width":104},{"label":"Over 15 min","align":"center","width":104},{"label":"No sync","align":"center","width":82.79}],"rowHeight":36},"widget-display-status":{"columns":[{"label":"Status","align":"left","width":106},{"label":"Within 15 min","align":"center","width":102},{"label":"Over 15 min","align":"center","width":102},{"label":"No sync","align":"center","width":85.79}],"rowHeight":36},"widget-usage-hours":{"columns":[{"label":"Display","align":"left","width":290},{"label":"Usage date","align":"center","width":126},{"label":"Hours","align":"center","width":64}],"rowHeight":54},"widget-result-trend":{"columns":[{"label":"Date / Task","align":"left","width":282},{"label":"Result","align":"left","width":132},{"label":"Count","align":"center","width":66}],"rowHeight":54},"installation-activity":{"columns":[{"label":"Time (UTC)","align":"left","width":260},{"label":"Event","align":"left","width":796}],"rowHeight":42}};
    // The script lives under a versioned build path. Entity images remain in public/images.
    const assetRoot = document.currentScript.dataset.entityImages || new URL('/images/table-entities/', document.baseURI).href;
    const excluded = 'dialog,[role="dialog"],.hierarchy-drawer-panel,.hierarchy-facility-panel,.widget-modal,.policy-pane,.qaw-pane,.lum-display-workspace';
    const tableSelectors = [
        ['table.display-table','displays'],['table.workstation-table','workstations'],['table.workgroup-table','workgroups'],
        ['table.facility-table','facilities'],['table.users-table','users'],['table.scheduler-table','scheduler-tasks'],
        ['table.calibration-table','calibration-tasks'],['table.due-tasks-table','due-tasks'],['table.history-table','history-records'],
        ['[data-tw-table="qa-regulation"]','qa-regulation'],['[data-tw-table="qa-results"]','qa-check-results'],
        ['[data-tw-table="policy-delivery"]','program-display-deployment'],['[data-tw-table="incidents"]','incidents'],
        ['[data-tw-table="events"]','events'],['.qa-evidence-detail table','qa-assigned-tasks'],
        ['#search-displays-grid table','search-displays'],['#search-tasks-grid table','search-tasks'],['#search-calibration-grid table','search-calibration'],
        ['#facility-workgroups-grid table','facility-info-workgroups'],['#workgroup-workstations-grid table','workgroup-info-workstations'],
        ['#workstation-displays-grid table','workstation-info-displays'],['#alert-emails-grid table,#alert-emails-table','alert-recipients'],
        ['#program-preview table','program-change-preview'],['#program-assignment table','program-direct-assignments'],
        ['#remote-actions-table','remote-actions'],['.md-status-matrix','widget-display-status'],
    ];
    const entities = {
        facilities:{0:'facility'}, workgroups:{0:'workgroup',3:'facility'}, workstations:{0:'workstation',1:'workgroup',2:'facility'},
        displays:{0:'display'}, 'scheduler-tasks':{1:'display'}, 'calibration-tasks':{0:'display'},
        'history-records':{scope:'display',workstation:'workstation',workgroup:'workgroup',facility:'facility'},
        'due-tasks':{0:'display',1:'workstation',2:'workgroup'}, 'search-displays':{0:'display',1:'workstation',2:'workgroup'},
        'search-tasks':{0:'display',1:'workstation',2:'workgroup',3:'facility'}, 'search-calibration':{0:'display',1:'workstation',2:'workgroup'},
        'dashboard-attention':{0:'display'},'dashboard-past-issues':{0:'display'},'dashboard-due-tasks':{1:'display'},
        'facility-info-workgroups':{0:'workgroup'},'workgroup-info-workstations':{0:'workstation'},
        'workstation-info-displays':{0:'display',1:'workgroup',2:'facility'},
        'qa-regulation':{0:'display'},'qa-check-results':{0:'display'},'program-display-deployment':{0:'display'},
        'program-change-preview':{0:'display'},'remote-actions':{1:'display'},incidents:{1:'display'},'widget-usage-hours':{0:'display'},
    };
    const scopeTypes = {F:'facility',WG:'workgroup',WS:'workstation'};
    const serialTables = new Set(['history-records','calibration-tasks','due-tasks','search-displays','search-tasks','search-calibration',
        'qa-regulation','qa-check-results','program-change-preview','remote-actions','widget-usage-hours','workstation-info-displays']);
    let queued = false;
    function icon(kind, small=false) {
        const el = document.createElement('img');
        const key = small && ['workgroup','workstation'].includes(kind) ? kind+'-small' : kind;
        el.className = 'pl-table-glass'+(small?' pl-table-glass--small':'');
        el.src = assetRoot+key+'-glass.webp'; el.alt = ''; el.setAttribute('aria-hidden','true');
        el.dataset.entityIcon = kind; return el;
    }
    function tableKind(table) {
        if (table.dataset.plTable) return table.dataset.plTable;
        if(table.dataset.fixtureId==='history-records-all-columns')return 'history-records';
        if (designs[table.dataset.fixtureId]) return table.dataset.fixtureId;
        const match = tableSelectors.find(([selector])=>table.matches(selector));
        if (match) return match[1];
        const labels = Array.from(table.tHead?.rows[0]?.cells||[]).map(c=>c.textContent.replace(/[↑↓↕]/g,'').trim());
        if(labels[0]==='Request'&&labels[1]==='Target')return 'remote-actions';
        if (table.matches('.dashboard-editorial-table')) {
            if(labels[0]==='Task' && labels[1]==='Result') return 'dashboard-recent-activity';
            if(labels[1]==='Attention') return 'dashboard-attention';
            if(labels[1]==='Past Issue') return 'dashboard-past-issues';
            if(labels[0]==='Task Name') return 'dashboard-due-tasks';
        }
        if(table.matches('.md-records'))return labels[0]==='Display'?'widget-usage-hours':'widget-result-trend';
        if(table.closest('.np-panel'))return labels[0]==='Direct target'?'program-direct-assignments':labels[0]==='Display'?'program-change-preview':null;
        return Object.keys(designs).find(k=>{
            const cols=designs[k].columns;return cols.length===labels.length&&cols.every((c,i)=>c.label===labels[i]);
        });
    }
    function prepareScopes(cell) {
        cell.querySelectorAll('[class$="-meta-badge"],.workstation-scope-badge,.workgroup-facility-badge,.dashboard-scope-prefix').forEach(badge=>{
            if(badge.dataset.plGlass)return;
            const kind=scopeTypes[badge.textContent.trim()];if(!kind)return;
            badge.dataset.plGlass=kind;badge.classList.add('pl-scope-icon');badge.replaceChildren(icon(kind,true));
            const button=badge.closest('button,a')||badge.parentElement;
            button.dataset.plScopeKind=kind;
        });
        cell.querySelectorAll('[class$="-display-meta"],.history-scope-meta,.desktop-display-meta,.dashboard-scope-path').forEach(path=>{
            if(path.dataset.plPrepared)return;
            path.dataset.plPrepared='true'; path.classList.add('pl-table-scope');
            const children=Array.from(path.children);
            const ranked=children.filter(el=>!el.matches('[class$="-separator"]')).map(el=>({el,kind:el.dataset.plScopeKind||el.querySelector('[data-pl-scope-kind]')?.dataset.plScopeKind}));
            ranked.sort((a,b)=>['workgroup','workstation','facility'].indexOf(a.kind)-['workgroup','workstation','facility'].indexOf(b.kind));
            ranked.forEach(({el,kind})=>{
                if(kind==='facility'&&!showFacility)el.hidden=true;
                path.append(el);
            });
        });
    }
    function entityCell(cell,kind,key) {
        if(cell.dataset.plEntity || !cell.textContent.trim() || /^[-—]$/.test(cell.textContent.trim()))return;
        cell.dataset.plEntity=kind;
        const identity=cell.querySelector('.type-data-identifier');
        if(identity){
            if(serialTables.has(key)){identity.textContent=identity.textContent.replace(/^\s*\(|\)\s*$/g,'');identity.classList.add('pl-table-serial');}
            else identity.hidden=true;
        }
        const wrap=document.createElement('div');wrap.className='pl-table-entity';
        const copy=document.createElement('div');copy.className='pl-table-entity-copy';
        while(cell.firstChild)copy.append(cell.firstChild);
        wrap.append(icon(kind),copy);cell.append(wrap);
        // Discard only superseded decorative entity marks, retaining links and their listeners.
        copy.querySelectorAll('.dashboard-entity-tile,.desktop-display-kicker-dot').forEach(n=>n.hidden=true);
        copy.querySelectorAll('.workstation-scope-badge,.workgroup-facility-badge').forEach(n=>n.hidden=true);
        if(kind!=='display')copy.querySelectorAll('.pl-scope-icon').forEach(n=>n.hidden=true);
        copy.querySelectorAll(':scope > .flex.items-center > span.rounded-full').forEach(n=>n.hidden=true);
    }
    function columnIndex(header,index,key) {
        if(key==='history-records')return header.dataset.historyColumn||['name','pattern','scope','time','result','workstation','workgroup','facility'][index];
        return header.dataset.twCell ? Number(header.dataset.twCell.slice(1)) : index;
    }
    function prepareDateColumns(table, design, key) {
        // Presentation only: use column semantics, never parse/recalculate a timestamp.
        // Keep the existing nodes, values, links and row event handlers intact.
        const headings=Array.from(table.tHead.rows[0]?.cells||[]);
        const dateColumns=headings.map((header,index)=>{
            const id=columnIndex(header,index,key);
            const label=key==='history-records'&&id==='time'?'Performed Date/Time':
                design?.columns[Number(id)]?.label||header.textContent;
            return !/date\s*\/\s*task|^\s*(timezone|sleep time)\s*$/i.test(label)&&
                /\b(date|created|time|due|last execution|next run|last sync|last connected|observed|requested|updated|expires|expiry)\b/i.test(label);
        });
        Array.from(table.tBodies).forEach(body=>Array.from(body.rows).forEach(row=>{
            if(row.cells.length!==headings.length||Array.from(row.cells).some(cell=>cell.colSpan>1))return;
            Array.from(row.cells).forEach((cell,index)=>cell.classList.toggle('pl-table-date-cell',dateColumns[index]));
        }));
    }
    function scan() {
        queued=false;
        main.querySelectorAll('table').forEach(table=>{
            if(table.closest(excluded)||!table.tHead)return;
            const key=tableKind(table), design=designs[key];
            table.classList.add('pl-editorial-table');
            table.closest('.tw-workspace,.tw-grid,.tw-compact-wrap,.history-workspace')?.classList.add('pl-editorial-surface');
            prepareDateColumns(table,design,key);
            if(!design)return;
            table.dataset.plTable=key;table.style.setProperty('--pl-row-height',design.rowHeight+'px');
            const headings=Array.from(table.tHead.rows[0]?.cells||[]);
            const columns=headings.map((h,index)=>{
                const id=columnIndex(h,index,key);
                const at=key==='history-records'?['name','pattern','scope','time','result','workstation','workgroup','facility'].indexOf(id):id;
                const rule=design.columns[at]||{label:'',align:'left'};
                const unavailable=(!showFacility&&rule.label==='Facility')||(key==='qa-check-results'&&id===1);
                const align=key==='history-records'&&id==='time'?'center':rule.align;
                const action=/^(Actions|Action)$/.test(rule.label);
                h.dataset.plActionColumn=String(action);
                h.dataset.plAlign=align; h.dataset.plColumn=String(id);
                if(unavailable){h.hidden=true;h.dataset.plUnavailable='true';}
                return {id,align,unavailable,action};
            });
            Array.from(table.tBodies).forEach(body=>Array.from(body.rows).forEach(row=>{
                if(row.cells.length!==headings.length||Array.from(row.cells).some(c=>c.colSpan>1))return;
                Array.from(row.cells).forEach((cell,index)=>{
                    const col=columns[index];cell.dataset.plAlign=col.align;cell.dataset.plColumn=String(col.id);cell.dataset.plActionColumn=String(col.action);
                    if(col.unavailable){cell.hidden=true;cell.dataset.plUnavailable='true';return;}
                    prepareScopes(cell);
                    const type=entities[key]?.[col.id];if(type)entityCell(cell,type,key);
                    if(/^(Actions|Action)$/.test(design.columns[Number(col.id)]?.label||''))cell.querySelectorAll('button').forEach(button=>{
                        if(button.dataset.plAction||button.textContent.trim()||!button.querySelector('svg'))return;
                        button.dataset.plAction='more';
                        const asset=document.createElement('img');asset.src=assetRoot+'action-more.svg';asset.alt='';asset.width=28;asset.height=28;asset.setAttribute('aria-hidden','true');button.replaceChildren(asset);
                    });
                });
            }));
            if(!table.classList.contains('tw-table')&&!table.classList.contains('history-table')){
                const visible=headings.filter(h=>!h.hidden);const sum=visible.reduce((n,h)=>n+(design.columns[Number(h.dataset.plColumn)]?.width||200),0);
                visible.forEach(h=>h.style.width=((design.columns[Number(h.dataset.plColumn)]?.width||200)/sum*100)+'%');
            }
        });
    }
    const observer=new MutationObserver(records=>{
        if(!queued&&records.some(r=>r.type==='childList')){queued=true;requestAnimationFrame(scan);}
    });
    observer.observe(main,{childList:true,subtree:true});scan();
})();
