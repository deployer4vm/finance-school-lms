<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use SynApps\Modules\Academy\Models\Institution;
use SynApps\Modules\Academy\Models\InstitutionInvitation;
use SynApps\Modules\Academy\Notifications\InstitutionInvitationNotification;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\InstitutionRosterCsv;
use SynApps\Modules\Academy\Services\LearningAccess;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

class InstitutionRosterController extends Controller
{
    public function __construct(
        private CourseEditorialAccess $staff,
        private LearningAccess $learners,
        private InstitutionRosterCsv $csv,
    ) {}

    public function index(Request $request, string $slug): Response
    {
        $actor = $this->editor($request);
        $institution = $this->institution($slug);
        $preview = $this->currentPreview($request, $institution, $actor);
        $invitations = $institution->invitations()->latest('updated_at')->orderByDesc('id')->paginate(20);
        $invalid = $preview !== null && collect($preview['rows'])->contains(fn (array $row) => $row['errors'] !== []);
        $ready = $preview === null ? 0 : collect($preview['rows'])->where('state', 'ready')->count();

        return response()->view('academy::backend.institution-roster', compact('institution', 'preview', 'invitations', 'invalid', 'ready'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function template(Request $request, string $slug): StreamedResponse
    {
        $this->editor($request);
        $this->institution($slug);

        return response()->streamDownload(function (): void {
            $file = fopen('php://output', 'wb');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['email', 'cohort'], escape: '');
            fputcsv($file, ['learner@example.test', 'Cohort A'], escape: '');
            fclose($file);
        }, 'institution-roster-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function preview(Request $request, string $slug): RedirectResponse
    {
        $actor = $this->editor($request);
        $institution = $this->institution($slug);
        $request->session()->forget($this->previewKey($institution));
        $data = $request->validate(['roster_file' => ['required', 'file', 'extensions:csv', 'max:256']]);
        $rows = $this->classify($institution, $this->csv->parse($data['roster_file']));
        $request->session()->put($this->previewKey($institution), [
            'actor_id' => $actor->id, 'expires' => now()->addMinutes(15)->timestamp,
            'token' => Str::random(48), 'rows' => $rows,
        ]);

        return redirect()->route('backend.academy.institutions.roster', $slug);
    }

    public function apply(Request $request, string $slug): RedirectResponse
    {
        $actor = $this->editor($request);
        $institution = $this->institution($slug);
        $data = $request->validate(['preview_token' => ['required', 'string', 'size:48'], 'send_email' => ['required', 'boolean']]);
        $preview = $this->currentPreview($request, $institution, $actor);
        if ($preview === null || ! hash_equals($preview['token'], $data['preview_token'])) {
            throw ValidationException::withMessages(['roster_file' => 'Upload the CSV again to create a fresh preview.']);
        }

        $rows = collect($preview['rows']);
        if ($rows->contains(fn (array $row) => $row['errors'] !== [])) {
            throw ValidationException::withMessages(['roster_file' => 'Correct the invalid rows and upload the CSV again.']);
        }
        $ready = $rows->where('state', 'ready')->values()->all();
        $issued = DB::transaction(function () use ($institution, $actor, $ready, $data): int {
            $locked = Institution::whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $issued = 0;
            foreach ($this->classify($locked, $ready) as $row) {
                if ($row['state'] !== 'ready') {
                    continue;
                }

                $invitation = $locked->invitations()->updateOrCreate(['email' => $row['email']], [
                    'public_id' => Str::uuid()->toString(), 'cohort' => $row['cohort'], 'invited_by' => $actor->id,
                    'expires_at' => now()->addDays(InstitutionInvitation::VALID_DAYS), 'accepted_at' => null,
                    'accepted_by' => null, 'revoked_at' => null, 'email_requested_at' => $data['send_email'] ? now() : null,
                ]);
                if ($data['send_email']) {
                    Notification::route('mail', $invitation->email)->notify(new InstitutionInvitationNotification($invitation->public_id, $locked->name));
                }
                $issued++;
            }
            if ($issued > 0) {
                $this->audit($actor, $locked, 'roster_imported', ['issued' => $issued, 'email_requested' => $data['send_email'] ? $issued : 0]);
            }

            return $issued;
        }, 3);
        $request->session()->forget($this->previewKey($institution));

        $message = $issued.' '.Str::plural('invitation', $issued).' created. '.($rows->count() - $issued).' skipped.';
        if ($issued > 0 && $data['send_email']) {
            $message .= ' Invitation email queued.';
        }

        return redirect()->route('backend.academy.institutions.roster', $slug)->with('success', $message);
    }

    public function revoke(Request $request, string $slug, string $invitationId): RedirectResponse
    {
        $actor = $this->editor($request);
        $institution = $this->institution($slug);
        DB::transaction(function () use ($institution, $invitationId, $actor): void {
            $locked = Institution::whereKey($institution->id)->lockForUpdate()->firstOrFail();
            $invitation = $locked->invitations()->where('public_id', $invitationId)->lockForUpdate()->firstOrFail();
            if ($invitation->revoked_at !== null) {
                return;
            }
            abort_unless($invitation->isPending(), 409, 'This invitation is no longer pending.');
            $invitation->update(['revoked_at' => now()]);
            $this->audit($actor, $locked, 'invitation_revoked', ['invitation_id' => $invitation->id]);
        }, 3);

        return redirect()->route('backend.academy.institutions.roster', $slug)->with('success', 'Invitation revoked.');
    }

    public function showInvitation(Request $request, string $invitationId): Response|RedirectResponse
    {
        $actor = $this->learners->actor($request);
        if (! $actor->hasVerifiedEmail()) {
            return redirect()->route('academy.institutions.index')
                ->with('error', 'Verify your account email before accepting an institution invitation.');
        }
        $invitation = $this->invitation($invitationId, $actor)->load('institution');

        return response()->view('academy::operations.institution-invitation', compact('invitation'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function accept(Request $request, string $invitationId): RedirectResponse
    {
        $actor = $this->learners->actor($request);
        if (! $actor->hasVerifiedEmail()) {
            return redirect()->route('academy.institutions.index')
                ->with('error', 'Verify your account email before accepting an institution invitation.');
        }
        $candidate = $this->invitation($invitationId, $actor);
        $institution = DB::transaction(function () use ($actor, $candidate, $invitationId): Institution {
            $locked = Institution::whereKey($candidate->institution_id)->lockForUpdate()->firstOrFail();
            $user = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->isActive() && $user->canAccessFrontend() && $user->hasVerifiedEmail(), 403);
            $invite = $locked->invitations()->where('public_id', $invitationId)
                ->where('email', InstitutionInvitation::normalizeEmail($user->email))->lockForUpdate()->firstOrFail();
            if ($invite->accepted_at !== null && $invite->accepted_by === $user->id) {
                return $locked;
            }
            abort_unless($invite->isPending(), 409, 'This invitation is no longer pending.');
            if (! $locked->members()->whereKey($user->id)->exists()) {
                $locked->members()->attach($user->id, ['role' => 'learner', 'cohort' => $invite->cohort]);
            }
            $invite->update(['accepted_at' => now(), 'accepted_by' => $user->id]);
            $this->audit($user, $locked, 'invitation_accepted', ['invitation_id' => $invite->id]);

            return $locked;
        }, 3);

        return redirect()->route('academy.institutions.report', $institution->slug)->with('success', 'Invitation accepted.');
    }

    private function institution(string $slug): Institution
    {
        return Institution::where('slug', $slug)->firstOrFail();
    }

    private function invitation(string $id, User $actor): InstitutionInvitation
    {
        return InstitutionInvitation::where('public_id', $id)->where('email', InstitutionInvitation::normalizeEmail($actor->email))->firstOrFail();
    }

    private function editor(Request $request): User
    {
        $actor = $this->staff->actor($request, 'academy.operations.update');
        abort_unless($actor->can('academy.operations.read'), 403);

        return $actor;
    }

    private function previewKey(Institution $institution): string
    {
        return 'academy.roster-previews.'.$institution->id;
    }

    /** @return array{actor_id: int, expires: int, token: string, rows: list<array>}|null */
    private function currentPreview(Request $request, Institution $institution, User $actor): ?array
    {
        $preview = $request->session()->get($this->previewKey($institution));

        return $preview !== null && $preview['actor_id'] === $actor->id && $preview['expires'] > now()->timestamp ? $preview : null;
    }

    /** @param list<array{row: int, email: string, cohort: ?string, errors: list<string>}> $rows */
    private function classify(Institution $institution, array $rows): array
    {
        $emails = array_column($rows, 'email');
        $members = $institution->members()->whereIn(DB::raw('LOWER(users.email)'), $emails)->pluck('users.email')
            ->map(fn (string $email) => InstitutionInvitation::normalizeEmail($email))->flip();
        $pending = $institution->invitations()->pending()->whereIn('email', $emails)->pluck('email')->flip();

        return array_map(function (array $row) use ($members, $pending): array {
            $row['state'] = match (true) {
                $row['errors'] !== [] => 'invalid',
                $members->has($row['email']) => 'member',
                $pending->has($row['email']) => 'pending',
                default => 'ready',
            };

            return $row;
        }, $rows);
    }

    /** @param array<string, int> $metadata */
    private function audit(User $actor, Institution $institution, string $action, array $metadata): void
    {
        UserActivity::create([
            'user_id' => $actor->id, 'action' => 'academy.institution.'.$action, 'module' => 'academy',
            'feature' => 'institutions', 'description' => 'Institution roster updated.',
            'metadata' => ['institution_id' => $institution->id, ...$metadata],
        ]);
    }
}
