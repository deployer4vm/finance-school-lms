<?php

declare(strict_types=1);

namespace VmEngine\SynFallback\Livewire\Backend;

use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\SynFallback\Facades\Fallback;
use VmEngine\SynFallback\Models\FallbackRoute;

class FallbackRouteList extends Component
{
    use WithPagination;

    #[Url()]
    public string $q = '';

    #[Url()]
    public ?string $filterModule = null;

    #[Url()]
    public ?string $filterActive = null;

    public int $perPage = 10;

    public function updated(): void
    {
        $this->resetPage();
    }

    public function toggleActive(int $id): void
    {
        try {
            $route = FallbackRoute::findOrFail($id);
            $route->is_active = ! $route->is_active;
            $route->save();

            Fallback::clearCache($route->slug);

            $this->dispatch('notify',
                variant: 'success',
                title: __('fallback::labels.success'),
                message: __('fallback::labels.status_updated')
            );
        } catch (Exception $e) {
            $this->dispatch('notify',
                variant: 'danger',
                title: __('fallback::labels.error'),
                message: $e->getMessage()
            );
        }
    }

    public function delete(string $token): void
    {
        try {
            $id = FallbackRoute::validateDeleteToken($token);

            if (! $id) {
                throw new Exception(__('fallback::labels.invalid_delete_token'));
            }

            $route = FallbackRoute::findOrFail($id);
            Fallback::clearCache($route->slug);
            $route->delete();

            $this->dispatch('notify',
                variant: 'success',
                title: __('fallback::labels.success'),
                message: __('fallback::labels.route_deleted')
            );
        } catch (Exception $e) {
            $this->dispatch('notify',
                variant: 'danger',
                title: __('fallback::labels.error'),
                message: $e->getMessage()
            );
        }
    }

    /**
     * @return LengthAwarePaginator<int, FallbackRoute>
     */
    #[Computed()]
    public function routeList(): LengthAwarePaginator
    {
        $query = FallbackRoute::query();

        if (! empty($this->q) && strlen($this->q) > 1) {
            $query->where(function ($q): void {
                $q->where('slug', 'like', "%{$this->q}%")
                    ->orWhere('handler', 'like', "%{$this->q}%")
                    ->orWhere('module', 'like', "%{$this->q}%");
            });
        }

        if (! is_null($this->filterModule) && $this->filterModule !== '') {
            $query->where('module', $this->filterModule);
        }

        if (! is_null($this->filterActive) && $this->filterActive !== '') {
            $query->where('is_active', (bool) $this->filterActive);
        }

        return $query->orderBy('module')->orderBy('slug')
            ->paginate($this->perPage)
            ->onEachSide(1);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    #[Computed()]
    public function modules(): array
    {
        return FallbackRoute::query()
            ->distinct()
            ->pluck('module')
            ->sort()
            ->values()
            ->map(fn (mixed $module): array => ['value' => (string) $module, 'label' => (string) $module])
            ->all();
    }

    public function render(): View
    {
        $breadcrumbs = Breadcrumbs::make(
            label: __('fallback::labels.fallback_routes'),
            icon: 'ph ph-path',
        );

        synav()->setActiveMenu('fallback.index');

        return view('fallback::livewire.backend.fallback-route-list', [
            'breadcrumbs' => $breadcrumbs,
        ])->title(__('fallback::labels.fallback_routes'));
    }
}
