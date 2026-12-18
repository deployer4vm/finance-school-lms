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
        content="{{ $description ?? config('synapps.apps.description') }}"
    >

    <title>{{ $title ?? config('synapps.apps.title', config('app.name')) }}</title>

    @php($hasCms = class_exists(\VmEngine\Cms\Support\CmsUrl::class))

    {{-- Theme CDN Headers (fonts etc. — declared in theme.json) --}}
    @themeHeaders('frontend')

    {{-- Module head tags: hreflang, Open Graph, canonical… --}}
    @stack('head')
    @includeWhen($hasCms, 'theme::partials.cms-head')

    {{-- Theme CDN Styles + Vite (base.css + frontend.css via ThemeService) --}}
    @themeStyles('frontend')
    {{-- Theme CDN Scripts + Vite (base.js + frontend.js via ThemeService). Keep them in <head>:
         on wire:navigate Livewire waits only for new <head> scripts before starting Alpine on the
         new page (body scripts are re-run, not awaited), so a layout entry in <body> registers its
         Alpine components too late. Vite emits deferred module scripts, so a full page load still
         runs them after livewire.js. --}}
    @themeScripts('frontend')
    @livewireStyles
    @stack('styles')
</head>

<body
    class="fe-body"
    x-data="{ 'darkMode': $persist(false).as('darkMode') }"
    :class="{ 'dark': darkMode === true }"
>
    <div class="fe-layout">

        {{-- Header --}}
        <header
            class="fe-header"
            x-data="frontendHeader"
            :class="headerClass"
            @keydown.escape.window="close"
        >
            <div class="fe-header__inner">

                {{-- Logo --}}
                <a
                    class="fe-logo"
                    href="{{ $hasCms ? \VmEngine\Cms\Support\CmsUrl::to('/') : url('/') }}"
                >
                    {{ config('synapps.apps.title', config('app.name')) }}
                </a>

                {{-- Navigation: modules/host theme push menus, language switcher… here --}}
                <nav
                    class="fe-nav"
                    id="fe-nav"
                    aria-label="{{ __('Main navigation') }}"
                >
                    @stack('nav')
                    @includeWhen($hasCms, 'theme::partials.cms-nav')

                    {{-- Auth Actions --}}
                    <div class="fe-header__actions">
                        @auth
                            {{-- backend_route() comes from synapps-auth, which also owns the back office prefix. --}}
                            @if (function_exists('backend_route') && Route::has(backend_route('home.dashboard', nameOnly: true)))
                                <a
                                    class="fe-action-link fe-action-link--primary"
                                    href="{{ backend_route('home.dashboard') }}"
                                >
                                    <span class="ph ph-gauge"></span>
                                    {{ __('Dashboard') }}
                                </a>
                            @endif
                        @else
                            @if (Route::has('auth.login'))
                                <a
                                    class="fe-action-link"
                                    href="{{ route('auth.login') }}"
                                >
                                    {{ __('Sign in') }}
                                </a>
                            @endif
                        @endauth
                    </div>
                </nav>

                {{-- Mobile toggle --}}
                <button
                    class="fe-mobile-toggle btn-icon"
                    type="button"
                    aria-controls="fe-nav"
                    aria-label="{{ __('Toggle navigation') }}"
                    :aria-expanded="ariaExpanded"
                    @click="toggle"
                >
                    <span class="ph ph-list"></span>
                </button>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="fe-main">
            @if (\Illuminate\Support\Facades\View::exists('synauth::components.impersonation-banner'))
                {{-- Resolved at runtime: a literal <x-synauth::…> tag is compiled even when synapps-auth is absent. --}}
                <x-dynamic-component component="synauth::impersonation-banner" />
            @endif
            <div class="fe-container">
                {{ $slot }}
            </div>
        </main>

        {{-- Footer --}}
        <footer class="fe-footer">
            <div class="fe-footer__inner">
                <div class="fe-footer__brand">
                    <span class="fe-footer__logo">{{ config('synapps.apps.title', config('app.name')) }}</span>
                    <p class="fe-footer__tagline">{{ config('synapps.apps.description') }}</p>
                </div>
                @includeWhen($hasCms, 'theme::partials.cms-footer')
                <p class="fe-footer__copy">
                    &copy; {{ date('Y') }} {{ config('synapps.apps.title', config('app.name')) }}.
                    {{ __('All rights reserved.') }}
                </p>
            </div>
        </footer>
    </div>

    {{-- CMS: cookie consent banner (renders only when GA runs and consent is required); resolved at runtime so the layout compiles without synmod-cms. --}}
    @if ($hasCms)
        <x-dynamic-component component="cms::cookie-consent" />
    @endif

    @livewireScripts
    @stack('scripts')
</body>

</html>
