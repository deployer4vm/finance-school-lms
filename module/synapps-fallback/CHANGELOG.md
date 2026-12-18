# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.1.0] - 2026-11-13

### Changed
- Requires vm-engine/synapse ^3.10: backend pages render `<x-synapse-breadcrumbs>` instead of including the deprecated `layouts.partials.breadcrumbs`.
- Icons use Phosphor (`ph ph-*`) instead of Font Awesome, including the `module.json` menu icons; spinners are `ph ph-spinner syn-spin`. Synapse 3.10 deprecates Font Awesome.

## [2.0.1] - 2026-11-03

### Fixed
- The backend fallback-route form and list views no longer `@include('synapps::components.layouts.partials.loader')`. That partial has been dropped from Synapse's layout stubs, so on a host whose layout resources no longer ship it the include raised `View [synapps::components.layouts.partials.loader] not found` and took the whole page down.

## [2.0.0] - 2026-10-06

**Breaking:**
- Requires `vm-engine/synapse` ^3.0 and `vm-engine/synapps-auth` ^3.0 (auth was `@dev`). Stay on 1.x (`v1` branch) for Synapse 2.x.
- `FallbackRouteList::$limit` is now `$perPage` — update subclasses, `wire:model`s or links that set `limit`.
- With `synapps.apps.multi_language` on, unprefixed fallback slugs now `301` to `/{app.locale}/...` and `/` `302`s to `/{app.locale}`. Sites with multi-language off are unaffected.

### Added
- **Locale home + root redirect** — with multi-language on, a bare locale prefix (`/id`) now serves the site home (whatever route answers `/`) in that language instead of 404ing, and `/` redirects (302, query string kept) to `/{app.locale}` — only when that locale is enabled. New `RedirectRootToDefaultLocale` middleware on the `web` group (acts on GET/HEAD `/` only); `FallbackRoutingMiddleware` resolves the home route skipping its own catch-all. 302 rather than 301 so browsers don't cache a root redirect that would break if multi-language is turned off.
- **Multilanguage URLs** — when `synapps.apps.multi_language` is on, fallback slugs are served under an enabled-locale prefix (`/id/about-us`), setting `app()->setLocale()` and `DbLang`. Unprefixed registered slugs `301` to `/{app.locale}/...` (query string kept); backend-prefix paths are never redirected, and no redirect is issued if `app.locale` itself isn't an enabled language (misconfig guard). New `SetFallbackLocale` middleware on the catch-all route, registered as Livewire persistent middleware so `/livewire/update` keeps the page locale. New `Fallback::url($slug, ?$locale)`, `Fallback::splitLocale($path)`, `Fallback::isMultiLanguage()`. Single-language installs are unaffected.

### Changed
- **Requires `vm-engine/synapse` ^3.0** (was `^2.2|^3.0`) — the admin views need synapse 3.0's adv-select and CSP-safe Alpine build.
- **PHPStan config trimmed to zero ignores** — the blanket `ignoreErrors` patterns and empty baseline are gone; `src/` passes level 7 without them under current Larastan.
- **Added a `phpstan.neon` gate and fixed the remaining type issues** — a package-level PHPStan config (level 7 + Larastan + scoped ignores + empty baseline) mirroring `synapps-auth` now keeps `src/` at zero reported errors. Fixes: generic `@property array<string, mixed>|null $params` and `@use HasFactory<Factory<FallbackRoute>>` on `FallbackRoute`; generic `@method` signatures on the `Fallback` facade; `@param array<string, mixed>` on `FallbackService::register()`; `view-string` annotation for the middleware `view` branch's DB-driven handler name; typed `routeList()` (`LengthAwarePaginator<int, FallbackRoute>`) and `modules()` (`array<int, array{value: string, label: string}>`) returns.
- **Renamed `FallbackRouteList::$limit` to `$perPage`** and adopted `<x-synapse-per-page-selector>` in place of the hand-rolled per-page `<select>`. Page-size options now standardize to the shared component's fixed 10/15/25/50 (was 10/25/50/100 — "15" is newly available, "100" is gone). `$limit` was not URL-bound, so no bookmark impact. See `.claude/plans/2026-09-16-per-page-selector-unification.md`.
- **Semantic CSS migration across both Blade views** (`fallback-route-list`, `fallback-route-form`) — inline Tailwind utility soup replaced with `<x-synapse-panel>`, `<x-synapse-search-box>`, and `<x-synapse-badge>` wherever the markup matched, plus `vm-engine/synapse`'s `.syn-toggler-*`/`.syn-panel-body` semantic classes elsewhere. No visual redesign. See `.claude/plans/2026-09-16-synapps-fallback-semantic-css.md`.
- Widened `vm-engine/synapse` dependency constraint to `^2.2|^3.0` for Synapse 3.0 compatibility.
- Migrated `fallback-route-list.blade.php`/`fallback-route-form.blade.php` off the removed `<x-synapse-select>` component to `<x-synapse-adv-select>` (the old component was removed from `vm-engine/synapse` v3.0). `FallbackRouteList::modules()` and `FallbackRouteForm::render()`'s `handlerTypes` view data reshaped to the value/label array format the new component requires.

### Fixed
- "Add Route" toolbar button was shorter than the search box (extra wrapper div).

## [1.0.5] - 2026-07-22

### Changed
- Removed the stale hardcoded `"version"` field from `composer.json` so Composer derives the version from git tags, consistent with the other Synapse packages.
- `module.json` now declares `is_package: true` and an explicit `load_priority: 99`.

### Documentation
- `CLAUDE.md`/`README.md` corrected dependency versions (PHP 8.2+, Livewire transitive via `vm-engine/synapse` ^4.0), the VCS-repository installation snippet, and documented the `livewire` handler-resolution mechanism (`LivewirePageController@__invoke` + `livewire_component` action key) and the v1.0.4 array-shaped cache payload with its upgrade note.

## [1.0.4] - 2026-04-20

### Changed

- `FallbackRoutingMiddleware` now caches a plain array (`handler_type`, `handler`, `params`) instead of the hydrated `FallbackRoute` model — smaller cache payload, no Eloquent rehydration on cache hits, and cleaner separation between storage and runtime dispatch
- Extracted the DB lookup into a private `lookup()` method with a typed array-shape return for PHPStan

### Notes

- Upgrading: flush the application cache once (`php artisan cache:clear`) so existing `synfallback:slug:*` entries (serialized models) are purged. Fresh requests repopulate the cache with the new array format. TTL-expired entries auto-heal without manual action.

## [1.0.3] - 2026-04-07

### Added

- Indonesian (`id`) translations for `labels.php`, `menu.php`, and `acl.php`

## [1.0.2] - 2026-04-06

### Fixed

- Made the `fallback_routes` migration idempotent via a `Schema::hasTable()` guard — safe to re-run in stacked test suites and multi-tenant setups
- Corrected import ordering in `FallbackRoutingTest` to satisfy Pint

## [1.0.1] - 2026-04-04

### Fixed

- Fixed `livewire` handler type in `FallbackRoutingMiddleware` to properly delegate to `LivewirePageController@__invoke`, mirroring how `Route::livewire()` works; the component FQCN or alias is stored in `livewire_component` on the route action so Livewire can resolve it correctly
- Updated test assertions to verify the new `LivewirePageController` delegation and `livewire_component` action key

## [1.0.0] - 2026-03-13

### Added

- `fallback_routes` database table with unique slug constraint, handler, handler_type, module, params (JSON), and is_active fields
- `FallbackRoute` Eloquent model with `WithDeleteToken` trait, array cast for params, boolean cast for is_active
- `FallbackRoutingMiddleware` — performs single DB lookup per request and swaps the route action before `$route->run()`, supporting livewire, controller, and view handler types
- `FallbackService` with `register()`, `forget()`, `exists()`, `registerMany()`, and `clearCache()` methods; `register()` uses `updateOrCreate` for idempotent calls
- `Fallback` facade bound to `synfallback` singleton
- `SynFallbackServiceProvider` — registers catch-all route via `app()->booted()` to guarantee it is always registered last, after all explicit module routes
- Per-slug caching via `Cache::remember("synfallback:slug:{slug}", $ttl)` with automatic invalidation on `register()` and `forget()`
- Configurable cache TTL via publishable `config/synfallback.php` (`cache_ttl`, default 60 seconds; set to 0 to disable)
- `synfallback:list` Artisan command with `--module=` and `--active` filter options
- Backend admin UI (`/admin/fallback/`) restricted to the dev role (`has-role:dev`):
  - `FallbackRouteList` Livewire component — table with search, module filter, active filter, inline toggle, and delete with confirm dialog
  - `FallbackRouteForm` Livewire component — create/edit form with slug, handler, handler_type select, module, params JSON textarea, and is_active toggle
- Translation files (`lang/en/labels.php`, `menu.php`, `acl.php`)
- Single-item backend navigation entry in `module.json` (no sub-menu)
- Full test suite: 45 tests, 85 assertions across Unit, Feature, and Backend suites
