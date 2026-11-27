@extends('auth.remoteqa-layout')
@section('title', 'Create an account')
@section('auth_variant', 'qa-auth-register')
@section('content')
    <div class="qa-selected-product"><img src="{{ asset($product === 'perfectlum' ? 'assets/remoteqa/perfectlum-official.svg' : 'assets/remoteqa/perfectchroma-official.svg') }}" alt="{{ $presentation['name'] }}"><a href="{{ url('signup') }}">Change product</a></div>
    <h1 id="auth-title">Create an account</h1>
    <p class="qa-description">{{ $presentation['description'] }}</p>
    @php($emailMethod = $emailMethod ?? false)
    @if(\App\Services\EmailAuthentication::enabled())
    <nav class="qa-auth-methods" aria-label="Registration method"><a href="{{ route('product.registration', ['product' => $product, 'method' => 'email']) }}" @if($emailMethod) aria-current="page" @endif>Email code</a><a href="{{ route('product.registration', ['product' => $product, 'method' => 'password']) }}" @if(!$emailMethod) aria-current="page" @endif>Password</a></nav>
    @endif
    @if ($errors->any())
        <div class="qa-error" role="alert"><strong>Please check your details.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="post" action="{{ route('product.registration.store', $product) }}" data-qa-register>
        @csrf
        <input type="hidden" name="auth_method" value="{{ $emailMethod ? 'email' : 'password' }}">
        <div class="qa-field-grid">
            <label class="qa-field"><span>Full name</span><input name="fullname" value="{{ old('fullname') }}" required maxlength="100" autocomplete="name"></label>
            <label class="qa-field"><span>Username</span><input name="username" value="{{ old('username') }}" required maxlength="100" autocomplete="username" autocapitalize="none" spellcheck="false"></label>
        </div>
        <label class="qa-field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}" placeholder="you@company.com" required maxlength="150" autocomplete="email"></label>
        @if(!$emailMethod)<div class="qa-field-grid">
            <label class="qa-field"><span>Password</span><input name="password" type="password" required minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="password-guidance"></label>
            <label class="qa-field"><span>Confirm password</span><input name="password_confirmation" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
        </div>
        <p class="qa-field-hint" id="password-guidance">Use at least 12 characters.</p>@endif
        <label class="qa-field"><span>Organization or facility</span><input name="facility_name" value="{{ old('facility_name') }}" required maxlength="100" autocomplete="organization"></label>
        <div class="qa-field-grid">
            <label class="qa-field"><span>First workgroup</span><input name="workgroup_name" value="{{ old('workgroup_name', 'Main Group') }}" required maxlength="100"></label>
            <label class="qa-field"><span>Timezone</span><select name="timezone" required data-timezone-auto="{{ old('timezone') === null ? 'true' : 'false' }}">@foreach (timezone_identifiers_list() as $timezone)<option value="{{ $timezone }}" @selected(old('timezone', 'UTC') === $timezone)>{{ str_replace('_', ' ', $timezone) }}</option>@endforeach</select></label>
        </div>
        <label class="qa-check qa-terms"><input name="tos" type="checkbox" value="1" required @checked(old('tos'))><span>I agree to the <a href="https://qubyx.com/company/terms/" target="_blank" rel="noopener noreferrer">Terms &amp; Conditions</a>.</span></label>
        <button type="submit" class="qa-primary">{{ $emailMethod ? 'Send verification code' : 'Create account' }}</button>
    </form>
    <p class="qa-hint">Product access starts after a separate, verified activation.</p>
    <p class="qa-switch">Already have a Qubyx RemoteQA account? <a href="{{ route('login', ['product' => $product]) }}">Sign in</a></p>
@endsection
