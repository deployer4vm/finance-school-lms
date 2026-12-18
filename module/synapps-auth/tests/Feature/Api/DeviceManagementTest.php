<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Http\Middleware\Api\ValidateClientToken;
use VmEngine\SynAuth\Models\ApiDevice;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Testing\ApiTestHelpers;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Configure for API testing
    Config::set('synapps.auth.login_credential', 'both');
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.features.two_factor', false);

    $this->userRole = Role::factory()->user()->create();

    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
    ]);
    $this->user->roles()->attach($this->userRole);

    $this->clientToken = ApiTestHelpers::makeClientToken();

    // Login to get access token
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
        'device_id' => 'test-device-1',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $this->accessToken = $loginResponse->json('data.access_token');
});

// =====================================================
// Device Listing Tests
// =====================================================

test('user can list their devices', function () {
    // Create additional devices
    $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'iPhone 15',
        'device_id' => 'device-ios',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Android Phone',
        'device_id' => 'device-android',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response = $this->getJson('/api/auth/devices', [
        'Authorization' => 'Bearer '.$this->accessToken,
    ]);

    $response->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'data' => [
                'devices' => [
                    '*' => [
                        'id',
                        'device_id',
                        'device_name',
                        'device_type',
                        'platform',
                        'last_active_at',
                    ],
                ],
            ],
        ]);

    expect(count($response->json('data.devices')))->toBeGreaterThanOrEqual(3);
});

test('devices list is sorted by last active', function () {
    // Create devices with different activity times
    $device1 = ApiDevice::factory()->forUser($this->user)->create([
        'device_id' => 'device-1',
        'last_active_at' => now()->subDays(5),
    ]);

    $device2 = ApiDevice::factory()->forUser($this->user)->create([
        'device_id' => 'device-2',
        'last_active_at' => now()->subDay(),
    ]);

    $device3 = ApiDevice::factory()->forUser($this->user)->create([
        'device_id' => 'device-3',
        'last_active_at' => now()->addSecond(), // Ensure this is the most recent
    ]);

    $response = $this->getJson('/api/auth/devices', [
        'Authorization' => 'Bearer '.$this->accessToken,
    ]);

    $devices = $response->json('data.devices');

    // First device should be the most recently active
    expect($devices[0]['device_id'])->toBe('device-3');
});

// =====================================================
// Device Revocation Tests
// =====================================================

test('user can revoke a specific device', function () {
    $deviceId = 'device-to-revoke';

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Device to Revoke',
        'device_id' => $deviceId,
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $deviceToken = $loginResponse->json('data.access_token');

    // Revoke the device
    $response = $this->deleteJson("/api/auth/devices/{$deviceId}", [], [
        'Authorization' => 'Bearer '.$this->accessToken,
    ]);

    $response->assertSuccessful()
        ->assertJson([
            'success' => true,
        ]);

    // Verify tokens were deleted from database
    $tokensCount = ApiToken::where('device_id', $deviceId)->count();
    expect($tokensCount)->toBe(0);

    // Verify device was deleted
    $deviceExists = ApiDevice::where('device_id', $deviceId)->exists();
    expect($deviceExists)->toBeFalse();
});

test('revoking device removes all its tokens', function () {
    $deviceId = 'device-with-tokens';

    $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
        'device_id' => $deviceId,
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    // Verify tokens exist
    $tokensCount = ApiToken::where('device_id', $deviceId)->count();
    expect($tokensCount)->toBeGreaterThan(0);

    // Revoke device
    $this->deleteJson("/api/auth/devices/{$deviceId}", [], [
        'Authorization' => 'Bearer '.$this->accessToken,
    ]);

    // Tokens should be removed
    $tokensCount = ApiToken::where('device_id', $deviceId)->count();
    expect($tokensCount)->toBe(0);
});

test('user cannot revoke another user\'s device', function () {
    $otherUser = User::factory()->create();
    $otherUser->roles()->attach($this->userRole);

    $otherDevice = ApiDevice::factory()->forUser($otherUser)->create([
        'device_id' => 'other-user-device',
    ]);

    $response = $this->deleteJson('/api/auth/devices/other-user-device', [], [
        'Authorization' => 'Bearer '.$this->accessToken,
    ]);

    $response->assertNotFound();

    // Device should still exist
    expect(ApiDevice::where('device_id', 'other-user-device')->exists())->toBeTrue();
});

test('revoking non-existent device returns 404', function () {
    $response = $this->deleteJson('/api/auth/devices/non-existent-device', [], [
        'Authorization' => 'Bearer '.$this->accessToken,
    ]);

    $response->assertNotFound();
});

// =====================================================
// Device Tracking Tests
// =====================================================

test('device information is captured on login', function () {
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'iPhone 15 Pro',
        'device_id' => 'ios-device',
        'platform' => 'iOS',
        'os_version' => '17.2',
        'app_version' => '1.0.0',
        'device_type' => 'phone',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertSuccessful();

    $device = ApiDevice::where('device_id', 'ios-device')->first();

    expect($device)->not->toBeNull();
    expect($device->device_name)->toBe('iPhone 15 Pro');
    expect($device->platform)->toBe('iOS');
    expect($device->os_version)->toBe('17.2');
    expect($device->app_version)->toBe('1.0.0');
    expect($device->device_type)->toBe('phone');
    expect($device->ip_address)->not->toBeNull();
    expect($device->user_agent)->not->toBeNull();
});

test('device last_active_at is updated on token refresh', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
        'device_id' => 'test-device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $device = ApiDevice::where('device_id', 'test-device')->first();
    $originalLastActive = $device->last_active_at;

    sleep(1);

    // Refresh token
    $refreshToken = $loginResponse->json('data.refresh_token');
    $this->postJson('/api/auth/refresh', [
        'refresh_token' => $refreshToken,
    ]);

    $device->refresh();
    expect($device->last_active_at->isAfter($originalLastActive))->toBeTrue();
});

test('device info is updated on subsequent login', function () {
    $deviceId = 'updatable-device';

    // First login
    $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Old Device Name',
        'device_id' => $deviceId,
        'app_version' => '1.0.0',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $device = ApiDevice::where('device_id', $deviceId)->first();
    expect($device->device_name)->toBe('Old Device Name');
    expect($device->app_version)->toBe('1.0.0');

    // Second login with updated info
    $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'New Device Name',
        'device_id' => $deviceId,
        'app_version' => '2.0.0',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $device->refresh();
    expect($device->device_name)->toBe('New Device Name');
    expect($device->app_version)->toBe('2.0.0');
});

// =====================================================
// Multiple Devices Per User Tests
// =====================================================

test('user can have multiple devices', function () {
    $devices = ['device-1', 'device-2', 'device-3'];

    foreach ($devices as $deviceId) {
        $this->postJson('/api/auth/login', [
            'credential' => 'test@example.com',
            'password' => 'password123',
            'device_name' => "Device {$deviceId}",
            'device_id' => $deviceId,
        ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);
    }

    $userDevicesCount = ApiDevice::where('user_id', $this->user->id)->count();
    expect($userDevicesCount)->toBeGreaterThanOrEqual(4); // Including the beforeEach device
});

test('different users cannot see each other\'s devices', function () {
    $otherUser = User::factory()->create([
        'password' => Hash::make('password123'),
    ]);
    $otherUser->roles()->attach($this->userRole);

    ApiDevice::factory()->forUser($otherUser)->count(3)->create();

    $response = $this->getJson('/api/auth/devices', [
        'Authorization' => 'Bearer '.$this->accessToken,
    ]);

    $devices = $response->json('data.devices');

    // Verify all devices belong to authenticated user
    foreach ($devices as $device) {
        $dbDevice = ApiDevice::find($device['id']);
        expect($dbDevice->user_id)->toBe($this->user->id);
    }
});

// =====================================================
// Inactive Device Cleanup Tests (Future Feature)
// =====================================================

test('inactive devices can be identified', function () {
    ApiDevice::factory()->forUser($this->user)->inactive(60)->count(3)->create();
    ApiDevice::factory()->forUser($this->user)->recentlyActive()->count(2)->create();

    $inactiveDevices = ApiDevice::where('user_id', $this->user->id)
        ->inactive(30)
        ->count();

    expect($inactiveDevices)->toBe(3);
});

// =====================================================
// Device Relationships Tests
// =====================================================

test('device has correct relationship with tokens', function () {
    $deviceId = 'device-with-tokens';

    $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
        'device_id' => $deviceId,
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $device = ApiDevice::where('device_id', $deviceId)->first();
    $tokens = $device->tokens;

    expect($tokens->count())->toBeGreaterThan(0);
    expect($tokens->first()->device_id)->toBe($deviceId);
});

test('device has correct relationship with user', function () {
    $device = ApiDevice::factory()->forUser($this->user)->create();

    expect($device->user->id)->toBe($this->user->id);
    expect($device->user->email)->toBe($this->user->email);
});
