<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SynApps\Modules\Commerce\Models\Subscription;
use SynDB\Modules\Academy\Factories\CourseEntitlementFactory;

class CourseEntitlement extends Model
{
    use HasFactory;

    protected $table = 'academy_course_entitlements';

    protected $fillable = ['user_id', 'course_id', 'source_kind', 'source_key', 'subscription_id', 'starts_at', 'expires_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    protected static function newFactory(): CourseEntitlementFactory
    {
        return CourseEntitlementFactory::new();
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
