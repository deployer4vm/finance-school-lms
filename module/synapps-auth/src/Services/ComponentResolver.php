<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use VmEngine\SynAuth\Facades\SynAuthExtension;

/**
 * ComponentResolver Service
 *
 * Resolves Livewire component classes, allowing modules to override
 * default components with their own implementations.
 */
class ComponentResolver
{
    /**
     * Resolve component class (check for overrides).
     *
     * @param  string  $component  Original component class
     * @return string Resolved component class (override or original)
     */
    public function resolve(string $component): string
    {
        return SynAuthExtension::getComponentOverride($component) ?? $component;
    }

    /**
     * Override a component.
     *
     * @param  string  $original  Original component class
     * @param  string  $replacement  Replacement component class
     */
    public function override(string $original, string $replacement): void
    {
        SynAuthExtension::overrideComponent($original, $replacement);
    }

    /**
     * Check if a component has an override.
     *
     * @param  string  $component  Component class
     */
    public function hasOverride(string $component): bool
    {
        return SynAuthExtension::getComponentOverride($component) !== null;
    }
}
