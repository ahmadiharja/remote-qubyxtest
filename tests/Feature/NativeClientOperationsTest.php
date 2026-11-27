<?php

namespace Tests\Feature;

use App\Models\Display;
use App\Models\Task;
use App\Services\Operations\IncidentService;
use App\Services\Operations\NativePolicyMapper;
use App\Services\Operations\QaStatusService;
use App\Services\Operations\RemoteActionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

// The shared vendor junction can otherwise resolve App classes from the primary checkout.
foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) {
    $loader->addPsr4('App\\', realpath(__DIR__.'/../../app'), true);
    $loader->addPsr4('Tests\\', realpath(__DIR__.'/..'), true);
}

class NativeClientOperationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('facilities', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('timezone')->nullable(); $t->softDeletes(); });
        Schema::create('workgroups', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('facility_id'); $t->string('name'); $t->softDeletes(); });
        Schema::create('workstations', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('workgroup_id'); $t->string('name'); $t->string('app'); $t->timestamp('last_connected')->nullable(); $t->softDeletes(); });
        Schema::create('displays', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('workstation_id'); $t->boolean('active'); $t->boolean('connected'); $t->boolean('is_deleted'); $t->softDeletes(); });
        Schema::create('qa_tasks', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('display_id'); $t->string('name'); $t->integer('taskStatus')->nullable(); $t->string('lastrundate')->nullable(); $t->string('nextdate')->nullable(); $t->boolean('deleted')->default(0); $t->softDeletes(); });
        Schema::create('tasks', function (Blueprint $t) { $t->boolean('activation_known')->default(true); $t->id(); $t->unsignedBigInteger('display_id'); $t->string('type'); $t->string('testpattern'); $t->integer('schtype'); $t->string('startdate'); $t->string('starttime'); $t->integer('status'); $t->unsignedBigInteger('nextrun'); $t->unsignedBigInteger('user_id'); $t->boolean('sync'); $t->boolean('deleted'); $t->timestamps(); });
        Schema::create('histories', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('name'); $t->string('regulation')->default('');
            $t->integer('time'); $t->integer('result'); $t->boolean('disabled')->default(0); $t->softDeletes();
        });
        (require database_path('migrations/2026_09_30_000003_create_operations_foundation.php'))->up();
        (require database_path('migrations/2026_09_30_000004_create_operations_policies.php'))->up();
        (require database_path('migrations/2026_09_30_000005_create_operations_agent_and_findings.php'))->up();
        (require database_path('migrations/2026_09_30_000010_make_action_expiry_nullable.php'))->up();
        (require database_path('migrations/2026_09_30_000011_add_incident_evidence_and_refresh.php'))->up();
        (require database_path('migrations/2026_09_30_000012_create_native_policy_bridge.php'))->up();
        (require database_path('migrations/2026_10_01_000000_allow_global_native_policies.php'))->up();
        (require database_path('migrations/2026_10_01_000001_add_managed_native_policy_default.php'))->up();
        DB::table('facilities')->insert(['id' => 1, 'name' => 'Facility', 'timezone' => 'UTC']);
        DB::table('workgroups')->insert(['id' => 10, 'facility_id' => 1, 'name' => 'Group']);
        DB::table('workstations')->insert(['id' => 100, 'workgroup_id' => 10, 'name' => 'PC', 'app' => 'perfectlum', 'last_connected' => now()->subHour()]);
        DB::table('displays')->insert(['id' => 1000, 'workstation_id' => 100, 'active' => 1, 'connected' => 1, 'is_deleted' => 0]);
        DB::table('operations_agent_installations')->insert([
            'id' => 1, 'installation_uuid' => '11111111-1111-1111-1111-111111111111', 'facility_id' => 1,
            'workstation_id' => 100, 'token_hash' => str_repeat('a', 64), 'last_seen_at' => now(),
            'capabilities' => json_encode(['operations' => ['run_qa', 'calibrate', 'identify', 'capture_ambient'], 'display_operations' => ['1000' => ['run_qa', 'calibrate', 'identify', 'capture_ambient']]]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function display(): Display
    {
        return Display::query()->with('workstation.workgroup.facility')->findOrFail(1000);
    }

    public function test_qa_status_uses_native_tasks_and_sync_even_with_fresh_agent_heartbeat(): void
    {
        DB::table('qa_tasks')->insert(['id' => 50, 'display_id' => 1000, 'name' => 'Visual QA', 'taskStatus' => 1,
            'lastrundate' => (string) now()->subDay()->timestamp, 'nextdate' => (string) now()->addDay()->timestamp]);
        DB::table('operations_agent_results')->insert(['installation_id' => 1, 'result_id' => 'reported-pass',
            'payload_hash' => str_repeat('b', 64), 'facility_id' => 1, 'workstation_id' => 100, 'display_id' => 1000,
            'kind' => 'qa', 'test_key' => 'visual', 'result' => 'pass', 'observed_at' => now(), 'received_at' => now()]);
        $status = $this->app->make(QaStatusService::class)->forDisplay($this->display());
        $this->assertSame('failed', $status['result']);
        $this->assertSame('legacy_qa_task', $status['evidence']['source']);
        $this->assertSame('legacy', $status['result_source']);
        $this->assertSame('stale', $status['connection']);
    }

    public function test_agent_capabilities_do_not_enable_native_unsupported_actions(): void
    {
        $this->assertSame(['calibrate'], RemoteActionService::TYPES);
        $actions = $this->app->make(RemoteActionService::class);
        foreach (['run_qa', 'identify', 'capture_ambient', 'calibrate'] as $type) {
            $this->assertFalse($actions->availability($this->display(), $type)['available']);
        }
        DB::table('workstations')->where('id', 100)->update(['last_connected' => now()]);
        $this->assertSame('legacy', $actions->availability($this->display(), 'calibrate')['transport']);
        foreach (['run_qa', 'identify', 'capture_ambient'] as $type) {
            $this->assertFalse($actions->availability($this->display(), $type)['available']);
        }
        $this->expectException(HttpException::class);
        $actions->request($this->display(), 'run_qa', 'visual', 'native-only-qa', 1);
    }

    public function test_native_policy_target_state_is_shown_without_agent_acknowledgement(): void
    {
        DB::table('operations_policies')->insert(['id' => 20, 'facility_id' => 1, 'kind' => 'qa',
            'name' => 'Native QA', 'current_version' => 1, 'created_by' => 1, 'native_mode' => 1,
            'managed_default' => 0, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('operations_policy_revisions')->insert(['policy_id' => 20, 'version' => 1,
            'definition' => json_encode(['schema' => NativePolicyMapper::SCHEMA]), 'created_by' => 1, 'created_at' => now()]);
        DB::table('operations_policy_assignments')->insert(['facility_id' => 1, 'policy_id' => 20,
            'kind' => 'qa', 'scope_type' => 'workstation', 'scope_id' => 100, 'clinical_use' => '*',
            'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('operations_native_targets')->insert(['facility_id' => 1, 'workstation_id' => 100,
            'kind' => 'qa', 'policy_id' => 20, 'policy_version' => 1, 'state' => 'matching',
            'created_at' => now(), 'updated_at' => now()]);
        DB::table('operations_agent_installations')->where('id', 1)->update(['policy_ack' => json_encode(['1000:qa' => 'error'])]);
        $status = $this->app->make(QaStatusService::class)->forDisplay($this->display());
        $this->assertSame('native_client_reported_matching', $status['policy_application']);
        $this->assertSame(20, $status['effective_policy']['policy_id']);
    }

    public function test_stale_client_incident_recovers_only_after_native_sync(): void
    {
        $incidents = $this->app->make(IncidentService::class);
        $incidents->refreshFacility(1);
        $this->assertSame(1, DB::table('operations_incidents')->where('kind', 'client_stale')->where('state', 'open')->count());
        $this->assertSame(0, DB::table('operations_incidents')->whereIn('kind', ['agent_stale', 'policy_pending'])->count());
        $incidents->refreshFacility(1);
        $this->assertSame(1, DB::table('operations_incidents')->where('kind', 'client_stale')->where('state', 'open')->count());
        DB::table('workstations')->where('id', 100)->update(['last_connected' => now()]);
        $incidents->refreshFacility(1);
        $this->assertSame(1, DB::table('operations_incidents')->where('kind', 'client_stale')->where('state', 'resolved')->count());
    }

    public function test_calibration_request_queues_native_task_without_display_policy_definition(): void
    {
        DB::table('workstations')->where('id', 100)->update(['last_connected' => now()]);
        $action = Task::withoutEvents(fn () => $this->app->make(RemoteActionService::class)
            ->request($this->display(), 'calibrate', null, 'native-calibration-1', 1));
        $this->assertSame('legacy', $action->transport);
        $this->assertSame('awaiting_sync', $action->state);
        $this->assertSame(['test_key' => null, 'policy_kind' => 'calibration'], json_decode($action->payload, true));
        $this->assertSame('cal', DB::table('tasks')->where('id', $action->legacy_task_id)->value('type'));
        $this->app->make(RemoteActionService::class)->markLegacySent((int) $action->legacy_task_id);
        $this->assertSame('sent_unconfirmed', DB::table('operations_remote_actions')->where('id', $action->id)->value('state'));
    }

    public function test_historical_agent_action_cannot_be_canceled_or_closed(): void
    {
        DB::table('operations_remote_actions')->insert(['id' => 80, 'facility_id' => 1, 'workstation_id' => 100,
            'display_id' => 1000, 'action_type' => 'run_qa', 'idempotency_key' => 'old-agent-action',
            'payload_hash' => str_repeat('c', 64), 'payload' => '{}', 'transport' => 'agent_v1',
            'state' => 'execution_unconfirmed', 'requested_by' => 1, 'expires_at' => now()->addDay(),
            'created_at' => now(), 'updated_at' => now()]);
        $action = DB::table('operations_remote_actions')->where('id', 80)->first();
        $service = $this->app->make(RemoteActionService::class);
        try {
            $service->cancel($action, 1);
            $this->fail('Historical action cancellation should be rejected.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        try {
            $service->closeUnconfirmed($action, 1);
            $this->fail('Historical action closure should be rejected.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $this->assertSame('execution_unconfirmed', DB::table('operations_remote_actions')->where('id', 80)->value('state'));
    }

    public function test_native_delivery_marker_does_not_touch_agent_transport_rows(): void
    {
        DB::table('operations_remote_actions')->insert(['id' => 81, 'facility_id' => 1, 'workstation_id' => 100,
            'display_id' => 1000, 'action_type' => 'calibrate', 'idempotency_key' => 'old-agent-calibration',
            'payload_hash' => str_repeat('d', 64), 'payload' => '{}', 'transport' => 'agent_v1',
            'state' => 'awaiting_sync', 'requested_by' => 1, 'legacy_task_id' => 990,
            'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now()]);
        $this->app->make(RemoteActionService::class)->markLegacySent(990);
        $this->assertSame('awaiting_sync', DB::table('operations_remote_actions')->where('id', 81)->value('state'));
    }

    public function test_native_sync_routes_remain_and_agent_v1_routes_are_retired(): void
    {
        $registered = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => [$route->uri(), $route->methods()]);
        foreach ([['api/sync', 'GET'], ['api/sync', 'POST'], ['api/register', 'POST'], ['api/unregister', 'POST']] as [$uri, $method]) {
            $this->assertTrue($registered->contains(fn ($route) => $route[0] === $uri && in_array($method, $route[1], true)), "$method $uri should remain registered");
        }
        $this->assertFalse($registered->contains(fn ($route) => str_starts_with($route[0], 'api/agent/v1')));
        $this->assertFalse($registered->contains(fn ($route) => str_starts_with($route[0], 'agent-setup/') && $route[0] !== 'agent-setup'));
        $redirect = Route::getRoutes()->getByName('operations.agent-setup');
        $this->assertSame('agent-setup', $redirect?->uri());
        $this->assertContains('auth', $redirect->gatherMiddleware());
        $this->assertSame('organization-info', $redirect->defaults['destination'] ?? null);
    }
    public function test_tg18_schedule_and_latest_history_are_in_qa_overview_without_treating_patterns_as_qa(): void {
        DB::table('tasks')->insert(['display_id'=>1000,'type'=>'tqq','testpattern'=>'','schtype'=>1,
            'startdate'=>'2026-10-20','starttime'=>'12:00','status'=>0,'nextrun'=>now()->addDay()->timestamp,'user_id'=>1,'sync'=>1,'deleted'=>0]);
        $first=app(QaStatusService::class)->forDisplay($this->display());
        $this->assertSame('on_time',$first['schedule']); $this->assertSame('no_result',$first['result']);
        $this->assertSame(1,$first['expected_count']); $this->assertSame(0,$first['evidence_count']);
        DB::table('histories')->insert([
            ['display_id'=>1000,'name'=>'TG18-QC QA Test','regulation'=>'TG18-QC QA Test','time'=>now()->timestamp,'result'=>3],
            ['display_id'=>1000,'name'=>'TG18-QC QA Test','regulation'=>'TG18-QC QA Test','time'=>now()->subHour()->timestamp,'result'=>2],
            ['display_id'=>1000,'name'=>'Display Test Pattern','regulation'=>'SMPTE','time'=>now()->addHour()->timestamp,'result'=>2],
        ]);
        $service=app(QaStatusService::class); $service->warm(collect([$this->display()]));
        $second=$service->forDisplay($this->display());
        $this->assertSame('failed',$second['result']); $this->assertSame(1,$second['evidence_count']);
        $this->assertSame('native_history',$second['evidence']['source']);
        DB::table('histories')->where('regulation','TG18-QC QA Test')->delete();
        $third=app(QaStatusService::class)->forDisplay($this->display());
        $this->assertSame('no_result',$third['result']);
    }

}
