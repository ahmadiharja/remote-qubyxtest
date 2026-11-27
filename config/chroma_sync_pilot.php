<?php

return [
    'enabled' => (bool) env('CHROMA_SYNC_PILOT_ENABLED', false),
    'user_id' => (int) env('CHROMA_SYNC_PILOT_USER_ID', 0),
    'facility_id' => (int) env('CHROMA_SYNC_PILOT_FACILITY_ID', 0),
    'workstation_id' => (int) env('CHROMA_SYNC_PILOT_WORKSTATION_ID', 0),
    'workstation_key_sha256' => (string) env('CHROMA_SYNC_PILOT_WORKSTATION_KEY_SHA256', ''),
    // UTC with seconds, for example 2026-01-01T15:00:00Z.
    'expires_at_utc' => (string) env('CHROMA_SYNC_PILOT_EXPIRES_AT_UTC', ''),
    'gamma_targets_enabled' => (bool) env('CHROMA_SYNC_PILOT_GAMMA_TARGETS_ENABLED', false),
    'schedule_display_id' => (int) env('CHROMA_SYNC_PILOT_SCHEDULE_DISPLAY_ID', 0),
    'history_not_before_utc' => (string) env('CHROMA_SYNC_PILOT_HISTORY_NOT_BEFORE_UTC', ''),
];

