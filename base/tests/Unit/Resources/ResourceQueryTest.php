<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Tests\Support\Resources\Category;
use Tests\Support\Resources\Product;
use Tests\Support\Resources\ProductResource;
use Tests\Support\Resources\Tag;
use Tests\Support\Resources\UsesResourceFixtures;
use VmEngine\Synapse\Resources\Resource;
use VmEngine\Synapse\Resources\ResourceQuery;

uses(UsesResourceFixtures::class);

beforeEach(function () {
    $this->setUpResourceFixtures();
    $category = Category::create(['name' => 'Gadgets']);
    Product::create(['name' => 'Alpha', 'sku' => 'A-1', 'status' => 'live', 'category_id' => $category->id]);
    Product::create(['name' => 'Beta', 'sku' => 'B-2', 'status' => 'draft']);
    Product::create(['name' => '100% Pure', 'sku' => 'C-3', 'status' => 'live']);
});

/**
 * @param  array<string, mixed>  $filters
 * @return list<string>
 */
function productNames(string $search = '', array $filters = [], string $sort = 'id', string $direction = 'asc', ?Resource $resource = null): array
{
    return (new ResourceQuery($resource ?? new ProductResource))
        ->builder($search, $filters, $sort, $direction)
        ->pluck('name')
        ->all();
}

it('lists everything by default', function () {
    expect(productNames())->toBe(['Alpha', 'Beta', '100% Pure']);
});

it('searches searchable columns case-insensitively', function () {
    expect(productNames('alp'))->toBe(['Alpha'])
        ->and(productNames('B-2'))->toBe(['Beta']);
});

it('searches through a searchable belongsTo label', function () {
    expect(productNames('gadg'))->toBe(['Alpha']);
});

it('treats LIKE wildcards and the escape character in the search term literally', function () {
    Product::create(['name' => 'Wow!', 'sku' => 'D-4']);

    expect(productNames('%'))->toBe(['100% Pure'])
        ->and(productNames('_'))->toBe([])
        ->and(productNames('!'))->toBe(['Wow!']);
});

it('applies declared filters and ignores unknown ones', function () {
    expect(productNames('', ['status' => 'live']))->toBe(['Alpha', '100% Pure'])
        ->and(productNames('', ['status' => 'live', 'bogus' => 'x']))->toBe(['Alpha', '100% Pure']);
});

it('sorts by a declared sortable field and falls back to id otherwise', function () {
    expect(productNames('', [], 'name', 'asc'))->toBe(['100% Pure', 'Alpha', 'Beta'])
        ->and(productNames('', [], 'name', 'desc'))->toBe(['Beta', 'Alpha', '100% Pure'])
        ->and(productNames('', [], 'released_at; drop table products', 'asc'))->toBe(['Alpha', 'Beta', '100% Pure'])
        ->and(productNames('', [], 'name', 'sideways'))->toBe(['100% Pure', 'Alpha', 'Beta']);
});

it('eager loads list relations so the query count does not grow with rows', function () {
    Product::query()->each(fn (Product $product) => $product->tags()->attach(Tag::create(['name' => 't'.$product->id])));

    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });

    (new ResourceQuery(new ProductResource))->builder('', [], 'id', 'asc')->get()
        ->each(fn (Product $product) => [$product->category?->name, $product->tags->count()]);

    // products + categories + tags, however many rows there are.
    expect($queries)->toBe(3);
});

it('lets the resource scope the query', function () {
    $scoped = new class extends ProductResource
    {
        public function query(Builder $query): Builder
        {
            return $query->where('status', 'draft');
        }
    };

    expect(productNames(resource: $scoped))->toBe(['Beta']);
});
