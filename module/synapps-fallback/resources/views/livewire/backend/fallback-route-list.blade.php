<div x-data="{ pageName: 'Fallback Routes', isHome: false, drawerOpen: false }">
    <x-synapse-breadcrumbs :breadcrumbs="$breadcrumbs ?? null" />

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <div class="space-y-5 sm:space-y-6">

        <x-synapse-panel :title="__('fallback::labels.fallback_routes')">
            <x-slot:toolbar>
                @canAccess('fallback.routes.create')
                <a
                    class="btn primary"
                    href="{{ backend_route('fallback.form') }}"
                    wire:navigate
                >
                    <span class="ph ph-plus"></span>
                    {{ __('fallback::labels.add_route') }}
                </a>
                @endcanAccess
                <x-synapse-search-box
                    id="q"
                    name="q"
                    :placeholder="__('fallback::labels.search_placeholder')"
                    wire:model.live.debounce="q"
                >
                    <x-slot:trailing>
                        <button
                            type="button"
                            class="btn"
                            title="{{ __('fallback::labels.advanced_filter') }}"
                            @click="drawerOpen = true"
                        >
                            <span class="ph ph-funnel"></span>
                        </button>
                    </x-slot:trailing>
                </x-synapse-search-box>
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
                                <th>
                                    <p>{{ __('fallback::labels.no') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('fallback::labels.slug') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('fallback::labels.handler') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('fallback::labels.handler_type') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('fallback::labels.module') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('fallback::labels.status') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('fallback::labels.actions') }}</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $i = 1; @endphp
                            @foreach ($this->routeList as $route)
                                <tr wire:key="route-{{ $route->id }}">
                                    <td>
                                        <p>{{ ($this->routeList->currentPage() - 1) * $perPage + $i }}</p>
                                    </td>
                                    <td>
                                        <p class="font-mono text-sm">{{ $route->slug }}</p>
                                    </td>
                                    <td>
                                        <p
                                            class="max-w-xs truncate font-mono text-sm"
                                            title="{{ $route->handler }}"
                                        >
                                            {{ $route->handler }}
                                        </p>
                                    </td>
                                    <td>
                                        <x-synapse-badge color="gray">
                                            {{ $route->handler_type }}
                                        </x-synapse-badge>
                                    </td>
                                    <td>
                                        <p>{{ $route->module }}</p>
                                    </td>
                                    <td>
                                        @canAccess('fallback.routes.update')
                                        <button
                                            class="inline-flex cursor-pointer items-center rounded-full px-2.5 py-0.5 text-xs font-medium transition-colors {{ $route->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200 dark:bg-green-900/30 dark:text-green-300' : 'bg-red-100 text-red-700 hover:bg-red-200 dark:bg-red-900/30 dark:text-red-300' }}"
                                            type="button"
                                            wire:click="toggleActive({{ $route->id }})"
                                            title="{{ __('fallback::labels.toggle_status') }}"
                                        >
                                            <span
                                                class="ph {{ $route->is_active ? 'ph-check' : 'ph-x' }} mr-1"
                                            ></span>
                                            {{ $route->is_active ? __('fallback::labels.active') : __('fallback::labels.inactive') }}
                                        </button>
                                    @else
                                        <x-synapse-badge :color="$route->is_active ? 'success' : 'danger'">
                                            {{ $route->is_active ? __('fallback::labels.active') : __('fallback::labels.inactive') }}
                                        </x-synapse-badge>
                                        @endcanAccess
                                    </td>
                                    <td>
                                        <div class="text-center">
                                            @canAccess('fallback.routes.update')
                                            <a
                                                class="btn-icon warning has-tooltip group"
                                                href="{{ backend_route('fallback.form', ['id' => $route->id]) }}"
                                                wire:navigate
                                            >
                                                <span class="ph ph-pencil-simple"></span>
                                                <span class="tooltip">{{ __('fallback::labels.edit') }}</span>
                                            </a>
                                            @endcanAccess
                                            @canAccess('fallback.routes.delete')
                                            <button
                                                class="btn-icon danger has-tooltip group"
                                                type="button"
                                                wire:click="$dispatch('confirm-dialog', {
                                                    title: '{{ __('fallback::labels.delete_route_title') }}',
                                                    message: '{{ __('fallback::labels.delete_route_message', ['slug' => addslashes($route->slug)]) }}',
                                                    confirmText: '{{ __('fallback::labels.yes_delete') }}',
                                                    cancelText: '{{ __('fallback::labels.cancel') }}',
                                                    confirmColor: 'danger',
                                                    icon: 'ph ph-trash',
                                                    wireMethod: 'delete',
                                                    wireParams: ['{{ $route->delete_token }}'],
                                                    wireComponent: '{{ $this->getId() }}'
                                                })"
                                            >
                                                <span class="ph ph-trash"></span>
                                                <span class="tooltip">{{ __('fallback::labels.delete') }}</span>
                                            </button>
                                            @endcanAccess
                                        </div>
                                    </td>
                                </tr>
                                @php $i++; @endphp
                            @endforeach
                            @if ($this->routeList->isEmpty())
                                <tr>
                                    <td
                                        colspan="7"
                                        class="py-8 text-center text-gray-400 dark:text-gray-600"
                                    >
                                        {{ __('fallback::labels.no_routes') }}
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <x-synapse-per-page-selector :paginator="$this->routeList" />
        </x-synapse-panel>
    </div>

    @php
        $advanceTitle = '<span class="ph ph-funnel mr-2"></span>' . __('fallback::labels.advanced_filter');
    @endphp
    <x-synapse-drawer :title="$advanceTitle">
        <div class="space-y-6">
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('fallback::labels.module') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterModule"
                    :live="true"
                    :options="array_merge(
                        [['value' => '', 'label' => '-- ' . __('fallback::labels.all') . ' --']],
                        $this->modules,
                    )"
                />
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('fallback::labels.status') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterActive"
                    :live="true"
                    :options="[
                        ['value' => '', 'label' => '-- ' . __('fallback::labels.all') . ' --'],
                        ['value' => '1', 'label' => __('fallback::labels.active')],
                        ['value' => '0', 'label' => __('fallback::labels.inactive')],
                    ]"
                />
            </div>
        </div>
    </x-synapse-drawer>
</div>
