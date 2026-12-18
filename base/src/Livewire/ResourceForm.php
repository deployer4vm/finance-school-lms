<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Livewire;

use Closure;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use VmEngine\Synapse\Contracts\ResourceAuthorizer;
use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\Resource;
use VmEngine\Synapse\Resources\ResourceRegistry;
use VmEngine\Synapse\Traits\WithReturnUrl;

/**
 * Generic create/edit page for any registered Resource. Form state lives in `data`, keyed by
 * field name; only declared form fields are ever validated and written to the model.
 */
class ResourceForm extends Component
{
    use WithReturnUrl;

    /** Forms with more fields than this get the sticky action bar instead of inline buttons. */
    protected const INLINE_BUTTON_LIMIT = 8;

    #[Locked]
    public string $resourceKey = '';

    #[Locked]
    public ?string $recordId = null;

    /** Route-name base such as "backend.shop.product", taken from the page route so no prefix is hardcoded. */
    #[Locked]
    public string $routeBase = '';

    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(string $resource, ?string $record = null): void
    {
        $this->resourceKey = $resource;
        $this->recordId = $record;
        $this->routeBase = Str::beforeLast((string) request()->route()?->getName(), '.');

        $model = $this->record();
        abort_unless($this->allows($model === null ? 'create' : 'update', $model), 403);

        $resourceDefinition = $this->resource();
        synav()->setActiveMenu($resourceDefinition::module().'.'.$resourceDefinition::key());

        foreach ($this->formFields() as $field) {
            $this->data[$field->name] = $model === null ? $this->defaultFor($field) : $this->valueFor($field, $model);
        }
    }

    public function resource(): Resource
    {
        return app(ResourceRegistry::class)->get($this->resourceKey);
    }

    public function title(): string
    {
        return ($this->recordId === null ? __('Create') : __('Edit')).' '.$this->resource()->label();
    }

    public function save(): void
    {
        $model = $this->record();
        abort_unless($this->allows($model === null ? 'create' : 'update', $model), 403);

        /** @var array<string, mixed> $validated */
        $validated = $this->validate($this->rules())['data'] ?? [];
        $resource = $this->resource();
        $creating = $model === null;
        $modelClass = $resource::model();
        $model ??= new $modelClass;
        $validated = $resource->beforeSave($model, $validated);

        DB::transaction(function () use ($model, $validated, $creating): void {
            $model->forceFill($this->columnValues($validated, $creating))->save();

            foreach ($this->formFields() as $field) {
                if ($field->type === 'tags' && array_key_exists($field->name, $validated)) {
                    $this->manyToMany($model, $field)->sync((array) ($validated[$field->name] ?? []));
                }
            }
        });

        $resource->afterSave($model);
        $this->dispatch('notify', variant: 'success', title: __('Success'), message: __('Saved.'));

        if (Route::has($this->routeBase.'.index')) {
            $this->redirectBack($this->routeBase.'.index');
        }
    }

    /**
     * Inputs the view renders: the field, its `data.*` key and the input id x-synapse-field uses.
     *
     * @return list<array{field: Field, key: string, id: string}>
     */
    public function inputs(): array
    {
        return array_map(fn (Field $field): array => [
            'field' => $field,
            'key' => 'data.'.$field->name,
            'id' => 'f-data-'.$field->name,
        ], $this->formFields());
    }

    /**
     * adv-select options for a select, belongsTo or tags field; values are strings for exact JS matching.
     *
     * @return list<array{value: string, label: string}>
     */
    public function optionsFor(Field $field): array
    {
        if ($field->type === 'select') {
            $options = [];

            foreach ($field->options as $value => $label) {
                $options[] = ['value' => (string) $value, 'label' => $label];
            }

            return $options;
        }

        $related = $this->relation($field)->getRelated();
        $rows = $this->relatedQuery($field)
            ->orderBy($field->labelColumn)
            ->limit($field->optionLimit)
            ->get([$related->getKeyName(), $field->labelColumn]);

        $options = [];

        foreach ($rows as $option) {
            $options[] = [
                'value' => (string) $option->getKey(),
                'label' => (string) $option->getAttribute($field->labelColumn),
            ];
        }

        return $options;
    }

    public function indexUrl(): ?string
    {
        return Route::has($this->routeBase.'.index') ? route($this->routeBase.'.index') : null;
    }

    public function usesActionBar(): bool
    {
        return count($this->formFields()) > self::INLINE_BUTTON_LIMIT;
    }

    /** @return list<Field> */
    protected function formFields(): array
    {
        return array_values(array_filter($this->resource()->fields(), fn (Field $field): bool => $field->onForm));
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        $rules = [];

        foreach ($this->formFields() as $field) {
            $key = 'data.'.$field->name;
            $presence = $field->required ? 'required' : 'nullable';

            if ($field->type === 'tags') {
                $rules[$key] = [$presence, 'array', ...$field->rules];
                $rules[$key.'.*'] = [$this->existsInRelatedScope($field)];

                continue;
            }

            $rules[$key] = [$presence, ...$this->typeRules($field), ...$field->rules];
        }

        return $rules;
    }

    /** @return list<mixed> */
    private function typeRules(Field $field): array
    {
        if ($field->type === 'belongs_to') {
            return [$this->existsInRelatedScope($field)];
        }

        return match ($field->type) {
            'text', 'textarea' => ['string'],
            'number' => ['numeric'],
            'date' => ['date'],
            'toggle' => ['boolean'],
            'select' => [Rule::in(array_map('strval', array_keys($field->options)))],
            default => [],
        };
    }

    /**
     * The related model's query, scoped by the query() hook of the resource registered for that
     * model (if any): a tenant- or owner-scoped related resource must not leak, or accept, rows the
     * user cannot see on its own list.
     *
     * @return Builder<Model>
     */
    private function relatedQuery(Field $field): Builder
    {
        $related = $this->relation($field)->getRelated();
        $query = $related->newQuery();

        foreach (app(ResourceRegistry::class)->all() as $resource) {
            if ($resource::model() === $related::class) {
                return $resource->query($query);
            }
        }

        return $query;
    }

    /** Validation: the picked id must exist inside the related scope (see relatedQuery()). */
    private function existsInRelatedScope(Field $field): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($field): void {
            if (! is_scalar($value) || ! $this->relatedQuery($field)->whereKey($value)->exists()) {
                $fail('validation.exists')->translate();
            }
        };
    }

    /**
     * Column => value for the declared, non-relation-table fields. On create, empty values are left
     * out so the database defaults apply.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function columnValues(array $validated, bool $creating): array
    {
        $values = [];

        foreach ($this->formFields() as $field) {
            if ($field->type === 'tags' || ! array_key_exists($field->name, $validated)) {
                continue;
            }

            $value = $validated[$field->name] === '' ? null : $validated[$field->name];

            if ($creating && $value === null) {
                continue;
            }

            $column = $field->type === 'belongs_to' ? $this->belongsTo($field)->getForeignKeyName() : $field->name;
            $values[$column] = $field->type === 'toggle' ? (bool) $value : $value;
        }

        return $values;
    }

    private function defaultFor(Field $field): mixed
    {
        return match ($field->type) {
            'toggle' => (bool) ($field->default ?? false),
            'tags' => (array) ($field->default ?? []),
            default => $field->default,
        };
    }

    private function valueFor(Field $field, Model $model): mixed
    {
        return match ($field->type) {
            'belongs_to' => $this->stringOrNull($model->getAttribute($this->belongsTo($field)->getForeignKeyName())),
            'tags' => $this->manyToMany($model, $field)->pluck($this->manyToMany($model, $field)->getRelated()->getQualifiedKeyName())
                ->map(fn (mixed $id): string => (string) $id)->all(),
            'date' => ($date = $model->getAttribute($field->name)) instanceof DateTimeInterface ? $date->format('Y-m-d') : $date,
            'toggle' => (bool) $model->getAttribute($field->name),
            default => $model->getAttribute($field->name),
        };
    }

    private function stringOrNull(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    /** @return BelongsTo<Model, Model>|BelongsToMany<Model, Model> */
    private function relation(Field $field): BelongsTo|BelongsToMany
    {
        return $field->type === 'belongs_to' ? $this->belongsTo($field) : $this->manyToMany(null, $field);
    }

    /** @return BelongsTo<Model, Model> */
    private function belongsTo(Field $field): BelongsTo
    {
        $modelClass = $this->resource()::model();

        /** @var BelongsTo<Model, Model> */
        return (new $modelClass)->{$field->name}();
    }

    /** @return BelongsToMany<Model, Model> */
    private function manyToMany(?Model $model, Field $field): BelongsToMany
    {
        $modelClass = $this->resource()::model();

        /** @var BelongsToMany<Model, Model> */
        return ($model ?? new $modelClass)->{$field->name}();
    }

    protected function record(): ?Model
    {
        if ($this->recordId === null) {
            return null;
        }

        // Through the query() hook: a record the list would not show (other tenant, other owner)
        // must 404 here too, whatever id is put in the URL.
        $resource = $this->resource();

        return $resource->query($resource::model()::query())->findOrFail($this->recordId);
    }

    /** @param  'view'|'create'|'update'|'delete'  $action */
    protected function allows(string $action, ?Model $record = null): bool
    {
        return app(ResourceAuthorizer::class)->allows($this->resource(), $action, $record);
    }

    public function render(): View
    {
        return view('synapse::livewire.resource-form', [
            'resource' => $this->resource(),
            'editing' => $this->recordId !== null,
        ]);
    }
}
