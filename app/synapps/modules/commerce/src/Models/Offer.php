<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    protected $table = 'commerce_offers';

    protected $fillable = ['course_id', 'learning_path_id', 'is_published', 'amount_minor', 'access_days', 'free_enrollment_limit', 'free_enrollment_closes_at'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'amount_minor' => 'integer', 'access_days' => 'integer',
            'free_enrollment_limit' => 'integer', 'free_enrollment_closes_at' => 'immutable_datetime'];
    }
}
