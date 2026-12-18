<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Profile;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Rules\StrongPasswordRule;
use VmEngine\SynAuth\Services\TwoFactorService;
use VmEngine\SynAuth\Services\UserService;
use VmEngine\SynAuth\Traits\ResolvesPageLayout;

class Security extends Component
{
    use ResolvesPageLayout;

    // Password Change
    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public string $passwordOtp = '';

    public bool $passwordOtpSent = false;

    // Two-Factor Authentication (Email OTP)
    public bool $twoFactorEnabled = false;

    public bool $twoFactorRequired = false;

    public string $twoFactorOtp = '';

    public bool $twoFactorOtpSent = false;

    // TOTP Authenticator Setup Flow
    public string $totpSetupStep = '';

    public string $totpSecret = '';

    public string $totpQrCode = '';

    public string $totpVerificationCode = '';

    /** @var array<int, string> */
    public array $totpBackupCodes = [];

    // TOTP Management
    public bool $totpEnabled = false;

    public int $availableBackupCodes = 0;

    public string $totpDisableCode = '';

    public string $regenerateBackupCodesCode = '';

    public bool $showBackupCodesModal = false;

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->twoFactorEnabled = $user->two_factor_enabled;
        $this->twoFactorRequired = $user->isDev();
        $this->totpEnabled = $user->totp_enabled;
        $this->availableBackupCodes = $user->getAvailableBackupCodesCount();
    }

    // ============================================
    // PASSWORD CHANGE METHODS
    // ============================================

    /**
     * Send OTP for password change.
     */
    public function sendPasswordOtp(TwoFactorService $twoFactorService): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $twoFactorService->generateAndSendOTP($user->email);

            $this->passwordOtpSent = true;

            session()->flash('password_otp_sent', __('synauth::profile.password.otp_sent'));
        } catch (\Exception $e) {
            $this->addError('passwordOtp', __('synauth::profile.password.otp_failed'));
        }
    }

    /**
     * Update password with OTP verification.
     */
    public function updatePassword(UserService $userService): void
    {
        $this->validate([
            'newPassword' => [
                'required',
                'string',
                'confirmed',
                new StrongPasswordRule,
            ],
            'passwordOtp' => ['required', 'digits:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $userService->updatePassword($user, $this->newPassword, $this->passwordOtp);

            if ($result) {
                session()->flash('success', __('synauth::profile.password.updated'));

                // Reset form
                $this->reset(['newPassword', 'newPassword_confirmation', 'passwordOtp', 'passwordOtpSent']);
            } else {
                $this->addError('passwordOtp', __('synauth::profile.password.invalid_otp'));
            }
        } catch (\Exception $e) {
            $this->addError('password', __('synauth::profile.password.update_failed'));
        }
    }

    // ============================================
    // TWO-FACTOR AUTHENTICATION METHODS
    // ============================================

    /**
     * Show enable 2FA modal.
     */
    public function showEnable2faModal(): void
    {
        $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
        $this->dispatch('open-modal-enable-2fa');
    }

    /**
     * Show disable 2FA modal.
     */
    public function showDisable2faModal(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isDev()) {
            session()->flash('error', __('synauth::profile.2fa.disable_dev_warning'));

            return;
        }

        $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
        $this->dispatch('open-modal-disable-2fa');
    }

    /**
     * Cancel 2FA modals.
     */
    public function cancel2faModal(): void
    {
        $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
    }

    /**
     * Send OTP for 2FA enable/disable.
     */
    public function send2faOtp(TwoFactorService $twoFactorService): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $twoFactorService->generateAndSendOTP($user->email);

            $this->twoFactorOtpSent = true;

            session()->flash('2fa_otp_sent', __('synauth::profile.password.otp_sent'));
        } catch (\Exception $e) {
            $this->addError('twoFactorOtp', __('synauth::profile.password.otp_failed'));
        }
    }

    /**
     * Enable two-factor authentication.
     */
    public function enable2fa(UserService $userService): void
    {
        $this->validate([
            'twoFactorOtp' => ['required', 'digits:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $userService->enableTwoFactor($user, $this->twoFactorOtp);

            if ($result) {
                session()->flash('success', __('synauth::profile.2fa.enable_success'));

                $this->dispatch('close-modal-enable-2fa');
                $this->twoFactorEnabled = true;
                $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
            } else {
                $this->addError('twoFactorOtp', __('synauth::profile.password.invalid_otp'));
            }
        } catch (\Exception $e) {
            $this->addError('twoFactorOtp', __('synauth::profile.2fa.enable_failed'));
        }
    }

    /**
     * Disable two-factor authentication.
     */
    public function disable2fa(UserService $userService): void
    {
        $this->validate([
            'twoFactorOtp' => ['required', 'digits:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $userService->disableTwoFactor($user, $this->twoFactorOtp);

            if ($result) {
                session()->flash('success', __('synauth::profile.2fa.disable_success'));

                $this->dispatch('close-modal-disable-2fa');
                $this->twoFactorEnabled = false;
                $this->reset(['twoFactorOtp', 'twoFactorOtpSent']);
            } else {
                $this->addError('twoFactorOtp', __('synauth::profile.password.invalid_otp'));
            }
        } catch (\Exception $e) {
            $this->addError('twoFactorOtp', __('synauth::profile.2fa.disable_failed'));
        }
    }

    // ============================================
    // TOTP AUTHENTICATOR METHODS
    // ============================================

    /**
     * Start TOTP setup - Generate secret and QR code.
     */
    public function startTotpSetup(TwoFactorService $twoFactorService): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $twoFactorService->generateTotpSecret($user);

            $this->totpSecret = $result['secret'];
            $this->totpQrCode = $result['qr_code'];
            $this->totpSetupStep = 'qr';

            $this->dispatch('open-modal-totp-setup');
        } catch (\Exception $e) {
            session()->flash('error', __('synauth::profile.totp.setup_failed'));
        }
    }

    /**
     * Proceed to verification step.
     */
    public function proceedToVerifyTotp(): void
    {
        $this->totpSetupStep = 'verify';
    }

    /**
     * Complete TOTP setup - Verify code and activate.
     */
    public function completeTotpSetup(TwoFactorService $twoFactorService): void
    {
        $this->validate([
            'totpVerificationCode' => ['required', 'digits:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $twoFactorService->verifyAndActivateTotp($user, $this->totpVerificationCode);

            if ($result['success']) {
                $this->totpBackupCodes = $result['backup_codes'];
                $this->totpSetupStep = 'complete';
                $this->totpEnabled = true;
                $this->availableBackupCodes = count($this->totpBackupCodes);
            } else {
                $this->addError('totpVerificationCode', $result['message'] ?? __('synauth::profile.totp.invalid_code'));
            }
        } catch (\Exception $e) {
            $this->addError('totpVerificationCode', __('synauth::profile.totp.activation_failed'));
        }
    }

    /**
     * Finish TOTP setup - Close modal and reset.
     */
    public function finishTotpSetup(): void
    {
        $this->reset([
            'totpSetupStep',
            'totpSecret',
            'totpQrCode',
            'totpVerificationCode',
            'totpBackupCodes',
        ]);

        $this->dispatch('close-modal-totp-setup');

        session()->flash('success', __('synauth::profile.totp.setup_success'));
    }

    /**
     * Cancel TOTP setup modal.
     */
    public function cancelTotpSetup(): void
    {
        /** @var User $user */
        $user = Auth::user();

        // If TOTP setup was initiated but not completed, clear the secret
        $cleared = false;
        if ($this->totpSetupStep === 'qr' || $this->totpSetupStep === 'verify') {
            $user->update(['totp_secret' => null]);
            $cleared = true;
        }

        if ($cleared) {
            SynAuth::logActivity(
                $user->id,
                'totp.setup_cancelled',
                'Cancelled TOTP setup at step: '.$this->totpSetupStep,
                'auth.profile'
            );
        }

        $this->reset([
            'totpSetupStep',
            'totpSecret',
            'totpQrCode',
            'totpVerificationCode',
            'totpBackupCodes',
        ]);

        $this->dispatch('close-modal-totp-setup');
    }

    /**
     * Show disable TOTP modal.
     */
    public function showDisableTotpModal(): void
    {
        $this->reset(['totpDisableCode']);
        $this->dispatch('open-modal-disable-totp');
    }

    /**
     * Disable TOTP authentication.
     */
    public function disableTotp(TwoFactorService $twoFactorService): void
    {
        $this->validate([
            'totpDisableCode' => ['required', 'string', 'min:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $twoFactorService->disableTotp($user, $this->totpDisableCode);

            if ($result['success']) {
                session()->flash('success', __('synauth::profile.totp.disable_success'));

                $this->dispatch('close-modal-disable-totp');
                $this->totpEnabled = false;
                $this->availableBackupCodes = 0;
                $this->reset(['totpDisableCode']);
            } else {
                $this->addError('totpDisableCode', $result['message'] ?? __('synauth::profile.totp.invalid_code'));
            }
        } catch (\Exception $e) {
            $this->addError('totpDisableCode', __('synauth::profile.totp.disable_failed'));
        }
    }

    /**
     * Show regenerate backup codes modal.
     */
    public function showRegenerateBackupCodesModal(): void
    {
        $this->reset(['regenerateBackupCodesCode', 'totpBackupCodes', 'showBackupCodesModal']);
        $this->dispatch('open-modal-regenerate-backup-codes');
    }

    /**
     * Regenerate backup codes.
     */
    public function regenerateBackupCodes(TwoFactorService $twoFactorService): void
    {
        $this->validate([
            'regenerateBackupCodesCode' => ['required', 'string', 'min:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $twoFactorService->regenerateBackupCodes($user, $this->regenerateBackupCodesCode);

            if ($result['success']) {
                $this->totpBackupCodes = $result['backup_codes'];
                $this->showBackupCodesModal = true;
                $this->availableBackupCodes = count($this->totpBackupCodes);
                $this->reset(['regenerateBackupCodesCode']);

                session()->flash('success', __('synauth::profile.totp.backup_codes_regenerated'));
            } else {
                $this->addError('regenerateBackupCodesCode', $result['message'] ?? __('synauth::profile.totp.invalid_code'));
            }
        } catch (\Exception $e) {
            $this->addError('regenerateBackupCodesCode', __('synauth::profile.totp.regenerate_failed'));
        }
    }

    /**
     * Close backup codes modal after viewing.
     */
    public function closeBackupCodesModal(): void
    {
        $this->reset(['totpBackupCodes', 'showBackupCodesModal']);
        $this->dispatch('close-modal-regenerate-backup-codes');
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('synauth::livewire.profile.security')
            ->layout($this->layoutView())
            ->title(page_title(__('synauth::profile.security')));
    }
}
