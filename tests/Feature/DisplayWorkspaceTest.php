<?php

namespace Tests\Feature;

use App\Http\Controllers\DisplayWorkspaceController;
use App\Models\User;
use App\Services\Operations\DisplayWorkspace;
use App\Services\Operations\ScopeAccess;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class DisplayWorkspaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['native_policy.programs_enabled' => true, 'integration_safety.enabled' => false]);
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->integer('facility_id'); $t->boolean('enabled')->default(true); $t->boolean('status')->default(true);
            $t->string('name'); $t->string('fullname')->nullable(); $t->softDeletes();
        });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('guard_name'); });
        Schema::create('model_has_roles', function (Blueprint $t) { $t->integer('role_id'); $t->string('model_type'); $t->integer('model_id'); });
        Schema::create('facilities', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('timezone'); $t->softDeletes(); });
        Schema::create('workgroups', function (Blueprint $t) { $t->id(); $t->integer('facility_id'); $t->string('name'); $t->softDeletes(); });
        Schema::create('workstations', function (Blueprint $t) {
            $t->id(); $t->integer('workgroup_id'); $t->string('name'); $t->string('app');
            $t->timestamp('last_connected')->nullable(); $t->softDeletes();
        });
        Schema::create('displays', function (Blueprint $t) {
            $t->id(); $t->integer('workstation_id'); $t->string('manufacturer'); $t->string('model'); $t->string('serial');
            $t->boolean('active')->default(true); $t->boolean('connected')->default(true); $t->boolean('is_deleted')->default(false); $t->softDeletes();
        });
        foreach (['workstation', 'display'] as $entity) {
            Schema::create($entity.'_preferences', function (Blueprint $t) use ($entity) {
                $t->id(); $t->integer($entity.'_id'); $t->string('name'); $t->string('value'); $t->boolean('sync')->default(true);
            });
        }
        Schema::create('settings_names', function (Blueprint $t) { $t->id(); $t->integer('workstation_id'); $t->string('setting_name'); $t->text('setting_value'); });
        Schema::create('histories', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->integer('type'); $t->string('name'); $t->string('regulation')->default('');
            $t->integer('time'); $t->integer('result'); $t->boolean('disabled')->default(false); $t->softDeletes();
            $t->text('header')->nullable(); $t->text('steps')->nullable();
        });
        Schema::create('task_types', function (Blueprint $t) { $t->string('key'); $t->string('title'); });
        Schema::create('schedule_types', function (Blueprint $t) { $t->integer('client_id'); $t->string('title'); });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('type'); $t->integer('schtype'); $t->integer('user_id')->default(1);
            $t->string('startdate')->nullable(); $t->string('starttime')->nullable(); $t->integer('status')->default(0);
            $t->unsignedBigInteger('nextrun')->default(0); $t->unsignedBigInteger('lastrun')->default(0);
            $t->boolean('activation_known')->default(true); $t->boolean('sync')->default(true);
            $t->boolean('disabled')->default(false); $t->boolean('deleted')->default(false); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('qa_tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('name'); $t->string('freq'); $t->integer('taskStatus')->nullable();
            $t->string('lastrundate')->nullable(); $t->unsignedBigInteger('nextdate'); $t->boolean('sync')->default(true);
            $t->boolean('deleted')->default(false); $t->timestamps(); $t->softDeletes();
        });
        foreach ([
            '2026_09_30_000003_create_operations_foundation', '2026_09_30_000004_create_operations_policies',
            '2026_09_30_000012_create_native_policy_bridge', '2026_10_01_000000_allow_global_native_policies',
            '2026_10_01_000001_add_managed_native_policy_default', '2026_10_14_000001_track_native_task_delivery_and_history',
            '2026_10_31_000001_create_native_display_programs', '2026_10_31_000003_separate_native_program_kinds',
            '2026_11_07_000001_create_display_asset_records',
        ] as $migration) {
            (require database_path("migrations/$migration.php"))->up();
        }
        DB::table('users')->insert(['id' => 1, 'facility_id' => 1, 'name' => 'Reader']);
        DB::table('roles')->insert(['id' => 1, 'name' => 'user', 'guard_name' => 'web']);
        DB::table('model_has_roles')->insert(['role_id' => 1, 'model_id' => 1, 'model_type' => User::class]);
        DB::table('facilities')->insert(['id' => 1, 'name' => 'North', 'timezone' => 'UTC']);
        DB::table('workgroups')->insert(['id' => 2, 'facility_id' => 1, 'name' => 'Reading room']);
        DB::table('workstations')->insert(['id' => 3, 'workgroup_id' => 2, 'name' => 'PC', 'app' => 'PerfectLum', 'last_connected' => now()->subMinute()]);
        DB::table('displays')->insert(['id' => 4, 'workstation_id' => 3, 'manufacturer' => 'AOC', 'model' => 'ABC', 'serial' => '123']);
        DB::table('task_types')->insert([['key' => 'cal', 'title' => 'Calibration'], ['key' => 'con', 'title' => 'Calibration Conformance']]);
        DB::table('schedule_types')->insert([['client_id' => 1, 'title' => 'Once'], ['client_id' => 2, 'title' => 'Daily']]);
        request()->setLaravelSession(app('session')->driver());
        request()->session()->put(['id' => 1, 'role' => 'super']);
    }

    private function page(string $tab = 'overview'): array
    {
        return app(DisplayWorkspace::class)->forDisplay(ScopeAccess::fromRequest(request()), 4, $tab);
    }

    public function test_the_six_display_sections_render_real_data_without_caching_private_pages(): void
    {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        DB::table('roles')->where('id', 1)->update(['name' => 'admin']);
        DB::table('workstation_preferences')->insert(['workstation_id' => 3, 'name' => 'CalibrationType', 'value' => 'DICOM']);
        DB::table('display_preferences')->insert(['display_id' => 4, 'name' => 'InventoryNumber', 'value' => 'Asset-234']);
        DB::table('histories')->insert([
            'id' => 1, 'display_id' => 4, 'type' => 3, 'name' => 'Room verification', 'result' => 2, 'time' => now()->subHour()->timestamp,
        ]);
        DB::table('tasks')->insert(['id' => 2, 'display_id' => 4, 'type' => 'con', 'schtype' => 2, 'nextrun' => now()->addDay()->timestamp]);
        foreach ([
            'overview' => 'Room verification', 'tasks' => 'Calibration Conformance', 'history' => 'Room verification',
            'cal' => 'DICOM', 'asset' => 'Asset-234', 'log' => 'Workstation contact',
        ] as $tab => $content) {
            request()->query->set('tab', $tab);
            $response = app(DisplayWorkspaceController::class)->show(request(), 4, app(DisplayWorkspace::class));
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('data-live-fragment="display-4-'.$tab.'"', $response->getContent());
            $this->assertStringContainsString($content, $response->getContent());
        }
    }

    public function test_workspace_is_read_only_and_uses_the_persisted_role_and_actual_preferences(): void
    {
        DB::table('workstation_preferences')->insert([
            ['workstation_id' => 3, 'name' => 'CalibrationType', 'value' => 'DICOM'],
            ['workstation_id' => 3, 'name' => 'Gamma', 'value' => '2.2'],
        ]);
        DB::table('display_preferences')->insert(['display_id' => 4, 'name' => 'InventoryNumber', 'value' => 'Room 123']);
        DB::enableQueryLog();
        $page = $this->page();
        $this->assertFalse($page['canManage']);
        $this->assertFalse($page['canSchedule']);
        $this->assertSame('AOC ABC', $page['identity']['model']);
        $this->assertSame('Reading room', $page['identity']['workgroup']);
        $this->assertSame('Room 123', $this->page('asset')['asset']['Inventory number']);
        $this->assertSame('DICOM', $this->page('cal')['settings']['Luminance response']);
        $this->assertSame('No result', $page['qa']['label']);
        $this->assertSame('No schedule', $page['schedule']['label']);
        $this->assertSame(0, $page['historyCount']);
        $this->assertCount(4, $page['months']);
        $writes = collect(DB::getQueryLog())->pluck('query')->filter(
            fn ($query) => preg_match('/^\s*(insert|update|delete|replace|alter|drop|create)\b/i', $query)
        );
        $this->assertSame([], $writes->all());
    }

    public function test_only_current_executions_link_to_reports_and_schedule_is_distinct_from_result(): void
    {
        $at = now()->subHour()->timestamp;
        $next = now()->addDay()->timestamp;
        DB::table('tasks')->insert([
            ['id' => 1, 'display_id' => 4, 'type' => 'con', 'schtype' => 1, 'lastrun' => $at, 'nextrun' => 0, 'created_at' => now()->subDay(), 'disabled' => 0],
            ['id' => 2, 'display_id' => 4, 'type' => 'cal', 'schtype' => 2, 'lastrun' => $at, 'nextrun' => $next, 'created_at' => now(), 'disabled' => 0],
            ['id' => 3, 'display_id' => 4, 'type' => 'cal', 'schtype' => 2, 'lastrun' => $at, 'nextrun' => $next, 'created_at' => now()->subDay(), 'disabled' => 1],
        ]);
        $steps = json_encode([['scores' => [
            ['name' => 'Result Max Luminance', 'measured' => '184.9'],
            ['name' => 'AAPM GSDF Deviation', 'measured' => '3.4'],
        ]]]);
        DB::table('histories')->insert([
            ['id' => 10, 'display_id' => 4, 'type' => 3, 'name' => 'Conformance', 'result' => 2, 'time' => $at, 'steps' => $steps],
            ['id' => 11, 'display_id' => 4, 'type' => 2, 'name' => 'Earlier calibration', 'result' => 3, 'time' => $at - 3600, 'steps' => null],
        ]);
        DB::table('native_history_task_links')->insert([
            ['task_id' => 1, 'display_id' => 4, 'history_id' => 10, 'created_at' => now()],
            ['task_id' => 3, 'display_id' => 4, 'history_id' => 11, 'created_at' => now()],
        ]);
        $page = $this->page();
        $tasks = $this->page('tasks')['tasks']->keyBy('id');
        $this->assertSame('Completed', $tasks[1]['status']['label']);
        $this->assertSame(10, $tasks[1]['historyId']);
        $this->assertNull($tasks[1]['nextRun']);
        $this->assertSame(gmdate('d M Y, H:i:s', $at), $tasks[1]['lastRun']);
        $this->assertSame('Not run', $tasks[2]['result']['label']);
        $this->assertNull($tasks[2]['lastRun']);
        $this->assertSame(gmdate('d M Y, H:i', $next), $tasks[2]['nextRun']);
        $this->assertSame('Disabled', $tasks[3]['activation']['label']);
        $this->assertNull($tasks[3]['nextRun']);
        $this->assertNull($tasks[3]['historyId']);
        $this->assertSame([2], $page['upcoming']->pluck('id')->all());
        $this->assertSame('Passed', $page['qa']['label']);
        $this->assertSame('No schedule', $page['schedule']['label']);
        $this->assertSame(10, $page['qaEvidence']['historyId']);
        $this->assertSame([10, 11], $page['history']->pluck('id')->all());
        $history = $this->page('history')['history'];
        $this->assertSame('184.9 cd/m²', $history->first()['lmax']);
        $this->assertSame('3.4%', $history->first()['gsdf']);
        $this->assertTrue($this->page('log')['events']->contains('historyId', 10));
    }

    public function test_standalone_report_does_not_certify_an_assigned_program(): void
    {
        DB::table('operations_native_programs')->insert(['id' => 10, 'facility_id' => 1, 'name' => 'QA plan', 'created_by' => 1]);
        DB::table('operations_native_program_revisions')->insert([
            'program_id' => 10, 'version' => 1, 'created_by' => 1, 'created_at' => now(),
            'definition' => json_encode(['schema' => 'perfectlum-native-program-v2', 'rules' => [['use' => '*', 'task' => 'con']]]),
        ]);
        DB::table('operations_native_program_assignments')->insert([
            'facility_id' => 1, 'scope_type' => 'facility', 'scope_id' => 1, 'program_id' => 10, 'version' => 1, 'created_by' => 1,
        ]);
        DB::table('histories')->insert([
            'id' => 1, 'display_id' => 4, 'type' => 3, 'name' => 'Conformance', 'result' => 2, 'time' => now()->subMinute()->timestamp,
        ]);
        $page = $this->page();
        $this->assertSame('QA plan', $page['policy']['name']);
        $this->assertSame('Facility · North', $page['policy']['source']);
        $this->assertSame('No result', $page['qa']['label']);
        $this->assertSame(1, $page['standalone']['historyId']);
        $this->assertSame('Passed', $page['standalone']['result']['label']);
    }

    public function test_another_facility_cannot_be_opened_by_guessing_a_display_id(): void
    {
        DB::table('facilities')->insert(['id' => 5, 'name' => 'Other', 'timezone' => 'UTC']);
        DB::table('workgroups')->update(['facility_id' => 5]);
        $this->expectException(ModelNotFoundException::class);
        $this->page();
    }

    public function test_chroma_workstations_are_inaccessible_even_if_the_facility_matches(): void
    {
        DB::table('workstations')->update(['app' => 'PerfectChroma']);
        $this->expectException(ModelNotFoundException::class);
        $this->page();
    }
}
