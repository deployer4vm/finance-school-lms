<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\AcceptInvitation;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\InvitationService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.invitations', true);
    Notification::fake();

    $this->service = app(InvitationService::class);
    $this->user = User::factory()->unverified()->create(['name' => 'Rani', 'email' => 'rani@example.com']);
    $this->service->invite($this->user, null);
    $this->stamp = $this->service->stamp($this->user->refresh());
});

test('the invitation link shows the set-password form', function () {
    $this->get($this->service->acceptUrl($this->user))
        ->assertOk()
        ->assertSee(__('synauth::invitations.accept.title'))
        ->assertSee('rani@example.com');
});

test('the password fields carry no error styling before anything is submitted', function () {
    $this->get($this->service->acceptUrl($this->user))
        ->assertOk()
        ->assertDontSee('has-error', false);
});

test('an expired link says so and shows no account details', function () {
    $this->travel(49)->hours();

    $this->get($this->service->acceptUrl($this->user))
        ->assertOk()
        ->assertSee(__('synauth::invitations.accept.expired_title'))
        ->assertDontSee('rani@example.com');
});

test('a forged link is refused', function () {
    $this->get(route('auth.invitation.accept', ['user' => $this->user->id, 'stamp' => 'forged']))
        ->assertOk()
        ->assertSee(__('synauth::invitations.accept.invalid_title'))
        ->assertDontSee('rani@example.com');
});

test('the page is 404 when invitations are off', function () {
    Config::set('synapps.auth.features.invitations', false);

    $this->get($this->service->acceptUrl($this->user))->assertNotFound();
});

test('setting a password finishes the invitation and sends the user to sign in', function () {
    Livewire::test(AcceptInvitation::class, ['user' => $this->user->id, 'stamp' => $this->stamp])
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->call('accept')
        ->assertHasNoErrors()
        ->assertRedirect(route('auth.login'));

    $this->user->refresh();
    expect(Hash::check('SecurePass123!', $this->user->password))->toBeTrue()
        ->and($this->user->invited_at)->toBeNull()
        ->and($this->user->email_verified_at)->not->toBeNull();
});

test('a weak password is rejected and the invitation stays pending', function () {
    Livewire::test(AcceptInvitation::class, ['user' => $this->user->id, 'stamp' => $this->stamp])
        ->set('password', 'short')
        ->set('password_confirmation', 'short')
        ->call('accept')
        ->assertHasErrors('password')
        ->assertSee('has-error', false);

    expect($this->user->refresh()->invited_at)->not->toBeNull();
});

test('a link that expires while the form is open sets no password', function () {
    $component = Livewire::test(AcceptInvitation::class, ['user' => $this->user->id, 'stamp' => $this->stamp]);
    $this->travel(49)->hours();

    $component->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->call('accept')
        ->assertSet('state', InvitationService::STATE_EXPIRED)
        ->assertNoRedirect();

    expect($this->user->refresh()->invited_at)->not->toBeNull();
});

test('the invited user cannot be swapped from the browser', function () {
    Livewire::test(AcceptInvitation::class, ['user' => $this->user->id, 'stamp' => $this->stamp])
        ->set('userId', User::factory()->create()->id);
})->throws(CannotUpdateLockedPropertyException::class);
