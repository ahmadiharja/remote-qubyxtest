<?php

namespace Tests\Feature;

use App\Http\Controllers\Operations\NativeDisplayProgramController;
use App\Models\Display;
use App\Models\Task;
use App\Services\Operations\NativeDisplayProgram;
use App\Services\Operations\NativeTaskDelivery;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class NativeDisplayProgramTest extends NativeCalibrationScheduleTest
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['native_policy.programs_enabled' => true]);
        Schema::table('workstations', fn (Blueprint $t) => $t->string('app')->default('PerfectLum'));
        Schema::table('displays', function (Blueprint $t) { $t->integer('client_id')->default(1); $t->string('model')->default('Test display'); $t->boolean('active')->default(1); $t->boolean('connected')->default(1); });
        Schema::create('display_preferences', function (Blueprint $t) { $t->id(); $t->integer('display_id'); $t->string('name'); $t->string('value'); });
        Schema::create('histories', function (Blueprint $t) { $t->id(); $t->integer('display_id'); $t->bigInteger('time'); $t->integer('result'); $t->boolean('disabled')->default(0); $t->softDeletes(); });
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->integer('facility_id'); $t->boolean('enabled')->default(1); $t->boolean('status')->default(1); $t->softDeletes(); });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('guard_name'); });
        Schema::create('model_has_roles', function (Blueprint $t) { $t->integer('role_id'); $t->string('model_type'); $t->integer('model_id'); });
        (require database_path('migrations/2026_10_14_000001_track_native_task_delivery_and_history.php'))->up();
        (require database_path('migrations/2026_11_01_000001_preserve_observed_native_execution.php'))->up();
        (require database_path('migrations/2026_10_31_000001_create_native_display_programs.php'))->up();
        (require database_path('migrations/2026_10_31_000003_separate_native_program_kinds.php'))->up();
        DB::table('users')->insert(['id' => 1, 'facility_id' => 1]);
        DB::table('roles')->insert(['id' => 1, 'name' => 'admin', 'guard_name' => 'web']);
        DB::table('model_has_roles')->insert(['role_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 1]);
        DB::table('displays')->insert(['id' => 1001, 'workstation_id' => 100, 'client_id' => 2]);
        DB::table('settings_names')->insert(['workstation_id' => 100, 'setting_name' => 'taskName', 'setting_value' => json_encode(NativeDisplayProgram::TASKS)]);
    }

    private function service(): NativeDisplayProgram { return app(NativeDisplayProgram::class); }
    private function rule(string $type = 'vwl', array $extra = []): array
    {
        return array_replace(['use' => '*', 'task' => $type, 'frequency' => 'once', 'start_date' => '2026-10-02', 'start_time' => '09:00'], $extra);
    }
    private function program(array $rules, string $level = 'display', int $scope = 1000, string $use = '*'): int
    {
        $id = DB::table('operations_native_programs')->insertGetId(['facility_id' => 1, 'name' => 'Program', 'latest_version' => 1, 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('operations_native_program_revisions')->insert(['program_id' => $id, 'version' => 1, 'definition' => json_encode($this->service()->definition($rules)), 'created_by' => 1, 'created_at' => now()]);
        DB::table('operations_native_program_assignments')->insert(['facility_id' => 1, 'scope_type' => $level, 'scope_id' => $scope, 'clinical_use' => $use, 'program_id' => $id, 'version' => 1, 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        return $id;
    }
    private function req(string $path, array $data): Request
    {
        $r = Request::create($path, 'POST', $data); $s = app('session')->driver(); $s->put('id', 1); $r->setLaravelSession($s); return $r;
    }

    public function test_once_schedule_waits_for_matching_settings_and_does_not_duplicate(): void
    {
        $this->program([$this->rule()], 'facility', 1);
        DB::table('operations_native_targets')->insert(['facility_id' => 1, 'workstation_id' => 100, 'kind' => 'calibration',
            'policy_id' => 1, 'policy_version' => 1, 'state' => 'queued', 'reason' => 'Waiting', 'desired_hash' => str_repeat('a', 64), 'created_at' => now(), 'updated_at' => now()]);
        $this->service()->reconcileWorkstation(100); $this->assertSame(0, DB::table('tasks')->count());
        DB::table('operations_native_targets')->update(['state' => 'matching']);
        $this->service()->reconcileWorkstation(100); $this->service()->reconcileWorkstation(100);
        $this->assertSame(2, DB::table('tasks')->count());
    }

    public function test_feature_disabled_leaves_existing_data_untouched(): void
    {
        $this->program([$this->rule()]); config(['native_policy.programs_enabled' => false]);
        $this->service()->reconcileWorkstation(100); $this->assertSame(0, DB::table('tasks')->count());
        $this->assertSame(0, DB::table('operations_native_program_targets')->count());
        $this->expectException(HttpException::class); app(NativeDisplayProgramController::class)->index($this->req('/policies/display-programs', []));
    }

    public function test_once_delivery_uses_native_boolean_flags_and_lost_response_reuses_identity(): void
    {
        $this->program([$this->rule()]); $this->service()->reconcileWorkstation(100);
        $task = Task::first(); $delivery = app(NativeTaskDelivery::class); $delivery->capturePending($task->display->workstation);
        $first = $delivery->payload($task); $this->assertIsBool($first['disabled']); $this->assertIsBool($first['nthflag']);
        $this->service()->reconcileWorkstation(100); $delivery->capturePending($task->display->workstation);
        $this->assertSame($first, $delivery->payload($task->refresh()));
        $this->assertSame(1, DB::table('native_task_deliveries')->count());
        $this->assertSame(1, (int) DB::table('native_task_deliveries')->first()->revision);
    }

    public function test_different_programs_per_display_and_stable_task_ids_on_retry(): void
    {
        $this->program([$this->rule('con')]); $this->program([$this->rule('vwl')], 'display', 1001);
        $this->service()->reconcileWorkstation(100);
        $ids = DB::table('tasks')->orderBy('id')->pluck('id')->all();
        $this->assertSame(['con', 'vwl'], DB::table('tasks')->orderBy('display_id')->pluck('type')->all());
        $this->assertSame(0, DB::table('workstation_preferences')->count());
        $this->assertSame(2, DB::table('operations_events')->where('event_type', 'policy.program_task_created')->count());
        $this->service()->reconcileWorkstation(100); $this->assertSame($ids, DB::table('tasks')->orderBy('id')->pluck('id')->all());
        $this->assertSame(Carbon::parse('2026-10-02 09:00', 'Asia/Jakarta')->timestamp, (int) DB::table('tasks')->first()->nextrun);
    }

    public function test_inheritance_use_overrides_and_pinned_revision(): void
    {
        $facility = $this->program([$this->rule('vwl')], 'facility', 1);
        $exact = $this->program([$this->rule('con')], 'workstation', 100, 'reviewing');
        DB::table('operations_display_uses')->insert(['display_id' => 1000, 'facility_id' => 1, 'clinical_use' => 'reviewing', 'selected_by' => 1]);
        $this->assertSame($exact, $this->service()->effective(Display::find(1000))['program_id']);
        $this->assertSame($facility, $this->service()->effective(Display::find(1001))['program_id']);
        DB::table('operations_native_program_revisions')->insert(['program_id' => $exact, 'version' => 2, 'definition' => json_encode($this->service()->definition([$this->rule('vwl')])), 'created_by' => 1, 'created_at' => now()]);
        DB::table('operations_native_programs')->where('id', $exact)->update(['latest_version' => 2]);
        $this->assertSame(1, $this->service()->effective(Display::find(1000))['version']);
    }

    public function test_completed_once_survives_reconnect_revision_and_detach_without_rerun(): void
    {
        $this->program([$this->rule()]); $this->service()->reconcileWorkstation(100);
        $task = DB::table('tasks')->first();
        DB::table('tasks')->where('id', $task->id)->update(['nextrun' => 0, 'lastrun' => Carbon::parse('2026-10-02 09:01', 'Asia/Jakarta')->timestamp, 'sync' => 1]);
        Carbon::setTestNow('2026-10-03 12:00 UTC');
        $this->service()->reconcileWorkstation(100); $this->service()->reconcileWorkstation(100);
        $this->assertSame(1, DB::table('tasks')->count()); $this->assertSame(0, (int) DB::table('tasks')->first()->nextrun);
        DB::table('operations_native_program_assignments')->delete(); $this->service()->reconcileWorkstation(100);
        $this->assertSame(1, DB::table('tasks')->count()); $this->assertSame(0, (int) DB::table('tasks')->first()->nextrun);
    }

    public function test_expired_undispatched_once_is_removed_instead_of_executed_late(): void
    {
        $this->program([$this->rule()]); $this->service()->reconcileWorkstation(100);
        Carbon::setTestNow('2026-10-03 12:00 UTC'); $this->service()->reconcileWorkstation(100);
        $this->assertSame(0, DB::table('tasks')->count());
        $this->assertSame('needs_reschedule', DB::table('operations_native_program_targets')->first()->state);
    }

    public function test_manual_schedule_catalog_and_excluded_display_block_only_the_affected_target(): void
    {
        $this->program([$this->rule()], 'facility', 1); $this->service()->reconcileWorkstation(100);
        DB::table('operations_native_program_targets')->delete(); DB::table('tasks')->delete();
        $manual = Task::create(['display_id' => 1000, 'type' => 'vwl', 'schtype' => 1, 'startdate' => '2026.10.02', 'starttime' => '10:00', 'sync' => 0, 'disabled' => 0, 'deleted' => 0]);
        $this->service()->reconcileWorkstation(100);
        $this->assertSame('blocked', DB::table('operations_native_program_targets')->where('display_id', 1000)->value('state'));
        $this->assertSame(2, DB::table('tasks')->count()); $this->assertSame('10:00', $manual->refresh()->starttime);
        DB::table('settings_names')->where('setting_name', 'taskName')->update(['setting_value' => '{}']);
        $this->service()->reconcileWorkstation(100);
        $this->assertSame(2, DB::table('tasks')->count());
        $this->assertSame(1, (int) DB::table('tasks')->where('display_id', 1001)->value('disabled'));
        $this->assertSame(0, (int) $manual->refresh()->disabled);
    }

    public function test_deleted_or_moved_display_never_restores_old_facility_policy(): void
    {
        $this->program([$this->rule()], 'facility', 1); $this->service()->reconcileWorkstation(100);
        DB::table('displays')->where('id', 1000)->update(['is_deleted' => 1]); $this->service()->reconcileWorkstation(100);
        $this->assertNull($this->service()->effective(Display::find(1000)));
        $this->assertFalse(DB::table('tasks')->where('display_id', 1000)->exists());
        DB::table('facilities')->insert(['id' => 2, 'name' => 'Other', 'timezone' => 'UTC']);
        DB::table('workgroups')->insert(['id' => 20, 'facility_id' => 2, 'name' => 'Other']);
        DB::table('workstations')->where('id', 100)->update(['workgroup_id' => 20]);
        $this->service()->reconcileWorkstation(100); $this->assertSame(0, DB::table('tasks')->count());
    }

    public function test_client_edit_is_conflict_and_not_a_server_wins_retry_loop(): void
    {
        $this->program([$this->rule()]); $this->service()->reconcileWorkstation(100); $task = Task::first();
        $delivery = app(NativeTaskDelivery::class); $delivery->capturePending($task->display->workstation);
        DB::table('native_task_deliveries')->where('task_id', $task->id)->update(['observed_at' => now(), 'last_sent_at' => now()]);
        DB::table('tasks')->where('id', $task->id)->update(['sync' => 1]);
        $this->assertFalse($this->service()->acceptsIncoming($task->refresh(), ['starttime' => '11:30']));
        $this->assertFalse($this->service()->permitsDispatch($task->id));
        $this->service()->reconcileWorkstation(100); $this->assertSame(1, DB::table('tasks')->count());
    }

    public function test_explicit_web_schedule_edit_is_retained_and_shown_as_override(): void
    {
        $this->program([$this->rule()]); $this->service()->reconcileWorkstation(100);
        $task = Task::first(); $task->starttime = '10:30'; $task->sync = 0; $task->save();
        $this->service()->reconcileWorkstation(100);
        $this->assertSame('10:30', $task->refresh()->starttime);
        $this->assertSame('web_override', DB::table('operations_native_program_targets')->first()->state);
        $this->assertTrue($this->service()->permitsDispatch($task->id));
        $this->assertSame(1, DB::table('tasks')->count());
        DB::table('displays')->where('id', 1000)->update(['connected' => 0]); $this->service()->reconcileWorkstation(100);
        DB::table('displays')->where('id', 1000)->update(['connected' => 1]); $this->service()->reconcileWorkstation(100);
        $this->assertSame('10:30', $task->refresh()->starttime);
        $this->assertSame(1, DB::table('tasks')->count());
    }

    public function test_matching_echo_without_linked_history_is_never_passed(): void
    {
        $this->program([$this->rule()]); $this->service()->reconcileWorkstation(100); $target = DB::table('operations_native_program_targets')->first();
        app(NativeTaskDelivery::class)->capturePending(Task::first()->display->workstation);
        DB::table('native_task_deliveries')->update(['observed_at' => now()]);
        $this->assertSame('No linked result', $this->service()->evidence($target)['result']);
        DB::table('histories')->insert(['id' => 1, 'display_id' => 1001, 'time' => 100, 'result' => 2]);
        DB::table('native_history_task_links')->insert(['history_id' => 1, 'task_id' => $target->task_id, 'display_id' => 1001, 'created_at' => now()]);
        $this->assertSame('No linked result', $this->service()->evidence($target)['result']);
        DB::table('histories')->where('id', 1)->update(['display_id' => 1000]);
        DB::table('native_history_task_links')->where('history_id', 1)->update(['display_id' => 1000]);
        $this->assertSame('Passed', $this->service()->evidence($target)['result']);
    }

    public function test_definition_rejects_unknown_task_and_duplicate_use_task(): void
    {
        try { $this->service()->definition([$this->rule('unknown-task')]); $this->fail('An unknown task must be rejected'); }
        catch (\Illuminate\Validation\ValidationException) { $this->assertTrue(true); }
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->service()->definition([$this->rule(), $this->rule()]);
    }

    public function test_preview_token_cannot_be_replayed_after_targets_change(): void
    {
        $id = $this->program([$this->rule()]); DB::table('operations_native_program_assignments')->delete();
        $controller = app(NativeDisplayProgramController::class);
        $request = $this->req('/policies/display-programs/preview', ['facility_id' => 1, 'operation' => 'assign', 'scope_type' => 'display', 'scope_id' => 1000, 'clinical_use' => '*', 'program_id' => $id, 'version' => 1]);
        $preview = $controller->preview($request)->getData()['preview'];
        $this->assertSame(0, DB::table('tasks')->count());
        DB::table('displays')->where('id', 1000)->update(['connected' => 0]);
        $this->expectException(HttpException::class);
        $controller->apply($this->req('/policies/display-programs/apply', ['change' => json_encode($preview['change']), 'expires' => $preview['expires'], 'token' => $preview['token']]));
    }

    public function test_preview_apply_works_and_does_not_change_preferences_or_history(): void
    {
        $id = $this->program([$this->rule()]); DB::table('operations_native_program_assignments')->delete();
        $controller = app(NativeDisplayProgramController::class);
        $preview = $controller->preview($this->req('/policies/display-programs/preview', ['facility_id' => 1, 'operation' => 'assign', 'scope_type' => 'display', 'scope_id' => 1001, 'clinical_use' => '*', 'program_id' => $id, 'version' => 1]))->getData()['preview'];
        $controller->apply($this->req('/policies/display-programs/apply', ['change' => json_encode($preview['change']), 'expires' => $preview['expires'], 'token' => $preview['token']]));
        $this->assertSame(1001, (int) DB::table('tasks')->first()->display_id);
        $this->assertSame(0, DB::table('workstation_preferences')->count()); $this->assertSame(0, DB::table('histories')->count());
    }

    public function test_other_facility_and_non_admin_are_rejected(): void
    {
        DB::table('facilities')->insert(['id' => 2, 'name' => 'Other', 'timezone' => 'UTC']);
        $controller = app(NativeDisplayProgramController::class);
        try { $controller->preview($this->req('/policies/display-programs/preview', ['facility_id' => 2, 'operation' => 'detach', 'scope_type' => 'facility', 'scope_id' => 2, 'clinical_use' => '*'])); $this->fail('Cross-facility request allowed'); }
        catch (\Illuminate\Database\Eloquent\ModelNotFoundException) { $this->assertTrue(true); }
        DB::table('roles')->where('id', 1)->update(['name' => 'user']); app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->expectException(HttpException::class);
        $controller->publish($this->req('/policies/display-programs/publish', []));
    }
}
