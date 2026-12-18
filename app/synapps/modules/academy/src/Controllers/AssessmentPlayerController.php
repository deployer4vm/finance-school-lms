<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\Certificate;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Services\AssessmentEngine;
use SynApps\Modules\Academy\Services\LearningAccess;
use SynApps\Modules\Academy\Services\LearningProgress;

class AssessmentPlayerController extends Controller
{
    public function __construct(private LearningAccess $access, private AssessmentEngine $engine) {}

    public function show(Request $request, string $enrollmentId): Response
    {
        $enrollment = $this->access->enrollment($this->access->actor($request), $enrollmentId);
        $assessment = $this->assessment($enrollment, $request);
        $module = $assessment->course_module_id === null ? null : $enrollment->version->modules()->findOrFail($assessment->course_module_id);
        $isPretest = $assessment->kind === Assessment::PRETEST;
        $history = AssessmentAttempt::where('enrollment_id', $enrollment->id)->where('assessment_id', $assessment->id)->orderByDesc('attempt_number')->get();
        $eligible = match ($assessment->kind) {
            Assessment::PRETEST => true,
            Assessment::MODULE => $this->moduleEligible($assessment, $enrollment),
            default => $this->engine->finalEligible($enrollment),
        };
        $active = $eligible ? $history->firstWhere('status', 'in_progress') : null;
        $attempt = $active?->only(['id', 'attempt_number', 'expires_at', 'status']);
        $questions = $active ? collect($active->snapshot['questions'])->map(fn (array $question) => ['id' => $question['id'], 'prompt' => $question['prompt'], 'choices' => $question['choices'], 'points' => $question['points'] ?? 1])->all() : [];
        $weighted = collect($questions)->contains(fn (array $question) => $question['points'] !== 1);
        $results = $history->map(fn ($item) => $item->only(['id', 'attempt_number', 'status', 'score_basis_points', 'passed', 'finished_at']))->all();
        $scored = $history->whereNotNull('score_basis_points');
        $recordedScore = $assessment->score_policy === Assessment::LATEST
            ? $scored->first()?->score_basis_points
            : $scored->max('score_basis_points');
        $certificate = $assessment->kind === Assessment::FINAL ? Certificate::where('enrollment_id', $enrollment->id)->first() : null;
        $review = $module ? $this->feedback($history->first(), $assessment) : [];
        $deadline = $active?->expires_at?->getTimestamp();
        $serverTime = now()->getTimestamp();
        $awaitsReview = ! $isPretest && app(LearningProgress::class)->awaitsReview($enrollment);

        return response()->view('academy::learning.assessment', compact('enrollment', 'assessment', 'module', 'attempt', 'questions', 'results', 'eligible', 'certificate', 'deadline', 'serverTime', 'isPretest', 'review', 'recordedScore', 'weighted', 'awaitsReview'))->header('Cache-Control', 'private, no-store');
    }

    public function start(Request $request, string $enrollmentId): RedirectResponse
    {
        $user = $this->access->actor($request);
        DB::transaction(function () use ($request, $user, $enrollmentId): void {
            $enrollment = $this->access->enrollment($user, $enrollmentId, true);
            $this->engine->start($enrollment, $this->kind($request), $this->moduleId($request));
        }, 3);

        return $this->backToAssessment($request, $enrollmentId);
    }

    public function submit(Request $request, string $enrollmentId): RedirectResponse
    {
        $user = $this->access->actor($request);
        DB::transaction(function () use ($request, $user, $enrollmentId): void {
            $enrollment = $this->access->enrollment($user, $enrollmentId, true);
            $assessment = $this->assessment($enrollment, $request);
            if ($assessment->kind === Assessment::MODULE) {
                abort_unless($this->moduleEligible($assessment, $enrollment), 409, 'Complete the required lessons before submitting this quiz.');
            }
            $attempt = AssessmentAttempt::where('enrollment_id', $enrollment->id)->where('assessment_id', $assessment->id)
                ->whereKey($request->route('attemptId'))->lockForUpdate()->firstOrFail();
            $this->engine->submit($enrollment, $attempt, $request->only('answers'));
        }, 3);

        return $this->backToAssessment($request, $enrollmentId)->with('status', 'Attempt submitted. View the result below.');
    }

    private function feedback(?AssessmentAttempt $attempt, Assessment $assessment): array
    {
        if (! $attempt || $attempt->status !== 'submitted' || (! $attempt->passed && $attempt->attempt_number < $assessment->max_attempts)) {
            return [];
        }

        return collect($attempt->snapshot['questions'])->map(fn (array $question) => [
            'prompt' => $question['prompt'],
            'selected' => $question['choices'][$attempt->answers[$question['id']] ?? -1] ?? null,
            'correct' => $question['choices'][$question['correct_index']],
            'explanation' => $question['explanation'] ?? null,
        ])->all();
    }

    private function moduleEligible(Assessment $assessment, Enrollment $enrollment): bool
    {
        return $this->access->progression($enrollment)['quizzes'][$assessment->course_module_id]['eligible'] ?? false;
    }

    private function assessment(Enrollment $enrollment, Request $request): Assessment
    {
        return $enrollment->version->assessments()->where('kind', $this->kind($request))
            ->where('course_module_id', $this->moduleId($request))->firstOrFail();
    }

    private function backToAssessment(Request $request, string $enrollmentId): RedirectResponse
    {
        return match ($this->kind($request)) {
            Assessment::MODULE => redirect()->route('academy.module-quiz.show', [$enrollmentId, $this->moduleId($request)]),
            Assessment::PRETEST => redirect()->route('academy.pretest.show', $enrollmentId),
            default => redirect()->route('academy.assessment.show', $enrollmentId),
        };
    }

    private function kind(Request $request): string
    {
        if ($this->moduleId($request) !== null) {
            return Assessment::MODULE;
        }

        return $request->routeIs('academy.pretest.*') ? Assessment::PRETEST : Assessment::FINAL;
    }

    private function moduleId(Request $request): ?int
    {
        $id = $request->route('moduleId');

        return $id === null ? null : (int) $id;
    }
}
