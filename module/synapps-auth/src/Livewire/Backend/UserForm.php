<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Rules\StrongPasswordRule;
use VmEngine\SynAuth\Rules\UsernameRule;
use VmEngine\SynAuth\Services\InvitationService;
use VmEngine\SynAuth\Services\UserService;
use VmEngine\SynAuth\Traits\HasExtensibleProperties;

class UserForm extends Component
{
    use HasExtensibleProperties;

    public ?int $userId = null;

    public ?User $user = null;

    public string $name = '';

    public string $email = '';

    public string $username = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** @var array<int, int> */
    public array $roles = [];

    public int $status = User::STATUS_ACTIVE;

    public bool $email_verified = false;

    public bool $two_factor_enabled = false;

    public bool $password_change_required = false;

    public bool $password_expiry_enabled = false;

    public ?int $password_expiry_days = null;

    public bool $isEditMode = false;

    /** Create mode, features.invitations on: email an invitation instead of typing a password. */
    public bool $inviteByEmail = true;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $mode = config('synapps.auth.login_credential', 'email');

        $rules = [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email'.($this->userId ? ','.$this->userId : ''),
            ],
            'roles.*' => 'exists:roles,id',
            'status' => 'required|integer|in:'.User::STATUS_INACTIVE.','.User::STATUS_ACTIVE.','.User::STATUS_BANNED,
            'email_verified' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'password_expiry_enabled' => 'boolean',
            'password_expiry_days' => 'nullable|integer|min:1|max:3650',
        ];

        // Add username validation if required by mode
        if (in_array($mode, ['username', 'both'], true)) {
            $rules['username'] = [
                'required',
                'string',
                new UsernameRule,
                'unique:users,username'.($this->userId ? ','.$this->userId : ''),
            ];
        }

        // Merge extension validation rules
        $rules = array_merge($rules, $this->extensionRules());

        // Password is required for new users, optional for editing
        $rules['roles'] = [
            'required',
            'array',
            'min:1',
            function ($attribute, $value, $fail) {
                $actor = Auth::user();
                $actorRoleHighestLevel = $actor->highestRole()->level ?? 99;
                $selectedRoleHighestLevel = Role::whereIn('id', $value)->min('level');
                if ($actorRoleHighestLevel > $selectedRoleHighestLevel) {
                    $fail(__('synauth::users.validation.roles_invalid_level'));
                }
            },
        ];
        if (! $this->isEditMode && ! $this->sendsInvitation()) {
            $rules['password'] = [
                'required',
                'confirmed',
                new StrongPasswordRule,
            ];
        } else {
            // $rules['password'] = [
            //     'nullable',
            //     'confirmed',
            //     Password::min(8)
            //         ->mixedCase()
            //         ->numbers()
            //         ->symbols(),
            // ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        $messages = [
            'name.required' => __('synauth::users.validation.name_required'),
            'email.required' => __('synauth::users.validation.email_required'),
            'email.email' => __('synauth::users.validation.email_invalid'),
            'email.unique' => __('synauth::users.validation.email_unique'),
            'username.required' => __('synauth::users.validation.username_required'),
            'username.unique' => __('synauth::users.validation.username_unique'),
            'password.required' => __('synauth::users.validation.password_required'),
            'password.confirmed' => __('synauth::users.validation.password_confirmed'),
            'roles.required' => __('synauth::users.validation.roles_required'),
            'roles.min' => __('synauth::users.validation.roles_min'),
        ];

        // Merge extension validation messages
        return array_merge($messages, $this->extensionMessages());
    }

    public function mount(UserService $userService, ?int $userId = null): void
    {
        $actor = Auth::user();

        // Check create permission for new users
        if (! $userId && ! $actor->can('auth.users.create')) {
            session()->flash('error', __('synauth::users.messages.no_permission_create'));
            $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);

            return;
        }

        // Load existing user if editing
        if ($userId) {
            $this->userId = $userId;
            $this->user = User::with('roles')->findOrFail($userId);
            $this->isEditMode = true;

            // Check update permission
            if (! $actor->can('auth.users.update')) {
                session()->flash('error', __('synauth::users.messages.no_permission_update'));
                $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);

                return;
            }

            // Check if actor can modify this user
            if (! $userService->canModifyUser($actor, $this->user)) {
                session()->flash('error', __('synauth::users.messages.cannot_modify_user'));
                $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);

                return;
            }

            // Populate form fields
            $this->name = $this->user->name;
            $this->email = $this->user->email;
            $this->username = $this->user->username ?? '';
            $this->roles = $this->user->roles->pluck('id')->toArray();
            $this->status = $this->user->status;
            $this->email_verified = $this->user->email_verified_at !== null;
            $this->two_factor_enabled = $this->user->two_factor_enabled;
            $this->password_change_required = $this->user->password_change_required;
            $this->password_expiry_enabled = $this->user->password_expiry_enabled;
            $this->password_expiry_days = $this->user->password_expiry_days;

            // Load extension data
            $this->loadExtensionData($this->user);
        } else {
            // Default values for new user
            $this->status = User::STATUS_ACTIVE;
            $this->email_verified = false;
            $this->two_factor_enabled = false;
        }
    }

    public function save(UserService $userService): void
    {
        $this->validate();

        try {
            $data = [
                'name' => $this->name,
                'email' => $this->email,
                'roles' => $this->roles,
                'status' => $this->status,
                'email_verified' => $this->email_verified,
                'two_factor_enabled' => $this->two_factor_enabled,
                'password_change_required' => $this->password_change_required,
                'password_expiry_enabled' => $this->password_expiry_enabled,
                'password_expiry_days' => $this->password_expiry_days,
            ];

            // Add username if provided
            if (! empty($this->username)) {
                $data['username'] = $this->username;
            }

            $sendsInvitation = $this->sendsInvitation();

            if ($sendsInvitation) {
                $data['invite'] = true;
            } elseif (! empty($this->password)) {
                $data['password'] = $this->password;
            }

            // Merge extension data
            $data = array_merge($data, $this->getExtensionData());

            if ($this->isEditMode) {
                // Update existing user
                $userService->update($this->user, $data);

                session()->flash('success', __('synauth::users.messages.user_updated', ['name' => $this->name]));
            } else {
                // Create new user
                $user = $userService->create($data);
                $actor = Auth::user();

                if (! $sendsInvitation) {
                    session()->flash('success', __('synauth::users.messages.user_created', ['name' => $this->name]));
                } elseif (app(InvitationService::class)->invite($user, $actor instanceof User ? $actor : null)) {
                    session()->flash('success', __('synauth::invitations.messages.created_and_sent', ['name' => $this->name, 'email' => $this->email]));
                } else {
                    session()->flash('warning', __('synauth::invitations.messages.send_failed', ['name' => $this->name]));
                }
            }

            $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);
        } catch (Exception $e) {
            // An exception that renders itself carries its own response: the host's plan/quota guard throws one
            // that renders as a 422 with an upgrade payload. Flattening it into a flash means that response
            // never reaches the browser, so the user sees a form that did nothing and no reason why.
            if (method_exists($e, 'render')) {
                throw $e;
            }

            session()->flash('error', __('synauth::users.messages.save_failed').': '.$e->getMessage());
        }
    }

    public function cancel(): void
    {
        $this->redirectRoute(backend_route('auth.users.index', nameOnly: true), navigate: true);
    }

    /**
     * True when the new user will get an invitation email instead of a typed password.
     */
    public function sendsInvitation(): bool
    {
        return ! $this->isEditMode && $this->inviteByEmail && app(InvitationService::class)->isEnabled();
    }

    /**
     * Edit mode: email a fresh invitation link; older links stop working.
     */
    public function resendInvitation(UserService $userService, InvitationService $invitations): void
    {
        $user = $this->user;
        $actor = Auth::user();

        if ($user === null || ! $actor instanceof User || ! $actor->can('auth.users.update') || ! $userService->canModifyUser($actor, $user)) {
            abort(403);
        }

        if ($user->invited_at === null) {
            return;
        }

        $sent = $invitations->invite($user, $actor);
        $user->refresh();

        $this->dispatch('notify', [
            'variant' => $sent ? 'success' : 'danger',
            'title' => $sent ? __('synauth::invitations.notify.sent_title') : __('synauth::invitations.notify.failed_title'),
            'message' => $sent
                ? __('synauth::invitations.messages.resent', ['email' => $user->email])
                : __('synauth::invitations.messages.resend_failed'),
        ]);
    }

    public function render(UserService $userService, InvitationService $invitations): View
    {
        $actor = Auth::user();
        // Eager load actor's roles to prevent N+1 in getAvailableRolesForUser
        $actor->loadMissing('roles');
        $availableRoles = $userService->getAvailableRolesForUser($actor);

        $statusOptions = [
            ['value' => (string) User::STATUS_ACTIVE, 'label' => __('synauth::users.status.active')],
            ['value' => (string) User::STATUS_INACTIVE, 'label' => __('synauth::users.status.inactive')],
            ['value' => (string) User::STATUS_BANNED, 'label' => __('synauth::users.status.banned')],
        ];

        synav()->setActiveMenu('auth.users');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('auth::menu.be.users'),
            icon: 'ph ph-users',
            url: backend_route('auth.users.index'),
        )->add(
            label: $this->isEditMode ? __('synauth::users.edit_user') : __('synauth::users.create_user'),
        );

        return view('synauth::livewire.backend.user-form', [
            'availableRoles' => $availableRoles,
            'statusOptions' => $statusOptions,
            'breadcrumbs' => $breadcrumbs,
            'isDevUser' => $this->user?->isDev() ?? false,
            'invitationExpiresAt' => $this->user !== null ? $invitations->expiresAt($this->user) : null,
        ])->title(page_title($this->isEditMode ? __('synauth::users.edit_user') : __('synauth::users.create_user')));
    }
}
