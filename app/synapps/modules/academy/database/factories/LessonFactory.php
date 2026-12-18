<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\Lesson;

/** @extends Factory<Lesson> */
class LessonFactory extends Factory
{
    protected $model = Lesson::class;

    public function definition(): array
    {
        return ['course_module_id' => CourseModule::factory(), 'title' => fake()->sentence(3), 'type' => 'reading'];
    }
}
