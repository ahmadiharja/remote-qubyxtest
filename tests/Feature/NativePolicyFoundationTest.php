<?php

namespace Tests\Feature;

use App\Http\Controllers\Synchronize;
use App\Models\Workstation;
use App\Http\Controllers\Operations\NativePolicyController;
use App\Services\Operations\NativePolicyMapper;
use App\Services\Operations\NativePolicyMaterializer;
use App\Services\Operations\NativePolicyResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class NativePolicyFoundationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('facilities', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('timezone')->nullable(); $table->softDeletes();
        });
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
        Schema::create('workgroups', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('facility_id'); $table->string('name'); $table->softDeletes();
        });
        Schema::create('workstations', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('workgroup_id'); $table->string('name'); $table->softDeletes();
            $table->timestamp('last_connected')->nullable();
        });
        Schema::create('displays', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('workstation_id'); $table->string('model')->nullable();
            $table->boolean('is_deleted')->default(false); $table->softDeletes();
        });
        Schema::create('qa_tasks', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('display_id'); $table->string('name');
            $table->string('taskKey')->nullable(); $table->string('nextdate')->nullable();
            $table->string('freq')->nullable(); $table->boolean('sync')->default(1);
            $table->text('stepsIds')->nullable();
            $table->boolean('deleted')->default(false); $table->softDeletes();
        });
        Schema::create('settings_names', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('workstation_id'); $table->string('setting_name'); $table->text('setting_value');
        });
        Schema::create('workstation_preferences', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('workstation_id'); $table->string('name'); $table->text('value')->nullable();
            $table->boolean('sync')->default(1); $table->timestamps();
        });
        (require database_path('migrations/2026_09_30_000003_create_operations_foundation.php'))->up();
        (require database_path('migrations/2026_09_30_000004_create_operations_policies.php'))->up();
        (require database_path('migrations/2026_09_30_000012_create_native_policy_bridge.php'))->up();
        (require database_path('migrations/2026_10_01_000000_allow_global_native_policies.php'))->up();
        (require database_path('migrations/2026_10_01_000001_add_managed_native_policy_default.php'))->up();

        DB::table('facilities')->insert(['id' => 1, 'name' => 'Facility', 'timezone' => 'UTC']);
        DB::table('users')->insert(['id' => 1, 'facility_id' => 1, 'enabled' => 1, 'status' => 1]);
        DB::table('roles')->insert(['id' => 1, 'name' => 'admin', 'guard_name' => 'web']);
        DB::table('model_has_roles')->insert(['role_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 1]);
        DB::table('workgroups')->insert(['id' => 10, 'facility_id' => 1, 'name' => 'Imaging']);
        DB::table('workstations')->insert([
            ['id' => 100, 'workgroup_id' => 10, 'name' => 'WS A'],
            ['id' => 101, 'workgroup_id' => 10, 'name' => 'WS B'],
        ]);
        DB::table('displays')->insert(['id' => 1000, 'workstation_id' => 100, 'model' => 'Native client display']);
    }

    public function test_custom_kelvin_policy_uses_the_live_native_encoding_without_derived_xy(): void
    {
        $this->calibrationCatalog(100);
        $custom = $this->calibrationDefinition(['temperature_mode' => 'custom', 'custom_kelvin' => 6400]);
        $result = $this->mapper()->forWorkstation(Workstation::findOrFail(100), 'calibration', $custom);
        $this->assertTrue($result['ok']);
        $this->assertSame('6400', $result['bundle']['ColorTemperatureAdjustment']);
        $this->assertSame('6400', $result['bundle']['ColorTemperature']);
        $this->assertArrayNotHasKey('ColorX', $result['bundle']);
        $this->assertArrayNotHasKey('ColorY', $result['bundle']);
        $native = $this->calibrationDefinition(['temperature_mode' => 'native']);
        $bundle = $this->mapper()->forWorkstation(Workstation::findOrFail(100), 'calibration', $native)['bundle'];
        $this->assertSame('false', $bundle['AdjustColorTemperature']);
        $this->assertArrayNotHasKey('ColorTemperature', $bundle);
        $this->assertArrayNotHasKey('ColorTemperatureAdjustment', $bundle);
    }

    private function mapper(): NativePolicyMapper
    {
        return $this->app->make(NativePolicyMapper::class);
    }

    private function materializer(): NativePolicyMaterializer
    {
        return $this->app->make(NativePolicyMaterializer::class);
    }

    private function syncNativePreferences(array $data): \Illuminate\Http\JsonResponse
    {
        $controller = new Synchronize();
        $controller->workstation = Workstation::findOrFail(100);
        $controller->facility = $controller->workstation->workgroup->facility;
        $controller->req_data = $data;
        $controller->action = 'PREFERENCES';
        $controller->logger = new \Monolog\Logger('test', [new \Monolog\Handler\NullHandler()]);
        (new \ReflectionMethod($controller, 'PREFERENCES'))->invoke($controller);

        return (new \ReflectionMethod($controller, 'getResponse'))->invoke($controller);
    }

    private function catalog(int $workstationId, string $name, array $options): void
    {
        DB::table('settings_names')->insert([
            'workstation_id' => $workstationId, 'setting_name' => $name, 'setting_value' => json_encode($options),
        ]);
    }

    private function calibrationCatalog(int $workstationId, bool $withD65 = true): void
    {
        $this->catalog($workstationId, 'CalibrationPresents', ['1' => 'Custom']);
        $this->catalog($workstationId, 'CalibrationType', ['DICOM' => 'DICOM', 'Gamma' => 'Gamma']);
        $this->catalog($workstationId, 'gamut_name', ['native' => 'Native']);
        $this->catalog($workstationId, 'ColorTemperatureAdjustment', $withD65 ? ['2' => 'CIE D65', '20' => 'Custom'] : ['20' => 'Custom']);
    }

    private function qaCatalog(int $workstationId, string $classification = '5'): void
    {
        $this->catalog($workstationId, 'UsedRegulation', ['DIN 6868-157' => 'DIN 6868-157']);
        $this->catalog($workstationId, 'DIN 6868-157', [$classification => $classification === '5' ? 'Mammography' : 'RC 2']);
    }

    private function calibrationDefinition(array $overrides = []): array
    {
        return $this->mapper()->validateDefinition('calibration', array_replace([
            'response' => 'DICOM', 'gamut' => 'native', 'icc' => false,
            'white_mode' => 'native', 'black_mode' => 'native',
            'temperature_mode' => 'preset', 'temperature_choice' => '2',
        ], $overrides), ['type' => 'none']);
    }

    private function qaDefinition(array $overrides = []): array
    {
        return $this->mapper()->validateDefinition('qa', array_replace([
            'regulation' => 'DIN 6868-157', 'classification' => '5',
            'body_region' => '', 'auto_daily_tests' => true,
        ], $overrides), []);
    }

    private function policy(string $kind, array $definition, int $version = 1, bool $native = true): int
    {
        $id = DB::table('operations_policies')->insertGetId([
            'facility_id' => 1, 'kind' => $kind, 'name' => 'Policy '.$kind, 'description' => null,
            'current_version' => $version, 'native_mode' => $native, 'created_by' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($version) DB::table('operations_policy_revisions')->insert([
            'policy_id' => $id, 'version' => $version, 'definition' => json_encode($definition),
            'created_by' => 1, 'created_at' => now(),
        ]);
        return $id;
    }

    private function assign(int $policyId, string $kind, string $scopeType = 'facility', int $scopeId = 1): int
    {
        return DB::table('operations_policy_assignments')->insertGetId([
            'facility_id' => 1, 'policy_id' => $policyId, 'kind' => $kind,
            'scope_type' => $scopeType, 'scope_id' => $scopeId, 'clinical_use' => '*',
            'created_by' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function policyRequest(string $path, string $method, array $data, int $userId): Request
    {
        $session = $this->app['session']->driver();
        $session->put('id', $userId);
        $request = Request::create($path, $method, $data);
        $request->setLaravelSession($session);

        return $request;
    }

    private function addSecondFacility(): void
    {
        DB::table('facilities')->insert(['id' => 2, 'name' => 'Second Facility', 'timezone' => 'UTC']);
        DB::table('workgroups')->insert(['id' => 20, 'facility_id' => 2, 'name' => 'Imaging B']);
        DB::table('workstations')->insert(['id' => 200, 'workgroup_id' => 20, 'name' => 'WS C']);
    }

    private function addSuper(): void
    {
        DB::table('users')->insert(['id' => 2, 'facility_id' => null, 'enabled' => 1, 'status' => 1]);
        DB::table('roles')->insert(['id' => 2, 'name' => 'super', 'guard_name' => 'web']);
        DB::table('model_has_roles')->insert(['role_id' => 2, 'model_type' => 'App\\Models\\User', 'model_id' => 2]);
    }

    public function test_super_creates_ready_global_policy_and_admin_creates_own_local_policy(): void
    {
        $this->addSecondFacility();
        $this->addSuper();
        $controller = $this->app->make(NativePolicyController::class);
        $settings = ['regulation' => 'DIN 6868-157', 'classification' => '5',
            'body_region' => '', 'auto_daily_tests' => true];

        $controller->create($this->policyRequest('/policies', 'POST', [
            'kind' => 'qa', 'name' => 'Global QA', 'description' => 'Shared standard', 'settings' => $settings,
        ], 2));
        $global = DB::table('operations_policies')->where('name', 'Global QA')->first();
        $this->assertNull($global->facility_id);
        $this->assertSame(1, (int) $global->current_version);
        $this->assertSame(0, (int) $global->managed_default);
        $this->assertSame(0, DB::table('operations_native_targets')->count());
        $this->assertSame(1, DB::table('operations_policy_revisions')->where('policy_id', $global->id)->count());
        $this->assertDatabaseHas('operations_events', ['facility_id' => null, 'event_type' => 'policy.created', 'subject_id' => $global->id]);

        $controller->create($this->policyRequest('/policies', 'POST', [
            'kind' => 'qa', 'name' => 'Local QA', 'settings' => $settings,
        ], 1));
        $local = DB::table('operations_policies')->where('name', 'Local QA')->first();
        $this->assertSame(1, (int) $local->facility_id);
        $this->assertSame(1, (int) $local->current_version);
    }

    public function test_super_can_create_ready_presets_owned_by_a_selected_facility_without_assigning_them(): void
    {
        $this->addSecondFacility();
        $this->addSuper();
        $controller = app(NativePolicyController::class);
        foreach (['qa' => $this->qaDefinition(), 'calibration' => $this->calibrationDefinition()] as $kind => $definition) {
            $response = $controller->create($this->policyRequest('/policies', 'POST', [
                'facility_id' => 2, 'kind' => $kind, 'name' => 'Facility preset '.$kind,
                'settings' => $definition['settings'], 'schedule' => $definition['schedule'] ?? [],
            ], 2));
            $this->assertDatabaseHas('operations_policies', [
                'facility_id' => 2, 'name' => 'Facility preset '.$kind, 'current_version' => 1, 'managed_default' => 0,
            ]);
            $this->assertStringContainsString('facility_id=2', $response->getTargetUrl());
        }
        $this->assertSame(0, DB::table('operations_policy_assignments')->count());
        $this->assertSame(0, DB::table('operations_native_targets')->count());
    }

    public function test_admin_can_submit_own_facility_but_cannot_create_a_policy_for_another_facility(): void
    {
        $this->addSecondFacility();
        $controller = app(NativePolicyController::class);
        $data = ['kind' => 'qa', 'name' => 'Own Facility QA', 'settings' => $this->qaDefinition()['settings']];
        $controller->create($this->policyRequest('/policies', 'POST', $data + ['facility_id' => 1], 1));
        $this->assertDatabaseHas('operations_policies', ['name' => 'Own Facility QA', 'facility_id' => 1]);
        try {
            $controller->create($this->policyRequest('/policies', 'POST', array_replace($data, [
                'name' => 'Unauthorized QA', 'facility_id' => 2,
            ]), 1));
            $this->fail('Admin must not create a policy for another Facility.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $error) {
            $this->assertSame(\App\Models\Facility::class, $error->getModel());
        } catch (HttpException $error) {
            $this->assertContains($error->getStatusCode(), [403, 404]);
        }
        $this->assertDatabaseMissing('operations_policies', ['name' => 'Unauthorized QA']);
    }

    public function test_managed_default_cannot_be_given_a_facility_owner(): void
    {
        $this->addSuper();
        try {
            app(NativePolicyController::class)->create($this->policyRequest('/policies', 'POST', [
                'facility_id' => 1, 'kind' => 'qa', 'name' => 'Qubyx managed policy',
                'managed_default' => 1, 'settings' => $this->qaDefinition()['settings'],
            ], 2));
            $this->fail('Managed defaults must remain global.');
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->assertArrayHasKey('facility_id', $error->errors());
        }
        $this->assertSame(0, DB::table('operations_policies')->count());
    }

    public function test_managed_default_publishes_without_assignments_and_explicit_override_can_be_removed(): void
    {
        $this->addSecondFacility();
        $this->addSuper();
        $this->qaCatalog(100);
        $this->qaCatalog(200);
        $controller = app(NativePolicyController::class);
        $settings = ['regulation' => 'DIN 6868-157', 'classification' => '5',
            'body_region' => '', 'auto_daily_tests' => true];
        $controller->create($this->policyRequest('/policies', 'POST', [
            'kind' => 'qa', 'name' => 'Qubyx managed policy', 'managed_default' => '1', 'settings' => $settings,
        ], 2));
        $managed = DB::table('operations_policies')->where('name', 'Qubyx managed policy')->first();
        $this->assertSame(1, (int) $managed->managed_default);
        $this->assertNull($managed->facility_id);
        $this->assertSame(0, DB::table('operations_policy_assignments')->count());
        $resolver = app(NativePolicyResolver::class);
        foreach ([100, 200] as $stationId) {
            $effective = $resolver->effectiveForWorkstation(Workstation::findOrFail($stationId), 'qa');
            $this->assertSame((int) $managed->id, $effective['policy_id']);
            $this->assertSame('managed_default', $effective['scope_type']);
            $this->assertNull($effective['assignment_id']);
            $this->assertDatabaseHas('operations_native_targets', [
                'workstation_id' => $stationId, 'kind' => 'qa', 'policy_id' => $managed->id, 'assignment_id' => null,
            ]);
        }
        $resolver->warm(Workstation::with('workgroup.facility')->whereIn('id', [100, 200])->get());
        $this->assertSame((int) $managed->id, $resolver->effectiveForWorkstation(Workstation::findOrFail(100), 'qa')['policy_id']);
        $this->assertSame((int) $managed->id, $resolver->effectiveForWorkstation(Workstation::findOrFail(200), 'qa')['policy_id']);
        $this->assertDatabaseHas('operations_native_targets', ['workstation_id' => 101, 'kind' => 'qa',
            'policy_id' => $managed->id, 'state' => 'blocked']);

        $local = $this->policy('qa', $this->qaDefinition(['auto_daily_tests' => false]));
        $assignment = $this->assign($local, 'qa', 'workstation', 100);
        $this->materializer()->reconcileFacility(1);
        $resolver->invalidate(); // A warmed read snapshot predates this direct fixture write.
        $this->assertSame($local, $resolver->effectiveForWorkstation(Workstation::findOrFail(100), 'qa')['policy_id']);
        $this->assertSame((int) $managed->id, $resolver->effectiveForWorkstation(Workstation::findOrFail(200), 'qa')['policy_id']);
        DB::table('operations_policy_assignments')->where('id', $assignment)->delete();
        $this->materializer()->reconcileFacility(1);
        $resolver->invalidate();
        $this->assertSame((int) $managed->id, $resolver->effectiveForWorkstation(Workstation::findOrFail(100), 'qa')['policy_id']);
        $this->assertDatabaseHas('operations_native_targets', ['workstation_id' => 100, 'kind' => 'qa',
            'policy_id' => $managed->id, 'assignment_id' => null]);

        $this->qaCatalog(200); // A workstation added later still inherits the default.
        DB::table('workstations')->insert(['id' => 201, 'workgroup_id' => 20, 'name' => 'Future workstation']);
        $this->qaCatalog(201);
        $this->materializer()->reconcileWorkstation(201, 'client_registration');
        $this->assertDatabaseHas('operations_native_targets', ['workstation_id' => 201, 'kind' => 'qa',
            'policy_id' => $managed->id]);
    }

    public function test_managed_default_is_superadmin_only_unique_and_revisions_reconcile_all_facilities(): void
    {
        $this->addSecondFacility();
        $this->addSuper();
        $this->qaCatalog(100);
        $this->qaCatalog(200);
        $controller = app(NativePolicyController::class);
        $settings = ['regulation' => 'DIN 6868-157', 'classification' => '5',
            'body_region' => '', 'auto_daily_tests' => false];
        try {
            $controller->create($this->policyRequest('/policies', 'POST', [
                'kind' => 'qa', 'name' => 'Unauthorized default', 'managed_default' => '1', 'settings' => $settings,
            ], 1));
            $this->fail('Facility admin must not publish a managed default.');
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->assertArrayHasKey('managed_default', $error->errors());
        }
        $controller->create($this->policyRequest('/policies', 'POST', [
            'kind' => 'qa', 'name' => 'Managed QA', 'managed_default' => '1', 'settings' => $settings,
        ], 2));
        $id = (int) DB::table('operations_policies')->where('name', 'Managed QA')->value('id');
        try {
            $controller->create($this->policyRequest('/policies', 'POST', [
                'kind' => 'qa', 'name' => 'Second managed QA', 'managed_default' => '1', 'settings' => $settings,
            ], 2));
            $this->fail('A second active managed QA default must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->assertArrayHasKey('managed_default', $error->errors());
        }
        $controller->revision($this->policyRequest('/policies/'.$id.'/revision', 'POST', [
            'expected_version' => 1, 'name' => 'Managed QA', 'settings' => array_replace($settings, ['auto_daily_tests' => true]),
        ], 2), $id);
        foreach ([100, 200] as $stationId) {
            $this->assertDatabaseHas('operations_native_targets', ['workstation_id' => $stationId,
                'kind' => 'qa', 'policy_id' => $id, 'policy_version' => 2]);
            $this->assertSame('1', DB::table('workstation_preferences')->where('workstation_id', $stationId)
                ->where('name', 'AutoDailyTests')->value('value'));
        }
        try {
            $controller->archive($this->policyRequest('/policies/'.$id.'/archive', 'POST', [], 2), $id);
            $this->fail('Active managed default may not be archived through generic archive.');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
    }

    public function test_global_policy_resolves_in_two_facilities_but_local_policy_never_crosses_facilities(): void
    {
        $this->addSecondFacility();
        $this->qaCatalog(100);
        $this->qaCatalog(200);
        $global = DB::table('operations_policies')->insertGetId([
            'facility_id' => null, 'kind' => 'qa', 'name' => 'Shared QA', 'current_version' => 1,
            'native_mode' => 1, 'created_by' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('operations_policy_revisions')->insert(['policy_id' => $global, 'version' => 1,
            'definition' => json_encode($this->qaDefinition()), 'created_by' => 1, 'created_at' => now()]);
        foreach ([1, 2] as $facilityId) {
            DB::table('operations_policy_assignments')->insert(['facility_id' => $facilityId, 'policy_id' => $global,
                'kind' => 'qa', 'scope_type' => 'facility', 'scope_id' => $facilityId, 'clinical_use' => '*',
                'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        $resolver = $this->app->make(NativePolicyResolver::class);
        $this->assertSame($global, $resolver->effectiveForWorkstation(Workstation::findOrFail(100), 'qa')['policy_id']);
        $this->assertSame($global, $resolver->effectiveForWorkstation(Workstation::findOrFail(200), 'qa')['policy_id']);
        $resolver->warm(Workstation::with('workgroup.facility')->whereIn('id', [100, 200])->get());
        $this->assertSame($global, $resolver->effectiveForWorkstation(Workstation::findOrFail(200), 'qa')['policy_id']);

        $local = $this->policy('qa', $this->qaDefinition());
        DB::table('operations_policy_assignments')->where('facility_id', 2)->update(['policy_id' => $local]);
        $coldResolver = $this->app->make(NativePolicyResolver::class);
        $this->assertNull($coldResolver->effectiveForWorkstation(Workstation::findOrFail(200), 'qa'));
    }

    public function test_super_can_attach_global_policy_to_second_facility_but_admin_cannot_target_or_edit_it(): void
    {
        $this->addSecondFacility();
        $this->addSuper();
        $this->qaCatalog(200);
        $controller = $this->app->make(NativePolicyController::class);
        $controller->create($this->policyRequest('/policies', 'POST', [
            'kind' => 'qa', 'name' => 'Shared QA', 'settings' => [
                'regulation' => 'DIN 6868-157', 'classification' => '5',
                'body_region' => '', 'auto_daily_tests' => true,
            ],
        ], 2));
        $policyId = (int) DB::table('operations_policies')->where('name', 'Shared QA')->value('id');
        $impact = $controller->impact($this->policyRequest('/policies/'.$policyId.'/impact', 'GET', [
            'scope_type' => 'facility', 'scope_id' => 2,
        ], 2), $policyId)->getData(true);
        $this->assertSame(2, $impact['facility_id']);
        $controller->assign($this->policyRequest('/policies/'.$policyId.'/assign', 'POST', [
            'scope_type' => 'facility', 'scope_id' => 2, 'expected_policy_version' => 1,
            'impact_token' => $impact['impact_token'], 'confirm_impact' => '1',
        ], 2), $policyId);
        $this->assertDatabaseHas('operations_policy_assignments', [
            'facility_id' => 2, 'policy_id' => $policyId, 'scope_type' => 'facility', 'scope_id' => 2,
        ]);
        $this->assertSame($policyId, $this->app->make(NativePolicyResolver::class)
            ->effectiveForWorkstation(Workstation::findOrFail(200), 'qa')['policy_id']);

        try {
            $controller->impact($this->policyRequest('/policies/'.$policyId.'/impact', 'GET', [
                'scope_type' => 'facility', 'scope_id' => 2,
            ], 1), $policyId);
            $this->fail('Admin must not preview another Facility.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $error) {
            $this->assertNotEmpty($error->getMessage());
        }
        try {
            $controller->revision($this->policyRequest('/policies/'.$policyId.'/revision', 'POST', [], 1), $policyId);
            $this->fail('Admin must not edit a global policy.');
        } catch (HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }
    }

    public function test_global_revision_reconciles_each_assigned_facility(): void
    {
        $this->addSecondFacility();
        $this->addSuper();
        $this->qaCatalog(100);
        $this->qaCatalog(200);
        $global = DB::table('operations_policies')->insertGetId([
            'facility_id' => null, 'kind' => 'qa', 'name' => 'Shared QA', 'current_version' => 1,
            'native_mode' => 1, 'created_by' => 2, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('operations_policy_revisions')->insert(['policy_id' => $global, 'version' => 1,
            'definition' => json_encode($this->qaDefinition(['auto_daily_tests' => false])),
            'created_by' => 2, 'created_at' => now()]);
        foreach ([1, 2] as $facilityId) {
            DB::table('operations_policy_assignments')->insert(['facility_id' => $facilityId, 'policy_id' => $global,
                'kind' => 'qa', 'scope_type' => 'facility', 'scope_id' => $facilityId, 'clinical_use' => '*',
                'created_by' => 2, 'created_at' => now(), 'updated_at' => now()]);
            $this->materializer()->reconcileFacility($facilityId);
        }
        $this->app->make(NativePolicyController::class)->revision(
            $this->policyRequest('/policies/'.$global.'/revision', 'POST', [
                'expected_version' => 1, 'name' => 'Shared QA', 'description' => 'Updated',
                'settings' => ['regulation' => 'DIN 6868-157', 'classification' => '5',
                    'body_region' => '', 'auto_daily_tests' => true],
            ], 2), $global);
        foreach ([100, 200] as $workstationId) {
            $this->assertSame('1', DB::table('workstation_preferences')->where('workstation_id', $workstationId)
                ->where('name', 'AutoDailyTests')->value('value'));
            $this->assertDatabaseHas('operations_native_targets', [
                'workstation_id' => $workstationId, 'kind' => 'qa', 'policy_id' => $global, 'policy_version' => 2,
            ]);
        }
    }

    public function test_library_summaries_use_published_revisions_and_exclude_other_facility_presets(): void
    {
        $this->addSecondFacility();
        $current = $this->qaDefinition(['classification' => '1']);
        $local = $this->policy('qa', $current, 2);
        DB::table('operations_policy_revisions')->insert([
            'policy_id' => $local, 'version' => 3, 'definition' => json_encode($this->qaDefinition(['classification' => '3'])),
            'created_by' => 1, 'created_at' => now(),
        ]);
        $other = $this->policy('qa', $this->qaDefinition());
        DB::table('operations_policies')->where('id', $other)->update(['facility_id' => 2]);
        $managed = $this->policy('qa', $this->qaDefinition());
        DB::table('operations_policies')->where('id', $managed)->update(['facility_id' => null, 'managed_default' => 1]);

        $data = $this->app->make(NativePolicyController::class)->index(
            $this->policyRequest('/policies', 'GET', ['kind' => 'qa'], 1))->getData();
        $this->assertSame($current, $data['libraryDefinitions']->get($local));
        $this->assertFalse($data['libraryDefinitions']->has($other));
        $this->assertSame($this->qaDefinition(), $data['libraryDefinitions']->get($managed));
        $this->assertSame($managed, (int) $data['managedDefaults']->get('qa')->id);
    }

    public function test_global_policy_reference_workstation_can_differ_from_tree_facility(): void
    {
        $this->addSecondFacility();
        $this->addSuper();
        $global = DB::table('operations_policies')->insertGetId([
            'facility_id' => null, 'kind' => 'qa', 'name' => 'Shared QA', 'current_version' => 1,
            'native_mode' => 1, 'created_by' => 2, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('operations_policy_revisions')->insert(['policy_id' => $global, 'version' => 1,
            'definition' => json_encode($this->qaDefinition()), 'created_by' => 2, 'created_at' => now()]);

        $view = $this->app->make(NativePolicyController::class)->index(
            $this->policyRequest('/policies', 'GET', [
                'kind' => 'qa', 'facility_id' => 1, 'policy_id' => $global,
                'reference_workstation_id' => 200,
            ], 2));
        $data = $view->getData();
        $this->assertSame(200, $data['referenceWorkstationId']);
        $this->assertSame(1, $data['filterFacilityId']);
        $this->assertTrue($data['editorWorkstations']->contains('id', 200));
        $this->assertFalse($data['workstations']->contains('id', 200));
    }

    public function test_global_qa_tasks_include_each_workstation_facility_timezone_without_admin_cross_scope_rows(): void
    {
        $this->addSecondFacility();
        $this->addSuper();
        DB::table('facilities')->where('id', 2)->update(['timezone' => 'Asia/Jakarta']);
        DB::table('displays')->insert(['id' => 2000, 'workstation_id' => 200, 'model' => 'Second display']);
        $global = DB::table('operations_policies')->insertGetId([
            'facility_id' => null, 'kind' => 'qa', 'name' => 'Shared QA', 'current_version' => 1,
            'native_mode' => 1, 'created_by' => 2, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('operations_policy_revisions')->insert(['policy_id' => $global, 'version' => 1,
            'definition' => json_encode($this->qaDefinition()), 'created_by' => 2, 'created_at' => now()]);
        foreach ([[1, 100, 1000], [2, 200, 2000]] as [$facilityId, $stationId, $displayId]) {
            DB::table('operations_native_targets')->insert([
                'facility_id' => $facilityId, 'workstation_id' => $stationId, 'kind' => 'qa',
                'policy_id' => $global, 'policy_version' => 1, 'state' => 'queued',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('qa_tasks')->insert(['display_id' => $displayId, 'name' => 'Daily QA',
                'deleted' => 0, 'sync' => 1]);
        }
        $controller = $this->app->make(NativePolicyController::class);
        $superData = $controller->index($this->policyRequest('/policies', 'GET', [
            'kind' => 'qa', 'policy_id' => $global,
        ], 2))->getData();
        $this->assertSame(['UTC', 'Asia/Jakarta'], $superData['qaTasks']->pluck('facility_timezone')->all());

        $adminData = $controller->index($this->policyRequest('/policies', 'GET', [
            'kind' => 'qa', 'policy_id' => $global,
        ], 1))->getData();
        $this->assertSame([100], $adminData['qaTasks']->pluck('workstation_id')->all());
        $this->assertSame(['UTC'], $adminData['qaTasks']->pluck('facility_timezone')->all());
    }

    public function test_calibration_maps_the_full_custom_bundle_and_rejects_a_different_workstation_catalog(): void
    {
        $this->calibrationCatalog(100);
        $this->calibrationCatalog(101, false);
        $definition = $this->calibrationDefinition();
        $supported = $this->mapper()->forWorkstation(Workstation::findOrFail(100), 'calibration', $definition);
        $blocked = $this->mapper()->forWorkstation(Workstation::findOrFail(101), 'calibration', $definition);

        $this->assertTrue($supported['ok']);
        $this->assertSame('1', $supported['bundle']['CalibrationPresents']);
        $this->assertSame('DICOM', $supported['bundle']['CalibrationType']);
        $this->assertSame('2', $supported['bundle']['ColorTemperatureAdjustment']);
        $this->assertSame('6502', $supported['bundle']['ColorTemperature']);
        $this->assertSame('false', $supported['bundle']['SetWhiteLevel']);
        $this->assertSame('false', $supported['bundle']['SetBlackLevel']);
        $this->assertSame('false', $supported['bundle']['CreateICCICMProfile']);
        $this->assertArrayHasKey('ColorX', $supported['bundle']);
        $this->assertArrayHasKey('ColorY', $supported['bundle']);
        $this->assertFalse($blocked['ok']);
        $this->assertStringContainsString('ColorTemperatureAdjustment', $blocked['reason']);
    }

    public function test_calibration_preferences_retry_only_unconfirmed_values_and_finish_in_the_same_response(): void
    {
        $this->calibrationCatalog(100);
        DB::table('settings_names')->where('workstation_id', 100)->where('setting_name', 'gamut_name')
            ->update(['setting_value' => '{"native":"Native","sRGB":"sRGB"}']);
        $policyId = $this->policy('calibration', $this->calibrationDefinition([
            'gamut' => 'sRGB', 'white_mode' => 'target', 'white_value' => 200,
        ]));
        $this->assign($policyId, 'calibration');

        $initial = $this->syncNativePreferences([])->getData(true)['data'];
        $this->assertSame('sRGB', $initial['gamut_name']);
        $this->assertSame('true', $initial['AdjustGamut']);
        $this->assertSame('200', $initial['WhiteLevel']);
        $partialEcho = array_diff_key($initial, ['ColorX' => true]);
        $partialEcho['WhiteLevel'] = '180';
        $remaining = $this->syncNativePreferences($partialEcho)->getData(true)['data'];
        $this->assertSame(array_intersect_key($initial, ['ColorX' => true, 'WhiteLevel' => true]), $remaining);

        $completeEcho = array_replace($initial, ['WhiteLevel' => '200.0', 'SetWhiteLevel' => '1']);
        $ack = $this->syncNativePreferences($completeEcho)->getData();
        $this->assertSame(4, $ack->header->result);
        $this->assertSame([], $ack->data);
        $this->assertSame(0, DB::table('workstation_preferences')->where('workstation_id', 100)->where('sync', 0)->count());
        $this->assertDatabaseHas('operations_native_targets', ['workstation_id' => 100, 'kind' => 'calibration', 'state' => 'matching']);
    }

    public function test_qa_uses_regulation_specific_classification_and_draft_or_legacy_assignment_never_resolves(): void
    {
        $this->qaCatalog(100);
        $this->qaCatalog(101, '3');
        $definition = $this->qaDefinition();
        $supported = $this->mapper()->forWorkstation(Workstation::findOrFail(100), 'qa', $definition);
        $blocked = $this->mapper()->forWorkstation(Workstation::findOrFail(101), 'qa', $definition);
        $this->assertSame('5', $supported['bundle']['UsedClassification']);
        $this->assertArrayNotHasKey('UsedClassificationForLastScheduling', $supported['bundle']);
        $this->assertArrayNotHasKey('UsedRegulationForLastScheduling', $supported['bundle']);
        $this->assertSame('1', $supported['bundle']['AutoDailyTests']);
        $this->assertFalse($blocked['ok']);

        $draft = $this->policy('qa', [], 0);
        $this->assign($draft, 'qa');
        $resolver = $this->app->make(NativePolicyResolver::class);
        $this->assertNull($resolver->effectiveForWorkstation(Workstation::findOrFail(100), 'qa'));
        DB::table('operations_policy_assignments')->delete();
        $legacy = $this->policy('qa', ['tests' => []], 1, false);
        $this->assign($legacy, 'qa');
        $this->assertNull($resolver->effectiveForWorkstation(Workstation::findOrFail(100), 'qa'));
    }

    public function test_draft_impact_preview_rejects_attachment_before_a_native_revision_exists(): void
    {
        $draft = $this->policy('qa', [], 0);
        $session = $this->app['session']->driver();
        $session->put('id', 1);
        $request = Request::create('/policies/'.$draft.'/impact', 'GET', ['scope_type' => 'facility', 'scope_id' => 1]);
        $request->setLaravelSession($session);

        try {
            $this->app->make(NativePolicyController::class)->impact($request, $draft);
            $this->fail('A draft impact preview must be rejected.');
        } catch (HttpException $error) {
            $this->assertSame(422, $error->getStatusCode());
        }
    }

    public function test_old_echo_cannot_confirm_new_revision_and_semantic_native_values_can_confirm_it(): void
    {
        $this->qaCatalog(100);
        $policyId = $this->policy('qa', $this->qaDefinition(['auto_daily_tests' => false]));
        $this->assign($policyId, 'qa');
        $bridge = $this->materializer();
        $bridge->reconcileWorkstation(100);
        $oldBundle = DB::table('operations_native_keys')->where('workstation_id', 100)->pluck('owned_value', 'name')->all();

        DB::table('operations_policy_revisions')->insert([
            'policy_id' => $policyId, 'version' => 2,
            'definition' => json_encode($this->qaDefinition(['auto_daily_tests' => true])),
            'created_by' => 1, 'created_at' => now(),
        ]);
        DB::table('operations_policies')->where('id', $policyId)->update(['current_version' => 2]);
        $bridge->reconcileWorkstation(100, 'revision');
        $bridge->observeIncoming(100, $oldBundle);
        $this->assertNotSame('matching', DB::table('operations_native_targets')->where('workstation_id', 100)->where('kind', 'qa')->value('state'));

        $newBundle = DB::table('operations_native_keys')->where('workstation_id', 100)->pluck('owned_value', 'name')->all();
        $newBundle['AutoDailyTests'] = 'true';
        $bridge->markSent(100, array_keys($newBundle));
        $bridge->observeIncoming(100, $newBundle);
        $this->assertSame('matching', DB::table('operations_native_targets')->where('workstation_id', 100)->where('kind', 'qa')->value('state'));
        $this->assertTrue($bridge->sameValue('WhiteLevel', '200.0', '200'));
        $this->assertTrue($bridge->sameValue('SetWhiteLevel', 'true', '1'));
    }

    public function test_qa_policy_sends_its_complete_bundle_and_respects_blocked_keys(): void
    {
        $this->qaCatalog(100);
        foreach (['bodyRegion' => 'Mammography', 'appversion' => '4.1.27.b2610270_feature_auto-update'] as $name => $value) {
            DB::table('workstation_preferences')->insert([
                'workstation_id' => 100, 'name' => $name, 'value' => $value, 'sync' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $policyId = $this->policy('qa', $this->qaDefinition(['body_region' => 'Mammography']));
        $this->assign($policyId, 'qa');
        $bridge = $this->materializer();
        $bridge->reconcileWorkstation(100);
        $all = DB::table('workstation_preferences')->where('workstation_id', 100)->get();
        $pending = $all->where('sync', 0);
        $expected = ['UsedRegulation' => 'E DIN 6868-157', 'UsedClassification' => '5', 'bodyRegion' => 'Mammography', 'AutoDailyTests' => '1'];
        $this->assertSame($expected, $bridge->outboundPreferences(100, $pending, [], $all)->pluck('value', 'name')->all());
        $this->assertSame([], $bridge->outboundPreferences(100, $pending, [], $all, ['UsedClassification'])->all());
        $this->assertSame($expected, $bridge->outboundPreferences(100, $pending->where('name', 'AutoDailyTests'), [], $all)->pluck('value', 'name')->all());
        $target = DB::table('operations_native_targets')->where('workstation_id', 100)->where('kind', 'qa');
        $target->update(['state' => 'conflict']);
        $this->assertSame([], $bridge->outboundPreferences(100, $pending, [], $all)->all());
        $target->update(['state' => 'queued']);

        $sync = fn (array $data) => $this->syncNativePreferences($data)->getData(true)['data'];
        $this->assertSame($expected, array_intersect_key($sync([]), $expected));
        $this->assertSame('sent', $target->value('state'));
        $staleEcho = array_replace($expected, ['UsedRegulation' => 'Old regulation']);
        $this->assertSame($expected, array_intersect_key($sync($staleEcho), $expected));
        $partialEcho = array_diff_key($expected, ['AutoDailyTests' => true]);
        $this->assertSame($expected, array_intersect_key($sync($partialEcho), $expected));
        $this->assertSame(['AutoDailyTests'], DB::table('workstation_preferences')->where('workstation_id', 100)
            ->whereIn('name', array_keys($expected))->where('sync', 0)->pluck('name')->all());

        $ack = $this->syncNativePreferences(array_replace($expected, ['AutoDailyTests' => true]))->getData();
        $this->assertSame(4, $ack->header->result);
        $this->assertSame([], $ack->data);
        $this->assertSame('matching', $target->value('state'));
        $this->assertSame([], array_intersect_key($sync([]), $expected));
    }

    public function test_qa_conflict_requires_explicit_reapply_and_detach_retains_latest_settings(): void
    {
        $this->qaCatalog(100);
        DB::table('workstation_preferences')->insert([
            'workstation_id' => 100, 'name' => 'UsedRegulation', 'value' => 'original', 'sync' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $policyId = $this->policy('qa', $this->qaDefinition());
        $assignmentId = $this->assign($policyId, 'qa');
        $bridge = $this->materializer();
        $bridge->reconcileWorkstation(100);
        DB::table('workstation_preferences')->where('workstation_id', 100)->where('name', 'UsedRegulation')->update(['value' => 'manual']);
        $bridge->reconcileWorkstation(100, 'poll');
        $this->assertSame('conflict', DB::table('operations_native_targets')->where('workstation_id', 100)->where('kind', 'qa')->value('state'));
        $this->assertSame('manual', DB::table('workstation_preferences')->where('workstation_id', 100)->where('name', 'UsedRegulation')->value('value'));

        $bridge->reapplyWorkstation(100, 'qa', $policyId, 1);
        $this->assertSame('DIN 6868-157', DB::table('workstation_preferences')->where('workstation_id', 100)->where('name', 'UsedRegulation')->value('value'));
        DB::table('workstation_preferences')->where('workstation_id', 100)->where('name', 'UsedClassification')->update(['value' => 'manual class']);
        DB::table('operations_policy_assignments')->where('id', $assignmentId)->delete();
        $bridge->reconcileWorkstation(100, 'detach');
        $this->assertDatabaseHas('workstation_preferences', [
            'workstation_id' => 100, 'name' => 'UsedRegulation', 'value' => 'DIN 6868-157', 'sync' => 1,
        ]);
        $this->assertSame('manual class', DB::table('workstation_preferences')->where('workstation_id', 100)->where('name', 'UsedClassification')->value('value'));
        $this->assertDatabaseMissing('operations_native_keys', ['workstation_id' => 100, 'kind' => 'qa']);
        $this->assertDatabaseMissing('operations_native_keys', ['workstation_id' => 100, 'name' => 'UsedClassification']);
    }

    public function test_native_qa_assignment_preserves_client_discovered_task_evidence(): void
    {
        $this->qaCatalog(100);
        DB::table('qa_tasks')->insert([
            'id' => 77, 'display_id' => 1000, 'name' => 'Client generated daily check',
            'taskKey' => 'native-key', 'nextdate' => '1791000000', 'deleted' => 0,
        ]);
        $policyId = $this->policy('qa', $this->qaDefinition());
        $this->assign($policyId, 'qa');
        $this->materializer()->reconcileWorkstation(100);

        $task = DB::table('qa_tasks')->where('id', 77)->first();
        $this->assertSame('Client generated daily check', $task->name);
        $this->assertSame('1791000000', $task->nextdate);
        $this->assertSame('native-key', $task->taskKey);
        $this->assertSame('queued', DB::table('operations_native_targets')->where('workstation_id', 100)->where('kind', 'qa')->value('state'));
    }
}
