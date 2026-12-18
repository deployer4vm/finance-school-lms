<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\UserPermissions;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->devRole = Role::factory()->dev()->create();
    $this->devUser = User::factory()->create();
    $this->devUser->roles()->attach($this->devRole);

    $this->userRole = Role::factory()->level(10)->create(['slug' => 'user']);
    $this->targetUser = User::factory()->create();
    $this->targetUser->roles()->attach($this->userRole);

    $this->actingAs($this->devUser, 'web');
});

it('loads existing direct permissions for the target user', function () {
    UserPermission::factory()->forUser($this->targetUser)->deny()->forModule('blog', 'posts')->withActions(['delete'])->create();

    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->assertSet('permissions', fn (array $permissions) => $permissions['blog.posts']['type'] === 'deny'
            && $permissions['blog.posts']['delete'] === true);
});

it('saves submitted permissions for the target user', function () {
    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->call('save', [
            'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => false, 'delete' => false],
        ]);

    expect(UserPermission::where('user_id', $this->targetUser->id)->where('feature_slug', 'posts')->first()->can_read)->toBeTrue();
});

it('loads an existing expiry into wire-safe expiresAt state and round-trips it on save', function () {
    $expiry = now()->addWeek()->startOfMinute();
    UserPermission::factory()->forUser($this->targetUser)->forModule('blog', 'posts')->withActions(['read'])->expiresAt($expiry)->create();

    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->assertSet('expiresAt.blog__posts', $expiry->format('Y-m-d H:i'))
        ->assertSet('permissions', fn (array $permissions) => ! array_key_exists('expires_at', $permissions['blog.posts']))
        ->call('save', [
            'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => false, 'delete' => false],
        ]);

    $row = UserPermission::where('user_id', $this->targetUser->id)->first();
    expect($row->expires_at->equalTo($expiry))->toBeTrue();
});

it('merges a picked expiry into the matching permission row on save', function () {
    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->set('expiresAt.blog__posts__comments', '2030-01-15 09:30')
        ->call('save', [
            'blog.posts.comments' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => false, 'delete' => false],
        ])
        ->assertHasNoErrors();

    $row = UserPermission::where('user_id', $this->targetUser->id)->where('sub_feature_slug', 'comments')->first();
    expect($row->expires_at->format('Y-m-d H:i'))->toBe('2030-01-15 09:30');
});

it('clears an expiry when the picker is emptied', function () {
    UserPermission::factory()->forUser($this->targetUser)->forModule('blog', 'posts')->withActions(['read'])->expiresAt(now()->addWeek())->create();

    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->set('expiresAt.blog__posts', '')
        ->call('save', [
            'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => false, 'delete' => false],
        ]);

    expect(UserPermission::where('user_id', $this->targetUser->id)->first()->expires_at)->toBeNull();
});

it('rejects a malformed expiry without saving', function () {
    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->set('expiresAt.blog__posts', 'not-a-date')
        ->call('save', [
            'blog.posts' => ['type' => 'allow', 'create' => false, 'read' => true, 'update' => false, 'delete' => false],
        ])
        ->assertHasErrors('expiresAt.blog__posts');

    expect(UserPermission::where('user_id', $this->targetUser->id)->exists())->toBeFalse();
});

it('redirects a non-authorized actor away without saving', function () {
    $peer = User::factory()->create();
    $peer->roles()->attach(Role::factory()->level(10)->create(['slug' => 'peer']));
    $this->actingAs($peer, 'web');

    Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id])
        ->assertRedirect();
});

it('seeds a null expiry for every ACL feature and sub-feature so datepickers can entangle', function () {
    $component = Livewire::test(UserPermissions::class, ['userId' => $this->targetUser->id]);

    $expected = [];
    foreach ($component->get('moduleAcl') as $moduleId => $features) {
        foreach ($features as $featureSlug => $featureData) {
            $expected[] = "{$moduleId}__{$featureSlug}";
            foreach (is_array($featureData['sub'] ?? null) ? $featureData['sub'] : [] as $subSlug => $subData) {
                $expected[] = "{$moduleId}__{$featureSlug}__{$subSlug}";
            }
        }
    }

    expect($expected)->not->toBeEmpty()
        ->and(array_keys($component->get('expiresAt')))->toEqualCanonicalizing($expected);
});
