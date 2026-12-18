<?php

declare(strict_types=1);

namespace Tests\Support\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use VmEngine\Synapse\Traits\WithDeleteToken;

class Category extends Model
{
    use WithDeleteToken;

    protected $table = 'categories';

    public $timestamps = false;

    protected $guarded = [];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
