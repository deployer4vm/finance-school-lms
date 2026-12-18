<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Models\LearningPathVersion;

/** @extends Factory<LearningPathVersion> */
class LearningPathVersionFactory extends Factory
{
    protected $model = LearningPathVersion::class;

    public function definition(): array
    {
        return ['learning_path_id' => LearningPath::factory(), 'version' => 1, 'title' => fake()->sentence(4)];
    }
}
