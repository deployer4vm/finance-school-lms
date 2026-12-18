<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Middleware\Api\ValidateClientToken;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SendOtpCode;
use VmEngine\SynAuth\Testing\ApiTestHelpers;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Configure for API testing
    Config::set('synapps.auth.login_credential', 'both');
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.features.two_factor', false);
    Config::set('synapps.auth.two_factor.api.enabled', true);
    Config::set('synapps.auth.two_factor.api.require_for_dev', true);

    // Create roles with different permission levels
    $this->adminRole = Role::factory()->admin()->create();
    $this->userRole = Role::factory()->user()->create();

    // Admin user with full permissions
    $this->adminUser = User::factory()->create([
        'email' => 'admin@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
    ]);
    $this->adminUser->roles()->attach($this->adminRole);

    // Create permission for admin
    RolePermission::factory()
        ->forRole($this->adminRole)
        ->forModule('blog', 'posts')
        ->fullCrud()
        ->create();

    // Regular user with limited permissions
    $this->regularUser = User::factory()->create([
        'email' => 'user@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
    ]);
    $this->regularUser->roles()->attach($this->userRole);

    // User only has read permission
    RolePermission::factory()
        ->forRole($this->userRole)
        ->forModule('blog', 'posts')
        ->create([
            'can_create' => false,
            'can_read' => true,
            'can_update' => false,
            'can_delete' => false,
        ]);

    // Dev user (bypasses all permissions)
    $this->devRole = Role::factory()->dev()->create();
    $this->devUser = User::factory()->withTwoFactor()->create([
        'email' => 'dev@example.com',
        'password' => Hash::make('password123'),
    ]);
    $this->devUser->roles()->attach($this->devRole);

    $this->clientToken = ApiTestHelpers::makeClientToken();

    // Create test routes
    Route::middleware(['api', 'auth:sanctum', 'api.auth', 'api.permission:blog.posts.create'])
        ->post('/test/api/posts/create', fn () => response()->json(['success' => true]));

    Route::middleware(['api', 'auth:sanctum', 'api.auth', 'api.permission:blog.posts.read'])
        ->get('/test/api/posts', fn () => response()->json(['success' => true]));

    Route::middleware(['api', 'auth:sanctum', 'api.auth', 'api.permission:blog.posts.update|blog.posts.delete'])
        ->put('/test/api/posts/1', fn () => response()->json(['success' => true]));

    // Ensure the synfallback catch-all is treated as a true fallback (checked last),
    // so dynamically registered test routes take priority over it.
    foreach (app('router')->getRoutes()->getRoutesByMethod()['GET'] ?? [] as $route) {
        if ($route->getName() === 'synfallback.dispatch') {
            $route->isFallback = true;
        }
    }
});

// =====================================================
// Permission Middleware Tests
// =====================================================

test('admin user can access endpoint with required permission', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'admin@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->postJson('/test/api/posts/create', [], [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();
});

test('user without permission gets 403', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'user@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    // User only has read permission, try to create
    $response = $this->postJson('/test/api/posts/create', [], [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertForbidden()
        ->assertJson([
            'success' => false,
            'error' => 'permission_denied',
        ]);
});

test('user with read permission can access read endpoint', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'user@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->getJson('/test/api/posts', [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();
});

test('dev user bypasses all permission checks', function () {
    // Dev user login requires 2FA
    Notification::fake();

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'dev@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    // Get temp token and plain OTP from notification (otp_code in DB is hashed)
    $tempToken = $loginResponse->json('data.temp_token');
    $otpCode = Notification::sent($this->devUser, SendOtpCode::class)->first()->code;

    // Verify 2FA
    $verifyResponse = $this->postJson('/api/auth/verify-2fa', [
        'temp_token' => $tempToken,
        'otp_code' => $otpCode,
    ]);

    $accessToken = $verifyResponse->json('data.access_token');

    // Dev user should access any endpoint regardless of permissions
    $response = $this->postJson('/test/api/posts/create', [], [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();
});

// =====================================================
// Multiple Permissions (OR Logic) Tests
// =====================================================

test('user with update permission can access endpoint requiring update OR delete', function () {
    // Give user update permission
    RolePermission::where('role_id', $this->userRole->id)
        ->where('module_slug', 'blog')
        ->where('feature_slug', 'posts')
        ->update(['can_update' => true]);

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'user@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    // Endpoint requires update OR delete (pipe-separated)
    $response = $this->putJson('/test/api/posts/1', [], [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();
});

test('user with delete permission can access endpoint requiring update OR delete', function () {
    // Give user delete permission
    RolePermission::where('role_id', $this->userRole->id)
        ->where('module_slug', 'blog')
        ->where('feature_slug', 'posts')
        ->update(['can_delete' => true]);

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'user@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->putJson('/test/api/posts/1', [], [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();
});

test('user with neither permission cannot access endpoint requiring update OR delete', function () {
    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'user@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    // User has only read permission, not update or delete
    $response = $this->putJson('/test/api/posts/1', [], [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertForbidden();
});

// =====================================================
// Role Middleware Tests
// =====================================================

test('role middleware allows users with correct role', function () {
    Route::middleware(['api', 'auth:sanctum', 'api.auth', 'api.role:admin'])
        ->get('/test/api/admin-only', fn () => response()->json(['success' => true]));

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'admin@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->getJson('/test/api/admin-only', [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();
});

test('role middleware denies users without correct role', function () {
    Route::middleware(['api', 'auth:sanctum', 'api.auth', 'api.role:admin'])
        ->get('/test/api/admin-only-2', fn () => response()->json(['success' => true]));

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'user@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->getJson('/test/api/admin-only-2', [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertForbidden();
});

test('role middleware supports OR logic with pipes', function () {
    Route::middleware(['api', 'auth:sanctum', 'api.auth', 'api.role:admin|editor'])
        ->get('/test/api/admin-or-editor', fn () => response()->json(['success' => true]));

    // Create editor role and user
    $editorRole = Role::factory()->create(['slug' => 'editor', 'level' => 8]);
    $editorUser = User::factory()->create([
        'email' => 'editor@example.com',
        'password' => Hash::make('password123'),
    ]);
    $editorUser->roles()->attach($editorRole);

    $loginResponse = $this->postJson('/api/auth/login', [
        'credential' => 'editor@example.com',
        'password' => 'password123',
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $this->clientToken]);

    $accessToken = $loginResponse->json('data.access_token');

    $response = $this->getJson('/test/api/admin-or-editor', [
        'Authorization' => 'Bearer '.$accessToken,
    ]);

    $response->assertSuccessful();
});

// =====================================================
// Permission Inheritance Tests
// =====================================================

test('user permissions inherit from role', function () {
    expect($this->adminUser->can('blog.posts.create'))->toBeTrue();
    expect($this->adminUser->can('blog.posts.read'))->toBeTrue();
    expect($this->adminUser->can('blog.posts.update'))->toBeTrue();
    expect($this->adminUser->can('blog.posts.delete'))->toBeTrue();
});

test('user without permission returns false', function () {
    expect($this->regularUser->can('blog.posts.create'))->toBeFalse();
    expect($this->regularUser->can('blog.posts.update'))->toBeFalse();
    expect($this->regularUser->can('blog.posts.delete'))->toBeFalse();

    expect($this->regularUser->can('blog.posts.read'))->toBeTrue();
});

test('dev user has all permissions', function () {
    expect($this->devUser->can('blog.posts.create'))->toBeTrue();
    expect($this->devUser->can('blog.posts.read'))->toBeTrue();
    expect($this->devUser->can('blog.posts.update'))->toBeTrue();
    expect($this->devUser->can('blog.posts.delete'))->toBeTrue();
    expect($this->devUser->can('any.random.permission'))->toBeTrue();
});
