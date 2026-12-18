<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Macroable;
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\PasswordResetToken;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Notifications\ResetPassword;
use VmEngine\SynAuth\Notifications\SendOtpCode;

class AuthService
{
    use Macroable;

    /**
     * Failure reasons that never count toward the IP block: the password was correct (sign-in
     * reports a ban only to the right password), or the attempt was already rejected by the IP
     * block itself.
     *
     * @var list<string>
     */
    protected const IP_BLOCK_IGNORED_REASONS = ['ip_blocked', 'password_change_required', 'account_inactive', 'account_banned'];

    /** Cache key of the throwaway hash checked when no account matched (passwordMatches). */
    protected const DUMMY_PASSWORD_HASH_KEY = 'synauth.dummy_password_hash';

    /**
     * Attempt to authenticate a user.
     *
     * @return array<string, mixed>
     */
    public function login(string $credential, string $password, bool $remember = false): array
    {
        if ($blocked = $this->ipBlockedResponse($credential)) {
            return $blocked;
        }

        $user = $this->findUserByCredential($credential);

        // Hash even when nothing matched, so an unknown account answers as slowly as a known one
        $passwordMatches = $this->passwordMatches($user, $password);

        if (! $user) {
            $this->recordFailedAttempt($credential, 'user_not_found');

            return $this->invalidCredentialsResponse();
        }

        // A locked account answers exactly like a wrong password, even to the right one: any other
        // answer would reveal that the account exists, or confirm a guessed password during the lock
        if ($user->isBlocked()) {
            $this->recordFailedAttempt($credential, 'account_blocked', $user->id);

            return $this->invalidCredentialsResponse();
        }

        if (! $passwordMatches) {
            $this->handleFailedLogin($user, $credential, 'invalid_password');

            return $this->invalidCredentialsResponse();
        }

        // Only someone with the right password learns that the account is banned
        if ($user->isBanned()) {
            $this->recordFailedAttempt($credential, 'account_banned', $user->id);

            return [
                'success' => false,
                'message' => $user->status_reason
                    ? __('auth::auth.messages.account_banned_reason', ['reason' => $user->status_reason])
                    : __('auth::auth.messages.account_banned'),
                'error' => 'account_banned',
                'ban_reason' => $user->status_reason,
            ];
        }

        // Check email verification if enabled
        if (config('synapps.auth.features.email_verification', false) && ! $user->hasVerifiedEmail()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.email_not_verified'),
                'error' => 'email_not_verified',
                'requires_verification' => true,
            ];
        }

        // Check if user is inactive
        if ($user->isInactive()) {
            $this->recordFailedAttempt($credential, 'account_inactive', $user->id);

            return [
                'success' => false,
                'message' => __('auth::auth.messages.account_inactive'),
                'error' => 'account_inactive',
            ];
        }

        // Check if 2FA is required (dev role OR user has 2FA enabled)
        $require2faForDev = config('synapps.auth.security.require_2fa_for_dev', true) && $user->isDev();
        $require2FA = $user->has2FAEnabled() || $require2faForDev;

        if ($require2FA) {
            $twoFactorMethod = $user->get2FAMethod();

            // For email OTP or no method (dev user without 2FA), generate and send code
            if ($twoFactorMethod === 'email' || $twoFactorMethod === 'none') {
                // Generate 6-digit OTP code
                $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $otpExpiry = config('synapps.auth.two_factor.email_otp.expiry_minutes', 10);

                // Store OTP and expiry time
                $user->update([
                    'two_factor_secret' => Hash::make($otpCode),
                    'two_factor_verified_at' => now()->addMinutes($otpExpiry),
                ]);

                // Send OTP via email
                try {
                    $user->notify(new SendOtpCode($otpCode, $otpExpiry));
                } catch (\Throwable) {
                    return [
                        'success' => false,
                        'message' => __('auth::auth.messages.otp_send_failed'),
                    ];
                }

                // Log activity
                $this->logActivity($user->id, '2fa_code_sent', 'Email OTP sent for authentication');

                $message = __('auth::auth.messages.2fa_required_email');
            } else {
                // TOTP - no code to send
                $this->logActivity($user->id, '2fa_totp_required', 'TOTP required for authentication');

                $message = __('auth::auth.messages.2fa_required_totp');
            }

            return [
                'success' => false,
                'requires_2fa' => true,
                'user_id' => $user->id,
                'two_factor_method' => $twoFactorMethod,
                'message' => $message,
            ];
        }

        // Successful login
        $this->handleSuccessfulLogin($user, $credential, $remember);

        return [
            'success' => true,
            'message' => __('auth::auth.messages.login_success'),
            'user' => $user,
        ];
    }

    /**
     * Resend OTP code to user.
     *
     * @return array<string, mixed>
     */
    public function resendOtp(int $userId): array
    {
        $user = User::find($userId);

        if (! $user) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.user_not_found'),
                'error' => 'user_not_found',
            ];
        }

        // Guard: a resend is only valid while a 2FA challenge is actively in progress.
        // Without this check any caller who knows a user ID can trigger OTP emails on demand.
        if (empty($user->two_factor_secret) || ! $user->two_factor_verified_at || $user->two_factor_verified_at->isPast()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.no_pending_challenge'),
                'error' => 'no_pending_challenge',
            ];
        }

        // Generate new OTP code
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpExpiry = config('synapps.auth.security.otp_expiry_minutes', 10);

        // Store OTP and expiry time
        $user->update([
            'two_factor_secret' => Hash::make($otpCode),
            'two_factor_verified_at' => now()->addMinutes($otpExpiry),
        ]);

        // Send OTP via email
        try {
            $user->notify(new SendOtpCode($otpCode, $otpExpiry));
        } catch (\Throwable) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.otp_send_failed'),
            ];
        }

        // Log activity
        $this->logActivity($user->id, '2fa_code_resent', 'Two-factor authentication code resent via email');

        return [
            'success' => true,
            'message' => __('auth::auth.messages.otp_resent'),
        ];
    }

    /**
     * Verify 2FA code and complete login.
     *
     * @return array<string, mixed>
     */
    public function verify2FA(int $userId, string $code, bool $remember = false): array
    {
        $user = User::find($userId);

        if (! $user) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.user_not_found'),
                'error' => 'user_not_found',
            ];
        }

        if ($blocked = $this->ipBlockedResponse($user->email, $user->id)) {
            return $blocked;
        }

        // Re-check account status — an admin may have banned/blocked/deactivated the user
        // between first-factor verification and 2FA completion.
        if ($failure = $this->accountStatusFailure($user)) {
            return $failure;
        }

        // Use TwoFactorService for unified verification (supports TOTP, Email OTP, and backup codes)
        $twoFactorService = app(TwoFactorService::class);

        if (! $twoFactorService->verifyUserTwoFactor($user, $code)) {
            $this->recordFailedAttempt($user->email, 'invalid_2fa_code', $user->id);

            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_invalid_retry'),
                'error' => 'invalid_2fa_code',
            ];
        }

        // Complete login
        $this->handleSuccessfulLogin($user, $user->email, $remember);

        return [
            'success' => true,
            'message' => __('auth::auth.messages.login_success'),
            'user' => $user,
        ];
    }

    /**
     * Complete a sign-in for a user who proved a passkey.
     *
     * The passkey was verified with user verification (device + biometric/PIN), so it
     * counts as both factors: no 2FA step follows, for dev accounts too.
     *
     * @return array<string, mixed>
     */
    public function loginWithPasskey(User $user, bool $remember = false): array
    {
        if ($blocked = $this->ipBlockedResponse($user->email, $user->id)) {
            return $blocked;
        }

        if ($failure = $this->accountStatusFailure($user)) {
            $this->recordFailedAttempt($user->email, (string) $failure['error'], $user->id);

            return $failure;
        }

        if (config('synapps.auth.features.email_verification', false) && ! $user->hasVerifiedEmail()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.email_not_verified'),
                'error' => 'email_not_verified',
                'requires_verification' => true,
            ];
        }

        $this->handleSuccessfulLogin($user, $user->email, $remember);

        return [
            'success' => true,
            'message' => __('auth::auth.messages.login_success'),
            'user' => $user,
        ];
    }

    /**
     * Banned / blocked / inactive check for steps that run after a first factor
     * (2FA completion, passkey sign-in). Its error values match LoginFailureReason.
     *
     * @return array<string, mixed>|null
     */
    protected function accountStatusFailure(User $user): ?array
    {
        if ($user->isBanned()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.account_banned'),
                'error' => 'account_banned',
            ];
        }

        if ($user->isBlocked()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.account_blocked'),
                'error' => 'account_blocked',
                'blocked_until' => $user->blocked_until,
            ];
        }

        if ($user->isInactive()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.account_inactive'),
                'error' => 'account_inactive',
            ];
        }

        return null;
    }

    /**
     * Register a new user.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function register(array $data): array
    {
        // Check if email already exists
        if (User::where('email', $data['email'])->exists()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.email_already_registered'),
                'error' => 'email_exists',
            ];
        }

        // Check if username already exists (if provided)
        if (! empty($data['username']) && User::byUsername($data['username'])->exists()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.username_already_taken'),
                'error' => 'username_exists',
            ];
        }

        // Create user
        $userData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ];

        // Add username if provided
        if (! empty($data['username'])) {
            $userData['username'] = $data['username'];
        }

        $user = User::create($userData);

        // Assign default 'user' role
        $userRole = Role::where('slug', 'user')->first();
        if ($userRole) {
            $user->roles()->attach($userRole);
        }

        // Log activity
        $this->logActivity($user->id, 'register', 'User registered successfully');

        // Send email verification if enabled
        if (config('synapps.auth.features.email_verification', false)) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable) {
                return [
                    'success' => true,
                    'message' => __('auth::auth.messages.registration_success_verify_failed'),
                    'user' => $user,
                    'email_verification_sent' => false,
                ];
            }
        }

        // Auto-login after registration (optional)
        // Note: If email verification is enabled and auto_login_after_registration is true,
        // user will be logged in but may have limited access until email is verified
        if (config('synapps.auth.features.auto_login_after_registration', true)) {
            Auth::login($user);
            request()->session()->regenerate();
        }

        return [
            'success' => true,
            'message' => config('synapps.auth.features.email_verification', false)
                ? __('auth::auth.messages.registration_success_verify')
                : __('auth::auth.messages.registration_success'),
            'user' => $user,
            'email_verification_sent' => config('synapps.auth.features.email_verification', false),
        ];
    }

    /**
     * Verify user's email address.
     *
     * @return array<string, mixed>
     */
    public function verifyEmail(int $userId, string $hash): array
    {
        $user = User::find($userId);

        if (! $user) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.user_not_found'),
                'error' => 'user_not_found',
            ];
        }

        // Check if email is already verified
        if ($user->hasVerifiedEmail()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.verification_already'),
                'error' => 'already_verified',
            ];
        }

        // Verify hash
        if (! hash_equals($hash, sha1($user->getEmailForVerification()))) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.verification_invalid'),
                'error' => 'invalid_hash',
            ];
        }

        // Mark email as verified
        $user->markEmailAsVerified();

        // Log activity
        $this->logActivity($user->id, 'email_verified', 'Email address verified');

        return [
            'success' => true,
            'message' => __('auth::auth.messages.verification_success'),
            'user' => $user,
        ];
    }

    /**
     * Resend email verification notification.
     *
     * @return array<string, mixed>
     */
    public function resendVerificationEmail(string $email): array
    {
        $user = User::where('email', $email)->first();

        if (! $user) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.user_not_found'),
                'error' => 'user_not_found',
            ];
        }

        // Check if email is already verified
        if ($user->hasVerifiedEmail()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.verification_already'),
                'error' => 'already_verified',
            ];
        }

        // Send verification notification
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.verification_send_failed'),
            ];
        }

        // Log activity
        $this->logActivity($user->id, 'verification_email_resent', 'Email verification notification resent');

        return [
            'success' => true,
            'message' => __('auth::auth.messages.verification_sent'),
        ];
    }

    /**
     * Logout the current user.
     */
    public function logout(): void
    {
        $user = Auth::user();

        if ($user) {
            $this->logActivity($user->id, 'logout', 'User logged out');
        }

        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }

    /**
     * Send a password reset link to the user.
     *
     * @return array<string, mixed>
     */
    public function sendResetLink(string $credential): array
    {
        $user = $this->findUserByCredential($credential);

        if (! $user) {
            // Return success message even if user doesn't exist for security
            return [
                'success' => true,
                'message' => __('auth::auth.messages.reset_link_sent'),
            ];
        }

        // Delete existing tokens for this email
        PasswordResetToken::where('email', $user->email)->delete();

        // Generate new token
        $token = Str::random(64);

        // Store token in database
        PasswordResetToken::create([
            'email' => $user->email,
            'token' => Hash::make($token),
            'created_at' => now(),
        ]);

        // Send notification
        try {
            $user->notify(new ResetPassword($token));
        } catch (\Throwable) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.reset_link_failed'),
            ];
        }

        // Log activity
        $this->logActivity($user->id, 'password_reset_requested', 'Password reset link requested', 'password_reset');

        return [
            'success' => true,
            'message' => __('auth::auth.messages.reset_link_sent'),
        ];
    }

    /**
     * Reset the user's password.
     *
     * @return array<string, mixed>
     */
    public function resetPassword(string $email, string $password, string $token): array
    {
        // Find user
        $user = User::where('email', $email)->first();

        if (! $user) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.invalid_reset_token'),
                'error' => 'invalid_token',
            ];
        }

        // Find and verify token
        $resetToken = PasswordResetToken::findByEmailAndToken($email, $token);

        if (! $resetToken) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.invalid_or_expired_reset_token'),
                'error' => 'invalid_token',
            ];
        }

        // Check if token is expired
        if ($resetToken->isExpired()) {
            // Delete expired token
            $resetToken->delete();

            return [
                'success' => false,
                'message' => __('auth::auth.messages.reset_token_expired'),
                'error' => 'token_expired',
            ];
        }

        // Reset password; a pending invitation ends here too, since the user now has a password they chose
        // (forceFill: invited_at is deliberately not mass-assignable)
        $user->forceFill([
            'password' => Hash::make($password),
            'password_change_required' => false,
            'invited_at' => null,
        ])->save();

        // Reset failed login attempts if any
        $user->resetFailedAttempts();

        // Unblock user if blocked
        if ($user->isBlocked()) {
            $user->unblock();
        }

        // Delete used token
        $resetToken->delete();

        // Log activity
        $this->logActivity($user->id, 'password_reset', 'Password reset successfully', 'password_reset');

        return [
            'success' => true,
            'message' => __('auth::auth.messages.password_reset_success'),
            'user' => $user,
        ];
    }

    /**
     * Validate password reset token.
     */
    public function validateToken(string $email, string $token): bool
    {
        $resetToken = PasswordResetToken::findByEmailAndToken($email, $token);

        if (! $resetToken) {
            return false;
        }

        // Check if token is expired
        if ($resetToken->isExpired()) {
            // Delete expired token
            $resetToken->delete();

            return false;
        }

        return true;
    }

    /**
     * Load ACL configuration from compiled file or module.json.
     *
     * @return array<string, mixed>
     */
    public function loadModuleAcl(): array
    {
        // Check if compiled ACL file exists (created by config:cache)
        $aclFile = synapps_path('config/compiled/acl.json');

        if (file_exists($aclFile)) {
            $contents = file_get_contents($aclFile);
            $aclData = $contents !== false ? json_decode($contents, true) : null;

            if ($aclData) {
                return $aclData;
            }
        }

        // Fallback: Load from auth module.json directly
        return $this->loadFromModuleConfig();
    }

    /**
     * @return array<string, mixed>
     */
    protected function loadFromModuleConfig(): array
    {
        $acl = [];
        $modulePaths = config('synapse.module_path.general', []);

        foreach ($modulePaths as $moduleId => $modulePath) {
            $moduleJsonPath = rtrim($modulePath, DS).DS.'module.json';

            if (file_exists($moduleJsonPath)) {
                $contents = file_get_contents($moduleJsonPath);
                $moduleData = $contents !== false ? json_decode($contents, true) : null;

                if (isset($moduleData['acl']) && is_array($moduleData['acl'])) {
                    $acl[$moduleId] = $moduleData['acl'];
                }
            }
        }

        return $acl;
    }

    /**
     * Find user by credential (email or username based on config).
     */
    protected function findUserByCredential(string $credential): ?User
    {
        $mode = config('synapps.auth.login_credential', 'email');

        switch ($mode) {
            case 'email':
                return User::where('email', $credential)->first();
            case 'username':
                return User::byUsername($credential)->first();
            case 'both':
                return $this->findUserByEmailOrUsername($credential);
            default:
                return User::where('email', $credential)->first();
        }
    }

    /**
     * Find user by email or username (smart detection).
     */
    protected function findUserByEmailOrUsername(string $credential): ?User
    {
        // If contains '@', treat as email
        if (str_contains($credential, '@')) {
            return User::where('email', $credential)->first();
        }

        // Try username first, fallback to email
        return User::byUsername($credential)->first()
            ?? User::where('email', $credential)->first();
    }

    /**
     * Handle successful login.
     */
    protected function handleSuccessfulLogin(User $user, string $credential, bool $remember): void
    {
        // Reset failed login attempts
        $user->failed_login_attempts = 0;
        $user->save();

        // Record successful login attempt (use email for consistency)
        $this->recordSuccessfulAttempt($user->email, $user->id);

        // Log activity
        $this->logActivity($user->id, 'login', 'User logged in successfully');

        // Authenticate user
        Auth::login($user, $remember);

        // Regenerate session if available
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        $this->stamp2FAVerified($user);
    }

    /**
     * Record that the user just completed login-time 2FA (or password-only login when
     * 2FA is not required) and prime the session so the Refresh2FA middleware does not
     * re-prompt within the same session.
     */
    public function stamp2FAVerified(User $user): void
    {
        $user->forceFill(['last_2fa_at' => now()])->save();

        if (request()->hasSession()) {
            request()->session()->put([
                '2fa_session_initialized' => true,
                '2fa_session_validated' => true,
                'session_via_remember' => false,
            ]);
        }
    }

    /**
     * Handle failed login.
     */
    protected function handleFailedLogin(User $user, string $credential, string $reason): void
    {
        $user->incrementFailedAttempts();

        $maxAttempts = config('synapps.auth.security.max_login_attempts', 5);
        $blockDuration = config('synapps.auth.security.block_duration_minutes', 30);

        // Block account if max attempts reached
        if ($user->failed_login_attempts >= $maxAttempts) {
            $user->block($blockDuration);
            $this->recordFailedAttempt($user->email, 'account_blocked_after_max_attempts', $user->id);
            $this->logActivity($user->id, 'account_blocked', "Account blocked after {$maxAttempts} failed login attempts");
        } else {
            $this->recordFailedAttempt($user->email, $reason, $user->id);
        }
    }

    /**
     * Record successful login attempt.
     */
    public function recordSuccessfulAttempt(string $email, int $userId): void
    {
        LoginAttempt::create([
            'email' => $email,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'country_code' => app(GeoIpService::class)->countryFor(request()->ip()),
            'user_agent' => request()->userAgent(),
            'successful' => true,
            'attempted_at' => now(),
        ]);
    }

    /**
     * Record failed login attempt.
     */
    public function recordFailedAttempt(string $email, string $reason, ?int $userId = null): void
    {
        LoginAttempt::create([
            'email' => $email,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'country_code' => app(GeoIpService::class)->countryFor(request()->ip()),
            'user_agent' => request()->userAgent(),
            'successful' => false,
            'failure_reason' => $reason,
            'attempted_at' => now(),
        ]);

        $triggeredIpBlock = ! in_array($reason, self::IP_BLOCK_IGNORED_REASONS, true)
            && BlockedIp::registerFailure(request()->ip());

        // user_activities.user_id is required, so a block triggered by an unknown credential is only visible in Blocked Logins
        if ($triggeredIpBlock && $userId !== null) {
            $this->logActivity($userId, 'ip.blocked', 'IP '.request()->ip().' blocked after too many failed login attempts');
        }
    }

    /**
     * Failure response when the current request IP is blocked, otherwise null.
     *
     * Records the rejected attempt (reason ip_blocked) without extending the block.
     *
     * @return array<string, mixed>|null
     */
    public function ipBlockedResponse(string $credential, ?int $userId = null): ?array
    {
        $block = BlockedIp::activeFor(request()->ip());

        if ($block === null) {
            return null;
        }

        $this->recordFailedAttempt($credential, 'ip_blocked', $userId);

        return [
            'success' => false,
            'message' => __('auth::auth.messages.ip_blocked'),
            'error' => 'ip_blocked',
            'blocked_until' => $block->blocked_until,
        ];
    }

    /**
     * Check the password. With no account, it is checked against a throwaway hash instead, so an
     * unknown account takes as long to answer as a known one.
     */
    public function passwordMatches(?User $user, string $password): bool
    {
        if ($user === null) {
            Hash::check($password, $this->dummyPasswordHash());

            return false;
        }

        return Hash::check($password, $user->password);
    }

    /**
     * The one answer for an unknown account, a locked account and a wrong password, so they can't
     * be told apart. Call it after recording the failure: from the max_login_attempts-th recent
     * failure from this IP it carries a warning about the IP block (BlockedIp::isNearBlock), which
     * depends on the IP alone and so says nothing about the account.
     *
     * @return array<string, mixed>
     */
    public function invalidCredentialsResponse(): array
    {
        $response = [
            'success' => false,
            'message' => __('auth::auth.messages.invalid_credentials'),
            'error' => 'invalid_credentials',
        ];

        if (BlockedIp::isNearBlock(request()->ip())) {
            $response['warning'] = config('synapps.auth.features.password_reset', true)
                ? __('auth::auth.messages.ip_block_warning').' '.__('auth::auth.messages.ip_block_warning_reset')
                : __('auth::auth.messages.ip_block_warning');
        }

        return $response;
    }

    /**
     * Hash of a random password, made with the app's current hashing settings and remade when they
     * change, so checking against it costs what checking a real account costs.
     */
    protected function dummyPasswordHash(): string
    {
        $hash = Cache::get(self::DUMMY_PASSWORD_HASH_KEY);

        if (! is_string($hash) || Hash::needsRehash($hash)) {
            $hash = Hash::make(Str::random(40));
            Cache::forever(self::DUMMY_PASSWORD_HASH_KEY, $hash);
        }

        return $hash;
    }

    /**
     * Log a user activity.
     *
     * $before/$after, when provided, are stored encrypted in the metadata
     * column as ['before' => ..., 'after' => ...]. Pass only $after for a
     * create, only $before for a delete, both for an update.
     *
     * Rows written while impersonating automatically carry the real (dev)
     * user's id in impersonator_id.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function logActivity(
        ?int $userId,
        string $action,
        string $description,
        string $feature = 'authentication',
        string $module = 'auth',
        ?array $before = null,
        ?array $after = null,
    ): void {
        UserActivity::create([
            'user_id' => $userId,
            'impersonator_id' => session(ImpersonationService::SESSION_KEY),
            'action' => $action,
            'module' => $module,
            'feature' => $feature,
            'description' => $description,
            'metadata' => ($before !== null || $after !== null) ? ['before' => $before, 'after' => $after] : null,
            'ip_address' => request()->ip(),
            'country_code' => app(GeoIpService::class)->countryFor(request()->ip()),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
