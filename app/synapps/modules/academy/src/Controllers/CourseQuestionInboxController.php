<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use SynApps\Modules\Academy\Models\LessonQuestion;
use SynApps\Modules\Academy\Notifications\AcademyLearningNotification;
use SynApps\Modules\Academy\Services\CourseAccess;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use VmEngine\Synapse\Notifications\NotificationGate;
use VmEngine\Synapse\Notifications\Notify;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

class CourseQuestionInboxController extends Controller
{
    public function __construct(private CourseEditorialAccess $staff, private CourseAccess $access) {}

    public function index(Request $request): Response
    {
        $actor = $this->actor($request);
        $filters = $request->validate([
            'course' => ['nullable', 'uuid'],
            'status' => ['nullable', Rule::in(array_keys(LessonQuestion::STATUS_LABELS))],
        ]);
        $course = isset($filters['course'])
            ? $this->staff->scope($actor)->with('latestVersion')->where('public_id', $filters['course'])->firstOrFail()
            : null;
        $status = $filters['status'] ?? null;
        $query = $this->managedQuestions($actor, $course?->id)
            ->with(['lesson:id,title', 'enrollment.user:id,name', 'enrollment.course:id,public_id', 'enrollment.version:id,title,version']);
        match ($status) {
            'open' => $query->whereNull('closed_at')->whereNull('answered_at'),
            'answered' => $query->whereNull('closed_at')->whereNotNull('answered_at'),
            'closed' => $query->whereNotNull('closed_at'),
            default => $query,
        };
        $questions = $query->latest('updated_at')->orderByDesc('id')->paginate(20)->withQueryString();
        synav()->setActiveMenu('academy');

        return response()->view('academy::backend.course-qa', compact('questions', 'course', 'status'))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $questionId): Response
    {
        $question = $this->managedQuestions($this->actor($request))->where('public_id', $questionId)
            ->with(['lesson', 'enrollment.course', 'enrollment.user:id,name', 'enrollment.version:id,title,version'])->firstOrFail();
        $answers = $question->answers()->with('author:id,name')->orderBy('id')->paginate(15);
        $submissionToken = Str::uuid()->toString();
        synav()->setActiveMenu('academy');

        return response()->view('academy::backend.course-qa-thread', compact('question', 'answers', 'submissionToken'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function answer(Request $request, string $questionId): RedirectResponse
    {
        $actor = $this->actor($request);
        DB::transaction(function () use ($actor, $questionId, $request): void {
            $question = $this->lockQuestion($actor, $questionId);
            $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000'], 'submission_token' => ['required', 'uuid']]);
            $previous = $question->answers()->where('author_id', $actor->id)->where('submission_token', $data['submission_token'])->first();
            if ($previous !== null) {
                abort_unless($previous->body === $data['body'], 409, 'This reply was already submitted.');

                return;
            }

            abort_if($question->closed_at !== null, 409, 'Reopen this question before replying.');
            abort_if($question->enrollment->user_id === $actor->id, 403, 'An instructor cannot answer their own question.');
            $question->answers()->create($data + ['author_id' => $actor->id]);
            $question->update(['answered_at' => now()]);
            $this->notifyLearner($question);
        }, 3);

        return redirect()->route('backend.academy.course-qa.show', $questionId)->with('success', 'Reply sent.');
    }

    public function moderate(Request $request, string $questionId, string $action): RedirectResponse
    {
        $actor = $this->actor($request);
        DB::transaction(function () use ($actor, $questionId, $action): void {
            $question = $this->lockQuestion($actor, $questionId);
            abort_if($action === 'share' && $question->answered_at === null, 409, 'Reply before sharing a question with the class.');
            $attributes = match ($action) {
                'share' => ['shared_at' => $question->shared_at ?? now()],
                'unshare' => ['shared_at' => null],
                'close' => ['closed_at' => $question->closed_at ?? now()],
                'reopen' => ['closed_at' => null],
            };
            $question->fill($attributes);
            if (! $question->isDirty()) {
                return;
            }
            $question->save();
            UserActivity::create([
                'user_id' => $actor->id, 'action' => 'academy.question.'.$action,
                'module' => 'academy', 'feature' => 'courses', 'description' => 'Course question moderated.',
                'metadata' => ['question_id' => $question->public_id, 'course_id' => $question->enrollment->course_id],
            ]);
        }, 3);

        return redirect()->route('backend.academy.course-qa.show', $questionId)->with('success', 'Question updated.');
    }

    private function actor(Request $request): User
    {
        $actor = $this->staff->actor($request, 'academy.courses.update');
        abort_unless($actor->can('academy.courses.read'), 403);

        return $actor;
    }

    private function managedQuestions(User $actor, ?int $courseId = null): Builder
    {
        $courses = $this->staff->scope($actor)->select('id')->when($courseId !== null, fn (Builder $query) => $query->whereKey($courseId));

        return LessonQuestion::whereHas('enrollment', fn (Builder $query) => $query->whereIn('course_id', $courses));
    }

    private function lockQuestion(User $actor, string $publicId): LessonQuestion
    {
        $question = $this->managedQuestions($actor)->where('public_id', $publicId)->with('enrollment:id,course_id')->firstOrFail();
        $course = $this->staff->scope($actor)->lockForUpdate()->findOrFail($question->enrollment->course_id);
        abort_if($course->status === 'archived', 409, 'This course is archived.');

        return LessonQuestion::with(['enrollment.course', 'enrollment.user', 'lesson'])->lockForUpdate()->findOrFail($question->id);
    }

    private function notifyLearner(LessonQuestion $question): void
    {
        $enrollment = $question->enrollment;
        $learner = $enrollment->user;
        if (! NotificationGate::enabled() || $learner === null || ! $learner->canAccessFrontend()
            || $enrollment->status === 'cancelled' || ! $this->access->allows($learner, $enrollment->course)) {
            return;
        }

        Notify::make(new AcademyLearningNotification(
            'Question answered', $question->lesson->title,
            route('academy.lesson-questions.show', [$enrollment->id, $question->lesson_id, $question->public_id], absolute: false),
            'ph ph-chats',
        ))->toUsers($learner)->send();
    }
}
