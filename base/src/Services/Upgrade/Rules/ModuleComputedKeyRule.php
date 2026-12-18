<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Upgrade\Rules;

use VmEngine\Synapse\Services\Module\ModuleManifestFixer;
use VmEngine\Synapse\Services\Upgrade\AbstractUpgradeRule;

/**
 * Flags `"is_package"` in an authored module.json. The config builder computes it from where the
 * module lives (Builder/Modules.php), so writing it is never needed and can only go stale.
 *
 * Sibling implementation: packages/synapse/tools/synapse-upgrade-audit.php (rule I).
 */
class ModuleComputedKeyRule extends AbstractUpgradeRule
{
    public function id(): string
    {
        return 'I';
    }

    public function category(): string
    {
        return 'module-computed-key';
    }

    public function label(): string
    {
        return '"is_package" in module.json — the config builder computes it from where the module lives; remove it';
    }

    public function isAutoFixable(): bool
    {
        return true;
    }

    public function extensions(): array
    {
        return ['json'];
    }

    public function matchesLine(string $line): bool
    {
        return preg_match('/^\s*"is_package"\s*:/', $line) === 1;
    }

    public function fix(string $contents): string
    {
        return (new ModuleManifestFixer)->removeIsPackage($contents);
    }
}
