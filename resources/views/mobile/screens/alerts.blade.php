@extends('mobile.layouts.app')

@push('head')
<style>
#mobile-main-content {
    padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
    background: radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
        linear-gradient(180deg, #f9fbfd 0%, #eef5fa 46%, #f8fafc 100%) !important;
}
.mobile-alerts-screen {
    box-sizing: border-box; display: grid; gap: 0.64rem; align-content: start;
    width: min(100%, 440px); max-width: 100vw; min-height: calc(100vh - 5rem);
    padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;

    grid-template-columns: minmax(0, 1fr);}
.mobile-alerts-title { margin:0; font-size: var(--type-page); line-height:1; font-weight: var(--type-weight-strong); letter-spacing:-0.065em; color:#111827; }
.mobile-alerts-tabs {
    display:flex; gap:0.4rem; background:rgba(241,245,249,0.9); border-radius:0.9rem;
    padding:0.25rem; border:1px solid rgba(203,213,225,0.6);
}
.mobile-alerts-tab {
    flex:1; text-align:center; padding:0.48rem 0.4rem; border-radius:0.65rem;
    font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#64748b; cursor:pointer; transition:all 160ms ease; white-space:nowrap;
}
.mobile-alerts-tab.active { background:#fff; color:#0ea5e9; box-shadow:0 2px 8px rgba(14,165,233,0.15); }
.mobile-alerts-panel { display:none; }
.mobile-alerts-panel.active { display:block; }
.mobile-alert-item {
    display:flex; align-items:flex-start; gap:0.75rem; padding:0.9rem 1rem;
    background:rgba(255,255,255,0.92); border:1px solid rgba(203,213,225,0.6);
    border-radius:0.9rem; margin-bottom:0.5rem; cursor:pointer;
    box-shadow:0 2px 8px rgba(15,23,42,0.04); transition:transform 150ms ease;
}
.mobile-alert-item:active { transform:scale(0.98); }
.mobile-alert-item.unread { border-left:3px solid #0ea5e9; }
.mobile-alert-icon {
    width:2.2rem; height:2.2rem; border-radius:0.6rem;
    display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size: var(--type-small);
}
.mobile-alert-icon.info { background:rgba(14,165,233,0.1); color:#0ea5e9; }
.mobile-alert-icon.warning { background:rgba(245,158,11,0.1); color:#d97706; }
.mobile-alert-icon.danger { background:rgba(239,68,68,0.1); color:#dc2626; }
.mobile-alert-icon.success { background:rgba(16,185,129,0.1); color:#059669; }
.mobile-alert-body { flex:1; min-width:0; }
.mobile-alert-category { font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:0.1rem; }
.mobile-alert-title { font-size: var(--type-small); font-weight: var(--type-weight-strong); color:#0f172a; margin-bottom:0.2rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.mobile-alert-body-text { font-size: var(--type-caption); color:#64748b; line-height:1.4; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.mobile-alert-time { font-size: var(--type-caption); color:#94a3b8; font-weight: var(--type-weight-medium); margin-top:0.3rem; }
.mobile-alerts-empty { text-align:center; padding:3rem 1rem; color:#94a3b8; }
.mobile-alerts-empty i { font-size:2rem; margin-bottom:0.75rem; display:block; }
.mobile-alerts-empty p { font-size: var(--type-small); font-weight: var(--type-weight-strong); margin:0; }
.mobile-alerts-mark-all { display:flex; align-items:center; justify-content:flex-end; gap:0.5rem; margin-bottom:0.5rem; }
.mobile-alerts-mark-btn {
    padding:0.35rem 0.8rem; border-radius:0.6rem; border:1px solid rgba(203,213,225,0.8);
    background:rgba(255,255,255,0.9); font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#0ea5e9; cursor:pointer;
}
.mobile-alerts-row {
    min-width: 0; box-sizing: border-box;
    display:flex; align-items:center; gap:0.75rem; padding:0.8rem 1rem;
    background:rgba(255,255,255,0.92); border:1px solid rgba(203,213,225,0.6);
    border-radius:0.9rem; margin-bottom:0.5rem; box-shadow:0 2px 8px rgba(15,23,42,0.04);
}
.mobile-alerts-row-dot { width:0.6rem; height:0.6rem; border-radius:50%; flex-shrink:0; }
.mobile-alerts-row-info { flex:1; min-width:0; }
.mobile-alerts-row-name { font-size: var(--type-small); font-weight: var(--type-weight-strong); color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.mobile-alerts-row-meta { font-size: var(--type-caption); color:#64748b; margin-top:0.1rem; }
.mobile-alerts-badge { display:inline-flex; align-items:center; padding:0.15rem 0.45rem; border-radius:999px; font-size: var(--type-caption); font-weight: var(--type-weight-medium); }
.mobile-alerts-badge.danger { background:rgba(239,68,68,0.1); color:#dc2626; }
.mobile-alerts-badge.warning { background:rgba(245,158,11,0.1); color:#d97706; }
.mobile-alerts-loader { text-align:center; padding:2rem; color:#94a3b8; font-size: var(--type-small); }
</style>
@endpush

@section('content')
<div class="mobile-alerts-screen">

    <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:0.5rem;">
        <h1 class="mobile-alerts-title">Alerts</h1>
    </div>

    <div class="mobile-alerts-tabs">
        <div class="mobile-alerts-tab {{ ($initialAlertsView ?? 'displays') === 'displays' ? 'active' : '' }}" data-panel="displays"><i class="fas fa-display"></i> Displays</div>
        <div class="mobile-alerts-tab {{ ($initialAlertsView ?? '') === 'connections' ? 'active' : '' }}" data-panel="connections"><i class="fas fa-wifi"></i> Connections</div>
        <div class="mobile-alerts-tab {{ ($initialAlertsView ?? '') === 'inbox' ? 'active' : '' }}" data-panel="inbox"><i class="fas fa-bell"></i> Inbox</div>
    </div>

    <div class="mobile-alerts-panel {{ ($initialAlertsView ?? 'displays') === 'displays' ? 'active' : '' }}" id="panel-displays">
        <div class="mobile-alerts-loader" id="displays-loader"><div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading displays…') }}">{{ __('Loading displays…') }}</div></div>
        <div id="displays-list"></div>
    </div>

    <div class="mobile-alerts-panel {{ ($initialAlertsView ?? '') === 'connections' ? 'active' : '' }}" id="panel-connections">
        <div class="mobile-alerts-loader" id="connections-loader"><div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading connections…') }}">{{ __('Loading connections…') }}</div></div>
        <div id="connections-list"></div>
    </div>

    <div class="mobile-alerts-panel {{ ($initialAlertsView ?? '') === 'inbox' ? 'active' : '' }}" id="panel-inbox">
        <div class="mobile-alerts-mark-all">
            <button class="mobile-alerts-mark-btn" onclick="mobileAlertsMarkAll()">Mark all read</button>
        </div>
        <div class="mobile-alerts-loader" id="inbox-loader"><div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading notifications…') }}">{{ __('Loading notifications…') }}</div></div>
        <div id="inbox-list"></div>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function() {
    const initialPanel = '{{ $initialAlertsView ?? "displays" }}';
    const loaded = {};

    document.querySelectorAll('.mobile-alerts-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            const panel = this.dataset.panel;
            document.querySelectorAll('.mobile-alerts-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.mobile-alerts-panel').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('panel-' + panel).classList.add('active');
            if (!loaded[panel]) loadPanel(panel);
        });
    });

    function loadPanel(p) { loaded[p] = true; if(p==='displays') loadDisplays(); else if(p==='connections') loadConnections(); else loadInbox(); }

    function iconClass(sev) {
        return {warning:'fa-triangle-exclamation',danger:'fa-circle-xmark',success:'fa-circle-check'}[sev] || 'fa-bell';
    }

    function loadDisplays() {
        fetch('/api/displays-failed').then(r=>r.json()).then(data => {
            document.getElementById('displays-loader').style.display='none';
            const items = data.data || data || [];
            const list = document.getElementById('displays-list');
            if (!items.length) { list.innerHTML='<div class="mobile-alerts-empty"><i class="fas fa-circle-check" style="color:#10b981"></i><p>No displays require attention</p></div>'; return; }
            list.innerHTML = items.map(d => `<div class="mobile-alerts-row"><div class="mobile-alerts-row-dot" style="background:#ef4444"></div><div class="mobile-alerts-row-info"><div class="mobile-alerts-row-name">${d.displayName||'Display'}</div><div class="mobile-alerts-row-meta">${d.wsName||d.facName||''}</div></div><span class="mobile-alerts-badge danger">Issue</span></div>`).join('');
        }).catch(() => { document.getElementById('displays-loader').innerHTML='<i class="fas fa-exclamation-circle"></i> Failed to load'; });
    }

    function loadConnections() {
        fetch('/api/client-monitor').then(r=>r.json()).then(mon => {
            document.getElementById('connections-loader').style.display='none';
            const s = mon.summary || {};
            const list = document.getElementById('connections-list');
            list.innerHTML = `<div style="padding:4px 0">
              <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #f1f5f9"><span style="color:#64748b;font-size: var(--type-small)">Workstations Online</span><strong style="font-size: var(--type-body);color:#10b981">${s.workstations_online||0} <span style="color:#94a3b8;font-weight: var(--type-weight-regular)">/ ${s.workstations_total||0}</span></strong></div>
              <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #f1f5f9"><span style="color:#64748b;font-size: var(--type-small)">Workstations Offline</span><strong style="font-size:14px;color:${(s.workstations_offline||0)>0?'#f59e0b':'#10b981'}">${s.workstations_offline||0}</strong></div>
              <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #f1f5f9"><span style="color:#64748b;font-size: var(--type-small)">Displays Connected</span><strong style="font-size: var(--type-body);color:#10b981">${s.displays_connected||0} <span style="color:#94a3b8;font-weight: var(--type-weight-regular)">/ ${s.displays_total||0}</span></strong></div>
              <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #f1f5f9"><span style="color:#64748b;font-size: var(--type-small)">Displays Disconnected</span><strong style="font-size:14px;color:${(s.displays_disconnected||0)>0?'#f59e0b':'#10b981'}">${s.displays_disconnected||0}</strong></div>
              <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0"><span style="color:#64748b;font-size: var(--type-small)">Displays Failed</span><strong style="font-size:14px;color:${(s.displays_failed||0)>0?'#ef4444':'#10b981'}">${s.displays_failed||0}</strong></div>
            </div>`;
        }).catch(() => { document.getElementById('connections-loader').innerHTML='<i class="fas fa-exclamation-circle"></i> Failed to load'; });
    }

    function loadInbox() {
        fetch('/api/notifications?context=mobile&filter=all&limit=20').then(r=>r.json()).then(data => {
            document.getElementById('inbox-loader').style.display='none';
            const items = data.data || [];
            const list = document.getElementById('inbox-list');
            if (!items.length) { list.innerHTML='<div class="mobile-alerts-empty"><i class="fas fa-bell"></i><p>No notifications</p></div>'; return; }
            list.innerHTML = items.map(n => `<div class="mobile-alert-item ${n.read?'':'unread'}" onclick="mobileAlertRead('${n.id}',this,'${n.url||''}')"><div class="mobile-alert-icon ${n.severity||'info'}"><i class="fas ${iconClass(n.severity)}"></i></div><div class="mobile-alert-body"><div class="mobile-alert-category">${n.category||'Notification'}</div><div class="mobile-alert-title">${n.title||''}</div><div class="mobile-alert-body-text">${n.body||''}</div><div class="mobile-alert-time">${n.relativeTime||''}</div></div></div>`).join('');
        }).catch(() => { document.getElementById('inbox-loader').innerHTML='<i class="fas fa-exclamation-circle"></i> Failed to load'; });
    }

    window.mobileAlertRead = function(id, el, url) {
        const csrf = document.querySelector('meta[name=csrf-token]')?.content||'';
        fetch('/api/notifications/'+id+'/read', {method:'POST',headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}})
            .then(() => { el.classList.remove('unread'); if(url && url !== 'null') window.location.href=url; });
    };

    window.mobileAlertsMarkAll = function() {
        const csrf = document.querySelector('meta[name=csrf-token]')?.content||'';
        fetch('/api/notifications/read-all', {method:'POST',headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}})
            .then(() => { document.querySelectorAll('.mobile-alert-item').forEach(i=>i.classList.remove('unread')); });
    };

    loadPanel(initialPanel);
})();
</script>
@endpush
