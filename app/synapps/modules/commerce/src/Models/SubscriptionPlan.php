<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SynApps\Modules\Academy\Models\Course;
use SynDB\Modules\Commerce\Factories\SubscriptionPlanFactory;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $table = 'commerce_subscription_plans';

    protected $fillable = ['slug', 'name', 'status', 'currency', 'amount_minor', 'period_days'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'period_days' => 'integer'];
    }

    protected static function newFactory(): SubscriptionPlanFactory
    {
        return SubscriptionPlanFactory::new();
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'commerce_plan_courses')->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
