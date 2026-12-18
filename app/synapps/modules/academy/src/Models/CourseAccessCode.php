<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseAccessCode extends Model
{
    protected $table = 'academy_course_access_codes';

    protected $fillable = ['issued_by', 'revoked_by', 'entitlement_id', 'label', 'code_hash', 'access_days', 'expires_at', 'revoked_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return ['access_days' => 'integer', 'expires_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(CourseEntitlement::class);
    }

    public function status(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'Revoked',
            $this->entitlement_id !== null => 'Redeemed',
            $this->expires_at->lte(now()) => 'Expired',
            default => 'Ready',
        };
    }
}
