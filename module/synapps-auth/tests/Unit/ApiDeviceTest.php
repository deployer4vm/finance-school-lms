<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\ApiDevice;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

// =====================================================
// Device Creation Tests
// =====================================================

test('device can be created with factory', function () {
    $device = ApiDevice::factory()->forUser(User::factory()->create())->create();

    expect($device)->toBeInstanceOf(ApiDevice::class);
    expect($device->device_id)->not->toBeNull();
    expect($device->device_name)->not->toBeNull();
});

test('device has unique device_id', function () {
    $user = User::factory()->create();

    $device1 = ApiDevice::factory()->forUser($user)->create();
    $device2 = ApiDevice::factory()->forUser($user)->create();

    expect($device1->device_id)->not->toBe($device2->device_id);
});

// =====================================================
// Device Platform Tests
// =====================================================

test('iOS device has correct platform', function () {
    $device = ApiDevice::factory()->ios()->forUser(User::factory()->create())->create();

    expect($device->platform)->toBe('iOS');
    expect($device->device_type)->toBeIn(['phone', 'tablet']);
});

test('Android device has correct platform', function () {
    $device = ApiDevice::factory()->android()->forUser(User::factory()->create())->create();

    expect($device->platform)->toBe('Android');
    expect($device->device_type)->toBeIn(['phone', 'tablet']);
});

// =====================================================
// Device Token Management Tests
// =====================================================

test('revokeAllTokens deletes all device tokens', function () {
    $user = User::factory()->create();
    $device = ApiDevice::factory()->forUser($user)->create();

    // Create tokens for this device
    ApiToken::factory()
        ->access()
        ->forUser($user)
        ->forDevice($device->device_id)
        ->count(3)
        ->create();

    ApiToken::factory()
        ->refresh()
        ->forUser($user)
        ->forDevice($device->device_id)
        ->count(2)
        ->create();

    expect($device->tokens()->count())->toBe(5);

    $device->revokeAllTokens();

    expect($device->tokens()->count())->toBe(0);
});

test('revoking device tokens does not affect other devices', function () {
    $user = User::factory()->create();

    $device1 = ApiDevice::factory()->forUser($user)->create();
    $device2 = ApiDevice::factory()->forUser($user)->create();

    // Create tokens for both devices
    ApiToken::factory()->forUser($user)->forDevice($device1->device_id)->count(3)->create();
    ApiToken::factory()->forUser($user)->forDevice($device2->device_id)->count(2)->create();

    $device1->revokeAllTokens();

    expect($device1->tokens()->count())->toBe(0);
    expect($device2->tokens()->count())->toBe(2);
});

// =====================================================
// Device Last Active Tests
// =====================================================

test('updateLastActive updates timestamp', function () {
    $device = ApiDevice::factory()
        ->forUser(User::factory()->create())
        ->create([
            'last_active_at' => now()->subDays(5),
        ]);

    $originalLastActive = $device->last_active_at;

    sleep(1);

    $device->updateLastActive();

    expect($device->fresh()->last_active_at->isAfter($originalLastActive))->toBeTrue();
});

test('new device has current last_active_at', function () {
    $device = ApiDevice::factory()->forUser(User::factory()->create())->create();

    expect($device->last_active_at)->not->toBeNull();
    expect($device->last_active_at->diffInMinutes(now()))->toBeLessThan(1);
});

// =====================================================
// Device Trust Tests
// =====================================================

test('new device is not trusted by default', function () {
    $device = ApiDevice::factory()->forUser(User::factory()->create())->create();

    expect($device->is_trusted)->toBeFalse();
});

test('device can be marked as trusted', function () {
    $device = ApiDevice::factory()->trusted()->forUser(User::factory()->create())->create();

    expect($device->is_trusted)->toBeTrue();
});

// =====================================================
// Find or Create Device Tests
// =====================================================

test('findOrCreateDevice creates new device if not exists', function () {
    $user = User::factory()->create();

    $deviceInfo = [
        'device_id' => 'new-device-123',
        'device_name' => 'iPhone 15',
        'platform' => 'iOS',
    ];

    $device = ApiDevice::findOrCreateDevice($user, $deviceInfo);

    expect($device)->toBeInstanceOf(ApiDevice::class);
    expect($device->device_id)->toBe('new-device-123');
    expect($device->device_name)->toBe('iPhone 15');
    expect($device->user_id)->toBe($user->id);
});

test('findOrCreateDevice returns existing device', function () {
    $user = User::factory()->create();

    $existingDevice = ApiDevice::factory()->forUser($user)->create([
        'device_id' => 'existing-device',
        'device_name' => 'Old Name',
    ]);

    $deviceInfo = [
        'device_id' => 'existing-device',
        'device_name' => 'New Name',
    ];

    $device = ApiDevice::findOrCreateDevice($user, $deviceInfo);

    expect($device->id)->toBe($existingDevice->id);
    expect(ApiDevice::where('device_id', 'existing-device')->count())->toBe(1);
});

test('findOrCreateDevice updates existing device info', function () {
    $user = User::factory()->create();

    ApiDevice::factory()->forUser($user)->create([
        'device_id' => 'updatable-device',
        'device_name' => 'Old Name',
        'app_version' => '1.0.0',
    ]);

    $deviceInfo = [
        'device_id' => 'updatable-device',
        'device_name' => 'New Name',
        'app_version' => '2.0.0',
    ];

    $device = ApiDevice::findOrCreateDevice($user, $deviceInfo);

    expect($device->device_name)->toBe('New Name');
    expect($device->app_version)->toBe('2.0.0');
});

test('findOrCreateDevice generates device_id if not provided', function () {
    $user = User::factory()->create();

    $device = ApiDevice::findOrCreateDevice($user, [
        'device_name' => 'Test Device',
    ]);

    expect($device->device_id)->not->toBeNull();
    expect(strlen($device->device_id))->toBe(64);
});

// =====================================================
// Inactive Device Scope Tests
// =====================================================

test('inactive scope filters devices by days', function () {
    $user = User::factory()->create();

    // Create active device (recently used)
    ApiDevice::factory()->recentlyActive()->forUser($user)->create();

    // Create inactive devices
    ApiDevice::factory()->inactive(60)->forUser($user)->count(3)->create();

    $inactiveCount = ApiDevice::where('user_id', $user->id)->inactive(30)->count();

    expect($inactiveCount)->toBe(3);
});

test('recently active device is not in inactive scope', function () {
    $user = User::factory()->create();

    ApiDevice::factory()->recentlyActive()->forUser($user)->count(5)->create();

    $inactiveCount = ApiDevice::where('user_id', $user->id)->inactive(30)->count();

    expect($inactiveCount)->toBe(0);
});

// =====================================================
// Device Relationships Tests
// =====================================================

test('device belongs to user', function () {
    $user = User::factory()->create();
    $device = ApiDevice::factory()->forUser($user)->create();

    expect($device->user->id)->toBe($user->id);
    expect($device->user)->toBeInstanceOf(User::class);
});

test('device has many tokens', function () {
    $user = User::factory()->create();
    $device = ApiDevice::factory()->forUser($user)->create();

    ApiToken::factory()
        ->access()
        ->forUser($user)
        ->forDevice($device->device_id)
        ->count(3)
        ->create();

    expect($device->tokens()->count())->toBe(3);
    expect($device->tokens()->first())->toBeInstanceOf(ApiToken::class);
});

// =====================================================
// Device Info Tests
// =====================================================

test('device stores complete device information', function () {
    $device = ApiDevice::factory()->forUser(User::factory()->create())->create([
        'device_name' => 'iPhone 15 Pro',
        'device_type' => 'phone',
        'platform' => 'iOS',
        'os_version' => '17.2',
        'app_version' => '1.0.0',
        'ip_address' => '192.168.1.100',
        'user_agent' => 'iOS App v1.0',
    ]);

    expect($device->device_name)->toBe('iPhone 15 Pro');
    expect($device->device_type)->toBe('phone');
    expect($device->platform)->toBe('iOS');
    expect($device->os_version)->toBe('17.2');
    expect($device->app_version)->toBe('1.0.0');
    expect($device->ip_address)->toBe('192.168.1.100');
    expect($device->user_agent)->toBe('iOS App v1.0');
});

test('device can have partial information', function () {
    $device = ApiDevice::factory()->forUser(User::factory()->create())->create([
        'device_name' => 'Unknown Device',
        'device_type' => null,
        'platform' => null,
        'os_version' => null,
        'app_version' => null,
    ]);

    expect($device->device_name)->toBe('Unknown Device');
    expect($device->device_type)->toBeNull();
    expect($device->platform)->toBeNull();
});

// =====================================================
// Multiple Devices Per User Tests
// =====================================================

test('user can have multiple devices', function () {
    $user = User::factory()->create();

    ApiDevice::factory()->forUser($user)->count(5)->create();

    $userDevicesCount = $user->apiDevices()->count();

    expect($userDevicesCount)->toBe(5);
});

test('different users have separate devices', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    ApiDevice::factory()->forUser($user1)->count(3)->create();
    ApiDevice::factory()->forUser($user2)->count(2)->create();

    expect($user1->apiDevices()->count())->toBe(3);
    expect($user2->apiDevices()->count())->toBe(2);
});

// =====================================================
// Device ID Tests
// =====================================================

test('device_id is unique across database', function () {
    $user = User::factory()->create();

    $device = ApiDevice::factory()->forUser($user)->create([
        'device_id' => 'unique-device-123',
    ]);

    // Try to create another device with same device_id (should fail due to unique constraint)
    expect(fn () => ApiDevice::factory()->forUser($user)->create([
        'device_id' => 'unique-device-123',
    ]))->toThrow(QueryException::class);
});

test('device_id is set on creation', function () {
    $device = ApiDevice::factory()->forUser(User::factory()->create())->create();

    expect($device->device_id)->not->toBeNull();
    expect($device->device_id)->toBeString();
});
