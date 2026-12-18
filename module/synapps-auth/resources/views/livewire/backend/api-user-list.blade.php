<div x-data="{ pageName: @js(__('synauth::api_users.title')), isHome: false, drawerOpen: false }">
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <!-- Main Content -->
    <div class="space-y-5 sm:space-y-6">
        <div class="syn-panel">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="syn-panel-title-wrap">
                    <h3 class="syn-panel-title">
                        {{ __('synauth::api_users.title') }}
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.info.api_user_description') }}
                    </p>
                </div>
                <div class="flex flex-col gap-3 px-5 pb-4 sm:my-auto sm:flex-row sm:items-center sm:pb-0">
                    @if (auth()->user()->can('auth.api_users.create'))
                        <div>
                            <a
                                class="btn primary w-full justify-center sm:w-auto"
                                href="{{ backend_route('auth.api_users.create') }}"
                                wire:navigate
                            >
                                <span class="ph ph-plus"></span>
                                {{ __('synauth::api_users.create_api_user') }}
                            </a>
                        </div>
                    @endif
                    <div class="w-full sm:w-auto">
                        <x-synapse-search-box
                            id="search"
                            name="search"
                            :placeholder="__('synauth::api_users.search_placeholder')"
                            wire:model.live.debounce="search"
                        >
                            <x-slot:trailing>
                                <button
                                    type="button"
                                    class="btn"
                                    title="{{ __('synauth::api_users.search_placeholder') }}"
                                    @click="drawerOpen = true"
                                >
                                    <span class="ph ph-funnel"></span>
                                </button>
                            </x-slot:trailing>
                        </x-synapse-search-box>
                    </div>
                </div>
            </div>
            <div class="syn-panel-body">
                <div class="max-w-full overflow-x-auto">
                    <table
                        class="datatable min-w-full"
                        width="100%"
                        cellspacing="0"
                    >
                        <thead>
                            <tr>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::api_users.name') }}</p>
                                        <x-synapse-sort-icon
                                            field="name"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::api_users.email') }}</p>
                                        <x-synapse-sort-icon
                                            field="email"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th>
                                    <p>{{ __('synauth::api_users.roles') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::api_users.status_column') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::api_users.tokens') }}</p>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::api_users.created_at') }}</p>
                                        <x-synapse-sort-icon
                                            field="created_at"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th>
                                    <p>{{ __('synauth::api_users.actions') }}</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->users as $user)
                                <tr wire:key="api-user-{{ $user->id }}">
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <span class="ph ph-robot text-primary"></span>
                                            <p class="font-medium">{{ $user->name }}</p>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="text-sm">{{ $user->email }}</p>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-1">
                                            @forelse ($user->roles as $role)
                                                <x-synapse-badge
                                                    wire:key="api-user-{{ $user->id }}-role-{{ $role->id }}"
                                                    :color="$role->level === 0
                                                        ? 'warning'
                                                        : ($role->level <= 5
                                                            ? 'success'
                                                            : 'gray')"
                                                    size="sm"
                                                >
                                                    {{ $role->name }}
                                                </x-synapse-badge>
                                            @empty
                                                <span
                                                    class="text-xs text-gray-400">{{ __('synauth::api_users.no_roles') }}</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if (auth()->user()->can('auth.api_users.update'))
                                                <x-synapse-toggler
                                                    title="{{ __('synauth::api_users.status_column') }}"
                                                    wire:key="api-user-toggler-{{ $user->id }}"
                                                    :id="'api-user-status-toggler-' . $user->id"
                                                    :inline="true"
                                                    :checked="$user->isActive()"
                                                    @change="$wire.toggleStatus({{ $user->id }})"
                                                    activeColor="green"
                                                />
                                            @else
                                                <x-synapse-badge :color="$user->isActive() ? 'success' : 'gray'">
                                                    {{ $user->isActive() ? __('synauth::api_users.filters.active') : __('synauth::api_users.filters.inactive') }}
                                                </x-synapse-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <x-synapse-badge
                                            color="brand"
                                            size="sm"
                                        >
                                            {{ $user->api_tokens_count }}
                                        </x-synapse-badge>
                                    </td>
                                    <td>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ $user->created_at->format('Y-m-d H:i') }}
                                        </p>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if (auth()->user()->can('auth.api_users.update'))
                                                <a
                                                    class="btn-icon warning has-tooltip group"
                                                    href="{{ backend_route('auth.api_users.edit', ['userId' => $user->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="ph ph-note-pencil"></span>
                                                    <span class="tooltip">{{ __('synauth::api_users.edit') }}</span>
                                                </a>
                                            @endif

                                            @if (auth()->user()->can('auth.api_users.delete'))
                                                <button
                                                    class="btn-icon danger has-tooltip group"
                                                    type="button"
                                                    x-data="authApiUserDeleteConfirm('{{ $user->delete_token }}', '{{ __('synauth::api_users.delete_title') }}', '{{ __('synauth::api_users.delete_message', ['name' => $user?->name ?? '']) }}', '{{ __('synauth::api_users.confirm_delete') }}', '{{ __('synauth::api_users.cancel') }}')"
                                                    @click="handleClick()"
                                                >
                                                    <span class="ph ph-trash"></span>
                                                    <span class="tooltip">{{ __('synauth::api_users.delete') }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        class="py-8 text-center text-gray-500 dark:text-gray-400"
                                        colspan="7"
                                    >
                                        @if ($search || $filterRole || $filterStatus)
                                            {{ __('synauth::api_users.no_api_users_found') }}
                                        @else
                                            {{ __('synauth::api_users.no_api_users') }}
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="p-3">
                <x-synapse-per-page-selector :paginator="$this->users" />
            </div>
        </div>
    </div>

    <!-- Filters Drawer -->
    @php
        $filterTitle = '<span class="ph ph-funnel mr-2"></span>Filters';
    @endphp
    <x-synapse-drawer :title="$filterTitle">
        <div class="space-y-6">
            <!-- Role Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::api_users.roles') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterRole"
                    :live="true"
                    :options="array_merge(
                        [['value' => '', 'label' => __('synauth::api_users.filters.all')]],
                        $roles->map(fn($v) => ['value' => $v->id, 'label' => $v->name])->values()->all(),
                    )"
                />
            </div>

            <!-- Status Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::api_users.status_column') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterStatus"
                    :live="true"
                    :options="$statusOptions"
                />
            </div>

            <!-- Clear Filters Button -->
            <div class="border-t border-gray-200 pt-4 dark:border-gray-700">
                <button
                    class="btn secondary w-full"
                    type="button"
                    wire:click="clearFilters"
                >
                    <span class="ph ph-x mr-2"></span>
                    Clear Filters
                </button>
            </div>
        </div>
    </x-synapse-drawer>
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
            Alpine.data('authApiUserDeleteConfirm', (token, title, message, confirmText, cancelText) => ({
                handleClick() {
                    this.$wire.confirmDelete(token);
                    this.$dispatch('confirm-dialog', {
                        title,
                        message,
                        confirmText,
                        cancelText,
                        confirmColor: 'danger',
                        icon: 'ph ph-trash',
                        onConfirm: () => {
                            this.$wire.deleteUser();
                        },
                        onCancel: () => {
                            this.$wire.cancelDelete();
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
