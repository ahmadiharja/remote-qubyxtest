<?php

use App\Http\Controllers\Mobile\AppController;
use App\Http\Controllers\Mobile\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('m')->name('mobile.')->group(function () {
    Route::get('/', [AppController::class, 'index'])->name('index');

    Route::get('login', [AuthController::class, 'login'])->name('login');
    Route::get('choose-platform', [AuthController::class, 'choosePlatform'])->name('choose-platform');
    Route::get('select-platform/{platform}', [AuthController::class, 'selectPlatform'])->name('select-platform');

    Route::get('dashboard', [AppController::class, 'dashboard'])->name('dashboard');
    Route::get('facilities', [AppController::class, 'facilities'])->name('facilities');
    Route::get('facilities/{id}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'facility')->name('facility-detail');
    Route::get('workgroups', [AppController::class, 'workgroups'])->name('workgroups');
    Route::get('workgroups/{id}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'workgroup')->name('workgroup-detail');
    Route::get('workstations', [AppController::class, 'workstations'])->name('workstations');
    Route::get('workstations/{id}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'workstation')->name('workstation-detail');
    Route::get('displays', [AppController::class, 'displays'])->name('displays');
    Route::get('displays/{id}', [\App\Http\Controllers\ModalNavigationController::class, 'show'])->defaults('modal_type', 'display')->name('display-detail');
    Route::get('calibration', [AppController::class, 'calibration'])->name('calibration');
    Route::get('schedule', [AppController::class, 'schedule'])->name('schedule');
    Route::get('scheduler', [AppController::class, 'scheduler'])->name('scheduler');
    Route::get('tasks', [AppController::class, 'tasks'])->name('tasks');
    Route::get('workspace', [AppController::class, 'workspace'])->name('workspace');
    Route::get('reports', [AppController::class, 'reports'])->name('reports');
    Route::get('histories', [AppController::class, 'histories'])->name('histories');
    Route::get('alerts', [AppController::class, 'alerts'])->name('alerts');
    Route::get('notifications', [AppController::class, 'notifications'])->name('notifications');
    Route::get('search', [AppController::class, 'search'])->name('search');
    Route::get('profile', [AppController::class, 'profile'])->name('profile');
    Route::get('profile/settings', [AppController::class, 'profileSettings'])->name('profile.settings');
    Route::post('profile/settings', [AppController::class, 'profileSettings']);
    Route::post('profile/remove-image', [AppController::class, 'profileRemoveImage'])->name('profile.remove-image');
    Route::get('settings', [AppController::class, 'settings'])->name('settings');
    Route::get('settings/site', [AppController::class, 'settingsSite'])->name('settings.site');
    Route::post('settings/site', [AppController::class, 'settingsSite']);
    Route::get('settings/application', [AppController::class, 'settingsApplication'])->name('settings.application');
    Route::get('settings/alerts', [AppController::class, 'settingsAlerts'])->name('settings.alerts');
});
