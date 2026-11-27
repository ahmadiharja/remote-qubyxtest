@extends('auth.remoteqa-layout')
@section('title', $challenge ? 'Check your email' : 'Sign in with email')
@section('content')
    @include('auth.partials.email-code')
@endsection
