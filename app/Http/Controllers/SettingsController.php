<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use DateTime;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\TestEmailNotification;


class SettingsController extends Controller
{
    private function publicBrandingDirectories(string $directory): array
    {
        $candidates = [
            public_path($directory),
            base_path('../public_html/new/' . $directory),
            base_path('public_html/new/' . $directory),
        ];

        $directories = [];
        foreach ($candidates as $candidate) {
            $normalized = rtrim(str_replace('\\', '/', $candidate), '/');
            if ($normalized !== '' && !in_array($normalized, $directories, true)) {
                $directories[] = $normalized;
            }
        }

        return $directories;
    }

    private function storeBrandingAsset(Request $request, string $inputName, string $settingTitle, string $directory): ?string
    {
        if (!$request->hasFile($inputName)) {
            return null;
        }

        $file = $request->file($inputName);
        if (!$file || !$file->isValid()) {
            return null;
        }

        $relativePath = \App\Support\SafeUploads::image($file, $directory, $inputName);
        $fileName = basename($relativePath);
        $directories = $this->publicBrandingDirectories($directory);
        $primaryFile = public_path($relativePath);

        foreach (array_slice($directories, 1) as $directoryPath) {
            if (!is_dir(dirname($directoryPath))) {
                continue;
            }

            if (!is_dir($directoryPath)) {
                mkdir($directoryPath, 0755, true);
            }

            $targetFile = $directoryPath . '/' . $fileName;
            if ($targetFile !== $primaryFile) {
                @copy($primaryFile, $targetFile);
            }
        }

        \App\Models\Setting::updateOrCreate(
            ['title' => $settingTitle],
            ['value' => $relativePath]
        );

        return $relativePath;
    }

    protected function settingsManager(Request $request): ?\App\Models\User
    {
        return \App\Models\User::find($request->session()->get('id'));
    }

    protected function canManageDesktopSettings(?\App\Models\User $user): bool
    {
        return $user && $user->hasAnyRole(['super', 'admin']);
    }

    protected function scopedAlertForUser(Request $request, int $alertId): \App\Models\Alert
    {
        $user = $this->settingsManager($request);
        $alert = \App\Models\Alert::findOrFail($alertId);

        if ($user && !$user->hasRole('super') && (int) $alert->facility_id !== (int) $user->facility_id) {
            abort(404);
        }

        return $alert;
    }

    private function settingOptionPayloadHasMeaningfulValues($value)
    {
        if ($value === null || $value === '') {
            return false;
        }

        $decoded = $value;
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return trim($value) !== '';
            }
        }

        if (is_array($decoded)) {
            foreach ($decoded as $key => $item) {
                if ((string) $key !== '' || (string) $item !== '') {
                    return true;
                }
            }

            return false;
        }

        return (string) $decoded !== '';
    }

    private function mergeSettingOptionPayloads($existing, $incoming)
    {
        if (!$this->settingOptionPayloadHasMeaningfulValues($existing)) {
            return $incoming;
        }

        if (!$this->settingOptionPayloadHasMeaningfulValues($incoming)) {
            return $existing;
        }

        if (!is_string($existing) || !is_string($incoming)) {
            return $existing;
        }

        $existingDecoded = json_decode($existing, true);
        $incomingDecoded = json_decode($incoming, true);

        if (
            json_last_error() !== JSON_ERROR_NONE ||
            !is_array($existingDecoded) ||
            !is_array($incomingDecoded)
        ) {
            return $existing;
        }

        $merged = $existingDecoded;
        foreach ($incomingDecoded as $key => $value) {
            if (!array_key_exists($key, $merged) || $merged[$key] === '' || $merged[$key] === null) {
                $merged[$key] = $value;
            }
        }

        return json_encode($merged, JSON_UNESCAPED_UNICODE);
    }

    private function buildWorkstationOptionCatalog($workstationIds)
    {
        $settingNames = [
            'Language',
            'DataBaseSynchronizationInterval',
            'RemindMinutes',
            'backupPeriod',
            'units',
            'LumUnits',
            'AmbientStable',
            'CalibrationPresents',
            'CalibrationType',
            'ColorTemperatureAdjustment',
            'WhiteLevel_u_extcombo',
            'UsedRegulation',
        ];

        $rows = \App\Models\SettingsName::whereIn('setting_name', $settingNames)
            ->where(function ($query) use ($workstationIds) {
                $query->whereNull('workstation_id');

                if (!empty($workstationIds)) {
                    $query->orWhereIn('workstation_id', $workstationIds);
                }
            })
            ->get(['setting_name', 'setting_value']);

        $catalog = [];
        foreach ($rows as $row) {
            $catalog[$row->setting_name] = $this->mergeSettingOptionPayloads(
                $catalog[$row->setting_name] ?? null,
                $row->setting_value
            );
        }

        return $catalog;
    }

    public function site_settings(Request $request)
    {
        $user = $this->settingsManager($request);
        abort_unless($user && $user->hasRole('super'), 403);

        $data=\App\Models\Setting::pluck('value', 'title')->toArray();
        
        if ($request->isMethod('post') && $request->filled('site')) {
            $request->validate([
                'site_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,ico', 'max:5120'],
                'favicon' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,ico', 'max:5120'],
                'sidebar_collapsed_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,ico', 'max:5120'],
            ]);

            $site_name=$request->input('site');
            $sender_email=$request->input('email');
            $sender_name=$request->input('sender');
            
            $this->storeBrandingAsset($request, 'site_logo', 'Site logo', 'site_logo');
            $this->storeBrandingAsset($request, 'favicon', 'favicon', 'favicon');
            $this->storeBrandingAsset($request, 'sidebar_collapsed_logo', 'Sidebar collapsed logo', 'sidebar_logo');

            \App\Models\Setting::updateOrCreate(['title' => 'Site name'], [
                'value'=>$site_name
            ]);
            
            \App\Models\SettingSMTP::where('id', '1')->update([
                'sendername' => $sender_name,
                'senderemail' => $sender_email
            ]);
            return redirect('site-settings');
        }

        if ($request->isMethod('post') && $request->filled('host'))
        {
            $request->validate([
                'host' => ['required', 'string', 'max:191'],
                'port' => ['required', 'integer', 'between:1,65535'],
                'username' => ['nullable', 'string', 'max:191'],
                'password' => ['nullable', 'string', 'max:191'],
                'sender_email' => ['required', 'email', 'max:191'],
                'sender_name' => ['required', 'string', 'max:191'],
            ]);
            $host=$request->input('host');
            $port=$request->input('port');
            $username=$request->input('username');
            $password=$request->input('password');
            $sender_name=$request->input('sender_name');
            $sender_email=$request->input('sender_email');

            $smtp = \App\Models\SettingSMTP::first() ?? new \App\Models\SettingSMTP();
            $smtp->fill([
                'host' => $host,
                'port' => $port,
                'username' => $username,
                'sendername' => $sender_name,
                'senderemail' => $sender_email
            ]);
            if ($request->filled('password')) {
                $smtp->password = $password;
            }
            $smtp->save();
            return redirect('site-settings');
        }

        $smtp_details=\App\Models\SettingSMTP::first() ?? new \App\Models\SettingSMTP();
        return view('settings.site_setting', ['title'=>'Site Settings', 'data'=>$data, 'smtp_details'=>$smtp_details]);
    }
    
    public function subscription(Request $request)
    {
        abort_unless($this->canManageDesktopSettings($this->settingsManager($request)), 403);

        return view('settings.subscription', ['title'=>'Subscription']);
    }
    
    public function profile_settings(Request $request)
    {
        $user = $this->settingsManager($request);
        abort_unless($this->canManageDesktopSettings($user), 403);
        if ($request->isMethod('post')) {
            \App\Support\ProfileUpdate::apply($request, $user);
            return redirect('profile-settings')->with('success', 'Profile details updated successfully.');
        }
        return view('settings.profile_setting', ['title' => 'Profile Settings']);
    }

    public function build_version(Request $request)
    {
        $user = $this->settingsManager($request);
        abort_unless($user && $user->hasRole('super'), 403);

        return redirect('site-settings?tab=release');
    }
    
    public function remove_image(Request $request){
        
        $user_id=$request->session()->get('id');
        $user = \App\Models\User::find($user_id);
        $role = $request->session()->get('role', $user?->role);

        abort_if(!$user || $role === 'user', 403);
        
        $data=array();
        $data['success']=0;

        $profileImage = $user?->profile_image;
        if ($profileImage && str_starts_with($profileImage, 'assets/images/profile-images/')) {
            $profileImagePath = public_path($profileImage);
            if (is_file($profileImagePath)) {
                @unlink($profileImagePath);
            }
        }
        
        \App\Models\User::where('id', $user_id)->update([
            'profile_image'=> null
        ]);
        
        $data['success']=1;
        return response()->json($data);
    }
    
    //alert settings
    public function alert_settings(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role=$request->session()->get('role');

        abort_unless($this->canManageDesktopSettings($user), 403);
        
        //add/edit form
        if ($request->isMethod('post') && $request->filled('id'))
        {
            $request->validate([
                'id' => ['required', 'integer', 'min:0'],
                'email' => ['required', 'email', 'max:191'],
                'facility_id' => [$user->hasRole('super') ? 'required' : 'nullable', 'integer', 'exists:facilities,id'],
                'alert_status_1' => ['nullable', 'in:1'],
                'alert_status_2' => ['nullable', 'in:2'],
            ]);
            $id=$request->input('id');
            if($id=='0'){
                $alert= new \App\Models\Alert();
                $alert->id = ((int) \App\Models\Alert::max('id')) + 1;
                $alert->created_at=NOW();
                $request->session()->flash('success', 'Alert created successfully!');
            }
            elseif($id!='0')
            {
                $alert= $this->scopedAlertForUser($request, (int) $id);
                $alert->updated_at=NOW();
                $request->session()->flash('success', 'Alert updated successfully!');
            }
           
        $alert->email = $request->input('email');
        $alert->actived = $request->input('actived') ? 1 : 0;
        $alert->facility_id = $user->hasRole('super')
            ? $request->input('facility_id')
            : $user->facility_id;
        $alert->daily_report = $request->input('daily_report') ? 1 : 0;
        $alert->user_id = $user->id;

        $alert->alert_status = ($request->input('alert_status_1') == 1 ? 1 : 0)
            + ($request->input('alert_status_2') == 2 ? 2 : 0);

        $alert->save();

        if ($request->ajax()) {
            return response()->json([
                'success' => 1,
                'msg' => 'Alert saved successfully!',
            ]);
        }

        return redirect('alert-settings');
        }
        
        $smtp = \App\Models\SettingSMTP::first() ?? new \App\Models\SettingSMTP();

        $errorlimit = \App\Models\ErrorLimit::whereNotIn('id', ['all_qa_steps_ok', 'white_dev'])->get();
        $data = array(
            'smtp' => $smtp,
            'errorlimit' => $errorlimit
        );
        
        //smtp update
        
        //errorlimit update
        
        return view('settings.alert_settings', ['title' => 'Alert Settings', 'role' => $role])->with($data);
    }
    
    public function errorlimit_update(Request $request)
    {
        if (!$this->settingsManager($request)?->hasRole('super')) {
            return response()->json(['success' => 0, 'msg' => 'You do not have access to update alert settings.'], 403);
        }

        //errorlimit update
        $response=array();
        $response['success']=0;
        $response['msg']='';
        $input = $request->except('_token');
        $knownIds = \App\Models\ErrorLimit::query()->whereNotIn('id', ['all_qa_steps_ok', 'white_dev'])->pluck('id')->all();
        $unknown = array_diff(array_keys($input), $knownIds);
        if ($unknown) {
            return response()->json(['success' => 0, 'msg' => 'Unknown error threshold.'], 422);
        }
        $request->validate(array_fill_keys(array_keys($input), ['required', 'numeric', 'min:0', 'max:1000000000']));
        foreach ($input as $key => $data) {
            $errorlimit = \App\Models\ErrorLimit::where('id', $key)->firstOrFail();
            $errorlimit->value = $data;
            $errorlimit->save();
        }
        
        $response['success']=1;
        $response['msg']='Error Limits updated successfully!';
        return response()->json( $response); 
        
    }

    public function errorsmtp_update(Request $request)
    {
        if (!$this->settingsManager($request)?->hasRole('super')) {
            return response()->json(['success' => 0, 'msg' => 'You do not have access to update SMTP settings.'], 403);
        }

        //errorlimit update
        $response=array();
        $response['success']=0;
        $response['msg']='';

            $id=$request->input('smtp_id');
            $request->validate([
                'senderemail' => ['required', 'email', 'max:191'],
                'sendername' => ['required', 'string', 'max:191'],
                'smtpserver' => ['required', 'string', 'max:191'],
                'smtpport' => ['required', 'integer', 'between:1,65535'],
                'smtpuser' => ['nullable', 'string', 'max:191'],
                'smtppassword' => ['nullable', 'string', 'max:191'],
            ]);
            $smtp = \App\Models\SettingSMTP::first() ?? new \App\Models\SettingSMTP();

            $smtp->sendername = $request->input('sendername');
            $smtp->host = $request->input('smtpserver');
            $smtp->port = $request->input('smtpport');
            $smtp->username = $request->input('smtpuser');
            $smtp->senderemail = $request->input('senderemail');
            if ($request->filled('smtppassword')) {
                if ($request->filled('smtppassword')) {
                $smtp->password = $request->input('smtppassword');
            }
            }
            $smtp->encryption = $request->input('usetls') ? 'tls' : '';

            $smtp->save();
        
         $response['success']=1;
         $response['msg']='SMTP details updated successfully!';
        return response()->json( $response); 
        
    }
    
    public function update_alert(Request $request)
    {
        $user = $this->settingsManager($request);
        if (!$this->canManageDesktopSettings($user)) {
            return response()->json(['success' => 0, 'message' => 'You do not have access to update alerts.'], 403);
        }

        $data=array();
        $data['success']=0;
        $id=$request->input('id');
        $column=$request->input('column');
        $value=$request->input('value');
        $alert = $this->scopedAlertForUser($request, (int) $id);

        if ($column === 'active') {
            $column = 'actived';
        }

        if (!in_array($column, ['actived', 'daily_report'], true)) {
            return response()->json(['success' => 0, 'message' => 'This alert field cannot be updated inline.'], 422);
        }

        $alert->{$column} = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ? 1 : 0;
        $alert->save();
        $data['success']=1;

        return response()->json($data);
    }
    
    public function sendTestEmail(Request $request)
    {
        abort_unless($this->settingsManager($request)?->hasRole('super'), 403);
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        $email = request('email');
        Notification::route('mail', $email)->notify(new TestEmailNotification());
        return 'Email has been sent to '.$email.' successfully!';
    }
    
    public function form(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);

        if (!$this->canManageDesktopSettings($user)) {
            return response()->json(['success' => 0, 'message' => 'You do not have access to manage alerts.'], 403);
        }

        $isSuper = $user->hasRole('super');
         
        $id=$request->input('id');
        $alert = $id ? $this->scopedAlertForUser($request, (int) $id) : null;

        $facilities = \App\Models\Facility::when(!$isSuper, function ($q) use($user) {
                return $q->where('id', $user->facility_id);
            })
            ->orderBy('id')
            ->pluck('name', 'id')
            ->toArray();

       if(!isset($alert->id)){
           $alert = new \App\Models\Alert();
           $alert->id = 0;
           $alert->email = '';
           $alert->actived = 1;
           $alert->daily_report = 1;
           $alert->facility_id = $isSuper ? 0 : $user->facility_id;
       }
        $data['success']=1;
        $data['content']=view('settings.alert_form')->with('alert', $alert)->with('facilities', $facilities)->render();

        return response()->json($data);
    }
    
    public function delete_alert(Request $request)
    {
        $user = $this->settingsManager($request);
        if (!$this->canManageDesktopSettings($user)) {
            return response()->json(['success' => 0, 'msg' => 'You do not have access to delete alerts.'], 403);
        }

        $data=array();
        $data['success']=0;
        $data['msg']='';
        
        $alert_id=$request->input('id');
        
        $alert = $this->scopedAlertForUser($request, (int) $alert_id);
        $alert->delete();
        $data['msg']='Alert deleted successfully!';
        $data['success']=1;

        return response()->json($data);
    }
    
    //Application Settings
    public function application_settings(Request $request, $workstation_id)
    {
        $user_id=$request->session()->get('id');
        $userRole=$request->session()->get('role');
        $user=\App\Models\User::find($user_id);

        abort_unless($this->canManageDesktopSettings($user), 403);
        
        $workstation_app=$request->input('workstation_app');
        $leaf = 'di';
        if (strtoupper($workstation_app)=='ALL') $workstation_app = '';
        
        //$workstation_id=\App\Models\Display::where('id', $display_id)->pluck('workstation_id')->toArray();
        //$workstation_id=$workstation_id[0];
        $workgroup_id=\App\Models\Workstation::where('id', $workstation_id)->pluck('workgroup_id')->toArray();
        $workgroup_id=$workgroup_id[0];
        $facility_id=\App\Models\Workgroup::where('id', $workgroup_id)->pluck('facility_id')->toArray();
        $facility_id=$facility_id[0];

        if ($userRole !== 'super' && (int) $facility_id !== (int) $user->facility_id) {
            abort(404);
        }
        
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
        return view('settings.application_settings', ['title' => 'Application Settings', 'facilities'=>$facilities, 'workgroups'=>$workgroups, 'workstations'=>$workstations, 'displays'=>$displays, 'workgroup_id'=>$workgroup_id, 'workstation_id'=>$workstation_id, 'display_id'=>-1, 'facility_id'=>$facility_id])->with('load_ws_id', $workstation_id);
    }
    
    public function global_settings(Request $request)
    {
        $user = $this->settingsManager($request);
        abort_unless($user && $user->hasRole('super'), 403);

        $facilities = \App\Models\Facility::all();

        $facilityIds = $facilities->pluck('id')->filter()->values();
        $treeFacilities = \App\Models\Facility::with([
            'workgroups' => function ($query) {
                $query->select('id', 'facility_id', 'name')->orderBy('name');
            },
            'workgroups.workstations' => function ($query) {
                $query->select('id', 'workgroup_id', 'name')->orderBy('name');
            },
        ])
        ->when($facilityIds->isNotEmpty(), function ($query) use ($facilityIds) {
            $query->whereIn('id', $facilityIds);
        }, function ($query) {
            $query->whereRaw('1 = 0');
        })
        ->orderBy('name')
        ->get(['id', 'name']);

        $treeData = [];
        foreach ($treeFacilities as $facility) {
            $facilityId = 'fa-'.$facility->id;
            $treeData[] = [
                'id' => $facilityId,
                'parent' => '#',
                'text' => $facility->name,
                'type' => 'facility',
                'state' => ['opened' => true],
            ];

            foreach ($facility->workgroups as $workgroup) {
                $workgroupId = 'wg-'.$workgroup->id;
                $treeData[] = [
                    'id' => $workgroupId,
                    'parent' => $facilityId,
                    'text' => $workgroup->name,
                    'type' => 'workgroup',
                    'state' => ['opened' => true],
                ];

                foreach ($workgroup->workstations as $workstation) {
                    $treeData[] = [
                        'id' => 'ws-'.$workstation->id,
                        'parent' => $workgroupId,
                        'text' => $workstation->name,
                        'type' => 'workstation',
                        'state' => ['opened' => true],
                    ];
                }
            }
        }
        
        $facility_id = $user->facility_id;

        $ids = \App\Models\Workstation::when($facility_id, function($q) use ($facility_id) {
            return $q->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                     ->where('workgroups.facility_id', '=', $facility_id);
        })
        ->pluck('workstations.id')
        ->toArray();
        $user_workstations=implode(',', $ids);
        
        return view('settings.global_settings', [
            'title' => 'Client Preferences',
            'activeMenu' => 'Client Preferences',
            'facilities'=>$facilities,
            'user_workstations'=>$user_workstations,
            'treeData' => $treeData,
            'optionCatalog' => $this->buildWorkstationOptionCatalog($ids),
        ]);
    }

    public function getCategories(Request $request)
    {   
        $id = $request->get('id');
        $type = "";
        $regulation = $request->get('regulation');

        if (starts_with($id, 'fa-')){
            
            $id = str_replace('fa-','',$id);
            $f = \App\Models\Facility::find($id);
            $w = $f->workstations;
            $setting = $w->first()->settings_names()->where('setting_name', $regulation)->first();
        }
        else if (starts_with($id, 'wg-')){
            
            $id = str_replace('wg-','',$id);
            $wg = \App\Models\Workgroup::whereNull('deleted_at')->find($id);
            $w = $wg->workstations;
            
            $setting = $w->first()->settings_names()->where('setting_name', $regulation)->first();
        }
        else {
            $id = str_replace('ws-','',$id);
            $w = \App\Models\Workstation::find($id);
            
            $setting = $w->settings_names()->where('setting_name', $regulation)->first();
        }
        $res = array();
        if ($setting) {
            $data = json_decode($setting->setting_value,true);
            foreach ($data as $k=>$v) {
                $res[] = array('key'=>$k, 'value'=>$v);
            }
        }
        
        //return view('settings.application_settings', ['title' => 'Application Settings', 'res' =>$res]);
       
    }
     
}
