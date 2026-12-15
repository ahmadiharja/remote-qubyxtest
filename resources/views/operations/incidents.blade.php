@extends('layouts.operations')
@php($subtitle = 'Review observed findings and a scoped, read-only record of operations changes.')
@php($hideOperationsHeading = true)
@section('content')
<div class="dashboard-workspace dashboard-incidents" data-dashboard-page="incidents">
@include('dashboard.partials.navigation', ['dashboardPage' => 'incidents'])
<form method="get" class="op-panel ui-filter-panel grid gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(5,minmax(0,1fr))_auto]" aria-label="Filter findings and events">
<div class="dashboard-filter-context">    @if($tab==='incidents')
        <p class="op-muted ws-toolbar-meta" title="Last checked: {{ $lastRefresh ? \Carbon\Carbon::parse($lastRefresh, 'UTC')->setTimezone(\App\Support\ViewerClock::timezone())->format('d M Y H:i') : 'Never' }} · {{ \App\Support\ViewerClock::timezone() }}">Last checked: <span class="tabular-nums">{{ $lastRefresh ? \Carbon\Carbon::parse($lastRefresh, 'UTC')->setTimezone(\App\Support\ViewerClock::timezone())->format('d M Y H:i') : 'Never' }}</span> · {{ \App\Support\ViewerClock::timezone() }}</p>
        @if($canWrite)<button class="op-btn" type="submit" form="dashboard-refresh-findings">Refresh findings now</button>@endif
    @else
        <p class="op-muted ws-toolbar-meta" title="Times follow your facility timezone. CSV exports retain UTC for auditing.">Times follow your facility timezone. CSV exports retain UTC for auditing.</p>
        <div class="ws-toolbar-actions"><a class="op-btn" href="{{ route('operations.incidents.events.export',request()->only('facility_id','q','from','to')) }}">Export filtered CSV</a></div>
    @endif
</div>
    <input type="hidden" name="tab" value="{{ $tab }}">
    <label><span class="op-label">Facility</span><x-facility-field :facilities="$facilities" :selected="$filters['facility_id']" placeholder="All authorized" /></label>
    @if($tab==='incidents')
    <label><span class="op-label">State</span><select class="op-input" name="state"><option value="">All states</option>@foreach(['open'=>'Open','acknowledged'=>'Acknowledged','resolved'=>'Resolved'] as $key=>$label)<option value="{{ $key }}" @selected(request('state')===$key)>{{ $label }}</option>@endforeach</select></label>
    <label><span class="op-label">Severity</span><select class="op-input" name="severity"><option value="">All severities</option>@foreach(['critical'=>'Critical','warning'=>'Warning','info'=>'Info'] as $key=>$label)<option value="{{ $key }}" @selected(request('severity')===$key)>{{ $label }}</option>@endforeach</select></label>
    @else
    <label><span class="op-label">From date</span><input class="op-input" type="date" name="from" value="{{ request('from') }}"></label>
    <label><span class="op-label">To date</span><input class="op-input" type="date" name="to" value="{{ request('to') }}"></label>
    @endif
    <label class="xl:col-span-2"><span class="op-label">Search summary{{ $tab==='events'?' or event type':'' }}</span><input class="op-input" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Search events and findings"></label>
    <button class="op-btn op-btn-primary self-end" type="submit">Apply filters</button>
</form>
@if($tab==='incidents')
    @if($evidence) @include('operations.partials.incident-evidence') @endif
    <section class="op-panel overflow-hidden"><div class="border-b border-slate-200 px-4 py-3"><h2 class="op-card-title">Recorded findings <span class="op-muted font-normal">({{ $incidents->total() }})</span></h2></div><p class="op-muted px-4 pt-2 sm:hidden">Swipe the table sideways for evidence and actions →</p><div class="overflow-x-auto"><table data-tw-table="incidents" data-tw-total="{{ $incidents->total() }}" data-tw-title="Findings" class="op-table min-w-[1050px]"><thead><tr><th>Finding</th><th>Subject / evidence</th><th>Severity</th><th>State</th><th>First / latest observed</th><th>Review</th></tr></thead><tbody>
    @include('operations.partials.incident-rows')
    </tbody></table></div><x-table-pagination :paginator="$incidents" label="Findings pagination" /></section>
@else
    <section class="op-panel overflow-hidden"><div class="border-b border-slate-200 px-4 py-3"><h2 class="op-card-title">Event log <span class="op-muted font-normal">({{ $events->total() }})</span></h2></div><p class="op-muted px-4 pt-2 sm:hidden">Swipe the table sideways for event detail →</p><div class="overflow-x-auto"><table data-tw-table="events" data-tw-total="{{ $events->total() }}" data-tw-title="Event log" class="op-table min-w-[900px]"><thead><tr><th>Time · {{ \App\Support\ViewerClock::timezone() }}</th><th>Event</th><th>Subject</th><th>Source / actor</th><th>Summary / details</th></tr></thead><tbody>@include('operations.partials.event-rows')</tbody></table></div><x-table-pagination :paginator="$events" label="Event log pagination" /></section>
@endif
@if($canWrite && $tab==='incidents')<form id="dashboard-refresh-findings" method="post" action="{{ route('operations.incidents.refresh') }}" hidden>@csrf @if($filters['facility_id'])<input type="hidden" name="facility_id" value="{{ $filters['facility_id'] }}">@endif</form>@endif
</div>
@endsection
