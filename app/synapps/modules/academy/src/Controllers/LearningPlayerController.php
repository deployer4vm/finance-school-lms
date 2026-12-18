<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\Certificate;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\LearningPathEnrollment;
use SynApps\Modules\Academy\Services\CourseAccess;
use SynApps\Modules\Academy\Services\LearningAccess;
use SynApps\Modules\Academy\Services\LearningProgress;
use SynApps\Modules\Academy\Services\LessonMedia;

class LearningPlayerController extends Controller
{
    public function __construct(private LearningAccess $access, private LearningProgress $progress) {}

    public function library(Request $request): View
    {
        $user = $this->access->actor($request);
        $enrollments = Enrollment::where('user_id', $user->id)->where('active_slot', 1)->with(['course', 'version'])->orderByDesc('id')->paginate(12);
        $summaries = [];
        $available = [];
        $awaitingReview = [];
        foreach ($enrollments as $enrollment) {
            $summaries[$enrollment->id] = $this->progress->summary($enrollment);
            $available[$enrollment->id] = in_array($enrollment->status, ['active', 'in_progress', 'completed'], true) && $enrollment->course->status === 'published' && $enrollment->version->published_at !== null && $enrollment->version->published_at->lte(now()) && app(CourseAccess::class)->allows($user, $enrollment->course);
            $awaitingReview[$enrollment->id] = $available[$enrollment->id] && $this->progress->awaitsReview($enrollment, $summaries[$enrollment->id]);
        }

        return view('academy::learning.library', compact('enrollments', 'summaries', 'available', 'awaitingReview'));
    }

    public function start(Request $request, string $slug): RedirectResponse
    {
        $actor = $this->access->actor($request);
        $course = Course::where('slug', $slug)->where('status', 'published')->firstOrFail();
        $enrollment = $this->access->start($actor, $course);

        return redirect()->route('academy.learning.player', $enrollment->id);
    }

    public function show(Request $request, string $enrollmentId, ?string $lessonId = null): Response
    {
        $enrollment = $this->access->enrollment($this->access->actor($request), $enrollmentId);
        $version = $enrollment->version;
        $version->load(['modules.lessons' => fn (HasMany $query) => $query->select('id', 'course_module_id', 'title', 'type', 'position', 'mandatory')]);
        $outline = $version->modules->flatMap(fn ($module) => $module->lessons)->values();
        $progressRows = DB::table('academy_lesson_progress')->where('enrollment_id', $enrollment->id)->get()->keyBy('lesson_id');
        if ($lessonId === null) {
            $lessonId = (string) ($enrollment->last_lesson_id ?? $outline->first()?->id ?? '');
        }
        ['lockedLessons' => $lockedLessonIds, 'quizzes' => $moduleQuizzes] = $this->access->progression($enrollment, $outline, $progressRows);
        $lesson = $this->access->lesson($enrollment, $lessonId, $lockedLessonIds);
        $summary = $this->progress->summary($enrollment);
        $saved = $progressRows->get($lesson->id);
        $mediaAvailable = app(LessonMedia::class)->available($lesson);
        $index = $outline->search(fn ($item) => $item->id === $lesson->id);
        $previous = $index > 0 ? $outline->get($index - 1) : null;
        $next = $outline->get($index + 1);

        $certificate = Certificate::where('enrollment_id', $enrollment->id)->first();
        $assessments = $version->assessments()->pluck('kind');
        $hasPretest = $assessments->containsStrict(Assessment::PRETEST);
        $hasAssessment = $assessments->containsStrict(Assessment::FINAL);
        $pathContext = $this->pathContext($request, $enrollment);
        $awaitsReview = $this->progress->awaitsReview($enrollment, $summary);

        return response()->view('academy::learning.player', compact('enrollment', 'version', 'lesson', 'progressRows', 'summary', 'saved', 'mediaAvailable', 'previous', 'next', 'lockedLessonIds', 'moduleQuizzes', 'certificate', 'hasPretest', 'hasAssessment', 'pathContext', 'awaitsReview'))->header('Cache-Control', 'private, no-store');
    }

    public function media(Request $request, string $enrollmentId, string $lessonId): BinaryFileResponse
    {
        $enrollment = $this->access->enrollment($this->access->actor($request), $enrollmentId);

        return app(LessonMedia::class)->response($this->access->lesson($enrollment, $lessonId));
    }

    public function save(Request $request, string $enrollmentId, string $lessonId): JsonResponse|RedirectResponse
    {
        $actor = $this->access->actor($request);
        $data = $request->validate(['position_seconds' => ['nullable', 'integer', 'min:0', 'max:604800'], 'completed' => ['sometimes', 'boolean']]);
        $summary = DB::transaction(function () use ($actor, $enrollmentId, $lessonId, $data): array {
            $enrollment = $this->access->enrollment($actor, $enrollmentId, true);
            $lesson = $this->access->lesson($enrollment, $lessonId);
            abort_unless(($lesson->type === 'reading' && trim($lesson->body ?? '') !== '') || app(LessonMedia::class)->available($lesson), 409, 'Materi belum tersedia untuk dipelajari.');
            $position = in_array($lesson->type, ['video', 'audio'], true) && isset($data['position_seconds']) ? (int) $data['position_seconds'] : null;

            return $this->progress->save($enrollment, $lesson, $position, (bool) ($data['completed'] ?? false));
        });
        if ($request->expectsJson()) {
            return response()->json(['saved' => true, 'progress' => $summary]);
        }

        $path = $request->query('path');

        return redirect()->route('academy.learning.player', [
            'enrollmentId' => $enrollmentId, 'lessonId' => $lessonId,
            'path' => Str::isUuid($path) ? $path : null,
        ])->with('status', 'Learning progress saved.');
    }

    private function pathContext(Request $request, Enrollment $enrollment): ?string
    {
        $path = $request->query('path');
        if (! Str::isUuid($path)) {
            return null;
        }

        $matches = LearningPathEnrollment::query()->where('user_id', $enrollment->user_id)
            ->whereHas('path', fn ($query) => $query->where('public_id', $path))
            ->whereHas('version.courses', fn ($query) => $query->where('course_id', $enrollment->course_id))
            ->exists();

        return $matches ? $path : null;
    }
}
