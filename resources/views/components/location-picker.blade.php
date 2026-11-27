@props(['id', 'label' => __('Location'), 'placeholder' => __('All locations'), 'requireWorkstation' => false])
@php
    $pickerScope = \App\Services\Operations\ScopeAccess::fromRequest(request());
    $pickerScope->authorizeRead();
    $pickerFacility = $pickerScope->isSuper() ? null : $pickerScope->requireFacility($pickerScope->user()->facility_id);
    if ($requireWorkstation) {
        $placeholder = $pickerFacility ? __('Select workgroup') : __('Select facility');
    }
@endphp

<div id="{{ $id }}" class="location-picker" data-placeholder="{{ $placeholder }}"
    data-facility-placeholder="{{ __('Select facility') }}" data-workgroup-placeholder="{{ __('Select workgroup') }}" data-workstation-placeholder="{{ __('Select workstation') }}"
    @if($pickerFacility) data-locked-facility-id="{{ $pickerFacility->id }}" data-locked-facility-name="{{ $pickerFacility->name }}" @endif>
    <label class="location-picker-label" for="{{ $id }}-trigger">{{ $label }}</label>
    <button id="{{ $id }}-trigger" type="button" class="location-picker-trigger" aria-expanded="false" aria-controls="{{ $id }}-panel">
        <span class="location-picker-trigger-text">{{ $placeholder }}</span>
        <i data-lucide="chevron-down" class="h-4 w-4"></i>
    </button>
    <div id="{{ $id }}-panel" class="location-picker-panel hidden">
        <div class="location-picker-breadcrumb" aria-label="{{ __('Location path') }}"></div>
        <input type="search" class="location-picker-search" placeholder="{{ __('Search locations...') }}" aria-label="{{ __('Search locations') }}">
        <div class="location-picker-options" role="group" aria-label="{{ __('Locations') }}"></div>
        <div class="location-picker-footer">
            <span class="location-picker-hint"></span>
            <button type="button" class="location-picker-apply">{{ __('Use this location') }}</button>
        </div>
    </div>
</div>
