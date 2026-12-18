---
paths:
  - 'packages/**/tests/**'
---

# Tests

## `touch(): Utime failed` in tests means web-owned compiled views
After `php artisan view:clear`, loading a page in the browser recompiles views in `storage/framework/views` as the web server user (www-data). Pest, running as the CLI user, then fails many tests with `touch(): Utime failed: Operation not permitted`.
This is not a code bug. Run `php artisan view:clear` again from the CLI and re-run the tests; do not change permissions or the tests.
