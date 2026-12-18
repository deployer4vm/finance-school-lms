<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use VmEngine\SynAuth\Http\Middleware\Api\ValidateClientToken;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Testing\ApiTestHelpers;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.security.ip_block_enabled', true);
    Config::set('synapps.auth.security.max_ip_login_attempts', 3);
    Config::set('synapps.auth.security.ip_block_duration_minutes', 30);
});

it('blocks an ip once failures reach the limit', function () {
    BlockedIp::registerFailure('10.0.0.1');
    BlockedIp::registerFailure('10.0.0.1');
    expect(BlockedIp::activeFor('10.0.0.1'))->toBeNull();

    BlockedIp::registerFailure('10.0.0.1');

    expect(BlockedIp::activeFor('10.0.0.1'))->not->toBeNull()
        ->and(BlockedIp::activeFor('10.0.0.2'))->toBeNull();
});

it('restarts the counter when the last failure is older than the window', function () {
    BlockedIp::registerFailure('10.0.0.1');
    BlockedIp::registerFailure('10.0.0.1');

    $this->travel(31)->minutes();
    BlockedIp::registerFailure('10.0.0.1');

    expect(BlockedIp::where('ip_address', '10.0.0.1')->value('failed_attempts'))->toBe(1)
        ->and(BlockedIp::activeFor('10.0.0.1'))->toBeNull();
});

it('lets a block expire after the duration', function () {
    foreach (range(1, 3) as $i) {
        BlockedIp::registerFailure('10.0.0.1');
    }

    $this->travel(31)->minutes();

    expect(BlockedIp::activeFor('10.0.0.1'))->toBeNull();
});

it('does nothing when ip blocking is disabled', function () {
    Config::set('synapps.auth.security.ip_block_enabled', false);

    foreach (range(1, 5) as $i) {
        BlockedIp::registerFailure('10.0.0.1');
    }

    expect(BlockedIp::count())->toBe(0)
        ->and(BlockedIp::activeFor('10.0.0.1'))->toBeNull();
});

function failWebLogin(string $credential): void
{
    Livewire::test(Login::class)
        ->set('credential', $credential)
        ->set('password', 'wrong-password')
        ->call('login');
}

it('blocks the ip after failures across different accounts and rejects a valid login', function () {
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.features.two_factor', false);
    Config::set('synapps.auth.security.require_2fa_for_dev', false);
    Config::set('synapps.auth.login_credential', 'both');

    $victim = User::factory()->create([
        'email' => 'victim@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'totp_enabled' => false,
    ]);

    failWebLogin('nobody1@example.com');
    failWebLogin('nobody2@example.com');
    failWebLogin('nobody3@example.com');

    Livewire::test(Login::class)
        ->set('credential', 'victim@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertSet('errorMessage', __('auth::auth.messages.ip_blocked'));

    expect(auth()->check())->toBeFalse()
        ->and(LoginAttempt::where('failure_reason', 'ip_blocked')->count())->toBe(1)
        // rejections while blocked must not extend the counter
        ->and(BlockedIp::value('failed_attempts'))->toBe(3)
        ->and($victim->fresh()->failed_login_attempts)->toBe(0);
});

it('does not count reasons where the password was correct', function () {
    app(AuthService::class)->recordFailedAttempt('a@example.com', 'password_change_required');
    app(AuthService::class)->recordFailedAttempt('a@example.com', 'account_inactive');
    app(AuthService::class)->recordFailedAttempt('a@example.com', 'ip_blocked');
    app(AuthService::class)->recordFailedAttempt('a@example.com', 'account_banned');

    expect(BlockedIp::count())->toBe(0);
});

it('rejects 2fa verification from a blocked ip', function () {
    $user = User::factory()->create();
    BlockedIp::create([
        'ip_address' => '127.0.0.1',
        'failed_attempts' => 3,
        'last_failed_at' => now(),
        'blocked_until' => now()->addMinutes(30),
    ]);

    $result = app(AuthService::class)->verify2FA($user->id, '123456');

    expect($result['error'])->toBe('ip_blocked');
});

it('rejects api login from a blocked ip with 403', function () {
    User::factory()->create(['email' => 'api@example.com', 'password' => Hash::make('password123')]);
    BlockedIp::create([
        'ip_address' => '127.0.0.1',
        'failed_attempts' => 3,
        'last_failed_at' => now(),
        'blocked_until' => now()->addMinutes(30),
    ]);

    $this->postJson('/api/auth/login', [
        'credential' => 'api@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
        'device_id' => 'test-device-123',
    ], [ValidateClientToken::HEADER_NAME => ApiTestHelpers::makeClientToken()])
        ->assertStatus(403)
        ->assertJsonPath('error', 'ip_blocked');
});

it('counts api failures toward the ip block', function () {
    $token = ApiTestHelpers::makeClientToken();

    foreach (range(1, 3) as $i) {
        $this->postJson('/api/auth/login', [
            'credential' => "ghost{$i}@example.com",
            'password' => 'nope',
            'device_name' => 'Test Device',
            'device_id' => 'test-device-123',
        ], [ValidateClientToken::HEADER_NAME => $token]);
    }

    expect(BlockedIp::activeFor('127.0.0.1'))->not->toBeNull();
});
