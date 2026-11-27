@extends('auth.remoteqa-layout')
@section('title', 'Reset password')
@section('content')
    <h1 id="auth-title">Reset password</h1>
    <p class="qa-description">Use at least 12 characters. A longer passphrase is welcome.</p>
    <form data-recovery-form data-mode="reset" method="post" action="{{ url('password/reset') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="qa-field" for="recovery-email"><span>Email</span><input id="recovery-email" name="email" type="email" value="{{ $email ?? '' }}" required maxlength="255" autocomplete="email"></label>
        <label class="qa-field" for="recovery-password"><span>New password</span></label>
        <div class="qa-password"><input id="recovery-password" name="password" type="password" required minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="password-hint"><button class="qa-reveal" type="button" data-reveal="recovery-password" aria-label="Show password" aria-pressed="false">Show</button></div>
        <p class="qa-hint" id="password-hint" title="Accented characters and emoji may use more than one byte.">Maximum length: 72 bytes.</p>
        <label class="qa-field" for="recovery-confirmation"><span>Confirm password</span></label>
        <div class="qa-password"><input id="recovery-confirmation" name="password_confirmation" type="password" required minlength="12" maxlength="72" autocomplete="new-password"><button class="qa-reveal" type="button" data-reveal="recovery-confirmation" aria-label="Show password confirmation" aria-pressed="false">Show</button></div>
        <p class="qa-error" role="alert" data-recovery-error hidden></p>
        <p class="qa-status" role="status" aria-live="polite" data-recovery-status hidden></p>
        <button type="submit" class="qa-primary">Update password</button>
    </form>
    <p class="qa-switch"><a href="{{ url('login') }}">Back to sign in</a></p>
    @include('auth.recovery-script')
@endsection
