<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynFallback\Livewire\Backend\FallbackRouteForm;
use VmEngine\SynFallback\Livewire\Backend\FallbackRouteList;

Route::group([], function (): void {
    Route::get('/', FallbackRouteList::class)->name('index')
        ->middleware('has-role:dev');

    Route::get('/form/{id?}', FallbackRouteForm::class)->name('form')
        ->middleware('has-role:dev');
});
