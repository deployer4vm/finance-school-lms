<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;

uses(RefreshDatabase::class);

it('errors when the role is not found', function () {
    $this->artisan('synauth:permission-diff', ['role' => 'no-such-role'])
        ->assertFailed()
        ->expectsOutputToContain('not found');
});

it('errors when the role has no based-on parent', function () {
    $role = Role::factory()->level(10)->create(['slug' => 'standalone']);

    $this->artisan('synauth:permission-diff', ['role' => $role->slug])
        ->assertFailed()
        ->expectsOutputToContain('has no based-on parent');
});

it('resolves the role by numeric id as well as by slug', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    $this->artisan('synauth:permission-diff', ['role' => (string) $child->id])
        ->assertSuccessful();
});

it('reports already in sync when there is no diff', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($parent)->forModule('blog', 'posts')->withActions(['read'])->create();
    RolePermission::factory()->forRole($child)->forModule('blog', 'posts')->withActions(['read'])->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug])
        ->assertSuccessful()
        ->expectsOutputToContain('already in sync');
});

it('lists a gap when the child is missing a parent permission entirely', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($parent)->forModule('blog', 'posts')->withActions(['read', 'update'])->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug, '--dry-run' => true])
        ->assertSuccessful()
        ->expectsOutputToContain('blog.posts')
        ->expectsOutputToContain('missing');
});

it('lists a gap when the child has the same feature with different actions', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($parent)->forModule('blog', 'posts')->withActions(['read', 'update', 'delete'])->create();
    RolePermission::factory()->forRole($child)->forModule('blog', 'posts')->withActions(['read'])->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug, '--dry-run' => true])
        ->assertSuccessful()
        ->expectsOutputToContain('blog.posts');
});

it('lists child-only extras as informational, separate from gaps', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($child)->forModule('blog', 'drafts')->withActions(['read'])->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug, '--dry-run' => true])
        ->assertSuccessful()
        ->expectsOutputToContain('Child-specific')
        ->expectsOutputToContain('blog.drafts');
});

it('dry-run prints the diff and applies nothing', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($parent)->forModule('blog', 'posts')->withActions(['read'])->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug, '--dry-run' => true])
        ->assertSuccessful();

    expect(RolePermission::where('role_id', $child->id)->count())->toBe(0);
});

it('--all applies every gap without prompting', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($parent)->forModule('blog', 'posts')->withActions(['read'])->create();
    RolePermission::factory()->forRole($parent)->forModule('blog', 'comments')->withActions(['update'])->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug, '--all' => true])
        ->assertSuccessful();

    $childRows = RolePermission::where('role_id', $child->id)->get()->keyBy(fn ($p) => $p->sub_feature_slug ? "{$p->module_slug}.{$p->feature_slug}.{$p->sub_feature_slug}" : "{$p->module_slug}.{$p->feature_slug}");

    expect($childRows)->toHaveCount(2)
        ->and($childRows['blog.posts']->can_read)->toBeTrue()
        ->and($childRows['blog.comments']->can_update)->toBeTrue();
});

it('the interactive picker applies only the selected gaps', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($parent)->forModule('blog', 'posts')->withActions(['read'])->create();
    RolePermission::factory()->forRole($parent)->forModule('blog', 'comments')->withActions(['update'])->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug])
        ->expectsChoice(
            'Select which permissions to copy from the parent',
            ['blog.posts'],
            ['blog.posts', 'blog.comments'],
        )
        ->assertSuccessful();

    $childRows = RolePermission::where('role_id', $child->id)->get();

    expect($childRows)->toHaveCount(1)
        ->and($childRows->first()->feature_slug)->toBe('posts');
});

it('an empty interactive selection applies nothing', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($parent)->forModule('blog', 'posts')->withActions(['read'])->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug])
        ->expectsChoice(
            'Select which permissions to copy from the parent',
            [],
            ['blog.posts'],
        )
        ->assertSuccessful()
        ->expectsOutputToContain('No changes selected');

    expect(RolePermission::where('role_id', $child->id)->count())->toBe(0);
});

it('copies the condition along with CRUD flags when applying a gap', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($parent)->forModule('blog', 'posts')->withActions(['update'])
        ->withCondition(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id'])
        ->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug, '--all' => true])
        ->assertSuccessful();

    $childRow = RolePermission::where('role_id', $child->id)->first();

    expect($childRow->condition)->toBe(['field' => 'author_id', 'operator' => 'eq', 'value' => '$user.id']);
});

it('applying an existing feature updates it in place rather than duplicating the row', function () {
    $parent = Role::factory()->level(5)->create(['slug' => 'parent-role']);
    $child = Role::factory()->level(10)->create(['slug' => 'child-role', 'based_on_id' => $parent->id]);

    RolePermission::factory()->forRole($parent)->forModule('blog', 'posts')->withActions(['read', 'update'])->create();
    RolePermission::factory()->forRole($child)->forModule('blog', 'posts')->withActions(['read'])->create();

    $this->artisan('synauth:permission-diff', ['role' => $child->slug, '--all' => true])
        ->assertSuccessful();

    $childRows = RolePermission::where('role_id', $child->id)->where('module_slug', 'blog')->where('feature_slug', 'posts')->get();

    expect($childRows)->toHaveCount(1)
        ->and($childRows->first()->can_update)->toBeTrue();
});
