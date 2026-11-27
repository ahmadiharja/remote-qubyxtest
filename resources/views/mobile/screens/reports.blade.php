@extends('mobile.layouts.app')

@push('head')
<style>
#mobile-main-content {
    padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
    background: radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
        linear-gradient(180deg, #f9fbfd 0%, #eef5fa 46%, #f8fafc 100%) !important;
}
.mobile-reports-screen {
    box-sizing: border-box; display: grid; gap: 0.64rem; align-content: start;
    grid-template-columns: minmax(0, 1fr);
    width: min(100%, 440px); max-width: 100vw; min-height: calc(100vh - 5rem);
    padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;
}
.mobile-reports-title { margin:0; font-size: var(--type-page); line-height:1; font-weight: var(--type-weight-strong); letter-spacing:-0.065em; color:#111827; }
.mobile-reports-search {
    display:flex; align-items:center; gap:0.56rem; height:2.72rem;
    border:1px solid rgba(203,213,225,0.74); border-radius:0.78rem;
    background:rgba(255,255,255,0.96); padding:0 0.78rem;
    box-shadow:0 8px 20px rgba(15,23,42,0.028); color:#64748b;
}
.mobile-reports-search input { flex:1; border:none; outline:none; background:transparent; font-size: var(--type-small); color:#0f172a; }
#reports-list { min-width: 0; display: grid; gap: 0.64rem; }
.mobile-reports-item {
    min-width: 0; box-sizing: border-box;
    display:flex; align-items:flex-start; gap:0.75rem; padding:0.9rem 1rem;
    background:rgba(255,255,255,0.92); border:1px solid rgba(203,213,225,0.6);
    border-radius:0.9rem; cursor:pointer; box-shadow:0 2px 8px rgba(15,23,42,0.04);
    transition:transform 150ms ease;
}
.mobile-reports-item:active { transform:scale(0.98); }
.mobile-reports-item-icon {
    width:2.4rem; height:2.4rem; border-radius:0.7rem; flex-shrink:0;
    display:flex; align-items:center; justify-content:center; font-size: var(--type-body);
}
.mobile-reports-item-icon.ok { background:rgba(16,185,129,0.1); color:#059669; }
.mobile-reports-item-icon.fail { background:rgba(239,68,68,0.1); color:#dc2626; }
.mobile-reports-item-icon.warn { background:rgba(245,158,11,0.1); color:#d97706; }
.mobile-reports-item-body { flex:1; min-width:0; }
.mobile-reports-item-name { font-size: var(--type-small); font-weight: var(--type-weight-strong); color:#0f172a; margin-bottom:0.2rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.mobile-reports-item-display { font-size: var(--type-caption); color:#64748b; margin-bottom:0.15rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.mobile-reports-item-meta { font-size: var(--type-caption); color:#94a3b8; }
.mobile-reports-item-badge { display:inline-flex; align-items:center; padding:0.15rem 0.5rem; border-radius:999px; font-size: var(--type-caption); font-weight: var(--type-weight-medium); flex-shrink:0; }
.mobile-reports-item-badge.ok { background:rgba(16,185,129,0.1); color:#059669; }
.mobile-reports-item-badge.fail { background:rgba(239,68,68,0.1); color:#dc2626; }
.mobile-reports-item-badge.warn { background:rgba(245,158,11,0.1); color:#d97706; }
.mobile-reports-load-more {
    text-align:center; padding:0.75rem; font-size: var(--type-small); font-weight: var(--type-weight-strong);
    color:#0ea5e9; cursor:pointer; border:1px solid rgba(14,165,233,0.3);
    border-radius:0.78rem; background:rgba(255,255,255,0.9);
}
.mobile-reports-empty { text-align:center; padding:3rem 1rem; color:#94a3b8; }
.mobile-reports-empty i { font-size:2rem; margin-bottom:0.75rem; display:block; }
.mobile-reports-empty p { font-size: var(--type-small); font-weight: var(--type-weight-strong); margin:0; }
.mobile-reports-loader { text-align:center; padding:2rem; color:#94a3b8; font-size: var(--type-small); }
</style>
@endpush

@section('content')
<div class="mobile-reports-screen">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem;">
        <h1 class="mobile-reports-title">Reports</h1>
    </div>

    <div class="mobile-reports-search">
        <i class="fas fa-magnifying-glass" style="font-size: var(--type-small);flex-shrink:0;"></i>
        <input type="text" id="reports-search-input" placeholder="Search reports..." oninput="filterReports(this.value)">
    </div>

    <div class="mobile-reports-loader" id="reports-loader"><div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading reports…') }}">{{ __('Loading reports…') }}</div></div>
    <div id="reports-list"></div>
    <div id="reports-more"></div>

</div>
@endsection

@push('scripts')
<script>
(function() {
    let page = 1, allLoaded = false, loading = false, searchTerm = '';
    let allItems = [];

    function resultIcon(result) {
        if (result == 1 || result === 'passed') return {cls:'ok', icon:'fa-circle-check'};
        if (result == 3 || result === 'failed') return {cls:'fail', icon:'fa-circle-xmark'};
        if (result == 2 || result === 'warning' || result === 'warn') return {cls:'warn', icon:'fa-triangle-exclamation'};
        return {cls:'warn', icon:'fa-triangle-exclamation'};
    }

    function renderItem(h) {
        const r = resultIcon(h.result);
        const display = h.displayName || h.display || '';
        const ws = h.workstation_name || h.workstation || '';
        const date = h.performed_at || h.created_at || '';
        return `<div class="mobile-reports-item" onclick="openHistory(${h.id})">
            <div class="mobile-reports-item-icon ${r.cls}"><i class="fas ${r.icon}"></i></div>
            <div class="mobile-reports-item-body">
                <div class="mobile-reports-item-name">${h.name||'Report'}</div>
                <div class="mobile-reports-item-display">${display}${ws?' &mdash; '+ws:''}</div>
                <div class="mobile-reports-item-meta">${date}</div>
            </div>
            <span class="mobile-reports-item-badge ${r.cls}">${r.cls==='ok'?'Pass':r.cls==='fail'?'Fail':'Warn'}</span>
        </div>`;
    }

    function load() {
        if (loading || allLoaded) return;
        loading = true;
        fetch('/api/histories?page='+page+'&limit=20').then(r=>r.json()).then(data => {
            document.getElementById('reports-loader').style.display='none';
            const items = data.data || data || [];
            allItems = allItems.concat(items);
            renderList();
            if (!items.length || items.length < 20) allLoaded = true;
            page++;
            document.getElementById('reports-more').innerHTML = allLoaded ? '' : '<div class="mobile-reports-load-more" onclick="load()">Load more</div>';
            loading = false;
        }).catch(() => {
            document.getElementById('reports-loader').innerHTML = '<i class="fas fa-exclamation-circle"></i> Failed to load';
            loading = false;
        });
    }

    function renderList() {
        const filtered = searchTerm ? allItems.filter(h => (h.name||'').toLowerCase().includes(searchTerm) || (h.displayName||'').toLowerCase().includes(searchTerm)) : allItems;
        const list = document.getElementById('reports-list');
        if (!filtered.length && !loading) {
            list.innerHTML = '<div class="mobile-reports-empty"><i class="fas fa-file-lines"></i><p>No reports found</p></div>';
        } else {
            list.innerHTML = filtered.map(renderItem).join('');
        }
    }

    window.filterReports = function(val) { searchTerm = val.toLowerCase(); renderList(); };
    window.load = load;
    window.openHistory = function(id) {
        fetch('/api/history-modal/'+id).then(r=>r.json()).then(data => {
            alert((data.name||'Report') + '\nDisplay: ' + (data.displayName||'-') + '\nResult: ' + (data.result==1?'Pass':'Fail'));
        });
    };

    load();
})();
</script>
@endpush
