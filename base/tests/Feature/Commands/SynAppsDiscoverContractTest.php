<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->dir = base_path('synapps/modules/discover-bad');
    File::ensureDirectoryExists($this->dir);
    File::put($this->dir.'/module.json', json_encode(['contract' => 2, 'id' => 'discover_bad']));
});

afterEach(fn () => File::deleteDirectory($this->dir));

it('stops before touching composer.json when a contract 2 module is invalid', function () {
    $this->artisan('synapps:discover')
        ->expectsOutputToContain('discover_bad')
        ->assertFailed();
});
