<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class WorkgroupController extends Controller
{
    protected function validateWorkgroupPhoneInput(Request $request): void
    {
        if (!$request->has('phone_local')) {
            return;
        }

        $request->validate([
            'phone_local' => ['nullable', 'string', 'regex:/^[0-9]{1,10}$/'],
        ], [
            'phone_local.regex' => 'Phone number must contain digits only and must not exceed 10 digits.',
        ]);
    }

    protected function normalizeWorkgroupPhone(Request $request): ?string
    {
        if (!$request->has('phone_country_code') && !$request->has('phone_local')) {
            return trim((string) $request->input('phone')) === '+1' ? '' : $request->input('phone');
        }

        $countryCode = preg_replace('/[^0-9+]/', '', (string) $request->input('phone_country_code', ''));
        $localNumber = preg_replace('/\D+/', '', (string) $request->input('phone_local', ''));
        $localNumber = ltrim($localNumber, '0');

        if ($localNumber === '') {
            return '';
        }

        if ($countryCode !== '' && !str_starts_with($countryCode, '+')) {
            $countryCode = '+' . $countryCode;
        }

        return trim($countryCode . $localNumber);
    }

    protected function normalizeWorkgroupName(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($name)));
    }

    protected function workgroupNameExistsInFacility(string $name, int $facilityId, int $exceptId = 0): bool
    {
        $normalized = $this->normalizeWorkgroupName($name);

        return \App\Models\Workgroup::query()->whereNull('workgroups.deleted_at')
            ->where('facility_id', $facilityId)
            ->when($exceptId > 0, fn ($query) => $query->where('id', '!=', $exceptId))
            ->get(['name'])
            ->contains(fn ($workgroup) => $this->normalizeWorkgroupName((string) $workgroup->name) === $normalized);
    }

    protected function resolveFacilityIdFromLookup(Request $request): void
    {
        $lookup = trim((string) $request->input('facility_lookup', ''));
        if ($lookup === '') {
            return;
        }

        if (preg_match('/#(\d+)\)?$/', $lookup, $matches)) {
            $request->merge(['facility_id' => (int) $matches[1]]);
            return;
        }

        if (ctype_digit($lookup)) {
            $request->merge(['facility_id' => (int) $lookup]);
            return;
        }

        $facilityId = \App\Models\Facility::where('name', $lookup)->value('id');
        if ($facilityId) {
            $request->merge(['facility_id' => (int) $facilityId]);
        }
    }

    protected function workgroup_can_manage(?string $role): bool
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

    protected function workgroup_modal_guard(Request $request, $id)
    {
        $userId = $request->session()->get('id');
        $user = \App\Models\User::find($userId);
        $userRole = $request->session()->get('role');

        $workgroup = \App\Models\Workgroup::with('facility')->whereNull('workgroups.deleted_at')->whereNull('workgroups.deleted_at')->findOrFail($id);

        if ($userRole !== 'super' && (!$user || (int) $workgroup->facility_id !== (int) $user->facility_id)) {
            abort(404);
        }

        return [$workgroup, $user, $userRole];
    }

    public function api_workgroup_modal(Request $request, $id)
    {
        [$workgroup, $user, $userRole] = $this->workgroup_modal_guard($request, $id);
        $includeStructure = $request->boolean('include_structure', false);
        $workstationPage = max(1, (int) $request->query('ws_page', 1));
        $workstationLimit = (int) $request->query('ws_limit', 24);
        $workstationLimit = min(120, max(12, $workstationLimit));
        $workstationSearch = trim(mb_substr((string) $request->query('ws_search', ''), 0, 80));
        $workstationStatus = in_array($request->query('ws_status'), ['issues', 'healthy'], true) ? $request->query('ws_status') : 'all';
        $hasClientVersion = Schema::hasColumn('workstations', 'client_version');
        $userScope = $userRole === 'super'
            ? 'super'
            : ('facility-' . (int) optional($user)->facility_id);
        $cacheVersionKey = 'wg_modal_version_' . (int) $workgroup->id;
        $cacheVersion = (int) Cache::get($cacheVersionKey, 1);
        $cacheKey = implode(':', [
            'wg-modal-active-v3',
            (int) $workgroup->id,
            $userScope,
            $includeStructure ? 'structure' : 'lite',
            'p' . $workstationPage,
            'l' . $workstationLimit,
            's' . md5($workstationSearch),
            'status-' . $workstationStatus,
            'v' . $cacheVersion,
        ]);

        return Cache::remember($cacheKey, now()->addSeconds(45), function () use (
            $workgroup,
            $userRole,
            $user,
            $includeStructure,
            $workstationPage,
            $workstationLimit,
            $workstationSearch,
            $workstationStatus,
            $hasClientVersion
        ) {

            $facilityOptions = \App\Models\Facility::query()
                ->when($userRole !== 'super', function ($query) use ($user) {
                    return $query->where('id', $user->facility_id);
                })
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name])
                ->values();

            $workstationTotal = \App\Models\Workstation::query()
                ->where('workgroup_id', $workgroup->id)->whereNull('workstations.deleted_at')
                ->count();

            $displayAggregates = DB::table('displays')->whereNull('displays.deleted_at')
                ->selectRaw('workstation_id')
                ->selectRaw('COUNT(*) as display_count')
                ->selectRaw('SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as healthy_count')
                ->selectRaw('SUM(CASE WHEN status != 1 THEN 1 ELSE 0 END) as attention_count')
                ->groupBy('workstation_id');

            $filteredWorkstations = DB::table('workstations as ws')
                ->leftJoinSub($displayAggregates, 'da', function ($join) {
                    $join->on('da.workstation_id', '=', 'ws.id');
                })
                ->where('ws.workgroup_id', $workgroup->id)->whereNull('ws.deleted_at')
                ->when($workstationSearch !== '', fn ($query) => $query->where('ws.name', 'like', '%' . $workstationSearch . '%'))
                ->when($workstationStatus === 'issues', fn ($query) => $query->whereRaw('COALESCE(da.attention_count, 0) > 0'))
                ->when($workstationStatus === 'healthy', fn ($query) => $query->whereRaw('COALESCE(da.attention_count, 0) = 0'));

            $workstationFilteredTotal = (clone $filteredWorkstations)->count('ws.id');

            $workstationRows = $filteredWorkstations
                ->orderBy('ws.name')
                ->forPage($workstationPage, $workstationLimit)
                ->get(array_filter([
                    'ws.id',
                    'ws.name',
                    'ws.last_connected',
                    $hasClientVersion ? 'ws.client_version' : null,
                    DB::raw('COALESCE(da.display_count, 0) as display_count'),
                    DB::raw('COALESCE(da.healthy_count, 0) as healthy_count'),
                    DB::raw('COALESCE(da.attention_count, 0) as attention_count'),
                ]));

            $workstationIds = $workstationRows->pluck('id')->map(fn ($id) => (int) $id)->filter()->values();
            $workstationDisplayRows = $workstationIds->isEmpty()
                ? collect()
                : \App\Models\Display::query()->whereNull('displays.deleted_at')->whereIn('workstation_id', $workstationIds->all())->get(['id', 'workstation_id', 'status']);
            $workstationUnresolvedSummaries = $this->unresolved_failed_display_summaries($workstationDisplayRows->pluck('id')->all());
            $workstationPastIssueCounts = $workstationDisplayRows
                ->filter(fn ($display) => (int) $display->status === 1 && isset($workstationUnresolvedSummaries[(int) $display->id]))
                ->groupBy(fn ($display) => (int) $display->workstation_id)
                ->map(fn ($group) => $group->count())
                ->all();

            $workstations = $workstationRows
                ->map(function ($workstation) use ($workstationPastIssueCounts) {
                    return [
                        'id' => (int) $workstation->id,
                        'name' => $workstation->name ?: ('Workstation #' . $workstation->id),
                        'lastConnected' => $workstation->last_connected ? \Carbon\Carbon::parse($workstation->last_connected, 'UTC')->setTimezone(\App\Support\ViewerClock::timezone())->format('d M Y H:i') : '-',
                        'clientVersion' => $workstation->client_version ?? '-',
                        'displayCount' => (int) ($workstation->display_count ?? 0),
                        'healthyCount' => (int) ($workstation->healthy_count ?? 0),
                        'attentionCount' => (int) ($workstation->attention_count ?? 0),
                        'currentIssueCount' => (int) ($workstation->attention_count ?? 0),
                        'pastIssueCount' => (int) ($workstationPastIssueCounts[(int) $workstation->id] ?? 0),
                    ];
                })
                ->values();

            $siblingWorkgroups = collect();
            if ($includeStructure) {
                $siblingWorkgroupRows = \App\Models\Workgroup::with([
                    'workstations.displays' => fn ($q) => $q->whereNull('displays.deleted_at'),
                ])
                    ->where('facility_id', $workgroup->facility_id)->whereNull('workgroups.deleted_at')
                    ->orderBy('name')
                    ->get();

                $structureUnresolvedSummaries = $this->unresolved_failed_display_summaries(
                    $siblingWorkgroupRows
                        ->flatMap(fn ($item) => $item->workstations)
                        ->flatMap(fn ($item) => $item->displays)
                        ->pluck('id')
                        ->all()
                );

                $siblingWorkgroups = $siblingWorkgroupRows
                    ->map(function ($sibling) use ($workgroup, $structureUnresolvedSummaries) {
                        $workstations = $sibling->workstations;
                        $displays = $workstations->flatMap(function ($workstation) {
                            return $workstation->displays;
                        })->values();
                        $currentIssueCount = $displays->where('status', '!=', 1)->count();
                        $pastIssueCount = $displays->filter(fn ($display) => (int) $display->status === 1 && isset($structureUnresolvedSummaries[(int) $display->id]))->count();

                    return [
                        'id' => $sibling->id,
                        'name' => $sibling->name ?: ('Workgroup #' . $sibling->id),
                        'active' => (int) $sibling->id === (int) $workgroup->id,
                        'workstationCount' => $workstations->count(),
                        'displayCount' => $displays->count(),
                        'healthyCount' => $displays->where('status', 1)->count(),
                        'attentionCount' => $currentIssueCount,
                        'currentIssueCount' => $currentIssueCount,
                        'pastIssueCount' => $pastIssueCount,
                        'workstations' => $workstations
                            ->sortBy('name')
                            ->values()
                            ->map(function ($workstation) use ($structureUnresolvedSummaries) {
                                $displays = $workstation->displays->values();
                                $currentIssueCount = $displays->where('status', '!=', 1)->count();
                                $pastIssueCount = $displays->filter(fn ($display) => (int) $display->status === 1 && isset($structureUnresolvedSummaries[(int) $display->id]))->count();

                                return [
                                    'id' => $workstation->id,
                                    'name' => $workstation->name ?: ('Workstation #' . $workstation->id),
                                    'active' => false,
                                    'displayCount' => $displays->count(),
                                    'healthyCount' => $displays->where('status', 1)->count(),
                                    'attentionCount' => $currentIssueCount,
                                    'currentIssueCount' => $currentIssueCount,
                                    'pastIssueCount' => $pastIssueCount,
                                    'displays' => $displays->map(function ($display) use ($structureUnresolvedSummaries) {
                                        $currentFailed = (int) $display->status !== 1;
                                        $hasPastIssue = !$currentFailed && isset($structureUnresolvedSummaries[(int) $display->id]);
                                        return [
                                            'id' => $display->id,
                                            'name' => $display->treetext ?: ('Display #' . $display->id),
                                            'statusTone' => $currentFailed ? 'danger' : ($hasPastIssue ? 'warning' : 'success'),
                                            'statusLabel' => $currentFailed ? 'Needs Attention' : ($hasPastIssue ? 'Past Issue' : 'Healthy'),
                                            'connectedLabel' => 'Online',
                                        ];
                                    })->values(),
                                ];
                            }),
                    ];
                    })
                    ->values();
            }

            $displayStats = \App\Models\Display::query()->whereNull('displays.deleted_at')
                ->whereIn('workstation_id', function ($query) use ($workgroup) {
                    $query->select('id')
                        ->from('workstations')
                        ->where('workgroup_id', $workgroup->id)->whereNull('workstations.deleted_at');
                })
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as healthy')
                ->selectRaw('SUM(CASE WHEN status != 1 THEN 1 ELSE 0 END) as attention')
                ->first();

            $displayCount = (int) ($displayStats->total ?? 0);
            $healthyCount = (int) ($displayStats->healthy ?? 0);
            $attentionCount = (int) ($displayStats->attention ?? 0);

            return [
                'id' => $workgroup->id,
                'name' => $workgroup->name ?: ('Workgroup #' . $workgroup->id),
                'address' => $workgroup->address ?: '-',
                'phone' => \App\Models\Workgroup::displayPhone($workgroup->phone),
                'facility' => [
                    'id' => optional($workgroup->facility)->id,
                    'name' => optional($workgroup->facility)->name ?: '-',
                ],
                'permissions' => [
                    'changeFacility' => $userRole === 'super',
                    'edit' => $this->workgroup_can_manage($userRole),
                    'delete' => $this->workgroup_can_manage($userRole),
                ],
                'summary' => [
                    'workstationCount' => $workstationTotal,
                    'displayCount' => $displayCount,
                    'healthyCount' => $healthyCount,
                    'attentionCount' => $attentionCount,
                ],
                'settings' => [
                    'name' => $workgroup->name ?: '',
                    'address' => $workgroup->address ?: '',
                    'phone' => $workgroup->phone ?: '',
                    'facility_id' => optional($workgroup->facility)->id ? (string) optional($workgroup->facility)->id : '',
                    'facilities' => $facilityOptions,
                ],
                'workstations' => $workstations,
                'workstationsMeta' => [
                    'page' => $workstationPage,
                    'limit' => $workstationLimit,
                    'total' => $workstationFilteredTotal,
                    'hasMore' => ($workstationPage * $workstationLimit) < $workstationFilteredTotal,
                ],
                'structure' => [
                    'facility' => [
                        'id' => optional($workgroup->facility)->id,
                        'name' => optional($workgroup->facility)->name ?: '-',
                    ],
                    'workgroup' => [
                        'id' => $workgroup->id,
                        'name' => $workgroup->name ?: ('Workgroup #' . $workgroup->id),
                    ],
                    'workgroups' => $siblingWorkgroups,
                    'lazy' => !$includeStructure,
                ],
            ];
        });
    }

    public function save_workgroup_modal(Request $request, $id)
    {
        [$workgroup, $user, $userRole] = $this->workgroup_modal_guard($request, $id);

        if (!$this->workgroup_can_manage($userRole)) {
            return response()->json(['message' => 'You are not allowed to edit this workgroup.'], 403);
        }

        $this->validateWorkgroupPhoneInput($request);
        $request->merge(['phone' => $this->normalizeWorkgroupPhone($request)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9\s._,\'()\/-]*$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^\+?[0-9]{0,20}$/'],
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
        ], [
            'name.regex' => 'Workgroup Name may only contain letters, numbers, spaces, and basic punctuation.',
            'phone.regex' => 'Phone number may contain a country code and up to 20 digits.',
        ]);

        $targetFacilityId = $userRole === 'super' && !empty($validated['facility_id'])
            ? (int) $validated['facility_id']
            : (int) $workgroup->facility_id;

        if ($this->workgroupNameExistsInFacility($validated['name'], $targetFacilityId, (int) $workgroup->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Workgroup Name must be unique within the selected facility.',
                'errors' => ['name' => ['Workgroup Name must be unique within the selected facility.']],
            ], 422);
        }

        $workgroup->name = $validated['name'];
        $workgroup->address = $validated['address'] ?? '';
        $workgroup->phone = $validated['phone'] ?? '';

        if ($userRole === 'super') {
            $workgroup->facility_id = $targetFacilityId;
        }

        $workgroup->save();

        Cache::increment('wg_modal_version_' . (int) $workgroup->id);

        return response()->json([
            'success' => true,
            'message' => 'Workgroup updated successfully.',
        ]);
    }

    public function workgroups(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role = $request->session()->get('role');

        $facility_ids=\App\Models\Facility::where('user_id', $user_id)->pluck('id');
        $total_workgroups=\App\Models\Workgroup::whereIn('facility_id', $facility_ids)->count();

        if ($request->isMethod('post') && $request->input('id') != '')
        {
            if (!$this->workgroup_can_manage($role)) {
                abort(403);
            }

            $this->resolveFacilityIdFromLookup($request);
            $this->validateWorkgroupPhoneInput($request);
            $request->merge(['phone' => $this->normalizeWorkgroupPhone($request)]);

            $validator = Validator::make($request->all(), [
                'name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9\s._,\'()\/-]*$/'],
                'address' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'regex:/^\+?[0-9]{0,20}$/'],
                'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            ], [
                'name.regex' => 'Workgroup Name may only contain letters, numbers, spaces, and basic punctuation.',
                'phone.regex' => 'Phone number may contain a country code and up to 20 digits.',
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

            $id=$request->input('id');
            if($id=='0')
            {
                $item = new \App\Models\Workgroup();
                $item->created_at=NOW();
                $request->session()->flash('success', 'Workgroup created successfully!');
                if ($role !== 'super') {
                    $requestFacilityId = (int) $validated['facility_id'];
                    if ($requestFacilityId !== (int) $user->facility_id) {
                        abort(403);
                    }
                }
            }
            elseif($id!='0')
            {
                $item = \App\Models\Workgroup::find($id);
                if (!$item) {
                    abort(404);
                }
                if ($role !== 'super' && (int) $item->facility_id !== (int) $user->facility_id) {
                    abort(404);
                }
                $item->updated_at=NOW();
                $request->session()->flash('success', 'Workgroup updated successfully!');
            }

                $targetFacilityId = $role === 'super'
                    ? (int) $validated['facility_id']
                    : (int) $user->facility_id;
                if ($targetFacilityId <= 0 || !\App\Models\Facility::where('id', $targetFacilityId)->exists()) {
                    abort(422);
                }

                if ($this->workgroupNameExistsInFacility($validated['name'], $targetFacilityId, (int) ($item->id ?? 0))) {
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'success' => 0,
                            'message' => 'Workgroup Name must be unique within the selected facility.',
                            'errors' => ['name' => ['Workgroup Name must be unique within the selected facility.']],
                        ], 422);
                    }

                    return back()->withErrors(['name' => 'Workgroup Name must be unique within the selected facility.'])->withInput();
                }

                $item->name = $validated['name'];
                $item->address = $validated['address'] ?? '';
                //$item->city = $request->input('city');
                //$item->state = $request->input('state');
                //$item->postcode = $request->input('postcode');
                $item->phone = $validated['phone'] ?? '';
                //$item->fax = $request->input('fax');
                $item->user_id = $user->id;
                $item->facility_id = $targetFacilityId;
                $item->save();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => 1,
                    'message' => $id == '0' ? 'Workgroup created successfully.' : 'Workgroup updated successfully.',
                    'id' => $item->id,
                ]);
            }

            return redirect()->route('workgroups.management');
        }
        
        /*$workgroups=array(); $i=0;
        $row=\App\Models\Workgroup::whereIn('facility_id', $facility_ids)->limit(5)->get();
        foreach($row as $r){
            $workgroups[$i]['item']=$r;
            
            $row2=\App\Models\facility::where('user_id', $user_id)->pluck('name');
            $workgroups[$i]['facility']=$row2;
            
            $i++;
        }*/

        //$workgroups = \App\Models\Workgroup::find($id);
        //$facilities = \App\Models\Facility::orderBy('id')->limit(5)->pluck('name','id')->toArray();

        $facilities = \App\Models\Facility::query()
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->where('id', $user->facility_id);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('workgroups.workgroups', [
            'title'=>'Workgroups',
            'filters' => [
                'canChooseFacility' => $role === 'super',
                'facilities' => $facilities->map(fn ($facility) => [
                    'id' => $facility->id,
                    'name' => $facility->name,
                ])->values(),
                'selectedFacilityId' => $role === 'super'
                    ? (string) $request->get('facility_id', '')
                    : (string) $user->facility_id,
            ],
        ]);
    }

    public function delete_workgroup(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role = $request->session()->get('role');

        if (!$this->workgroup_can_manage($role)) {
            return response()->json(['success' => 0, 'msg' => 'You are not allowed to delete this workgroup.'], 403);
        }

        $data=array();
        $data['success']=0;
        $data['msg']='';
        $id=$request->input('id');

        $item = \App\Models\Workgroup::whereNull('deleted_at')->findOrFail($id);
        if ($role !== 'super' && (int) $item->facility_id !== (int) optional($user)->facility_id) {
            return response()->json(['success' => 0, 'msg' => 'Workgroup not found.'], 404);
        }
        $fid = $item->facility_id;
        $deleted = DB::transaction(function () use ($item) {
            $locked = \App\Models\Workgroup::whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($locked->workstations()->whereNull('workstations.deleted_at')->exists()) { return false; }
            $locked->deleted_at = now();
            $locked->save();
            return true;
        });
        if (!$deleted) {
            return response()->json(['success' => 0, 'msg' => 'Record cannot be deleted because it contains active workstations.']);
        }
        $data['msg']='Workgroup deleted successfully!';
        $data['success']=1;

        return response()->json($data);
    }

    public function form(Request $request)
    {
        $user_id=$request->session()->get('id');
        $user=\App\Models\User::find($user_id);
        $role = $request->session()->get('role');

        if (!$this->workgroup_can_manage($role)) {
            abort(403);
        }

        $data=array();
        $id=$request->input('id');

        $item = \App\Models\Workgroup::whereNull('deleted_at')->find($id);
        if ($id && $id !== '0') {
            if (!$item) {
                abort(404);
            }
            if ($role !== 'super' && (int) $item->facility_id !== (int) $user->facility_id) {
                abort(404);
            }
        }
        $isSuper = $user->hasRole('super');
        $facilities = \App\Models\Facility::when(!$isSuper, function ($q) use ($user) {
            return $q->where('id', $user->facility_id);
        })->orderBy('id')->pluck('name', 'id')->toArray();

        if(!isset($item->id))
        {
            $item = \App\Models\Workgroup::limit(1)->get();
            $item->id=0;
            $item->name='';
            $item->address='';
            $item->phone='';
            $item->facility_id = $role === 'super'
                ? (int) $request->input('facility_id', 0)
                : (int) $user->facility_id;
        }

        $data['success']=1;
        $data['content']=view('workgroups.form')->with('item', $item)->with('facilities', $facilities)->render();

        return response()->json($data);
    }
    
    public function workgroups_info(Request $request, $id)
    {
        $userId = $request->session()->get('id');
        $user = \App\Models\User::find($userId);
        $role = $request->session()->get('role');
        $item = \App\Models\Workgroup::find($id);
        abort_if(!$item, 404);
        if ($role !== 'super' && (int) $item->facility_id !== (int) optional($user)->facility_id) {
            abort(404);
        }
        $facilities = \App\Models\Facility::orderBy('id')->pluck('name','id')->toArray();
      
        return view('workgroups.information', ['title' => 'Workgroup Information', 'item' => $item, 'facilities' =>$facilities]);
    }
    
    
}
