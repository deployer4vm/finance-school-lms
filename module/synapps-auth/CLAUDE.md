# CLAUDE.md

# Import personal global standards
@~/.claude/CLAUDE.md

---

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## ⚠️ IMPORTANT: Git Commit and Push Policy

**NEVER commit and push changes without explicit user approval.**

When you complete tasks:
1. Show the user what changes were made
2. Wait for the user to review the changes
3. Only commit and push after the user explicitly approves

Do NOT automatically commit and push, even if changes are complete. Always ask first:
- "Would you like me to commit and push these changes?"
- "Ready to commit? Here's what will be included..."

This applies to ALL repositories in this project (main repo, packages, synapps, etc.).

## Project Overview

This is the **synapps-auth** package - a comprehensive Laravel 13 authentication module built for the Synapse modular architecture. It provides authentication, authorization, two-factor authentication (2FA), access control lists (ACL), and role-based permission management.

**Package Name:** `vm-engine/synapps-auth`
**Type:** Laravel Package for Synapse modular system
**Requirements:** PHP 8.5+, Laravel 13.x, `laravel/sanctum` ^4.0, `vm-engine/synapse` ^3.4 (Livewire comes transitively via synapse, currently ^4.0)

> The 3.0.0 views use synapse 3.0-only pieces (`<x-synapse-adv-select>`, `<x-synapse-per-page-selector>`, the CSP-safe Alpine build, Phosphor icons). (The old ^2.4.5 floor came from the reCAPTCHA widget's `csp_nonce()` use, see v2.3.16.)

When implementing features:
1. Follow the architecture defined in `docs/ARCHITECTURE.md`
2. Reference the API specifications in `docs/API.md`
3. Use the patterns described in `docs/USAGE.md`
4. Adhere to the database schema in `docs/ARCHITECTURE.md`

## Development Commands

### Installation & Setup
```bash
# For local development (add to root composer.json first)
composer require vm-engine/synapps-auth @dev

# Run interactive installer
php artisan synauth:install

# Discover modules
php artisan synapps:discover

# Run migrations (if not done by installer)
php artisan migrate
```

### Testing
```bash
# Run all package tests
./vendor/bin/pest vendor/vm-engine/synapps-auth/tests

# Run feature tests
./vendor/bin/pest vendor/vm-engine/synapps-auth/tests/Feature

# Run browser tests (Pest Browser Testing with Playwright)
./vendor/bin/pest vendor/vm-engine/synapps-auth/tests/Browser

# Run specific test
./vendor/bin/pest --filter=test_user_can_login

# Run with coverage
./vendor/bin/pest --coverage
```

### Code Quality
```bash
# Fix code style
./vendor/bin/pint

# Check without fixing
./vendor/bin/pint --test
```

### Development Workflow
```bash
# Clear caches during development
php artisan config:clear
php artisan route:clear
php artisan view:clear

# After making changes to modules
php artisan synapps:discover
```

## Architecture Overview

### Layered Architecture

The package follows a strict layered architecture:

```
Application Layer (Routes, Controllers, Livewire Components)
    ↓
Middleware Layer (Authenticate, Permission, HasRole, RequirePasswordChange, BlockWhileImpersonating, OtpProtect)
    ↓
Service Layer (AuthService, PermissionResolver, ConditionEvaluator, UserPermissionService, RoleService, UserService, ImpersonationService, TwoFactorService)
    ↓
Model Layer (User, Role, RolePermission, UserPermission, LoginAttempt, UserActivity)
    ↓
Database Layer (Migrations, Seeders, Factories)
```

### Key Components

**Namespace:** `VmEngine\SynAuth\`

**Models:**
- `Models\User` - User with roles and permissions (includes `is_api_user` flag for API users); `SoftDeletes`; `mustChangePassword()` / `passwordExpired()` for password policies
- `Models\Role` - Hierarchical roles with inheritance (level-based)
- `Models\RolePermission` - Role-specific permissions with CRUD flags (+ optional `condition`)
- `Models\UserPermission` - Direct per-user allow/deny rows (`type` = `PermissionType::Allow|Deny`, optional `expires_at`, `condition`)
- `Models\LoginAttempt` - Security audit log
- `Models\UserActivity` - User activity audit log; `metadata` is `encrypted:array` (`['before' => ..., 'after' => ...]`), `impersonator_id` set while a dev impersonates; static `snapshot()` / `label()`
- `Models\PasswordResetToken` - Password reset tokens

**Services:**
- `Services\AuthService` - Core authentication (login, logout, password reset, activity logging)
- `Services\TwoFactorService` - 2FA management (OTP via email, stored as bcrypt hash since v2.3.12 — verified with `Hash::check`, never compared/read in plaintext)
- `Services\RoleService` - Role management, hierarchy, and permission registration
  - `canEdit(User $user, Role $role): bool` - can edit role's basic data (name/slug/level/description). Non-dev users: allowed for strictly-lower-privilege roles (`role.level > user.highestRole.level`) and for their own assigned role (data only, not permissions)
  - `canEditPermissions(User $user, Role $role): bool` - stricter than `canEdit()` — non-dev users may only edit permissions for roles with a strictly higher level number than their own; **never** their own role or any higher-privilege role, even if `canEdit()` would allow it
- `Services\UserService` - User management and CRUD operations; `delete()` = soft delete + username/email anonymization, `restore()`, `permanentlyDelete()` (dev only, refused while `findDependentTables()` finds FK rows), `changeRequiredPassword()`
- `Services\PermissionResolver` - the single permission resolution path used by `User::can()` / `resolvePermission()` (see Permission Resolution below)
- `Services\ConditionEvaluator` - ABAC condition trees (`{field, operator, value}` leaves with `eq/neq/gt/lt/in/contains`, `and`/`or` groups, `$user.<path>` placeholders)
- `Services\UserPermissionService` - direct user permissions; `canEditPermissions()` mirrors `RoleService`'s rule (non-dev actors only edit strictly lower-privilege users)
- `Services\ImpersonationService` - dev-only impersonation (`start/stop/isImpersonating/impersonator/canImpersonate`), state in the `impersonator_id` session key
- `Services\ActivityLogBuilder` - fluent builder behind `log_activity()`

**Middleware:**
- `Middleware\Authenticate` (alias: `auth`, `synauth:auth`) - Authentication guard
- `Middleware\Permission` (alias: `can-access`) - Permission validation with support for pipe-separated permissions
- `Middleware\HasRole` (alias: `has-role`) - Role validation with support for pipe-separated roles
- `Middleware\RequirePasswordChange` - web group + Livewire persistent; redirects users with `mustChangePassword()` to `auth.password.change` (skipped while impersonating)
- `Middleware\BlockWhileImpersonating` - web group + Livewire persistent; 403 on `auth.profile.*`, `auth.settings.two-factor`, `auth.password.change` while impersonating

**Console Commands:**
- `synauth:install` - Interactive package installation
- `synauth:dev-user` - Create developer user with prompts
- `synauth:config` - Re-run the config wizard non-destructively (includes password expiry)
- `synauth:clean-tokens` - Clean up expired API tokens and 2FA sessions
- `synauth:permission-diff {role} [--all] [--dry-run]` - Diff a role against its based-on parent's *current* permissions and copy selected gaps (based_on only copies once, at creation — no live inheritance, on purpose)

**Facades:**
- `Facades\SynAuth` - Authentication facade (bound to AuthService)

**Helpers:**
- `auth_user()` - Get authenticated user
- `has_permission($permission)` - Check permission (simplified API: 'module.feature.action')
- `can_access($permission)` - Alias for has_permission
- `has_role($role)` - Check role by slug or ID
- `is_dev()` - Check if user is dev/superuser
- `is_admin()` - Check if user is admin
- `user_can($permission, $action = 'read')`, `backend_route($name, ...)`
- `log_activity()` - Fluent activity logging: `log_activity()->module('x')->feature('y')->action('z')->metaBefore($a)->metaAfter($b)->log()`

**Blade Directives:**
- `@canAccess('module.feature.action')` - Permission check (simplified API)
- `@hasRole('role')` - Role check
- `@isDev` - Dev role check
- `@isActive` - Check if user is active
- `@isBanned` - Check if user is banned
- `@isBlocked` - Check if user is temporarily blocked
- `@emailVerified` - Check if email is verified
- `@has2FA` - Check if 2FA is enabled
- `@hasAnyRole('a|b')`, `@hasDirectPermission('ability')`, `@isDenied('ability')` (audit-facing: direct allow / direct deny)
- `@impersonating` (close with `@endimpersonating`)
- PascalCase `@unless<Name>` aliases for all 11 check directives (closed by `@end<Name>`)
- Full reference: `docs/BLADE_DIRECTIVES.md`

### Database Schema

**Main Tables:**
1. `users` - User accounts with 2FA fields, blocking status, `is_api_user` flag, `deleted_at`, `password_change_required`, `password_changed_at`, `password_expiry_enabled`, `password_expiry_days`
2. `roles` - Hierarchical roles (level 0-10+, level 0 = dev/superuser)
3. `role_permissions` - Permission rules defined per role with CRUD flags + nullable `condition` JSON
4. `user_permissions` - Direct per-user allow/deny rows with CRUD flags, `expires_at`, `condition`
5. `role_user` - Pivot table (many-to-many users ↔ roles)
6. `login_attempts` - Login security tracking (IP, user agent, success/fail)
7. `user_activities` - Audit log; `metadata` is encrypted text, nullable `impersonator_id` FK (`nullOnDelete`)
8. `password_reset_tokens` - Password reset tokens
9. `blocked_ips` - Per-IP failed-login counter + `blocked_until` (IP block across accounts, `security.ip_block_*` config)

### Permission System

**Structure:** `module.feature.sub_feature[action]`

**Examples:**
- `blog.posts[create]` - Create posts in blog module
- `blog.posts.categories[read]` - Read post categories
- `ecommerce.products.variants[update]` - Update product variants

**ACL Definition in module.json:**

Each module defines its ACL structure in `module.json`:

```json
{
    "acl": {
        "feature-name": {
            "label": "__module::acl.feature_name",
            "create": 1,
            "read": 1,
            "update": 1,
            "delete": 1,
            "sub": {
                "sub-feature-name": {
                    "label": "__module::acl.sub_feature_name",
                    "create": 1,
                    "read": 1,
                    "update": 1,
                    "delete": 1
                }
            }
        }
    }
}
```

**Compiled ACL:**
- Synapse compiles all module ACLs into `synapps/config/compiled/acl.json`
- This is generated when you run `php artisan config:cache`
- The seeder loads permissions from this compiled file
- Falls back to individual `module.json` if compiled file doesn't exist

**Role-Based Permission System:**

Each role has its own set of permission rules stored in the `role_permissions` table. Permissions are **granular per action** (create, read, update, delete).

**Example:** Admin role with `auth.users` permission:
```
role_permissions table:
+----+---------+-------------+--------------+------------------+------------+----------+------------+------------+
| id | role_id | module_slug | feature_slug | sub_feature_slug | can_create | can_read | can_update | can_delete |
+----+---------+-------------+--------------+------------------+------------+----------+------------+------------+
| 1  | 2       | auth        | users        | null             | 1          | 1        | 1          | 1          |
| 2  | 2       | auth        | roles        | null             | 1          | 1        | 1          | 1          |
| 3  | 3       | auth        | profile      | null             | 0          | 1        | 1          | 0          |
| 4  | 4       | auth        | profile      | null             | 0          | 1        | 0          | 0          |
+----+---------+-------------+--------------+------------------+------------+----------+------------+------------+
```

**Benefits:**
- **Role-specific permissions** - Each role defines exactly what it can do
- **Granular control** - Enable/disable individual CRUD actions per feature
- **Simple UI** - Checkboxes in role form for each feature's actions
- **Flexible** - Same feature can have different permissions for different roles

**Role Form UI (Imagined):**
```
Auth Module:
  □ Users
    ☑ Create  ☑ Read  ☑ Update  ☑ Delete    (Admin role)
  □ Roles
    ☑ Create  ☑ Read  ☑ Update  ☑ Delete    (Admin role)
  □ Profile
    ☐ Create  ☑ Read  ☑ Update  ☐ Delete    (User role)
    ☐ Create  ☑ Read  ☐ Update  ☐ Delete    (Guest role - read-only)
```

**Creating Role Permissions:**
```php
use VmEngine\SynAuth\Models\{Role, RolePermission};

// Admin role: Full CRUD on users
RolePermission::create([
    'role_id' => $adminRole->id,
    'module_slug' => 'auth',
    'feature_slug' => 'users',
    'can_create' => true,
    'can_read' => true,
    'can_update' => true,
    'can_delete' => true,
]);

// User role: Read and update profile only
RolePermission::create([
    'role_id' => $userRole->id,
    'module_slug' => 'auth',
    'feature_slug' => 'profile',
    'can_create' => false,
    'can_read' => true,
    'can_update' => true,
    'can_delete' => false,
]);
```

**Permission Resolution** (`PermissionResolver`, used by `User::can($ability, $subject = null)`):
1. Dev role (level 0) bypasses all checks (returns true)
2. Direct deny (`user_permissions`, type deny) → false
3. Direct allow → true
4. Role grant (`role_permissions`) → true
5. Otherwise deny

Within each tier an exact match outranks a `'*'` wildcard row; expired `user_permissions` rows are ignored; a row with a `condition` only counts when a subject is passed and `ConditionEvaluator` passes it (fails closed). `'a&b|c'` = `(a AND b) OR c`. `based_on_id` does **not** inherit live — permissions are copied once at creation; use `synauth:permission-diff` to resync. The role/user permission UIs delete-and-reinsert rows on save and preserve each row's existing `condition` (there is no condition UI yet).

### Password Policies
- `password_change_required` (temporary password, set from the user form) and expiry (`auth.json` `password.expiry.enabled/days`, or per user) both feed `User::mustChangePassword()`.
- `RequirePasswordChange` sends such users to `ForcePasswordChange` (`auth.password.change`); only that page and logout stay reachable. API login returns 403 `password_change_required`, token refresh is refused.
- A model `saving` hook stamps `password_changed_at` on every password change. Activity actions: `password.temporary_changed`, `password.expired_changed`.

### Impersonation
Dev-only, targets non-dev users. `AuthService::logActivity()` fills `impersonator_id` automatically (no call-site changes); `impersonate.start/stop` are logged against the dev. Logout while impersonating ends the whole session. Banner: `<x-synauth::impersonation-banner />`.

### Role Hierarchy

Roles have numeric levels (0-10+):
- **Level 0:** Dev/superuser role (special protected role)
- **Higher levels:** More restricted access
- **Inheritance:** Roles can be based on other roles (`based_on_id`)
- **Dev Role:** Always has all permissions, mandatory 2FA requirement

### Authentication Flow

1. User submits credentials (email + password)
2. Validate input
3. Hash the password even when no account matched (throwaway hash), so timing reveals nothing
4. Unknown account, temporarily blocked account (`blocked_until`, even with the right password) and wrong password all answer "Invalid credentials." (the real reason goes to `login_attempts`)
5. Track login attempt (success/fail); a wrong password increments the account count, which restarts once the last failure is older than the block duration
6. Block user after max failed attempts (configurable, default: 5); banned is reported only after a correct password
7. Check if 2FA required (dev role OR user has 2FA enabled)
8. Send OTP via email if required (expires in 10 minutes by default)
9. Verify OTP code
10. Create session and log activity
11. Redirect to dashboard — since v2.3.17, `Login::login()`/`verify2FA()` prefer the originally-requested URL captured by the `Authenticate` middleware (`url.intended` in session), falling back to the dashboard/frontend route only if none was captured

### Configuration System

**File:** `synapps/config/auth.json`

Created by `synauth:install` (re-run interactively with `synauth:config`), merged over the package defaults in `config/synapps-auth.php` into `config('synapps.auth')`. Abridged default:

```json
{
    "override_default_auth": true,
    "login_credential": "email",
    "features": {
        "registration": true,
        "email_verification": false,
        "two_factor": true,
        "email_otp": true,
        "totp": true,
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
    "two_factor": {
        "email_otp": { "enabled": true },
        "totp": { "enabled": true, "issuer": "My App", "window": 1, "backup_codes_count": 8, "backup_code_length": 8 },
        "session_refresh": { "enabled": false, "challenge_layout": "app", "dev": { "enabled": true, "interval_hours": 24 }, "users": { "enabled": true, "interval_hours": 24 } },
        "api": { "enabled": true, "require_for_dev": true }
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
        "check_fields": ["name", "email", "username"],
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
    },
    "otp_protection": {
        "default_remember_minutes": 15,
        "token_ttl": 120,
        "email_fallback": true,
        "challenge_layout": "guest"
    }
}
```

Access via: `config('synapps.auth.{key}')`

**API 2FA Gating Configuration (`two_factor.api.*`):**
- `enabled` (default `true`) - master switch for 2FA on the **API** login channel (`ApiAuthService`), independent of the web login channel. When `false`, `POST /auth/login` issues tokens directly even if `user->two_factor_enabled` is set
- `require_for_dev` (default `true`) - when `api.enabled` is `true`, forces 2FA for dev-role users on API login regardless of their personal 2FA setting; falls back to `security.require_2fa_for_dev` if unset
- Configure interactively via `php artisan synauth:config` ("API Authentication" section) or `synauth:install`

**Email Verification Configuration:**
- Set `features.email_verification` to `true` to enable email verification
- Set `features.auto_login_after_registration` to control auto-login behavior
- When both are enabled, users are logged in but may have limited access until verified
- Verification link expires in 60 minutes (configurable in `config/auth.php`)
- Users can resend verification email from `/email/verify` page

### Routing System

The package uses a three-tier routing structure for different types of routes:

#### 1. Backend Routes (`routes/web.backend.php`)

Backend routes are for authenticated admin/backend functionality.

**Features:**
- **Auto-auth middleware**: All routes automatically have `auth` middleware applied
- **Backend prefix**: URLs prefixed with `config('synapps.auth.routes.backend_prefix')` (default: `/apps`, set by `synauth:install` / `synauth:config`)
- **Name prefix**: Route names prefixed with `{backend_name_prefix}.{module id}.` (default `backend.`)
- **Module prefix**: Still respects module's `url_prefix` from `module.json`

**Example:**
```php
// routes/web.backend.php
Route::get('/users', [UserController::class, 'index'])->name('users.index');
Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
```

**Result:**
- URL: `{backend_prefix}/{module-prefix}/users` — e.g. `/apps/blog/users` with the default prefix (`/apps/users` if the module prefix is empty)
- Route name: `backend.{module-id}.users.index`
- Middleware: `web`, `auth`, `2fa-refresh`, `backend-access`

#### 2. Override Routes (`routes/web.override.php`)

Override routes bypass the module's URL prefix. Useful for public routes that need to be at root level.

**Features:**
- **No URL prefix**: URLs are NOT prefixed with module's `url_prefix`
- **Direct URLs**: URLs start from root regardless of module configuration
- **Module name prefix still applies**: Route names are still prefixed with module name

**Example:**
```php
// routes/web.override.php (in auth module)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
```

**Result:**
- URLs: `/login`, `/register` (no URL prefix applied)
- Route names: `auth.login`, `auth.login.post`, `auth.register` (module prefix still applied)
- Use case: Public authentication pages, password reset, etc.

**Usage:**
```php
route('auth.login');  // → /login
route('auth.register');  // → /register
```

#### 3. Standard Routes (`routes/web.php`)

Standard module routes with module prefix applied (traditional Synapse behavior).

**Features:**
- **Module prefix applied**: URLs prefixed with module's `url_prefix` from `module.json`
- **Standard naming**: Route names prefixed with module ID

**Example:**
```php
// routes/web.php (in module with url_prefix="blog")
Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
```

**Result:**
- URL: `/blog/posts`
- Route name: `blog.posts.index`

#### Route Structure in synapps-auth Module

The auth module uses all three routing files:

**`routes/web.backend.php`** - Admin/backend routes, served under `{backend_prefix}/auth/` (shown with the default `/apps` prefix; names are `backend.auth.*`):
- User management (`/apps/auth/users`, `/apps/auth/users/{userId}/permissions`)
- Role management (`/apps/auth/roles`, `/apps/auth/roles/{role}/permissions`)
- API user management (`/apps/auth/api-users`)
- Activity log (`/apps/auth/activity-log`)
- Login attempts (`/apps/auth/login-attempts`)
- Blocked logins (`/apps/auth/blocked-logins`)
- Settings (`/apps/auth/settings`)

**`routes/web.override.php`** - Public authentication routes (no URL prefix):
- Login page (`/login` → `auth.login`)
- Register page (`/register` → `auth.register`)
- Password reset (`/password/reset` → `auth.password.reset`)
- Email verification notice (`/email/verify` → `auth.verification.notice`)
- Email verification handler (`/email/verify/{id}/{hash}` → `auth.verification.verify`)
- Two-factor authentication (`/2fa` → `auth.2fa.verify`)

**`routes/api.php`** - API routes (future):
- RESTful API endpoints for auth operations

#### Configuration

Backend URL prefix is configurable in `synapps/config/auth.json`:

```json
{
    "routes": {
        "override_prefix": "",
        "backend_prefix": "/apps",        // e.g. "/admin", "/dashboard", "/cp"
        "backend_name_prefix": "backend",
        "middleware": ["web"]
    }
}
```

## Key Features Implementation

### 1. Complete Authentication System
- Login with remember me
- Registration with validation
  - User registration form (Livewire component)
  - Automatic "user" role assignment
  - Optional auto-login after registration (configurable)
  - Email uniqueness validation
  - Strong password requirements:
    - Minimum 8 characters
    - At least 1 uppercase letter
    - At least 1 lowercase letter
    - At least 1 number
    - At least 1 symbol
- Email verification (configurable)
  - Custom email notification with branded template
  - Verification link with expiration (default: 60 minutes)
  - Resend verification email capability
  - Email verification notice page (Livewire component)
  - Signed URL verification for security
  - Activity logging for verification events
- Password reset via email tokens
- Logout and session management

### 2. Two-Factor Authentication (2FA)
- OTP-based (6-digit codes)
- Email delivery via notifications
- Configurable expiry (default: 10 minutes)
- Mandatory for dev role users
- Optional per-user enable/disable

### 3. Security Features
- Login attempt tracking
- Automatic account blocking (configurable duration)
- IP address and user agent logging
- Activity audit log with metadata
- Password hashing (bcrypt)
- 2FA secrets hashed (bcrypt, since v2.3.12) — `User::two_factor_secret` and `Api2faSession::otp_code` are never stored or compared in plaintext; verification uses `Hash::check`
- CSRF protection via Laravel
- Notification failures (SMTP/transport errors) are caught per-call (since v2.3.13) — OTP, password reset, email verification, and email-change notifications return a structured error response instead of a 500 when mail delivery fails

### 4. Access Control List (ACL)
- Module-feature-action structure
- CRUD permissions
- Wildcard support
- Permission caching for performance
- Module permission registration API

### 5. Role-Based Access Control (RBAC)
- Hierarchical roles with levels
- Role inheritance via `based_on_id`
- Many-to-many user-role relationships
- Special dev role with superuser access
- Role management UI (Livewire)

### 6. User Management (Comprehensive CRUD System)
- **Full CRUD operations** with UserService
  - Create users with role assignment and status management
  - Update users with optional password change
  - Delete users with authorization checks
  - All operations include activity logging
- **Advanced filtering and search**
  - Search by name or email
  - Filter by role, status, email verified, blocked, 2FA
  - Sort by multiple columns
  - Real-time URL parameter persistence
- **User status management** (3 levels):
  - `STATUS_INACTIVE (0)` - User cannot log in
  - `STATUS_ACTIVE (1)` - Normal user (default)
  - `STATUS_BANNED (2)` - Permanently blocked with reason
- **Ban/unban functionality**
  - Ban users with optional reason
  - Track who banned and when (status_changed_by, status_changed_at)
  - Unban users to restore access
  - Cannot ban dev/superuser accounts
- **Status toggle** for quick active/inactive switching
- **Role-based authorization**
  - Users can only manage users at same or lower role level
  - Dev users can manage anyone
  - Prevents privilege escalation
  - Cannot delete yourself
- **Implementation files:**
  - `src/Livewire/Backend/UserList.php` - List with filters
  - `src/Livewire/Backend/UserForm.php` - Create/edit form
  - `src/Services/UserService.php` - Business logic
  - `resources/views/livewire/backend/user-list.blade.php`
  - `resources/views/livewire/backend/user-form.blade.php`
  - `lang/en/users.php` - Translations

### 7. Administrative Tools
- **Blocked Logins Management** (ACL-gated: `auth.blocked_logins.read` opens the page, `auth.blocked_logins.update` is required for unblock/reset actions — enforced in `BlockedLoginsList::authorizeUpdate()`, buttons hidden via `@canAccess`)
  - List all users temporarily blocked from failed login attempts
  - View block details: reason, duration, expires at
  - Filter by search (name, email, IP address)
  - Unblock users manually
  - View user details (roles, email verification, 2FA status)
  - Activity logging for unblock actions
  - Route: `{backend_prefix}/auth/blocked-logins` (`backend.auth.blocked_logins.index`)
  - Implementation:
    - `src/Livewire/Backend/BlockedLoginsList.php`
    - `resources/views/livewire/backend/blocked-logins-list.blade.php`
    - `lang/en/blocked_logins.php`
- **Activity Log Viewer** with comprehensive filtering
  - Filter by user, action type, module, date range
  - Search across descriptions
  - Pagination and sorting
  - User-friendly activity descriptions
  - Route: `{backend_prefix}/auth/activity-log` (`backend.auth.activity_log.index`)
  - Implementation:
    - `src/Livewire/Backend/ActivityLogViewer.php`
    - `resources/views/livewire/backend/activity-log-viewer.blade.php`
- **Auth Settings** (reCAPTCHA configuration)
  - Enable/disable reCAPTCHA, choose `v2` / `v3`, site key, secret key, v3 score threshold, and which pages are protected (`login`, `register`)
  - Stored in DbConfig (`auth.recaptcha.*`, secret key encrypted; never loaded back into the form) via `RecaptchaService`
  - All other auth options live in `synapps/config/auth.json` and are changed with `synauth:config`, not this page
  - Route: `{backend_prefix}/auth/settings` (`backend.auth.settings.index`), gated by `can-access:auth.settings.update`
  - Implementation:
    - `src/Livewire/Backend/Settings.php`
    - `src/Services/RecaptchaService.php`
- **Role Management** with permissions editor
  - Create, edit, delete roles
  - Manage role hierarchy (level-based)
  - Assign permissions per role with CRUD flags
  - Role-based filtering (users only see roles at same/lower level)

### 8. API User Management
- **API Users** for server-to-server (host-to-host) authentication
  - `is_api_user` boolean flag on `users` table (reuses existing role/permission system)
  - Permanent bearer tokens (`expires_at = null`, `type = 'permanent'`)
  - No login flow required - tokens used directly via `Authorization: Bearer {token}`
  - API users created with random password, auto-verified email, 2FA disabled
  - Separate admin interface from regular users
  - **Routes:** `{backend_prefix}/auth/api-users`, `.../api-users/create`, `.../api-users/{userId}/edit` (`backend.auth.api_users.*`)
  - **ACL:** `auth.api_users` with full CRUD
  - **Implementation files:**
    - `src/Livewire/Backend/ApiUserList.php` - List with filters
    - `src/Livewire/Backend/ApiUserForm.php` - Create/edit form with token management
    - `resources/views/livewire/backend/api-user-list.blade.php`
    - `resources/views/livewire/backend/api-user-form.blade.php`
    - `lang/en/api_users.php` - Translations
  - **UserService methods:** `createApiUser()`, `updateApiUser()`, `deleteApiUser()`, `generatePermanentToken()`, `revokeToken()`, `getApiUserTokens()`
  - **User model:** `scopeApiUsers()`, `scopeRegularUsers()`, `isApiUser()`
  - **ApiToken model:** `TYPE_PERMANENT` constant, `scopePermanent()`
  - Token management UI: generate new tokens, revoke existing, one-time plaintext display with copy
- **Client Tokens** — gate `POST /api/auth/login` to authorised server-side callers only
  - `ApiToken::TYPE_CLIENT` constant + `scopeClient()` — a distinct token type from the per-user permanent tokens above
  - `ValidateClientToken` middleware (alias `api.client.token`), prepended to the login route — rejects requests missing/carrying an invalid `X-App-Token` header, and rejects requests from IPs outside the owning API User's permanent-token IP whitelist
  - **UserService methods:** `generateClientToken()`, `getApiUserClientTokens()`
  - Admin UI: full-width "Client Tokens" card on the API User edit form (permanent-token card moved below the main 2-column grid)
  - Tests must send `X-App-Token` via the `makeClientToken()` test helper for any request hitting `/api/auth/login`
  - See [API Authentication docs](docs/API_AUTHENTICATION.md) for the header/flow reference

### 9. Profile Management System
- **Edit Profile Page** with comprehensive user profile editing
  - Update name
  - Email change with verification flow
    - Sends verification email to NEW email address (not current)
    - Uses `Notification::route('mail', $newEmail)` for custom recipient
    - Token-based verification with 24-hour expiry
    - Pending email notice until verified
    - Cancel pending email change option
    - Logs out user after successful email change
  - Avatar upload with drag-and-drop
    - Accepts images up to 1500x1500px (JPG, PNG, WebP)
    - Automatically crops from center to square
    - Resizes to 512x512px
    - Preserves transparency for PNG/WebP
    - Full page refresh after upload to update navigation
    - Delete old avatar when uploading new one
  - Route: `/profile`
  - Implementation:
    - `src/Livewire/Profile/EditProfile.php`
    - `resources/views/livewire/profile/edit-profile.blade.php`
- **Security Page** for password and 2FA management
  - Password change WITHOUT old password, WITH OTP verification
    - Sends OTP to user's email
    - OTP expires in 10 minutes (configurable)
    - Strong password requirements enforced
  - Two-Factor Authentication (2FA) enable/disable
    - Enable with OTP verification
    - Disable with OTP verification
    - Dev users cannot disable 2FA (mandatory)
    - Status badges (Required, Enabled, Disabled)
  - All modals use browser events (not wire:model)
    - `@open-modal-{name}` and `@close-modal-{name}` dispatched events
    - Synapse modal component pattern
  - Route: `/profile/security`
  - Implementation:
    - `src/Livewire/Profile/Security.php`
    - `resources/views/livewire/profile/security.blade.php`
- **Activity Log Page** for current user's activity
  - Filter by action type, date range
  - Search across descriptions
  - Pagination and sorting
  - Shows only current user's activities
  - Route: `/profile/activity`
  - Implementation:
    - `src/Livewire/Profile/ActivityLog.php`
    - `resources/views/livewire/profile/activity-log.blade.php`
- **Profile Navigation Component**
  - Tab navigation between Edit Profile, Security, Activity Log
  - Active state highlighting
  - Mobile-responsive
  - Implementation:
    - `resources/views/components/profile-nav.blade.php`
- **Drag-and-Drop Component (Synapse Package)**
  - Standalone Laravel Blade component (NOT Livewire)
  - Registered as `<x-synapse-drag-n-drop />`
  - Supports Livewire wire:model integration
  - Image preview with client-side validation
  - Drag-and-drop and click-to-upload
  - Server-side dimension validation
  - File cleanup after upload
  - Listens to Livewire upload events:
    - `livewire-upload-start` - Start upload
    - `livewire-upload-finish` - Upload complete with preview
    - `livewire-upload-error` - Upload failed
  - DO NOT use custom @change handler with wire:model (breaks Livewire upload)
  - Implementation:
    - `vendor/vm-engine/synapse/resources/views/components/drag-n-drop.blade.php`
- **UserService Profile Methods**
  - `updateProfile($user, $data)` - Update name and avatar
  - `processAvatar($avatarFile)` - Resize and crop avatar to 512x512
  - `deleteAvatar($user)` - Remove avatar file
  - `requestEmailChange($user, $newEmail)` - Send verification to new email
  - `verifyEmailChange($userId, $token)` - Verify and update email
  - `cancelEmailChange($user)` - Cancel pending email change
  - `updatePassword($user, $newPassword, $otp)` - Change password with OTP
  - `enableTwoFactor($user, $otp)` - Enable 2FA with OTP
  - `disableTwoFactor($user, $otp)` - Disable 2FA with OTP
- **Translation Files**
  - `lang/en/profile.php` - All profile-related translations

## Development Patterns

### Creating New Features

When implementing new features for this package:

1. **Service Layer First** - Create service class in `src/Services/`
2. **Model & Migration** - Create Eloquent model and migration
3. **Routes** - Add to appropriate route file:
   - `routes/web.php` - Standard module routes (URL and name prefixed with module)
   - `routes/web.backend.php` - Backend/admin routes (auto-auth, backend_prefix for URL, 'backend.' for name)
   - `routes/web.override.php` - Override routes (no URL prefix, but name still prefixed with module)
   - `routes/api.php` - API routes
4. **Livewire Components** - Create in `src/Livewire/` for UI
5. **Views** - Add to `resources/views/livewire/`
6. **Tests** - Create feature and browser tests
7. **Factories** - Create factories for testing
8. **Documentation** - Update relevant docs

### Creating Role Permissions

**Example: Blog module with different permission levels**

```php
use VmEngine\SynAuth\Models\{Role, RolePermission};

// Create roles
$admin = Role::create(['name' => 'Admin', 'slug' => 'admin', 'level' => 5]);
$editor = Role::create(['name' => 'Editor', 'slug' => 'editor', 'level' => 8]);
$viewer = Role::create(['name' => 'Viewer', 'slug' => 'viewer', 'level' => 10]);

// Admin: Full CRUD access to blog posts
RolePermission::create([
    'role_id' => $admin->id,
    'module_slug' => 'blog',
    'feature_slug' => 'posts',
    'can_create' => true,
    'can_read' => true,
    'can_update' => true,
    'can_delete' => true,
]);

// Editor: Can create, read, and update posts (but not delete)
RolePermission::create([
    'role_id' => $editor->id,
    'module_slug' => 'blog',
    'feature_slug' => 'posts',
    'can_create' => true,
    'can_read' => true,
    'can_update' => true,
    'can_delete' => false,  // No delete permission
]);

// Viewer: Read-only access
RolePermission::create([
    'role_id' => $viewer->id,
    'module_slug' => 'blog',
    'feature_slug' => 'posts',
    'can_create' => false,
    'can_read' => true,
    'can_update' => false,
    'can_delete' => false,
]);
```

**Result:**
- **Admin** can: create, read, update, delete posts ✅✅✅✅
- **Editor** can: create, read, update posts (but not delete) ✅✅✅❌
- **Viewer** can: only read posts ✅❌❌❌

**Checking Permissions:**
```php
// User with editor role
$user->can('blog.posts.create'); // ✅ true
$user->can('blog.posts.read');   // ✅ true
$user->can('blog.posts.update'); // ✅ true
$user->can('blog.posts.delete'); // ❌ false
```

### View Fallback System

Views use a fallback pattern:
1. **Application-level:** `resources/views/vendor/synapps-auth/`
2. **Package-level:** `vendor/vm-engine/synapps-auth/resources/views/`

Use in Livewire: `view('synapps-auth::livewire.login')`

### Testing Approach

- **Feature Tests:** Test authentication flows, permission checks, role management
- **Browser Tests:** Test UI interactions using Pest Browser Testing (Playwright)
- **Unit Tests:** Test services, models, helpers in isolation
- **Use RefreshDatabase trait** for database tests
- **Use factories** for test data generation
- **Target 80%+ coverage**, 100% for critical security paths

### Middleware Usage

```php
// Protect routes with auth
Route::middleware(['auth'])->group(function () {
    // Protected routes
});

// Check specific permission (simplified API)
Route::middleware(['can-access:blog.posts.create'])
    ->post('/posts', [PostController::class, 'store']);

// Multiple permissions (OR logic with pipe separator)
Route::middleware(['can-access:blog.posts.update|blog.posts.delete'])
    ->get('/posts/{id}/edit', [PostController::class, 'edit']);

// Check role
// Example host-app route: '/admin/...' is your own URL, unrelated to the auth backend prefix (routes.backend_prefix)
Route::middleware(['has-role:admin'])
    ->get('/admin/settings', [SettingsController::class, 'index']);

// Multiple roles (OR logic)
Route::middleware(['has-role:admin|editor'])
    ->get('/posts/manage', [PostController::class, 'manage']);

// Combine auth with permission check
Route::middleware(['auth', 'can-access:blog.posts.create'])
    ->get('/posts/create', [PostController::class, 'create']);
```

## Important Implementation Notes

### Security Considerations

1. **Always validate user input** in form requests
2. **Check permissions in controllers** even with middleware
3. **Log sensitive actions** using AuthService->logActivity()
4. **Hash passwords** with bcrypt before storing
5. **Rate limit** login attempts (handled automatically)
6. **Verify OTP** within expiry window
7. **Block users** after max failed attempts
8. **Use CSRF protection** on all forms

### Dev Role Special Handling

The dev role (level 0) is special:
- Always has all permissions (bypasses ACL checks)
- Cannot be deleted or demoted
- Mandatory 2FA requirement
- Access to admin-only routes

### Permission Caching

Permissions should be cached for performance:
- Cache user permissions on login
- Clear cache when roles/permissions change
- Use cache tags: `user:{id}:permissions`

### Event Handling

Dispatch events for important actions:
- `UserLoggedIn` - After successful login
- `UserLoggedOut` - After logout
- `UserBlocked` - When user is blocked
- `PermissionDenied` - When permission check fails

### Notification System

Send notifications for:
- OTP codes (email)
- Password reset links (email)
- Account blocking alerts (email)
- Security events (optional)

## Common Issues & Solutions

### Routes Not Working
```bash
php artisan route:clear
php artisan synapps:discover
```

### Permissions Always Return False
```bash
php artisan cache:clear
# Check user has roles assigned
# Verify permissions are registered
```

### Views Not Rendering
```bash
php artisan view:clear
php artisan vendor:publish --tag=synapps-auth-views --force
```

### Migrations Failing
```bash
# Check database connection
# Verify migrations order (dependencies)
# Run: php artisan migrate:fresh (dev only)
```

## Documentation Reference

- **README.md** - Feature overview and quick start
- **docs/ARCHITECTURE.md** - System design, database schema, flows
- **docs/INSTALLATION.md** - Detailed installation guide
- **docs/USAGE.md** - Complete usage examples
- **docs/API.md** - Full API reference for all components
- **docs/API_AUTHENTICATION.md** - Token-based API auth (login/2FA/refresh/client tokens), HMAC request signing
- **docs/BLADE_DIRECTIVES.md** - `@canAccess`, `@hasRole`, `@isDev`, etc. reference
- **docs/EXTENSIONS.md** - Extending/overriding package behavior (e.g. LDAP)
- **docs/QUICK_REFERENCE.md** - Quick lookup for common tasks
- **CONTRIBUTING.md** - Contributing guidelines

## Package Structure

```
packages/synapps-auth/
├── src/                    # Source code (to be implemented)
│   ├── Console/           # Artisan commands
│   ├── Facades/           # Facades
│   ├── Http/
│   │   ├── Controllers/   # Controllers
│   │   └── Middleware/    # Middleware
│   ├── Livewire/          # Livewire components
│   ├── Models/            # Eloquent models
│   ├── Services/          # Business logic services
│   └── SynAuthServiceProvider.php
├── resources/
│   └── views/             # Blade templates
├── routes/
│   ├── web.backend.php    # Backend routes (auto-auth, backend_prefix URL, 'backend.' name)
│   ├── web.override.php   # Override routes (no URL prefix, module name prefix)
│   └── api.php            # API routes (future)
├── database/
│   ├── migrations/        # Database migrations
│   ├── factories/         # Model factories
│   └── seeders/           # Database seeders
├── tests/
│   ├── Feature/           # Feature tests
│   ├── Browser/           # Browser tests (Playwright)
│   └── Unit/              # Unit tests
├── config/
│   └── synapps-auth.php   # Package config
└── docs/                  # Documentation files
```

## Design Patterns Used

1. **Service Layer Pattern** - Business logic in services, controllers stay thin
2. **Repository Pattern** - Data access through Eloquent models
3. **Facade Pattern** - Clean API via facades
4. **Strategy Pattern** - Different auth strategies (password, 2FA, OTP)
5. **Observer Pattern** - Event-driven architecture
6. **Factory Pattern** - Model factories for testing

## Extension Points

- Custom guards can be registered
- Permission resolver classes can be extended
- Event listeners for all auth events
- Service classes can be extended via inheritance
- View customization via fallback system
- Middleware can be extended or replaced
