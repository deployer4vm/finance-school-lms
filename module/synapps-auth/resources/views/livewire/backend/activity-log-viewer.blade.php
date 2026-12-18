<div
    x-data="authActivityLogViewer()"
    @download-csv.window="downloadCsv($event.detail.filename, $event.detail.content)"
>
    <livewire:synauth-otp-verify-action />
    <livewire:synauth-activity-metadata-viewer />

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
                    {{ __('synauth::activity.filters.title') }}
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
                        <label for="search">{{ __('synauth::activity.filters.search') }}</label>
                        <x-synapse-search-box
                            id="search"
                            name="search"
                            :placeholder="__('synauth::activity.filters.search_placeholder')"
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
                        <label for="filterUser">{{ __('synauth::activity.filters.user') }}</label>
                        <x-synapse-adv-select
                            wire-model="filterUser"
                            search-method="searchUser"
                            placeholder="{{ __('synauth::activity.filters.search_user') }}"
                        />
                    </div>

                    <!-- Module Filter -->
                    <div class="form-box">
                        <label>{{ __('synauth::activity.filters.module') }}</label>
                        <x-synapse-adv-select
                            wire-model="filterModule"
                            :live="true"
                            :options="array_merge(
                                [['value' => '', 'label' => __('synauth::activity.filters.all_modules')]],
                                $this->modules->map(fn($m) => ['value' => $m, 'label' => ucfirst($m)])->all(),
                            )"
                        />
                    </div>

                    <!-- Action Filter -->
                    <div class="form-box">
                        <label>{{ __('synauth::activity.filters.action') }}</label>
                        <x-synapse-adv-select
                            wire-model="filterAction"
                            :live="true"
                            :options="array_merge(
                                [['value' => '', 'label' => __('synauth::activity.filters.all_actions')]],
                                $this->actions->map(fn($a) => ['value' => $a, 'label' => ucfirst($a)])->all(),
                            )"
                        />
                    </div>

                    <!-- Source Filter -->
                    <div class="form-box">
                        <label>{{ __('synauth::impersonation.filter.label') }}</label>
                        <x-synapse-adv-select
                            wire-model="filterSource"
                            :live="true"
                            :options="[
                                ['value' => '', 'label' => __('synauth::impersonation.filter.all')],
                                ['value' => 'normal', 'label' => __('synauth::impersonation.filter.normal')],
                                ['value' => 'impersonated', 'label' => __('synauth::impersonation.filter.impersonated')],
                            ]"
                        />
                    </div>

                    <!-- Date From (Flatpickr) -->
                    <div class="form-box">
                        <label for="dateFrom">{{ __('synauth::activity.filters.date_from') }}</label>
                        <x-synapse-datepicker
                            id="dateFrom"
                            name="dateFrom"
                            wire:model.live="dateFrom"
                            placeholder="{{ __('synauth::activity.filters.select_date') }}"
                        />
                    </div>

                    <!-- Date To (Flatpickr) -->
                    <div class="form-box">
                        <label for="dateTo">{{ __('synauth::activity.filters.date_to') }}</label>
                        <x-synapse-datepicker
                            id="dateTo"
                            name="dateTo"
                            wire:model.live="dateTo"
                            placeholder="{{ __('synauth::activity.filters.select_date') }}"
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
                        {{ __('synauth::activity.filters.clear') }}
                    </button>

                    <button
                        class="btn success"
                        type="button"
                        wire:click="exportCsv"
                        wire:loading.attr="disabled"
                    >
                        <span
                            wire:loading.remove
                            wire:target="exportCsv"
                        >
                            <span class="ph ph-file-csv mr-1"></span>
                            {{ __('synauth::activity.actions.export_csv') }}
                        </span>
                        <span
                            wire:loading
                            wire:target="exportCsv"
                        >
                            <span class="ph ph-spinner-gap syn-spin mr-1"></span>
                            {{ __('synauth::activity.actions.exporting') }}
                        </span>
                    </button>

                    <div class="text-sm text-gray-600 dark:text-gray-400 ml-auto">
                        {{ __('synauth::activity.showing_results', ['count' => $this->activities->total()]) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Log Table -->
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
                                wire:click="sortBy('user_id')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::activity.table.user') }}
                                    @if ($sortField === 'user_id')
                                        <span
                                            class="ph ph-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                            <th
                                class="cursor-pointer"
                                wire:click="sortBy('action')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::activity.table.action') }}
                                    @if ($sortField === 'action')
                                        <span
                                            class="ph ph-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                            <th
                                class="cursor-pointer"
                                wire:click="sortBy('module')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::activity.table.module') }}
                                    @if ($sortField === 'module')
                                        <span
                                            class="ph ph-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                            <th>
                                <p>{{ __('synauth::activity.table.description') }}</p>
                            </th>
                            <th>
                                <p>{{ __('synauth::activity.table.details') }}</p>
                            </th>
                            <th>
                                <p>{{ __('synauth::activity.table.ip_address') }}</p>
                            </th>
                            <th
                                class="cursor-pointer"
                                wire:click="sortBy('created_at')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::activity.table.date') }}
                                    @if ($sortField === 'created_at')
                                        <span
                                            class="ph ph-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->activities as $activity)
                            <tr wire:key="activity-{{ $activity->id }}">
                                <td>
                                    @if ($activity->user)
                                        <div>
                                            <p class="font-medium">{{ $activity->user->name }}</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ $activity->user->email }}</p>
                                            @if ($activity->impersonator)
                                                <x-synapse-badge
                                                    class="mt-1"
                                                    color="warning"
                                                    size="sm"
                                                    icon="ph ph-user-switch"
                                                >
                                                    {{ __('synauth::impersonation.via', ['name' => $activity->impersonator->name]) }}
                                                </x-synapse-badge>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-gray-500 dark:text-gray-400 italic">
                                            {{ __('synauth::activity.system') }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $activityBadgeColor = match (true) {
                                            $activity->action === 'created' => 'success',
                                            $activity->action === 'updated' => 'brand',
                                            $activity->action === 'deleted' => 'danger',
                                            in_array($activity->action, ['login', 'logout']) => 'info',
                                            default => 'gray',
                                        };
                                    @endphp
                                    <x-synapse-badge :color="$activityBadgeColor">
                                        {{ \VmEngine\SynAuth\Models\UserActivity::label('actions', $activity->action) }}
                                    </x-synapse-badge>
                                </td>
                                <td>
                                    <p class="font-mono text-sm">
                                        {{ $activity->module ? __('synauth::activity.labels.modules.' . $activity->module, [], $activity->module) : '-' }}
                                    </p>
                                    @if ($activity->feature)
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ \VmEngine\SynAuth\Models\UserActivity::label('features', $activity->feature) }}
                                        </p>
                                    @endif
                                </td>
                                <td>
                                    <p class="text-sm">{{ Str::limit($activity->description ?? '-', 80) }}</p>
                                </td>
                                <td>
                                    @if ($activity->metadata !== null)
                                        <button
                                            type="button"
                                            class="btn xs"
                                            wire:click="$dispatch('view-activity-metadata', { activityId: {{ $activity->id }} })"
                                        >
                                            {{ __('synauth::activity.metadata.view') }}
                                        </button>
                                    @else
                                        <span class="text-gray-400">&mdash;</span>
                                    @endif
                                </td>
                                <td>
                                    <p class="font-mono text-xs text-gray-600 dark:text-gray-400">
                                        {{ $activity->ip_address ?? '-' }}
                                    </p>
                                    <x-synauth-country :code="$activity->country_code" />
                                </td>
                                <td>
                                    <p class="text-sm">{{ $activity->created_at->format('Y-m-d') }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $activity->created_at->format('H:i:s') }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td
                                    class="text-center py-8 text-gray-500 dark:text-gray-400"
                                    colspan="7"
                                >
                                    @if ($search || $filterUser || $filterModule || $filterAction)
                                        <span class="ph ph-funnel-x text-4xl mb-3 block"></span>
                                        {{ __('synauth::activity.no_results') }}
                                    @else
                                        <span class="ph ph-clock-counter-clockwise text-4xl mb-3 block"></span>
                                        {{ __('synauth::activity.no_activities') }}
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination with Per Page Selector -->
            @if ($this->activities->hasPages() || $this->activities->total() > 10)
                <x-synapse-per-page-selector :paginator="$this->activities" />
            @endif
        </div>
    </div>
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
            Alpine.data('authActivityLogViewer', () => ({
                pageName: '{{ __('synauth::activity.title') }}',
                isHome: false,
                filtersExpanded: false,
                downloadCsv(filename, content) {
                    const link = document.createElement('a');
                    link.href = 'data:text/csv;base64,' + content;
                    link.download = filename;
                    link.click();
                }
            }));
        };
        document.addEventListener('alpine:init', register);
        if (window.Alpine) {
            register();
        }
    })();
</script>
