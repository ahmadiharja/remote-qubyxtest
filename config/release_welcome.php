<?php

return [
    // Change the ID and start date when publishing a new announcement.
    'enabled' => env('RELEASE_WELCOME_ENABLED', true),
    'id' => env('RELEASE_WELCOME_ID', 'laravel-12-security-ui-2026-09'),
    'starts_at' => env('RELEASE_WELCOME_STARTS_AT', '2026-09-30T00:00:00+07:00'),
    'duration_months' => 1,

    'title' => 'Welcome to the updated PerfectLum',
    'intro' => 'The platform behind your work has been updated, with clearer controls across the tasks you use every day.',
    'changes' => [
        [
            'title' => 'Application foundation',
            'description' => 'The web application now runs on Laravel 12.',
        ],
        [
            'title' => 'Account protection',
            'description' => 'Password requirements and session handling have been updated.',
        ],
        [
            'title' => 'Everyday workflows',
            'description' => 'Dashboard, device details, scheduling, and reports now use more consistent controls.',
        ],
    ],
];
