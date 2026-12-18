# Strict Types Plan — synapps-fallback

> **Status (2026-09-27): done.** `declare(strict_types=1)` is in every tracked PHP file and the package's `phpstan.neon` passes level 7 with no ignores and no baseline. Kept for history.

Same pattern as `packages/synapse` (see that package's `phpstan.neon`, now level 7).

## Scope

- 23 in-repo PHP files, **0 missing** `declare(strict_types=1)` — already fully covered. Nothing to add here.
- No `phpstan.neon` in this package — run from the main Laravel project root against its `phpstan.neon` (level 7, already scans `packages/`).
- This module's only remaining work under this plan is the PHPStan-level pass (typing precision), not the declare-statement sweep.

## Steps (mirror the synapse execution, skipping step 1)

1. `vendor/bin/phpstan analyse packages/synapps-fallback --error-format=raw --no-progress` from main root at level 7; fix findings.
2. `vendor/bin/pint packages/synapps-fallback --format agent` from main root.
3. Re-run this module's Pest suite to confirm green.

## Out of scope for this doc

Actually applying the fixes — inventory only.
