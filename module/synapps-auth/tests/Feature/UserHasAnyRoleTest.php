<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminRole = Role::factory()->level(5)->create(['slug' => 'admin']);
    $this->editorRole = Role::factory()->level(8)->create(['slug' => 'editor']);
    $this->userRole = Role::factory()->level(10)->create(['slug' => 'user']);

    $this->user = User::factory()->create();
    $this->user->roles()->attach($this->editorRole);
});

it('returns true when the user has any of the pipe-separated roles', function () {
    expect($this->user->hasAnyRole('admin|editor'))->toBeTrue();
});

it('returns false when the user has none of the pipe-separated roles', function () {
    expect($this->user->hasAnyRole('admin|user'))->toBeFalse();
});

it('trims whitespace around each role in the pipe-separated list', function () {
    expect($this->user->hasAnyRole('admin | editor'))->toBeTrue();
});
