<?php
namespace App\Http\Middleware;
use App\Services\Operations\FacilityQualityMode;
use Closure;
use Illuminate\Http\Request;

final class FacilityQualityModeAccess {
    public function handle(Request $request,Closure $next) {
        $modes=app(FacilityQualityMode::class);
        if(!$modes->enabled() || !$request->session()->get('id') || $request->session()->get('platform','perfectlum')!=='perfectlum')return $next($request);
        $policy=$request->routeIs('operations.policies*','operations.programs*','operations.overview');
        $classic=$request->is('displays-scheduler','displays-calibration','create-task','edit-task','update-task','delete-task');
        if(!$policy && !$classic)return $next($request);
        $facility=$modes->context($request);
        if(!$facility)return redirect()->route('qa.mode');
        $isPolicy=$modes->policy((int)$facility->id);
        if($policy && !$isPolicy || $classic && $isPolicy) {
            if($request->isMethod('GET') && !$request->expectsJson())return redirect()->route($policy ? 'qa.mode' : 'operations.overview',
                ['facility_id'=>$facility->id]+($policy ? ['target'=>'policy'] : []));
            return response()->json(['success'=>0,'message'=>$isPolicy
                ? 'Manual scheduling is disabled in Policy mode. Manage this facility through its policies.'
                : 'Policies are inactive in Classic mode. An administrator can review and enable Policy mode.',
                'modeUrl'=>route('qa.mode',['facility_id'=>$facility->id])],409);
        }
        return $next($request);
    }
}
