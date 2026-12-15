@extends('auth.remoteqa-layout')
@section('title', 'Confirm sign out')
@section('content')
    <h1 id="auth-title">Sign out?</h1>
    <p class="qa-intro">You are still signed in. Choose Sign out to end this session.</p>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="qa-primary">Sign out</button>
    </form>
    <p class="qa-switch"><a href="{{ url('dashboard') }}">Return to dashboard</a></p>
@endsection
