<aside class="sidebar" :class="sidebarToggle ? '' : 'open'">
    <div class="sidebar-header group">
        <div class="relative block size-full p-2">
            <a href="{{ backend_route('home.dashboard') }}" class="">
                <span class="logo" :class="sidebarToggle ? 'lg:hidden' : ''">
                    <img
                        class="dark:hidden"
                        src="{{ asset('assets/images/logo/logo.svg') }}"
                        alt="Logo"
                    />
                    <img
                        class="hidden dark:block"
                        src="{{ asset('assets/images/logo/logo-dark.svg') }}"
                        alt="Logo Dark"
                        x-cloak
                    />
                </span>
                <img
                    class="logo-icon hidden"
                    src="{{ asset('assets/images/logo/logo-icon.svg') }}"
                    alt="Logo"
                    :class="sidebarToggle ? 'lg:block' : 'hidden'"
                />
            </a>
            
        </div>
    </div>
    <div class="menu-container">
        <nav x-data="{ selected: '{{ synav()->getActiveMenu() }}' }">
            <div>
                <h3 class="menu-heading hidden!">
                    <span
                        class="menu-group-title"
                        :class="sidebarToggle ? 'lg:hidden' : ''"
                    >
                        MENU
                    </span>
                    <i
                        class="ph ph-dots-three menu-group-icon mx-auto text-xl"
                        :class="sidebarToggle ? 'lg:block hidden' : 'hidden'"
                        x-cloak
                    ></i>
                </h3>
                <ul class="menu">
                    @foreach (synav()->backend() as $key => $menu)
                    <x-synapse::nav.menu-item
                        :item="$menu"
                        :itemKey="$key"
                    />
                    @endforeach
                </ul>
            </div>
        </nav>
    </div>
</aside>

