<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\DailyQuiz;
use SynApps\Modules\Academy\Models\SponsorshipProgram;
use SynApps\Modules\Academy\Services\LearningAchievements;

class AcademyGrowthDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('AcademyGrowthDemoSeeder requires the local environment.');
        }

        $course = Course::query()->inCatalog()->where('slug', 'demo-menyiapkan-dana-darurat')->firstOrFail();

        DB::transaction(function () use ($course): void {
            DailyQuiz::firstOrCreate(['quiz_date' => now(LearningAchievements::TIME_ZONE)->toDateString()], [
                'question' => 'Apa yang dicatat dalam anggaran bulanan?',
                'choices' => ['Pendapatan dan pengeluaran', 'Pengeluaran saja', 'Pendapatan saja', 'Saldo akhir saja'],
                'correct_index' => 0,
                'explanation' => 'Mencatat pendapatan dan pengeluaran membantu melihat aliran uang selama satu bulan.',
                'is_published' => true,
            ]);

            SponsorshipProgram::firstOrCreate(['public_id' => 'cb3b579f-4416-4441-9dd6-ffafb93c26c2'], [
                'course_id' => $course->id, 'title' => 'Demo Akses Belajar Bersponsor',
                'sponsor_reference' => 'Local pilot', 'status' => 'active', 'capacity' => 3,
                'access_days' => 30, 'show_public_report' => true,
            ]);
        }, 3);
    }
}
