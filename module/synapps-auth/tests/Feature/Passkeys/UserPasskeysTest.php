<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\UserPasskeys;
use VmEngine\SynAuth\Models\Passkey;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Notifications\PasskeyRemoved;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.passkeys', true);
    Notification::fake();

    $adminRole = Role::factory()->has(RolePermission::factory()->forModule('auth', 'users')->fullCrud())
        ->create(['slug' => 'admin', 'level' => 5]);
    $readOnlyRole = Role::factory()->has(RolePermission::factory()->forModule('auth', 'users')->readOnly())
        ->create(['slug' => 'viewer', 'level' => 5]);
    $userRole = Role::factory()->create(['slug' => 'user', 'level' => 10]);
    $seniorRole = Role::factory()->create(['slug' => 'senior', 'level' => 1]);

    $this->admin = User::factory()->create();
    $this->admin->roles()->attach($adminRole);
    $this->viewer = User::factory()->create();
    $this->viewer->roles()->attach($readOnlyRole);
    $this->target = User::factory()->create();
    $this->target->roles()->attach($userRole);
    $this->senior = User::factory()->create();
    $this->senior->roles()->attach($seniorRole);
});

test('an admin sees the user\'s passkeys', function () {
    Passkey::factory()->for($this->target)->create(['name' => 'Phone']);

    $this->actingAs($this->admin);

    Livewire::test(UserPasskeys::class, ['userId' => $this->target->id])->assertSee('Phone');
});

test('an admin removes one passkey; it is logged and the user is emailed', function () {
    $passkey = Passkey::factory()->for($this->target)->create(['name' => 'Phone']);
    $this->actingAs($this->admin);

    Livewire::test(UserPasskeys::class, ['userId' => $this->target->id])
        ->call('remove', $passkey->delete_token)
        ->assertDispatched('synapse-confirmed');

    expect(Passkey::query()->find($passkey->id))->toBeNull();
    $activity = UserActivity::query()->where('user_id', $this->target->id)->where('action', 'passkey.removed')->firstOrFail();
    expect($activity->metadata['after']['removed_by'])->toBe($this->admin->id);
    Notification::assertSentTo($this->target, PasskeyRemoved::class, fn (PasskeyRemoved $mail) => $mail->removedByAdministrator && $mail->passkeyNames === ['Phone']);
});

test('an admin removes all passkeys at once', function () {
    Passkey::factory()->for($this->target)->count(2)->create();
    $other = Passkey::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(UserPasskeys::class, ['userId' => $this->target->id])
        ->call('removeAll')
        ->assertDispatched('synapse-confirmed');

    expect($this->target->passkeys()->count())->toBe(0)
        ->and(Passkey::query()->find($other->id))->not->toBeNull();
    Notification::assertSentTo($this->target, PasskeyRemoved::class, fn (PasskeyRemoved $mail) => count($mail->passkeyNames) === 2);
});

test('a delete token for another user\'s passkey removes nothing', function () {
    $other = Passkey::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(UserPasskeys::class, ['userId' => $this->target->id])
        ->call('remove', $other->delete_token)
        ->assertDispatched('notify');

    expect(Passkey::query()->find($other->id))->not->toBeNull();
});

test('without auth.users.update the panel is refused', function () {
    $this->actingAs($this->viewer);

    Livewire::test(UserPasskeys::class, ['userId' => $this->target->id])->assertStatus(403);
});

test('an admin cannot touch a higher-privilege user\'s passkeys', function () {
    Passkey::factory()->for($this->senior)->create();
    $this->actingAs($this->admin);

    Livewire::test(UserPasskeys::class, ['userId' => $this->senior->id])->assertStatus(403);
});

test('the user id cannot be changed from the browser', function () {
    $this->actingAs($this->admin);

    Livewire::test(UserPasskeys::class, ['userId' => $this->target->id])->set('userId', $this->senior->id);
})->throws(CannotUpdateLockedPropertyException::class);
