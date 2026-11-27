@extends('auth.remoteqa-layout')
@section('content')
    <h1 id="auth-title">Sign out?</h1>
    <p class="qa-intro">Your work and saved results will be kept.</p>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="qa-primary">Sign out</button>
    </form>
    <p class="qa-switch"><a href="{{ url('dashboard') }}">Return to dashboard</a></p>
@endsection
