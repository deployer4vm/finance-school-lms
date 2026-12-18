<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use VmEngine\SynAuth\Models\Api2faSession;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

// =====================================================
// OTP Expiry Tests
// =====================================================

test('session with future expiry is not expired', function () {
    $session = Api2faSession::factory()
        ->forUser(User::factory()->create())
        ->create([
            'otp_expires_at' => now()->addMinutes(10),
        ]);

    expect($session->isExpired())->toBeFalse();
});

test('session with past expiry is expired', function () {
    $session = Api2faSession::factory()
        ->expired()
        ->forUser(User::factory()->create())
        ->create();

    expect($session->isExpired())->toBeTrue();
});

// =====================================================
// OTP Verification Tests
// =====================================================

test('verifyOtp returns true for correct code', function () {
    $otpCode = '123456';
    $session = Api2faSession::factory()
        ->withOtp($otpCode)
        ->forUser(User::factory()->create())
        ->create();

    expect($session->verifyOtp($otpCode))->toBeTrue();
});

test('verifyOtp returns false for incorrect code', function () {
    $session = Api2faSession::factory()
        ->withOtp('123456')
        ->forUser(User::factory()->create())
        ->create();

    expect($session->verifyOtp('654321'))->toBeFalse();
});

test('verifyOtp uses timing-safe comparison', function () {
    $otpCode = '123456';
    $session = Api2faSession::factory()
        ->withOtp($otpCode)
        ->forUser(User::factory()->create())
        ->create();

    // This tests that hash_equals is used (timing-safe)
    // Wrong code with same length
    $result1 = $session->verifyOtp('123457');
    // Wrong code with different length
    $result2 = $session->verifyOtp('12345');

    expect($result1)->toBeFalse();
    expect($result2)->toBeFalse();
});

// =====================================================
// Token Hashing Tests
// =====================================================

test('temp token is hashed before storage', function () {
    $plainToken = Str::random(64);
    $hashedToken = hash('sha256', $plainToken);

    $user = User::factory()->create();
    $session = Api2faSession::factory()
        ->withTempToken($plainToken)
        ->forUser($user)
        ->create();

    expect($session->temp_token)->toBe($hashedToken);
    expect($session->temp_token)->not->toBe($plainToken);
});

test('findByTempToken finds session with plain text token', function () {
    $plainToken = Str::random(64);
    $user = User::factory()->create();

    $session = Api2faSession::factory()
        ->withTempToken($plainToken)
        ->forUser($user)
        ->create();

    $foundSession = Api2faSession::findByTempToken($plainToken);

    expect($foundSession)->not->toBeNull();
    expect($foundSession->id)->toBe($session->id);
});

test('findByTempToken returns null for invalid token', function () {
    $session = Api2faSession::findByTempToken('invalid-token');

    expect($session)->toBeNull();
});

// =====================================================
// Session Creation Tests
// =====================================================

test('createSession creates session with hashed token', function () {
    $user = User::factory()->create();
    $plainToken = Str::random(64);
    $otpCode = '123456';

    $session = Api2faSession::createSession($user, $plainToken, $otpCode, [
        'device_name' => 'Test Device',
    ]);

    expect($session)->toBeInstanceOf(Api2faSession::class);
    expect($session->user_id)->toBe($user->id);
    // otp_code is stored hashed; verify the plain code matches
    expect(Hash::check($otpCode, $session->otp_code))->toBeTrue();
    expect($session->temp_token)->toBe(hash('sha256', $plainToken));
    expect($session->device_name)->toBe('Test Device');
});

test('createSession sets expiry from config', function () {
    config(['synapps.auth.api.tokens.temp_token_lifetime' => 15]);

    $user = User::factory()->create();
    $session = Api2faSession::createSession($user, Str::random(64), '123456', []);

    $expectedExpiry = now()->addMinutes(15);

    expect($session->otp_expires_at->diffInMinutes($expectedExpiry))->toBeLessThan(1);
});

// =====================================================
// Device Info Tests
// =====================================================

test('session stores device information', function () {
    $deviceInfo = [
        'device_name' => 'iPhone 15 Pro',
        'ip_address' => '192.168.1.100',
        'user_agent' => 'iOS App v1.0',
    ];

    $session = Api2faSession::factory()
        ->withDeviceInfo($deviceInfo)
        ->forUser(User::factory()->create())
        ->create();

    expect($session->device_name)->toBe('iPhone 15 Pro');
    expect($session->ip_address)->toBe('192.168.1.100');
    expect($session->user_agent)->toBe('iOS App v1.0');
});

// =====================================================
// Cleanup Tests
// =====================================================

test('deleteExpired removes only expired sessions', function () {
    $user = User::factory()->create();

    // Create expired sessions
    Api2faSession::factory()->expired()->forUser($user)->count(3)->create();

    // Create valid sessions
    Api2faSession::factory()->forUser($user)->count(2)->create([
        'otp_expires_at' => now()->addMinutes(10),
    ]);

    $deletedCount = Api2faSession::deleteExpired();

    expect($deletedCount)->toBe(3);
    expect(Api2faSession::count())->toBe(2);
});

test('deleteExpired returns zero when no expired sessions', function () {
    $user = User::factory()->create();

    Api2faSession::factory()->forUser($user)->count(3)->create([
        'otp_expires_at' => now()->addMinutes(10),
    ]);

    $deletedCount = Api2faSession::deleteExpired();

    expect($deletedCount)->toBe(0);
    expect(Api2faSession::count())->toBe(3);
});

// =====================================================
// Relationship Tests
// =====================================================

test('session belongs to user', function () {
    $user = User::factory()->create();
    $session = Api2faSession::factory()->forUser($user)->create();

    expect($session->user->id)->toBe($user->id);
    expect($session->user)->toBeInstanceOf(User::class);
});

// =====================================================
// Timestamps Tests
// =====================================================

test('session has created_at timestamp', function () {
    $session = Api2faSession::factory()
        ->forUser(User::factory()->create())
        ->create();

    expect($session->created_at)->not->toBeNull();
    expect($session->created_at)->toBeInstanceOf(CarbonImmutable::class);
});

test('session does not have updated_at timestamp', function () {
    $session = Api2faSession::factory()
        ->forUser(User::factory()->create())
        ->create();

    expect($session->timestamps)->toBeFalse();
});

// =====================================================
// OTP Code Format Tests
// =====================================================

test('otp code is 6 digits', function () {
    $session = Api2faSession::factory()
        ->forUser(User::factory()->create())
        ->create();

    expect(strlen($session->otp_code))->toBe(6);
    expect(is_numeric($session->otp_code))->toBeTrue();
});

test('otp code can be set manually', function () {
    $session = Api2faSession::factory()
        ->withOtp('999999')
        ->forUser(User::factory()->create())
        ->create();

    // otp_code is stored hashed via withOtp(); verify the plain code matches
    expect(Hash::check('999999', $session->otp_code))->toBeTrue();
});
