<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use VmEngine\SynAuth\Models\User;

class OtpProtectionService
{
    public function __construct(
        protected TwoFactorService $twoFactorService,
        protected AuthService $authService
    ) {}

    /**
     * Get the user's available OTP method.
     * Falls back to 'email' if no 2FA is configured and email fallback is enabled.
     */
    public function getUserOtpMethod(User $user): string
    {
        $method = $user->get2FAMethod();

        if ($method === 'none' && config('synapps.auth.otp_protection.email_fallback', true)) {
            return 'email';
        }

        return $method;
    }

    /**
     * Check if a route has been OTP-verified within the remember window.
     */
    public function isRouteVerified(Request $request, int $minutes): bool
    {
        if ($minutes <= 0) {
            return false;
        }

        $key = $this->getRouteSessionKey($request);
        $verifiedAt = session($key);

        if ($verifiedAt === null) {
            return false;
        }

        $elapsed = (int) now()->timestamp - (int) $verifiedAt;

        return $elapsed < ($minutes * 60);
    }

    /**
     * Mark a route as OTP-verified in the session.
     */
    public function markRouteVerified(Request $request): void
    {
        $key = $this->getRouteSessionKey($request);
        session([$key => now()->timestamp]);
    }

    /**
     * Mark the intended URL's route as OTP-verified.
     *
     * Resolves the URL against the router so the same session key is used
     * as when the middleware later checks verification on that route.
     */
    public function markIntendedUrlVerified(string $intendedUrl): void
    {
        $request = Request::create($intendedUrl);

        try {
            $matchedRoute = app('router')->getRoutes()->match($request);
            $request->setRouteResolver(fn () => $matchedRoute);
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            // No registered route matches the URL; fall through so
            // getRouteSessionKey() uses the raw path as fallback.
        }

        $this->markRouteVerified($request);
    }

    /**
     * Check if a purpose has been OTP-verified within the remember window.
     * Mirrors isRouteVerified()/markRouteVerified() but keyed by an arbitrary
     * purpose string instead of the current route.
     */
    public function isPurposeVerified(string $purpose, int $minutes): bool
    {
        if ($minutes <= 0) {
            return false;
        }

        $verifiedAt = session($this->getPurposeSessionKey($purpose));

        if ($verifiedAt === null) {
            return false;
        }

        $elapsed = (int) now()->timestamp - (int) $verifiedAt;

        return $elapsed < ($minutes * 60);
    }

    /**
     * Mark a purpose as OTP-verified in the session.
     */
    public function markPurposeVerified(string $purpose): void
    {
        session([$this->getPurposeSessionKey($purpose) => now()->timestamp]);
    }

    /**
     * Get the session key for a purpose's OTP verification timestamp.
     */
    protected function getPurposeSessionKey(string $purpose): string
    {
        return 'otp_verified_at.purpose.'.md5($purpose);
    }

    /**
     * Get the session key for a route's OTP verification timestamp.
     */
    protected function getRouteSessionKey(Request $request): string
    {
        $uri = $request->route()?->uri() ?? $request->path();

        return 'otp_verified_at.'.md5($uri);
    }

    /**
     * Send OTP to user.
     * For email method: generates and sends OTP via email.
     * For TOTP method: no sending needed (user uses authenticator app).
     *
     * @return array<string, mixed>
     */
    public function sendOtp(User $user): array
    {
        $method = $this->getUserOtpMethod($user);

        if ($method === 'totp') {
            return [
                'success' => true,
                'method' => 'totp',
                'message' => __('synauth::otp_protect.totp_instruction'),
            ];
        }

        // Email OTP
        $result = $this->twoFactorService->generateAndSendOTP($user->email);

        return [
            'success' => $result['success'],
            'method' => 'email',
            'message' => $result['message'],
        ];
    }

    /**
     * Verify OTP code for user.
     * Supports TOTP, email OTP, and backup codes.
     */
    public function verifyOtp(User $user, string $code): bool
    {
        $method = $this->getUserOtpMethod($user);

        // For TOTP users, use the unified verification (supports TOTP + backup codes)
        if ($method === 'totp') {
            return $this->twoFactorService->verifyUserTwoFactor($user, $code);
        }

        // For email OTP users (including fallback)
        return $this->twoFactorService->verifyOTP($user->email, $code);
    }

    /**
     * Generate a one-time, time-limited action verification token.
     * Used by the embeddable OTP component to prove verification to the parent component.
     */
    public function generateActionToken(User $user, string $purpose = 'action'): string
    {
        $rawToken = Str::random(64);
        $cacheKey = 'otp_action_token:'.hash('sha256', $rawToken);
        $ttl = (int) config('synapps.auth.otp_protection.token_ttl', 120);

        Cache::put($cacheKey, [
            'user_id' => $user->id,
            'purpose' => $purpose,
            'created_at' => now()->timestamp,
        ], $ttl);

        return Crypt::encryptString($rawToken);
    }

    /**
     * Validate and consume a one-time action verification token.
     * Returns token data on success, false on failure.
     *
     * @return array{user_id: int, purpose: string, created_at: int}|false
     */
    public function validateActionToken(string $encryptedToken, ?int $userId = null): array|false
    {
        try {
            $rawToken = Crypt::decryptString($encryptedToken);
        } catch (\Exception $e) {
            Log::error('OTP action token decryption failed', ['error' => $e->getMessage()]);

            return false;
        }

        $cacheKey = 'otp_action_token:'.hash('sha256', $rawToken);

        // Cache::pull() is get-then-delete, not atomic on any standard cache
        // driver — wrap it in a short lock so a raced double-submit can't
        // both read the same not-yet-deleted entry before either deletes it.
        // If the lock can't be acquired in time, treat it as a failed lookup
        // (falls through to the null check below, indistinguishable from a
        // normal invalid/expired token) rather than bubbling up.
        try {
            $data = Cache::lock($cacheKey.':lock', 5)->block(2, fn () => Cache::pull($cacheKey));
        } catch (LockTimeoutException) {
            $data = null;
        }

        if ($data === null) {
            return false;
        }

        // Validate user if provided
        if ($userId !== null && $data['user_id'] !== $userId) {
            Log::error('OTP action token user mismatch', [
                'expected' => $userId,
                'actual' => $data['user_id'],
            ]);

            return false;
        }

        return $data;
    }

    /**
     * Get the default remember duration from config.
     */
    public function getDefaultRememberMinutes(): int
    {
        return (int) config('synapps.auth.otp_protection.default_remember_minutes', 15);
    }

    /**
     * Get the default challenge layout from config.
     */
    public function getDefaultChallengeLayout(): string
    {
        return config('synapps.auth.otp_protection.challenge_layout', 'guest');
    }

    /**
     * Log OTP protection activity.
     */
    public function logActivity(int $userId, string $action, string $description): void
    {
        $this->authService->logActivity($userId, $action, $description, 'otp_protection');
    }
}
