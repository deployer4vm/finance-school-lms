<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;

/** @extends Factory<CourseVersion> */
class CourseVersionFactory extends Factory
{
    protected $model = CourseVersion::class;

    public function definition(): array
    {
        return ['course_id' => Course::factory(), 'version' => 1, 'title' => fake()->sentence(4)];
    }
}
