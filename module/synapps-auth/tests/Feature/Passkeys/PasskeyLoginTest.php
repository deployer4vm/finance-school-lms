<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\PasskeyService;
use VmEngine\SynAuth\Testing\SoftwareAuthenticator;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.passkeys', true);
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.login_credential', 'email');
    RateLimiter::clear('synauth-passkey:127.0.0.1');

    $this->service = app(PasskeyService::class);
    $this->authenticator = SoftwareAuthenticator::for($this->service);
    $this->user = User::factory()->withTwoFactor()->create();
    $this->authenticator->enrol($this->service, $this->user);
});

test('the login page offers passkey sign-in and autofill when enabled', function () {
    $this->get(route('auth.login'))
        ->assertOk()
        ->assertSee('autocomplete="email webauthn"', false)
        ->assertSee('x-data="synauthPasskeyLogin"', false)
        ->assertSee(__('synauth::passkeys.login.button'));
});

test('the login page has no passkey UI when disabled', function () {
    Config::set('synapps.auth.features.passkeys', false);

    $this->get(route('auth.login'))
        ->assertOk()
        ->assertSee('autocomplete="email"', false)
        ->assertDontSee('synauthPasskeyLogin', false);
});

test('the flashed success alert carries morph markers so re-renders keep the passkey component', function () {
    // Without markers, the first re-render after a flash (e.g. "logged out") drops the alert and
    // the morph replaces the passkey block, detaching the Alpine instance mid sign-in.
    session()->flash('success', 'You have been logged out successfully.');

    expect(Livewire::test(Login::class)->html())
        ->toMatch('/<!--\[if BLOCK\]><!\[endif\]-->\s*<div[^>]*syn-alert syn-success/');
});

test('passkeyLoginOptions stores a sign-in challenge and returns it without re-rendering the form', function () {
    $effects = Livewire::test(Login::class)->call('passkeyLoginOptions')->effects;

    expect(session('synauth.passkeys.login'))->toBeArray()
        ->and($effects)->not->toHaveKey('html')
        ->and(json_decode($effects['returns'][0], true))->toHaveKey('challenge');
});

test('a valid passkey signs the user in without a 2FA step', function () {
    $response = $this->authenticator->login($this->service->loginOptions(), $this->user);

    Livewire::test(Login::class)
        ->call('loginWithPasskey', $response)
        ->assertSet('requires2FA', false)
        ->assertRedirect();

    expect(Auth::id())->toBe($this->user->id)
        ->and($this->user->fresh()->last_2fa_at)->not->toBeNull();
});

test('a failed passkey shows one generic message and records the attempt', function () {
    $response = $this->authenticator->login($this->service->loginOptions(), $this->user, userVerified: false);

    Livewire::test(Login::class)
        ->call('loginWithPasskey', $response)
        ->assertSet('errorMessage', __('synauth::passkeys.login.failed'))
        ->assertNoRedirect();

    expect(Auth::check())->toBeFalse()
        ->and(LoginAttempt::query()->where('failure_reason', 'invalid_passkey')->where('user_id', $this->user->id)->value('email'))
        ->toBe($this->user->email);
});

test('a sign-in with an unknown passkey is recorded without an account', function () {
    $stranger = SoftwareAuthenticator::for($this->service);

    Livewire::test(Login::class)
        ->call('loginWithPasskey', $stranger->login($this->service->loginOptions(), $this->user))
        ->assertSet('errorMessage', __('synauth::passkeys.login.failed'));

    expect(LoginAttempt::query()->where('failure_reason', 'invalid_passkey')->sole()->only('email', 'user_id'))
        ->toBe(['email' => '', 'user_id' => null]);
});

test('passkey sign-in is rate limited per IP', function () {
    foreach (range(1, 10) as $attempt) {
        RateLimiter::hit('synauth-passkey:127.0.0.1', 60);
    }

    Livewire::test(Login::class)
        ->call('loginWithPasskey', $this->authenticator->login($this->service->loginOptions(), $this->user))
        ->assertSet('errorMessage', __('synauth::passkeys.login.throttled'));

    expect(Auth::check())->toBeFalse();
});

test('passkey endpoints are 404 when the feature is off', function (string $method, array $arguments) {
    Config::set('synapps.auth.features.passkeys', false);

    Livewire::test(Login::class)->call($method, ...$arguments)->assertStatus(404);
})->with([
    ['passkeyLoginOptions', []],
    ['loginWithPasskey', ['{}']],
]);
