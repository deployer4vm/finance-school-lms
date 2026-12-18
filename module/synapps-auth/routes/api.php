<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\Api\AuthController;
use VmEngine\SynAuth\Http\Controllers\Api\DeviceController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| These routes are loaded by the SynAuthServiceProvider within a group
| which contains the "api" middleware group and the module's prefix.
|
| API Version: v1
| Prefix: /api/v1
|
*/

// API v1 routes
Route::group([], function () {

    // Public authentication routes (no auth required)
    // Login (initial authentication)
    Route::post('/login', [AuthController::class, 'login'])
        ->name('login')
        ->middleware(['api.client.token', 'throttle:api-login']);

    // Verify 2FA code
    Route::post('/verify-2fa', [AuthController::class, 'verify2FA'])
        ->name('verify-2fa');

    // Refresh access token
    Route::post('/refresh', [AuthController::class, 'refresh'])
        ->name('refresh');

    // Protected routes (require authentication)
    Route::middleware(['auth:sanctum', 'api.auth', 'api.token.expiry', 'throttle:api'])
        ->group(function () {

            // Authentication management routes
            // Logout (revoke current or specific device tokens)
            Route::post('/logout', [AuthController::class, 'logout'])
                ->name('logout');

            // Revoke all tokens
            Route::post('/revoke-all', [AuthController::class, 'revokeAll'])
                ->name('revoke-all');

            // Get current user
            Route::get('/me', [AuthController::class, 'me'])
                ->name('me');

            // Device management routes
            Route::prefix('devices')->group(function () {
                // List all user devices
                Route::get('/', [DeviceController::class, 'index'])
                    ->name('devices.index');

                // Revoke specific device
                Route::delete('/{deviceId}', [DeviceController::class, 'revoke'])
                    ->name('devices.revoke');
            });
        });
});
