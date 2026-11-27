@once
<link rel="stylesheet" href="{{ asset('assets/entity-details.css') }}?v={{ @filemtime(public_path('assets/entity-details.css')) }}">
@include('workgroups.form_ui_script')
<script defer src="{{ asset('assets/entity-editor.js') }}?v={{ @filemtime(public_path('assets/entity-editor.js')) }}"></script>
<template data-entity-editor-template>
@foreach(['facility' => __('Facility'), 'workgroup' => __('Workgroup')] as $entityType => $entityLabel)
<div id="{{ $entityType }}-edit-modal" class="ed-edit-modal hidden" data-entity-editor="{{ $entityType }}" data-edit-title="{{ $entityType === 'facility' ? __('Update facility details') : __('Update workgroup details') }}" data-edit-label="{{ __('Edit') }} {{ $entityLabel }}" role="dialog" aria-modal="true" aria-labelledby="{{ $entityType }}-edit-title">
    <section class="ed-edit-panel">
        <header class="ed-edit-header">
            <div><p id="{{ $entityType }}-edit-kicker" class="ed-kicker">{{ __('Edit') }} {{ $entityLabel }}</p><h3 id="{{ $entityType }}-edit-title">{{ $entityLabel }}</h3></div>
            <button id="{{ $entityType }}-edit-close" type="button" data-entity-editor-close aria-label="{{ __('Close') }} {{ strtolower($entityLabel) }} {{ __('form') }}"><i data-lucide="x"></i></button>
        </header>
        <div class="ed-edit-scroll" data-entity-editor-scroll>
            <div id="{{ $entityType }}-edit-loading" class="ed-state" role="status"><div data-pl-skeleton="form" role="status" aria-label="{{ __('Loading form...') }}">{{ __('Loading form...') }}</div></div>
            <div id="{{ $entityType }}-edit-error" class="ed-form-error hidden" role="alert"></div>
            <div id="{{ $entityType }}-edit-form"></div>
        </div>
        <footer class="ed-edit-footer"><button type="button" data-entity-editor-close>{{ __('Cancel') }}</button><button type="submit" form="{{ $entityType }}-shared-form" data-entity-editor-submit data-save-label="{{ __('Save') }}" data-add-label="{{ __('Submit') }}" class="ed-primary" disabled>{{ __('Save') }}</button></footer>
    </section>
</div>
@endforeach
</template>
@endonce
