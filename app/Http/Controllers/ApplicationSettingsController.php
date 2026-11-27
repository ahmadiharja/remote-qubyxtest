<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ApplicationSettingsController extends Controller
{
    private function normalizeQaRegulation(\App\Models\Workstation $ws, $incoming): string
    {
        return $ws->normalizeSettingOptionKey('UsedRegulation', $incoming, $ws->firstSettingOptionKey('UsedRegulation'));
    }

    private function normalizeQaClassification(\App\Models\Workstation $ws, string $regulationKey, $incoming): string
    {
        return $ws->normalizeSettingOptionKey($regulationKey, $incoming, $ws->firstSettingOptionKey($regulationKey));
    }

    private function optionPayloadHasMeaningfulValues($value)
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

    private function mergeOptionPayloads($existing, $incoming)
    {
        if (!$this->optionPayloadHasMeaningfulValues($existing)) {
            return $incoming;
        }

        if (!$this->optionPayloadHasMeaningfulValues($incoming)) {
            return $existing;
        }

        if (!is_string($existing) || !is_string($incoming)) {
            return $existing;
        }

        $existingDecoded = json_decode($existing, true);
        $incomingDecoded = json_decode($incoming, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($existingDecoded) || !is_array($incomingDecoded)) {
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

    protected function managedWorkstationIdsForRequest(Request $request, $id)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        if (Str::startsWith((string) $id, ['fa-', 'wg-', 'list-'])) {
            abort_unless($scope->isSuper(), 403);
        }

        if (Str::startsWith((string) $id, 'fa-')) {
            $facility = $scope->requireFacility(substr((string) $id, 3));
            return $scope->workstations((int) $facility->id)->pluck('workstations.id')->map(fn ($item) => (int) $item)->values();
        }
        if (Str::startsWith((string) $id, 'wg-')) {
            $group = $scope->requireWorkgroup(substr((string) $id, 3));
            return $scope->workstations((int) $group->facility_id, (int) $group->id)
                ->pluck('workstations.id')->map(fn ($item) => (int) $item)->values();
        }
        $rawIds = Str::startsWith((string) $id, 'list-') ? explode(',', substr((string) $id, 5))
            : [Str::startsWith((string) $id, 'ws-') ? substr((string) $id, 3) : $id];
        $ids = collect($rawIds)->map(function ($item) {
            $parsed = filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            abort_if($parsed === false, 404);
            return (int) $parsed;
        })->unique()->values();
        abort_if($ids->isEmpty(), 404);
        $workstations = $scope->workstations()->whereIn('workstations.id', $ids)->pluck('workstations.id');
        abort_unless($workstations->count() === $ids->count(), 404);

        return $workstations->map(fn ($item) => (int) $item)->values();
    }


    private function conflictReviewUser(Request $request)
    {
        $user=\App\Models\User::find($request->session()->get('id'));
        abort_unless($user && !$user->deleted_at && $user->enabled && $user->status,401);
        $roles=\Illuminate\Support\Facades\DB::table('model_has_roles')->join('roles','roles.id','=','model_has_roles.role_id')
            ->where('model_has_roles.model_id',$user->id)->whereIn('model_has_roles.model_type',['App\\Models\\User','App\\User'])->pluck('roles.name');
        abort_unless($roles->contains('admin') || $roles->contains('super'),403);
        return [$user,$roles->contains('super')];
    }

    public function preferenceConflictIndex(Request $request)
    {
        [$user,$super]=$this->conflictReviewUser($request);
        if (!app(\App\Services\PreferenceConflictService::class)->enabled()) return response()->json(['items'=>[],'total'=>0]);
        $query=\Illuminate\Support\Facades\DB::table('workstation_preference_conflicts as c')
            ->join('workstations as w','w.id','=','c.workstation_id')->join('workgroups as g','g.id','=','w.workgroup_id')
            ->where('c.status','open')->whereNull('w.deleted_at')->whereNull('g.deleted_at');
        if(!$super)$query->where('g.facility_id',(int)$user->facility_id);
        $total=(clone $query)->distinct()->count('w.id');
        $items=$query->select('w.id','w.name')->selectRaw('COUNT(*) as conflicts')->groupBy('w.id','w.name')->orderBy('w.name')->limit(30)->get();
        return response()->json(['items'=>$items,'total'=>$total]);
    }

    public function preferenceConflicts(Request $request, $id)
    {
        [$user,$super]=$this->conflictReviewUser($request);
        abort_unless(preg_match('/^ws-[1-9][0-9]*$/', $id),404);
        $ids=$this->managedWorkstationIdsForRequest($request,$id);
        $ws=\App\Models\Workstation::whereKey($ids->first())->whereNull('deleted_at')->firstOrFail();
        abort_unless($super || (int)$ws->workgroup->facility_id===(int)$user->facility_id,404);
        return response()->json(['conflicts'=>app(\App\Services\PreferenceConflictService::class)->review($ws)]);
    }

    public function resolvePreferenceConflict(Request $request, $id, $conflict)
    {
        [$user,$super]=$this->conflictReviewUser($request);
        abort_unless(preg_match('/^ws-[1-9][0-9]*$/', $id),404);
        $ids=$this->managedWorkstationIdsForRequest($request,$id);
        $input=$request->validate(['choice'=>'required|in:web,client','web_revision'=>'required|integer|min:0','web_hash'=>'required|string|size:64']);
        \Illuminate\Support\Facades\DB::transaction(function()use($ids,$input,$conflict,$request,$user,$super){
            $ws=\App\Models\Workstation::whereKey($ids->first())->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
            abort_unless($super || (int)$ws->workgroup->facility_id===(int)$user->facility_id,404);
            app(\App\Services\PreferenceConflictService::class)->resolve($ws,(int)$conflict,$input['choice'],(int)$input['web_revision'],$input['web_hash'],(int)$request->session()->get('id'));
        },3);
        return response()->json(['resolved'=>true,'message'=>'Selection saved. The client will receive it on its next sync.']);
    }

    public $color_convert = [
        '0' => '5001',
        '1' => '5501',
        '2' => '6502',
        '3' => '7504',
        '4' => '9297',            
    ];
    
    function cdTofL($cd) {
        if (!is_numeric($cd)) {
            return $cd;
        }

        return round(((float) $cd) / 3.4262591, 2);
    }
    
    function fLtocd($fL) {
        return round($fL*3.4262591, 2);
    }

    public $fields = array('Language',
                'DataBaseSynchronizationInterval',
                'RemindMinutes',
                'backupPeriod',
                'UseScheduler',
                'UpdateSoftwareAutomaticaly',
                'units',
                'LumUnits',
                'AmbientLight',
                'AmbientLight_u',
                'AmbientStable',
                'AutoSwitchOffDisplay',
                'PutDisplaysToEnergySaveMode',
                'StartEnergySaveMode',
                'EndEnergySaveMode',
                'CalibrationPresents',
                'CalibrationType',
                'Gamma',
                'ColorTemperature',
                'AdjustColorTemperature',
                'ColorY',
                'ColorX',
                'ColorTemperatureAdjustment',
                'ColorTemperatureAdjustment_ext',
                'WhiteLevel_u_extcombo',
                'WhiteLevel',
                'WhiteLevel_u_input',
                'SetWhiteLevel',
                'BlackLevel_u_extcombo',
                'BlackLevel',
                'SetBlackLevel',
                'BlackLevel_u_input',
                'gamut_name',
                'CreateICCICMProfile',
                'UsedClassificationForLastScheduling',
                'UsedRegulation',
                'UsedRegulationForLastScheduling',
                'UsedClassification',
                'bodyRegion',
                'AutoDailyTests',
                'Facility',
                'Department',
                'Room',
                'ResponsiblePersonName',
                'ResponsiblePersonCity',
                'ResponsiblePersonAddress',
                'ResponsiblePersonEmail',
                'ResponsiblePersonPhoneNumber'
        );

    public function app_settings(Request $request, $strId)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $managedIds = $this->managedWorkstationIdsForRequest($request, $strId);

        list($type, $id) = explode('-', $strId, 2);
        $listWs = \App\Models\Workstation::whereIn('id', $managedIds)->get();
        $allData = [];
        $allOptions = [];
        $allSnapshots = [];
        foreach($listWs as $ws) {   
            $data = $ws->preferences->pluck('value', 'name')->toArray();
            $options = $ws->settings_names->pluck('setting_value', 'setting_name')->toArray();
            $data['workgroup_id'] = $ws->workgroup_id;
            $data['name'] = $ws->name;

            $facility_id = $request->session()->get('role') === 'super'
                ? optional($ws->workgroup)->facility_id
                : $user->facility_id;
            $workgroups = \App\Models\Workgroup::whereNull('workgroups.deleted_at')->when($facility_id, function($q) use ($facility_id) {
                return $q->where('facility_id','=',$facility_id);
            })->pluck('name','id')->toArray();

            $lumUnit = $ws->preference('LumUnits');

            // for BlackLevel_u_extcombo
            $this->converPrefToOptions($options, $ws, 'BlackLevel_u_extcombo', $lumUnit);
            $this->converPrefToOptions($options, $ws, 'WhiteLevel_u_extcombo', $lumUnit);
            $this->converPrefToOptions($options, $ws, 'ColorTemperatureAdjustment_extcombo', 'K');
            $options = \App\Support\CalibrationSettings::editorOptions($options, $data);
            $data = \App\Support\CalibrationSettings::editorData($data);
            $allSnapshots[] = $data;

            $options['workgroup_id'] = json_encode($workgroups);

            if (count($allData) == 0) {
                $allData = $data;
                $allOptions = $options;
            } else {
                $allData = array_intersect($allData, $data);
                foreach ($options as $optionKey => $optionValue) {
                    $allOptions[$optionKey] = $this->mergeOptionPayloads(
                        $allOptions[$optionKey] ?? null,
                        $optionValue
                    );
                }
            }
            
        }

        $mixedFields = [];
        if (count($allSnapshots) > 1) {
            $fieldPool = [];
            foreach ($allSnapshots as $snapshot) {
                $fieldPool = array_unique(array_merge($fieldPool, array_keys($snapshot)));
            }

            foreach ($fieldPool as $field) {
                $values = array_map(function($snapshot) use ($field) {
                    return array_key_exists($field, $snapshot) ? (string) $snapshot[$field] : '__missing__';
                }, $allSnapshots);

                if (count(array_unique($values)) > 1) {
                    $mixedFields[] = $field;
                }
            }
        }

        $scopeTypeMap = [
            'fa' => 'facility',
            'wg' => 'workgroup',
            'ws' => 'workstation',
            'list' => 'workstation-list',
        ];

        return response()->json(
        [
            'data' => $allData,
            'options' => $allOptions,
            'workstations' => $listWs,
            'meta' => [
                'scope' => $strId,
                'scopeType' => $scopeTypeMap[$type] ?? 'unknown',
                'workstationCount' => count($listWs),
                'singleWorkstation' => count($listWs) === 1,
                'mixedFields' => $mixedFields,
                'qaPolicy' => count($listWs) === 1 && strtolower((string)$listWs->first()->app) === 'perfectlum' ? app(\App\Services\Operations\NativePolicyResolver::class)->effectiveForWorkstation($listWs->first(), 'qa') : null,
                'qaDelivery' => count($listWs) === 1 ? DB::table('operations_native_targets')->where('workstation_id',$listWs->first()->id)->where('kind','qa')->value('state') : null,
            ],
        ],
            200,
            [],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function findWs($id)
    {
        if (Str::startsWith($id, 'fa-')){
            
            $id = str_replace('fa-','',$id);
            $f = \App\Models\Facility::find($id);
            $w = $f->workstations;
           
        }
        else if (Str::startsWith($id, 'wg-')){
            
            $id = str_replace('wg-','',$id);
            $wg = \App\Models\Workgroup::whereNull('deleted_at')->find($id);
            $w = $wg->workstations;
           
        }
        else if (Str::startsWith($id, 'list-')) {
            $id = str_replace('list-','',$id);
            return collect(explode(',', $id))
                ->filter()
                ->map(fn ($item) => (int) $item)
                ->values();
        }
        else {
             
            $id = str_replace('ws-','',$id);
            // $w = Workstation::find($id);
            $ids = [];
            
            array_push($ids,$id);
            
            return $ids;
        }
        return $w->pluck('id');
    }

    public function getCategories(Request $request)
    {
        $id = $request->get('id');
        $type = "";
        $regulation = $request->get('regulation');
        $managedIds = $this->managedWorkstationIdsForRequest($request, $id);
        $w = \App\Models\Workstation::whereIn('id', $managedIds)->get();
        $setting = $w->first()?->settings_names()->where('setting_name', $regulation)->first();

        $res = array();
        if ($setting) {
            $data = json_decode($setting->setting_value,true);
            foreach ($data as $k=>$v) {
                $res[] = array('key'=>$k, 'value'=>$v);
            }
        }
        return $res;  
    }

    public function saveapp(Request $request, $id){
        // Centralize PerfectLum web editing; native PREFERENCES remains unchanged.
        $ids = $this->managedWorkstationIdsForRequest($request, $id)->sort()->values();
        $targetWorkgroup = null;
        if ($request->filled('workgroup_id')) {
            $request->validate(['workgroup_id' => ['integer', 'exists:workgroups,id']]);
            $targetWorkgroup = \App\Models\Workgroup::findOrFail($request->integer('workgroup_id'));
            if ($request->session()->get('role') !== 'super') {
                $user = \App\Models\User::findOrFail($request->session()->get('id'));
                abort_unless((int) $targetWorkgroup->facility_id === (int) $user->facility_id, 404);
            }
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($ids, $request, $targetWorkgroup) {
        foreach($ids as $id){
            $ws = \App\Models\Workstation::whereKey($id)->lockForUpdate()->first();
            if ($ws) {
                if ($request->filled('name')) {
                    $workstationName = trim((string) $request->input('name'));
                    $ws->name = $workstationName;
                    $ws->save();
                    $ws->updatePreference('WorkstationName', $workstationName);
                }
                $ambient = $request->input('AmbientLight');
                if ($request->input('_ambient_unit', $request->input('LumUnits', $ws->preference('LumUnits'))) == 'fL') {
                    // 1 foot-lambert [fL] = 3,4262590996323 candela/meter² [cd/m²]
                    $ambient = $this->fLtocd($ambient);
                }
                if ($request->input('Language')) {
                    $ws->updatePreference('Language', $request->input('Language'));
                }
                foreach (['DataBaseSynchronizationInterval', 'RemindMinutes', 'backupPeriod'] as $field) {
                    if ($request->filled($field)) {
                        $ws->updatePreference($field, $request->input($field));
                    }
                }
                foreach (['UseScheduler', 'UpdateSoftwareAutomaticaly'] as $field) {
                    if ($request->has($field)) {
                        $ws->updatePreference($field, $request->boolean($field) ? 'true' : 'false');
                    }
                }
                if ($request->input('LumUnits')) {
                    $ws->updatePreference('LumUnits', $request->input('LumUnits'));
                }
                if ($request->input('units')) {
                    $ws->updatePreference('units', $request->input('units'));
                }
                if ($request->filled('AmbientLight')) {
                    $ws->updatePreference('AmbientLight', $ambient);
                }
                if ($request->has('AmbientStable')) {
                    // The web picker uses yes/no; native PerfectLum reads 1/0.
                    // Preserve an explicit false rather than dropping it as empty.
                    $ambientStable = filter_var($request->input('AmbientStable'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    if ($ambientStable !== null) {
                        $ws->updatePreference('AmbientStable', $ambientStable ? '1' : '0');
                    }
                }
                if ($request->has('AutoSwitchOffDisplay')) {
                    $ws->updatePreference('AutoSwitchOffDisplay', $request->boolean('AutoSwitchOffDisplay') ? 'true' : 'false');
                }
                if ($request->input('StartEnergySaveMode')) {
                    $ws->updatePreference('StartEnergySaveMode', $request->input('StartEnergySaveMode'));
                }
                
                if ($request->input('EndEnergySaveMode')) {
                    $ws->updatePreference('EndEnergySaveMode', $request->input('EndEnergySaveMode'));
                }
                
                if ($request->has('PutDisplaysToEnergySaveMode')) {
                    $ws->updatePreference('PutDisplaysToEnergySaveMode', $request->boolean('PutDisplaysToEnergySaveMode') ? 'true' : 'false');
                }
                
                if ($targetWorkgroup && (int) $ws->workgroup_id !== (int) $targetWorkgroup->id) {
                    $ws->workgroup_id = $targetWorkgroup->id;
                    $ws->save();
                }
            }
           
        }
      
        });
        return 'OK';
    }
    public function savelocation(Request $request, $id){
        $ids = $this->managedWorkstationIdsForRequest($request, $id)->sort()->values();
        $fields = ['Facility', 'Department', 'Room', 'ResponsiblePersonName',
            'ResponsiblePersonCity', 'ResponsiblePersonAddress', 'ResponsiblePersonEmail', 'ResponsiblePersonPhoneNumber'];
        $input = $request->validate(array_fill_keys($fields, ['sometimes', 'nullable', 'string']));
        \Illuminate\Support\Facades\DB::transaction(function () use ($ids, $input) {
            foreach ($ids as $workstationId) {
                $ws = \App\Models\Workstation::whereKey($workstationId)->lockForUpdate()->firstOrFail();
                $stored = $ws->preferences()->whereIn('name', array_keys($input))->get()->keyBy('name');
                foreach ($input as $name => $value) {
                    $value = (string) ($value ?? '');
                    // Omitted fields are untouched; an explicit empty value clears just that field.
                    // An unchanged empty field must not be queued again on every save.
                    if ($stored->has($name) && (string) $stored[$name]->value === $value) continue;
                    $ws->updatePreference($name, $value);
                }
            }
        });
        return 'OK';
    }

    public $x = 0.0;
    public $y = 0.0;


    public function Ttoxy($t){
        if ($t < 4000 || $t > 25000){
            $this->x = 0;
            $this->y = 0;
            return ;
        }
        
        if ($t <= 7000){
            $this->x = -4.6070e9/($t*$t*$t) + 2.9678e6/($t*$t) + 99.11/$t + 0.244063;   
        }
        else {
            $this->x = -2.0064e9/($t*$t*$t) + 1.9018e6/($t*$t) + 247.48/$t + 0.237040;
        }

        $this->y = -3*$this->x*$this->x + 2.87*$this->x - 0.275;
    }
    public function savedc(Request $request, $id)
    {
        $ids = $this->managedWorkstationIdsForRequest($request, $id)->sort()->values();
        \Illuminate\Support\Facades\DB::transaction(function () use ($ids, $request) {
            $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
            $plans = [];
            foreach ($ids as $workstationId) {
                $ws = \App\Models\Workstation::whereKey($workstationId)->lockForUpdate()->firstOrFail();
                $scope->requireWorkstation((int) $ws->id);
                $stored = $ws->preferences()->orderBy('name')->get()->pluck('value', 'name')->all();
                $plans[] = [$ws, \App\Support\CalibrationSettings::changes($request->all(), $stored)];
            }
            // Validate every target before updating any workstation in a multi-target request.
            foreach ($plans as [$ws, $changes]) {
                foreach ($changes as $name => $value) $ws->updatePreference($name, $value);
                foreach (['WhiteLevel', 'BlackLevel'] as $name) {
                    if (isset($changes[$name]) && is_numeric($changes[$name])) {
                        $ws->addToListPreference($name.'_u_extcombo', $changes[$name]);
                    }
                }
                if (isset($changes['ColorTemperature'])) {
                    $kelvin = $changes['ColorTemperature'];
                    $ws->addToListPreference('ColorTemperatureAdjustment_extcombo', $kelvin);
                    // Match the native Custom selector: send Kelvin directly. Sending
                    // derived x/y too makes this client invert and round the target again.
                    if (in_array((string) $request->input('ColorTemperatureAdjustment'), ['0', '1', '2', '3', '4'], true)) {
                        $this->Ttoxy((float) $kelvin);
                        if ($this->x > 0 && $this->y > 0) {
                            $ws->updatePreference('ColorX', (string) round($this->x, 6));
                            $ws->updatePreference('ColorY', (string) round($this->y, 6));
                        }
                    }
                }
            }
        }, 3);
        return 'OK';
    }

    public function saveqa(Request $request, $id){
    // Centralize PerfectLum web editing; native PREFERENCES remains unchanged.
        $ids = $this->managedWorkstationIdsForRequest($request, $id);
        if (\App\Models\Workstation::whereIn('id',$ids)->whereRaw('LOWER(app) = ?', ['perfectlum'])->exists()) {
            return response()->json(['message'=>'Manage regulation and category in QA Policies.', 'policyUrl'=>route('operations.policies',['kind'=>'qa'])],409);
        }
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        foreach($ids as $id){
            DB::transaction(function () use ($id, $request, $scope) {
            $ws = \App\Models\Workstation::query()->whereKey($id)->lockForUpdate()->first();
            if ($ws) {
                $scope->requireWorkstation((int) $ws->id);
                if ($request->has('UsedRegulation') || $request->has('UsedClassification')) {
                    $regulation = $this->normalizeQaRegulation($ws, $request->input('UsedRegulation', $ws->preference('UsedRegulation')));
                    $classification = $this->normalizeQaClassification($ws, $regulation, $request->input('UsedClassification', $ws->preference('UsedClassification')));
                    $ws->updatePreference('UsedClassificationForLastScheduling', $classification);
                    $ws->updatePreference('UsedRegulationForLastScheduling', $regulation);
                    $changed = $ws->updatePreference('UsedRegulation', $regulation);
                    $ws->updatePreference('UsedClassification', $classification, $changed);
                    if ($regulation !== 'DIN 6868-157' && $changed) $ws->updatePreference('bodyRegion', '');
                }
                if ($request->has('bodyRegion')) {
                    $regulation = $ws->preference('UsedRegulation');
                    $ws->updatePreference('bodyRegion', $regulation === 'DIN 6868-157' ? $request->input('bodyRegion') : '');
                }
                if ($request->has('AutoDailyTests')) $ws->updatePreference('AutoDailyTests', $request->boolean('AutoDailyTests') ? 'true' : 'false');
            }
            });
        }
        
        return 'OK';
    }
    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    /**
     * Update json
     */
    public function updatejson(Request $request,$settingname){

        return 1;
    }

    public function convertKey($c)
    {
        $color_convert = [
            '0' => '5001',
            '1' => '5501',
            '2' => '6502',
            '3' => '7504',
            '4' => '9297',            
        ];

        foreach($color_convert as $key => $value){
            if ($c == $key)
                $c = $value;
        }
        return $c;
    }

    private function converPrefToOptions(&$options, $ws, $name, $unit)
    {
        $combo = $ws->preference($name);
        if ($combo == '') return;

        $array = explode('|',$combo);
        $newArray = [];
        foreach ($array as $item) {
            $item = trim((string) $item);
            if ($item === '') {
                continue;
            }

            $newArray[(string)$item] = $unit=='fL'
                                            ?$this->cdtofL($item):
                                            (
                                                $unit=='K'?$item.$unit:$item
                                            );
        }
        $newArray['custom'] = 'custom';  
        $options[$name] = json_encode($newArray,JSON_UNESCAPED_UNICODE);
    }
}
