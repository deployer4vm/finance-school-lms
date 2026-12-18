<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use Tests\Support\Resources\Product;
use Tests\Support\Resources\ProductResource;
use Tests\Support\Resources\UsesResourceFixtures;
use VmEngine\Synapse\Livewire\ResourceForm;
use VmEngine\Synapse\Livewire\ResourceList;
use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\ResourceRegistry;

uses(UsesResourceFixtures::class);

beforeEach(function () {
    $this->setUpResourceFixtures();
    registerSynapseComponents();
    authorizeResources();
    view()->addNamespace('synapse-resource-test', __DIR__.'/views');

    app(ResourceRegistry::class)->registerInstance(new class extends ProductResource
    {
        public function fields(): array
        {
            return [
                Field::text('name')->required()->cellView('synapse-resource-test::cell'),
                Field::text('sku')->inputView('synapse-resource-test::input'),
            ];
        }

        public function rowActions(Model $record): array
        {
            return [['label' => 'Preview', 'url' => 'https://example.test/preview/'.$record->getKey()]];
        }
    });
});

it('renders a custom cell view and the row actions', function () {
    $product = Product::create(['name' => 'alpha', 'price' => 1]);

    Livewire::test(ResourceList::class, ['resource' => 'product'])
        ->assertSeeHtml('<strong class="custom-cell">ALPHA</strong>')
        ->assertSee('Preview')
        ->assertSeeHtml('https://example.test/preview/'.$product->id);
});

it('renders a custom input view bound to the field data key', function () {
    Livewire::test(ResourceForm::class, ['resource' => 'product'])
        ->assertSeeHtml('class="custom-input" wire:model="data.sku" data-field="sku"');
});
