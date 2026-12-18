<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Livewire\TwoFactorSettings;

/*
|--------------------------------------------------------------------------
| SynAuth Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes for the SynAuth package.
|
*/

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::livewire('/settings/two-factor', TwoFactorSettings::class)->name('settings.two-factor');
});
