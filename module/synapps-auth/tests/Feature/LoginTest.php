<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Notifications\SendOtpCode;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Disable 2FA and email verification for basic login tests
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.features.two_factor', false);
    Config::set('synapps.auth.security.require_2fa_for_dev', false);
    Config::set('synapps.auth.login_credential', 'both'); // Allow login with email or username

    // Create a test user
    $this->user = User::factory()->has(
        Role::factory()->admin()->has(
            RolePermission::factory()
                ->forModule('example', 'manage')
                ->fullCrud()
        )
    )->create([
        'email' => 'test@example.com',
        'username' => 'testuser',
        'password' => Hash::make('password123'),
        'two_factor_enabled' => false,
        'totp_enabled' => false,
        'failed_login_attempts' => 0,
        'blocked_until' => null,
    ]);
});

test('login page can be rendered', function () {
    $response = $this->get(route('auth.login'));

    $response->assertStatus(200);
    $response->assertSee('wire:'); // Check Livewire is present
});

test('users can authenticate with correct credentials', function () {
    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(backend_route(config('synapps.auth.routes.after_login')));

    expect(Auth::check())->toBeTrue();
    expect(Auth::user()->email)->toBe('test@example.com');
});

test('login redirects to the originally intended url when set', function () {
    session(['url.intended' => route('auth.profile.security')]);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('auth.profile.security'));

    expect(Auth::check())->toBeTrue();
});

test('users cannot authenticate with incorrect password', function () {
    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertSet('errorMessage', 'Invalid credentials.');

    expect(Auth::check())->toBeFalse();
});

test('users cannot authenticate with non-existent email', function () {
    Livewire::test(Login::class)
        ->set('credential', 'nonexistent@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertSet('errorMessage', 'Invalid credentials.');

    expect(Auth::check())->toBeFalse();
});

test('email is required for login', function () {
    Livewire::test(Login::class)
        ->set('credential', '')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasErrors(['credential' => 'required']);
});

test('password is required for login', function () {
    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', '')
        ->call('login')
        ->assertHasErrors(['password' => 'required']);
});

test('email must be valid email format', function () {
    // Set login mode to email only for this test
    Config::set('synapps.auth.login_credential', 'email');

    Livewire::test(Login::class)
        ->set('credential', 'not-an-email')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasErrors(['credential' => 'email']);
});

test('successful login records login attempt', function () {
    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $attempt = LoginAttempt::where('email', 'test@example.com')->first();

    expect($attempt)->not->toBeNull();
    expect($attempt->successful)->toBeTrue();
    expect($attempt->user_id)->toBe($this->user->id);
});

test('failed login records login attempt', function () {
    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login');

    $attempt = LoginAttempt::where('email', 'test@example.com')->first();

    expect($attempt)->not->toBeNull();
    expect($attempt->successful)->toBeFalse();
    expect($attempt->failure_reason)->toBe('invalid_password');
});

test('successful login logs user activity', function () {
    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $activity = UserActivity::where('user_id', $this->user->id)
        ->where('action', 'login')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toBe('User logged in successfully');
});

test('failed login increments failed attempts counter', function () {
    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login');

    $this->user->refresh();

    expect($this->user->failed_login_attempts)->toBe(1);
});

test('successful login resets failed attempts counter', function () {
    $this->user->update(['failed_login_attempts' => 3]);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $this->user->refresh();

    expect($this->user->failed_login_attempts)->toBe(0);
});

test('account is blocked after max failed attempts', function () {
    config(['synapps.auth.security.max_login_attempts' => 3]);

    // Make 3 failed attempts
    for ($i = 0; $i < 3; $i++) {
        Livewire::test(Login::class)
            ->set('credential', 'test@example.com')
            ->set('password', 'wrong-password')
            ->call('login');
    }

    $this->user->refresh();

    expect($this->user->isBlocked())->toBeTrue();
    expect($this->user->blocked_until)->not->toBeNull();
});

test('a locked account is only told "Invalid credentials", even with the right password', function () {
    $this->user->block(30);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertSet('errorMessage', 'Invalid credentials.');

    expect(Auth::check())->toBeFalse()
        ->and(LoginAttempt::latest('id')->value('failure_reason'))->toBe('account_blocked');
});

test('remember me functionality works', function () {
    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->set('remember', true)
        ->call('login')
        ->assertRedirect();

    // User should be authenticated
    expect(Auth::check())->toBeTrue();

    // Note: Auth::viaRemember() may not work reliably in Livewire tests
    // The remember functionality is tested by checking if remember token is set
    $user = Auth::user();
    expect($user->remember_token)->not->toBeNull();
});

test('2fa is required when enabled', function () {
    $this->user->update(['two_factor_enabled' => true, 'two_factor_secret' => '123456']);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertSet('requires2FA', true)
        ->assertSet('pendingUserId', $this->user->id);

    expect(Auth::check())->toBeFalse();
});

test('2fa verification with correct code authenticates user', function () {
    Notification::fake();

    Config::set('synapps.auth.features.two_factor', true);
    $this->user->update(['two_factor_enabled' => true]);

    // First call to login triggers 2FA
    $component = Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    // Retrieve the OTP from the notification (stored value is hashed)
    $generatedOtp = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    // Continue with the same component instance to verify 2FA
    $component
        ->set('twoFactorCode', $generatedOtp)
        ->call('verify2FA')
        ->assertRedirect(); // Just check for any redirect, not specific route

    expect(Auth::check())->toBeTrue();
});

test('2fa verification with incorrect code fails', function () {
    $this->user->update([
        'two_factor_enabled' => true,
        'two_factor_secret' => '123456',
        'two_factor_verified_at' => now()->addMinutes(10), // Set expiry to 10 minutes from now
    ]);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->set('twoFactorCode', '999999')
        ->call('verify2FA')
        ->assertSet('errorMessage', 'Invalid verification code. Please try again.');

    expect(Auth::check())->toBeFalse();
});

test('2fa can be cancelled', function () {
    $this->user->update(['two_factor_enabled' => true, 'two_factor_secret' => '123456']);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->call('cancel2FA')
        ->assertSet('requires2FA', false)
        ->assertSet('pendingUserId', null)
        ->assertSet('twoFactorCode', '');
});

// Password visibility toggle is handled via Alpine.js, not Livewire
// No backend test needed for this UI interaction

test('authenticated users are redirected from login page', function () {
    Auth::login($this->user);

    Livewire::test(Login::class)
        ->assertRedirect(backend_route(config('synapps.auth.routes.after_login')));
});

test('the IP block warning is shown under a failed sign-in', function () {
    Config::set('synapps.auth.security.ip_block_enabled', true);
    Config::set('synapps.auth.security.max_ip_login_attempts', 20);
    Config::set('synapps.auth.security.max_login_attempts', 5);
    BlockedIp::create(['ip_address' => '127.0.0.1', 'failed_attempts' => 4, 'last_failed_at' => now()]);

    Livewire::test(Login::class)
        ->set('credential', 'nobody@example.com')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertSet('errorMessage', 'Invalid credentials.')
        ->assertSee('Further failures will temporarily block sign-in from this network.');
});

test('password is cleared after failed login', function () {
    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertSet('password', '');
});

test('banned user cannot login', function () {
    // Ban the user
    $this->user->update([
        'status' => User::STATUS_BANNED,
        'status_reason' => 'Violated terms of service',
    ]);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertSet('errorMessage', 'Your account has been banned. Reason: Violated terms of service. Please contact support for assistance.');

    expect(Auth::check())->toBeFalse();
});

test('a banned account answers a wrong password like any other account', function () {
    $this->user->update([
        'status' => User::STATUS_BANNED,
        'status_reason' => 'Security violation',
    ]);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertSet('errorMessage', 'Invalid credentials.');

    expect(LoginAttempt::latest('id')->value('failure_reason'))->toBe('invalid_password');
});

test('banned user login records failed attempt with correct reason', function () {
    $this->user->update([
        'status' => User::STATUS_BANNED,
        'status_reason' => 'Spam',
    ]);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $attempt = LoginAttempt::where('email', 'test@example.com')
        ->latest()
        ->first();

    expect($attempt)->not->toBeNull();
    expect($attempt->successful)->toBeFalse();
    expect($attempt->failure_reason)->toBe('account_banned');
});

test('inactive user cannot login', function () {
    $this->user->update(['status' => User::STATUS_INACTIVE]);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertSet('errorMessage', 'Your account is currently inactive. Please contact support for assistance.');

    expect(Auth::check())->toBeFalse();
});

test('inactive user login records failed attempt with correct reason', function () {
    $this->user->update(['status' => User::STATUS_INACTIVE]);

    Livewire::test(Login::class)
        ->set('credential', 'test@example.com')
        ->set('password', 'password123')
        ->call('login');

    $attempt = LoginAttempt::where('email', 'test@example.com')
        ->latest()
        ->first();

    expect($attempt)->not->toBeNull();
    expect($attempt->successful)->toBeFalse();
    expect($attempt->failure_reason)->toBe('account_inactive');
});

test('the registration success flash is printed once on the login page', function () {
    // The alert used to be titled with registration_success while its body was
    // registration_success_verify, which opens with that same sentence. The locale is pinned so
    // the assertion cannot pass vacuously on a locale where the key resolves to something else.
    app()->setLocale('en');

    session()->flash('success', __('synauth::auth.messages.registration_success_verify'));

    $html = Livewire::test(Login::class)->html();

    expect(substr_count($html, __('synauth::auth.messages.registration_success')))->toBe(1);
});

test('the pending 2FA user id cannot be set from the browser', function () {
    Livewire::test(Login::class)->set('pendingUserId', $this->user->id);
})->throws(CannotUpdateLockedPropertyException::class);
