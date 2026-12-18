<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->role = Role::factory()->level(10)->create(['slug' => 'user']);
    $this->user = User::factory()->create();
    $this->user->roles()->attach($this->role);
    $this->user->refresh()->load('roles');
});

it('returns true when no ability is required', function () {
    expect($this->user->can(null))->toBeTrue();
});

it('grants via existing role permission (regression)', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['read'])->create();

    expect($this->user->can('blog.posts.read'))->toBeTrue()
        ->and($this->user->can('blog.posts.delete'))->toBeFalse();
});

it('a direct deny blocks an action a role would otherwise grant', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['delete'])->create();
    UserPermission::factory()->forUser($this->user)->deny()->forModule('blog', 'posts')->withActions(['delete'])->create();

    expect($this->user->can('blog.posts.delete'))->toBeFalse();
});

it('a direct allow grants an action no role provides', function () {
    UserPermission::factory()->forUser($this->user)->forModule('blog', 'posts')->withActions(['delete'])->create();

    expect($this->user->can('blog.posts.delete'))->toBeTrue();
});

it('OR (|) passes when either ability passes', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['read'])->create();

    expect($this->user->can('blog.posts.read|blog.posts.delete'))->toBeTrue();
});

it('AND (&) requires both abilities to pass', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['read'])->create();

    expect($this->user->can('blog.posts.read&blog.posts.delete'))->toBeFalse();

    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['delete'])->create();

    expect($this->user->can('blog.posts.read&blog.posts.delete'))->toBeTrue();
});

it('& binds tighter than | (a&b|c means (a AND b) OR c)', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'comments')->withActions(['read'])->create();
    // 'blog.posts.read' and 'blog.posts.delete' are both ungranted, but 'blog.comments.read' passes on its own.
    expect($this->user->can('blog.posts.read&blog.posts.delete|blog.comments.read'))->toBeTrue();
});

it('a subject passed to can() gates a conditioned role permission', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['update'])
        ->withCondition(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'])
        ->create();

    expect($this->user->can('blog.posts.update', ['author_id' => $this->user->id]))->toBeTrue()
        ->and($this->user->can('blog.posts.update', ['author_id' => $this->user->id + 1]))->toBeFalse();
});
