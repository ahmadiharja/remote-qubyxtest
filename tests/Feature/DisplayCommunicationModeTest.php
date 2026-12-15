<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SessionActivity;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DisplayCommunicationModeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['multi_product.enabled' => false, 'live_refresh.enabled' => false, 'integration_safety.enabled' => false]);

        Schema::create('settings', function (Blueprint $table) {
            $table->string('title');
            $table->string('value');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id');
            $table->string('password')->nullable();
            $table->string('sync_user')->nullable();
            $table->string('sync_password')->nullable();
            $table->boolean('enabled')->default(true);
            $table->boolean('status')->default(true);
            $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('model_id');
            $table->string('model_type');
        });
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Test facility');
            $table->string('timezone')->default('UTC');
            $table->softDeletes();
        });
        Schema::create('workgroups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id');
            $table->string('name')->default('Test workgroup');
            foreach (['address', 'city', 'state'] as $name) {
                $table->string($name)->nullable();
            }
            $table->softDeletes();
        });
        Schema::create('workstations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workgroup_id');
            $table->string('workstation_key');
            $table->string('app')->default('PerfectLum');
            $table->string('name')->default('Test workstation');
            $table->timestamp('last_connected')->nullable();
            $table->softDeletes();
        });
        Schema::create('displays', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workstation_id');
            $table->unsignedBigInteger('client_id');
            foreach (['commode', 'manufacturer', 'model', 'serial', 'width', 'height'] as $name) {
                $table->string($name)->nullable();
            }
            foreach (['initial_value', 'expected_value', 'annual_straight_line', 'monthly_straight_line', 'current_value'] as $name) {
                $table->decimal($name)->nullable();
            }
            $table->date('purchase_date')->nullable();
            $table->date('expected_replacement_date')->nullable();
            $table->unsignedInteger('status')->default(1);
            $table->boolean('is_deleted')->default(false);
            $table->boolean('connected')->default(true);
            $table->text('errors')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('display_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('display_id');
            $table->timestamp('start');
            $table->integer('duration');
            $table->timestamps();
        });
        Schema::create('histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('display_id');
            $table->string('name');
            $table->string('regulation');
            $table->integer('type')->default(0);
            $table->integer('result');
            $table->unsignedBigInteger('time');
            $table->text('header')->nullable();
            $table->text('steps')->nullable();
            $table->boolean('disabled')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('display_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('display_id');
            $table->string('name');
            $table->string('value')->nullable();
            $table->boolean('sync')->default(true);
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });
        Schema::create('settings_names', function (Blueprint $table) {
            $table->unsignedBigInteger('workstation_id');
            $table->string('setting_name');
            $table->text('setting_value');
        });

        DB::table('facilities')->insert(['id' => 1]);
        DB::table('workgroups')->insert(['id' => 1, 'facility_id' => 1]);
        DB::table('workstations')->insert(['id' => 1, 'workgroup_id' => 1, 'workstation_key' => 'test-pc']);
        DB::table('users')->insert(['id' => 1, 'facility_id' => 1, 'sync_user' => 'test-client', 'sync_password' => 'test-sync-password']);
        DB::table('roles')->insert(['id' => 1, 'name' => 'admin', 'guard_name' => 'web']);
        DB::table('model_has_roles')->insert(['role_id' => 1, 'model_id' => 1, 'model_type' => User::class]);
        DB::table('settings_names')->insert([
            'workstation_id' => 1,
            'setting_name' => 'CommunicationType',
            'setting_value' => '{"2":"Graphic Card","1":"DDC/CI","0":"Serial","3":"USB"}',
        ]);
        DB::table('displays')->insert(['id' => 1, 'workstation_id' => 1, 'client_id' => 11, 'commode' => '1']);
        DB::table('displays')->insert(['id' => 2, 'workstation_id' => 1, 'client_id' => 12, 'commode' => '9']);
        DB::table('display_preferences')->insert(['display_id' => 1, 'name' => 'CommunicationType', 'value' => '2']);
        DB::table('display_preferences')->insert(['display_id' => 2, 'name' => 'CommunicationType', 'value' => '3']);

        $this->withSession(['id' => 1, 'auth_fingerprint' => SessionActivity::fingerprint(User::findOrFail(1))]);
    }

    public function test_forms_filter_modes_for_each_display_on_the_same_workstation(): void
    {
        $this->postJson('/displaysettings/1')->assertOk()
            ->assertJsonPath('communicationMode.graphicboard', '2')
            ->assertJsonPath('communicationMode.selected', '2')
            ->assertJsonPath('communicationMode.hardware', []);

        $this->getJson('/api/display-modal/2/edit')->assertOk()
            ->assertJsonPath('fields.communicationMode.graphicboard', '2')
            ->assertJsonPath('fields.communicationMode.selected', '3')
            ->assertJsonPath('fields.communicationMode.hardware', [['value' => '3', 'label' => 'USB']]);

        DB::table('displays')->where('id', 2)->update(['commode' => '19']);
        $this->getJson('/api/display-modal/2/edit')->assertOk()
            ->assertJsonPath('fields.communicationMode.graphicboard', '2')
            ->assertJsonPath('fields.communicationMode.selected', null)
            ->assertJsonPath('fields.communicationMode.hardware', [['value' => '1', 'label' => 'DDC/CI']]);
    }

    public function test_both_save_routes_reject_unsupported_modes_and_accept_serial_code_zero(): void
    {
        $this->postJson('/displaysettings/save/1', ['CommunicationType' => '3'])->assertUnprocessable()
            ->assertJsonValidationErrors('CommunicationType');
        $this->postJson('/api/display-modal/1/save', ['CommunicationType' => '3'])->assertUnprocessable()
            ->assertJsonValidationErrors('CommunicationType');
        $this->assertDatabaseHas('display_preferences', ['display_id' => 1, 'name' => 'CommunicationType', 'value' => '2', 'sync' => 1]);

        DB::table('displays')->where('id', 2)->update(['commode' => '12']);
        $this->postJson('/api/display-modal/2/save', ['CommunicationType' => '0'])->assertOk();
        $this->assertDatabaseHas('display_preferences', ['display_id' => 2, 'name' => 'CommunicationType', 'value' => '0', 'sync' => 0]);
        $this->postJson('/displaysettings/save/2', ['CommunicationType' => '3'])->assertOk();
        $this->assertDatabaseHas('display_preferences', ['display_id' => 2, 'name' => 'CommunicationType', 'value' => '3', 'sync' => 0]);
    }

    public function test_absent_capability_uses_catalog_but_explicit_masks_without_modes_do_not(): void
    {
        foreach ([null, ''] as $commode) {
            DB::table('displays')->where('id', 1)->update(['commode' => $commode]);
            $this->postJson('/displaysettings/1')->assertOk()
                ->assertJsonPath('communicationMode.graphicboard', '2')
                ->assertJsonCount(3, 'communicationMode.hardware');
        }

        foreach (['0', '16'] as $commode) {
            DB::table('displays')->where('id', 1)->update(['commode' => $commode]);
            $this->postJson('/displaysettings/1')->assertOk()
                ->assertJsonPath('communicationMode.graphicboard', null)
                ->assertJsonPath('communicationMode.hardware', []);
            $this->postJson('/displaysettings/save/1', ['CommunicationType' => '2'])->assertUnprocessable()
                ->assertJsonValidationErrors('CommunicationType');
        }
    }

    public function test_hardware_preferences_travel_together_until_both_are_confirmed(): void
    {
        $this->postJson('/api/display-modal/2/save', [])->assertOk();
        $initialPreferences = $this->syncDisplayPreferences([])->json('data.12');
        $this->syncDisplayPreferences($initialPreferences)->assertJsonPath('data', []);

        $this->postJson('/api/display-modal/2/save', ['InternalSensor' => '1'])->assertOk();
        $enabled = ['CommunicationType' => '3', 'InternalSensor' => 'true'];
        $this->assertSame($enabled, $this->syncDisplayPreferences([])->json('data.12'));
        $this->assertSame($enabled, $this->syncDisplayPreferences(['CommunicationType' => 3])->json('data.12'));
        $this->assertSame($enabled, $this->syncDisplayPreferences(['CommunicationType' => 3, 'InternalSensor' => 0])->json('data.12'));
        $this->syncDisplayPreferences(['CommunicationType' => 3, 'InternalSensor' => 1])->assertJsonPath('data', []);
        $this->syncDisplayPreferences([])->assertJsonPath('data', []);

        $this->postJson('/displaysettings/save/2', ['CommunicationType' => '2', 'InternalSensor' => '1'])->assertOk();
        $graphics = ['CommunicationType' => '2', 'InternalSensor' => 'false'];
        $this->assertSame($graphics, $this->syncDisplayPreferences(['InternalSensor' => false])->json('data.12'));
        $this->syncDisplayPreferences($graphics)->assertJsonPath('data', []);

        $this->postJson('/displaysettings/save/2', ['InternalSensor' => '1'])->assertUnprocessable()
            ->assertJsonValidationErrors('CommunicationType');
        $this->postJson('/displaysettings/save/2', ['CommunicationType' => '3', 'InternalSensor' => '1'])->assertOk();
        $this->assertSame($enabled, $this->syncDisplayPreferences([])->json('data.12'));
    }

    public function test_graphics_only_or_unknown_mode_cannot_queue_an_unsupported_sensor_change(): void
    {
        $this->postJson('/api/display-modal/1/save', ['CommunicationType' => '2', 'InternalSensor' => '1'])->assertOk();
        $this->postJson('/api/display-modal/1/save', ['InternalSensor' => '1'])->assertUnprocessable()
            ->assertJsonValidationErrors('CommunicationType');

        DB::table('display_preferences')->where('display_id', 2)->delete();
        $this->postJson('/api/display-modal/2/save', ['InternalSensor' => '1'])->assertUnprocessable()
            ->assertJsonValidationErrors('CommunicationType');
        $this->postJson('/api/display-modal/2/save', ['InventoryNumber' => 'test'])->assertOk();
        $this->assertDatabaseMissing('display_preferences', ['name' => 'InternalSensor']);
        $this->assertDatabaseHas('display_preferences', ['display_id' => 2, 'name' => 'InventoryNumber', 'value' => 'test']);
    }

    public function test_dashboard_requires_a_later_pass_of_the_same_test_to_clear_a_failure(): void
    {
        $controller = new class extends \App\Http\Controllers\DashboardController {
            public function failures(): array { return $this->unresolvedFailedDisplaySummaries([['id' => 1]]); }
        };
        $at = now()->subHour()->timestamp;
        $run = ['display_id' => 1, 'regulation' => 'DICOM', 'name' => 'Calibration (DICOM)', 'type' => 2];
        DB::table('histories')->insert([
            ['time' => $at, 'result' => 3] + $run,
            ['time' => $at, 'result' => 2] + $run,
            ['time' => $at + 1, 'result' => 2, 'type' => 3] + $run,
            ['time' => $at + 2, 'result' => 2, 'name' => 'Calibration (Gamma)'] + $run,
            ['time' => now()->addDay()->timestamp, 'result' => 2] + $run,
        ]);
        $this->assertSame(1, $controller->failures()[1]['unresolved_tests_count']);
        DB::table('histories')->insert(['time' => $at + 3, 'result' => 2] + $run);
        $this->assertSame([], $controller->failures());
    }

    public function test_inventory_overview_and_exports_distinguish_total_and_monitored_displays(): void
    {
        Schema::table('facilities', fn (Blueprint $t) => $t->string('location')->nullable());
        Schema::table('workgroups', fn (Blueprint $t) => $t->string('phone')->nullable());
        Schema::table('workstations', fn (Blueprint $t) => $t->string('sleep_time')->nullable());
        DB::table('displays')->insert(['id' => 3, 'workstation_id' => 1, 'client_id' => 13, 'is_deleted' => true]);
        DB::table('display_preferences')->insert([
            ['display_id' => 2, 'name' => 'exclude', 'value' => '1'],
            ['display_id' => 2, 'name' => 'exclude', 'value' => '1'],
        ]);
        $controller = new class extends \App\Http\Controllers\DashboardController {
            public function summary(int $facility): array { return $this->dashboardDisplaySummary($facility); }
        };
        $summary = $controller->summary(1);
        $this->assertSame(2, $summary['total']);
        $this->assertSame([1], array_column($summary['monitored'], 'id'));
        $this->view('dashboard.partials.overview', [
            'displayTotal' => $summary['total'], 'displayExcluded' => 1, 'displayFacilityId' => 1,
            'd_ok' => 1, 'd_fail' => 0, 'd_past_issue' => 0, 'workstations' => 1, 'due_tasks' => 0,
            'pastIssueSectionDescription' => '',
        ])->assertSee('2 total · 1 monitored · 1 excluded')->assertSee('displays-management?facility_id=1')
            ->assertSee('Displays awaiting a retest')->assertSee('incidents?facility_id=1#client-evidence');
        $this->getJson('/api/displays?include_excluded=1')->assertOk()->assertJsonPath('total', 2);
        $this->getJson('/api/displays?type=ok')->assertOk()->assertJsonPath('total', 1);
        foreach (['workstations', 'workgroups', 'facilities'] as $list) {
            $this->getJson('/api/'.$list)->assertOk()->assertJsonPath('data.0.displaysCount', 2);
        }
        $request = \Illuminate\Http\Request::create('/table-workspace/displays/export?sort=id&order=asc');
        $request->setLaravelSession($this->app['session']->driver());
        $request->session()->put('id', 1);
        $snapshot = app(\App\Services\TableWorkspaceSnapshot::class);
        $report = $snapshot->report($request, 'displays');
        $this->assertSame(2, $report['total']);
        $this->assertSame('Excluded', $report['rows'][1][3]);
        $request->query->set('type', 'ok');
        $this->assertSame(1, $snapshot->report($request, 'displays')['total']);
    }

    public function test_excluded_display_stays_editable_in_inventory_and_can_be_included_again(): void
    {
        DB::table('displays')->where('id', 2)->update(['manufacturer' => 'AOC']);
        $this->postJson('/displaysettings/save/2', ['exclude' => '1'])->assertSuccessful();
        $this->syncDisplayPreferences([])->assertJsonPath('data.12.exclude', '1');
        $this->syncDisplayPreferences(['exclude' => '1'])->assertJsonPath('data', []);

        $this->getJson('/api/displays?include_excluded=1&sort=id&order=asc&limit=1&page=2')
            ->assertOk()->assertJsonPath('total', 2)->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', 2)->assertJsonPath('data.0.excluded', true);
        $this->getJson('/api/displays?include_excluded=1&search=AOC')
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.excluded', true);
        $this->getJson('/api/displays')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/displays?include_excluded=1&type=ok')->assertOk()->assertJsonPath('total', 1);
        $this->postJson('/api/display-modal/2/quick-calibrate')->assertUnprocessable();

        $this->getJson('/api/display-modal/2/edit')->assertOk()->assertJsonPath('fields.exclude', true);
        $this->postJson('/api/display-modal/2/save', ['exclude' => '0', 'Manufacturer' => 'AOC'])->assertOk();
        $this->getJson('/api/displays?include_excluded=1&search=AOC')
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.excluded', false);
        $outbound = $this->syncDisplayPreferences([])->json('data.12');
        $this->assertSame('0', $outbound['exclude']);
        $this->syncDisplayPreferences($outbound)->assertJsonPath('data', []);
        $this->assertDatabaseHas('display_preferences', ['display_id' => 2, 'name' => 'exclude', 'value' => '0', 'sync' => 1]);
    }

    public function test_inventory_keeps_archived_displays_hidden_and_legacy_form_accepts_zero(): void
    {
        $this->postJson('/displaysettings/save/2', ['exclude' => '1'])->assertSuccessful();
        $this->postJson('/displaysettings/save/2', ['exclude' => '0'])->assertOk();
        $this->syncDisplayPreferences([])->assertJsonPath('data.12.exclude', '0');

        DB::table('displays')->where('id', 2)->update(['deleted_at' => now()]);
        $this->getJson('/api/displays?include_excluded=1&display_ids=2')->assertOk()->assertJsonPath('total', 0);
    }

    private function syncDisplayPreferences(array $echo): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/sync', [
            'header' => [
                'login' => 'test-client', 'pwd' => 'test-sync-password',
                'workstationid' => 'test-pc', 'action' => 'DISPLAYPREFS',
            ],
            'data' => $echo === [] ? [] : [12 => $echo],
        ])->assertOk()->assertJsonPath('header.result', 4);
    }
}
