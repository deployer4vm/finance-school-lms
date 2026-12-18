# synapps-fallback

Database-driven dynamic fallback routing for the [Laravel Synapse](https://github.com/vm-engine/synapse) modular architecture.

Any module registers its dynamic slugs into a single `fallback_routes` table. A catch-all route resolves them at runtime via one DB lookup — no `route:clear` needed when slugs are added or removed.

---

## Requirements

- PHP 8.2+
- Laravel 12.x
- Livewire (transitive via `vm-engine/synapse`, currently ^4.0)
- `vm-engine/synapse` ^3.0 (admin views use `<x-synapse-adv-select>` and the CSP-safe Alpine build)
- `vm-engine/synapps-auth` (dev-role check on the admin UI only)

---

## Installation

**1. Add the VCS repository to your main `composer.json`** — this is a private package, not published on Packagist, so Composer needs to be told where to fetch it from **before** you require it:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "ssh://git@repo.4visionmedia.com:40288/vm-engine/synapps-fallback.git"
        }
    ],
    "require": {
        "vm-engine/synapps-fallback": "^2.0"
    }
}
```

**2. Install:**

```bash
composer update vm-engine/synapps-fallback
```

**3. Discover the module:**

```bash
php artisan synapps:discover
```

**4. Run migrations:**

```bash
php artisan migrate
```

Laravel auto-discovery registers the service provider automatically.

---

## Usage

### Registering a Fallback Route

Call `Fallback::register()` whenever a dynamic slug is created — for example, when a CMS page is published:

```php
use VmEngine\SynFallback\Facades\Fallback;

Fallback::register(
    slug: $page->slug,        // URL path without leading slash
    handler: CmsPage::class,  // Livewire FQCN, alias, controller, or view name
    module: 'cms',            // Owning module ID
    params: ['page_id' => $page->id],  // Optional: injected as route parameters
    handlerType: 'livewire',  // 'livewire' (default), 'controller', or 'view'
);
```

`register()` uses `updateOrCreate` — safe to call multiple times with the same slug.

### Removing a Fallback Route

```php
Fallback::forget($page->slug);  // Returns true if deleted, false if not found
```

### Checking If a Slug Is Taken

```php
if (Fallback::exists('about-us')) {
    // slug is already registered
}
```

### Bulk Registration

```php
Fallback::registerMany([
    ['slug' => 'about',   'handler' => CmsPage::class, 'module' => 'cms', 'params' => ['page_id' => 1]],
    ['slug' => 'contact', 'handler' => CmsPage::class, 'module' => 'cms', 'params' => ['page_id' => 2]],
]);
```

---

## Handler Types

| `handler_type` | `handler` example | How it renders |
|---|---|---|
| `livewire` | `App\Livewire\CmsPage::class` | Full-page Livewire component (with `#[Layout]`) |
| `livewire` | `'cms::page'` | Livewire alias — supports Volt/SFC components |
| `controller` | `App\Http\Controllers\CmsController` | Invokable controller |
| `controller` | `App\Http\Controllers\CmsController@show` | Controller method |
| `view` | `'cms::livewire.page'` | `view($handler, $params)` response |

For `livewire`, the middleware delegates to `Livewire\Mechanisms\HandleRouting\LivewirePageController@__invoke` — mirroring exactly how `Route::livewire()` registers a route — with the component FQCN/alias stored on the route action's `livewire_component` key rather than passed as `uses`. You don't need to know this to use `Fallback::register()`, but it matters if you're inspecting `$route->getAction()` yourself or writing a similar middleware.

---

## Configuration

Publish the config to customise the cache TTL:

```bash
php artisan vendor:publish --tag=synfallback-config
```

`config/synfallback.php`:

```php
return [
    'cache_ttl' => 60,  // Seconds. Set to 0 to disable caching.
];
```

---

## Multilanguage URLs

Driven by the existing Synapse config — no extra keys:

| Config | Role |
|---|---|
| `synapps.apps.multi_language` | `false` → behaviour unchanged. `true` → locale-prefixed URLs |
| `synapps.apps.enabled_languages` | Valid URL prefixes, e.g. `['en', 'id']` |
| `app.locale` | Default locale for redirects |

With multi-language on:

| Request | Result |
|---|---|
| `/id/about-us` | Resolves slug `about-us`, sets `app()->setLocale('id')` and `DbLang` to `id` |
| `/about-us?x=1` | `301` → `/en/about-us?x=1` (only if `about-us` is a registered active slug) |
| `/fr/about-us` (`fr` not enabled) | Looked up as literal slug `fr/about-us` → normally `404` |
| `/apps/...` (backend prefix) | Never prefixed or redirected |

Slugs are registered **without** a locale — one row serves every language. The cache key is the unprefixed slug.

Livewire updates keep the page locale: `SetFallbackLocale` runs on the catch-all route and is registered as Livewire persistent middleware.

### Building links

Never hand-build `'/'.$slug` links — use:

```php
Fallback::url('about-us');        // /id/about-us (current locale), or /about-us when multi-language is off
Fallback::url('about-us', 'en');  // /en/about-us
```

Known limit: a bare `/en` has no slug and only resolves if something registers the empty slug.

---

## Caching

Each slug lookup is cached under `synfallback:slug:{slug}` as a plain array (`handler_type`, `handler`, `params`) — not the hydrated `FallbackRoute` model — since v1.0.4, keeping the cache payload small and avoiding an Eloquent rehydration on every cache hit. The cache is automatically invalidated by `Fallback::register()` and `Fallback::forget()`. Set `cache_ttl` to `0` to disable caching entirely (useful for development).

> **Upgrading from before v1.0.4:** run `php artisan cache:clear` once to purge any existing `synfallback:slug:*` entries serialized in the old model format. Entries that expire naturally (TTL) self-heal without any action.

---

## Admin UI

The package ships a backend admin interface accessible at `/admin/fallback/`.

**Access is restricted to the dev role only.**

Features:
- List all registered fallback routes with search and filters
- Create and edit routes (slug, handler, handler type, module, params JSON, active toggle)
- Toggle active status inline
- Delete with confirmation dialog

---

## Artisan Command

```bash
# List all registered fallback routes
php artisan synfallback:list

# Filter by module
php artisan synfallback:list --module=cms

# Show only active routes
php artisan synfallback:list --active
```

Example output:

```
+-------------+-----------------------------------------+--------------+---------+--------+
| Slug        | Handler                                 | Type         | Module  | Active |
+-------------+-----------------------------------------+--------------+---------+--------+
| about       | App\Livewire\CmsPage                    | livewire     | cms     | ✓      |
| contact     | App\Livewire\CmsPage                    | livewire     | cms     | ✓      |
| products    | App\Http\Controllers\ProductController  | controller   | shop    | ✓      |
| old-news    | App\Livewire\CmsPage                    | livewire     | cms     | ✗      |
+-------------+-----------------------------------------+--------------+---------+--------+
4 routes (3 active, 1 inactive)
```

---

## How It Works

`SynFallbackServiceProvider::boot()` uses `$this->app->booted()` to register a single catch-all route **after** all explicit module routes:

```php
Route::get('/{path}', fn() => abort(404))
    ->where('path', '.*')
    ->middleware(['web', FallbackRoutingMiddleware::class])
    ->name('synfallback.dispatch');
```

On each request, `FallbackRoutingMiddleware` performs one DB lookup (cached). If a matching active slug is found, the route action is swapped before Laravel calls `$route->run()` — so Livewire, controllers, and views all work exactly as if the route was declared statically.

Explicit module routes always win because the catch-all is registered last.

---

## License

MIT
