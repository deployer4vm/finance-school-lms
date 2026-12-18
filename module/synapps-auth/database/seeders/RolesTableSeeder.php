<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Seeders;

use Illuminate\Database\Seeder;
use VmEngine\SynAuth\Models\Role;

class RolesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // dev + admin: the same base roles every tenant database starts with.
        $this->call(TenantRoleSeeder::class);

        // Create user role (level 10)
        Role::firstOrCreate(
            ['slug' => 'user'],
            [
                'name' => config('synapps.auth.roles.seeder.user', 'User'),
                'level' => 10,
                'based_on_id' => null,
                'description' => 'Standard user role with basic permissions',
                'can_access_frontend' => true,
                'can_access_backend' => false,
            ]
        );

        // Create guest role (level 15)
        Role::firstOrCreate(
            ['slug' => 'guest'],
            [
                'name' => config('synapps.auth.roles.seeder.guest', 'Guest'),
                'level' => 15,
                'based_on_id' => null,
                'description' => 'Guest role with minimal permissions',
                'can_access_frontend' => true,
                'can_access_backend' => false,
            ]
        );
    }
}
