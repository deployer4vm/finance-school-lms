<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Builder;
use Livewire\Livewire;
use Tests\Support\Resources\Category;
use Tests\Support\Resources\Product;
use Tests\Support\Resources\ProductResource;
use Tests\Support\Resources\Tag;
use Tests\Support\Resources\UsesResourceFixtures;
use VmEngine\Synapse\Livewire\ResourceForm;
use VmEngine\Synapse\Livewire\ResourceList;
use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\Resource;
use VmEngine\Synapse\Resources\ResourceRegistry;

uses(UsesResourceFixtures::class);

beforeEach(function () {
    $this->setUpResourceFixtures();
    registerSynapseComponents();
    app(ResourceRegistry::class)->register(ProductResource::class);
    authorizeResources();
});

it('shows belongsTo and tags values in list cells', function () {
    $category = Category::create(['name' => 'Gadgets']);
    $product = Product::create(['name' => 'Alpha', 'category_id' => $category->id]);
    $product->tags()->attach([Tag::create(['name' => 'new'])->id, Tag::create(['name' => 'hot'])->id]);

    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->assertSee('Gadgets')
        ->assertSee('new, hot');
});

it('loads relation values as strings for the adv-select', function () {
    $category = Category::create(['name' => 'Gadgets']);
    $product = Product::create(['name' => 'Alpha', 'price' => 1, 'category_id' => $category->id]);
    $tag = Tag::create(['name' => 'a']);
    $product->tags()->attach($tag->id);

    Livewire::test(ResourceForm::class, ['resource' => 'product', 'record' => (string) $product->id])
        ->assertSet('data.category', (string) $category->id)
        ->assertSet('data.tags', [(string) $tag->id]);
});

it('offers related rows as options, capped by optionLimit', function () {
    Category::create(['name' => 'Beta']);
    Category::create(['name' => 'Alpha']);

    $component = Livewire::test(ResourceForm::class, ['resource' => 'product'])->instance();
    $field = Field::belongsTo('category')->optionLimit(1);

    expect($component->optionsFor($field))->toBe([['value' => (string) Category::query()->where('name', 'Alpha')->value('id'), 'label' => 'Alpha']]);
});

it('scopes relation options and their validation by the related resource query hook', function () {
    app(ResourceRegistry::class)->registerInstance(new class extends Resource
    {
        public static function model(): string
        {
            return Category::class;
        }

        public static function module(): string
        {
            return 'shop';
        }

        public static function key(): string
        {
            return 'category';
        }

        public function fields(): array
        {
            return [Field::text('name')];
        }

        public function query(Builder $query): Builder
        {
            return $query->where('name', 'not like', 'hidden-%');
        }
    });
    $visible = Category::create(['name' => 'Visible']);
    $hidden = Category::create(['name' => 'hidden-other-tenant']);

    $component = Livewire::test(ResourceForm::class, ['resource' => 'product']);

    expect(collect($component->instance()->optionsFor(Field::belongsTo('category')))->pluck('label')->all())->toBe(['Visible']);

    $component->set('data.name', 'Widget')->set('data.price', 1)
        ->set('data.category', (string) $hidden->id)
        ->call('save')
        ->assertHasErrors(['data.category']);

    $component->set('data.category', (string) $visible->id)->call('save')->assertHasNoErrors();
});

it('syncs tags on update, removing the unticked ones', function () {
    $product = Product::create(['name' => 'Alpha', 'price' => 1]);
    [$a, $b] = [Tag::create(['name' => 'a'])->id, Tag::create(['name' => 'b'])->id];
    $product->tags()->attach([$a, $b]);

    Livewire::test(ResourceForm::class, ['resource' => 'product', 'record' => (string) $product->id])
        ->set('data.tags', [(string) $b])
        ->call('save')
        ->assertHasNoErrors();

    expect($product->tags()->pluck('tags.id')->all())->toBe([$b]);
});

it('clears a belongsTo when the field is emptied on update', function () {
    $category = Category::create(['name' => 'Gadgets']);
    $product = Product::create(['name' => 'Alpha', 'price' => 1, 'category_id' => $category->id]);

    Livewire::test(ResourceForm::class, ['resource' => 'product', 'record' => (string) $product->id])
        ->set('data.category', null)
        ->call('save')
        ->assertHasNoErrors();

    expect($product->fresh()?->category_id)->toBeNull();
});

it('shows a read-only hasMany count and keeps it off the form', function () {
    app(ResourceRegistry::class)->registerInstance(new class extends Resource
    {
        public static function model(): string
        {
            return Category::class;
        }

        public static function module(): string
        {
            return 'shop';
        }

        public static function key(): string
        {
            return 'category';
        }

        public function fields(): array
        {
            return [Field::text('name')->required(), Field::hasMany('products')->label('Product count')];
        }
    });

    $category = Category::create(['name' => 'Gadgets']);
    Product::create(['name' => 'Alpha', 'category_id' => $category->id]);
    Product::create(['name' => 'Beta', 'category_id' => $category->id]);

    Livewire::test(ResourceList::class, ['resource' => 'category'])
        ->assertSee('Product count')
        ->assertSeeInOrder(['Gadgets', '2']);

    Livewire::test(ResourceForm::class, ['resource' => 'category'])
        ->assertDontSee('Product count')
        ->assertSet('data', ['name' => null]);
});
