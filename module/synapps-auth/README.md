# Synapse Authentication Module

![License](https://img.shields.io/badge/license-MIT-blue.svg)
![Laravel](https://img.shields.io/badge/laravel-13.x-red.svg)
![Livewire](https://img.shields.io/badge/livewire-4.x-purple.svg)

Advanced authentication package for Laravel 13 applications built on the Synapse modular architecture. Provides comprehensive authentication, authorization, 2FA, ACL, and role-based permission management.

## Features

- **Complete Authentication System**
  - User login with remember me functionality
  - User registration
  - Email verification with resend capability
  - Password reset via email
  - Logout functionality (Blade component with CSRF protection)

- **Two-Factor Authentication (2FA)**
  - OTP-based authentication (6-digit codes)
  - Email-delivered verification codes
  - Automatic OTP requirement for dev role users (configurable)
  - Optional OTP enablement per user
  - Configurable OTP expiry (default: 10 minutes)
  - Integrated with Synapse Alert component for error display

- **Security Features**
  - Login attempt tracking
  - Automatic account blocking after failed attempts
  - Configurable block duration
  - IP address and user agent logging
  - User activity tracking

- **Password Policies**
  - Temporary passwords: "Require password change on next login" on the user form forces a change before anything else is reachable
  - Password expiry every N days — globally (`password.expiry` in `auth.json`) and/or per user
  - API login and token refresh refuse users who must change their password (`403 password_change_required`)

- **Access Control List (ACL)**
  - Fine-grained permission system
  - Module-based permissions
  - Feature and sub-feature level control
  - CRUD permissions (Create, Read, Update, Delete)
  - Direct per-user permissions (allow/deny), independent of roles — deny always wins
  - Wildcard (`*`) rows, where an exact match outranks a wildcard
  - Temporary grants/denies with an `expires_at`
  - ABAC conditions evaluated against a subject (`$user->can('blog.posts.update', $post)`)
  - `&` / `|` combinators in `can()` (`'a&b|c'` = `(a AND b) OR c`)

- **Role-Based Access Control (RBAC)**
  - Hierarchical role system with levels (0-999)
  - Role inheritance from higher-level roles via `based_on` relationship
  - Special "dev" role (level 0) with superuser access and mandatory 2FA
  - Full CRUD for role management with Livewire components
  - Permission assignment UI with table layout and CRUD columns
  - Module-level "Select All" checkboxes for bulk permission management
  - Alpine.js-based checkbox manipulation for instant client-side feedback
  - User-role assignment (many-to-many relationship)
  - Toastr notifications for success/error messages

- **User Management**
  - Full CRUD operations for users
  - Soft delete with username/email anonymization, restore, and a "Show Trashed" view
  - Dev-only permanent delete — OTP-protected, refused while any FK row still references the user
  - Dev-only impersonation of non-dev users, with the impersonator recorded on every activity-log row
  - User activity log viewing, with encrypted before/after change details behind OTP
  - Blocked login management
  - Failed login attempt reset

- **API User Management**
  - Dedicated API user accounts for server-to-server authentication
  - Permanent bearer tokens (never expire, no login flow required)
  - Per-token IP whitelist with CIDR range support (e.g. `10.0.0.0/24`)
  - Per-token HMAC signing secrets (encrypted at rest, one-time plaintext display)
  - Token management UI (generate, revoke, list tokens, edit allowed IPs, Generate/Rotate/Clear signing secret)
  - One-time plaintext token display with copy-to-clipboard (HTTP fallback included)
  - Reuses existing role/permission system for API users
  - Separate admin interface from regular users

- **HMAC Request Signing** (`api.signed` middleware)
  - HMAC-SHA256 request signatures for high-value API endpoints (integrity + replay protection beyond the bearer token)
  - Canonical `StringToSign`: `METHOD\nPATH\nX-Timestamp\nSHA256(BODY)`
  - Configurable clock-skew tolerance via `synapps.auth.api.signing.tolerance_seconds` (default 300s) or per-route override (`api.signed:60`)
  - Strict ISO 8601 validation on `X-Timestamp` — permissive Carbon formats are rejected
  - Constant-time signature comparison (`hash_equals`) — immune to timing attacks
  - Distinct error codes for each failure: `missing_signature_headers`, `invalid_timestamp`, `timestamp_expired`, `signing_not_configured`, `invalid_signature`

- **Session-Based State Persistence**
  - All list/table components remember their search, filter, sort, and pagination state in the session via the `RemembersQueryParams` trait
  - Navigating back from a detail view (breadcrumb, browser back, direct link) restores previous state automatically
  - URL query parameters always take precedence, so shared/bookmarked URLs continue to work correctly
  - `clearFilters()` methods call `forgetRememberedParams()` to fully reset session state

- **Role Management**
  - `synauth:permission-diff` to sync a role with the current permissions of its based-on parent
  - Full CRUD operations for roles with Livewire components
  - Role list with search and filtering
  - Role creation with automatic slug generation (Alpine.js)
  - Role editing with dev role protection
  - Permission assignment with intuitive table UI
  - Role hierarchy configuration with `based_on` inheritance
  - Permission copying from parent roles
  - Role deletion with safety checks (user count, dependent roles)

- **Administrative Tools**
  - Blocked logins list and management
  - Authentication configuration interface
  - User activity monitoring
  - Security settings management

- **Developer Experience**
  - Helper functions for permission checks
  - Blade directives for UI control
  - Facades for clean API access
  - Livewire components for rapid development
  - View fallback system (app → package)
  - Custom Authenticate middleware with module route support
  - Synapse Alert component integration for consistent error messaging

## Requirements

- PHP 8.5 or higher
- Laravel 13.x
- Livewire 4.x (transitive via `vm-engine/synapse`)
- vm-engine/synapse ^3.4 (the views use `<x-synapse-adv-select>`, `<x-synapse-per-page-selector>` and the CSP-safe Alpine build; `synauth:config --dev` uses `Services\ConfigDiff`)

## Installation

### Step 1: Install via Composer

This is a private package — add its VCS repository to your `composer.json` **before** requiring it, so Composer knows where to fetch it from:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "ssh://git@repo.4visionmedia.com:40288/vm-engine/synapps-auth.git"
        }
    ]
}
```

Then require it:

```bash
composer require vm-engine/synapps-auth
```

### Step 2: Run Installation Command

```bash
php artisan synauth:install
```

This interactive command will:
- Prompt for feature configuration
- Ask if you want to override Laravel's default auth middleware
- Set security settings
- Create the initial "dev" user
- Save configuration to `synapps/config/auth.json`
- Run migrations

**Example Installation Flow:**

```
┌ Synapse Authentication Installation ─────────────────────────────┐
│                                                                   │
│  Use Synapse Auth as default (standard "auth" middleware)?       │
│  > yes                                                            │
│                                                                   │
│  Enable user registration? (yes/no) [yes]:                       │
│  > yes                                                            │
│                                                                   │
│  Enable email verification? (yes/no) [yes]:                      │
│  > yes                                                            │
│                                                                   │
│  Enable Two-Factor Authentication? (yes/no) [yes]:               │
│  > yes                                                            │
│                                                                   │
│  Max login attempts before blocking [5]:                         │
│  > 5                                                              │
│                                                                   │
│  Block duration in minutes [30]:                                 │
│  > 30                                                             │
│                                                                   │
│  Dev user name:                                                   │
│  > Admin User                                                     │
│                                                                   │
│  Dev user email:                                                  │
│  > admin@example.com                                              │
│                                                                   │
│  Dev user password:                                               │
│  > ********                                                       │
│                                                                   │
└───────────────────────────────────────────────────────────────────┘

  INFO  Configuration saved to synapps/config/auth.json
  INFO  Migrations completed.
  INFO  Dev user created successfully.
  INFO  Synapse Auth installation complete!
```

### Step 3: Discover Modules

```bash
php artisan synapps:discover
```

### Step 4: Compile Configuration (includes ACL)

```bash
php artisan config:cache
```

This compiles all module ACLs into `synapps/config/compiled/acl.json`.

### Step 5: Run Migrations (if not done by installer)

```bash
php artisan migrate
```

## Quick Start

### Protecting Routes

**If you enabled "Use Synapse Auth as default" during installation:**

Use Laravel's standard `auth` middleware - it works automatically!

```php
// routes/web.php
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    });
});
```

When `override_default_auth` is `true` in your configuration, Synapse Auth automatically:
- Overrides Laravel's default `auth` middleware
- Redirects unauthenticated users to `auth.login` (the Synapse module prefixed route)
- Maintains all standard Laravel authentication behavior

**If you did NOT override default auth:**

Use the explicit `synauth:auth` middleware:

```php
Route::middleware(['synauth:auth'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    });
});
```

### Checking Permissions in Routes

Use the `can-access` middleware for fine-grained access control:

```php
Route::middleware(['auth', 'can-access:blog.posts.create'])
    ->get('/posts/create', [PostController::class, 'create']);

Route::middleware(['auth', 'can-access:blog.posts.update'])
    ->put('/posts/{post}', [PostController::class, 'update']);
```

### Using Helper Functions

```php
// Get authenticated user
$user = auth_user();

// Check permission
if (has_permission('blog', 'posts', 'create')) {
    // User can create posts
}

// Check role
if (has_role('admin')) {
    // User is an admin
}

// Check if dev user
if (is_dev()) {
    // User has dev role
}
```

### Using Blade Directives

```blade
{{-- Check permission --}}
@canAccess('blog.posts', 'create')
    <a href="/posts/create" class="btn btn-primary">Create Post</a>
@endCanAccess

{{-- Check role --}}
@hasRole('admin')
    <a href="{{ route('backend.auth.users.index') }}" class="btn btn-secondary">Admin Panel</a>
@endHasRole

{{-- Check dev role --}}
@isDev
    <a href="/dev/tools" class="btn btn-warning">Developer Tools</a>
@endIsDev
```

### Using Facades

```php
use VmEngine\SynAuth\Facades\Auth;
use VmEngine\SynAuth\Facades\Permission;

// Get current user
$user = Auth::user();

// Check permission with facade
if (Permission::check('blog', 'posts', 'delete')) {
    // Can delete posts
}

// Get user permissions
$permissions = Permission::getUserPermissions($user);
```

## Configuration

### Configuration File

The installation command automatically creates `synapps/config/auth.json` with your chosen settings.

**Configuration Structure:**

```json
{
    "override_default_auth": true,
    "features": {
        "registration": true,
        "email_verification": true,
        "two_factor": true,
        "passkeys": false,
        "remember_me": true,
        "password_reset": true,
        "invitations": false,
        "geoip": false
    },
    "passkeys": {
        "rp_id": ""
    },
    "invitations": {
        "expiry_hours": 48
    },
    "geoip": {
        "cloudflare_header": false,
        "online_lookup": false,
        "maxmind": {
            "account_id": "env::MAXMIND_ACCOUNT_ID",
            "license_key": "env::MAXMIND_LICENSE_KEY"
        }
    },
    "security": {
        "max_login_attempts": 5,
        "block_duration_minutes": 30,
        "ip_block_enabled": true,
        "max_ip_login_attempts": 20,
        "ip_block_duration_minutes": 30,
        "require_2fa_for_dev": true,
        "otp_expiry_minutes": 10
    },
    "password": {
        "stronger_validation": false,
        "expiry": { "enabled": false, "days": 90 }
    },
    "session": {
        "lifetime": 120,
        "expire_on_close": false
    },
    "routes": {
        "override_prefix": "",
        "backend_prefix": "/apps",
        "backend_name_prefix": "backend",
        "after_login": "home.dashboard",
        "after_login_frontend": "home.landing",
        "after_logout": "home.landing",
        "middleware": ["web"]
    }
}
```

### Accessing Configuration

The auth configuration is merged into the Synapse config and accessible via `config('synapps.auth')`:

```php
// Check if feature is enabled
if (config('synapps.auth.features.registration')) {
    // Registration is enabled
}

// Get security settings
$maxAttempts = config('synapps.auth.security.max_login_attempts');
$blockDuration = config('synapps.auth.security.block_duration_minutes');

// Check if default auth is overridden
$useDefaultAuth = config('synapps.auth.override_default_auth');
```

### IP Blocking

Besides the per-user block, an IP address is blocked for `ip_block_duration_minutes` after `max_ip_login_attempts` failed logins **across any accounts** (web, API and 2FA), so an attacker can't just move on to another username. Failures where the password was correct (`password_change_required`, `account_inactive`, `account_banned`) don't count. The counter restarts when the last failure is older than the block duration, so occasional typos from a shared office IP never add up. Rejected attempts are logged with the `ip_blocked` failure reason (API login returns `403`, `error: ip_blocked`). Admins can see and unblock IPs on the **Blocked Logins** page. Configure it with `synauth:install` / `synauth:config`.

Sign-in answers never reveal an account. An unknown account, a temporarily locked account (even with the right password) and a wrong password all get the same "Invalid credentials." with the same timing; unknown accounts are checked against a throwaway password hash. A ban is shown only to someone who typed the right password. Login Attempts still records the real reason (`user_not_found`, `account_blocked`, …).

The account lock counts wrong passwords and restarts the count once the last failure is older than `block_duration_minutes`. Once an IP has failed `max_login_attempts` times within the IP block window, its failed sign-ins carry a warning: more failures will block sign-in from this network, followed by a password-reset hint when `features.password_reset` is on. The API sends it as `warning`. The warning depends only on the IP, so it says nothing about any account. If `max_ip_login_attempts` is not above `max_login_attempts`, the IP is blocked before the warning can show. A password reset lifts an account lock.

Behind a proxy or load balancer, configure Laravel's TrustProxies, otherwise every request has the proxy's IP and one bad actor blocks everybody.

### Sign-in Country (GeoIP)

With `features.geoip` on, every login attempt, blocked IP and activity-log entry stores the country of its IP address (`country_code`). The country is shown with its flag next to the IP on Login Attempts (which can be filtered by country), Blocked Logins and both activity logs. It is resolved once, when the row is written:

1. **MaxMind GeoLite2-Country file**, when one has been downloaded. Create a free MaxMind account, put `MAXMIND_ACCOUNT_ID` and `MAXMIND_LICENSE_KEY` in `.env` (`auth.json` only holds `env::` references to them), run `php artisan synapps:config` (again after any change to those variables), then `php artisan synauth:geoip-update`. The download refreshes weekly through the scheduler.
2. **Cloudflare's `CF-IPCountry` header**, only with `geoip.cloudflare_header` on. Leave it off unless the app is served through Cloudflare: without Cloudflare anyone can send that header.
3. **ipinfo.io**, only with `geoip.online_lookup` on. This sends sign-in IP addresses to a third party; answers are cached for 30 days.

Private and local IPs are never looked up, and a failed lookup just leaves the country empty. Configure it with `synauth:install` / `synauth:config`.

This product includes GeoLite2 data created by MaxMind, available from [https://www.maxmind.com](https://www.maxmind.com).

### Role Label Overrides (`roles.seeder`)

Role **slugs** are fixed (`dev`, `admin`, `user`, `guest`) — grants, policies, `has-role` checks and tests all key off them and never change. Only the display **name** is overridable per deployment, so one installation can call the `admin` role "Amilin" while another keeps "Administrator":

```json
{
    "roles": {
        "seeder": {
            "admin": "Amilin",
            "user": "Anggota"
        }
    }
}
```

The seeders read `config("synapps.auth.roles.seeder.{$slug}", $defaultName)`, each with its own hardcoded fallback — an absent key simply yields the default, so this is fully backward compatible. The key survives `synauth:config` (it merges recursively over your existing file).

**This is a seed default, not the source of truth.** The seeders use `firstOrCreate`, so the override only names a role the moment it is first inserted — on a fresh install or a newly provisioned tenant. Adding the key to an existing installation changes nothing, and a name an admin edited in the Roles UI is never overwritten by a re-run. The database always wins. It is per-deployment, not per-tenant.

Other Synapse modules that seed their own roles follow the same `synapps.auth.roles.seeder.*` convention, so labels stay consistent across packages. Model factories deliberately keep hardcoded names — they are test fixtures, not deployment config.

### Editing Configuration

You can manually edit `synapps/config/auth.json` to change settings. After editing, clear the config cache:

```bash
php artisan config:clear
```

Alternatively, use the interactive `synauth:config` command to update any configuration option at any time (same wizard as the install command, but non-destructive):

```bash
php artisan synauth:config

# Apply all defaults without prompts
php artisan synauth:config --no-prompts

# Per-developer override: write only the answers you changed to auth.dev.json
php artisan synauth:config --dev
```

With `--dev`, `auth.json` is left untouched: prompts default to the effective config (`auth.json` + `auth.dev.json`) and only the values you change are merged into `synapps/config/auth.dev.json`.

The command covers all configuration sections: feature toggles, 2FA options (Email OTP, TOTP, issuer name, backup codes), passkeys (on/off and the passkey domain, `passkeys.rp_id`), invitations, sign-in country (GeoIP), login credential mode, username settings, security settings, session settings, and route prefixes.

## Usage

### Registering Module Permissions

In your module's service provider:

```php
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Services\RoleService;

$admin = Role::where('slug', 'admin')->first();

app(RoleService::class)->registerModulePermissions($admin, 'blog', [
    'posts' => ['label' => '__blog::acl.posts', 'create' => 1, 'read' => 1, 'update' => 1, 'delete' => 1],
    'categories' => ['label' => '__blog::acl.categories', 'create' => 1, 'read' => 1, 'update' => 1, 'delete' => 1],
]);
```

Most modules don't call this — they declare an `acl` block in `module.json`, which `synapps:compile` picks up.

### Creating Roles Programmatically

```php
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;

$role = Role::create([
    'name' => 'Blog Editor',
    'slug' => 'blog-editor',
    'level' => 10,
    'description' => 'Can manage blog posts',
]);

RolePermission::create([
    'role_id' => $role->id,
    'module_slug' => 'blog',
    'feature_slug' => 'posts',   // or '*' for every feature of the module
    'can_create' => true,
    'can_read' => true,
]);

$user->roles()->attach($role->id);
```

### Direct User Permissions

Grant or deny a permission to one user, independent of their roles (admin UI: **Users → Permissions**, `{backend_prefix}/auth/users/{userId}/permissions`, default `/apps/auth/users/{userId}/permissions`):

```php
use VmEngine\SynAuth\Enums\PermissionType;
use VmEngine\SynAuth\Models\UserPermission;

UserPermission::create([
    'user_id' => $user->id,
    'type' => PermissionType::Deny,          // or PermissionType::Allow
    'module_slug' => 'blog',
    'feature_slug' => 'posts',
    'can_delete' => true,
    'expires_at' => now()->addWeek(),        // optional — expired rows are ignored
]);
```

Resolution (`PermissionResolver`): dev bypass → direct deny → direct allow → role grant → default deny. Within a tier an exact match beats a `*` wildcard, so a direct deny works as an exception to a wildcard grant.

**ABAC conditions.** `role_permissions.condition` / `user_permissions.condition` hold an optional JSON condition tree. A row with a condition only counts when a subject is passed and the condition passes (fails closed otherwise):

```php
// condition: {"field": "author_id", "operator": "eq", "value": "$user.id"}
$user->can('blog.posts.update', $post);
```

Leaves are `{field, operator, value}` with `eq`/`neq`/`gt`/`lt`/`in`/`contains`, groups are `{"and": [...]}`/`{"or": [...]}`, and `$user.<path>` resolves against the acting user. There is no UI for conditions yet — set them via seeders/Tinker (saving permissions in the UI preserves existing conditions).

**Combinators:** `$user->can('blog.posts.update&blog.posts.delete')` requires both; `|` requires either; `&` binds tighter than `|`.

**Syncing derived roles:** `based_on` copies the parent's permissions only once, at creation. `php artisan synauth:permission-diff {role} [--all] [--dry-run]` shows what the parent has gained since and lets you copy selected gaps.

### Password Policies

- **Temporary password** — tick "Require password change on next login" on the user form (sets `users.password_change_required`). The `RequirePasswordChange` middleware redirects the user to `auth.password.change` until they set a new password.
- **Expiry** — enable globally with `password.expiry.enabled` / `password.expiry.days` in `auth.json` (asked by `synauth:install` / `synauth:config`), or per user on the user form (per-user expiry works even when global expiry is off; empty days = global days). `users.password_changed_at` is stamped on every password change.

`User::mustChangePassword()` (temporary flag OR expired) drives both. API login returns `403 password_change_required` and token refresh is refused until the password is changed on the web.

### User Deletion

`UserService::delete()` soft-deletes and anonymizes the identity (`{username}_deleted_{token}` / `deleted_{token}_{email}`) so the username/email can be reused immediately. `UserService::restore()` reverses it, refusing if the identity is now taken. `UserService::permanentlyDelete()` (dev only, user must be trashed, OTP-verified in the UI) refuses while `findDependentTables()` finds any FK row still referencing the user, and returns the blocking `table.column` list.

### Impersonation (dev only)

A dev can act as any non-dev user from the users list ("Impersonate"). `ImpersonationService` (`start()`, `stop()`, `isImpersonating()`, `impersonator()`, `canImpersonate()`) keeps the state in the `impersonator_id` session key. While impersonating:

- Every activity-log row keeps the impersonated user as `user_id` and records the dev in `user_activities.impersonator_id`; `impersonate.start` / `impersonate.stop` are logged against the dev
- `BlockWhileImpersonating` returns 403 on profile, two-factor settings and password-change pages
- Logout ends the whole session

Show the banner in your layout with `<x-synauth::impersonation-banner />` (it posts to `auth.impersonate.stop`), or branch on `@impersonating ... @endimpersonating`.

### Logging User Activity

```php
log_activity()
    ->module('blog')
    ->feature('posts')
    ->action('update')                      // required
    ->metaBefore($before)                   // optional, stored encrypted
    ->metaAfter($post->only(['title', 'status']))
    ->log();                                // user defaults to Auth::id(); description auto-generated
```

Or directly: `SynAuth::logActivity(?int $userId, string $action, string $description, string $feature = 'authentication', string $module = 'auth', ?array $before = null, ?array $after = null)`.

`before`/`after` go into `UserActivity::metadata` (an `encrypted:array` cast) and are only shown after OTP verification in the activity log's "Change Details" modal. `UserActivity::snapshot($model, ['relation'])` builds a snapshot from a model plus `belongsTo`/`hasOne` relations. Action/module/feature labels are translated via `synauth::activity.labels.{actions,modules,features}`.

### View Fallback System

The module uses a view fallback system. To customize views:

1. **Application-level** - Create views in `resources/views/vendor/synapps-auth/`
2. **Package-level** - Falls back to package views if not found

Example in Livewire component:

```php
public function render()
{
    // Tries: resources/views/vendor/synapps-auth/livewire/login.blade.php
    // Falls back to: vendor/vm-engine/synapps-auth/resources/views/livewire/login.blade.php
    return view('synapps-auth::livewire.login');
}
```

### Using Components

#### Logout Button Component

The package provides a Blade component for logout functionality:

```blade
{{-- Basic logout button --}}
<x-synauth-logout>
    Logout
</x-synauth-logout>

{{-- With custom styling --}}
<x-synauth-logout class="btn btn-danger">
    <i class="fa-solid fa-right-from-bracket"></i> Sign Out
</x-synauth-logout>

{{-- As a link-styled button --}}
<x-synauth-logout class="text-sm text-red-600 hover:underline">
    Logout
</x-synauth-logout>
```

The component:
- Automatically creates a POST form with CSRF protection
- Redirects to `synapps.auth.routes.after_logout` configured route
- Supports all standard HTML button attributes via `$attributes`
- Uses the slot for button content

#### Error Display with Synapse Alert

The login page uses the Synapse Alert component for consistent error messaging:

```blade
{{-- In your views --}}
@if ($errorMessage)
    <x-synapse-alert
        type="danger"
        title="Authentication Error"
        class="mb-4"
    >
        {{ $errorMessage }}
        @if ($warningMessage)
            <div class="mt-2 text-sm">{{ $warningMessage }}</div>
        @endif
    </x-synapse-alert>
@endif
```

Available alert types: `success`, `warning`, `danger`, `info`

## Available Routes

After installation, these routes are available. Backend routes live under `{backend_prefix}/auth/` — shown here with the default `/apps` prefix, configurable via `synauth:install` / `synauth:config` (`routes.backend_prefix` in `auth.json`). Prefer route names (`route('backend.auth.users.index')` / `backend_route()`) over hardcoded paths. Form submissions are handled by the Livewire page components, so most pages have no separate POST route.

```
# Public / guest (no URL prefix)
GET  /login                               auth.login
GET  /register                            auth.register
GET  /password/reset                      auth.password.request
GET  /password/reset/{token}              auth.password.reset
GET  /email/verify                        auth.verification.notice
GET  /email/verify/{id}/{hash}            auth.verification.verify
GET  /otp-challenge                       auth.otp-challenge
POST /logout                              auth.logout.frontend

# Authenticated user
GET  /profile                             auth.profile.edit
GET  /profile/security                    auth.profile.security
GET  /profile/activity                    auth.profile.activity
GET  /profile/email/verify/{id}/{token}   auth.profile.email.verify
GET  /password/change                     auth.password.change
GET  /auth/settings/two-factor            auth.settings.two-factor
POST /impersonate/stop                    auth.impersonate.stop

# Backend (permission-gated per feature)
GET  /apps/auth/users                     backend.auth.users.index
GET  /apps/auth/users/create              backend.auth.users.create
GET  /apps/auth/users/{userId}/edit       backend.auth.users.edit
GET  /apps/auth/users/{userId}/permissions backend.auth.users.permissions
GET  /apps/auth/roles                     backend.auth.roles.index
GET  /apps/auth/roles/create              backend.auth.roles.create
GET  /apps/auth/roles/{role}/edit         backend.auth.roles.edit
GET  /apps/auth/roles/{role}/permissions  backend.auth.roles.permissions
GET  /apps/auth/api-users                 backend.auth.api_users.index
GET  /apps/auth/api-users/create          backend.auth.api_users.create
GET  /apps/auth/api-users/{userId}/edit   backend.auth.api_users.edit
GET  /apps/auth/activity-log              backend.auth.activity_log.index
GET  /apps/auth/login-attempts            backend.auth.login_attempts.index
GET  /apps/auth/blocked-logins            backend.auth.blocked_logins.index
GET  /apps/auth/settings                  backend.auth.settings.index
POST /apps/auth/logout                    backend.auth.logout
```

## API Reference

### Helper Functions

```php
auth_user(): ?User
has_permission(?string $permission): bool        // 'blog.posts.create', 'a&b', 'a|b'
can_access(?string $permission): bool            // alias of has_permission()
user_can(string $permission, string $action = 'read'): bool
has_role(string|int $role): bool
is_dev(): bool
is_admin(): bool
backend_route(string $name, array $parameters = [], bool $absolute = true, bool $nameOnly = false): string
log_activity(): ActivityLogBuilder
```

### Blade Directives

```blade
@canAccess('blog.posts.create') ... @endCanAccess
@hasRole('admin') ... @endHasRole
@hasAnyRole('admin|editor') ... @endHasAnyRole
@hasDirectPermission('blog.posts.delete') ... @endHasDirectPermission
@isDenied('blog.posts.delete') ... @endIsDenied
@isDev ... @endIsDev
@impersonating ... @endimpersonating
@unlessCanAccess('blog.posts.delete') ... @endCanAccess   {{-- PascalCase @unless<Name> aliases for the 11 check directives --}}
```

Full list: [docs/BLADE_DIRECTIVES.md](docs/BLADE_DIRECTIVES.md).

### Facades

```php
use VmEngine\SynAuth\Facades\SynAuth;

SynAuth::user();
SynAuth::check();
SynAuth::attempt($credentials, $remember);
SynAuth::logout();
SynAuth::logActivity($userId, $action, $description, $feature, $module, $before, $after);
```

### Models

```php
// User (SoftDeletes)
VmEngine\SynAuth\Models\User
- hasRole(string $slug) / hasAnyRole('a|b'): bool
- getRoles(): array, highestRole(): ?Role, isDev(): bool
- can(string $ability, mixed $subject = null): bool
- resolvePermission(string $ability, mixed $subject = null): PermissionResult
- mustChangePassword() / passwordExpired(): bool, passwordExpiryDays(): ?int
- isBlocked(), block(int $minutes), unblock()

// Role
VmEngine\SynAuth\Models\Role
- users(), rolePermissions(), basedOn(), derivedRoles()
- isHigherThan(Role|string $role): bool, hasPermission(...), getAllPermissions()

// RolePermission / UserPermission — permission rows (module/feature/sub_feature slugs, can_* flags, condition; UserPermission adds type + expires_at)

// UserActivity
VmEngine\SynAuth\Models\UserActivity
- user(), impersonator(): BelongsTo
- metadata: encrypted ['before' => ..., 'after' => ...]
- static label(string $group, ?string $key), static snapshot(Model $model, array $relations = [])
- scopes: forUser, forModule, forFeature, forAction, recent
```

## Testing

### Running Tests

```bash
# Run all package tests (from Laravel project root)
php vendor/bin/pest packages/synapps-auth/tests

# Run feature tests only
php vendor/bin/pest packages/synapps-auth/tests/Feature

# Run specific test
php vendor/bin/pest --filter=test_user_can_login
```

### Example Tests

```php
use VmEngine\SynAuth\Models\User;
use Livewire\Volt\Volt;

test('user can login with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password'),
    ]);

    $this->post('/login', [
        'email' => 'test@example.com',
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

test('login is blocked after max attempts', function () {
    $user = User::factory()->create();

    // Attempt login 5 times with wrong password
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    // 6th attempt should be blocked
    $this->post('/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertSessionHas('error', 'Account temporarily blocked');
});
```

## Security

If you discover any security-related issues, please email security@vm-engine.com instead of using the issue tracker.

## Credits

- [VM Engine Team](https://github.com/vm-engine)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

## Support

- [Documentation](docs/)
- [Issue Tracker](https://github.com/vm-engine/synapps-auth/issues)
- [Discussions](https://github.com/vm-engine/synapps-auth/discussions)

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for recent changes.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.
