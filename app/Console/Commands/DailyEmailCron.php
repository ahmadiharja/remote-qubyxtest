<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Alert;
use Carbon\Carbon;
use App\Models\ErrorLimit;
use Monolog\Logger;
use App\Models\Workstation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Monolog\Handler\StreamHandler;
use Illuminate\Support\Facades\Notification;
use App\Notifications\DailyEmailNotification;
use App\Notifications\WorkspaceNotification;

class DailyEmailCron extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'alert:daily';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Daily email';
    private $logger;
    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    private function getReportData($facility): array
    {
        return app(\App\Services\Operations\DailyOperationsReport::class)->forFacility((int) $facility);
    }

    private function getTaskSignalCounts($facility): array
    {
        return $this->getReportData($facility)['signals'];
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $this->logger = new Logger('cron');
        $filename = sprintf('%s/logs/sync_%s_%s.log', storage_path(), 'cron', date('Ymd'));
        $this->logger->pushHandler(new StreamHandler($filename, Logger::INFO));

        $alerts = Alert::forDelivery()->with(['user', 'facility'])->where('daily_report', 1)->get();
        $this->logger->info('Daily report subscriptions', ['count' => $alerts->count()]);
        $dbSent = [];
        foreach ($alerts as $alert) {
            $report = $this->getReportData($alert->facility->id);
            $this->logger->info('Daily report generated', ['facility_id' => $alert->facility_id, 'alert_id' => $alert->id]);
            Notification::route('mail', $alert->email)
                ->notify(new DailyEmailNotification($alert->facility->name, $report));

            if ($alert->user && !isset($dbSent[$alert->user->id])) {
                app(\App\Services\SchedulerWorkspaceNotificationService::class)->syncForUser($alert->user);
                $dbSent[$alert->user->id] = true;
            }
        }
    }
}
