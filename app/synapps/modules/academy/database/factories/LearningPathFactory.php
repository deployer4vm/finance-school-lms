<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use SynApps\Modules\Academy\Models\LearningPath;
use VmEngine\SynAuth\Models\User;

/** @extends Factory<LearningPath> */
class LearningPathFactory extends Factory
{
    protected $model = LearningPath::class;

    public function definition(): array
    {
        return ['public_id' => (string) Str::uuid(), 'slug' => fake()->unique()->slug(), 'status' => 'draft', 'created_by' => User::factory()];
    }
}
