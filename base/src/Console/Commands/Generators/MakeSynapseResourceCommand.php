<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Console\Commands\Generators;

use Illuminate\Support\Str;

/** Generates a Synapse Resource declaration class (not a Laravel API resource: that is synapps:make-resource). */
class MakeSynapseResourceCommand extends BaseGeneratorCommand
{
    protected $hidden = true;

    protected $signature = 'synapps:make-synapse-resource
                            {module : The module name}
                            {name? : The model the resource manages, e.g. Product}
                            {--path= : Custom base path for module}
                            ';

    protected $description = 'Create a Synapse Resource (declared CRUD screen) for a module';

    protected string $componentType = 'synapse-resource';

    /** @return array<string, mixed> */
    protected function getComponentOptions(): array
    {
        $model = Str::studly(Str::replaceLast('Resource', '', class_basename(str_replace('/', '\\', $this->stringArgument('name')))));

        return [
            'resourceModel' => $model,
            'aclFeature' => Str::snake($model),
        ];
    }
}
