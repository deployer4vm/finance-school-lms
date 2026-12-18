<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\OtpProtectionService;

class OtpVerifyAction extends Component
{
    public string $otpCode = '';

    public string $otpMethod = '';

    public bool $otpSent = false;

    public bool $showBackupCodeInput = false;

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    public string $purpose = 'action';

    public string $modalName = 'otp-verify-action';

    /**
     * Minutes to remember this purpose as verified, skipping the prompt on
     * repeat requests. Null means always prompt (the default). Capped to
     * the app's configured default_remember_minutes.
     */
    public ?int $rememberMinutes = null;

    public function mount(string $modalName = 'otp-verify-action'): void
    {
        $this->modalName = $modalName;

        /** @var User $user */
        $user = Auth::user();

        $service = app(OtpProtectionService::class);
        $this->otpMethod = $service->getUserOtpMethod($user);
    }

    /**
     * Handle OTP verification request from parent component.
     */
    #[On('request-otp-verification')]
    public function requestVerification(string $purpose = 'action', ?int $rememberMinutes = null): void
    {
        $this->purpose = $purpose;
        $this->resetState();

        /** @var User $user */
        $user = Auth::user();
        $service = app(OtpProtectionService::class);

        $this->rememberMinutes = $rememberMinutes !== null
            ? min($rememberMinutes, $service->getDefaultRememberMinutes())
            : null;

        if ($this->rememberMinutes !== null && $service->isPurposeVerified($purpose, $this->rememberMinutes)) {
            $token = $service->generateActionToken($user, $purpose);
            $service->logActivity($user->id, 'otp_action_verified', 'OTP verification reused (cached) for action: '.$purpose);
            $this->dispatch('otp-verified', token: $token, purpose: $purpose);

            return;
        }

        // Re-detect method in case user's 2FA status changed
        $this->otpMethod = $service->getUserOtpMethod($user);

        $this->dispatch('open-modal-'.$this->modalName);
    }

    /**
     * Send OTP code via email.
     */
    public function sendOtp(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $service = app(OtpProtectionService::class);

        $result = $service->sendOtp($user);

        if ($result['success']) {
            $this->otpSent = true;
            $this->errorMessage = null;
            $this->successMessage = __('synauth::otp_protect.otp_sent');
        } else {
            $this->errorMessage = __('synauth::otp_protect.send_failed');
        }
    }

    /**
     * Verify OTP and dispatch token to parent.
     */
    public function verifyOtp(): void
    {
        $this->validate([
            'otpCode' => $this->showBackupCodeInput
                ? ['required', 'string', 'min:6']
                : ['required', 'string', 'size:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        $service = app(OtpProtectionService::class);

        if (! $service->verifyOtp($user, $this->otpCode)) {
            $this->errorMessage = __('synauth::otp_protect.invalid_code');
            $this->successMessage = null;

            return;
        }

        // Generate one-time action token
        $token = $service->generateActionToken($user, $this->purpose);

        if ($this->rememberMinutes !== null) {
            $service->markPurposeVerified($this->purpose);
        }

        // Log activity
        $service->logActivity($user->id, 'otp_action_verified', 'OTP verified for action: '.$this->purpose);

        // Close modal and dispatch success event
        $this->dispatch('close-modal-'.$this->modalName);
        $this->dispatch('otp-verified', token: $token, purpose: $this->purpose);

        $this->resetState();
    }

    /**
     * Cancel verification.
     */
    public function cancel(): void
    {
        $this->dispatch('close-modal-'.$this->modalName);
        $this->dispatch('otp-cancelled', purpose: $this->purpose);

        $this->resetState();
    }

    /**
     * Toggle between backup code and regular code input.
     */
    public function toggleBackupCodeInput(): void
    {
        $this->showBackupCodeInput = ! $this->showBackupCodeInput;
        $this->otpCode = '';
        $this->errorMessage = null;
    }

    /**
     * Reset component state.
     */
    protected function resetState(): void
    {
        $this->otpCode = '';
        $this->otpSent = false;
        $this->showBackupCodeInput = false;
        $this->errorMessage = null;
        $this->successMessage = null;
    }

    public function render(): View
    {
        return view('synauth::livewire.otp-verify-action');
    }
}
