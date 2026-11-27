@extends('auth.remoteqa-layout')
@section('title', 'Check your email')
@section('auth_variant', 'qa-auth-compact qa-auth-sent')
@section('content')
    <h1 id="auth-title">Check your email</h1>
    <p class="qa-description">If this address is new, check your email to activate your account. If you already have an account, sign in to continue {{ $presentation['name'] }} activation.</p>
    <p class="qa-notice">Product access remains pending until QUBYX verifies a license, trial, or authorized grant.</p>
    <a class="qa-primary" href="{{ route('login', ['product' => $product]) }}">Sign in to continue</a>
@endsection
