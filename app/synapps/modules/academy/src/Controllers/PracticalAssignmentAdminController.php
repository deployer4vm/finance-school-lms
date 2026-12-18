<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\PracticalSubmission;
use SynApps\Modules\Academy\Notifications\PracticalAssignmentReviewedNotification;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\CourseEditorialWorkflow;
use SynApps\Modules\Academy\Services\FormattedContent;
use SynApps\Modules\Academy\Services\LearningProgress;
use SynApps\Modules\Academy\Services\PracticalGrading;
use VmEngine\Synapse\Notifications\Notify;
use VmEngine\SynAuth\Models\User;

class PracticalAssignmentAdminController extends Controller
{
    public function __construct(
        private CourseEditorialAccess $access,
        private CourseEditorialWorkflow $workflow,
        private PracticalGrading $grading,
    ) {}

    public function show(Request $request, string $publicId): Response
    {
        [$course, $actor] = $this->course($request, $publicId);
        $version = $course->latestVersion()->firstOrFail();
        $assignment = $version->practicalAssignment()->first();
        $editable = $course->status !== 'archived' && $version->isEditable() && $this->access->canEdit($actor, $course);
        $status = $request->validate([
            'status' => ['nullable', Rule::in(['submitted', 'changes_requested', 'approved'])],
        ])['status'] ?? '';
        $submissions = $this->canGrade($course, $actor)
            ? $this->submissions($course)->with(['enrollment.user', 'enrollment.version', 'assignment'])
                ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
                ->latest('id')->paginate(20)->withQueryString()
            : null;
        $criterionLimit = PracticalGrading::MAX_CRITERIA;

        return response()->view('academy::backend.practical-assignment', compact(
            'course', 'version', 'assignment', 'editable', 'submissions', 'actor', 'status', 'criterionLimit',
        ))->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, string $publicId): RedirectResponse
    {
        [$course, $actor] = $this->course($request, $publicId);
        abort_unless($this->access->canEdit($actor, $course), 403);
        $data = $request->validate([
            'version_id' => ['required', 'integer', 'min:1'],
            'enabled' => ['required', 'boolean'],
            'title' => ['nullable', 'required_if:enabled,1', 'string', 'max:255'],
            'instructions' => ['nullable', 'required_if:enabled,1', 'string', 'max:12000'],
            'instructions_html' => ['nullable', 'string', 'max:120000'],
            'required' => ['sometimes', 'boolean'],
            'minimum_score' => ['exclude_if:enabled,0', 'nullable', 'integer', 'between:0,100'],
            'rubric' => ['exclude_if:enabled,0', 'sometimes', 'array', 'max:'.PracticalGrading::MAX_CRITERIA],
            'rubric.*' => ['array:label,max_points'],
            'rubric.*.label' => ['nullable', 'string', 'max:140'],
            'rubric.*.max_points' => ['nullable', 'integer', 'between:1,100'],
        ]);

        DB::transaction(function () use ($course, $data): void {
            $course = Course::whereKey($course->id)->lockForUpdate()->firstOrFail();
            $version = $this->workflow->lockVersion($course, (int) $data['version_id']);
            $this->workflow->editable($version);
            if ($data['enabled']) {
                $settings = Arr::only($data, ['title', 'instructions', 'minimum_score']) + ['required' => $data['required'] ?? false];
                if (array_key_exists('rubric', $data)) {
                    $settings['rubric'] = $this->grading->rubric($data['rubric']);
                }
                $assignment = $version->practicalAssignment ?? $version->practicalAssignment()->make();
                $settings['instructions_html'] = FormattedContent::html($data, 'instructions', $assignment);
                $assignment->fill($settings)->save();
            } else {
                $version->practicalAssignment()->delete();
            }
        }, 3);

        return redirect()->route('backend.academy.practical.show', $publicId)->with('success', 'Assignment settings saved.');
    }

    public function review(Request $request, string $publicId, int $submissionId): RedirectResponse
    {
        [$course, $actor] = $this->course($request, $publicId);
        abort_unless($this->canGrade($course, $actor), 403);
        $data = $request->validate([
            'outcome' => ['required', Rule::in(['approved', 'changes_requested'])],
            'feedback' => ['nullable', 'required_if:outcome,changes_requested', 'string', 'max:12000'],
            'score' => ['nullable', 'integer', 'between:0,100'],
            'rubric_scores' => ['sometimes', 'array', 'max:'.PracticalGrading::MAX_CRITERIA],
            'rubric_scores.*' => ['nullable', 'integer', 'between:0,100'],
        ]);
        $candidate = $this->submissions($course)->findOrFail($submissionId);

        DB::transaction(function () use ($candidate, $actor, $data): void {
            $enrollment = Enrollment::whereKey($candidate->enrollment_id)->lockForUpdate()->firstOrFail();
            $submission = PracticalSubmission::whereKey($candidate->id)->lockForUpdate()->firstOrFail();
            abort_if($enrollment->user_id === $actor->id, 403);
            abort_unless($submission->status === 'submitted' && $enrollment->status !== 'cancelled', 409);
            $assignment = $submission->assignment()->firstOrFail();
            $grade = $this->grading->grade($assignment, $data);
            $submission->update($grade + [
                'status' => $data['outcome'], 'feedback' => $data['feedback'] ?? null,
                'reviewer_id' => $actor->id, 'reviewed_at' => now(),
            ]);
            Notify::make(new PracticalAssignmentReviewedNotification($enrollment->id, $assignment->title, $submission->status === 'approved'))
                ->toUsers($enrollment->user_id)->send();

            if ($submission->status === 'approved') {
                app(LearningProgress::class)->syncStatus($enrollment);
            }
        }, 3);

        return redirect()->route('backend.academy.practical.show', $publicId)->with('success', 'Assignment reviewed.');
    }

    public function download(Request $request, string $publicId, int $submissionId): StreamedResponse
    {
        [$course, $actor] = $this->course($request, $publicId);
        abort_unless($this->canGrade($course, $actor), 403);

        return PracticalAssignmentController::attachment($this->submissions($course)->findOrFail($submissionId));
    }

    /** @return array{Course, User} */
    private function course(Request $request, string $publicId): array
    {
        $actor = $this->access->actor($request, 'academy.courses.read');

        return [$this->access->scope($actor, true)->where('public_id', $publicId)->firstOrFail(), $actor];
    }

    private function canGrade(Course $course, User $actor): bool
    {
        return CourseEditorialAccess::isAdministrator($actor)
            || ($actor->can('academy.courses.update') && ($course->created_by === $actor->id || $course->instructors()->whereKey($actor->id)->exists()))
            || ($actor->can('academy.review.update') && $course->reviewers()->whereKey($actor->id)->exists());
    }

    private function submissions(Course $course): Builder
    {
        return PracticalSubmission::whereHas('enrollment', fn ($query) => $query->where('course_id', $course->id));
    }
}
