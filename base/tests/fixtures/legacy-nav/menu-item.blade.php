@props(['item', 'itemKey'])

@canAccess($item['acl'] ?? null)
<li class="{{ $item['class'] ?? '' }}">
    <a
        class="menu-item {{ synav()->is($itemKey) ? 'menu-item-active' : 'menu-item-inactive' }} group"
        title="{{ synav()->translate($item['name']) }}"
        @isset($item['sub'])
            @click.prevent="selected = selected === '{{ $itemKey }}' ? '' : '{{ $itemKey }}'"
        @else
            href="{{ backend_route($item['route']) }}"
        @endisset
        @if (!empty($item['external']))
            target="_blank" rel="noopener"
        @else
            wire:navigate
        @endif
    >
        @if (!empty($item['icon']))
            <span
                class="{{ $item['icon'] . ' ' . (synav()->is($itemKey) ? 'menu-item-icon-active' : 'menu-item-icon-inactive') }}"
            ></span>
        @endif

        <span
            class="menu-item-text"
            :class="sidebarToggle ? 'lg:hidden' : ''"
        >
            {{ synav()->translate($item['name']) }}
        </span>

        <x-synapse-nav-badge :item="$item" />
        @if (!empty($item['external']))
            <span class="ph ph-arrow-square-out" aria-hidden="true" :class="sidebarToggle ? 'lg:hidden' : ''"></span>
            <span class="sr-only">{{ __('(opens in a new tab)') }}</span>
        @endif

        @isset($item['sub'])
            <x-synapps::layouts.nav.arrow :itemKey="$itemKey" />
        @endisset
    </a>

    @isset($item['sub'])
        <x-synapps::layouts.nav.submenu
            :items="$item['sub']"
            :parentKey="$itemKey"
        />
    @endisset
</li>
@endcanAccess
