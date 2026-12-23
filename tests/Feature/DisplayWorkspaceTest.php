<?php

namespace Tests\Feature;

use App\Http\Controllers\DisplayWorkspaceController;
use App\Http\Controllers\WorkstationWorkspaceController;
use App\Models\Display;
use App\Models\User;
use App\Services\Operations\DisplayWorkspace;
use App\Services\Operations\ScopeAccess;
use App\Services\Operations\WorkstationWorkspace;
use App\Support\ModalNavigation;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class DisplayWorkspaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['native_policy.programs_enabled' => true, 'integration_safety.enabled' => false]);
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->integer('facility_id'); $t->boolean('enabled')->default(true); $t->boolean('status')->default(true);
            $t->string('name'); $t->string('fullname')->nullable(); $t->softDeletes();
        });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('guard_name'); });
        Schema::create('model_has_roles', function (Blueprint $t) { $t->integer('role_id'); $t->string('model_type'); $t->integer('model_id'); });
        Schema::create('facilities', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('timezone'); $t->softDeletes(); });
        Schema::create('workgroups', function (Blueprint $t) { $t->id(); $t->integer('facility_id'); $t->string('name'); $t->softDeletes(); });
        Schema::create('workstations', function (Blueprint $t) {
            $t->id(); $t->integer('workgroup_id'); $t->string('name'); $t->string('app');
            $t->timestamp('last_connected')->nullable(); $t->softDeletes();
        });
        Schema::create('displays', function (Blueprint $t) {
            $t->id(); $t->integer('workstation_id'); $t->string('manufacturer'); $t->string('model'); $t->string('serial');
            $t->boolean('active')->default(true); $t->boolean('connected')->default(true); $t->boolean('is_deleted')->default(false); $t->softDeletes();
        });
        foreach (['workstation', 'display'] as $entity) {
            Schema::create($entity.'_preferences', function (Blueprint $t) use ($entity) {
                $t->id(); $t->integer($entity.'_id'); $t->string('name'); $t->string('value'); $t->boolean('sync')->default(true);
            });
        }
        Schema::create('settings_names', function (Blueprint $t) { $t->id(); $t->integer('workstation_id'); $t->string('setting_name'); $t->text('setting_value'); });
        Schema::create('histories', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->integer('type'); $t->string('name'); $t->string('regulation')->default('');
            $t->integer('time'); $t->integer('result'); $t->boolean('disabled')->default(false); $t->softDeletes();
            $t->text('header')->nullable(); $t->text('steps')->nullable();
        });
        Schema::create('task_types', function (Blueprint $t) { $t->string('key'); $t->string('title'); });
        Schema::create('schedule_types', function (Blueprint $t) { $t->integer('client_id'); $t->string('title'); });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('type'); $t->integer('schtype'); $t->integer('user_id')->default(1);
            $t->string('startdate')->nullable(); $t->string('starttime')->nullable(); $t->integer('status')->default(0);
            $t->unsignedBigInteger('nextrun')->default(0); $t->unsignedBigInteger('lastrun')->default(0);
            $t->boolean('activation_known')->default(true); $t->boolean('sync')->default(true);
            $t->boolean('disabled')->default(false); $t->boolean('deleted')->default(false); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('qa_tasks', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->string('name'); $t->string('freq'); $t->integer('taskStatus')->nullable();
            $t->string('lastrundate')->nullable(); $t->unsignedBigInteger('nextdate'); $t->boolean('sync')->default(true);
            $t->boolean('deleted')->default(false); $t->timestamps(); $t->softDeletes();
        });
        foreach ([
            '2026_09_30_000003_create_operations_foundation', '2026_09_30_000004_create_operations_policies',
            '2026_09_30_000012_create_native_policy_bridge', '2026_10_01_000000_allow_global_native_policies',
            '2026_10_01_000001_add_managed_native_policy_default', '2026_10_14_000001_track_native_task_delivery_and_history',
            '2026_10_31_000001_create_native_display_programs', '2026_10_31_000003_separate_native_program_kinds',
            '2026_11_07_000001_create_display_asset_records',
        ] as $migration) {
            (require database_path("migrations/$migration.php"))->up();
        }
        DB::table('users')->insert(['id' => 1, 'facility_id' => 1, 'name' => 'Reader']);
        DB::table('roles')->insert(['id' => 1, 'name' => 'user', 'guard_name' => 'web']);
        DB::table('model_has_roles')->insert(['role_id' => 1, 'model_id' => 1, 'model_type' => User::class]);
        DB::table('facilities')->insert(['id' => 1, 'name' => 'North', 'timezone' => 'UTC']);
        DB::table('workgroups')->insert(['id' => 2, 'facility_id' => 1, 'name' => 'Reading room']);
        DB::table('workstations')->insert(['id' => 3, 'workgroup_id' => 2, 'name' => 'PC', 'app' => 'PerfectLum', 'last_connected' => now()->subMinute()]);
        DB::table('displays')->insert(['id' => 4, 'workstation_id' => 3, 'manufacturer' => 'AOC', 'model' => 'ABC', 'serial' => '123']);
        DB::table('task_types')->insert([['key' => 'cal', 'title' => 'Calibration'], ['key' => 'con', 'title' => 'Calibration Conformance']]);
        DB::table('schedule_types')->insert([['client_id' => 1, 'title' => 'Once'], ['client_id' => 2, 'title' => 'Daily']]);
        request()->setLaravelSession(app('session')->driver());
        request()->session()->put(['id' => 1, 'role' => 'super']);
    }

    public function test_report_summary_preserves_real_zeroes_and_skips_missing_measurements(): void
    {
        Schema::create('history_sync_resolutions', function (Blueprint $table) {
            $table->id();
            $table->integer('history_id');
        });
        $graph = [
            'name' => 'luminance', 'type' => 'line',
            'lines' => [['name' => 'After', 'points' => [
                ['x' => 0, 'y' => 0], ['x' => 15], ['y' => 30], ['x' => 45, 'y' => 'invalid'],
                ['x' => '255', 'y' => '119.587'],
            ]]],
            'horizontals' => [['level' => 0], ['level' => null], ['level' => 5]],
        ];
        DB::table('histories')->insert([
            'id' => 10, 'display_id' => 4, 'type' => 3, 'name' => 'Conformance', 'result' => 2,
            'time' => now()->timestamp, 'header' => json_encode(['elements' => []]),
            'steps' => json_encode([['name' => 'luminance', 'graphs' => [$graph]]]),
        ]);
        $response = app(\App\Http\Controllers\HistoriesController::class)->api_history_modal(request(), 10);
        $plot = $response->getData(true)['sections'][0]['graphs'][0];
        $this->assertSame([['x' => 0, 'y' => 0], ['x' => 255, 'y' => 119.587]], $plot['lines'][0]['points']);
        $this->assertSame([0, 5], array_column($plot['horizontals'], 'level'));
    }

    private function page(string $tab = 'overview'): array
    {
        return app(DisplayWorkspace::class)->forDisplay(ScopeAccess::fromRequest(request()), 4, $tab);
    }

    public function test_only_perfectlum_details_install_map_startup_and_opt_out_of_document_transitions(): void
    {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        foreach (['display', 'workstation'] as $type) {
            $route = app('router')->getRoutes()->getByName("lum.$type.show");
            request()->setRouteResolver(fn () => $route);
            $render = fn () => $type === 'display'
                ? app(DisplayWorkspaceController::class)->show(request(), 4, app(DisplayWorkspace::class))->getContent()
                : app(WorkstationWorkspaceController::class)->show(request(), 3, app(WorkstationWorkspace::class))->getContent();
            request()->session()->put('platform', 'perfectlum');
            $html = $render();
            $this->assertStringContainsString('@view-transition { navigation: none; }', $html);
            $this->assertStringContainsString('window.takePendingLumMap =', $html);
            $this->assertStringContainsString('data-pl-map="'.$type.'"', $html);
            $this->assertLessThan(strpos($html, 'data-pl-map="'.$type.'"'), strpos($html, 'window.takePendingLumMap ='));
            request()->session()->put('platform', 'perfectchroma');
            $otherPlatform = $render();
            $this->assertStringNotContainsString('window.takePendingLumMap =', $otherPlatform);
            $this->assertStringNotContainsString('data-lum-spa-navigation', $otherPlatform);
        }
    }

    public function test_lum_task_pages_share_one_editor_outside_the_spa_content(): void
    {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        request()->session()->put('platform', 'perfectlum');
        foreach (['dashboard.due_tasks', 'dashboard.search', 'scheduler.index', 'display_callibration.display_calibration'] as $view) {
            $html = view($view, [
                'title' => 'Scheduler', 'facilities' => collect(), 'role' => 'super', 'user' => User::findOrFail(1),
            ])->render();
            $document = new \DOMDocument();
            $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($document);
            $this->assertCount(1, $xpath->query('//*[@id="task-editor-panel"]'), $view);
            $this->assertCount(0, $xpath->query('//*[@id="desktop-main-content"]//*[@id="task-editor-panel"]'), $view);
        }
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['perfectlum', 'caltasks', 'admin', ['scheduler', 'calibration']])]
    #[\PHPUnit\Framework\Attributes\TestWith(['perfectlum', 'caltasks', 'user', []])]
    #[\PHPUnit\Framework\Attributes\TestWith(['perfectlum', 'qatasks', 'admin', []])]
    #[\PHPUnit\Framework\Attributes\TestWith(['perfectchroma', 'caltasks', 'admin', ['scheduler']])]
    public function test_scheduler_offers_separate_calibration_only_to_perfectlum_task_managers(
        string $platform, string $family, string $role, array $expected
    ): void {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        request()->session()->put('platform', $platform);
        request()->merge(['task_family' => $family]);
        $html = view('scheduler.index', [
            'title' => 'Scheduler', 'facilities' => collect(), 'role' => $role, 'user' => User::findOrFail(1),
        ])->render();
        $document = new \DOMDocument();
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $groups = [];
        foreach ($xpath->query('//form[@id="scheduler-create-form"]//button[@type="submit"]') as $button) {
            $this->assertTrue($button->hasAttribute('disabled'), 'Select a display first.');
            $groups[] = $button->getAttribute('value');
        }
        $this->assertSame($expected, $groups);
    }

    private function assertWorkspaceTabs(string $html, string $active, string $fourth): void
    {
        $document = new \DOMDocument();
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $links = '//nav[contains(concat(" ",normalize-space(@class)," "), " pl-folder-tabs ")]/a[@href]';
        $labels = [];
        foreach ($xpath->query($links) as $link) {
            $labels[] = trim($link->textContent);
        }
        $this->assertSame(['Overview', 'Tasks & schedule', 'History', $fourth, 'Event log'], $labels);
        $current = $xpath->query($links.'[@aria-current="page"]');
        $this->assertCount(1, $current);
        $this->assertSame($active, trim($current->item(0)->textContent));
    }

    public function test_the_six_display_sections_render_real_data_without_caching_private_pages(): void
    {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        DB::table('roles')->where('id', 1)->update(['name' => 'admin']);
        DB::table('workstation_preferences')->insert(['workstation_id' => 3, 'name' => 'CalibrationType', 'value' => 'DICOM']);
        DB::table('display_preferences')->insert(['display_id' => 4, 'name' => 'InventoryNumber', 'value' => 'Asset-234']);
        DB::table('histories')->insert([
            'id' => 1, 'display_id' => 4, 'type' => 3, 'name' => 'Room verification', 'result' => 2, 'time' => now()->subHour()->timestamp,
        ]);
        DB::table('tasks')->insert(['id' => 2, 'display_id' => 4, 'type' => 'con', 'schtype' => 2, 'nextrun' => now()->addDay()->timestamp]);
        foreach ([
            'overview' => ['Overview', 'Room verification'],
            'tasks' => ['Tasks & schedule', 'Calibration Conformance'],
            'history' => ['History', 'Room verification'],
            'cal' => ['Display & asset', 'DICOM'],
            'asset' => ['Display & asset', 'Asset-234'],
            'log' => ['Event log', 'Workstation contact'],
        ] as $tab => [$label, $content]) {
            request()->query->set('tab', $tab);
            $response = app(DisplayWorkspaceController::class)->show(request(), 4, app(DisplayWorkspace::class));
            $html = $response->getContent();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('data-live-fragment="display-4-'.$tab.'"', $html);
            $this->assertStringContainsString($content, $html);
            $this->assertWorkspaceTabs($html, $label, 'Display & asset');
            $this->assertStringContainsString('class="ld-back-list" href="'.route('displays.management').'"', $html);
            if ($tab === 'asset') {
                foreach (['ld-asset-summary', 'Display details', 'Asset record', 'Daily usage', 'Inventory number', 'Warranty end'] as $field) {
                    $this->assertStringContainsString($field, $html);
                }
            }
            if ($tab === 'overview') {
                $this->assertStringContainsString(e(ModalNavigation::url('display', 4, 'settings')), $html);
                $this->assertStringContainsString('data-pl-all-tasks', $html);
                $this->assertStringContainsString('data-pl-add-task', $html);
                $this->assertStringContainsString('data-ld-create="qa"', $html);
            }
        }
    }

    public function test_display_overview_separates_reported_device_health_from_connection_and_qa_results(): void
    {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        Schema::table('displays', fn (Blueprint $t) => $t->integer('status')->nullable());
        DB::table('histories')->insert([
            'id' => 1, 'display_id' => 4, 'name' => 'Conformance', 'type' => 3, 'result' => 2, 'time' => now()->subHour()->timestamp,
        ]);

        foreach ([
            [null, true, 'Not reported'],
            [Display::STATUS_OK, true, 'Healthy'],
            [Display::STATUS_FAILED, true, 'Live Device Alert'],
            [Display::STATUS_FAILED, false, 'Last Reported Alert'],
        ] as [$status, $connected, $expected]) {
            DB::table('displays')->where('id', 4)->update(['status' => $status, 'connected' => $connected]);
            $response = app(DisplayWorkspaceController::class)->show(request(), 4, app(DisplayWorkspace::class));
            $page = $response->getOriginalContent()->getData();
            $this->assertSame($expected, $page['health']['label']);
            $this->assertSame($connected ? 'Online' : 'Offline', $page['connection']['label']);
            $this->assertSame('Passed', $page['qa']['label']);
            $html = $response->getContent();
            $this->assertStringContainsString('Current Device Health', $html);
            $this->assertStringContainsString($expected, $html);
            $this->assertStringNotContainsString('data-pl-add-task', $html);
            $this->assertStringNotContainsString('data-ld-create="qa"', $html);
        }
    }

    public function test_monitor_illustration_uses_short_brand_marks_and_handles_missing_or_long_names(): void
    {
        foreach ([
            ['AOC SPECTRUM', '24V2W1G5', 'AOC'],
            [null, 'BOE P0218TV14NH2', 'BOE'],
            ['EIZO', 'RX', 'EIZO'],
            [null, 'ABC', ''],
            ['Unknown', 'ABC', ''],
            ['A very long display manufacturer name', 'ABC', ''],
        ] as [$brand, $model, $expected]) {
            $svg = new \DOMDocument();
            $svg->loadXML(view('common.partials.lum-monitor', compact('brand', 'model'))->render(), LIBXML_NONET);
            $this->assertSame($expected, $svg->getElementsByTagName('text')->item(0)?->textContent ?? '');
        }
    }

    public function test_workspace_is_read_only_and_uses_the_persisted_role_and_actual_preferences(): void
    {
        DB::table('workstation_preferences')->insert([
            ['workstation_id' => 3, 'name' => 'CalibrationType', 'value' => 'DICOM'],
            ['workstation_id' => 3, 'name' => 'Gamma', 'value' => '2.2'],
        ]);
        DB::table('display_preferences')->insert(['display_id' => 4, 'name' => 'InventoryNumber', 'value' => 'Room 123']);
        DB::enableQueryLog();
        $page = $this->page();
        $this->assertFalse($page['canManage']);
        $this->assertFalse($page['canSchedule']);
        $this->assertSame('AOC ABC', $page['identity']['model']);
        $this->assertSame('Reading room', $page['identity']['workgroup']);
        $this->assertSame('Room 123', $this->page('asset')['asset']['Inventory number']);
        $this->assertSame('DICOM', $this->page('cal')['settings']['Luminance response']);
        $this->assertSame('Not tested', $page['qa']['label']);
        $this->assertSame('No schedule', $page['schedule']['label']);
        $this->assertSame(0, $page['historyCount']);
        $this->assertCount(4, $page['months']);
        $writes = collect(DB::getQueryLog())->pluck('query')->filter(
            fn ($query) => preg_match('/^\s*(insert|update|delete|replace|alter|drop|create)\b/i', $query)
        );
        $this->assertSame([], $writes->all());
    }

    public function test_only_current_executions_link_to_reports_and_schedule_is_distinct_from_result(): void
    {
        $at = now()->subHour()->timestamp;
        $next = now()->addDay()->timestamp;
        DB::table('tasks')->insert([
            ['id' => 1, 'display_id' => 4, 'type' => 'con', 'schtype' => 1, 'lastrun' => $at, 'nextrun' => 0, 'created_at' => now()->subDay(), 'disabled' => 0],
            ['id' => 2, 'display_id' => 4, 'type' => 'cal', 'schtype' => 2, 'lastrun' => $at, 'nextrun' => $next, 'created_at' => now(), 'disabled' => 0],
            ['id' => 3, 'display_id' => 4, 'type' => 'cal', 'schtype' => 2, 'lastrun' => $at, 'nextrun' => $next, 'created_at' => now()->subDay(), 'disabled' => 1],
        ]);
        $steps = json_encode([['scores' => [
            ['name' => 'Result Max Luminance', 'measured' => '184.9'],
            ['name' => 'AAPM GSDF Deviation', 'measured' => '3.4'],
        ]]]);
        DB::table('histories')->insert([
            ['id' => 10, 'display_id' => 4, 'type' => 3, 'name' => 'Conformance', 'result' => 2, 'time' => $at, 'steps' => $steps],
            ['id' => 11, 'display_id' => 4, 'type' => 2, 'name' => 'Earlier calibration', 'result' => 3, 'time' => $at - 3600, 'steps' => null],
        ]);
        DB::table('native_history_task_links')->insert([
            ['task_id' => 1, 'display_id' => 4, 'history_id' => 10, 'created_at' => now()],
            ['task_id' => 3, 'display_id' => 4, 'history_id' => 11, 'created_at' => now()],
        ]);
        $page = $this->page();
        $tasks = $this->page('tasks')['tasks']->keyBy('id');
        $this->assertSame('Completed', $tasks[1]['status']['label']);
        $this->assertSame(10, $tasks[1]['historyId']);
        $this->assertSame('Passed', $tasks[1]['outcome']['label']);
        $this->assertSame('Completed', $tasks[1]['result']['label']);
        $this->assertNull($tasks[1]['nextRun']);
        $this->assertSame(gmdate('d M Y, H:i:s', $at), $tasks[1]['lastRun']);
        $this->assertSame('Not run', $tasks[2]['result']['label']);
        $this->assertNull($tasks[2]['lastRun']);
        $this->assertSame(gmdate('d M Y, H:i', $next), $tasks[2]['nextRun']);
        $this->assertSame('Disabled', $tasks[3]['activation']['label']);
        $this->assertNull($tasks[3]['nextRun']);
        $this->assertNull($tasks[3]['historyId']);
        $this->assertSame([2], $page['upcoming']->pluck('id')->all());
        $this->assertSame('Passed', $page['qa']['label']);
        $this->assertSame('No schedule', $page['schedule']['label']);
        $this->assertSame(10, $page['qaEvidence']['historyId']);
        $this->assertSame([10, 11], $page['history']->pluck('id')->all());
        $history = $this->page('history')['history'];
        $this->assertSame('184.9 cd/m²', $history->first()['lmax']);
        $this->assertSame('3.4%', $history->first()['gsdf']);
        $this->assertSame($history->first()['lmax'], $page['history']->first()['lmax']);
        $this->assertSame($history->first()['gsdf'], $page['history']->first()['gsdf']);
        $this->assertTrue($this->page('log')['events']->contains('historyId', 10));
    }

    public function test_report_requires_a_verified_link_for_the_latest_execution_on_the_same_device(): void
    {
        $at = now()->subHour()->timestamp;
        DB::table('tasks')->insert(['id'=>11, 'display_id'=>4, 'type'=>'con', 'schtype'=>2,
            'lastrun'=>$at, 'nextrun'=>$at+86400, 'created_at'=>now()->subDays(5)]);
        DB::table('histories')->insert([
            ['id'=>23,'display_id'=>4,'time'=>$at-86400,'name'=>'Previous','type'=>3,'result'=>2],
            ['id'=>24,'display_id'=>4,'time'=>$at,'name'=>'Independent','type'=>3,'result'=>3],
            ['id'=>25,'display_id'=>5,'time'=>$at,'name'=>'Other display','type'=>3,'result'=>2],
        ]);
        foreach ([23,25] as $reportId) DB::table('native_history_task_links')->insert([
            'display_id'=>4, 'history_id'=>$reportId, 'task_id'=>11, 'created_at'=>now(),
        ]);
        $info = fn($kind) => (new \App\Http\Controllers\TaskInformationController)->show(
            request(), $kind, 11, app(\App\Services\Operations\TaskSyncPresentation::class)
        )->getData(true);
        $this->assertNull($info('task')['history']);
        $this->assertNull($this->page('tasks')['tasks']->first()['historyId']);
        DB::table('native_history_task_links')->insert(['display_id'=>4, 'history_id'=>24,'task_id'=>11,'created_at'=>now()]);
        $payload = $info('task');
        $this->assertSame('Completed', $payload['states']['execution']['label']);
        $this->assertSame('Failed', $payload['outcome']['label']);
        $this->assertSame(24, $this->page('tasks')['tasks']->first()['historyId']);
        $this->assertStringEndsWith('/histories/24/preview?download=1', $payload['history']['pdf']);

        // An identically numbered regulation QA task cannot inherit the native report.
        DB::table('qa_tasks')->insert(['id'=>11,'display_id'=>4,'name'=>'Regulation QA','freq'=>'Monthly',
            'lastrundate'=>gmdate('Y-m-d', $at),'taskStatus'=>0,'nextdate'=>$at+86400,'updated_at'=>now()]);
        $regulation = $info('qa_task');
        $this->assertSame('Passed', $regulation['outcome']['label']);
        $this->assertNull($regulation['history']);
        DB::table('histories')->where('id',24)->update(['disabled'=>1]);
        $this->assertNull($info('task')['history']);
    }

    public function test_oem_task_reports_require_the_matching_conformance_type_even_at_the_same_instant(): void
    {
        DB::table('workstations')->where('id', 3)->update(['app' => 'PerfectLum 4 for Olorin']);
        $at = now()->subHour()->timestamp;
        $cases = [
            ['cal', 3, false], ['awl', 11, false],
            ['con', 2, false], ['vwl', 10, false],
            ['con', 11, false], ['vwl', 3, false],
            ['cal', 2, true], ['awl', 10, true],
            ['con', 3, true], ['vwl', 11, true],
        ];
        foreach ($cases as $i => [$taskType, $historyType]) {
            DB::table('tasks')->insert([
                'id' => $i + 1, 'display_id' => 4, 'type' => $taskType, 'schtype' => 2,
                'lastrun' => $at, 'nextrun' => $at + 86400, 'created_at' => now()->subDay(),
            ]);
            DB::table('histories')->insert([
                'id' => $i + 21, 'display_id' => 4, 'time' => $at,
                'name' => 'Calibration Conformance', 'type' => $historyType, 'result' => 2,
            ]);
            DB::table('native_history_task_links')->insert([
                'task_id' => $i + 1, 'display_id' => 4, 'history_id' => $i + 21, 'created_at' => now(),
            ]);
        }

        $tasks = $this->page('tasks')['tasks']->keyBy('id');
        foreach ($cases as $i => [$taskType, $historyType, $matches]) {
            $task = $tasks[$i + 1];
            $this->assertSame($matches ? $i + 21 : null, $task['historyId'], "$taskType vs $historyType");
            $this->assertSame($matches ? 'Passed' : null, $task['outcome']['label'] ?? null);
        }
    }

    public function test_usage_handles_duplicates_out_of_range_readings_and_absent_days(): void
    {
        Schema::create('display_hours', function (Blueprint $t) {
            $t->id(); $t->integer('display_id'); $t->date('start'); $t->integer('duration');
        });
        foreach ([[0,5400],[0,7200],[1,2419200],[2,-1],[3,86400],[4,0],[31,3600]] as [$days,$value]) {
            DB::table('display_hours')->insert(['display_id'=>4,'start'=>now('UTC')->subDays($days)->toDateString(),'duration'=>$value]);
        }
        $usage = array_values($this->page('asset')['usage']);
        $this->assertCount(30, $usage);
        $this->assertSame([0.0,24.0,2.0], array_values(array_filter($usage, 'is_numeric')));
    }

    public function test_standalone_report_does_not_certify_an_assigned_program(): void
    {
        DB::table('operations_native_programs')->insert(['id' => 10, 'facility_id' => 1, 'name' => 'QA plan', 'created_by' => 1]);
        DB::table('operations_native_program_revisions')->insert([
            'program_id' => 10, 'version' => 1, 'created_by' => 1, 'created_at' => now(),
            'definition' => json_encode(['schema' => 'perfectlum-native-program-v2', 'rules' => [['use' => '*', 'task' => 'con']]]),
        ]);
        DB::table('operations_native_program_assignments')->insert([
            'facility_id' => 1, 'scope_type' => 'facility', 'scope_id' => 1, 'program_id' => 10, 'version' => 1, 'created_by' => 1,
        ]);
        DB::table('histories')->insert([
            'id' => 1, 'display_id' => 4, 'type' => 3, 'name' => 'Conformance', 'result' => 2, 'time' => now()->subMinute()->timestamp,
        ]);
        $page = $this->page();
        $this->assertSame('QA plan', $page['policy']['name']);
        $this->assertSame('Facility · North', $page['policy']['source']);
        $this->assertSame('Not tested', $page['qa']['label']);
        $this->assertSame(1, $page['standalone']['historyId']);
        $this->assertSame('Passed', $page['standalone']['result']['label']);
    }

    public function test_another_facility_cannot_be_opened_by_guessing_a_display_id(): void
    {
        DB::table('facilities')->insert(['id' => 5, 'name' => 'Other', 'timezone' => 'UTC']);
        DB::table('workgroups')->update(['facility_id' => 5]);
        $this->expectException(ModelNotFoundException::class);
        $this->page();
    }

    public function test_chroma_workstations_are_inaccessible_even_if_the_facility_matches(): void
    {
        DB::table('workstations')->update(['app' => 'PerfectChroma']);
        $this->expectException(ModelNotFoundException::class);
        $this->page();
    }

    public function test_workstation_page_distinguishes_contact_sync_and_excluded_displays_without_exposing_keys(): void
    {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        DB::table('facilities')->update(['timezone' => 'Europe/Stockholm']);
        DB::table('workstations')->update(['last_connected' => '2025-11-24 14:22:00', 'app' => 'PerfectLum 4 for Olorin']);
        DB::table('workstation_preferences')->insert([
            ['workstation_id' => 3, 'name' => 'DataBaseSynchronizationInterval_LastTime', 'value' => strtotime('2025-11-24 14:16:00 UTC')],
            ['workstation_id' => 3, 'name' => 'Cal_license', 'value' => 'never-render-this-key'],
            ['workstation_id' => 3, 'name' => 'appversion', 'value' => '2200'],
        ]);
        DB::table('display_preferences')->insert([
            ['display_id' => 4, 'name' => 'VideoAdapterName', 'value' => 'Graphics ABC'],
            ['display_id' => 4, 'name' => 'exclude', 'value' => 'true'],
        ]);
        DB::table('displays')->insert(['id' => 5, 'workstation_id' => 3, 'manufacturer' => 'AOC', 'model' => 'Retired display', 'serial' => 'XYZ', 'is_deleted' => true]);
        $controller = app(WorkstationWorkspaceController::class);
        $workspace = app(WorkstationWorkspace::class);
        $response = $controller->show(request(), 3, $workspace);
        $html = $response->getContent();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        foreach (['24 Nov 2025 15:22', '24 Nov 2025, 15:16', 'Offline', 'Graphics ABC', 'Excluded', 'AOC ABC', '/displays/4', 'workstation-3-overview'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('never-render-this-key', $html);
        $this->assertStringNotContainsString('Retired display', $html);
        $this->assertStringNotContainsString('data-ws-configure', $html);
        $this->assertStringNotContainsString(e(ModalNavigation::url('workstation', 3, 'edit')), $html);
        $this->assertFalse($workspace->forWorkstation(ScopeAccess::fromRequest(request()), 3)['canManage']);

        DB::table('histories')->insert(['id' => 1, 'display_id' => 4, 'type' => 3, 'name' => 'Room verification', 'result' => 2, 'time' => now()->timestamp]);
        request()->query->set('tab', 'log');
        $log = $controller->show(request(), 3, $workspace)->getContent();
        $this->assertStringContainsString('workstation-3-log', $log);
        $this->assertStringContainsString('Room verification', $log);
        $this->assertStringContainsString('modal_type=history', $log);
    }

    public function test_workstation_tabs_show_only_attached_displays_and_configure_the_correct_workstation(): void
    {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        DB::table('roles')->where('id', 1)->update(['name' => 'admin']);
        DB::table('workstations')->insert(['id' => 6, 'workgroup_id' => 2, 'name' => 'Neighbour PC', 'app' => 'PerfectLum']);
        DB::table('displays')->insert(['id' => 7, 'workstation_id' => 6, 'manufacturer' => 'BOE', 'model' => 'Neighbour monitor', 'serial' => 'XYZ']);
        DB::table('workstation_preferences')->insert([
            ['workstation_id' => 3, 'name' => 'VideoAdapterName', 'value' => 'Graphics ABC'],
            ['workstation_id' => 3, 'name' => 'Cal_license', 'value' => 'never-render-this-key'],
        ]);
        foreach ([4 => 'Local report', 7 => 'Unrelated report'] as $id => $name) {
            DB::table('histories')->insert(['id' => $id, 'display_id' => $id, 'type' => 3, 'name' => $name, 'result' => 2, 'time' => now()->subHour()->timestamp]);
            DB::table('tasks')->insert(['id' => $id, 'display_id' => $id, 'type' => 'con', 'schtype' => 2, 'nextrun' => now()->addDay()->timestamp]);
        }

        foreach ([
            'overview' => ['Overview', 'Local report'],
            'tasks' => ['Tasks & schedule', 'Calibration Conformance'],
            'history' => ['History', 'Local report'],
            'client' => ['Client details', 'Graphics ABC'],
            'log' => ['Event log', 'Local report'],
        ] as $tab => [$label, $content]) {
            request()->query->set('tab', $tab);
            $response = app(WorkstationWorkspaceController::class)->show(request(), 3, app(WorkstationWorkspace::class));
            $html = $response->getContent();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('data-live-fragment="workstation-3-'.$tab.'"', $html);
            $this->assertWorkspaceTabs($html, $label, 'Client details');
            $this->assertStringContainsString('data-ws-configure', $html);
            $this->assertStringContainsString(e(ModalNavigation::url('workstation', 3, 'edit')), $html);
            $this->assertStringContainsString($content, $html);
            $this->assertStringNotContainsString('never-render-this-key', $html);
            $this->assertStringNotContainsString('Neighbour monitor', $html);
            $this->assertStringNotContainsString('Unrelated report', $html);
            if ($tab === 'overview') {
                $this->assertStringContainsString('data-pl-inspect="4"', $html);
                $this->assertStringNotContainsString('data-pl-inspect="7"', $html);
                $this->assertStringContainsString('· #4</span>', $html);
            }
            if ($tab === 'tasks') {
                $this->assertStringContainsString('data-task-information="4"', $html);
                $this->assertStringNotContainsString('data-task-information="7"', $html);
            }
        }
    }

    public function test_workstation_shows_carousel_only_for_three_or_more_attached_monitors(): void
    {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        $render = fn () => app(WorkstationWorkspaceController::class)->show(request(), 3, app(WorkstationWorkspace::class))->getContent();
        foreach (range(1, 5) as $n) {
            if ($n > 1) {
                DB::table('displays')->insert(['workstation_id' => 3, 'manufacturer' => 'BOE', 'model' => 'Panel', 'serial' => 'SN-'.$n]);
            }
            $html = $render();
            $this->assertStringContainsString('class="ld-back-list" href="'.route('workstations.management').'"', $html);
            $this->assertSame($n, substr_count($html, '<a class="ws-display"'));
            $this->assertSame($n > 2, str_contains($html, 'class="ws-slide-next"'));
            $this->assertSame($n > 2, str_contains($html, 'class="ws-slide-prev"'));
            $this->assertStringNotContainsString('simulated displays', $html);
        }
    }

    public function test_staging_preview_requires_write_access_and_never_adds_clickable_devices_or_records(): void
    {
        $this->withoutVite();
        config(['live_refresh.enabled' => false]);
        $render = fn () => app(WorkstationWorkspaceController::class)->show(request(), 3, app(WorkstationWorkspace::class))->getContent();
        $this->app['env'] = 'staging';
        $this->assertStringNotContainsString('Preview 9 displays', $render());
        request()->query->set('preview', 'displays');
        $this->assertStringNotContainsString('simulated displays', $render());
        DB::table('roles')->where('id', 1)->update(['name' => 'admin']);
        request()->query->remove('preview');
        $overview = $render();
        $this->assertStringContainsString('Preview 9 displays', $overview);
        $this->assertStringContainsString(route('lum.workstation.show', ['id' => 3, 'preview' => 'displays']), $overview);
        $this->assertStringNotContainsString('simulated displays', $overview);
        request()->query->set('preview', 'displays');
        $html = $render();
        $this->assertStringContainsString('9 simulated displays', $html);
        $this->assertStringContainsString('Exit preview', $html);
        $this->assertStringNotContainsString('data-ws-target=', $html);
        $this->assertStringNotContainsString('data-ws-configure', $html);
        $this->assertSame(9, substr_count($html, 'data-screen="demo-'));
        $this->assertStringNotContainsString('<a class="ws-display"', $html);
        $this->assertSame(1, DB::table('displays')->count());
        $this->app['env'] = 'production';
        $production = $render();
        $this->assertStringNotContainsString('simulated displays', $production);
        $this->assertStringNotContainsString('Preview 9 displays', $production);
    }

    public function test_workstation_page_requires_persisted_scope_even_for_a_stale_super_session(): void
    {
        DB::table('facilities')->insert(['id' => 5, 'name' => 'Other', 'timezone' => 'UTC']);
        DB::table('workgroups')->update(['facility_id' => 5]);
        $this->expectException(ModelNotFoundException::class);
        app(WorkstationWorkspace::class)->forWorkstation(ScopeAccess::fromRequest(request()), 3);
    }

    public function test_offline_workstation_filter_uses_last_contact_before_paging_and_excludes_other_products(): void
    {
        Schema::table('workstations', fn (Blueprint $t) => $t->string('sleep_time')->nullable());
        Schema::table('displays', function (Blueprint $t) {
            $t->integer('status')->default(1);
            $t->string('errors')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        DB::table('workstations')->insert([
            ['id' => 5, 'workgroup_id' => 2, 'name' => 'Offline', 'app' => 'PerfectLum', 'last_connected' => now('UTC')->subHour()],
            ['id' => 6, 'workgroup_id' => 2, 'name' => 'Unknown', 'app' => 'PerfectLum', 'last_connected' => null],
            ['id' => 7, 'workgroup_id' => 2, 'name' => 'Studio', 'app' => 'PerfectChroma', 'last_connected' => now('UTC')->subHour()],
        ]);
        request()->merge(['type' => 'offline', 'sort' => 'name', 'order' => 'desc', 'limit' => 1]);
        $data = app(\App\Http\Controllers\DashboardController::class)->api_workstations(request())->getData(true);
        $this->assertSame(1, $data['total']);
        $this->assertSame(5, (int) $data['data'][0]['id']);
        $this->assertSame('offline', $data['data'][0]['connection']['state']);
    }

    public function test_workstation_page_rejects_chroma_despite_a_stale_perfectlum_preference(): void
    {
        DB::table('workstations')->update(['app' => 'PerfectChroma']);
        DB::table('workstation_preferences')->insert(['workstation_id' => 3, 'name' => 'appname', 'value' => 'PerfectLum']);
        $this->expectException(ModelNotFoundException::class);
        app(WorkstationWorkspace::class)->forWorkstation(ScopeAccess::fromRequest(request()), 3);
    }
}
