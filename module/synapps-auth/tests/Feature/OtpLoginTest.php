<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SendOtpCode;
use VmEngine\SynAuth\Services\AuthService;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->authService = app(AuthService::class);

    // Enable 2FA for dev users
    Config::set('synapps.auth.security.require_2fa_for_dev', true);
    Config::set('synapps.auth.security.otp_expiry_minutes', 10);
    Config::set('synapps.auth.features.two_factor', true);
    Config::set('synapps.auth.login_credential', 'both'); // Allow login with email or username
    Config::set('synapps.auth.features.email_verification', false); // Disable email verification for tests
});

test('dev user requires OTP on login', function () {
    Notification::fake();

    // Create dev role
    $devRole = Role::factory()->create([
        'slug' => 'dev',
        'name' => 'Developer',
        'level' => 0,
    ]);

    // Create dev user
    $user = User::factory()->create([
        'email' => 'dev@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->roles()->attach($devRole);

    // Attempt login
    $result = $this->authService->login('dev@example.com', 'password');

    expect($result['success'])->toBe(false)
        ->and($result['requires_2fa'])->toBe(true)
        ->and($result['user_id'])->toBe($user->id);

    // Verify OTP notification was sent
    Notification::assertSentTo($user, SendOtpCode::class);

    // Verify OTP was stored
    $user->refresh();
    expect($user->two_factor_secret)->not->toBeNull()
        ->and($user->two_factor_verified_at)->not->toBeNull();
});

test('regular user does not require OTP on login', function () {
    Notification::fake();

    // Create regular user role
    $userRole = Role::factory()->create([
        'slug' => 'user',
        'name' => 'User',
        'level' => 10,
    ]);

    // Create regular user
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => bcrypt('password'),
        'two_factor_enabled' => false,
    ]);
    $user->roles()->attach($userRole);

    // Attempt login
    $result = $this->authService->login('user@example.com', 'password');

    expect($result['success'])->toBe(true)
        ->and($result)->not->toHaveKey('requires_2fa');

    // Verify no OTP notification was sent
    Notification::assertNothingSent();
});

test('user with 2FA enabled requires OTP on login', function () {
    Notification::fake();

    // Create user role
    $userRole = Role::factory()->create([
        'slug' => 'user',
        'name' => 'User',
        'level' => 10,
    ]);

    // Create user with 2FA enabled
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => bcrypt('password'),
        'two_factor_enabled' => true,
    ]);
    $user->roles()->attach($userRole);

    // Attempt login
    $result = $this->authService->login('user@example.com', 'password');

    expect($result['success'])->toBe(false)
        ->and($result['requires_2fa'])->toBe(true)
        ->and($result['user_id'])->toBe($user->id);

    // Verify OTP notification was sent
    Notification::assertSentTo($user, SendOtpCode::class);
});

test('OTP code is 6 digits', function () {
    Notification::fake();

    // Create dev role and user
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $user = User::factory()->create([
        'email' => 'dev@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->roles()->attach($devRole);

    // Trigger OTP generation
    $this->authService->login('dev@example.com', 'password');

    // Verify OTP sent via notification is 6 digits (stored value is hashed)
    $notification = Notification::sent($user, SendOtpCode::class)->first();
    expect($notification)->not->toBeNull();
    expect($notification->code)
        ->toHaveLength(6)
        ->toMatch('/^\d{6}$/');
});

test('valid OTP code completes login', function () {
    Notification::fake();

    // Create dev role and user
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $user = User::factory()->create([
        'email' => 'dev@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->roles()->attach($devRole);

    // Trigger OTP generation
    $this->authService->login('dev@example.com', 'password');

    // Get the plain OTP from the notification (stored value is hashed)
    $otpCode = Notification::sent($user, SendOtpCode::class)->first()->code;

    // Verify OTP
    $result = $this->authService->verify2FA($user->id, $otpCode);

    expect($result['success'])->toBe(true)
        ->and($result['message'])->toBe('Login successful.');

    // Verify OTP was cleared
    $user->refresh();
    expect($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_verified_at)->toBeNull();
});

test('invalid OTP code fails verification', function () {
    // Create dev role and user
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $user = User::factory()->create([
        'email' => 'dev@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->roles()->attach($devRole);

    // Trigger OTP generation
    $this->authService->login('dev@example.com', 'password');

    // Verify with wrong OTP
    $result = $this->authService->verify2FA($user->id, '000000');

    expect($result['success'])->toBe(false)
        ->and($result['error'])->toBe('invalid_2fa_code')
        ->and($result['message'])->toBe('Invalid verification code. Please try again.');
});

test('expired OTP code fails verification', function () {
    // Create dev role and user
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $user = User::factory()->create([
        'email' => 'dev@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->roles()->attach($devRole);

    // Manually set expired OTP
    $user->update([
        'two_factor_secret' => '123456',
        'two_factor_verified_at' => now()->subMinutes(11), // Expired
    ]);

    // Attempt verification
    $result = $this->authService->verify2FA($user->id, '123456');

    expect($result['success'])->toBe(false)
        ->and($result['error'])->toBe('invalid_2fa_code'); // Expired codes return generic invalid error
});

test('OTP code is cleared after successful verification', function () {
    Notification::fake();

    // Create dev role and user
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $user = User::factory()->create([
        'email' => 'dev@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->roles()->attach($devRole);

    // Trigger OTP generation
    $this->authService->login('dev@example.com', 'password');

    // Get the plain OTP from the notification (stored value is hashed)
    $otpCode = Notification::sent($user, SendOtpCode::class)->first()->code;

    // Verify OTP
    $this->authService->verify2FA($user->id, $otpCode);

    // Verify OTP is cleared
    $user->refresh();
    expect($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_verified_at)->toBeNull();
});

test('cannot verify with no OTP code stored', function () {
    // Create user
    $user = User::factory()->create([
        'two_factor_secret' => null,
        'two_factor_verified_at' => null,
    ]);

    // Attempt verification
    $result = $this->authService->verify2FA($user->id, '123456');

    expect($result['success'])->toBe(false)
        ->and($result['error'])->toBe('invalid_2fa_code'); // No code stored returns generic invalid error
});

test('OTP notification contains correct information', function () {
    Notification::fake();

    // Create dev role and user
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $user = User::factory()->create([
        'email' => 'dev@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->roles()->attach($devRole);

    // Trigger OTP generation
    $this->authService->login('dev@example.com', 'password');

    // Assert notification was sent with correct structure
    Notification::assertSentTo($user, SendOtpCode::class, function ($notification) {
        return strlen($notification->code) === 6
            && $notification->expiryMinutes === 10;
    });
});

test('user helper method generates OTP correctly', function () {
    Notification::fake();

    $user = User::factory()->create();
    $otpCode = $user->generateOtp();

    expect($otpCode)
        ->toHaveLength(6)
        ->toMatch('/^\d{6}$/');

    $user->refresh();
    // two_factor_secret is stored hashed; verify the plain code matches
    expect(Hash::check($otpCode, $user->two_factor_secret))->toBeTrue()
        ->and($user->two_factor_verified_at)->not->toBeNull();

    Notification::assertSentTo($user, SendOtpCode::class);
});

test('user helper method checks OTP expiry correctly', function () {
    $user = User::factory()->create([
        'two_factor_verified_at' => now()->addMinutes(5),
    ]);

    expect($user->isOtpExpired())->toBe(false);

    $user->update(['two_factor_verified_at' => now()->subMinutes(1)]);
    expect($user->isOtpExpired())->toBe(true);

    $user->update(['two_factor_verified_at' => null]);
    expect($user->isOtpExpired())->toBe(true);
});

test('user helper method clears OTP correctly', function () {
    $user = User::factory()->create([
        'two_factor_secret' => '123456',
        'two_factor_verified_at' => now()->addMinutes(10),
    ]);

    $user->clearOtp();

    $user->refresh();
    expect($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_verified_at)->toBeNull();
});

test('can resend OTP code', function () {
    Notification::fake();

    // Create dev role and user
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $user = User::factory()->create([
        'email' => 'dev@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->roles()->attach($devRole);

    // Trigger initial OTP generation
    $this->authService->login('dev@example.com', 'password');
    $firstOtpCode = Notification::sent($user, SendOtpCode::class)->first()->code;

    // Clear notifications
    Notification::fake();

    // Resend OTP
    $result = $this->authService->resendOtp($user->id);

    expect($result['success'])->toBe(true)
        ->and($result['message'])->toContain('new verification code');

    // Verify new OTP was generated and sent (plain code from notification, not hashed DB value)
    $newOtpCode = Notification::sent($user, SendOtpCode::class)->first()->code;
    expect($newOtpCode)
        ->not->toBe($firstOtpCode)
        ->toHaveLength(6)
        ->toMatch('/^\d{6}$/');

    Notification::assertSentTo($user, SendOtpCode::class);
});

test('resend OTP generates new code', function () {
    // Create dev role and user
    $devRole = Role::factory()->create(['slug' => 'dev', 'level' => 0]);
    $user = User::factory()->create([
        'email' => 'dev@example.com',
        'password' => bcrypt('password'),
        'two_factor_secret' => '123456',
        'two_factor_verified_at' => now()->addMinutes(5),
    ]);
    $user->roles()->attach($devRole);

    $oldOtp = $user->two_factor_secret;

    // Resend OTP
    $this->authService->resendOtp($user->id);

    $user->refresh();
    expect($user->two_factor_secret)->not->toBe($oldOtp);
});

test('resend OTP fails for non-existent user', function () {
    $result = $this->authService->resendOtp(9999);

    expect($result['success'])->toBe(false)
        ->and($result['error'])->toBe('user_not_found')
        ->and($result['message'])->toContain('User not found');
});

test('resend OTP extends expiry time', function () {
    // Create user with almost expired OTP
    $user = User::factory()->create([
        'two_factor_secret' => '123456',
        'two_factor_verified_at' => now()->addMinutes(1), // Almost expired
    ]);

    $oldExpiry = $user->two_factor_verified_at;

    // Resend OTP
    $this->authService->resendOtp($user->id);

    $user->refresh();

    // Verify new expiry is greater than old expiry
    expect($user->two_factor_verified_at->isAfter($oldExpiry))->toBe(true);

    // Verify new expiry is approximately 10 minutes from now (within 1 minute tolerance)
    $minutesFromNow = now()->diffInMinutes($user->two_factor_verified_at, false);
    expect($minutesFromNow)->toBeGreaterThanOrEqual(9)
        ->and($minutesFromNow)->toBeLessThanOrEqual(10);
});
