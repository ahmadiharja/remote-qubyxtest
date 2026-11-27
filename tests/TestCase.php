<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();
        $connection = DB::connection();
        if ($connection->getDriverName() === 'mysql') {
            if (!$this->app->environment('testing')
                || !in_array($connection->getConfig('host'), ['127.0.0.1', '::1'], true)
                || !preg_match('/\A[a-zA-Z0-9_]+_phpunit\z/', $connection->getDatabaseName())) {
                throw new RuntimeException('PHPUnit requires a dedicated loopback MySQL database ending in _phpunit.');
            }

            // Feature fixtures create their own tables. MySQL DDL commits transactions.
            $connection->getSchemaBuilder()->dropAllTables();
        } elseif ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('PHPUnit requires an isolated MySQL or in-memory SQLite database.');
        }

        if (!Schema::hasTable('display_sync_states')) {
            (require base_path('database/migrations/2026_10_28_000001_add_display_alert_state.php'))->up();
        }
        if (!Schema::hasTable('sync_notification_batches')) {
            (require base_path('database/migrations/2026_10_29_000001_add_sync_notification_batches.php'))->up();
        }
    }
}
