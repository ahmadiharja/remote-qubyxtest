@extends('auth.remoteqa-layout')
@section('title','Email sign-in code')
@section('auth_variant','qa-compact')
@section('content')
<h1 id="auth-title">Sign in with email</h1>
@if(session('code_notice'))<p class="qa-notice">{{ session('code_notice') }}</p>@endif
@if($errors->any())<p class="qa-error" role="alert">{{ $errors->first() }}</p>@endif
@if($challenge)<form method="post" action="{{ url('login/code/verify') }}">@csrf<label class="qa-field"><span>Six-digit code</span><input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code"></label><button class="qa-primary">Verify and sign in</button></form><p class="qa-description">Codes expire in 10 minutes and are valid only in this browser session.</p>@endif
<form method="post" action="{{ url('login/code') }}">@csrf<label class="qa-field"><span>Email address</span><input type="email" name="email" required autocomplete="email"></label><button class="qa-primary">{{ $challenge?'Send a new code':'Send sign-in code' }}</button></form><p class="qa-switch"><a href="{{ url('login') }}">Back to sign in</a></p>
@endsection
