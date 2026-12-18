<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\Synapse\Traits\RemembersQueryParams;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\RoleService;

class RoleList extends Component
{
    use RemembersQueryParams;

    #[Url()]
    public string $search = '';

    public ?string $roleToDelete = null;

    /**
     * @return list<string>
     */
    protected function rememberedParams(): array
    {
        return ['search'];
    }

    public function mount(RoleService $roleService): void
    {
        // Check permission
        if (! $roleService->canManage(Auth::user())) {
            session()->flash('error', __('synauth::roles.messages.no_permission_manage'));
            $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
        }
    }

    public function confirmDelete(string $token): void
    {
        $this->roleToDelete = $token;
    }

    public function cancelDelete(): void
    {
        $this->roleToDelete = null;
    }

    public function deleteRole(RoleService $roleService): void
    {
        if (! $this->roleToDelete) {
            session()->flash('error', __('synauth::roles.messages.error'));

            return;
        }

        $id = Role::validateDeleteToken($this->roleToDelete);
        if (! $id) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::roles.messages.invalid_delete_token'),
            ]);
            $this->roleToDelete = null;

            return;
        }

        $role = Role::find($id);

        if (! $role) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::roles.errors.role_not_found'),
            ]);
            $this->roleToDelete = null;

            return;
        }

        /** @var User $authUser */
        $authUser = Auth::user();
        $authUser->loadMissing('roles');
        if (! $roleService->canEditPermissions($authUser, $role)) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::roles.messages.no_permission_delete'),
            ]);
            $this->roleToDelete = null;

            return;
        }

        $result = $roleService->delete($role);

        if ($result['success']) {
            $this->dispatch('synapse-confirmed');
            $this->dispatch('notify', [
                'variant' => 'success',
                'title' => 'Success',
                'message' => __('synauth::roles.messages.deleted', ['name' => $role->name]),
            ]);
            $this->roleToDelete = null;
        } else {
            session()->flash('error', $result['message']);
        }
    }

    public function render(RoleService $roleService): View
    {
        $roles = empty($this->search)
            ? $roleService->getRoleList()
            : $roleService->searchRoles($this->search);

        $statistics = $roleService->getStatistics();

        /** @var User $user */
        $user = Auth::user();
        $user->loadMissing('roles');

        $roleFlags = $roles->mapWithKeys(fn (Role $role) => [
            $role->id => [
                'canEdit' => $roleService->canEdit($user, $role),
                'canEditPermissions' => $roleService->canEditPermissions($user, $role),
                'canDelete' => $role->level !== 0 && $roleService->canEditPermissions($user, $role),
            ],
        ])->toArray();

        synav()->setActiveMenu('auth.roles');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('auth::menu.be.roles'),
            icon: 'ph ph-users-three',
        );

        return view('synauth::livewire.backend.role-list', [
            'roles' => $roles,
            'statistics' => $statistics,
            'roleFlags' => $roleFlags,
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title(__('auth::menu.be.roles')));
    }
}
