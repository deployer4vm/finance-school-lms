<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\CourseParticipantReport;
use SynApps\Modules\Academy\Services\CsvText;

class CourseParticipantController extends Controller
{
    public function __construct(private CourseEditorialAccess $access, private CourseParticipantReport $report) {}

    public function index(Request $request, string $publicId): Response
    {
        $course = $this->course($request, $publicId);
        $filters = $this->filters($request, $course);
        $query = $this->report->enrollments($course, $filters);
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $enrollments = $this->report->withResults($query)->latest('academy_enrollments.id')->paginate(20)->withQueryString();
        $versions = $course->versions()->orderByDesc('version')->get(['id', 'version']);
        $labels = CourseParticipantReport::STATUS_LABELS;
        synav()->setActiveMenu('academy');

        return response()->view('academy::backend.participants', compact(
            'course', 'filters', 'counts', 'enrollments', 'versions', 'labels',
        ))->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, string $publicId): StreamedResponse
    {
        $course = $this->course($request, $publicId);
        $filters = $this->filters($request, $course);
        $participants = $this->report->withResults($this->report->enrollments($course, $filters));

        return response()->streamDownload(function () use ($participants): void {
            $file = fopen('php://output', 'wb');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, [
                'Enrollment ID', 'Student', 'Course version', 'Status', 'Enrolled date (UTC)', 'Completed date (UTC)',
                'Required lessons completed', 'Required lessons total', 'Required quizzes passed', 'Required quizzes total',
                'Pretest (%)', 'Final assessment (%)', 'Score change (percentage points)',
                'Assignment status', 'Assignment score (/100)', 'Certificate',
            ], escape: '');

            foreach ($participants->lazyByIdDesc(200, 'academy_enrollments.id', 'id') as $enrollment) {
                $name = CsvText::safe($enrollment->user?->name ?? 'Student');
                $change = $enrollment->pretest_score !== null && $enrollment->final_score !== null
                    ? CourseParticipantReport::percentage($enrollment->final_score - $enrollment->pretest_score)
                    : null;
                fputcsv($file, [
                    $enrollment->id, $name, $enrollment->version->version, CourseParticipantReport::STATUS_LABELS[$enrollment->status],
                    $enrollment->created_at?->toDateString(), $enrollment->completed_at?->toDateString(),
                    $enrollment->completed_lessons, $enrollment->required_lessons, $enrollment->passed_quizzes, $enrollment->required_quizzes,
                    CourseParticipantReport::percentage($enrollment->pretest_score), CourseParticipantReport::percentage($enrollment->final_score), $change,
                    CourseParticipantReport::ASSIGNMENT_STATUS_LABELS[$enrollment->assignment_status] ?? null,
                    $enrollment->assignment_score, $enrollment->certificate_status,
                ], escape: '');
            }
            fclose($file);
        }, $course->slug.'-participants.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function course(Request $request, string $publicId): Course
    {
        $actor = $this->access->actor($request, 'academy.courses.update');
        abort_unless($actor->can('academy.courses.read'), 403);

        return $this->access->scope($actor)->with('latestVersion')->where('public_id', $publicId)->firstOrFail();
    }

    private function filters(Request $request, Course $course): array
    {
        return array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(CourseParticipantReport::STATUS_LABELS))],
            'version' => ['nullable', 'integer', Rule::exists('academy_course_versions', 'id')->where('course_id', $course->id)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]), filled(...));
    }
}
