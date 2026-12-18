<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\RolePermissions;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

it('preserves an existing row condition when the admin resaves permissions via the checkbox grid', function () {
    $devRole = Role::factory()->dev()->create();
    $dev = User::factory()->create();
    $dev->roles()->attach($devRole);

    $role = Role::factory()->level(10)->create(['slug' => 'user']);
    RolePermission::factory()->forRole($role)->forModule('blog', 'posts')->withActions(['update'])
        ->withCondition(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'])
        ->create();

    Livewire::actingAs($dev)
        ->test(RolePermissions::class, ['role' => $role])
        ->call('save', [
            'blog.posts' => ['create' => false, 'read' => true, 'update' => true, 'delete' => false],
        ]);

    $permission = RolePermission::where('role_id', $role->id)->where('feature_slug', 'posts')->first();

    // The 'read' grant is new — asserting it actually saved rules out the save()
    // silently rolling back (its try/catch would otherwise mask a failed insert
    // and leave the pre-existing row, with its original condition, untouched).
    expect($permission->can_read)->toBeTrue()
        ->and($permission->condition)->toBe(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id']);
});
