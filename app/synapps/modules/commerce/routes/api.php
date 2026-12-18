<?php

use Illuminate\Support\Facades\Route;
use SynApps\Modules\Commerce\Controllers\PaymentHubWebhookController;

Route::post('/payment-hub/events', PaymentHubWebhookController::class)
    ->middleware('throttle:120,1')->name('payment-hub.events');
