<?php

declare(strict_types=1);

use Database\Seeders\PilotAccountsSeeder;
use Illuminate\Support\Facades\DB;

it('refuses pilot account seeding outside the isolated pilot environment', function () {
    expect(fn () => (new PilotAccountsSeeder)->run())->toThrow(RuntimeException::class, 'environment pilot');
    $this->assertDatabaseCount('users', 0);
});

it('refuses seeding the application database even if the environment name is pilot', function () {
    $original = app()->environment();
    app()->instance('env', 'pilot');
    try {
        expect(fn () => (new PilotAccountsSeeder)->run())->toThrow(RuntimeException::class, 'terisolasi');
    } finally {
        app()->instance('env', $original);
    }
    $this->assertDatabaseCount('users', 0);
});
