<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Tests\Support\Resources\Product;
use Tests\Support\Resources\ProductResource;
use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\InvalidResourceException;
use VmEngine\Synapse\Resources\Resource;
use VmEngine\Synapse\Resources\ResourceRegistry;

/**
 * An anonymous resource with the given fields and model (static state, as model() is static).
 *
 * @param  list<Field>  $fields
 */
function resourceWith(array $fields, string $model = Product::class): Resource
{
    $resource = new class extends Resource
    {
        /** @var list<Field> */
        public static array $fieldList = [];

        public static string $modelClass = Product::class;

        public static function model(): string
        {
            return self::$modelClass;
        }

        public static function module(): string
        {
            return 'shop';
        }

        public function fields(): array
        {
            return self::$fieldList;
        }
    };

    $resource::$fieldList = $fields;
    $resource::$modelClass = $model;

    return $resource;
}

it('registers and finds a resource by key', function () {
    $registry = new ResourceRegistry;
    $registry->register(ProductResource::class);

    expect($registry->get('product'))->toBeInstanceOf(ProductResource::class)
        ->and($registry->has('product'))->toBeTrue()
        ->and($registry->forModule('shop'))->toHaveCount(1)
        ->and($registry->forModule('other'))->toBe([]);
});

it('throws for an unknown key', function () {
    (new ResourceRegistry)->get('nope');
})->throws(InvalidResourceException::class, 'Unknown resource "nope"');

it('rejects a class that is not a Resource', function () {
    (new ResourceRegistry)->register(stdClass::class);
})->throws(InvalidResourceException::class, 'must extend');

it('rejects a missing class', function () {
    (new ResourceRegistry)->register('Nope\\Missing');
})->throws(InvalidResourceException::class, 'not found');

it('rejects a model that is not Eloquent', function () {
    (new ResourceRegistry)->registerInstance(resourceWith([Field::text('a')], stdClass::class));
})->throws(InvalidResourceException::class, 'Eloquent model');

it('rejects duplicate field names', function () {
    (new ResourceRegistry)->registerInstance(resourceWith([Field::text('a'), Field::text('a')]));
})->throws(InvalidResourceException::class, 'duplicate field "a"');

it('rejects a relation field whose method is missing', function () {
    (new ResourceRegistry)->registerInstance(resourceWith([Field::belongsTo('ghost')]));
})->throws(InvalidResourceException::class, 'relation "ghost"');

it('rejects a relation of the wrong kind', function () {
    // "category" is a BelongsTo, not a many-to-many relation.
    (new ResourceRegistry)->registerInstance(resourceWith([Field::tags('category')]));
})->throws(InvalidResourceException::class, 'BelongsToMany');

it('rejects a select without options', function () {
    (new ResourceRegistry)->registerInstance(resourceWith([Field::select('status', [])]));
})->throws(InvalidResourceException::class, 'options');

it('requires WithDeleteToken on the model', function () {
    $model = new class extends Model
    {
        protected $table = 'products';
    };

    (new ResourceRegistry)->registerInstance(resourceWith([Field::text('name')], $model::class));
})->throws(InvalidResourceException::class, 'WithDeleteToken');

it('loads resources from compiled module config', function () {
    $registry = new ResourceRegistry;
    $registry->loadFromConfig(['shop' => ['resources' => [ProductResource::class]], 'blog' => []]);

    expect($registry->all())->toHaveKey('product')->toHaveCount(1);
});
