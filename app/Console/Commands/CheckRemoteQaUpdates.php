<?php

namespace App\Console\Commands;

use App\Services\Administration\Settings;
use App\Services\Administration\Updater;
use Illuminate\Console\Command;

final class CheckRemoteQaUpdates extends Command
{
    protected $signature = 'remoteqa:updates';
    protected $description = 'Check the signed release feed according to Super Admin preferences';

    public function handle(Settings $settings, Updater $updater): int
    {
        if (!$settings->enabled()) return self::SUCCESS;
        $mode = $settings->read()['updates']['mode'] ?? 'manual';
        if ($mode === 'manual') return self::SUCCESS;
        $result = $updater->scheduled($mode === 'automatic');
        $this->line($result['message']);
        return $result['state'] === 'failed' ? self::FAILURE : self::SUCCESS;
    }
}
