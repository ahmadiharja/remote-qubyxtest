<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Inventory only. This command never creates product access or changes credentials. */
final class ReviewLegacyLumMapping extends Command
{
    protected $signature = 'products:review-legacy-lum {--json : Print machine-readable aggregate output}';

    protected $description = 'Review candidate legacy PerfectLum facilities without changing authorization';

    public function handle(): int
    {
        $facilities = DB::table('facilities')->whereNull('deleted_at')->pluck('id');
        $summary = [
            'facilities' => $facilities->count(),
            'active_users' => 0,
            'lum_labelled_workstations' => 0,
            'chroma_labelled_workstations' => 0,
            'other_or_unlabelled_workstations' => 0,
            'facilities_needing_manual_review' => 0,
            'note' => 'Labels and platform values are hints only; no entitlement or license is verified or created.',
        ];

        foreach ($facilities as $facilityId) {
            $summary['active_users'] += DB::table('users')->where('facility_id', $facilityId)
                ->where('status', 1)->where('enabled', 1)->whereNull('deleted_at')->count();

            $labels = DB::table('workstations as w')
                ->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
                ->where('g.facility_id', $facilityId)->whereNull('w.deleted_at')
                ->selectRaw('LOWER(TRIM(w.app)) AS label, COUNT(*) AS total')
                ->groupBy('label')->pluck('total', 'label');
            $lum = (int) ($labels['perfectlum'] ?? 0);
            $chroma = (int) ($labels['perfectchroma'] ?? 0);
            $other = $labels->sum() - $lum - $chroma;
            $summary['lum_labelled_workstations'] += $lum;
            $summary['chroma_labelled_workstations'] += $chroma;
            $summary['other_or_unlabelled_workstations'] += $other;
            if ($chroma || $other || !$lum) {
                $summary['facilities_needing_manual_review']++;
            }
        }

        if ($this->option('json')) {
            $this->line(json_encode($summary, JSON_THROW_ON_ERROR));
        } else {
            $this->table(['Metric', 'Count'], collect($summary)->except('note')->map(fn ($value, $key) => [$key, $value])->values()->all());
            $this->warn($summary['note']);
        }

        return self::SUCCESS;
    }
}
