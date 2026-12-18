<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

it('creates a dev user when none exists', function () {
    $this->artisan('synauth:dev-user')
        ->expectsQuestion('Dev user name', 'Developer')
        ->expectsQuestion('Dev user email', 'dev@example.test')
        ->expectsQuestion('Dev user username', 'vmdev')
        ->expectsQuestion('Dev user password', 'Sm0keTest!234')
        ->expectsQuestion('Confirm dev user password', 'Sm0keTest!234')
        ->assertExitCode(0);

    $devUser = User::where('email', 'dev@example.test')->first();
    expect($devUser)->not->toBeNull()
        ->and($devUser->roles()->where('slug', 'dev')->exists())->toBeTrue();
});

it('rejects a mismatched password confirmation', function () {
    $this->artisan('synauth:dev-user')
        ->expectsQuestion('Dev user name', 'Developer')
        ->expectsQuestion('Dev user email', 'dev@example.test')
        ->expectsQuestion('Dev user username', 'vmdev')
        ->expectsQuestion('Dev user password', 'Sm0keTest!234')
        ->expectsQuestion('Confirm dev user password', 'Different!234')
        ->expectsOutputToContain('Password confirmation does not match')
        ->assertExitCode(1);

    expect(User::where('email', 'dev@example.test')->exists())->toBeFalse();
});

it('prefills and updates the existing dev user, keeping the password when left blank', function () {
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $devUser = User::factory()->create([
        'name' => 'Old Name',
        'email' => 'old@example.test',
        'username' => 'olddev',
        'password' => 'Old-Passw0rd!',
    ]);
    $devUser->roles()->attach($devRole->id);
    $originalPassword = $devUser->password;

    $this->artisan('synauth:dev-user')
        ->expectsQuestion('Dev user name', 'New Name')
        ->expectsQuestion('Dev user email', 'new@example.test')
        ->expectsQuestion('Dev user username', 'newdev')
        ->expectsQuestion('Dev user password (leave blank to keep current)', '')
        ->assertExitCode(0);

    $devUser->refresh();
    expect($devUser->name)->toBe('New Name')
        ->and($devUser->email)->toBe('new@example.test')
        ->and($devUser->username)->toBe('newdev')
        ->and($devUser->password)->toBe($originalPassword)
        ->and(User::count())->toBe(1);
});

it('updates the dev user password when a confirmed new one is given', function () {
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $devUser = User::factory()->create([
        'name' => 'Old Name',
        'email' => 'old@example.test',
        'username' => 'olddev',
        'password' => 'Old-Passw0rd!',
    ]);
    $devUser->roles()->attach($devRole->id);
    $originalPassword = $devUser->password;

    $this->artisan('synauth:dev-user')
        ->expectsQuestion('Dev user name', 'Old Name')
        ->expectsQuestion('Dev user email', 'old@example.test')
        ->expectsQuestion('Dev user username', 'olddev')
        ->expectsQuestion('Dev user password (leave blank to keep current)', 'N3w-Passw0rd!')
        ->expectsQuestion('Confirm dev user password', 'N3w-Passw0rd!')
        ->assertExitCode(0);

    $devUser->refresh();
    expect($devUser->password)->not->toBe($originalPassword);
});
