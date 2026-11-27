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

    <a class="mobile-settings-back" href="{{ route('mobile.settings') }}">
        <i class="fas fa-arrow-left"></i> Settings
    </a>
    <h1 class="mobile-settings-title" style="margin-bottom:0.5rem;">Site Settings</h1>

    @if(session('success'))
    <div class="mobile-settings-alert success"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
    @endif

    <div class="mobile-settings-tabs">
        <div class="mobile-settings-tab {{ ($siteSettingsInitialTab??'branding')==='branding'?'active':'' }}" data-panel="branding">Branding</div>
        <div class="mobile-settings-tab {{ ($siteSettingsInitialTab??'')==='smtp'?'active':'' }}" data-panel="smtp">SMTP</div>
        @if(($mobileRole??'') === 'super')
        <div class="mobile-settings-tab {{ ($siteSettingsInitialTab??'')==='release'?'active':'' }}" data-panel="release">Release</div>
        @endif
    </div>

    <!-- Branding -->
    <div class="mobile-settings-tab-panel {{ ($siteSettingsInitialTab??'branding')==='branding'?'active':'' }}" id="panel-branding">
        <form method="POST" action="{{ route('mobile.settings.site') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="settings_action" value="branding">
            <div class="mobile-settings-form-section">
                <div class="mobile-settings-form-title">Branding</div>
                <div class="mobile-settings-field">
                    <label>Site Name</label>
                    <input type="text" name="site" value="{{ $siteSettingsData['Site name'] ?? '' }}" placeholder="Site name">
                </div>
                <div class="mobile-settings-field">
                    <label>Sender Name</label>
                    <input type="text" name="sender" value="{{ $smtpDetails?->sendername ?? '' }}" placeholder="Sender name">
                </div>
                <div class="mobile-settings-field">
                    <label>Sender Email</label>
                    <input type="email" name="email" value="{{ $smtpDetails?->senderemail ?? '' }}" placeholder="noreply@example.com">
                </div>
                <div class="mobile-settings-field">
                    <label>Site Logo</label>
                    <input type="file" name="site_logo" accept="image/*">
                </div>
            </div>
            <button type="submit" class="mobile-settings-save-btn">Save Branding</button>
        </form>
    </div>

    <!-- SMTP -->
    <div class="mobile-settings-tab-panel {{ ($siteSettingsInitialTab??'')==='smtp'?'active':'' }}" id="panel-smtp">
        <form method="POST" action="{{ route('mobile.settings.site') }}">
            @csrf
            <input type="hidden" name="settings_action" value="smtp">
            <div class="mobile-settings-form-section">
                <div class="mobile-settings-form-title">SMTP Delivery</div>
                <div class="mobile-settings-field"><label>Host</label><input type="text" name="host" value="{{ $smtpDetails?->host ?? '' }}" placeholder="smtp.example.com"></div>
                <div class="mobile-settings-field"><label>Port</label><input type="text" name="port" value="{{ $smtpDetails?->port ?? '' }}" placeholder="587"></div>
                <div class="mobile-settings-field"><label>Username</label><input type="text" name="username" value="{{ $smtpDetails?->username ?? '' }}" placeholder="SMTP username"></div>
                <div class="mobile-settings-field"><label>Password</label><input type="password" name="password" placeholder="SMTP password"></div>
                <div class="mobile-settings-field"><label>Sender Name</label><input type="text" name="sender_name" value="{{ $smtpDetails?->sendername ?? '' }}" placeholder="Sender name"></div>
                <div class="mobile-settings-field"><label>Sender Email</label><input type="email" name="sender_email" value="{{ $smtpDetails?->senderemail ?? '' }}" placeholder="noreply@example.com"></div>
            </div>
            <button type="submit" class="mobile-settings-save-btn">Save SMTP</button>
        </form>
    </div>

    @if(($mobileRole??'') === 'super')
    <div class="mobile-settings-tab-panel {{ ($siteSettingsInitialTab??'')==='release'?'active':'' }}" id="panel-release">
        <form method="POST" action="{{ route('mobile.settings.site') }}">
            @csrf
            <input type="hidden" name="settings_action" value="release">
            <div class="mobile-settings-form-section">
                <div class="mobile-settings-form-title">Build Release</div>
                <div class="mobile-settings-field"><label>Next Version</label><input type="text" name="next_version" placeholder="e.g. 2.1.0"></div>
                <div class="mobile-settings-field"><label>Release Notes</label><input type="text" name="comment" placeholder="What changed in this release?"></div>
            </div>
            <button type="submit" class="mobile-settings-save-btn" style="background:linear-gradient(135deg,#7c3aed,#8b5cf6);">Create Release</button>
        </form>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.mobile-settings-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        const p = this.dataset.panel;
        document.querySelectorAll('.mobile-settings-tab').forEach(t=>t.classList.remove('active'));
        document.querySelectorAll('.mobile-settings-tab-panel').forEach(p=>p.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('panel-'+p).classList.add('active');
    });
});
</script>
@endpush
