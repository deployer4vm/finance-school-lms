<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\SynAuth\Services\TwoFactorService;

class TwoFactorSettings extends Component
{
    public bool $twoFactorEnabled = false;

    public bool $canDisable = true;

    public bool $showEnableForm = false;

    public bool $showDisableForm = false;

    public string $verificationCode = '';

    public string $password = '';

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->twoFactorEnabled = $user->two_factor_enabled;

        $twoFactorService = app(TwoFactorService::class);
        $this->canDisable = $twoFactorService->canDisable($user);
    }

    /**
     * Start the process to enable 2FA.
     */
    public function startEnable(TwoFactorService $twoFactorService): void
    {
        $this->reset(['successMessage', 'errorMessage', 'verificationCode']);

        $result = $twoFactorService->enable(Auth::user());

        if ($result['success']) {
            $this->successMessage = $result['message'];
            $this->showEnableForm = true;
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Verify code and complete 2FA enablement.
     */
    public function enable(TwoFactorService $twoFactorService): void
    {
        $this->validate([
            'verificationCode' => ['required', 'string', 'size:6'],
        ]);

        $this->reset(['successMessage', 'errorMessage']);

        $result = $twoFactorService->verifyAndEnable(Auth::user(), $this->verificationCode);

        if ($result['success']) {
            $this->successMessage = $result['message'];
            $this->twoFactorEnabled = true;
            $this->showEnableForm = false;
            $this->verificationCode = '';
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Show the disable 2FA form.
     */
    public function startDisable(): void
    {
        $this->reset(['successMessage', 'errorMessage', 'password']);
        $this->showDisableForm = true;
    }

    /**
     * Disable 2FA after password verification.
     */
    public function disable(TwoFactorService $twoFactorService): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        $this->reset(['successMessage', 'errorMessage']);

        $result = $twoFactorService->disable(Auth::user(), $this->password);

        if ($result['success']) {
            $this->successMessage = $result['message'];
            $this->twoFactorEnabled = false;
            $this->showDisableForm = false;
            $this->password = '';
        } else {
            $this->errorMessage = $result['message'];
            $this->password = '';
        }
    }

    /**
     * Cancel enable form.
     */
    public function cancelEnable(): void
    {
        $this->showEnableForm = false;
        $this->verificationCode = '';
        $this->reset(['successMessage', 'errorMessage']);
    }

    /**
     * Cancel disable form.
     */
    public function cancelDisable(): void
    {
        $this->showDisableForm = false;
        $this->password = '';
        $this->reset(['successMessage', 'errorMessage']);
    }

    /**
     * Resend verification code.
     */
    public function resendCode(TwoFactorService $twoFactorService): void
    {
        $this->reset(['successMessage', 'errorMessage']);

        $result = $twoFactorService->enable(Auth::user());

        if ($result['success']) {
            $this->successMessage = 'A new verification code has been sent to your email.';
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('synauth::livewire.two-factor-settings')
            ->title(page_title(__('synauth::auth.2fa.title')));
    }
}
