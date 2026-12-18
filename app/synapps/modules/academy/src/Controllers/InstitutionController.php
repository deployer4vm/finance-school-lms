<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Institution;
use SynApps\Modules\Academy\Models\InstitutionInvitation;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\InstitutionSeats;
use SynApps\Modules\Academy\Services\LearningAccess;
use VmEngine\SynAuth\Models\User;

class InstitutionController extends Controller
{
    public function __construct(private CourseEditorialAccess $staff, private LearningAccess $learners, private InstitutionSeats $seats) {}

    public function adminIndex(Request $request): View
    {
        $operator = $this->staff->actor($request, 'academy.operations.read');
        $canEdit = $operator->can('academy.operations.update');
        $institutions = Institution::query()->withCount('members')->orderBy('name')->paginate(20);
        $slug = $request->validate(['edit' => ['nullable', 'string', 'max:120']])['edit'] ?? null;
        $selected = $slug ? $this->institution($slug)->load([
            'members:id,name,email',
            'packages' => fn ($query) => $query->with(['course.publishedVersion', 'seats' => fn ($seats) => $seats->whereNull('revoked_at')]),
        ]) : null;
        $courses = $selected ? Course::query()->inCatalog()->with('publishedVersion')->orderBy('slug')->get() : collect();

        return view('academy::backend.institutions', compact('canEdit', 'institutions', 'selected', 'courses'));
    }

    public function create(Request $request): RedirectResponse
    {
        $this->staff->actor($request, 'academy.operations.update');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', 'unique:academy_institutions,slug'],
            'manager_email' => ['required', 'email', 'max:255'],
        ]);
        $manager = $this->verifiedAccount($data['manager_email'], 'manager_email');

        $institution = DB::transaction(function () use ($data, $manager): Institution {
            $institution = Institution::create(['name' => $data['name'], 'slug' => $data['slug']]);
            $institution->members()->attach($manager->id, ['role' => 'manager']);

            return $institution;
        }, 3);

        return $this->editor($institution, 'Institution created.');
    }

    public function addMember(Request $request, string $slug): RedirectResponse
    {
        $this->staff->actor($request, 'academy.operations.update');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'], 'cohort' => ['nullable', 'string', 'max:120'],
        ]);
        $learner = $this->verifiedAccount($data['email'], 'email');
        $institution = $this->institution($slug);

        DB::transaction(function () use ($institution, $learner, $data): void {
            $locked = Institution::whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $existing = $locked->members()->whereKey($learner->id)->first();
            if ($existing) {
                $locked->members()->updateExistingPivot($learner->id, ['cohort' => $data['cohort'] ?? null]);
            } else {
                $locked->members()->attach($learner->id, ['role' => 'learner', 'cohort' => $data['cohort'] ?? null]);
            }
        }, 3);

        return $this->editor($institution, 'Institution member saved.');
    }

    public function savePackage(Request $request, string $slug): RedirectResponse
    {
        $this->staff->actor($request, 'academy.operations.update');
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'min:1'], 'capacity' => ['required', 'integer', 'between:1,10000'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $institution = $this->institution($slug);

        DB::transaction(function () use ($institution, $data): void {
            $locked = Institution::whereKey($institution->id)->lockForUpdate()->firstOrFail();
            Course::query()->inCatalog()->findOrFail($data['course_id']);
            $package = $locked->packages()->where('course_id', $data['course_id'])->first();
            if ($package && $package->seats()->whereNull('revoked_at')->count() > $data['capacity']) {
                throw ValidationException::withMessages(['capacity' => 'Capacity cannot be lower than the number of allocated seats.']);
            }

            $locked->packages()->updateOrCreate(['course_id' => $data['course_id']], [
                'capacity' => $data['capacity'], 'due_date' => $data['due_date'] ?? null,
            ]);
        }, 3);

        return $this->editor($institution, 'Institution package saved.');
    }

    public function seat(Request $request, string $slug): RedirectResponse
    {
        $operator = $this->staff->actor($request, 'academy.operations.update');
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'min:1'], 'user_id' => ['required', 'integer', 'min:1'],
            'action' => ['required', Rule::in(['allocate', 'revoke'])],
        ]);
        $institution = $this->institution($slug);
        $this->seats->change($institution, (int) $data['package_id'], (int) $data['user_id'], $operator, $data['action'] === 'allocate');

        return $this->editor($institution, 'Seat updated.');
    }

    public function index(Request $request): Response
    {
        $actor = $this->learners->actor($request);
        $institutions = Institution::whereHas('members', fn ($query) => $query->whereKey($actor->id))->orderBy('name')->paginate(12);

        $invitations = $actor->hasVerifiedEmail()
            ? InstitutionInvitation::pending()->where('email', InstitutionInvitation::normalizeEmail($actor->email))->with('institution')
                ->latest('id')->paginate(12, pageName: 'invitations_page')->withQueryString()
            : null;

        return response()->view('academy::operations.institutions', compact('institutions', 'invitations'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function report(Request $request, string $slug): Response
    {
        $actor = $this->learners->actor($request);
        $institution = $this->institution($slug);
        $member = $institution->members()->whereKey($actor->id)->firstOrFail();
        $manager = $member->pivot->role === 'manager';
        $rows = DB::table('academy_institution_seats as seat')
            ->join('academy_institution_packages as package', 'seat.package_id', '=', 'package.id')
            ->join('academy_courses as course', 'package.course_id', '=', 'course.id')
            ->join('users', 'seat.user_id', '=', 'users.id')
            ->join('academy_institution_members as member', function ($join): void {
                $join->on('member.institution_id', '=', 'seat.institution_id')->on('member.user_id', '=', 'seat.user_id');
            })
            ->leftJoin('academy_enrollments as enrollment', function ($join): void {
                $join->on('enrollment.user_id', '=', 'seat.user_id')->on('enrollment.course_id', '=', 'package.course_id')->where('enrollment.active_slot', 1);
            })
            ->where('seat.institution_id', $institution->id)->whereNull('seat.revoked_at')
            ->when(! $manager, fn ($query) => $query->where('seat.user_id', $actor->id))
            ->select(['users.name', 'member.cohort', 'course.slug', 'course.status as course_status', 'package.due_date', 'enrollment.status'])
            ->selectSub(CourseVersion::query()->select('title')->whereColumn('course_id', 'course.id')
                ->where('published_at', '<=', now())->orderByDesc('version')->orderByDesc('id')->limit(1), 'title')
            ->orderBy('seat.id')->paginate(20);

        return response()->view('academy::operations.institution-report', compact('institution', 'rows', 'manager'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function verifiedAccount(string $email, string $field): User
    {
        $user = User::where('email', $email)->first();
        if (! $user || ! $user->isActive() || ! $user->canAccessFrontend() || ! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([$field => 'Select an active account with a verified email.']);
        }

        return $user;
    }

    private function institution(string $slug): Institution
    {
        return Institution::where('slug', $slug)->firstOrFail();
    }

    private function editor(Institution $institution, string $message): RedirectResponse
    {
        return redirect()->route('backend.academy.institutions.index', ['edit' => $institution->slug])->with('success', $message);
    }
}
