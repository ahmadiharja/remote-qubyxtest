    const historyColumnDefinitions = [
        { key:'name', width:190, label:@json(__('Task')), sort:'name', required:true },
        { key:'pattern', width:108, label:@json(__('Pattern')), sort:'pattern' },
        { key:'scope', width:216, label:@json(__('Display')), sort:'display_name' },
        { key:'time', width:155, label:@json(__('Performed')), sort:'time' },
        { key:'result', width:102, label:@json(__('Result')), sort:'result' },
        { key:'workstation', width:175, label:@json(__('Workstation')) },
        { key:'workgroup', width:170, label:@json(__('Workgroup')) },
        @if(\App\Services\Operations\ScopeAccess::fromRequest(request())->isSuper())
        { key:'facility', width:190, label:@json(__('Facility')) },
        @endif
    ];
    const historyColumnsStorageKey = @json('perfectlum.history.columns.v1.'.(int)session('id'));
    function defaultHistoryColumns() {
        return { order:historyColumnDefinitions.map(c=>c.key), visible:['name','pattern','scope','time','result'] };
    }
    function normalizeHistoryColumns(value) {
        const defaults=defaultHistoryColumns(), known=new Set(defaults.order);
        if (!value || !Array.isArray(value.order) || !Array.isArray(value.visible)) return defaults;
        const order=[...new Set(value.order.filter(key=>known.has(key)))];
        defaults.order.forEach(key=>{if(!order.includes(key))order.push(key);});
        const visible=[...new Set(value.visible.filter(key=>known.has(key)))];
        if(!visible.includes('name'))visible.unshift('name');
        return {order,visible};
    }
    function readSavedHistoryColumns() {
        try { return normalizeHistoryColumns(JSON.parse(localStorage.getItem(historyColumnsStorageKey))); }
        catch (_) { return defaultHistoryColumns(); }
    }
    let historyColumns = readSavedHistoryColumns();
    let historySavedColumns = JSON.stringify(historyColumns);
    let historyColumnDrag = null;
    let historyColumnFrame = 0;
    const historyColumnAnimations = new Map();
    let historyExportState = null;
    let historyExportController = null;
    function visibleHistoryColumns() {
        return historyColumns.order.filter(key=>historyColumns.visible.includes(key)).map(key=>historyColumnDefinitions.find(c=>c.key===key));
    }
    function historyTableColumns() {
        // This column is pinned to the screen, never persisted or exported as data.
        return [...visibleHistoryColumns(), {key: 'actions', label: @json(__('Report')), width: 174}];
    }
    function renderHistoryTableHead() {
        const head=document.getElementById('history-table-head');
        if(!head)return;
        const columns = historyTableColumns();
        document.getElementById('history-table-columns').innerHTML = columns.map(column => `<col style="width:${column.width}px">`).join('');
        const table = head.closest('table');
        table.style.width = '100%';
        table.style.minWidth = `${columns.reduce((total,column) => total + column.width,0)}px`;
        head.innerHTML=columns.map(c=>`<th scope="col" data-history-column="${c.key}">${c.sort?`<button type="button" data-history-sort="${c.sort}" class="history-sort-btn"><span>${Perfectlum.escapeHtml(c.label)}</span><span class="history-sort-indicator" data-history-sort-indicator="${c.sort}"></span></button>`:Perfectlum.escapeHtml(c.label)}</th>`).join('');
        updateHistorySortIndicatorsV2();
    }
    function renderHistoryColumnPanel(focusKey=null) {
        const host=document.getElementById('history-column-list');
        if(!host)return;
        const scrollTop = host.scrollTop;
        host.innerHTML=historyColumns.order.map(key=>{
            const c=historyColumnDefinitions.find(c=>c.key===key), label=Perfectlum.escapeHtml(c.label);
            return `<li class="history-column-row" data-column-row="${key}">
                <button type="button" class="history-column-drag" draggable="true" data-column-drag="${key}" aria-label="Drag ${label} to reorder" aria-describedby="history-column-drag-help" aria-pressed="false" title="Drag to reorder"><svg viewBox="0 0 20 24" fill="currentColor" aria-hidden="true"><circle cx="7" cy="6" r="1.4"/><circle cx="13" cy="6" r="1.4"/><circle cx="7" cy="12" r="1.4"/><circle cx="13" cy="12" r="1.4"/><circle cx="7" cy="18" r="1.4"/><circle cx="13" cy="18" r="1.4"/></svg></button>
                <label><input type="checkbox" data-column-toggle="${key}" ${historyColumns.visible.includes(key)?'checked':''} ${c.required?'disabled':''}>${label}</label>
            </li>`;
        }).join('');
        host.scrollTop = scrollTop;
        document.getElementById('history-columns-save').disabled=JSON.stringify(historyColumns)===historySavedColumns;
        document.getElementById('history-columns-status').textContent=JSON.stringify(historyColumns)===historySavedColumns?'No unsaved changes':'Unsaved changes';
        if(focusKey)host.querySelector(`[data-column-toggle="${focusKey}"]:not(:disabled)`)?.focus({preventScroll:true});
    }
    function applyHistoryColumns(focusKey=null) {
        renderHistoryTableHead();renderHistoriesRows();renderHistoryColumnPanel(focusKey);
    }
    function historyColumnReducedMotion() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }
    function historyColumnRows() {
        return Array.from(document.querySelectorAll('#history-column-list [data-column-row]:not(.is-drag-source)'));
    }
    function announceHistoryColumn(message) {
        const announcement = document.getElementById('history-column-announcement');
        if (announcement) announcement.textContent = message;
    }
    function slideHistoryColumn(row, before) {
        if (!row || row === before || row.nextElementSibling === before) return;
        const list = row.parentElement;
        const rows = historyColumnRows();
        const positions = new Map(rows.map(item => [item, item.getBoundingClientRect().top]));
        historyColumnAnimations.forEach(animation => animation.cancel());
        historyColumnAnimations.clear();
        list.insertBefore(row, before);
        if (historyColumnReducedMotion()) return;
        const scale = list.getBoundingClientRect().height / list.offsetHeight || 1;
        rows.forEach(item => {
            if (item === row) return;
            const delta = (positions.get(item) - item.getBoundingClientRect().top) / scale;
            if (Math.abs(delta) < 1) return;
            const animation = item.animate([
                {transform:`translateY(${delta}px)`}, {transform:'translateY(0)'}
            ], {duration:180, easing:'cubic-bezier(.2,.8,.2,1)'});
            historyColumnAnimations.set(item, animation);
            animation.onfinish = () => {
                if (historyColumnAnimations.get(item) === animation) historyColumnAnimations.delete(item);
            };
        });
    }
    function previewHistoryColumnAtPointer() {
        const drag = historyColumnDrag;
        const list = document.getElementById('history-column-list');
        if (!drag || !list) return;
        const rect = list.getBoundingClientRect();
        if (drag.x < rect.left || drag.x > rect.right || drag.y < rect.top - 12 || drag.y > rect.bottom + 12) return;
        const scale = rect.height / list.offsetHeight || 1;
        const row = drag.mode === 'native' ? drag.placeholder : list.querySelector(`[data-column-row="${drag.key}"]`);
        if (!row) return;
        const before = historyColumnRows().find(item => item !== row && drag.y <
            rect.top + (item.offsetTop - list.scrollTop + item.offsetHeight / 2) * scale);
        slideHistoryColumn(row, before || null);
    }
    function scrollHistoryColumnDrag(now) {
        const drag = historyColumnDrag;
        const list = document.getElementById('history-column-list');
        if (!drag || drag.mode !== 'native' || !list) return;
        const rect = list.getBoundingClientRect();
        const elapsed = Math.min(40, now - drag.frameTime || 16) / 1000;
        drag.frameTime = now;
        let speed = 0;
        if (now - drag.lastEvent < 1000 && drag.x >= rect.left && drag.x <= rect.right &&
            drag.y >= rect.top - 12 && drag.y <= rect.bottom + 12) {
            const edge = Math.min(44, rect.height / 4);
            if (drag.y < rect.top + edge) speed = -360 * Math.min(1, (rect.top + edge - drag.y) / edge);
            else if (drag.y > rect.bottom - edge) speed = 360 * Math.min(1, (drag.y - rect.bottom + edge) / edge);
            list.scrollTop += speed * elapsed;
            previewHistoryColumnAtPointer();
        }
        list.classList.toggle('is-scroll-up', speed < 0 && list.scrollTop > 0);
        list.classList.toggle('is-scroll-down', speed > 0 && list.scrollTop < list.scrollHeight - list.clientHeight);
        historyColumnFrame = requestAnimationFrame(scrollHistoryColumnDrag);
    }
    function startHistoryColumnDrag(key, mode, event = null) {
        finishHistoryColumnDrag(false, false);
        const list = document.getElementById('history-column-list');
        const row = list?.querySelector(`[data-column-row="${key}"]`);
        if (!row) return;
        historyColumnDrag = {key, mode, x:event?.clientX || 0, y:event?.clientY || 0,
            frameTime:performance.now(), lastEvent:performance.now()};
        row.classList.add('is-dragging');
        row.querySelector('[data-column-drag]')?.setAttribute('aria-pressed', 'true');
        list.classList.add('is-reordering');
        if (mode === 'native') {
            const drag = historyColumnDrag;
            historyColumnFrame = requestAnimationFrame(() => {
                if (historyColumnDrag !== drag) return;
                // Keep the native drag source attached; move a placeholder instead.
                const placeholder = row.cloneNode(true);
                placeholder.classList.add('is-drag-placeholder');
                placeholder.setAttribute('aria-hidden', 'true');
                row.style.top = `${row.offsetTop}px`;
                row.classList.add('is-drag-source');
                list.insertBefore(placeholder, row);
                drag.placeholder = placeholder;
                historyColumnFrame = requestAnimationFrame(scrollHistoryColumnDrag);
            });
        } else announceHistoryColumn('Column picked up. Use the arrow keys to move, Space to drop, or Escape to cancel.');
    }
    function finishHistoryColumnDrag(commit = false, restoreFocus = true) {
        const drag = historyColumnDrag;
        if (!drag) return;
        historyColumnDrag = null;
        cancelAnimationFrame(historyColumnFrame);
        historyColumnFrame = 0;
        historyColumnAnimations.forEach(animation => animation.cancel());
        historyColumnAnimations.clear();
        const list = document.getElementById('history-column-list');
        if (!list) return;
        list.classList.remove('is-reordering', 'is-scroll-up', 'is-scroll-down');
        if (commit) historyColumns.order = historyColumnRows().map(row => row.dataset.columnRow);
        applyHistoryColumns();
        const handle = list.querySelector(`[data-column-drag="${drag.key}"]`);
        if (restoreFocus) {
            handle?.focus({preventScroll:true});
            handle?.scrollIntoView({block:'nearest', behavior:historyColumnReducedMotion() ? 'auto' : 'smooth'});
        }
        const label = historyColumnDefinitions.find(column => column.key === drag.key)?.label || 'Column';
        announceHistoryColumn(commit ? `${label} moved to position ${historyColumns.order.indexOf(drag.key) + 1} of ${historyColumns.order.length}.` : 'Move canceled.');
    }
    function trackHistoryColumnDrag(event) {
        const drag = historyColumnDrag;
        if (!drag || drag.mode !== 'native') return;
        drag.x = event.clientX; drag.y = event.clientY; drag.lastEvent = performance.now();
        if (event.target.closest?.('#history-column-list')) {
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
        }
    }
    function cancelHistoryColumnDrag() {
        finishHistoryColumnDrag(false, false);
    }
    function historyColumnKeyboard(event) {
        const handle = event.target.closest('[data-column-drag]');
        if (!handle) return;
        const key = handle.dataset.columnDrag;
        if (!historyColumnDrag && (event.key === ' ' || event.key === 'Enter')) {
            event.preventDefault(); startHistoryColumnDrag(key, 'keyboard'); return;
        }
        if (historyColumnDrag?.mode !== 'keyboard' || historyColumnDrag.key !== key) return;
        if (event.key === 'Tab') { finishHistoryColumnDrag(true); return; }
        if ([' ', 'Enter', 'Escape'].includes(event.key)) {
            event.preventDefault(); event.stopPropagation();
            finishHistoryColumnDrag(event.key !== 'Escape'); return;
        }
        if (!['ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault(); event.stopPropagation();
        const rows = historyColumnRows(), row = handle.closest('[data-column-row]');
        const index = rows.indexOf(row);
        const target = event.key === 'Home' ? 0 : event.key === 'End' ? rows.length - 1 :
            Math.max(0, Math.min(rows.length - 1, index + (event.key === 'ArrowUp' ? -1 : 1)));
        if (index !== target) {
            const remaining = rows.filter(item => item !== row);
            slideHistoryColumn(row, remaining[target] || null);
            handle.focus({preventScroll:true});
            handle.scrollIntoView({block:'nearest', behavior:historyColumnReducedMotion() ? 'auto' : 'smooth'});
            announceHistoryColumn(`Position ${target + 1} of ${rows.length}.`);
        }
    }
    function closeHistoryToolsOutside(event) {
        if (event.target.closest?.('.history-inline-panel, .history-tool-bar') || historyColumnDrag?.mode === 'native') return;
        historyFilterState.focusReturn = null;
        closeHistoryFilter();
        closeHistoryColumns(false);
    }
    function cleanupHistoryTableTools() {
        finishHistoryColumnDrag(false, false);
        window.removeEventListener('resize', fitHistoryWorkspace);
        document.removeEventListener('click', closeHistoryToolsOutside);
        document.removeEventListener('click', exportCurrentHistorySelection, true);
        document.removeEventListener('dragover', trackHistoryColumnDrag);
        document.removeEventListener('drop', cancelHistoryColumnDrag);
        document.removeEventListener('dragend', cancelHistoryColumnDrag);
    }
    function closeHistoryColumns(returnFocus=true) {
        const panel=document.getElementById('history-columns-panel');
        if(!panel || panel.hidden)return;
        finishHistoryColumnDrag(false, false);
        panel.hidden=true;document.getElementById('history-columns-open')?.setAttribute('aria-expanded','false');
        if(returnFocus)document.getElementById('history-columns-open')?.focus();
    }
    function historyExportError(message) {
        const error=document.getElementById('history-export-error');error.hidden=false;error.textContent=message;
    }
    function exportCurrentHistorySelection(event) {
        // The sidebar shortcuts must keep the same search, scope and column order.
        const link = event.target.closest?.('#desktop-sidebar-shell a[href]');
        if (!link || event.button !== 0 || event.defaultPrevented || event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
        const url = new URL(link.href);
        const kind = url.searchParams.get('export');
        if (url.origin !== location.origin || url.pathname !== location.pathname || !['pdf','excel'].includes(kind)) return;
        event.preventDefault();
        openHistoryExport(kind);
    }
    function showHistoryExportScope() {
        const {locations, displays} = historyFilterState.applied;
        const labels = locations.map(historyFilterLabel).concat(displays.map(historyDisplayLabel));
        if (historiesTableState.search) labels.push(`Search “${historiesTableState.search}”`);
        document.getElementById('history-export-scope').textContent =
            labels.length ? labels.join(' · ') : @json(__('All accessible displays'));
    }
    async function openHistoryExport(kind) {
        const modal=document.getElementById('history-export-confirm');
        if(!modal || modal.open)return;
        historyFilterState.focusReturn = null;
        closeHistoryFilter(); closeHistoryColumns(false);
        // Commit a pending search before freezing the filters for this download.
        const pendingSearch = Boolean(historiesTableState.searchTimer);
        clearTimeout(historiesTableState.searchTimer);historiesTableState.searchTimer=null;
        const search=document.getElementById('history-table-search')?.value.trim()||'';
        if(pendingSearch || search!==historiesTableState.search){historiesTableState.search=search;historiesTableState.page=1;loadHistoriesTable();}
        historyExportState={kind,url:null,returnFocus:document.activeElement};
        const title = kind === 'excel' ? 'Export results to Excel' : 'PDF results report';
        showHistoryExportScope();
        if (!historyFilterState.options && (historyFilterState.applied.locations.length || historyFilterState.applied.displays.length)) {
            loadHistoryFilterOptions().then(showHistoryExportScope).catch(() => {});
        }
        document.getElementById('history-export-title').textContent=title;
        document.getElementById('history-export-error').hidden=true;
        document.getElementById('history-export-count').textContent='Checking matching records…';
        const button=document.getElementById('history-export-download');button.textContent='Download';button.disabled=true;
        modal.showModal();document.getElementById('history-export-cancel').focus();
        const state=historyExportState;
        try {
            const started = Date.now();
            while (historiesTableState.fetching || historiesTableState.loading || historiesTableState.pendingRefresh) {
                if (historyExportState !== state || !modal.open) return;
                if (Date.now() - started > 15000) throw new Error('The table is still loading. Please try again when it has finished.');
                await new Promise(resolve => setTimeout(resolve,80));
            }
            if (historyExportState !== state || !modal.open) return;
            if (historiesTableState.errorMessage || !historiesTableState.loadedUrl) throw new Error('Load the history table successfully before exporting.');
            state.url = buildHistoryExportUrl(kind);
            const countUrl = new URL(state.url,window.location.origin);
            countUrl.pathname = @json(parse_url(url('api/histories'), PHP_URL_PATH));
            countUrl.searchParams.delete('export_type');
            countUrl.searchParams.delete('history_columns');
            countUrl.searchParams.set('limit','1');
            const data=await Perfectlum.request(countUrl.pathname+countUrl.search);
            if(historyExportState!==state || !modal.open)return;
            const total=Number(data.total||0);
            document.getElementById('history-export-count').textContent=`${total.toLocaleString()} matching record${total===1?'':'s'}`;
            if(total>10000)historyExportError('Narrow the filters to export at most 10,000 records.');
            else if(total===0)historyExportError('There are no matching records to export.');
            else button.disabled=false;
        }catch(error){if(historyExportState===state)historyExportError(error.message||'Could not check the export. Please try again.');}
    }
    function closeHistoryExport() {
        historyExportController?.abort();historyExportController=null;
        const modal=document.getElementById('history-export-confirm'), focus=historyExportState?.returnFocus;
        historyExportState=null;if(modal?.open)modal.close();focus?.focus?.();
    }
    async function downloadHistoryExport() {
        const state=historyExportState;if(!state || historyExportController)return;
        const controller=new AbortController();historyExportController=controller;
        const timeout=setTimeout(()=>controller.abort(),90000);
        const button=document.getElementById('history-export-download');button.disabled=true;button.textContent='Preparing…';
        document.getElementById('history-export-error').hidden=true;
        try {
            const response=await fetch(state.url,{credentials:'same-origin',headers:{Accept:state.kind==='excel'?'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet':'application/pdf'},signal:controller.signal});
            if(!response.ok){let message='Export could not be prepared. Please try again.';const data=await response.json().catch(()=>null);if(typeof data?.message==='string')message=data.message;throw new Error(message);}
            const blob=await response.blob();const signature=new Uint8Array(await blob.slice(0,5).arrayBuffer());
            const valid=state.kind==='excel'?signature[0]===80&&signature[1]===75:new TextDecoder().decode(signature)==='%PDF-';
            if(!valid)throw new Error('The export returned an unexpected response. Reload the page and sign in again if needed.');
            if(historyExportState!==state)return;
            const disposition=response.headers.get('Content-Disposition')||'';
            let filename=(disposition.match(/filename="?([^";]+)"?/i)||[])[1]||`history-reports.${state.kind==='excel'?'xlsx':'pdf'}`;
            filename=filename.replace(/[\\/\r\n]/g,'_');
            const url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download=filename;document.body.appendChild(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),30000);
            historyExportController=null;closeHistoryExport();
        }catch(error){if(historyExportState===state){historyExportError(error.name==='AbortError'?'Export timed out. Please try again or narrow the filters.':error.message);button.disabled=false;button.textContent='Try again';}}
        finally{clearTimeout(timeout);if(historyExportController===controller)historyExportController=null;}
    }
    function initHistoryTableTools() {
        renderHistoryTableHead();renderHistoryColumnPanel();
        requestAnimationFrame(fitHistoryWorkspace);
        window.addEventListener('resize',fitHistoryWorkspace);
        document.addEventListener('click', closeHistoryToolsOutside);
        document.addEventListener('click', exportCurrentHistorySelection, true);
        document.addEventListener('dragover', trackHistoryColumnDrag);
        document.addEventListener('drop', cancelHistoryColumnDrag);
        document.addEventListener('dragend', cancelHistoryColumnDrag);
        document.getElementById('history-columns-open').addEventListener('click',()=>{
            const panel=document.getElementById('history-columns-panel');
            if(!panel.hidden){closeHistoryColumns();return;}
            closeHistoryFilter();panel.hidden=false;document.getElementById('history-columns-open').setAttribute('aria-expanded','true');panel.querySelector('button').focus();
        });
        document.getElementById('history-columns-close').addEventListener('click',()=>closeHistoryColumns());
        document.getElementById('history-columns-panel').addEventListener('keydown',event=>{if(event.key==='Escape'){event.stopPropagation();closeHistoryColumns();}});
        const list=document.getElementById('history-column-list');
        list.addEventListener('change', event => {
            const key = event.target.dataset.columnToggle, checked = event.target.checked;
            if (!key || key === 'name') return;
            finishHistoryColumnDrag(false, false);
            historyColumns.visible = checked ? [...new Set([...historyColumns.visible, key])] : historyColumns.visible.filter(column => column !== key);
            applyHistoryColumns(key);
        });
        list.addEventListener('keydown', historyColumnKeyboard);
        list.addEventListener('dragstart', event => {
            const handle = event.target.closest('[data-column-drag]');
            if (!handle) { event.preventDefault(); return; }
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', handle.dataset.columnDrag);
            event.dataTransfer.setDragImage(handle.closest('[data-column-row]'), 20, 20);
            startHistoryColumnDrag(handle.dataset.columnDrag, 'native', event);
        });
        list.addEventListener('drop', event => {
            if (historyColumnDrag?.mode !== 'native') return;
            event.preventDefault(); event.stopPropagation();
            historyColumnDrag.x = event.clientX; historyColumnDrag.y = event.clientY;
            previewHistoryColumnAtPointer(); finishHistoryColumnDrag(true);
        });
        document.getElementById('history-columns-reset').addEventListener('click',()=>{finishHistoryColumnDrag(false,false);historyColumns=defaultHistoryColumns();applyHistoryColumns();});
        document.getElementById('history-columns-save').addEventListener('click',()=>{
            finishHistoryColumnDrag(true, false);
            try{localStorage.setItem(historyColumnsStorageKey,JSON.stringify(historyColumns));historySavedColumns=JSON.stringify(historyColumns);renderHistoryColumnPanel();document.getElementById('history-columns-status').textContent='Saved for future visits';}
            catch(_){document.getElementById('history-columns-status').textContent='Could not save. Browser storage is unavailable.';}
        });
        document.querySelectorAll('[data-history-export]').forEach(button=>button.addEventListener('click',()=>openHistoryExport(button.dataset.historyExport)));
        const modal=document.getElementById('history-export-confirm');
        document.querySelectorAll('[data-history-export-close]').forEach(button=>button.addEventListener('click',closeHistoryExport));
        modal.addEventListener('cancel',event=>{event.preventDefault();closeHistoryExport();});
        document.getElementById('history-export-download').addEventListener('click',downloadHistoryExport);
        document.getElementById('history-export-refine').addEventListener('click', event => {
            event.stopPropagation();
            closeHistoryExport();
            document.getElementById('history-filter-open').focus();
            openHistoryFilter();
        });
    }
    function fitHistoryWorkspace() {
        const workspace=document.querySelector('#history-table-workspace .history-workspace');
        if(!workspace || window.innerWidth<700)return;
        if(window.TableWorkspace?.fitHeight(workspace,300))return;
        const rect=workspace.getBoundingClientRect(),scale=rect.height/workspace.offsetHeight||1;
        const footer=document.querySelector('[aria-label="Application information"]');
        const bottom=footer?.getBoundingClientRect().top||window.innerHeight-20;
        workspace.style.height=`${Math.max(340,(bottom-rect.top-18)/scale)}px`;
    }
