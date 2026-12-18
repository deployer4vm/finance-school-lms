<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use VmEngine\SynAuth\Models\User;

/** @extends Factory<Enrollment> */
class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'course_version_id' => CourseVersion::factory(), 'course_id' => fn (array $attributes) => CourseVersion::findOrFail($attributes['course_version_id'])->course_id, 'status' => 'active', 'active_slot' => 1];
    }
}
