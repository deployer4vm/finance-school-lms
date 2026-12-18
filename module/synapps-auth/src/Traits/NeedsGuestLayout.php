<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use RuntimeException;

trait NeedsGuestLayout
{
    /**
     * The active theme's guest layout, else the one synapps-auth ships. Synapse 4 throws when no
     * theme has the layout; synapse 3 returns a fallback view name that may not exist, so check it.
     */
    public function layoutView(): string
    {
        try {
            $themeLayout = theme_service()->resolveThemeLayout('guest');
        } catch (RuntimeException) {
            return 'synauth::layouts.guest';
        }

        return view()->exists($themeLayout) ? $themeLayout : 'synauth::layouts.guest';
    }
}
