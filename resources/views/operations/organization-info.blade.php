@extends('layouts.operations')
@section('heading-actions')
@if($isSuper && $facilities->count() > 1)
<div class="orgx-toolbar">
    <form method="get" action="{{ route('organization.info') }}" class="orgx-switcher" data-organization-filter>
        <label><span class="op-label">{{ __('Organization') }}</span><select class="op-input orgx-switcher-select" name="facility_id">@foreach($facilities as $option)<option value="{{ $option->id }}" @selected($facility && $facility->id === $option->id)>{{ $option->name ?: 'Facility #'.$option->id }}</option>@endforeach</select></label>
        <button class="op-btn op-btn-primary" type="submit">{{ __('View organization') }}</button>
    </form>
</div>
@endif
@endsection
@section('content')
<div class="orgx-page">
    <section class="op-panel orgx-hero" aria-labelledby="organization-details-title">
        @if($facility)
        @php($initials = collect(preg_split('/\s+/', trim($facility->name ?? '')))->filter()->take(2)->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '•')
        <div class="orgx-summary-main">
            <div class="orgx-identity">
                <span class="orgx-avatar" aria-hidden="true">{{ $initials }}</span>
                <div class="orgx-identity-text">
                    <h2 id="organization-details-title" class="orgx-name">{{ $facility->name ?: 'Facility #'.$facility->id }}</h2>
                    <p class="op-muted mt-1">{{ $facility->location ?: __('Location not set') }} · {{ $facility->timezone ?: 'UTC' }}</p>
                </div>
            </div>
            <div class="orgx-stats">
                @foreach(['workgroups' => 'Workgroups', 'workstations' => 'Workstations', 'displays' => 'Displays'] as $key => $label)
                <div class="orgx-stat"><p class="tabular-nums">{{ $counts[$key] }}</p><span>{{ __($label) }}</span></div>
                @endforeach
            </div>
        </div>
        <div class="orgx-summary-footer">
            <div class="orgx-status">
                @if(($connection['state'] ?? 'unknown') === 'recent')
                <span class="orgx-pill orgx-pill-recent"><span class="orgx-dot" aria-hidden="true"></span>{{ __('Connected') }}</span>
                <p class="op-muted">{{ __('Last contact :date', ['date' => $connection['seen_display']]) }}</p>
                @elseif(($connection['state'] ?? 'unknown') === 'stale')
                <span class="orgx-pill orgx-pill-stale"><span class="orgx-dot" aria-hidden="true"></span>{{ __('Stale') }}</span>
                <p class="op-muted">{{ __('Last contact :date', ['date' => $connection['seen_display']]) }}</p>
                @else
                <span class="orgx-pill orgx-pill-idle"><span class="orgx-dot" aria-hidden="true"></span>{{ __('Not configured') }}</span>
                <p class="op-muted">{{ __('No client has connected yet') }}</p>
                @endif
            </div>
            <a class="orgx-hierarchy-link" href="{{ route('organization.hierarchy') }}">{{ __('Explore hierarchy') }}<i data-lucide="arrow-up-right" class="h-3.5 w-3.5" aria-hidden="true"></i></a>
        </div>
        @else
        <h2 id="organization-details-title" class="op-card-title">{{ __('Organization') }}</h2>
        <p class="op-muted mt-3">{{ __('No organization is available for this account.') }}</p>
        @endif
    </section>
    <section class="op-panel orgx-setup" aria-labelledby="client-setup-title">
        <h2 id="client-setup-title" class="orgx-section-title">{{ __('Client setup') }}</h2>
        <div class="orgx-installer">
            <x-product-illustration kind="client" class="orgx-installer-art" />
            <div class="orgx-installer-copy">
                <h3 class="op-card-title">{{ __('PerfectLum client') }}</h3>
                <p class="op-muted mt-1">{{ __('Windows · macOS') }}</p>
            </div>
            <a class="op-btn op-btn-primary" href="https://qubyx.com/downloads/" target="_blank" rel="noopener noreferrer" title="{{ __('Open QUBYX downloads') }}" aria-label="{{ __('Get the PerfectLum installer from QUBYX (opens in a new tab)') }}">
                <i data-lucide="download" class="h-4 w-4" aria-hidden="true"></i>{{ __('Get installer') }}
            </a>
        </div>
        @php($hasClientCredentials = filled($currentUser->sync_user) || filled($currentUser->sync_password_raw))
        <div class="orgx-connection">
            <div class="orgx-connection-heading">
                <div>
                    <h3 class="op-card-title">{{ __('Connection details') }}</h3>
                    <p class="op-muted mt-1">{{ __('Your account credentials') }}</p>
                </div>
                @if($hasClientCredentials)
                <a class="op-link" href="{{ url('profile-settings') }}">{{ __('Manage credentials') }}</a>
                @endif
            </div>
            <div class="orgx-connection-fields" data-credentials="{{ $hasClientCredentials ? 'configured' : 'missing' }}">
                <div class="orgx-field orgx-server-field">
                    <label class="op-label" for="org-server-url">{{ __('Server address') }}</label>
                    <div class="orgx-copyrow">
                        <input id="org-server-url" class="op-input orgx-mono" type="text" value="{{ url('/') }}" readonly autocomplete="off">
                        <button class="op-btn shrink-0" type="button" onclick="copy_field('#org-server-url')" aria-label="{{ __('Copy server address') }}">{{ __('Copy') }}</button>
                    </div>
                </div>
                @if($hasClientCredentials)
                <div class="orgx-field">
                    <label class="op-label" for="org-remote-username">{{ __('Username') }}</label>
                    @if($currentUser->sync_user)
                    <div class="orgx-copyrow">
                        <input id="org-remote-username" class="op-input orgx-mono" type="text" value="{{ $currentUser->sync_user }}" readonly autocomplete="off">
                        <button class="op-btn shrink-0" type="button" onclick="copy_field('#org-remote-username')" aria-label="{{ __('Copy username') }}">{{ __('Copy') }}</button>
                    </div>
                    @else
                    <input id="org-remote-username" class="op-input orgx-mono" type="text" placeholder="{{ __('No username configured') }}" readonly autocomplete="off">
                    @endif
                </div>
                <div class="orgx-field">
                    <label class="op-label" for="organization-remote-password">{{ __('Sync password') }}</label>
                    @if($currentUser->sync_password_raw)
                    <div class="orgx-copyrow">
                        <output id="organization-remote-password" class="op-input orgx-mono flex items-center" data-sync-secret="{{ $currentUser->sync_password_raw }}">••••••••••••</output>
                        <button class="op-btn shrink-0" type="button" aria-controls="organization-remote-password" aria-pressed="false" aria-label="{{ __('Show password') }}" data-show="{{ __('Show') }}" data-hide="{{ __('Hide') }}" data-show-label="{{ __('Show password') }}" data-hide-label="{{ __('Hide password') }}" onclick="const field=document.getElementById('organization-remote-password'); const reveal=this.getAttribute('aria-pressed')==='false'; field.textContent=reveal?field.dataset.syncSecret:'••••••••••••'; this.textContent=reveal?this.dataset.hide:this.dataset.show; this.setAttribute('aria-pressed',String(reveal)); this.setAttribute('aria-label',reveal?this.dataset.hideLabel:this.dataset.showLabel);">{{ __('Show') }}</button>
                        <button class="op-btn shrink-0" type="button" onclick="navigator.clipboard.writeText(document.getElementById('organization-remote-password').dataset.syncSecret).then(() => notify('success', 'Copied to clipboard'))" aria-label="{{ __('Copy password') }}">{{ __('Copy') }}</button>
                    </div>
                    @else
                    <output id="organization-remote-password" class="op-input orgx-mono flex items-center">{{ __('No password configured') }}</output>
                    @endif
                </div>
                @else
                <div class="orgx-credentials-empty">
                    <span class="orgx-empty-icon" aria-hidden="true"><i data-lucide="key-round" class="h-4 w-4"></i></span>
                    <div>
                        <h4 class="op-card-title">{{ __('Credentials not configured') }}</h4>
                        <p class="op-muted mt-1">{{ __('Add a username and password in your profile.') }}</p>
                    </div>
                    <a class="op-btn" href="{{ url('profile-settings') }}">{{ __('Set up credentials') }}<i data-lucide="arrow-up-right" class="h-3.5 w-3.5" aria-hidden="true"></i></a>
                </div>
                @endif
            </div>
            @if($hasClientCredentials && (blank($currentUser->sync_user) || blank($currentUser->sync_password_raw)))
            <p class="op-muted mt-3">{{ __('Complete your credentials in your profile.') }}</p>
            @endif
        </div>
        <p class="orgx-setup-note op-muted"><i data-lucide="info" class="h-4 w-4 shrink-0" aria-hidden="true"></i><span>{{ __('Enable Remote Management in PerfectLum, then enter these details.') }}</span></p>
    </section>
</div>
<script>
(() => {
    const form = document.querySelector('[data-organization-filter]');
    if (!form) return;
    let navigating = false;
    form.addEventListener('submit', async event => {
        if (typeof window.PerfectlumDesktopNavigate !== 'function') return;
        event.preventDefault();
        if (navigating) return;
        navigating = true;
        const button = event.submitter;
        if (button) button.disabled = true;
        form.setAttribute('aria-busy', 'true');
        const target = new URL(form.action, window.location.href);
        target.search = new URLSearchParams(new FormData(form)).toString();
        try {
            await window.PerfectlumDesktopNavigate(target.toString(), { push: true });
        } catch (error) {
            window.location.assign(target.toString());
        } finally {
            navigating = false;
            form.removeAttribute('aria-busy');
            if (button) button.disabled = false;
        }
    });
})();
</script>
@endsection
