<?php

declare(strict_types=1);

namespace SynDB\Modules\Commerce\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Commerce\Models\Subscription;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;
use VmEngine\SynAuth\Models\User;

/** @extends Factory<Subscription> */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'subscription_plan_id' => SubscriptionPlan::factory(), 'status' => 'pending', 'starts_at' => now(), 'period_end' => now()->addDays(30)];
    }
}
