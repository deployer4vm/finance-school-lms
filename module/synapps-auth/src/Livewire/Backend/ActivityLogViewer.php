<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\Synapse\Traits\RemembersQueryParams;
use VmEngine\Synapse\Traits\WithSortablePagination;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\UserService;

class ActivityLogViewer extends Component
{
    use RemembersQueryParams;
    use WithPagination;
    use WithSortablePagination;

    #[Url()]
    public string $search = '';

    #[Url()]
    public ?string $filterUser = null;

    #[Url()]
    public ?string $filterModule = null;

    #[Url()]
    public ?string $filterAction = null;

    /** Null/'' = all, 'normal' = not impersonated, 'impersonated' = impersonated only */
    #[Url()]
    public ?string $filterSource = null;

    #[Url()]
    public ?string $dateFrom = null;

    #[Url()]
    public ?string $dateTo = null;

    /**
     * @return list<string>
     */
    protected function rememberedParams(): array
    {
        return ['search', 'filterUser', 'filterModule', 'filterAction', 'filterSource', 'dateFrom', 'dateTo', 'sortField', 'sortDirection'];
    }

    /**
     * @return list<string>
     */
    protected function allowedSortFields(): array
    {
        return ['created_at', 'action', 'module', 'user_id'];
    }

    public function mount(): void
    {
        // Defaults (WithSortablePagination's own defaults are 'id'/15; sortField/
        // sortDirection are overridden after mount() by RemembersQueryParams if a
        // session value exists).
        $this->perPage = 25;
        $this->sortField = 'created_at';

        // Check if user has permission to view activity logs
        /** @var User $user */
        $user = Auth::user();
        if (! $user->can('auth.activity_log.read')) {
            session()->flash('error', __('synauth::activity.messages.no_permission'));
            $this->redirectRoute(backend_route('home.dashboard', nameOnly: true), navigate: true);
        }

        // Set default date range (last 7 days)
        if (! $this->dateFrom) {
            $this->dateFrom = now()->subDays(7)->format('Y-m-d');
        }
        if (! $this->dateTo) {
            $this->dateTo = now()->format('Y-m-d');
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterUser', 'filterModule', 'filterAction', 'filterSource']);
        $this->dateFrom = now()->subDays(7)->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
        $this->resetPage();
        $this->forgetRememberedParams();
    }

    public function exportCsv(): void
    {
        // Export current filtered results to CSV
        $activities = $this->getFilteredQuery()->get();

        $filename = 'activity-log-'.now()->format('Y-m-d-His').'.csv';
        $handle = fopen('php://temp', 'w+');

        if ($handle === false) {
            throw new \RuntimeException('Failed to open temporary stream for CSV export');
        }

        // CSV headers
        fputcsv($handle, [
            __('synauth::activity.table.user'),
            __('synauth::activity.table.impersonated_by'),
            __('synauth::activity.table.action'),
            __('synauth::activity.table.module'),
            __('synauth::activity.table.feature'),
            __('synauth::activity.table.description'),
            __('synauth::activity.table.ip_address'),
            __('synauth::activity.table.date'),
        ]);

        // CSV rows
        foreach ($activities as $activity) {
            fputcsv($handle, [
                $activity->user->name ?? 'System',
                $activity->impersonator->name ?? '-',
                $activity->action,
                $activity->module ?? '-',
                $activity->feature ?? '-',
                $activity->description ?? '-',
                $activity->ip_address ?? '-',
                $activity->created_at->format('Y-m-d H:i:s'),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        if ($csv === false) {
            throw new \RuntimeException('Failed to read generated CSV content');
        }

        // Dispatch download event (Livewire v3 uses named parameters)
        $this->dispatch('download-csv',
            filename: $filename,
            content: base64_encode($csv)
        );

        session()->flash('success', __('synauth::activity.messages.exported'));
    }

    /**
     * @return JsonResponse|Collection<int, array{value: int, label: string}>
     */
    public function searchUser(string $search, UserService $userService): JsonResponse|Collection
    {
        // Check permission
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user?->can('auth.activity_log.read')) {
            return response()->json(['results' => []], 403);
        }

        $page = 1;
        $perPage = 100;

        $result = $userService->usersWithActivities($page, $perPage, $search);

        return $result['users']->map(fn (User $user) => [
            'value' => $user->id,
            'label' => "{$user->name} ({$user->email})",
        ]);
    }

    /**
     * @return Builder<UserActivity>
     */
    protected function getFilteredQuery(): Builder
    {
        $query = UserActivity::query()->with('user:id,name,email', 'impersonator:id,name');

        // Apply search filter (user name, email, description)
        if (! empty($this->search) && strlen($this->search) >= 2) {
            $query->where(function ($q) {
                $q->where('description', 'like', "%{$this->search}%")
                    ->orWhereHas('user', function ($userQuery) {
                        $userQuery->where('name', 'like', "%{$this->search}%")
                            ->orWhere('email', 'like', "%{$this->search}%");
                    });
            });
        }

        // Apply user filter
        if (! empty($this->filterUser)) {
            $query->where('user_id', $this->filterUser);
        }

        // Apply module filter
        if (! empty($this->filterModule)) {
            $query->where('module', $this->filterModule);
        }

        // Apply action filter
        if (! empty($this->filterAction)) {
            $query->where('action', $this->filterAction);
        }

        // Apply source filter (impersonated vs normal)
        if ($this->filterSource === 'impersonated') {
            $query->whereNotNull('impersonator_id');
        } elseif ($this->filterSource === 'normal') {
            $query->whereNull('impersonator_id');
        }

        // Apply date range filter
        if (! empty($this->dateFrom)) {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }
        if (! empty($this->dateTo)) {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }

        return $query;
    }

    /**
     * @return LengthAwarePaginator<int, UserActivity>
     */
    #[Computed()]
    public function activities(): LengthAwarePaginator
    {
        $sortDirection = $this->validatedSortDirection() === 'asc' ? 'asc' : 'desc';

        return $this->getFilteredQuery()
            ->orderBy($this->validatedSortField(), $sortDirection)
            ->paginate($this->perPage)
            ->onEachSide(1);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    #[Computed()]
    public function users(): \Illuminate\Database\Eloquent\Collection
    {
        // Get unique users who have activity logs
        return User::whereHas('activities')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'email']);
    }

    /**
     * @return Collection<int, string>
     */
    #[Computed()]
    public function modules(): Collection
    {
        // Get unique modules from activity logs
        return UserActivity::query()
            ->select('module')
            ->distinct()
            ->whereNotNull('module')
            ->orderBy('module')
            ->pluck('module');
    }

    /**
     * @return Collection<int, string>
     */
    #[Computed()]
    public function actions(): Collection
    {
        // Get unique actions from activity logs
        return UserActivity::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');
    }

    public function render(): View
    {
        synav()->setActiveMenu('auth.activity_log');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('synauth::activity.title'),
            icon: 'ph ph-clock-counter-clockwise',
        );

        return view('synauth::livewire.backend.activity-log-viewer', [
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title(__('synauth::activity.title')));
    }
}
