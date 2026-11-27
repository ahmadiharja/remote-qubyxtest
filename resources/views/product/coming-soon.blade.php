@extends('auth.remoteqa-layout')
@section('title', $brand['name'])
@section('auth_variant', 'qa-auth-choice')
@section('content')
    <span class="qa-coming-label">Coming soon</span>
    <h1 id="auth-title">{{ $brand['name'] }}</h1>
    <p class="qa-description">We're preparing the next version of this workspace.</p>
    <p class="qa-hint">Your existing account and saved data are retained. Access will open when the update is ready.</p>
    <p class="qa-switch"><a href="{{ session('id') ? url('workspaces') : url('signup') }}">{{ session('id') ? 'Choose a workspace' : 'Back to products' }}</a></p>
    @if(session('id'))<p class="qa-switch"><a href="{{ url('logout') }}">Sign out</a></p>@endif
@endsection
