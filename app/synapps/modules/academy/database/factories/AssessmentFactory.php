<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\CourseVersion;

class AssessmentFactory extends Factory
{
    protected $model = Assessment::class;

    public function definition(): array
    {
        return ['course_version_id' => CourseVersion::factory(), 'title' => 'Evaluasi akhir', 'passing_percentage' => 70, 'max_attempts' => 2, 'cooldown_minutes' => 0, 'time_limit_minutes' => null, 'score_policy' => 'best'];
    }
}
