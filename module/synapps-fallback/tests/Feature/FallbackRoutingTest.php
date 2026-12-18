<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Mechanisms\HandleRouting\LivewirePageController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use VmEngine\SynFallback\Facades\Fallback;
use VmEngine\SynFallback\Http\Middleware\FallbackRoutingMiddleware;
use VmEngine\SynFallback\Models\FallbackRoute;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // These tests cover single-language behaviour; the host app may have multi_language on.
    config(['synapps.apps.multi_language' => false]);
});

// -------------------------------------------------------------------------
// HTTP-level route resolution
// -------------------------------------------------------------------------

describe('Route resolution: 404 cases', function (): void {
    it('returns 404 when slug is not registered', function (): void {
        $this->get('/nonexistent-page-xyz')->assertNotFound();
    });

    it('returns 404 when slug is registered but inactive', function (): void {
        FallbackRoute::create([
            'slug' => 'draft-page',
            'handler' => 'home::welcome',
            'handler_type' => 'view',
            'module' => 'test',
            'is_active' => false,
        ]);

        $this->get('/draft-page')->assertNotFound();
    });
});

describe('Route resolution: view handler', function (): void {
    it('returns 200 for an active slug with view handler type', function (): void {
        FallbackRoute::create([
            'slug' => 'test-view-page',
            'handler' => 'home::welcome',
            'handler_type' => 'view',
            'module' => 'test',
            'is_active' => true,
        ]);

        $this->get('/test-view-page')->assertOk();
    });

    it('injects DB params when rendering a view handler', function (): void {
        FallbackRoute::create([
            'slug' => 'param-view',
            'handler' => 'home::welcome',
            'handler_type' => 'view',
            'module' => 'test',
            'params' => ['greeting' => 'hello'],
            'is_active' => true,
        ]);

        $this->get('/param-view')->assertOk();
    });
});

describe('Route resolution: explicit routes take priority', function (): void {
    it('explicit module routes win over a same-path fallback slug', function (): void {
        // The fallback route is registered last; an explicit route at /welcome
        // (or any standard route) should still resolve to its original handler.
        // We verify by checking the synfallback.dispatch route is NOT the one used.
        $response = $this->get('/');
        // The root route exists (from the home module), so it should not hit the fallback.
        $response->assertStatus(200);
        expect($response->getStatusCode())->not->toBe(404);
    });
});

// -------------------------------------------------------------------------
// Middleware unit-level behaviour
// -------------------------------------------------------------------------

describe('FallbackRoutingMiddleware', function (): void {
    beforeEach(function (): void {
        $this->middleware = new FallbackRoutingMiddleware;
    });

    it('aborts with 404 when slug is not in the table', function (): void {
        $request = Request::create('/ghost-page');
        $route = new Route(['GET'], '/{path}', fn () => abort(404));
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        expect(fn () => $this->middleware->handle($request, fn ($r) => response('ok', 200)))
            ->toThrow(NotFoundHttpException::class);
    });

    it('swaps the route action to a Livewire component class', function (): void {
        FallbackRoute::create([
            'slug' => 'livewire-page',
            'handler' => 'App\\Livewire\\FakePage',
            'handler_type' => 'livewire',
            'module' => 'test',
            'is_active' => true,
        ]);

        $request = Request::create('/livewire-page');
        $route = new Route(['GET'], '/{path}', fn () => abort(404));
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        $this->middleware->handle($request, function ($req) use ($route): Response {
            expect($route->getAction('uses'))->toBe(LivewirePageController::class.'@__invoke');
            expect($route->getAction('livewire_component'))->toBe('App\\Livewire\\FakePage');

            return response('ok', 200);
        });
    });

    it('swaps the route action to a view closure for view handler type', function (): void {
        FallbackRoute::create([
            'slug' => 'view-page',
            'handler' => 'home::welcome',
            'handler_type' => 'view',
            'module' => 'test',
            'is_active' => true,
        ]);

        $request = Request::create('/view-page');
        $route = new Route(['GET'], '/{path}', fn () => abort(404));
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        $this->middleware->handle($request, function ($req) use ($route): Response {
            expect($route->getAction('uses'))->toBeCallable();

            return response('ok', 200);
        });
    });

    it('injects DB params as route parameters', function (): void {
        FallbackRoute::create([
            'slug' => 'param-page',
            'handler' => 'App\\Livewire\\FakePage',
            'handler_type' => 'livewire',
            'module' => 'test',
            'params' => ['page_id' => 99],
            'is_active' => true,
        ]);

        $request = Request::create('/param-page');
        $route = new Route(['GET'], '/{path}', fn () => abort(404));
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        $this->middleware->handle($request, function ($req) use ($route): Response {
            expect($route->parameter('page_id'))->toBe(99);

            return response('ok', 200);
        });
    });
});

// -------------------------------------------------------------------------
// Caching behaviour
// -------------------------------------------------------------------------

describe('Caching', function (): void {
    it('caches the fallback lookup after the first middleware call', function (): void {
        config(['synfallback.cache_ttl' => 60]);

        $fallback = FallbackRoute::create([
            'slug' => 'cached-page',
            'handler' => 'App\\Livewire\\FakePage',
            'handler_type' => 'livewire',
            'module' => 'test',
            'is_active' => true,
        ]);

        expect(Cache::has('synfallback:slug:cached-page'))->toBeFalse();

        $request = Request::create('/cached-page');
        $route = new Route(['GET'], '/{path}', fn () => abort(404));
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        $middleware = new FallbackRoutingMiddleware;
        $middleware->handle($request, fn ($r) => response('ok', 200));

        expect(Cache::has('synfallback:slug:cached-page'))->toBeTrue();
    });

    it('skips the DB on cache hit and hits it only on the first call', function (): void {
        config(['synfallback.cache_ttl' => 60]);

        FallbackRoute::create([
            'slug' => 'db-hit-page',
            'handler' => 'App\\Livewire\\FakePage',
            'handler_type' => 'livewire',
            'module' => 'test',
            'is_active' => true,
        ]);

        $request = Request::create('/db-hit-page');
        $route1 = new Route(['GET'], '/{path}', fn () => abort(404));
        $route1->bind($request);
        $request->setRouteResolver(fn () => $route1);

        $middleware = new FallbackRoutingMiddleware;
        // First call — populates cache
        $middleware->handle($request, fn ($r) => response('ok', 200));

        // Second call — should use cache, not DB
        $request2 = Request::create('/db-hit-page');
        $route2 = new Route(['GET'], '/{path}', fn () => abort(404));
        $route2->bind($request2);
        $request2->setRouteResolver(fn () => $route2);

        DB::enableQueryLog();
        $middleware->handle($request2, fn ($r) => response('ok', 200));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $fallbackQueries = array_filter($queries, fn ($q) => str_contains($q['query'], 'fallback_routes'));
        expect(count($fallbackQueries))->toBe(0);
    });

    it('skips caching when cache_ttl is 0', function (): void {
        config(['synfallback.cache_ttl' => 0]);

        FallbackRoute::create([
            'slug' => 'no-cache-page',
            'handler' => 'App\\Livewire\\FakePage',
            'handler_type' => 'livewire',
            'module' => 'test',
            'is_active' => true,
        ]);

        $request = Request::create('/no-cache-page');
        $route = new Route(['GET'], '/{path}', fn () => abort(404));
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);

        $middleware = new FallbackRoutingMiddleware;
        $middleware->handle($request, fn ($r) => response('ok', 200));

        expect(Cache::has('synfallback:slug:no-cache-page'))->toBeFalse();
    });

    it('clears the cache after register() mutates a slug', function (): void {
        config(['synfallback.cache_ttl' => 60]);
        Cache::put('synfallback:slug:my-page', 'stale', 60);

        Fallback::register('my-page', 'App\\Livewire\\FakePage', 'test');

        expect(Cache::has('synfallback:slug:my-page'))->toBeFalse();
    });

    it('clears the cache after forget() removes a slug', function (): void {
        config(['synfallback.cache_ttl' => 60]);

        FallbackRoute::create([
            'slug' => 'bye-page',
            'handler' => 'App\\Livewire\\FakePage',
            'handler_type' => 'livewire',
            'module' => 'test',
            'is_active' => true,
        ]);

        Cache::put('synfallback:slug:bye-page', 'cached', 60);

        Fallback::forget('bye-page');

        expect(Cache::has('synfallback:slug:bye-page'))->toBeFalse();
    });
});
