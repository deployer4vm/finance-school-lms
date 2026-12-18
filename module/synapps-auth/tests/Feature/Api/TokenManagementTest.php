<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Http\Middleware\Api\ValidateClientToken;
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
});

// =====================================================
// Token Lifecycle Tests
// =====================================================

test('access token expires after configured lifetime', function () {
    config(['synapps.auth.api.tokens.access_token_lifetime' => 24]);

    $token = ApiToken::factory()->access()->forUser($this->user)->create([
        'expires_at' => now()->addHours(24),
    ]);

    expect($token->isExpired())->toBeFalse();

    // Fast forward time
    $token->forceFill(['expires_at' => now()->subHour()])->save();

    expect($token->fresh()->isExpired())->toBeTrue();
});

test('refresh token expires after configured lifetime', function () {
    $token = ApiToken::factory()->refresh()->forUser($this->user)->create([
        'expires_at' => now()->addDays(30),
    ]);

    expect($token->isExpired())->toBeFalse();

    $token->forceFill(['expires_at' => now()->subDay()])->save();

    expect($token->fresh()->isExpired())->toBeTrue();
});

test('expired token cannot be used for authentication', function () {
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

test('revoked token cannot be used', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    // Revoke the token
    $this->user->apiTokens()->delete();

    // Try to use revoked token
    $response = $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertUnauthorized();
});

test('last_used_at updates on token usage', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    // Wait a moment
    sleep(1);

    // Use the token
    $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    // Check that last_used_at was updated
    $token = $this->user->apiTokens()->where('type', ApiToken::TYPE_ACCESS)->first();
    expect($token->last_used_at)->not->toBeNull();
    expect($token->last_used_at->isAfter(now()->subMinutes(1)))->toBeTrue();
});

// =====================================================
// Token Rotation Tests
// =====================================================

test('refresh token rotation when enabled', function () {
    config(['synapps.auth.api.tokens.rotate_refresh_tokens' => true]);

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $oldRefreshToken = $loginResponse->json('data.refresh_token');

    // Refresh
    $response = $this->postJson('/api/auth/refresh', [
        'refresh_token' => $oldRefreshToken,
    ]);

    $newRefreshToken = $response->json('data.refresh_token');

    // If rotation is enabled, tokens should be different
    expect($newRefreshToken)->not->toBe($oldRefreshToken);
});

test('old refresh token is invalidated after rotation', function () {
    config(['synapps.auth.api.tokens.rotate_refresh_tokens' => true]);

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $oldRefreshToken = $loginResponse->json('data.refresh_token');

    // Refresh once
    $this->postJson('/api/auth/refresh', [
        'refresh_token' => $oldRefreshToken,
    ]);

    // Try to use old refresh token again - should fail
    $response = $this->postJson('/api/auth/refresh', [
        'refresh_token' => $oldRefreshToken,
    ]);

    $response->assertUnauthorized();
});

// =====================================================
// Multiple Tokens Per User Tests
// =====================================================

test('user can have multiple access tokens from different devices', function () {
    // Login from device 1
    $device1Response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'iPhone',
        'device_id' => 'device-1',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    // Login from device 2
    $device2Response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Android',
        'device_id' => 'device-2',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    expect($device1Response->json('data.access_token'))->not->toBe($device2Response->json('data.access_token'));

    $tokensCount = $this->user->apiTokens()
        ->where('type', ApiToken::TYPE_ACCESS)
        ->count();

    expect($tokensCount)->toBeGreaterThanOrEqual(2);
});

test('revoking one device does not affect other devices', function () {
    // Login from two devices
    $device1Response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'iPhone',
        'device_id' => 'device-1',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $device2Response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Android',
        'device_id' => 'device-2',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $device1Token = $device1Response->json('data.access_token');
    $device2Token = $device2Response->json('data.access_token');

    // Revoke device 1
    $this->postJson('/api/auth/logout', [
        'device_id' => 'device-1',
    ], [
        'Authorization' => 'Bearer '.$device1Token,
    ]);

    // Device 1 tokens should be deleted from database
    $device1TokensCount = ApiToken::where('device_id', 'device-1')->count();
    expect($device1TokensCount)->toBe(0);

    // Device 2 tokens should still exist in database
    $device2TokensCount = ApiToken::where('device_id', 'device-2')->count();
    expect($device2TokensCount)->toBeGreaterThan(0);
});

// =====================================================
// Token Cleanup Tests
// =====================================================

test('cleanup command removes expired tokens', function () {
    // Create some expired tokens
    ApiToken::factory()->access()->expired()->forUser($this->user)->count(5)->create();

    // Create some valid tokens
    ApiToken::factory()->access()->forUser($this->user)->count(3)->create();

    $this->artisan('synauth:clean-tokens')
        ->assertSuccessful();

    // Expired tokens should be removed
    $expiredCount = ApiToken::expired()->count();
    expect($expiredCount)->toBe(0);

    // Valid tokens should remain (scoped to test user to exclude the client token
    // created in beforeEach for the API gate, which belongs to a separate API user)
    $validCount = ApiToken::valid()->where('tokenable_id', $this->user->id)->count();
    expect($validCount)->toBe(3);
});

test('cleanup command dry-run does not delete tokens', function () {
    ApiToken::factory()->access()->expired()->forUser($this->user)->count(5)->create();

    $this->artisan('synauth:clean-tokens', ['--dry-run' => true])
        ->assertSuccessful();

    // Tokens should still exist in dry-run mode
    $expiredCount = ApiToken::expired()->count();
    expect($expiredCount)->toBe(5);
});

// =====================================================
// Token Type Tests
// =====================================================

test('access token type is correct', function () {
    $token = ApiToken::factory()->access()->forUser($this->user)->create();

    expect($token->type)->toBe(ApiToken::TYPE_ACCESS);
});

test('refresh token type is correct', function () {
    $token = ApiToken::factory()->refresh()->forUser($this->user)->create();

    expect($token->type)->toBe(ApiToken::TYPE_REFRESH);
});

test('temporary token type is correct', function () {
    $token = ApiToken::factory()->temporary()->forUser($this->user)->create();

    expect($token->type)->toBe(ApiToken::TYPE_TEMPORARY);
});

test('token scopes work correctly', function () {
    ApiToken::factory()->access()->forUser($this->user)->count(3)->create();
    ApiToken::factory()->refresh()->forUser($this->user)->count(2)->create();
    ApiToken::factory()->temporary()->forUser($this->user)->count(1)->create();

    expect(ApiToken::access()->count())->toBe(3);
    expect(ApiToken::refreshTokens()->count())->toBe(2);
    expect(ApiToken::temporary()->count())->toBe(1);
    // valid() is global; subtract the 1 client token created in beforeEach for the API gate
    expect(ApiToken::valid()->where('tokenable_id', $this->user->id)->count())->toBe(6);
});

// =====================================================
// Revoke Old Tokens Tests
// =====================================================

test('revoke old tokens on login when enabled', function () {
    config(['synapps.auth.api.tokens.revoke_old_tokens_on_login' => true]);

    $deviceId = 'test-device';

    // First login
    $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'iPhone',
        'device_id' => $deviceId,
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $oldTokensCount = ApiToken::where('device_id', $deviceId)->count();

    // Second login from same device
    $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'iPhone',
        'device_id' => $deviceId,
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    // Old tokens should be revoked
    $newTokensCount = ApiToken::where('device_id', $deviceId)->count();

    // Should only have new tokens (access + refresh)
    expect($newTokensCount)->toBe(2);
});
