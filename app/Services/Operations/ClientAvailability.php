<?php

namespace App\Services\Operations;

use App\Support\DisplayConnectionStatus;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;

/** Project a scoped PerfectLum workstation query without counting individual display connections. */
final class ClientAvailability
{
    public function __construct(private readonly DisplayConnectionStatus $connections) {}

    /** @return list<int> */
    public function offlineIds(Builder|EloquentBuilder $query): array
    {
        $stations = $query instanceof EloquentBuilder ? $query->toBase() : clone $query;
        $rows = $stations->select([
            'workstations.id', 'workstations.id as workstation_id', 'workstations.last_connected as ws_last_connected',
        ])->distinct()->get();
        $states = $this->connections->forInventoryRows($rows);

        // Never connected, invalid and future timestamps remain unknown.
        return array_keys(array_filter($states, static fn ($connection) => $connection['state'] === 'offline'));
    }
}
