<?php

namespace Tests\Feature;

use App\Models\OperationsEvent;
use App\Services\Operations\EventRecorder;
use App\Services\Operations\ScopeAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class OperationsFoundationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id')->nullable();
            $table->boolean('enabled');
            $table->boolean('status');
            $table->string('timezone')->nullable();
            $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->softDeletes();
        });
        Schema::create('workgroups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('facility_id');
            $table->softDeletes();
        });
        Schema::create('workstations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workgroup_id');
            $table->softDeletes();
        });
        Schema::create('displays', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workstation_id');
            $table->boolean('is_deleted')->default(false);
            $table->softDeletes();
        });
        $migration = require database_path('migrations/2026_09_30_000003_create_operations_foundation.php');
        $migration->up();

        DB::table('users')->insert([
            ['id' => 1, 'facility_id' => 1, 'enabled' => 1, 'status' => 1],
            ['id' => 2, 'facility_id' => 1, 'enabled' => 1, 'status' => 1],
            ['id' => 3, 'facility_id' => 2, 'enabled' => 1, 'status' => 1],
        ]);
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'super', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'admin', 'guard_name' => 'web'],
            ['id' => 3, 'name' => 'user', 'guard_name' => 'web'],
        ]);
        DB::table('model_has_roles')->insert([
            ['role_id' => 3, 'model_type' => 'App\\Models\\User', 'model_id' => 1],
            ['role_id' => 2, 'model_type' => 'App\\Models\\User', 'model_id' => 2],
            ['role_id' => 1, 'model_type' => 'App\\Models\\User', 'model_id' => 3],
        ]);
        DB::table('facilities')->insert([['id' => 1, 'name' => 'A'], ['id' => 2, 'name' => 'B']]);
        DB::table('workgroups')->insert([['id' => 11, 'facility_id' => 1], ['id' => 21, 'facility_id' => 2]]);
        DB::table('workstations')->insert([['id' => 111, 'workgroup_id' => 11], ['id' => 211, 'workgroup_id' => 21]]);
        DB::table('displays')->insert([['id' => 1111, 'workstation_id' => 111], ['id' => 2111, 'workstation_id' => 211]]);
        request()->setLaravelSession($this->app['session']->driver());
    }

    public function test_session_role_cannot_expand_persisted_read_or_write_scope(): void
    {
        request()->session()->put(['id' => 1, 'role' => 'super']);
        $scope = ScopeAccess::fromRequest(request());

        $this->assertFalse($scope->isSuper());
        $this->assertFalse($scope->canWrite());
        $this->assertSame([1], $scope->facilities()->pluck('id')->all());
        $this->assertSame([1111], $scope->displays()->pluck('id')->all());
        $this->expectException(HttpException::class);
        $scope->authorizeWrite();
    }

    public function test_nested_ids_and_deleted_rows_cannot_escape_facility_scope(): void
    {
        request()->session()->put(['id' => 2, 'role' => 'super']);
        $scope = ScopeAccess::fromRequest(request());
        $this->assertSame(1111, $scope->requireDisplay(1111, 1, 11, 111)->id);
        $this->assertSame([], $scope->displays(2)->pluck('id')->all());

        DB::table('displays')->where('id', 1111)->update(['deleted_at' => now()]);
        $this->assertSame([], $scope->displays()->pluck('id')->all());

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $scope->requireDisplay(2111, 1, 11, 111);
    }

    public function test_legacy_persisted_role_is_recognized_but_session_role_is_not(): void
    {
        DB::table('model_has_roles')->where('model_id', 2)->delete();
        DB::table('model_has_roles')->insert([
            'role_id' => 2, 'model_type' => 'App\\User', 'model_id' => 2,
        ]);
        request()->session()->put(['id' => 2, 'role' => 'user']);
        $scope = ScopeAccess::fromRequest(request());

        $this->assertTrue($scope->canWrite());
        $this->assertFalse($scope->isSuper());
        $this->assertSame([1], $scope->facilities()->pluck('id')->all());

        DB::table('workgroups')->where('id', 11)->update(['deleted_at' => now()]);
        $this->assertSame([], $scope->workstations()->pluck('id')->all());
        $this->assertSame([], $scope->displays()->pluck('id')->all());
    }

    public function test_event_recorder_drops_secrets_and_event_rows_cannot_be_changed(): void
    {
        $recorder = new EventRecorder();
        $event = $recorder->record(1, 2, 'web', 'policy.updated', 'policy', 5, 'Policy revised', [
            'policy_id' => 5,
            'policy_version' => 2,
            'outcome' => 'updated',
            'password' => 'secret',
            'token' => 'secret',
            'raw_payload' => ['password' => 'secret'],
            'reason_code' => 'secret',
        ]);
        $this->assertSame(['policy_id' => 5, 'policy_version' => 2, 'outcome' => 'updated'], $event->metadata);
        $this->assertDatabaseCount('operations_events', 1);

        $event->summary = 'Tampered';
        $this->expectException(\LogicException::class);
        $event->save();
    }
}
