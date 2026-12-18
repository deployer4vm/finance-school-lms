<?php

declare(strict_types=1);

use PHPUnit\Framework\ExpectationFailedException;
use Tests\Support\Resources\Product;
use Tests\Support\Resources\ProductResource;
use Tests\Support\Resources\UsesResourceFixtures;
use VmEngine\Synapse\Resources\Testing\TestsResource;

uses(UsesResourceFixtures::class, TestsResource::class);

beforeEach(function () {
    $this->setUpResourceFixtures();
    registerSynapseComponents();
});

it('proves the standard CRUD and permission paths of a resource in one call', function () {
    $this->assertResourceBehaves(ProductResource::class, [
        'create' => ['name' => 'Widget', 'price' => 5],
        'label' => 'Widget',
    ]);

    expect(Product::query()->count())->toBe(0);
});

it('fails when the example data does not validate', function () {
    expect(fn () => $this->assertResourceBehaves(ProductResource::class, [
        'create' => ['name' => 'Widget'],
        'label' => 'Widget',
    ]))->toThrow(ExpectationFailedException::class);
});
