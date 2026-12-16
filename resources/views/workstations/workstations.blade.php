@include('common.navigations.header')

@php
    $role = session('role');
    $canManageWorkstations = in_array($role, ['super', 'admin'], true);
    $statusFilter = request('type', request('status'));
    $initialWorkstationStatus = in_array($statusFilter, ['ok', 'failed', 'past_issue', 'offline'], true) ? $statusFilter : '';
    $workstationText = [
        'allFacilities' => __('All facilities'),
        'allWorkgroups' => __('All workgroups'),
        'selectFacility' => __('Select facility'),
        'selectWorkgroup' => __('Select workgroup'),
        'option' => __('option'),
        'options' => __('options'),
        'noOptionsFound' => __('No options found'),
        'display' => __('display'),
        'displays' => __('displays'),
        'needAttention' => __('need attention'),
        'pastIssue' => __('past issue'),
        'pastIssues' => __('past issues'),
        'displayNotOk' => __('display not ok'),
        'displaysNotOk' => __('displays not ok'),
        'withPastIssues' => __('with past issues'),
        'displaysPastIssueTitle' => __('Displays with past issues'),
        'displaysNotOkTitle' => __('Displays not OK'),
        'noDisplaysPastIssue' => __('No displays currently have past issues in this workstation.'),
        'noDisplaysNotOk' => __('No displays are currently reported Not OK in this workstation.'),
        'unableToLoadPastIssueDisplays' => __('Unable to load displays with past issues.'),
        'unableToLoadDisplaysNotOk' => __('Unable to load displays reported Not OK.'),
        'name' => __('Name'),
        'workgroup' => __('Workgroup'),
        'facility' => __('Facility'),
        'sleepTime' => __('Sleep Time'),
        'displaysLabel' => __('Displays'),
        'lastConnected' => __('Last Connected'),
        'actions' => __('Actions'),
        'view' => __('View'),
        'previewDisplays' => __('Preview 9 displays'),
        'searchWorkstations' => __('Search workstations...'),
        'searchFacilities' => __('Search facilities...'),
        'searchWorkgroups' => __('Search workgroups...'),
        'previous' => __('Previous'),
        'next' => __('Next'),
        'showing' => __('Showing'),
        'of' => __('of'),
        'page' => __('Page'),
        'results' => __('results'),
        'loading' => __('Loading...'),
        'noMatchingRecordsFound' => __('No matching records found'),
        'unableToLoadData' => __('Unable to load data'),
        'displaysNeedAttentionTitle' => __('Displays needing attention'),
        'loadingAttentionDisplays' => __('Loading displays needing attention...'),
        'noDisplaysNeedAttention' => __('No displays currently need attention in this workstation.'),
        'unableToLoadAttentionDisplays' => __('Unable to load displays needing attention.'),
        'openDisplay' => __('Open Display'),
        'loadingMore' => __('Loading more...'),
        'saveChanges' => __('Save Changes'),
        'saving' => __('Saving...'),
        'updateWorkstationDetails' => __('Update workstation details'),
        'adjustWorkstationTable' => __('Adjust workstation information and settings without leaving the table.'),
        'unableToLoadWorkstationSettings' => __('Unable to load workstation settings.'),
        'unableToSaveWorkstation' => __('Unable to save workstation.'),
        'workstationSettingsSaved' => __('Workstation settings saved successfully.'),
        'deleteWorkstation' => __('Delete Workstation'),
        'deleting' => __('Deleting...'),
        'unableToDeleteWorkstation' => __('Unable to delete workstation.'),
        'workstationDetail' => __('Workstation Detail'),
        'application' => __('Application'),
        'displayCalibration' => __('Display Calibration'),
        'qualityAssurance' => __('Quality Assurance'),
        'location' => __('Location'),
        'other' => __('Other'),
        'workstationName' => __('Workstation Name'),
        'language' => __('Language'),
        'databaseSynchronizationInterval' => __('Database Synchronization Interval'),
        'reminderInterval' => __('Reminder Interval'),
        'backupPeriod' => __('Backup Period'),
        'selectLanguage' => __('Select language'),
        'selectSyncInterval' => __('Select sync interval'),
        'selectReminderInterval' => __('Select reminder interval'),
        'selectBackupPeriod' => __('Select backup period'),
        'enableScheduler' => __('Enable Scheduler'),
        'enableSchedulerDescription' => __('Allow the client application to run and remind scheduled tasks.'),
        'schedulerAppliedOnNextSync' => __('Applied on the workstation after the next client sync.'),
        'reminderRequiresScheduler' => __('Enable Scheduler first to adjust reminder timing.'),
        'updateSoftwareAutomatically' => __('Update Software Automatically'),
        'updateSoftwareAutomaticallyDescription' => __('Let the workstation pull approved software updates automatically.'),
        'unitsOfLength' => __('Units of Length'),
        'unitsOfLuminance' => __('Units of Luminance'),
        'veilingLuminance' => __('Veiling Luminance'),
        'ambientConditionsStable' => __('Ambient Conditions Stable'),
        'autoSwitchOffDisplayDuringAmbientTest' => __('Automatically switch off displays during ambient test'),
        'energySaveStart' => __('Energy Save Start'),
        'energySaveEnd' => __('Energy Save End'),
        'selectLengthUnit' => __('Select length unit'),
        'selectLuminanceUnit' => __('Select luminance unit'),
        'selectValue' => __('Select value'),
        'onlySuperUsersCanChangeWorkgroup' => __('Only super users can change workgroup.'),
        'enableDisplayEnergySaveMode' => __('Enable Display Energy Save Mode'),
        'preset' => __('Preset'),
        'selectPreset' => __('Select preset'),
        'luminanceResponse' => __('Luminance Response'),
        'selectResponse' => __('Select response'),
        'colorTemperature' => __('Color Temperature'),
        'selectTemperature' => __('Select temperature'),
        'maxLuminance' => __('Max Luminance (cd/m2)'),
        'selectMaxLuminance' => __('Select max luminance'),
        'minLuminance' => __('Min Luminance (cd/m2)'),
        'selectMinLuminance' => __('Select min luminance'),
        'gammaValue' => __('Gamma Value'),
        'customValue' => __('Custom value'),
        'controlledByPreset' => __('Controlled by preset'),
        'nativeHint' => __('Native follows the display hardware capability.'),
        'blackLevel' => __('Black Level'),
        'applyWhiteLevel' => __('Apply white level target'),
        'applyWhiteLevelDescription' => __('Tell the client to apply the selected max luminance target during calibration.'),
        'applyBlackLevel' => __('Apply black level target'),
        'applyBlackLevelDescription' => __('Tell the client to apply the selected black level target during calibration.'),
        'gamut' => __('Gamut'),
        'selectGamut' => __('Select gamut'),
        'createDisplayIccProfile' => __('Create Display ICC Profile'),
        'createProfileDuringCalibration' => __('Create Display ICC Profile'),
        'regulation' => __('Regulation'),
        'selectRegulation' => __('Select regulation'),
        'displayCategory' => __('Display Category'),
        'selectCategory' => __('Select category'),
        'roomClass' => __('Room Class'),
        'bodyRegion' => __('Body Region'),
        'startDailyTestsAutomatically' => __('Start daily tests automatically'),
        'qaStepsCatalog' => __('QA Steps Catalog'),
        'qaStepsCatalogDescription' => __('Read-only QA step details received from the client application.'),
        'qaStepsCatalogEmpty' => __('No QA step catalog has been received from this workstation yet.'),
        'received' => __('Received'),
        'facilityLabel' => __('Facility Label'),
        'department' => __('Department'),
        'room' => __('Room'),
        'responsiblePerson' => __('Responsible Person'),
        'address' => __('Address'),
        'city' => __('City'),
        'email' => __('Email'),
        'phoneNumber' => __('Phone Number'),
        'invalidEmail' => __('Enter a valid email address.'),
        'invalidPhone' => __('Phone number must contain digits only and be no more than 15 digits.'),
    ];
@endphp

<style>
    .workstation-directory-shell {
        border-radius: 2rem;
        border: 1px solid #d5e0ec;
        background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
        box-shadow: 0 26px 64px -46px rgba(15, 23, 42, 0.34);
        overflow: hidden;
    }
    .workstation-table-controlbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 18px;
        border-bottom: 1px solid #e3ecf5;
        background: linear-gradient(180deg, #f4f9ff 0%, #ffffff 100%);
    }
    .workstation-controls-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .workstation-filter-picker {
        position: relative;
        min-width: 240px;
    }
    .workstation-filter-trigger {
        width: 100%;
        height: 36px;
        border-radius: 999px;
        border: 1px solid #d3dfec;
        background: #ffffff;
        color: #4b6078;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        padding: 0 12px;
    }
    .workstation-filter-panel {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        width: max(100%, 310px);
        max-width: min(420px, calc(100vw - 32px));
        z-index: 40;
        border-radius: 16px;
        border: 1px solid #d3dfec;
        background: #ffffff;
        box-shadow: 0 24px 50px -26px rgba(15, 23, 42, 0.32);
        padding: 10px;
    }
    .workstation-filter-search {
        width: 100%;
        height: 34px;
        border-radius: 10px;
        border: 1px solid #d7e3ef;
        padding: 0 10px;
        font-size: var(--type-caption);
        color: #334155;
    }
    .workstation-filter-search:focus {
        outline: none;
        border-color: #1d9bf0;
        box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.14);
    }
    .workstation-location-breadcrumb { display: flex; min-height: 26px; align-items: center; gap: 6px; padding: 0 4px 8px; color: #91a5ba; font-size: var(--type-caption); font-weight: var(--type-weight-medium); }
    .workstation-location-breadcrumb button { color: #4c637e; }
    .workstation-location-breadcrumb button:hover { color: #087ebc; }
    .workstation-location-options { max-height: 230px; min-height: 48px; overflow-y: auto; padding: 7px 0; }
    .workstation-location-row { display: flex; min-height: 38px; align-items: center; border-radius: 7px; }
    .workstation-location-row:hover, .workstation-location-row.is-selected { background: #eef8fe; }
    .workstation-location-row > button:first-child { flex: 1; min-width: 0; overflow: hidden; padding: 8px 10px; color: #304861; text-align: left; text-overflow: ellipsis; white-space: nowrap; font-size: var(--type-caption); font-weight: var(--type-weight-medium); }
    .workstation-location-row.is-selected > button:first-child { color: #087ebc; }
    .workstation-location-next { width: 32px; height: 32px; margin-right: 3px; border-radius: 6px; color: #7794ae; font-size: 20px; line-height: 1; }
    .workstation-location-next:hover { background: #dbefff; color: #087ebc; }
    .workstation-location-empty { padding: 12px 10px; color: #8191a4; font-size: var(--type-caption); }
    .workstation-location-footer { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 9px 4px 1px; border-top: 1px solid #e8eef5; color: #8191a4; font-size: var(--type-caption); }
    .workstation-location-footer button { min-height: 30px; padding: 0 11px; border-radius: 7px; background: #0c9bdd; color: white; font-weight: var(--type-weight-strong); }
    .workstation-location-footer button:hover { background: #087ebc; }
    .workstation-status-group {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px;
        border-radius: 999px;
        border: 1px solid #d3dfec;
        background: #f3f8fe;
    }
    .workstation-status-pill {
        height: 36px;
        border: 1px solid transparent;
        border-radius: 999px;
        padding: 0 14px;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        color: #4c6077;
        transition: all .18s ease;
    }
    .workstation-status-pill:hover {
        color: #243b53;
        background: #eff6fd;
    }
    .workstation-status-pill.is-active-all {
        border-color: #bae6fd;
        background: #f0f9ff;
        color: #0369a1;
        box-shadow: inset 0 0 0 1px rgba(14, 165, 233, 0.18);
    }
    .workstation-status-pill.is-active-ok {
        border-color: #a7f3d0;
        background: #ecfdf5;
        color: #047857;
        box-shadow: inset 0 0 0 1px rgba(16, 185, 129, 0.22);
    }
    .workstation-status-pill.is-active-failed {
        border-color: #fecdd3;
        background: #fff1f2;
        color: #be123c;
        box-shadow: inset 0 0 0 1px rgba(244, 63, 94, 0.22);
    }
    .workstation-status-pill.is-active-past-issue {
        border-color: #fcd34d;
        background: #fffbeb;
        color: #b45309;
        box-shadow: inset 0 0 0 1px rgba(217, 119, 6, 0.28);
    }
    .workstation-reset-btn {
        height: 36px;
        border-radius: 999px;
        border: 1px solid #d3dfec;
        background: #fff;
        color: #4b6078;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        padding: 0 14px;
        transition: all .18s ease;
    }
    .workstation-reset-btn:hover {
        border-color: #9ec6ea;
        color: #1f4f80;
        background: #f3f9ff;
    }
    .workstation-table-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 14px 18px;
        border-bottom: 1px solid #e3ecf5;
        background: #f8fbff;
    }
    .workstation-table-search-wrap {
        position: relative;
        width: min(440px, 100%);
    }
    .workstation-table-search {
        width: 100%;
        height: 42px;
        border-radius: 999px;
        border: 1px solid #c9d8e8;
        padding: 0 46px 0 16px;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        color: #12263a;
        background: #fff;
    }
    .workstation-table-search:focus {
        outline: none;
        border-color: #1d9bf0;
        box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.16);
    }
    .workstation-table-search-clear {
        position: absolute;
        top: 50%;
        right: 8px;
        display: inline-flex;
        width: 28px;
        height: 28px;
        align-items: center;
        justify-content: center;
        transform: translateY(-50%);
        border: 0;
        border-radius: 999px;
        color: #64748b;
        background: transparent;
        transition: background .18s ease, color .18s ease;
    }
    .workstation-table-search-clear:hover,
    .workstation-table-search-clear:focus {
        color: #0f172a;
        background: #e8f2fb;
        outline: none;
    }
    .workstation-table-search-clear[hidden] {
        display: none;
    }
    .workstation-table-wrap {
        overflow-x: auto;
        background: #fff;
    }
    .workstation-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 1080px;
        table-layout: fixed;
    }
    .workstation-table th {
        padding: 13px 16px;
        text-align: left;
        border-bottom: 1px solid #d8e4f0;
        background: #e9f1fa;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #4d647d;
        white-space: nowrap;
    }
    .workstation-table td {
        padding: 12px 16px;
        border-bottom: 1px solid #edf2f8;
        font-size: var(--type-body);
        color: #334155;
        vertical-align: middle;
        background: #fff;
    }
    .workstation-table td:nth-child(2),
    .workstation-table td:nth-child(3) {
        overflow: visible;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .workstation-tooltip-cell {
        position: relative;
        display: block;
        flex: 1 1 auto;
        min-width: 0;
        max-width: 100%;
        vertical-align: middle;
    }
    .workstation-tooltip-bubble {
        position: absolute;
        left: 0;
        bottom: calc(100% + 10px);
        z-index: 80;
        min-width: 220px;
        max-width: min(420px, 70vw);
        padding: 10px 12px;
        border-radius: 10px;
        background: #0f172a;
        color: #fff;
        box-shadow: 0 18px 38px rgba(15, 23, 42, 0.22);
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1.45;
        letter-spacing: 0;
        white-space: pre-line;
        overflow-wrap: anywhere;
        opacity: 0;
        pointer-events: none;
        transform: translateY(4px);
        transition: opacity .16s ease, transform .16s ease;
    }
    .workstation-tooltip-bubble::after {
        content: '';
        position: absolute;
        left: 18px;
        top: 100%;
        border: 6px solid transparent;
        border-top-color: #0f172a;
    }
    .workstation-tooltip-cell:hover .workstation-tooltip-bubble,
    .workstation-tooltip-cell:focus .workstation-tooltip-bubble {
        opacity: 1;
        transform: translateY(0);
    }
    .workstation-table th:nth-child(4),
    .workstation-table th:nth-child(5),
    .workstation-table th:nth-child(6),
    .workstation-table th:nth-child(7),
    .workstation-table td:nth-child(4),
    .workstation-table td:nth-child(5),
    .workstation-table td:nth-child(6),
    .workstation-table td:nth-child(7) {
        text-align: center;
    }
    .workstation-table th:nth-child(4),
    .workstation-table td:nth-child(4) {
        padding-right: 20px;
    }
    .workstation-table th:nth-child(5),
    .workstation-table td:nth-child(5) {
        padding-left: 20px;
    }
    .workstation-row-clickable {
        cursor: pointer;
    }
    .workstation-scope-cell {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        max-width: 100%;
    }
    .workstation-scope-badge {
        width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #1d9bf0;
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: 0;
        line-height: 1;
        flex-shrink: 0;
    }
    .workstation-scope-link {
        display: block;
        min-width: 0;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .workstation-table tbody tr:hover td {
        background: #f7fbff;
    }
    .workstation-sort-btn {
        border: 0;
        background: transparent;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #5a7087;
        font: inherit;
        letter-spacing: inherit;
        text-transform: inherit;
        cursor: pointer;
        border-radius: 999px;
        padding: 2px 8px;
        margin-left: -8px;
        transition: all .18s ease;
    }
    .workstation-sort-btn:hover {
        background: #f2f7fd;
        color: #2f4d6a;
    }
    .workstation-sort-btn.is-active {
        background: #e2edf9;
        color: #24486b;
    }
    .workstation-sort-indicator {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border-radius: 999px;
        background: #d4e3f4;
        color: #2f5477;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        line-height: 1;
        letter-spacing: 0;
        transition: all .18s ease;
    }
    .workstation-sort-btn.is-active .workstation-sort-indicator {
        background: #2f6fae;
        color: #ffffff;
    }
    .workstation-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px 14px;
        border-top: 1px solid #dbe7f3;
        background: #f7fbff;
    }
    .workstation-pager {
        display: inline-flex;
        gap: 8px;
        align-items: center;
    }
    .workstation-page-btn {
        height: 32px;
        min-width: 32px;
        border-radius: 999px;
        border: 1px solid #c7d6e7;
        background: #ffffff;
        color: #2c4158;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        cursor: pointer;
        padding: 0 12px;
        transition: all .18s ease;
    }
    .workstation-page-btn:hover:not(:disabled) {
        border-color: #1d9bf0;
        color: #0f5f9f;
        background: #f0f8ff;
    }
    .workstation-page-btn:disabled {
        opacity: .45;
        cursor: not-allowed;
    }
    .workstation-row-action {
        width: 36px;
        height: 36px;
        border-radius: 9999px;
        border: 1px solid #d6dee8;
        background: #fff;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .workstation-empty {
        padding: 24px 16px;
        text-align: center;
        color: #5f7388;
        font-size: var(--type-body);
        border-bottom: 1px solid #edf2f8;
    }
    @media (max-width: 1240px) {
        .workstation-table-controlbar {
            flex-wrap: wrap;
            align-items: stretch;
        }
        .workstation-controls-left {
            flex-wrap: wrap;
            width: 100%;
        }
        .workstation-filter-picker {
            min-width: 100%;
        }
        .workstation-status-group {
            width: 100%;
            justify-content: space-between;
        }
        .workstation-status-pill {
            flex: 1 1 0;
            padding: 0 10px;
        }
        .workstation-reset-btn {
            width: 100%;
            justify-content: center;
        }
    }
    @media (max-width: 768px) {
        .workstation-table-toolbar {
            flex-direction: column;
            align-items: stretch;
        }
        .workstation-table-search-wrap {
            width: 100%;
        }
        .workstation-table-footer {
            flex-direction: column;
            align-items: stretch;
        }
        .workstation-pager {
            justify-content: flex-end;
        }
    }
</style>

<div class="flex flex-col gap-6 pb-8">
    <x-page-header title="{{ __('All Workstations') }}" description="{{ __('Manage physical hardware clusters connecting your remote displays.') }}" icon="monitor-speaker">
        <x-slot name="actions">
            <x-export-dropdown
                id="workstation-export-dropdown"
                excel-url="{{ url('reports/workstations?export_type=excel') }}"
                pdf-url="{{ url('reports/workstations?export_type=pdf') }}" />
        </x-slot>
    </x-page-header>

    <div class="flex items-start gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
        <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0"></i>
        <p>{{ __('Workstations are added automatically when the client application connects.') }}</p>
        <span class="ml-auto whitespace-nowrap">{{ \App\Support\ViewerClock::timezone() }}</span>
    </div>

    @if($canManageWorkstations)<div id="workstation-sync-notice" hidden></div>@endif
    <section class="workstation-directory-shell mb-10">
        <div class="directory-controls">
        <div class="workstation-table-controlbar">
            <div class="workstation-controls-left">
                <div class="workstation-filter-picker">
                    <button id="workstation-location-trigger" type="button" class="workstation-filter-trigger inline-flex items-center justify-between gap-2" aria-expanded="false" aria-controls="workstation-location-panel">
                        <span id="workstation-location-label" class="truncate">{{ __('All locations') }}</span>
                        <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
                    </button>
                    <div id="workstation-location-panel" class="workstation-filter-panel hidden">
                        <div id="workstation-location-breadcrumb" class="workstation-location-breadcrumb"></div>
                        <input id="workstation-location-search" type="search" placeholder="{{ __('Search locations...') }}" class="workstation-filter-search" aria-label="{{ __('Search locations') }}">
                        <div id="workstation-location-options" class="workstation-location-options"></div>
                        <div class="workstation-location-footer">
                            <span id="workstation-location-hint"></span>
                            <button id="workstation-location-apply" type="button">{{ __('Use this location') }}</button>
                        </div>
                    </div>
                </div>

                <div class="workstation-status-group">
                    <span id="workstation-status-indicator" class="directory-status-indicator" aria-hidden="true"></span>
                    <button id="workstation-status-all" type="button" data-status="" class="workstation-status-pill">
                        <span class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="layers-3" class="h-4 w-4"></i>
                            <span>{{ __('All') }}</span>
                        </span>
                    </button>
                    <button id="workstation-status-ok" type="button" data-status="ok" class="workstation-status-pill">
                        <span class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="badge-check" class="h-4 w-4"></i>
                            <span>{{ __('OK') }}</span>
                        </span>
                    </button>
                    <button id="workstation-status-failed" type="button" data-status="failed" class="workstation-status-pill">
                        <span class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="triangle-alert" class="h-4 w-4"></i>
                            <span>{{ __('Not OK') }}</span>
                        </span>
                    </button>
                    <button id="workstation-status-offline" type="button" data-status="offline" class="workstation-status-pill">
                        <span class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="wifi-off" class="h-4 w-4"></i>
                            <span>{{ __('Offline') }}</span>
                        </span>
                    </button>
                    <button id="workstation-status-past-issue" type="button" data-status="past_issue" class="workstation-status-pill">
                        <span class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="history" class="h-4 w-4"></i>
                            <span>{{ __('Past issue') }}</span>
                        </span>
                    </button>
                </div>
            </div>

            <div class="directory-controls-right">
            <div class="text-[12px] font-semibold text-slate-500" id="workstation-table-meta" role="status" aria-live="polite" aria-atomic="true" aria-busy="false"></div>
            <button id="reset-workstation-filters" type="button" class="workstation-reset-btn inline-flex items-center gap-2">
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                {{ __('Reset Filters') }}
            </button>
            </div>
        </div>

        <div class="workstation-table-toolbar">
            <div class="workstation-table-search-wrap">
                <input id="workstation-table-search" type="text" class="workstation-table-search" placeholder="{{ __('Search workstations...') }}">
                <button id="workstation-table-search-clear" type="button" class="workstation-table-search-clear" aria-label="{{ __('Clear search') }}" hidden>
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
        </div>

        </div>

        @if($initialWorkstationStatus === 'offline')
            <div id="ws-offline-filter" class="flex items-center gap-3 px-4 py-3 text-sm font-semibold">
                <span>{{ __('Offline clients') }}</span>
                <a class="text-sky-700 underline" href="{{ request()->fullUrlWithoutQuery(['type','status','page']) }}">{{ __('Show all') }}</a>
            </div>
        @endif
        <div class="workstation-table-wrap">
            <table class="workstation-table">
                <colgroup>
                    <col style="width: 24%">
                    <col style="width: 17%">
                    <col style="width: 17%">
                    <col style="width: 11%">
                    <col style="width: 10%">
                    <col style="width: 13%">
                    <col style="width: 8%">
                </colgroup>
                <thead>
                    <tr>
                        <th><button type="button" data-workstation-sort="name" class="workstation-sort-btn"><span>{{ __('Name') }}</span><span class="workstation-sort-indicator" data-workstation-sort-indicator="name">↕</span></button></th>
                        <th><button type="button" data-workstation-sort="wgName" class="workstation-sort-btn"><span>{{ __('Workgroup') }}</span><span class="workstation-sort-indicator" data-workstation-sort-indicator="wgName">↕</span></button></th>
                        <th><button type="button" data-workstation-sort="facName" class="workstation-sort-btn"><span>{{ __('Facility') }}</span><span class="workstation-sort-indicator" data-workstation-sort-indicator="facName">↕</span></button></th>
                        <th><button type="button" data-workstation-sort="sleepTime" class="workstation-sort-btn"><span>{{ __('Sleep Time') }}</span><span class="workstation-sort-indicator" data-workstation-sort-indicator="sleepTime">↕</span></button></th>
                        <th><button type="button" data-workstation-sort="displaysCount" class="workstation-sort-btn"><span>{{ __('Displays') }}</span><span class="workstation-sort-indicator" data-workstation-sort-indicator="displaysCount">↕</span></button></th>
                        <th><button type="button" data-workstation-sort="lastConnected" class="workstation-sort-btn"><span>{{ __('Last Connected') }}</span><span class="workstation-sort-indicator" data-workstation-sort-indicator="lastConnected">↕</span></button></th>
                        <th class="text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="workstations-table-body"></tbody>
            </table>
        </div>

        <div class="workstation-table-footer">
            <div class="text-[12px] font-semibold text-slate-500" id="workstation-table-summary"></div>
            <div class="workstation-pager">
                <button id="workstation-page-prev" type="button" class="workstation-page-btn">{{ __('Previous') }}</button>
                <span id="workstation-page-label" class="text-[12px] font-semibold text-slate-500"></span>
                <button id="workstation-page-next" type="button" class="workstation-page-btn">{{ __('Next') }}</button>
            </div>
        </div>
    </section>
</div>

<div id="workstation-action-overlay" class="pointer-events-none fixed inset-0 z-[1200] hidden">
    <div
        id="workstation-action-menu"
        class="pointer-events-auto fixed hidden w-56 rounded-2xl border border-slate-200 bg-white p-2 shadow-[0_20px_60px_-28px_rgba(15,23,42,0.35)]">
        @if($canManageWorkstations)
            <button
                id="workstation-action-edit"
                type="button"
                class="grid w-full grid-cols-[1rem_1fr] items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-sky-50 hover:text-sky-700">
                <i data-lucide="settings" class="h-4 w-4"></i>
                <span>{{ __('Workstation Setting') }}</span>
            </button>
            <button
                id="workstation-action-delete"
                type="button"
                class="grid w-full grid-cols-[1rem_1fr] items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                <i data-lucide="trash-2" class="h-4 w-4"></i>
                <span>{{ __('Delete Workstation') }}</span>
            </button>
        @endif
    </div>
</div>

@include('common.modals.partials.workstation-edit-modal')

<div id="workstation-delete-modal" class="fixed inset-0 z-[1300] hidden items-center justify-center bg-slate-950/40 p-6">
    <div class="w-full max-w-lg rounded-[2rem] border border-slate-200 bg-white shadow-[0_28px_90px_-44px_rgba(15,23,42,0.55)]">
        <div class="border-b border-slate-200 px-6 py-5">
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-rose-400">{{ __('Delete Workstation') }}</p>
            <h3 class="mt-2 text-2xl font-semibold text-slate-900">{{ __('Reset and remove this workstation?') }}</h3>
            <p class="mt-3 text-sm text-slate-500">
                {{ __('This will remove') }} <span id="workstation-delete-name" class="font-semibold text-slate-700"></span>
                {{ __('from active workspace views and reset its sync identity. If the client reconnects later, it will be treated as a fresh workstation without previous tasks, displays, or history being restored.') }}
            </p>
        </div>

        <div class="flex justify-end gap-3 px-6 py-5">
            <button
                id="workstation-delete-cancel"
                type="button"
                class="inline-flex h-11 items-center rounded-2xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                {{ __('Cancel') }}
            </button>
            <button
                id="workstation-delete-confirm"
                type="button"
                class="inline-flex h-11 items-center rounded-2xl bg-rose-500 px-4 text-sm font-semibold text-white transition hover:bg-rose-400 disabled:cursor-not-allowed disabled:opacity-60">
                {{ __('Delete Workstation') }}
            </button>
        </div>
    </div>
</div>

<div id="workstation-attention-modal" data-feedback-root="details" class="fixed inset-0 z-[1300] hidden items-center justify-center bg-slate-950/40 p-6">
    <div data-feedback-surface="details" role="dialog" aria-modal="true" aria-labelledby="workstation-attention-title" class="flex max-h-[88vh] w-full max-w-6xl flex-col overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-[0_28px_90px_-44px_rgba(15,23,42,0.55)]">
        <div data-feedback-header class="flex items-start justify-between border-b border-slate-200 px-6 py-5">
            <div>
                <p id="workstation-attention-eyebrow" data-feedback-eyebrow class="text-[11px] font-semibold uppercase tracking-[0.24em] text-rose-400">{{ __('Needs Attention') }}</p>
                <h3 id="workstation-attention-title" class="mt-2 text-2xl font-semibold text-slate-900">{{ __('Displays needing attention') }}</h3>
                <p id="workstation-attention-subtitle" class="mt-2 text-sm text-slate-500"></p>
            </div>
            <button id="workstation-attention-close" data-feedback-close type="button" aria-label="{{ __('Close') }}" class="rounded-full border border-slate-200 p-2 text-slate-500 transition hover:bg-slate-50 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div data-feedback-body class="min-h-0 flex-1 px-6 py-6">
            <div id="workstation-attention-loading" class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-10 text-center text-sm text-slate-500">
                <div data-pl-skeleton="table" role="status" aria-label="{{ __('Loading displays needing attention...') }}">{{ __('Loading displays needing attention...') }}</div>
            </div>
            <div id="workstation-attention-error" data-feedback-error role="alert" class="hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4 text-sm text-rose-700"></div>
            <div id="workstation-attention-empty" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm text-emerald-700">{{ __('No displays currently need attention in this workstation.') }}</div>

            <div id="workstation-attention-list-wrap" class="hidden h-[56vh] overflow-y-auto rounded-3xl border border-slate-200 bg-white shadow-inner shadow-slate-100/70 overscroll-contain">
                <table data-tw-compact class="min-w-full table-fixed">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-[11px] font-bold uppercase tracking-[0.16em] text-slate-500">
                        <tr>
                            <th id="workstation-attention-head-display" class="w-[30%] border-b border-r border-slate-200 px-3 py-2 text-left">
                                <button type="button" data-attention-sort="displayName" class="inline-flex items-center gap-1 transition hover:text-slate-700">
                                    <span>{{ __('Display') }}</span><span data-attention-sort-indicator="displayName">↕</span>
                                </button>
                            </th>
                            <th id="workstation-attention-head-secondary" class="w-[19%] border-b border-r border-slate-200 px-3 py-2 text-left">
                                <button type="button" data-attention-sort="updatedAt" class="inline-flex items-center gap-1 transition hover:text-slate-700">
                                    <span>{{ __('Last Sync') }}</span><span data-attention-sort-indicator="updatedAt">↓</span>
                                </button>
                            </th>
                            <th id="workstation-attention-head-detail" class="w-[29%] border-b border-r border-slate-200 px-3 py-2 text-left">
                                <button type="button" data-attention-sort="attentionText" class="inline-flex items-center gap-1 transition hover:text-slate-700">
                                    <span id="workstation-attention-detail-label">{{ __('Detail') }}</span><span data-attention-sort-indicator="attentionText">↕</span>
                                </button>
                            </th>
                            <th id="workstation-attention-head-actions" class="w-[22%] border-b border-slate-200 px-3 py-2 text-center">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody id="workstation-attention-list" class="bg-white"></tbody>
                </table>
                <div id="workstation-attention-more" class="hidden border-t border-slate-200 bg-slate-50 px-4 py-2 text-center text-[12px] font-medium text-slate-500">{{ __('Loading more...') }}</div>
            </div>
        </div>
    </div>
</div>

<script id="workstation-filters-data" type="application/json">{!! json_encode($filters, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<script id="workstation-text-data" type="application/json">{!! json_encode($workstationText, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<script id="workstation-flags-data" type="application/json">{!! json_encode([
    'canManageWorkstations' => $canManageWorkstations,
    'canPreviewDisplays' => app()->environment('staging') && $canManageWorkstations,
    'initialWorkstationStatus' => $initialWorkstationStatus,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<script>
(function () {
    function readJsonScript(id, fallback) {
        const node = document.getElementById(id);
        if (!node) return fallback;

        try {
            const raw = node.textContent?.trim();
            return raw ? JSON.parse(raw) : fallback;
        } catch (error) {
            console.warn(`Failed to parse JSON script: ${id}`, error);
            return fallback;
        }
    }

    const text = readJsonScript('workstation-text-data', {});
    const flags = readJsonScript('workstation-flags-data', {});
    const canManageWorkstations = Boolean(flags.canManageWorkstations);
    const workstationUrl = id => @js(url('workstations')) + '/' + Number(id);
    let initialized = false;
    const state = {
        config: { canChooseFacility: false, facilities: [], workgroupsByFacility: {}, selectedFacilityId: '', selectedWorkgroupId: '' },
        selectedFacilityId: '',
        selectedWorkgroupId: '',
        defaultStatus: '',
        selectedStatus: String(flags.initialWorkstationStatus ?? ''),
        locationLevel: 'facility',
        locationSearch: '',
        locationStage: { facility: '', workgroup: '' },
        actionTarget: null,
        deleteTarget: null,
        workstationRows: [],
        workstationPage: 1,
        workstationLimit: 10,
        workstationTotal: 0,
        workstationLoading: false,
        workstationSearch: '',
        workstationSearchTimer: null,
        workstationSortKey: 'name',
        workstationSortDir: 'asc',
        attentionTarget: null,
        attentionPage: 1,
        attentionHasMore: false,
        attentionLoadingMore: false,
        attentionLimit: 9,
        attentionRows: [],
        attentionSortKey: 'updatedAt',
        attentionSortDir: 'desc',
        edit: {
            id: null,
            meta: null,
            settings: null,
            options: {},
            tab: 'application',
            saving: false,
        },
    };

    const els = {};

    function init() {
        if (initialized) return;
        if (!window.Perfectlum) {
            window.setTimeout(init, 50);
            return;
        }

        initialized = true;

        state.config = readJsonScript('workstation-filters-data', {
            canChooseFacility: false,
            facilities: [],
            workgroupsByFacility: {},
            selectedFacilityId: '',
            selectedWorkgroupId: '',
        });

        state.selectedFacilityId = state.config.selectedFacilityId || '';
        state.selectedWorkgroupId = state.config.selectedWorkgroupId || '';

        bindElements();
        const restorePosition = Perfectlum.bindListContext?.('workstation', state, els);
        portalWorkstationLayersToBody();
        bindEvents();
        window.addEventListener('resize', () => window.requestAnimationFrame(positionWorkstationStatusIndicator));
        renderFilters();
        updateWorkstationSortIndicators();
        updateAttentionSortIndicators();
        updateSearchClearButton();
        updateExportUrls();
        loadWorkstations().then(restorePosition);
        refreshSyncNotice();
        window.workstationsPage = {
            toggleActionMenu,
            openEditModal,
            openDeleteModal,
            openQuickEdit: openQuickEditAction,
            openQuickDelete: openQuickDeleteAction,
        };
        window.lucide?.createIcons();
    }

    function refreshSyncNotice() { window.PreferenceConflictReview?.mountIndex(document.getElementById('workstation-sync-notice'), openEditModal); }

    function bindElements() {
        els.locationTrigger = document.getElementById('workstation-location-trigger');
        els.locationLabel = document.getElementById('workstation-location-label');
        els.locationPanel = document.getElementById('workstation-location-panel');
        els.locationBreadcrumb = document.getElementById('workstation-location-breadcrumb');
        els.locationSearch = document.getElementById('workstation-location-search');
        els.locationHint = document.getElementById('workstation-location-hint');
        els.locationOptions = document.getElementById('workstation-location-options');
        els.locationApply = document.getElementById('workstation-location-apply');
        els.statusButtons = [
            document.getElementById('workstation-status-all'),
            document.getElementById('workstation-status-ok'),
            document.getElementById('workstation-status-failed'),
            document.getElementById('workstation-status-past-issue'),
            document.getElementById('workstation-status-offline'),
        ].filter(Boolean);
        els.statusGroup = document.querySelector('.workstation-status-group');
        els.statusIndicator = document.getElementById('workstation-status-indicator');

        els.resetFilters = document.getElementById('reset-workstation-filters');
        els.tableSearch = document.getElementById('workstation-table-search');
        els.tableSearchClear = document.getElementById('workstation-table-search-clear');
        els.tableMeta = document.getElementById('workstation-table-meta');
        els.tableBody = document.getElementById('workstations-table-body');
        els.tableSummary = document.getElementById('workstation-table-summary');
        els.pagePrev = document.getElementById('workstation-page-prev');
        els.pageNext = document.getElementById('workstation-page-next');
        els.pageLabel = document.getElementById('workstation-page-label');
        els.sortButtons = Array.from(document.querySelectorAll('[data-workstation-sort]'));

        els.actionOverlay = document.getElementById('workstation-action-overlay');
        els.actionMenu = document.getElementById('workstation-action-menu');
        els.actionEdit = document.getElementById('workstation-action-edit');
        els.actionDelete = document.getElementById('workstation-action-delete');

        els.deleteModal = document.getElementById('workstation-delete-modal');
        els.deleteName = document.getElementById('workstation-delete-name');
        els.deleteCancel = document.getElementById('workstation-delete-cancel');
        els.deleteConfirm = document.getElementById('workstation-delete-confirm');

        els.attentionModal = document.getElementById('workstation-attention-modal');
        els.attentionClose = document.getElementById('workstation-attention-close');
        els.attentionEyebrow = document.getElementById('workstation-attention-eyebrow');
        els.attentionTitle = document.getElementById('workstation-attention-title');
        els.attentionSubtitle = document.getElementById('workstation-attention-subtitle');
        els.attentionLoading = document.getElementById('workstation-attention-loading');
        els.attentionError = document.getElementById('workstation-attention-error');
        els.attentionEmpty = document.getElementById('workstation-attention-empty');
        els.attentionListWrap = document.getElementById('workstation-attention-list-wrap');
        els.attentionList = document.getElementById('workstation-attention-list');
        els.attentionMore = document.getElementById('workstation-attention-more');
        els.attentionDetailLabel = document.getElementById('workstation-attention-detail-label');
        els.attentionSortButtons = Array.from(document.querySelectorAll('[data-attention-sort]'));
    }

    function portalWorkstationLayersToBody() {
        const nodes = [
            els.actionOverlay,
            els.deleteModal,
            els.attentionModal,
        ].filter(Boolean);

        nodes.forEach((node) => {
            if (node.parentElement !== document.body) {
                document.body.appendChild(node);
            }
        });
    }

    function bindEvents() {
        window.addEventListener('entity-profile-saved', event => {
            if (event.detail?.type === 'workstation') { loadWorkstations(); refreshSyncNotice(); }
        });
        els.locationTrigger?.addEventListener('click', () => els.locationPanel.classList.contains('hidden') ? openLocationPicker() : closeLocationPicker());
        els.locationSearch?.addEventListener('input', (event) => {
            state.locationSearch = event.target.value || '';
            renderLocationOptions();
        });
        els.locationApply?.addEventListener('click', applyLocation);
        els.locationBreadcrumb?.addEventListener('click', (event) => {
            if (!event.target.closest('[data-location-back]') || !state.config.canChooseFacility) return;
            event.stopPropagation();
            state.locationLevel = 'facility';
            state.locationSearch = '';
            els.locationSearch.value = '';
            renderLocationOptions();
        });
        els.locationOptions?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-location-action]');
            if (!button) return;
            event.stopPropagation();
            const id = button.dataset.id || '';
            if (state.locationLevel === 'facility') {
                state.locationStage = { facility: id, workgroup: '' };
                if (button.dataset.locationAction === 'browse' && id) {
                    state.locationLevel = 'workgroup';
                    state.locationSearch = '';
                    els.locationSearch.value = '';
                    els.locationSearch.focus();
                }
            } else {
                state.locationStage.workgroup = id;
            }
            renderLocationOptions();
        });
        els.statusButtons.forEach((button) => {
            button.addEventListener('click', () => {
                state.selectedStatus = button.dataset.status || '';
                state.workstationPage = 1;
                renderStatusFilter();
                updateExportUrls();
                loadWorkstations();
            });
        });
        els.resetFilters?.addEventListener('click', resetFilters);

        els.tableSearch?.addEventListener('input', (event) => {
            const value = String(event.target.value || '').trim();
            updateSearchClearButton();
            if (state.workstationSearchTimer) {
                window.clearTimeout(state.workstationSearchTimer);
            }
            state.workstationSearchTimer = window.setTimeout(() => {
                state.workstationSearch = value;
                state.workstationPage = 1;
                updateExportUrls();
                loadWorkstations();
            }, 260);
        });

        els.tableSearchClear?.addEventListener('click', () => {
            if (!els.tableSearch) return;

            if (state.workstationSearchTimer) {
                window.clearTimeout(state.workstationSearchTimer);
                state.workstationSearchTimer = null;
            }

            const hadSearch = els.tableSearch.value.length > 0 || state.workstationSearch.length > 0;
            els.tableSearch.value = '';
            state.workstationSearch = '';
            state.workstationPage = 1;
            updateSearchClearButton();
            els.tableSearch.focus();

            if (hadSearch) {
                updateExportUrls();
                loadWorkstations();
            }
        });

        els.sortButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const key = button.dataset.workstationSort;
                if (!key) return;
                if (state.workstationSortKey === key) {
                    state.workstationSortDir = state.workstationSortDir === 'asc' ? 'desc' : 'asc';
                } else {
                    state.workstationSortKey = key;
                    state.workstationSortDir = key === 'lastConnected' ? 'desc' : 'asc';
                }
                updateWorkstationSortIndicators();
                state.workstationPage = 1;
                updateExportUrls();
                loadWorkstations();
            });
        });

        els.pagePrev?.addEventListener('click', () => {
            if (state.workstationPage <= 1 || state.workstationLoading) return;
            state.workstationPage -= 1;
            loadWorkstations();
        });

        els.pageNext?.addEventListener('click', () => {
            const totalPages = Math.max(1, Math.ceil(state.workstationTotal / state.workstationLimit));
            if (state.workstationPage >= totalPages || state.workstationLoading) return;
            state.workstationPage += 1;
            loadWorkstations();
        });

        els.tableBody?.addEventListener('click', (event) => {
            const attentionButton = event.target.closest('[data-action="attention"]');
            if (attentionButton) {
                const id = Number(attentionButton.dataset.workstationId || 0);
                const name = decodeURIComponent(attentionButton.dataset.workstationName || '');
                const failedCount = Number(attentionButton.dataset.failedCount || 0);
                const mode = String(attentionButton.dataset.attentionMode || 'failed');
                openAttentionModal(id, name, failedCount, mode);
                return;
            }

            const openButton = event.target.closest('[data-action="open-hierarchy"]');
            if (openButton) {
                const type = String(openButton.dataset.hierarchyType || '');
                const id = Number(openButton.dataset.hierarchyId || 0);
                if (type && id) {
                    window.dispatchEvent(new CustomEvent('open-hierarchy', { detail: { type, id } }));
                }
                return;
            }

            const actionButton = event.target.closest('[data-action="menu"]');
            if (actionButton) {
                toggleActionMenu(event, Number(actionButton.dataset.workstationId || 0), decodeURIComponent(actionButton.dataset.workstationName || ''), actionButton);
                return;
            }

            if (event.target.closest('[data-row-actions]')) {
                return;
            }

            const row = event.target.closest('tr[data-action="open-workstation-row"]');
            if (!row) {
                return;
            }

            if (event.target.closest('button, a, input, select, textarea, [role="button"]')) {
                return;
            }

            const id = Number(row.dataset.workstationId || 0);
            if (id > 0) {
                window.Perfectlum.navigateDesktop(workstationUrl(id));
            }
        });

        document.addEventListener('click', (event) => {
            if (!els.locationPanel?.contains(event.target) && !els.locationTrigger?.contains(event.target)) closeLocationPicker();
            const clickedToggle = event.target.closest('[data-action="menu"]');
            if (!clickedToggle && els.actionMenu && !els.actionMenu.contains(event.target)) {
                closeActionMenu();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !els.locationPanel.classList.contains('hidden')) {
                closeLocationPicker();
                els.locationTrigger.focus();
            }
        });

        els.actionOverlay?.addEventListener('click', closeActionMenu);
        els.actionEdit?.addEventListener('click', openQuickEditAction);
        els.actionDelete?.addEventListener('click', openQuickDeleteAction);

        els.deleteCancel?.addEventListener('click', closeDeleteModal);
        els.deleteConfirm?.addEventListener('click', confirmDelete);
        els.deleteModal?.addEventListener('click', (event) => {
            if (event.target === els.deleteModal) {
                closeDeleteModal();
            }
        });

        els.attentionClose?.addEventListener('click', closeAttentionModal);
        els.attentionModal?.addEventListener('click', (event) => {
            if (event.target === els.attentionModal) closeAttentionModal();
        });
        els.attentionListWrap?.addEventListener('scroll', maybeLoadMoreAttentionRows);
        els.attentionSortButtons?.forEach((button) => {
            button.addEventListener('click', () => {
                const key = button.dataset.attentionSort;
                if (!key) return;
                if (state.attentionSortKey === key) {
                    state.attentionSortDir = state.attentionSortDir === 'asc' ? 'desc' : 'asc';
                } else {
                    state.attentionSortKey = key;
                    state.attentionSortDir = key === 'updatedAt' ? 'desc' : 'asc';
                }
                updateAttentionSortIndicators();
                renderAttentionRows(state.attentionRows);
            });
        });
    }

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function updateSearchClearButton() {
        if (!els.tableSearchClear || !els.tableSearch) return;

        if (String(els.tableSearch.value || '').length > 0) {
            els.tableSearchClear.removeAttribute('hidden');
        } else {
            els.tableSearchClear.setAttribute('hidden', 'hidden');
        }
    }

    function getFacilityOptions() {
        return Array.isArray(state.config.facilities) ? state.config.facilities : [];
    }

    function findOptionLabel(options, value, fallback) {
        const match = options.find((item) => String(item.id) === String(value));
        return match?.name || fallback;
    }

    function renderFilters() {
        const facilities = getFacilityOptions();
        const workgroups = state.config.workgroupsByFacility?.[String(state.selectedFacilityId)] || [];
        els.locationLabel.textContent = state.selectedWorkgroupId
            ? findOptionLabel(workgroups, state.selectedWorkgroupId, text.selectWorkgroup)
            : state.selectedFacilityId
                ? state.config.canChooseFacility ? findOptionLabel(facilities, state.selectedFacilityId, text.selectFacility) : @json(__('All workgroups'))
                : @json(__('All locations'));
        els.locationTrigger.title = state.selectedWorkgroupId
            ? `${findOptionLabel(facilities, state.selectedFacilityId, text.selectFacility)} / ${els.locationLabel.textContent}`
            : els.locationLabel.textContent;
        renderStatusFilter();
    }

    function renderStatusFilter() {
        document.getElementById('ws-offline-filter')?.classList.toggle('hidden', state.selectedStatus !== 'offline');
        els.statusButtons.forEach((button) => {
            const status = button.dataset.status || '';
            const active = status === (state.selectedStatus || '');
            button.className = 'workstation-status-pill';
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            if (active) {
                if (status === 'ok') {
                    button.classList.add('is-active-ok');
                } else if (status === 'failed') {
                    button.classList.add('is-active-failed');
                } else if (status === 'past_issue') {
                    button.classList.add('is-active-past-issue');
                } else {
                    button.classList.add('is-active-all');
                }
                return;
            }
        });

        window.lucide?.createIcons();
        window.requestAnimationFrame(() => {
            positionWorkstationStatusIndicator();
            els.statusGroup?.classList.add('is-ready');
        });
    }

    function positionWorkstationStatusIndicator() {
        const active = els.statusButtons.find((button) => button.getAttribute('aria-pressed') === 'true');
        if (!active || !els.statusIndicator) return;
        els.statusIndicator.style.width = `${active.offsetWidth}px`;
        els.statusIndicator.style.transform = `translate3d(${active.offsetLeft}px, 0, 0)`;
    }

    function renderLocationOptions() {
        const facilityId = state.locationStage.facility;
        const facilities = getFacilityOptions();
        const workgroups = state.config.workgroupsByFacility?.[String(facilityId)] || [];
        const query = state.locationSearch.trim().toLocaleLowerCase();
        const facilityLevel = state.locationLevel === 'facility';
        const allLabel = @json(__('All locations'));
        const rows = (facilityLevel
            ? [...(state.config.canChooseFacility ? [{ id: '', name: allLabel }] : []), ...facilities]
            : [{ id: '', name: text.allWorkgroups }, ...workgroups])
            .filter((item) => item.name.toLocaleLowerCase().includes(query));
        const facilityName = findOptionLabel(facilities, facilityId, text.selectFacility);
        els.locationBreadcrumb.innerHTML = state.config.canChooseFacility
            ? `<button type="button" data-location-back="facility">${Perfectlum.escapeHtml(text.allFacilities)}</button>${facilityLevel ? '' : `<span>›</span><span>${Perfectlum.escapeHtml(facilityName)}</span>`}`
            : `<span>${Perfectlum.escapeHtml(facilityName)}</span>`;
        els.locationOptions.innerHTML = rows.length ? rows.map((item) => {
            const selected = String(item.id) === String(facilityLevel ? state.locationStage.facility : state.locationStage.workgroup);
            return `<div class="workstation-location-row ${selected ? 'is-selected' : ''}">
                <button type="button" data-location-action="select" data-id="${Perfectlum.escapeHtml(item.id)}" title="${Perfectlum.escapeHtml(item.name)}">${Perfectlum.escapeHtml(item.name)}</button>
                ${facilityLevel && item.id ? `<button type="button" class="workstation-location-next" data-location-action="browse" data-id="${Perfectlum.escapeHtml(item.id)}" aria-label="${Perfectlum.escapeHtml(@json(__('Browse workgroups in')))} ${Perfectlum.escapeHtml(item.name)}">›</button>` : ''}
            </div>`;
        }).join('') : `<div class="workstation-location-empty">${Perfectlum.escapeHtml(text.noOptionsFound)}</div>`;
        els.locationHint.textContent = `${rows.length} ${rows.length === 1 ? text.option : text.options}`;
        els.locationApply.textContent = state.locationStage.workgroup
            ? @json(__('Use this workgroup'))
            : facilityId ? @json(__('Use this facility')) : @json(__('Use all locations'));
    }

    function openLocationPicker() {
        state.locationStage = { facility: state.selectedFacilityId, workgroup: state.selectedWorkgroupId };
        state.locationLevel = state.selectedFacilityId ? 'workgroup' : 'facility';
        state.locationSearch = '';
        els.locationSearch.value = '';
        els.locationPanel.classList.remove('hidden');
        els.locationTrigger.setAttribute('aria-expanded', 'true');
        renderLocationOptions();
        els.locationSearch.focus();
    }

    function closeLocationPicker() {
        els.locationPanel.classList.add('hidden');
        els.locationTrigger.setAttribute('aria-expanded', 'false');
    }

    function applyLocation() {
        state.selectedFacilityId = state.locationStage.facility;
        state.selectedWorkgroupId = state.locationStage.workgroup;
        state.workstationPage = 1;
        closeLocationPicker();
        renderFilters();
        updateExportUrls();
        loadWorkstations();
    }

    function resetFilters() {
        state.selectedFacilityId = state.config.canChooseFacility ? '' : (getFacilityOptions()[0] ? String(getFacilityOptions()[0].id) : '');
        state.selectedWorkgroupId = '';
        state.selectedStatus = state.defaultStatus || '';
        state.locationSearch = '';
        state.workstationSearch = '';
        state.workstationPage = 1;
        if (els.locationSearch) els.locationSearch.value = '';
        if (els.tableSearch) els.tableSearch.value = '';
        if (state.workstationSearchTimer) {
            window.clearTimeout(state.workstationSearchTimer);
            state.workstationSearchTimer = null;
        }
        updateSearchClearButton();
        closeLocationPicker();
        renderFilters();
        updateExportUrls();
        loadWorkstations();
    }

    function buildWorkstationsUrl(extra = {}) {
        return Perfectlum.buildServerUrl('/api/workstations', {
            facility_id: state.selectedFacilityId || '',
            workgroup_id: state.selectedWorkgroupId || '',
            type: state.selectedStatus || '',
            search: state.workstationSearch || '',
            page: state.workstationPage,
            limit: state.workstationLimit,
            sort: state.workstationSortKey || 'name',
            order: state.workstationSortDir || 'asc',
            ...extra,
        });
    }

    function buildWorkstationsExportUrl(exportType) {
        return Perfectlum.buildServerUrl('/reports/workstations', {
            export_type: exportType,
            facility_id: state.selectedFacilityId || '',
            workgroup_id: state.selectedWorkgroupId || '',
            type: state.selectedStatus || '',
            search: state.workstationSearch || '',
            sort: state.workstationSortKey || 'name',
            order: state.workstationSortDir || 'asc',
        });
    }

    function updateExportUrls() {
        const exportDropdown = document.getElementById('workstation-export-dropdown');
        const exportExcel = exportDropdown?.querySelector('[data-export-kind="excel"]');
        const exportPdf = exportDropdown?.querySelector('[data-export-kind="pdf"]');

        if (exportExcel) {
            exportExcel.href = buildWorkstationsExportUrl('excel');
        }

        if (exportPdf) {
            exportPdf.href = buildWorkstationsExportUrl('pdf');
        }
    }

    function workstationMatchesSelectedStatus(item) {
        if (!state.selectedStatus) {
            return true;
        }

        const displaysCount = Number(item.displaysCount || 0);
        const okDisplaysCount = Number(item.okDisplaysCount || 0);
        const failedDisplaysCount = Number(item.failedDisplaysCount || 0);

        if (state.selectedStatus === 'failed') {
            return failedDisplaysCount > 0;
        }

        if (state.selectedStatus === 'ok') {
            return displaysCount > 0 && failedDisplaysCount === 0 && okDisplaysCount === displaysCount;
        }

        if (state.selectedStatus === 'offline') return item.connection?.state === 'offline';

        if (state.selectedStatus === 'past_issue') {
            return failedDisplaysCount === 0 && Number(item.pastIssueCount || 0) > 0;
        }

        return true;
    }

    function updateWorkstationSortIndicators() {
        document.querySelectorAll('[data-workstation-sort]').forEach((button) => {
            const key = button.getAttribute('data-workstation-sort');
            button.classList.toggle('is-active', key === state.workstationSortKey);
        });
        document.querySelectorAll('[data-workstation-sort-indicator]').forEach((node) => {
            const key = node.getAttribute('data-workstation-sort-indicator');
            if (key === state.workstationSortKey) {
                node.textContent = state.workstationSortDir === 'asc' ? '↑' : '↓';
            } else {
                node.textContent = '↕';
            }
        });
    }

    function renderWorkstationPager() {
        const totalPages = Math.max(1, Math.ceil(state.workstationTotal / state.workstationLimit));
        const current = Math.min(state.workstationPage, totalPages);
        if (els.pageLabel) {
            els.pageLabel.textContent = `${text.page || 'Page'} ${current} / ${totalPages}`;
        }
        if (els.pagePrev) els.pagePrev.disabled = state.workstationLoading || current <= 1;
        if (els.pageNext) els.pageNext.disabled = state.workstationLoading || current >= totalPages;

        const from = state.workstationTotal === 0 ? 0 : ((current - 1) * state.workstationLimit) + 1;
        const to = Math.min(state.workstationTotal, current * state.workstationLimit);
        if (els.tableSummary) {
            els.tableSummary.textContent = `${text.showing || 'Showing'} ${from}-${to} ${text.of || 'of'} ${state.workstationTotal} ${text.results || 'results'}`;
        }
        if (els.tableMeta) {
            els.tableMeta.textContent = state.workstationLoading
                ? `${text.loading || 'Loading...'}`
                : `${state.workstationTotal} ${text.results || 'results'}`;
            els.tableMeta.classList.toggle('is-loading', state.workstationLoading);
            els.tableMeta.setAttribute('aria-busy', state.workstationLoading ? 'true' : 'false');
        }
    }

    function rowStatusDotClass(item) {
        if (item.connection?.state === 'offline') return 'bg-amber-500';
        if (item.connection?.state === 'online') return 'bg-emerald-500';
        return 'bg-slate-300 shadow-[0_0_0_4px_rgba(148,163,184,0.14)]';
    }

    function renderWorkstationRows() {
        if (!els.tableBody) return;
        if (state.workstationLoading) {
            els.tableBody.innerHTML = `<tr><td colspan="7" class="workstation-empty"><div data-pl-skeleton="table" role="status" aria-label="${Perfectlum.escapeHtml(text.loading || 'Loading...')}">${Perfectlum.escapeHtml(text.loading || 'Loading...')}</div></td></tr>`;
            return;
        }

        const rows = state.workstationRows;
        if (!rows.length) {
            els.tableBody.innerHTML = `<tr><td colspan="7" class="workstation-empty">${Perfectlum.escapeHtml(text.noMatchingRecordsFound || 'No matching records found')}</td></tr>`;
            return;
        }

        els.tableBody.innerHTML = rows.map((item) => {
            const failedCount = Number(item.currentIssueCount || item.attentionCount || 0);
            const pastIssueCount = Number(item.pastIssueCount || 0);
            const name = String(item.name || '-');
            const encodedName = encodeURIComponent(name);
            const issueLinks = [
                failedCount > 0 ? `<button type="button" data-action="attention" data-attention-mode="failed" data-workstation-id="${Number(item.id || 0)}" data-workstation-name="${encodedName}" data-failed-count="${failedCount}" class="inline-flex items-center text-[11px] font-semibold text-rose-600 underline decoration-rose-300 decoration-dashed underline-offset-2 transition hover:text-rose-700">${Perfectlum.escapeHtml(String(failedCount))} ${Perfectlum.escapeHtml(failedCount === 1 ? (text.displayNotOk || 'display not ok') : (text.displaysNotOk || 'displays not ok'))}</button>` : '',
                pastIssueCount > 0 ? `<button type="button" data-action="attention" data-attention-mode="past_issue" data-workstation-id="${Number(item.id || 0)}" data-workstation-name="${encodedName}" data-failed-count="${pastIssueCount}" class="inline-flex items-center text-[11px] font-semibold text-amber-600 underline decoration-amber-300 decoration-dashed underline-offset-2 transition hover:text-amber-700">${Perfectlum.escapeHtml(String(pastIssueCount))} ${Perfectlum.escapeHtml(text.pastIssues || 'past issues')}</button>` : '',
            ].filter(Boolean).join('');
            const wgName = String(item.wgName || '-');
            const facName = String(item.facName || '-');
            const wgTooltip = wgName.trim() && wgName !== '-'
                ? `<span class="workstation-tooltip-bubble" role="tooltip">${Perfectlum.escapeHtml(wgName)}</span>`
                : '';
            const facTooltip = facName.trim() && facName !== '-'
                ? `<span class="workstation-tooltip-bubble" role="tooltip">${Perfectlum.escapeHtml(facName)}</span>`
                : '';
            // The API already formats contact time in the account's timezone.
            const status = item.connection?.state || 'unknown';
            const statusColour = status === 'online' ? 'text-emerald-700' : status === 'offline' ? 'text-amber-700' : 'text-slate-500';
            return `
                <tr class="workstation-row-clickable" data-action="open-workstation-row" data-workstation-id="${Number(item.id || 0)}">
                    <td>
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-2.5 w-2.5 shrink-0 rounded-full ${rowStatusDotClass(item)}"></span>
                            <div class="min-w-0">
                                <a href="${workstationUrl(item.id)}" class="cursor-pointer font-semibold text-sky-600 transition hover:text-sky-700 hover:underline">${Perfectlum.escapeHtml(name)}</a>
                                ${issueLinks ? `<div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">${issueLinks}</div>` : ``}
                            </div>
                        </div>
                    </td>
                    <td>${!item.wgId || wgName === '-' ? '-' : `<span class="workstation-scope-cell"><span class="workstation-scope-badge">WG</span><span class="workstation-tooltip-cell min-w-0" tabindex="0" aria-label="${Perfectlum.escapeHtml(wgName)}"><button type="button" data-action="open-hierarchy" data-hierarchy-type="workgroup" data-hierarchy-id="${Number(item.wgId || 0)}" class="workstation-scope-link cursor-pointer text-slate-600 transition hover:text-sky-600 hover:underline">${Perfectlum.escapeHtml(wgName)}</button>${wgTooltip}</span></span>`}</td>
                    <td>${!item.facId || facName === '-' ? '-' : `<span class="workstation-scope-cell"><span class="workstation-scope-badge">F</span><span class="workstation-tooltip-cell min-w-0" tabindex="0" aria-label="${Perfectlum.escapeHtml(facName)}"><button type="button" data-action="open-hierarchy" data-hierarchy-type="facility" data-hierarchy-id="${Number(item.facId || 0)}" class="workstation-scope-link cursor-pointer text-slate-600 transition hover:text-sky-600 hover:underline">${Perfectlum.escapeHtml(facName)}</button>${facTooltip}</span></span>`}</td>
                    <td>${Perfectlum.escapeHtml(String(item.sleepTime || '-'))}</td>
                    <td>
                        <span class="font-semibold text-slate-700">${Perfectlum.escapeHtml(String(item.displaysCount ?? 0))}</span>
                        ${flags.canPreviewDisplays && Number(item.displaysCount) > 0
                            ? `<div class="mt-1"><a class="text-xs font-medium text-sky-700 underline underline-offset-2 hover:text-sky-900" href="${workstationUrl(item.id)}?preview=displays">${Perfectlum.escapeHtml(text.previewDisplays)}</a></div>`
                            : ''}
                    </td>
                    <td><div class="leading-tight">${Perfectlum.escapeHtml(item.lastConnected || '—')}<div class="mt-1 text-xs font-semibold ${statusColour}" title="${Perfectlum.escapeHtml(item.connection?.explanation || '')}">${Perfectlum.escapeHtml(item.connection?.label || 'Unknown')}</div></div></td>
                    <td data-row-actions class="text-center">${canManageWorkstations
                        ? `<button type="button" data-action="menu" data-workstation-id="${Number(item.id || 0)}" data-workstation-name="${encodedName}" aria-label="${Perfectlum.escapeHtml(text.actions || 'Actions')}" class="workstation-row-action mx-auto transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg></button>`
                        : `<a href="${workstationUrl(item.id)}" class="mx-auto inline-flex h-9 items-center justify-center rounded-full border border-slate-200 px-3 text-xs font-semibold text-sky-700 transition hover:border-sky-200 hover:bg-sky-50">${Perfectlum.escapeHtml(text.view || 'View')}</a>`}</td>
                </tr>
            `;
        }).join('');
    }

    window.RemoteRefresh?.register('table-workstation', {root: () => els.tableBody, clock: true, blocked: () => Boolean(state.actionTarget), refresh: () => loadWorkstations({silent:true})});

    let workstationLoadGeneration = 0;
    async function loadWorkstations(options = {}) {
        const silent = Boolean(options.silent);
        if (silent && state.workstationLoading) return false;
        const generation = ++workstationLoadGeneration;
        if (!silent) closeActionMenu();
        if (!silent) {
        state.workstationLoading = true;
        renderWorkstationPager();
        renderWorkstationRows();
        }
        let hasError = false;
        try {
            const tableWorkspaceUrl = buildWorkstationsUrl();
            const payload = await Perfectlum.request(tableWorkspaceUrl);
            if (generation !== workstationLoadGeneration || tableWorkspaceUrl !== buildWorkstationsUrl()) return false;
            window.TableWorkspace?.record('workstations', tableWorkspaceUrl, payload);
            const incoming = Array.isArray(payload?.data) ? payload.data : [];
            state.workstationRows = incoming.filter(workstationMatchesSelectedStatus);
            state.workstationTotal = Number(payload?.total || 0);
            if (!Number.isFinite(state.workstationTotal) || state.workstationTotal < state.workstationRows.length) {
                state.workstationTotal = state.workstationRows.length;
            }

            const totalPages = Math.max(1, Math.ceil(state.workstationTotal / state.workstationLimit));
            if (state.workstationPage > totalPages) {
                state.workstationPage = totalPages;
                return loadWorkstations();
            }
        } catch (error) {
            if (generation !== workstationLoadGeneration) return false;
            if (silent) { hasError = true; throw error; }
            hasError = true;
            state.workstationRows = [];
            state.workstationTotal = 0;
            if (els.tableBody) {
                els.tableBody.innerHTML = `<tr><td colspan="7" class="workstation-empty text-rose-600">${Perfectlum.escapeHtml(error.message || text.unableToLoadData)}</td></tr>`;
            }
        } finally {
            if (generation === workstationLoadGeneration) {
            state.workstationLoading = false;
            if (!hasError) {
                renderWorkstationRows();
            }
            renderWorkstationPager();
            window.lucide?.createIcons();
            }
        }
    }

    let actionMenuUntether = null;
    let actionMenuButton = null;

    function toggleActionMenu(event, id, name, triggerEl) {
        if (!canManageWorkstations) return;
        event.preventDefault();
        event.stopPropagation();

        const anchor = triggerEl instanceof Element ? triggerEl : (event.currentTarget instanceof Element ? event.currentTarget : event.target.closest('[data-action="menu"]'));
        if (!anchor) return;
        const nextOpen = !(state.actionTarget && state.actionTarget.id === id && !els.actionMenu.classList.contains('hidden'));
        state.actionTarget = nextOpen ? { id, name } : null;

        if (!nextOpen) {
            closeActionMenu();
            return;
        }

        els.actionOverlay.classList.remove('hidden');
        els.actionMenu.classList.remove('hidden');
        actionMenuUntether?.();
        Perfectlum.setActionMenuButtonActive(actionMenuButton, false);
        actionMenuButton = anchor;
        Perfectlum.setActionMenuButtonActive(actionMenuButton, true);
        actionMenuUntether = Perfectlum.tetherFixedPopover(anchor, els.actionMenu, { placement: 'left-start', onAnchorHidden: closeActionMenu });
        window.lucide?.createIcons();
    }

    function closeActionMenu() {
        actionMenuUntether?.();
        actionMenuUntether = null;
        Perfectlum.setActionMenuButtonActive(actionMenuButton, false);
        actionMenuButton = null;
        els.actionOverlay.classList.add('hidden');
        els.actionMenu.classList.add('hidden');
    }

    function openQuickEditAction(event) {
        if (!canManageWorkstations) return;
        event?.preventDefault?.();
        event?.stopPropagation?.();
        if (!state.actionTarget?.id) return;
        openEditModal(state.actionTarget.id);
    }

    function openQuickDeleteAction(event) {
        if (!canManageWorkstations) return;
        event?.preventDefault?.();
        event?.stopPropagation?.();
        if (!state.actionTarget?.id) return;
        openDeleteModal(state.actionTarget.id, state.actionTarget.name);
    }

    function attentionLastSyncToEpoch(value) {
        if (!value || value === '-') return 0;
        const dt = Date.parse(String(value).replace(/(\d{2}) (\w{3}) (\d{4}) (\d{2}):(\d{2})/, '$1 $2 $3 $4:$5 UTC'));
        return Number.isNaN(dt) ? 0 : dt;
    }

    function compareAttentionRows(a, b) {
        const key = state.attentionSortKey;
        const dir = state.attentionSortDir === 'desc' ? -1 : 1;
        if (key === 'updatedAt') {
            return (attentionLastSyncToEpoch(a.updatedAt) - attentionLastSyncToEpoch(b.updatedAt)) * dir;
        }
        const av = String(a[key] ?? '').toLowerCase();
        const bv = String(b[key] ?? '').toLowerCase();
        if (av === bv) return 0;
        return av > bv ? dir : -dir;
    }

    function updateAttentionSortIndicators() {
        document.querySelectorAll('[data-attention-sort-indicator]').forEach((node) => {
            const key = node.getAttribute('data-attention-sort-indicator');
            if (key === state.attentionSortKey) {
                node.textContent = state.attentionSortDir === 'asc' ? '↑' : '↓';
            } else {
                node.textContent = '↕';
            }
        });
    }

    function openPastIssueReport(historyId) {
        if (!historyId) return;
        window.PerfectlumModalNavigation?.open({type:'history',id:Number(historyId)});
    }

    function renderPastIssueDetailRows(details) {
        const normalized = Array.isArray(details) ? details.filter(Boolean) : [];
        if (!normalized.length) {
            return '<div class="py-1.5 text-[11px] text-slate-400">-</div>';
        }

        return normalized.map((detail) => `
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-1.5 last:border-b-0">
                <span class="text-[11px] font-semibold leading-4 text-slate-700">${Perfectlum.escapeHtml(String(detail))}</span>
                <span class="inline-flex min-w-[62px] shrink-0 items-center justify-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[10px] font-bold text-rose-600">Not OK</span>
            </div>
        `).join('');
    }

    function renderPastIssueRows(rows) {
        if (!els.attentionList) return;
        const sortedRows = [...rows].sort(compareAttentionRows);
        els.attentionList.innerHTML = sortedRows.map((item) => {
            const issues = Array.isArray(item?.attentionItems) ? item.attentionItems.filter(Boolean) : [];
            const safeIssues = issues.length ? issues : [{ title: item?.attentionText || '-', details: [], historyId: null }];
            const displayRowSpan = safeIssues.reduce((total, issue) => total + Math.max(1, (Array.isArray(issue?.details) ? issue.details.filter(Boolean).length : 0)), 0);
            let displayRendered = false;

            return safeIssues.map((issue) => {
                const details = Array.isArray(issue?.details) ? issue.details.filter(Boolean) : [];
                const rowSpan = Math.max(1, details.length);
                const displayId = Number(item.id || 0);
                const historyId = Number(issue?.historyId || 0);
                const issueTitle = Perfectlum.escapeHtml(issue?.title || '-');
                const issueDate = Perfectlum.escapeHtml(issue?.performedAt || '-');
                const displayCell = displayRendered ? '' : `
                    <td rowspan="${displayRowSpan}" class="border-b border-r border-slate-200 bg-slate-50/40 px-3 py-2.5 align-middle">
                        <div class="space-y-0.5">
                            <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-hierarchy',{detail:{type:'display',id:${displayId}}}))" class="text-left text-[12px] font-semibold leading-4 text-slate-900 underline-offset-2 transition hover:text-sky-700 hover:underline">${Perfectlum.escapeHtml(item.displayName || '-')}</button>
                            <div class="text-[11px] font-medium leading-4 text-slate-600">Last Sync: ${Perfectlum.escapeHtml(item.updatedAt || '-')}</div>
                        </div>
                    </td>
                `;
                const issueCell = `
                    <td rowspan="${rowSpan}" class="border-b border-r border-slate-200 px-3 py-2.5 align-middle">
                        <div class="space-y-0.5">
                            ${historyId ? `<a href="/history-reports?modal_type=history&modal_id=${historyId}" class="inline-block text-left text-[12px] font-semibold leading-5 text-slate-900 underline-offset-2 transition hover:text-sky-700 hover:underline">${issueTitle}</a>` : `<div class="text-[12px] font-semibold leading-5 text-slate-900">${issueTitle}</div>`}
                            <div class="text-[11px] font-medium leading-4 text-slate-500">${issueDate}</div>
                        </div>
                    </td>
                `;

                displayRendered = true;

                if (!details.length) {
                    return `
                        <tr class="align-top">
                            ${displayCell}
                            ${issueCell}
                            <td class="border-b border-r border-slate-200 px-3 py-2.5 align-middle"><div class="text-[11px] text-slate-400">-</div></td>
                        </tr>
                    `;
                }

                const firstRow = `
                    <tr class="align-top">
                        ${displayCell}
                        ${issueCell}
                        <td class="border-b border-r border-slate-200 px-3 py-0 align-middle">${renderPastIssueDetailRows([details[0]])}</td>
                    </tr>
                `;

                const extraRows = details.slice(1).map((detail) => `
                    <tr class="align-top">
                        <td class="border-b border-r border-slate-200 px-3 py-0 align-middle">${renderPastIssueDetailRows([detail])}</td>
                    </tr>
                `).join('');

                return firstRow + extraRows;
            }).join('');
        }).join('');
    }

    

    function normalizeCurrentIssueEvidence(item) {
        const issues = Array.isArray(item?.attentionItems) ? item.attentionItems.filter(Boolean) : [];
        const rows = [];
        issues.forEach((issue) => {
            (Array.isArray(issue?.details) ? issue.details : []).forEach((detail) => {
                const label = String(detail || '').trim();
                if (label) rows.push({ label, value: '-', status: 'Not OK' });
            });
        });

        const readableErrors = Array.isArray(item?.errors)
            ? item.errors.map((entry) => typeof entry === 'string' ? entry : (entry?.text || entry?.error || entry?.message || entry?.name || '')).map((entry) => String(entry || '').trim()).filter((entry) => entry && !/^[0-9]+$/.test(entry))
            : [];

        if (!rows.length) {
            readableErrors.forEach((entry) => rows.push({ label: entry, value: '-', status: 'Not OK' }));
        }

        if (!rows.length) {
            const raw = String(item?.latestFailedCheckText || item?.attentionText || 'Display health status').trim();
            const parts = raw.includes(':') ? raw.split(':') : [];
            rows.push({
                label: parts.length > 1 ? parts.shift().trim() : raw,
                value: parts.length ? parts.join(':').trim() : '-',
                status: 'Not OK',
            });
        }

        return rows.slice(0, 8);
    }

    function renderCurrentIssueRows(rows, colSpan = 6) {
        const sortedRows = [...(rows || [])].sort(compareAttentionRows);
        const html = `
            <tr>
                <td colspan="${colSpan}" class="bg-slate-50/60 px-3 py-3">
                    <div class="flex flex-col gap-2" data-not-ok-list>
                        ${sortedRows.map((item, index) => {
                            const displayId = Number(item.id || item.displayId || 0);
                            const evidence = normalizeCurrentIssueEvidence(item);
                            const issues = Array.isArray(item?.attentionItems) ? item.attentionItems.filter(Boolean) : [];
                            const latestIssue = issues.find((issue) => Number(issue?.historyId || 0)) || issues[0] || null;
                            const reportId = Number(latestIssue?.historyId || 0);
                            const relatedTitle = String(item?.latestFailedHistoryName || latestIssue?.title || item?.attentionText || 'Latest failed result').trim();
                            const relatedDate = String(item?.latestFailedHistoryAt || latestIssue?.performedAt || item?.updatedAt || '').trim();
                            const serialMatch = String(item.displayName || '').match(/\(([^)]+)\)\s*$/);
                            const displayLabel = serialMatch ? String(item.displayName || '').replace(/\s*\([^)]+\)\s*$/, '') : String(item.displayName || '-');
                            const displaySerial = serialMatch ? serialMatch[1] : '';
                            const isOpen = index === 0;
                            return `
                                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:border-slate-300" data-not-ok-card>
                                    <button type="button" class="flex min-h-[42px] w-full items-center gap-2 px-3 py-2 text-left transition hover:bg-slate-50" onclick="const card=this.closest('[data-not-ok-card]'); const list=card.closest('[data-not-ok-list]')||card.parentElement; const wasOpen=!card.querySelector('[data-not-ok-body]').classList.contains('hidden'); list.querySelectorAll('[data-not-ok-card]').forEach((item)=>{item.querySelector('[data-not-ok-body]').classList.add('hidden'); item.querySelector('[data-not-ok-chevron]').classList.remove('rotate-180');}); if(!wasOpen){card.querySelector('[data-not-ok-body]').classList.remove('hidden'); card.querySelector('[data-not-ok-chevron]').classList.add('rotate-180');}">
                                        <svg data-not-ok-chevron class="h-4 w-4 shrink-0 text-slate-400 transition-transform ${isOpen ? 'rotate-180' : ''}" viewBox="0 0 16 16" fill="none"><path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        <div class="min-w-0 flex-1">
                                            <div class="truncate text-[12px] font-bold text-slate-900">
                                                ${Perfectlum.escapeHtml(displayLabel || '-')}
                                                ${displaySerial ? `<span class="font-medium text-slate-400">${Perfectlum.escapeHtml(displaySerial)}</span>` : ''}
                                            </div>
                                        </div>
                                        <span class="shrink-0 text-[10px] font-semibold text-slate-400">${Perfectlum.escapeHtml(item.updatedAt || '-')}</span>
                                        <span class="inline-flex shrink-0 items-center rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-rose-600">Not OK</span>
                                    </button>
                                    <div data-not-ok-body class="${isOpen ? '' : 'hidden'} border-t border-slate-200">
                                        <div class="space-y-2 px-3 py-2.5">
                                            <div class="grid gap-2 sm:grid-cols-3">
                                                <div><div class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">Facility</div><div class="mt-0.5 truncate text-[12px] font-semibold text-slate-700">${Perfectlum.escapeHtml(item.facName || '-')}</div></div>
                                                <div><div class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">Workgroup</div><div class="mt-0.5 truncate text-[12px] font-semibold text-slate-700">${Perfectlum.escapeHtml(item.wgName || '-')}</div></div>
                                                <div><div class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">Workstation</div><div class="mt-0.5 truncate text-[12px] font-semibold text-slate-700">${Perfectlum.escapeHtml(item.wsName || '-')}</div></div>
                                            </div>

                                            <div>
                                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                                    <div class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">Evidence - Reported reason</div>
                                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-500">${evidence.length} item${evidence.length === 1 ? '' : 's'}</span>
                                                </div>
                                                <div class="overflow-hidden rounded-lg border border-slate-200">
                                                    ${evidence.map((entry) => `
                                                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 last:border-b-0">
                                                            <span class="min-w-0 flex-1">${Perfectlum.escapeHtml(entry.label || '-')}</span>
                                                            <span class="shrink-0 text-[11px] font-bold text-slate-800">${Perfectlum.escapeHtml(entry.value || '-')}</span>
                                                            <span class="inline-flex shrink-0 rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.08em] text-rose-600">${Perfectlum.escapeHtml(entry.status || 'Not OK')}</span>
                                                        </div>
                                                    `).join('')}
                                                </div>
                                            </div>

                                            <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-2">
                                                <div class="min-w-0">
                                                    <div class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">Latest related result</div>
                                                    <div class="mt-0.5 truncate text-[12px] font-bold text-slate-900">${Perfectlum.escapeHtml(relatedTitle || '-')}</div>
                                                    ${relatedDate ? `<div class="mt-0.5 text-[11px] font-semibold text-slate-500">${Perfectlum.escapeHtml(relatedDate)}</div>` : ``}
                                                </div>
                                                <div class="flex shrink-0 items-center gap-2">
                                                    ${reportId ? `<button type="button" onclick="window.PerfectlumModalNavigation?.open({type:'history',id:Number('${reportId}')})" class="rounded-lg border border-sky-200 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-[0.08em] text-sky-700 transition hover:bg-sky-50">Open report</button>` : ''}
                                                    <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-hierarchy',{detail:{type:'display',id:${displayId}}}))" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[10px] font-bold uppercase tracking-[0.08em] text-slate-600 transition hover:bg-slate-50">Open display</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            `;
                        }).join('')}
                    </div>
                </td>
            </tr>
        `;
        els.attentionList.innerHTML = html;
    }

    function renderAttentionRows(rows) {
        if (state.attentionTarget?.mode === 'past_issue') {
            renderPastIssueRows(rows);
            return;
        }
        renderCurrentIssueRows(rows, 4);
        return;

        if (!els.attentionList) return;
        const sortedRows = [...rows].sort(compareAttentionRows);
        els.attentionList.innerHTML = sortedRows.map((item) => `
            <tr>
                <td class="px-4 py-3 text-[13px] font-semibold text-slate-700">${Perfectlum.escapeHtml(item.displayName || '-')}</td>
                <td class="px-4 py-3 text-[12px] text-slate-500">${Perfectlum.escapeHtml(item.updatedAt || '-')}</td>
                <td class="px-4 py-3 text-[12px] ${item.attentionMode === 'past_issue' ? 'text-amber-700' : 'text-rose-600'}">${Perfectlum.escapeHtml(item?.attentionText || 'No alert detail')}</td>
                <td class="px-4 py-3 text-right">
                    <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-hierarchy',{detail:{type:'display',id:${Number(item.id || 0)}}}))" class="inline-flex h-9 items-center rounded-xl border border-slate-200 px-3 text-xs font-semibold text-slate-600 transition hover:border-sky-400 hover:text-sky-700">${Perfectlum.escapeHtml(text.openDisplay || 'Open Display')}</button>
                </td>
            </tr>
        `).join('');
    }

    async function fetchAttentionRowsPage(page) {
        const payload = await Perfectlum.request(Perfectlum.buildServerUrl('/api/displays', {
            workstation_id: Number(state.attentionTarget.id),
            type: state.attentionTarget.mode === 'past_issue' ? 'past_issue' : 'failed',
            sort: 'updated_at',
            order: 'desc',
            page,
            limit: state.attentionLimit,
        }));
        return Array.isArray(payload?.data) ? payload.data : [];
    }

    function updateAttentionListWrapHeight() {
        if (!els.attentionListWrap) return;
        const maxFromViewport = Math.max(260, Math.min(window.innerHeight * 0.56, 560));
        els.attentionListWrap.style.height = `${maxFromViewport}px`;
    }

    async function maybeLoadMoreAttentionRows() {
        if (!state.attentionHasMore || state.attentionLoadingMore || !state.attentionTarget) return;
        const node = els.attentionListWrap;
        if (!node) return;
        const nearBottom = node.scrollTop + node.clientHeight >= node.scrollHeight - 24;
        if (!nearBottom) return;

        state.attentionLoadingMore = true;
        els.attentionMore.textContent = text.loadingMore;
        els.attentionMore.classList.remove('hidden');
        try {
            const nextPage = state.attentionPage + 1;
            const rows = await fetchAttentionRowsPage(nextPage);
            if (rows.length) {
                state.attentionRows = state.attentionRows.concat(rows);
                renderAttentionRows(state.attentionRows);
                state.attentionPage = nextPage;
            }
            state.attentionHasMore = rows.length === state.attentionLimit;
        } catch (error) {
            state.attentionHasMore = false;
        } finally {
            state.attentionLoadingMore = false;
            if (!state.attentionHasMore) {
                els.attentionMore.classList.add('hidden');
            }
        }
    }

    async function openAttentionModal(workstationId, workstationName, failedCount, mode = 'failed') {
        if (!workstationId) return;
        state.attentionTarget = { id: Number(workstationId), name: workstationName || '', mode };
        state.attentionPage = 1;
        state.attentionHasMore = false;
        state.attentionLoadingMore = false;
        state.attentionRows = [];
        const isPastIssueMode = state.attentionTarget.mode === 'past_issue';
        if (els.attentionEyebrow) {
            els.attentionEyebrow.textContent = String(isPastIssueMode ? (text.pastIssue || 'Past issue') : (text.displaysNotOkTitle || 'Displays not OK')).toUpperCase();
            els.attentionEyebrow.className = `text-[11px] font-semibold uppercase tracking-[0.24em] ${isPastIssueMode ? 'text-amber-500' : 'text-rose-500'}`;
        }
        if (els.attentionDetailLabel) {
            els.attentionDetailLabel.textContent = isPastIssueMode ? 'Past issue' : 'Status detail';
        }
        const attentionHeadDisplay = document.getElementById('workstation-attention-head-display');
        const attentionHeadSecondary = document.getElementById('workstation-attention-head-secondary');
        const attentionHeadDetail = document.getElementById('workstation-attention-head-detail');
        const attentionHeadActions = document.getElementById('workstation-attention-head-actions');
        if (attentionHeadDisplay) attentionHeadDisplay.textContent = 'Display';
        if (attentionHeadSecondary) attentionHeadSecondary.textContent = isPastIssueMode ? 'Past Issue' : 'Current Not OK';
        if (attentionHeadDetail) attentionHeadDetail.textContent = isPastIssueMode ? 'Unresolve Details' : 'Reported Details';
        if (attentionHeadActions) attentionHeadActions.style.display = 'none';
        els.attentionTitle.textContent = isPastIssueMode ? text.displaysPastIssueTitle : (text.displaysNotOkTitle || 'Displays not OK');
        const suffix = failedCount ? ` • ${failedCount} ${failedCount === 1 ? text.display : text.displays}` : '';
        els.attentionSubtitle.textContent = `${workstationName || '-'}${suffix}`;

        els.attentionLoading.classList.remove('hidden');
        els.attentionError.classList.add('hidden');
        els.attentionEmpty.classList.add('hidden');
        els.attentionListWrap.classList.add('hidden');
        els.attentionMore.classList.add('hidden');
        els.attentionList.innerHTML = '';
        els.attentionModal.classList.remove('hidden');
        els.attentionModal.classList.add('flex');
        updateAttentionListWrapHeight();
        if (els.attentionListWrap) els.attentionListWrap.scrollTop = 0;

        try {
            const rows = await fetchAttentionRowsPage(1);
            if (!rows.length) {
                els.attentionEmpty.textContent = isPastIssueMode ? text.noDisplaysPastIssue : (text.noDisplaysNotOk || 'No displays are currently reported Not OK.');
                els.attentionEmpty.classList.remove('hidden');
                return;
            }

            state.attentionRows = rows;
            renderAttentionRows(state.attentionRows);
            state.attentionHasMore = rows.length === state.attentionLimit;
            if (state.attentionHasMore) {
                els.attentionMore.textContent = text.loadingMore;
                els.attentionMore.classList.remove('hidden');
            }
            els.attentionListWrap.classList.remove('hidden');
        } catch (error) {
            els.attentionError.textContent = error.message || (isPastIssueMode ? text.unableToLoadPastIssueDisplays : (text.unableToLoadDisplaysNotOk || text.unableToLoadAttentionDisplays));
            els.attentionError.classList.remove('hidden');
        } finally {
            els.attentionLoading.classList.add('hidden');
        }
    }

    function closeAttentionModal() {
        state.attentionTarget = null;
        state.attentionPage = 1;
        state.attentionHasMore = false;
        state.attentionLoadingMore = false;
        state.attentionRows = [];
        els.attentionModal.classList.add('hidden');
        els.attentionModal.classList.remove('flex');
        els.attentionLoading.classList.add('hidden');
        els.attentionError.classList.add('hidden');
        els.attentionEmpty.classList.add('hidden');
        els.attentionListWrap.classList.add('hidden');
        els.attentionMore.classList.add('hidden');
        els.attentionList.innerHTML = '';
        if (els.attentionListWrap) els.attentionListWrap.scrollTop = 0;
    }

    async function openEditModal(id) {
        if (!canManageWorkstations) return;
        closeActionMenu();
        const navigation = window.PerfectlumModalNavigation;
        const settings = { type: 'workstation', id: Number(id), tab: 'edit' };
        if (navigation?.isSettings?.(settings)) return navigation.open(settings);
        return window.PerfectlumWorkstationEditor?.open(Number(id));
    }

    function closeEditModal() {
        window.PerfectlumWorkstationEditor?.close();
    }

    function openDeleteModal(id, name) {
        closeActionMenu();
        state.deleteTarget = { id, name };
        els.deleteName.textContent = name || '';
        els.deleteModal.classList.remove('hidden');
        els.deleteModal.classList.add('flex');
    }

    function closeDeleteModal() {
        state.deleteTarget = null;
        els.deleteModal.classList.add('hidden');
        els.deleteModal.classList.remove('flex');
        els.deleteConfirm.disabled = false;
        els.deleteConfirm.textContent = text.deleteWorkstation;
    }

    async function confirmDelete() {
        if (!state.deleteTarget?.id || els.deleteConfirm.disabled) return;
        els.deleteConfirm.disabled = true;
        els.deleteConfirm.textContent = text.deleting;

        try {
            const formData = new FormData();
            formData.append('_token', csrfToken());
            formData.append('id', state.deleteTarget.id);
            const payload = await Perfectlum.postForm('/delete-workstation', formData);
            if (!payload.success) {
                throw new Error(payload.msg || text.unableToDeleteWorkstation);
            }
            closeDeleteModal();
            window.notify?.('success', payload.msg || 'Workstation deleted successfully.');
            loadWorkstations();
        } catch (error) {
            if (window.PerfectlumNotice?.open) {
                await window.PerfectlumNotice.open({
                    title: text.unableToDeleteWorkstation,
                    message: error.message || text.unableToDeleteWorkstation,
                    tone: 'error',
                    closeLabel: 'Close',
                });
            } else {
                window.alert(error.message || text.unableToDeleteWorkstation);
            }
            els.deleteConfirm.disabled = false;
            els.deleteConfirm.textContent = text.deleteWorkstation;
        }
    }

    window.closeWorkstationPanel = closeEditModal;
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
</script>

@include('common.navigations.footer')
