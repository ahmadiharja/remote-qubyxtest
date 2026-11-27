<?php

namespace Tests\Feature;

use App\Http\Controllers\CalendarController;
use App\Models\{Task,Display,Workstation,Workgroup,Facility,History};
use App\Services\Operations\TaskSyncPresentation;
use Carbon\Carbon;
use Tests\TestCase;

foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) {
    $loader->addPsr4('App\\', realpath(__DIR__.'/../../app'), true);
}

class ReadinessConsistencyTest extends TestCase
{
    private function invoke(string $method, ...$arguments)
    {
        return (new \ReflectionMethod(CalendarController::class, $method))->invoke(new CalendarController, ...$arguments);
    }

    private function task(array $attributes): Task
    {
        $facility = new Facility(['timezone'=>'Asia/Jakarta']);
        $group = (new Workgroup)->setRelation('facility', $facility);
        $station = (new Workstation)->setRelation('workgroup', $group);
        $display = (new Display)->setRelation('workstation', $station);
        return (new Task($attributes))->setRelation('display', $display);
    }

    public function test_completed_once_task_does_not_appear_due_in_information_drawer(): void
    {
        $states = (new TaskSyncPresentation)->states((object) ['schtype'=>1,'nextrun'=>1000,'lastrun'=>1100,'status'=>0,'activation_known'=>1]);
        $this->assertSame('none', $states['schedule']['key']);
        $this->assertNull($states['nextRun']);
        $this->assertSame('completed', $states['execution']['key']);
    }

    public function test_recurring_task_retains_due_even_after_previous_execution(): void
    {
        $states = (new TaskSyncPresentation)->states((object) ['schtype'=>2,'nextrun'=>1000,'lastrun'=>1100,'status'=>0,'activation_known'=>1]);
        $this->assertSame('due', $states['schedule']['key']);
    }

    public function test_calendar_history_uses_facility_time_and_absolute_iso(): void
    {
        $history = new History(['id'=>1,'time'=>1791972000,'result'=>2,'name'=>'Synthetic QA']);
        $summary = $this->invoke('buildHistorySummaryPayload', $history, 'Asia/Jakarta');
        $this->assertSame(Carbon::createFromTimestampUTC($history->time)->setTimezone('Asia/Jakarta')->format('d M Y H:i'), $summary['performedAt']);
        $this->assertSame($history->time, Carbon::parse($summary['performedAtIso'])->timestamp);
        $this->assertMatchesRegularExpression('/(?:Z|[+-]\d{2}:\d{2})$/', $summary['performedAtIso']);
    }

    public function test_postponed_once_calendar_uses_client_next_run(): void
    {
        $next=Carbon::parse('2026-10-15 12:30', 'Asia/Jakarta')->timestamp;
        $task=$this->task(['schtype'=>1,'startdate'=>'2026-10-14','starttime'=>'10:00','nextrun'=>$next,'lastrun'=>0]);
        $this->assertSame([$next], $this->invoke('scheduledTaskOccurrenceTimestamps', $task, $next-86400, $next+86400, 'Asia/Jakarta'));
    }

    public function test_calendar_range_end_is_exclusive(): void
    {
        $end=Carbon::parse('2026-10-15 00:00', 'Asia/Jakarta')->timestamp;
        $task=$this->task(['schtype'=>1,'startdate'=>'2026-10-15','starttime'=>'00:00','nextrun'=>$end,'lastrun'=>0]);
        $this->assertSame([], $this->invoke('scheduledTaskOccurrenceTimestamps', $task, $end-86400, $end, 'Asia/Jakarta'));
    }

    public function test_security_headers_protect_https_responses_without_blocking_local_http(): void
    {
        $middleware = new \App\Http\Middleware\SecurityHeaders;
        $secure = $middleware->handle(\Illuminate\Http\Request::create('https://example.test/login'), fn () => response('ok'));
        $this->assertSame('nosniff', $secure->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $secure->headers->get('X-Frame-Options'));
        $this->assertSame('max-age=31536000', $secure->headers->get('Strict-Transport-Security'));
        $local = $middleware->handle(\Illuminate\Http\Request::create('http://localhost/login'), fn () => response('ok'));
        $this->assertNull($local->headers->get('Strict-Transport-Security'));
    }

    public function test_daily_mail_renders_actual_summary_and_missing_results(): void
    {
        $html = view('mail.daily_report_html', ['facilityName'=>'Synthetic facility', 'report'=>[
            'summary'=>['total_displays'=>8,'ok'=>1,'not_ok'=>1,'no_result'=>6,'not_applicable'=>0],
        ]])->render();
        $this->assertStringContainsString('1 Passed / 1 Failed or run error', $html);
        $this->assertStringContainsString('6 No result / 0 Not applicable', $html);
    }
}
