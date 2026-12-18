<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use Tests\Support\Resources\Product;
use Tests\Support\Resources\ProductResource;
use Tests\Support\Resources\UsesResourceFixtures;
use VmEngine\Synapse\Livewire\ResourceList;
use VmEngine\Synapse\Resources\ResourceRegistry;

uses(UsesResourceFixtures::class);

beforeEach(function () {
    $this->setUpResourceFixtures();
    registerSynapseComponents();
    app(ResourceRegistry::class)->register(ProductResource::class);
    authorizeResources();
    Product::create(['name' => 'Alpha', 'sku' => 'A-1', 'status' => 'live']);
    Product::create(['name' => 'Beta', 'sku' => 'B-2', 'status' => 'draft']);
});

it('renders the records of a resource', function () {
    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->assertSee('Products')
        ->assertSee('Alpha')
        ->assertSee('Beta')
        ->assertSee('Live');
});

it('marks its nav entry active, like a hand-written list does', function () {
    Livewire::test(ResourceList::class, ['resource' => 'product']);

    expect(synav()->getActiveMenu())->toBe('shop.product');
});

it('searches and filters', function () {
    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->set('q', 'alp')->assertSee('Alpha')->assertDontSee('Beta')
        ->set('q', '')->set('filters.status', 'draft')->assertSee('Beta')->assertDontSee('Alpha');
});

it('sorts by a sortable column', function () {
    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->call('sortBy', 'name')
        ->call('sortBy', 'name')
        ->assertSet('sortField', 'name')
        ->assertSet('sortDirection', 'desc')
        ->assertSeeInOrder(['Beta', 'Alpha']);
});

it('forbids the list without view permission', function () {
    authorizeResources(false);

    Livewire::test(ResourceList::class, ['resource' => 'product'])->assertForbidden();
});

it('deletes a record by token', function () {
    $product = Product::query()->firstOrFail();

    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->call('delete', $product->delete_token)
        ->assertDispatched('notify', variant: 'success');

    expect(Product::query()->find($product->id))->toBeNull();
});

it('rejects a raw id or forged token', function () {
    $product = Product::query()->firstOrFail();

    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->call('delete', (string) $product->id)
        ->assertDispatched('notify', variant: 'danger');

    expect(Product::query()->find($product->id))->not->toBeNull();
});

it('refuses to delete when only view is allowed', function () {
    authorizeResources(fn (string $action) => $action === 'view');
    $product = Product::query()->firstOrFail();

    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->call('delete', $product->delete_token)
        ->assertDispatched('notify', variant: 'danger');

    expect(Product::query()->find($product->id))->not->toBeNull();
});

it('bulk deletes only when every token is valid', function () {
    [$alpha, $beta] = Product::query()->orderBy('id')->get()->all();

    $component = Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->set('selected', [$alpha->delete_token, 'forged'])
        ->call('deleteSelected')
        ->assertDispatched('notify', variant: 'danger');

    expect(Product::query()->count())->toBe(2);

    $component->set('selected', [$alpha->delete_token, $beta->delete_token])
        ->call('deleteSelected')
        ->assertSet('selected', []);

    expect(Product::query()->count())->toBe(0);
});

it('never deletes a record outside the resource query scope, even with a valid token', function () {
    app(ResourceRegistry::class)->registerInstance(new class extends ProductResource
    {
        public function query(Builder $query): Builder
        {
            return $query->where('status', 'draft');
        }
    });
    $outside = Product::query()->where('status', 'live')->firstOrFail();
    $inside = Product::query()->where('status', 'draft')->firstOrFail();

    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->call('delete', $outside->delete_token)
        ->assertDispatched('notify', variant: 'danger')
        ->set('selected', [$inside->delete_token, $outside->delete_token])
        ->call('deleteSelected')
        ->assertDispatched('notify', variant: 'danger');

    expect(Product::query()->count())->toBe(2);
});

it('honours the canDelete hook', function () {
    app(ResourceRegistry::class)->registerInstance(new class extends ProductResource
    {
        public function canDelete(Model $record): bool
        {
            return false;
        }
    });
    $product = Product::query()->firstOrFail();

    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->call('delete', $product->delete_token)
        ->assertDispatched('notify', variant: 'danger');

    expect(Product::query()->find($product->id))->not->toBeNull();
});

it('shows the empty state when nothing matches', function () {
    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->set('q', 'zzz')
        ->assertSee('No records found');
});

it('renders checkboxes with delete tokens, never raw ids', function () {
    $product = Product::query()->firstOrFail();

    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->assertSeeHtml('value="'.$product->delete_token.'"')
        ->assertSeeHtml('wire:model.live="selected"');
});
