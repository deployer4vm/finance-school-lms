<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->paginationPath = base_path('resources/views/vendor/livewire');
    $this->themePaths = [
        'default' => synapps_path('resources/themes/default'),
        'application' => synapps_path('resources/themes/application'),
    ];
    // Only remove theme directories this test created; never wipe a fixture another test owns.
    $this->themeExisted = array_map('is_dir', $this->themePaths);
    File::deleteDirectory($this->paginationPath);
});

afterEach(function () {
    File::deleteDirectory($this->paginationPath);

    foreach ($this->themePaths as $theme => $path) {
        if (! $this->themeExisted[$theme]) {
            File::deleteDirectory($path);
        }
    }
});

it('publishes the Livewire pagination views together with the default theme', function () {
    $this->artisan('synapps:copy-themes', ['theme' => ['default']])->assertSuccessful();

    foreach (['tailwind', 'simple-tailwind', 'bootstrap', 'simple-bootstrap'] as $view) {
        expect("{$this->paginationPath}/{$view}.blade.php")->toBeFile();
    }
});

it('keeps pagination views the project already customised unless --force is given', function () {
    File::ensureDirectoryExists($this->paginationPath);
    File::put("{$this->paginationPath}/tailwind.blade.php", 'customised');

    $this->artisan('synapps:copy-themes', ['theme' => ['default']])->assertSuccessful();

    expect(File::get("{$this->paginationPath}/tailwind.blade.php"))->toBe('customised')
        ->and("{$this->paginationPath}/simple-tailwind.blade.php")->toBeFile();

    $this->artisan('synapps:copy-themes', ['theme' => ['default'], '--force' => true])->assertSuccessful();

    expect(File::get("{$this->paginationPath}/tailwind.blade.php"))->not->toBe('customised');
});

it('does not publish pagination views for other themes', function () {
    $this->artisan('synapps:copy-themes', ['theme' => ['application']])->assertSuccessful();

    expect($this->paginationPath)->not->toBeDirectory();
});
