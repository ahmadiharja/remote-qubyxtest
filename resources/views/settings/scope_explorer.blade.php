@include('common.navigations.header')

<style>
    .scope-explorer { --scope-line:#dce7f0; --scope-ink:#172b40; --scope-muted:#71869a; display:flex; flex-direction:column; height:100%; min-height:0; background:#fff; color:var(--scope-ink); }
    .scope-toolbar { min-height:62px; flex:none; display:flex; align-items:center; gap:14px; padding:10px 24px; border-bottom:1px solid var(--scope-line); }
    .scope-title { display:flex; align-items:center; gap:12px; min-width:0; }
    .scope-title-icon { display:grid; place-items:center; width:34px; height:34px; flex:none; border-radius:9px; background:#eaf5fd; color:#1189c9; }
    .scope-title-icon svg { width:18px; height:18px; }
    .scope-title h1 { margin:0; font-size: var(--type-section); font-weight: var(--type-weight-strong); line-height:1.1; letter-spacing:-.025em; white-space:nowrap; }
    .scope-facility-name { margin:3px 0 0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:var(--scope-muted); font-size: var(--type-caption); }
    .scope-controls { display:flex; align-items:center; gap:9px; margin-left:auto; min-width:0; }
    .scope-facility-select, .scope-search input { height:36px; border:1px solid #d4e1eb; border-radius:8px; background:#fff; color:#254056; font:inherit; font-size: var(--type-small); outline:0; }
    .scope-facility-select { width:min(250px,24vw); padding:0 10px; }
    .scope-search { position:relative; display:block; width:min(280px,28vw); }
    .scope-search input { width:100%; padding:0 11px 0 34px; box-sizing:border-box; }
    .scope-search svg { position:absolute; width:15px; height:15px; left:11px; top:10px; color:#8ba0b1; pointer-events:none; }
    .scope-facility-select:focus-visible, .scope-search input:focus-visible, .scope-btn:focus-visible, .scope-row:focus-visible, .scope-expander:focus-visible, .scope-move-button:focus-visible { outline:2px solid #1596d3; outline-offset:2px; }
    .scope-btn { display:inline-flex; align-items:center; justify-content:center; gap:7px; height:36px; flex:none; padding:0 11px; border:1px solid #d4e1eb; border-radius:8px; background:#fff; color:#526b80; font-size: var(--type-caption); font-weight: var(--type-weight-medium); cursor:pointer; }
    .scope-btn:hover { background:#eff8fe; color:#087dbb; }
    .scope-btn svg { width:16px; height:16px; }
    .scope-btn[aria-pressed="true"] { background:#e8f5fd; border-color:#a5d8f4; color:#087dbb; }
    .scope-workspace { display:grid; grid-template-columns:minmax(0,1fr); flex:1; min-height:0; position:relative; }
    .scope-workspace.with-detail { grid-template-columns:minmax(0,1fr) minmax(260px,310px); }
    .scope-tree-pane { min-height:0; overflow:auto; overscroll-behavior:contain; padding:16px 24px 40px; }
    .scope-tree-heading { display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; margin-bottom:11px; padding:0 4px 10px; border-bottom:1px solid #eaf0f5; }
    .scope-tree-heading strong { color:#536d81; font-size: var(--type-caption); font-weight: var(--type-weight-medium); }
    .scope-tree-hint { margin:0; color:#8a9cac; font-size: var(--type-caption); }
    .scope-tree { width:100%; }
    .scope-branch, .scope-leaf { position:relative; }
    .scope-children-shell { display:grid; grid-template-rows:0fr; opacity:0; transition:grid-template-rows 200ms cubic-bezier(.2,.65,.3,1),opacity 160ms ease; }
    .scope-children-shell.is-open { grid-template-rows:1fr; opacity:1; }
    .scope-children { --scope-indent:19px; min-height:0; overflow:hidden; margin-left:17px; padding-left:var(--scope-indent); border-left:1px solid #e5ebf0; }
    .scope-children > .scope-branch::before, .scope-children > .scope-leaf::before { content:""; position:absolute; top:20px; left:calc(-1 * var(--scope-indent)); width:var(--scope-indent); border-top:1px solid #e5ebf0; }
    .scope-children > :last-child::after { content:""; position:absolute; left:calc(-1 * var(--scope-indent) - 1px); top:21px; bottom:0; width:2px; background:#fff; }
    .scope-row { position:relative; z-index:1; display:flex; align-items:center; gap:8px; width:fit-content; max-width:100%; min-height:40px; box-sizing:border-box; padding:5px 10px 5px 4px; border:1px solid transparent; border-radius:7px; background:transparent; color:#294258; text-align:left; cursor:pointer; transition:background-color 140ms ease,border-color 140ms ease,color 140ms ease; }
    .scope-row:hover { background:#f5f8fa; }
    .scope-row.active { border-color:#d6e8f1; background:#edf6fb; color:#075985; }
    .scope-row[data-scope-type="facility"] { margin-bottom:4px; }
    .scope-row.scope-drop-target { border-color:#1d9bd1; background:#e4f4fc; box-shadow:inset 0 0 0 1px #1d9bd1; }
    .scope-row.scope-dragging { opacity:.45; }
    .scope-row[draggable="true"] { cursor:grab; }
    .scope-expander { display:grid; place-items:center; width:24px; height:28px; flex:none; border:0; border-radius:6px; background:transparent; color:#7890a3; cursor:pointer; transition:background-color 140ms ease,color 140ms ease; }
    .scope-expander:hover { background:#e4eff5; color:#075985; }
    .scope-expander svg { width:14px; height:14px; transition:transform 200ms cubic-bezier(.2,.65,.3,1); }
    .scope-expander[aria-expanded="true"] svg { transform:rotate(90deg); }
    .scope-expander[aria-busy="true"] svg { animation:scope-load-pulse 700ms ease-in-out infinite alternate; }
    .scope-expander-spacer { width:24px; flex:none; }
    .scope-icon-wrap { display:grid; place-items:center; width:20px; height:20px; flex:none; color:#6b8599; }
    .scope-type-icon { width:17px; height:17px; stroke-width:1.6; }
    .scope-row[data-scope-type="facility"] .scope-icon-wrap { color:#087dbb; }
    .scope-row[data-scope-type="display"] .scope-icon-wrap { color:#8193a1; }
    .scope-row-name { flex:0 1 auto; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size: var(--type-small); font-weight: var(--type-weight-medium); }
    .scope-row[data-scope-type="facility"] .scope-row-name { font-weight: var(--type-weight-strong); }
    .scope-row[data-scope-type="workgroup"] .scope-row-name { font-weight: var(--type-weight-strong); }
    .scope-row[data-scope-type="display"] .scope-row-name { color:#60778a; font-weight: var(--type-weight-regular); }
    .scope-row-meta { flex:none; margin-left:4px; color:#8799a8; font-size: var(--type-caption); font-weight: var(--type-weight-regular); font-variant-numeric:tabular-nums; white-space:nowrap; }
    .scope-row-actions { display:flex; align-items:center; flex:none; gap:4px; margin-left:8px; opacity:0; visibility:hidden; transition:opacity 140ms ease; }
    .scope-row:hover .scope-row-actions, .scope-row:focus-within .scope-row-actions, .scope-row.active .scope-row-actions, .scope-row.scope-dragging .scope-row-actions { opacity:1; visibility:visible; }
    .scope-grip { width:14px; height:14px; flex:none; color:#8da0ae; }
    .scope-move-button { display:inline-flex; align-items:center; gap:5px; padding:5px 8px; border:0; border-radius:6px; background:transparent; color:#357698; font-size: var(--type-caption); font-weight: var(--type-weight-medium); cursor:pointer; transition:background-color 140ms ease; }
    .scope-move-button:hover { background:#e5f1f8; }
    .scope-move-button svg { width:13px; height:13px; }
    .scope-tree-note { margin:10px 0 12px 38px; color:#8a9caa; font-size: var(--type-caption); }
    @keyframes scope-load-pulse { from { opacity:.35; } to { opacity:1; } }
    @keyframes scope-detail-enter { from { opacity:0; transform:translateX(8px); } to { opacity:1; transform:translateX(0); } }
    @media (hover:none) { .scope-row-actions { opacity:1; visibility:visible; } }
    @media (prefers-reduced-motion:reduce) {
        .scope-children-shell,.scope-expander svg,.scope-row,.scope-row-actions,.scope-expander,.scope-move-button { transition:none; }
        .scope-expander[aria-busy="true"] svg,.scope-detail-pane { animation:none!important; }
    }
    .scope-state { display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:280px; gap:9px; text-align:center; color:var(--scope-muted); }
    .scope-state svg { width:28px; height:28px; color:#8ebbd5; }
    .scope-state strong { color:#36546b; font-size: var(--type-body); }
    .scope-state span { max-width:350px; font-size: var(--type-small); line-height:1.5; }
    .scope-detail-pane { animation:scope-detail-enter 180ms ease; min-width:0; overflow:auto; border-left:1px solid var(--scope-line); background:#fbfdff; padding:22px; }
    .scope-detail-pane[hidden] { display:none; }
    .scope-detail-kicker { color:#7890a4; font-size: var(--type-caption); font-weight: var(--type-weight-medium); letter-spacing: .06em; text-transform:uppercase; }
    .scope-detail-pane h2 { margin:14px 0 6px; overflow-wrap:anywhere; color:#213b50; font-size: var(--type-card); line-height:1.25; }
    .scope-detail-pane p { margin:0 0 21px; color:#698195; font-size: var(--type-small); line-height:1.5; }
    .scope-detail-row { display:flex; justify-content:space-between; gap:15px; border-top:1px solid #e7eef4; padding:10px 0; color:#7e92a3; font-size: var(--type-caption); }
    .scope-detail-row strong { color:#354f63; font-weight: var(--type-weight-strong); text-align:right; overflow-wrap:anywhere; }
    .scope-detail-link { display:inline-flex; align-items:center; gap:7px; margin-top:14px; color:#087dbb; font-size: var(--type-caption); font-weight: var(--type-weight-medium); text-decoration:none; }
    .scope-detail-link svg { width:14px; height:14px; }
    .scope-move { position:fixed; inset:0; z-index:10030; display:none; align-items:center; justify-content:center; padding:20px; background:rgba(21,41,59,.45); }
    .scope-move.open { display:flex; }
    .scope-dialog { width:min(460px,100%); border-radius:14px; background:#fff; box-shadow:0 24px 70px rgba(14,36,53,.24); }
    .scope-dialog-body { padding:23px 25px; }
    .scope-dialog h3 { margin:0; color:#1b354a; font-size: var(--type-card); }
    .scope-dialog p { color:#637c90; font-size: var(--type-small); line-height:1.55; }
    .scope-move-field { display:grid; gap:7px; margin-top:16px; color:#38566b; font-size: var(--type-caption); font-weight: var(--type-weight-medium); }
    .scope-move-field select { height:38px; border:1px solid #cddde8; border-radius:7px; padding:0 9px; background:#fff; color:#28485e; }
    .scope-move-error { color:#b42334!important; }
    .scope-move-error[hidden] { display:none; }
    .scope-dialog-actions { display:flex; justify-content:flex-end; gap:8px; padding:15px 25px; border-top:1px solid #e8eff5; }
    .scope-dialog-actions button { min-height:36px; padding:0 13px; border-radius:7px; font-size: var(--type-caption); font-weight: var(--type-weight-medium); cursor:pointer; }
    .scope-cancel { border:1px solid #d4e1eb; background:#fff; color:#526b80; }
    .scope-move-submit { border:1px solid #087fbd; background:#0987c8; color:#fff; }
    .scope-move-submit:disabled { opacity:.6; cursor:wait; }
    .scope-toast { position:fixed; right:22px; bottom:22px; z-index:10040; display:none; max-width:min(370px,calc(100vw - 44px)); padding:11px 14px; border:1px solid #cfe2ee; border-radius:9px; background:#fff; color:#344f63; box-shadow:0 12px 35px rgba(20,44,64,.15); font-size: var(--type-caption); font-weight: var(--type-weight-medium); }
    .scope-toast.open { display:block; }
    @media(max-width:850px) {
        .scope-toolbar { flex-wrap:wrap; padding:11px 16px; }
        .scope-controls { width:100%; margin-left:0; }
        .scope-facility-select { width:190px; }
        .scope-search { width:auto; flex:1; }
        .scope-workspace.with-detail { grid-template-columns:minmax(0,1fr); }
        .scope-detail-pane { position:absolute; right:0; top:0; bottom:0; z-index:5; width:min(310px,85vw); box-shadow:-12px 0 30px rgba(15,40,60,.12); }
    }
    @media(max-width:600px) {
        .scope-toolbar { gap:8px; }
        .scope-title { width:100%; }
        .scope-controls { flex-wrap:wrap; }
        .scope-facility-select { width:100%; }
        .scope-search { min-width:160px; }
        .scope-tree-pane { padding:13px 11px 30px; }
        .scope-tree-heading { padding-left:6px; }
        .scope-tree-hint { display:none; }
        .scope-row { gap:5px; padding-right:6px; }
        .scope-row-actions { margin-left:2px; opacity:1; visibility:visible; }
        .scope-grip, .scope-move-button span { display:none; }
        .scope-move-button { padding:5px; }
        .scope-children { --scope-indent:10px; margin-left:17px; }
    }
</style>

<div id="scope-explorer-root" class="scope-explorer"
    data-facilities-url="{{ url('api/scope-explorer/facilities') }}"
    data-children-template="{{ url('api/scope-explorer/__TYPE__/__ID__/children') }}"
    data-initial-facility-id="{{ $initialFacilityId ?? '' }}"
    @if($canWrite ?? false)
        data-move-template="{{ url('api/workstation-modal/__ID__/move') }}"
        data-csrf="{{ csrf_token() }}"
    @endif>
    <div class="scope-toolbar">
        <div class="scope-title">
            <span class="scope-title-icon"><i data-lucide="network"></i></span>
            <div><h1>Hierarchy</h1><p class="scope-facility-name" data-scope-facility-name>Organization structure</p></div>
        </div>
        <div class="scope-controls">
            @if($isSuper ?? false)
                <select class="scope-facility-select" data-scope-facility-select aria-label="Choose a facility">
                    <option value="">Choose a facility</option>
                </select>
            @endif
            <label class="scope-search">
                <i data-lucide="search"></i>
                <input type="search" data-scope-search placeholder="Search hierarchy" autocomplete="off" aria-label="Search hierarchy" disabled>
            </label>
            <button type="button" class="scope-btn" data-scope-refresh title="Refresh hierarchy" aria-label="Refresh hierarchy"><i data-lucide="refresh-cw"></i></button>
            <button type="button" class="scope-btn" data-scope-toggle-detail title="Show details" aria-label="Show details" aria-pressed="false"><i data-lucide="panel-right"></i><span>Details</span></button>
        </div>
    </div>
    <div class="scope-workspace" data-scope-workspace>
        <main class="scope-tree-pane">
            <div class="scope-tree-heading"><strong>Organization structure</strong><span class="scope-tree-hint">@if($canWrite ?? false)Drag workstations between workgroups.@else Select an item to view its details.@endif</span></div>
            <div class="scope-tree" data-scope-tree role="tree" aria-label="Facility hierarchy" aria-live="polite"></div>
        </main>
        <aside class="scope-detail-pane" data-scope-detail-pane hidden><div data-scope-detail></div></aside>
    </div>
    @if($canWrite ?? false)
    <div class="scope-move" data-scope-move data-feedback-root="move">
        <div class="scope-dialog" data-feedback-surface="move" role="dialog" aria-modal="true" aria-labelledby="scope-move-title">
            <div class="scope-dialog-body" data-feedback-body>
                <h3 id="scope-move-title">Move workstation</h3>
                <p data-scope-move-copy></p>
                <label class="scope-move-field"><span>Destination workgroup</span><select data-scope-move-target></select></label>
                <p class="scope-move-error" data-scope-move-error data-feedback-error role="alert" hidden></p>
                <p>The server will manage its new workgroup assignment on the next sync.</p>
            </div>
            <div class="scope-dialog-actions" data-feedback-actions>
                <button type="button" class="scope-cancel" data-scope-cancel-move>Cancel</button>
                <button type="button" class="scope-move-submit" data-feedback-action="primary" data-scope-confirm-move>Move workstation</button>
            </div>
        </div>
    </div>
    @endif
    <div class="scope-toast" data-scope-toast role="status"></div>
</div>

@push('scripts')
<script>
(() => {
    const root = document.getElementById('scope-explorer-root');
    if (!root || root.dataset.ready === '1') return;
    root.dataset.ready = '1';
    const canWrite = @json((bool) ($canWrite ?? false));
    const isSuper = @json((bool) ($isSuper ?? false));
    const initialFacilityId = String(root.dataset.initialFacilityId || '');
    const els = {
        tree:root.querySelector('[data-scope-tree]'), facility:root.querySelector('[data-scope-facility-select]'),
        facilityName:root.querySelector('[data-scope-facility-name]'), search:root.querySelector('[data-scope-search]'),
        workspace:root.querySelector('[data-scope-workspace]'), detailPane:root.querySelector('[data-scope-detail-pane]'),
        detail:root.querySelector('[data-scope-detail]'), move:root.querySelector('[data-scope-move]'),
        moveCopy:root.querySelector('[data-scope-move-copy]'), moveTarget:root.querySelector('[data-scope-move-target]'),
        moveError:root.querySelector('[data-scope-move-error]'), moveSubmit:root.querySelector('[data-scope-confirm-move]'),
        toast:root.querySelector('[data-scope-toast]'),
    };
    const urls = { facilities:root.dataset.facilitiesUrl, children:root.dataset.childrenTemplate, move:root.dataset.moveTemplate, csrf:root.dataset.csrf };
    const state = { facilities:[], nodes:new Map(), facilityKey:null, selected:null, moving:null, moveOpener:null, moveOpenerKey:null, moveToken:0, moveSubmitting:false, dragging:null, generation:0, refreshSeq:0, query:'', searching:false, detailOpen:false, searchTimer:null, toastTimer:null };
    const keyOf = item => `${item.type}:${item.id}`;
    const node = key => state.nodes.get(key);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    const iconName = { facility:'building-2', workgroup:'layers', workstation:'monitor-dot', display:'monitor' };
    const icon = type => iconName[type] || 'circle';
    const makeIcons = () => window.lucide?.createIcons?.();
    const childUrl = item => urls.children.replace('__TYPE__', encodeURIComponent(item.type)).replace('__ID__', encodeURIComponent(item.id));
    const stateMarkup = (symbol, title, copy) => `<div class="scope-state"><i data-lucide="${symbol}"></i><strong>${esc(title)}</strong><span>${esc(copy)}</span></div>`;
    els.tree.innerHTML = `<div data-pl-skeleton="list" role="status" aria-label="Loading hierarchy">Loading hierarchy</div>`;
    makeIcons();

    function toast(message) {
        els.toast.textContent = message;
        els.toast.classList.add('open');
        clearTimeout(state.toastTimer);
        state.toastTimer = setTimeout(() => els.toast.classList.remove('open'), 3500);
    }

    function normalize(item, parentKey) {
        const result = { ...item, id:String(item.id), key:keyOf(item), parentKey, children:[], loaded:item.type === 'display' || Number(item.childCount || 0) === 0, expanded:false, loading:null };
        state.nodes.set(result.key, result);
        return result;
    }

    async function getJson(url) {
        const response = await fetch(url, { headers:{ Accept:'application/json', 'X-Requested-With':'XMLHttpRequest' }, credentials:'same-origin' });
        if (!response.ok) throw new Error(`Request failed ${response.status}`);
        return response.json();
    }

    async function loadChildren(item, generation = state.generation) {
        if (!item || item.loaded || item.type === 'display') return;
        if (item.loading) return item.loading;
        item.loading = (async () => {
            const payload = await getJson(childUrl(item));
            if (generation !== state.generation || node(item.key) !== item) return;
            item.children = (payload.items || []).map(child => normalize(child, item.key));
            item.loaded = true;
        })();
        try { await item.loading; } finally { item.loading = null; }
    }

    function canMove(sourceKey, targetKey) {
        if (!canWrite) return false;
        const source = node(sourceKey), target = node(targetKey), sourceGroup = node(source?.parentKey);
        return source?.type === 'workstation' && target?.type === 'workgroup'
            && sourceGroup?.type === 'workgroup' && sourceGroup.key !== target.key
            && sourceGroup.parentKey === target.parentKey
            && target.parentKey === state.facilityKey;
    }

    function clearDrag() {
        state.dragging = null;
        root.querySelectorAll('.scope-dragging,.scope-drop-target').forEach(row => row.classList.remove('scope-dragging','scope-drop-target'));
    }

    function renderNode(item, query, depth = 1) {
        const children = item.children.filter(child => !query || matches(child, query));
        const open = item.expanded || Boolean(query);
        const expandable = item.type !== 'display' && (Number(item.childCount || 0) > 0 || item.children.length > 0);
        const action = expandable
            ? `<button type="button" class="scope-expander" data-scope-expand="${esc(item.key)}" aria-label="${open ? 'Collapse' : 'Expand'} ${esc(item.name)}" aria-expanded="${open}"><i data-lucide="chevron-right" aria-hidden="true"></i></button>`
            : '<span class="scope-expander-spacer"></span>';
        const childCount = Number(item.childCount || 0);
        const childLabel = childCount === 1 ? String(item.childLabel || 'items').replace(/s$/, '') : item.childLabel || 'items';
        const count = item.type !== 'display' ? `<span class="scope-row-meta" title="${childCount} ${esc(childLabel)}" aria-label="${childCount} ${esc(childLabel)}">${childCount}</span>` : '';
        const actions = canWrite && item.type === 'workstation' ? `<span class="scope-row-actions"><i class="scope-grip" data-lucide="grip-vertical" aria-hidden="true"></i><button type="button" class="scope-move-button" data-scope-move-button="${esc(item.key)}" aria-label="Move ${esc(item.name)} to another workgroup"><i data-lucide="move-right" aria-hidden="true"></i><span>Move</span></button></span>` : '';
        const drag = canWrite && item.type === 'workstation' ? `draggable="true" data-scope-draggable="${esc(item.key)}"` : '';
        const drop = canWrite && item.type === 'workgroup' ? `data-scope-drop="${esc(item.key)}"` : '';
        const row = `<div class="scope-row ${state.selected === item.key ? 'active' : ''}" data-scope-key="${esc(item.key)}" data-scope-type="${esc(item.type)}" role="treeitem" aria-level="${depth}" aria-selected="${state.selected === item.key}" ${expandable ? `aria-expanded="${open}"` : ''} tabindex="0" ${drag} ${drop}>${action}<span class="scope-icon-wrap" aria-hidden="true"><i class="scope-type-icon" data-lucide="${icon(item.type)}"></i></span><span class="scope-row-name" title="${esc(item.name)}">${esc(item.name)}</span>${count}${actions}</div>`;
        const content = children.map(child => renderNode(child, query, depth + 1)).join('')
            || (item.loaded ? `<div class="scope-tree-note">No ${esc(item.childLabel || 'items')} yet</div>` : '');
        const childMarkup = item.type !== 'display'
            ? `<div class="scope-children-shell ${open && item.loaded ? 'is-open' : ''}" data-scope-children="${esc(item.key)}" role="group" aria-hidden="${!open}" ${!open ? 'inert' : ''}><div class="scope-children">${content}</div></div>` : '';
        return `<div class="${item.type === 'display' ? 'scope-leaf' : 'scope-branch'}">${row}${childMarkup}</div>`;
    }

    function selectNode(key) {
        state.selected = key;
        els.tree.querySelectorAll('[data-scope-key]').forEach(row => {
            const selected = row.dataset.scopeKey === key;
            row.classList.toggle('active', selected);
            row.setAttribute('aria-selected', String(selected));
        });
        renderDetail();
        makeIcons();
    }

    function updateBranch(item, populate = false) {
        const row = [...els.tree.querySelectorAll('[data-scope-key]')].find(element => element.dataset.scopeKey === item.key);
        if (!row) return;
        const shell = row.nextElementSibling;
        const button = row.querySelector('[data-scope-expand]');
        const open = item.expanded || Boolean(state.query.trim());
        row.setAttribute('aria-expanded', String(open));
        if (button) {
            button.setAttribute('aria-expanded', String(open));
            button.setAttribute('aria-label', `${open ? 'Collapse' : 'Expand'} ${item.name}`);
            button.setAttribute('aria-busy', String(Boolean(item.loading)));
        }
        if (!shell?.matches('[data-scope-children]')) return;
        if (populate) {
            const depth = Number(row.getAttribute('aria-level')) + 1;
            shell.firstElementChild.innerHTML = item.children.map(child => renderNode(child, '', depth)).join('')
                || `<div class="scope-tree-note">No ${esc(item.childLabel || 'items')} yet</div>`;
            makeIcons();
            // Commit the closed geometry before revealing newly loaded children.
            shell.getBoundingClientRect();
        }
        shell.inert = !open;
        shell.setAttribute('aria-hidden', String(!open));
        shell.classList.toggle('is-open', open && item.loaded);
    }

    function matches(item, query) {
        return item.name?.toLowerCase().includes(query) || item.children.some(child => matches(child, query));
    }

    function renderDetail() {
        const item = node(state.selected);
        if (!item) {
            els.detail.innerHTML = '<span class="scope-detail-kicker">Details</span><p style="margin-top:16px">Select an item in the hierarchy to see its details.</p>';
            return;
        }
        const meta = item.meta && typeof item.meta === 'object' ? Object.entries(item.meta) : [];
        els.detail.innerHTML = `<span class="scope-detail-kicker">${esc(item.type)}</span><h2>${esc(item.name)}</h2><p>${esc(item.subtitle || '')}</p>
            ${meta.map(([label,value]) => `<div class="scope-detail-row"><span>${esc(label)}</span><strong>${esc(value)}</strong></div>`).join('')}
            ${item.urls?.open ? `<a class="scope-detail-link" href="${esc(item.urls.open)}"><i data-lucide="external-link"></i>Open details</a>` : ''}`;
    }

    function render() {
        const focused = els.tree.contains(document.activeElement) ? document.activeElement : null;
        const focusKey = focused?.closest('[data-scope-key]')?.dataset.scopeKey;
        const focusAction = focused?.dataset.scopeExpand ? 'expand' : focused?.dataset.scopeMoveButton ? 'move' : 'row';
        const facility = node(state.facilityKey);
        els.facilityName.textContent = facility?.name || 'Organization structure';
        els.search.disabled = !facility;
        if (!facility) {
            els.tree.innerHTML = isSuper
                ? stateMarkup('building-2', 'Choose a facility', 'Select one facility above to view its hierarchy.')
                : stateMarkup('building-2', 'Facility unavailable', 'There is no facility assigned to this account.');
        } else if (state.searching) {
            els.tree.innerHTML = `<div data-pl-skeleton="list" role="status" aria-label="Searching hierarchy">Searching hierarchy</div>`;
        } else {
            const query = state.query.trim().toLowerCase();
            els.tree.innerHTML = !query || matches(facility, query)
                ? renderNode(facility, query)
                : stateMarkup('search-x', 'No matching items', 'Try a different name or clear the search.');
        }
        renderDetail();
        makeIcons();
        if (focusKey) {
            const row = [...els.tree.querySelectorAll('[data-scope-key]')].find(element => element.dataset.scopeKey === focusKey);
            const replacement = focusAction === 'expand' ? row?.querySelector('[data-scope-expand]')
                : focusAction === 'move' ? row?.querySelector('[data-scope-move-button]') : row;
            (replacement || row)?.focus({ preventScroll:true });
        }
    }

    async function selectFacility(id, expandedKeys = []) {
        ++state.refreshSeq;
        const generation = ++state.generation;
        clearDrag();
        closeMoveDialog(true);
        clearTimeout(state.searchTimer);
        state.searching = false;
        state.nodes.clear();
        state.query = '';
        els.search.value = '';
        const data = state.facilities.find(item => String(item.id) === String(id));
        if (!data) {
            state.facilityKey = null;
            state.selected = null;
            render();
            return;
        }
        const facility = normalize(data, null);
        state.facilityKey = facility.key;
        state.selected = facility.key;
        facility.expanded = true;
        render();
        try {
            await loadChildren(facility, generation);
            if (generation !== state.generation) return;
            for (const key of expandedKeys) {
                const item = node(key);
                if (!item || item.type === 'display') continue;
                await loadChildren(item, generation);
                if (generation !== state.generation) return;
                item.expanded = true;
            }
            render();
        } catch (error) {
            if (generation !== state.generation) return;
            console.error(error);
            els.tree.innerHTML = stateMarkup('circle-alert', 'Unable to load hierarchy', 'Use Refresh to try again.');
            makeIcons();
        }
    }

    async function refresh() {
        const seq = ++state.refreshSeq;
        const generation = state.generation;
        const currentId = node(state.facilityKey)?.id || initialFacilityId;
        const expandedKeys = [...state.nodes.values()].filter(item => item.expanded && item.type !== 'facility').map(item => item.key);
        const payload = await getJson(urls.facilities);
        if (seq !== state.refreshSeq || generation !== state.generation || !root.isConnected) return;
        state.facilities = payload.items || [];
        if (els.facility) {
            els.facility.replaceChildren(new Option('Choose a facility',''));
            state.facilities.forEach(item => els.facility.add(new Option(item.name, String(item.id))));
            els.facility.value = state.facilities.some(item => String(item.id) === currentId) && state.facilityKey ? currentId : '';
        }
        const selectedId = isSuper ? els.facility.value : currentId;
        await selectFacility(selectedId, expandedKeys);
    }

    async function expand(key) {
        const item = node(key);
        if (!item || item.type === 'display') return;
        item.expanded = !item.expanded;
        updateBranch(item);
        if (!item.expanded || item.loaded) return;
        const generation = state.generation;
        try {
            const pending = loadChildren(item, generation);
            updateBranch(item);
            await pending;
            if (generation !== state.generation || node(key) !== item || !root.isConnected) return;
            updateBranch(item, true);
        } catch (error) {
            if (generation !== state.generation || !root.isConnected) return;
            item.expanded = false;
            updateBranch(item);
            console.error(error);
            toast('Unable to load this part of the hierarchy.');
        }
    }

    async function searchHierarchy() {
        const query = state.query.trim();
        const facility = node(state.facilityKey);
        if (!facility || !query) { state.searching = false; render(); return; }
        const generation = state.generation;
        const searchValue = query;
        state.searching = true;
        render();
        try {
            await loadChildren(facility, generation);
            for (const workgroup of facility.children) {
                if (generation !== state.generation || state.query.trim() !== searchValue) return;
                await loadChildren(workgroup, generation);
                for (const workstation of workgroup.children) {
                    if (generation !== state.generation || state.query.trim() !== searchValue) return;
                    await loadChildren(workstation, generation);
                }
            }
        } catch (error) {
            console.error(error);
            toast('Some hierarchy items could not be searched.');
        } finally {
            if (generation === state.generation && state.query.trim() === searchValue) {
                state.searching = false;
                render();
            }
        }
    }

    function setDetail(open) {
        state.detailOpen = open;
        els.workspace.classList.toggle('with-detail', open);
        els.detailPane.hidden = !open;
        const button = root.querySelector('[data-scope-toggle-detail]');
        button?.setAttribute('aria-pressed', String(open));
        button?.setAttribute('title', open ? 'Hide details' : 'Show details');
        renderDetail();
        makeIcons();
    }

    function updateMoveCopy() {
        const source = node(state.moving), from = node(source?.parentKey), to = node(els.moveTarget?.value);
        if (source && from && to) els.moveCopy.textContent = `Move “${source.name}” from “${from.name}” to “${to.name}”?`;
    }

    async function openMoveDialog(sourceKey, targetKey = null) {
        if (!canWrite) return;
        const source = node(sourceKey), from = node(source?.parentKey), facility = node(from?.parentKey);
        if (source?.type !== 'workstation' || facility?.key !== state.facilityKey) return;
        const generation = state.generation;
        const opener = document.activeElement;
        const token = ++state.moveToken;
        try {
            await loadChildren(facility, generation);
            if (generation !== state.generation || token !== state.moveToken || !root.isConnected) return;
            const targets = facility.children.filter(item => canMove(sourceKey, item.key));
            if (!targets.length) { toast('Another workgroup is needed before this workstation can move.'); return; }
            state.moving = sourceKey;
            state.moveOpener = opener;
            state.moveOpenerKey = sourceKey;
            els.moveTarget.replaceChildren(...targets.map(item => new Option(item.name, item.key)));
            if (targetKey && canMove(sourceKey, targetKey)) els.moveTarget.value = targetKey;
            els.moveError.hidden = true;
            updateMoveCopy();
            els.move.classList.add('open');
            root.querySelector('.scope-toolbar').inert = true;
            els.workspace.inert = true;
            els.moveTarget.focus();
        } catch (error) {
            if (generation !== state.generation || token !== state.moveToken || !root.isConnected) return;
            console.error(error);
            toast('Unable to load destination workgroups.');
        }
    }

    function closeMoveDialog(force = false) {
        if (!els.move) return;
        if (state.moveSubmitting && !force) return;
        ++state.moveToken;
        els.move.classList.remove('open');
        root.querySelector('.scope-toolbar').inert = false;
        els.workspace.inert = false;
        state.moving = null;
        state.moveSubmitting = false;
        els.moveSubmit.disabled = false;
        els.moveError.hidden = true;
        const replacement = [...els.tree.querySelectorAll('[data-scope-key]')].find(row => row.dataset.scopeKey === state.moveOpenerKey);
        if (state.moveOpener?.isConnected) state.moveOpener.focus({ preventScroll:true });
        else replacement?.focus({ preventScroll:true });
        state.moveOpener = null;
        state.moveOpenerKey = null;
    }

    async function confirmMove() {
        if (!canWrite) return;
        const source = node(state.moving), target = node(els.moveTarget.value), from = node(source?.parentKey);
        if (!source || !target || !canMove(source.key, target.key)) return;
        const destination = target.name;
        const origin = from.name;
        const facilityId = node(state.facilityKey)?.id;
        const generation = state.generation;
        const token = state.moveToken;
        const expandedKeys = [...new Set([...state.nodes.values()].filter(item => item.expanded && item.type !== 'facility').map(item => item.key).concat(target.key))];
        const form = new FormData();
        form.append('_token', urls.csrf);
        form.append('workgroup_id', target.id);
        state.moveSubmitting = true;
        els.moveSubmit.disabled = true;
        els.moveError.hidden = true;
        try {
            const response = await fetch(urls.move.replace('__ID__', encodeURIComponent(source.id)), {
                method:'POST', body:form, credentials:'same-origin',
                headers:{ Accept:'application/json', 'X-Requested-With':'XMLHttpRequest' },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.success) throw new Error(payload.message || 'Unable to move this workstation.');
        } catch (error) {
            if (token !== state.moveToken || generation !== state.generation || !root.isConnected) return;
            console.error(error);
            els.moveError.textContent = error.message || 'Unable to move this workstation.';
            els.moveError.hidden = false;
            els.moveSubmit.disabled = false;
            state.moveSubmitting = false;
            return;
        }
        if (!root.isConnected) return;
        if (token !== state.moveToken || generation !== state.generation) {
            toast(`Moved from ${origin} to ${destination}. Server manages the new workgroup assignment on the next sync.`);
            return;
        }
        els.moveSubmit.disabled = false;
        state.moveSubmitting = false;
        closeMoveDialog();
        const postCloseToken = state.moveToken;
        toast(`Moved from ${origin} to ${destination}. Server manages the new workgroup assignment on the next sync.`);
        try {
            const payload = await getJson(urls.facilities);
            if (generation !== state.generation || postCloseToken !== state.moveToken || !root.isConnected) return;
            state.facilities = payload.items || [];
            await selectFacility(facilityId, expandedKeys);
            if (node(source.key)) { state.selected = source.key; render(); }
        } catch (error) {
            console.error(error);
            toast('Workstation moved. Refresh to see its new location.');
        }
    }

    root.addEventListener('click', event => {
        const expandButton = event.target.closest('[data-scope-expand]');
        if (expandButton) { expand(expandButton.dataset.scopeExpand); return; }
        const moveButton = event.target.closest('[data-scope-move-button]');
        if (moveButton) { openMoveDialog(moveButton.dataset.scopeMoveButton); return; }
        const row = event.target.closest('[data-scope-key]');
        if (row) { selectNode(row.dataset.scopeKey); return; }
        if (event.target.closest('[data-scope-refresh]')) { refresh().catch(error => { console.error(error); toast('Unable to refresh hierarchy.'); }); return; }
        if (event.target.closest('[data-scope-toggle-detail]')) { setDetail(!state.detailOpen); return; }
        if (event.target.closest('[data-scope-cancel-move]')) { closeMoveDialog(); return; }
        if (event.target.closest('[data-scope-confirm-move]')) { confirmMove(); return; }
        if (event.target === els.move) closeMoveDialog();
    });
    root.addEventListener('keydown', event => {
        if (els.move?.classList.contains('open')) {
            if (event.key === 'Escape') { event.preventDefault(); closeMoveDialog(); return; }
            if (event.key === 'Tab') {
                const focusable = [...els.move.querySelectorAll('button:not(:disabled),select:not(:disabled),a[href]')];
                if (!focusable.length) { event.preventDefault(); return; }
                const first = focusable[0], last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
                else if (!els.move.contains(document.activeElement)) { event.preventDefault(); first.focus(); }
                return;
            }
        }
        if ((event.key === 'Enter' || event.key === ' ') && event.target.matches('.scope-row')) {
            event.preventDefault();
            selectNode(event.target.dataset.scopeKey);
            const item = node(state.selected);
            if (item?.type !== 'display') expand(item.key);
        }
    });
    root.addEventListener('dragstart', event => {
        const draggable = event.target.closest('[data-scope-draggable]');
        if (!draggable || !canWrite) { event.preventDefault(); return; }
        const item = node(draggable.dataset.scopeDraggable);
        if (item?.type !== 'workstation') { event.preventDefault(); return; }
        state.dragging = item.key;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', item.key);
        draggable.classList.add('scope-dragging');
    });
    root.addEventListener('dragover', event => {
        root.querySelectorAll('.scope-drop-target').forEach(row => row.classList.remove('scope-drop-target'));
        const target = event.target.closest('[data-scope-drop]');
        if (!canMove(state.dragging, target?.dataset.scopeDrop)) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        target.classList.add('scope-drop-target');
    });
    root.addEventListener('drop', event => {
        const targetKey = event.target.closest('[data-scope-drop]')?.dataset.scopeDrop;
        const sourceKey = state.dragging;
        if (!canMove(sourceKey, targetKey)) { clearDrag(); return; }
        event.preventDefault();
        clearDrag();
        openMoveDialog(sourceKey, targetKey);
    });
    root.addEventListener('dragend', clearDrag);
    els.facility?.addEventListener('change', event => selectFacility(event.target.value));
    els.search.addEventListener('input', event => {
        state.query = event.target.value;
        clearTimeout(state.searchTimer);
        if (!state.query.trim()) { state.searching = false; render(); return; }
        state.searchTimer = setTimeout(searchHierarchy, 260);
    });
    els.moveTarget?.addEventListener('change', updateMoveCopy);
    refresh().catch(error => {
        console.error(error);
        els.tree.innerHTML = stateMarkup('circle-alert', 'Unable to load hierarchy', 'Use Refresh to try again.');
        makeIcons();
    });
})();
</script>
@endpush

@include('common.navigations.footer')
