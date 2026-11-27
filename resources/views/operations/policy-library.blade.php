@extends('layouts.operations')
@php($hideOperationsHeading = true)
@section('content')
<link rel="stylesheet" href="{{ asset('assets/policies-layout.css') }}?v={{ filemtime(public_path('assets/policies-layout.css')) }}">
@include('operations.partials.policies-toolbar', ['policyKind'=>'qa', 'policyFacilityId'=>$facility->id, 'referenceWorkstationId'=>$station->id])
<section class="op-panel tw-section" style="padding:24px">
<h2 class="op-card-title">PC templates from {{ $station->name }}</h2>
<p class="op-muted">Facility: {{ $facility->name }}. {{ count($templates) }} available templates. Review the settings and intended clinical use before assigning a policy.</p>
<details class="op-muted" style="margin:12px 0"><summary style="cursor:pointer">About client templates</summary><p>QA regulation and calibration targets are shared by a workstation. A test plan controls which display receives a scheduled task. Native targets here mean the current display response; they do not prescribe a clinical luminance value. Automatic daily tests, schedules, email limits and managed defaults are not enabled by adding templates.</p></details>
@if($canWrite)
<form method="post" action="{{ route('operations.policies.library.store') }}">@csrf
<input type="hidden" name="workstation_id" value="{{ $station->id }}">
<p><label><input type="checkbox" id="library-select-all"> Select all available templates</label></p>
<div style="overflow:auto;max-height:calc(100dvh - 340px);min-height:220px"><table data-tw-compact class="op-table"><thead><tr><th>Select</th><th>Kind</th><th>Template</th><th>Schedule</th></tr></thead><tbody>
@foreach($templates as $t)<tr><td><input type="checkbox" name="templates[]" value="{{ $t['key'] }}" aria-label="Add {{ $t['name'] }}"></td><td>{{ $t['kind'] === 'qa' ? 'QA' : 'Calibration' }}</td><td>{{ $t['name'] }}</td><td>No new schedule</td></tr>@endforeach
</tbody></table></div>
<div style="display:flex;gap:12px;margin-top:20px"><button class="op-btn op-btn-primary" type="submit">Add selected templates</button><a class="op-btn" href="{{ route('operations.policies', ['facility_id' => $facility->id]) }}">Back to policies</a></div>
</form>
<script>document.getElementById('library-select-all').addEventListener('change',e=>document.querySelectorAll('[name="templates[]"]').forEach(el=>el.checked=e.target.checked));</script>
@endif
</section>
@endsection
