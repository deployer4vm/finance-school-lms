<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use SynDB\Modules\Commerce\Factories\SubscriptionFactory;
use VmEngine\SynAuth\Models\User;

class Subscription extends Model
{
    use HasFactory;

    protected $table = 'commerce_subscriptions';

    protected $fillable = ['user_id', 'subscription_plan_id', 'status', 'starts_at', 'period_end', 'cancel_at_period_end', 'plan_snapshot'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'period_end' => 'immutable_datetime', 'cancel_at_period_end' => 'boolean', 'plan_snapshot' => 'array'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $subscription): void {
            if (! $subscription->starts_at || ! $subscription->period_end || $subscription->period_end->lessThanOrEqualTo($subscription->starts_at)) {
                throw ValidationException::withMessages(['period_end' => 'Akhir periode harus setelah awal periode.']);
            }
        });
    }

    protected static function newFactory(): SubscriptionFactory
    {
        return SubscriptionFactory::new();
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
