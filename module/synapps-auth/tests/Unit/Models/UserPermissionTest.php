<?php

declare(strict_types=1);

use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Enums\PermissionType;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;

uses(RefreshDatabase::class);

it('creates a user permission via factory with allow/deny states', function () {
    $user = User::factory()->create();

    $allow = UserPermission::factory()->forUser($user)->forModule('blog', 'posts')->withActions(['read'])->create();
    $deny = UserPermission::factory()->forUser($user)->deny()->forModule('blog', 'posts')->withActions(['delete'])->create();

    expect($allow->type)->toBe(PermissionType::Allow)
        ->and($allow->can_read)->toBeTrue()
        ->and($deny->type)->toBe(PermissionType::Deny)
        ->and($deny->can_delete)->toBeTrue()
        ->and($user->id)->toBe($allow->user_id);
});

it('casts expires_at to a Carbon instance and exposes isExpired()', function () {
    $user = User::factory()->create();

    $active = UserPermission::factory()->forUser($user)->forModule('blog', 'a')->withActions(['read'])->create();
    expect($active->expires_at)->toBeNull()
        ->and($active->isExpired())->toBeFalse();

    $expired = UserPermission::factory()->forUser($user)->expired()->forModule('blog', 'b')->withActions(['read'])->create();
    expect($expired->expires_at)->toBeInstanceOf(CarbonInterface::class)
        ->and($expired->isExpired())->toBeTrue();

    $future = UserPermission::factory()->forUser($user)->expiresAt(now()->addDay())->forModule('blog', 'c')->withActions(['read'])->create();
    expect($future->isExpired())->toBeFalse();
});

it('casts condition to an array', function () {
    $user = User::factory()->create();

    $permission = UserPermission::factory()->forUser($user)->forModule('blog', 'posts')->withActions(['read'])
        ->withCondition(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'])
        ->create();

    expect($permission->condition)->toBe(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id']);
});
