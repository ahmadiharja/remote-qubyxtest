@php
    $meta=$record['meta'];
    $date=fn($v)=>$v?\Carbon\CarbonImmutable::parse($v)->format('d M Y'):'Not configured';
    $number=fn($v)=>$v===null||$v===''?'Not configured':number_format((float)$v,2);
    $labels=\App\Services\DisplayAssets::LABELS;
@endphp
<section class="asset-identity"><h3>{{ $record['name'] }}</h3><p>{{ $record['serial'] ?: 'No serial reported' }} · {{ $record['inventory'] ?: 'No inventory number' }}</p><p>{{ $record['location'] }}</p></section>
<section class="asset-detail-section"><div class="asset-section-head"><h3>Existing display record</h3>@if($scope->canWrite())<a href="{{ \App\Support\ModalNavigation::url('display',$record['id'],'settings') }}" data-asset-display="{{ $record['id'] }}">Display settings →</a>@endif</div>
    <dl class="asset-facts">@foreach([
        'Installation date'=>$date($record['installation_date']), 'Purchase date'=>$date($record['purchase_date']),
        'Years since installation'=>$record['age_years']===null?'Not available':$record['age_years'],
        'Expected replacement date'=>$date($record['existing_replacement_date']),
        'Initial value'=>$number($record['initial_value']), 'Current value'=>$number($record['current_value']),
        'Expected value'=>$number($record['expected_value']), 'Annual depreciation'=>$number($record['annual_depreciation']),
        'Monthly depreciation'=>$number($record['monthly_depreciation']), 'Client version'=>$record['client_version']?:'Not reported',
    ] as $key=>$value)<div><dt>{{ $key }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
    <p class="asset-note">{{ $record['currency'] ? 'Asset currency: '.$record['currency'].'.' : 'Currency is not recorded. No conversion is applied.' }}</p>
</section>
<section class="asset-detail-section"><h3>Usage evidence</h3><dl class="asset-facts">
    <div><dt>Reported usage</dt><dd>{{ $record['reported_usage']===null?'Not reported':$number($record['reported_usage']).' h' }}</dd></div>
    <div><dt>Reported dates</dt><dd>{{ $record['usage'] ? $record['usage']['days'].' days · '.$date($record['usage']['from']).' – '.$date($record['usage']['to']) : 'No daily values received' }}</dd></div>
    <div><dt>Latest device state</dt><dd>{{ $record['device_state'] }}</dd></div>
    <div><dt>Remaining backlight guarantee</dt><dd>{{ $record['remaining_percent']===null?'Not available':$record['remaining_percent'].'% at recorded reading' }}</dd></div>
</dl><p class="asset-note">Reported usage covers received days only. It is not a hardware lifetime counter. Device state is the latest report, not a live connection indicator.</p></section>
@if(!empty($meta['legacy_replacement_date']))<p class="asset-note" role="note">{{ __('Previous asset replacement plan') }}: {{ $date($meta['legacy_replacement_date']) }}. {{ __('The display has a different expected replacement date. Both values were retained; review the date in Display settings.') }}</p>@endif
<form id="asset-edit" action="{{ route('assets.update',['id'=>$record['id']]) }}" data-version="{{ $record['version'] }}">
    @csrf<input type="hidden" name="version" value="{{ $record['version'] }}">
    <fieldset @disabled(!$scope->canWrite())><legend>Warranty & backlight</legend>
        <div class="asset-fields">@foreach(['warranty_start','warranty_end','guarantee_hours','warranty_baseline_hours','runtime_hours','runtime_date'] as $key)
            <label>{{ $labels[$key] }}<input name="{{ $key }}" value="{{ $meta[$key]??'' }}" type="{{ str_contains($key,'hours')?'number':'date' }}" @if(str_contains($key,'hours')) min="{{ $key==='guarantee_hours'?'0.01':'0' }}" max="10000000" step="0.01" @endif></label>
        @endforeach</div>
        <label>{{ $labels['warranty_reference'] }}<input name="warranty_reference" maxlength="500" value="{{ $meta['warranty_reference']??'' }}" placeholder="Manufacturer terms, service record or counter source"></label>
        <p class="asset-note">The percentage requires a guarantee, counter at warranty start, current reading, both dates and a reference. Blank fields do not enable a default.</p>
    </fieldset>
    <fieldset @disabled(!$scope->canWrite())><legend>Replacement plan</legend><div class="asset-fields">
        
        <label>Priority<select name="replacement_priority"><option value="">Not set</option>@foreach(['Low','Normal','High'] as $priority)<option @selected(($meta['replacement_priority']??'')===$priority)>{{ $priority }}</option>@endforeach</select></label>
        <label>Estimated replacement cost<input type="number" name="replacement_budget" min="0" max="9999999999.99" step="0.01" value="{{ $meta['replacement_budget']??'' }}"></label>
        <div class="asset-note">{{ __('Currency') }}: <strong>{{ $record['currency'] ?: __('Not configured') }}</strong><br>{{ __('Default set in Facility settings. Recorded values keep their original currency.') }}</div>
        <input type="hidden" name="currency" value="{{ $record['currency']??'' }}">
    </div><label>Reason<input name="replacement_reason" maxlength="500" value="{{ $meta['replacement_reason']??'' }}"></label>
    <label>Service notes<textarea name="service_notes" rows="3" maxlength="2000">{{ $meta['service_notes']??'' }}</textarea></label>
    <p class="asset-note">Additional details are saved in Assets. Edit the expected replacement date in Display settings.</p></fieldset>
    <p class="asset-form-error" role="alert" hidden></p>
</form>
<section class="asset-detail-section"><h3>Change history</h3>
    @forelse($changes as $change)
        @php
            $before=json_decode($change->before_data,true)?:[];$after=json_decode($change->after_data,true)?:[];
            $changed=array_filter(array_unique(array_merge(array_keys($before),array_keys($after))),fn($key)=>($before[$key]??null)!==($after[$key]??null));
        @endphp
        <details class="asset-change"><summary>{{ \Carbon\CarbonImmutable::parse($change->created_at,'UTC')->setTimezone(\App\Support\ViewerClock::timezone())->format('d M Y H:i') }} · {{ count($changed) }} fields · {{ $change->actor_id ? 'User #'.$change->actor_id : __('System migration') }}</summary>
            <dl>@foreach($changed as $key)<div><dt>{{ $labels[$key]??$key }}</dt><dd>{{ $before[$key]??'Not set' }} → {{ $after[$key]??'Not set' }}</dd></div>@endforeach</dl>
        </details>
    @empty<p class="asset-note">No asset metadata changes recorded.</p>@endforelse
    @if($changes->count()===20)<p class="asset-note">Showing the latest 20 changes.</p>@endif
</section>
<span data-asset-permission="{{ $scope->canWrite()?'write':'read' }}" hidden></span>
