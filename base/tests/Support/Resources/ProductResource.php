<?php

declare(strict_types=1);

namespace Tests\Support\Resources;

use VmEngine\Synapse\Resources\Field;
use VmEngine\Synapse\Resources\Filter;
use VmEngine\Synapse\Resources\Resource;

class ProductResource extends Resource
{
    public static function model(): string
    {
        return Product::class;
    }

    public static function module(): string
    {
        return 'shop';
    }

    public function acl(): ?string
    {
        return 'shop.product';
    }

    public function fields(): array
    {
        return [
            Field::text('name')->required()->sortable()->searchable()->rules(['max:100']),
            Field::text('sku')->sortable()->searchable(),
            Field::number('price')->required()->sortable(),
            Field::select('status', ['draft' => 'Draft', 'live' => 'Live'])->sortable(),
            Field::toggle('active'),
            Field::date('released_at')->label('Released'),
            Field::belongsTo('category')->searchable(),
            Field::tags('tags'),
        ];
    }

    public function filters(): array
    {
        return [Filter::select('status', 'Status', ['draft' => 'Draft', 'live' => 'Live'])];
    }
}
