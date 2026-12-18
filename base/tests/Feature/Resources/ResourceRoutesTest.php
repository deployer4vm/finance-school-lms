<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Tests\Support\Resources\Product;
use Tests\Support\Resources\ProductResource;
use Tests\Support\Resources\UsesResourceFixtures;
use VmEngine\Synapse\Resources\ResourceRegistry;
use VmEngine\Synapse\Resources\ResourceRoutes;

uses(UsesResourceFixtures::class);

beforeEach(function () {
    app(ResourceRegistry::class)->register(ProductResource::class);
});

it('registers list, create and edit routes inside the surrounding group', function () {
    Route::name('shop.')->prefix('shop')->group(fn () => ResourceRoutes::register('shop'));
    Route::getRoutes()->refreshNameLookups();

    expect(route('shop.product.index', absolute: false))->toBe('/shop/product')
        ->and(route('shop.product.create', absolute: false))->toBe('/shop/product/create')
        ->and(route('shop.product.edit', 5, absolute: false))->toBe('/shop/product/5/edit');
});

it('passes the resource key to the component through route defaults', function () {
    Route::name('shop.')->prefix('shop')->group(fn () => ResourceRoutes::register('shop'));
    Route::getRoutes()->refreshNameLookups();

    expect(Route::getRoutes()->getByName('shop.product.index')?->defaults)->toMatchArray(['resource' => 'product'])
        ->and(Route::getRoutes()->getByName('shop.product.edit')?->defaults)->toMatchArray(['resource' => 'product']);
});

it('registers nothing for a module without resources', function () {
    Route::name('blog.')->prefix('blog')->group(fn () => ResourceRoutes::register('blog'));
    Route::getRoutes()->refreshNameLookups();

    expect(Route::has('blog.product.index'))->toBeFalse();
});

it('serves the list and form pages over http with links built from the route base', function () {
    $this->setUpResourceFixtures();
    registerSynapseComponents();
    authorizeResources();
    config(['livewire.component_layout' => 'synapse-resource-test::layout', 'livewire.layout' => 'synapse-resource-test::layout']);
    view()->addNamespace('synapse-resource-test', __DIR__.'/views');
    Route::middleware('web')->name('shop.')->prefix('shop')->group(fn () => ResourceRoutes::register('shop'));
    Route::getRoutes()->refreshNameLookups();
    $product = Product::create(['name' => 'Alpha', 'price' => 1]);

    $this->get('/shop/product')
        ->assertOk()
        ->assertSee('Alpha')
        ->assertSee('/shop/product/create', false)
        ->assertSee('/shop/product/'.$product->id.'/edit', false);

    $this->get('/shop/product/'.$product->id.'/edit')
        ->assertOk()
        ->assertSee('Edit Product')
        ->assertSee('/shop/product', false);
});
