<?php

declare(strict_types=1);

namespace VmEngine\SynFallback\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Livewire\Mechanisms\HandleRouting\LivewirePageController;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynFallback\Facades\Fallback;
use VmEngine\SynFallback\Models\FallbackRoute;

class FallbackRoutingMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = ltrim($request->path(), '/');
        [$locale, $slug] = Fallback::splitLocale($path);

        // A bare locale prefix ("/id") is the site home in that language:
        // run whatever route serves "/" (SetFallbackLocale already set the locale).
        if ($locale !== null && $slug === '') {
            $home = $this->homeRoute();

            if ($home === null) {
                abort(404);
            }

            $request->route()->setAction($home->getAction());

            return $next($request);
        }

        $ttl = config('synfallback.cache_ttl', 60);

        $fallback = $ttl > 0
            ? Cache::remember(
                "synfallback:slug:{$slug}",
                $ttl,
                fn () => $this->lookup($slug)
            )
            : $this->lookup($slug);

        if (! $fallback) {
            abort(404);
        }

        $defaultLocale = (string) config('app.locale');

        // Only redirect when the default locale is itself enabled — otherwise the
        // target would 404 and take every page down with it.
        if ($locale === null
            && Fallback::isMultiLanguage()
            && ! $this->isBackendPath($path)
            && in_array($defaultLocale, (array) config('synapps.apps.enabled_languages', []), true)
        ) {
            $query = $request->getQueryString();

            return redirect()->to(
                Fallback::url($slug, $defaultLocale).($query ? '?'.$query : ''),
                301
            );
        }

        $route = $request->route();
        $action = $route->getAction();

        $handlerType = $fallback['handler_type'];
        $handler = $fallback['handler'];
        $params = $fallback['params'];

        if ($handlerType === 'view') {
            /** @var view-string $handler */
            $action['uses'] = fn () => view($handler, $params);
        } elseif ($handlerType === 'livewire') {
            // Mirror how Route::livewire() works: delegate to LivewirePageController
            // and store the component name/alias in livewire_component.
            // Append @__invoke so Str::parseCallback() resolves the method correctly
            // (Route::get() does this automatically via RouteAction::makeInvokable()).
            $action['uses'] = LivewirePageController::class.'@__invoke';
            $action['controller'] = LivewirePageController::class.'@__invoke';
            $action['livewire_component'] = $handler;
        } else {
            // 'controller' — invokable class or 'Class@method' string
            $action['uses'] = $handler;
            $action['controller'] = $handler;
        }

        $route->setAction($action);

        foreach ($params as $key => $value) {
            $route->setParameter($key, $value);
        }

        return $next($request);
    }

    /**
     * @return array{handler_type: string, handler: string, params: array<string, mixed>}|null
     */
    private function lookup(string $path): ?array
    {
        $fallback = FallbackRoute::where('slug', $path)->where('is_active', true)->first();

        if (! $fallback) {
            return null;
        }

        return [
            'handler_type' => $fallback->handler_type,
            'handler' => $fallback->handler,
            'params' => $fallback->params ?? [],
        ];
    }

    /**
     * The first GET route serving "/", skipping this catch-all (whose ".*"
     * pattern matches "/" too).
     */
    private function homeRoute(): ?Route
    {
        $home = Request::create('/', 'GET');

        foreach (app('router')->getRoutes()->get('GET') as $route) {
            if ($route->getName() !== 'synfallback.dispatch' && $route->matches($home)) {
                return $route;
            }
        }

        return null;
    }

    /**
     * Whether the path sits under the backend prefix, which is never locale-prefixed.
     */
    private function isBackendPath(string $path): bool
    {
        $prefix = trim((string) config('synapps.auth.routes.backend_prefix', '/apps'), '/');

        return $prefix !== '' && ($path === $prefix || str_starts_with($path, $prefix.'/'));
    }
}
