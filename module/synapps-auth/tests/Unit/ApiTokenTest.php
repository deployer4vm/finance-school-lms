<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\ApiDevice;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

// =====================================================
// Token Expiry Tests
// =====================================================

test('token with future expiry is not expired', function () {
    $token = ApiToken::factory()
        ->forUser(User::factory()->create())
        ->create([
            'expires_at' => now()->addDay(),
        ]);

    expect($token->isExpired())->toBeFalse();
});

test('token with past expiry is expired', function () {
    $token = ApiToken::factory()
        ->forUser(User::factory()->create())
        ->create([
            'expires_at' => now()->subDay(),
        ]);

    expect($token->isExpired())->toBeTrue();
});

test('token with null expiry never expires', function () {
    $token = ApiToken::factory()
        ->forUser(User::factory()->create())
        ->create([
            'expires_at' => null,
        ]);

    expect($token->isExpired())->toBeFalse();
});

// =====================================================
// Token Validation Tests
// =====================================================

test('valid token returns true for isValid', function () {
    $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
    $token = ApiToken::factory()
        ->access()
        ->forUser($user)
        ->create([
            'expires_at' => now()->addHours(24),
        ]);

    expect($token->isValid())->toBeTrue();
});

test('expired token returns false for isValid', function () {
    $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
    $token = ApiToken::factory()
        ->expired()
        ->forUser($user)
        ->create();

    expect($token->isValid())->toBeFalse();
});

test('token for inactive user returns false for isValid', function () {
    $user = User::factory()->create(['status' => User::STATUS_INACTIVE]);
    $token = ApiToken::factory()
        ->access()
        ->forUser($user)
        ->create([
            'expires_at' => now()->addHours(24),
        ]);

    expect($token->isValid())->toBeFalse();
});

test('token for banned user returns false for isValid', function () {
    $user = User::factory()->create(['status' => User::STATUS_BANNED]);
    $token = ApiToken::factory()
        ->access()
        ->forUser($user)
        ->create([
            'expires_at' => now()->addHours(24),
        ]);

    expect($token->isValid())->toBeFalse();
});

// =====================================================
// Token Type Tests
// =====================================================

test('access token has correct type', function () {
    $token = ApiToken::factory()
        ->access()
        ->forUser(User::factory()->create())
        ->create();

    expect($token->type)->toBe(ApiToken::TYPE_ACCESS);
});

test('refresh token has correct type', function () {
    $token = ApiToken::factory()
        ->refresh()
        ->forUser(User::factory()->create())
        ->create();

    expect($token->type)->toBe(ApiToken::TYPE_REFRESH);
});

test('temporary token has correct type', function () {
    $token = ApiToken::factory()
        ->temporary()
        ->forUser(User::factory()->create())
        ->create();

    expect($token->type)->toBe(ApiToken::TYPE_TEMPORARY);
});

// =====================================================
// Token Scope Tests
// =====================================================

test('ofType scope filters by token type', function () {
    $user = User::factory()->create();

    ApiToken::factory()->access()->forUser($user)->count(3)->create();
    ApiToken::factory()->refresh()->forUser($user)->count(2)->create();
    ApiToken::factory()->temporary()->forUser($user)->count(1)->create();

    expect(ApiToken::ofType(ApiToken::TYPE_ACCESS)->count())->toBe(3);
    expect(ApiToken::ofType(ApiToken::TYPE_REFRESH)->count())->toBe(2);
    expect(ApiToken::ofType(ApiToken::TYPE_TEMPORARY)->count())->toBe(1);
});

test('valid scope filters out expired tokens', function () {
    $user = User::factory()->create();

    ApiToken::factory()->access()->forUser($user)->count(3)->create(['expires_at' => now()->addDay()]);
    ApiToken::factory()->access()->expired()->forUser($user)->count(2)->create();

    expect(ApiToken::valid()->count())->toBe(3);
});

test('expired scope filters expired tokens', function () {
    $user = User::factory()->create();

    ApiToken::factory()->access()->forUser($user)->count(3)->create(['expires_at' => now()->addDay()]);
    ApiToken::factory()->access()->expired()->forUser($user)->count(2)->create();

    expect(ApiToken::expired()->count())->toBe(2);
});

test('access scope filters access tokens', function () {
    $user = User::factory()->create();

    ApiToken::factory()->access()->forUser($user)->count(5)->create();
    ApiToken::factory()->refresh()->forUser($user)->count(3)->create();

    expect(ApiToken::access()->count())->toBe(5);
});

test('refresh scope filters refresh tokens', function () {
    $user = User::factory()->create();

    ApiToken::factory()->access()->forUser($user)->count(5)->create();
    ApiToken::factory()->refresh()->forUser($user)->count(3)->create();

    expect(ApiToken::refreshTokens()->count())->toBe(3);
});

test('temporary scope filters temporary tokens', function () {
    $user = User::factory()->create();

    ApiToken::factory()->access()->forUser($user)->count(5)->create();
    ApiToken::factory()->temporary()->forUser($user)->count(2)->create();

    expect(ApiToken::temporary()->count())->toBe(2);
});

// =====================================================
// Token Relationships Tests
// =====================================================

test('token belongs to user', function () {
    $user = User::factory()->create();
    $token = ApiToken::factory()->forUser($user)->create();

    expect($token->tokenable->id)->toBe($user->id);
    expect($token->tokenable)->toBeInstanceOf(User::class);
});

test('token belongs to device', function () {
    $user = User::factory()->create();
    $device = ApiDevice::factory()->forUser($user)->create();

    $token = ApiToken::factory()
        ->forUser($user)
        ->forDevice($device->device_id)
        ->create();

    expect($token->device_id)->toBe($device->device_id);
    expect($token->device)->toBeInstanceOf(ApiDevice::class);
    expect($token->device->id)->toBe($device->id);
});

// =====================================================
// Token Last Used Tests
// =====================================================

test('touchLastUsed updates last_used_at timestamp', function () {
    $token = ApiToken::factory()
        ->forUser(User::factory()->create())
        ->create([
            'last_used_at' => now()->subHours(2),
        ]);

    $originalLastUsed = $token->last_used_at;

    sleep(1);

    $token->touchLastUsed();

    expect($token->fresh()->last_used_at->isAfter($originalLastUsed))->toBeTrue();
});

test('new token has null last_used_at', function () {
    $token = ApiToken::factory()
        ->forUser(User::factory()->create())
        ->create();

    expect($token->last_used_at)->toBeNull();
});

// =====================================================
// Token Abilities Tests
// =====================================================

test('token can have abilities', function () {
    $token = ApiToken::factory()
        ->forUser(User::factory()->create())
        ->create([
            'abilities' => ['read', 'write'],
        ]);

    expect($token->abilities)->toBe(['read', 'write']);
});

test('token with null abilities', function () {
    $token = ApiToken::factory()
        ->forUser(User::factory()->create())
        ->create([
            'abilities' => null,
        ]);

    expect($token->abilities)->toBeNull();
});

// =====================================================
// Token Constants Tests
// =====================================================

test('token type constants are defined', function () {
    expect(ApiToken::TYPE_ACCESS)->toBe('access');
    expect(ApiToken::TYPE_REFRESH)->toBe('refresh');
    expect(ApiToken::TYPE_TEMPORARY)->toBe('temporary');
});
