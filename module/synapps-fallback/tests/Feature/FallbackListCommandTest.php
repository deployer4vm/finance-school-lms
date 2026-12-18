<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynFallback\Models\FallbackRoute;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    FallbackRoute::insert([
        ['slug' => 'about',    'handler' => 'App\\Livewire\\CmsPage', 'handler_type' => 'livewire', 'module' => 'cms',  'is_active' => true,  'params' => null, 'created_at' => now(), 'updated_at' => now()],
        ['slug' => 'contact',  'handler' => 'App\\Livewire\\CmsPage', 'handler_type' => 'livewire', 'module' => 'cms',  'is_active' => true,  'params' => null, 'created_at' => now(), 'updated_at' => now()],
        ['slug' => 'products', 'handler' => 'App\\Http\\Controllers\\ProductController', 'handler_type' => 'controller', 'module' => 'shop', 'is_active' => true,  'params' => null, 'created_at' => now(), 'updated_at' => now()],
        ['slug' => 'old-news', 'handler' => 'App\\Livewire\\CmsPage', 'handler_type' => 'livewire', 'module' => 'cms',  'is_active' => false, 'params' => null, 'created_at' => now(), 'updated_at' => now()],
    ]);
});

it('outputs a table with all registered routes', function (): void {
    $this->artisan('synfallback:list')
        ->assertSuccessful()
        ->expectsOutputToContain('about')
        ->expectsOutputToContain('contact')
        ->expectsOutputToContain('products')
        ->expectsOutputToContain('old-news');
});

it('shows a summary count line', function (): void {
    $this->artisan('synfallback:list')
        ->assertSuccessful()
        ->expectsOutputToContain('4 route(s) (3 active, 1 inactive)');
});

it('filters results by --module option', function (): void {
    $this->artisan('synfallback:list --module=shop')
        ->assertSuccessful()
        ->expectsOutputToContain('products')
        ->doesntExpectOutputToContain('about');
});

it('shows only active routes with --active option', function (): void {
    $this->artisan('synfallback:list --active')
        ->assertSuccessful()
        ->expectsOutputToContain('about')
        ->expectsOutputToContain('contact')
        ->doesntExpectOutputToContain('old-news');
});

it('shows a no-routes message when the table is empty', function (): void {
    FallbackRoute::query()->delete();

    $this->artisan('synfallback:list')
        ->assertSuccessful()
        ->expectsOutputToContain('No fallback routes registered.');
});
