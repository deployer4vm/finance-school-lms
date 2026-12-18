<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Profile;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;
use VmEngine\SynAuth\Models\Passkey;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\PasskeyAdded;
use VmEngine\SynAuth\Notifications\PasskeyRemoved;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\OtpProtectionService;
use VmEngine\SynAuth\Services\PasskeyService;
use VmEngine\SynAuth\Services\PasskeyVerificationFailed;
use VmEngine\SynAuth\Traits\WithOtpProtection;

/**
 * The current user's passkeys on the Security page: add (after an OTP check), rename, remove.
 */
class Passkeys extends Component
{
    use WithOtpProtection;

    private const string OTP_PURPOSE = 'passkey-add';

    #[Locked]
    public ?int $renamingPasskeyId = null;

    public string $renameName = '';

    /**
     * Step 1: a hijacked session must not be able to add its own passkey, so ask for the OTP first.
     */
    public function addPasskey(): void
    {
        $this->currentUser();
        $this->requireOtp(self::OTP_PURPOSE);
    }

    /**
     * Step 2: the OTP passed; hand the registration options to the browser.
     */
    #[On('otp-verified')]
    public function handleOtpVerified(string $token, string $purpose): void
    {
        if ($purpose !== self::OTP_PURPOSE) {
            return;
        }

        $user = $this->currentUser();
        $tokenData = app(OtpProtectionService::class)->validateActionToken($token, $user->id);

        if ($tokenData === false || $tokenData['purpose'] !== self::OTP_PURPOSE) {
            $this->notify('danger', __('synauth::otp_protect.invalid_code'));

            return;
        }

        $this->dispatch('synauth-passkey-register', options: app(PasskeyService::class)->registrationOptions($user));
    }

    /**
     * Step 3: the browser created the credential; verify, save, log, email, then offer a rename.
     */
    public function finishRegistration(string $credentialJson): void
    {
        $user = $this->currentUser();

        try {
            $passkey = app(PasskeyService::class)->verifyRegistration($user, $credentialJson);
        } catch (PasskeyVerificationFailed $exception) {
            Log::debug('Passkey registration failed', ['reason' => $exception->getMessage()]);
            $this->notify('danger', __('synauth::passkeys.profile.add_failed'));

            return;
        }

        app(AuthService::class)->logActivity($user->id, 'passkey.added', 'Passkey "'.$passkey->name.'" added', 'auth.profile');
        $this->sendSecurityNotice($user, new PasskeyAdded($passkey->name, request()->ip(), request()->userAgent()));
        $this->notify('success', __('synauth::passkeys.profile.added'));

        unset($this->passkeys);
        $this->startRename($passkey->id);
    }

    /**
     * The browser reported InvalidStateError: this device is already registered.
     */
    public function reportDuplicateDevice(): void
    {
        $this->notify('warning', __('synauth::passkeys.profile.duplicate_device'));
    }

    public function startRename(int $passkeyId): void
    {
        $passkey = $this->ownPasskey($passkeyId);

        $this->renamingPasskeyId = $passkey->id;
        $this->renameName = $passkey->name;
        $this->resetValidation();
        $this->dispatch('open-modal-passkey-rename');
    }

    public function saveRename(): void
    {
        $this->validate(['renameName' => ['required', 'string', 'max:100']]);

        $passkey = $this->ownPasskey((int) $this->renamingPasskeyId);
        $before = $passkey->name;
        $passkey->update(['name' => $this->renameName]);

        app(AuthService::class)->logActivity(
            $passkey->user_id,
            'passkey.renamed',
            'Passkey "'.$before.'" renamed to "'.$passkey->name.'"',
            'auth.profile',
            'auth',
            ['name' => $before],
            ['name' => $passkey->name],
        );

        $this->reset('renamingPasskeyId', 'renameName');
        unset($this->passkeys);
        $this->dispatch('close-modal-passkey-rename');
        $this->notify('success', __('synauth::passkeys.profile.renamed'));
    }

    public function remove(string $token): void
    {
        $user = $this->currentUser();
        $passkeyId = Passkey::validateDeleteToken($token);
        $passkey = $passkeyId === false ? null : $user->passkeys()->find((int) $passkeyId);

        if ($passkey === null) {
            $this->notify('danger', __('synauth::passkeys.invalid_delete_token'));

            return;
        }

        $passkey->delete();

        app(AuthService::class)->logActivity(
            $user->id,
            'passkey.removed',
            'Passkey "'.$passkey->name.'" removed',
            'auth.profile',
            'auth',
            ['passkeys' => [$passkey->name]],
        );
        $this->sendSecurityNotice($user, new PasskeyRemoved([$passkey->name], removedByAdministrator: false));
        unset($this->passkeys);
        $this->dispatch('synapse-confirmed');
        $this->notify('success', __('synauth::passkeys.profile.removed'));
    }

    /**
     * @return Collection<int, Passkey>
     */
    #[Computed]
    public function passkeys(): Collection
    {
        return $this->currentUser()->passkeys()->latest()->get();
    }

    public function render(): View
    {
        return view('synauth::livewire.profile.passkeys');
    }

    private function currentUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && app(PasskeyService::class)->isEnabled(), 404);

        return $user;
    }

    private function ownPasskey(int $passkeyId): Passkey
    {
        $passkey = $this->currentUser()->passkeys()->find($passkeyId);
        abort_if($passkey === null, 404);

        return $passkey;
    }

    /**
     * Email the user; a mail failure is reported but never undoes the change.
     */
    private function sendSecurityNotice(User $user, Notification $notification): void
    {
        try {
            $user->notify($notification);
        } catch (Throwable $exception) {
            report($exception);
        }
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
