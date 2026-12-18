<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Rules\StrongPasswordRule;
use VmEngine\SynAuth\Services\UserService;
use VmEngine\SynAuth\Traits\NeedsGuestLayout;
use VmEngine\SynAuth\Traits\ResolvesAfterLoginRedirect;

/**
 * Forced password change for users whose password an admin flagged as
 * temporary or whose password expired. Reached via the RequirePasswordChange
 * middleware.
 */
class ForcePasswordChange extends Component
{
    use NeedsGuestLayout;
    use ResolvesAfterLoginRedirect;

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        if (! $this->currentUser()->mustChangePassword()) {
            $this->redirect($this->resolveAfterLoginRedirectUrl());
        }
    }

    public function save(UserService $userService): void
    {
        $user = $this->currentUser();

        // Only users who must change their password may skip the OTP that the profile password change requires
        abort_unless($user->mustChangePassword(), 403);

        $this->validate([
            'password' => [
                'required',
                'confirmed',
                new StrongPasswordRule,
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (is_string($value) && Hash::check($value, $user->password)) {
                        $fail(__('synauth::auth.password_change.same_as_current'));
                    }
                },
            ],
        ]);

        $userService->changeRequiredPassword($user, $this->password);

        session()->flash('success', __('synauth::auth.password_change.success'));
        // Full load, not wire:navigate: the target may use a different layout (frontend vs guest)
        $this->redirect($this->resolveAfterLoginRedirectUrl());
    }

    public function render(): View
    {
        return view('synauth::livewire.force-password-change', [
            'isExpired' => ! $this->currentUser()->password_change_required,
        ])
            ->layout($this->layoutView())
            ->title(page_title(__('synauth::auth.password_change.title')));
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
