<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\Synapse\Traits\RemembersQueryParams;
use VmEngine\Synapse\Traits\WithSortablePagination;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\UserService;

class ApiUserList extends Component
{
    use RemembersQueryParams;
    use WithPagination;
    use WithSortablePagination;

    #[Url()]
    public string $search = '';

    #[Url()]
    public ?string $filterRole = null;

    #[Url()]
    public ?string $filterStatus = null;

    public ?string $userToDelete = null;

    /**
     * @return list<string>
     */
    protected function rememberedParams(): array
    {
        return ['search', 'filterRole', 'filterStatus', 'sortField', 'sortDirection'];
    }

    /**
     * @return list<string>
     */
    protected function allowedSortFields(): array
    {
        return ['created_at', 'name', 'email'];
    }

    public function mount(): void
    {
        // Default sort field (WithSortablePagination's own default is 'id'; this
        // is overridden after mount() by RemembersQueryParams if a session value exists).
        $this->sortField = 'created_at';

        if (! Auth::user()->can('auth.api_users.read')) {
            session()->flash('error', __('synauth::api_users.messages.no_permission'));
            $this->redirectRoute(backend_route('home.dashboard', nameOnly: true), navigate: true);
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function updating(): void
    {
        if ($this->filterStatus === 'all') {
            $this->filterStatus = null;
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterRole', 'filterStatus']);
        $this->resetPage();
        $this->forgetRememberedParams();
    }

    public function toggleStatus(int $userId, UserService $userService): void
    {
        try {
            $user = User::findOrFail($userId);
            $actor = Auth::user();

            if (! $user->isApiUser()) {
                return;
            }

            $success = $userService->toggleStatus($user, $actor);

            if ($success) {
                $this->dispatch('notify', [
                    'variant' => 'success',
                    'title' => 'Success',
                    'message' => __('synauth::api_users.messages.status_toggled'),
                ]);
            } else {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::api_users.messages.toggle_failed'),
                ]);
            }
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::api_users.messages.user_not_found'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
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
                    'message' => __('synauth::api_users.messages.user_not_found'),
                ]);

                return;
            }
            $user = User::findOrFail($id);
            $actor = Auth::user();

            if (! $user->isApiUser()) {
                return;
            }

            $success = $userService->deleteApiUser($user, $actor);

            if ($success) {
                $this->dispatch('synapse-confirmed');
                $this->dispatch('notify', [
                    'variant' => 'success',
                    'title' => 'Success',
                    'message' => __('synauth::api_users.messages.api_user_deleted'),
                ]);
                $this->userToDelete = null;
            } else {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => 'Error',
                    'message' => __('synauth::api_users.messages.delete_failed'),
                ]);
            }
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::api_users.messages.user_not_found'),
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
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed()]
    public function users(): LengthAwarePaginator
    {
        $query = User::query()->with(['roles'])->apiUsers()->withCount('apiTokens');

        // Apply search filter
        if (! empty($this->search) && strlen($this->search) >= 2) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%");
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

        // Apply sorting
        $sortDirection = $this->validatedSortDirection() === 'asc' ? 'asc' : 'desc';
        $query->orderBy($this->validatedSortField(), $sortDirection);

        return $query->paginate($this->perPage)->onEachSide(1);
    }

    public function render(): View
    {
        $rolesArray = cache()->remember('auth.roles.list', 3600, function () {
            return Role::orderBy('level', 'asc')
                ->get()
                ->map(fn (Role $r) => ['id' => $r->id, 'name' => $r->name])
                ->all();
        });
        $roles = collect($rolesArray)->map(fn (array $r) => (object) $r);

        $statusOptions = [
            ['value' => 'all', 'label' => __('synauth::api_users.filters.all')],
            ['value' => (string) User::STATUS_ACTIVE, 'label' => __('synauth::api_users.filters.active')],
            ['value' => (string) User::STATUS_INACTIVE, 'label' => __('synauth::api_users.filters.inactive')],
        ];

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('auth::menu.be.api_users'),
            icon: 'ph ph-robot',
        );

        synav()->setActiveMenu('auth.api_users');

        return view('synauth::livewire.backend.api-user-list', [
            'roles' => $roles,
            'statusOptions' => $statusOptions,
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title(__('auth::menu.be.api_users')));
    }
}
