<?php

return [
    // Enable only after the additive migration and the legacy PerfectLum mapping are reviewed.
    'enabled' => (bool) env('MULTI_PRODUCT_FOUNDATION_ENABLED', false),
    'chroma_preview_user_id' => (int) env('PERFECTCHROMA_PREVIEW_USER_ID', 0),
    'legacy_native_compatibility' => (bool) env('LEGACY_NATIVE_COMPATIBILITY', true),
];
