<?php

namespace App\Console\Commands;

use App\Services\SyncNotificationOutbox;
use Illuminate\Console\Command;

class FlushSyncDigests extends Command
{
    protected $signature = 'sync:flush-digests';
    protected $description = 'Flush due synchronization notification summaries.';

    public function handle(SyncNotificationOutbox $outbox): int
    {
        $this->info('Processed '.$outbox->flushDue(null, 100).' notification batch(es).');
        return self::SUCCESS;
    }
}
