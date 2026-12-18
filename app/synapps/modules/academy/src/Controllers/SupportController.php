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
use SynApps\Modules\Academy\Models\SupportTicket;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\LearningAccess;
use VmEngine\SynAuth\Models\UserActivity;

class SupportController extends Controller
{
    public function __construct(private LearningAccess $learners, private CourseEditorialAccess $staff) {}

    public function learnerIndex(Request $request): Response
    {
        $learner = $this->learners->actor($request);
        $tickets = SupportTicket::where('user_id', $learner->id)->latest('id')->paginate(12);

        return response()->view('academy::operations.support', compact('tickets'))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $learner = $this->learners->actor($request);
        $data = $request->validate([
            'category' => ['required', Rule::in(SupportTicket::CATEGORIES)],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        SupportTicket::create($data + ['public_id' => Str::uuid()->toString(), 'user_id' => $learner->id, 'status' => 'open']);

        return redirect()->route('academy.support.index')->with('success', 'Support request sent.');
    }

    public function inbox(Request $request): View
    {
        $actor = $this->staff->actor($request, 'academy.operations.read');
        $status = $request->validate(['status' => ['nullable', Rule::in(SupportTicket::STATUSES)]])['status'] ?? null;
        $tickets = SupportTicket::query()->when($status, fn ($query) => $query->where('status', $status))
            ->with('learner:id,name')->latest('id')->paginate(20)->withQueryString();
        $canUpdate = $actor->can('academy.operations.update');

        return view('academy::backend.support', compact('tickets', 'status', 'canUpdate'));
    }

    public function update(Request $request, string $publicId): RedirectResponse
    {
        $actor = $this->staff->actor($request, 'academy.operations.update');
        $data = $request->validate([
            'status' => ['required', Rule::in(SupportTicket::STATUSES)],
            'reply' => ['nullable', 'required_if:status,resolved', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($actor, $publicId, $data): void {
            $ticket = SupportTicket::where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $ticket->fill(['status' => $data['status'], 'reply' => $data['reply'] ?? null]);
            if (! $ticket->isDirty()) {
                return;
            }

            $ticket->handled_by = $actor->id;
            $ticket->save();
            UserActivity::create([
                'user_id' => $ticket->user_id, 'action' => 'academy.support.updated',
                'module' => 'academy', 'feature' => 'support', 'description' => 'Support request updated.',
                'metadata' => ['actor_id' => $actor->id, 'ticket_id' => $ticket->id, 'status' => $ticket->status],
            ]);
        }, 3);

        return back()->with('success', 'Support request updated.');
    }
}
