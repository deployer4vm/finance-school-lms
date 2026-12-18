<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Traits\NeedsGuestLayout;

class ResetPassword extends Component
{
    use NeedsGuestLayout;

    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public bool $tokenValid = false;

    public function mount(AuthService $authService, string $token = '', string $email = ''): void
    {
        // Redirect if already authenticated
        if (Auth::check()) {
            $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);

            return;
        }

        // Get email from parameter or query string
        if (empty($email)) {
            $email = request()->query('email', '');
        }

        $this->token = $token;
        $this->email = $email;

        // Validate token
        $this->tokenValid = $authService->validateToken($email, $token);

        if (! $this->tokenValid) {
            $this->errorMessage = 'Invalid or expired reset token. Please request a new password reset link.';
        }
    }

    /**
     * Reset the user's password.
     */
    public function resetPassword(AuthService $authService): void
    {
        if (! $this->tokenValid) {
            $this->errorMessage = 'Invalid or expired reset token.';

            return;
        }

        $this->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]+$/',
                'confirmed',
            ],
        ], [
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
            'password.confirmed' => 'Password confirmation does not match.',
        ]);

        $this->successMessage = null;
        $this->errorMessage = null;

        $result = $authService->resetPassword($this->email, $this->password, $this->token);

        if ($result['success']) {
            session()->flash('success', $result['message']);
            $this->redirectRoute('auth.login', navigate: true);

            return;
        }

        $this->errorMessage = $result['message'];

        // Mark token as invalid if error
        if (in_array($result['error'] ?? '', ['invalid_token', 'token_expired'])) {
            $this->tokenValid = false;
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        $view = 'synauth::livewire.reset-password';
        if (view()->exists('synapps::components.layout.reset-password')) {
            $view = 'synapps::components.layout.reset-password';
        }

        /** @var view-string $view */
        return view($view)
            ->layout($this->layoutView())
            ->title(page_title(__('synauth::auth.password_reset.reset_title')));
    }
}
