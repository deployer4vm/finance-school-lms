<?php

declare(strict_types=1);

use Tests\Support\Resources\Product;
use Tests\Support\Resources\ProductResource;
use VmEngine\Synapse\Resources\FailClosedResourceAuthorizer;
use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\Filter;

it('derives key and labels from the class name', function () {
    $resource = new ProductResource;

    expect(ProductResource::key())->toBe('product')
        ->and($resource->label())->toBe('Product')
        ->and($resource->pluralLabel())->toBe('Products')
        ->and(ProductResource::model())->toBe(Product::class);
});

it('gives an anonymous subclass the key of the resource it extends', function () {
    $tweaked = new class extends ProductResource {};

    expect($tweaked::key())->toBe('product');
});

it('builds fields fluently', function () {
    $field = Field::text('first_name')->required()->sortable()->searchable()->hideOnList();

    expect($field->type)->toBe('text')
        ->and($field->label)->toBe('First Name')
        ->and($field->required)->toBeTrue()
        ->and($field->sortable)->toBeTrue()
        ->and($field->searchable)->toBeTrue()
        ->and($field->onList)->toBeFalse()
        ->and($field->onForm)->toBeTrue();
});

it('keeps has-many fields off the form', function () {
    expect(Field::hasMany('items')->onForm)->toBeFalse();
});

it('applies a select filter to a query column', function () {
    $query = Product::query();

    Filter::select('status', 'Status', ['live' => 'Live'])->apply($query, 'live');

    expect($query->toSql())->toContain('"status" = ?')
        ->and($query->getBindings())->toBe(['live']);
});

it('ignores a non-scalar value for a column filter (crafted query string)', function () {
    $query = Product::query();

    Filter::select('status', 'Status', ['live' => 'Live'])->apply($query, ['live', 'draft']);

    expect($query->toSql())->not->toContain('where');
});

it('ignores an empty filter value', function () {
    $query = Product::query();

    Filter::select('status', 'Status', ['live' => 'Live'])->apply($query, '');

    expect($query->toSql())->not->toContain('where');
});

it('opens a resource by default only when it declares no acl', function () {
    $authorizer = new FailClosedResourceAuthorizer;

    expect($authorizer->allows(new ProductResource, 'view'))->toBeFalse();

    $open = new class extends ProductResource
    {
        public function acl(): ?string
        {
            return null;
        }
    };

    expect($authorizer->allows($open, 'view'))->toBeTrue();
});

it('maps actions to acl permission strings', function () {
    $resource = new ProductResource;

    expect($resource->permission('view'))->toBe('shop.product.read')
        ->and($resource->permission('create'))->toBe('shop.product.create')
        ->and($resource->permission('update'))->toBe('shop.product.update')
        ->and($resource->permission('delete'))->toBe('shop.product.delete');
});
