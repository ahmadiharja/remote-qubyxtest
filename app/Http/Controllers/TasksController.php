<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use \App\Models\SettingsName;
use \App\Models\Task;
use \App\Models\ScheduleType;
use \App\Models\TestPattern;
use \App\Models\TaskType;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class TasksController extends Controller
{
    public const MANUAL_CALIBRATION_TASK_TYPES = ['cal', 'awl', 'icc', 'con', 'vwl'];
    public const MANUAL_SCHEDULER_TASK_TYPES = ['mmi', 'ela', 'fbs', 'sur', 'tqq', 'dtp'];

    protected function manualTaskGroup(Request $request, ?Task $task = null, bool $lockTaskType = false): string
    {
        $request->validate(['manual_task_group' => ['nullable', Rule::in(['calibration', 'scheduler'])]]);
        // Stored task identity controls editing even when opened from another page.
        if ($task) {
            if (in_array($task->type, self::MANUAL_CALIBRATION_TASK_TYPES, true)) return 'calibration';
            if (in_array($task->type, self::MANUAL_SCHEDULER_TASK_TYPES, true)) return 'scheduler';
            return '';
        }
        if ($lockTaskType) return 'calibration';
        return (string) ($request->input('manual_task_group')
            ?: ($request->boolean('exclude_calibration_tasktype') ? 'scheduler' : ''));
    }

    protected function manualTaskTypes(string $group): array
    {
        return match ($group) {
            'calibration' => self::MANUAL_CALIBRATION_TASK_TYPES,
            'scheduler' => self::MANUAL_SCHEDULER_TASK_TYPES,
            default => [],
        };
    }

    protected function taskManager(Request $request): ?\App\Models\User
    {
        $userId = $request->session()->get('id');

        return \App\Models\User::find($userId);
    }

    protected function canManageTasks(?\App\Models\User $user): bool
    {
        return $user && $user->hasAnyRole(['super', 'admin']);
    }

    protected function taskFacilityId(\App\Models\Task $task): ?int
    {
        return optional(optional(optional(optional($task->display)->workstation)->workgroup)->facility)->id;
    }

    protected function taskTargetIsAccessible(?\App\Models\User $user, \App\Models\Task $task): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->hasRole('super')) {
            return true;
        }

        return (int) $this->taskFacilityId($task) === (int) $user->facility_id;
    }

    protected function scopedDisplayIds(Request $request, ?\App\Models\User $user): array
    {
        $displayIds = [];
        $requestedDisplays = (string) $request->input('displays', '');
        $workstationId = $request->input('workstation2');
        $workgroupId = $request->input('workgroup2');
        $requestedFacilityId = $request->input('facility2');
        $facilityId = $user && !$user->hasRole('super')
            ? $user->facility_id
            : $requestedFacilityId;

        $query = \App\Models\Display::query()
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->whereNull('displays.deleted_at')->where('displays.is_deleted',0)
            ->whereNull('workstations.deleted_at')->whereNull('workgroups.deleted_at');

        if ($requestedDisplays !== '') {
            $ids = collect(explode(';', $requestedDisplays))
                ->filter(fn ($item) => trim((string) $item) !== '')
                ->map(fn ($item) => (int) $item)
                ->values()
                ->all();

            $query->whereIn('displays.id', $ids);
        } else {
            if ($facilityId) {
                $query->where('workgroups.facility_id', '=', $facilityId);
            }

            if ($workgroupId) {
                $query->where('workgroups.id', '=', $workgroupId);
            }

            if ($workstationId) {
                $query->where('workstations.id', '=', $workstationId);
            }
        }

        if ($user && !$user->hasRole('super')) {
            $query->where('workgroups.facility_id', '=', $user->facility_id);
        }

        return $query->pluck('displays.id')->map(fn ($id) => (int) $id)->all();
    }

    protected function resolveTaskTimezone(?\App\Models\Task $task): string
    {
        return optional(optional(optional(optional($task?->display)->workstation)->workgroup)->facility)->timezone
            ?: config('app.timezone');
    }

    protected function resolveTaskFormTimezone(Request $request, ?\App\Models\User $user): string
    {
        if ($user && !$user->hasRole('super')) {
            return optional($user->facility)->timezone ?: config('app.timezone');
        }

        $requestedFacilityId = $request->input('facility2');
        if ($requestedFacilityId) {
            $timezone = \App\Models\Facility::where('id', $requestedFacilityId)->value('timezone');
            if ($timezone) {
                return $timezone;
            }
        }

        $requestedDisplays = $request->input('displays', []);
        $displayIds = collect(is_array($requestedDisplays) ? $requestedDisplays : explode(';', (string) $requestedDisplays))
            ->filter(fn ($item) => trim((string) $item) !== '')
            ->map(fn ($item) => (int) $item)
            ->values();

        if ($displayIds->isNotEmpty()) {
            $timezone = \App\Models\Display::query()
                ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
                ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
                ->whereIn('displays.id', $displayIds->all())
                ->value('facilities.timezone');

            if ($timezone) {
                return $timezone;
            }
        }

        return optional($user?->facility)->timezone ?: config('app.timezone');
    }

    protected function computeTaskNextRunTimestamp(\App\Models\Task $task): int
    {
        $timezone = $this->resolveTaskTimezone($task);
        $startDate = str_replace('.', '-', (string) $task->startdate);
        $startTime = (string) ($task->starttime ?: '00:00');

        return Carbon::createFromFormat('Y-m-d H:i', trim($startDate . ' ' . $startTime), $timezone)
            ->utc()
            ->timestamp;
    }

    protected function taskRequestWantsJson(Request $request): bool
    {
        return $request->ajax() || $request->expectsJson();
    }

    protected function taskValidationFailure(Request $request, string $message, array $errors = [], int $status = 422)
    {
        if ($this->taskRequestWantsJson($request)) {
            return response()->json([
                'success' => 0,
                'message' => $message,
                'errors' => $errors ?: ['startdate' => [$message]],
            ], $status);
        }

        return back()->withErrors($errors ?: ['startdate' => $message])->withInput();
    }

    protected function validateStartDateNotPast(Request $request, array $displayIds = [], ?\App\Models\Task $task = null): ?string
    {
        $rawDate = trim((string) $request->input('startdate', ''));
        if ($rawDate === '') {
            return null;
        }

        $normalizedDate = str_replace('.', '-', $rawDate);
        try {
            Carbon::createFromFormat('Y-m-d', $normalizedDate);
        } catch (\Throwable $e) {
            return 'Start date is invalid.';
        }

        $timezones = collect();
        if ($task) {
            $timezones->push($this->resolveTaskTimezone($task));
        }

        if (!empty($displayIds)) {
            $displayTimezones = \App\Models\Display::query()
                ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
                ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                ->join('facilities', 'facilities.id', '=', 'workgroups.facility_id')
                ->whereIn('displays.id', $displayIds)
                ->pluck('facilities.timezone');
            $timezones = $timezones->merge($displayTimezones);
        }

        $timezones = $timezones
            ->filter()
            ->unique()
            ->values();

        if ($timezones->isEmpty()) {
            $timezones->push(config('app.timezone', 'UTC'));
        }

        foreach ($timezones as $timezone) {
            $selectedDate = Carbon::createFromFormat('Y-m-d', $normalizedDate, $timezone)->startOfDay();
            $today = Carbon::now($timezone)->startOfDay();
            if ($selectedDate->lt($today)) {
                return 'Start date cannot be in the past.';
            }
        }

        return null;
    }

    public function edit_task(Request $request)
    {
        $user = $this->taskManager($request);
        if (!$this->canManageTasks($user)) {
            return response()->json(['success' => 0, 'message' => 'You do not have access to manage scheduled tasks.'], 403);
        }

        $id=$request->input('id');
        if($id=='' OR $id==NULL) $id=0;
        $tasktype = TaskType::where('status', 1)->orderBy('id')->pluck('title', 'key')->toArray();
        $testpattern = TestPattern::where('status', 1)->orderBy('id')->pluck('title', 'value')->toArray();
        $scheduletype = ScheduleType::orderBy('id')->pluck('title', 'client_id')->toArray();
        $lockTaskType = $request->boolean('lock_tasktype') || $request->boolean('quick_calibration');

        $dayofweek = ['1'=>'Monday','2'=>'Tuesday','3'=>'Wednesday','4'=>'Thursday','5'=>'Friday','6'=>'Saturday','7'=>'Sunday'];
        $weekly = ['1'=>'First','2'=>'Second','3'=>'Third','4'=>'Fourth','5'=>'Last'];
        $monthly = ['1'=>'January','2'=>'February','3'=>'March','4'=>'April','5'=>'May','6'=>'June','7'=>'July','8'=>'August','9'=>'September','10'=>'October','11'=>'November','12'=>'December'];

        // $task = Task::with('display')->find($id);
        $task = Task::With(['Display'])->find($id);
        if ($task && !$this->taskTargetIsAccessible($user, $task)) {
            return response()->json(['success' => 0, 'message' => 'You do not have access to update this task.'], 403);
        }
        if ($task && ($blocked = app(\App\Services\Operations\TaskScheduleSource::class)->blockedResponse($task))) return $blocked;
        $manualTaskGroup = $this->manualTaskGroup($request, $task, $lockTaskType);
        $groupTypes = $this->manualTaskTypes($manualTaskGroup);
        if ($groupTypes) {
            $tasktype = array_intersect_key($tasktype, array_flip($groupTypes));
            $groupOrder = array_flip($groupTypes);
            uksort($tasktype, fn ($a, $b) => $groupOrder[$a] <=> $groupOrder[$b]);
        }
        $formTimezone = isset($task->id)
            ? $this->resolveTaskTimezone($task)
            : $this->resolveTaskFormTimezone($request, $user);
        $defaultStartAt = Carbon::now($formTimezone)->addMinutes(5);

        $reportedNextRun = null;
        if ($task && $task->sync && !$task->disabled && !$task->deleted && !$task->deleted_at
            && (int) $task->schtype >= ScheduleType::DAILY && (int) $task->schtype <= ScheduleType::ANNUAL) {
            $timestamp = \App\Services\Operations\TaskSyncPresentation::timestamp($task->nextrun);
            if ($timestamp !== null) {
                $reportedNextRun = Carbon::createFromTimestamp($timestamp, $formTimezone);
            }
        }

        // Native clients may move a one-shot reminder through nextRun while
        // retaining its original start fields. Editing that task must keep the
        // reported run time rather than silently restoring the original time.
        if (isset($task->id) && (int) $task->schtype === ScheduleType::ONCE
            && !$task->disabled && (int) $task->nextrun > 0) {
            $reportedStartAt = Carbon::createFromTimestamp((int) $task->nextrun, $formTimezone);
            $task->startdate = $reportedStartAt->format('Y-m-d');
            $task->starttime = $reportedStartAt->format('H:i');
        }

        if(!isset($task->id))
        {
            $task=new Task;
            $task->id=0;
            $task->type=$lockTaskType ? 'cal' : (string) $request->input('tasktype',
                $manualTaskGroup === 'calibration' ? 'cal' : ($manualTaskGroup === 'scheduler' ? 'dtp' : ''));
            $task->schtype=$manualTaskGroup === 'calibration' ? ScheduleType::ONCE : ScheduleType::STARTUP;
            $task->testpattern='SMPTE';
            $task->startdate=$defaultStartAt->format('Y-m-d');
            $task->starttime=$defaultStartAt->format('H:i');
        }

        $requestedDisplays = $request->input('displays', []);
        $displayIds = collect(is_array($requestedDisplays) ? $requestedDisplays : explode(';', (string) $requestedDisplays))
            ->filter(fn ($item) => trim((string) $item) !== '')
            ->map(fn ($item) => (int) $item)
            ->unique()->values();

        $displays = $displayIds->implode(';');
        $selectedDisplays = $displayIds->isNotEmpty()
            ? \App\Services\Operations\ScopeAccess::fromRequest($request)->displays()->whereIn('displays.id', $displayIds)->get()
            : collect();
        if ($selectedDisplays->count() !== $displayIds->count()) {
            return response()->json(['success'=>0, 'message'=>'One or more selected displays are outside your allowed scope.'], 403);
        }
        $targetIds = (int)$task->id > 0 ? [(int)$task->display_id] : $displayIds->all();
        $reportedTasks = app(\App\Services\Operations\NativeTaskCapabilities::class)->reportedForDisplays($targetIds);
        if (!$reportedTasks['tg18Qc'] && $manualTaskGroup === '') unset($tasktype['tqq']);
        $capabilities = app(\App\Services\Operations\NativeTaskCapabilities::class);
        $currentCompatibility = $capabilities->manualCatalogsForDisplays($targetIds);
        $dayofweek = $currentCompatibility['catalogs']['weekdays']['options'] ?? $dayofweek;
        $weekly = $currentCompatibility['catalogs']['weeks']['options'] ?? $weekly;
        $monthly = $currentCompatibility['catalogs']['months']['options'] ?? $monthly;
        $currentCompatibility['taskStates'] = [];
        foreach ($tasktype as $key=>$label) $currentCompatibility['taskStates'][$key] = $capabilities->manualChoiceState(
            $currentCompatibility,'tasks',(string)$key,(int)$task->id > 0 && $task->type === $key);
        if ((int)$task->id > 0 && !isset($tasktype[$task->type])) {
            $tasktype[$task->type] = $task->taskType?->title ?: $task->type;
            $currentCompatibility['taskStates'][$task->type] = $capabilities->manualChoiceState($currentCompatibility,'tasks',$task->type,true);
        }
        $patternCatalog = $currentCompatibility['catalogs']['patterns']['options'] ?? null;
        if ($patternCatalog !== null) {
            $testpattern = array_intersect_key($testpattern,$patternCatalog) + $patternCatalog;
        }
        if ((int)$task->id > 0 && $task->testpattern && !isset($testpattern[$task->testpattern])) $testpattern[$task->testpattern]=$task->testpattern;
        $currentCompatibility['patternStates'] = [];
        foreach ($testpattern as $key=>$label) $currentCompatibility['patternStates'][$key] = $capabilities->manualChoiceState(
            $currentCompatibility,'patterns',(string)$key,(int)$task->id > 0 && $task->testpattern === (string)$key);
        $currentCompatibility['scheduleStates'] = [];
        foreach ($scheduletype as $key=>$label) $currentCompatibility['scheduleStates'][$key] = $capabilities->manualChoiceState(
            $currentCompatibility,'schedules',(string)$key,(int)$task->id > 0 && (string)$task->schtype === (string)$key);
        if (!(int)$task->id && ($currentCompatibility['taskStates'][$task->type]['disabled'] ?? false)) {
            $task->type = (string)(array_key_first(array_filter($currentCompatibility['taskStates'],fn($state)=>!$state['disabled'])) ?? '');
        }
        if (!(int)$task->id && ($currentCompatibility['scheduleStates'][$task->schtype]['disabled'] ?? false)) {
            $task->schtype = array_key_first(array_filter($currentCompatibility['scheduleStates'],fn($state)=>!$state['disabled'])) ?? '';
        }
        if (!(int) $task->id && $manualTaskGroup !== '' && !$lockTaskType && $task->type !== '') {
            $firstKey = array_key_first($tasktype);
            if ($firstKey !== null && !isset($tasktype[$task->type])) {
                $task->type = (string)$firstKey;
            }
        }

        $data2 = array(
            'tasktype' => $tasktype,
            'testpattern' => $testpattern,
            'scheduletype' => $scheduletype,
            'weekly' => $weekly,
            'dayofweek' => $dayofweek,
            'monthly' => $monthly,
            'task' => $task,
            'displays' => $displays,
            'selectedDisplays' => $selectedDisplays,
            'iccNotReported' => $targetIds !== [] && !$reportedTasks['icc'],
            'request' => $request,
            'manualTaskGroup' => $manualTaskGroup,
            'currentCompatibility' => $currentCompatibility,
            'quickCalibration' => $request->boolean('quick_calibration'),
            'lockTaskType' => $lockTaskType,
            'rescheduleLite' => $request->boolean('reschedule_lite'),
            'disableVersion' => $task->exists && !$task->deleted && !$task->deleted_at
                && (!$task->disabled || !$task->activation_known) && $currentCompatibility['productVerified']
                ? $this->disableVersion($task) : null,
            'minStartDate' => Carbon::now($formTimezone)->format('Y-m-d'),
            'formTimezone' => $formTimezone,
            'reportedNextRun' => $reportedNextRun,
        );

        $data=array();
        $data['content']=view("tasks.edit")->with($data2)->render();
        $data['success']=1;
        return response()->json($data);
    }

    public function update_task(Request $request)
    {
        $data=array();
        $data['success']=0;
        $user = $this->taskManager($request);

        if (!$this->canManageTasks($user)) {
            return response()->json(['success' => 0, 'message' => 'You do not have access to manage scheduled tasks.'], 403);
        }

        $id=$request->input('id');
        $disableOnly = $request->input('task_action') === 'disable';
        if ($disableOnly) {
            // This action accepts no schedule edits, even if submitted outside the editor.
            if (!filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                || !is_string($request->input('disable_version'))
                || $request->except(['_token', 'id', 'task_action', 'disable_version'])) {
                return $this->taskValidationFailure($request, 'Disable the existing task separately from schedule edits.');
            }
        } else {
            $this->validate($request, [
                'tasktype' => ['required', Rule::exists('task_types', 'key')->where('status', 1)],
                'scheduletype' => ['required', 'integer', Rule::exists('schedule_types', 'client_id')],
            ]);
        }

        if($id=='0')
        {
            $manualTaskGroup = $this->manualTaskGroup($request);
            $groupTypes = $this->manualTaskTypes($manualTaskGroup);
            if ($groupTypes && !in_array((string) $request->input('tasktype'), $groupTypes, true)) {
                return $this->taskValidationFailure($request, 'Choose a task type from the selected task group.',
                    ['tasktype' => ['This task type does not belong to the selected task group.']]);
            }
            $requestedDisplays = collect(explode(';', (string) $request->input('displays', '')))
                ->filter(fn ($item) => trim((string) $item) !== '')
                ->map(fn ($item) => (int) $item)
                ->values();
            $displayIds = $this->scopedDisplayIds($request, $user);

            if ($requestedDisplays->isNotEmpty() && $requestedDisplays->count() !== count($displayIds)) {
                return response()->json([
                    'success' => 0,
                    'message' => 'One or more selected displays are outside your allowed scope.',
                ], 403);
            }

            if (count($displayIds) === 0) {
                return response()->json([
                    'success' => 0,
                    'message' => 'No displays were found within your allowed scope.',
                ], 422);
            }

            if ($request->filled('manual_task_group') && ($failure = $this->validateManualCatalogChoices($request,$displayIds))) return $failure;
            if (!$request->filled('manual_task_group') && $request->input('tasktype') === 'tqq' && !app(\App\Services\Operations\NativeTaskCapabilities::class)->supportsTg18Qc($displayIds)) {
                return $this->taskValidationFailure($request, 'Every selected workstation must report TG18-QC QA Test in its client catalog.', ['tasktype'=>['Client support for TG18-QC is required.']]);
            }

            if ($message = $this->validateStartDateNotPast($request, $displayIds)) {
                return $this->taskValidationFailure($request, $message);
            }

            $result = DB::transaction(function () use ($displayIds, $request, $user) {
                $stationIds = \App\Models\Display::whereIn('id', $displayIds)->pluck('workstation_id')->unique()->sort()->values()->all();
                DB::table('workstations')->whereIn('id', $stationIds)->orderBy('id')->lockForUpdate()->get();
                $currentIds = $this->scopedDisplayIds($request, $user);
                sort($currentIds);$expectedIds = $displayIds;sort($expectedIds);
                if ($currentIds !== $expectedIds) return $this->taskValidationFailure($request, 'Display scope changed. Reload before saving.', [], 409);
                if ($request->filled('manual_task_group') && ($failure = $this->validateManualCatalogChoices($request,$displayIds))) return $failure;
                if ($blocked = app(\App\Services\Operations\TaskScheduleSource::class)->newScheduleConflict($displayIds, (string)$request->input('tasktype'))) return $blocked;
                foreach ($displayIds as $displayId) {
                    $task = new Task();
                    $task->display_id = $displayId;
                    $task->user_id = $user?->id;
                    $this->setTask($task, $request);
                    $task->nextrun = $this->computeTaskNextRunTimestamp($task);
                    $task->created_at = now();
                    $task->updated_at = now();
                    $task->save();
                    app(\App\Services\Operations\TaskCreationOrigin::class)->record($task, 'web', $user?->id);
                }
                return null;
            }, 3);
            if ($result) return $result;
        }
        else
        {
            $task = Task::find($id);
            if (!$task) {
                return response()->json(['success' => 0, 'message' => 'Task not found.'], 404);
            }

            if (!$this->taskTargetIsAccessible($user, $task)) {
                return response()->json(['success' => 0, 'message' => 'You do not have access to update this task.'], 403);
            }
            $result = DB::transaction(function () use ($request, $user, $task, $disableOnly) {
                DB::table('workstations')->where('id', $task->display?->workstation_id)->lockForUpdate()->first();
                $fresh = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();
                if (!$this->taskTargetIsAccessible($user, $fresh)) {
                    return response()->json(['success' => 0, 'message' => 'You do not have access to update this task.'], 403);
                }
                if ($blocked = app(\App\Services\Operations\TaskScheduleSource::class)->blockedResponse($fresh)) return $blocked;
                $type = $disableOnly ? (string) $fresh->type : (string) $request->input('tasktype');
                if ($blocked = app(\App\Services\Operations\TaskScheduleSource::class)->newScheduleConflict([(int)$fresh->display_id],$type,(int)$fresh->id)) return $blocked;
                if ($disableOnly) return $this->disableTaskOnly($request, $fresh);
                if ($message = $this->validateStartDateNotPast($request, [], $fresh)) {
                    return $this->taskValidationFailure($request, $message);
                }
                if ($request->filled('manual_task_group') && ($failure = $this->validateManualCatalogChoices($request,[(int)$fresh->display_id],$fresh))) return $failure;
                if (!$request->filled('manual_task_group') && $request->input('tasktype') === 'tqq' && !app(\App\Services\Operations\NativeTaskCapabilities::class)->supportsTg18Qc([(int)$fresh->display_id])) {
                    return $this->taskValidationFailure($request, 'TG18-QC QA Test is not reported in this workstation client catalog.', ['tasktype'=>['Client support for TG18-QC is required.']]);
                }
                $this->setTask($fresh, $request);
                $fresh->nextrun = $this->computeTaskNextRunTimestamp($fresh);
                $fresh->updated_at = now();
                $fresh->save();
                return null;
            }, 3);
            if ($result) return $result;
        }

        $data['success']=1;
        if (!$this->taskRequestWantsJson($request)) {
            return back()->with('success', 'Task saved successfully.');
        }

        return response()->json($data);
    }

    public function delete_task(Request $request){
        $data=array();
        $data['success']=0;
        $user = $this->taskManager($request);

        if (!$this->canManageTasks($user)) {
            return response()->json(['success' => 0, 'msg' => 'You do not have access to manage scheduled tasks.'], 403);
        }

        $id=$request->input('id');
        
        $item = \App\Models\Task::findOrFail($id);
        if (!$this->taskTargetIsAccessible($user, $item)) {
            return response()->json(['success' => 0, 'msg' => 'You do not have access to delete this task.'], 403);
        }
        $result = DB::transaction(function () use ($item, $user) {
            DB::table('workstations')->where('id', $item->display?->workstation_id)->lockForUpdate()->first();
            $fresh = Task::query()->whereKey($item->id)->firstOrFail();
            if (!$this->taskTargetIsAccessible($user, $fresh)) {
                return response()->json(['success' => 0, 'msg' => 'You do not have access to delete this task.'], 403);
            }
            abort_if(app(\App\Services\Operations\FacilityQualityMode::class)->enabled() && app(\App\Services\Operations\FacilityQualityMode::class)->policy((int)$fresh->display->workstation->workgroup->facility_id),409,'Manual scheduling is disabled in Policy mode.');
            if ($blocked = app(\App\Services\Operations\TaskScheduleSource::class)->blockedResponse($fresh)) return $blocked;
            $fresh->deleted = 1;
            $fresh->sync = 0;
            $fresh->save();
            return null;
        }, 3);
        if ($result) return $result;

        $data['msg']="Task deleted successfully!";
        $data['success']=1;

        return response()->json($data);
        
    }

    protected function validateManualCatalogChoices(Request $request, array $displayIds, ?Task $existing = null)
    {
        $capabilities = app(\App\Services\Operations\NativeTaskCapabilities::class);
        $current = $capabilities->manualCatalogsForDisplays($displayIds);
        $checks = ['tasktype'=>['tasks',(string)$request->input('tasktype'),$existing?->type],
            'scheduletype'=>['schedules',(string)$request->input('scheduletype'),$existing?->schtype]];
        if ($request->input('tasktype')==='dtp') $checks['testpattern']=['patterns',(string)$request->input('testpattern','SMPTE'),$existing?->testpattern];
        foreach ($checks as $field=>[$catalog,$key,$old]) {
            $retained = $existing && (string)$old === $key;
            $choice = $capabilities->manualChoiceState($current,$catalog,$key,$retained);
            if ($choice['disabled']) return $this->taskValidationFailure($request,$choice['reason'],[$field=>[$choice['reason']]]);
        }
        return null;
    }

    private function disableVersion(Task $task): string
    {
        // A new execution or client receipt is not a competing schedule edit.
        $fields = ['id', 'display_id', 'type', 'testpattern', 'schtype', 'startdate', 'starttime', 'dayofmonth',
            'daysofweek', 'everynday', 'everynweek', 'monthes', 'nthflag', 'weekofmonth', 'disabled', 'activation_known'];
        $definition = array_intersect_key($task->getRawOriginal(), array_flip($fields));
        $definition['workstation_id'] = $task->display?->workstation_id;
        return hash('sha256', json_encode($definition, JSON_THROW_ON_ERROR));
    }

    private function disableTaskOnly(Request $request, Task $task)
    {
        $this->assertManualSchedulingAllowed($task);
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        $displayId = (int) $task->display_id;
        if ($task->deleted || $task->deleted_at || !$scope->displays()->whereKey($displayId)->exists()
            || !app(\App\Services\Operations\NativeTaskCapabilities::class)->manualCatalogsForDisplays([$displayId])['productVerified']) {
            return $this->taskValidationFailure($request, 'This PerfectLum task is no longer available.', [], 403);
        }
        if (($task->activation_known && $task->disabled)
            || !hash_equals($this->disableVersion($task), $request->input('disable_version'))) {
            return $this->taskValidationFailure($request, 'This schedule changed. Reopen the task before disabling it.', [], 409);
        }

        $task->disabled = 1;
        $task->activation_known = 1;
        $task->nextrun = 0;
        $task->sync = 0;
        $task->updated_at = now();
        $task->save();
        return null;
    }

    private function assertManualSchedulingAllowed(Task $task): void
    {
        $modeFacility=(int)$task->display?->workstation?->workgroup?->facility_id;
        abort_if(app(\App\Services\Operations\FacilityQualityMode::class)->enabled()
            && app(\App\Services\Operations\FacilityQualityMode::class)->policy($modeFacility),409,'Manual scheduling is disabled in Policy mode.');
    }

    private function setTask($task, $request)
    {
        $this->assertManualSchedulingAllowed($task);

        if ($task->exists && !(bool) ($task->activation_known ?? true)) {
            $request->validate(['activation_choice' => ['required', 'in:enabled,disabled']]);
            $request->merge(['disabletask' => $request->input('activation_choice') === 'disabled' ? 1 : 0]);
        }
        $user_id=$request->session()->get('id');
        $timezone = $task->display->workstation->workgroup->facility->timezone;

        $task->type = $request->input('tasktype');
        $task->testpattern = $request->input('testpattern') ? $request->input('testpattern') : 'SMPTE';
        $task->schtype = $request->input('scheduletype');
        $task->disabled = $request->input('disabletask') ? 1 : 0;
        $task->activation_known = 1;
        $task->sync = 0;
        $task->deleted = 0;

        $task->starttime = $request->input('starttime') ? $request->input('starttime') : Carbon::now($timezone)->format('H:i');
        $task->startdate = $request->input('startdate') ? $request->input('startdate') : Carbon::now($timezone)->format('Y-m-d');
        $task->setDayOption($request);

        return true;
    }
}
