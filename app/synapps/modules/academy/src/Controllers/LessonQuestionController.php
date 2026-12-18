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
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Models\LessonQuestion;
use SynApps\Modules\Academy\Notifications\AcademyLearningNotification;
use SynApps\Modules\Academy\Services\LearningAccess;
use VmEngine\Synapse\Notifications\NotificationGate;
use VmEngine\Synapse\Notifications\Notify;
use VmEngine\SynAuth\Models\User;

class LessonQuestionController extends Controller
{
    public function __construct(private LearningAccess $access) {}

    public function index(Request $request, string $enrollmentId, string $lessonId): Response
    {
        $enrollment = $this->access->enrollment($this->access->actor($request), $enrollmentId);
        $lesson = $this->access->lesson($enrollment, $lessonId);
        $questions = $this->visibleQuestions($enrollment, $lesson)->latest('updated_at')->orderByDesc('id')->paginate(12);
        $submissionToken = Str::uuid()->toString();
        $pathParams = $this->pathParams($request);

        return response()->view('academy::learning.lesson-questions', compact('enrollment', 'lesson', 'questions', 'submissionToken', 'pathParams'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $enrollmentId, string $lessonId, string $questionId): Response
    {
        $enrollment = $this->access->enrollment($this->access->actor($request), $enrollmentId);
        $lesson = $this->access->lesson($enrollment, $lessonId);
        $question = $this->visibleQuestions($enrollment, $lesson)->where('public_id', $questionId)->firstOrFail();
        $answers = $question->answers()->orderBy('id')->paginate(15)->withQueryString();
        $pathParams = $this->pathParams($request);

        return response()->view('academy::learning.lesson-question', compact('enrollment', 'lesson', 'question', 'answers', 'pathParams'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, string $enrollmentId, string $lessonId): RedirectResponse
    {
        $learner = $this->access->actor($request);
        $question = DB::transaction(function () use ($request, $learner, $enrollmentId, $lessonId): LessonQuestion {
            $enrollment = $this->access->enrollment($learner, $enrollmentId, true);
            $lesson = $this->access->lesson($enrollment, $lessonId);
            $data = $request->validate(['body' => ['required', 'string', 'min:5', 'max:2000'], 'submission_token' => ['required', 'uuid']]);
            $previous = LessonQuestion::where('enrollment_id', $enrollment->id)->where('submission_token', $data['submission_token'])->first();
            if ($previous !== null) {
                abort_unless($previous->lesson_id === $lesson->id && $previous->body === $data['body'], 409, 'This form was already submitted.');

                return $previous;
            }

            $question = LessonQuestion::create($data + [
                'public_id' => Str::uuid()->toString(), 'enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id,
            ]);
            $this->notifyTeachingTeam($learner, $enrollment, $lesson, $question);

            return $question;
        }, 3);

        return redirect()->route('academy.lesson-questions.show', [$enrollmentId, $lessonId, $question->public_id, ...$this->pathParams($request)])
            ->with('success', 'Question sent.');
    }

    /** @return array{path?: string} */
    private function pathParams(Request $request): array
    {
        $path = $request->query('path');

        return Str::isUuid($path) ? ['path' => $path] : [];
    }

    private function visibleQuestions(Enrollment $enrollment, Lesson $lesson): Builder
    {
        return LessonQuestion::where('lesson_id', $lesson->id)->where(function (Builder $questions) use ($enrollment): void {
            $questions->where('enrollment_id', $enrollment->id)->orWhere(function (Builder $shared): void {
                $shared->whereNotNull('shared_at')->whereNotNull('answered_at');
            });
        });
    }

    private function notifyTeachingTeam(User $learner, Enrollment $enrollment, Lesson $lesson, LessonQuestion $question): void
    {
        if (! NotificationGate::enabled()) {
            return;
        }

        $course = $enrollment->course;
        $teachers = $course->instructors()->get()->toBase();
        if ($course->created_by !== null) {
            $teachers->push(User::find($course->created_by));
        }
        $teachers = $teachers->filter(fn (?User $teacher) => $teacher && $teacher->id !== $learner->id
            && $teacher->isActive() && $teacher->canAccessBackend()
            && $teacher->can('academy.courses.read') && $teacher->can('academy.courses.update'));

        Notify::make(new AcademyLearningNotification(
            'New course question', $enrollment->version->title.' · '.$lesson->title,
            route('backend.academy.course-qa.show', $question->public_id, absolute: false), 'ph ph-chats',
        ))->toUsers($teachers)->send();
    }
}
