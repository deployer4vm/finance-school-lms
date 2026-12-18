<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\Enrollment;

class CourseParticipantReport
{
    public const STATUS_LABELS = [
        'active' => 'Active',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'suspended' => 'Suspended',
        'cancelled' => 'Cancelled',
    ];

    public const ASSIGNMENT_STATUS_LABELS = [
        'submitted' => 'Submitted',
        'changes_requested' => 'Changes requested',
        'approved' => 'Approved',
    ];

    public function enrollments(Course $course, array $filters): Builder
    {
        return Enrollment::where('course_id', $course->id)
            ->when(isset($filters['q']), fn (Builder $query) => $query
                ->whereHas('user', fn (Builder $users) => $users->where('name', 'like', '%'.$filters['q'].'%')))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['version'] ?? null, fn (Builder $query) => $query->where('course_version_id', $filters['version']))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->where('created_at', '<', Carbon::parse($to)->addDay()->startOfDay()));
    }

    public function withResults(Builder $enrollments): Builder
    {
        $lessons = DB::table('academy_lessons as lesson')->join('academy_course_modules as module', 'module.id', '=', 'lesson.course_module_id')
            ->whereColumn('module.course_version_id', 'academy_enrollments.course_version_id')->where('lesson.mandatory', true);
        $completed = (clone $lessons)->join('academy_lesson_progress as progress', 'progress.lesson_id', '=', 'lesson.id')
            ->whereColumn('progress.enrollment_id', 'academy_enrollments.id')->whereNotNull('progress.completed_at');

        $quizzes = DB::table('academy_assessments as quiz')
            ->whereColumn('quiz.course_version_id', 'academy_enrollments.course_version_id')
            ->where('quiz.kind', Assessment::MODULE)->where('quiz.required_for_completion', true);
        $passed = (clone $quizzes)->whereExists(fn ($query) => $query->selectRaw('1')->from('academy_assessment_attempts as attempt')
            ->whereColumn('attempt.assessment_id', 'quiz.id')->whereColumn('attempt.enrollment_id', 'academy_enrollments.id')
            ->where('attempt.status', 'submitted')->where('attempt.passed', true));

        $submission = DB::table('academy_practical_submissions as submission')
            ->join('academy_practical_assignments as assignment', 'assignment.id', '=', 'submission.practical_assignment_id')
            ->whereColumn('submission.enrollment_id', 'academy_enrollments.id')
            ->whereColumn('assignment.course_version_id', 'academy_enrollments.course_version_id')
            ->orderByDesc('submission.revision')->limit(1);

        return $enrollments->select('academy_enrollments.*')
            ->addSelect([
                'required_lessons' => $lessons->selectRaw('COUNT(*)'),
                'completed_lessons' => $completed->selectRaw('COUNT(*)'),
                'required_quizzes' => $quizzes->selectRaw('COUNT(*)'),
                'passed_quizzes' => $passed->selectRaw('COUNT(*)'),
                'pretest_score' => $this->scores(Assessment::PRETEST)->where('attempt.status', 'submitted'),
                'final_score' => $this->scores(Assessment::FINAL)
                    ->whereIn('attempt.status', ['submitted', 'expired'])
                    ->reorder()->orderByRaw('CASE WHEN evaluation.score_policy = ? THEN attempt.score_basis_points END DESC', [Assessment::BEST])
                    ->orderByDesc('attempt.attempt_number'),
                'assignment_status' => (clone $submission)->select('submission.status'),
                'assignment_score' => $submission->select('submission.score'),
                'certificate_status' => DB::table('academy_certificates')->whereColumn('enrollment_id', 'academy_enrollments.id')
                    ->selectRaw("CASE WHEN revoked_at IS NULL THEN 'Issued' ELSE 'Revoked' END")->limit(1),
            ])
            ->with(['user:id,name', 'version:id,version'])
            ->withCasts([
                'required_lessons' => 'integer', 'completed_lessons' => 'integer', 'required_quizzes' => 'integer', 'passed_quizzes' => 'integer',
                'pretest_score' => 'integer', 'final_score' => 'integer', 'assignment_score' => 'integer',
            ]);
    }

    public static function percentage(?int $basisPoints): ?string
    {
        return $basisPoints === null ? null : number_format($basisPoints / 100, 2, '.', '');
    }

    private function scores(string $kind): Builder
    {
        return AssessmentAttempt::query()->from('academy_assessment_attempts as attempt')
            ->join('academy_assessments as evaluation', 'evaluation.id', '=', 'attempt.assessment_id')
            ->whereColumn('attempt.enrollment_id', 'academy_enrollments.id')
            ->whereColumn('evaluation.course_version_id', 'academy_enrollments.course_version_id')
            ->where('evaluation.kind', $kind)
            ->whereNotNull('attempt.score_basis_points')
            ->select('attempt.score_basis_points')->orderByDesc('attempt.attempt_number')->limit(1);
    }
}
