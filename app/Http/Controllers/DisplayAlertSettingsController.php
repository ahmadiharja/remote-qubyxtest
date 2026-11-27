<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\DisplayLuminanceSettings;

class DisplayAlertSettingsController extends DisplaysController
{
    public function index(Request $request)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $user = $scope->user();
        $role = $scope->isSuper() ? 'super' : 'admin';
        $input = $request->validate([
            'search' => ['nullable', 'string', 'max:160'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        $search = trim($input['search'] ?? '');
        $page = (int) ($input['page'] ?? 1);
        $limit = 25;
        $query = DB::table('displays')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')
            ->whereNull('workgroups.deleted_at');
        if ($role !== 'super') {
            $query->where('facilities.id', (int) $user->facility_id);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                foreach (['displays.manufacturer', 'displays.model', 'displays.serial',
                    'workstations.name', 'workgroups.name', 'facilities.name'] as $column) {
                    $q->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }
        $total = (clone $query)->count();
        $rows = $query->orderBy('facilities.name')->orderBy('workstations.name')
            ->orderBy('displays.model')->orderBy('displays.id')
            ->offset(($page - 1) * $limit)->limit($limit)
            ->get(['displays.id', 'displays.manufacturer', 'displays.model', 'displays.serial',
                'workstations.name as workstation', 'workgroups.name as workgroup', 'facilities.name as facility'])
            ->map(function ($row) {
                $name = trim(trim((string) $row->manufacturer).' '.trim((string) $row->model));
                if (trim((string) $row->serial) !== '') { $name .= ' ('.trim($row->serial).')'; }
                return ['id' => (int) $row->id, 'name' => trim($name) ?: 'Display #'.$row->id,
                    'workstation' => $row->workstation, 'workgroup' => $row->workgroup, 'facility' => $row->facility];
            });
        return response()->json(['data' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $limit]);
    }

    public function show(Request $request, int $id)
    {
        $display = $this->resolveAuthorizedDisplay($request, $id);
        $settings = DB::table('display_alert_settings')->where('display_id', $display->id)->first();
        $state = DB::table('display_sync_states')->where('display_id', $display->id)->first();
        return response()->json([
            'limit' => $settings?->luminance_limit,
            'unit' => $settings?->luminance_unit,
            'evidence' => $settings?->luminance_limit !== null
                ? json_decode($state?->luminance_evidence ?? '{"state":"pending"}', true)
                : ['state' => 'disabled'],
        ]);
    }

    public function save(Request $request, int $id)
    {
        $display = $this->resolveAuthorizedDisplay($request, $id, true);
        abort_if($display->deleted_at || $display->workstation?->deleted_at, 404);
        $settings = app(DisplayLuminanceSettings::class);
        $values = $settings->validated($request->only('limit', 'unit'));
        $settings->save($display, $values);
        return response()->json(['success' => true, 'message' => $values['limit'] === null
            ? 'Luminance alerts disabled for this display.'
            : 'Limit saved for this display. It applies to new measurements; no historical emails were sent.']);
    }
}
