<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\ScopeAccess;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class OrganizationInfoController extends Controller
{
    public function index(Request $request)
    {
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $facilities = $scope->facilities()->orderBy('name')->get();
        $facility = $request->filled('facility_id')
            ? $scope->requireFacility($request->query('facility_id'))
            : $facilities->first();
        $facilityId = $facility ? (int) $facility->id : null;

        // Organization connection status, following the same recent/stale/unknown
        // convention as QaStatusService and InsightsController (15-minute cutoff).
        $connection = ['state' => 'unknown', 'seen_display' => null];
        if ($facility) {
            $stationIds = $scope->workstations($facilityId)->pluck('id');
            $seenAt = $stationIds->isEmpty() ? null : \App\Models\Workstation::whereIn('id', $stationIds)->max('last_connected');
            if ($seenAt) {
                $seen = CarbonImmutable::parse($seenAt, 'UTC');
                $connection['state'] = $seen->greaterThanOrEqualTo(now('UTC')->subMinutes(15)) ? 'recent' : 'stale';
                $connection['seen_display'] = $seen->setTimezone(\App\Support\ViewerClock::timezone($facility->timezone ?: 'UTC'))->format('d M Y, H:i');
            }
        }

        return response()->view('operations.organization-info', [
            'title' => 'Organization Info', 'activeMenu' => 'Organization Info',
            'facilities' => $facilities, 'facility' => $facility,
            'counts' => $facility ? [
                'workgroups' => $scope->workgroups($facilityId)->count(),
                'workstations' => $scope->workstations($facilityId)->count(),
                'displays' => $scope->displays($facilityId)->count(),
            ] : ['workgroups' => 0, 'workstations' => 0, 'displays' => 0],
            'currentUser' => $scope->user(), 'isSuper' => $scope->isSuper(),
            'connection' => $connection,
        ])->header('Cache-Control', 'private, no-store');
    }
}
