<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use VmEngine\Synapse\Traits\WithDeleteToken;

/** Holds every registered Resource, validating each declaration when it is registered. */
final class ResourceRegistry
{
    /** @var array<string, Resource> */
    private array $resources = [];

    public function register(string $class): void
    {
        if (! class_exists($class)) {
            throw InvalidResourceException::for($class, 'class not found (is the module autoloaded?)');
        }

        if (! is_subclass_of($class, Resource::class)) {
            throw InvalidResourceException::for($class, 'must extend '.Resource::class);
        }

        $this->registerInstance(new $class);
    }

    /** Register (or replace, by key) an already-built resource. */
    public function registerInstance(Resource $resource): void
    {
        $this->validate($resource);
        $this->resources[$resource::key()] = $resource;
    }

    /** @param  array<array-key, mixed>  $modules  the compiled `synapps.modules` config */
    public function loadFromConfig(array $modules): void
    {
        foreach ($modules as $module) {
            $classes = is_array($module) ? ($module['resources'] ?? []) : [];

            foreach (is_array($classes) ? $classes : [] as $class) {
                $this->register((string) $class);
            }
        }
    }

    public function has(string $key): bool
    {
        return isset($this->resources[$key]);
    }

    public function get(string $key): Resource
    {
        return $this->resources[$key] ?? throw new InvalidResourceException("Unknown resource \"{$key}\".");
    }

    /** @return array<string, Resource> */
    public function all(): array
    {
        return $this->resources;
    }

    /** @return list<Resource> */
    public function forModule(string $module): array
    {
        return array_values(array_filter($this->resources, fn (Resource $resource): bool => $resource::module() === $module));
    }

    private function validate(Resource $resource): void
    {
        $class = $resource::class;
        $model = $resource::model();

        if (! is_subclass_of($model, Model::class)) {
            throw InvalidResourceException::for($class, "model {$model} must be an Eloquent model");
        }

        if (! in_array(WithDeleteToken::class, class_uses_recursive($model), true)) {
            throw InvalidResourceException::for($class, "model {$model} must use WithDeleteToken (delete never takes a raw id)");
        }

        $instance = new $model;
        $seen = [];

        foreach ($resource->fields() as $field) {
            if (isset($seen[$field->name])) {
                throw InvalidResourceException::for($class, "duplicate field \"{$field->name}\"");
            }

            $seen[$field->name] = true;

            if ($field->type === 'select' && $field->options === []) {
                throw InvalidResourceException::for($class, "select field \"{$field->name}\" needs options");
            }

            if ($field->isRelation()) {
                $this->validateRelation($class, $instance, $field);
            }
        }
    }

    private function validateRelation(string $class, Model $model, Field $field): void
    {
        if (! method_exists($model, $field->name)) {
            throw InvalidResourceException::for($class, "relation \"{$field->name}\" does not exist on ".$model::class);
        }

        $relation = $model->{$field->name}();

        $expected = match ($field->type) {
            'belongs_to' => BelongsTo::class,
            'has_many' => HasMany::class,
            default => BelongsToMany::class,
        };

        if (! $relation instanceof Relation || ! $relation instanceof $expected) {
            $given = is_object($relation) ? $relation::class : get_debug_type($relation);

            throw InvalidResourceException::for($class, "relation \"{$field->name}\" must be a {$expected}, {$given} given");
        }
    }
}
