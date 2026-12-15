<?php

namespace App\Services\Operations;

use App\Models\ScheduleType;
use App\Models\Workstation;
use App\Support\IntegrationSafety;
use App\Support\PerfectLumClient;
use App\Support\PerfectLumStagingControls;
use App\Support\ViewerClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** PerfectLum 4.0 copies a display's report time to other, even disabled, schedules. */
final class PerfectLumConformanceEcho
{
    /** Called under the workstation sync lock after either half of a measurement arrives. */
    public static function reconcile(Workstation $station): void
    {
        foreach (self::verifiedCopies($station) as $copy) {
            // Keep the actual client echo on the receipt. Never send an edit or change a link.
            DB::table('tasks')->where('id', $copy['id'])->where('disabled', 1)->where('sync', 1)
                ->where('lastrun', $copy['echo'])->where('nextrun', 0)
                ->update(['lastrun' => $copy['last'], 'status' => $copy['status'], 'updated_at' => now()]);
        }
    }

    public static function forTask(object $row): ?int
    {
        $station = Workstation::find($row->ws_id);
        if (!$station) return null;
        foreach (self::verifiedCopies($station, (int) $row->id) as $copy) {
            if ($copy['last'] === (int) $row->lastrun) return $copy['echo'];
        }
        return null;
    }

    /** @return \Generator<int, array{id:int, echo:int, last:int, status:int}> */
    private static function verifiedCopies(Workstation $station, ?int $id = null): \Generator
    {
        if (!PerfectLumClient::matches($station->app) || $station->preference('appversion') !== '4.0') return;

        $cutoff = PerfectLumStagingControls::cutoff($station);
        $tasks = DB::table('native_task_deliveries as r')
            ->join('tasks as t', 't.id', '=', 'r.task_id')
            ->join('displays as d', 'd.id', '=', 't.display_id')
            ->where('r.workstation_id', $station->id)->where('d.workstation_id', $station->id)
            ->whereColumn('r.display_id', 'd.id')->whereNull('d.deleted_at')->where('d.is_deleted', 0)
            ->where('t.type', 'con')->whereIn('t.schtype', [ScheduleType::ONCE, ScheduleType::DAILY])
            ->where('t.disabled', 1)->where('t.nextrun', 0)->where('t.sync', 1)->where('t.user_id', '>', 0)
            ->where('t.deleted', 0)->whereNull('t.deleted_at')->where('r.deleted', 0)
            ->whereNotNull('r.observed_at')->whereNotNull('r.last_sent_at')->whereNotNull('r.execution_observed_at')
            ->where('r.last_observed_lastrun', '>', 0)
            ->when($id, fn ($q) => $q->where('t.id', $id)->whereColumn('t.lastrun', '<', 'r.last_observed_lastrun'),
                fn ($q) => $q->where('t.lastrun', '>', 0)->whereColumn('t.lastrun', '<=', 'r.last_observed_lastrun'))
            ->when($cutoff, fn ($q) => $q->where('t.created_at', '>=', $cutoff))
            ->get(['t.id', 't.client_id', 't.display_id', 't.schtype', 't.lastrun', 'r.last_observed_lastrun', 'r.last_sent_at', 'r.payload']);

        foreach ($tasks as $task) {
            if (!IntegrationSafety::permitsTask((int) $task->id)) continue;
            // A delayed replay can be older than the latest receipt. Validate the
            // timestamp being repaired, or the latest receipt for read-only details.
            $echo = (int) ($id ? $task->last_observed_lastrun : $task->lastrun);
            $sent = CarbonImmutable::parse($task->last_sent_at, 'UTC')->timestamp;
            if ($echo <= $sent || $echo > now()->timestamp + 300) continue;
            $stop = json_decode($task->payload, true);
            if (empty($task->client_id) || (int) ($stop['taskId'] ?? 0) !== (int) $task->client_id
                || ($stop['type'] ?? '') !== 'con' || ($stop['disabled'] ?? false) !== true
                || (int) ($stop['schtype'] ?? -1) !== (int) $task->schtype || ($stop['nextrun'] ?? null) !== 0
                || !isset($stop['lastrun'], $stop['status'])) continue;

            $zone = $station->workgroup?->facility?->timezone ?: 'UTC';
            $wall = $echo + CarbonImmutable::createFromTimestampUTC($echo)->setTimezone($zone)->offset;
            $reports = DB::table('native_history_task_links as l')
                ->join('histories as h', 'h.id', '=', 'l.history_id')
                ->join('tasks as owner', 'owner.id', '=', 'l.task_id')
                ->where('l.display_id', $task->display_id)->where('h.display_id', $task->display_id)
                ->where('owner.display_id', $task->display_id)->where('owner.type', 'con')
                ->where('h.type', 3)->where('h.disabled', 0)->whereNull('h.deleted_at')->whereIn('h.result', [2, 3]);
            // Require a unique report owned by a different task on this exact display.
            $match = (clone $reports)->whereIn('h.time', [$echo, $wall])->limit(2)->get(['l.task_id', 'h.time', 'h.header']);
            if ($match->count() !== 1 || (int) $match[0]->task_id === (int) $task->id
                || ViewerClock::historyTimestamp($match[0], $zone) !== $echo) continue;

            // The confirmed stop packet contains the previous Finish in local wall time.
            // Only recover it when corroborated by the task's own last report.
            $own = $reports->where('l.task_id', $task->id)->orderByDesc('h.time')->first(['h.time', 'h.header', 'h.result']);
            $last = 0;
            if ($own) {
                $at = ViewerClock::historyTimestamp($own, $zone);
                $last = (int) $stop['lastrun'] - CarbonImmutable::createFromTimestampUTC($at)->setTimezone($zone)->offset;
                if ($last < $at || $last > $at + 10 || $last > $sent
                    || (int) $stop['status'] !== ((int) $own->result === 2 ? 0 : 1)) continue;
            } elseif ((int) $stop['lastrun'] !== 0) {
                continue;
            }
            yield ['id' => (int) $task->id, 'echo' => $echo, 'last' => $last, 'status' => (int) $stop['status']];
        }
    }
}
