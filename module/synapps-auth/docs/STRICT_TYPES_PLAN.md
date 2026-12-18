# Strict Types Plan — synapps-auth

> **Status (2026-09-27): done.** `declare(strict_types=1)` is in every tracked PHP file and the package's `phpstan.neon` passes level 7 with only two path-scoped ignores (optional `synapps::` view-override `exists()` checks, library traits unused in-package). Kept for history.

Same pattern as `packages/synapse` (see that package's `phpstan.neon`, now level 7).

## Scope

- 210 in-repo PHP files (excludes the 3,650-file `build/phpstan` vendor cache dir, which is not source and shouldn't be touched), only **14 missing** `declare(strict_types=1)` — this package is already the most strict-types-complete module in the project (196/210 already had it before this inventory).
- Spread thin: `src/Traits` (3), `tests/Feature` (1), `src/Http` (1), `src/Components` (1), root-level file (1), plus a handful of `lang/*` files.
- Has its own `phpstan.neon` at **level 5**. Per `CLAUDE.md`, run Pint/PHPStan/Pest from the **main Laravel project root**; bump this package's own `phpstan.neon` `level: 5` → `level: 6` to match synapse's depth.
- Auth-domain code (`src/Traits`, `src/Http`) is the highest-stakes surface in this batch to get strict-typing wrong on — treat any coercion finding here (e.g. loose comparisons on tokens/permissions) as a priority fix, not a routine annotation.

## Steps (mirror the synapse execution)

1. Bump `packages/synapps-auth/phpstan.neon` `level: 5` → `level: 6`.
2. Add `declare(strict_types=1);` to the 14 files above.
3. `php -l` sweep + run this module's Pest suite from main root.
4. `vendor/bin/phpstan analyse packages/synapps-auth --error-format=raw --no-progress` from main root; fix findings — pay closer attention to `src/Traits` and `src/Http` given the auth surface.
5. `vendor/bin/pint packages/synapps-auth --format agent` from main root.
6. Re-run Pest to confirm green, including this module's `laravel-acl-helper`-relevant permission tests if any exist in `tests/Feature`.

## Out of scope for this doc

Actually applying the fixes — inventory only.
