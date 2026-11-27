@extends('mobile.layouts.app')

@push('head')
<style>

#mobile-main-content {
    padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
    background: radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
        linear-gradient(180deg, #f9fbfd 0%, #eef5fa 46%, #f8fafc 100%) !important;
}
.mobile-detail-screen {
    box-sizing: border-box; display: grid; gap: 0.64rem; align-content: start;
    width: min(100%, 440px); max-width: 100vw; min-height: calc(100vh - 5rem);
    padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;
}
.mobile-detail-back {
    display:inline-flex; align-items:center; gap:0.4rem; font-size: var(--type-small); font-weight: var(--type-weight-strong);
    color:#0ea5e9; text-decoration:none; margin-bottom:0.25rem;
}
.mobile-detail-hero {
    padding:1.1rem; background:rgba(255,255,255,0.92); border:1px solid rgba(203,213,225,0.6);
    border-radius:1rem; box-shadow:0 2px 8px rgba(15,23,42,0.04);
}
.mobile-detail-eyebrow { font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#94a3b8; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:0.4rem; }
.mobile-detail-name { font-size: var(--type-modal); font-weight: var(--type-weight-strong); letter-spacing:-0.04em; color:#0f172a; margin-bottom:0.4rem; }
.mobile-detail-chips { display:flex; flex-wrap:wrap; gap:0.4rem; }
.mobile-detail-chip {
    display:inline-flex; align-items:center; gap:0.3rem; padding:0.25rem 0.6rem;
    border-radius:999px; font-size: var(--type-caption); font-weight: var(--type-weight-medium);
    background:rgba(14,165,233,0.08); color:#0ea5e9; border:1px solid rgba(14,165,233,0.2);
}
.mobile-detail-section {
    padding:1rem; background:rgba(255,255,255,0.92); border:1px solid rgba(203,213,225,0.6);
    border-radius:0.9rem; box-shadow:0 2px 8px rgba(15,23,42,0.04);
}
.mobile-detail-section-title { font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#94a3b8; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:0.75rem; }
.mobile-detail-row { display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem; padding:0.45rem 0; border-bottom:1px solid rgba(203,213,225,0.4); }
.mobile-detail-row:last-child { border-bottom:none; }
.mobile-detail-row-label { font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#64748b; }
.mobile-detail-row-value { font-size: var(--type-small); font-weight: var(--type-weight-strong); color:#0f172a; text-align:right; max-width:60%; }
.mobile-detail-item {
    display:flex; align-items:center; gap:0.75rem; padding:0.75rem 0;
    border-bottom:1px solid rgba(203,213,225,0.3); cursor:pointer; text-decoration:none; color:inherit;
}
.mobile-detail-item:last-child { border-bottom:none; }
.mobile-detail-item:active { opacity:0.7; }
.mobile-detail-item-icon { width:2rem; height:2rem; border-radius:0.55rem; flex-shrink:0; display:flex; align-items:center; justify-content:center; font-size: var(--type-caption); background:rgba(14,165,233,0.08); color:#0ea5e9; }
.mobile-detail-item-info { flex:1; min-width:0; }
.mobile-detail-item-name { font-size: var(--type-small); font-weight: var(--type-weight-strong); color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.mobile-detail-item-meta { font-size: var(--type-caption); color:#64748b; margin-top:0.1rem; }
.mobile-detail-badge { display:inline-flex; align-items:center; padding:0.15rem 0.45rem; border-radius:999px; font-size: var(--type-caption); font-weight: var(--type-weight-medium); }
.mobile-detail-badge.ok { background:rgba(16,185,129,0.1); color:#059669; }
.mobile-detail-badge.fail { background:rgba(239,68,68,0.1); color:#dc2626; }
.mobile-detail-badge.warn { background:rgba(245,158,11,0.1); color:#d97706; }
.mobile-detail-badge.blue { background:rgba(14,165,233,0.1); color:#0ea5e9; }
.mobile-detail-loader { text-align:center; padding:2rem; color:#94a3b8; font-size: var(--type-small); }
.mobile-detail-empty { text-align:center; padding:2rem 1rem; color:#94a3b8; }
.mobile-detail-empty i { font-size: var(--type-page); margin-bottom:0.5rem; display:block; }
.mobile-detail-empty p { font-size: var(--type-caption); font-weight: var(--type-weight-medium); margin:0; }

</style>
@endpush

@section('content')
<div class="mobile-detail-screen">

    <a class="mobile-detail-back" href="{{ $backUrl ?? route('mobile.workstations') }}">
        <i class="fas fa-arrow-left"></i> Workstations
    </a>

    <div class="mobile-detail-loader" id="wsd-loader"><div data-pl-skeleton="detail" role="status" aria-label="{{ __('Loading workstation details…') }}">{{ __('Loading workstation details…') }}</div></div>

    <div id="wsd-content" style="display:none;display:grid;gap:0.64rem;">
        <div class="mobile-detail-hero">
            <div class="mobile-detail-eyebrow">Workstation</div>
            <div class="mobile-detail-name" id="wsd-name">-</div>
            <div class="mobile-detail-chips" id="wsd-chips"></div>
        </div>

        <div class="mobile-detail-section">
            <div class="mobile-detail-section-title">Details</div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Workgroup</div><div class="mobile-detail-row-value" id="wsd-wg">-</div></div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Facility</div><div class="mobile-detail-row-value" id="wsd-facility">-</div></div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Last Connected</div><div class="mobile-detail-row-value" id="wsd-last">-</div></div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Displays</div><div class="mobile-detail-row-value" id="wsd-d-count">-</div></div>
        </div>

        <div class="mobile-detail-section">
            <div class="mobile-detail-section-title">Displays</div>
            <div id="wsd-displays"><div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading displays...') }}">{{ __('Loading displays...') }}</div></div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function() {
    const workstationId = {{ $workstationId ?? 0 }};
    if (!workstationId) { document.getElementById('wsd-loader').innerHTML = '<i class="fas fa-exclamation-circle"></i> Invalid workstation'; return; }

    fetch('/api/workstation-modal/' + workstationId).then(r=>r.json()).then(data => {
        document.getElementById('wsd-loader').style.display = 'none';
        document.getElementById('wsd-content').style.display = 'grid';

        document.getElementById('wsd-name').textContent = data.name || 'Workstation';
        document.getElementById('wsd-wg').textContent = (data.workgroup && data.workgroup.name) || '-';
        document.getElementById('wsd-facility').textContent = (data.facility && data.facility.name) || '-';
        document.getElementById('wsd-last').textContent = data.lastConnected || '-';
        document.getElementById('wsd-d-count').textContent = (data.displays ? data.displays.length : '-');

        const chips = document.getElementById('wsd-chips');
        if (data.workgroup && data.workgroup.name) chips.innerHTML += `<div class="mobile-detail-chip"><i class="fas fa-object-group"></i>${data.workgroup.name}</div>`;
        const online = data.isOnline || data.is_online || data.status === 'online' || data.status === 1;
        chips.innerHTML += `<div class="mobile-detail-chip" style="${online?'background:rgba(16,185,129,0.08);color:#059669;border-color:rgba(16,185,129,0.2)':'background:rgba(239,68,68,0.08);color:#dc2626;border-color:rgba(239,68,68,0.2)'}"><i class="fas ${online?'fa-circle-check':'fa-circle-xmark'}"></i>${online?'Online':'Offline'}</div>`;

        fetch('/api/displays?workstation_id=' + workstationId + '&limit=50').then(r=>r.json()).then(dData => {
            const items = dData.data || dData || [];
            const el = document.getElementById('wsd-displays');
            if (!items.length) { el.innerHTML = '<div class="mobile-detail-empty"><i class="fas fa-display"></i><p>No displays</p></div>'; return; }
            el.innerHTML = items.map(d => {
                const ok = d.attentionMode === 'healthy' || d.status === 'ok' || d.status == 1;
                return `<a class="mobile-detail-item" href="/m/displays/${d.id}"><div class="mobile-detail-item-icon" style="${ok?'background:rgba(16,185,129,0.08);color:#059669':'background:rgba(239,68,68,0.08);color:#dc2626'}"><i class="fas fa-display"></i></div><div class="mobile-detail-item-info"><div class="mobile-detail-item-name">${d.displayName||(d.manufacturer||'')+' '+(d.model||'Display')}</div><div class="mobile-detail-item-meta">${d.serial||''}</div></div><span class="mobile-detail-badge ${ok?'ok':'fail'}">${ok?'OK':'Issue'}</span></a>`;
            }).join('');
        });
    }).catch(() => { document.getElementById('wsd-loader').innerHTML = '<i class="fas fa-exclamation-circle"></i> Failed to load'; });
})();
</script>
@endpush
