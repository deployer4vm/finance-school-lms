@props(['current' => 'profile', 'layout' => null])

<div class="border-b border-gray-200 mb-8">
    <nav
        class="-mb-px flex justify-between overflow-x-auto sm:justify-start sm:space-x-8"
        aria-label="Tabs"
    >
        {{-- Edit Profile Tab --}}
        <a
            href="{{ route('auth.profile.edit', $layout ? ['layout' => $layout] : []) }}"
            wire:navigate
            class="@if ($current === 'profile') border-blue-500 text-blue-600 @else border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 @endif whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors"
        >
            <i class="ph ph-user mr-2 max-sm:hidden"></i>
            {{ __('synauth::profile.nav.profile') }}
        </a>

        {{-- Security Tab --}}
        <a
            href="{{ route('auth.profile.security', $layout ? ['layout' => $layout] : []) }}"
            wire:navigate
            class="@if ($current === 'security') border-blue-500 text-blue-600 @else border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 @endif whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors"
        >
            <i class="ph ph-shield-check mr-2 max-sm:hidden"></i>
            {{ __('synauth::profile.nav.security') }}
        </a>

        {{-- Activity Log Tab --}}
        <a
            href="{{ route('auth.profile.activity', $layout ? ['layout' => $layout] : []) }}"
            wire:navigate
            class="@if ($current === 'activity') border-blue-500 text-blue-600 @else border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 @endif whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors"
        >
            <i class="ph ph-clock-counter-clockwise mr-2 max-sm:hidden"></i>
            {{ __('synauth::profile.nav.activity') }}
        </a>
    </nav>
</div>
