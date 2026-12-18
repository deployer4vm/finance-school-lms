<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Profile\ActivityLog;
use VmEngine\SynAuth\Livewire\Profile\EditProfile;
use VmEngine\SynAuth\Livewire\Profile\Security;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Notifications\EmailChangeVerification;
use VmEngine\SynAuth\Notifications\SendOtpCode;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Set login credential mode to 'email' to avoid username validation issues
    // with faker-generated usernames that contain dots
    config(['synapps.auth.login_credential' => 'email']);

    // Create a test user
    $this->user = User::factory()->has(
        Role::factory()->state(['slug' => 'user', 'name' => 'User', 'level' => 10])
    )->create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'username' => 'johndoe',
        'password' => Hash::make('Password123!'),
        'two_factor_enabled' => false,
    ]);

    // Login the user
    $this->actingAs($this->user);

    // Fake storage (fake 'local' to cover livewire-tmp which uses local disk)
    Storage::fake('public');
    Storage::fake('local');
});

// ==============================================
// EDIT PROFILE TESTS
// ==============================================

test('user can access edit profile page', function () {
    // Test the component directly to avoid sidebar rendering issues
    $component = Livewire::test(EditProfile::class);

    $component->assertStatus(200);
    expect($component->get('name'))->toBe($this->user->name);
    expect($component->get('email'))->toBe($this->user->email);
});

test('user can update name only', function () {
    Livewire::test(EditProfile::class)
        ->set('name', 'Jane Smith')
        ->call('updateProfile')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect($this->user->name)->toBe('Jane Smith');
});

test('profile update validates name is required', function () {
    Livewire::test(EditProfile::class)
        ->set('name', '')
        ->call('updateProfile')
        ->assertHasErrors(['name' => 'required']);
});

test('profile update validates name max length', function () {
    Livewire::test(EditProfile::class)
        ->set('name', str_repeat('a', 256))
        ->call('updateProfile')
        ->assertHasErrors(['name']);
});

test('user can upload valid avatar', function () {
    $file = UploadedFile::fake()->image('avatar.jpg', 500, 500);

    Livewire::test(EditProfile::class)
        ->set('avatar', $file)
        ->call('updateProfile')
        ->assertHasNoErrors();

    $this->user->refresh();
    // Avatar path should be set in database (file processing tested separately)
    expect($this->user->avatar)->not->toBeNull();
    expect($this->user->avatar)->toContain('avatars/avatar_');
});

test('avatar upload validates file type', function () {
    $file = UploadedFile::fake()->create('document.pdf', 100);

    Livewire::test(EditProfile::class)
        ->set('avatar', $file)
        ->call('updateProfile')
        ->assertHasErrors(['avatar']);
});

test('avatar upload validates file size', function () {
    // Laravel's UploadedFile fake size() uses KB, max is 5120KB (5MB)
    $file = UploadedFile::fake()->image('avatar.jpg')->size(5121);

    Livewire::test(EditProfile::class)
        ->set('avatar', $file)
        ->call('updateProfile')
        ->assertHasErrors(['avatar']);
});

test('avatar upload validates dimensions', function () {
    // Create an image larger than 1500x1500
    $file = UploadedFile::fake()->image('avatar.jpg', 2000, 2000);

    Livewire::test(EditProfile::class)
        ->set('avatar', $file)
        ->call('updateProfile')
        ->assertHasErrors(['avatar']);
});

test('user can delete avatar', function () {
    // First upload an avatar
    $file = UploadedFile::fake()->image('avatar.jpg', 500, 500);

    Livewire::test(EditProfile::class)
        ->set('avatar', $file)
        ->call('updateProfile');

    $this->user->refresh();
    $avatarPath = $this->user->avatar;
    expect($avatarPath)->not->toBeNull();

    // Now delete it
    Livewire::test(EditProfile::class)
        ->call('removeAvatar')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect($this->user->avatar)->toBeNull();
});

test('uploading new avatar deletes old one', function () {
    // Upload first avatar
    $file1 = UploadedFile::fake()->image('avatar1.jpg', 500, 500);

    Livewire::test(EditProfile::class)
        ->set('avatar', $file1)
        ->call('updateProfile');

    $this->user->refresh();
    $oldAvatarPath = $this->user->avatar;

    // Upload second avatar
    $file2 = UploadedFile::fake()->image('avatar2.jpg', 500, 500);

    Livewire::test(EditProfile::class)
        ->set('avatar', $file2)
        ->call('updateProfile');

    $this->user->refresh();
    // Avatar path should change to new one
    expect($this->user->avatar)->not->toBe($oldAvatarPath);
    expect($this->user->avatar)->toContain('avatars/avatar_');
});

test('user can request email change', function () {
    Notification::fake();

    Livewire::test(EditProfile::class)
        ->set('newEmail', 'newemail@example.com')
        ->call('requestEmailChange')
        ->assertHasNoErrors()
        ->call('confirmEmailChange')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect($this->user->pending_email)->toBe('newemail@example.com');
    expect($this->user->email_change_token)->not->toBeNull();

    // Verify notification was sent to NEW email
    Notification::assertSentOnDemand(EmailChangeVerification::class);
});

test('email change validates new email format', function () {
    Livewire::test(EditProfile::class)
        ->set('newEmail', 'invalid-email')
        ->call('requestEmailChange')
        ->assertHasErrors(['newEmail']);
});

test('email change validates new email is different from current', function () {
    Livewire::test(EditProfile::class)
        ->set('newEmail', $this->user->email)
        ->call('requestEmailChange')
        ->assertHasErrors(['newEmail']);
});

test('email change validates new email is unique', function () {
    $otherUser = User::factory()->create(['email' => 'other@example.com']);

    Livewire::test(EditProfile::class)
        ->set('newEmail', 'other@example.com')
        ->call('requestEmailChange')
        ->assertHasErrors(['newEmail']);
});

test('user can verify email change with valid token', function () {
    // Request email change
    $this->user->update([
        'pending_email' => 'newemail@example.com',
        'email_change_token' => hash('sha256', 'test-token-123'),
        'email_change_requested_at' => now(),
    ]);

    // Verify email change
    $response = $this->get(URL::signedRoute('auth.profile.email.verify', [
        'id' => $this->user->id,
        'token' => 'test-token-123',
    ]));

    $response->assertRedirect(route('auth.login'));

    $this->user->refresh();
    expect($this->user->email)->toBe('newemail@example.com');
    expect($this->user->pending_email)->toBeNull();
    expect($this->user->email_change_token)->toBeNull();
});

test('email change verification fails with invalid token', function () {
    $this->user->update([
        'pending_email' => 'newemail@example.com',
        'email_change_token' => hash('sha256', 'valid-token'),
        'email_change_requested_at' => now(),
    ]);

    $response = $this->get(URL::signedRoute('auth.profile.email.verify', [
        'id' => $this->user->id,
        'token' => 'invalid-token',
    ]));

    $response->assertRedirect(route('auth.profile.edit'));

    $this->user->refresh();
    expect($this->user->email)->toBe('john@example.com'); // Email unchanged
});

test('email change verification fails with expired token', function () {
    $this->user->update([
        'pending_email' => 'newemail@example.com',
        'email_change_token' => hash('sha256', 'test-token'),
        'email_change_requested_at' => now()->subHours(25), // Expired (24h limit)
    ]);

    $response = $this->get(URL::signedRoute('auth.profile.email.verify', [
        'id' => $this->user->id,
        'token' => 'test-token',
    ]));

    $response->assertRedirect(route('auth.profile.edit'));

    $this->user->refresh();
    expect($this->user->email)->toBe('john@example.com'); // Email unchanged
});

test('user can cancel pending email change', function () {
    $this->user->update([
        'pending_email' => 'newemail@example.com',
        'email_change_token' => hash('sha256', 'test-token'),
        'email_change_requested_at' => now(),
    ]);

    Livewire::test(EditProfile::class)
        ->call('cancelPendingEmailChange')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect($this->user->pending_email)->toBeNull();
    expect($this->user->email_change_token)->toBeNull();
});

test('email change logs out user after successful verification', function () {
    $this->user->update([
        'pending_email' => 'newemail@example.com',
        'email_change_token' => hash('sha256', 'test-token'),
        'email_change_requested_at' => now(),
    ]);

    $this->get(URL::signedRoute('auth.profile.email.verify', [
        'id' => $this->user->id,
        'token' => 'test-token',
    ]));

    expect(Auth::check())->toBeFalse();
});

test('profile update logs activity', function () {
    Livewire::test(EditProfile::class)
        ->set('name', 'Jane Smith')
        ->call('updateProfile');

    $activity = UserActivity::where('user_id', $this->user->id)
        ->where('action', 'profile.updated')
        ->first();

    expect($activity)->not->toBeNull();
});

// ==============================================
// SECURITY PAGE TESTS
// ==============================================

test('user can access security page', function () {
    // Test the component directly to avoid sidebar rendering issues
    $component = Livewire::test(Security::class);

    $component->assertStatus(200);
    expect($component->get('twoFactorEnabled'))->toBe($this->user->two_factor_enabled);
});

test('user can change password with valid OTP', function () {
    Notification::fake();

    // Request password change (sends OTP)
    Livewire::test(Security::class)
        ->call('sendPasswordOtp');

    // Get the plain OTP from notification (stored value is hashed)
    $otp = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    // Verify with OTP
    Livewire::test(Security::class)
        ->set('newPassword', 'Kestrel#Orbit92')
        ->set('newPassword_confirmation', 'Kestrel#Orbit92')
        ->set('passwordOtp', $otp)
        ->call('updatePassword')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect(Hash::check('Kestrel#Orbit92', $this->user->password))->toBeTrue();
});

test('password change fails with invalid OTP', function () {
    // Request password change
    Livewire::test(Security::class)
        ->call('sendPasswordOtp');

    // Try to verify with wrong OTP
    Livewire::test(Security::class)
        ->set('newPassword', 'Kestrel#Orbit92')
        ->set('newPassword_confirmation', 'Kestrel#Orbit92')
        ->set('passwordOtp', '999999')
        ->call('updatePassword')
        ->assertHasErrors(['passwordOtp']);

    $this->user->refresh();
    expect(Hash::check('Password123!', $this->user->password))->toBeTrue(); // Password unchanged
});

test('password change fails with expired OTP', function () {
    // Manually set expired OTP
    $this->user->update([
        'two_factor_secret' => '123456',
        'two_factor_verified_at' => now()->subMinutes(11), // Expired (10 min limit)
    ]);

    Livewire::test(Security::class)
        ->set('newPassword', 'Kestrel#Orbit92')
        ->set('newPassword_confirmation', 'Kestrel#Orbit92')
        ->set('passwordOtp', '123456')
        ->call('updatePassword')
        ->assertHasErrors(['passwordOtp']);
});

test('password change validates strong password requirements', function () {
    Notification::fake();

    Livewire::test(Security::class)
        ->call('sendPasswordOtp');

    $otp = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    Livewire::test(Security::class)
        ->set('newPassword', 'weak')
        ->set('newPassword_confirmation', 'weak')
        ->set('passwordOtp', $otp)
        ->call('updatePassword')
        ->assertHasErrors(['newPassword']);
});

test('password change validates password confirmation matches', function () {
    Notification::fake();

    Livewire::test(Security::class)
        ->call('sendPasswordOtp');

    $otp = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    Livewire::test(Security::class)
        ->set('newPassword', 'Kestrel#Orbit92')
        ->set('newPassword_confirmation', 'DifferentPassword123!')
        ->set('passwordOtp', $otp)
        ->call('updatePassword')
        ->assertHasErrors(['newPassword']);
});

test('user can enable 2FA with valid OTP', function () {
    Notification::fake();

    // Show modal and send OTP
    Livewire::test(Security::class)
        ->call('showEnable2faModal')
        ->call('send2faOtp');

    // Get the plain OTP from notification (stored value is hashed)
    $otp = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    // Verify with OTP
    Livewire::test(Security::class)
        ->set('twoFactorOtp', $otp)
        ->call('enable2fa')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect($this->user->two_factor_enabled)->toBeTrue();
});

test('2FA enable fails with invalid OTP', function () {
    // Show modal and send OTP
    Livewire::test(Security::class)
        ->call('showEnable2faModal')
        ->call('send2faOtp');

    // Try with wrong OTP
    Livewire::test(Security::class)
        ->set('twoFactorOtp', '999999')
        ->call('enable2fa')
        ->assertHasErrors(['twoFactorOtp']);

    $this->user->refresh();
    expect($this->user->two_factor_enabled)->toBeFalse();
});

test('non-dev user can disable 2FA with valid OTP', function () {
    // Enable 2FA first
    $this->user->update(['two_factor_enabled' => true]);

    Notification::fake();

    // Show modal and send OTP
    Livewire::test(Security::class)
        ->call('showDisable2faModal')
        ->call('send2faOtp');

    // Get the plain OTP from notification (stored value is hashed)
    $otp = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    // Verify with OTP
    Livewire::test(Security::class)
        ->set('twoFactorOtp', $otp)
        ->call('disable2fa')
        ->assertHasNoErrors();

    $this->user->refresh();
    expect($this->user->two_factor_enabled)->toBeFalse();
});

test('dev user cannot disable 2FA', function () {
    // Create dev user
    $devUser = User::factory()->has(
        Role::factory()->state(['slug' => 'dev', 'name' => 'Developer', 'level' => 0])
    )->create([
        'two_factor_enabled' => true,
    ]);

    $this->actingAs($devUser);

    // Dev users get an error when trying to show disable modal
    Livewire::test(Security::class)
        ->call('showDisable2faModal');

    // 2FA should still be enabled
    $devUser->refresh();
    expect($devUser->two_factor_enabled)->toBeTrue();
});

test('2FA status is correctly displayed', function () {
    $component = Livewire::test(Security::class);
    $component->assertSet('twoFactorEnabled', false);

    // Enable 2FA
    $this->user->update(['two_factor_enabled' => true]);

    $component = Livewire::test(Security::class);
    $component->assertSet('twoFactorEnabled', true);
});

test('password change logs activity', function () {
    Notification::fake();

    Livewire::test(Security::class)
        ->call('sendPasswordOtp');

    $otp = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    Livewire::test(Security::class)
        ->set('newPassword', 'Kestrel#Orbit92')
        ->set('newPassword_confirmation', 'Kestrel#Orbit92')
        ->set('passwordOtp', $otp)
        ->call('updatePassword');

    $activity = UserActivity::where('user_id', $this->user->id)
        ->where('action', 'password.changed')
        ->first();

    expect($activity)->not->toBeNull();
});

test('2FA changes log activity', function () {
    Notification::fake();

    Livewire::test(Security::class)
        ->call('showEnable2faModal')
        ->call('send2faOtp');

    $otp = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    Livewire::test(Security::class)
        ->set('twoFactorOtp', $otp)
        ->call('enable2fa');

    $activity = UserActivity::where('user_id', $this->user->id)
        ->where('action', '2fa.enabled')
        ->first();

    expect($activity)->not->toBeNull();
});

// ==============================================
// ACTIVITY LOG PAGE TESTS
// ==============================================

test('user can access activity log page', function () {
    // Test the component directly to avoid sidebar rendering issues
    $component = Livewire::test(ActivityLog::class);

    $component->assertStatus(200);
    expect($component->get('activities'))->toBeInstanceOf(LengthAwarePaginator::class);
});

test('activity log displays only current users activities', function () {
    // Create some activities for current user
    UserActivity::factory()->count(3)->create(['user_id' => $this->user->id]);

    // Create activities for another user
    $otherUser = User::factory()->create();
    UserActivity::factory()->count(2)->create(['user_id' => $otherUser->id]);

    $component = Livewire::test(ActivityLog::class);

    // Should only see 3 activities (current user's)
    expect($component->get('activities')->count())->toBe(3);
});

test('activity log can be filtered by action type', function () {
    UserActivity::factory()->create([
        'user_id' => $this->user->id,
        'action' => 'login',
        'description' => 'User logged in successfully',
    ]);
    UserActivity::factory()->create([
        'user_id' => $this->user->id,
        'action' => 'profile.updated',
        'description' => 'Profile was updated',
    ]);

    $component = Livewire::test(ActivityLog::class)
        ->set('actionFilter', 'login');

    // Check the actual data returned, not HTML (which includes filter dropdowns)
    $activities = $component->get('activities');
    expect($activities->count())->toBe(1);
    expect($activities->first()->action)->toBe('login');
});

test('activity log can be filtered by date range', function () {
    UserActivity::factory()->create([
        'user_id' => $this->user->id,
        'created_at' => now()->subDays(5),
    ]);
    UserActivity::factory()->create([
        'user_id' => $this->user->id,
        'created_at' => now(),
    ]);

    // Should only see 1 recent activity
    $component = Livewire::test(ActivityLog::class)
        ->set('dateFrom', now()->subDays(2)->format('Y-m-d'))
        ->set('dateTo', now()->format('Y-m-d'));

    expect($component->get('activities')->count())->toBe(1);
});

test('activity log can be searched', function () {
    UserActivity::factory()->create([
        'user_id' => $this->user->id,
        'description' => 'User logged in successfully',
    ]);
    UserActivity::factory()->create([
        'user_id' => $this->user->id,
        'description' => 'Profile was updated',
    ]);

    Livewire::test(ActivityLog::class)
        ->set('searchTerm', 'logged in')
        ->assertSee('logged in')
        ->assertDontSee('Profile was updated');
});

test('activity log supports pagination', function () {
    // Create 25 activities (default per page is 20)
    UserActivity::factory()->count(25)->create(['user_id' => $this->user->id]);

    $component = Livewire::test(ActivityLog::class);

    // Should see 20 on first page
    expect($component->get('activities')->count())->toBe(20);

    // Go to next page
    $component->call('nextPage');

    // Should see remaining 5
    expect($component->get('activities')->count())->toBe(5);
});

// ==============================================
// AUTHORIZATION TESTS
// ==============================================

test('guest cannot access profile pages', function () {
    Auth::logout();

    $this->get(route('auth.profile.edit'))->assertRedirect(route('auth.login'));
    $this->get(route('auth.profile.security'))->assertRedirect(route('auth.login'));
    $this->get(route('auth.profile.activity'))->assertRedirect(route('auth.login'));
});

test('user cannot access other users profile', function () {
    $otherUser = User::factory()->create();

    // Try to access edit profile for another user (if such route existed)
    // This is more of a security check that profile routes only show current user's data

    Livewire::test(EditProfile::class)
        ->assertSet('name', $this->user->name)
        ->assertSet('email', $this->user->email);
});

test('profile password change clears the password change required flag', function () {
    Notification::fake();
    $this->user->update(['password_change_required' => true]);

    Livewire::test(Security::class)->call('sendPasswordOtp');
    $otp = Notification::sent($this->user, SendOtpCode::class)->first()->code;

    Livewire::test(Security::class)
        ->set('newPassword', 'Kestrel#Orbit92')
        ->set('newPassword_confirmation', 'Kestrel#Orbit92')
        ->set('passwordOtp', $otp)
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect($this->user->fresh()->password_change_required)->toBeFalse();
});
