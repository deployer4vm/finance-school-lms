<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use PragmaRX\Google2FA\Google2FA;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\TwoFactorService;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Enable TOTP in config
    Config::set('synapps.auth.features.totp', true);
    Config::set('synapps.auth.two_factor.totp.enabled', true);
    Config::set('synapps.auth.two_factor.totp.issuer', 'Synapse Test');
    Config::set('synapps.auth.two_factor.totp.window', 1);
    Config::set('synapps.auth.two_factor.totp.backup_codes_count', 8);
    Config::set('synapps.auth.two_factor.totp.backup_code_length', 8);
});

test('user can generate TOTP secret', function () {
    $user = User::factory()->create();
    $service = app(TwoFactorService::class);

    $result = $service->generateTotpSecret($user);

    expect($result)->toHaveKeys(['secret', 'qr_code', 'issuer', 'account'])
        ->and($result['secret'])->toBeString()
        ->and($result['qr_code'])->toContain('svg')
        ->and($result['issuer'])->toBe('Synapse Test')
        ->and($result['account'])->toBe($user->email);

    // Verify secret stored encrypted
    $user->refresh();
    expect($user->totp_secret)->not->toBeNull();

    $decrypted = Crypt::decryptString($user->totp_secret);
    expect($decrypted)->toBe($result['secret']);
});

test('user can activate TOTP with valid code', function () {
    $user = User::factory()->create();
    $service = app(TwoFactorService::class);

    // Generate secret
    $result = $service->generateTotpSecret($user);
    $secret = $result['secret'];

    // Generate valid TOTP code
    $google2fa = new Google2FA;
    $validCode = $google2fa->getCurrentOtp($secret);

    // Activate TOTP
    $activationResult = $service->verifyAndActivateTotp($user, $validCode);

    expect($activationResult['success'])->toBeTrue()
        ->and($activationResult['backup_codes'])->toHaveCount(8);

    // Verify user TOTP enabled
    $user->refresh();
    expect($user->totp_enabled)->toBeTrue()
        ->and($user->totp_activated_at)->not->toBeNull()
        ->and($user->totp_backup_codes)->toHaveCount(8);

    // Verify backup codes are hashed
    foreach ($user->totp_backup_codes as $hashedCode) {
        expect($hashedCode)->toStartWith('$2y$'); // bcrypt hash
    }
});

test('user cannot activate TOTP with invalid code', function () {
    $user = User::factory()->create();
    $service = app(TwoFactorService::class);

    // Generate secret
    $service->generateTotpSecret($user);

    // Try to activate with invalid code
    $result = $service->verifyAndActivateTotp($user, '000000');

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('Invalid');

    // Verify TOTP not enabled
    $user->refresh();
    expect($user->totp_enabled)->toBeFalse();
});

test('user can verify TOTP code during login', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'totp_enabled' => true,
        'totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
    ]);

    $service = app(TwoFactorService::class);

    // Generate valid TOTP code
    $google2fa = new Google2FA;
    $secret = Crypt::decryptString($user->totp_secret);
    $validCode = $google2fa->getCurrentOtp($secret);

    // Verify TOTP code
    $result = $service->verifyUserTwoFactor($user, $validCode);

    expect($result)->toBeTrue();
});

test('user can verify with backup code', function () {
    $backupCode = '1234-5678';

    $user = User::factory()->create([
        'email_verified_at' => now(),
        'totp_enabled' => true,
        'totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
        'totp_backup_codes' => [
            bcrypt($backupCode),
            bcrypt('8765-4321'),
        ],
        'totp_backup_codes_used' => [],
    ]);

    $service = app(TwoFactorService::class);

    // Verify with backup code
    $result = $service->verifyUserTwoFactor($user, $backupCode);

    expect($result)->toBeTrue();

    // Verify backup code marked as used
    $user->refresh();
    expect($user->totp_backup_codes_used)->toContain(0);
});

test('backup code can only be used once', function () {
    $backupCode = '1234-5678';

    $user = User::factory()->create([
        'email_verified_at' => now(),
        'totp_enabled' => true,
        'totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
        'totp_backup_codes' => [
            bcrypt($backupCode),
        ],
        'totp_backup_codes_used' => [0], // Already used
    ]);

    // Try to use already-used backup code
    $service = app(TwoFactorService::class);
    $result = $service->verifyUserTwoFactor($user, $backupCode);

    expect($result)->toBeFalse();
});

test('TOTP takes priority over email OTP', function () {
    $password = 'Password123!';

    $user = User::factory()->create([
        'password' => bcrypt($password),
        'email_verified_at' => now(),
        'two_factor_enabled' => true, // Email OTP enabled
        'two_factor_secret' => '123456',
        'two_factor_verified_at' => now()->addMinutes(10),
        'totp_enabled' => true,       // TOTP also enabled
        'totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
    ]);

    $service = app(TwoFactorService::class);

    // Generate valid TOTP code
    $google2fa = new Google2FA;
    $secret = Crypt::decryptString($user->totp_secret);
    $totpCode = $google2fa->getCurrentOtp($secret);

    // TOTP code should work
    $result = $service->verifyUserTwoFactor($user, $totpCode);
    expect($result)->toBeTrue();

    // Email OTP should not work (TOTP takes priority)
    $result = $service->verifyUserTwoFactor($user, '123456');
    expect($result)->toBeFalse();
});

test('user can regenerate backup codes', function () {
    $user = User::factory()->create([
        'totp_enabled' => true,
        'totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
        'totp_backup_codes' => [
            bcrypt('old-code-1'),
            bcrypt('old-code-2'),
        ],
        'totp_backup_codes_used' => [0], // One code used
    ]);

    $service = app(TwoFactorService::class);

    // Generate valid TOTP code for verification
    $google2fa = new Google2FA;
    $secret = Crypt::decryptString($user->totp_secret);
    $validCode = $google2fa->getCurrentOtp($secret);

    // Regenerate backup codes
    $result = $service->regenerateBackupCodes($user, $validCode);

    expect($result['success'])->toBeTrue()
        ->and($result['backup_codes'])->toHaveCount(8);

    // Verify new codes in database
    $user->refresh();
    expect($user->totp_backup_codes)->toHaveCount(8)
        ->and($user->totp_backup_codes_used)->toBeEmpty(); // Used codes reset
});

test('user can disable TOTP', function () {
    $user = User::factory()->create([
        'totp_enabled' => true,
        'totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
        'totp_backup_codes' => [bcrypt('code-1')],
    ]);

    $service = app(TwoFactorService::class);

    // Generate valid TOTP code
    $google2fa = new Google2FA;
    $secret = Crypt::decryptString($user->totp_secret);
    $validCode = $google2fa->getCurrentOtp($secret);

    // Disable TOTP
    $result = $service->disableTotp($user, $validCode);

    expect($result['success'])->toBeTrue();

    // Verify TOTP disabled
    $user->refresh();
    expect($user->totp_enabled)->toBeFalse()
        ->and($user->totp_secret)->toBeNull()
        ->and($user->totp_backup_codes)->toBeNull()
        ->and($user->totp_activated_at)->toBeNull();
});

test('dev user cannot disable TOTP', function () {
    Config::set('synapps.auth.security.require_2fa_for_dev', true);

    // Create dev role
    $devRole = Role::firstOrCreate(
        ['slug' => 'dev'],
        [
            'name' => 'Developer',
            'level' => 0,
            'description' => 'Developer role with full access',
        ]
    );

    $user = User::factory()->create([
        'totp_enabled' => true,
        'totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
    ]);
    $user->roles()->attach($devRole->id);

    $service = app(TwoFactorService::class);

    // Generate valid TOTP code
    $google2fa = new Google2FA;
    $secret = Crypt::decryptString($user->totp_secret);
    $validCode = $google2fa->getCurrentOtp($secret);

    // Try to disable TOTP
    $result = $service->disableTotp($user, $validCode);

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('Two-factor authentication is required for administrator accounts');

    // Verify TOTP still enabled
    $user->refresh();
    expect($user->totp_enabled)->toBeTrue();
});

test('backup codes have correct format', function () {
    $user = User::factory()->create();
    $service = app(TwoFactorService::class);

    // Generate secret and activate
    $result = $service->generateTotpSecret($user);
    $google2fa = new Google2FA;
    $validCode = $google2fa->getCurrentOtp($result['secret']);

    $activationResult = $service->verifyAndActivateTotp($user, $validCode);

    // Check backup code format: XXXX-XXXX
    foreach ($activationResult['backup_codes'] as $code) {
        expect($code)->toMatch('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/');
    }
});

test('TOTP verification works with time window tolerance', function () {
    $user = User::factory()->create([
        'totp_enabled' => true,
        'totp_secret' => Crypt::encryptString('JBSWY3DPEHPK3PXP'),
        'totp_activated_at' => now(),
    ]);

    $service = app(TwoFactorService::class);
    $google2fa = new Google2FA;
    $secret = Crypt::decryptString($user->totp_secret);

    // Get code from previous time window (should still work with window=1)
    $previousCode = $google2fa->oathTotp($secret, floor(time() / 30) - 1);

    // Verify with previous window code
    $result = $service->verifyUserTwoFactor($user, $previousCode);
    expect($result)->toBeTrue();
});
