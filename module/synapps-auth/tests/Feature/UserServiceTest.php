<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\UserService;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->userService = app(UserService::class);

    // Create test roles with hierarchy
    $this->devRole = Role::factory()->create([
        'name' => 'Developer',
        'slug' => 'dev',
        'level' => 0, // Highest privilege
    ]);

    $this->adminRole = Role::factory()->create([
        'name' => 'Admin',
        'slug' => 'admin',
        'level' => 5,
    ]);

    $this->userRole = Role::factory()->create([
        'name' => 'User',
        'slug' => 'user',
        'level' => 10, // Lowest privilege
    ]);

    // Create test users
    $this->devUser = User::factory()->create(['name' => 'Dev User']);
    $this->devUser->roles()->attach($this->devRole->id);

    $this->adminUser = User::factory()->create(['name' => 'Admin User']);
    $this->adminUser->roles()->attach($this->adminRole->id);

    $this->regularUser = User::factory()->create(['name' => 'Regular User']);
    $this->regularUser->roles()->attach($this->userRole->id);

    $this->actingAs($this->adminUser);
});

// =============================================================================
// canModifyUser() Tests
// =============================================================================

test('dev user can modify anyone', function () {
    expect($this->userService->canModifyUser($this->devUser, $this->adminUser))->toBeTrue();
    expect($this->userService->canModifyUser($this->devUser, $this->regularUser))->toBeTrue();
    expect($this->userService->canModifyUser($this->devUser, $this->devUser))->toBeTrue();
});

test('admin can modify users at same or lower level', function () {
    expect($this->userService->canModifyUser($this->adminUser, $this->regularUser))->toBeTrue();
    expect($this->userService->canModifyUser($this->adminUser, $this->adminUser))->toBeTrue();
});

test('admin cannot modify users at higher level', function () {
    expect($this->userService->canModifyUser($this->adminUser, $this->devUser))->toBeFalse();
});

test('regular user cannot modify admin', function () {
    expect($this->userService->canModifyUser($this->regularUser, $this->adminUser))->toBeFalse();
});

test('regular user can modify other regular users', function () {
    $anotherUser = User::factory()->create();
    $anotherUser->roles()->attach($this->userRole->id);

    expect($this->userService->canModifyUser($this->regularUser, $anotherUser))->toBeTrue();
});

test('cannot modify user without roles', function () {
    $userWithoutRole = User::factory()->create();

    expect($this->userService->canModifyUser($this->adminUser, $userWithoutRole))->toBeFalse();
});

// =============================================================================
// getAvailableRolesForUser() Tests
// =============================================================================

test('dev user can access all roles', function () {
    $roles = $this->userService->getAvailableRolesForUser($this->devUser);

    expect($roles->count())->toBe(3);
    expect($roles->pluck('slug')->toArray())->toContain('dev', 'admin', 'user');
});

test('admin can only access admin and user roles', function () {
    $roles = $this->userService->getAvailableRolesForUser($this->adminUser);

    expect($roles->count())->toBe(2);
    expect($roles->pluck('slug')->toArray())->toContain('admin', 'user');
    expect($roles->pluck('slug')->toArray())->not->toContain('dev');
});

test('regular user can only access user role', function () {
    $roles = $this->userService->getAvailableRolesForUser($this->regularUser);

    expect($roles->count())->toBe(1);
    expect($roles->first()->slug)->toBe('user');
});

test('user without role gets empty collection', function () {
    $userWithoutRole = User::factory()->create();

    $roles = $this->userService->getAvailableRolesForUser($userWithoutRole);

    expect($roles)->toBeEmpty();
});

// =============================================================================
// toggleStatus() Tests
// =============================================================================

test('can toggle active user to inactive', function () {
    $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->toggleStatus($user, $this->adminUser);

    expect($result)->toBeTrue();
    expect($user->fresh()->status)->toBe(User::STATUS_INACTIVE);
});

test('can toggle inactive user to active', function () {
    $user = User::factory()->create(['status' => User::STATUS_INACTIVE]);
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->toggleStatus($user, $this->adminUser);

    expect($result)->toBeTrue();
    expect($user->fresh()->status)->toBe(User::STATUS_ACTIVE);
});

test('cannot toggle dev user status', function () {
    $result = $this->userService->toggleStatus($this->devUser, $this->adminUser);

    expect($result)->toBeFalse();
    expect($this->devUser->fresh()->status)->toBe(User::STATUS_ACTIVE);
});

test('cannot toggle banned user status', function () {
    $user = User::factory()->create(['status' => User::STATUS_BANNED]);
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->toggleStatus($user, $this->adminUser);

    expect($result)->toBeFalse();
    expect($user->fresh()->status)->toBe(User::STATUS_BANNED);
});

test('cannot toggle status if not authorized', function () {
    $result = $this->userService->toggleStatus($this->adminUser, $this->regularUser);

    expect($result)->toBeFalse();
});

test('toggle status records status change metadata', function () {
    $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
    $user->roles()->attach($this->userRole->id);

    $this->userService->toggleStatus($user, $this->adminUser);

    $user->refresh();
    expect($user->status_changed_at)->not->toBeNull();
    expect($user->status_changed_by)->toBe($this->adminUser->id);
    expect($user->status_reason)->toBeNull();
});

// =============================================================================
// ban() Tests
// =============================================================================

test('can ban user with reason', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->ban($user, $this->adminUser, 'Violated terms');

    expect($result)->toBeTrue();
    expect($user->fresh()->status)->toBe(User::STATUS_BANNED);
    expect($user->fresh()->status_reason)->toBe('Violated terms');
});

test('can ban user without reason', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->ban($user, $this->adminUser);

    expect($result)->toBeTrue();
    expect($user->fresh()->status)->toBe(User::STATUS_BANNED);
    expect($user->fresh()->status_reason)->toBeNull();
});

test('cannot ban dev user', function () {
    $result = $this->userService->ban($this->devUser, $this->adminUser, 'Test ban');

    expect($result)->toBeFalse();
    expect($this->devUser->fresh()->status)->toBe(User::STATUS_ACTIVE);
});

test('cannot ban if not authorized', function () {
    $result = $this->userService->ban($this->adminUser, $this->regularUser, 'Test ban');

    expect($result)->toBeFalse();
    expect($this->adminUser->fresh()->status)->toBe(User::STATUS_ACTIVE);
});

test('ban records status change metadata', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);

    $this->userService->ban($user, $this->adminUser, 'Test reason');

    $user->refresh();
    expect($user->status_changed_at)->not->toBeNull();
    expect($user->status_changed_by)->toBe($this->adminUser->id);
    expect($user->status_reason)->toBe('Test reason');
});

// =============================================================================
// unban() Tests
// =============================================================================

test('can unban banned user', function () {
    $user = User::factory()->create(['status' => User::STATUS_BANNED, 'status_reason' => 'Previous ban']);
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->unban($user, $this->adminUser);

    expect($result)->toBeTrue();
    expect($user->fresh()->status)->toBe(User::STATUS_ACTIVE);
    expect($user->fresh()->status_reason)->toBeNull();
});

test('cannot unban non-banned user', function () {
    $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->unban($user, $this->adminUser);

    expect($result)->toBeFalse();
});

test('cannot unban if not authorized', function () {
    $user = User::factory()->create(['status' => User::STATUS_BANNED]);
    $user->roles()->attach($this->adminRole->id);

    $result = $this->userService->unban($user, $this->regularUser);

    expect($result)->toBeFalse();
    expect($user->fresh()->status)->toBe(User::STATUS_BANNED);
});

test('unban records status change metadata', function () {
    $user = User::factory()->create(['status' => User::STATUS_BANNED]);
    $user->roles()->attach($this->userRole->id);

    $this->userService->unban($user, $this->adminUser);

    $user->refresh();
    expect($user->status)->toBe(User::STATUS_ACTIVE);
    expect($user->status_changed_at)->not->toBeNull();
    expect($user->status_changed_by)->toBe($this->adminUser->id);
});

// =============================================================================
// delete() Tests
// =============================================================================

test('can delete user', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->delete($user, $this->adminUser);

    expect($result)->toBeTrue();
    expect(User::find($user->id))->toBeNull();
});

test('cannot delete dev user', function () {
    $result = $this->userService->delete($this->devUser, $this->adminUser);

    expect($result)->toBeFalse();
    expect(User::find($this->devUser->id))->not->toBeNull();
});

test('cannot delete self', function () {
    $result = $this->userService->delete($this->adminUser, $this->adminUser);

    expect($result)->toBeFalse();
    expect(User::find($this->adminUser->id))->not->toBeNull();
});

test('cannot delete if not authorized', function () {
    $result = $this->userService->delete($this->adminUser, $this->regularUser);

    expect($result)->toBeFalse();
    expect(User::find($this->adminUser->id))->not->toBeNull();
});

test('deleting a user soft-deletes it instead of removing the row', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);

    $this->userService->delete($user, $this->adminUser);

    expect(User::withTrashed()->find($user->id))->not->toBeNull();
    expect(User::withTrashed()->find($user->id)->trashed())->toBeTrue();
});

test('deleting a user anonymizes username and email and frees them for reuse', function () {
    $user = User::factory()->create([
        'username' => 'jdoe',
        'email' => 'jdoe@example.com',
    ]);
    $user->roles()->attach($this->userRole->id);

    $this->userService->delete($user, $this->adminUser);

    $trashed = User::withTrashed()->find($user->id);
    expect($trashed->username)->toMatch('/^jdoe_deleted_[a-z0-9]{8}$/');
    expect($trashed->email)->toMatch('/^deleted_[a-z0-9]{8}_jdoe@example\.com$/');

    // Original username/email are free again for a brand-new user
    $newUser = User::factory()->create([
        'username' => 'jdoe',
        'email' => 'jdoe@example.com',
    ]);
    expect($newUser->id)->not->toBe($user->id);
});

// =============================================================================
// restore() Tests
// =============================================================================

test('can restore a soft-deleted user and its username/email are de-anonymized', function () {
    $user = User::factory()->create([
        'username' => 'jdoe',
        'email' => 'jdoe@example.com',
    ]);
    $user->roles()->attach($this->userRole->id);
    $this->userService->delete($user, $this->adminUser);

    $trashed = User::withTrashed()->find($user->id);
    $result = $this->userService->restore($trashed, $this->adminUser);

    expect($result)->toBeTrue();

    $restored = User::find($user->id);
    expect($restored)->not->toBeNull();
    expect($restored->trashed())->toBeFalse();
    expect($restored->username)->toBe('jdoe');
    expect($restored->email)->toBe('jdoe@example.com');
});

test('cannot restore a user that is not soft-deleted', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->restore($user, $this->adminUser);

    expect($result)->toBeFalse();
});

test('restoring into a username/email collision fails cleanly', function () {
    $user = User::factory()->create([
        'username' => 'jdoe',
        'email' => 'jdoe@example.com',
    ]);
    $user->roles()->attach($this->userRole->id);
    $this->userService->delete($user, $this->adminUser);

    // Someone else now holds the freed-up identity
    User::factory()->create([
        'username' => 'jdoe',
        'email' => 'jdoe@example.com',
    ]);

    $trashed = User::withTrashed()->find($user->id);
    $result = $this->userService->restore($trashed, $this->adminUser);

    expect($result)->toBeFalse();
    expect(User::withTrashed()->find($user->id)->trashed())->toBeTrue();
});

// =============================================================================
// findDependentTables() Tests
// =============================================================================

test('findDependentTables returns empty array for a user with no related rows', function () {
    $user = User::factory()->create();
    $user->roles()->detach();

    expect($this->userService->findDependentTables($user))->toBe([]);
});

test('findDependentTables reports a blocking table when a related row exists', function () {
    $user = User::factory()->create();

    UserActivity::factory()->forUser($user->id)->create();

    expect($this->userService->findDependentTables($user))->toContain('user_activities.user_id');
});

test('findDependentTables catches the users.status_changed_by self-reference', function () {
    $target = User::factory()->create();
    User::factory()->create([
        'status_changed_by' => $target->id,
    ]);

    expect($this->userService->findDependentTables($target))->toContain('users.status_changed_by');
});

// =============================================================================
// permanentlyDelete() Tests
// =============================================================================

test('permanentlyDelete refuses a user that is not soft-deleted', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);

    $result = $this->userService->permanentlyDelete($user, $this->devUser);

    expect($result['success'])->toBeFalse();
    expect(User::find($user->id))->not->toBeNull();
});

test('permanentlyDelete refuses a non-dev actor', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);
    $this->userService->delete($user, $this->adminUser);
    $trashed = User::withTrashed()->find($user->id);

    $result = $this->userService->permanentlyDelete($trashed, $this->adminUser);

    expect($result['success'])->toBeFalse();
    expect(User::withTrashed()->find($user->id))->not->toBeNull();
});

test('permanentlyDelete refuses and reports blocking tables while dependents exist', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);
    $this->userService->delete($user, $this->adminUser);
    $trashed = User::withTrashed()->find($user->id);

    UserActivity::factory()->forUser($trashed->id)->create();

    $result = $this->userService->permanentlyDelete($trashed, $this->devUser);

    expect($result['success'])->toBeFalse();
    expect($result['blocking'])->toContain('user_activities.user_id');
    expect(User::withTrashed()->find($user->id))->not->toBeNull();
});

test('permanentlyDelete succeeds once no dependents remain and actor is dev', function () {
    $user = User::factory()->create();
    $user->roles()->attach($this->userRole->id);
    $this->userService->delete($user, $this->adminUser);
    $trashed = User::withTrashed()->find($user->id);
    $trashed->roles()->detach();

    $result = $this->userService->permanentlyDelete($trashed, $this->devUser);

    expect($result['success'])->toBeTrue();
    expect($result['blocking'])->toBe([]);
    expect(User::withTrashed()->find($user->id))->toBeNull();
});

// =============================================================================
// create() Tests
// =============================================================================

test('can create user with basic data', function () {
    $data = [
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'SecurePass123!',
        'roles' => [$this->userRole->id],
    ];

    $user = $this->userService->create($data);

    expect($user)->toBeInstanceOf(User::class);
    expect($user->name)->toBe('New User');
    expect($user->email)->toBe('newuser@example.com');
    expect($user->roles->count())->toBe(1);
    expect($user->roles->first()->id)->toBe($this->userRole->id);
    expect(Hash::check('SecurePass123!', $user->password))->toBeTrue();
});

test('create user sets default status to active', function () {
    $data = [
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'SecurePass123!',
        'roles' => [$this->userRole->id],
    ];

    $user = $this->userService->create($data);

    expect($user->status)->toBe(User::STATUS_ACTIVE);
});

test('can create user with custom status', function () {
    $data = [
        'name' => 'Inactive User',
        'email' => 'inactive@example.com',
        'password' => 'SecurePass123!',
        'status' => User::STATUS_INACTIVE,
        'roles' => [$this->userRole->id],
    ];

    $user = $this->userService->create($data);

    expect($user->status)->toBe(User::STATUS_INACTIVE);
});

test('can create user with 2FA enabled', function () {
    $data = [
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'SecurePass123!',
        'two_factor_enabled' => true,
        'roles' => [$this->userRole->id],
    ];

    $user = $this->userService->create($data);

    expect($user->two_factor_enabled)->toBeTrue();
});

test('can create user with verified email', function () {
    $data = [
        'name' => 'Verified User',
        'email' => 'verified@example.com',
        'password' => 'SecurePass123!',
        'email_verified' => true,
        'roles' => [$this->userRole->id],
    ];

    $user = $this->userService->create($data);

    expect($user->hasVerifiedEmail())->toBeTrue();
});

test('create user with multiple roles', function () {
    $data = [
        'name' => 'Multi Role User',
        'email' => 'multirole@example.com',
        'password' => 'SecurePass123!',
        'roles' => [$this->adminRole->id, $this->userRole->id],
    ];

    $user = $this->userService->create($data);

    expect($user->roles->count())->toBe(2);
    expect($user->roles->pluck('id')->toArray())->toContain($this->adminRole->id, $this->userRole->id);
});

// =============================================================================
// update() Tests
// =============================================================================

test('can update user basic fields', function () {
    $user = User::factory()->create([
        'name' => 'Old Name',
        'email' => 'old@example.com',
        'status' => User::STATUS_ACTIVE,
    ]);
    $user->roles()->attach($this->userRole->id);

    $data = [
        'name' => 'New Name',
        'email' => 'new@example.com',
    ];

    $updatedUser = $this->userService->update($user, $data);

    expect($updatedUser->name)->toBe('New Name');
    expect($updatedUser->email)->toBe('new@example.com');
});

test('can update user password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('oldpassword'),
        'status' => User::STATUS_ACTIVE,
    ]);
    $user->roles()->attach($this->userRole->id);

    $data = ['password' => 'NewPassword123!'];

    $updatedUser = $this->userService->update($user, $data);

    expect(Hash::check('NewPassword123!', $updatedUser->password))->toBeTrue();
    expect(Hash::check('oldpassword', $updatedUser->password))->toBeFalse();
});

test('update without password keeps old password', function () {
    $oldPassword = 'OldPassword123!';
    $user = User::factory()->create([
        'password' => Hash::make($oldPassword),
        'status' => User::STATUS_ACTIVE,
    ]);
    $user->roles()->attach($this->userRole->id);

    $data = ['name' => 'Updated Name'];

    $updatedUser = $this->userService->update($user, $data);

    expect(Hash::check($oldPassword, $updatedUser->password))->toBeTrue();
});

test('can update user roles', function () {
    $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
    $user->roles()->attach($this->userRole->id);

    $data = ['roles' => [$this->adminRole->id]];

    $updatedUser = $this->userService->update($user, $data);

    expect($updatedUser->roles->count())->toBe(1);
    expect($updatedUser->roles->first()->id)->toBe($this->adminRole->id);
});

test('can update user status', function () {
    $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
    $user->roles()->attach($this->userRole->id);

    $data = ['status' => User::STATUS_INACTIVE];

    $updatedUser = $this->userService->update($user, $data);

    expect($updatedUser->status)->toBe(User::STATUS_INACTIVE);
});

test('can update email verification status', function () {
    $user = User::factory()->create([
        'email_verified_at' => null,
        'status' => User::STATUS_ACTIVE,
    ]);
    $user->roles()->attach($this->userRole->id);

    $data = ['email_verified' => true];

    $updatedUser = $this->userService->update($user, $data);

    expect($updatedUser->hasVerifiedEmail())->toBeTrue();
});

test('can unverify email', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'status' => User::STATUS_ACTIVE,
    ]);
    $user->roles()->attach($this->userRole->id);

    $data = ['email_verified' => false];

    $updatedUser = $this->userService->update($user, $data);

    expect($updatedUser->hasVerifiedEmail())->toBeFalse();
});

test('update returns fresh model with roles', function () {
    $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
    $user->roles()->attach($this->userRole->id);

    $data = ['name' => 'Updated Name'];

    $updatedUser = $this->userService->update($user, $data);

    expect($updatedUser->relationLoaded('roles'))->toBeTrue();
    expect($updatedUser->name)->toBe('Updated Name');
});
