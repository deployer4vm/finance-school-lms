# Resources (declared CRUD screens)

A **Resource** is a PHP class that declares a model's CRUD screen once: fields, filters, permission and hooks. Synapse renders the list page and the create/edit page from it at runtime, adds a backend menu entry (which global search indexes too), and handles single and bulk delete with delete tokens. Nothing is generated per resource, so the declaration never drifts from the screen.

It is opt-in and additive: a module without a `resources` key in its `module.json` behaves exactly as before, and hand-written Livewire lists and forms keep working next to resources.

## Quick start

1. Generate the declaration class (directory modules):

   ```bash
   php artisan synapps:make synapse-resource shop Product
   # → synapps/modules/shop/src/Resources/ProductResource.php
   ```

   `synapse-resource` is a different type from `resource`, which makes a Laravel API resource.

2. Make sure the model uses `WithDeleteToken`. The registry refuses a resource whose model doesn't, because delete never takes a raw id:

   ```php
   class Product extends Model
   {
       use \VmEngine\Synapse\Traits\WithDeleteToken;
   }
   ```

3. List the class in `module.json`, together with the matching `acl` block:

   ```json
   {
       "resources": ["SynApps\\Modules\\Shop\\Resources\\ProductResource"],
       "acl": {
           "product": { "label": "__shop::acl.product", "create": 1, "read": 1, "update": 1, "delete": 1 }
       }
   }
   ```

4. Register the routes with one line in `routes/web.backend.php`:

   ```php
   use VmEngine\Synapse\Resources\ResourceRoutes;

   ResourceRoutes::register('shop');
   ```

5. Run `php artisan synapps:config`, then `php artisan synapps:module:validate shop`.

You now have three pages:

| Page | URL (under the module's backend prefix) | Route name (under the backend name prefix) |
|---|---|---|
| List | `product` | `shop.product.index` |
| Create | `product/create` | `shop.product.create` |
| Edit | `product/{record}/edit` | `shop.product.edit` |

`ResourceRoutes::register()` adds no prefix of its own: names, URLs and middleware come from the group synapps-auth wraps `web.backend.php` in, so the configurable backend prefix is never written anywhere. Link to the pages with `backend_route('shop.product.index')`.

## Declaring a resource

```php
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\Filter;
use VmEngine\Synapse\Resources\Resource;

class ProductResource extends Resource
{
    public static function model(): string
    {
        return Product::class;
    }

    public static function module(): string
    {
        return 'shop';
    }

    public function acl(): ?string
    {
        return 'shop.product';
    }

    public function fields(): array
    {
        return [
            Field::text('name')->required()->sortable()->searchable()->rules(['max:100']),
            Field::text('sku')->sortable()->searchable(),
            Field::number('price')->required()->sortable(),
            Field::select('status', ['draft' => 'Draft', 'live' => 'Live'])->sortable(),
            Field::toggle('active'),
            Field::date('released_at')->label('Released'),
            Field::belongsTo('category')->searchable(),
            Field::tags('tags'),
        ];
    }

    public function filters(): array
    {
        return [Filter::select('status', 'Status', ['draft' => 'Draft', 'live' => 'Live'])];
    }
}
```

The key (URL slug and route-name segment) comes from the class name: `ProductResource` becomes `product`. Override `key()`, `label()`, `pluralLabel()`, `icon()` (a Phosphor class) or `perPage()` when the defaults don't fit.

### Field types

| Constructor | Form input | List cell | Validation added |
|---|---|---|---|
| `Field::text($name)` | text field | value | `string` |
| `Field::textarea($name)` | textarea (hidden on the list) | value | `string` |
| `Field::number($name)` | number field | value | `numeric` |
| `Field::select($name, [value => label])` | adv-select | option label | `in:` the option values |
| `Field::date($name)` | synapse datepicker | `Y-m-d` | `date` |
| `Field::toggle($name)` | toggler | Yes / No | `boolean` |
| `Field::belongsTo($relation, $labelColumn = 'name')` | adv-select of related rows | related label | `exists:` the related table |
| `Field::tags($relation, $labelColumn = 'name')` | multi adv-select, synced on save | labels, comma-separated | `array` + `exists:` per item |
| `Field::hasMany($relation)` | never on the form | related row count | — |

For relation fields the name is the relation method on the model; the registry checks that it exists and is the right kind (`BelongsTo`, `BelongsToMany`, `HasMany`).

Modifiers: `label()`, `required()`, `sortable()`, `searchable()`, `rules([...])` (added after the type rule), `hideOnList()`, `hideOnForm()`, `default($value)`, `optionLimit($n)`, `cellView($view)`, `inputView($view)`.

Only declared form fields are validated and written. Anything else the browser sends in `data` is ignored. On create, an empty optional value is left out, so the database default applies.

### Filters

`Filter::select($name, $label, $options, $column = null)` filters a column. For anything else, pass a closure:

```php
Filter::select('stock', 'Stock', ['out' => 'Out of stock'])
    ->using(fn (Builder $query, mixed $value) => $query->where('quantity', '<=', 0));
```

Search runs over every `searchable()` column, and over the label column of a searchable `belongsTo`. `%`, `_` and `!` in the search term are matched literally. Sorting is allowed only on `sortable()` own columns; anything else falls back to `id`.

## Permissions

`acl()` returns the permission base: `module.feature`, or `module.feature.sub` for a sub-feature. The screens check:

| Action | Permission |
|---|---|
| open the list | `{acl}.read` |
| create | `{acl}.create` |
| edit | `{acl}.update` |
| delete (single and bulk) | `{acl}.delete` |

synapps-auth reads permissions from `module.json`, so the module must declare the matching `acl` block (see Quick start). `synapps:module:validate` warns when it is missing, and when `acl()` doesn't start with the module id.

Checks go through the `VmEngine\Synapse\Contracts\ResourceAuthorizer` contract. The package default (`FailClosedResourceAuthorizer`) **denies** every action of a resource that declares an `acl()` until an auth package binds a real authorizer. A resource whose `acl()` returns `null` is open to anyone who can reach its routes; the validator notes that.

```php
$this->app->bind(ResourceAuthorizer::class, MyAuthorizer::class);
```

## Hooks and view slots

Override these on the resource class:

| Hook | Use |
|---|---|
| `query(Builder $query): Builder` | scope the resource (tenant, ownership, soft states). Applied to the list, the edit page (an id outside the scope returns 404), single and bulk delete, and to the belongsTo/tags options and validation of every resource that relates to this model |
| `beforeSave(Model $record, array $data): array` | adjust validated data before saving |
| `afterSave(Model $record): void` | runs after the record and its tags are saved |
| `canDelete(Model $record): bool` | veto deleting a record (a vetoed record stops a bulk delete) |
| `rowActions(Model $record): array` | extra row links: `[['label' => ..., 'url' => ...]]` |

A field can render through your own Blade view. A `cellView` receives `$model` and `$field`; an `inputView` receives `$field` and `$key` (the `data.*` wire:model path).

To change a screen more deeply, extend the class-based components `VmEngine\Synapse\Livewire\ResourceList` / `ResourceForm`.

## What gets merged at boot

For every registered resource, Synapse adds a backend menu entry under the module's menu (`synapps.nav.backend.{module}.sub.{key}`) when that key isn't already there, and creates the module menu if the module has none. The entry's `acl` is the resource's `acl()`. An open resource gets no `acl` key at all, because the sidebar would treat an empty string as a permission and hide the item. Anything `module.json` already declares under the same key wins.

The list and form pages mark that menu entry active (`synav()->setActiveMenu('{module}.{key}')`), as hand-written pages do.

Global search needs nothing extra: `php artisan synapps:searchable-setup` indexes every backend menu item, so each resource page gets one search entry with the same permission as its menu entry.

A resource that fails validation throws on a web request, but only logs a warning in the console, so artisan stays usable to fix it.

## Testing a resource

`VmEngine\Synapse\Resources\Testing\TestsResource` proves the permission gate, create, list, forged-token rejection and delete paths in one call:

```php
use VmEngine\Synapse\Resources\Testing\TestsResource;

uses(TestsResource::class);

it('manages products', function () {
    $this->assertResourceBehaves(ProductResource::class, [
        'create' => ['name' => 'Widget', 'price' => 5],
        'label' => 'Widget',
    ]);
});
```

`authorizeAllResourceActions(bool $allow = true)` binds an allow-all (or deny-all) authorizer for your own tests.

## Limits

- `belongsTo` and `tags` options load up to `optionLimit` rows (default 500). Raise it, or use an `inputView` with a remote adv-select for large tables.
- `hasMany` is read-only (a count on the list).
- Global search indexes one entry per resource page, not each record.
