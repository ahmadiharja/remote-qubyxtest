<?php

namespace App\Services\Operations;

use App\Models\ScheduleType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Preserve the instant of a web schedule that has never reached a client. */
final class PendingTaskTimezone
{
    public function rebase(int $facilityId, string $from, string $to): array
    {
        if ($from === $to || !Schema::hasTable('tasks') || !Schema::hasTable('displays')) return [];
        // Partial test/legacy schemas cannot establish delivery provenance.
        foreach (['client_id','user_id','activation_known','deleted_at'] as $column) {
            if (!Schema::hasColumn('tasks', $column)) return [];
        }
        try { new \DateTimeZone($from); new \DateTimeZone($to); }
        catch (\Throwable) { throw ValidationException::withMessages(['timezone'=>'A valid previous and new timezone are required to preserve pending schedules.']); }

        $stationIds = DB::table('workstations as w')->join('workgroups as g','g.id','=','w.workgroup_id')
            ->where('g.facility_id',$facilityId)->whereNull('w.deleted_at')->whereNull('g.deleted_at')->orderBy('w.id')->pluck('w.id');
        DB::table('workstations')->whereIn('id',$stationIds)->orderBy('id')->lockForUpdate()->get();
        $query = DB::table('tasks as t')->join('displays as d','d.id','=','t.display_id')
            ->whereIn('d.workstation_id',$stationIds)->whereNull('d.deleted_at')
            ->where('t.deleted',0)->whereNull('t.deleted_at')->where('t.sync',0)
            ->where('t.disabled',0)->where('t.activation_known',1)->whereNotNull('t.user_id')
            ->where(fn($q)=>$q->whereNull('t.client_id')->orWhere('t.client_id',0))
            ->where('t.lastrun',0)->where('t.nextrun','>',now()->timestamp)->where('t.schtype','!=',ScheduleType::STARTUP);
        if (Schema::hasColumn('displays','is_deleted')) $query->where('d.is_deleted',0);
        if (Schema::hasTable('native_task_deliveries')) {
            $query->whereNotExists(fn($q)=>$q->selectRaw('1')->from('native_task_deliveries as n')
                ->whereColumn('n.task_id','t.id')->where(fn($q)=>$q->whereNotNull('n.last_sent_at')->orWhereNotNull('n.observed_at')->orWhere('n.attempts','>',0)));
        }
        // Policies own their targets and revisions; this service never edits them.
        if (Schema::hasTable('operations_native_schedule_targets')) {
            $query->whereNotExists(fn($q)=>$q->selectRaw('1')->from('operations_native_schedule_targets as p')->whereColumn('p.task_id','t.id'));
        }
        $changes=[];
        foreach ($query->select('t.*')->orderBy('t.id')->get() as $row) {
            $change=$this->change($row,$from,$to);
            if ($change) $changes[]=$change;
        }
        // Query-builder writes deliberately bypass TaskObserver: nextrun must
        // remain bit-for-bit identical, and completed Once tasks must not restart.
        foreach ($changes as $change) {
            $count=DB::table('tasks')->where('id',$change['task_id'])->where('sync',0)
                ->where('startdate',$change['from_date'])->where('starttime',$change['from_time'])
                ->where('nextrun',$change['nextrun'])->update(['startdate'=>$change['to_date'],'starttime'=>$change['to_time']]);
            if ($count !== 1) throw ValidationException::withMessages(['timezone'=>'A pending schedule changed during this update. Reload the facility before trying again.']);
        }
        return $changes;
    }

    public function change(object $row, string $from, string $to): ?array
    {
        $date=str_replace('.','-',trim((string)$row->startdate));
        $time=trim((string)$row->starttime);
        try { $start=CarbonImmutable::createFromFormat('!Y-m-d H:i',$date.' '.$time,$from); }
        catch (\Throwable) { return null; }
        // Never infer a source zone from an offset, postponed reminder or result.
        if (!$start || $start->format('Y-m-d H:i') !== $date.' '.$time || $start->timestamp !== (int)$row->nextrun) return null;
        $converted=$start->setTimezone($to);
        if ((int)$row->schtype !== ScheduleType::ONCE && $converted->format('Y-m-d') !== $date) {
            throw ValidationException::withMessages(['timezone'=>'This timezone change crosses a calendar date for a pending recurring task. Review its recurrence before changing the facility timezone.']);
        }
        if ($converted->format('Y-m-d H:i') === $date.' '.$time) return null;
        return ['task_id'=>(int)$row->id,'from_date'=>(string)$row->startdate,'from_time'=>$time,
            'to_date'=>$converted->format('Y-m-d'),'to_time'=>$converted->format('H:i'),'nextrun'=>(int)$row->nextrun];
    }
}
