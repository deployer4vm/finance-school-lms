<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentQuestion;

class AssessmentQuestionFactory extends Factory
{
    protected $model = AssessmentQuestion::class;

    public function definition(): array
    {
        return ['assessment_id' => Assessment::factory(), 'prompt' => 'Apa tujuan anggaran?', 'choices' => ['Mengatur keuangan', 'Mengabaikan biaya', 'Menambah utang', 'Menghapus tabungan'], 'correct_index' => 0, 'position' => 0];
    }
}
