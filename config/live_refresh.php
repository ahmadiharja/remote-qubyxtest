<?php

return [
    // Opt in per installation; no daemon, queue, schema change or external service.
    'enabled' => (bool) env('LIVE_REFRESH_ENABLED', false),
    'interval_ms' => 120000,
    'idle_interval_ms' => 180000,
    'pending_interval_ms' => 18000,
    'pending_window_ms' => 120000,
];
