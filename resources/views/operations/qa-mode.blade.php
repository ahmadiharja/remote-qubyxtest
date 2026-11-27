@extends('layouts.operations')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/qa-workspace.css') }}?v=20261101.3">
<div class="qa-workspace-shell">
<form method="get" action="{{ route('qa.mode') }}" class="op-panel" style="padding:18px;margin-bottom:20px"><label class="op-label">Facility<select name="facility_id" class="op-input" onchange="this.form.submit()"><option value="">Choose a facility</option>@foreach($facilities as $f)<option value="{{ $f->id }}" @selected($facility?->id===$f->id)>{{ $f->name }}</option>@endforeach</select></label></form>
@if($facility)
<p class="op-muted" style="margin-bottom:18px">This setting applies to everyone in <strong>{{ $facility->name }}</strong>. Only an administrator can change it. Existing facilities start in Classic mode.</p>
<nav class="qaw-nav-pages" aria-label="Choose Quality Assurance mode" style="margin-bottom:20px">
<a href="{{ route('qa.mode',['facility_id'=>$facility->id,'target'=>'classic']) }}" @if($target==='classic') aria-current="page" @endif>Classic</a><a href="{{ route('qa.mode',['facility_id'=>$facility->id,'target'=>'policy']) }}" @if($target==='policy') aria-current="page" @endif>Policy</a>
</nav>
<section class="op-panel" style="padding:24px">
<h2 class="op-card-title">{{ $target==='classic' ? 'Classic · Schedule work directly' : 'Policy · Manage routine work through policies' }}</h2>
<p style="margin:12px 0;line-height:1.7">{{ $target==='classic' ? 'Scheduler and Calibrate Display are the main tools. Web policy management stops, and active web-policy schedules are paused through sync. Your saved policies and results remain available when you return to Policy mode.' : 'Use QA Policy and Calibration Policy to configure and assign routine work. QA Overview shows delivery and recorded results. The manual task builder is unavailable in this mode.' }}</p>
<div class="qaw-guide-note"><strong>What stays in place</strong><p>Task identities, history, policy definitions, assignments and the current PC calibration settings are retained. PC-generated Acceptance / Constancy schedules stay client-managed. Enabling Policy does not turn unrelated manual tasks into policy tasks.</p></div>
<p>{{ $review['manual_active'] }} active manual schedule(s) retained · {{ count($review['tasks']) }} retained policy task(s).</p>
@if($review['pending_stops'])<p role="status" style="margin:14px 0;color:#92400e"><strong>Waiting for PC confirmation:</strong> {{ $review['pending_stops'] }} policy task(s). Keep PerfectLum connected and sync before enabling Policy again. An offline PC may still hold its previous schedule.</p>@endif
@if(count($review['rows']))<details style="margin:18px 0"><summary style="cursor:pointer">Review existing policy tasks</summary><div style="overflow:auto;margin-top:12px"><table class="op-table"><thead><tr><th>Display / PC</th><th>Task</th><th>Current state</th></tr></thead><tbody>@foreach($review['rows'] as $task)<tr><td>{{ $task->display?->model }} · {{ $task->display?->workstation?->name }}</td><td>#{{ $task->id }} · {{ $task->type }}</td><td>{{ (int)$task->schtype===1 && (int)$task->nextrun===0 && (int)$task->lastrun>0 ? 'Completed once — will not restart' : ($task->disabled ? 'Disabled / paused' : 'Active schedule') }}</td></tr>@endforeach</tbody></table></div></details>@endif
@if($target==='policy')<p class="op-muted" style="margin:14px 0">Review active manual schedules before assigning the same task through a policy. Expired one-time schedules and schedules edited while paused require review; they will not be restarted automatically.</p>@endif
@if($canWrite && $target!==$review['mode'])<form method="post" action="{{ route('qa.mode.update') }}" style="margin-top:22px">@csrf<input type="hidden" name="facility_id" value="{{ $facility->id }}"><input type="hidden" name="mode" value="{{ $target }}"><input type="hidden" name="expected_version" value="{{ $review['version'] }}"><input type="hidden" name="review_token" value="{{ $review['token'] }}"><button class="op-btn op-btn-primary" type="submit" @disabled($target==='policy' && $review['pending_stops'])>Confirm {{ ucfirst($target) }} mode for this facility</button></form>
@else<p style="margin-top:20px"><span class="op-badge" data-tone="info">Current mode: {{ ucfirst($review['mode']) }}</span> @if(!$canWrite)<span class="op-muted">Ask your facility administrator to change the mode.</span>@endif</p>@endif
</section>
@endif
</div>
@endsection
