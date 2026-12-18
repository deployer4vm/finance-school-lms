<?php

declare(strict_types=1);

namespace SynDB\Modules\Academy\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use SynApps\Modules\Academy\Models\Certificate;
use SynApps\Modules\Academy\Models\Enrollment;

class CertificateFactory extends Factory
{
    protected $model = Certificate::class;

    public function definition(): array
    {
        return ['public_id' => (string) Str::uuid(), 'number' => 'SK-'.fake()->unique()->bothify('##########'), 'verification_token' => Str::random(64), 'enrollment_id' => Enrollment::factory(), 'student_name' => 'Peserta Uji', 'course_title' => 'Keuangan Dasar', 'course_version' => 1, 'issuer_name' => 'Sekolah Keuangan', 'issued_at' => now()];
    }
}
