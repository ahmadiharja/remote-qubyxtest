<?php

namespace Tests\Feature;

use App\Providers\IntegrationSafetyServiceProvider;
use App\Services\Administration\Updater;
use App\Support\IntegrationSafety;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class IntegrationIsolationTest extends TestCase
{
    public function test_copied_tasks_are_not_eligible_for_dispatch(): void
    {
        config(['integration_safety.enabled' => true, 'integration_safety.task_min_id' => 9000]);
        $this->assertFalse(IntegrationSafety::permitsTask(8999));
        $this->assertTrue(IntegrationSafety::permitsTask(9000));
        config(['integration_safety.enabled' => false]);
        $this->assertTrue(IntegrationSafety::permitsTask(1));
    }
    public function test_selected_users_and_workstations_are_the_only_allowed_test_actors(): void
    {
        config(['integration_safety.enabled' => true, 'integration_safety.user_ids' => [359],
            'integration_safety.workstation_ids' => [3101]]);
        $this->assertTrue(IntegrationSafety::permitsUser(359));
        $this->assertFalse(IntegrationSafety::permitsUser(1));
        $this->assertTrue(IntegrationSafety::permitsWorkstation(3101));
        $this->assertFalse(IntegrationSafety::permitsWorkstation(2835));
    }

    public function test_integration_refuses_the_production_database_even_if_the_name_is_configured(): void
    {
        config(['integration_safety.enabled' => true, 'integration_safety.database' => 'u331423122_qbxinfo',
            'database.connections.'.config('database.default').'.database' => 'u331423122_qbxinfo']);
        $this->expectException(\RuntimeException::class);
        IntegrationSafety::verifyDatabase();
    }

    public function test_email_sink_stops_delivery_even_when_a_mailer_is_selected_explicitly(): void
    {
        config(['integration_safety.enabled' => true,
            'integration_safety.database' => config('database.connections.'.config('database.default').'.database')]);
        $base = storage_path('framework/testing/integration-sink-'.bin2hex(random_bytes(6)));
        $original = storage_path();
        $this->app->useStoragePath($base);
        try {
            (new IntegrationSafetyServiceProvider($this->app))->boot();
            $result = Mail::mailer('array')->raw('Private test contents must not be logged.', function ($message) {
                $message->to('owner@example.test')->subject('Integration delivery capture');
            });
            $this->assertNull($result);
            $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
            $capture = file_get_contents($base.'/app/private/integration-mail-sink.jsonl');
            $record = json_decode(trim($capture), true);
            $this->assertFalse($record['network_delivery']);
            $this->assertSame(1, $record['recipient_count']);
            $this->assertStringNotContainsString('Private test contents', $capture);
        } finally {
            $this->app->useStoragePath($original);
            if (is_file($base.'/app/private/integration-mail-sink.jsonl')) unlink($base.'/app/private/integration-mail-sink.jsonl');
            foreach ([$base.'/app/private', $base.'/app', $base] as $dir) if (is_dir($dir)) rmdir($dir);
        }
    }

    public function test_automatic_update_cannot_replace_the_integration_during_testing(): void
    {
        config(['integration_safety.enabled' => true]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('disabled');
        app(Updater::class)->apply('unused-integration-update', 1);
    }
}
