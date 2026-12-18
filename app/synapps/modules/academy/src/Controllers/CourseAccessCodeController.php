<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Services\CourseAccessCodes;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\LearningAccess;
use VmEngine\SynAuth\Models\User;

class CourseAccessCodeController extends Controller
{
    public function __construct(private CourseAccessCodes $codes, private CourseEditorialAccess $editorialAccess) {}

    public function index(Request $request, string $publicId): Response
    {
        [$course] = $this->managedCourse($request, $publicId);
        $canIssue = $course->status === 'published' && $course->publishedVersion()->exists();
        $codes = $course->accessCodes()->with('entitlement:id,expires_at')->latest('id')->paginate(20);
        synav()->setActiveMenu('academy');

        return response()->view('academy::backend.access-codes', compact('course', 'codes', 'canIssue'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, string $publicId): Response
    {
        [$course, $actor] = $this->managedCourse($request, $publicId);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'redeem_days' => ['required', 'integer', 'between:1,365'],
            'access_days' => ['required', 'integer', 'between:1,3650'],
        ]);
        [$code, $secret] = $this->codes->issue($course, $actor, $data['label'], (int) $data['redeem_days'], (int) $data['access_days']);

        return response()->view('academy::backend.access-code-issued', compact('course', 'code', 'secret'), 201)
            ->header('Cache-Control', 'private, no-store');
    }

    public function revoke(Request $request, string $publicId, int $codeId): RedirectResponse
    {
        [$course, $actor] = $this->managedCourse($request, $publicId);
        $this->codes->revoke($course, $actor, $codeId);

        return redirect()->route('backend.academy.courses.access-codes.index', $publicId)->with('status', 'Access code revoked.');
    }

    public function redeem(Request $request, string $slug, LearningAccess $access): RedirectResponse
    {
        $actor = $access->actor($request);
        $course = Course::query()->inCatalog()->where('slug', $slug)->firstOrFail();
        $input = $request->input('access_code');
        $secret = is_string($input) && strlen($input) <= 48 ? strtolower(str_replace(['-', ' '], '', $input)) : '';
        $redirect = redirect()->route('academy.courses.show', $course->slug);
        if (! preg_match('/\A[a-f0-9]{32}\z/', $secret) || ! $this->codes->redeem($course, $actor, $secret)) {
            return $redirect->withErrors(['access_code' => 'This access code is unavailable. Check the code and course.'], 'accessCode');
        }

        return $redirect->with('status', 'Course access activated.');
    }

    /** @return array{Course, User} */
    private function managedCourse(Request $request, string $publicId): array
    {
        $actor = $this->editorialAccess->actor($request, 'academy.assignments.update');
        abort_unless(CourseEditorialAccess::isAdministrator($actor), 403);
        $course = Course::where('public_id', $publicId)->with('latestVersion:id,course_id,title')->firstOrFail();

        return [$course, $actor];
    }
}
