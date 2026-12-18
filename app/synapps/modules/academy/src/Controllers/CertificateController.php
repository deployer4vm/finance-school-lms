<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Certificate;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Services\CertificateIssuer;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\LearningAccess;

class CertificateController extends Controller
{
    public function index(Request $request): Response
    {
        $user = app(LearningAccess::class)->actor($request);
        $certificates = Certificate::whereIn('enrollment_id', Enrollment::where('user_id', $user->id)->select('id'))->orderByDesc('id')->paginate(12);

        return response()->view('academy::learning.certificates', compact('certificates'))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $publicId): Response
    {
        $user = app(LearningAccess::class)->actor($request);
        $certificate = Certificate::where('public_id', $publicId)->whereIn('enrollment_id', Enrollment::where('user_id', $user->id)->select('id'))->firstOrFail();

        return response()->view('academy::learning.certificate', compact('certificate'))->header('Cache-Control', 'private, no-store');
    }

    public function verify(string $token): Response
    {
        $record = Certificate::where('verification_token', $token)->firstOrFail();
        $certificate = $record->only(['number', 'course_title', 'course_version', 'issuer_name', 'issued_at', 'revoked_at']);

        return response()->view('academy::learning.verify-certificate', compact('certificate'))->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function graduates(Request $request, string $publicId): Response
    {
        $access = app(CourseEditorialAccess::class);
        $actor = $access->actor($request, 'academy.certificates.read');
        $course = $access->scope($actor, true)->where('public_id', $publicId)->firstOrFail();
        $enrollments = Enrollment::where('course_id', $course->id)->with(['user', 'version'])->orderByDesc('id')->paginate(20);
        $certificates = Certificate::whereIn('enrollment_id', $enrollments->pluck('id'))->get()->keyBy('enrollment_id');
        $eligibility = [];
        foreach ($enrollments as $enrollment) {
            $eligibility[$enrollment->id] = app(CertificateIssuer::class)->eligible($enrollment);
        }

        return response()->view('academy::backend.graduates', compact('course', 'actor', 'enrollments', 'certificates', 'eligibility'))->header('Cache-Control', 'private, no-store');
    }

    public function issue(Request $request, string $publicId, string $enrollmentId): RedirectResponse
    {
        $access = app(CourseEditorialAccess::class);
        $actor = $access->actor($request, 'academy.certificates.create');
        $course = $access->scope($actor, true)->where('public_id', $publicId)->firstOrFail();
        DB::transaction(function () use ($actor, $course, $enrollmentId): void {
            $enrollment = Enrollment::where('course_id', $course->id)->whereKey($enrollmentId)->with(['user', 'version', 'course'])->lockForUpdate()->firstOrFail();
            app(CertificateIssuer::class)->issue($enrollment, $actor);
        });

        return redirect()->route('backend.academy.courses.graduates', $publicId)->with('status', 'Certificate decision recorded.');
    }

    public function revoke(Request $request, string $publicId, string $enrollmentId): RedirectResponse
    {
        $access = app(CourseEditorialAccess::class);
        $actor = $access->actor($request, 'academy.certificates.update');
        $course = $access->scope($actor, true)->where('public_id', $publicId)->firstOrFail();
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($actor, $course, $enrollmentId, $data): void {
            $enrollment = Enrollment::where('course_id', $course->id)->whereKey($enrollmentId)->lockForUpdate()->firstOrFail();
            $certificate = Certificate::where('enrollment_id', $enrollment->id)->lockForUpdate()->firstOrFail();
            app(CertificateIssuer::class)->revoke($certificate, $actor, $data['reason']);
        });

        return redirect()->route('backend.academy.courses.graduates', $publicId)->with('status', 'Certificate revoked.');
    }
}
