<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisplaysController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\HistoriesController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\QualityAssuranceController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ScopeExplorerController;
use App\Http\Controllers\ApplicationSettingsController;
use App\Http\Controllers\TasksController;
use App\Http\Controllers\TreeController;
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\WorkgroupController;
use App\Http\Controllers\WorkstationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\FirmwareController;
use App\Http\Controllers\ReleaseWelcomeController;
use App\Http\Controllers\ProductRegistrationController;
use App\Http\Controllers\ProductWorkspaceController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
Route::get('/', [AccountController::class, 'login']);
Route::get('login/code', [\App\Http\Controllers\EmailCodeController::class,'show']);
Route::post('login/code', [\App\Http\Controllers\EmailCodeController::class,'send'])->middleware('throttle:10,1');
Route::post('login/code/verify', [\App\Http\Controllers\EmailCodeController::class,'verify'])->middleware('throttle:20,1');
Route::redirect('super-admin', 'installation');
Route::get('installation/login',[\App\Http\Controllers\RemoteAdministrationController::class,'login']);
Route::post('installation/login',[\App\Http\Controllers\RemoteAdministrationController::class,'authenticate'])->middleware('throttle:login');
Route::prefix('installation')->middleware(\App\Http\Middleware\RemoteAdministrator::class)->group(function(){
    Route::get('/',[\App\Http\Controllers\RemoteAdministrationController::class,'index']);
    Route::post('logout',[\App\Http\Controllers\RemoteAdministrationController::class,'logout']);
    foreach(['branding'=>'branding','products'=>'products','updates'=>'updates','smtp'=>'smtp','smtp/test'=>'testMail','access'=>'access','update/check'=>'stage','update/apply'=>'apply','update/rollback'=>'rollback'] as $path=>$method) {
        Route::post($path,[\App\Http\Controllers\RemoteAdministrationController::class,$method])->middleware('throttle:6,1');
    }
});
Route::get('login', [AccountController::class, 'login'])->name('login');
Route::post('login', [AccountController::class, 'login'])->middleware('throttle:login');
Route::get('login/email', [\App\Http\Controllers\EmailAuthenticationController::class, 'show'])->name('email-auth.login');
Route::post('login/email', [\App\Http\Controllers\EmailAuthenticationController::class, 'send'])->middleware('throttle:10,1');
Route::post('login/email/resend', [\App\Http\Controllers\EmailAuthenticationController::class, 'resend'])->middleware('throttle:10,1');
Route::post('login/email/verify', [\App\Http\Controllers\EmailAuthenticationController::class, 'verify'])->middleware('throttle:20,1');
Route::get('signup', [AccountController::class, 'signup']);
Route::post('create-account', [AccountController::class, 'create_account'])->middleware('throttle:login');
Route::post('check-username', [AccountController::class, 'check_username'])->middleware('throttle:20,1');
Route::post('check-email', [AccountController::class, 'check_email'])->middleware('throttle:20,1');
Route::get('forgot-password', [AccountController::class, 'forgot_password']);
Route::post('reset-password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:recovery')->name('password.email');
Route::get('logout', [AccountController::class, 'logout']);
Route::post('logout', [AccountController::class, 'logout'])->name('logout');
Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');
Route::get('choose-platform', [AccountController::class, 'choose_platform']);
Route::get('select-platform/{platform}', [AccountController::class, 'select_platform']);
Route::redirect('facilities', 'facilities-management', 301);
Route::redirect('workgroups', 'workgroups-management', 301);
Route::redirect('workstations', 'workstations-management', 301);
Route::redirect('displays', 'displays-management', 301);
Route::redirect('display-calibration', 'displays-calibration', 301);
Route::redirect('scheduler', 'displays-scheduler', 301);
Route::redirect('histories-reports', 'history-reports', 301);
Route::redirect('home', 'dashboard', 302);
// Password reset form
Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
// Handle the reset password form submission
Route::post('password/reset', [ResetPasswordController::class, 'reset'])->middleware('throttle:recovery')->name('password.update');
Route::get('/verify-user/{code}', [AccountController::class, 'activateUser'])->name('activate.user');
// Sprint 1 foundation. Disabled by default; legacy routes remain available.
Route::middleware('product.foundation')->group(function () {
    Route::get('register/{product}', [ProductRegistrationController::class, 'show'])
        ->where('product', 'perfectlum|perfectchroma')->name('product.registration');
    Route::post('register/{product}', [ProductRegistrationController::class, 'store'])
        ->where('product', 'perfectlum|perfectchroma')->middleware('throttle:login')->name('product.registration.store');
    Route::get('register/{product}/sent', [ProductRegistrationController::class, 'sent'])
        ->where('product', 'perfectlum|perfectchroma')->name('product.registration.sent');
    Route::get('register/{product}/email-code', [\App\Http\Controllers\EmailAuthenticationController::class, 'show'])
        ->where('product', 'perfectlum|perfectchroma')->name('email-auth.registration');
    Route::post('register/{product}/email-code/resend', [\App\Http\Controllers\EmailAuthenticationController::class, 'resend'])
        ->where('product', 'perfectlum|perfectchroma')->middleware('throttle:10,1');
    Route::post('register/{product}/email-code/verify', [\App\Http\Controllers\EmailAuthenticationController::class, 'verify'])
        ->where('product', 'perfectlum|perfectchroma')->middleware('throttle:20,1');
});
Route::middleware(['product.foundation', 'auth'])->group(function () {
    Route::get('account/activation/{product?}', [ProductWorkspaceController::class, 'activation'])
        ->where('product', 'perfectlum|perfectchroma')->name('product.activation');
    Route::get('workspaces', [ProductWorkspaceController::class, 'choose'])->name('product.workspaces');
    Route::get('workspaces/{product}', [ProductWorkspaceController::class, 'workspace'])
        ->where('product', 'perfectlum|perfectchroma')
        ->middleware('product.access:workspace:view')->name('product.workspace');
    Route::post('workspaces/{product}/targets/{workstation}', [\App\Http\Controllers\ChromaTargetsController::class, 'update'])
        ->where('product', 'perfectchroma')->whereNumber('workstation')
        ->middleware('product.access:remote:manage')->name('product.chroma.targets.update');
    Route::get('workspaces/{product}/tasks/{workstation}', [\App\Http\Controllers\ChromaTasksController::class, 'index'])
        ->where('product','perfectchroma')->whereNumber('workstation')
        ->middleware('product.access:workspace:view')->name('product.chroma.tasks.index');
    Route::post('workspaces/{product}/tasks/{workstation}', [\App\Http\Controllers\ChromaTasksController::class, 'store'])
        ->where('product','perfectchroma')->whereNumber('workstation')
        ->middleware('product.access:remote:manage')->name('product.chroma.tasks.store');
    Route::post('workspaces/{product}/tasks/{workstation}/{task}', [\App\Http\Controllers\ChromaTasksController::class, 'update'])
        ->where('product','perfectchroma')->whereNumber(['workstation','task'])
        ->middleware('product.access:remote:manage')->name('product.chroma.tasks.update');
    Route::get('workspaces/{product}/reports/export', [\App\Http\Controllers\ChromaReportsController::class, 'export'])
        ->where('product','perfectchroma')->middleware('product.access:workspace:view')->name('product.chroma.reports.export');
    Route::get('workspaces/{product}/reports/{history}', [\App\Http\Controllers\ChromaReportsController::class, 'show'])
        ->where('product','perfectchroma')->whereNumber('history')->middleware('product.access:workspace:view')->name('product.chroma.reports.show');
    Route::get('workspaces/{product}/reports/{history}/pdf', [\App\Http\Controllers\ChromaReportsController::class, 'pdf'])
        ->where('product','perfectchroma')->whereNumber('history')->middleware('product.access:workspace:view')->name('product.chroma.reports.pdf');
});
  //Route::get('/verify-user/{code}', 'Auth\RegisterController@activateUser')->name('activate.user');
  //Resend
  //Route::get('/auth/resend', 'Auth\LoginController@resend');
  //Route::post('/auth/re-activation', 'Auth\RegisterController@reauthenticated');
  // Notification mail
  //Route::get('/email/notification', 'Auth\RegisterController@RegisterEmailNotification');
Route::group(['middleware' => ['auth', \App\Http\Middleware\InvalidateLiveRevision::class]], function(){
    Route::get('api/live-revision', \App\Http\Controllers\LiveRefreshController::class)->middleware('throttle:30,1')->name('live-revision');
    Route::get('assets/{section?}', [\App\Http\Controllers\DisplayAssetsController::class, 'index'])->where('section','inventory|lifecycle|planning|reports')->name('assets.index');
    Route::get('asset-records/{id}', [\App\Http\Controllers\DisplayAssetsController::class, 'show'])->whereNumber('id')->name('assets.show');
    Route::patch('asset-records/{id}', [\App\Http\Controllers\DisplayAssetsController::class, 'update'])->whereNumber('id')->middleware('throttle:30,1')->name('assets.update');
    Route::get('asset-tables/{section}/export', [\App\Http\Controllers\DisplayAssetsController::class, 'export'])->where('section','inventory|lifecycle|planning|reports')->middleware('throttle:12,1')->name('assets.export');
    Route::get('table-workspace/{table}/export', [\App\Http\Controllers\TableWorkspaceController::class, 'export'])->where('table', '[a-z-]+')->middleware('throttle:12,1')->name('table-workspace.export');
    Route::get('qa-mode', fn () => redirect()->route('operations.policies', ['kind'=>'qa']))->name('qa.mode');
    Route::post('qa-mode', fn () => abort(410, 'Quality tools are available together. The mode switch has been retired.'))->name('qa.mode.update');
    Route::get('policies/native-library', [\App\Http\Controllers\Operations\NativePolicyLibraryController::class, 'index'])->name('operations.policies.library');
    Route::post('policies/native-library', [\App\Http\Controllers\Operations\NativePolicyLibraryController::class, 'store'])->name('operations.policies.library.store');
    Route::get('policies/display-programs', [\App\Http\Controllers\Operations\NativeDisplayProgramController::class, 'index'])->name('operations.programs');
    Route::get('policies/assignments', [\App\Http\Controllers\Operations\NativeDisplayProgramController::class, 'assignments'])->name('operations.programs.assignments');
    Route::post('policies/display-programs/publish', [\App\Http\Controllers\Operations\NativeDisplayProgramController::class, 'publish'])->name('operations.programs.publish');
    Route::post('policies/display-programs/preview', [\App\Http\Controllers\Operations\NativeDisplayProgramController::class, 'preview'])->name('operations.programs.preview');
    Route::post('policies/display-programs/apply', [\App\Http\Controllers\Operations\NativeDisplayProgramController::class, 'apply'])->name('operations.programs.apply');
    Route::get('qa-overview', [\App\Http\Controllers\Operations\OverviewController::class, 'index'])->name('operations.overview');
    Route::get('policies', [\App\Http\Controllers\Operations\NativePolicyController::class, 'index'])->name('operations.policies');
    Route::post('policies', [\App\Http\Controllers\Operations\NativePolicyController::class, 'create'])->name('operations.policies.create');
    Route::get('policies/catalog', [\App\Http\Controllers\Operations\NativePolicyController::class, 'catalog'])->name('operations.policies.catalog');
    Route::get('policies/reference-workstations', [\App\Http\Controllers\Operations\NativePolicyController::class, 'referenceWorkstations'])->name('operations.policies.reference-workstations');
    Route::post('policies/qa-tasks/{id}/nextdate', [\App\Http\Controllers\Operations\NativePolicyController::class, 'qaNextdate'])->where('id', '[1-9][0-9]{0,17}')->name('operations.policies.qa-nextdate');
    Route::post('policies/assignments/{id}/delete', [\App\Http\Controllers\Operations\NativePolicyController::class, 'unassign'])->where('id', '[1-9][0-9]{0,17}')->name('operations.policies.unassign');
    Route::post('policies/{id}/revision', [\App\Http\Controllers\Operations\NativePolicyController::class, 'revision'])->where('id', '[1-9][0-9]{0,17}')->name('operations.policies.revision');
    Route::post('policies/{id}/duplicate', [\App\Http\Controllers\Operations\NativePolicyController::class, 'duplicate'])->where('id', '[1-9][0-9]{0,17}')->name('operations.policies.duplicate');
    Route::post('policies/{id}/archive', [\App\Http\Controllers\Operations\NativePolicyController::class, 'archive'])->where('id', '[1-9][0-9]{0,17}')->name('operations.policies.archive');
    Route::post('policies/{id}/restore/{version}', [\App\Http\Controllers\Operations\NativePolicyController::class, 'restore'])->where('id', '[1-9][0-9]{0,17}')->where('version', '[1-9][0-9]{0,17}')->name('operations.policies.restore');
    Route::get('policies/{id}/impact', [\App\Http\Controllers\Operations\NativePolicyController::class, 'impact'])->where('id', '[1-9][0-9]{0,17}')->name('operations.policies.impact');
    Route::post('policies/{id}/assign', [\App\Http\Controllers\Operations\NativePolicyController::class, 'assign'])->where('id', '[1-9][0-9]{0,17}')->name('operations.policies.assign');
    Route::post('policies/{id}/reapply', [\App\Http\Controllers\Operations\NativePolicyController::class, 'reapply'])->where('id', '[1-9][0-9]{0,17}')->name('operations.policies.reapply');
    Route::get('remote-actions', [\App\Http\Controllers\Operations\RemoteActionController::class, 'index'])->name('operations.remote-actions');
    Route::post('remote-actions', [\App\Http\Controllers\Operations\RemoteActionController::class, 'create'])->name('operations.remote-actions.create');
    Route::post('remote-actions/{id}/cancel', [\App\Http\Controllers\Operations\RemoteActionController::class, 'cancel'])->whereNumber('id')->name('operations.remote-actions.cancel');
    Route::post('remote-actions/{id}/close-unconfirmed', [\App\Http\Controllers\Operations\RemoteActionController::class, 'closeUnconfirmed'])->whereNumber('id')->name('operations.remote-actions.close-unconfirmed');
    Route::get('incidents', [\App\Http\Controllers\Operations\IncidentController::class, 'index'])->name('operations.incidents');
    Route::get('incidents/events/export', [\App\Http\Controllers\Operations\IncidentController::class, 'exportEvents'])->name('operations.incidents.events.export');
    Route::post('incidents/refresh', [\App\Http\Controllers\Operations\IncidentController::class, 'refresh'])->name('operations.incidents.refresh');
    Route::post('incidents/{id}/acknowledge', [\App\Http\Controllers\Operations\IncidentController::class, 'acknowledge'])->whereNumber('id')->name('operations.incidents.acknowledge');
    Route::post('incidents/{id}/resolve', [\App\Http\Controllers\Operations\IncidentController::class, 'resolve'])->whereNumber('id')->name('operations.incidents.resolve');
    Route::get('my-dashboard', [\App\Http\Controllers\Operations\InsightsController::class, 'index'])->name('operations.my-dashboard');
    Route::get('my-dashboard/export', [\App\Http\Controllers\Operations\InsightsController::class, 'export'])->name('operations.my-dashboard.export');
    Route::post('my-dashboard/widgets', [\App\Http\Controllers\Operations\InsightsController::class, 'widgets'])->name('operations.my-dashboard.widgets');
    Route::get('my-dashboard/widgets/{id}/detail', [\App\Http\Controllers\Operations\InsightsController::class, 'detail'])->name('operations.my-dashboard.widget-detail');
    Route::get('insights', [\App\Http\Controllers\Operations\InsightsController::class, 'legacyIndex'])->name('operations.insights');
    Route::get('insights/export', [\App\Http\Controllers\Operations\InsightsController::class, 'export'])->name('operations.insights.export');
    Route::post('insights/widgets', [\App\Http\Controllers\Operations\InsightsController::class, 'widgets'])->name('operations.insights.widgets');
    Route::get('organization-info', [\App\Http\Controllers\Operations\OrganizationInfoController::class, 'index'])->name('organization.info');
    // Keep old bookmarks useful; the desktop client is configured in Organization Info.
    Route::redirect('agent-setup', 'organization-info')->name('operations.agent-setup');
    Route::post('update-sidebar', [DashboardController::class, 'update_sidebar']);
    Route::post('session/heartbeat', [AccountController::class, 'heartbeat']);
  Route::get('dashboard', [DashboardController::class, 'dashboard']);
  Route::post('release-welcome/dismiss', [ReleaseWelcomeController::class, 'dismiss'])->name('release-welcome.dismiss');
  Route::get('partials/hierarchy-modal', [DashboardController::class, 'hierarchy_modal_partial']);
  Route::get('search', [DashboardController::class, 'search']);
  Route::get('d-fail', fn (\Illuminate\Http\Request $request) => redirect()->route('displays.management', array_merge($request->query(), ['type'=>'failed'])));
  Route::get('d-ok', fn (\Illuminate\Http\Request $request) => redirect()->route('displays.management', array_merge($request->query(), ['type'=>'ok'])));
  Route::get('due-tasks', [DashboardController::class, 'due_tasks']);
  Route::get('client-monitor', [DashboardController::class, 'client_monitor']);
  Route::get('api/due-tasks', [DashboardController::class, 'api_due_tasks']);
  Route::get('api/client-monitor', [DashboardController::class, 'api_client_monitor']);
  Route::get('api/displays-failed', [DashboardController::class, 'api_displays_failed']);
  Route::get('api/latest-performed', [DashboardController::class, 'api_latest_performed']);
  Route::get('api/connection-watchlist', [DashboardController::class, 'api_connection_watchlist']);
  // Grid.js API endpoints for sidebar pages
  Route::get('api/displays',      [DashboardController::class, 'api_displays']);
  Route::get('api/workstations',  [DashboardController::class, 'api_workstations']);
  Route::get('api/workstation-modal/{id}', [WorkstationController::class, 'api_workstation_modal']);
  Route::get('api/workstation-modal/{id}/move-options', [WorkstationController::class, 'workstation_move_options']);
  Route::get('api/workstation-modal/workgroups/{facilityId}', [WorkstationController::class, 'workstation_move_workgroups']);
  Route::post('api/workstation-modal/{id}/move', [WorkstationController::class, 'move_workstation_modal']);
  Route::get('api/workgroup-modal/{id}', [WorkgroupController::class, 'api_workgroup_modal']);
  Route::post('api/workgroup-modal/{id}/save', [WorkgroupController::class, 'save_workgroup_modal']);
  Route::get('api/workgroups',    [DashboardController::class, 'api_workgroups']);
  Route::get('api/histories',     [DashboardController::class, 'api_histories']);
  Route::get('api/tasks',         [DashboardController::class, 'api_tasks']);
  Route::get('api/task-information/{kind}/{id}', [\App\Http\Controllers\TaskInformationController::class, 'show'])->whereNumber('id');
  Route::get('api/calibration-tasks', [DashboardController::class, 'api_calibration_tasks']);
  Route::get('api/alerts',        [DashboardController::class, 'api_alerts']);
  Route::post('api/alerts/{id}/toggle', [DashboardController::class, 'api_alerts_toggle']);
  Route::get('api/notifications', [NotificationController::class, 'index']);
  Route::post('api/notifications/read-all', [NotificationController::class, 'readAll']);
  Route::post('api/notifications/{id}/read', [NotificationController::class, 'read']);
  Route::get('api/global-search', [DashboardController::class, 'api_global_search']);
  Route::get('notifications', [NotificationController::class, 'page']);
  Route::get('api/facilities',    [DashboardController::class, 'api_facilities']);
  Route::get('api/display-modal/{id}/move-options', [DisplaysController::class, 'display_move_options']);
  Route::get('api/display-modal/workgroups/{facilityId}', [DisplaysController::class, 'display_move_workgroups']);
  Route::get('api/display-modal/workstations/{workgroupId}', [DisplaysController::class, 'display_move_workstations']);
  Route::get('api/display-modal/{id}/edit', [DisplaysController::class, 'edit_display_modal']);
  Route::post('api/display-modal/{id}/move', [DisplaysController::class, 'move_display_modal']);
  Route::post('api/display-modal/{id}/quick-calibrate', [DisplaysController::class, 'quick_calibrate_display']);
  Route::get('api/display-modal/{id}', [DisplaysController::class, 'api_display_modal']);
  Route::post('api/display-modal/{id}/save', [DisplaysController::class, 'save_display_modal']);
  Route::get('firmware/{model}/{filename}', [FirmwareController::class, 'download'])->name('firmware.download');
  Route::post('create-build', [UpdateController::class, 'create_build'])->middleware('throttle:build');
  Route::get('load-tree/{WORKSTATION}/{LEAF}', [TreeController::class, 'load_tree']);
  Route::post('load-tree/{WORKSTATION}/{LEAF}', [TreeController::class, 'load_tree']);
  Route::get('workstations/{id}', [\App\Http\Controllers\WorkstationWorkspaceController::class, 'show'])
      ->whereNumber('id')->name('lum.workstation.show');
  Route::get('displays/{id}', [\App\Http\Controllers\DisplayWorkspaceController::class, 'show'])
      ->whereNumber('id')->name('lum.display.show');
  Route::match(['get', 'post'], 'displays-management', [DisplaysController::class, 'displays'])->name('displays.management');
  Route::post('displaysettings/{id}', [DisplaysController::class, 'load_display_settings']);
  Route::post('displaysettings/save/{id}', [DisplaysController::class, 'save_display_settings']);
  Route::get('displaysettings/luminance', [\App\Http\Controllers\DisplayAlertSettingsController::class, 'index']);
  Route::get('displaysettings/luminance/{id}', [\App\Http\Controllers\DisplayAlertSettingsController::class, 'show']);
  Route::post('displaysettings/luminance/{id}', [\App\Http\Controllers\DisplayAlertSettingsController::class, 'save']);
  Route::post('displaysettings/save/finance/{id}', [DisplaysController::class, 'save_display_fn']);
  Route::match(['get', 'post'], 'displays-calibration', [DisplaysController::class, 'display_calibration'])->name('displays.calibration');
  Route::post('create-task', [TasksController::class, 'edit_task']);
  Route::post('edit-task', [TasksController::class, 'edit_task']);
  Route::post('update-task', [TasksController::class, 'update_task']);
  Route::post('delete-task', [TasksController::class, 'delete_task']);
  Route::post('delete-display', [DisplaysController::class, 'delete_display']);
  Route::post('fetch-groups', [DisplaysController::class, 'fetch_workgroups']);
  Route::post('fetch-workstations', [DisplaysController::class, 'fetch_workstations']);
  Route::post('fetch-displays', [DisplaysController::class, 'fetch_displays']);
  Route::post('fetch-displays-checklist', [DisplaysController::class, 'fetch_displays_checklist']);
  Route::get('display-settings/{ID}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'display')->defaults('modal_tab', 'settings');
  Route::post('display-settings/{ID}', [DisplaysController::class, 'display_settings']);
  Route::post('fetch-data-settings', [DisplaysController::class, 'fetch_data_settings']);
  Route::get('site-settings', [SettingsController::class, 'site_settings']);
  Route::post('site-settings', [SettingsController::class, 'site_settings']);
    Route::get('subscription', [SettingsController::class, 'subscription']);
  Route::post('subscription', [SettingsController::class, 'subscription']);
  Route::get('profile-settings', [SettingsController::class, 'profile_settings']);
  Route::post('profile-settings', [SettingsController::class, 'profile_settings']);
  Route::post('remove-image', [SettingsController::class, 'remove_image']);
  Route::get('alert-settings', [SettingsController::class, 'alert_settings']);
  Route::post('alert-settings', [SettingsController::class, 'alert_settings']);
  Route::get('scope-explorer', [ScopeExplorerController::class, 'index'])->name('organization.hierarchy');
  Route::get('api/scope-explorer/facilities', [ScopeExplorerController::class, 'facilities']);
  Route::get('api/scope-explorer/{type}/{id}/children', [ScopeExplorerController::class, 'children']);
  Route::get('build-version', [SettingsController::class, 'build_version']);
  Route::post('build-version', [SettingsController::class, 'build_version']);
  Route::post('sendtestmail', [SettingsController::class, 'sendTestEmail']);
  //Route::post('alert-store', [SettingsController::class, 'alert_store']);
  Route::post('alert-form', [SettingsController::class, 'form']);
  Route::post('delete-alert', [SettingsController::class, 'delete_alert']);
  Route::post('errorlimit-update', [SettingsController::class, 'errorlimit_update']);
  Route::post('errorsmtp-update', [SettingsController::class, 'errorsmtp_update']);
  Route::post('update-alert', [SettingsController::class, 'update_alert']);
  Route::get('application-settings/{ID}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'workstation')->defaults('modal_tab', 'edit');
  Route::get('global-settings', [SettingsController::class, 'global_settings']);
  Route::get('app-settings/conflicts', [ApplicationSettingsController::class, 'preferenceConflictIndex']);
  Route::get('app-settings/conflicts/{id}', [ApplicationSettingsController::class, 'preferenceConflicts']);
  Route::post('app-settings/conflicts/{id}/{conflict}', [ApplicationSettingsController::class, 'resolvePreferenceConflict'])->whereNumber('conflict');
  Route::get('app-settings/{ID}', [ApplicationSettingsController::class, 'app_settings']);
  Route::get('app-settings/get/categories', [ApplicationSettingsController::class, 'getCategories']);
  Route::post('app-settings/save/app/{id}', [ApplicationSettingsController::class, 'saveapp']);
  Route::post('app-settings/save/location/{id}', [ApplicationSettingsController::class, 'savelocation']);
  Route::post('app-settings/save/dc/{id}', [ApplicationSettingsController::class, 'savedc']);
  Route::post('app-settings/save/qa/{id}', [ApplicationSettingsController::class, 'saveqa']);
  Route::get('facility-info', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'facility');
  Route::post('facility-info', [FacilityController::class, 'facility_information']);
  Route::get('facility-info/{ID}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'facility');
  Route::post('facility-info/{ID}', [FacilityController::class, 'facility_information']);
  Route::post('fetch-description', [FacilityController::class, 'fetch_description'] );
  Route::post('fetch-location', [FacilityController::class, 'fetch_location']);
  Route::post('fetch-timezone', [FacilityController::class, 'fetch_timezone']);
  Route::match(['get', 'post'], 'facilities-management', [FacilityController::class, 'facilities_management'])->name('facilities.management');
  Route::post('facility-form', [FacilityController::class, 'form']);
  Route::post('delete-facility', [FacilityController::class, 'delete']);
  Route::get('api/facility-modal/{id}', [FacilityController::class, 'api_facility_modal']);
  Route::post('api/facility-modal/{id}/save', [FacilityController::class, 'save_facility_modal']);
  Route::match(['get', 'post'], 'workgroups-management', [WorkgroupController::class, 'workgroups'])->name('workgroups.management');
  Route::post('workgroup-form', [WorkgroupController::class, 'form']);
  Route::post('delete-workgroup', [WorkgroupController::class, 'delete_workgroup']);
  Route::get('workgroups-info/{ID}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'workgroup');
  Route::match(['get', 'post'], 'workstations-management', [WorkstationController::class, 'workstations'])->name('workstations.management');
  Route::post('workstation-form', [WorkstationController::class, 'form']);
  Route::post('delete-workstation', [WorkstationController::class, 'delete_workstation']);
  Route::get('workstations-info/{ID}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'workstation');
  Route::match(['get', 'post'], 'displays-scheduler', [QualityAssuranceController::class, 'quality_assuarance'])->name('displays.scheduler');
  Route::post('fetch-groups2', [QualityAssuranceController::class, 'fetch_workgroups2']);
  Route::post('fetch-workstations2', [QualityAssuranceController::class, 'fetch_workstations2']);
  Route::post('fetch-displays-checklist2', [QualityAssuranceController::class, 'fetch_displays_checklist2']);
  Route::get('/calendar/events', [CalendarController::class, 'events']);
  Route::get('histories/{ID}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'history');
  Route::match(['get','post'], 'histories/{ID}/preview', [HistoriesController::class, 'print_preview']);
  Route::get('api/history-modal/{id}', [HistoriesController::class, 'api_history_modal']);
  Route::get('/graph/spect/{history_id}/{step_id}/{graph_id}', [ExportController::class, 'generateSpectralGraph']);
  Route::get('/graph/image/{history_id}/{step_id}/{graph_id}', [ExportController::class, 'convertGraphToImage']);
  Route::match(['get', 'post'], 'history-reports', [HistoriesController::class, 'histories'])->name('history.reports');
  Route::get('api/histories/filter-options', [HistoriesController::class, 'filterOptions']);
  Route::post('histories/export/pdf', [ExportController::class, 'exportPDF']);
  Route::get('reports/display-calibration', [ReportsController::class, 'exportDisplayCalibration']);
  Route::get('reports/displays', [ReportsController::class, 'exportDisplays']);
  Route::get('reports/all-tasks', [ReportsController::class, 'exportAllTasks']);
  Route::get('reports/histories-reports', [ReportsController::class, 'exportHistoriesReports']);
  Route::get('reports/workgroups', [ReportsController::class, 'exportWorkgroups']);
  Route::get('reports/workstations', [ReportsController::class, 'exportWorkstations']);
  Route::get('users-management', [UsersController::class, 'users_management']);
  Route::post('users-management', [UsersController::class, 'users_management']);
  Route::get('users-list', [UsersController::class, 'users_list']);
  Route::get('api/user-modal/{id?}', [UsersController::class, 'user_modal_json']);
  Route::post('api/user-modal/validate-field', [UsersController::class, 'validate_modal_field']);
  Route::post('api/user-modal/save', [UsersController::class, 'save_modal']);
  Route::post('user-form', [UsersController::class, 'user_form']);
  Route::post('delete-user', [UsersController::class, 'delete']);
  Route::post('update-user', [UsersController::class, 'update_user']);
});
