@if(config('qa_modes.enabled') && session('platform','perfectlum')==='perfectlum')
@php($qaModes=app(\App\Services\Operations\FacilityQualityMode::class))
@php($qaFacility=$qaModes->context(request()))
@php($qaModePending=$qaFacility ? $qaModes->pendingStops((int)$qaFacility->id) : 0)
<nav aria-label="Facility Quality Assurance mode" style="display:flex;flex:none;align-items:center;gap:2px;padding:3px;border:1px solid #ffffff30;border-radius:7px;font-size:11px">
@if($qaFacility)
@foreach(['classic'=>'Classic','policy'=>'Policy'] as $value=>$label)<a href="{{ route('qa.mode',['facility_id'=>$qaFacility->id,'target'=>$value]) }}" title="{{ $qaFacility->name }} · Review {{ $label }} mode" @if($qaModes->mode((int)$qaFacility->id)===$value) aria-current="true" @endif style="padding:6px 8px;border-radius:4px;color:{{ $qaModes->mode((int)$qaFacility->id)===$value ? '#ffffff' : '#bcc9d5' }};background:{{ $qaModes->mode((int)$qaFacility->id)===$value ? '#086b89' : 'transparent' }}">{{ $label }}{{ $value==='classic' && $qaModePending ? ' · Syncing' : '' }}</a>@endforeach
@else<a href="{{ route('qa.mode') }}" style="padding:6px;color:white">QA mode · Choose facility</a>@endif
</nav>
@endif
