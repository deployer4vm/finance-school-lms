<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\CourseReview;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\LearningAccess;
use SynApps\Modules\Academy\Services\LearningProgress;

class CourseReviewController extends Controller
{
    public function __construct(private LearningAccess $access, private LearningProgress $progress) {}

    public function show(Request $request, string $enrollmentId): Response
    {
        $enrollment = $this->reviewableEnrollment($request, $enrollmentId);
        $review = CourseReview::where('course_id', $enrollment->course_id)->where('user_id', $enrollment->user_id)->first();

        $awaitsReview = $enrollment->status !== 'completed' || $enrollment->completed_at === null;

        return response()->view('academy::learning.review', compact('enrollment', 'review', 'awaitsReview'))->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, string $enrollmentId): RedirectResponse
    {
        DB::transaction(function () use ($request, $enrollmentId): void {
            $enrollment = $this->reviewableEnrollment($request, $enrollmentId, true);
            $data = $request->validate([
                'rating' => ['required', 'integer', 'between:1,5'],
                'comment' => ['nullable', 'string', 'max:2000'],
                'share_comment' => ['sometimes', 'boolean'],
            ]);
            $comment = $data['comment'] ?? null;
            CourseReview::upsert([[
                'course_id' => $enrollment->course_id, 'user_id' => $enrollment->user_id,
                'rating' => $data['rating'], 'comment' => $comment,
                'share_comment' => filled($comment) && $request->boolean('share_comment'),
            ]], ['course_id', 'user_id'], ['rating', 'comment', 'share_comment']);
            if ($enrollment->status !== 'completed' || $enrollment->completed_at === null) {
                $this->progress->syncStatus($enrollment);
            }
        }, 3);

        return redirect()->route('academy.course-reviews.show', $enrollmentId)->with('status', 'Review saved.');
    }

    public function report(Request $request, string $publicId, CourseEditorialAccess $access): Response
    {
        $actor = $access->actor($request, 'academy.courses.update');
        abort_unless($actor->can('academy.courses.read'), 403);
        $course = $access->scope($actor)->where('public_id', $publicId)->with('latestVersion')->firstOrFail();
        $rating = $request->validate(['rating' => ['nullable', 'integer', 'between:1,5']])['rating'] ?? null;

        $query = $course->reviews();
        $counts = (clone $query)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $total = $counts->sum();
        $average = $total ? $counts->sum(fn ($count, $stars) => $count * $stars) / $total : null;
        $reviews = $query->when($rating !== null, fn ($query) => $query->where('rating', $rating))
            ->latest('updated_at')->latest('id')->paginate(20, ['rating', 'comment', 'share_comment', 'updated_at'])
            ->withQueryString();
        synav()->setActiveMenu('academy');

        return response()->view('academy::backend.course-feedback', compact('course', 'counts', 'average', 'total', 'reviews', 'rating'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function reviewableEnrollment(Request $request, string $enrollmentId, bool $lock = false): Enrollment
    {
        $actor = $this->access->actor($request);
        $enrollment = Enrollment::where('user_id', $actor->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($enrollmentId);
        if ($enrollment->status === 'completed' && $enrollment->completed_at !== null) {
            return $enrollment;
        }

        abort_unless($enrollment->version->requiresCourseReview(), 403, 'Complete the course before submitting a review.');
        $active = $this->access->enrollment($actor, $enrollmentId, $lock);
        abort_unless($this->progress->awaitsReview($active), 403, 'Complete the required learning activities before submitting a review.');

        return $active;
    }
}
