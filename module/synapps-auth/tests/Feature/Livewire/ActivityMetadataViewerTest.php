<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\ActivityMetadataViewer;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\OtpProtectionService;

uses(RefreshDatabase::class);

function makeActivityViewerAdmin(): User
{
    $role = Role::factory()->create(['level' => 1, 'slug' => 'admin-'.uniqid()]);
    RolePermission::factory()->create([
        'role_id' => $role->id,
        'module_slug' => 'auth',
        'feature_slug' => 'activity_log',
        'can_create' => true,
        'can_read' => true,
        'can_update' => true,
        'can_delete' => true,
    ]);

    $user = User::factory()->create();
    $user->roles()->attach($role->id);

    return $user;
}

test('opening metadata requires OTP the first time', function () {
    $admin = makeActivityViewerAdmin();
    $subject = User::factory()->create();
    $activity = UserActivity::create([
        'user_id' => $subject->id,
        'action' => 'user.updated',
        'module' => 'auth',
        'feature' => 'auth.users',
        'description' => 'Updated user: Test',
        'metadata' => ['before' => ['name' => 'Old'], 'after' => ['name' => 'New']],
    ]);

    $this->actingAs($admin);

    Livewire::test(ActivityMetadataViewer::class)
        ->call('open', $activity->id)
        ->assertDispatched('request-otp-verification', purpose: 'view-activity-metadata')
        ->assertSet('before', null)
        ->assertSet('after', null);
});

test('opening metadata reveals it immediately once the purpose is already verified', function () {
    $admin = makeActivityViewerAdmin();
    $subject = User::factory()->create();
    $activity = UserActivity::create([
        'user_id' => $subject->id,
        'action' => 'user.updated',
        'module' => 'auth',
        'feature' => 'auth.users',
        'description' => 'Updated user: Test',
        'metadata' => ['before' => ['name' => 'Old'], 'after' => ['name' => 'New']],
    ]);

    $this->actingAs($admin);
    app(OtpProtectionService::class)->markPurposeVerified('view-activity-metadata');

    Livewire::test(ActivityMetadataViewer::class)
        ->call('open', $activity->id)
        ->assertDispatched('open-modal-activity-metadata-viewer')
        ->assertSet('before', ['name' => 'Old'])
        ->assertSet('after', ['name' => 'New']);
});

test('a non-admin user cannot open another users activity metadata', function () {
    $viewer = User::factory()->create();
    $subject = User::factory()->create();
    $activity = UserActivity::create([
        'user_id' => $subject->id,
        'action' => 'user.updated',
        'module' => 'auth',
        'feature' => 'auth.users',
        'description' => 'Updated user: Test',
        'metadata' => ['before' => ['name' => 'Old'], 'after' => ['name' => 'New']],
    ]);

    $this->actingAs($viewer);

    Livewire::test(ActivityMetadataViewer::class)
        ->call('open', $activity->id)
        ->assertNotDispatched('request-otp-verification')
        ->assertNotDispatched('open-modal-activity-metadata-viewer');
});

test('a user can open their own activity metadata without the backend permission', function () {
    $subject = User::factory()->create();
    $activity = UserActivity::create([
        'user_id' => $subject->id,
        'action' => 'profile.updated',
        'module' => 'auth',
        'feature' => 'auth.profile',
        'description' => 'Updated profile',
        'metadata' => ['before' => ['name' => 'Old'], 'after' => ['name' => 'New']],
    ]);

    $this->actingAs($subject);
    app(OtpProtectionService::class)->markPurposeVerified('view-activity-metadata');

    Livewire::test(ActivityMetadataViewer::class)
        ->call('open', $activity->id)
        ->assertSet('before', ['name' => 'Old'])
        ->assertSet('after', ['name' => 'New']);
});

test('diff rows union both sides in order and flag changed fields', function () {
    $component = Livewire::test(ActivityMetadataViewer::class)
        ->set('before', ['id' => 4, 'status' => true, 'removed' => 'x'])
        ->set('after', ['id' => 4, 'status' => false, 'added' => 'y']);

    $rows = $component->instance()->diffRows();

    expect(array_column($rows, 'key'))->toBe(['id', 'status', 'removed', 'added'])
        ->and(array_column($rows, 'changed'))->toBe([false, true, true, true])
        ->and($rows[1]['before'])->toBe(['text' => 'true', 'block' => false, 'empty' => false])
        ->and($rows[1]['after'])->toBe(['text' => 'false', 'block' => false, 'empty' => false])
        ->and($rows[2]['after'])->toBe(['text' => '—', 'block' => false, 'empty' => true])
        ->and($rows[3]['before']['empty'])->toBeTrue();
});

test('diff rows pretty-print nested values as JSON blocks', function () {
    $component = Livewire::test(ActivityMetadataViewer::class)
        ->set('before', null)
        ->set('after', ['permissions' => [['type' => 'deny', 'url' => 'a/b']], 'note' => null]);

    $rows = $component->instance()->diffRows();

    expect($rows[0]['after']['block'])->toBeTrue()
        ->and($rows[0]['after']['text'])->toBe("[\n  {\n    \"type\": \"deny\",\n    \"url\": \"a/b\"\n  }\n]")
        ->and($rows[0]['before']['empty'])->toBeTrue()
        ->and($rows[1]['after'])->toBe(['text' => '—', 'block' => false, 'empty' => true])
        ->and($rows[1]['changed'])->toBeFalse();
});

test('the modal renders a single field/before/after diff table', function () {
    Livewire::test(ActivityMetadataViewer::class)
        ->set('before', ['name' => 'Old'])
        ->set('after', ['name' => 'New'])
        ->assertSeeHtml('syn-diff-table')
        ->assertSeeInOrder([__('synauth::activity.metadata.field'), __('synauth::activity.metadata.before'), __('synauth::activity.metadata.after'), 'name', 'Old', 'New']);
});
