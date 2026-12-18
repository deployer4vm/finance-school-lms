<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\RoleService;

class RoleCreate extends Component
{
    public string $name = '';

    public string $slug = '';

    public int $level = 10;

    public ?int $based_on_id = null;

    public string $description = '';

    public bool $can_access_frontend = true;

    public bool $can_access_backend = false;

    /** @var array<string, string> */
    protected $rules = [
        'name' => 'required|string|max:255',
        'slug' => 'required|string|max:255|unique:roles,slug|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
        'level' => 'required|integer|min:1|max:999',
        'based_on_id' => 'nullable|exists:roles,id',
        'description' => 'nullable|string|max:500',
        'can_access_frontend' => 'boolean',
        'can_access_backend' => 'boolean',
    ];

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'slug.regex' => __('synauth::roles.validation.slug_regex'),
            'slug.unique' => __('synauth::roles.validation.slug_unique'),
            'level.min' => __('synauth::roles.validation.level_min'),
        ];
    }

    public function mount(RoleService $roleService): void
    {
        // Check permission
        /** @var User|null $user */
        $user = Auth::user();
        if (! $roleService->canManage($user)) {
            session()->flash('error', __('synauth::roles.messages.no_permission_create'));
            $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
        }
    }

    public function updatedBasedOnId(): void
    {
        if ($this->based_on_id) {
            $parent = Role::find($this->based_on_id);
            if ($parent) {
                $this->can_access_frontend = (bool) ($parent->can_access_frontend ?? true);
                $this->can_access_backend = (bool) ($parent->can_access_backend ?? false);
            }
        }
    }

    public function save(): void
    {
        $this->validate();

        try {
            /** @var Role $role */
            $role = Role::create([
                'name' => $this->name,
                'slug' => $this->slug,
                'level' => $this->level,
                'based_on_id' => $this->based_on_id,
                'description' => $this->description,
                'can_access_frontend' => $this->can_access_frontend,
                'can_access_backend' => $this->can_access_backend,
            ]);

            // If role is based on another, copy its permissions
            if ($this->based_on_id) {
                /** @var Role|null $parentRole */
                $parentRole = Role::find($this->based_on_id);
                if ($parentRole) {
                    $permissions = $parentRole->permissions()->get();
                    foreach ($permissions as $permission) {
                        $role->permissions()->create([
                            'module_slug' => $permission->module_slug,
                            'feature_slug' => $permission->feature_slug,
                            'sub_feature_slug' => $permission->sub_feature_slug,
                            'can_create' => $permission->can_create,
                            'can_read' => $permission->can_read,
                            'can_update' => $permission->can_update,
                            'can_delete' => $permission->can_delete,
                        ]);
                    }
                }
            }

            // Clear roles cache
            cache()->forget('auth.roles.list');

            SynAuth::logActivity(
                Auth::user()?->id,
                'role.created',
                "Created role: {$role->name} ({$role->slug})",
                'auth.roles',
                before: null,
                after: [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'level' => $role->level,
                    'based_on_id' => $role->based_on_id,
                    'can_access_frontend' => $role->can_access_frontend,
                    'can_access_backend' => $role->can_access_backend,
                ],
            );

            session()->flash('success', __('synauth::roles.messages.created', ['name' => $role->name]));

            $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
        } catch (\Exception $e) {
            session()->flash('error', __('synauth::roles.messages.error'));
        }
    }

    public function cancel(): void
    {
        $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
    }

    public function render(RoleService $roleService): View
    {
        $availableParentRoles = $roleService->getAvailableParentRoles();
        $roleOptions = [['value' => '', 'label' => __('synauth::roles.form.based_on_none')]];
        foreach ($availableParentRoles as $parentRole) {
            $roleOptions[] = ['value' => $parentRole->id, 'label' => $parentRole->name];
        }

        synav()->setActiveMenu('auth.roles');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('auth::menu.be.roles'),
            icon: 'ph ph-users-three',
            url: backend_route('auth.roles.index'),
        )->add(
            label: __('auth::roles.create_title'),
        );

        return view('synauth::livewire.backend.role-create', [
            'availableParentRoles' => $availableParentRoles,
            'roleOptions' => $roleOptions,
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title(__('auth::roles.create_title')));
    }
}
