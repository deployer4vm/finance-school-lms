<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;

class OrderEvent extends Model
{
    protected $table = 'commerce_order_events';

    protected $fillable = ['actor_id', 'type', 'provider', 'reference', 'amount_minor', 'currency', 'note'];
}
