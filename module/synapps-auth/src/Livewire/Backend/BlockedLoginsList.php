<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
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
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\GeoIpService;

class BlockedLoginsList extends Component
{
    use RemembersQueryParams;
    use WithPagination;
    use WithSortablePagination;

    #[Url()]
    public string $search = '';

    #[Url()]
    public string $filterStatus = 'all'; // all, blocked, failed_attempts

    /**
     * @return list<string>
     */
    protected function rememberedParams(): array
    {
        return ['search', 'filterStatus', 'sortField', 'sortDirection'];
    }

    /**
     * @return list<string>
     */
    protected function allowedSortFields(): array
    {
        return ['blocked_until', 'name', 'email', 'failed_login_attempts', 'last_failed_login_at'];
    }

    public function mount(): void
    {
        // Default sort field (WithSortablePagination's own default is 'id'; this
        // is overridden after mount() by RemembersQueryParams if a session value exists).
        $this->sortField = 'blocked_until';
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterStatus']);
        $this->resetPage();
        $this->forgetRememberedParams();
    }

    public function unblockUser(int $userId): void
    {
        $this->authorizeUpdate();

        try {
            /** @var User $user */
            $user = User::findOrFail($userId);

            if (! $user->isBlocked()) {
                $this->dispatch('notify', [
                    'variant' => 'warning',
                    'title' => 'Warning',
                    'message' => __('synauth::blocked_logins.messages.not_blocked'),
                ]);

                return;
            }

            $user->unblock();

            $this->dispatch('notify', [
                'variant' => 'success',
                'title' => 'Success',
                'message' => __('synauth::blocked_logins.messages.user_unblocked', ['name' => $user->name]),
            ]);

            // Log activity
            /** @var User $currentUser */
            $currentUser = Auth::user();
            $currentUser->activities()->create([
                'action' => 'user.unblocked',
                'module' => 'auth',
                'feature' => 'blocked_logins',
                'description' => "Manually unblocked user: {$user->name} ({$user->email})",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::blocked_logins.messages.user_not_found'),
            ]);
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function resetFailedAttempts(int $userId): void
    {
        $this->authorizeUpdate();

        try {
            /** @var User $user */
            $user = User::findOrFail($userId);

            if ($user->failed_login_attempts === 0) {
                $this->dispatch('notify', [
                    'variant' => 'warning',
                    'title' => 'Warning',
                    'message' => __('synauth::blocked_logins.messages.no_failed_attempts'),
                ]);

                return;
            }

            $oldAttempts = $user->failed_login_attempts;
            $user->resetFailedAttempts();

            $this->dispatch('notify', [
                'variant' => 'success',
                'title' => 'Success',
                'message' => __('synauth::blocked_logins.messages.attempts_reset', ['name' => $user->name]),
            ]);

            // Log activity
            /** @var User $currentUser */
            $currentUser = Auth::user();
            $currentUser->activities()->create([
                'action' => 'user.failed_attempts_reset',
                'module' => 'auth',
                'feature' => 'blocked_logins',
                'description' => "Reset failed login attempts for user: {$user->name} ({$user->email}) - Previous attempts: {$oldAttempts}",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (ModelNotFoundException) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => 'Error',
                'message' => __('synauth::blocked_logins.messages.user_not_found'),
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
        $query = User::query();

        // Base filter: only show users with blocks or failed attempts
        $query->where(function ($q) {
            $q->whereNotNull('blocked_until')
                ->orWhere('failed_login_attempts', '>', 0);
        });

        // Apply search filter
        if (! empty($this->search) && strlen($this->search) >= 2) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%");
            });
        }

        // Apply status filter
        if ($this->filterStatus === 'blocked') {
            $query->whereNotNull('blocked_until')
                ->where('blocked_until', '>', now());
        } elseif ($this->filterStatus === 'failed_attempts') {
            $query->where('failed_login_attempts', '>', 0)
                ->where(function ($q) {
                    $q->whereNull('blocked_until')
                        ->orWhere('blocked_until', '<=', now());
                });
        }

        // Apply sorting
        $sortField = $this->validatedSortField();
        $sortDirection = $this->validatedSortDirection() === 'asc' ? 'asc' : 'desc';

        if ($sortField === 'blocked_until') {
            // Sort blocked users first, then by blocked_until date
            $now = now();
            $query->orderByRaw('CASE WHEN blocked_until > ? THEN 0 ELSE 1 END', [$now->format('Y-m-d H:i:s')])
                ->orderBy('blocked_until', $sortDirection);
        } else {
            $query->orderBy($sortField, $sortDirection);
        }

        return $query->paginate($this->perPage)->onEachSide(1);
    }

    /**
     * IPs currently blocked for repeated failed logins.
     *
     * @return Collection<int, BlockedIp>
     */
    #[Computed()]
    public function blockedIps(): Collection
    {
        return BlockedIp::query()
            ->where('blocked_until', '>', now())
            ->orderByDesc('blocked_until')
            ->get();
    }

    public function unblockIp(int $blockedIpId): void
    {
        $this->authorizeUpdate();

        $blockedIp = BlockedIp::find($blockedIpId);

        if ($blockedIp === null) {
            $this->dispatch('notify', [
                'variant' => 'warning',
                'title' => 'Warning',
                'message' => __('synauth::blocked_logins.messages.ip_not_blocked'),
            ]);

            return;
        }

        $blockedIp->delete();
        unset($this->blockedIps);

        $this->dispatch('notify', [
            'variant' => 'success',
            'title' => 'Success',
            'message' => __('synauth::blocked_logins.messages.ip_unblocked', ['ip' => $blockedIp->ip_address]),
        ]);

        /** @var User $currentUser */
        $currentUser = Auth::user();
        $currentUser->activities()->create([
            'action' => 'ip.unblocked',
            'module' => 'auth',
            'feature' => 'blocked_logins',
            'description' => "Manually unblocked IP: {$blockedIp->ip_address}",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Unblock/reset actions change login security state, so they need the
     * update action on top of the read permission the page route requires.
     */
    private function authorizeUpdate(): void
    {
        abort_unless(Auth::user()?->can('auth.blocked_logins.update'), 403);
    }

    /**
     * MaxMind's GeoLite2 licence asks for this attribution wherever its data is shown.
     */
    public function showsGeoIpCredit(): bool
    {
        return app(GeoIpService::class)->hasDatabase();
    }

    public function render(): View
    {
        $statusOptions = [
            ['value' => 'all', 'label' => __('synauth::blocked_logins.filters.all')],
            ['value' => 'blocked', 'label' => __('synauth::blocked_logins.filters.currently_blocked')],
            ['value' => 'failed_attempts', 'label' => __('synauth::blocked_logins.filters.failed_attempts')],
        ];

        synav()->setActiveMenu('auth.blocked_logins');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('synauth::blocked_logins.title'),
            icon: 'ph ph-prohibit',
        );

        return view('synauth::livewire.backend.blocked-logins-list', [
            'statusOptions' => $statusOptions,
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title(__('synauth::blocked_logins.title')));
    }
}
