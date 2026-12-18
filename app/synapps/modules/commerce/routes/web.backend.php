<?php

use Illuminate\Support\Facades\Route;
use SynApps\Modules\Commerce\Controllers\CommerceAdminController;
use SynApps\Modules\Commerce\Controllers\VoucherController;

Route::get('/offers', [CommerceAdminController::class, 'catalog'])->name('offers.index');
Route::post('/offers', [CommerceAdminController::class, 'saveOffer'])->name('offers.store');
Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
Route::post('/vouchers/{voucherId}/disable', [VoucherController::class, 'disable'])->whereNumber('voucherId')->name('vouchers.disable');
Route::post('/plans', [CommerceAdminController::class, 'savePlan'])->name('plans.store');
Route::get('/orders', [CommerceAdminController::class, 'orders'])->name('orders.index');
Route::post('/orders/{publicId}/confirm', [CommerceAdminController::class, 'confirm'])->whereUuid('publicId')->name('orders.confirm');
Route::post('/orders/{publicId}/refund', [CommerceAdminController::class, 'refund'])->whereUuid('publicId')->name('orders.refund');
