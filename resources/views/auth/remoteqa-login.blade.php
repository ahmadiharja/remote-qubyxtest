@extends('auth.remoteqa-layout')
@section('title', 'Sign in')
@section('content')
    @if(\App\Services\EmailAuthentication::enabled() && request()->query('method') !== 'password')
        @include('auth.partials.email-code', ['purpose' => 'login', 'product' => null,
            'challenge' => app(\App\Services\EmailAuthentication::class)->context(request(), 'login')])
    @else
    <h1 id="auth-title">Sign in to {{ app(\App\Services\Administration\ProductPresentation::class)->brand('portal')['name'] }}</h1>
    <p class="qa-description">For PerfectLum and PerfectChroma.</p>
    @if (session('idle_logout_notice'))<p class="qa-notice" role="status">{{ session('idle_logout_notice') }}</p>@endif
    @php($access = app(\App\Services\Administration\Settings::class)->read())
    @if(\App\Services\EmailAuthentication::enabled() && $access['login_mode'] !== 'otp')
    <nav class="qa-auth-methods" aria-label="Sign-in method"><a href="{{ route('email-auth.login') }}">Email code</a><a href="{{ route('login', ['method' => 'password']) }}" aria-current="page">Password</a></nav>
    @endif
    @if($access['login_mode']!=='otp')
    <form method="post" action="{{ url('login') }}" data-qa-login>
        @csrf
        <label class="qa-field" for="login-email"><span>Email or username</span><input id="login-email" name="email" type="text" placeholder="you@company.com" required maxlength="255" autocomplete="username" autocapitalize="none" spellcheck="false"></label>
        <label class="qa-field" for="login-password"><span>Password</span></label>
        <div class="qa-password">
            <input id="login-password" name="password" type="password" placeholder="Enter your password" required maxlength="255" autocomplete="current-password">
            <button type="button" class="qa-reveal" data-reveal="login-password" aria-label="Show password" aria-pressed="false">Show</button>
        </div>
        <div class="qa-form-options"><label class="qa-check" for="login-remember"><input id="login-remember" type="checkbox" name="remember" value="1" aria-label="Remember me"> Remember me</label><a href="{{ url('forgot-password') }}">Forgot password?</a></div>
        <p class="qa-error" role="alert" data-login-error hidden></p>
        <p class="qa-status" role="status" data-login-status hidden></p>
        <button type="submit" class="qa-primary" data-login-submit>Sign in</button>
    </form>
    @endif
    @if(in_array($access['login_mode'],['both','otp']) && (!\App\Services\EmailAuthentication::enabled() || $access['login_mode']==='otp'))<p class="qa-switch"><a href="{{ \App\Services\EmailAuthentication::enabled() ? route('email-auth.login') : url('login/code') }}">Sign in with an email code →</a></p>@endif
    @if(\App\Services\EmailAuthentication::registrationEnabled())<p class="qa-switch">New here? <a href="{{ url('signup') }}">Create an account</a></p>
    @elseif(\App\Support\IntegrationSafety::enabled())<p class="qa-hint">Account registration is disabled in this staging environment.</p>
    @elseif($access['signup'])<p class="qa-switch">New here? <a href="{{ url('signup') }}">Create an account</a></p>@endif
    @endif
@endsection
