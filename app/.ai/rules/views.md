---
paths:
  - 'packages/{synapps-auth,synmod-pm,synmod-example,synmod-queue,synapps-fallback}/resources/views/**'
---

# Views

## Use x-synapse-per-page-selector instead of hand-rolled pagination markup
`packages/synapse` already ships `<x-synapse-per-page-selector :paginator="..." />` (per-page `<select wire:model.live="perPage">` + `{{ $paginator->links() }}`), but the list views below across synapps-auth, synmod-pm, synmod-queue and synapps-fallback hand-roll the identical markup instead of using it.

Known offenders (fix opportunistically when touched, or in a dedicated sweep):
- synapps-auth: api-user-list.blade.php, user-list.blade.php, blocked-logins-list.blade.php
- synmod-pm: done for the table lists (client-list, invoice-list, activity). Card-grid lists (project-list, master/issuer-list, signature-list, bank-account-list) intentionally keep their own multiple-of-6 `<select>` (grid page sizes 6/12/24/48, which the component's fixed 10/15/25/50 can't express) — styled with `.syn-per-page-selector` / `.syn-per-page-select`; not offenders.
- synmod-queue: failed-job-list, pending-job-list
- synapps-fallback: fallback-route-list.blade.php

Before writing a new paginated list view, use `<x-synapse-per-page-selector>` — don't hand-roll the per-page select + pagination links again.
