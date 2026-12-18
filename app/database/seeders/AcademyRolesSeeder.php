<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;

class AcademyRolesSeeder extends Seeder
{
    public function run(): void
    {
        $this->coreRole('dev', 'WebDev', 0);
        $superAdmin = $this->coreRole('super-admin', 'Super Admin', 1);
        $platformAdmin = $this->coreRole('admin', 'Platform Admin', 5);

        foreach ([
            ['reviewer', 'Reviewer', 10, true],
            ['instructor', 'Instructor', 20, true],
            ['finance', 'Finance Operator', 20, true],
            ['user', 'Student', 50, false],
        ] as [$slug, $name, $level, $backend]) {
            Role::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'level' => $level, 'based_on_id' => null,
                'can_access_frontend' => true, 'can_access_backend' => $backend,
            ]);
        }

        foreach ([$superAdmin, $platformAdmin] as $administrator) {
            $this->seedAdministratorPermissions($administrator);
        }

        $finance = Role::where('slug', 'finance')->firstOrFail();
        RolePermission::firstOrCreate([
            'role_id' => $finance->id, 'module_slug' => 'commerce', 'feature_slug' => 'orders', 'sub_feature_slug' => null,
        ], ['can_read' => true, 'can_create' => false, 'can_update' => true, 'can_delete' => false]);

        $instructor = Role::where('slug', 'instructor')->firstOrFail();
        RolePermission::firstOrCreate([
            'role_id' => $instructor->id, 'module_slug' => 'academy',
            'feature_slug' => 'courses', 'sub_feature_slug' => null,
        ], ['can_read' => true, 'can_create' => true, 'can_update' => true, 'can_delete' => false]);

        $reviewer = Role::where('slug', 'reviewer')->firstOrFail();
        foreach (['courses', 'review'] as $feature) {
            RolePermission::firstOrCreate([
                'role_id' => $reviewer->id, 'module_slug' => 'academy',
                'feature_slug' => $feature, 'sub_feature_slug' => null,
            ], ['can_read' => true, 'can_create' => false, 'can_update' => $feature === 'review', 'can_delete' => false]);
        }

        RolePermission::firstOrCreate([
            'role_id' => $reviewer->id, 'module_slug' => 'academy', 'feature_slug' => 'certificates', 'sub_feature_slug' => null,
        ], ['can_read' => true, 'can_create' => true, 'can_update' => false, 'can_delete' => false]);
    }

    private function coreRole(string $slug, string $name, int $level): Role
    {
        $role = Role::firstOrCreate(['slug' => $slug], [
            'name' => $name, 'level' => $level, 'based_on_id' => null,
            'can_access_frontend' => true, 'can_access_backend' => true,
        ]);
        $role->fill(['name' => $name, 'level' => $level]);
        if ($role->isDirty()) {
            $role->save();
        }

        if ($role->wasRecentlyCreated || $role->wasChanged()) {
            Cache::forget('auth.roles.list');
        }

        return $role;
    }

    private function seedAdministratorPermissions(Role $role): void
    {
        foreach ([
            ['auth', 'users', null, true],
            ['auth', 'roles', null, false],
            ['auth', 'permissions', null, false],
            ['auth', 'activity_log', null, false],
            ['cms', 'page', null, true],
            ['cms', 'builder', null, true],
            ['cms', 'article', 'section', true],
            ['cms', 'article', 'category', true],
            ['cms', 'article', null, true],
            ['cms', 'gallery', 'album', true],
            ['cms', 'gallery', 'image', true],
            ['cms', 'gallery', 'banner', true],
            ['cms', 'menu', null, true],
            ['cms', 'tag', null, true],
            ['cms', 'download', 'category', true],
            ['cms', 'download', 'file', true],
            ['fm', 'manage', null, true],
        ] as [$module, $feature, $subFeature, $write]) {
            RolePermission::firstOrCreate([
                'role_id' => $role->id, 'module_slug' => $module,
                'feature_slug' => $feature, 'sub_feature_slug' => $subFeature,
            ], [
                'can_read' => true, 'can_create' => $write,
                'can_update' => $write, 'can_delete' => $write,
            ]);
        }

        foreach (['catalog', 'orders'] as $feature) {
            RolePermission::firstOrCreate([
                'role_id' => $role->id, 'module_slug' => 'commerce', 'feature_slug' => $feature, 'sub_feature_slug' => null,
            ], ['can_read' => true, 'can_create' => false, 'can_update' => true, 'can_delete' => false]);
        }

        foreach (['courses', 'review', 'publish', 'assignments', 'certificates', 'operations'] as $feature) {
            RolePermission::firstOrCreate([
                'role_id' => $role->id, 'module_slug' => 'academy', 'feature_slug' => $feature, 'sub_feature_slug' => null,
            ], [
                'can_read' => true, 'can_create' => in_array($feature, ['courses', 'certificates'], true),
                'can_update' => true, 'can_delete' => false,
            ]);
        }
    }
}
