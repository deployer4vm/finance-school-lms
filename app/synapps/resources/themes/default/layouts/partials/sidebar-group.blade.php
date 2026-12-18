@if ($links)
    @php
        $active = collect($links)->contains(static fn (array $link): bool => request()->routeIs(...$link[3]));
    @endphp
    <li class="fs-sidebar-group" x-data="financeSidebarGroup">
        <details @if($active || ($open ?? false)) open @endif>
            <summary @class(['menu-item', 'menu-item-active' => $active]) title="{{ $title }}" @click="openGroup">
                <i class="ph {{ $icon }} menu-item-icon-inactive" aria-hidden="true"></i>
                <span class="fs-sidebar-group-label">{{ $title }}</span>
                <i class="ph ph-caret-down fs-sidebar-group-arrow" aria-hidden="true"></i>
            </summary>
            <ul class="fs-sidebar-links">
                @foreach ($links as $link)
                    @php([$label, $linkIcon, $routeName, $routes] = $link)
                    <li>
                        <a class="sc-menu-link" href="{{ route($routeName, $link['params'] ?? []) }}"
                            @if(request()->routeIs(...$routes)) aria-current="page" @endif
                            @click="closeDrawer" wire:navigate>
                            <i class="ph {{ $linkIcon }}" aria-hidden="true"></i>
                            <span>{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </details>
    </li>
@endif