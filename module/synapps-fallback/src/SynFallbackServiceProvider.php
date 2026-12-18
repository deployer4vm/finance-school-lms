<?php

declare(strict_types=1);

namespace VmEngine\SynFallback;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use VmEngine\SynFallback\Console\Commands\FallbackListCommand;
use VmEngine\SynFallback\Http\Middleware\FallbackRoutingMiddleware;
use VmEngine\SynFallback\Http\Middleware\RedirectRootToDefaultLocale;
use VmEngine\SynFallback\Http\Middleware\SetFallbackLocale;
use VmEngine\SynFallback\Livewire\Backend\FallbackRouteForm;
use VmEngine\SynFallback\Livewire\Backend\FallbackRouteList;

class SynFallbackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('synfallback', fn () => new FallbackService);

        $this->mergeConfigFrom(__DIR__.'/../config/synfallback.php', 'synfallback');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'fallback');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'fallback');

        Livewire::component('fallback-route-list', FallbackRouteList::class);
        Livewire::component('fallback-route-form', FallbackRouteForm::class);

        Livewire::addPersistentMiddleware([SetFallbackLocale::class]);

        // "/" redirects to "/{default locale}" when multi-language is on.
        $this->app->make(Router::class)->pushMiddlewareToGroup('web', RedirectRootToDefaultLocale::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/synfallback.php' => config_path('synfallback.php'),
            ], 'synfallback-config');

            $this->commands([FallbackListCommand::class]);
        }

        // Register the catch-all route AFTER all other routes have been registered.
        $this->app->booted(function (): void {
            Route::get('/{path}', fn () => abort(404))
                ->where('path', '.*')
                ->middleware(['web', SetFallbackLocale::class, FallbackRoutingMiddleware::class])
                ->name('synfallback.dispatch');
        });
    }
}
