@extends('mobile.layouts.app')

@push('head')
<style>

#mobile-main-content {
    padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
    background: radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
        linear-gradient(180deg, #f9fbfd 0%, #eef5fa 46%, #f8fafc 100%) !important;
}
.mobile-settings-screen {
    box-sizing: border-box; display: grid; gap: 0.64rem; align-content: start;
    width: min(100%, 440px); max-width: 100vw; min-height: calc(100vh - 5rem);
    padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;
}
.mobile-settings-title { margin:0; font-size: var(--type-page); line-height:1; font-weight: var(--type-weight-strong); letter-spacing:-0.065em; color:#111827; }
.mobile-settings-back { display:inline-flex; align-items:center; gap:0.4rem; font-size: var(--type-small); font-weight: var(--type-weight-strong); color:#0ea5e9; text-decoration:none; margin-bottom:0.25rem; }
.mobile-settings-section { padding:0.25rem 0 0.1rem; }
.mobile-settings-section-label { font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#94a3b8; text-transform:uppercase; letter-spacing:0.08em; padding:0 0.25rem; margin-bottom:0.35rem; }
.mobile-settings-item {
    display:flex; align-items:center; gap:0.75rem; padding:0.85rem 1rem;
    background:rgba(255,255,255,0.92); border:1px solid rgba(203,213,225,0.6);
    border-radius:0.9rem; margin-bottom:0.4rem; cursor:pointer; text-decoration:none;
    color:inherit; box-shadow:0 2px 8px rgba(15,23,42,0.04); transition:transform 150ms ease;
}
.mobile-settings-item:active { transform:scale(0.98); }
.mobile-settings-item-icon {
    width:2.2rem; height:2.2rem; border-radius:0.6rem; flex-shrink:0;
    display:flex; align-items:center; justify-content:center; font-size: var(--type-small);
}
.mobile-settings-item-body { flex:1; min-width:0; }
.mobile-settings-item-name { font-size: var(--type-small); font-weight: var(--type-weight-strong); color:#0f172a; }
.mobile-settings-item-desc { font-size: var(--type-caption); color:#64748b; margin-top:0.1rem; }
.mobile-settings-item-arrow { color:#cbd5e1; font-size: var(--type-caption); flex-shrink:0; }
.mobile-settings-form-section {
    padding:1rem; background:rgba(255,255,255,0.92); border:1px solid rgba(203,213,225,0.6);
    border-radius:0.9rem; box-shadow:0 2px 8px rgba(15,23,42,0.04); margin-bottom:0.6rem;
}
.mobile-settings-form-title { font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#94a3b8; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:0.75rem; }
.mobile-settings-field { margin-bottom:0.75rem; }
.mobile-settings-field label { display:block; font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#475569; margin-bottom:0.3rem; }
.mobile-settings-field input, .mobile-settings-field select {
    width:100%; padding:0.6rem 0.8rem; border:1px solid rgba(203,213,225,0.8);
    border-radius:0.65rem; background:#fff; font-size: var(--type-small); color:#0f172a;
    outline:none; box-sizing:border-box;
}
.mobile-settings-field input:focus, .mobile-settings-field select:focus { border-color:#0ea5e9; box-shadow:0 0 0 3px rgba(14,165,233,0.1); }
.mobile-settings-save-btn {
    width:100%; padding:0.75rem; border:none; border-radius:0.75rem;
    background:linear-gradient(135deg,#0284c7,#0ea5e9); color:#fff;
    font-size: var(--type-body); font-weight: var(--type-weight-strong); cursor:pointer; transition:transform 150ms ease;
}
.mobile-settings-save-btn:active { transform:scale(0.98); }
.mobile-settings-tabs { display:flex; gap:0.4rem; background:rgba(241,245,249,0.9); border-radius:0.9rem; padding:0.25rem; border:1px solid rgba(203,213,225,0.6); margin-bottom:0.5rem; }
.mobile-settings-tab { flex:1; text-align:center; padding:0.48rem 0.4rem; border-radius:0.65rem; font-size: var(--type-caption); font-weight: var(--type-weight-medium); color:#64748b; cursor:pointer; transition:all 160ms ease; }
.mobile-settings-tab.active { background:#fff; color:#0ea5e9; box-shadow:0 2px 8px rgba(14,165,233,0.15); }
.mobile-settings-tab-panel { display:none; }
.mobile-settings-tab-panel.active { display:block; }
.mobile-settings-alert { text-align:center; padding:0.75rem; border-radius:0.75rem; font-size: var(--type-small); font-weight: var(--type-weight-strong); margin-bottom:0.75rem; }
.mobile-settings-alert.success { background:rgba(16,185,129,0.1); color:#059669; border:1px solid rgba(16,185,129,0.2); }
.mobile-settings-alert.error { background:rgba(239,68,68,0.1); color:#dc2626; border:1px solid rgba(239,68,68,0.2); }

</style>
@endpush

@section('content')
<div class="mobile-settings-screen">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem;">
        <h1 class="mobile-settings-title">Settings</h1>
    </div>

    <div class="mobile-settings-section">
        <div class="mobile-settings-section-label">Admin Console</div>

        @if(in_array($mobileRole ?? '', ['super', 'admin']))
        <a class="mobile-settings-item" href="{{ route('mobile.settings.alerts') }}">
            <div class="mobile-settings-item-icon" style="background:rgba(245,158,11,0.1);color:#d97706"><i class="fas fa-bell"></i></div>
            <div class="mobile-settings-item-body">
                <div class="mobile-settings-item-name">Alert Settings</div>
                <div class="mobile-settings-item-desc">Recipients, thresholds, and SMTP delivery</div>
            </div>
            <div class="mobile-settings-item-arrow"><i class="fas fa-chevron-right"></i></div>
        </a>

        <a class="mobile-settings-item" href="{{ route('mobile.settings.application') }}">
            <div class="mobile-settings-item-icon" style="background:rgba(139,92,246,0.1);color:#7c3aed"><i class="fas fa-sliders"></i></div>
            <div class="mobile-settings-item-body">
                <div class="mobile-settings-item-name">Application Settings</div>
                <div class="mobile-settings-item-desc">Bulk workstation settings for the current scope</div>
            </div>
            <div class="mobile-settings-item-arrow"><i class="fas fa-chevron-right"></i></div>
        </a>
        @endif

        @if(($mobileRole ?? '') === 'super')
        <a class="mobile-settings-item" href="{{ route('mobile.settings.site') }}">
            <div class="mobile-settings-item-icon" style="background:rgba(14,165,233,0.1);color:#0ea5e9"><i class="fas fa-gear"></i></div>
            <div class="mobile-settings-item-body">
                <div class="mobile-settings-item-name">Site Settings</div>
                <div class="mobile-settings-item-desc">Branding, SMTP delivery, and release creation</div>
            </div>
            <div class="mobile-settings-item-arrow"><i class="fas fa-chevron-right"></i></div>
        </a>
        @endif
    </div>

    <div class="mobile-settings-section">
        <div class="mobile-settings-section-label">Account</div>
        <a class="mobile-settings-item" href="{{ route('mobile.profile.settings') }}">
            <div class="mobile-settings-item-icon" style="background:rgba(16,185,129,0.1);color:#059669"><i class="fas fa-user-pen"></i></div>
            <div class="mobile-settings-item-body">
                <div class="mobile-settings-item-name">Profile Settings</div>
                <div class="mobile-settings-item-desc">Edit name, email, password and credentials</div>
            </div>
            <div class="mobile-settings-item-arrow"><i class="fas fa-chevron-right"></i></div>
        </a>
    </div>

</div>
@endsection
