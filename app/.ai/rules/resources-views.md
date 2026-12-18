---
paths:
  - 'packages/{synapps-auth,synapps-tenancy,synapps-fallback,synmod-cms,synmod-example,synmod-pm,synmod-fm,synmod-queue}/resources/views/**'
---

# Resources Views

## Migrate hand-rolled search inputs to x-synapse-search-box
`packages/synapse` ships `<x-synapse-search-box placeholder="..." wire:model.live.debounce="q">` (left search icon, optional `trailing` slot), but these 29 list/manager views still hand-roll a bare `.input-group` text input instead of using it. Only 3 of them (issuer-list, bank-account-list, signature-list in synmod-pm/master) even have a search icon today (on the right) — the rest have none.

Migrate opportunistically when touching a file, or in a dedicated sweep:
- synapps-auth: api-user-list, user-list, blocked-logins-list, role-list, login-attempts-list, activity-log-viewer, profile/activity-log
- synapps-tenancy: tenant-list
- synapps-fallback: fallback-route-list
- synmod-cms: album-list, category-list, download-list, page-list, menu-list, section-list, article-list, tag-list
- synmod-queue: failed-job-list, pending-job-list

Before writing a new search/filter input, use `<x-synapse-search-box>` — don't hand-roll the icon + input-group markup again.

## Phosphor Icons available — FontAwesome usages here not yet migrated
packages/synapse now ships Phosphor Icons (@phosphor-icons/web, regular weight, class `ph ph-<name>`) alongside FontAwesome, and its own components/views have been converted. FontAwesome usages in this module have NOT been migrated yet — swap `fa-solid fa-<name>` → `ph ph-<name>` opportunistically when touching a view that uses icons (find the Phosphor equivalent name at phosphoricons.com). Do not do a bulk automated rename — icon name mappings aren't 1:1 (e.g. `fa-chevron-down` → `ph-caret-down`, `fa-sort`/`fa-sort-up`/`fa-sort-down` → `ph-arrows-down-up`/`ph-caret-up`/`ph-caret-down`), so each usage needs a quick visual check. FontAwesome stays installed — no need to migrate a view that isn't otherwise being touched.

## Migrate datatable Actions/checkbox columns to datatable-col-actions / datatable-col-checkbox
The `.datatable` mobile card view (packages/synapse's synapse-components.css) needs the Actions column's `<th>` marked `datatable-col-actions` (renders as an unlabeled row pinned to the card's bottom) and any bulk-select checkbox column's `<th>` marked `datatable-col-checkbox` (renders top-right, unlabeled). Without these, an unmigrated table falls back to a plain labeled "COL ACTIONS"/"COL CHECKBOX" row on mobile — not broken, just not polished. Migrate opportunistically when touching a file, or in a dedicated sweep. Reference: packages/synmod-example/resources/views/components/example-list/example-list.blade.php (already migrated).

Needs `datatable-col-actions` (Actions column):
- synapps-auth: api-user-list, role-list, user-list, activity-log-viewer, blocked-logins-list, login-attempts-list, role-permissions, user-permissions
- synapps-tenancy: tenant-list, tenant-switcher
- synapps-fallback: fallback-route-list
- synmod-cms: album-list, article-list, category-list, download-list, menu-list, page-list, section-list, tag-list
- synmod-pm: config-page, project/invoice-detail, report/invoice (phase 2 of pm's semantic CSS pass)
- synmod-queue: failed-job-list, pending-job-list

Also needs `datatable-col-checkbox` (bulk-select column): synmod-queue failed-job-list and pending-job-list.

## New/fixed synapse-components.css primitives from the synapps-auth semantic CSS pass — check before hand-rolling
Completed synapps-auth's semantic CSS migration (see `.claude/plans/2026-09-15-synapps-auth-semantic-css.md`). Two things every other module's own SEMANTIC_CSS_PLAN.md pass should check before inventing anything:

1. **Bug fixed:** `synapps/resources/css/synapse-components.css` (the file Vite actually compiles) was missing `.syn-badge*`, `.syn-panel*`, `.syn-stat-tile*`, `.synotif-*` — they only existed in `packages/synapse/stubs/.../synapse-components.css`. So `<x-synapse-panel>`, `<x-synapse-badge>`, `<x-synapse-stat-tile>`, and the notification bell were silently rendering **unstyled** anywhere they were already used. Now fixed — these components are safe to use everywhere.

2. **New reusable classes added** to `synapse-components.css` (mirrored in the package stub) — check these before adding a module-specific equivalent:
   - `.syn-tabs` / `.syn-tab` / `.syn-tab-active` — underline tab nav.
   - `.syn-panel-body` / `.syn-panel-footer` — divider helpers for content inside `<x-synapse-panel>`'s unstyled default slot.
   - `.syn-icon-badge` + `-warning`/`-success`/`-danger`/`-primary` — circular icon badge beside a modal/notice heading.
   - `.syn-secret-reveal` / `.syn-secret-reveal-copy` — one-time secret/token reveal box with a pinned copy button.
   - `.syn-status-row` — label/status + action row on a muted background.
   - `.card-title` (added to `theme-base.css`, not synapse-components.css) — was referenced unstyled in multiple views before this fix.

Also: prefer `<x-synapse-alert>`, `<x-synapse-panel>`, `<x-synapse-badge>` over hand-rolled equivalents wherever the markup matches — synapps-auth's pass found most "new" patterns were actually just these existing components used without their CSS wired up, not genuinely missing primitives.

## synmod-fm pass primitives + Tailwind v4 override trap
Before hand-rolling, check these (added in synapse-components.css by the synmod-fm pass): <x-synapse-lightbox name="x"/> (open via $dispatch('open-lightbox-x', { url })), .syn-modal-header/-title/-close/-body/-footer for <x-synapse-modal>'s slot, .form-help, .syn-breadcrumb-link/-sep, .syn-section-label, .syn-empty-state(-icon/-text), .syn-selection-bar-card/-count, .syn-row-selected, .syn-sort-header. (The file-tile / folder-chip / drop-overlay / segmented classes were removed on 2026-09-25 — synmod-fm now owns its styling in packages/synmod-fm/resources/dist/fm.css.)
Trap: .syn-* rules are unlayered, Tailwind utilities are in @layer utilities, so an inline utility can NEVER override a .syn-* property. Add a .syn-*-modifier class declared after the base instead. `group` can't be @apply'd — keep it inline.

## synmod-pm pass primitives + button-reset specificity trap
Before hand-rolling, check these (added to synapse-components.css by the synmod-pm pass): .syn-row-muted (inline-add/sub rows in editable datatables), .syn-field-caption (tiny uppercase caption above a value in a dense cell), .syn-media-card + -img (height inline) / -placeholder / -body / -title / -actions (image-header cards), .syn-icon-dropdown / .syn-icon-dropdown-item (teleported row-action menu).
Trap: theme-base.css loads AFTER synapse-components.css and resets button[type="button"]:not(.btn-icon) at specificity (0,2,1) — a <button type="button"> styled by a single .syn-* class loses display/padding/radius/shadow. Scope the rule under its parent (e.g. `.syn-icon-dropdown .syn-icon-dropdown-item:not(.btn-icon)`, 0,3,0).
Also: shadow-theme-lg doesn't exist in v3 (only -xs/-sm/-md/-xl) — @apply fails the build.

## Use x-synapse-copy-button instead of hand-rolled clipboard code
`packages/synapse` (3.2+) ships `<x-synapse-copy-button text="..." label="Copy" :icon-only="true" />` (Clipboard API + execCommand fallback for plain-HTTP hosts, "Copied"/"Copy failed" feedback, aria-live). synapps-auth `resources/views/livewire/backend/api-user-form.blade.php` still hand-rolls `navigator.clipboard.writeText(...)` twice (token + secret copy) — migrate when that view is next touched. Reference usage: packages/synmod-example/resources/views/components/pattern-catalog/pattern-catalog.blade.php.
