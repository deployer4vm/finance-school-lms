<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;
use VmEngine\SynAuth\Models\Passkey;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\PasskeyRemoved;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\PasskeyService;
use VmEngine\SynAuth\Services\UserService;

/**
 * Admin panel on the user edit page: list and remove a user's passkeys (lost/stolen device).
 * Every action re-checks auth.users.update and UserService::canModifyUser().
 */
class UserPasskeys extends Component
{
    #[Locked]
    public int $userId;

    public function mount(int $userId): void
    {
        $this->userId = $userId;
        $this->managedUser();
    }

    public function remove(string $token): void
    {
        $user = $this->managedUser();
        $passkeyId = Passkey::validateDeleteToken($token);
        $passkey = $passkeyId === false ? null : $user->passkeys()->find((int) $passkeyId);

        if ($passkey === null) {
            $this->notify('danger', __('synauth::passkeys.invalid_delete_token'));

            return;
        }

        $passkey->delete();
        $this->recordRemoval($user, [$passkey->name]);
        $this->dispatch('synapse-confirmed');
        $this->notify('success', __('synauth::passkeys.admin.removed'));
    }

    /**
     * Acts on the locked user only, so no id or token is sent from the browser.
     */
    public function removeAll(): void
    {
        $user = $this->managedUser();
        /** @var list<string> $names */
        $names = $user->passkeys()->pluck('name')->all();

        if ($names === []) {
            return;
        }

        $user->passkeys()->delete();
        $this->recordRemoval($user, $names);
        $this->dispatch('synapse-confirmed');
        $this->notify('success', __('synauth::passkeys.admin.all_removed'));
    }

    /**
     * @return Collection<int, Passkey>
     */
    #[Computed]
    public function passkeys(): Collection
    {
        return $this->managedUser()->passkeys()->latest()->get();
    }

    public function render(): View
    {
        return view('synauth::livewire.backend.user-passkeys');
    }

    /**
     * @param  list<string>  $names
     */
    private function recordRemoval(User $user, array $names): void
    {
        /** @var User $actor */
        $actor = Auth::user();

        app(AuthService::class)->logActivity(
            $user->id,
            'passkey.removed',
            count($names).' passkey(s) removed by '.$actor->name,
            'auth.users',
            'auth',
            ['passkeys' => $names],
            ['removed_by' => $actor->id],
        );

        try {
            $user->notify(new PasskeyRemoved($names, removedByAdministrator: true));
        } catch (Throwable $exception) {
            report($exception);
        }

        unset($this->passkeys);
    }

    private function managedUser(): User
    {
        $actor = Auth::user();
        abort_unless(
            $actor instanceof User && $actor->can('auth.users.update') && app(PasskeyService::class)->isEnabled(),
            403,
        );

        $user = User::query()->findOrFail($this->userId);
        abort_unless(app(UserService::class)->canModifyUser($actor, $user), 403);

        return $user;
    }

    private function notify(string $variant, string $message): void
    {
        $this->dispatch('notify', [
            'variant' => $variant,
            'title' => $variant === 'success'
                ? __('synauth::passkeys.success_title')
                : __('synauth::passkeys.error_title'),
            'message' => $message,
        ]);
    }
}
