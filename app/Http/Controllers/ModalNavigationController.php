<?php

namespace App\Http\Controllers;

use App\Services\Operations\ScopeAccess;
use App\Support\ModalNavigation;
use Illuminate\Http\Request;

/** Retain old bookmarks and mail URLs without rendering duplicate entity pages. */
final class ModalNavigationController extends Controller
{
    public function show(Request $request)
    {
        $scope=ScopeAccess::fromRequest($request);$scope->authorizeRead();
        $type=$request->route()->defaults['modal_type'];
        $id=(int)($request->route('ID')??$request->route('id')??$scope->user()->facility_id);
        match($type){
            'facility'=>$scope->requireFacility($id), 'workgroup'=>$scope->requireWorkgroup($id),
            'workstation'=>$scope->requireWorkstation($id), 'display'=>$scope->requireDisplay($id),
            'history'=>$this->history($scope,$id),
        };
        return redirect(ModalNavigation::url($type,$id,$request->route()->defaults['modal_tab']??null,$request->is('m/*')))
            ->header('Cache-Control','private, no-store');
    }

    private function history(ScopeAccess $scope, int $id): void
    {
        $record=\App\Models\History::findOrFail($id);$scope->requireDisplay((int)$record->display_id);
    }
}
