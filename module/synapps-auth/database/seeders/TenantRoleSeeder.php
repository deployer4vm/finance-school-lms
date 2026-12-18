<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Seeders;

use Illuminate\Database\Seeder;
use VmEngine\SynAuth\Models\Role;

/**
 * Base roles every tenant database starts with (declared under
 * `tenancy.seeders` in module.json, run by synapps-tenancy when it provisions
 * a tenant). Other modules add their own roles with their own tenant seeders.
 * Must stay idempotent: it is re-run on existing tenants.
 */
class TenantRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create dev role (level 0 - superuser)
        Role::firstOrCreate(
            ['slug' => 'dev'],
            [
                'name' => config('synapps.auth.roles.seeder.dev', 'Developer'),
                'level' => 0,
                'based_on_id' => null,
                'description' => 'Developer/Superuser role with full access to all features',
                'can_access_frontend' => true,
                'can_access_backend' => true,
            ]
        );

        // Create admin role (level 5)
        Role::firstOrCreate(
            ['slug' => 'admin'],
            [
                'name' => config('synapps.auth.roles.seeder.admin', 'Administrator'),
                'level' => 5,
                'based_on_id' => null,
                'description' => 'Administrator role with elevated privileges',
                'can_access_frontend' => true,
                'can_access_backend' => true,
            ]
        );
    }
}
