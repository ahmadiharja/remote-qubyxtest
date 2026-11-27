@php
    $edIsWorkgroup = $entityType === 'workgroup';
    $edDetail = $edIsWorkgroup ? 'workgroupDetail' : 'workstationDetail';
    $edKind = $edIsWorkgroup ? 'Workgroup Details' : 'Workstation Details';
    $edLoading = $edIsWorkgroup ? 'Loading workgroup…' : 'Loading workstation…';
@endphp
<header class="ed-compact-header">
    <div class="ed-identity">
        <img class="ed-symbol ed-symbol-{{ $entityType }}" src="{{ asset('images/entity-details/'.$entityType.'-glass.webp') }}" width="{{ $edIsWorkgroup ? '44.574' : '52.806' }}" height="{{ $edIsWorkgroup ? '39.64' : '42' }}" alt="">
        <div>
            <p class="ed-kicker">{{ __($edKind) }}</p>
            <h2 id="ed-{{ $entityType }}-title" x-text="{{ $edDetail }}?.name || @js(__($edLoading))"></h2>
        </div>
    </div>
    <div class="ed-header-actions">
        <button type="button" x-show="viewStack.length > 1" @click="popView()" aria-label="{{ __('Go Back') }}"><i data-lucide="arrow-left"></i></button>
        <button type="button" @click="close()" aria-label="{{ $edIsWorkgroup ? __('Close workgroup details') : __('Close workstation details') }}"><i data-lucide="x"></i></button>
    </div>
</header>
