<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Seeders;

use Illuminate\Database\Seeder;

class SynAuthSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            RolesTableSeeder::class,
            RolePermissionsTableSeeder::class,
        ]);
    }
}
