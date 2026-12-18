<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Http\Middleware\Api\ValidateClientToken;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.login_credential', 'both');
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.features.two_factor', false);

    $this->userRole = Role::factory()->user()->create();

    // Regular user who will try to log in
    $this->regularUser = User::factory()->create([
        'email' => 'employee@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
    ]);
    $this->regularUser->roles()->attach($this->userRole);

    // API User that owns the client token
    $this->apiUser = User::factory()->create([
        'is_api_user' => true,
        'email_verified_at' => now(),
        'two_factor_enabled' => false,
    ]);
    $this->apiUser->roles()->attach($this->userRole);
});

// =====================================================
// Missing header
// =====================================================

test('login is rejected with 401 when X-App-Token header is missing', function () {
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'employee@example.com',
        'password' => 'password123',
        'device_name' => 'Test',
    ]);

    $response->assertUnauthorized()
        ->assertJson(['error' => 'client_token_required']);
});

// =====================================================
// Invalid token value
// =====================================================

test('login is rejected with 401 when X-App-Token is not a known client token', function () {
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'employee@example.com',
        'password' => 'password123',
        'device_name' => 'Test',
    ], [ValidateClientToken::HEADER_NAME => 'not-a-real-token']);

    $response->assertUnauthorized()
        ->assertJson(['error' => 'invalid_client_token']);
});

test('permanent token cannot be used as client token', function () {
    $newToken = $this->apiUser->createToken('perm');
    $plainText = $newToken->plainTextToken;
    $newToken->accessToken->update(['type' => ApiToken::TYPE_PERMANENT, 'expires_at' => null]);

    $response = $this->postJson('/api/auth/login', [
        'credential' => 'employee@example.com',
        'password' => 'password123',
        'device_name' => 'Test',
    ], [ValidateClientToken::HEADER_NAME => $plainText]);

    $response->assertUnauthorized()
        ->assertJson(['error' => 'invalid_client_token']);
});

// =====================================================
// IP restriction (inherited from permanent token)
// =====================================================

test('login is rejected with 403 when request IP is not in permanent token whitelist', function () {
    $permToken = $this->apiUser->createToken('api-key');
    $permToken->accessToken->update([
        'type' => ApiToken::TYPE_PERMANENT,
        'expires_at' => null,
        'allowed_ips' => ['203.0.113.10'],
    ]);

    $clientTokenNew = $this->apiUser->createToken('login-cred');
    $plainText = $clientTokenNew->plainTextToken;
    $clientTokenNew->accessToken->update([
        'type' => ApiToken::TYPE_CLIENT,
        'expires_at' => null,
        'allowed_ips' => null,
    ]);

    // Test requests come from 127.0.0.1, which is not 203.0.113.10
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'employee@example.com',
        'password' => 'password123',
        'device_name' => 'Test',
    ], [ValidateClientToken::HEADER_NAME => $plainText]);

    $response->assertForbidden()
        ->assertJson(['error' => 'ip_not_allowed']);
});

test('login is allowed when request IP matches permanent token CIDR', function () {
    // 127.0.0.1 (test request IP) falls within 127.0.0.0/8
    $permToken = $this->apiUser->createToken('api-key');
    $permToken->accessToken->update([
        'type' => ApiToken::TYPE_PERMANENT,
        'expires_at' => null,
        'allowed_ips' => ['127.0.0.0/8'],
    ]);

    $clientTokenNew = $this->apiUser->createToken('login-cred');
    $plainText = $clientTokenNew->plainTextToken;
    $clientTokenNew->accessToken->update([
        'type' => ApiToken::TYPE_CLIENT,
        'expires_at' => null,
        'allowed_ips' => null,
    ]);

    $response = $this->postJson('/api/auth/login', [
        'credential' => 'employee@example.com',
        'password' => 'password123',
        'device_name' => 'Test',
    ], [ValidateClientToken::HEADER_NAME => $plainText]);

    // Gate passes — login may still return 200 or 2FA prompt
    $response->assertSuccessful();
});

// =====================================================
// No permanent tokens — fail-open
// =====================================================

test('login is allowed when API User has no permanent tokens', function () {
    $clientTokenNew = $this->apiUser->createToken('login-cred');
    $plainText = $clientTokenNew->plainTextToken;
    $clientTokenNew->accessToken->update([
        'type' => ApiToken::TYPE_CLIENT,
        'expires_at' => null,
        'allowed_ips' => null,
    ]);

    $response = $this->postJson('/api/auth/login', [
        'credential' => 'employee@example.com',
        'password' => 'password123',
        'device_name' => 'Test',
    ], [ValidateClientToken::HEADER_NAME => $plainText]);

    $response->assertSuccessful();
});

// =====================================================
// Unrestricted permanent token — fail-open
// =====================================================

test('login is allowed when permanent token has no IP restrictions', function () {
    $permToken = $this->apiUser->createToken('api-key');
    $permToken->accessToken->update([
        'type' => ApiToken::TYPE_PERMANENT,
        'expires_at' => null,
        'allowed_ips' => null,
    ]);

    $clientTokenNew = $this->apiUser->createToken('login-cred');
    $plainText = $clientTokenNew->plainTextToken;
    $clientTokenNew->accessToken->update([
        'type' => ApiToken::TYPE_CLIENT,
        'expires_at' => null,
        'allowed_ips' => null,
    ]);

    $response = $this->postJson('/api/auth/login', [
        'credential' => 'employee@example.com',
        'password' => 'password123',
        'device_name' => 'Test',
    ], [ValidateClientToken::HEADER_NAME => $plainText]);

    $response->assertSuccessful();
});

// =====================================================
// Last used timestamp is touched
// =====================================================

test('valid client token last_used_at is updated on successful gate pass', function () {
    $clientTokenNew = $this->apiUser->createToken('login-cred');
    $plainText = $clientTokenNew->plainTextToken;
    $record = $clientTokenNew->accessToken;
    $record->update(['type' => ApiToken::TYPE_CLIENT, 'expires_at' => null]);

    expect($record->fresh()->last_used_at)->toBeNull();

    $this->postJson('/api/auth/login', [
        'credential' => 'employee@example.com',
        'password' => 'password123',
        'device_name' => 'Test',
    ], [ValidateClientToken::HEADER_NAME => $plainText]);

    expect($record->fresh()->last_used_at)->not->toBeNull();
});
