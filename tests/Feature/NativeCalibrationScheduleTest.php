<?php

namespace Tests\Feature;

use App\Services\Operations\NativeCalibrationScheduleService;
use App\Services\Operations\NativePolicyMapper;
use App\Services\Operations\NativePolicyMaterializer;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NativeCalibrationScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-01 00:00:00 UTC');
        Schema::create('facilities', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('timezone'); $t->softDeletes(); });
        Schema::create('workgroups', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('facility_id'); $t->string('name'); $t->softDeletes(); });
        Schema::create('workstations', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('workgroup_id'); $t->string('name'); $t->softDeletes(); });
        Schema::create('displays', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('workstation_id'); $t->boolean('is_deleted')->default(false); $t->softDeletes(); });
        Schema::create('settings_names', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('workstation_id'); $t->string('setting_name'); $t->text('setting_value'); });
        Schema::create('workstation_preferences', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('workstation_id'); $t->string('name'); $t->text('value')->nullable(); $t->boolean('sync')->default(1); $t->timestamps(); });
        Schema::create('tasks', function (Blueprint $t) { $t->boolean('activation_known')->default(true);
            $t->id(); $t->unsignedBigInteger('display_id'); $t->unsignedBigInteger('client_id')->nullable();
            $t->string('type')->nullable(); $t->string('testpattern')->nullable(); $t->integer('schtype')->nullable();
            $t->string('startdate')->nullable(); $t->string('starttime')->nullable(); $t->integer('dayofmonth')->nullable();
            $t->string('daysofweek')->nullable(); $t->string('everynday')->nullable(); $t->integer('everynweek')->nullable();
            $t->string('monthes')->nullable(); $t->boolean('nthflag')->nullable(); $t->integer('weekofmonth')->nullable();
            $t->integer('status')->default(0); $t->bigInteger('nextrun')->default(0); $t->bigInteger('lastrun')->default(0);
            $t->boolean('deleted')->default(0); $t->boolean('disabled')->default(0); $t->unsignedBigInteger('user_id')->nullable();
            $t->boolean('sync')->default(0); $t->timestamps(); $t->softDeletes();
        });
        (require database_path('migrations/2026_09_30_000003_create_operations_foundation.php'))->up();
        (require database_path('migrations/2026_09_30_000004_create_operations_policies.php'))->up();
        (require database_path('migrations/2026_09_30_000012_create_native_policy_bridge.php'))->up();
        (require database_path('migrations/2026_09_30_000014_add_native_schedule_delivery_tracking.php'))->up();
        (require database_path('migrations/2026_10_01_000001_add_managed_native_policy_default.php'))->up();
        (require database_path('migrations/2026_11_01_000003_track_native_schedule_pause.php'))->up();
        DB::table('facilities')->insert(['id' => 1, 'name' => 'Lab', 'timezone' => 'Asia/Jakarta']);
        DB::table('workgroups')->insert(['id' => 10, 'facility_id' => 1, 'name' => 'Group']);
        DB::table('workstations')->insert(['id' => 100, 'workgroup_id' => 10, 'name' => 'WS']);
        DB::table('displays')->insert(['id' => 1000, 'workstation_id' => 100]);
        foreach (['CalibrationPresents' => ['1' => 'Custom'], 'CalibrationType' => ['DICOM' => 'DICOM'],
            'gamut_name' => ['native' => 'Native']] as $name => $options) {
            DB::table('settings_names')->insert(['workstation_id' => 100, 'setting_name' => $name,
                'setting_value' => json_encode($options)]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function attach(array $schedule): int
    {
        $definition = app(NativePolicyMapper::class)->validateDefinition('calibration', [
            'response' => 'DICOM', 'gamut' => 'native', 'icc' => false,
            'white_mode' => 'native', 'black_mode' => 'native', 'temperature_mode' => 'native',
        ], $schedule);
        $id = DB::table('operations_policies')->insertGetId(['facility_id' => 1, 'kind' => 'calibration',
            'name' => 'Native calibration', 'current_version' => 1, 'created_by' => 1,
            'native_mode' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('operations_policy_revisions')->insert(['policy_id' => $id, 'version' => 1,
            'definition' => json_encode($definition), 'created_by' => 1, 'created_at' => now()]);
        DB::table('operations_policy_assignments')->insert(['facility_id' => 1, 'policy_id' => $id,
            'kind' => 'calibration', 'scope_type' => 'facility', 'scope_id' => 1, 'clinical_use' => '*',
            'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        return $id;
    }

    private function echoSettings(): void
    {
        $bridge = app(NativePolicyMaterializer::class);
        $bundle = DB::table('operations_native_keys')->where('workstation_id', 100)->pluck('owned_value', 'name')->all();
        $bridge->markSent(100, array_keys($bundle));
        $bridge->observeIncoming(100, $bundle);
    }

    public function test_once_schedule_waits_for_matching_settings_and_does_not_duplicate(): void
    {
        $this->attach(['type' => 'once', 'start_date' => '2032-04-17', 'start_time' => '09:30']);
        $bridge = app(NativePolicyMaterializer::class);
        $bridge->reconcileWorkstation(100);
        $this->assertSame(0, DB::table('tasks')->count());
        $this->assertSame('waiting_settings', DB::table('operations_native_schedule_targets')->value('state'));
        $this->echoSettings();
        $row = DB::table('operations_native_schedule_targets')->first();
        $this->assertSame('queued', $row->state);
        $this->assertSame('2032-04-17 09:30:00', Carbon::createFromTimestampUTC((int) DB::table('tasks')->value('nextrun'))
            ->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
        $bridge->reconcileWorkstation(100);
        $this->assertSame(1, DB::table('tasks')->count());
        $this->assertSame((int) $row->task_id, (int) DB::table('operations_native_schedule_targets')->value('task_id'));
    }

    public function test_unpublished_once_becomes_needs_reschedule_but_sent_once_is_not_resurrected(): void
    {
        $this->attach(['type' => 'once', 'start_date' => '2026-10-02', 'start_time' => '09:30']);
        $bridge = app(NativePolicyMaterializer::class);
        $bridge->reconcileWorkstation(100);
        $this->echoSettings();
        $taskId = (int) DB::table('operations_native_schedule_targets')->value('task_id');
        Carbon::setTestNow('2026-10-03 00:00:00 UTC');
        $bridge->reconcileWorkstation(100);
        $this->assertSame('needs_reschedule', DB::table('operations_native_schedule_targets')->value('state'));
        $this->assertSame(1, (int) DB::table('tasks')->where('id', $taskId)->value('disabled'));

        Carbon::setTestNow('2026-10-01 00:00:00 UTC');
        DB::table('operations_native_schedule_targets')->where('task_id', $taskId)->update(['state' => 'queued']);
        DB::table('tasks')->where('id', $taskId)->update(['disabled' => 0, 'sync' => 0]);
        app(NativeCalibrationScheduleService::class)->markSent($taskId);
        Carbon::setTestNow('2026-10-03 00:00:00 UTC');
        $bridge->reconcileWorkstation(100);
        $this->assertSame('sent_unconfirmed', DB::table('operations_native_schedule_targets')->value('state'));
        $this->assertSame(0, (int) DB::table('tasks')->where('id', $taskId)->value('disabled'));
    }

    public function test_detach_tombstones_only_a_previously_sent_schedule(): void
    {
        $this->attach(['type' => 'once', 'start_date' => '2032-04-17', 'start_time' => '09:30']);
        $bridge = app(NativePolicyMaterializer::class);
        $bridge->reconcileWorkstation(100);
        $this->echoSettings();
        $taskId = (int) DB::table('operations_native_schedule_targets')->value('task_id');
        app(NativeCalibrationScheduleService::class)->markSent($taskId);
        DB::table('operations_policy_assignments')->delete();
        $bridge->reconcileWorkstation(100);
        $this->assertSame('retire_queued', DB::table('operations_native_schedule_targets')->value('state'));
        $this->assertSame(1, (int) DB::table('tasks')->where('id', $taskId)->value('deleted'));
        $this->assertSame(0, (int) DB::table('tasks')->where('id', $taskId)->value('sync'));
        app(NativeCalibrationScheduleService::class)->markSent($taskId);
        $this->assertSame('removal_unconfirmed', DB::table('operations_native_schedule_targets')->value('state'));
    }
}
