<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use VmEngine\SynAuth\Models\User;

class LearningAccess
{
    public function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isActive() && $user->canAccessFrontend(), 403);

        return $user;
    }

    public function start(User $user, Course $course, ?CourseVersion $preferredVersion = null): Enrollment
    {
        return DB::transaction(function () use ($user, $course, $preferredVersion): Enrollment {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->canAccessFrontend(), 403);
            $course = Course::where('status', 'published')->findOrFail($course->id);
            abort_unless(app(CourseAccess::class)->allows($user, $course), 403, 'Anda belum memiliki akses aktif untuk kelas ini.');

            $current = Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->where('active_slot', 1)->first();
            if ($current) {
                abort_unless(in_array($current->status, ['active', 'in_progress', 'completed'], true), 403, 'Enrollment tidak aktif.');

                return $current;
            }

            $version = $preferredVersion === null
                ? $course->publishedVersion()->firstOrFail()
                : $course->versions()->whereNotNull('published_at')->where('published_at', '<=', now())->findOrFail($preferredVersion->id);

            return Enrollment::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'course_version_id' => $version->id,
                'status' => 'active',
                'started_at' => now(),
            ]);
        }, 3);
    }

    public function enrollment(User $user, string $enrollmentId, bool $lock = false): Enrollment
    {
        $query = Enrollment::where('user_id', $user->id)->whereKey($enrollmentId);
        if ($lock) {
            $query->lockForUpdate();
        }
        $enrollment = $query->with(['course', 'version'])->firstOrFail();
        abort_unless(in_array($enrollment->status, ['active', 'in_progress', 'completed'], true), 403, 'Enrollment tidak aktif.');
        abort_unless($enrollment->course->status === 'published' && $enrollment->version->published_at !== null && $enrollment->version->published_at->lte(now()), 404);
        abort_unless(app(CourseAccess::class)->allows($user, $enrollment->course), 403, 'Akses kelas tidak aktif atau sudah berakhir.');

        return $enrollment;
    }

    public function lesson(Enrollment $enrollment, string $lessonId, ?array $lockedLessonIds = null): Lesson
    {
        $lesson = Lesson::whereHas('module', fn ($query) => $query->where('course_version_id', $enrollment->course_version_id))
            ->whereKey($lessonId)->with('asset')->firstOrFail();
        if ($enrollment->version->completion_rules['ordered_lessons'] ?? false) {
            $lockedLessonIds ??= $this->progression($enrollment)['lockedLessons'];
            abort_if(isset($lockedLessonIds[$lesson->id]), 403, 'Complete the earlier required lessons and module quizzes first.');
        }

        return $lesson;
    }

    /** @return array{lockedLessons: array<int, true>, quizzes: array<int, array{eligible: bool, passed: bool, required: bool}>} */
    public function progression(Enrollment $enrollment, ?Collection $outline = null, ?Collection $progressRows = null): array
    {
        $version = $enrollment->version;
        $ordered = (bool) ($version->completion_rules['ordered_lessons'] ?? false);
        $moduleQuizzes = $version->assessments()->where('kind', Assessment::MODULE)
            ->get(['id', 'course_module_id', 'required_for_completion'])->keyBy('course_module_id');
        if (! $ordered && $moduleQuizzes->isEmpty()) {
            return ['lockedLessons' => [], 'quizzes' => []];
        }

        $outline ??= $version->modules()->with('lessons:id,course_module_id,mandatory,position')->get()
            ->flatMap(fn ($module) => $module->lessons);
        $progressRows ??= DB::table('academy_lesson_progress')->where('enrollment_id', $enrollment->id)
            ->whereNotNull('completed_at')->get(['lesson_id', 'completed_at'])->keyBy('lesson_id');
        $passed = $moduleQuizzes->isEmpty() ? [] : AssessmentAttempt::where('enrollment_id', $enrollment->id)
            ->whereIn('assessment_id', $moduleQuizzes->modelKeys())->where('status', 'submitted')->where('passed', true)
            ->pluck('assessment_id')->flip()->all();

        $lockedLessons = [];
        $quizzes = [];
        $earlierRequiredComplete = true;

        foreach ($outline->groupBy('course_module_id') as $moduleId => $lessons) {
            $moduleOpen = ! $ordered || $earlierRequiredComplete;
            $requiredLessonsComplete = true;
            foreach ($lessons as $lesson) {
                if ($ordered && ! $earlierRequiredComplete) {
                    $lockedLessons[$lesson->id] = true;
                }
                if ($lesson->mandatory && ! $progressRows->get($lesson->id)?->completed_at) {
                    $requiredLessonsComplete = false;
                    $earlierRequiredComplete = false;
                }
            }

            $quiz = $moduleQuizzes->get($moduleId);
            if ($quiz) {
                $quizPassed = isset($passed[$quiz->id]);
                $quizzes[$moduleId] = [
                    'eligible' => $moduleOpen && $requiredLessonsComplete,
                    'passed' => $quizPassed,
                    'required' => $quiz->required_for_completion,
                ];
                if ($quiz->required_for_completion && ! $quizPassed) {
                    $earlierRequiredComplete = false;
                }
            }
        }

        return compact('lockedLessons', 'quizzes');
    }
}
