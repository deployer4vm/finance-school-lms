<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\OtpVerifyAction;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SendOtpCode;
use VmEngine\SynAuth\Services\OtpProtectionService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 15);
    Config::set('synapps.auth.otp_protection.token_ttl', 120);
    Config::set('synapps.auth.otp_protection.email_fallback', true);
    Config::set('synapps.auth.features.two_factor', false);
    Config::set('synapps.auth.security.require_2fa_for_dev', false);

    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'totp_enabled' => false,
    ]);
});

test('component renders correctly', function () {
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->assertStatus(200)
        ->assertSee(__('synauth::otp_protect.code_label'));
});

test('component detects email OTP method for user without 2FA', function () {
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->assertSet('otpMethod', 'email');
});

test('requestVerification opens modal and sets purpose', function () {
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->dispatch('request-otp-verification', purpose: 'show-secret')
        ->assertSet('purpose', 'show-secret')
        ->assertDispatched('open-modal-otp-verify-action');
});

test('requestVerification with custom modal name', function () {
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class, ['modalName' => 'custom-modal'])
        ->dispatch('request-otp-verification', purpose: 'test')
        ->assertDispatched('open-modal-custom-modal');
});

test('sendOtp sends email OTP', function () {
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->call('sendOtp')
        ->assertSet('otpSent', true)
        ->assertSet('errorMessage', null);
});

test('verifyOtp with invalid code shows error', function () {
    // First send an OTP
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->call('sendOtp')
        ->set('otpCode', '000000')
        ->call('verifyOtp')
        ->assertSet('errorMessage', __('synauth::otp_protect.invalid_code'));
});

test('verifyOtp with valid code dispatches otp-verified event', function () {
    Notification::fake();

    // Generate OTP directly
    $service = app(OtpProtectionService::class);
    $service->sendOtp($this->user);

    // Get the plain OTP from notification (stored value is hashed)
    $otpCode = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->dispatch('request-otp-verification', purpose: 'show-data')
        ->set('otpCode', $otpCode)
        ->call('verifyOtp')
        ->assertDispatched('otp-verified')
        ->assertDispatched('close-modal-otp-verify-action');
});

test('cancel dispatches otp-cancelled event and closes modal', function () {
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->dispatch('request-otp-verification', purpose: 'test-cancel')
        ->call('cancel')
        ->assertDispatched('otp-cancelled')
        ->assertDispatched('close-modal-otp-verify-action');
});

test('toggleBackupCodeInput toggles state', function () {
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->assertSet('showBackupCodeInput', false)
        ->call('toggleBackupCodeInput')
        ->assertSet('showBackupCodeInput', true)
        ->call('toggleBackupCodeInput')
        ->assertSet('showBackupCodeInput', false);
});

test('verification token from otp-verified event is valid', function () {
    Notification::fake();

    // Generate OTP directly
    $service = app(OtpProtectionService::class);
    $service->sendOtp($this->user);

    // Get the plain OTP from notification (stored value is hashed)
    $otpCode = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    $component = Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->dispatch('request-otp-verification', purpose: 'verify-test')
        ->set('otpCode', $otpCode)
        ->call('verifyOtp');

    // Extract the dispatched event data
    $events = $component->effects['dispatches'] ?? [];
    $otpVerifiedEvent = collect($events)->firstWhere('name', 'otp-verified');

    expect($otpVerifiedEvent)->not->toBeNull();
    expect($otpVerifiedEvent['params']['purpose'])->toBe('verify-test');

    // Validate the token
    $token = $otpVerifiedEvent['params']['token'];
    $result = $service->validateActionToken($token, $this->user->id);

    expect($result)->toBeArray();
    expect($result['purpose'])->toBe('verify-test');
    expect($result['user_id'])->toBe($this->user->id);
});

test('requestVerification with rememberMinutes skips modal on repeat call within window', function () {
    Notification::fake();

    $service = app(OtpProtectionService::class);
    $service->sendOtp($this->user);
    $otpCode = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    // First call: no cache yet, modal opens and must be verified normally.
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->dispatch('request-otp-verification', purpose: 'remember-test', rememberMinutes: 15)
        ->assertDispatched('open-modal-otp-verify-action')
        ->set('otpCode', $otpCode)
        ->call('verifyOtp')
        ->assertDispatched('otp-verified');

    // Second call: purpose was marked verified, so it should bypass the modal entirely.
    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->dispatch('request-otp-verification', purpose: 'remember-test', rememberMinutes: 15)
        ->assertNotDispatched('open-modal-otp-verify-action')
        ->assertDispatched('otp-verified');
});

test('requestVerification without rememberMinutes always opens the modal', function () {
    Notification::fake();

    $service = app(OtpProtectionService::class);
    $service->sendOtp($this->user);
    $otpCode = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->dispatch('request-otp-verification', purpose: 'no-remember-test')
        ->set('otpCode', $otpCode)
        ->call('verifyOtp')
        ->assertDispatched('otp-verified');

    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->dispatch('request-otp-verification', purpose: 'no-remember-test')
        ->assertDispatched('open-modal-otp-verify-action');
});

test('requestVerification caps rememberMinutes to the configured default', function () {
    Config::set('synapps.auth.otp_protection.default_remember_minutes', 5);

    Livewire::actingAs($this->user)
        ->test(OtpVerifyAction::class)
        ->dispatch('request-otp-verification', purpose: 'cap-test', rememberMinutes: 999)
        ->assertSet('rememberMinutes', 5);
});
