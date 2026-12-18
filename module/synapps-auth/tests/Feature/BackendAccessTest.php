<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->devRole = Role::factory()->dev()->create();
    $this->adminRole = Role::factory()->admin()->create();
    $this->userRole = Role::factory()->user()->create();
    $this->backendOnlyRole = Role::factory()->backendOnly()->create([
        'name' => 'CMS Editor',
        'slug' => 'cms-editor',
        'level' => 7,
    ]);

    $this->devUser = User::factory()->create([
        'status' => User::STATUS_ACTIVE,
        'password' => Hash::make('password'),
    ]);
    $this->devUser->roles()->attach($this->devRole);

    $this->adminUser = User::factory()->create([
        'status' => User::STATUS_ACTIVE,
        'password' => Hash::make('password'),
    ]);
    $this->adminUser->roles()->attach($this->adminRole);

    $this->regularUser = User::factory()->create([
        'status' => User::STATUS_ACTIVE,
        'password' => Hash::make('password'),
    ]);
    $this->regularUser->roles()->attach($this->userRole);
});

// Role model tests

test('dev role canAccessBackend returns true regardless of column value', function () {
    // Force the flag to false and confirm code still returns true
    $this->devRole->forceFill(['can_access_backend' => false])->save();
    $this->devRole->refresh();

    expect($this->devRole->canAccessBackend())->toBeTrue();
});

test('dev role canAccessFrontend returns true regardless of column value', function () {
    // Force the flag to false and confirm code still returns true
    $this->devRole->forceFill(['can_access_frontend' => false])->save();
    $this->devRole->refresh();

    expect($this->devRole->canAccessFrontend())->toBeTrue();
});

test('admin role canAccessBackend returns true', function () {
    expect($this->adminRole->canAccessBackend())->toBeTrue();
});

test('user role canAccessBackend returns false', function () {
    expect($this->userRole->canAccessBackend())->toBeFalse();
});

test('user role canAccessFrontend returns true', function () {
    expect($this->userRole->canAccessFrontend())->toBeTrue();
});

test('backend only role canAccessFrontend returns false', function () {
    expect($this->backendOnlyRole->canAccessFrontend())->toBeFalse();
});

test('backend only role canAccessBackend returns true', function () {
    expect($this->backendOnlyRole->canAccessBackend())->toBeTrue();
});

// User model tests

test('dev user canAccessBackend returns true', function () {
    expect($this->devUser->canAccessBackend())->toBeTrue();
});

test('admin user canAccessBackend returns true', function () {
    expect($this->adminUser->canAccessBackend())->toBeTrue();
});

test('regular user canAccessBackend returns false', function () {
    expect($this->regularUser->canAccessBackend())->toBeFalse();
});

test('regular user canAccessFrontend returns true', function () {
    expect($this->regularUser->canAccessFrontend())->toBeTrue();
});

test('user with both frontend and backend roles gets union access', function () {
    $this->regularUser->roles()->attach($this->backendOnlyRole);
    $this->regularUser->unsetRelation('roles');

    expect($this->regularUser->canAccessBackend())->toBeTrue();
    expect($this->regularUser->canAccessFrontend())->toBeTrue();
});

test('user with no roles cannot access backend or frontend', function () {
    $noRoleUser = User::factory()->create(['status' => User::STATUS_ACTIVE]);

    expect($noRoleUser->canAccessBackend())->toBeFalse();
    expect($noRoleUser->canAccessFrontend())->toBeFalse();
});
