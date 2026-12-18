<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Academy\Models\LearningPathEnrollment;
use SynApps\Modules\Academy\Models\LearningPathVersion;
use VmEngine\SynAuth\Models\User;

/** @extends Factory<LearningPathEnrollment> */
class LearningPathEnrollmentFactory extends Factory
{
    protected $model = LearningPathEnrollment::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'learning_path_version_id' => LearningPathVersion::factory(),
            'learning_path_id' => fn (array $attributes) => LearningPathVersion::findOrFail($attributes['learning_path_version_id'])->learning_path_id,
        ];
    }
}
