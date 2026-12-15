@extends('layouts.operations')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/display-assets.css') }}?v={{ filemtime(public_path('assets/display-assets.css')) }}">
<section class="asset-page" aria-label="{{ $title }}">
    <div class="asset-heading"><div><span class="asset-eyebrow">{{ $title }}</span><p>{{ match($section) {
        'inventory'=>'All PerfectLum displays in scope, including those excluded from testing and calibration.',
        'lifecycle'=>'Track dates and documented backlight readings for each display.',
        'planning'=>'Plan replacements using dates, device reports and your own assessment.',
        'reports'=>'Export the current view. Values are kept in their recorded currency.'
    } }}</p></div><button type="button" class="asset-button" data-asset-help>About this data <span aria-hidden="true">ⓘ</span></button></div>
    <div class="asset-metrics" aria-label="Filtered inventory summary">
        <div><span>Displays in view</span><strong>{{ number_format($summary['total']) }}</strong></div>
        <div><span>Incomplete asset records</span><strong>{{ number_format($summary['missing']) }}</strong></div>
        <div><span>Warranty date passed</span><strong>{{ number_format($summary['warranty']) }}</strong></div>
        <div><span>For review</span><strong>{{ number_format($summary['review']) }}</strong></div>
    </div>
    @if($section==='reports' || $section==='planning')
    <div class="asset-budget"><span>Planned replacement budget</span>
        @forelse($summary['budgets'] as $currency=>$amount)<strong>{{ $currency }} {{ number_format($amount,2) }}</strong>@empty<span>No budget recorded</span>@endforelse
    </div>
    @endif
    <section class="asset-table-section">
        <form method="get" id="asset-filter" aria-label="Filter assets">
            <p>{{ $summary['total'] }} matching displays</p>
            <label>Search<input name="search" maxlength="150" value="{{ request('search') }}" placeholder="Model, serial or inventory number"></label>
            @if($scope->isSuper())<label>Facility<select name="facility_id"><option value="">All facilities</option>@foreach($facilities as $f)<option value="{{ $f->id }}" @selected($selection['facility_id']===$f->id)>{{ $f->name }}</option>@endforeach</select></label>@endif
            @foreach(['workgroup_id','workstation_id'] as $key)@if($selection[$key])<input type="hidden" name="{{ $key }}" value="{{ $selection[$key] }}">@endif @endforeach
            <label>Show<select name="status"><option value="">All displays</option>@foreach(['missing'=>'Incomplete records','warranty'=>'Warranty date passed','replacement'=>'Replacement date reached','issue'=>'Client reported an issue'] as $value=>$text)<option value="{{ $value }}" @selected(request('status')===$value)>{{ $text }}</option>@endforeach</select></label>
            <label>Sort by<select name="sort">@foreach(['display'=>'Display','installation'=>'Installation date','warranty'=>'Warranty end date','replacement'=>'Planned replacement','usage'=>'Reported usage'] as $value=>$text)<option value="{{ $value }}" @selected(request('sort','display')===$value)>{{ $text }}</option>@endforeach</select></label>
            <label>Order<select name="direction"><option value="asc" @selected(request('direction','asc')==='asc')>Ascending</option><option value="desc" @selected(request('direction')==='desc')>Descending</option></select></label>
            <div class="asset-filter-actions"><a class="asset-button" href="{{ route('assets.index',['section'=>$section]) }}">Reset filters</a><button class="asset-button primary">Apply filters</button></div>
        </form>
        <div class="asset-table-viewport"><table data-tw-table="assets-{{ $section }}" data-tw-title="{{ $title }}" data-tw-total="{{ $summary['total'] }}">
            <thead><tr>@foreach($columns as $column)<th scope="col">{{ $column }}</th>@endforeach<th scope="col">Actions</th></tr></thead>
            <tbody>@forelse($records as $record)
                @php($cells=$assets->cells($record,$section))
                <tr>@foreach($cells as $index=>$cell)<td>@if($index===0)<a class="asset-name" href="{{ route('lum.display.show', ['id'=>$record['id'], 'tab'=>'asset']) }}">{{ $record['name'] }}</a><small>{{ $record['serial'] ?: 'No serial reported' }}</small>@else{{ $cell }}@endif</td>@endforeach
                    <td><button type="button" class="asset-row-action" data-asset-open="{{ $record['id'] }}" aria-label="Open asset details for {{ $record['name'] }}" title="Asset details"><i data-lucide="sliders-horizontal" aria-hidden="true"></i></button></td>
                </tr>
            @empty<tr><td colspan="8" class="asset-empty">No displays match these filters.</td></tr>@endforelse</tbody>
        </table></div>
        <nav class="asset-table-footer" aria-label="Asset pagination"><span>{{ $records->total() ? $records->firstItem().'–'.$records->lastItem() : '0' }} of {{ number_format($records->total()) }} displays</span><div>
            @if($records->previousPageUrl())<a class="asset-button" href="{{ $records->previousPageUrl() }}">Previous</a>@else<span class="asset-button disabled">Previous</span>@endif
            <span>Page {{ $records->currentPage() }} / {{ $records->lastPage() }}</span>
            @if($records->hasMorePages())<a class="asset-button" href="{{ $records->nextPageUrl() }}">Next</a>@else<span class="asset-button disabled">Next</span>@endif
        </div></nav>
    </section>
</section>
<dialog class="asset-pane" id="asset-pane" aria-labelledby="asset-pane-title"><header><div><span class="asset-eyebrow">Asset record</span><h2 id="asset-pane-title">Display details</h2></div><button type="button" class="asset-button" data-asset-close aria-label="Close asset details">×</button></header><div class="asset-pane-body" id="asset-pane-content"></div><footer><span id="asset-save-status" role="status"></span><button type="button" class="asset-button" data-asset-close>Close</button><button type="submit" form="asset-edit" class="asset-button primary" id="asset-save" hidden>Save changes</button></footer></dialog>
<dialog class="asset-help" id="asset-help" aria-labelledby="asset-help-title"><header><h2 id="asset-help-title">About asset data</h2><button class="asset-button" type="button" data-help-close aria-label="Close information">×</button></header><div>
    <p><strong>Client data.</strong> Identity, inventory number, installation date and reported usage use the information available from your PC client. Purchase dates and asset values retain the existing display record.</p>
    <p><strong>Reported usage.</strong> Daily values received from PerfectLum are added once per reported date. Missing days are not estimated. This is not a lifetime backlight counter.</p>
    <p><strong>Warranty.</strong> Enter the backlight counter reading and warranty terms manually from your records. The remaining percentage is an estimate at the time of the reading. Check the manufacturer’s terms for warranty eligibility.</p>
    <p><strong>Planning.</strong> Dates and device flags identify items to review. They do not automatically retire displays, create tasks or send notifications. Blank values remain unknown.</p>
    <p>Warranty, backlight references and replacement budgets are managed in Assets. Existing display fields use the same record as Display settings. New monetary values use the facility’s default asset currency.</p>
</div></dialog>
<script defer src="{{ asset('assets/display-assets.js') }}?v={{ filemtime(public_path('assets/display-assets.js')) }}"></script>
@endsection
