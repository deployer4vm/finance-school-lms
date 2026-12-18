<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\ForcePasswordChange;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\UserService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.password.expiry.enabled', false);
    Config::set('synapps.auth.password.expiry.days', 90);

    $this->user = User::factory()->create([
        'email' => 'expiry@example.com',
        'password' => Hash::make('OldPass123!'),
    ]);
});

// =====================================================
// Model rule
// =====================================================

test('creating a user stamps password_changed_at', function () {
    expect($this->user->password_changed_at)->not->toBeNull();
});

test('changing the password restamps password_changed_at', function () {
    $this->travel(10)->days();

    $this->user->update(['password' => Hash::make('NewPass123!')]);

    expect($this->user->fresh()->password_changed_at->isToday())->toBeTrue();
});

test('saving without a password change keeps password_changed_at', function () {
    $stamp = $this->user->password_changed_at;
    $this->travel(10)->days();

    $this->user->update(['name' => 'Renamed']);

    expect($this->user->fresh()->password_changed_at->equalTo($stamp))->toBeTrue();
});

test('password never expires when expiry is off globally and for the user', function () {
    $this->travel(1000)->days();

    expect($this->user->passwordExpiryDays())->toBeNull()
        ->and($this->user->passwordExpired())->toBeFalse()
        ->and($this->user->mustChangePassword())->toBeFalse();
});

test('global expiry applies the global days', function () {
    Config::set('synapps.auth.password.expiry.enabled', true);

    $this->travel(89)->days();
    expect($this->user->passwordExpired())->toBeFalse();

    $this->travel(2)->days();
    expect($this->user->passwordExpired())->toBeTrue()
        ->and($this->user->mustChangePassword())->toBeTrue();
});

test('per-user expiry works while global expiry is off, falling back to global days', function () {
    $this->user->update(['password_expiry_enabled' => true]);

    expect($this->user->passwordExpiryDays())->toBe(90);
});

test('per-user days override the global days', function () {
    Config::set('synapps.auth.password.expiry.enabled', true);
    $this->user->update(['password_expiry_enabled' => true, 'password_expiry_days' => 30]);

    $this->travel(31)->days();

    expect($this->user->passwordExpiryDays())->toBe(30)
        ->and($this->user->passwordExpired())->toBeTrue();
});

test('user without password_changed_at is never considered expired', function () {
    Config::set('synapps.auth.password.expiry.enabled', true);
    $this->user->forceFill(['password_changed_at' => null])->saveQuietly();

    $this->travel(1000)->days();

    expect($this->user->fresh()->passwordExpired())->toBeFalse();
});

test('temporary password flag alone still requires a change', function () {
    $this->user->update(['password_change_required' => true]);

    expect($this->user->mustChangePassword())->toBeTrue();
});

// =====================================================
// Enforcement
// =====================================================

test('user with an expired password is redirected to the change password page', function () {
    Config::set('synapps.auth.password.expiry.enabled', true);
    $this->travel(91)->days();

    $this->actingAs($this->user)
        ->get(route('auth.profile.edit'))
        ->assertRedirect(route('auth.password.change'));
});

test('change page shows the expired wording for an expired password', function () {
    Config::set('synapps.auth.password.expiry.enabled', true);
    $this->travel(91)->days();

    $this->actingAs($this->user)
        ->get(route('auth.password.change'))
        ->assertOk()
        ->assertSee(__('synauth::auth.password_change.subtitle_expired'));
});

test('expired user can set a new password, which restarts the clock and logs the expired action', function () {
    Config::set('synapps.auth.password.expiry.enabled', true);
    $this->travel(91)->days();

    Livewire::actingAs($this->user)
        ->test(ForcePasswordChange::class)
        ->set('password', 'Xk9#mTq2vLpR')
        ->set('password_confirmation', 'Xk9#mTq2vLpR')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $user = $this->user->fresh();

    expect($user->passwordExpired())->toBeFalse()
        ->and(Hash::check('Xk9#mTq2vLpR', $user->password))->toBeTrue()
        ->and(UserActivity::where('user_id', $user->id)->where('action', 'password.expired_changed')->exists())->toBeTrue()
        ->and(UserActivity::where('user_id', $user->id)->where('action', 'password.temporary_changed')->exists())->toBeFalse();
});

test('changeRequiredPassword logs the temporary action for a flagged user', function () {
    $this->user->update(['password_change_required' => true]);

    app(UserService::class)->changeRequiredPassword($this->user, 'Xk9#mTq2vLpR');

    expect(UserActivity::where('user_id', $this->user->id)->where('action', 'password.temporary_changed')->exists())->toBeTrue();
});

test('user whose password is no longer expired cannot save on the change page', function () {
    Config::set('synapps.auth.password.expiry.enabled', true);
    $this->travel(91)->days();

    $component = Livewire::actingAs($this->user)->test(ForcePasswordChange::class);

    $this->user->forceFill(['password_changed_at' => now()])->saveQuietly();

    $component
        ->set('password', 'Xk9#mTq2vLpR')
        ->set('password_confirmation', 'Xk9#mTq2vLpR')
        ->call('save')
        ->assertForbidden();
});
