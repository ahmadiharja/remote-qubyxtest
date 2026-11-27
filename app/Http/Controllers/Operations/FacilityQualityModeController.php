<?php
namespace App\Http\Controllers\Operations;
use App\Http\Controllers\Controller;
use App\Services\Operations\FacilityQualityMode;
use App\Services\Operations\ScopeAccess;
use Illuminate\Http\Request;

final class FacilityQualityModeController extends Controller {
    public function index(Request $request,FacilityQualityMode $modes) {
        abort_unless($modes->enabled(),404);$scope=ScopeAccess::fromRequest($request);$scope->authorizeRead();
        $facility=$request->filled('facility_id') ? $scope->requireFacility((int)$request->facility_id) : $modes->context($request);
        $target=$request->input('target',$facility ? $modes->mode((int)$facility->id) : 'classic');
        abort_unless(in_array($target,['classic','policy'],true),422);
        if($facility)$request->session()->put('qa_mode_facility_id',(int)$facility->id);
        return view('operations.qa-mode',['title'=>'Quality Assurance mode','activeMenu'=>$facility && $modes->policy((int)$facility->id) ? 'QA Overview' : 'Scheduler',
            'facility'=>$facility,'facilities'=>$scope->facilities()->orderBy('name')->get(),'target'=>$target,
            'canWrite'=>$scope->canWrite(),'modes'=>$modes,'review'=>$facility ? $modes->review((int)$facility->id,$target) : null]);
    }
    public function update(Request $request,FacilityQualityMode $modes) {
        abort_unless($modes->enabled(),404);$scope=ScopeAccess::fromRequest($request);$scope->authorizeWrite();
        $data=$request->validate(['facility_id'=>'required|integer|min:1','mode'=>'required|in:classic,policy',
            'expected_version'=>'required|integer|min:0','review_token'=>'required|string|size:64']);
        $facility=$scope->requireFacility((int)$data['facility_id']);
        $modes->switchMode((int)$facility->id,$data['mode'],(int)$data['expected_version'],$data['review_token'],(int)$scope->user()->id);
        $request->session()->put('qa_mode_facility_id',(int)$facility->id);
        return redirect()->route($data['mode']==='policy' ? 'operations.overview' : 'displays.scheduler', ['facility_id'=>$facility->id])
            ->with('status',ucfirst($data['mode']).' mode selected for '.$facility->name.'.');
    }
}
