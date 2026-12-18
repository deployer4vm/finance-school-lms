<?php

use Illuminate\Support\Facades\Route;
use SynApps\Modules\Commerce\Controllers\CheckoutController;
use SynApps\Modules\Commerce\Services\CheckoutCatalog;

Route::middleware('auth')->group(function (): void {
    Route::get('/orders', [CheckoutController::class, 'index'])->name('orders.index');
    Route::get('/orders/{publicId}', [CheckoutController::class, 'show'])->whereUuid('publicId')->name('orders.show');
    Route::post('/orders/{publicId}/cancel', [CheckoutController::class, 'cancel'])->whereUuid('publicId')->name('orders.cancel');
    Route::post('/orders/{publicId}/payment', [CheckoutController::class, 'payment'])
        ->whereUuid('publicId')->middleware('throttle:10,1')->name('orders.payment');
    Route::get('/checkout/{type}/{slug}', [CheckoutController::class, 'preview'])
        ->whereIn('type', CheckoutCatalog::TYPES)->middleware('throttle:30,1')->name('checkout.preview');
    Route::post('/checkout/{type}/{slug}', [CheckoutController::class, 'store'])
        ->whereIn('type', CheckoutCatalog::TYPES)->middleware('throttle:20,1')->name('checkout.store');
});
