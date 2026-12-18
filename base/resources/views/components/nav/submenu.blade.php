@props(['items', 'parentKey'])

@php
    $subGroups = [];
    foreach ($items as $k => $it) {
        if (isset($it['sub']) && !empty($it['sub'])) {
            $subGroups[$k] = $it;
        }
    }

    $resolveSubIcon = function (?string $raw): string {
        if (empty($raw)) {
            return '';
        }
        if (!str_starts_with($raw, 'ph ') && str_starts_with($raw, 'ph-')) {
            return 'ph ' . $raw;
        }
        return $raw;
    };
@endphp

<div
    class="sc-submenu-slider-wrapper menu-dropdown-wrapper"
    :style="wrapperStyle()"
    :class="sidebarToggle ? 'lg:pointer-events-none lg:opacity-0 lg:invisible' : ''"
>
    <div
        class="sc-submenu-slider menu-dropdown-slider"
        :style="sliderStyle()"
    >
        {{-- LEVEL 0: Direct children of the parent --}}
        <div
            class="sc-menu-level"
            x-ref="level_0"
        >
            <div class="sc-box-submenu">
                <ul class="sc-submenu">
                    @foreach ($items as $key => $item)
                        @php
                            $itemKey = $parentKey . '.' . $key;
                            $hasChildSub = isset($item['sub']) && !empty($item['sub']);
                            $isActive = synav()->is($itemKey);
                            $resolvedSubIcon = $resolveSubIcon($item['icon'] ?? null);
                        @endphp

                        @if (! function_exists('can_access') || can_access($item['acl'] ?? null))
                        <li class="{{ $item['class'] ?? '' }}">
                            @if ($hasChildSub)
                                <div
                                    class="sc-menu-link group"
                                    :class="activeSubId === '{{ $key }}' ? 'sc-menu-link-active' : '{{ $isActive ? 'sc-menu-link-active' : 'sc-menu-link-inactive' }}'"
                                    title="{{ synav()->translate($item['name']) }}"
                                    @click.prevent="openSub('{{ $key }}', '{{ addslashes(synav()->translate($item['name'])) }}')"
                                >
                                    @if (!empty($resolvedSubIcon))
                                        <span class="{{ $resolvedSubIcon }} sc-menu-custom-icon"></span>
                                    @else
                                        <span class="sc-menu-icon sc-menu-icon--dash">
                                            <i class="ph ph-minus"></i>
                                        </span>
                                    @endif

                                    <span class="sc-menu-label">{{ synav()->translate($item['name']) }}</span>
                                    <x-synapse-nav-badge :item="$item" />

                                    <span class="sc-menu-chevron-right">
                                        <i class="ph ph-caret-right"></i>
                                    </span>
                                </div>
                            @else
                                <a
                                    class="sc-menu-link group {{ $isActive ? 'sc-menu-link-active' : 'sc-menu-link-inactive' }}"
                                    title="{{ synav()->translate($item['name']) }}"
                                    href="{{ (function_exists('backend_route') ? backend_route($item['route']) : route($item['route'])) }}"
                                    @click="if (window.innerWidth < 1024) sidebarToggle = false"
                                    wire:navigate
                                >
                                    @if (!empty($resolvedSubIcon))
                                        <span class="{{ $resolvedSubIcon }} sc-menu-custom-icon"></span>
                                    @else
                                        <span class="sc-menu-icon sc-menu-icon--dash">
                                            <i class="ph ph-minus"></i>
                                        </span>
                                    @endif

                                    <span class="sc-menu-label">{{ synav()->translate($item['name']) }}</span>
                                    <x-synapse-nav-badge :item="$item" />
                                </a>
                            @endif
                        </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- LEVEL 1+: Nested panels for groups with children --}}
        @foreach ($subGroups as $groupKey => $group)
            <div
                class="sc-menu-level"
                x-ref="level_{{ $groupKey }}"
                x-show="activeSubId === '{{ $groupKey }}'"
            >
                <div class="sc-box-submenu">
                    <!-- Back Button -->
                    <div
                        class="sc-back-btn group"
                        @click.prevent="goBack()"
                        title="{{ __('Back') }}"
                    >
                        <span class="sc-back-arrow">
                            <i class="ph ph-arrow-line-left"></i>
                        </span>
                        <span class="sc-back-title">{{ synav()->translate($group['name']) }}</span>
                    </div>

                    <!-- Submenu items of this group -->
                    <ul class="sc-submenu">
                        @foreach ($group['sub'] as $subKey => $subItem)
                            @php
                                $fullSubKey = $parentKey . '.' . $groupKey . '.' . $subKey;
                                $isSubActive = synav()->is($fullSubKey);
                                $resolvedChildIcon = $resolveSubIcon($subItem['icon'] ?? null);
                            @endphp

                            @if (! function_exists('can_access') || can_access($subItem['acl'] ?? null))
                            <li class="{{ $subItem['class'] ?? '' }}">
                                <a
                                    class="sc-menu-link group {{ $isSubActive ? 'sc-menu-link-active' : 'sc-menu-link-inactive' }}"
                                    title="{{ synav()->translate($subItem['name']) }}"
                                    href="{{ (function_exists('backend_route') ? backend_route($subItem['route']) : route($subItem['route'])) }}"
                                    @click="if (window.innerWidth < 1024) sidebarToggle = false"
                                    wire:navigate
                                >
                                    @if (!empty($resolvedChildIcon))
                                        <span class="{{ $resolvedChildIcon }} sc-menu-custom-icon"></span>
                                    @else
                                        <span class="sc-menu-icon sc-menu-icon--dash">
                                            <i class="ph ph-minus"></i>
                                        </span>
                                    @endif

                                    <span class="sc-menu-label">{{ synav()->translate($subItem['name']) }}</span>
                                    <x-synapse-nav-badge :item="$subItem" />
                                </a>
                            </li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach
    </div>
</div>
