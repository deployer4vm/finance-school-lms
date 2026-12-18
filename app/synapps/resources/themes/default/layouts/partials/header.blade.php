<header class="header" x-data="{ menuToggle: false }">
    <div class="header-box">
        <div class="inner-header grow">
            <button
                class="group relative z-10 flex lg:size-14 items-center lg:p-2 justify-center rounded-2xl lg:hover:bg-brand-100 dark:lg:hover:bg-brand-500/20"
                type="button"
                aria-label="Toggle workspace navigation"
                aria-controls="workspace-sidebar"
                @click.stop="sidebarToggle = !sidebarToggle"
            >
                <i
                    class="ph ph-arrow-line-left text-lg lg:group-hover:text-brand-500 max-lg:hidden"
                    :class="sidebarToggle ? 'lg:hidden' : ''"
                ></i>
                <i
                    class="ph ph-arrow-line-right text-lg lg:group-hover:text-brand-500 max-lg:hidden"
                    :class="sidebarToggle ? 'lg:block' : 'lg:hidden'"
                ></i>
                <i
                    class="ph ph-list text-lg lg:hidden"
                ></i>
            </button>

            @php
                $workspaceSection = match (true) {
                    request()->routeIs('backend.home.dashboard') => 'Dashboard',
                    request()->routeIs('backend.academy.review.index') => 'Review Queue',
                    request()->routeIs('backend.academy.paths.*') => 'Learning Paths',
                    request()->routeIs('backend.academy.courses.curriculum') => 'Courses / Course Editor',
                    request()->routeIs('backend.academy.courses.*') => 'Courses',
                    default => null,
                };
            @endphp
            @if ($workspaceSection)
                <p class="fs-workspace-crumb max-lg:hidden">Academy / {{ $workspaceSection }}</p>
            @endif

            <a class="fs-admin-mobile-brand lg:hidden" href="{{ backend_route('home.dashboard') }}">
                @include('theme::partials.finance-brand')
            </a>

            <!-- <button
                class="menu-btn"
                :class="menuToggle ? 'bg-gray-100 dark:bg-gray-800' : ''"
                @click.stop="menuToggle = !menuToggle"
            >
                <svg
                    class="fill-current"
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                >
                    <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M5.99902 10.4951C6.82745 10.4951 7.49902 11.1667 7.49902 11.9951V12.0051C7.49902 12.8335 6.82745 13.5051 5.99902 13.5051C5.1706 13.5051 4.49902 12.8335 4.49902 12.0051V11.9951C4.49902 11.1667 5.1706 10.4951 5.99902 10.4951ZM17.999 10.4951C18.8275 10.4951 19.499 11.1667 19.499 11.9951V12.0051C19.499 12.8335 18.8275 13.5051 17.999 13.5051C17.1706 13.5051 16.499 12.8335 16.499 12.0051V11.9951C16.499 11.1667 17.1706 10.4951 17.999 10.4951ZM13.499 11.9951C13.499 11.1667 12.8275 10.4951 11.999 10.4951C11.1706 10.4951 10.499 11.1667 10.499 11.9951V12.0051C10.499 12.8335 11.1706 13.5051 11.999 13.5051C12.8275 13.5051 13.499 12.8335 13.499 12.0051V11.9951Z"
                        fill=""
                    />
                </svg>
            </button> -->
        </div>

        <div
            class="flex items-center gap-2 justify-end"
            
        >
            <div class="flex items-center gap-0">
                <!-- Dark Mode Toggler -->
                <button
                    class="group relative z-10 flex sm:h-14 lg:size-14 items-center p-2 justify-center rounded-2xl lg:hover:bg-brand-100 dark:lg:hover:bg-brand-500/20"
                    type="button"
                    aria-label="Toggle dark mode"
                    @click.prevent="darkMode = !darkMode"
                >

                    <i class="ph ph-sun text-lg lg:group-hover:text-brand-500 hidden dark:block"></i>
                    <i class="ph ph-moon text-lg lg:group-hover:text-brand-500 block dark:hidden"></i>
                </button>
                <!-- Dark Mode Toggler -->

                <!-- Global Search -->
                <livewire:synsearch::palette />
                <!-- Global Search -->

                <!-- Notification Menu Area -->
                <livewire:synotif::bell />
                <x-synapse::notification-panel />
                <!-- Notification Menu Area -->
            </div>

            <!-- User Area -->
            <div
                class="lg:relative h-14"
                x-data="{ dropdownOpen: false }"
                @click.outside="dropdownOpen = false"
            >
                <a
                    class="flex h-full items-center gap-2"
                    href="#"
                    @click.prevent="dropdownOpen = ! dropdownOpen"
                >
                    <span class="size-10 shrink-0 overflow-hidden rounded-full p-1" style="background-color: rgb(240,240,240);">
                        <img
                            src="{{ auth()->user()?->avatar_url }}"
                            alt="User"
                        />
                    </span>

                    <span class="font-semibold text-sm capitalize hidden lg:block">
                        {{ auth()->user()?->name }}
                    </span>

                    <svg
                        class="stroke-gray-500 dark:stroke-gray-400 hidden lg:block"
                        :class="dropdownOpen && 'rotate-180'"
                        width="18"
                        height="20"
                        viewBox="0 0 18 20"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <path
                            d="M4.3125 8.65625L9 13.3437L13.6875 8.65625"
                            stroke=""
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </a>

                <!-- Dropdown Start -->
                <div
                    class="absolute flex flex-col gap-4 top-full right-0 z-40 max-sm:w-full sm:w-[18rem] sm:max-w-[90vw] rounded-xl  border border-slate-300 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-neutral-950 p-4"
                    x-cloak
                    x-show="dropdownOpen"
                >
                    <div>
                        <span
                            class="block font-medium capitalize"
                        >
                            {{ auth()->user()?->name }}
                        </span>
                        <span
                            class="mt-0.5 block text-theme-xs text-gray-500 dark:text-neutral-500"
                        >
                            {{ auth()->user()?->email }}
                        </span>
                    </div>
                    <div class="flex flex-col divide-y divide-slate-300 dark:divide-neutral-700">
                        <ul
                            class="flex flex-col gap-4 divide-y divide-slate-300 dark:divide-neutral-700 pb-4"
                        >
                            @unlessimpersonating
                            <li class="group">
                                <a
                                    class="flex items-center gap-4 group-hover:text-brand-500"
                                    href="{{ route('auth.profile.edit') }}"
                                    wire:navigate
                                >
                                    <i class="ph ph-user"></i>
                                    {{ __('auth::profile.edit_profile') }}
                                </a>
                            </li>
                            @endimpersonating
                        </ul>
                        <x-synauth::logout class="flex items-center gap-4 pt-4 hover:text-brand-500!"
                        >
                            <i class="ph ph-sign-out"></i>
                            Sign out
                        </x-synauth::logout>
                    </div>
                </div>
                <!-- Dropdown End -->
            </div>
            <!-- User Area End -->
        </div>
        <!-- Right Header Area End -->
    </div>
    <!-- Header Box End -->
</header>

