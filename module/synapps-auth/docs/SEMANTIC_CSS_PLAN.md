# Semantic CSS Plan — synapps-auth

> **Status (2026-09-27): done** (see 3.0.0 in `CHANGELOG.md`): all backend/profile views use shared `<x-synapse-*>` components (panel, alert, badge, search-box, per-page-selector, adv-select, sort-icon) and synapse's semantic classes; icons moved to Phosphor. Kept for history.

Same pattern as `packages/synapse` (see `.claude/plans/2026-08-25-synapse-semantic-css.md`): replace inline Tailwind utility strings in this module's Livewire views with `syn-auth-*` semantic classes, defined in a new `auth-components.css`, wired into this module's own asset entry so overriding a style means one CSS rule instead of hunting a utility chain.



## Candidate files (by inline utility-class density, top 8)

| File | `class=` occurrences | Notes |
| --- | --- | --- |
| `resources/views/livewire/backend/api-user-form.blade.php` | 163 | Largest form in the module — highest payoff. |
| `resources/views/livewire/profile/security.blade.php` | 133 | User-facing (2FA/session management) — check against `edit-profile.blade.php`'s existing inline-button convention (per project CLAUDE.md). |
| `resources/views/livewire/backend/user-list.blade.php` | 86 | Table/list view — check for filter/sort chrome reuse. |
| `resources/views/livewire/backend/blocked-logins-list.blade.php` | 76 | |
| `resources/views/livewire/backend/user-form.blade.php` | 73 | |
| `resources/views/livewire/backend/role-edit.blade.php` | 69 | Permission-matrix UI — likely has repeated row/badge patterns worth a shared class. |
| `resources/views/livewire/backend/settings.blade.php` | 59 | |
| `resources/views/livewire/backend/api-user-list.blade.php` | 50 | |

## Proposed convention
- Prefix: `syn-auth-*` (module-scoped, avoids collision with `packages/synapse`'s `syn-*`).
- New file: `packages/synapps-auth/resources/css/auth-components.css`, `@import`ed from wherever this module's Vite/CSS entry lives (confirm the module's actual asset wiring before starting — it may piggyback on the main app's `resources/css/app.css` `@source` scanning rather than having its own compiled entry).
- Same method as `packages/synapse`: mechanical 1:1 extraction first (rename existing utility strings into named classes with identical `@apply` content), no visual redesign in the same pass.

## Out of scope for this doc
Full class-by-class extraction (like Tasks 4-21 in the synapse plan) — do that as a follow-up plan once this inventory is confirmed with the team.
