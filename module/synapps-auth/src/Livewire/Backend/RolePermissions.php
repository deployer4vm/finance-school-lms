<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\RoleService;

class RolePermissions extends Component
{
    public Role $role;

    /** @var array<string, array{create?: bool, read?: bool, update?: bool, delete?: bool}> */
    public array $permissions = [];

    /** @var array<string, mixed> */
    public array $moduleAcl = [];

    private AuthService $authService;

    public function mount(Role $role, RoleService $roleService, AuthService $authService): void
    {
        $this->authService = $authService;

        // Check permission
        /** @var User $user */
        $user = Auth::user();
        if (! $roleService->canEditPermissions($user, $role)) {
            session()->flash('error', __('synauth::roles.messages.no_permission_permissions'));
            $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
        }

        $this->role = $role;

        // Load compiled ACL from all modules
        $this->loadModuleAcl();

        // Load existing permissions
        $this->loadRolePermissions();
    }

    protected function loadModuleAcl(): void
    {
        $this->moduleAcl = $this->authService->loadModuleAcl();
    }

    /**
     * @return array<string, mixed>
     */
    protected function loadAclFromModules(): array
    {
        $acl = [];
        $modulePaths = config('synapse.module_path.general', []);

        foreach ($modulePaths as $moduleId => $modulePath) {
            $moduleJsonPath = rtrim($modulePath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'module.json';

            if (File::exists($moduleJsonPath)) {
                $moduleData = json_decode(File::get($moduleJsonPath), true);

                if (isset($moduleData['acl']) && is_array($moduleData['acl'])) {
                    $acl[$moduleId] = $moduleData['acl'];
                }
            }
        }

        return $acl;
    }

    protected function loadRolePermissions(): void
    {
        $existingPermissions = $this->role->permissions()->get();

        foreach ($existingPermissions as $permission) {
            $key = $this->getPermissionKey(
                $permission->module_slug,
                $permission->feature_slug,
                $permission->sub_feature_slug
            );

            $this->permissions[$key] = [
                'create' => $permission->can_create,
                'read' => $permission->can_read,
                'update' => $permission->can_update,
                'delete' => $permission->can_delete,
            ];
        }
    }

    protected function getPermissionKey(string $module, string $feature, ?string $subFeature = null): string
    {
        return $subFeature
            ? "{$module}.{$feature}.{$subFeature}"
            : "{$module}.{$feature}";
    }

    /**
     * Persist role permissions.
     *
     * The `$permissions` argument is the Alpine-held client state (source of
     * truth during editing). The server property is synced so a failed redirect
     * still re-renders the page with the values the user just submitted.
     *
     * @param  array<string, array{create?: bool, read?: bool, update?: bool, delete?: bool}>|null  $permissions
     */
    public function save(?array $permissions = null): void
    {
        /** @var User $authUser */
        $authUser = Auth::user();
        if ($authUser->can('auth.permissions.read') === false
            || ! app(RoleService::class)->canEditPermissions($authUser, $this->role)) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::roles.messages.no_permission_permissions'),
            ]);

            return;
        }

        $permissions = $permissions ?? $this->permissions;
        $this->permissions = $permissions;

        try {
            $rows = [];
            $now = now();

            $existingConditions = $this->role->permissions()
                ->get(['module_slug', 'feature_slug', 'sub_feature_slug', 'condition'])
                ->mapWithKeys(fn (RolePermission $p) => [
                    ($p->sub_feature_slug
                        ? "{$p->module_slug}.{$p->feature_slug}.{$p->sub_feature_slug}"
                        : "{$p->module_slug}.{$p->feature_slug}") => $p->condition,
                ])
                ->all();

            foreach ($permissions as $key => $actions) {
                $parts = explode('.', $key);
                $module = $parts[0];
                $feature = $parts[1] ?? null;
                $subFeature = $parts[2] ?? null;

                if ($feature === null) {
                    continue;
                }

                $create = (bool) ($actions['create'] ?? false);
                $read = (bool) ($actions['read'] ?? false);
                $update = (bool) ($actions['update'] ?? false);
                $delete = (bool) ($actions['delete'] ?? false);

                if (! $create && ! $read && ! $update && ! $delete) {
                    continue;
                }

                $existingCondition = $existingConditions[$key] ?? null;

                $rows[] = [
                    'role_id' => $this->role->id,
                    'module_slug' => $module,
                    'feature_slug' => $feature,
                    'sub_feature_slug' => $subFeature,
                    'condition' => $existingCondition !== null ? json_encode($existingCondition) : null,
                    'can_create' => $create,
                    'can_read' => $read,
                    'can_update' => $update,
                    'can_delete' => $delete,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $oldPermissions = $this->role->permissions()
                ->get(['module_slug', 'feature_slug', 'sub_feature_slug', 'can_create', 'can_read', 'can_update', 'can_delete'])
                ->map(fn ($p) => $p->toArray())
                ->all();

            DB::transaction(function () use ($rows) {
                $this->role->permissions()->delete();

                if ($rows !== []) {
                    RolePermission::insert($rows);
                }
            });

            SynAuth::logActivity(
                Auth::user()?->id,
                'role.permissions_updated',
                "Updated permissions for role: {$this->role->name} ({$this->role->slug})",
                'auth.roles',
                before: ['id' => $this->role->id, 'permissions' => $oldPermissions],
                after: [
                    'id' => $this->role->id,
                    'permissions' => array_map(
                        fn (array $r) => [
                            'module_slug' => $r['module_slug'],
                            'feature_slug' => $r['feature_slug'],
                            'sub_feature_slug' => $r['sub_feature_slug'],
                            'can_create' => $r['can_create'],
                            'can_read' => $r['can_read'],
                            'can_update' => $r['can_update'],
                            'can_delete' => $r['can_delete'],
                        ],
                        $rows
                    ),
                ],
            );

            session()->flash('success', __('synauth::roles.messages.permissions_updated', ['name' => $this->role->name]));

            $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
        } catch (\Exception $e) {
            Log::error('Role permissions save failed', [
                'role_id' => $this->role->id,
                'exception' => $e,
            ]);
            session()->flash('error', __('synauth::roles.messages.error'));
        }
    }

    public function cancel(): void
    {
        $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
    }

    public function render(): View
    {
        return view('synauth::livewire.backend.role-permissions', [
            'userCount' => $this->role->users()->count(),
        ])->title(page_title(__('synauth::roles.permissions_title', ['name' => $this->role->name])));
    }
}
