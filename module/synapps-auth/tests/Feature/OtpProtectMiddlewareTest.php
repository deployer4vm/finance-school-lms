<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Http\Middleware\OtpProtect;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 15);
    Config::set('synapps.auth.otp_protection.token_ttl', 120);
    Config::set('synapps.auth.otp_protection.email_fallback', true);
    Config::set('synapps.auth.otp_protection.challenge_layout', 'guest');
    Config::set('synapps.auth.features.two_factor', false);
    Config::set('synapps.auth.security.require_2fa_for_dev', false);

    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'totp_enabled' => false,
    ]);

    $this->middleware = app(OtpProtect::class);
    $this->passthrough = fn (Request $request) => new Response('passed', 200);
});

function createRequest(string $uri, string $method = 'GET', array $headers = []): Request
{
    $request = Request::create($uri, $method);
    $request->setRouteResolver(fn () => new Route($method, ltrim($uri, '/'), []));

    foreach ($headers as $key => $value) {
        $request->headers->set($key, $value);
    }

    // Bind session to request
    $request->setLaravelSession(app('session.store'));

    return $request;
}

test('unauthenticated user passes through middleware', function () {
    Auth::shouldReceive('check')->andReturn(false);

    $request = createRequest('/sensitive-page');
    $response = $this->middleware->handle($request, $this->passthrough);

    expect($response->getStatusCode())->toBe(200);
    expect($response->getContent())->toBe('passed');
});

test('authenticated user without session verification is redirected to OTP challenge', function () {
    Auth::shouldReceive('check')->andReturn(true);

    $request = createRequest('/sensitive-page');
    $response = $this->middleware->handle($request, $this->passthrough);

    expect($response->getStatusCode())->toBe(302);
    expect($response->headers->get('Location'))->toContain('otp-challenge');
});

test('intended URL is stored in session on redirect', function () {
    Auth::shouldReceive('check')->andReturn(true);

    $request = createRequest('/sensitive-page');
    $this->middleware->handle($request, $this->passthrough);

    expect(session('otp_protect.intended_url'))->toContain('/sensitive-page');
});

test('remember minutes is stored in session from middleware parameter', function () {
    Auth::shouldReceive('check')->andReturn(true);

    $request = createRequest('/sensitive-page');
    $this->middleware->handle($request, $this->passthrough, '30');

    expect(session('otp_protect.remember_minutes'))->toBe(30);
});

test('layout is stored in session from middleware parameter', function () {
    Auth::shouldReceive('check')->andReturn(true);

    $request = createRequest('/sensitive-page');
    $this->middleware->handle($request, $this->passthrough, '15', 'app');

    expect(session('otp_protect.layout'))->toBe('app');
});

test('default layout from config is stored when not specified in middleware', function () {
    Auth::shouldReceive('check')->andReturn(true);

    $request = createRequest('/sensitive-page');
    $this->middleware->handle($request, $this->passthrough);

    expect(session('otp_protect.layout'))->toBe('guest');
});

test('otp-protect:0 always redirects even after verification', function () {
    Auth::shouldReceive('check')->andReturn(true);

    // Simulate a previous verification
    $routeHash = md5('sensitive-page');
    session(['otp_verified_at.'.$routeHash => now()->timestamp]);

    $request = createRequest('/sensitive-page');
    $response = $this->middleware->handle($request, $this->passthrough, '0');

    expect($response->getStatusCode())->toBe(302);
    expect($response->headers->get('Location'))->toContain('otp-challenge');
});

test('user passes through when route is verified within remember window', function () {
    Auth::shouldReceive('check')->andReturn(true);

    // Mark route as verified
    $routeHash = md5('sensitive-page');
    session(['otp_verified_at.'.$routeHash => now()->timestamp]);

    $request = createRequest('/sensitive-page');
    $response = $this->middleware->handle($request, $this->passthrough, '30');

    expect($response->getStatusCode())->toBe(200);
    expect($response->getContent())->toBe('passed');
});

test('different routes have independent verification', function () {
    Auth::shouldReceive('check')->andReturn(true);

    // Verify only page-one
    $routeHash = md5('page-one');
    session(['otp_verified_at.'.$routeHash => now()->timestamp]);

    // page-one passes
    $request1 = createRequest('/page-one');
    $response1 = $this->middleware->handle($request1, $this->passthrough, '15');
    expect($response1->getStatusCode())->toBe(200);

    // page-two still requires verification
    $request2 = createRequest('/page-two');
    $response2 = $this->middleware->handle($request2, $this->passthrough, '15');
    expect($response2->getStatusCode())->toBe(302);
});

test('default remember minutes from config is used when no parameter', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 60);

    $request = createRequest('/sensitive-page');
    $this->middleware->handle($request, $this->passthrough);

    expect(session('otp_protect.remember_minutes'))->toBe(60);
});

test('AJAX/Livewire requests get 403 instead of redirect', function () {
    Auth::shouldReceive('check')->andReturn(true);

    $request = createRequest('/sensitive-page', 'GET', ['X-Livewire' => 'true']);
    $response = $this->middleware->handle($request, $this->passthrough);

    expect($response->getStatusCode())->toBe(403);

    $json = json_decode($response->getContent(), true);
    expect($json)->toHaveKeys(['message', 'redirect']);
});
