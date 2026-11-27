@props(['facilities' => [], 'selected' => null, 'name' => 'facility_id', 'placeholder' => __('All authorized facilities')])
@php
    $fieldScope = \App\Services\Operations\ScopeAccess::fromRequest(request());
    $fieldScope->authorizeRead();
    $canChooseFacility = $fieldScope->isSuper();
    $assignedFacility = $canChooseFacility ? null : $fieldScope->requireFacility($fieldScope->user()->facility_id);
@endphp
@if($canChooseFacility)
    <select name="{{ $name }}" {{ $attributes->merge(['class' => 'op-input']) }}>
        <option value="">{{ $placeholder }}</option>
        @foreach($facilities as $key => $option)
            @php
                $optionId = is_object($option) ? $option->id : (is_array($option) ? $option['id'] : $key);
                $optionName = is_object($option) ? $option->name : (is_array($option) ? $option['name'] : $option);
            @endphp
            <option value="{{ $optionId }}" @selected((string)$selected === (string)$optionId)>{{ $optionName }}</option>
        @endforeach
    </select>
@else
    <input type="hidden" name="{{ $name }}" value="{{ $assignedFacility->id }}" data-account-facility-id>
    <input type="text" readonly aria-readonly="true" value="{{ $assignedFacility->name }}" title="{{ $assignedFacility->name }}" data-fixed-facility {{ $attributes->except(['required', 'onchange'])->merge(['class' => 'op-input fixed-facility-field']) }}>
@endif
