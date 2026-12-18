<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Http\Middleware\Refresh2FA;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.two_factor.session_refresh.enabled', true);
    Config::set('synapps.auth.two_factor.session_refresh.dev.enabled', true);
    Config::set('synapps.auth.two_factor.session_refresh.dev.interval_hours', 24);
    Config::set('synapps.auth.two_factor.session_refresh.users.enabled', true);
    Config::set('synapps.auth.two_factor.session_refresh.users.interval_hours', 24);

    $this->devRole = Role::factory()->dev()->create();
    $this->userRole = Role::factory()->user()->create();

    $this->devUser = User::factory()->create([
        'status' => User::STATUS_ACTIVE,
        'password' => Hash::make('password'),
    ]);
    $this->devUser->roles()->attach($this->devRole);

    $this->regularUser = User::factory()->create([
        'status' => User::STATUS_ACTIVE,
        'password' => Hash::make('password'),
    ]);
    $this->regularUser->roles()->attach($this->userRole);

    $this->middleware = app(Refresh2FA::class);
    $this->passthrough = fn (Request $request) => new Response('passed', 200);
});

function refreshRequest(string $uri = '/dashboard', array $headers = []): Request
{
    $request = Request::create($uri, 'GET');
    $request->setRouteResolver(fn () => new Route('GET', ltrim($uri, '/'), []));

    foreach ($headers as $key => $value) {
        $request->headers->set($key, $value);
    }

    $request->setLaravelSession(app('session.store'));

    return $request;
}

test('feature disabled lets every user through', function () {
    Config::set('synapps.auth.two_factor.session_refresh.enabled', false);

    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->devUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->devUser->forceFill(['last_2fa_at' => now()->subHours(48)])->save();

    $response = $this->middleware->handle(refreshRequest(), $this->passthrough);

    expect($response->getStatusCode())->toBe(200);
});

test('unauthenticated request passes through', function () {
    Auth::shouldReceive('check')->andReturn(false);

    $response = $this->middleware->handle(refreshRequest(), $this->passthrough);

    expect($response->getStatusCode())->toBe(200);
});

test('dev user with stale last_2fa_at and via-remember session is redirected to challenge', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->devUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->devUser->forceFill(['last_2fa_at' => now()->subHours(25)])->save();

    $response = $this->middleware->handle(refreshRequest('/dashboard'), $this->passthrough);

    expect($response->getStatusCode())->toBe(302);
    expect($response->headers->get('Location'))->toContain('otp-challenge');
    expect(session('otp_protect.session_refresh'))->toBeTrue();
    expect(session('otp_protect.intended_url'))->toContain('/dashboard');
});

test('dev user with fresh last_2fa_at and via-remember session passes', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->devUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->devUser->forceFill(['last_2fa_at' => now()->subHours(2)])->save();

    $response = $this->middleware->handle(refreshRequest(), $this->passthrough);

    expect($response->getStatusCode())->toBe(200);
    expect(session('2fa_session_validated'))->toBeTrue();
});

test('dev scope disabled lets dev user through even when stale', function () {
    Config::set('synapps.auth.two_factor.session_refresh.dev.enabled', false);

    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->devUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->devUser->forceFill(['last_2fa_at' => now()->subDays(7)])->save();

    $response = $this->middleware->handle(refreshRequest(), $this->passthrough);

    expect($response->getStatusCode())->toBe(200);
});

test('regular user with stale timestamp and via-remember is redirected when users scope enabled', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->regularUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->regularUser->forceFill(['last_2fa_at' => now()->subHours(25)])->save();

    $response = $this->middleware->handle(refreshRequest(), $this->passthrough);

    expect($response->getStatusCode())->toBe(302);
});

test('regular user passes when users scope is disabled', function () {
    Config::set('synapps.auth.two_factor.session_refresh.users.enabled', false);

    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->regularUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->regularUser->forceFill(['last_2fa_at' => now()->subDays(7)])->save();

    $response = $this->middleware->handle(refreshRequest(), $this->passthrough);

    expect($response->getStatusCode())->toBe(200);
});

test('fresh login (no via-remember) skips the refresh prompt', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->devUser);
    Auth::shouldReceive('viaRemember')->andReturn(false);

    $this->devUser->forceFill(['last_2fa_at' => null])->save();

    $response = $this->middleware->handle(refreshRequest(), $this->passthrough);

    expect($response->getStatusCode())->toBe(200);
    expect(session('2fa_session_validated'))->toBeTrue();
});

test('interval_hours zero forces challenge on every via-remember session', function () {
    Config::set('synapps.auth.two_factor.session_refresh.dev.interval_hours', 0);

    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->devUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->devUser->forceFill(['last_2fa_at' => now()])->save();

    $response = $this->middleware->handle(refreshRequest(), $this->passthrough);

    expect($response->getStatusCode())->toBe(302);
});

test('null last_2fa_at on via-remember session forces challenge', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->devUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->devUser->forceFill(['last_2fa_at' => null])->save();

    $response = $this->middleware->handle(refreshRequest(), $this->passthrough);

    expect($response->getStatusCode())->toBe(302);
});

test('Livewire request gets 403 with redirect payload', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->devUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->devUser->forceFill(['last_2fa_at' => now()->subHours(48)])->save();

    $request = refreshRequest('/dashboard', ['X-Livewire' => 'true']);
    $response = $this->middleware->handle($request, $this->passthrough);

    expect($response->getStatusCode())->toBe(403);
    $body = json_decode($response->getContent(), true);
    expect($body)->toHaveKeys(['message', 'redirect']);
});

test('once validated, subsequent requests pass without re-checking', function () {
    Auth::shouldReceive('check')->andReturn(true);
    Auth::shouldReceive('user')->andReturn($this->devUser);
    Auth::shouldReceive('viaRemember')->andReturn(true);

    $this->devUser->forceFill(['last_2fa_at' => now()->subHours(2)])->save();

    $request = refreshRequest();

    $first = $this->middleware->handle($request, $this->passthrough);
    expect($first->getStatusCode())->toBe(200);
    expect(session('2fa_session_validated'))->toBeTrue();

    // Even if the user becomes stale mid-session, the validated flag wins.
    $this->devUser->forceFill(['last_2fa_at' => now()->subHours(48)])->save();

    $second = $this->middleware->handle($request, $this->passthrough);
    expect($second->getStatusCode())->toBe(200);
});
