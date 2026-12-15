<?php

namespace Tests\Feature;

use App\Http\Controllers\Operations\IncidentController;
use App\Http\Controllers\Operations\OverviewController;
use App\Models\Display;
use App\Models\Task;
use App\Services\Operations\EventRecorder;
use App\Services\Operations\IncidentService;
use App\Services\Operations\NativePolicyMapper;
use App\Services\Operations\QaStatusService;
use App\Services\Operations\RemoteActionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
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
        Schema::table('tasks', function (Blueprint $t) {
            $t->boolean('disabled')->default(false); $t->unsignedBigInteger('lastrun')->default(0); $t->softDeletes();
        });
        Schema::create('histories', function (Blueprint $t) {
            $t->integer('type')->default(0); $t->text('header')->nullable();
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

    private function nativeTask(string $type, int $due, array $extra = []): int
    {
        return DB::table('tasks')->insertGetId($extra + [
            'display_id' => 1000, 'type' => $type, 'testpattern' => '', 'schtype' => 5,
            'startdate' => '2025-02-20', 'starttime' => '09:00', 'status' => 0,
            'nextrun' => $due, 'user_id' => 1, 'sync' => 1, 'deleted' => 0,
        ]);
    }

    private function report(int $type, int $result, int $minutesAgo, array $extra = []): int
    {
        return DB::table('histories')->insertGetId($extra + [
            'display_id' => 1000, 'type' => $type, 'result' => $result,
            'name' => [2 => 'Calibration (DICOM)', 3 => 'Calibration Conformance (DICOM)', 11 => 'Luminance Conformance'][$type] ?? 'Pattern',
            'regulation' => 'Test protocol', 'time' => now()->subMinutes($minutesAgo)->timestamp,
        ]);
    }

    private function reader(array $parameters = []): Request
    {
        Schema::table('qa_tasks', fn (Blueprint $t) => $t->timestamps());
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->integer('facility_id'); $t->boolean('enabled')->default(true); $t->boolean('status')->default(true);
            $t->string('name')->nullable(); $t->string('fullname')->nullable(); $t->softDeletes();
        });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('guard_name'); });
        Schema::create('model_has_roles', function (Blueprint $t) { $t->integer('role_id'); $t->string('model_type'); $t->integer('model_id'); });
        Schema::create('task_types', function (Blueprint $t) { $t->string('key'); $t->string('title'); });
        Schema::create('display_preferences', function (Blueprint $t) { $t->integer('display_id'); $t->string('name'); $t->string('value'); });
        Schema::create('workstation_preferences', function (Blueprint $t) { $t->id(); $t->integer('workstation_id'); $t->string('name'); $t->string('value'); });
        DB::table('users')->insert(['id' => 1, 'facility_id' => 1, 'fullname' => 'Example Operator']);
        DB::table('roles')->insert(['id' => 1, 'name' => 'user', 'guard_name' => 'web']);
        DB::table('model_has_roles')->insert(['role_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 1]);
        DB::table('task_types')->insert(['key' => 'cal', 'title' => 'Display Calibration']);
        $request = Request::create('/incidents', 'GET', $parameters);
        $request->setLaravelSession(app('session')->driver());
        $request->session()->put('id', 1);
        $this->app->instance('request', $request);
        return $request;
    }

    public function test_additional_checks_count_latest_conformance_and_pending_quarterly_schedule(): void
    {
        $request = $this->reader();
        $due = now()->addMonths(3)->timestamp;
        $task = $this->nativeTask('con', $due);
        $this->nativeTask('cal', now()->subDay()->timestamp);
        $this->nativeTask('con', now()->subDay()->timestamp, ['disabled' => 1]);
        $this->nativeTask('con', now()->subDay()->timestamp, ['activation_known' => 0]);
        $this->nativeTask('con', now()->subDay()->timestamp, ['deleted_at' => now()]);
        $this->nativeTask('con', now()->subDay()->timestamp, ['schtype' => 1, 'lastrun' => now()->timestamp]);
        $this->report(3, 3, 75);
        $pass = $this->report(3, 2, 60);
        $this->report(3, 3, 50, ['disabled' => 1]);
        $this->report(3, 3, 40, ['deleted_at' => now()]);
        $this->report(3, 4, 30);
        $this->report(2, 3, 20);
        $this->report(41, 3, 5);
        $this->report(3, 3, -10);
        $data = app(OverviewController::class)->index($request)->getData();
        $status = $data['rows']->first()['status'];
        $this->assertSame('pass', $status['result']);
        $this->assertSame('on_time', $status['schedule']);
        $this->assertSame($pass, $status['evidence']['id']);
        $this->assertSame(1, $status['expected_count']);
        $this->assertSame($task, $status['next_check']['task_id']);
        $this->assertSame($due, strtotime($status['next_due_at']));
        $this->assertSame(0, $data['nativeQa']->first()['schedules']);
        $this->assertSame('quarterly', $status['next_check']['frequency']);
        $html = view('operations.partials.qa-evidence-overview', $data + [
            'resultLabels' => ['pass' => 'Pass', 'no_result' => 'No result'],
            'scheduleLabels' => ['on_time' => 'On time'],
            'connectionLabels' => ['stale' => 'Stale'],
        ])->render();
        $this->assertStringContainsString('Quarterly', $html);
        $this->assertStringContainsString('Calibration Conformance (DICOM)', $html);
        $failed = $this->report(11, 3, 100);
        $this->report(11, 2, 100, ['time' => DB::table('histories')->where('id', $failed)->value('time')]);
        $status = app(QaStatusService::class)->forDisplay($this->display());
        $this->assertSame('failed', $status['result']);
        $this->assertSame(2, $status['expected_count']);
        $this->assertSame('vwl', $status['evidence']['task_type']);
    }

    public function test_overview_filters_are_independent_and_scoped_before_counting(): void
    {
        $request = $this->reader();
        $this->nativeTask('con', now()->subDay()->timestamp);
        $this->report(3, 2, 5);
        DB::table('displays')->insert(['id' => 1001, 'workstation_id' => 100, 'active' => 1, 'connected' => 0, 'is_deleted' => 0]);
        DB::table('display_preferences')->insert(['display_id' => 1001, 'name' => 'exclude', 'value' => 'true']);
        DB::table('workstation_preferences')->insert(['workstation_id' => 100, 'name' => 'DataBaseSynchronizationInterval', 'value' => '60']);
        DB::table('facilities')->insert(['id' => 2, 'name' => 'Other']);
        DB::table('workgroups')->insert(['id' => 20, 'facility_id' => 2, 'name' => 'Other group']);
        DB::table('workstations')->insert(['id' => 200, 'workgroup_id' => 20, 'name' => 'Other PC', 'app' => 'PerfectLum']);
        DB::table('displays')->insert(['id' => 2000, 'workstation_id' => 200, 'active' => 1, 'connected' => 1, 'is_deleted' => 0]);
        foreach ([
            [['schedule' => 'overdue'], [1000]],
            [['result' => 'pass'], [1000]],
            [['connection' => 'offline'], [1001]],
            [['result' => 'not_tested'], [1001]],
            [['result' => 'issue'], []],
            [['schedule' => 'overdue', 'connection' => 'offline'], []],
        ] as [$params, $expected]) {
            $request->query->replace($params);
            $data = app(OverviewController::class)->index($request)->getData();
            $this->assertSame(2, $data['counts']['total']);
            $this->assertSame(1, $data['counts']['offline']);
            $this->assertSame(1, $data['counts']['overdue']);
            $this->assertSame($expected, $data['rows']->pluck('display.id')->all());
        }
        $request->query->replace(['monitored' => '1', 'result' => 'pass']);
        $data = app(OverviewController::class)->index($request)->getData();
        $this->assertSame(1, $data['counts']['total']);
        $this->assertSame(0, $data['counts']['offline']);
        $this->assertSame('online', $data['rows']->first()['connection']['state']);
    }

    public function test_native_conformance_is_product_specific_and_calibration_cannot_supply_a_pass(): void
    {
        $this->nativeTask('con', now()->addDay()->timestamp);
        $this->report(2, 2, 10);
        $this->assertSame('no_result', app(QaStatusService::class)->forDisplay($this->display())['result']);
        $this->report(3, 2, 5);
        DB::table('workstations')->update(['app' => 'PerfectChroma']);
        $status = app(QaStatusService::class)->forDisplay($this->display());
        $this->assertSame('no_result', $status['result']);
        $this->assertSame('no_schedule', $status['schedule']);
    }

    public function test_qa_and_incidents_recognize_perfectlum_editions_and_only_fall_back_for_missing_app(): void
    {
        $request = $this->reader();
        $this->nativeTask('con', now()->addMonths(3)->timestamp);
        $this->nativeTask('cal', now()->subDay()->timestamp);
        $this->report(2, 3, 15);
        $this->report(3, 2, 5);
        DB::table('workstation_preferences')->insert(['workstation_id' => 100, 'name' => 'appname', 'value' => 'PerfectLum 4 for Vendor']);
        foreach (['PerfectLum 4 for Vendor', 'PerfectLum PL4', 'PerfectLum Suite 4', '', 'PerfectLuminary', 'PerfectChroma'] as $app) {
            DB::table('workstations')->update(['app' => $app]);
            $lum = !in_array($app, ['PerfectLuminary', 'PerfectChroma'], true);
            $rows = app(OverviewController::class)->index($request)->getData()['rows'];
            $this->assertCount($lum ? 1 : 0, $rows, $app);
            $status = $lum ? $rows->first()['status'] : app(QaStatusService::class)->forDisplay($this->display());
            $this->assertSame($lum ? 'pass' : 'no_result', $status['result'], $app);
            $this->assertSame($lum ? 'quarterly' : null, $status['next_check']['frequency'] ?? null, $app);
            $evidence = app(IncidentController::class)->index($request)->getData()['evidence'];
            $this->assertSame($lum ? 1 : 0, $evidence['counts']['overdue'], $app);
            $this->assertSame($lum ? 1 : 0, $evidence['failed_runs'], $app);
        }
    }

    public function test_vendor_edition_requires_linked_evidence_for_program_owned_checks(): void
    {
        $request = $this->reader();
        config(['native_policy.programs_enabled' => true]);
        (require database_path('migrations/2026_10_14_000001_track_native_task_delivery_and_history.php'))->up();
        (require database_path('migrations/2026_10_31_000001_create_native_display_programs.php'))->up();
        (require database_path('migrations/2026_10_31_000003_separate_native_program_kinds.php'))->up();
        DB::table('workstations')->update(['app' => 'PerfectLum 4 for Vendor']);
        DB::table('operations_native_programs')->insert([
            'id' => 1, 'facility_id' => 1, 'name' => 'Example QA', 'latest_version' => 1, 'created_by' => 1,
        ]);
        DB::table('operations_native_program_revisions')->insert([
            'program_id' => 1, 'version' => 1, 'created_by' => 1, 'created_at' => now(),
            'definition' => json_encode(['schema' => 'perfectlum-native-program-v2', 'rules' => [['use' => '*', 'task' => 'con']]]),
        ]);
        DB::table('operations_native_program_assignments')->insert([
            'facility_id' => 1, 'scope_type' => 'display', 'scope_id' => 1000, 'program_id' => 1, 'version' => 1, 'created_by' => 1,
        ]);
        $this->report(3, 3, 30);
        $pass = $this->report(3, 2, 5);
        $data = app(OverviewController::class)->index($request)->getData();
        $status = $data['rows']->first()['status'];
        $this->assertSame('Example QA', $status['effective_program']['name']);
        $this->assertSame('no_result', $status['result']);
        $this->assertSame(1, $status['expected_count']);
        $this->assertSame(0, $status['evidence_count']);
        $this->assertNull($status['evidence']);
        $this->assertSame('no_result', $status['program_tasks'][0]['result']);
        $this->assertSame([$pass], array_column($status['standalone_reports'], 'id'));
        $html = view('operations.partials.qa-evidence-overview', $data + [
            'resultLabels' => ['pass' => 'Pass', 'no_result' => 'No result'],
            'scheduleLabels' => ['no_schedule' => 'No schedule'],
            'connectionLabels' => ['stale' => 'Stale'],
        ])->render();
        $this->assertStringContainsString('Standalone · Pass', $html);
        $this->assertStringContainsString('Standalone client reports', $html);
        $this->assertStringContainsString(route('history.reports', ['history_id' => $pass]), $html);
        $this->assertStringContainsString(gmdate('d M Y H:i', $status['standalone_reports'][0]['observed_at']), $html);
        $this->assertStringContainsString('No linked result', $html);
        $this->assertStringNotContainsString('No PC client QA run evidence', $html);
        $this->assertStringNotContainsString('No current PC client QA result', $html);

        $task = $this->nativeTask('con', now()->addMonth()->timestamp);
        DB::table('operations_native_program_targets')->insert([
            'facility_id' => 1, 'workstation_id' => 100, 'display_id' => 1000, 'task_type' => 'con',
            'program_id' => 1, 'version' => 1, 'assignment_id' => 1, 'desired_hash' => str_repeat('a', 64),
            'task_id' => $task, 'state' => 'matching', 'reason' => 'Example',
        ]);
        DB::table('native_history_task_links')->insert(['history_id' => $pass, 'display_id' => 1000, 'task_id' => $task, 'created_at' => now()]);
        $linked = app(QaStatusService::class)->forDisplay($this->display());
        $this->assertSame('pass', $linked['result']);
        $this->assertSame(1, $linked['evidence_count']);
        $this->assertSame([], $linked['standalone_reports']);
    }

    public function test_incident_page_shows_later_matching_pass_and_overdue_task_without_creating_findings(): void
    {
        $request = $this->reader();
        $this->report(2, 3, 100);
        $this->report(2, 3, 90);
        $this->report(3, 3, 80);
        $this->report(3, 2, 70);
        $this->report(2, 2, 50, ['disabled' => 1]);
        $this->report(2, 5, 40);
        $this->report(2, 2, 30, ['name' => 'Calibration (Gamma)']);
        DB::table('facilities')->insert(['id' => 2, 'name' => 'Other facility', 'timezone' => 'UTC']);
        DB::table('workgroups')->insert(['id' => 20, 'facility_id' => 2, 'name' => 'Other group']);
        DB::table('workstations')->insert(['id' => 200, 'workgroup_id' => 20, 'name' => 'Other PC', 'app' => 'PerfectLum']);
        DB::table('displays')->insert([
            ['id' => 777, 'workstation_id' => 200, 'active' => 1, 'connected' => 1, 'is_deleted' => 0],
            ['id' => 778, 'workstation_id' => 100, 'active' => 1, 'connected' => 1, 'is_deleted' => 0],
        ]);
        DB::table('display_preferences')->insert(['display_id' => 778, 'name' => 'exclude', 'value' => '1']);
        foreach ([777, 778] as $hidden) {
            $this->report(2, 3, 20, ['display_id' => $hidden]);
            $this->nativeTask('cal', now()->subHour()->timestamp, ['display_id' => $hidden]);
        }
        $this->nativeTask('cal', now()->subDay()->timestamp, ['schtype' => 1, 'sync' => 0, 'lastrun' => now()->subWeek()->timestamp]);
        $this->nativeTask('cal', now()->subDay()->timestamp, ['schtype' => 1, 'lastrun' => now()->timestamp]);
        $data = app(IncidentController::class)->index($request)->getData();
        $this->assertSame(3, $data['evidence']['failed_runs']);
        $this->assertSame(['failed', 'overdue', 'passed_since'], $data['evidence']['rows']->pluck('state')->all());
        $this->assertSame('Calibration (DICOM)', $data['evidence']['rows']->first()['name']);
        $html = view('operations.partials.incident-evidence', $data)->render();
        $this->assertStringContainsString('Passed since failure · 1', $html);
        $this->assertStringContainsString('Overdue tasks · 1', $html);
        $this->assertSame(0, DB::table('operations_incidents')->count());
        $this->assertSame(0, DB::table('operations_events')->count());
        $this->assertSame(0, DB::table('operations_reconciliations')->count());
    }

    public function test_explicit_refresh_exposes_native_qa_evidence_and_a_later_pass_recovers_it(): void
    {
        $request = $this->reader();
        $this->nativeTask('con', now()->subDay()->timestamp);
        $this->report(3, 3, 10);
        DB::table('workstations')->update(['last_connected' => now()]);
        app(IncidentService::class)->refreshFacility(1);
        $data = app(IncidentController::class)->index($request)->getData();
        $this->assertEqualsCanonicalizing(['native_history', 'native_task'], $data['incidents']->pluck('evidence_type')->all());
        $this->report(3, 2, 5);
        DB::table('tasks')->update(['nextrun' => now()->addDay()->timestamp]);
        app(IncidentService::class)->refreshFacility(1);
        $this->assertSame(2, DB::table('operations_incidents')->where('state', 'resolved')->count());
    }

    public function test_event_labels_and_actor_names_respect_facility_scope_and_preserve_audit_keys(): void
    {
        $request = $this->reader(['tab' => 'events']);
        DB::table('users')->insert(['id' => 2, 'facility_id' => 2, 'fullname' => 'Hidden Operator']);
        $events = app(EventRecorder::class);
        $events->record(1, 1, 'web', 'policy.assigned', 'assignment', 1, 'Assignment saved');
        $events->record(1, 2, 'web', 'policy.created', 'policy', 1, 'Settings saved');
        $events->record(2, 2, 'web', 'policy.created', 'policy', 2, 'Out of scope');
        $data = app(IncidentController::class)->index($request)->getData();
        $html = view('operations.partials.event-rows', $data)->render();
        foreach (['Example Operator', 'Policy assigned', 'Policy created', 'policy.assigned', 'User #2'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertStringNotContainsString('Hidden Operator', $html);
        $this->assertStringNotContainsString('Out of scope', $html);
        $request->query->set('q', 'Policy assigned');
        $this->assertSame(1, app(IncidentController::class)->index($request)->getData()['events']->total());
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
