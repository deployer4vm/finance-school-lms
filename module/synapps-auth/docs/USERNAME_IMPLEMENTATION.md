# Username-Based Authentication Implementation

**Status:** In Progress
**Started:** 2025-12-14
**Target Version:** v1.2.0

## Overview

Add configurable username-based authentication to synapps-auth package with three modes:
- **email** (default) - Email-only login
- **username** - Username-only login
- **both** - Accept either email OR username

## User Requirements

1. **Configurable via auth.json** - Default is email, can be changed to username or both
2. **Username required** when mode is 'username' or 'both'
3. **Validation rules:**
   - Unique (case-insensitive)
   - Alphanumeric + underscore/dash only
   - Minimum 3-4 characters
   - Case-insensitive matching (store lowercase)

## Configuration Structure

```json
{
  "login_credential": "email",  // "email", "username", or "both"
  "username": {
    "min_length": 3,
    "max_length": 20,
    "pattern": "^[a-zA-Z0-9_-]+$",
    "case_sensitive": false
  }
}
```

## Smart Detection Logic (for 'both' mode)

- If credential contains '@' → treat as email
- Otherwise → treat as username
- Case-insensitive username matching

---

## Implementation Checklist

### Phase 1: Database Schema ✅

- [ ] **Create Migration:** `database/migrations/2025_12_14_000000_add_username_to_users_table.php`
  - [ ] Add `username` column (nullable, unique, after email)
  - [ ] Add index on username
  - [ ] Test migration up/down

**Key decisions:**
- Nullable for backward compatibility
- Unique constraint at database level
- Case-insensitive handled via application logic

---

### Phase 2: Configuration System

- [ ] **Update:** `src/Console/Commands/SynAuthInstall.php`
  - [ ] Add login credential type prompt (email/username/both)
  - [ ] Add username min/max length prompts (conditional)
  - [ ] Generate config with username settings
  - [ ] Test installer command

- [ ] **Create:** `src/Console/Commands/SynAuthConfig.php`
  - [ ] Implement command signature `synauth:config`
  - [ ] Read current `synapps/config/auth.json`
  - [ ] Implement interactive mode (prompts with current values as defaults)
  - [ ] Implement `--no-prompts` flag (auto-update missing keys only)
  - [ ] Validate and write updated configuration
  - [ ] Register command in ServiceProvider
  - [ ] Test both modes (interactive and --no-prompts)

**Command behavior:**
```php
// Interactive mode
php artisan synauth:config

// Auto-update mode (only missing keys)
php artisan synauth:config --no-prompts
```

---

### Phase 3: Validation Rules

- [ ] **Create:** `src/Rules/UsernameRule.php`
  - [ ] Implement Validation Rule interface
  - [ ] Check length (min/max from config)
  - [ ] Check pattern (alphanumeric + underscore/dash)
  - [ ] Add clear error messages
  - [ ] Make configuration-driven
  - [ ] Write unit tests

---

### Phase 4: User Model Updates

- [ ] **Update:** `src/Models/User.php`
  - [ ] Add `'username'` to `$fillable` array
  - [ ] Add mutator `setUsernameAttribute()` (store lowercase)
  - [ ] Add scope `scopeByUsername()` (case-insensitive lookup)
  - [ ] Update factory to include username
  - [ ] Test model changes

**Code to add:**
```php
// Mutator
public function setUsernameAttribute(?string $value): void
{
    $this->attributes['username'] = $value ? strtolower($value) : null;
}

// Scope
public function scopeByUsername($query, string $username)
{
    return $query->whereRaw('LOWER(username) = ?', [strtolower($username)]);
}
```

---

### Phase 5: Authentication Service

- [ ] **Update:** `src/Services/AuthService.php`
  - [ ] Rename parameter: `login(string $credential, ...)` (was `$email`)
  - [ ] Add method `findUserByCredential(string $credential): ?User`
  - [ ] Add method `findUserByEmailOrUsername(string $credential): ?User`
  - [ ] Update `register()` method (check username uniqueness, add to user data)
  - [ ] Update password reset methods (use `findUserByCredential()`)
  - [ ] Update all method calls throughout codebase
  - [ ] Write feature tests for all three modes

**Key methods:**
```php
protected function findUserByCredential(string $credential): ?User
{
    $mode = config('synapps.auth.login_credential', 'email');
    switch ($mode) {
        case 'email': return User::where('email', $credential)->first();
        case 'username': return User::byUsername($credential)->first();
        case 'both': return $this->findUserByEmailOrUsername($credential);
        default: return User::where('email', $credential)->first();
    }
}

protected function findUserByEmailOrUsername(string $credential): ?User
{
    if (str_contains($credential, '@')) {
        return User::where('email', $credential)->first();
    }
    return User::byUsername($credential)->first()
        ?? User::where('email', $credential)->first();
}
```

---

### Phase 6: Login Form (Livewire)

- [ ] **Update:** `src/Livewire/Login.php`
  - [ ] Rename property: `public string $credential = '';` (was `$email`)
  - [ ] Add method `getCredentialValidationRules(string $mode): array`
  - [ ] Update validation to use mode-specific rules
  - [ ] Pass credential to AuthService
  - [ ] Test component

- [ ] **Update:** `resources/views/livewire/login.blade.php`
  - [ ] Add dynamic label based on config
  - [ ] Change icon (envelope for email, user for username)
  - [ ] Set input type dynamically (email vs text)
  - [ ] Add dynamic placeholder
  - [ ] Test all three modes

**Validation rules:**
```php
protected function getCredentialValidationRules(string $mode): array
{
    switch ($mode) {
        case 'email': return ['required', 'string', 'email', 'max:255'];
        case 'username': return ['required', 'string', 'max:255'];
        case 'both': return ['required', 'string', 'max:255'];
        default: return ['required', 'string', 'email', 'max:255'];
    }
}
```

---

### Phase 7: Registration Form

- [ ] **Update:** `src/Livewire/Register.php`
  - [ ] Add property: `public string $username = '';`
  - [ ] Add conditional validation (username required for username/both modes)
  - [ ] Add username to registration data
  - [ ] Test component

- [ ] **Update:** `resources/views/livewire/register.blade.php`
  - [ ] Add conditional username field
  - [ ] Add field hint (3-20 characters, etc.)
  - [ ] Style username field
  - [ ] Test all three modes

**Conditional field:**
```blade
@if(in_array(config('synapps.auth.login_credential'), ['username', 'both']))
    <div class="form-box {{ config('synapps.auth.login_credential') === 'username' ? 'required' : '' }}">
        <label>Username</label>
        <input wire:model="username" ... />
        <p class="hint">3-20 characters, letters/numbers/underscore/dash only</p>
    </div>
@endif
```

---

### Phase 8: Password Reset

- [ ] **Update:** `src/Livewire/ForgotPassword.php`
  - [ ] Rename property: `public string $credential = '';`
  - [ ] Update validation based on mode
  - [ ] Pass credential to AuthService
  - [ ] Test component

- [ ] **Update:** `resources/views/livewire/forgot-password.blade.php`
  - [ ] Add dynamic credential field (similar to login)
  - [ ] Test all three modes

---

### Phase 9: Profile Management

- [ ] **Update:** `src/Services/UserService.php`
  - [ ] Update `create()` - include username in user creation
  - [ ] Update `updateProfile()` - validate username uniqueness, handle updates
  - [ ] Test service methods

- [ ] **Update:** `src/Livewire/Profile/EditProfile.php`
  - [ ] Add username property
  - [ ] Add conditional validation
  - [ ] Handle username updates
  - [ ] Test component

- [ ] **Update:** `resources/views/livewire/profile/edit-profile.blade.php`
  - [ ] Add conditional username field
  - [ ] Style username field
  - [ ] Test profile update

---

### Phase 10: Backend User Management

- [ ] **Update:** `src/Livewire/Backend/UserList.php`
  - [ ] Add username to search query
  - [ ] Test search functionality

- [ ] **Update:** `src/Livewire/Backend/UserForm.php`
  - [ ] Add username property
  - [ ] Add conditional validation
  - [ ] Include username in create/update
  - [ ] Test component

- [ ] **Update:** `resources/views/livewire/backend/user-list.blade.php`
  - [ ] Add username column to table
  - [ ] Add username to search hint
  - [ ] Test list view

- [ ] **Update:** `resources/views/livewire/backend/user-form.blade.php`
  - [ ] Add username field
  - [ ] Add conditional required indicator
  - [ ] Style field
  - [ ] Test form

---

### Phase 11: Translations

- [ ] **Update:** `lang/en/auth.php`
  - [ ] Add `credential_email` translation
  - [ ] Add `credential_username` translation
  - [ ] Add `credential_both` translation
  - [ ] Add placeholder translations
  - [ ] Add username-related error messages

- [ ] **Update:** `lang/en/profile.php`
  - [ ] Add username field label
  - [ ] Add username validation messages
  - [ ] Add username update success message

- [ ] **Update:** `lang/en/users.php`
  - [ ] Add username column header
  - [ ] Add username field label
  - [ ] Add username hints and help text

**Translation keys:**
```php
'credential_email' => 'Email',
'credential_username' => 'Username',
'credential_both' => 'Email or Username',
'credential_placeholder_email' => 'Enter your email',
'credential_placeholder_username' => 'Enter your username',
'credential_placeholder_both' => 'Enter your email or username',
```

---

### Phase 12: Database Seeders

- [ ] **Update:** `database/factories/UserFactory.php`
  - [ ] Add `'username' => fake()->unique()->userName()`
  - [ ] Test factory

- [ ] **Update:** `database/seeders/SynAuthSeeder.php`
  - [ ] Add username to dev user: `'username' => 'developer'`
  - [ ] Test seeder

---

### Phase 13: Documentation

- [ ] **Update:** `README.md`
  - [ ] Add "Username-Based Authentication" section
  - [ ] Explain three modes (email/username/both)
  - [ ] Document configuration options
  - [ ] Add migration path for existing installations

- [ ] **Update:** `docs/USAGE.md`
  - [ ] Add configuration examples
  - [ ] Add examples for creating users with usernames
  - [ ] Add programmatic login examples
  - [ ] Document smart detection logic

- [ ] **Update:** `docs/API.md`
  - [ ] Update `AuthService::login()` documentation
  - [ ] Document `User::byUsername()` scope
  - [ ] Document `UsernameRule` validation rule
  - [ ] Add code examples

---

## Critical Files (Priority Order)

1. ✅ `database/migrations/2025_12_14_000000_add_username_to_users_table.php` (CREATE)
2. ⏳ `src/Models/User.php` (MODIFY)
3. ⏳ `src/Services/AuthService.php` (MODIFY)
4. ⏳ `src/Rules/UsernameRule.php` (CREATE)
5. ⏳ `src/Console/Commands/SynAuthInstall.php` (MODIFY)
6. ⏳ `src/Console/Commands/SynAuthConfig.php` (CREATE)
7. ⏳ `src/Livewire/Login.php` (MODIFY)
8. ⏳ `resources/views/livewire/login.blade.php` (MODIFY)
9. ⏳ `src/Livewire/Register.php` (MODIFY)
10. ⏳ `resources/views/livewire/register.blade.php` (MODIFY)
11. ⏳ `lang/en/auth.php` (MODIFY)

**Legend:**
- ✅ Completed
- ⏳ In Progress
- ❌ Blocked
- 🔄 Needs Review

---

## Backward Compatibility Strategy

**Existing Users:**
- Username field is nullable
- Users without username can still login with email (if mode is 'both')
- No breaking changes for email-only mode

**Migration Path:**
1. Run migration (adds nullable username column)
2. Run `php artisan synauth:config` to update config
3. Existing users:
   - Mode 'email': No change needed
   - Mode 'both': Can optionally add username
   - Mode 'username': Need to populate usernames (separate migration script)

---

## Testing Strategy

### Manual Testing Checklist

- [ ] **Email mode:**
  - [ ] Login with email works
  - [ ] Username field not shown in forms
  - [ ] Registration doesn't require username

- [ ] **Username mode:**
  - [ ] Login with username works
  - [ ] Username required in registration
  - [ ] Cannot login with email

- [ ] **Both mode:**
  - [ ] Login with email works
  - [ ] Login with username works
  - [ ] Smart detection (@) works correctly
  - [ ] Registration shows username field (optional)

- [ ] **General:**
  - [ ] Case-insensitive matching works
  - [ ] Uniqueness validation works
  - [ ] Password reset works with all modes
  - [ ] Profile update works
  - [ ] Backend user management works

### Automated Tests

- [ ] Feature tests for all three modes
- [ ] Unit tests for `UsernameRule`
- [ ] Browser tests for form behavior
- [ ] Test smart detection logic
- [ ] Test case-insensitive matching

---

## Potential Pitfalls & Solutions

1. **Case sensitivity:** ✅ Solved by storing lowercase + LOWER() queries
2. **Unique constraint:** ✅ Database-level enforcement + application validation
3. **Smart detection:** ✅ '@' symbol detection for email/username distinction
4. **Backward compat:** ✅ Nullable field + default email mode
5. **Password reset:** ✅ Uses `findUserByCredential()` to support both

---

## Implementation Notes

**Date:** [To be filled during implementation]
**Developer:** [Your name]
**Issues Encountered:** [Document any issues here]
**Decisions Made:** [Document key decisions here]

---

## Progress Summary

**Total Tasks:** 94
**Completed:** 0
**In Progress:** 0
**Remaining:** 94
**Progress:** 0%

---

**Last Updated:** 2025-12-14
**Next Review:** After Phase 1 completion
