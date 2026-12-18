<?php

declare(strict_types=1);

namespace VmEngine\SynFallback\Livewire\Backend;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\Rule;
use Livewire\Component;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\SynFallback\Facades\Fallback;
use VmEngine\SynFallback\Models\FallbackRoute;

class FallbackRouteForm extends Component
{
    public ?FallbackRoute $route = null;

    public string $slug = '';

    public string $handler = '';

    public string $handlerType = 'livewire';

    public string $module = '';

    public string $params = '';

    public bool $isActive = true;

    /** @var string[] */
    public static array $handlerTypes = ['livewire', 'controller', 'view'];

    public function mount(?int $id = null): void
    {
        if ($id) {
            try {
                $this->route = FallbackRoute::query()->findOrFail($id);
                $this->fill([
                    'slug' => $this->route->slug,
                    'handler' => $this->route->handler,
                    'handlerType' => $this->route->handler_type,
                    'module' => $this->route->module,
                    'params' => $this->route->params ? json_encode($this->route->params, JSON_PRETTY_PRINT) : '',
                    'isActive' => $this->route->is_active,
                ]);
            } catch (ModelNotFoundException) {
                session()->flash('danger', __('fallback::labels.route_not_found'));
                $this->redirectRoute('backend.fallback.index', navigate: true);
            }
        }
    }

    public function save(): void
    {
        $this->validate($this->rules());

        $params = null;
        if (! empty($this->params)) {
            $decoded = json_decode($this->params, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->addError('params', __('fallback::labels.params_invalid_json'));

                return;
            }
            $params = $decoded;
        }

        Fallback::register(
            slug: $this->slug,
            handler: $this->handler,
            module: $this->module,
            params: $params ?? [],
            handlerType: $this->handlerType,
        );

        if ($this->route) {
            $this->route->update(['is_active' => $this->isActive]);
        } else {
            FallbackRoute::where('slug', $this->slug)->update(['is_active' => $this->isActive]);
        }

        session()->flash('success',
            $this->route
                ? __('fallback::labels.route_updated')
                : __('fallback::labels.route_created')
        );

        $this->redirectRoute('backend.fallback.index', navigate: true);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $slugRule = $this->route
            ? Rule::unique('fallback_routes', 'slug')->ignore($this->route->id)
            : Rule::unique('fallback_routes', 'slug');

        return [
            'slug' => ['required', 'string', 'max:500', 'regex:/^[a-z0-9\-_\/]+$/', $slugRule],
            'handler' => ['required', 'string', 'max:500'],
            'handlerType' => ['required', Rule::in(self::$handlerTypes)],
            'module' => ['required', 'string', 'max:100'],
            'params' => ['nullable', 'string'],
            'isActive' => ['boolean'],
        ];
    }

    public function render(): View
    {
        $breadcrumbs = Breadcrumbs::make(
            __('fallback::labels.fallback_routes'),
            backend_route('fallback.index'),
            'ph ph-path',
        )->add(
            label: $this->route ? __('fallback::labels.edit_route') : __('fallback::labels.add_route'),
            icon: 'ph ph-pencil-simple',
        );

        synav()->setActiveMenu('fallback.index');

        $title = $this->route
            ? __('fallback::labels.edit_route')
            : __('fallback::labels.add_route');

        return view('fallback::livewire.backend.fallback-route-form', [
            'breadcrumbs' => $breadcrumbs,
            'handlerTypes' => array_map(fn ($type) => ['value' => $type, 'label' => $type], self::$handlerTypes),
        ])->title($title);
    }
}
