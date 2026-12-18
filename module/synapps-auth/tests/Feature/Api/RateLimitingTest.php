<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Http\Middleware\Api\ValidateClientToken;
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
// Login Rate Limiting Tests
// =====================================================

test('login rate limit blocks after configured attempts', function () {
    config(['synapps.auth.api.rate_limiting.login_attempts' => 5]);

    // Make 5 login attempts (should succeed or fail based on credentials)
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/auth/login', [
            'credential' => 'test@example.com',
            'password' => 'password123',
            'device_name' => 'Test Device',
        ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);
    }

    // 6th attempt should be rate limited
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertStatus(429)
        ->assertJson([
            'success' => false,
            'error' => 'rate_limit_exceeded',
        ]);
});

test('login rate limit is per credential and IP', function () {
    config(['synapps.auth.api.rate_limiting.login_attempts' => 3]);

    // Create another user
    $user2 = User::factory()->create([
        'email' => 'user2@example.com',
        'password' => Hash::make('password123'),
    ]);
    $user2->roles()->attach($this->userRole);

    // Make 3 attempts for user1
    for ($i = 0; $i < 3; $i++) {
        $this->postJson('/api/auth/login', [
            'credential' => 'test@example.com',
            'password' => 'password123',
            'device_name' => 'Test Device',
        ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);
    }

    // 4th attempt for user1 should be blocked
    $response1 = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response1->assertStatus(429);

    // But user2 should still be able to login (different credential)
    $response2 = $this->postJson('/api/auth/login', [
        'credential' => 'user2@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response2->assertSuccessful();
});

test('failed login attempts count toward rate limit', function () {
    config(['synapps.auth.api.rate_limiting.login_attempts' => 5]);

    // Make 5 failed attempts
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/auth/login', [
            'credential' => 'test@example.com',
            'password' => 'wrongpassword',
            'device_name' => 'Test Device',
        ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);
    }

    // 6th attempt should be rate limited even with correct password
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertStatus(429);
});

// =====================================================
// API Rate Limiting Tests
// =====================================================

test('api endpoints have rate limiting', function () {
    config(['synapps.auth.api.rate_limiting.api_requests' => 60]);

    // Login first
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    // Make 60 requests (should all succeed)
    for ($i = 0; $i < 60; $i++) {
        $response = $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer '.$accessToken,
        ]);

        // If we hit rate limit early, stop
        if ($response->status() === 429) {
            break;
        }
    }

    // Next request should be rate limited
    $response = $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertStatus(429);
})->skip('This test makes too many requests and may be slow');

test('rate limit resets after decay period', function () {
    config([
        'synapps.auth.api.rate_limiting.login_attempts' => 2,
        'synapps.auth.api.rate_limiting.login_decay_minutes' => 1,
    ]);

    // Make 2 attempts
    for ($i = 0; $i < 2; $i++) {
        $this->postJson('/api/auth/login', [
            'credential' => 'test@example.com',
            'password' => 'password123',
            'device_name' => 'Test Device',
        ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);
    }

    // 3rd attempt should be blocked
    $response1 = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response1->assertStatus(429);

    // Wait for decay period (in real scenario)
    // Note: This test won't actually wait, just demonstrates the concept
    sleep(61); // Wait 61 seconds

    // After decay period, should be able to login again
    $response2 = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response2->assertSuccessful();
})->skip('This test requires actual time to pass');

test('rate limit returns proper JSON error response', function () {
    config(['synapps.auth.api.rate_limiting.login_attempts' => 2]);

    // Exhaust rate limit
    for ($i = 0; $i < 2; $i++) {
        $this->postJson('/api/auth/login', [
            'credential' => 'test@example.com',
            'password' => 'password123',
            'device_name' => 'Test Device',
        ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);
    }

    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertStatus(429)
        ->assertJsonStructure([
            'success',
            'message',
            'error',
        ])
        ->assertJson([
            'success' => false,
            'error' => 'rate_limit_exceeded',
        ]);

    expect($response->json('message'))->toContain('Too many');
});

// =====================================================
// Per-User vs Per-IP Rate Limiting Tests
// =====================================================

test('authenticated API requests are rate limited per user', function () {
    config(['synapps.auth.api.rate_limiting.api_requests' => 3]);

    // User 1 login
    $loginResponse1 = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $token1 = $loginResponse1->json('data.access_token');

    // User 2 login
    $user2 = User::factory()->create([
        'email' => 'user2@example.com',
        'password' => Hash::make('password123'),
    ]);
    $user2->roles()->attach($this->userRole);

    $loginResponse2 = $this->postJson('/api/auth/login', [
        'credential' => 'user2@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $token2 = $loginResponse2->json('data.access_token');

    // Make 3 requests for user1
    for ($i = 0; $i < 3; $i++) {
        $this->getJson('/api/auth/me', [
            'Authorization' => 'Bearer '.$token1,
        ]);
    }

    // User1 should be rate limited
    $response1 = $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer '.$token1,
    ]);

    // User2 should still work (separate rate limit)
    $response2 = $this->getJson('/api/auth/me', [
        'Authorization' => 'Bearer '.$token2,
    ]);

    $response1->assertStatus(429);
    $response2->assertSuccessful();
})->skip('This test may interfere with other tests due to rate limiting');

test('unauthenticated requests are rate limited per credential and IP', function () {
    config(['synapps.auth.api.rate_limiting.login_attempts' => 3]);

    // Make 3 requests with same credential from same IP
    for ($i = 0; $i < 3; $i++) {
        $this->postJson('/api/auth/login', [
            'credential' => 'any@example.com',
            'password' => 'anypassword',
            'device_name' => 'Test Device',
        ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);
    }

    // 4th request with same credential should be rate limited
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'any@example.com',
        'password' => 'password',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertStatus(429)
        ->assertJson([
            'success' => false,
            'error' => 'rate_limit_exceeded',
        ]);
});

// =====================================================
// Rate Limit Header Tests
// =====================================================

test('rate limit response includes retry-after header', function () {
    config(['synapps.auth.api.rate_limiting.login_attempts' => 2]);

    // Exhaust rate limit
    for ($i = 0; $i < 2; $i++) {
        $this->postJson('/api/auth/login', [
            'credential' => 'test@example.com',
            'password' => 'password123',
            'device_name' => 'Test Device',
        ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);
    }

    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertStatus(429);
    expect($response->headers->has('Retry-After') || $response->headers->has('X-RateLimit-Reset'))->toBeTrue();
});

// =====================================================
// Configuration Tests
// =====================================================

test('rate limit configuration can be customized', function () {
    // Set custom rate limit
    config(['synapps.auth.api.rate_limiting.login_attempts' => 10]);

    // Make 10 attempts
    for ($i = 0; $i < 10; $i++) {
        $response = $this->postJson('/api/auth/login', [
            'credential' => 'test@example.com',
            'password' => 'password123',
            'device_name' => 'Test Device',
        ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

        // Should not be rate limited yet
        expect($response->status())->not->toBe(429);
    }

    // 11th should be blocked
    $response = $this->postJson('/api/auth/login', [
        'credential' => 'test@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $response->assertStatus(429);
});
