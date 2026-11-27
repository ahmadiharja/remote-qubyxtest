@extends('layouts.operations')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/dashboard-widgets.css') }}?v=20261102-2">
<div class="my-dashboard"><div class="md-detail-content">
<a href="{{ route('operations.my-dashboard') }}">{{ __('Back to My Dashboard') }}</a>
@include('operations.partials.widget-detail')
</div></div>
@endsection
