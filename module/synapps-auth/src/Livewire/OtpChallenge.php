<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\OtpProtectionService;

class OtpChallenge extends Component
{
    public string $otpCode = '';

    public string $otpMethod = '';

    public bool $otpSent = false;

    public bool $showBackupCodeInput = false;

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    public ?string $intendedUrl = null;

    public ?string $backUrl = null;

    protected string $challengeLayout = 'guest';

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $service = app(OtpProtectionService::class);

        $this->otpMethod = $service->getUserOtpMethod($user);
        $this->intendedUrl = session('otp_protect.intended_url');
        $this->backUrl = session('otp_protect.back_url');
        $this->challengeLayout = session(
            'otp_protect.layout',
            $service->getDefaultChallengeLayout()
        );

        // If no intended URL, redirect to dashboard
        if (! $this->intendedUrl) {
            $this->redirect($this->defaultRedirectUrl());
        }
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
     * Verify the OTP code and redirect to the intended URL.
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

        $intendedUrl = session('otp_protect.intended_url');
        $isSessionRefresh = session('otp_protect.session_refresh') === true;

        if ($isSessionRefresh) {
            app(AuthService::class)->stamp2FAVerified($user);
            $service->logActivity($user->id, 'otp_session_refresh_verified', 'OTP session refresh verified');
        } else {
            $rememberMinutes = (int) session('otp_protect.remember_minutes', $service->getDefaultRememberMinutes());

            if ($rememberMinutes > 0 && is_string($intendedUrl) && $intendedUrl !== '') {
                $service->markIntendedUrlVerified($intendedUrl);
            }

            $service->logActivity($user->id, 'otp_challenge_verified', 'OTP challenge verified for route access');
        }

        session()->forget([
            'otp_protect.intended_url',
            'otp_protect.remember_minutes',
            'otp_protect.layout',
            'otp_protect.back_url',
            'otp_protect.session_refresh',
        ]);

        $this->redirect($this->intendedUrl ?? $this->defaultRedirectUrl());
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
     * Go back to the previous page.
     */
    public function goBack(): void
    {
        $backUrl = $this->backUrl;

        // Clean up session
        session()->forget([
            'otp_protect.intended_url',
            'otp_protect.remember_minutes',
            'otp_protect.layout',
            'otp_protect.back_url',
            'otp_protect.session_refresh',
        ]);

        $this->redirect($this->resolveBackUrl($backUrl));
    }

    /**
     * Resolve a safe back URL, falling back to the default dashboard when
     * the referer is missing, off-origin, or points at the challenge itself.
     */
    protected function resolveBackUrl(?string $backUrl): string
    {
        if ($backUrl && $this->isSafeReturnUrl($backUrl)) {
            $challengeUrl = route('auth.otp-challenge');

            if (rtrim($backUrl, '/') !== rtrim($challengeUrl, '/')) {
                return $backUrl;
            }
        }

        return $this->defaultRedirectUrl();
    }

    /**
     * Confirm $url is same-origin with the app, comparing scheme and host
     * exactly (not a string prefix — `str_starts_with($url, url('/'))` would
     * accept `http://{app-host}.attacker.com/...` or
     * `http://{app-host}@attacker.com/...` since `url('/')` has no trailing
     * slash to anchor the host boundary).
     */
    private function isSafeReturnUrl(string $url): bool
    {
        $parsed = parse_url($url);
        $appParsed = parse_url(url('/'));

        return ($parsed['scheme'] ?? '') === ($appParsed['scheme'] ?? '')
            && ($parsed['host'] ?? '') === ($appParsed['host'] ?? '');
    }

    /**
     * Build the default redirect URL using the `backend_route()` helper so the
     * configured `after_login` route name resolves with the backend prefix.
     */
    protected function defaultRedirectUrl(): string
    {
        $routeName = config('synapps.auth.routes.after_login', 'home.dashboard');

        return backend_route($routeName);
    }

    public function render(): View
    {
        $layout = $this->challengeLayout;

        return view('synauth::livewire.otp-challenge')
            ->layout(theme_service()->resolveThemeLayout($layout))
            ->title(page_title(__('synauth::otp_protect.page_title')));
    }
}
