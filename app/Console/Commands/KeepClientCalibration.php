<?php

namespace App\Console\Commands;

use App\Services\Operations\RetainClientCalibration;
use Illuminate\Console\Command;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class KeepClientCalibration extends Command
{
    protected $signature = 'perfectlum:keep-client-calibration {facility} {workstation}
        {--apply= : Apply the reviewed preview fingerprint}';

    protected $description = 'Preview releasing a conflicting direct calibration policy without restoring previous settings';

    public function handle(RetainClientCalibration $service): int
    {
        foreach (['facility', 'workstation'] as $arg) {
            if (!filter_var($this->argument($arg), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                $this->error("Expected a positive $arg ID.");
                return self::INVALID;
            }
        }
        $station = (int) $this->argument('workstation');
        $facility = (int) $this->argument('facility');
        try {
            if ($this->option('apply') === null) {
                $plan = $service->preview($station, $facility);
                $this->warn('Preview only. Check the retained values on the PC. Applying removes the direct calibration assignment for the entire workstation.');
                $this->line(json_encode($plan, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
            } else {
                $service->apply($station, $facility, (string) $this->option('apply'));
                $this->info('Override released. No preferences or tasks written.');
            }
        } catch (HttpException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        return self::SUCCESS;
    }
}
