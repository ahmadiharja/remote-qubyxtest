<?php
namespace Tests\Feature;

use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) {
    $loader->addPsr4('App\\', realpath(__DIR__.'/../../app'), true);
    $loader->addPsr4('Tests\\', realpath(__DIR__.'/..'), true);
}

class TaskScheduleTimezoneTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-13 12:07:32 UTC');
        Schema::create('facilities', fn(Blueprint $t) => [$t->id(), $t->string('timezone'), $t->softDeletes()]);
        Schema::create('workgroups', fn(Blueprint $t) => [$t->id(), $t->integer('facility_id'), $t->softDeletes()]);
        Schema::create('workstations', fn(Blueprint $t) => [$t->id(), $t->integer('workgroup_id'), $t->softDeletes()]);
        Schema::create('displays', fn(Blueprint $t) => [$t->id(), $t->integer('workstation_id'), $t->softDeletes()]);
        Schema::create('tasks', function(Blueprint $t) { $t->boolean('activation_known')->default(true);
            $t->id(); $t->integer('display_id'); $t->integer('schtype'); $t->string('startdate'); $t->string('starttime');
            $t->integer('sync')->default(0); $t->integer('disabled')->default(0); $t->bigInteger('lastrun')->default(0); $t->bigInteger('nextrun')->default(0);
        });
        DB::table('facilities')->insert(['id'=>1,'timezone'=>'Asia/Jakarta']);
        DB::table('workgroups')->insert(['id'=>1,'facility_id'=>1]);
        DB::table('workstations')->insert(['id'=>1,'workgroup_id'=>1]);
        DB::table('displays')->insert(['id'=>1,'workstation_id'=>1]);
    }
    protected function tearDown(): void { Carbon::setTestNow(); parent::tearDown(); }
    private function newTask(): Task { return new Task(['display_id'=>1,'schtype'=>1,'startdate'=>'2026-10-13','starttime'=>'19:30','sync'=>0,'disabled'=>0,'lastrun'=>0]); }

    public function test_new_once_task_keeps_facility_time_on_first_save(): void
    {
        $task=$this->newTask(); $task->save();
        $this->assertSame('2026-10-13 12:30:00', Carbon::createFromTimestampUTC($task->fresh()->nextrun)->format('Y-m-d H:i:s'));
    }
    public function test_negative_timezone_and_edit_use_the_current_schedule(): void
    {
        DB::table('facilities')->where('id',1)->update(['timezone'=>'America/New_York']);
        $task=$this->newTask(); $task->save();
        $this->assertSame('2026-10-13 23:30:00', Carbon::createFromTimestampUTC($task->nextrun)->format('Y-m-d H:i:s'));
        $task->startdate='2026-11-03'; $task->starttime='09:15'; $task->save();
        $this->assertSame('2026-11-03 14:15:00', Carbon::createFromTimestampUTC($task->fresh()->nextrun)->format('Y-m-d H:i:s'));
    }
    public function test_client_reported_schedule_is_not_recalculated_by_save(): void
    {
        $task=$this->newTask(); $task->sync=1; $task->nextrun=1791919800; $task->save();
        $this->assertSame(1791919800,(int)$task->fresh()->nextrun);
    }
}
