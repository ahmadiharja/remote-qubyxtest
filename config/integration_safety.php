<?php

return [
    'enabled' => env('INTEGRATION_SAFETY_ENABLED', false),
    'open_web_access' => env('INTEGRATION_OPEN_WEB_ACCESS', false),
    'open_product_testing' => (bool) env('INTEGRATION_OPEN_PRODUCT_TESTING', false),
    'open_perfectlum_sync' => (bool) env('INTEGRATION_OPEN_PERFECTLUM_SYNC', false),
    'open_perfectlum_sync_from' => (string) env('INTEGRATION_OPEN_PERFECTLUM_SYNC_FROM', ''),
    'database' => env('INTEGRATION_DATABASE', ''),
    'user_ids' => array_values(array_filter(array_map('intval', explode(',', env('INTEGRATION_USER_IDS', ''))))),
    'workstation_ids' => array_values(array_filter(array_map('intval', explode(',', env('INTEGRATION_WORKSTATION_IDS', ''))))),
    // Copied schedules are records for inspection, never work to dispatch.
    'task_min_id' => (int) env('INTEGRATION_TASK_MIN_ID', PHP_INT_MAX),
];
