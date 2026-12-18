<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\UserList;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

it('canEditUserPermissions reflects UserPermissionService authorization', function () {
    $devRole = Role::factory()->dev()->create();
    $dev = User::factory()->create();
    $dev->roles()->attach($devRole);

    $userRole = Role::factory()->level(10)->create(['slug' => 'user']);
    $target = User::factory()->create();
    $target->roles()->attach($userRole);

    $this->actingAs($dev, 'web');

    $component = Livewire::test(UserList::class);

    expect($component->instance()->canEditUserPermissions($target))->toBeTrue();
});
