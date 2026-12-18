<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use Livewire\Attributes\Url;

/**
 * Adds an opt-in `?layout=…` query parameter that lets a Livewire page
 * render inside whichever theme layout type the caller requests.
 *
 * Accepts 'app' or 'apps' (backend), 'guest' (auth pages), or 'frontend'.
 * Anything else — including null — resolves to 'frontend'.
 */
trait ResolvesPageLayout
{
    #[Url(as: 'layout')]
    public ?string $layout = null;

    /**
     * Resolve the requested layout to a valid theme layout type.
     */
    protected function resolvedLayoutType(): string
    {
        return match ($this->layout) {
            'app', 'apps' => 'app',
            'guest' => 'guest',
            default => 'frontend',
        };
    }

    /**
     * Resolve the full theme layout view name (with fallback chain) for this request.
     */
    protected function layoutView(): string
    {
        return theme_service()->resolveThemeLayout($this->resolvedLayoutType());
    }
}
