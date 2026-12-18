<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynFallback\Livewire\Backend\FallbackRouteList;
use VmEngine\SynFallback\Models\FallbackRoute;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->devRole = Role::factory()->create([
        'name' => 'Developer',
        'slug' => 'dev',
        'level' => 0,
    ]);

    $this->user = User::factory()->create();
    $this->user->roles()->attach($this->devRole);
});

describe('Page Rendering', function (): void {
    it('renders the fallback route list page', function (): void {
        $this->actingAs($this->user)
            ->get(backend_route('fallback.index'))
            ->assertOk();
    });

    it('shows existing routes in the list component', function (): void {
        FallbackRoute::create([
            'slug' => 'about',
            'handler' => 'App\\Livewire\\CmsPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(FallbackRouteList::class)
            ->assertSee('about')
            ->assertSee('cms');
    });
});

describe('Search and Filter', function (): void {
    beforeEach(function (): void {
        FallbackRoute::insert([
            ['slug' => 'about',   'handler' => 'App\\Livewire\\CmsPage', 'handler_type' => 'livewire', 'module' => 'cms',  'is_active' => true,  'params' => null, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'contact', 'handler' => 'App\\Livewire\\CmsPage', 'handler_type' => 'livewire', 'module' => 'cms',  'is_active' => true,  'params' => null, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'shop',    'handler' => 'App\\Livewire\\ShopPage', 'handler_type' => 'livewire', 'module' => 'shop', 'is_active' => false, 'params' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    });

    it('filters routes by search query', function (): void {
        Livewire::actingAs($this->user)
            ->test(FallbackRouteList::class)
            ->set('q', 'about')
            ->assertSee('about')
            ->assertDontSee('contact');
    });

    it('filters routes by module', function (): void {
        Livewire::actingAs($this->user)
            ->test(FallbackRouteList::class)
            ->set('filterModule', 'shop')
            ->assertSee('shop')
            ->assertDontSee('about');
    });
});

describe('Toggle Active', function (): void {
    it('toggles a route is_active status in the database', function (): void {
        $route = FallbackRoute::create([
            'slug' => 'toggle-me',
            'handler' => 'App\\Livewire\\CmsPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(FallbackRouteList::class)
            ->call('toggleActive', $route->id);

        expect($route->fresh()->is_active)->toBeFalse();
    });
});

describe('Delete', function (): void {
    it('deletes a route after confirm dialog', function (): void {
        $route = FallbackRoute::create([
            'slug' => 'delete-me',
            'handler' => 'App\\Livewire\\CmsPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(FallbackRouteList::class)
            ->call('delete', $route->delete_token);

        $this->assertDatabaseMissing('fallback_routes', ['id' => $route->id]);
    });
});
