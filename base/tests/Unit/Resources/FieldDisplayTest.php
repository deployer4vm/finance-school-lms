<?php

declare(strict_types=1);

use Tests\Support\Resources\Category;
use Tests\Support\Resources\Product;
use Tests\Support\Resources\Tag;
use Tests\Support\Resources\UsesResourceFixtures;
use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\FieldDisplay;

uses(UsesResourceFixtures::class);

beforeEach(fn () => $this->setUpResourceFixtures());

it('shows plain columns as text', function () {
    $product = new Product(['name' => 'Alpha', 'price' => 12.5]);

    expect(FieldDisplay::for(Field::text('name'), $product))->toBe('Alpha')
        ->and(FieldDisplay::for(Field::number('price'), $product))->toBe('12.5');
});

it('shows the option label of a select', function () {
    $field = Field::select('status', ['live' => 'Live']);

    expect(FieldDisplay::for($field, new Product(['status' => 'live'])))->toBe('Live')
        ->and(FieldDisplay::for($field, new Product(['status' => 'gone'])))->toBe('gone');
});

it('shows toggles as Yes/No and dates as Y-m-d', function () {
    $product = new Product(['active' => false, 'released_at' => '2026-11-24']);

    expect(FieldDisplay::for(Field::toggle('active'), $product))->toBe('No')
        ->and(FieldDisplay::for(Field::date('released_at'), $product))->toBe('2026-11-24')
        ->and(FieldDisplay::for(Field::date('released_at'), new Product))->toBe('');
});

it('shows relation labels and counts', function () {
    $category = Category::create(['name' => 'Gadgets']);
    $product = Product::create(['name' => 'Alpha', 'category_id' => $category->id]);
    $product->tags()->attach([Tag::create(['name' => 'new'])->id, Tag::create(['name' => 'hot'])->id]);

    expect(FieldDisplay::for(Field::belongsTo('category'), $product))->toBe('Gadgets')
        ->and(FieldDisplay::for(Field::belongsTo('category'), new Product))->toBe('')
        ->and(FieldDisplay::for(Field::tags('tags'), $product))->toBe('new, hot')
        ->and(FieldDisplay::for(Field::hasMany('products'), Category::query()->withCount('products')->firstOrFail()))->toBe('1');
});
