<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Models\LiveSessionRegistration;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\CsvText;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

class LiveSessionRosterController extends Controller
{
    public function __construct(private CourseEditorialAccess $access) {}

    public function index(Request $request, string $slug): Response
    {
        $actor = $this->access->actor($request, 'academy.operations.read');
        $session = $this->session($slug);
        $filter = $this->filter($request);
        $labels = LiveSessionRegistration::STATUS_LABELS;
        $canEdit = $actor->can('academy.operations.update');
        $registrations = $this->roster($session, $filter)->latest('id')->paginate(20)->withQueryString();
        $summary = $this->roster($session, null)->withoutEagerLoads()->selectRaw('attendance_status, COUNT(*) AS total')
            ->groupBy('attendance_status')->pluck('total', 'attendance_status');

        return response()->view('academy::backend.live-session-roster', compact('session', 'filter', 'labels', 'canEdit', 'registrations', 'summary'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, string $slug): StreamedResponse
    {
        $this->editor($request);
        $session = $this->session($slug);
        $roster = $this->roster($session, $this->filter($request));

        return response()->streamDownload(function () use ($roster): void {
            $file = fopen('php://output', 'wb');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Participant', 'Email', 'Registered at (UTC)', 'First join (UTC)', 'Attendance', 'Marked at (UTC)'], escape: '');
            foreach ($roster->lazyByIdDesc(200) as $registration) {
                fputcsv($file, [
                    CsvText::safe($registration->user?->name ?? 'Former participant'),
                    CsvText::safe($registration->user?->email ?? ''),
                    $registration->registered_at?->utc()->toDateTimeString(),
                    $registration->first_join_at?->utc()->toDateTimeString(),
                    $registration->attendanceLabel(),
                    $registration->attendance_marked_at?->utc()->toDateTimeString(),
                ], escape: '');
            }
            fclose($file);
        }, $session->slug.'-attendance.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function mark(Request $request, string $slug, int $registrationId): RedirectResponse
    {
        $actor = $this->editor($request);
        $data = $request->validate(['attendance' => ['required', Rule::in($this->statuses())]]);
        $attendance = $data['attendance'] === 'unmarked' ? null : $data['attendance'];

        DB::transaction(function () use ($slug, $registrationId, $attendance, $actor): void {
            $session = $this->session($slug, true);
            $registration = $this->roster($session, null)->withoutEagerLoads()->lockForUpdate()->findOrFail($registrationId);
            abort_unless($session->starts_at?->lte(now()), 409, 'Attendance can be marked once the session starts.');
            $previous = $registration->attendance_status;
            if ($previous === $attendance) {
                return;
            }

            $registration->update([
                'attendance_status' => $attendance,
                'attendance_marked_at' => $attendance === null ? null : now(),
                'attendance_marked_by' => $attendance === null ? null : $actor->id,
            ]);
            $this->audit($actor, $session, 'attendance.updated', [
                'registration_id' => $registration->id, 'previous_status' => $previous, 'status' => $attendance,
            ]);
        }, 3);

        return redirect()->route('backend.academy.resources.roster', $slug)->with('success', 'Attendance saved.');
    }

    public function room(Request $request, string $slug, string $action): RedirectResponse
    {
        $actor = $this->editor($request);
        DB::transaction(function () use ($slug, $action, $actor): void {
            $session = $this->session($slug, true);
            abort_unless($session->status === 'published' && $session->host_required, 409, 'This session does not use host controls.');

            if ($action === 'open') {
                abort_unless($session->join_url && $session->liveJoinWindowOpen(), 409, 'The room can open up to 15 minutes before the session and before it ends.');
                if ($session->room_opened_at !== null && $session->room_closed_at === null) {
                    return;
                }

                $session->update(['room_opened_at' => now(), 'room_closed_at' => null]);
            } else {
                abort_unless($session->room_opened_at !== null, 409, 'Open the room before closing it.');
                if ($session->room_closed_at !== null) {
                    return;
                }

                $session->update(['room_closed_at' => now()]);
            }

            $this->audit($actor, $session, 'room.'.$action, []);
        }, 3);

        return redirect()->route('backend.academy.resources.roster', $slug)
            ->with('success', $action === 'open' ? 'Room opened.' : 'Room closed.');
    }

    private function editor(Request $request): User
    {
        $actor = $this->access->actor($request, 'academy.operations.update');
        abort_unless($actor->can('academy.operations.read'), 403);

        return $actor;
    }

    private function session(string $slug, bool $lock = false): AcademyResource
    {
        return AcademyResource::where('kind', 'live')->where('slug', $slug)
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())->firstOrFail();
    }

    private function roster(AcademyResource $session, ?string $status): Builder
    {
        $registrations = LiveSessionRegistration::where('resource_id', $session->id)->with('user:id,name,email');

        return match ($status) {
            null => $registrations,
            'unmarked' => $registrations->whereNull('attendance_status'),
            default => $registrations->where('attendance_status', $status),
        };
    }

    /** @return list<string> */
    private function statuses(): array
    {
        return ['unmarked', ...array_keys(LiveSessionRegistration::STATUS_LABELS)];
    }

    private function filter(Request $request): ?string
    {
        return $request->validate(['attendance' => ['nullable', Rule::in($this->statuses())]])['attendance'] ?? null;
    }

    /** @param array<string, int|string|null> $metadata */
    private function audit(User $actor, AcademyResource $session, string $action, array $metadata): void
    {
        UserActivity::create([
            'user_id' => $actor->id, 'action' => 'academy.live.'.$action, 'module' => 'academy', 'feature' => 'operations',
            'description' => 'Live session roster updated.',
            'metadata' => ['resource_id' => $session->id, ...$metadata],
        ]);
    }
}
