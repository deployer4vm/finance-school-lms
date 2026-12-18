<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Services\RoleService;

class RoleEdit extends Component
{
    public Role $role;

    public string $name = '';

    public string $slug = '';

    public int $level = 10;

    public ?int $based_on_id = null;

    public string $description = '';

    public bool $autoGenerateSlug = false;

    public bool $can_access_frontend = true;

    public bool $can_access_backend = false;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/|unique:roles,slug,'.$this->role->id,
            'level' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    if ($this->role->level === 0 && $value !== 0) {
                        $fail('Cannot change level of dev/superuser role.');
                    } elseif ($this->role->level !== 0 && $value < 1) {
                        $fail('Level must be at least 1 (level 0 is reserved for dev role).');
                    } elseif ($value > 999) {
                        $fail('Level cannot exceed 999.');
                    }
                },
            ],
            'based_on_id' => [
                'nullable',
                'exists:roles,id',
                function ($attribute, $value, $fail) {
                    if ($value == $this->role->id) {
                        $fail('A role cannot be based on itself.');
                    }
                },
            ],
            'description' => 'nullable|string|max:500',
            'can_access_frontend' => 'boolean',
            'can_access_backend' => 'boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'slug.regex' => __('synauth::roles.validation.slug_regex'),
            'slug.unique' => __('synauth::roles.validation.slug_unique'),
        ];
    }

    public function mount(Role $role, RoleService $roleService): void
    {
        // Check permission
        if (! $roleService->canEdit(Auth::user(), $role)) {
            session()->flash('error', __('synauth::roles.messages.no_permission_edit'));
            $this->redirectRoute(backend_route('auth.roles.index', nameOnly: true), navigate: true);
        }

        $this->role = $role;
        $this->name = $role->name;
        $this->slug = $role->slug;
        $this->level = $role->level;
        $this->based_on_id = $role->based_on_id;
        $this->description = $role->description ?? '';
        $this->can_access_frontend = (bool) ($role->can_access_frontend ?? true);
        $this->can_access_backend = (bool) ($role->can_access_backend ?? false);
    }

    public function updatedName(): void
    {
        if ($this->autoGenerateSlug) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function updatedSlug(): void
    {
        // If user manually edits slug, disable auto-generation
        $this->autoGenerateSlug = false;
    }

    public function save(): void
    {
        $this->validate();

        try {
            $oldData = [
                'name' => $this->role->name,
                'slug' => $this->role->slug,
                'level' => $this->role->level,
                'based_on_id' => $this->role->based_on_id,
                'description' => $this->role->description,
                'can_access_frontend' => $this->role->can_access_frontend,
                'can_access_backend' => $this->role->can_access_backend,
            ];

            // Dev role protection
            if ($this->role->level === 0) {
                // Only allow updating description for dev role
                $this->role->update([
                    'description' => $this->description,
                ]);
            } else {
                $this->role->update([
                    'name' => $this->name,
                    'slug' => $this->slug,
                    'level' => $this->level,
                    'based_on_id' => $this->based_on_id,
                    'description' => $this->description,
                    'can_access_frontend' => $this->can_access_frontend,
                    'can_access_backend' => $this->can_access_backend,
                ]);
            }

            // Clear roles cache
            cache()->forget('auth.roles.list');

            SynAuth::logActivity(
                Auth::user()?->id,
                'role.updated',
                "Updated role: {$this->role->name} ({$this->role->slug})",
                'auth.roles',
                before: array_merge(['id' => $this->role->id], $oldData),
                after: [
                    'id' => $this->role->id,
                    'name' => $this->role->name,
                    'slug' => $this->role->slug,
                    'level' => $this->role->level,
                    'based_on_id' => $this->role->based_on_id,
                    'description' => $this->role->description,
                    'can_access_frontend' => $this->role->can_access_frontend,
                    'can_access_backend' => $this->role->can_access_backend,
                ],
            );

            session()->flash('success', __('synauth::roles.messages.updated', ['name' => $this->role->name]));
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
        $availableParentRoles = $roleService->getAvailableParentRoles($this->role);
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
            label: __('auth::roles.edit_title'),
        );

        return view('synauth::livewire.backend.role-edit', [
            'availableParentRoles' => $availableParentRoles,
            'roleOptions' => $roleOptions,
            'isDevRole' => $this->role->level === 0,
            'userCount' => $this->role->users()->count(),
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title(__('auth::roles.edit_title')));
    }
}
