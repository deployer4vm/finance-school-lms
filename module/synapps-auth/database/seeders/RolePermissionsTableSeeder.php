<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Services\AuthService;

class RolePermissionsTableSeeder extends Seeder
{
    private $authService;

    public function __construct()
    {
        $this->authService = app(AuthService::class);
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get roles
        $adminRole = Role::where('slug', 'admin')->first();
        $userRole = Role::where('slug', 'user')->first();
        $guestRole = Role::where('slug', 'guest')->first();

        // Dev role has all permissions by default (handled in code), so we skip it

        if ($adminRole) {
            $this->seedAdminPermissions($adminRole);
        }

        if ($userRole) {
            $this->seedUserPermissions($userRole);
        }

        if ($guestRole) {
            $this->seedGuestPermissions($guestRole);
        }
    }

    /**
     * Seed admin role permissions from ACL configuration.
     * Admin gets full access to all features defined in module ACL.
     */
    private function seedAdminPermissions(Role $role): void
    {
        $acl = $this->loadAcl();

        foreach ($acl as $moduleSlug => $features) {
            foreach ($features as $featureSlug => $featureData) {
                // Create main feature permission with full CRUD
                $this->createPermission(
                    role: $role,
                    module: $moduleSlug,
                    feature: $featureSlug,
                    subFeature: null,
                    acl: $featureData,
                    fullAccess: true  // Admin gets full access
                );

                // Create sub-feature permissions if they exist
                if (isset($featureData['sub']) && is_array($featureData['sub'])) {
                    foreach ($featureData['sub'] as $subFeatureSlug => $subFeatureData) {
                        $this->createPermission(
                            role: $role,
                            module: $moduleSlug,
                            feature: $featureSlug,
                            subFeature: $subFeatureSlug,
                            acl: $subFeatureData,
                            fullAccess: true  // Admin gets full access
                        );
                    }
                }
            }
        }
    }

    /**
     * Seed user role permissions (read and update own profile).
     */
    private function seedUserPermissions(Role $role): void
    {
        RolePermission::firstOrCreate(
            [
                'role_id' => $role->id,
                'module_slug' => 'auth',
                'feature_slug' => 'profile',
                'sub_feature_slug' => null,
            ],
            [
                'can_create' => false,
                'can_read' => true,
                'can_update' => true,
                'can_delete' => false,
            ]
        );
    }

    /**
     * Seed guest role permissions (read-only profile).
     */
    private function seedGuestPermissions(Role $role): void
    {
        RolePermission::firstOrCreate(
            [
                'role_id' => $role->id,
                'module_slug' => 'auth',
                'feature_slug' => 'profile',
                'sub_feature_slug' => null,
            ],
            [
                'can_create' => false,
                'can_read' => true,
                'can_update' => false,
                'can_delete' => false,
            ]
        );
    }

    /**
     * Load ACL configuration from compiled file or module.json.
     */
    private function loadAcl(): array
    {
        return $this->authService->loadModuleAcl();
    }

    /**
     * Create a role permission from ACL data.
     */
    private function createPermission(
        Role $role,
        string $module,
        string $feature,
        ?string $subFeature,
        array $acl,
        bool $fullAccess = false
    ): void {
        // If fullAccess is true, grant all available actions from ACL
        // Otherwise, only grant actions that are enabled in ACL
        $permissionData = [
            'role_id' => $role->id,
            'module_slug' => $module,
            'feature_slug' => $feature,
            'sub_feature_slug' => $subFeature,
            'can_create' => $fullAccess ? (bool) ($acl['create'] ?? 0) : false,
            'can_read' => $fullAccess ? (bool) ($acl['read'] ?? 0) : false,
            'can_update' => $fullAccess ? (bool) ($acl['update'] ?? 0) : false,
            'can_delete' => $fullAccess ? (bool) ($acl['delete'] ?? 0) : false,
        ];

        RolePermission::firstOrCreate(
            [
                'role_id' => $role->id,
                'module_slug' => $module,
                'feature_slug' => $feature,
                'sub_feature_slug' => $subFeature,
            ],
            $permissionData
        );
    }
}
