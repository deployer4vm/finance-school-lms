<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Rules\StrongPasswordRule;
use VmEngine\SynAuth\Services\InvitationService;
use VmEngine\SynAuth\Traits\NeedsGuestLayout;

/**
 * The page an invitation email links to: the invited user chooses their password.
 * Later Livewire requests don't carry the link, so the user id and stamp are locked
 * and the link is checked again on submit.
 */
class AcceptInvitation extends Component
{
    use NeedsGuestLayout;

    #[Locked]
    public int $userId = 0;

    #[Locked]
    public string $stamp = '';

    /** One of the InvitationService::STATE_* constants. */
    #[Locked]
    public string $state = InvitationService::STATE_INVALID;

    /** Shown read-only; also feeds StrongPasswordRule's name/email checks. */
    #[Locked]
    public string $name = '';

    #[Locked]
    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(InvitationService $invitations, int $user, string $stamp): void
    {
        abort_unless($invitations->isEnabled(), 404);

        $this->userId = $user;
        $this->stamp = $stamp;
        $this->checkLink($invitations);
    }

    public function accept(InvitationService $invitations): void
    {
        abort_unless($invitations->isEnabled(), 404);

        $user = $this->checkLink($invitations);

        if ($user === null) {
            return;
        }

        $this->validate([
            'password' => ['required', 'confirmed', new StrongPasswordRule],
        ]);

        $invitations->accept($user, $this->password);

        session()->flash('success', __('synauth::invitations.accept.success'));
        $this->redirectRoute('auth.login', navigate: true);
    }

    public function render(): View
    {
        return view('synauth::livewire.accept-invitation')
            ->layout($this->layoutView())
            ->title(page_title(__('synauth::invitations.accept.title')));
    }

    /**
     * Re-check the link and return the invited user while it is still valid.
     */
    private function checkLink(InvitationService $invitations): ?User
    {
        $user = User::query()->find($this->userId);
        $this->state = $invitations->linkState($user, $this->stamp);

        if ($user === null || $this->state !== InvitationService::STATE_VALID) {
            $this->reset('name', 'email', 'password', 'password_confirmation');

            return null;
        }

        $this->name = $user->name;
        $this->email = $user->email;

        return $user;
    }
}
