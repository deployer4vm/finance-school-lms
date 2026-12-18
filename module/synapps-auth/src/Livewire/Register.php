<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use VmEngine\SynAuth\Rules\RecaptchaRule;
use VmEngine\SynAuth\Rules\StrongPasswordRule;
use VmEngine\SynAuth\Rules\UsernameRule;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\RecaptchaService;
use VmEngine\SynAuth\Traits\HasExtensibleProperties;
use VmEngine\SynAuth\Traits\NeedsGuestLayout;

class Register extends Component
{
    use HasExtensibleProperties;
    use NeedsGuestLayout;

    public string $name = '';

    public string $email = '';

    public string $username = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $showPassword = false;

    public ?string $errorMessage = null;

    public string $recaptchaToken = '';

    public function mount(): void
    {
        // Redirect if already authenticated
        if (Auth::check()) {
            $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);
        }

        // Check if registration is enabled
        if (! config('synapps.auth.features.registration', true)) {
            abort(404);
        }
    }

    /**
     * Handle user registration.
     */
    public function register(AuthService $authService, RecaptchaService $recaptchaService): void
    {
        $mode = config('synapps.auth.login_credential', 'email');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => [
                'required',
                'string',
                'confirmed',
                new StrongPasswordRule,
            ],
        ];

        // Add username validation if required by mode
        if (in_array($mode, ['username', 'both'], true)) {
            $rules['username'] = [
                'required',
                'string',
                new UsernameRule,
                'unique:users,username',
            ];
        }

        // Merge extension validation rules
        $rules = array_merge($rules, $this->extensionRules());

        // Add reCAPTCHA validation if enabled
        $isRecaptchaEnabled = $recaptchaService->isEnabledForPage('register');
        if ($isRecaptchaEnabled) {
            $rules['recaptchaToken'] = [
                'required',
                new RecaptchaRule($recaptchaService, 'register'),
            ];
        }

        // Get extension validation messages
        $messages = $this->extensionMessages();

        try {
            $this->validate($rules, $messages);
        } catch (ValidationException $e) {
            // Reset reCAPTCHA widget on validation failure (token was consumed by validation)
            if ($isRecaptchaEnabled) {
                $this->recaptchaToken = '';
                $this->dispatch('reset-recaptcha-register');
            }

            throw $e;
        }

        $this->errorMessage = null;

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
        ];

        // Add username if provided
        if (! empty($this->username)) {
            $data['username'] = $this->username;
        }

        // Merge extension data
        $data = array_merge($data, $this->getExtensionData());

        $result = $authService->register($data);

        if ($result['success']) {
            session()->flash('success', $result['message']);

            // Redirect based on configuration
            if (
                ! config('synapps.auth.features.email_verification', true) &&
                config('synapps.auth.features.auto_login_after_registration', true)
            ) {
                $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);
            } else {
                $this->redirectRoute('auth.login', navigate: true);
            }

            return;
        }

        // Handle errors - reCAPTCHA token was consumed during validation, need new one
        $this->errorMessage = $result['message'];
        $this->recaptchaToken = '';
        if ($isRecaptchaEnabled) {
            $this->dispatch('reset-recaptcha-register');
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        $view = 'synauth::livewire.register';
        if (view()->exists('synapps::components.layout.register')) {
            $view = 'synapps::components.layout.register';
        }

        /** @var view-string $view */
        return view($view)
            ->layout($this->layoutView())
            ->title(page_title(__('synauth::auth.register.title')));
    }
}
