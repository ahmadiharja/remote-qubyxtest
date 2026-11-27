<form method="post" action="{{ route('operations.policies.revision', $selectedPolicy->id) }}" id="policy-settings-form-{{ $selectedPolicy->id }}" class="native-policy-editor np-preset-form" novalidate @input.capture="markDirty($event)" @change.capture="markDirty($event)" @submit.prevent="const invalid = [...$el.elements].find(item => item.willValidate &amp;&amp; !item.checkValidity()); if (invalid) { editAux = false; editStep = Number(invalid.closest('[data-edit-preset-step]')?.dataset.editPresetStep || 2); if (invalid?.closest('details')) invalid.closest('details').open = true; } saveEditor($event)" data-policy-editor>
    @csrf
    <input type="hidden" name="expected_version" value="{{ $selectedPolicy->current_version }}">
    <input type="hidden" name="settings[template_origin]" x-model="settings.template_origin">
    <div class="qaw-editor-scroll np-preset-body">
    <div x-show="persistError" class="native-policy-callout is-error" role="alert" x-text="persistError"></div>
    <section class="native-policy-editor-body np-preset-section np-preset-edit-details" data-edit-preset-step="1" x-show="!editAux &amp;&amp; editStep === 1">
        <div class="np-preset-heading qaw-section-heading"><h4>Preset details</h4>@include('operations.partials.policy-info', ['label'=>'Preset details', 'text'=>'Save a revision to update this preset. Its existing assignments remain in place.', 'placement'=>'start', 'iconAsset'=>asset('images/policy-preset-panes/1e37e120-ec71-4cae-abac-55d15d950b61.svg')])</div>
        <div class="np-preset-fields">
            <label class="np-preset-field"><span class="op-label">Name</span><input class="op-input" name="name" maxlength="120" required value="{{ old('name', $selectedPolicy->name) }}" @readonly($selectedPolicy->managed_default) @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)></label>
            <label class="np-preset-field"><span class="op-label">Description (optional)</span><textarea class="op-input" name="description" maxlength="2000" rows="3" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)>{{ old('description', $selectedPolicy->description) }}</textarea></label>
        </div>
    </section>
    <section class="native-policy-editor-body np-preset-section np-preset-edit-settings" data-edit-preset-step="2" data-policy-kind="{{ $selectedPolicy->kind }}" x-show="!editAux &amp;&amp; editStep === 2" x-cloak>
        @if($selectedPolicy->kind === 'qa')
            <div class="native-policy-fields np-preset-fields">
                <label class="np-preset-field"><span class="op-label">Regulation</span><input class="op-input np-preset-native-key" name="settings[regulation]" list="edit-policy-regulations" x-model="settings.regulation" @change="regulationChanged()" maxlength="100" required @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at) placeholder="Exact native key"><datalist id="edit-policy-regulations"><template x-for="option in options('UsedRegulation')" :key="option.key"><option :value="option.key" :label="option.label"></option></template></datalist></label>
                <label class="np-preset-field" for="policy-classification-value"><span class="op-label">Room class</span><input id="policy-classification-value" aria-label="Room class" class="op-input np-preset-native-key" name="settings[classification]" list="edit-policy-classes" x-model="settings.classification" maxlength="100" required @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at) placeholder="Exact native key"><datalist id="edit-policy-classes"><template x-for="option in classificationOptions()" :key="option.key"><option :value="option.key" :label="option.label"></option></template></datalist></label>
                <label class="np-preset-field" for="policy-body-region-value"><span class="op-label">Body region (optional)</span><input id="policy-body-region-value" aria-label="Body region" class="op-input" name="settings[body_region]" x-model="settings.body_region" maxlength="120" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at) placeholder="Leave blank if unused"></label>
                <label class="native-policy-checkbox np-preset-checkbox"><input type="hidden" name="settings[auto_daily_tests]" value="0"><input type="checkbox" name="settings[auto_daily_tests]" value="1" x-model="settings.auto_daily_tests" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><span><strong>Start daily tests automatically</strong></span></label>
            </div>
            <section class="np-preset-room-reference" x-show="settings.regulation === 'DIN 6868-157'" x-cloak>
                <h4>Room class reference for DIN 6868-157 regulation</h4>
                <p>Choose the Room Class above. Its native value syncs to compatible PerfectLum clients when this policy applies; these descriptions are guidance only and are not sent.</p>
                <ol>
                    @foreach([
                        ['1', 'Projection radiography: chest, skeleton, and abdomen.'],
                        ['2', 'Computed tomography.'],
                        ['3', 'Fluoroscopy, all applications.'],
                        ['4', 'Repeated review of a known or already evaluated diagnosis, such as repositioning or screw removal, without a therapy decision.'],
                        ['5', 'Dental digital volume tomography, intraoral X-ray, panoramic and cephalometric imaging, dental skull films, and hand X-rays for skeletal growth.'],
                        ['6', 'Intraoral X-ray, panoramic and cephalometric imaging, dental skull films, and hand X-rays for skeletal growth; excludes dental digital volume tomography.'],
                    ] as [$roomCode, $roomDescription])
                        <li><img src="{{ asset('images/policy-preset-panes/bf5ee653-e13d-44ec-b9f1-061ed11e3ba7.svg') }}" alt="" aria-hidden="true"><strong>RC {{ $roomCode }}</strong><span>{{ $roomDescription }}</span></li>
                    @endforeach
                </ol>
                <span class="np-preset-room-end" aria-hidden="true"><img src="{{ asset('images/policy-preset-panes/bf5ee653-e13d-44ec-b9f1-061ed11e3ba7.svg') }}" alt=""></span>
                <p>Mammography and mammographic stereotaxy remain separate Room Class choices in the list above.</p>
            </section>
        @else
            <section class="np-preset-section">
                <div class="np-preset-heading qaw-section-heading"><h4>Response &amp; color</h4>@include('operations.partials.policy-info', ['label'=>'Response and color', 'text'=>'Template values are sent as Custom settings. Built-in native preset codes are not used.', 'placement'=>'start', 'iconAsset'=>asset('images/policy-preset-panes/1e37e120-ec71-4cae-abac-55d15d950b61.svg')])<span class="np-preset-rule" aria-hidden="true"><img src="{{ asset('images/policy-preset-panes/5a7cc399-2cb1-41a6-a170-ed5fe3330094.svg') }}" alt=""></span></div>
                <div class="native-policy-fields np-preset-fields">
                    <label class="np-preset-field" for="policy-template-value"><span class="op-label">Fill from template</span><select id="policy-template-value" aria-label="Fill from template" class="op-input" @change="applyTemplate($event.target.value); $event.target.value = ''" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><option value="">Choose template</option><option value="dicom_gray">DICOM grayscale</option><option value="dicom_d65">DICOM + D65</option><option value="cie_l_d65">CIE L* + D65</option></select></label>
                    <label class="np-preset-field"><span class="op-label">Luminance response</span><input class="op-input np-preset-native-key" name="settings[response]" list="edit-policy-responses" x-model="settings.response" maxlength="80" required @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at) placeholder="DICOM"><datalist id="edit-policy-responses"><template x-for="option in options('CalibrationType')" :key="option.key"><option :value="option.key" :label="option.label"></option></template></datalist></label>
                    <label class="np-preset-field" x-show="settings.response === 'Gamma'"><span class="op-label">Gamma</span><input class="op-input" type="number" name="settings[gamma]" x-model="settings.gamma" step="0.1" min="1" max="2.8" :required="settings.response === 'Gamma'" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)></label>
                    <label class="np-preset-field"><span class="op-label">Gamut</span><input class="op-input np-preset-native-key" name="settings[gamut]" list="edit-policy-gamuts" x-model="settings.gamut" maxlength="80" required @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at) placeholder="native"><datalist id="edit-policy-gamuts"><template x-for="option in options('gamut_name')" :key="option.key"><option :value="option.key" :label="option.label"></option></template></datalist></label>
                    <label class="native-policy-checkbox np-preset-checkbox"><input type="hidden" name="settings[icc]" value="0"><input type="checkbox" name="settings[icc]" value="1" x-model="settings.icc" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><span><strong>Create ICC profile</strong></span></label>
                </div>
            </section>
            <section class="np-preset-section">
                <div class="np-preset-heading qaw-section-heading"><h4>Luminance target</h4>@include('operations.partials.policy-info', ['label'=>'Luminance targets', 'text'=>'Native mode leaves the display’s own luminance behavior in control.', 'placement'=>'start', 'iconAsset'=>asset('images/policy-preset-panes/1e37e120-ec71-4cae-abac-55d15d950b61.svg')])<span class="np-preset-rule" aria-hidden="true"><img src="{{ asset('images/policy-preset-panes/82ff2397-cb93-4902-bba3-2dd651b3dc30.svg') }}" alt=""></span></div>
                <div class="np-preset-luminance-row">
                    <div class="np-preset-target-pair">
                        <label class="np-preset-field"><span class="op-label">Max luminance</span><select class="op-input" name="settings[white_mode]" x-model="settings.white_mode" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><option value="native">Native</option><option value="target">Target value</option></select></label>
                        <label class="np-preset-field np-preset-target-value"><span class="op-label">cd/m²</span><input aria-label="Maximum luminance value" class="op-input" type="number" name="settings[white_value]" x-model="settings.white_value" step="any" min="1" max="10000" x-show="settings.white_mode === 'target'" :required="settings.white_mode === 'target'" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><input aria-label="Native maximum luminance" class="op-input" type="text" disabled x-show="settings.white_mode !== 'target'" tabindex="-1"></label>
                    </div>
                    <div class="np-preset-target-pair">
                        <label class="np-preset-field"><span class="op-label">Min luminance</span><select class="op-input" name="settings[black_mode]" x-model="settings.black_mode" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><option value="native">Native</option><option value="target">Target value</option></select></label>
                        <label class="np-preset-field np-preset-target-value"><span class="op-label">cd/m²</span><input aria-label="Minimum luminance value" class="op-input" type="number" name="settings[black_value]" x-model="settings.black_value" step="any" min="0" max="100" x-show="settings.black_mode === 'target'" :required="settings.black_mode === 'target'" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><input aria-label="Native minimum luminance" class="op-input" type="text" disabled x-show="settings.black_mode !== 'target'" tabindex="-1"></label>
                    </div>
                </div>
            </section>
            <section class="np-preset-section">
                <div class="np-preset-heading qaw-section-heading"><h4>White point</h4>@include('operations.partials.policy-info', ['label'=>'White point', 'text'=>'Preset and custom temperature choices preserve their native adjustment mode.', 'placement'=>'start', 'iconAsset'=>asset('images/policy-preset-panes/1e37e120-ec71-4cae-abac-55d15d950b61.svg')])<span class="np-preset-rule" aria-hidden="true"><img src="{{ asset('images/policy-preset-panes/806e4557-51cf-406c-a309-67909fc4605f.svg') }}" alt=""></span></div>
                <div class="np-preset-whitepoint-row">
                    <label class="np-preset-field"><span class="op-label">Color temperature</span><select class="op-input" name="settings[temperature_mode]" x-model="settings.temperature_mode" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><option value="native">Native</option><option value="preset">Native preset</option><option value="custom">Custom Kelvin</option></select></label>
                    <label class="np-preset-field np-preset-target-value"><span class="op-label">Kelvin</span><input aria-label="Custom color temperature" class="op-input" type="number" name="settings[custom_kelvin]" x-model="settings.custom_kelvin" min="4000" max="12000" x-show="settings.temperature_mode === 'custom'" :required="settings.temperature_mode === 'custom'" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><input aria-label="Native color temperature" class="op-input" type="text" disabled x-show="settings.temperature_mode !== 'custom'" tabindex="-1"></label>
                </div>
                <label class="np-preset-field" x-show="settings.temperature_mode === 'preset'"><span class="op-label">Temperature preset</span><input class="op-input np-preset-native-key" name="settings[temperature_choice]" list="edit-policy-temperatures" x-model="settings.temperature_choice" maxlength="20" :required="settings.temperature_mode === 'preset'" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at) placeholder="Native preset code"><datalist id="edit-policy-temperatures"><template x-for="option in temperatureOptions()" :key="option.key"><option :value="option.key" :label="option.label"></option></template></datalist></label>
            </section>
            <section class="np-preset-section">
                <div class="np-preset-heading qaw-section-heading"><h4>Advanced · Workstation schedule</h4>@include('operations.partials.policy-info', ['label'=>'Advanced · Workstation schedule', 'text'=>'This optional schedule applies to supported displays on assigned workstations. Review existing schedules to avoid duplicate tasks.', 'placement'=>'start', 'iconAsset'=>asset('images/policy-preset-panes/1e37e120-ec71-4cae-abac-55d15d950b61.svg')])<span class="np-preset-rule" aria-hidden="true"><img src="{{ asset('images/policy-preset-panes/0e24c1ba-456d-4aff-a906-8292fb067c27.svg') }}" alt=""></span></div>
                <div class="native-policy-fields np-preset-fields">
            <label><span class="op-label">Repeat</span><select class="op-input" name="schedule[type]" x-model="schedule.type" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><option value="none">No scheduled task</option><option value="once">Once</option><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="semiannual">Every six months</option><option value="annual">Yearly</option></select></label>
            <label x-show="schedule.type !== 'none'"><span class="op-label">Start date</span><input class="op-input" type="date" name="schedule[start_date]" x-model="schedule.start_date" :required="schedule.type !== 'none'" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)></label>
            <label x-show="schedule.type !== 'none'"><span class="op-label">Local time in each Facility</span><input class="op-input" type="time" name="schedule[start_time]" x-model="schedule.start_time" :required="schedule.type !== 'none'" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)></label>
            <label x-show="schedule.type === 'weekly'"><span class="op-label">Day of week</span><select class="op-input" name="schedule[day_of_week]" x-model="schedule.day_of_week" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)><option value="">Use start date</option>@foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)<option value="{{ $loop->iteration }}">{{ $day }}</option>@endforeach</select></label>
            <label x-show="schedule.type === 'monthly'"><span class="op-label">Day of month</span><input class="op-input" type="number" name="schedule[day_of_month]" x-model="schedule.day_of_month" min="1" max="31" placeholder="Use start date" @disabled(!$canEditSelectedPolicy || $selectedPolicy->archived_at)></label>
        </div>

            </section>
        @endif
        <details class="qaw-form-disclosure"><summary>Reference workstation <span>Optional</span></summary>
        <div class="native-policy-reference-search"><label><span class="op-label">Find reference workstation · optional</span><input class="op-input" type="search" x-model="editorReferenceQuery" @input.debounce.300ms="loadEditorReferences()" placeholder="Search across Facilities"></label><div class="native-policy-catalog-bar"><label><span class="op-label">Reference workstation · optional</span><select class="op-input" x-model="catalogWorkstation" @change="loadCatalog()"><option value="">No reference selected</option>@foreach($editorWorkstations as $workstation)<option value="{{ $workstation->id }}">{{ $workstation->name ?: 'Workstation #'.$workstation->id }}</option>@endforeach<template x-for="station in editorReferences.filter((item) => !@js($editorWorkstations->pluck('id')->map(fn ($id) => (int)$id)->all()).includes(Number(item.id)))" :key="station.id"><option :value="station.id" x-text="`${station.name} · ${station.facility_name}`"></option></template></select></label><div data-pl-skeleton="list" role="status" aria-label="Loading settings…" x-cloak x-show="catalogBusy || editorReferencesBusy" class="native-policy-catalog-note">Loading settings…</div><span class="native-policy-catalog-note is-error" x-show="catalogError" x-text="catalogError"></span></div></div>
        </details>
    </section>
    <div class="native-policy-editor-body" x-show="editAux &amp;&amp; activeTab === 'schedule'" data-edit-preset-aux="schedule" x-cloak>
        @if($selectedPolicy->kind === 'qa')
            <div class="qaw-section-heading"><h3>PC test suite</h3>@include('operations.partials.policy-info', ['label'=>'PC test suite','text'=>'The PC generates these tests from its regulation and daily-test setting.','placement'=>'start', 'iconAsset'=>asset('images/policy-preset-panes/1e37e120-ec71-4cae-abac-55d15d950b61.svg')])</div>
            <div class="native-policy-callout">After changing regulation or room class, check the active test suite in PerfectLum 4.0 build 2267 or 4.1.27 before starting QA; restart if it still shows the previous suite. Matching settings confirm delivery; QA results require completed tests.</div>
            @php
                // The controller already scopes these tasks to workstations using this policy.
                $visibleQaTasks = collect($qaTasks ?? []);
            @endphp
            @if($visibleQaTasks->isEmpty())<div class="native-policy-empty-small">No client-discovered QA tasks are available for workstations using this policy. Connect PerfectLum and let it report its QA task inventory.</div>
            @else
                <div class="native-policy-qa-tasks"><div class="native-policy-qa-heading"><strong>Client-discovered tasks</strong><span>{{ $visibleQaTasks->count() }} shown · times in each workstation’s Facility timezone</span></div>
                @foreach($visibleQaTasks as $task)
                    @php
                        $nextUnix = filter_var($task->nextdate, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                        $taskTimezone = $task->facility_timezone ?: 'UTC';
                        $nextAt = $nextUnix ? \Carbon\Carbon::createFromTimestamp((int) $nextUnix, 'UTC')->setTimezone($taskTimezone) : null;
                        $steps = data_get($qaStepCatalogs ?? [], $task->workstation_id.'.count');
                    @endphp
                    <div class="native-policy-qa-task"><div class="native-policy-qa-task-main"><strong>{{ $task->name ?: 'QA task #'.$task->id }}</strong><span>{{ $task->workstation_name ?: 'Workstation #'.$task->workstation_id }} · {{ $task->display_model ?: 'Display #'.$task->display_id }}</span><small>Client task key {{ $task->taskKey ?: 'unreported' }} · {{ $steps === null ? 'Test steps not reported' : $steps.' discovered steps' }}</small></div><div class="native-policy-qa-task-next"><span>Next run</span><strong>{{ $nextAt?->format('d M Y · H:i') ?? 'Not reported' }}</strong><small>{{ $task->sync == 0 ? 'Next date queued for sync' : 'Client-reported date' }}</small></div>
                    @if($canEditSelectedPolicy && !$selectedPolicy->archived_at)
                        <div class="native-policy-qa-nextdate-form"><label><span class="op-label">New date</span><input form="policy-qa-next-{{ $task->id }}" class="op-input" type="date" name="next_date" value="{{ $nextAt?->format('Y-m-d') }}" required></label><label><span class="op-label">{{ $taskTimezone }} time</span><input form="policy-qa-next-{{ $task->id }}" class="op-input" type="time" name="next_time" value="{{ $nextAt?->format('H:i') }}" required></label><button form="policy-qa-next-{{ $task->id }}" type="submit" class="op-btn" :disabled="persistBusy">Queue date</button></div>
                    @endif</div>
                @endforeach</div>
            @endif
        @else<div class="qaw-section-heading"><h3>Calibration schedule status</h3>@include('operations.partials.policy-info', ['label'=>'Calibration schedule','text'=>'This optional schedule applies to supported displays on assigned workstations. Review existing schedules to avoid duplicate tasks.','placement'=>'start', 'iconAsset'=>asset('images/policy-preset-panes/1e37e120-ec71-4cae-abac-55d15d950b61.svg')])</div>
        @php
            $calibrationScheduleRows = collect($calibrationScheduleTargets ?? []);
            $calibrationTimezone = $facilities->firstWhere('id', $selectedPolicy->facility_id)?->timezone ?: 'UTC';
            $scheduleStateLabels = [
                'waiting_settings' => 'Waiting for settings',
                'needs_reschedule' => 'Needs reschedule',
                'queued' => 'Queued for client',
                'sent_unconfirmed' => 'Sent · unconfirmed',
                'observed' => 'Received by client',
                'completed' => 'Completed',
                'disabled' => 'Disabled',
                'retire_queued' => 'Removal queued',
                'removal_unconfirmed' => 'Removal sent · unconfirmed',
                'released' => 'Released',
                'blocked' => 'Blocked',
                'conflict' => 'Manual change conflict',
            ];
        @endphp
        <div class="native-policy-schedule-status" aria-label="Calibration schedule delivery status">
            <div class="native-policy-qa-heading"><strong>Display schedule status</strong><span>{{ $calibrationScheduleRows->count() }} shown · times in {{ $calibrationTimezone }}</span></div>
            @forelse($calibrationScheduleRows as $scheduleTarget)
                @php
                    $nextUnix = filter_var($scheduleTarget->nextrun, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $nextAt = $nextUnix ? \Carbon\Carbon::createFromTimestamp((int) $nextUnix, 'UTC')->setTimezone($calibrationTimezone) : null;
                    $scheduleState = (string) $scheduleTarget->state;
                    $scheduleTone = in_array($scheduleState, ['blocked', 'conflict', 'needs_reschedule'], true) ? 'bad' : (in_array($scheduleState, ['queued', 'sent_unconfirmed'], true) ? 'info' : 'muted');
                    if ($scheduleState === 'completed') $scheduleTone = (int) $scheduleTarget->task_status === 0 ? 'good' : 'bad';
                @endphp
                <div class="native-policy-schedule-row">
                    <div class="native-policy-qa-task-main"><strong>{{ $scheduleTarget->workstation_name ?: 'Workstation #'.$scheduleTarget->workstation_id }}</strong><span>{{ $scheduleTarget->display_model ?: 'Display #'.$scheduleTarget->display_id }} · v{{ $scheduleTarget->policy_version }}</span><small>{{ $scheduleTarget->reason ?: 'No additional status reported' }}</small></div>
                    <div class="native-policy-schedule-row-end"><span class="native-policy-chip" data-tone="{{ $scheduleTone }}">{{ $scheduleState === 'completed' ? 'Completed · '.((int) $scheduleTarget->task_status === 0 ? 'passed' : 'failed') : ($scheduleStateLabels[$scheduleState] ?? ucfirst(str_replace('_', ' ', $scheduleState))) }}</span><span>{{ $nextAt && !in_array($scheduleState, ['released', 'retire_queued', 'removal_unconfirmed'], true) ? 'Next planned · '.$nextAt->format('d M Y · H:i') : 'No active next run' }}</span><small>{{ $scheduleTarget->task_id ? 'Server task #'.$scheduleTarget->task_id : 'No client task yet' }}</small></div>
                </div>
            @empty
                <div class="native-policy-empty-small">No calibration schedule has been prepared for displays using this policy. Scheduled tasks appear after supported settings and display inventory are available.</div>
            @endforelse
        </div>
        <p class="native-policy-schedule-note">Received confirms delivery. Completed requires a matching client report.</p>
        @endif
    </div>
    <div class="native-policy-editor-body" x-show="editAux &amp;&amp; activeTab === 'assigned'" data-edit-preset-aux="assigned" x-cloak><div class="native-policy-section-heading"><h3>{{ $selectedPolicy->managed_default ? 'Default coverage' : 'Assigned to' }}</h3><p>{{ $selectedPolicy->managed_default ? 'This managed policy applies automatically to all Facilities. Explicit Facility, Workgroup, and Workstation assignments take precedence.' : 'Closest explicit assignment wins. Removing an override restores the nearest ancestor policy or Qubyx default.' }}</p></div>@if($selectedPolicy->managed_default)<div class="native-policy-callout">No assignment is required. Individual workstation delivery may show Blocked if its client catalog is incompatible.</div>@else @forelse($selectedPolicy->assignments as $assignment)<div class="native-policy-assignment-row"><div><strong>{{ ucfirst($assignment->scope_type) }} #{{ $assignment->scope_id }}</strong><span>Direct · {{ $selectedPolicy->name }} · v{{ $selectedPolicy->current_version }}</span></div>@if($canWrite && !$selectedPolicy->archived_at)<button type="button" @click="document.getElementById('policy-configuration').close(); removeAssignment({ id: {{ $assignment->id }}, policy_id: {{ $selectedPolicy->id }}, policy_version: {{ $selectedPolicy->current_version }}, kind: '{{ $selectedPolicy->kind }}', scope_type: '{{ $assignment->scope_type }}', scope_id: {{ $assignment->scope_id }} })" class="op-btn op-btn-danger">Remove override</button>@endif</div>@empty<div class="native-policy-empty-small">No direct assignments. Use Attach or drag this policy onto the tree.</div>@endforelse
@if($canWrite && !$selectedPolicy->archived_at && $nativeDefinition)<button class="op-btn" type="button" @click="document.getElementById('policy-configuration').close(); openPicker(selectedPolicy)">Attach to target</button>@endif @endif</div>
    <div class="native-policy-editor-body" x-show="editAux &amp;&amp; activeTab === 'activity'" data-edit-preset-aux="activity" x-cloak><div class="qaw-section-heading"><h3>Revision history</h3></div>@forelse($selectedPolicy->revisions as $revision)<div class="native-policy-revision-row"><span class="native-policy-revision-number">v{{ $revision->version }}</span><span>{{ $revision->created_at?->format('d M Y · H:i') ?: 'Date unavailable' }}</span><span>{{ ($revision->definition['schema'] ?? '') === 'perfectlum-native-v1' ? 'Native PerfectLum' : 'Historical definition' }}</span>@if($canEditSelectedPolicy && !$selectedPolicy->archived_at && $revision->version != $selectedPolicy->current_version && ($revision->definition['schema'] ?? null) === 'perfectlum-native-v1')<button type="submit" form="policy-restore-{{ $revision->version }}" class="op-btn">Restore as new revision</button>@endif</div>@empty<div class="native-policy-empty-small">Draft. Save settings to create the first revision.</div>@endforelse</div>
    </div>
</form>
@if($selectedPolicy->kind === 'qa' && $canEditSelectedPolicy && !$selectedPolicy->archived_at)
    @foreach($visibleQaTasks ?? [] as $task)
        <form id="policy-qa-next-{{ $task->id }}" method="post" action="{{ route('operations.policies.qa-nextdate', $task->id) }}" @submit.prevent="saveQaNextDate($event)" class="hidden">@csrf<input type="hidden" name="policy_id" value="{{ $selectedPolicy->id }}"><input type="hidden" name="expected_nextdate" value="{{ $task->nextdate }}"></form>
    @endforeach
@endif
@foreach($selectedPolicy->assignments as $assignment)<form id="policy-remove-{{ $assignment->id }}" method="post" action="{{ route('operations.policies.unassign', $assignment->id) }}" class="hidden">@csrf</form>@endforeach

@if($canEditSelectedPolicy && !$selectedPolicy->archived_at)
    @foreach($selectedPolicy->revisions as $revision)
        @if($revision->version != $selectedPolicy->current_version && ($revision->definition['schema'] ?? null) === 'perfectlum-native-v1')
            <form id="policy-restore-{{ $revision->version }}" method="post" action="{{ route('operations.policies.restore', [$selectedPolicy->id, $revision->version]) }}" @submit.prevent="restoreRevision($event, {{ $revision->version }})" class="hidden">@csrf<input type="hidden" name="expected_version" value="{{ $selectedPolicy->current_version }}"></form>
        @endif
    @endforeach
@endif
