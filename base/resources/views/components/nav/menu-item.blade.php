@props(['item', 'itemKey'])

@php
    $hasSub = isset($item['sub']) && !empty($item['sub']);
    $isParentActive = synav()->is($itemKey);
    $activeMenu = (string) synav()->getActiveMenu();

    $initialSubId = null;
    $initialSubTitle = '';
    if ($hasSub) {
        foreach ($item['sub'] as $subKey => $subVal) {
            $fullSubKey = $itemKey . '.' . $subKey;
            if (isset($subVal['sub']) && (synav()->is($fullSubKey) || str_starts_with($activeMenu, $fullSubKey))) {
                $initialSubId = (string) $subKey;
                $initialSubTitle = synav()->translate($subVal['name']);
                break;
            }
        }
    }

    $initialIndex = $initialSubId !== null ? 1 : 0;
    $initialOpen = $isParentActive || str_starts_with($activeMenu, $itemKey);
@endphp

@if (! function_exists('can_access') || can_access($item['acl'] ?? null))
<li
    class="{{ $item['class'] ?? '' }}"
    @if ($hasSub)
        x-data="synapseNavSubmenu({{ json_encode([
            'parentKey' => $itemKey,
            'isOpen' => $initialOpen,
            'currentIndex' => $initialIndex,
            'activeSubId' => $initialSubId,
            'activeSubTitle' => $initialSubTitle,
        ]) }})"
    @endif
>
    @php
        $rawIcon = (string) ($item['icon'] ?? '');
        if (empty($rawIcon)) {
            $resolvedIcon = 'ph ph-circle';
        } elseif (!str_starts_with($rawIcon, 'ph ') && str_starts_with($rawIcon, 'ph-')) {
            $resolvedIcon = 'ph ' . $rawIcon;
        } else {
            $resolvedIcon = $rawIcon;
        }
    @endphp

    <a
        class="menu-item {{ $isParentActive ? 'menu-item-active' : 'menu-item-inactive' }} group"
        title="{{ synav()->translate($item['name']) }}"
        @if ($hasSub)
            @click.prevent="toggle()"
            :class="isOpen ? 'menu-item-open' : ''"
        @else
            href="{{ (function_exists('backend_route') ? backend_route($item['route']) : route($item['route'])) }}"
            @click="if (window.innerWidth < 1024) sidebarToggle = false"
        @endif
        @if (!empty($item['external']))
            target="_blank" rel="noopener"
        @else
            wire:navigate
        @endif
    >
        @if (!empty($resolvedIcon))
            <span
                class="{{ $resolvedIcon . ' ' . ($isParentActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive') }}"
                @if ($hasSub)
                    :class="isOpen ? 'menu-item-icon-open' : ''"
                @endif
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

        @if ($hasSub)
            <x-synapse::nav.arrow :itemKey="$itemKey" />
        @endif
    </a>

    @if ($hasSub)
        <x-synapse::nav.submenu
            :items="$item['sub']"
            :parentKey="$itemKey"
        />
    @endif
</li>
@endif
