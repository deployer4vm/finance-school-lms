<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use VmEngine\Synapse\Models\Searchable;

/** Builds the list query for a Resource: scope hook, eager loads, search, filters, validated sort. */
final class ResourceQuery
{
    public function __construct(private readonly Resource $resource) {}

    /**
     * @param  array<array-key, mixed>  $filters  filter name => value
     * @return Builder<Model>
     */
    public function builder(string $search, array $filters, string $sortField, string $sortDirection): Builder
    {
        $model = $this->resource::model();
        $query = $this->resource->query($model::query());

        $this->eagerLoad($query);
        $this->applySearch($query, trim($search));
        $this->applyFilters($query, $filters);

        $query->orderBy(
            in_array($sortField, $this->allowedSortFields(), true) ? $sortField : 'id',
            $sortDirection === 'desc' ? 'desc' : 'asc',
        );

        return $query;
    }

    /**
     * Own columns marked sortable, plus id. Anything else falls back to id.
     *
     * @return list<string>
     */
    public function allowedSortFields(): array
    {
        $sortable = array_filter($this->resource->fields(), fn (Field $field): bool => $field->sortable && ! $field->isRelation());

        return ['id', ...array_values(array_map(fn (Field $field): string => $field->name, $sortable))];
    }

    /** @param  Builder<Model>  $query */
    private function eagerLoad(Builder $query): void
    {
        foreach ($this->resource->fields() as $field) {
            if (! $field->onList) {
                continue;
            }

            if ($field->type === 'belongs_to' || $field->type === 'tags') {
                $query->with($field->name);
            } elseif ($field->type === 'has_many') {
                $query->withCount($field->name);
            }
        }
    }

    /** @param  Builder<Model>  $query */
    private function applySearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $like = '%'.Searchable::escapeLike($term).'%';

        $query->where(function (Builder $where) use ($like): void {
            foreach ($this->resource->fields() as $field) {
                if (! $field->searchable) {
                    continue;
                }

                if ($field->type === 'belongs_to') {
                    $where->orWhereHas($field->name, fn (Builder $related) => $this->whereLike($related, $field->labelColumn, $like));
                } elseif (! $field->isRelation()) {
                    $this->whereLike($where, $field->name, $like, 'or');
                }
            }
        });
    }

    /**
     * LIKE with an explicit escape character. SQLite has no default one (so "%" and "_" in the term
     * would act as wildcards), and "!" avoids MySQL's backslash-in-string-literal quirk. The only
     * non-literal part is the column, a declared field name quoted by the grammar; the term is bound.
     *
     * @param  Builder<Model>  $query
     */
    private function whereLike(Builder $query, string $column, string $like, string $boolean = 'and'): void
    {
        $wrapped = $query->getQuery()->getGrammar()->wrap($column);

        $query->whereRaw($wrapped." like ? escape '!'", [$like], $boolean);
    }

    /**
     * @param  Builder<Model>  $query
     * @param  array<array-key, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        foreach ($this->resource->filters() as $filter) {
            if (array_key_exists($filter->name, $filters)) {
                $filter->apply($query, $filters[$filter->name]);
            }
        }
    }
}
