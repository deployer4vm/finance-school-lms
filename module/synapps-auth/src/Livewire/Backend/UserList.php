<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\Synapse\Traits\RemembersQueryParams;
use VmEngine\Synapse\Traits\WithSortablePagination;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\ImpersonationService;
use VmEngine\SynAuth\Services\UserPermissionService;
use VmEngine\SynAuth\Services\UserService;
use VmEngine\SynAuth\Traits\WithOtpProtection;

class UserList extends Component
{
    use RemembersQueryParams;
    use WithOtpProtection;
    use WithPagination;
    use WithSortablePagination;

    #[Url()]
    public string $search = '';

    #[Url()]
    public ?string $filterRole = null;

    #[Url()]
    public ?string $filterStatus = null;

    #[Url()]
    public ?string $filterEmailVerified = null;

    #[Url()]
    public ?string $filterBlocked = null;

    #[Url()]
    public ?string $filter2FA = null;

    #[Url()]
    public bool $showTrashed = false;

    public ?string $userToDelete = null;

    #[Locked]
    public ?int $userIdPendingPermanentDelete = null;

    public ?int $userToBan = null;

    public string $banReason = '';

    /**
     * Actor's highest role, memoized for the current request only.
     *
     * Private properties aren't rehydrated by Livewire between requests, so this
     * must be lazily recomputed via actorHighestRole() rather than set once in mount().
     */
    private ?Role $actorHighestRole = null;

    private bool $actorHighestRoleResolved = false;

    /**
     * @return array<int, string>
     */
    protected function rememberedParams(): array
    {
        return ['search', 'filterRole', 'filterStatus', 'filterEmailVerified', 'filterBlocked', 'filter2FA', 'showTrashed', 'sortField', 'sortDirection'];
    }

    /**
     * @return array<int, string>
     */
    protected function allowedSortFields(): array
    {
        return ['created_at', 'name', 'email', 'username'];
    }

    public function mount(): void
    {
        // Default sort field (WithSortablePagination's own default is 'id'; this
        // is overridden after mount() by RemembersQueryParams if a session value exists).
        $this->sortField = 'created_at';

        // Check if user has permission to view users
        if (! Auth::user()->can('auth.users.read')) {
            session()->flash('error', __('synauth::users.messages.no_permission'));
            $this->redirectRoute(backend_route('home.dashboard', nameOnly: true), navigate: true);
        }

        // Eager load actor's roles for performance
        Auth::user()->load('roles');

        if ($this->filterRole !== null && ! $this->isRoleFilterAllowed((int) $this->filterRole)) {
            $this->filterRole = null;
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function updating(): void
    {
        // Reset 'all' filters to null
        if ($this->filterStatus === 'all') {
            $this->filterStatus = null;
        }
        if ($this->filterEmailVerified === 'all') {
            $this->filterEmailVerified = null;
        }
        if ($this->filterBlocked === 'all') {
            $this->filterBlocked = null;
        }
        if ($this->filter2FA === 'all') {
            $this->filter2FA = null;
        }
    }

    public function updatedFilterRole(): void
    {
        if ($this->filterRole !== null && ! $this->isRoleFilterAllowed((int) $this->filterRole)) {
            $this->filterRole = null;
        }
    }

    /**
     * Whether the actor is allowed to filter the user list by the given role.
     *
     * Mirrors RoleService::getRoleList()'s hierarchy rule: non-dev actors may only
     * filter by roles at their own level or a strictly higher level number (lower privilege).
     */
    private function isRoleFilterAllowed(int $roleId): bool
    {
        if (Auth::user()->isDev()) {
            return true;
        }

        $actorHighestRole = $this->actorHighestRole();

        if (! $actorHighestRole) {
            return false;
        }

        $role = Role::find($roleId);

        return $role !== null && $role->level >= $actorHighestRole->level;
    }

    /**
     * Actor's highest role, memoized for the lifetime of the current request only.
     */
    private function actorHighestRole(): ?Role
    {
        if (! $this->actorHighestRoleResolved) {
            /** @var User $actor */
            $actor = Auth::user();
            $this->actorHighestRole = $actor->isDev()
                ? Role::query()->where('slug', 'dev')->first() : $actor->highestRole();
            $this->actorHighestRoleResolved = true;
        }

        return $this->actorHighestRole;
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterRole', 'filterStatus', 'filterEmailVerified', 'filterBlocked', 'filter2FA']);
        $this->resetPage();
        $this->forgetRememberedParams();
    }

    public function toggleStatus(int $userId, UserService $userService): void
    {
        try {
            $user = User::findOrFail($userId);
            $actor = Auth::user();

            if (! $userService->canModifyUser($actor, $user)) {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.cannot_modify_user'),
                ]);

                return;
            }

            if ($user->isDev()) {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.cannot_modify_dev'),
                ]);

                return;
            }

            if ($user->isBanned()) {
                $this->dispatch('notify', [
                    'variant' => 'warning',
                    'title' => 'Warning',
                    'message' => __('synauth::users.messages.cannot_toggle_banned'),
                ]);

                return;
            }

            $success = $userService->toggleStatus($user, $actor);

            if ($success) {
                unset($this->users);

                $this->dispatch('notify', [
                    'variant' => 'success',
                    'title' => 'Success',
                    'message' => __('synauth::users.messages.status_toggled'),
                ]);
            } else {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.toggle_failed'),
                ]);
            }
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::users.messages.user_not_found'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function confirmBan(int $userId): void
    {
        $this->userToBan = $userId;
        $this->banReason = '';
    }

    public function cancelBan(): void
    {
        $this->userToBan = null;
        $this->banReason = '';
    }

    public function banUser(UserService $userService): void
    {
        if (! $this->userToBan) {
            return;
        }

        try {
            $user = User::findOrFail($this->userToBan);
            $actor = Auth::user();

            if (! $userService->canModifyUser($actor, $user)) {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.cannot_modify_user'),
                ]);

                return;
            }

            if ($user->isDev()) {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.cannot_ban_dev'),
                ]);

                return;
            }

            $success = $userService->ban($user, $actor, $this->banReason ?: null);

            if ($success) {
                unset($this->users);

                $this->dispatch('synapse-confirmed');
                $this->dispatch('notify', [
                    'variant' => 'success',
                    'title' => 'Success',
                    'message' => __('synauth::users.messages.user_banned'),
                ]);
                $this->dispatch('close-modal-ban-user');
                $this->userToBan = null;
                $this->banReason = '';
            } else {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.ban_failed'),
                ]);
            }
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::users.messages.user_not_found'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function unbanUser(int $userId, UserService $userService): void
    {
        try {
            $user = User::findOrFail($userId);
            $actor = Auth::user();

            $success = $userService->unban($user, $actor);

            if ($success) {
                unset($this->users);

                $this->dispatch('synapse-confirmed');
                $this->dispatch('notify', [
                    'variant' => 'success',
                    'title' => 'Success',
                    'message' => __('synauth::users.messages.user_unbanned'),
                ]);
            } else {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.unban_failed'),
                ]);
            }
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::users.messages.user_not_found'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Dev only: switch the session to the given user.
     */
    public function impersonate(int $userId, ImpersonationService $impersonation): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $target = User::find($userId);

        if ($target === null || ! $impersonation->canImpersonate($actor, $target)) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::impersonation.messages.not_allowed'),
            ]);

            return;
        }

        $impersonation->start($actor, $target);

        $this->redirect('/');
    }

    public function canImpersonate(User $target): bool
    {
        /** @var User $actor */
        $actor = Auth::user();
        // Called once per row: load the actor's roles once so isDev() doesn't query each time.
        $actor->loadMissing('roles');

        return app(ImpersonationService::class)->canImpersonate($actor, $target);
    }

    public function confirmDelete(string $token): void
    {
        $this->userToDelete = $token;
    }

    public function cancelDelete(): void
    {
        $this->userToDelete = null;
    }

    public function deleteUser(UserService $userService): void
    {
        if (! $this->userToDelete) {
            return;
        }

        try {
            $id = User::validateDeleteToken($this->userToDelete);
            if (! $id) {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.invalid_delete_token'),
                ]);

                return;
            }
            $user = User::findOrFail($id);
            $actor = Auth::user();

            if ($user->highestRole()->level < $actor->highestRole()->level && ! $actor->isDev()) {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.cannot_modify_user'),
                ]);

                return;
            }

            // Prevent self-deletion
            if ($user->id === $actor->id) {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.cannot_delete_self'),
                ]);

                return;
            }

            $success = $userService->delete($user, $actor);

            if ($success) {
                unset($this->users);

                $this->dispatch('synapse-confirmed');
                $this->dispatch('notify', [
                    'variant' => 'success',
                    'title' => 'Success',
                    'message' => __('synauth::users.messages.user_deleted'),
                ]);
                $this->userToDelete = null;
            } else {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.delete_failed'),
                ]);
            }
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::users.messages.user_not_found'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function restoreUser(int $userId, UserService $userService): void
    {
        try {
            $user = User::withTrashed()->findOrFail($userId);
            $actor = Auth::user();

            $success = $userService->restore($user, $actor);

            if ($success) {
                unset($this->users);

                $this->dispatch('notify', [
                    'variant' => 'success',
                    'title' => 'Success',
                    'message' => __('synauth::users.messages.user_restored'),
                ]);
            } else {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.restore_failed'),
                ]);
            }
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::users.messages.user_not_found'),
            ]);
        }
    }

    /**
     * Start the permanent-delete flow: verify the actor is a dev, remember which
     * user is targeted, then require the actor to verify their own OTP before
     * executePermanentDelete() actually runs.
     */
    public function confirmPermanentDelete(string $token): void
    {
        $actor = Auth::user();

        if (! $actor->isDev()) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::users.messages.cannot_modify_user'),
            ]);

            return;
        }

        $userId = User::validateDeleteToken($token);

        if ($userId === false) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::users.messages.invalid_delete_token'),
            ]);

            return;
        }

        $this->userIdPendingPermanentDelete = (int) $userId;
        $this->requireOtp('permanent-delete-user');
    }

    #[On('otp-verified')]
    public function handleOtpVerified(string $token, string $purpose, UserService $userService): void
    {
        if ($purpose !== 'permanent-delete-user') {
            return;
        }

        if (! $this->validateOtpToken($token)) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::otp_protect.invalid_code'),
            ]);

            return;
        }

        $this->executePermanentDelete($userService);
    }

    private function executePermanentDelete(UserService $userService): void
    {
        $userId = $this->userIdPendingPermanentDelete;
        $this->userIdPendingPermanentDelete = null;

        if ($userId === null) {
            return;
        }

        try {
            $user = User::withTrashed()->findOrFail($userId);
            $actor = Auth::user();

            if (! $actor->isDev()) {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::users.messages.cannot_modify_user'),
                ]);

                return;
            }

            $result = $userService->permanentlyDelete($user, $actor);

            if ($result['success']) {
                unset($this->users);

                $this->dispatch('notify', [
                    'variant' => 'success',
                    'title' => 'Success',
                    'message' => __('synauth::users.messages.user_permanently_deleted'),
                ]);
            } else {
                $message = $result['blocking'] !== []
                    ? __('synauth::users.messages.permanent_delete_blocked', ['tables' => implode(', ', $result['blocking'])])
                    : __('synauth::users.messages.permanent_delete_failed');

                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => $message,
                ]);
            }
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::users.messages.user_not_found'),
            ]);
        }
    }

    /**
     * Whether the authenticated actor may manage this user's direct permissions.
     */
    public function canEditUserPermissions(User $targetUser): bool
    {
        /** @var User $actor */
        $actor = Auth::user();

        return app(UserPermissionService::class)->canEditPermissions($actor, $targetUser);
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed()]
    public function users(): LengthAwarePaginator
    {
        $query = User::query()->with(['roles'])->where('is_api_user', false);

        if ($this->showTrashed) {
            $query->onlyTrashed();
        }

        // Apply search filter
        if (! empty($this->search) && strlen($this->search) >= 2) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")
                    ->orWhere('username', 'like', "%{$this->search}%");
            });
        }

        // Apply role filter
        if (! empty($this->filterRole)) {
            $query->whereHas('roles', function ($q) {
                $q->where('roles.id', $this->filterRole);
            });
        }

        // Apply status filter
        if ($this->filterStatus !== null && $this->filterStatus !== 'all') {
            $query->where('status', (int) $this->filterStatus);
        }

        // Apply email verified filter
        if ($this->filterEmailVerified !== null && $this->filterEmailVerified !== 'all') {
            if ($this->filterEmailVerified === 'verified') {
                $query->whereNotNull('email_verified_at');
            } else {
                $query->whereNull('email_verified_at');
            }
        }

        // Apply blocked filter
        if ($this->filterBlocked !== null && $this->filterBlocked !== 'all') {
            if ($this->filterBlocked === 'blocked') {
                $query->whereNotNull('blocked_until')
                    ->where('blocked_until', '>', now());
            } else {
                $query->where(function ($q) {
                    $q->whereNull('blocked_until')
                        ->orWhere('blocked_until', '<=', now());
                });
            }
        }

        // Apply 2FA filter
        if ($this->filter2FA !== null && $this->filter2FA !== 'all') {
            $query->where('two_factor_enabled', $this->filter2FA === 'enabled');
        }

        // CRITICAL: For non-dev users, only show users with same or lower role level
        $actorHighestRole = $this->actorHighestRole();
        if (! Auth::user()->isDev() && $actorHighestRole) {
            $query->whereHas('roles', function ($q) use ($actorHighestRole) {
                $q->where('level', '>=', $actorHighestRole->level);
            });
        }

        // Apply sorting
        $sortDirection = $this->validatedSortDirection() === 'asc' ? 'asc' : 'desc';
        $query->orderBy($this->validatedSortField(), $sortDirection);

        return $query->paginate($this->perPage)->onEachSide(1);
    }

    public function render(UserService $userService): View
    {
        $actor = Auth::user();
        $roles = $userService->getFilterableRoles($actor);

        $statusOptions = [
            ['value' => 'all', 'label' => __('synauth::users.filters.all')],
            ['value' => (string) User::STATUS_ACTIVE, 'label' => __('synauth::users.filters.active')],
            ['value' => (string) User::STATUS_INACTIVE, 'label' => __('synauth::users.filters.inactive')],
            ['value' => (string) User::STATUS_BANNED, 'label' => __('synauth::users.filters.banned')],
        ];

        $verifiedOptions = [
            ['value' => 'all', 'label' => __('synauth::users.filters.all')],
            ['value' => 'verified', 'label' => __('synauth::users.filters.verified')],
            ['value' => 'unverified', 'label' => __('synauth::users.filters.unverified')],
        ];

        $blockedOptions = [
            ['value' => 'all', 'label' => __('synauth::users.filters.all')],
            ['value' => 'blocked', 'label' => __('synauth::users.filters.blocked')],
            ['value' => 'not_blocked', 'label' => __('synauth::users.filters.not_blocked')],
        ];

        $twoFAOptions = [
            ['value' => 'all', 'label' => __('synauth::users.filters.all')],
            ['value' => 'enabled', 'label' => __('synauth::users.filters.2fa_enabled')],
            ['value' => 'disabled', 'label' => __('synauth::users.filters.2fa_disabled')],
        ];

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('auth::menu.be.users'),
            icon: 'ph ph-users',
        );

        synav()->setActiveMenu('auth.users');

        return view('synauth::livewire.backend.user-list', [
            'roles' => $roles,
            'statusOptions' => $statusOptions,
            'verifiedOptions' => $verifiedOptions,
            'blockedOptions' => $blockedOptions,
            'twoFAOptions' => $twoFAOptions,
            'breadcrumbs' => $breadcrumbs,
            'userService' => $userService,
        ])->title(page_title(__('auth::menu.be.users')));
    }
}
