<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use VmEngine\SynAuth\Models\User;

class CourseEditorialWorkflow
{
    public function lockVersion(Course $course, int $versionId): CourseVersion
    {
        abort_if($course->status === 'archived', 409, 'Kelas arsip tidak dapat diubah.');
        $version = $course->versions()->orderByDesc('version')->lockForUpdate()->firstOrFail();
        abort_unless($version->id === $versionId, 409, 'Versi sudah berubah. Muat ulang halaman sebelum melanjutkan.');

        return $version;
    }

    public function editable(CourseVersion $version): void
    {
        abort_unless($version->isEditable(), 409, 'Hanya draft yang dapat diubah. Minta revisi atau buat versi baru.');
    }

    public function readiness(Course $course, CourseVersion $version): void
    {
        $issues = [];
        if (trim($version->title) === '' || trim($version->overview ?? '') === '') {
            $issues[] = 'Judul dan ringkasan kelas wajib diisi.';
        }
        $instructors = $course->instructors()->get()->filter(fn (User $user) => $user->isActive() && $user->canAccessBackend() && $user->can('academy.courses.update'));
        if ($instructors->isEmpty()) {
            $issues[] = 'Tetapkan minimal satu instruktur aktif yang memiliki izin mengelola kelas.';
        }
        if (! $course->reviewers()->get()->contains(fn (User $user) => $user->isActive() && $user->canAccessBackend() && $user->can('academy.review.update') && $user->id !== $course->created_by && $user->id !== $version->submitted_by && ! $instructors->contains('id', $user->id))) {
            $issues[] = 'Tetapkan reviewer aktif yang independen dari pembuat, pengaju, dan instruktur kelas.';
        }
        $rules = $version->completion_rules ?? [];
        if (($rules['type'] ?? null) !== 'all_mandatory_lessons' || ! in_array($rules['certificate_policy'] ?? null, ['none', 'manual_review', 'after_assessment'], true)) {
            $issues[] = 'Pilih aturan penyelesaian dan kebijakan sertifikat secara eksplisit.';
        }
        $modules = $version->modules()->with('lessons')->get();
        if ($modules->isEmpty() || ! $modules->flatMap->lessons->contains('mandatory', true)) {
            $issues[] = 'Sediakan modul dan minimal satu materi wajib.';
        }
        foreach ($modules as $module) {
            if (trim($module->title) === '' || $module->lessons->isEmpty()) {
                $issues[] = 'Setiap modul harus memiliki judul dan materi.';
            }
            foreach ($module->lessons as $lesson) {
                $supported = in_array($lesson->type, ['reading', 'video', 'audio', 'document'], true);
                $validContent = $lesson->type === 'reading' ? trim($lesson->body ?? '') !== '' : app(LessonMedia::class)->available($lesson);
                if (! $supported || trim($lesson->title) === '' || ! $validContent || ($lesson->is_preview && $lesson->type !== 'reading')) {
                    $issues[] = 'Lengkapi bacaan atau upload file yang sesuai: '.$lesson->title.'. Preview hanya tersedia untuk bacaan.';
                }
            }
        }
        app(AssessmentEngine::class)->ready($version);
        if ($issues !== []) {
            throw ValidationException::withMessages(['readiness' => array_values(array_unique($issues))]);
        }
    }

    public function transition(Course $course, CourseVersion $version, User $actor, string $action, ?string $note = null): void
    {
        $from = $version->workflow_status;
        if ($action === 'submit') {
            $this->editable($version);
            $version->submitted_by = $actor->id;
            $this->readiness($course, $version);
            $version->fill(['workflow_status' => 'in_review', 'submitted_at' => now(), 'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null]);
        } elseif ($action === 'withdraw') {
            abort_unless(in_array($from, ['in_review', 'approved'], true) && $version->published_at === null, 409, 'Hanya pengajuan aktif yang dapat ditarik.');
            $version->fill(['workflow_status' => 'draft', 'submitted_by' => null, 'submitted_at' => null, 'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => $note]);
        } elseif (in_array($action, ['approve', 'request_changes'], true)) {
            abort_unless($from === 'in_review' && $version->published_at === null, 409, 'Versi ini tidak sedang menunggu review.');
            abort_unless($course->reviewers()->whereKey($actor->id)->exists(), 403, 'Anda bukan reviewer yang ditugaskan.');
            abort_if($actor->id === $version->submitted_by || $actor->id === $course->created_by || $course->instructors()->whereKey($actor->id)->exists(), 403, 'Review harus dilakukan oleh reviewer independen.');
            if ($action === 'approve') {
                $this->readiness($course, $version);
            }
            $version->fill(['workflow_status' => $action === 'approve' ? 'approved' : 'draft', 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $note]);
        } elseif ($action === 'publish') {
            abort_unless($from === 'approved' && $version->published_at === null, 409, 'Publikasi memerlukan persetujuan reviewer.');
            $reviewer = User::find($version->reviewed_by);
            abort_unless($reviewer && $reviewer->isActive() && $reviewer->canAccessBackend() && $reviewer->can('academy.review.update') && $course->reviewers()->whereKey($reviewer->id)->exists(), 409, 'Reviewer persetujuan harus tetap aktif dan ditugaskan.');
            abort_if($reviewer->id === $course->created_by || $reviewer->id === $version->submitted_by || $course->instructors()->whereKey($reviewer->id)->exists(), 409, 'Persetujuan reviewer tidak lagi independen.');
            $this->readiness($course, $version);
            $version->fill(['workflow_status' => 'published', 'published_at' => now()]);
            $course->update(['status' => 'published']);
        } else {
            abort(422, 'Aksi editorial tidak dikenali.');
        }
        $version->save();
        $this->record($version, $actor, $action, $from, $version->workflow_status, $note);
    }

    public function revision(Course $course, CourseVersion $published, User $actor): CourseVersion
    {
        abort_unless($published->published_at !== null && $published->published_at->lte(now()), 409, 'Versi sebelumnya harus sudah terbit.');
        $version = $course->versions()->create([
            'version' => $published->version + 1, 'title' => $published->title,
            'overview' => $published->overview, 'overview_html' => $published->overview_html, 'completion_rules' => $published->completion_rules, 'workflow_status' => 'draft',
        ] + $published->only(CatalogDetails::FIELDS));
        $moduleIds = [];
        foreach ($published->modules()->with('lessons')->get() as $module) {
            $copy = $version->modules()->create($module->only(['title', 'position']));
            $moduleIds[$module->id] = $copy->id;
            foreach ($module->lessons as $lesson) {
                $copy->lessons()->create($lesson->only(['title', 'type', 'body', 'body_html', 'position', 'mandatory', 'is_preview', 'config', 'asset_id']));
            }
        }
        $assignment = $published->practicalAssignment()->first();
        if ($assignment) {
            $version->practicalAssignment()->create($assignment->only(['title', 'instructions', 'instructions_html', 'required', 'minimum_score', 'rubric']));
        }
        foreach ($published->assessments()->with('questions')->get() as $assessment) {
            $copyAssessment = $version->assessments()->create($assessment->only([
                'kind', 'title', 'passing_percentage', 'max_attempts', 'cooldown_minutes',
                'time_limit_minutes', 'score_policy', 'required_for_completion', 'question_mode', 'questions_per_attempt',
            ]) + ['course_module_id' => $assessment->course_module_id === null ? null : $moduleIds[$assessment->course_module_id]]);
            foreach ($assessment->questions as $question) {
                $copyAssessment->questions()->create($question->only(['prompt', 'choices', 'correct_index', 'explanation', 'position', 'bank_item_id', 'points']));
            }
        }
        $this->record($version, $actor, 'create_revision', 'published', 'draft', null);

        return $version;
    }

    private function record(CourseVersion $version, User $actor, string $action, string $from, string $to, ?string $note): void
    {
        DB::table('academy_course_workflow_events')->insert([
            'course_version_id' => $version->id, 'actor_id' => $actor->id, 'action' => $action,
            'from_status' => $from, 'to_status' => $to, 'note' => $note, 'created_at' => now(),
        ]);
    }
}
