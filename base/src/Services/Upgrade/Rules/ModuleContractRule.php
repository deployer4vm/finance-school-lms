<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Upgrade\Rules;

use VmEngine\Synapse\Services\Module\ModuleManifestFixer;
use VmEngine\Synapse\Services\Upgrade\AbstractUpgradeRule;

/**
 * Flags a module.json without `"contract": 2` (a legacy contract 1 module). It still loads, but
 * validation only warns and support is removed in the next major. The finding sits on the
 * module's own `"id"` line. File-level rule: the fix adds the key, keeping the file's formatting.
 *
 * Sibling implementation: packages/synapse/tools/synapse-upgrade-audit.php (rule H).
 */
class ModuleContractRule extends AbstractUpgradeRule
{
    public function id(): string
    {
        return 'H';
    }

    public function category(): string
    {
        return 'module-contract';
    }

    public function label(): string
    {
        return 'module.json without "contract": 2 (legacy contract 1, support removed in the next major) — add the key, or run php artisan synapps:module:validate --fix';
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
        return false;
    }

    public function matchingLines(array $lines): array
    {
        $data = json_decode(implode("\n", $lines), true);

        if (! is_array($data) || array_key_exists('contract', $data)) {
            return [];
        }

        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*"id"\s*:/', $line) === 1) {
                return [$index];
            }
        }

        return [0];
    }

    public function fix(string $contents): string
    {
        return (new ModuleManifestFixer)->addContract($contents);
    }
}
