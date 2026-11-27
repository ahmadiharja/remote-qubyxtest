<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();
        // Existing native fixtures build the legacy schema themselves. The integration
        // adds independent alert/outbox tables without modifying those fixture records.
        if (config('database.default') === 'sqlite' && config('database.connections.sqlite.database') === ':memory:') {
            if (!\Illuminate\Support\Facades\Schema::hasTable('display_sync_states')) {
                (require base_path('database/migrations/2026_10_28_000001_add_display_alert_state.php'))->up();
            }
            if (!\Illuminate\Support\Facades\Schema::hasTable('sync_notification_batches')) {
                (require base_path('database/migrations/2026_10_29_000001_add_sync_notification_batches.php'))->up();
            }
        }
    }
}
