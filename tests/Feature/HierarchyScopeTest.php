<?php

namespace Tests\Feature;

use App\Http\Controllers\ScopeExplorerController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// The shared vendor junction may point Composer's App root at another checkout.
require_once __DIR__.'/../../app/Http/Controllers/ScopeExplorerController.php';
require_once __DIR__.'/../../app/Http/Controllers/Operations/OrganizationInfoController.php';
foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) {
    $loader->addPsr4('App\\', realpath(__DIR__.'/../../app'), true);
}

class HierarchyScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
    }

    public function test_global_search_shares_the_limit_across_matching_types_and_includes_excluded_inventory(): void
    {
        Schema::create('display_preferences', function (Blueprint $table) {
            $table->id(); $table->integer('display_id'); $table->string('name'); $table->string('value');
        });
        DB::table('display_preferences')->insert(['display_id' => 1111, 'name' => 'exclude', 'value' => '1']);
        foreach (range(1112, 1117) as $id) {
            DB::table('displays')->insert(['id' => $id, 'workstation_id' => 111, 'manufacturer' => 'A display']);
        }
        DB::table('displays')->where('id', 1116)->update(['is_deleted' => 1]);
        DB::table('displays')->where('id', 1117)->update(['deleted_at' => now()]);
        DB::table('displays')->update(['model' => 'NX500']);
        $request = $this->request(4, 'super', '/api/global-search?q=NX500&facility_id=2&limit=12');
        $controller = app(\App\Http\Controllers\DashboardController::class);
        $results = $controller->api_global_search($request)->getData(true)['data'];
        $this->assertSame([1111,1112,1113,1114,1115], array_column($results, 'recordId'));

        DB::table('workstations')->where('id', 111)->update(['name' => 'NX500 workstation']);
        $request->query->set('limit', 4);
        $results = $controller->api_global_search($request)->getData(true)['data'];
        $this->assertSame(['workstation','display','display','display'], array_column($results, 'type'));
        DB::table('workgroups')->where('id', 11)->update(['deleted_at' => now()]);
        $this->assertSame([], $controller->api_global_search($request)->getData(true)['data']);
    }

    public function test_asset_pages_use_scoped_perfectlum_editions_and_retain_installation_dates(): void
    {
        $this->assertTrue(\App\Support\PerfectLumClient::matches('  PERFECTLUM 4 for Example  '));
        $this->assertFalse(\App\Support\PerfectLumClient::matches('PerfectLumOther'));
        $this->assertFalse(\App\Support\PerfectLumClient::matches(null));
        Schema::table('workstations', fn (Blueprint $t) => $t->string('app')->nullable());
        foreach (['display', 'workstation'] as $entity) {
            Schema::create($entity.'_preferences', function (Blueprint $t) use ($entity) {
                $t->id(); $t->integer($entity.'_id'); $t->string('name'); $t->string('value');
            });
        }
        Schema::create('display_hours', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->timestamp('start'); $t->integer('duration');
        });
        (require database_path('migrations/2026_11_07_000001_create_display_asset_records.php'))->up();
        DB::table('workstations')->update(['app' => 'PerfectLum 4 for Example']);
        foreach ([112 => ' PerfectLum ', 113 => null, 114 => 'PerfectChroma', 115 => 'PerfectLumOther', 116 => 'PerfectLum'] as $id => $app) {
            DB::table('workstations')->insert(['id' => $id, 'workgroup_id' => 11, 'name' => 'Station '.$id, 'app' => $app]);
            DB::table('displays')->insert(['id' => $id * 10, 'workstation_id' => $id, 'is_deleted' => $id === 116]);
        }
        foreach ([113,114] as $id) {
            DB::table('workstation_preferences')->insert(['workstation_id' => $id, 'name' => 'appname', 'value' => 'perfectlum']);
        }
        DB::table('display_preferences')->insert([
            ['display_id' => 1111, 'name' => 'InstalationDate', 'value' => '2024.03.12'],
            ['display_id' => 1111, 'name' => 'exclude', 'value' => '1'],
        ]);
        $request = $this->request(4, 'super', '/assets/inventory');
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $assets = app(\App\Services\DisplayAssets::class);
        $listing = $assets->listing($request, $scope);
        $this->assertSame(3, $listing['summary']['total']);
        $this->assertEqualsCanonicalizing([1111,1120,1130], $listing['rows']->pluck('id')->all());
        $row = $assets->detail($scope, 1111);
        $this->assertSame('2024-03-12', $row['installation_date']);
        foreach (array_keys($assets::PAGES) as $page) {
            $cells = $assets->cells($row, $page);
            $this->assertStringContainsString('A display', $cells[0]);
            if (in_array($page, ['inventory','lifecycle'], true)) $this->assertContains('12 Mar 2024', $cells);
        }
        $this->assertFalse($scope->canWrite());
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $assets->detail($scope, 2111);
    }

    public function test_page_context_uses_persisted_role_and_facility(): void
    {
        $viewRoot = sys_get_temp_dir().'/hierarchy-scope-test-'.bin2hex(random_bytes(8));
        mkdir($viewRoot.'/settings', 0777, true);
        file_put_contents($viewRoot.'/settings/scope_explorer.blade.php', '');
        $this->app['view']->getFinder()->prependLocation($viewRoot);

        try {
            $controller = new ScopeExplorerController();
            $admin = $controller->index($this->request(1, 'super'))->getData();
            $this->assertFalse($admin['isSuper']);
            $this->assertTrue($admin['canWrite']);
            $this->assertSame(1, $admin['initialFacilityId']);

            $reader = $controller->index($this->request(4, 'super'))->getData();
            $this->assertFalse($reader['isSuper']);
            $this->assertFalse($reader['canWrite']);
            $this->assertSame(1, $reader['initialFacilityId']);

            $super = $controller->index($this->request(3, 'admin'))->getData();
            $this->assertTrue($super['isSuper']);
            $this->assertTrue($super['canWrite']);
            $this->assertNull($super['initialFacilityId']);
        } finally {
            unlink($viewRoot.'/settings/scope_explorer.blade.php');
            rmdir($viewRoot.'/settings');
            rmdir($viewRoot);
        }
    }

    public function test_facility_list_and_summary_remain_scoped(): void
    {
        $controller = new ScopeExplorerController();
        $admin = $controller->facilities($this->request(1, 'super'))->getData(true);
        $this->assertSame([1], array_column($admin['items'], 'id'));
        $this->assertSame(['facilities' => 1, 'workgroups' => 1, 'workstations' => 1, 'displays' => 1], $admin['summary']);

        $super = $controller->facilities($this->request(3, 'admin'))->getData(true);
        $this->assertSame([1, 2], array_column($super['items'], 'id'));
        $this->assertSame(['facilities' => 2, 'workgroups' => 2, 'workstations' => 2, 'displays' => 2], $super['summary']);
    }

    public function test_admin_facility_field_is_locked_even_when_foreign_options_are_supplied(): void
    {
        $this->app->instance('request', $this->request(1, 'super'));
        $html = \Illuminate\Support\Facades\Blade::render('<x-facility-field :facilities="$options" :selected="2" />', [
            'options' => \App\Models\Facility::all(),
        ]);
        $this->assertStringNotContainsString('<select', $html);
        $this->assertStringContainsString('name="facility_id" value="1"', $html);
        $this->assertStringContainsString('readonly aria-readonly="true" value="A"', $html);
        $this->assertStringNotContainsString('value="2"', $html);
    }

    public function test_super_facility_field_retains_authorized_facility_selection(): void
    {
        $this->app->instance('request', $this->request(3, 'admin'));
        $html = \Illuminate\Support\Facades\Blade::render('<x-facility-field :facilities="$options" :selected="2" />', [
            'options' => \App\Models\Facility::all(),
        ]);
        $this->assertStringContainsString('<select name="facility_id"', $html);
        $this->assertStringContainsString('value="1"', $html);
        $this->assertStringContainsString('value="2"', $html);
        $this->assertStringNotContainsString('data-fixed-facility', $html);
    }

    public function test_admin_location_picker_starts_with_the_account_facility(): void
    {
        $this->app->instance('request', $this->request(2, 'super'));
        $html = \Illuminate\Support\Facades\Blade::render('<x-location-picker id="scoped-picker" />');
        $this->assertStringContainsString('data-locked-facility-id="2"', $html);
        $this->assertStringContainsString('data-locked-facility-name="B"', $html);

        $this->app->instance('request', $this->request(3, 'admin'));
        $superHtml = \Illuminate\Support\Facades\Blade::render('<x-location-picker id="super-picker" />');
        $this->assertStringNotContainsString('data-locked-facility-id', $superHtml);
    }

    public function test_auth_middleware_uses_role_names_instead_of_numeric_role_ids(): void
    {
        Schema::create('settings', function (Blueprint $table) { $table->string('title'); $table->string('value'); });
        $middleware = new \App\Http\Middleware\auth();
        $admin = $this->request(1, 'super'); // This fixture intentionally uses role ID 1 for admin.
        $middleware->handle($admin, fn ($request) => response()->json(['role' => $request->session()->get('role')]));
        $this->assertSame('admin', $admin->session()->get('role'));
        $super = $this->request(3, 'admin'); // Super has role ID 2 in this fixture.
        $middleware->handle($super, fn ($request) => response()->json(['role' => $request->session()->get('role')]));
        $this->assertSame('super', $super->session()->get('role'));
    }

    public function test_login_role_resolution_uses_persisted_names_and_legacy_morphs(): void
    {
        $controller = new class extends \App\Http\Controllers\AccountController {
            public function resolveForTest(int $id): string { return $this->resolveRoleId($id); }
        };
        $this->assertSame('admin', $controller->resolveForTest(1));
        $this->assertSame('super', $controller->resolveForTest(3));
        $this->assertSame('user', $controller->resolveForTest(4));
        DB::table('model_has_roles')->where('model_id', 3)->update(['model_type' => 'App\\User']);
        $this->assertSame('super', $controller->resolveForTest(3));
    }

    public function test_mobile_guard_refreshes_cached_roles_and_checks_assigned_facility(): void
    {
        $controller = new class extends \App\Http\Controllers\Mobile\AppController {
            public function readyForTest(Request $request) { return $this->redirectIfNotReady($request); }
        };
        $admin = $this->request(1, 'super', '/m/workgroups');
        $this->assertNull($controller->readyForTest($admin));
        $this->assertSame('admin', $admin->session()->get('role'));

        DB::table('model_has_roles')->where('model_id', 3)->update(['model_type' => 'App\\User']);
        $super = $this->request(3, 'admin', '/m/workgroups');
        $this->assertNull($controller->readyForTest($super));
        $this->assertSame('super', $super->session()->get('role'));

        DB::table('users')->where('id', 1)->update(['facility_id' => null]);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $controller->readyForTest($this->request(1, 'super', '/m/workgroups'));
    }

    public function test_admin_cannot_create_a_super_admin_account(): void
    {
        $request = $this->request(1, 'super');
        $request->merge(['id' => '0', 'name' => 'unauthorized_super', 'fullname' => 'Unauthorized Super',
            'email' => 'unauthorized.super@example.test', 'user_level' => 'super', 'facility_id' => 2,
            'password' => 'ScopeAuditPassword2026!', 'password_confirmation' => 'ScopeAuditPassword2026!']);
        $count = DB::table('users')->count();
        $response = (new \App\Http\Controllers\UsersController())->save_modal($request);
        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame($count, DB::table('users')->count());
    }

    public function test_admin_cannot_open_global_site_settings_with_a_cached_super_role(): void
    {
        Schema::create('settings', function (Blueprint $table) { $table->string('title'); $table->string('value'); });
        $request = $this->request(1, 'super', '/site-settings');
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionCode(0);
        (new \App\Http\Middleware\auth())->handle($request, fn () => response('Unexpected access'));
    }

    public function test_workstation_edit_rejects_a_foreign_facility_before_loading_options(): void
    {
        $request = $this->request(1, 'admin');
        $request->query->set('id', 111);
        $request->query->set('facility_id', 2);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new \App\Http\Controllers\WorkstationController())->form($request);
    }

    public function test_export_rejects_foreign_workgroup_before_generating_a_file(): void
    {
        $request = $this->request(1, 'super');
        $request->query->set('workgroup_id', 21);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new \App\Http\Controllers\ReportsController())->exportWorkstations($request);
    }

    public function test_direct_child_urls_reject_foreign_ancestry_even_with_spoofed_super_role(): void
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureActiveSession::class,
            \App\Http\Middleware\auth::class,
        ]);
        foreach (['facility/2', 'workgroup/21', 'workstation/211'] as $path) {
            $this->withSession(['id' => 1, 'role' => 'super'])
                ->getJson('/api/scope-explorer/'.$path.'/children')
                ->assertNotFound();
        }

        $this->withSession(['id' => 1, 'role' => 'super'])
            ->getJson('/api/scope-explorer/facility/1/children')
            ->assertOk()
            ->assertJsonPath('items.0.id', 11);
        $this->withSession(['id' => 1, 'role' => 'super'])
            ->getJson('/api/scope-explorer/workgroup/11/children')
            ->assertOk()
            ->assertJsonPath('items.0.id', 111);
    }

    public function test_organization_info_admin_has_only_own_facility_and_no_switcher(): void
    {
        $response = $this->organizationResponse($this->request(1, 'super'));
        $data = $response->getOriginalContent()->getData();

        $this->assertFalse($data['isSuper']);
        $this->assertSame(1, $data['facility']->id);
        $this->assertSame([1], $data['facilities']->modelKeys());
        $this->assertSame(['workgroups' => 1, 'workstations' => 1, 'displays' => 1], $data['counts']);
        $this->assertStringNotContainsString('name="facility_id"', $response->getContent());
        $this->assertStringContainsString('id="organization-details-title"', $response->getContent());
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_organization_info_super_can_select_another_facility_and_sees_switcher(): void
    {
        $request = $this->request(3, 'admin');
        $request->query->set('facility_id', 2);
        $response = $this->organizationResponse($request);
        $data = $response->getOriginalContent()->getData();

        $this->assertTrue($data['isSuper']);
        $this->assertSame(2, $data['facility']->id);
        $this->assertSame([1, 2], $data['facilities']->modelKeys());
        $this->assertSame(3, $data['currentUser']->id);
        $this->assertStringContainsString('name="facility_id"', $response->getContent());
    }

    public function test_organization_info_admin_cannot_select_foreign_facility_with_spoofed_role(): void
    {
        $request = $this->request(1, 'super');
        $request->query->set('facility_id', 2);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new \App\Http\Controllers\Operations\OrganizationInfoController())->index($request);
    }

    private function organizationResponse(Request $request): \Illuminate\Http\Response
    {
        // Render the real Organization Info content without unrelated shell queries.
        $viewRoot = sys_get_temp_dir().'/organization-scope-test-'.bin2hex(random_bytes(8));
        mkdir($viewRoot.'/layouts', 0777, true);
        file_put_contents($viewRoot.'/layouts/operations.blade.php', "@yield('heading-actions') @yield('content')");
        $finder = $this->app['view']->getFinder();
        $finder->prependLocation($viewRoot);
        $finder->flush();

        try {
            return (new \App\Http\Controllers\Operations\OrganizationInfoController())->index($request);
        } finally {
            unlink($viewRoot.'/layouts/operations.blade.php');
            rmdir($viewRoot.'/layouts');
            rmdir($viewRoot);
            $finder->flush();
        }
    }

    public function test_workstation_client_information_cannot_cross_facility_with_stale_super_session(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new \App\Http\Controllers\WorkstationController())->api_workstation_modal($this->request(1, 'super'), 211);
    }

    private function request(int $userId, string $sessionRole, string $path = '/scope-explorer'): Request
    {
        $request = Request::create($path, 'GET');
        $request->setLaravelSession($this->app['session']->driver());
        $request->session()->put('id', $userId);
        $request->session()->put('role', $sessionRole);

        return $request;
    }
}
