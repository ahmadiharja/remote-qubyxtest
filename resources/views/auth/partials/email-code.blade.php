@php
        $base = $product ? url('register/'.$product.'/email-code') : url('login/email');
        $change = $product ? route('product.registration', ['product' => $product, 'method' => 'email']) : route('email-auth.login', ['change' => 1]);
        $access = app(\App\Services\Administration\Settings::class)->read();
        $showCode = $challenge && !request()->boolean('change');
    @endphp
    <h1 id="auth-title">{{ $showCode ? 'Check your email' : 'Sign in to '.app(\App\Services\Administration\ProductPresentation::class)->brand('portal')['name'] }}</h1>
    @if(!$product && !$showCode)<p class="qa-description">For PerfectLum and PerfectChroma.</p>@endif
    @if(!$product && !$showCode && $access['login_mode'] !== 'otp')
    <nav class="qa-auth-methods" aria-label="Sign-in method"><a href="{{ route('email-auth.login') }}" aria-current="page">Email code</a><a href="{{ route('login', ['method' => 'password']) }}">Password</a></nav>
    @endif
    @if(session('idle_logout_notice'))<p class="qa-notice" role="status">{{ session('idle_logout_notice') }}</p>@endif
    @if(session('email_code_notice'))<p class="qa-notice" role="status">{{ session('email_code_notice') }}</p>@endif
    @if($errors->any())<p class="qa-error" role="alert">{{ $errors->first() }}</p>@endif
    @if($showCode)
        <p class="qa-otp-details">Enter the six-digit code sent to <strong>{{ $challenge['email'] }}</strong>.<span class="qa-otp-time">Valid for {{ config('email_otp.ttl_minutes') }} minutes in this browser.</span></p>
        <form method="post" action="{{ $base.'/verify' }}">
            @csrf
            <label class="qa-field"><span>Email code</span><input class="qa-otp-input" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required autocomplete="one-time-code" autofocus></label>
            <button class="qa-primary" type="submit">{{ $purpose === 'register' ? 'Verify and create account' : 'Verify and sign in' }}</button>
        </form>
        <div class="qa-otp-resend"><form method="post" action="{{ $base.'/resend' }}">@csrf<button type="submit" data-otp-resend="{{ $challenge['resend_at'] }}">Resend code</button></form><a href="{{ $change }}">Change email</a></div>
    @elseif(!$product)
        <form method="post" action="{{ route('email-auth.login') }}">
            @csrf
            <label class="qa-field"><span>Email address</span><input name="email" type="email" value="{{ old('email', $challenge['email'] ?? '') }}" placeholder="you@company.com" required maxlength="150" autocomplete="email" autocapitalize="none" spellcheck="false"></label>
            <p class="qa-field-hint">We'll email you a six-digit sign-in code.</p>
            <button class="qa-primary" type="submit">Send sign-in code</button>
        </form>
        @if(\App\Services\EmailAuthentication::registrationEnabled())<p class="qa-switch">New here? <a href="{{ url('signup') }}">Create an account</a></p>@endif
    @else
        <p class="qa-description">Complete your account details before requesting a code.</p><a class="qa-primary" href="{{ $change }}">Back to registration</a>
    @endif
    @if($showCode)<p class="qa-switch"><a href="{{ $product ? route('product.registration', ['product' => $product, 'method' => 'password']) : route('login', ['method' => 'password']) }}">{{ $product ? 'Register with a password' : 'Sign in with a password' }}</a></p>@endif
