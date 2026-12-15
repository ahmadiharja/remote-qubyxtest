/* Opt-in table presentation only: existing APIs, actions and sync stay authoritative. */
(() => {
    'use strict';
    if (window.TableWorkspace) return;
    const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const svg = paths => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">${paths}</svg>`;
    const icons = {
        filter: svg('<path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16v2l-6 7v6l-4 2v-8L4 6V4z"/>'),
        columns: svg('<rect x="3" y="4" width="18" height="16" rx="1"/><path d="M9 4v16m6-16v16"/>'),
        grip: svg('<circle cx="9" cy="5" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="9" cy="10" r="1"/><circle cx="15" cy="10" r="1"/><circle cx="9" cy="15" r="1"/><circle cx="15" cy="15" r="1"/><circle cx="9" cy="20" r="1"/><circle cx="15" cy="20" r="1"/>'),
        excel: '<svg aria-hidden="true" viewBox="-48 -48 608 608" fill="currentColor"><path d="M453.547 273.449H372.12v-40.714h81.427zm0 23.264H372.12v40.714h81.427zm0-191.934H372.12v40.713h81.427zm0 63.978H372.12v40.713h81.427zm0 191.934H372.12v40.714h81.427zm56.242 80.264c-2.326 12.098-16.867 12.388-26.58 12.796H302.326v52.345h-36.119L0 459.566V52.492L267.778 5.904h34.548v46.355h174.66c9.83.407 20.648-.291 29.197 5.583c5.991 8.608 5.41 19.543 5.817 29.43l-.233 302.791c-.29 16.925 1.57 34.2-1.978 50.892m-296.51-91.256c-16.052-32.57-32.395-64.909-48.39-97.48c15.82-31.698 31.408-63.512 46.937-95.327c-13.203.64-26.406 1.454-39.55 2.385c-9.83 23.904-21.288 47.169-28.965 71.888c-7.154-23.323-16.634-45.774-25.3-68.515c-12.796.698-25.592 1.454-38.387 2.21c13.493 29.78 27.86 59.15 40.946 89.104c-15.413 29.081-29.837 58.57-44.785 87.825c12.737.523 25.475 1.047 38.212 1.221c9.074-23.148 20.357-45.424 28.267-69.038c7.096 25.359 19.135 48.798 29.023 73.051c14.017.99 27.976 1.862 41.993 2.676M484.26 79.882H302.326v24.897h46.53v40.713h-46.53v23.265h46.53v40.713h-46.53v23.265h46.53v40.714h-46.53v23.264h46.53v40.714h-46.53v23.264h46.53v40.714h-46.53v26.897H484.26z"/></svg>',
        pdf: '<svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M13 9h5.5L13 3.5V9M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2m4.1 9.4c-.02.04-.29 1.76-2.1 4.69c0 0-3.5 1.82-2.67 3.18c.67 1.08 2.32-.04 3.74-2.68c0 0 1.82-.64 4.24-.82c0 0 3.86 1.73 4.39-.11c.52-1.86-3.06-1.44-3.7-1.25c0 0-2-1.35-2.5-3.21c0 0 1.14-3.95-.61-3.9c-1.75.05-1.09 3.13-.79 4.1m.81 1.04c.03.01.47 1.21 1.89 2.46c0 0-2.33.46-3.39.9c0 0 1-1.73 1.5-3.36m3.93 2.72c.58-.16 2.33.15 2.26.48c-.06.33-2.26-.48-2.26-.48M7.77 17c-.53 1.24-1.44 2-1.67 2c-.23 0 .7-1.6 1.67-2m3.14-6.93c0-.07-.36-2.2 0-2.15c.54.08 0 2.08 0 2.15z"/></svg>',
    };
    const instances = new Set(), records = new Map();
    let serial = 0, scanFrame = 0, sizeObserver = null;
    const sizeTargets = new Set();
    const select = (selector, root = document) => selector ? root.querySelector(selector) : null;
    const all = (selector, root = document) => selector ? Array.from(root.querySelectorAll(selector)) : [];
    const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const same = (a,b) => JSON.stringify(a) === JSON.stringify(b);
    const isPageSurface = node => node && node.getClientRects().length && !node.closest('dialog,[role="dialog"],.hierarchy-drawer-panel,.hierarchy-facility-panel');
    function mountCreateButton(button,rail){
        if(!button||button.closest('.tw-rail'))return;
        const label=button.getAttribute('aria-label')||button.textContent.replace(/\s+/g,' ').trim();
        // Move the original control, retaining its permissions, state and click handler.
        const original=document.createElement('span');original.hidden=true;original.setAttribute('aria-hidden','true');
        while(button.firstChild)original.append(button.firstChild);
        button.append(original);button.insertAdjacentHTML('beforeend',svg('<path stroke-linecap="round" d="M12 5v14M5 12h14"/>'));
        button.classList.add('tw-tool','tw-tool-create');button.setAttribute('aria-label',label);button.title=label;
        const separator=document.createElement('span');separator.className='tw-separator';
        rail.prepend(button,separator);
    }
    function gridCreateActions(){
        all('[data-tw-create-grid]').forEach(button=>{
            if(button.closest('.tw-rail'))return;
            const target=select(button.dataset.twCreateGrid);if(!target)return;
            const mount=target.closest('[data-tw-grid-mount]')||target;
            const surface=mount.closest('[data-tw-create-surface]')||mount;
            let frame=surface.closest('.tw-create-grid');
            if(!frame){
                frame=document.createElement('section');frame.className='tw-create-grid';frame.setAttribute('aria-label','Table actions');
                surface.before(frame);frame.innerHTML='<nav class="tw-rail" aria-label="Table tools"></nav><div class="tw-create-grid-content"></div>';
                select('.tw-create-grid-content',frame).append(surface);
            }
            mountCreateButton(button,select('.tw-rail',frame));
        });
    }
    function fitPageHeight(surface, minimum=240) {
        const area=select('#desktop-scroll-area'),main=select('#desktop-main-content');
        if(window.innerWidth<1024||!area||!main?.contains(surface)||!isPageSurface(surface))return false;
        const rect=surface.getBoundingClientRect(),scale=rect.height/surface.offsetHeight||1;
        const footer=select('[aria-label="Application information"]');
        const bottom=Math.min(area.getBoundingClientRect().bottom,footer?.getBoundingClientRect().top||window.innerHeight);
        const padding=parseFloat(getComputedStyle(area).paddingBottom)||18;
        // Keep the calculated height stable when an earlier section is scrolled.
        const top=rect.top+area.scrollTop*scale;
        let trailing=0;
        for(let branch=surface;branch&&branch!==main;branch=branch.parentElement){
            const gap=parseFloat(getComputedStyle(branch.parentElement).rowGap)||0;
            for(let sibling=branch.nextElementSibling;sibling;sibling=sibling.nextElementSibling){
                const style=getComputedStyle(sibling);
                if(!sibling.getClientRects().length||sibling.matches('style,script,link,dialog')||['absolute','fixed'].includes(style.position))continue;
                trailing+=sibling.getBoundingClientRect().height/scale+(parseFloat(style.marginTop)||0)+(parseFloat(style.marginBottom)||0)+gap;
            }
        }
        const height=Math.max(minimum,(bottom-top)/scale-padding-trailing);
        surface.style.minHeight=minimum+'px';
        surface.style.height=Math.round(height)+'px';
        return true;
    }
    const specs = [
        ...['inventory','lifecycle','planning','reports'].map(section=>({key:'assets-'+section,table:`[data-tw-table="assets-${section}"]`,root:'.asset-table-section',widths:[280,200,260,180,200,210,260,90],actions:7,form:'#asset-filter',footer:'.asset-table-footer',server:true,exportPath:`/asset-tables/${section}/export`})),
        {key:'displays',table:'table.display-table',root:'.display-directory-shell',top:['.directory-controls','.display-table-toolbar'],filters:['.display-filter-picker'],hide:['#display-export-dropdown'],widths:[492.45,404.57,199.11,136,62],actions:4},
        {key:'workstations',table:'table.workstation-table',root:'.workstation-directory-shell',top:['.directory-controls','.workstation-table-toolbar'],filters:['.workstation-filter-picker'],hide:['#workstation-export-dropdown'],widths:[256.07,217.64,180,160,90,204.19,62],actions:6},
        {key:'workgroups',table:'table.workgroup-table',root:'.workgroup-table-shell',create:'#create-workgroup-button',top:['.directory-controls','.workgroup-table-toolbar'],filters:['.workgroup-facility-picker'],hide:['#workgroup-export-dropdown'],widths:[264.58,295.4,179.34,180,100,80,62],actions:6},
        {key:'facilities',table:'table.facility-table',root:'.facility-table-shell',create:'#create-facility-button',top:['.directory-controls','.facility-table-toolbar'],filters:[],widths:[369.96,389.05,223.11,90,80,80,62],actions:6},
        {key:'users',table:'table.users-table',root:'.users-jobs-shell',create:'#create-user-button',top:['.users-unified-toolbar'],filters:['.users-facility-picker','.users-operator-toggle'],widths:[160,179.18,294.24,180,140,126,62],actions:6},
        {key:'scheduler',table:'table.scheduler-table',root:'#scheduler-jobs-shell',top:['.scheduler-table-toolbar'],externalControls:true,hide:['#scheduler-export-dropdown'],filters:['.scheduler-table-filters'],widths:[260,334,172,210,195,78],executionColumn:3,actions:5},
        {key:'calibration',table:'table.calibration-table',root:'.calibration-jobs-shell',top:['.calibration-table-toolbar'],externalControls:true,hide:['#calibration-export-dropdown'],filters:[],widths:[330,246,126,210,182,165,68],executionColumn:3,actions:6},
        {key:'due-tasks',table:'table.due-tasks-table',root:'#due-tasks-grid',footer:'.due-table-footer',top:['#due-table-toolbar'],filters:['#due-filter-controls'],widths:[300,210,200,240,160,210,150,110],actions:7},
        {key:'qa-regulation',table:'[data-tw-table="qa-regulation"]',widths:[260,300,180,280,170],form:'.qa-overview form[method=get]',height:350,server:true},
        {key:'qa-results',table:'[data-tw-table="qa-results"]',widths:[233.78,180,140,160,176,183.3,274.55,112],form:'.qa-overview form[method=get]',height:480,server:true,actions:7},
        {key:'policy-delivery',table:'[data-tw-table="policy-delivery"]',widths:[260,190,270,400],form:'form.np-toolbar',height:520,server:true},
        {key:'incidents',table:'[data-tw-table="incidents"]',widths:[300,300,130,150,230,190],form:'form[aria-label="Filter findings and events"]',height:540,server:true,actions:5},
        {key:'events',table:'[data-tw-table="events"]',widths:[210,220,230,220,400],form:'form[aria-label="Filter findings and events"]',height:540,server:true},
        {key:'chroma-history',table:'[data-tw-table="chroma-history"]',root:'.reports-page',widths:[300,260,210,170,230,70],actions:5,form:'#history-filter',height:520,server:true,exportPath:'/workspaces/perfectchroma/reports/export'},
    ];
    class Workspace {
        constructor(table, spec) {
            this.table=table; this.spec=spec; this.id=`tw-${spec.key}-${++serial}`;this.events=new AbortController();this.drag=null;this.animations=new Map();
            this.headers=Array.from(table.tHead?.rows[0]?.cells || []);
            this.headers.forEach((th,i)=>th.dataset.twCell=`c${i}`);
            if(this.headers.length<2)return;
            const facilityColumn={workstations:2,workgroups:3,users:3}[spec.key];
            const showFacility=document.body.dataset.tableFacilityContext==='true';
            this.columns=this.headers.map((th,i)=>({key:`c${i}`,label:th.textContent.replace(/[↕↑↓]/g,'').trim()||'Actions',width:spec.widths[i]||200,required:i===0||i===spec.actions,export:i!==spec.actions,unavailable:(!showFacility&&i===facilityColumn)||(spec.key==='qa-results'&&i===1)}));
            this.defaults={order:this.columns.map(c=>c.key),visible:this.columns.filter(c=>!c.unavailable).map(c=>c.key)};
            const user=document.body.dataset.tableUser || 'current';
            this.storageKey=`qubyx.table.columns.v1.${user}.${spec.key}`;
            try{this.saved=this.normalize(JSON.parse(localStorage.getItem(this.storageKey)));}catch{this.saved=this.normalize(null);}
            this.layout=structuredClone(this.saved);
            this.build();this.renderColumns();this.prepareRows();this.applyLayout();
            this.observer=new MutationObserver(()=>{this.prepareRows();});
            this.observer.observe(table,{childList:true,subtree:true});
            this.listen(this.root,'click',e=>this.click(e));
            this.listen(this.root,'change',e=>{const k=e.target.dataset.twVisible;if(k){this.layout.visible=this.layout.visible.filter(v=>v!==k);if(e.target.checked)this.layout.visible.push(k);this.applyLayout();this.status();}});
            this.listen(document,'click',e=>{if(Date.now()<(this.ignoreClickUntil||0))return;if(!this.pane.hidden&&!this.pane.contains(e.target)&&!this.rail.contains(e.target)&&!e.target.closest('[id$="-location-panel"],[id$="-facility-panel"],[id$="-task-type-panel"],.enterprise-select-panel,[role="listbox"],.flatpickr-calendar')&&!['native','pointer'].includes(this.drag?.mode))this.closePane(false);});
            this.listen(document,'keydown',e=>{if(e.key==='Escape'&&!this.dialog.open){if(this.drag){e.preventDefault();e.stopPropagation();this.pendingPointer=null;this.finishDrag(false);}else this.closePane(true);}});
            this.listen(window,'resize',()=>this.fit());
            this.listen(document,'dragover',e=>this.trackDrag(e));
            this.listen(document,'drop',()=>this.finishDrag(false,false));
            this.listen(document,'dragend',()=>this.finishDrag(false,false));
            this.listen(this.list,'dragstart',e=>this.startNative(e));
            this.listen(this.list,'dragover',e=>{if(this.drag){e.preventDefault();this.trackDrag(e);this.previewDrag();}});
            this.listen(this.list,'drop',e=>{if(this.drag){e.preventDefault();e.stopPropagation();this.finishDrag(true);}});
            this.listen(this.list,'keydown',e=>this.keyboard(e));
            this.listen(this.list,'pointerdown',e=>{const handle=e.target.closest('[data-tw-drag]');if(!handle||e.button!==0||this.drag)return;handle.focus({preventScroll:true});this.pendingPointer={key:handle.dataset.twDrag,x:e.clientX,y:e.clientY,id:e.pointerId,handle};handle.setPointerCapture(e.pointerId);});
            this.listen(document,'pointermove',e=>{const pending=this.pendingPointer;if(!pending)return;if(!this.drag&&Math.hypot(e.clientX-pending.x,e.clientY-pending.y)>5)this.startDrag(pending.key,'pointer',e);if(this.drag?.mode==='pointer'){e.preventDefault();this.drag.x=e.clientX;this.drag.y=e.clientY;this.drag.lastEvent=performance.now();this.previewDrag();}});
            this.listen(document,'pointerup',e=>{const pending=this.pendingPointer;if(!pending)return;this.pendingPointer=null;if(this.drag?.mode==='pointer'){const r=this.list.getBoundingClientRect();this.finishDrag(e.clientX>=r.left&&e.clientX<=r.right&&e.clientY>=r.top-12&&e.clientY<=r.bottom+12);this.ignoreClickUntil=Date.now()+150;}if(pending.handle.hasPointerCapture(e.pointerId))pending.handle.releasePointerCapture(e.pointerId);});
            this.listen(document,'pointercancel',()=>{this.pendingPointer=null;this.finishDrag(false,false);});
            this.listen(this.dialog,'cancel',e=>{e.preventDefault();this.closeExport();});
            this.listen(this.dialog,'click',e=>{if(e.target===this.dialog){const r=this.dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)this.closeExport();}if(e.target.closest('[data-tw-cancel]'))this.closeExport();if(e.target.closest('[data-tw-download]'))this.download();});
            if(spec.server)records.set(spec.key,{url:location.pathname+location.search,total:Number(table.dataset.twTotal||table.tBodies[0]?.rows.length||0)});
            this.fit();table.dataset.twReady='true';
        }
        listen(target,type,handler){target.addEventListener(type,handler,{signal:this.events.signal});}
        normalize(value){
            if(!value || !Array.isArray(value.order) || !Array.isArray(value.visible)) return structuredClone(this.defaults);
            // Retain saved task columns and place the new execution column next to Next run.
            const index = this.spec.executionColumn;
            if (index != null && !value.order.includes('c' + this.spec.actions)) {
                const shift = key => Number(key.slice(1)) >= index ? 'c' + (Number(key.slice(1)) + 1) : key;
                const order = value.order.map(shift);
                order.splice(Math.max(0, order.indexOf('c' + (index + 1))), 0, 'c' + index);
                value = {order, visible: [...value.visible.map(shift), 'c' + index]};
            }
            const known=this.defaults.order;const order=[...new Set(value.order.filter(k=>known.includes(k)).concat(known))];const visible=known.filter(k=>!this.columns.find(c=>c.key===k).unavailable&&(value.visible.includes(k)||this.columns.find(c=>c.key===k).required));return{order,visible};}
        build(){
            const table=this.table,spec=this.spec,container=table.closest(spec.root||'.op-panel')||table.parentElement.parentElement;
            this.container=container;
            // The table owns its outline. Section headings remain outside that frame.
            container.classList.add('tw-section');
            Array.from(container.children).forEach(node=>{
                if(node.querySelector('h2,h3,h4')&&!node.querySelector('table')&&!node.matches('form'))node.classList.add('tw-section-heading');
            });
            const viewport=table.parentElement;
            const root=document.createElement('section');root.className='tw-workspace';root.id=this.id;root.setAttribute('aria-label',`${table.dataset.twTitle||spec.key.replace(/-/g,' ')} table tools`);
            viewport.before(root);this.root=root;
            root.innerHTML=`<nav class="tw-rail" aria-label="Table tools"><button type="button" class="tw-tool" data-tw-tool="filter" title="Filters" aria-label="Filters" aria-expanded="false">${icons.filter}</button><span class="tw-separator"></span><button type="button" class="tw-tool" data-tw-tool="excel" title="Export Excel (.xlsx)" aria-label="Export Excel (.xlsx)" aria-haspopup="dialog">${icons.excel}</button><button type="button" class="tw-tool" data-tw-tool="pdf" title="Export PDF" aria-label="Export PDF" aria-haspopup="dialog">${icons.pdf}</button><span class="tw-separator"></span><button type="button" class="tw-tool" data-tw-tool="columns" title="Columns" aria-label="Columns" aria-expanded="false">${icons.columns}</button></nav><aside class="tw-pane" hidden aria-label="Table settings"><div class="tw-pane-head"><h2>Columns</h2><button class="tw-close" type="button" data-tw-close aria-label="Close table settings">×</button></div><div data-tw-filter class="tw-pane-body" hidden><div class="tw-filter-fields"></div></div><p class="tw-column-note">Drag to reorder. Save to keep your layout.</p><ol class="tw-column-list" aria-label="Column order"></ol><div class="tw-pane-foot"><p data-tw-status role="status"></p><div class="tw-actions"><button type="button" class="tw-button" data-tw-reset>Reset</button><button type="button" class="tw-button primary" data-tw-save>Save layout</button></div></div></aside><div class="tw-results"><div class="tw-top"></div><div class="tw-bottom"></div></div><span class="tw-live" aria-live="polite"></span>`;
            this.rail=select('.tw-rail',root);this.pane=select('.tw-pane',root);this.list=select('.tw-column-list',root);this.filter=select('[data-tw-filter]',root);this.fields=select('.tw-filter-fields',root);this.live=select('.tw-live',root);
            mountCreateButton(select(spec.create),this.rail);
            const results=select('.tw-results',root),top=select('.tw-top',root),bottom=select('.tw-bottom',root);
            const footer=select(spec.footer,container)||select('[class$="-table-footer"],.enterprise-table-pagination,.pagination',viewport)||select('[class$="-table-footer"],.enterprise-table-pagination,.pagination',container);
            if(footer&&!footer.contains(root))bottom.append(footer);
            (spec.top||[]).forEach(sel=>{const node=select(sel,container)||(spec.externalControls?select(sel):null);if(node&&!root.contains(node)){const home=node.parentElement;top.append(node);if(spec.externalControls&&home.classList.contains('task-workflow-row')&&!home.children.length){home.classList.add('tw-create-tools-vacated');home.closest('.task-workflow-controls')?.classList.add('tw-create-controls');}}});
            (spec.hide||[]).forEach(sel=>{const n=select(sel,container)||select(sel);if(n)n.hidden=true;});
            // Retain native controls and their handlers; the rail changes their location only.
            (spec.filters||[]).forEach(sel=>all(sel,container).forEach(node=>{if(!node.closest('.tw-pane'))this.fields.append(node);}));
            // Move the original controls, keeping their IDs, values and event handlers.
            const quick=document.createElement('div');quick.className='tw-filter-quick';
            const search=select('input[id$="-table-search"]',top);
            if(search){const wrap=search.closest('[class$="-table-search-wrap"]')||search;wrap.classList.add('tw-filter-search');if(!search.hasAttribute('aria-label'))search.setAttribute('aria-label',search.placeholder||'Search records');quick.append(wrap);}
            const meta=select('[id$="-table-meta"],#due-table-count',top),reset=select('button[id^="reset-"]',top);
            if(meta||reset){const summary=document.createElement('div');summary.className='tw-filter-summary';if(meta)summary.append(meta);if(reset)summary.append(reset);quick.append(summary);}
            if(quick.children.length)this.fields.prepend(quick);
            Array.from(top.children).forEach(node=>{node.classList.add('tw-filter-controls');this.fields.append(node);});
            const form=select(spec.form);if(form){this.form=form;this.formHome=document.createComment('table filter home');form.before(this.formHome);this.fields.append(form);}
            if(!this.fields.children.length){this.fields.innerHTML='<p class="tw-filter-note">No additional filters for this table.</p>';}
            results.insertBefore(viewport,bottom);viewport.classList.add('tw-viewport');this.viewport=viewport;table.classList.add('tw-table');
            // Any legacy export control is replaced by confirmed, column-aware exports.
            all('a[data-export-kind],a[data-export-format]',container).forEach(a=>{const group=a.closest('[id$="-export-dropdown"]');if(group)group.hidden=true;});
            this.dialog=document.createElement('dialog');this.dialog.className='tw-export';this.dialog.setAttribute('aria-labelledby',`${this.id}-export-title`);
            this.dialog.innerHTML=`<header><h2 id="${this.id}-export-title">Export</h2><button class="tw-close" type="button" data-tw-cancel aria-label="Close export">×</button></header><div class="tw-export-copy"><p data-tw-count></p><p>Export all matching records with the current visible columns and sort order.</p><p data-tw-error role="alert" hidden></p></div><footer><button class="tw-button" type="button" data-tw-cancel>Cancel</button><button class="tw-button primary" type="button" data-tw-download>Download</button></footer>`;
            document.body.append(this.dialog);
        }
        prepareRows(){
            Array.from(this.table.tBodies).forEach(body=>Array.from(body.rows).forEach(row=>{
                if(row.dataset.twPrepared)return;
                const cells=Array.from(row.cells);
                if(cells.length!==this.columns.length||cells.some(c=>c.colSpan>1)){row.dataset.twSpanned='true';cells.forEach(c=>{if(c.colSpan>1)c.colSpan=this.layout.visible.length;});return;}
                cells.forEach((cell,i)=>cell.dataset.twCell=`c${i}`);row.dataset.twPrepared='true';this.applyRow(row);
            }));
        }
        applyRow(row){
            const cells=Array.from(row.cells);if(cells.length!==this.columns.length||row.dataset.twSpanned)return;
            const byKey=new Map(cells.map(c=>[c.dataset.twCell,c]));const ordered=this.layout.order.map(k=>byKey.get(k)).filter(Boolean);
            ordered.forEach((cell,i)=>{const show=this.layout.visible.includes(cell.dataset.twCell);cell.hidden=!show;if(row.cells[i]!==cell)row.insertBefore(cell,row.cells[i]||null);});
        }
        applyLayout(){
            this.finishDrag(false,false,true);
            this.applyRow(this.table.tHead.rows[0]);Array.from(this.table.tBodies).forEach(b=>Array.from(b.rows).forEach(row=>{if(row.dataset.twSpanned){Array.from(row.cells).forEach(c=>{if(c.colSpan>1)c.colSpan=this.layout.visible.length;});}else this.applyRow(row);}));
            const visible=this.layout.order.filter(k=>this.layout.visible.includes(k)),total=visible.reduce((sum,k)=>sum+this.columns.find(c=>c.key===k).width,0);
            const editorial=document.body.classList.contains('theme-lum')&&!this.spec.key.startsWith('assets-');
            let group=this.table.querySelector(':scope > colgroup');if(!group){group=document.createElement('colgroup');this.table.prepend(group);}
            group.innerHTML=visible.map(k=>`<col data-tw-col="${k}" style="width:${editorial?this.columns.find(c=>c.key===k).width/total*100+'%':this.columns.find(c=>c.key===k).width+'px'}">`).join('');
            if(editorial)visible.forEach(k=>this.headers.find(h=>h.dataset.twCell===k)?.style.setProperty('width',this.columns.find(c=>c.key===k).width/total*100+'%','important'));
            this.table.style.minWidth=(editorial?Math.min(total,1000):total)+'px';
            this.status();
        }
        renderColumns(){this.list.innerHTML=this.layout.order.filter(k=>!this.columns.find(c=>c.key===k).unavailable).map(k=>{const c=this.columns.find(c=>c.key===k);return `<li class="tw-column-row" data-tw-column-row="${k}"><button type="button" class="tw-drag" draggable="false" data-tw-drag="${k}" aria-label="Move ${escape(c.label)}. Press Space to reorder." aria-pressed="false">${icons.grip}</button><label><input type="checkbox" data-tw-visible="${k}" ${this.layout.visible.includes(k)?'checked':''} ${c.required?'disabled':''}><span>${escape(c.label)}</span></label></li>`;}).join('');}
        status(){const dirty=!same(this.layout,this.saved);select('[data-tw-status]',this.root).textContent=dirty?'Unsaved changes':'Saved for future visits';select('[data-tw-save]',this.root).disabled=!dirty;}
        click(e){if(Date.now()<(this.ignoreClickUntil||0)){e.preventDefault();return;}const tool=e.target.closest('[data-tw-tool]');if(tool){const kind=tool.dataset.twTool;if(kind==='excel'||kind==='pdf')this.openExport(kind);else this.openPane(kind);return;}if(e.target.closest('[data-tw-close]'))this.closePane(true);if(e.target.closest('[data-tw-reset]')){this.layout=structuredClone(this.defaults);this.renderColumns();this.applyLayout();}if(e.target.closest('[data-tw-save]')){try{localStorage.setItem(this.storageKey,JSON.stringify(this.layout));this.saved=structuredClone(this.layout);this.status();}catch{select('[data-tw-status]',this.root).textContent='Layout could not be saved in this browser.';}}}
        openPane(kind){if(this.active===kind&&!this.pane.hidden){this.closePane(true);return;}this.finishDrag(false,false);this.active=kind;this.pane.hidden=false;select('.tw-pane-head h2',this.root).textContent=kind==='filter'?'Filters':'Columns';this.filter.hidden=kind!=='filter';this.list.hidden=kind!=='columns';select('.tw-column-note',this.root).hidden=kind!=='columns';select('.tw-pane-foot',this.root).hidden=kind!=='columns';all('[data-tw-tool]',this.rail).forEach(b=>{if(b.hasAttribute('aria-expanded')){b.setAttribute('aria-expanded',String(b.dataset.twTool===kind));b.setAttribute('aria-controls',this.id+'-pane');}});this.pane.id=this.id+'-pane';if(kind==='filter'&&this.spec.form&&!this.fields.contains(this.form)){const form=select(this.spec.form);if(form){this.form=form;this.fields.append(form);}}select('.tw-close',this.pane).focus({preventScroll:true});}
        closePane(focus){if(this.pane.hidden)return;this.finishDrag(false,false);this.pane.hidden=true;const button=select(`[data-tw-tool="${this.active}"]`,this.rail);button?.setAttribute('aria-expanded','false');if(focus)button?.focus({preventScroll:true});}
        fit(){
            if(!this.root.isConnected||!this.root.getClientRects().length)return;
            const pageSurfaces=all('#desktop-main-content .tw-workspace').filter(isPageSurface);
            if(pageSurfaces.at(-1)===this.root&&fitPageHeight(this.root)){
                this.root.dataset.twFill='true';return;
            }
            delete this.root.dataset.twFill;
            const top=this.root.getBoundingClientRect().top;
            let height=this.spec.height||Math.max(340,Math.min(740,window.innerHeight-top-48));
            if(this.spec.server&&!this.spec.key.startsWith('qa-'))height=Math.max(320,Math.min(this.spec.height||540,window.innerHeight-top-48));
            this.root.style.minHeight='';
            if(this.spec.key==='qa-regulation'){
                const rows=Array.from(this.table.tBodies[0]?.rows||[]).filter(r=>!r.dataset.twSpanned).length;
                this.root.style.minHeight='230px';height=Math.max(230,Math.min(350,rows*66+54));
            }
            this.root.style.height=height+'px';
        }
        dragRows(){return all('.tw-column-row:not(.is-drag-source)',this.list);}
        slide(row,before){const rows=this.dragRows();if(row.nextElementSibling===before||(!before&&rows.at(-1)===row))return;const offsets=new Map(rows.map(r=>[r,r.offsetTop]));this.animations.forEach(a=>a.cancel());this.animations.clear();this.list.insertBefore(row,before);if(reducedMotion())return;this.dragRows().forEach(r=>{const dy=offsets.get(r)-r.offsetTop;if(!dy||r.classList.contains('is-dragging'))return;const a=r.animate([{transform:`translateY(${dy}px)`},{transform:'translateY(0)'}],{duration:180,easing:'cubic-bezier(.2,.7,.2,1)'});this.animations.set(r,a);a.onfinish=()=>this.animations.delete(r);});}
        startNative(e){const handle=e.target.closest('[data-tw-drag]');if(!handle)return;this.startDrag(handle.dataset.twDrag,'native',e);e.dataTransfer.effectAllowed='move';e.dataTransfer.setData('text/plain',handle.dataset.twDrag);}
        startDrag(key,mode,e){this.finishDrag(false,false);const row=select(`[data-tw-column-row="${key}"]`,this.list);this.drag={key,mode,x:e?.clientX||0,y:e?.clientY||0,frameTime:performance.now(),lastEvent:performance.now()};row.classList.add('is-dragging');select('[data-tw-drag]',row).setAttribute('aria-pressed','true');this.list.classList.add('is-reordering');if(mode==='native'||mode==='pointer'){const drag=this.drag;this.dragFrame=requestAnimationFrame(()=>{if(this.drag!==drag)return;const placeholder=row.cloneNode(true);placeholder.classList.add('is-drag-placeholder');placeholder.setAttribute('aria-hidden','true');row.style.top=row.offsetTop+'px';row.classList.add('is-drag-source');this.list.insertBefore(placeholder,row);drag.placeholder=placeholder;this.dragFrame=requestAnimationFrame(t=>this.scrollDrag(t));});}else this.live.textContent='Column picked up. Use arrow keys, Space to drop, or Escape to cancel.';}
        trackDrag(e){const drag=this.drag;if(!drag||drag.mode!=='native')return;drag.x=e.clientX;drag.y=e.clientY;drag.lastEvent=performance.now();if(this.list.contains(e.target)){e.preventDefault();if(e.dataTransfer)e.dataTransfer.dropEffect='move';}}
        previewDrag(){const d=this.drag;if(!d)return;const r=this.list.getBoundingClientRect();if(d.x<r.left||d.x>r.right||d.y<r.top-12||d.y>r.bottom+12)return;const scale=r.height/this.list.offsetHeight||1;const row=['native','pointer'].includes(d.mode)?d.placeholder:select(`[data-tw-column-row="${d.key}"]`,this.list);if(!row)return;const before=this.dragRows().find(item=>item!==row&&d.y<r.top+(item.offsetTop-this.list.scrollTop+item.offsetHeight/2)*scale);this.slide(row,before||null);}
        scrollDrag(now){const d=this.drag;if(!d||!['native','pointer'].includes(d.mode))return;const r=this.list.getBoundingClientRect();const dt=Math.min(40,now-d.frameTime||16)/1000;d.frameTime=now;let speed=0;if((d.mode==='pointer'||now-d.lastEvent<1000)&&d.x>=r.left&&d.x<=r.right&&d.y>=r.top-12&&d.y<=r.bottom+12){const edge=Math.min(44,r.height/4);if(d.y<r.top+edge)speed=-360*Math.min(1,(r.top+edge-d.y)/edge);else if(d.y>r.bottom-edge)speed=360*Math.min(1,(d.y-r.bottom+edge)/edge);this.list.scrollTop+=speed*dt;this.previewDrag();}this.list.classList.toggle('is-scroll-up',speed<0&&this.list.scrollTop>0);this.list.classList.toggle('is-scroll-down',speed>0&&this.list.scrollTop<this.list.scrollHeight-this.list.clientHeight);this.dragFrame=requestAnimationFrame(t=>this.scrollDrag(t));}
        finishDrag(commit=false,focus=true,fromLayout=false){const d=this.drag;if(!d)return;this.drag=null;cancelAnimationFrame(this.dragFrame);this.animations.forEach(a=>a.cancel());this.animations.clear();if(commit)this.layout.order=this.dragRows().map(r=>r.dataset.twColumnRow).concat(this.columns.filter(c=>c.unavailable).map(c=>c.key));this.list.classList.remove('is-reordering','is-scroll-up','is-scroll-down');this.renderColumns();if(!fromLayout)this.applyLayout();const handle=select(`[data-tw-drag="${d.key}"]`,this.list);if(focus){handle?.focus({preventScroll:true});handle?.scrollIntoView({block:'nearest',behavior:reducedMotion()?'auto':'smooth'});}this.live.textContent=commit?`Moved to position ${this.layout.order.indexOf(d.key)+1} of ${this.columns.length}.`:'Move canceled.';}
        keyboard(e){const handle=e.target.closest('[data-tw-drag]');if(!handle)return;const key=handle.dataset.twDrag;if(!this.drag&&[' ','Enter'].includes(e.key)){e.preventDefault();this.startDrag(key,'keyboard');return;}if(this.drag?.mode!=='keyboard')return;if(e.key==='Tab'){this.finishDrag(true);return;}if([' ','Enter','Escape'].includes(e.key)){e.preventDefault();e.stopPropagation();this.finishDrag(e.key!=='Escape');return;}if(!['ArrowUp','ArrowDown','Home','End'].includes(e.key))return;e.preventDefault();const rows=this.dragRows(),row=handle.closest('[data-tw-column-row]'),i=rows.indexOf(row);const target=e.key==='Home'?0:e.key==='End'?rows.length-1:Math.max(0,Math.min(rows.length-1,i+(e.key==='ArrowUp'?-1:1)));if(i!==target){this.slide(row,rows.filter(r=>r!==row)[target]||null);handle.focus({preventScroll:true});handle.scrollIntoView({block:'nearest'});this.live.textContent=`Position ${target+1} of ${rows.length}.`;}}
        openExport(kind){
            this.closePane(false);if(this.dialog.open)return;this.exportFocus=document.activeElement;const record=records.get(this.spec.key);const columns=this.layout.order.filter(k=>this.layout.visible.includes(k)&&this.columns.find(c=>c.key===k).export);
            const url=new URL(this.spec.exportPath||`/table-workspace/${this.spec.key}/export`,location.origin);if(record?.url)new URL(record.url,location.origin).searchParams.forEach((v,k)=>url.searchParams.append(k,v));url.searchParams.delete('page');url.searchParams.delete('event_page');url.searchParams.delete('limit');url.searchParams.delete('withoutTotal');url.searchParams.delete('without_total');url.searchParams.set('format',kind==='excel'?'xlsx':'pdf');url.searchParams.set('columns',columns.join(','));
            this.exportState={kind,url:url.pathname+url.search};select('h2',this.dialog).textContent=kind==='excel'?'Export Excel (.xlsx)?':'Export PDF?';const total=record?.total;select('[data-tw-count]',this.dialog).textContent=Number.isFinite(total)?`${total.toLocaleString()} matching record${total===1?'':'s'}`:'Matching records';const error=select('[data-tw-error]',this.dialog);error.hidden=true;const download=select('[data-tw-download]',this.dialog);download.textContent='Download';download.disabled=!record||total===0||total>10000;
            if(download.disabled){error.textContent=!record?'Load the table successfully before exporting.':total>10000?'Narrow the filters to export at most 10,000 records.':'There are no matching records to export.';error.hidden=false;}this.dialog.showModal();select('[data-tw-cancel]',this.dialog).focus();
        }
        closeExport(){this.exportController?.abort();this.exportController=null;this.exportState=null;if(this.dialog.open)this.dialog.close();this.exportFocus?.focus?.({preventScroll:true});}
        async download(){const state=this.exportState;if(!state||this.exportController)return;const controller=new AbortController();this.exportController=controller;const timeout=setTimeout(()=>controller.abort(),90000);const button=select('[data-tw-download]',this.dialog);button.disabled=true;button.textContent='Preparing…';const error=select('[data-tw-error]',this.dialog);error.hidden=true;try{const response=await fetch(state.url,{credentials:'same-origin',headers:{Accept:state.kind==='excel'?'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet':'application/pdf'},signal:controller.signal});if(!response.ok){const data=await response.json().catch(()=>null);throw new Error(data?.message||'Export could not be prepared. Please try again.');}const blob=await response.blob(),sig=new Uint8Array(await blob.slice(0,5).arrayBuffer());if(!(state.kind==='excel'?sig[0]===80&&sig[1]===75:new TextDecoder().decode(sig)==='%PDF-'))throw new Error('The server did not return a valid export. Please sign in again and retry.');if(this.exportState!==state)return;const disposition=response.headers.get('content-disposition')||'';const name=disposition.match(/filename\*?=(?:UTF-8''|["']?)([^"';\n]+)/i)?.[1];const objectUrl=URL.createObjectURL(blob),a=document.createElement('a');a.href=objectUrl;a.download=name?decodeURIComponent(name):`${this.spec.key}.${state.kind==='excel'?'xlsx':'pdf'}`;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(objectUrl),1000);this.closeExport();}catch(e){if(this.exportState===state){error.hidden=false;error.textContent=e.name==='AbortError'?'Export took too long. Please try a smaller list.':e.message;button.disabled=false;button.textContent='Download';}}finally{clearTimeout(timeout);if(this.exportController===controller)this.exportController=null;}}
        destroy(){this.finishDrag(false,false);this.closeExport();this.events.abort();this.observer?.disconnect();this.dialog.remove();instances.delete(this);}
    }
    const compactSelectors = [
        '[data-tw-compact]', '.qa-evidence-detail table', '.qaw-pane table', '.policy-pane table',
        '#facility-view-modal table', '#workgroup-view-modal table', '#workstation-view-modal table',
        '#display-view-modal table', '#hierarchy-modal table', '#investigate-modal table',
        '.widget-detail-modal table', '[data-widget-detail] table', '.widget-modal table',
        '.global-search-results table', '#alert-emails-table', '#alert-emails-grid table',
        '#program-preview table', '#program-assignment table', '#remote-actions-table',
        '.md-detail-table', '.md-records', '.dashboard-investigation-evidence-table',
        '#dashboard-stat-modal-grid table', '#alerts-grid table', '#failed-displays-grid table',
        '#past-issues-grid table', '#due-tasks-grid table', '#latest-performed-grid table',
        '#facility-workgroups-grid table', '#workgroup-workstations-grid table', '#workstation-displays-grid table',
        '#search-displays-grid table', '#search-tasks-grid table', '#search-calibration-grid table',
        '#workstation-attention-list-wrap table', '.qaw-policies-page dialog table'
    ].join(',');
    function compact(table){
        if(table.classList.contains('tw-table')||!table.tHead)return;
        if(!table.dataset.twCompactReady){table.dataset.twCompactReady='true';table.classList.add('tw-compact');
            if(table.parentElement.classList.contains('gridjs-wrapper'))table.parentElement.classList.add('tw-compact-wrap');
            else if(!table.parentElement.classList.contains('tw-compact-wrap')){
                const host=table.parentElement;
                if(host.tagName==='DIV'&&host.children.length===1&&/overflow|border|rounded/.test(host.className))host.classList.add('tw-compact-wrap');
                else{const wrap=document.createElement('div');wrap.className='tw-compact-wrap';table.before(wrap);wrap.append(table);}
            }}
        const grid=table.closest('.gridjs-container');
        if(grid){grid.classList.add('tw-grid');grid.closest('[data-tw-grid-mount]')?.classList.add('tw-grid-mount');}
        const section=table.closest('[data-tw-compact-section],.alert-settings-surface');
        if(section){section.classList.add('tw-section');Array.from(section.children).forEach(node=>{
            if(node.matches('[data-tw-section-heading]')||(node.querySelector('h2,h3,h4')&&!node.querySelector('table')))node.classList.add('tw-section-heading');
        });}
        if(table.dataset.twEditable==='true'||table.querySelector('input,select,textarea')||table.closest('[data-tw-no-search],.gridjs,.gridjs-container,.gridjs-wrapper'))return;
        const existingSearch=table.closest('[role="dialog"],.op-panel')?.querySelector('input[type="search"],input[placeholder*="Search"]');
        if(existingSearch&&!existingSearch.closest('.tw-compact-tools'))return;
        const rows=Array.from(table.tBodies[0]?.rows||[]);if(rows.length<7||table.dataset.twSearchReady)return;
        table.dataset.twSearchReady='true';const tools=document.createElement('div');tools.className='tw-compact-tools';tools.innerHTML=`<span>${rows.length} records on this page</span><input type="search" aria-label="Search this page" placeholder="Search this page…">`;table.parentElement.before(tools);
        select('input',tools).addEventListener('input',e=>{const term=e.target.value.trim().toLocaleLowerCase();let count=0;const current=Array.from(table.tBodies[0]?.rows||[]);current.forEach(row=>{const match=row.textContent.toLocaleLowerCase().includes(term);row.dataset.twSearchHidden=String(!match);if(match)count++;});select('span',tools).textContent=`${count} of ${current.length} on this page`;});
    }
    const headingContent = new WeakMap();
    function pageHeadings(){
        all('#desktop-main-content .page-heading').forEach(header=>{
            if(header.closest('dialog,[role="dialog"]'))return;
            const owner=header.closest('.operations-heading-row')||header;
            header.classList.add('ws-page-heading');owner.classList.add('ws-page-header');
            const hasActions=all('button,a,input:not([type="hidden"]),select',owner).some(node=>{
                for(let part=node;part&&part!==owner;part=part.parentElement){
                    if(part.hidden||part.hasAttribute('x-cloak')||getComputedStyle(part).display==='none')return false;
                }
                return true;
            });
            owner.classList.toggle('ws-header-empty',!hasActions);
            const previous=headingContent.get(owner);if(previous)previous.classList.remove('ws-first-content');
            let first=owner.nextElementSibling;
            while(first&&(first.matches('style,script,link')||first.hidden))first=first.nextElementSibling;
            if(first){first.classList.toggle('ws-first-content',!hasActions);headingContent.set(owner,first);}
        });
    }
    function scan(){
        scanFrame=0;
        instances.forEach(instance=>{if(!instance.root.isConnected)instance.destroy();});
        specs.forEach(spec=>all(spec.table).forEach(table=>{
            if(!table.dataset.twReady&&table.tHead?.rows.length){const instance=new Workspace(table,spec);if(instance.root)instances.add(instance);}
        }));
        all(compactSelectors).forEach(compact);gridCreateActions();pageHeadings();
        instances.forEach(instance=>instance.fit());
        const history=select('#history-table-workspace .history-workspace');
        if(history)fitPageHeight(history,300);
        if(!history&&!all('#desktop-main-content .tw-workspace').some(isPageSurface)){
            const surface=all('#desktop-main-content .tw-create-grid,#desktop-main-content .tw-grid')
                .filter(node=>isPageSurface(node)&&!node.closest('.dashboard-page,.my-dashboard')&&!(node.matches('.tw-grid')&&node.closest('.tw-create-grid'))).at(-1);
            if(surface&&fitPageHeight(surface))surface.dataset.wsFill='true';
        }
        if(sizeObserver){
            for(const node of sizeTargets)if(!node.isConnected){sizeObserver.unobserve(node);sizeTargets.delete(node);}
            all('#desktop-scroll-area,#desktop-main-content .tw-workspace,#history-table-workspace .history-workspace,#desktop-main-content .tw-grid,#desktop-main-content .tw-create-grid').forEach(node=>{
                if(!sizeTargets.has(node)){sizeTargets.add(node);sizeObserver.observe(node);}
            });
        }
    }
    function scheduleScan(){if(!scanFrame)scanFrame=requestAnimationFrame(scan);}
    window.TableWorkspace={record(key,url,payload){records.set(key,{url,total:Number.isFinite(Number(payload?.total))?Number(payload.total):undefined});},refresh:scheduleScan,fitHeight:fitPageHeight};
    function init(){if(window.ResizeObserver)sizeObserver=new ResizeObserver(scheduleScan);scan();new MutationObserver(scheduleScan).observe(document.body,{childList:true,subtree:true});}
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
