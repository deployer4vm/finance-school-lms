# Semantic CSS Plan — synapps-fallback

> **Status (2026-09-27): done** — semantic CSS migration + per-page selector unification (see `CHANGELOG.md`). Kept for history.

Same pattern as `packages/synapse` (see `.claude/plans/2026-08-25-synapse-semantic-css.md`).

## Candidate files

| File | `class=` occurrences |
| --- | --- |
| `resources/views/livewire/backend/fallback-route-list.blade.php` | 37 |
| `resources/views/livewire/backend/fallback-route-form.blade.php` | 37 |

Only 2 files, both modest in size. Likely small enough to fold directly into a `syn-fallback-*` pass without a separate scoping exercise — low priority relative to `synapps-auth`/`synmod-pm`/`synmod-cms`.

## Proposed convention
- Prefix: `syn-fallback-*`.
- New file: `packages/synapps-fallback/resources/css/fallback-components.css`.

## Out of scope for this doc
Full class-by-class extraction — follow-up plan once confirmed.
