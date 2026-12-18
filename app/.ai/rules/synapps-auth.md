---
paths:
  - 'packages/synapps-auth/**'
---

# Synapps Auth

## synapps-auth uses PHPStan level 7 via its own phpstan.neon
Run `vendor/bin/phpstan analyse -c packages/synapps-auth/phpstan.neon --memory-limit=1G` (from the main project root) before Pint — level 7, `src/` only, with the package's own ignores. Don't use `analyse packages/synapps-auth --level=7` against the root config: it pulls in tests/, api-test.php, config/ and database/ (1,700+ pre-existing errors) and misses the package ignores.

Every package now ships its own `phpstan.neon` package gate (synapps-auth, synapps-fallback, synmod-fm, synmod-queue, synmod-cms, synapps-tenancy, synmod-test, synapse) — run it from the main project root with `-c packages/<pkg>/phpstan.neon`. The root `phpstan.neon` gets package paths from `phpstan-packages.php`, which skips each package's vendor/ and build/ (PHPStan walks paths before applying excludePaths, so an exclude alone can't keep it out of testbench's self-referencing vendor symlink).

## Activity action/feature labels: use UserActivity::label(), not __('...labels.actions.'.$key)
Action/feature keys contain dots (`user.restored`, `auth.users`), which the translator treats as nested segments, so `__('synauth::activity.labels.actions.user.restored')` never resolves (and `__()`'s 3rd arg is the locale, not a fallback). Use `UserActivity::label('actions'|'features', $key)`. When logging a new action, add its label to both lang/en and lang/id activity.php.
