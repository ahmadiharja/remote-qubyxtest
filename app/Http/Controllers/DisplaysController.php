<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;
class DisplaysController extends Controller
{
    protected function display_can_manage(?string $role): bool
    {
        return in_array($role, ['super', 'admin'], true);
    }
    protected function unresolved_failed_display_summaries(array $displayIds): array
    {
        $displayIds = collect($displayIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (empty($displayIds)) {
            return [];
        }
        $summaries = [];
        $seenTests = [];
        $historyRows = \App\Models\History::query()
            ->whereIn('display_id', $displayIds)
            ->whereNull('deleted_at')
            ->select(['id', 'display_id', 'name', 'regulation', 'result', 'time', 'header', 'disabled'])
            ->orderBy('display_id')
            ->orderByDesc('time')
            ->orderByDesc('id')
            ->get();
        $zones = \Illuminate\Support\Facades\DB::table('displays')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->whereIn('displays.id', $displayIds)->pluck('facilities.timezone', 'displays.id');
        $historyRows = $historyRows->filter(fn ($row) => !$row->disabled && in_array((int) $row->result, [2, 3], true))
            ->sortByDesc(fn ($row) => sprintf('%020d-%020d', \App\Support\ViewerClock::historyTimestamp($row, $zones->get($row->display_id) ?: 'UTC'), $row->id));
        foreach ($historyRows as $history) {
            $displayId = (int) $history->display_id;
            $testKey = trim((string) ($history->regulation ?? '')) ?: trim((string) ($history->name ?? '')) ?: ('history:' . (int) $history->id);
            $compoundKey = $displayId . '|' . mb_strtolower($testKey);
            if (isset($seenTests[$compoundKey])) {
                continue;
            }
            $seenTests[$compoundKey] = true;
            if ((int) $history->result !== 3) {
                continue;
            }
            if (!isset($summaries[$displayId])) {
                $summaries[$displayId] = [
                    'latest_failed_history_name' => trim((string) ($history->name ?? '')) ?: $testKey,
                    'latest_failed_history_time' => \App\Support\ViewerClock::historyTimestamp($history, $zones->get($displayId) ?: 'UTC'),
                    'unresolved_tests_count' => 0,
                ];
            }
            $summaries[$displayId]['unresolved_tests_count']++;
            if (\App\Support\ViewerClock::historyTimestamp($history, $zones->get($displayId) ?: 'UTC') > (int) $summaries[$displayId]['latest_failed_history_time']) {
                $summaries[$displayId]['latest_failed_history_name'] = trim((string) ($history->name ?? '')) ?: $testKey;
                $summaries[$displayId]['latest_failed_history_time'] = \App\Support\ViewerClock::historyTimestamp($history, $zones->get($displayId) ?: 'UTC');
            }
        }
        return $summaries;
    }
    protected function resolveAuthorizedDisplay(Request $request, $displayId, bool $mustManage = false): \App\Models\Display
    {
        $displayId = (int) str_replace('di-', '', (string) $displayId);
        $user = \App\Models\User::find($request->session()->get('id'));
        $userRole = $user?->role;
        $display = \App\Models\Display::with(['preferences', 'workstation.workgroup.facility'])
            ->whereNull('displays.deleted_at')
            ->whereHas('workstation', fn ($query) => $query->whereNull('workstations.deleted_at')
                ->whereHas('workgroup', fn ($group) => $group->whereNull('workgroups.deleted_at')))
            ->findOrFail($displayId);
        $facility = optional(optional($display->workstation)->workgroup)->facility;
        if ($userRole !== 'super' && (!$user || !$facility || (int) $facility->id !== (int) $user->facility_id)) {
            abort(404);
        }
        if ($mustManage && !$this->display_can_manage($userRole)) {
            abort(403);
        }
        return $display;
    }
    protected function createImmediateCalibrationTask(\App\Models\Display $display, int $userId): \App\Models\Task
    {
        return app(\App\Services\Operations\AdditionalCalibration::class)->queue($display,$userId);
    }
    public function displays(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role = $request->session()->get('role');
        $facilities = \App\Models\Facility::query()
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->where('id', $user->facility_id);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
        $workgroupsByFacility = \App\Models\Workgroup::query()->whereNull('workgroups.deleted_at')
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->where('facility_id', $user->facility_id);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'facility_id'])
            ->groupBy('facility_id')
            ->map(function ($items) {
                return $items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                ])->values();
            });
        $workstationsByWorkgroup = \App\Models\Workstation::query()->whereNull('workstations.deleted_at')
            ->whereHas('workgroup', fn ($q) => $q->whereNull('workgroups.deleted_at'))
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->whereHas('workgroup', function ($groupQuery) use ($user) {
                    $groupQuery->where('facility_id', $user->facility_id);
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'workgroup_id'])
            ->groupBy('workgroup_id')
            ->map(function ($items) {
                return $items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                ])->values();
            });
        return view('displays.displays', [
            'title'=>'Displays',
            'filters' => [
                'canChooseFacility' => $role === 'super',
                'facilities' => $facilities->map(fn ($facility) => [
                    'id' => $facility->id,
                    'name' => $facility->name,
                ])->values(),
                'workgroupsByFacility' => $workgroupsByFacility,
                'workstationsByWorkgroup' => $workstationsByWorkgroup,
                'selectedFacilityId' => $role === 'super'
                    ? (string) $request->get('facility_id', '')
                    : (string) $user->facility_id,
                'selectedWorkgroupId' => (string) $request->get('workgroup_id', ''),
                'selectedWorkstationId' => (string) $request->get('workstation_id', ''),
            ],
        ]);
    }
    public function fetch_workgroups(Request $request)
    {
        $data=array();
        $data['success']=0;
        $user = \App\Models\User::find($request->session()->get('id'));
        $role = $request->session()->get('role');
        $data['content']="<option value=''>Select facility first</option>";
        $facility_id=$request->input('id');
        if($facility_id=='') $facility_id=0;
        if ($role !== 'super') {
            $facility_id = (int) optional($user)->facility_id;
        }
        $row=\App\Models\Workgroup::whereNull('deleted_at')->where('facility_id', $facility_id)->get();
        if(count($row)!=0) $data['content']="<option value=''>Please select</option>";
        foreach($row as $r)
        {
            $data['content'].="<option value='".(int) $r->id."'>".e($r->name)."</option>";
        }
        $data['success']=1;
        return response()->json($data);
    }
    public function fetch_workstations(Request $request)
    {
        $data=array();
        $data['success']=0;
        $user = \App\Models\User::find($request->session()->get('id'));
        $role = $request->session()->get('role');
        $data['content']="<option value=''>Please select</option>";
        $workgroup_id=$request->input('id');
        if($workgroup_id=='') $workgroup_id=0;
        if ($role !== 'super') {
            $allowed = \App\Models\Workgroup::whereNull('deleted_at')->where('id', $workgroup_id)
                ->where('facility_id', optional($user)->facility_id)
                ->exists();
            if (!$allowed) {
                return response()->json(['success' => 0, 'content' => "<option value=''>Please select</option>"], 403);
            }
        }
        $row=\App\Models\Workstation::where('workgroup_id', $workgroup_id)
            ->whereNull('deleted_at')
            ->get();
        foreach($row as $r){
            $data['content'].="<option value='".(int) $r->id."'>".e($r->name)."</option>";
        }
        $data['success']=1;
         return response()->json($data);
    }
    public function fetch_displays(Request $request)
    {
        $data=array();
        $data['success']=0;
        $user = \App\Models\User::find($request->session()->get('id'));
        $role = $request->session()->get('role');
        $data['content']="<option value=''>Please select</option>";
        $workstation_id=$request->input('id');
        if($workstation_id=='') $workstation_id=0;
        if ($role !== 'super') {
            $allowed = \App\Models\Workstation::where('workstations.id', $workstation_id)
                ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                ->where('workgroups.facility_id', optional($user)->facility_id)
                ->whereNull('workstations.deleted_at')
                ->exists();
            if (!$allowed) {
                return response()->json(['success' => 0, 'content' => "<option value=''>Please select</option>"], 403);
            }
        }
        $row=\App\Models\Display::where('workstation_id', $workstation_id)
            ->whereNull('deleted_at')
            ->get();
        foreach($row as $r)
        {
            $label = e($r->manufacturer." ".$r->model." (".$r->serial.")");
            $data['content'].="<option value='".(int) $r->id."'>".$label."</option>";
        }
        $data['success']=1;
        return response()->json($data);
    }
    public function delete_display(Request $request)
    {
        $data=array();
        $data['msg']='';
        $data['success']=0;
        $user_id=$request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        $userRole = $request->session()->get('role');
        if (!$this->display_can_manage($userRole)) {
            return response()->json(['success' => 0, 'msg' => 'You are not allowed to delete this display.'], 403);
        }
        $delete_id=$request->input('id');
        $display = \App\Models\Display::with('workstation.workgroup.facility')->find($delete_id);
        if (!$display) {
            return response()->json(['success' => 0, 'msg' => 'Display not found.'], 404);
        }
        $facility = optional(optional($display->workstation)->workgroup)->facility;
        if ($userRole !== 'super' && (!$user || !$facility || (int) $facility->id !== (int) $user->facility_id)) {
            return response()->json(['success' => 0, 'msg' => 'Display not found.'], 404);
        }
        app(\App\Services\EntityArchiveService::class)->archiveDisplay((int) $display->id);
        $data['success']=1;
        $data['msg']='Display deleted successfully!';
        return response()->json($data);
    }
    public function display_calibration(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $userRole=$request->session()->get('role');
        abort_unless($this->display_can_manage($userRole), 403);
        //$workgroups_ids=\App\Models\Workgroup::where('user_id', $user_id)->pluck('id');
        //$facility_ids=\App\Models\Workgroup::whereIn('id', $workgroups_ids)->pluck('facility_id');
        //$facilities=\App\Models\Facility::whereIn('id', $facility_ids)->pluck('name','id');
        $cacheKey = '';
        if ($userRole!='super') { // load current facility only
            $facilities = array($user->facility);
            //var_dump($facilities); exit();
        } else { // load all facilities
            $facilities = \App\Models\Facility::all();
        }
        $calibrationScope = \App\Models\Task::query()
            ->join('displays', 'tasks.display_id', '=', 'displays.id')
            ->join('workstations', 'displays.workstation_id', '=', 'workstations.id')
            ->join('workgroups', 'workstations.workgroup_id', '=', 'workgroups.id')
            ->where('tasks.type', 'cal')
            ->where('tasks.deleted', 0)
            ->where('tasks.disabled', 0)->where('tasks.activation_known', 1)
            ->where('tasks.nextrun', '>', 0)
            ->when($userRole !== 'super', function ($query) use ($user) {
                return $query->where('workgroups.facility_id', $user->facility_id);
            });
        $nowTs = now()->timestamp;
        $calibrationStats = [
            'activeJobs' => (clone $calibrationScope)->count(),
            'dueSoon' => (clone $calibrationScope)->whereBetween('tasks.nextrun', [$nowTs, $nowTs + (7 * 24 * 60 * 60)])->count(),
            'createdRecently' => (clone $calibrationScope)->whereNotNull('tasks.created_at')->where('tasks.created_at', '>=', now()->subDays(7))->count(),
            'scopeLabel' => $userRole === 'super' ? 'All facilities' : optional($user->facility)->name,
        ];
        if ($request->filled('calibrate')) {
            $access=\App\Services\Operations\ScopeAccess::fromRequest($request);$access->authorizeWrite();
            $data=$request->validate(['displays'=>['required','array','min:1','max:100'],'displays.*'=>['required','integer','min:1','distinct']]);
            $selected=$access->displays()->with('workstation.workgroup.facility')->whereIn('displays.id',$data['displays'])
                ->orderBy('workstation_id')->orderBy('id')->get();
            abort_unless($selected->count()===count($data['displays']),403,'One or more selected displays are outside your allowed scope.');
            $tasks=DB::transaction(function()use($selected,$user_id){
                return $selected->map(fn($display)=>$this->createImmediateCalibrationTask($display,(int)$user_id));
            },3);
            $created=$tasks->filter(fn($task)=>$task->wasRecentlyCreated)->count();
            $message=$created ? $created.' additional calibration request(s) queued. The PC client will execute them after sync.'
                : 'Calibration is already queued. The existing request was retained.';
            if($request->expectsJson() || $request->ajax())return response()->json(['success'=>1,'message'=>$message,
                'created'=>$created,'reused'=>$tasks->count()-$created,'task_ids'=>$tasks->pluck('id')->all(),
                'schedulerUrl'=>route('displays.scheduler')]);
            return redirect()->route('displays.calibration')->with('success',$message);
        }
        if ($request->filled('tasktype')) {
            return redirect()->route('displays.scheduler')->with('success','Manage schedules in Scheduler.');
        }
        return view('display_callibration.display_calibration', [
            'title'=>'Calibrate Display',
            'user'=>$user,
            'facilities'=>$facilities,
            'calibrationStats' => $calibrationStats,
        ]);
    }
    private function excludedFromTesting(\App\Models\Display $display): bool
    {
        return $display->preferences->contains(fn ($preference) =>
            $preference->name === 'exclude' && filter_var($preference->value, FILTER_VALIDATE_BOOLEAN));
    }

    public function quick_calibrate_display(Request $request, $id)
    {
        $display = $this->resolveAuthorizedDisplay($request, $id, true);
        if ($this->excludedFromTesting($display)) {
            return response()->json(['message' => 'This display is excluded from calibration tasks.'], 422);
        }
        $task = $this->createImmediateCalibrationTask($display, (int) $request->session()->get('id'));
        $timezone = optional(optional(optional($display->workstation)->workgroup)->facility)->timezone
            ?: config('app.timezone', 'UTC');
        return response()->json([
            'message' => 'Calibration task created successfully.',
            'taskId' => $task->id,
            'dueAt' => Carbon::createFromTimestampUTC((int) $task->nextrun)->setTimezone($timezone)->format('d M Y H:i'),
        ]);
    }
    public function fetch_displays_checklist(Request $request)
    {
        $data=array();
        $data['success']=0;
        $user = \App\Models\User::find($request->session()->get('id'));
        $role = $request->session()->get('role');
        $data['content']="<div class='form-check mb-0 py-1 px-4'>
        <input class='form-check-input flex-shrink-0' type='checkbox' id='formCheck-7' name='displays[]'>
        <label class='form-check-label flex-grow-1' for='formCheck-7'>Select All</label>
        </div>";
        $data['content']='';
        $workstation_id=$request->input('id');
        if($workstation_id=='') $workstation_id=0;
        if ($role !== 'super') {
            $allowed = \App\Models\Workstation::where('workstations.id', $workstation_id)
                ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                ->where('workgroups.facility_id', optional($user)->facility_id)
                ->whereNull('workstations.deleted_at')
                ->exists();
            if (!$allowed) {
                return response()->json(['success' => 0, 'content' => ''], 403);
            }
        }
        $row=\App\Models\Display::where('workstation_id', $workstation_id)
            ->whereNull('deleted_at')
            ->get();
        foreach($row as $r)
        {
            $label = e($r->manufacturer." ".$r->model." (".$r->serial.")");
            $data['content'].="<div class='form-check mb-0 py-1 px-4'>
        <input class='form-check-input flex-shrink-0 displays-check' type='checkbox' id='display-".(int) $r->id."' value='".(int) $r->id."' name='displays[]'>
        <label class='form-check-label flex-grow-1' for='display-".(int) $r->id."'>".$label."</label>
        </div>";
        }
        //if(count($row)==0) $data['content']='';
        $data['success']=1;
        return response()->json($data);
    }
    public function display_settings(Request $request, $display_id)
    {
        $user = \App\Models\User::find($request->session()->get('id'));
        $userRole=$request->session()->get('role');
        $display = $this->resolveAuthorizedDisplay($request, $display_id, true);
        $workstation_app=$request->input('workstation_app');
        $leaf = 'di';
        if (strtoupper($workstation_app)=='ALL') $workstation_app = '';
        //$workgroup_ids=\App\Models\Workgroup::where('user_id', $user_id)->pluck('id');
        //$facilities_ids=\App\Models\Workgroup::whereIn('id', $workgroup_ids)->pluck('facility_id');
        //$facilities=\App\Models\Facility::whereIn('id', $facilities_ids)->select('id', 'name')->get();
        /*$settings=\App\Models\SettingName::pluck('setting_value', 'setting_name')->toArray();
        $display_tech=json_decode($settings['DisplayTechnology'], 1);
        foreach($display_tech as $value)
        {
            echo $value;
            echo '<br>';
        }
        exit();*/
        $workstation_id = $display->workstation_id;
        $workgroup_id = optional($display->workstation)->workgroup_id;
        $facility_id = optional(optional($display->workstation)->workgroup)->facility_id;
        //$workgroups=\App\Models\Workgroup::where('facility_id', $facility_id)->get();
        //$workstations=\App\Models\Workstation::where('workgroup_id', $workgroup_id)->get();
        /*if ($userRole!='super') {
            // load user facility only
            $facilities_main = array($user->facility);
        } else {
            // load all facilities
            $facilities_main = \App\Models\Facility::all();
        }*/
        $query = \App\Models\Facility::query();
        if ($userRole !== 'super') {
            $query->where('id', $user->facility_id);
        }
        $facilities = $query
            ->with([
                'workgroups.workstations.displays' => function ($q) use ($workstation_app, $leaf) {
                if ($workstation_app) {
                    $q->whereHas('workstation', function ($ws) use ($workstation_app) {
                        $ws->where('app', 'LIKE', "{$workstation_app}%");
                    });
                }
                if ($leaf === 'di') {
                    $q->whereHas('preferences', function ($p) {
                        $p->where('name', 'exclude')
                        ->where('value', '0');
                    });
                }
            }
            ])
        ->get();
        $workgroups   = $facilities->pluck('workgroups')->flatten();
        $workstations = $workgroups->pluck('workstations')->flatten();
        $displays     = $workstations->pluck('displays')->flatten();
        //echo count($displays); exit();
        /*$facilities = array(); $workgroups=array(); $workstations=array(); $displays=array();
        foreach ($facilities_main as $f)
        {
            $facilities[]=$f;
            // Load workgroups
            foreach ($f->workgroups as $wg)
            {
                $workgroups[] = $wg;
                // Load workstations
                //$workstations = $wg->workstations()->where('app', 'LIKE', "{$workstation_app}%")->get();
                $workstations2 = $wg->workstations()->get();
                foreach ($workstations2 as $ws) {
                    $workstations[] = $ws;
                    // Load displays
                    if ($leaf == 'di') {
                        foreach ($ws->displays as $d) {
                            //$exclude = $d->preference('exclude');
                            $displays[]=$d;
                        }
                    }
                }
            }
        }
        echo count($facilities); exit();*/
        return view('displays.display_settings', ['title'=>'Display Settings', 'workgroups'=>$workgroups, 'workstations'=>$workstations, 'facilities'=>$facilities, 'display_id'=>$display_id, 'facility_id'=>$facility_id, 'workgroup_id'=>$workgroup_id, 'workstation_id'=>$workstation_id]);
    }
    public function load_display_settings(Request $request, $id)
    {
        $displayId = str_replace('di-', '', (string) $request->input('id', $id));
        $d = $this->resolveAuthorizedDisplay($request, $displayId, true);
        $displays = $d->preferences;
        $w = $d->workstation;
        $data = [];
        $options = [];
        // get all display by display_id
        foreach($displays as $dis){
            $data[$dis->name] = $dis->value;
        }
        // add information into Financial Status
        $data['purchase_date'] = $d->purchase_date;
        $data['initial_value'] = $d->initial_value;
        $data['expected_value'] = $d->expected_value;
        $data['annual_straight_line'] = $d->annual_straight_line;
        $data['monthly_straight_line'] = $d->monthly_straight_line;
        $data['current_value'] = $d->current_value;
        $data['expected_replacement_date'] = $d->expected_replacement_date;
        $data['treeText'] = $d->treeText;
        // $data['IgnoreDisplay'] = $d->active;
        $setting = $w->settings_names()->whereIn('setting_name', ['TypeOfDisplay','DisplayTechnology','ScreenSize','BacklightStabilization'])->get();
        if ($setting) {
             foreach($setting as $s)
                $options[$s->setting_name] = $s->setting_value;
        }
        // get lut_names
        $lut_names = $d->preference('lut_names');
        if ($lut_names != 'N/A') {
            $a = explode('||', $lut_names);
        } else {
            $a = array();
        }
        $options['lut_names'] = json_encode($a);
        // 2019-01-13 convert InstalationDate to yyyy-mm-dd
        $data['InstalationDate'] = str_replace('.', '-', (string) ($data['InstalationDate'] ?? ''));
        //  dd($data);
        return [
            'data' => $data,
            'options' => $options,
            'communicationMode' => $this->displayCommunicationMode($d, $data['CommunicationType'] ?? null),
        ];
    }
    public function save_display_settings(Request $request, $id)
    {
        $input = $request->except(['_token','ajax','id']);
        $display = $this->resolveAuthorizedDisplay($request, $id, true);
        $request->validate(['CommunicationType' => 'nullable|string|max:50']);
        return DB::transaction(function () use ($display, $input, $request) {
            $id = $display->id;
            if (!$request->hasFile('firmware_package') || $request->has('exclude')) {
                $input['exclude'] = $request->boolean('exclude') ? 1 : 0;
            }
            if (!$request->hasFile('firmware_package') || $request->hasAny(\App\Models\DisplayPreference::CALIBRATION_HARDWARE_NAMES)) {
                DB::table('workstations')->where('id', $display->workstation_id)->lockForUpdate()->firstOrFail();
                $this->saveDisplayCalibrationHardware($display, $input['CommunicationType'] ?? null, $request->boolean('InternalSensor'));
            }
            unset($input['CommunicationType'], $input['InternalSensor']);
            foreach ($input as $key => $data) {
                $preference = \App\Models\DisplayPreference::firstOrNew([
                    'display_id' => $id,
                    'name' => $key,
                ]);
                if (!$preference->exists || $preference->value != $data) {
                    $preference->sync = $preference->exists || $key === 'exclude' ? 0 : 1;
                    $preference->value = $data;
                    $preference->save();
                }
            }

            return $preference;
        });
    }
    public function save_display_fn(Request $request, $id)
    {
        // $this->validate($request,[
        //     'initial_value'=> 'numeric|nullable',
        //     'expected_value' => 'numeric|nullable',
        //     'annual_straight_line' => 'numeric|nullable',
        //     'monthly_straight_line' => 'numeric|nullable',
        //     'current_value ' => 'numeric|nullable',
        //     'purchase_date' =>'date',
        //     'expected_replacement_date' =>'date'
        // ]);
        $di = $this->resolveAuthorizedDisplay($request, $id, true);
        if($di){
            return \Illuminate\Support\Facades\DB::transaction(function () use ($di, $request) {
            app(\App\Services\AssetCurrency::class)->recordFinancialSave($di, $request);
            $di->purchase_date = $request->input('purchase_date');
            $di->initial_value = $request->input('initial_value');
            $di->expected_value = $request->input('expected_value');
            $di->annual_straight_line = $request->input('annual_straight_line');
            $di->monthly_straight_line = $request->input('monthly_straight_line');
            $di->current_value = $request->input('current_value');
            $di->expected_replacement_date = $request->input('expected_replacement_date');
            $di->save();
            return json_encode($di);
            });
        }
        //$facility = auth()->user()->facility;
        //activity()->by($facility)->performedOn($di)->withProperties(['key'=>'edited', 'user_id' => auth()->user()->id])->log('Financial Status updated by : '. auth()->user()->name);
        return json_encode($di);
    }
    public function save_display_modal(Request $request, $id)
    {
        $userId = $request->session()->get('id');
        $user = \App\Models\User::find($userId);
        $userRole = $request->session()->get('role');
        $display = \App\Models\Display::with('workstation.workgroup.facility')->findOrFail($id);
        $facility = optional(optional($display->workstation)->workgroup)->facility;
        if ($userRole !== 'super' && (!$user || !$facility || (int) $facility->id !== (int) $user->facility_id)) {
            abort(404);
        }
        if (!$this->display_can_manage($userRole)) {
            return response()->json(['message' => 'You are not allowed to edit this display.'], 403);
        }
        abort_if($display->deleted_at || $display->workstation?->deleted_at || $display->workstation?->workgroup?->deleted_at, 404);
        // Optional for compatibility: older callers never change luminance alerts.
        $request->validate(['luminance_alert' => ['sometimes', 'array'], 'save_luminance_only' => ['sometimes', 'boolean']]);
        $luminanceSettings = $request->has('luminance_alert')
            ? app(\App\Services\DisplayLuminanceSettings::class)->validated($request->input('luminance_alert'))
            : null;
        if ($request->boolean('save_luminance_only')) {
            $request->validate(['luminance_alert' => ['required', 'array']]);
            app(\App\Services\DisplayLuminanceSettings::class)->save($display, $luminanceSettings);
            return response()->json(['success' => true, 'message' => 'Display settings updated successfully.']);
        }
        if ($request->hasFile('firmware_package')) {
            abort_unless($user && $user->hasRole('super'), 403);
            $request->validate(['Model' => 'required|string|max:255']);
        }
        $request->merge([
            'exclude' => $request->boolean('exclude') ? '1' : '0',
            'InternalSensor' => $request->boolean('InternalSensor') ? '1' : '0',
        ]);
        foreach (['initial_value', 'expected_value', 'annual_straight_line', 'monthly_straight_line', 'current_value'] as $moneyField) {
            if (!$request->has($moneyField)) {
                continue;
            }
            $moneyValue = $request->input($moneyField);
            if ($moneyValue === null || $moneyValue === '') {
                $request->merge([$moneyField => null]);
                continue;
            }
            $normalizedMoneyValue = str_replace(',', '', (string) $moneyValue);
            if (!is_numeric($normalizedMoneyValue) || abs((float) $normalizedMoneyValue) > 999999.99) {
                $request->merge([$moneyField => $display->{$moneyField}]);
                continue;
            }
            $request->merge([$moneyField => $normalizedMoneyValue]);
        }
        $request->validate([
            'exclude' => 'nullable|boolean',
            'firmware_package' => 'nullable|file|max:65536|extensions:bin,hex,fw,zip,pkg,rom,img',
            'CommunicationType' => 'nullable|string|max:50',
            'InternalSensor' => 'nullable|boolean',
            'CurrentLUTIndex' => 'nullable|string|max:255',
            'BacklightStabilization' => 'nullable|string|max:255',
            'InstalationDate' => 'nullable|date',
            'Manufacturer' => 'nullable|string|max:255',
            'Model' => 'nullable|string|max:255',
            'SerialNumber' => 'nullable|string|max:255',
            'InventoryNumber' => 'nullable|string|max:255',
            'TypeOfDisplay' => 'nullable|string|max:255',
            'DisplayTechnology' => 'nullable|string|max:255',
            'ScreenSize' => 'nullable|string|max:255',
            'ResolutionHorizontal' => 'nullable|string|max:255',
            'ResolutionVertical' => 'nullable|string|max:255',
            'purchase_date' => 'nullable|date',
            'initial_value' => 'nullable|numeric',
            'expected_value' => 'nullable|numeric',
            'annual_straight_line' => 'nullable|numeric',
            'monthly_straight_line' => 'nullable|numeric',
            'current_value' => 'nullable|numeric',
            'expected_replacement_date' => 'nullable|date',
        ]);
        if ($request->hasFile('firmware_package')) {
            \App\Support\FirmwareStorage::validate($request->file('firmware_package'));
        }
        $preferences = [
            'exclude' => $request->boolean('exclude') ? 1 : 0,
            'CurrentLUTIndex' => $request->input('CurrentLUTIndex', ''),
            'BacklightStabilization' => $request->input('BacklightStabilization', ''),
            'InstalationDate' => $request->input('InstalationDate', ''),
            'Manufacturer' => $request->input('Manufacturer', ''),
            'Model' => $request->input('Model', ''),
            'SerialNumber' => $request->input('SerialNumber', ''),
            'InventoryNumber' => $request->input('InventoryNumber', ''),
            'Inventarnummer' => $request->input('InventoryNumber', ''),
            'TypeOfDisplay' => $request->input('TypeOfDisplay', ''),
            'DisplayTechnology' => $request->input('DisplayTechnology', ''),
            'ScreenSize' => $request->input('ScreenSize', ''),
            'ResolutionHorizontal' => $request->input('ResolutionHorizontal', ''),
            'ResolutionVertical' => $request->input('ResolutionVertical', ''),
        ];
        DB::transaction(function () use ($display, $request, $preferences, $luminanceSettings) {
            DB::table('workstations')->where('id', $display->workstation_id)->lockForUpdate()->firstOrFail();
            $this->saveDisplayCalibrationHardware($display, $request->input('CommunicationType'), $request->boolean('InternalSensor'));
            if ($luminanceSettings !== null) {
                app(\App\Services\DisplayLuminanceSettings::class)->save($display, $luminanceSettings);
            }
            foreach ($preferences as $key => $value) {
                $preference = \App\Models\DisplayPreference::firstOrNew([
                    'display_id' => $display->id,
                    'name' => $key,
                ]);
                if (!$preference->exists || (string) $preference->value !== (string) $value) {
                    $preference->value = $value;
                    $preference->sync = 0;
                    $preference->save();
                }
            }
            app(\App\Services\AssetCurrency::class)->recordFinancialSave($display, $request);
            $display->purchase_date = $request->input('purchase_date');
            $display->initial_value = $request->input('initial_value');
            $display->expected_value = $request->input('expected_value');
            $display->annual_straight_line = $request->input('annual_straight_line');
            $display->monthly_straight_line = $request->input('monthly_straight_line');
            $display->current_value = $request->input('current_value');
            $display->expected_replacement_date = $request->input('expected_replacement_date');
            $display->save();
        });
        if ($request->hasFile('firmware_package') && $request->file('firmware_package')->isValid()) {
            $file = $request->file('firmware_package');
            $modelName = $request->input('Model', '') ?: ($display->model ?? '');
            $modelSlug = \Illuminate\Support\Str::slug($modelName);
            if ($modelSlug) {
                $fileName = \App\Support\FirmwareStorage::store($file, $modelSlug);
                $firmwarePath = "firmware/{$modelSlug}/{$fileName}";
                $originalName = $file->getClientOriginalName();
                $sameModelDisplayIds = \App\Models\DisplayPreference::where('name', 'Model')
                    ->where('value', $modelName)
                    ->pluck('display_id');
                foreach ($sameModelDisplayIds as $dId) {
                    foreach (['firmware_path' => $firmwarePath, 'firmware_name' => $originalName] as $key => $value) {
                        $pref = \App\Models\DisplayPreference::firstOrNew(['display_id' => $dId, 'name' => $key]);
                        if (!$pref->exists || $pref->value !== $value) {
                            $pref->value = $value;
                            $pref->sync = 0;
                            $pref->save();
                        }
                    }
                }
            }
        }
        return response()->json([
            'success' => true,
            'message' => 'Display settings updated successfully.',
        ]);
    }
    public function download_firmware(Request $request, string $model, string $filename)
    {
        return app(FirmwareController::class)->download($request, $model, $filename);
    }
    private function displayCommunicationMode(\App\Models\Display $display, ?string $current): array
    {
        $catalog = json_decode((string) \App\Models\SettingName::where('workstation_id', $display->workstation_id)
            ->where('setting_name', 'CommunicationType')->value('setting_value'), true);
        $labels = [];
        foreach (is_array($catalog) ? $catalog : [] as $code => $label) {
            if (ctype_digit((string) $code) && is_string($label) && trim($label) !== '') {
                $labels[$code] = $label;
            }
        }

        $commode = trim((string) $display->commode);
        $graphicboard = null;
        if ($commode === '') {
            $graphics = array_filter($labels, fn ($label) =>
                preg_match('/^(?:graphics?\s*(?:card|board)(?:\s+LUTs?(?:\s+only)?)?|GPU)$/i', trim($label)));
            if (count($graphics) === 1) {
                $graphicboard = (string) array_key_first($graphics);
            }
        } else {
            // DISPLAY.commode is a bitmask. Bit 16 indicates pending detection.
            $mask = ctype_digit($commode) ? (int) $commode : 0;
            $supported = [];
            foreach ([1 => [2, 'Graphic Card'], 2 => [1, 'DDC/CI'], 4 => [0, 'Serial'], 8 => [3, 'USB']] as $bit => [$code, $label]) {
                if (($mask & $bit) !== 0) {
                    $supported[$code] = $labels[$code] ?? __($label);
                }
            }
            $labels = $supported;
            $graphicboard = isset($labels[2]) ? '2' : null;
        }

        $hardware = [];
        foreach ($labels as $code => $label) {
            if ((string) $code !== $graphicboard) {
                $hardware[] = ['value' => (string) $code, 'label' => $label];
            }
        }
        $reported = $current !== null && array_key_exists($current, $labels);

        return [
            'graphicboard' => $graphicboard,
            'checked' => $graphicboard !== null && $current === $graphicboard,
            'reported' => $reported,
            'selected' => $reported ? $current : null,
            'hardware' => $hardware,
        ];
    }

    private function saveDisplayCalibrationHardware(\App\Models\Display $display, ?string $requestedMode, bool $internalSensor): void
    {
        // Both callers hold the workstation lock shared with DISPLAY and DISPLAYPREFS.
        $current = \App\Models\Display::whereKey($display->id)
            ->where('workstation_id', $display->workstation_id)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->firstOrFail();
        $preferences = $current->preferences()
            ->whereIn('name', \App\Models\DisplayPreference::CALIBRATION_HARDWARE_NAMES)
            ->orderBy('id')->lockForUpdate()->get()->unique('name')->keyBy('name');
        $storedMode = $preferences->get('CommunicationType')?->value;
        $storedSensor = filter_var($preferences->get('InternalSensor')?->value, FILTER_VALIDATE_BOOLEAN);
        if ($requestedMode === null && $internalSensor === $storedSensor) {
            return;
        }

        $selectedMode = $requestedMode ?? $storedMode;
        $mode = $this->displayCommunicationMode($current, $selectedMode);
        if (!$mode['reported']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'CommunicationType' => __('Select a communication mode reported by the desktop client.'),
            ]);
        }
        if ($mode['checked']) {
            if ($requestedMode === null && $internalSensor) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'CommunicationType' => __('Select a hardware communication mode to use the internal sensor.'),
                ]);
            }
            $internalSensor = false;
        }
        if ($selectedMode === $storedMode && $internalSensor === $storedSensor) {
            return;
        }

        // Queue even the unchanged companion preference for the same response.
        $now = now();
        foreach (['CommunicationType' => $selectedMode, 'InternalSensor' => $internalSensor ? 'true' : 'false'] as $name => $value) {
            $preference = $preferences->get($name) ?? $current->preferences()->make(['name' => $name]);
            $preference->value = $value;
            $preference->sync = 0;
            $preference->updated_at = $now;
            $preference->save();
        }
    }

    protected function display_setting_options(int $workstationId, ?string $lutNamesValue = null, array $selectedValues = []): array
    {
        $settingOptions = \App\Models\SettingName::where('workstation_id', $workstationId)
            ->whereIn('setting_name', ['TypeOfDisplay', 'DisplayTechnology', 'ScreenSize', 'BacklightStabilization'])
            ->pluck('setting_value', 'setting_name')
            ->toArray();
        $decodeOptions = function ($value) {
            $decoded = json_decode($value ?? '[]', true);
            if (!is_array($decoded)) {
                return [];
            }
            return collect($decoded)
                ->map(function ($item, $key) {
                    if ($item === null || $item === '') {
                        return null;
                    }
                    $value = is_string($key) || is_int($key)
                        ? (string) $key
                        : (string) $item;
                    return [
                        'value' => $value,
                        'label' => (string) $item,
                    ];
                })
                ->filter()
                ->unique('value')
                ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();
        };
        $options = [
            'TypeOfDisplay' => $decodeOptions($settingOptions['TypeOfDisplay'] ?? null),
            'DisplayTechnology' => $decodeOptions($settingOptions['DisplayTechnology'] ?? null),
            'ScreenSize' => $decodeOptions($settingOptions['ScreenSize'] ?? null),
            'BacklightStabilization' => $decodeOptions($settingOptions['BacklightStabilization'] ?? null),
            'lut_names' => trim((string) $lutNamesValue) === '' || strtoupper(trim((string) $lutNamesValue)) === 'N/A'
                ? [['value' => 'N/A', 'label' => 'N/A']]
                : collect(explode('||', (string) $lutNamesValue))
                    ->filter(fn ($item) => $item !== null && trim((string) $item) !== '')
                    ->map(fn ($item) => ['value' => (string) $item, 'label' => (string) $item])
                    ->unique('value')
                    ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values()
                    ->all(),
        ];
        foreach ($selectedValues as $key => $value) {
            $normalized = trim((string) $value);
            if ($normalized === '' || !array_key_exists($key, $options)) {
                continue;
            }
            if (!collect($options[$key])->contains(fn ($item) => (string) ($item['value'] ?? '') === $normalized)) {
                $options[$key][] = ['value' => $normalized, 'label' => $normalized];
                $options[$key] = collect($options[$key])
                    ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values()
                    ->all();
            }
        }
        return $options;
    }
    public function edit_display_modal(Request $request, $id)
    {
        $userId = $request->session()->get('id');
        $user = \App\Models\User::find($userId);
        $userRole = $request->session()->get('role');
        $display = \App\Models\Display::with(['preferences', 'workstation.workgroup.facility'])->findOrFail($id);
        $facility = optional(optional($display->workstation)->workgroup)->facility;
        if ($userRole !== 'super' && (!$user || !$facility || (int) $facility->id !== (int) $user->facility_id)) {
            abort(404);
        }
        $preferences = $display->preferences->pluck('value', 'name');
        $options = $this->display_setting_options((int) $display->workstation_id, (string) $preferences->get('lut_names', ''), [
            'TypeOfDisplay' => (string) $preferences->get('TypeOfDisplay', ''),
            'DisplayTechnology' => (string) $preferences->get('DisplayTechnology', ''),
            'ScreenSize' => (string) $preferences->get('ScreenSize', ''),
            'BacklightStabilization' => (string) $preferences->get('BacklightStabilization', ''),
            'lut_names' => (string) $preferences->get('CurrentLUTIndex', ''),
        ]);
        $modelSlug = \Illuminate\Support\Str::slug((string) $preferences->get('Model', $display->model ?? ''));
        $firmwareName = $modelSlug ? (\App\Support\FirmwareStorage::latest($modelSlug) ?? '') : '';
        return response()->json([
            'id' => $display->id,
            'name' => trim(($preferences->get('Manufacturer') ?? $display->manufacturer ?? '') . ' ' . ($preferences->get('Model') ?? $display->model ?? '')) . ' (' . ($preferences->get('SerialNumber') ?? $display->serial ?? '') . ')',
            'assetCurrency' => app(\App\Services\AssetCurrency::class)->info($display),
            'fields' => [
                'exclude' => $this->excludedFromTesting($display),
                'CommunicationType' => $preferences->get('CommunicationType'),
                'communicationMode' => $this->displayCommunicationMode($display, $preferences->get('CommunicationType')),
                'InternalSensor' => filter_var($preferences->get('InternalSensor'), FILTER_VALIDATE_BOOLEAN),
                'CurrentLUTIndex' => (string) $preferences->get('CurrentLUTIndex', ''),
                'BacklightStabilization' => (string) $preferences->get('BacklightStabilization', ''),
                'InstalationDate' => str_replace('.', '-', (string) $preferences->get('InstalationDate', '')),
                'Manufacturer' => (string) $preferences->get('Manufacturer', $display->manufacturer ?? ''),
                'Model' => (string) $preferences->get('Model', $display->model ?? ''),
                'SerialNumber' => (string) $preferences->get('SerialNumber', $display->serial ?? ''),
                'InventoryNumber' => (string) $preferences->get('InventoryNumber', $preferences->get('Inventarnummer', '')),
                'TypeOfDisplay' => (string) $preferences->get('TypeOfDisplay', ''),
                'DisplayTechnology' => (string) $preferences->get('DisplayTechnology', ''),
                'ScreenSize' => (string) $preferences->get('ScreenSize', ''),
                'ResolutionHorizontal' => (string) $preferences->get('ResolutionHorizontal', ''),
                'ResolutionVertical' => (string) $preferences->get('ResolutionVertical', ''),
                'purchase_date' => $display->purchase_date ? str_replace('.', '-', (string) $display->purchase_date) : '',
                'initial_value' => $display->initial_value,
                'expected_value' => $display->expected_value,
                'annual_straight_line' => $display->annual_straight_line,
                'monthly_straight_line' => $display->monthly_straight_line,
                'current_value' => $display->current_value,
                'expected_replacement_date' => $display->expected_replacement_date ? str_replace('.', '-', (string) $display->expected_replacement_date) : '',
                'firmware_name' => $firmwareName,
                'firmware_url' => $firmwareName ? route('firmware.download', ['model' => $modelSlug, 'filename' => $firmwareName]) : '',
            ],
            'options' => $options,
            'permissions' => [
                'edit' => $this->display_can_manage($userRole),
                'delete' => $this->display_can_manage($userRole),
            ],
        ]);
    }
    public function display_move_options(Request $request, $id)
    {
        return response()->json([
            'message' => 'Displays are bound to their synced workstation and cannot be moved manually.',
        ], 403);
    }
    public function display_move_workgroups(Request $request, $facilityId)
    {
        return response()->json([
            'message' => 'Displays are bound to their synced workstation and cannot be moved manually.',
        ], 403);
    }
    public function display_move_workstations(Request $request, $workgroupId)
    {
        return response()->json([
            'message' => 'Displays are bound to their synced workstation and cannot be moved manually.',
        ], 403);
    }
    public function move_display_modal(Request $request, $id)
    {
        return response()->json([
            'success' => false,
            'message' => 'Displays are bound to their synced workstation and cannot be moved manually.',
        ], 403);
    }
    public function api_display_modal(Request $request, $id)
    {
        $userId = $request->session()->get('id');
        $user = \App\Models\User::find($userId);
        $userRole = $request->session()->get('role');
        $display = \App\Models\Display::with([
            'preferences',
            'workstation.workgroup.facility',
        ])->whereNull('displays.deleted_at')
            ->whereHas('workstation', fn ($query) => $query->whereNull('workstations.deleted_at')
                ->whereHas('workgroup', fn ($group) => $group->whereNull('workgroups.deleted_at')))
            ->findOrFail($id);
        $facility = optional(optional($display->workstation)->workgroup)->facility;
        if ($userRole !== 'super' && (!$user || !$facility || (int) $facility->id !== (int) $user->facility_id)) {
            abort(404);
        }
        $preferences = $display->preferences->pluck('value', 'name');
        $workstation = $display->workstation;
        $connectionService = app(\App\Support\DisplayConnectionStatus::class);
        $connection = $connectionService->forDisplay($display, $workstation);
        $connectionPayload = [
            'connection' => $connection,
            'connectedLabel' => $connection['label'],
            'connectedTone' => $connection['tone'],
            'lastSync' => $connection['lastContactFormatted'] ?? '-',
            'statusLabel' => (int) $display->status === 1 ? 'Healthy'
                : ($connection['state'] === 'online' ? 'Live Device Alert' : 'Last Reported Alert'),
            'statusTone' => (int) $display->status === 1 ? 'success' : 'danger',
        ];
        if ($request->boolean('connection_only')) return response()->json($connectionPayload);
        $workgroup = optional($workstation)->workgroup;
        $facilityTimezone = $facility?->timezone ?: config('app.timezone', 'UTC');
        $historyTime = fn($record) => \App\Support\ViewerClock::historyAt($record, $facilityTimezone);
        $siblingDisplays = $workstation
            ? $workstation->displays()->whereNull('displays.deleted_at')->with('preferences')->get()->sortBy(fn($item) => $item->treetext ?: ('Display #' . $item->id))->values()
            : collect();
        $manufacturer = $preferences['Manufacturer'] ?? $display->manufacturer ?? '-';
        $model = $preferences['Model'] ?? $display->model ?? '-';
        $serial = $preferences['SerialNumber'] ?? $display->serial ?? '-';
        $displayName = trim(collect([$manufacturer, $model])->filter(fn($value) => $value && $value !== '-')->implode(' '));
        if ($serial && $serial !== '-') {
            $displayName .= ' (' . $serial . ')';
        }
        $displayName = trim($displayName) ?: $display->treetext;
        $period = $request->get('period', 'all');
        $periodMap = [
            '30d' => 30,
            '90d' => 90,
            '180d' => 180,
            '365d' => 365,
            'all' => null,
        ];
        if (!array_key_exists($period, $periodMap)) {
            $period = 'all';
        }
        $viewerTimezone = \App\Support\ViewerClock::timezone($facilityTimezone);
        $periodEndAt = Carbon::now($viewerTimezone);
        $periodStartAt = $periodMap[$period] === null
            ? null
            : $periodEndAt->copy()->startOfDay()->subDays($periodMap[$period] - 1);
        $periodStart = $periodStartAt?->timestamp;
        $formatDateRange = function (Carbon $start, Carbon $end): string {
            if ($start->isSameDay($end)) return $start->format('d M Y');
            return $start->format($start->year === $end->year ? 'd M' : 'd M Y')
                . ' – ' . $end->format('d M Y');
        };
        $rangeMetadata = function ($first, $last, string $aggregation, int $count, int $buckets) use ($periodStartAt, $periodEndAt, $viewerTimezone, $formatDateRange) {
            $start = $periodStartAt ?? $first;
            return [
                'start' => $start?->toDateString(),
                'end' => $periodEndAt->toDateString(),
                'label' => $start ? $formatDateRange($start, $periodEndAt) : 'All time',
                'timezone' => $viewerTimezone,
                'aggregation' => $aggregation,
                'dataStart' => $first?->toDateString(),
                'dataEnd' => $last?->toDateString(),
                'recordCount' => $count,
                'bucketCount' => $buckets,
            ];
        };
        $historyQuery = \App\Models\History::where('display_id', $display->id)->whereNull('deleted_at');
        // Native wall-clock epochs need a broad SQL bound before exact viewer-clock filtering.
        if ($periodStart !== null) $historyQuery->where('time', '>=', $periodStart - 172800);
        $historyQuery->where('time', '<=', $periodEndAt->timestamp + 172800);
        $periodHistories = $historyQuery->get()
            ->filter(function ($row) use ($historyTime, $periodStart, $periodEndAt) {
                $at = $historyTime($row)->timestamp;
                return ($periodStart === null || $at >= $periodStart) && $at <= $periodEndAt->timestamp;
            })
            ->sortBy(fn ($row) => sprintf('%020d-%020d', $historyTime($row)->timestamp, $row->id))->values();
        $recentHistories = $periodHistories->reverse()->take(24)->values();
        $historyCounts = $periodHistories->groupBy('result')->map->count();
        $totalHistories = (int) $historyCounts->sum();
        $passedHistories = (int) ($historyCounts[2] ?? 0);
        $failedHistories = (int) ($historyCounts[3] ?? 0);
        $passRate = $totalHistories > 0 ? round(($passedHistories / $totalHistories) * 100) : 0;
        $displayFailed = (int) $display->status !== 1;
        $latestError = $displayFailed
            ? 'The device reported an alert without diagnostic details.'
            : 'No active device alert reported.';
        $liveErrors = collect();
        $errorRows = json_decode($display->errors ?? '[]', true);
        if (is_array($errorRows) && count($errorRows) > 0) {
            $liveErrors = collect($errorRows)
                ->map(function ($entry) {
                    if (is_array($entry)) {
                        return trim((string) ($entry['message'] ?? $entry['error'] ?? $entry['text'] ?? $entry['name'] ?? ''));
                    }
                    return trim((string) $entry);
                })
                ->filter(fn ($value) => $value !== '')
                ->values();
            if ($liveErrors->isNotEmpty()) {
                $latestError = $liveErrors->last();
            }
        }
        $statusSummary = $displayFailed
            ? 'The latest device report indicates an alert.'
            : 'No active alert in the latest device report.';
        $hoursBaseQuery = \App\Models\DisplayHour::where('display_id', $display->id);
        // start preserves the native reported calendar date, rather than a UTC event time.
        // Receipt timestamps remain UTC and are converted only when displayed.
        $hoursBaseQuery->where('start', '<', $periodEndAt->copy()->addDay()->startOfDay()->toDateString());
        if ($periodStartAt) $hoursBaseQuery->where('start', '>=', $periodStartAt->toDateString());
        $periodHours = $hoursBaseQuery
            ->orderBy('start')
            ->orderBy('id')
            ->get();
        $hoursCount = $periodHours->count();
        $latestHoursEntry = $periodHours->last();
        $firstHoursEntry = $periodHours->first();
        $peakHours = $periodHours->max('duration');
        $hoursDate = fn ($entry) => Carbon::parse(substr((string) $entry->start, 0, 10), $viewerTimezone)->startOfDay();
        $formatHours = function ($value) {
            if ($value === null || $value === '') {
                return '-';
            }
            // Native duration is elapsed seconds; UI values use hours.
            $hours = (float) $value / 3600;
            $formatted = floor($hours) == $hours
                ? number_format($hours, 0)
                : number_format($hours, 1);
            return $formatted . ' h';
        };
        $latestHoursActivityAt = $latestHoursEntry?->updated_at
            ?? $latestHoursEntry?->created_at
            ?? $latestHoursEntry?->start;
        $trackingWindow = '-';
        if ($firstHoursEntry && $latestHoursEntry) {
            $trackingWindow = $formatDateRange($hoursDate($firstHoursEntry), $hoursDate($latestHoursEntry));
        }
        $runningHoursTrend = $periodHours->filter(fn ($entry) => $entry->duration !== null && $entry->duration !== '')->values()->map(function ($entry) use ($formatHours, $hoursDate) {
                return [
                    'id' => (int) $entry->id,
                    'date' => $hoursDate($entry)->toDateString(),
                    'label' => $hoursDate($entry)->format('d M'),
                    'fullLabel' => $hoursDate($entry)->format('d M Y'),
                    'value' => (float) ($entry->duration ?? 0) / 3600,
                    'formatted' => $formatHours($entry->duration),
                ];
            });
        $chart = $periodHistories
            ->sortBy(fn ($row) => $historyTime($row)->timestamp)
            ->values()
            ->map(function ($history) use ($historyTime) {
                $score = match ((int) $history->result) {
                    2 => 100,
                    3 => 38,
                    4 => 18,
                    5 => 8,
                    default => 0,
                };
                return [
                    'id' => $history->id,
                    'label' => $historyTime($history)->format('d M y'),
                    'score' => $score,
                    'resultLabel' => $history->result_desc ?? 'Unknown',
                    'resultTone' => match ((int) $history->result) {
                        2 => 'success',
                        3 => 'danger',
                        4, 5 => 'warning',
                        default => 'neutral',
                    },
                    'performedAt' => $historyTime($history)->format('d M Y H:i'),
                ];
            });
        $timelineConfig = match ($period) {
            '30d' => ['bucket' => 'day', 'key' => 'Y-m-d', 'label' => 'd M', 'title' => 'Daily test results'],
            '90d' => ['bucket' => 'week', 'key' => 'o-\WW', 'label' => 'd M', 'title' => 'Weekly test results'],
            '180d' => ['bucket' => 'week', 'key' => 'o-\WW', 'label' => 'd M', 'title' => 'Weekly test results'],
            default => ['bucket' => 'month', 'key' => 'Y-m', 'label' => 'M Y', 'title' => 'Monthly test results'],
        };
        $timelineGroups = [];
        foreach ($periodHistories as $history) {
            $dt = $historyTime($history);
            $bucketStart = match ($timelineConfig['bucket']) {
                'day' => $dt->copy()->startOfDay(),
                'week' => $dt->copy()->startOfWeek(),
                default => $dt->copy()->startOfMonth(),
            };
            $bucketEnd = match ($timelineConfig['bucket']) {
                'day' => $dt->copy()->endOfDay(),
                'week' => $dt->copy()->endOfWeek(),
                default => $dt->copy()->endOfMonth(),
            };
            $bucket = $bucketStart->format($timelineConfig['key']);
            if (!isset($timelineGroups[$bucket])) {
                $timelineGroups[$bucket] = [
                    'key' => $bucket,
                    'label' => $timelineConfig['bucket'] === 'week'
                        ? $formatDateRange($bucketStart, $bucketEnd)
                        : $bucketStart->format($timelineConfig['label']),
                    'rangeLabel' => $timelineConfig['bucket'] === 'week'
                        ? $formatDateRange($bucketStart, $bucketEnd)
                        : ($timelineConfig['bucket'] === 'day'
                            ? $bucketStart->format('d M Y')
                            : $bucketStart->format('M Y')),
                    'passed' => 0,
                    'failed' => 0,
                    'other' => 0,
                    'start' => $bucketStart->timestamp,
                ];
            }
            switch ((int) $history->result) {
                case 2:
                    $timelineGroups[$bucket]['passed']++;
                    break;
                case 3:
                    $timelineGroups[$bucket]['failed']++;
                    break;
                default:
                    $timelineGroups[$bucket]['other']++;
                    break;
            }
        }
        $timeline = collect($timelineGroups)
            ->sortBy('start')
            ->values()
            ->map(function ($item) {
            $total = $item['passed'] + $item['failed'] + $item['other'];
            return [
                'key' => $item['key'],
                'label' => $item['label'],
                'rangeLabel' => $item['rangeLabel'],
                'passed' => $item['passed'],
                'failed' => $item['failed'],
                'other' => $item['other'],
                'total' => $total,
                'passedPct' => $total > 0 ? round(($item['passed'] / $total) * 100, 2) : 0,
                'failedPct' => $total > 0 ? round(($item['failed'] / $total) * 100, 2) : 0,
                'otherPct' => $total > 0 ? round(($item['other'] / $total) * 100, 2) : 0,
                'passRate' => $total > 0 ? round(($item['passed'] / $total) * 100, 2) : 0,
            ];
        });
        $resolveTimelineBucket = function ($timestamp) use ($timelineConfig, $historyTime, $formatDateRange) {
            $dt = $historyTime($timestamp);
            $bucketStart = match ($timelineConfig['bucket']) {
                'day' => $dt->copy()->startOfDay(),
                'week' => $dt->copy()->startOfWeek(),
                default => $dt->copy()->startOfMonth(),
            };
            $bucketEnd = match ($timelineConfig['bucket']) {
                'day' => $dt->copy()->endOfDay(),
                'week' => $dt->copy()->endOfWeek(),
                default => $dt->copy()->endOfMonth(),
            };
            return [
                'key' => $bucketStart->format($timelineConfig['key']),
                'rangeLabel' => $timelineConfig['bucket'] === 'week'
                    ? $formatDateRange($bucketStart, $bucketEnd)
                    : ($timelineConfig['bucket'] === 'day'
                        ? $bucketStart->format('d M Y')
                        : $bucketStart->format('M Y')),
            ];
        };
        $metricCandidates = [
            'Result Max Luminance' => ['label' => 'Max Luminance', 'unit' => 'cd/m2'],
            'Result Contrast Ratio' => ['label' => 'Contrast Ratio', 'unit' => ':1'],
            'Color Temperature' => ['label' => 'Color Temp', 'unit' => 'K'],
            'AAPM GSDF Deviation' => ['label' => 'GSDF Deviation', 'unit' => '%'],
            'DeltaE ab 2000 (average)' => ['label' => 'DeltaE Avg', 'unit' => 'dE'],
        ];
        $metricSeries = [];
        foreach ($metricCandidates as $metricName => $meta) {
            $points = [];
            foreach ($periodHistories as $history) {
                $targetStep = collect($history->steps)->first(function ($step) {
                    return ($step['name'] ?? '') === 'Target & Results' && isset($step['scores']) && is_array($step['scores']);
                });
                if (!$targetStep) {
                    continue;
                }
                $score = collect($targetStep['scores'])->first(function ($item) use ($metricName) {
                    return ($item['name'] ?? null) === $metricName;
                });
                if (!$score || !isset($score['measured'])) {
                    continue;
                }
                if (!preg_match('/-?\d+(?:\.\d+)?/', html_entity_decode(strip_tags((string) $score['measured'])), $matches)) {
                    continue;
                }
                $value = (float) $matches[0];
                $points[] = [
                    'historyId' => (int) $history->id,
                    'label' => $historyTime($history)->format('d M'),
                    'fullLabel' => $historyTime($history)->format('d M Y H:i'),
                    'value' => $value,
                    'raw' => trim(html_entity_decode(strip_tags((string) $score['measured']))),
                ];
            }
            if (count($points) >= 2) {
                $values = array_column($points, 'value');
                $metricSeries[] = [
                    'key' => $metricName,
                    'label' => $meta['label'],
                    'unit' => $meta['unit'],
                    'min' => min($values),
                    'max' => max($values),
                    'latest' => end($values),
                    'points' => array_values($points),
                ];
            }
        }
        // Pagination is opt-in so existing API consumers retain their 24-item response.
        $recentSource = $request->has('recent_page') ? $periodHistories->reverse()->values() : $recentHistories;
        $recentBucket = (string) $request->query('recent_bucket', '');
        if ($request->has('recent_page') && $recentBucket !== '') {
            $recentSource = $recentSource->filter(fn ($row) => $resolveTimelineBucket($row)['key'] === $recentBucket)->values();
        }
        $recentPerPage = $request->has('recent_page') ? 10 : 24;
        $recentTotal = $recentSource->count();
        $recentLastPage = max(1, (int) ceil($recentTotal / $recentPerPage));
        $recentPage = min($recentLastPage, max(1, (int) $request->query('recent_page', 1)));
        $recentPageRows = $recentSource->forPage($recentPage, $recentPerPage)->values();
        $recentHistoryItems = $recentPageRows->map(function ($history) use ($resolveTimelineBucket, $historyTime) {
            $bucket = $resolveTimelineBucket($history);
            return [
                'id' => $history->id,
                'name' => $history->name ?: 'Calibration',
                'resultLabel' => $history->result_desc ?? 'Unknown',
                'resultTone' => match ((int) $history->result) {
                    2 => 'success',
                    3 => 'danger',
                    4, 5 => 'warning',
                    default => 'neutral',
                },
                'performedAt' => $historyTime($history)->format('d M Y H:i'),
                'bucketKey' => $bucket['key'],
                'bucketRangeLabel' => $bucket['rangeLabel'],
                'url' => \App\Support\ModalNavigation::url('history', $history->id),
            ];
        })->values();
        $extractFailedChecks = function ($history) {
            $steps = $history->steps;
            if (is_string($steps) && $steps !== '') {
                $decoded = json_decode($steps, true);
                $steps = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
            }
            if (!is_array($steps)) {
                $steps = [];
            }
            $failedChecks = [];
            foreach ($steps as $step) {
                foreach (($step['questions'] ?? []) as $question) {
                    $answer = mb_strtolower(trim((string) ($question['answer'] ?? '')));
                    $reverse = mb_strtolower(trim((string) ($question['reverse'] ?? 'no')));
                    $isReverseQuestion = in_array($reverse, ['yes', '1', 'true'], true);
                    $isFailedAnswer = $isReverseQuestion ? $answer === 'yes' : $answer === 'no';
                    if (!$isFailedAnswer) {
                        continue;
                    }
                    $questionText = trim(html_entity_decode(strip_tags((string) ($question['text'] ?? $step['name'] ?? ''))));
                    if ($questionText !== '') {
                        $failedChecks[] = $questionText;
                    }
                }
                foreach (($step['scores'] ?? []) as $score) {
                    if (($score['answer'] ?? null) != 0) {
                        continue;
                    }
                    $scoreText = trim(html_entity_decode(strip_tags((string) ($score['name'] ?? ''))));
                    if ($scoreText !== '') {
                        $failedChecks[] = $scoreText;
                    }
                }
            }
            return collect($failedChecks)
                ->map(function ($value) {
                    $text = trim((string) $value);
                    $text = preg_replace('/\s*[-\x{2013}\x{2014}]\s*(?:No|Not OK)$/u', '', $text);
                    return trim((string) $text);
                })
                ->filter()
                ->unique()
                ->values()
                ->all();
        };
        $extractFailedCheckRows = function ($history) {
            $steps = $history->steps;
            if (is_string($steps) && $steps !== '') {
                $decoded = json_decode($steps, true);
                $steps = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
            }
            if (!is_array($steps)) {
                $steps = [];
            }
            $rows = [];
            foreach ($steps as $step) {
                foreach (($step['questions'] ?? []) as $question) {
                    $answer = mb_strtolower(trim((string) ($question['answer'] ?? '')));
                    $reverse = mb_strtolower(trim((string) ($question['reverse'] ?? 'no')));
                    $isReverseQuestion = in_array($reverse, ['yes', '1', 'true'], true);
                    $isFailedAnswer = $isReverseQuestion ? $answer === 'yes' : $answer === 'no';
                    if (!$isFailedAnswer) {
                        continue;
                    }
                    $questionText = trim(html_entity_decode(strip_tags((string) ($question['text'] ?? $step['name'] ?? ''))));
                    $questionText = preg_replace('/\s*[-\x{2013}\x{2014}]\s*(?:No|Not OK)$/u', '', $questionText);
                    if ($questionText !== '') {
                        $rows[] = [
                            'label' => trim((string) $questionText),
                            'value' => strtoupper($answer) === 'YES' ? 'Yes' : (strtoupper($answer) === 'NO' ? 'No' : ($answer ?: '-')),
                            'status' => 'Not OK',
                        ];
                    }
                }
                foreach (($step['scores'] ?? []) as $score) {
                    if (($score['answer'] ?? null) != 0) {
                        continue;
                    }
                    $scoreText = trim(html_entity_decode(strip_tags((string) ($score['name'] ?? ''))));
                    $measured = trim(html_entity_decode(strip_tags((string) ($score['measured'] ?? ''))));
                    if ($scoreText !== '') {
                        $rows[] = [
                            'label' => $scoreText,
                            'value' => $measured !== '' ? $measured : '-',
                            'status' => 'Not OK',
                        ];
                    }
                }
            }
            return collect($rows)
                ->filter(fn ($row) => trim((string) ($row['label'] ?? '')) !== '')
                ->unique(fn ($row) => mb_strtolower(($row['label'] ?? '') . '|' . ($row['value'] ?? '') . '|' . ($row['status'] ?? '')))
                ->values()
                ->all();
        };
        $unresolvedFailedHistories = collect();
        $seenUnresolvedTests = [];
        $unresolvedHistoryRows = \App\Models\History::query()
            ->where('display_id', $display->id)
            ->whereNull('deleted_at')
            ->where('time', '>', 0)
            ->select(['id', 'display_id', 'name', 'regulation', 'result', 'time', 'header', 'steps', 'disabled'])
            ->orderByDesc('time')
            ->orderByDesc('id')
            ->get();
        $unresolvedHistoryRows = $unresolvedHistoryRows->filter(fn ($row) => !$row->disabled && in_array((int) $row->result, [2, 3], true))->sortByDesc(fn ($row) => sprintf('%020d-%020d', $historyTime($row)->timestamp, $row->id));
        foreach ($unresolvedHistoryRows as $history) {
            $testKey = trim((string) ($history->regulation ?? ''));
            if ($testKey === '') {
                $testKey = trim((string) ($history->name ?? ''));
            }
            if ($testKey === '') {
                $testKey = 'history:' . (int) $history->id;
            }
            $normalizedKey = mb_strtolower($testKey);
            if (isset($seenUnresolvedTests[$normalizedKey])) {
                continue;
            }
            $seenUnresolvedTests[$normalizedKey] = true;
            if ((int) $history->result !== 3) {
                continue;
            }
            $unresolvedFailedHistories->push([
                'historyId' => (int) $history->id,
                'title' => trim((string) ($history->name ?? '')) ?: $testKey,
                'performedAt' => $historyTime($history)->format('d M Y H:i'),
                'details' => $extractFailedChecks($history),
                'detailRows' => $extractFailedCheckRows($history),
            ]);
        }
        $latestFailedHistory = $periodHistories
            ->sortByDesc(fn ($row) => $historyTime($row)->timestamp)
            ->first(function ($history) {
                return (int) $history->result === 3;
            });
        $extractHistoryScores = function ($history) {
            return collect($history->steps)
                ->flatMap(function ($step) {
                    return collect($step['scores'] ?? [])->map(function ($score) use ($step) {
                        $answer = $score['answer'] ?? null;
                        $name = trim(strip_tags((string) ($score['name'] ?? '-')));
                        $value = fn (string $field) => \App\Support\ReportScore::withUnit(
                            $name, trim(html_entity_decode(strip_tags((string) ($score[$field] ?? '-'))))
                        );
                        return [
                            'section' => $step['name'] ?? 'Step',
                            'name' => $name,
                            'limit' => $value('limit'),
                            'measured' => $value('measured'),
                            'answer' => $answer,
                        ];
                    });
                })
                ->values();
        };
        $latestEvaluation = null;
        $latestScoredHistory = $periodHistories
            ->sortByDesc(fn ($row) => $historyTime($row)->timestamp)
            ->first(function ($history) use ($extractHistoryScores) {
                return $extractHistoryScores($history)->isNotEmpty();
            });
        if (!$latestScoredHistory) {
            $latestScoredHistory = $recentHistories
                ->sortByDesc(fn ($row) => $historyTime($row)->timestamp)
                ->first(function ($history) use ($extractHistoryScores) {
                    return $extractHistoryScores($history)->isNotEmpty();
                });
        }
        if ($latestScoredHistory) {
            $scoreRows = $extractHistoryScores($latestScoredHistory);
            $latestEvaluation = [
                'id' => $latestScoredHistory->id,
                'name' => $latestScoredHistory->name ?: 'Calibration',
                'performedAt' => $historyTime($latestScoredHistory)->format('d M Y H:i'),
                'resultLabel' => $latestScoredHistory->result_desc ?? 'Unknown',
                'resultTone' => match ((int) $latestScoredHistory->result) {
                    2 => 'success',
                    3 => 'danger',
                    4, 5 => 'warning',
                    default => 'neutral',
                },
                'totalScores' => $scoreRows->count(),
                'okScores' => $scoreRows->where('answer', 1)->count(),
                'failedScores' => $scoreRows->where('answer', 0)->count(),
                'highlights' => $scoreRows
                    ->where('answer', 0)
                    ->take(5)
                    ->map(fn($score) => [
                        'section' => $score['section'],
                        'name' => $score['name'],
                        'limit' => $score['limit'] ?: '-',
                        'measured' => $score['measured'] ?: '-',
                    ])
                    ->values(),
                'url' => \App\Support\ModalNavigation::url('history', $latestScoredHistory->id),
            ];
        }
        $structureUnresolvedSummaries = $this->unresolved_failed_display_summaries($siblingDisplays->pluck('id')->all());
        $structureDisplays = $siblingDisplays->map(function ($item) use ($display, $structureUnresolvedSummaries, $connectionService, $workstation) {
            $itemPreferences = $item->preferences->pluck('value', 'name');
            $itemManufacturer = $itemPreferences['Manufacturer'] ?? $item->manufacturer ?? '';
            $itemModel = $itemPreferences['Model'] ?? $item->model ?? '';
            $itemSerial = $itemPreferences['SerialNumber'] ?? $item->serial ?? '';
            $itemName = trim(collect([$itemManufacturer, $itemModel])->filter()->implode(' '));
            if ($itemSerial) {
                $itemName .= ' (' . $itemSerial . ')';
            }
            $currentFailed = (int) $item->status !== 1;
            $hasPastIssue = !$currentFailed && isset($structureUnresolvedSummaries[(int) $item->id]);
            return [
                'id' => $item->id,
                'name' => trim($itemName) ?: ($item->treetext ?: ('Display #' . $item->id)),
                'active' => (int) $item->id === (int) $display->id,
                'statusTone' => $currentFailed ? 'danger' : ($hasPastIssue ? 'warning' : 'success'),
                'statusLabel' => $currentFailed ? 'Needs Attention' : ($hasPastIssue ? 'Past Issue' : 'Healthy'),
                'connectedLabel' => $connectionService->forDisplay($item, $workstation)['label'],
            ];
        })->values();
        $communicationMode = $this->displayCommunicationMode($display, $preferences['CommunicationType'] ?? null);
        return response()->json([
            'id' => $display->id,
            'name' => $displayName,
            'permissions' => [
                'edit' => $this->display_can_manage($userRole),
                'move' => false,
                'delete' => $this->display_can_manage($userRole),
            ],
            'manufacturer' => $manufacturer,
            'model' => $model,
            'serial' => $serial,
            'statusLabel' => $connectionPayload['statusLabel'],
            'statusTone' => (int) $display->status === 1 ? 'success' : 'danger',
            'statusSectionLabel' => 'Current Device Health',
            'statusSummary' => $statusSummary,
            'connection' => $connection,
            'connectedLabel' => $connection['label'],
            'connectedTone' => $connection['tone'],
            'resolution' => trim(($preferences['ResolutionHorizontal'] ?? '-') . ' x ' . ($preferences['ResolutionVertical'] ?? '-')),
            'inventoryNumber' => $preferences['InventoryNumber'] ?? ($preferences['Inventarnummer'] ?? '-'),
            'typeOfDisplay' => $preferences['TypeOfDisplay'] ?? '-',
            'displayTechnology' => $preferences['DisplayTechnology'] ?? '-',
            'screenSize' => $preferences['ScreenSize'] ?? '-',
            'backlightStabilization' => $preferences['BacklightStabilization'] ?? '-',
            'installationDate' => !empty($preferences['InstalationDate']) ? str_replace('.', '-', $preferences['InstalationDate']) : '-',
            'currentLut' => $preferences['CurrentLUTIndex'] ?? '-',
            'exclude' => $this->excludedFromTesting($display),
            'graphicboardOnly' => $communicationMode['checked'],
            'communicationMode' => $communicationMode,
            'internalSensor' => filter_var($preferences['InternalSensor'] ?? null, FILTER_VALIDATE_BOOLEAN),
            'purchaseDate' => $display->purchase_date ?: '-',
            'initialValue' => $display->initial_value === null || $display->initial_value === '' ? '-' : $display->initial_value,
            'expectedValue' => $display->expected_value === null || $display->expected_value === '' ? '-' : $display->expected_value,
            'annualStraightLine' => $display->annual_straight_line === null || $display->annual_straight_line === '' ? '-' : $display->annual_straight_line,
            'monthlyStraightLine' => $display->monthly_straight_line === null || $display->monthly_straight_line === '' ? '-' : $display->monthly_straight_line,
            'currentValue' => $display->current_value === null || $display->current_value === '' ? '-' : $display->current_value,
            'expectedReplacementDate' => $display->expected_replacement_date ?: '-',
            'assetCurrency' => app(\App\Services\AssetCurrency::class)->info($display),
            'lastSync' => $connectionPayload['lastSync'],
            'latestError' => $latestError,
            'liveErrors' => $liveErrors->values()->all(),
            'runningHours' => [
                'period' => $period,
                'range' => $rangeMetadata(
                    $firstHoursEntry ? $hoursDate($firstHoursEntry) : null,
                    $latestHoursEntry ? $hoursDate($latestHoursEntry) : null,
                    'record', $hoursCount, $runningHoursTrend->count()
                ),
                'available' => $hoursCount > 0,
                'latestReported' => $formatHours($latestHoursEntry?->duration),
                'latestRaw' => $latestHoursEntry?->duration !== null ? (float) $latestHoursEntry->duration / 3600 : null,
                'peakReported' => $formatHours($peakHours),
                'peakRaw' => $peakHours,
                'recordCount' => $hoursCount,
                'lastReportedAt' => $latestHoursEntry
                    ? $hoursDate($latestHoursEntry)->format('d M Y')
                    : '-',
                'lastSyncUpdate' => $latestHoursActivityAt
                    ? Carbon::parse($latestHoursActivityAt, 'UTC')->setTimezone(\App\Support\ViewerClock::timezone())->format('d M Y H:i')
                    : '-',
                'trackingWindow' => $trackingWindow,
                'trend' => $runningHoursTrend,
            ],
            'links' => [
                'settings' => \App\Support\ModalNavigation::url('display', $display->id, 'settings'),
                'histories' => route('history.reports', ['display_id' => $display->id]),
                'calibration' => route('displays.calibration', ['display_id' => $display->id]),
                'scheduler' => route('displays.scheduler', ['display_id' => $display->id]),
                'policies' => config('native_policy.programs_enabled') && strcasecmp((string) $workstation?->app, 'PerfectLum') === 0
                    ? route('operations.programs.assignments', ['facility_id' => $facility->id, 'kind' => 'qa']) . '#program-display-' . $display->id
                    : null,
            ],
            'settingsOptions' => $this->display_setting_options((int) $display->workstation_id, (string) ($preferences['lut_names'] ?? ''), [
                'TypeOfDisplay' => (string) ($preferences['TypeOfDisplay'] ?? ''),
                'DisplayTechnology' => (string) ($preferences['DisplayTechnology'] ?? ''),
                'ScreenSize' => (string) ($preferences['ScreenSize'] ?? ''),
                'BacklightStabilization' => (string) ($preferences['BacklightStabilization'] ?? ''),
                'lut_names' => (string) ($preferences['CurrentLUTIndex'] ?? ''),
            ]),
            'hierarchy' => [
                'facility' => [
                    'id' => $facility->id ?? null,
                    'name' => $facility->name ?? '-',
                ],
                'workgroup' => [
                    'id' => $workgroup->id ?? null,
                    'name' => $workgroup->name ?? '-',
                ],
                'workstation' => [
                    'id' => $workstation->id ?? null,
                    'name' => $workstation->name ?? '-',
                ],
            ],
            'structure' => [
                'facility' => [
                    'id' => $facility->id ?? null,
                    'name' => $facility->name ?? '-',
                ],
                'workgroup' => [
                    'id' => $workgroup->id ?? null,
                    'name' => $workgroup->name ?? '-',
                ],
                'workstation' => [
                    'id' => $workstation->id ?? null,
                    'name' => $workstation->name ?? '-',
                ],
                'displays' => $structureDisplays,
            ],
            'history' => [
                'total' => $totalHistories,
                'passed' => $passedHistories,
                'failed' => $failedHistories,
                'passRate' => $passRate,
                'period' => $period,
                'bucket' => $timelineConfig['bucket'],
                'range' => $rangeMetadata(
                    $periodHistories->isNotEmpty() ? $historyTime($periodHistories->first()) : null,
                    $periodHistories->isNotEmpty() ? $historyTime($periodHistories->last()) : null,
                    $timelineConfig['bucket'], $totalHistories, $timeline->count()
                ),
                'timelineTitle' => $timelineConfig['title'],
                'latestEvaluation' => $latestEvaluation,
                'latestFailed' => $latestFailedHistory ? [
                    'id' => $latestFailedHistory->id,
                    'name' => $latestFailedHistory->name ?: 'Calibration',
                    'performedAt' => $historyTime($latestFailedHistory)->format('d M Y H:i'),
                    'resultLabel' => $latestFailedHistory->result_desc ?? 'Unknown',
                    'resultTone' => 'danger',
                    'url' => \App\Support\ModalNavigation::url('history', $latestFailedHistory->id),
                ] : null,
                'chart' => $chart,
                'timeline' => $timeline,
                'metrics' => $metricSeries,
                'recent' => $recentHistoryItems,
                'recentPagination' => [
                    'page' => $recentPage, 'perPage' => $recentPerPage, 'total' => $recentTotal,
                    'lastPage' => $recentLastPage,
                    'from' => $recentTotal ? ($recentPage - 1) * $recentPerPage + 1 : 0,
                    'to' => min($recentPage * $recentPerPage, $recentTotal),
                ],
                'unresolved' => $unresolvedFailedHistories->values(),
            ],
        ]);
    }
    public function fetch_data_settings(Request $request)
    {
        $id=$request->input('id');
        $data=array();
        $data['success']=0;
        $row=\App\Models\Display_preference::where('display_id', $id)->pluck('value', 'name')->toArray();
        $workstation_id=\App\Models\Display::where('id', $id)->pluck('workstation_id');
        $settings=\App\Models\SettingName::where('workstation_id', $workstation_id )->pluck('setting_value', 'setting_name')->toArray();
        $data['content']=view('displays.settings_form', ['row'=>$row, 'settings'=>$settings])->render();
        $displays=\App\Models\Display::where('id', $id)->first();
        $data['financial']=view('displays.financial_form', ['displays'=>$displays])->render();
        $data['display']='<h6 class="m-0 text-right mb-1" style="color:#049FD9 !important;">'.$displays->manufacturer.' '.$displays->model.' ('.$displays->serial.')</h6>
                                            <h6 class="m-0 text-right" style="font-weight:300; color:#808080;">'.$row["ResolutionHorizontal"].' X '.$row["ResolutionVertical"].'</h6>';
        $data['success']=1;
        return response()->json($data);
    }
}
