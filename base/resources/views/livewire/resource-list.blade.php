<div>
    <x-synapse-confirm-dialog />

    <div class="space-y-5 sm:space-y-6">
        <x-synapse-panel :title="$resource->pluralLabel()">
            <x-slot:toolbar>
                @if ($canCreate && $routeBase !== '')
                    <a
                        class="btn primary"
                        :href="$withBack('{{ route($routeBase . '.create') }}')"
                        wire:navigate
                    >
                        <span class="ph ph-plus"></span>
                        {{ __('Create') }}
                    </a>
                @endif
                @if ($canDelete && $selected !== [])
                    <x-synapse-confirm-button
                        method="deleteSelected"
                        :label="__('Delete selected')"
                        :title="__('Delete selected')"
                        :message="__('Delete the selected records?')"
                        :confirm-text="__('Yes, delete')"
                        :component="$this->getId()"
                        labelled
                    />
                @endif
                <x-synapse-search-box
                    :placeholder="__('Search')"
                    wire:model.live.debounce="q"
                />
            </x-slot:toolbar>

            @if ($resource->filters() !== [])
                <div class="syn-panel-body px-5 py-4 sm:px-6">
                    <div class="flex flex-wrap items-end gap-3">
                        @foreach ($resource->filters() as $filter)
                            <div class="min-w-48">
                                <label class="mb-2 block text-sm font-medium">{{ $filter->label }}</label>
                                <x-synapse-adv-select
                                    :wire-model="'filters.' . $filter->name"
                                    :live="true"
                                    :placeholder="$filter->label"
                                    :options="$this->filterOptions($filter)"
                                />
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($rows->isEmpty())
                <x-synapse-empty-state
                    :icon="$hasFilters ? 'ph ph-magnifying-glass' : 'ph ph-tray'"
                    :title="__('No records found')"
                >
                    @if ($hasFilters)
                        <button
                            class="btn secondary"
                            type="button"
                            wire:click="clearFilters"
                        >{{ __('Clear filters') }}</button>
                    @endif
                </x-synapse-empty-state>
            @else
                <div class="syn-panel-body">
                    <div class="max-w-full overflow-x-auto">
                        <table class="datatable min-w-full">
                            <thead>
                                <tr>
                                    @if ($canDelete)
                                        <th class="w-10"><span class="sr-only">{{ __('Select row') }}</span></th>
                                    @endif
                                    @foreach ($columns as $field)
                                        @if ($field->sortable && !$field->isRelation())
                                            <th class="sortable">
                                                <div>
                                                    <p>{{ $field->label }}</p>
                                                    <x-synapse-sort-icon
                                                        :field="$field->name"
                                                        :sort-field="$sortField"
                                                        :sort-direction="$sortDirection"
                                                    />
                                                </div>
                                            </th>
                                        @else
                                            <th>
                                                <p>{{ $field->label }}</p>
                                            </th>
                                        @endif
                                    @endforeach
                                    <th class="datatable-col-actions">
                                        <p>{{ __('Actions') }}</p>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr wire:key="resource-row-{{ $row->getKey() }}">
                                        @if ($canDelete)
                                            <td>
                                                <input
                                                    type="checkbox"
                                                    wire:model.live="selected"
                                                    value="{{ $row->delete_token }}"
                                                    aria-label="{{ __('Select row') }}"
                                                >
                                            </td>
                                        @endif
                                        @foreach ($columns as $field)
                                            <td>
                                                @if ($field->cellView)
                                                    @include($field->cellView, [
                                                        'model' => $row,
                                                        'field' => $field,
                                                    ])
                                                @else
                                                    <p>{{ $this->cell($field, $row) }}</p>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td>
                                            <div class="text-center">
                                                @foreach ($resource->rowActions($row) as $action)
                                                    <a
                                                        class="btn-icon has-tooltip group"
                                                        href="{{ $action['url'] }}"
                                                    >
                                                        <span class="ph ph-arrow-square-out"></span>
                                                        <span class="tooltip">{{ $action['label'] }}</span>
                                                    </a>
                                                @endforeach
                                                @if ($canUpdate && $routeBase !== '')
                                                    <a
                                                        class="btn-icon warning has-tooltip group"
                                                        :href="$withBack('{{ route($routeBase . '.edit', $row->getKey()) }}')"
                                                        wire:navigate
                                                    >
                                                        <span class="ph ph-pencil-simple"></span>
                                                        <span class="tooltip">{{ __('Edit') }}</span>
                                                    </a>
                                                @endif
                                                @if ($canDelete && $resource->canDelete($row))
                                                    <x-synapse-confirm-button
                                                        method="delete"
                                                        :token="$row->delete_token"
                                                        :label="__('Delete')"
                                                        :title="__('Delete record')"
                                                        :message="__('This cannot be undone.')"
                                                        :confirm-text="__('Yes, delete')"
                                                        :component="$this->getId()"
                                                    />
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <x-synapse-per-page-selector :paginator="$rows" />
        </x-synapse-panel>
    </div>
</div>
