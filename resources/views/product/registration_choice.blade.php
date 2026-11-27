@extends('auth.remoteqa-layout')
@section('title', 'Create an account')
@section('auth_variant', 'qa-auth-choice')
@section('content')
    <h1 id="auth-title">Create an account</h1>
    <p class="qa-description">Choose the product you use.</p>
    <nav class="qa-product-options" aria-label="Choose your product">
        <a class="qa-product-option" href="{{ route('product.registration', 'perfectlum') }}">
            <img src="{{ asset(app(\App\Services\Administration\ProductPresentation::class)->brand('perfectlum')['logo']) }}" width="702" height="137" alt="PerfectLum">
            <span>Medical display calibration<br>and quality assurance</span>
            <span class="qa-product-arrow" aria-hidden="true">→</span>
        </a>
        <a class="qa-product-option" href="{{ route('product.registration', 'perfectchroma') }}">
            <img src="{{ asset(app(\App\Services\Administration\ProductPresentation::class)->brand('perfectchroma')['logo']) }}" width="4723" height="741" alt="PerfectChroma">
            <span>Display calibration<br>and colour management</span>
            @if(!app(\App\Services\Administration\ProductPresentation::class)->available('perfectchroma'))<span class="qa-coming-label">Coming soon</span>@endif
            <span class="qa-product-arrow" aria-hidden="true">→</span>
        </a>
    </nav>
    <p class="qa-hint">Product access is activated after registration.</p>
    <p class="qa-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
