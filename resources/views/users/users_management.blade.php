@php
    $userText = [
        'allFacilities' => __('All facilities'),
        'searchFacilities' => __('Search facilities...'),
        'resetFilters' => __('Reset Filters'),
        'editUser' => __('Edit User'),
        'deleteUser' => __('Delete User'),
        'updateUserDetails' => __('Update user details'),
        'adjustUserDetails' => __('Adjust account, role, and facility assignment without leaving the table.'),
        'loadingUserForm' => __('Loading user form...'),
        'username' => __('Username'),
        'fullName' => __('Full Name'),
        'email' => __('Email'),
        'userLevel' => __('User Level'),
        'password' => __('Password'),
        'confirmPassword' => __('Confirm Password'),
        'facility' => __('Facility'),
        'enableUserAccount' => __('Enable user account'),
        'cancel' => __('Cancel'),
        'saveChanges' => __('Save Changes'),
        'save' => __('Save'),
        'submit' => __('Submit'),
        'addUser' => __('Add User'),
        'deleteThisUser' => __('Delete this user?'),
        'unableToLoadUserForm' => __('Unable to load user form.'),
        'createNewUser' => __('Create a new user'),
        'createUserSubtitle' => __('Create a new account and assign its facility scope and role.'),
        'selectUserLevel' => __('Select user level'),
        'selectFacility' => __('Select facility'),
        'searchUsers' => __('Search users...'),
        'active' => __('Active'),
        'disabled' => __('Disabled'),
        'saving' => __('Saving...'),
        'deleting' => __('Deleting...'),
        'unableToSaveUser' => __('Unable to save user.'),
        'unableToDeleteUser' => __('Unable to delete user.'),
        'usernameRequired' => __('Username is required.'),
        'emailRequired' => __('Email is required.'),
        'invalidEmail' => __('Please enter a valid email address.'),
        'usernameAvailable' => __('This username is available.'),
        'usernameTaken' => __('This username is already in use.'),
        'emailAvailable' => __('This email address is available.'),
        'emailTaken' => __('This email address is already in use.'),
        'passwordRequiredForNewUser' => __('Password is required for a new user.'),
        'confirmPasswordRequired' => __('Please confirm the password.'),
        'passwordsMatch' => __('Passwords match.'),
        'passwordsDoNotMatch' => __('Passwords do not match.'),
        'userDetails' => __('User Details'),
        'reviewUserProfile' => __('Review account profile, access role, and facility scope.'),
        'accountStatus' => __('Account Status'),
        'statusLabel' => __('Status'),
        'scopeLabel' => __('Scope'),
        'roleLabel' => __('Role'),
        'timezone' => __('Timezone'),
        'lastPasswordChanged' => __('Last Password Change'),
        'defaultWorkgroup' => __('Default Workgroup'),
        'accessFootprint' => __('Access Footprint'),
        'scopeAccess' => __('Scope Access'),
        'facilitiesCount' => __('Facilities'),
        'workgroupsCount' => __('Workgroups'),
        'workstationsCount' => __('Workstations'),
        'displaysCount' => __('Displays'),
        'relatedFacilities' => __('Facility Access'),
        'relatedWorkgroups' => __('Related Workgroups'),
        'relatedWorkstations' => __('Related Workstations'),
        'relatedDisplays' => __('Related Displays'),
        'globalAccess' => __('Global access'),
        'facilityBoundAccess' => __('Facility-bound access'),
        'noAssignedScope' => __('No assigned scope'),
        'loadingUser' => __('Loading user...'),
        'notAvailable' => __('Not available'),
        'roleSummarySuper' => __('Full platform administration'),
        'roleSummaryAdmin' => __('Facility-level administration'),
        'roleSummaryDefault' => __('Scoped operational access'),
        'showOperators' => __('Show operators'),
        'operatorsHiddenByDefault' => __('Operators are hidden by default for superadmin.'),
        'optionCount' => __('options'),
        'noOptionsFound' => __('No options found'),
    ];
@endphp
@include('common.navigations.header')

<style>
    .users-directory-shell {
        border-radius: 2rem;
        border: 1px solid #d5e0ec;
        background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
        box-shadow: 0 26px 64px -46px rgba(15, 23, 42, 0.34);
    }
    .users-jobs-shell {
        border-radius: 2rem;
        border: 1px solid #d5e0ec;
        background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
        box-shadow: 0 26px 64px -46px rgba(15, 23, 42, 0.34);
        overflow: visible;
    }
    .users-operator-toggle {
        display: inline-flex;
        align-items: center;
        gap: 0.625rem;
        height: 40px;
        border-radius: 8px;
        border: 1px solid #dbe7f3;
        background: #fff;
        padding: 0 12px;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        color: #475569;
        cursor: pointer;
        transition: border-color .18s ease, color .18s ease, box-shadow .18s ease;
    }
    .users-operator-toggle:hover {
        border-color: #bae6fd;
        color: #0369a1;
        box-shadow: 0 12px 28px -22px rgba(14, 165, 233, 0.55);
    }
    .users-operator-toggle input {
        height: 1rem;
        width: 1rem;
        accent-color: #0ea5e9;
    }
    .users-unified-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px 12px;
        min-height: 60px;
        padding: 10px 14px;
        border-bottom: 1px solid #e5ebf2;
        border-radius: 12px 12px 0 0;
        background: #f8fbff;
    }
    .users-table-search-wrap,
    .users-facility-picker {
        position: relative;
        flex: 0 0 300px;
        width: 300px;
        max-width: 100%;
    }
    .users-table-search {
        width: 100%;
        height: 40px;
        border-radius: 8px;
        border: 1px solid #c9d8e8;
        padding: 0 14px;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        color: #334155;
        background: #fff;
    }
    .users-table-search:focus {
        outline: none;
        border-color: #1d9bf0;
        box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.16);
    }
    .users-facility-trigger,
    .users-reset-btn { height: 40px; border-radius: 8px; font-size: var(--type-small); }
    .users-facility-panel {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        z-index: 40;
        width: max(100%, 300px);
        max-width: min(420px, calc(100vw - 32px));
        border-radius: 12px;
    }
    .users-toolbar-trailing {
        display: flex;
        flex: 1 0 auto;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        min-width: 0;
    }
    .users-table-wrap {
        overflow-x: auto;
        overflow-y: hidden;
        border-radius: 0 0 12px 12px;
        border: 0;
        background: #fff;
        box-shadow: none;
    }
    .users-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 1080px;
        table-layout: fixed;
    }
    .users-table th {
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
    .users-table td {
        padding: 11px 16px;
        border-bottom: 1px solid #edf2f8;
        font-size: var(--type-body);
        color: #334155;
        vertical-align: middle;
        background: #fff;
    }
    .users-table tbody tr:hover td {
        background: #f7fbff;
    }
    .users-table tbody tr[data-user-row] {
        cursor: pointer;
    }
    .users-table th:nth-child(1), .users-table td:nth-child(1) { width: 15%; }
    .users-table th:nth-child(2), .users-table td:nth-child(2) { width: 17%; }
    .users-table th:nth-child(3), .users-table td:nth-child(3) { width: 24%; }
    .users-table th:nth-child(4), .users-table td:nth-child(4) { width: 16%; }
    .users-table th:nth-child(5), .users-table td:nth-child(5) { width: 10%; }
    .users-table th:nth-child(6), .users-table td:nth-child(6) { width: 8%; text-align: center; }
    .users-table th:nth-child(7), .users-table td:nth-child(7) { width: 10%; text-align: center; }
    .users-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 16px 14px;
        border-top: 1px solid #dbe7f3;
        background: #f7fbff;
    }
    .users-pager {
        display: inline-flex;
        gap: 8px;
        align-items: center;
    }
    .users-page-btn {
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
    .users-page-btn:hover:not(:disabled) {
        border-color: #1d9bf0;
        color: #0f5f9f;
        background: #f0f8ff;
    }
    .users-page-btn:disabled {
        opacity: .45;
        cursor: not-allowed;
    }
    .users-empty {
        padding: 24px 16px;
        text-align: center;
        color: #5f7388;
        font-size: var(--type-body);
        border-bottom: 1px solid #edf2f8;
    }
    .user-view-shell {
        width: min(100%, 1120px);
        max-height: calc(100vh - 2rem);
        border-radius: 2rem;
        border: 1px solid #dce8f4;
        background:
            radial-gradient(circle at top right, rgba(56, 189, 248, 0.12), transparent 26%),
            linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        box-shadow: 0 36px 90px rgba(15, 23, 42, 0.22);
        overflow: hidden;
    }
    .user-view-hero {
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 16px;
        align-items: start;
        padding: 22px 24px;
        border-bottom: 1px solid #dce8f4;
        background:
            radial-gradient(circle at top left, rgba(14, 165, 233, 0.18), transparent 28%),
            linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    }
    .user-view-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
        border-radius: 999px;
        background: linear-gradient(135deg, #0ea5e9, #2563eb);
        color: #fff;
        font-size: var(--type-modal);
        font-weight: var(--type-weight-strong);
        letter-spacing: .04em;
        box-shadow: 0 16px 34px -20px rgba(37, 99, 235, 0.7);
    }
    .user-view-kicker {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #0ea5e9;
    }
    .user-view-title {
        margin-top: 8px;
        font-size: clamp(1.7rem, 2.7vw, 2.4rem);
        line-height: 1.05;
        font-weight: var(--type-weight-strong);
        color: #0f172a;
    }
    .user-view-handle {
        margin-top: 6px;
        font-size: var(--type-body);
        font-weight: var(--type-weight-strong);
        color: #64748b;
    }
    .user-view-copy {
        margin-top: 8px;
        max-width: 54ch;
        font-size: var(--type-body);
        color: #64748b;
    }
    .user-view-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 16px;
    }
    .user-view-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 34px;
        padding: 0 14px;
        border-radius: 999px;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
        text-transform: uppercase;
        border: 1px solid transparent;
    }
    .user-view-badge.role {
        background: #e0f2fe;
        border-color: #bae6fd;
        color: #0369a1;
    }
    .user-view-badge.active {
        background: #dcfce7;
        border-color: #bbf7d0;
        color: #15803d;
    }
    .user-view-badge.disabled {
        background: #fee2e2;
        border-color: #fecaca;
        color: #dc2626;
    }
    .user-view-section-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.2fr) minmax(280px, .8fr);
        gap: 16px;
    }
    .user-view-block {
        border-radius: 1.6rem;
        border: 1px solid #dce8f4;
        background: rgba(255,255,255,0.9);
        box-shadow: 0 14px 36px rgba(15,23,42,0.06);
        padding: 18px;
    }
    .user-view-block-title {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #94a3b8;
    }
    .user-view-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-top: 14px;
    }
    .user-view-detail-grid-single {
        grid-template-columns: 1fr;
    }
    .user-view-detail-card {
        border-radius: 1.2rem;
        border: 1px solid #dce8f4;
        background: #f8fbff;
        padding: 14px 16px;
    }
    .user-view-detail-label {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #94a3b8;
    }
    .user-view-detail-value {
        margin-top: 8px;
        font-size: var(--type-section);
        line-height: 1.45;
        font-weight: var(--type-weight-strong);
        color: #1e293b;
        word-break: break-word;
    }
    .user-view-detail-value.subtle {
        font-weight: var(--type-weight-strong);
        color: #475569;
    }
    .user-view-scope-note {
        margin-top: 10px;
        font-size: var(--type-small);
        color: #64748b;
    }
    .user-view-metrics {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-top: 16px;
    }
    .user-view-metric {
        border-radius: 1.3rem;
        border: 1px solid #dce8f4;
        background: #ffffff;
        padding: 16px;
    }
    .user-view-metric-label {
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #94a3b8;
    }
    .user-view-metric-value {
        margin-top: 10px;
        font-size: var(--type-page);
        line-height: 1;
        font-weight: var(--type-weight-strong);
        color: #0f172a;
    }
    .user-view-metric-copy {
        margin-top: 8px;
        font-size: var(--type-caption);
        color: #64748b;
    }
    .user-view-preview-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-top: 16px;
    }
    .user-view-preview-block {
        border-radius: 1.4rem;
        border: 1px solid #dce8f4;
        background: #ffffff;
        padding: 16px;
    }
    .user-view-preview-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: 14px;
    }
    .user-view-preview-item {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        padding: 10px 12px;
        border-radius: 1rem;
        background: #f8fbff;
        border: 1px solid #e3edf7;
    }
    .user-view-preview-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 32px;
        width: 32px;
        height: 32px;
        border-radius: 999px;
        background: #0ea5e9;
        color: #fff;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
        letter-spacing: .06em;
    }
    .user-view-preview-item span:last-child {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
        color: #334155;
    }
    .user-view-empty {
        margin-top: 14px;
        border-radius: 1rem;
        border: 1px dashed #dce8f4;
        padding: 16px 14px;
        text-align: center;
        font-size: var(--type-small);
        color: #94a3b8;
        background: #f8fbff;
    }
    .user-view-body {
        flex: 1 1 auto;
        overflow-y: auto;
        min-height: 0;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
        padding: 20px 24px;
    }
    @media (max-width: 768px) {
        .users-table-search-wrap, .users-facility-picker { flex: 1 1 100%; width: 100%; }
        .users-toolbar-trailing { justify-content: space-between; }
        .users-table-footer {
            flex-direction: column;
            align-items: stretch;
        }
        .users-pager {
            justify-content: flex-end;
        }
        .user-view-shell {
            max-height: calc(100vh - 1rem);
            border-radius: 1.5rem;
        }
        .user-view-hero {
            grid-template-columns: 1fr;
            padding: 18px 18px 16px;
        }
        .user-view-section-grid,
        .user-view-detail-grid,
        .user-view-metrics,
        .user-view-preview-grid {
            grid-template-columns: 1fr;
        }
        .user-view-body {
            padding: 16px;
        }
    }
</style>
<link rel="stylesheet" href="{{ asset('assets/users-settings-panes.css') }}?v={{ @filemtime(public_path('assets/users-settings-panes.css')) ?: '20261106' }}">

<div class="flex flex-col gap-6 pb-8">
    <x-page-header title="{{ __('User Management') }}" description="{{ __('Manage user accounts, facility scope, and role assignments.') }}" icon="users">
        <x-slot name="actions">
            <button
                id="create-user-button"
                type="button"
                class="inline-flex h-12 items-center gap-2 rounded-2xl bg-sky-500 px-4 text-sm font-semibold text-white transition hover:bg-sky-400">
                <i data-lucide="user-plus" class="h-4 w-4"></i>
                {{ __('Add User') }}
            </button>
        </x-slot>
    </x-page-header>

    <section class="users-directory-shell p-6">
    <div class="users-jobs-shell">
        <div class="users-unified-toolbar">
            <div class="users-table-search-wrap">
                <input id="users-table-search" type="text" class="users-table-search transition-all placeholder-gray-400" placeholder="{{ __('Search users...') }}">
            </div>
            <div class="users-facility-picker">
                <button
                    id="facility-filter-trigger"
                    type="button"
                    @disabled(empty($filters['canChooseFacility']))
                    @if(empty($filters['canChooseFacility'])) data-fixed-facility aria-readonly="true" @endif
                    class="users-facility-trigger fixed-facility-field flex w-full items-center justify-between gap-2 border border-slate-200 bg-white px-4 text-left text-sm text-slate-700 outline-none transition focus:border-sky-500 focus:ring-sky-500/10"
                    aria-label="{{ __('Facility') }}">
                    <span id="facility-filter-label" class="truncate">{{ __('All facilities') }}</span>
                    @if(!empty($filters['canChooseFacility']))<i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>@endif
                </button>
                <div id="facility-filter-panel" class="users-facility-panel hidden border border-slate-200 bg-white p-3 shadow-[0_18px_45px_rgba(15,23,42,0.14)]">
                    <input id="facility-filter-search" type="text" placeholder="{{ __('Search facilities...') }}" class="mb-2 h-10 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                    <p id="facility-filter-hint" class="mb-2 text-[11px] font-medium text-slate-400"></p>
                    <div id="facility-filter-options" class="max-h-56 space-y-1 overflow-y-auto"></div>
                </div>
            </div>
            @if(!empty($filters['canChooseFacility']))
                <label class="users-operator-toggle" title="{{ __('Operators are hidden by default for superadmin.') }}">
                    <input id="users-include-operators" type="checkbox">
                    <span>{{ __('Show operators') }}</span>
                </label>
            @endif
            <div class="users-toolbar-trailing">
                <div id="users-table-meta" class="directory-result-meta text-[12px] font-semibold text-slate-500" role="status" aria-live="polite" aria-atomic="true" aria-busy="false"></div>
                <button id="reset-user-filters" type="button" class="users-reset-btn inline-flex items-center gap-2 border border-slate-200 bg-white px-4 font-semibold text-slate-600 transition hover:border-slate-300 hover:text-slate-900">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                    {{ __('Reset Filters') }}
                </button>
            </div>
        </div>

        <div class="users-table-wrap">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>{{ __('Username') }}</th>
                        <th>{{ __('Full Name') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Facility') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-center">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="users-table-body"></tbody>
            </table>
            <div class="users-table-footer">
                <div id="users-table-summary" class="text-[12px] font-semibold text-slate-500"></div>
                <div class="users-pager">
                    <button id="users-page-prev" type="button" class="users-page-btn">{{ __('Previous') }}</button>
                    <span id="users-page-label" class="text-[12px] font-semibold text-slate-500"></span>
                    <button id="users-page-next" type="button" class="users-page-btn">{{ __('Next') }}</button>
                </div>
            </div>
        </div>
    </div>
    </section>
</div>

<div id="user-action-overlay" class="pointer-events-none fixed inset-0 hidden" style="z-index: 30020;">
    <div
        id="user-action-menu"
        class="pointer-events-auto fixed hidden w-52 rounded-2xl border border-slate-200 bg-white p-2 shadow-[0_20px_60px_-28px_rgba(15,23,42,0.35)]">
        <button id="user-action-edit" type="button" class="flex w-full items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2 text-left text-sm font-medium text-slate-700 transition hover:bg-sky-50 hover:text-sky-700">
            <i data-lucide="pencil-line" class="h-4 w-4"></i>
            {{ __('Edit User') }}
        </button>
        <button id="user-action-delete" type="button" class="flex w-full items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50">
            <i data-lucide="trash-2" class="h-4 w-4"></i>
            {{ __('Delete User') }}
        </button>
    </div>
</div>

<div id="user-view-modal" role="dialog" aria-modal="true" aria-labelledby="user-view-title" class="sp-modal fixed inset-0 hidden" style="z-index:30040;">
    <div data-user-view-overlay class="absolute inset-0 opacity-0 transition-opacity duration-200"></div>
    <div data-user-view-stage class="absolute inset-0">
        <div data-user-view-panel class="sp-pane user-details-pane opacity-0 transition-opacity duration-200" tabindex="-1">
            <div class="user-details-header" data-select-header>
                <div class="user-details-topline">
                    <p class="sp-kicker">{{ __('User Details') }}</p>
                    <button type="button" data-user-view-close aria-label="{{ __('Close user details') }}" class="sp-close">
                        <span class="sp-close-glyph" aria-hidden="true">
                            <img src="{{ asset('images/settings-panes/1fe68260-0b50-46b8-855f-4ae29fab5f29.svg') }}" alt="">
                            <img src="{{ asset('images/settings-panes/e9cbb289-f719-48d7-86a6-fe25b3b6e86a.svg') }}" alt="">
                        </span>
                    </button>
                </div>
                <div class="user-details-profile">
                    <div class="user-details-avatar" aria-hidden="true">
                        <img src="{{ asset('images/settings-panes/57d1e605-ccc1-40d1-be2d-10a77c701d43.svg') }}" alt="">
                        <span id="user-view-avatar">U</span>
                    </div>
                    <div class="user-details-identity">
                        <h2 id="user-view-title">{{ __('Loading user...') }}</h2>
                        <div class="user-details-contact">
                            <span>{{ __('Username') }} : <strong id="user-view-username">-</strong></span>
                            <span>{{ __('Email') }} : <strong id="user-view-email">-</strong></span>
                        </div>
                        <p id="user-view-subtitle">{{ __('Review account profile, access role, and facility scope.') }}</p>
                    </div>
                </div>
            </div>

            <div data-user-view-body class="sp-scroll user-details-body">
                <p id="user-view-load-error" class="user-pane-message user-pane-error" role="alert" hidden></p>
                <div class="user-details-facility">
                    <p>{{ __('Facility') }}</p>
                    <strong id="user-view-facility">-</strong>
                </div>
                <div class="user-details-stats">
                    <div><p>{{ __('Role') }}</p><strong id="user-view-role">-</strong></div>
                    <div><p>{{ __('Account Status') }}</p><strong id="user-view-status">-</strong></div>
                    <div><p>{{ __('Timezone') }}</p><strong id="user-view-timezone">-</strong></div>
                </div>
                <div class="user-details-section-title">
                    <h3>{{ __('Access footprint') }}</h3>
                    <img src="{{ asset('images/settings-panes/c2489125-6356-4a1c-bd9e-c0fd62cfc065.svg') }}" alt="" aria-hidden="true">
                </div>
                <div id="user-view-loading" hidden>
                    <div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading user profile...') }}">{{ __('Loading user profile...') }}</div>
                </div>
                <div id="user-view-related" class="user-details-related">
                    <section class="user-details-related-group">
                        <h3>{{ __('Related Workgroups') }}</h3>
                        <div id="user-view-list-workgroups" class="user-view-preview-list"></div>
                    </section>
                    <section class="user-details-related-group">
                        <h3>{{ __('Related Workstations') }}</h3>
                        <div id="user-view-list-workstations" class="user-view-preview-list"></div>
                    </section>
                    <section class="user-details-related-group">
                        <h3>{{ __('Related Displays') }}</h3>
                        <div id="user-view-list-displays" class="user-view-preview-list"></div>
                    </section>
                </div>
                <div hidden aria-hidden="true">
                    <span id="user-view-handle"></span>
                    <span id="user-view-role-badge"></span>
                    <span id="user-view-status-badge"></span>
                    <span id="user-view-fullname"></span>
                    <span id="user-view-password-changed"></span>
                    <span id="user-view-default-workgroup"></span>
                    <span id="user-view-scope-note"></span>
                    <span id="user-view-count-facilities"></span>
                    <span id="user-view-count-workgroups"></span>
                    <span id="user-view-count-workstations"></span>
                    <span id="user-view-count-displays"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="user-edit-modal" role="dialog" aria-modal="true" aria-labelledby="user-edit-title" class="sp-modal fixed inset-0 hidden" style="z-index:30040;">
    <div class="sp-pane user-editor-pane" tabindex="-1">
        <div class="sp-header" data-select-header>
            <div>
                <p id="user-edit-kicker" class="sp-kicker">{{ __('Edit User') }}</p>
                <h3 id="user-edit-title" class="sp-title">{{ __('Update user details') }}</h3>
                <p id="user-edit-subtitle" hidden>{{ __('Adjust account, role, and facility assignment without leaving the table.') }}</p>
            </div>
            <button id="user-edit-close" type="button" aria-label="{{ __('Close user form') }}" class="sp-close">
                <span class="sp-close-glyph" aria-hidden="true">
                    <img src="{{ asset('images/settings-panes/0cb3b621-2e78-4ecd-905e-dc4abc0eac1b.svg') }}" alt="">
                    <img src="{{ asset('images/settings-panes/907af38f-9842-4c4c-b46d-2192123711d5.svg') }}" alt="">
                </span>
            </button>
        </div>

        <div class="sp-scroll user-editor-body">
            <div id="user-edit-loading" class="user-pane-message" role="status"><div data-pl-skeleton="form" role="status" aria-label="{{ __('Loading user form...') }}">{{ __('Loading user form...') }}</div></div>
            <div id="user-edit-error" class="hidden user-pane-message user-pane-error" role="alert"></div>
            <form id="user-edit-form" class="hidden user-editor-form">
                <label class="user-editor-field" for="user-name">
                    <span>{{ __('Username') }}</span>
                    <input id="user-name" name="name" type="text" class="user-pane-input border-slate-200">
                    <span id="user-name-feedback" class="hidden user-editor-feedback" aria-live="polite"></span>
                </label>
                <label class="user-editor-field" for="user-fullname">
                    <span>{{ __('Full Name') }}</span>
                    <input id="user-fullname" name="fullname" type="text" class="user-pane-input border-slate-200">
                </label>
                <label class="user-editor-field" for="user-email">
                    <span>{{ __('Email') }}</span>
                    <input id="user-email" name="email" type="email" placeholder="example@mail.com" class="user-pane-input border-slate-200">
                    <span id="user-email-feedback" class="hidden user-editor-feedback" aria-live="polite"></span>
                </label>
                <label class="user-editor-field" for="user-role">
                    <span>{{ __('Select user level') }}</span>
                    <select id="user-role" name="user_level" class="user-pane-input user-pane-select"></select>
                </label>
                <div class="user-editor-passwords">
                    <label class="user-editor-field" for="user-password">
                        <span>{{ __('Password') }}</span>
                        <input id="user-password" name="password" type="password" autocomplete="new-password" class="user-pane-input border-slate-200">
                        <span id="user-password-feedback" class="hidden user-editor-feedback" aria-live="polite"></span>
                    </label>
                    <label class="user-editor-field" for="user-password-confirmation">
                        <span>{{ __('Confirm Password') }}</span>
                        <input id="user-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="user-pane-input border-slate-200">
                        <span id="user-password-confirmation-feedback" class="hidden user-editor-feedback" aria-live="polite"></span>
                    </label>
                </div>
                <div class="user-editor-field user-editor-facility" @if(!$user->hasRole('super')) hidden @endif>
                    <label for="user-facility">{{ __('Facility') }}</label>
                    @if(!$user->hasRole('super'))
                        <input type="text" readonly hidden data-fixed-facility value="{{ optional($user->facility)->name }}" class="fixed-facility-field user-pane-input">
                    @endif
                    <input id="user-facility-search" hidden type="search" autocomplete="off" aria-label="{{ __('Search facilities') }}" placeholder="{{ __('Search facilities...') }}">
                    <select id="user-facility" name="facility_id" @if(!$user->hasRole('super')) hidden data-custom-select="off" @endif class="user-pane-input user-pane-select"></select>
                    <p id="user-facility-search-feedback" hidden aria-live="polite"></p>
                </div>
                <label class="user-editor-enabled" for="user-enabled">
                    <input id="user-enabled" name="enabled" type="checkbox">
                    <span>{{ __('Enable user account') }}</span>
                </label>
                <input id="user-id" name="id" type="hidden" value="0">
            </form>
        </div>

        <div class="sp-footer" data-select-footer>
            <button id="user-edit-cancel" type="button">{{ __('Cancel') }}</button>
            <button id="user-edit-save" type="button" class="sp-primary">
                <span id="user-edit-save-label">{{ __('Save') }}</span>
            </button>
        </div>
    </div>
</div>

<div id="user-delete-modal" class="fixed inset-0 hidden items-center justify-center bg-slate-950/40 p-6" style="z-index: 30040;">
    <div class="w-full max-w-lg rounded-[2rem] border border-slate-200 bg-white shadow-[0_28px_90px_-44px_rgba(15,23,42,0.55)]">
        <div class="border-b border-slate-200 px-6 py-5">
            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-rose-400">{{ __('Delete User') }}</p>
            <h3 class="mt-2 text-2xl font-semibold text-slate-900">{{ __('Delete this user?') }}</h3>
            <p class="mt-3 text-sm text-slate-500">{{ __('This action will permanently remove') }} <span id="user-delete-name" class="font-semibold text-slate-700"></span>.</p>
        </div>

        <div class="flex justify-end gap-3 px-6 py-5">
            <button id="user-delete-cancel" type="button" class="inline-flex h-11 items-center rounded-2xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">{{ __('Cancel') }}</button>
            <button id="user-delete-confirm" type="button" class="inline-flex h-11 items-center rounded-2xl bg-rose-500 px-4 text-sm font-semibold text-white transition hover:bg-rose-400 disabled:cursor-not-allowed disabled:opacity-60">{{ __('Delete User') }}</button>
        </div>
    </div>
</div>

<script id="users-filters-data" type="application/json">@json($filters)</script>
<script id="users-text" type="application/json">@json($userText)</script>
<script>
(function () {
    const text = JSON.parse(document.getElementById('users-text')?.textContent || '{}');
    let initialized = false;
    const state = {
        config: { canChooseFacility: false, facilities: [], selectedFacilityId: '' },
        selectedFacilityId: '',
        includeOperators: false,
        facilitySearch: '',
        activeDropdown: null,
        actionTarget: null,
        deleteTarget: null,
        view: { id: 0, requestToken: 0, closeTimer: null, returnFocus: null },
        table: {
            page: 1,
            limit: 10,
            total: 0,
            rows: [],
            search: '',
            searchTimer: null,
            loading: false,
            fetching: false,
        },
        edit: { id: 0, loading: false, saving: false, payload: null, facilityOptions: [], facilityId: '', returnFocus: null, requestToken: null },
        validation: {
            name: { valid: true, checking: false, timer: null },
            email: { valid: true, checking: false, timer: null },
            password: { valid: true },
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

        try {
            state.config = JSON.parse(document.getElementById('users-filters-data')?.textContent || '{}');
        } catch (error) {
            state.config = { canChooseFacility: false, facilities: [], selectedFacilityId: '' };
        }

        state.selectedFacilityId = state.config.selectedFacilityId || '';

        bindElements();
        portalUsersLayersToBody();
        bindEvents();
        renderFilters();
        initUsersTable();
        window.usersPage = { toggleActionMenu, openViewModalById, openEditModal, openDeleteModal };
        window.usersPageCleanup = cleanupUsersPage;
        window.lucide?.createIcons();
    }

    function bindElements() {
        els.createButton = document.getElementById('create-user-button');
        els.facilityTrigger = document.getElementById('facility-filter-trigger');
        els.facilityLabel = document.getElementById('facility-filter-label');
        els.facilityPanel = document.getElementById('facility-filter-panel');
        els.facilitySearch = document.getElementById('facility-filter-search');
        els.facilityHint = document.getElementById('facility-filter-hint');
        els.facilityOptions = document.getElementById('facility-filter-options');
        els.includeOperators = document.getElementById('users-include-operators');
        els.resetFilters = document.getElementById('reset-user-filters');
        els.tableSearch = document.getElementById('users-table-search');
        els.tableBody = document.getElementById('users-table-body');
        els.tableMeta = document.getElementById('users-table-meta');
        els.tableSummary = document.getElementById('users-table-summary');
        els.pageLabel = document.getElementById('users-page-label');
        els.pagePrev = document.getElementById('users-page-prev');
        els.pageNext = document.getElementById('users-page-next');

        els.actionOverlay = document.getElementById('user-action-overlay');
        els.actionMenu = document.getElementById('user-action-menu');
        els.actionEdit = document.getElementById('user-action-edit');
        els.actionDelete = document.getElementById('user-action-delete');

        els.viewModal = document.getElementById('user-view-modal');
        els.viewOverlay = els.viewModal?.querySelector('[data-user-view-overlay]') || null;
        els.viewStage = els.viewModal?.querySelector('[data-user-view-stage]') || null;
        els.viewPanel = els.viewModal?.querySelector('[data-user-view-panel]') || null;
        els.viewBody = els.viewModal?.querySelector('[data-user-view-body]') || null;
        els.viewAvatar = document.getElementById('user-view-avatar');
        els.viewTitle = document.getElementById('user-view-title');
        els.viewHandle = document.getElementById('user-view-handle');
        els.viewSubtitle = document.getElementById('user-view-subtitle');
        els.viewRoleBadge = document.getElementById('user-view-role-badge');
        els.viewStatusBadge = document.getElementById('user-view-status-badge');
        els.viewUsername = document.getElementById('user-view-username');
        els.viewFullname = document.getElementById('user-view-fullname');
        els.viewEmail = document.getElementById('user-view-email');
        els.viewTimezone = document.getElementById('user-view-timezone');
        els.viewPasswordChanged = document.getElementById('user-view-password-changed');
        els.viewRole = document.getElementById('user-view-role');
        els.viewFacility = document.getElementById('user-view-facility');
        els.viewDefaultWorkgroup = document.getElementById('user-view-default-workgroup');
        els.viewStatus = document.getElementById('user-view-status');
        els.viewScopeNote = document.getElementById('user-view-scope-note');
        els.viewLoadError = document.getElementById('user-view-load-error');
        els.viewCountFacilities = document.getElementById('user-view-count-facilities');
        els.viewCountWorkgroups = document.getElementById('user-view-count-workgroups');
        els.viewCountWorkstations = document.getElementById('user-view-count-workstations');
        els.viewCountDisplays = document.getElementById('user-view-count-displays');
        els.viewListWorkgroups = document.getElementById('user-view-list-workgroups');
        els.viewListWorkstations = document.getElementById('user-view-list-workstations');
        els.viewListDisplays = document.getElementById('user-view-list-displays');

        els.editModal = document.getElementById('user-edit-modal');
        els.editClose = document.getElementById('user-edit-close');
        els.editCancel = document.getElementById('user-edit-cancel');
        els.editSave = document.getElementById('user-edit-save');
        els.editSaveLabel = document.getElementById('user-edit-save-label');
        els.editLoading = document.getElementById('user-edit-loading');
        els.editError = document.getElementById('user-edit-error');
        els.editForm = document.getElementById('user-edit-form');
        els.editKicker = document.getElementById('user-edit-kicker');
        els.editTitle = document.getElementById('user-edit-title');
        els.editSubtitle = document.getElementById('user-edit-subtitle');
        els.userId = document.getElementById('user-id');
        els.username = document.getElementById('user-name');
        els.usernameFeedback = document.getElementById('user-name-feedback');
        els.fullname = document.getElementById('user-fullname');
        els.email = document.getElementById('user-email');
        els.emailFeedback = document.getElementById('user-email-feedback');
        els.password = document.getElementById('user-password');
        els.passwordFeedback = document.getElementById('user-password-feedback');
        els.passwordConfirmation = document.getElementById('user-password-confirmation');
        els.passwordConfirmationFeedback = document.getElementById('user-password-confirmation-feedback');
        els.role = document.getElementById('user-role');
        els.facility = document.getElementById('user-facility');
        els.facilitySearchEdit = document.getElementById('user-facility-search');
        els.facilitySearchFeedback = document.getElementById('user-facility-search-feedback');
        els.enabled = document.getElementById('user-enabled');

        els.deleteModal = document.getElementById('user-delete-modal');
        els.deleteName = document.getElementById('user-delete-name');
        els.deleteCancel = document.getElementById('user-delete-cancel');
        els.deleteConfirm = document.getElementById('user-delete-confirm');
    }

    function portalUsersLayersToBody() {
        const nodes = [
            els.actionOverlay,
            els.viewModal,
            els.editModal,
            els.deleteModal,
        ].filter(Boolean);

        nodes.forEach((node) => {
            if (node.parentElement !== document.body) {
                document.body.appendChild(node);
            }
        });
    }

    function bindEvents() {
        els.createButton?.addEventListener('click', () => openEditModal(0));
        els.facilityTrigger?.addEventListener('click', () => toggleDropdown('facility'));
        els.facilitySearch?.addEventListener('input', (event) => {
            state.facilitySearch = event.target.value || '';
            renderFacilityOptions();
        });
        els.includeOperators?.addEventListener('change', (event) => {
            state.includeOperators = !!event.target.checked;
            reloadGrid();
        });
        els.resetFilters?.addEventListener('click', resetFilters);
        els.tableSearch?.addEventListener('input', (event) => {
            clearTimeout(state.table.searchTimer);
            state.table.searchTimer = window.setTimeout(() => {
                state.table.search = String(event.target.value || '').trim();
                state.table.page = 1;
                loadUsersTable();
            }, 320);
        });
        els.pagePrev?.addEventListener('click', () => {
            if (state.table.page <= 1 || state.table.loading || state.table.fetching) return;
            state.table.page -= 1;
            loadUsersTable();
        });
        els.pageNext?.addEventListener('click', () => {
            const totalPages = Math.max(1, Math.ceil(state.table.total / state.table.limit));
            if (state.table.page >= totalPages || state.table.loading || state.table.fetching) return;
            state.table.page += 1;
            loadUsersTable();
        });
        els.tableBody?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-user-action]');
            if (button) {
                toggleActionMenu(event, Number(button.dataset.userId || 0), button.dataset.userName || '');
                return;
            }

            const mailLink = event.target.closest('a[href^="mailto:"]');
            if (mailLink) {
                event.stopPropagation();
                return;
            }

            const row = event.target.closest('[data-user-row]');
            if (!row) return;
            openViewModalById(Number(row.dataset.userId || 0));
        });

        document.addEventListener('click', handleUsersDocumentClick);

        els.actionOverlay?.addEventListener('click', closeActionMenu);
        els.actionEdit?.addEventListener('click', () => state.actionTarget && openEditModal(state.actionTarget.id));
        els.actionDelete?.addEventListener('click', () => state.actionTarget && openDeleteModal(state.actionTarget.id, state.actionTarget.name));

        els.viewModal?.querySelectorAll('[data-user-view-close]').forEach((button) => {
            button.addEventListener('click', closeViewModal);
        });
        els.viewOverlay?.addEventListener('click', closeViewModal);
        els.viewStage?.addEventListener('click', (event) => {
            if (!els.viewPanel?.contains(event.target)) {
                closeViewModal();
            }
        });

        els.editClose?.addEventListener('click', closeEditModal);
        els.editCancel?.addEventListener('click', closeEditModal);
        els.editSave?.addEventListener('click', saveEditModal);
        els.editForm?.addEventListener('submit', (event) => {
            event.preventDefault();
            if (!els.editSave.disabled) saveEditModal();
        });
        els.viewModal?.addEventListener('keydown', handleUserPaneKeydown);
        els.editModal?.addEventListener('keydown', handleUserPaneKeydown);
        els.username?.addEventListener('input', () => queueUniqueValidation('name'));
        els.email?.addEventListener('input', () => queueUniqueValidation('email'));
        els.password?.addEventListener('input', validatePasswords);
        els.passwordConfirmation?.addEventListener('input', validatePasswords);
        els.facilitySearchEdit?.addEventListener('input', renderEditFacilityOptions);
        els.facility?.addEventListener('change', () => {
            state.edit.facilityId = String(els.facility?.value || '');
        });
        els.editModal?.addEventListener('click', (event) => {
            if (event.target === els.editModal) closeEditModal();
        });

        els.deleteCancel?.addEventListener('click', closeDeleteModal);
        els.deleteConfirm?.addEventListener('click', confirmDelete);
        els.deleteModal?.addEventListener('click', (event) => {
            if (event.target === els.deleteModal) closeDeleteModal();
        });
    }

    function handleUsersDocumentClick(event) {
        if (state.activeDropdown === 'facility' && !els.facilityPanel.contains(event.target) && !els.facilityTrigger.contains(event.target)) {
            closeDropdown();
        }
        if (els.actionOverlay && !els.actionMenu.contains(event.target)) {
            closeActionMenu();
        }
    }

    function handleUserPaneKeydown(event) {
        const modal = event.currentTarget;
        if (modal.classList.contains('hidden')) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            if (modal === els.viewModal) closeViewModal();
            else closeEditModal();
            return;
        }
        if (event.key !== 'Tab') return;
        const controls = Array.from(modal.querySelectorAll('button, input, select, textarea, a[href], [tabindex]'))
            .filter((element) => !element.disabled && element.tabIndex >= 0 && element.getClientRects().length > 0);
        if (!controls.length) return;
        const first = controls[0];
        const last = controls[controls.length - 1];
        if (event.shiftKey && (document.activeElement === first || !modal.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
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
        els.facilityTrigger.disabled = !state.config.canChooseFacility && facilities.length <= 1;
        els.facilityLabel.textContent = state.selectedFacilityId
            ? findOptionLabel(facilities, state.selectedFacilityId, text.selectFacility)
            : text.allFacilities;
        renderFacilityOptions();
    }

    function renderFacilityOptions() {
        const facilities = getFacilityOptions();
        const query = state.facilitySearch.trim().toLowerCase();
        let options = facilities.filter((item) => item.name.toLowerCase().includes(query));
        if (state.config.canChooseFacility) {
            options = [{ id: '', name: 'All facilities' }, ...options];
        }

        els.facilityHint.textContent = options.length
            ? `${options.length} ${text.optionCount}`
            : text.noOptionsFound;

        els.facilityOptions.innerHTML = options.length
            ? options.map((item) => `
                <button
                    type="button"
                    data-id="${String(item.id)}"
                    class="flex w-full items-center rounded-xl px-3 py-2 text-left text-sm ${String(item.id) === String(state.selectedFacilityId) ? 'bg-sky-50 text-sky-700' : 'text-slate-700 hover:bg-sky-50 hover:text-sky-700'}">
                    ${Perfectlum.escapeHtml(item.name)}
                </button>
            `).join('')
            : `<div class="rounded-xl bg-slate-50 px-3 py-3 text-sm text-slate-500">${Perfectlum.escapeHtml(text.noOptionsFound)}</div>`;

        els.facilityOptions.querySelectorAll('button[data-id]').forEach((button) => {
            button.addEventListener('click', () => {
                state.selectedFacilityId = button.dataset.id || '';
                state.facilitySearch = '';
                if (els.facilitySearch) els.facilitySearch.value = '';
                closeDropdown();
                renderFilters();
                reloadGrid();
            });
        });
    }

    function toggleDropdown(type) {
        if (type === 'facility' && els.facilityTrigger.disabled) return;
        state.activeDropdown = state.activeDropdown === type ? null : type;
        els.facilityPanel.classList.toggle('hidden', state.activeDropdown !== 'facility');
        if (state.activeDropdown === 'facility') {
            els.facilitySearch?.focus();
        }
    }

    function closeDropdown() {
        state.activeDropdown = null;
        els.facilityPanel.classList.add('hidden');
    }

    function resetFilters() {
        state.selectedFacilityId = state.config.canChooseFacility ? '' : (getFacilityOptions()[0] ? String(getFacilityOptions()[0].id) : '');
        state.includeOperators = false;
        if (els.includeOperators) els.includeOperators.checked = false;
        state.facilitySearch = '';
        if (els.facilitySearch) els.facilitySearch.value = '';
        closeDropdown();
        renderFilters();
        reloadGrid();
    }

    function usersApiUrl() {
        const url = new URL('/users-list', window.location.origin);
        if (state.selectedFacilityId) {
            url.searchParams.set('facility_id', state.selectedFacilityId);
        }
        if (state.config.canChooseFacility && state.includeOperators) {
            url.searchParams.set('include_operators', '1');
        }
        url.searchParams.set('page', String(state.table.page));
        url.searchParams.set('limit', String(state.table.limit));
        if (state.table.search) {
            url.searchParams.set('search', state.table.search);
        }
        return `${url.pathname}${url.search}`;
    }

    function renderUsersRows() {
        if (!els.tableBody) return;
        if (state.table.loading) {
            els.tableBody.innerHTML = `<tr><td colspan="7" class="users-empty"><div data-pl-skeleton="table" role="status" aria-label="Loading...">Loading...</div></td></tr>`;
            return;
        }
        if (!state.table.rows.length) {
            els.tableBody.innerHTML = `<tr><td colspan="7" class="users-empty">No matching records found</td></tr>`;
            return;
        }

        els.tableBody.innerHTML = state.table.rows.map((row) => `
            <tr data-user-row="1" data-user-id="${Number(row.id) || 0}">
                <td><span class="font-semibold text-gray-800">${Perfectlum.escapeHtml(row.username || '-')}</span></td>
                <td><span class="text-gray-600">${Perfectlum.escapeHtml(row.fullname || '-')}</span></td>
                <td><a href="mailto:${Perfectlum.escapeHtml(row.email || '')}" class="text-sky-600 hover:underline">${Perfectlum.escapeHtml(row.email || '-')}</a></td>
                <td><span class="text-gray-600">${Perfectlum.escapeHtml(row.facility || '-')}</span></td>
                <td>${row.roleLabel || row.role ? Perfectlum.badge(row.roleLabel || row.role, 'info') : '<span class="type-data-secondary">—</span>'}</td>
                <td>${row.enabled ? Perfectlum.badge(text.active, 'success') : Perfectlum.badge(text.disabled, 'danger')}</td>
                <td>
                    <div class="flex justify-center">
                        <button
                            type="button"
                            data-user-action="1"
                            aria-label="Actions for ${Perfectlum.escapeHtml(row.fullname || row.username || 'user')}"
                            data-user-id="${Number(row.id) || 0}"
                            data-user-name="${Perfectlum.escapeHtml(row.fullname || row.username || '')}"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="2"/><circle cx="12" cy="5" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    function renderUsersPager() {
        const totalPages = Math.max(1, Math.ceil(state.table.total / state.table.limit));
        const currentPage = Math.min(state.table.page, totalPages);
        const from = state.table.total === 0 ? 0 : ((currentPage - 1) * state.table.limit) + 1;
        const to = Math.min(state.table.total, currentPage * state.table.limit);
        if (els.tableMeta) {
            els.tableMeta.textContent = state.table.loading ? 'Loading...' : `${state.table.total} results`;
            els.tableMeta.classList.toggle('is-loading', state.table.loading);
            els.tableMeta.setAttribute('aria-busy', state.table.loading ? 'true' : 'false');
        }
        if (els.tableSummary) els.tableSummary.textContent = `Showing ${from}-${to} of ${state.table.total} results`;
        if (els.pageLabel) els.pageLabel.textContent = `Page ${currentPage} / ${totalPages}`;
        if (els.pagePrev) els.pagePrev.disabled = state.table.loading || state.table.fetching || currentPage <= 1;
        if (els.pageNext) els.pageNext.disabled = state.table.loading || state.table.fetching || currentPage >= totalPages;
    }

    function findUserRow(id) {
        return state.table.rows.find((row) => Number(row.id || 0) === Number(id || 0)) || null;
    }

    function getUserInitials(row, payload = null) {
        const source = String(payload?.fullname || row?.fullname || payload?.username || row?.username || 'U').trim();
        const parts = source.split(/\s+/).filter(Boolean);
        if (parts.length === 1) {
            return parts[0].slice(0, 2).toUpperCase();
        }
        return parts.slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase();
    }

    function roleSummary(role) {
        const key = String(role || '').toLowerCase();
        if (key === 'super' || key === 'superadmin') return text.roleSummarySuper;
        if (key === 'admin') return text.roleSummaryAdmin;
        return text.roleSummaryDefault;
    }

    function setUserStatusBadge(statusText) {
        if (!els.viewStatusBadge) return;
        const normalized = String(statusText || '').toLowerCase();
        els.viewStatusBadge.textContent = statusText || text.notAvailable;
        els.viewStatusBadge.classList.remove('active', 'disabled');
        els.viewStatusBadge.classList.add(normalized === String(text.active).toLowerCase() ? 'active' : 'disabled');
    }

    function renderUserPreviewList(container, items, badge) {
        if (!container) return;
        const values = Array.isArray(items) ? items.filter(Boolean) : [];

        if (!values.length) {
            container.innerHTML = `<div class="user-view-empty">${Perfectlum.escapeHtml(text.notAvailable)}</div>`;
            return;
        }

        container.innerHTML = values.map((item) => `
            <div class="user-view-preview-item">
                <span class="user-view-preview-icon">${Perfectlum.escapeHtml(badge)}</span>
                <span>${Perfectlum.escapeHtml(item)}</span>
            </div>
        `).join('');
    }

    function ensureUserViewModalRoot() {
        if (!els.viewModal || !document.body || els.viewModal.parentElement === document.body) {
            return;
        }

        document.body.appendChild(els.viewModal);
    }

    async function openViewModalById(id) {
        const row = findUserRow(id);
        if (!row) return;
        openViewModal(row);

        const requestToken = Date.now();
        state.view.id = id;
        state.view.requestToken = requestToken;
        const loading = els.viewBody?.querySelector('#user-view-loading');
        const related = els.viewBody?.querySelector('#user-view-related');
        if (loading) loading.hidden = false;
        if (related) related.style.display = 'none';

        try {
            const payload = await Perfectlum.request(`/api/user-modal/${id}`);
            if (state.view.requestToken !== requestToken) {
                return;
            }
            hydrateUserViewModal(row, payload);
        } catch (error) {
            if (state.view.requestToken !== requestToken) {
                return;
            }
            els.viewScopeNote.textContent = error.message || text.reviewUserProfile;
            els.viewLoadError.textContent = error.message || text.reviewUserProfile;
            els.viewLoadError.hidden = false;
        } finally {
            if (state.view.requestToken === requestToken) {
                if (loading) loading.hidden = true;
                if (related) related.style.display = '';
            }
        }
    }

    function openViewModal(row) {
        if (!els.viewModal) return;

        closeActionMenu();
        ensureUserViewModalRoot();
        window.clearTimeout(state.view.closeTimer);
        if (els.viewModal.classList.contains('hidden')) state.view.returnFocus = document.activeElement;
        els.viewLoadError.hidden = true;
        els.viewLoadError.textContent = '';

        const displayName = row.fullname || row.username || text.loadingUser;
        const facilityName = row.facility || '-';
        const statusText = row.enabled ? text.active : text.disabled;
        const roleText = row.roleLabel || row.role || text.notAvailable;

        els.viewAvatar.textContent = getUserInitials(row);
        els.viewTitle.textContent = displayName;
        els.viewHandle.textContent = `@${row.username || '-'}`;
        els.viewSubtitle.textContent = roleSummary(roleText);
        els.viewRoleBadge.textContent = roleText;
        setUserStatusBadge(statusText);
        els.viewUsername.textContent = row.username || '-';
        els.viewFullname.textContent = row.fullname || '-';
        els.viewEmail.textContent = row.email || '-';
        els.viewTimezone.textContent = text.notAvailable;
        els.viewPasswordChanged.textContent = text.notAvailable;
        els.viewRole.textContent = roleText;
        els.viewFacility.textContent = facilityName;
        els.viewDefaultWorkgroup.textContent = text.notAvailable;
        els.viewStatus.textContent = statusText;
        els.viewScopeNote.textContent = text.reviewUserProfile;
        els.viewCountFacilities.textContent = '0';
        els.viewCountWorkgroups.textContent = '0';
        els.viewCountWorkstations.textContent = '0';
        els.viewCountDisplays.textContent = '0';
        renderUserPreviewList(els.viewListWorkgroups, [], 'WG');
        renderUserPreviewList(els.viewListWorkstations, [], 'WS');
        renderUserPreviewList(els.viewListDisplays, [], 'D');
        if (els.viewBody) els.viewBody.scrollTop = 0;

        els.viewModal.classList.remove('hidden');
        requestAnimationFrame(() => {
            els.viewOverlay?.classList.remove('opacity-0');
            els.viewPanel?.classList.remove('translate-y-4', 'scale-[0.985]', 'opacity-0');
            els.viewPanel?.querySelector('[data-user-view-close]')?.focus({ preventScroll: true });
        });
        window.lucide?.createIcons();
    }

    function hydrateUserViewModal(row, payload) {
        const view = payload?.view || {};
        const footprint = view.footprint || {};
        const previews = footprint.previews || {};
        const counts = footprint.counts || {};
        const roleText = payload?.user_level_label || row?.roleLabel || payload?.user_level || row?.role || text.notAvailable;
        const statusText = payload?.enabled ? text.active : text.disabled;

        els.viewAvatar.textContent = getUserInitials(row, payload);
        els.viewTitle.textContent = payload?.fullname || payload?.username || row?.fullname || row?.username || text.notAvailable;
        els.viewHandle.textContent = `@${payload?.username || row?.username || '-'}`;
        els.viewSubtitle.textContent = roleSummary(roleText);
        els.viewRoleBadge.textContent = roleText;
        setUserStatusBadge(statusText);
        els.viewUsername.textContent = payload?.username || row?.username || '-';
        els.viewFullname.textContent = payload?.fullname || row?.fullname || '-';
        els.viewEmail.textContent = payload?.email || row?.email || '-';
        els.viewTimezone.textContent = view.timezone || text.notAvailable;
        els.viewPasswordChanged.textContent = view.lastPasswordChanged || text.notAvailable;
        els.viewRole.textContent = roleText;
        els.viewFacility.textContent = row?.facility || text.notAvailable;
        els.viewDefaultWorkgroup.textContent = view.defaultWorkgroup || text.notAvailable;
        els.viewStatus.textContent = statusText;
        els.viewScopeNote.textContent = footprint.scopeLabel || text.reviewUserProfile;
        els.viewCountFacilities.textContent = String(counts.facilities ?? 0);
        els.viewCountWorkgroups.textContent = String(counts.workgroups ?? 0);
        els.viewCountWorkstations.textContent = String(counts.workstations ?? 0);
        els.viewCountDisplays.textContent = String(counts.displays ?? 0);
        renderUserPreviewList(els.viewListWorkgroups, previews.workgroups, 'WG');
        renderUserPreviewList(els.viewListWorkstations, previews.workstations, 'WS');
        renderUserPreviewList(els.viewListDisplays, previews.displays, 'D');
    }

    function closeViewModal() {
        if (!els.viewModal || els.viewModal.classList.contains('hidden')) return;

        state.view.requestToken = 0;
        els.viewOverlay?.classList.add('opacity-0');
        els.viewPanel?.classList.add('translate-y-4', 'scale-[0.985]', 'opacity-0');

        window.clearTimeout(state.view.closeTimer);
        state.view.closeTimer = window.setTimeout(() => {
            if (!els.viewModal) return;
            els.viewModal.classList.add('hidden');
            if (state.view.returnFocus?.isConnected) state.view.returnFocus.focus({ preventScroll: true });
        }, 200);
    }

    async function loadUsersTable() {
        if (state.table.fetching) return;
        state.table.fetching = true;
        state.table.loading = true;
        renderUsersPager();
        renderUsersRows();

        try {
            const tableWorkspaceUrl = usersApiUrl();
            const payload = await Perfectlum.request(tableWorkspaceUrl);
            window.TableWorkspace?.record('users', tableWorkspaceUrl, payload);
            state.table.rows = Array.isArray(payload?.data) ? payload.data : [];
            state.table.total = Number(payload?.total || state.table.rows.length || 0);
            const totalPages = Math.max(1, Math.ceil(state.table.total / state.table.limit));
            if (state.table.page > totalPages) {
                state.table.page = totalPages;
                return loadUsersTable();
            }
        } catch (error) {
            state.table.rows = [];
            state.table.total = 0;
            if (els.tableBody) {
                els.tableBody.innerHTML = `<tr><td colspan="7" class="users-empty text-rose-600">${Perfectlum.escapeHtml(error.message || 'Unable to load data')}</td></tr>`;
            }
        } finally {
            state.table.fetching = false;
            state.table.loading = false;
            renderUsersRows();
            renderUsersPager();
            window.lucide?.createIcons();
        }
    }

    function initUsersTable() {
        loadUsersTable();
    }

    function reloadGrid() {
        closeActionMenu();
        state.table.page = 1;
        loadUsersTable();
    }

    let actionMenuUntether = null;
    let actionMenuButton = null;

    function toggleActionMenu(event, id, name) {
        event.preventDefault();
        event.stopPropagation();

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
        actionMenuButton = event.currentTarget;
        Perfectlum.setActionMenuButtonActive(actionMenuButton, true);
        actionMenuUntether = Perfectlum.tetherFixedPopover(actionMenuButton, els.actionMenu, { placement: 'left-start', onAnchorHidden: closeActionMenu });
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

    function fillSelect(select, options, currentValue, placeholder) {
        const html = [
            placeholder ? `<option value="">${Perfectlum.escapeHtml(placeholder)}</option>` : '',
            ...(options || []).map((item) => `<option value="${Perfectlum.escapeHtml(String(item.id))}" ${String(item.id) === String(currentValue ?? '') ? 'selected' : ''}>${Perfectlum.escapeHtml(item.name)}</option>`),
        ].join('');
        select.innerHTML = html;
    }

    function renderEditFacilityOptions() {
        if (!els.facility) return;
        const query = String(els.facilitySearchEdit?.value || '').trim().toLowerCase();
        const options = Array.isArray(state.edit.facilityOptions) ? state.edit.facilityOptions : [];
        const selectedId = String(els.facility.value || state.edit.facilityId || '');
        const selectedOption = options.find((item) => String(item.id) === selectedId);
        const filtered = options.filter((item) => String(item.name || '').toLowerCase().includes(query));

        if (selectedOption && !filtered.some((item) => String(item.id) === selectedId)) {
            filtered.unshift(selectedOption);
        }

        fillSelect(
            els.facility,
            filtered,
            selectedId,
            state.edit.payload?.can_choose_facility ? text.selectFacility : ''
        );
        state.edit.facilityId = String(els.facility.value || selectedId || '');
        if (els.facilitySearchFeedback) {
            els.facilitySearchFeedback.textContent = query
                ? `${filtered.length} ${filtered.length === 1 ? 'facility' : 'facilities'} found`
                : `${options.length} ${options.length === 1 ? 'facility' : 'facilities'} available`;
        }
    }

    function ensureEditModalRoot() {
        if (!els.editModal || !document.body || els.editModal.parentElement === document.body) {
            return;
        }

        document.body.appendChild(els.editModal);
    }

    function setFieldFeedback(input, feedback, message, tone = 'neutral') {
        if (!input || !feedback) return;
        const tones = {
            neutral: ['border-slate-200', 'text-slate-500'],
            success: ['border-emerald-300', 'text-emerald-600'],
            error: ['border-rose-300', 'text-rose-600'],
            checking: ['border-sky-300', 'text-sky-600'],
        };
        input.classList.remove('border-slate-200', 'border-emerald-300', 'border-rose-300', 'border-sky-300');
        feedback.classList.remove('hidden', 'text-slate-500', 'text-emerald-600', 'text-rose-600', 'text-sky-600');
        const [borderClass, textClass] = tones[tone] || tones.neutral;
        input.classList.add(borderClass);
        feedback.classList.add(textClass);
        feedback.textContent = message || '';
        if (!message) {
            feedback.classList.add('hidden');
        }
    }

    function updateEditSaveAvailability() {
        if (!els.editSave) return;
        const allValid = state.validation.name.valid && !state.validation.name.checking
            && state.validation.email.valid && !state.validation.email.checking
            && state.validation.password.valid;
        els.editSave.disabled = state.edit.saving || state.edit.loading || !allValid;
    }

    async function runUniqueValidation(field) {
        const input = field === 'name' ? els.username : els.email;
        const feedback = field === 'name' ? els.usernameFeedback : els.emailFeedback;
        const value = String(input?.value || '').trim();
        const id = String(els.userId?.value || '0');

        if (!input || !feedback) return;

        if (value === '') {
            state.validation[field].valid = false;
            state.validation[field].checking = false;
            setFieldFeedback(input, feedback, field === 'name' ? text.usernameRequired : text.emailRequired, 'error');
            updateEditSaveAvailability();
            return;
        }

        if (field === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            state.validation.email.valid = false;
            state.validation.email.checking = false;
            setFieldFeedback(input, feedback, text.invalidEmail, 'error');
            updateEditSaveAvailability();
            return;
        }

        state.validation[field].checking = true;
        setFieldFeedback(input, feedback, 'Checking...', 'checking');
        updateEditSaveAvailability();

        try {
            const formData = new FormData();
            formData.append('_token', csrfToken());
            formData.append('field', field);
            formData.append('value', value);
            formData.append('id', id);

            const payload = await Perfectlum.postForm('/api/user-modal/validate-field', formData);
            state.validation[field].valid = !!payload.valid;
            state.validation[field].checking = false;
            setFieldFeedback(
                input,
                feedback,
                payload.message || '',
                payload.valid ? 'success' : 'error'
            );
        } catch (error) {
            state.validation[field].valid = false;
            state.validation[field].checking = false;
            setFieldFeedback(input, feedback, error.message || (field === 'name' ? text.usernameTaken : text.emailTaken), 'error');
        }

        updateEditSaveAvailability();
    }

    function queueUniqueValidation(field) {
        const validation = state.validation[field];
        if (!validation) return;
        if (validation.timer) {
            window.clearTimeout(validation.timer);
        }
        validation.timer = window.setTimeout(() => {
            runUniqueValidation(field);
        }, 300);
    }

    function validatePasswords() {
        const password = String(els.password?.value || '');
        const confirmation = String(els.passwordConfirmation?.value || '');
        const isNew = String(els.userId?.value || '0') === '0';

        state.validation.password.valid = true;

        setFieldFeedback(els.password, els.passwordFeedback, '', 'neutral');
        setFieldFeedback(els.passwordConfirmation, els.passwordConfirmationFeedback, '', 'neutral');

        if (isNew && password === '') {
            state.validation.password.valid = false;
            setFieldFeedback(els.password, els.passwordFeedback, text.passwordRequiredForNewUser, 'error');
            updateEditSaveAvailability();
            return;
        }

        if (password === '' && confirmation === '') {
            updateEditSaveAvailability();
            return;
        }

        if (confirmation === '') {
            state.validation.password.valid = false;
            setFieldFeedback(els.passwordConfirmation, els.passwordConfirmationFeedback, text.confirmPasswordRequired, 'error');
            updateEditSaveAvailability();
            return;
        }

        if (password !== confirmation) {
            state.validation.password.valid = false;
            setFieldFeedback(els.passwordConfirmation, els.passwordConfirmationFeedback, text.passwordsDoNotMatch, 'error');
            updateEditSaveAvailability();
            return;
        }

        setFieldFeedback(els.passwordConfirmation, els.passwordConfirmationFeedback, text.passwordsMatch, 'success');
        updateEditSaveAvailability();
    }

    async function openEditModal(id) {
        closeActionMenu();
        ensureEditModalRoot();
        if (els.editModal.classList.contains('hidden')) state.edit.returnFocus = document.activeElement;
        state.edit.id = id || 0;
        state.edit.payload = null;
        state.edit.loading = true;
        state.edit.saving = false;
        const requestToken = Symbol('user-editor');
        state.edit.requestToken = requestToken;

        els.editModal.classList.remove('hidden');
        els.editModal.classList.add('flex');
        els.editLoading.classList.remove('hidden');
        els.editError.classList.add('hidden');
        els.editError.textContent = '';
        els.editForm.classList.add('hidden');
        els.editSave.disabled = false;
        els.editSaveLabel.textContent = id ? text.save : text.submit;
        els.editKicker.textContent = id ? text.editUser : text.addUser;
        els.editTitle.textContent = id ? text.updateUserDetails : text.createNewUser;
        els.editClose.focus({ preventScroll: true });

        try {
            const payload = await Perfectlum.request(`/api/user-modal/${id || ''}`);
            if (state.edit.requestToken !== requestToken) return;
            state.edit.payload = payload;

            els.editKicker.textContent = payload.is_existing ? text.editUser : text.addUser;
            els.editTitle.textContent = payload.is_existing ? text.updateUserDetails : text.createNewUser;
            els.editSubtitle.textContent = payload.is_existing
                ? text.adjustUserDetails
                : text.createUserSubtitle;
            els.editSaveLabel.textContent = payload.is_existing ? text.save : text.submit;

            els.userId.value = payload.id || 0;
            els.username.value = payload.username || '';
            els.username.readOnly = !!payload.is_existing;
            els.fullname.value = payload.fullname || '';
            els.email.value = payload.email || '';
            els.password.value = '';
            els.passwordConfirmation.value = '';
            fillSelect(els.role, payload.options?.roles || [], payload.user_level, text.selectUserLevel);
            state.edit.facilityOptions = payload.options?.facilities || [];
            state.edit.facilityId = String(payload.facility_id || '');
            if (els.facilitySearchEdit) {
                els.facilitySearchEdit.value = '';
                els.facilitySearchEdit.disabled = !payload.can_choose_facility;
            }
            renderEditFacilityOptions();
            els.facility.disabled = !payload.can_choose_facility;
            els.enabled.checked = !!payload.enabled;
            state.validation.name = { valid: !!payload.is_existing || String(payload.username || '').trim() !== '', checking: false, timer: null };
            state.validation.email = { valid: String(payload.email || '').trim() !== '', checking: false, timer: null };
            state.validation.password = { valid: !!payload.is_existing };
            setFieldFeedback(els.username, els.usernameFeedback, '', 'neutral');
            setFieldFeedback(els.email, els.emailFeedback, '', 'neutral');
            setFieldFeedback(els.password, els.passwordFeedback, '', 'neutral');
            setFieldFeedback(els.passwordConfirmation, els.passwordConfirmationFeedback, '', 'neutral');
            updateEditSaveAvailability();

            els.editForm.classList.remove('hidden');
            requestAnimationFrame(() => {
                if (!els.editModal.classList.contains('hidden')) {
                    (payload.is_existing ? els.fullname : els.username)?.focus({ preventScroll: true });
                }
            });
        } catch (error) {
            if (state.edit.requestToken !== requestToken) return;
            els.editError.textContent = error.message || text.unableToLoadUserForm;
            els.editError.classList.remove('hidden');
        } finally {
            if (state.edit.requestToken === requestToken) {
                state.edit.loading = false;
                els.editLoading.classList.add('hidden');
                updateEditSaveAvailability();
            }
        }
    }

    async function saveEditModal() {
        if (state.edit.saving || state.edit.loading) return;
        state.edit.saving = true;
        els.editSave.disabled = true;
        els.editSaveLabel.textContent = text.saving;
        els.editError.classList.add('hidden');

        try {
            await runUniqueValidation('name');
            await runUniqueValidation('email');
            validatePasswords();
            if (!(state.validation.name.valid && state.validation.email.valid && state.validation.password.valid)) {
                throw new Error(text.unableToSaveUser);
            }
            const formData = new FormData();
            formData.append('_token', csrfToken());
            formData.append('id', els.userId.value || '0');
            formData.append('name', els.username.value || '');
            formData.append('fullname', els.fullname.value || '');
            formData.append('email', els.email.value || '');
            formData.append('password', els.password.value || '');
            formData.append('password_confirmation', els.passwordConfirmation.value || '');
            formData.append('user_level', els.role.value || '');
            formData.append('facility_id', els.facility.value || '');
            if (els.enabled.checked) {
                formData.append('enabled', '1');
            }

            const payload = await Perfectlum.postForm('/api/user-modal/save', formData);
            if (!payload.success) {
                throw new Error(payload.message || text.unableToSaveUser);
            }
            closeEditModal();
            reloadGrid();
        } catch (error) {
            els.editError.textContent = error.message || text.unableToSaveUser;
            els.editError.classList.remove('hidden');
        } finally {
            state.edit.saving = false;
            els.editSaveLabel.textContent = state.edit.payload?.is_existing ? text.save : text.submit;
            updateEditSaveAvailability();
        }
    }

    function closeEditModal() {
        const wasOpen = !els.editModal.classList.contains('hidden');
        state.edit.requestToken = null;
        ['name', 'email'].forEach((field) => {
            if (state.validation[field]?.timer) {
                window.clearTimeout(state.validation[field].timer);
            }
        });
        els.editModal.classList.add('hidden');
        els.editModal.classList.remove('flex');
        els.editLoading.classList.add('hidden');
        els.editError.classList.add('hidden');
        els.editError.textContent = '';
        els.editForm.classList.add('hidden');
        setFieldFeedback(els.username, els.usernameFeedback, '', 'neutral');
        setFieldFeedback(els.email, els.emailFeedback, '', 'neutral');
        setFieldFeedback(els.password, els.passwordFeedback, '', 'neutral');
        setFieldFeedback(els.passwordConfirmation, els.passwordConfirmationFeedback, '', 'neutral');
        if (els.facilitySearchEdit) {
            els.facilitySearchEdit.value = '';
            els.facilitySearchEdit.disabled = false;
        }
        if (els.facilitySearchFeedback) els.facilitySearchFeedback.textContent = '';
        state.edit.facilityOptions = [];
        state.edit.facilityId = '';
        els.editSave.disabled = false;
        els.editSaveLabel.textContent = text.save;
        if (wasOpen && state.edit.returnFocus?.isConnected) state.edit.returnFocus.focus({ preventScroll: true });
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
        els.deleteConfirm.textContent = text.deleteUser;
    }

    function cleanupUsersPage() {
        closeDropdown();
        closeActionMenu();
        closeViewModal();
        closeEditModal();
        closeDeleteModal();

        window.clearTimeout(state.view.closeTimer);
        window.clearTimeout(state.table.searchTimer);
        document.removeEventListener('click', handleUsersDocumentClick);
        [els.actionOverlay, els.viewModal, els.editModal, els.deleteModal].forEach((layer) => {
            if (layer?.parentElement === document.body) layer.remove();
        });
    }

    async function confirmDelete() {
        if (!state.deleteTarget?.id || els.deleteConfirm.disabled) return;
        els.deleteConfirm.disabled = true;
        els.deleteConfirm.textContent = text.deleting;

        try {
            const formData = new FormData();
            formData.append('_token', csrfToken());
            formData.append('id', state.deleteTarget.id);
            const payload = await Perfectlum.postForm('/delete-user', formData);
            if (!payload.success) {
                throw new Error(payload.msg || text.unableToDeleteUser);
            }
            closeDeleteModal();
            reloadGrid();
        } catch (error) {
            if (window.PerfectlumNotice?.open) {
                await window.PerfectlumNotice.open({
                    title: text.unableToDeleteUser,
                    message: error.message || text.unableToDeleteUser,
                    tone: 'error',
                    closeLabel: 'Close',
                });
            } else {
                window.alert(error.message || text.unableToDeleteUser);
            }
            els.deleteConfirm.disabled = false;
            els.deleteConfirm.textContent = text.deleteUser;
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
</script>

@include('common.navigations.footer')
