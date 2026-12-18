<div x-data="{
    pageName: '{{ __('synauth::login_attempts.title') }}',
    isHome: false,
    filtersExpanded: false,
}">
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Filters Section -->
    <div class="card mb-6">
        <div
            class="card-header cursor-pointer"
            @click="filtersExpanded = !filtersExpanded"
        >
            <div class="flex items-center justify-between w-full">
                <h3 class="card-title">
                    <span class="ph ph-funnel mr-2"></span>
                    {{ __('synauth::login_attempts.filters.title') }}
                </h3>
                <button
                    class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                    type="button"
                >
                    <span
                        class="ph ph-caret-down transition-transform duration-200"
                        :class="{ 'rotate-180': filtersExpanded }"
                    ></span>
                </button>
            </div>
        </div>
        <div
            x-show="filtersExpanded"
            x-collapse
        >
            <div class="card-body">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Search -->
                    <div class="form-box">
                        <label for="search">{{ __('synauth::login_attempts.filters.search') }}</label>
                        <x-synapse-search-box
                            id="search"
                            name="search"
                            :placeholder="__('synauth::login_attempts.filters.search_placeholder')"
                            wire:model.live.debounce.300ms="search"
                        >
                            @if ($search)
                                <x-slot:trailing>
                                    <button
                                        type="button"
                                        class="btn"
                                        wire:click="$set('search', '')"
                                    >
                                        <span class="ph ph-x text-gray-400"></span>
                                    </button>
                                </x-slot:trailing>
                            @endif
                        </x-synapse-search-box>
                    </div>

                    <!-- User Filter (Select2) -->
                    <div class="form-box">
                        <label for="filterUser">{{ __('synauth::login_attempts.filters.user') }}</label>
                        <x-synapse-adv-select
                            wire-model="filterUser"
                            search-method="searchUser"
                            placeholder="{{ __('synauth::login_attempts.filters.search_user') }}"
                        />
                    </div>

                    <!-- Reason Filter -->
                    <div class="form-box">
                        <label>{{ __('synauth::login_attempts.filters.reason') }}</label>
                        <x-synapse-adv-select
                            wire-model="filterReason"
                            :live="true"
                            :options="array_merge(
                                [['value' => '', 'label' => __('synauth::login_attempts.filters.all_reasons')]],
                                $this->reasonOptions,
                            )"
                        />
                    </div>

                    @if ($this->countryOptions !== [])
                        <!-- Country Filter -->
                        <div class="form-box">
                            <label>{{ __('synauth::geoip.country') }}</label>
                            <x-synapse-adv-select
                                wire-model="filterCountry"
                                :live="true"
                                :options="array_merge(
                                    [['value' => '', 'label' => __('synauth::geoip.all_countries')]],
                                    $this->countryOptions,
                                )"
                            />
                        </div>
                    @endif

                    <!-- Date From (Flatpickr) -->
                    <div class="form-box">
                        <label for="dateFrom">{{ __('synauth::login_attempts.filters.date_from') }}</label>
                        <x-synapse-datepicker
                            id="dateFrom"
                            name="dateFrom"
                            wire:model.live="dateFrom"
                            placeholder="{{ __('synauth::login_attempts.filters.select_date') }}"
                        />
                    </div>

                    <!-- Date To (Flatpickr) -->
                    <div class="form-box">
                        <label for="dateTo">{{ __('synauth::login_attempts.filters.date_to') }}</label>
                        <x-synapse-datepicker
                            id="dateTo"
                            name="dateTo"
                            wire:model.live="dateTo"
                            placeholder="{{ __('synauth::login_attempts.filters.select_date') }}"
                        />
                    </div>
                </div>

                <!-- Filter Actions -->
                <div class="flex items-center gap-3 mt-4">
                    <button
                        class="btn"
                        type="button"
                        wire:click="clearFilters"
                    >
                        <span class="ph ph-funnel-x mr-1"></span>
                        {{ __('synauth::login_attempts.filters.clear') }}
                    </button>

                    <div class="text-sm text-gray-600 dark:text-gray-400 ml-auto">
                        {{ __('synauth::login_attempts.showing_results', ['count' => $this->attempts->total()]) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Login Attempts Table -->
    <div class="card">
        <div class="card-body">
            <div class="max-w-full overflow-x-auto">
                <table
                    class="min-w-full datatable"
                    width="100%"
                    cellspacing="0"
                >
                    <thead>
                        <tr>
                            <th
                                class="cursor-pointer"
                                wire:click="sortBy('email')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::login_attempts.table.user') }}
                                    @if ($sortField === 'email')
                                        <span
                                            class="ph ph-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                            <th>
                                <p>{{ __('synauth::login_attempts.table.ip_address') }}</p>
                            </th>
                            <th>
                                <p>{{ __('synauth::login_attempts.table.user_agent') }}</p>
                            </th>
                            <th>
                                <p>{{ __('synauth::login_attempts.table.reason') }}</p>
                            </th>
                            <th
                                class="cursor-pointer"
                                wire:click="sortBy('attempted_at')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::login_attempts.table.attempted_at') }}
                                    @if ($sortField === 'attempted_at')
                                        <span
                                            class="ph ph-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->attempts as $attempt)
                            <tr wire:key="login-attempt-{{ $attempt->id }}">
                                <td>
                                    <div>
                                        <p class="font-medium">{{ $attempt->user->name ?? $attempt->email }}</p>
                                        @if ($attempt->user)
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ $attempt->email }}</p>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <p class="font-mono text-xs text-gray-600 dark:text-gray-400">
                                        {{ $attempt->ip_address ?? '-' }}
                                    </p>
                                    <x-synauth-country :code="$attempt->country_code" />
                                </td>
                                <td>
                                    <p
                                        class="text-xs text-gray-600 dark:text-gray-400"
                                        title="{{ $attempt->user_agent }}"
                                    >
                                        {{ Str::limit($attempt->user_agent ?? '-', 40) }}
                                    </p>
                                </td>
                                <td>
                                    @php
                                        $reason = $this->reasonBadge($attempt->failure_reason);
                                        $reasonBadgeColor = match ($reason['color']) {
                                            'red' => 'danger',
                                            'yellow' => 'warning',
                                            'green' => 'success',
                                            'blue' => 'info',
                                            default => 'gray',
                                        };
                                    @endphp
                                    <x-synapse-badge :color="$reasonBadgeColor">
                                        {{ $reason['label'] }}
                                    </x-synapse-badge>
                                </td>
                                <td>
                                    <p class="text-sm">{{ $attempt->attempted_at->format('Y-m-d') }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $attempt->attempted_at->format('H:i:s') }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td
                                    class="text-center py-8 text-gray-500 dark:text-gray-400"
                                    colspan="5"
                                >
                                    @if ($search || $filterUser || $filterReason || $filterCountry)
                                        <span class="ph ph-funnel-x text-4xl mb-3 block"></span>
                                        {{ __('synauth::login_attempts.no_results') }}
                                    @else
                                        <span class="ph ph-warning text-4xl mb-3 block"></span>
                                        {{ __('synauth::login_attempts.no_attempts') }}
                                    @endif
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

            <!-- Pagination with Per Page Selector -->
            @if ($this->attempts->hasPages() || $this->attempts->total() > 10)
                <x-synapse-per-page-selector :paginator="$this->attempts" />
            @endif
        </div>
    </div>
</div>
