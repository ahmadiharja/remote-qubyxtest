<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WorkstationController extends Controller
{
    protected function workstation_can_manage(?string $role): bool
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

            if ((int) $history->result === 2) {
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

    protected function workstation_display_payload($display, array $unresolvedSummaries = [])
    {
        $preferences = $display->preferences->pluck('value', 'name');
        $manufacturer = $preferences['Manufacturer'] ?? $display->manufacturer ?? '';
        $model = $preferences['Model'] ?? $display->model ?? '';
        $serial = $preferences['SerialNumber'] ?? $display->serial ?? '';
        $label = trim(collect([$manufacturer, $model])->filter()->implode(' '));
        $name = $label;
        if ($serial) {
            $name .= ' (' . $serial . ')';
        }

        $summary = $unresolvedSummaries[(int) $display->id] ?? null;
        $hasUnresolvedFailure = $summary !== null;
        $currentFailed = (int) $display->status !== 1;
        $unresolvedCount = (int) ($summary['unresolved_tests_count'] ?? 0);
        $latestFailedName = trim((string) ($summary['latest_failed_history_name'] ?? ''));

        if ($currentFailed && $latestFailedName !== '') {
            $attentionText = __('Current failed test: :test', ['test' => $latestFailedName]);
        } elseif ($currentFailed) {
            $attentionText = __('Display needs attention');
        } elseif ($hasUnresolvedFailure && $latestFailedName !== '') {
            $attentionText = __('Past issue: :test', ['test' => $latestFailedName]);
        } elseif ($hasUnresolvedFailure) {
            $attentionText = __('Past issue on record');
        } else {
            $attentionText = __('Healthy');
        }

        if (($currentFailed || $hasUnresolvedFailure) && $latestFailedName !== '' && $unresolvedCount > 1) {
            $attentionText .= ' ' . __('(+:count more)', ['count' => $unresolvedCount - 1]);
        }

        return [
            'id' => $display->id,
            'name' => trim($name) ?: ($display->treetext ?: ('Display #' . $display->id)),
            'label' => $label ?: ($display->treetext ?: ('Display #' . $display->id)),
            'serial' => $serial ?: null,
            'model' => $model ?: '-',
            'statusLabel' => $currentFailed ? 'Needs Attention' : ($hasUnresolvedFailure ? 'Past Issue' : 'Healthy'),
            'statusTone' => $currentFailed ? 'danger' : ($hasUnresolvedFailure ? 'warning' : 'success'),
            'attentionText' => $attentionText,
            'attentionMode' => $currentFailed ? 'current_issue' : ($hasUnresolvedFailure ? 'past_issue' : 'healthy'),
            'hasUnresolvedFailure' => $hasUnresolvedFailure,
            'hasPastIssue' => $hasUnresolvedFailure,
            'pastIssueText' => $hasUnresolvedFailure ? $attentionText : null,
            'unresolvedTestsCount' => $unresolvedCount,
            'latestFailedHistoryName' => $latestFailedName ?: null,
            'connectedLabel' => 'Online',
        ];
    }

    protected function workstation_modal_guard(Request $request, $id)
    {
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $user = $scope->user();
        $userRole = $scope->isSuper() ? 'super' : ($scope->canWrite() ? 'admin' : 'user');
        $workstation = $scope->requireWorkstation($id)->load(['workgroup.facility', 'displays' => fn ($q) => $q->whereNull('displays.deleted_at')->with('preferences')]);
        $facility = $workstation->workgroup->facility;

        return [$workstation, $user, $userRole, $facility];
    }

    public function api_workstation_modal(Request $request, $id)
    {
        [$workstation, $user, $userRole, $facility] = $this->workstation_modal_guard($request, $id);
        $siblingWorkstationModels = optional($workstation->workgroup)->workstations()
            ->with(['displays' => fn ($q) => $q->whereNull('displays.deleted_at')->with('preferences')])
            ->get()
            ->sortBy('name')
            ->values();

        $displayIds = $siblingWorkstationModels
            ->flatMap(fn ($item) => $item->displays->pluck('id'))
            ->merge($workstation->displays->pluck('id'))
            ->map(fn ($item) => (int) $item)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $unresolvedSummaries = $this->unresolved_failed_display_summaries($displayIds);

        $displays = $workstation->displays
            ->sortBy(function ($display) {
                return $display->treetext ?: ('Display #' . $display->id);
            })
            ->values()
            ->map(fn ($display) => $this->workstation_display_payload($display, $unresolvedSummaries));

        $siblingWorkstations = $siblingWorkstationModels
            ->map(function ($sibling) use ($workstation, $unresolvedSummaries) {
                $siblingDisplays = $sibling->displays
                    ->sortBy(function ($display) {
                        return $display->treetext ?: ('Display #' . $display->id);
                    })
                    ->values()
                    ->map(fn ($display) => $this->workstation_display_payload($display, $unresolvedSummaries));

                $currentIssueCount = $siblingDisplays->where('statusTone', 'danger')->count();
                $pastIssueCount = $siblingDisplays->filter(fn ($display) => ($display['statusTone'] ?? '') === 'success' && !empty($display['hasPastIssue']))->count();

                return [
                    'id' => $sibling->id,
                    'name' => $sibling->name ?: ('Workstation #' . $sibling->id),
                    'active' => (int) $sibling->id === (int) $workstation->id,
                    'healthyCount' => $siblingDisplays->where('statusTone', 'success')->count(),
                    'attentionCount' => $currentIssueCount,
                    'currentIssueCount' => $currentIssueCount,
                    'pastIssueCount' => $pastIssueCount,
                    'displayCount' => $siblingDisplays->count(),
                    'displays' => $siblingDisplays->values(),
                ];
            });

        $facilityOptions = \App\Models\Facility::query()
            ->when($userRole !== 'super', fn ($query) => $query->where('id', optional($user)->facility_id))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name ?: ('Facility #' . $item->id),
            ])
            ->values();

        $workgroupsByFacility = \App\Models\Workgroup::query()->whereNull('workgroups.deleted_at')
            ->when($userRole !== 'super', fn ($query) => $query->where('facility_id', optional($user)->facility_id))
            ->orderBy('name')
            ->get(['id', 'name', 'facility_id'])
            ->groupBy('facility_id')
            ->map(fn ($items) => $items->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name ?: ('Workgroup #' . $item->id),
                'facility_id' => $item->facility_id,
            ])->values())
            ->toArray();

        return response()->json([
            'id' => $workstation->id,
            'name' => $workstation->name ?: ('Workstation #' . $workstation->id),
            'permissions' => [
                'edit' => $this->workstation_can_manage($userRole),
                'delete' => $this->workstation_can_manage($userRole),
                'changeWorkgroup' => $this->workstation_can_manage($userRole),
                'changeFacility' => $userRole === 'super',
            ],
            'workgroup' => [
                'id' => optional($workstation->workgroup)->id,
                'name' => optional($workstation->workgroup)->name ?: '-',
            ],
            'facility' => [
                'id' => optional($facility)->id,
                'name' => optional($facility)->name ?: '-',
            ],
            'lastConnected' => $workstation->last_connected ?: '-',
            'clientVersion' => $workstation->client_version ?: '-',
            'clientInfo' => app(\App\Services\Operations\NativeClientInformation::class)->forWorkstation($workstation),
            'displays' => $displays,
            'settings' => [
                'name' => $workstation->name ?: '',
                'facility_id' => optional($facility)->id,
                'workgroup_id' => optional($workstation->workgroup)->id,
                'facilities' => $facilityOptions,
                'workgroupsByFacility' => $workgroupsByFacility,
            ],
            'structure' => [
                'facility' => [
                    'id' => optional($facility)->id,
                    'name' => optional($facility)->name ?: '-',
                ],
                'workgroup' => [
                    'id' => optional($workstation->workgroup)->id,
                    'name' => optional($workstation->workgroup)->name ?: '-',
                ],
                'workstation' => [
                    'id' => $workstation->id,
                    'name' => $workstation->name ?: ('Workstation #' . $workstation->id),
                ],
                'workstations' => $siblingWorkstations,
            ],
        ]);
    }

    public function workstation_move_options(Request $request, $id)
    {
        [$workstation, $user, $userRole, $facility] = $this->workstation_modal_guard($request, $id);

        $facilities = \App\Models\Facility::query()
            ->where('id', optional($facility)->id)
            ->get(['id', 'name'])
            ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name])
            ->values();

        $workgroups = \App\Models\Workgroup::query()->whereNull('workgroups.deleted_at')->whereNull('workgroups.deleted_at')
            ->where('facility_id', optional($facility)->id)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name])
            ->values();

        return response()->json([
            'facilities' => $facilities,
            'workgroups' => $workgroups,
            'current' => [
                'facilityId' => optional($facility)->id,
                'workgroupId' => optional($workstation->workgroup)->id,
            ],
        ]);
    }

    public function workstation_move_workgroups(Request $request, $facilityId)
    {
        $userId = $request->session()->get('id');
        $user = \App\Models\User::find($userId);
        $userRole = $request->session()->get('role');

        if ($userRole !== 'super' && (int) $facilityId !== (int) optional($user)->facility_id) {
            abort(404);
        }

        return response()->json(
            \App\Models\Workgroup::query()->whereNull('workgroups.deleted_at')->whereNull('workgroups.deleted_at')
                ->where('facility_id', $facilityId)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name])
                ->values()
        );
    }

    public function move_workstation_modal(Request $request, $id)
    {
        [$workstation, $user, $userRole, $currentFacility] = $this->workstation_modal_guard($request, $id);
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $scope->requireWorkstation((int) $workstation->id);

        if (!$this->workstation_can_manage($userRole)) {
            return response()->json(['message' => 'You are not allowed to move this workstation.'], 403);
        }

        $validated = $request->validate([
            'workgroup_id' => ['required', 'integer', 'exists:workgroups,id'],
        ]);

        $workgroup = \App\Models\Workgroup::with('facility')->whereNull('workgroups.deleted_at')->findOrFail($validated['workgroup_id']);
        if ((int) $workgroup->facility_id !== (int) optional($currentFacility)->id) {
            return response()->json([
                'success' => false,
                'message' => 'Workstation can only be moved to a workgroup inside the same facility.',
            ], 422);
        }

        if ($userRole !== 'super' && (int) $workgroup->facility_id !== (int) optional($user)->facility_id) {
            abort(404);
        }

        if ((int) $workstation->workgroup_id === (int) $workgroup->id) {
            return response()->json([
                'success' => false,
                'message' => 'This workstation is already in the selected workgroup.',
            ], 422);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($scope, $workstation, $workgroup) {
            \Illuminate\Support\Facades\DB::table('facilities')->where('id', $workgroup->facility_id)->lockForUpdate()->first();
            $locked = \App\Models\Workstation::query()->whereKey($workstation->id)->lockForUpdate()->firstOrFail();
            $current = $scope->requireWorkstation((int) $locked->id, (int) $workgroup->facility_id);
            $target = $scope->requireWorkgroup((int) $workgroup->id, (int) $workgroup->facility_id);
            abort_if((int) $current->workgroup_id === (int) $target->id, 422, 'Workstation is already in this workgroup.');
            $locked->workgroup_id = $target->id;
            $locked->workgroup_managed_by_server = true;
            $locked->save();
            app(\App\Services\Operations\NativePolicyMaterializer::class)
                ->reconcileWorkstation((int) $locked->id, 'workstation_move');
            app(\App\Services\Operations\EventRecorder::class)->record((int) $workgroup->facility_id,
                (int) $scope->user()->id, 'web', 'workstation.moved', 'workstation', (int) $locked->id,
                'Workstation moved between workgroups', ['workstation_id' => (int) $locked->id,
                    'workgroup_id' => (int) $target->id, 'facility_id' => (int) $workgroup->facility_id]);
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Workstation moved successfully.',
            'workgroup' => [
                'id' => $workgroup->id,
                'name' => $workgroup->name,
            ],
            'facility' => [
                'id' => optional($workgroup->facility)->id,
                'name' => optional($workgroup->facility)->name,
            ],
        ]);
    }

    public function workstations(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role = $request->session()->get('role');
        
        /*$workgroups_ids=\App\Models\Workgroup::where('user_id', $user_id)->pluck('id');
        $total_workstations=\App\Models\Workstation::whereIn('workgroup_id', $workgroups_ids)->count();
        
        $workstations=array(); $i=0;
        $row=\App\Models\Workstation::whereIn('workgroup_id', $workgroups_ids)->get();
        foreach($row as $r){
            $workstations[$i]['item']=$r;
            
            $row2=\App\Models\Workgroup::where('id', $r->workgroup_id)->select('facility_id', 'name')->first();
            $workstations[$i]['workgroup']=$row2;
            
            $row2=\App\Models\Facility::where('id', $workstations[$i]['workgroup']->facility_id)->pluck('name');
            $workstations[$i]['facility']=$row2;
            
            $i++;
        }*/

        if ($request->isMethod('post') && $request->input('id') != '')
        {
            $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
            $scope->authorizeWrite();
            if (!$this->workstation_can_manage($role)) {
                abort(403);
            }

            $id=(string) $request->input('id');
            if ($id === '0') {
                $message = 'Workstations are provisioned automatically by the client application.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => 0, 'message' => $message], 422);
                }

                return back()->with('error', $message);
            }

            $validator = Validator::make($request->all(), [
                'name' => ['required', 'string', 'max:255'],
                'workgroup_id' => ['required', 'integer', 'exists:workgroups,id'],
            ]);

            if ($validator->fails()) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => 0,
                        'message' => $validator->errors()->first(),
                        'errors' => $validator->errors(),
                    ], 422);
                }

                return back()->withErrors($validator)->withInput();
            }

            $validated = $validator->validated();

            $item = $scope->requireWorkstation($id);
            $targetWorkgroup = $scope->requireWorkgroup($validated['workgroup_id']);
            $oldFacilityId = (int) $item->workgroup->facility_id;
            $item = \Illuminate\Support\Facades\DB::transaction(function () use ($scope, $item, $targetWorkgroup, $validated, $oldFacilityId) {
                $facilityIds = array_unique([$oldFacilityId, (int) $targetWorkgroup->facility_id]);
                sort($facilityIds);
                foreach ($facilityIds as $facilityId) {
                    \Illuminate\Support\Facades\DB::table('facilities')->where('id', $facilityId)->lockForUpdate()->first();
                }
                $locked = \App\Models\Workstation::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
                $current = $scope->requireWorkstation((int) $locked->id);
                abort_unless((int) $current->workgroup->facility_id === $oldFacilityId, 409, 'Workstation moved. Reload before editing.');
                $target = $scope->requireWorkgroup((int) $targetWorkgroup->id);
                $changedGroup = (int) $locked->workgroup_id !== (int) $target->id;
                $locked->name = $validated['name'];
                $locked->user_id = $scope->user()->id;
                if ($changedGroup) $locked->workgroup_managed_by_server = true;
                $locked->workgroup_id = $target->id;
                $locked->updated_at = now();
                $locked->save();
                if ($changedGroup) {
                    app(\App\Services\Operations\NativePolicyMaterializer::class)
                        ->reconcileWorkstation((int) $locked->id, 'workstation_edit_move');
                    foreach ($facilityIds as $facilityId) {
                        app(\App\Services\Operations\EventRecorder::class)->record((int) $facilityId,
                            (int) $scope->user()->id, 'web', 'workstation.moved', 'workstation', (int) $locked->id,
                            'Workstation group changed', ['workstation_id' => (int) $locked->id,
                                'workgroup_id' => (int) $target->id, 'facility_id' => (int) $target->facility_id]);
                    }
                }
                return $locked;
            }, 3);
            $request->session()->flash('success', 'Workstation updated successfully!');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => 1,
                    'message' => 'Workstation updated successfully.',
                    'id' => $item->id,
                ]);
            }

            return redirect()->route('workstations.management');
        }

        $workgroup_id = request('workgroup_id')?request('workgroup_id'):'';
        $items = \App\Models\Workstation::with('workgroup.facility');

        $items->when($workgroup_id, function($q) use ($workgroup_id) {
            return $q->where('workgroup_id','=',$workgroup_id);
        });
        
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

        return view('workstations.workstations', [
            'title' => 'Workstations',
            'filters' => [
                'canChooseFacility' => $role === 'super',
                'facilities' => $facilities->map(fn ($facility) => [
                    'id' => $facility->id,
                    'name' => $facility->name,
                ])->values(),
                'workgroupsByFacility' => $workgroupsByFacility,
                'selectedFacilityId' => $role === 'super'
                    ? (string) $request->get('facility_id', '')
                    : (string) $user->facility_id,
                'selectedWorkgroupId' => (string) $request->get('workgroup_id', ''),
            ],
        ]);
    }

    public function form(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role = $request->session()->get('role');

        if (!$this->workstation_can_manage($role)) {
            abort(403);
        }

        $data=array();
        $id=(string) $request->input('id');
        if ($id === '0') {
            return response()->json([
                'success' => 0,
                'message' => 'Workstations are provisioned automatically by the client application.',
            ], 422);
        }
        $isSuper = $user->hasRole('super');

        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $facility_id = $request->filled('facility_id')
            ? $scope->requireFacility($request->input('facility_id'))->id
            : $user->facility_id;

        if($isSuper)
        $workgroups = \App\Models\Workgroup::with('facility')->pluck('name', 'id')->toArray();
        else
        $workgroups = \App\Models\Workgroup::with('facility')->where('facility_id', $facility_id)->pluck('name', 'id')->toArray();

        $item = \App\Models\Workstation::find($id);
        if ($id && $id !== '0') {
            if (!$item) {
                abort(404);
            }
            $currentFacilityId = optional(optional($item->workgroup)->facility)->id;
            if ($role !== 'super' && (int) $currentFacilityId !== (int) $user->facility_id) {
                abort(404);
            }
        }
        
        $facilities = \App\Models\Facility::when(!$isSuper, function ($q) use ($user) {
            return $q->where('id', $user->facility_id);
        })->orderBy('id')->pluck('name', 'id')->toArray();

        if (!$item) {
            abort(404);
        }

        $data['success']=1;
        $data['content']=view('workstations.form')->with('item', $item)->with('facilities', $facilities)->with('workgroups', $workgroups)->render();

        return response()->json($data);
    }

    public function delete_workstation(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role = $request->session()->get('role');

        if (!$this->workstation_can_manage($role)) {
            return response()->json(['success' => 0, 'msg' => 'You are not allowed to delete this workstation.'], 403);
        }

        $data=array();
        $data['success']=0;
        $data['msg']='';
        $id=$request->input('id');

        $item = \App\Models\Workstation::findOrFail($id);
        $currentFacilityId = optional(optional($item->workgroup)->facility)->id;
        if ($role !== 'super' && (int) $currentFacilityId !== (int) optional($user)->facility_id) {
            return response()->json(['success' => 0, 'msg' => 'Workstation not found.'], 404);
        }
        app(\App\Services\EntityArchiveService::class)->archiveWorkstation((int) $item->id);

        $data['msg']='Workstation deleted successfully!';
        $data['success']=1;

        return response()->json($data);
    }
    
    public function workstations_info(Request $request, $id)
    {
        [$item] = $this->workstation_modal_guard($request, $id);

        return view('workstations.information', ['title'=> 'Workstation Information', 'item' => $item,
            'clientInfo' => app(\App\Services\Operations\NativeClientInformation::class)->forWorkstation($item)]);
    }
}
