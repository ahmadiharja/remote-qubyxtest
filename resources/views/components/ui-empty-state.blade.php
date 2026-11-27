@props(['icon' => 'search', 'title', 'message' => null])
<div class="ui-empty-state" role="status">
    <i data-lucide="{{ $icon }}" aria-hidden="true"></i>
    <strong>{{ $title }}</strong>
    @if($message)<span>{{ $message }}</span>@endif
    {{ $slot }}
</div>
