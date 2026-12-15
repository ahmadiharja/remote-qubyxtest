<?php

namespace Tests\Feature;

use App\Http\Controllers\CalendarController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerfectLumCalendarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDateTime(2026, 10, 14, 7, 5, 0));
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->integer('facility_id'); $t->boolean('enabled'); $t->boolean('status'); $t->string('timezone'); $t->softDeletes();
        });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('guard_name'); });
        Schema::create('model_has_roles', function (Blueprint $t) { $t->integer('role_id'); $t->integer('model_id'); $t->string('model_type'); });
        Schema::create('facilities', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('timezone'); $t->softDeletes(); });
        Schema::create('workgroups', function (Blueprint $t) { $t->id(); $t->integer('facility_id'); $t->string('name'); $t->softDeletes(); });
        Schema::create('workstations', function (Blueprint $t) {
            $t->id(); $t->integer('workgroup_id'); $t->string('name'); $t->string('app'); $t->timestamp('last_connected')->nullable(); $t->softDeletes();
        });
        Schema::create('displays', function (Blueprint $t) {
            $t->id(); $t->integer('workstation_id'); $t->string('serial'); $t->boolean('active')->default(true); $t->boolean('is_deleted')->default(false); $t->softDeletes();
        });
        Schema::create('display_preferences', function (Blueprint $t) { $t->integer('display_id'); $t->string('name'); $t->string('value'); });
        Schema::create('schedule_types', function (Blueprint $t) { $t->integer('client_id'); $t->string('title'); });
        Schema::create('task_types', function (Blueprint $t) { $t->string('key'); $t->string('title'); });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('type'); $t->integer('schtype'); $t->string('testpattern')->nullable(); $t->string('startdate'); $t->string('starttime');
            $t->integer('status')->default(0); $t->bigInteger('nextrun'); $t->bigInteger('lastrun'); $t->boolean('activation_known')->default(true);
            $t->boolean('disabled')->default(false); $t->boolean('deleted')->default(false); $t->boolean('sync')->default(true); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('qa_tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->bigInteger('nextdate'); $t->boolean('deleted'); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('histories', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('name'); $t->integer('type'); $t->bigInteger('time'); $t->integer('result'); $t->boolean('disabled')->default(false);
            $t->text('header')->nullable(); $t->string('regulation')->nullable(); $t->string('classification')->nullable(); $t->softDeletes();
        });
        (require database_path('migrations/2026_10_14_000001_track_native_task_delivery_and_history.php'))->up();

        DB::table('users')->insert(['id'=>1, 'facility_id'=>1, 'enabled'=>1, 'status'=>1, 'timezone'=>'Asia/Jakarta']);
        DB::table('roles')->insert(['id'=>1, 'name'=>'admin', 'guard_name'=>'web']);
        DB::table('model_has_roles')->insert(['role_id'=>1, 'model_id'=>1, 'model_type'=>\App\Models\User::class]);
        DB::table('facilities')->insert(['id'=>1, 'name'=>'Facility', 'timezone'=>'Asia/Jakarta']);
        DB::table('workgroups')->insert(['id'=>1, 'name'=>'Group', 'facility_id'=>1]);
        foreach ([1=>'PerfectLum 4 for Vendor', 2=>'PerfectChroma'] as $id=>$app) {
            DB::table('workstations')->insert(compact('id', 'app') + ['workgroup_id'=>1, 'name'=>"Station $id"]);
            DB::table('displays')->insert(['id'=>$id, 'workstation_id'=>$id, 'serial'=>"Display $id"]);
        }
        DB::table('schedule_types')->insert([['client_id'=>1, 'title'=>'Once'], ['client_id'=>2, 'title'=>'Daily']]);
        DB::table('task_types')->insert([['key'=>'cal', 'title'=>'Calibration'], ['key'=>'con', 'title'=>'Conformance']]);
    }

    private function calendar()
    {
        $request = Request::create('/calendar/events', 'GET', ['start'=>'2026-10-14', 'end'=>'2026-10-16', 'task_family'=>'caltasks']);
        $request->setLaravelSession($this->app['session.store']);
        $request->session()->put('id', 1);
        $this->app->instance('request', $request);

        return collect((new CalendarController)->events($request))->keyBy('id');
    }

    public function test_calendar_separates_the_pending_measurement_from_prior_results_and_future_dates(): void
    {
        $due = now()->subMinutes(5)->timestamp;
        $previous = $due - 86400;
        $task = ['display_id'=>1, 'schtype'=>1, 'type'=>'cal', 'startdate'=>'2026-10-14', 'starttime'=>'14:00',
            'created_at'=>now()->subHour(), 'lastrun'=>$previous, 'nextrun'=>$due];
        DB::table('tasks')->insert([
            ['id'=>1] + $task,
            ['id'=>2, 'type'=>'con', 'schtype'=>2, 'created_at'=>now()->subDays(2)] + $task,
            ['id'=>3, 'display_id'=>2] + $task,
        ]);
        foreach ([1, 2, 3] as $id) {
            DB::table('native_task_deliveries')->insert(['task_id'=>$id, 'display_id'=>$id === 3 ? 2 : 1,
                'workstation_id'=>$id === 3 ? 2 : 1, 'observed_at'=>now()->subMinutes(10),
                'fingerprint'=>'fixture', 'payload'=>'{}', 'superseded_next_runs'=>'[]']);
        }
        DB::table('histories')->insert([
            ['id'=>7, 'display_id'=>1, 'name'=>'Conformance', 'type'=>3, 'time'=>$previous, 'result'=>3],
            ['id'=>8, 'display_id'=>1, 'name'=>'Unrelated result', 'type'=>2, 'time'=>$previous + 120, 'result'=>2],
        ]);
        DB::table('native_history_task_links')->insert(['task_id'=>2, 'display_id'=>1, 'history_id'=>7, 'created_at'=>now()->subDay()]);

        $events = $this->calendar();
        $this->assertCount(4, $events);
        $once = $events["task_next_1_$due"];
        $this->assertSame('event-blue', $once['className']);
        $this->assertSame(route('lum.display.show', ['id' => 1]), $once['data']['displayUrl']);
        $this->assertNull($events["task_next_3_$due"]['data']['displayUrl']);
        $this->assertSame('Awaiting result', $once['data']['statusLabel']);
        $this->assertNotEmpty($once['data']['statusNote']);
        $this->assertSame('Not recorded', $once['data']['lastRunLabel']);
        $this->assertNull($once['data']['lastrun']);
        $this->assertNull($once['data']['lastRunIso']);
        $this->assertNull($once['data']['historySummary']);
        $daily = $events["task_next_2_$due"]['data'];
        $this->assertSame('awaiting', $daily['statusKey']);
        $this->assertSame('13 Oct 2026, 14:00', $daily['lastRunLabel']);
        $this->assertSame(7, $daily['historySummary']['id']);
        $tomorrow = $events['task_next_2_'.($due + 86400)];
        $this->assertSame('Scheduled', $tomorrow['data']['statusLabel']);
        $this->assertSame('event-blue', $tomorrow['className']);
        $this->assertNull($tomorrow['data']['statusNote']);
        $this->assertArrayNotHasKey('statusKey', $events["task_next_3_$due"]['data']);

        DB::table('native_task_deliveries')->where('task_id', 1)->update(['observed_at'=>null]);
        $this->assertSame('Overdue', $this->calendar()["task_next_1_$due"]['data']['statusLabel']);
        DB::table('native_task_deliveries')->where('task_id', 1)->update(['observed_at'=>now()]);
        $this->travel(15)->minutes();
        $events = $this->calendar();
        $this->assertSame('Overdue', $events["task_next_1_$due"]['data']['statusLabel']);
        $this->assertSame('event-red', $events["task_next_1_$due"]['className']);
        $this->assertSame('Scheduled', $events['task_next_2_'.($due + 86400)]['data']['statusLabel']);
    }
}
