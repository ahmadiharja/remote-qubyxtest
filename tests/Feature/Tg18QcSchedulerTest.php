<?php
namespace Tests\Feature;
use App\Http\Controllers\TasksController;
use App\Http\Controllers\Synchronize;
use App\Models\Workstation;
use App\Services\Operations\NativeTaskCapabilities;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) {
    $loader->addPsr4('App\\', realpath(__DIR__.'/../../app'), true);
    $loader->addPsr4('Tests\\', realpath(__DIR__.'/..'), true);
}
class Tg18QcSchedulerTest extends TestCase
{
    protected function setUp(): void {
        parent::setUp();
        Carbon::setTestNow('2026-10-14 07:00:00 UTC');
        config(['app.offline'=>true]);
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('facility_id')->nullable();
            $table->boolean('enabled'); $table->boolean('status'); $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('guard_name');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id'); $table->string('model_type'); $table->unsignedBigInteger('model_id');
        });
        Schema::create('facilities', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('location')->nullable();
            $table->string('timezone')->nullable(); $table->softDeletes();
        });
        Schema::create('workgroups', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('facility_id'); $table->string('name');
            $table->string('address')->nullable(); $table->string('phone')->nullable(); $table->softDeletes();
        });
        Schema::create('workstations', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('workgroup_id'); $table->string('name');
            $table->timestamp('last_connected')->nullable(); $table->softDeletes();
        });
        Schema::create('workstation_preferences', function (Blueprint $table) {
            $table->id(); $table->integer('workstation_id'); $table->string('name'); $table->string('value');
        });
        DB::table('workstation_preferences')->insert(['workstation_id'=>111,'name'=>'appversion','value'=>'4.1.20']);
        Schema::create('display_preferences', function (Blueprint $table) {
            $table->id(); $table->integer('display_id'); $table->string('name'); $table->string('value');
        });
        Schema::create('displays', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('workstation_id');
            $table->boolean('is_deleted')->default(false); $table->string('manufacturer')->nullable();
            $table->string('model')->nullable(); $table->string('serial')->nullable();
            $table->integer('status')->default(1); $table->softDeletes();
        });

        DB::table('users')->insert([
            ['id' => 1, 'facility_id' => 1, 'enabled' => 1, 'status' => 1],
            ['id' => 2, 'facility_id' => 2, 'enabled' => 1, 'status' => 1],
            ['id' => 3, 'facility_id' => null, 'enabled' => 1, 'status' => 1],
            ['id' => 4, 'facility_id' => 1, 'enabled' => 1, 'status' => 1],
        ]);
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'super', 'guard_name' => 'web'],
            ['id' => 3, 'name' => 'user', 'guard_name' => 'web'],
        ]);
        DB::table('model_has_roles')->insert([
            ['role_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 1],
            ['role_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 2],
            ['role_id' => 2, 'model_type' => 'App\\Models\\User', 'model_id' => 3],
            ['role_id' => 3, 'model_type' => 'App\\Models\\User', 'model_id' => 4],
        ]);
        DB::table('facilities')->insert([['id' => 1, 'name' => 'A'], ['id' => 2, 'name' => 'B']]);
        DB::table('workgroups')->insert([
            ['id' => 11, 'facility_id' => 1, 'name' => 'A group'],
            ['id' => 21, 'facility_id' => 2, 'name' => 'B group'],
        ]);
        DB::table('workstations')->insert([
            ['id' => 111, 'workgroup_id' => 11, 'name' => 'A station'],
            ['id' => 211, 'workgroup_id' => 21, 'name' => 'B station'],
        ]);
        DB::table('displays')->insert([
            ['id' => 1111, 'workstation_id' => 111, 'manufacturer' => 'A display'],
            ['id' => 2111, 'workstation_id' => 211, 'manufacturer' => 'B display'],
        ]);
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
        Schema::create('alerts', fn(Blueprint $t) => [$t->id(), $t->integer('facility_id'), $t->integer('user_id')->nullable(), $t->boolean('actived')]);
        Schema::create('histories', function(Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->bigInteger('time'); $t->integer('type'); $t->integer('result');
            $t->string('name'); $t->boolean('disabled')->default(0); $t->string('regulation'); $t->string('classification');
            foreach (['header','steps','levels','measurements','scores'] as $field) $t->text($field);
            $t->timestamps(); $t->softDeletes();
        });
        Schema::create('history_sync_resolutions', function(Blueprint $t) {
            $t->id(); foreach (['history_id','workstation_id','resolved_display_id'] as $key) $t->integer($key);
            foreach (['requested_client_id','method','confidence','notes','context'] as $key) $t->text($key)->nullable();
            $t->timestamps();
        });

        Schema::table('tasks', function(Blueprint $t) { foreach(['displayId','serverTaskId','taskId'] as $key) $t->integer($key)->nullable(); });
        Schema::table('displays', function(Blueprint $t) { $t->integer('client_id')->default(7001); $t->text('errors')->nullable(); $t->timestamps(); });
        Schema::create('settings_names', function(Blueprint $t) { $t->id(); $t->integer('workstation_id'); $t->string('setting_name'); $t->text('setting_value'); });
        Schema::create('task_types', function(Blueprint $t) { $t->id(); $t->string('key'); $t->string('title'); $t->integer('client_id'); $t->integer('ord'); $t->integer('status'); });
        Schema::create('test_patterns', function(Blueprint $t) { $t->id(); $t->string('value'); $t->string('title'); $t->integer('status'); });
        Schema::create('schedule_types', function(Blueprint $t) { $t->id(); $t->integer('client_id'); $t->string('title'); });
        Schema::create('operations_native_schedule_targets', function(Blueprint $t) { $t->id(); $t->integer('task_id'); $t->string('state'); $t->string('reason')->nullable(); $t->timestamps(); });
        DB::table('facilities')->update(['timezone'=>'Asia/Jakarta']);
        DB::table('schedule_types')->insert([['client_id'=>0,'title'=>'Start-up'],['client_id'=>1,'title'=>'Once']]);
        DB::table('task_types')->insert(['key'=>'dtp','title'=>'Display Test Pattern','client_id'=>41,'ord'=>1,'status'=>1]);
        $this->migration()->up();
        (require database_path('migrations/2026_10_14_000001_track_native_task_delivery_and_history.php'))->up();
        (require database_path('migrations/2026_11_01_000001_preserve_observed_native_execution.php'))->up();
        foreach ([
            \App\Services\Operations\NativePolicyMaterializer::class => ['reconcileWorkstation'],
            \App\Services\Operations\RemoteActionService::class => ['markLegacySent'],
            \App\Services\Operations\NativeCalibrationScheduleService::class => ['markSent', 'observe'],
        ] as $class => $methods) {
            $mock = \Mockery::mock();
            $mock->shouldReceive(...$methods)->andReturnNull();
            $this->app->instance($class, $mock);
        }
    }
    protected function tearDown(): void { Carbon::setTestNow(); parent::tearDown(); }

    public function test_alert_delivery_rechecks_current_owner_authority(): void
    {
        foreach ([[1,1],[2,1],[3,2],[4,1],[null,1]] as $index => [$owner,$facility]) {
            DB::table('alerts')->insert(['id'=>$index+1,'user_id'=>$owner,'facility_id'=>$facility,'actived'=>1]);
        }
        $allowed = fn () => \App\Models\Alert::forDelivery()->orderBy('id')->pluck('id')->all();
        $this->assertSame([1,3], $allowed()); // Own admin and cross-facility super only.
        DB::table('users')->where('id',1)->update(['enabled'=>0]);
        $this->assertSame([3], $allowed());
        DB::table('users')->where('id',1)->update(['enabled'=>1,'facility_id'=>2]);
        $this->assertSame([3], $allowed()); // Old subscription cannot follow reassigned admin.
        DB::table('facilities')->where('id',2)->update(['deleted_at'=>now()]);
        $this->assertSame([], $allowed());
    }
    private function migration() { return require database_path('migrations/2026_10_14_000000_add_tg18_qc_scheduler_task_type.php'); }
    private function catalog(int $station=111, string $value='{"tqq":"TG18-QC QA Test"}'): void {
        DB::table('settings_names')->updateOrInsert(['workstation_id'=>$station,'setting_name'=>'taskName'],['setting_value'=>$value]);
    }
    private function request(array $data): Request {
        $r=Request::create('/update-task','POST',$data);
        $r->headers->set('Accept','application/json');
        $r->setLaravelSession($this->app['session.store']); $r->session()->put('id',1);
        return $r;
    }
    private function saveTask(array $extra=[]) {
        return (new TasksController)->update_task($this->request(array_merge(['id'=>0,'displays'=>'1111','tasktype'=>'tqq','scheduletype'=>1,'startdate'=>'2026-10-14','starttime'=>'14:00'],$extra)));
    }
    private function manualTaskFormFields(array $options): array
    {
        $response = (new TasksController)->edit_task($this->request($options + ['id'=>0, 'displays'=>[1111]]));
        $this->assertSame(200, $response->getStatusCode());
        $document = new \DOMDocument();
        $document->loadHTML($response->getData(true)['content'], LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $form = '//form[@id="schedule_task_form"]';
        $fields = [];
        foreach ($xpath->query($form.'//input[@name and @type="hidden" and not(@disabled)]') as $input) {
            $fields[$input->getAttribute('name')] = $input->getAttribute('value');
        }
        return $fields;
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['cal'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['con'])]
    public function test_single_display_manual_form_revalidates_the_selected_client_catalog_on_save(string $type): void
    {
        DB::table('workstation_preferences')->insert(['workstation_id'=>111, 'name'=>'appname', 'value'=>'PerfectLum']);
        DB::table('displays')->insert(['id'=>1112, 'workstation_id'=>111]);
        $catalog = ['cal'=>'Calibration', 'con'=>'Calibration Conformance'];
        foreach ($catalog as $key => $title) {
            DB::table('task_types')->insert(['key'=>$key, 'title'=>$title, 'client_id'=>$key === 'cal' ? 2 : 3, 'ord'=>1, 'status'=>1]);
        }
        $this->catalog(111, json_encode($catalog));
        DB::table('settings_names')->insert(['workstation_id'=>111, 'setting_name'=>'schedtype', 'setting_value'=>'{"1":"Once"}']);

        $fields = $this->manualTaskFormFields(['manual_task_group'=>'calibration']);
        $this->assertSame('calibration', $fields['manual_task_group'] ?? null);
        $this->assertSame('1111', $fields['displays']);
        $this->assertSame('0', $fields['disabletask']);
        $fields += ['tasktype'=>$type, 'scheduletype'=>'1', 'startdate'=>'2026-10-14', 'starttime'=>'14:05'];

        // A sync can change the supported options while the editor remains open.
        $this->catalog(111, json_encode(array_diff_key($catalog, [$type=>true])));
        $controller = new TasksController;
        $rejected = $controller->update_task($this->request($fields));
        $this->assertSame(422, $rejected->getStatusCode());
        $this->assertArrayHasKey('tasktype', $rejected->getData(true)['errors']);
        $this->assertSame(0, DB::table('tasks')->count());

        $this->catalog(111, json_encode($catalog));
        $this->assertSame(1, $controller->update_task($this->request($fields))->getData(true)['success']);
        $task = DB::table('tasks')->sole();
        $this->assertSame(1111, (int) $task->display_id);
        $this->assertSame($type, $task->type);
        $this->assertSame(1, (int) $task->schtype);
        $this->assertSame(now()->addMinutes(5)->timestamp, (int) $task->nextrun);
        $edit = $this->manualTaskFormFields(['id'=>$task->id, 'manual_task_group'=>'scheduler']);
        $this->assertSame('calibration', $edit['manual_task_group'] ?? null);
    }

    public function test_manual_form_preserves_scheduler_group_without_inventing_a_group_for_legacy_forms(): void
    {
        $fields = $this->manualTaskFormFields(['manual_task_group'=>'scheduler']);
        $this->assertSame('scheduler', $fields['manual_task_group'] ?? null);
        $this->assertArrayNotHasKey('manual_task_group', $this->manualTaskFormFields([]));
    }

    private function sync(string $action,array $data): array {
        $c=new Synchronize(); $c->workstation=Workstation::findOrFail(111); $c->facility=$c->workstation->workgroup->facility;
        $c->req_data=$data; $c->res_data=[]; $c->logger=new \Monolog\Logger('test',[new \Monolog\Handler\NullHandler]);
        (new \ReflectionMethod($c,$action))->invoke($c); return $c->res_data;
    }
    public function test_support_requires_every_selected_client_and_live_display(): void {
        $service=app(NativeTaskCapabilities::class);
        $this->assertFalse($service->supportsTg18Qc([1111]));
        foreach(['broken','{"tqq":"Other"}','{"other":"TG18-QC QA Test"}'] as $bad) { $this->catalog(111,$bad); $this->assertFalse($service->supportsTg18Qc([1111])); }
        $this->catalog(); $this->assertTrue($service->supportsTg18Qc([1111,1111]));
        foreach([[],[0],[1111,999],[1111,2111]] as $ids) $this->assertFalse($service->supportsTg18Qc($ids));
        $this->catalog(211); $this->assertTrue($service->supportsTg18Qc([1111,2111]));
        DB::table('displays')->where('id',1111)->update(['is_deleted'=>1]); $this->assertFalse($service->supportsTg18Qc([1111]));
        DB::table('displays')->where('id',1111)->update(['is_deleted'=>0]);
        DB::table('workstations')->where('id',111)->update(['deleted_at'=>now()]); $this->assertFalse($service->supportsTg18Qc([1111]));
    }
    public function test_forged_save_and_foreign_facility_are_rejected_without_any_tasks(): void {
        $this->assertSame(422,$this->saveTask()->getStatusCode());
        $this->catalog(211);
        $this->assertSame(403,$this->saveTask(['displays'=>'2111'])->getStatusCode());
        $this->assertSame(0,DB::table('tasks')->count());
        $this->catalog(); $this->assertSame(1,$this->saveTask()->getData(true)['success']);
        $this->assertSame('tqq',DB::table('tasks')->value('type'));
        $this->assertSame(Carbon::now()->timestamp,(int)DB::table('tasks')->value('nextrun'));
        DB::table('settings_names')->delete();
        $this->assertSame(422,$this->saveTask(['id'=>DB::table('tasks')->value('id')])->getStatusCode());
    }
    public function test_modal_offers_tg18_only_for_supported_scope_and_preserves_calibration_lock(): void {
        $controller=new TasksController;
        $form=fn(array $data=[])=>$controller->edit_task($this->request(array_merge(['id'=>0,'displays'=>'1111'],$data)));
        $this->assertStringNotContainsString('value="tqq"',$form()->getData(true)['content']);
        $this->catalog();
        $this->assertStringContainsString('value="tqq"',$form()->getData(true)['content']);
        $this->assertSame(403,$form(['displays'=>'2111'])->getStatusCode());
        $this->assertStringContainsString('name="tasktype" value="cal"',$form(['quick_calibration'=>1])->getData(true)['content']);
    }
    public function test_native_caltasks_roundtrip_and_tg18_result_retry_target_the_correct_task(): void {
        $this->catalog(); $this->saveTask();
        $id=(int)DB::table('tasks')->value('id');
        $this->saveTask(['tasktype'=>'dtp']);
        $out=$this->sync('CALTASKS',[]);
        $wire=collect($out['tasks'])->firstWhere('type','tqq');
        $this->assertSame($id,$wire['serverTaskId']); $this->assertSame(7001,$wire['displayId']);
        $this->assertSame('tqq',$wire['type']); $this->assertSame(Carbon::now()->timestamp,(int)$wire['nextrun']);
        $this->sync('CALTASKS',['tasks'=>[$wire]]); $this->sync('CALTASKS',['tasks'=>[$wire]]);
        $this->assertSame(2,DB::table('tasks')->count());
        $payload=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'];
        $this->sync('HISTORY',$payload); $this->sync('HISTORY',$payload);
        $this->assertSame(1,DB::table('histories')->count());
        $this->assertSame($payload[0]['time'],(int)DB::table('tasks')->where('type','tqq')->value('lastrun'));
        $this->assertSame(0,(int)DB::table('tasks')->where('type','tqq')->value('nextrun'));
        $this->assertSame(0,(int)DB::table('tasks')->where('type','dtp')->value('lastrun'));
        $this->assertSame($payload[0]['measurements'],json_decode(DB::table('histories')->value('measurements'),true));
        $failed=$payload[0]; $failed['time']++; $failed['result']=3;
        $this->sync('HISTORY',[$failed]); $this->assertSame(2,(int)DB::table('displays')->where('id',1111)->value('status'));
    }
    public function test_local_clock_history_is_normalized_before_task_matching_and_retry(): void {
        $this->catalog(); $this->saveTask();
        $history=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $history['time']=Carbon::parse('2026-10-14 14:00:10','UTC')->timestamp;
        $history['header']['elements']['Software Version']='PerfectLum 4.1.20.r2610123';
        $history['header']['elements']['Date Report Created']='2026.10.14 14:00';
        $expected=Carbon::parse('2026-10-14 14:00:10','Asia/Jakarta')->timestamp;
        $this->sync('HISTORY',[$history]);
        $this->assertSame($expected,(int)DB::table('histories')->value('time'));
        $this->assertSame($expected,(int)DB::table('tasks')->value('lastrun'));
        $this->sync('HISTORY',[$history]);
        $this->assertSame(1,DB::table('histories')->count());
        $context=json_decode(DB::table('history_sync_resolutions')->value('context'),true);
        $this->assertSame($history['time'],$context['timestamp']['client_timestamp']);
        $this->assertSame('local_wall_clock',$context['timestamp']['encoding']);
        $this->assertSame($history['measurements'],json_decode(DB::table('histories')->value('measurements'),true));
    }

    public function test_retry_repairs_old_history_in_place_without_duplicating_or_shifting_twice(): void {
        $history=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $history['time']=Carbon::parse('2026-10-14 14:00:10','UTC')->timestamp;
        $this->sync('HISTORY',[$history]); // Undated data has no evidence for a conversion.
        $id=DB::table('histories')->value('id');
        $history['header']['elements']['Software Version']='PerfectLum 4.1.20.r2610123';
        $history['header']['elements']['Date Report Created']='2026.10.14 14:00';
        DB::table('histories')->where('id',$id)->update(['header'=>json_encode($history['header'])]);
        $this->sync('HISTORY',[$history]);
        $expected=Carbon::parse('2026-10-14 14:00:10','Asia/Jakarta')->timestamp;
        $this->assertSame(1,DB::table('histories')->count());
        $this->assertSame($id,DB::table('histories')->value('id'));
        $this->assertSame($expected,(int)DB::table('histories')->value('time'));
        $history['time']=$expected; // A client that sends proper UTC must also work.
        $this->sync('HISTORY',[$history]);
        $this->assertSame(1,DB::table('histories')->count());
        $this->assertSame($expected,(int)DB::table('histories')->value('time'));
    }

    public function test_timestamp_repair_is_scoped_dry_run_by_default_and_preserves_report_id(): void {
        $history=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $history['time']=Carbon::parse('2026-10-14 14:00:10','UTC')->timestamp;
        $this->sync('HISTORY',[$history]);
        $id=DB::table('histories')->value('id');
        $history['header']['elements']['Software Version']='PerfectLum 4.1.20.r2610123';
        $history['header']['elements']['Date Report Created']='2026.10.14 14:00';
        DB::table('histories')->where('id',$id)->update(['header'=>json_encode($history['header'])]);
        $this->artisan('histories:normalize-client-times',['--apply'=>true])->assertExitCode(1);
        $this->artisan('histories:normalize-client-times',['--history'=>[$id]])->assertExitCode(0);
        $this->assertSame($history['time'],(int)DB::table('histories')->value('time'));
        $this->artisan('histories:normalize-client-times',['--history'=>[$id],'--apply'=>true])->assertExitCode(0);
        $expected=Carbon::parse('2026-10-14 14:00:10','Asia/Jakarta')->timestamp;
        $this->assertSame($expected,(int)DB::table('histories')->value('time'));
        $this->artisan('histories:normalize-client-times',['--history'=>[$id],'--apply'=>true])->expectsOutput('Corrected 0 histories.')->assertExitCode(0);
        $this->assertSame($id,DB::table('histories')->value('id'));
        $this->assertSame(1,DB::table('histories')->count());
    }

    public function test_empty_header_native_build_repair_remains_idempotent_and_retry_reuses_id(): void {
        $history=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $history['time']=1792288294; $history['header']=['elements'=>[]];
        $this->sync('HISTORY',[$history]);
        $id=DB::table('histories')->value('id');
        Schema::table('workstations',fn(Blueprint $t)=>$t->string('app')->nullable());
        DB::table('workstations')->where('id',111)->update(['app'=>'PerfectLum']);
        DB::table('workstation_preferences')->where('workstation_id',111)->where('name','appversion')->update(['value'=>'4.1.22.r2610160']);
        $this->artisan('histories:normalize-client-times',['--history'=>[$id],'--apply'=>true])->assertExitCode(0);
        $this->assertSame(1792263094,(int)DB::table('histories')->value('time'));
        $this->artisan('histories:normalize-client-times',['--history'=>[$id],'--apply'=>true])->expectsOutput('Corrected 0 histories.')->assertExitCode(0);
        $this->sync('HISTORY',[$history]);
        $this->assertSame(1,DB::table('histories')->count());
        $this->assertSame($id,DB::table('histories')->value('id'));
        $this->assertSame(1792263094,(int)DB::table('histories')->value('time'));
    }

    public function test_migration_is_idempotent_preserves_existing_catalog_and_retains_used_type(): void {
        $migration=$this->migration(); $migration->up();
        $this->assertSame(1,DB::table('task_types')->where('key','tqq')->count());
        $this->catalog(); $this->saveTask(); $migration->down();
        $this->assertTrue(DB::table('task_types')->where('key','tqq')->exists());
        DB::table('tasks')->delete(); $migration->down();
        $this->assertFalse(DB::table('task_types')->where('key','tqq')->exists());
        DB::table('task_types')->insert(['key'=>'tqq','title'=>'Existing custom label','client_id'=>77,'ord'=>1,'status'=>0]);
        $migration->up(); $migration->down();
        $this->assertSame('Existing custom label',DB::table('task_types')->where('key','tqq')->value('title'));
    }
    public function test_lost_create_and_edit_are_retried_until_a_matching_echo(): void {
        $this->catalog(); $this->saveTask();
        $first=$this->sync('CALTASKS',[])['tasks'][0];
        $this->assertSame(0,(int)DB::table('tasks')->value('sync'));
        $this->assertSame($first,$this->sync('CALTASKS',[])['tasks'][0]);
        $echo=['displayId'=>7001,'serverTaskId'=>$first['serverTaskId'],'taskId'=>7701,'nextrun'=>$first['nextrun'],'lastrun'=>0];
        $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame(1,(int)DB::table('tasks')->value('sync'));
        $this->saveTask(['id'=>$first['serverTaskId'],'starttime'=>'15:00']);
        $edited=$this->sync('CALTASKS',['tasks'=>[$echo]])['tasks'][0];
        $this->assertNotSame($first['nextrun'],$edited['nextrun']);
        $this->assertSame($edited,$this->sync('CALTASKS',['tasks'=>[$echo]])['tasks'][0]);
        $this->assertSame($edited['nextrun'],(int)DB::table('tasks')->value('nextrun'));
        $echo['nextrun']=$edited['nextrun']; $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame(1,(int)DB::table('tasks')->value('sync'));
        // A genuine postponement is accepted, but an old revision cannot overwrite it.
        $echo['nextrun']+=600; $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame($echo['nextrun'],(int)DB::table('tasks')->value('nextrun'));
        $old=$echo; $old['nextrun']=$first['nextrun']; $this->sync('CALTASKS',['tasks'=>[$old]]);
        $this->assertSame($echo['nextrun'],(int)DB::table('tasks')->value('nextrun'));
    }
    public function test_pc_task_edit_and_explicit_delete_follow_latest_web_confirmation(): void
    {
        $this->catalog();
        DB::table('workstation_preferences')->where('name', 'appversion')->update(['value' => '4.1.2']);
        $client = ['displayId' => 7001, 'taskId' => '3', 'type' => 'tqq', 'schtype' => 1,
            'startdate' => '2026-10-14', 'starttime' => '14:10', 'nextrun' => now()->addMinutes(10)->timestamp, 'lastrun' => 0];
        $this->sync('CALTASKS', ['tasks' => [$client]]);
        $id = DB::table('tasks')->where('client_id', 3)->value('id');
        $this->assertNotNull($id);
        $this->saveTask(['id' => $id, 'starttime' => '15:00']);
        $web = $this->sync('CALTASKS', [])['tasks'][0];

        $oldDelete = array_replace($client, ['deleted' => true]);
        $this->assertSame($web, $this->sync('CALTASKS', ['tasks' => [$oldDelete]])['tasks'][0]);
        $this->assertDatabaseHas('tasks', ['id' => $id, 'starttime' => '15:00', 'sync' => 0, 'deleted' => 0]);
        $this->sync('CALTASKS', ['tasks' => [$web]]);
        $this->assertDatabaseHas('tasks', ['id' => $id, 'sync' => 1]);
        $this->assertNotNull(DB::table('native_task_deliveries')->where('task_id', $id)->value('observed_at'));

        $pcEdit = array_replace($web, ['starttime' => '16:10', 'nextrun' => $web['nextrun'] + 4200]);
        $this->assertArrayNotHasKey('tasks', $this->sync('CALTASKS', ['tasks' => [$pcEdit]]));
        $this->assertDatabaseHas('tasks', ['id' => $id, 'starttime' => '16:10', 'sync' => 1]);
        $this->assertArrayNotHasKey('tasks', $this->sync('CALTASKS', ['tasks' => [$pcEdit]]));
        $this->sync('CALTASKS', ['tasks' => []]);
        $this->assertDatabaseHas('tasks', ['id' => $id, 'deleted' => 0]);

        $delete = array_replace($pcEdit, ['deleted' => true, 'starttime' => '16:30', 'nextrun' => 0]);
        $this->assertArrayNotHasKey('tasks', $this->sync('CALTASKS', ['tasks' => [$delete]]));
        $this->assertDatabaseMissing('tasks', ['id' => $id]);
        $this->assertArrayNotHasKey('tasks', $this->sync('CALTASKS', ['tasks' => [$delete]]));
        $this->assertDatabaseMissing('tasks', ['client_id' => 3]);
    }

    public function test_client_cannot_delete_a_confirmed_web_created_task(): void
    {
        $this->catalog();
        $this->saveTask();
        $wire = $this->sync('CALTASKS', [])['tasks'][0];
        $echo = $wire + ['taskId' => 3];
        $this->sync('CALTASKS', ['tasks' => [$echo]]);
        $this->assertDatabaseHas('tasks', ['id' => $wire['serverTaskId'], 'sync' => 1]);
        $this->sync('CALTASKS', ['tasks' => [array_replace($echo, ['deleted' => true])]]);
        unset($echo['serverTaskId']);
        $this->sync('CALTASKS', ['tasks' => [array_replace($echo, ['deleted' => true])]]);
        $this->assertDatabaseHas('tasks', ['id' => $wire['serverTaskId'], 'deleted' => 0]);
    }

    public function test_disable_enable_and_lost_delete_remain_idempotent(): void {
        $this->catalog(); $this->saveTask(); $wire=$this->sync('CALTASKS',[])['tasks'][0];
        $this->sync('CALTASKS',['tasks'=>[$wire]]);
        $this->saveTask(['id'=>$wire['serverTaskId'],'disabletask'=>1]);
        $disabled=$this->sync('CALTASKS',[])['tasks'][0];
        $this->assertTrue($disabled['disabled']); $this->assertSame(0,$disabled['nextrun']);
        $this->sync('CALTASKS',['tasks'=>[$wire]]); $this->assertSame(1,(int)DB::table('tasks')->value('disabled'));
        $this->sync('CALTASKS',['tasks'=>[$disabled]]); $this->assertSame(1,(int)DB::table('tasks')->value('sync'));
        $this->saveTask(['id'=>$wire['serverTaskId'],'disabletask'=>0]);
        $reenable=$this->sync('CALTASKS',[])['tasks'];
        $this->assertCount(2,$reenable); $this->assertSame(1,$reenable[0]['deleted']);
        $enabled=$reenable[1]; $this->assertSame($reenable[0]['serverTaskId'],$enabled['serverTaskId']);
        $this->assertArrayNotHasKey('_reset',$enabled);
        $this->assertFalse($enabled['disabled']); $this->assertSame($wire['nextrun'],$enabled['nextrun']);
        $this->sync('CALTASKS',['tasks'=>[$enabled]]);
        DB::table('tasks')->update(['deleted'=>1,'sync'=>0]);
        $deleted=$this->sync('CALTASKS',[])['tasks'][0]; $this->assertSame(1,$deleted['deleted']);
        $this->assertSame($deleted,$this->sync('CALTASKS',[])['tasks'][0]);
        $this->sync('CALTASKS',['tasks'=>[$wire]]); $this->assertSame(0,DB::table('tasks')->count());
    }
    public function test_legacy_40_enable_updates_the_same_native_identity_without_replacement(): void {
        DB::table('workstation_preferences')->where('name','appversion')->update(['value'=>'4.0 (2267)']);
        $this->catalog(); $this->saveTask(); $wire=$this->sync('CALTASKS',[])['tasks'][0];
        $this->sync('CALTASKS',['tasks'=>[$wire]]);
        $this->saveTask(['id'=>$wire['serverTaskId'],'disabletask'=>1]);
        $disabled=$this->sync('CALTASKS',[])['tasks'][0];
        $this->sync('CALTASKS',['tasks'=>[$disabled]]);
        $this->saveTask(['id'=>$wire['serverTaskId'],'disabletask'=>0]);
        $rows=$this->sync('CALTASKS',[])['tasks'];
        $this->assertCount(1,$rows);
        $this->assertSame(0,$rows[0]['deleted']);
        $this->assertFalse($rows[0]['disabled']);
        $this->assertSame($wire['serverTaskId'],$rows[0]['serverTaskId']);
    }
    #[\PHPUnit\Framework\Attributes\TestWith([3, 'con', 'Calibration Conformance (DICOM + CIE D65)'])]
    #[\PHPUnit\Framework\Attributes\TestWith([11, 'vwl', 'Display Luminance Conformance'])]
    public function test_perfectlum_conformance_report_never_consumes_a_calibration_with_a_similar_title(int $type, string $keyExpected, string $name): void
    {
        Schema::table('workstations', fn (Blueprint $table) => $table->string('app')->default('PerfectLum'));
        foreach (['vwl' => 'Display Luminance Conformance', 'con' => 'Calibration Conformance', 'cal' => 'Calibration'] as $key => $title) {
            DB::table('task_types')->insert(['key' => $key, 'title' => $title, 'client_id' => ['vwl' => 100, 'cal' => 0, 'con' => 1][$key], 'ord' => 1, 'status' => 1]);
            DB::table('tasks')->insert(['display_id' => 1111, 'type' => $key, 'schtype' => 1,
                'lastrun' => 0, 'nextrun' => now()->timestamp, 'disabled' => 0, 'deleted' => 0]);
        }
        $history = json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'), true)['HISTORY'][0];
        $history['type'] = $type;
        $history['name'] = $name;
        $history['regulation'] = $history['classification'] = '';
        $history['time'] = now()->addSeconds(30)->timestamp;
        $this->sync('HISTORY', [$history]);
        $this->sync('HISTORY', [$history]);
        $this->assertSame(0, (int) DB::table('tasks')->where('type', 'cal')->value('lastrun'));
        $this->assertSame((int) DB::table('tasks')->where('type', $keyExpected)->value('id'),
            (int) DB::table('native_history_task_links')->sole()->task_id);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('manualRunSyncOrder')]
    public function test_web_once_conformance_replaces_previous_display_time_with_exact_completion(bool $historyFirst): void
    {
        (require database_path('migrations/2026_09_30_000003_create_operations_foundation.php'))->up();
        Schema::table('workstations', fn (Blueprint $table) => $table->string('app')->default('PerfectLum'));
        DB::table('workstation_preferences')->where('name', 'appversion')->update(['value'=>'4.0']);
        DB::table('task_types')->insert(['key'=>'con', 'title'=>'Calibration Conformance', 'client_id'=>1, 'ord'=>1, 'status'=>1]);
        $this->catalog(111, '{"con":"Calibration Conformance"}');
        DB::table('settings_names')->insert(['workstation_id'=>111, 'setting_name'=>'schedtype', 'setting_value'=>'{"1":"Once"}']);
        $fields = $this->manualTaskFormFields(['manual_task_group'=>'calibration']);
        $fields += ['tasktype'=>'con', 'scheduletype'=>'1', 'startdate'=>'2026-10-14', 'starttime'=>'14:05'];
        $this->assertSame(1, (new TasksController)->update_task($this->request($fields))->getData(true)['success']);
        $wire = collect($this->sync('CALTASKS', [])['tasks'])->sole();
        $id = $wire['serverTaskId'];
        $this->assertSame('con', $wire['type']);
        $this->assertSame(1, (int) $wire['schtype']);
        $this->assertSame(now()->addMinutes(5)->timestamp, $wire['nextrun']);
        $request = $this->request([]);
        $this->app->instance('request', $request);
        $details = fn () => (new \App\Http\Controllers\TaskInformationController)->show($request, 'task', $id,
            app(\App\Services\Operations\TaskSyncPresentation::class))->getData(true);

        // Opening the legacy Scheduler can echo a previous measurement for this display.
        $receipt = ['displayId'=>7001, 'serverTaskId'=>$id, 'taskId'=>7701, 'status'=>0,
            'lastrun'=>now()->subMinutes(8)->timestamp, 'nextrun'=>$wire['nextrun']];
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[$receipt]])['tasks'] ?? []);
        Carbon::setTestNow(now()->addMinutes(5));
        $pending = $details();
        $this->assertSame('web', $pending['source']['origin']['key']);
        $this->assertSame('awaiting', $pending['states']['current']['key']);
        $this->assertSame('not_run', $pending['states']['execution']['key']);
        $this->assertSame('14 Oct 2026, 13:52:00', $pending['states']['clientLastExecution']);
        $this->assertNull($pending['states']['lastRun']);
        $this->assertNull($pending['history']);

        // Legacy reports use wall-clock seconds. Finish crosses a minute boundary.
        $reported = \Carbon\CarbonImmutable::parse('2026-10-14 14:06:58', 'Asia/Jakarta');
        $finished = $reported->addSeconds(4);
        Carbon::setTestNow($finished->utc());
        $history = ['displayid'=>7001, 'type'=>3, 'name'=>'Calibration Conformance (DICOM + CIE D65)',
            'time'=>$reported->timestamp + $reported->offset, 'result'=>2, 'isdisabled'=>0,
            'header'=>['elements'=>['Software Version'=>'PerfectLum 4.0', 'Date Report Created'=>$reported->format('Y.m.d H:i')]]];
        $completion = ['lastrun'=>$finished->timestamp, 'nextrun'=>0] + $receipt;
        if ($historyFirst) $this->sync('HISTORY', [$history]);
        $reply = $this->sync('CALTASKS', ['tasks'=>[$completion]])['tasks'] ?? [];
        if (!$historyFirst) $this->sync('HISTORY', [$history]);
        $report = DB::table('histories')->sole();
        $this->assertSame($reported->timestamp, \App\Support\ViewerClock::historyTimestamp($report, 'Asia/Jakarta'));
        $this->assertSame($finished->timestamp, (int) DB::table('tasks')->sole()->lastrun);
        // A history-first stop correction must never rearm the task or rewind Finish.
        if ($reply) {
            $stop = collect($reply)->sole();
            $this->assertTrue($historyFirst);
            $this->assertTrue($stop['disabled']);
            $this->assertSame($receipt['taskId'], $stop['taskId']);
            $this->assertSame(0, $stop['nextrun']);
            $this->assertSame($finished->timestamp + $finished->offset, $stop['lastrun']);
        }
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[$completion]])['tasks'] ?? []);
        $this->assertDatabaseHas('tasks', ['id'=>$id, 'sync'=>1]);
        $this->assertSame('reported', $details()['states']['delivery']['key']);
        $this->sync('HISTORY', [$history]);
        $this->assertEmpty($this->sync('CALTASKS', [])['tasks'] ?? []);
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', ['id'=>$id, 'client_id'=>$receipt['taskId'], 'schtype'=>1, 'sync'=>1,
            'status'=>0, 'lastrun'=>$finished->timestamp, 'nextrun'=>0, 'deleted'=>0]);
        $this->assertSame($report->id, DB::table('histories')->sole()->id);
        $link = DB::table('native_history_task_links')->sole();
        $this->assertSame($report->id, $link->history_id);
        $this->assertSame($id, $link->task_id);
        $this->assertSame($finished->timestamp, (int) DB::table('native_task_deliveries')->sole()->last_observed_lastrun);
        $done = $details();
        $this->assertSame('completed', $done['states']['current']['key']);
        $this->assertSame('completed', $done['states']['execution']['key']);
        $this->assertSame('reported', $done['states']['delivery']['key']);
        $this->assertSame('14 Oct 2026, 14:07:02', $done['states']['lastRunExact']);
        $this->assertArrayNotHasKey('clientLastExecution', $done['states']);
        $this->assertNull($done['states']['nextRun']);
        $this->assertSame('14 Oct 2026, 14:06', $done['history']['at']);
        $this->assertSame(url('history-reports?history_id='.$report->id), $done['history']['url']);

        // A second display echo can be inside the Finish window. Only the first Finish counts.
        Carbon::setTestNow($finished->addSeconds(2)->utc());
        $later = ['lastrun'=>now()->timestamp] + $completion;
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[$later]])['tasks'] ?? []);
        $this->assertSame($finished->timestamp, (int) DB::table('tasks')->sole()->lastrun);
        $this->assertSame($finished->timestamp, (int) DB::table('native_task_deliveries')->sole()->last_observed_lastrun);
        $unchanged = $details();
        $this->assertSame($done['states']['lastRunExact'], $unchanged['states']['lastRunExact']);
        $this->assertSame('completed', $unchanged['states']['current']['key']);
        $this->assertSame($done['history'], $unchanged['history']);
    }

    private function deliverDailyConformance(string $version = '4.0 (2275)'): array
    {
        Schema::table('workstations', fn (Blueprint $table) => $table->string('app')->default('PerfectLum'));
        DB::table('workstation_preferences')->where('name', 'appversion')->update(['value' => $version]);
        DB::table('task_types')->insert(['key' => 'con', 'title' => 'Calibration Conformance', 'client_id' => 1, 'ord' => 1, 'status' => 1]);
        DB::table('schedule_types')->insert(['client_id' => 2, 'title' => 'Daily']);
        $this->catalog(111, '{"con":"Calibration Conformance"}');
        DB::table('settings_names')->insert(['workstation_id' => 111, 'setting_name' => 'schedtype', 'setting_value' => '{"2":"Daily"}']);

        $fields = $this->manualTaskFormFields(['manual_task_group' => 'calibration']);
        $this->assertSame('calibration', $fields['manual_task_group']);
        $fields += ['tasktype' => 'con', 'scheduletype' => '2', 'dailytask' => '1', 'startdate' => '2026-10-14', 'starttime' => '14:05'];
        $this->assertSame(1, (new TasksController)->update_task($this->request($fields))->getData(true)['success']);
        $task = DB::table('tasks')->sole();
        $wire = collect($this->sync('CALTASKS', [])['tasks'])->sole();
        $this->assertSame($task->id, $wire['serverTaskId']);
        $this->assertSame(7001, $wire['displayId']);
        $this->assertSame('con', $wire['type']);
        $this->assertSame(2, (int) $wire['schtype']);
        $this->assertTrue($wire['nthflag']);
        $this->assertSame('1;2;3;4;5;6;7', $wire['daysofweek']);
        $this->assertFalse($wire['disabled']);
        $this->assertSame(now()->addMinutes(5)->timestamp, $wire['nextrun']);
        $this->assertNull(DB::table('native_task_deliveries')->sole()->observed_at);

        $receipt = ['displayId' => 7001, 'serverTaskId' => $task->id, 'taskId' => 7701, 'lastrun' => 0, 'nextrun' => $wire['nextrun']];
        $this->assertSame([], $this->sync('CALTASKS', ['tasks' => [$receipt]])['tasks'] ?? []);
        $this->assertNotNull(DB::table('native_task_deliveries')->sole()->observed_at);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'client_id' => 7701, 'sync' => 1, 'lastrun' => 0]);
        return $receipt;
    }

    public function test_daily_conformance_links_two_executions_and_preserves_the_next_run_on_replay(): void
    {
        $receipt = $this->deliverDailyConformance();
        $id = $receipt['serverTaskId'];
        $request = $this->request([]);
        $this->app->instance('request', $request);
        $controller = new \App\Http\Controllers\TaskInformationController;
        $presentation = app(\App\Services\Operations\TaskSyncPresentation::class);
        $details = fn () => $controller->show($request, 'task', $id, $presentation)->getData(true);
        $history = json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'), true)['HISTORY'][0];
        $history['type'] = 3;
        $history['name'] = 'Calibration Conformance (DICOM + CIE D65)';
        $history['regulation'] = $history['classification'] = '';
        $history['header']['elements']['Software Version'] = 'PerfectLum 4.0 (2275)';
        $reports = [];
        $linkedIds = [];

        foreach ([0 => 2, 1 => 3] as $day => $result) {
            $due = \Carbon\CarbonImmutable::parse('2026-10-14 14:05', 'Asia/Jakarta')->addDays($day);
            $reported = $due->addSeconds(59);
            $finished = $reported->addSeconds(2);
            $next = $due->addDay();
            Carbon::setTestNow($finished->utc());
            $history['result'] = $result;
            $history['time'] = $reported->timestamp + $reported->offset; // Legacy native wall-clock epoch.
            $history['header']['elements']['Date Report Created'] = $reported->format('Y.m.d H:i');
            $reports[] = $history;
            $receipt['lastrun'] = $finished->timestamp;
            $receipt['nextrun'] = $next->timestamp;
            $receipt['status'] = 0;

            // Day one sends HISTORY first. Day two reports completion before the measured failure.
            if ($day === 0) $this->sync('HISTORY', [$history]);
            $this->assertSame([], $this->sync('CALTASKS', ['tasks' => [$receipt]])['tasks'] ?? []);
            if ($day === 1) $this->sync('HISTORY', [$history]);
            $stored = DB::table('histories')->where('time', $history['time'])->sole();
            $this->assertSame($reported->timestamp, \App\Support\ViewerClock::historyTimestamp($stored, 'Asia/Jakarta'));
            $linkedIds[] = $stored->id;
            $info = $details();
            $this->assertSame('web', $info['source']['origin']['key']);
            $this->assertSame($finished->timestamp, (int) DB::table('native_task_deliveries')->sole()->last_observed_lastrun);

            // Replaying both days must preserve the newest evidence and its distinct completion minute.
            $this->sync('HISTORY', $reports);
            $this->assertSame([], $this->sync('CALTASKS', ['tasks' => [$receipt]])['tasks'] ?? []);
            $this->assertDatabaseCount('tasks', 1);
            $this->assertDatabaseCount('histories', count($reports));
            $this->assertDatabaseCount('native_history_task_links', count($reports));
            $this->assertSame($linkedIds, DB::table('native_history_task_links')->where('task_id', $id)->orderBy('history_id')->pluck('history_id')->all());
            $this->assertDatabaseHas('tasks', ['id' => $id, 'schtype' => 2, 'disabled' => 0, 'activation_known' => 1, 'sync' => 1,
                'status' => $result === 2 ? 0 : 1, 'lastrun' => $finished->timestamp, 'nextrun' => $next->timestamp]);
            $replayed = $details();
            $this->assertSame($info['states'], $replayed['states']);
            $this->assertSame($info['history'], $replayed['history']);
            $this->assertSame('scheduled', $info['states']['current']['key']);
            $this->assertSame('reported', $info['states']['delivery']['key']);
            $this->assertSame('enabled', $info['states']['activation']['key']);
            $this->assertSame($result === 2 ? 'completed' : 'failed', $info['states']['execution']['key']);
            $this->assertSame($finished->format('d M Y, H:i'), $info['states']['lastRun']);
            $this->assertSame($next->format('d M Y, H:i'), $info['states']['nextRun']);
            $this->assertSame($reported->format('d M Y, H:i'), $info['history']['at']);
            $this->assertStringEndsWith('history-reports?history_id='.$linkedIds[$day], $info['history']['url']);
        }

        // Turn off Enable Task on day two without resubmitting yesterday's schedule.
        $saved = (new TasksController)->update_task($this->request($this->disableOnlyFields($id)));
        $this->assertSame(200, $saved->getStatusCode(), $saved->getContent());
        $this->assertSame(1, $saved->getData(true)['success']);
        $disabled = collect($this->sync('CALTASKS', [])['tasks'])->sole();
        $this->assertSame(7701, $disabled['taskId']);
        $this->assertSame('2026-10-14', $disabled['startdate']);
        $this->assertSame('14:05', $disabled['starttime']);
        $this->assertSame('1;2;3;4;5;6;7', $disabled['daysofweek']);
        $this->assertTrue($disabled['nthflag']);
        $this->assertTrue($disabled['disabled']);
        $this->assertSame(0, $disabled['nextrun']);
        $this->assertSame([], $this->sync('CALTASKS', ['tasks' => [$disabled]])['tasks'] ?? []);

        $stopped = $details();
        $this->assertSame('disabled', $stopped['states']['current']['key']);
        $this->assertSame('disabled', $stopped['states']['activation']['key']);
        $this->assertSame('reported', $stopped['states']['delivery']['key']);
        $this->assertNull($stopped['states']['nextRun']);
        $this->assertSame($info['states']['lastRun'], $stopped['states']['lastRun']);
        $this->assertSame($info['states']['execution'], $stopped['states']['execution']);
        $this->assertSame($info['history'], $stopped['history']);
        $this->assertDatabaseHas('tasks', ['id' => $id, 'disabled' => 1, 'sync' => 1, 'lastrun' => $receipt['lastrun'], 'nextrun' => 0]);
        $this->assertSame($linkedIds, DB::table('histories')->orderBy('id')->pluck('id')->all());
        $this->assertSame($linkedIds, DB::table('native_history_task_links')->where('task_id', $id)->orderBy('history_id')->pluck('history_id')->all());
    }

    /** Four acknowledged web tasks of the same type on a single OEM display. */
    private function oemOnceReceipts(string $first = '17:00', string $second = '18:15'): array
    {
        return $this->deliverOemOnce([
            ["2026-12-22 $first", 'con'], ["2026-12-22 $second", 'con'],
            ['2026-12-22 19:20', 'con'], ['2026-12-23 16:57', 'con'],
        ]);
    }

    private function deliverOemOnce(array $plan): array
    {
        Schema::table('workstations', fn (Blueprint $t) => $t->string('app')->default('PerfectLum 4 for Olorin'));
        DB::table('workstation_preferences')->where('name', 'appversion')->update(['value'=>'4.1.7.b2612210_dev']);
        DB::table('task_types')->insert(['key'=>'cal', 'title'=>'Calibration', 'client_id'=>0, 'ord'=>0, 'status'=>1]);
        DB::table('task_types')->insert(['key'=>'con', 'title'=>'Calibration Conformance', 'client_id'=>1, 'ord'=>1, 'status'=>1]);
        DB::table('facilities')->where('id', 1)->update(['timezone'=>'Europe/Stockholm']);
        Carbon::setTestNow('2026-12-22 15:55:00 UTC');
        foreach ($plan as $i => [$start, $type]) {
            $due = Carbon::parse($start, 'Europe/Stockholm');
            DB::table('tasks')->insert([
                'id'=>$i + 1, 'display_id'=>$plan[$i][2] ?? 1111, 'user_id'=>1, 'type'=>$type, 'schtype'=>1,
                'startdate'=>$due->toDateString(), 'starttime'=>$due->toTimeString(), 'nextrun'=>$due->timestamp,
                'created_at'=>now(), 'updated_at'=>now(),
            ]);
        }
        $receipts = [];
        foreach ($this->sync('CALTASKS', [])['tasks'] as $wire) {
            $id = $wire['serverTaskId'];
            $receipts[$id] = ['displayId'=>$wire['displayId'], 'serverTaskId'=>$id, 'taskId'=>7700 + $id,
                'status'=>0, 'lastrun'=>0, 'nextrun'=>$wire['nextrun']];
        }
        $this->assertCount(count($plan), $receipts);
        $this->sync('CALTASKS', ['tasks'=>array_values($receipts)]);
        $this->assertSame(count($plan), DB::table('tasks')->where('sync', 1)->count());
        return $receipts;
    }

    private function oemOnceReport(\Carbon\CarbonImmutable $reported, string $type = 'con', int $screen = 7001, int $result = 2): array
    {
        return ['displayid'=>$screen, 'type'=>$type === 'con' ? 3 : 2,
            'name'=>($type === 'con' ? 'Calibration Conformance' : 'Calibration').' (DICOM + CIE D65)',
            'time'=>$reported->timestamp + $reported->offset, 'result'=>$result, 'isdisabled'=>0,
            'header'=>['elements'=>['Software Version'=>'PerfectLum 4 for Olorin 4.1.7.b2612210_dev',
                'Date Report Created'=>$reported->format('Y.m.d H:i')]]];
    }

    #[\PHPUnit\Framework\Attributes\TestWith([false, 'future'])]
    #[\PHPUnit\Framework\Attributes\TestWith([true, 'future'])]
    #[\PHPUnit\Framework\Attributes\TestWith([false, 'zero'])]
    #[\PHPUnit\Framework\Attributes\TestWith([true, 'zero'])]
    #[\PHPUnit\Framework\Attributes\TestWith([false, 'clean'])]
    #[\PHPUnit\Framework\Attributes\TestWith([true, 'clean'])]
    #[\PHPUnit\Framework\Attributes\TestWith([false, 'future', '17:00', '17:01'])]
    #[\PHPUnit\Framework\Attributes\TestWith([true, 'future', '17:00', '17:01'])]
    #[\PHPUnit\Framework\Attributes\TestWith([false, 'clean', '17:00', '17:01'])]
    #[\PHPUnit\Framework\Attributes\TestWith([true, 'clean', '17:00', '17:01'])]
    #[\PHPUnit\Framework\Attributes\TestWith([false, 'future', '17:03', '17:04'])]
    #[\PHPUnit\Framework\Attributes\TestWith([true, 'future', '17:03', '17:04'])]
    public function test_oem_once_wire_report_and_replay_only_finish_one_task(
        bool $historyFirst, string $siblings, string $first = '17:00', string $second = '18:15'
    ): void {
        $this->replayOemOnceBatch($this->oemOnceReceipts($first, $second), $historyFirst, $siblings);
    }

    // The older wire protocol has no persistent delivery or history-link ledger.
    // Keep these additional attribution checks separate from the shared wire tests.
    #[\PHPUnit\Framework\Attributes\DataProvider('manualRunSyncOrder')]
    public function test_oem_once_ledger_links_only_the_finished_task(bool $historyFirst): void
    {
        $receipts = $this->oemOnceReceipts();
        $this->assertSame(4, DB::table('native_task_deliveries')->whereNotNull('observed_at')->count());
        $this->replayOemOnceBatch($receipts, $historyFirst, 'future');
        $link = DB::table('native_history_task_links')->sole();
        $this->assertSame(DB::table('histories')->sole()->id, $link->history_id);
        $this->assertSame(1, (int) $link->task_id);
        $this->assertSame(0, DB::table('native_task_deliveries')->whereIn('task_id', [2, 3, 4])
            ->whereNotNull('execution_observed_at')->count());
    }

    private function replayOemOnceBatch(array $receipts, bool $historyFirst, string $siblings): void
    {
        $reported = \Carbon\CarbonImmutable::parse('2026-12-22 17:02:29', 'Europe/Stockholm');
        $finished = $reported->addSeconds(2);
        Carbon::setTestNow($finished->utc());
        $history = $this->oemOnceReport($reported);
        $rows = $receipts;
        $rows[1]['lastrun'] = $finished->timestamp;
        $rows[1]['nextrun'] = 0;
        // Simulate the report timestamp spreading across other tasks on the display.
        foreach ([2, 3, 4] as $id) {
            if ($siblings !== 'clean') $rows[$id]['lastrun'] = $reported->timestamp;
            if ($siblings === 'zero') $rows[$id]['nextrun'] = 0;
        }
        if ($historyFirst) $this->sync('HISTORY', [$history]);
        $historyId = null;
        // The due row can arrive last. A retry can reorder the same compact rows.
        foreach ([array_reverse($rows), array_values($rows)] as $batch) {
            $reply = $this->sync('CALTASKS', ['tasks'=>$batch]);
            foreach ($reply['tasks'] ?? [] as $payload) {
                $id = (int) ($payload['serverTaskId'] ?? ($payload['taskId'] - 7700));
                if ($id === 1) continue;
                $this->assertFalse($payload['disabled'], 'One execution must never stop another pending task.');
                $this->assertSame($receipts[$id]['nextrun'], $payload['nextrun']);
            }
            // Also repeat HISTORY on its own, without another CALTASKS update to repair the state.
            $this->sync('HISTORY', [$history]);
            $this->sync('HISTORY', [$history]);
            $this->assertDatabaseCount('tasks', 4);
            foreach ([2, 3, 4] as $id) {
                $this->assertDatabaseHas('tasks', ['id'=>$id, 'client_id'=>$receipts[$id]['taskId'],
                    'disabled'=>0, 'deleted'=>0, 'status'=>0, 'lastrun'=>0, 'nextrun'=>$receipts[$id]['nextrun']]);
            }
            $this->assertDatabaseHas('tasks', ['id'=>1, 'lastrun'=>$finished->timestamp, 'nextrun'=>0, 'status'=>0]);
            $report = DB::table('histories')->sole();
            $historyId ??= $report->id;
            $this->assertSame($historyId, $report->id);
        }
    }

    #[\PHPUnit\Framework\Attributes\TestWith([false])]
    #[\PHPUnit\Framework\Attributes\TestWith([true])]
    public function test_oem_once_wire_explicit_early_finish_without_sibling_echo_is_accepted(bool $keptNext): void
    {
        $receipts = $this->oemOnceReceipts();
        Carbon::setTestNow(now()->addMinute());
        $early = ['lastrun'=>now()->timestamp, 'nextrun'=>$keptNext ? $receipts[2]['nextrun'] : 0] + $receipts[2];
        $reply = $this->sync('CALTASKS', ['tasks'=>[$early]]);
        if ($keptNext) {
            $stop = collect($reply['tasks'])->sole();
            $this->assertSame($early['taskId'], $stop['taskId']);
            $this->assertTrue($stop['disabled']);
            $this->assertSame(0, $stop['nextrun']);
        }
        $this->assertDatabaseHas('tasks', ['id'=>2, 'lastrun'=>$early['lastrun'], 'nextrun'=>0]);
        foreach ([1, 3, 4] as $id) {
            $this->assertDatabaseHas('tasks', ['id'=>$id, 'lastrun'=>0, 'nextrun'=>$receipts[$id]['nextrun']]);
        }
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['con', false, false])]
    #[\PHPUnit\Framework\Attributes\TestWith(['con', true, false])]
    #[\PHPUnit\Framework\Attributes\TestWith(['con', false, true])]
    #[\PHPUnit\Framework\Attributes\TestWith(['con', true, true])]
    #[\PHPUnit\Framework\Attributes\TestWith(['cal', false, false])]
    #[\PHPUnit\Framework\Attributes\TestWith(['cal', true, false])]
    #[\PHPUnit\Framework\Attributes\TestWith(['cal', false, true])]
    #[\PHPUnit\Framework\Attributes\TestWith(['cal', true, true])]
    public function test_oem_once_wire_mixed_pair_uses_the_actual_finish(
        string $owner, bool $historyFirst, bool $zeroNext
    ): void {
        $receipts = $this->deliverOemOnce([
            ['2026-12-22 17:00', $owner], ['2026-12-22 17:01', $owner === 'con' ? 'cal' : 'con'],
        ]);
        $at = \Carbon\CarbonImmutable::parse('2026-12-22 17:02:29', 'Europe/Stockholm');
        Carbon::setTestNow($at->addSeconds(2)->utc());
        $report = $this->oemOnceReport($at, $owner);
        $copy = ['lastrun'=>$at->timestamp, 'nextrun'=>$zeroNext ? 0 : $receipts[2]['nextrun']] + $receipts[2];
        $finish = ['lastrun'=>now()->timestamp, 'nextrun'=>0] + $receipts[1];
        if ($historyFirst) $this->sync('HISTORY', [$report]);
        $reply = $this->sync('CALTASKS', ['tasks'=>[$copy, $finish]]);
        if (!$historyFirst) $this->sync('HISTORY', [$report]);
        $this->sync('HISTORY', [$report]);
        foreach ($reply['tasks'] ?? [] as $row) {
            if (($row['taskId'] ?? null) === $copy['taskId']) $this->assertFalse($row['disabled']);
        }
        $this->assertDatabaseHas('tasks', ['id'=>2, 'lastrun'=>0, 'nextrun'=>$receipts[2]['nextrun'], 'disabled'=>0]);
        $this->assertDatabaseHas('tasks', ['id'=>1, 'lastrun'=>$finish['lastrun'], 'nextrun'=>0]);
        $this->assertDatabaseCount('histories', 1);
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['con', true, 2])]
    #[\PHPUnit\Framework\Attributes\TestWith(['cal', true, 2])]
    #[\PHPUnit\Framework\Attributes\TestWith(['con', false, 20])]
    #[\PHPUnit\Framework\Attributes\TestWith(['cal', false, 20])]
    public function test_oem_once_wire_future_echo_before_finish_and_on_replay_preserves_failed_owner(
        string $type, bool $separateUpload, int $finishDelay
    ): void {
        $receipts = $this->deliverOemOnce([['2026-12-22 17:00', $type], ['2026-12-22 18:15', $type]]);
        $reported = \Carbon\CarbonImmutable::parse('2026-12-22 17:00:29', 'Europe/Stockholm');
        $copy = ['lastrun'=>$reported->timestamp] + $receipts[2];
        $finish = ['lastrun'=>$reported->addSeconds($finishDelay)->timestamp, 'nextrun'=>0] + $receipts[1];
        $checkPending = function (array $reply) use ($copy) {
            foreach ($reply['tasks'] ?? [] as $row) {
                if (($row['taskId'] ?? null) !== $copy['taskId'] && ($row['serverTaskId'] ?? null) !== 2) continue;
                $this->assertFalse($row['disabled'], 'A pending sibling must never receive a stop, even transiently.');
                $this->assertSame($copy['nextrun'], $row['nextrun']);
            }
            $this->assertDatabaseHas('tasks', ['id'=>2, 'client_id'=>$copy['taskId'], 'lastrun'=>0,
                'nextrun'=>$copy['nextrun'], 'status'=>0, 'disabled'=>0, 'deleted'=>0]);
        };
        if ($separateUpload) {
            Carbon::setTestNow($reported->utc());
            $checkPending($this->sync('CALTASKS', ['tasks'=>[$copy]]));
        }
        Carbon::setTestNow($reported->addSeconds($finishDelay)->utc());
        $checkPending($this->sync('CALTASKS', ['tasks'=>$separateUpload ? [$finish] : [$copy, $finish]]));
        $this->sync('HISTORY', [$this->oemOnceReport($reported, $type, 7001, 3)]);
        // A delayed calibration report can be linked on the next empty sync.
        $checkPending($this->sync('CALTASKS', []));
        $failed = ['id'=>1, 'lastrun'=>$finish['lastrun'], 'nextrun'=>0, 'status'=>1];
        $this->assertDatabaseHas('tasks', $failed);

        // A later compact retry has no owner row or report to repair a mistaken update.
        Carbon::setTestNow(now()->addMinutes(5));
        $checkPending($this->sync('CALTASKS', ['tasks'=>[$copy]]));
        $this->assertDatabaseHas('tasks', $failed);
        $this->assertDatabaseCount('histories', 1);
    }

    public function test_oem_once_wire_explicit_early_stop_is_accepted_while_another_run_is_due(): void
    {
        $receipts = $this->deliverOemOnce([['2026-12-22 17:00', 'con'], ['2026-12-22 18:15', 'con']]);
        Carbon::setTestNow('2026-12-22 16:00:29 UTC');
        $manual = ['lastrun'=>now()->timestamp, 'nextrun'=>0] + $receipts[2];
        $this->sync('CALTASKS', ['tasks'=>[$manual]]);
        $this->assertDatabaseHas('tasks', ['id'=>2, 'lastrun'=>$manual['lastrun'], 'nextrun'=>0]);
        $this->assertDatabaseHas('tasks', ['id'=>1, 'lastrun'=>0, 'nextrun'=>$receipts[1]['nextrun']]);

        Carbon::setTestNow(now()->addMinute());
        $due = ['lastrun'=>now()->timestamp, 'nextrun'=>0] + $receipts[1];
        $this->sync('CALTASKS', ['tasks'=>[$due]]);
        $this->assertDatabaseHas('tasks', ['id'=>1, 'lastrun'=>$due['lastrun'], 'nextrun'=>0]);
        $this->assertDatabaseHas('tasks', ['id'=>2, 'lastrun'=>$manual['lastrun'], 'nextrun'=>0]);
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['cal'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['con'])]
    public function test_oem_once_wire_two_real_finishes_one_minute_apart_survive_replay(string $type): void
    {
        $receipts = $this->deliverOemOnce([['2026-12-22 17:00', $type], ['2026-12-22 17:01', $type]]);
        $at = \Carbon\CarbonImmutable::parse('2026-12-22 17:00:29', 'Europe/Stockholm');
        $first = $this->oemOnceReport($at, $type);
        $second = $this->oemOnceReport($at->addMinute(), $type, 7001, 3);
        Carbon::setTestNow($at->addSeconds(2)->utc());
        $firstFinish = ['lastrun'=>now()->timestamp, 'nextrun'=>0] + $receipts[1];
        $this->sync('CALTASKS', ['tasks'=>[$firstFinish, ['lastrun'=>$at->timestamp] + $receipts[2]]]);
        $this->sync('HISTORY', [$first]);
        $this->assertDatabaseHas('tasks', ['id'=>2, 'lastrun'=>0, 'nextrun'=>$receipts[2]['nextrun']]);

        Carbon::setTestNow(now()->addMinute());
        $secondFinish = ['lastrun'=>now()->timestamp, 'nextrun'=>0, 'status'=>1] + $receipts[2];
        $this->sync('CALTASKS', ['tasks'=>[$firstFinish, $secondFinish]]);
        $this->sync('HISTORY', [$second]);
        $this->sync('HISTORY', [$first]);
        $this->assertDatabaseCount('histories', 2);
        $this->assertDatabaseHas('tasks', ['id'=>1, 'lastrun'=>$firstFinish['lastrun'], 'nextrun'=>0, 'status'=>0]);
        $this->assertDatabaseHas('tasks', ['id'=>2, 'lastrun'=>$secondFinish['lastrun'], 'nextrun'=>0, 'status'=>1]);
    }

    public function test_oem_once_wire_perfectlum_report_recheck_cannot_move_an_earlier_failed_finish(): void
    {
        // The Windows client sends CALTASKS before HISTORY, with no status field.
        $receipts = $this->deliverOemOnce([['2026-12-22 17:06', 'con'], ['2026-12-22 17:11', 'con']]);
        DB::table('workstations')->where('id', 111)->update(['app'=>'PerfectLum']);
        DB::table('workstation_preferences')->where('name', 'appversion')->update(['value'=>'4.0']);
        unset($receipts[1]['status'], $receipts[2]['status']);
        $first = \Carbon\CarbonImmutable::parse('2026-12-22 17:07:45', 'Europe/Stockholm');
        $second = $first->addMinutes(5)->addSeconds(2);
        $a = $this->oemOnceReport($first, 'con', 7001, 3);
        $b = $this->oemOnceReport($second, 'con', 7001, 3);
        $a['header']['elements']['Software Version'] = $b['header']['elements']['Software Version'] = 'PerfectLum 4.0 (2275)';

        Carbon::setTestNow($first->addSeconds(2)->utc());
        $this->sync('CALTASKS', ['tasks'=>[
            ['lastrun'=>$first->timestamp + 2, 'nextrun'=>0] + $receipts[1],
            ['lastrun'=>$first->timestamp] + $receipts[2],
        ]]);
        $this->sync('HISTORY', [$a]);
        $this->assertDatabaseHas('tasks', ['id'=>2, 'lastrun'=>0, 'nextrun'=>$receipts[2]['nextrun']]);

        // The same-display/type recheck copies the second report time onto the first task.
        Carbon::setTestNow($second->addSecond()->utc());
        $repeat = [
            ['lastrun'=>$second->timestamp, 'nextrun'=>0] + $receipts[1],
            ['lastrun'=>$second->timestamp + 1, 'nextrun'=>0] + $receipts[2],
        ];
        $this->sync('CALTASKS', ['tasks'=>$repeat]);
        $this->sync('HISTORY', [$b]);
        $this->sync('CALTASKS', ['tasks'=>$repeat]);
        $this->sync('HISTORY', [$b]);
        $this->assertDatabaseCount('histories', 2);
        $this->assertDatabaseHas('tasks', ['id'=>1, 'lastrun'=>$first->timestamp + 2, 'nextrun'=>0, 'status'=>1]);
        $this->assertDatabaseHas('tasks', ['id'=>2, 'lastrun'=>$second->timestamp + 1, 'nextrun'=>0, 'status'=>1]);
    }

    private function compactConformancePilot(): array
    {
        $rows = $this->deliverOemOnce([['2026-12-22 17:06','con'], ['2026-12-22 17:11','con'], ['2026-12-22 17:12','con']]);
        DB::table('workstations')->where('id',111)->update(['app'=>'PerfectLum']);
        config(['cache.default'=>'array','perfectlum.execution_pilot'=>[
            'workstations'=>[111],
            'compact_finish'=>['station'=>111,'display'=>1111,'operator'=>1,'first_task'=>1,'version'=>'4.1.7.b2612210_dev'],
        ]]);
        foreach ($rows as $id => $row) unset($rows[$id]['status']);
        $at = \Carbon\CarbonImmutable::parse('2026-12-22 17:07:45','Europe/Stockholm');
        Carbon::setTestNow($at->addSeconds(2)->utc());
        $finish = ['lastrun'=>$at->timestamp+2,'nextrun'=>0]+$rows[1];
        $report = $this->oemOnceReport($at,'con',7001,3);
        $report['header']['elements']['Software Version'] = 'PerfectLum 4.1.7.b2612210_dev';
        $this->sync('HISTORY',[$report]);
        $this->assertDatabaseHas('native_history_task_links',['history_id'=>1,'task_id'=>null]);
        $this->assertEmpty($this->sync('CALTASKS',['tasks'=>[$finish]])['tasks'] ?? []);
        $this->assertDatabaseHas('native_history_task_links',['history_id'=>1,'task_id'=>1]);
        $this->assertDatabaseHas('tasks',['id'=>1,'status'=>1,'lastrun'=>$at->timestamp+2,'nextrun'=>0]);
        return [$rows,$at];
    }

    #[\PHPUnit\Framework\Attributes\TestWith([true])]
    #[\PHPUnit\Framework\Attributes\TestWith([false])]
    public function test_compact_pilot_repairs_proven_stop_on_first_upload_without_rearming_siblings(bool $historyFirst): void
    {
        [$rows,$first] = $this->compactConformancePilot();
        $next = $first->addMinutes(8);
        Carbon::setTestNow($next->addSeconds(2)->utc());
        $history = $this->oemOnceReport($next);
        $history['header']['elements']['Software Version'] = 'PerfectLum 4.1.7.b2612210_dev';
        if ($historyFirst) $this->sync('HISTORY',[$history]);
        $batch = ['tasks'=>[
            ['lastrun'=>$next->timestamp,'nextrun'=>0]+$rows[1],
            ['lastrun'=>$next->timestamp,'nextrun'=>0]+$rows[3],
            ['lastrun'=>$next->timestamp+2,'nextrun'=>0]+$rows[2],
        ]];
        $stop = collect($this->sync('CALTASKS',$batch)['tasks'] ?? [])->sole();
        $this->assertSame(7701,$stop['taskId']);
        $this->assertArrayNotHasKey('serverTaskId',$stop);
        $this->assertSame(1,$stop['status']);
        $this->assertSame($first->timestamp+$first->offset+2,$stop['lastrun']);
        $this->assertSame(0,$stop['nextrun']);
        $this->assertTrue($stop['disabled']);
        $this->sync('HISTORY',[$history]);
        $this->assertEmpty($this->sync('CALTASKS',$batch)['tasks'] ?? []);
        $this->sync('HISTORY',[$history]);
        $this->assertEmpty($this->sync('CALTASKS',[])['tasks'] ?? []);
        $this->assertDatabaseCount('histories',2);
        $this->assertDatabaseCount('tasks',3);
        foreach ([1=>$first,2=>$next] as $id=>$at) {
            $this->assertDatabaseHas('native_history_task_links',['history_id'=>$id,'task_id'=>$id]);
            $this->assertDatabaseHas('native_task_deliveries',['task_id'=>$id,'last_observed_lastrun'=>$at->timestamp+2]);
            $this->assertDatabaseHas('tasks',['id'=>$id,'lastrun'=>$at->timestamp+2,'status'=>2-$id,'nextrun'=>0,'sync'=>1]);
        }
        $this->assertDatabaseHas('tasks',['id'=>3,'lastrun'=>0,'nextrun'=>$rows[3]['nextrun']]);
    }

    public function test_compact_pilot_does_not_credit_a_split_sibling_receipt_with_an_unchanged_reminder(): void
    {
        [$rows,$first] = $this->compactConformancePilot();
        $next = $first->addMinutes(8);
        Carbon::setTestNow($next->addSeconds(2)->utc());
        $this->assertEmpty($this->sync('CALTASKS',['tasks'=>[['lastrun'=>$next->timestamp]+$rows[3]]])['tasks'] ?? []);
        $this->assertDatabaseHas('tasks',['id'=>3,'lastrun'=>0,'nextrun'=>$rows[3]['nextrun']]);
        $this->assertDatabaseHas('native_task_deliveries',['task_id'=>3,'execution_observed_at'=>null]);
        $this->sync('CALTASKS',['tasks'=>[['lastrun'=>$next->timestamp+2,'nextrun'=>0]+$rows[2]]]);
        $history = $this->oemOnceReport($next);
        $history['header']['elements']['Software Version'] = 'PerfectLum 4.1.7.b2612210_dev';
        $this->sync('HISTORY',[$history]);
        $this->assertDatabaseHas('native_history_task_links',['history_id'=>2,'task_id'=>2]);
        $this->assertDatabaseHas('tasks',['id'=>3,'lastrun'=>0,'nextrun'=>$rows[3]['nextrun']]);
    }

    public function test_compact_pilot_protects_only_acknowledged_never_run_stops_from_later_clocks(): void
    {
        [$rows,$first] = $this->compactConformancePilot();
        DB::table('tasks')->where('id',3)->update(['disabled'=>1,'nextrun'=>0,'sync'=>0]);
        $stop = collect($this->sync('CALTASKS',[])['tasks'])->sole();
        $this->assertTrue($stop['disabled']);
        $this->assertSame(7703,$stop['taskId']);
        $ack = ['nextrun'=>0]+$rows[3];
        $this->assertEmpty($this->sync('CALTASKS',['tasks'=>[$ack]])['tasks'] ?? []);
        $next = $first->addMinutes(8);
        Carbon::setTestNow($next->addSeconds(2)->utc());
        $copy = ['lastrun'=>$next->timestamp]+$ack;
        $pilot = \App\Services\Operations\PerfectLumOnceStop::forStation(Workstation::findOrFail(111));
        $task = \App\Models\Task::findOrFail(3);
        $this->assertTrue($pilot->pendingMirror($task,$copy));
        foreach ([['displayId'=>7002],['taskId'=>7702],['serverTaskId'=>2],['status'=>0],['nextrun'=>10],
            ['lastrun'=>'123x'],['disabled'=>false]] as $change) {
            $this->assertFalse($pilot->pendingMirror($task,$change+$copy));
        }
        $receipt = DB::table('native_task_deliveries')->where('task_id',3);
        $original = (array) $receipt->first();
        foreach ([['observed_at'=>null],['execution_observed_at'=>now()],['last_observed_lastrun'=>1],
            ['payload'=>json_encode(['taskId'=>7702]+$stop)],['payload'=>json_encode(['disabled'=>false]+$stop)]] as $change) {
            $receipt->update($change);
            $this->assertFalse($pilot->pendingMirror($task,$copy));
            $receipt->update(array_intersect_key($original,$change));
        }
        $this->assertEmpty($this->sync('CALTASKS',['tasks'=>[$copy]])['tasks'] ?? []);
        $this->sync('CALTASKS',['tasks'=>[['lastrun'=>$next->timestamp+2,'nextrun'=>0]+$rows[2]]]);
        $report = $this->oemOnceReport($next);
        $report['header']['elements']['Software Version'] = 'PerfectLum 4.1.7.b2612210_dev';
        $this->sync('HISTORY',[$report]);
        $this->sync('CALTASKS',['tasks'=>[$copy]]);
        $this->assertDatabaseHas('native_history_task_links',['history_id'=>2,'task_id'=>2]);
        $this->assertDatabaseHas('tasks',['id'=>2,'lastrun'=>$next->timestamp+2]);
        $this->assertDatabaseHas('tasks',['id'=>3,'disabled'=>1,'lastrun'=>0,'nextrun'=>0,'sync'=>1]);
        $this->assertDatabaseHas('native_task_deliveries',['task_id'=>3,'execution_observed_at'=>null,'last_observed_lastrun'=>0]);
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['off'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['operator'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['wrong display'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['version'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['old task'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['Olorin'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['Chroma'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['duplicate'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['unlinked'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['ambiguous binding'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['pending edit'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['wrong outcome'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['full echo'])]
    public function test_compact_pilot_cannot_send_unproven_corrections(string $kind): void
    {
        [$rows,$first] = $this->compactConformancePilot();
        Carbon::setTestNow($first->addMinutes(8)->utc());
        $echo = ['lastrun'=>now()->timestamp,'nextrun'=>0]+$rows[1];
        if ($kind==='off') config(['perfectlum.execution_pilot'=>[]]);
        if ($kind==='operator') config(['perfectlum.execution_pilot.compact_finish.operator'=>2]);
        if ($kind==='wrong display') config(['perfectlum.execution_pilot.compact_finish.display'=>2111]);
        if ($kind==='old task') config(['perfectlum.execution_pilot.compact_finish.first_task'=>2]);
        if ($kind==='version') DB::table('workstation_preferences')->update(['value'=>'4.0']);
        if ($kind==='Olorin') DB::table('workstations')->update(['app'=>'PerfectLum 4 for Olorin']);
        if ($kind==='Chroma') DB::table('workstations')->update(['app'=>'PerfectChroma']);
        if ($kind==='unlinked') DB::table('native_history_task_links')->update(['task_id'=>null]);
        if ($kind==='ambiguous binding') DB::table('tasks')->where('id',2)->update(['client_id'=>7701]);
        if ($kind==='wrong outcome') DB::table('histories')->update(['result'=>2]);
        if ($kind==='pending edit') DB::table('tasks')->where('id',1)->update(['sync'=>0,'starttime'=>'19:00']);
        if ($kind==='full echo') $echo['status']=0;
        $incoming = $kind==='duplicate' ? [$echo,$echo] : [$echo];
        $out = $this->sync('CALTASKS',['tasks'=>$incoming])['tasks'] ?? [];
        if ($kind==='pending edit') {
            $this->assertLessThanOrEqual(1,count($out));
            if ($out) $this->assertSame('19:00',$out[0]['starttime']);
        } else $this->assertEmpty($out);
    }

    public function test_compact_pilot_api_shows_stopped_execution_and_keeps_measurement_time_separate(): void
    {
        [$rows,$first] = $this->compactConformancePilot();
        $this->dueTaskFixtures();
        foreach ([1=>'17:06',2=>'17:11',3=>'17:12'] as $id=>$time) {
            DB::table('tasks')->where('id',$id)->update(['starttime'=>$time]);
        }
        Schema::table('displays',fn (Blueprint $table) => $table->boolean('active')->default(1));
        Schema::table('users',fn (Blueprint $table) => $table->string('timezone')->default('Europe/Stockholm'));
        config(['perfectlum.calendar_pilot'=>['operators'=>[1],'workstations'=>[111]]]);
        $request = $this->request([]);
        $request->query->replace(['status_scope'=>'all','task_family'=>'caltasks','exclude_calibration'=>'0']);
        $this->app->instance('request',$request);
        $controller = new \App\Http\Controllers\DashboardController;
        $scheduler = collect($controller->api_tasks($request)->getData(true)['data'])->keyBy('id');
        $this->assertSame('Disabled',$scheduler[1]['enabledLabel']);
        $this->assertSame('failed',$scheduler[1]['information']['current']['key']);
        $this->assertSame('Enabled',$scheduler[2]['enabledLabel']);
        $request->query->replace(['start'=>'2026-12-22','end'=>'2026-12-23']);
        $events = collect((new \App\Http\Controllers\CalendarController)->events($request))->keyBy('id');
        $data = $events['history_1']['data'];
        $this->assertSame('Disabled',$data['disabled']);
        $this->assertSame('Failed',$data['statusLabel']);
        $this->assertSame($first->timestamp+2,$data['lastRunTs']);
        $this->assertSame($first->timestamp,$data['historySummary']['performedAtTs']);
        $this->assertDatabaseHas('tasks',['id'=>1,'disabled'=>0,'sync'=>1]);
    }

    public function test_oem_once_wire_same_finish_on_an_independent_display_is_not_a_mirror(): void
    {
        DB::table('displays')->insert(['id'=>1112, 'workstation_id'=>111, 'client_id'=>7002]);
        $receipts = $this->deliverOemOnce([['2026-12-22 17:00', 'con'], ['2026-12-22 17:00', 'con', 1112]]);
        $at = \Carbon\CarbonImmutable::parse('2026-12-22 17:00:29', 'Europe/Stockholm');
        Carbon::setTestNow($at->addSeconds(2)->utc());
        $finish = ['lastrun'=>now()->timestamp, 'nextrun'=>0];
        $this->sync('CALTASKS', ['tasks'=>[$finish + $receipts[1], $finish + $receipts[2]]]);
        $this->sync('HISTORY', [$this->oemOnceReport($at), $this->oemOnceReport($at, 'con', 7002, 3)]);
        $this->assertDatabaseCount('histories', 2);
        foreach ([1=>1111, 2=>1112] as $id => $display) {
            $this->assertDatabaseHas('tasks', ['id'=>$id, 'display_id'=>$display, 'status'=>$id - 1,
                'lastrun'=>$finish['lastrun'], 'nextrun'=>0]);
        }
    }

    private function deliverOnceConformance(string $start, int $clientId): array
    {
        $fields = $this->manualTaskFormFields(['manual_task_group'=>'calibration']);
        $fields += ['tasktype'=>'con', 'scheduletype'=>'1', 'startdate'=>'2026-10-14', 'starttime'=>$start];
        $this->assertSame(1, (new TasksController)->update_task($this->request($fields))->getData(true)['success']);
        $wire = collect($this->sync('CALTASKS', [])['tasks'])->sole();
        $receipt = ['displayId'=>7001, 'serverTaskId'=>$wire['serverTaskId'], 'taskId'=>$clientId,
            'lastrun'=>0, 'nextrun'=>$wire['nextrun'], 'status'=>0];
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[$receipt]])['tasks'] ?? []);
        return $receipt;
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['CALTASKS first'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['HISTORY first'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['repair on empty sync'])]
    public function test_disabled_conformance_keeps_its_own_execution_when_another_task_finishes(string $order): void
    {
        (require database_path('migrations/2026_09_30_000003_create_operations_foundation.php'))->up();
        $daily = $this->deliverDailyConformance('4.0');
        DB::table('settings_names')->where('setting_name', 'schedtype')->update(['setting_value'=>'{"1":"Once","2":"Daily"}']);
        $history = fn ($at, $result) => ['displayid'=>7001, 'type'=>3, 'name'=>'Calibration Conformance (DICOM + CIE D65)',
            'time'=>$at->timestamp + $at->offset, 'result'=>$result, 'isdisabled'=>0,
            'header'=>['elements'=>['Software Version'=>'PerfectLum 4.0', 'Date Report Created'=>$at->format('Y.m.d H:i')]]];

        // The daily task already has its own failed report and exact client Finish.
        $previous = \Carbon\CarbonImmutable::parse('2026-10-14 14:05:59', 'Asia/Jakarta');
        $finish = $previous->addSeconds(2);
        Carbon::setTestNow($finish->utc());
        $daily = ['lastrun'=>$finish->timestamp, 'nextrun'=>$daily['nextrun'] + 86400, 'status'=>1] + $daily;
        $this->sync('CALTASKS', ['tasks'=>[$daily]]);
        $this->sync('HISTORY', [$history($previous, 3)]);
        $firstId = DB::table('histories')->sole()->id;
        $this->assertDatabaseHas('native_history_task_links', ['task_id'=>$daily['serverTaskId'], 'history_id'=>$firstId]);

        Carbon::setTestNow(now()->addMinute());
        $once = $this->deliverOnceConformance('14:10', 7702);
        $inactive = [];
        foreach ([$once, $daily] as $receipt) {
            $id = $receipt['serverTaskId'];
            $saved = (new TasksController)->update_task($this->request($this->disableOnlyFields($id)));
            $this->assertSame(1, $saved->getData(true)['success']);
            $stop = collect($this->sync('CALTASKS', [])['tasks'])->sole();
            $this->assertSame($receipt['taskId'], $stop['taskId']);
            $this->assertTrue($stop['disabled']);
            $ack = ['disabled'=>true, 'nextrun'=>0] + $receipt;
            $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[$ack]])['tasks'] ?? []);
            $this->assertDatabaseHas('tasks', ['id'=>$id, 'sync'=>1, 'disabled'=>1, 'lastrun'=>$receipt['lastrun'], 'status'=>$receipt['status']]);
            $this->assertDatabaseHas('native_task_deliveries', ['task_id'=>$id, 'last_sent_at'=>now(), 'observed_at'=>now()]);
            $inactive[$id] = $ack;
        }

        // PerfectLum mirrors the active report time onto both disabled rows, without its Finish delay.
        $active = $this->deliverOnceConformance('14:15', 7703);
        $at = $previous->addMinutes(11);
        Carbon::setTestNow($at->addSeconds(4)->utc());
        $completed = ['lastrun'=>now()->timestamp, 'nextrun'=>0] + $active;
        $echoes = [$completed];
        if ($order !== 'repair on empty sync') {
            foreach ($inactive as $ack) $echoes[] = ['lastrun'=>$at->timestamp, 'status'=>0] + $ack;
        }
        $report = $history($at, 2);
        if ($order === 'HISTORY first') $this->sync('HISTORY', [$report]);
        $this->sync('CALTASKS', ['tasks'=>$echoes]);
        if ($order !== 'HISTORY first') $this->sync('HISTORY', [$report]);
        $secondId = DB::table('histories')->where('time', $report['time'])->sole()->id;
        $this->assertDatabaseHas('native_history_task_links', ['task_id'=>$active['serverTaskId'], 'history_id'=>$secondId]);

        if ($order === 'repair on empty sync') {
            // Recreate previously accepted display-wide execution data without resending those rows.
            DB::table('tasks')->whereIn('id', array_keys($inactive))->update(['lastrun'=>$at->timestamp, 'status'=>0]);
            DB::table('native_task_deliveries')->whereIn('task_id', array_keys($inactive))->update([
                'last_observed_lastrun'=>$at->timestamp, 'execution_observed_at'=>now(),
            ]);
            $this->assertEmpty($this->sync('CALTASKS', [])['tasks'] ?? []);
        }
        $this->assertDatabaseCount('native_history_task_links', 2);
        $this->assertDatabaseHas('native_history_task_links', ['task_id'=>$daily['serverTaskId'], 'history_id'=>$firstId]);
        $this->assertDatabaseHas('tasks', ['id'=>$active['serverTaskId'], 'lastrun'=>$completed['lastrun'], 'nextrun'=>0, 'status'=>0]);
        $request = $this->request([]);
        $this->app->instance('request', $request);
        foreach ($inactive as $id => $ack) {
            $this->assertDatabaseHas('tasks', ['id'=>$id, 'sync'=>1, 'disabled'=>1, 'nextrun'=>0, 'lastrun'=>$ack['lastrun'], 'status'=>$ack['status']]);
            $this->assertDatabaseHas('native_task_deliveries', ['task_id'=>$id, 'last_observed_lastrun'=>$at->timestamp]);
            $info = (new \App\Http\Controllers\TaskInformationController)->show($request, 'task', $id,
                app(\App\Services\Operations\TaskSyncPresentation::class))->getData(true);
            $this->assertSame('disabled', $info['states']['current']['key']);
            $this->assertNull($info['states']['nextRun']);
            $this->assertSame($at->format('d M Y, H:i:s'), $info['states']['clientLastExecution']);
            $this->assertTrue($info['states']['clientDisplayEcho']);
            if ($id === $daily['serverTaskId']) {
                $this->assertSame($finish->format('d M Y, H:i:s'), $info['states']['lastRunExact']);
                $this->assertSame('failed', $info['states']['execution']['key']);
                $this->assertSame(url('history-reports?history_id='.$firstId), $info['history']['url']);
            } else {
                $this->assertSame('not_run', $info['states']['execution']['key']);
                $this->assertNull($info['states']['lastRun']);
                $this->assertNull($info['history']);
            }
        }

        // Confirm any stop-only response for the completed active task before replay.
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[$completed]])['tasks'] ?? []);
        // A late replay must not poison task time when the receipt already has a newer value.
        DB::table('native_task_deliveries')->whereIn('task_id', array_keys($inactive))
            ->update(['last_observed_lastrun'=>$at->timestamp + 1]);
        $replay = array_map(fn ($ack) => ['lastrun'=>$at->timestamp, 'status'=>0] + $ack, array_values($inactive));
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>$replay])['tasks'] ?? []);
        foreach ($inactive as $id => $ack) {
            $this->assertDatabaseHas('tasks', ['id'=>$id, 'disabled'=>1, 'lastrun'=>$ack['lastrun'], 'status'=>$ack['status']]);
        }

        // A later stop revision cannot inherit a previous revision's diagnostic.
        DB::table('native_task_deliveries')->whereIn('task_id', array_keys($inactive))
            ->update(['last_sent_at'=>now(), 'last_observed_lastrun'=>$at->timestamp]);
        $changed = (new \App\Http\Controllers\TaskInformationController)->show($request, 'task', $daily['serverTaskId'],
            app(\App\Services\Operations\TaskSyncPresentation::class))->getData(true);
        $this->assertArrayNotHasKey('clientDisplayEcho', $changed['states']);
    }

    private function disableOnlyFields(int $id): array
    {
        $edit = $this->manualTaskFormFields(['id' => $id, 'manual_task_group' => 'calibration']);
        $this->assertSame('0', $edit['disabletask']);
        return ['id' => $edit['id'], 'task_action' => 'disable', 'disable_version' => $edit['disable_version']];
    }

    public function test_disable_only_preserves_a_new_execution_but_rejects_a_changed_schedule(): void
    {
        $receipt = $this->deliverDailyConformance();
        $id = $receipt['serverTaskId'];
        $action = $this->disableOnlyFields($id);
        $controller = new TasksController;
        DB::table('tasks')->where('id', $id)->update(['daysofweek' => '1;2;3;4;5']);
        $this->assertSame(409, $controller->update_task($this->request($action))->getStatusCode());
        $this->assertDatabaseHas('tasks', ['id' => $id, 'disabled' => 0, 'daysofweek' => '1;2;3;4;5']);

        $action = $this->disableOnlyFields($id);
        DB::table('tasks')->where('id', $id)->update(['lastrun' => now()->timestamp, 'status' => 1, 'nextrun' => now()->addDay()->timestamp]);
        $this->assertSame(1, $controller->update_task($this->request($action))->getData(true)['success']);
        $this->assertDatabaseHas('tasks', ['id' => $id, 'disabled' => 1, 'sync' => 0, 'nextrun' => 0,
            'daysofweek' => '1;2;3;4;5', 'status' => 1, 'lastrun' => now()->timestamp]);
    }

    public function test_disable_only_cannot_bypass_creation_edit_or_reactivation_date_validation(): void
    {
        $id = $this->deliverDailyConformance()['serverTaskId'];
        Carbon::setTestNow('2026-10-15 07:00:00 UTC');
        $action = $this->disableOnlyFields($id);
        $save = fn (array $fields) => (new TasksController)->update_task($this->request($fields))->getStatusCode();
        $this->assertSame(422, $save(array_replace($action, ['id' => 0])));
        $this->assertSame(422, $save($action + ['startdate' => '2026-10-10', 'dailytask' => 2]));
        $fields = ['tasktype' => 'con', 'scheduletype' => '2', 'manual_task_group' => 'calibration', 'displays' => '1111',
            'startdate' => '2026-10-14', 'starttime' => '11:00', 'dailytask' => '2'];
        $this->assertSame(422, $save(['id' => 0, 'disabletask' => 1] + $fields));
        $this->assertSame(422, $save(['id' => $id, 'disabletask' => 1] + $fields));
        $this->assertSame(200, $save($action));
        $this->assertSame(422, $save(['id' => $id, 'disabletask' => 0] + $fields));
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', ['id' => $id, 'disabled' => 1, 'starttime' => '14:05', 'daysofweek' => '1;2;3;4;5;6;7']);
    }

    public function test_disable_only_rechecks_access_product_and_policy_after_the_editor_opens(): void
    {
        $id = $this->deliverDailyConformance()['serverTaskId'];
        $action = $this->disableOnlyFields($id);
        $controller = new TasksController;
        foreach ([2, 4] as $unauthorizedUser) {
            $request = $this->request($action);
            $request->session()->put('id', $unauthorizedUser);
            $this->assertSame(403, $controller->update_task($request)->getStatusCode());
        }
        DB::table('workstations')->where('id', 111)->update(['app' => 'PerfectChroma']);
        $this->assertArrayNotHasKey('disable_version', $this->manualTaskFormFields(['id' => $id]));
        $this->assertSame(403, $controller->update_task($this->request($action))->getStatusCode());
        DB::table('workstations')->where('id', 111)->update(['app' => 'PerfectLum']);
        Schema::table('operations_native_schedule_targets', function (Blueprint $table) {
            foreach (['display_id', 'workstation_id', 'facility_id', 'policy_id', 'policy_version'] as $field) $table->integer($field);
        });
        DB::table('operations_native_schedule_targets')->insert(['task_id' => $id, 'state' => 'observed',
            'display_id' => 1111, 'workstation_id' => 111, 'facility_id' => 1, 'policy_id' => 12, 'policy_version' => 1]);
        $this->assertSame(409, $controller->update_task($this->request($action))->getStatusCode());
        $this->assertDatabaseHas('tasks', ['id' => $id, 'disabled' => 0, 'sync' => 1]);
    }

    public function test_history_retry_is_bound_to_one_task_and_updates_only_its_result(): void {
        $this->catalog(); $this->saveTask(); $this->saveTask();
        $history=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $this->sync('HISTORY',[$history]);
        $before=DB::table('tasks')->orderBy('id')->get()->toArray();
        $this->sync('HISTORY',[$history]);
        $this->assertEquals($before,DB::table('tasks')->orderBy('id')->get()->toArray());
        $this->assertSame(1,DB::table('tasks')->where('lastrun','>',0)->count());
        $this->assertSame(1,DB::table('native_history_task_links')->count());
        $history['result']=3; $this->sync('HISTORY',[$history]);
        $this->assertSame(1,DB::table('tasks')->where('status',1)->count());
        $this->assertSame(1,DB::table('tasks')->where('lastrun',0)->count());
        $this->assertSame(1,DB::table('histories')->count());
    }
    public function test_history_ordering_does_not_hide_newest_result_in_either_direction(): void {
        $h=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $new=$h; $new['time']+=20; $new['result']=3;
        $this->sync('HISTORY',[$new]); $this->sync('HISTORY',[$h]);
        $this->assertSame(2,(int)DB::table('displays')->where('id',1111)->value('status'));
        $pass=$h; $pass['time']+=40; $this->sync('HISTORY',[$pass]);
        $this->sync('HISTORY',[$new]);
        $this->assertSame(1,(int)DB::table('displays')->where('id',1111)->value('status'));
        $equal=$pass; $equal['name']='TG18-QC QA Test — second run'; $equal['result']=3;
        $this->sync('HISTORY',[$equal]); $this->sync('HISTORY',[$pass]);
        $this->assertSame(2,(int)DB::table('displays')->where('id',1111)->value('status'));
        $disabled=$pass; $disabled['time']+=60; $disabled['isdisabled']=1;
        $this->sync('HISTORY',[$disabled]);
        $this->assertSame(2,(int)DB::table('displays')->where('id',1111)->value('status'));
    }
    public function test_unexecuted_task_never_has_success_status(): void {
        $this->catalog(); $this->saveTask(); $task=\App\Models\Task::first();
        $this->assertStringContainsString('Awaiting sync',$task->status_text);
        $status=new \ReflectionMethod(\App\Http\Controllers\DashboardController::class,'resolveSchedulerStatus');
        $r=(object)['record_type'=>'task','lastrun'=>0,'status'=>0,'sync'=>0];
        $this->assertSame('Awaiting sync',$status->invoke(new \App\Http\Controllers\DashboardController,$r,now()->addDay()->timestamp,false)['label']);
        $r->sync=1;
        $this->assertSame('Not run',$status->invoke(new \App\Http\Controllers\DashboardController,$r,now()->addDay()->timestamp,false)['label']);
        $r->disabled=1;
        $this->assertSame('Disabled',$status->invoke(new \App\Http\Controllers\DashboardController,$r,0,false)['label']);
    }

    public function test_managed_policy_keeps_explicit_conflict_handling_after_delivery(): void {
        $this->catalog(); $this->saveTask(); $wire=$this->sync('CALTASKS',[])['tasks'][0];
        DB::table('operations_native_schedule_targets')->insert(['task_id'=>$wire['serverTaskId'],'state'=>'sent_unconfirmed']);
        $stale=$wire; $stale['starttime']='13:00';
        $this->sync('CALTASKS',['tasks'=>[$stale]]);
        $this->assertSame('sent_unconfirmed',DB::table('operations_native_schedule_targets')->value('state'));
        $this->sync('CALTASKS',['tasks'=>[$wire]]);
        $this->sync('CALTASKS',['tasks'=>[$stale]]);
        $this->assertSame('conflict',DB::table('operations_native_schedule_targets')->value('state'));
        $this->assertSame('14:00',DB::table('tasks')->value('starttime'));
        $this->assertSame(1,(int)DB::table('tasks')->value('sync'),'A managed conflict requires the existing explicit reapply flow.');
    }
    public function test_client_postponement_before_first_echo_is_not_reset_and_once_execution_is_visible(): void {
        $this->catalog(); $this->saveTask(); $wire=$this->sync('CALTASKS',[])['tasks'][0];
        $echo=['displayId'=>7001,'serverTaskId'=>$wire['serverTaskId'],'taskId'=>7701,'nextrun'=>$wire['nextrun']+600,'lastrun'=>0];
        $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame(1,(int)DB::table('tasks')->value('sync'));
        $this->assertSame($echo['nextrun'],(int)DB::table('tasks')->value('nextrun'));
        $controller=new \App\Http\Controllers\DashboardController;
        $method=new \ReflectionMethod($controller,'formatSchedulerLastExecutionAt');
        $row=(object)['record_type'=>'task','schedule_type_id'=>1,'lastrun'=>1791961200,'fac_timezone'=>'Asia/Jakarta'];
        $this->assertSame('14 Oct 2026 14:00',$method->invoke($controller,$row));
        $status=new \ReflectionMethod($controller,'resolveSchedulerStatus');
        $row->lastrun=0; $row->sync=0; $row->delivery_sent_at=now();
        $this->assertSame('Sent · unconfirmed',$status->invoke($controller,$row,0,false)['label']);
    }

    public function test_edit_form_shows_a_postponed_weekly_run_separately_from_its_start_time(): void
    {
        Carbon::setTestNow('2026-12-02 15:58:03 UTC');
        DB::table('facilities')->where('id', 1)->update(['timezone' => 'Europe/Helsinki']);
        DB::table('schedule_types')->insert(['client_id' => 3, 'title' => 'Weekly']);
        $report = [
            'taskId' => 1, 'displayId' => 7001, 'type' => 'dtp', 'schtype' => 3,
            'startdate' => '2026.12.01', 'starttime' => '17:56', 'daysofweek' => '3', 'everynweek' => 1,
            'disabled' => false, 'lastrun' => 0,
            'nextrun' => Carbon::parse('2026-12-02 17:56:00', 'Europe/Helsinki')->timestamp,
        ];
        $this->sync('CALTASKS', ['tasks' => [$report]]);
        $id = DB::table('tasks')->where('client_id', 1)->value('id');
        $form = fn () => (new TasksController)->edit_task($this->request(['id' => $id]))->getData(true)['content'];
        $this->assertStringContainsString('datetime="2026-12-02T17:56:00+02:00"', $form());

        $report['nextrun'] = '1796230670';
        $this->sync('CALTASKS', ['tasks' => [$report]]);
        $html = $form();
        $this->assertStringContainsString('datetime="2026-12-02T18:57:50+02:00">02 Dec 2026 18:57</time>', $html);
        $this->assertStringContainsString('Reported by the desktop client', $html);
        $this->assertMatchesRegularExpression('/<input(?=[^>]*name="starttime")(?=[^>]*value="17:56")[^>]*>/', $html);
        $this->assertDatabaseHas('tasks', ['id' => $id, 'starttime' => '17:56', 'nextrun' => 1796230670]);

        foreach ([['disabled' => 1], ['sync' => 0], ['nextrun' => 0]] as $override) {
            DB::table('tasks')->where('id', $id)->update(array_replace(['disabled' => 0, 'sync' => 1, 'nextrun' => 1796230670], $override));
            $this->assertStringNotContainsString('data-reported-next-run', $form());
        }
    }

    public function test_new_server_task_does_not_inherit_an_execution_from_before_its_creation(): void {
        $this->catalog(); $this->saveTask(['starttime'=>'14:10']);
        $wire=$this->sync('CALTASKS',[])['tasks'][0];
        $echo=['displayId'=>7001,'serverTaskId'=>$wire['serverTaskId'],'taskId'=>7701,
            'nextrun'=>$wire['nextrun'],'lastrun'=>now()->subMinutes(10)->timestamp,'status'=>0];
        $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $task=\App\Models\Task::findOrFail($wire['serverTaskId']);
        $this->assertSame(1,(int)$task->sync);
        $this->assertSame(0,(int)$task->lastrun);
        $this->assertSame($wire['nextrun'],(int)$task->nextrun);
        $info=(new \App\Http\Controllers\TaskInformationController)->show($this->request([]),'task',$task->id,app(\App\Services\Operations\TaskSyncPresentation::class))->getData(true);
        $this->assertSame('not_run',$info['states']['execution']['key']);
        $this->assertNull($info['history']);
        Carbon::setTestNow(now()->addMinutes(11));
        $echo['lastrun']=now()->timestamp; $echo['nextrun']=0;
        $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame($echo['lastrun'],(int)$task->fresh()->lastrun);
        $this->assertSame(0,(int)$task->fresh()->nextrun);
    }

    public function test_legacy_lum_first_receipt_and_measurement_are_distinct_on_every_task_surface(): void
    {
        (require database_path('migrations/2026_09_30_000003_create_operations_foundation.php'))->up();
        Schema::table('workstations', fn (Blueprint $table) => $table->string('app')->default('PerfectLum'));
        DB::table('workstation_preferences')->where('name', 'appversion')->update(['value'=>'4.0']);
        $this->dueTaskFixtures();
        $this->catalog(111, '{"cal":"Calibration"}');
        $this->assertSame(1, $this->saveTask(['tasktype'=>'cal', 'starttime'=>'14:05'])->getData(true)['success']);
        $wire = collect($this->sync('CALTASKS', [])['tasks'])->sole();
        $id = $wire['serverTaskId'];
        $old = ['displayId'=>7001, 'serverTaskId'=>$id, 'taskId'=>7701, 'status'=>1,
            'lastrun'=>now()->subHour()->timestamp, 'nextrun'=>$wire['nextrun']+60];
        // Before Scheduler opens, the client can confirm with no Last Execution.
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[['lastrun'=>0] + $old]])['tasks'] ?? []);
        $this->assertSame(0, DB::table('operations_events')->where('event_type', 'task.previous_display_run')->count());
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[$old]])['tasks'] ?? []);
        $this->assertSame($old['nextrun'], (int) DB::table('tasks')->sole()->nextrun);
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[$old]])['tasks'] ?? []);
        $this->assertSame(1, DB::table('operations_events')->where('event_type', 'task.previous_display_run')->count());
        $this->assertNull(DB::table('native_task_deliveries')->sole()->execution_observed_at);
        $this->assertSame(0, (int) DB::table('tasks')->sole()->lastrun);
        $controller = new \App\Http\Controllers\DashboardController;
        $scheduler = function () use ($controller) {
            $r = $this->request([]);
            $r->query->replace(['status_scope'=>'all', 'task_family'=>'caltasks', 'exclude_calibration'=>'0']);
            return collect($controller->api_tasks($r)->getData(true)['data'])->sole();
        };
        $details = fn () => (new \App\Http\Controllers\TaskInformationController)->show($this->request([]), 'task', $id,
            app(\App\Services\Operations\TaskSyncPresentation::class))->getData(true)['states'];
        $this->assertSame('Scheduled', $scheduler()['status']);
        Carbon::setTestNow(now()->addMinutes(6));
        $this->assertSame('awaiting', $details()['current']['key']);
        $this->assertNull($details()['lastRun']);
        $this->assertSame('14 Oct 2026, 13:00:00', $details()['clientLastExecution']);
        $this->assertSame('Awaiting result', $scheduler()['status']);
        $this->assertFalse($scheduler()['isOverdue']);
        $this->assertSame('Awaiting result', $controller->api_calibration_tasks($this->request([]))->getData(true)['data'][0]['statusLabel']);
        $due = $controller->api_due_tasks($this->request([]))->getData(true)['data'][0];
        $this->assertSame('Awaiting result', $due['status']);
        $this->assertFalse($due['isPast']);
        DB::table('workstations')->where('id', 111)->update(['app'=>'PerfectChroma']);
        $this->assertSame('Overdue', $scheduler()['status']);
        $this->assertSame('due', $details()['current']['key']);
        $this->assertArrayNotHasKey('clientLastExecution', $details());
        DB::table('workstations')->where('id', 111)->update(['app'=>'PerfectLum']);
        Carbon::setTestNow(now()->addSeconds(1199));
        $this->assertSame('Awaiting result', $scheduler()['status']);
        Carbon::setTestNow(now()->addSecond());
        $this->assertSame('Overdue', $scheduler()['status']);
        $run = ['lastrun'=>now()->subSeconds(7)->timestamp, 'nextrun'=>0, 'status'=>0] + $old;
        $this->sync('CALTASKS', ['tasks'=>[$run]]);
        $this->assertSame('Completed', $scheduler()['status']);
        $this->assertSame('14 Oct 2026, 14:25:53', $details()['lastRunExact']);
        $this->assertArrayNotHasKey('clientLastExecution', $details());
        $this->assertSame($run['lastrun'], (int) DB::table('tasks')->sole()->lastrun);
    }

    public function test_replayed_client_tombstone_cannot_delete_a_new_server_task_reusing_its_local_id(): void {
        $this->catalog();
        $old=DB::table('tasks')->insertGetId(['display_id'=>1111,'client_id'=>7701,'type'=>'dtp','schtype'=>1,
            'startdate'=>'2026-10-13','starttime'=>'14:00','deleted'=>1,'sync'=>0,'created_at'=>now()->subDay(),'updated_at'=>now()]);
        $this->saveTask(['starttime'=>'14:10']);
        $first=$this->sync('CALTASKS',[])['tasks'];
        $this->assertCount(2,$first);
        $this->assertSame(7701,$first[0]['taskId']);
        $wire=$first[1];
        $echo=['displayId'=>7001,'serverTaskId'=>$wire['serverTaskId'],'taskId'=>7701,'nextrun'=>$wire['nextrun'],'lastrun'=>0];
        $reply=$this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertEmpty($reply['tasks']??[],'The old client-only tombstone must not target a reused ID.');
        $this->assertEmpty($this->sync('CALTASKS',[])['tasks']??[],'Persisted identity must protect the new task on later compact/empty syncs.');
        $this->assertSame(1,(int)DB::table('tasks')->where('id',$wire['serverTaskId'])->value('sync'));
        $this->assertNull(DB::table('native_task_deliveries')->where('task_id',$old)->value('observed_at'),'Do not invent a deletion acknowledgement.');
    }

    public function test_task_completion_echo_before_history_can_link_report_without_rewinding_completion_time(): void {
        $this->catalog(); $this->saveTask(); $wire=$this->sync('CALTASKS',[])['tasks'][0];
        $h=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $h['time']=now()->addMinutes(2)->timestamp; $h['result']=3;
        $echo=['displayId'=>7001,'serverTaskId'=>$wire['serverTaskId'],'taskId'=>7701,'nextrun'=>0,'lastrun'=>$h['time']+2,'status'=>0];
        $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->sync('HISTORY',[$h]);
        $this->assertSame($wire['serverTaskId'],DB::table('native_history_task_links')->value('task_id'));
        $this->assertSame($h['time']+2,(int)DB::table('tasks')->value('lastrun'));
        $this->assertSame(1,(int)DB::table('tasks')->value('status'),'Measured failure must override a compact task echo default.');
        $this->sync('HISTORY',[$h]);
        $this->assertSame(1,DB::table('histories')->count());
        $this->assertSame(1,DB::table('native_history_task_links')->count());
        $this->assertSame($h['time']+2,(int)DB::table('tasks')->value('lastrun'));
    }

    public function test_history_does_not_guess_between_two_nearby_task_completion_echoes(): void {
        $this->catalog(); $this->saveTask(); $this->saveTask(); $wires=$this->sync('CALTASKS',[])['tasks'];
        $h=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0]; $h['time']=now()->addMinutes(2)->timestamp;
        $echoes=array_map(fn($wire)=>['displayId'=>7001,'serverTaskId'=>$wire['serverTaskId'],'taskId'=>7700+$wire['serverTaskId'],'nextrun'=>0,'lastrun'=>$h['time']+2,'status'=>0],$wires);
        $this->sync('CALTASKS',['tasks'=>$echoes]); $this->sync('HISTORY',[$h]);
        $this->assertNull(DB::table('native_history_task_links')->value('task_id'));
    }

    public function test_native_display_wide_last_run_does_not_rewrite_an_already_completed_once_task(): void {
        $this->catalog(); $this->saveTask(); $old=$this->sync('CALTASKS',[])['tasks'][0];
        $h=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $h['time']=now()->addSeconds(20)->timestamp;
        $oldEcho=['displayId'=>7001,'serverTaskId'=>$old['serverTaskId'],'taskId'=>7701,'nextrun'=>0,'lastrun'=>$h['time']+2];
        $this->sync('CALTASKS',['tasks'=>[$oldEcho]]); $this->sync('HISTORY',[$h]);
        Carbon::setTestNow(now()->addMinute());
        $this->saveTask(['starttime'=>'14:02']); $new=$this->sync('CALTASKS',['tasks'=>[$oldEcho]])['tasks'][0];
        $next=$h; $next['time']=now()->addMinutes(2)->timestamp;
        $mirror=$oldEcho; $mirror['lastrun']=$next['time'];
        $newEcho=['displayId'=>7001,'serverTaskId'=>$new['serverTaskId'],'taskId'=>7702,'nextrun'=>0,'lastrun'=>$next['time']+2];
        $this->sync('CALTASKS',['tasks'=>[$mirror,$newEcho]]); $this->sync('HISTORY',[$next]);
        $this->assertSame($h['time']+2,(int)DB::table('tasks')->where('id',$old['serverTaskId'])->value('lastrun'));
        $this->assertSame($next['time']+2,(int)DB::table('tasks')->where('id',$new['serverTaskId'])->value('lastrun'));
        $historyId=DB::table('histories')->where('time',$next['time'])->value('id');
        $this->assertSame($new['serverTaskId'],DB::table('native_history_task_links')->where('history_id',$historyId)->value('task_id'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('manualRunSyncOrder')]
    public function test_later_manual_history_cannot_replace_a_finished_once_task(bool $historyFirst): void {
        $this->catalog(); $this->saveTask(); $wire=$this->sync('CALTASKS',[])['tasks'][0];
        $h=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $h['time']=now()->addSeconds(20)->timestamp; $h['result']=3;
        $echo=['displayId'=>7001,'serverTaskId'=>$wire['serverTaskId'],'taskId'=>7701,'nextrun'=>0,'lastrun'=>$h['time']+2,'status'=>1];
        $this->sync('CALTASKS',['tasks'=>[$echo]]); $this->sync('HISTORY',[$h]);
        $originalHistory=DB::table('histories')->where('time',$h['time'])->value('id');
        $next=$h; $next['time']+=300; $next['result']=2;
        $mirror=$echo; $mirror['lastrun']=$next['time']+2; $mirror['status']=0;
        if ($historyFirst) $this->sync('HISTORY',[$next]);
        $this->sync('CALTASKS',['tasks'=>[$mirror]]);
        if (!$historyFirst) $this->sync('HISTORY',[$next]);
        $this->sync('HISTORY',[$next]); // Replayed report must remain unassigned too.
        $task=\App\Models\Task::findOrFail($wire['serverTaskId']);
        $this->assertSame(1,(int)$task->status);
        $this->assertSame($h['time']+2,(int)$task->lastrun);
        $this->assertSame(0,(int)$task->nextrun);
        $this->assertSame($task->id,DB::table('native_history_task_links')->where('history_id',$originalHistory)->value('task_id'));
        $newHistory=DB::table('histories')->where('time',$next['time'])->value('id');
        $this->assertNotNull($newHistory);
        $this->assertNull(DB::table('native_history_task_links')->where('history_id',$newHistory)->value('task_id'));
        $this->assertSame(2,DB::table('histories')->count());
    }

    public static function manualRunSyncOrder(): array { return [[true],[false]]; }

    public function test_matching_echo_can_reconcile_one_existing_unassigned_report_without_consuming_old_history(): void {
        $this->catalog(); $this->saveTask(); $wire=$this->sync('CALTASKS',[])['tasks'][0];
        $h=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0]; $h['time']=now()->addMinutes(2)->timestamp;
        $echo=['displayId'=>7001,'serverTaskId'=>$wire['serverTaskId'],'taskId'=>7701,'nextrun'=>0,'lastrun'=>$h['time']+2];
        $this->sync('CALTASKS',['tasks'=>[$echo]]); $this->sync('HISTORY',[$h]);
        DB::table('native_history_task_links')->update(['task_id'=>null]); // State observed before the matching fix.
        $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame($wire['serverTaskId'],DB::table('native_history_task_links')->value('task_id'));
        $this->assertSame($h['time']+2,(int)DB::table('tasks')->value('lastrun'));
        $this->assertSame(1,DB::table('histories')->count());
    }

    public function test_old_task_status_echo_cannot_erase_a_recorded_failure(): void {
        $this->catalog(); $this->saveTask(); $wire=$this->sync('CALTASKS',[])['tasks'][0];
        $this->sync('CALTASKS',['tasks'=>[$wire]]);
        $h=json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'),true)['HISTORY'][0];
        $h['result']=3; $this->sync('HISTORY',[$h]);
        $echo=['displayId'=>7001,'serverTaskId'=>$wire['serverTaskId'],'taskId'=>7701,'nextrun'=>0,'lastrun'=>$h['time'],'status'=>0];
        $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame(1,(int)DB::table('tasks')->value('status'));
        $this->assertSame(2,(int)DB::table('displays')->where('id',1111)->value('status'));
    }


    public function test_task_information_separates_due_delivery_and_failed_result_in_facility_time(): void {
        $this->catalog(); $this->saveTask();
        $id = (int) DB::table('tasks')->value('id');
        $now = now()->toImmutable();
        DB::table('tasks')->where('id', $id)->update([
            'created_at' => $now->subHours(2),
            'lastrun' => $now->subHour()->timestamp,
            'nextrun' => $now->subMinutes(20)->timestamp,
            'status' => 1,
            'sync' => 0,
        ]);
        $this->sync('CALTASKS',[]);
        $payload = (new \App\Http\Controllers\TaskInformationController)->show($this->request([]),'task',$id,app(\App\Services\Operations\TaskSyncPresentation::class))->getData(true);
        $this->assertSame('due',$payload['states']['schedule']['key']);
        $this->assertSame('sent',$payload['states']['delivery']['key']);
        $this->assertSame('failed',$payload['states']['execution']['key']);
        $this->assertSame('Asia/Jakarta',$payload['states']['timezone']);
        $this->assertNotNull($payload['lastSent']);
        $this->assertNull($payload['history']);
        $this->assertArrayNotHasKey('payload',$payload);
    }

    public function test_task_information_decodes_linked_report_in_facility_time_before_formatting_for_viewer(): void {
        $this->catalog(); $this->saveTask();
        $taskId = (int) DB::table('tasks')->value('id');
        $history = json_decode(file_get_contents(__DIR__.'/../Fixtures/tg18-qc-simulated-history.json'), true)['HISTORY'][0];
        $history['time'] = Carbon::parse('2026-10-14 14:00:10', 'UTC')->timestamp;
        $history['header']['elements']['Software Version'] = 'PerfectLum 4.1.20.r2610123';
        $history['header']['elements']['Date Report Created'] = '2026.10.14 14:00';
        $this->sync('HISTORY', [$history]);

        $request = $this->request([]);
        $this->app->instance('request', $request);
        $controller = new \App\Http\Controllers\TaskInformationController;
        $presentation = app(\App\Services\Operations\TaskSyncPresentation::class);
        $reportAt = fn () => $controller->show($request, 'task', $taskId, $presentation)->getData(true)['history']['at'];
        $this->assertSame('14 Oct 2026, 14:00', $reportAt());

        // Simulate the same report stored before wall-clock normalization.
        DB::table('histories')->update(['time' => $history['time']]);
        $this->assertSame('14 Oct 2026, 14:00', $reportAt());
        $request->session()->put('id', 3); // Super user with UTC viewer clock.
        $this->assertSame('14 Oct 2026, 07:00', $reportAt());
        $this->assertSame($history['time'], (int) DB::table('histories')->value('time'));
    }

    public function test_task_information_enforces_persisted_facility_role_even_with_stale_super_session(): void {
        $this->catalog(); $this->saveTask(); $id=(int)DB::table('tasks')->value('id');
        $controller = new \App\Http\Controllers\TaskInformationController;
        $request=$this->request([]); $request->session()->put(['id'=>2,'role'=>'super']);
        try { $controller->show($request,'task',$id,app(\App\Services\Operations\TaskSyncPresentation::class)); $this->fail('Foreign task exposed'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(404,$e->getStatusCode()); }
        $request->session()->put('id',3);
        $this->assertSame($id,$controller->show($request,'task',$id,app(\App\Services\Operations\TaskSyncPresentation::class))->getData(true)['id']);
        DB::table('tasks')->where('id',$id)->update(['deleted'=>1]);
        try { $controller->show($request,'task',$id,app(\App\Services\Operations\TaskSyncPresentation::class)); $this->fail('Deleted task exposed'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(404,$e->getStatusCode()); }
    }

    public function test_presentation_does_not_invent_confirmation_or_success_for_unexecuted_and_disabled_tasks(): void {
        $service=app(\App\Services\Operations\TaskSyncPresentation::class);
        $row=(object)['sync'=>1,'status'=>0,'lastrun'=>0,'nextrun'=>0,'disabled'=>1,'fac_timezone'=>'Asia/Jakarta'];
        $state=$service->states($row);
        $this->assertSame('no_pending',$state['delivery']['key']);
        $this->assertSame('not_run',$state['execution']['key']);
        $this->assertSame('disabled',$state['schedule']['key']);
        $row->delivery_observed_at='2026-10-14 07:00:00';
        $this->assertSame('reported',$service->states($row)['delivery']['key']);
        $row->sync=0; $row->delivery_sent_at='2026-10-14 06:59:00';
        $this->assertSame('pending',$service->states($row)['delivery']['key']);
        $row->sync=1;
        $row->record_type='qa_task'; $row->lastrun='2026-10-13'; $row->status=2;
        $this->assertSame('error',$service->states($row)['execution']['key']);
        $this->assertSame('13 Oct 2026 · time not reported',$service->states($row)['lastRun']);
    }

    public function test_client_omitting_activation_remains_unknown_until_explicit_server_choice(): void {
        $this->catalog();
        $echo=['taskId'=>7701,'displayId'=>7001,'type'=>'tqq','schtype'=>0,'startdate'=>'2026.10.14','starttime'=>'14:00','nextrun'=>0,'lastrun'=>0,'deleted'=>0];
        $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $row=DB::table('tasks')->first(); $this->assertNotNull($row);
        $this->assertSame(0,(int)$row->activation_known);
        $service=app(\App\Services\Operations\TaskSyncPresentation::class);
        $this->assertSame('activation_unknown',$service->states($row)['schedule']['key']);
        $this->assertNull($service->states($row)['nextRun']);
        $modal=(new TasksController)->edit_task($this->request(['id'=>$row->id]))->getData(true)['content'];
        $this->assertStringContainsString('name="activation_choice"',$modal);
        try { $this->saveTask(['id'=>$row->id]); $this->fail('Unknown activation silently enabled'); }
        catch (\Illuminate\Validation\ValidationException $e) { $this->assertArrayHasKey('activation_choice',$e->errors()); }
        $this->assertSame(1,$this->saveTask(['id'=>$row->id,'activation_choice'=>'disabled'])->getData(true)['success']);
        $wire=$this->sync('CALTASKS',[])['tasks'][0]; $this->assertTrue($wire['disabled']);
        $this->assertSame(1,(int)DB::table('tasks')->value('activation_known'));
        $echo['nextrun']=0; $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame('disabled',$service->states(DB::table('tasks')->first())['schedule']['key']);
        $this->saveTask(['id'=>$row->id,'disabletask'=>0]);
        $replacement=$this->sync('CALTASKS',['tasks'=>[$echo]])['tasks'];
        $this->assertSame(1,DB::table('tasks')->count());
        $this->assertSame(1,$replacement[0]['deleted']);
        $this->assertFalse($replacement[1]['disabled']);
        $this->assertSame($row->id,$replacement[1]['serverTaskId']);
    }

    public function test_explicit_client_activation_booleans_are_preserved_without_guessing_zero_next_run(): void {
        $echo=['taskId'=>7701,'displayId'=>7001,'type'=>'tqq','schtype'=>0,'startdate'=>'2026.10.14','starttime'=>'14:00','nextrun'=>0,'lastrun'=>0,'deleted'=>0,'disabled'=>'true'];
        $this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame(1,(int)DB::table('tasks')->value('disabled'));
        $this->assertSame(1,(int)DB::table('tasks')->value('activation_known'));
        $echo['disabled']='false';$this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame(0,(int)DB::table('tasks')->value('disabled'));
        $this->assertSame(1,(int)DB::table('tasks')->value('activation_known'));
        unset($echo['disabled']);$this->sync('CALTASKS',['tasks'=>[$echo]]);
        $this->assertSame(0,(int)DB::table('tasks')->value('activation_known'));
    }

    private function dueTaskFixtures(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('fullname')->nullable(); $t->string('name')->nullable(); $t->string('email')->nullable();
        });
        Schema::create('qa_tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('name'); $t->string('freq')->default('Daily');
            $t->bigInteger('nextdate'); $t->date('lastrundate')->nullable(); $t->integer('taskStatus')->default(0);
            $t->boolean('sync')->default(true); $t->boolean('deleted')->default(false); $t->timestamps(); $t->softDeletes();
        });
        DB::table('task_types')->insert(['key'=>'cal','title'=>'Calibration','client_id'=>1,'ord'=>1,'status'=>1]);
        DB::table('schedule_types')->insert(['client_id'=>7,'title'=>'Annually']);
        DB::table('workstations')->where('id', 111)->update(['last_connected'=>now()]);
    }

    #[\PHPUnit\Framework\Attributes\TestWith([2, 'completed'])]
    #[\PHPUnit\Framework\Attributes\TestWith([3, 'failed'])]
    public function test_manual_web_once_calibration_links_the_dicom_report_saved_before_finish(int $result, string $execution): void
    {
        Schema::table('workstations', fn (Blueprint $table) => $table->string('app')->default('PerfectLum'));
        DB::table('displays')->insert(['id'=>1112, 'workstation_id'=>111, 'client_id'=>7002]);
        DB::table('task_types')->insert(['key'=>'cal', 'title'=>'Calibration', 'client_id'=>0, 'ord'=>1, 'status'=>1]);
        $this->catalog(111, '{"cal":"Calibration"}');
        DB::table('settings_names')->insert(['workstation_id'=>111, 'setting_name'=>'schedtype', 'setting_value'=>'{"1":"Once"}']);

        $fields = $this->manualTaskFormFields(['manual_task_group'=>'calibration', 'displays'=>[1111]]);
        $fields += ['tasktype'=>'cal', 'scheduletype'=>'1', 'startdate'=>'2026-10-14', 'starttime'=>'14:05'];
        $this->assertSame(1, (new TasksController)->update_task($this->request($fields))->getData(true)['success']);
        $task = DB::table('tasks')->sole();
        $this->assertSame(1111, (int) $task->display_id);
        $this->assertSame(1, (int) $task->schtype);
        $wire = collect($this->sync('CALTASKS', [])['tasks'])->sole();
        $this->assertSame('cal', $wire['type']);
        $this->assertSame(7001, $wire['displayId']);
        $this->assertSame($task->id, $wire['serverTaskId']);

        // The operator clicks Finish 20 seconds after the report was saved, across a minute boundary.
        Carbon::setTestNow('2026-10-14 07:07:10 UTC');
        $echo = array_replace($wire, ['taskId'=>7701, 'lastrun'=>now()->timestamp, 'nextrun'=>0, 'status'=>0]);
        $history = ['displayid'=>7001, 'type'=>2, 'name'=>'Calibration (DICOM)', 'result'=>$result,
            'time'=>now()->subSeconds(20)->timestamp, 'isdisabled'=>0];
        $this->sync('CALTASKS', ['tasks'=>[$echo]]);
        $this->sync('HISTORY', [$history]);
        // A later compact sync reconciles the delayed report without resending the completed task.
        $this->assertEmpty($this->sync('CALTASKS', [])['tasks'] ?? []);
        $report = DB::table('histories')->sole();
        $this->assertSame(1111, (int) $report->display_id);
        $this->assertSame($task->id, DB::table('native_history_task_links')->sole()->task_id);

        $this->sync('HISTORY', [$history]);
        $this->assertEmpty($this->sync('CALTASKS', ['tasks'=>[$echo]])['tasks'] ?? []);
        $this->assertSame($report->id, DB::table('histories')->sole()->id);
        $this->assertSame($report->id, DB::table('native_history_task_links')->sole()->history_id);
        $completed = DB::table('tasks')->sole();
        $this->assertSame($echo['lastrun'], (int) $completed->lastrun);
        $this->assertSame(0, (int) $completed->nextrun);

        $request = $this->request([]);
        $this->app->instance('request', $request);
        $details = (new \App\Http\Controllers\TaskInformationController)->show($request, 'task', $task->id,
            app(\App\Services\Operations\TaskSyncPresentation::class))->getData(true);
        $this->assertSame('web', $details['source']['origin']['key']);
        $this->assertSame('14 Oct 2026, 14:07', $details['states']['lastRun']);
        $this->assertSame($execution, $details['states']['execution']['key']);
        $this->assertNull($details['states']['nextRun']);
        $this->assertSame(route('lum.display.show', ['id' => 1111]), $details['displayUrl']);
        $this->assertSame('14 Oct 2026, 14:06', $details['history']['at']);
        $this->assertSame(url('history-reports?history_id='.$report->id), $details['history']['url']);
    }

    public function test_due_count_and_list_only_include_pending_occurrences_on_visible_displays(): void
    {
        $this->dueTaskFixtures();
        $controller = new \App\Http\Controllers\DashboardController;
        $count = new \ReflectionMethod($controller, 'dueTaskCount');
        $now = now()->timestamp;
        DB::table('workgroups')->insert(['id'=>12,'facility_id'=>1,'name'=>'Retired group','deleted_at'=>now()]);
        DB::table('workstations')->insert(['id'=>112,'workgroup_id'=>11,'name'=>'Retired PC','deleted_at'=>now()]);
        DB::table('workstations')->insert(['id'=>113,'workgroup_id'=>12,'name'=>'Former PC']);
        DB::table('displays')->insert(['id'=>1112,'workstation_id'=>111,'is_deleted'=>1]);
        DB::table('displays')->insert(['id'=>1113,'workstation_id'=>111,'deleted_at'=>now()]);
        DB::table('displays')->insert(['id'=>1114,'workstation_id'=>112]);
        DB::table('displays')->insert(['id'=>1115,'workstation_id'=>113]);
        DB::table('displays')->insert(['id'=>1116,'workstation_id'=>111]);
        DB::table('display_preferences')->insert(['display_id'=>1116,'name'=>'exclude','value'=>'1']);
        $pending = ['display_id'=>1111,'type'=>'cal','schtype'=>1,'lastrun'=>$now-500,'nextrun'=>$now-200,'sync'=>0];
        DB::table('tasks')->insert(['id'=>81] + $pending);
        foreach ([1112,1113,1114,1115,1116,2111] as $display) {
            DB::table('tasks')->insert(['display_id'=>$display] + $pending);
            DB::table('qa_tasks')->insert(['display_id'=>$display,'name'=>'Old QA','updated_at'=>now(),'nextdate'=>$now-300]);
        }
        foreach ([['activation_known'=>0], ['disabled'=>1], ['deleted_at'=>now()], ['schtype'=>0],
            ['lastrun'=>$now-200], ['lastrun'=>$now-100], ['nextrun'=>0,'startdate'=>'2026.10.12','starttime'=>'10:00'],
            ['nextrun'=>$now+300]] as $changes) {
            DB::table('tasks')->insert($changes + $pending);
        }
        $request = $this->request(['facility_id'=>2]);
        $request->session()->put('role','super'); // persisted admin scope still wins
        $list = $controller->api_due_tasks($request)->getData(true);
        $this->assertSame(1, $count->invoke($controller, 1));
        $this->assertSame(1, $list['total']);
        $this->assertSame([81], array_column($list['data'], 'id'));
        $this->assertSame('Overdue', $list['data'][0]['status']);
        DB::table('qa_tasks')->insert(['display_id'=>1111,'name'=>'Live QA','nextdate'=>$now-300]);
        DB::table('tasks')->insert(['nextrun'=>0,'lastrun'=>0,'startdate'=>'2026.10.14','starttime'=>'13:30'] + $pending);
        DB::table('tasks')->insert(['nextrun'=>0,'lastrun'=>0,'startdate'=>'2026.10.14','starttime'=>'14:30'] + $pending);
        $this->assertSame(3, $count->invoke($controller, 1));
        $this->assertSame(3, $controller->api_due_tasks($request)->getData(true)['total']);
        $this->assertSame(1, $controller->api_due_tasks($this->request(['search'=>'Live QA']))->getData(true)['total']);
    }

    public function test_scheduler_and_calibration_show_current_occurrence_separately_from_last_result(): void
    {
        $this->dueTaskFixtures();
        $controller = new \App\Http\Controllers\DashboardController;
        $now = now()->timestamp;
        $pending = ['display_id'=>1111,'type'=>'cal','schtype'=>1,'lastrun'=>$now-500,'nextrun'=>$now-200,'sync'=>0];
        DB::table('tasks')->insert(['id'=>80] + $pending);
        DB::table('tasks')->insert(['id'=>81,'schtype'=>7,'nextrun'=>$now+1800,'sync'=>1] + $pending);
        DB::table('tasks')->insert(['id'=>82,'nextrun'=>0] + $pending);
        DB::table('tasks')->insert(['id'=>83,'lastrun'=>$now-100] + $pending);
        DB::table('tasks')->insert(['id'=>84,'schtype'=>5,'type'=>'con','nextrun'=>$now+864000] + $pending);
        $scheduler = function (string $view) use ($controller) {
            $request = $this->request([]);
            $request->query->replace(['status_scope'=>$view,'task_family'=>'caltasks','exclude_calibration'=>'0']);
            return collect($controller->api_tasks($request)->getData(true)['data'])->keyBy('id');
        };
        $all = $scheduler('all');
        $this->assertSame('Overdue', $all[80]['status']);
        $this->assertSame('pending', $all[80]['information']['delivery']['key']);
        $this->assertSame('completed', $all[80]['information']['execution']['key']);
        $this->assertSame('Scheduled', $all[81]['status']);
        $this->assertSame('warning', $all[81]['dueColor']);
        $this->assertSame('neutral', $all[84]['dueColor']);
        $this->assertSame('Scheduled', $all[84]['status']);
        $this->assertSame('Completed', $all[82]['status']);
        $this->assertFalse($all[83]['isOverdue']);
        $this->assertSame([82,83], $scheduler('completed')->keys()->sort()->values()->all());
        $this->assertSame([80,81,84], $scheduler('active')->keys()->sort()->values()->all());
        $cal = collect($controller->api_calibration_tasks($this->request([]))->getData(true)['data'])->keyBy('id');
        foreach ([80,81,82,83] as $id) {
            $this->assertSame($all[$id]['status'], $cal[$id]['statusLabel']);
            $this->assertSame($all[$id]['lastExecutionAt'], $cal[$id]['lastExecutionAt']);
            $this->assertSame($all[$id]['information']['execution'], $cal[$id]['information']['execution']);
        }
        $due = $controller->api_calibration_tasks($this->request(['due_scope'=>'due']))->getData(true);
        $this->assertSame([80], array_column($due['data'], 'id'));
        $this->assertSame(5, DB::table('tasks')->count());
    }

    public function test_task_list_exports_keep_last_execution_and_next_run_separate(): void
    {
        $this->dueTaskFixtures();
        DB::table('tasks')->insert([
            'id'=>88, 'display_id'=>1111, 'type'=>'cal', 'schtype'=>1,
            'lastrun'=>now()->subMinutes(30)->timestamp, 'nextrun'=>0, 'sync'=>1,
        ]);
        DB::table('tasks')->insert([
            'id'=>89, 'display_id'=>1111, 'type'=>'cal', 'schtype'=>1,
            'lastrun'=>0, 'nextrun'=>now()->addMinutes(30)->timestamp, 'sync'=>1,
        ]);
        $request = $this->request([]);
        $request->query->replace(['columns'=>'c0,c3,c4', 'status_scope'=>'all', 'task_family'=>'caltasks', 'exclude_calibration'=>'0']);
        $this->app->instance('request', $request);
        $snapshot = app(\App\Services\TableWorkspaceSnapshot::class);
        foreach (['scheduler','calibration'] as $table) {
            $report = $snapshot->report($request, $table);
            $this->assertSame(['Last execution', 'Next run'], array_slice($report['columns'], 1));
            $this->assertCount(2, $report['rows']);
            $upcoming = collect($report['rows'])->firstWhere(1, 'Not run');
            $this->assertNotNull($upcoming);
            $this->assertStringContainsString('14:30', $upcoming[2]);
            $completed = collect($report['rows'])->first(fn ($row) => str_contains($row[1], 'Completed'));
            $this->assertNotNull($completed);
            $this->assertStringContainsString('13:30', $completed[1]);
            $this->assertStringContainsString('No next run', $completed[2]);
        }
    }

    public function test_calibration_list_keeps_inactive_records_but_due_filter_excludes_them(): void {
        Schema::table('users', function(Blueprint $t) { $t->string('fullname')->nullable(); $t->string('name')->nullable(); $t->string('email')->nullable(); });
        foreach ([[91,1,1],[92,0,0],[93,0,1]] as [$id,$disabled,$known]) {
            DB::table('tasks')->insert(['id'=>$id,'display_id'=>1111,'type'=>'cal','schtype'=>1,'disabled'=>$disabled,'activation_known'=>$known,
                'startdate'=>'2026-10-14','starttime'=>'13:00','nextrun'=>$id===93?Carbon::now()->subHour()->timestamp:0]);
        }
        $controller=new \App\Http\Controllers\DashboardController;
        $all=$controller->api_calibration_tasks($this->request([]))->getData(true);
        $this->assertSame(3,$all['total']);
        $this->assertSame('disabled',collect($all['data'])->firstWhere('id',91)['information']['schedule']['key']);
        $this->assertSame('activation_unknown',collect($all['data'])->firstWhere('id',92)['information']['schedule']['key']);
        $due=$controller->api_calibration_tasks($this->request(['due_scope'=>'due']))->getData(true);
        $this->assertSame([93],array_column($due['data'],'id'));
    }
}
