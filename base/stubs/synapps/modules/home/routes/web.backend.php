<?php

use Illuminate\Support\Facades\Route;

Route::group([], function () {
    Route::get('/', function () {
        return redirect(backend_route(config('synapps.auth.routes.after_login')));
    });
    Route::livewire('/dashboard', 'home::dashboard')->name('dashboard');
});
