<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\ForgotPassword;
use VmEngine\SynAuth\Livewire\ResetPassword;
use VmEngine\SynAuth\Models\PasswordResetToken;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\ResetPassword as ResetPasswordNotification;
use VmEngine\SynAuth\Services\AuthService;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Configure for testing
    Config::set('synapps.auth.login_credential', 'both'); // Allow email or username
    Config::set('synapps.auth.features.email_verification', false);

    // Create a test user
    $this->user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('OldPassword123!'),
    ]);
});

test('forgot password page can be rendered', function () {
    $response = $this->get(route('auth.password.request'));

    $response->assertStatus(200);
    $response->assertSee('wire:'); // Check Livewire is present
});

test('users can request password reset link', function () {
    Notification::fake();

    Livewire::test(ForgotPassword::class)
        ->set('credential', 'test@example.com')
        ->call('sendResetLink')
        ->assertHasNoErrors()
        ->assertSet('successMessage', 'If an account exists with that credential, you will receive a password reset link shortly.');

    // Assert notification was sent
    Notification::assertSentTo($this->user, ResetPasswordNotification::class);

    // Assert token was created in database
    $this->assertDatabaseHas('password_reset_tokens', [
        'email' => 'test@example.com',
    ]);
});

test('password reset request with non-existent email returns success message for security', function () {
    Notification::fake();

    Livewire::test(ForgotPassword::class)
        ->set('credential', 'nonexistent@example.com')
        ->call('sendResetLink')
        ->assertHasNoErrors()
        ->assertSet('successMessage', 'If an account exists with that credential, you will receive a password reset link shortly.');

    // Assert no notification was sent
    Notification::assertNothingSent();
});

test('password reset request validates email format', function () {
    // Set login mode to email only for this test
    Config::set('synapps.auth.login_credential', 'email');

    Livewire::test(ForgotPassword::class)
        ->set('credential', 'invalid-email')
        ->call('sendResetLink')
        ->assertHasErrors(['credential']);
});

test('password reset request requires email', function () {
    Livewire::test(ForgotPassword::class)
        ->set('credential', '')
        ->call('sendResetLink')
        ->assertHasErrors(['credential']);
});

test('reset password page can be rendered with valid token', function () {
    // Create a reset token
    $token = Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    $response = $this->get(route('auth.password.reset', [
        'token' => $token,
        'email' => 'test@example.com',
    ]));

    $response->assertStatus(200);
    $response->assertSee('wire:'); // Check Livewire is present
});

test('users can reset password with valid token', function () {
    // Create a reset token
    $token = Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    Livewire::test(ResetPassword::class, [
        'token' => $token,
        'email' => 'test@example.com',
    ])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('auth.login'));

    // Verify password was updated
    $this->user->refresh();
    expect(Hash::check('NewPassword123!', $this->user->password))->toBeTrue();

    // Verify token was deleted
    expect(PasswordResetToken::where('email', 'test@example.com')->exists())->toBeFalse();
});

test('password reset fails with invalid token', function () {
    Livewire::test(ResetPassword::class, [
        'token' => 'invalid-token',
        'email' => 'test@example.com',
    ])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->call('resetPassword')
        ->assertSet('errorMessage', 'Invalid or expired reset token.');
});

test('password reset fails with expired token', function () {
    // Create an expired token (older than 60 minutes)
    $token = Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now()->subMinutes(61),
    ]);

    Livewire::test(ResetPassword::class, [
        'token' => $token,
        'email' => 'test@example.com',
    ])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->call('resetPassword')
        ->assertSet('errorMessage', 'Invalid or expired reset token.');

    // Note: Token is marked as expired during validation in mount, so it's treated as invalid
    // The specific "expired" error message would only appear if validation passed but the token was expired
});

test('password reset validates password requirements', function () {
    $token = Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    // Test weak password
    Livewire::test(ResetPassword::class, [
        'token' => $token,
        'email' => 'test@example.com',
    ])
        ->set('password', 'weak')
        ->set('password_confirmation', 'weak')
        ->call('resetPassword')
        ->assertHasErrors(['password']);
});

test('password reset requires password confirmation to match', function () {
    $token = Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    Livewire::test(ResetPassword::class, [
        'token' => $token,
        'email' => 'test@example.com',
    ])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'DifferentPassword123!')
        ->call('resetPassword')
        ->assertHasErrors(['password']);
});

test('password reset clears failed login attempts', function () {
    // Set failed login attempts
    $this->user->update(['failed_login_attempts' => 3]);

    $token = Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    Livewire::test(ResetPassword::class, [
        'token' => $token,
        'email' => 'test@example.com',
    ])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->call('resetPassword')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect($this->user->failed_login_attempts)->toBe(0);
});

test('password reset unblocks blocked user', function () {
    // Block the user
    $this->user->block(30);

    $token = Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    Livewire::test(ResetPassword::class, [
        'token' => $token,
        'email' => 'test@example.com',
    ])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->call('resetPassword')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect($this->user->isBlocked())->toBeFalse();
});

test('old reset tokens are deleted when requesting new one', function () {
    Notification::fake();

    // Create old token
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make('old-token'),
        'created_at' => now()->subMinutes(10),
    ]);

    // Request new token
    Livewire::test(ForgotPassword::class)
        ->set('credential', 'test@example.com')
        ->call('sendResetLink')
        ->assertHasNoErrors();

    // Assert only one token exists
    $tokens = PasswordResetToken::where('email', 'test@example.com')->get();

    expect($tokens)->toHaveCount(1);
});

test('password reset clears the password change required flag', function () {
    $this->user->update(['password_change_required' => true]);

    $token = Str::random(64);
    PasswordResetToken::create([
        'email' => 'test@example.com',
        'token' => Hash::make($token),
        'created_at' => now(),
    ]);

    Livewire::test(ResetPassword::class, [
        'token' => $token,
        'email' => 'test@example.com',
    ])
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->call('resetPassword')
        ->assertHasNoErrors();

    expect($this->user->fresh()->password_change_required)->toBeFalse();
});

test('a password reset ends a pending invitation', function () {
    $this->user->forceFill(['invited_at' => now()])->save();
    $token = Str::random(64);
    PasswordResetToken::create(['email' => $this->user->email, 'token' => Hash::make($token), 'created_at' => now()]);

    $result = app(AuthService::class)->resetPassword($this->user->email, 'NewPassword123!', $token);

    expect($result['success'])->toBeTrue()
        ->and($this->user->refresh()->invited_at)->toBeNull();
});

test('the reset form shows no error styling until a submit fails', function () {
    $token = Str::random(64);
    PasswordResetToken::create(['email' => 'test@example.com', 'token' => Hash::make($token), 'created_at' => now()]);

    Livewire::test(ResetPassword::class, ['token' => $token, 'email' => 'test@example.com'])
        ->assertSee('name="password"', false)
        ->assertDontSee('has-error', false)
        ->set('password', 'weak')
        ->set('password_confirmation', 'weak')
        ->call('resetPassword')
        ->assertHasErrors('password')
        ->assertSee('has-error', false);
});
