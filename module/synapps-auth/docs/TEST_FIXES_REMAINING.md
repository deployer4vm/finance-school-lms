# Test Fixes Remaining - API Authentication

**Package**: `vm-engine/synapps-auth`
**Date**: 2026-01-01
**Status**: 315/365 tests passing (86.3%)
**Remaining**: 47 failures, 3 skipped

---

## Progress Summary

### Completed Fixes ✅

1. **API Route Registration** - Added `/api` prefix to route registration in `SynAuthServiceProvider.php`
2. **Migration Schema** - Added `device_id` column and `timestamps()` to `api_2fa_sessions` table
3. **Factory Type Mismatch** - Updated `RolePermissionFactory::forRole()` to accept both int and Role model
4. **Model Scope Naming** - Renamed `scopeRefresh()` to `scopeRefreshTokens()` to avoid Laravel collision
5. **Unit Test Bootstrap** - Updated `synapps:patch-tests` command to include Unit test paths
6. **ApiToken Fillable** - Added `tokenable_type` and `tokenable_id` to fillable array
7. **Login Component Property** - Updated 29 tests from `$email` to `$credential` property

**Total Fixed**: 106 tests (+50% improvement)

---

## Remaining Issues - Priority Order

### 🔴 CRITICAL Priority 1: API Authentication 500 Errors

**Impact**: Blocks 28+ tests (60% of remaining failures)

#### Tests Affected (18 failures)
- `tests/Feature/Api/AuthTest.php` (all 18 tests)
  - ❌ login without 2FA returns access and refresh tokens
  - ❌ login with 2FA returns temporary token and sends OTP
  - ❌ login with invalid credentials returns 401
  - ❌ login with blocked user returns 403
  - ❌ login with banned user returns 403
  - ❌ login with inactive user returns 403
  - ❌ dev user login requires 2FA
  - ❌ verify 2FA with valid OTP returns tokens
  - ❌ verify 2FA with invalid OTP returns 401
  - ❌ verify 2FA with expired OTP returns 401
  - ❌ refresh token returns new access token
  - ❌ logout revokes current token
  - ❌ logout with device_id revokes all device tokens
  - ❌ revoke all tokens removes all user tokens
  - ❌ accessing protected endpoint with token succeeds
  - ❌ accessing protected endpoint with expired token returns 401
  - ❌ login creates device record
  - ❌ subsequent login with same device updates device info

#### Symptoms
- Expected status codes: 200, 401, 403
- Actual: 500 Internal Server Error
- Exception being thrown but not caught

#### Files to Investigate
- `src/Http/Controllers/Api/AuthController.php`
- `src/Services/ApiAuthService.php`
- `src/Models/ApiToken.php`
- `src/Models/Api2faSession.php`
- `src/Models/ApiDevice.php`

#### Possible Causes

1. **Exception in ApiAuthService::login()**
   - Token creation failing
   - Device tracking throwing exception
   - 2FA session creation error
   - User relationship issue

2. **Missing Configuration**
   ```php
   // Check if these configs exist:
   config('synapps.auth.api.enabled')
   config('synapps.auth.api.tokens.access_token_lifetime')
   config('synapps.auth.api.tokens.refresh_token_lifetime')
   config('synapps.auth.api.tokens.temp_token_lifetime')
   ```

3. **Sanctum Configuration**
   - Sanctum not properly configured for testing
   - Missing `Laravel\Sanctum\PersonalAccessToken` model binding

#### Solution Steps

**Step 1: Debug Exception**
```bash
# Run single test with full error output
./vendor/bin/pest packages/synapps-auth/tests/Feature/Api/AuthTest.php --filter="login without 2FA" -v
```

**Step 2: Check ApiAuthService::login()**
- Add try-catch blocks to identify exact failure point
- Verify all relationships load properly
- Check token creation logic

**Step 3: Verify Sanctum Setup**
```php
// In tests/TestCase.php or bootstrap, ensure:
use Laravel\Sanctum\Sanctum;

Sanctum::usePersonalAccessTokenModel(ApiToken::class);
```

**Step 4: Add Logging**
```php
// In ApiAuthService::login()
\Log::info('API Login attempt', [
    'credential' => $credential,
    'device_id' => $deviceId ?? 'none',
]);

try {
    // existing code
} catch (\Exception $e) {
    \Log::error('API Login failed', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
    ]);
    throw $e;
}
```

**Step 5: Configuration File**
Create `config/synapps-auth.php` if missing:
```php
return [
    'api' => [
        'enabled' => true,
        'tokens' => [
            'access_token_lifetime' => 24, // hours
            'refresh_token_lifetime' => 30, // days
            'temp_token_lifetime' => 10, // minutes
            'revoke_old_tokens_on_login' => false,
        ],
        'rate_limiting' => [
            'login_attempts' => 5,
            'login_decay_minutes' => 1,
            'api_requests' => 60,
            'api_decay_minutes' => 1,
        ],
    ],
];
```

---

### 🔴 CRITICAL Priority 2: Sanctum Token Authentication

**Impact**: Blocks 19+ tests (40% of remaining failures)

#### Tests Affected (19 failures)
- `tests/Feature/Api/DeviceManagementTest.php` (9 tests)
- `tests/Feature/Api/PermissionTest.php` (10 tests)

#### Symptoms
- All protected endpoints return 401 Unauthorized
- Tests create tokens but Sanctum doesn't recognize them
- `auth:sanctum` middleware fails

#### Files to Investigate
- `src/Http/Middleware/Api/Authenticate.php`
- `src/Http/Middleware/Api/CheckTokenExpiry.php`
- `database/factories/ApiTokenFactory.php`
- `src/Models/ApiToken.php`

#### Possible Causes

1. **Token Hash Mismatch**
   - Factory creates plain token but doesn't return it
   - Tests need plain token to authenticate
   - Sanctum compares SHA-256 hash

2. **Missing Bearer Token in Tests**
   ```php
   // Tests might be missing:
   ->withHeader('Authorization', 'Bearer ' . $plainToken)
   ```

3. **Sanctum Guard Not Configured**
   ```php
   // config/auth.php might need:
   'guards' => [
       'api' => [
           'driver' => 'sanctum',
           'provider' => 'users',
       ],
   ],
   ```

4. **ApiToken Model Not Bound**
   - Sanctum might not know about custom ApiToken model
   - Need to explicitly bind in service provider

#### Solution Steps

**Step 1: Fix ApiTokenFactory**

Current factory issue: It creates hashed token but tests need plain token.

```php
// database/factories/ApiTokenFactory.php

public function definition(): array
{
    $plainTextToken = Str::random(64);

    return [
        'tokenable_type' => User::class,
        'tokenable_id' => User::factory(),
        'name' => fake()->words(2, true),
        'token' => hash('sha256', $plainTextToken), // Hash for DB
        'type' => ApiToken::TYPE_ACCESS,
        'abilities' => null,
        'device_id' => null,
        'last_used_at' => null,
        'expires_at' => now()->addHours(24),

        // CRITICAL: Store plain token in attribute for tests
        'plain_text_token' => $plainTextToken,
    ];
}

public function configure()
{
    return $this->afterCreating(function (ApiToken $token) {
        // Store plain token temporarily for tests to use
        $token->plain_text_token = $this->faker->randomElement(
            array_filter((array) $this->definition(), fn($k) => $k === 'plain_text_token')
        );
    });
}
```

**Step 2: Update ApiToken Model**

```php
// src/Models/ApiToken.php

protected $appends = ['plain_text_token'];

public $plain_text_token; // Temporary storage for tests

protected $fillable = [
    'tokenable_type',
    'tokenable_id',
    'name',
    'token',
    'type',
    'abilities',
    'device_id',
    'last_used_at',
    'expires_at',
];
```

**Step 3: Bind Sanctum Model in Service Provider**

```php
// src/SynAuthServiceProvider.php

use Laravel\Sanctum\Sanctum;
use VmEngine\SynAuth\Models\ApiToken;

public function register(): void
{
    // ... existing code

    // Bind Sanctum to use ApiToken model
    Sanctum::usePersonalAccessTokenModel(ApiToken::class);
}
```

**Step 4: Update Tests to Use Plain Token**

```php
// tests/Feature/Api/AuthTest.php

test('accessing protected endpoint with token succeeds', function () {
    $user = User::factory()->create();

    // Create token
    $token = ApiToken::factory()
        ->access()
        ->forUser($user)
        ->create();

    // Use plain token (not hashed)
    $response = $this->getJson('/api/v1/auth/me', [
        'Authorization' => 'Bearer ' . $token->plain_text_token,
    ]);

    $response->assertSuccessful();
});
```

**Alternative: Use Sanctum's createToken() Method**

```php
// In tests, instead of factory:
$user = User::factory()->create();
$token = $user->createToken('test-token')->plainTextToken;

$response = $this->getJson('/api/v1/auth/me', [
    'Authorization' => 'Bearer ' . $token,
]);
```

---

### 🟡 MEDIUM Priority 3: Token Management Logic

**Impact**: 7 tests

#### Tests Affected
- `tests/Feature/Api/TokenManagementTest.php` (7 failures)
  - ❌ expired token cannot be used for authentication
  - ❌ last_used_at updates on token usage
  - ❌ refresh token rotation when enabled
  - ❌ old refresh token is invalidated after rotation
  - ❌ user can have multiple access tokens from different devices
  - ❌ revoking one device does not affect other devices
  - ✅ token scopes work correctly (FIXED)

#### Symptoms
- `last_used_at` remains null
- Token rotation not working
- Old tokens not invalidated

#### Files to Investigate
- `src/Http/Middleware/Api/CheckTokenExpiry.php`
- `src/Services/ApiAuthService.php` (refresh method)
- `src/Models/ApiToken.php` (touchLastUsed method)

#### Possible Causes

1. **Middleware Not Updating last_used_at**
   ```php
   // Check CheckTokenExpiry middleware
   $token->touchLastUsed(); // Is this being called?
   ```

2. **Token Rotation Logic Missing**
   ```php
   // In ApiAuthService::refresh()
   if (config('synapps.auth.api.tokens.revoke_old_tokens_on_login')) {
       $oldToken->delete(); // Old token should be deleted
   }
   ```

3. **Transaction Issues**
   - Token updates might not be committed
   - Need to refresh model after update

#### Solution Steps

**Step 1: Fix CheckTokenExpiry Middleware**

```php
// src/Http/Middleware/Api/CheckTokenExpiry.php

public function handle($request, Closure $next)
{
    $token = $request->user()->currentAccessToken();

    if ($token && $token->isExpired()) {
        return response()->json([
            'success' => false,
            'message' => 'Token has expired',
        ], 401);
    }

    // Update last_used_at
    if ($token) {
        $token->forceFill(['last_used_at' => now()])->save();
    }

    return $next($request);
}
```

**Step 2: Fix Token Rotation in ApiAuthService**

```php
// src/Services/ApiAuthService.php

public function refresh(string $refreshToken, ?string $deviceId = null): array
{
    // Find refresh token
    $hashedToken = hash('sha256', $refreshToken);
    $token = ApiToken::where('token', $hashedToken)
        ->where('type', ApiToken::TYPE_REFRESH)
        ->first();

    if (!$token || $token->isExpired()) {
        throw new \Exception('Invalid or expired refresh token');
    }

    $user = $token->tokenable;

    // Create new tokens
    $newTokens = $this->createTokens($user, $deviceId);

    // Revoke old refresh token if rotation enabled
    if (config('synapps.auth.api.tokens.rotate_refresh_tokens', true)) {
        $token->delete();
    }

    return $newTokens;
}
```

---

### 🟡 MEDIUM Priority 4: Rate Limiting Tests

**Impact**: 3 tests

#### Tests Affected
- `tests/Feature/Api/RateLimitingTest.php` (3 failures)

#### Symptoms
- Dependent on Priority 1 (API auth must work first)
- Can't test rate limits if login fails

#### Solution
Fix Priority 1 first, then rate limiting tests should pass automatically.

---

### 🟢 LOW Priority 5: Unit Test - Api2faSession Timestamp

**Impact**: 1 test

#### Test Affected
- `tests/Unit/Api2faSessionTest.php::session has created_at timestamp`

#### Symptom
```php
expect($session->created_at)->not->toBeNull(); // Fails
```

#### Files to Investigate
- `database/factories/Api2faSessionFactory.php`
- `src/Models/Api2faSession.php`

#### Possible Cause

Factory not setting timestamps, or model doesn't have `$timestamps = true`.

#### Solution Steps

**Step 1: Check Model**

```php
// src/Models/Api2faSession.php

class Api2faSession extends Model
{
    public $timestamps = true; // Ensure this is set

    // Or use timestamps() method for Laravel 12
    protected function timestamps(): bool
    {
        return true;
    }
}
```

**Step 2: Fix Factory**

```php
// database/factories/Api2faSessionFactory.php

public function definition(): array
{
    return [
        'user_id' => User::factory(),
        'temp_token' => hash('sha256', Str::random(64)),
        'otp_code' => str_pad((string) fake()->numberBetween(0, 999999), 6, '0', STR_PAD_LEFT),
        'otp_expires_at' => now()->addMinutes(10),
        'ip_address' => fake()->ipv4(),
        'user_agent' => fake()->userAgent(),
        'device_name' => fake()->words(2, true),
        'device_id' => Str::random(64),
        'created_at' => now(), // Explicitly set
        'updated_at' => now(), // Explicitly set
    ];
}
```

---

## Testing Checklist

### Before Starting Fixes

- [ ] Read all 5 priority sections above
- [ ] Run full test suite to get baseline: `./vendor/bin/pest packages/synapps-auth/tests`
- [ ] Check current pass rate (should be ~315/365)

### Priority 1: API Auth 500 Errors

- [ ] Run single test with verbose output to see exception
- [ ] Check if `config/synapps-auth.php` exists and has `api.*` config
- [ ] Verify Sanctum is bound to ApiToken model in service provider
- [ ] Add logging to ApiAuthService::login() method
- [ ] Test token creation manually in tinker
- [ ] Check all relationships load (user, roles, permissions)
- [ ] Verify device tracking doesn't throw exception
- [ ] Test 2FA session creation
- [ ] Run AuthTest.php suite: `./vendor/bin/pest packages/synapps-auth/tests/Feature/Api/AuthTest.php`
- [ ] Expect: 18/18 tests passing

### Priority 2: Sanctum Token Auth

- [ ] Bind Sanctum model in service provider
- [ ] Update ApiTokenFactory to store plain token
- [ ] Update tests to use plain token in Authorization header
- [ ] OR: Update tests to use `$user->createToken()` instead of factory
- [ ] Test token creation and validation in tinker
- [ ] Run DeviceManagementTest.php: `./vendor/bin/pest packages/synapps-auth/tests/Feature/Api/DeviceManagementTest.php`
- [ ] Run PermissionTest.php: `./vendor/bin/pest packages/synapps-auth/tests/Feature/Api/PermissionTest.php`
- [ ] Expect: 19/19 tests passing

### Priority 3: Token Management

- [ ] Fix CheckTokenExpiry middleware to update last_used_at
- [ ] Implement token rotation in refresh() method
- [ ] Add configuration for rotation behavior
- [ ] Test refresh token flow manually
- [ ] Run TokenManagementTest.php: `./vendor/bin/pest packages/synapps-auth/tests/Feature/Api/TokenManagementTest.php`
- [ ] Expect: 13/13 tests passing

### Priority 4: Rate Limiting

- [ ] Verify Priority 1 is fixed (login must work)
- [ ] Run RateLimitingTest.php: `./vendor/bin/pest packages/synapps-auth/tests/Feature/Api/RateLimitingTest.php`
- [ ] Expect: 14/14 tests passing

### Priority 5: Unit Test

- [ ] Set `public $timestamps = true` in Api2faSession model
- [ ] OR: Add timestamps explicitly in factory
- [ ] Run Api2faSessionTest.php: `./vendor/bin/pest packages/synapps-auth/tests/Unit/Api2faSessionTest.php`
- [ ] Expect: 25/25 tests passing

### Final Verification

- [ ] Run full test suite: `./vendor/bin/pest packages/synapps-auth/tests`
- [ ] Expect: **362/365 tests passing** (99.2%)
- [ ] Check for no regression in previously passing tests
- [ ] Run code formatter: `./vendor/bin/pint`
- [ ] Update `docs/API_AUTHENTICATION.md` with completion status

---

## Quick Reference Commands

```bash
# Run all tests with summary
./vendor/bin/pest packages/synapps-auth/tests --compact

# Run specific test file
./vendor/bin/pest packages/synapps-auth/tests/Feature/Api/AuthTest.php

# Run single test with full output
./vendor/bin/pest packages/synapps-auth/tests/Feature/Api/AuthTest.php --filter="login without 2FA" -v

# Run tests and stop on first failure
./vendor/bin/pest packages/synapps-auth/tests --stop-on-failure

# Run with coverage
./vendor/bin/pest packages/synapps-auth/tests --coverage

# Clear all caches before testing
php artisan config:clear && php artisan route:clear && php artisan cache:clear
```

---

## Configuration Files Needed

### `config/synapps-auth.php` (or merged in synapps.php)

```php
return [
    'api' => [
        'enabled' => true,
        'tokens' => [
            'access_token_lifetime' => 24, // hours
            'refresh_token_lifetime' => 30, // days
            'temp_token_lifetime' => 10, // minutes
            'revoke_old_tokens_on_login' => false,
            'rotate_refresh_tokens' => true,
        ],
        'rate_limiting' => [
            'login_attempts' => 5,
            'login_decay_minutes' => 1,
            'api_requests' => 60,
            'api_decay_minutes' => 1,
        ],
    ],
];
```

### `config/auth.php` - Sanctum Guard

```php
'guards' => [
    'web' => [
        'driver' => 'session',
        'provider' => 'users',
    ],
    'api' => [
        'driver' => 'sanctum',
        'provider' => 'users',
    ],
],
```

---

## Expected Outcome

After completing all fixes:

| Priority | Tests Fixed | Pass Rate |
|----------|-------------|-----------|
| Start | 0 | 86.3% (315/365) |
| Priority 1 | +18 | 91.2% (333/365) |
| Priority 2 | +19 | 96.4% (352/365) |
| Priority 3 | +7 | 98.4% (359/365) |
| Priority 4 | +3 | 99.2% (362/365) |
| Priority 5 | +1 | **99.5% (363/365)** |

**Final Target**: 363/365 passing, 0 failed, 2 skipped (intentional)

---

## Notes

- The 3 skipped tests are intentional (browser-specific or integration tests)
- Focus on Priority 1 and 2 first - they unlock 37 tests (79% of failures)
- All fixes are isolated and can be done independently within each priority
- Test after each fix to avoid regression
- Use git commits between each priority level for easy rollback

---

**Last Updated**: 2026-01-01
**Created By**: Claude Code
**Status**: Ready for implementation
