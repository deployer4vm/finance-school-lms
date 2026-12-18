<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Notifications\AcademyLearningNotification;
use SynApps\Modules\Academy\Services\CourseAccess;
use VmEngine\Synapse\Notifications\NotificationGate;
use VmEngine\Synapse\Notifications\Notify;

class RemindLiveRegistrations extends Command
{
    protected $signature = 'academy:notifications:remind-live';

    protected $description = 'Create in-app reminders for opted-in participants of upcoming live sessions';

    public function handle(CourseAccess $access): int
    {
        if (! NotificationGate::enabled()) {
            $this->info('In-app notifications are disabled.');

            return self::SUCCESS;
        }

        $messages = 0;
        $now = now();
        $sessions = AcademyResource::query()->inLibrary()->where('kind', 'live')->whereNotNull('join_url')
            ->where('starts_at', '>', $now)->where('starts_at', '<=', $now->addHour())
            ->select('id', 'starts_at')->lazyById(50);
        foreach ($sessions as $session) {
            $candidates = $session->liveRegistrations()->whereNull('first_join_at')->whereIn('user_id', DB::table('academy_notification_preferences')
                ->where('live_reminders', true)->select('user_id'))
                ->whereNotExists(fn (Builder $delivered) => $delivered->from('academy_live_reminders')
                    ->whereColumn('registration_id', 'academy_resource_registrations.id')->where('session_starts_at', $session->starts_at))
                ->select('id')->lazyById(200);

            foreach ($candidates as $candidate) {
                $messages += (int) $this->remind($session->id, $candidate->id, $access);
            }
        }

        $this->info('Live reminders created: '.$messages);

        return self::SUCCESS;
    }

    private function remind(int $sessionId, int $registrationId, CourseAccess $access): bool
    {
        return DB::transaction(function () use ($sessionId, $registrationId, $access): bool {
            $now = now();
            $session = AcademyResource::query()->inLibrary()->with('accessCourse')->where('kind', 'live')->whereNotNull('join_url')
                ->where('starts_at', '>', $now)->where('starts_at', '<=', $now->addHour())->lockForUpdate()->find($sessionId);
            if ($session === null) {
                return false;
            }

            $registration = $session->liveRegistrations()->with('user.roles')->whereNull('first_join_at')->find($registrationId);
            $user = $registration?->user;
            if ($user === null || ! $user->isActive() || ! $user->canAccessFrontend()
                || ($session->accessCourse && ! $access->allows($user, $session->accessCourse))) {
                return false;
            }

            $preference = DB::table('academy_notification_preferences')->where('user_id', $user->id)->lockForUpdate()->first();
            if (! ($preference?->live_reminders ?? false)) {
                return false;
            }

            $delivery = ['registration_id' => $registration->id, 'session_starts_at' => $session->starts_at];
            if (DB::table('academy_live_reminders')->where($delivery)->exists()) {
                return false;
            }

            Notify::make(new AcademyLearningNotification(
                'Live session starts soon', $session->title.' · '.$session->starts_at->format('d M Y H:i T'),
                route('academy.resources.show', $session->slug, absolute: false), 'ph ph-calendar',
            ))->toUsers($user)->send();
            DB::table('academy_live_reminders')->insert($delivery + ['delivered_at' => $now]);

            return true;
        }, 3);
    }
}
