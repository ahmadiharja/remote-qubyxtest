<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Models\Workstation;
use App\Services\Operations\ClientAvailability;
use App\Services\Operations\DashboardAttention;
use App\Support\PerfectLumClient;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class LumDashboardTest extends TestCase
{
    public function test_display_and_measurement_alerts_have_distinct_meanings_and_do_not_duplicate_displays(): void
    {
        $base = [
            'manufacturer' => 'AOC', 'model' => '24', 'serial' => 'ABC', 'fac_name' => 'West',
            'wg_name' => 'Room', 'ws_name' => 'PC', 'status' => 1,
        ];
        $monitored = [
            ['id' => 1, 'status' => 0, 'errors' => '[{"message":"AAPM Error: 25.7869>15"}]'] + $base,
            ['id' => 2] + $base, ['id' => 3] + $base, ['id' => 4] + $base,
        ];
        $qa = collect([1 => ['result' => 'failed'], 2 => ['result' => 'pass'],
            3 => ['result' => 'no_result'], 4 => ['result' => 'run_error']]);
        $actions = DashboardAttention::rows($monitored, $qa, [1 => 1796700000, 2 => 1796700000]);
        $this->assertSame([1, 4, 2], array_column($actions, 'id'));
        $this->assertStringContainsString('GSDF deviation 25.7869% (limit 15%)', $actions[0]['reason']);
        $this->assertStringContainsString('Due since', $actions[2]['reason']);
        $this->assertTrue($actions[2]['openTasks']);
        $this->assertSame('One or more QA checks failed', DashboardAttention::error('QA Steps Not OK'));
        $this->assertSame('Inspect sensor', DashboardAttention::error('Inspect sensor'));
    }

    public function test_client_summary_counts_one_offline_client_and_excludes_another_product_and_unknown_contact(): void
    {
        Schema::create('workstations', function (Blueprint $t) {
            $t->id(); $t->string('app'); $t->timestamp('last_connected')->nullable();
        });
        Schema::create('displays', function (Blueprint $t) { $t->id(); $t->integer('workstation_id'); });
        DB::table('workstations')->insert([
            ['id' => 1, 'app' => 'PerfectLum for OEM', 'last_connected' => now()->subDay()],
            ['id' => 2, 'app' => 'PerfectLum', 'last_connected' => now()->subMinute()],
            ['id' => 3, 'app' => 'PerfectLum', 'last_connected' => null],
            ['id' => 4, 'app' => 'PerfectChroma', 'last_connected' => now()->subDay()],
        ]);
        DB::table('displays')->insert([['workstation_id' => 1], ['workstation_id' => 1], ['workstation_id' => 4]]);
        $query = Workstation::query();
        PerfectLumClient::workstations($query);
        $clients = app(ClientAvailability::class);
        $this->assertSame([1], $clients->offlineIds($query));
        $joined = $query->toBase()->leftJoin('displays', 'displays.workstation_id', '=', 'workstations.id');
        $this->assertSame([1], $clients->offlineIds($joined));
    }

    public function test_dashboard_has_scoped_drilldowns_and_keeps_the_hardware_status_separate(): void
    {
        $this->view('dashboard.partials.overview', [
            'displayTotal' => 15, 'displayExcluded' => 6, 'displayFacilityId' => 4,
            'd_ok' => 9, 'd_fail' => 0, 'd_past_issue' => 0, 'workstations' => 7, 'due_tasks' => 2,
            'qaCounts' => ['issue'=>1, 'pass'=>5], 'offlineClients' => 3, 'overdueTasks' => 1,
        ])->assertSee('15 total · 9 monitored · 6 excluded')
            ->assertSee('QA failed')->assertSee('Tasks overdue')->assertSee('Clients offline')->assertSee('QA passed')
            ->assertSee('9 OK')->assertSee('0 Not OK')
            ->assertSee('workstations-management?facility_id=4&type=offline')
            ->assertSee('qa-overview?facility_id=4&monitored=1&result=issue')
            ->assertSee('qa-overview?facility_id=4&monitored=1&result=pass');
    }

    public function test_awaiting_measurements_do_not_inflate_overdue_kpi_or_attention_list(): void
    {
        Schema::create('facilities', function (Blueprint $t) { $t->id(); $t->string('timezone')->default('UTC'); $t->softDeletes(); });
        Schema::create('workgroups', function (Blueprint $t) { $t->id(); $t->integer('facility_id'); $t->softDeletes(); });
        Schema::create('workstations', function (Blueprint $t) {
            $t->id(); $t->integer('workgroup_id'); $t->string('app'); $t->timestamp('last_connected')->nullable(); $t->softDeletes();
        });
        Schema::create('displays', function (Blueprint $t) {
            $t->id(); $t->integer('workstation_id'); $t->boolean('is_deleted')->default(false); $t->softDeletes();
        });
        Schema::create('display_preferences', function (Blueprint $t) { $t->integer('display_id'); $t->string('name'); $t->string('value'); });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('type')->default('cal'); $t->integer('schtype')->default(2);
            $t->boolean('sync')->default(true); $t->integer('nextrun'); $t->integer('lastrun')->default(0);
            $t->string('startdate')->nullable(); $t->string('starttime')->nullable(); $t->softDeletes();
            $t->boolean('deleted')->default(false); $t->boolean('disabled')->default(false); $t->boolean('activation_known')->default(true);
        });
        Schema::create('qa_tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->integer('nextdate'); $t->boolean('deleted'); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('native_task_deliveries', function (Blueprint $t) {
            $t->integer('task_id'); $t->integer('display_id'); $t->timestamp('observed_at');
        });
        DB::table('facilities')->insert(['id' => 1]);
        DB::table('workgroups')->insert(['id' => 2, 'facility_id' => 1]);
        DB::table('workstations')->insert(['id' => 3, 'workgroup_id' => 2, 'app' => 'PerfectLum']);
        DB::table('displays')->insert([['id'=>4, 'workstation_id'=>3], ['id'=>5, 'workstation_id'=>3]]);
        $now = now()->timestamp;
        DB::table('tasks')->insert([
            ['id'=>6, 'display_id'=>4, 'nextrun'=>$now-60],
            ['id'=>7, 'display_id'=>5, 'nextrun'=>$now-2400],
            ['id'=>8, 'display_id'=>5, 'nextrun'=>$now-3600],
        ]);
        DB::table('native_task_deliveries')->insert(['task_id'=>6, 'display_id'=>4, 'observed_at'=>now()]);
        $controller = new class extends DashboardController {
            public function metrics(): array { return $this->dashboardDueSummary(1); }
        };
        $this->assertSame(['total'=>3, 'overdue'=>2, 'deadlines'=>[5=>$now-3600]], $controller->metrics());
    }
}
