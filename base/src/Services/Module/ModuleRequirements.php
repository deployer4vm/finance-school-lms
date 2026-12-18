<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Module;

use Composer\InstalledVersions;
use Composer\Semver\Semver;
use Throwable;

/** Checks the `requires` constraints between modules (and against synapse itself). */
final class ModuleRequirements
{
    /**
     * @param  array<string, array<string, mixed>>  $modules  module id => manifest (version, requires)
     * @return list<string> one message per unmet constraint
     */
    public function unmet(array $modules, ?string $synapseVersion): array
    {
        $unmet = [];

        foreach ($modules as $id => $manifest) {
            foreach ((array) ($manifest['requires'] ?? []) as $required => $constraint) {
                $found = $required === 'synapse' ? $synapseVersion : ($modules[$required]['version'] ?? null);

                if ($required === 'synapse' && $found === null) {
                    continue; // dev checkout: the core version cannot be verified
                }

                if ($found === null) {
                    $unmet[] = "Module {$id} requires {$required} {$constraint}, but it is not installed.";

                    continue;
                }

                try {
                    if (! Semver::satisfies((string) $found, (string) $constraint)) {
                        $unmet[] = "Module {$id} requires {$required} {$constraint}, found {$found}.";
                    }
                } catch (Throwable) {
                    $unmet[] = "Module {$id} has an invalid constraint for {$required}: {$constraint}.";
                }
            }
        }

        return $unmet;
    }

    /** The installed synapse version, or null for a dev checkout / path repository. */
    public static function synapseVersion(): ?string
    {
        try {
            $version = InstalledVersions::getPrettyVersion('vm-engine/synapse');
        } catch (Throwable) {
            return null;
        }

        return is_string($version) && preg_match('/^v?\d+\.\d+\.\d+/', $version) === 1 ? ltrim($version, 'v') : null;
    }

    /**
     * @param  list<string>  $paths  module.json files
     * @return array<string, array<string, mixed>>
     */
    public static function fromManifests(array $paths): array
    {
        $modules = [];

        foreach ($paths as $path) {
            $data = json_decode((string) @file_get_contents($path), true);

            if (is_array($data) && is_string($data['id'] ?? null)) {
                $modules[$data['id']] = ['version' => $data['version'] ?? null, 'requires' => $data['requires'] ?? []];
            }
        }

        return $modules;
    }
}
