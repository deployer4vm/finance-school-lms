<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Module;

/** The one list of module.json files: directory modules plus vendor synmod-* / synmodule-* / synapps-* packages. */
final class ModuleFinder
{
    /** @return list<string> absolute module.json paths, de-duplicated by real path */
    public static function paths(): array
    {
        $all = array_merge(
            glob(synapps_path('modules/*/module.json')) ?: [],
            glob(base_path('vendor/*/synmod-*/module.json')) ?: [],
            glob(base_path('vendor/*/synmodule-*/module.json')) ?: [],
            glob(base_path('vendor/*/synapps-*/module.json')) ?: [],
        );

        $unique = [];
        foreach ($all as $path) {
            $unique[(string) (realpath($path) ?: $path)] ??= $path;
        }

        return array_values($unique);
    }
}
