<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $presentation['name'] }} · QUBYX account</title>
    @vite('resources/css/app.css')
    <style>
        :root { color-scheme: dark; --accent: {{ $product === 'perfectchroma' ? '#f5b672' : '#70c7ee' }}; }
        body { margin: 0; min-height: 100vh; background: #171b25; color: #f3f5f8; font: 16px/1.5 system-ui, sans-serif; }
        main { width: min(100% - 32px, 920px); margin: 48px auto; display: grid; gap: 36px; grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr); }
        .intro { padding: 24px 0; } .eyebrow { color: var(--accent); font-size: 12px; font-weight: 700; letter-spacing: .18em; text-transform: uppercase; }
        h1 { font-size: clamp(32px, 5vw, 54px); line-height: 1.08; margin: 18px 0; letter-spacing: -.04em; }
        .intro p, .fine { color: #bbc2cf; } .card { background: #252b38; border: 1px solid #3a4351; border-radius: 20px; padding: 30px; }
        .field { display: block; margin: 0 0 16px; } .field span { display: block; margin-bottom: 6px; font-size: 14px; }
        input { box-sizing: border-box; width: 100%; padding: 12px 13px; color: #fff; background: #151a23; border: 1px solid #596273; border-radius: 9px; font: inherit; }
        input:focus-visible, a:focus-visible, button:focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
        button { width: 100%; margin-top: 8px; border: 0; border-radius: 9px; padding: 14px; color: #151a23; background: var(--accent); font: inherit; font-weight: 700; cursor: pointer; }
        a { color: var(--accent); } .errors { color: #ffb4b4; background: #4b2631; border-radius: 9px; padding: 12px 16px; }
        @media (max-width: 760px) { main { grid-template-columns: 1fr; margin: 20px auto; gap: 10px; } .card { padding: 22px; } }
    </style>
</head>
<body>
<main>
    <section class="intro" aria-labelledby="registration-title">
        <div class="eyebrow">QUBYX Remote · {{ $presentation['name'] }}</div>
        <h1 id="registration-title">Create your QUBYX account</h1>
        <p>{{ $presentation['description'] }}</p>
        <p>{{ $presentation['audience'] }}</p>
        <p class="fine">Your account is free. Product access starts after a separate, verified activation. Registration here does not activate {{ $presentation['name'] }} Remote.</p>
        <p>Already have a QUBYX account? <a href="{{ route('login', ['product' => $product]) }}">Sign in to continue</a>.</p>
    </section>
    <section class="card" aria-label="Account registration">
        @if ($errors->any())
            <div class="errors" role="alert">Please check the form details. If you already have an account, sign in to continue.</div>
        @endif
        <form method="post" action="{{ route('product.registration.store', $product) }}">
            @csrf
            <label class="field"><span>Full name</span><input name="fullname" value="{{ old('fullname') }}" required maxlength="100" autocomplete="name"></label>
            <label class="field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email"></label>
            <label class="field"><span>Username</span><input name="username" value="{{ old('username') }}" required maxlength="100" autocomplete="username"></label>
            <label class="field"><span>Password</span><input name="password" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
            <label class="field"><span>Confirm password</span><input name="password_confirmation" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
            <label class="field"><span>Organization or facility</span><input name="facility_name" value="{{ old('facility_name') }}" required maxlength="100"></label>
            <label class="field"><span>First workgroup</span><input name="workgroup_name" value="{{ old('workgroup_name') }}" required maxlength="100"></label>
            <label class="field"><span>Timezone (IANA)</span><input name="timezone" value="{{ old('timezone', 'UTC') }}" required maxlength="100" placeholder="Asia/Jakarta"></label>
            <label class="field"><input name="tos" type="checkbox" value="1" required style="width:auto;margin-right:8px" {{ old('tos') ? 'checked' : '' }}>I agree to the <a href="https://qubyx.com/en/terms-conditions" target="_blank" rel="noopener noreferrer">terms and conditions</a>.</label>
            <button type="submit">Create account</button>
        </form>
    </section>
</main>
</body>
</html>
