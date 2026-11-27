@once
@php
$workstationEditorText = [
    'selectWorkgroup' => __('Select workgroup'),
    'workgroup' => __('Workgroup'),
    'saveChanges' => __('Save'),
    'saving' => __('Saving...'),
    'updateWorkstationDetails' => __('Workstation Settings'),
    'unableToLoadWorkstationSettings' => __('Unable to load workstation settings.'),
    'unableToSaveWorkstation' => __('Unable to save workstation.'),
    'workstationSettingsSaved' => __('Workstation settings saved successfully.'),
    'workstationDetail' => __('Detail'),
    'application' => __('Application'),
    'location' => __('Location'),
    'other' => __('Other'),
    'workstationName' => __('Workstation name'),
    'language' => __('Language'),
    'databaseSynchronizationInterval' => __('Database Synchronization Interval'),
    'reminderInterval' => __('Reminder Interval'),
    'backupPeriod' => __('Backup Period'),
    'selectLanguage' => __('Select language'),
    'selectSyncInterval' => __('Select sync interval'),
    'selectReminderInterval' => __('Select reminder interval'),
    'selectBackupPeriod' => __('Select backup period'),
    'enableScheduler' => __('Enable Scheduler'),
    'schedulerAppliedOnNextSync' => __('Applied on the workstation after the next client sync.'),
    'reminderRequiresScheduler' => __('Enable Scheduler first to adjust reminder timing.'),
    'updateSoftwareAutomatically' => __('Update Software Automatically'),
    'updateSoftwareAutomaticallyDescription' => __('Let the workstation pull approved software updates automatically.'),
    'unitsOfLength' => __('Units of Length'),
    'unitsOfLuminance' => __('Units of Luminance'),
    'veilingLuminance' => __('Veiling Luminance'),
    'ambientConditionsStable' => __('Ambient Conditions Stable'),
    'autoSwitchOffDisplayDuringAmbientTest' => __('Automatically switch off displays during ambient test'),
    'energySaveStart' => __('Start'),
    'energySaveEnd' => __('End'),
    'selectLengthUnit' => __('Select length unit'),
    'selectLuminanceUnit' => __('Select luminance unit'),
    'selectValue' => __('Select value'),
    'onlySuperUsersCanChangeWorkgroup' => __('Only super users can change workgroup.'),
    'enableDisplayEnergySaveMode' => __('Enable Display Energy Save Mode'),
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
@include('components.preference-conflict-review')
<link rel="stylesheet" href="{{ asset('assets/entity-details.css') }}?v={{ @filemtime(public_path('assets/entity-details.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/workstation-edit-figma.css') }}?v={{ @filemtime(public_path('assets/workstation-edit-figma.css')) }}">
<script defer src="{{ asset('assets/workstation-settings-patch.js') }}?v={{ @filemtime(public_path('assets/workstation-settings-patch.js')) }}"></script>
<script defer src="{{ asset('assets/workstation-editor.js') }}?v={{ @filemtime(public_path('assets/workstation-editor.js')) }}"></script>
<template data-workstation-editor-template>
    <div id="workstation-edit-modal" class="ed-edit-modal hidden" data-workstation-editor data-editor-text='@json($workstationEditorText)' role="dialog" aria-modal="true" aria-labelledby="workstation-edit-title">
        <section class="ed-edit-panel ed-workstation-editor-panel">
            <header class="ed-edit-header"><div><p class="ed-kicker">{{ __('Edit / Configure Workstation') }}</p><h3 id="workstation-edit-title">{{ __('Workstation Settings') }}</h3></div><button type="button" data-workstation-editor-close aria-label="{{ __('Close workstation form') }}"><i data-lucide="x"></i></button></header>
            <div class="ed-edit-scroll">
                <div id="workstation-edit-loading" class="ed-state" role="status"><div data-pl-skeleton="form" role="status" aria-label="{{ __('Loading workstation settings...') }}">{{ __('Loading workstation settings...') }}</div></div>
                <div id="workstation-edit-error" class="ed-form-error hidden" role="alert"></div>
                <div id="workstation-conflict-review"></div>
                <div class="ws-editor-frame" data-ws-active="workstation-detail">
                    <nav id="workstation-edit-tabs" class="ed-workstation-edit-tabs" role="tablist" aria-label="{{ __('Workstation settings sections') }}"></nav>
                    <div id="workstation-edit-form" class="hidden"></div>
                </div>
            </div>
            <footer class="ed-edit-footer"><button type="button" data-workstation-editor-close>{{ __('Cancel') }}</button><button id="workstation-edit-save" type="submit" form="workstation-quick-edit-form" class="ed-primary" disabled>{{ __('Save') }}</button></footer>
        </section>
    </div>
</template>
@endonce
