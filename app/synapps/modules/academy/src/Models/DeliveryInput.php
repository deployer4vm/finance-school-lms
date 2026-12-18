<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryInput extends Model
{
    protected $table = 'academy_delivery_inputs';

    protected $primaryKey = 'feature';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['feature', 'status', 'owner', 'reference', 'notes', 'updated_by'];
}
