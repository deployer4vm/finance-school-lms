<div x-data="{ pageName: @js(__('synauth::users.title')), isHome: false, drawerOpen: false }">
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <!-- OTP Verification (required before permanently deleting a user) -->
    <livewire:synauth-otp-verify-action />

    <!-- Main Content -->
    <div class="space-y-5 sm:space-y-6">
        <x-synapse-panel :title="__('synauth::users.title')">
            <x-slot:toolbar>
                @if (auth()->user()->can('auth.users.create'))
                    <a
                        class="btn primary w-full justify-center sm:w-auto"
                        href="{{ backend_route('auth.users.create') }}"
                        wire:navigate
                    >
                        <span class="ph ph-plus"></span>
                        {{ __('synauth::users.create_user') }}
                    </a>
                @endif
                <button
                    class="btn secondary w-full justify-center sm:w-auto {{ $showTrashed ? 'active' : '' }}"
                    type="button"
                    title="{{ __('synauth::users.show_trashed') }}"
                    wire:click="$toggle('showTrashed')"
                >
                    <span class="ph ph-trash"></span>
                    {{ __('synauth::users.show_trashed') }}
                </button>
                <div class="w-full sm:w-auto">
                    <x-synapse-search-box
                        id="search"
                        name="search"
                        :placeholder="__('synauth::users.search_placeholder')"
                        wire:model.live.debounce="search"
                    >
                        <x-slot:trailing>
                            <button
                                type="button"
                                class="btn"
                                title="{{ __('synauth::users.advanced_filter') }}"
                                @click="drawerOpen = true"
                            >
                                <span class="ph ph-funnel"></span>
                            </button>
                        </x-slot:trailing>
                    </x-synapse-search-box>
                </div>
            </x-slot:toolbar>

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
                                        <p>{{ __('synauth::users.name') }}</p>
                                        <x-synapse-sort-icon
                                            field="name"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.roles') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.status_column') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.email_verified') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.two_factor') }}</p>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::users.created_at') }}</p>
                                        <x-synapse-sort-icon
                                            field="created_at"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.actions') }}</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->users as $user)
                                <tr wire:key="user-{{ $user->id }}">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <img
                                                class="size-8 shrink-0 rounded-full"
                                                src="{{ $user->avatar_url }}"
                                                alt="{{ $user->name }}"
                                            >
                                            <div class="min-w-0">
                                                <p class="flex items-center gap-1 font-medium">
                                                    @if ($user->isDev())
                                                        <span class="ph ph-crown text-warning"></span>
                                                    @endif
                                                    {{ $user->name }}
                                                </p>
                                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $user->email }}</p>
                                                @if ($user->username)
                                                    <p class="text-xs text-gray-500">{{ '@' . $user->username }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-1">
                                            @forelse ($user->roles as $role)
                                                <x-synapse-badge
                                                    wire:key="user-{{ $user->id }}-role-{{ $role->id }}"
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
                                                    class="text-xs text-gray-400">{{ __('synauth::users.no_roles') }}</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($user->isBanned())
                                                <x-synapse-badge color="danger">
                                                    {{ __('synauth::users.filters.banned') }}
                                                </x-synapse-badge>
                                            @elseif (!$showTrashed && $userService->canModifyUser(auth()->user(), $user) && !$user->isDev())
                                                <x-synapse-toggler
                                                    title="{{ __('synauth::users.toggle_status') }}"
                                                    wire:key="user-toggler-{{ $user->id }}-{{ $user->status }}"
                                                    :id="'user-status-toggler-' . $user->id"
                                                    :inline="true"
                                                    :checked="$user->isActive()"
                                                    @change="$wire.toggleStatus({{ $user->id }})"
                                                    activeColor="green"
                                                />
                                            @else
                                                <x-synapse-badge :color="$user->isActive() ? 'success' : 'gray'">
                                                    {{ $user->isActive() ? __('synauth::users.filters.active') : __('synauth::users.filters.inactive') }}
                                                </x-synapse-badge>
                                            @endif
                                            @if ($user->invited_at)
                                                <x-synapse-badge
                                                    color="info"
                                                    size="sm"
                                                    icon="ph ph-envelope-simple"
                                                >
                                                    {{ __('synauth::invitations.badge') }}
                                                </x-synapse-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center justify-center">
                                            @if ($user->email_verified_at)
                                                <span
                                                    class="ph ph-check-circle text-success has-tooltip group"
                                                    title="{{ __('synauth::users.verified_at', ['date' => $user->email_verified_at->format('Y-m-d H:i')]) }}"
                                                >
                                                    <span
                                                        class="tooltip">{{ __('synauth::users.verified_at', ['date' => $user->email_verified_at->format('Y-m-d H:i')]) }}</span>
                                                </span>
                                            @else
                                                <span class="ph ph-x-circle text-gray-400"></span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center justify-center">
                                            @if ($user->two_factor_enabled)
                                                <span class="ph ph-lock text-success"></span>
                                            @else
                                                <span class="ph ph-lock-open text-gray-400"></span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ $user->created_at->format('Y-m-d H:i') }}
                                        </p>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if (!$showTrashed)
                                                @if ($this->canImpersonate($user))
                                                    <button
                                                        class="btn-icon primary has-tooltip group"
                                                        data-user-id="{{ $user->id }}"
                                                        data-title="{{ __('synauth::impersonation.confirm_title') }}"
                                                        data-message="{{ __('synauth::impersonation.confirm_message', ['name' => $user->name]) }}"
                                                        data-confirm-text="{{ __('synauth::impersonation.start') }}"
                                                        data-cancel-text="{{ __('synauth::users.cancel') }}"
                                                        type="button"
                                                        x-data="authUserImpersonateConfirm"
                                                        @click="handleClick()"
                                                    >
                                                        <span class="ph ph-user-switch"></span>
                                                        <span class="tooltip">{{ __('synauth::impersonation.start') }}</span>
                                                    </button>
                                                @endif

                                                @if (auth()->user()->can('auth.users.update'))
                                                    <a
                                                        class="btn-icon warning has-tooltip group"
                                                        href="{{ backend_route('auth.users.edit', ['userId' => $user->id]) }}"
                                                        wire:navigate
                                                    >
                                                        <span class="ph ph-note-pencil"></span>
                                                        <span class="tooltip">{{ __('synauth::users.edit') }}</span>
                                                    </a>
                                                @endif

                                                @if (auth()->user()->can('auth.permissions.read') && $this->canEditUserPermissions($user))
                                                    <a
                                                        class="btn-icon primary has-tooltip group"
                                                        href="{{ backend_route('auth.users.permissions', ['userId' => $user->id]) }}"
                                                        wire:navigate
                                                    >
                                                        <span class="ph ph-key"></span>
                                                        <span
                                                            class="tooltip">{{ __('synauth::user_permissions.buttons.manage_permissions') }}</span>
                                                    </a>
                                                @endif

                                                @if (auth()->user()->can('auth.users.delete') &&
                                                        $userService->canModifyUser(auth()->user(), $user) &&
                                                        !$user->isDev() &&
                                                        auth()->user()->id !== $user->id)
                                                    @if ($user->isBanned())
                                                        <button
                                                            class="btn-icon success has-tooltip group"
                                                            type="button"
                                                            wire:click="unbanUser({{ $user->id }})"
                                                        >
                                                            <span class="ph ph-user-check"></span>
                                                            <span
                                                                class="tooltip">{{ __('synauth::users.unban') }}</span>
                                                        </button>
                                                    @else
                                                        <button
                                                            class="btn-icon warning has-tooltip group"
                                                            type="button"
                                                            @click="$dispatch('open-modal-ban-user')"
                                                            wire:click="confirmBan({{ $user->id }})"
                                                        >
                                                            <span class="ph ph-user-minus"></span>
                                                            <span class="tooltip">{{ __('synauth::users.ban') }}</span>
                                                        </button>
                                                    @endif

                                                    <button
                                                        class="btn-icon danger has-tooltip group"
                                                        type="button"
                                                        x-data="authUserDeleteConfirm('{{ $user->delete_token }}', '{{ __('synauth::users.delete_user_title') }}', '{{ __('synauth::users.delete_user_message', ['name' => $user?->name ?? '']) }}', '{{ __('synauth::users.confirm_delete') }}', '{{ __('synauth::users.cancel') }}')"
                                                        @click="handleClick()"
                                                    >
                                                        <span class="ph ph-trash"></span>
                                                        <span class="tooltip">{{ __('synauth::users.delete') }}</span>
                                                    </button>
                                                @endif
                                            @else
                                                <button
                                                    class="btn-icon success has-tooltip group"
                                                    type="button"
                                                    wire:click="restoreUser({{ $user->id }})"
                                                >
                                                    <span class="ph ph-clock-counter-clockwise"></span>
                                                    <span class="tooltip">{{ __('synauth::users.restore') }}</span>
                                                </button>

                                                @if (auth()->user()->isDev())
                                                    <button
                                                        class="btn-icon danger has-tooltip group"
                                                        type="button"
                                                        wire:click="confirmPermanentDelete('{{ $user->delete_token }}')"
                                                    >
                                                        <span class="ph ph-trash-simple"></span>
                                                        <span
                                                            class="tooltip">{{ __('synauth::users.permanent_delete') }}</span>
                                                    </button>
                                                @endif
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
                                        @if ($search || $filterRole || $filterStatus || $filterEmailVerified || $filterBlocked || $filter2FA)
                                            {{ __('synauth::users.no_users_found') }}
                                        @elseif ($showTrashed)
                                            {{ __('synauth::users.no_trashed_users') }}
                                        @else
                                            {{ __('synauth::users.no_users') }}
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <x-synapse-per-page-selector :paginator="$this->users" />
        </x-synapse-panel>
    </div>

    <!-- Advanced Filters Drawer -->
    @php
        $filterTitle = '<span class="ph ph-funnel mr-2"></span>' . __('synauth::users.advanced_filter');
    @endphp
    <x-synapse-drawer :title="$filterTitle">
        <div class="space-y-6">
            <!-- Role Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_role') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterRole"
                    :live="true"
                    :options="array_merge(
                        [['value' => '', 'label' => __('synauth::users.filters.all')]],
                        $roles->map(fn($v) => ['value' => $v->id, 'label' => $v->name])->values()->all(),
                    )"
                />
            </div>

            <!-- Status Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_status') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterStatus"
                    :live="true"
                    :options="$statusOptions"
                />
            </div>

            <!-- Email Verified Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_email_verified') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterEmailVerified"
                    :live="true"
                    :options="$verifiedOptions"
                />
            </div>

            <!-- Blocked Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_blocked') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterBlocked"
                    :live="true"
                    :options="$blockedOptions"
                />
            </div>

            <!-- 2FA Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_2fa') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filter2FA"
                    :live="true"
                    :options="$twoFAOptions"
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
                    {{ __('synauth::users.clear_filters') }}
                </button>
            </div>
        </div>
    </x-synapse-drawer>

    <!-- Ban User Modal -->
    <x-synapse-modal
        name="ban-user"
        maxWidth="md"
    >
        <div class="p-6">
            <div class="mb-4 flex items-center gap-3">
                <div class="syn-icon-badge syn-icon-badge-warning">
                    <span class="ph ph-user-minus text-warning text-xl"></span>
                </div>
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        {{ __('synauth::users.ban_user_title') }}
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::users.ban_user_subtitle') }}
                    </p>
                </div>
            </div>

            <div class="mb-4">
                <label
                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    for="banReason"
                >
                    {{ __('synauth::users.ban_reason') }}
                </label>
                <textarea
                    class="form-input w-full"
                    id="banReason"
                    name="banReason"
                    rows="3"
                    placeholder="{{ __('synauth::users.ban_reason_placeholder') }}"
                    wire:model="banReason"
                ></textarea>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ __('synauth::users.ban_reason_help') }}
                </p>
            </div>

            <div class="flex gap-3">
                <button
                    class="btn danger flex-1"
                    type="button"
                    wire:click="banUser"
                >
                    <span class="ph ph-user-minus mr-2"></span>
                    {{ __('synauth::users.confirm_ban') }}
                </button>
                <button
                    class="btn secondary flex-1"
                    type="button"
                    wire:click="cancelBan"
                >
                    {{ __('synauth::users.cancel') }}
                </button>
            </div>
        </div>
    </x-synapse-modal>
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
            Alpine.data('authUserImpersonateConfirm', () => ({
                handleClick() {
                    const data = this.$el.dataset;
                    this.$dispatch('confirm-dialog', {
                        title: data.title,
                        message: data.message,
                        confirmText: data.confirmText,
                        cancelText: data.cancelText,
                        confirmColor: 'warning',
                        icon: 'ph ph-user-switch',
                        onConfirm: () => {
                            this.$wire.impersonate(Number(data.userId));
                        }
                    });
                }
            }));

            Alpine.data('authUserDeleteConfirm', (token, title, message, confirmText, cancelText) => ({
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
