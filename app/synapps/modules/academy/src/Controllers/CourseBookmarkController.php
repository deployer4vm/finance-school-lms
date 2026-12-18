<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Services\LearningAccess;

class CourseBookmarkController extends Controller
{
    public function __construct(private LearningAccess $learners) {}

    public function index(Request $request): Response
    {
        $actor = $this->learners->actor($request);
        $courses = Course::query()->inCatalog()->join('academy_course_bookmarks', 'academy_courses.id', '=', 'academy_course_bookmarks.course_id')
            ->where('academy_course_bookmarks.user_id', $actor->id)->select('academy_courses.*')
            ->with('publishedVersion')->latest('academy_course_bookmarks.id')->paginate(12);

        return response()->view('academy::catalog.bookmarks', compact('courses'))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $actor = $this->learners->actor($request);
        $course = Course::query()->inCatalog()->where('slug', $slug)->firstOrFail();
        DB::table('academy_course_bookmarks')->insertOrIgnore([
            'user_id' => $actor->id, 'course_id' => $course->id, 'created_at' => now(),
        ]);

        return redirect()->route('academy.courses.show', $slug)->with('success', 'Course saved.');
    }

    public function destroy(Request $request, string $slug): RedirectResponse
    {
        $actor = $this->learners->actor($request);
        $course = Course::query()->inCatalog()->where('slug', $slug)->firstOrFail();
        DB::table('academy_course_bookmarks')->where('user_id', $actor->id)->where('course_id', $course->id)->delete();

        return redirect()->route('academy.courses.show', $slug)->with('success', 'Saved course removed.');
    }
}
