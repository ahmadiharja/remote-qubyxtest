<?php
namespace Tests\Feature;

use App\Http\Controllers\Synchronize;
use App\Models\Workstation;
use App\Services\Operations\NativeClientInformation;
use App\Services\Operations\NativePolicyMaterializer;
use App\Services\Operations\NativeSettingsCatalog;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) {
    $loader->addPsr4('App\\', realpath(__DIR__.'/../../app'), true);
    $loader->addPsr4('Tests\\', realpath(__DIR__.'/..'), true);
}

class NativeClientCompatibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('facilities', fn(Blueprint $t) => [$t->id(), $t->string('timezone'), $t->softDeletes()]);
        Schema::create('workgroups', fn(Blueprint $t) => [$t->id(), $t->integer('facility_id'), $t->softDeletes()]);
        Schema::create('workstations', fn(Blueprint $t) => [$t->id(), $t->integer('workgroup_id'), $t->timestamp('last_connected')->nullable(), $t->softDeletes()]);
        Schema::create('workstation_preferences', function(Blueprint $t) {
            $t->id(); $t->integer('workstation_id'); $t->string('name'); $t->text('value'); $t->boolean('sync')->default(0); $t->timestamps();
        });
        Schema::create('settings_names', function(Blueprint $t) {
            $t->id(); $t->integer('workstation_id'); $t->string('setting_name'); $t->text('setting_value'); $t->timestamps();
        });
        DB::table('facilities')->insert(['id'=>1, 'timezone'=>'Asia/Jakarta']);
        DB::table('workgroups')->insert(['id'=>1, 'facility_id'=>1]);
        DB::table('workstations')->insert(['id'=>1, 'workgroup_id'=>1, 'last_connected'=>'2026-10-14 07:00:00']);
    }

    public function test_native_usage_numeric_strings_are_seconds_and_retries_replace_daily_totals(): void
    {
        Schema::create('displays', fn(Blueprint $t) => [$t->id(), $t->integer('workstation_id'), $t->integer('client_id'), $t->softDeletes()]);
        Schema::create('display_hours', function(Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->dateTime('start'); $t->dateTime('end'); $t->integer('duration'); $t->timestamps();
        });
        DB::table('displays')->insert(['id'=>1,'workstation_id'=>1,'client_id'=>7001]);
        $payload = [7001=>[['date'=>'2026.10.14','hours'=>'3600']]];
        $this->sync('DISPLAYHOURS', $payload);
        $this->sync('DISPLAYHOURS', $payload);
        $this->assertSame(1, DB::table('display_hours')->count());
        $row = DB::table('display_hours')->first();
        $this->assertSame(3600, (int)$row->duration);
        $this->assertSame('2026-10-14 00:00:00', $row->start);
        $this->assertSame('2026-10-14 01:00:00', $row->end);
        $payload[7001][0]['hours'] = '5400';
        $this->sync('DISPLAYHOURS', $payload);
        $this->assertSame(1, DB::table('display_hours')->count());
        $this->assertSame('2026-10-14 01:30:00', DB::table('display_hours')->value('end'));
    }

    public function test_native_qa_status_works_without_optional_limits_and_unknown_metrics_do_not_imply_recovery(): void
    {
        config(['app.offline'=>true]);
        Schema::create('displays', function(Blueprint $t) {
            $t->id(); $t->integer('workstation_id'); $t->integer('client_id'); $t->integer('status')->default(1); $t->text('errors')->nullable(); $t->softDeletes();
        });
        Schema::create('error_limits', fn(Blueprint $t) => [$t->string('id'), $t->string('name'), $t->string('value')->nullable(), $t->string('operator')]);
        DB::table('displays')->insert(['id'=>1,'workstation_id'=>1,'client_id'=>7001]);
        $this->sync('DISPLAYSTATUSES', [7001=>['all_qa_steps_ok'=>'0']]);
        $this->assertSame(2, (int)DB::table('displays')->value('status'));
        $this->assertSame(['QA Steps Not OK'], json_decode(DB::table('displays')->value('errors'), true));
        $this->sync('DISPLAYSTATUSES', [7001=>['future_metric'=>'1']]);
        $this->sync('DISPLAYSTATUSES', [7001=>[]]);
        $this->assertSame(2, (int)DB::table('displays')->value('status'));
        $this->sync('DISPLAYSTATUSES', [7001=>['all_qa_steps_ok'=>'1']]);
        $this->assertSame(1, (int)DB::table('displays')->value('status'));
        DB::table('error_limits')->insert(['id'=>'temperature','name'=>'Temperature','value'=>'40','operator'=>'<=']);
        $this->sync('DISPLAYSTATUSES', [7001=>['temperature'=>'50','all_qa_steps_ok'=>'1']]);
        $this->assertSame(2, (int)DB::table('displays')->value('status'));
    }

    private function sync(string $action, array $data): array
    {
        $controller = new Synchronize();
        $controller->workstation = Workstation::findOrFail(1);
        $controller->facility = $controller->workstation->workgroup->facility;
        $controller->req_data = $data;
        $controller->res_data = [];
        $controller->logger = new \Monolog\Logger('test', [new \Monolog\Handler\NullHandler()]);
        (new \ReflectionMethod($controller, $action))->invoke($controller);
        return $controller->res_data;
    }

    public function test_sync_interval_survives_missing_and_stale_echo_until_matching_confirmation(): void
    {
        Schema::table('workstations', fn(Blueprint $t) => [$t->string('name')->default('PC'), $t->timestamps()]);
        $bridge = \Mockery::mock();
        $bridge->shouldReceive('reconcileWorkstation')->andReturnNull();
        $bridge->shouldReceive('observeIncoming')->andReturn(['managed'=>[], 'matched'=>[]]);
        $bridge->shouldReceive('markSent')->andReturnNull();
        $bridge->shouldReceive('canonicalIncomingPreferences')->andReturnUsing(fn (int $workstationId, array $incoming) => $incoming);
        $bridge->shouldReceive('outboundPreferences')->andReturnUsing(fn (int $workstationId, \Illuminate\Support\Collection $pending) => $pending);
        $this->app->instance(NativePolicyMaterializer::class, $bridge);
        DB::table('workstation_preferences')->insert(['workstation_id'=>1,'name'=>'DataBaseSynchronizationInterval','value'=>'15','sync'=>0]);
        foreach ([['DataBaseSynchronizationInterval'=>'5'], [], ['DataBaseSynchronizationInterval'=>'5']] as $echo) {
            $this->assertSame('15', $this->sync('PREFERENCES', $echo)['DataBaseSynchronizationInterval']);
            $this->assertSame(0, (int) DB::table('workstation_preferences')->value('sync'));
            $this->assertSame('15', DB::table('workstation_preferences')->value('value'));
        }
        $this->assertSame([], $this->sync('PREFERENCES', ['DataBaseSynchronizationInterval'=>'15']));
        $this->assertSame(1, (int) DB::table('workstation_preferences')->value('sync'));
        $this->assertSame([], $this->sync('PREFERENCES', []));

        DB::table('workstation_preferences')->insert([
            ['workstation_id'=>1, 'name'=>'Language', 'value'=>'English', 'sync'=>0],
            ['workstation_id'=>1, 'name'=>'AutoDailyTests', 'value'=>'0', 'sync'=>0],
        ]);
        $this->assertSame(['Language'=>'English', 'AutoDailyTests'=>'0'], $this->sync('PREFERENCES', ['AutoDailyTests'=>'invalid']));
        $this->assertDatabaseHas('workstation_preferences', ['name'=>'Language', 'value'=>'English', 'sync'=>1]);
        $this->assertDatabaseHas('workstation_preferences', ['name'=>'AutoDailyTests', 'value'=>'0', 'sync'=>0]);
        $this->assertSame([], $this->sync('PREFERENCES', ['AutoDailyTests'=>false]));
        $this->assertDatabaseHas('workstation_preferences', ['name'=>'AutoDailyTests', 'value'=>'0', 'sync'=>1]);
    }

    public function test_display_preference_retry_covers_empty_polls_new_edits_blank_values_and_boolean_echoes(): void
    {
        Schema::create('displays', fn(Blueprint $t) => [$t->id(), $t->integer('workstation_id'), $t->integer('client_id'), $t->softDeletes()]);
        Schema::create('display_preferences', function(Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('name'); $t->text('value')->nullable(); $t->boolean('sync')->default(0); $t->boolean('visible')->default(1); $t->timestamps();
        });
        DB::table('displays')->insert(['id'=>1,'workstation_id'=>1,'client_id'=>7001]);
        $this->sync('DISPLAYPREFS', [7001=>['InventoryNumber'=>'A','InternalSensor'=>'false']]);
        $this->assertSame(0, DB::table('display_preferences')->where('sync',0)->count());
        DB::table('display_preferences')->where('name','InventoryNumber')->update(['value'=>'B','sync'=>0]);
        foreach ([[], [7001=>[]], [7001=>['InventoryNumber'=>'A']]] as $echo) {
            $this->assertSame('B', $this->sync('DISPLAYPREFS',$echo)[7001]['InventoryNumber']);
            $this->assertSame(0, (int) DB::table('display_preferences')->where('name','InventoryNumber')->value('sync'));
        }
        DB::table('display_preferences')->where('name','InventoryNumber')->update(['value'=>'C','sync'=>0]);
        $this->assertSame('C', $this->sync('DISPLAYPREFS',[7001=>['InventoryNumber'=>'B']])[7001]['InventoryNumber']);
        $this->assertSame([], $this->sync('DISPLAYPREFS',[7001=>['InventoryNumber'=>'C']]));
        $this->assertSame(1, (int) DB::table('display_preferences')->where('name','InventoryNumber')->value('sync'));
        DB::table('display_preferences')->where('name','InventoryNumber')->update(['value'=>'','sync'=>0]);
        DB::table('display_preferences')->where('name','InternalSensor')->update(['value'=>'true','sync'=>0]);
        $out=$this->sync('DISPLAYPREFS',[7001=>['InternalSensor'=>1]]);
        $this->assertSame('', $out[7001]['InventoryNumber']);
        $this->assertArrayNotHasKey('InternalSensor',$out[7001]);
        $this->assertSame([], $this->sync('DISPLAYPREFS',[7001=>['InventoryNumber'=>'']]));
        $this->assertSame(0,DB::table('display_preferences')->where('sync',0)->count());
        $this->assertSame(2,DB::table('display_preferences')->where('visible',1)->count());
    }

    public function test_known_client_catalog_defect_is_repaired_without_changing_task_codes(): void
    {
        $raw = 'Calibration|cal|SMPTE US Rad|surTG18-QC QA Test|tqq';
        $parsed = (new NativeSettingsCatalog())->parse('taskName', $raw);
        $this->assertSame(['cal'=>'Calibration', 'sur'=>'SMPTE US Rad', 'tqq'=>'TG18-QC QA Test'], $parsed['options']);
        $this->assertSame('repaired_smpte_tg18_delimiter', $parsed['issue']);
        $this->assertNull((new NativeSettingsCatalog())->parse('OtherCatalog', $raw)['options']);
    }

    public function test_unicode_and_legacy_catalogs_are_preserved_and_unknown_damage_is_not_guessed(): void
    {
        $parser = new NativeSettingsCatalog();
        $this->assertSame(['a'=>'Écran 日本語', 'b'=>'Display'], $parser->parse('taskName', 'Écran 日本語|a|Display|b')['options']);
        foreach (['Label|a|orphan', 'First|a|Second|a', 'Label|', '|a', ['bad'], "\xFF"] as $bad) {
            $this->assertNull($parser->parse('taskName', $bad)['options']);
        }
        $this->assertSame([], $parser->parse('taskName', '')['options']);
    }

    public function test_catalog_sync_retains_last_valid_data_and_repeated_repair_is_idempotent(): void
    {
        $materializer = \Mockery::mock();
        $materializer->shouldReceive('reconcileWorkstation')->times(3)->with(1, 'client_catalog');
        $this->app->instance(NativePolicyMaterializer::class, $materializer);
        $this->sync('SETTINGSNAMES', ['taskName'=>'SMPTE US Rad|surTG18-QC QA Test|tqq']);
        $this->sync('SETTINGSNAMES', ['taskName'=>'SMPTE US Rad|surTG18-QC QA Test|tqq']);
        $this->sync('SETTINGSNAMES', ['taskName'=>'Broken|code|orphan', 'CalibrationType'=>'DICOM GSDF|1']);
        $this->assertSame(2, DB::table('settings_names')->count());
        $this->assertSame(['sur'=>'SMPTE US Rad', 'tqq'=>'TG18-QC QA Test'], json_decode(DB::table('settings_names')->where('setting_name', 'taskName')->value('setting_value'), true));
        $this->assertSame([1=>'DICOM GSDF'], json_decode(DB::table('settings_names')->where('setting_name', 'CalibrationType')->value('setting_value'), true));
    }

    public function test_client_projection_has_facility_time_and_only_reported_safe_preferences(): void
    {
        foreach (['appname'=>'PerfectLum', 'appversion'=>'4.1.20.r2610123', 'RunTaskMode'=>'manual',
            'DataBaseSynchronizationInterval'=>'5', 'DataBaseSynchronizationInterval_LastTime'=>'1791961200',
            'WhiteLevelMin'=>'50', 'WhiteLevelMax'=>'10000', 'sync_password'=>'DO_NOT_EXPOSE'] as $name=>$value) {
            DB::table('workstation_preferences')->insert(['workstation_id'=>1,'name'=>$name,'value'=>$value]);
        }
        $info = app(NativeClientInformation::class)->forWorkstation(Workstation::findOrFail(1));
        $this->assertSame('4.1.20.r2610123', $info['version']);
        $this->assertSame('Manual', $info['runMode']);
        $this->assertSame([], $info['reportedTasks']);
        DB::table('settings_names')->insert(['workstation_id'=>1,'setting_name'=>'taskName','setting_value'=>json_encode(['tqq'=>'TG18-QC QA Test'])]);
        $this->assertSame(['TG18-QC QA Test'], app(NativeClientInformation::class)->forWorkstation(Workstation::findOrFail(1))['reportedTasks']);
        $this->assertSame(5, $info['intervalMinutes']);
        $this->assertSame('14 Oct 2026, 14:00:00', $info['serverContact']);
        $this->assertSame('14 Oct 2026, 14:00:00', $info['clientSync']);
        $this->assertSame(['min'=>'50','max'=>'10000'], $info['luminanceLimits']);
        $this->assertStringNotContainsString('DO_NOT_EXPOSE', json_encode($info));
    }

    public function test_missing_or_invalid_client_data_is_not_presented_as_current_measurement(): void
    {
        DB::table('workstations')->update(['last_connected'=>null]);
        DB::table('facilities')->update(['timezone'=>'invalid-zone']);
        foreach (['DataBaseSynchronizationInterval'=>'-5','DataBaseSynchronizationInterval_LastTime'=>'0','WhiteLevelMin'=>'500','WhiteLevelMax'=>'50'] as $name=>$value) {
            DB::table('workstation_preferences')->insert(['workstation_id'=>1,'name'=>$name,'value'=>$value]);
        }
        $info = app(NativeClientInformation::class)->forWorkstation(Workstation::findOrFail(1));
        foreach (['serverContact','clientSync','intervalMinutes','luminanceLimits','version','runMode'] as $key) $this->assertNull($info[$key]);
        $this->assertSame('UTC', $info['timezone']);
    }

    public function test_nested_qa_steps_are_preserved_as_client_owned_catalog_not_a_result(): void
    {
        $steps = [['stepid'=>7, 'stepname'=>'SIMULATION — Luminance', 'stepresult'=>2,
            'params'=>[['name'=>'White luminance', 'value'=>250.125, 'refvalue'=>250, 'unit'=>'cd/m²']]]];
        $this->sync('QASTEPS', $steps);
        $this->sync('QASTEPS', $steps);
        $row = DB::table('workstation_preferences')->where('name','QA_steps_catalog')->first();
        $this->assertSame($steps, json_decode($row->value, true)['steps']);
        $this->assertSame(1, (int)$row->sync);
        $this->assertSame(1, DB::table('workstation_preferences')->count());
        $this->sync('QASTEPS', []);
        $this->assertSame([], json_decode(DB::table('workstation_preferences')->value('value'), true)['steps']);
    }

    public function test_client_qa_task_is_not_marked_as_a_pending_server_edit(): void
    {
        Schema::create('displays', fn(Blueprint $t) => [$t->id(), $t->integer('workstation_id'), $t->integer('client_id'), $t->softDeletes()]);
        Schema::create('qa_tasks', function(Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('taskKey'); $t->string('name'); $t->integer('taskStatus');
            foreach (['freq','freqCodes','lastrundate','nextdate','nextdateFixed','exceptions','stepsIds'] as $key) $t->text($key)->nullable();
            $t->boolean('sync')->default(0); $t->boolean('deleted')->default(0); $t->softDeletes(); $t->timestamps();
        });
        Schema::create('operations_native_qa_nextdate_overrides', fn(Blueprint $t) => [$t->id(), $t->integer('task_id')]);
        DB::table('displays')->insert(['id'=>1,'workstation_id'=>1,'client_id'=>7001]);
        $task = ['displayid'=>7001,'taskKey'=>'simulated-daily','name'=>'SIMULATION QA','freq'=>'Daily','freqCodes'=>'1',
            'lastrundate'=>'2026-10-14','nextdate'=>1792047600,'nextdateFixed'=>1792022400,'taskStatus'=>0,'exceptions'=>[],'stepsIds'=>[7001]];
        $this->sync('QATASKS', [$task]);
        $this->assertSame(1, (int)DB::table('qa_tasks')->value('sync'));
        $this->sync('QATASKS', [$task]);
        $this->assertSame(1, DB::table('qa_tasks')->count());
        $this->assertSame(1792047600, (int)DB::table('qa_tasks')->value('nextdate'));
    }

    public function test_history_retains_nested_measurements_disabled_state_and_retry_identity(): void
    {
        config(['app.offline'=>true]);
        Schema::create('displays', function(Blueprint $t) {
            $t->id(); $t->integer('workstation_id'); $t->integer('client_id'); $t->integer('status')->default(1); $t->text('errors')->nullable(); $t->softDeletes(); $t->timestamps();
        });
        Schema::create('task_types', fn(Blueprint $t) => [$t->string('key'), $t->string('title')]);
        Schema::create('users', fn(Blueprint $t) => [$t->id(), $t->integer('facility_id'), $t->boolean('enabled'), $t->boolean('status'), $t->softDeletes()]);
        Schema::create('roles', fn(Blueprint $t) => [$t->id(), $t->string('name'), $t->string('guard_name')]);
        Schema::create('model_has_roles', fn(Blueprint $t) => [$t->integer('role_id'), $t->string('model_type'), $t->integer('model_id')]);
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
        DB::table('displays')->insert(['id'=>1,'workstation_id'=>1,'client_id'=>7001]);
        (require database_path('migrations/2026_10_14_000001_track_native_task_delivery_and_history.php'))->up();
        $fixture = json_decode(file_get_contents(__DIR__.'/../Fixtures/native-sync-simulated-qa.json'), true);
        $payload = $fixture['HISTORY'];
        // Keep status unchanged here; live HTTP verification also checks pass/fail status projection.
        $payload[0]['type'] = 41;
        $payload[0]['isdisabled'] = 1;
        $this->sync('HISTORY', $payload);
        $this->sync('HISTORY', $payload);
        $this->assertSame(1, DB::table('histories')->count());
        $row = DB::table('histories')->first();
        $this->assertSame(1, (int)$row->disabled);
        foreach (['header','steps','levels','measurements','scores'] as $key) $this->assertSame($payload[0][$key], json_decode($row->$key, true));
        $this->assertSame('exact', DB::table('history_sync_resolutions')->value('method'));
        $failed = $payload[0];
        $failed['type'] = 31; $failed['result'] = 3; $failed['isdisabled'] = 0; $failed['time']++;
        $skipped = $payload[0];
        $skipped['result'] = 4; $skipped['time'] += 2;
        $this->sync('HISTORY', [$failed, $skipped]);
        $this->assertSame(2, (int)DB::table('displays')->value('status'), 'A newer pattern-only record must not hide a failed QA result in the same batch.');
    }
}
