<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Services\CatalogDetails;
use SynApps\Modules\Academy\Services\CourseAccess;
use SynApps\Modules\Commerce\Models\Offer;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;
use SynApps\Modules\Commerce\Services\CheckoutCatalog;
use SynApps\Modules\Commerce\Services\OrderCheckout;
use VmEngine\SynAuth\Models\User;

class CourseCatalogController extends Controller
{
    private function publishedCourse(string $slug): Course
    {
        return Course::query()->inCatalog()->with('publishedVersion')->where('slug', $slug)->firstOrFail();
    }

    public function index(Request $request): View
    {
        $filters = array_filter($request->validate(CatalogDetails::filterRules()), filled(...));
        $search = $filters['q'] ?? '';
        $courses = CatalogDetails::filter(Course::query()->where('status', 'published'), $filters)
            ->with('publishedVersion')->withCount('reviews')->withAvg('reviews', 'rating')->orderBy('slug')->paginate(12)->withQueryString();

        return view('academy::catalog.index', compact('courses', 'search', 'filters'));
    }

    public function show(Request $request, string $slug, CheckoutCatalog $checkoutCatalog): View
    {
        $course = $this->publishedCourse($slug);
        $version = $course->publishedVersion;
        $version->load(['modules.lessons' => fn (HasMany $query) => $query->select('id', 'course_module_id', 'title', 'type', 'position', 'is_preview')]);
        $previews = $version->modules->flatMap(fn ($module) => $module->lessons)->where('is_preview', true)->where('type', 'reading');
        $previewBodies = Lesson::query()->whereIn('id', $previews->pluck('id')->all())->pluck('body', 'id');

        $user = $request->user();
        $canLearn = $user instanceof User && app(CourseAccess::class)->allows($user, $course);

        $offer = Offer::where('course_id', $course->id)->where('is_published', true)
            ->when(! app(OrderCheckout::class)->paidCheckoutEnabled(), fn (Builder $query) => $query->where('amount_minor', 0))
            ->first();
        $priceMinor = $offer?->amount_minor;
        $enrollmentIssue = ! $canLearn && $priceMinor === 0
            ? $checkoutCatalog->freeCourseEnrollmentIssue($offer, $course->slug, $user instanceof User ? $user : null)
            : null;

        $bookmarked = $user instanceof User && DB::table('academy_course_bookmarks')
            ->where('user_id', $user->id)->where('course_id', $course->id)->exists();

        $reviews = $course->reviews();
        $ratings = (clone $reviews)->selectRaw('COUNT(*) as total, AVG(rating) as average')->firstOrFail();
        $publicReviews = $reviews->where('share_comment', true)->whereNotNull('comment')
            ->latest('updated_at')->orderByDesc('id')->limit(6)->get(['rating', 'comment']);

        return view('academy::catalog.show', compact('course', 'version', 'previewBodies', 'canLearn', 'priceMinor', 'enrollmentIssue', 'bookmarked', 'ratings', 'publicReviews'));
    }

    public function preview(string $slug, int $lessonId): View
    {
        $course = $this->publishedCourse($slug);
        $version = $course->publishedVersion;
        $lesson = Lesson::query()->with('module')
            ->whereIn('course_module_id', $version->modules()->reorder()->select('id'))
            ->where('is_preview', true)->where('type', 'reading')->findOrFail($lessonId);

        return view('academy::catalog.preview', compact('course', 'version', 'lesson'));
    }

    public function plans(): View
    {
        $plans = SubscriptionPlan::query()->where('status', 'published')
            ->with(['courses' => fn ($query) => $query->inCatalog()->with('publishedVersion')])->withCount('courses')
            ->orderBy('amount_minor')->orderBy('id')->paginate(12);
        $paidCheckout = app(OrderCheckout::class)->paidCheckoutEnabled();

        return view('academy::catalog.plans', compact('plans', 'paidCheckout'));
    }
}
