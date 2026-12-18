<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\LogoutController;
use VmEngine\SynAuth\Livewire\Backend\ActivityLogViewer;
use VmEngine\SynAuth\Livewire\Backend\ApiUserForm;
use VmEngine\SynAuth\Livewire\Backend\ApiUserList;
use VmEngine\SynAuth\Livewire\Backend\BlockedLoginsList;
use VmEngine\SynAuth\Livewire\Backend\LoginAttemptsList;
use VmEngine\SynAuth\Livewire\Backend\RoleCreate;
use VmEngine\SynAuth\Livewire\Backend\RoleEdit;
use VmEngine\SynAuth\Livewire\Backend\RoleList;
use VmEngine\SynAuth\Livewire\Backend\RolePermissions;
use VmEngine\SynAuth\Livewire\Backend\Settings;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Livewire\Backend\UserList;
use VmEngine\SynAuth\Livewire\Backend\UserPermissions;

/*
|--------------------------------------------------------------------------
| SynAuth Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes for the SynAuth package.
|
*/

Route::group([], function () {
    Route::get('/', function () {
        return redirect()->route(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true));
    });
    // User Management
    Route::livewire('/users', UserList::class)->name('users.index')
        ->middleware('can-access:auth.users.read');
    Route::livewire('/users/create', UserForm::class)->name('users.create')
        ->middleware('can-access:auth.users.create');
    Route::livewire('/users/{userId}/edit', UserForm::class)->name('users.edit')
        ->middleware('can-access:auth.users.update');
    Route::livewire('/users/{userId}/permissions', UserPermissions::class)
        ->name('users.permissions')
        ->middleware('can-access:auth.permissions.read');

    // API User Management
    Route::livewire('/api-users', ApiUserList::class)->name('api_users.index')
        ->middleware('can-access:auth.api_users.read');
    Route::livewire('/api-users/create', ApiUserForm::class)->name('api_users.create')
        ->middleware('can-access:auth.api_users.create');
    Route::livewire('/api-users/{userId}/edit', ApiUserForm::class)->name('api_users.edit')
        ->middleware('can-access:auth.api_users.update');

    // Role Management
    Route::livewire('/roles', RoleList::class)->name('roles.index')
        ->middleware('can-access:auth.roles.read');
    Route::livewire('/roles/create', RoleCreate::class)->name('roles.create')
        ->middleware('can-access:auth.roles.create');
    Route::livewire('/roles/{role}/edit', RoleEdit::class)->name('roles.edit')
        ->middleware('can-access:auth.roles.update');
    Route::livewire('/roles/{role}/permissions', RolePermissions::class)
        ->name('roles.permissions')
        ->middleware('can-access:auth.permissions.read');

    // Activity Log
    Route::livewire('/activity-log', ActivityLogViewer::class)->name('activity_log.index')
        ->middleware('can-access:auth.activity_log.read');

    // Login Attempts (View Only)
    Route::livewire('/login-attempts', LoginAttemptsList::class)
        ->name('login_attempts.index')
        ->middleware('can-access:auth.login_attempts.read');

    // Blocked Logins Management
    Route::livewire('/blocked-logins', BlockedLoginsList::class)
        ->name('blocked_logins.index')
        ->middleware('can-access:auth.blocked_logins.read');

    // Settings
    Route::livewire('/settings', Settings::class)->name('settings.index')
        ->middleware('can-access:auth.settings.update');

    Route::post('/logout', LogoutController::class)->name('logout');
});
