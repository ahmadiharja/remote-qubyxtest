<?php

namespace App\Services;

use App\Support\ViewerClock;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;

/** Read-only pagination in the same chronology used by the report viewer. */
final class HistoryChronology
{
    private const BATCH_SIZE = 100;
    private const MAX_CLOCK_DRIFT = 172800; // Covers every IANA civil-time offset.

    public function page(Builder $query, string $order, int $offset, int $limit, int $total): Collection
    {
        if ($offset >= $total) return collect();
        $ascending = $order === 'asc';
        $needed = $offset + $limit;
        $bounded = true;
        if ($total > self::BATCH_SIZE) {
            $zones = (clone $query)->reorder()->select('facilities.timezone')
                ->selectRaw('MIN(histories.time) AS first_epoch, MAX(histories.time) AS last_epoch')
                ->groupBy('facilities.timezone')->get();
            $known = array_fill_keys(\DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true);
            foreach ($zones as $zone) {
                // Unknown zones/epochs cannot justify the early-stop bound.
                if (!isset($known[$zone->timezone ?: 'UTC']) || (int) $zone->first_epoch < 0
                    || (int) $zone->last_epoch > 253402300799) $bounded = false;
            }
        }
        $kept = [];
        $cursor = null;
        do {
            $batchQuery = (clone $query)->reorder()->orderBy('histories.time', $ascending ? 'asc' : 'desc')
                ->orderBy('histories.id', 'desc');
            if ($cursor) {
                $batchQuery->where(function ($next) use ($cursor, $ascending) {
                    if ($cursor->time === null) {
                        $next->where(fn ($tie) => $tie->whereNull('histories.time')->where('histories.id', '<', $cursor->id));
                        if ($ascending) $next->orWhereNotNull('histories.time');
                    } else {
                        $next->where('histories.time', $ascending ? '>' : '<', $cursor->time)
                            ->orWhere(fn ($tie) => $tie->where('histories.time', $cursor->time)->where('histories.id', '<', $cursor->id));
                        if (!$ascending) $next->orWhereNull('histories.time');
                    }
                });
            }
            $batch = $batchQuery->limit(self::BATCH_SIZE)->get();
            if ($batch->isEmpty()) break;
            foreach ($batch as $row) {
                $kept[] = ['at' => ViewerClock::historyTimestamp($row, $row->fac_timezone ?: 'UTC'), 'row' => $row];
            }
            usort($kept, static function ($left, $right) use ($ascending) {
                $time = $left['at'] <=> $right['at'];
                return ($ascending ? $time : -$time) ?: ((int) $right['row']->id <=> (int) $left['row']->id);
            });
            $kept = array_slice($kept, 0, $needed);
            $cursor = $batch->last();
            if ($batch->count() < self::BATCH_SIZE) break;
            if ($bounded && count($kept) === $needed && $cursor->time !== null) {
                $cutoff = $kept[$needed - 1]['at'];
                $remainingBound = (int) $cursor->time + ($ascending ? -self::MAX_CLOCK_DRIFT : self::MAX_CLOCK_DRIFT);
                if ($ascending ? $remainingBound > $cutoff : $remainingBound < $cutoff) break;
            }
        } while (true);

        return collect(array_slice($kept, $offset, $limit))->pluck('row');
    }
}
