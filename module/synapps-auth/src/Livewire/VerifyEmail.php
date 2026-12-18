<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Traits\NeedsGuestLayout;

class VerifyEmail extends Component
{
    use NeedsGuestLayout;

    public string $email = '';

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    public bool $emailSent = false;

    public function mount(): void
    {
        // If user is authenticated and already verified, redirect to dashboard
        if (Auth::check() && Auth::user()?->hasVerifiedEmail()) {
            $this->redirectRoute(config('synapps.auth.routes.after_login'), navigate: true);

            return;
        }

        // Pre-fill email if user is authenticated but not verified
        if (Auth::check() && Auth::user()) {
            $this->email = Auth::user()->email;
        }

        // Check if we should show the verification sent message
        if (session()->has('verification_sent')) {
            $this->successMessage = session('verification_sent');
            $this->emailSent = true;
        }
    }

    /**
     * Resend the email verification notification.
     */
    public function resendVerificationEmail(AuthService $authService): void
    {
        $this->successMessage = null;
        $this->errorMessage = null;

        // Validate email
        $this->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $result = $authService->resendVerificationEmail($this->email);

        if ($result['success']) {
            $this->successMessage = $result['message'];
            $this->emailSent = true;
        } else {
            $this->errorMessage = $result['message'];
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        $view = 'synauth::livewire.verify-email';
        if (view()->exists('synapps::components.layout.verify-email')) {
            $view = 'synapps::components.layout.verify-email';
        }

        /** @var view-string $view */
        return view($view)
            ->layout($this->layoutView())
            ->title(page_title(__('synauth::auth.verify_email.title')));
    }
}
