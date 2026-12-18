<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Models\LearningPathVersion;
use SynApps\Modules\Academy\Notifications\LearningPathReviewNotification;
use SynApps\Modules\Academy\Services\CatalogDetails;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\FormattedContent;
use SynApps\Modules\Academy\Services\LearningPathAccess;
use VmEngine\Synapse\Notifications\Notify;
use VmEngine\SynAuth\Models\User;

class LearningPathAdminController extends Controller
{
    public function __construct(private CourseEditorialAccess $permissions, private LearningPathAccess $access) {}

    public function index(Request $request): View
    {
        $actor = $this->actor($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([LearningPathVersion::IN_REVIEW])],
        ]);
        $search = $filters['q'] ?? '';
        $inReview = isset($filters['status']);
        $paths = $this->paths($actor)
            ->when($inReview, fn (Builder $paths) => $paths->where('status', '!=', 'archived')
                ->whereHas('latestVersion', fn (Builder $version) => $version->where('review_status', LearningPathVersion::IN_REVIEW)))
            ->when($search !== '', fn (Builder $paths) => $paths->whereHas('latestVersion', fn (Builder $versions) => $versions->where('title', 'like', '%'.$search.'%')))
            ->with(['latestVersion', 'publishedVersion'])
            ->withCount('enrollments')->latest('updated_at')->latest('id')->paginate(20)->withQueryString();

        return view('academy::backend.paths', compact('paths', 'search', 'inReview'));
    }

    public function create(Request $request): View
    {
        $this->actor($request, 'academy.courses.create');

        return view('academy::backend.path-editor', ['path' => null, 'version' => null, 'options' => collect(), 'editable' => true, 'canPublish' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->actor($request, 'academy.courses.create');
        $data = $this->identity($request);
        $path = DB::transaction(function () use ($user, $data): LearningPath {
            $path = LearningPath::create(['public_id' => (string) Str::uuid(), 'slug' => $data['slug'], 'status' => 'draft', 'created_by' => $user->id]);
            $path->versions()->create([
                'version' => 1, 'title' => $data['title'], 'overview' => $data['overview'] ?? null,
                'overview_html' => FormattedContent::html($data, 'overview'),
                'ordered_progress' => $data['ordered_progress'] ?? false,
                'requires_review' => ! CourseEditorialAccess::isAdministrator($user),
            ] + Arr::only($data, CatalogDetails::FIELDS));

            return $path;
        });

        return $this->editor($path, 'Learning path draft created.');
    }

    public function edit(Request $request, string $publicId): View
    {
        $actor = $this->actor($request);
        $path = $this->paths($actor)->where('public_id', $publicId)->with('publishedVersion')->firstOrFail();
        $version = $path->versions()->latest('version')->with('courses.course')->firstOrFail();
        $canEdit = $actor->can('academy.courses.update');
        $isAdministrator = CourseEditorialAccess::isAdministrator($actor);
        $editable = $canEdit && $path->status !== 'archived' && $version->isEditable();
        $canPublish = $isAdministrator && $actor->can('academy.publish.update');
        $canReview = $isAdministrator && $actor->can('academy.review.update');
        $canManageAccess = $isAdministrator && $canEdit;
        $options = $editable
            ? $this->permissions->scope($actor)->inCatalog()->with('publishedVersion')->orderBy('slug')->get()
                ->reject(fn (Course $course) => $version->courses->contains('course_id', $course->id))
            : collect();

        return view('academy::backend.path-editor', compact(
            'path', 'version', 'editable', 'canEdit', 'canPublish', 'canReview', 'canManageAccess', 'options',
        ));
    }

    public function update(Request $request, string $publicId): RedirectResponse
    {
        $actor = $this->actor($request, 'academy.courses.update');
        $data = $request->validate([
            'version_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'overview' => ['nullable', 'string', 'max:10000'],
            'overview_html' => ['nullable', 'string', 'max:100000'],
            'ordered_progress' => ['sometimes', 'boolean'],
            ...CatalogDetails::rules(),
            'courses' => ['sometimes', 'array', 'max:50'],
            'courses.*' => ['required', 'array:version_id,position,mandatory,remove'],
            'courses.*.version_id' => ['required', 'integer', 'min:1', 'distinct'],
            'courses.*.position' => ['required', 'integer', 'between:0,10000'],
            'courses.*.mandatory' => ['sometimes', 'boolean'],
            'courses.*.remove' => ['sometimes', 'boolean'],
            'new_course' => ['nullable', 'integer', 'min:1'],
            'new_course_mandatory' => ['sometimes', 'boolean'],
        ]);

        $path = DB::transaction(function () use ($actor, $publicId, $data): LearningPath {
            $path = $this->lock($actor, $publicId);
            $version = $this->currentVersion($path, (int) $data['version_id']);
            abort_unless($path->status !== 'archived' && $version->isEditable(), 409, 'Only an editable draft can be saved.');

            $rows = collect($data['courses'] ?? [])->reject(fn (array $row) => (bool) ($row['remove'] ?? false))->sortBy('position')->values();
            if (! empty($data['new_course'])) {
                $rows->push(['version_id' => $data['new_course'], 'mandatory' => $data['new_course_mandatory'] ?? false]);
            }
            $ids = $rows->map(fn (array $row) => (int) $row['version_id']);
            $availableCourses = $this->permissions->scope($actor)->inCatalog()->select('academy_courses.id');
            $valid = CourseVersion::query()->whereKey($ids->all())->whereNotNull('published_at')->where('published_at', '<=', now())
                ->whereIn('course_id', $availableCourses)->pluck('course_id');

            if ($ids->count() > 50 || $ids->count() !== $valid->unique()->count()) {
                throw ValidationException::withMessages(['courses' => 'Select up to 50 different published courses available to you.']);
            }

            $version->update([
                'title' => $data['title'], 'overview' => $data['overview'] ?? null,
                'overview_html' => FormattedContent::html($data, 'overview', $version),
                'ordered_progress' => $data['ordered_progress'] ?? $version->ordered_progress,
                'requires_review' => $version->requires_review || ! CourseEditorialAccess::isAdministrator($actor),
            ] + Arr::only($data, CatalogDetails::FIELDS));
            $version->courses()->sync($rows->mapWithKeys(fn (array $row, int $index) => [
                $row['version_id'] => ['position' => $index + 1, 'mandatory' => (bool) ($row['mandatory'] ?? false)],
            ])->all());
            $path->touch();

            return $path;
        }, 3);

        return $this->editor($path, 'Learning path saved.');
    }

    public function transition(Request $request, string $publicId): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['submit', 'withdraw', 'approve', 'request_changes', 'publish', 'revise', 'archive', 'restore'])],
            'version_id' => ['required', 'integer', 'min:1'],
            'review_round' => ['required_if:action,approve,request_changes', 'integer', 'min:1'],
            'review_note' => ['exclude_unless:action,request_changes', 'required', 'string', 'max:2000'],
        ]);
        $ability = match ($data['action']) {
            'submit', 'withdraw', 'revise' => 'academy.courses.update',
            'approve', 'request_changes' => 'academy.review.update',
            default => 'academy.publish.update',
        };
        $actor = $this->actor($request, $ability);
        abort_unless($ability === 'academy.courses.update' || CourseEditorialAccess::isAdministrator($actor), 403);

        $message = DB::transaction(function () use ($actor, $publicId, $data): string {
            $path = $this->lock($actor, $publicId);
            $version = $this->currentVersion($path, (int) $data['version_id']);

            $message = match ($data['action']) {
                'submit' => $this->submit($path, $version, $actor),
                'withdraw' => $this->withdraw($path, $version),
                'approve', 'request_changes' => $this->review($path, $version, $actor, $data),
                'publish' => $this->publish($path, $version),
                'revise' => $this->revise($path, $version, $actor),
                'archive' => $this->archive($path),
                'restore' => $this->restore($path),
            };
            if ($version->requires_review && $path->created_by && in_array($data['action'], ['approve', 'request_changes', 'publish'], true)) {
                Notify::make(new LearningPathReviewNotification($message, $version->title, $path->public_id))
                    ->toUsers($path->created_by)->except($actor)->send();
            }

            return $message;
        }, 3);

        return redirect()->route('backend.academy.paths.edit', $publicId)->with('status', $message);
    }

    public function manageAccess(Request $request, string $publicId): RedirectResponse
    {
        $operator = $this->actor($request, 'academy.courses.update');
        abort_unless(CourseEditorialAccess::isAdministrator($operator), 403);
        $path = LearningPath::where('public_id', $publicId)->firstOrFail();
        $data = $request->validate([
            'action' => ['required', Rule::in(['grant', 'revoke'])],
            'email' => ['required', 'string', 'email', 'max:255'],
            'through' => ['exclude_if:action,revoke', 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Jakarta')->toDateString()],
        ]);
        $learner = User::whereRaw('LOWER(email) = ?', [Str::lower($data['email'])])->first();
        if (! $learner) {
            throw ValidationException::withMessages(['email' => 'Akun peserta dengan email ini belum ditemukan.']);
        }

        if ($data['action'] === 'revoke') {
            $this->access->revoke($operator, $learner, $path);

            return $this->editor($path, 'Akses dari jalur ini sudah tidak aktif.');
        }

        $expiresAt = isset($data['through']) ? Carbon::createFromFormat('!Y-m-d', $data['through'], 'Asia/Jakarta')->addDay()->utc() : null;
        $this->access->grant($operator, $learner, $path, $expiresAt);

        return $this->editor($path, 'Learning path access saved.');
    }

    private function actor(Request $request, string $ability = 'academy.courses.read'): User
    {
        $user = $this->permissions->actor($request, $ability);
        abort_unless($user->can('academy.courses.read')
            && (CourseEditorialAccess::isAdministrator($user) || $user->can('academy.courses.update')), 403);
        synav()->setActiveMenu('academy.paths');

        return $user;
    }

    private function identity(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('academy_learning_paths')],
            'overview' => ['nullable', 'string', 'max:10000'],
            'overview_html' => ['nullable', 'string', 'max:100000'],
            'ordered_progress' => ['sometimes', 'boolean'],
            ...CatalogDetails::rules(),
        ]);
    }

    private function paths(User $actor): Builder
    {
        return LearningPath::query()->when(! CourseEditorialAccess::isAdministrator($actor),
            fn (Builder $paths) => $paths->where('created_by', $actor->id));
    }

    private function lock(User $actor, string $publicId): LearningPath
    {
        return $this->paths($actor)->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
    }

    private function currentVersion(LearningPath $path, int $versionId): LearningPathVersion
    {
        $version = $path->versions()->latest('version')->firstOrFail();
        abort_unless($version->id === $versionId, 409, 'Versi jalur sudah berubah. Buka kembali Learning Path Editor.');

        return $version;
    }

    private function submit(LearningPath $path, LearningPathVersion $version, User $actor): string
    {
        abort_unless($path->status !== 'archived' && $version->isEditable(), 409);
        $this->validateRelease($version, $actor);
        $version->update([
            'requires_review' => true, 'review_status' => LearningPathVersion::IN_REVIEW,
            'review_round' => $version->review_round + 1, 'submitted_by' => $actor->id, 'submitted_at' => now(),
            'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null,
        ]);
        $path->touch();

        return 'Learning path submitted for review.';
    }

    private function withdraw(LearningPath $path, LearningPathVersion $version): string
    {
        abort_unless($path->status !== 'archived' && $version->published_at === null && $version->review_status === LearningPathVersion::IN_REVIEW, 409);
        $version->update([
            'review_status' => LearningPathVersion::DRAFT, 'submitted_by' => null, 'submitted_at' => null,
        ]);
        $path->touch();

        return 'Submission withdrawn.';
    }

    private function review(LearningPath $path, LearningPathVersion $version, User $actor, array $data): string
    {
        abort_unless($path->status !== 'archived' && $version->published_at === null && $version->review_status === LearningPathVersion::IN_REVIEW
            && $version->review_round === (int) $data['review_round'], 409, 'The submission has changed. Open the review again.');
        $approved = $data['action'] === 'approve';
        if ($approved) {
            $this->validateRelease($version);
        }
        $version->update([
            'review_status' => $approved ? LearningPathVersion::APPROVED : LearningPathVersion::CHANGES_REQUESTED,
            'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null,
        ]);
        $path->touch();

        return $approved ? 'Learning path approved.' : 'Changes requested.';
    }

    private function publish(LearningPath $path, LearningPathVersion $version): string
    {
        abort_unless($path->status !== 'archived' && $version->canPublish(), 409, 'This version is not ready to publish.');
        $this->validateRelease($version);
        $version->update(['published_at' => now()]);
        $path->update(['status' => 'published']);
        $path->touch();

        return 'Learning path version published.';
    }

    private function revise(LearningPath $path, LearningPathVersion $version, User $actor): string
    {
        abort_unless($path->status === 'published' && $version->published_at?->lte(now()), 409);

        $draft = $path->versions()->create([
            'version' => $version->version + 1, 'title' => $version->title, 'overview' => $version->overview, 'overview_html' => $version->overview_html,
            'ordered_progress' => $version->ordered_progress,
            'requires_review' => $version->requires_review || ! CourseEditorialAccess::isAdministrator($actor),
        ] + $version->only(CatalogDetails::FIELDS));
        $draft->courses()->attach($version->courses()->get()->mapWithKeys(fn (CourseVersion $course) => [
            $course->id => ['position' => $course->pivot->position, 'mandatory' => $course->pivot->mandatory],
        ])->all());
        $path->touch();

        return 'Revision draft created.';
    }

    private function archive(LearningPath $path): string
    {
        abort_unless($path->status === 'published', 409);
        $path->update(['status' => 'archived']);

        return 'Learning path archived.';
    }

    private function restore(LearningPath $path): string
    {
        abort_unless($path->status === 'archived', 409);
        $this->validateRelease($path->publishedVersion()->firstOrFail());
        $path->update(['status' => 'published']);

        return 'Learning path restored to the catalog.';
    }

    private function validateRelease(LearningPathVersion $version, ?User $actor = null): void
    {
        $courses = $version->publicCourses()
            ->when($actor, fn ($versions) => $versions->whereIn('course_id', $this->permissions->scope($actor)->select('academy_courses.id')))
            ->get();
        if ($courses->count() !== $version->courses()->count() || $courses->unique('course_id')->count() !== $courses->count()
            || ! $courses->contains(fn (CourseVersion $course) => (bool) $course->pivot->mandatory)) {
            throw ValidationException::withMessages(['courses' => 'Add at least one required course. All courses must be different, published, and available to you.']);
        }
    }

    private function editor(LearningPath $path, string $message): RedirectResponse
    {
        return redirect()->route('backend.academy.paths.edit', $path->public_id)->with('status', $message);
    }
}
