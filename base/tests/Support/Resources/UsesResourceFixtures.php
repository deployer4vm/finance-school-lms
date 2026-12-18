<?php

declare(strict_types=1);

namespace Tests\Support\Resources;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Creates the tables behind the Product/Category/Tag resource fixtures. */
trait UsesResourceFixtures
{
    protected function setUpResourceFixtures(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('status')->default('draft');
            $table->boolean('active')->default(true);
            $table->date('released_at')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->timestamps();
        });

        Schema::create('product_tag', function (Blueprint $table) {
            $table->foreignId('product_id');
            $table->foreignId('tag_id');
        });
    }
}
