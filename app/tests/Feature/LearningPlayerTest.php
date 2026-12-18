<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Support\Facades\Storage;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Models\LessonAsset;
use SynApps\Modules\Commerce\Models\Subscription;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

function learnerFixture(): array
{
    (new AcademyRolesSeeder)->run();
    $student = User::factory()->create()->refresh();
    $student->roles()->attach(Role::where('slug', 'user')->firstOrFail());
    $course = Course::factory()->create(['status' => 'published']);
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'title' => 'Belajar Anggaran', 'published_at' => now(), 'workflow_status' => 'published', 'completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => 'none']]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id, 'title' => 'Dasar keuangan']);
    $lesson = Lesson::factory()->create(['course_module_id' => $module->id, 'title' => 'Membuat anggaran', 'type' => 'reading', 'body' => 'Bacaan privat untuk peserta.', 'mandatory' => true, 'is_preview' => false]);
    $grant = CourseEntitlement::factory()->create(['user_id' => $student->id, 'course_id' => $course->id, 'source_kind' => 'manual', 'subscription_id' => null, 'starts_at' => now()->subDay(), 'expires_at' => null]);
    $enrollment = Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id, 'course_version_id' => $version->id]);

    return compact('student', 'course', 'version', 'module', 'lesson', 'grant', 'enrollment');
}

function learnerRoute(string $action, array $fixture, ?int $lessonId = null): string
{
    return route('academy.learning.'.$action, [$fixture['enrollment']->id, $lessonId ?? $fixture['lesson']->id]);
}

function learnerVideo(array $fixture): LessonAsset
{
    $asset = LessonAsset::factory()->create(['path' => 'academy-materials/video.mp4', 'mime_type' => 'video/mp4', 'size_bytes' => 16]);
    Storage::disk('local')->put($asset->path, '0123456789abcdef');
    $fixture['lesson']->update(['type' => 'video', 'asset_id' => $asset->id, 'config' => null]);

    return $asset;
}

it('unlocks lessons in course order across the player, materials, and progress', function (): void {
    Storage::fake('local');
    $fixture = learnerFixture();
    $fixture['version']->update(['completion_rules' => ['ordered_lessons' => true, 'certificate_policy' => 'none']]);
    $fixture['module']->update(['position' => 1]);
    $fixture['lesson']->update(['position' => 1]);
    $optional = Lesson::factory()->create([
        'course_module_id' => $fixture['module']->id, 'title' => 'Optional practice',
        'type' => 'reading', 'body' => 'Latihan opsional.', 'position' => 2, 'mandatory' => false,
    ]);
    $nextModule = CourseModule::factory()->create(['course_version_id' => $fixture['version']->id, 'position' => 2]);
    $asset = learnerVideo($fixture);
    $fixture['lesson']->update(['type' => 'reading', 'asset_id' => null, 'body' => 'Materi pertama.']);
    $next = Lesson::factory()->create([
        'course_module_id' => $nextModule->id, 'type' => 'video', 'title' => 'Video lanjutan',
        'asset_id' => $asset->id, 'position' => 1, 'mandatory' => true,
    ]);

    $this->actingAs($fixture['student'])->get(learnerRoute('player', $fixture))->assertOk()
        ->assertSeeText('Locked')->assertDontSee(learnerRoute('player', $fixture, $next->id), false);
    $this->get(learnerRoute('player', $fixture, $optional->id))->assertForbidden();
    $this->get(learnerRoute('player', $fixture, $next->id))->assertForbidden();
    $this->get(learnerRoute('media', $fixture, $next->id))->assertForbidden();
    $this->postJson(learnerRoute('progress', $fixture, $next->id), ['completed' => true])->assertForbidden();
    $this->assertDatabaseCount('academy_lesson_progress', 0);

    $this->postJson(learnerRoute('progress', $fixture), ['completed' => true])->assertOk();
    $this->get(learnerRoute('player', $fixture, $next->id))->assertOk()->assertSeeText('Video lanjutan');
    $this->get(learnerRoute('media', $fixture, $next->id))->assertOk();
    $this->postJson(learnerRoute('progress', $fixture, $next->id), ['completed' => true])->assertOk();
    $this->assertDatabaseMissing('academy_lesson_progress', ['lesson_id' => $optional->id]);
});

it('creates the completion notification once when the learner finishes the course', function (): void {
    config(['synapps.apps.notifications.enabled' => true]);
    $fixture = learnerFixture();
    $student = $fixture['student'];
    $this->actingAs($student)->postJson(learnerRoute('progress', $fixture), ['completed' => true])->assertOk();
    $this->postJson(learnerRoute('progress', $fixture), ['completed' => true])->assertOk();
    $notice = $student->notifications()->sole();
    expect($fixture['enrollment']->refresh()->status)->toBe('completed')
        ->and($notice->data['title'])->toBe('Course completed')
        ->and($notice->data['message'])->toBe($fixture['version']->title);
});

it('requires login before opening player or material files', function () {
    $fixture = learnerFixture();
    $this->get(learnerRoute('player', $fixture))->assertRedirect(route('auth.login'));
    $this->get(learnerRoute('media', $fixture))->assertRedirect(route('auth.login'));
});

it('renders enrolled classes and escaped private readings only for their participant', function () {
    $fixture = learnerFixture();
    $fixture['lesson']->update(['body' => '<script>unsafeReading()</script>']);
    $this->actingAs($fixture['student'])->get(route('academy.learning.index'))->assertOk()->assertSee('Belajar Anggaran');
    $response = $this->get(learnerRoute('player', $fixture))->assertOk()->assertSee('&lt;script&gt;unsafeReading()', false)->assertDontSee('<script>unsafeReading()', false)->assertSee('Mark complete');
    if ($path = getenv('ACADEMY_PLAYER_CAPTURE_PATH')) {
        file_put_contents($path, $response->getContent());
    }
    $this->assertDatabaseCount('academy_lesson_progress', 0);
});

it('starts once from an active entitlement and keeps the enrolled published version after a revision', function () {
    $fixture = learnerFixture();
    $fixture['enrollment']->update(['status' => 'cancelled']);
    $url = route('academy.learning.start', $fixture['course']->slug);
    $this->actingAs($fixture['student'])->post($url, ['user_id' => 999, 'course_version_id' => 999])->assertRedirect();
    $new = Enrollment::where('user_id', $fixture['student']->id)->where('active_slot', 1)->firstOrFail();
    $this->assertDatabaseHas('academy_enrollments', ['id' => $new->id, 'course_version_id' => $fixture['version']->id]);
    CourseVersion::factory()->create(['course_id' => $fixture['course']->id, 'version' => 2, 'published_at' => now(), 'workflow_status' => 'published']);
    $this->post($url)->assertRedirect(route('academy.learning.player', $new->id));
    $this->assertDatabaseCount('academy_enrollments', 2);
    $this->assertDatabaseHas('academy_enrollments', ['id' => $new->id, 'course_version_id' => $fixture['version']->id]);
});

it('refuses learning starting and progress when entitlement expires or is revoked', function (string $field) {
    $fixture = learnerFixture();
    $fixture['grant']->update([$field => now()->subSecond()]);
    $this->actingAs($fixture['student'])->get(learnerRoute('player', $fixture))->assertForbidden();
    $this->postJson(learnerRoute('progress', $fixture), ['completed' => true])->assertForbidden();
    $this->post(route('academy.learning.start', $fixture['course']->slug))->assertForbidden();
    $this->assertDatabaseCount('academy_lesson_progress', 0);
})->with(['expires_at', 'revoked_at']);

it('isolates enrollment owners and lessons pinned to another version', function () {
    $fixture = learnerFixture();
    $other = User::factory()->create()->refresh();
    $other->roles()->attach(Role::where('slug', 'user')->firstOrFail());
    $this->actingAs($other)->get(learnerRoute('player', $fixture))->assertNotFound();
    $this->postJson(learnerRoute('progress', $fixture), ['completed' => true])->assertNotFound();
    $this->get(learnerRoute('media', $fixture))->assertNotFound();
    $draft = CourseVersion::factory()->create(['course_id' => $fixture['course']->id, 'version' => 2]);
    $module = CourseModule::factory()->create(['course_version_id' => $draft->id]);
    $lesson = Lesson::factory()->create(['course_module_id' => $module->id]);
    $this->actingAs($fixture['student'])->get(learnerRoute('player', $fixture, $lesson->id))->assertNotFound();
    $this->postJson(learnerRoute('progress', $fixture, $lesson->id), ['completed' => true])->assertNotFound();
    $this->assertDatabaseCount('academy_lesson_progress', 0);
});

it('refuses suspended enrollment and inactive accounts', function (string $condition) {
    $fixture = learnerFixture();
    if ($condition === 'enrollment') {
        $fixture['enrollment']->update(['status' => 'suspended']);
    } else {
        $fixture['student']->update(['status' => User::STATUS_INACTIVE]);
    }
    $this->actingAs($fixture['student'])->get(learnerRoute('player', $fixture))->assertForbidden();
    $this->postJson(learnerRoute('progress', $fixture), ['completed' => true])->assertForbidden();
    $this->assertDatabaseCount('academy_lesson_progress', 0);
})->with(['enrollment', 'account']);

it('marks mandatory lessons once and never treats optional completion as course completion', function () {
    $this->freezeTime();
    $fixture = learnerFixture();
    $optional = Lesson::factory()->create(['course_module_id' => $fixture['module']->id, 'type' => 'reading', 'body' => 'Opsional', 'mandatory' => false]);
    $this->actingAs($fixture['student'])->postJson(learnerRoute('progress', $fixture, $optional->id), ['completed' => true, 'status' => 'completed'])->assertOk()->assertJsonPath('progress.percent', 0);
    $this->assertDatabaseHas('academy_enrollments', ['id' => $fixture['enrollment']->id, 'status' => 'in_progress', 'completed_at' => null]);
    $this->postJson(learnerRoute('progress', $fixture), ['completed' => true])->assertOk()->assertJsonPath('progress.percent', 100);
    $doneAt = $fixture['enrollment']->fresh()->completed_at;
    $this->travel(2)->minutes();
    $this->postJson(learnerRoute('progress', $fixture), ['completed' => false])->assertOk()->assertJsonPath('progress.percent', 100);
    $this->assertDatabaseCount('academy_lesson_progress', 2);
    $this->assertDatabaseHas('academy_enrollments', ['id' => $fixture['enrollment']->id, 'status' => 'completed']);
    expect($fixture['enrollment']->fresh()->completed_at->equalTo($doneAt))->toBeTrue();
});

it('streams private video with byte ranges and revokes file access immediately after grant expiry', function () {
    Storage::fake('local');
    $fixture = learnerFixture();
    $asset = learnerVideo($fixture);
    $this->actingAs($fixture['student'])->get(learnerRoute('media', $fixture), ['Range' => 'bytes=0-3'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-3/16')->assertHeader('Content-Type', 'video/mp4');
    $response = $this->get(learnerRoute('player', $fixture))->assertOk()->assertSee('<video', false)->assertDontSee($asset->path);
    if ($path = getenv('ACADEMY_VIDEO_CAPTURE_PATH')) {
        file_put_contents($path, $response->getContent());
    }
    $fixture['grant']->update(['expires_at' => now()->subSecond()]);
    $this->get(learnerRoute('media', $fixture))->assertForbidden();
});

it('saves resume positions without granting completion or reducing the furthest position', function () {
    Storage::fake('local');
    $fixture = learnerFixture();
    learnerVideo($fixture);
    $this->actingAs($fixture['student'])->postJson(learnerRoute('progress', $fixture), ['position_seconds' => 45, 'completed' => false])->assertOk()->assertJsonPath('progress.percent', 0);
    $this->postJson(learnerRoute('progress', $fixture), ['position_seconds' => 12])->assertOk();
    $this->assertDatabaseHas('academy_lesson_progress', ['enrollment_id' => $fixture['enrollment']->id, 'lesson_id' => $fixture['lesson']->id, 'last_position_seconds' => 12, 'furthest_position_seconds' => 45, 'completed_at' => null]);
    $this->get(learnerRoute('player', $fixture))->assertOk()->assertSee('data-resume-seconds="12"', false);
});

it('rejects invalid positions and completion values without writing progress', function (array $payload, string $field) {
    $fixture = learnerFixture();
    $this->actingAs($fixture['student'])->postJson(learnerRoute('progress', $fixture), $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('academy_lesson_progress', 0);
})->with([
    'negative' => [['position_seconds' => -1], 'position_seconds'],
    'too large' => [['position_seconds' => 604801], 'position_seconds'],
    'invalid completion' => [['completed' => 'publish'], 'completed'],
]);

it('does not allow marking missing media complete', function () {
    $fixture = learnerFixture();
    $fixture['lesson']->update(['type' => 'video', 'asset_id' => null]);
    $this->actingAs($fixture['student'])->postJson(learnerRoute('progress', $fixture), ['completed' => true])->assertConflict();
    $this->assertDatabaseCount('academy_lesson_progress', 0);
});

it('resumes the last saved lesson even when progress timestamps are identical', function () {
    $this->freezeTime();
    $fixture = learnerFixture();
    $second = Lesson::factory()->create(['course_module_id' => $fixture['module']->id, 'title' => 'Materi kedua', 'type' => 'reading', 'body' => 'Bacaan kedua', 'position' => 2, 'mandatory' => true]);
    $this->actingAs($fixture['student'])->postJson(learnerRoute('progress', $fixture), ['completed' => true])->assertOk();
    $this->postJson(learnerRoute('progress', $fixture, $second->id), ['completed' => false])->assertOk();
    $this->postJson(learnerRoute('progress', $fixture), ['completed' => false])->assertOk();
    $this->get(route('academy.learning.player', $fixture['enrollment']->id))->assertOk()->assertViewHas('lesson', fn ($lesson) => $lesson->id === $fixture['lesson']->id);
    $this->assertDatabaseHas('academy_enrollments', ['id' => $fixture['enrollment']->id, 'last_lesson_id' => $fixture['lesson']->id]);
});

it('blocks new enrollment without an entitlement instead of granting access from participant input', function () {
    $fixture = learnerFixture();
    $fixture['grant']->delete();
    $this->actingAs($fixture['student'])->post(route('academy.learning.start', $fixture['course']->slug), ['source_kind' => 'free', 'status' => 'active'])->assertForbidden();
    $this->assertDatabaseCount('academy_enrollments', 1);
    $this->assertDatabaseCount('academy_course_entitlements', 0);
});

it('rechecks subscription status for playback and progress while retaining the saved history', function () {
    Storage::fake('local');
    $fixture = learnerFixture();
    learnerVideo($fixture);
    $plan = SubscriptionPlan::factory()->create();
    $subscription = Subscription::factory()->create(['user_id' => $fixture['student']->id, 'subscription_plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()->subDays(2), 'period_end' => now()->addDay()]);
    $fixture['grant']->update(['source_kind' => 'subscription', 'subscription_id' => $subscription->id]);
    $this->actingAs($fixture['student'])->postJson(learnerRoute('progress', $fixture), ['position_seconds' => 10])->assertOk();
    $subscription->update(['status' => 'cancelled']);
    $this->get(learnerRoute('media', $fixture))->assertForbidden();
    $this->postJson(learnerRoute('progress', $fixture), ['position_seconds' => 20])->assertForbidden();
    $this->assertDatabaseHas('academy_lesson_progress', ['enrollment_id' => $fixture['enrollment']->id, 'last_position_seconds' => 10]);
});

it('offers private document access without exposing the stored path', function () {
    Storage::fake('local');
    $fixture = learnerFixture();
    $asset = LessonAsset::factory()->create(['path' => 'academy-materials/notes.pdf', 'mime_type' => 'application/pdf']);
    Storage::disk('local')->put($asset->path, '%PDF-1.4 example');
    $fixture['lesson']->update(['type' => 'document', 'asset_id' => $asset->id]);
    $this->actingAs($fixture['student'])->get(learnerRoute('player', $fixture))->assertOk()->assertSee('Open PDF')->assertDontSee($asset->path);
    $this->get(learnerRoute('media', $fixture))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('renders audio controls and saves audio resume positions', function () {
    Storage::fake('local');
    $fixture = learnerFixture();
    $asset = LessonAsset::factory()->create(['path' => 'academy-materials/lesson.mp3', 'mime_type' => 'audio/mpeg']);
    Storage::disk('local')->put($asset->path, 'audio fixture');
    $fixture['lesson']->update(['type' => 'audio', 'asset_id' => $asset->id]);
    $this->actingAs($fixture['student'])->get(learnerRoute('player', $fixture))->assertOk()->assertSee('<audio', false);
    $this->postJson(learnerRoute('progress', $fixture), ['position_seconds' => 23])->assertOk();
    $this->assertDatabaseHas('academy_lesson_progress', ['enrollment_id' => $fixture['enrollment']->id, 'last_position_seconds' => 23, 'completed_at' => null]);
});
