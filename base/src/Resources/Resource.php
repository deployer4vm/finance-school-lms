<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Declare a CRUD resource once; the ResourceList / ResourceForm components render it.
 * Override the hook methods for per-resource behaviour.
 */
abstract class Resource
{
    public const ACTIONS = ['view', 'create', 'update', 'delete'];

    private const ACL_VERBS = ['view' => 'read', 'create' => 'create', 'update' => 'update', 'delete' => 'delete'];

    /** @return class-string<Model> */
    abstract public static function model(): string;

    /** Module id, used for route names, nav, ACL and config merging. */
    abstract public static function module(): string;

    /** @return list<Field> */
    abstract public function fields(): array;

    /**
     * URL slug and route-name segment, e.g. ProductResource => "product". An anonymous subclass
     * (a per-test or per-module tweak) keeps the key of the named class it extends.
     */
    public static function key(): string
    {
        $class = static::class;

        while ((new ReflectionClass($class))->isAnonymous() && get_parent_class($class) !== false) {
            $class = get_parent_class($class);
        }

        return Str::kebab(Str::replaceLast('Resource', '', class_basename($class)));
    }

    public function label(): string
    {
        return Str::headline(static::key());
    }

    public function pluralLabel(): string
    {
        return Str::plural($this->label());
    }

    /** @return list<Filter> */
    public function filters(): array
    {
        return [];
    }

    /** ACL base key such as "shop.product"; null means an open resource. */
    public function acl(): ?string
    {
        return null;
    }

    /** Backend nav and search icon (Phosphor class). */
    public function icon(): string
    {
        return 'ph ph-table';
    }

    public function perPage(): int
    {
        return 15;
    }

    /**
     * The permission string for an action, e.g. "shop.product.read"; null for an open resource.
     *
     * @param  'view'|'create'|'update'|'delete'  $action
     */
    public function permission(string $action): ?string
    {
        $base = $this->acl();

        return $base === null ? null : $base.'.'.self::ACL_VERBS[$action];
    }

    /**
     * Hook: scope the list query (tenant, ownership, soft states).
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function query(Builder $query): Builder
    {
        return $query;
    }

    /**
     * Hook: adjust validated form data before it is saved.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function beforeSave(Model $record, array $data): array
    {
        return $data;
    }

    /** Hook: runs after the record and its relations are saved. */
    public function afterSave(Model $record): void {}

    /** Hook: veto deleting one record (single and bulk delete). */
    public function canDelete(Model $record): bool
    {
        return true;
    }

    /**
     * Hook: extra per-row links shown in the list.
     *
     * @return list<array{label: string, url: string}>
     */
    public function rowActions(Model $record): array
    {
        return [];
    }
}
