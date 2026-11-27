<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Continue · QUBYX</title>
<style>body{background:#171b25;color:#f3f5f8;font:16px/1.6 system-ui,sans-serif;padding:32px}main{max-width:620px;margin:12vh auto;background:#252b38;border:1px solid #3a4351;border-radius:18px;padding:36px}a{color:#70c7ee}</style></head>
<body><main><p>QUBYX Remote · {{ $presentation['name'] }}</p><h1>Continue with your QUBYX account</h1>
<p>If this address is new, check your email to activate your account. If you already have an account, sign in to continue {{ $presentation['name'] }} activation.</p>
<p>Product access remains pending until QUBYX verifies a license, trial, or authorized grant.</p>
<a href="{{ route('login', ['product' => $product]) }}">Sign in to continue</a></main></body></html>
