<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use VmEngine\SynAuth\Http\Middleware\Api\ValidateClientToken;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Testing\ApiTestHelpers;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.login_credential', 'both');
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.two_factor.api.enabled', false);

    $this->user = User::factory()->create([
        'email' => 'temp@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'password_change_required' => true,
    ]);
    $this->user->roles()->attach(Role::factory()->user()->create());

    $this->clientToken = ApiTestHelpers::makeClientToken();
});

function apiLoginAsTempUser(string $clientToken, string $password = 'password123'): TestResponse
{
    return test()->postJson('/api/auth/login', [
        'credential' => 'temp@example.com',
        'password' => $password,
        'device_name' => 'Test Device',
    ], [ValidateClientToken::HEADER_NAME => $clientToken]);
}

test('flagged user is refused API login and gets no tokens', function () {
    apiLoginAsTempUser($this->clientToken)
        ->assertForbidden()
        ->assertJson(['success' => false, 'error' => 'password_change_required']);

    expect(ApiToken::where('tokenable_id', $this->user->id)->exists())->toBeFalse();
});

test('refused API login is recorded with the password_change_required reason', function () {
    apiLoginAsTempUser($this->clientToken);

    expect(LoginAttempt::where('user_id', $this->user->id)
        ->where('failure_reason', 'password_change_required')
        ->exists())->toBeTrue();
});

test('wrong password still returns invalid_credentials for a flagged user', function () {
    apiLoginAsTempUser($this->clientToken, 'wrong-password')
        ->assertJson(['error' => 'invalid_credentials']);
});

test('unflagged user can log in via API', function () {
    $this->user->update(['password_change_required' => false]);

    apiLoginAsTempUser($this->clientToken)
        ->assertSuccessful()
        ->assertJsonStructure(['data' => ['access_token', 'refresh_token']]);
});

test('flagged user cannot refresh existing tokens', function () {
    $this->user->update(['password_change_required' => false]);
    $refreshToken = apiLoginAsTempUser($this->clientToken)->json('data.refresh_token');

    $this->user->update(['password_change_required' => true]);

    $this->postJson('/api/auth/refresh', ['refresh_token' => $refreshToken])
        ->assertJson(['success' => false, 'error' => 'password_change_required']);
});

test('user with an expired password is refused API login', function () {
    $this->user->update(['password_change_required' => false]);
    Config::set('synapps.auth.password.expiry.enabled', true);
    Config::set('synapps.auth.password.expiry.days', 30);
    $this->travel(31)->days();

    apiLoginAsTempUser($this->clientToken)
        ->assertForbidden()
        ->assertJson(['success' => false, 'error' => 'password_change_required']);

    expect(ApiToken::where('tokenable_id', $this->user->id)->exists())->toBeFalse();
});
