<div x-data="{ pageName: @js(__('synauth::blocked_logins.title')), isHome: false, drawerOpen: false }">
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <!-- Main Content -->
    <div class="space-y-5 sm:space-y-6">
        <div class="syn-panel">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="syn-panel-title-wrap">
                    <h3 class="syn-panel-title">
                        {{ __('synauth::blocked_logins.title') }}
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::blocked_logins.subtitle') }}
                    </p>
                </div>
                <div class="flex flex-col gap-3 px-5 pb-4 sm:my-auto sm:flex-row sm:items-center sm:pb-0">
                    <div class="w-full sm:w-auto">
                        <x-synapse-search-box
                            id="search"
                            name="search"
                            :placeholder="__('synauth::blocked_logins.search_placeholder')"
                            wire:model.live.debounce="search"
                        >
                            <x-slot:trailing>
                                <button
                                    type="button"
                                    class="btn"
                                    title="{{ __('synauth::blocked_logins.advanced_filter') }}"
                                    @click="drawerOpen = true"
                                >
                                    <span class="ph ph-funnel"></span>
                                </button>
                            </x-slot:trailing>
                        </x-synapse-search-box>
                    </div>
                </div>
            </div>

            <!-- Info Banner -->
            <x-synapse-alert
                class="mx-5 mb-4"
                type="info"
                :dismissible="false"
                :title="__('synauth::blocked_logins.info.title')"
                :message="__('synauth::blocked_logins.info.description')"
            />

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
                                        <p>{{ __('synauth::blocked_logins.table.name') }}</p>
                                        <x-synapse-sort-icon
                                            field="name"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.email') }}</p>
                                        <x-synapse-sort-icon
                                            field="email"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th>
                                    <p>{{ __('synauth::blocked_logins.table.status') }}</p>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.failed_attempts') }}</p>
                                        <x-synapse-sort-icon
                                            field="failed_login_attempts"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.blocked_until') }}</p>
                                        <x-synapse-sort-icon
                                            field="blocked_until"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.last_failed_login') }}</p>
                                        <x-synapse-sort-icon
                                            field="last_failed_login_at"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th>
                                    <p>{{ __('synauth::blocked_logins.table.actions') }}</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->users as $user)
                                <tr wire:key="blocked-user-{{ $user->id }}">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <div class="shrink-0">
                                                <img
                                                    class="size-8 rounded-full"
                                                    src="{{ $user->avatar_url }}"
                                                    alt="{{ $user->name }}"
                                                >
                                            </div>
                                            <div>
                                                <p class="font-medium">{{ $user->name }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            <p>{{ $user->email }}</p>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->isBlocked())
                                                <x-synapse-badge
                                                    color="danger"
                                                    icon="ph ph-prohibit"
                                                >
                                                    {{ __('synauth::blocked_logins.status.blocked') }}
                                                </x-synapse-badge>
                                            @elseif ($user->failed_login_attempts > 0)
                                                <x-synapse-badge
                                                    color="warning"
                                                    icon="ph ph-warning"
                                                >
                                                    {{ __('synauth::blocked_logins.status.failed_attempts') }}
                                                </x-synapse-badge>
                                            @else
                                                <x-synapse-badge color="gray">
                                                    {{ __('synauth::blocked_logins.status.normal') }}
                                                </x-synapse-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->failed_login_attempts > 0)
                                                <x-synapse-badge
                                                    color="danger"
                                                    size="sm"
                                                >
                                                    {{ $user->failed_login_attempts }}
                                                </x-synapse-badge>
                                            @else
                                                <p class="text-gray-400 dark:text-gray-600">-</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->blocked_until && $user->blocked_until->isFuture())
                                                <div class="text-sm">
                                                    <p class="font-medium text-red-600 dark:text-red-400">
                                                        {{ $user->blocked_until->format('Y-m-d H:i') }}
                                                    </p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                                        ({{ $user->blocked_until->diffForHumans() }})
                                                    </p>
                                                </div>
                                            @else
                                                <p class="text-gray-400 dark:text-gray-600">-</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->last_failed_login_at)
                                                <div class="text-sm">
                                                    <p>{{ $user->last_failed_login_at->format('Y-m-d H:i') }}</p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                                        {{ $user->last_failed_login_at->diffForHumans() }}
                                                    </p>
                                                </div>
                                            @else
                                                <p class="text-gray-400 dark:text-gray-600">-</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex gap-1 text-center">
                                            @canAccess('auth.blocked_logins.update')
                                            @if ($user->isBlocked())
                                                <button
                                                    class="btn-icon success has-tooltip group"
                                                    type="button"
                                                    wire:click="unblockUser({{ $user->id }})"
                                                    wire:loading.attr="disabled"
                                                >
                                                    <span class="ph ph-lock-open"></span>
                                                    <span
                                                        class="tooltip">{{ __('synauth::blocked_logins.actions.unblock') }}</span>
                                                </button>
                                            @else
                                                <button
                                                    class="btn-icon primary has-tooltip group"
                                                    type="button"
                                                    wire:click="resetFailedAttempts({{ $user->id }})"
                                                    wire:loading.attr="disabled"
                                                >
                                                    <span class="ph ph-arrow-counter-clockwise"></span>
                                                    <span
                                                        class="tooltip">{{ __('synauth::blocked_logins.actions.reset_attempts') }}</span>
                                                </button>
                                            @endif
                                            @endCanAccess
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        class="py-12 text-center"
                                        colspan="7"
                                    >
                                        <div class="text-gray-500 dark:text-gray-400">
                                            <span class="ph ph-check-circle mb-3 block text-4xl text-green-500"></span>
                                            <p class="text-lg font-medium">
                                                {{ __('synauth::blocked_logins.no_blocked_users') }}
                                            </p>
                                            <p class="mt-1 text-sm">
                                                {{ __('synauth::blocked_logins.no_blocked_users_description') }}
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <x-synapse-per-page-selector :paginator="$this->users" />
        </div>

        <!-- Blocked IP Addresses -->
        <div class="syn-panel">
            <div class="syn-panel-title-wrap">
                <div>
                    <h3 class="syn-panel-title">{{ __('synauth::blocked_logins.ips.title') }}</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::blocked_logins.ips.subtitle') }}
                    </p>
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
                                <th>
                                    <p>{{ __('synauth::blocked_logins.ips.ip_address') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::blocked_logins.table.failed_attempts') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::blocked_logins.table.blocked_until') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::blocked_logins.table.last_failed_login') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::blocked_logins.table.actions') }}</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->blockedIps as $blockedIp)
                                <tr wire:key="blocked-ip-{{ $blockedIp->id }}">
                                    <td>
                                        <p class="font-mono">{{ $blockedIp->ip_address }}</p>
                                        <x-synauth-country :code="$blockedIp->country_code" />
                                    </td>
                                    <td>
                                        <x-synapse-badge
                                            color="danger"
                                            size="sm"
                                        >
                                            {{ $blockedIp->failed_attempts }}
                                        </x-synapse-badge>
                                    </td>
                                    <td>
                                        <div class="text-sm">
                                            <p class="font-medium text-red-600 dark:text-red-400">
                                                {{ $blockedIp->blocked_until->format('Y-m-d H:i') }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                ({{ $blockedIp->blocked_until->diffForHumans() }})
                                            </p>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="text-sm">
                                            {{ $blockedIp->last_failed_at?->format('Y-m-d H:i') ?? '-' }}</p>
                                    </td>
                                    <td>
                                        @canAccess('auth.blocked_logins.update')
                                        <button
                                            class="btn-icon success has-tooltip group"
                                            type="button"
                                            wire:click="unblockIp({{ $blockedIp->id }})"
                                            wire:loading.attr="disabled"
                                        >
                                            <span class="ph ph-lock-open"></span>
                                            <span
                                                class="tooltip">{{ __('synauth::blocked_logins.actions.unblock') }}</span>
                                        </button>
                                        @endCanAccess
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        class="py-8 text-center text-gray-500 dark:text-gray-400"
                                        colspan="5"
                                    >
                                        {{ __('synauth::blocked_logins.no_blocked_ips') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($this->showsGeoIpCredit())
                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        {!! __('synauth::geoip.credit', ['link' => '<a class="underline" href="https://www.maxmind.com" target="_blank" rel="noopener">www.maxmind.com</a>']) !!}
                    </p>
                @endif
            </div>
        </div>
    </div>

    <!-- Filter Drawer -->
    @php
        $advanceTitle = '<span class="ph ph-funnel mr-2"></span>' . __('synauth::blocked_logins.advanced_filter');
    @endphp
    <x-synapse-drawer :title="$advanceTitle">
        <div class="space-y-6">
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::blocked_logins.filter_status') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterStatus"
                    :live="true"
                    :options="$statusOptions"
                />
            </div>

            <div class="mt-6">
                <button
                    class="btn w-full"
                    type="button"
                    wire:click="clearFilters"
                >
                    <span class="ph ph-funnel-x"></span>
                    {{ __('synauth::blocked_logins.clear_filters') }}
                </button>
            </div>
        </div>
    </x-synapse-drawer>
</div>
