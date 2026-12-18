<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\OtpProtectionService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 15);
    Config::set('synapps.auth.otp_protection.token_ttl', 120);
    Config::set('synapps.auth.otp_protection.email_fallback', true);
    Config::set('synapps.auth.otp_protection.challenge_layout', 'guest');

    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'totp_enabled' => false,
    ]);

    $this->service = app(OtpProtectionService::class);
});

// ============================================
// getUserOtpMethod
// ============================================

test('getUserOtpMethod returns email for user without 2FA when fallback enabled', function () {
    expect($this->service->getUserOtpMethod($this->user))->toBe('email');
});

test('getUserOtpMethod returns none for user without 2FA when fallback disabled', function () {
    Config::set('synapps.auth.otp_protection.email_fallback', false);

    expect($this->service->getUserOtpMethod($this->user))->toBe('none');
});

test('getUserOtpMethod returns totp for user with TOTP enabled', function () {
    $this->user->update([
        'totp_enabled' => true,
        'totp_secret' => Crypt::encryptString('TESTSECRET'),
    ]);

    expect($this->service->getUserOtpMethod($this->user))->toBe('totp');
});

test('getUserOtpMethod returns email for user with email 2FA enabled', function () {
    $this->user->update(['two_factor_enabled' => true]);

    expect($this->service->getUserOtpMethod($this->user))->toBe('email');
});

// ============================================
// isRouteVerified / markRouteVerified
// ============================================

test('isRouteVerified returns false when no session data', function () {
    $request = Request::create('/sensitive-page');
    $request->setRouteResolver(fn () => new Route('GET', '/sensitive-page', []));

    expect($this->service->isRouteVerified($request, 15))->toBeFalse();
});

test('isRouteVerified returns true within remember window', function () {
    $request = Request::create('/sensitive-page');
    $request->setRouteResolver(fn () => new Route('GET', '/sensitive-page', []));

    $this->service->markRouteVerified($request);

    expect($this->service->isRouteVerified($request, 15))->toBeTrue();
});

test('isRouteVerified returns false when remember minutes is 0', function () {
    $request = Request::create('/sensitive-page');
    $request->setRouteResolver(fn () => new Route('GET', '/sensitive-page', []));

    $this->service->markRouteVerified($request);

    expect($this->service->isRouteVerified($request, 0))->toBeFalse();
});

test('different routes have independent verification', function () {
    $request1 = Request::create('/page-one');
    $request1->setRouteResolver(fn () => new Route('GET', '/page-one', []));

    $request2 = Request::create('/page-two');
    $request2->setRouteResolver(fn () => new Route('GET', '/page-two', []));

    $this->service->markRouteVerified($request1);

    expect($this->service->isRouteVerified($request1, 15))->toBeTrue();
    expect($this->service->isRouteVerified($request2, 15))->toBeFalse();
});

// ============================================
// markIntendedUrlVerified
// ============================================

test('markIntendedUrlVerified uses the route URI pattern so the middleware recognises the verification', function () {
    // Register a parameterised route the same way application code does.
    Illuminate\Support\Facades\Route::get('/client/{clientId}/providers/{id}/edit', fn () => 'ok')
        ->name('test.client.provider.edit');

    $intendedUrl = url('/client/5/providers/10/edit');

    $this->service->markIntendedUrlVerified($intendedUrl);

    // Simulate the subsequent request arriving at the middleware.
    $request = Request::create($intendedUrl);
    $matchedRoute = Illuminate\Support\Facades\Route::getRoutes()->match($request);
    $request->setRouteResolver(fn () => $matchedRoute);

    expect($this->service->isRouteVerified($request, 15))->toBeTrue();
});

test('different route patterns have independent verification keys', function () {
    // Use new Route() directly to avoid interference from the catch-all wildcard route
    // registered by synapps-fallback (/{path} with .* regex) which would otherwise
    // resolve all dynamically-registered test routes to the same URI pattern.
    $markingRequest = Request::create('/alpha/1');
    $markingRequest->setRouteResolver(fn () => new Route('GET', '/alpha/{id}', []));
    $this->service->markRouteVerified($markingRequest);

    $alphaRequest = Request::create('/alpha/99');
    $alphaRequest->setRouteResolver(fn () => new Route('GET', '/alpha/{id}', []));

    $betaRequest = Request::create('/beta/1');
    $betaRequest->setRouteResolver(fn () => new Route('GET', '/beta/{id}', []));

    // Same route pattern (different IDs) counts as verified.
    expect($this->service->isRouteVerified($alphaRequest, 15))->toBeTrue();
    // Different route pattern does not.
    expect($this->service->isRouteVerified($betaRequest, 15))->toBeFalse();
});

// ============================================
// generateActionToken / validateActionToken
// ============================================

test('generateActionToken creates a valid encrypted token', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    expect($token)->toBeString()->not->toBeEmpty();

    // Should be decryptable
    $raw = Crypt::decryptString($token);
    expect($raw)->toHaveLength(64);
});

test('validateActionToken returns data for valid token', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    $result = $this->service->validateActionToken($token, $this->user->id);

    expect($result)->toBeArray();
    expect($result['user_id'])->toBe($this->user->id);
    expect($result['purpose'])->toBe('test-purpose');
    expect($result['created_at'])->toBeInt();
});

test('validateActionToken is single-use', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    // First use succeeds
    $result = $this->service->validateActionToken($token, $this->user->id);
    expect($result)->toBeArray();

    // Second use fails
    $result2 = $this->service->validateActionToken($token, $this->user->id);
    expect($result2)->toBeFalse();
});

test('validateActionToken returns false for expired token', function () {
    Config::set('synapps.auth.otp_protection.token_ttl', 1); // 1 second

    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    // Wait for expiry
    sleep(2);

    $result = $this->service->validateActionToken($token, $this->user->id);
    expect($result)->toBeFalse();
});

test('validateActionToken returns false for wrong user', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    $result = $this->service->validateActionToken($token, 999);
    expect($result)->toBeFalse();
});

test('validateActionToken returns false for tampered token', function () {
    $result = $this->service->validateActionToken('tampered-token', $this->user->id);
    expect($result)->toBeFalse();
});

test('validateActionToken works without user ID check', function () {
    $token = $this->service->generateActionToken($this->user, 'test-purpose');

    $result = $this->service->validateActionToken($token);

    expect($result)->toBeArray();
    expect($result['user_id'])->toBe($this->user->id);
});

// ============================================
// Config defaults
// ============================================

test('getDefaultRememberMinutes returns config value', function () {
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 30);

    expect($this->service->getDefaultRememberMinutes())->toBe(30);
});

test('getDefaultChallengeLayout returns config value', function () {
    Config::set('synapps.auth.otp_protection.challenge_layout', 'app');

    expect($this->service->getDefaultChallengeLayout())->toBe('app');
});
