<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use VmEngine\SynAuth\Http\Middleware\RequirePasswordChange;
use VmEngine\SynAuth\Livewire\ForcePasswordChange;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\UserService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.email_verification', false);

    $this->user = User::factory()->create([
        'email' => 'temp@example.com',
        'password' => Hash::make('TempPass123!'),
        'password_change_required' => true,
    ]);
});

// =====================================================
// Service
// =====================================================

test('changeRequiredPassword sets the new password, clears the flag and logs its own action', function () {
    app(UserService::class)->changeRequiredPassword($this->user, 'Xk9#mTq2vLpR');

    $this->user->refresh();

    expect(Hash::check('Xk9#mTq2vLpR', $this->user->password))->toBeTrue()
        ->and($this->user->password_change_required)->toBeFalse()
        ->and(UserActivity::where('user_id', $this->user->id)->where('action', 'password.temporary_changed')->exists())->toBeTrue()
        ->and(UserActivity::where('user_id', $this->user->id)->where('action', 'password.changed')->exists())->toBeFalse();
});

// =====================================================
// Change page
// =====================================================

test('flagged user can open the change password page', function () {
    $this->actingAs($this->user)
        ->get(route('auth.password.change'))
        ->assertOk()
        ->assertSeeLivewire(ForcePasswordChange::class);
});

test('unflagged user is redirected away from the change password page', function () {
    $this->user->update(['password_change_required' => false]);

    Livewire::actingAs($this->user)
        ->test(ForcePasswordChange::class)
        ->assertRedirect();
});

test('change password rejects a weak password', function () {
    Livewire::actingAs($this->user)
        ->test(ForcePasswordChange::class)
        ->set('password', 'weak')
        ->set('password_confirmation', 'weak')
        ->call('save')
        ->assertHasErrors(['password']);

    expect($this->user->fresh()->password_change_required)->toBeTrue();
});

test('the change form shows no error styling until a submit fails', function () {
    Livewire::actingAs($this->user)
        ->test(ForcePasswordChange::class)
        ->assertSee('name="password"', false)
        ->assertDontSee('has-error', false)
        ->set('password', 'weak')
        ->set('password_confirmation', 'weak')
        ->call('save')
        ->assertHasErrors(['password'])
        ->assertSee('has-error', false);
});

test('change password rejects reusing the temporary password', function () {
    Livewire::actingAs($this->user)
        ->test(ForcePasswordChange::class)
        ->set('password', 'TempPass123!')
        ->set('password_confirmation', 'TempPass123!')
        ->call('save')
        ->assertHasErrors(['password']);

    expect($this->user->fresh()->password_change_required)->toBeTrue();
});

test('change password requires matching confirmation', function () {
    Livewire::actingAs($this->user)
        ->test(ForcePasswordChange::class)
        ->set('password', 'Xk9#mTq2vLpR')
        ->set('password_confirmation', 'Different#123')
        ->call('save')
        ->assertHasErrors(['password']);
});

test('unflagged user cannot use the change page to skip the profile OTP', function () {
    $component = Livewire::actingAs($this->user)->test(ForcePasswordChange::class);

    $this->user->update(['password_change_required' => false]);

    $component
        ->set('password', 'Xk9#mTq2vLpR')
        ->set('password_confirmation', 'Xk9#mTq2vLpR')
        ->call('save')
        ->assertForbidden();

    expect(Hash::check('TempPass123!', $this->user->fresh()->password))->toBeTrue();
});

test('successful change clears the flag and redirects', function () {
    Livewire::actingAs($this->user)
        ->test(ForcePasswordChange::class)
        ->set('password', 'Xk9#mTq2vLpR')
        ->set('password_confirmation', 'Xk9#mTq2vLpR')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $this->user->refresh();

    expect($this->user->password_change_required)->toBeFalse()
        ->and(Hash::check('Xk9#mTq2vLpR', $this->user->password))->toBeTrue();
});

// =====================================================
// Middleware
// =====================================================

test('flagged user is redirected to the change password page', function () {
    $this->actingAs($this->user)
        ->get(route('auth.profile.edit'))
        ->assertRedirect(route('auth.password.change'));
});

test('unflagged user is not redirected', function () {
    $this->user->update(['password_change_required' => false]);

    $response = $this->actingAs($this->user)->get(route('auth.profile.edit'));

    expect($response->headers->get('Location'))->not->toBe(route('auth.password.change'));
});

test('guest is not affected by the middleware', function () {
    $this->get(route('auth.login'))->assertOk();
});

test('flagged user can still log out', function () {
    $this->actingAs($this->user)
        ->post(route('auth.logout.frontend'))
        ->assertRedirect();

    $this->assertGuest();
});

test('middleware is registered as livewire persistent middleware', function () {
    expect(Livewire::getPersistentMiddleware())->toContain(RequirePasswordChange::class);
});
