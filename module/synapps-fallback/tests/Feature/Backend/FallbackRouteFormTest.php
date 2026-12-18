<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynFallback\Livewire\Backend\FallbackRouteForm;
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
    it('renders the create form page', function (): void {
        $this->actingAs($this->user)
            ->get(backend_route('fallback.form'))
            ->assertOk();
    });

    it('renders an empty form for create mode', function (): void {
        Livewire::actingAs($this->user)
            ->test(FallbackRouteForm::class)
            ->assertSet('slug', '')
            ->assertSet('handler', '')
            ->assertSet('handlerType', 'livewire')
            ->assertSet('module', '');
    });

    it('renders a populated form for edit mode', function (): void {
        $route = FallbackRoute::create([
            'slug' => 'about',
            'handler' => 'App\\Livewire\\CmsPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);

        $this->actingAs($this->user)
            ->get(backend_route('fallback.form', ['id' => $route->id]))
            ->assertOk();

        Livewire::actingAs($this->user)
            ->test(FallbackRouteForm::class, ['id' => $route->id])
            ->assertSet('slug', 'about')
            ->assertSet('handler', 'App\\Livewire\\CmsPage')
            ->assertSet('module', 'cms');
    });
});

describe('Create', function (): void {
    it('creates a new route and redirects to the list', function (): void {
        Livewire::actingAs($this->user)
            ->test(FallbackRouteForm::class)
            ->set('slug', 'new-page')
            ->set('handler', 'App\\Livewire\\NewPage')
            ->set('handlerType', 'livewire')
            ->set('module', 'cms')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('fallback_routes', [
            'slug' => 'new-page',
            'handler' => 'App\\Livewire\\NewPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
        ]);
    });

    it('rejects a duplicate slug on create', function (): void {
        FallbackRoute::create([
            'slug' => 'existing',
            'handler' => 'App\\Livewire\\SomePage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(FallbackRouteForm::class)
            ->set('slug', 'existing')
            ->set('handler', 'App\\Livewire\\OtherPage')
            ->set('module', 'other')
            ->call('save')
            ->assertHasErrors(['slug']);
    });
});

describe('Update', function (): void {
    it('updates an existing route in the database', function (): void {
        $route = FallbackRoute::create([
            'slug' => 'old-slug',
            'handler' => 'App\\Livewire\\OldPage',
            'handler_type' => 'livewire',
            'module' => 'cms',
            'is_active' => true,
        ]);

        Livewire::actingAs($this->user)
            ->test(FallbackRouteForm::class, ['id' => $route->id])
            ->set('handler', 'App\\Livewire\\UpdatedPage')
            ->set('module', 'blog')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('fallback_routes', [
            'id' => $route->id,
            'handler' => 'App\\Livewire\\UpdatedPage',
            'module' => 'blog',
        ]);
    });
});

describe('Validation', function (): void {
    it('requires slug', function (): void {
        Livewire::actingAs($this->user)
            ->test(FallbackRouteForm::class)
            ->set('handler', 'App\\Livewire\\CmsPage')
            ->set('module', 'cms')
            ->call('save')
            ->assertHasErrors(['slug' => 'required']);
    });

    it('requires handler', function (): void {
        Livewire::actingAs($this->user)
            ->test(FallbackRouteForm::class)
            ->set('slug', 'test-page')
            ->set('module', 'cms')
            ->call('save')
            ->assertHasErrors(['handler' => 'required']);
    });

    it('requires handler_type to be one of the allowed values', function (): void {
        Livewire::actingAs($this->user)
            ->test(FallbackRouteForm::class)
            ->set('slug', 'test-page')
            ->set('handler', 'App\\Livewire\\CmsPage')
            ->set('handlerType', 'invalid-type')
            ->set('module', 'cms')
            ->call('save')
            ->assertHasErrors(['handlerType']);
    });
});
