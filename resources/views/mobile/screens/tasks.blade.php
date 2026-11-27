@extends('mobile.layouts.app')

@push('head')
<style>
#mobile-main-content {
    padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
    background: radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
        linear-gradient(180deg, #f9fbfd 0%, #eef5fa 46%, #f8fafc 100%) !important;
}
.mobile-tasks-screen {
    box-sizing: border-box; display: grid; gap: 0.64rem; align-content: start;
    width: min(100%, 440px); max-width: 100vw; min-height: calc(100vh - 5rem);
    padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;

    grid-template-columns: minmax(0, 1fr);}
.mobile-tasks-title { margin:0; font-size: var(--type-page); line-height:1; font-weight: var(--type-weight-strong); letter-spacing:-0.065em; color:#111827; }
.mobile-tasks-tabs {
    display:flex; gap:0.4rem; background:rgba(241,245,249,0.9); border-radius:0.9rem;
    padding:0.25rem; border:1px solid rgba(203,213,225,0.6);
}
.mobile-tasks-tab {
    flex:1; text-align:center; padding:0.48rem 0.4rem; border-radius:0.65rem;
    font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#64748b; cursor:pointer; transition:all 160ms ease;
}
.mobile-tasks-tab.active { background:#fff; color:#0ea5e9; box-shadow:0 2px 8px rgba(14,165,233,0.15); }
.mobile-tasks-panel { display:none; }
.mobile-tasks-panel.active { display:block; }
.mobile-task-card {
    display:flex; align-items:flex-start; gap:0.75rem; padding:0.9rem 1rem;
    background:rgba(255,255,255,0.92); border:1px solid rgba(203,213,225,0.6);
    border-radius:0.9rem; margin-bottom:0.5rem; box-shadow:0 2px 8px rgba(15,23,42,0.04);
    transition:transform 150ms ease;
}
.mobile-task-card:active { transform:scale(0.98); }
.mobile-task-dot { width:0.55rem; height:0.55rem; border-radius:50%; flex-shrink:0; margin-top:0.35rem; }
.mobile-task-body { flex:1; min-width:0; }
.mobile-task-name { font-size: var(--type-small); font-weight: var(--type-weight-strong); color:#0f172a; margin-bottom:0.2rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.mobile-task-display { font-size: var(--type-caption); color:#64748b; margin-bottom:0.15rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.mobile-task-date { font-size: var(--type-caption); color:#94a3b8; }
.mobile-task-badge { display:inline-flex; align-items:center; padding:0.15rem 0.5rem; border-radius:999px; font-size: var(--type-caption); font-weight: var(--type-weight-medium); flex-shrink:0; }
.mobile-task-badge.due { background:rgba(239,68,68,0.1); color:#dc2626; }
.mobile-task-badge.scheduled { background:rgba(14,165,233,0.1); color:#0ea5e9; }
.mobile-task-badge.cal { background:rgba(139,92,246,0.1); color:#7c3aed; }
.mobile-tasks-empty { text-align:center; padding:3rem 1rem; color:#94a3b8; }
.mobile-tasks-empty i { font-size:2rem; margin-bottom:0.75rem; display:block; }
.mobile-tasks-empty p { font-size: var(--type-small); font-weight: var(--type-weight-strong); margin:0; }
.mobile-tasks-loader { text-align:center; padding:2rem; color:#94a3b8; font-size: var(--type-small); }
</style>
@endpush

@section('content')
<div class="mobile-tasks-screen">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem;">
        <h1 class="mobile-tasks-title">Tasks</h1>
    </div>

    <div class="mobile-tasks-tabs">
        <div class="mobile-tasks-tab {{ ($initialTaskView??'due')==='due'?'active':'' }}" data-panel="due"><i class="fas fa-clock"></i> Due</div>
        <div class="mobile-tasks-tab {{ ($initialTaskView??'')==='scheduled'?'active':'' }}" data-panel="scheduled"><i class="fas fa-calendar"></i> Scheduled</div>
        <div class="mobile-tasks-tab {{ ($initialTaskView??'')==='calibrate'?'active':'' }}" data-panel="calibrate"><i class="fas fa-sliders"></i> Calibrate</div>
    </div>

    <div class="mobile-tasks-panel {{ ($initialTaskView??'due')==='due'?'active':'' }}" id="panel-due">
        <div class="mobile-tasks-loader" id="due-loader"><div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading due tasks…') }}">{{ __('Loading due tasks…') }}</div></div>
        <div id="due-list"></div>
    </div>

    <div class="mobile-tasks-panel {{ ($initialTaskView??'')==='scheduled'?'active':'' }}" id="panel-scheduled">
        <div class="mobile-tasks-loader" id="scheduled-loader"><div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading scheduled tasks…') }}">{{ __('Loading scheduled tasks…') }}</div></div>
        <div id="scheduled-list"></div>
    </div>

    <div class="mobile-tasks-panel {{ ($initialTaskView??'')==='calibrate'?'active':'' }}" id="panel-calibrate">
        <div class="mobile-tasks-loader" id="calibrate-loader"><div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading calibration tasks…') }}">{{ __('Loading calibration tasks…') }}</div></div>
        <div id="calibrate-list"></div>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function() {
    const initialPanel = '{{ $initialTaskView ?? "due" }}';
    const loaded = {};

    document.querySelectorAll('.mobile-tasks-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            const p = this.dataset.panel;
            document.querySelectorAll('.mobile-tasks-tab').forEach(t=>t.classList.remove('active'));
            document.querySelectorAll('.mobile-tasks-panel').forEach(p=>p.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('panel-'+p).classList.add('active');
            if (!loaded[p]) { loaded[p]=true; loadPanel(p); }
        });
    });

    function taskCard(t, type) {
        const color = type==='due'?'#ef4444':type==='calibrate'?'#7c3aed':'#0ea5e9';
        const badge = type==='due'?'due':type==='calibrate'?'cal':'scheduled';
        const label = type==='due'?'Due':type==='calibrate'?'Calibrate':'Scheduled';
        return `<div class="mobile-task-card">
            <div class="mobile-task-dot" style="background:${color}"></div>
            <div class="mobile-task-body">
                <div class="mobile-task-name">${t.displayName||t.taskName||'Task'}</div>
                <div class="mobile-task-display">${t.display_name||t.display||''}</div>
                <div class="mobile-task-date">${t.due_date||t.scheduled_at||t.date||''}</div>
            </div>
            <span class="mobile-task-badge ${badge}">${label}</span>
        </div>`;
    }

    function loadPanel(p) {
        const url = p==='calibrate' ? '/api/calibration-tasks' : '/api/due-tasks' + (p==='scheduled'?'?view=scheduled':'');
        fetch(url).then(r=>r.json()).then(data => {
            document.getElementById(p+'-loader').style.display='none';
            const items = data.data||data||[];
            const list = document.getElementById(p+'-list');
            if (!items.length) { list.innerHTML='<div class="mobile-tasks-empty"><i class="fas fa-calendar-check"></i><p>No tasks found</p></div>'; return; }
            list.innerHTML = items.map(t=>taskCard(t,p)).join('');
        }).catch(() => { document.getElementById(p+'-loader').innerHTML='<i class="fas fa-exclamation-circle"></i> Failed to load'; });
    }

    loaded[initialPanel] = true;
    loadPanel(initialPanel);
})();
</script>
@endpush
