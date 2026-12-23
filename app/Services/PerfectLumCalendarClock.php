<?php

namespace App\Services;

use App\Models\History;
use App\Models\Workstation;
use App\Support\ViewerClock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Read-only conversion of legacy PerfectLum wall-clock seconds for calendar views. */
final class PerfectLumCalendarClock
{
    // Covers positive and negative UTC offsets, including DST transitions.
    private const MARGIN = 86400;

    private function __construct(private array $stations) {}

    public static function forRequest(Request $request): self
    {
        if (!$request->hasSession() || $request->session()->get('platform', 'perfectlum') !== 'perfectlum') {
            return new self([]);
        }
        $operator = (int) $request->session()->get('id');
        $path = storage_path('app/pl-calendar-pilot.json');
        $scope = config('perfectlum.calendar_pilot');
        if ($scope === null && is_readable($path)) {
            $scope = json_decode(file_get_contents($path), true);
        }
        if ($operator <= 0 || !is_array($scope['operators'] ?? null) || !is_array($scope['workstations'] ?? null)
            || !in_array($operator, $scope['operators'], true)) {
            return new self([]);
        }

        return new self(array_filter($scope['workstations'], static fn ($id) => is_int($id) && $id > 0));
    }

    public function applies(?Workstation $station): bool
    {
        return $station?->app === 'PerfectLum' && in_array((int) $station->id, $this->stations, true);
    }

    /** Retain the original range for other products, even for a mixed facility. */
    public function constrain(Builder $query, int $start, int $end, bool $legacyInclusiveEnd): void
    {
        $query->where(function (Builder $range) use ($start, $end, $legacyInclusiveEnd) {
            $range->where('time', '>=', $start)->where('time', $legacyInclusiveEnd ? '<=' : '<', $end);
            if ($this->stations) {
                $range->orWhere(fn (Builder $extra) => $extra
                    ->whereBetween('time', [$start - self::MARGIN, $end + self::MARGIN])
                    ->whereHas('display.workstation', fn ($ws) => $ws
                        ->whereIn('workstations.id', $this->stations)->where('workstations.app', 'PerfectLum')));
            }
        });
    }

    /** Use a detached presentation copy. Never change the raw timestamp used for sync or deduplication. */
    public function forDisplay(History $report, string $zone): History
    {
        $copy = clone $report;
        $instant = ViewerClock::historyTimestamp($report, $zone);
        $copy->time = $instant > 0 ? $instant : (int) $report->time;
        return $copy;
    }

    public function directReport(History $report): History
    {
        return $this->stations && $this->applies($report->display?->workstation)
            ? $this->forDisplay($report, $report->getFacilityTimezone()) : $report;
    }
}
