<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;

class InstitutionSeat extends Model
{
    protected $table = 'academy_institution_seats';

    protected $fillable = ['institution_id', 'user_id', 'revoked_at'];

    protected function casts(): array
    {
        return ['revoked_at' => 'immutable_datetime'];
    }

    public function sourceKey(): string
    {
        return 'institution-seat:'.$this->id;
    }
}
