<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\AuthService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.features.two_factor', false);
    Config::set('synapps.auth.features.password_reset', true);
    Config::set('synapps.auth.security.require_2fa_for_dev', false);
    Config::set('synapps.auth.login_credential', 'both');
    Config::set('synapps.auth.security.max_login_attempts', 5);
    Config::set('synapps.auth.security.block_duration_minutes', 30);
    Config::set('synapps.auth.security.ip_block_enabled', true);
    Config::set('synapps.auth.security.max_ip_login_attempts', 20);
    Config::set('synapps.auth.security.ip_block_duration_minutes', 30);

    $this->user = User::factory()->create([
        'email' => 'owner@example.com',
        'password' => Hash::make('right-password'),
        'two_factor_enabled' => false,
        'totp_enabled' => false,
    ]);
});

test('an unknown account, a locked account and a wrong password get the same answer', function () {
    $auth = app(AuthService::class);

    $wrongPassword = $auth->login('owner@example.com', 'wrong-password');
    $unknownAccount = $auth->login('nobody@example.com', 'wrong-password');
    $this->user->block(30);
    $lockedRightPassword = $auth->login('owner@example.com', 'right-password');
    $lockedWrongPassword = $auth->login('owner@example.com', 'wrong-password');

    expect($wrongPassword)->toBe(['success' => false, 'message' => 'Invalid credentials.', 'error' => 'invalid_credentials'])
        ->and($unknownAccount)->toBe($wrongPassword)
        ->and($lockedRightPassword)->toBe($wrongPassword)
        ->and($lockedWrongPassword)->toBe($wrongPassword)
        // admins still see what really happened
        ->and(LoginAttempt::query()->orderBy('id')->pluck('failure_reason')->all())
        ->toBe(['invalid_password', 'user_not_found', 'account_blocked', 'account_blocked']);
});

test('an unknown account still costs a password hash check', function () {
    // Proxied partial mock: everything except check() reaches the real hasher
    $hasher = Mockery::mock(app('hash'));
    $hasher->shouldReceive('check')->once()->with('some-password', Mockery::type('string'))->andReturnFalse();
    Hash::swap($hasher);

    app(AuthService::class)->login('nobody@example.com', 'some-password');
});

test('the failure count restarts once the last failure is older than the block duration', function (int $startCount, ?int $minutesAgo, int $expectedCount) {
    $this->user->forceFill([
        'failed_login_attempts' => $startCount,
        'last_failed_login_at' => $minutesAgo === null ? null : now()->subMinutes($minutesAgo),
        'blocked_until' => $startCount >= 5 ? now()->subMinute() : null,
    ])->save();

    app(AuthService::class)->login('owner@example.com', 'wrong-password');

    $this->user->refresh();
    expect($this->user->failed_login_attempts)->toBe($expectedCount)
        ->and($this->user->isBlocked())->toBe($expectedCount >= 5)
        ->and($this->user->last_failed_login_at?->isToday())->toBeTrue();
})->with([
    'recent failures keep counting and lock the account' => [4, 10, 5],
    'a lock that has ended starts a new count' => [5, 31, 1],
    'a count from before failure times were recorded starts over' => [4, null, 1],
]);

test('a failed sign-in warns about the IP block once this IP has failed max_login_attempts times', function () {
    $auth = app(AuthService::class);

    foreach (range(1, 4) as $i) {
        expect($auth->login("nobody{$i}@example.com", 'wrong-password'))->not->toHaveKey('warning');
    }

    expect($auth->login('nobody5@example.com', 'wrong-password')['warning'] ?? null)
        ->toBe('There have been several failed sign-in attempts from your network. Further failures will temporarily block sign-in from this network. Forgot your password? Reset it to get back in.');

    Config::set('synapps.auth.features.password_reset', false);

    expect($auth->login('nobody6@example.com', 'wrong-password')['warning'] ?? null)
        ->toBe('There have been several failed sign-in attempts from your network. Further failures will temporarily block sign-in from this network.');
});

test('there is no IP warning when IP blocking is off', function () {
    Config::set('synapps.auth.security.ip_block_enabled', false);
    $auth = app(AuthService::class);

    foreach (range(1, 6) as $i) {
        $result = $auth->login("nobody{$i}@example.com", 'wrong-password');
    }

    expect($result)->not->toHaveKey('warning');
});
