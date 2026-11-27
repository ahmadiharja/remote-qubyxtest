<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Products\ProductAuthorization;
use App\Services\Products\ProductLoginRouter;
use App\Support\SessionActivity;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MultiProductFoundationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config()->set('multi_product.enabled', true);
        config()->set('app.offline', false);
        Notification::fake();

        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->string('password');
            $t->string('fullname')->nullable(); $t->unsignedInteger('facility_id')->nullable();
            $t->string('facility_name')->nullable(); $t->string('workgroup_name')->nullable();
            $t->string('timezone')->nullable(); $t->string('platform')->default('perfectlum');
            $t->string('sync_user')->nullable(); $t->string('sync_password')->nullable();
            $t->string('sync_password_raw')->nullable(); $t->string('activation_code')->nullable();
            $t->boolean('status')->default(false); $t->boolean('enabled')->default(true);
            $t->timestamp('last_password_changed')->nullable(); $t->rememberToken();
            $t->softDeletes();
        });
        Schema::create('facilities', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('timezone')->nullable();
            $t->unsignedInteger('user_id')->nullable(); $t->softDeletes();
        });
        Schema::create('workgroups', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->unsignedInteger('facility_id');
            $t->unsignedInteger('user_id')->nullable(); $t->softDeletes();
        });
        Schema::create('workstations', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('workgroup_id'); $t->string('app')->default('');
            $t->string('workstation_key')->nullable(); $t->string('name')->nullable();
            $t->string('ip_address')->nullable(); $t->timestamp('last_connected')->nullable();
            $t->softDeletes(); $t->timestamps();
        });
        Schema::create('workstation_preferences', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('workstation_id'); $t->string('name');
            $t->text('value')->nullable(); $t->boolean('sync')->default(1); $t->timestamps();
        });
        Schema::create('settings_names', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('workstation_id'); $t->string('setting_name');
            $t->text('setting_value')->nullable(); $t->timestamps();
        });
        Schema::create('licenses', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('max_connections')->default(20);
        });
        Schema::create('displays', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('workstation_id'); $t->string('manufacturer')->nullable();
            $t->string('model')->nullable(); $t->boolean('is_deleted')->default(false); $t->softDeletes();
        });
        Schema::create('display_preferences', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('display_id'); $t->string('name'); $t->text('value')->nullable();
        });
        Schema::create('histories', function (Blueprint $t) {
            $t->id(); $t->unsignedInteger('display_id'); $t->string('name'); $t->integer('type')->default(3);
            $t->integer('result')->default(3); $t->bigInteger('time')->default(1792385311);
            $t->boolean('disabled')->default(false); $t->text('header')->nullable();
            $t->text('steps')->nullable(); $t->text('measurements')->nullable();
        });
        DB::table('licenses')->insert(['id' => 1, 'max_connections' => 20]);
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->string('value')->nullable();
        });
        Schema::create('roles', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('guard_name');
        });
        Schema::create('model_has_roles', function (Blueprint $t) {
            $t->unsignedBigInteger('role_id'); $t->string('model_type'); $t->unsignedBigInteger('model_id');
            $t->primary(['role_id', 'model_type', 'model_id']);
        });
        DB::table('roles')->insert(['id' => 1, 'name' => 'admin', 'guard_name' => 'web']);
        $migration = require database_path('migrations/2026_10_18_000000_create_product_authorization_foundation.php');
        $migration->up();
    }

    protected function tearDown(): void
    {
        $migration = require database_path('migrations/2026_10_18_000000_create_product_authorization_foundation.php');
        $migration->down();
        foreach (['histories', 'display_preferences', 'displays', 'model_has_roles', 'roles', 'settings', 'licenses', 'settings_names', 'workstation_preferences', 'workstations', 'workgroups', 'facilities', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    public function test_legacy_chroma_snapshot_preserves_only_an_existing_registration(): void
    {
        $user = $this->activeUser();
        $user->update(['sync_user' => 'old-chroma', 'sync_password' => 'legacy-wire']);
        DB::table('workgroups')->insert(['id' => 1, 'name' => 'Existing', 'facility_id' => 1]);
        DB::table('workstations')->insert(['id' => 500, 'workgroup_id' => 1, 'app' => 'PerfectChroma', 'workstation_key' => 'old-pc']);
        (require database_path('migrations/2026_10_31_000001_snapshot_legacy_native_product_access.php'))->up();
        $payload = ['header' => ['login' => 'old-chroma', 'pwd' => 'legacy-wire', 'workstationid' => 'old-pc', 'action' => 'GROUPS'],
            'data' => ['name' => 'Existing', 'app' => 'PerfectChroma']];
        $this->postJson('/api/sync', $payload)->assertOk()->assertJsonPath('header.result', 4);
        $payload['header']['workstationid'] = 'unregistered-pc';
        $this->postJson('/api/sync', $payload)->assertOk()->assertJsonPath('header.result', 1);
        $this->assertDatabaseCount('workstations', 1);
        $this->assertDatabaseCount('member_product_grants', 0);
        $this->assertDatabaseCount('facility_product_entitlements', 0);
    }

    public function test_legacy_chroma_snapshot_does_not_override_revocation_or_a_facility_move(): void
    {
        $user = $this->activeUser();
        DB::table('workgroups')->insert(['id' => 1, 'name' => 'Existing', 'facility_id' => 1]);
        DB::table('workstations')->insert(['id' => 500, 'workgroup_id' => 1, 'app' => 'PerfectChroma', 'workstation_key' => 'old-pc']);
        (require database_path('migrations/2026_10_31_000001_snapshot_legacy_native_product_access.php'))->up();
        $access = app(\App\Services\Products\LegacyNativeAccess::class);
        $this->assertSame('perfectchroma', $access->product($user, 'old-pc'));
        DB::table('workstations')->where('id', 500)->update(['deleted_at' => now()]);
        $this->assertNull($access->product($user, 'old-pc'));
        DB::table('workstations')->where('id', 500)->update(['deleted_at' => null]);
        DB::table('workgroups')->where('id', 1)->update(['facility_id' => 2]);
        $this->assertNull($access->product($user, 'old-pc'));
        DB::table('workgroups')->where('id', 1)->update(['facility_id' => 1]);
        $this->grant($user, 'perfectchroma', ['remote:sync'], ['member_status' => 'revoked']);
        $this->assertNull($access->product($user->fresh(), 'old-pc'));
    }

    private function registrationData(string $email = 'new@example.test'): array
    {
        return [
            'fullname' => 'Example User', 'email' => $email,
            'username' => 'exampleuser', 'password' => 'Long-Test-Password-123!',
            'password_confirmation' => 'Long-Test-Password-123!',
            'facility_name' => 'Example Facility', 'workgroup_name' => 'Main Group',
            'timezone' => 'UTC', 'tos' => '1',
        ];
    }

    private function activeUser(string $registrationProduct = null): User
    {
        DB::table('facilities')->insert(['id' => 1, 'name' => 'Example Facility', 'timezone' => 'UTC']);
        $user = User::create([
            'name' => 'exampleuser', 'email' => 'user@example.test', 'password' => 'Long-Test-Password-123!',
            'fullname' => 'Example User', 'facility_id' => 1, 'status' => 1, 'enabled' => 1,
            'timezone' => 'UTC', 'registration_product' => $registrationProduct,
        ]);
        DB::table('model_has_roles')->insert([
            'role_id' => 1, 'model_type' => User::class, 'model_id' => $user->id,
        ]);
        return $user->refresh();
    }

    private function signIn(User $user): void
    {
        $this->actingAs($user)->withSession([
            'id' => $user->id, 'role' => 'admin',
            'auth_fingerprint' => SessionActivity::fingerprint($user),
            SessionActivity::LAST_ACTIVITY_KEY => time(),
        ]);
    }

    private function grant(User $user, string $key, array $capabilities = ['workspace:view'], array $changes = []): void
    {
        $productId = DB::table('products')->where('key', $key)->value('id');
        $sourceId = DB::table('product_entitlement_sources')->insertGetId([
            'facility_id' => $user->facility_id, 'product_id' => $productId,
            'kind' => 'administrator', 'status' => $changes['source_status'] ?? 'verified',
            'verified_by_user_id' => $user->id, 'verified_at' => now(),
            'expires_at' => $changes['source_expires_at'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('facility_product_entitlements')->insert([
            'facility_id' => $user->facility_id, 'product_id' => $productId, 'source_id' => $sourceId,
            'status' => $changes['entitlement_status'] ?? 'active',
            'capabilities' => json_encode($capabilities),
            'expires_at' => $changes['entitlement_expires_at'] ?? null,
            'revoked_at' => $changes['entitlement_revoked_at'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('member_product_grants')->insert([
            'user_id' => $user->id, 'facility_id' => $user->facility_id, 'product_id' => $productId,
            'status' => $changes['member_status'] ?? 'active',
            'capabilities' => json_encode($capabilities), 'granted_by_user_id' => $user->id,
            'expires_at' => $changes['member_expires_at'] ?? null,
            'revoked_at' => $changes['member_revoked_at'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_email_code_login_preserves_product_destination_and_workspace_authorization(): void
    {
        config(['remote_admin.enabled'=>true]);
        $migration=require database_path('migrations/2026_10_28_100000_create_remote_administration.php');
        $migration->up();
        try {
            $settings=app(\App\Services\Administration\Settings::class);
            $v=$settings->read();$v['smtp']=['host'=>'test','password'=>'test'];
            $v['smtp_verified']=$settings->fingerprint($v['smtp']);$v['login_mode']='both';$settings->write($v,0);
            $user=$this->activeUser('perfectchroma');$this->grant($user,'perfectchroma');
            $this->get('/login/code')->assertOk();
            $session=$this->app['session']->driver();$this->withCookie(config('session.cookie'),$session->getId());
            DB::table('remote_login_codes')->insert(['id'=>'browser-flow','user_id'=>$user->id,
                'session_hash'=>hash('sha256',$session->getId()),
                'code_hash'=>app(\App\Services\Administration\LoginCode::class)->hash('browser-flow','123456'),
                'expires_at'=>now()->addMinutes(10),'created_at'=>now()]);
            $this->withSession(['login_challenge'=>'browser-flow'])->post('/login/code/verify',['code'=>'123456'])
                ->assertRedirect('/workspaces/perfectchroma')->assertSessionHas('id',$user->id)->assertSessionMissing('login_challenge');
            $this->assertAuthenticatedAs($user);
            $this->get('/workspaces/perfectlum')->assertForbidden();
        } finally {$migration->down();Schema::dropIfExists('installation_admins');}
    }

    public function test_lum_registration_uses_shared_identity_without_entitlement(): void
    {
        $this->get('/register/perfectlum')->assertOk()->assertSee('Medical display calibration');
        $this->postJson('/register/perfectlum', $this->registrationData())->assertStatus(202);
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertSame('perfectlum', $user->registration_product);
        $this->assertNull($user->sync_password_raw);
        $this->assertDatabaseCount('facility_product_entitlements', 0);
        $this->assertDatabaseCount('member_product_grants', 0);
        $this->get('/verify-user/'.$user->activation_code)->assertOk()
            ->assertSee(route('product.activation', 'perfectlum'), false);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 1]);
        $this->assertDatabaseCount('facilities', 1);
        $this->get('/account/activation/perfectlum')->assertOk()->assertSee('Product activation pending');
    }

    public function test_public_auth_pages_share_remoteqa_identity_and_offer_both_products(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.remoteqa-login')
            ->assertSee('QUBYX RemoteQA')->assertDontSee('Sign in to PerfectLum');
        $this->get(route('mobile.login'))->assertOk()->assertViewIs('auth.remoteqa-login');
        $this->get('/signup')->assertOk()->assertViewIs('product.registration_choice')
            ->assertSee(route('product.registration', 'perfectlum'), false)
            ->assertSee(route('product.registration', 'perfectchroma'), false);
        foreach (['perfectlum', 'perfectchroma'] as $product) {
            $this->get('/register/'.$product)->assertOk()->assertViewIs('product.remoteqa-register')
                ->assertSee('QUBYX RemoteQA')->assertSee(route('product.registration.store', $product), false);
            $this->get('/register/'.$product.'/sent')->assertOk()->assertSee('QUBYX RemoteQA');
        }
    }

    public function test_authenticated_chroma_mobile_login_redirects_to_its_workspace(): void
    {
        $user = $this->activeUser('perfectchroma');
        $this->grant($user, 'perfectchroma');
        $this->signIn($user);
        $this->get(route('mobile.login'))->assertRedirect(route('product.workspace', 'perfectchroma'));
    }

    public function test_chroma_registration_remains_pending_and_does_not_enable_sync(): void
    {
        $this->get('/register/perfectchroma')->assertOk()->assertSee('creative display');
        $this->postJson('/register/perfectchroma', $this->registrationData())->assertStatus(202);
        $user = User::firstOrFail();
        $this->assertSame('perfectchroma', $user->registration_product);
        $this->assertDatabaseCount('facility_product_entitlements', 0);
        $this->assertEquals(0, DB::table('products')->where('key', 'perfectchroma')->value('public_sync_enabled'));
        $this->get('/verify-user/'.$user->activation_code)->assertOk()
            ->assertSee(route('product.activation', 'perfectchroma'), false);
        $this->get('/account/activation/perfectchroma')->assertOk()->assertSee('not been verified or granted');
    }

    public function test_existing_email_uses_neutral_continuation_and_does_not_duplicate_account(): void
    {
        $first = $this->postJson('/register/perfectlum', $this->registrationData())->assertStatus(202)->json('message');
        $second = $this->postJson('/register/perfectchroma', $this->registrationData())->assertStatus(202)->json('message');
        $this->assertSame($first, $second);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('facilities', 0);
        $this->assertDatabaseCount('member_product_grants', 0);
    }

    public function test_username_collision_reports_validation_error_without_creating_account(): void
    {
        $this->postJson('/register/perfectlum', $this->registrationData())->assertStatus(202);
        $this->postJson('/register/perfectchroma', $this->registrationData('different@example.test'))
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_legacy_registration_routes_create_pending_accounts_when_foundation_is_enabled(): void
    {
        $this->postJson('/create-account', $this->registrationData())->assertOk()->assertJson(['success' => 1]);
        $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'registration_product' => 'perfectlum']);
        $this->postJson('/api/register', [
            'username' => 'apiuser', 'email' => 'api@example.test',
            'password' => 'Long-Test-Password-123!',
        ])->assertCreated();
        $this->assertDatabaseHas('users', ['email' => 'api@example.test', 'registration_product' => 'perfectlum']);
        $this->assertDatabaseCount('facility_product_entitlements', 0);
    }

    public function test_product_and_entitlement_fields_from_browser_are_not_grants(): void
    {
        $this->postJson('/register/perfectlum', $this->registrationData() + [
            'product' => 'perfectchroma', 'platform' => 'both',
            'entitlement_status' => 'active', 'role' => 'super',
        ])->assertStatus(202);
        $user = User::firstOrFail();
        $this->assertSame('perfectlum', $user->registration_product);
        $this->assertSame('perfectlum', $user->platform);
        $this->assertDatabaseCount('facility_product_entitlements', 0);
        $this->get('/register/unknown')->assertNotFound();
    }

    public function test_existing_lum_customer_continues_chroma_activation_with_same_account(): void
    {
        $user = $this->activeUser();
        $this->grant($user, 'perfectlum');
        $this->get('/login?product=perfectchroma')->assertOk();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'Long-Test-Password-123!'])
            ->assertOk()->assertJson(['success' => 1, 'next' => route('product.activation', 'perfectchroma')]);
        $this->get('/account/activation/perfectchroma')->assertOk()->assertSee('Product activation pending');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('facilities', 1);
    }

    public function test_lum_only_user_cannot_open_chroma_workspace_or_selector(): void
    {
        $user = $this->activeUser('perfectlum');
        $this->grant($user, 'perfectlum');
        $this->signIn($user);
        $this->get('/workspaces/perfectlum')->assertRedirect(url('dashboard'));
        $this->get('/workspaces/perfectchroma')->assertForbidden();
        $this->get('/select-platform/perfectchroma')->assertForbidden();
        $this->assertSame(url('dashboard'), app(ProductLoginRouter::class)->destination($user));
    }

    public function test_chroma_only_user_cannot_open_existing_lum_workspace(): void
    {
        $user = $this->activeUser('perfectchroma');
        $this->grant($user, 'perfectchroma');
        $this->signIn($user);
        $this->get('/workspaces/perfectchroma')->assertOk()->assertViewIs('product.chroma.workspace');
        $this->get('/workspaces/perfectlum')->assertForbidden();
        $this->get('/dashboard')->assertForbidden();
        $this->assertSame(route('product.workspace', 'perfectchroma'), app(ProductLoginRouter::class)->destination($user));
    }

    public function test_chroma_login_goes_directly_to_its_dashboard_despite_stale_lum_destination(): void
    {
        $user = $this->activeUser('perfectchroma');
        $this->grant($user, 'perfectchroma');
        $this->withSession(['url.intended' => url('dashboard')])
            ->postJson('/login', ['email' => $user->email, 'password' => 'Long-Test-Password-123!'])
            ->assertOk()->assertJson(['success' => 1, 'next' => route('product.workspace', 'perfectchroma')]);
        $this->get('/workspaces/perfectchroma')->assertOk()->assertViewIs('product.chroma.workspace');
        $this->get('/workspaces/perfectlum')->assertForbidden();
    }

    public function test_dual_product_user_can_open_both_workspaces_without_session_cross_talk(): void
    {
        $user = $this->activeUser('perfectlum');
        $this->grant($user, 'perfectlum');
        $this->grant($user, 'perfectchroma');
        $this->signIn($user);
        $this->get('/workspaces')->assertOk()->assertSee('PerfectLum')->assertSee('PerfectChroma');
        $this->withSession(['platform' => 'perfectchroma'])->get('/workspaces/perfectlum')->assertRedirect(url('dashboard'));
        $this->withSession(['platform' => 'perfectlum'])->get('/workspaces/perfectchroma')->assertOk();
        $router = app(ProductLoginRouter::class);
        $this->assertSame(url('dashboard'), $router->destination($user));
        $this->assertSame(route('product.workspace', 'perfectchroma'), $router->destination($user, null, route('product.workspace', 'perfectchroma')));
        $user->registration_product = 'perfectchroma';
        $this->assertSame(route('product.workspace', 'perfectchroma'), $router->destination($user));
        $this->assertSame(url('dashboard'), $router->destination($user, 'perfectlum'));
    }

    public function test_new_account_without_entitlement_sees_pending_and_cannot_use_legacy_lum(): void
    {
        $user = $this->activeUser('perfectchroma');
        $this->signIn($user);
        $this->get('/account/activation/perfectchroma')->assertOk();
        $this->get('/workspaces/perfectchroma')->assertForbidden();
        $this->get('/dashboard')->assertForbidden();
        $this->assertSame(route('product.activation', 'perfectchroma'), app(ProductLoginRouter::class)->destination($user));
    }

    public function test_expired_unverified_and_revoked_access_is_denied(): void
    {
        $user = $this->activeUser('perfectlum');
        $this->grant($user, 'perfectlum', ['workspace:view'], ['entitlement_expires_at' => now()->subMinute()]);
        $this->signIn($user);
        $this->get('/workspaces/perfectlum')->assertForbidden();
        DB::table('facility_product_entitlements')->update(['expires_at' => null]);
        DB::table('product_entitlement_sources')->update(['status' => 'pending']);
        $this->get('/workspaces/perfectlum')->assertForbidden();
        DB::table('product_entitlement_sources')->update(['status' => 'verified']);
        DB::table('member_product_grants')->update(['status' => 'revoked', 'revoked_at' => now()]);
        $this->get('/workspaces/perfectlum')->assertForbidden();
        $this->assertDatabaseHas('product_authorization_audits', ['product_key' => 'perfectlum', 'decision' => 'deny']);
    }

    public function test_facility_and_capability_boundaries_are_enforced_server_side(): void
    {
        $user = $this->activeUser('perfectlum');
        $this->grant($user, 'perfectlum');
        $this->assertFalse(app(ProductAuthorization::class)->decide($user, 'perfectlum', 'workspace:view', 2)->allowed);
        $this->assertFalse(app(ProductAuthorization::class)->decide($user, 'perfectlum', 'remote:sync')->allowed);
        $this->grant($user, 'perfectchroma', ['workspace:view', 'remote:sync']);
        $this->assertFalse(app(ProductAuthorization::class)->decide($user, 'perfectchroma', 'remote:sync')->allowed);
    }

    public function test_administrator_source_requires_a_verified_actor(): void
    {
        $user = $this->activeUser('perfectlum');
        $this->grant($user, 'perfectlum');
        DB::table('product_entitlement_sources')->update(['verified_by_user_id' => null]);
        $this->assertFalse(app(ProductAuthorization::class)->decide($user, 'perfectlum', 'workspace:view')->allowed);
    }

    public function test_legacy_mapping_inventory_does_not_create_entitlements(): void
    {
        $user = $this->activeUser();
        DB::table('workgroups')->insert(['id' => 1, 'name' => 'Main', 'facility_id' => $user->facility_id]);
        DB::table('workstations')->insert(['id' => 1, 'workgroup_id' => 1, 'app' => 'PerfectLum']);
        $this->artisan('products:review-legacy-lum', ['--json' => true])->assertExitCode(0);
        $this->assertDatabaseCount('facility_product_entitlements', 0);
        $this->assertDatabaseCount('member_product_grants', 0);
    }

    public function test_no_public_endpoint_can_manually_grant_product_access(): void
    {
        $user = $this->activeUser('perfectlum');
        $this->signIn($user);
        $this->postJson('/account/product-grants', ['product' => 'perfectchroma', 'status' => 'active'])->assertNotFound();
        $this->assertDatabaseCount('facility_product_entitlements', 0);
        $this->assertDatabaseCount('member_product_grants', 0);
    }

    public function test_legacy_lum_account_keeps_its_login_contract_while_feature_is_disabled(): void
    {
        $user = $this->activeUser();
        $user->platform = 'perfectlum';
        $user->save();
        config()->set('multi_product.enabled', false);
        $this->get('/register/perfectlum')->assertNotFound();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'Long-Test-Password-123!'])
            ->assertOk()->assertJson(['success' => 1, 'next' => url('dashboard')]);
        $this->assertNull($user->fresh()->registration_product);
        $this->assertDatabaseCount('member_product_grants', 0);
    }

    public function test_another_members_chroma_entitlement_does_not_interrupt_unmapped_legacy_lum(): void
    {
        $legacyUser = $this->activeUser();
        $otherUser = User::create([
            'name' => 'otheruser', 'email' => 'other@example.test',
            'password' => 'Long-Test-Password-123!', 'facility_id' => $legacyUser->facility_id,
            'status' => 1, 'enabled' => 1, 'registration_product' => 'perfectchroma',
        ]);
        $this->grant($otherUser, 'perfectchroma');

        $router = app(ProductLoginRouter::class);
        $this->assertTrue($router->isUnmappedLegacy($legacyUser));
        $this->assertSame(url('dashboard'), $router->destination($legacyUser));
        $this->assertFalse(app(ProductAuthorization::class)
            ->decide($legacyUser, 'perfectchroma', 'workspace:view')->allowed);
        $this->signIn($legacyUser);
        $this->get('/workspaces/perfectchroma')->assertForbidden();
    }

    public function test_legacy_sync_auth_failure_keeps_http_200_and_result_code(): void
    {
        $this->postJson('/api/sync', [
            'header' => ['login' => 'unknown', 'pwd' => 'invalid', 'workstationid' => 'unknown', 'action' => 'GROUPS'],
            'data' => ['name' => 'Unknown', 'app' => 'PerfectLum'],
        ])->assertOk()->assertJsonPath('header.result', 1);
    }

    public function test_chroma_native_sync_requires_explicit_grant_and_cannot_relabel_a_lum_workstation(): void
    {
        $user = $this->activeUser('perfectchroma');
        $user->sync_user = 'chroma-native';
        $user->sync_password = 'wire-secret';
        $user->save();
        DB::table('workgroups')->insert(['id' => 1, 'name' => 'Main', 'facility_id' => 1]);
        $request = [
            'header' => ['login' => 'chroma-native', 'pwd' => 'wire-secret',
                'workstationid' => 'chroma-workstation', 'action' => 'GROUPS'],
            'data' => ['name' => 'Chroma workstation', 'app' => 'PerfectChroma'],
        ];

        $this->postJson('/api/sync', $request)->assertOk()->assertJsonPath('header.result', 1);
        $this->grant($user, 'perfectchroma', ['workspace:view', 'remote:sync']);
        $this->postJson('/api/sync', $request)->assertOk()->assertJsonPath('header.result', 1);

        DB::table('products')->where('key', 'perfectchroma')->update(['public_sync_enabled' => 1]);
        $decision = app(ProductAuthorization::class)->decide($user->fresh(), 'perfectchroma', 'remote:sync');
        $this->assertTrue($decision->allowed, $decision->reason);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'sync_user' => 'chroma-native', 'sync_password' => 'wire-secret']);
        $this->postJson('/api/sync', $request)->assertOk()->assertJsonPath('header.result', 4);
        $this->assertDatabaseHas('workstations', [
            'workstation_key' => 'chroma-workstation', 'app' => 'PerfectChroma', 'workgroup_id' => 1,
        ]);
        $this->signIn($user);
        $this->get('/workspaces/perfectchroma')->assertOk()->assertViewHas('syncAvailable', true);

        $this->postJson('/api/sync', array_replace_recursive($request, [
            'data' => ['app' => 'PerfectLum'],
        ]))->assertOk()->assertJsonPath('header.result', 1);
        DB::table('workstations')->insert([
            'id' => 2, 'workgroup_id' => 1, 'workstation_key' => 'lum-workstation',
            'name' => 'Lum workstation', 'app' => 'PerfectLum',
        ]);
        $this->postJson('/api/sync', array_replace_recursive($request, [
            'header' => ['workstationid' => 'lum-workstation'],
        ]))->assertOk()->assertJsonPath('header.result', 1);
        $this->assertDatabaseHas('workstations', ['id' => 2, 'app' => 'PerfectLum']);

        DB::table('member_product_grants')->where('user_id', $user->id)->update([
            'status' => 'revoked', 'revoked_at' => now(),
        ]);
        $this->postJson('/api/sync', $request)->assertOk()->assertJsonPath('header.result', 1);
    }

    public function test_medical_qa_preferences_sync_only_with_perfectlum(): void
    {
        $chroma = $this->activeUser('perfectchroma');
        $chroma->sync_user = 'chroma-native';
        $chroma->sync_password = 'wire-secret';
        $chroma->save();
        $this->grant($chroma, 'perfectchroma', ['workspace:view', 'remote:sync']);
        DB::table('products')->where('key', 'perfectchroma')->update(['public_sync_enabled' => 1]);

        $lum = User::create([
            'name' => 'lum-native', 'email' => 'lum@example.test', 'password' => 'Long-Test-Password-123!',
            'facility_id' => 1, 'status' => 1, 'enabled' => 1, 'registration_product' => 'perfectlum',
            'sync_user' => 'lum-native', 'sync_password' => 'wire-secret',
        ]);
        DB::table('workgroups')->insert(['id' => 1, 'name' => 'Main', 'facility_id' => 1]);
        DB::table('workstations')->insert([
            ['id' => 1, 'workgroup_id' => 1, 'workstation_key' => 'chroma-workstation', 'name' => 'Chroma', 'app' => 'PerfectChroma'],
            ['id' => 2, 'workgroup_id' => 1, 'workstation_key' => 'lum-workstation', 'name' => 'Lum', 'app' => 'PerfectLum'],
        ]);

        $medical = [
            'UsedRegulation' => 'DIN 6868-157',
            'UsedClassification' => '5',
            'UsedRegulationForLastScheduling' => 'DIN 6868-157',
            'UsedClassificationForLastScheduling' => '5',
        ];
        foreach ($medical as $name => $value) {
            DB::table('workstation_preferences')->insert([
                'workstation_id' => 1, 'name' => $name, 'value' => $value,
                'sync' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $chromaResponse = $this->postJson('/api/sync', [
            'header' => ['login' => 'chroma-native', 'pwd' => 'wire-secret',
                'workstationid' => 'chroma-workstation', 'action' => 'PREFERENCES'],
            'data' => array_merge($medical, ['Gamma' => '2.2']),
        ])->assertOk()->assertJsonPath('header.result', 4);
        $this->assertSame([], $chromaResponse->json('data'));
        $this->assertSame(0, DB::table('workstation_preferences')->where('workstation_id', 1)
            ->whereIn('name', array_keys($medical))->count());
        $this->assertDatabaseHas('workstation_preferences', [
            'workstation_id' => 1, 'name' => 'Gamma', 'value' => '2.2',
        ]);

        $bridge = \Mockery::mock();
        $bridge->shouldReceive('reconcileWorkstation')->andReturnNull();
        $bridge->shouldReceive('observeIncoming')->andReturn(['managed' => [], 'matched' => []]);
        $bridge->shouldReceive('markSent')->andReturnNull();
        $bridge->shouldReceive('canonicalIncomingPreferences')->andReturnUsing(fn (int $workstationId, array $incoming) => $incoming);
        $bridge->shouldReceive('outboundPreferences')->andReturnUsing(fn (int $workstationId, \Illuminate\Support\Collection $pending) => $pending);
        $this->app->instance(\App\Services\Operations\NativePolicyMaterializer::class, $bridge);

        $lumRequest = [
            'header' => ['login' => $lum->sync_user, 'pwd' => $lum->sync_password,
                'workstationid' => 'lum-workstation', 'action' => 'PREFERENCES'],
            'data' => ['UsedRegulation' => $medical['UsedRegulation'],
                'UsedClassification' => $medical['UsedClassification']],
        ];
        $this->postJson('/api/sync', $lumRequest)->assertOk()->assertJsonPath('header.result', 4);
        $this->assertDatabaseMissing('workstation_preferences', ['workstation_id' => 2, 'name' => 'UsedRegulationForLastScheduling']);
        $this->postJson('/api/sync', array_replace($lumRequest, ['data' => $medical]))
            ->assertOk()->assertJsonPath('header.result', 4);
        foreach ($medical as $name => $value) {
            $this->assertDatabaseHas('workstation_preferences', [
                'workstation_id' => 2, 'name' => $name, 'value' => $value,
            ]);
        }
        DB::table('workstation_preferences')->where('workstation_id', 2)
            ->whereIn('name', array_keys($medical))->update(['sync' => 0]);
        $lumResponse = $this->postJson('/api/sync', array_replace($lumRequest, ['data' => []]))
            ->assertOk()->assertJsonPath('header.result', 4);
        foreach ($medical as $name => $value) {
            $this->assertSame($value, $lumResponse->json('data.'.$name));
        }
    }

    public function test_lum_sync_credential_cannot_claim_chroma_app_label(): void
    {
        $user = $this->activeUser('perfectlum');
        $user->sync_user = 'lum-native';
        $user->sync_password = 'wire-secret';
        $user->save();
        $this->postJson('/api/sync', [
            'header' => ['login' => 'lum-native', 'pwd' => 'wire-secret',
                'workstationid' => 'new-workstation', 'action' => 'GROUPS'],
            'data' => ['name' => 'Cross product', 'app' => 'PerfectChroma'],
        ])->assertOk()->assertJsonPath('header.result', 1);
        $this->assertDatabaseCount('workstations', 0);
    }

    public function test_mapped_login_uses_entitlements_instead_of_platform_column(): void
    {
        $user = $this->activeUser('perfectlum');
        $user->platform = 'both';
        $user->save();
        $this->grant($user, 'perfectlum');
        $this->withSession(['url.intended' => route('product.workspace', 'perfectchroma')])
            ->postJson('/login', ['email' => $user->email, 'password' => 'Long-Test-Password-123!'])
            ->assertOk()->assertJson(['success' => 1, 'next' => url('dashboard')]);
        $this->get('/workspaces/perfectchroma')->assertForbidden();
    }

    public function test_creative_workspace_scopes_native_data_and_rejects_foreign_ids(): void
    {
        $user = $this->activeUser('perfectchroma');
        $this->grant($user, 'perfectchroma');
        $this->signIn($user);
        DB::table('facilities')->insert(['id'=>2,'name'=>'Other Facility','timezone'=>'UTC']);
        DB::table('workgroups')->insert([
            ['id'=>1,'name'=>'Own','facility_id'=>1], ['id'=>2,'name'=>'Other','facility_id'=>2],
            ['id'=>3,'name'=>'Medical only','facility_id'=>1],
        ]);
        DB::table('workstations')->insert([
            ['id'=>1,'name'=>'Creative studio','workgroup_id'=>1,'app'=>'PerfectChroma'],
            ['id'=>2,'name'=>'Private other studio','workgroup_id'=>2,'app'=>'PerfectChroma'],
            ['id'=>3,'name'=>'Medical station','workgroup_id'=>3,'app'=>'PerfectLum'],
            ['id'=>4,'name'=>'Second creative studio','workgroup_id'=>1,'app'=>'PerfectChroma'],
        ]);
        foreach ([1,2,3,4] as $id) {
            DB::table('displays')->insert(['id'=>$id,'workstation_id'=>$id,'manufacturer'=>'BOE','model'=>'Display '.$id]);
            DB::table('histories')->insert(['id'=>$id,'display_id'=>$id,'name'=>'Conformance '.$id,
                'header'=>json_encode(['elements'=>['Sensor Model'=>'DisplayPro','Serial'=>'private-serial','Date Report Created'=>'2026.10.19 04:48']]),
                'steps'=>'not-json','measurements'=>'[]']);
        }
        DB::table('workstation_preferences')->insert([
            ['workstation_id'=>1,'name'=>'WhiteLevel','value'=>'200'],
            ['workstation_id'=>1,'name'=>'UsedRegulation','value'=>'medical-secret'],
        ]);
        $response = $this->get('/workspaces/perfectchroma')->assertOk()->assertViewIs('product.chroma.workspace');
        $data = $response->viewData('workspaceData');
        $this->assertSame([1,4], array_column($data['stations'], 'id'));
        $this->assertSame(['1'], array_column($data['displays'], 'id'));
        $this->assertSame(['Own'], array_column($data['hierarchy']['workgroups'], 'name'));
        $this->assertSame(['1','4'], array_column($data['hierarchy']['displays'], 'id'));
        $this->assertSame(1, $data['hierarchy']['facility']['workgroupCount']);
        $this->assertSame(2, $data['hierarchy']['facility']['workstationCount']);
        $this->assertSame(2, $data['hierarchy']['facility']['displayCount']);
        $this->assertSame(2, $data['hierarchy']['workgroups'][0]['displayCount']);
        $this->assertSame('Own', $data['stations'][0]['workgroupName']);
        $this->assertSame(1, $data['stations'][0]['displayCount']);
        $this->assertEquals(1, $data['history']['id']);
        $this->assertSame('19 Oct 2026 · 04:48 UTC · client time', $data['history']['date']);
        $this->assertSame($data['history']['date'], $data['reports'][0]['date']);
        $this->assertSame([], $data['history']['steps']);
        $this->assertSame('200', $data['workstation']['WhiteLevel']);
        $this->assertArrayNotHasKey('UsedRegulation', $data['workstation']);
        $this->assertArrayNotHasKey('Serial', $data['history']['header']);
        $response->assertDontSee('Private other studio')->assertDontSee('Medical station')
            ->assertDontSee('Medical only')->assertDontSee('medical-secret');
        $this->get('/workspaces/perfectchroma?workstation=4')->assertOk()
            ->assertViewHas('workspaceData', fn ($d) => array_column($d['displays'], 'id') === ['4']);
        foreach (['workstation=2','workstation=3','history=2','history=3','history[]=1','workstation[]=1'] as $query) {
            $this->get('/workspaces/perfectchroma?'.$query)->assertNotFound();
        }
        DB::table('displays')->where('id',1)->update(['is_deleted'=>1]);
        $this->get('/workspaces/perfectchroma?history=1')->assertNotFound();
        $this->get('/workspaces/perfectchroma')->assertOk()->assertViewHas('workspaceData', fn($d)=>$d['history']===null && $d['displays']===[]);
    }

    public function test_creative_assets_are_not_included_in_lum_and_empty_workspace_is_supported(): void
    {
        $user = $this->activeUser('perfectchroma');
        $this->grant($user, 'perfectchroma');
        $this->grant($user, 'perfectlum');
        $this->signIn($user);
        $this->get('/workspaces/perfectlum')->assertRedirect(url('dashboard'))
            ->assertDontSee('assets/chroma')->assertDontSee('Open existing PerfectLum dashboard');
        $this->get('/workspaces/perfectchroma')->assertOk()->assertViewIs('product.chroma.workspace')
            ->assertSee('mini-rail')->assertSee('assets/chroma/workspace.css')
            ->assertViewHas('workspaceData', fn($d)=>$d['history']===null && $d['stations']===[]);
        DB::table('member_product_grants')->where('user_id',$user->id)->where('product_id',DB::table('products')->where('key','perfectchroma')->value('id'))->update(['status'=>'revoked']);
        $this->get('/workspaces/perfectchroma?history=1')->assertForbidden();
    }

    public function test_chroma_calibration_history_is_visible_without_claiming_color_accuracy_or_profile_download(): void
    {
        $user = $this->activeUser('perfectchroma');
        $this->grant($user, 'perfectchroma');
        $this->signIn($user);
        DB::table('facilities')->insert(['id'=>2,'name'=>'Foreign Facility','timezone'=>'UTC']);
        DB::table('workgroups')->insert([
            ['id'=>1,'name'=>'Studio','facility_id'=>1],
            ['id'=>2,'name'=>'Foreign','facility_id'=>2],
        ]);
        DB::table('workstations')->insert([
            ['id'=>1,'name'=>'Creative workstation','workgroup_id'=>1,'app'=>'PerfectChroma'],
            ['id'=>2,'name'=>'Foreign workstation','workgroup_id'=>2,'app'=>'PerfectChroma'],
            ['id'=>3,'name'=>'Medical workstation','workgroup_id'=>1,'app'=>'PerfectLum'],
        ]);
        foreach ([1,2,3] as $id) {
            DB::table('displays')->insert(['id'=>$id,'workstation_id'=>$id,'manufacturer'=>'AOC','model'=>'Monitor '.$id]);
        }
        $header = json_encode(['elements'=>['Date Report Created'=>'2026.10.25 20:12','Software Version'=>'PerfectChroma 1.0.10.r2610123']]);
        DB::table('histories')->insert([
            ['id'=>11,'display_id'=>1,'type'=>2,'time'=>300,'result'=>2,'name'=>'Calibration (Gamma 1.8)',
                'header'=>$header,'steps'=>'[]','measurements'=>json_encode([['X'=>0,'Y'=>136.85,'Z'=>0],['X'=>0,'Y'=>0.13,'Z'=>0]])],
            ['id'=>12,'display_id'=>1,'type'=>3,'time'=>200,'result'=>3,'name'=>'Conformance',
                'header'=>$header,'steps'=>'[]','measurements'=>'[]'],
            ['id'=>13,'display_id'=>1,'type'=>31,'time'=>400,'result'=>2,'name'=>'Create ICC Profile',
                'header'=>$header,'steps'=>'[]','measurements'=>'[]'],
            ['id'=>14,'display_id'=>2,'type'=>2,'time'=>500,'result'=>2,'name'=>'Foreign calibration',
                'header'=>$header,'steps'=>'[]','measurements'=>'[]'],
            ['id'=>15,'display_id'=>3,'type'=>2,'time'=>600,'result'=>2,'name'=>'Medical calibration',
                'header'=>$header,'steps'=>'[]','measurements'=>'[]'],
        ]);

        $response = $this->get('/workspaces/perfectchroma')->assertOk();
        $data = $response->viewData('workspaceData');
        $this->assertSame(11, $data['history']['id']);
        $this->assertSame('calibration', $data['history']['kind']);
        $this->assertSame(['calibration'=>1,'conformance'=>1,'scheduler'=>1,'all'=>2], $data['reportCounts']);
        $this->assertSame([11,12], array_column($data['reports'], 'id'));
        $this->assertSame(11, $data['displays'][0]['calibration']['id']);
        $this->assertSame(12, $data['displays'][0]['conformance']['id']);
        $this->assertSame(1, $data['attentionCount']);
        $this->assertTrue($data['history']['dataQuality']['luminanceAvailable']);
        $this->assertFalse($data['history']['dataQuality']['tristimulusAvailable']);
        $this->assertFalse($data['history']['dataQuality']['fullColorAccuracyAvailable']);
        $this->assertSame(13, $data['profileEvents'][0]['id']);
        $this->assertFalse($data['profileEvents'][0]['fileAvailable']);
        $this->get('/workspaces/perfectchroma?history=12')->assertOk()
            ->assertViewHas('workspaceData', fn ($d) => $d['history']['kind'] === 'conformance');
        foreach ([13,14,15] as $id) {
            $this->get('/workspaces/perfectchroma?history='.$id)->assertNotFound();
        }
    }

    public function test_chroma_latest_report_uses_client_clock_independently_of_selected_history(): void
    {
        $user = $this->activeUser('perfectchroma');
        $this->grant($user, 'perfectchroma');
        $this->signIn($user);
        DB::table('facilities')->where('id',1)->update(['timezone'=>'Asia/Jakarta']);
        DB::table('workgroups')->insert(['id'=>1,'name'=>'Studio','facility_id'=>1]);
        DB::table('workstations')->insert(['id'=>1,'name'=>'Creative','workgroup_id'=>1,'app'=>'PerfectChroma']);
        DB::table('displays')->insert(['id'=>1,'workstation_id'=>1,'model'=>'AOC']);
        foreach ([
            [1,1792998403,'2026.10.26 07:06'], // Legacy wall-clock stored as UTC.
            [2,1792982020,'2026.10.26 09:33'], // Correct Unix time, newer native report.
            [3,1792976714,'2026.02.31 08:05'], // Invalid calendar date must fall back.
        ] as [$id,$time,$date]) {
            DB::table('histories')->insert(['id'=>$id,'display_id'=>1,'name'=>'Conformance '.$id,
                'time'=>$time,'header'=>json_encode(['elements'=>['Date Report Created'=>$date, 'Software Version'=>'PerfectChroma 1.0']])]);
        }
        $data = $this->get('/workspaces/perfectchroma?history=1')->assertOk()->viewData('workspaceData');
        $this->assertSame(1,$data['history']['id']);
        $this->assertSame(2,$data['latestReport']['id']);
        $this->assertSame([2,3,1],array_column($data['reports'],'id'));
        $this->assertSame(2,$data['displays'][0]['conformance']['id']);
        $this->assertSame('client_report',$data['reports'][0]['dateSource']);
        $this->assertSame('stored_timestamp',$data['reports'][1]['dateSource']);
        $this->assertStringContainsString('08:05 WIB · stored time fallback',$data['reports'][1]['date']);
        $this->get('/workspaces/perfectchroma')->assertOk()
            ->assertViewHas('workspaceData',fn($d)=>$d['history']['id']===2);
        $this->assertDatabaseHas('histories',['id'=>1,'time'=>1792998403]);
    }

    public function test_chroma_history_pages_all_records_and_validates_scoped_filters(): void
    {
        $user = $this->activeUser('perfectchroma');
        $this->grant($user,'perfectchroma');
        $this->signIn($user);
        DB::table('workgroups')->insert(['id'=>1,'name'=>'Studio','facility_id'=>1]);
        DB::table('workstations')->insert([
            ['id'=>1,'name'=>'Creative','workgroup_id'=>1,'app'=>'PerfectChroma'],
            ['id'=>2,'name'=>'Medical','workgroup_id'=>1,'app'=>'PerfectLum'],
        ]);
        DB::table('displays')->insert([
            ['id'=>1,'workstation_id'=>1,'model'=>'AOC'],
            ['id'=>2,'workstation_id'=>1,'model'=>'Laptop'],
            ['id'=>3,'workstation_id'=>2,'model'=>'Medical'],
        ]);
        for ($i=1;$i<=125;$i++) {
            DB::table('histories')->insert(['id'=>$i,'display_id'=>1,'type'=>3,'result'=>2,
                'name'=>'Conformance '.$i,'time'=>1792982020+$i,
                'header'=>json_encode(['elements'=>['Date Report Created'=>'2026.10.26 09:33']])]);
        }
        foreach ([[126,1,2,3,'Calibration'],[127,2,3,3,'Laptop failure'],[128,3,3,3,'Medical secret'],[129,1,31,2,'Create ICC Profile']] as [$id,$display,$type,$result,$name]) {
            DB::table('histories')->insert(['id'=>$id,'display_id'=>$display,'type'=>$type,'result'=>$result,
                'name'=>$name,'header'=>json_encode(['elements'=>['Date Report Created'=>'2026.10.25 18:00']])]);
        }
        $data=$this->get('/workspaces/perfectchroma?page=5')->assertOk()->viewData('workspaceData');
        $page=$data['historyPages']['conformance'];
        $this->assertSame(126,$page['total']);
        $this->assertSame(25,count($page['items']));
        $this->assertSame(25,$page['items'][0]['id']);
        $this->assertSame(1,$page['items'][24]['id']);
        $this->assertSame(6,$page['lastPage']);
        $this->assertSame(1,$data['historyPages']['profile']['total']);
        $this->assertSame(20,count($data['reports']));
        $this->get('/workspaces/perfectchroma?page=6')->assertOk()
            ->assertViewHas('workspaceData',fn($d)=>array_column($d['historyPages']['conformance']['items'],'id')===[127]);
        $this->get('/workspaces/perfectchroma?filter_display=2&filter_status=3&q=laptop&date_from=2026-10-25&date_to=2026-10-25')->assertOk()
            ->assertViewHas('workspaceData',fn($d)=>$d['historyPages']['conformance']['total']===1 && $d['historyPages']['calibration']['total']===0);
        $this->get('/workspaces/perfectchroma?filter_display=1&date_from=2026-10-26')->assertOk()
            ->assertViewHas('workspaceData',fn($d)=>$d['historyPages']['conformance']['total']===125 && $d['historyPages']['profile']['total']===0);
        $this->get('/workspaces/perfectchroma?q=no-such-report')->assertOk()
            ->assertViewHas('workspaceData',fn($d)=>$d['historyPages']['conformance']['total']===0);
        $this->get('/workspaces/perfectchroma?filter_display=3')->assertNotFound();
        foreach (['filter_status=9','date_from=2026-02-31','date_from=2026-10-26&date_to=2026-10-25','page=0','page[]=1','q[]=x'] as $query) {
            $this->get('/workspaces/perfectchroma?'.$query)->assertStatus(422);
        }
    }

    public function test_chroma_targets_are_product_scoped_and_wait_for_client_echo(): void
    {
        $user = $this->activeUser('perfectchroma');
        $user->sync_user = 'chroma-native';
        $user->sync_password = 'wire-secret';
        $user->save();
        $this->grant($user, 'perfectchroma', ['workspace:view', 'remote:sync', 'remote:manage']);
        DB::table('products')->where('key', 'perfectchroma')->update(['public_sync_enabled' => 1]);
        $this->signIn($user);
        DB::table('facilities')->insert(['id'=>2,'name'=>'Other','timezone'=>'UTC']);
        DB::table('workgroups')->insert([
            ['id'=>1,'name'=>'Studio','facility_id'=>1],
            ['id'=>2,'name'=>'Other','facility_id'=>2],
        ]);
        DB::table('workstations')->insert([
            ['id'=>1,'name'=>'Creative','workgroup_id'=>1,'app'=>'PerfectChroma','workstation_key'=>'chroma-key'],
            ['id'=>2,'name'=>'Foreign','workgroup_id'=>2,'app'=>'PerfectChroma','workstation_key'=>'foreign-key'],
            ['id'=>3,'name'=>'Medical','workgroup_id'=>1,'app'=>'PerfectLum','workstation_key'=>'lum-key'],
        ]);
        foreach (['CalibrationType'=>['Gamma'=>'Gamma','sRGB'=>'sRGB'],
            'gamut_name'=>['native'=>'Native','sRGB'=>'sRGB','custom'=>'Custom'],
            'ColorTemperatureAdjustment'=>['2'=>'D65','0'=>'D50','20'=>'Custom']] as $name=>$options) {
            DB::table('settings_names')->insert([
                'workstation_id'=>1,'setting_name'=>$name,'setting_value'=>json_encode($options),
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
        foreach (['CalibrationType'=>'Gamma','Gamma'=>'2.2','gamut_name'=>'native',
            'WhiteLevel'=>'120','ColorTemperatureAdjustment'=>'2'] as $name=>$value) {
            DB::table('workstation_preferences')->insert([
                'workstation_id'=>1,'name'=>$name,'value'=>$value,'sync'=>1,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        }
        $payload = ['CalibrationType'=>'Gamma','Gamma'=>'2.4','gamut_name'=>'sRGB',
            'WhiteLevel'=>130,'ColorTemperatureAdjustment'=>'0'];
        $url = route('product.chroma.targets.update', ['product'=>'perfectchroma','workstation'=>1]);
        $this->postJson($url, $payload + ['UsedRegulation'=>'DIN'])->assertUnprocessable();
        $this->postJson(route('product.chroma.targets.update', ['product'=>'perfectchroma','workstation'=>2]), $payload)->assertNotFound();
        $this->postJson(route('product.chroma.targets.update', ['product'=>'perfectchroma','workstation'=>3]), $payload)->assertNotFound();
        $this->postJson($url, array_replace($payload, ['gamut_name'=>'custom']))->assertUnprocessable();
        $this->postJson($url, $payload)->assertOk()->assertJsonPath('targetEditor.delivery.state', 'pending');
        $this->assertDatabaseHas('workstation_preferences', [
            'workstation_id'=>1,'name'=>'Gamma','value'=>'2.4','sync'=>0,
        ]);
        $this->assertDatabaseHas('workstation_preferences', [
            'workstation_id'=>1,'name'=>'WhiteLevel','value'=>'130','sync'=>0,
        ]);
        $this->assertDatabaseMissing('workstation_preferences', ['name'=>'UsedRegulation']);
        $this->get('/workspaces/perfectchroma')->assertOk()
            ->assertViewHas('workspaceData', fn ($d) => $d['targetEditor']['canManage'] && $d['targetEditor']['delivery']['state'] === 'pending');

        $sync = ['header'=>['login'=>'chroma-native','pwd'=>'wire-secret',
            'workstationid'=>'chroma-key','action'=>'PREFERENCES'],'data'=>[]];
        $sent = $this->postJson('/api/sync', $sync)->assertOk()->assertJsonPath('header.result', 4);
        $this->assertSame('2.4', $sent->json('data.Gamma'));
        $this->assertSame('130', $sent->json('data.WhiteLevel'));
        $this->assertDatabaseHas('workstation_preferences', ['workstation_id'=>1,'name'=>'Gamma','sync'=>0]);
        $sync['data'] = ['CalibrationType'=>'Gamma','Gamma'=>'2.4','gamut_name'=>'sRGB',
            'WhiteLevel'=>'130','ColorTemperatureAdjustment'=>'0'];
        $this->postJson('/api/sync', $sync)->assertOk()->assertJsonPath('header.result', 4);
        $this->assertDatabaseHas('workstation_preferences', ['workstation_id'=>1,'name'=>'Gamma','sync'=>1]);
        $this->get('/workspaces/perfectchroma')->assertOk()
            ->assertViewHas('workspaceData', fn ($d) => $d['targetEditor']['delivery']['state'] === 'observed');

        DB::table('member_product_grants')->where('user_id',$user->id)->update(['capabilities'=>json_encode(['workspace:view','remote:sync'])]);
        $this->postJson($url, $payload)->assertForbidden();
    }
    private function chromaTaskFixture(): \App\Models\User
    {
        $user=$this->activeUser('perfectchroma');
        $user->sync_user='chroma-tasks';$user->sync_password='fixture-wire';$user->save();
        $this->grant($user,'perfectchroma',['workspace:view','remote:manage','remote:sync']);
        DB::table('products')->where('key','perfectchroma')->update(['public_sync_enabled'=>1]);
        $this->signIn($user);
        DB::table('facilities')->where('id',1)->update(['timezone'=>'Asia/Jakarta']);
        DB::table('facilities')->insert(['id'=>2,'name'=>'Foreign','timezone'=>'UTC']);
        DB::table('workgroups')->insert([['id'=>1,'name'=>'Creative','facility_id'=>1],['id'=>2,'name'=>'Foreign','facility_id'=>2]]);
        DB::table('workstations')->insert([
            ['id'=>1,'name'=>'Creative','app'=>'PerfectChroma','workstation_key'=>'chroma-task-key','workgroup_id'=>1],
            ['id'=>2,'name'=>'Medical','app'=>'PerfectLum','workstation_key'=>'lum-task-key','workgroup_id'=>1],
            ['id'=>3,'name'=>'Foreign','app'=>'PerfectChroma','workstation_key'=>'foreign-task-key','workgroup_id'=>2],
        ]);
        Schema::table('displays',fn(Blueprint $t)=>$t->integer('client_id')->nullable());
        DB::table('displays')->insert([['id'=>1,'workstation_id'=>1,'client_id'=>101],['id'=>2,'workstation_id'=>2,'client_id'=>201],['id'=>3,'workstation_id'=>3,'client_id'=>301]]);
        foreach(['taskName'=>['cal'=>'Calibration','con'=>'Conformance','awl'=>'Luminance calibration','dtp'=>'Pattern','mmi'=>'Medical QA','icc'=>'ICC'],
            'schedtype'=>['Start-up','Once','Daily','Weekly','Monthly','Quarterly','Semiannually','Annually'],
            'schedtestpattern'=>['GRAYSCALE'=>'Grayscale','RESOLUTION'=>'Resolution','SMPTE'=>'Medical pattern']] as $name=>$values)
            DB::table('settings_names')->insert(['workstation_id'=>1,'setting_name'=>$name,'setting_value'=>json_encode($values)]);
        DB::table('workstation_preferences')->insert(['workstation_id'=>1,'name'=>'UseScheduler','value'=>'true','sync'=>1]);
        Schema::create('tasks',function(Blueprint $t){
            $t->id();$t->integer('display_id');$t->integer('client_id')->nullable();$t->integer('user_id')->nullable();
            foreach(['type','testpattern','startdate','starttime','daysofweek','monthes'] as $c)$t->string($c)->nullable();
            foreach(['schtype','dayofmonth','everynday','everynweek','weekofmonth','nthflag'] as $c)$t->integer($c)->nullable();
            foreach(['status','nextrun','lastrun','deleted','disabled','sync'] as $c)$t->bigInteger($c)->default(0);
            $t->boolean('activation_known')->default(true);$t->timestamps();$t->softDeletes();
            foreach(['displayId','taskId','serverTaskId'] as $c)$t->integer($c)->nullable();
        });
        (require database_path('migrations/2026_10_14_000001_track_native_task_delivery_and_history.php'))->up();
        Schema::create('operations_remote_actions',function(Blueprint $t){$t->id();$t->integer('legacy_task_id');$t->string('transport');$t->string('state');});
        Schema::create('operations_native_schedule_targets',function(Blueprint $t){$t->id();$t->integer('task_id');$t->string('state');$t->timestamp('sent_at')->nullable();$t->timestamp('updated_at')->nullable();});
        return $user;
    }

    private function chromaTaskData(array $changes=[]): array
    {
        return array_replace(['type'=>'cal','display_ids'=>[1],'schedule_type'=>1,
            'start_date'=>now('Asia/Jakarta')->addDays(2)->format('Y-m-d'),'start_time'=>'09:30','enabled'=>true],$changes);
    }

    public function test_chroma_task_creation_keeps_local_time_and_uses_native_delivery_without_claiming_execution(): void
    {
        $this->chromaTaskFixture();
        $url='/workspaces/perfectchroma/tasks/1';
        $created=$this->postJson($url,$this->chromaTaskData())->assertOk()->assertJsonPath('taskWorkspace.items.0.execution.key','not_run')->assertJsonPath('taskWorkspace.items.0.delivery.key','pending');
        $task=DB::table('tasks')->first();
        $this->assertSame($this->chromaTaskData()['start_date'].' 09:30',\Carbon\Carbon::createFromTimestampUTC($task->nextrun)->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $sync=['header'=>['login'=>'chroma-tasks','pwd'=>'fixture-wire','workstationid'=>'chroma-task-key','action'=>'CALTASKS'],'data'=>['tasks'=>[]]];
        $sent=$this->postJson('/api/sync',$sync)->assertOk()->assertJsonPath('header.result',4);
        $payload=$sent->json('data.tasks.0');
        $this->assertSame('cal',$payload['type']);$this->assertSame(101,(int)$payload['displayId']);$this->assertFalse($payload['disabled']);
        $this->assertSame((int)$task->id,(int)$payload['serverTaskId']);
        $this->getJson($url)->assertOk()->assertJsonPath('taskWorkspace.items.0.delivery.key','sent')->assertJsonPath('taskWorkspace.items.0.execution.key','not_run');
        $sync['data']['tasks']=[$payload];
        $this->postJson('/api/sync',$sync)->assertOk()->assertJsonPath('header.result',4);
        $this->getJson($url)->assertOk()->assertJsonPath('taskWorkspace.items.0.delivery.key','reported')->assertJsonPath('taskWorkspace.items.0.execution.key','not_run');
        $this->assertDatabaseHas('tasks',['id'=>$task->id,'sync'=>1,'lastrun'=>0]);
    }

    public function test_chroma_tasks_reject_medical_foreign_lum_unknown_and_past_requests(): void
    {
        $user=$this->chromaTaskFixture();$url='/workspaces/perfectchroma/tasks/1';
        foreach(['mmi','icc','missing'] as $type)$this->postJson($url,$this->chromaTaskData(['type'=>$type]))->assertUnprocessable();
        $this->postJson($url,$this->chromaTaskData(['type'=>'dtp','pattern'=>'SMPTE']))->assertUnprocessable();
        foreach([2,3] as $id){
            $this->postJson($url,$this->chromaTaskData(['display_ids'=>[$id]]))->assertNotFound();
            $this->postJson('/workspaces/perfectchroma/tasks/'.$id,$this->chromaTaskData())->assertNotFound();
        }
        $this->postJson($url,$this->chromaTaskData(['start_date'=>'2001-01-01']))->assertUnprocessable();
        $this->postJson($url,$this->chromaTaskData(['display_ids'=>[1,2]]))->assertNotFound();
        $this->assertSame(0,DB::table('tasks')->count());
        DB::table('member_product_grants')->where('user_id',$user->id)->update(['capabilities'=>json_encode(['workspace:view'])]);
        $this->postJson($url,$this->chromaTaskData())->assertForbidden();
        $this->getJson($url)->assertOk()->assertJsonPath('taskWorkspace.canManage',false);
    }

    public function test_chroma_native_future_task_does_not_inherit_display_execution_and_keeps_reported_schedule(): void
    {
        $this->chromaTaskFixture();
        $start=now('Asia/Jakarta')->addDays(2)->setTime(14,42);
        $echo=['displayId'=>101,'taskId'=>2,'type'=>'con','testpattern'=>'SMPTE','schtype'=>1,
            'startdate'=>$start->format('Y.m.d'),'starttime'=>'14:42','nthflag'=>'true',
            'nextrun'=>$start->timestamp,'lastrun'=>now()->subDay()->timestamp,'status'=>0];
        $wire=['header'=>['login'=>'chroma-tasks','pwd'=>'fixture-wire','workstationid'=>'chroma-task-key','action'=>'CALTASKS'],'data'=>['tasks'=>[$echo]]];
        $this->postJson('/api/sync',$wire)->assertOk()->assertJsonPath('header.result',4);
        $this->assertDatabaseHas('tasks',['client_id'=>2,'lastrun'=>0,'nextrun'=>$start->timestamp,'activation_known'=>0]);
        $row=$this->getJson('/workspaces/perfectchroma/tasks/1')->assertOk()
            ->assertJsonPath('taskWorkspace.items.0.execution.key','not_run')
            ->assertJsonPath('taskWorkspace.items.0.activationKnown',false)
            ->assertJsonPath('taskWorkspace.items.0.delivery.key','reported')->json('taskWorkspace.items.0');
        $this->assertNotNull($row['nextRun']);
        // Repair a row imported before this fix on the next real client echo.
        DB::table('tasks')->update(['lastrun'=>$echo['lastrun'],'nextrun'=>0]);
        $this->postJson('/api/sync',$wire)->assertOk();
        $this->assertDatabaseHas('tasks',['client_id'=>2,'lastrun'=>0,'nextrun'=>$start->timestamp]);
        // Real historical executions after the schedule start must survive import.
        $wire['data']['tasks'][0]=array_replace($echo,['taskId'=>3,'startdate'=>now()->subDays(3)->format('Y.m.d'),'nextrun'=>0]);
        $this->postJson('/api/sync',$wire)->assertOk();
        $this->assertDatabaseHas('tasks',['client_id'=>3,'lastrun'=>$echo['lastrun'],'nextrun'=>0]);
    }

    public function test_chroma_boolean_flag_round_trip_confirms_disable_and_lum_receives_a_boolean(): void
    {
        $this->chromaTaskFixture();
        $start=now('Asia/Jakarta')->addDays(2)->setTime(14,42);
        $echo=['displayId'=>101,'taskId'=>2,'type'=>'con','testpattern'=>'SMPTE','schtype'=>1,
            'startdate'=>$start->format('Y.m.d'),'starttime'=>'14:42','nthflag'=>'true',
            'nextrun'=>$start->timestamp,'lastrun'=>now()->subDay()->timestamp,'status'=>0];
        $wire=['header'=>['login'=>'chroma-tasks','pwd'=>'fixture-wire','workstationid'=>'chroma-task-key','action'=>'CALTASKS'],'data'=>['tasks'=>[$echo]]];
        $this->postJson('/api/sync',$wire)->assertOk();
        $url='/workspaces/perfectchroma/tasks/1';
        $row=$this->getJson($url)->json('taskWorkspace.items.0');
        $this->postJson($url.'/'.$row['id'],['action'=>'toggle','version'=>$row['version'],'enabled'=>false])->assertOk();
        $payload=$this->postJson('/api/sync',$wire)->assertOk()->json('data.tasks.0');
        $this->assertTrue($payload['nthflag']);$this->assertTrue($payload['disabled']);
        $this->assertSame(0,$payload['nextrun']);
        // Actual Chroma full echo omits disabled, emits boolean flags as strings.
        $wire['data']['tasks'][0]=array_replace($echo,['nthflag'=>'true','nextrun'=>0]);
        $this->postJson('/api/sync',$wire)->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('taskWorkspace.items.0.delivery.key','reported')
            ->assertJsonPath('taskWorkspace.items.0.schedule.key','disabled')
            ->assertJsonPath('taskWorkspace.items.0.execution.key','not_run');
        $this->assertDatabaseHas('tasks',['id'=>$row['id'],'sync'=>1,'nextrun'=>0,'disabled'=>1]);
        $task=\App\Models\Task::findOrFail($row['id']);
        DB::table('displays')->where('id',1)->update(['workstation_id'=>2]);
        $task->unsetRelation('display');
        $lum=app(\App\Services\Operations\NativeTaskDelivery::class)->payload($task);
        $this->assertTrue($lum['nthflag']);
    }

    public function test_chroma_task_edits_require_current_version_and_support_disable_and_removal(): void
    {
        $this->chromaTaskFixture();$url='/workspaces/perfectchroma/tasks/1';
        $created=$this->postJson($url,$this->chromaTaskData(['type'=>'con','schedule_type'=>3,'day_of_week'=>4]))->assertOk()->json('taskWorkspace.items.0');
        $this->assertDatabaseHas('tasks',['daysofweek'=>'4','everynweek'=>1,'type'=>'con']);
        $endpoint=$url.'/'.$created['id'];
        $this->postJson($endpoint,['action'=>'toggle','version'=>str_repeat('0',64),'enabled'=>false])->assertStatus(409);
        // An unchanged native echo may change timestamps and date formatting.
        DB::table('tasks')->where('id',$created['id'])->update(['updated_at'=>now()->addMinute(),
            'startdate'=>str_replace('-','.',$created['startDate']),'sync'=>1]);
        $paused=$this->postJson($endpoint,['action'=>'toggle','version'=>$created['version'],'enabled'=>false])->assertOk()->assertJsonPath('taskWorkspace.items.0.enabled',false)->json('taskWorkspace.items.0');
        $this->postJson($endpoint,['action'=>'toggle','version'=>$created['version'],'enabled'=>true])->assertStatus(409);
        $edited=$this->postJson($endpoint,$this->chromaTaskData(['type'=>'con','schedule_type'=>4,'day_of_month'=>15])+['action'=>'edit','version'=>$paused['version']])->assertOk()->json('taskWorkspace.items.0');
        $this->assertDatabaseHas('tasks',['schtype'=>4,'dayofmonth'=>15,'type'=>'con','sync'=>0]);
        $this->postJson($endpoint,['action'=>'delete','version'=>$edited['version']])->assertOk()->assertJsonCount(0,'taskWorkspace.items');
        $this->assertDatabaseHas('tasks',['id'=>$created['id'],'deleted'=>1,'sync'=>0]);
    }

    public function test_chroma_shell_has_official_favicon_and_task_navigation(): void
    {
        $this->chromaTaskFixture();
        $this->get('/workspaces/perfectchroma')->assertOk()->assertSee('assets/chroma/favicon.svg',false)
            ->assertSee('aria-label="PerfectChroma navigation"', false)
            ->assertSee('Add calibration task')->assertSee('Add scheduler task')
            ->assertViewHas('workspaceData',fn($d)=>$d['taskWorkspace']['canManage']&&isset($d['taskWorkspace']['types']['cal'])&&!isset($d['taskWorkspace']['types']['mmi']));
    }

    private function chromaReportFixture(): void
    {
        $this->chromaTaskFixture();
        Schema::table('histories',fn(Blueprint $t)=>$t->softDeletes());
        $rows=[
            [101,1,3,2,'Calibration Conformance (Gamma 2.2)'],
            [102,1,2,3,'Calibration (Gamma 2.2)'],
            [103,1,41,2,'Display Test Pattern'],
            [104,1,10,2,'Display Luminance Calibration'],
            [105,1,11,4,'Display Luminance Conformance'],
            [106,1,31,2,'Create ICC Profile'],
            [107,1,91,2,'MQSA Monitor Inspection'],
            [108,2,3,2,'PerfectLum report'],
            [109,3,3,2,'Foreign facility report'],
            [110,1,3,2,'Deleted conformance'],
            [111,1,2,2,'Disabled calibration'],
        ];
        foreach($rows as [$id,$display,$type,$result,$name])DB::table('histories')->insert([
            'id'=>$id,'display_id'=>$display,'type'=>$type,'result'=>$result,'name'=>$name,
            'header'=>json_encode(['elements'=>['Date Report Created'=>'2026.10.26 10:30:00']]),
            'deleted_at'=>$id===110?now():null,'disabled'=>$id===111,
            'steps'=>json_encode([['name'=>'Visual checks','questions'=>[
                ['text'=>'No artifacts?','answer'=>'Yes'],['text'=>'Artifacts visible?','answer'=>'No','reverse'=>'yes'],
                ['text'=>'Operator note','answer'=>'Reviewed'],
            ]]])]);
        DB::table('tasks')->insert([
            ['id'=>50,'display_id'=>1,'type'=>'con','schtype'=>2],
            ['id'=>51,'display_id'=>2,'type'=>'cal','schtype'=>1],
        ]);
        DB::table('native_history_task_links')->insert([
            ['history_id'=>101,'display_id'=>1,'task_id'=>50,'created_at'=>now()],
            ['history_id'=>102,'display_id'=>1,'task_id'=>51,'created_at'=>now()],
            ['history_id'=>103,'display_id'=>1,'task_id'=>50,'created_at'=>now()],
        ]);
    }

    public function test_chroma_history_reports_unifies_native_creative_results_and_preserves_scope(): void
    {
        $this->chromaReportFixture();
        $data=$this->get('/workspaces/perfectchroma')->assertOk()->viewData('workspaceData');
        $this->assertSame([105,104,103,102,101],array_column($data['historyPages']['all']['items'],'id'));
        $this->assertSame(['calibration'=>1,'conformance'=>1,'scheduler'=>4,'all'=>5],$data['reportCounts']);
        $this->assertSame(102,$data['latestReport']['id']); // Generic scheduler records cannot replace overview colour metrics.
        $this->assertSame(1,$data['taskReportCounts'][50]);
        $rows=collect($data['historyPages']['all']['items'])->keyBy('id');
        $this->assertSame(50,$rows[101]['task']['id']);
        $this->assertNull($rows[102]['task']);$this->assertNull($rows[103]['task']);
        $this->assertArrayNotHasKey('historyExport',$data);
        $scheduler=$this->get('/workspaces/perfectchroma?report_category=scheduler')->assertOk()->viewData('workspaceData');
        $this->assertSame(4,$scheduler['historyPages']['all']['total']);
        $linked=$this->get('/workspaces/perfectchroma?report_task=50')->assertOk()->viewData('workspaceData');
        $this->assertSame([101],array_column($linked['historyPages']['all']['items'],'id'));
        $this->get('/workspaces/perfectchroma?report_task=51')->assertOk()->assertViewHas('workspaceData',fn($d)=>$d['historyPages']['all']['total']===0);
        foreach([106,107,108,109,110,111] as $id)$this->get('/workspaces/perfectchroma/reports/'.$id)->assertNotFound();
        $this->get('/workspaces/perfectchroma/reports/101?workstation=2')->assertNotFound();
        $this->get('/workspaces/perfectchroma/reports/export?workstation=3')->assertNotFound();
        $this->get('/workspaces/perfectlum/reports/101/pdf')->assertNotFound();
    }

    public function test_chroma_report_details_and_pdf_support_scheduler_checks(): void
    {
        $this->chromaReportFixture();
        $report=$this->get('/workspaces/perfectchroma/reports/103')->assertOk()->assertHeader('Cache-Control','no-store, private')->json();
        $this->assertSame('dtp',$report['report']['taskType']);
        $this->assertSame(['Passed','Passed','Reported'],array_column($report['sections'][0]['questions'],'status'));
        $pdf=$this->get('/workspaces/perfectchroma/reports/103/pdf')->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-',$pdf->getContent());
        $this->assertStringContainsString('perfectchroma-report-103.pdf',$pdf->headers->get('content-disposition'));
        $this->get('/workspaces/perfectchroma/reports/export?format=pdf&report_type=dtp')->assertOk()->assertHeader('Content-Type','application/pdf');
    }

    public function test_chroma_history_export_matches_all_filtered_rows_and_neutralizes_csv_formulas(): void
    {
        $this->chromaReportFixture();
        for($i=0;$i<30;$i++)DB::table('histories')->insert(['id'=>200+$i,'display_id'=>1,'type'=>3,'result'=>2,
            'name'=>'=EXCEL-FORMULA-'.$i,'header'=>json_encode(['elements'=>['Date Report Created'=>'2026.10.25 11:00:00']])]);
        $query='?report_category=scheduler&report_type=con&date_from=2026-10-25&date_to=2026-10-25&q=EXCEL';
        $data=$this->get('/workspaces/perfectchroma'.$query.'&page=2')->assertOk()->viewData('workspaceData');
        $this->assertSame(30,$data['historyPages']['all']['total']);$this->assertCount(5,$data['historyPages']['all']['items']);
        $response=$this->get('/workspaces/perfectchroma/reports/export'.$query.'&format=csv&page=2')->assertOk();
        $csv=$response->streamedContent();
        $this->assertSame(30,substr_count($csv,"'=EXCEL-FORMULA-"));
        $this->assertStringNotContainsString('PerfectLum report',$csv);$this->assertStringNotContainsString('MQSA',$csv);
        $this->assertStringContainsString('Performed',$csv);
        $this->assertSame(32,count(explode("\n",$csv))); // Header + 30 rows + trailing newline.
        foreach(['format=html','report_category=medical','report_type=mmi','report_task[]=1','report_task=0','report_category[]=scheduler','date_from=2026-10-27&date_to=2026-10-25'] as $invalid)
            $this->get('/workspaces/perfectchroma/reports/export?'.$invalid)->assertStatus(422);
        $this->get('/workspaces/perfectchroma/reports/export?filter_display=2')->assertNotFound();
        DB::table('facility_product_entitlements')->update(['status'=>'revoked']);
        $this->get('/workspaces/perfectchroma/reports/101')->assertForbidden();
        $this->get('/workspaces/perfectchroma/reports/101/pdf')->assertForbidden();
        $this->get('/workspaces/perfectchroma/reports/export')->assertForbidden();
    }

}
