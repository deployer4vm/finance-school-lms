<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use VmEngine\SynFallback\FallbackService;
use VmEngine\SynFallback\Models\FallbackRoute;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->service = new FallbackService;
});

describe('FallbackService::register()', function (): void {
    it('creates a new fallback route row', function (): void {
        $this->service->register('about', 'App\\Livewire\\CmsPage', 'cms');

        $this->assertDatabaseHas('fallback_routes', [
            'slug' => 'about',
            'handler' => 'App\\Livewire\\CmsPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);
    });

    it('updates an existing row when the same slug is registered again', function (): void {
        $this->service->register('about', 'App\\Livewire\\OldPage', 'cms');
        $this->service->register('about', 'App\\Livewire\\NewPage', 'cms');

        expect(FallbackRoute::where('slug', 'about')->count())->toBe(1);

        $this->assertDatabaseHas('fallback_routes', [
            'slug' => 'about',
            'handler' => 'App\\Livewire\\NewPage',
        ]);
    });

    it('returns the created or updated FallbackRoute model', function (): void {
        $result = $this->service->register('contact', 'App\\Livewire\\CmsPage', 'cms');

        expect($result)->toBeInstanceOf(FallbackRoute::class)
            ->and($result->slug)->toBe('contact');
    });

    it('stores extra params on the route', function (): void {
        $this->service->register('about', 'App\\Livewire\\CmsPage', 'cms', ['page_id' => 42]);

        $this->assertDatabaseHas('fallback_routes', ['slug' => 'about']);
        $route = FallbackRoute::where('slug', 'about')->first();
        expect($route->params)->toBe(['page_id' => 42]);
    });

    it('clears the cache for the slug after registering', function (): void {
        Cache::put('synfallback:slug:about', 'cached', 60);

        $this->service->register('about', 'App\\Livewire\\CmsPage', 'cms');

        expect(Cache::has('synfallback:slug:about'))->toBeFalse();
    });
});

describe('FallbackService::forget()', function (): void {
    it('deletes the row and returns true', function (): void {
        FallbackRoute::create([
            'slug' => 'contact',
            'handler' => 'App\\Livewire\\CmsPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);

        $result = $this->service->forget('contact');

        expect($result)->toBeTrue();
        $this->assertDatabaseMissing('fallback_routes', ['slug' => 'contact']);
    });

    it('returns false when slug not found', function (): void {
        $result = $this->service->forget('nonexistent-slug');

        expect($result)->toBeFalse();
    });

    it('clears the cache after deletion', function (): void {
        FallbackRoute::create([
            'slug' => 'services',
            'handler' => 'App\\Livewire\\CmsPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);

        Cache::put('synfallback:slug:services', 'cached', 60);

        $this->service->forget('services');

        expect(Cache::has('synfallback:slug:services'))->toBeFalse();
    });
});

describe('FallbackService::exists()', function (): void {
    it('returns true when the slug is registered', function (): void {
        FallbackRoute::create([
            'slug' => 'about',
            'handler' => 'App\\Livewire\\CmsPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);

        expect($this->service->exists('about'))->toBeTrue();
    });

    it('returns false when the slug is not registered', function (): void {
        expect($this->service->exists('nonexistent'))->toBeFalse();
    });
});

describe('FallbackService::registerMany()', function (): void {
    it('bulk-creates multiple fallback routes', function (): void {
        $this->service->registerMany([
            ['slug' => 'about',   'handler' => 'App\\Livewire\\CmsPage', 'module' => 'cms'],
            ['slug' => 'contact', 'handler' => 'App\\Livewire\\CmsPage', 'module' => 'cms'],
        ]);

        expect(FallbackRoute::count())->toBe(2);
        $this->assertDatabaseHas('fallback_routes', ['slug' => 'about']);
        $this->assertDatabaseHas('fallback_routes', ['slug' => 'contact']);
    });
});
