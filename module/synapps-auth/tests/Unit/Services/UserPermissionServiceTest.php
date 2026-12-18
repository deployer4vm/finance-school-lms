<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Enums\PermissionType;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;
use VmEngine\SynAuth\Services\UserPermissionService;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = app(UserPermissionService::class);
    $this->devRole = Role::factory()->dev()->create();
    $this->adminRole = Role::factory()->level(5)->create(['slug' => 'admin']);
    $this->userRole = Role::factory()->level(10)->create(['slug' => 'user']);

    $this->devUser = User::factory()->create();
    $this->devUser->roles()->attach($this->devRole);

    $this->adminUser = User::factory()->create();
    $this->adminUser->roles()->attach($this->adminRole);

    $this->targetUser = User::factory()->create();
    $this->targetUser->roles()->attach($this->userRole);
});

it('canEditPermissions: dev can edit anyone', function () {
    expect($this->service->canEditPermissions($this->devUser, $this->targetUser))->toBeTrue();
});

it('canEditPermissions: non-dev can edit a strictly lower-privilege user', function () {
    $this->adminUser->load('roles');
    expect($this->service->canEditPermissions($this->adminUser, $this->targetUser))->toBeTrue();
});

it('canEditPermissions: non-dev cannot edit an equal-or-higher-privilege user', function () {
    $peer = User::factory()->create();
    $peer->roles()->attach($this->adminRole);
    $this->adminUser->load('roles');

    expect($this->service->canEditPermissions($this->adminUser, $peer))->toBeFalse()
        ->and($this->service->canEditPermissions($this->adminUser, $this->devUser))->toBeFalse();
});

it('syncPermissions replaces all direct permissions for the target user', function () {
    UserPermission::factory()->forUser($this->targetUser)->forModule('blog', 'old')->withActions(['read'])->create();

    $this->service->syncPermissions($this->devUser, $this->targetUser, [
        'blog.posts' => ['type' => 'allow', 'create' => true, 'read' => true, 'update' => false, 'delete' => false],
        'blog.posts.comments' => ['type' => 'deny', 'create' => false, 'read' => false, 'update' => false, 'delete' => true],
    ]);

    $rows = UserPermission::where('user_id', $this->targetUser->id)->get();

    expect($rows)->toHaveCount(2)
        ->and($rows->firstWhere('feature_slug', 'old'))->toBeNull()
        ->and($rows->first(fn ($r) => $r->feature_slug === 'posts' && $r->sub_feature_slug === null)->type)->toBe(PermissionType::Allow)
        ->and($rows->first(fn ($r) => $r->sub_feature_slug === 'comments')->type)->toBe(PermissionType::Deny);
});

it('syncPermissions drops rows with no actions enabled', function () {
    $this->service->syncPermissions($this->devUser, $this->targetUser, [
        'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => false, 'update' => false, 'delete' => false],
    ]);

    expect(UserPermission::where('user_id', $this->targetUser->id)->count())->toBe(0);
});

it('syncPermissions persists an expires_at value when provided', function () {
    $expiry = now()->addWeek()->startOfSecond();

    $this->service->syncPermissions($this->devUser, $this->targetUser, [
        'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => false, 'delete' => false, 'expires_at' => $expiry->toDateTimeString()],
    ]);

    $row = UserPermission::where('user_id', $this->targetUser->id)->first();

    expect($row->expires_at)->not->toBeNull()
        ->and($row->expires_at->equalTo($expiry))->toBeTrue();
});

it('syncPermissions stores a null expires_at when not provided', function () {
    $this->service->syncPermissions($this->devUser, $this->targetUser, [
        'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => false, 'delete' => false],
    ]);

    $row = UserPermission::where('user_id', $this->targetUser->id)->first();

    expect($row->expires_at)->toBeNull();
});

it('syncPermissions preserves an existing row condition across a resave', function () {
    UserPermission::factory()->forUser($this->targetUser)->forModule('blog', 'posts')->withActions(['update'])
        ->withCondition(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'])
        ->create();

    $this->service->syncPermissions($this->devUser, $this->targetUser, [
        'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => true, 'delete' => false],
    ]);

    $row = UserPermission::where('user_id', $this->targetUser->id)->first();

    expect($row->condition)->toBe(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id']);
});
