<?php

declare(strict_types=1);

use VmEngine\SynAuth\Database\Seeders\RolePermissionsTableSeeder;
use VmEngine\SynAuth\Database\Seeders\RolesTableSeeder;
use VmEngine\SynAuth\Database\Seeders\TenantRoleSeeder;
use VmEngine\SynAuth\Models\Role;

it('seeds only the dev and admin roles for a tenant', function () {
    $this->seed(TenantRoleSeeder::class);

    expect(Role::orderBy('level')->pluck('slug')->all())->toBe(['dev', 'admin']);
});

it('can be run again without duplicating roles', function () {
    $this->seed(TenantRoleSeeder::class);
    $this->seed(TenantRoleSeeder::class);

    expect(Role::count())->toBe(2);
});

it('is declared as a tenant seeder in the module manifest', function () {
    $manifest = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/module.json'), true);

    // Roles first, then the permissions that attach to them.
    expect($manifest['tenancy']['seeders'] ?? [])->toBe([TenantRoleSeeder::class, RolePermissionsTableSeeder::class]);
});

it('keeps seeding all four central roles', function () {
    $this->seed(RolesTableSeeder::class);

    expect(Role::orderBy('level')->pluck('slug')->all())->toBe(['dev', 'admin', 'user', 'guest']);
});

it('names roles with their hardcoded defaults when no override is configured', function () {
    config()->set('synapps.auth.roles', []);

    $this->seed(RolesTableSeeder::class);

    expect(Role::pluck('name', 'slug')->all())->toBe([
        'dev' => 'Developer',
        'admin' => 'Administrator',
        'user' => 'User',
        'guest' => 'Guest',
    ]);
});

it('names a freshly seeded role from the per-deployment label override', function () {
    config()->set('synapps.auth.roles.seeder', [
        'admin' => 'Amilin',
        'user' => 'Anggota',
    ]);

    $this->seed(RolesTableSeeder::class);

    // Overridden labels apply; slugs and un-overridden labels are untouched.
    expect(Role::pluck('name', 'slug')->all())->toBe([
        'dev' => 'Developer',
        'admin' => 'Amilin',
        'user' => 'Anggota',
        'guest' => 'Guest',
    ]);
});

it('leaves an existing role name alone when an override is added later', function () {
    $this->seed(RolesTableSeeder::class);

    // Simulates a tenant admin having renamed the role through the Roles UI.
    Role::where('slug', 'admin')->update(['name' => 'Renamed By Hand']);

    config()->set('synapps.auth.roles.seeder.admin', 'Amilin');
    $this->seed(RolesTableSeeder::class);

    expect(Role::where('slug', 'admin')->value('name'))->toBe('Renamed By Hand')
        ->and(Role::count())->toBe(4);
});
