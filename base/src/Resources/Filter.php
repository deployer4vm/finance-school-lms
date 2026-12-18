<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A list filter: a select over a column, or a closure for anything else. */
final class Filter
{
    /** @var (Closure(Builder<Model>, mixed): void)|null */
    private ?Closure $callback = null;

    /** @param  array<string, string>  $options  value => label */
    private function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly array $options,
        private readonly string $column,
    ) {}

    /** @param  array<string, string>  $options  value => label */
    public static function select(string $name, string $label, array $options, ?string $column = null): self
    {
        return new self($name, $label, $options, $column ?? $name);
    }

    /** @param  Closure(Builder<Model>, mixed): void  $callback */
    public function using(Closure $callback): self
    {
        $this->callback = $callback;

        return $this;
    }

    /** @param  Builder<Model>  $query */
    public function apply(Builder $query, mixed $value): void
    {
        if ($value === null || $value === '' || $value === []) {
            return;
        }

        if ($this->callback !== null) {
            ($this->callback)($query, $value);

            return;
        }

        // The value arrives from the query string; a crafted array would otherwise reach where().
        if (is_scalar($value)) {
            $query->where($this->column, $value);
        }
    }
}
