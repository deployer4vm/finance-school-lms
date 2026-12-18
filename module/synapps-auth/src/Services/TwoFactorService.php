<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Macroable;
use PragmaRX\Google2FA\Google2FA;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SendOtpCode;

class TwoFactorService
{
    use Macroable;

    public function __construct(
        protected AuthService $authService,
        protected Google2FA $google2fa
    ) {}

    /**
     * Enable two-factor authentication for user.
     *
     * @return array<string, mixed>
     */
    public function enable(User $user): array
    {
        // Check if 2FA feature is enabled in config
        if (! config('synapps.auth.features.two_factor', true)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_not_enabled_system'),
                'error' => '2fa_disabled',
            ];
        }

        // Check if already enabled
        if ($user->two_factor_enabled) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_already_enabled'),
                'error' => '2fa_already_enabled',
            ];
        }

        // Generate verification OTP to confirm email
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpExpiry = config('synapps.auth.security.otp_expiry_minutes', 10);

        // Store OTP for verification
        $user->update([
            'two_factor_secret' => Hash::make($otpCode),
            'two_factor_verified_at' => now()->addMinutes($otpExpiry),
        ]);

        // Send verification code
        try {
            $user->notify(new SendOtpCode($otpCode, $otpExpiry));
        } catch (\Throwable) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.otp_send_failed'),
            ];
        }

        // Log activity
        $this->authService->logActivity(
            $user->id,
            '2fa_enable_requested',
            'Two-factor authentication enable requested',
            '2fa'
        );

        return [
            'success' => true,
            'message' => __('auth::auth.messages.2fa_otp_sent_enable'),
            'requires_verification' => true,
        ];
    }

    /**
     * Verify OTP and complete 2FA enablement.
     *
     * @return array<string, mixed>
     */
    public function verifyAndEnable(User $user, string $code): array
    {
        // Check if OTP exists
        if (empty($user->two_factor_secret)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_no_code'),
                'error' => 'no_code',
            ];
        }

        // Check if OTP expired
        if ($user->two_factor_verified_at && $user->two_factor_verified_at->isPast()) {
            $user->clearOtp();

            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_code_expired'),
                'error' => 'code_expired',
            ];
        }

        // Verify code
        if (! Hash::check($code, $user->two_factor_secret)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_invalid_retry'),
                'error' => 'invalid_code',
            ];
        }

        // Enable 2FA
        $user->update([
            'two_factor_enabled' => true,
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            '2fa_enabled',
            'Two-factor authentication enabled successfully',
            '2fa'
        );

        return [
            'success' => true,
            'message' => __('auth::auth.messages.2fa_enabled'),
        ];
    }

    /**
     * Disable two-factor authentication for user.
     *
     * @return array<string, mixed>
     */
    public function disable(User $user, string $password): array
    {
        // Dev role users cannot disable 2FA if required by config
        if ($user->isDev() && config('synapps.auth.security.require_2fa_for_dev', true)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_required_for_dev'),
                'error' => '2fa_required_for_dev',
            ];
        }

        // Check if 2FA is enabled
        if (! $user->two_factor_enabled) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_not_enabled'),
                'error' => '2fa_not_enabled',
            ];
        }

        // Verify password for security
        if (! Hash::check($password, $user->password)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.invalid_password'),
                'error' => 'invalid_password',
            ];
        }

        // Disable 2FA
        $user->update([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            '2fa_disabled',
            'Two-factor authentication disabled',
            '2fa'
        );

        return [
            'success' => true,
            'message' => __('auth::auth.messages.2fa_disabled'),
        ];
    }

    /**
     * Check if user can enable/disable 2FA.
     */
    public function canManage(User $user): bool
    {
        // 2FA feature must be enabled in config
        if (! config('synapps.auth.features.two_factor', true)) {
            return false;
        }

        return true;
    }

    /**
     * Check if user can disable 2FA.
     */
    public function canDisable(User $user): bool
    {
        // Dev role users cannot disable if required by config
        if ($user->isDev() && config('synapps.auth.security.require_2fa_for_dev', true)) {
            return false;
        }

        return true;
    }

    /**
     * Generate and send OTP to user's email.
     * This is a generic method for password changes, 2FA operations, etc.
     *
     * @return array<string, mixed>
     */
    public function generateAndSendOTP(string $email): array
    {
        // Find user by email
        $user = User::where('email', $email)->first();

        if (! $user) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.user_not_found'),
                'error' => 'user_not_found',
            ];
        }

        // Generate OTP
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpExpiry = config('synapps.auth.security.otp_expiry_minutes', 10);

        // Store OTP temporarily
        $user->update([
            'two_factor_secret' => Hash::make($otpCode),
            'two_factor_verified_at' => now()->addMinutes($otpExpiry),
        ]);

        // Send OTP via email — never a login here (password change, 2FA toggle, OTP-gated actions)
        try {
            $user->notify(new SendOtpCode($otpCode, $otpExpiry, forLogin: false));
        } catch (\Throwable) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.otp_send_failed'),
            ];
        }

        $this->authService->logActivity(
            $user->id,
            'otp.sent',
            "Sent OTP to {$user->email} (expires in {$otpExpiry} minutes)",
            'auth.profile'
        );

        return [
            'success' => true,
            'message' => __('auth::auth.messages.otp_sent'),
        ];
    }

    /**
     * Verify OTP code.
     */
    public function verifyOTP(string $email, string $code): bool
    {
        // Find user by email
        $user = User::where('email', $email)->first();

        if (! $user) {
            return false;
        }

        // Check if OTP exists
        if (empty($user->two_factor_secret)) {
            $this->authService->logActivity(
                $user->id,
                'otp.verify_failed',
                'OTP verification failed: no OTP pending',
                'auth.profile'
            );

            return false;
        }

        // Check if OTP expired
        if ($user->two_factor_verified_at && $user->two_factor_verified_at->isPast()) {
            // Clear expired OTP
            $user->update([
                'two_factor_secret' => null,
                'two_factor_verified_at' => null,
            ]);

            $this->authService->logActivity(
                $user->id,
                'otp.verify_failed',
                'OTP verification failed: code expired',
                'auth.profile'
            );

            return false;
        }

        // Verify code
        if (! Hash::check($code, $user->two_factor_secret)) {
            $this->authService->logActivity(
                $user->id,
                'otp.verify_failed',
                'OTP verification failed: invalid code',
                'auth.profile'
            );

            return false;
        }

        // Clear OTP after successful verification
        $user->update([
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
        ]);

        return true;
    }

    /**
     * Generate TOTP secret and QR code for user.
     *
     * @return array<string, mixed>
     */
    public function generateTotpSecret(User $user): array
    {
        // Check if TOTP feature is enabled in config
        if (! config('synapps.auth.two_factor.totp.enabled', true)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.totp_not_enabled_system'),
                'error' => 'totp_disabled',
            ];
        }

        // Generate secret using Google2FA
        $secret = $this->google2fa->generateSecretKey();

        // Store encrypted secret (not enabled until verified)
        $user->update([
            'totp_secret' => Crypt::encryptString($secret),
            'totp_enabled' => false,
        ]);

        // Get issuer from config
        $issuer = config('synapps.auth.two_factor.totp.issuer', config('app.name'));

        // Generate QR code URL
        $qrCodeUrl = $this->google2fa->getQRCodeUrl($issuer, $user->email, $secret);

        // Generate QR code as SVG
        $renderer = new ImageRenderer(
            new RendererStyle(400),
            new SvgImageBackEnd
        );
        $writer = new Writer($renderer);
        $qrCodeSvg = $writer->writeString($qrCodeUrl);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'totp_setup_initiated',
            'TOTP authenticator setup initiated',
            '2fa'
        );

        return [
            'success' => true,
            'secret' => $secret,
            'qr_code' => $qrCodeSvg,
            'issuer' => $issuer,
            'account' => $user->email,
        ];
    }

    /**
     * Verify TOTP code and activate TOTP for user.
     *
     * @return array<string, mixed>
     */
    public function verifyAndActivateTotp(User $user, string $code): array
    {
        // Check if TOTP secret exists
        if (empty($user->totp_secret)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.totp_no_setup'),
                'error' => 'no_totp_secret',
            ];
        }

        // Decrypt secret
        try {
            $secret = Crypt::decryptString($user->totp_secret);
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.totp_invalid_secret'),
                'error' => 'invalid_secret',
            ];
        }

        // Verify code with time window
        $window = config('synapps.auth.two_factor.totp.window', 1);
        if (! $this->google2fa->verifyKey($secret, $code, $window)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_invalid_retry'),
                'error' => 'invalid_totp_code',
            ];
        }

        // Generate backup codes
        $backupCodes = $this->generateBackupCodes();

        // Hash backup codes for storage
        $hashedBackupCodes = array_map(fn ($code) => Hash::make($code), $backupCodes);

        // Activate TOTP
        $user->update([
            'totp_enabled' => true,
            'totp_activated_at' => now(),
            'totp_backup_codes' => $hashedBackupCodes,
            'totp_backup_codes_used' => [],
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'totp_enabled',
            'TOTP authenticator enabled successfully',
            '2fa'
        );

        return [
            'success' => true,
            'message' => __('auth::auth.messages.totp_enabled'),
            'backup_codes' => $backupCodes, // Return unhashed for user to save
        ];
    }

    /**
     * Verify user's 2FA code (TOTP, Email OTP, or backup code).
     * This is the unified verification method used during login.
     */
    public function verifyUserTwoFactor(User $user, string $code): bool
    {
        // Trim whitespace from code
        $code = trim($code);

        // Priority 1: TOTP (if enabled)
        if ($user->hasTotpEnabled()) {
            // Check if code is a backup code (contains hyphen)
            if (str_contains($code, '-')) {
                return $this->verifyBackupCode($user, $code);
            }

            // Try TOTP verification
            try {
                $secret = Crypt::decryptString($user->totp_secret);
                $window = config('synapps.auth.two_factor.totp.window', 1);

                if ($this->google2fa->verifyKey($secret, $code, $window)) {
                    return true;
                }
            } catch (\Exception $e) {
                // Decryption failed, fall through to backup codes
            }

            // Fallback to backup codes
            return $this->verifyBackupCode($user, $code);
        }

        // Priority 2: Email OTP (check if OTP is set, not just if 2FA is enabled)
        // This handles both: users with 2FA enabled AND dev users who are required to use 2FA
        if (! empty($user->two_factor_secret) && $user->two_factor_verified_at) {

            // Check if OTP has expired
            if ($user->two_factor_verified_at->isPast()) {
                Log::error('2FA Verification Failed: OTP expired', [
                    'user_id' => $user->id,
                    'expiry' => $user->two_factor_verified_at,
                    'now' => now(),
                ]);

                return false;
            }

            // Verify code
            if (Hash::check($code, $user->two_factor_secret)) {
                $user->clearOtp();

                return true;
            }

            // Check backup codes for email OTP users who have them
            if ($user->totp_backup_codes) {
                return $this->verifyBackupCode($user, $code);
            }
        }

        return false;
    }

    /**
     * Verify backup code.
     */
    protected function verifyBackupCode(User $user, string $code): bool
    {
        // Check if user has backup codes
        if (! $user->totp_backup_codes) {
            return false;
        }

        $usedIndices = $user->totp_backup_codes_used ?? [];

        // Check each backup code
        foreach ($user->totp_backup_codes as $index => $hashedCode) {
            // Skip if already used
            if (in_array($index, $usedIndices)) {
                continue;
            }

            // Verify code
            if (Hash::check($code, $hashedCode)) {
                // Mark as used
                $usedIndices[] = $index;
                $user->update(['totp_backup_codes_used' => $usedIndices]);

                // Log activity
                $this->authService->logActivity(
                    $user->id,
                    'backup_code_used',
                    'Backup code used for authentication',
                    '2fa'
                );

                return true;
            }
        }

        return false;
    }

    /**
     * Disable TOTP authentication.
     *
     * @return array<string, mixed>
     */
    public function disableTotp(User $user, string $verificationCode): array
    {
        // Dev users cannot disable TOTP if required by config
        if ($user->isDev() && config('synapps.auth.security.require_2fa_for_dev', true)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_required_for_dev'),
                'error' => '2fa_required_for_dev',
            ];
        }

        // Check if TOTP is enabled
        if (! $user->totp_enabled) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.totp_not_enabled'),
                'error' => 'totp_not_enabled',
            ];
        }

        // Verify code
        if (! $this->verifyUserTwoFactor($user, $verificationCode)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_invalid_retry'),
                'error' => 'invalid_verification',
            ];
        }

        // Disable TOTP
        $user->disableTotp();

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'totp_disabled',
            'TOTP authenticator disabled',
            '2fa'
        );

        return [
            'success' => true,
            'message' => __('auth::auth.messages.totp_disabled'),
        ];
    }

    /**
     * Regenerate backup codes.
     *
     * @return array<string, mixed>
     */
    public function regenerateBackupCodes(User $user, string $verificationCode): array
    {
        // Check if TOTP is enabled
        if (! $user->totp_enabled) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.totp_required_for_backup'),
                'error' => 'totp_not_enabled',
            ];
        }

        // Verify code
        if (! $this->verifyUserTwoFactor($user, $verificationCode)) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_invalid_retry'),
                'error' => 'invalid_verification',
            ];
        }

        // Generate new backup codes
        $backupCodes = $this->generateBackupCodes();

        // Hash and store
        $hashedBackupCodes = array_map(fn ($code) => Hash::make($code), $backupCodes);

        $user->update([
            'totp_backup_codes' => $hashedBackupCodes,
            'totp_backup_codes_used' => [], // Reset used codes
        ]);

        // Log activity
        $this->authService->logActivity(
            $user->id,
            'backup_codes_regenerated',
            'Backup codes regenerated',
            '2fa'
        );

        return [
            'success' => true,
            'message' => __('auth::auth.messages.backup_codes_regenerated'),
            'backup_codes' => $backupCodes, // Return unhashed for user to save
        ];
    }

    /**
     * Generate backup codes.
     *
     * @return list<string>
     */
    protected function generateBackupCodes(): array
    {
        $count = config('synapps.auth.two_factor.totp.backup_codes_count', 8);
        $length = config('synapps.auth.two_factor.totp.backup_code_length', 8);

        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $halfLength = (int) ($length / 2);
            $part1 = strtoupper(Str::random($halfLength));
            $part2 = strtoupper(Str::random($halfLength));
            $codes[] = "{$part1}-{$part2}";
        }

        return $codes;
    }
}
