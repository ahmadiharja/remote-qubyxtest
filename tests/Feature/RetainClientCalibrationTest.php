<?php

namespace Tests\Feature;

use App\Services\Operations\NativeDisplayProgram;
use App\Services\Operations\NativePolicyMapper;
use App\Services\Operations\NativePolicyMaterializer;
use App\Services\Operations\RetainClientCalibration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RetainClientCalibrationTest extends NativeCalibrationScheduleTest
{
    private function conflict(): RetainClientCalibration
    {
        Schema::table('workstations', function (Blueprint $table) {
            $table->string('app')->default('PerfectLum');
            $table->timestamp('last_connected')->nullable();
        });
        Schema::table('displays', fn (Blueprint $table) => $table->boolean('active')->default(true));
        (require database_path('migrations/2026_10_31_000001_create_native_display_programs.php'))->up();
        (require database_path('migrations/2026_10_31_000003_separate_native_program_kinds.php'))->up();
        DB::table('workstations')->where('id', 100)->update(['last_connected' => now('UTC')]);
        DB::table('settings_names')->where('setting_name', 'CalibrationType')
            ->update(['setting_value' => json_encode(['DICOM' => 'DICOM', 'Gamma' => 'Gamma'])]);
        DB::table('settings_names')->where('setting_name', 'CalibrationPresents')
            ->update(['setting_value' => json_encode(['1' => 'Custom', '3' => 'DICOM + D65'])]);
        foreach (['UsedRegulation' => ['DIN 6868-157' => 'DIN 6868-157'], 'DIN 6868-157' => ['5' => 'Mammography']] as $name => $values) {
            DB::table('settings_names')->insert(['workstation_id' => 100, 'setting_name' => $name, 'setting_value' => json_encode($values)]);
        }
        $mapper = app(NativePolicyMapper::class);
        $this->directPolicy(1, 'calibration', $mapper->validateDefinition('calibration', [
            'response' => 'Gamma', 'gamma' => 2.2, 'gamut' => 'native', 'icc' => false,
            'white_mode' => 'native', 'black_mode' => 'native', 'temperature_mode' => 'native',
        ], ['type' => 'none']));
        $this->directPolicy(2, 'qa', $mapper->validateDefinition('qa', [
            'regulation' => 'DIN 6868-157', 'classification' => '5', 'auto_daily_tests' => true,
        ], []));
        // A normal detach would replay this earlier baseline. Retention must leave it alone.
        DB::table('workstation_preferences')->insert([
            'workstation_id' => 100, 'name' => 'Gamma', 'value' => '1.8', 'sync' => 1,
        ]);
        $bridge = app(NativePolicyMaterializer::class);
        $bridge->reconcileWorkstation(100);
        $owned = DB::table('operations_native_keys')->where('workstation_id', 100)->pluck('owned_value', 'name')->all();
        $bridge->markSent(100, array_keys($owned));
        DB::table('workstation_preferences')->where('workstation_id', 100)->update(['sync' => 1]);
        $bridge->observeIncoming(100, $owned);
        $reported = ['CalibrationType' => 'DICOM', 'CalibrationPresents' => '3', 'AdjustColorTemperature' => 'true'];
        $bridge->observeIncoming(100, $reported);
        foreach ($reported as $name => $value) {
            DB::table('workstation_preferences')->where('workstation_id', 100)->where('name', $name)
                ->update(['value' => $value, 'updated_at' => now('UTC')]);
        }
        DB::table('tasks')->insert(['display_id' => 1000, 'type' => 'con', 'schtype' => 5, 'sync' => 1, 'nextrun' => now()->addMonth()->timestamp]);
        $this->assertDatabaseHas('operations_native_targets', ['workstation_id' => 100, 'kind' => 'calibration', 'state' => 'conflict']);
        $this->assertDatabaseHas('operations_native_targets', ['workstation_id' => 100, 'kind' => 'qa', 'state' => 'matching']);
        return app(RetainClientCalibration::class);
    }

    private function directPolicy(int $id, string $kind, array $definition): void
    {
        DB::table('operations_policies')->insert([
            'id' => $id, 'facility_id' => 1, 'name' => 'Example '.$kind, 'kind' => $kind,
            'current_version' => 1, 'native_mode' => 1, 'created_by' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('operations_policy_revisions')->insert([
            'policy_id' => $id, 'version' => 1, 'definition' => json_encode($definition), 'created_by' => 1, 'created_at' => now(),
        ]);
        DB::table('operations_policy_assignments')->insert([
            'facility_id' => 1, 'policy_id' => $id, 'kind' => $kind, 'scope_type' => 'workstation', 'scope_id' => 100,
            'clinical_use' => '*', 'created_by' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function snapshot(bool $includeCalibration = true): array
    {
        $snapshot = [];
        foreach (['workstation_preferences', 'tasks', 'operations_native_schedule_targets', 'operations_native_program_targets',
            'operations_policies', 'operations_policy_revisions', 'operations_policy_assignments', 'operations_native_targets', 'operations_native_keys'] as $table) {
            $rows = DB::table($table)->orderBy('id');
            if (!$includeCalibration && in_array($table, ['operations_policy_assignments', 'operations_native_targets', 'operations_native_keys'], true)) {
                $rows->where('kind', 'qa');
            }
            $snapshot[$table] = $rows->get()->map(fn ($row) => (array) $row)->all();
        }
        return $snapshot;
    }

    private function assertRejected(callable $action): void
    {
        $before = $this->snapshot();
        $events = DB::table('operations_events')->count();
        try {
            $action();
            $this->fail('Unsafe calibration retention was accepted.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode(), $exception->getMessage());
        }
        $this->assertSame($before, $this->snapshot());
        $this->assertDatabaseCount('operations_events', $events);
    }

    public function test_retaining_dicom_releases_only_direct_calibration_and_preserves_settings_tasks_and_qa(): void
    {
        $service = $this->conflict();
        $before = $this->snapshot();
        $preview = $service->preview(100, 1);
        $this->assertNotEmpty($preview['token']);
        $this->assertSame(['managed' => 'Gamma', 'retained' => 'DICOM'], $preview['changes']['CalibrationType']);
        $this->assertSame('3', $preview['changes']['CalibrationPresents']['retained']);
        $this->assertSame('true', $preview['changes']['AdjustColorTemperature']['retained']);
        $this->assertSame($before, $this->snapshot());
        $this->assertDatabaseCount('operations_events', 0);
        $protected = $this->snapshot(false);
        $service->apply(100, 1, $preview['token']);
        $this->assertSame($protected, $this->snapshot(false));
        $this->assertDatabaseMissing('operations_policy_assignments', ['kind' => 'calibration', 'scope_type' => 'workstation', 'scope_id' => 100]);
        $this->assertDatabaseMissing('operations_native_keys', ['workstation_id' => 100, 'kind' => 'calibration']);
        $this->assertDatabaseHas('operations_native_targets', [
            'workstation_id' => 100, 'kind' => 'calibration', 'state' => 'released',
            'policy_id' => null, 'policy_version' => null, 'assignment_id' => null, 'desired_hash' => null,
        ]);
        $event = DB::table('operations_events')->where('event_type', 'policy.client_calibration_retained')->sole();
        $this->assertSame(1, $event->facility_id);
        $this->assertSame('cli', $event->source);
        $this->assertSame('workstation', $event->subject_type);
        $this->assertSame(100, $event->subject_id);
        $this->assertEquals([
            'workstation_id' => 100, 'policy_id' => 1, 'assignment_id' => $preview['assignment_id'],
            'policy_version' => 1, 'policy_kind' => 'calibration', 'scope_type' => 'workstation',
        ], json_decode($event->metadata, true, 512, JSON_THROW_ON_ERROR));
        $released = $this->snapshot();
        app(NativePolicyMaterializer::class)->reconcileWorkstation(100);
        $this->assertSame($released, $this->snapshot(), 'The next reconciliation must not requeue a baseline or a task.');
        $this->assertRejected(fn () => $service->apply(100, 1, $preview['token']));
    }

    public function test_synced_preference_change_invalidates_the_preview(): void
    {
        $service = $this->conflict();
        $preview = $service->preview(100, 1);
        DB::table('workstation_preferences')->where('workstation_id', 100)->where('name', 'Gamma')->update(['value' => '2.4']);
        $this->assertRejected(fn () => $service->apply(100, 1, $preview['token']));
    }

    public function test_pending_owned_setting_blocks_retention(): void
    {
        $service = $this->conflict();
        DB::table('workstation_preferences')->where('workstation_id', 100)->where('name', 'CalibrationType')->update(['sync' => 0]);
        $this->assertRejected(fn () => $service->preview(100, 1));
    }

    public function test_stale_contact_after_preview_blocks_retention(): void
    {
        $service = $this->conflict();
        $preview = $service->preview(100, 1);
        DB::table('workstations')->where('id', 100)->update(['last_connected' => now('UTC')->subMinutes(16)]);
        $this->assertRejected(fn () => $service->apply(100, 1, $preview['token']));
        $this->assertRejected(fn () => $service->preview(100, 1));
    }

    public function test_future_qa_program_on_another_display_blocks_the_whole_workstation_release(): void
    {
        config(['native_policy.programs_enabled' => true]);
        $service = $this->conflict();
        DB::table('displays')->insert(['id' => 1001, 'workstation_id' => 100]);
        $preview = $service->preview(100, 1);
        $definition = app(NativeDisplayProgram::class)->definition([[
            'use' => '*', 'task' => 'vwl', 'frequency' => 'once',
            'start_date' => now('Asia/Jakarta')->addDays(2)->toDateString(), 'start_time' => '09:30',
        ]]);
        DB::table('operations_native_programs')->insert([
            'id' => 5, 'facility_id' => 1, 'name' => 'Future QA', 'kind' => 'qa', 'latest_version' => 1, 'created_by' => 1,
        ]);
        DB::table('operations_native_program_revisions')->insert([
            'program_id' => 5, 'version' => 1, 'definition' => json_encode($definition), 'created_by' => 1, 'created_at' => now(),
        ]);
        DB::table('operations_native_program_assignments')->insert([
            'facility_id' => 1, 'kind' => 'qa', 'program_id' => 5, 'version' => 1,
            'scope_type' => 'display', 'scope_id' => 1001, 'clinical_use' => '*',
            'created_by' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertRejected(fn () => $service->apply(100, 1, $preview['token']));
        $this->assertRejected(fn () => $service->preview(100, 1));
    }

    public function test_existing_managed_calibration_schedule_blocks_retention(): void
    {
        $service = $this->conflict();
        DB::table('operations_native_schedule_targets')->insert([
            'facility_id' => 1, 'workstation_id' => 100, 'display_id' => 1000, 'policy_id' => 1,
            'policy_version' => 1, 'state' => 'waiting_settings',
        ]);
        $this->assertRejected(fn () => $service->preview(100, 1));
    }

    public function test_inherited_calibration_fallback_blocks_retention(): void
    {
        $service = $this->conflict();
        DB::table('operations_policy_assignments')->insert([
            'facility_id' => 1, 'policy_id' => 1, 'kind' => 'calibration', 'scope_type' => 'workgroup', 'scope_id' => 10,
            'clinical_use' => '*', 'created_by' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertRejected(fn () => $service->preview(100, 1));
    }

    public function test_matching_calibration_is_not_a_conflict(): void
    {
        $service = $this->conflict();
        DB::table('operations_native_targets')->where('workstation_id', 100)->where('kind', 'calibration')->update(['state' => 'matching']);
        $this->assertRejected(fn () => $service->preview(100, 1));
    }
}
