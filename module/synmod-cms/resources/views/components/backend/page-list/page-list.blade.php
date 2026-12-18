<div class="fs-cms-pages" x-data="{ drawerOpen: false }">
    <x-synapse-confirm-dialog />

    <header class="fs-cms-pages-heading">
        <div>
            <h1>{{ $this->title() }}</h1>
            <p>Kelola halaman informasi yang tampil di situs.</p>
        </div>
        @canAccess('cms.page.create')
            <a class="btn primary" href="{{ backend_route('cms.page.form') }}" wire:navigate>
                <span class="ph ph-plus" aria-hidden="true"></span> Add page
            </a>
        @endcanAccess
    </header>

    <section aria-label="Page library">
        <x-synapse-panel>
            <x-slot:toolbar>
                <x-synapse-search-box
                    placeholder="Search pages"
                    aria-label="Search pages"
                    wire:model.live.debounce="q"
                />
                <button type="button" class="btn secondary" @click="drawerOpen = true" :aria-expanded="drawerOpen">
                    <span class="ph ph-funnel" aria-hidden="true"></span> Filter
                </button>
                @if ($filterStatus !== '')
                    <x-synapse-badge color="gray">{{ ucfirst($filterStatus) }}</x-synapse-badge>
                @endif
                @if ($q !== '' || $filterStatus !== '')
                    <button type="button" class="btn secondary" wire:click="clearFilters">Clear filters</button>
                @endif
            </x-slot:toolbar>

            <div class="syn-panel-body">
                @if ($this->pageList->isEmpty())
                    <div class="fs-cms-empty" role="status">
                        @if ($this->isFiltered)
                            <strong>No matching pages</strong>
                            <p>Coba kata kunci atau status yang berbeda.</p>
                        @else
                            <strong>No pages yet</strong>
                            @canAccess('cms.page.create')
                                <p>Pilih Add page untuk membuat halaman pertama.</p>
                            @endcanAccess
                        @endif
                    </div>
                @else
                <div class="max-w-full overflow-x-auto">
                    <table class="datatable datatable-sm min-w-full">
                        <thead>
                            <tr>
                                <th scope="col"><p>Title</p></th>
                                <th scope="col"><p>Slug</p></th>
                                <th scope="col"><p>Status</p></th>
                                <th scope="col" class="datatable-col-actions"><p>Actions</p></th>
                            </tr>
                        </thead>
                        @php
                            $statusColor = fn($s) => match ($s) {
                                'published' => 'success',
                                'scheduled' => 'warning',
                                default => 'gray',
                            };
                        @endphp
                        <tbody
                            wire:key="page-rows-{{ $this->isFiltered ? 'filtered' : 'tree' }}"
                            @unless ($this->isFiltered) x-data="cmsSortablePageTree()" @endunless
                        >
                            @if ($this->isFiltered)
                                @foreach ($this->pageList as $page)
                                    <tr wire:key="page-result-{{ $page->id }}">
                                        <td>{{ $page->title }}<x-cms::locale-badges :model="$page" /></td>
                                        <td><code class="text-xs">{{ $page->full_slug }}</code></td>
                                        <td>
                                            <x-synapse-badge :color="$statusColor($page->status)">
                                                {{ ucfirst($page->status) }}
                                            </x-synapse-badge>
                                        </td>
                                        <td>
                                            <div class="fs-cms-row-actions">
                                                @if ($this->canManage($page, 'cms.page.create') && $page->acceptsChildrenFromCurrentUser())
                                                @if ($page->getDepth() < 2)
                                                    <a
                                                        class="btn-icon success has-tooltip group"
                                                        href="{{ backend_route('cms.page.form', ['parentId' => $page->id]) }}"
                                                        wire:navigate
                                                    >
                                                        <span class="ph ph-plus"></span>
                                                        <span
                                                            class="tooltip">{{ __('cms::labels.add_child_page') }}</span>
                                                    </a>
                                                @endif
                                                @endif
                                                @if ($this->canManage($page, 'cms.page.update'))
                                                <a
                                                    class="btn-icon warning has-tooltip group"
                                                    href="{{ backend_route('cms.page.form', ['id' => $page->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="ph ph-pencil-simple"></span>
                                                    <span class="tooltip">{{ __('cms::labels.edit') }}</span>
                                                </a>
                                                @endif
                                                @if ($this->canManage($page, 'cms.page.delete'))
                                                <button
                                                    class="btn-icon danger has-tooltip group"
                                                    data-token="{{ $page->delete_token }}"
                                                    type="button"
                                                    @click="$dispatch('confirm-dialog', {
                                                    title: '{{ __('cms::labels.delete_page_title') }}',
                                                    message: '{{ __('cms::labels.delete_page_message', ['title' => addslashes($page->title)]) }}',
                                                    confirmText: '{{ __('cms::labels.yes_delete') }}',
                                                    confirmColor: 'danger',
                                                    icon: 'ph ph-trash',
                                                    wireMethod: 'delete',
                                                    wireParams: [$el.dataset.token],
                                                    wireComponent: '{{ $this->getId() }}'
                                                })"
                                                >
                                                    <span class="ph ph-trash"></span>
                                                    <span class="tooltip">{{ __('cms::labels.delete') }}</span>
                                                </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                {{-- Tree view --}}
                                @foreach ($this->pageList as $root)
                                    {{-- Root (grandparent) row --}}
                                    <tr
                                        data-page-id="{{ $root->id }}"
                                        data-sort-group="root"
                                        wire:key="page-row-{{ $root->id }}"
                                    >
                                        <td class="font-medium">
                                            <span class="flex items-center gap-1.5">
                                                @if ($this->sortableGroups['root'] ?? false)
                                                    <span class="drag-handle cursor-grab text-gray-400" data-root-handle><span class="ph ph-dots-six-vertical"></span></span>
                                                @endif
                                                {{ $root->title }}<x-cms::locale-badges :model="$root" />
                                            </span>
                                        </td>
                                        <td><code class="text-xs">{{ $root->full_slug }}</code></td>
                                        <td>
                                            <x-synapse-badge :color="$statusColor($root->status)">
                                                {{ ucfirst($root->status) }}
                                            </x-synapse-badge>
                                        </td>
                                        <td>
                                            <div class="fs-cms-row-actions">
                                                @if ($this->canManage($root, 'cms.page.create') && $root->acceptsChildrenFromCurrentUser())
                                                <a
                                                    class="btn-icon success has-tooltip group"
                                                    href="{{ backend_route('cms.page.form', ['parentId' => $root->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="ph ph-plus"></span>
                                                    <span class="tooltip">{{ __('cms::labels.add_child_page') }}</span>
                                                </a>
                                                @endif
                                                @if ($this->canManage($root, 'cms.page.update'))
                                                <a
                                                    class="btn-icon warning has-tooltip group"
                                                    href="{{ backend_route('cms.page.form', ['id' => $root->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="ph ph-pencil-simple"></span>
                                                    <span class="tooltip">{{ __('cms::labels.edit') }}</span>
                                                </a>
                                                @endif
                                                @if ($this->canManage($root, 'cms.page.delete'))
                                                <button
                                                    class="btn-icon danger has-tooltip group"
                                                    data-token="{{ $root->delete_token }}"
                                                    type="button"
                                                    @click="$dispatch('confirm-dialog', {
                                                    title: '{{ __('cms::labels.delete_page_title') }}',
                                                    message: '{{ __('cms::labels.delete_page_message', ['title' => addslashes($root->title)]) }}',
                                                    confirmText: '{{ __('cms::labels.yes_delete') }}',
                                                    confirmColor: 'danger',
                                                    icon: 'ph ph-trash',
                                                    wireMethod: 'delete',
                                                    wireParams: [$el.dataset.token],
                                                    wireComponent: '{{ $this->getId() }}'
                                                })"
                                                >
                                                    <span class="ph ph-trash"></span>
                                                    <span class="tooltip">{{ __('cms::labels.delete') }}</span>
                                                </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @foreach ($root->children as $child)
                                        {{-- Child (parent) row — indented --}}
                                        <tr
                                            class="bg-gray-50/50 dark:bg-white/[0.02]"
                                            data-page-id="{{ $child->id }}"
                                            data-sort-group="{{ $root->id }}"
                                            wire:key="page-row-{{ $child->id }}"
                                        >
                                            <td>
                                                <span
                                                    class="flex items-center gap-1.5 pl-5 text-gray-500 dark:text-gray-400"
                                                >
                                                    @if ($this->sortableGroups[$root->id] ?? false)
                                                        <span class="drag-handle cursor-grab text-gray-400"><span class="ph ph-dots-six-vertical"></span></span>
                                                    @endif
                                                    <span
                                                        class="ph ph-arrow-elbow-right-down rotate-180 opacity-40"></span>
                                                    {{ $child->title }}<x-cms::locale-badges :model="$child" />
                                                </span>
                                            </td>
                                            <td><code class="text-xs">{{ $child->full_slug }}</code></td>
                                            <td>
                                                <x-synapse-badge :color="$statusColor($child->status)">
                                                    {{ ucfirst($child->status) }}
                                                </x-synapse-badge>
                                            </td>
                                            <td>
                                                <div class="fs-cms-row-actions">
                                                    @if ($this->canManage($child, 'cms.page.create') && $child->acceptsChildrenFromCurrentUser())
                                                    <a
                                                        class="btn-icon success has-tooltip group"
                                                        href="{{ backend_route('cms.page.form', ['parentId' => $child->id]) }}"
                                                        wire:navigate
                                                    >
                                                        <span class="ph ph-plus"></span>
                                                        <span
                                                            class="tooltip">{{ __('cms::labels.add_child_page') }}</span>
                                                    </a>
                                                    @endif
                                                    @if ($this->canManage($child, 'cms.page.update'))
                                                    <a
                                                        class="btn-icon warning has-tooltip group"
                                                        href="{{ backend_route('cms.page.form', ['id' => $child->id]) }}"
                                                        wire:navigate
                                                    >
                                                        <span class="ph ph-pencil-simple"></span>
                                                        <span class="tooltip">{{ __('cms::labels.edit') }}</span>
                                                    </a>
                                                    @endif
                                                    @if ($this->canManage($child, 'cms.page.delete'))
                                                    <button
                                                        class="btn-icon danger has-tooltip group"
                                                        data-token="{{ $child->delete_token }}"
                                                        type="button"
                                                        @click="$dispatch('confirm-dialog', {
                                                    title: '{{ __('cms::labels.delete_page_title') }}',
                                                    message: '{{ __('cms::labels.delete_page_message', ['title' => addslashes($child->title)]) }}',
                                                    confirmText: '{{ __('cms::labels.yes_delete') }}',
                                                    confirmColor: 'danger',
                                                    icon: 'ph ph-trash',
                                                    wireMethod: 'delete',
                                                    wireParams: [$el.dataset.token],
                                                    wireComponent: '{{ $this->getId() }}'
                                                })"
                                                    >
                                                        <span class="ph ph-trash"></span>
                                                        <span class="tooltip">{{ __('cms::labels.delete') }}</span>
                                                    </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                        @foreach ($child->children as $grandchild)
                                            {{-- Grandchild row — further indented, no "+" button --}}
                                            <tr
                                                class="bg-gray-50/80 dark:bg-white/[0.04]"
                                                data-page-id="{{ $grandchild->id }}"
                                                data-sort-group="{{ $child->id }}"
                                                wire:key="page-row-{{ $grandchild->id }}"
                                            >
                                                <td>
                                                    <span
                                                        class="flex items-center gap-1.5 pl-10 text-gray-400 dark:text-gray-500"
                                                    >
                                                        @if ($this->sortableGroups[$child->id] ?? false)
                                                            <span class="drag-handle cursor-grab text-gray-400"><span class="ph ph-dots-six-vertical"></span></span>
                                                        @endif
                                                        <span
                                                            class="ph ph-arrow-elbow-right-down rotate-180 opacity-40"></span>
                                                        {{ $grandchild->title }}<x-cms::locale-badges :model="$grandchild" />
                                                    </span>
                                                </td>
                                                <td><code class="text-xs">{{ $grandchild->full_slug }}</code></td>
                                                <td>
                                                    <x-synapse-badge :color="$statusColor($grandchild->status)">
                                                        {{ ucfirst($grandchild->status) }}
                                                    </x-synapse-badge>
                                                </td>
                                                <td>
                                                    <div class="fs-cms-row-actions">
                                                        @if ($this->canManage($grandchild, 'cms.page.update'))
                                                        <a
                                                            class="btn-icon warning has-tooltip group"
                                                            href="{{ backend_route('cms.page.form', ['id' => $grandchild->id]) }}"
                                                            wire:navigate
                                                        >
                                                            <span class="ph ph-pencil-simple"></span>
                                                            <span class="tooltip">{{ __('cms::labels.edit') }}</span>
                                                        </a>
                                                        @endif
                                                        @if ($this->canManage($grandchild, 'cms.page.delete'))
                                                        <button
                                                            class="btn-icon danger has-tooltip group"
                                                            data-token="{{ $grandchild->delete_token }}"
                                                            type="button"
                                                            @click="$dispatch('confirm-dialog', {
                                                    title: '{{ __('cms::labels.delete_page_title') }}',
                                                    message: '{{ __('cms::labels.delete_page_message', ['title' => addslashes($grandchild->title)]) }}',
                                                    confirmText: '{{ __('cms::labels.yes_delete') }}',
                                                    confirmColor: 'danger',
                                                    icon: 'ph ph-trash',
                                                    wireMethod: 'delete',
                                                    wireParams: [$el.dataset.token],
                                                    wireComponent: '{{ $this->getId() }}'
                                                })"
                                                        >
                                                            <span class="ph ph-trash"></span>
                                                            <span class="tooltip">{{ __('cms::labels.delete') }}</span>
                                                        </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </x-synapse-panel>
    </section>

    <x-synapse-drawer title="Filter pages">
        <div class="form-box">
            <label for="page-status-filter">Status</label>
            <select id="page-status-filter" class="form-input" wire:model.live="filterStatus">
                @foreach ($this->statusOptions as $option)
                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                @endforeach
            </select>
        </div>
    </x-synapse-drawer>
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
            // One Sortable for the whole tree; rows only move within their sibling group
            // (data-sort-group = parent id or "root"), so a page never changes parent.
            Alpine.data('cmsSortablePageTree', () => ({
                init() {
                    new Sortable(this.$el, {
                        animation: 150,
                        handle: '.drag-handle',
                        draggable: 'tr[data-sort-group]',
                        onMove: (evt) => evt.related.dataset.sortGroup === evt.dragged.dataset.sortGroup,
                        onEnd: (evt) => {
                            if (evt.oldIndex === evt.newIndex) {
                                return;
                            }
                            const group = evt.item.dataset.sortGroup;
                            const ids = Array.from(this.$el.querySelectorAll(`tr[data-sort-group="${group}"]`))
                                .map(el => parseInt(el.dataset.pageId));
                            this.$wire.updateOrder(group === 'root' ? null : parseInt(group), ids);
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
