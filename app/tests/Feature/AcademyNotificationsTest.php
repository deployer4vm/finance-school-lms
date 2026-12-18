<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Notifications\AcademyLearningNotification;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
    config(['synapps.apps.notifications.enabled' => true]);
});

function notificationReader(): User
{
    $student = User::factory()->create();
    $student->roles()->attach(Role::where('slug', 'user')->sole());

    return $student->refresh();
}

it('keeps notification reads scoped to their owner and opens only local actions', function (): void {
    $student = notificationReader();
    $other = notificationReader();
    $inbox = route('academy.notifications.index');
    $target = route('academy.learning.index', absolute: false);
    $student->notify(new AcademyLearningNotification('Learning update', 'Kelas Anggaran', $target, 'ph ph-bell'));
    $student->notify(new AcademyLearningNotification('Invalid destination', 'Keep this local', '//external.example.test', 'ph ph-bell'));
    $other->notify(new AcademyLearningNotification('Private update for another reader', 'Do not show', $target, 'ph ph-bell'));

    $this->get($inbox)->assertRedirect(route('auth.login'));
    $page = $this->actingAs($student)->get($inbox)->assertOk()->assertSeeText('Learning update')
        ->assertSeeText('Unread (2)')->assertDontSeeText('Private update for another reader');
    expect($page->headers->hasCacheControlDirective('private'))->toBeTrue()
        ->and($page->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $open = fn ($item) => route('academy.notifications.open', $item->id);
    $this->post($open($other->notifications()->sole()))->assertNotFound();
    $note = $student->notifications()->where('data->title', 'Learning update')->sole();
    $this->post($open($note))->assertRedirect(route('academy.learning.index'));
    expect($note->refresh()->read_at)->not->toBeNull();
    $filter = route('academy.notifications.index', ['filter' => 'unread']);
    $this->get($filter)->assertOk()->assertDontSeeText('Learning update')->assertSeeText('Invalid destination');

    $bad = $student->notifications()->where('data->title', 'Invalid destination')->sole();
    $this->post($open($bad))->assertRedirect($inbox);
    $student->notify(new AcademyLearningNotification('Another unread item', 'Data', $target, 'ph ph-bell'));
    $this->post(route('academy.notifications.mark-all'))->assertRedirect($inbox);
    $this->get($filter)->assertOk()->assertSeeText('No unread notifications.');
    expect($other->unreadNotifications()->count())->toBe(1);
});

it('sends one live reminder per schedule to registered learners who opted in and still have access', function (): void {
    $student = notificationReader();
    $optedOut = notificationReader();
    $revoked = notificationReader();
    $alreadyJoined = notificationReader();
    $unregistered = notificationReader();
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published']);
    $session = AcademyResource::create([
        'slug' => 'reminder-live', 'kind' => 'live', 'title' => 'Praktik Anggaran Live', 'status' => 'published',
        'access_course_id' => $course->id, 'join_url' => 'https://example.test/private-room',
        'starts_at' => now()->addMinutes(25), 'ends_at' => now()->addHours(2),
    ]);
    $preferences = route('academy.notifications.preferences');
    $register = route('academy.resources.register', $session->slug);
    $inbox = route('academy.notifications.index');
    $run = 'academy:notifications:remind-live';

    foreach ([$student, $optedOut, $revoked, $alreadyJoined, $unregistered] as $user) {
        CourseEntitlement::factory()->create([
            'course_id' => $course->id, 'user_id' => $user->id, 'starts_at' => now()->subDay(),
        ]);
        if ($user->isNot($unregistered)) {
            $this->actingAs($user)->post($register)->assertRedirect();
        }
        $this->actingAs($user)->put($preferences, ['live_reminders' => $user->isNot($optedOut), 'user_id' => 99999])
            ->assertRedirect($inbox);
    }
    $wrong = AcademyResource::create([
        'slug' => 'next-day-live', 'kind' => 'live', 'title' => 'Sesi Esok', 'status' => 'published',
        'join_url' => 'https://example.test/tomorrow', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(),
    ]);
    $this->actingAs($student)->post(route('academy.resources.register', $wrong->slug))->assertRedirect();
    $this->from($inbox)->put($preferences, ['live_reminders' => 'invalid'])->assertSessionHasErrors('live_reminders');
    CourseEntitlement::where('user_id', $revoked->id)->update(['revoked_at' => now()]);
    $session->liveRegistrations()->where('user_id', $alreadyJoined->id)->update(['first_join_at' => now()]);

    $this->artisan($run)->expectsOutput('Live reminders created: 1')->assertSuccessful();
    $this->artisan($run)->expectsOutput('Live reminders created: 0')->assertSuccessful();
    expect($student->unreadNotifications()->count())->toBe(1);
    foreach ([$optedOut, $revoked, $alreadyJoined, $unregistered] as $user) {
        expect($user->notifications()->count())->toBe(0);
    }
    $reminder = $student->notifications()->sole();
    expect($reminder->data['url'])->toBe(route('academy.resources.show', $session->slug, absolute: false));
    $this->get($inbox)->assertOk()->assertSeeText('Live session starts soon')->assertSeeText($session->title)
        ->assertDontSee('https://example.test/private-room');

    $session->update(['starts_at' => now()->addMinutes(35)]);
    $this->artisan($run)->expectsOutput('Live reminders created: 1')->assertSuccessful();
    $this->assertDatabaseCount('academy_live_reminders', 2);
    $this->assertDatabaseHas('academy_notification_preferences', ['user_id' => $student->id, 'live_reminders' => 1]);
    $this->put($preferences, ['live_reminders' => 0])->assertRedirect($inbox);
    $session->update(['starts_at' => now()->addMinutes(45)]);
    $this->artisan($run)->expectsOutput('Live reminders created: 0')->assertSuccessful();
    expect($student->notifications()->count())->toBe(2);
    expect(DB::table('academy_live_reminders')->count())->toBe(2);
});
