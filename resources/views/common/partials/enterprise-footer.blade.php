@php
    $enterpriseFooterVariant = $variant ?? 'workspace';
    $enterpriseFooterUser = view()->shared('user');
    $showPerfectLumSyncFooter = in_array($enterpriseFooterVariant, ['workspace', 'mobile'], true)
        && session('platform', 'perfectlum') === 'perfectlum'
        && $enterpriseFooterUser instanceof \App\Models\User
        && filled(session('id'))
        && (string) $enterpriseFooterUser->getKey() === (string) session('id');
    if ($showPerfectLumSyncFooter) {
        request()->attributes->set('perfectlum_sync_footer_rendered', true);
    }
@endphp
@if($showPerfectLumSyncFooter)
    @include('common.partials.sync-footer', [
        'syncFooterCredentials' => [
            'serverAddress' => url('/'),
            'username' => $enterpriseFooterUser->sync_user,
            'password' => $enterpriseFooterUser->sync_password_raw,
        ],
    ])
@else
@php
    $enterpriseFooterProduct = session('platform') === 'perfectchroma' ? 'PerfectChroma' : 'PerfectLum';
    $enterpriseFooterVersionPath = base_path('version.txt');
    $enterpriseFooterVersion = is_file($enterpriseFooterVersionPath)
        ? trim((string) file_get_contents($enterpriseFooterVersionPath))
        : '';
@endphp
<footer class="enterprise-footer enterprise-footer--{{ $enterpriseFooterVariant }}" aria-label="{{ __('Application information') }}">
    <div class="enterprise-footer-identity">
        <span class="enterprise-footer-brand">
            <img class="enterprise-footer-logo enterprise-footer-logo--light" src="{{ asset('assets/images/qubyx-black.png') }}" width="691" height="128" alt="QUBYX" decoding="async">
            <img class="enterprise-footer-logo enterprise-footer-logo--dark" src="{{ asset('assets/images/qubyx-logo.png') }}" width="1294" height="255" alt="QUBYX" decoding="async">
        </span>
        <span class="enterprise-footer-separator" aria-hidden="true">/</span>
        <span>{{ $enterpriseFooterProduct }} Remote Management</span>
    </div>
    <div class="enterprise-footer-details">
        <span>© {{ now()->year }} QUBYX</span>
        @if($enterpriseFooterVersion !== '')
            <span class="enterprise-footer-separator" aria-hidden="true">·</span>
            <span>{{ __('Version') }} {{ $enterpriseFooterVersion }}</span>
        @endif
        <span class="enterprise-footer-separator" aria-hidden="true">·</span>
        <a href="https://qubyx.com/company/terms/" target="_blank" rel="noopener noreferrer">{{ __('Terms & Conditions') }}</a>
    </div>
</footer>
@endif
