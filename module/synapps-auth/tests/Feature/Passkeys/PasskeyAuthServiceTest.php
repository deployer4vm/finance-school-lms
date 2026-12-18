<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\AuthService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.security.require_2fa_for_dev', true);
    $this->authService = app(AuthService::class);
});

test('a passkey sign-in logs the user in and counts as 2FA', function () {
    $user = User::factory()->withTwoFactor()->create();

    $result = $this->authService->loginWithPasskey($user, remember: false);

    expect($result['success'])->toBeTrue()
        ->and($result)->not->toHaveKey('requires_2fa')
        ->and(Auth::id())->toBe($user->id)
        ->and($user->fresh()->last_2fa_at)->not->toBeNull()
        ->and(LoginAttempt::query()->where('user_id', $user->id)->where('successful', true)->exists())->toBeTrue()
        ->and(UserActivity::query()->where('user_id', $user->id)->where('action', 'login')->exists())->toBeTrue();
});

test('a dev account is signed in without an extra code', function () {
    $dev = User::factory()->create();
    $dev->roles()->attach(Role::factory()->create(['slug' => 'dev', 'level' => 0]));

    expect($this->authService->loginWithPasskey($dev)['success'])->toBeTrue()
        ->and(Auth::id())->toBe($dev->id);
});

test('account state still blocks a passkey sign-in', function (string $state, string $reason) {
    $user = User::factory()->create();
    match ($state) {
        'banned' => $user->forceFill(['status' => User::STATUS_BANNED])->save(),
        'blocked' => $user->forceFill(['blocked_until' => now()->addMinutes(30)])->save(),
        'inactive' => $user->forceFill(['status' => User::STATUS_INACTIVE])->save(),
    };

    $result = $this->authService->loginWithPasskey($user->fresh());

    expect($result['success'])->toBeFalse()
        ->and($result['error'])->toBe($reason)
        ->and(Auth::check())->toBeFalse()
        ->and(LoginAttempt::query()->where('failure_reason', $reason)->where('user_id', $user->id)->exists())->toBeTrue();
})->with([
    ['banned', 'account_banned'],
    ['blocked', 'account_blocked'],
    ['inactive', 'account_inactive'],
]);

test('a blocked IP still blocks a passkey sign-in', function () {
    Config::set('synapps.auth.security.ip_block_enabled', true);
    Config::set('synapps.auth.security.max_ip_login_attempts', 1);
    BlockedIp::registerFailure('127.0.0.1');

    $result = $this->authService->loginWithPasskey(User::factory()->create());

    expect($result['error'])->toBe('ip_blocked')->and(Auth::check())->toBeFalse();
});

test('an unverified email still needs verifying', function () {
    Config::set('synapps.auth.features.email_verification', true);

    $result = $this->authService->loginWithPasskey(User::factory()->unverified()->create());

    expect($result['requires_verification'])->toBeTrue()->and(Auth::check())->toBeFalse();
});
