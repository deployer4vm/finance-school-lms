<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Notifications\UserInvitation;
use VmEngine\SynAuth\Services\InvitationService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.invitations', true);
    Config::set('synapps.auth.invitations.expiry_hours', 48);
    Notification::fake();

    $this->service = app(InvitationService::class);
    $this->admin = User::factory()->create(['name' => 'Admin Person']);
    $this->user = User::factory()->unverified()->create(['name' => 'Rani']);
});

test('inviting emails a link that is valid for the configured hours', function () {
    expect($this->service->invite($this->user, $this->admin))->toBeTrue();
    $this->user->refresh();

    Notification::assertSentTo($this->user, UserInvitation::class, fn (UserInvitation $mail) => $mail->acceptUrl === $this->service->acceptUrl($this->user)
        && $mail->inviterName === 'Admin Person'
        && $mail->expiryHours === 48);
    expect($this->service->linkState($this->user, $this->service->stamp($this->user)))->toBe(InvitationService::STATE_VALID)
        ->and($this->service->expiresAt($this->user)?->equalTo($this->user->invited_at->copy()->addHours(48)))->toBeTrue()
        ->and(UserActivity::query()->where('user_id', $this->admin->id)->where('action', 'user.invited')->exists())->toBeTrue();
});

test('the link expires after the configured hours', function () {
    $this->service->invite($this->user, $this->admin);
    $stamp = $this->service->stamp($this->user->refresh());

    $this->travel(49)->hours();

    expect($this->service->linkState($this->user, $stamp))->toBe(InvitationService::STATE_EXPIRED);
});

test('a forged stamp, another user\'s stamp, no pending invitation and no user are all invalid', function () {
    $other = User::factory()->create();
    $this->service->invite($this->user, $this->admin);
    $this->service->invite($other, $this->admin);
    $this->user->refresh();
    $other->refresh();

    expect($this->service->linkState($this->user, 'forged'))->toBe(InvitationService::STATE_INVALID)
        ->and($this->service->linkState($this->user, $this->service->stamp($other)))->toBe(InvitationService::STATE_INVALID)
        ->and($this->service->linkState(User::factory()->create(), 'forged'))->toBe(InvitationService::STATE_INVALID)
        ->and($this->service->linkState(null, 'forged'))->toBe(InvitationService::STATE_INVALID);
});

test('resending replaces the old link and is logged as a resend', function () {
    $this->service->invite($this->user, $this->admin);
    $oldStamp = $this->service->stamp($this->user->refresh());

    $this->travel(1)->minutes();
    $this->service->invite($this->user, $this->admin);
    $this->user->refresh();

    expect($this->service->linkState($this->user, $oldStamp))->toBe(InvitationService::STATE_INVALID)
        ->and($this->service->linkState($this->user, $this->service->stamp($this->user)))->toBe(InvitationService::STATE_VALID)
        ->and(UserActivity::query()->where('action', 'invitation.resent')->exists())->toBeTrue();
});

test('changing the email kills a link sent to the old address', function () {
    $this->service->invite($this->user, $this->admin);
    $stamp = $this->service->stamp($this->user->refresh());

    $this->user->forceFill(['email' => 'corrected@example.com'])->save();

    expect($this->service->linkState($this->user->refresh(), $stamp))->toBe(InvitationService::STATE_INVALID);
});

test('a failed email keeps the invitation pending so it can be resent', function () {
    Notification::shouldReceive('send')->andThrow(new RuntimeException('smtp down'));
    Exceptions::fake();

    expect($this->service->invite($this->user, $this->admin))->toBeFalse()
        ->and($this->user->refresh()->invited_at)->not->toBeNull();
    Exceptions::assertReported(RuntimeException::class);
});

test('accepting sets the password, ends the invitation and verifies the email', function () {
    $this->user->forceFill(['password_change_required' => true])->save();
    $this->service->invite($this->user, $this->admin);
    $stamp = $this->service->stamp($this->user->refresh());

    $this->service->accept($this->user, 'SecurePass123!');
    $this->user->refresh();

    expect(Hash::check('SecurePass123!', $this->user->password))->toBeTrue()
        ->and($this->user->invited_at)->toBeNull()
        ->and($this->user->email_verified_at)->not->toBeNull()
        ->and($this->user->password_change_required)->toBeFalse()
        ->and($this->service->linkState($this->user, $stamp))->toBe(InvitationService::STATE_INVALID)
        ->and(UserActivity::query()->where('user_id', $this->user->id)->where('action', 'invitation.accepted')->exists())->toBeTrue();
});
