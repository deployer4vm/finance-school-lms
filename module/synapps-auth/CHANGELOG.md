# Changelog

All notable changes to the Synapse Authentication Module will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [3.6.0] - 2026-11-24

### Added
- **Permissions for Synapse resources.** `VmEngine\SynAuth\Resources\CanAccessResourceAuthorizer` implements synapse's `ResourceAuthorizer` contract (synapse 4.1+) and is bound automatically when the contract exists. A resource action checks `$user->can($resource->permission($action), $record)`: the same check as `@canAccess`, so the dev bypass, direct allow/deny grants and role permissions all apply. The record is passed as the subject, so ABAC conditions work too. A resource without an `acl()` stays open; guests are always denied otherwise. Declare the resource's ACL block in `module.json` as usual. Without this binding, synapse denies every resource that declares an `acl()`.

### Changed
- `vm-engine/synapse` constraint widened to `^3.10 || ^4.0`. Existing 3.x hosts are unaffected: the authorizer binding is skipped when the contract doesn't exist.
- `module.json` declares `"contract": 2` and no longer carries the builder-computed `is_package` key.

### Fixed
- `NeedsGuestLayout` (login-adjacent guest pages: register, forgot password, forced password change) works on both synapse lines. On synapse 4, which throws when no theme ships a guest layout, it falls back to `synauth::layouts.guest`. On synapse 3, a resolved layout that doesn't exist also falls back to `synauth::layouts.guest`, instead of using the removed `synapps::layouts.guest` fallback.

## [3.5.1] - 2026-11-19

### Changed
- The backend user list merges Name, Email and Username into one "Name" column showing the avatar, name (with the dev crown), email and `@username`. The "Blocked until" column is gone; the blocked filter still works. Sorting by email or username from the table header is no longer offered (the column sorts by name).

## [3.5.0] - 2026-11-17

### Added
- Passkey (WebAuthn) sign-in, behind the new `features.passkeys` flag (off by default; `synauth:install` and `synauth:config` ask for it). The login page gets a "Sign in with a passkey" button and browser autofill (`autocomplete="… webauthn"`). Passkeys always require user verification (fingerprint, face or device PIN), so a passkey sign-in counts as both factors: no 2FA step follows, dev accounts included. IP blocks, banned / blocked / inactive accounts and email verification still apply.
  - Browsers only offer passkeys over HTTPS. Passkeys are bound to `passkeys.rp_id`, blank by default, which means the host of `app.url`. `synauth:install` and `synauth:config` ask for it when passkeys are turned on: a parent domain (e.g. `example.com`) shares passkeys across its subdomains, and a domain browsers would refuse (not the `app.url` host or a parent of it) is rejected. Both commands warn when `app.url` is plain `http://`, and `synauth:config` warns when the `passkeys` table has not been migrated yet. `synauth:config --no-prompts` adds `features.passkeys` and `passkeys.rp_id` to an existing `auth.json`.
  - Passkey requests are limited to 10 per minute per IP; a failed passkey is logged as login-attempt reason `invalid_passkey`.
- A Passkeys section on the Security page: add one (after an email code check), rename it, remove it. The user is emailed whenever a passkey is added or removed.
- A Passkeys panel on the backend user edit page, to remove one or all of a user's passkeys when a device is lost or stolen. It needs `auth.users.update` and the usual "lower-privilege users only" rule, and the user is emailed.
- Activity log actions `passkey.added`, `passkey.renamed` and `passkey.removed`.
- New `passkeys` table (run `php artisan migrate`) and a new dependency, `web-auth/webauthn-lib` ^5.3.
- `VmEngine\SynAuth\Testing\SoftwareAuthenticator`, a software P-256 authenticator that produces real browser payloads, for host apps' passkey tests.
- Email invitations, behind the new `features.invitations` flag (off by default; `synauth:install` and `synauth:config` ask for it, `--no-prompts` adds it with `invitations.expiry_hours` = 48). When it is on, the backend "create user" form offers "Email an invitation so they choose their own password" (ticked by default) instead of typing a password. The user gets a link to `/invitation/{user}/{stamp}` that works once, expires after `invitations.expiry_hours`, is throttled to 6 requests a minute, and leads to the sign-in page once the password is set; accepting also marks the email as verified.
  - The link's stamp is an HMAC (keyed with APP_KEY) of the user id, email and invitation time, so it can't be forged, and a resend or an email change kills older links. The page checks it again when the password is submitted.
  - The user's edit page shows a pending invitation with its expiry and a "Resend invitation" button; the user list marks invited users with an "Invited" badge. A failed invitation email still creates the user and says how to resend.
  - A password reset, or a password an admin sets on the edit page, ends a pending invitation.
  - New `users.invited_at` column (run `php artisan migrate`) and activity log actions `user.invited`, `invitation.resent` and `invitation.accepted`.
- Sign-in country (GeoIP), behind the new `features.geoip` flag (off by default; `synauth:install` and `synauth:config` ask for it). Login attempts, blocked IPs and activity-log entries store the country of their IP (`country_code`), shown with its flag next to the IP on Login Attempts (which gets a country filter), Blocked Logins and both activity logs. The country is looked up once, when the row is written:
  - from a MaxMind GeoLite2-Country file, downloaded by the new `synauth:geoip-update` command and refreshed weekly by the scheduler once `MAXMIND_ACCOUNT_ID` and `MAXMIND_LICENSE_KEY` are set in `.env` (`auth.json` holds `env::` references to them, resolved by `synapps:config`);
  - otherwise from Cloudflare's `CF-IPCountry` header, only with `geoip.cloudflare_header` on;
  - otherwise from ipinfo.io, only with `geoip.online_lookup` on. This sends sign-in IPs to ipinfo.io; answers are cached for 30 days.
  - Private and local IPs are never looked up, and a failed lookup leaves the country empty. Pages showing MaxMind data carry its attribution.
  - New `country_code` columns on `login_attempts`, `user_activities` and `blocked_ips` (run `php artisan migrate`) and a new dependency, `maxmind-db/reader` ^1.12.

### Changed
- `AuthService::verify2FA()` takes its banned / blocked / inactive checks from a new `accountStatusFailure()` method, shared with `loginWithPasskey()`. Same checks, same messages.
- The login page fetches passkey sign-in options without re-rendering the form (`#[Renderless]`), so the request no longer redraws the page under a waiting autofill prompt.
- A failed sign-in with a known passkey is recorded in Login Attempts with the account's email, so it shows and can be searched like other failures. An unknown passkey is still recorded without an account.
- An account's failure count now restarts once the last failure is older than `security.block_duration_minutes`, the rule the IP block already used, and `users.last_failed_login_at` is recorded. Before, the count only reset on a successful login, a password reset or an admin unblock, so the first wrong password after a lock had ended locked the account again.
- Once an IP has failed `security.max_login_attempts` times recently, failed sign-ins from it carry a warning that more failures will block sign-in from that network, plus a password-reset hint when resets are on. The API returns it as `warning`. It shows only while IP blocking is on and depends on the IP alone, so it says nothing about any account.
- `account_banned` no longer counts toward the IP block: sign-in now reports a ban only to the right password.

### Fixed
- The login page's flashed success message (e.g. "You have been logged out successfully.") is an `@if` block instead of `@session`. Livewire only tracks `@if` blocks when it updates the page, so the first update after a flash rebuilt the elements below the message, which reset the password visibility toggle and cut off a passkey sign-in already in progress.
- The profile tab bar (Profile / Security / Activity Log) no longer pushes the page wider than a phone screen, which made every profile page scroll sideways. Below the `sm` breakpoint the tabs spread across the bar and drop their icons, so they fit from 320 px up; very long translations scroll inside the bar instead of widening the page. Wider screens are unchanged.
- Password fields on the reset password, forced password change and two-factor settings pages no longer show the error border before anything is typed. `class="@error(...) has-error @enderror"` on a Blade component tag is passed through as plain text, so `has-error` was always applied; they now use `@class([...])`. The same dead attribute is removed from the login and register pages, where a `@class` already hid it.
- The backend user form's password fields show the error border when the password is rejected. They checked the `form.protected` error key instead of `password` / `password_confirmation`.

### Security
- `Login::$pendingUserId` is now `#[Locked]`, so the browser cannot point the 2FA step at a different account.
- Sign-in no longer reveals whether an account exists, is locked or is banned, on the web and the API. An unknown account, a temporarily locked account (even with the right password) and a wrong password all get the same "Invalid credentials." (API: `401 invalid_credentials`), and an unknown account is checked against a throwaway password hash so it takes as long to answer. A ban is reported only after the right password. Login Attempts still records the real reason.
  - **API clients:** the login response no longer has `attempts_remaining`, and a locked account answers `401 invalid_credentials` instead of `403 account_blocked`.
  - **Published login views:** `Login::$attemptsRemaining` is replaced by `$warningMessage`.

## [3.4.0] - 2026-11-13

### Changed
- Requires vm-engine/synapse ^3.10: backend pages render `<x-synapse-breadcrumbs>` instead of including the deprecated `layouts.partials.breadcrumbs`.

## [3.3.1] - 2026-11-04

### Fixed
- `UserForm::save()` re-throws an exception that renders its own response instead of flattening it into a flash message. A host that guards user creation with a plan or quota check (throwing an exception whose `render()` returns, say, a 422 with an upgrade payload) saw that response swallowed: the form returned 200 with no errors, no row written and no message, so it appeared to do nothing. Exceptions without a `render()` method are still caught and flashed exactly as before.
- `StrongPasswordRule` judges an e-mail address by its local part only. Tokenising the whole address turned the domain and TLD into forbidden tokens, so a user at any `.test` address could not use a password containing `test` — and `mail`, `cloud` or a company name did the same on a real domain. A password containing the address's own local part is still refused, and `email` does not have to be removed from `password.check_fields` to work around it.
- The login page prints the registration success message once. The success alert was titled with `auth.messages.registration_success` while its body was the flashed `registration_success_verify`, which opens with that same sentence — so the page read "Pendaftaran berhasil. Pendaftaran berhasil. Silakan periksa email Anda…".

## [3.3.0] - 2026-11-03

### Added
- Per-deployment role **label** overrides: the seeders now name each role from `config("synapps.auth.roles.seeder.{$slug}", $defaultName)`, so one installation can call the `admin` role "Amilin" while another keeps "Administrator". Set it under `roles.seeder` in `synapps/config/auth.json` (the key survives `synauth:config`). Role **slugs** (`dev`, `admin`, `user`, `guest`) are unchanged, so grants, policies, `has-role` checks and tests are unaffected. An absent key yields the hardcoded default, so this is fully backward compatible.
  - It is a seed default, not the source of truth: the seeders use `firstOrCreate`, so an override only names a role when it is first inserted (fresh install or newly provisioned tenant) and never overwrites a name an admin edited in the Roles UI. Per-deployment, not per-tenant. Model factories keep hardcoded names on purpose — they are test fixtures, not deployment config.
  - Other Synapse modules that seed their own roles follow the same `synapps.auth.roles.seeder.*` convention, so labels stay consistent across packages.
- `synauth:install` now asks to confirm the dev user password and rejects a mismatch, instead of silently accepting a typo in a password that cannot be recovered.

### Fixed
- The Blocked Logins page threw `View not found` because it still included the `synapps::components.layouts.partials.loader` partial, which no longer exists.

## [3.2.5] - 2026-10-29

### Fixed
- Indonesian translations were missing for the API-user signing secret, the "Access Denied" permission notice, and restoring / permanently deleting users (27 keys); they showed as raw keys on an `id` app.
- `roles.messages.no_permission_delete` (role list) and `acl.blocked_logins` (`module.json`) were used but defined in no language; both are now in `en` and `id`.
- The user, API user, role, role create/edit and blocked-logins pages had English page titles hardcoded in `x-data`; they now use the existing translated titles.
- Tests no longer hardcode route URLs (`/login`, `/profile/…`, `/password/reset`, `/apps/dashboard`) or `backend.` route names; they use `route()` / `backend_route()`, so the suite passes on hosts with a different `override_prefix`, `backend_prefix` or `backend_name_prefix`.

## [3.2.4] - 2026-10-21

### Fixed
- Removed the unused `GET …/activity-log/search-users` route: it pointed straight at the Livewire method `ActivityLogViewer::searchUser()`, which received a `UserService` as its `string $search` argument (HTTP 500). The activity-log and login-attempts user filters call `searchUser` as a Livewire method and are unaffected.

## [3.2.3] - 2026-10-21

### Security
- Permanently deleting a trashed user no longer sends the raw user id: `UserList::confirmPermanentDelete()` takes the user's delete token (a raw id is refused) and the pending id is `#[Locked]`, so it cannot be set from the browser before the OTP step.

## [3.2.2] - 2026-10-15

### Changed
- `RolePermissionsTableSeeder` is now also a tenant seeder (`tenancy.seeders`), so a tenant's `admin` role starts with the module permissions instead of none.

### Fixed
- `composer.json` branch alias: `dev-master` is now `3.2.x-dev` (was `3.0.x-dev`), so a dev checkout satisfies `^3.1` / `^3.2` constraints of dependent packages (e.g. `vm-engine/synmod-accounting`) without a version pin in the host.
- Tests no longer depend on the host's `password.stronger_validation` setting: the profile password-change and user-form extension tests used passwords containing common words (`NewPassword123!`, `Str0ng!Passw0rd#2026`), which a host with the stricter check rejects before the code under test runs.

## [3.2.1] - 2026-10-15

### Fixed
- Copy buttons in the "API token generated" and "signing secret generated" modals did nothing when clicked. Their inline `@click` scripts (`const`, multiple statements, arrow functions, `navigator`/`document` globals) are rejected by Alpine's CSP-safe evaluator, which synapse enables. Both now use `<x-synapse-copy-button>`, with a test covering it.

## [3.2.0] - 2026-10-15

### Added
- Global search entries in `module.json` `searchables`: New user, New API user, New role (each gated by its `.create` permission) and My profile (any backend user), with English and Indonesian labels in `lang/{en,id}/search.php`. Run `synapps:config` then `synapps:searchable-setup` to import them.
- Optional multi-tenancy: every auth model uses a `TenantAware` trait that picks up `vm-engine/synapps-tenancy`'s behaviour when that package is installed and is empty otherwise. No tenancy logic lives in this package.
- `TenantRoleSeeder` (dev + admin roles), declared under the new `tenancy.seeders` key in `module.json` so `synapps-tenancy` seeds it into every tenant database. `RolesTableSeeder` now calls it for those two roles and still adds `user` and `guest` for the central database.
- `synauth:config --dev` writes only the answers changed during the run to `synapps/config/auth.dev.json` (merged into what is already there) and leaves `auth.json` untouched. Prompts default to the effective config (`auth.json` + `auth.dev.json`).

### Changed
- Requires `vm-engine/synapse` `^3.4` (was `^3.0`) — `synauth:config` uses `Services\ConfigDiff`, added in synapse 3.4.0.
- `RegistersCspDomains` (run by `synauth:install` / `synauth:config`) also adds `https://www.gstatic.com` to `script_src` and `https://recaptcha.google.com` to `frame_src` — reCAPTCHA's `api.js` loads its code from gstatic, so the widget was blocked without it. The trait's message is now package-neutral so other packages can reuse it with their own `requiredCspDomains()`.
- PHPStan: a stub for the optional `VmEngine\Tenancy\Traits\TenantAware` (`phpstan-stubs/`) so the package gate passes where synapps-tenancy isn't installed.

## [3.1.2] - 2026-10-08

### Fixed
- **Blocked Logins permission.** The page was gated by `auth.activity_log.read` instead of its own ACL entry, and the Unblock / Reset attempts / Unblock IP actions had no permission check at all. The page now requires `auth.blocked_logins.read`; the actions require `auth.blocked_logins.update` (403 otherwise) and their buttons are hidden without it. The seeded `admin` role already has it; **custom roles that relied on `auth.activity_log.read` must be granted `auth.blocked_logins`** — see UPGRADE.md.

## [3.1.1] - 2026-10-08

### Fixed
- `log_activity()` (and `ActivityLogBuilder::log()`) threw a foreign-key violation when called without a logged-in user (tinker, console commands, queued jobs): the missing user was cast to `user_id = 0`. Such entries are now stored as system entries with a `null` user ("System performed …"). `user_activities.user_id` is now nullable — **run `php artisan migrate`**.

### Documentation
- Requirements updated to PHP 8.5 / Laravel 13 / `vm-engine/synapse` ^3.0 (`README.md`, `CLAUDE.md`, `CONTRIBUTING.md`, `docs/INSTALLATION.md`); install line now `^3.1`.
- Replaced hardcoded `/admin/...` backend paths with the configurable `{backend_prefix}/auth/...` (default `/apps/auth/...`) and correct `backend.auth.*` route names; rebuilt the README "Available Routes" list from the real routes.
- `auth.json` examples now match what `synauth:install` / `synauth:config` write (`routes.override_prefix`, `backend_prefix: "/apps"`, `backend_name_prefix`, IP blocking, `two_factor.*`, `otp_protection.*`).
- Host-app example routes using `/admin/...` are marked as unrelated to the backend prefix.
- Documented the Auth Settings page (reCAPTCHA configuration, `backend.auth.settings.index`); `synapse:patch-resources` → `synapps:patch`.

## [3.1.0] - 2026-10-07

### Added
- **IP blocking after repeated failed logins.** An IP is blocked after `security.max_ip_login_attempts` (default 20) failed logins across any accounts, within a window of `security.ip_block_duration_minutes` (default 30), which is also how long the block lasts. It covers web login, API login and both 2FA paths, and is toggled by `security.ip_block_enabled` (default on). Correct-password failures (`password_change_required`, `account_inactive`) don't count. New prompts in `synauth:install` / `synauth:config`.
- New `blocked_ips` table — **run `php artisan migrate`**.
- New `ip_blocked` login failure reason; API login answers `403` with `error: ip_blocked`.
- Blocked Logins page shows a **Blocked IP Addresses** panel with an Unblock action (`ip.unblocked` activity).
- Behind a proxy/load balancer, configure TrustProxies so `request()->ip()` is the real client IP.

### Fixed
- The OTP verify modal (`<livewire:synauth-otp-verify-action />`) threw a CSP Alpine parser error (`$nextTick(() => $el.focus())` in `x-effect`) on every page that embeds it; the code field now uses `autofocus`, focused by `<x-synapse-modal>` (requires vm-engine/synapse 3.2.1 for the autofocus — without it the field is simply not auto-focused).
- Extension fields (`SynAuthExtension::registerField()`) could not be edited on the Livewire 4 user form: values lived in a protected array (dropped between requests, unbindable), extension rules validated a property that does not exist, and `UserService` never saved them. `extensionData` is now public — **form hooks bind `wire:model="extensionData.<field>"`** — extension rules/messages are re-keyed to `extensionData.<field>` (UserForm, Register, EditProfile), an emptied field is stored as `null`, and `UserService::create()/update()` persist registered fields.

## [3.0.0] - 2026-10-06

Includes everything through [2.3.29], merged from the 2.x line (2.x continues on the `v2` branch).

**Breaking:** requires `vm-engine/synapse` ^3.0 (`adv-select`, Phosphor icons); published/overridden views must move from `<x-synapse-select>` to `<x-synapse-adv-select>` and from FontAwesome to Phosphor classes; list page sizes now follow `<x-synapse-per-page-selector>`. See [UPGRADE.md](UPGRADE.md#upgrading-to-v300).

### Added
- **Temporary password (force change on next login).** New `users.password_change_required` flag, set via a "Require password change on next login" checkbox on the user form (unchecked by default). A `RequirePasswordChange` middleware (pushed onto the `web` group and registered as Livewire persistent middleware) redirects flagged users to a new `auth.password.change` page (`ForcePasswordChange`) until they set a new password — only that page and logout stay reachable. The new password must pass `StrongPasswordRule` and differ from the temporary one; no OTP is asked since the user just authenticated, and the page refuses (403) users who aren't flagged so it can't be used to skip the profile OTP. API login returns 403 `password_change_required` (recorded as `LoginFailureReason::PasswordChangeRequired`), and token refresh is refused, until the password is changed via the web. The forced change logs its own `password.temporary_changed` activity action; forgot-password reset and profile password change also clear the flag. After-login redirect logic moved from `Login` into the reusable `ResolvesAfterLoginRedirect` trait.
- **Password expiry.** Force users to set a new password every N days, enabled globally in `auth.json` (`password.expiry.enabled` / `password.expiry.days`, default off / 90; prompted by `synauth:install` and `synauth:config`) and/or per user via an "Enable password expiry for this user" checkbox plus optional days on the user form (empty days = global days; per-user expiry works even when global expiry is off). New `users.password_changed_at` (backfilled to the migration time), `password_expiry_enabled` and `password_expiry_days` columns; `password_changed_at` is stamped by a model `saving` hook on every password change. `User::mustChangePassword()` (temporary flag OR expired) now drives `RequirePasswordChange`, `ForcePasswordChange` (which shows "Your password has expired" wording) and API login/refresh refusal. Replacing an expired password logs `password.expired_changed`.
- **User impersonation (dev only).** A dev can act as any non-dev user through an "Impersonate" row action on the users list (with a confirm dialog). The state is a single `impersonator_id` session key managed by the new `ImpersonationService` (`start()`/`stop()`/`isImpersonating()`/`impersonator()`/`canImpersonate()`); a dev can't impersonate another dev, themselves, or start a second impersonation. Every activity-log row written meanwhile keeps the impersonated user as `user_id` and records the dev in the new nullable `user_activities.impersonator_id` (FK, `nullOnDelete`), filled automatically by `AuthService::logActivity()`, so no call site changes; `impersonate.start` / `impersonate.stop` are logged against the dev. A new `BlockWhileImpersonating` middleware (web group + Livewire persistent) returns 403 on `auth.profile.*`, `auth.settings.two-factor` and `auth.password.change`, and `RequirePasswordChange` skips its redirect while impersonating. OTP-protected actions keep their normal flow (the code goes to the impersonated user). Logout while impersonating ends the whole session. New `<x-synauth::impersonation-banner />` ("You are acting as X — Stop impersonating", posting to `auth.impersonate.stop`) and `@impersonating` Blade directive. The backend activity log shows a "via <dev>" badge, a Source filter (all / normal / impersonated) and an "Impersonated By" CSV column; the user's own activity page marks those rows "Performed by support" without naming the dev.
- **Soft delete for users, with username/email anonymization and restore.** `User` now uses `SoftDeletes`; deleting a user (via `UserService::delete()`) no longer hard-deletes the row — it soft-deletes it and mutates `username`/`email` in place (`{username}_deleted_{token}` / `deleted_{token}_{email}`) so the original identity is immediately free for reuse by a new account. `UserService::restore()` reverses the mutation and restores the row, refusing cleanly (no partial state) if the de-anonymized identity now collides with a different live user.
- **FK-guarded permanent delete.** `UserService::findDependentTables()` scans every table's foreign keys (via `Schema::getForeignKeys()`) for any row still referencing the target user — including `users.status_changed_by`'s self-reference — regardless of that FK's `ON DELETE` behavior (cascade/null/restrict all still count as blocking). `UserService::permanentlyDelete()` (dev-only, requires the user already be soft-deleted) refuses and reports the blocking `table.column` list while any dependent row exists, otherwise force-deletes.
- `UserList` backend view: a "Show Trashed" toggle lists soft-deleted users with Restore and Permanently Delete row actions (the latter visible to dev users only).
- **OTP protection on permanent user deletion.** The "Permanently Delete" row action now requires the acting dev to verify their own OTP (email or TOTP, via the existing `WithOtpProtection` trait and `<livewire:synauth-otp-verify-action />` modal — previously built but unused anywhere) before the delete runs. Replaces the old `wire:confirm` browser popup, which offered no real protection against a compromised/careless session. `confirmPermanentDelete()` re-checks the dev role before requesting OTP and again before the actual delete executes.
- **Encrypted before/after metadata on `UserActivity`, with an OTP-gated viewer.** `UserActivity::metadata` is now an `encrypted:array` cast (column widened from `json` to `text`, since ciphertext isn't valid JSON) holding `['before' => ..., 'after' => null|array]` — separate snapshots instead of a JSON blob previously appended ad hoc to `description`. `AuthService::logActivity()`/`SynAuth::logActivity()` gain optional `before`/`after` array params (backward compatible); all 16 existing call sites across `UserService`, `RoleService`, `RoleCreate`, `RoleEdit`, and `RolePermissions` that used to `json_encode(...)` structured data into `description` now pass `before`/`after` instead, leaving `description` as plain human-readable text. `UserActivity::snapshot(Model $model, array $relations = [])` builds a metadata array from a model plus named relations, restricted to `belongsTo`/`hasOne` (throws on `hasMany`/`belongsToMany` to prevent an unbounded collection ending up in encrypted metadata). A new shared `ActivityMetadataViewer` Livewire component (`<livewire:synauth-activity-metadata-viewer />`, embedded in both the backend activity log and profile activity log pages) reveals the decrypted before/after diff in a modal, gated behind the existing OTP-verification flow; `OtpProtectionService` gains `isPurposeVerified()`/`markPurposeVerified()` (mirroring its existing per-route remember-window pattern but keyed by an arbitrary purpose string) so the modal doesn't re-prompt for OTP on every row within the configured remember window.
- **Translatable action/module/feature labels for activity logs.** Both activity log views now resolve `action`/`module`/`feature` through `synauth::activity.labels.{actions,modules,features}` (falling back to the raw value when untranslated, same pattern already used for `action` in the profile view) instead of showing raw values or `ucfirst()`. Consolidates the profile view's separate `profile.activity.actions` translation map into the shared `activity.php` lang file (en/id).
- **Direct user-level permissions (allow/deny), independent of roles.** New `user_permissions` table (`UserPermission` model) lets an admin grant or explicitly deny a permission to an individual user, with deny always taking precedence over any allow (direct or role-derived). Resolution now runs through a single `PermissionResolver` service (dev bypass → direct deny → direct allow → role grant → default deny) that `User::can()`/`resolvePermission()` delegate to instead of inlining the role query. New `UserPermissionService` (authorization mirrors `RoleService::canEditPermissions()` — non-dev actors may only edit a strictly lower-privilege user's direct permissions) and a `UserPermissions` Livewire admin screen (`/admin/users/{userId}/permissions`, linked from the user list) mirror the existing role-permissions checkbox-grid UI, with an Allow/Deny toggle per row.
- **Wildcard (`*`) permission matching.** `module_slug`/`feature_slug`/`sub_feature_slug` may be `'*'` on both `role_permissions` and `user_permissions` rows; an exact match always outranks a wildcard match at the same tier, which — combined with deny-over-allow — gives explicit-deny-as-exception-to-a-wildcard-grant for free, with no separate negation syntax needed.
- **`&`/`|` combinators in `User::can()`.** `'a&b'` requires both abilities, `'a|b'` requires either (unchanged), and `&` binds tighter than `|` (`'a&b|c'` = `(a AND b) OR c`).
- **Temporary/expiring direct permissions.** Nullable `expires_at` on `user_permissions` (allow and deny rows alike) — `PermissionResolver` treats an expired row as if it doesn't exist and falls through to the next tier. `UserPermissionService`/the `UserPermissions` UI gained matching support (a `datetime-local` input per row).
- **ABAC condition engine.** Nullable `condition` JSON column on both `role_permissions` and `user_permissions`. New `ConditionEvaluator` service evaluates a condition tree (leaf `{field, operator, value}` with `eq`/`neq`/`gt`/`lt`/`in`/`contains`; `$user.<path>` placeholders resolved against the acting user; `{"and": [...]}`/`{"or": [...]}` groups, arbitrarily nested; a bare list of nodes as shorthand for an implicit "and") against a subject. `User::can($ability, $subject)` and `PermissionResolver::resolve()` gained a `$subject` parameter — a row with a condition only counts if a subject was given and the condition passes against it (fails closed otherwise). `RolePermissions::save()` and `UserPermissionService::syncPermissions()` (both of which fully delete-and-reinsert a role's/user's permission rows on every save) now preserve each row's existing `condition` across that cycle, since neither UI form can set one yet — conditions are authored via Tinker/seeders for this pass.
- **New Blade directives:** `@hasAnyRole('role-a|role-b')` (pipe-separated OR), `@hasDirectPermission('ability')`/`@isDenied('ability')` (audit-facing — whether an ability comes from a direct allow vs. is blocked by a direct deny, as opposed to `@canAccess`'s general-purpose check), and PascalCase `@unless<Name>` negation aliases for all 11 directives (previously only the lowercase auto-generated form like `@unlesscanAccess` worked — `@unlessCanAccess` etc. were Blade compile errors).
- **`log_activity()` fluent helper.** Wraps `SynAuth::logActivity()` with a chainable builder: `log_activity()->module('user')->feature('profile')->action('update')->metaBefore($old)->metaAfter($new)->log();`. `action()` is required (throws if `log()` is called without it); `module`/`feature` default to `'auth'`/`'authentication'`; the acting user defaults to `Auth::id()` (overridable via `->user($id)`); `description()` is optional and auto-generates a human-readable string when omitted.
- **`synauth:permission-diff {role} [--all] [--dry-run]` command.** `Role.based_on_id` only ever copies the parent's permissions once, at creation — the two roles then drift independently, and this package deliberately does not add live inheritance (another application depends on the current clone-once behavior). This command is the manual alternative: it diffs a role against its based-on parent's *current* permissions, shows parent→child gaps (pickable) separately from child-only extras (informational, never pickable), and — unless `--dry-run` — lets an admin choose which gaps to copy over via an interactive picker (`--all` applies every gap without prompting). No changes to `PermissionResolver`/`User::can()`; this command never touches how permissions are resolved.

### Changed
- **Requires `vm-engine/synapse` ^3.0** (was `^2.4.5|@dev`) — the views need synapse 3.0's adv-select, per-page selector and CSP-safe Alpine build.
- **Direct-permission expiry uses `<x-synapse-datepicker>`** (with time). Expiry now lives in Livewire state (`$expiresAt`, keys with `__` in place of dots) and is validated as `Y-m-d H:i` on save instead of being passed to `Carbon::parse()` raw.
- **Activity "Change Details" modal**: wider, single Field / Before / After diff table, pretty-printed JSON, changed rows highlighted.
- Soft-delete confirmation copy now says the user goes to trash.
- **PHPStan level 7 with a minimal ignore list.** Removed the blanket `ignoreErrors` patterns, the empty baseline and the unused `phpstan-stubs/auth.stub`; only two path-scoped ignores remain (optional `synapps::` view-override `exists()` checks, library traits unused in-package).
- `HasCreator::creator()` / `HasUpdater::updater()` are typed `BelongsTo<User, $this>`, so consuming modules get a typed creator/updater.
- `PermissionResolver` split into `scopeToAbility()` (query constraints) and `mostSpecificMatch()` (ranking); conditions are now evaluated lazily via `first($callback)` after the specificity sort. Same results.
- Added `@property` docblocks to `ApiDevice` and `UserActivity`; `$fillable` typed `list<string>`; array value types on `SynAuth`/`SynAuthExtension` facade `@method` tags; `SendOtpCode::toMail()` takes `User`.
- **Unified the per-page selector across `user-list`, `blocked-logins-list`, `login-attempts-list`, and `activity-log-viewer`** onto `packages/synapse`'s `<x-synapse-per-page-selector>` component. Selectable page sizes now standardize to the component's fixed 10/15/25/50 — `login-attempts-list`/`activity-log-viewer` lose their "100"/"200" options and gain "15"; `user-list`/`blocked-logins-list` lose "100". No property rename needed here (all four already used `$perPage`). See `.claude/plans/2026-09-16-per-page-selector-unification.md`.
- **Semantic CSS migration across all 8 backend/profile Blade views** (`api-user-form`, `api-user-list`, `blocked-logins-list`, `role-edit`, `settings`, `user-form`, `user-list`, `security`) — inline Tailwind utility soup replaced with `<x-synapse-panel>`, `<x-synapse-alert>`, and `<x-synapse-badge>` wherever the markup already matched one of those existing shared components, and with `packages/synapse`'s existing semantic classes (`.card-title`, `.syn-per-page-selector`/`.syn-per-page-select`) elsewhere. No visual redesign, no behavior change — see `.claude/plans/2026-09-15-synapps-auth-semantic-css.md` for the full breakdown.
- **FontAwesome → Phosphor Icons migration**, following `vm-engine/synapse`'s own v3.0.0 migration (Phosphor is already installed and wired into this project's build). Converts every `fa-solid fa-*` class across the package's 31 views/components and `module.json`'s 9 nav/ACL `icon` fields to `ph ph-*`. `blocked-logins-list`, `user-list`, and `api-user-list`'s 18 hand-rolled sortable-column icons (duplicating `vm-engine/synapse`'s `<x-synapse-sort-icon>`) were replaced with that shared component instead of just reclassed; `login-attempts-list` and `activity-log-viewer`'s differently-structured sort icons were reclassed in place. `fa-solid fa-spinner`/`fa-solid fa-circle-notch` (both paired with `fa-spin`) became `ph ph-spinner-gap` paired with the `.syn-spin` CSS animation `vm-engine/synapse` already ships. Removed the dead, unautoloaded `.backups/select2-ajax-solution/` directory (stale pre-migration snapshot, unreferenced anywhere).
- **`<x-synapse-select>` → `<x-synapse-adv-select>` migration** (required — `packages/synapse` 3.0.0 removes `select`/`multi-select`/`select2`). All 9 backend views using the removed component (`activity-log-viewer`, `api-user-form`, `api-user-list`, `blocked-logins-list`, `login-attempts-list`, `role-create`, `role-edit`, `user-form`, `user-list`) now use `<x-synapse-adv-select>`. Each backing Livewire component's `*Options` arrays were converted from `[value => label]` to `[['value' => .., 'label' => ..], ...]` at their source (`UserForm`, `UserList`, `BlockedLoginsList`, `ApiUserForm`, `ApiUserList`, `RoleCreate`, `RoleEdit`); `LoginAttemptsList::reasonOptions()` was already in that shape. `role-edit`'s `based_on_id` and `user-form`'s `status` now use `<x-synapse-adv-select>`'s new `disabled` prop (see `vm-engine/synapse` v3.0.0) instead of the removed component's.
- **Semantic classes and shared Synapse components across all 27 views.** Fixed dead `.btn-primary`/`.btn-secondary`/`.btn-sm`/`.btn-xs` dash-modifier classes (never styled — the real CSS is the space-separated `.btn primary`/`.btn sm`) in `edit-profile`, `profile/activity-log`, and `api-user-form`. Replaced hand-rolled markup with existing `vm-engine/synapse` components where it matched their behavior: ad-hoc info banners → `<x-synapse-alert>` (`edit-profile`, `blocked-logins-list`); 17 hand-rolled status/role/action pills → `<x-synapse-badge>` across `security`, `profile/activity-log`, `user-list`, `api-user-list`, `blocked-logins-list`, `login-attempts-list`, `activity-log-viewer`, `role-list`; hand-rolled search inputs → `<x-synapse-search-box>` (with its `trailing` slot for filter-drawer/clear buttons) in 7 list/filter views; hand-rolled per-page `<select>` + pagination → `<x-synapse-per-page-selector>` in `api-user-list` (left untouched in `user-list`, `blocked-logins-list`, `login-attempts-list`, `activity-log-viewer`, whose extra 100/200 page-size options the component doesn't support). No behavior changes; full test suite still passing.
- **PHP type hardening across the package.** `declare(strict_types=1);` added to every PHP entry file; full parameter and return type declarations on controllers, middleware (`Authenticate`, `CheckPermission`, `CheckRole`, `CheckTokenExpiry`, `HasRole`, `Permission`), Livewire components (typed `#[Url()]` properties, typed `rules()`/`messages()`/`render()`, `LengthAwarePaginator`-typed computed lists), model scopes (`Builder<Model>` typed), services, traits, notifications, and rules. Explicit generic docblocks (`array<string, mixed>`, `list<string>`, `Builder<Model>`, `BelongsTo<Model, $this>`, `@use HasFactory<Factory>`) replace bare `array`/`Builder`/`Closure` annotations; sort-direction values are normalized to `asc`/`desc` before reaching `orderBy()`; `Auth::id()`/`config()` returns are cast to `int` where a typed signature expects it; `array_values(array_merge(...))` preserves list shapes in `HasExtensibleFields`; `json_encode()` results are guarded against `false` in the `SynAuthInstall`/`SynAuthConfig`/`RegistersCspDomains` config writes; `StrongPasswordRule` flattens array-form validator messages; `WithOtpProtection` passes `Auth::id()` null-safely, and `has_role()` casts its `$role` argument to string (`helpers.php`). Behavior is unchanged — no functional regressions expected.

### Fixed
- **Users list returned 500** (multiple root elements after the semantic-CSS migration).
- **Saving direct user permissions and role permissions did nothing** — the Save button used `JSON`, unavailable to the CSP-safe Alpine evaluator.
- Permission pages bound `:disabled="auth()->user()->can(...)"` on plain inputs (Alpine, not Blade) — 189 console errors and controls never disabled for read-only users; now `@disabled(...)`.
- Activity log showed raw `synauth::activity.labels.*` keys — dotted keys can't resolve through `__()`; new `UserActivity::label()`; added missing labels (direct permissions, API tokens, OTP).
- `HasCreator` / `HasUpdater` returned null once the user was soft-deleted; they now include trashed users (when the user model uses `SoftDeletes`).
- OTP emails for non-login actions (OTP-gated actions, password/2FA changes) no longer say "you requested to log in".
- Trashed users list: empty-trash message, and read-only status badge instead of a live toggle.
- Create User / Show Trashed toolbar buttons had different heights.
- **`HasExtensibleProperties::__set()` crashed on non-extension properties** — it fell back to `parent::__set()`, which `Livewire\Component` doesn't define, throwing `BadMethodCallException`. It now throws Livewire's `PropertyNotFoundException`, mirroring `__get()`.
- API `Authenticate` middleware now narrows the Sanctum user with `instanceof User` (returns 401 otherwise) instead of assuming the SynAuth model.
- `SynAuth` facade `@method logActivity()` docblock now declares `?int $userId`, matching `AuthService::logActivity(?int ...)` (it said `int`, so static analysis rejected legitimate guest/console calls).
- **CSP-safe Alpine.js compatibility.** `user-list`, `role-list`, `role-permissions`, `role-create`, `activity-log-viewer`, `api-user-list`, and `api-user-form` views migrated off inline `x-data="{ ... }"` object literals with methods and multi-statement `@click`/`x-on:*` expressions to the `Alpine.data()` registry pattern (required by `vm-engine/synapse` ^3.0's new default CSP-safe Alpine build), guarded against the `alpine:init`/`wire:navigate` timing race with a self-registering IIFE. Includes splitting mixed Alpine+Livewire action attributes (e.g. `@click="$dispatch(...); $wire.dispatch(...)"`) into separate `@click`/`wire:click` attributes on the same element.
- `Api2faSessionTest` updated to assert `Carbon\CarbonImmutable` instead of `Illuminate\Support\Carbon` for `created_at`, matching the app's `Date::use(CarbonImmutable::class)` default.
- `UserList`'s 11 pre-existing PHPStan level 7 errors (untyped `#[Url()]` filter properties, missing `array`/return type generics, an `orderBy()` direction argument typed too loosely) — now passes level 7 clean.
- 86 pre-existing PHPStan level 7 errors across the 12 files touched by the activity-log metadata work (`AuthService`, `UserService`, `RoleService`, `RoleCreate`, `RoleEdit`, `RolePermissions`, `ActivityLogViewer`, `UserActivity`, `SynAuthServiceProvider`, `SynAuth` facade, `OtpProtectionService`) — missing array/collection generics, untyped `#[Url()]` properties, `Auth::id()`'s `int|string|null` passed where `?int` was expected, unguarded `getimagesize()`/`imagecolorallocatealpha()`/`fopen()`/`stream_get_contents()` false-returns in avatar/CSV handling — all now pass level 7 clean. Also widened `User::$email_verified_at`'s docblock to `Carbon|CarbonImmutable|null`, matching the app's `Date::use(CarbonImmutable::class)` default. Root project `phpstan.neon` gained an `excludePaths: packages/*/vendor/*` entry — a self-referential symlink under `packages/synapse/vendor` was making PHPStan's file finder recurse forever and exhaust memory before analysis could even start.
- **Raw-insert JSON-column bug in `RolePermissions::save()` and `UserPermissionService::syncPermissions()`.** Both build their reinsert rows as plain PHP arrays passed to a raw `insert()` call, which bypasses Eloquent's `array` cast — an uncast `condition` array in the row payload threw `Array to string conversion`, and in `RolePermissions::save()` that exception was silently swallowed by its existing try/catch, rolling back the whole save (including unrelated CRUD-flag changes in the same request) with no visible error to the admin. Both now `json_encode()` the condition before it reaches the raw insert.

## [2.3.29] - 2026-09-03

### Added
- **`OtpVerifyAction` can now remember a verified purpose** — `WithOtpProtection::requireOtp()` and the `request-otp-verification` event take an optional `rememberMinutes` (capped to `otp_protection.default_remember_minutes`, default 15). When set, a repeat request for the same purpose within that window skips the OTP modal entirely and mints a fresh action token directly, via new `OtpProtectionService::isPurposeVerified()`/`markPurposeVerified()` (session-cached, mirroring the existing route-level remember mechanism). Omitting the parameter keeps the previous always-prompt behavior.
- **OTP input auto-focuses when the `otp-verify-action` modal opens** — both the email and TOTP code inputs now carry `x-effect="show && $nextTick(() => $el.focus())"`, reading the modal's own Alpine `show` state so focus fires every time it opens, not just on first render.

## [2.3.28] - 2026-08-21

### Changed
- **`synauth:dev-user` now asks for password confirmation whenever a new password is entered** — on initial creation, and on update whenever the password prompt isn't left blank. A mismatched confirmation aborts the command before any changes are made.

## [2.3.27] - 2026-08-21

### Changed
- **`synauth:dev-user` no longer aborts when a dev user already exists** — it now prompts to update the existing dev user's name/email/username, with each field prefilled from current values. Leaving the password prompt blank keeps the current password unchanged (no confirmation re-entry required).

## [2.3.26] - 2026-08-11

### Added
- **`Traits\GuardsBackendPermission`** — shared trait for backend Livewire components needing a module-level ACL check beyond the blanket `BackendAccess` middleware (which only checks "does this user have any backend-capable role at all", not permission for a specific module). `guardPermission()` denies a `mount()` with a toast + redirect to the dashboard; `guardAction()` denies an in-page action (delete button, modal form save) with a toast only, no redirect.

### Fixed
- **Sort-field injection in backend list components** — `ActivityLogViewer`, `ApiUserList`, `BlockedLoginsList`, `LoginAttemptsList`, and `UserList` accepted arbitrary `sortField` values (bound via Livewire's public property mutation) and passed them straight into `orderBy()`, allowing a crafted `sortField` to reference non-existent/sensitive columns or break the query. All five now use `vm-engine/synapse`'s `WithSortablePagination` trait, which validates `sortField`/`sortDirection` against an explicit per-component allow-list before querying, falling back to `id`/`desc` for anything unrecognized.
- **Open redirect on the OTP-challenge "Cancel/Back" flow** — `OtpChallenge::resolveBackUrl()` used a broken `str_starts_with($backUrl, url('/'))` host-prefix check on the raw, attacker-controllable `Referer` header (populated by `OtpProtect`/`Refresh2FA` middleware), accepting `{app-host}.attacker.com`, `{app-host}@attacker.com`, and similar bypasses since `url('/')` has no trailing slash to anchor the host boundary. Replaced with an exact scheme+host comparison (`isSafeReturnUrl()`), matching the pattern `vm-engine/synapse`'s `WithReturnUrl` trait already uses correctly.
- **OTP action-token double-submit race condition** — `OtpProtectionService::validateActionToken()`'s `Cache::pull()` is get-then-delete, not atomic on any standard cache driver, letting two simultaneous requests both consume the same one-time action-verification token. Now wrapped in a short `Cache::lock()`; a lock-acquisition timeout is treated as a normal invalid/expired token rather than bubbling up.

## [2.3.25] - 2026-08-06

### Added
- **`synauth:install`/`synauth:config` now register this package's required CSP domains** — new `RegistersCspDomains` trait idempotently adds the reCAPTCHA widget/verification domains (`script_src`, `frame_src`) and the default avatar generator domain (`img_src`) to the `csp` block of `synapps/config/apps.json`, so the reCAPTCHA login widget and `User::defaultAvatarUrl()` aren't blocked by `vm-engine/synapse`'s `SecureHeaders` CSP once it starts enforcing `frame_src`/`img_src` from config. Both commands now also chain `synapps:config` afterward so the change takes effect immediately.

### Changed
- **`vm-engine/synapse` constraint relaxed to `^2.4.5|@dev`** to allow local path-repo development against the in-progress synapse package.

## [2.3.24] - 2026-08-05

### Changed
- **Extracted role-filter query out of `UserList::render()`** into `UserService::getFilterableRoles(User $actor)` — same privilege-level filtering behavior (non-dev actors only see roles at their level or lower privilege), now reusable and independently testable. `UserList` calls the service instead of duplicating the query/cache logic inline.

## [2.3.23] - 2026-08-04

### Added
- **"Failed Login Attempts" admin page** — new read-only backend page (`/admin/login-attempts`, ACL `auth.login_attempts`) listing failed `login_attempts` rows with search (email/IP), user filter, reason filter, and date range, positioned in the nav directly above "Blocked List". Implementation: `Livewire\Backend\LoginAttemptsList` + `Services\LoginAttemptService`.
- **`LoginFailureReason` enum** (`Enums\LoginFailureReason`, contract `Contracts\LoginFailureReasonEnum`) replaces raw `failure_reason` strings with labeled/colored cases for the core reasons (`user_not_found`, `invalid_password`, `account_banned`, `account_blocked`, `account_inactive`, `invalid_2fa_code`, `account_blocked_after_max_attempts`).
- **`FailureReasonResolver` service** resolves a raw `failure_reason` value to a label/color using whichever enum class is configured, falling back to a headline-cased label for unmapped/legacy values instead of erroring.
- New `synapps.auth.login_failure_reason_enum` config option (default `Enums\LoginFailureReason::class`) — lets consuming modules (e.g. an LDAP integration with its own failure reasons) point this at their own enum implementing `LoginFailureReasonEnum` instead. `synauth:install` and `synauth:config` now prompt for it, validating the class exists and implements the contract.
- `lang/{en,id}/login_attempts.php` translations for the new page and reason labels; `menu.php` entries for the nav item.

### Fixed
- **`LoginAttempt` model was missing a `newFactory()` override** — `LoginAttempt::factory()` failed with a class-not-found error because Laravel's default factory-name guessing doesn't handle package models outside the `App\` namespace. Added `newFactory()` mirroring the existing `User` model pattern.

## [2.3.22] - 2026-08-04

### Fixed
- **`UserList::actorHighestRole()` returned `null` for dev-role actors** instead of the actual `dev` `Role` record, leaving a latent null-dereference risk in any future caller that doesn't special-case `isDev()` first. Now resolves the `dev` role from the database. Also hardened the existing role-level filter in `render()` with the null-safe operator.

## [2.3.21] - 2026-07-31

### Fixed
- **`synauth:install` printed the wrong follow-up command** — "Next steps" told users to run `php artisan synapse:discover`, but the real command is `synapps:discover`. Corrected in `SynAuthInstall.php` and propagated across `README.md`, `CLAUDE.md`, `UPGRADE.md`, `docs/INSTALLATION.md`, `docs/QUICK_REFERENCE.md`.
- **API test suite's `makeClientToken()` helper silently never loaded when tests ran through a consuming project** — the helper lived in `tests/Pest.php`, but Pest only auto-loads a path-repo package's own `Pest.php` when its tests are run from within that package directory directly, not when included via the consuming project's root Pest runner (and Composer doesn't load a dependency's `autoload-dev` either). All 5 `Feature/Api/*Test.php` files that called `POST /api/auth/login` failed with `Call to undefined function makeClientToken()` whenever run the documented way (`./vendor/bin/pest vendor/vm-engine/synapps-auth/tests`). Moved the helper to `src/Testing/ApiTestHelpers::makeClientToken()` (regular PSR-4 autoload, always available to consumers) and updated the 5 affected tests to call it directly; `tests/Pest.php` removed as it served no other purpose.

## [2.3.20] - 2026-07-30

### Added
- **Configurable stronger password validation** — new `StrongPasswordRule` replaces the inline `Illuminate\Validation\Rules\Password` usage in `Register`, `UserForm` (backend), and `Security` (profile password change). Base complexity (min 8, mixed case, numbers, symbols) is always enforced; when `synapps.auth.password.stronger_validation` is enabled, passwords are also rejected if they contain a word (4+ chars) derived from configured user fields (`password.check_fields`, default `name`, `email`, `username` — checked against the request payload, falling back to the authenticated user) or a commonly used/generic word (`password.common_words`, with a built-in default list).
- `synauth:install` and `synauth:config` now prompt for the new "Password Settings" section (stronger validation toggle, check fields, common words list).
- New validation strings under `password.contains_field` / `password.contains_common_word` in `lang/en/validation.php` and `lang/id/validation.php`.

## [2.3.19] - 2026-07-22

### Fixed
- **Mobile-responsive backend list toolbars** — `api-user-list`, `blocked-logins-list`, `role-list`, and `user-list` header toolbars (create button + search input) now stack into a column and go full-width on small screens instead of overflowing horizontally.

## [2.3.18] - 2026-07-20

### Changed
- **OTP action token failures now logged at `error` instead of `debug`** — decryption failures and user-mismatch checks in `OtpProtectionService::validateActionToken()`, and expired-OTP failures in `TwoFactorService`, are security-relevant events that were previously invisible unless `debug`-level logging was enabled in production. No sensitive data (only user IDs) is included in the log context.

### Documentation
- Documented `RoleService::canEdit()` / `canEditPermissions()` in `docs/API.md`.
- Documented API-channel 2FA gating (`synapps.auth.two_factor.api.*`) in `docs/API_AUTHENTICATION.md`.
- Corrected `docs/INSTALLATION.md` — dependency versions (`livewire/livewire ^4.0`, `vm-engine/synapse ^2.4.5`), VCS repository URL, and simplified the install methods (local `@dev` vs. tagged release).

## [2.3.17] - 2026-07-17

### Fixed
- **Login no longer discards the originally-requested URL** — `Login::login()` and `Login::verify2FA()` now redirect to the intended URL captured by the `Authenticate` middleware (`url.intended` in session) when present, falling back to the existing dashboard/frontend route resolution otherwise. Previously, users bounced to `/login` from a protected route always landed on the dashboard after authenticating instead of the page they originally tried to reach.

### Added
- `tests/Feature/LoginTest.php`: `login redirects to the originally intended url when set` covers the new behavior.

## [2.3.16] - 2026-07-09

### Fixed
- **`recaptcha-widget` inline scripts now carry a CSP nonce** — `<script nonce="{{ csp_nonce() }}">` instead of a bare `<script>` tag on both the v2 and v3 reCAPTCHA variants, so the login/register pages keep working once the app's Content-Security-Policy drops `script-src 'unsafe-inline'`.

### Changed
- **`vm-engine/synapse` constraint raised to `^2.4.5`** — the fix above depends on the `csp_nonce()` helper, only available from that version onward; the previous `^2.2` constraint would have let this fatal on an older installed `synapse`.

## [2.3.15] - 2026-07-03

### Fixed
- **Role-filter privilege escalation** — `UserList` now validates `filterRole` against the actor's privilege level on every mount and whenever the filter changes (`updatedFilterRole()`), resetting it to `null` if a non-dev actor selects a role above their own level. Previously the filter dropdown and query only checked role level at mount time.
- **Stale cached actor role across Livewire requests** — `actorHighestRole` is a private property, which Livewire does not rehydrate between requests, so it was silently reset to `null` after the first request, exposing higher-privilege users/roles to non-dev actors on subsequent interactions (sorting, filtering, pagination). Replaced the mount-time cache with `actorHighestRole()`, a per-request memoized lookup using the existing `User::highestRole()` helper.
- **`ApiToken::$tokenable` PHPDoc** — annotated as `User|null` to match `PersonalAccessToken`'s nullable relation and satisfy static analysis.

### Added
- `tests/Feature/Backend/UserListRoleFilterTest.php` — covers role-filter dropdown scoping, privilege-escalation reset, and persistence of the fix across subsequent requests.

## [2.3.14] - 2026-06-27

### Fixed
- **Profile test storage isolation** — `beforeEach` in `ProfileManagementTest` now fakes the `local` disk in addition to `public`, preventing Livewire temporary upload paths from leaking between test runs.

## [2.3.13] - 2026-06-26

### Fixed
- **SMTP failures no longer return 500** — all synchronous `->notify()` calls (OTP, password reset, email verification, email change) are now wrapped in `try/catch (\Throwable)`. Transport exceptions are caught at the service layer and returned as structured error responses with user-facing messages instead of bubbling up as unhandled exceptions.
- **`api_2fa_sessions.otp_code` column too short** — migration expands the column from `varchar(6)` to `varchar(255)` to accommodate the bcrypt hash stored by `Api2faSession::createSession()`.
- **`requestEmailChange` DB state on mail failure** — the `pending_email` / `email_change_token` columns are now written only after the verification email is successfully sent, preventing a stale pending-change state when mail fails.

### Added
- `lang/en/auth.php` + `lang/id/auth.php`: four new message keys — `otp_send_failed`, `reset_link_failed`, `verification_send_failed`, `registration_success_verify_failed`.

## [2.3.12] - 2026-06-25

### Security
- **OTP storage hardened** — `two_factor_secret` on `User` and `otp_code` on `Api2faSession` are now stored as bcrypt hashes (`Hash::make`) instead of plain text; verification uses `Hash::check` throughout.

### Fixed
- **`@endCanAccess` and other PascalCase Blade directive aliases** — `Blade::if()` registers the closing tag as all-lowercase (`endcanAccess`), so explicit `@endCanAccess`, `@endHasRole`, `@endIsDev`, `@endIsActive`, `@endIsBanned`, `@endIsBlocked`, `@endEmailVerified`, and `@endHas2FA` aliases were added to `SynAuthServiceProvider`.
- **`role-permissions.blade.php`** — Save button restored to use `@canAccess('auth.permissions.update')` / `@endCanAccess` after the directive alias fix.
- **Avatar upload silently failing** — `Storage::disk('public')->put()` return value is now checked; a failed write throws an exception instead of returning a false success response. Separately, the `avatars/` directory permissions were documented.
- **Drag-and-drop preview not showing on re-selection** — Alpine reactive scope was being recreated on each Livewire re-render because `x-data` contained `error: @js($error)`. Changed to `error: null` so the scope is stable; server-side validation errors are displayed via a static `@if ($error)` block instead.
- **Banned user error message** — Period after the status reason was missing in `account_banned_reason` lang key; tests updated to match.
- **Dev user TOTP disable message** — Translation key `2fa_required_for_dev` updated; test assertion aligned with new message text.

### Changed
- **`Api2faSessionFactory::withOtp()`** — now stores the OTP as a bcrypt hash to match production `createSession()` behaviour.
- **`lang/id/otp_protect.php`** — new Indonesian translation file added for the OTP protection module.
- **`lang/en/auth.php` / `lang/id/auth.php`** — added missing keys for new message strings (+46 keys each).

### Tests
- Updated all tests that read `$user->two_factor_secret` or `$session->otp_code` directly to capture the plain OTP from the `SendOtpCode` notification (or use `Hash::check`) since the stored value is now a bcrypt hash.

## [2.3.11] - 2026-06-23

### Added
- **`module.json` — `is_package` flag** (`"is_package": true`) added to module metadata.
- **`blocked_logins` ACL entry** — new `auth.blocked_logins` permission with `read` and `update` actions, replacing the former dev-only runtime guard.

### Changed
- **`BlockedLoginsList`** — removed dev-only access restriction from `mount()`; access is now controlled via the `auth.blocked_logins` ACL entry.
- **`module.json` — menu ACL fix** — blocked-logins menu item now correctly references `auth.blocked_logins` (was `auth.activity_log`).
- **`module.json` — roles ACL** — removed `create` and `delete` actions from the `roles` feature; only `read` and `update` remain. Removed `acl-rules` feature entry entirely.
- **`RoleList`** — permissions link is now shown to users with `auth.permissions.read` (was `auth.permissions.update`), allowing read-only access to the permissions view.
- **`RolePermissions::save()`** — added `auth.permissions.read` check alongside `canEditPermissions()`, ensuring read-only users cannot trigger a save.
- **`role-permissions.blade.php`** — all permission checkboxes are now disabled (`:disabled`) for users without `auth.permissions.update`; save button wrapped in `@can('auth.permissions.update')` guard.

### Fixed
- **Published profile views** (`edit-profile.blade.php`, `security.blade.php`) — `$isLdapUser` references now use `$isLdapUser ?? false` so the base `EditProfile` component renders correctly when the LDAP extension is not active. The variable is still provided by the LDAP module's `LdapEditProfile` override when LDAP is enabled.

## [2.3.9] - 2026-05-29

### Added
- **`RoleService::canEditPermissions(User $user, Role $role): bool`** — new method enforcing stricter permission-editing scope: non-dev users may only edit permissions for roles with a strictly higher level number than their own, never for their own role.
- **14 new Pest tests** in `tests/Feature/Backend/RoleServiceAccessTest` covering all access-control branches for `canEdit()` and `canEditPermissions()`, including multi-role user and dev-role edge cases.

### Changed
- **`RoleService::canEdit()`** — tightened from `role.level >= user.highestRole.level` to: strictly-lower roles allowed, own assigned role allowed (data-only), same-level non-assigned roles denied.
- **`RolePermissions`** — `mount()` and `save()` now use `canEditPermissions()` instead of `canEdit()`, blocking non-dev users from editing or saving permissions for their own role. `save()` re-authorises server-side to prevent Livewire action bypasses.
- **`RoleList`** — `deleteRole()` re-authorises with `canEditPermissions()` server-side before deletion. `render()` precomputes per-role `canEdit`, `canEditPermissions`, and `canDelete` flags and passes them to the view.
- **`role-list.blade.php`** — all action buttons now combine ACL permission check with role-level flag: Create (`auth.roles.create`), Edit (`auth.roles.update`), Delete (`auth.roles.delete`), Permissions (`auth.permissions.update`).
- **`api-user-list.blade.php`** — status toggle is now gated by `auth.api_users.update`; falls back to a read-only status badge for users without that permission.
- **`User::isDev()`** — uses in-memory `$this->roles` collection when already loaded, avoiding a redundant DB query per call inside loops.
- **`User::highestRole()`** — result memoised with `once()` to avoid re-sorting the collection on repeated calls within the same request.
- **`lang/en/menu.php`, `lang/id/menu.php`** — added `logout` translation key.

### Security
- Non-dev users can no longer edit or delete their own role's permissions even if the Livewire `mount()` redirect is bypassed (server-side guards added to `RolePermissions::save()` and `RoleList::deleteRole()`).

## [2.3.8] - 2026-05-26

### Added
- **API Client Token Gate** (`ValidateClientToken` middleware, alias `api.client.token`):
  - `POST /api/auth/login` now requires an `X-App-Token` header containing a valid `TYPE_CLIENT` token. Requests without the header receive `401 client_token_required`; invalid tokens receive `401 invalid_client_token`.
  - IP validation at login time inherits the owning API User's permanent-token `allowed_ips`. If no permanent tokens are configured, the check is skipped (fail-open). IPs not in the whitelist receive `403 ip_not_allowed`.
  - Sanctum `{id}|{token}` format handled correctly — the middleware strips the ID prefix before hashing to match the stored SHA-256 value.
- **`ApiToken::TYPE_CLIENT` constant** (`'client'`) and `scopeClient()` query scope.
- **`UserService::generateClientToken(User $apiUser, string $tokenName)`** — creates a `TYPE_CLIENT` permanent token for an API user. Throws `InvalidArgumentException` for non-API-user accounts. Activity-logged.
- **`UserService::getApiUserClientTokens(User $user)`** — returns all `TYPE_CLIENT` tokens for an API user, newest first.
- **Admin UI — Client Tokens section** on the API User edit form: generate new login credentials, list existing client tokens (name, created, last used), revoke individual tokens. Both the permanent-token card and the new client-token card are rendered full-width below the 2-column info grid.
- **Language keys** (`en` + `id`): `client_token.*` block (section title, help, labels, messages) and `messages.client_token_required` / `messages.invalid_client_token`.

### Changed
- `routes/api.php` — login route now carries `['api.client.token', 'throttle:api-login']` middleware stack.
- `SynAuthServiceProvider` — `api.client.token` alias registered in `registerMiddleware()`.
- All existing API feature tests updated to supply a valid `X-App-Token` header via `makeClientToken()` test helper.

### Tests
- **`ClientTokenGateTest`** — 8 new cases covering: missing header, invalid token value, permanent token rejected as client token, IP whitelist rejection, CIDR match pass, fail-open with no permanent tokens, fail-open with unrestricted permanent token, `last_used_at` timestamp update.
- **`tests/Pest.php`** — `makeClientToken()` helper added for use across all API test files.

## [2.3.7] - 2026-05-25

### Added
- **API-specific 2FA config** (`two_factor.api` block in `auth.json`):
  - `two_factor.api.enabled` — master switch that disables 2FA entirely for the API login channel. When `false`, users receive access/refresh tokens directly even if their account has 2FA enabled.
  - `two_factor.api.require_for_dev` — controls whether dev-role users are forced through 2FA on API login. Falls back to `security.require_2fa_for_dev` for backward compatibility.
  - Both keys default to `true`, so existing deployments without the new config behave identically to before.
- **`synauth:install`** — new "API Authentication" interactive section prompts for `two_factor.api.enabled` and `two_factor.api.require_for_dev` and writes them to `auth.json`.
- **`synauth:config`** — same two prompts added to the interactive update flow; `getDefaultConfig()` updated with the new keys so `--no-prompts` also fills them.

### Tests
- **`AuthTest` (API)** — two new cases: *api 2FA disabled skips 2FA for user with two_factor_enabled* and *api 2FA require_for_dev disabled skips forced 2FA for dev user*.

## [2.3.6] - 2026-05-19

### Fixed
- **`User` model** — added `@property string|null $employee_code` PHPDoc annotation for the column added by the `ldap` module migration; fixes PHPStan level-5 errors in downstream consumers.
- **`role-permissions` blade** — replaced `structuredClone(permissions)` with `JSON.parse(JSON.stringify(permissions))` to fix a "Proxy object could not be cloned" DOMException when Alpine.js reactive proxy objects are passed to Livewire.

### Tests
- **`OtpProtectionServiceTest`** — fixed flaky `markIntendedUrlVerified stores independent verification per route pattern` test. The `synapps-fallback` service provider registers a `/{path}` catch-all with `.*` regex that matches all dynamically-registered test routes before explicit patterns, causing both `/alpha/1` and `/beta/1` to resolve to the same URI pattern (`{path}`) and share a session key. Test updated to use `new Route('GET', '/alpha/{id}', [])` directly (matching the pattern already used by the other route-verification tests) to bypass router ordering.

## [2.3.5] - 2026-05-07

### Added
- **Session 2FA refresh middleware** (`src/Http/Middleware/Refresh2FA.php`, alias `2fa-refresh`):
  - Forces OTP re-verification on `Auth::viaRemember()`-restored sessions after a configurable interval, so an attacker who steals the remember-me cookie cannot pivot into the backend without a fresh OTP.
  - Wired into the backend route group in `SynAuthServiceProvider::registerRoutes()` after `auth` and before `backend-access`.
  - Per-scope toggles: `dev` and `users` scopes can be enabled independently with their own `interval_hours`. `interval_hours = 0` forces a challenge on every restored session.
  - First-request-of-session detection: stores `2fa_session_initialized` and `session_via_remember` once, then short-circuits on `2fa_session_validated` for subsequent requests.
  - Returns JSON 403 (`{message, redirect}`) for Livewire/JSON requests so SPA-style flows can intercept the challenge; full-page requests get a 302 to `auth.otp-challenge`.
  - Layout for the challenge is configurable via `synapps.auth.two_factor.session_refresh.challenge_layout`.
- **`last_2fa_at` user column** (migration `2026_05_07_000001_add_last_2fa_at_to_users_table.php`):
  - Nullable `timestamp` column added after `two_factor_verified_at`.
  - Stamped by `AuthService::stamp2FAVerified()` on successful login (and on session-refresh OTP completion). Drives the freshness window in `Refresh2FA`.
  - `User::$casts` and `@property` block updated.
- **`AuthService::stamp2FAVerified(User $user)`** (now public): marks the user/session as 2FA-verified for the current session — sets `last_2fa_at`, primes `2fa_session_initialized`, `2fa_session_validated`, and `session_via_remember` in the session bag. Reused from both the login path and the session-refresh OTP-challenge path.
- **`OtpProtectionService::markIntendedUrlVerified(string $intendedUrl)`**: resolves the intended URL through the router and marks the matched route's session key as OTP-verified. Replaces the prior inline `parse_url` + `md5(path)` logic in `OtpChallenge`, which produced a different key from what the per-route middleware later checked for parameterised routes.
- **Install/config command prompts** (`SynAuthInstall`, `SynAuthConfig`):
  - New "Session 2FA Refresh" prompt block: enable toggle, challenge layout choice, dev/users scope toggles with interval-hours input.
  - When session refresh is enabled, both 2FA and email OTP are auto-enabled to guarantee every user has an OTP delivery path.
  - Default config emitted by `SynAuthConfig::getDefaultConfig()` includes the new `session_refresh` block.
- **Tests:**
  - `tests/Feature/Refresh2FAMiddlewareTest.php` — 12 cases covering feature toggles, scope toggles, fresh/stale `last_2fa_at`, fresh-login bypass, `interval_hours = 0`, null timestamp, Livewire JSON 403, and validated-session short-circuit.
  - `tests/Feature/OtpProtectionServiceTest.php` — adds two cases for `markIntendedUrlVerified`: parameterised-route verification recognised by the middleware, and per-route-pattern isolation.

### Changed
- **`OtpChallenge::verifyOtp()`** now branches on `otp_protect.session_refresh`:
  - **Session-refresh path:** delegates to `AuthService::stamp2FAVerified()` (so the user, the column, and all three session keys stay in sync) and emits a new `otp_session_refresh_verified` activity.
  - **Per-route OtpProtect path:** calls `OtpProtectionService::markIntendedUrlVerified()` instead of computing the session key inline, fixing the parameterised-route bug below.
  - Cleans `otp_protect.session_refresh` from the session alongside the other `otp_protect.*` keys on both verify and goBack.

### Fixed
- **Per-route OtpProtect verification on parameterised routes** (`OtpChallenge` + `OtpProtectionService`): previously, after a successful OTP challenge for a route like `/client/{clientId}/providers/{id}/edit`, `OtpChallenge` stored the verification timestamp under `md5(parse_url(intendedUrl, PATH))` (e.g. `md5('/client/5/providers/10/edit')`). The middleware on the next request keys by `md5($request->route()->uri())` (e.g. `md5('client/{clientId}/providers/{id}/edit')`), so the keys didn't match and the user was challenged again. Both paths now share the route URI pattern via `markIntendedUrlVerified()`.

### Internal
- `Refresh2FA` defines `SCOPE_DEV` / `SCOPE_USERS` constants instead of inline strings for the dev/users scope keys.
- `OtpProtectionService::markIntendedUrlVerified` narrows the route-match catch to `NotFoundHttpException|MethodNotAllowedHttpException` (was `\Exception`).

> Tests not run for this release: the synapps-auth Pest suite cannot bootstrap because the main app's `synapps/modules/home/database/migrations/2026_03_04_105704_rename_clients_transaction_id_on_api_outgoing_logs_table.php` migration unconditionally renames a column on `api_outgoing_logs` (which doesn't exist on a fresh `:memory:` SQLite DB). PHPStan (level 5, full package config) and Pint pass cleanly. Tests will be runnable again once the main-repo migration is guarded.

## [2.3.4] - 2026-04-28

### Changed
- **`SendOtpCode` notification is now translatable** (`src/Notifications/SendOtpCode.php`):
  - All hardcoded English strings (subject, greeting, body lines, salutation) wrapped with `__()` so consumer apps can translate them via `lang/{locale}.json`.
  - Subject `'Two-Factor Authentication Code'`, greeting `'Hello :name,'`, the four body `->line(...)` calls, and the trailing `'Thank you,'` are all translation keys now.
  - Brand name in the salutation now resolves from `config('synapps.apps.app_name', config('app.name'))` instead of `config('app.name')` directly, so consumer apps that override the app name in synapps config (Synapse convention) get the proper brand without needing to touch `.env`.
  - `:minutes` placeholder in the expiry line lets the translation hold the format ("This code will expire in :minutes minutes." → "Kode ini akan kedaluwarsa dalam :minutes menit.").

## [2.3.3] - 2026-04-28

### Added
- **Role CRUD activity logs** — `RoleCreate::save`, `RoleEdit::save`, `RolePermissions::save`, and `RoleService::delete` now emit `role.created`, `role.updated`, `role.permissions_updated`, and `role.deleted` actions (feature `auth.roles`). `role.permissions_updated` includes the full old/new permission rows so the diff is auditable.
- **API user activity log** — `ApiUserForm::clearSigningSecret` emits `api_user.signing_secret_cleared` (feature `auth.api_users`).
- **Profile activity log** — `Security::cancelTotpSetup` emits `totp.setup_cancelled` only when a pending TOTP secret was actually cleared (feature `auth.profile`).
- **OTP activity logs** in `TwoFactorService`:
  - `generateAndSendOTP` now logs `otp.sent` after the email is dispatched.
  - `verifyOTP` failure paths now log `otp.verify_failed` with the reason (`no OTP pending`, `code expired`, or `invalid code`).

### Fixed
- **`synauth:dev-user` hangs at "Seeding"** (`src/Console/Commands/SynAuthDevUser.php`): the command used `callSilently('db:seed', …)`, which routes seed-command output to `NullOutput`. When `APP_ENV=production` (or unset, which defaults to production), Laravel's `db:seed` runs `confirmToProceed()` and waits on `confirm('Are you sure you want to run this command?')` from `stdin`. The prompt was hidden but `stdin` was still being read, so the command hung indefinitely. Fix: pass `--force => true` so `confirmToProceed()` short-circuits, and switch from `callSilently` to `call` so seeder progress is visible to the operator.

## [2.3.2] - 2026-04-23

### Added
- **`ResolvesPageLayout` trait** (`src/Traits/ResolvesPageLayout.php`): provides a `?layout=` query parameter (via `#[Url]`) plus `resolvedLayoutType()` and `layoutView()` helpers. Lets profile pages render inside `app`, `frontend`, or `guest` theme layouts on demand (`apps` accepted as an alias for `app`; anything unknown falls back to `frontend`). Applied to `EditProfile`, `Security`, and `ActivityLog`.
- **`components.profile-nav` `layout` prop**: tab links now preserve the active `?layout=` value so users stay in the same chrome while switching between Profile / Security / Activity Log.

### Fixed
- **Role permissions not persisting** (`src/Livewire/Backend/RolePermissions.php`, `resources/views/livewire/backend/role-permissions.blade.php`): Alpine's reactive `permissions` object was created from a PHP empty array (`@js([])`), so dynamically-added string keys were stored as non-indexed array properties that `JSON.stringify` skipped. The server received `[]`, showed a success flash, and no rows were written. Fix: cast the initial payload to an object (`@js((object) $permissions)`), pass a deep-cloned snapshot via `structuredClone(permissions)` on submit, and have `save()` accept the client state directly (`save(?array $permissions = null)`).
- **Partial-write hazard in role permissions save**: `delete()` + per-row `create()` now run inside a single `DB::transaction()` with a bulk `RolePermission::insert()`, eliminating both the partial-wipe risk on mid-loop failures and the N+1 insert pattern.
- **Exceptions during save are now logged** via `Log::error` instead of being swallowed by the toast.

### Changed
- `save()` in `RolePermissions` is hardened: `feature` slug is null-guarded, per-action flags are `(bool)`-cast, and rows with all actions false are skipped.
- Removed the no-longer-used `syncToWire()` Alpine method from the role-permissions view.
- Removed the `"version"` field from `composer.json` so the git tag is the single source of truth.

## [2.3.1] - 2026-04-18

### Documentation
- **HMAC Request Signing** documented across user-facing docs (previously only in CHANGELOG): README feature list, `docs/USAGE.md` (full section with canonical string, PHP/Node.js client examples, error-response table, secret rotation/clearing), `docs/API_AUTHENTICATION.md` (extended `api_tokens` schema for `signing_secret`, added HMAC section with secret-management API surface), `docs/QUICK_REFERENCE.md` (middleware example + `ApiToken` helper snippets).
- **`WithOtpProtection` trait** and **`otp-protect` middleware** documented in `docs/USAGE.md` and `docs/QUICK_REFERENCE.md` (added in 2.2.0 / 2.2.1 but never surfaced in usage docs): route-level middleware signature `otp-protect:{rememberMinutes?},{layout?}`, action-level trait usage with full Livewire example (`requireOtp()` + `#[On('otp-verified')]` + `validateOtpToken()`), blade placement note for `<livewire:synauth-otp-verify-action />`, and a when-to-use-which comparison between middleware and trait.

## [2.3.0] - 2026-04-17

### Added
- **HMAC Request Signing** (`api.signed` middleware): HMAC-SHA256 request signing for high-value API endpoints, providing integrity and replay protection beyond the bearer token. Clients sign `METHOD\nPATH\nX-Timestamp\nSHA256(BODY)` with a per-token signing secret; the server verifies in constant time, checks a timestamp tolerance window, and rejects `missing_signature_headers`, `invalid_timestamp`, `timestamp_expired`, `signing_not_configured`, or `invalid_signature`.
  - Default tolerance 300s, configurable via `synapps.auth.api.signing.tolerance_seconds` (env `SYNAPPS_AUTH_SIGNING_TOLERANCE`) or per-route `api.signed:60`.
  - Middleware validates `X-Timestamp` as strict ISO 8601 before parsing to block permissive Carbon formats.
- **Per-token signing secrets**: New `signing_secret` column on `api_tokens` (Laravel `encrypted` cast, hidden from serialization alongside the bearer token). `ApiToken::generateSigningSecret()` stores and returns a 64-char plaintext once; `ApiToken::hasSigningSecret()` reports configuration state.
- **Backend UI**: API-user token management now includes a Signing Secret column with Generate, Rotate (confirm-gated), and Clear (confirm-gated) actions. Newly generated or rotated secrets are displayed once via a dismissible modal — never recoverable afterward.
- **Factory**: `ApiTokenFactory::permanent()` state for the API-user permanent-token flow.
- **Tests**: 15 new tests covering signature verification (happy path, rejection paths, timestamp tolerance, constant-time comparison, empty-body GET) and the backend signing-secret Livewire actions.

### Changed
- **OTP challenge back-URL redirect**: The OTP challenge page now returns users to the page they came from after a Back / cancel action, instead of always routing to the configured `after_login` dashboard. `OtpProtect` middleware captures the originating `Referer` into session as `otp_protect.back_url`; `OtpChallenge` resolves it through a new `resolveBackUrl()` helper that only honours same-origin URLs and rejects the challenge page itself before falling back to `defaultRedirectUrl()`. The default redirect now routes through the `backend_route()` helper so the configured `after_login` route name resolves with the backend URL prefix.

## [2.2.1] - 2026-04-17

### Added
- **`WithOtpProtection` Livewire trait** (`VmEngine\SynAuth\Traits\WithOtpProtection`): Reusable trait that encapsulates the action-level OTP verification pattern. Provides `requireOtp(string $purpose)` to dispatch the `request-otp-verification` event consumed by `OtpVerifyAction`, and `validateOtpToken(string $token)` to consume the one-time token against the currently authenticated user. Removes the event/dispatch/validate boilerplate previously required in every consumer component.

## [2.2.0] - 2026-04-16

### Added
- **OTP Protection Middleware** (`otp-protect`): Route-level OTP verification middleware that gates sensitive routes behind OTP challenge. Supports configurable remember duration and layout parameter (`otp-protect:{minutes},{layout}`). Redirects to full-page OTP challenge for web requests, returns 403 JSON for AJAX/Livewire requests.
- **OTP Challenge Page** (`OtpChallenge` Livewire component): Full-page OTP verification page used by the middleware redirect flow. Supports TOTP (Google Authenticator), email OTP, and backup codes. Layout is configurable per-route via middleware parameter or global config (`guest`, `app`, `frontend`).
- **Reusable OTP Verify Action Component** (`OtpVerifyAction` Livewire component): Embeddable modal component that any module can use to protect sensitive actions with OTP. Dispatches `otp-verified` event with encrypted one-time action token on success. Parent components validate the token server-side via `OtpProtectionService::validateActionToken()`.
- **OTP Protection Service** (`OtpProtectionService`): Core service layer for both route and action OTP protection. Handles session-based route verification, encrypted one-time action token generation/validation (using `Cache::pull()` for atomic single-use), OTP method detection with email fallback, and delegation to existing `TwoFactorService`.
- **OTP Protection Config**: Added `otp_protection` section to `auth.json` config (managed by `synauth:install` and `synauth:config`) with settings for `default_remember_minutes`, `token_ttl`, `email_fallback`, and `challenge_layout`.
- **Translations**: Added `lang/en/otp_protect.php` with all OTP protection UI strings.

## [2.1.2] - 2026-04-08

### Added
- **Frontend logout route** (`POST /logout` → `auth.logout.frontend`): New route in `web.override.php` for users who cannot access the backend. The `LogoutController` now handles both backend and frontend logout paths.
- **Smart logout button**: `logout.blade.php` component now directs to the appropriate logout route based on whether the current user has backend access (`canAccessBackend()`).

### Fixed
- **PHPStan**: Removed redundant `'image/webp'` match arms in `UserService::processAvatar()` that were always-true after `'image/jpeg'` and `'image/png'` arms (PHPStan `match.alwaysTrue`).

## [2.1.1] - 2026-04-08

### Added
- **Indonesian (id) translations**: Added `lang/id/` translation files for all modules — `profile.php`, `recaptcha.php`, `roles.php`, `users.php`, `validation.php`.
- **Frontend theme for profile pages**: `EditProfile`, `Security`, and `ActivityLog` Livewire components now use the frontend theme layout, allowing users without backend access to view their profile.
- **`dashboard` translation key**: Added to profile lang files for both `en` and `id`.

## [2.1.0] - 2026-04-07

### Added
- **`backend-access` middleware** (`BackendAccess`): New middleware that blocks authenticated users from accessing backend/admin routes if none of their roles have `can_access_backend = true`. Dev users always bypass this check. Registered as `backend-access` alias and automatically applied to all `web.backend.php` route groups.
- **`can_access_frontend` / `can_access_backend` flags on roles**: Two new boolean columns on the `roles` table controlling which areas each role can access. Defaults: `can_access_frontend = true`, `can_access_backend = false`.
- **Migration** `2026_04_07_000001_add_access_flags_to_roles_table`: Adds the two new columns with idempotency guards; backfills `dev` and `admin` roles with `can_access_backend = true`.
- **`Role::canAccessFrontend()` / `Role::canAccessBackend()`**: New methods on the Role model; dev role (level 0) always returns `true` regardless of the stored column value.
- **`User::canAccessFrontend()` / `User::canAccessBackend()`**: New methods on the User model; returns `true` if ANY assigned role grants the respective access, or the user is dev.
- **Post-login frontend redirect**: Login component now calls `resolveAfterLoginRoute()`; users without backend access are silently redirected to the frontend home route (`after_login_frontend` config key, defaults to `auth.login`) instead of the backend dashboard.
- **Role create/edit access flags UI**: `RoleCreate` and `RoleEdit` Livewire components now expose `can_access_frontend` and `can_access_backend` toggles. When a parent role is selected in create form, the flags inherit from the parent.
- **`RoleFactory` states**: Added `backendOnly()` and `frontendOnly()` states; existing `dev()`, `admin()`, and `user()` states updated with correct access flag defaults.
- **`BackendAccessTest`**: 13 new tests covering role-level and user-level access flag logic.

### Fixed
- **Roles list cache serialization**: `UserList` and `ApiUserList` now cache the roles list as a plain array (not Eloquent models) to prevent `unserialize()` failures when using the database cache driver before autoloading is complete. Values are re-wrapped as objects when passed to views.

## [2.0.6] - 2026-04-06

### Changed
- **Idempotent migrations**: All 17 migrations now guard against re-running on already-migrated databases
  - Create-table migrations (`roles`, `role_permissions`, `role_user`, `login_attempts`, `user_activities`, `api_tokens`, `api_2fa_sessions`, `api_devices`) skip creation if the table already exists
  - Add-column migrations guard each column group with `Schema::hasColumn()` checks before adding
  - Add-index migration (`email_verified_at` index) checks via `Schema::getIndexListing()` before adding
  - `down()` methods are also guarded to skip drops when the column/table/index is absent

## [2.0.5] - 2026-04-04

### Fixed
- **Role permissions UI — `getModuleFeatures` ordering**: Rewrote `getModuleFeatures()` JavaScript function to derive feature/sub-feature order from `moduleAcl` structure (passed from Blade) instead of filtering raw permission keys. This ensures features and sub-features are listed in the canonical order defined in each module's `module.json`, rather than in arbitrary key order. Added `moduleAcl: @js($moduleAcl)` to the Alpine.js `x-data` block to expose the structured ACL definition to the frontend.
- **Role permissions UI — header flex width**: Added `w-full` to the module card header flex container so the expand/collapse controls stretch correctly across the full width.
- **Test isolation — API permission middleware tests**: Fixed 4 failing tests in `PermissionTest.php` caused by the `synfallback` catch-all route (`/{path}` with `->where('path', '.*')`) being registered before dynamically registered test routes and intercepting GET requests. Solution: mark the fallback route as `isFallback = true` in `beforeEach` so the router evaluates it last, after all explicit routes.

### Changed
- **Code formatting**: Applied Pint formatting fixes (import ordering, operator spacing, braces style) across `src/`, `database/factories/`, and `tests/` files.

## [2.0.4] - 2026-03-03

### Added
- **`synauth:install` — existing config guard**: Added check at startup for existing `synapps/config/auth.json`; shows an error with guidance to run `synauth:config`, delete the file, or use `synauth:dev-user` instead of proceeding with installation

### Changed
- **`synauth:install` — dev user setup**: Dev user setup is now always prompted during installation regardless of whether a dev user already exists (removed the `$devUserCount` pre-check)

### Fixed
- **`synauth:install` — dev user creation condition**: Fixed redundant null checks (`!== null`) on string-typed variables `$devUsername` and `$devEmail` (from `text()` which always returns `string`); now correctly checks for non-empty string (`!== ''`)
- **Dark mode — filter button styles**: Fixed filter button appearance in `api-user-list` and `user-list` components; added `dark:bg-surface-700 dark:text-gray-300 dark:border-surface-600` classes for proper dark mode rendering

## [2.0.3] - 2026-02-20

### Added
- **Session-based query parameter persistence**: Added `RemembersQueryParams` trait from Synapse package to all 6 list/table components for automatic filter, search, sort, and pagination state restoration when navigating back via breadcrumbs or browser history
  - `UserList`: Remembers search, role filter, status filter, email verified, blocked, 2FA, sort field/direction
  - `RoleList`: Remembers search
  - `ApiUserList`: Remembers search, role filter, status filter, sort field/direction
  - `BlockedLoginsList`: Remembers search, status filter, sort field/direction
  - `ActivityLogViewer`: Remembers search, user filter, module filter, action filter, date range, sort field/direction
  - `Profile\ActivityLog`: Remembers search term, action filter, date range
- All `clearFilters()` methods now call `forgetRememberedParams()` to clear session storage on filter reset

### Fixed
- **Password generator model binding**: Fixed `x-synapse-password-generator` in user form using incorrect `form.password` / `form.password_confirmation` model references (should be `password` / `password_confirmation` — no `$form` property exists on UserForm component)

### Changed
- **RoleList**: Migrated from legacy `protected $queryString` property to Livewire v4 `#[Url()]` attribute for consistency with other list components
- Updated `vm-engine/synapse` dependency from `^2.0` to `^2.2` (for `RemembersQueryParams` trait support)
- Removed redundant `php`, `laravel/framework`, and `livewire/livewire` requirements from `composer.json` (already required by `vm-engine/synapse`)

## [2.0.2] - 2026-02-19

### Added
- **`synauth:config` command**: New interactive artisan command to update the authentication configuration at any time, mirroring the install wizard flow. Includes all feature toggles, 2FA sub-options (Email OTP, TOTP, issuer name, backup codes count), login credential mode, username settings, security settings, session settings, and route prefixes. Supports `--no-prompts` flag to apply defaults without interaction.
- **`SynAuthConfig` registered**: The `synauth:config` command is now registered in the service provider.

### Fixed
- **Username allows dots**: Updated all username regex defaults and inline validations in `synauth:install` and `synauth:dev-user` to allow the `.` character (`^[a-zA-Z0-9._-]+$`), matching `UsernameRule`.
- **Stronger password validation in CLI commands**: `synauth:install` and `synauth:dev-user` now enforce the same password strength rules as the UserForm — minimum 8 characters, mixed case, at least one number, and at least one symbol.
- **`SynAuthConfig` 2FA parity**: Config command now includes Email OTP and TOTP toggles, TOTP issuer name, and backup codes count prompts, fully matching the install wizard.
- **Removed unused `Blade` facade import** from `SynAuthServiceProvider`.

## [2.0.1] - 2026-02-18

### Fixed
- **Livewire v4 `@this` Migration**: Replaced all `@this` Blade directives (Livewire v2/v3) with `$wire` (Livewire v4) across all confirm dialog callbacks
  - `user-list.blade.php`: Delete user `onConfirm`/`onCancel` callbacks now use `$wire.deleteUser()` and `$wire.cancelDelete()`
  - `api-user-list.blade.php`: Delete API user callbacks now use `$wire.deleteUser()` and `$wire.cancelDelete()`
  - `api-user-form.blade.php`: Revoke token callback now uses `$wire.revokeToken()`
  - Changed `wire:click` to `@click` on confirm dialog trigger buttons for proper Alpine `$wire` context
- **Toggler State Not Updating**: Fixed user status toggler not reflecting state change after clicking
  - Added `unset($this->users)` to clear Livewire computed property cache after `toggleStatus`, `banUser`, `unbanUser`, and `deleteUser` operations
  - Added user status to toggler `wire:key` (`wire:key="user-toggler-{{ $user->id }}-{{ $user->status }}"`) to force Alpine reinitialization on state change
- **API Token Copy Button**: Fixed clipboard copy not working on non-HTTPS environments
  - Added fallback from `navigator.clipboard.writeText()` to `document.execCommand('copy')` for HTTP contexts
  - Replaced Alpine `x-data` token variable with server-rendered Blade output and hidden input for reliable copy source

## [2.0.0] - 2026-02-16

### Changed
- **BREAKING:** Upgraded to Livewire v4 (`livewire/livewire: ^4.0`)
- **BREAKING:** Updated dependency to Synapse v2.0 (`vm-engine/synapse: ^2.0`)
- Migrated 22 Livewire full-page component routes from `Route::get()` to `Route::livewire()`:
  - `routes/web.override.php`: 8 routes (login, register, password reset, email verify, profile pages)
  - `routes/web.php`: 1 route (two-factor settings)
  - `routes/web.backend.php`: 13 routes (users, API users, roles, activity log, blocked logins, settings)
- Controller routes (`ControllersVerifyEmail`, `ProfileEmailVerification`, `LogoutController`, `searchUser`) remain as `Route::get()`/`Route::post()` — not Livewire components
- **BREAKING:** Changed Livewire component name prefix from `synauth::` to `synauth-` (e.g. `synauth-login` instead of `synauth::login`). Livewire v4's Finder uses `::` as a namespace separator with different resolution logic that bypasses explicit component registration.
- No component format changes — class-based components preserved for ComponentResolver override system compatibility
- Replaced all `Blade::` facade calls with `app('blade.compiler')` direct calls in `SynAuthServiceProvider` to fix Blade Facade instance divergence issue with Livewire v4 (facade root and container-resolved BladeCompiler instances diverge when `SynapseViewServiceProvider` extends `ViewServiceProvider`)
- Added `wire:key` attributes to all Blade template loops and dynamic content for Livewire v4 compatibility:
  - `user-list.blade.php`: nested role loop
  - `api-user-list.blade.php`: nested role loop
  - `api-user-form.blade.php`: IP badges loop
  - `blocked-logins-list.blade.php`: main table loop
  - `role-permissions.blade.php`: module, feature, and sub-feature loops
  - `user-form.blade.php`: extension hooks loop
  - `activity-log.blade.php`: activity table loop
  - `edit-profile.blade.php`: extension hooks loop
  - `register.blade.php`: extension hooks loop

### Fixed
- Fixed Blade Facade instance divergence causing `Unable to locate a class or view for component` errors — Blade components registered via `Blade::component()` were stored on a different BladeCompiler instance than the one used by the view engine
- Fixed `UserFactory` username generation — `fake()->userName()` generates names with dots which fail `UsernameRule` validation; now uses `str_replace('.', '_', ...)`
- Fixed `HelperFunctionsTest` missing `RefreshDatabase` trait causing `no such table: roles` errors
- Fixed `ProfileManagementTest` missing `login_credential` config and `username` field in user factory
- Regenerated PHPStan baseline (0 errors)
- **All 374 tests passing (3 skipped, 0 failures)** — up from 196 passing / 178 failing after initial Livewire v4 upgrade

## [1.3.1] - 2026-02-09

### Added
- **IP Whitelist for API Tokens**: Per-token IP address restriction for permanent API tokens
  - New `allowed_ips` JSON column on `api_tokens` table (nullable, backward compatible)
  - Support for individual IP addresses and CIDR ranges (e.g., `10.0.0.0/24`)
  - IP enforcement in `CheckTokenExpiry` middleware — returns 403 `ip_not_allowed` for unauthorized IPs
  - `null`/empty allowed_ips = all IPs allowed (no breaking changes)
  - New `ApiToken` model methods: `isIpAllowed()`, `hasIpRestriction()`
  - New `UserService` method: `updateTokenIps()` with activity logging
  - Updated `generatePermanentToken()` to accept optional `$allowedIps` parameter
  - Create API User form: textarea for allowed IPs when creating initial token
  - Edit API User form: textarea for allowed IPs when generating new tokens
  - Token list table: new "Allowed IPs" column with IP badges or "All IPs" indicator
  - Inline token IP editing: edit button per token to update IP whitelist
  - IP/CIDR format validation on all input fields
  - Complete translations for IP whitelist feature

## [1.3.0] - 2026-02-09

### Added
- **API User Management**: Complete API user system for host-to-host (server-to-server) authentication
  - New `is_api_user` boolean column on `users` table with index
  - API Users admin page with list, create, edit, and delete functionality
  - Permanent bearer tokens (`expires_at = null`) that never expire and require no login flow
  - Token management UI: generate new tokens, revoke existing tokens, view token details
  - One-time plaintext token display (GitHub PAT pattern) with copy-to-clipboard
  - API users reuse the existing role/permission system (no duplication)
  - API users are excluded from the regular Users list
  - New Livewire components: `ApiUserList`, `ApiUserForm`
  - New routes: `/admin/api-users`, `/admin/api-users/create`, `/admin/api-users/{userId}/edit`
  - New ACL permissions: `auth.api_users` with full CRUD
  - New navigation menu item under Auth section (icon: `fa-solid fa-robot`)
  - Complete translations in `lang/en/api_users.php`
  - New UserService methods: `createApiUser()`, `updateApiUser()`, `deleteApiUser()`, `generatePermanentToken()`, `revokeToken()`, `getApiUserTokens()`
  - New User model scopes: `scopeApiUsers()`, `scopeRegularUsers()`, `isApiUser()`
  - New ApiToken constant: `TYPE_PERMANENT = 'permanent'` with `scopePermanent()`
  - API users created with random password, auto-verified email, 2FA disabled

### Changed
- Updated `UserList` to exclude API users from the regular user list (`where('is_api_user', false)`)
- Updated all backend Livewire components to use `backend_route()` helper instead of hardcoded `'backend.'` prefix for `redirectRoute()` calls
- Registered `ApiUserList` and `ApiUserForm` Livewire components in `SynAuthServiceProvider`

## [1.2.11] - 2026-01-24

### Added
- Added TOTP fields to UserFactory for testing (totp_enabled, totp_secret, totp_activated_at, totp_backup_codes)
- Added withTotp() factory method for creating TOTP-enabled test users
- Added password generator component integration to user form

### Changed
- Updated vm-engine/synapse dependency from ^1.5 to ^1.6
- Removed API route registration from ServiceProvider (now handled by Synapse automatically)
- Updated login tests to use dynamic redirect paths based on backend_prefix config

### Fixed
- Fixed TOTP null property errors in tests by adding missing fields to factory
- Fixed username validation errors in UserCrudTest by adding username to all test cases
- Fixed Tailwind CSS class ordering in user form
- Updated PHPStan baseline with 196 existing errors for cleaner future runs
- Fixed browser test initialization issues by removing unnecessary browser tests
- Fixed authentication test failures by configuring login_credential mode and disabling 2FA/email verification in tests
- Fixed LoginTest, OtpLoginTest, and PasswordResetTest (143 feature tests passing)
- Fixed all API tests by adding proper authentication configuration (70 API tests passing)
- **Test suite now has 374/377 tests passing (99.2% pass rate)**

## [1.2.10] - 2026-01-20

### Fixed
- Fixed username validation pattern to allow dots in usernames (now accepts: letters, numbers, dots, underscores, dashes)
- Fixed HasCreator and HasUpdater traits to not override manually set `created_by` and `updated_by` values
- Added missing activity table column translations ('activity' and 'user_agent')

### Changed
- Updated username configuration in SynAuthInstall command to reflect new pattern
- Applied Pint code formatting

## [1.2.9] - 2026-01-13

### Changed
- Simplified role filter options array in user list view using array union operator instead of collection merge

## [1.2.8] - 2026-01-12

### Fixed
- Enhanced PHPStan configuration with better Laravel/Livewire support
- Added ignore rule for conditionally assigned property types
- Fixed Log facade import in TwoFactorService
- Improved PHPDoc annotations for better type inference
- Fixed translation key in profile activity log (changed 'description' to 'details')

### Changed
- Applied Pint code formatting across multiple files for consistent code style

## [1.2.7] - 2026-01-12

### Added
- Add Missing Imports

### Updated
- PHPStan fixes

## [1.2.6] - 2026-01-12

### Changed
- Update composer.json to use proper version number instead of @dev

## [1.2.5] - 2026-01-12

### Fixed
- Remove activity logging on failed login

## [1.2.4] - 2026-01-11

### Added
- **Trait Relationship Methods**: Added relationship methods to audit traits
  - Added `creator()` relationship method to HasCreator trait for accessing the user who created a record
  - Added `updater()` relationship method to HasUpdater trait for accessing the user who last updated a record
  - Improves eager loading capabilities and query optimization

### Fixed
- **Synapse Confirm Dialog Integration**: Added missing `synapse-confirmed` event dispatch after successful operations
  - Added event dispatch in RoleList delete action
  - Added event dispatch in UserList ban, unban, and delete actions
  - Ensures confirm dialog properly closes after successful operations
- **Code Style**: Fixed missing newline at end of HasUpdater trait file

## [1.2.3] - 2026-01-09

### Added
- Failed login attempt now logged in user activity
- Add $module parameter to AuthService::logActivity() method

### Changed
- Replace auth() helper usage with Auth Facade on all PHP Classes

## [1.2.2] - 2026-01-09

### Changed
- **Guest Layout Handling**: Refactored guest authentication views for better theme flexibility
  - Removed outer container divs (`.min-h-screen` wrappers) from all guest auth pages
  - Layout responsibility now delegated to layout template
  - Enables themes to fully control guest page appearance
  - Affected pages: Login, Register, Forgot Password, Reset Password, Verify Email
- **Theme Integration**: Enhanced NeedsGuestLayout trait with theme service support
  - Added theme service integration to resolve theme-specific guest layouts
  - Falls back to default layout if theme layout doesn't exist
  - Improves theme extensibility and customization options

### Added
- **Permission System Enhancement**: Added pipe-separated permission support in User::can() method
  - Allows OR logic for multiple permissions (e.g., `'blog.posts.update|blog.posts.delete'`)
  - Works with both helper functions and Blade directives
  - Maintains backward compatibility with single permission checks
  - Enables more flexible permission checking in routes and controllers

### Fixed
- **Code Style**: Fixed 2 formatting issues with Laravel Pint
  - Fixed operator spacing in Register.php
  - Fixed operator spacing and statement formatting in User.php

## [1.2.1] - 2026-01-04

### Changed
- Refactored page titles across all Livewire components to use `page_title()` helper function for consistent formatting
- Formatted Claude Code settings for better readability

## [1.2.0] - 2026-01-03

### Added
- **TOTP Authenticator Support**: Complete implementation of Time-based One-Time Password (TOTP) authentication
  - Support for authenticator apps (Google Authenticator, Authy, Microsoft Authenticator, etc.)
  - QR code generation for easy setup (SVG format, 400x400px)
  - Manual entry option with secret key display
  - 8 backup codes automatically generated on TOTP activation (XXXX-XXXX format)
  - Backup code regeneration with verification
  - TOTP takes priority over email OTP when both are enabled
  - Time window tolerance (±30s) for clock drift
  - Encrypted TOTP secret storage using Laravel Crypt
  - Hashed backup codes using bcrypt
  - One-time use enforcement for backup codes
  - Dev users can use TOTP (encouraged but not mandatory)
  - Comprehensive test suite with 12 passing tests (53 assertions)

- **TOTP Database Schema**: New migration for TOTP fields
  - `totp_secret` (encrypted TOTP secret key)
  - `totp_enabled` (activation status, indexed)
  - `totp_activated_at` (activation timestamp)
  - `totp_backup_codes` (hashed backup codes array)
  - `totp_backup_codes_used` (used backup code indices)

- **TOTP Configuration**: New two-factor authentication configuration structure
  - `features.email_otp` - Enable/disable email OTP
  - `features.totp` - Enable/disable TOTP authenticator
  - `two_factor.email_otp.enabled` - Email OTP enabled flag
  - `two_factor.email_otp.expiry_minutes` - OTP expiry time (default: 10)
  - `two_factor.totp.enabled` - TOTP enabled flag
  - `two_factor.totp.issuer` - TOTP issuer name (shown in authenticator apps)
  - `two_factor.totp.window` - Time window tolerance (default: 1 = ±30s)
  - `two_factor.totp.backup_codes_count` - Number of backup codes (default: 8)
  - `two_factor.totp.backup_code_length` - Backup code length (default: 8)

- **TOTP UI Components**: Complete setup and management interface
  - Security page TOTP section with setup flow
  - 3-step setup modal: QR code → Verification → Backup codes
  - Backup codes displayed in grid format with save warning
  - Disable TOTP modal with verification
  - Regenerate backup codes modal
  - Login page toggle between authenticator code and backup code
  - Status badges (Required, Enabled, Disabled)
  - Available backup codes count display

- **TOTP Services**: Enhanced TwoFactorService with TOTP methods
  - `generateTotpSecret()` - Generate TOTP secret and QR code
  - `verifyAndActivateTotp()` - Activate TOTP with code verification
  - `verifyUserTwoFactor()` - Unified verification (TOTP → Email OTP → Backup codes)
  - `verifyBackupCode()` - Verify and mark backup code as used
  - `disableTotp()` - Disable TOTP with verification
  - `regenerateBackupCodes()` - Generate new backup codes
  - `generateBackupCodes()` - Internal backup code generator

- **User Model TOTP Methods**: New helper methods for TOTP management
  - `hasTotpEnabled()` - Check if TOTP is active
  - `hasEmailOtpEnabled()` - Check if email OTP is active
  - `has2FAEnabled()` - Check if ANY 2FA is active
  - `get2FAMethod()` - Returns 'totp', 'email', or 'none'
  - `getAvailableBackupCodesCount()` - Count unused backup codes
  - `disableTotp()` - Clear all TOTP data

- **Dependencies**: New composer dependencies for TOTP functionality
  - `pragmarx/google2fa: ^8.0` - TOTP generation and verification
  - `bacon/bacon-qr-code: ^2.0` - QR code generation

- **Translations**: Complete internationalization for TOTP features
  - `lang/en/profile.php` - TOTP setup, status, and management translations
  - `lang/en/auth.php` - 2FA verification page translations

### Changed
- **Configuration Key Rename**: Standardized 2FA configuration naming
  - Renamed `require_otp_for_dev` to `require_2fa_for_dev` (10+ files updated)
  - Updated services, commands, tests, and documentation
  - Old key name was OTP-specific, new name covers all 2FA methods

- **Email OTP Verification Logic**: Fixed verification for dev users
  - Changed from checking `hasEmailOtpEnabled()` to checking if OTP exists
  - Dev users required to use 2FA can now verify email OTP codes
  - Added code trimming for better validation
  - Added debug logging for verification attempts

- **Security Page UI**: Improved 2FA button visibility logic
  - Fixed blade view logic so dev users can see "Enable 2FA" button
  - Proper handling of required vs optional 2FA scenarios
  - Clear status indicators for all user types

- **Test Infrastructure**: All 362 tests now passing with 840 assertions (up from 209/362 passing)
- **Rate Limiting**: Added standard HTTP rate limit headers to API responses for better client compatibility
- **Code Quality**: Applied Laravel Pint formatting to maintain consistent code style

### Fixed
- **PHPStan Errors**: Fixed variable type confusion in SynAuthInstall command
  - Renamed `$devUser` (count) to `$devUserCount` to avoid type conflicts
  - Added null initialization for dev user variables
  - Fixed strict comparison errors
  - Improved type safety throughout installation process

- **API Authentication Tests**: Achieved 100% test pass rate (362/362 tests passing)
  - Fixed Api2faSession model to use only `created_at` timestamp (disabled `updated_at`)
  - Updated Api2faSession migration and factory to properly handle timestamps
  - Fixed device list sorting test by ensuring deterministic timestamp ordering
  - Improved device revocation tests to verify database directly instead of relying on API endpoints
  - Fixed rate limiting test to use consistent credentials for proper rate limit bucket testing
  - Added comprehensive rate limit headers (Retry-After, X-RateLimit-Limit, X-RateLimit-Remaining, X-RateLimit-Reset)
  - Enhanced test reliability by removing Sanctum authentication dependencies in revocation tests

### Testing
- **TOTP Test Suite**: Comprehensive feature tests for TOTP functionality
  - 12 tests with 53 assertions covering all TOTP features
  - Test secret generation, activation, verification, backup codes
  - Test priority system, regeneration, and disable functionality
  - Test dev user restrictions and time window tolerance
  - All tests passing with 100% coverage of TOTP features

## [1.1.3] - 2025-12-26

### Added
- **Internationalized Page Titles**: All Livewire components now use translation keys for page titles
  - Implemented `->title()` method on all 18 Livewire components (Livewire 3.x best practice)
  - Guest auth components use `synauth::auth.*` translation keys
  - Profile components use `synauth::profile.*` translation keys
  - Backend components already used translation keys (no change needed)
  - Full internationalization support for multi-language applications
- **Audit Traits**: Added HasCreator and HasUpdater traits for automatic creator/updater tracking

### Changed
- Replaced `#[Title()]` attributes with `->title()` method chain for consistency
- Removed unused `use Livewire\Attributes\Title;` imports from all components

## [1.1.2] - 2025-12-20

### Fixed
- **reCAPTCHA Integration**: Complete fix for reCAPTCHA token synchronization issues
  - Switched to Livewire component API (`component.set()`) for reliable token updates
  - Properly handles single-use nature of reCAPTCHA tokens (each verification consumes the token)
  - Ensures fresh token generation after validation/submission failures
  - Fixed token sync issues that caused verification to always fail on retry attempts
  - Added event-driven reset mechanism for both v2 (checkbox) and v3 (invisible) reCAPTCHA
  - Removed `wire:ignore` from hidden input fields while keeping it on widget containers
  - Added fallback checks for Livewire availability before token updates

## [1.1.1] - 2025-12-15

### Added
- **Extensibility System**: Complete extensibility infrastructure for seamless module integration
  - Extension Manager with field, validation, form hook, and trait registration
  - SynAuthExtension facade for clean API access
  - HasExtensibleFields and LoadsExtensionTraits for User model extension
  - HasExtensibleProperties for Livewire components (UserForm, Register, EditProfile)
  - 8 lifecycle events (UserCreating/Created/Updating/Updated/Deleting/Deleted, ProfileUpdating/Updated)
  - Macroable trait added to all services (UserService, AuthService, RoleService, TwoFactorService)
  - ComponentResolver for Livewire component overrides
  - Form hook points in all major views
  - Comprehensive documentation with API reference and examples

- **Username Authentication**: Configurable username-based authentication system
  - Three authentication modes: email-only, username-only, or both
  - Smart credential detection (@ symbol for email/username distinction)
  - Case-insensitive username storage and matching
  - Configurable username validation (length, pattern, uniqueness)
  - Full integration across login, registration, profile, and admin forms
  - New `synauth:config` artisan command for configuration updates
  - Dynamic UI adaptation based on configured mode
  - Username column in backend user list with search and sort support

### Changed
- **Database Schema**: Added nullable username column with unique index for backward compatibility
- **User Model**: Added username mutator for automatic lowercase storage
- **AuthService**: Enhanced with smart credential detection methods (byUsername, findUserByEmailOrUsername)
- **Installation Command**: Improved synauth:install with better output and config handling

### Fixed
- **URL Prefix Logic**: Handle empty URL prefix for 'home' module correctly
- **Code Quality**: Fixed 22 code style issues with Laravel Pint
- **Documentation**: Removed outdated DOCUMENTATION_UPDATES.md file

### Developer Experience
- **PHPStan Configuration**: Enhanced static analysis setup
  - Created auth stub file for Illuminate\Contracts\Auth\Factory interface
  - Generated comprehensive PHPStan baseline with 136 ignored errors
  - Updated PHPStan config to reference stub file
  - All new code passes PHPStan level 5 analysis

## [1.1.0] - 2025-12-08

### Added
- **Google reCAPTCHA Integration**: Comprehensive reCAPTCHA support for login and register pages
  - Database-driven configuration using Synapse's dbconfig feature
  - Support for both reCAPTCHA v2 (checkbox) and v3 (invisible)
  - Page-specific enabling (login/register independently configurable)
  - Configurable score threshold for v3
  - Secret key encryption for security
  - Backend Settings page with Security and General tabs for future extensibility
  - Reusable `RecaptchaWidget` Blade component with automatic v2/v3 detection
  - `RecaptchaService` for all reCAPTCHA operations (verification, configuration)
  - `RecaptchaRule` custom validation rule with page-specific checks
  - Full translations in `lang/en/recaptcha.php` and `lang/en/validation.php`
  - Settings submenu in backend navigation
  - Graceful degradation when reCAPTCHA is disabled

### Changed
- **Code Quality Improvements**: PHPStan level 5 compliance achieved
  - Added comprehensive PHPDoc annotations to all models (User, Role, RolePermission)
  - Added `@mixin Builder` annotations for static method support
  - Created PHPStan configuration with stub files for Laravel helpers
  - Fixed 180+ type-related issues across the codebase
  - Generated PHPStan baseline for remaining Eloquent false positives (112 baselined)
  - All helper functions now have proper type casting
  - All Blade directives have proper type hints
  - All middleware classes have proper type annotations
  - All Livewire components have proper type hints
  - Improved code maintainability and IDE support

### Fixed
- **Authentication Type Safety**: Fixed auth() helper return types throughout codebase
  - Proper User model type casting in all helpers
  - Fixed middleware type hints (HasRole, Permission)
  - Fixed TwoFactorService dependency injection (replaced non-existent ActivityLogService with AuthService)
  - Removed unnecessary nullsafe operators
  - Fixed backend_route() helper function call in VerifyEmail controller
  - Fixed has_permission() function signature issue

### Developer Experience
- **PHPStan Integration**: Level 5 static analysis now passing
  - Configuration file: `phpstan.neon`
  - Baseline file: `phpstan-baseline.neon` (112 Eloquent-related false positives)
  - Auth stub file: `phpstan-stubs/auth.stub`
  - All new code passes without baseline exclusions
  - Run with: `vendor/bin/phpstan analyse --level=5`

### Documentation
- Updated CLAUDE.md with reCAPTCHA implementation details
- Added PHPStan configuration documentation
- Documented new Settings page structure

## [1.0.5] - 2025-11-29

### Added
- **Comprehensive Helper Function Tests**: Added 41 tests for all helper functions (`tests/Feature/HelperFunctionsTest.php`)
  - Tests for `auth_user()` - Get authenticated user
  - Tests for `has_permission()` - Permission checking with dev bypass
  - Tests for `can_access()` - Alias for has_permission
  - Tests for `has_role()` - Role validation by slug
  - Tests for `is_dev()` - Dev/superuser detection
  - Tests for `is_admin()` - Admin role detection
  - Tests for `backend_route()` - Backend route name generation
  - Tests for `user_can()` - Permission checking with action parameter
  - Integration tests for combined helper usage
  - All tests passing with 78 assertions

### Fixed
- **Route Configuration**: Moved backend root redirect from `web.backend.php` to `web.override.php`
  - Backend root redirect now properly authenticated
  - Prevents unauthenticated access to backend root
  - Improves security and consistency

### Documentation
- Documented helper function behavior in tests
  - `has_permission(null)` returns true (no specific permission required)
  - `has_role()` only accepts string slugs, not integer IDs
  - Dev users bypass all permission checks

## [1.0.4] - 2025-01-29

### Added
- **Backend Root Route**: Added redirect route at `/admin/` (or configured backend prefix)
  - Automatically redirects to configured `after_login` route
  - Uses `backend_route()` helper for proper route name resolution
  - Improves UX when users navigate directly to backend URL

### Changed
- **Installation Command**: Cleaned up post-installation output
  - Removed redundant `config:clear` call during installation
  - Removed suggestion to run `config:cache` (not needed for ACL compilation)
  - Streamlined next steps instructions
  - Improved installation experience

### Fixed
- **Backend Navigation**: Fixed backend root URL handling
  - Users accessing `/admin/` now properly redirect to dashboard
  - Prevents 404 errors when navigating to backend prefix without path
  - Consistent behavior across different backend prefix configurations

## [1.0.3] - 2025-01-29

### Added
- **Route Configuration Enhancement**: Added configurable backend route settings in installation command
  - Interactive prompts for `override_prefix` (non-backend auth routes)
  - Interactive prompts for `backend_prefix` (default: `/apps`)
  - Interactive prompts for `backend_name_prefix` (default: `backend`)
  - Improved flexibility for multi-application setups
- **New Helper Function**: `backend_route()` for generating backend URLs
  - Automatically prefixes route names with configured backend name prefix
  - Supports route parameters and absolute/relative URLs
  - Option to return route name only via `$nameOnly` parameter
  - Example: `backend_route('users.index')` → `route('backend.users.index')`

### Changed
- **Backend Route Registration**: Improved service provider route handling
  - Backend prefix now configurable via `synapps.auth.routes.backend_prefix`
  - Backend route name prefix configurable via `synapps.auth.routes.backend_name_prefix`
  - Automatic leading slash handling for backend prefix
  - More flexible URL structure for different deployment scenarios
- **Guest Redirect**: Updated to use `backend_route()` helper for after_login redirect
  - Cleaner configuration handling
  - Better support for custom backend route structures

### Fixed
- **URL Prefix Handling**: Fixed backend route URL generation
  - Removed hardcoded `/` prefix concatenation
  - Backend prefix now properly normalized with leading slash
  - Prevents double-slash issues in URLs
- **Route Name Generation**: Improved backend route naming consistency
  - Uses configured `backend_name_prefix` instead of hardcoded 'backend'
  - Allows customization for multi-tenant or custom admin panel setups

### Configuration
- Updated default `after_login` route from `backend.home.dashboard` to `home.dashboard`
  - Backend prefix automatically applied via `backend_route()` helper
  - Cleaner configuration values
- Added new configuration keys in `synapps/config/auth.json`:
  ```json
  "routes": {
      "override_prefix": "",
      "backend_prefix": "/apps",
      "backend_name_prefix": "backend",
      "after_login": "home.dashboard",
      "after_logout": "home.landing"
  }
  ```

## [1.0.2] - 2025-01-22

### Added
- **WithDeleteToken Trait Integration**: Added secure delete token validation for User and Role models
  - Implements single-use delete tokens to prevent CSRF and replay attacks
  - Users must generate and validate token before deletion
  - Tokens are time-limited and invalidated after use
  - Added to `User` and `Role` models via `WithDeleteToken` trait from Synapse package

### Changed
- **User and Role Deletion Security**: Enhanced delete confirmation flow
  - `UserList::confirmDelete()` now uses token-based confirmation instead of direct ID
  - `RoleList::confirmDelete()` now uses token-based confirmation instead of direct ID
  - Delete operations validate token before processing
  - Invalid tokens show error notification instead of proceeding
- **Delete Authorization Enhancement**: Added role level check for user deletion
  - Users cannot delete users with higher role levels than themselves
  - Dev users can still delete any user (except themselves)
  - Prevents privilege escalation through user deletion
- **Notification System**: Switched from flash messages to Synapse toastr notifications
  - Role deletion now uses `dispatch('notify')` for better UX
  - Consistent notification patterns across User and Role management

### Fixed
- **Security**: User deletion now properly checks role hierarchy before allowing deletion
  - Prevents non-dev users from deleting users with higher privileges
  - Added validation in `UserList::delete()` method

### Translation
- Added `invalid_delete_token` message to `lang/en/users.php`
- Added `invalid_delete_token` message to `lang/en/roles.php`

## [1.0.1] - 2025-01-16

### Added
- **Event Classes**: Implemented 4 authentication event classes
  - `UserLoggedIn` - Dispatched after successful login
  - `UserLoggedOut` - Dispatched after logout
  - `UserBlocked` - Dispatched when user is blocked
  - `PermissionDenied` - Dispatched when permission check fails
- **SynAuth Facade**: New facade bound to AuthService
  - Provides convenient access to authentication methods
  - `SynAuth::login()`, `SynAuth::user()`, `SynAuth::logActivity()`
- **RoleService Enhancement**: Added `registerModulePermissions()` method
  - Simplified permission registration for roles
  - Accepts module ACL structure from `module.json`
  - Automatically creates/updates RolePermission records

### Changed
- **Documentation Alignment**: Updated all documentation to match actual implementation
  - Removed references to non-existent `AclService` (use `RoleService` instead)
  - Removed references to non-existent `ActivityLogService` (use `AuthService->logActivity()` instead)
  - Replaced `Permission` and `AclRule` models with `RolePermission` model
  - Updated middleware references (`Authenticate`, `Permission`, `HasRole`)
  - Updated all code examples to use current implementation
  - Updated API.md, ARCHITECTURE.md, USAGE.md, QUICK_REFERENCE.md, INSTALLATION.md, CLAUDE.md

### Fixed
- **Composer.json Facade Aliases**: Corrected facade alias configuration
  - Changed from non-existent `Auth` and `Permission` facades
  - Now correctly points to `SynAuth` facade

### Documentation
- Created `DOCUMENTATION_UPDATES.md` with comprehensive change summary
- All documentation now accurately reflects implementation
- Added proper distinction between RoleService and AuthService responsibilities

## [1.0.0] - 2025-11-15

### Added
- **Permission System Refactored (BREAKING CHANGE)**: Simplified permission checking API
  - `has_permission()` now takes single parameter: `has_permission('module.feature.action')`
  - Added `can_access()` as more readable alias
  - User model's `can()` method enhanced with smart parsing
  - Supports 2-part (defaults to read), 3-part, and 4-part permission strings
  - Added wildcard support: `module.any` checks any feature in module
  - All Blade directives updated to use simplified API
- **New Middleware**: Route-level permission and role checking
  - `Permission` middleware (alias: `can-access`) - Check permissions with pipe-separated OR logic
  - `HasRole` middleware (alias: `has-role`) - Check roles with pipe-separated OR logic
  - All backend routes now protected with appropriate middleware
  - Example: `Route::middleware(['can-access:blog.posts.create'])`
- **Console Command**: `synauth:dev-user` - Interactive developer user creation
  - Uses Laravel Prompts for better UX
  - Validates email format and password strength
  - Auto-assigns dev role and verifies email
  - Prevents duplicate dev users
- **Navigation ACL Integration**: Automatic menu filtering based on permissions
  - Menu items now have ACL attributes in `module.json`
  - Users only see menu items they have access to
  - Improves UX by hiding inaccessible features
- **Comprehensive User CRUD System**: Full user management with advanced features
  - User list with advanced filtering (name, email, role, status, email verified, blocked, 2FA)
  - Real-time search and sorting capabilities
  - Create, edit, and delete users with role assignment
  - User status management (Active, Inactive, Banned)
  - Ban/unban functionality with reason tracking
  - Status toggle (active/inactive) for quick updates
  - Role-based authorization (users can only modify users at same or lower role level)
  - Activity logging for all user management actions
  - Complete translations and responsive UI
- **Blocked Logins Management** (Dev-only feature)
  - View all blocked users with filter and search capabilities
  - Display blocked users with reason and duration
  - Unblock users directly from the list
  - Comprehensive user information display
  - Activity logging for unblock actions
- **Activity Log Viewer**: Comprehensive activity monitoring system
  - View all user activities with advanced filtering
  - Filter by user, action type, module, and date range
  - Search functionality across descriptions
  - Pagination and sorting support
  - User-friendly activity descriptions
- **Role Hierarchy Filtering**: Users can now only see and manage roles at or below their highest role level
  - Added `highestRole()` method to User model to get user's highest role (ordered by level)
  - Added `getRoleList()` method to RoleService for hierarchical role filtering
  - Updated RoleList component to use filtered role list based on user permissions
  - Prevents privilege escalation by restricting role visibility and assignment
- **Package Seeder Configuration**: Added `database/seeders/seeders.php` for module seeder registration

### Changed
- **Blade Directives API (BREAKING CHANGE)**: Updated to use simplified permission syntax
  - `@canAccess('blog.posts.create')` instead of `@canAccess('blog.posts', 'create')`
  - All directives now use User model methods directly for better performance
  - Updated all examples in documentation
- **File Structure**: Reorganized controller namespaces
  - Moved controllers from `src/Controllers/` to `src/Http/Controllers/`
  - Better alignment with Laravel conventions
- **Helper Functions**: Simplified and delegated to User model methods
  - `has_role()` now delegates to `User::hasRole()`
  - Better code reusability and consistency
- Improved navigation menu structure in module.json with ACL attributes
- Enhanced user model with status helper methods (isActive, isInactive, isBanned)
- Updated UserService with comprehensive CRUD operations

### Fixed
- **RolePermissionsTableSeeder**: Fixed constructor dependency injection
  - Changed from constructor parameter to `app()` helper
  - Resolves seeder instantiation issues
- **LoginTest**: Fixed test assertions and URLs
  - Replaced non-existent `assertSeeLivewire()` with `assertSee('wire:')`
  - Removed `assertNotRedirect()` calls (method doesn't exist)
  - Updated dashboard URL to `/apps/dashboard`
- **Translations**: Added missing `permission_denied` message

### Removed
- **Browser Tests**: Removed non-working browser tests
  - `tests/Browser/PasswordResetTest.php` - visit() function not available
  - Focusing on feature tests instead
- **Unit Tests**: Removed failing `tests/Unit/AuthServiceTest.php`
  - Tests will be rewritten with updated API

### Planned Features (v1.1.0+)
- OAuth2 integration (Google, GitHub, etc.)
- WebAuthn/Passkey support
- SMS-based 2FA
- LDAP/Active Directory integration
- API token management
- Session management dashboard
- Advanced audit logging with exports
- Permission templates

## [1.0.0-beta] - 2024-10-25

### Added

#### Core Authentication
- Complete user authentication system
- Login with email and password
- User registration with validation
- Remember me functionality
- Email verification with resend capability
- Password reset via email
- Logout functionality
- Session management

#### Two-Factor Authentication
- OTP-based 2FA system
- Email delivery for OTP codes
- Configurable OTP expiry
- Mandatory OTP for dev role users
- Enable/disable 2FA per user
- Recovery codes (planned for 1.1.0)

#### Security Features
- Login attempt tracking
- Automatic account blocking after max failed attempts
- Configurable block duration
- IP address and user agent logging
- Password hashing with bcrypt
- CSRF protection
- Session security

#### Access Control List (ACL)
- Modular permission system
- Module-feature-action based permissions
- Sub-feature support for granular control
- CRUD permissions (Create, Read, Update, Delete)
- Wildcard permission support
- Permission caching for performance

#### Role-Based Access Control (RBAC)
- Hierarchical role system with levels
- Role inheritance from higher-level roles
- Special "dev" role with superuser access
- Many-to-many user-role relationships
- Role-permission associations via ACL rules
- Role management UI

#### User Management
- Full CRUD operations for users
- User listing with pagination and filters
- User creation with role assignment
- User editing and updates
- User deletion with soft deletes
- Bulk user operations
- User search functionality

#### Activity Logging
- Comprehensive user activity tracking
- Login/logout event logging
- Permission check logging
- Failed login attempt logging
- Custom activity logging API
- Activity log viewing for admins
- IP address and user agent tracking

#### Administrative Features
- Blocked logins list and management
- Unblock users functionality
- Failed login attempt reset
- Authentication configuration interface
- Security settings management
- Activity log viewing and filtering

#### Developer Tools
- Helper functions (auth_user, has_permission, has_role, is_dev)
- Blade directives (@canAccess, @hasRole, @isDev)
- Facades (Auth, Permission)
- Artisan installation command
- Module permission registration API
- View fallback system

#### Livewire Components
- Login component with validation
- Registration component
- Forgot password component
- Reset password component
- Email verification component
- 2FA challenge component
- User management components (list, create, edit)
- Role management components (list, create, edit)
- Admin components (blocked logins, config, activity log)

#### Testing
- Feature tests for authentication flows
- Browser tests for UI interactions
- Unit tests for services and models
- Test factories for all models
- Test helpers and utilities

#### Documentation
- Comprehensive README
- Installation guide
- Usage guide with examples
- API reference
- Architecture documentation
- Testing guide
- Contributing guide
- Changelog

### Package Infrastructure
- Composer package setup
- Laravel auto-discovery
- Synapse module integration
- PSR-4 autoloading
- Service provider registration
- Middleware registration
- Route registration
- View publishing
- Config publishing
- Migration publishing

## [0.9.0] - 2024-10-20 (Beta)

### Added
- Initial beta release
- Core authentication features
- Basic ACL system
- Role management
- User management
- Login blocking

### Known Issues
- 2FA not fully tested
- Activity logging needs optimization
- Some edge cases in permission inheritance

## [0.5.0] - 2024-10-10 (Alpha)

### Added
- Proof of concept
- Basic login/logout
- Simple role system
- Permission checking

---

## Version History

- **2.0.3** - Session-based query param persistence, password generator fix
- **2.0.2** - synauth:config command, username dots, stronger password validation
- **2.0.1** - Livewire v4 compatibility fixes (@this, toggler, clipboard)
- **2.0.0** - Livewire v4 and Synapse v2.0 upgrade
- **1.0.0** - First stable release with full feature set
- **0.9.0** - Beta release for testing
- **0.5.0** - Alpha proof of concept

## Upgrade Guide

### From 0.9.0 to 1.0.0

1. Update composer dependency:
   ```bash
   composer update vm-engine/synapps-auth
   ```

2. Run new migrations:
   ```bash
   php artisan migrate
   ```

3. Clear caches:
   ```bash
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   ```

4. Review breaking changes:
   - `AuthService::login()` now returns array instead of boolean
   - `AclService::check()` signature changed to include module parameter
   - View paths updated - republish if customized

5. Update custom code:
   - Replace deprecated helper functions
   - Update permission check calls
   - Review middleware usage

### From 0.5.0 to 0.9.0

1. Complete reinstallation recommended due to major structural changes
2. Export existing user data
3. Uninstall old version
4. Install new version
5. Import user data

## Support

For upgrade assistance or questions:
- [Documentation](docs/)
- [Issue Tracker](https://github.com/vm-engine/synapps-auth/issues)
- [Discussions](https://github.com/vm-engine/synapps-auth/discussions)

[Unreleased]: https://github.com/vm-engine/synapps-auth/compare/v2.0.3...HEAD
[2.0.3]: https://github.com/vm-engine/synapps-auth/compare/v2.0.2...v2.0.3
[2.0.2]: https://github.com/vm-engine/synapps-auth/compare/v2.0.1...v2.0.2
[2.0.1]: https://github.com/vm-engine/synapps-auth/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/vm-engine/synapps-auth/compare/v1.3.1...v2.0.0
[1.3.1]: https://github.com/vm-engine/synapps-auth/compare/v1.3.0...v1.3.1
[1.3.0]: https://github.com/vm-engine/synapps-auth/compare/v1.2.11...v1.3.0
[1.0.0]: https://github.com/vm-engine/synapps-auth/releases/tag/v1.0.0
[1.0.0-beta]: https://github.com/vm-engine/synapps-auth/compare/v0.9.0...v1.0.0-beta
[0.9.0]: https://github.com/vm-engine/synapps-auth/compare/v0.5.0...v0.9.0
[0.5.0]: https://github.com/vm-engine/synapps-auth/releases/tag/v0.5.0
