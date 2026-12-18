<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Module;

/** Text-preserving fixes for authored module.json files: adds "contract": 2, drops builder-computed is_package. */
final class ModuleManifestFixer
{
    public function fix(string $json): string
    {
        return $this->removeIsPackage($this->addContract($json));
    }

    public function addContract(string $json): string
    {
        if (preg_match('/^\s*"contract"\s*:/m', $json) === 1) {
            return $json;
        }

        return $this->validOr($json, (string) preg_replace('/\A(\s*\{[ \t]*\r?\n)([ \t]*)/', "\$1\$2\"contract\": 2,\n\$2", $json, 1));
    }

    public function removeIsPackage(string $json): string
    {
        // Last member: drop the line together with the comma before it.
        $fixed = (string) preg_replace('/,[ \t]*\r?\n[ \t]*"is_package"\s*:\s*(?:true|false|\d+)[ \t]*(\r?\n)/', '$1', $json);
        // Any other position: drop the whole line.
        $fixed = (string) preg_replace('/^[ \t]*"is_package"\s*:\s*(?:true|false|\d+)\s*,[ \t]*\r?\n/m', '', $fixed);

        return $this->validOr($json, $fixed);
    }

    /** The fixed text, or the original when the edit would leave invalid JSON. */
    private function validOr(string $original, string $fixed): string
    {
        json_decode($fixed);

        return json_last_error() === JSON_ERROR_NONE ? $fixed : $original;
    }
}
