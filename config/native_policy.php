<?php

return [
    // Opt in on staging only. The native PC protocol and executable are unchanged.
    'programs_enabled' => env('NATIVE_DISPLAY_PROGRAMS_ENABLED', false),
];
