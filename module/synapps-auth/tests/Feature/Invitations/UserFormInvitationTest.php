<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Livewire\Backend\UserList;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\UserInvitation;
use VmEngine\SynAuth\Notifications\VerifyEmail;
use VmEngine\SynAuth\Services\InvitationService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.invitations', true);
    Config::set('synapps.auth.features.email_verification', true);
    Config::set('synapps.auth.login_credential', 'email');
    Notification::fake();

    $adminRole = Role::factory()->has(RolePermission::factory()->forModule('auth', 'users')->fullCrud())
        ->create(['slug' => 'admin', 'level' => 5]);
    $this->userRole = Role::factory()->create(['slug' => 'user', 'level' => 10]);
    $this->seniorRole = Role::factory()->create(['slug' => 'senior', 'level' => 1]);

    $this->admin = User::factory()->create(['name' => 'Admin Person']);
    $this->admin->roles()->attach($adminRole);
    $this->actingAs($this->admin);
});

/**
 * Fill the create form for "Rani" without a password and save it.
 */
function submitUserFormWithoutPassword(int $roleId): Testable
{
    return Livewire::test(UserForm::class)
        ->set('name', 'Rani')
        ->set('email', 'rani@example.com')
        ->set('roles', [$roleId])
        ->call('save');
}

test('creating a user with an invitation needs no password and emails the link instead of a verification mail', function () {
    submitUserFormWithoutPassword($this->userRole->id)->assertHasNoErrors()->assertRedirect();

    $user = User::query()->where('email', 'rani@example.com')->firstOrFail();
    $invitations = app(InvitationService::class);

    expect($user->invited_at)->not->toBeNull()
        ->and(session('success'))->toBe(__('synauth::invitations.messages.created_and_sent', ['name' => 'Rani', 'email' => 'rani@example.com']));
    Notification::assertSentTo($user, UserInvitation::class, fn (UserInvitation $mail) => $mail->acceptUrl === $invitations->acceptUrl($user));
    Notification::assertNotSentTo($user, VerifyEmail::class);
});

test('unticking the invitation still requires a password', function () {
    Livewire::test(UserForm::class)
        ->set('inviteByEmail', false)
        ->set('name', 'Rani')
        ->set('email', 'rani@example.com')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors('password');
});

test('with invitations off the form always asks for a password', function () {
    Config::set('synapps.auth.features.invitations', false);

    submitUserFormWithoutPassword($this->userRole->id)->assertHasErrors('password');

    Notification::assertNothingSent();
});

test('a failed invitation email still creates the user and says how to resend', function () {
    Notification::shouldReceive('send')->andThrow(new RuntimeException('smtp down'));
    Exceptions::fake();

    submitUserFormWithoutPassword($this->userRole->id)->assertHasNoErrors();

    expect(User::query()->where('email', 'rani@example.com')->value('invited_at'))->not->toBeNull()
        ->and(session('warning'))->toBe(__('synauth::invitations.messages.send_failed', ['name' => 'Rani']));
});

test('the edit page resends the invitation and the old link stops working', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole);
    $invitations = app(InvitationService::class);
    $invitations->invite($user, $this->admin);
    $oldStamp = $invitations->stamp($user->refresh());
    $this->travel(1)->minutes();

    Livewire::test(UserForm::class, ['userId' => $user->id])
        ->assertSee(__('synauth::invitations.resend'))
        ->call('resendInvitation')
        ->assertDispatched('notify');

    expect($invitations->linkState($user->refresh(), $oldStamp))->toBe(InvitationService::STATE_INVALID);
    Notification::assertSentToTimes($user, UserInvitation::class, 2);
});

test('resending is refused once the user is out of the admin\'s reach', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole);
    app(InvitationService::class)->invite($user, null);
    $component = Livewire::test(UserForm::class, ['userId' => $user->id]);

    // Promoted above the admin after the page loaded (mount already refuses such users outright)
    $user->roles()->attach($this->seniorRole);

    $component->call('resendInvitation')->assertStatus(403);

    Notification::assertSentToTimes($user, UserInvitation::class, 1);
});

test('an admin setting a password on the edit page cancels the invitation', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole);
    app(InvitationService::class)->invite($user, $this->admin);

    Livewire::test(UserForm::class, ['userId' => $user->id])
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->refresh()->invited_at)->toBeNull();
});

test('the user list marks invited users', function () {
    $user = User::factory()->create(['name' => 'Pending Person']);
    $user->roles()->attach($this->userRole);

    Livewire::test(UserList::class)->assertDontSee(__('synauth::invitations.badge'));

    app(InvitationService::class)->invite($user, $this->admin);

    Livewire::test(UserList::class)->assertSee(__('synauth::invitations.badge'));
});
