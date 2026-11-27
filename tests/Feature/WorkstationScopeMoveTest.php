<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WorkstationScopeMoveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('facilities', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->string('name');
            $table->softDeletes();
        });
        Schema::create('workgroups', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('facility_id');
            $table->string('name');
            $table->softDeletes();
        });
        Schema::create('workstations', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('workgroup_id');
            $table->string('workstation_key');
            $table->string('name');
            $table->boolean('workgroup_managed_by_server')->default(false);
            $table->softDeletes();
        });
        Schema::create('displays', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('workstation_id');
            $table->boolean('is_deleted')->default(false);
            $table->softDeletes();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('facility_id');
            $table->string('sync_user');
            $table->string('sync_password');
            $table->integer('status');
            $table->integer('enabled');
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('guard_name');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id'); $table->string('model_type'); $table->unsignedBigInteger('model_id');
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
        (require database_path('migrations/2026_10_01_000001_add_managed_native_policy_default.php'))->up();

        DB::table('facilities')->insert([
            ['id' => 1, 'name' => 'Facility A'],
            ['id' => 2, 'name' => 'Facility B'],
        ]);
        DB::table('workgroups')->insert([
            ['id' => 11, 'facility_id' => 1, 'name' => 'Workgroup A'],
            ['id' => 12, 'facility_id' => 1, 'name' => 'Workgroup B'],
            ['id' => 21, 'facility_id' => 2, 'name' => 'Workgroup C'],
        ]);
        DB::table('workstations')->insert([
            'id' => 101,
            'workgroup_id' => 11,
            'workstation_key' => 'test-workstation',
            'name' => 'Test workstation',
        ]);
        DB::table('workstations')->insert([
            'id' => 201,
            'workgroup_id' => 21,
            'workstation_key' => 'foreign-workstation',
            'name' => 'Foreign workstation',
        ]);
        DB::table('users')->insert([
            ['id' => 1, 'facility_id' => 1, 'sync_user' => 'test-sync', 'sync_password' => 'test-password', 'status' => 1, 'enabled' => 1],
            ['id' => 2, 'facility_id' => 1, 'sync_user' => 'admin-sync', 'sync_password' => 'admin-password', 'status' => 1, 'enabled' => 1],
            ['id' => 3, 'facility_id' => 1, 'sync_user' => 'reader-sync', 'sync_password' => 'reader-password', 'status' => 1, 'enabled' => 1],
        ]);
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'super', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'admin', 'guard_name' => 'web'],
            ['id' => 3, 'name' => 'user', 'guard_name' => 'web'],
        ]);
        DB::table('model_has_roles')->insert([
            ['role_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 1],
            ['role_id' => 2, 'model_type' => 'App\\Models\\User', 'model_id' => 2],
            ['role_id' => 3, 'model_type' => 'App\\Models\\User', 'model_id' => 3],
        ]);
    }

    public function test_web_move_is_kept_when_client_replays_its_old_group(): void
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureActiveSession::class,
            \App\Http\Middleware\auth::class,
        ]);

        $this->postJson('/api/sync', $this->selectGroupPayload(12))
            ->assertOk()
            ->assertJsonPath('header.result', 4);
        $this->assertDatabaseHas('workstations', [
            'id' => 101, 'workgroup_id' => 12, 'workgroup_managed_by_server' => 0,
        ]);

        $this->withSession(['id' => 1, 'role' => 'super'])
            ->postJson('/api/workstation-modal/101/move', ['workgroup_id' => 11])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseHas('workstations', [
            'id' => 101, 'workgroup_id' => 11, 'workgroup_managed_by_server' => 1,
        ]);

        $this->postJson('/api/sync', $this->selectGroupPayload(12))
            ->assertOk()
            ->assertJsonPath('header.result', 4);
        $this->assertDatabaseHas('workstations', [
            'id' => 101, 'workgroup_id' => 11, 'workgroup_managed_by_server' => 1,
        ]);

        DB::table('workgroups')->where('id', 12)->delete();
        $this->postJson('/api/sync', $this->selectGroupPayload(12))
            ->assertOk()
            ->assertJsonPath('header.result', 4);
        $this->assertDatabaseHas('workstations', [
            'id' => 101, 'workgroup_id' => 11, 'workgroup_managed_by_server' => 1,
        ]);
    }

    public function test_web_move_rejects_a_workgroup_in_another_facility(): void
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureActiveSession::class,
            \App\Http\Middleware\auth::class,
        ]);

        $this->withSession(['id' => 1, 'role' => 'super'])
            ->postJson('/api/workstation-modal/101/move', ['workgroup_id' => 21])
            ->assertStatus(422);
        $this->assertDatabaseHas('workstations', [
            'id' => 101, 'workgroup_id' => 11, 'workgroup_managed_by_server' => 0,
        ]);
    }

    public function test_admin_can_move_within_own_facility(): void
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureActiveSession::class,
            \App\Http\Middleware\auth::class,
        ]);

        $this->withSession(['id' => 2, 'role' => 'admin'])
            ->postJson('/api/workstation-modal/101/move', ['workgroup_id' => 12])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseHas('workstations', [
            'id' => 101, 'workgroup_id' => 12, 'workgroup_managed_by_server' => 1,
        ]);
    }

    public function test_admin_cannot_move_foreign_source_or_target_even_with_super_session_role(): void
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureActiveSession::class,
            \App\Http\Middleware\auth::class,
        ]);

        $this->withSession(['id' => 2, 'role' => 'super'])
            ->postJson('/api/workstation-modal/201/move', ['workgroup_id' => 11])
            ->assertNotFound();
        $this->withSession(['id' => 2, 'role' => 'super'])
            ->postJson('/api/workstation-modal/101/move', ['workgroup_id' => 21])
            ->assertStatus(422);
        $this->assertDatabaseHas('workstations', ['id' => 101, 'workgroup_id' => 11]);
        $this->assertDatabaseHas('workstations', ['id' => 201, 'workgroup_id' => 21]);
    }

    public function test_reader_cannot_move_even_with_admin_session_role(): void
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureActiveSession::class,
            \App\Http\Middleware\auth::class,
        ]);

        $this->withSession(['id' => 3, 'role' => 'admin'])
            ->postJson('/api/workstation-modal/101/move', ['workgroup_id' => 12])
            ->assertForbidden();
        $this->assertDatabaseHas('workstations', ['id' => 101, 'workgroup_id' => 11]);
    }

    private function selectGroupPayload(int $groupId): array
    {
        return [
            'header' => [
                'login' => 'test-sync',
                'pwd' => 'test-password',
                'workstationid' => 'test-workstation',
                'action' => 'SELECTGROUP',
            ],
            'data' => ['id' => $groupId],
        ];
    }
}
