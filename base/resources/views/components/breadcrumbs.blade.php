{{--
    Breadcrumbs Component — page title + trail for backend pages.

    Props:
    - breadcrumbs (Breadcrumbs|null): VmEngine\Synapse\Services\Helper\Breadcrumbs

    Usage: <x-synapse-breadcrumbs :breadcrumbs="$this->breadcrumbs" />

    Variables from VmEngine\Synapse\Components\Breadcrumbs: $crumbs, $homeUrl().
--}}
<div {{ $attributes->merge(['class' => 'mb-4 flex flex-wrap items-center justify-between gap-4']) }}>
    <h2
        class="text-xl font-semibold"
        x-text="$data.pageName || ''"
    ></h2>

    <nav aria-label="{{ __('Breadcrumb') }}">
        <ol class="flex items-center gap-2">
            <li class="inline-flex items-center gap-2 text-sm">
                <a
                    class="inline-flex items-center gap-2 text-sm"
                    href="{{ $homeUrl() }}"
                    wire:navigate
                >
                    <i
                        class="ph ph-house-line text-lg!"
                        aria-hidden="true"
                    ></i>
                    {{ __('home::menu.be.index') }}
                    @if ($crumbs)
                        <i
                            class="ph ph-caret-right text-lg!"
                            aria-hidden="true"
                        ></i>
                    @endif
                </a>
            </li>
            @foreach ($crumbs as $crumb)
                <li class="inline-flex items-center gap-2 text-sm">
                    @if (!empty($crumb['icon']))
                        <i
                            class="{{ $crumb['icon'] }} text-lg!"
                            aria-hidden="true"
                        ></i>
                    @endif
                    <a
                        class="inline-flex items-center gap-2 text-sm"
                        href="{{ $crumb['url'] }}"
                        title="{{ $crumb['label'] }}"
                        wire:navigate
                        @if ($crumb['last']) aria-current="page" @endif
                    >
                        {{ $crumb['label'] }}
                        @unless ($crumb['last'])
                            <i
                                class="ph ph-caret-right text-lg!"
                                aria-hidden="true"
                            ></i>
                        @endunless
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>
</div>
