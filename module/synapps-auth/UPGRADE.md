# Upgrade Guide

This guide outlines the upgrade process for `vm-engine/synapps-auth`, covering both breaking code changes (things you must update in your own project) and behavioral changes (things that change automatically on upgrade, with no code changes required, but worth knowing about).

## Table of Contents

- [Versioning Policy](#versioning-policy)
- [Upgrade Process](#upgrade-process)
- [Breaking Changes By Version](#breaking-changes-by-version)
- [Behavioral Changes By Version](#behavioral-changes-by-version)

---

## Versioning Policy

This package follows [Semantic Versioning 2.0.0](https://semver.org/):

- **MAJOR** — breaking changes, incompatible API modifications
- **MINOR** — new features, backward compatible additions
- **PATCH** — bug fixes, backward compatible fixes

In practice (see below), some MINOR/PATCH releases have shipped changes that are technically breaking (a `BREAKING:` tag appears in `CHANGELOG.md` for v2.0.0 despite it being a minor bump) — always check the version-specific sections below, not just the version number, before upgrading across any boundary.

---

## Upgrade Process

### General Upgrade Steps

1. **Review the CHANGELOG**
   ```bash
   cat vendor/vm-engine/synapps-auth/CHANGELOG.md
   ```

2. **Check the sections below** for every version between your current one and the target — both [Breaking Changes](#breaking-changes-by-version) (things you must update) and [Behavioral Changes](#behavioral-changes-by-version) (things that change automatically, review for impact).

3. **Update Composer**
   ```bash
   composer update vm-engine/synapps-auth
   ```

4. **Run Discovery**
   ```bash
   php artisan synapps:discover
   ```

5. **Test Your Application**
   ```bash
   ./vendor/bin/pest vendor/vm-engine/synapps-auth/tests
   ```

---

## Breaking Changes By Version

### v3.1.2 — Blocked Logins page uses its own permission

The Blocked Logins page (`backend.auth.blocked_logins.index`) was gated by `auth.activity_log.read` and its Unblock / Reset actions had no permission check. It now requires `auth.blocked_logins.read` to open, and `auth.blocked_logins.update` to unblock a user, reset failed attempts or unblock an IP (the buttons are hidden without it). The seeded `admin` role already has `auth.blocked_logins` (read + update) from `RolePermissionsTableSeeder`, and the dev role bypasses ACL, so neither is affected. **Custom roles that reached the page only through `auth.activity_log.read` lose access** — grant them `auth.blocked_logins` (read, plus update for the actions) after upgrading.

### Upgrading to v3.0.0

**Synapse v3.0 dependency bump** — requires `vm-engine/synapse: ^3.0`. Upgrade Synapse first; see [packages/synapse/UPGRADE.md](../synapse/UPGRADE.md).

**Published / overridden views** — if you've published this package's views (`resources/views/vendor/synapps-auth/`) or copied its markup, update them:

- `<x-synapse-select>` / `<x-synapse-multiselect>` no longer exist in Synapse 3.0 — use `<x-synapse-adv-select wire-model="…" :options="[['value' => …, 'label' => …]]" />`.
- Icons moved from FontAwesome (`fa-solid fa-*`) to Phosphor (`ph ph-*`); keep FontAwesome installed if your overrides still use it.

**List page sizes** — user, blocked-login, login-attempt and activity-log lists use `<x-synapse-per-page-selector>` (10/15/25/50); other page sizes are no longer offered in the selector.

**OTP purpose session key** — `OtpProtectionService` purpose verification now uses `otp_verified_at.purpose.*`; users mid-session during the upgrade are simply re-prompted once.

### Upgrading to v2.0.0

**Livewire component tag prefix changed** — component tags using the old `synauth::` namespace notation must be updated. Livewire v4's Finder uses `::` as a namespace separator with resolution logic that bypasses this package's explicit component registration, so the prefix was changed to a flat `synauth-` dash form instead:

```blade
{{-- Before --}}
<livewire:synauth::login />

{{-- After --}}
<livewire:synauth-login />
```

Search your Blade views for `<livewire:synauth::` and update every match. Component names may not map to their new tag via a simple find/replace on the `::`/`-` character alone — check `resources/views/vendor/synapps-auth/livewire/` (if you've published views) or this package's own `resources/views/livewire/` for the exact current tag name.

**`Route::get()` → `Route::livewire()` for full-page components** — if your project defines its own routes pointing at this package's Livewire full-page components (or you copied/extended the package's route files), update them:

```php
// Before
Route::get('/dashboard', Dashboard::class)->name('dashboard');

// After
Route::livewire('/dashboard', Dashboard::class)->name('dashboard');
```

Routes pointing at plain controllers (not Livewire components) are unaffected and should stay as `Route::get()`/`Route::post()`.

**Livewire v4 / Synapse v2.0 dependency bump** — requires `livewire/livewire: ^4.0` and `vm-engine/synapse: ^2.0`. See [packages/synapse/UPGRADE.md](../synapse/UPGRADE.md) if you're upgrading Synapse itself at the same time.

### Upgrading to v2.0.1

**`@this` → `$wire` in Blade/JS** — Livewire v4 replaced the `@this` magic JS property with `$wire`. If you copied any of this package's Blade templates (e.g. to customize confirm-dialog callbacks) and kept the old JS, update:

```js
// Before
@this.deleteUser()
@this.cancelDelete()
@this.revokeToken()

// After
$wire.deleteUser()
$wire.cancelDelete()
$wire.revokeToken()
```

Also check for `wire:click` on confirm-dialog trigger buttons in customized templates — these were changed to `@click` for proper Alpine `$wire` context.

### Upgrading to v1.0.0

**`has_permission()` signature changed from multi-arg to a single dotted string:**

```php
// Before
has_permission('blog', 'posts', 'create');

// After
has_permission('blog.posts.create');
```

**`@canAccess` Blade directive — same change:**

```blade
{{-- Before --}}
@canAccess('blog.posts', 'create')

{{-- After --}}
@canAccess('blog.posts.create')
```

**Controllers moved namespace** — if you reference this package's controllers directly (`use` statements, `::class` references):

```php
// Before
use VmEngine\SynAuth\Controllers\SomeController;

// After
use VmEngine\SynAuth\Http\Controllers\SomeController;
```

**Removed test helpers** — `assertSeeLivewire()` and `assertNotRedirect()` were removed with no direct replacement. If your own test suite calls either, rewrite the assertion using Pest/Livewire's standard testing API (e.g. `Livewire::test(...)->assertSee(...)`, or a plain `assertOk()`/`assertRedirect()` check).

---

## Behavioral Changes By Version

These changes take effect automatically on upgrade — no code changes are required in your project — but they change runtime behavior in ways worth reviewing before you deploy.

### v2.3.17 — Login redirect prefers the originally-requested URL

`Login::login()` and `Login::verify2FA()` now redirect to the URL the user was originally trying to reach (captured by the `Authenticate` middleware as `url.intended` in session) instead of always landing on the dashboard. If anything in your app relied on always landing on the dashboard after login, review this.

### v2.3.13 — Notification failures no longer bubble up as 500s

OTP, password reset, email verification, and email-change notifications are now wrapped in `try/catch`. A mail transport failure returns a structured error response with a user-facing message instead of throwing. If you had error handling (custom exception handlers, monitoring) that depended on these notifications throwing on failure, it will no longer see those exceptions.

### v2.3.12 — 2FA/OTP secrets are now hashed at rest

`User::two_factor_secret` and `Api2faSession::otp_code` are now stored as bcrypt hashes instead of plain text; verification uses `Hash::check`. If you (or an extension) read these columns directly expecting a plaintext value, that code will break silently (comparisons will simply never match) — anything reading `two_factor_secret`/`otp_code` should be updated to work with hashes, or use the package's own verification methods instead of comparing the column directly.

### v2.3.11 — Blocked Logins is now ACL-gated instead of dev-only

Previously, `/admin/blocked-logins` was hardcoded to dev-role-only. It's now gated by the `auth.blocked_logins` permission like any other feature. **Existing roles will not have this permission by default** — if non-dev admins relied on being able to see blocked logins, grant `auth.blocked_logins` (read/update) to the appropriate roles after upgrading, or they will silently lose access.

### v2.3.9 — `RoleService::canEdit()` scope tightened

Previously allowed editing roles at `role.level >= user.highestRole.level`. Now: strictly-lower-privilege roles are editable, plus a user's own assigned role (data only), but same-level roles that aren't the user's own are no longer editable. If any workflow depended on editing a same-level role, it will now be denied — review role assignments if this applies to you.

---

## Getting Help

- **Documentation:** [README.md](README.md), [docs/](docs/)
- **Changelog:** [CHANGELOG.md](CHANGELOG.md) — full detail behind every entry summarized above
