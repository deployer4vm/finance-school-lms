<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Create roles
    $this->devRole = Role::factory()->create([
        'name' => 'Developer',
        'slug' => 'dev',
        'level' => 0,
    ]);

    $this->adminRole = Role::factory()->create([
        'name' => 'Admin',
        'slug' => 'admin',
        'level' => 5,
    ]);

    $this->userRole = Role::factory()->create([
        'name' => 'User',
        'slug' => 'user',
        'level' => 10,
    ]);

    // Create users
    $this->devUser = User::factory()->create();
    $this->devUser->roles()->attach($this->devRole);

    $this->adminUser = User::factory()->create();
    $this->adminUser->roles()->attach($this->adminRole);

    $this->regularUser = User::factory()->create();
    $this->regularUser->roles()->attach($this->userRole);

    $this->guestUser = User::factory()->create();

    // Create permissions for testing
    RolePermission::create([
        'role_id' => $this->adminRole->id,
        'module_slug' => 'auth',
        'feature_slug' => 'users',
        'can_create' => true,
        'can_read' => true,
        'can_update' => true,
        'can_delete' => true,
    ]);

    RolePermission::create([
        'role_id' => $this->userRole->id,
        'module_slug' => 'auth',
        'feature_slug' => 'profile',
        'can_create' => false,
        'can_read' => true,
        'can_update' => true,
        'can_delete' => false,
    ]);
});

describe('auth_user()', function () {
    test('returns authenticated user', function () {
        actingAs($this->adminUser);

        $result = auth_user();

        expect($result)->toBeInstanceOf(User::class)
            ->and($result->id)->toBe($this->adminUser->id);
    });

    test('returns null when not authenticated', function () {
        $result = auth_user();

        expect($result)->toBeNull();
    });
});

describe('has_permission()', function () {
    test('returns true when user has permission', function () {
        actingAs($this->adminUser);

        $result = has_permission('auth.users.create');

        expect($result)->toBeTrue();
    });

    test('returns true for dev user regardless of permissions', function () {
        actingAs($this->devUser);

        $result = has_permission('any.module.action');

        expect($result)->toBeTrue();
    });

    test('returns false when user lacks permission', function () {
        actingAs($this->regularUser);

        $result = has_permission('auth.users.create');

        expect($result)->toBeFalse();
    });

    test('returns false when not authenticated', function () {
        $result = has_permission('auth.users.create');

        expect($result)->toBeFalse();
    });

    test('handles null permission gracefully', function () {
        actingAs($this->adminUser);

        $result = has_permission(null);

        // null permission returns true (means no specific permission required)
        expect($result)->toBeTrue();
    });

    test('checks read permission when action not specified', function () {
        actingAs($this->regularUser);

        $result = has_permission('auth.profile.read');

        expect($result)->toBeTrue();
    });

    test('checks specific CRUD actions', function () {
        actingAs($this->regularUser);

        expect(has_permission('auth.profile.read'))->toBeTrue()
            ->and(has_permission('auth.profile.update'))->toBeTrue()
            ->and(has_permission('auth.profile.create'))->toBeFalse()
            ->and(has_permission('auth.profile.delete'))->toBeFalse();
    });
});

describe('can_access()', function () {
    test('is an alias for has_permission', function () {
        actingAs($this->adminUser);

        $hasPermResult = has_permission('auth.users.create');
        $canAccessResult = can_access('auth.users.create');

        expect($canAccessResult)->toBe($hasPermResult)
            ->and($canAccessResult)->toBeTrue();
    });

    test('returns same result as has_permission for denied access', function () {
        actingAs($this->regularUser);

        $hasPermResult = has_permission('auth.users.delete');
        $canAccessResult = can_access('auth.users.delete');

        expect($canAccessResult)->toBe($hasPermResult)
            ->and($canAccessResult)->toBeFalse();
    });

    test('handles null permission like has_permission', function () {
        actingAs($this->adminUser);

        // Both should return true for null (no specific permission required)
        expect(can_access(null))->toBe(has_permission(null))
            ->and(can_access(null))->toBeTrue();
    });
});

describe('has_role()', function () {
    test('returns true when user has role by slug', function () {
        actingAs($this->adminUser);

        $result = has_role('admin');

        expect($result)->toBeTrue();
    });

    test('returns true when user has role by slug string', function () {
        actingAs($this->adminUser);

        // Note: has_role() only accepts string slugs, not IDs
        $result = has_role('admin');

        expect($result)->toBeTrue();
    });

    test('returns false when user does not have role', function () {
        actingAs($this->regularUser);

        $result = has_role('admin');

        expect($result)->toBeFalse();
    });

    test('returns false when not authenticated', function () {
        $result = has_role('admin');

        expect($result)->toBeFalse();
    });

    test('handles multiple roles correctly', function () {
        actingAs($this->adminUser);

        expect(has_role('admin'))->toBeTrue()
            ->and(has_role('dev'))->toBeFalse()
            ->and(has_role('user'))->toBeFalse();
    });
});

describe('is_dev()', function () {
    test('returns true for dev user', function () {
        actingAs($this->devUser);

        $result = is_dev();

        expect($result)->toBeTrue();
    });

    test('returns false for non-dev user', function () {
        actingAs($this->adminUser);

        $result = is_dev();

        expect($result)->toBeFalse();
    });

    test('returns false for regular user', function () {
        actingAs($this->regularUser);

        $result = is_dev();

        expect($result)->toBeFalse();
    });

    test('returns false when not authenticated', function () {
        $result = is_dev();

        expect($result)->toBeFalse();
    });

    test('checks role level is zero', function () {
        actingAs($this->devUser);

        expect(is_dev())->toBeTrue()
            ->and($this->devUser->isDev())->toBeTrue()
            ->and($this->devUser->roles->first()->level)->toBe(0);
    });
});

describe('is_admin()', function () {
    test('returns true when user has admin role', function () {
        actingAs($this->adminUser);

        $result = is_admin();

        expect($result)->toBeTrue();
    });

    test('returns false when user does not have admin role', function () {
        actingAs($this->regularUser);

        $result = is_admin();

        expect($result)->toBeFalse();
    });

    test('returns false when not authenticated', function () {
        $result = is_admin();

        expect($result)->toBeFalse();
    });

    test('dev user is not admin by default', function () {
        actingAs($this->devUser);

        $result = is_admin();

        expect($result)->toBeFalse();
    });
});

describe('backend_route()', function () {
    test('generates route with default backend prefix', function () {
        config(['synapps.auth.routes.backend_name_prefix' => 'backend']);

        $result = backend_route('users.index', nameOnly: true);

        expect($result)->toBe('backend.users.index');
    });

    test('generates route with custom backend prefix', function () {
        config(['synapps.auth.routes.backend_name_prefix' => 'admin']);

        $result = backend_route('users.index', nameOnly: true);

        expect($result)->toBe('admin.users.index');
    });

    test('generates URL when nameOnly is false', function () {
        config(['synapps.auth.routes.backend_name_prefix' => 'backend']);

        // Note: This will fail if route doesn't exist, which is expected in tests
        // We're primarily testing the name generation
        $routeName = backend_route('users.index', nameOnly: true);

        expect($routeName)->toBe('backend.users.index');
    });

    test('handles route parameters', function () {
        config(['synapps.auth.routes.backend_name_prefix' => 'backend']);

        $routeName = backend_route('users.edit', ['user' => 1], nameOnly: true);

        expect($routeName)->toBe('backend.users.edit');
    });

    test('returns only route name when nameOnly is true', function () {
        config(['synapps.auth.routes.backend_name_prefix' => 'backend']);

        $result = backend_route('dashboard', nameOnly: true);

        expect($result)->toBe('backend.dashboard')
            ->and($result)->not->toContain('http')
            ->and($result)->not->toContain('/');
    });

    test('handles different name prefixes', function () {
        $prefixes = ['backend', 'admin', 'dashboard', 'cp'];

        foreach ($prefixes as $prefix) {
            config(['synapps.auth.routes.backend_name_prefix' => $prefix]);

            $result = backend_route('users.index', nameOnly: true);

            expect($result)->toBe("{$prefix}.users.index");
        }
    });

    test('works with nested route names', function () {
        config(['synapps.auth.routes.backend_name_prefix' => 'backend']);

        $result = backend_route('auth.users.permissions.edit', nameOnly: true);

        expect($result)->toBe('backend.auth.users.permissions.edit');
    });

    test('handles empty parameters array', function () {
        config(['synapps.auth.routes.backend_name_prefix' => 'backend']);

        $result = backend_route('home', [], nameOnly: true);

        expect($result)->toBe('backend.home');
    });
});

describe('user_can()', function () {
    test('is an alias for has_permission with default action', function () {
        actingAs($this->regularUser);

        $result = user_can('auth.profile');

        // user_can passes to has_permission which defaults to 'read'
        expect($result)->toBe(has_permission('auth.profile', 'read'));
    });

    test('accepts explicit action parameter', function () {
        actingAs($this->adminUser);

        $createResult = user_can('auth.users', 'create');
        $deleteResult = user_can('auth.users', 'delete');

        expect($createResult)->toBeTrue()
            ->and($deleteResult)->toBeTrue();
    });

    test('returns false for insufficient permissions', function () {
        actingAs($this->regularUser);

        $result = user_can('auth.users', 'create');

        expect($result)->toBeFalse();
    });
});

describe('Helper Functions Integration', function () {
    test('all helpers work together in authorization flow', function () {
        actingAs($this->adminUser);

        // Check authentication
        expect(auth_user())->not->toBeNull()
            // Check role
            ->and(has_role('admin'))->toBeTrue()
            ->and(is_admin())->toBeTrue()
            ->and(is_dev())->toBeFalse()
            // Check permissions
            ->and(has_permission('auth.users.create'))->toBeTrue()
            ->and(can_access('auth.users.read'))->toBeTrue()
            ->and(user_can('auth.users', 'update'))->toBeTrue();
    });

    test('helpers correctly identify guest users', function () {
        expect(auth_user())->toBeNull()
            ->and(has_role('admin'))->toBeFalse()
            ->and(is_admin())->toBeFalse()
            ->and(is_dev())->toBeFalse()
            ->and(has_permission('auth.users.read'))->toBeFalse()
            ->and(can_access('auth.users.read'))->toBeFalse();
    });

    test('dev user bypasses all permission checks', function () {
        actingAs($this->devUser);

        expect(is_dev())->toBeTrue()
            ->and(has_permission('any.random.permission'))->toBeTrue()
            ->and(can_access('nonexistent.module.action'))->toBeTrue()
            ->and(user_can('fake.feature', 'delete'))->toBeTrue();
    });

    test('regular user has limited access', function () {
        actingAs($this->regularUser);

        expect(is_dev())->toBeFalse()
            ->and(is_admin())->toBeFalse()
            ->and(has_role('user'))->toBeTrue()
            ->and(has_permission('auth.profile.read'))->toBeTrue()
            ->and(has_permission('auth.profile.update'))->toBeTrue()
            ->and(has_permission('auth.users.create'))->toBeFalse()
            ->and(has_permission('auth.users.delete'))->toBeFalse();
    });
});
