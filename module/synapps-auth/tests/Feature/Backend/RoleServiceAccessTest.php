<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\RoleService;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->devRole = Role::factory()->dev()->create();
    $this->adminRole = Role::factory()->level(5)->create(['slug' => 'admin', 'can_access_backend' => true]);
    $this->modRole = Role::factory()->level(8)->create(['slug' => 'moderator', 'can_access_backend' => true]);
    $this->userRole = Role::factory()->level(10)->create(['slug' => 'user']);

    $this->devUser = User::factory()->create();
    $this->devUser->roles()->attach($this->devRole);

    $this->adminUser = User::factory()->create();
    $this->adminUser->roles()->attach($this->adminRole);

    $this->noRoleUser = User::factory()->create();

    $this->service = app(RoleService::class);
});

// ──────────────────────────────────────────────
// canEdit (data editing)
// ──────────────────────────────────────────────

it('canEdit: dev user can edit any role including dev role', function () {
    expect($this->service->canEdit($this->devUser, $this->devRole))->toBeTrue()
        ->and($this->service->canEdit($this->devUser, $this->adminRole))->toBeTrue()
        ->and($this->service->canEdit($this->devUser, $this->userRole))->toBeTrue();
});

it('canEdit: non-dev user can edit a role with strictly higher level number', function () {
    expect($this->service->canEdit($this->adminUser, $this->modRole))->toBeTrue()
        ->and($this->service->canEdit($this->adminUser, $this->userRole))->toBeTrue();
});

it('canEdit: non-dev user can edit their own assigned role at same level', function () {
    $this->adminUser->loadMissing('roles');
    expect($this->service->canEdit($this->adminUser, $this->adminRole))->toBeTrue();
});

it('canEdit: non-dev user cannot edit a same-level role they are not assigned to', function () {
    $otherLevel5 = Role::factory()->level(5)->create(['slug' => 'manager']);
    $this->adminUser->loadMissing('roles');
    expect($this->service->canEdit($this->adminUser, $otherLevel5))->toBeFalse();
});

it('canEdit: uses highest-privilege role as baseline for multi-role user', function () {
    // User assigned to both admin (level 5) and moderator (level 8)
    // highestRole is level 5 — so they cannot edit a role at level 6 assigned to neither
    $multiRoleUser = User::factory()->create();
    $multiRoleUser->roles()->attach($this->adminRole);   // level 5
    $multiRoleUser->roles()->attach($this->modRole);     // level 8

    $level6Role = Role::factory()->level(6)->create(['slug' => 'editor']);

    // level 6 > highestRole level 5 → canEdit = true (strictly lower role)
    expect($this->service->canEdit($multiRoleUser, $level6Role))->toBeTrue();

    // modRole (level 8) > highestRole level 5 → canEdit = true
    expect($this->service->canEdit($multiRoleUser, $this->modRole))->toBeTrue();

    // adminRole (level 5) === highestRole level 5, and user IS assigned to it → canEdit = true
    expect($this->service->canEdit($multiRoleUser, $this->adminRole))->toBeTrue();
});

it('canEdit: non-dev user cannot edit dev role', function () {
    expect($this->service->canEdit($this->adminUser, $this->devRole))->toBeFalse();
});

it('canEdit: non-dev user cannot edit a role with lower level number (higher privilege)', function () {
    $superAdmin = Role::factory()->level(3)->create(['slug' => 'superadmin']);
    expect($this->service->canEdit($this->adminUser, $superAdmin))->toBeFalse();
});

it('canEdit: user with no roles cannot edit anything', function () {
    expect($this->service->canEdit($this->noRoleUser, $this->userRole))->toBeFalse();
});

// ──────────────────────────────────────────────
// canEditPermissions (permission editing)
// ──────────────────────────────────────────────

it('canEditPermissions: dev user can edit permissions of any role', function () {
    expect($this->service->canEditPermissions($this->devUser, $this->adminRole))->toBeTrue()
        ->and($this->service->canEditPermissions($this->devUser, $this->userRole))->toBeTrue();
});

it('canEditPermissions: dev user can edit permissions of dev role itself', function () {
    expect($this->service->canEditPermissions($this->devUser, $this->devRole))->toBeTrue();
});

it('canEditPermissions: non-dev user can edit permissions of roles with strictly higher level number', function () {
    expect($this->service->canEditPermissions($this->adminUser, $this->modRole))->toBeTrue()
        ->and($this->service->canEditPermissions($this->adminUser, $this->userRole))->toBeTrue();
});

it('canEditPermissions: non-dev user cannot edit permissions of their own assigned role', function () {
    $this->adminUser->loadMissing('roles');
    expect($this->service->canEditPermissions($this->adminUser, $this->adminRole))->toBeFalse();
});

it('canEditPermissions: non-dev user cannot edit permissions of a role with lower level number', function () {
    $superAdmin = Role::factory()->level(3)->create(['slug' => 'superadmin']);
    expect($this->service->canEditPermissions($this->adminUser, $superAdmin))->toBeFalse();
});

it('canEditPermissions: user with no roles cannot edit permissions', function () {
    expect($this->service->canEditPermissions($this->noRoleUser, $this->userRole))->toBeFalse();
});
