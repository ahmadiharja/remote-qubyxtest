@extends('layouts.operations')
@php
    $hideOperationsHeading = true;
    $resultLabels = ['pass'=>'Pass','failed'=>'Failed','run_error'=>'Run error','no_result'=>'No result','not_applicable'=>'Not applicable'];
    $scheduleLabels = ['on_time'=>'On time','due_today'=>'Due today','overdue'=>'Overdue','no_schedule'=>'No schedule','not_applicable'=>'Not applicable'];
    $connectionLabels = ['recent'=>'Recent contact','stale'=>'Stale','unknown'=>'Unknown'];
@endphp
@section('content')
@include('operations.partials.qa-evidence-overview')
@endsection
