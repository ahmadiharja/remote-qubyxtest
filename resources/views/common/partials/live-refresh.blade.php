@if(config('live_refresh.enabled') && session('id'))
@php
    $liveSnapshot = app(\App\Services\Operations\LiveRevision::class)->snapshot(\App\Services\Operations\ScopeAccess::fromRequest(request()));
    $liveConfig = $liveSnapshot + ['endpoint'=>url('api/live-revision'), 'interval'=>config('live_refresh.interval_ms'), 'idleInterval'=>config('live_refresh.idle_interval_ms'), 'pendingInterval'=>config('live_refresh.pending_interval_ms'), 'pendingWindow'=>config('live_refresh.pending_window_ms')];
@endphp
<script id="remote-live-refresh-config" type="application/json">@json($liveConfig)</script>
<script src="{{ asset('assets/live-refresh.js') }}?v=20261109-2"></script>
@endif
