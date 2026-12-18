<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use VmEngine\SynAuth\Enums\LoginFailureReason;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Rules\RecaptchaRule;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\PasskeyService;
use VmEngine\SynAuth\Services\PasskeyVerificationFailed;
use VmEngine\SynAuth\Services\RecaptchaService;
use VmEngine\SynAuth\Traits\NeedsGuestLayout;
use VmEngine\SynAuth\Traits\ResolvesAfterLoginRedirect;

class Login extends Component
{
    use NeedsGuestLayout;
    use ResolvesAfterLoginRedirect;

    private const int PASSKEY_ATTEMPTS_PER_MINUTE = 10;

    public string $credential = '';

    public string $password = '';

    public bool $remember = false;

    public bool $requires2FA = false;

    /**
     * Set only server-side after the password step; locked so the browser
     * cannot point the 2FA step at another account.
     */
    #[Locked]
    public ?int $pendingUserId = null;

    public string $twoFactorCode = '';

    public string $twoFactorMethod = '';

    public bool $showBackupCodeInput = false;

    public ?string $errorMessage = null;

    /** IP-block warning shown under a failed sign-in (AuthService::invalidCredentialsResponse). */
    public ?string $warningMessage = null;

    public ?string $resendMessage = null;

    public string $recaptchaToken = '';

    public function mount(): void
    {
        // Redirect if already authenticated
        if (Auth::check()) {
            $this->redirectRoute($this->resolveAfterLoginRoute(), navigate: true);
        }
    }

    /**
     * Attempt to log the user in.
     */
    public function login(AuthService $authService, RecaptchaService $recaptchaService): void
    {
        $mode = config('synapps.auth.login_credential', 'email');

        $rules = [
            'credential' => $this->getCredentialValidationRules($mode),
            'password' => ['required', 'string'],
        ];

        // Add reCAPTCHA validation if enabled
        $isRecaptchaEnabled = $recaptchaService->isEnabledForPage('login');
        if ($isRecaptchaEnabled) {
            $rules['recaptchaToken'] = [
                'required',
                new RecaptchaRule($recaptchaService, 'login'),
            ];
        }

        try {
            $this->validate($rules);
        } catch (ValidationException $e) {
            // Reset reCAPTCHA widget on validation failure (token was consumed by validation)
            if ($isRecaptchaEnabled) {
                $this->recaptchaToken = '';
                $this->dispatch('reset-recaptcha-login');
            }

            throw $e;
        }

        $this->errorMessage = null;
        $this->warningMessage = null;

        $result = $authService->login($this->credential, $this->password, $this->remember);

        if ($result['success']) {
            session()->flash('success', $result['message']);
            $this->redirect($this->resolveAfterLoginRedirectUrl(), navigate: true);

            return;
        }

        // Handle email verification requirement
        if (isset($result['requires_verification']) && $result['requires_verification']) {
            session()->flash('info', $result['message']);
            $this->redirectRoute('auth.verification.notice', navigate: true);

            return;
        }

        // Handle 2FA requirement - reset reCAPTCHA as token was consumed
        if (isset($result['requires_2fa']) && $result['requires_2fa']) {
            $this->requires2FA = true;
            $this->pendingUserId = $result['user_id'];
            $this->twoFactorMethod = $result['two_factor_method'] ?? 'email';

            // Reset reCAPTCHA since we're staying on page
            if ($isRecaptchaEnabled) {
                $this->recaptchaToken = '';
                $this->dispatch('reset-recaptcha-login');
            }

            return;
        }

        // Handle errors - reCAPTCHA token was consumed during validation, need new one
        $this->errorMessage = $result['message'];

        $this->warningMessage = $result['warning'] ?? null;

        // Clear password and reset reCAPTCHA (token was consumed)
        $this->password = '';
        $this->recaptchaToken = '';
        if ($isRecaptchaEnabled) {
            $this->dispatch('reset-recaptcha-login');
        }
    }

    /**
     * Verify 2FA code and complete login.
     */
    public function verify2FA(AuthService $authService): void
    {
        // Validate based on input type (6 digits for TOTP/Email OTP, or backup code format)
        $this->validate([
            'twoFactorCode' => ['required', 'string', 'min:6'],
        ]);

        $this->errorMessage = null;

        $result = $authService->verify2FA($this->pendingUserId, $this->twoFactorCode, $this->remember);

        if ($result['success']) {
            session()->flash('success', $result['message']);
            $this->redirect($this->resolveAfterLoginRedirectUrl(), navigate: true);

            return;
        }

        $this->errorMessage = $result['message'];
        $this->twoFactorCode = '';
    }

    /**
     * Sign-in options JSON for navigator.credentials.get() (button and autofill).
     * Returns an empty string when this IP is rate limited. Renderless: it changes no
     * component state, and a re-render would morph the form under the waiting Alpine call.
     */
    #[Renderless]
    public function passkeyLoginOptions(): string
    {
        $passkeys = app(PasskeyService::class);
        abort_unless($passkeys->isEnabled(), 404);

        if ($this->passkeyRateLimited()) {
            return '';
        }

        return $passkeys->loginOptions();
    }

    /**
     * Finish a passkey sign-in with the browser's credential.toJSON() (as a JSON string).
     * A verified passkey is both factors, so there is no 2FA step.
     */
    public function loginWithPasskey(string $credentialJson): void
    {
        $passkeys = app(PasskeyService::class);
        abort_unless($passkeys->isEnabled(), 404);

        $this->errorMessage = null;

        if ($this->passkeyRateLimited()) {
            $this->errorMessage = __('synauth::passkeys.login.throttled');

            return;
        }

        $authService = app(AuthService::class);

        try {
            $user = $passkeys->verifyLogin($credentialJson)->user;
        } catch (PasskeyVerificationFailed $exception) {
            Log::debug('Passkey sign-in failed', ['reason' => $exception->getMessage()]);
            $email = $exception->userId === null ? '' : (string) User::query()->whereKey($exception->userId)->value('email');
            $authService->recordFailedAttempt($email, LoginFailureReason::InvalidPasskey->value, $exception->userId);
            $this->errorMessage = __('synauth::passkeys.login.failed');

            return;
        }

        if ($user === null) {
            $this->errorMessage = __('synauth::passkeys.login.failed');

            return;
        }

        $result = $authService->loginWithPasskey($user, $this->remember);

        if ($result['success']) {
            session()->flash('success', $result['message']);
            $this->redirect($this->resolveAfterLoginRedirectUrl(), navigate: true);

            return;
        }

        if (! empty($result['requires_verification'])) {
            session()->flash('info', $result['message']);
            $this->redirectRoute('auth.verification.notice', navigate: true);

            return;
        }

        $this->errorMessage = $result['message'];
    }

    /**
     * Counts one passkey request for this IP; true once the per-minute limit is reached.
     * (Livewire calls bypass route throttling, so this is the limit.)
     */
    private function passkeyRateLimited(): bool
    {
        $key = 'synauth-passkey:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::PASSKEY_ATTEMPTS_PER_MINUTE)) {
            return true;
        }

        RateLimiter::hit($key, 60);

        return false;
    }

    /**
     * Resend OTP code (only for email OTP, not TOTP).
     */
    public function resendOtp(AuthService $authService): void
    {
        $this->errorMessage = null;
        $this->resendMessage = null;

        // Only allow resend for email OTP
        if ($this->twoFactorMethod === 'totp') {
            $this->errorMessage = 'Cannot resend code for authenticator app. Please enter the code from your app.';

            return;
        }

        if (! $this->pendingUserId) {
            $this->errorMessage = 'Session expired. Please log in again.';

            return;
        }

        $result = $authService->resendOtp($this->pendingUserId);

        if ($result['success']) {
            $this->resendMessage = $result['message'];
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Toggle backup code input.
     */
    public function toggleBackupCodeInput(): void
    {
        $this->showBackupCodeInput = ! $this->showBackupCodeInput;
        $this->twoFactorCode = '';
        $this->errorMessage = null;
    }

    /**
     * Cancel 2FA and go back to login.
     */
    public function cancel2FA(): void
    {
        $this->requires2FA = false;
        $this->pendingUserId = null;
        $this->twoFactorCode = '';
        $this->twoFactorMethod = '';
        $this->showBackupCodeInput = false;
        $this->errorMessage = null;
        $this->resendMessage = null;
        $this->password = '';
    }

    /**
     * Get validation rules for credential field based on mode.
     *
     * @return list<string>
     */
    protected function getCredentialValidationRules(string $mode): array
    {
        switch ($mode) {
            case 'email':
                return ['required', 'string', 'email', 'max:255'];
            case 'username':
                return ['required', 'string', 'max:255'];
            case 'both':
                return ['required', 'string', 'max:255'];
            default:
                return ['required', 'string', 'email', 'max:255'];
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        $view = 'synauth::livewire.login';
        if (view()->exists('synapps::components.layout.login')) {
            $view = 'synapps::components.layout.login';
        }

        /** @var view-string $view */
        return view($view)
            ->layout($this->layoutView())
            ->title(page_title(__('synauth::auth.login.title')));
    }
}
