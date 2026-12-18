<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\AssessmentQuestion;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;

class AssessmentEngine
{
    public function ready(CourseVersion $version): void
    {
        $assessments = $version->assessments()->with('questions')->get();
        if (($version->completion_rules['certificate_policy'] ?? null) === 'after_assessment' && ! $assessments->contains('kind', Assessment::FINAL)) {
            throw ValidationException::withMessages(['assessment' => 'Sertifikat otomatis memerlukan evaluasi akhir.']);
        }

        foreach ($assessments as $assessment) {
            $this->validateAssessment($assessment, $this->questionPool($assessment));
        }
    }

    private function validateAssessment(Assessment $assessment, Collection $pool): void
    {
        $field = match ($assessment->kind) {
            Assessment::PRETEST => 'pretest',
            Assessment::MODULE => 'module_quiz',
            default => 'assessment',
        };
        $limit = $assessment->questions_per_attempt;
        if ($assessment->drawsSample() && ($limit === null || $limit < 1 || $limit > 100 || $limit > $pool->count())) {
            throw ValidationException::withMessages([$field => 'Choose a question count between 1 and 100 that the selected pool can supply.']);
        }

        $valid = $pool->isNotEmpty()
            && ($assessment->question_mode === Assessment::MODULE_POOL || $pool->count() <= 100)
            && array_key_exists($assessment->question_mode, Assessment::questionModes($assessment->kind))
            && $assessment->passing_percentage >= 1 && $assessment->passing_percentage <= 100
            && $assessment->max_attempts >= 1 && $assessment->max_attempts <= 20
            && $assessment->cooldown_minutes >= 0 && in_array($assessment->score_policy, [Assessment::BEST, Assessment::LATEST], true)
            && ($assessment->time_limit_minutes === null || $assessment->time_limit_minutes >= 1);
        foreach ($pool as $question) {
            $choices = $question->choices ?? [];
            $valid = $valid && trim($question->prompt) !== '' && count($choices) === 4 && array_is_list($choices)
                && count(array_unique($choices)) === 4 && in_array((int) $question->correct_index, [0, 1, 2, 3], true)
                && $question->points >= 1 && $question->points <= 1000;
            foreach ($choices as $choice) {
                $valid = $valid && is_string($choice) && trim($choice) !== '';
            }
        }
        if (! $valid) {
            throw ValidationException::withMessages([$field => 'Check the assessment settings and add questions with four distinct options, a correct answer, and valid points.']);
        }
    }

    private function questionPool(Assessment $assessment): Collection
    {
        if ($assessment->question_mode !== Assessment::MODULE_POOL) {
            return $assessment->questions;
        }

        $modules = CourseModule::where('course_version_id', $assessment->course_version_id)->select('id');
        $quizzes = Assessment::where('course_version_id', $assessment->course_version_id)->where('kind', Assessment::MODULE)
            ->whereIn('course_module_id', $modules)->select('id');

        return AssessmentQuestion::whereIn('assessment_id', $quizzes)->orderBy('id')->get()
            ->unique(fn (AssessmentQuestion $question) => $question->bank_item_id ? 'bank-'.$question->bank_item_id : 'question-'.$question->id);
    }

    public function materialsComplete(Enrollment $enrollment, ?array $summary = null): bool
    {
        $summary ??= app(LearningProgress::class)->summary($enrollment);

        return $summary['total'] > 0 && $summary['completed'] === $summary['total'];
    }

    public function passed(Enrollment $enrollment): bool
    {
        $assessment = $enrollment->version->assessment()->first();

        return ! $assessment || AssessmentAttempt::where('enrollment_id', $enrollment->id)->where('assessment_id', $assessment->id)->where('passed', true)->where('status', 'submitted')->exists();
    }

    public function requiredModuleQuizzesPassed(Enrollment $enrollment): bool
    {
        $passed = AssessmentAttempt::where('enrollment_id', $enrollment->id)->where('status', 'submitted')
            ->where('passed', true)->select('assessment_id');

        return ! $enrollment->version->assessments()->where('kind', Assessment::MODULE)
            ->where('required_for_completion', true)->whereNotIn('id', $passed)->exists();
    }

    public function finalEligible(Enrollment $enrollment, ?array $summary = null): bool
    {
        return $this->materialsComplete($enrollment, $summary) && $this->requiredModuleQuizzesPassed($enrollment);
    }

    /** Caller holds the enrollment lock and has checked participant access. */
    public function start(Enrollment $enrollment, string $kind = Assessment::FINAL, ?int $moduleId = null): AssessmentAttempt
    {
        if ($kind === Assessment::FINAL) {
            abort_unless($this->finalEligible($enrollment), 409, 'Complete all required lessons and module quizzes before starting the final assessment.');
        }
        $assessment = $enrollment->version->assessments()->where('kind', $kind)
            ->where('course_module_id', $moduleId)->firstOrFail();
        if ($kind === Assessment::MODULE) {
            abort_unless(app(LearningAccess::class)->progression($enrollment)['quizzes'][$moduleId]['eligible'] ?? false, 409, 'Complete the required lessons before starting this quiz.');
        }
        $query = AssessmentAttempt::where('enrollment_id', $enrollment->id)->where('assessment_id', $assessment->id);
        abort_if((clone $query)->where('passed', true)->exists(), 409, 'Evaluasi sudah lulus. Tidak perlu memulai percobaan baru.');
        $latest = (clone $query)->orderByDesc('attempt_number')->first();
        $justExpired = false;
        if ($latest?->status === 'in_progress') {
            if ($latest->expires_at === null || $latest->expires_at->isFuture()) {
                return $latest;
            }
            $this->expire($latest);
            $justExpired = true;
        }
        if ($justExpired && ($latest->attempt_number >= $assessment->max_attempts || $latest->finished_at->addMinutes($assessment->cooldown_minutes)->isFuture())) {
            return $latest;
        }
        abort_if($latest && $latest->attempt_number >= $assessment->max_attempts, 409, 'Batas percobaan telah tercapai.');
        abort_if($latest?->finished_at && $latest->finished_at->addMinutes($assessment->cooldown_minutes)->isFuture(), 409, 'Jeda pengulangan belum selesai.');
        $pool = $this->questionPool($assessment);
        $this->validateAssessment($assessment, $pool);
        $selected = $assessment->question_mode === Assessment::ORDERED ? $pool : $pool->shuffle();
        if ($assessment->drawsSample()) {
            $selected = $selected->take($assessment->questions_per_attempt);
        }

        $questions = $selected->values()->map(fn (AssessmentQuestion $question) => [
            'id' => $question->id,
            'prompt' => $question->prompt,
            'choices' => $question->choices,
            'correct_index' => (int) $question->correct_index,
            'explanation' => $question->explanation,
            'points' => $question->points,
        ])->all();

        return AssessmentAttempt::create([
            'assessment_id' => $assessment->id, 'enrollment_id' => $enrollment->id, 'attempt_number' => ($latest?->attempt_number ?? 0) + 1,
            'status' => 'in_progress', 'snapshot' => ['questions' => $questions, 'passing_percentage' => $assessment->passing_percentage],
            'started_at' => now(), 'expires_at' => $assessment->time_limit_minutes ? now()->addMinutes($assessment->time_limit_minutes) : null,
        ]);
    }

    public function expire(AssessmentAttempt $attempt): void
    {
        $attempt->update(['status' => 'expired', 'finished_at' => $attempt->expires_at ?? now(), 'correct_count' => 0, 'score_basis_points' => 0, 'passed' => false]);
    }

    /** Answers and grade are derived from the private attempt snapshot. */
    public function submit(Enrollment $enrollment, AssessmentAttempt $attempt, array $payload): void
    {
        if ($attempt->status !== 'in_progress') {
            return;
        }
        if ($attempt->expires_at !== null && $attempt->expires_at->lte(now())) {
            $this->expire($attempt);

            return;
        }
        $assessment = Assessment::whereKey($attempt->assessment_id)->firstOrFail(['kind', 'required_for_completion']);
        $kind = $assessment->kind;
        $questions = $attempt->snapshot['questions'];
        $rules = ['answers' => ['required', 'array', 'size:'.count($questions)]];
        foreach ($questions as $question) {
            $rules['answers.'.$question['id']] = ['required', 'integer', Rule::in([0, 1, 2, 3])];
        }
        $answers = Validator::make($payload, $rules)->validate()['answers'];
        $correct = 0;
        $earnedPoints = 0;
        $availablePoints = 0;
        $stored = [];
        foreach ($questions as $question) {
            $answer = (int) $answers[$question['id']];
            $stored[(string) $question['id']] = $answer;
            $points = $question['points'] ?? 1;
            $availablePoints += $points;
            if ($answer === $question['correct_index']) {
                $correct++;
                $earnedPoints += $points;
            }
        }
        $attempt->update([
            'status' => 'submitted', 'answers' => $stored, 'finished_at' => now(), 'correct_count' => $correct,
            'score_basis_points' => intdiv($earnedPoints * 10000, $availablePoints),
            'passed' => $kind !== Assessment::PRETEST && $earnedPoints * 100 >= (int) $attempt->snapshot['passing_percentage'] * $availablePoints,
        ]);
        if ($kind === Assessment::PRETEST || ($kind === Assessment::MODULE && ! $assessment->required_for_completion)) {
            return;
        }

        app(LearningProgress::class)->syncStatus($enrollment);
    }
}
