<?php

namespace App\Services\Operations;

use Illuminate\Http\Request;

final class ScopeSelection
{
    public static function fromRequest(Request $request, ScopeAccess $scope): array
    {
        $facilityId = $request->filled('facility_id')
            ? (int) $scope->requireFacility($request->input('facility_id'))->id
            : ($scope->isSuper() ? null : (int) $scope->user()->facility_id);
        $workgroupId = $request->filled('workgroup_id')
            ? (int) $scope->requireWorkgroup($request->input('workgroup_id'), $facilityId)->id : null;
        $workstationId = $request->filled('workstation_id')
            ? (int) $scope->requireWorkstation($request->input('workstation_id'), $facilityId, $workgroupId)->id : null;

        return ['facility_id' => $facilityId, 'workgroup_id' => $workgroupId, 'workstation_id' => $workstationId];
    }
}
