<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Live PerfectLum already stored explicit disabled choices, positive
        // native next runs and completed one-shot rows. Preserve this evidence
        // when introducing staging's activation_known column; keep ambiguous
        // startup/zero-runtime rows unknown and leave PerfectChroma unchanged.
        $ids = DB::table('tasks as t')
            ->join('displays as d', 'd.id', '=', 't.display_id')
            ->join('workstations as w', 'w.id', '=', 'd.workstation_id')
            ->whereRaw('LOWER(TRIM(w.app)) = ?', ['perfectlum'])
            ->where('t.activation_known', 0)
            ->where(fn ($q) => $q->where('t.disabled', 1)->orWhere('t.nextrun', '>', 0)
                ->orWhere(fn ($done) => $done->where('t.schtype', 1)->where('t.nextrun', 0)->where('t.lastrun', '>', 0)))
            ->pluck('t.id');
        foreach ($ids->chunk(500) as $chunk) {
            DB::table('tasks')->whereIn('id', $chunk->all())->update(['activation_known' => 1]);
        }
    }

    public function down(): void
    {
        // Do not erase later operator choices or native receipts on rollback.
    }
};
