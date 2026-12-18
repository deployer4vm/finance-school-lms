# CLAUDE.md

# Import personal global standards
@~/.claude/CLAUDE.md

---

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is the **synapps-fallback** package — a database-driven dynamic fallback routing registry for the Laravel Synapse modular architecture. Any module registers its dynamic slugs into the `fallback_routes` table; a single catch-all route resolves them at runtime via one DB lookup, with no `route:clear` needed when slugs change.

**Package Name:** `vm-engine/synapps-fallback`
**Type:** `synapse-module` (Composer package)
**Module ID:** `fallback`
**Namespace:** `VmEngine\SynFallback\`
**URL Prefix:** `fallback` (backend admin at `/admin/fallback/`)
**Access:** Dev role only (`has-role:dev`)

---

## How It Works

### Runtime Flow

```
GET /some-slug
  → no explicit route matches
  → hits catch-all: Route::get('/{path}', fn() => abort(404))
  → FallbackRoutingMiddleware runs:
      SELECT * FROM fallback_routes WHERE slug = 'some-slug' AND is_active = 1
      → found → swaps route action to registered handler
      → $next($request) → route runs handler
      → 200 OK

GET /unknown
  → catch-all hits FallbackRoutingMiddleware
  → slug not found → abort(404)
```

### Why Explicit Routes Always Win

`SynFallbackServiceProvider::boot()` uses `$this->app->booted()` to register the catch-all **after** `SynapseRouteServiceProvider` has registered all explicit module routes. Explicit routes always take priority.

### Handler Types

| `handler_type` | `handler` value | Rendering |
|---|---|---|
| `livewire` | `App\Livewire\CmsPage::class` | Route action swap → Livewire full-page |
| `livewire` | `'cms::page'` (alias) | Route action swap → Livewire alias (Volt/SFC) |
| `controller` | `App\Http\Controllers\Ctrl` | Route action swap → invokable controller |
| `controller` | `App\Http\Controllers\Ctrl@show` | Route action swap → controller method |
| `view` | `'cms::livewire.page'` | `view($handler, $params)` closure |

**`livewire` handler resolution (since v1.0.1):** the action swap sets `uses` **and** `controller` to `LivewirePageController::class.'@__invoke'` and stores the component FQCN/alias on the action's `livewire_component` key — mirroring exactly what `Route::livewire()` does internally, rather than passing the component class as `uses` directly (which doesn't work; Livewire resolves the component from `livewire_component`, not from the route action callable).

---

## API (Consumer Module Usage)

```php
use VmEngine\SynFallback\Facades\Fallback;

// Register / update a slug (safe to call multiple times — updateOrCreate):
Fallback::register(
    slug: 'about-us',
    handler: CmsPageComponent::class,
    module: 'cms',
    params: ['page_id' => 5],
    handlerType: 'livewire',  // default
);

// Remove a slug (returns bool):
Fallback::forget('about-us');

// Check if slug is already taken:
Fallback::exists('about-us');

// Bulk register:
Fallback::registerMany([
    ['slug' => 'about',   'handler' => CmsPageComponent::class, 'module' => 'cms', 'params' => ['page_id' => 1]],
    ['slug' => 'contact', 'handler' => CmsPageComponent::class, 'module' => 'cms', 'params' => ['page_id' => 2]],
]);
```

---

## Caching

`FallbackRoutingMiddleware` uses `Cache::remember("synfallback:slug:{$path}", $ttl, ...)` per request. Since v1.0.4, the cached value is a plain array shape (`handler_type`, `handler`, `params` — see `lookup()`'s return type), not the hydrated `FallbackRoute` model — smaller payload, no Eloquent rehydration on cache hits. Cache is automatically invalidated by `FallbackService::clearCache()` on every `register()` and `forget()` mutation.

> Upgrading from pre-v1.0.4: run `php artisan cache:clear` once to purge stale model-shaped cache entries; TTL-expired entries self-heal without action.

Configure TTL in `config/synfallback.php` (publish to override):
```php
return ['cache_ttl' => 60];  // seconds; 0 = disable caching
```

---

## Architecture

### Namespace Structure

- **Application:** `VmEngine\SynFallback\` → `src/`

Defined in `composer.json` autoload PSR-4.

### Service Provider

`SynFallbackServiceProvider`:
- `register()` — binds `'synfallback'` singleton → `FallbackService`, merges config
- `boot()` — loads migrations, views (`fallback` namespace), translations (`fallback` namespace), registers Livewire components, registers `FallbackListCommand`
- `boot() → app->booted()` — registers the catch-all route **last**

### Livewire Component Registration

Components are manually registered in `SynFallbackServiceProvider::boot()`:

```php
Livewire::component('fallback-route-list', FallbackRouteList::class);
Livewire::component('fallback-route-form', FallbackRouteForm::class);
```

When adding a new component, register it here.

### ACL

The admin UI is **not** permission-gated via `can-access` — it uses `has-role:dev` middleware directly. Only the dev role (level 0) can access the backend pages. The `acl: "fallback.any"` in `module.json` controls nav visibility (dev bypasses all ACL checks, so the menu only appears for dev users).

### Route Files

- `routes/web.php` — Empty file, **required** for Synapse compatibility (SynapseRouteServiceProvider iterates all modules and expects this file to exist)
- `routes/web.backend.php` — Backend admin routes, both protected with `has-role:dev`

---

## Key Files

```
packages/synapps-fallback/
├── module.json                                         # Module config, nav (single item), ACL
├── config/synfallback.php                              # Publishable: cache_ttl
├── database/migrations/
│   └── 2025_01_01_000001_create_fallback_routes_table.php
├── src/
│   ├── SynFallbackServiceProvider.php                  # Catch-all route registration
│   ├── FallbackService.php                             # register/forget/exists/registerMany
│   ├── Facades/Fallback.php                            # Facade → 'synfallback'
│   ├── Models/FallbackRoute.php                        # Eloquent model (WithDeleteToken)
│   ├── Http/Middleware/FallbackRoutingMiddleware.php   # DB lookup + route action swap
│   ├── Console/Commands/FallbackListCommand.php        # synfallback:list
│   └── Livewire/Backend/
│       ├── FallbackRouteList.php                       # #[Url] q/filterModule/filterActive
│       └── FallbackRouteForm.php                       # Create/edit with inline validation
├── resources/views/livewire/backend/
│   ├── fallback-route-list.blade.php
│   └── fallback-route-form.blade.php
├── lang/en/
│   ├── labels.php
│   ├── menu.php
│   └── acl.php
├── routes/
│   ├── web.php                                         # Empty — required by Synapse
│   └── web.backend.php                                 # has-role:dev on both routes
└── tests/
    ├── Unit/FallbackServiceTest.php                    # 11 tests
    ├── Feature/FallbackRoutingTest.php                 # 14 tests
    ├── Feature/FallbackListCommandTest.php             # 5 tests
    └── Feature/Backend/
        ├── FallbackRouteListTest.php                   # 6 tests
        └── FallbackRouteFormTest.php                   # 9 tests
```

---

## Development Commands

**Testing (from main Laravel project root):**
```bash
# Full package test suite
./vendor/bin/pest packages/synapps-fallback/tests/

# Specific test suite
./vendor/bin/pest packages/synapps-fallback/tests/Unit/
./vendor/bin/pest packages/synapps-fallback/tests/Feature/
./vendor/bin/pest packages/synapps-fallback/tests/Feature/Backend/

# Filter by name
./vendor/bin/pest --filter="FallbackService"
```

**Code Quality (from main Laravel project root):**
```bash
# PHPStan (run BEFORE Pint)
./vendor/bin/phpstan analyse -c packages/synapps-fallback/phpstan.neon --memory-limit=1G   # level 7, no ignores

# Pint formatting
./vendor/bin/pint packages/synapps-fallback/
```

**Artisan:**
```bash
php artisan synfallback:list              # List all registered routes
php artisan synfallback:list --module=cms # Filter by module
php artisan synfallback:list --active     # Show only active routes
```

---

## Testing Notes

- All tests use `uses(RefreshDatabase::class)`
- **Backend tests** create a dev role (level 0) user — access is gated by `has-role:dev`, not permissions:
  ```php
  $this->devRole = Role::factory()->create(['name' => 'Developer', 'slug' => 'dev', 'level' => 0]);
  $this->user = User::factory()->create();
  $this->user->roles()->attach($this->devRole);
  ```
- **Routing tests** use `view('home::welcome')` as a real view for HTTP-level 200 assertions; middleware unit tests use direct instantiation with a fake route object
- **Cache tests** use `Cache::spy()` / `Cache::shouldReceive()` to assert cache hit/miss behaviour

---

## Known Behaviours

- **Explicit routes always win** — catch-all registered last via `app()->booted()`
- **`routes/web.php` must exist** (even if empty) — Synapse's `SynapseRouteServiceProvider` requires it for every module in `module_path.general`
- **`updateOrCreate` on slug** — calling `register()` with an existing slug updates it; no duplicate error
- **Cache key format** — `synfallback:slug:{slug}` — cleared on every mutation via `FallbackService`
- **Multilanguage URLs** — when `synapps.apps.multi_language` is on, `/{locale}/{slug}` resolves `{slug}` (locale ∈ `synapps.apps.enabled_languages`); unprefixed registered slugs 301 to `/{app.locale}/{slug}`; backend-prefix paths are skipped. `SetFallbackLocale` (catch-all + Livewire persistent middleware) sets app/DbLang locale. Consumers build links with `Fallback::url()`. Tests that hit unprefixed slugs must pin `multi_language => false` — this host app runs with it on.
- **Stale route cache** — if the catch-all does not appear, run `php artisan route:clear` (can happen after first install before cache was cleared)
