@extends('layouts.operations')
@php
    $hideOperationsHeading = true;
    $resultLabels = ['pass'=>'Passed','failed'=>'Failed','run_error'=>'Run error','no_result'=>'No result','not_applicable'=>'Not applicable'];
@endphp
@section('content')
@include('operations.partials.qa-evidence-overview')
@endsection
