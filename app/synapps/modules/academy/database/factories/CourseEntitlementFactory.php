<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use VmEngine\SynAuth\Models\User;

/** @extends Factory<CourseEntitlement> */
class CourseEntitlementFactory extends Factory
{
    protected $model = CourseEntitlement::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'course_id' => Course::factory(), 'source_kind' => 'manual', 'source_key' => (string) Str::uuid(), 'starts_at' => now()];
    }
}
