<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;

class QualityAssuranceController extends Controller
{
    protected function schedulerUser(Request $request): ?\App\Models\User
    {
        return \App\Models\User::find($request->session()->get('id'));
    }

    protected function schedulerRole(Request $request): ?string
    {
        return $request->session()->get('role');
    }

    protected function canManageScheduler(Request $request): bool
    {
        return in_array($this->schedulerRole($request), ['super', 'admin'], true);
    }

    public function quality_assuarance(Request $request){
        
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role=$request->session()->get('role');

        abort_unless($this->canManageScheduler($request), 403);
        
        $cacheKey = '';
        if ($role!='super') { // load current facility only
            $facilities = array($user->facility);
            //var_dump($facilities); exit();

        } else { // load all facilities
            $facilities = \App\Models\Facility::all();
        }
        
        //calibrate
        if($request->input('displays')!='')
        {
            $displays=$request->input('displays');
            
            //set_timezone();
            $date=date('Y-m-d');
            $time=date('H:i');
            $unixtime=now()->timestamp;
            
            $allowedDisplays = \App\Models\Display::query()
                ->when($role !== 'super', function ($query) use ($user) {
                    return $query->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
                        ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                        ->where('workgroups.facility_id', '=', $user->facility_id)
                        ->select('displays.*');
                })
                ->whereIn('displays.id', (array) $displays)
                ->get();

            abort_if($allowedDisplays->count() !== count((array) $displays), 403);

            foreach($allowedDisplays as $d) {
                $display = $d->id;
                if ($d->preference('exclude')) continue;

                app(\App\Services\Operations\AdditionalCalibration::class)->queue($d,(int)$user_id);
            }
            
            $request->session()->flash('success', "Calibration task created successfully!");
            return redirect()->route('displays.scheduler');
        }
        //shedule task calibrate
        /*if($request->input('displays2')!='')
        {
            $facility=$request->input('facility2');
            $workgroup=$request->input('workgroup2');
            $workstation=$request->input('workstation2');
            $displays=$request->input('displays2');
            
            //set_timezone();
            $date=date('Y-m-d');
            $time=date('H:i');
            $unixtime=now()->timestamp;
            
            foreach($displays as $display) {
                $d = \App\Models\Display::find($display);
                if ($d->preference('exclude')) continue;

                \App\Models\Task::create([
                    'display_id' => $display ,
                    'type' => 'cal',
                    'testpattern' => 'SMPTE',
                    'schtype' => 1,
                    'startdate' => Carbon::now()->timezone($user->facility->timezone)->format('Y.m.d'),
                    'starttime' => Carbon::now()->timezone($user->facility->timezone)->format('H:i'),
                    'status' => 0,
                    'nextrun' => $unixtime,
                    'user_id' => $user_id,
                    'sync' => 0,
                    'deleted' => 0,
                    'created_at'=>NOW()
                ]);
            }
            
            $request->session()->flash('success', "Schedule task created successfully!");
            return redirect()->route('displays.scheduler');
        }*/
        
        return view('scheduler.index', [
            'title'=> 'Scheduler',
            'facilities'=> $facilities,
            'role' => $role,
        ]);
    }
    
    public function fetch_workgroups2(Request $request)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();

        $data=array();
        $data['success']=0;
        
        $data['content']="<option value=''>Please select</option>";
        
        $facility_id=$request->input('id');
        if($facility_id=='') $facility_id=0;
        $user = $this->schedulerUser($request);
        if (!$scope->isSuper()) {
            $facility_id = (int) $user->facility_id;
        }
            
        $row=$scope->workgroups((int) $facility_id)->get();
       
        foreach($row as $r)
        {
            $data['content'].="<option value='".(int) $r->id."'>".e($r->name)."</option>";
        }
       
        $data['success']=1;
        return response()->json($data);
    }
    
     
    public function fetch_workstations2(Request $request)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();

        $data=array();
        $data['success']=0;
        
        $data['content']="<option value=''>Please select</option>";
        
        $workgroup_id=$request->input('id');
        if($workgroup_id=='') $workgroup_id=0;
        $user = $this->schedulerUser($request);

        if (!$scope->isSuper()) {
            $allowed = $scope->workgroups()->where('id', $workgroup_id)
                ->where('facility_id', $user->facility_id)
                ->exists();

            if (!$allowed) {
                return response()->json(['success' => 0, 'message' => 'You do not have access to this workgroup.'], 403);
            }
        }
        
        $row=$scope->workstations(null, (int) $workgroup_id)
            ->whereNull('deleted_at')
            ->get();
        foreach($row as $r){
            $data['content'].="<option value='".(int) $r->id."'>".e($r->name)."</option>";
        }
        
        $data['success']=1;
         return response()->json($data);
    }
    
    public function fetch_displays_checklist2(Request $request)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();

        $data=array();
        $data['success']=0;
        
        $data['content']="<div class='form-check mb-0 py-1 px-4'>
        <input class='form-check-input flex-shrink-0' type='checkbox' id='schedule-display-select-all' name='displays[]'>
        <label class='form-check-label flex-grow-1' for='schedule-display-select-all'>Select All</label>
        </div>";
        
        $workstation_id=$request->input('id');
        if($workstation_id=='') $workstation_id=0;
        $user = $this->schedulerUser($request);

        if (!$scope->isSuper()) {
            $allowed = $scope->workstations()->where('workstations.id', $workstation_id)
                ->exists();

            if (!$allowed) {
                return response()->json(['success' => 0, 'message' => 'You do not have access to this workstation.'], 403);
            }
        }
            
        $row=$scope->displays(null, null, (int) $workstation_id)
            ->whereNull('deleted_at')
            ->get();
       
        foreach($row as $r)
        {
            $label = e($r->manufacturer." ".$r->model." (".$r->serial.")");
            $data['content'].="<div class='form-check mb-0 py-1 px-4'>
        <input class='form-check-input flex-shrink-0' type='checkbox' id='schedule-display-".(int) $r->id."' value='".(int) $r->id."' name='displays[]'>
        <label class='form-check-label flex-grow-1' for='schedule-display-".(int) $r->id."'>".$label."</label>
        </div>";
        }
       
        $data['success']=1;
        return response()->json($data);
    }
}
