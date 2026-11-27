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

.mobile-display-status-dot { display:inline-block; width:0.6rem; height:0.6rem; border-radius:50%; margin-right:0.3rem; }
</style>
@endpush

@section('content')
<div class="mobile-detail-screen" id="display-detail-screen">

    <a class="mobile-detail-back" href="{{ $backUrl ?? route('mobile.displays') }}">
        <i class="fas fa-arrow-left"></i> Back
    </a>

    <div class="mobile-detail-loader" id="dd-loader"><div data-pl-skeleton="detail" role="status" aria-label="{{ __('Loading display details…') }}">{{ __('Loading display details…') }}</div></div>

    <div id="dd-content" style="display:none;display:grid;gap:0.64rem;">
        <!-- Hero -->
        <div class="mobile-detail-hero">
            <div class="mobile-detail-eyebrow">Display</div>
            <div class="mobile-detail-name" id="dd-name">-</div>
            <div class="mobile-detail-chips" id="dd-chips"></div>
        </div>

        <!-- Info -->
        <div class="mobile-detail-section">
            <div class="mobile-detail-section-title">Display Information</div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Serial</div><div class="mobile-detail-row-value" id="dd-serial">-</div></div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Model</div><div class="mobile-detail-row-value" id="dd-model">-</div></div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Manufacturer</div><div class="mobile-detail-row-value" id="dd-manufacturer">-</div></div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Status</div><div class="mobile-detail-row-value" id="dd-status">-</div></div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Workstation</div><div class="mobile-detail-row-value" id="dd-workstation">-</div></div>
            <div class="mobile-detail-row"><div class="mobile-detail-row-label">Workgroup</div><div class="mobile-detail-row-value" id="dd-workgroup">-</div></div>
        </div>

        <!-- Recent Histories -->
        <div class="mobile-detail-section">
            <div class="mobile-detail-section-title">Recent Calibrations</div>
            <div id="dd-histories"><div class="mobile-detail-empty"><i class="fas fa-history"></i><p>No records</p></div></div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function() {
    const displayId = {{ $displayId ?? 0 }};
    if (!displayId) { document.getElementById('dd-loader').innerHTML = '<i class="fas fa-exclamation-circle"></i> Invalid display'; return; }

    fetch('/api/display-modal/' + displayId).then(r=>r.json()).then(data => {
        document.getElementById('dd-loader').style.display = 'none';
        document.getElementById('dd-content').style.display = 'grid';

        document.getElementById('dd-name').textContent = (data.manufacturer||'') + ' ' + (data.model||'Display');
        document.getElementById('dd-serial').textContent = data.serial || '-';
        document.getElementById('dd-model').textContent = data.model || '-';
        document.getElementById('dd-manufacturer').textContent = data.manufacturer || '-';
        document.getElementById('dd-workstation').textContent = (data.hierarchy && data.hierarchy.workstation && data.hierarchy.workstation.name) || '-';
        document.getElementById('dd-workgroup').textContent = (data.hierarchy && data.hierarchy.workgroup && data.hierarchy.workgroup.name) || '-';

        const status = (data.statusTone === 'success' || data.statusTone === 'ok') ? 'OK' : 'Issue';
        const statusColor = (data.statusTone === 'success' || data.statusTone === 'ok') ? '#10b981' : '#ef4444';
        document.getElementById('dd-status').innerHTML = `<span style="display:inline-flex;align-items:center;gap:0.3rem;"><span style="width:0.55rem;height:0.55rem;border-radius:50%;background:${statusColor};display:inline-block;"></span>${status}</span>`;

        const chips = document.getElementById('dd-chips');
        const _fac = data.hierarchy && data.hierarchy.facility && data.hierarchy.facility.name; if (_fac) chips.innerHTML += `<div class="mobile-detail-chip"><i class="fas fa-building"></i>${_fac}</div>`;
        if (data.statusTone === 'success' || data.statusTone === 'ok') chips.innerHTML += `<div class="mobile-detail-chip" style="background:rgba(16,185,129,0.08);color:#059669;border-color:rgba(16,185,129,0.2)"><i class="fas fa-circle-check"></i>Healthy</div>`;
        else chips.innerHTML += `<div class="mobile-detail-chip" style="background:rgba(239,68,68,0.08);color:#dc2626;border-color:rgba(239,68,68,0.2)"><i class="fas fa-exclamation-circle"></i>Issue</div>`;

        // histories
        const histories = (data.history && data.history.recent) || [];
        if (histories.length) {
            document.getElementById('dd-histories').innerHTML = histories.slice(0,5).map(h => {
                const ok = h.result==1;
                return `<div class="mobile-detail-item"><div class="mobile-detail-item-icon" style="background:${ok?'rgba(16,185,129,0.08)':'rgba(239,68,68,0.08)'};color:${ok?'#059669':'#dc2626'}"><i class="fas ${ok?'fa-circle-check':'fa-circle-xmark'}"></i></div><div class="mobile-detail-item-info"><div class="mobile-detail-item-name">${h.name||'Report'}</div><div class="mobile-detail-item-meta">${h.performed_at||h.created_at||''}</div></div><span class="mobile-detail-badge ${ok?'ok':'fail'}">${ok?'Pass':'Fail'}</span></div>`;
            }).join('');
        }
    }).catch(() => { document.getElementById('dd-loader').innerHTML = '<i class="fas fa-exclamation-circle"></i> Failed to load'; });
})();
</script>
@endpush
