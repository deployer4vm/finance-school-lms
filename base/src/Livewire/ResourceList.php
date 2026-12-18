<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use LogicException;
use VmEngine\Synapse\Contracts\ResourceAuthorizer;
use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\FieldDisplay;
use VmEngine\Synapse\Resources\Filter;
use VmEngine\Synapse\Resources\Resource;
use VmEngine\Synapse\Resources\ResourceQuery;
use VmEngine\Synapse\Resources\ResourceRegistry;
use VmEngine\Synapse\Traits\RemembersQueryParams;
use VmEngine\Synapse\Traits\WithSortablePagination;

/**
 * Generic list screen for any registered Resource: search, filters, sort, pagination, and
 * single/bulk delete by delete token. Extend it to customise a screen beyond the Resource hooks.
 */
class ResourceList extends Component
{
    use RemembersQueryParams;
    use WithPagination;
    use WithSortablePagination;

    #[Locked]
    public string $resourceKey = '';

    /** Route-name base such as "backend.shop.product", taken from the page route so no prefix is hardcoded. */
    #[Locked]
    public string $routeBase = '';

    #[Url]
    public string $q = '';

    /** @var array<string, mixed> */
    #[Url]
    public array $filters = [];

    /** @var list<string> delete tokens of the ticked rows; trusted only after validateDeleteTokens() */
    public array $selected = [];

    public function mount(string $resource): void
    {
        $this->resourceKey = $resource;
        $this->routeBase = Str::beforeLast((string) request()->route()?->getName(), '.');

        abort_unless($this->allows('view'), 403);

        $resourceDefinition = $this->resource();
        synav()->setActiveMenu($resourceDefinition::module().'.'.$resourceDefinition::key());
        $this->perPage = $resourceDefinition->perPage();
    }

    public function resource(): Resource
    {
        return app(ResourceRegistry::class)->get($this->resourceKey);
    }

    public function title(): string
    {
        return $this->resource()->pluralLabel();
    }

    public function updated(string $property): void
    {
        if ($property === 'selected' || str_starts_with($property, 'selected.')) {
            return;
        }

        $this->resetPage();
        $this->selected = [];
    }

    public function clearFilters(): void
    {
        $this->reset('q', 'filters');
        $this->forgetRememberedParams();
        $this->resetPage();
    }

    public function delete(string $token): void
    {
        $this->dispatch('synapse-confirmed');

        if (! $this->allows('delete')) {
            $this->notify('danger', __('You are not allowed to do that.'));

            return;
        }

        $id = $this->idFromToken($token);

        if ($id === null) {
            $this->notify('danger', __('Invalid delete token.'));

            return;
        }

        $this->destroy([$id]);
    }

    public function deleteSelected(): void
    {
        $this->dispatch('synapse-confirmed');

        if (! $this->allows('delete')) {
            $this->notify('danger', __('You are not allowed to do that.'));

            return;
        }

        $ids = $this->idsFromTokens($this->selected);

        if ($ids === null || $ids === []) {
            $this->notify('danger', __('Invalid delete token.'));

            return;
        }

        if ($this->destroy($ids)) {
            $this->selected = [];
        }
    }

    /**
     * Delete the records, all or nothing: one outside the resource's query() scope, or vetoed by
     * canDelete(), stops the whole batch.
     *
     * @param  list<string>  $ids
     */
    protected function destroy(array $ids): bool
    {
        $resource = $this->resource();
        $records = $resource->query($resource::model()::query())->whereKey($ids)->get();

        if ($records->count() !== count($ids)) {
            $this->notify('danger', __('This record cannot be deleted.'));

            return false;
        }

        foreach ($records as $record) {
            if (! $resource->canDelete($record) || ! $this->allows('delete', $record)) {
                $this->notify('danger', __('This record cannot be deleted.'));

                return false;
            }
        }

        $records->each(fn (Model $record) => $record->delete());
        $this->notify('success', __('Deleted.'));

        return true;
    }

    /**
     * The record id a delete token stands for, or null when the token is invalid. The registry
     * already refuses a model without WithDeleteToken; the guard means a resource registered some
     * other way can never fall back to raw ids.
     */
    protected function idFromToken(string $token): ?string
    {
        $model = $this->resource()::model();

        if (! method_exists($model, 'validateDeleteToken')) {
            throw new LogicException("{$model} must use WithDeleteToken to be deleted from a resource list.");
        }

        $id = $model::validateDeleteToken($token);

        return is_string($id) ? $id : null;
    }

    /**
     * The record ids of a bulk selection, or null when any token is invalid (all or nothing).
     *
     * @param  array<array-key, mixed>  $tokens
     * @return list<string>|null
     */
    protected function idsFromTokens(array $tokens): ?array
    {
        $model = $this->resource()::model();

        if (! method_exists($model, 'validateDeleteTokens')) {
            throw new LogicException("{$model} must use WithDeleteToken to be deleted from a resource list.");
        }

        $ids = $model::validateDeleteTokens($tokens);

        return is_array($ids) ? array_values(array_filter($ids, 'is_string')) : null;
    }

    /** @param  'view'|'create'|'update'|'delete'  $action */
    protected function allows(string $action, ?Model $record = null): bool
    {
        return app(ResourceAuthorizer::class)->allows($this->resource(), $action, $record);
    }

    protected function notify(string $variant, string $message): void
    {
        $this->dispatch('notify', variant: $variant, title: $variant === 'success' ? __('Success') : __('Error'), message: $message);
    }

    /** Text of one list cell. */
    public function cell(Field $field, Model $row): string
    {
        return FieldDisplay::for($field, $row);
    }

    /**
     * adv-select options for a filter; values are strings so JS `==` matching stays exact.
     *
     * @return list<array{value: string, label: string}>
     */
    public function filterOptions(Filter $filter): array
    {
        $options = [];

        foreach ($filter->options as $value => $label) {
            $options[] = ['value' => (string) $value, 'label' => $label];
        }

        return $options;
    }

    /** @return array<int, string> */
    protected function allowedSortFields(): array
    {
        return (new ResourceQuery($this->resource()))->allowedSortFields();
    }

    /** @return array<int, string> */
    protected function rememberedParams(): array
    {
        return ['q', 'filters', 'sortField', 'sortDirection'];
    }

    /** One session slot per resource: every resource shares this component class. */
    protected function rememberKey(): string
    {
        return 'synapse:query_params:resource:'.$this->resourceKey;
    }

    public function render(): View
    {
        $resource = $this->resource();

        return view('synapse::livewire.resource-list', [
            'resource' => $resource,
            'rows' => (new ResourceQuery($resource))
                ->builder($this->q, $this->filters, $this->sortField, $this->sortDirection)
                ->paginate($this->perPage),
            'columns' => array_values(array_filter($resource->fields(), fn (Field $field): bool => $field->onList)),
            'canCreate' => $this->allows('create'),
            'canUpdate' => $this->allows('update'),
            'canDelete' => $this->allows('delete'),
            'hasFilters' => $this->q !== '' || array_filter($this->filters, fn ($value) => $value !== null && $value !== '' && $value !== []) !== [],
        ]);
    }
}
