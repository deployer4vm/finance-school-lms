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
    <style>
        @media (prefers-reduced-motion: no-preference) {
            ::view-transition-group(finance-course-content) {
                animation: none;
            }

            ::view-transition-old(finance-course-content) {
                animation: none;
                opacity: 0;
            }

            ::view-transition-new(finance-course-content) {
                animation: finance-course-fade-in 140ms cubic-bezier(0.16, 1, 0.3, 1) both;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            #nprogress,
            #nprogress .bar {
                transition: none !important;
            }

            #nprogress .bar {
                width: 4rem !important;
                transform: none !important;
            }

            #nprogress .peg {
                display: none;
            }
        }

        @keyframes finance-course-fade-in {
            from { opacity: 0.55; }
        }
    </style>
    @stack('styles')
</head>

<body
    class="fe-body fs-public"
    x-data="{ 'darkMode': $persist(false).as('darkMode') }"
    :class="{ 'dark': darkMode === true }"
>
    <a class="fs-skip-link" href="#main-content">Skip to content</a>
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
                    @include('theme::partials.finance-brand')
                </a>

                {{-- Navigation: modules/host theme push menus, language switcher… here --}}
                <nav
                    class="fe-nav"
                    id="fe-nav"
                    aria-label="{{ __('Main navigation') }}"
                >
                    @foreach (['home.landing' => 'Home', 'academy.courses.index' => 'Courses', 'academy.paths.index' => 'Learning Paths', 'academy.plans.index' => 'Plans', 'academy.resources.index' => 'Resources'] as $navigationRoute => $label)
                        @php($isCurrent = match ($navigationRoute) {
                            'academy.courses.index' => request()->routeIs('academy.courses.*'),
                            'academy.paths.index' => request()->routeIs('academy.paths.index', 'academy.paths.show'),
                            'academy.resources.index' => request()->routeIs('academy.resources.*'),
                            default => request()->routeIs($navigationRoute),
                        })
                        <a href="{{ route($navigationRoute) }}" @if ($navigationRoute === 'academy.courses.index') wire:navigate.hover @endif @if ($isCurrent) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                    @stack('nav')
                    @includeWhen($hasCms, 'theme::partials.cms-nav')

                    {{-- Auth Actions --}}
                    <div class="fe-header__actions">
                        @auth
                            <a class="fs-text-link" href="{{ route('academy.learning.index') }}" @if(request()->routeIs('academy.learning.*', 'academy.paths.mine', 'academy.paths.track')) aria-current="page" @endif>My Learning</a>
                            <a class="fs-text-link" href="{{ route('commerce.orders.index') }}">My Orders</a>
                            @if (auth()->user()->canAccessBackend() && function_exists('backend_route') && Route::has(backend_route('home.dashboard', nameOnly: true)))
                                <a
                                    class="fe-action-link fe-action-link--primary"
                                    href="{{ backend_route('home.dashboard') }}"
                                >
                                    <span class="ph ph-gauge"></span>
                                    Dashboard
                                </a>
                            @endif
                        @else
                            @if (Route::has('auth.login'))
                                <a
                                    class="fe-action-link"
                                    href="{{ route('auth.login') }}"
                                >
                                    Sign in
                                </a>
                            @endif
                            <a class="fe-action-link fe-action-link--primary" href="{{ route('academy.courses.index') }}" wire:navigate>Explore Courses</a>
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
        <main
            class="fe-main"
            id="main-content"
            tabindex="-1"
            @if (request()->routeIs('home.landing', 'academy.courses.index', 'academy.courses.show'))
                wire:transition.navigate="finance-course-content"
            @endif
        >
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
                    <span class="fe-footer__logo">Finance School</span>
                    <p class="fe-footer__tagline">Platform belajar untuk mengelola keuangan dengan lebih percaya diri.</p>
                </div>
                @includeWhen($hasCms, 'theme::partials.cms-footer')
                <p class="fe-footer__copy">
                    &copy; {{ date('Y') }} Finance School. All rights reserved.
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
