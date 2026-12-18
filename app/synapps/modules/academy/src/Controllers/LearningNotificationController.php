<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use SynApps\Modules\Academy\Services\LearningAccess;
use VmEngine\Synapse\Notifications\NotificationGate;

class LearningNotificationController extends Controller
{
    public function __construct(private LearningAccess $access) {}

    public function index(Request $request): Response
    {
        $user = $this->access->actor($request);
        $filter = $request->validate(['filter' => ['nullable', Rule::in(['all', 'unread'])]])['filter'] ?? 'all';
        $enabled = NotificationGate::enabled();
        $items = null;
        $unread = 0;
        if ($enabled) {
            $items = $user->notifications()->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
                ->latest()->orderByDesc('id')->paginate(15)->withQueryString();
            $unread = $user->unreadNotifications()->count();
        }
        $liveReminders = (bool) DB::table('academy_notification_preferences')->where('user_id', $user->id)->value('live_reminders');

        return response()->view('academy::learning.notifications', compact('enabled', 'items', 'unread', 'liveReminders', 'filter'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function open(Request $request, string $notificationId): RedirectResponse
    {
        $user = $this->access->actor($request);
        abort_unless(NotificationGate::enabled(), 404);
        $notification = $user->notifications()->whereKey($notificationId)->firstOrFail();
        $notification->markAsRead();
        $path = $notification->data['url'] ?? null;

        if (! is_string($path) || ! str_starts_with($path, '/') || str_starts_with($path, '//')
            || str_contains($path, '\\') || preg_match('/[\x00-\x20]/u', $path) !== 0) {
            return redirect()->route('academy.notifications.index');
        }

        return redirect()->to($path);
    }

    public function markAll(Request $request): RedirectResponse
    {
        $user = $this->access->actor($request);
        abort_unless(NotificationGate::enabled(), 404);
        $user->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('academy.notifications.index')->with('success', 'Notifications marked as read.');
    }

    public function preferences(Request $request): RedirectResponse
    {
        $user = $this->access->actor($request);
        $data = $request->validate(['live_reminders' => ['required', 'boolean']]);
        DB::table('academy_notification_preferences')->upsert([
            'user_id' => $user->id, 'live_reminders' => (bool) $data['live_reminders'], 'updated_at' => now(),
        ], ['user_id'], ['live_reminders', 'updated_at']);

        return redirect()->route('academy.notifications.index')->with('success', 'Preferences saved.');
    }
}
