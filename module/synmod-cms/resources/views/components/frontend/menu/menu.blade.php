@if ($items->isNotEmpty())
    @if ($template)
        @include($template, ['items' => $items, 'position' => $position] + $with)
    @else
        <nav
            class="cms-menu cms-menu--{{ $position }}"
            aria-label="{{ $position }} navigation"
        >
            <ul class="cms-menu__list">
                @foreach ($items as $item)
                    <li class="cms-menu__item {{ $item->children->isNotEmpty() ? 'cms-menu__item--has-children' : '' }}">
                        <a
                            class="cms-menu__link"
                            href="{{ $item->resolveUrl() }}"
                            @if ($item->open_new_tab) target="_blank"
                                rel="noopener noreferrer" @endif
                        >{{ $item->translate('label', $labelLocale ?? null) }}</a>

                        @if ($item->children->isNotEmpty())
                            <ul class="cms-menu__submenu">
                                @foreach ($item->children as $child)
                                    <li
                                        class="cms-menu__subitem {{ $child->children->isNotEmpty() ? 'cms-menu__subitem--has-children' : '' }}">
                                        <a
                                            class="cms-menu__sublink"
                                            href="{{ $child->resolveUrl() }}"
                                            @if ($child->open_new_tab) target="_blank"
                                                rel="noopener noreferrer" @endif
                                        >{{ $child->translate('label', $labelLocale ?? null) }}</a>

                                        @if ($child->children->isNotEmpty())
                                            <ul class="cms-menu__submenu cms-menu__submenu--level-2">
                                                @foreach ($child->children as $grandchild)
                                                    <li class="cms-menu__subitem cms-menu__subitem--level-2">
                                                        <a
                                                            class="cms-menu__sublink cms-menu__sublink--level-2"
                                                            href="{{ $grandchild->resolveUrl() }}"
                                                            @if ($grandchild->open_new_tab) target="_blank"
                                                                rel="noopener noreferrer" @endif
                                                        >{{ $grandchild->translate('label', $labelLocale ?? null) }}</a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif
@endif
