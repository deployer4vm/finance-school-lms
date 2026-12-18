<?php

declare(strict_types=1);

namespace Tests\Support\Resources;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $table = 'tags';

    public $timestamps = false;

    protected $guarded = [];
}
