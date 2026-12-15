<?php

namespace Tests\Feature;

use App\Http\Controllers\HistoriesController;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class HistoryResultsWorkspaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->integer('facility_id'); $t->boolean('enabled')->default(true); $t->boolean('status')->default(true);
            $t->string('name'); $t->softDeletes();
        });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('guard_name'); });
        Schema::create('model_has_roles', function (Blueprint $t) { $t->integer('role_id'); $t->string('model_type'); $t->integer('model_id'); });
        Schema::create('facilities', function (Blueprint $t) { $t->id(); $t->string('name'); $t->softDeletes(); });
        Schema::create('workgroups', function (Blueprint $t) { $t->id(); $t->integer('facility_id'); $t->string('name'); $t->softDeletes(); });
        Schema::create('workstations', function (Blueprint $t) { $t->id(); $t->integer('workgroup_id'); $t->string('name'); $t->softDeletes(); });
        Schema::create('displays', function (Blueprint $t) {
            $t->id(); $t->integer('workstation_id'); $t->boolean('is_deleted')->default(false); $t->softDeletes();
        });
        DB::table('users')->insert(['id' => 1, 'facility_id' => 1, 'name' => 'Reader']);
        DB::table('roles')->insert(['id' => 1, 'name' => 'user', 'guard_name' => 'web']);
        DB::table('model_has_roles')->insert(['role_id' => 1, 'model_id' => 1, 'model_type' => User::class]);
        foreach ([1, 2] as $id) {
            DB::table('facilities')->insert(['id' => $id, 'name' => 'Facility '.$id]);
            DB::table('workgroups')->insert(['id' => $id, 'facility_id' => $id, 'name' => 'Group '.$id]);
            DB::table('workstations')->insert(['id' => $id, 'workgroup_id' => $id, 'name' => 'Station '.$id]);
            DB::table('displays')->insert(['id' => $id, 'workstation_id' => $id]);
        }
        request()->setLaravelSession(app('session')->driver());
        request()->session()->put(['id' => 1, 'role' => 'super']);
    }

    public function test_display_report_link_scopes_the_list_and_exposes_a_confirmation_before_export(): void
    {
        request()->merge(['display_id' => '1', 'facility_id' => '1', 'export' => 'pdf']);
        $view = app(HistoriesController::class)->histories(request());
        $this->assertSame(1, $view->getData()['initialDisplayId']);
        $this->assertSame([], $view->getData()['initialLocationNodes']);
        $this->assertSame('pdf', $view->getData()['initialExport']);
        $html = $view->render();
        $this->assertStringContainsString('data-history-export="excel"', $html);
        $this->assertStringContainsString('data-history-export="pdf"', $html);
        $this->assertStringContainsString('data-history-summary-open', $html);
        $this->assertStringContainsString('rr-open-display', $html);
        $this->assertStringContainsString('data-report-download download', $html);
    }

    public function test_workstation_export_does_not_include_other_displays_in_the_facility(): void
    {
        request()->merge(['facility_id' => 1, 'workstation_id' => 1, 'export' => 'excel']);
        $view = app(HistoriesController::class)->histories(request());
        $this->assertSame(['workstation:1'], $view->getData()['initialLocationNodes']);
        $this->assertSame('excel', $view->getData()['initialExport']);
        $this->assertNull($view->getData()['initialDisplayId']);
    }

    public function test_foreign_display_cannot_be_selected_by_url_even_with_a_stale_super_session(): void
    {
        request()->merge(['display_id' => '2']);
        $this->expectException(ModelNotFoundException::class);
        app(HistoriesController::class)->histories(request());
    }
}
