<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use VmEngine\SynAuth\Enums\LoginFailureReason;
use VmEngine\SynAuth\Models\Api2faSession;
use VmEngine\SynAuth\Models\ApiDevice;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\SendOtpCode;

class ApiAuthService
{
    public function __construct(
        protected AuthService $authService,
        protected TwoFactorService $twoFactorService
    ) {}

    /**
     * Attempt to authenticate a user via API.
     *
     * @param  array<string, mixed>  $deviceInfo
     * @return array<string, mixed>
     */
    public function login(string $credential, string $password, array $deviceInfo): array
    {
        if ($blocked = $this->authService->ipBlockedResponse($credential)) {
            return $blocked;
        }

        // Find user by credential (email or username)
        $user = $this->findUserByCredential($credential);

        // Hash even when nothing matched, so an unknown account answers as slowly as a known one
        $passwordMatches = $this->authService->passwordMatches($user, $password);

        if (! $user) {
            $this->authService->recordFailedAttempt($credential, 'user_not_found');

            return $this->authService->invalidCredentialsResponse();
        }

        // A locked account answers exactly like a wrong password, even to the right one (see AuthService::login)
        if ($user->isBlocked()) {
            $this->authService->recordFailedAttempt($credential, 'account_blocked', $user->id);

            return $this->authService->invalidCredentialsResponse();
        }

        if (! $passwordMatches) {
            $this->handleFailedLogin($user, $credential, 'invalid_password');

            return $this->authService->invalidCredentialsResponse();
        }

        // Only someone with the right password learns that the account is banned
        if ($user->isBanned()) {
            $this->authService->recordFailedAttempt($credential, 'account_banned', $user->id);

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
            $this->authService->recordFailedAttempt($credential, 'account_inactive', $user->id);

            return [
                'success' => false,
                'message' => __('auth::auth.messages.account_inactive'),
                'error' => 'account_inactive',
            ];
        }

        // Temporary or expired password must be replaced via web login first
        if ($user->mustChangePassword()) {
            $this->authService->recordFailedAttempt($credential, LoginFailureReason::PasswordChangeRequired->value, $user->id);

            return [
                'success' => false,
                'message' => __('auth::auth.messages.password_change_required'),
                'error' => 'password_change_required',
            ];
        }

        // Check if 2FA is required for the API channel
        $api2faEnabled = config('synapps.auth.two_factor.api.enabled', true);

        if ($api2faEnabled) {
            $requireForDev = config(
                'synapps.auth.two_factor.api.require_for_dev',
                config('synapps.auth.security.require_2fa_for_dev', true)
            );
            $requireOtp = $requireForDev && $user->isDev();
            $require2FA = $user->two_factor_enabled || $requireOtp;

            if ($require2FA) {
                return $this->initiate2FA($user, $deviceInfo);
            }
        }

        // Successful login without 2FA - issue tokens
        return $this->issueTokens($user, $deviceInfo);
    }

    /**
     * Verify 2FA code and complete login.
     *
     * @param  array<string, mixed>  $deviceInfo
     * @return array<string, mixed>
     */
    public function verify2FA(string $tempToken, string $otpCode, array $deviceInfo): array
    {
        // Find 2FA session by hashed temp token
        $session = Api2faSession::findByTempToken($tempToken);

        if (! $session) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.invalid_temp_token'),
                'error' => 'invalid_temp_token',
            ];
        }

        // Check if OTP has expired
        if ($session->isExpired()) {
            // Delete expired session
            $session->delete();

            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_session_expired'),
                'error' => '2fa_code_expired',
            ];
        }

        if ($blocked = $this->authService->ipBlockedResponse($session->user->email, $session->user_id)) {
            return $blocked;
        }

        // Verify OTP code (timing-safe comparison)
        if (! $session->verifyOtp($otpCode)) {
            $this->authService->recordFailedAttempt($session->user->email, 'invalid_2fa_code', $session->user_id);

            return [
                'success' => false,
                'message' => __('auth::auth.messages.2fa_invalid_retry'),
                'error' => 'invalid_2fa_code',
            ];
        }

        // Get user
        $user = $session->user;

        // Re-check account status — an admin may have acted between first-factor and 2FA.
        if ($user->isBanned()) {
            $session->delete();

            return [
                'success' => false,
                'message' => __('auth::auth.messages.account_banned'),
                'error' => 'account_banned',
            ];
        }

        if ($user->isBlocked()) {
            $session->delete();

            return [
                'success' => false,
                'message' => __('auth::auth.messages.account_blocked_short'),
                'error' => 'account_blocked',
            ];
        }

        if ($user->isInactive()) {
            $session->delete();

            return [
                'success' => false,
                'message' => __('auth::auth.messages.account_inactive'),
                'error' => 'account_inactive',
            ];
        }

        // Delete 2FA session after successful verification
        $session->delete();

        // Issue full access tokens
        return $this->issueTokens($user, $deviceInfo);
    }

    /**
     * Refresh access token using refresh token.
     *
     * @return array<string, mixed>
     */
    public function refresh(string $refreshToken): array
    {
        // Hash the refresh token to find in database
        $hashedToken = hash('sha256', $refreshToken);

        // Find token
        $token = ApiToken::where('token', $hashedToken)
            ->where('type', ApiToken::TYPE_REFRESH)
            ->first();

        if (! $token) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.invalid_refresh_token'),
                'error' => 'invalid_refresh_token',
            ];
        }

        // Check if expired
        if ($token->isExpired()) {
            $token->delete();

            return [
                'success' => false,
                'message' => __('auth::auth.messages.refresh_token_expired'),
                'error' => 'refresh_token_expired',
            ];
        }

        // Get user
        $user = $token->tokenable;

        // Check if user is still active
        if (! $user->isActive()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.account_no_longer_active'),
                'error' => 'account_inactive',
            ];
        }

        if ($user->mustChangePassword()) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.password_change_required'),
                'error' => 'password_change_required',
            ];
        }

        // Create new access token
        $accessTokenLifetime = config('synapps.auth.api.tokens.access_token_lifetime', 24);
        $accessToken = $this->createToken($user, $token->device_id, ApiToken::TYPE_ACCESS, $accessTokenLifetime);

        // Optionally rotate refresh token
        $rotateRefreshTokens = config('synapps.auth.api.tokens.rotate_refresh_tokens', false);
        $newRefreshToken = null;

        if ($rotateRefreshTokens) {
            // Delete old refresh token
            $token->delete();

            // Create new refresh token
            $refreshTokenLifetime = config('synapps.auth.api.tokens.refresh_token_lifetime', 30);
            $newRefreshToken = $this->createToken($user, $token->device_id, ApiToken::TYPE_REFRESH, $refreshTokenLifetime * 24);
        }

        // Update device last active
        if ($token->device_id) {
            $device = ApiDevice::where('device_id', $token->device_id)->first();
            if ($device) {
                $device->updateLastActive();
            }
        }

        // Log activity
        $this->authService->logActivity($user->id, 'api_token_refreshed', 'API access token refreshed', 'api_auth');

        return [
            'success' => true,
            'message' => __('auth::auth.messages.token_refreshed'),
            'data' => [
                'access_token' => $accessToken['plaintext'],
                'refresh_token' => $newRefreshToken ? $newRefreshToken['plaintext'] : $refreshToken,
                'token_type' => 'Bearer',
                'expires_in' => $accessTokenLifetime * 3600, // Convert hours to seconds
            ],
        ];
    }

    /**
     * Logout user and revoke tokens.
     *
     * @return array<string, mixed>
     */
    public function logout(User $user, ?string $deviceId = null): array
    {
        if ($deviceId) {
            // Revoke tokens for specific device
            $user->revokeApiTokensByDevice($deviceId);
            $this->authService->logActivity($user->id, 'api_logout_device', "Logged out from device: {$deviceId}", 'api_auth');
        } else {
            // Revoke current token only (if called from authenticated request, the middleware can handle this)
            // For now, we'll revoke all tokens
            $user->revokeAllApiTokens();
            $this->authService->logActivity($user->id, 'api_logout', 'Logged out from API', 'api_auth');
        }

        return [
            'success' => true,
            'message' => __('auth::auth.messages.logged_out'),
        ];
    }

    /**
     * Revoke all API tokens for user.
     *
     * @return array<string, mixed>
     */
    public function revokeAllTokens(User $user): array
    {
        $user->revokeAllApiTokens();
        $this->authService->logActivity($user->id, 'api_revoke_all_tokens', 'All API tokens revoked', 'api_auth');

        return [
            'success' => true,
            'message' => __('auth::auth.messages.tokens_revoked'),
        ];
    }

    /**
     * Get user's API devices.
     *
     * @return array<string, mixed>
     */
    public function getDevices(User $user): array
    {
        $devices = $user->apiDevices()
            ->orderBy('last_active_at', 'desc')
            ->get()
            ->map(function (ApiDevice $device) {
                return [
                    'id' => $device->id,
                    'device_id' => $device->device_id,
                    'device_name' => $device->device_name,
                    'device_type' => $device->device_type,
                    'platform' => $device->platform,
                    'os_version' => $device->os_version,
                    'app_version' => $device->app_version,
                    'last_active_at' => $device->last_active_at,
                    'created_at' => $device->created_at,
                ];
            });

        return [
            'success' => true,
            'data' => [
                'devices' => $devices,
            ],
        ];
    }

    /**
     * Revoke device and all its tokens.
     *
     * @return array<string, mixed>
     */
    public function revokeDevice(User $user, string $deviceId): array
    {
        $device = $user->apiDevices()->where('device_id', $deviceId)->first();

        if (! $device) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.device_not_found'),
                'error' => 'device_not_found',
            ];
        }

        // Revoke all tokens for this device
        $device->revokeAllTokens();

        // Delete device record
        $device->delete();

        $this->authService->logActivity($user->id, 'api_device_revoked', "Device revoked: {$deviceId}", 'api_auth');

        return [
            'success' => true,
            'message' => __('auth::auth.messages.device_revoked'),
        ];
    }

    /**
     * Initiate 2FA flow and return temporary token.
     *
     * @param  array<string, mixed>  $deviceInfo
     * @return array<string, mixed>
     */
    protected function initiate2FA(User $user, array $deviceInfo): array
    {
        // Generate 6-digit OTP
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Generate temporary token (64-char random)
        $tempToken = Str::random(64);

        // Create 2FA session
        Api2faSession::createSession($user, $tempToken, $otpCode, $deviceInfo);

        // Send OTP via email
        $otpExpiry = config('synapps.auth.api.tokens.temp_token_lifetime', 10);
        try {
            $user->notify(new SendOtpCode($otpCode, $otpExpiry));
        } catch (\Throwable) {
            return [
                'success' => false,
                'message' => __('auth::auth.messages.otp_send_failed'),
            ];
        }

        // Log activity
        $this->authService->logActivity($user->id, 'api_2fa_code_sent', 'Two-factor authentication code sent via email for API login', 'api_auth');

        return [
            'success' => false,
            'requires_2fa' => true,
            'message' => __('auth::auth.messages.2fa_required_email'),
            'data' => [
                'temp_token' => $tempToken,
                'user_id' => $user->id,
                'otp_expires_in' => $otpExpiry * 60, // Convert minutes to seconds
            ],
        ];
    }

    /**
     * Issue access and refresh tokens.
     *
     * @param  array<string, mixed>  $deviceInfo
     * @return array<string, mixed>
     */
    protected function issueTokens(User $user, array $deviceInfo): array
    {
        // Get or create device
        $device = ApiDevice::findOrCreateDevice($user, $deviceInfo);

        // Optionally revoke old tokens for this device
        $revokeOldTokens = config('synapps.auth.api.tokens.revoke_old_tokens_on_login', true);
        if ($revokeOldTokens) {
            $device->revokeAllTokens();
        }

        // Create access token
        $accessTokenLifetime = config('synapps.auth.api.tokens.access_token_lifetime', 24); // hours
        $accessToken = $this->createToken($user, $device->device_id, ApiToken::TYPE_ACCESS, $accessTokenLifetime);

        // Create refresh token
        $refreshTokenLifetime = config('synapps.auth.api.tokens.refresh_token_lifetime', 30); // days
        $refreshToken = $this->createToken($user, $device->device_id, ApiToken::TYPE_REFRESH, $refreshTokenLifetime * 24); // Convert days to hours

        // Reset failed login attempts
        $user->resetFailedAttempts();

        // Record successful login
        $this->authService->recordSuccessfulAttempt($user->email, $user->id);

        // Log activity
        $this->authService->logActivity($user->id, 'api_login', 'User logged in successfully via API', 'api_auth');

        return [
            'success' => true,
            'message' => __('auth::auth.messages.login_success'),
            'data' => [
                'access_token' => $accessToken['plaintext'],
                'refresh_token' => $refreshToken['plaintext'],
                'token_type' => 'Bearer',
                'expires_in' => $accessTokenLifetime * 3600, // Convert hours to seconds
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar_url' => $user->avatar_url,
                    'roles' => $user->roles->map(fn ($role) => [
                        'id' => $role->id,
                        'name' => $role->name,
                        'slug' => $role->slug,
                    ])->toArray(),
                ],
            ],
        ];
    }

    /**
     * Create a new API token.
     *
     * @return array{plaintext: string, hashed: string, expires_at: CarbonImmutable}
     */
    protected function createToken(User $user, string $deviceId, string $type, int $lifetimeHours): array
    {
        // Generate random token
        $plaintext = Str::random(64);
        $hashedToken = hash('sha256', $plaintext);

        // Calculate expiry
        $expiresAt = now()->addHours($lifetimeHours);

        // Create token
        ApiToken::create([
            'tokenable_id' => $user->id,
            'tokenable_type' => get_class($user),
            'name' => $deviceId,
            'token' => $hashedToken,
            'type' => $type,
            'abilities' => null, // Permissions inherited from user roles
            'device_id' => $deviceId,
            'expires_at' => $expiresAt,
        ]);

        return [
            'plaintext' => $plaintext,
            'hashed' => $hashedToken,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Find user by credential (reuse from AuthService).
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
     * Find user by email or username.
     */
    protected function findUserByEmailOrUsername(string $credential): ?User
    {
        if (str_contains($credential, '@')) {
            return User::where('email', $credential)->first();
        }

        return User::byUsername($credential)->first()
            ?? User::where('email', $credential)->first();
    }

    /**
     * Handle failed login attempt.
     */
    protected function handleFailedLogin(User $user, string $credential, string $reason): void
    {
        $user->incrementFailedAttempts();

        $maxAttempts = config('synapps.auth.security.max_login_attempts', 5);
        $blockDuration = config('synapps.auth.security.block_duration_minutes', 30);

        if ($user->failed_login_attempts >= $maxAttempts) {
            $user->block($blockDuration);
            $this->authService->recordFailedAttempt($user->email, 'account_blocked_after_max_attempts', $user->id);
            $this->authService->logActivity($user->id, 'account_blocked', "Account blocked after {$maxAttempts} failed login attempts", 'api_auth');
        } else {
            $this->authService->recordFailedAttempt($user->email, $reason, $user->id);
        }
    }
}
