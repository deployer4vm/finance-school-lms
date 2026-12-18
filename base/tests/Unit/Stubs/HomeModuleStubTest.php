<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

$home = fn (string $path): string => (string) file_get_contents(__DIR__.'/../../../stubs/synapps/modules/home/'.$path);

it('serves the dashboard as a Livewire page that gets the default theme layout', function () use ($home) {
    expect($home('routes/web.backend.php'))
        ->toContain("Route::livewire('/dashboard', 'home::dashboard')->name('dashboard')")
        ->not->toContain('HomeController');

    expect($home('resources/views/components/dashboard/dashboard.php'))
        ->toContain("synav()->setActiveMenu('home')")
        ->not->toContain('->layout(')
        ->not->toContain('#[Layout');

    expect($home('src/Controllers/HomeController.php'))->not->toContain('function dashboard');
});

it('keeps the home module views free of the synapps layout and its partials', function () {
    foreach (File::allFiles(__DIR__.'/../../../stubs/synapps/modules/home/resources/views') as $file) {
        expect($file->getContents())
            ->not->toContain('<x-synapps::layouts.')
            ->not->toContain("@include('synapps::components.layouts.partials");
    }
});
