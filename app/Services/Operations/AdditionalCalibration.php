<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\Task;
use App\Support\IntegrationSafety;
use App\Support\PerfectLumStagingControls;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** An explicit one-shot request; never changes a routine or an existing result. */
final class AdditionalCalibration
{
    public function queue(Display $display, int $actor): Task
    {
        $display->loadMissing('workstation.workgroup.facility');
        $station=$display->workstation;$group=$station?->workgroup;$facility=$group?->facility;
        abort_unless($station && $group && $facility && !$display->deleted_at && !$display->is_deleted
            && !$station->deleted_at && !$group->deleted_at && !$facility->deleted_at
            && strcasecmp((string)$station->app,'PerfectLum')===0,422,'This PerfectLum display is unavailable.');
        abort_unless(PerfectLumStagingControls::permits($station),403,'This workstation is outside the staging test scope.');
        abort_if(app(FacilityQualityMode::class)->enabled() && app(FacilityQualityMode::class)->policy((int)$facility->id),409,'Use the policy workspace in Policy mode.');
        return DB::transaction(function()use($display,$station,$facility,$actor){
            DB::table('workstations')->where('id',$station->id)->lockForUpdate()->first();
            $display->refresh();$station->refresh();$station->load('workgroup.facility');
            abort_unless((int)$display->workstation_id===(int)$station->id && !$display->deleted_at && !$display->is_deleted
                && !$station->deleted_at && !$station->workgroup?->deleted_at && !$station->workgroup?->facility?->deleted_at
                && (int)$station->workgroup?->facility_id===(int)$facility->id,409,'Display location changed. Reload before requesting calibration.');
            abort_if(filter_var($display->preference('exclude'),FILTER_VALIDATE_BOOLEAN),422,'This display is excluded from calibration.');
            // Double clicks reuse pending work. Completed one-shots (nextRun=0)
            // are excluded, so their identity and history cannot be replayed.
            $pending=Task::query()->where('display_id',$display->id)->where('type','cal')->where('deleted',0)
                ->where('disabled',0)->where('activation_known',1)->where('nextrun','>',0)
                ->when(IntegrationSafety::enabled(), fn ($query) => $query
                    ->where('id', '>=', (int) config('integration_safety.task_min_id', PHP_INT_MAX)))
                ->when(PerfectLumStagingControls::cutoff($station), fn ($query, $cutoff) => $query
                    ->where('created_at', '>=', $cutoff))
                ->where('nextrun','<=',now()->timestamp+300)->orderBy('nextrun')->first();
            if($pending)return $pending;
            $now=now($facility->timezone ?: 'UTC');
            $task=Task::create(['display_id'=>$display->id,'type'=>'cal','testpattern'=>'SMPTE','schtype'=>1,
                'startdate'=>$now->format('Y.m.d'),'starttime'=>$now->format('H:i'),'status'=>0,'lastrun'=>0,
                'nextrun'=>$now->timestamp,'disabled'=>0,'activation_known'=>1,'sync'=>0,'deleted'=>0,
                'user_id'=>$actor,'created_at'=>now(),'updated_at'=>now()]);
            app(EventRecorder::class)->record((int)$facility->id,$actor,'web','calibration.additional_requested','task',(int)$task->id,
                'Additional calibration requested; routine schedules and native targets retained',[
                    'task_id'=>(int)$task->id,'display_id'=>(int)$display->id,'workstation_id'=>(int)$station->id]);
            return $task;
        },3);
    }

    /** Verified additional requests do not replace or block future routine work. */
    public function excludeFromRoutineConflict($query)
    {
        if(!Schema::hasTable('operations_events'))return $query;
        return $query->whereNotExists(fn($sub)=>$sub->selectRaw('1')->from('operations_events as additional_request')
            ->where('additional_request.subject_type','task')->where('additional_request.event_type','calibration.additional_requested')
            ->whereColumn('additional_request.subject_id','tasks.id')
            ->whereRaw("JSON_EXTRACT(additional_request.metadata, '$.display_id') = tasks.display_id"));
    }
}
