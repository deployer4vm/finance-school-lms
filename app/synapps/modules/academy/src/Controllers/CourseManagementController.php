<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Services\CatalogDetails;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\FormattedContent;
use VmEngine\SynAuth\Models\User;

class CourseManagementController extends Controller
{
    private function authorizeAction(Request $request, string $action): User
    {
        return app(CourseEditorialAccess::class)->actor($request, 'academy.courses.'.$action);
    }

    private function scoped(User $user): Builder
    {
        return app(CourseEditorialAccess::class)->scope($user);
    }

    public function index(Request $request): View
    {
        $user = $this->authorizeAction($request, 'read');
        synav()->setActiveMenu('academy');
        $labels = CourseVersion::WORKFLOW_LABELS + ['archived' => 'Archived'];
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(array_keys($labels))]]);
        $search = $filters['q'] ?? '';
        $status = $filters['status'] ?? '';
        $courses = app(CourseEditorialAccess::class)->scope($user, true)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $matches) => $matches
                ->where('slug', 'like', '%'.$search.'%')
                ->orWhereHas('latestVersion', fn (Builder $version) => $version->where('title', 'like', '%'.$search.'%'))))
            ->when($status === 'archived', fn (Builder $query) => $query->where('status', 'archived'))
            ->when($status !== '' && $status !== 'archived', fn (Builder $query) => $query
                ->where('status', '!=', 'archived')
                ->whereHas('latestVersion', fn (Builder $version) => $version->where('workflow_status', $status)))
            ->with('latestVersion')->latest('updated_at')->latest('id')->paginate(20)->withQueryString();

        return view('academy::backend.index', compact('courses', 'search', 'status', 'labels'));
    }

    public function reviews(Request $request): View
    {
        $access = app(CourseEditorialAccess::class);
        $user = $access->actor($request, 'academy.review.read');
        $access->actor($request, 'academy.courses.read');
        synav()->setActiveMenu('academy');
        $selection = $request->validate(['course' => ['nullable', 'uuid']])['course'] ?? null;
        $scope = $access->reviewQueue($user);
        $queue = (clone $scope)->with('latestVersion')->latest('updated_at')->latest('id')->paginate(20);
        $selected = $selection === null ? $queue->first() : (clone $scope)->with('latestVersion')->where('public_id', $selection)->firstOrFail();
        $version = $selected?->latestVersion;
        $canReview = false;
        $lessonCount = 0;
        $assetCount = 0;

        if ($version) {
            $selected->load(['reviewers', 'instructors']);
            $version->load(['modules.lessons:id,course_module_id,asset_id', 'assessment' => fn ($query) => $query->withCount('questions')]);
            $lessons = $version->modules->flatMap(fn ($module) => $module->lessons);
            $lessonCount = $lessons->count();
            $assetCount = $lessons->whereNotNull('asset_id')->count();
            $canReview = $access->canReview($user, $selected, $version);
        }

        return view('academy::backend.reviews', compact('queue', 'selected', 'version', 'canReview', 'lessonCount', 'assetCount'));
    }

    public function create(Request $request): View
    {
        $this->authorizeAction($request, 'create');

        return view('academy::backend.editor', ['course' => null, 'version' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->authorizeAction($request, 'create');
        $data = $this->validated($request);
        $course = DB::transaction(function () use ($data, $user): Course {
            $course = Course::create(['public_id' => (string) Str::uuid(), 'slug' => $data['slug'], 'created_by' => $user->id, 'status' => 'draft']);
            $course->versions()->create([
                'version' => 1, 'title' => $data['title'], 'overview' => $data['overview'] ?? null,
                'overview_html' => FormattedContent::html($data, 'overview'),
            ] + Arr::only($data, CatalogDetails::FIELDS));

            return $course;
        });

        return redirect()->route('backend.academy.courses.edit', $course->public_id)->with('status', 'Course draft created.');
    }

    public function edit(Request $request, string $publicId): View
    {
        $user = $this->authorizeAction($request, 'update');
        $course = $this->scoped($user)->where('public_id', $publicId)->firstOrFail();
        $version = $course->versions()->orderByDesc('version')->firstOrFail();

        return view('academy::backend.editor', compact('course', 'version'));
    }

    public function update(Request $request, string $publicId): RedirectResponse
    {
        $user = $this->authorizeAction($request, 'update');
        $course = $this->scoped($user)->where('public_id', $publicId)->firstOrFail();
        $data = $this->validated($request, $course);
        $requestVersion = $request->validate(['version_id' => ['nullable', 'integer', 'min:1']])['version_id'] ?? null;
        DB::transaction(function () use ($course, $data, $requestVersion): void {
            $locked = Course::query()->lockForUpdate()->findOrFail($course->id);
            $version = $locked->versions()->orderByDesc('version')->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, ['draft', 'published'], true) && $version->isEditable(), 409, 'Versi terbit tidak dapat diubah melalui editor draft.');
            if ($requestVersion !== null) {
                abort_unless((int) $requestVersion === $version->id, 409, 'Versi sudah berubah. Muat ulang halaman.');
            }
            abort_if($locked->versions()->whereNotNull('published_at')->exists() && $data['slug'] !== $locked->slug, 409, 'Alamat kelas yang pernah terbit tidak dapat diubah.');
            $locked->update(['slug' => $data['slug']]);
            $version->update([
                'title' => $data['title'], 'overview' => $data['overview'] ?? null,
                'overview_html' => FormattedContent::html($data, 'overview', $version),
            ] + Arr::only($data, CatalogDetails::FIELDS));
        });

        return redirect()->route('backend.academy.courses.edit', $course->public_id)->with('status', 'Course draft saved.');
    }

    private function validated(Request $request, ?Course $course = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('academy_courses', 'slug')->ignore($course?->id)],
            'overview' => ['nullable', 'string', 'max:10000'],
            'overview_html' => ['nullable', 'string', 'max:100000'],
            ...CatalogDetails::rules(),
        ]);
    }
}
