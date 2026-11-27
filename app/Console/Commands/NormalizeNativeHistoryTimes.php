<?php

namespace App\Console\Commands;

use App\Models\History;
use App\Models\HistorySyncResolution;
use App\Models\Workstation;
use App\Services\Operations\NativeHistoryTimestamp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NormalizeNativeHistoryTimes extends Command
{
    protected $signature = 'histories:normalize-client-times {--history=* : Restrict to history IDs} {--workstation= : Restrict to a workstation} {--apply : Apply reviewed corrections; default is dry run}';
    protected $description = 'Normalize corroborated PerfectLum local clock epochs while retaining report IDs and raw timestamp evidence';

    public function handle(NativeHistoryTimestamp $resolver): int
    {
        if ($this->option('apply') && !$this->option('history') && !$this->option('workstation')) {
            $this->error('Applying changes requires an explicit history or workstation scope.');
            return self::FAILURE;
        }
        $query = History::query()->with('display.workstation.workgroup.facility', 'syncResolution')
            ->when($this->option('history'), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->when($this->option('workstation'), fn ($q, $id) => $q->whereHas('display', fn ($d) => $d->where('workstation_id', $id)));
        $changed = 0;
        foreach ($query->orderBy('id')->lazyById(100) as $history) {
            $timing = $this->resolveStoredTime($history, $resolver);
            $zone = $timing['timezone'];
            if ($timing['timestamp'] === (int) $history->time) continue;
            $this->line("History {$history->id}: {$history->time} -> {$timing['timestamp']} ({$zone})");
            if ($this->option('apply')) {
                DB::transaction(function () use ($history, $resolver, $zone) {
                    Workstation::whereKey($history->display->workstation_id)->lockForUpdate()->firstOrFail();
                    $row = History::whereKey($history->id)->lockForUpdate()->firstOrFail();
                    $timing = $this->resolveStoredTime($row, $resolver);
                    if ($timing['timestamp'] === (int) $row->time) return;
                    if (History::where('display_id', $row->display_id)->where('time', $timing['timestamp'])
                        ->where('type', $row->type)->where('name', $row->name)->whereKeyNot($row->id)->exists()) {
                        throw new \RuntimeException("History {$row->id} conflicts with an existing normalized record; review required.");
                    }
                    $row->update(['time' => $timing['timestamp']]);
                    $resolution = $row->syncResolution;
                    $context = $resolution?->context ?? [];
                    $context['timestamp'] = $timing;
                    HistorySyncResolution::updateOrCreate(['history_id' => $row->id], [
                        'workstation_id' => $history->display->workstation_id,
                        'resolved_display_id' => $row->display_id,
                        'requested_client_id' => $resolution?->requested_client_id ?? (string) $history->display->client_id,
                        'method' => $resolution?->method ?? 'exact',
                        'confidence' => $resolution?->confidence ?? 'high',
                        'context' => $context,
                    ]);
                    if (Schema::hasTable('native_history_task_links')) {
                        $taskIds = DB::table('native_history_task_links')->where('history_id', $row->id)->pluck('task_id');
                        DB::table('tasks')->whereIn('id', $taskIds)->where('display_id', $row->display_id)
                            ->where('lastrun', $timing['client_timestamp'])->update(['lastrun' => $timing['timestamp']]);
                    }
                });
            }
            $changed++;
        }
        $this->info(($this->option('apply') ? 'Corrected' : 'Would correct')." {$changed} histories.");
        return self::SUCCESS;
    }

    private function resolveStoredTime(History $history, NativeHistoryTimestamp $resolver): array
    {
        $station = $history->display?->workstation;
        $zone = $station?->workgroup?->facility?->timezone;
        $context = $history->syncResolution?->context ?? [];
        $raw = (int) ($context['timestamp']['client_timestamp'] ?? $history->time);
        $recorded = $context['timestamp'] ?? [];
        // Accepted UTC is immutable when the client is upgraded or a facility's
        // timezone is edited. Those are not new evidence about this old report.
        if (in_array($recorded['encoding'] ?? null, ['local_wall_clock', 'utc'], true)
            && (int) ($recorded['timestamp'] ?? 0) > 0 && (int) $recorded['timestamp'] === (int) $history->time) {
            return array_replace(['timezone' => $zone], $recorded, ['timestamp' => (int) $history->time]);
        }
        $version = strcasecmp((string) $station?->app, 'PerfectLum') === 0 ? $station->preference('appversion') : null;
        $timing = $resolver->resolve(['time' => $raw, 'type' => $history->type, 'name' => $history->name,
            'header' => ['elements' => $history->header]], $zone, $version);
        if ($timing['encoding'] === 'unchanged') $timing['timestamp'] = (int) $history->time;
        return $timing;
    }
}
