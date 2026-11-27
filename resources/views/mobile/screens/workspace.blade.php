@extends('mobile.layouts.app')

@push('head')
<style>
#mobile-main-content {
    padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
    background: radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
        linear-gradient(180deg, #f9fbfd 0%, #eef5fa 46%, #f8fafc 100%) !important;
}
.mobile-ws-screen {
    box-sizing: border-box; display: grid; gap: 0.64rem; align-content: start;
    width: min(100%, 440px); max-width: 100vw; min-height: calc(100vh - 5rem);
    padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;
}
.mobile-ws-title { margin:0; font-size: var(--type-page); line-height:1; font-weight: var(--type-weight-strong); letter-spacing:-0.065em; color:#111827; }
.mobile-ws-search {
    display:flex; align-items:center; gap:0.56rem; height:2.72rem;
    border:1px solid rgba(203,213,225,0.74); border-radius:0.78rem;
    background:rgba(255,255,255,0.96); padding:0 0.78rem;
    box-shadow:0 8px 20px rgba(15,23,42,0.028); color:#64748b;
}
.mobile-ws-search input { flex:1; border:none; outline:none; background:transparent; font-size: var(--type-small); color:#0f172a; }
.mobile-ws-stats {
    display:grid; grid-template-columns:1fr 1fr; gap:0.5rem;
}
.mobile-ws-stat-card {
    padding:0.9rem 1rem; background:rgba(255,255,255,0.92);
    border:1px solid rgba(203,213,225,0.6); border-radius:0.9rem;
    box-shadow:0 2px 8px rgba(15,23,42,0.04);
}
.mobile-ws-stat-value { font-size: var(--type-modal); font-weight: var(--type-weight-strong); letter-spacing:-0.05em; color:#0f172a; }
.mobile-ws-stat-label { font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#94a3b8; text-transform:uppercase; letter-spacing:0.04em; margin-top:0.1rem; }
.mobile-ws-section-title { font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#94a3b8; text-transform:uppercase; letter-spacing:0.08em; margin:0.5rem 0 0.3rem; }
#facilities-list { min-width: 0; display: grid; gap: 0.64rem; }
.mobile-ws-item {
    min-width: 0; box-sizing: border-box;
    display:flex; align-items:center; gap:0.75rem; padding:0.8rem 1rem;
    background:rgba(255,255,255,0.92); border:1px solid rgba(203,213,225,0.6);
    border-radius:0.9rem; margin-bottom:0.4rem; cursor:pointer;
    box-shadow:0 2px 8px rgba(15,23,42,0.04); transition:transform 150ms ease;
    text-decoration:none; color:inherit; display:flex;
}
.mobile-ws-item:active { transform:scale(0.98); }
.mobile-ws-item-icon {
    width:2.2rem; height:2.2rem; border-radius:0.6rem; flex-shrink:0;
    display:flex; align-items:center; justify-content:center; font-size: var(--type-small);
    background:rgba(14,165,233,0.08); color:#0ea5e9;
}
.mobile-ws-item-info { flex:1; min-width:0; }
.mobile-ws-item-name { font-size: var(--type-small); font-weight: var(--type-weight-strong); color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.mobile-ws-item-meta { font-size: var(--type-caption); color:#64748b; margin-top:0.1rem; }
.mobile-ws-item-arrow { color:#cbd5e1; font-size: var(--type-caption); flex-shrink:0; }
.mobile-ws-loader { text-align:center; padding:2rem; color:#94a3b8; font-size: var(--type-small); }
</style>
@endpush

@section('content')
<div class="mobile-ws-screen">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem;">
        <h1 class="mobile-ws-title">Workspace</h1>
    </div>

    <div class="mobile-ws-search">
        <i class="fas fa-magnifying-glass" style="font-size: var(--type-small);flex-shrink:0;"></i>
        <input type="text" id="ws-search-input" placeholder="Search facilities, workgroups..." oninput="wsSearch(this.value)">
    </div>

    <div class="mobile-ws-stats" id="ws-stats">
        <div class="mobile-ws-stat-card"><div class="mobile-ws-stat-value" id="stat-facilities">-</div><div class="mobile-ws-stat-label">Facilities</div></div>
        <div class="mobile-ws-stat-card"><div class="mobile-ws-stat-value" id="stat-workstations">-</div><div class="mobile-ws-stat-label">Workstations</div></div>
    </div>

    <div class="mobile-ws-section-title">Facilities</div>
    <div class="mobile-ws-loader" id="ws-loader"><div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading facilities…') }}">{{ __('Loading facilities…') }}</div></div>
    <div id="ws-facilities-list"></div>

</div>
@endsection

@push('scripts')
<script>
(function() {
    let facilities = [];

    fetch('/api/facilities').then(r=>r.json()).then(resp => {
        document.getElementById('ws-loader').style.display='none';
        facilities = resp.data || [];
        document.getElementById('stat-facilities').textContent = resp.total || facilities.length;
        renderFacilities(facilities);
        // get workstation count
        fetch('/api/workstations?limit=1').then(r=>r.json()).then(d => {
            document.getElementById('stat-workstations').textContent = d.total || '-';
        });
    }).catch(() => { document.getElementById('ws-loader').innerHTML='<i class="fas fa-exclamation-circle"></i> Failed to load'; });

    function renderFacilities(items) {
        const list = document.getElementById('ws-facilities-list');
        if (!items.length) { list.innerHTML='<div style="text-align:center;padding:2rem;color:#94a3b8;font-size: var(--type-small);">No facilities found</div>'; return; }
        list.innerHTML = items.map(f => `
            <a class="mobile-ws-item" href="/m/facilities/${f.id}">
                <div class="mobile-ws-item-icon"><i class="fas fa-building"></i></div>
                <div class="mobile-ws-item-info">
                    <div class="mobile-ws-item-name">${f.name||'Facility'}</div>
                    <div class="mobile-ws-item-meta">${f.location||f.timezone||''}</div>
                </div>
                <div class="mobile-ws-item-arrow"><i class="fas fa-chevron-right"></i></div>
            </a>
        `).join('');
    }

    window.wsSearch = function(val) {
        const q = val.toLowerCase();
        renderFacilities(q ? facilities.filter(f=>(f.name||'').toLowerCase().includes(q)) : facilities);
    };
})();
</script>
@endpush
