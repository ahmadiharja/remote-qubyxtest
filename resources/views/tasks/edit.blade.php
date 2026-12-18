@php
    $patternPreviewManifest = public_path('images/test-pattern-previews/manifest.json');
    $patternPreviews = is_file($patternPreviewManifest) ? (json_decode(file_get_contents($patternPreviewManifest), true) ?: []) : [];
    $currentCompatibility = $currentCompatibility ?? [];
    $availableTaskCount = count(array_filter(array_keys($tasktype), fn($key) => !($currentCompatibility['taskStates'][$key]['disabled'] ?? false)));
    $availableScheduleCount = count(array_filter(array_keys($scheduletype), fn($key) => !($currentCompatibility['scheduleStates'][$key]['disabled'] ?? false)));

    $selectedDisplays = $selectedDisplays ?? collect();
    $isCalibrationGroup = ($manualTaskGroup ?? '') === 'calibration' || ($lockTaskType ?? false);
    $manualTaskAssets = 'images/manual-task-panes/';
    $monitorPieces = [['bfee6b59-a155-474b-80b0-09f30fa3bc51.svg', 1.71, 2.5], ['af12bd9b-3366-4836-850c-00406aaf95e4.svg', 5.64, 12.73]];
    $shieldPieces = [['04ff7efa-370f-40c3-81f3-819429e984ac.svg', 2.5, 1.71], ['4526a597-3465-45fe-89fa-c308ce28d232.svg', 5.64, 6.43]];
    $sunPieces = [['21083fe4-59c8-40b1-862a-b94b356f8de2.svg', 5.64, 5.64], ['8e84b960-beec-4aff-a6a4-43b5753f3fc2.svg', .92, .92]];
    $gridPieces = array_map(fn($point) => ['c3c02ad4-b883-456b-9517-83a716cc7c78.svg', $point[0], $point[1]], [[1.71,1.71],[10.36,1.71],[1.71,10.36],[10.36,10.36]]);
    $manualTaskIcons = ['cal'=>$monitorPieces, 'icc'=>$monitorPieces, 'ela'=>$monitorPieces, 'awl'=>$sunPieces, 'vwl'=>$sunPieces, 'con'=>$shieldPieces, 'mmi'=>$shieldPieces, 'tqq'=>$shieldPieces, 'dtp'=>$gridPieces, 'fbs'=>$gridPieces, 'sur'=>$gridPieces];
    // Preserve the translated labels; only place the English design labels on their intended lines.
    $manualTaskLabelLines = [
        'mmi' => ['MQSA Monitor', 'Inspection'],
        'ela' => ['Everlight ANZ', 'QA'],
        'fbs' => ['Full Black', 'Surface Test'],
        'sur' => ['SMPTE', 'US Rad'],
        'tqq' => ['TG18-QC QA', 'Test'],
        'dtp' => ['Display Test', 'Pattern'],
        'awl' => ['Display Luminance', 'Calibration'],
        'icc' => ['Create ICC', 'Profile'],
        'con' => ['Calibration', 'Conformance'],
        'vwl' => ['Display Luminance', 'Conformance'],
    ];
    $fallbackDisplay = isset($task) && $task->display ? collect([$task->display]) : collect();
    $displayList = $selectedDisplays->isNotEmpty() ? $selectedDisplays : $fallbackDisplay;
    $activationKnown = (bool) ($task->activation_known ?? true);
    $isEnabled = $activationKnown && !(bool) ($task->disabled ?? 0);
    $dailySelection = ($task->everynday != null && $task->nthflag == 0)
        ? 3
        : (($task->daysofweek == '1;2;3;4;5' && $task->nthflag == 1) ? 2 : 1);
    $selectedWeekdays = collect((array) ($task->daysofweekdisplay ?? []))
        ->filter(fn ($item) => trim((string) $item) !== '')
        ->map(fn ($item) => (string) $item)
        ->values()
        ->all();
    if (empty($selectedWeekdays)) {
        $selectedWeekdays = ['1', '2', '3', '4', '5', '6', '7'];
    }
    $weekdayShortLabels = [
        1 => __('Mon'),
        2 => __('Tue'),
        3 => __('Wed'),
        4 => __('Thu'),
        5 => __('Fri'),
        6 => __('Sat'),
        7 => __('Sun'),
    ];
    $weekdayFullLabels = [
        1 => __('Monday'),
        2 => __('Tuesday'),
        3 => __('Wednesday'),
        4 => __('Thursday'),
        5 => __('Friday'),
        6 => __('Saturday'),
        7 => __('Sunday'),
    ];
    $monthlySelection = ($task->weekofmonth != null && $task->nthflag == 0) ? 2 : 1;
    $selectedMonths = collect((array) ($task->monthesdisplay ?? []))
        ->filter(fn ($item) => trim((string) $item) !== '')
        ->map(fn ($item) => (string) $item)
        ->values()
        ->all();
    if (empty($selectedMonths) && !empty($task->monthes)) {
        $selectedMonths = collect(explode(';', $task->monthes))
            ->filter(fn ($item) => trim((string) $item) !== '')
            ->map(fn ($item) => (string) $item)
            ->values()
            ->all();
    }
    if (empty($selectedMonths)) {
        $selectedMonths = (int) ($task->id ?? 0) === 0
            ? array_map('strval', range(1, 12))
            : ['1'];
    }
    $monthShortLabels = [
        1 => __('Jan'),
        2 => __('Feb'),
        3 => __('Mar'),
        4 => __('Apr'),
        5 => __('May'),
        6 => __('Jun'),
        7 => __('Jul'),
        8 => __('Aug'),
        9 => __('Sep'),
        10 => __('Oct'),
        11 => __('Nov'),
        12 => __('Dec'),
    ];
    $monthFullLabels = [
        1 => __('January'),
        2 => __('February'),
        3 => __('March'),
        4 => __('April'),
        5 => __('May'),
        6 => __('June'),
        7 => __('July'),
        8 => __('August'),
        9 => __('September'),
        10 => __('October'),
        11 => __('November'),
        12 => __('December'),
    ];
@endphp

<form method="post" action="{{ url('update-task') }}" id="schedule_task_form" class="schedule-task-editor task-creation-form manual-task-form{{ $isCalibrationGroup ? ' manual-calibration-form' : ' manual-scheduler-form' }}" data-manual-group="{{ $isCalibrationGroup ? 'calibration' : 'scheduler' }}" data-task-label="{{ $tasktype[$task->type] ?? '' }}" data-timezone="{{ $formTimezone ?? config('app.timezone') }}" data-editing="{{ (int) $task->id > 0 ? '1' : '0' }}" data-calibration="{{ $isCalibrationGroup ? '1' : '0' }}">
    {{ csrf_field() }}
    @if(!empty($manualTaskGroup))
        <input type="hidden" name="manual_task_group" value="{{ $manualTaskGroup }}">
    @endif
    <input type="hidden" name="displays" value="{{ $displays }}">
    <input type="hidden" name="workstation2" value="{{ $request->input('workstation2') }}">
    <input type="hidden" name="workgroup2" value="{{ $request->input('workgroup2') }}">
    <input type="hidden" name="facility2" value="{{ $request->input('facility2') }}">
    <input type="hidden" name="disabletask" id="schedule-disable-task" value="{{ $isEnabled ? 0 : 1 }}">
    {{ Form::hidden('id', $task->id) }}
    @if(!empty($disableVersion))
        <input type="hidden" name="disable_version" value="{{ $disableVersion }}">
    @endif

    @if($lockTaskType ?? false)
        <input type="hidden" name="tasktype" value="{{ $task->type ?: 'cal' }}">
        <input type="hidden" name="testpattern" value="{{ $task->testpattern ?: 'SMPTE' }}">
    @endif

    @if($rescheduleLite ?? false)
        <input type="hidden" name="starttime" value="{{ $task->starttime ?: date('H:i') }}">
        <input type="hidden" name="startdate" value="{{ $task->startdatedisplay ?: date('Y-m-d') }}">
        <input type="hidden" name="dailytask" value="{{ ($task->nthflag ?? null) === 0 && !empty($task->everynday) ? 3 : (($task->daysofweek ?? '') === '1;2;3;4;5' && ($task->nthflag ?? null) == 1 ? 2 : 1) }}">
        <input type="hidden" name="dayinmonth" value="{{ $task->everynday ?: 2 }}">
        <input type="hidden" name="week" value="{{ $task->everynweek ?: 1 }}">
        <input type="hidden" name="rdayinmonth" value="{{ ($task->nthflag ?? null) === 0 && !empty($task->weekofmonth) ? 2 : 1 }}">
        <input type="hidden" name="dayofmonth" value="{{ $task->dayofmonth ?: 1 }}">
        <input type="hidden" name="week_of_month" value="{{ $task->weekofmonth ?: 1 }}">
        <input type="hidden" name="dayofweek" value="{{ !empty($task->daysofweek) ? explode(';', $task->daysofweek)[0] : 1 }}">
        @php
            $rescheduleMonths = !empty($task->monthes) ? explode(';', $task->monthes) : ['1'];
            $rescheduleWeekdays = !empty($task->daysofweek) ? explode(';', $task->daysofweek) : ['1'];
        @endphp
        @foreach($rescheduleMonths as $monthValue)
            <input type="hidden" name="monthly[]" value="{{ $monthValue }}">
        @endforeach
        @foreach($rescheduleWeekdays as $weekdayValue)
            <input type="hidden" name="weekdays[]" value="{{ $weekdayValue }}">
        @endforeach
    @endif

    <div class="task-creation-body contents">
    @if($isCalibrationGroup)
        <div class="manual-calibration-task-strip">
            <section class="task-creation-fieldset manual-task-types-section" aria-labelledby="task-creation-type-label">
                <h4 id="task-creation-type-label">{{ __('Task Type') }} @unless($lockTaskType ?? false)<small>{{ $availableTaskCount }} {{ __('available') }}</small>@endunless</h4>
            @unless($lockTaskType ?? false)
                {{ Form::select('tasktype', $tasktype, $task->type, ['data-custom-select' => 'off', 'class' => 'task-creation-native-choice', 'onchange' => 'task_type(this)', 'id'=> 'tasktype', 'placeholder' => __('Select task'), 'aria-label' => __('Task Type'), 'required' => true]) }}
                <div class="task-creation-types" role="group" aria-labelledby="task-creation-type-label">
                    @foreach($tasktype as $taskKey => $taskLabel)
                            @php
                                $newerClientRequired = $taskKey === 'tqq';
                                $notReported = $taskKey === 'icc' && ($iccNotReported ?? false);
                                $badge = $newerClientRequired ? __('Newer client') : ($notReported ? __('Not reported') : null);
                                $taskCompatibility = $currentCompatibility['taskStates'][$taskKey] ?? [];
                                $description = $newerClientRequired
                                    ? __('Available on supported PerfectLum 4.1.20 and later clients. The workstation must report TG18-QC support.')
                                    : ($notReported ? __('This task is not listed in the selected client’s task catalog.') : null);
                                $description = $taskCompatibility['reason'] ?? $description;
                            @endphp
                            <button type="button" class="task-creation-type" @disabled($taskCompatibility['disabled'] ?? false) data-choice-for="tasktype" data-choice-value="{{ $taskKey }}" aria-pressed="{{ $task->type === $taskKey ? 'true' : 'false' }}" @if($description) title="{{ $description }}" aria-description="{{ $description }}" @endif>
                                <span class="manual-task-icon" aria-hidden="true">
                                    @foreach($manualTaskIcons[$taskKey] ?? $monitorPieces as [$iconAsset, $iconLeft, $iconTop])
                                        <img src="{{ asset($manualTaskAssets . $iconAsset) }}" alt="" style="left:{{ $iconLeft }}px;top:{{ $iconTop }}px" decoding="async">
                                    @endforeach
                                </span>
                                <span class="task-type-name">@if(isset($manualTaskLabelLines[$taskKey]) && $taskLabel === implode(' ', $manualTaskLabelLines[$taskKey])){{ $manualTaskLabelLines[$taskKey][0] }}<br>{{ $manualTaskLabelLines[$taskKey][1] }}@else{{ $taskLabel }}@endif</span>
                                @if($badge)
                                    <span class="task-client-badge{{ $notReported ? ' task-client-badge-unreported' : '' }}" aria-hidden="true">{{ $badge }}</span>
                                @endif
                            </button>
                    @endforeach
                </div>
            @else
                <div class="task-creation-locked-type">
                    <span class="task-creation-locked-icon">@include('tasks.partials.creation-icon', ['kind' => 'cal'])</span>
                    <div><strong>{{ $tasktype[$task->type ?: 'cal'] ?? __('Calibration') }}</strong><p>{{ __('Create a calibration task for the selected display.') }}</p></div>
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m5 10 3 3 7-7"/></svg>
                </div>
            @endunless
            </section>

        </div>
    @endif

    <div class="schedule-task-body task-creation-layout">
        <div class="schedule-task-main">
            @unless($isCalibrationGroup)
            <section class="task-creation-fieldset manual-task-types-section" aria-labelledby="task-creation-type-label">
                <h4 id="task-creation-type-label">{{ __('Task Type') }} @unless($lockTaskType ?? false)<small>{{ $availableTaskCount }} {{ __('available') }}</small>@endunless</h4>
            @unless($lockTaskType ?? false)
                {{ Form::select('tasktype', $tasktype, $task->type, ['data-custom-select' => 'off', 'class' => 'task-creation-native-choice', 'onchange' => 'task_type(this)', 'id'=> 'tasktype', 'placeholder' => __('Select task'), 'aria-label' => __('Task Type'), 'required' => true]) }}
                <div class="task-creation-types" role="group" aria-labelledby="task-creation-type-label">
                    @foreach($tasktype as $taskKey => $taskLabel)
                            @php
                                $newerClientRequired = $taskKey === 'tqq';
                                $notReported = $taskKey === 'icc' && ($iccNotReported ?? false);
                                $badge = $newerClientRequired ? __('Newer client') : ($notReported ? __('Not reported') : null);
                                $taskCompatibility = $currentCompatibility['taskStates'][$taskKey] ?? [];
                                $description = $newerClientRequired
                                    ? __('Available on supported PerfectLum 4.1.20 and later clients. The workstation must report TG18-QC support.')
                                    : ($notReported ? __('This task is not listed in the selected client’s task catalog.') : null);
                                $description = $taskCompatibility['reason'] ?? $description;
                            @endphp
                            <button type="button" class="task-creation-type" @disabled($taskCompatibility['disabled'] ?? false) data-choice-for="tasktype" data-choice-value="{{ $taskKey }}" aria-pressed="{{ $task->type === $taskKey ? 'true' : 'false' }}" @if($description) title="{{ $description }}" aria-description="{{ $description }}" @endif>
                                <span class="manual-task-icon" aria-hidden="true">
                                    @foreach($manualTaskIcons[$taskKey] ?? $monitorPieces as [$iconAsset, $iconLeft, $iconTop])
                                        <img src="{{ asset($manualTaskAssets . $iconAsset) }}" alt="" style="left:{{ $iconLeft }}px;top:{{ $iconTop }}px" decoding="async">
                                    @endforeach
                                </span>
                                <span class="task-type-name">@if(isset($manualTaskLabelLines[$taskKey]) && $taskLabel === implode(' ', $manualTaskLabelLines[$taskKey])){{ $manualTaskLabelLines[$taskKey][0] }}<br>{{ $manualTaskLabelLines[$taskKey][1] }}@else{{ $taskLabel }}@endif</span>
                                @if($badge)
                                    <span class="task-client-badge{{ $notReported ? ' task-client-badge-unreported' : '' }}" aria-hidden="true">{{ $badge }}</span>
                                @endif
                            </button>
                    @endforeach
                </div>
            @else
                <div class="task-creation-locked-type">
                    <span class="task-creation-locked-icon">@include('tasks.partials.creation-icon', ['kind' => 'cal'])</span>
                    <div><strong>{{ $tasktype[$task->type ?: 'cal'] ?? __('Calibration') }}</strong><p>{{ __('Create a calibration task for the selected display.') }}</p></div>
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m5 10 3 3 7-7"/></svg>
                </div>
            @endunless
            </section>

            @endunless
            @unless($rescheduleLite ?? false)
            @unless($lockTaskType ?? false)
                <section class="manual-pattern-section" id="testpaternId" style="display:none;" aria-labelledby="manual-pattern-title">
                    <h4 id="manual-pattern-title">{{ __('Test pattern') }} <small>{{ count($testpattern) }} {{ __('available') }}</small></h4>
                    {{ Form::select('testpattern', $testpattern, $task->testpattern, ['data-custom-select' => 'off', 'class' => 'task-creation-native-choice', 'id'=>'testpattern', 'aria-label'=>__('Test Pattern')]) }}
                    <div class="manual-pattern-list" role="group" aria-labelledby="manual-pattern-title">
                        @foreach($testpattern as $patternKey => $patternLabel)
                            @php
                                $patternPreview = $patternPreviews[(string)$patternKey] ?? null;
                            @endphp
                            <button type="button" @disabled($currentCompatibility['patternStates'][$patternKey]['disabled'] ?? false) data-preview-src="{{ $patternPreview ? asset('images/test-pattern-previews/' . ($patternPreview['fullFile'] ?? $patternPreview['file'])) : '' }}" data-preview-version="{{ $patternPreview['sourceVersion'] ?? '' }}" class="manual-pattern-choice" data-choice-for="testpattern" data-choice-value="{{ $patternKey }}" aria-pressed="{{ (string)$task->testpattern === (string)$patternKey ? 'true' : 'false' }}">
                                <span class="manual-pattern-preview">
                                    @if($patternPreview && is_file(public_path('images/test-pattern-previews/' . $patternPreview['file'])))
                                        <img src="{{ asset('images/test-pattern-previews/' . $patternPreview['file']) }}" alt="{{ $patternLabel }}" loading="lazy" decoding="async">
                                    @else
                                        {{ __('Preview unavailable') }}
                                    @endif
                                </span>
                                <span class="manual-pattern-name">{{ $patternLabel }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p class="manual-pattern-help">{{ __('Pattern selection applies to Display Test Pattern. Other QA tasks use their client-defined patterns.') }}</p>
                    <button type="button" class="manual-pattern-open" data-pattern-preview-open>{{ __('View selected pattern') }}</button>
                </section>
            @endunless
            @endunless

            <section class="task-creation-fieldset" aria-labelledby="task-creation-schedule-label">
                <h4 id="task-creation-schedule-label">{{ __('Schedule Type') }} <small>{{ $availableScheduleCount }} {{ __('available') }}</small></h4>
                <select name="scheduletype" id="scheduletype" data-custom-select="off" class="schedule-task-control manual-cadence-select" onchange="schedule_type(this)" aria-label="{{ __('Schedule Type') }}" required>
                    @foreach($scheduletype as $scheduleKey => $scheduleLabel)
                        <option value="{{ $scheduleKey }}" @selected((string)$task->schtype === (string)$scheduleKey) @disabled($currentCompatibility['scheduleStates'][$scheduleKey]['disabled'] ?? false)>{{ $scheduleLabel }}</option>
                    @endforeach
                </select>
            </section>

        @if($rescheduleLite ?? false)
            <div class="rounded-[1.25rem] border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-800">
                {{ __('This quick reschedule keeps the same test and display. Choose the schedule type and save.') }}
            </div>
        @endif

        @unless($rescheduleLite ?? false)


            <section class="schedule-single-run-panel" aria-labelledby="schedule-recurrence-title">
                <h4 id="schedule-recurrence-title" class="text-sm font-bold text-slate-900">{{ __('Single Run Schedule') }}</h4>
                <p class="schedule-recurrence-description mt-1 text-sm text-slate-600">{{ __('Choose when this task should run.') }}</p>

                @isset($reportedNextRun)
                    <p class="mt-2 text-sm text-slate-600">
                        <strong>{{ __('Next run') }}</strong>
                        <time data-reported-next-run datetime="{{ $reportedNextRun->toIso8601String() }}">{{ $reportedNextRun->format('d M Y H:i') }}</time>
                        <span>· {{ __('Reported by the desktop client') }}</span>
                    </p>
                @endisset

                <div class="mt-7 grid gap-4 md:grid-cols-2 task-creation-date-grid">
                    <label class="schedule-task-row date-field">
                        <span>{{ __('Start Date') }}</span>
                        <div class="schedule-inline-input task-creation-input-icon">
                            <img class="manual-field-icon" src="{{ asset($manualTaskAssets . '4f464a88-4bab-421d-8945-c6fda3620e95.svg') }}" alt="">
                            {{ Form::date('startdate', $task->startdatedisplay, ['min' => $minStartDate ?? date('Y-m-d'), 'class' => 'schedule-task-control schedule-task-control-compact']) }}
                        </div>
                    </label>

                    <label class="schedule-task-row date-time-fields">
                        <span>{{ __('Start Time') }}</span>
                        <div class="schedule-inline-input task-creation-input-icon">
                            <img class="manual-field-icon" src="{{ asset($manualTaskAssets . 'fad1767f-4fee-4dff-80f8-6c8d00d42924.svg') }}" alt="">
                            {{ Form::time('starttime', $task->starttime, ['class' => 'schedule-task-control schedule-task-control-compact']) }}
                        </div>
                    </label>
                </div>

                <div id="daily_field_box" class="schedule-daily-options" style="display:none;">
                    <label class="schedule-daily-choice">
                        <input type="radio" name="dailytask" value="1" @checked($dailySelection === 1)>
                        <span>{{ __('Every day') }}</span>
                    </label>

                    <label class="schedule-daily-choice">
                        <input type="radio" name="dailytask" value="2" @checked($dailySelection === 2)>
                        <span>{{ __('Weekdays only') }}</span>
                    </label>

                    <label class="schedule-daily-choice schedule-daily-every">
                        <input type="radio" name="dailytask" value="3" @checked($dailySelection === 3)>
                        <span>{{ __('Every') }}</span>
                        <span class="schedule-daily-every-row">
                            {{ Form::number('dayinmonth', $task->everynday ? $task->everynday : 2, ['class' => 'schedule-daily-number', 'id' => 'dayinmonth', 'min' => 2, 'max' => 30]) }}
                            <span>{{ __('days (2–30)') }}</span>
                        </span>
                    </label>
                </div>

                <div id="weekly_field_box" class="schedule-weekly-options" style="display:none;">
                    <div class="schedule-weekly-row">
                        <label class="schedule-task-row schedule-weekly-time-field">
                            <span>{{ __('Start Time') }}</span>
                            <div class="schedule-inline-input task-creation-input-icon">
                                <img class="manual-field-icon" src="{{ asset($manualTaskAssets . '38c6afe8-68f8-44ce-b860-d1a34a727ffa.svg') }}" alt="">
                                {{ Form::time('starttime', $task->starttime, ['class' => 'schedule-task-control schedule-task-control-compact']) }}
                            </div>
                        </label>

                        <label class="schedule-weekly-every">
                            <span>{{ __('Every') }}</span>
                            {{ Form::number('week', $task->everynweek ? $task->everynweek : 1, ['class' => 'schedule-weekly-number', 'id' => 'week', 'min' => 1]) }}
                            <span class="schedule-weekly-unit">{{ __('week') }}</span>
                        </label>
                    </div>

                    <div>
                        <div class="schedule-weekday-heading">
                            <p>{{ __('Select Weekdays') }}</p>
                        </div>
                        <div class="schedule-weekday-grid">
                            @foreach($weekdayShortLabels as $weekdayValue => $weekdayLabel)
                                <label class="schedule-weekday-choice" data-full-label="{{ $weekdayFullLabels[$weekdayValue] }}">
                                    <input type="checkbox" name="weekdays[]" value="{{ $weekdayValue }}" @checked(in_array((string) $weekdayValue, $selectedWeekdays, true))>
                                    <span>{{ $weekdayLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p id="schedule-weekday-summary" class="schedule-weekday-summary"></p>
                    </div>
                </div>

                <div id="monthly_field_box" class="schedule-monthly-options" style="display:none;">
                    <div class="schedule-monthly-patterns">
                        <label class="schedule-monthly-choice schedule-monthly-day-choice">
                            <input type="radio" name="rdayinmonth" value="1" @checked($monthlySelection === 1)>
                            <span>{{ __('On day') }}</span>
                            {{ Form::number('dayofmonth', $task->dayofmonth ? $task->dayofmonth : 1, ['class' => 'schedule-monthly-number', 'id' => 'dayofmonth', 'min' => 1, 'max' => 31]) }}
                        </label>

                        <label class="schedule-monthly-choice schedule-monthly-ordinal-choice">
                            <input type="radio" name="rdayinmonth" value="2" @checked($monthlySelection === 2)>
                            <span>{{ __('On the') }}</span>
                            <div class="schedule-monthly-ordinal-row">
                                {{ Form::select('week_of_month', $weekly, $task->weekofmonth ?: 1, ['data-custom-select' => 'off', 'class' => 'schedule-monthly-inline-select', 'id' => 'week_of_month', 'aria-label' => __('Week of month')]) }}
                                {{ Form::select('dayofweek', $dayofweek, $task->dayofweek ?: 1, ['data-custom-select' => 'off', 'class' => 'schedule-monthly-inline-select', 'aria-label' => __('Day of week')]) }}
                            </div>
                        </label>
                    </div>

                    <p class="schedule-month-heading">{{ __('Active months') }}</p>
                    <div class="schedule-month-grid">
                        @foreach($monthShortLabels as $monthValue => $monthLabel)
                            <label class="schedule-month-choice" data-full-label="{{ $monthFullLabels[$monthValue] }}">
                                <input type="checkbox" name="monthly[]" value="{{ $monthValue }}" @checked(in_array((string) $monthValue, $selectedMonths, true))>
                                <span>{{ $monthLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p id="schedule-month-summary" class="schedule-month-summary"></p>
                </div>
                <p class="task-creation-timezone">{{ __('Schedule uses the facility timezone:') }} {{ $formTimezone ?? config('app.timezone') }}</p>
            </section>

        @endunless

        <div class="schedule-enable-row {{ $activationKnown ? '' : 'schedule-activation-row' }}">
            <span class="schedule-enable-copy"><strong>{{ __('Enable Task') }}</strong><small>{{ $activationKnown ? __('The task will run according to this schedule when enabled.') : __('The client did not report activation. Choose a state to apply when saving.') }}</small></span>
            @unless($activationKnown)
                <select name="activation_choice" class="schedule-task-control" data-custom-select="off" required aria-label="{{ __('Task activation') }}">
                    <option value="">{{ __('Choose Enabled or Disabled') }}</option>
                    <option value="enabled">{{ __('Enabled') }}</option>
                    <option value="disabled">{{ __('Disabled') }}</option>
                </select>
            @endunless
            <label class="schedule-enable-toggle" @unless($activationKnown) hidden @endunless>
                <input type="checkbox" id="schedule-enable-task-toggle" aria-label="{{ __('Enable Task') }}" @checked($isEnabled)>
                <span class="schedule-enable-toggle-track">
                    <span class="schedule-enable-toggle-knob"></span>
                </span>
            </label>
        </div>
        </div>
        <aside class="task-creation-summary" aria-label="{{ __('Task summary') }}">
            <div class="task-creation-summary-hero"><span class="task-creation-eyebrow">{{ __('Task summary') }}</span><h4 id="task-creation-summary-title" class="sr-only">{{ $tasktype[$task->type] ?? __('Select a task') }}</h4></div>
            @if(!empty($currentCompatibility))
                <details class="manual-client-capability" @if(($currentCompatibility['status'] ?? '') === 'unavailable') open @endif>
                    <summary>{{ __('Client compatibility') }} · {{ ucfirst($currentCompatibility['status'] ?? 'unverified') }}</summary>
                    <p>{{ $currentCompatibility['message'] ?? '' }}</p>
                    @foreach($currentCompatibility['clients'] ?? [] as $capabilityClient)
                        <p>{{ $capabilityClient['name'] ?? '' }} · {{ $capabilityClient['application'] ?? 'PerfectLum' }} {{ $capabilityClient['version'] ?? '' }}</p>
                    @endforeach
                </details>
            @endif
            <div class="task-creation-summary-list">
                @foreach(['cadence' => __('Schedule Type'), 'pattern' => __('Test Pattern'), 'start' => __('Trigger'), 'repeat' => __('Repeat'), 'status' => __('Status')] as $summaryKey => $summaryLabel)
                    <div class="task-creation-summary-item" id="task-creation-summary-{{ $summaryKey }}-row" @if(in_array($summaryKey,['pattern','repeat'])) hidden @endif>
                        <div><span>{{ $summaryLabel }}</span><strong id="task-creation-summary-{{ $summaryKey }}">—</strong></div>
                    </div>
                @endforeach
            </div>
            <div class="task-creation-summary-timezone"><span>{{ __('Timezone') }}</span><strong>{{ $formTimezone ?? config('app.timezone') }}</strong></div>
            <div class="task-creation-target">
                <span>{{ $displayList->count() > 1 ? __('Displays') : __('Display') }}</span>
                <ul class="task-creation-display-list" aria-label="{{ __('Selected displays') }}" tabindex="0">
                    @forelse($displayList as $targetDisplay)
                        @php $targetName = trim(($targetDisplay->manufacturer ?? '') . ' ' . ($targetDisplay->model ?? '')); @endphp
                        <li data-display-id="{{ $targetDisplay->id }}" title="{{ $targetName }}{{ $targetDisplay->serial ? ' · ' . $targetDisplay->serial : '' }}">
                            <span class="task-creation-display-icon"><img src="{{ asset('images/modal-consistency/summary-display.svg') }}" alt=""></span>
                            <div><strong>{{ $targetName ?: __('Display') . ' #' . $targetDisplay->id }}</strong>@if($targetDisplay->serial)<small>{{ $targetDisplay->serial }}</small>@endif</div>
                        </li>
                    @empty
                        <li><div><strong>{{ __('Selected display') }}</strong></div></li>
                    @endforelse
                </ul>
            </div>
            <div class="schedule-preview sr-only" role="status" aria-live="polite"><p id="schedule-preview-text">{{ __('Choose a schedule type to see when this task will run.') }}</p></div>
        </aside>
    </div>
    </div>

    <div class="schedule-task-footer">
        <button class="schedule-task-cancel" type="button" onclick="window.closeTaskEditor()">{{ __('Cancel') }}</button>
        <button class="schedule-task-submit" type="submit" @disabled(!$availableTaskCount || !$availableScheduleCount)>
            {{ (int) $task->id > 0 ? __('Save Changes') : __('Create Task') }}
        </button>
    </div>
</form>

<style>
    body #task-editor-panel .task-creation-types .task-creation-type {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        grid-template-rows: auto 1fr;
        align-items: start;
        justify-items: start;
        gap: 8px 4px;
        min-height: 74px;
        padding: 9px 10px;
        text-align: start;
    }
    #task-editor-panel .task-creation-type > svg { grid-area: 1 / 1; }
    #task-editor-panel .task-type-name { grid-area: 2 / 1 / 3 / -1; overflow-wrap: anywhere; }
    #task-editor-panel .task-creation-type .task-client-badge {
        grid-area: 1 / 2;
        justify-self: end;
        padding: 1px 4px;
        border-radius: 4px;
        background: #e4edff;
        color: #294e91;
        font-size: 9px;
        font-weight: 600;
        line-height: 1.2;
        white-space: nowrap;
    }
    #task-editor-panel .task-creation-type .task-client-badge-unreported { background: #f0ece3; color: #68532f; }
    .schedule-task-editor {
        display: flex;
        min-height: 100%;
        flex: 1;
        flex-direction: column;
        color: #0f172a;
    }

    .schedule-task-body {
        display: flex;
        min-height: 0;
        flex: 1;
        flex-direction: column;
    }

    .schedule-task-main {
        display: grid;
        gap: 0.875rem;
        padding-right: 0.65rem;
        padding-left: 0.65rem;
    }

    .schedule-task-row {
        display: grid;
        grid-template-columns: minmax(6.5rem, 0.33fr) minmax(0, 1fr);
        align-items: center;
        gap: 1.25rem;
    }

    .schedule-task-row > span {
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        color: #334155;
    }

    .schedule-task-control {
        height: 2.625rem;
        width: 100%;
        border-radius: 0.625rem;
        border: 1px solid #cbd5e1;
        background: #fff;
        padding: 0 0.75rem;
        font-size: var(--type-small);
        font-weight: var(--type-weight-medium);
        color: #0f172a;
        outline: none;
        transition: border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
    }

    .schedule-task-control:focus {
        border-color: #0ea5e9;
        box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.22);
        background: #fff;
    }

    .schedule-task-control:disabled,
    .schedule-task-control-static {
        opacity: 1;
        cursor: default;
        color: #0f172a;
        background: #f8fafc;
    }

    .schedule-task-control-static {
        display: flex;
        align-items: center;
        line-height: 1;
        padding-top: 0;
        padding-bottom: 0;
    }

    .schedule-task-control-compact {
        text-align: center;
    }

    .schedule-inline-input {
        max-width: 11rem;
        justify-self: end;
        width: 100%;
    }

    .schedule-single-run-panel {
        margin-top: 0.4rem;
        border: 1px solid #dbe5ef;
        border-radius: 0.875rem;
        background: #f8fafc;
        padding: 1rem 1.25rem;
    }

    .schedule-single-run-panel .mt-7 {
        margin-top: 1.25rem;
    }

    .schedule-single-run-panel h4 {
        font-size: var(--type-body);
        letter-spacing: -0.015em;
    }

    .schedule-recurrence-description {
        line-height: 1.45;
    }

    .schedule-daily-options {
        margin-top: 1.125rem;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.625rem;
    }

    .schedule-daily-choice {
        min-height: 4.5rem;
        cursor: pointer;
        border: 1px solid #dbe5ef;
        border-radius: 0.625rem;
        background: #fff;
        padding: 0.75rem;
        font-size: var(--type-small);
        font-weight: var(--type-weight-medium);
        color: #1e293b;
        transition: background 160ms ease, color 160ms ease, border-color 160ms ease, transform 160ms ease;
    }

    .schedule-daily-choice:hover,
    .schedule-monthly-choice:hover {
        border-color: #7dd3fc;
        transform: translateY(-1px);
    }

    .schedule-daily-choice input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .schedule-daily-choice:has(input[type="radio"]:checked) {
        border-color: #38bdf8;
        background: #eaf7ff;
        color: #075985;
    }

    .schedule-daily-choice:has(input[type="radio"]:focus-visible),
    .schedule-monthly-choice:has(input[type="radio"]:focus-visible) {
        outline: 3px solid rgba(14, 165, 233, 0.25);
        outline-offset: 2px;
    }

    .schedule-daily-every {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .schedule-daily-every-row {
        display: flex;
        align-items: flex-end;
        gap: 0.45rem;
        font-size: var(--type-caption);
    }

    .schedule-daily-number {
        width: 2.75rem;
        height: 1.85rem;
        border: 1px solid #bae6fd;
        border-radius: 0.375rem;
        background: #fff;
        padding: 0 0.25rem;
        text-align: center;
        font-size: var(--type-small);
        outline: none;
    }

    .schedule-weekly-options {
        margin-top: 1rem;
    }

    .schedule-weekly-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(12rem, 0.95fr);
        gap: 2rem;
        align-items: center;
    }

    .schedule-weekly-every {
        display: grid;
        grid-template-columns: auto minmax(4rem, 6.5rem) auto;
        align-items: center;
        gap: 1rem;
        font-size: var(--type-small);
        color: #1e293b;
    }

    .schedule-weekly-number {
        height: 2.625rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.625rem;
        background: #fff;
        padding: 0 0.65rem;
        text-align: center;
        font-size: var(--type-small);
        color: #0f172a;
        outline: none;
    }

    .schedule-weekday-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 0.5rem;
    }

    .schedule-weekday-heading {
        margin-top: 1.35rem;
        border-top: 1px solid rgba(100, 116, 139, 0.18);
        padding-top: 1rem;
    }

    .schedule-weekday-heading p {
        margin-bottom: 0.75rem;
        font-size: var(--type-small);
        font-weight: var(--type-weight-medium);
        color: #0f172a;
    }

    .schedule-weekday-choice {
        cursor: pointer;
    }

    .schedule-weekday-choice input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .schedule-weekday-choice span {
        display: flex;
        min-height: 3rem;
        align-items: center;
        justify-content: center;
        border: 1px solid #dbe5ef;
        border-radius: 0.625rem;
        background: #fff;
        font-size: var(--type-small);
        font-weight: var(--type-weight-medium);
        color: #1e293b;
        transition: background 160ms ease, color 160ms ease, border-color 160ms ease, transform 160ms ease;
    }

    .schedule-weekday-choice:hover span,
    .schedule-month-choice:hover span {
        border-color: #7dd3fc;
        transform: translateY(-1px);
    }

    .schedule-weekday-choice input:checked + span {
        border-color: #38bdf8;
        background: #eaf7ff;
        color: #075985;
    }

    .schedule-weekday-choice input:focus-visible + span,
    .schedule-month-choice input:focus-visible + span {
        outline: 3px solid rgba(14, 165, 233, 0.25);
        outline-offset: 2px;
    }

    .schedule-weekday-summary {
        margin-top: 0.8rem;
        min-height: 1.15rem;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        color: #475569;
        line-height: 1.45;
    }

    .schedule-monthly-options {
        margin-top: 1rem;
    }

    .schedule-monthly-patterns {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 1rem;
    }

    .schedule-monthly-choice {
        min-height: 4.5rem;
        cursor: pointer;
        border: 1px solid #dbe5ef;
        border-radius: 0.625rem;
        background: #fff;
        padding: 0.78rem;
        font-size: var(--type-small);
        font-weight: var(--type-weight-medium);
        color: #1e293b;
        transition: background 160ms ease, color 160ms ease, border-color 160ms ease, transform 160ms ease;
    }

    .schedule-monthly-choice input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .schedule-monthly-choice:has(input[type="radio"]:checked) {
        border-color: #38bdf8;
        background: #eaf7ff;
        color: #075985;
    }

    .schedule-monthly-day-choice,
    .schedule-monthly-ordinal-choice {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .schedule-monthly-number {
        width: 4.1rem;
        height: 2rem;
        align-self: flex-end;
        border: 1px solid #bae6fd;
        border-radius: 0.5rem;
        background: #fff;
        padding: 0 0.35rem;
        text-align: center;
        font-size: var(--type-small);
        color: #0f172a;
        outline: none;
    }

    .schedule-monthly-ordinal-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 0.7rem;
    }

    .schedule-monthly-inline-select {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 0.5rem;
        background: #fff;
        color: inherit;
        font-size: var(--type-caption);
        outline: none;
        padding: 0.35rem;
    }

    .schedule-monthly-choice:has(input[type="radio"]:checked) .schedule-monthly-inline-select option {
        color: #0f172a;
    }

    .schedule-month-heading {
        margin: 1rem 0 0.5rem;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        color: #475569;
    }

    .schedule-month-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0.65rem;
    }

    .schedule-month-choice {
        cursor: pointer;
    }

    .schedule-month-choice input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .schedule-month-choice span {
        display: flex;
        min-height: 2rem;
        align-items: center;
        justify-content: center;
        border: 1px solid #dbe5ef;
        border-radius: 0.5rem;
        background: #fff;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        color: #1e293b;
        transition: background 160ms ease, color 160ms ease, border-color 160ms ease, transform 160ms ease;
    }

    .schedule-month-choice input:checked + span {
        border-color: #38bdf8;
        background: #eaf7ff;
        color: #075985;
    }

    .schedule-month-summary {
        margin-top: 0.7rem;
        min-height: 1.15rem;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        color: #475569;
        line-height: 1.45;
    }

    .schedule-enable-row.schedule-activation-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.65rem;
    }

    .schedule-enable-toggle {
        position: relative;
        display: inline-flex;
        cursor: pointer;
        align-items: center;
    }

    .schedule-enable-toggle input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .schedule-enable-toggle-track {
        position: relative;
        display: inline-flex;
        width: 3.5rem;
        height: 2rem;
        border-radius: 999px;
        background: #475569;
        transition: background-color 180ms ease, box-shadow 180ms ease;
    }

    .schedule-enable-toggle-knob {
        position: absolute;
        top: 0.25rem;
        left: 0.25rem;
        width: 1.5rem;
        height: 1.5rem;
        border-radius: 999px;
        background: #fff;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.18);
        transition: transform 180ms ease;
    }

    .schedule-enable-toggle input:checked + .schedule-enable-toggle-track {
        background: #0ea5e9;
    }

    .schedule-enable-toggle input:checked + .schedule-enable-toggle-track .schedule-enable-toggle-knob {
        transform: translateX(1.5rem);
    }

    .schedule-enable-toggle input:focus-visible + .schedule-enable-toggle-track {
        box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.18);
    }

    .schedule-enable-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.25rem 0.125rem;
    }

    .schedule-enable-copy {
        display: grid;
        gap: 0.2rem;
    }

    .schedule-enable-copy strong {
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        color: #1e293b;
    }

    .schedule-enable-copy small {
        font-size: var(--type-caption);
        line-height: 1.4;
        color: #64748b;
    }

    .schedule-preview {
        border: 1px solid #dbe5ef;
        border-radius: 0.75rem;
        background: #fff;
        padding: 0.8rem 1rem;
    }

    .schedule-preview-label {
        display: block;
        margin-bottom: 0.25rem;
        color: #64748b;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0.07em;
        text-transform: uppercase;
    }

    .schedule-preview p {
        margin: 0;
        color: #334155;
        font-size: var(--type-small);
        line-height: 1.5;
    }

    .schedule-task-footer {
        margin-top: auto;
        display: flex;
        justify-content: flex-end;
        gap: 0.625rem;
        border-top: 1px solid #e2e8f0;
        padding-top: 1rem;
    }

    .schedule-task-footer button {
        min-height: 2.75rem;
        border-radius: 0.625rem;
        padding: 0 1rem;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        transition: background 160ms ease, border-color 160ms ease, transform 160ms ease;
    }

    .schedule-task-footer button:hover:not(:disabled) {
        transform: translateY(-1px);
    }

    .schedule-task-footer button:focus-visible {
        outline: 3px solid rgba(14, 165, 233, 0.25);
        outline-offset: 2px;
    }

    .schedule-task-cancel {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #334155;
    }

    .schedule-task-cancel:hover {
        background: #f8fafc;
    }

    .schedule-task-submit {
        min-width: 11rem;
        border: 1px solid #0284c7;
        background: #0284c7;
        color: #fff;
    }

    .schedule-task-submit:hover:not(:disabled) {
        background: #0369a1;
    }

    .schedule-task-submit:disabled {
        cursor: wait;
        opacity: 0.65;
    }

    @media (prefers-reduced-motion: reduce) {
        .schedule-task-control,
        .schedule-daily-choice,
        .schedule-monthly-choice,
        .schedule-weekday-choice span,
        .schedule-month-choice span,
        .schedule-task-footer button {
            transition: none;
        }
    }

    @media (max-width: 640px) {
        .schedule-task-row {
            grid-template-columns: 1fr;
            gap: 0.45rem;
        }

        .schedule-task-main {
            padding-right: 0;
            padding-left: 0;
        }

        .schedule-inline-input {
            max-width: none;
            justify-self: stretch;
        }

        .schedule-daily-options,
        .schedule-monthly-patterns,
        .schedule-month-grid {
            grid-template-columns: 1fr;
        }

        .schedule-weekly-row,
        .schedule-weekday-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
