<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Commerce\Models\Offer;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;

class CommerceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('CommerceDemoSeeder requires the local environment.');
        }

        $intro = Course::query()->inCatalog()->where('slug', 'demo-menyusun-anggaran-bulanan')->firstOrFail();
        $next = Course::query()->inCatalog()->where('slug', 'demo-menyiapkan-dana-darurat')->firstOrFail();
        $path = LearningPath::query()->inCatalog()->where('slug', 'demo-fondasi-keuangan-pribadi')->firstOrFail();

        DB::transaction(function () use ($intro, $next, $path): void {
            Offer::firstOrCreate(['course_id' => $intro->id], ['is_published' => true, 'amount_minor' => 0]);
            Offer::firstOrCreate(['course_id' => $next->id], [
                'is_published' => true, 'amount_minor' => 2500000, 'access_days' => 30,
            ]);
            Offer::firstOrCreate(['learning_path_id' => $path->id], [
                'is_published' => true, 'amount_minor' => 6500000, 'access_days' => 90,
            ]);

            $plan = SubscriptionPlan::firstOrCreate(['slug' => 'demo-akses-belajar-30-hari'], [
                'name' => 'Demo Akses Belajar 30 Hari', 'status' => 'published', 'currency' => 'IDR',
                'amount_minor' => 4500000, 'period_days' => 30,
            ]);
            if ($plan->wasRecentlyCreated) {
                $plan->courses()->attach([$intro->id, $next->id]);
            }

            AcademyResource::firstOrCreate(['slug' => 'demo-panduan-belajar'], [
                'title' => 'Panduan Belajar Finance School', 'kind' => 'guide', 'status' => 'published',
                'summary' => 'Mulai dari silabus sampai sertifikat.',
                'content' => "Buka Courses untuk melihat silabus dan membaca Preview.\n\nGunakan My Learning untuk melanjutkan kelas atau melihat Learning Path yang sudah diikuti. Setelah semua syarat kelas terpenuhi, buka My Certificates untuk melihat sertifikat yang sudah diterbitkan.",
            ]);
            AcademyResource::firstOrCreate(['slug' => 'demo-template-ebook'], [
                'title' => 'Panduan Anggaran Bulanan', 'kind' => 'ebook', 'status' => 'draft',
                'summary' => 'Unggah PDF panduan yang sudah disetujui sebelum terbit.',
            ]);
            AcademyResource::firstOrCreate(['slug' => 'demo-template-live'], [
                'title' => 'Klinik Anggaran Bulanan', 'kind' => 'live', 'status' => 'draft',
                'summary' => 'Isi jadwal dan link pertemuan setelah host ditetapkan.',
            ]);
        });
    }
}
