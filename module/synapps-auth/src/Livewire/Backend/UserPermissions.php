<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\UserPermissionService;

class UserPermissions extends Component
{
    public User $targetUser;

    /** @var array<string, array{type: string, create: bool, read: bool, update: bool, delete: bool}> */
    public array $permissions = [];

    /**
     * Expiry per permission row, bound to <x-synapse-datepicker>. Keyed by wireKey()
     * (dots → "__") because "auth.roles" would be split into a nested wire:model path.
     *
     * @var array<string, string|null>
     */
    public array $expiresAt = [];

    /** @var array<string, mixed> */
    public array $moduleAcl = [];

    public function mount(int $userId, UserPermissionService $userPermissionService, AuthService $authService): void
    {
        $target = User::findOrFail($userId);

        /** @var User $actor */
        $actor = Auth::user();
        if (! $userPermissionService->canEditPermissions($actor, $target)) {
            session()->flash('error', __('synauth::user_permissions.messages.no_permission'));
            $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);

            return;
        }

        $this->targetUser = $target;
        $this->moduleAcl = $authService->loadModuleAcl();
        $this->seedExpiresAt();
        $this->loadPermissions($userPermissionService);
    }

    /**
     * Pre-create an expiry slot for every ACL row: $wire.entangle() in the datepicker
     * fails for keys that don't exist on the component yet.
     */
    protected function seedExpiresAt(): void
    {
        foreach ($this->moduleAcl as $moduleId => $features) {
            foreach ((array) $features as $featureSlug => $featureData) {
                $this->expiresAt[self::wireKey("{$moduleId}.{$featureSlug}")] = null;

                foreach ((array) ($featureData['sub'] ?? []) as $subFeatureSlug => $subFeatureData) {
                    $this->expiresAt[self::wireKey("{$moduleId}.{$featureSlug}.{$subFeatureSlug}")] = null;
                }
            }
        }
    }

    protected function loadPermissions(UserPermissionService $userPermissionService): void
    {
        foreach ($userPermissionService->getPermissionsForUser($this->targetUser) as $permission) {
            $key = $permission->sub_feature_slug
                ? "{$permission->module_slug}.{$permission->feature_slug}.{$permission->sub_feature_slug}"
                : "{$permission->module_slug}.{$permission->feature_slug}";

            $this->permissions[$key] = [
                'type' => $permission->type->value,
                'create' => $permission->can_create,
                'read' => $permission->can_read,
                'update' => $permission->can_update,
                'delete' => $permission->can_delete,
            ];
            $this->expiresAt[self::wireKey($key)] = $permission->expires_at?->format('Y-m-d H:i');
        }
    }

    public static function wireKey(string $permissionKey): string
    {
        return str_replace('.', '__', $permissionKey);
    }

    /**
     * @param  array<string, array{type: string, create: bool, read: bool, update: bool, delete: bool}>|null  $permissions
     */
    public function save(UserPermissionService $userPermissionService, ?array $permissions = null): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        if (! $userPermissionService->canEditPermissions($actor, $this->targetUser)) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::user_permissions.messages.no_permission'),
            ]);

            return;
        }

        $permissions = $permissions ?? $this->permissions;
        $this->permissions = $permissions;

        $this->validate(['expiresAt.*' => ['nullable', 'date_format:Y-m-d H:i']]);

        foreach ($permissions as $key => $data) {
            $permissions[$key]['expires_at'] = $this->expiresAt[self::wireKey($key)] ?? null;
        }

        $userPermissionService->syncPermissions($actor, $this->targetUser, $permissions);

        session()->flash('success', __('synauth::user_permissions.messages.updated', ['name' => $this->targetUser->name]));

        $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);
    }

    public function cancel(): void
    {
        $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);
    }

    public function render(): View
    {
        return view('synauth::livewire.backend.user-permissions')
            ->title(page_title(__('synauth::user_permissions.title', ['name' => $this->targetUser->name])));
    }
}
