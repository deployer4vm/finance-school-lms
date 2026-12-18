<?php

declare(strict_types=1);

namespace SynDB\Modules\Commerce\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;

/** @extends Factory<SubscriptionPlan> */
class SubscriptionPlanFactory extends Factory
{
    protected $model = SubscriptionPlan::class;

    public function definition(): array
    {
        return ['slug' => fake()->unique()->slug(), 'name' => fake()->sentence(3), 'status' => 'draft'];
    }
}
