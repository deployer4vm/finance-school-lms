# Quick Reference Guide

Quick reference for common tasks in the Synapse Authentication Module.

## Installation

```bash
composer require vm-engine/synapps-auth
php artisan synauth:install
php artisan synapps:discover
php artisan config:cache  # Compile ACL from all modules
```

## Basic Usage

### Protect Routes

```php
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
});
```

### Check Permissions in Routes

```php
Route::middleware(['auth', 'can-access:blog.posts.create'])
    ->post('/posts', [PostController::class, 'store']);
```

### Check Permissions in Code

```php
if (has_permission('blog.posts.update')) {
    // User can update posts
}
```

### Check Permissions in Blade

```blade
@canAccess('blog.posts.create')
    <button>Create Post</button>
@endCanAccess
```

### Check Roles

```php
// In code
if (has_role('admin')) {
    // User is admin
}

// In Blade
@hasRole('admin')
    <a href="{{ route('backend.auth.users.index') }}">Admin Panel</a>
@endHasRole
```

## User Management

### Create User

```php
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\Role;

$user = User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => bcrypt('password'),
]);

$role = Role::where('slug', 'user')->first();
$user->roles()->attach($role);
```

### Update User

```php
$user->update([
    'name' => 'Jane Doe',
    'email' => 'jane@example.com',
]);
```

### Block/Unblock User

```php
$user->block(30); // Block for 30 minutes
$user->unblock();
```

## Role Management

### Create Role

```php
use VmEngine\SynAuth\Models\Role;

$role = Role::create([
    'name' => 'Editor',
    'slug' => 'editor',
    'level' => 10,
    'description' => 'Content editor role',
]);
```

### Assign Role to User

```php
$user->roles()->attach($roleId);
```

### Check User Role

```php
if ($user->hasRole('editor')) {
    // User is editor
}
```

## Permission Management

### Register Module Permissions

```php
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Services\RoleService;

$adminRole = Role::where('slug', 'admin')->first();

app(RoleService::class)->registerModulePermissions($adminRole, 'blog', [
    'posts' => [
        'label' => '__blog::acl.posts',
        'create' => 1,
        'read' => 1,
        'update' => 1,
        'delete' => 1,
    ],
]);
```

### Assign Permission to Role

```php
use VmEngine\SynAuth\Models\RolePermission;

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

### Check Permission

```php
// Using helper (simplified API)
if (has_permission('blog.posts.create')) {
    // Has permission
}

// Alternative helper
if (can_access('blog.posts.create')) {
    // Has permission
}

// On user model
if ($user->can('blog.posts.create')) {
    // Has permission
}

// With separate parameters
if ($user->can('blog', 'posts', 'create')) {
    // Has permission
}
```

## API User Management

### Create API User

```php
use VmEngine\SynAuth\Services\UserService;

$result = app(UserService::class)->createApiUser([
    'name' => 'My Service',
    'email' => 'service@example.com',
    'roles' => [1],
    'status' => User::STATUS_ACTIVE,
    'token_name' => 'production',
]);

$token = $result['plain_text_token']; // Store securely, shown once
```

### Generate New Token

```php
$result = app(UserService::class)->generatePermanentToken($user, 'new-token');
$token = $result['plain_text_token'];
```

### Revoke Token

```php
app(UserService::class)->revokeToken($apiToken);
```

### Query API Users

```php
$apiUsers = User::apiUsers()->get();
$regularUsers = User::regularUsers()->get();
$user->isApiUser(); // bool
```

### Generate Client Token (Login Credential)

Client tokens gate `POST /api/v1/auth/login` — every login request must carry one as
`X-App-Token`. They inherit IP restrictions from the API User's permanent tokens.

```php
$result = app(UserService::class)->generateClientToken($apiUser, 'hrms-prod');
$clientToken = $result['plain_text_token']; // Store securely, shown once
```

Via admin panel: **API Users → Edit → Client Tokens → Generate Login Credential**.

#### Login via API requires X-App-Token

```http
POST /api/v1/auth/login
X-App-Token: <client-token>
Content-Type: application/json

{ "credential": "user@example.com", "password": "...", "device_name": "..." }
```

| Error | HTTP | Meaning |
|-------|------|---------|
| `client_token_required` | 401 | Header missing |
| `invalid_client_token` | 401 | Unknown or wrong-type token |
| `ip_not_allowed` | 403 | Caller IP not in API User's whitelist |

### Use Token for API Calls

```bash
curl -H "Authorization: Bearer {token}" https://app.com/api/v1/auth/me
```

## Activity Logging

### Log Activity

```php
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Facades\SynAuth;

// Using AuthService
app(AuthService::class)->logActivity(
    action: 'created',
    module: 'blog',
    feature: 'posts',
    description: 'Created post: ' . $post->title,
    metadata: ['post_id' => $post->id]
);

// Using SynAuth facade
SynAuth::logActivity(
    action: 'updated',
    module: 'blog',
    feature: 'posts',
    description: 'Updated post: ' . $post->title
);
```

### Retrieve Activities

```php
use VmEngine\SynAuth\Models\UserActivity;

// For specific user
$activities = UserActivity::where('user_id', $user->id)->get();

// For module
$activities = UserActivity::where('module', 'blog')->get();

// Recent activities
$recent = UserActivity::latest()->take(10)->get();
```

## Two-Factor Authentication

### Enable 2FA

```php
use VmEngine\SynAuth\Services\TwoFactorService;

$twoFactorService = app(TwoFactorService::class);
$twoFactorService->enable($user);
```

### Send OTP

```php
$twoFactorService->sendOtp($user);
```

### Verify OTP

```php
if ($twoFactorService->verify($user, $otpCode)) {
    // OTP is valid
}
```

### Disable 2FA

```php
$twoFactorService->disable($user);
```

## Helper Functions

```php
// Get authenticated user
$user = auth_user();

// Check permission
has_permission('blog', 'posts', 'create'); // bool

// Check role
has_role('admin'); // bool

// Check dev role
is_dev(); // bool
```

## Blade Directives

```blade
{{-- Permission check --}}
@canAccess('blog.posts.create')
    <button>Create</button>
@endCanAccess

{{-- Role check --}}
@hasRole('admin')
    <a href="{{ route('backend.auth.users.index') }}">Admin</a>
@endHasRole

{{-- Dev check --}}
@isDev
    <div>Dev Tools</div>
@endIsDev
```

## Middleware

```php
// Authentication
Route::middleware(['auth'])->group(function () {
    // Protected routes
});

// Permission check
Route::middleware(['can-access:blog.posts.create'])
    ->post('/posts', [PostController::class, 'store']);

// Multiple permissions (OR)
Route::middleware(['can-access:blog.posts.update|blog.posts.delete'])
    ->get('/posts/{id}/edit', [PostController::class, 'edit']);

// Role check
Route::middleware(['has-role:admin'])
    ->group(function () {
        // Admin only routes
    });

// HMAC request signing (high-value API endpoints)
Route::middleware(['auth:sanctum', 'api.signed'])
    ->post('/api/v1/payments', [PaymentController::class, 'store']);

// Per-route tolerance override (seconds)
Route::middleware(['auth:sanctum', 'api.signed:60'])
    ->post('/api/v1/transfers', [TransferController::class, 'store']);
```

## HMAC Request Signing

```php
use VmEngine\SynAuth\Models\ApiToken;

// Generate / rotate (returns plaintext once, stored encrypted)
$plaintext = ApiToken::find($id)->generateSigningSecret();

// Configured?
ApiToken::find($id)->hasSigningSecret();

// Clear
ApiToken::find($id)->forceFill(['signing_secret' => null])->save();
```

**Canonical string:** `METHOD\nPATH\nX-Timestamp\nSHA256_HEX(BODY)`
**Signature header:** `base64(hmac_sha256(stringToSign, signing_secret))`
**Required headers:** `Authorization: Bearer {token}`, `X-Timestamp` (ISO 8601), `X-Signature`
**Error codes:** `missing_signature_headers`, `invalid_timestamp`, `timestamp_expired`, `signing_not_configured`, `invalid_signature`

## OTP Protection

```php
// Route-level: gate a whole route behind an OTP challenge page
// Example host-app route: '/admin/...' is your own URL, unrelated to the auth backend prefix (routes.backend_prefix)
Route::middleware(['auth', 'otp-protect:30,app'])
    ->get('/admin/billing', [BillingController::class, 'show']);

// Action-level: gate a single Livewire action with a modal OTP verify flow
use VmEngine\SynAuth\Traits\WithOtpProtection;
use Livewire\Attributes\On;

class KeyRevealForm extends Component
{
    use WithOtpProtection;

    public function reveal(): void
    {
        $this->requireOtp('reveal-api-key');
    }

    #[On('otp-verified')]
    public function handleOtpVerified(string $token, string $purpose): void
    {
        if ($purpose !== 'reveal-api-key') return;
        if (! $this->validateOtpToken($token)) { /* reject */ return; }
        // proceed with reveal
    }
}
```

Place `<livewire:synauth-otp-verify-action />` once on the parent blade template (outside any modal).

## Facades

```php
use VmEngine\SynAuth\Facades\SynAuth;

// SynAuth facade (bound to AuthService)
$user = SynAuth::user();
$result = SynAuth::login($credentials);
SynAuth::logout();
SynAuth::logActivity('created', 'blog', 'posts', 'Created a post');

// For standard auth operations, use Laravel's Auth facade
use Illuminate\Support\Facades\Auth;

$user = Auth::user();
Auth::logout();
```

## Configuration

```php
// Get config value
config('synapps.auth.security.max_login_attempts'); // 5

// Check if feature enabled
config('synapps.auth.features.two_factor'); // true/false
```

## Artisan Commands

```bash
# Install auth module
php artisan synauth:install

# Discover modules
php artisan synapps:discover

# Compile configuration (includes ACL)
php artisan config:cache

# Clear caches
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Run migrations
php artisan migrate

# Publish views (optional)
php artisan vendor:publish --tag=synapps-auth-views
```

## Testing

```bash
# Run all tests
./vendor/bin/pest

# Run specific suite
./vendor/bin/pest tests/Feature
./vendor/bin/pest tests/Browser

# Run with coverage
./vendor/bin/pest --coverage

# Run specific test
./vendor/bin/pest --filter=test_user_can_login
```

## Common Patterns

### Register Permissions in Service Provider

```php
namespace SynApps\Modules\Blog;

use Illuminate\Support\ServiceProvider;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Services\RoleService;

class BlogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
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
            ]);
        }
    }
}
```

### Protect Controller Actions

```php
class PostController extends Controller
{
    public function store(Request $request)
    {
        if (!has_permission('blog', 'posts', 'create')) {
            abort(403, 'Unauthorized');
        }

        // Create post
    }

    public function update(Request $request, $id)
    {
        if (!has_permission('blog', 'posts', 'update')) {
            abort(403, 'Unauthorized');
        }

        // Update post
    }
}
```

### Conditional UI Elements

```blade
<div class="post-actions">
    @canAccess('blog.posts.update')
        <a href="/posts/{{ $post->id }}/edit">Edit</a>
    @endCanAccess

    @canAccess('blog.posts.delete')
        <button wire:click="delete({{ $post->id }})">Delete</button>
    @endCanAccess
</div>
```

### Admin-Only Routes

```php
// Example host-app route: '/admin/...' is your own URL, unrelated to the auth backend prefix (routes.backend_prefix)
Route::middleware(['auth'])->group(function () {
    Route::get('/admin', function () {
        if (!has_role('admin') && !is_dev()) {
            abort(403);
        }

        return view('admin.dashboard');
    });
});
```

## Troubleshooting

### Permission always returns false

```bash
# Clear cache
php artisan cache:clear

# Check user has roles
php artisan tinker
>>> $user = User::find(1);
>>> $user->roles;
```

### Routes not found

```bash
php artisan route:clear
php artisan synapps:discover
php artisan route:cache
```

### Views not rendering

```bash
php artisan view:clear
php artisan vendor:publish --tag=synapps-auth-views --force
```

## Links

- [Full Documentation](README.md)
- [Installation Guide](INSTALLATION.md)
- [Usage Guide](USAGE.md)
- [API Reference](API.md)
- [Architecture](ARCHITECTURE.md)
