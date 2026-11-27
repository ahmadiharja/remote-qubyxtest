<?php
namespace App\Services\Operations;

use App\Models\Facility;
use App\Models\Task;
use App\Models\Workstation;
use App\Support\PerfectLumStagingControls;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Facility-scoped policy control. Never deletes tasks, reports, assignments or native targets. */
final class FacilityQualityMode
{
    private const DEFINITION = ['display_id','type','testpattern','schtype','startdate','starttime',
        'daysofweek','dayofmonth','everynday','everynweek','monthes','nthflag','weekofmonth'];

    public function enabled(): bool { return (bool) config('qa_modes.enabled'); }
    public function mode(int $facility): string {
        if (!$this->enabled()) return 'policy'; // Compatibility while the feature is disabled.
        return DB::table('operations_qa_modes')->where('facility_id',$facility)->value('mode') ?? 'classic';
    }
    public function policy(int $facility): bool { return $this->mode($facility)==='policy'; }
    public function version(int $facility): int {
        return $this->enabled() ? (int) DB::table('operations_qa_modes')->where('facility_id',$facility)->value('version') : 0;
    }
    public function context(Request $request): ?Facility {
        if (!$this->enabled() || !$request->hasSession() || !$request->session()->get('id')) return null;
        $scope=ScopeAccess::fromRequest($request);$scope->authorizeRead();
        $id=$scope->isSuper() ? ($request->input('facility_id') ?: $request->session()->get('qa_mode_facility_id')) : $scope->user()->facility_id;
        return $id ? $scope->requireFacility((int)$id) : null;
    }
    private function ownedIds(int $station): array {
        $ids=[];
        foreach (['operations_native_program_targets','operations_native_schedule_targets'] as $table) {
            $ids=array_merge($ids,DB::table($table)->where('workstation_id',$station)->whereNotNull('task_id')->pluck('task_id')->all());
        }
        return array_values(array_unique(array_map('intval',$ids)));
    }
    private function signature(Task $task): array {
        return array_intersect_key($task->getRawOriginal(),array_flip(self::DEFINITION));
    }
    /** Caller holds the workstation lock. Stop only work explicitly owned by web policy. */
    public function pauseLocked(Workstation $station): void {
        if (!$this->enabled() || !PerfectLumStagingControls::permits($station)) return;
        $station->loadMissing('workgroup.facility');$facility=(int)$station->workgroup->facility_id;
        foreach (Task::query()->whereIn('id',$this->ownedIds((int)$station->id))->where('deleted',0)->whereNull('deleted_at')
            ->when(PerfectLumStagingControls::cutoff($station), fn ($query, $cutoff) => $query
                ->where('created_at', '>=', $cutoff))
            ->whereHas('display',fn($q)=>$q->where('workstation_id',$station->id)->whereNull('displays.deleted_at')->where('is_deleted',0))->get() as $task) {
            if ($task->disabled || (int)$task->schtype===1 && (int)$task->nextrun===0 && (int)$task->lastrun>0) continue;
            $old=DB::table('operations_qa_mode_tasks')->where('task_id',$task->id)->first();
            if (!$old || $old->resumed_at) {
                $receipt=DB::table('native_task_deliveries')->where('task_id',$task->id)->first();
                $wire=json_decode($receipt?->payload ?? '{}',true);
                // An identical unobserved stop is already awaiting a fresh PC echo.
                // capturePending keeps that revision; do not wait for a revision it cannot create.
                $stopOutstanding=$receipt && !$receipt->observed_at
                    && filter_var($wire['disabled'] ?? false,FILTER_VALIDATE_BOOLEAN)
                    && (int)($wire['nextrun'] ?? -1)===0;
                DB::table('operations_qa_mode_tasks')->updateOrInsert(['task_id'=>$task->id],[
                    'facility_id'=>$facility,'workstation_id'=>$station->id,
                    'snapshot'=>json_encode(['definition'=>$this->signature($task),'nextrun'=>(int)$task->nextrun,'lastrun'=>(int)$task->lastrun,
                        'minimum_stop_revision'=>(int)($receipt?->revision ?? 0)+($stopOutstanding ? 0 : 1)]),
                    'requires_ack'=>(bool)($task->client_id || $receipt?->last_sent_at), 'paused_at'=>now(),'resumed_at'=>null,
                ]);
            }
            // Do not rewrite schedule definitions, last execution, or history associations.
            DB::table('tasks')->where('id',$task->id)->update(['disabled'=>1,'sync'=>0,'updated_at'=>now()]);
        }
        // Cancel unsent policy-owned values, retaining current targets and normal client editing.
        foreach (DB::table('operations_native_keys')->where('workstation_id',$station->id)->get() as $key) {
            DB::table('workstation_preferences')->where('workstation_id',$station->id)->where('name',$key->name)
                ->where('value',$key->owned_value)->where('sync',0)->update(['sync'=>1,'updated_at'=>now()]);
        }
    }
    public function pendingStops(int $facility): int {
        if (!$this->enabled()) return 0;
        $rows=DB::table('operations_qa_mode_tasks as p')->join('tasks as t','t.id','=','p.task_id')
            ->leftJoin('native_task_deliveries as d','d.task_id','=','p.task_id')
            ->where('p.facility_id',$facility)->whereNull('p.resumed_at')->where('p.requires_ack',1)->where('t.deleted',0)
            ->get(['p.snapshot','d.payload','d.observed_at','d.revision']);
        return $rows->filter(function($row){
            $payload=json_decode($row->payload ?? '{}',true);$snapshot=json_decode($row->snapshot,true);
            return !$row->observed_at || (int)$row->revision < ($snapshot['minimum_stop_revision'] ?? PHP_INT_MAX)
                || !filter_var($payload['disabled'] ?? false,FILTER_VALIDATE_BOOLEAN) || (int)($payload['nextrun'] ?? -1)!==0;
        })->count();
    }

    private function resumeLocked(Workstation $station): void {
        foreach (DB::table('operations_qa_mode_tasks')->where('workstation_id',$station->id)->whereNull('resumed_at')->get() as $paused) {
            $task=Task::find($paused->task_id);$snapshot=json_decode($paused->snapshot,true);
            $canResume=$task && !$task->deleted && !$task->display?->deleted_at && !$task->display?->is_deleted && (int)$task->display?->workstation_id===(int)$station->id
                && $this->signature($task)===$snapshot['definition'] && $task->disabled
                && !((int)$task->schtype===1 && ((int)$task->lastrun>(int)$snapshot['lastrun'] || (int)$snapshot['nextrun']<=now()->timestamp+60));
            // An expired Once, an edited schedule, or a result received while paused requires review.
            $cutoff = PerfectLumStagingControls::cutoff($station);
            if ($canResume && (!$cutoff || (string) $task->getRawOriginal('created_at') >= $cutoff)) {
                $task->disabled=0;$task->sync=0;$task->save();
            }
            DB::table('operations_qa_mode_tasks')->where('task_id',$paused->task_id)->update(['resumed_at'=>now()]);
        }
    }
    public function review(int $facility,string $target): array {
        $stations=Workstation::query()->whereNull('workstations.deleted_at')->whereHas('workgroup',fn($q)=>$q->where('facility_id',$facility)->whereNull('workgroups.deleted_at'))->where('app','PerfectLum')->get();
        $ids=[];foreach($stations as $station)$ids=array_merge($ids,$this->ownedIds((int)$station->id));
        $rows=Task::query()->with('display.workstation')->whereIn('id',$ids)->where('deleted',0)->orderBy('id')->get();
        $manual=DB::table('tasks as t')->join('displays as d','d.id','=','t.display_id')->join('workstations as w','w.id','=','d.workstation_id')
            ->join('workgroups as g','g.id','=','w.workgroup_id')->where('g.facility_id',$facility)->where('w.app','PerfectLum')
            ->where('t.deleted',0)->whereNull('t.deleted_at')->whereNull('d.deleted_at')->where('d.is_deleted',0)->whereNull('w.deleted_at')->whereNull('g.deleted_at')->where('t.disabled',0)->where('t.nextrun','>',0)->whereNotIn('t.id',$ids)->count();
        $facts=['facility_id'=>$facility,'target'=>$target,'mode'=>$this->mode($facility),'version'=>$this->version($facility),
            'manual_active'=>$manual,'pending_stops'=>$this->pendingStops($facility),
            'tasks'=>$rows->map(fn($t)=>['id'=>(int)$t->id,'disabled'=>(bool)$t->disabled,'definition'=>$this->signature($t),
                'nextrun'=>(int)$t->nextrun,'lastrun'=>(int)$t->lastrun])->all()];
        return $facts+['rows'=>$rows,'token'=>hash_hmac('sha256',json_encode($facts),config('app.key'))];
    }
    public function switchMode(int $facility,string $mode,int $expected,string $token,int $actor): void {
        abort_unless($this->enabled() && in_array($mode,['classic','policy'],true),422);
        DB::transaction(function()use($facility,$mode,$expected,$token,$actor){
            Facility::query()->whereKey($facility)->lockForUpdate()->firstOrFail();
            abort_unless($this->version($facility)===$expected,409,'The mode changed. Reload and review again.');
            $stations=Workstation::query()->with('workgroup.facility')->whereNull('workstations.deleted_at')->whereHas('workgroup',fn($q)=>$q->where('facility_id',$facility)->whereNull('workgroups.deleted_at'))
                ->where('app','PerfectLum')->orderBy('id')->lockForUpdate()->get();
            abort_unless($stations->every(fn($w)=>PerfectLumStagingControls::permits($w)),403,'Facility contains workstations outside the staging test scope.');
            $review=$this->review($facility,$mode);
            abort_unless(hash_equals($review['token'],$token),409,'Schedules changed. Review the mode change again.');
            if ($mode===$this->mode($facility)) return;
            if ($mode==='policy' && $review['pending_stops']) throw ValidationException::withMessages(['mode'=>'Wait for the PC to confirm paused policy tasks before enabling Policy again.']);
            DB::table('operations_qa_modes')->updateOrInsert(['facility_id'=>$facility],[
                'mode'=>$mode,'version'=>$expected+1,'changed_by'=>$actor,'updated_at'=>now(),
                'created_at'=>DB::table('operations_qa_modes')->where('facility_id',$facility)->value('created_at') ?? now(),
            ]);
            foreach ($stations as $station) {
                if ($mode==='classic') $this->pauseLocked($station);
                else $this->resumeLocked($station);
            }
            app(EventRecorder::class)->record($facility,$actor,'web','qa.mode_changed','facility',$facility,
                'Quality Assurance mode changed',['from'=>$review['mode'],'to'=>$mode,'version'=>$expected+1]);
        },3);
    }
}
