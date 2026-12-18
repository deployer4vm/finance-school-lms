# TOTP Authenticator Implementation Checklist

> **Goal:** Add TOTP (Google Authenticator, Authy, etc.) support alongside existing email OTP system

## 📋 Overview

**Requirements:**
- ✅ Both email OTP and TOTP work simultaneously
- ✅ TOTP takes priority when activated
- ✅ Users get backup codes automatically
- ✅ TOTP encouraged (not mandatory) for dev role

**Configuration:**
- Dependencies in `module.json`
- Config in `synapps/config/auth.json`
- Install command prompts for TOTP settings

---

## Phase 1: Foundation

### 1.1 Dependencies
- [ ] Add `pragmarx/google2fa: ^8.0` to `module.json`
- [ ] Add `bacon/bacon-qr-code: ^2.0` to `module.json`
- [ ] Run `composer install` in main project

**File:** `module.json` (line 23-27)

### 1.2 Database Migration
- [ ] Create migration: `2026_01_01_000001_add_totp_fields_to_users_table.php`
- [ ] Add `totp_secret` (text, nullable, encrypted)
- [ ] Add `totp_enabled` (boolean, default: false, indexed)
- [ ] Add `totp_activated_at` (timestamp, nullable)
- [ ] Add `totp_backup_codes` (json, nullable)
- [ ] Add `totp_backup_codes_used` (json, nullable)
- [ ] Run migration

**File:** `database/migrations/2026_01_01_000001_add_totp_fields_to_users_table.php`

### 1.3 User Model Updates
- [ ] Add TOTP fields to `$fillable`
- [ ] Add `totp_secret`, `totp_backup_codes` to `$hidden`
- [ ] Add casts: `totp_enabled` (boolean), `totp_activated_at` (datetime), backup codes (array)
- [ ] Add `hasTotpEnabled(): bool` method
- [ ] Add `hasEmailOtpEnabled(): bool` method
- [ ] Add `has2FAEnabled(): bool` method
- [ ] Add `get2FAMethod(): string` method
- [ ] Add `getAvailableBackupCodesCount(): int` method
- [ ] Add `disableTotp(): void` method

**File:** `src/Models/User.php`

### 1.4 Install Command Updates
- [ ] Add email OTP prompt (after line 81)
- [ ] Add TOTP prompt
- [ ] Add TOTP issuer prompt
- [ ] Add backup codes count prompt
- [x] Update `$authConfig` array with new `two_factor` section
- [x] Add `email_otp` to features
- [x] Add `totp` to features
- [x] Rename `require_otp_for_dev` to `require_2fa_for_dev`

**File:** `src/Console/Commands/SynAuthInstall.php`

---

## Phase 2: Service Layer

### 2.1 TwoFactorService - Constructor
- [ ] Add Google2FA dependency to constructor
- [ ] Import required classes (Crypt, Google2FA, QR code classes)

**File:** `src/Services/TwoFactorService.php`

### 2.2 TwoFactorService - TOTP Setup
- [ ] Add `generateTotpSecret(User $user): array` method
  - [ ] Check config for TOTP enabled
  - [ ] Generate secret with Google2FA
  - [ ] Create QR code (SVG, 400x400)
  - [ ] Get issuer from config
  - [ ] Encrypt and store secret
  - [ ] Log activity: 'totp_setup_initiated'

### 2.3 TwoFactorService - TOTP Activation
- [ ] Add `verifyAndActivateTotp(User $user, string $code): array` method
  - [ ] Decrypt TOTP secret
  - [ ] Get window from config
  - [ ] Verify code with Google2FA
  - [ ] Generate backup codes (from config count/length)
  - [ ] Hash backup codes with bcrypt
  - [ ] Update user: totp_enabled=true
  - [ ] Store hashed backup codes
  - [ ] Log activity: 'totp_enabled'
  - [ ] Return unhashed backup codes

### 2.4 TwoFactorService - Unified Verification
- [ ] Add `verifyUserTwoFactor(User $user, string $code): bool` method
  - [ ] Priority 1: Check if TOTP enabled
    - [ ] If code has hyphen → verify as backup code
    - [ ] Else → verify as TOTP code
    - [ ] Fallback to backup code
  - [ ] Priority 2: Check if email OTP enabled
    - [ ] Verify against two_factor_secret
    - [ ] Check expiry
    - [ ] Clear OTP on success
    - [ ] Fallback to backup codes

### 2.5 TwoFactorService - Backup Codes
- [ ] Add `verifyBackupCode(User $user, string $code): bool` (protected)
  - [ ] Check against hashed codes
  - [ ] Mark code as used
  - [ ] Log activity: 'backup_code_used'
- [ ] Add `generateBackupCodes(): array` (protected)
  - [ ] Get count from config
  - [ ] Get length from config
  - [ ] Format: XXXX-XXXX (uppercase)

### 2.6 TwoFactorService - Management
- [ ] Add `disableTotp(User $user, string $verificationCode): array` method
  - [ ] Verify code
  - [ ] Call user.disableTotp()
  - [ ] Log activity: 'totp_disabled'
- [ ] Add `regenerateBackupCodes(User $user, string $verificationCode): array` method
  - [ ] Verify code
  - [ ] Generate new codes
  - [ ] Hash and store
  - [ ] Reset used codes array
  - [ ] Log activity: 'backup_codes_regenerated'

**File:** `src/Services/TwoFactorService.php`

### 2.7 AuthService - Login Flow
- [ ] Update `login()` method (lines 103-130)
  - [ ] Rename config key to `require_2fa_for_dev`
  - [ ] Use `$user->has2FAEnabled()`
  - [ ] Get 2FA method with `$user->get2FAMethod()`
  - [ ] For email OTP: generate and send code (use new config path)
  - [ ] For TOTP: log activity, skip email
  - [ ] Return `two_factor_method` in response

**File:** `src/Services/AuthService.php`

### 2.8 AuthService - Verification Flow
- [ ] Update `verify2FA()` method (lines 182-243)
  - [ ] Replace manual verification
  - [ ] Use TwoFactorService->verifyUserTwoFactor()
  - [ ] Record failed attempt on failure
  - [ ] Call handleSuccessfulLogin on success

**File:** `src/Services/AuthService.php`

---

## Phase 3: UI Components

### 3.1 Security Component - Properties
- [ ] Add `totpSetupStep` (string)
- [ ] Add `totpSecret` (string)
- [ ] Add `totpQrCode` (string)
- [ ] Add `totpVerificationCode` (string)
- [ ] Add `totpBackupCodes` (array)
- [ ] Add `totpEnabled` (bool)
- [ ] Add `availableBackupCodes` (int)
- [ ] Add `totpDisableCode` (string)
- [ ] Add `regenerateBackupCodesCode` (string)
- [ ] Add `showBackupCodesModal` (bool)

**File:** `src/Livewire/Profile/Security.php`

### 3.2 Security Component - Mount
- [ ] Update `mount()` to set `totpEnabled`
- [ ] Update `mount()` to set `availableBackupCodes`

**File:** `src/Livewire/Profile/Security.php`

### 3.3 Security Component - TOTP Setup Methods
- [ ] Add `startTotpSetup(TwoFactorService $service)` method
  - [ ] Call generateTotpSecret
  - [ ] Store secret and QR code
  - [ ] Set setup step to 'qr'
  - [ ] Dispatch open modal
- [ ] Add `proceedToVerifyTotp()` method
  - [ ] Set setup step to 'verify'
- [ ] Add `completeTotpSetup(TwoFactorService $service)` method
  - [ ] Validate verification code (6 digits)
  - [ ] Call verifyAndActivateTotp
  - [ ] Store backup codes
  - [ ] Set setup step to 'complete'
  - [ ] Update totpEnabled flag
- [ ] Add `finishTotpSetup()` method
  - [ ] Reset setup properties
  - [ ] Dispatch close modal

**File:** `src/Livewire/Profile/Security.php`

### 3.4 Security Component - TOTP Management Methods
- [ ] Add `showDisableTotpModal()` method
- [ ] Add `disableTotp(TwoFactorService $service)` method
  - [ ] Validate disable code
  - [ ] Call service disableTotp
  - [ ] Update UI state
  - [ ] Dispatch close modal
- [ ] Add `showRegenerateBackupCodesModal()` method
- [ ] Add `regenerateBackupCodes(TwoFactorService $service)` method
  - [ ] Validate code
  - [ ] Call service regenerateBackupCodes
  - [ ] Show backup codes
  - [ ] Update count
- [ ] Add `closeBackupCodesDisplay()` method

**File:** `src/Livewire/Profile/Security.php`

### 3.5 Login Component - Properties & Methods
- [ ] Add `twoFactorMethod` (string) property
- [ ] Add `showBackupCodeInput` (bool) property
- [ ] Update `login()` method to set `twoFactorMethod`
- [ ] Add `toggleBackupCodeInput()` method

**File:** `src/Livewire/Login.php`

### 3.6 Security Blade View - TOTP Section
- [ ] Add TOTP status card
  - [ ] Status badge (Enabled/Disabled)
  - [ ] Available backup codes count
  - [ ] "Set Up Authenticator" button (if disabled)
  - [ ] "Regenerate Codes" + "Disable" buttons (if enabled)

**File:** `resources/views/livewire/profile/security.blade.php`

### 3.7 Security Blade View - TOTP Modals
- [ ] Add TOTP setup modal (3-step)
  - [ ] Step 1: QR code display + manual entry
  - [ ] Step 2: Verification code input
  - [ ] Step 3: Backup codes display (grid)
- [ ] Add disable TOTP modal
  - [ ] Verification code input
  - [ ] Confirm button
- [ ] Add regenerate backup codes modal
  - [ ] Verification code input
  - [ ] Display new codes after verification

**File:** `resources/views/livewire/profile/security.blade.php`

### 3.8 Login Blade View - 2FA Updates
- [ ] Update 2FA verification section
  - [ ] Show different message based on `twoFactorMethod`
  - [ ] Add "Use backup code" toggle link
  - [ ] Change placeholder based on backup code mode
  - [ ] Update resend button visibility (email OTP only)

**File:** `resources/views/livewire/login.blade.php`

---

## Phase 4: Translations & Testing

### 4.1 Profile Translations
- [ ] Add `totp` array to `lang/en/profile.php`
  - [ ] heading
  - [ ] description
  - [ ] status, enabled, disabled
  - [ ] setup, setup_title, manual_entry, verify
  - [ ] backup_codes_title, backup_codes_warning
  - [ ] disable, regenerate_codes
  - [ ] Success/error messages

**File:** `lang/en/profile.php`

### 4.2 Auth Translations
- [ ] Add `2fa` array to `lang/en/auth.php`
  - [ ] title
  - [ ] totp_description, email_description
  - [ ] code, backup_code, verify
  - [ ] use_backup_code, use_app_code

**File:** `lang/en/auth.php`

### 4.3 Feature Tests
- [ ] Create `TotpAuthenticationTest.php`
- [ ] Test: User can generate TOTP secret
- [ ] Test: User can activate TOTP with valid code
- [ ] Test: User cannot activate with invalid code
- [ ] Test: User can login with TOTP code
- [ ] Test: User can use backup code
- [ ] Test: Backup code only works once
- [ ] Test: TOTP takes priority over email OTP
- [ ] Test: User can regenerate backup codes
- [ ] Test: User can disable TOTP

**File:** `tests/Feature/TotpAuthenticationTest.php`

### 4.4 Browser Tests
- [ ] Create `TotpSetupTest.php`
- [ ] Test: Complete TOTP setup flow (QR → verify → backup codes)
- [ ] Test: Toggle backup code input on login
- [ ] Test: Modal interactions (multi-step)
- [ ] Test: Backup code regeneration UI

**File:** `tests/Browser/TotpSetupTest.php`

### 4.5 Manual Testing
- [ ] Fresh install with TOTP enabled
- [ ] TOTP setup flow (QR code scan)
- [ ] Login with TOTP code
- [ ] Login with backup code
- [ ] Regenerate backup codes
- [ ] Disable TOTP
- [ ] Email OTP still works
- [ ] Dev role 2FA requirement

---

## Phase 5: Documentation

### 5.1 Package Documentation
- [ ] Update README.md with TOTP features
- [ ] Update INSTALLATION.md with TOTP setup
- [ ] Update USAGE.md with TOTP examples
- [ ] Update API.md with new methods

**Files:** `README.md`, `docs/INSTALLATION.md`, `docs/USAGE.md`, `docs/API.md`

### 5.2 Changelog
- [ ] Add TOTP feature to CHANGELOG.md
- [ ] Document breaking changes (config keys)

**File:** `CHANGELOG.md`

---

## ✅ Success Criteria

- [ ] Users can set up TOTP with QR code
- [ ] Users receive 8 backup codes
- [ ] Login with TOTP code works
- [ ] Login with backup code works
- [ ] TOTP takes priority over email OTP
- [ ] Users can disable TOTP
- [ ] Users can regenerate backup codes
- [ ] Dev users can use TOTP (not mandatory)
- [ ] All tests passing
- [ ] Code formatted with Pint
- [ ] Documentation updated

---

## 📝 Critical Files Reference

| Component | File Path |
|-----------|-----------|
| Dependencies | `module.json` |
| Migration | `database/migrations/2026_01_01_000001_add_totp_fields_to_users_table.php` |
| User Model | `src/Models/User.php` |
| TwoFactor Service | `src/Services/TwoFactorService.php` |
| Auth Service | `src/Services/AuthService.php` |
| Security Component | `src/Livewire/Profile/Security.php` |
| Login Component | `src/Livewire/Login.php` |
| Security View | `resources/views/livewire/profile/security.blade.php` |
| Login View | `resources/views/livewire/login.blade.php` |
| Install Command | `src/Console/Commands/SynAuthInstall.php` |
| Profile Translations | `lang/en/profile.php` |
| Auth Translations | `lang/en/auth.php` |

---

## 🔑 Key Design Decisions

**Architecture:**
- Separate TOTP fields (no email OTP conflicts)
- Unified verification method
- Priority: TOTP → Email OTP → Backup Codes

**Security:**
- TOTP secret encrypted (Laravel Crypt)
- Backup codes hashed (bcrypt)
- One-time use enforcement
- ±30s time window (clock drift)

**UX:**
- 3-step setup (QR → Verify → Codes)
- QR + manual entry option
- Clear status indicators
- Toggle backup code input

**Compatibility:**
- Email OTP unchanged
- Can enable TOTP anytime
- Both methods coexist
- TOTP takes priority

---

**Last Updated:** 2026-01-03
**Status:** Ready for Implementation
