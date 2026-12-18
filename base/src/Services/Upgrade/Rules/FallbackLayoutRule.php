<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Upgrade\Rules;

use VmEngine\Synapse\Services\Upgrade\AbstractUpgradeRule;

/**
 * Flags references to the `synapps` fallback layouts, removed in the next major: `<x-synapps::layouts.*>`
 * tags, `synapps::components.layouts.*` views (includes, `#[Layout(...)]`, `->layout(...)`) and
 * `synapps::layouts.*`. The active theme's layouts replace them.
 *
 * Not auto-fixable: each page needs a choice between the default layout, a resolved theme layout and a
 * component. Detect-only.
 *
 * Sibling implementation: packages/synapse/tools/synapse-upgrade-audit.php (rule J).
 */
class FallbackLayoutRule extends AbstractUpgradeRule
{
    // The lookbehind keeps a closing </x-synapps::layouts.app> from counting as a second hit for the same tag.
    private const PATTERN = '/<x-synapps::layouts\.|synapps::components\.layouts|(?<!x-)synapps::layouts\./';

    public function id(): string
    {
        return 'J';
    }

    public function category(): string
    {
        return 'fallback-layouts';
    }

    public function label(): string
    {
        return "synapps fallback layout reference (removed in the next major) — use the active theme's layout: a Livewire page without #[Layout], theme_service()->resolveThemeLayout('app'|'frontend'|'guest'), <x-synapse-breadcrumbs>, <x-synapse::nav.menu-item>";
    }

    public function isAutoFixable(): bool
    {
        return false;
    }

    public function extensions(): array
    {
        return ['php'];
    }

    public function matchesLine(string $line): bool
    {
        return preg_match(self::PATTERN, $line) === 1;
    }
}
