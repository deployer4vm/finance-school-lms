<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminRole = Role::factory()->level(5)->create(['slug' => 'admin']);
    $this->editorRole = Role::factory()->level(8)->create(['slug' => 'editor']);
    $this->userRole = Role::factory()->level(10)->create(['slug' => 'user']);

    $this->user = User::factory()->create();
    $this->user->roles()->attach($this->editorRole);
});

it('@hasAnyRole renders the block when the user has one of the listed roles', function () {
    $this->actingAs($this->user, 'web');

    $html = Blade::render("@hasAnyRole('admin|editor')yes @endHasAnyRole", [], true);

    expect(trim($html))->toBe('yes');
});

it('@hasAnyRole renders nothing when the user has none of the listed roles', function () {
    $this->actingAs($this->user, 'web');

    $html = Blade::render("@hasAnyRole('admin|user')yes @endHasAnyRole", [], true);

    expect(trim($html))->toBe('');
});

it('@hasAnyRole renders nothing for a guest', function () {
    $html = Blade::render("@hasAnyRole('admin|editor')yes @endHasAnyRole", [], true);

    expect(trim($html))->toBe('');
});

it('@hasDirectPermission renders the block only for a direct allow grant, not a role grant', function () {
    $role = Role::factory()->level(10)->create(['slug' => 'viewer']);
    $user = User::factory()->create();
    $user->roles()->attach($role);
    RolePermission::factory()->forRole($role)->forModule('blog', 'posts')->withActions(['read'])->create();

    $this->actingAs($user, 'web');

    $html = Blade::render("@hasDirectPermission('blog.posts.read')yes @endHasDirectPermission", [], true);
    expect(trim($html))->toBe('');

    UserPermission::factory()->forUser($user)->forModule('blog', 'posts')->withActions(['delete'])->create();

    $html = Blade::render("@hasDirectPermission('blog.posts.delete')yes @endHasDirectPermission", [], true);
    expect(trim($html))->toBe('yes');
});

it('@isDenied renders the block only when a direct deny rule blocks the ability', function () {
    $role = Role::factory()->level(10)->create(['slug' => 'contributor']);
    $user = User::factory()->create();
    $user->roles()->attach($role);
    RolePermission::factory()->forRole($role)->forModule('blog', 'posts')->withActions(['delete'])->create();

    $this->actingAs($user, 'web');

    $html = Blade::render("@isDenied('blog.posts.delete')yes @endIsDenied", [], true);
    expect(trim($html))->toBe('');

    UserPermission::factory()->forUser($user)->deny()->forModule('blog', 'posts')->withActions(['delete'])->create();

    $html = Blade::render("@isDenied('blog.posts.delete')yes @endIsDenied", [], true);
    expect(trim($html))->toBe('yes');
});

it('@unlessCanAccess renders the block only when the permission is absent', function () {
    $role = Role::factory()->level(10)->create(['slug' => 'guest-role']);
    $user = User::factory()->create();
    $user->roles()->attach($role);

    $this->actingAs($user, 'web');

    $html = Blade::render("@unlessCanAccess('blog.posts.delete')blocked @endCanAccess", [], true);
    expect(trim($html))->toBe('blocked');

    RolePermission::factory()->forRole($role)->forModule('blog', 'posts')->withActions(['delete'])->create();

    $html = Blade::render("@unlessCanAccess('blog.posts.delete')blocked @endCanAccess", [], true);
    expect(trim($html))->toBe('');
});

it('@unlessIsDev renders the block for a non-dev user', function () {
    $role = Role::factory()->level(10)->create(['slug' => 'non-dev-role']);
    $user = User::factory()->create();
    $user->roles()->attach($role);

    $this->actingAs($user, 'web');

    $html = Blade::render('@unlessIsDev not-dev @endIsDev', [], true);
    expect(trim($html))->toBe('not-dev');
});

it('@unlessHasAnyRole renders the block when none of the roles match', function () {
    $this->actingAs($this->user, 'web');

    $html = Blade::render("@unlessHasAnyRole('admin|dev')no-access @endHasAnyRole", [], true);
    expect(trim($html))->toBe('no-access');
});
