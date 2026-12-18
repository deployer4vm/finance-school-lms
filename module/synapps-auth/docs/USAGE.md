# Usage Guide

Comprehensive guide for using the Synapse Authentication Module in your Laravel application.

## Table of Contents

-   [Basic Authentication](#basic-authentication)
-   [Route Protection](#route-protection)
-   [Permission System](#permission-system)
-   [Role Management](#role-management)
-   [User Management](#user-management)
-   [API User Management](#api-user-management)
-   [HMAC Request Signing](#hmac-request-signing)
-   [Two-Factor Authentication](#two-factor-authentication)
-   [OTP Protection (Route + Action)](#otp-protection-route--action)
-   [Activity Logging](#activity-logging)
-   [Advanced Usage](#advanced-usage)

## Basic Authentication

### Login

The module provides a complete login system with Livewire components.

**Route:**

```
GET  /login  - Display login form
POST /login  - Process login
```

**Programmatic Login:**

```php
use VmEngine\SynAuth\Services\AuthService;

$authService = app(AuthService::class);

$result = $authService->login([
    'email' => 'user@example.com',
    'password' => 'password',
    'remember' => true,
]);

if ($result['success']) {
    // Login successful
    $user = $result['user'];
} else {
    // Login failed
    $error = $result['message'];
}
```

**In Controller:**

```php
use VmEngine\SynAuth\Facades\Auth;

public function login(Request $request)
{
    $credentials = $request->only(['email', 'password']);

    if (Auth::attempt($credentials)) {
        return redirect()->intended('/dashboard');
    }

    return back()->withErrors(['email' => 'Invalid credentials']);
}
```

### Registration

**Route:**

```
GET  /register  - Display registration form
POST /register  - Process registration
```

**Programmatic Registration:**

```php
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\Role;

$user = User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => bcrypt('password'),
]);

// Assign default role
$userRole = Role::where('slug', 'user')->first();
$user->roles()->attach($userRole);

// Send verification email (if enabled)
if (config('synapps.auth.features.email_verification')) {
    $user->sendEmailVerificationNotification();
}
```

### Logout

**Route:**

```
POST /logout  - Logout user
```

**Programmatic Logout:**

```php
use VmEngine\SynAuth\Facades\Auth;

Auth::logout();
```

### Password Reset

**Routes:**

```
GET  /forgot-password        - Display forgot password form
POST /forgot-password        - Send reset link
GET  /reset-password/{token} - Display reset form
POST /reset-password         - Process password reset
```

**Programmatic Password Reset:**

```php
use VmEngine\SynAuth\Services\AuthService;

$authService = app(AuthService::class);

// Send reset link
$authService->sendPasswordResetLink('user@example.com');

// Reset password
$authService->resetPassword([
    'token' => $token,
    'email' => 'user@example.com',
    'password' => 'new_password',
    'password_confirmation' => 'new_password',
]);
```

## Routing Structure

The auth module uses a three-tier routing structure to organize public, backend, and standard routes.

### Route Files

#### 1. Backend Routes (`routes/web.backend.php`)

Backend routes are for authenticated admin/backend functionality.

**Characteristics:**

-   **Auto-auth middleware**: All routes automatically have `auth` middleware applied
-   **Backend prefix**: URLs prefixed with `config('synapps.auth.routes.backend_prefix')` (default: `/apps`, set by `synauth:install` / `synauth:config`)
-   **Name prefix**: Route names prefixed with `{backend_name_prefix}.{module id}.` (default `backend.`)

**Example routes:**

```php
// routes/web.backend.php
Route::get('/users', [UserController::class, 'index'])->name('users.index');
// → URL: /apps/{module-prefix}/users (default backend prefix)
// → Name: backend.{module-id}.users.index
// → Middleware: web, auth, 2fa-refresh, backend-access

Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
// → URL: /apps/{module-prefix}/roles
// → Name: backend.{module-id}.roles.index
```

**Admin routes in auth module:**

Served under `{backend_prefix}/auth/` (default `/apps/auth/`):

-   `/apps/auth/users` - User management (incl. `/users/{userId}/permissions`)
-   `/apps/auth/roles` - Role management (incl. `/roles/{role}/permissions`)
-   `/apps/auth/api-users` - API user management
-   `/apps/auth/activity-log` - Activity log
-   `/apps/auth/login-attempts` - Login attempts
-   `/apps/auth/blocked-logins` - Blocked logins / blocked IPs
-   `/apps/auth/settings` - Auth settings

#### 2. Override Routes (`routes/web.override.php`)

Override routes bypass the module's URL prefix. Used for public routes that need to be at root level.

**Characteristics:**

-   **No URL prefix**: URLs are NOT prefixed with module's `url_prefix`
-   **Direct URLs**: URLs start from root regardless of module configuration
-   **Module name prefix still applies**: Route names are still prefixed with module name

**Example routes:**

```php
// routes/web.override.php (in auth module)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
// → URL: /login (no URL prefix)
// → Name: auth.login (module prefix applied)

Route::post('/login', [AuthController::class, 'login'])->name('login.post');
// → URL: /login
// → Name: auth.login.post

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
// → URL: /register
// → Name: auth.register
```

**Public auth routes:**

-   `/login` → `auth.login` - Login page
-   `/register` → `auth.register` - Registration page
-   `/forgot-password` → `auth.password.request` - Password reset request
-   `/reset-password/{token}` → `auth.password.reset` - Password reset form
-   `/email/verify` → `auth.verification.verify` - Email verification
-   `/email/resend` → `auth.verification.resend` - Resend verification email
-   `/2fa` → `auth.2fa.verify` - Two-factor authentication

#### 3. Standard Routes (`routes/web.php`)

Standard module routes with module prefix applied (traditional Synapse behavior).

**Characteristics:**

-   **Module prefix applied**: URLs prefixed with module's `url_prefix` from `module.json`
-   **Standard naming**: Route names prefixed with module ID

**Example:**

```php
// routes/web.php (in module with url_prefix="blog")
Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
// → URL: /blog/posts
// → Name: blog.posts.index
```

### Configuration

Configure backend URL prefix in `synapps/config/auth.json`:

```json
{
    "routes": {
        "override_prefix": "",
        "backend_prefix": "/apps", // e.g. "/admin", "/dashboard", "/cp"
        "backend_name_prefix": "backend",
        "middleware": ["web"]
    }
}
```

### Generating Route URLs

**Backend routes:**

```php
// Using route helper
route('backend.auth.users.index');  // → /apps/auth/users (default backend prefix)
route('backend.auth.roles.edit', $role);  // → /apps/auth/roles/{role}/edit

// In Blade
<a href="{{ route('backend.auth.users.index') }}">Users</a>
```

**Override routes:**

```php
// Public routes (note: module prefix still in route name)
route('auth.login');  // → /login
route('auth.register');  // → /register
route('auth.password.reset', $token);  // → /reset-password/{token}
```

**Standard module routes:**

```php
// Standard routes (if applicable)
route('auth.profile');  // → /auth/profile (example)
```

### Navigation Examples

**Backend admin menu:**

```blade
<nav>
    <a href="{{ route('backend.users.index') }}"
       class="{{ is_route('backend.users.*') }}">
        Users
    </a>
    <a href="{{ route('backend.roles.index') }}"
       class="{{ is_route('backend.roles.*') }}">
        Roles
    </a>
    <a href="{{ route('backend.activity.index') }}"
       class="{{ is_route('backend.activity.*') }}">
        Activity Log
    </a>
</nav>
```

**Public authentication links:**

```blade
<div>
    @guest
        <a href="{{ route('auth.login') }}">Login</a>
        <a href="{{ route('auth.register') }}">Register</a>
    @endguest

    @auth
        <a href="{{ route('backend.users.index') }}">Dashboard</a>
        <form action="{{ route('auth.logout') }}" method="POST">
            @csrf
            <button>Logout</button>
        </form>
    @endauth
</div>
```

## Route Protection

### Basic Authentication Middleware

Protect routes requiring authentication:

```php
// Single route
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth');

// Route group
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/settings', [SettingsController::class, 'index']);
});

// In controller constructor
class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
}
```

### Permission-Based Protection

Protect routes with specific permissions:

```php
// Single permission
Route::middleware(['auth', 'can-access:blog.posts.create'])
    ->get('/posts/create', [PostController::class, 'create']);

// Multiple permissions (any match - OR logic)
Route::middleware([
    'auth',
    'can-access:blog.posts.update|blog.posts.delete'
])->get('/posts/{id}/edit', [PostController::class, 'edit']);

// Role-based access
Route::middleware(['auth', 'has-role:admin'])
    ->prefix('admin')
    ->group(function () {
        // All admin routes
    });
```

### Role-Based Protection

Using custom middleware for role checking:

```php
// Create custom middleware
namespace App\Http\Middleware;

class CheckRole
{
    public function handle($request, Closure $next, $role)
    {
        if (!has_role($role)) {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}

// Register middleware in bootstrap/app.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias(['role' => CheckRole::class]);
})

// Use in routes
// Example host-app route: '/admin/...' is your own URL, unrelated to the auth backend prefix (routes.backend_prefix)
Route::middleware(['auth', 'role:admin'])
    ->get('/admin', [AdminController::class, 'index']);
```

## Permission System

### Checking Permissions

**In Controllers:**

```php
public function store(Request $request)
{
    abort_unless($request->user()->can('blog.posts.create'), 403);

    // Create post
}
```

**Using Helper Functions:**

```php
if (has_permission('blog.posts.update')) {
    // User can update posts
}

if (has_permission('blog.posts.update&blog.posts.delete')) {
    // `&` = both, `|` = either; `&` binds tighter than `|`
}

// ABAC: rows with a condition only count when a subject is passed
if (auth()->user()->can('blog.posts.update', $post)) {
    // ...
}
```

**In Blade Views:**

```blade
@canAccess('blog.posts.create')
    <a href="/posts/create" class="btn btn-primary">
        Create New Post
    </a>
@endCanAccess

@canAccess('blog.posts.update')
    <a href="/posts/{{ $post->id }}/edit" class="btn btn-secondary">
        Edit Post
    </a>
@endCanAccess

@canAccess('blog.posts.delete')
    <button wire:click="delete({{ $post->id }})" class="btn btn-danger">
        Delete Post
    </button>
@endCanAccess
```

### Registering Module Permissions

In your module's service provider:

```php
namespace SynApps\Modules\Blog;

use Illuminate\Support\ServiceProvider;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Services\RoleService;

class BlogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Register permissions for admin role
        $adminRole = Role::where('slug', 'admin')->first();

        if ($adminRole) {
            app(RoleService::class)->registerModulePermissions($adminRole, 'blog', [
                'posts' => [
                    'label' => '__blog::acl.posts',
                    'create' => 1,
                    'read' => 1,
                    'update' => 1,
                    'delete' => 1,
                ],
                'categories' => [
                    'label' => '__blog::acl.categories',
                    'create' => 1,
                    'read' => 1,
                    'update' => 1,
                    'delete' => 1,
                ],
            ]);
        }
    }
}
```

**With Sub-Features:**

```php
$adminRole = Role::where('slug', 'admin')->first();

app(RoleService::class)->registerModulePermissions($adminRole, 'ecommerce', [
    'products' => [
        'label' => '__ecommerce::acl.products',
        'create' => 1,
        'read' => 1,
        'update' => 1,
        'delete' => 1,
        'sub' => [
            'variants' => [
                'label' => '__ecommerce::acl.variants',
                'create' => 1,
                'read' => 1,
                'update' => 1,
                'delete' => 1,
            ],
        ],
    ],
]);
```

### Wildcards, Direct Permissions and Conditions

- `module.any` (e.g. `has_permission('blog.any')`) checks whether the user has any feature of the module.
- Permission **rows** may use `'*'` for `module_slug`/`feature_slug`/`sub_feature_slug` (on `role_permissions` and `user_permissions`). An exact match outranks a wildcard at the same tier.
- Per-user **allow/deny** rows (`user_permissions`, optional `expires_at`) are resolved before roles: dev bypass → direct deny → direct allow → role grant → default deny.
- Rows may carry an ABAC `condition` evaluated against the subject passed to `can()`.

Details and examples: README → *Direct User Permissions*. To sync a derived role with its parent's current permissions, run `php artisan synauth:permission-diff {role}`.

## Role Management

### Creating Roles

**Programmatically:**

```php
use VmEngine\SynAuth\Models\Role;

$role = Role::create([
    'name' => 'Blog Editor',
    'slug' => 'blog-editor',
    'level' => 10,
    'description' => 'Can create and edit blog posts',
]);
```

**With Role Inheritance:**

```php
// Create a higher-level role
$admin = Role::create([
    'name' => 'Administrator',
    'slug' => 'admin',
    'level' => 5,
    'description' => 'Administrator with full access',
]);

// Create a role based on admin but with restrictions
$moderator = Role::create([
    'name' => 'Moderator',
    'slug' => 'moderator',
    'level' => 8,
    'based_on_role_id' => $admin->id,
    'description' => 'Moderator with limited admin access',
]);
```

### Assigning Permissions to Roles

```php
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Services\RoleService;

// Option 1: Using RoleService (recommended)
$roleService = app(RoleService::class);
$roleService->registerModulePermissions($role, 'blog', [
    'posts' => [
        'label' => '__blog::acl.posts',
        'create' => 1,
        'read' => 1,
        'update' => 1,
        'delete' => 0,  // Cannot delete
    ],
]);

// Option 2: Manually create role permissions
RolePermission::create([
    'role_id' => $role->id,
    'module_slug' => 'blog',
    'feature_slug' => 'posts',
    'can_create' => true,
    'can_read' => true,
    'can_update' => true,
    'can_delete' => false,
]);
```

### Assigning Roles to Users

```php
use VmEngine\SynAuth\Models\User;

$user = User::find(1);

// Assign single role
$user->roles()->attach($roleId);

// Assign multiple roles
$user->roles()->attach([1, 2, 3]);

// Sync roles (removes others)
$user->roles()->sync([1, 2]);

// Detach role
$user->roles()->detach($roleId);
```

### Checking User Roles

```php
// Using helper
if (has_role('admin')) {
    // User is admin
}

// Using model method
if ($user->hasRole('blog-editor')) {
    // User has blog-editor role
}

// Check multiple roles (any match)
if ($user->hasAnyRole(['admin', 'moderator'])) {
    // User is admin OR moderator
}

// Check multiple roles (all must match)
if ($user->hasAllRoles(['user', 'verified'])) {
    // User has both roles
}
```

**In Blade:**

```blade
@hasRole('admin')
    <a href="{{ route('backend.auth.users.index') }}" class="nav-link">Admin Panel</a>
@endHasRole

@isDev
    <a href="/dev/tools" class="nav-link">Developer Tools</a>
@endIsDev
```

### The "dev" Role

The special "dev" role has unique characteristics:

1. **Bypasses all permission checks** - Always returns `true` for any permission
2. **Level 0** - Highest level in the hierarchy
3. **Requires OTP for login** - Extra security layer
4. **Cannot be deleted** - Protected system role
5. **Cannot be assigned through UI** - Only via console/seeder

```php
// Check if user is dev
if (is_dev()) {
    // User has superuser access
}

// Dev users automatically pass all permission checks
has_permission('any', 'module', 'any'); // true for dev users
```

## User Management

The synapps-auth module provides a comprehensive user management system with advanced filtering, status management, and role-based authorization.

**Backend Routes:**

Under `{backend_prefix}/auth/` (default `/apps/auth/`):

-   `/apps/auth/users` - List all users (with filters)
-   `/apps/auth/users/create` - Create new user
-   `/apps/auth/users/{userId}/edit` - Edit existing user
-   `/apps/auth/users/{userId}/permissions` - Direct user permissions

**Route Names:**

-   `backend.users.index`
-   `backend.users.create`
-   `backend.users.edit`

### User List Features

The user list page provides:

-   **Search**: Search by name or email
-   **Advanced Filters**:
    -   Filter by role
    -   Filter by status (Active, Inactive, Banned)
    -   Filter by email verification status
    -   Filter by blocked status (temporary blocks from failed logins)
    -   Filter by 2FA enabled/disabled
-   **Sorting**: Sort by name, email, or created date
-   **Pagination**: Adjustable items per page
-   **Quick Actions**: Toggle status, ban, unban, delete

### User Status Management

Users have three status levels:

**Status Constants:**

```php
User::STATUS_INACTIVE = 0;  // Cannot log in
User::STATUS_ACTIVE = 1;    // Can log in (default)
User::STATUS_BANNED = 2;    // Permanently blocked
```

**Checking Status:**

```php
$user = User::find(1);

if ($user->isActive()) {
    // User can log in
}

if ($user->isInactive()) {
    // User is temporarily deactivated
}

if ($user->isBanned()) {
    // User is permanently banned
}
```

**Changing Status:**

```php
use VmEngine\SynAuth\Services\UserService;

$userService = app(UserService::class);
$actor = Auth::user(); // Who is making the change

// Activate user
$user->activate($actor->id);

// Deactivate user
$user->deactivate($actor->id, 'Reason for deactivation');

// Ban user
$user->ban($actor->id, 'Reason for ban');

// Or use UserService for authorization checks
$userService->ban($user, $actor, 'Violated terms of service');
$userService->toggleStatus($user, $actor);
```

### Creating Users

**Via UI:**

-   Navigate to `/apps/auth/users/create` (`backend.auth.users.create`)
-   Fill in required fields:
    -   Name (required)
    -   Email (required, unique)
    -   Password (required, min 8 chars with mixed case, numbers, symbols)
    -   Confirm Password
    -   Roles (required, at least one)
    -   Status (Active, Inactive, Banned)
    -   Email Verified checkbox
    -   Enable 2FA checkbox

**Via UserService:**

```php
use VmEngine\SynAuth\Services\UserService;

$userService = app(UserService::class);

$user = $userService->create([
    'name' => 'Jane Doe',
    'email' => 'jane@example.com',
    'password' => 'SecurePass123!',
    'roles' => [1, 2], // Role IDs
    'status' => User::STATUS_ACTIVE,
    'email_verified' => true,
    'two_factor_enabled' => false,
]);
```

**Programmatically (Direct):**

```php
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\Role;

$user = User::create([
    'name' => 'Jane Doe',
    'email' => 'jane@example.com',
    'password' => 'SecurePass123!', // Automatically hashed
    'status' => User::STATUS_ACTIVE,
    'email_verified_at' => now(),
]);

// Assign roles
$user->roles()->attach([1, 2]);
```

### Updating Users

**Via UI:**

-   Navigate to `/apps/auth/users/{userId}/edit` (`backend.auth.users.edit`)
-   Update any fields
-   Password is optional (leave blank to keep current)

**Via UserService:**

```php
$userService->update($user, [
    'name' => 'Jane Smith',
    'email' => 'jane.smith@example.com',
    'password' => 'NewSecurePass123!', // Optional
    'roles' => [1, 3],
    'status' => User::STATUS_ACTIVE,
    'email_verified' => true,
]);
```

**Programmatically:**

```php
$user = User::find(1);

$user->update([
    'name' => 'Jane Smith',
    'email' => 'jane.smith@example.com',
]);

// Update password (automatically hashed)
$user->update([
    'password' => 'new_password',
]);

// Sync roles
$user->roles()->sync([1, 2, 3]);
```

### Deleting Users

Deleting is a **soft delete**: the user moves to trash and their username/email are anonymized (`{username}_deleted_{token}` / `deleted_{token}_{email}`) so they can be reused right away.

**Via UI:**

-   Click delete in the user list and confirm — the user goes to trash
-   **Show Trashed** lists deleted users with **Restore** and (dev only) **Permanently Delete**
-   Permanent delete asks the dev for their own OTP first

**Via UserService:**

```php
$userService->delete($user, $actor);               // soft delete + anonymize
$userService->restore($user, $actor);              // refuses if the original username/email is taken now
$blocking = $userService->permanentlyDelete($user, $actor); // dev only, user must be trashed
// $blocking lists "table.column" FKs still referencing the user; empty = deleted
```

**Restrictions:**

-   Cannot delete dev/superuser accounts
-   Cannot delete your own account
-   Must have permission and appropriate role level
-   Permanent delete is refused while any foreign key row references the user (`findDependentTables()`), whatever its `ON DELETE` rule

### Ban/Unban Users

**Via UI (User List):**

1. Click "Ban" button on user row
2. Enter ban reason (optional)
3. Confirm ban
4. User status set to BANNED

To unban, click "Unban" button.

**Via UserService:**

```php
$userService = app(UserService::class);
$actor = Auth::user();

// Ban user
$success = $userService->ban($user, $actor, 'Violated community guidelines');

// Unban user
$success = $userService->unban($user, $actor);
```

**Restrictions:**

-   Cannot ban dev/superuser accounts
-   Must have appropriate role level to ban users

### Temporary Blocks (Failed Login Attempts)

This is different from the "Banned" status. Temporary blocks occur after too many failed login attempts.

**Check Block Status:**

```php
$user = User::find(1);

// Block user for 30 minutes
$user->block(30);

// Unblock user
$user->unblock();

// Check if blocked
if ($user->isBlocked()) {
    $blockedUntil = $user->blocked_until;
    // User is temporarily blocked until $blockedUntil
}
```

**Configuration:**

Set in `synapps/config/auth.json`:

```json
{
    "security": {
        "max_login_attempts": 5,
        "block_duration_minutes": 30
    }
}
```

### Role-Based Authorization

User management follows strict authorization rules:

1. **Dev users** can manage anyone
2. **Regular users** can only manage users at same or lower role level
3. **Cannot modify higher-level users** (privilege escalation prevention)
4. **Cannot delete yourself**
5. **Dev role protections** (cannot ban, delete, or deactivate)

**Example:**

```php
$userService = app(UserService::class);

// Check if actor can modify target user
if ($userService->canModifyUser($actor, $targetUser)) {
    // Perform action
    $userService->update($targetUser, $data);
}

// Get roles that user can assign to others
$availableRoles = $userService->getAvailableRolesForUser($actor);
```

### Listing Users

**Query Scopes:**

```php
// All active users
$users = User::active()->get();

// All inactive users
$users = User::inactive()->get();

// All banned users
$users = User::banned()->get();

// By specific status
$users = User::byStatus(User::STATUS_ACTIVE)->get();

// With roles
$users = User::with('roles')->get();

// Paginated
$users = User::paginate(20);

// Complex filters (like the UI)
$users = User::query()
    ->with('roles')
    ->where('name', 'like', '%john%')
    ->whereHas('roles', fn($q) => $q->where('slug', 'admin'))
    ->where('status', User::STATUS_ACTIVE)
    ->whereNotNull('email_verified_at')
    ->orderBy('created_at', 'desc')
    ->paginate(15);
```

### Blocked Logins Management

**Route:** `{backend_prefix}/auth/blocked-logins`, default `/apps/auth/blocked-logins` (`backend.auth.blocked_logins.index`, permission-gated)

View and manage users who are temporarily blocked due to failed login attempts.

**Features:**

-   View all currently blocked users
-   Filter by search (name, email, IP)
-   See block reason, duration, and expiration time
-   Unblock users manually
-   View user details (roles, email verification, 2FA status)

**Accessing the List:**

Navigate to **Admin > Auth > Blocked Logins** in the backend menu.

**Unblock User:**

```php
$user = User::find(1);
$user->unblock();

// Reset failed login attempts
$user->resetFailedAttempts();
```

**Programmatic Access:**

```php
// Get all blocked users
$blockedUsers = User::query()
    ->whereNotNull('blocked_until')
    ->where('blocked_until', '>', now())
    ->get();

// Unblock all expired blocks (automatic)
User::query()
    ->whereNotNull('blocked_until')
    ->where('blocked_until', '<=', now())
    ->update([
        'blocked_until' => null,
        'failed_login_attempts' => 0,
    ]);
```

## API User Management

API users are dedicated accounts for server-to-server (host-to-host) authentication. They use permanent bearer tokens that never expire and require no login flow.

### Overview

- API users are flagged with `is_api_user = true` on the `users` table
- They reuse the existing role/permission system
- Tokens are permanent (`expires_at = null`) and of type `permanent`
- Plaintext tokens are shown once at creation (GitHub PAT pattern)
- API users are managed separately from regular users in the admin panel

**Backend Routes:**

Under `{backend_prefix}/auth/` (default `/apps/auth/`):

-   `/apps/auth/api-users` - List all API users
-   `/apps/auth/api-users/create` - Create new API user
-   `/apps/auth/api-users/{userId}/edit` - Edit existing API user (with token management)

### Creating API Users

**Via UI:**

1. Navigate to **Admin > Auth > API Users**
2. Click **Create API User**
3. Fill in: Name, Email, Token Name, Roles, Status
4. On save, a permanent token is generated and displayed in a modal
5. **Copy the token immediately** - it will not be shown again

**Via UserService:**

```php
use VmEngine\SynAuth\Services\UserService;

$userService = app(UserService::class);

$result = $userService->createApiUser([
    'name' => 'My Integration Service',
    'email' => 'integration@example.com',
    'roles' => [1, 2], // Role IDs
    'status' => User::STATUS_ACTIVE,
    'token_name' => 'production-token',
]);

// The plaintext token (show once, then store securely)
$token = $result['plain_text_token'];
// The User model instance
$user = $result['user'];
```

### Using API User Tokens

API users authenticate via Bearer token in the Authorization header:

```bash
curl -H "Authorization: Bearer {token}" \
     -H "Accept: application/json" \
     https://your-app.com/api/v1/auth/me
```

The token works with all existing API middleware (`api.auth`, `api.permission`, `api.role`). Permanent tokens never expire, so no refresh flow is needed.

### Managing Tokens (Edit Mode)

In edit mode, you can:

-   **Generate new tokens** - Enter a token name and click "Generate"
-   **Revoke tokens** - Click the revoke button on any token in the list
-   **View token details** - See token name, creation date, and last used date

**Programmatic token management:**

```php
// Generate a new permanent token
$result = $userService->generatePermanentToken($user, 'new-integration');
$newToken = $result['plain_text_token'];

// Revoke a specific token
$token = ApiToken::find($tokenId);
$userService->revokeToken($token);

// Get all tokens for an API user
$tokens = $userService->getApiUserTokens($user);
```

### Querying API Users

```php
use VmEngine\SynAuth\Models\User;

// Get all API users
$apiUsers = User::apiUsers()->get();

// Get all regular (non-API) users
$regularUsers = User::regularUsers()->get();

// Check if a user is an API user
if ($user->isApiUser()) {
    // Server-to-server user
}
```

### How It Works Internally

1. API users are created with:
   - A random 64-character password (never used)
   - `is_api_user = true`
   - Auto-verified email (`email_verified_at` set)
   - 2FA disabled
2. Permanent tokens have `type = 'permanent'` and `expires_at = null`
3. The existing `CheckTokenExpiry` middleware returns valid for `null` expiry
4. The regular Users list filters out API users (`where('is_api_user', false)`)

---

## HMAC Request Signing

For high-value API endpoints, the bearer token alone is not always enough — you may want to guarantee that the request body has not been tampered with and that the request cannot be replayed later. The `api.signed` middleware adds HMAC-SHA256 request signing on top of Sanctum authentication.

### Overview

- Activated via the `api.signed` middleware alias on any authenticated route
- Each API token has its own `signing_secret` (64 random chars, stored with Laravel's `encrypted` cast, hidden from serialization)
- Clients sign a canonical string with the secret; the server recomputes the signature and compares in constant time
- A configurable timestamp window (default 300s) blocks replayed requests

### Protecting a Route

```php
// routes/api.php
Route::middleware(['auth:sanctum', 'api.signed'])
    ->post('/payments', [PaymentController::class, 'store']);

// Per-route tolerance override (seconds)
Route::middleware(['auth:sanctum', 'api.signed:60'])
    ->post('/transfers', [TransferController::class, 'store']);
```

Global tolerance lives in `config/synapps-auth.php`:

```php
'api' => [
    'signing' => [
        // Maximum clock-skew window for X-Timestamp, in seconds
        'tolerance_seconds' => env('SYNAPPS_AUTH_SIGNING_TOLERANCE', 300),
    ],
],
```

### Generating a Signing Secret

**Via UI:** Open an API user → token manager → click **Generate** in the Signing Secret column. The plaintext is displayed once in a modal — copy it immediately.

**Programmatically:**

```php
use VmEngine\SynAuth\Models\ApiToken;

$token = ApiToken::find($tokenId);
$plaintext = $token->generateSigningSecret(); // returns 64-char secret, stored encrypted

$token->hasSigningSecret(); // true

// Rotate (replace the current secret)
$newPlaintext = $token->generateSigningSecret();

// Clear (disable signing on this token)
$token->forceFill(['signing_secret' => null])->save();
```

### Canonical String Format

```
METHOD\nPATH\nTIMESTAMP\nSHA256_HEX(BODY)
```

- **METHOD** — uppercase HTTP verb (`GET`, `POST`, ...)
- **PATH** — request path without the query string, leading slash (e.g. `/api/v1/payments`). Query params are NOT part of the signature; if you need to integrity-protect query data, include it in the body instead.
- **TIMESTAMP** — strict ISO 8601 string (matches `X-Timestamp` verbatim)
- **SHA256(BODY)** — lowercase hex of the raw request body (empty string → hash of `""`)

Signature: `base64(hmac_sha256(stringToSign, signing_secret))`

### Client Example (PHP)

```php
$body = json_encode(['amount' => 10000, 'currency' => 'USD']);
$timestamp = now()->toIso8601String();
$path = '/api/v1/payments';
$method = 'POST';

$stringToSign = implode("\n", [
    $method,
    $path,
    $timestamp,
    hash('sha256', $body),
]);
$signature = base64_encode(hash_hmac('sha256', $stringToSign, $signingSecret, true));

Http::withHeaders([
    'Authorization' => "Bearer {$bearerToken}",
    'X-Timestamp'   => $timestamp,
    'X-Signature'   => $signature,
    'Content-Type'  => 'application/json',
])->post("https://your-app.com{$path}", json_decode($body, true));
```

### Client Example (Node.js)

```javascript
const crypto = require('crypto');

const body = JSON.stringify({ amount: 10000, currency: 'USD' });
const timestamp = new Date().toISOString();
const path = '/api/v1/payments';
const method = 'POST';

const bodyHash = crypto.createHash('sha256').update(body).digest('hex');
const stringToSign = `${method}\n${path}\n${timestamp}\n${bodyHash}`;
const signature = crypto.createHmac('sha256', signingSecret).update(stringToSign).digest('base64');

await fetch(`https://your-app.com${path}`, {
    method,
    headers: {
        Authorization: `Bearer ${bearerToken}`,
        'X-Timestamp': timestamp,
        'X-Signature': signature,
        'Content-Type': 'application/json',
    },
    body,
});
```

### Error Responses

All failures return a JSON body with `success: false`, a human-readable `message`, and a machine-readable `error` code:

| HTTP | `error` | Meaning |
|------|---------|---------|
| 401 | `missing_signature_headers` | `X-Timestamp` or `X-Signature` header is absent |
| 400 | `invalid_timestamp` | `X-Timestamp` is not a valid ISO 8601 string |
| 401 | `timestamp_expired` | Timestamp is outside the tolerance window (too old or too far in the future) |
| 403 | `signing_not_configured` | The bearer token has no `signing_secret` set |
| 401 | `invalid_signature` | Signature does not match |

### Operational Notes

- **Rotation:** Issue a new secret via **Rotate**, roll it out to clients, then they'll fail verification until they switch over. Plan maintenance windows accordingly.
- **Clearing:** Removing the secret causes every subsequent signed request with this token to return `signing_not_configured`. Clear when decommissioning a client.
- **Clock skew:** Keep client machines on NTP. The default ±300s window accommodates normal drift but not badly misconfigured hosts.
- **Query params:** Not signed. If your endpoint relies on query data for authorization, either move it into the body or switch to a signed-URL scheme.

---

## Two-Factor Authentication

### Enabling 2FA for Users

**Via UI:**

-   User navigates to `/profile/security`
-   Clicks "Enable Two-Factor Authentication"
-   Receives OTP via email
-   Enters OTP to enable

**Programmatically:**

```php
use VmEngine\SynAuth\Services\TwoFactorService;

$twoFactorService = app(TwoFactorService::class);

// Enable 2FA for user
$twoFactorService->enable($user);

// Send OTP
$twoFactorService->sendOtp($user);

// Verify OTP
$isValid = $twoFactorService->verify($user, $otpCode);

if ($isValid) {
    // OTP is valid, complete login
}
```

### 2FA Login Flow

1. User enters credentials
2. Credentials validated
3. If 2FA enabled, redirect to `/two-factor-challenge`
4. OTP sent to user's email
5. User enters OTP
6. OTP verified
7. Login completed

### Disabling 2FA

```php
$twoFactorService = app(TwoFactorService::class);

$twoFactorService->disable($user);
```

## OTP Protection (Route + Action)

The module provides two complementary ways to gate a sensitive operation behind an OTP challenge:

1. **Route-level protection** (`otp-protect` middleware) — gates an entire page or endpoint.
2. **Action-level protection** (`WithOtpProtection` trait + `OtpVerifyAction` component) — gates a single Livewire action (e.g. "Save API credentials") without navigating away.

Both paths share the same `OtpProtectionService`, so the OTP method resolution (TOTP → email fallback) and audit logging are identical.

### Route-Level Protection (`otp-protect`)

Gate a full route or route group behind an OTP challenge page:

```php
// Example host-app route: '/admin/...' is your own URL, unrelated to the auth backend prefix (routes.backend_prefix)

// Ask every time, default layout
Route::middleware(['auth', 'otp-protect'])
    ->get('/admin/sensitive', [Controller::class, 'sensitive']);

// Remember for 30 minutes, default layout
Route::middleware(['auth', 'otp-protect:30'])
    ->get('/admin/billing', [Controller::class, 'billing']);

// Ask every time, `app` layout
Route::middleware(['auth', 'otp-protect:0,app'])
    ->get('/admin/keys', [Controller::class, 'keys']);
```

**Signature:** `otp-protect:{rememberMinutes?},{layout?}`

- `rememberMinutes` — `0` means ask every time; otherwise the verification is remembered for that many minutes. Falls back to `otp_protection.default_remember_minutes` from config.
- `layout` — one of `guest`, `app`, `frontend`. Falls back to `otp_protection.challenge_layout` from config.

On failure, web requests redirect to `/auth/otp-challenge`; Livewire / AJAX requests receive HTTP 403 JSON with a `redirect` field. After a successful OTP entry, the challenge page returns the user to `intended_url` (or, on cancel / back, to the captured `Referer` via the same-origin guard added in 2.3.0).

### Action-Level Protection (`WithOtpProtection` trait)

For protecting a single Livewire action, use the `WithOtpProtection` trait together with the embeddable `OtpVerifyAction` modal component. The trait replaces the event/dispatch/validate boilerplate that used to live in every consumer component.

**1. Place the verify-action component on the parent page (once, outside modals):**

```blade
{{-- Blade template of a Livewire page that needs action-level OTP --}}
<div>
    {{-- ...your UI... --}}

    <livewire:synauth-otp-verify-action />
</div>
```

> Note the `synauth-` prefix. This package deliberately registers the component with a hyphen instead of the `::` namespace separator to work around a Livewire v4 Finder bug — see `SynAuthServiceProvider`.

**2. Use the trait in your component:**

```php
use Livewire\Attributes\On;
use Livewire\Component;
use VmEngine\SynAuth\Traits\WithOtpProtection;

class ProviderConfigForm extends Component
{
    use WithOtpProtection;

    public string $apiKey = '';

    public function save(): void
    {
        $this->validate([
            'apiKey' => 'required|string|min:16',
        ]);

        // Instead of saving directly, request OTP verification for this action.
        $this->requireOtp('save-provider-config');
    }

    #[On('otp-verified')]
    public function handleOtpVerified(string $token, string $purpose): void
    {
        // Multiple actions on the same page can share the OtpVerifyAction
        // component — discriminate by purpose.
        if ($purpose !== 'save-provider-config') {
            return;
        }

        if (! $this->validateOtpToken($token)) {
            $this->dispatch('notify', variant: 'danger',
                title: 'Error',
                message: 'Invalid or expired verification.'
            );
            return;
        }

        // Proceed with the real save.
        ProviderConfig::updateOrCreate(
            ['user_id' => auth()->id()],
            ['api_key' => encrypt($this->apiKey)]
        );

        $this->dispatch('notify', variant: 'success',
            title: 'Saved',
            message: 'Provider configuration updated.'
        );
    }
}
```

#### How it works

- `requireOtp($purpose)` dispatches a `request-otp-verification` browser event carrying the purpose string.
- `OtpVerifyAction` catches the event, opens its modal, and runs the OTP flow (email OTP, TOTP, or backup code — whichever is available for the user).
- On success, `OtpVerifyAction` mints a one-time encrypted action token via `OtpProtectionService::generateActionToken()` and dispatches `otp-verified` with `{ token, purpose }`.
- Your `#[On('otp-verified')]` handler calls `validateOtpToken($token)` from the trait. The service uses `Cache::pull()` for atomic single-use: the same token never validates twice, and only matches the currently authenticated user.

#### Trait surface

| Method | Purpose |
|--------|---------|
| `requireOtp(string $purpose): void` | Dispatches the `request-otp-verification` event consumed by `OtpVerifyAction`. |
| `validateOtpToken(string $token): bool` | Consumes the one-time token server-side against the authenticated user. Returns `true` exactly once per token. |

#### When to use which

| Scenario | Use |
|----------|-----|
| Whole page is sensitive (billing, secret key reveal) | `otp-protect` middleware |
| One button on a shared page changes state | `WithOtpProtection` trait + `OtpVerifyAction` |
| Mix of sensitive actions on one page | Trait — discriminate by `$purpose` inside the single handler |

## Activity Logging

### Automatic Logging

The module automatically logs:

-   Login attempts (successful and failed)
-   Logout events
-   Password resets
-   Email verifications
-   2FA enable/disable
-   Permission changes
-   Role assignments

### Manual Activity Logging

```php
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\UserActivity;

// Option 1: fluent helper (user defaults to Auth::id(), description auto-generated)
log_activity()
    ->module('blog')
    ->feature('posts')
    ->action('update')
    ->metaBefore(UserActivity::snapshot($original))
    ->metaAfter(UserActivity::snapshot($post))
    ->log();

// Option 2: facade
SynAuth::logActivity(
    userId: auth()->id(),
    action: 'update',
    description: 'Updated post: '.$post->title,
    feature: 'posts',
    module: 'blog',
    before: ['title' => $oldTitle],
    after: ['title' => $post->title],
);
```

`before`/`after` are stored in `UserActivity::metadata` (encrypted) and revealed only after OTP verification in the "Change Details" modal. `snapshot()` accepts `belongsTo`/`hasOne` relation names only. While a dev is impersonating, `impersonator_id` is filled automatically.

### Retrieving Activity Logs

```php
use VmEngine\SynAuth\Models\UserActivity;

// All activities for a user
$activities = UserActivity::where('user_id', $user->id)->get();

// Recent activities
$recent = UserActivity::latest()->take(10)->get();

// Activities for a module
$blogActivities = UserActivity::where('module', 'blog')->get();

// With relationships
$activities = UserActivity::with('user')->latest()->paginate(20);
```

### Viewing Activity Logs (Admin)

**Via UI:**

-   Navigate to `/apps/auth/activity-log` (`backend.auth.activity_log.index`, requires `auth.activity_log.read`)
-   Filter by user, module, action, date range and source (all / normal / impersonated)
-   Rows written during impersonation show a "via <dev>" badge; CSV export has an "Impersonated By" column
-   Export logs if needed

## Advanced Usage

### Custom Authentication Guards

Create a custom guard for API authentication:

```php
// config/auth.php
'guards' => [
    'synapse-api' => [
        'driver' => 'synapse',
        'provider' => 'users',
    ],
],
```

### Custom Permission Logic

Extend the User model to add custom permission checks:

```php
namespace App\Models;

use VmEngine\SynAuth\Models\User as BaseUser;

class User extends BaseUser
{
    /**
     * Override the can method to add custom logic
     */
    public function can($permission, ...$arguments): bool
    {
        // Custom logic here
        if ($this->customCondition()) {
            return true;
        }

        return parent::can($permission, ...$arguments);
    }

    private function customCondition(): bool
    {
        // Your custom permission logic
        // For example: check if user has verified email
        return $this->hasVerifiedEmail();
    }
}
```

Or create a custom middleware:

```php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CustomPermissionCheck
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = Auth::user();

        // Custom permission logic
        if ($user && $this->hasCustomPermission($user, $permission)) {
            return $next($request);
        }

        abort(403, 'Unauthorized action.');
    }

    private function hasCustomPermission($user, string $permission): bool
    {
        // Your custom logic
        return $user->can($permission);
    }
}
```

### Event Listeners

Listen to authentication events:

```php
use Illuminate\Support\Facades\Event;
use VmEngine\SynAuth\Events\UserLoggedIn;
use VmEngine\SynAuth\Events\UserBlocked;

Event::listen(UserLoggedIn::class, function ($event) {
    // Handle user login
    logger('User logged in: ' . $event->user->email);
});

Event::listen(UserBlocked::class, function ($event) {
    // Handle user blocking
    // Send notification to admin
});
```

### View Customization

The module uses a fallback system for views:

```php
// In Livewire component
public function render()
{
    // First tries: resources/views/components/layout/login.blade.php
    // Then tries: resources/views/vendor/synapps-auth/livewire/login.blade.php
    // Finally uses: vendor/vm-engine/synapps-auth/resources/views/livewire/login.blade.php

    return view('synapps-auth::livewire.login')
        ->layout('components.layout.app');
}
```

**Override views:**

1. Publish views:

```bash
php artisan vendor:publish --tag=synapps-auth-views
```

2. Edit views in `resources/views/vendor/synapps-auth/`

### Multi-Tenancy Support

Integrate with multi-tenancy packages:

```php
use VmEngine\SynAuth\Models\User;

class User extends \VmEngine\SynAuth\Models\User
{
    use BelongsToTenant; // From your tenancy package

    public function can($module, $feature, $action): bool
    {
        // Check tenant context
        if (!$this->belongsToCurrentTenant()) {
            return false;
        }

        return parent::can($module, $feature, $action);
    }
}
```

## Next Steps

-   [API Reference](API.md)
-   [Testing Guide](TESTING.md)
-   [Customization Guide](CUSTOMIZATION.md)
-   [Troubleshooting](TROUBLESHOOTING.md)
