<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\DailyQuiz;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\LearningAccess;
use SynApps\Modules\Academy\Services\LearningAchievements;
use VmEngine\SynAuth\Models\User;

class LearningAchievementsController extends Controller
{
    public function __construct(
        private LearningAccess $learners,
        private CourseEditorialAccess $staff,
        private LearningAchievements $achievements,
    ) {}

    public function show(Request $request): Response
    {
        $learner = $this->learners->actor($request);
        $date = now(LearningAchievements::TIME_ZONE)->toDateString();
        $quiz = DailyQuiz::where('quiz_date', $date)->where('is_published', true)->first();
        $attempt = $quiz?->attempts()->where('user_id', $learner->id)->first();
        $summary = $this->achievements->summary($learner);

        return response()->view('academy::operations.achievements', compact('summary', 'quiz', 'attempt', 'date'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function answer(Request $request, int $quizId): RedirectResponse
    {
        $learner = $this->learners->actor($request);
        $answer = (int) $request->validate(['answer' => ['required', 'integer', 'between:0,3']])['answer'];

        DB::transaction(function () use ($learner, $quizId, $answer): void {
            $learner = User::whereKey($learner->id)->lockForUpdate()->firstOrFail();
            abort_unless($learner->isActive() && $learner->canAccessFrontend(), 403);
            $quiz = DailyQuiz::where('quiz_date', now(LearningAchievements::TIME_ZONE)->toDateString())
                ->where('is_published', true)->findOrFail($quizId);
            $quiz->attempts()->firstOrCreate(['user_id' => $learner->id], [
                'answer_index' => $answer, 'is_correct' => $answer === $quiz->correct_index,
            ]);
        }, 3);

        return redirect()->route('academy.achievements.show');
    }

    public function adminIndex(Request $request): View
    {
        $actor = $this->staff->actor($request, 'academy.operations.read');
        $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date']
            ?? now(LearningAchievements::TIME_ZONE)->toDateString();
        $quiz = DailyQuiz::where('quiz_date', $date)->first();
        $scheduled = DailyQuiz::query()->orderByDesc('quiz_date')->withCount('attempts')->paginate(15)->withQueryString();
        $editable = $actor->can('academy.operations.update') && ! $this->locked($quiz);

        return view('academy::backend.daily-quizzes', compact('date', 'quiz', 'scheduled', 'editable'));
    }

    public function save(Request $request): RedirectResponse
    {
        $this->staff->actor($request, 'academy.operations.update');
        $data = $request->validate([
            'quiz_date' => ['required', 'date_format:Y-m-d'],
            'question' => ['required', 'string', 'max:3000'],
            'choices' => ['required', 'array', 'list', 'size:4'],
            'choices.*' => ['required', 'string', 'max:500', 'distinct:ignore_case'],
            'correct_index' => ['required', 'integer', 'between:0,3'],
            'explanation' => ['nullable', 'string', 'max:4000'],
            'is_published' => ['required', 'boolean'],
        ]);

        if ($data['is_published'] && $data['quiz_date'] < now(LearningAchievements::TIME_ZONE)->toDateString()) {
            throw ValidationException::withMessages(['quiz_date' => 'Select today or a future date to publish a quiz.']);
        }

        DB::transaction(function () use ($data): void {
            $quiz = DailyQuiz::where('quiz_date', $data['quiz_date'])->lockForUpdate()->first();
            abort_if($this->locked($quiz), 409, 'A quiz is locked once it goes live.');
            $quiz ??= new DailyQuiz;
            $quiz->fill($data)->save();
        }, 3);

        return redirect()->route('backend.academy.quizzes.index', ['date' => $data['quiz_date']])->with('success', 'Daily quiz saved.');
    }

    private function locked(?DailyQuiz $quiz): bool
    {
        return $quiz && $quiz->is_published && $quiz->quiz_date <= now(LearningAchievements::TIME_ZONE)->toDateString();
    }
}
