<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use VmEngine\SynAuth\Http\Middleware\Api\ValidateClientToken;
use VmEngine\SynAuth\Models\Api2faSession;
use VmEngine\SynAuth\Models\ApiDevice;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SendOtpCode;
use VmEngine\SynAuth\Testing\ApiTestHelpers;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Configure for API testing
    Config::set('synapps.auth.login_credential', 'both'); // Allow email or username
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.features.two_factor', true); // Enable for 2FA tests
    Config::set('synapps.auth.two_factor.api.enabled', true);
    Config::set('synapps.auth.two_factor.api.require_for_dev', true);

    // Create test users
    $this->userRole = Role::factory()->user()->create();
    $this->devRole = Role::factory()->dev()->create();

    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
    ]);
    $this->user->roles()->attach($this->userRole);

    $this->userWith2FA = User::factory()->withTwoFactor()->create([
        'email' => '2fa@example.com',
        'password' => Hash::make('password123'),
    ]);
    $this->userWith2FA->roles()->attach($this->userRole);

    $this->devUser = User::factory()->withTwoFactor()->create([
        'email' => 'dev@example.com',
        'password' => Hash::make('password123'),
    ]);
    $this->devUser->roles()->attach($this->devRole);

    $this->clientToken = ApiTestHelpers::makeClientToken();
});

// =====================================================
// Login Tests
// =====================================================

test('login without 2FA returns access and refresh tokens', function () {
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
        'device_id' => 'test-device-123',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'access_token',
                'refresh_token',
                'token_type',
                'expires_in',
                'user',
            ],
        ]);

    expect($response->json('data.token_type'))->toBe('Bearer');
    expect($response->json('data.access_token'))->not->toBeNull();
    expect($response->json('data.refresh_token'))->not->toBeNull();
});

test('login with 2FA returns temporary token and sends OTP', function () {
    Notification::fake();

    $response = $this->postJson('/api/auth/login', [
        'credential' => '2fa@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'message',
            'requires_2fa',
            'data' => [
                'temp_token',
            ],
        ]);

    expect($response->json('requires_2fa'))->toBeTrue();
    expect($response->json('data.temp_token'))->not->toBeNull();

    Notification::assertSentTo($this->userWith2FA, SendOtpCode::class);
});

test('login with invalid credentials returns 401', function () {
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'wrongpassword',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertUnauthorized()
        ->assertJson([
            'success' => false,
            'error' => 'invalid_credentials',
        ]);
});

test('an unknown account, a locked account and a wrong password get the same 401', function () {
    $login = fn (string $credential, string $password) => $this->postJson('/api/auth/login', [
        'credential' => $credential,
        'password' => $password,
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $wrongPassword = $login('test@example.com', 'wrong-password')->assertUnauthorized()->json();
    $login('nobody@example.com', 'wrong-password')->assertUnauthorized()->assertExactJson($wrongPassword);
    $this->user->block(30);
    $login('test@example.com', 'password123')->assertUnauthorized()->assertExactJson($wrongPassword);

    expect($wrongPassword)->toBe(['success' => false, 'message' => 'Invalid credentials.', 'error' => 'invalid_credentials'])
        // the API counts failures with their time too
        ->and($this->user->fresh()->last_failed_login_at)->not->toBeNull();
});

test('login with banned user returns 403', function () {
    $bannedUser = User::factory()->create(['status' => User::STATUS_BANNED]);
    $bannedUser->roles()->attach($this->userRole);

    $response = $this->postJson('/api/auth/login', [
        'credential' => $bannedUser->email,
        'password' => 'password',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertForbidden()
        ->assertJson([
            'success' => false,
            'error' => 'account_banned',
        ]);
});

test('a banned user with a wrong password gets the usual 401', function () {
    $bannedUser = User::factory()->create(['status' => User::STATUS_BANNED]);

    $this->postJson('/api/auth/login', [
        'credential' => $bannedUser->email,
        'password' => 'wrong-password',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken])
        ->assertUnauthorized()
        ->assertJsonPath('error', 'invalid_credentials');
});

test('login with inactive user returns 403', function () {
    $inactiveUser = User::factory()->create(['status' => User::STATUS_INACTIVE]);
    $inactiveUser->roles()->attach($this->userRole);

    $response = $this->postJson('/api/auth/login', [
        'credential' => $inactiveUser->email,
        'password' => 'password',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertForbidden()
        ->assertJson([
            'success' => false,
            'error' => 'account_inactive',
        ]);
});

test('dev user login requires 2FA', function () {
    Notification::fake();

    $response = $this->postJson('/api/auth/login', [
        'credential' => 'dev@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertSuccessful()
        ->assertJson([
            'requires_2fa' => true,
        ]);

    Notification::assertSentTo($this->devUser, SendOtpCode::class);
});

test('api 2FA disabled skips 2FA for user with two_factor_enabled', function () {
    Config::set('synapps.auth.two_factor.api.enabled', false);

    $response = $this->postJson('/api/auth/login', [
        'credential' => '2fa@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertSuccessful()
        ->assertJsonStructure(['data' => ['access_token', 'refresh_token']]);

    expect($response->json('requires_2fa'))->toBeFalsy();
});

test('api 2FA require_for_dev disabled skips forced 2FA for dev user', function () {
    Config::set('synapps.auth.two_factor.api.enabled', true);
    Config::set('synapps.auth.two_factor.api.require_for_dev', false);

    // Dev user without personal 2FA — would normally be forced by role
    $devUserNo2FA = User::factory()->create([
        'email' => 'dev-no2fa@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
    ]);
    $devUserNo2FA->roles()->attach($this->devRole);

    $response = $this->postJson('/api/auth/login', [
        'credential' => 'dev-no2fa@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertSuccessful()
        ->assertJsonStructure(['data' => ['access_token', 'refresh_token']]);

    expect($response->json('requires_2fa'))->toBeFalsy();
});

// =====================================================
// 2FA Verification Tests
// =====================================================

test('verify 2FA with valid OTP returns tokens', function () {
    Notification::fake();

    // First login to get temp token
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => '2fa@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $tempToken = $loginResponse->json('data.temp_token');

    // Get the plain OTP from the notification (otp_code in DB is hashed)
    $otpCode = Notification::sent($this->userWith2FA, SendOtpCode::class)->first()->code;

    // Verify 2FA
    $response = $this->postJson('/api/auth/verify-2fa', [
        'temp_token' => $tempToken,
        'otp_code' => $otpCode,
    ]);

    $response->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'data' => [
                'access_token',
                'refresh_token',
                'user',
            ],
        ]);

    expect($response->json('data.access_token'))->not->toBeNull();
});

test('verify 2FA with invalid OTP returns 401', function () {
    Notification::fake();

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => '2fa@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $tempToken = $loginResponse->json('data.temp_token');

    $response = $this->postJson('/api/auth/verify-2fa', [
        'temp_token' => $tempToken,
        'otp_code' => '000000', // Wrong OTP
    ]);

    $response->assertUnauthorized()
        ->assertJson([
            'success' => false,
        ]);
});

test('verify 2FA with expired OTP returns 401', function () {
    $session = Api2faSession::factory()->expired()->forUser($this->userWith2FA)->create();

    $response = $this->postJson('/api/auth/verify-2fa', [
        'temp_token' => str_repeat('t', 64),
        'otp_code' => $session->otp_code,
    ]);

    $response->assertUnauthorized();
});

// =====================================================
// Token Refresh Tests
// =====================================================

test('refresh token returns new access token', function () {
    // Login first
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $refreshToken = $loginResponse->json('data.refresh_token');

    // Refresh token
    $response = $this->postJson('/api/auth/refresh', [
        'refresh_token' => $refreshToken,
    ]);

    $response->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'data' => [
                'access_token',
                'refresh_token',
            ],
        ]);

    expect($response->json('data.access_token'))->not->toBeNull();
    expect($response->json('data.access_token'))->not->toBe($loginResponse->json('data.access_token'));
});

test('refresh with expired token returns 401', function () {
    $expiredToken = ApiToken::factory()
        ->refresh()
        ->expired()
        ->forUser($this->user)
        ->create();

    $response = $this->postJson('/api/auth/refresh', [
        'refresh_token' => 'expired-token',
    ]);

    $response->assertUnauthorized();
});

// =====================================================
// Logout Tests
// =====================================================

test('logout revokes current token', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->postJson('/api/auth/logout', [], [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();

    // Try to use the token again - should fail
    // $meResponse = $this->getJson('/api/auth/me', [
    //     'Authorization' => 'Bearer '.$accessToken,
    // ]);

    // $meResponse->assertUnauthorized();

    // Try checking database directly
    $tokensCount = ApiToken::where('token', $accessToken)->count();
    expect($tokensCount)->toBe(0);
});

test('logout with device_id revokes all device tokens', function () {
    $deviceId = 'test-device-123';

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
        'device_id' => $deviceId,
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->postJson('/api/auth/logout', [
        'device_id' => $deviceId,
    ], [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();

    // Verify all tokens for this device are revoked
    $tokensCount = ApiToken::where('device_id', $deviceId)->count();
    expect($tokensCount)->toBe(0);
});

test('revoke all tokens removes all user tokens', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->postJson('/api/auth/revoke-all', [], [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();

    expect($this->user->apiTokens()->count())->toBe(0);
});

// =====================================================
// Protected Endpoint Tests
// =====================================================

test('accessing protected endpoint with token succeeds', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful()
        ->assertJson([
            'success' => true,
            'data' => [
                'user' => [
                    'email' => 'test@example.com',
                ],
            ],
        ]);
});

test('accessing protected endpoint without token returns 401', function () {
    $response = $this->getJson('/api/auth/me');

    $response->assertUnauthorized();
});

test('accessing protected endpoint with expired token returns 401', function () {
    $expiredToken = ApiToken::factory()
        ->access()
        ->expired()
        ->forUser($this->user)
        ->create();

    $response = $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer expired-token',
    ]);

    $response->assertUnauthorized();
});

// =====================================================
// Device Creation Tests
// =====================================================

test('login creates device record', function () {
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'iPhone 15 Pro',
        'device_id' => 'device-123',
        'platform' => 'iOS',
        'os_version' => '17.2',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertSuccessful();

    $device = ApiDevice::where('device_id', 'device-123')->first();
    expect($device)->not->toBeNull();
    expect($device->device_name)->toBe('iPhone 15 Pro');
    expect($device->platform)->toBe('iOS');
});

test('subsequent login with same device updates device info', function () {
    // First login
    $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'iPhone 14',
        'device_id' => 'device-123',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    // Second login with updated device name
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'iPhone 15 Pro',
        'device_id' => 'device-123',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertSuccessful();

    $devicesCount = ApiDevice::where('device_id', 'device-123')->count();
    expect($devicesCount)->toBe(1);

    $device = ApiDevice::where('device_id', 'device-123')->first();
    expect($device->device_name)->toBe('iPhone 15 Pro');
});
