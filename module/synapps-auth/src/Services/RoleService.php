<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Traits\Macroable;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

class RoleService
{
    use Macroable;

    /**
     * @return Collection<int, Role>
     */
    public function getRoleList(): Collection
    {
        $user = Auth::user();

        return Role::withCount('users')
            ->where('level', '>=', $user->highestRole()->level)
            ->orderBy('level', 'asc')
            ->get();
    }

    /**
     * Get all roles with user count.
     *
     * @return Collection<int, Role>
     */
    public function getAllRoles(): Collection
    {
        return Role::withCount('users')
            ->orderBy('level', 'asc')
            ->get();
    }

    /**
     * Search roles by name or slug.
     *
     * @return Collection<int, Role>
     */
    public function searchRoles(string $search): Collection
    {
        return Role::withCount('users')
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->orderBy('level', 'asc')
            ->get();
    }

    /**
     * Get roles by level range.
     *
     * @return Collection<int, Role>
     */
    public function getRolesByLevel(?int $minLevel = null, ?int $maxLevel = null): Collection
    {
        $query = Role::withCount('users');

        if ($minLevel !== null) {
            $query->where('level', '>=', $minLevel);
        }

        if ($maxLevel !== null) {
            $query->where('level', '<=', $maxLevel);
        }

        return $query->orderBy('level', 'asc')->get();
    }

    /**
     * Check if role can be deleted.
     *
     * @return array<string, mixed>
     */
    public function canDelete(Role $role): array
    {
        // Dev role cannot be deleted
        if ($role->level === 0) {
            return [
                'can_delete' => false,
                'reason' => __('synauth::roles.errors.cannot_delete_dev'),
            ];
        }

        // Check if role has users
        $userCount = $role->users()->count();
        if ($userCount > 0) {
            return [
                'can_delete' => false,
                'reason' => __('synauth::roles.errors.cannot_delete_has_users', ['count' => $userCount]),
                'user_count' => $userCount,
            ];
        }

        // Check if other roles are based on this role
        $dependentRoles = Role::where('based_on_id', $role->id)->count();
        if ($dependentRoles > 0) {
            return [
                'can_delete' => false,
                'reason' => __('synauth::roles.errors.cannot_delete_has_dependents', ['count' => $dependentRoles]),
                'dependent_count' => $dependentRoles,
            ];
        }

        return [
            'can_delete' => true,
        ];
    }

    /**
     * Delete a role.
     *
     * @return array<string, mixed>
     */
    public function delete(Role $role): array
    {
        $canDelete = $this->canDelete($role);

        if (! $canDelete['can_delete']) {
            return [
                'success' => false,
                'message' => $canDelete['reason'],
                'error' => 'cannot_delete',
            ];
        }

        $deletedData = [
            'role_id' => $role->id,
            'name' => $role->name,
            'slug' => $role->slug,
            'level' => $role->level,
            'based_on_id' => $role->based_on_id,
        ];

        // Delete permissions first
        $role->permissions()->delete();

        // Delete role
        $role->delete();

        // Clear roles cache
        cache()->forget('auth.roles.list');

        SynAuth::logActivity(
            Auth::user()?->id,
            'role.deleted',
            "Deleted role: {$deletedData['name']} ({$deletedData['slug']})",
            'auth.roles',
            before: $deletedData,
            after: null,
        );

        return [
            'success' => true,
            'message' => __('synauth::roles.messages.deleted', ['name' => $role->name]),
        ];
    }

    /**
     * Get available parent roles (for based_on field).
     *
     * @return Collection<int, Role>
     */
    public function getAvailableParentRoles(?Role $currentRole = null): Collection
    {
        $query = Role::orderBy('level', 'asc');

        // Exclude current role if editing (can't be based on itself)
        if ($currentRole) {
            $query->where('id', '!=', $currentRole->id);
        }

        return $query->get();
    }

    /**
     * Check if user can manage roles.
     */
    public function canManage(User $user): bool
    {
        // Dev role can manage all roles
        if ($user->isDev()) {
            return true;
        }

        // Users with roles can manage roles at their level or lower
        // Get user's highest role (lowest level number)
        $userHighestRole = $user->roles()->orderBy('level', 'asc')->first();

        return $userHighestRole !== null;
    }

    /**
     * Check if user can edit a role's basic data (name, slug, level, description, etc.).
     *
     * Non-dev users can edit roles with a strictly higher level number than their own,
     * and can edit data (but not permissions) of their own assigned role.
     */
    public function canEdit(User $user, Role $role): bool
    {
        $user->loadMissing('roles');

        if ($user->isDev()) {
            return true;
        }

        if ($role->level === 0) {
            return false;
        }

        $highestRole = $user->highestRole();

        if (! $highestRole) {
            return false;
        }

        if ($role->level > $highestRole->level) {
            return true;
        }

        if ($role->level === $highestRole->level && $user->roles->contains('id', $role->id)) {
            return true;
        }

        return false;
    }

    /**
     * Check if user can edit a role's permissions.
     *
     * Non-dev users can only edit permissions for roles with a strictly higher level number
     * than their own — never for their own role or any higher-privilege role.
     */
    public function canEditPermissions(User $user, Role $role): bool
    {
        $user->loadMissing('roles');

        if ($user->isDev()) {
            return true;
        }

        $highestRole = $user->highestRole();

        if (! $highestRole) {
            return false;
        }

        return $role->level > $highestRole->level;
    }

    /**
     * Get role statistics.
     *
     * @return array<string, int>
     */
    public function getStatistics(): array
    {
        return [
            'total_roles' => Role::count(),
            'dev_roles' => Role::where('level', 0)->count(),
            'custom_roles' => Role::where('level', '>', 0)->count(),
            'roles_with_users' => Role::has('users')->count(),
            'total_users' => User::count(),
        ];
    }

    /**
     * Register permissions for a role from module ACL structure.
     *
     * @param  Role  $role  The role to register permissions for
     * @param  string  $moduleSlug  The module slug (e.g., 'blog')
     * @param  array<string, mixed>  $features  ACL structure from module.json
     *
     * Example:
     * $roleService->registerModulePermissions($adminRole, 'blog', [
     *     'posts' => [
     *         'label' => '__blog::acl.posts',
     *         'create' => 1,
     *         'read' => 1,
     *         'update' => 1,
     *         'delete' => 1,
     *         'sub' => [
     *             'categories' => [
     *                 'label' => '__blog::acl.categories',
     *                 'create' => 1,
     *                 'read' => 1,
     *                 'update' => 1,
     *                 'delete' => 1,
     *             ],
     *         ],
     *     ],
     * ]);
     */
    public function registerModulePermissions(Role $role, string $moduleSlug, array $features): void
    {
        foreach ($features as $featureSlug => $featureConfig) {
            // Register main feature permissions
            $this->createOrUpdatePermission($role, $moduleSlug, $featureSlug, null, $featureConfig);

            // Register sub-feature permissions if they exist
            if (isset($featureConfig['sub']) && is_array($featureConfig['sub'])) {
                foreach ($featureConfig['sub'] as $subFeatureSlug => $subFeatureConfig) {
                    $this->createOrUpdatePermission($role, $moduleSlug, $featureSlug, $subFeatureSlug, $subFeatureConfig);
                }
            }
        }
    }

    /**
     * Create or update a role permission.
     *
     * @param  array<string, mixed>  $config
     */
    protected function createOrUpdatePermission(
        Role $role,
        string $moduleSlug,
        string $featureSlug,
        ?string $subFeatureSlug,
        array $config
    ): void {
        RolePermission::updateOrCreate(
            [
                'role_id' => $role->id,
                'module_slug' => $moduleSlug,
                'feature_slug' => $featureSlug,
                'sub_feature_slug' => $subFeatureSlug,
            ],
            [
                'can_create' => (bool) ($config['create'] ?? false),
                'can_read' => (bool) ($config['read'] ?? false),
                'can_update' => (bool) ($config['update'] ?? false),
                'can_delete' => (bool) ($config['delete'] ?? false),
            ]
        );
    }
}
