<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Profile\Passkeys;
use VmEngine\SynAuth\Models\Passkey;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Notifications\PasskeyAdded;
use VmEngine\SynAuth\Notifications\PasskeyRemoved;
use VmEngine\SynAuth\Services\OtpProtectionService;
use VmEngine\SynAuth\Services\PasskeyService;
use VmEngine\SynAuth\Testing\SoftwareAuthenticator;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.passkeys', true);
    Notification::fake();

    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->service = app(PasskeyService::class);
    $this->authenticator = SoftwareAuthenticator::for($this->service);
});

/**
 * Run the add flow up to the browser step and return the registration options JSON.
 */
function profilePasskeysStartAdd(Testable $component, User $user): string
{
    $token = app(OtpProtectionService::class)->generateActionToken($user, 'passkey-add');
    $component->dispatch('otp-verified', token: $token, purpose: 'passkey-add')
        ->assertDispatched('synauth-passkey-register');

    return session('synauth.passkeys.registration')['options'];
}

test('adding a passkey asks for the OTP check first', function () {
    Livewire::test(Passkeys::class)
        ->call('addPasskey')
        ->assertDispatched('request-otp-verification', purpose: 'passkey-add');
});

test('a token issued for another purpose does not start registration', function () {
    $token = app(OtpProtectionService::class)->generateActionToken($this->user, 'impersonate');

    Livewire::test(Passkeys::class)
        ->dispatch('otp-verified', token: $token, purpose: 'passkey-add')
        ->assertNotDispatched('synauth-passkey-register');

    expect(session('synauth.passkeys.registration'))->toBeNull();
});

test('finishing registration saves the passkey, logs it, emails the user and opens rename', function () {
    $component = Livewire::test(Passkeys::class);
    $options = profilePasskeysStartAdd($component, $this->user);

    $component->call('finishRegistration', $this->authenticator->register($options))
        ->assertDispatched('open-modal-passkey-rename')
        ->assertSet('renameName', 'Passkey 1');

    expect($this->user->passkeys()->count())->toBe(1)
        ->and(UserActivity::query()->where('user_id', $this->user->id)->where('action', 'passkey.added')->exists())->toBeTrue();
    Notification::assertSentTo($this->user, PasskeyAdded::class, fn (PasskeyAdded $mail) => $mail->passkeyName === 'Passkey 1');
});

test('a failed registration saves nothing and sends nothing', function () {
    $component = Livewire::test(Passkeys::class);
    $options = profilePasskeysStartAdd($component, $this->user);

    $component->call('finishRegistration', $this->authenticator->register($options, userVerified: false))
        ->assertDispatched('notify');

    expect($this->user->passkeys()->count())->toBe(0);
    Notification::assertNothingSent();
});

test('a mail failure does not undo the new passkey', function () {
    Notification::shouldReceive('send')->andThrow(new RuntimeException('smtp down'));
    Exceptions::fake();

    $component = Livewire::test(Passkeys::class);
    $options = profilePasskeysStartAdd($component, $this->user);
    $component->call('finishRegistration', $this->authenticator->register($options));

    expect($this->user->passkeys()->count())->toBe(1);
    Exceptions::assertReported(RuntimeException::class);
});

test('renames a passkey and logs the change', function () {
    $passkey = Passkey::factory()->for($this->user)->create(['name' => 'Old']);

    Livewire::test(Passkeys::class)
        ->call('startRename', $passkey->id)
        ->set('renameName', 'Work laptop')
        ->call('saveRename')
        ->assertHasNoErrors()
        ->assertDispatched('close-modal-passkey-rename');

    expect($passkey->fresh()->name)->toBe('Work laptop')
        ->and(UserActivity::query()->where('action', 'passkey.renamed')->exists())->toBeTrue();
    Notification::assertNothingSent();
});

test('cannot rename another user\'s passkey', function () {
    $other = Passkey::factory()->create();

    Livewire::test(Passkeys::class)->call('startRename', $other->id)->assertStatus(404);
});

test('removes a passkey with its delete token and emails the user', function () {
    $passkey = Passkey::factory()->for($this->user)->create(['name' => 'Phone']);

    Livewire::test(Passkeys::class)
        ->call('remove', $passkey->delete_token)
        ->assertDispatched('synapse-confirmed');

    expect(Passkey::query()->find($passkey->id))->toBeNull()
        ->and(UserActivity::query()->where('action', 'passkey.removed')->exists())->toBeTrue();
    Notification::assertSentTo($this->user, PasskeyRemoved::class, fn (PasskeyRemoved $mail) => $mail->passkeyNames === ['Phone'] && ! $mail->removedByAdministrator);
});

test('a delete token for another user\'s passkey removes nothing', function () {
    $other = Passkey::factory()->create();

    Livewire::test(Passkeys::class)->call('remove', $other->delete_token)->assertDispatched('notify');

    expect(Passkey::query()->find($other->id))->not->toBeNull();
});

test('the Security page shows the Passkeys section only when enabled', function () {
    $this->get(route('auth.profile.security'))->assertSee(__('synauth::passkeys.profile.heading'));

    Config::set('synapps.auth.features.passkeys', false);
    $this->get(route('auth.profile.security'))->assertDontSee('synauthPasskeyRegister', false);
});
