<?php

namespace App\Services\Products;

use App\Models\Task;
use App\Models\User;
use App\Services\Operations\TaskSyncPresentation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Creative tasks use the existing CALTASKS contract; ownership is always product + facility + station. */
final class ChromaTasks
{
    private const TYPES = ['cal'=>'Display calibration','con'=>'Display conformance','awl'=>'Luminance calibration','vwl'=>'Luminance conformance','dtp'=>'Display test pattern'];
    private const PATTERNS = ['8bit_Grayramp','GRAYSCALE','RESOLUTION','AVEC','Brightness','BRIGHTNESS_BLACK_LEVEL','Contrast','GamutStripes','FORMAT_OVERSCAN'];

    public function snapshot(User $user, int $stationId): array
    {
        $station = $this->station($user, $stationId);
        $catalog = $this->catalog($stationId);
        $tz = TaskSyncPresentation::timezone($station->timezone);
        $rows = collect();
        if (Schema::hasTable('tasks')) {
            $query = DB::table('tasks as t')->join('displays as d', 'd.id', '=', 't.display_id')
                ->where('d.workstation_id', $stationId)->whereNull('d.deleted_at')->where('d.is_deleted', 0)
                ->whereNull('t.deleted_at')->where('t.deleted', 0)->whereIn('t.type', array_keys(self::TYPES));
            if (Schema::hasTable('native_task_deliveries')) {
                $query->leftJoin('native_task_deliveries as delivery', 'delivery.task_id', '=', 't.id');
                $rows = $query->orderByDesc('t.id')->limit(500)->get(['t.*','delivery.last_sent_at as delivery_sent_at','delivery.observed_at as delivery_observed_at']);
            } else $rows = $query->orderByDesc('t.id')->limit(500)->get(['t.*']);
        }
        $presentation = new TaskSyncPresentation;
        $items = $rows->map(function ($row) use ($tz, $presentation) {
            $row->fac_timezone = $tz;
            $states = $presentation->states($row);
            // Missing activation is unknown, but the client's reported schedule
            // is still useful. Do not hide a valid next run behind that omission.
            if (!$states['activationKnown']) {
                $states['nextRun'] = TaskSyncPresentation::time($row->nextrun, $tz, true);
            }
            if ($row->client_id && $states['delivery']['key'] === 'no_pending') {
                $states['delivery'] = ['key'=>'reported','label'=>'Client reported','tone'=>'info'];
            }
            return ['id'=>(int)$row->id,'displayId'=>(string)$row->display_id,'type'=>$row->type,
                'label'=>self::TYPES[$row->type], 'kind'=>$row->type==='cal'?'calibration':'scheduler',
                'scheduleType'=>(string)$row->schtype,'startDate'=>str_replace('.','-',(string)$row->startdate),
                'startTime'=>substr((string)$row->starttime,0,5),'pattern'=>$row->testpattern,
                'dayOfWeek'=>(int)explode(';',(string)$row->daysofweek)[0], 'dayOfMonth'=>(int)$row->dayofmonth,
                'enabled'=>!(bool)$row->disabled,'version'=>$this->version($row),
            ] + $states;
        })->all();
        $scheduler=DB::table('workstation_preferences')->where('workstation_id',$stationId)->where('name','UseScheduler')->value('value');
        $defaultStart = CarbonImmutable::now($tz)->addMinutes(10);
        return $catalog + ['items'=>$items,'timezone'=>$tz,
            'schedulerEnabled'=>$scheduler===null?null:filter_var($scheduler,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE),
            'defaultDate'=>$defaultStart->format('Y-m-d'),
            'defaultTime'=>$defaultStart->format('H:i')];
    }

    public function create(User $user, int $stationId, array $input): array
    {
        DB::transaction(function () use ($user,$stationId,$input) {
            $station=$this->station($user,$stationId,true);
            $data=$this->validate($station,$input);
            $ids=$data['display_ids'];
            $this->displays($stationId,$ids);
            foreach($ids as $id){
                $task=new Task(['display_id'=>$id,'client_id'=>null,'user_id'=>$user->id,
                    'lastrun'=>0,'status'=>0,'created_at'=>now()]);
                $this->apply($task,$data);
            }
        },3);
        return $this->snapshot($user,$stationId);
    }

    public function change(User $user,int $stationId,int $taskId,array $input): array
    {
        DB::transaction(function () use ($user,$stationId,$taskId,$input) {
            $station=$this->station($user,$stationId,true);
            $task=Task::query()->whereKey($taskId)->where('deleted',0)->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($task,404);
            $this->displays($stationId,[(int)$task->display_id]);
            abort_unless(isset(self::TYPES[$task->type]),404);
            $action=Validator::make($input,['action'=>['required',Rule::in(['edit','toggle','delete'])],
                'version'=>['required','string','size:64']])->validate();
            abort_unless(hash_equals($this->version((object)$task->getAttributes()),$action['version']),409,'This task changed. Refresh tasks before editing it.');
            if(Schema::hasTable('operations_native_schedule_targets')){
                abort_if(DB::table('operations_native_schedule_targets')->where('task_id',$taskId)->whereNotIn('state',['released','removal_unconfirmed'])->exists(),409,'This task is managed by a policy.');
            }
            if($action['action']==='edit'){
                $data=$this->validate($station,array_diff_key($input,array_flip(['action','version'])));
                if($data['display_ids']!==[(int)$task->display_id])throw ValidationException::withMessages(['display_ids'=>'An existing task cannot be moved to another display.']);
                $this->apply($task,$data);
            }else{
                if($action['action']==='delete')$task->deleted=1;
                else{
                    Validator::make($input,['enabled'=>['required','boolean']])->validate();
                    if ($input['enabled'] && (int) $task->schtype === 1) {
                        $start = $task->startdate && $task->starttime
                            ? TaskSyncPresentation::timestamp($task->startdate.' '.$task->starttime, TaskSyncPresentation::timezone($station->timezone))
                            : null;
                        if (!$start || $start <= now()->timestamp) {
                            throw ValidationException::withMessages(['start_date'=>'Edit this one-time task with a future start before enabling it.']);
                        }
                    }
                    $task->disabled=$input['enabled']?0:1;
                    $task->activation_known=1;
                }
                $task->sync=0;$task->updated_at=now();$task->save();
            }
        },3);
        return $this->snapshot($user,$stationId);
    }

    private function apply(Task $task,array $data): void
    {
        $task->type=$data['type'];$task->schtype=$data['schedule_type'];
        $task->testpattern=$data['pattern']??'GRAYSCALE';
        $task->startdate=str_replace('-','.',$data['start_date']);$task->starttime=$data['start_time'];
        $task->daysofweek=(int)$data['schedule_type']===3?(string)$data['day_of_week']:null;
        $task->everynweek=(int)$data['schedule_type']===3?1:null;
        $task->everynday=(int)$data['schedule_type']===2?1:null;
        $task->nthflag=(int)$data['schedule_type']===4?1:0;
        $task->dayofmonth=(int)$data['schedule_type']===4?(int)$data['day_of_month']:null;
        $task->weekofmonth=null;$task->monthes=(int)$data['schedule_type']===4?'1;2;3;4;5;6;7;8;9;10;11;12':null;
        $task->disabled=$data['enabled']?0:1;$task->activation_known=1;$task->deleted=0;$task->sync=0;
        $task->updated_at=now();$task->save();
        if((int)$task->schtype!==0&&!$task->disabled&&(int)$task->nextrun<=now()->timestamp)
            throw ValidationException::withMessages(['start_date'=>'This schedule did not produce a future run. Choose a future start.']);
    }

    private function validate(object $station,array $input): array
    {
        $allowed=['type','display_ids','schedule_type','start_date','start_time','day_of_week','day_of_month','pattern','enabled'];
        if(array_diff(array_keys($input),$allowed))throw ValidationException::withMessages(['task'=>'Unsupported task fields.']);
        $catalog=$this->catalog($station->id);
        $data=Validator::make($input,[
            'type'=>['required',Rule::in(array_keys($catalog['types']))],
            'display_ids'=>['required','array','min:1','max:100'],'display_ids.*'=>['required','integer','min:1','distinct'],
            'schedule_type'=>['required','integer',Rule::in(array_keys($catalog['schedules']))],
            'start_date'=>['required','date_format:Y-m-d'],'start_time'=>['required','date_format:H:i'],
            'day_of_week'=>['nullable','integer','between:1,7','required_if:schedule_type,3'],
            'day_of_month'=>['nullable','integer','between:1,31','required_if:schedule_type,4'],
            'pattern'=>['nullable','string','max:64','required_if:type,dtp'],
            'enabled'=>['required','boolean'],
        ])->validate();
        if($data['type']==='dtp'&&!array_key_exists($data['pattern'],$catalog['patterns']))
            throw ValidationException::withMessages(['pattern'=>'Choose a creative pattern reported by this client.']);
        $data['pattern']=$data['type']==='dtp'?$data['pattern']:'GRAYSCALE';
        $tz=TaskSyncPresentation::timezone($station->timezone);
        $local=$data['start_date'].' '.$data['start_time'];
        try{$start=CarbonImmutable::createFromFormat('!Y-m-d H:i',$local,$tz);}catch(\Throwable){$start=null;}
        if(!$start||$start->format('Y-m-d H:i')!==$local)
            throw ValidationException::withMessages(['start_time'=>'This local time does not exist in the studio timezone.']);
        if((int)$data['schedule_type']!==0&&$start->timestamp<=now()->timestamp+60)
            throw ValidationException::withMessages(['start_date'=>'Choose a start at least one minute in the future.']);
        $data['display_ids']=array_map('intval',$data['display_ids']);
        return $data;
    }

    private function displays(int $stationId,array $ids): void
    {
        abort_unless(DB::table('displays')->where('workstation_id',$stationId)->whereIn('id',$ids)
            ->whereNull('deleted_at')->where('is_deleted',0)->count()===count($ids),404);
    }

    private function station(User $user,int $id,bool $lock=false): object
    {
        $q=DB::table('workstations as w')->join('workgroups as g','g.id','=','w.workgroup_id')
            ->join('facilities as f','f.id','=','g.facility_id')->where('w.id',$id)->where('f.id',$user->facility_id)
            ->whereRaw('LOWER(TRIM(w.app)) = ?', ['perfectchroma'])
            ->whereNull('w.deleted_at')->whereNull('g.deleted_at')->whereNull('f.deleted_at');
        if($lock)$q->lockForUpdate();
        $station=$q->first(['w.id','f.timezone']);abort_unless($station,404);return $station;
    }

    private function catalog(int $id): array
    {
        $rows=DB::table('settings_names')->where('workstation_id',$id)->whereIn('setting_name',['taskName','schedtype','schedtestpattern'])->pluck('setting_value','setting_name');
        $decode=static fn($s)=>is_array($v=json_decode((string)$s,true))?$v:[];
        $types=array_intersect_key(self::TYPES,$decode($rows['taskName']??''));
        $schedules=array_filter($decode($rows['schedtype']??''),fn($label,$key)=>is_scalar($label)&&in_array((string)$key,['0','1','2','3','4','5','6','7'],true),ARRAY_FILTER_USE_BOTH);
        $patterns=array_intersect_key($decode($rows['schedtestpattern']??''),array_flip(self::PATTERNS));
        if(!$patterns)unset($types['dtp']);
        return ['types'=>$types,'schedules'=>$schedules,'patterns'=>$patterns];
    }

    private function version(object $row): string
    {
        // Runtime/receipt updates are not competing edits to the schedule.
        $fields=['id','type','testpattern','schtype','startdate','starttime','dayofmonth','daysofweek','everynday','everynweek','monthes','nthflag','weekofmonth','disabled','deleted','activation_known'];
        $data=[];foreach($fields as $key)$data[$key]=(string)($row->$key??'');
        $data['startdate']=str_replace('.','-',$data['startdate']);
        $data['starttime']=substr($data['starttime'],0,5);
        return hash('sha256',json_encode($data));
    }
}
