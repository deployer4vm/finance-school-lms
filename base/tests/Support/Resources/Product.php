<?php

declare(strict_types=1);

namespace Tests\Support\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use VmEngine\Synapse\Traits\WithDeleteToken;

class Product extends Model
{
    use WithDeleteToken;

    protected $table = 'products';

    protected $guarded = [];

    protected $casts = ['active' => 'boolean', 'released_at' => 'date'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'product_tag');
    }
}
