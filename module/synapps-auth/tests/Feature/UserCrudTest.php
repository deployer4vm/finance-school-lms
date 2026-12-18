<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Livewire\Backend\UserList;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\OtpProtectionService;
use VmEngine\SynAuth\Services\UserService;

uses(RefreshDatabase::class);

beforeEach(function () {
    // These tests cover the typed-password path; a host with invitations on would skip it (see Invitations tests)
    Config::set('synapps.auth.features.invitations', false);

    // Create dev role (level 0)
    $permission = RolePermission::factory()
        ->forModule('auth', 'users')
        ->fullCrud();

    $this->devRole = Role::factory()->create([
        'name' => 'Developer',
        'slug' => 'dev',
        'level' => 0,
    ]);

    // Create admin role (level 5)
    $this->adminRole = Role::factory()->has($permission)->create([
        'name' => 'Administrator',
        'slug' => 'admin',
        'level' => 5,
    ]);

    // Create user role (level 10)
    $this->userRole = Role::factory()->create([
        'name' => 'User',
        'slug' => 'user',
        'level' => 10,
    ]);

    // Create a dev user for testing (can manage everyone)
    $this->devUser = User::factory()->create([
        'name' => 'Dev User',
        'email' => 'dev@example.com',
        'password' => Hash::make('password'),
        'status' => User::STATUS_ACTIVE,
    ]);
    $this->devUser->roles()->attach($this->devRole);

    // Create an admin user for testing
    $this->adminUser = User::factory()->create([
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'password' => Hash::make('password'),
        'status' => User::STATUS_ACTIVE,
    ]);
    $this->adminUser->roles()->attach($this->adminRole);

    // Create a regular user for testing
    $this->testUser = User::factory()->create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => Hash::make('password'),
        'status' => User::STATUS_ACTIVE,
    ]);
    $this->testUser->roles()->attach($this->userRole);
});

// ============================================
// USER LIST TESTS
// ============================================

test('dev user can access user list page', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class);

    $component->assertOk();
    expect($component->users)->not->toBeNull();
});

test('user list shows all users for dev', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class);

    // Should see all 3 users (dev, admin, test)
    expect($component->users->total())->toBeGreaterThanOrEqual(3);
});

test('user list can be searched by name', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('search', 'Test User')
        ->assertSet('search', 'Test User');

    expect($component->users->total())->toBe(1);
    expect($component->users->first()->name)->toBe('Test User');
});

test('user list can be searched by email', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('search', 'admin@example.com');

    expect($component->users->total())->toBe(1);
    expect($component->users->first()->email)->toBe('admin@example.com');
});

test('user list can be filtered by role', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('filterRole', $this->userRole->id);

    expect($component->users->total())->toBe(1);
    expect($component->users->first()->id)->toBe($this->testUser->id);
});

test('user list can be filtered by status', function () {
    // Create a banned user
    $bannedUser = User::factory()->create([
        'status' => User::STATUS_BANNED,
    ]);
    $bannedUser->roles()->attach($this->userRole);

    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('filterStatus', (string) User::STATUS_BANNED);

    expect($component->users->total())->toBe(1);
    expect($component->users->first()->id)->toBe($bannedUser->id);
});

test('user list can be sorted by name', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->call('sortBy', 'name');

    expect($component->sortField)->toBe('name');
    expect($component->sortDirection)->toBe('asc');

    // Call again to toggle direction
    $component->call('sortBy', 'name');
    expect($component->sortDirection)->toBe('desc');
});

test('user list filters can be cleared', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->set('search', 'test')
        ->set('filterRole', $this->userRole->id)
        ->set('filterStatus', '0')
        ->call('clearFilters');

    expect($component->search)->toBe('');
    expect($component->filterRole)->toBeNull();
    expect($component->filterStatus)->toBeNull();
});

// ============================================
// USER CREATE TESTS
// ============================================

test('dev user can create a new user', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('username', 'newuser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->set('status', User::STATUS_ACTIVE)
        ->call('save');

    $component->assertHasNoErrors();

    // Verify user was created
    $newUser = User::where('email', 'newuser@example.com')->first();
    expect($newUser)->not->toBeNull();
    expect($newUser->name)->toBe('New User');
    expect($newUser->status)->toBe(User::STATUS_ACTIVE);
    expect($newUser->roles->contains($this->userRole))->toBeTrue();
});

test('user creation requires name', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', '')
        ->set('email', 'newuser@example.com')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['name' => 'required']);
});

test('user creation requires valid email', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'invalid-email')
        ->set('username', 'newuser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['email' => 'email']);
});

test('user creation requires unique email', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'test@example.com') // Already exists
        ->set('username', 'newuser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['email' => 'unique']);
});

test('user creation requires strong password', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('username', 'newuser')
        ->set('password', 'weak')
        ->set('password_confirmation', 'weak')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['password']);
});

test('a rejected password marks the password field', function () {
    $this->actingAs($this->devUser);

    $html = Livewire::test(UserForm::class)
        ->set('inviteByEmail', false)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('username', 'newuser')
        ->set('password', 'weak')
        ->set('password_confirmation', 'weak')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['password'])
        ->html();

    expect($html)->toMatch('/<input(?=[^>]*\bid="password")(?=[^>]*\bclass="[^"]*\bhas-error\b)[^>]*>/');
});

test('user creation requires password confirmation', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('username', 'newuser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'DifferentPass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save')
        ->assertHasErrors(['password' => 'confirmed']);
});

test('user creation requires at least one role', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('username', 'newuser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [])
        ->call('save')
        ->assertHasErrors(['roles' => 'required']);
});

test('user creation logs activity', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'New User')
        ->set('email', 'newuser@example.com')
        ->set('username', 'newuser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->call('save');

    $newUser = User::where('email', 'newuser@example.com')->first();

    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.created')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Created user: New User');
});

// ============================================
// USER UPDATE TESTS
// ============================================

test('dev user can update an existing user', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('name', 'Updated Name')
        ->set('email', 'updated@example.com')
        ->set('roles', [$this->adminRole->id])
        ->set('status', User::STATUS_ACTIVE)
        ->call('save');

    $component->assertHasNoErrors();

    $this->testUser->refresh();
    expect($this->testUser->name)->toBe('Updated Name');
    expect($this->testUser->email)->toBe('updated@example.com');
    expect($this->testUser->roles->contains($this->adminRole))->toBeTrue();
});

test('user update does not require password', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('name', 'Updated Name')
        ->set('email', 'test@example.com')
        ->set('password', '')
        ->set('password_confirmation', '')
        ->set('roles', [$this->userRole->id])
        ->call('save');

    $component->assertHasNoErrors();

    $this->testUser->refresh();
    expect($this->testUser->name)->toBe('Updated Name');
});

test('user update can change password', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', 'NewPassword123!')
        ->set('password_confirmation', 'NewPassword123!')
        ->set('roles', [$this->userRole->id])
        ->call('save');

    $this->testUser->refresh();
    expect(Hash::check('NewPassword123!', $this->testUser->password))->toBeTrue();
});

test('user update logs activity', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('name', 'Updated Name')
        ->set('email', 'test@example.com')
        ->set('roles', [$this->userRole->id])
        ->call('save');

    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.updated')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Updated user');
});

// ============================================
// BAN/UNBAN TESTS
// ============================================

test('dev user can ban a user', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->call('confirmBan', $this->testUser->id)
        ->set('banReason', 'Test ban reason')
        ->call('banUser');

    $this->testUser->refresh();
    expect($this->testUser->status)->toBe(User::STATUS_BANNED);
    expect($this->testUser->status_reason)->toBe('Test ban reason');
    expect($this->testUser->status_changed_by)->toBe($this->devUser->id);
});

test('dev user can unban a user', function () {
    // Ban the user first
    $this->testUser->update([
        'status' => User::STATUS_BANNED,
        'status_reason' => 'Test ban',
    ]);

    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('unbanUser', $this->testUser->id);

    $this->testUser->refresh();
    expect($this->testUser->status)->toBe(User::STATUS_ACTIVE);
    expect($this->testUser->status_reason)->toBeNull();
});

test('cannot ban dev user', function () {
    $this->actingAs($this->devUser);

    // Create another dev user to try banning
    $otherDev = User::factory()->create();
    $otherDev->roles()->attach($this->devRole);

    $component = Livewire::test(UserList::class)
        ->call('confirmBan', $otherDev->id)
        ->call('banUser');

    $otherDev->refresh();
    expect($otherDev->status)->not->toBe(User::STATUS_BANNED);
});

test('ban logs activity', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmBan', $this->testUser->id)
        ->set('banReason', 'Spam')
        ->call('banUser');

    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.banned')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Banned user');
});

test('user can toggle status between active and inactive', function () {
    $this->actingAs($this->devUser);

    // Toggle to inactive
    Livewire::test(UserList::class)
        ->call('toggleStatus', $this->testUser->id);

    $this->testUser->refresh();
    expect($this->testUser->status)->toBe(User::STATUS_INACTIVE);

    // Toggle back to active
    Livewire::test(UserList::class)
        ->call('toggleStatus', $this->testUser->id);

    $this->testUser->refresh();
    expect($this->testUser->status)->toBe(User::STATUS_ACTIVE);
});

// ============================================
// DELETE TESTS
// ============================================

test('dev user can delete a user', function () {
    $this->actingAs($this->devUser);

    $component = Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');

    expect(User::find($this->testUser->id))->toBeNull();
});

test('cannot delete dev user', function () {
    $this->actingAs($this->devUser);

    // Create another dev user to try deleting
    $otherDev = User::factory()->create();
    $otherDev->roles()->attach($this->devRole);

    $component = Livewire::test(UserList::class)
        ->call('confirmDelete', $otherDev->id)
        ->call('deleteUser');

    expect(User::find($otherDev->id))->not->toBeNull();
});

test('cannot delete self', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->devUser->id)
        ->call('deleteUser');

    expect(User::find($this->devUser->id))->not->toBeNull();
});

test('delete logs activity', function () {
    $this->actingAs($this->devUser);

    $userName = $this->testUser->name;

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');

    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.deleted')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Deleted user');
});

// ============================================
// TRASHED / RESTORE / PERMANENT DELETE TESTS
// ============================================

test('trashed toggle shows soft-deleted users and hides them by default', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');

    $default = Livewire::test(UserList::class);
    expect($default->users->pluck('id'))->not->toContain($this->testUser->id);

    $trashedView = Livewire::test(UserList::class)
        ->set('showTrashed', true);
    expect($trashedView->users->pluck('id'))->toContain($this->testUser->id);
});

test('dev user can restore a soft-deleted user', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');

    Livewire::test(UserList::class)
        ->set('showTrashed', true)
        ->call('restoreUser', $this->testUser->id);

    expect(User::find($this->testUser->id))->not->toBeNull();
});

test('trash view shows a read-only status badge instead of the status toggle', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');

    Livewire::test(UserList::class)
        ->set('showTrashed', true)
        ->assertDontSeeHtml('user-status-toggler-'.$this->testUser->id)
        ->assertSee(__('synauth::users.filters.active'));
});

test('an empty trash says so instead of prompting to create a user', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->set('showTrashed', true)
        ->assertSee(__('synauth::users.no_trashed_users'))
        ->assertDontSee(__('synauth::users.no_users'));
});

test('dev user can permanently delete a trashed user with no dependents after OTP verification', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');
    $this->testUser->roles()->detach();

    $token = app(OtpProtectionService::class)->generateActionToken($this->devUser, 'permanent-delete-user');

    Livewire::test(UserList::class)
        ->set('showTrashed', true)
        ->call('confirmPermanentDelete', $this->testUser->delete_token)
        ->call('handleOtpVerified', $token, 'permanent-delete-user');

    expect(User::withTrashed()->find($this->testUser->id))->toBeNull();
});

test('permanent delete takes a delete token, never a raw user id', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');
    $this->testUser->roles()->detach();

    $token = app(OtpProtectionService::class)->generateActionToken($this->devUser, 'permanent-delete-user');

    Livewire::test(UserList::class)
        ->set('showTrashed', true)
        ->assertDontSeeHtml('confirmPermanentDelete('.$this->testUser->id.')')
        ->call('confirmPermanentDelete', (string) $this->testUser->id)
        ->assertDispatched('notify')
        ->assertSet('userIdPendingPermanentDelete', null)
        ->call('handleOtpVerified', $token, 'permanent-delete-user');

    expect(User::withTrashed()->find($this->testUser->id))->not->toBeNull();
});

test('non-dev user cannot permanently delete a trashed user', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');
    $trashedId = $this->testUser->id;

    Livewire::test(UserList::class)
        ->set('showTrashed', true)
        ->call('confirmPermanentDelete', $this->testUser->delete_token);

    expect(User::withTrashed()->find($trashedId))->not->toBeNull();
});

test('permanently deleting a trashed user with dependents is blocked', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');

    UserActivity::factory()->forUser($this->testUser->id)->create();

    $token = app(OtpProtectionService::class)->generateActionToken($this->devUser, 'permanent-delete-user');

    Livewire::test(UserList::class)
        ->set('showTrashed', true)
        ->call('confirmPermanentDelete', $this->testUser->delete_token)
        ->call('handleOtpVerified', $token, 'permanent-delete-user');

    expect(User::withTrashed()->find($this->testUser->id))->not->toBeNull();
});

test('permanent delete does not happen without OTP verification', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');
    $this->testUser->roles()->detach();

    Livewire::test(UserList::class)
        ->set('showTrashed', true)
        ->call('confirmPermanentDelete', $this->testUser->delete_token);

    expect(User::withTrashed()->find($this->testUser->id))->not->toBeNull();
});

test('permanent delete is blocked by an invalid OTP token', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('confirmDelete', $this->testUser->delete_token)
        ->call('deleteUser');
    $this->testUser->roles()->detach();

    Livewire::test(UserList::class)
        ->set('showTrashed', true)
        ->call('confirmPermanentDelete', $this->testUser->delete_token)
        ->call('handleOtpVerified', 'not-a-real-token', 'permanent-delete-user');

    expect(User::withTrashed()->find($this->testUser->id))->not->toBeNull();
});

// ============================================
// ADDITIONAL FILTER TESTS
// ============================================

test('user list can be filtered by email verified status', function () {
    // Create unverified user
    $unverifiedUser = User::factory()->create([
        'email_verified_at' => null,
    ]);
    $unverifiedUser->roles()->attach($this->userRole);

    $this->actingAs($this->devUser);

    // Filter for unverified users
    $component = Livewire::test(UserList::class)
        ->set('filterEmailVerified', 'unverified');

    expect($component->users->contains('id', $unverifiedUser->id))->toBeTrue();

    // Filter for verified users
    $component = Livewire::test(UserList::class)
        ->set('filterEmailVerified', 'verified');

    expect($component->users->contains('id', $unverifiedUser->id))->toBeFalse();
});

test('user list can be filtered by blocked status', function () {
    // Create blocked user
    $blockedUser = User::factory()->create([
        'blocked_until' => now()->addHours(1),
    ]);
    $blockedUser->roles()->attach($this->userRole);

    $this->actingAs($this->devUser);

    // Filter for blocked users
    $component = Livewire::test(UserList::class)
        ->set('filterBlocked', 'blocked');

    expect($component->users->contains('id', $blockedUser->id))->toBeTrue();

    // Filter for non-blocked users
    $component = Livewire::test(UserList::class)
        ->set('filterBlocked', 'not-blocked');

    expect($component->users->contains('id', $blockedUser->id))->toBeFalse();
});

test('user list can be filtered by 2FA status', function () {
    // Create user with 2FA enabled
    $user2FA = User::factory()->create([
        'two_factor_enabled' => true,
    ]);
    $user2FA->roles()->attach($this->userRole);

    $this->actingAs($this->devUser);

    // Filter for 2FA enabled users
    $component = Livewire::test(UserList::class)
        ->set('filter2FA', 'enabled');

    expect($component->users->contains('id', $user2FA->id))->toBeTrue();

    // Filter for 2FA disabled users
    $component = Livewire::test(UserList::class)
        ->set('filter2FA', 'disabled');

    expect($component->users->contains('id', $user2FA->id))->toBeFalse();
});

test('user list filters can be combined', function () {
    // Create a specific user for combined filtering
    $specificUser = User::factory()->create([
        'name' => 'Specific Test User',
        'email' => 'specific@example.com',
        'status' => User::STATUS_ACTIVE,
        'email_verified_at' => now(),
        'two_factor_enabled' => true,
    ]);
    $specificUser->roles()->attach($this->adminRole);

    $this->actingAs($this->devUser);

    // Combine multiple filters
    $component = Livewire::test(UserList::class)
        ->set('search', 'Specific')
        ->set('filterRole', $this->adminRole->id)
        ->set('filterStatus', (string) User::STATUS_ACTIVE)
        ->set('filterEmailVerified', 'verified')
        ->set('filter2FA', 'enabled');

    expect($component->users->total())->toBe(1);
    expect($component->users->first()->id)->toBe($specificUser->id);
});

test('user list supports pagination', function () {
    $this->actingAs($this->devUser);

    // Create 20 more users (total will be 23: dev, admin, test + 20)
    User::factory()->count(20)->create()->each(function ($user) {
        $user->roles()->attach($this->userRole);
    });

    $component = Livewire::test(UserList::class)
        ->set('perPage', 10);

    // First page should have 10 users
    expect($component->users->count())->toBe(10);
    expect($component->users->hasMorePages())->toBeTrue();

    // Navigate to next page
    $component->call('nextPage');
    expect($component->users->currentPage())->toBe(2);
});

test('non-dev users only see users at same or lower role level', function () {
    // First, give admin user permission to read users
    $this->adminUser->refresh();

    // Create additional test users
    $lowerLevelUser = User::factory()->create();
    $lowerLevelUser->roles()->attach($this->userRole); // level 10

    $sameLevelUser = User::factory()->create();
    $sameLevelUser->roles()->attach($this->adminRole); // level 5

    // Login as admin (level 5) - they should have permission via role
    $this->actingAs($this->adminUser);

    // We expect this to work if admin has permission, otherwise it redirects
    // For this test, we'll check if the component initializes
    $component = Livewire::test(UserList::class);

    $userIds = $component->users->pluck('id')->toArray();

    expect($userIds)->toContain($this->adminUser->id)
        ->and($userIds)->toContain($sameLevelUser->id)
        ->and($userIds)->toContain($lowerLevelUser->id)
        ->and($userIds)->not->toContain($this->devUser->id);
});

// ============================================
// STATUS MANAGEMENT RESTRICTIONS
// ============================================

test('cannot toggle status of banned user', function () {
    $this->actingAs($this->devUser);

    // Ban the user first
    $this->testUser->update(['status' => User::STATUS_BANNED]);

    Livewire::test(UserList::class)
        ->call('toggleStatus', $this->testUser->id);

    $this->testUser->refresh();
    // Status should remain banned (cannot toggle)
    expect($this->testUser->status)->toBe(User::STATUS_BANNED);
});

test('cannot toggle status of dev user', function () {
    $this->actingAs($this->devUser);

    // Create another dev user
    $otherDev = User::factory()->create([
        'status' => User::STATUS_ACTIVE,
    ]);
    $otherDev->roles()->attach($this->devRole);

    Livewire::test(UserList::class)
        ->call('toggleStatus', $otherDev->id);

    $otherDev->refresh();
    // Status should remain active (dev users cannot be deactivated)
    expect($otherDev->status)->toBe(User::STATUS_ACTIVE);
});

// ============================================
// AUTHORIZATION & SECURITY TESTS
// ============================================

test('non-dev users cannot modify higher-level users', function () {
    // Login as admin (level 5)
    $this->actingAs($this->adminUser);

    // Try to update dev user (level 0 - higher than admin)
    // This should redirect because admin cannot modify dev user
    $originalName = $this->devUser->name;

    Livewire::test(UserForm::class, ['userId' => $this->devUser->id])
        ->assertRedirect(backend_route('auth.users.index'))
        ->assertSessionHas('error');

    // Verify dev user name was NOT changed
    $this->devUser->refresh();
    expect($this->devUser->name)->toBe($originalName);
});

test('users cannot assign roles higher than their own level', function () {
    // Login as admin (level 5)
    $this->actingAs($this->adminUser);

    // Try to create user with dev role (level 0 - higher than admin)
    try {
        Livewire::test(UserForm::class)
            ->set('name', 'New User')
            ->set('email', 'newuser-role-test@example.com')
            ->set('username', 'newuserroletest')
            ->set('password', 'SecurePass123!')
            ->set('password_confirmation', 'SecurePass123!')
            ->set('roles', [$this->devRole->id]) // Trying to assign dev role
            ->set('status', User::STATUS_ACTIVE)
            ->call('save');
    } catch (Exception $e) {
        // Expected - might fail or redirect
    }

    // User should not be created with dev role
    $newUser = User::where('email', 'newuser-role-test@example.com')->first();
    if ($newUser) {
        ds($newUser->roles);
        expect($newUser->roles->contains($this->devRole))->toBeFalse();
    } else {
        // If user was not created at all, that's also acceptable
        expect($newUser)->toBeNull();
    }
});

test('users without permission cannot access user list', function () {
    // Create user with no permissions
    $noPermUser = User::factory()->create();
    $roleWithoutPermission = Role::factory()->create([
        'name' => 'No Permission Role',
        'slug' => 'no-perm',
        'level' => 15,
    ]);
    $noPermUser->roles()->attach($roleWithoutPermission);

    $this->actingAs($noPermUser);

    Livewire::test(UserList::class)
        ->assertRedirect();
});

test('users without permission cannot access user form', function () {
    // Create user with no permissions
    $noPermUser = User::factory()->create();
    $roleWithoutPermission = Role::factory()->create([
        'name' => 'No Permission Role',
        'slug' => 'no-perm',
        'level' => 15,
    ]);
    $noPermUser->roles()->attach($roleWithoutPermission);

    $this->actingAs($noPermUser);

    Livewire::test(UserForm::class)
        ->assertRedirect();
});

// ============================================
// EDGE CASES & INTEGRATION TESTS
// ============================================

test('user update can change multiple roles at once', function () {
    $this->actingAs($this->devUser);

    // Create another role
    $editorRole = Role::factory()->create([
        'name' => 'Editor',
        'slug' => 'editor',
        'level' => 8,
    ]);

    Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('roles', [$this->userRole->id, $editorRole->id])
        ->call('save');

    $this->testUser->refresh();
    expect($this->testUser->roles->count())->toBe(2);
    expect($this->testUser->roles->contains($this->userRole))->toBeTrue();
    expect($this->testUser->roles->contains($editorRole))->toBeTrue();
});

test('status toggle logs activity with correct action', function () {
    $this->actingAs($this->devUser);

    // Ensure user starts as active
    $this->testUser->update(['status' => User::STATUS_ACTIVE]);

    // Toggle to inactive
    Livewire::test(UserList::class)
        ->call('toggleStatus', $this->testUser->id);

    // Check for deactivation activity (active -> inactive)
    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.deactivated')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
});

test('unban logs activity', function () {
    // Ban the user first
    $this->testUser->update([
        'status' => User::STATUS_BANNED,
        'status_reason' => 'Test ban',
    ]);

    $this->actingAs($this->devUser);

    Livewire::test(UserList::class)
        ->call('unbanUser', $this->testUser->id);

    $activity = UserActivity::where('user_id', $this->devUser->id)
        ->where('action', 'user.unbanned')
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Unbanned user');
});

// ============================================
// TEMPORARY PASSWORD FLAG
// ============================================

test('password change required checkbox is unchecked by default on create', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->assertSet('password_change_required', false);
});

test('admin can create a user with a temporary password', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'Temp User')
        ->set('email', 'temp@example.com')
        ->set('username', 'tempuser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->set('status', User::STATUS_ACTIVE)
        ->set('password_change_required', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(User::where('email', 'temp@example.com')->first()->password_change_required)->toBeTrue();
});

test('edit form loads and saves the password change required flag', function () {
    $this->actingAs($this->devUser);
    $this->testUser->update(['password_change_required' => true]);

    Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->assertSet('password_change_required', true)
        ->set('password_change_required', false)
        ->call('save')
        ->assertHasNoErrors();

    expect($this->testUser->fresh()->password_change_required)->toBeFalse();
});

test('admin can enable password expiry for a user with custom days', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->assertSet('password_expiry_enabled', false)
        ->assertSet('password_expiry_days', null)
        ->set('password_expiry_enabled', true)
        ->set('password_expiry_days', 30)
        ->call('save')
        ->assertHasNoErrors();

    $user = $this->testUser->fresh();
    expect($user->password_expiry_enabled)->toBeTrue()
        ->and($user->password_expiry_days)->toBe(30);
});

test('clearing the password expiry days falls back to the global days', function () {
    $this->actingAs($this->devUser);
    $this->testUser->update(['password_expiry_enabled' => true, 'password_expiry_days' => 30]);

    Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->assertSet('password_expiry_days', 30)
        ->set('password_expiry_days', null)
        ->call('save')
        ->assertHasNoErrors();

    expect($this->testUser->fresh()->password_expiry_days)->toBeNull();
});

test('password expiry days must be a positive number', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class, ['userId' => $this->testUser->id])
        ->set('password_expiry_enabled', true)
        ->set('password_expiry_days', 0)
        ->call('save')
        ->assertHasErrors(['password_expiry_days']);
});

test('admin can create a user with password expiry enabled', function () {
    $this->actingAs($this->devUser);

    Livewire::test(UserForm::class)
        ->set('name', 'Expiring User')
        ->set('email', 'expiring@example.com')
        ->set('username', 'expiringuser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->set('status', User::STATUS_ACTIVE)
        ->set('password_expiry_enabled', true)
        ->call('save')
        ->assertHasNoErrors();

    $user = User::where('email', 'expiring@example.com')->first();
    expect($user->password_expiry_enabled)->toBeTrue()
        ->and($user->password_expiry_days)->toBeNull();
});

// ============================================
// SAVE FAILURE PATH
// ============================================

test('a renderable exception from the user service escapes save so its own response is used', function () {
    $this->actingAs($this->devUser);

    // A host's plan/quota guard throws an exception that renders itself (here, a 422 with an
    // upgrade payload). Catching it and flashing the message would mean that response never
    // reaches the browser, so the form appears to do nothing.
    $renderable = new class('quota exceeded') extends RuntimeException
    {
        public function render(): Response
        {
            return response('upgrade required', 422);
        }
    };

    $this->partialMock(UserService::class, function ($mock) use ($renderable) {
        $mock->shouldReceive('create')->once()->andThrow($renderable);
    });

    expect(fn () => Livewire::test(UserForm::class)
        ->set('name', 'Quota User')
        ->set('email', 'quota@example.com')
        ->set('username', 'quotauser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->set('status', User::STATUS_ACTIVE)
        ->call('save'))
        ->toThrow($renderable::class);
});

test('a plain exception from the user service is still handled inside save, not thrown', function () {
    $this->actingAs($this->devUser);

    // The re-throw above must stay narrow: an exception that does not render itself is still
    // caught and turned into a flash, so the form keeps working for every other host.
    $this->partialMock(UserService::class, function ($mock) {
        $mock->shouldReceive('create')->once()->andThrow(new RuntimeException('database is on fire'));
    });

    expect(fn () => Livewire::test(UserForm::class)
        ->set('name', 'Doomed User')
        ->set('email', 'doomed@example.com')
        ->set('username', 'doomeduser')
        ->set('password', 'SecurePass123!')
        ->set('password_confirmation', 'SecurePass123!')
        ->set('roles', [$this->userRole->id])
        ->set('status', User::STATUS_ACTIVE)
        ->call('save')
        ->assertHasNoErrors())
        ->not->toThrow(RuntimeException::class);
});
