@props(['item', 'itemKey'])

@if (! function_exists('can_access') || can_access($item['acl'] ?? null))
<li class="{{ $item['class'] ?? '' }}">
    <a
        class="menu-dropdown-item group"
        title="{{ synav()->translate($item['name']) }}"
        @isset($item['sub'])
            @click.prevent="selected = selected === '{{ $itemKey }}' ? '' : '{{ $itemKey }}'"
        @else
            href="{{ (function_exists('backend_route') ? backend_route($item['route']) : route($item['route'])) }}"
        @endisset
        :class="selected === '{{ $itemKey }}' || selected.startsWith('{{ $itemKey }}.') ? 'menu-dropdown-item-active' :
            'menu-dropdown-item-inactive'"
        @if (!empty($item['external']))
            target="_blank" rel="noopener"
        @else
            wire:navigate
        @endif
    >
        @if (!empty($item['icon']))
            <span class="{{ $item['icon'] }}"></span>
        @endif
        {{ synav()->translate($item['name']) }}
        <x-synapse-nav-badge :item="$item" />
        @if (!empty($item['external']))
            <span class="ph ph-arrow-square-out" aria-hidden="true" :class="sidebarToggle ? 'lg:hidden' : ''"></span>
            <span class="sr-only">{{ __('(opens in a new tab)') }}</span>
        @endif

        @isset($item['sub'])
            <x-synapse::nav.arrow :itemKey="$itemKey" />
        @endisset
    </a>

    @isset($item['sub'])
        <x-synapse::nav.submenu
            :items="$item['sub']"
            :parentKey="$itemKey"
        />
    @endisset
</li>
@endif
