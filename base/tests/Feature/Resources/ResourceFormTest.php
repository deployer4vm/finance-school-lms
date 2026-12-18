<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\Resources\Category;
use Tests\Support\Resources\Product;
use Tests\Support\Resources\ProductResource;
use Tests\Support\Resources\Tag;
use Tests\Support\Resources\UsesResourceFixtures;
use VmEngine\Synapse\Livewire\ResourceForm;
use VmEngine\Synapse\Resources\ResourceRegistry;

uses(UsesResourceFixtures::class);

beforeEach(function () {
    $this->setUpResourceFixtures();
    registerSynapseComponents();
    app(ResourceRegistry::class)->register(ProductResource::class);
    authorizeResources();
});

it('renders an input per form field and none for list-only fields', function () {
    Livewire::test(ResourceForm::class, ['resource' => 'product'])
        ->assertSee('Create Product')
        ->assertSeeHtml('wire:model="data.name"')
        ->assertSee('Released')
        ->assertSee('Category');
});

it('keeps its list nav entry active', function () {
    Livewire::test(ResourceForm::class, ['resource' => 'product']);

    expect(synav()->getActiveMenu())->toBe('shop.product');
});

it('creates a record with its relations', function () {
    $category = Category::create(['name' => 'Gadgets']);
    $tags = [Tag::create(['name' => 'new'])->id, Tag::create(['name' => 'hot'])->id];

    Livewire::test(ResourceForm::class, ['resource' => 'product'])
        ->set('data.name', 'Widget')
        ->set('data.price', '12.50')
        ->set('data.status', 'live')
        ->set('data.active', true)
        ->set('data.released_at', '2026-11-24')
        ->set('data.category', (string) $category->id)
        ->set('data.tags', array_map('strval', $tags))
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('notify', variant: 'success');

    $product = Product::query()->firstOrFail();

    expect($product->name)->toBe('Widget')
        ->and((float) $product->price)->toBe(12.5)
        ->and($product->status)->toBe('live')
        ->and($product->released_at?->format('Y-m-d'))->toBe('2026-11-24')
        ->and($product->category_id)->toBe($category->id)
        ->and($product->tags()->pluck('tags.id')->all())->toEqualCanonicalizing($tags);
});

it('validates required fields and select options', function () {
    Livewire::test(ResourceForm::class, ['resource' => 'product'])
        ->set('data.status', 'bogus')
        ->call('save')
        ->assertHasErrors(['data.name' => 'required', 'data.price' => 'required', 'data.status']);

    expect(Product::query()->count())->toBe(0);
});

it('applies the extra field rules', function () {
    Livewire::test(ResourceForm::class, ['resource' => 'product'])
        ->set('data.name', str_repeat('x', 101))
        ->set('data.price', 1)
        ->call('save')
        ->assertHasErrors(['data.name' => 'max']);
});

it('rejects related ids that do not exist', function () {
    Livewire::test(ResourceForm::class, ['resource' => 'product'])
        ->set('data.name', 'Widget')
        ->set('data.price', 1)
        ->set('data.category', '999')
        ->set('data.tags', ['998'])
        ->call('save')
        ->assertHasErrors(['data.category', 'data.tags.0']);
});

it('loads and updates an existing record', function () {
    $product = Product::create(['name' => 'Old', 'price' => 1]);

    Livewire::test(ResourceForm::class, ['resource' => 'product', 'record' => (string) $product->id])
        ->assertSee('Edit Product')
        ->assertSet('data.name', 'Old')
        ->set('data.name', 'New')
        ->call('save')
        ->assertHasNoErrors();

    expect($product->fresh()?->name)->toBe('New');
});

it('only writes declared form fields', function () {
    $product = Product::create(['name' => 'Old', 'price' => 1]);

    Livewire::test(ResourceForm::class, ['resource' => 'product', 'record' => (string) $product->id])
        ->set('data.id', 999)
        ->set('data.created_at', '2000-01-01')
        ->set('data.name', 'New')
        ->call('save');

    $fresh = Product::query()->firstOrFail();

    expect($fresh->id)->toBe($product->id)
        ->and($fresh->created_at?->format('Y'))->not->toBe('2000');
});

it('keeps the record locked against the browser', function () {
    $product = Product::create(['name' => 'Old', 'price' => 1]);

    expect(fn () => Livewire::test(ResourceForm::class, ['resource' => 'product'])->set('recordId', (string) $product->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('calls the save hooks', function () {
    app(ResourceRegistry::class)->registerInstance(new class extends ProductResource
    {
        public static ?string $savedName = null;

        public function beforeSave(Model $record, array $data): array
        {
            $data['name'] = strtoupper((string) $data['name']);

            return $data;
        }

        public function afterSave(Model $record): void
        {
            self::$savedName = $record->getAttribute('name');
        }
    });

    Livewire::test(ResourceForm::class, ['resource' => 'product'])
        ->set('data.name', 'hooked')
        ->set('data.price', 1)
        ->call('save');

    expect(Product::query()->firstOrFail()->name)->toBe('HOOKED')
        ->and(app(ResourceRegistry::class)->get('product')::$savedName)->toBe('HOOKED');
});

it('forbids create and update without permission', function () {
    $product = Product::create(['name' => 'Old', 'price' => 1]);
    authorizeResources(fn (string $action) => $action === 'view');

    Livewire::test(ResourceForm::class, ['resource' => 'product'])->assertForbidden();
    Livewire::test(ResourceForm::class, ['resource' => 'product', 'record' => (string) $product->id])->assertForbidden();
});

it('cannot load or save a record outside the resource query scope', function () {
    app(ResourceRegistry::class)->registerInstance(new class extends ProductResource
    {
        public function query(Builder $query): Builder
        {
            return $query->where('status', 'draft');
        }
    });
    $outside = Product::create(['name' => 'Other tenant', 'price' => 1, 'status' => 'live']);

    Livewire::test(ResourceForm::class, ['resource' => 'product', 'record' => (string) $outside->id])->assertNotFound();
});

it('returns 404 for a record that does not exist', function () {
    Livewire::test(ResourceForm::class, ['resource' => 'product', 'record' => '999'])->assertNotFound();
});
