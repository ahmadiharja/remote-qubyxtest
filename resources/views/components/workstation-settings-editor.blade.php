@props([
    'title' => 'Workstation Settings',
    'description' => 'Select target facilities, workgroups, or workstations, then open a bulk configuration workspace.',
    'multiple' => true,
    'treeData' => [],
    'optionCatalog' => [],
    'showHeaderIcon' => true,
    'rulesTitle' => null,
    'rulesItems' => null,
])

@php
    $settingsText = [
        'application' => __('Application'),
        'displayCalibration' => __('Display calibration'),
        'qualityAssurance' => __('Quality assurance'),
        'location' => __('Location'),
        'moveToWorkgroup' => __('Move to workgroup'),
        'moveWorkstations' => __('Move workstations'),
        'facility' => __('Facility'),
        'facilities' => __('Facilities'),
        'workgroup' => __('Workgroup'),
        'workgroups' => __('Workgroups'),
        'workstation' => __('Workstation'),
        'workstations' => __('Workstations'),
        'unitsOfLength' => __('Units of length'),
        'unitsOfLuminance' => __('Units of luminance'),
        'ambientConditionsStable' => __('Ambient conditions stable'),
        'preset' => __('Preset'),
        'luminanceResponse' => __('Luminance response'),
        'maxLuminance' => __('Max luminance'),
        'regulation' => __('Regulation'),
        'displayCategory' => __('Display category'),
        'enableDisplayEnergySaveMode' => __('Enable display energy save mode'),
        'start' => __('Start'),
        'end' => __('End'),
        'createDisplayIccProfile' => __('Create display ICC profile'),
        'facilityLabel' => __('Facility label'),
        'destinationWorkgroup' => __('Destination workgroup'),
        'noOptionsFound' => __('No options found'),
        'noMatchingTargets' => __('No matching targets.'),
        'noWorkstations' => __('The selected targets have no workstations to configure.'),
        'moveAcrossFacilities' => __('Move to workgroup is available only when the selected workstations share one facility.'),
        'selectRegulation' => __('Select regulation'),
        'selectDestinationWorkgroup' => __('Select a destination workgroup'),
        'moveUnavailable' => __('Move unavailable'),
        'loadingWorkstationSettings' => __('Loading workstation settings...'),
        'failedToLoadWorkstationSettings' => __('Failed to load workstation settings.'),
        'failedToSaveSettings' => __('Failed to save settings for one or more selected targets.'),
    ];
@endphp

@php
    $editorRulesTitle = $rulesTitle ?? __('Selection rules');
    $editorRulesItems = $rulesItems ?? [
        __('Facility and Workgroup targets expose Application and Display calibration only.'),
        __('Workstation targets also expose Quality assurance, Location, and Move to workgroup.'),
        __('Move to workgroup stays disabled when selected workstations belong to different facilities.'),
    ];
@endphp

@include('components.preference-conflict-review')
<section class="settings-editor">
    <style>
        #settings-browser-panel summary {
            list-style: none;
        }

        #settings-browser-panel summary::-webkit-details-marker {
            display: none;
        }

        #settings-browser-panel .settings-browser-chevron,
        #settings-rules .settings-rules-chevron {
            transition: transform 160ms ease;
        }

        #settings-browser-panel details[open] > summary .settings-browser-chevron,
        #settings-rules[open] > summary .settings-rules-chevron {
            transform: rotate(180deg);
        }

        #settings-rules summary {
            list-style: none;
        }

        #settings-rules summary::-webkit-details-marker {
            display: none;
        }
    </style>

    <div class="mb-4">
        <x-page-header :title="$title" :description="$description" :icon="$showHeaderIcon ? 'layout-grid' : 'sliders-horizontal'" />
    </div>

    <div class="grid gap-3 xl:grid-cols-[28rem_minmax(0,1fr)]">
        <aside class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-[1.05rem] font-bold tracking-tight text-slate-900">{{ __('Targets') }}</h2>
                <span id="settings-browser-count" class="inline-flex shrink-0 items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-500">0 facilities</span>
            </div>

            <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-1">
                <div class="grid grid-cols-3 gap-1" id="settings-target-type-buttons">
                    <button type="button" data-target-type="facility" class="settings-target-type rounded-md px-3 py-2 text-sm font-semibold transition">{{ __('Facility') }}</button>
                    <button type="button" data-target-type="workgroup" class="settings-target-type rounded-md px-3 py-2 text-sm font-semibold transition">{{ __('Workgroup') }}</button>
                    <button type="button" data-target-type="workstation" class="settings-target-type rounded-md px-3 py-2 text-sm font-semibold transition">{{ __('Workstation') }}</button>
                </div>
            </div>

            <div class="mt-3 flex items-center gap-2">
                <div class="relative min-w-0 flex-1">
                    <input id="settings-browser-search" type="search" placeholder="{{ __('Search facilities...') }}" aria-label="{{ __('Search targets') }}" class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 pr-9 text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                    </span>
                </div>
                <button id="settings-expand-toggle" type="button" class="h-10 shrink-0 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:cursor-not-allowed disabled:opacity-50" aria-expanded="false">{{ __('Expand all') }}</button>
            </div>

            <div id="settings-browser-panel" class="mt-3 h-[calc(100vh-16rem)] min-h-80 space-y-1.5 overflow-auto rounded-lg border border-slate-200 bg-slate-50 p-2" role="region" aria-label="{{ __('Target list') }}"></div>
        </aside>

        <section class="self-start rounded-xl border border-slate-200 bg-white p-4" aria-labelledby="settings-selection-heading">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="settings-selection-heading" class="text-[1.05rem] font-bold tracking-tight text-slate-900">{{ __('Selection') }}</h2>
                    <p id="settings-selection-summary" class="mt-1 text-[13px] tabular-nums text-slate-500" aria-live="polite">0 selected · 0 workstations affected</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button id="settings-clear-selection" type="button" class="hidden h-10 rounded-lg px-3 text-xs font-semibold text-slate-500 transition hover:bg-slate-50 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500">{{ __('Clear all') }}</button>
                    <button id="settings-open-config" type="button" class="inline-flex h-10 items-center justify-center rounded-lg bg-sky-500 px-4 text-sm font-semibold text-white transition hover:bg-sky-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500" disabled>{{ __('Bulk configure') }}</button>
                </div>
            </div>

            <div id="settings-selected-empty" class="mt-4 rounded-lg border border-dashed border-slate-200 bg-slate-50 px-4 py-5 text-sm text-slate-500">
                {{ __('Select one or more targets to continue.') }}
            </div>
            <div id="settings-selected-list" class="mt-4 hidden flex-wrap gap-2"></div>
            <p id="settings-selection-note" class="mt-3 hidden text-[13px] text-amber-700" role="status"></p>

            <div id="settings-config-availability" class="mt-4 hidden border-t border-slate-100 pt-3">
                <p class="text-xs font-medium text-slate-500">{{ __('Available settings') }}</p>
                <div id="settings-config-chips" class="mt-2 flex flex-wrap gap-2"></div>
            </div>

            <details id="settings-rules" class="mt-4 border-t border-slate-100 pt-3">
                <summary class="flex cursor-pointer items-center justify-between gap-3 text-[13px] font-medium text-slate-600 hover:text-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500">
                    <span>{{ $editorRulesTitle }}</span>
                    <svg class="settings-rules-chevron h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </summary>
                <ul class="mt-3 list-disc space-y-1.5 pl-4 text-[13px] leading-5 text-slate-500">
                    @foreach($editorRulesItems as $editorRulesItem)
                        <li>{{ $editorRulesItem }}</li>
                    @endforeach
                </ul>
            </details>
        </section>
    </div>

    <div id="settings-config-modal" class="fixed inset-0 z-[90] hidden">
        <div id="settings-config-overlay" class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm opacity-0 transition-opacity duration-200 ease-out"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4">
            <div id="settings-config-panel" role="dialog" aria-modal="true" aria-labelledby="settings-modal-title" class="relative flex h-[min(90vh,56rem)] w-full max-w-5xl translate-y-4 scale-[0.98] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white opacity-0 shadow-2xl transition duration-200 ease-out">
                <div class="border-b border-slate-200 px-5 py-4">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-sky-500">{{ __('Bulk configure') }}</p>
                            <h3 id="settings-modal-title" class="mt-1 text-[1.35rem] font-bold tracking-tight text-slate-900">{{ __('Configure workstation preferences') }}</h3>
                            <p id="settings-modal-subtitle" class="mt-1 text-sm text-slate-500">{{ __('Review the allowed tabs for the selected targets, then save the current section.') }}</p>
                        </div>
                        <button id="settings-modal-close" type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-400 transition hover:border-slate-300 hover:text-slate-700" aria-label="{{ __('Close bulk configure modal') }}">
                            <span class="text-xl leading-none">&times;</span>
                        </button>
                    </div>
                    <div id="settings-modal-summary-chips" class="mt-3 flex flex-wrap gap-2"></div>
                    <div id="settings-modal-mixed-hint" class="mt-3 hidden rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                        {{ __('Some fields show Mixed values because the selected targets do not share the same value.') }}
                    </div>
                </div>

                <div id="settings-modal-tabs" class="border-b border-slate-200 px-5 py-3"></div>

                <div id="settings-modal-loading" class="hidden flex-1 px-5 py-4">
                    <div data-pl-skeleton="form" role="status" aria-label="{{ __('Loading workstation settings...') }}">{{ __('Loading workstation settings...') }}</div>
                </div>

                <div id="settings-modal-body" class="flex-1 overflow-y-auto px-5 py-4">
                    <div id="settings-conflict-review"></div>
                    <section data-panel="application" class="settings-modal-panel space-y-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">Application settings</p>
                            <p class="mt-1 text-sm text-slate-500">Units, ambient assumptions, and energy save defaults.</p>
                        </div>
                        <form id="settings-modal-form-application" class="space-y-4">
                            {{ csrf_field() }}
<fieldset class="settings-field-group"><legend>{{ __('Language and client timing') }}</legend><div class="settings-field-grid">
<label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Language') }}</span><select id="Language" name="Language" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
<label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Database synchronization interval') }}</span><select id="DataBaseSynchronizationInterval" name="DataBaseSynchronizationInterval" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
<label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Reminder interval') }}</span><select id="RemindMinutes" name="RemindMinutes" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select><span class="block text-xs leading-5 text-slate-500">{{ __('Applied on the workstation after the next client sync.') }}</span></label>
<label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Backup period') }}</span><select id="backupPeriod" name="backupPeriod" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
</div></fieldset>
<fieldset class="settings-field-group"><legend>{{ __('Units and ambient conditions') }}</legend><div class="settings-field-grid">
<label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Units of length') }}</span><select id="units" name="units" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
<label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Units of luminance') }}</span><select id="LumUnits" name="LumUnits" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
<label class="space-y-2"><span class="text-sm font-medium text-slate-700">Veiling luminance</span><input id="AmbientLight" name="AmbientLight" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
<label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Ambient conditions stable') }}</span><select id="AmbientStable" name="AmbientStable" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
</div></fieldset>
                            <div class="grid gap-3 lg:grid-cols-2">
                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm text-slate-700"><input id="UseScheduler" name="UseScheduler" type="checkbox" value="1" class="mt-1 h-4 w-4 rounded border-slate-300 text-sky-500"><span><span class="block font-medium text-slate-800">{{ __('Enable scheduler') }}</span><span class="mt-1 block text-xs leading-5 text-slate-500">{{ __('Allow the client application to run and remind scheduled tasks.') }}</span></span></label>
                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm text-slate-700"><input id="UpdateSoftwareAutomaticaly" name="UpdateSoftwareAutomaticaly" type="checkbox" value="1" class="mt-1 h-4 w-4 rounded border-slate-300 text-sky-500"><span><span class="block font-medium text-slate-800">{{ __('Update software automatically') }}</span><span class="mt-1 block text-xs leading-5 text-slate-500">{{ __('Let the workstation pull approved software updates automatically.') }}</span></span></label>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-3.5">
                                <label class="flex items-center gap-3 text-sm font-medium text-slate-700"><input id="PutDisplaysToEnergySaveMode" name="PutDisplaysToEnergySaveMode" type="checkbox" value="1" class="h-4 w-4 rounded border-slate-300 text-sky-500">{{ __('Enable display energy save mode') }}</label>
                                <div id="settings-energy-fields" class="mt-3 grid gap-4 lg:grid-cols-2">
                                    <label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Start') }}</span><input id="StartEnergySaveMode" name="StartEnergySaveMode" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                    <label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('End') }}</span><input id="EndEnergySaveMode" name="EndEnergySaveMode" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                </div>
                            </div>
                        </form>
                    </section>

                    <section data-panel="calibration" class="settings-modal-panel hidden space-y-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">{{ __('Display calibration') }}</p>
                            <p class="mt-1 text-sm text-slate-500">Shared calibration presets, response targets, and luminance defaults.</p>
                        </div>
                        <form id="settings-modal-form-calibration" class="space-y-4">
                            {{ csrf_field() }}
                            <input id="Gamma" name="Gamma" type="hidden">
                            <input id="gamut_name" name="gamut_name" type="hidden">
                            <input id="BlackLevel" name="BlackLevel" type="hidden">
                            <input id="SetBlackLevel" name="SetBlackLevel" type="hidden">
                            <div class="grid gap-4 lg:grid-cols-2">
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Preset') }}</span><select id="CalibrationPresents" name="CalibrationPresents" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Luminance response') }}</span><select id="CalibrationType" name="CalibrationType" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">Color temperature</span><select id="ColorTemperatureAdjustment" name="ColorTemperatureAdjustment" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
                                <label id="settings-color-temp-custom-wrap" class="space-y-2"><span class="text-sm font-medium text-slate-700">Custom color temperature</span><input id="ColorTemperatureAdjustment_ext" name="ColorTemperatureAdjustment_ext" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Max luminance') }}</span><select id="WhiteLevel_u_extcombo" name="WhiteLevel_u_extcombo" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
                                <label id="settings-white-level-custom-wrap" class="space-y-2"><span class="text-sm font-medium text-slate-700">Custom white level</span><input id="WhiteLevel_u_input" name="WhiteLevel_u_input" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Min luminance') }}</span><select id="BlackLevel_u_extcombo" name="BlackLevel_u_extcombo" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
                                <label id="settings-black-level-custom-wrap" class="space-y-2"><span class="text-sm font-medium text-slate-700">Custom black level</span><input id="BlackLevel_u_input" name="BlackLevel_u_input" type="number" min="0" step="any" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                            </div>
                            <input id="WhiteLevel" name="WhiteLevel" type="hidden">
                            <input id="SetWhiteLevel" name="SetWhiteLevel" type="hidden">
                            <label class="flex items-center gap-3 text-sm font-medium text-slate-700"><input id="CreateICCICMProfile" name="CreateICCICMProfile" type="checkbox" value="1" class="h-4 w-4 rounded border-slate-300 text-sky-500">{{ __('Create display ICC profile') }}</label>
                        </form>
                    </section>

                    <section data-panel="qa" class="settings-modal-panel hidden space-y-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">Quality assurance</p>
                            <p class="mt-1 text-sm text-slate-500">{{ __('Regulation defaults, display category, and QA automation.') }}</p>
                        </div>
                        @if(session('platform','perfectlum') === 'perfectlum')
                        <p class="text-sm text-slate-600">QA regulation and category are managed through inherited policies. Current PC settings are retained until a policy is assigned.</p>
                        <a href="{{ route('operations.policies',['kind'=>'qa']) }}" class="inline-flex rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-sky-600">Manage in QA Policies</a>
                        @else
                        <form id="settings-modal-form-qa" class="space-y-4">
                            {{ csrf_field() }}
                            <input id="UsedClassificationForLastScheduling" name="UsedClassificationForLastScheduling" type="hidden">
                            <input id="UsedRegulationForLastScheduling" name="UsedRegulationForLastScheduling" type="hidden">
                            <div class="grid gap-4 lg:grid-cols-2">
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Regulation') }}</span><select id="UsedRegulation" name="UsedRegulation" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
                                <label class="space-y-2"><span id="settings-classification-label" class="text-sm font-medium text-slate-700">{{ __('Display category') }}</span><select id="UsedClassification" name="UsedClassification" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
                                <label class="space-y-2 lg:col-span-2" id="settings-body-region-wrap"><span class="text-sm font-medium text-slate-700">Body region</span><input id="bodyRegion" name="bodyRegion" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                            </div>
                            <label class="flex items-center gap-3 text-sm font-medium text-slate-700"><input id="AutoDailyTests" name="AutoDailyTests" type="checkbox" value="1" class="h-4 w-4 rounded border-slate-300 text-sky-500">Start daily tests automatically</label>
                        </form>
                        @endif
                    </section>

                    <section data-panel="location" class="settings-modal-panel hidden space-y-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">Location</p>
                            <p class="mt-1 text-sm text-slate-500">Administrative metadata for the selected workstation targets.</p>
                        </div>
                        <form id="settings-modal-form-location" class="space-y-4">
                            {{ csrf_field() }}
                            <div class="grid gap-4 lg:grid-cols-2">
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Facility label') }}</span><input id="Facility" name="Facility" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">Department</span><input id="Department" name="Department" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">Room</span><input id="Room" name="Room" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">Responsible Person</span><input id="ResponsiblePersonName" name="ResponsiblePersonName" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                <label class="space-y-2 lg:col-span-2"><span class="text-sm font-medium text-slate-700">Address</span><input id="ResponsiblePersonAddress" name="ResponsiblePersonAddress" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">City</span><input id="ResponsiblePersonCity" name="ResponsiblePersonCity" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">Email</span><input id="ResponsiblePersonEmail" name="ResponsiblePersonEmail" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                                <label class="space-y-2"><span class="text-sm font-medium text-slate-700">Phone number</span><input id="ResponsiblePersonPhoneNumber" name="ResponsiblePersonPhoneNumber" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                            </div>
                        </form>
                    </section>

                    <section data-panel="move" class="settings-modal-panel hidden space-y-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">{{ __('Move to workgroup') }}</p>
                            <p class="mt-1 text-sm text-slate-500">Reassign the selected workstations to a different workgroup inside the same facility.</p>
                        </div>
                        <div id="settings-move-warning" class="hidden rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                            Move to workgroup is available only when all selected workstations belong to the same facility.
                        </div>
                        <form id="settings-modal-form-move" class="space-y-4">
                            {{ csrf_field() }}
                            <label class="space-y-2"><span class="text-sm font-medium text-slate-700">{{ __('Destination workgroup') }}</span><select id="workgroup_id" name="workgroup_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></select></label>
                        </form>
                    </section>
                </div>

                <div class="flex items-center justify-between gap-4 border-t border-slate-200 px-5 py-3">
                    <p id="settings-modal-status" role="status" aria-live="polite" class="text-sm text-slate-500">Choose a tab, review the values, then save the current section.</p>
                    <div class="flex items-center gap-2">
                        <button id="settings-modal-cancel" type="button" class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50">{{ __('Cancel') }}</button>
                        <button id="settings-modal-save" type="button" class="rounded-full bg-sky-500 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-500/20 transition hover:bg-sky-600">{{ __('Save changes') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@once
@push('scripts')
<script>
(() => {
const config = {
    multiple: @json($multiple),
    treeData: @json($treeData),
    optionCatalog: @json($optionCatalog),
    csrf: @json(csrf_token()),
};

const text = @json($settingsText);
const tabDefinitions = {
    application: { label: text.application, action: 'app' },
    calibration: { label: text.displayCalibration, action: 'dc' },
    qa: { label: text.qualityAssurance, action: 'qa' },
    location: { label: text.location, action: 'location' },
    move: { label: text.moveToWorkgroup, action: 'move' },
};

const fieldIds = [
    'Language','DataBaseSynchronizationInterval','RemindMinutes','backupPeriod','UseScheduler','UpdateSoftwareAutomaticaly',
    'units','LumUnits','AmbientLight','AmbientStable','PutDisplaysToEnergySaveMode','StartEnergySaveMode','EndEnergySaveMode',
    'CalibrationPresents','CalibrationType','Gamma','gamut_name','ColorTemperatureAdjustment','ColorTemperatureAdjustment_ext',
    'WhiteLevel_u_extcombo','WhiteLevel_u_input','BlackLevel_u_extcombo','BlackLevel_u_input','WhiteLevel','BlackLevel','SetWhiteLevel','SetBlackLevel','CreateICCICMProfile',
    'UsedRegulation','UsedClassification','UsedClassificationForLastScheduling','UsedRegulationForLastScheduling','bodyRegion','AutoDailyTests',
    'Facility','Department','Room','ResponsiblePersonName','ResponsiblePersonAddress','ResponsiblePersonCity','ResponsiblePersonEmail','ResponsiblePersonPhoneNumber','workgroup_id'
];

const state = {
    targetType: 'facility',
    search: '',
    browserExpanded: false,
    selections: new Set(),
    facilities: [],
    entityMaps: {
        facility: new Map(),
        workgroup: new Map(),
        workstation: new Map(),
    },
    modalOpen: false,
    modalTab: 'application',
    currentScope: null,
    currentPayload: { data: {}, options: {}, meta: { mixedFields: [] } },
    saving: false,
    loading: false,
    loadFailed: false,
    loadSequence: 0,
    returnFocus: null,
    closeTimer: null,
};
const byId = (id) => document.getElementById(id);
const searchableSelectIds = ['Language','DataBaseSynchronizationInterval','RemindMinutes','backupPeriod','units','LumUnits','AmbientStable','CalibrationPresents','CalibrationType','UsedRegulation','UsedClassification','workgroup_id'];
const searchableSelects = new Map();
const normalizeSearch = (value) => String(value || '').trim().toLowerCase();
const escapeHtml = (value) => String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
const numericId = (scope) => String(scope || '').replace(/^[a-zA-Z-]+/, '');

const currentMap = () => state.entityMaps[state.targetType];
const currentSelections = () => Array.from(state.selections).map((scope) => currentMap().get(scope)).filter(Boolean);
const isMixed = (field) => (state.currentPayload?.meta?.mixedFields || []).includes(field);

const hasMeaningfulOptions = (raw) => {
    if (raw === null || raw === undefined || raw === '') return false;
    let parsed = raw;
    if (typeof raw === 'string') {
        try { parsed = JSON.parse(raw); } catch (_) { return String(raw).trim() !== ''; }
    }
    if (Array.isArray(parsed)) {
        return parsed.some((item) => {
            if (item && typeof item === 'object') {
                return Object.values(item).some((value) => String(value ?? '').trim() !== '');
            }
            return String(item ?? '').trim() !== '';
        });
    }
    if (parsed && typeof parsed === 'object') {
        return Object.entries(parsed).some(([key, value]) => String(key ?? '').trim() !== '' || String(value ?? '').trim() !== '');
    }
    return String(parsed).trim() !== '';
};

const optionSource = (key, raw) => hasMeaningfulOptions(raw) ? raw : (config.optionCatalog?.[key] ?? raw);
const normalizeOptions = (raw) => {
    if (!raw) return [];
    let parsed = raw;
    if (typeof raw === 'string') {
        try { parsed = JSON.parse(raw); } catch (_) { return []; }
    }
    if (Array.isArray(parsed)) {
        return parsed.map((item) => typeof item === 'object'
            ? { value: item.key ?? item.value ?? '', label: item.value ?? item.label ?? item.key ?? '' }
            : { value: item, label: item })
            .filter((item) => String(item.value ?? '').trim() !== '' || String(item.label ?? '').trim() !== '');
    }
    return Object.entries(parsed)
        .map(([value, label]) => ({ value, label }))
        .filter((item) => String(item.value ?? '').trim() !== '' || String(item.label ?? '').trim() !== '');
};

const populateSelect = (id, rawOptions, selectedValue = '', mixed = false, placeholder = '') => {
    const select = byId(id);
    if (!select) return;
    const options = normalizeOptions(rawOptions);
    const selected = selectedValue == null ? '' : String(selectedValue);
    const optionValues = options.map((item) => String(item.value));
    select.innerHTML = '';
    const firstOption = document.createElement('option');
    firstOption.value = '';
    firstOption.textContent = mixed ? 'Mixed values' : placeholder;
    select.appendChild(firstOption);
    options.forEach((option) => {
        const item = document.createElement('option');
        item.value = option.value;
        item.textContent = option.label;
        if (!mixed && selected !== '' && String(option.value) === selected) {
            item.selected = true;
        }
        select.appendChild(item);
    });
    if (!mixed && selected !== '' && !optionValues.includes(selected)) {
        const custom = document.createElement('option');
        custom.value = selected;
        custom.textContent = selected;
        custom.selected = true;
        select.appendChild(custom);
    }
    syncSearchableSelect(id);
};

const setInputValue = (id, value) => {
    const element = byId(id);
    if (!element) return;
    if (element.type === 'checkbox') {
        element.indeterminate = false;
        element.checked = value === true || value === 1 || value === '1' || value === 'true';
        return;
    }
    element.value = value ?? '';
    if (element.tagName === 'SELECT') syncSearchableSelect(id);
};

const applyMixedState = (id, mixed) => {
    const element = byId(id);
    if (!element) return;
    element.classList.remove('border-amber-300', 'bg-amber-50');
    if (element.type === 'checkbox') {
        element.indeterminate = mixed;
        return;
    }
    if (mixed) {
        element.classList.add('border-amber-300', 'bg-amber-50');
    }
    if (element.tagName === 'INPUT' && element.type !== 'hidden') {
        element.placeholder = mixed ? 'Mixed values' : '';
        if (mixed) element.value = '';
    }
    if (element.tagName === 'SELECT') syncSearchableSelect(id);
};

const closeAllSearchableSelects = (exceptId = null) => {
    searchableSelects.forEach((instance, id) => {
        if (exceptId && id === exceptId) return;
        instance.panel.classList.add('hidden');
    });
};

const ensureSearchableSelect = (id) => {
    const select = byId(id);
    if (!select) return null;
    if (searchableSelects.has(id)) return searchableSelects.get(id);

    const wrapper = document.createElement('div');
    wrapper.className = 'relative';
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);
    select.classList.add('hidden');

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'flex h-[42px] w-full items-center justify-between rounded-xl border border-slate-200 bg-white px-3 text-left text-sm text-slate-700 outline-none transition hover:border-slate-300 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400';
    trigger.innerHTML = '<span class="truncate">Select an option</span><svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>';

    const panel = document.createElement('div');
    panel.className = 'absolute left-0 right-0 top-[calc(100%+0.5rem)] z-20 hidden rounded-[1.15rem] border border-slate-200 bg-white p-3 shadow-[0_18px_45px_rgba(15,23,42,0.14)]';

    const search = document.createElement('input');
    search.type = 'text';
    search.placeholder = 'Type to search...';
    search.className = 'mb-2 h-10 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20';

    const options = document.createElement('div');
    options.className = 'max-h-56 space-y-1 overflow-y-auto';

    const empty = document.createElement('div');
    empty.className = 'hidden rounded-xl border border-dashed border-slate-200 px-3 py-3 text-sm text-slate-400';
    empty.textContent = text.noOptionsFound;

    panel.appendChild(search);
    panel.appendChild(options);
    panel.appendChild(empty);
    wrapper.appendChild(trigger);
    wrapper.appendChild(panel);

    const instance = { select, wrapper, trigger, panel, search, options, empty };
    searchableSelects.set(id, instance);

    trigger.addEventListener('click', () => {
        if (select.disabled) return;
        const opening = panel.classList.contains('hidden');
        closeAllSearchableSelects(id);
        panel.classList.toggle('hidden', !opening);
        if (opening) {
            search.focus();
            filterSearchableOptions(id);
        }
    });

    wrapper.addEventListener('click', (event) => event.stopPropagation());
    wrapper.addEventListener('mousedown', (event) => event.stopPropagation());
    panel.addEventListener('click', (event) => event.stopPropagation());
    panel.addEventListener('mousedown', (event) => event.stopPropagation());
    search.addEventListener('input', () => filterSearchableOptions(id));
    select.addEventListener('change', () => syncSearchableSelect(id));

    return instance;
};

const filterSearchableOptions = (id) => {
    const instance = searchableSelects.get(id);
    if (!instance) return;
    const keyword = normalizeSearch(instance.search.value);
    let visible = 0;
    instance.options.querySelectorAll('button[data-value]').forEach((button) => {
        const matches = !keyword || normalizeSearch(button.dataset.label).includes(keyword);
        button.classList.toggle('hidden', !matches);
        if (matches) visible += 1;
    });
    instance.empty.classList.toggle('hidden', visible > 0);
};

const syncSearchableSelect = (id) => {
    const instance = ensureSearchableSelect(id);
    if (!instance) return;
    const { select, trigger, options, search, panel } = instance;
    const labelEl = trigger.querySelector('span');
    const selectedOption = select.options[select.selectedIndex] || null;
    const placeholder = select.options[0]?.textContent || 'Select an option';
    const mixed = placeholder === 'Mixed values' && String(select.value || '') === '';

    labelEl.textContent = selectedOption?.textContent || placeholder;
    trigger.disabled = select.disabled;
    trigger.classList.toggle('border-amber-300', mixed);
    trigger.classList.toggle('bg-amber-50', mixed);

    options.innerHTML = '';
    Array.from(select.options).forEach((option, index) => {
        const isPlaceholderOption = index === 0 && String(option.value || '') === '';
        const isEmptyOption = String(option.value || '').trim() === '' && String(option.textContent || '').trim() === '';
        if (isPlaceholderOption || isEmptyOption) return;
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.value = option.value;
        button.dataset.label = option.textContent || '';
        button.className = `flex w-full items-center rounded-xl px-3 py-2 text-left text-sm transition ${String(option.value) === String(select.value) ? 'bg-sky-50 text-sky-700' : 'text-slate-700 hover:bg-slate-50'}`;
        button.textContent = option.textContent || '';
        button.addEventListener('mousedown', (event) => {
            event.preventDefault();
            event.stopPropagation();
        });
        button.addEventListener('click', () => {
            select.value = option.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            panel.classList.add('hidden');
            search.value = '';
        });
        options.appendChild(button);
    });
    filterSearchableOptions(id);
};

const initSearchableSelects = () => searchableSelectIds.forEach((id) => ensureSearchableSelect(id) && syncSearchableSelect(id));

const syncConditionalFields = () => {
    const energyWrap = byId('settings-energy-fields');
    if (energyWrap) energyWrap.classList.toggle('hidden', !byId('PutDisplaysToEnergySaveMode')?.checked);

    const reminderSelect = byId('RemindMinutes');
    const schedulerEnabled = !!byId('UseScheduler')?.checked;
    if (reminderSelect) {
        reminderSelect.disabled = !schedulerEnabled;
        reminderSelect.classList.toggle('cursor-not-allowed', !schedulerEnabled);
        reminderSelect.classList.toggle('bg-slate-100', !schedulerEnabled);
        reminderSelect.classList.toggle('text-slate-400', !schedulerEnabled);
    }

    const colorWrap = byId('settings-color-temp-custom-wrap');
    if (colorWrap) colorWrap.classList.toggle('hidden', byId('ColorTemperatureAdjustment')?.value !== '20');

    const whiteWrap = byId('settings-white-level-custom-wrap');
    if (whiteWrap) whiteWrap.classList.toggle('hidden', byId('WhiteLevel_u_extcombo')?.value !== 'custom');

    const blackWrap = byId('settings-black-level-custom-wrap');
    if (blackWrap) blackWrap.classList.toggle('hidden', byId('BlackLevel_u_extcombo')?.value !== 'custom');

    const regulation = byId('UsedRegulation')?.value;
    const bodyWrap = byId('settings-body-region-wrap');
    if (bodyWrap) bodyWrap.classList.toggle('hidden', regulation !== 'DIN 6868-157');
    const classificationLabel = byId('settings-classification-label');
    if (classificationLabel) classificationLabel.textContent = regulation === 'DIN 6868-157' ? @js(__('Room Class')) : text.displayCategory;
};

const buildHierarchy = () => {
    const flat = Array.isArray(config.treeData) ? config.treeData : [];
    const facilities = flat.filter((node) => node.type === 'facility').sort((a, b) => String(a.text).localeCompare(String(b.text)));
    const workgroups = flat.filter((node) => node.type === 'workgroup').sort((a, b) => String(a.text).localeCompare(String(b.text)));
    const workstations = flat.filter((node) => node.type === 'workstation').sort((a, b) => String(a.text).localeCompare(String(b.text)));

    state.facilities = facilities.map((node) => ({
        scope: node.id,
        id: numericId(node.id),
        name: node.text,
        workgroups: [],
        workstationIds: [],
    }));

    state.entityMaps.facility.clear();
    state.entityMaps.workgroup.clear();
    state.entityMaps.workstation.clear();

    const facilityMap = new Map();
    state.facilities.forEach((facility) => {
        facilityMap.set(facility.scope, facility);
        state.entityMaps.facility.set(facility.scope, facility);
    });

    const workgroupMap = new Map();
    workgroups.forEach((node) => {
        const facility = facilityMap.get(node.parent);
        if (!facility) return;
        const workgroup = {
            scope: node.id,
            id: numericId(node.id),
            name: node.text,
            facilityScope: facility.scope,
            facilityName: facility.name,
            workstations: [],
            workstationIds: [],
        };
        facility.workgroups.push(workgroup);
        workgroupMap.set(workgroup.scope, workgroup);
        state.entityMaps.workgroup.set(workgroup.scope, workgroup);
    });

    workstations.forEach((node) => {
        const workgroup = workgroupMap.get(node.parent);
        if (!workgroup) return;
        const workstation = {
            scope: node.id,
            id: numericId(node.id),
            name: node.text,
            facilityScope: workgroup.facilityScope,
            facilityName: workgroup.facilityName,
            workgroupScope: workgroup.scope,
            workgroupName: workgroup.name,
            workstationIds: [numericId(node.id)],
        };
        workgroup.workstations.push(workstation);
        state.entityMaps.workstation.set(workstation.scope, workstation);
    });

    state.facilities.forEach((facility) => {
        facility.workgroups.sort((a, b) => a.name.localeCompare(b.name));
        facility.workgroups.forEach((workgroup) => {
            workgroup.workstations.sort((a, b) => a.name.localeCompare(b.name));
            workgroup.workstationIds = workgroup.workstations.map((item) => item.id);
        });
        facility.workstationIds = facility.workgroups.flatMap((workgroup) => workgroup.workstationIds);
    });
};

const allVisibleWorkstationCount = () => {
    if (state.targetType === 'facility') {
        return visibleFacilities().reduce((sum, facility) => sum + facility.workstationIds.length, 0);
    }
    if (state.targetType === 'workgroup') {
        return visibleFacilities().reduce((sum, facility) => sum + visibleWorkgroups(facility).reduce((inner, workgroup) => inner + workgroup.workstationIds.length, 0), 0);
    }
    return visibleFacilities().reduce((sum, facility) => sum + visibleWorkgroups(facility).reduce((inner, workgroup) => inner + visibleWorkstations(workgroup).length, 0), 0);
};

const targetTypeMeta = {
    facility: { label: text.facility, plural: text.facilities },
    workgroup: { label: text.workgroup, plural: text.workgroups },
    workstation: { label: text.workstation, plural: text.workstations },
};

const itemMatches = (...parts) => parts.some((part) => normalizeSearch(part).includes(normalizeSearch(state.search)));
const visibleWorkstations = (workgroup) => workgroup.workstations.filter((workstation) => !state.search || itemMatches(workstation.name, workgroup.name, workgroup.facilityName));
const visibleWorkgroups = (facility) => facility.workgroups.filter((workgroup) => {
    if (!state.search) return true;
    return itemMatches(workgroup.name, facility.name) || workgroup.workstations.some((workstation) => itemMatches(workstation.name, workgroup.name, facility.name));
});
const visibleFacilities = () => state.facilities.filter((facility) => {
    if (!state.search) return true;
    return itemMatches(facility.name) || facility.workgroups.some((workgroup) => itemMatches(workgroup.name, facility.name) || workgroup.workstations.some((workstation) => itemMatches(workstation.name, workgroup.name, facility.name)));
});
const renderTargetTypeButtons = () => {
    document.querySelectorAll('.settings-target-type').forEach((button) => {
        const active = button.dataset.targetType === state.targetType;
        button.className = `settings-target-type rounded-md px-3 py-2 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 ${active ? 'bg-white text-sky-600 ring-1 ring-sky-200' : 'text-slate-500 hover:bg-white/70 hover:text-slate-700'}`;
        button.setAttribute('aria-pressed', String(active));
    });
    const search = byId('settings-browser-search');
    if (search) search.placeholder = `Search ${targetTypeMeta[state.targetType].plural.toLowerCase()}...`;
};

const buildSelectionPillLabel = (item) => {
    if (state.targetType === 'facility') return item.name;
    if (state.targetType === 'workgroup') return `${item.facilityName} / ${item.name}`;
    return item.name;
};

const affectedWorkstationIds = () => {
    const ids = new Set();
    currentSelections().forEach((item) => (item.workstationIds || []).forEach((id) => ids.add(String(id))));
    return Array.from(ids);
};

const saveScopes = () => currentSelections().map((item) => item.scope);
const loadScope = () => {
    const selections = currentSelections();
    if (selections.length === 0) return null;
    if (selections.length === 1) return selections[0].scope;
    const ids = affectedWorkstationIds();
    return ids.length ? `list-${ids.join(',')}` : null;
};

const availableTabs = () => state.targetType === 'workstation'
    ? ['application', 'calibration', 'qa', 'location', 'move']
    : ['application', 'calibration'];

const moveFacilityIds = () => {
    const ids = new Set(currentSelections().map((item) => item.facilityScope).filter(Boolean));
    return Array.from(ids);
};
const moveEnabled = () => state.targetType === 'workstation' && moveFacilityIds().length === 1 && currentSelections().length > 0;

const setStatus = (message, tone = 'neutral') => {
    const el = byId('settings-modal-status');
    if (!el) return;
    el.textContent = message;
    el.className = `text-sm ${tone === 'success' ? 'text-emerald-600' : tone === 'error' ? 'text-rose-600' : 'text-slate-500'}`;
};

const showConfigModal = () => {
    const modal = byId('settings-config-modal');
    const overlay = byId('settings-config-overlay');
    const panel = byId('settings-config-panel');
    if (!modal || !overlay || !panel) return;
    if (state.closeTimer) {
        clearTimeout(state.closeTimer);
        state.closeTimer = null;
    }
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    requestAnimationFrame(() => {
        overlay.classList.remove('opacity-0');
        overlay.classList.add('opacity-100');
        panel.classList.remove('opacity-0', 'translate-y-4', 'scale-[0.98]');
        panel.classList.add('opacity-100', 'translate-y-0', 'scale-100');
    });
};

const hideConfigModal = () => {
    const modal = byId('settings-config-modal');
    const overlay = byId('settings-config-overlay');
    const panel = byId('settings-config-panel');
    if (!modal || !overlay || !panel) return;
    overlay.classList.remove('opacity-100');
    overlay.classList.add('opacity-0');
    panel.classList.remove('opacity-100', 'translate-y-0', 'scale-100');
    panel.classList.add('opacity-0', 'translate-y-4', 'scale-[0.98]');
    document.body.classList.remove('overflow-hidden');
    state.closeTimer = setTimeout(() => {
        modal.classList.add('hidden');
        state.closeTimer = null;
    }, 200);
};

const resetForms = () => {
    fieldIds.forEach((fieldId) => {
        setInputValue(fieldId, '');
        applyMixedState(fieldId, false);
    });
    ['Language','DataBaseSynchronizationInterval','RemindMinutes','backupPeriod','units','LumUnits','AmbientStable','CalibrationPresents','CalibrationType','ColorTemperatureAdjustment','WhiteLevel_u_extcombo','BlackLevel_u_extcombo','UsedRegulation','UsedClassification','workgroup_id'].forEach((fieldId) => populateSelect(fieldId, fieldId === 'workgroup_id' || fieldId === 'UsedClassification' ? [] : optionSource(fieldId, null), '', false));
    syncConditionalFields();
};

const updateExpandToggle = () => {
    const button = byId('settings-expand-toggle');
    const details = Array.from(byId('settings-browser-panel')?.querySelectorAll('details[data-browser-key]') || []);
    if (!button) return;
    const allOpen = details.length > 0 && details.every((detail) => detail.open);
    button.textContent = allOpen ? 'Collapse all' : 'Expand all';
    button.setAttribute('aria-expanded', String(allOpen));
    button.disabled = details.length === 0;
};

const renderBrowser = () => {
    const container = byId('settings-browser-panel');
    if (!container) return;
    const scrollTop = container.scrollTop;
    const openKeys = new Set(Array.from(container.querySelectorAll('details[data-browser-key][open]')).map((detail) => detail.dataset.browserKey));
    const isOpen = (key) => state.browserExpanded || openKeys.has(key) || Boolean(state.search.trim());
    const chevron = `<svg class="settings-browser-chevron h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>`;
    const facilities = visibleFacilities();
    let html = '';
    let selectableCount = 0;

    if (state.targetType === 'facility') {
        selectableCount = facilities.length;
        facilities.forEach((facility) => {
            const checked = state.selections.has(facility.scope);
            const preview = facility.workgroups.slice(0, 5).map((workgroup) => `<li class="truncate py-1">${escapeHtml(workgroup.name)}</li>`).join('');
            const remaining = facility.workgroups.length > 5
                ? `<li class="pt-1 text-slate-400">+${facility.workgroups.length - 5} more workgroups</li>`
                : '';
            html += `<div class="overflow-hidden rounded-lg border ${checked ? 'border-sky-200 bg-sky-50' : 'border-slate-200 bg-white'}"><div class="flex items-start"><label class="flex h-[3.35rem] w-10 shrink-0 items-center justify-center"><input type="checkbox" class="h-4 w-4 rounded border-slate-300 text-sky-500" data-scope="${escapeHtml(facility.scope)}" aria-label="Select ${escapeHtml(facility.name)}" ${checked ? 'checked' : ''}></label><details data-browser-key="${escapeHtml(facility.scope)}" class="min-w-0 flex-1" ${isOpen(facility.scope) ? 'open' : ''}><summary class="flex min-h-[3.35rem] cursor-pointer items-center justify-between gap-2 pr-3"><div class="min-w-0"><p class="truncate text-[13px] font-semibold text-slate-800">${escapeHtml(facility.name)}</p><p class="mt-0.5 text-[11px] text-slate-500">${facility.workgroups.length} workgroups · ${facility.workstationIds.length} workstations</p></div>${chevron}</summary><div class="border-t border-slate-100 px-3 py-2 text-xs text-slate-500"><ul class="space-y-0.5">${preview || '<li>No workgroups</li>'}${remaining}</ul></div></details></div></div>`;
        });
    } else if (state.targetType === 'workgroup') {
        facilities.forEach((facility) => {
            const workgroups = visibleWorkgroups(facility);
            if (!workgroups.length) return;
            selectableCount += workgroups.length;
            html += `<details data-browser-key="${escapeHtml(facility.scope)}" class="overflow-hidden rounded-lg border border-slate-200 bg-white" ${isOpen(facility.scope) ? 'open' : ''}><summary class="flex min-h-12 cursor-pointer items-center justify-between gap-2 px-3 py-2"><div class="min-w-0"><p class="truncate text-[13px] font-semibold text-slate-800">${escapeHtml(facility.name)}</p><p class="text-[11px] text-slate-500">${workgroups.length} workgroups</p></div>${chevron}</summary><div class="space-y-1 border-t border-slate-100 px-2 py-2">`;
            workgroups.forEach((workgroup) => {
                const checked = state.selections.has(workgroup.scope);
                html += `<label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-md border px-2 py-1.5 transition ${checked ? 'border-sky-200 bg-sky-50' : 'border-transparent hover:border-slate-200 hover:bg-slate-50'}"><input type="checkbox" class="h-4 w-4 shrink-0 rounded border-slate-300 text-sky-500" data-scope="${escapeHtml(workgroup.scope)}" ${checked ? 'checked' : ''}><span class="min-w-0 flex-1 truncate text-[13px] font-medium text-slate-800">${escapeHtml(workgroup.name)}</span><span class="shrink-0 text-[11px] text-slate-400">${workgroup.workstationIds.length} workstations</span></label>`;
            });
            html += '</div></details>';
        });
    } else {
        facilities.forEach((facility) => {
            const workgroups = visibleWorkgroups(facility).map((workgroup) => ({ ...workgroup, visibleWorkstations: visibleWorkstations(workgroup) })).filter((workgroup) => workgroup.visibleWorkstations.length > 0);
            if (!workgroups.length) return;
            const facilityCount = workgroups.reduce((sum, workgroup) => sum + workgroup.visibleWorkstations.length, 0);
            selectableCount += facilityCount;
            html += `<details data-browser-key="${escapeHtml(facility.scope)}" class="overflow-hidden rounded-lg border border-slate-200 bg-white" ${isOpen(facility.scope) ? 'open' : ''}><summary class="flex min-h-12 cursor-pointer items-center justify-between gap-2 px-3 py-2"><div class="min-w-0"><p class="truncate text-[13px] font-semibold text-slate-800">${escapeHtml(facility.name)}</p><p class="text-[11px] text-slate-500">${facilityCount} workstations</p></div>${chevron}</summary><div class="space-y-1.5 border-t border-slate-100 px-2 py-2">`;
            workgroups.forEach((workgroup) => {
                html += `<details data-browser-key="${escapeHtml(workgroup.scope)}" class="overflow-hidden rounded-md border border-slate-200 bg-slate-50" ${isOpen(workgroup.scope) ? 'open' : ''}><summary class="flex min-h-10 cursor-pointer items-center justify-between gap-2 px-2.5 py-1.5"><span class="min-w-0 flex-1 truncate text-[13px] font-medium text-slate-700">${escapeHtml(workgroup.name)}</span><span class="shrink-0 text-[11px] text-slate-400">${workgroup.visibleWorkstations.length}</span>${chevron}</summary><div class="space-y-1 border-t border-slate-200 px-2 py-1.5">`;
                workgroup.visibleWorkstations.forEach((workstation) => {
                    const checked = state.selections.has(workstation.scope);
                    html += `<label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-md border px-2 py-1.5 transition ${checked ? 'border-sky-200 bg-sky-50' : 'border-transparent hover:border-slate-200 hover:bg-white'}"><input type="checkbox" class="h-4 w-4 shrink-0 rounded border-slate-300 text-sky-500" data-scope="${escapeHtml(workstation.scope)}" ${checked ? 'checked' : ''}><span class="min-w-0 flex-1 truncate text-[13px] font-medium text-slate-800">${escapeHtml(workstation.name)}</span></label>`;
                });
                html += '</div></details>';
            });
            html += '</div></details>';
        });
    }

    if (!html) {
        html = `<div class="rounded-lg border border-dashed border-slate-200 bg-white px-4 py-5 text-sm text-slate-500">${escapeHtml(text.noMatchingTargets)}</div>`;
    }

    container.innerHTML = html;
    container.scrollTop = scrollTop;
    const targetMeta = targetTypeMeta[state.targetType];
    setText('settings-browser-count', `${selectableCount} ${selectableCount === 1 ? targetMeta.label.toLowerCase() : targetMeta.plural.toLowerCase()}`);
    updateExpandToggle();
};

const renderSelectionSummary = () => {
    const items = currentSelections();
    const affectedCount = affectedWorkstationIds().length;
    const empty = byId('settings-selected-empty');
    const list = byId('settings-selected-list');
    const note = byId('settings-selection-note');
    const clearButton = byId('settings-clear-selection');
    const openButton = byId('settings-open-config');
    const availability = byId('settings-config-availability');
    const chips = byId('settings-config-chips');

    const targetLabel = items.length === 1 ? targetTypeMeta[state.targetType].label : targetTypeMeta[state.targetType].plural;
    setText('settings-selection-summary', `${items.length} ${targetLabel.toLowerCase()} selected · ${affectedCount} workstation${affectedCount === 1 ? '' : 's'} affected`);

    if (empty) empty.classList.toggle('hidden', items.length > 0);
    if (clearButton) clearButton.classList.toggle('hidden', items.length === 0);
    const noteText = items.length > 0 && affectedCount === 0
        ? text.noWorkstations
        : state.targetType === 'workstation' && moveFacilityIds().length > 1
            ? text.moveAcrossFacilities
            : '';
    if (note) {
        note.textContent = noteText;
        note.classList.toggle('hidden', !noteText);
    }
    if (availability) availability.classList.toggle('hidden', affectedCount === 0);
    if (openButton) openButton.disabled = affectedCount === 0;

    if (list) {
        list.innerHTML = '';
        list.classList.toggle('hidden', items.length === 0);
        list.classList.toggle('flex', items.length > 0);
        items.forEach((item) => {
            const pill = document.createElement('div');
            pill.className = 'inline-flex max-w-full items-center gap-2 rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-[13px] font-medium text-sky-700';
            const label = document.createElement('span');
            label.className = 'truncate';
            label.textContent = buildSelectionPillLabel(item);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'inline-flex h-5 w-5 items-center justify-center rounded text-sky-600 transition hover:bg-sky-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500';
            remove.setAttribute('aria-label', `Remove ${buildSelectionPillLabel(item)}`);
            remove.innerHTML = '&times;';
            remove.addEventListener('click', () => {
                state.selections.delete(item.scope);
                renderBrowser();
                renderSelectionSummary();
            });
            pill.appendChild(label);
            pill.appendChild(remove);
            list.appendChild(pill);
        });
    }

    if (chips) {
        chips.innerHTML = '';
        availableTabs().filter((tabKey) => tabKey !== 'move' || moveEnabled()).forEach((tabKey) => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600';
            chip.textContent = tabDefinitions[tabKey].label;
            chips.appendChild(chip);
        });
    }
};

const updateSelection = (scope, checked) => {
    if (checked) state.selections.add(scope);
    else state.selections.delete(scope);
    renderBrowser();
    renderSelectionSummary();
};

const renderModalTabs = () => {
    const container = byId('settings-modal-tabs');
    if (!container) return;
    container.innerHTML = '<div class="flex flex-wrap gap-2"></div>';
    const rail = container.firstElementChild;
    availableTabs().forEach((tabKey) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.tab = tabKey;
        button.className = `rounded-full px-3.5 py-1.5 text-sm font-semibold transition ${state.modalTab === tabKey ? 'bg-sky-500 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'}`;
        button.textContent = tabDefinitions[tabKey].label;
        button.addEventListener('click', () => { state.modalTab = tabKey; renderModalTabs(); renderModalPanels(); });
        rail.appendChild(button);
    });
};

const renderModalPanels = () => {
    document.querySelectorAll('.settings-modal-panel').forEach((panel) => panel.classList.add('hidden'));
    document.querySelector(`.settings-modal-panel[data-panel="${state.modalTab}"]`)?.classList.remove('hidden');
    const saveButton = byId('settings-modal-save');
    if (saveButton) {
        const disabled = state.loading || state.loadFailed || (state.modalTab === 'move' && !moveEnabled());
        const centralQa = @json(session('platform','perfectlum') === 'perfectlum') && state.modalTab === 'qa';
        saveButton.hidden = centralQa;
        saveButton.disabled = state.saving || disabled || centralQa;
        saveButton.classList.toggle('opacity-50', disabled);
        saveButton.classList.toggle('cursor-not-allowed', disabled);
        saveButton.textContent = state.modalTab === 'move' ? text.moveWorkstations : `Save ${tabDefinitions[state.modalTab].label}`;
    }
    const moveWarning = byId('settings-move-warning');
    if (moveWarning) moveWarning.classList.toggle('hidden', moveEnabled());
    byId('settings-modal-loading')?.classList.toggle('hidden', !state.loading);
    byId('settings-modal-body')?.classList.toggle('hidden', state.loading);
    byId('settings-modal-body')?.setAttribute('aria-busy', String(state.loading));
    if (byId('settings-modal-body')) byId('settings-modal-body').inert = state.loading || state.loadFailed;
};

const fillModalSummary = () => {
    const chips = byId('settings-modal-summary-chips');
    if (!chips) return;
    chips.innerHTML = '';
    const summaryItems = [
        `${targetTypeMeta[state.targetType].label} target`,
        `${currentSelections().length} item${currentSelections().length === 1 ? '' : 's'} selected`,
        `${affectedWorkstationIds().length} workstation${affectedWorkstationIds().length === 1 ? '' : 's'} affected`,
    ];
    summaryItems.forEach((item) => {
        const chip = document.createElement('span');
        chip.className = 'inline-flex rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-600';
        chip.textContent = item;
        chips.appendChild(chip);
    });
};

const applyPayloadToFields = async () => {
    const payload = state.currentPayload || { data: {}, options: {}, meta: { mixedFields: [] } };
    const data = payload.data || {};
    const options = payload.options || {};

    const resolvedOptions = {
        Language: optionSource('Language', options.Language),
        DataBaseSynchronizationInterval: optionSource('DataBaseSynchronizationInterval', options.DataBaseSynchronizationInterval),
        RemindMinutes: optionSource('RemindMinutes', options.RemindMinutes),
        backupPeriod: optionSource('backupPeriod', options.backupPeriod),
        units: optionSource('units', options.units),
        LumUnits: optionSource('LumUnits', options.LumUnits),
        AmbientStable: optionSource('AmbientStable', options.AmbientStable),
        CalibrationPresents: optionSource('CalibrationPresents', options.CalibrationPresents),
        CalibrationType: optionSource('CalibrationType', options.CalibrationType),
        ColorTemperatureAdjustment: optionSource('ColorTemperatureAdjustment', options.ColorTemperatureAdjustment_extcombo || options.ColorTemperatureAdjustment),
        WhiteLevel_u_extcombo: optionSource('WhiteLevel_u_extcombo', options.WhiteLevel_u_extcombo),
        BlackLevel_u_extcombo: optionSource('BlackLevel_u_extcombo', options.BlackLevel_u_extcombo),
        UsedRegulation: optionSource('UsedRegulation', options.UsedRegulation),
        workgroup_id: optionSource('workgroup_id', options.workgroup_id),
    };

    populateSelect('Language', resolvedOptions.Language, data.Language, isMixed('Language'), 'Select language');
    populateSelect('DataBaseSynchronizationInterval', resolvedOptions.DataBaseSynchronizationInterval, data.DataBaseSynchronizationInterval, isMixed('DataBaseSynchronizationInterval'), 'Select sync interval');
    populateSelect('RemindMinutes', resolvedOptions.RemindMinutes, data.RemindMinutes, isMixed('RemindMinutes'), 'Select reminder interval');
    populateSelect('backupPeriod', resolvedOptions.backupPeriod, data.backupPeriod, isMixed('backupPeriod'), 'Select backup period');
    populateSelect('units', resolvedOptions.units, data.units, isMixed('units'), 'Select length unit');
    populateSelect('LumUnits', resolvedOptions.LumUnits, data.LumUnits, isMixed('LumUnits'), 'Select luminance unit');
    populateSelect('AmbientStable', resolvedOptions.AmbientStable, data.AmbientStable, isMixed('AmbientStable'), 'Select a value');
    populateSelect('CalibrationPresents', resolvedOptions.CalibrationPresents, data.CalibrationPresents, isMixed('CalibrationPresents'), 'Select a preset');
    populateSelect('CalibrationType', resolvedOptions.CalibrationType, data.CalibrationType, isMixed('CalibrationType'), 'Select luminance response');
    populateSelect('ColorTemperatureAdjustment', resolvedOptions.ColorTemperatureAdjustment, data.ColorTemperatureAdjustment, isMixed('ColorTemperatureAdjustment'), 'Select a color temperature');
    populateSelect('WhiteLevel_u_extcombo', resolvedOptions.WhiteLevel_u_extcombo, data.WhiteLevel_u_extcombo || data.WhiteLevel, isMixed('WhiteLevel_u_extcombo') || isMixed('WhiteLevel'), 'Select max luminance');
    populateSelect('BlackLevel_u_extcombo', resolvedOptions.BlackLevel_u_extcombo, data.BlackLevel_u_extcombo || data.BlackLevel, isMixed('BlackLevel_u_extcombo') || isMixed('BlackLevel'), 'Select min luminance');
    populateSelect('UsedRegulation', resolvedOptions.UsedRegulation, data.UsedRegulation, isMixed('UsedRegulation'), text.selectRegulation);
    populateSelect('workgroup_id', resolvedOptions.workgroup_id, data.workgroup_id, false, moveEnabled() ? text.selectDestinationWorkgroup : text.moveUnavailable);
    const moveSelect = byId('workgroup_id');
    if (moveSelect) moveSelect.disabled = !moveEnabled();

    fieldIds.forEach((fieldId) => {
        if (['Language','DataBaseSynchronizationInterval','RemindMinutes','backupPeriod','units','LumUnits','AmbientStable','CalibrationPresents','CalibrationType','ColorTemperatureAdjustment','WhiteLevel_u_extcombo','BlackLevel_u_extcombo','UsedRegulation','UsedClassification','workgroup_id'].includes(fieldId)) return;
        setInputValue(fieldId, data[fieldId]);
    });

    fieldIds.forEach((fieldId) => applyMixedState(fieldId, isMixed(fieldId)));

    if (data.UsedRegulation) {
        await refreshClassificationOptions();
    } else {
        populateSelect('UsedClassification', [], '', isMixed('UsedClassification'), 'Select display category');
    }

    const mixedHint = byId('settings-modal-mixed-hint');
    if (mixedHint) mixedHint.classList.toggle('hidden', !(payload.meta?.mixedFields || []).length);
    initSearchableSelects();
    syncConditionalFields();
};

const refreshClassificationOptions = async () => {
    const regulation = byId('UsedRegulation')?.value;
    if (!regulation || !state.currentScope) {
        populateSelect('UsedClassification', [], '', isMixed('UsedClassification'), 'Select display category');
        return;
    }
    const response = await fetch(`/app-settings/get/categories?id=${encodeURIComponent(state.currentScope)}&regulation=${encodeURIComponent(regulation)}`);
    if (!response.ok) return;
    const options = await response.json();
    populateSelect('UsedClassification', options, state.currentPayload?.data?.UsedClassification, isMixed('UsedClassification'), 'Select display category');
    setInputValue('UsedClassificationForLastScheduling', byId('UsedClassification')?.value || state.currentPayload?.data?.UsedClassificationForLastScheduling || '');
    setInputValue('UsedRegulationForLastScheduling', regulation);
    syncConditionalFields();
};

const openModal = async () => {
    if (!currentSelections().length) return;
    state.currentScope = loadScope();
    if (!state.currentScope) return;
    state.returnFocus = document.activeElement;
    showConfigModal();
    state.modalOpen = true;
    byId('settings-modal-close')?.focus();
    state.loading = true;
    state.loadFailed = false;
    const loadSequence = ++state.loadSequence;
    fillModalSummary();
    state.modalTab = availableTabs()[0];
    renderModalTabs();
    renderModalPanels();
    setStatus(text.loadingWorkstationSettings, 'neutral');
    resetForms();
    window.PreferenceConflictReview?.clear(byId('settings-conflict-review'));
    try {
        const response = await fetch(`/app-settings/${state.currentScope}`);
        if (!response.ok) throw new Error('Settings request failed');
        const payload = await response.json();
        if (!state.modalOpen || loadSequence !== state.loadSequence) return;
        state.currentPayload = payload;
        await applyPayloadToFields();
        snapshotSettingsForms();
        if (payload.workstations?.length === 1) window.PreferenceConflictReview?.mount(byId('settings-conflict-review'), payload.workstations[0].id, {hasUnsaved: () => !!state.fieldEdits?.size, resolved: openModal});
        else if (payload.workstations?.length > 1) byId('settings-conflict-review').textContent = 'Review sync conflicts from each workstation�s settings.';
        if (!state.modalOpen || loadSequence !== state.loadSequence) return;
        setStatus('Review the current tab, then save the section you want to apply.', 'neutral');
    } catch (_) {
        if (!state.modalOpen || loadSequence !== state.loadSequence) return;
        state.loadFailed = true;
        setStatus(text.failedToLoadWorkstationSettings, 'error');
    } finally {
        if (loadSequence === state.loadSequence) {
            state.loading = false;
            renderModalPanels();
        }
    }
};

const closeModal = () => {
    hideConfigModal();
    state.modalOpen = false;
    state.loadSequence++;
    const returnFocus = state.returnFocus;
    state.returnFocus = null;
    if (returnFocus?.isConnected) returnFocus.focus();
};


    // Compare with what this editor loaded, never with other fields in a stale form.
    function editedSettingsPatch(formData, baseline, groups = [], explicit = new Set(), touched = null) {
        const current = Object.fromEntries(formData);
        const keep = new Set(['_token']);
        const allowed = touched ? new Set(touched) : null;
        if (allowed?.has('CalibrationPresents')) {
            ['CalibrationType', 'ColorTemperatureAdjustment', 'ColorTemperatureAdjustment_ext'].forEach(key => allowed.add(key));
        }
        if (allowed?.has('CalibrationType')) allowed.add('Gamma');
        if (allowed?.has('UsedRegulation')) allowed.add('bodyRegion');
        for (const group of groups) if (allowed && group.some(key => allowed.has(key))) group.forEach(key => allowed.add(key));
        for (const [key, value] of Object.entries(current)) {
            if (key === '_token') continue;
            if (allowed && !allowed.has(key)) continue;
            if (String(value) !== String(baseline?.[key] ?? '') || explicit.has(key)) keep.add(key);
        }
        for (const group of groups) {
            if (group.some(key => keep.has(key))) group.forEach(key => keep.add(key));
        }
        for (const key of Array.from(formData.keys())) if (!keep.has(key)) formData.delete(key);
        // Unit context belongs to the entered ambient value, not an instruction to change units.
        if (formData.has('AmbientLight')) formData.set('_ambient_unit', current.LumUnits || 'cd');
        return formData;
    }

    const settingsPatchGroups = [
        ['ColorTemperatureAdjustment', 'ColorTemperatureAdjustment_ext'],
        ['WhiteLevel_u_extcombo', 'WhiteLevel_u_input', 'WhiteLevel', 'SetWhiteLevel'],
        ['BlackLevel_u_extcombo', 'BlackLevel_u_input', 'BlackLevel', 'SetBlackLevel'],
        ['UsedRegulation', 'UsedClassification', 'UsedRegulationForLastScheduling', 'UsedClassificationForLastScheduling'],
    ];

const settingsFormMap = {
    application: 'settings-modal-form-application', calibration: 'settings-modal-form-calibration',
    qa: 'settings-modal-form-qa', location: 'settings-modal-form-location', move: 'settings-modal-form-move',
};
const settingsFormData = (tab) => {
    const form = byId(settingsFormMap[tab]);
    const data = form ? new FormData(form) : new FormData();
    const switches = { application: ['PutDisplaysToEnergySaveMode','UseScheduler','UpdateSoftwareAutomaticaly'], calibration: ['CreateICCICMProfile'], qa: ['AutoDailyTests'] };
    for (const key of switches[tab] || []) {
        const field = byId(key);
        if (field) data.set(key, field.checked ? '1' : '0');
    }
    if (tab === 'calibration') {
        for (const [name, flag] of [['WhiteLevel','SetWhiteLevel'],['BlackLevel','SetBlackLevel']]) {
            const selected = byId(`${name}_u_extcombo`)?.value || '';
            if (!selected && (isMixed(name) || !state.currentPayload?.data?.[name])) { data.delete(name); data.delete(flag); continue; }
            data.set(name, selected === 'custom' ? (byId(`${name}_u_input`)?.value || '').trim() : selected);
            data.set(flag, selected === 'native' ? 'false' : 'true');
        }
    }
    return data;
};
const snapshotSettingsForms = () => {
    state.fieldBaseline = Object.fromEntries(Object.keys(settingsFormMap).map(tab => [tab, Object.fromEntries(settingsFormData(tab))]));
    state.explicitMixedFields = new Set();
    state.fieldEdits = new Set();
};

const saveCurrentTab = async () => {
    if (state.saving || state.loading || state.loadFailed) return;
    if (state.modalTab === 'move' && !moveEnabled()) return;
    const actionMap = { application: 'app', calibration: 'dc', qa: 'qa', location: 'location', move: 'app' };
    const formMap = {
        application: 'settings-modal-form-application',
        calibration: 'settings-modal-form-calibration',
        qa: 'settings-modal-form-qa',
        location: 'settings-modal-form-location',
        move: 'settings-modal-form-move',
    };
    const form = byId(formMap[state.modalTab]);
    if (!form) return;

    state.saving = true;
    renderModalPanels();
    setStatus('Saving changes...', 'neutral');

    const saveTargets = saveScopes();
    const full = settingsFormData(state.modalTab);
    const snapshot = Object.fromEntries(full);
    const patch = editedSettingsPatch(full, state.fieldBaseline?.[state.modalTab], settingsPatchGroups, state.explicitMixedFields, state.fieldEdits);
    for (const scope of saveTargets) {
        if (!Array.from(patch.keys()).some(key => key !== '_token')) continue;
        const formData = patch;
        const response = await fetch(`/app-settings/save/${actionMap[state.modalTab]}/${scope}`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': config.csrf },
            body: formData,
        });

        if (!response.ok) {
            state.saving = false;
            renderModalPanels();
            setStatus(text.failedToSaveSettings, 'error');
            return;
        }
    }

    state.saving = false;
    renderModalPanels();
    state.fieldBaseline[state.modalTab] = snapshot;
    for (const key of Object.keys(snapshot)) { state.explicitMixedFields.delete(key); state.fieldEdits.delete(key); }
    setStatus('Settings saved successfully.', 'success');
};

const initEvents = () => {
    for (const formId of Object.values(settingsFormMap)) {
        for (const eventName of ['input', 'change']) byId(formId)?.addEventListener(eventName, event => {
            const key = event.target?.name;
            if (key) state.fieldEdits?.add(key);
            if (key && isMixed(key)) state.explicitMixedFields?.add(key);
        });
    }
    byId('settings-browser-search')?.addEventListener('input', (event) => { state.search = event.target.value || ''; renderBrowser(); });
    byId('settings-expand-toggle')?.addEventListener('click', () => {
        const details = Array.from(byId('settings-browser-panel')?.querySelectorAll('details[data-browser-key]') || []);
        const expand = details.some((detail) => !detail.open);
        details.forEach((detail) => { detail.open = expand; });
        state.browserExpanded = expand;
        updateExpandToggle();
    });
    byId('settings-clear-selection')?.addEventListener('click', () => { state.selections.clear(); renderBrowser(); renderSelectionSummary(); });
    byId('settings-open-config')?.addEventListener('click', openModal);
    byId('settings-config-overlay')?.addEventListener('click', closeModal);
    byId('settings-modal-close')?.addEventListener('click', closeModal);
    byId('settings-modal-cancel')?.addEventListener('click', closeModal);
    byId('settings-modal-save')?.addEventListener('click', saveCurrentTab);
    byId('settings-config-panel')?.parentElement?.addEventListener('click', (event) => {
        if (event.target === event.currentTarget) closeModal();
    });
    byId('settings-config-panel')?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();
            return;
        }
        if (event.key !== 'Tab') return;
        const focusable = Array.from(byId('settings-config-panel').querySelectorAll('button:not(:disabled), a[href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex="0"]'))
            .filter(el => el.getClientRects().length && !el.closest('[inert]') && el.tabIndex >= 0);
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (!first) return;
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });

    document.querySelectorAll('.settings-target-type').forEach((button) => {
        button.addEventListener('click', () => {
            if (state.targetType === button.dataset.targetType) return;
            state.targetType = button.dataset.targetType;
            state.selections.clear();
            state.browserExpanded = false;
            byId('settings-browser-panel').innerHTML = '';
            if (state.modalOpen) closeModal();
            renderTargetTypeButtons();
            renderBrowser();
            renderSelectionSummary();
        });
    });

    byId('settings-browser-panel')?.addEventListener('click', (event) => {
        if (!event.target.closest('summary')) return;
        state.browserExpanded = false;
        requestAnimationFrame(updateExpandToggle);
    });

    byId('settings-browser-panel')?.addEventListener('change', (event) => {
        const checkbox = event.target.closest('input[data-scope]');
        if (!checkbox) return;
        updateSelection(checkbox.dataset.scope, checkbox.checked);
    });

    byId('PutDisplaysToEnergySaveMode')?.addEventListener('change', syncConditionalFields);
    byId('ColorTemperatureAdjustment')?.addEventListener('change', () => {
        syncConditionalFields();
        if (byId('ColorTemperatureAdjustment')?.value !== '20') byId('ColorTemperatureAdjustment_ext').value = '';
    });
    byId('WhiteLevel_u_extcombo')?.addEventListener('change', () => {
        const selected = byId('WhiteLevel_u_extcombo')?.value || '';
        if (selected && selected !== 'custom' && selected !== 'native') {
            byId('WhiteLevel').value = selected;
            byId('SetWhiteLevel').value = 'true';
        } else if (selected === 'native') {
            byId('SetWhiteLevel').value = 'false';
        } else {
            byId('SetWhiteLevel').value = 'true';
        }
        syncConditionalFields();
    });
    byId('BlackLevel_u_extcombo')?.addEventListener('change', syncConditionalFields);
    byId('WhiteLevel_u_input')?.addEventListener('input', () => {
        if (byId('WhiteLevel_u_extcombo')?.value === 'custom') {
            byId('WhiteLevel').value = byId('WhiteLevel_u_input').value;
            byId('SetWhiteLevel').value = 'true';
        }
    });
    byId('UsedRegulation')?.addEventListener('change', async () => {
        byId('UsedRegulationForLastScheduling').value = byId('UsedRegulation').value;
        await refreshClassificationOptions();
    });
    byId('UsedClassification')?.addEventListener('change', () => {
        byId('UsedClassificationForLastScheduling').value = byId('UsedClassification').value;
    });

    const onDocumentClick = (event) => {
        searchableSelects.forEach((instance, id) => {
            if (!instance.wrapper.contains(event.target)) {
                instance.panel.classList.add('hidden');
            }
        });
    };

    document.addEventListener('click', onDocumentClick);

    return () => {
        document.removeEventListener('click', onDocumentClick);
    };
};

const setText = (id, value) => { const el = byId(id); if (el) el.textContent = value; };

const boot = () => {
    buildHierarchy();
    renderTargetTypeButtons();
    renderBrowser();
    renderSelectionSummary();
    resetForms();
    window.PreferenceConflictReview?.clear(byId('settings-conflict-review'));
    initSearchableSelects();
    return initEvents();
};

const launch = () => {
    if (window.Perfectlum?.mountMobilePage && document.body?.dataset.surface === 'mobile') {
        window.Perfectlum.mountMobilePage('workstation-settings-editor', boot);
        return;
    }

    boot();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', launch, { once: true });
} else {
    launch();
}
})();
</script>
@endpush
@endonce


