<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta
        http-equiv="X-UA-Compatible"
        content="IE=edge"
    >
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1, shrink-to-fit=no"
    >
    <meta
        name="description"
        content="{{ config('synapps.apps.description') }}"
    >

    <title>{{ $title ?? config('synapps.apps.title', config('app.name')) }}</title>

    {{-- Theme CDN Headers (fonts etc. — declared in theme.json) --}}
    @themeHeaders('app')

    {{-- Theme CDN Styles + Vite (base.css + app.css via ThemeService) --}}
    @themeStyles('app')
    {{-- Theme CDN Scripts + Vite (base.js + app.js via ThemeService). Keep them in <head>:
         on wire:navigate Livewire waits only for new <head> scripts before starting Alpine on the
         new page (body scripts are re-run, not awaited), so a layout entry in <body> registers its
         Alpine components too late. Vite emits deferred module scripts, so a full page load still
         runs them after livewire.js. --}}
    @themeScripts('app')
    @livewireStyles
    @stack('styles')
</head>

<body
    id="page-top"
    class="fs-admin"
    x-data="synapseAppShell('{{ synav()->getActiveMenu() }}')"
    :class="{ 'dark bg-gray-900': darkMode === true }"
>
    <script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
            Alpine.data('synapseAppShell', (page) => ({
                page,
                loaded: true,
                darkMode: false,
                stickyMenu: false,
                sidebarToggle: false,
                scrollTop: false,
                init() {
                    this.darkMode = JSON.parse(localStorage.getItem('darkMode'));
                    this.$watch('darkMode', (value) => localStorage.setItem('darkMode', JSON.stringify(value)));
                }
            }));
        };
    document.addEventListener('alpine:init', register);
    if (window.Alpine) {
        register();
    }
    })();
    </script>
    <div class="page-wrapper">
        @include('synapps::components.layouts.partials.sidebar')
        <div class="main-container">
            @include('synapps::components.layouts.partials.overlay')
            @include('synapps::components.layouts.partials.header')

            <main>
                <div class="fs-admin-content">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    <!-- Toast Notifications - Outside Livewire context -->
    <x-synapse-toastr></x-synapse-toastr>

    @livewireScripts
    @stack('scripts')
</body>

</html>
