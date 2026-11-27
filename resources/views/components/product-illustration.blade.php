@props(['kind' => 'client'])
@php
    $artwork = [
        'client' => 'client-connect-v1.png',
        'qa' => 'qa-shield-v1.png',
        'calibration' => 'calibration-display-v1.png',
        'attention' => 'display-attention-v1.png',
    ][$kind] ?? 'client-connect-v1.png';
@endphp
<img {{ $attributes->class(['product-illustration']) }} src="{{ asset('images/illustrations/'.$artwork) }}" width="1280" height="1280" alt="" aria-hidden="true" loading="lazy" decoding="async" draggable="false">
