<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Services\OtpProtectionService;

/**
 * Adds OTP protection support to Livewire components.
 *
 * Usage:
 *   1. Use this trait in your Livewire component.
 *   2. Call $this->requireOtp('purpose-string') instead of performing the action directly.
 *   3. Add a #[On('otp-verified')] handler that checks $purpose and calls $this->validateOtpToken($token).
 *   4. Include <livewire:synauth-otp-verify-action /> in the blade template (on the parent page,
 *      not inside modals to avoid z-index conflicts). Note the hyphen prefix — this package
 *      deliberately registers components with 'synauth-' to work around a Livewire v4 Finder
 *      bug triggered by the '::' namespace separator (see SynAuthServiceProvider).
 *
 * Example:
 *     public function save(): void
 *     {
 *         $this->validate();
 *         $this->requireOtp('save-provider-config');
 *     }
 *
 *     #[On('otp-verified')]
 *     public function handleOtpVerified(string $token, string $purpose): void
 *     {
 *         if ($purpose !== 'save-provider-config') {
 *             return;
 *         }
 *         if (! $this->validateOtpToken($token)) {
 *             $this->dispatch('notify', variant: 'danger', title: 'Error', message: 'Invalid or expired verification.');
 *             return;
 *         }
 *         // proceed with the actual save
 *     }
 */
trait WithOtpProtection
{
    /**
     * Request OTP verification for a specific action.
     *
     * Dispatches the 'request-otp-verification' event that the
     * VmEngine\SynAuth\Livewire\OtpVerifyAction component listens for.
     *
     * Pass $rememberMinutes to skip the prompt on repeat calls with the same
     * purpose within that window (capped to the app's
     * otp_protection.default_remember_minutes config). Omit it (default) to
     * always prompt.
     */
    protected function requireOtp(string $purpose, ?int $rememberMinutes = null): void
    {
        $this->dispatch('request-otp-verification', purpose: $purpose, rememberMinutes: $rememberMinutes);
    }

    /**
     * Validate and consume a one-time OTP action token.
     *
     * Returns true only when the token is still valid and belongs to the
     * currently authenticated user. Tokens are single-use: once validated
     * (here or elsewhere) the same token will never validate again.
     */
    protected function validateOtpToken(string $token): bool
    {
        /** @var OtpProtectionService $service */
        $service = app(OtpProtectionService::class);

        $userId = Auth::id();

        return $service->validateActionToken($token, $userId === null ? null : (int) $userId) !== false;
    }
}
