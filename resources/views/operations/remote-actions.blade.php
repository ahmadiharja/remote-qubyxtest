@extends('layouts.operations')
@php
    $subtitle = 'Request display calibration through PerfectLum PC sync and review its delivery state.';
    $actionNames = ['calibrate'=>'Calibrate display'];
    $stateNames = ['queued'=>'Queued','awaiting_sync'=>'Awaiting PerfectLum sync','sent_unconfirmed'=>'Sent to PerfectLum · execution unconfirmed','failed'=>'Failed','canceled'=>'Canceled','expired'=>'Expired before sync'];
@endphp
@section('content')
<form method="get" class="op-panel ui-filter-panel grid gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
    <label><span class="op-label">Facility</span><x-facility-field :facilities="$facilities" :selected="$filters['facility_id']" placeholder="All authorized" /></label>
    <label><span class="op-label">Workgroup</span><select class="op-input" name="workgroup_id"><option value="">All workgroups</option>@foreach($workgroups as $group)<option value="{{ $group->id }}" @selected((string)$filters['workgroup_id']===(string)$group->id)>{{ $group->name ?? 'Workgroup #'.$group->id }}</option>@endforeach</select></label>
    <label><span class="op-label">Workstation</span><select class="op-input" name="workstation_id"><option value="">All workstations</option>@foreach($workstations as $station)<option value="{{ $station->id }}" @selected((string)$filters['workstation_id']===(string)$station->id)>{{ $station->name }}</option>@endforeach</select></label>
    <label><span class="op-label">State</span><select class="op-input" name="state"><option value="">All states</option>@foreach($stateNames as $key=>$name)<option value="{{ $key }}" @selected(request('state')===$key)>{{ $name }}</option>@endforeach</select></label>
    <button class="op-btn op-btn-primary self-end" type="submit">Apply filters</button>
</form>
<div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,.85fr)_minmax(0,1.15fr)]">
    <div class="min-w-0 space-y-5">
        <section class="op-panel p-4"><h2 class="op-card-title">Choose a target</h2><p class="op-muted mt-1">Calibration can be requested only for a display with recent PerfectLum PC sync.</p>
            <form method="get" action="{{ route('operations.remote-actions') }}" class="mt-3 flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end">
                @if($filters['facility_id'])<input type="hidden" name="facility_id" value="{{ $filters['facility_id'] }}">@endif
                @if($filters['workgroup_id'])<input type="hidden" name="workgroup_id" value="{{ $filters['workgroup_id'] }}">@endif
                @if($filters['workstation_id'])<input type="hidden" name="workstation_id" value="{{ $filters['workstation_id'] }}">@endif
                <label class="min-w-0 w-full flex-1"><span class="op-label">Display</span><select class="op-input" name="display_id" required><option value="">Choose display</option>@foreach($availableDisplays as $display)<option value="{{ $display->id }}" @selected((string)$selectedDisplay?->id===(string)$display->id)>#{{ $display->id }} · {{ $display->manufacturer ?: 'Unknown' }} {{ $display->model ?: 'model' }} · {{ $display->workstation?->name }}</option>@endforeach</select></label>
                <button class="op-btn w-full sm:w-auto" type="submit">Check calibration</button>
            </form>
        </section>
        @if($selectedDisplay)
            <section class="op-panel p-4"><h2 class="op-card-title">Availability · Display #{{ $selectedDisplay->id }}</h2><p class="op-muted mt-1">{{ $selectedDisplay->workstation?->name }} / {{ $selectedDisplay->model ?: 'Unknown model' }}. Availability is checked again when you submit the calibration request.</p>
                <div class="mt-3 space-y-2">@foreach($actionNames as $type=>$name)@php($a=$availability[$type] ?? ['available'=>false,'reason'=>'Unavailable'])<div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs"><span class="font-semibold">{{ $name }}</span><span class="op-badge" data-tone="{{ $a['available']?'good':'warn' }}">{{ $a['available']?'Available':'Unavailable' }}</span><p class="w-full op-muted">{{ $a['reason'] }}</p></div>@endforeach</div>
            </section>
            @if($canWrite)<section class="op-panel p-4"><h2 class="op-card-title">Request calibration</h2><form method="post" action="{{ route('operations.remote-actions.create') }}" class="mt-3 space-y-3">@csrf
                <input type="hidden" name="display_id" value="{{ $selectedDisplay->id }}"><input type="hidden" name="idempotency_key" value="{{ old('idempotency_key',$idempotencyKey) }}">
                <input type="hidden" name="action_type" value="calibrate">
                <label class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"><input class="mt-0.5" type="checkbox" name="confirm_target" value="1" required>I confirm calibration targets Display #{{ $selectedDisplay->id }} on {{ $selectedDisplay->workstation?->name }}. Delivery through sync does not confirm execution.</label>
                <button class="op-btn op-btn-primary" type="submit" @disabled(!($availability['calibrate']['available'] ?? false))>Queue calibration</button>
            </form></section>@endif
        @else<section class="op-panel p-5"><h2 class="op-card-title">Calibration availability</h2><p class="op-muted mt-2">Choose a display to check whether calibration can be queued through PerfectLum PC sync.</p></section>@endif
        <div class="rounded-lg border border-sky-200 bg-sky-50 p-4 text-xs text-sky-900"><strong>Delivery meaning:</strong> Calibration is scheduled through PerfectLum PC sync. “Sent” means the task was included in a sync response. This server does not receive an execution acknowledgement for that request.</div>
    </div>
    <div class="min-w-0 space-y-5">
        <section data-tw-compact-section class="op-panel overflow-hidden"><div class="flex items-center justify-between border-b border-slate-200 px-4 py-3"><h2 class="op-card-title">Recent calibration requests <span class="op-muted font-normal">({{ $actions->total() }})</span></h2></div><p class="op-muted px-4 pt-2 sm:hidden">Swipe the table sideways for timing →</p><div class="overflow-x-auto"><table data-tw-compact class="op-table min-w-[650px]"><thead><tr><th>Request</th><th>Target</th><th>Delivery state</th><th>Requested · {{ \App\Support\ViewerClock::timezone() }}</th></tr></thead><tbody>@include('operations.partials.remote-action-rows')</tbody></table></div><x-table-pagination :paginator="$actions" label="Calibration requests pagination" /></section>
        @if($selectedAction && $selectedAction->transport==='legacy')<section class="op-panel p-4"><h2 class="op-card-title">Calibration request #{{ $selectedAction->id }}</h2><p class="op-muted mt-1">Display #{{ $selectedAction->display_id }} · {{ $stateNames[$selectedAction->state] ?? $selectedAction->state }}</p><ol class="mt-4 border-l border-slate-200 pl-4 text-xs">@foreach($timeline as $step)<li class="relative mb-4"><span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full bg-sky-600"></span><strong>{{ $stateNames[$step->state] ?? $step->state }}</strong><div class="op-muted">{{ \Carbon\Carbon::parse($step->created_at, 'UTC')->setTimezone(\App\Support\ViewerClock::timezone())->format('d M Y H:i') }} · {{ $step->source==='legacy_sync'?'PerfectLum sync':'System' }} · {{ $step->note }}</div></li>@endforeach</ol>
        </section>@endif
    </div>
</div>
@endsection
