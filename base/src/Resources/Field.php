<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use Illuminate\Support\Str;

/**
 * One declared field of a Resource: a column, or a relation (belongsTo, hasMany, tags).
 * For relation types `name` is the relation METHOD on the model.
 */
final class Field
{
    public const TYPES = ['text', 'textarea', 'number', 'select', 'date', 'toggle', 'belongs_to', 'has_many', 'tags'];

    public string $label;

    /** @var list<mixed> */
    public array $rules = [];

    public bool $required = false;

    public bool $sortable = false;

    public bool $searchable = false;

    public bool $onList = true;

    public bool $onForm = true;

    public mixed $default = null;

    public ?string $cellView = null;

    public ?string $inputView = null;

    /** @var array<string, string> value => label (select only) */
    public array $options = [];

    public string $labelColumn = 'name';

    // ponytail: related options load eagerly up to this cap; swap for remote adv-select search if a table outgrows it
    public int $optionLimit = 500;

    private function __construct(public readonly string $type, public readonly string $name)
    {
        $this->label = Str::headline($name);
        $this->onForm = $type !== 'has_many';
    }

    public static function text(string $name): self
    {
        return new self('text', $name);
    }

    public static function textarea(string $name): self
    {
        return (new self('textarea', $name))->hideOnList();
    }

    public static function number(string $name): self
    {
        return new self('number', $name);
    }

    /** @param  array<string, string>  $options  value => label */
    public static function select(string $name, array $options): self
    {
        $field = new self('select', $name);
        $field->options = $options;

        return $field;
    }

    public static function date(string $name): self
    {
        return new self('date', $name);
    }

    public static function toggle(string $name): self
    {
        return new self('toggle', $name);
    }

    public static function belongsTo(string $relation, string $labelColumn = 'name'): self
    {
        $field = new self('belongs_to', $relation);
        $field->labelColumn = $labelColumn;

        return $field;
    }

    /** Read-only: shows the related row count on the list, never appears on the form. */
    public static function hasMany(string $relation): self
    {
        return new self('has_many', $relation);
    }

    /** A many-to-many relation picked with a multi-select and synced on save. */
    public static function tags(string $relation, string $labelColumn = 'name'): self
    {
        $field = new self('tags', $relation);
        $field->labelColumn = $labelColumn;

        return $field;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    public function sortable(bool $sortable = true): self
    {
        $this->sortable = $sortable;

        return $this;
    }

    public function searchable(bool $searchable = true): self
    {
        $this->searchable = $searchable;

        return $this;
    }

    /** @param  list<mixed>  $rules  extra validation rules, added after the type rules */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    public function hideOnList(): self
    {
        $this->onList = false;

        return $this;
    }

    public function hideOnForm(): self
    {
        $this->onForm = false;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    public function optionLimit(int $limit): self
    {
        $this->optionLimit = $limit;

        return $this;
    }

    /** Blade view for the list cell; receives `$model` and `$field`. */
    public function cellView(string $view): self
    {
        $this->cellView = $view;

        return $this;
    }

    /** Blade view for the form input; receives `$field` and the `data.*` key as `$key`. */
    public function inputView(string $view): self
    {
        $this->inputView = $view;

        return $this;
    }

    public function isRelation(): bool
    {
        return in_array($this->type, ['belongs_to', 'has_many', 'tags'], true);
    }
}
