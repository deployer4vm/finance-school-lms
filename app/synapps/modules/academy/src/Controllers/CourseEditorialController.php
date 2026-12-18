<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseReview;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\CourseEditorialWorkflow;
use SynApps\Modules\Academy\Services\FormattedContent;
use VmEngine\SynAuth\Models\User;

class CourseEditorialController extends Controller
{
    public function __construct(private CourseEditorialAccess $access, private CourseEditorialWorkflow $workflow) {}

    public function show(Request $request, string $publicId): View
    {
        $actor = $this->access->actor($request, 'academy.courses.read');
        synav()->setActiveMenu('academy');
        $course = $this->access->scope($actor, true)->where('public_id', $publicId)->with(['instructors', 'reviewers'])->firstOrFail();
        $version = $course->versions()->orderByDesc('version')->with('modules.lessons.asset')->firstOrFail();
        $canEdit = $this->access->canEdit($actor, $course);
        $editable = $canEdit && $course->status !== 'archived' && $version->isEditable();
        $canReview = $this->access->canReview($actor, $course, $version);
        $canAssign = CourseEditorialAccess::isAdministrator($actor) && $actor->can('academy.assignments.update');
        $instructors = collect();
        $reviewers = collect();
        if ($canAssign) {
            $users = User::where('status', User::STATUS_ACTIVE)->orderBy('name')->get();
            $instructors = $users->filter(fn (User $user) => $user->canAccessBackend() && $user->can('academy.courses.update'));
            $reviewers = $users->filter(fn (User $user) => $user->canAccessBackend() && $user->can('academy.review.update'));
        }
        $history = DB::table('academy_course_workflow_events')->whereIn('course_version_id', $course->versions()->select('id'))->orderByDesc('id')->limit(30)->get();

        $studentReviews = $canEdit
            ? CourseReview::where('course_id', $course->id)->latest('updated_at')->orderByDesc('id')->limit(10)->get(['rating', 'comment', 'share_comment'])
            : collect();

        return view('academy::backend.curriculum', compact('course', 'version', 'actor', 'canEdit', 'editable', 'canReview', 'canAssign', 'instructors', 'reviewers', 'history', 'studentReviews'));
    }

    private function mutate(Request $request, string $publicId, string $ability, Closure $callback, bool $editable = true, bool $includeReviews = false): RedirectResponse
    {
        $actor = $this->access->actor($request, $ability);
        $data = $request->validate(['version_id' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($publicId, $actor, $data, $callback, $editable, $includeReviews): void {
            $course = $this->access->scope($actor, $includeReviews)->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $version = $this->workflow->lockVersion($course, (int) $data['version_id']);
            if ($editable) {
                $this->workflow->editable($version);
            }
            $callback($course, $version, $actor);
        });

        return redirect()->route('backend.academy.courses.curriculum', $publicId)->with('status', 'Changes saved.');
    }

    public function moduleSave(Request $request, string $publicId, ?string $moduleId = null): RedirectResponse
    {
        return $this->mutate($request, $publicId, 'academy.courses.update', function (Course $course, CourseVersion $version) use ($request, $moduleId): void {
            $module = $moduleId ? $version->modules()->findOrFail($moduleId) : null;
            $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'position' => ['required', 'integer', 'min:0', 'max:10000']]);
            if ($module) {
                $module->update($data);
            } else {
                $version->modules()->create($data);
            }
        });
    }

    public function moduleDelete(Request $request, string $publicId, string $moduleId): RedirectResponse
    {
        return $this->mutate($request, $publicId, 'academy.courses.update', function (Course $course, CourseVersion $version) use ($moduleId): void {
            $module = $version->modules()->findOrFail($moduleId);
            if ($module->lessons()->exists()) {
                throw ValidationException::withMessages(['module' => 'Hapus materi dalam modul ini terlebih dahulu.']);
            }
            if ($version->assessments()->where('course_module_id', $module->id)->exists()) {
                throw ValidationException::withMessages(['module' => 'Remove the module quiz before deleting this module.']);
            }
            $module->delete();
        });
    }

    public function lessonSave(Request $request, string $publicId, string $moduleId, ?string $lessonId = null): RedirectResponse
    {
        return $this->mutate($request, $publicId, 'academy.courses.update', function (Course $course, CourseVersion $version) use ($request, $moduleId, $lessonId): void {
            $module = $version->modules()->findOrFail($moduleId);
            $lesson = $lessonId ? $module->lessons()->findOrFail($lessonId) : null;
            $data = $request->validate([
                'title' => ['required', 'string', 'max:255'], 'type' => ['required', Rule::in(['reading', 'video', 'audio', 'document'])],
                'position' => ['required', 'integer', 'min:0', 'max:10000'],
                'body' => ['nullable', 'required_if:type,reading', 'string', 'max:100000'],
                'body_html' => ['nullable', 'string', 'max:600000'],
                'source_url' => ['nullable', 'url:https', 'max:2048'],
                'media_source' => ['sometimes', Rule::in(['upload', 'url'])],
                'mandatory' => ['required', 'boolean'], 'is_preview' => ['required', 'boolean'],
            ]);
            $mediaSource = $data['media_source'] ?? 'url';
            if ($data['type'] !== 'reading' && $mediaSource === 'url' && empty($data['source_url'])) {
                throw ValidationException::withMessages(['source_url' => 'Isi referensi HTTPS atau pilih upload file privat.']);
            }
            if ($request->boolean('is_preview') && $data['type'] !== 'reading') {
                throw ValidationException::withMessages(['is_preview' => 'Preview publik saat ini hanya tersedia untuk bacaan.']);
            }
            $attributes = [
                'title' => $data['title'], 'type' => $data['type'], 'position' => $data['position'],
                'body' => $data['type'] === 'reading' ? $data['body'] : null,
                'body_html' => $data['type'] === 'reading' ? FormattedContent::html($data, 'body', $lesson) : null,
                'config' => $data['type'] === 'reading' || $mediaSource === 'upload' ? null : ['source_url' => $data['source_url']],
                'asset_id' => $data['type'] !== 'reading' && $mediaSource === 'upload' && $lesson?->type === $data['type'] ? $lesson->asset_id : null,
                'mandatory' => $request->boolean('mandatory'), 'is_preview' => $request->boolean('is_preview'),
            ];
            if ($lesson) {
                $lesson->update($attributes);
            } else {
                $module->lessons()->create($attributes);
            }
        });
    }

    public function lessonDelete(Request $request, string $publicId, string $moduleId, string $lessonId): RedirectResponse
    {
        return $this->mutate($request, $publicId, 'academy.courses.update', function (Course $course, CourseVersion $version) use ($moduleId, $lessonId): void {
            $version->modules()->findOrFail($moduleId)->lessons()->findOrFail($lessonId)->delete();
        });
    }

    public function policy(Request $request, string $publicId): RedirectResponse
    {
        return $this->mutate($request, $publicId, 'academy.courses.update', function (Course $course, CourseVersion $version) use ($request): void {
            $rules = $request->validate([
                'type' => ['required', Rule::in(['all_mandatory_lessons'])],
                'certificate_policy' => ['required', Rule::in(['none', 'manual_review', 'after_assessment'])],
                'ordered_lessons' => ['sometimes', 'boolean'],
                'review_required' => ['sometimes', 'boolean'],
            ]);
            foreach (['ordered_lessons', 'review_required'] as $flag) {
                if (array_key_exists($flag, $rules)) {
                    $rules[$flag] = (bool) $rules[$flag];
                }
            }
            $version->update(['completion_rules' => array_replace($version->completion_rules ?? [], $rules)]);
        });
    }

    public function assignments(Request $request, string $publicId): RedirectResponse
    {
        return $this->mutate($request, $publicId, 'academy.assignments.update', function (Course $course, CourseVersion $version, User $actor) use ($request): void {
            abort_unless(CourseEditorialAccess::isAdministrator($actor), 403);
            $data = $request->validate([
                'instructor_ids' => ['required', 'array', 'min:1', 'max:20'], 'instructor_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
                'reviewer_ids' => ['required', 'array', 'min:1', 'max:20'], 'reviewer_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            ]);
            foreach (['instructor_ids' => 'academy.courses.update', 'reviewer_ids' => 'academy.review.update'] as $key => $ability) {
                foreach (User::whereIn('id', $data[$key])->get() as $candidate) {
                    if (! $candidate->isActive() || ! $candidate->canAccessBackend() || ! $candidate->can($ability)) {
                        throw ValidationException::withMessages([$key => 'Pilih pengguna aktif dengan izin yang sesuai.']);
                    }
                }
            }
            if (array_intersect($data['instructor_ids'], $data['reviewer_ids']) !== [] || in_array($course->created_by, array_map('intval', $data['reviewer_ids']), true)) {
                throw ValidationException::withMessages(['reviewer_ids' => 'Reviewer harus berbeda dari pembuat dan instruktur kelas.']);
            }
            $course->instructors()->sync($data['instructor_ids']);
            $course->reviewers()->sync($data['reviewer_ids']);
        });
    }

    public function transition(Request $request, string $publicId): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', Rule::in(['submit', 'approve', 'request_changes', 'publish', 'withdraw'])], 'note' => ['nullable', 'required_if:action,request_changes,withdraw', 'string', 'max:5000']]);
        $ability = match ($data['action']) {
            'submit', 'withdraw' => 'academy.courses.update', 'publish' => 'academy.publish.update', default => 'academy.review.update',
        };

        $response = $this->mutate($request, $publicId, $ability, fn (Course $course, CourseVersion $version, User $actor) => $this->workflow->transition($course, $version, $actor, $data['action'], $data['note'] ?? null), false, ! in_array($data['action'], ['submit', 'withdraw'], true));

        if ($request->boolean('return_to_queue') && in_array($data['action'], ['approve', 'request_changes'], true)
            && $request->user()->can('academy.review.read') && $request->user()->can('academy.courses.read')) {
            return $response->setTargetUrl(route('backend.academy.review.index'));
        }

        return $response;
    }

    public function revision(Request $request, string $publicId): RedirectResponse
    {
        return $this->mutate($request, $publicId, 'academy.courses.update', fn (Course $course, CourseVersion $version, User $actor) => $this->workflow->revision($course, $version, $actor), false);
    }
}
