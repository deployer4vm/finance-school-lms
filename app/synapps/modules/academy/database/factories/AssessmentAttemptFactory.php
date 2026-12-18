<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\Enrollment;

class AssessmentAttemptFactory extends Factory
{
    protected $model = AssessmentAttempt::class;

    public function definition(): array
    {
        return ['assessment_id' => Assessment::factory(), 'enrollment_id' => Enrollment::factory(), 'attempt_number' => 1, 'status' => 'in_progress', 'snapshot' => ['questions' => [], 'passing_percentage' => 70], 'started_at' => now()];
    }
}
