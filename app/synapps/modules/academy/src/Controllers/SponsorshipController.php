<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\SponsorshipAward;
use SynApps\Modules\Academy\Models\SponsorshipProgram;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\LearningAccess;
use SynApps\Modules\Academy\Services\SponsorshipAccess;
use VmEngine\SynAuth\Models\User;

class SponsorshipController extends Controller
{
    public function __construct(
        private LearningAccess $learners,
        private CourseEditorialAccess $staff,
        private SponsorshipAccess $access,
    ) {}

    public function transparency(): View
    {
        $programs = SponsorshipProgram::where('show_public_report', true)->whereIn('status', ['active', 'closed'])
            ->select(['id', 'title', 'status'])
            ->withCount(['awards', 'awards as revoked_count' => fn ($query) => $query->whereNotNull('revoked_at')])
            ->orderByDesc('id')->paginate(12);

        return view('academy::operations.sponsorship-report', compact('programs'));
    }

    public function mine(Request $request): Response
    {
        $learner = $this->learners->actor($request);
        $awards = SponsorshipAward::where('user_id', $learner->id)
            ->with('program.course.publishedVersion')->orderByDesc('id')->paginate(12);

        return response()->view('academy::operations.sponsored-access', compact('awards'))->header('Cache-Control', 'private, no-store');
    }

    public function adminIndex(Request $request): View
    {
        $actor = $this->staff->actor($request, 'academy.operations.read');
        $selected = $request->validate(['program' => ['nullable', 'uuid']])['program'] ?? null;
        $program = $selected ? $this->program($selected)->load('course.publishedVersion') : null;
        $programs = SponsorshipProgram::query()->orderByDesc('id')->paginate(15, pageName: 'programs')->withQueryString();
        $awards = $program?->awards()->with('learner:id,name')->orderByDesc('id')->paginate(20, pageName: 'awards')->withQueryString();
        $courses = $program ? collect() : Course::query()->inCatalog()->with('publishedVersion')->orderBy('slug')->get();
        $canEdit = $actor->can('academy.operations.update');

        return view('academy::backend.sponsorship', compact('programs', 'program', 'awards', 'courses', 'canEdit'));
    }

    public function save(Request $request, ?string $publicId = null): RedirectResponse
    {
        $this->staff->actor($request, 'academy.operations.update');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'course_id' => $publicId === null ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'sponsor_reference' => ['nullable', 'string', 'max:160'],
            'status' => ['required', Rule::in(SponsorshipProgram::STATUSES)],
            'capacity' => ['required', 'integer', 'between:1,10000'],
            'access_days' => ['nullable', 'integer', 'between:1,3650'],
            'show_public_report' => ['required', 'boolean'],
        ]);

        $program = DB::transaction(function () use ($publicId, $data): SponsorshipProgram {
            $program = $publicId ? SponsorshipProgram::where('public_id', $publicId)->lockForUpdate()->firstOrFail()
                : new SponsorshipProgram([
                    'public_id' => Str::uuid()->toString(),
                    'course_id' => Course::query()->inCatalog()->findOrFail($data['course_id'])->id,
                ]);
            $allocated = $program->exists ? $program->awards()->whereNull('revoked_at')->count() : 0;
            if ($allocated > $data['capacity']) {
                throw ValidationException::withMessages(['capacity' => 'Capacity cannot be lower than the number of allocated slots.']);
            }

            $program->fill([
                'title' => $data['title'], 'status' => $data['status'], 'capacity' => $data['capacity'],
                'sponsor_reference' => $data['sponsor_reference'] ?? null, 'access_days' => $data['access_days'] ?? null,
                'show_public_report' => $data['show_public_report'],
            ])->save();

            return $program;
        }, 3);

        return $this->editor($program, 'Sponsorship program saved.');
    }

    public function award(Request $request, string $publicId): RedirectResponse
    {
        $operator = $this->staff->actor($request, 'academy.operations.update');
        $program = $this->program($publicId);
        $email = $request->validate(['email' => ['required', 'email', 'max:255']])['email'];
        $learner = User::whereRaw('LOWER(email) = ?', [Str::lower($email)])->first();
        if (! $learner) {
            throw ValidationException::withMessages(['email' => 'Select an existing learner account.']);
        }

        $this->access->award($program, $learner, $operator);

        return $this->editor($program, 'Sponsored access saved.');
    }

    public function revoke(Request $request, string $publicId, int $awardId): RedirectResponse
    {
        $operator = $this->staff->actor($request, 'academy.operations.update');
        $program = $this->program($publicId);
        $this->access->revoke($program, $awardId, $operator);

        return $this->editor($program, 'Sponsored access revoked.');
    }

    private function program(string $publicId): SponsorshipProgram
    {
        return SponsorshipProgram::where('public_id', $publicId)->firstOrFail();
    }

    private function editor(SponsorshipProgram $program, string $message): RedirectResponse
    {
        return redirect()->route('backend.academy.sponsorship.index', ['program' => $program->public_id])->with('success', $message);
    }
}
