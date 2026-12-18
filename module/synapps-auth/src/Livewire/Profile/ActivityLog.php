<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Profile;

use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use VmEngine\Synapse\Traits\RemembersQueryParams;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Traits\ResolvesPageLayout;

class ActivityLog extends Component
{
    use RemembersQueryParams;
    use ResolvesPageLayout;
    use WithPagination;

    #[Url(as: 'search')]
    public string $searchTerm = '';

    #[Url(as: 'action')]
    public string $actionFilter = '';

    #[Url(as: 'from')]
    public string $dateFrom = '';

    #[Url(as: 'to')]
    public string $dateTo = '';

    public int $perPage = 20;

    /**
     * @return array<int, string>
     */
    protected function rememberedParams(): array
    {
        return ['searchTerm', 'actionFilter', 'dateFrom', 'dateTo'];
    }

    /**
     * Clear all filters.
     */
    public function clearFilters(): void
    {
        $this->reset(['searchTerm', 'actionFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
        $this->forgetRememberedParams();
    }

    /**
     * Update search and reset pagination.
     */
    public function updatedSearchTerm(): void
    {
        $this->resetPage();
    }

    /**
     * Update action filter and reset pagination.
     */
    public function updatedActionFilter(): void
    {
        $this->resetPage();
    }

    /**
     * Update date filters and reset pagination.
     */
    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    /**
     * Get filtered activities.
     *
     * @return LengthAwarePaginator<int, UserActivity>
     */
    public function getActivitiesProperty(): LengthAwarePaginator
    {
        /** @var User $user */
        $user = Auth::user();

        return UserActivity::query()
            ->where('user_id', $user->id)
            ->when($this->searchTerm, function ($query) {
                $query->where('description', 'like', "%{$this->searchTerm}%");
            })
            ->when($this->actionFilter, function ($query) {
                $query->where('action', $this->actionFilter);
            })
            ->when($this->dateFrom, function ($query) {
                $query->whereDate('created_at', '>=', $this->dateFrom);
            })
            ->when($this->dateTo, function ($query) {
                $query->whereDate('created_at', '<=', $this->dateTo);
            })
            ->orderBy('created_at', 'desc')
            ->paginate($this->perPage);
    }

    /**
     * Get unique action types for filter dropdown.
     *
     * @return list<string>
     */
    public function getActionTypesProperty(): array
    {
        /** @var User $user */
        $user = Auth::user();

        /** @var list<string> $actionTypes */
        $actionTypes = UserActivity::query()
            ->where('user_id', $user->id)
            ->distinct()
            ->pluck('action')
            ->filter()
            ->sort()
            ->values()
            ->toArray();

        return $actionTypes;
    }

    /**
     * Render the component.
     */
    public function render(): View
    {
        return view('synauth::livewire.profile.activity-log', [
            'activities' => $this->getActivitiesProperty(),
            'actionTypes' => $this->getActionTypesProperty(),
        ])->layout($this->layoutView())
            ->title(page_title(__('synauth::profile.activity_log')));
    }
}
