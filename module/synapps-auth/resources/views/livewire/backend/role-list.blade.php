<div x-data="{ pageName: @js(__('synauth::roles.title')), isHome: false }">
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <!-- Main Content -->
    <div class="space-y-5 sm:space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="px-5 py-4 sm:px-6 sm:py-5">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        Roles
                    </h3>
                </div>
                <div class="flex flex-col gap-3 px-5 pb-4 sm:my-auto sm:flex-row sm:items-center sm:pb-0">
                    @if (auth()->user()->can('auth.roles.create'))
                        <div>
                            <a
                                class="btn primary w-full justify-center sm:w-auto"
                                href="{{ backend_route('auth.roles.create') }}"
                                wire:navigate
                            >
                                <span class="ph ph-plus"></span>
                                Create Role
                            </a>
                        </div>
                    @endif
                    <div class="w-full sm:w-auto">
                        <x-synapse-search-box
                            id="q"
                            name="q"
                            placeholder="Search roles..."
                            wire:model.live.debounce="search"
                        />
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-100 dark:border-gray-800">
                <div class="max-w-full overflow-x-auto">
                    <table
                        class="datatable min-w-full"
                        width="100%"
                        cellspacing="0"
                    >
                        <thead>
                            <tr>
                                <th>
                                    <p>Role Name</p>
                                </th>
                                <th>
                                    <p>Slug</p>
                                </th>
                                <th>
                                    <p>Level</p>
                                </th>
                                <th>
                                    <p>Users</p>
                                </th>
                                <th>
                                    <p>Description</p>
                                </th>
                                <th>
                                    <p>Actions</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($roles as $role)
                                <tr wire:key="role-{{ $role->id }}">
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if ($role->level === 0)
                                                <span class="ph ph-crown text-warning"></span>
                                            @else
                                                <span class="ph ph-shield-check text-primary"></span>
                                            @endif
                                            <p class="font-medium">{{ $role->name }}</p>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="font-mono text-sm">{{ $role->slug }}</p>
                                    </td>
                                    <td>
                                        <x-synapse-badge :color="$role->level === 0
                                            ? 'warning'
                                            : ($role->level <= 5
                                                ? 'success'
                                                : 'gray')">
                                            Level {{ $role->level }}
                                        </x-synapse-badge>
                                    </td>
                                    <td>
                                        <p>{{ $role->users_count }}</p>
                                    </td>
                                    <td>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ $role->description ? Str::limit($role->description, 50) : '-' }}
                                        </p>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if (auth()->user()->can('auth.roles.update') && $roleFlags[$role->id]['canEdit'])
                                                <a
                                                    class="btn-icon warning has-tooltip group"
                                                    href="{{ backend_route('auth.roles.edit', ['role' => $role->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="ph ph-note-pencil"></span>
                                                    <span class="tooltip">Edit</span>
                                                </a>
                                            @endif
                                            @if (auth()->user()->can('auth.roles.delete') && $roleFlags[$role->id]['canDelete'])
                                                <button
                                                    class="btn-icon danger has-tooltip group"
                                                    type="button"
                                                    x-data="authRoleDeleteConfirm('Are you sure you want to delete the role &quot;{{ $role->name }}&quot;? {{ $role->users_count > 0 ? 'This role is assigned to ' . $role->users_count . ' user(s).' : '' }}')"
                                                    @click="handleClick()"
                                                    wire:click="confirmDelete('{{ $role->delete_token }}')"
                                                >
                                                    <span class="ph ph-trash"></span>
                                                    <span class="tooltip">Delete</span>
                                                </button>
                                            @endif
                                            @if (auth()->user()->can('auth.permissions.read') && $roleFlags[$role->id]['canEditPermissions'])
                                                <a
                                                    class="btn-icon primary has-tooltip group"
                                                    href="{{ backend_route('auth.roles.permissions', ['role' => $role->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="ph ph-key"></span>
                                                    <span class="tooltip">Permissions</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        class="py-8 text-center text-gray-500 dark:text-gray-400"
                                        colspan="6"
                                    >
                                        @if ($search)
                                            No roles found matching "{{ $search }}".
                                        @else
                                            No roles found. Create your first role to get started.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
            Alpine.data('authRoleDeleteConfirm', (message) => ({
                handleClick() {
                    this.$dispatch('confirm-dialog', {
                        title: 'Delete Role',
                        message,
                        confirmText: 'Yes, Delete',
                        cancelText: 'Cancel',
                        confirmColor: 'danger',
                        icon: 'ph ph-trash',
                        onConfirm: () => {
                            this.$wire.deleteRole();
                        }
                    });
                }
            }));
        };
        document.addEventListener('alpine:init', register);
        if (window.Alpine) {
            register();
        }
    })();
</script>
