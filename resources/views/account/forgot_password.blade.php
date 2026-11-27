@extends('auth.remoteqa-layout')
@section('title', 'Forgot password')
@section('auth_variant', 'qa-auth-recovery')
@section('content')
    <h1 id="auth-title">Forgot password</h1>
    <p class="qa-description">Enter your account email or username. We'll send you a reset link.</p>
    <form data-recovery-form data-mode="request" method="post" action="{{ url('reset-password/email') }}">
        @csrf
        <label class="qa-field" for="recovery-email"><span>Email or username</span><input id="recovery-email" name="email" type="text" placeholder="Email or username" required maxlength="255" autocomplete="username" autocapitalize="none" spellcheck="false"></label>
        <p class="qa-error" role="alert" data-recovery-error hidden></p>
        <p class="qa-status" role="status" aria-live="polite" data-recovery-status hidden></p>
        <button type="submit" class="qa-primary">Send reset link</button>
    </form>
    <p class="qa-switch"><a href="{{ url('login') }}">Back to sign in</a></p>
@endsection
