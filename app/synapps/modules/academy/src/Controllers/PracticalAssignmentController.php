<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use SynApps\Modules\Academy\Models\PracticalSubmission;
use SynApps\Modules\Academy\Services\LearningAccess;
use Throwable;

class PracticalAssignmentController extends Controller
{
    public function __construct(private LearningAccess $access) {}

    public function show(Request $request, string $enrollmentId): Response
    {
        $enrollment = $this->access->enrollment($this->access->actor($request), $enrollmentId);
        $assignment = $enrollment->version->practicalAssignment()->firstOrFail();
        $submissions = $assignment->submissions()->where('enrollment_id', $enrollment->id)->latest('revision')->get();

        return response()->view('academy::learning.practical-assignment', compact('enrollment', 'assignment', 'submissions'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function submit(Request $request, string $enrollmentId): RedirectResponse
    {
        $learner = $this->access->actor($request);
        $this->access->enrollment($learner, $enrollmentId)->version->practicalAssignment()->firstOrFail();
        $data = $request->validate([
            'response' => ['nullable', 'required_without:attachment', 'string', 'max:12000'],
            'attachment' => ['nullable', 'required_without:response', 'file', 'mimetypes:application/pdf', 'max:10240'],
            'previous_revision' => ['required', 'integer', 'between:0,65534'],
        ]);

        $path = null;
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('academy-submissions', 'local');
            abort_if($path === false, 503, 'The attachment could not be stored.');
        }

        try {
            DB::transaction(function () use ($learner, $enrollmentId, $data, $path): void {
                $enrollment = $this->access->enrollment($learner, $enrollmentId, true);
                $assignment = $enrollment->version->practicalAssignment()->firstOrFail();
                $previous = $assignment->submissions()->where('enrollment_id', $enrollment->id)->latest('revision')->first();

                abort_unless((int) $data['previous_revision'] === (int) ($previous?->revision ?? 0)
                    && (! $previous || $previous->status === 'changes_requested'), 409, 'Refresh this assignment before submitting.');

                $assignment->submissions()->create([
                    'enrollment_id' => $enrollment->id, 'revision' => (int) $data['previous_revision'] + 1,
                    'status' => 'submitted', 'response' => $data['response'] ?? null, 'file_path' => $path,
                ]);
            }, 3);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('academy.practical.show', $enrollmentId)->with('success', 'Assignment submitted.');
    }

    public function download(Request $request, string $enrollmentId, int $submissionId): StreamedResponse
    {
        $enrollment = $this->access->enrollment($this->access->actor($request), $enrollmentId);
        $assignment = $enrollment->version->practicalAssignment()->firstOrFail();
        $submission = $assignment->submissions()->where('enrollment_id', $enrollment->id)->findOrFail($submissionId);

        return self::attachment($submission);
    }

    public static function attachment(PracticalSubmission $submission): StreamedResponse
    {
        $path = $submission->file_path;
        abort_unless($path && str_starts_with($path, 'academy-submissions/') && ! str_contains($path, '..') && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'assignment-'.$submission->revision.'.pdf', [
            'Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
