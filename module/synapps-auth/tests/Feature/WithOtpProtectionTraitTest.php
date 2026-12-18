<?php

declare(strict_types=1);

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\Livewire;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\OtpProtectionService;
use VmEngine\SynAuth\Traits\WithOtpProtection;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.otp_protection.token_ttl', 120);
    Config::set('synapps.auth.otp_protection.email_fallback', true);

    $this->user = User::factory()->create([
        'email' => 'trait-user@example.com',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'totp_enabled' => false,
    ]);

    $this->service = app(OtpProtectionService::class);

    Livewire::component('test-otp-trait-component', TestOtpTraitComponent::class);
});

test('requireOtp dispatches request-otp-verification event with purpose', function () {
    Livewire::actingAs($this->user)
        ->test(TestOtpTraitComponent::class)
        ->call('triggerRequireOtp', 'save-something')
        ->assertDispatched('request-otp-verification', purpose: 'save-something');
});

test('validateOtpToken returns true for a valid token', function () {
    $token = $this->service->generateActionToken($this->user, 'unit-test');

    Livewire::actingAs($this->user)
        ->test(TestOtpTraitComponent::class)
        ->call('triggerValidate', $token)
        ->assertSet('lastValidation', true);
});

test('validateOtpToken returns false for a consumed token', function () {
    $token = $this->service->generateActionToken($this->user, 'unit-test');

    // Consume the token once directly via the service
    $first = $this->service->validateActionToken($token, $this->user->id);
    expect($first)->toBeArray();

    // Second attempt via the trait should fail
    Livewire::actingAs($this->user)
        ->test(TestOtpTraitComponent::class)
        ->call('triggerValidate', $token)
        ->assertSet('lastValidation', false);
});

test('validateOtpToken returns false when authenticated user does not own the token', function () {
    $other = User::factory()->create([
        'email' => 'other@example.com',
        'password' => Hash::make('password123'),
    ]);

    $token = $this->service->generateActionToken($other, 'unit-test');

    Livewire::actingAs($this->user)
        ->test(TestOtpTraitComponent::class)
        ->call('triggerValidate', $token)
        ->assertSet('lastValidation', false);
});

test('validateOtpToken returns false for an expired token', function () {
    Config::set('synapps.auth.otp_protection.token_ttl', 1);

    $token = $this->service->generateActionToken($this->user, 'unit-test');

    sleep(2);

    Livewire::actingAs($this->user)
        ->test(TestOtpTraitComponent::class)
        ->call('triggerValidate', $token)
        ->assertSet('lastValidation', false);
});

test('validateOtpToken returns false for a tampered or malformed token', function () {
    Livewire::actingAs($this->user)
        ->test(TestOtpTraitComponent::class)
        ->call('triggerValidate', 'not-a-real-token')
        ->assertSet('lastValidation', false);
});

class TestOtpTraitComponent extends Component
{
    use WithOtpProtection;

    public ?bool $lastValidation = null;

    public function triggerRequireOtp(string $purpose): void
    {
        $this->requireOtp($purpose);
    }

    public function triggerValidate(string $token): void
    {
        $this->lastValidation = $this->validateOtpToken($token);
    }

    public function render(): View
    {
        return view()->file(__DIR__.'/../stubs/empty-view.blade.php');
    }
}
