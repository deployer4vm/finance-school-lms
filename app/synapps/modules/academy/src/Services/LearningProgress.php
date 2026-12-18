<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\CourseReview;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Notifications\AcademyLearningNotification;
use VmEngine\Synapse\Notifications\Notify;

class LearningProgress
{
    public function lessons(Enrollment $enrollment): Builder
    {
        return Lesson::whereHas('module', fn ($query) => $query->where('course_version_id', $enrollment->course_version_id));
    }

    public function summary(Enrollment $enrollment): array
    {
        $mandatoryIds = $this->lessons($enrollment)->where('mandatory', true)->pluck('id');
        $completed = DB::table('academy_lesson_progress')->where('enrollment_id', $enrollment->id)->whereIn('lesson_id', $mandatoryIds)->whereNotNull('completed_at')->count();
        $total = $mandatoryIds->count();

        return ['completed' => $completed, 'total' => $total, 'percent' => $total > 0 ? (int) floor($completed * 100 / $total) : 0];
    }

    /** The caller must hold the enrollment lock and validate lesson ownership. */
    public function save(Enrollment $enrollment, Lesson $lesson, ?int $position, bool $complete): array
    {
        $row = DB::table('academy_lesson_progress')->where('enrollment_id', $enrollment->id)->where('lesson_id', $lesson->id)->first();
        $now = now();
        $values = [
            'last_position_seconds' => $position ?? $row?->last_position_seconds ?? 0,
            'furthest_position_seconds' => max($position ?? 0, $row?->furthest_position_seconds ?? 0),
            'started_at' => $row?->started_at ?? $now, 'last_seen_at' => $now,
            'completed_at' => $row?->completed_at ?? ($complete ? $now : null), 'updated_at' => $now,
        ];
        DB::table('academy_lesson_progress')->updateOrInsert(['enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id], [...$values, 'created_at' => $row?->created_at ?? $now]);
        $enrollment->update(['last_lesson_id' => $lesson->id, 'started_at' => $enrollment->started_at ?? $now]);
        $this->syncStatus($enrollment);

        return $this->summary($enrollment);
    }

    public function awaitsReview(Enrollment $enrollment, ?array $summary = null): bool
    {
        return $enrollment->version->requiresCourseReview()
            && ($enrollment->status !== 'completed' || $enrollment->completed_at === null)
            && $this->learningRequirementsMet($enrollment, $summary);
    }

    public function completionRequirementsMet(Enrollment $enrollment): bool
    {
        return $this->learningRequirementsMet($enrollment)
            && (! $enrollment->version->requiresCourseReview()
                || CourseReview::where('course_id', $enrollment->course_id)->where('user_id', $enrollment->user_id)->exists());
    }

    /** The caller must hold the enrollment lock. */
    public function syncStatus(Enrollment $enrollment): void
    {
        $wasCompleted = $enrollment->status === 'completed' && $enrollment->completed_at !== null;
        $finished = $this->completionRequirementsMet($enrollment);
        $enrollment->update([
            'status' => $finished ? 'completed' : 'in_progress',
            'completed_at' => $finished ? ($enrollment->completed_at ?? now()) : null,
        ]);
        if (! $finished || $wasCompleted) {
            return;
        }

        if (($enrollment->version->completion_rules['certificate_policy'] ?? null) === 'after_assessment'
            && $enrollment->version->assessment()->exists()) {
            app(CertificateIssuer::class)->issue($enrollment);
        }

        Notify::make(new AcademyLearningNotification(
            'Course completed', $enrollment->version->title,
            route('academy.learning.player', $enrollment->id, absolute: false), 'ph ph-check-circle',
        ))->toUsers($enrollment->user_id)->send();
    }

    private function learningRequirementsMet(Enrollment $enrollment, ?array $summary = null): bool
    {
        $engine = app(AssessmentEngine::class);
        if (($enrollment->version->completion_rules['type'] ?? null) !== 'all_mandatory_lessons'
            || ! $engine->finalEligible($enrollment, $summary) || ! $engine->passed($enrollment)) {
            return false;
        }

        $assignment = $enrollment->version->practicalAssignment()->where('required', true)->first();

        return $assignment === null || $assignment->submissions()->where('enrollment_id', $enrollment->id)->where('status', 'approved')->exists();
    }
}
