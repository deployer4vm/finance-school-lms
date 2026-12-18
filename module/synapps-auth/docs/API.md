# API Reference

Complete API reference for the Synapse Authentication Module.

## Table of Contents

- [Models](#models)
- [Services](#services)
- [Facades](#facades)
- [Middleware](#middleware)
- [Helper Functions](#helper-functions)
- [Blade Directives](#blade-directives)
- [Events](#events)
- [Notifications](#notifications)

## Models

### User Model

`VmEngine\SynAuth\Models\User`

Extends Laravel's Authenticatable model with additional authentication features.

#### Properties

```php
protected $fillable = [
    'name',
    'email',
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'failed_login_attempts',
    'blocked_until',
];

protected $hidden = [
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
];

protected $casts = [
    'email_verified_at' => 'datetime',
    'blocked_until' => 'datetime',
    'two_factor_recovery_codes' => 'array',
];
```

#### Relationships

```php
// Get user's roles
public function roles(): BelongsToMany

// Get user's activities
public function activities(): HasMany

// Get user's login attempts
public function loginAttempts(): HasMany
```

#### Methods

**hasRole(string $roleSlug): bool**

Check if user has a specific role.

```php
if ($user->hasRole('admin')) {
    // User is admin
}
```

**hasAnyRole(array $roles): bool**

Check if user has any of the specified roles.

```php
if ($user->hasAnyRole(['admin', 'moderator'])) {
    // User is admin OR moderator
}
```

**hasAllRoles(array $roles): bool**

Check if user has all specified roles.

```php
if ($user->hasAllRoles(['user', 'verified'])) {
    // User has both roles
}
```

**can(string $permission): bool**

Check if user has permission. Uses simplified dot notation: `module.feature.action`.

```php
if ($user->can('blog.posts.create')) {
    // User can create posts
}

// Alternative format with separate parameters also supported
if ($user->can('blog', 'posts', 'create')) {
    // User can create posts
}
```

**getRoles(): Collection**

Get all user roles.

```php
$roles = $user->getRoles();
```

**getPermissions(): Collection**

Get all user permissions through roles.

```php
$permissions = $user->getPermissions();
```

**isBlocked(): bool**

Check if user is currently blocked.

```php
if ($user->isBlocked()) {
    // User is blocked
}
```

**block(int $minutes): void**

Block user for specified minutes.

```php
$user->block(30); // Block for 30 minutes
```

**unblock(): void**

Unblock user.

```php
$user->unblock();
```

**incrementFailedAttempts(): void**

Increment failed login attempts counter.

```php
$user->incrementFailedAttempts();
```

**resetFailedAttempts(): void**

Reset failed login attempts counter.

```php
$user->resetFailedAttempts();
```

**enableTwoFactor(): void**

Enable two-factor authentication.

```php
$user->enableTwoFactor();
```

**disableTwoFactor(): void**

Disable two-factor authentication.

```php
$user->disableTwoFactor();
```

**hasTwoFactorEnabled(): bool**

Check if two-factor authentication is enabled.

```php
if ($user->hasTwoFactorEnabled()) {
    // 2FA is enabled
}
```

**isApiUser(): bool**

Check if user is an API user.

```php
if ($user->isApiUser()) {
    // User is an API user (server-to-server)
}
```

#### Scopes

**scopeApiUsers(Builder $query): Builder**

Query only API users.

```php
$apiUsers = User::apiUsers()->get();
```

**scopeRegularUsers(Builder $query): Builder**

Query only regular (non-API) users.

```php
$regularUsers = User::regularUsers()->get();
```

---

### Role Model

`VmEngine\SynAuth\Models\Role`

Represents user roles with hierarchical levels.

#### Properties

```php
protected $fillable = [
    'name',
    'slug',
    'level',
    'based_on_role_id',
    'description',
];

protected $casts = [
    'level' => 'integer',
];
```

#### Relationships

```php
// Get users with this role
public function users(): BelongsToMany

// Get role's ACL rules
public function aclRules(): HasMany

// Get role's permissions through ACL rules
public function permissions(): HasManyThrough

// Get parent role (if inheriting)
public function basedOnRole(): BelongsTo

// Get child roles
public function childRoles(): HasMany
```

#### Methods

**isHigherThan(Role $role): bool**

Check if this role is higher level than another.

```php
if ($adminRole->isHigherThan($userRole)) {
    // Admin role has higher level (lower number)
}
```

**isDev(): bool**

Check if this is the dev role.

```php
if ($role->isDev()) {
    // This is the dev role
}
```

**hasPermission(string $permission): bool**

Check if role has specific permission. Uses simplified dot notation: `module.feature.action`.

```php
if ($role->hasPermission('blog.posts.create')) {
    // Role has create permission for posts
}

// Alternative format with separate parameters also supported
if ($role->hasPermission('blog', 'posts', 'create')) {
    // Role has create permission for posts
}
```

**getAllPermissions(): Collection**

Get all permissions including inherited ones.

```php
$permissions = $role->getAllPermissions();
```

---

### RolePermission Model

`VmEngine\SynAuth\Models\RolePermission`

Represents role-specific permissions with granular CRUD control.

#### Properties

```php
protected $fillable = [
    'role_id',
    'module_slug',
    'feature_slug',
    'sub_feature_slug',
    'can_create',
    'can_read',
    'can_update',
    'can_delete',
];

protected $casts = [
    'can_create' => 'boolean',
    'can_read' => 'boolean',
    'can_update' => 'boolean',
    'can_delete' => 'boolean',
];
```

#### Relationships

```php
// Get associated role
public function role(): BelongsTo
```

#### Methods

**getFullSlug(): string**

Get full permission slug.

```php
$slug = $rolePermission->getFullSlug();
// Returns: "blog.posts" or "blog.posts.categories"
```

**allows(string $action): bool**

Check if permission allows specific action.

```php
if ($rolePermission->allows('create')) {
    // Permission allows create action
}
```

**scopeForModule($query, string $module)**

Scope query to specific module.

```php
RolePermission::forModule('blog')->get();
```

**scopeForFeature($query, string $feature)**

Scope query to specific feature.

```php
RolePermission::forFeature('posts')->get();
```

**scopeForRole($query, Role $role)**

Scope query to specific role.

```php
RolePermission::forRole($adminRole)->get();
```

---

### LoginAttempt Model

`VmEngine\SynAuth\Models\LoginAttempt`

Tracks login attempts for security monitoring.

#### Properties

```php
protected $fillable = [
    'email',
    'ip_address',
    'user_agent',
    'success',
    'attempted_at',
];

protected $casts = [
    'success' => 'boolean',
    'attempted_at' => 'datetime',
];
```

#### Methods

**scopeForEmail($query, string $email)**

Scope to specific email.

```php
LoginAttempt::forEmail('user@example.com')->get();
```

**scopeFailed($query)**

Scope to failed attempts.

```php
LoginAttempt::failed()->get();
```

**scopeSuccessful($query)**

Scope to successful attempts.

```php
LoginAttempt::successful()->get();
```

**scopeRecent($query, int $minutes = 30)**

Scope to recent attempts.

```php
LoginAttempt::recent(30)->get();
```

---

### UserActivity Model

`VmEngine\SynAuth\Models\UserActivity`

Logs user actions for audit trail.

#### Properties

```php
protected $fillable = [
    'user_id',
    'action',
    'module',
    'feature',
    'description',
    'ip_address',
    'user_agent',
    'metadata',
];

protected $casts = [
    'metadata' => 'array',
];
```

#### Relationships

```php
// Get associated user
public function user(): BelongsTo
```

#### Methods

**scopeForUser($query, User $user)**

Scope to specific user.

```php
UserActivity::forUser($user)->get();
```

**scopeForModule($query, string $module)**

Scope to specific module.

```php
UserActivity::forModule('blog')->get();
```

**scopeForAction($query, string $action)**

Scope to specific action.

```php
UserActivity::forAction('created')->get();
```

---

### ApiToken Model

`VmEngine\SynAuth\Models\ApiToken`

Extends Laravel Sanctum's `PersonalAccessToken` for API authentication.

#### Constants

```php
const TYPE_ACCESS = 'access';       // Short-lived access tokens (24h)
const TYPE_REFRESH = 'refresh';     // Long-lived refresh tokens (30-90 days)
const TYPE_TEMPORARY = 'temporary'; // Temporary tokens for 2FA flow
const TYPE_PERMANENT = 'permanent'; // Permanent tokens for API users (never expire)
const TYPE_CLIENT = 'client';       // Login credential — sent as X-App-Token on POST /api/v1/auth/login
```

#### Scopes

```php
// Query permanent tokens only
ApiToken::permanent()->get();

// Query client tokens only
ApiToken::client()->get();

// Query valid (non-expired) tokens
ApiToken::valid()->get();

// Query by type
ApiToken::ofType(ApiToken::TYPE_PERMANENT)->get();
```

#### Methods

**isExpired(): bool**

Check if token is expired. Returns `false` for permanent tokens (`expires_at = null`).

```php
if (!$token->isExpired()) {
    // Token is valid
}
```

---

## Services

### AuthService

`VmEngine\SynAuth\Services\AuthService`

Core authentication service.

#### Methods

**login(array $credentials): array**

Authenticate user with credentials.

```php
$result = $authService->login([
    'email' => 'user@example.com',
    'password' => 'password',
    'remember' => true,
]);

// Returns:
[
    'success' => true|false,
    'user' => User|null,
    'message' => 'string',
    'requires_2fa' => bool,
]
```

**logout(): void**

Logout current user.

```php
$authService->logout();
```

**attempt(array $credentials, bool $remember = false): bool**

Attempt authentication.

```php
if ($authService->attempt($credentials, true)) {
    // Login successful
}
```

**user(): ?User**

Get authenticated user.

```php
$user = $authService->user();
```

**check(): bool**

Check if user is authenticated.

```php
if ($authService->check()) {
    // User is authenticated
}
```

**sendPasswordResetLink(string $email): bool**

Send password reset link.

```php
$sent = $authService->sendPasswordResetLink('user@example.com');
```

**resetPassword(array $data): bool**

Reset user password.

```php
$reset = $authService->resetPassword([
    'token' => $token,
    'email' => 'user@example.com',
    'password' => 'new_password',
    'password_confirmation' => 'new_password',
]);
```

**logActivity(string $action, string $module, string $feature, string $description, array $metadata = []): void**

Log user activity for the currently authenticated user.

```php
$authService->logActivity(
    action: 'created',
    module: 'blog',
    feature: 'posts',
    description: 'Created post: ' . $post->title,
    metadata: ['post_id' => $post->id]
);
```

---

### UserService

`VmEngine\SynAuth\Services\UserService`

User management service with API user support.

#### API User Methods

**createApiUser(array $data): array**

Create an API user with a permanent token. Returns `['user' => User, 'token' => ApiToken, 'plain_text_token' => string]`.

```php
$result = $userService->createApiUser([
    'name' => 'My API Service',
    'email' => 'api@example.com',
    'roles' => [1, 2],
    'status' => User::STATUS_ACTIVE,
    'token_name' => 'production-token',
]);

$plainTextToken = $result['plain_text_token']; // Show once, like GitHub PAT
```

**updateApiUser(User $user, array $data): User**

Update an existing API user.

```php
$userService->updateApiUser($user, [
    'name' => 'Updated Name',
    'email' => 'new@example.com',
    'roles' => [1],
    'status' => User::STATUS_ACTIVE,
]);
```

**deleteApiUser(User $user): bool**

Delete an API user and all their tokens.

```php
$userService->deleteApiUser($user);
```

**generatePermanentToken(User $user, string $tokenName): array**

Generate a new permanent token for an API user. Returns `['token' => ApiToken, 'plain_text_token' => string]`.

```php
$result = $userService->generatePermanentToken($user, 'new-integration');
$plainTextToken = $result['plain_text_token'];
```

**revokeToken(ApiToken $token): void**

Revoke (delete) a specific API token.

```php
$userService->revokeToken($token);
```

**generateClientToken(User $apiUser, string $tokenName): array**

Generate a client (`TYPE_CLIENT`) token for an API user. Client tokens are sent as the
`X-App-Token` header on `POST /api/v1/auth/login`. Only callable for `is_api_user` accounts —
throws `\InvalidArgumentException` otherwise. Returns `['token' => ApiToken, 'plain_text_token' => string]`.

```php
$result = $userService->generateClientToken($apiUser, 'hrms-prod');
$plainTextToken = $result['plain_text_token']; // Show once — store securely
```

**getApiUserClientTokens(User $user): Collection**

Get all `TYPE_CLIENT` tokens for an API user, ordered newest first.

```php
$clientTokens = $userService->getApiUserClientTokens($apiUser);
```

**getApiUserTokens(User $user): Collection**

Get all tokens for an API user.

```php
$tokens = $userService->getApiUserTokens($user);
```

---

### TwoFactorService

`VmEngine\SynAuth\Services\TwoFactorService`

Manages two-factor authentication.

#### Methods

**enable(User $user): void**

Enable 2FA for user.

```php
$twoFactorService->enable($user);
```

**disable(User $user): void**

Disable 2FA for user.

```php
$twoFactorService->disable($user);
```

**sendOtp(User $user): void**

Send OTP to user's email.

```php
$twoFactorService->sendOtp($user);
```

**verify(User $user, string $code): bool**

Verify OTP code.

```php
if ($twoFactorService->verify($user, $code)) {
    // OTP is valid
}
```

**generateOtp(User $user): string**

Generate new OTP.

```php
$otp = $twoFactorService->generateOtp($user);
```

---

### RoleService

`VmEngine\SynAuth\Services\RoleService`

Manages roles and role assignments.

#### Methods

**create(array $data): Role**

Create new role.

```php
$role = $roleService->create([
    'name' => 'Editor',
    'slug' => 'editor',
    'level' => 10,
    'description' => 'Content editor',
]);
```

**update(Role $role, array $data): Role**

Update role.

```php
$role = $roleService->update($role, [
    'name' => 'Senior Editor',
    'level' => 8,
]);
```

**delete(Role $role): bool**

Delete role.

```php
$roleService->delete($role);
```

**assignToUser(User $user, Role $role): void**

Assign role to user.

```php
$roleService->assignToUser($user, $role);
```

**removeFromUser(User $user, Role $role): void**

Remove role from user.

```php
$roleService->removeFromUser($user, $role);
```

**canEdit(User $user, Role $role): bool**

Check if the user can edit a role's basic data (name, slug, level, description). Dev users can always edit. Non-dev users can edit roles with a strictly higher level number than their own, and can edit (but not delete) their own assigned role's data.

```php
if ($roleService->canEdit($user, $role)) {
    // show edit form
}
```

**canEditPermissions(User $user, Role $role): bool**

Check if the user can edit a role's permissions. Stricter than `canEdit()` — non-dev users may only edit permissions for roles with a strictly higher level number than their own; **never** their own assigned role or any role at or above their own privilege level, even though `canEdit()` allows editing their own role's basic data.

```php
if ($roleService->canEditPermissions($user, $role)) {
    // show permissions editor / allow save
}
```

> Both methods must be re-checked server-side in the corresponding Livewire action (`mount()`/`save()`/`deleteRole()`), not just used to conditionally hide UI — Livewire actions can be invoked directly, bypassing the rendered view.

**registerModulePermissions(Role $role, string $moduleSlug, array $features): void**

Register permissions for a role from module ACL structure.

```php
$roleService->registerModulePermissions($adminRole, 'blog', [
    'posts' => [
        'label' => '__blog::acl.posts',
        'create' => 1,
        'read' => 1,
        'update' => 1,
        'delete' => 1,
        'sub' => [
            'categories' => [
                'label' => '__blog::acl.categories',
                'create' => 1,
                'read' => 1,
                'update' => 1,
                'delete' => 1,
            ],
        ],
    ],
]);
```

---

## Facades

### SynAuth Facade

`VmEngine\SynAuth\Facades\SynAuth`

Facade for AuthService. Provides convenient access to authentication functionality.

```php
use VmEngine\SynAuth\Facades\SynAuth;

// Get current user
$user = SynAuth::user();

// Check authentication
if (SynAuth::check()) {
    // User is authenticated
}

// Attempt login
$result = SynAuth::login([
    'email' => 'user@example.com',
    'password' => 'password',
    'remember' => true,
]);

// Logout
SynAuth::logout();

// Log activity
SynAuth::logActivity(
    action: 'created',
    module: 'blog',
    feature: 'posts',
    description: 'Created a new post',
    metadata: ['post_id' => 123]
);
```

**Note:** For standard Laravel authentication, you can also use Laravel's built-in `Auth` facade which is configured to use the SynAuth User model.

---

## Middleware

### Authenticate

`VmEngine\SynAuth\Middleware\Authenticate`

Ensures user is authenticated. Registered as `auth` middleware.

```php
Route::middleware(['auth'])->group(function () {
    // Protected routes
});
```

### Permission

`VmEngine\SynAuth\Middleware\Permission`

Checks user has specific permission. Registered as `can-access` middleware.

```php
// Single permission
Route::middleware(['can-access:blog.posts.create'])
    ->post('/posts', [PostController::class, 'store']);

// Multiple permissions (OR logic with pipe separator)
Route::middleware(['can-access:blog.posts.update|blog.posts.delete'])
    ->get('/posts/{id}/edit', [PostController::class, 'edit']);
```

### HasRole

`VmEngine\SynAuth\Middleware\HasRole`

Checks user has specific role. Registered as `has-role` middleware.

```php
// Single role
// Example host-app route: '/admin/...' is your own URL, unrelated to the auth backend prefix (routes.backend_prefix)
Route::middleware(['has-role:admin'])
    ->get('/admin/settings', [SettingsController::class, 'index']);

// Multiple roles (OR logic with pipe separator)
Route::middleware(['has-role:admin|editor'])
    ->get('/posts/manage', [PostController::class, 'manage']);
```

---

## Helper Functions

### auth_user()

Get authenticated user.

```php
$user = auth_user();
```

### has_permission(string $permission): bool

Check if user has permission. Uses simplified dot notation: `module.feature.action`.

```php
if (has_permission('blog.posts.create')) {
    // Can create posts
}
```

### can_access(string $permission): bool

Alias for `has_permission()`. Same functionality.

```php
if (can_access('blog.posts.update')) {
    // Can update posts
}
```

### has_role(string $role): bool

Check if user has role.

```php
if (has_role('admin')) {
    // Is admin
}
```

### is_dev(): bool

Check if user has dev role.

```php
if (is_dev()) {
    // Is superuser
}
```

---

## Blade Directives

### @canAccess

Check permission in views.

```blade
@canAccess('blog.posts.create')
    <button>Create Post</button>
@endCanAccess
```

### @hasRole

Check role in views.

```blade
@hasRole('admin')
    <a href="{{ route('backend.auth.users.index') }}">Admin Panel</a>
@endHasRole
```

### @isDev

Check dev role in views.

```blade
@isDev
    <div class="dev-tools">...</div>
@endIsDev
```

---

## Events

### UserLoggedIn

Fired when user successfully logs in.

```php
namespace VmEngine\SynAuth\Events;

class UserLoggedIn
{
    public User $user;
    public string $ipAddress;
    public string $userAgent;
}
```

### UserLoggedOut

Fired when user logs out.

```php
class UserLoggedOut
{
    public User $user;
}
```

### UserBlocked

Fired when user is blocked due to failed attempts.

```php
class UserBlocked
{
    public User $user;
    public int $duration; // minutes
}
```

### PermissionDenied

Fired when permission check fails.

```php
class PermissionDenied
{
    public User $user;
    public string $module;
    public string $feature;
    public string $action;
}
```

---

## Notifications

### OtpNotification

Sends OTP code via email.

```php
use VmEngine\SynAuth\Notifications\OtpNotification;

$user->notify(new OtpNotification($otpCode));
```

### PasswordResetNotification

Sends password reset link.

```php
use VmEngine\SynAuth\Notifications\PasswordResetNotification;

$user->notify(new PasswordResetNotification($token));
```

### UserBlockedNotification

Notifies user of account blocking.

```php
use VmEngine\SynAuth\Notifications\UserBlockedNotification;

$user->notify(new UserBlockedNotification($durationMinutes));
```

---

## Next Steps

- [Usage Guide](USAGE.md)
- [Testing Guide](TESTING.md)
- [Examples](EXAMPLES.md)
