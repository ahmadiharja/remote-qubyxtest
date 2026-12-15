<?php

namespace Tests\Feature;

use App\Http\Controllers\Operations\InsightsController;
use App\Http\Controllers\Operations\OrganizationInfoController;
use App\Http\Controllers\ScopeExplorerController;
use App\Services\Operations\PolicyResolver;
use App\Services\Operations\QaStatusService;
use App\Services\Operations\NativeClientActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// This checkout shares a vendor junction whose Composer PSR-4 root points to
// the primary checkout. Load the controller under test from this worktree.
require_once __DIR__.'/../../app/Http/Controllers/Operations/InsightsController.php';
foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) {
    $loader->addPsr4('App\\', realpath(__DIR__.'/../../app'), true);
    $loader->addPsr4('Tests\\', realpath(__DIR__.'/..'), true);
}

class MyDashboardWidgetsTest extends TestCase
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
            $table->boolean('is_deleted')->default(false); $table->boolean('active')->default(true);
            $table->string('manufacturer')->nullable(); $table->string('model')->nullable();
            $table->string('serial')->nullable(); $table->integer('status')->default(1);
            $table->softDeletes();
        });
        Schema::create('operations_widget_preferences', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary(); $table->json('widgets'); $table->timestamp('updated_at');
        });
        Schema::create('operations_agent_installations', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('workstation_id');
            $table->timestamp('last_seen_at')->nullable(); $table->timestamp('revoked_at')->nullable();
        });
        Schema::create('operations_incidents', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('facility_id'); $table->string('summary');
            $table->string('kind')->default('client_stale'); $table->string('evidence_type')->nullable();
            $table->string('severity'); $table->string('state'); $table->string('subject_type');
            $table->unsignedBigInteger('subject_id'); $table->timestamp('last_seen_at');
        });
        Schema::create('operations_remote_actions', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('facility_id'); $table->unsignedBigInteger('workstation_id');
            $table->string('transport')->default('legacy');
        });
        Schema::create('operations_events', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('facility_id')->nullable();
            $table->string('source'); $table->string('event_type'); $table->string('subject_type');
            $table->unsignedBigInteger('subject_id')->nullable();
        });
        DB::table('users')->insert([
            ['id' => 1, 'facility_id' => 1, 'enabled' => 1, 'status' => 1],
            ['id' => 2, 'facility_id' => 2, 'enabled' => 1, 'status' => 1],
            ['id' => 3, 'facility_id' => 2, 'enabled' => 1, 'status' => 1],
            ['id' => 4, 'facility_id' => 1, 'enabled' => 1, 'status' => 1],
        ]);
        DB::table('roles')->insert([['id' => 1, 'name' => 'admin', 'guard_name' => 'web'], ['id' => 2, 'name' => 'super', 'guard_name' => 'web'], ['id' => 3, 'name' => 'user', 'guard_name' => 'web']]);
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
    }

    public function test_new_user_has_three_sparse_widgets_and_incidents_are_authorized(): void
    {
        DB::table('operations_incidents')->insert([
            ['id' => 1, 'facility_id' => 1, 'summary' => 'A only', 'severity' => 'warning', 'state' => 'open', 'subject_type' => 'workstation', 'subject_id' => 111, 'last_seen_at' => now()],
            ['id' => 2, 'facility_id' => 2, 'summary' => 'B only', 'severity' => 'critical', 'state' => 'open', 'subject_type' => 'workstation', 'subject_id' => 211, 'last_seen_at' => now()],
        ]);
        $widgets = $this->controller()->index($this->request(1))->getData()['widgets'];
        $this->assertSame(['workstation_status', 'display_status', 'latest_incidents'], array_column($widgets, 'key'));
        $this->assertSame([1, 1, 1], array_column($widgets, 'facility_id'));
        $this->assertSame(1, $widgets[0]['data']['workstationStatus']['total']);
        $this->assertSame(0, $widgets[1]['data']['displayStatus']['total']);
        $this->assertSame(['A only'], $widgets[2]['data']['latestIncidents']->pluck('summary')->all());
    }

    public function test_display_widget_counts_only_active_displays_in_authorized_facility(): void
    {
        DB::table('displays')->insert([
            ['id' => 1, 'workstation_id' => 111, 'active' => 1, 'is_deleted' => 0],
            ['id' => 2, 'workstation_id' => 111, 'active' => 0, 'is_deleted' => 0],
            ['id' => 3, 'workstation_id' => 211, 'active' => 1, 'is_deleted' => 0],
        ]);

        $widgets = $this->controller()->index($this->request(1))->getData()['widgets'];
        $status = $widgets[1]['data']['displayStatus'];
        $this->assertSame(1, $status['total']);
        $this->assertSame(1, $status['matrix']['ok']['unknown']);
        $this->assertSame(0, $status['unclassified']);
    }

    public function test_status_matrix_uses_reported_display_status_and_contact_without_implying_ok_for_missing_data(): void
    {
        DB::table('workstations')->where('id', 111)->update(['last_connected' => now('UTC')]);
        DB::table('workstations')->insert([
            ['id' => 112, 'workgroup_id' => 11, 'name' => 'Stale', 'last_connected' => now('UTC')->subHour()],
            ['id' => 113, 'workgroup_id' => 11, 'name' => 'No contact', 'last_connected' => null],
            ['id' => 114, 'workgroup_id' => 11, 'name' => 'Unreported status', 'last_connected' => now('UTC')],
            ['id' => 115, 'workgroup_id' => 11, 'name' => 'No displays', 'last_connected' => null],
        ]);
        DB::table('displays')->insert([
            ['id' => 1, 'workstation_id' => 111, 'status' => 1, 'active' => 1, 'is_deleted' => 0],
            ['id' => 2, 'workstation_id' => 111, 'status' => 2, 'active' => 1, 'is_deleted' => 0],
            ['id' => 3, 'workstation_id' => 112, 'status' => 1, 'active' => 1, 'is_deleted' => 0],
            ['id' => 4, 'workstation_id' => 113, 'status' => 2, 'active' => 1, 'is_deleted' => 0],
            ['id' => 5, 'workstation_id' => 114, 'status' => 0, 'active' => 1, 'is_deleted' => 0],
            ['id' => 6, 'workstation_id' => 211, 'status' => 2, 'active' => 1, 'is_deleted' => 0],
            ['id' => 7, 'workstation_id' => 112, 'status' => 2, 'active' => 0, 'is_deleted' => 0],
            ['id' => 8, 'workstation_id' => 112, 'status' => 2, 'active' => 1, 'is_deleted' => 1],
        ]);
        $widgets = $this->controller()->index($this->request(1))->getData()['widgets'];
        $stations = $widgets[0]['data']['workstationStatus'];
        $displays = $widgets[1]['data']['displayStatus'];

        $this->assertSame(['ok' => ['recent' => 0, 'stale' => 1, 'unknown' => 0],
            'not_ok' => ['recent' => 1, 'stale' => 0, 'unknown' => 1],
            'unreported' => ['recent' => 1, 'stale' => 0, 'unknown' => 1]], $stations['matrix']);
        $this->assertSame(2, $stations['unclassified']);
        $this->assertSame(5, $stations['total']);
        $this->assertSame(['ok' => ['recent' => 1, 'stale' => 1, 'unknown' => 0],
            'not_ok' => ['recent' => 1, 'stale' => 0, 'unknown' => 1],
            'unreported' => ['recent' => 1, 'stale' => 0, 'unknown' => 0]], $displays['matrix']);
        $this->assertSame(1, $displays['unclassified']);
        $this->assertSame(5, $displays['total']);
    }

    public function test_create_edit_reorder_remove_and_user_isolation(): void
    {
        $controller = $this->controller();
        $controller->widgets($this->request(1, 'POST', ['operation' => 'create', 'widget' => 'qa_results', 'title' => 'QA A', 'workgroup_id' => 11]));
        $controller->widgets($this->request(1, 'POST', ['operation' => 'create', 'widget' => 'qa_results', 'title' => 'QA B', 'workstation_id' => 111]));
        $widgets = $this->saved(1);
        $this->assertCount(5, $widgets);
        $this->assertNotSame($widgets[3]['id'], $widgets[4]['id']);
        $this->assertSame(11, $widgets[3]['workgroup_id']);
        $this->assertSame(111, $widgets[4]['workstation_id']);
        $this->assertNull(DB::table('operations_widget_preferences')->where('user_id', 2)->value('widgets'));

        $controller->widgets($this->request(1, 'POST', ['operation' => 'update', 'id' => $widgets[3]['id'], 'title' => 'Updated', 'workstation_id' => 111]));
        $this->assertSame('Updated', $this->saved(1)[3]['title']);
        $controller->widgets($this->request(1, 'POST', ['operation' => 'up', 'id' => $widgets[4]['id']]));
        $this->assertSame($widgets[4]['id'], $this->saved(1)[3]['id']);
        $controller->widgets($this->request(1, 'POST', ['operation' => 'remove', 'id' => $widgets[4]['id']]));
        $this->assertCount(4, $this->saved(1));
    }

    public function test_cross_facility_and_invalid_ancestry_are_rejected_without_saving(): void
    {
        $controller = $this->controller();
        foreach ([
            ['facility_id' => 2],
            ['workgroup_id' => 21],
            ['facility_id' => 1, 'workstation_id' => 211],
        ] as $scope) {
            try {
                $controller->widgets($this->request(1, 'POST', ['operation' => 'create', 'widget' => 'latest_incidents'] + $scope));
                $this->fail('Unauthorized scope was accepted.');
            } catch (ModelNotFoundException $expected) {
                $this->assertNull(DB::table('operations_widget_preferences')->where('user_id', 1)->value('widgets'));
            }
        }
    }

    public function test_layout_persists_only_geometry_and_preserves_scope_and_other_users(): void
    {
        $controller = $this->controller();
        $controller->widgets($this->request(1, 'POST', ['operation' => 'create', 'widget' => 'display_status', 'title' => 'Station displays', 'workstation_id' => 111]));
        $before = $this->saved(1);
        $controller->widgets($this->request(2, 'POST', ['operation' => 'create', 'widget' => 'display_status']));
        $otherBefore = $this->saved(2);
        $layout = array_map(fn ($widget, $index) => ['id' => $widget['id'], 'x' => $index * 3, 'y' => 0, 'w' => 3, 'h' => 4], $before, array_keys($before));
        $request = $this->request(1, 'POST', ['operation' => 'layout', 'layout' => $layout, 'facility_id' => 2]);
        $request->headers->set('Accept', 'application/json');
        $response = $controller->widgets($request);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Your dashboard layout was saved.', $response->getData(true)['message']);
        $after = $this->saved(1);
        foreach ($before as $index => $widget) {
            $this->assertSame(array_diff_key($widget, ['layout' => null]), array_diff_key($after[$index], ['layout' => null]));
            $this->assertSame(['x' => $index * 3, 'y' => 0, 'w' => 3, 'h' => 4], $after[$index]['layout']);
        }
        $this->assertSame($otherBefore, $this->saved(2));
        $rendered = $controller->index($this->request(1))->getData()['widgets'];
        $this->assertSame($after[3]['layout'], $rendered[3]['layout']);
        $controller->widgets($this->request(1, 'POST', ['operation' => 'update', 'id' => $after[3]['id'], 'title' => 'Renamed', 'workstation_id' => 111]));
        $this->assertSame($after[3]['layout'], $this->saved(1)[3]['layout']);
    }

    public function test_layout_rejects_overlap_bounds_foreign_and_stale_widget_ids_atomically(): void
    {
        $controller = $this->controller();
        $controller->widgets($this->request(1, 'POST', ['operation' => 'create', 'widget' => 'workstation_status']));
        $before = $this->saved(1);
        $valid = array_map(fn ($widget, $index) => ['id' => $widget['id'], 'x' => $index * 3, 'y' => 0, 'w' => 3, 'h' => 4], $before, array_keys($before));
        $foreign = $valid; $foreign[0]['id'] = 'another-users-widget';
        $overlap = $valid; $overlap[1]['x'] = 0;
        $outOfBounds = $valid; $outOfBounds[3]['w'] = 6;
        $duplicate = $valid; $duplicate[1]['id'] = $duplicate[0]['id'];
        $small = $valid; $small[0]['w'] = 1;
        $extraField = $valid; $extraField[0]['facility_id'] = 2;
        $huge = $valid; $huge[0]['y'] = 501;
        foreach ([$foreign, $overlap, $outOfBounds, $duplicate, $small, $extraField, $huge, array_slice($valid, 1), []] as $layout) {
            try {
                $controller->widgets($this->request(1, 'POST', ['operation' => 'layout', 'layout' => $layout]));
                $this->fail('Invalid dashboard layout was accepted.');
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertSame($before, $this->saved(1));
            }
        }
    }

    public function test_layout_supports_super_admin_scopes_and_keeps_hidden_widgets_out_of_payload(): void
    {
        $controller = $this->controller();
        $controller->widgets($this->request(3, 'POST', ['operation' => 'create', 'widget' => 'display_status', 'facility_id' => 1]));
        $controller->widgets($this->request(3, 'POST', ['operation' => 'create', 'widget' => 'display_status', 'facility_id' => 2]));
        $before = $this->saved(3);
        $controller->widgets($this->request(3, 'POST', ['operation' => 'hide', 'id' => $before[1]['id']]));
        $controller->widgets($this->request(3, 'POST', ['operation' => 'layout', 'layout' => [
            ['id' => $before[0]['id'], 'x' => 0, 'y' => 0, 'w' => 6, 'h' => 4],
        ]]));
        $saved = $this->saved(3);
        $this->assertSame([1, 2], array_column($saved, 'facility_id'));
        $this->assertSame(['x' => 0, 'y' => 0, 'w' => 6, 'h' => 4], $saved[0]['layout']);
        $this->assertFalse($saved[1]['visible']);
        $this->assertNull($saved[1]['layout']);
    }

    public function test_invalid_stored_geometry_falls_back_and_menu_reorder_clears_positions(): void
    {
        DB::table('operations_widget_preferences')->insert(['user_id' => 1, 'widgets' => json_encode([
            ['id' => 'a', 'key' => 'workstation_status', 'visible' => true, 'facility_id' => 1, 'layout' => ['x' => 11, 'y' => 0, 'w' => 6, 'h' => 4]],
            ['id' => 'b', 'key' => 'display_status', 'visible' => true, 'facility_id' => 1, 'layout' => ['x' => 3, 'y' => 0, 'w' => 3, 'h' => 4]],
        ]), 'updated_at' => now()]);
        $controller = $this->controller();
        $widgets = $controller->index($this->request(1))->getData()['widgets'];
        $this->assertNull($widgets[0]['layout']);
        $this->assertSame(['x' => 3, 'y' => 0, 'w' => 3, 'h' => 4], $widgets[1]['layout']);
        $controller->widgets($this->request(1, 'POST', ['operation' => 'up', 'id' => 'b']));
        $this->assertSame(['b', 'a'], array_column($this->saved(1), 'id'));
        $this->assertSame([null, null], array_column($this->saved(1), 'layout'));
    }

    public function test_saved_layout_reorders_reading_order_by_row_and_column(): void
    {
        $controller = $this->controller();
        $widgets = $controller->index($this->request(1))->getData()['widgets'];
        $controller->widgets($this->request(1, 'POST', ['operation' => 'layout', 'layout' => [
            ['id' => $widgets[0]['id'], 'x' => 0, 'y' => 4, 'w' => 3, 'h' => 4],
            ['id' => $widgets[1]['id'], 'x' => 3, 'y' => 0, 'w' => 3, 'h' => 4],
            ['id' => $widgets[2]['id'], 'x' => 0, 'y' => 0, 'w' => 3, 'h' => 4],
        ]]));
        $this->assertSame([$widgets[2]['id'], $widgets[1]['id'], $widgets[0]['id']], array_column($this->saved(1), 'id'));
        $this->assertSame(['latest_incidents', 'display_status', 'workstation_status'], array_column($controller->index($this->request(1))->getData()['widgets'], 'key'));
    }

    public function test_super_admin_must_explicitly_choose_facility_when_creating_or_editing(): void
    {
        $controller = $this->controller();
        $this->assertSame([], $controller->index($this->request(3))->getData()['widgets']);
        foreach ([[], ['facility_id' => null], ['facility_id' => ''], ['workgroup_id' => 21]] as $input) {
            try {
                $controller->widgets($this->request(3, 'POST', ['operation' => 'create', 'widget' => 'workstation_status'] + $input));
                $this->fail('A super admin created a widget without choosing a Facility.');
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertArrayHasKey('facility_id', $exception->errors());
                $this->assertNull(DB::table('operations_widget_preferences')->where('user_id', 3)->value('widgets'));
            }
        }
        $controller->widgets($this->request(3, 'POST', ['operation' => 'create', 'widget' => 'workstation_status', 'facility_id' => 1]));
        $saved = $this->saved(3);
        $this->assertSame(1, $saved[0]['facility_id']);
        try {
            $controller->widgets($this->request(3, 'POST', ['operation' => 'update', 'id' => $saved[0]['id']]));
            $this->fail('A super admin removed the Facility from a widget.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('facility_id', $exception->errors());
            $this->assertSame($saved, $this->saved(3));
        }
    }

    public function test_admin_implicitly_uses_own_facility_and_cannot_change_widget_to_another_facility(): void
    {
        $controller = $this->controller();
        $controller->widgets($this->request(1, 'POST', ['operation' => 'create', 'widget' => 'latest_incidents']));
        $saved = $this->saved(1);
        $widget = $saved[3];
        $this->assertSame(1, $widget['facility_id']);
        foreach ([['facility_id' => 2], ['workgroup_id' => 21], ['workstation_id' => 211]] as $input) {
            try {
                $controller->widgets($this->request(1, 'POST', ['operation' => 'update', 'id' => $widget['id']] + $input));
                $this->fail('An admin moved a widget outside their Facility.');
            } catch (ModelNotFoundException $exception) {
                $this->assertSame($saved, $this->saved(1));
            }
        }
    }

    public function test_legacy_super_admin_widget_without_facility_requires_configuration_before_reading_data(): void
    {
        DB::table('operations_widget_preferences')->insert(['user_id' => 3, 'widgets' => json_encode([
            ['id' => 'legacy-global', 'key' => 'workstation_status', 'visible' => true],
        ]), 'updated_at' => now()]);
        $controller = $this->controller();
        $widget = $controller->index($this->request(3))->getData()['widgets'][0];
        $this->assertTrue($widget['facility_required']);
        $this->assertSame([], $widget['data']);
        $controller->widgets($this->request(3, 'POST', ['operation' => 'update', 'id' => 'legacy-global', 'facility_id' => 1]));
        $widget = $controller->index($this->request(3))->getData()['widgets'][0];
        $this->assertFalse($widget['facility_required']);
        $this->assertSame(1, $widget['data']['workstationStatus']['total']);
    }

    public function test_legacy_preferences_keep_visibility_order_and_migrate_on_next_write(): void
    {
        DB::table('operations_widget_preferences')->insert(['user_id' => 1, 'widgets' => json_encode([
            ['key' => 'qa_results', 'visible' => false],
            ['key' => 'connectivity', 'visible' => true],
        ]), 'updated_at' => now()]);
        $this->controller()->widgets($this->request(1, 'POST', ['operation' => 'hide', 'widget' => 'connectivity']));
        $saved = $this->saved(1);
        $this->assertCount(2, $saved);
        $this->assertFalse($saved[0]['visible']);
        $this->assertFalse($saved[1]['visible']);
        $this->assertSame('legacy-0-qa_results', $saved[0]['id']);
    }

    public function test_stale_scope_does_not_render_previous_facility_data(): void
    {
        DB::table('operations_widget_preferences')->insert(['user_id' => 1, 'widgets' => json_encode([
            ['id' => 'stale', 'key' => 'latest_incidents', 'visible' => true, 'facility_id' => 2],
        ]), 'updated_at' => now()]);
        $widget = $this->controller()->index($this->request(1))->getData()['widgets'][0];
        $this->assertTrue($widget['scope_unavailable']);
        $this->assertSame([], $widget['data']);
    }

    public function test_insights_get_redirects_to_my_dashboard_with_filters(): void
    {
        $redirect = $this->controller()->legacyIndex($this->request(1, 'GET', ['from' => '2026-09-01']));
        $this->assertStringContainsString('/my-dashboard?from=2026-09-01', $redirect->getTargetUrl());
        $this->assertSame('/my-dashboard', route('operations.my-dashboard', [], false));
    }

    public function test_widget_instances_read_data_from_their_own_scope(): void
    {
        DB::table('operations_remote_actions')->insert(['id' => 7, 'facility_id' => 2, 'workstation_id' => 211]);
        DB::table('operations_incidents')->insert([
            ['id' => 1, 'facility_id' => 1, 'summary' => 'A only', 'severity' => 'warning', 'state' => 'open', 'subject_type' => 'workstation', 'subject_id' => 111, 'last_seen_at' => now()],
            ['id' => 2, 'facility_id' => 2, 'summary' => 'B only', 'severity' => 'critical', 'state' => 'open', 'subject_type' => 'workstation', 'subject_id' => 211, 'last_seen_at' => now()],
            ['id' => 3, 'facility_id' => 2, 'summary' => 'B action', 'severity' => 'warning', 'state' => 'open', 'subject_type' => 'remote_action', 'subject_id' => 7, 'last_seen_at' => now()],
        ]);
        $controller = $this->controller();
        $controller->widgets($this->request(3, 'POST', ['operation' => 'create', 'widget' => 'workstation_status', 'facility_id' => 1]));
        $controller->widgets($this->request(3, 'POST', ['operation' => 'create', 'widget' => 'workstation_status', 'facility_id' => 2]));
        $controller->widgets($this->request(3, 'POST', ['operation' => 'create', 'widget' => 'latest_incidents', 'facility_id' => 2, 'workgroup_id' => 21]));
        $widgets = $controller->index($this->request(3))->getData()['widgets'];
        $this->assertSame(1, $widgets[0]['data']['workstationStatus']['total']);
        $this->assertSame(1, $widgets[1]['data']['workstationStatus']['total']);
        $this->assertSame(['B action', 'B only'], $widgets[2]['data']['latestIncidents']->pluck('summary')->all());
    }

    public function test_organization_info_cannot_select_another_facility(): void
    {
        $this->expectException(ModelNotFoundException::class);
        (new OrganizationInfoController())->index($this->request(1, 'GET', ['facility_id' => 2]));
    }

    public function test_hierarchy_read_is_limited_to_signed_in_facility(): void
    {
        $explorer = new ScopeExplorerController();
        $response = $explorer->facilities($this->request(1));
        $this->assertSame([1], array_column($response->getData(true)['items'], 'id'));
        $this->assertSame(1, $response->getData(true)['summary']['workstations']);
        $this->assertSame([11], array_column($explorer->children($this->request(1), 'facility', 1)->getData(true)['items'], 'id'));
        $this->expectException(ModelNotFoundException::class);
        $explorer->children($this->request(1), 'facility', 2);
    }

    public function test_hierarchy_marks_reader_role_as_read_only(): void
    {
        $explorer = new ScopeExplorerController();
        $view = $explorer->index($this->request(4));
        $this->assertFalse($view->getData()['canWrite']);
        $this->assertSame([1], array_column($explorer->facilities($this->request(4))->getData(true)['items'], 'id'));
    }

    public function test_archived_agent_contact_does_not_make_the_pc_client_recent(): void
    {
        DB::table('workstations')->where('id', 111)->update(['last_connected' => now('UTC')->subHour()]);
        DB::table('operations_agent_installations')->insert(['workstation_id' => 111, 'last_seen_at' => now('UTC')]);
        $widgets = $this->controller()->index($this->request(1))->getData()['widgets'];
        $this->assertSame(0, $widgets[0]['data']['workstationStatus']['recent']);
        $this->assertSame(1, $widgets[0]['data']['workstationStatus']['stale']);
        $request = $this->request(1);
        $this->app->instance('request', $request);
        $this->app['view']->share('errors', new \Illuminate\Support\ViewErrorBag());
        $organization = (new OrganizationInfoController())->index($request)->getOriginalContent()->getData();
        $this->assertSame('stale', $organization['connection']['state']);
    }

    public function test_unsupported_inventory_widget_is_not_rendered_or_offered_and_read_does_not_erase_preferences(): void
    {
        $stored = json_encode([
            ['id' => 'inventory', 'key' => 'inventory_coverage', 'visible' => true, 'facility_id' => 1],
            ['id' => 'native', 'key' => 'workstation_status', 'visible' => true, 'facility_id' => 1],
        ]);
        DB::table('operations_widget_preferences')->insert(['user_id' => 1, 'widgets' => $stored, 'updated_at' => now()]);
        $data = $this->controller()->index($this->request(1))->getData();
        $this->assertSame(['native'], array_column($data['widgets'], 'id'));
        $this->assertArrayNotHasKey('inventory_coverage', $data['widgetCatalog']);
        $this->assertSame($stored, DB::table('operations_widget_preferences')->where('user_id', 1)->value('widgets'));
        try {
            $this->controller()->widgets($this->request(1, 'POST', ['operation' => 'create', 'widget' => 'inventory_coverage']));
            $this->fail('Unsupported inventory widget was accepted.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('widget', $exception->errors());
        }
    }

    public function test_current_client_findings_and_events_exclude_archived_agent_evidence_without_deleting_it(): void
    {
        DB::table('operations_remote_actions')->insert([
            ['id' => 1, 'facility_id' => 1, 'workstation_id' => 111, 'transport' => 'legacy'],
            ['id' => 2, 'facility_id' => 1, 'workstation_id' => 111, 'transport' => 'agent_v1'],
        ]);
        foreach ([
            [1, 'client_stale', 'workstation', 111, 'workstation'],
            [2, 'qa_failed', 'display', 1, 'legacy_qa_task'],
            [3, 'agent_stale', 'workstation', 111, 'agent_installation'],
            [4, 'qa_failed', 'display', 1, 'agent_result'],
            [5, 'remote_action_failed', 'remote_action', 1, 'remote_action'],
            [6, 'remote_action_failed', 'remote_action', 2, 'remote_action'],
        ] as [$id, $kind, $subject, $subjectId, $evidence]) {
            DB::table('operations_incidents')->insert(['id' => $id, 'facility_id' => 1, 'summary' => 'Finding '.$id,
                'kind' => $kind, 'subject_type' => $subject, 'subject_id' => $subjectId, 'evidence_type' => $evidence,
                'severity' => 'warning', 'state' => 'open', 'last_seen_at' => now()]);
        }
        foreach ([
            [1, 'legacy_sync', 'action.sent', 'remote_action', 1],
            [2, 'web', 'action.requested', 'remote_action', 2],
            [3, 'web', 'agent.grant_issued', 'enrollment_grant', 1],
            [4, 'agent_v1', 'agent.result_received', 'agent_result', 1],
            [5, 'reconcile', 'incident.opened', 'incident', 1],
            [6, 'reconcile', 'incident.opened', 'incident', 4],
            [7, 'web', 'policy.created', 'policy', 1],
        ] as [$id, $source, $type, $subject, $subjectId]) {
            DB::table('operations_events')->insert(['id' => $id, 'facility_id' => 1, 'source' => $source,
                'event_type' => $type, 'subject_type' => $subject, 'subject_id' => $subjectId]);
        }
        $this->assertSame([1, 2, 5], NativeClientActivity::incidents(DB::table('operations_incidents'))->orderBy('id')->pluck('id')->all());
        $this->assertSame([1, 5, 7], NativeClientActivity::events(DB::table('operations_events'))->orderBy('id')->pluck('id')->all());
        $widgets = $this->controller()->index($this->request(1))->getData()['widgets'];
        $this->assertSame([5, 2, 1], $widgets[2]['data']['latestIncidents']->pluck('id')->all());
        $this->assertSame(6, DB::table('operations_incidents')->count());
        $this->assertSame(7, DB::table('operations_events')->count());
    }


    private function scheduledTaskFixtures(): void
    {
        Schema::create('display_preferences', function (Blueprint $t) {
            $t->integer('display_id'); $t->string('name'); $t->string('value');
        });
        Schema::create('task_types', function (Blueprint $t) { $t->string('key'); $t->string('title'); });
        Schema::create('tasks', function (Blueprint $t) { $t->boolean('activation_known')->default(true);
            $t->id(); $t->integer('display_id'); $t->string('type')->default('dtp'); $t->integer('schtype')->default(1);
            $t->bigInteger('nextrun')->default(0); $t->bigInteger('lastrun')->default(0); $t->string('startdate')->nullable(); $t->string('starttime')->nullable();
            $t->boolean('deleted')->default(false); $t->boolean('disabled')->default(false); $t->softDeletes();
        });
        Schema::create('qa_tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('name'); $t->bigInteger('nextdate'); $t->boolean('deleted')->default(false); $t->timestamps(); $t->softDeletes();
        });
        DB::table('task_types')->insert([['key'=>'dtp','title'=>'Display Test Pattern'],['key'=>'cal','title'=>'Calibration']]);
        DB::table('facilities')->update(['timezone'=>'Asia/Jakarta']);
        DB::table('displays')->insert([
            ['id'=>1,'workstation_id'=>111,'active'=>1,'model'=>'A display'],
            ['id'=>2,'workstation_id'=>211,'active'=>1,'model'=>'Foreign display'],
            ['id'=>3,'workstation_id'=>111,'active'=>0,'model'=>'Inactive display'],
        ]);
    }

    public function test_schedule_widget_counts_tasks_across_scheduler_calibration_and_qa_with_facility_scope(): void
    {
        $this->scheduledTaskFixtures();
        $now=\Carbon\CarbonImmutable::parse('2026-10-14 10:00:00', 'Asia/Jakarta');
        \Carbon\CarbonImmutable::setTestNow($now);
        try {
            DB::table('tasks')->insert(['id'=>1,'display_id'=>1,'nextrun'=>$now->subHour()->timestamp]);
            DB::table('tasks')->insert(['id'=>2,'display_id'=>1,'type'=>'cal','nextrun'=>$now->subDay()->timestamp]);
            DB::table('tasks')->insert(['id'=>3,'display_id'=>1,'nextrun'=>$now->addDay()->timestamp]);
            DB::table('tasks')->insert(['id'=>4,'display_id'=>2,'nextrun'=>$now->subHour()->timestamp]);
            DB::table('tasks')->insert(['id'=>5,'display_id'=>3,'nextrun'=>$now->subHour()->timestamp]);
            DB::table('tasks')->insert(['id'=>6,'display_id'=>1,'disabled'=>1,'nextrun'=>$now->subHour()->timestamp]);
            DB::table('tasks')->insert(['id'=>7,'display_id'=>1,'deleted'=>1,'nextrun'=>$now->subHour()->timestamp]);
            DB::table('tasks')->insert(['id'=>8,'display_id'=>1,'lastrun'=>$now->subHour()->timestamp,'startdate'=>'2026-10-13','starttime'=>'19:30']);
            DB::table('tasks')->insert(['id'=>9,'display_id'=>1,'schtype'=>0,'startdate'=>'2026-10-13','starttime'=>'19:30']);
            DB::table('tasks')->insert(['id'=>10,'display_id'=>1]);
            DB::table('tasks')->insert(['id'=>11,'display_id'=>1,'nextrun'=>$now->subHours(2)->timestamp,'lastrun'=>$now->subHour()->timestamp]);
            DB::table('qa_tasks')->insert(['id'=>1,'display_id'=>1,'name'=>'QA later today','updated_at'=>$now,'nextdate'=>$now->addHour()->timestamp]);
            DB::table('qa_tasks')->insert(['id'=>2,'display_id'=>1,'name'=>'Deleted QA','nextdate'=>$now->subDay()->timestamp,'deleted_at'=>$now]);
            $this->controller()->widgets($this->request(1,'POST',['operation'=>'create','widget'=>'scheduled_tasks','workgroup_id'=>11]));
            $widgets=$this->controller()->index($this->request(1))->getData()['widgets'];
            $summary=collect($widgets)->firstWhere('key','scheduled_tasks')['data']['scheduledTasks'];
            $this->assertSame(['overdue'=>2,'due_today'=>1,'upcoming'=>1],$summary['counts']);
            $this->assertSame(4,$summary['total']);
            $this->assertSame(1,$summary['startup']); $this->assertSame(1,$summary['unknown']);
            $this->assertSame(['Calibration','Scheduler','QA','Scheduler'],array_column($summary['rows'],'kind'));
            $this->assertStringContainsString('/displays-calibration?', $summary['rows'][0]['url']);
            $this->assertStringContainsString('display_id=1', $summary['rows'][1]['url']);
            $this->assertSame('2026-10-14T09:00:00+07:00',$summary['rows'][1]['due_iso']);
        } finally { \Carbon\CarbonImmutable::setTestNow(); }
    }

    public function test_schedule_widget_keeps_confirmed_perfectlum_measurements_pending_until_the_result_window_ends(): void
    {
        $this->scheduledTaskFixtures();
        Schema::table('workstations', fn (Blueprint $t) => $t->string('app')->nullable());
        Schema::table('tasks', fn (Blueprint $t) => $t->boolean('sync')->default(false));
        Schema::create('native_task_deliveries', function (Blueprint $t) {
            $t->unsignedInteger('task_id')->primary();
            $t->timestamp('observed_at')->nullable();
        });
        $now = \Carbon\CarbonImmutable::parse('2026-10-14 03:00:00', 'UTC');
        \Carbon\CarbonImmutable::setTestNow($now);
        try {
            DB::table('workstations')->where('id', 111)->update(['app' => 'PerfectLum 4 for Vendor']);
            foreach ([1 => 'cal', 2 => 'awl', 3 => 'con', 4 => 'dtp'] as $id => $type) {
                DB::table('tasks')->insert([
                    'id' => $id, 'display_id' => 1, 'type' => $type,
                    'nextrun' => $now->subMinutes(20)->addSecond()->timestamp, 'sync' => $id !== 3,
                ]);
                DB::table('native_task_deliveries')->insert([
                    'task_id' => $id, 'observed_at' => $id === 2 ? null : $now->subHour(),
                ]);
            }
            $this->controller()->widgets($this->request(1, 'POST', [
                'operation' => 'create', 'widget' => 'scheduled_tasks', 'workstation_id' => 111,
            ]));
            $read = fn () => collect($this->controller()->index($this->request(1))->getData()['widgets'])
                ->firstWhere('key', 'scheduled_tasks')['data']['scheduledTasks'];
            $summary = $read();
            $this->assertSame(4, $summary['total']);
            $this->assertSame(3, $summary['counts']['overdue']);
            $this->assertSame(1, $summary['counts']['awaiting']);
            $this->assertSame('awaiting', collect($summary['rows'])->firstWhere('id', 1)['state']);
            $viewData = ['data' => ['scheduledTasks' => $summary], 'canWrite' => false];
            $this->view('operations.partials.scheduled-task-widget', $viewData)
                ->assertSee('Awaiting result')->assertSee('data-task-count="awaiting"', false);
            $this->view('operations.partials.widget-detail', $viewData + [
                'widget' => ['key' => 'scheduled_tasks'], 'scopeLabel' => 'Workstation', 'timezone' => 'UTC',
            ])->assertSee('Awaiting result');

            DB::table('workstations')->where('id', 111)->update(['app' => 'PerfectChroma']);
            $this->assertSame(4, $read()['counts']['overdue']);
            DB::table('workstations')->where('id', 111)->update(['app' => 'PerfectLum']);
            \Carbon\CarbonImmutable::setTestNow($now->addSecond());
            $this->assertSame(4, $read()['counts']['overdue']);
        } finally {
            \Carbon\CarbonImmutable::setTestNow();
        }
    }

    public function test_schedule_widget_counts_all_tasks_but_limits_preview_and_converts_missing_due_in_facility_time(): void
    {
        $this->scheduledTaskFixtures();
        $now=\Carbon\CarbonImmutable::parse('2026-10-14 10:00:00','Asia/Jakarta');
        \Carbon\CarbonImmutable::setTestNow($now);
        try {
            foreach(range(1,10) as $id) DB::table('tasks')->insert(['display_id'=>1,'nextrun'=>$now->subHours($id)->timestamp]);
            DB::table('tasks')->insert(['display_id'=>1,'startdate'=>'2026.10.14','starttime'=>'09:30']);
            $this->controller()->widgets($this->request(1,'POST',['operation'=>'create','widget'=>'scheduled_tasks','workstation_id'=>111]));
            $summary=collect($this->controller()->index($this->request(1))->getData()['widgets'])->firstWhere('key','scheduled_tasks')['data']['scheduledTasks'];
            $this->assertSame(11,$summary['total']);$this->assertSame(11,$summary['counts']['overdue']);$this->assertCount(8,$summary['rows']);
            $times=array_column($summary['rows'],'due_timestamp');$sorted=$times;sort($sorted);$this->assertSame($sorted,$times);
            DB::table('tasks')->where('nextrun','>',0)->delete();
            $summary=collect($this->controller()->index($this->request(1))->getData()['widgets'])->firstWhere('key','scheduled_tasks')['data']['scheduledTasks'];
            $this->assertSame('2026-10-14T09:30:00+07:00',$summary['rows'][0]['due_iso']);
            DB::table('tasks')->delete();
            $summary=collect($this->controller()->index($this->request(1))->getData()['widgets'])->firstWhere('key','scheduled_tasks')['data']['scheduledTasks'];
            $this->assertSame(0,$summary['total']);$this->assertSame([],$summary['rows']);
        } finally { \Carbon\CarbonImmutable::setTestNow(); }
    }

    private function controller(): InsightsController
    {
        return new InsightsController($this->app->make(QaStatusService::class), $this->app->make(PolicyResolver::class));
    }

    private function request(int $userId, string $method = 'GET', array $input = []): Request
    {
        $request = Request::create('/my-dashboard', $method, $input);
        $request->setLaravelSession($this->app['session']->driver());
        $request->session()->put('id', $userId);
        return $request;
    }

    private function saved(int $userId): array
    {
        return json_decode(DB::table('operations_widget_preferences')->where('user_id', $userId)->value('widgets'), true);
    }
}
