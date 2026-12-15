<?php

namespace App\Services\Operations;

use App\Services\HistoryChronology;
use App\Support\ReportScore;
use App\Support\ViewerClock;
use Illuminate\Support\Facades\DB;

/** Measurement history for one display or an authorized workstation's set of displays. */
final class WorkspaceHistory
{
    private function badge(string $label, string $tone = 'neutral'): array
    {
        return compact('label', 'tone');
    }

    public function forDisplays(
        array $displayIds, string $sourceZone, string $timezone, string $tab, ?int $pageSize = null,
    ): array {
        if (!$displayIds) return [collect(), 0];
        $count = DB::table('histories')->whereIn('display_id', $displayIds)->whereNull('deleted_at')->count();
        $limit = $pageSize ?? match ($tab) { 'overview' => 12, 'history', 'log' => 25, default => 0 };
        if (!$count || !$limit) return [collect(), $count];
        $query = DB::table('histories')
            ->join('displays', 'displays.id', '=', 'histories.display_id')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->whereIn('histories.display_id', $displayIds)->whereNull('histories.deleted_at')
            ->select(['histories.id', 'histories.display_id', 'histories.name', 'histories.regulation', 'histories.header', 'histories.time',
                'histories.result', 'histories.disabled', 'facilities.timezone as fac_timezone']);
        $rows = app(HistoryChronology::class)->page($query, 'desc', 0, $limit, $count);
        // Graphs can be large. Decode one record at a time and retain just the two readings.
        $metrics = [];
        if (in_array($tab, ['overview', 'history'], true)) {
            foreach (DB::table('histories')->whereIn('display_id', $displayIds)->whereIn('id', $rows->pluck('id'))
                ->select('id', 'steps')->cursor() as $row) {
                $metrics[$row->id] = self::metrics($row->steps);
            }
        }
        $history = $rows->map(function ($row) use ($sourceZone, $timezone, $metrics) {
            $timestamp = ViewerClock::historyTimestamp($row, $sourceZone);
            return [
                'id' => (int) $row->id, 'displayId' => (int) $row->display_id, 'name' => $row->name ?: 'Display test',
                'regulation' => $row->regulation, 'timestamp' => $timestamp,
                'at' => TaskSyncPresentation::time($timestamp, $timezone, true) ?: 'Not recorded',
                'result' => $row->disabled ? $this->badge('Excluded') : match ((int) $row->result) {
                    2 => $this->badge('Passed', 'success'), 3 => $this->badge('Failed', 'danger'),
                    4 => $this->badge('Skipped', 'warning'), 5 => $this->badge('Canceled'),
                    default => $this->badge('Unknown'),
                },
            ] + ($metrics[$row->id] ?? ['lmax' => null, 'gsdf' => null]);
        });
        return [$history, $count];
    }

    public static function metrics(?string $steps): array
    {
        $values = ['lmax' => null, 'gsdf' => null];
        $sections = json_decode((string) $steps, true);
        if (!is_array($sections)) return $values;
        foreach ($sections as $step) {
            if (!is_array($step['scores'] ?? null)) continue;
            foreach ($step['scores'] as $score) {
                if (!is_string($score['name'] ?? null) || !is_scalar($score['measured'] ?? null)) continue;
                $name = strtolower(trim(strip_tags($score['name'])));
                $value = trim(strip_tags(str_ireplace('<sup>2</sup>', '²', html_entity_decode((string) $score['measured']))));
                if (!preg_match('/\d/', $value)) continue;
                if ($name === 'result max luminance') {
                    $values['lmax'] ??= preg_match('/^\d+(?:[.,]\d+)?$/', $value) ? $value.' cd/m²' : $value;
                } elseif (in_array($name, ['aapm gsdf deviation', 'gsdf deviation', 'deviation from dicom gsdf'], true)) {
                    $values['gsdf'] ??= ReportScore::withUnit($name, $value);
                }
            }
        }
        return $values;
    }
}
