<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Traits\NeedsGuestLayout;

class ForgotPassword extends Component
{
    use NeedsGuestLayout;

    public string $credential = '';

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        // Redirect if already authenticated
        if (Auth::check()) {
            $this->redirectRoute(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true), navigate: true);
        }
    }

    /**
     * Send password reset link.
     */
    public function sendResetLink(AuthService $authService): void
    {
        $mode = config('synapps.auth.login_credential', 'email');

        $rules = [
            'credential' => $this->getCredentialValidationRules($mode),
        ];

        $this->validate($rules);

        $this->successMessage = null;
        $this->errorMessage = null;

        $result = $authService->sendResetLink($this->credential);

        if ($result['success']) {
            $this->successMessage = $result['message'];
            $this->credential = '';
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Get validation rules for credential field based on mode.
     *
     * @return list<string>
     */
    protected function getCredentialValidationRules(string $mode): array
    {
        switch ($mode) {
            case 'username':
            case 'both':
                return ['required', 'string', 'max:255'];
            case 'email':
            default:
                return ['required', 'string', 'email', 'max:255'];
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        $view = 'synauth::livewire.forgot-password';
        if (view()->exists('synapps::components.layout.forgot-password')) {
            $view = 'synapps::components.layout.forgot-password';
        }

        /** @var view-string $view */
        return view($view)
            ->layout($this->layoutView())
            ->title(page_title(__('synauth::auth.password_reset.request_title')));
    }
}
