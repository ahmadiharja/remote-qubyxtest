<?php

namespace App\Services\Operations;

use App\Models\Task;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only provenance shared by Scheduler, calibration jobs and edit guards. */
final class TaskScheduleSource
{
    private array $tables = [];
    private const EVENTS = ['policy.program_task_created', 'policy.schedule_created', 'policy.schedule_revised'];

    private function has(string $table): bool
    {
        return $this->tables[$table] ??= Schema::hasTable($table);
    }

    public function manual(string $kind = 'task'): array
    {
        return ['key'=>$kind === 'qa_task' ? 'regulation' : 'manual', 'label'=>$kind === 'qa_task' ? 'QA regulation' : 'Manual', 'name'=>null, 'version'=>null, 'policyUrl'=>null,
            'managed'=>false, 'historical'=>false,
            'note'=>$kind === 'qa_task' ? 'QA schedule reported by the PC client.' : 'Schedule created in the web portal or PC client; no web policy owns it.'];
    }

    public function forTask(Task $task): array
    {
        $task->loadMissing('display.workstation.workgroup');
        $row=(object)['id'=>$task->id, 'record_type'=>'task', 'display_id'=>$task->display_id,
            'ws_id'=>$task->display?->workstation_id, 'fac_id'=>$task->display?->workstation?->workgroup?->facility_id];
        return $this->forRows(collect([$row]))[$task->id] ?? $this->manual();
    }

    public function forRows(Collection $rows): array
    {
        $rows=$rows->filter(fn($r)=>($r->record_type ?? 'task')==='task')->keyBy('id');
        if($rows->isEmpty())return [];
        $ids=$rows->keys()->all();$owners=[];
        foreach (['program'=>'operations_native_program_targets','preset'=>'operations_native_schedule_targets'] as $kind=>$table) {
            if(!$this->has($table))continue;
            foreach(DB::table($table)->whereIn('task_id',$ids)->get() as $target){
                $row=$rows[$target->task_id] ?? null;
                if(!$row || (int)$target->display_id!==(int)$row->display_id || (int)$target->workstation_id!==(int)$row->ws_id
                    || (int)$target->facility_id!==(int)$row->fac_id)continue;
                $owners[$target->task_id]=['kind'=>$kind,'id'=>(int)($target->program_id ?? $target->policy_id),
                    'version'=>(int)($target->version ?? $target->policy_version), 'state'=>$target->state, 'facility_id'=>(int)$target->facility_id];
            }
        }
        // Target rows can move to a new task. The creation audit keeps older
        // completed policy tasks identifiable without rewriting their records.
        if($this->has('operations_events')){
            foreach(DB::table('operations_events')->where('subject_type','task')->whereIn('subject_id',$ids)
                ->whereIn('event_type',self::EVENTS)->orderByDesc('id')->get() as $event){
                if(isset($owners[$event->subject_id]))continue;
                $row=$rows[$event->subject_id];$meta=json_decode($event->metadata ?? '{}',true);
                if((int)$event->facility_id!==(int)$row->fac_id || !is_array($meta)
                    || (isset($meta['display_id']) && (int)$meta['display_id']!==(int)$row->display_id)
                    || (isset($meta['workstation_id']) && (int)$meta['workstation_id']!==(int)$row->ws_id)
                    || empty($meta['policy_id']))continue;
                $owners[$event->subject_id]=['kind'=>$event->event_type==='policy.program_task_created'?'program':'preset',
                    'id'=>(int)$meta['policy_id'],'version'=>(int)($meta['policy_version'] ?? 0),'state'=>'historical','facility_id'=>(int)$event->facility_id];
            }
        }
        $programs=$this->has('operations_native_programs') ? DB::table('operations_native_programs')
            ->whereIn('id',array_column(array_filter($owners,fn($o)=>$o['kind']==='program'),'id'))->get()->keyBy('id') : collect();
        $presets=$this->has('operations_policies') ? DB::table('operations_policies')
            ->whereIn('id',array_column(array_filter($owners,fn($o)=>$o['kind']==='preset'),'id'))->get()->keyBy('id') : collect();
        $origins=app(TaskCreationOrigin::class)->forRows($rows);
        $out=[];
        foreach($rows as$row){
            $owner=$owners[$row->id] ?? null;$policy=$owner ? ($owner['kind']==='program' ? $programs[$owner['id']] ?? null : $presets[$owner['id']] ?? null) : null;
            if(!$owner || ($policy && $policy->facility_id!==null && (int)$policy->facility_id!==(int)$row->fac_id)){
                $origin=$origins[$row->id];
                $out[$row->id]=array_replace($this->manual(),['label'=>$origin['label'],'origin'=>$origin,'note'=>$origin['note']]);continue;
            }
            $program=$owner['kind']==='program';$historical=in_array($owner['state'],['historical','released','removal_queued','removal_unconfirmed'],true);
            $url=$program && config('native_policy.programs_enabled')
                ? route('operations.programs.assignments',['facility_id'=>$row->fac_id,'kind'=>$policy?->kind ?? 'qa']).'#program-display-'.$row->display_id
                : route('operations.policies',array_filter(['facility_id'=>$row->fac_id,'policy_id'=>$policy?->id,'kind'=>$policy?->kind]));
            $out[$row->id]=['key'=>'policy','label'=>'Policy','name'=>$policy?->name ?? 'Previous policy','version'=>$owner['version'],
                'policyUrl'=>$url,'managed'=>!$historical,'historical'=>$historical,
                'note'=>$historical ? 'Retained policy task. Create a new manual schedule for additional work.' : 'Schedule managed by policy. Review changes in the policy workspace.'];
        }
        return $out;
    }

    /** Correlated to an already scoped Scheduler union; filters before pagination. */
    public function filter(Builder $query, string $source): void
    {
        if(!in_array($source,['manual','policy'],true))return;
        $predicate=function(Builder $q){
                $q->whereRaw('1=0');
                foreach(['operations_native_program_targets','operations_native_schedule_targets']as$table){
                    if(!$this->has($table))continue;
                    $q->orWhereExists(fn($sub)=>$sub->selectRaw('1')->from($table.' as owner')
                        ->where('all_scheduler_rows.record_type','task')
                        ->whereColumn('owner.task_id','all_scheduler_rows.id')->whereColumn('owner.display_id','all_scheduler_rows.display_id')
                        ->whereColumn('owner.workstation_id','all_scheduler_rows.ws_id')->whereColumn('owner.facility_id','all_scheduler_rows.fac_id'));
                }
                if($this->has('operations_events'))$q->orWhereExists(fn($sub)=>$sub->selectRaw('1')->from('operations_events as owner')
                    ->where('all_scheduler_rows.record_type','task')->where('owner.subject_type','task')->whereIn('owner.event_type',self::EVENTS)
                    ->whereColumn('owner.subject_id','all_scheduler_rows.id')->whereColumn('owner.facility_id','all_scheduler_rows.fac_id')
                    ->whereRaw("(JSON_EXTRACT(owner.metadata, '$.display_id') IS NULL OR JSON_EXTRACT(owner.metadata, '$.display_id') = all_scheduler_rows.display_id)")
                    ->whereRaw("(JSON_EXTRACT(owner.metadata, '$.workstation_id') IS NULL OR JSON_EXTRACT(owner.metadata, '$.workstation_id') = all_scheduler_rows.ws_id)"));
        };
        $source==='policy' ? $query->where($predicate) : $query->whereNot($predicate);
    }

    public function blockedResponse(Task $task)
    {
        $source=$this->forTask($task);
        if($source['key']!=='policy')return null;
        return response()->json(['success'=>0,'message'=>$source['note'],'msg'=>$source['note'],'policyUrl'=>$source['policyUrl']],409);
    }

    public function newScheduleConflict(array $displayIds, string $type, ?int $except = null)
    {
        $rows=DB::table('tasks')->join('displays','displays.id','=','tasks.display_id')
            ->join('workstations','workstations.id','=','displays.workstation_id')->join('workgroups','workgroups.id','=','workstations.workgroup_id')
            ->whereIn('tasks.display_id',$displayIds)->where('tasks.type',$type)->where('tasks.deleted',0)->whereNull('tasks.deleted_at')
            ->where('tasks.disabled',0)->where('tasks.nextrun','>',0)->when($except,fn($q)=>$q->where('tasks.id','!=',$except))
            ->get(['tasks.id','tasks.display_id','workstations.id as ws_id','workgroups.facility_id as fac_id']);
        foreach($this->forRows($rows)as$source){
            if($source['key']!=='policy')continue;
            $message='A policy already schedules this task for a selected display. Review its assignment before creating another routine schedule.';
            return response()->json(['success'=>0,'message'=>$message,'msg'=>$message,'policyUrl'=>$source['policyUrl']],409);
        }
        return null;
    }
}
