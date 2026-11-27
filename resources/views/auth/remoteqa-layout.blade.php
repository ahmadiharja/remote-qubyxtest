@php
    $brandService = app(\App\Services\Administration\ProductPresentation::class);
    $portalBrand = $brandService->brand('portal');
    $lumBrand = $brandService->brand('perfectlum');
    $chromaBrand = $brandService->brand('perfectchroma');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Sign in') · {{ $portalBrand['company'] }} {{ $portalBrand['name'] }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset($portalBrand['icon']) }}">
    <link rel="stylesheet" href="{{ asset('assets/remoteqa/auth-spa-20261019.css') }}?v=20261103-admin-1">
    <script src="{{ asset('assets/remoteqa/auth-spa-20261019.js') }}?v=20261103-recovery-1" defer></script>
    @if(config('email_otp.enabled'))<link rel="stylesheet" href="{{ asset('assets/remoteqa/auth-email-otp.css') }}?v=20261103-2">@endif
</head>
<body style="--qa-brand-accent: {{ $portalBrand['accent'] }}" class="remoteqa-auth @yield('auth_variant')">
    <main class="qa-layout">
        <aside class="qa-visual" aria-label="{{ $portalBrand['company'] }} {{ $portalBrand['name'] }}">
            <a class="qa-brand" href="{{ url('login') }}" aria-label="{{ $portalBrand['company'] }} {{ $portalBrand['name'] }} sign in">
                <img src="{{ asset($portalBrand['logo']) }}" width="691" height="128" alt="{{ $portalBrand['company'] }}"><span>{{ $portalBrand['name'] }}</span>
            </a>
            <div class="qa-visual-copy">
                <span class="qa-visual-label">DISPLAY MANAGEMENT PLATFORM</span>
                <h2>Every display,<br>in view.</h2>
                <p>Manage calibration, conformance, and workstation sync from one place.</p>
                <div class="qa-visual-products" aria-label="Supported products">
                    <img src="{{ asset($lumBrand['logo']) }}" width="702" height="137" alt="PerfectLum">
                    <img src="{{ asset($chromaBrand['logo']) }}" width="4723" height="741" alt="PerfectChroma">
                </div>
            </div>
        </aside>
        <div class="qa-content">
            <a class="qa-compact-brand" href="{{ url('login') }}" aria-label="{{ $portalBrand['company'] }} {{ $portalBrand['name'] }} sign in">
                <img src="{{ asset($brandService->configuration()['branding']['portal']['logo'] ?? 'assets/images/qubyx-black.png') }}" width="691" height="128" alt="{{ $portalBrand['company'] }}"><span>{{ $portalBrand['name'] }}</span>
            </a>
            <section class="qa-form-panel" aria-labelledby="auth-title">@yield('content')</section>
            <footer class="qa-footer">
                <span>© {{ now()->year }} {{ $portalBrand['company'] }}</span>
                <a href="https://qubyx.com/company/terms/" target="_blank" rel="noopener noreferrer">Terms &amp; Conditions</a>
            </footer>
        </div>
    </main>
</body>
</html>
