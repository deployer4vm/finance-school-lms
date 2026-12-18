<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SynApps\Modules\Academy\Models\Certificate;
use SynApps\Modules\Academy\Models\Enrollment;
use VmEngine\SynAuth\Models\User;

class CertificateIssuer
{
    public function eligible(Enrollment $enrollment): bool
    {
        return in_array($enrollment->status, ['active', 'in_progress', 'completed'], true)
            && $enrollment->version->published_at !== null && $enrollment->version->published_at->lte(now())
            && app(LearningProgress::class)->completionRequirementsMet($enrollment);
    }

    /** Caller holds the enrollment lock. Automatic issue is reserved for after_assessment policy. */
    public function issue(Enrollment $enrollment, ?User $reviewer = null): Certificate
    {
        $policy = $enrollment->version->completion_rules['certificate_policy'] ?? null;
        abort_unless($this->eligible($enrollment), 409, 'Syarat kelulusan belum terpenuhi.');
        if ($reviewer === null) {
            abort_unless($policy === 'after_assessment' && $enrollment->version->assessment()->exists(), 409, 'Kebijakan kelas tidak mengizinkan penerbitan otomatis.');
        } else {
            abort_unless($policy === 'manual_review' && $reviewer->isActive() && $reviewer->canAccessBackend() && $reviewer->can('academy.certificates.create'), 403);
            $course = $enrollment->course;
            abort_unless($course->reviewers()->whereKey($reviewer->id)->exists(), 403, 'Anda bukan reviewer yang ditugaskan.');
            abort_if($reviewer->id === $enrollment->user_id || $reviewer->id === $course->created_by || $course->instructors()->whereKey($reviewer->id)->exists(), 403, 'Pemeriksaan kelulusan harus independen.');
        }
        $existing = Certificate::where('enrollment_id', $enrollment->id)->first();
        if ($existing) {
            return $existing;
        }
        $certificate = Certificate::create([
            'public_id' => (string) Str::uuid(), 'number' => 'SK-'.now()->format('Y').'-'.Str::upper(Str::random(12)),
            'verification_token' => Str::random(64), 'enrollment_id' => $enrollment->id,
            'student_name' => $enrollment->user->name, 'course_title' => $enrollment->version->title,
            'course_version' => $enrollment->version->version, 'issuer_name' => config('synapps.apps.title', 'Sekolah Keuangan'),
            'issued_at' => now(), 'issued_by' => $reviewer?->id,
        ]);
        DB::table('academy_certificate_events')->insert(['certificate_id' => $certificate->id, 'actor_id' => $reviewer?->id, 'action' => 'issued', 'note' => $reviewer ? 'Persetujuan kelulusan reviewer.' : 'Lulus evaluasi dan seluruh materi wajib.', 'created_at' => now()]);

        return $certificate;
    }

    public function revoke(Certificate $certificate, User $actor, string $reason): void
    {
        abort_unless($actor->isActive() && $actor->canAccessBackend() && CourseEditorialAccess::isAdministrator($actor) && $actor->can('academy.certificates.update'), 403);
        if ($certificate->revoked_at !== null) {
            return;
        }
        $certificate->update(['revoked_at' => now(), 'revocation_reason' => $reason]);
        DB::table('academy_certificate_events')->insert(['certificate_id' => $certificate->id, 'actor_id' => $actor->id, 'action' => 'revoked', 'note' => $reason, 'created_at' => now()]);
    }
}
