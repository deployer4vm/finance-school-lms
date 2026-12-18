<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;
use VmEngine\SynAuth\Services\PermissionResolver;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->resolver = app(PermissionResolver::class);
    $this->role = Role::factory()->level(10)->create(['slug' => 'user']);
    $this->user = User::factory()->create();
    $this->user->roles()->attach($this->role);
    $this->user->refresh()->load('roles');
});

it('dev bypasses all checks', function () {
    $devRole = Role::factory()->dev()->create();
    $dev = User::factory()->create();
    $dev->roles()->attach($devRole);
    $dev->load('roles');

    $result = $this->resolver->resolve($dev, 'blog', 'posts', null, 'delete');

    expect($result->allowed)->toBeTrue()->and($result->source)->toBe('dev_bypass');
});

it('falls through to default deny with no matching rule anywhere', function () {
    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'read');

    expect($result->allowed)->toBeFalse()->and($result->source)->toBe('default_deny');
});

it('grants via role permission when no direct rule exists', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['read'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'read');

    expect($result->allowed)->toBeTrue()->and($result->source)->toBe('role');
});

it('direct allow grants what the role does not', function () {
    UserPermission::factory()->forUser($this->user)->forModule('blog', 'posts')->withActions(['delete'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'delete');

    expect($result->allowed)->toBeTrue()->and($result->source)->toBe('direct_allow');
});

it('direct deny overrides a role allow', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['delete'])->create();
    UserPermission::factory()->forUser($this->user)->deny()->forModule('blog', 'posts')->withActions(['delete'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'delete');

    expect($result->allowed)->toBeFalse()->and($result->source)->toBe('direct_deny');
});

it('direct deny overrides a direct allow', function () {
    UserPermission::factory()->forUser($this->user)->allow()->forModule('blog', 'posts')->withActions(['delete'])->create();
    UserPermission::factory()->forUser($this->user)->deny()->forModule('blog', 'posts')->withActions(['delete'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'delete');

    expect($result->allowed)->toBeFalse()->and($result->source)->toBe('direct_deny');
});

it('matches a module-wide wildcard role grant', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', '*')->withActions(['read'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'read');

    expect($result->allowed)->toBeTrue()->and($result->source)->toBe('role');
});

it('an exact deny beats a wildcard allow', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', '*')->withActions(['delete'])->create();
    UserPermission::factory()->forUser($this->user)->deny()->forModule('blog', 'posts')->withActions(['delete'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'delete');

    expect($result->allowed)->toBeFalse()->and($result->source)->toBe('direct_deny');
});

it('an exact role grant beats a wildcard role grant for specificity', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', '*')->withActions(['read'])->create();
    $exact = RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['read'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'read');

    expect($result->allowed)->toBeTrue()->and($result->matchedId)->toBe($this->role->id);
});

it('preserves the legacy "any" feature convention matching any feature in the module', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'comments')->withActions(['read'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'any', null, 'read');

    expect($result->allowed)->toBeTrue()->and($result->source)->toBe('role');
});

it('an expired direct allow is ignored and falls through to the role grant', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['delete'])->create();
    UserPermission::factory()->forUser($this->user)->expired()->forModule('blog', 'posts')->withActions(['delete'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'delete');

    expect($result->allowed)->toBeTrue()->and($result->source)->toBe('role');
});

it('an expired direct deny is ignored and falls through to a non-expired direct allow', function () {
    UserPermission::factory()->forUser($this->user)->deny()->expired()->forModule('blog', 'posts')->withActions(['delete'])->create();
    UserPermission::factory()->forUser($this->user)->allow()->forModule('blog', 'posts')->withActions(['delete'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'delete');

    expect($result->allowed)->toBeTrue()->and($result->source)->toBe('direct_allow');
});

it('a not-yet-expired direct deny still blocks a direct allow', function () {
    UserPermission::factory()->forUser($this->user)->allow()->forModule('blog', 'posts')->withActions(['delete'])->create();
    UserPermission::factory()->forUser($this->user)->deny()->expiresAt(now()->addDay())->forModule('blog', 'posts')->withActions(['delete'])->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'delete');

    expect($result->allowed)->toBeFalse()->and($result->source)->toBe('direct_deny');
});

it('a role permission condition gates the grant against the subject', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['update'])
        ->withCondition(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'])
        ->create();

    $ownPost = ['author_id' => $this->user->id];
    $othersPost = ['author_id' => $this->user->id + 1];

    expect($this->resolver->resolve($this->user, 'blog', 'posts', null, 'update', $ownPost)->allowed)->toBeTrue()
        ->and($this->resolver->resolve($this->user, 'blog', 'posts', null, 'update', $othersPost)->allowed)->toBeFalse();
});

it('a conditioned direct allow fails closed when no subject is given', function () {
    UserPermission::factory()->forUser($this->user)->forModule('blog', 'posts')->withActions(['update'])
        ->withCondition(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'])
        ->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'update');

    expect($result->allowed)->toBeFalse()->and($result->source)->toBe('default_deny');
});

it('a condition-failing row is skipped in favor of a less specific unconditioned row', function () {
    RolePermission::factory()->forRole($this->role)->forModule('blog', '*')->withActions(['update'])->create();
    RolePermission::factory()->forRole($this->role)->forModule('blog', 'posts')->withActions(['update'])
        ->withCondition(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'])
        ->create();

    $result = $this->resolver->resolve($this->user, 'blog', 'posts', null, 'update', ['author_id' => $this->user->id + 1]);

    expect($result->allowed)->toBeTrue()->and($result->source)->toBe('role');
});
