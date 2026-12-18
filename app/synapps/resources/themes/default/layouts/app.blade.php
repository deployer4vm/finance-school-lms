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
    x-data="{ page: '{{ synav()->getActiveMenu() }}', 'loaded': true, 'darkMode': $persist(false).as('darkMode'), 'stickyMenu': false, 'sidebarToggle': false, 'scrollTop': false }"
    :class="{ 'dark bg-neutral-800': darkMode === true }"
>
    <a class="fs-admin-skip-link" href="#workspace-content" @click.prevent="$refs.workspaceContent.focus()">Skip to content</a>
    <div class="page-wrapper">
        @include('theme::partials.sidebar')
        <div class="main-container">
            @include('theme::partials.overlay')
            {{-- Above the header, not inside it: .header has a fixed height, so a banner in it pushes the header contents out of the bar. --}}
            @if (\Illuminate\Support\Facades\View::exists('synauth::components.impersonation-banner'))
                {{-- Resolved at runtime: a literal <x-synauth::…> tag is compiled even when synapps-auth is absent. --}}
                <x-dynamic-component component="synauth::impersonation-banner" />
            @endif
            @include('theme::partials.header')

            <main id="workspace-content" x-ref="workspaceContent" tabindex="-1">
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
