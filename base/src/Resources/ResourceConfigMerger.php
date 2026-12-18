<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use Illuminate\Support\Str;

/**
 * Adds each Resource's backend nav entry to the compiled `synapps` config at boot; anything
 * module.json already declares under the same key wins. Global search needs nothing extra: the
 * searchable importer indexes every nav item. ACL is not merged either: synapps-auth reads
 * permissions from module.json, so the module declares them there.
 */
final class ResourceConfigMerger
{
    public function merge(ResourceRegistry $registry): void
    {
        foreach ($registry->all() as $key => $resource) {
            $nav = 'synapps.nav.backend.'.$resource::module();

            $this->setIfMissing("{$nav}.name", Str::headline($resource::module()));
            $this->setIfMissing("{$nav}.icon", $resource->icon());
            // No "acl" key at all for an open resource, like a module.json item without one: the nav
            // components pass the value to can_access(), which rejects an empty string.
            $this->setIfMissing("{$nav}.sub.{$key}", array_filter([
                'id' => $key,
                'name' => $resource->pluralLabel(),
                'route' => $resource::module().'.'.$key.'.index',
                'class' => '',
                'icon' => $resource->icon(),
                'acl' => $resource->acl(),
            ], fn (mixed $value, string $field): bool => $field !== 'acl' || $value !== null, ARRAY_FILTER_USE_BOTH));
        }
    }

    private function setIfMissing(string $path, mixed $value): void
    {
        if (config($path) === null) {
            config([$path => $value]);
        }
    }
}
