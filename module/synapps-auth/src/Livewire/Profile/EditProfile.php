<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Profile;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Rules\UsernameRule;
use VmEngine\SynAuth\Services\UserService;
use VmEngine\SynAuth\Traits\HasExtensibleProperties;
use VmEngine\SynAuth\Traits\ResolvesPageLayout;

class EditProfile extends Component
{
    use HasExtensibleProperties;
    use ResolvesPageLayout;
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $username = '';

    public ?string $newEmail = null;

    /** @var TemporaryUploadedFile|null */
    public $avatar = null;

    public ?string $avatarPreview = null;

    public bool $hasPendingEmailChange = false;

    public ?string $pendingEmail = null;

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        // Refresh user from database to get latest data
        $user->refresh();

        $this->name = $user->name;
        $this->email = $this->newEmail = $user->email;
        $this->username = $user->username ?? '';
        $this->avatarPreview = $user->avatar_url.'?'.time(); // Cache bust
        $this->hasPendingEmailChange = ! empty($user->pending_email);
        $this->pendingEmail = $user->pending_email;

        // Load extension data
        $this->loadExtensionData($user);
    }

    /**
     * Update profile (name, username, and avatar).
     */
    public function updateProfile(UserService $userService): void
    {
        $mode = config('synapps.auth.login_credential', 'email');

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'], // 5MB max
        ];

        // Add username validation if required by mode
        if (in_array($mode, ['username', 'both'], true)) {
            /** @var User $user */
            $user = Auth::user();

            $rules['username'] = [
                'required',
                'string',
                new UsernameRule,
                'unique:users,username,'.$user->id,
            ];
        }

        // Merge extension validation rules
        $rules = array_merge($rules, $this->extensionRules());

        // Get extension validation messages
        $messages = $this->extensionMessages();

        $this->validate($rules, $messages);

        /** @var User $user */
        $user = Auth::user();

        $data = [
            'name' => $this->name,
        ];

        // Add username if provided
        if (! empty($this->username)) {
            $data['username'] = $this->username;
        }

        // Handle avatar upload
        if ($this->avatar) {
            // Validate max image dimensions (1500x1500)
            try {
                $image = getimagesize($this->avatar->getRealPath());
                if ($image && ($image[0] > 1500 || $image[1] > 1500)) {
                    $this->addError('avatar', 'Image dimensions exceed maximum of 1500x1500px.');

                    return;
                }
            } catch (\Exception $e) {
                $this->addError('avatar', __('synauth::profile.profile.avatar_invalid'));

                return;
            }

            $data['avatar'] = $this->avatar;
        }

        // Merge extension data
        $data = array_merge($data, $this->getExtensionData());

        try {
            $avatarWasUploaded = isset($data['avatar']);

            $userService->updateProfile($user, $data);

            session()->flash('success', __('synauth::profile.profile.updated'));

            // If avatar was uploaded, do a full page refresh to update navigation
            if ($avatarWasUploaded) {
                $this->redirect(route('auth.profile.edit'), navigate: false);
            } else {
                // Just refresh component state for name changes
                $this->avatar = null;
                $this->mount();
            }
        } catch (\Exception $e) {
            $this->addError('profile', __('synauth::profile.profile.update_failed').' Error: '.$e->getMessage());
        }
    }

    /**
     * Initiate email change confirmation dialog.
     */
    public function requestEmailChange(): void
    {
        // Reset any previous errors
        $this->resetValidation('newEmail');

        // Check if email has changed
        if (! $this->newEmail || $this->newEmail === $this->email) {
            $this->addError('newEmail', 'Please enter a different email address.');

            return;
        }

        // Validate new email
        $this->validate([
            'newEmail' => ['required', 'email', 'max:255', 'different:email', 'unique:users,email'],
        ]);

        // Open the modal using browser event
        $this->dispatch('open-modal-email-change');
    }

    /**
     * Cancel email change confirmation.
     */
    public function cancelEmailChangeConfirm(): void
    {
        $this->newEmail = null;
        $this->resetValidation('newEmail');
    }

    /**
     * Confirm and request email change with verification.
     */
    public function confirmEmailChange(UserService $userService): void
    {
        if (! $this->newEmail) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $userService->requestEmailChange($user, $this->newEmail);

            if ($result) {
                session()->flash('success', __('synauth::profile.email_change.verification_sent', ['email' => $this->newEmail]));

                // Close modal
                $this->dispatch('close-modal-email-change');

                $this->newEmail = null;

                // Refresh to show pending email notice
                $this->mount();
            } else {
                $this->addError('newEmail', __('synauth::profile.profile.email_taken'));
            }
        } catch (\Exception $e) {
            $this->addError('newEmail', __('synauth::profile.email_change.verification_failed'));
        }
    }

    /**
     * Cancel pending email change request.
     */
    public function cancelPendingEmailChange(UserService $userService): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $userService->cancelEmailChange($user);

            session()->flash('success', __('synauth::profile.email_change.cancelled'));

            $this->mount();
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to cancel email change.');
        }
    }

    /**
     * Remove avatar.
     */
    public function removeAvatar(UserService $userService): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $userService->deleteAvatar($user);

            session()->flash('success', __('synauth::profile.profile.avatar_removed'));

            // Full page refresh to update navigation
            $this->redirect(route('auth.profile.edit'), navigate: false);
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to remove avatar.');
        }
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('synauth::livewire.profile.edit-profile')
            ->layout($this->layoutView())
            ->title(page_title(__('synauth::profile.edit_profile')));
    }
}
