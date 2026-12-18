<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\DailyQuizAttempt;
use SynApps\Modules\Academy\Models\Enrollment;
use VmEngine\SynAuth\Models\User;

class LearningAchievements
{
    public const TIME_ZONE = 'Asia/Jakarta';

    public const LESSON_XP = 10;

    public const COURSE_XP = 50;

    public const QUIZ_XP = 15;

    public const MODULE_QUIZ_XP = 15;

    public function summary(User $learner): array
    {
        $lessons = $this->completedLessons($learner)->distinct()->count('progress.lesson_id');
        $courses = Enrollment::where('user_id', $learner->id)->where('status', 'completed')->distinct()->count('course_id');
        $quizzes = DailyQuizAttempt::where('user_id', $learner->id)->where('is_correct', true)->count();
        $moduleQuizzes = DB::table('academy_assessment_attempts as attempt')
            ->join('academy_enrollments as enrollment', 'enrollment.id', '=', 'attempt.enrollment_id')
            ->join('academy_assessments as assessment', 'assessment.id', '=', 'attempt.assessment_id')
            ->where('enrollment.user_id', $learner->id)->where('enrollment.active_slot', 1)
            ->where('assessment.kind', Assessment::MODULE)->where('attempt.status', 'submitted')->where('attempt.passed', true)
            ->distinct()->count('assessment.id');
        $streak = $this->streak($learner);

        return [
            'lessons' => $lessons, 'courses' => $courses, 'quizzes' => $quizzes, 'module_quizzes' => $moduleQuizzes, 'streak' => $streak,
            'xp' => $lessons * self::LESSON_XP + $courses * self::COURSE_XP + $quizzes * self::QUIZ_XP + $moduleQuizzes * self::MODULE_QUIZ_XP,
            'badges' => array_keys(array_filter([
                'First Lesson' => $lessons >= 1,
                'Course Graduate' => $courses >= 1,
                'Quiz Challenger' => $quizzes >= 3,
                'Three-Day Streak' => $streak >= 3,
            ])),
        ];
    }

    private function completedLessons(User $learner): Builder
    {
        return DB::table('academy_lesson_progress as progress')
            ->join('academy_enrollments as enrollment', 'progress.enrollment_id', '=', 'enrollment.id')
            ->where('enrollment.user_id', $learner->id)->where('enrollment.active_slot', 1)
            ->whereNotNull('progress.completed_at');
    }

    private function streak(User $learner): int
    {
        $quizEvents = DB::table('academy_daily_quiz_attempts')->select('created_at as activity_at')->where('user_id', $learner->id);
        $activity = $this->completedLessons($learner)->select('progress.completed_at as activity_at')
            ->unionAll($quizEvents)->orderByDesc('activity_at');
        $target = now(self::TIME_ZONE)->startOfDay();
        $streak = 0;
        foreach ($activity->cursor() as $event) {
            $day = Carbon::parse($event->activity_at, config('app.timezone'))->setTimezone(self::TIME_ZONE)->startOfDay();
            if ($day->gt($target)) {
                continue;
            }
            if ($streak === 0 && $day->isSameDay($target->copy()->subDay())) {
                $target = $target->subDay();
            }
            if (! $day->isSameDay($target)) {
                break;
            }

            $streak++;
            $target = $target->subDay();
        }

        return $streak;
    }
}
