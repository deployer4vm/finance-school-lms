<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\UserList;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->devRole = Role::factory()->dev()->create();

    $this->adminRole = Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'users')->fullCrud())
        ->level(5)
        ->create(['slug' => 'admin']);

    $this->modRole = Role::factory()->level(8)->create(['slug' => 'moderator']);

    $this->userRole = Role::factory()->level(10)->create(['slug' => 'user']);

    $this->devUser = User::factory()->create();
    $this->devUser->roles()->attach($this->devRole);

    $this->adminUser = User::factory()->create();
    $this->adminUser->roles()->attach($this->adminRole);

    cache()->forget('auth.roles.list');
});

it('excludes higher-privilege roles from the filter dropdown for a non-dev actor', function () {
    $this->actingAs($this->adminUser);

    $component = Livewire::test(UserList::class);

    $roleIds = $component->viewData('roles')->pluck('id')->all();

    expect($roleIds)->not->toContain($this->devRole->id)
        ->and($roleIds)->toContain($this->adminRole->id)
        ->and($roleIds)->toContain($this->modRole->id)
        ->and($roleIds)->toContain($this->userRole->id);
});

it('includes every role in the filter dropdown for a dev actor', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class);

    $roleIds = $component->viewData('roles')->pluck('id')->all();

    expect($roleIds)->toContain($this->devRole->id)
        ->and($roleIds)->toContain($this->adminRole->id)
        ->and($roleIds)->toContain($this->modRole->id)
        ->and($roleIds)->toContain($this->userRole->id);
});

it('resets filterRole to null when set to a role above the actor\'s privilege level', function () {
    $this->actingAs($this->adminUser);

    $component = Livewire::test(UserList::class)
        ->set('filterRole', $this->devRole->id);

    $component->assertSet('filterRole', null);
});

it('keeps filterRole when set to an allowed role', function () {
    $this->actingAs($this->adminUser);

    $component = Livewire::test(UserList::class)
        ->set('filterRole', $this->modRole->id);

    $component->assertSet('filterRole', $this->modRole->id);
});

it('still hides higher-privilege users from a non-dev actor after a subsequent request', function () {
    $this->actingAs($this->adminUser);

    $component = Livewire::test(UserList::class)
        ->call('sortBy', 'name');

    $userIds = $component->users->pluck('id')->all();

    expect($userIds)->not->toContain($this->devUser->id)
        ->and($userIds)->toContain($this->adminUser->id);
});

it('falls back to a safe sort field instead of using an unrecognized sortField value', function () {
    $this->actingAs($this->adminUser);

    DB::enableQueryLog();

    $component = Livewire::test(UserList::class)
        ->set('sortField', 'id`) UNION SELECT password,2,3 FROM users-- -');

    $component->users;

    $usersQuery = collect(DB::getQueryLog())
        ->pluck('query')
        ->last(fn (string $query) => str_contains($query, 'from "users"') && str_contains($query, 'order by'));

    expect($usersQuery)->toContain('order by "id" desc')
        ->and($usersQuery)->not->toContain('UNION SELECT');
});
