@php($policyInfoId = 'policy-info-'.\Illuminate\Support\Str::random(10))
<span class="qaw-info {{ ($placement ?? 'end') === 'start' ? 'qaw-info-start' : '' }}" x-data="{ visible: false }" @mouseenter="visible = true" @mouseleave="visible = false" @focusin="visible = true" @focusout="visible = false" @click.outside="visible = false" @keydown.escape="if (visible) { $event.preventDefault(); $event.stopPropagation(); visible = false; }">
    <button type="button" class="qaw-info-button" aria-label="About {{ $label }}" aria-describedby="{{ $policyInfoId }}" @click.prevent.stop="visible = true" :aria-expanded="visible">
        @if(!empty($iconAsset))
            <img src="{{ $iconAsset }}" alt="" aria-hidden="true">
        @else
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="10" cy="10" r="7.25"/><path d="M10 9v5M10 6v1"/></svg>
        @endif
    </button>
    <span id="{{ $policyInfoId }}" role="tooltip" class="qaw-info-tooltip" x-show="visible" x-cloak>{{ $text }}</span>
</span>
