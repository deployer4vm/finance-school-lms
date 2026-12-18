<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Academy\Models\LessonAsset;
use VmEngine\SynAuth\Models\User;

class LessonAssetFactory extends Factory
{
    protected $model = LessonAsset::class;

    public function definition(): array
    {
        return ['path' => 'academy-materials/'.fake()->uuid().'.pdf', 'original_name' => 'materi.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 100, 'created_by' => User::factory()];
    }
}
