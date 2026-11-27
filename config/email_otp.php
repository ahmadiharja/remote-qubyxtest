<?php

return [
    'enabled' => (bool) env('EMAIL_OTP_ENABLED', false),
    'ttl_minutes' => 10,
    'resend_seconds' => 60,
    'max_attempts' => 5,
    'requests_per_hour' => 5,
    'defer_delivery' => true,
    // Development copies never send authentication mail to copied customer addresses.
    'test_recipients' => array_values(array_filter(array_map(
        static fn ($email) => mb_strtolower(trim($email)),
        explode(',', (string) env('EMAIL_OTP_TEST_RECIPIENTS', ''))
    ))),
    'test_registration' => (bool) env('EMAIL_OTP_TEST_REGISTRATION', false),
];
