<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Support\Str;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Models\LessonQuestion;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
    config(['synapps.apps.notifications.enabled' => true]);
});

function qaUser(string $role = 'user', ?string $name = null): User
{
    $user = User::factory()->create($name === null ? [] : ['name' => $name]);
    $user->roles()->attach(Role::where('slug', $role)->sole());

    return $user->refresh();
}

function qaCourse(?User $instructor = null): array
{
    $course = Course::factory()->create(['status' => 'published']);
    if ($instructor !== null) {
        $course->instructors()->attach($instructor);
    }
    $version = CourseVersion::factory()->create([
        'course_id' => $course->id, 'title' => 'Praktik Arus Kas', 'published_at' => now(), 'workflow_status' => 'published',
        'completion_rules' => ['type' => 'all_mandatory_lessons', 'ordered_lessons' => true, 'certificate_policy' => 'none'],
    ]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $lesson = Lesson::factory()->create([
        'course_module_id' => $module->id, 'title' => 'Arus Kas Mingguan', 'type' => 'reading',
        'body' => 'Catat transaksi harian.', 'position' => 1, 'mandatory' => true,
    ]);
    $later = Lesson::factory()->create([
        'course_module_id' => $module->id, 'title' => 'Evaluasi Arus Kas', 'type' => 'reading',
        'body' => 'Bandingkan arus kas akhir bulan.', 'position' => 2, 'mandatory' => true,
    ]);

    return compact('course', 'version', 'lesson', 'later');
}

function qaEnrollment(User $user, array $fixture): Enrollment
{
    CourseEntitlement::factory()->create([
        'user_id' => $user->id, 'course_id' => $fixture['course']->id,
        'source_kind' => 'manual', 'subscription_id' => null, 'starts_at' => now()->subHour(),
    ]);

    return Enrollment::factory()->create([
        'user_id' => $user->id, 'course_id' => $fixture['course']->id, 'course_version_id' => $fixture['version']->id,
    ]);
}

it('routes lesson questions and replies to their owners and assigned instructor', function (): void {
    $student = qaUser(name: 'Private Student Identity');
    $peer = qaUser();
    $instructor = qaUser('instructor');
    $stranger = qaUser('instructor');
    $reviewer = qaUser('reviewer');
    $fixture = qaCourse($instructor);
    $enrollment = qaEnrollment($student, $fixture);
    $peerEnrollment = qaEnrollment($peer, $fixture);
    $lesson = $fixture['lesson'];
    $routes = [$enrollment->id, $lesson->id];
    $peerRoutes = [$peerEnrollment->id, $lesson->id];
    $questions = route('academy.lesson-questions.index', $routes);
    $ask = route('academy.lesson-questions.store', $routes);
    $inbox = route('backend.academy.course-qa.index');
    $data = ['body' => 'Bagaimana mencatat biaya <script>aplikasi</script> bulanan?', 'submission_token' => Str::uuid()->toString()];

    $this->get($questions)->assertRedirect(route('auth.login'));
    $this->actingAs($peer)->post($ask, $data)->assertNotFound();
    $this->actingAs($student)->get($questions)->assertOk()->assertSeeText('Ask a question');
    $this->get(route('academy.learning.player', $routes))->assertOk()->assertSeeText('Lesson Q&A');
    $this->post(route('academy.lesson-questions.store', [$enrollment->id, $fixture['later']->id]), $data)->assertForbidden();
    $otherCourse = qaCourse();
    $this->post(route('academy.lesson-questions.store', [$enrollment->id, $otherCourse['lesson']->id]), $data)->assertNotFound();
    $this->post($ask, $data + ['enrollment_id' => $peerEnrollment->id])->assertRedirect();
    $question = LessonQuestion::sole();
    $ownThread = route('academy.lesson-questions.show', [...$routes, $question->public_id]);
    $peerThread = route('academy.lesson-questions.show', [...$peerRoutes, $question->public_id]);
    $teacherThread = route('backend.academy.course-qa.show', $question->public_id);
    $reply = route('backend.academy.course-qa.answer', $question->public_id);
    $share = route('backend.academy.course-qa.moderate', [$question->public_id, 'share']);
    $answer = ['body' => 'Catat sebagai pengeluaran rutin.', 'submission_token' => Str::uuid()->toString()];

    $this->post($ask, $data)->assertRedirect($ownThread);
    $this->post($ask, [...$data, 'body' => 'Isi lain menggunakan token yang sama.'])->assertConflict();
    $this->assertDatabaseCount('academy_lesson_questions', 1);
    expect($question->enrollment_id)->toBe($enrollment->id);
    expect($instructor->notifications()->sole()->data['url'])->toBe(route('backend.academy.course-qa.show', $question->public_id, absolute: false));
    $this->actingAs($peer)->get($peerThread)->assertNotFound();
    $this->actingAs($reviewer)->get($inbox)->assertForbidden();
    $this->actingAs($stranger)->get($teacherThread)->assertNotFound();
    $this->post($reply, $answer)->assertNotFound();
    $this->get($inbox.'?course='.$fixture['course']->public_id)->assertNotFound();

    $this->actingAs($instructor)->get(route('backend.academy.courses.index'))->assertOk()->assertSeeText('Course Q&A');
    $this->get($inbox.'?status=open')->assertOk()->assertSeeText($student->name);
    $this->get($teacherThread)->assertOk()->assertSee('&lt;script&gt;aplikasi&lt;/script&gt;', false);
    $this->post($share)->assertConflict();
    $this->post($reply, $answer)->assertRedirect($teacherThread);
    $this->post($reply, $answer)->assertRedirect($teacherThread);
    $this->assertDatabaseCount('academy_lesson_answers', 1);
    expect($student->notifications()->sole()->data['url'])->toBe(route('academy.lesson-questions.show', [...$routes, $question->public_id], absolute: false));
    $this->get($inbox.'?status=open')->assertOk()->assertSeeText('No questions found.');
    $this->get($inbox.'?status=answered')->assertOk()->assertSeeText('Answered');

    $this->actingAs($student)->get($ownThread)->assertOk()->assertSeeText($answer['body']);
    $this->actingAs($peer)->get($peerThread)->assertNotFound();
    $this->actingAs($instructor)->post($share)->assertRedirect($teacherThread);
    $shared = $this->actingAs($peer)->get($peerThread)->assertOk()->assertSeeText('Shared with class')
        ->assertSeeText($answer['body'])->assertDontSeeText($student->name);
    expect($shared->headers->hasCacheControlDirective('private'))->toBeTrue()
        ->and($shared->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    expect($peer->notifications()->count())->toBe(0);

    $this->actingAs($instructor)->post(route('backend.academy.course-qa.moderate', [$question->public_id, 'unshare']))->assertRedirect($teacherThread);
    $this->actingAs($peer)->get($peerThread)->assertNotFound();
    $this->assertDatabaseHas('user_activities', ['user_id' => $instructor->id, 'action' => 'academy.question.unshare']);
});

it('allows replies again after reopening and keeps old threads scoped to their pinned lesson version', function (): void {
    $student = qaUser();
    $instructor = qaUser('instructor');
    $fixture = qaCourse($instructor);
    $enrollment = qaEnrollment($student, $fixture);
    $ids = [$enrollment->id, $fixture['lesson']->id];
    $this->actingAs($student)->post(route('academy.lesson-questions.store', $ids), [
        'body' => 'Apa contoh arus kas masuk?', 'submission_token' => Str::uuid()->toString(),
    ])->assertRedirect();
    $question = LessonQuestion::sole();
    $reply = route('backend.academy.course-qa.answer', $question->public_id);
    $action = fn (string $value) => route('backend.academy.course-qa.moderate', [$question->public_id, $value]);
    $thread = route('academy.lesson-questions.show', [...$ids, $question->public_id]);
    $payload = ['body' => 'Pemasukan dari penjualan.', 'submission_token' => Str::uuid()->toString()];

    $this->actingAs($instructor)->post($action('close'))->assertRedirect();
    $this->post($reply, $payload)->assertConflict();
    $this->post($action('reopen'))->assertRedirect();
    $this->post($reply, $payload)->assertRedirect();
    $next = CourseVersion::factory()->create([
        'course_id' => $fixture['course']->id, 'version' => 2, 'workflow_status' => 'published', 'published_at' => now(),
    ]);
    $module = CourseModule::factory()->create(['course_version_id' => $next->id]);
    $newLesson = Lesson::factory()->create(['course_module_id' => $module->id]);
    $this->actingAs($student)->get($thread)->assertOk()->assertSeeText($payload['body']);
    $this->get(route('academy.lesson-questions.show', [$enrollment->id, $newLesson->id, $question->public_id]))->assertNotFound();
    CourseEntitlement::where('user_id', $student->id)->update(['revoked_at' => now()]);
    $this->get($thread)->assertForbidden();
    $fixture['course']->update(['status' => 'archived']);
    $this->actingAs($instructor)->get(route('backend.academy.course-qa.show', $question->public_id))->assertOk();
    $this->post($action('share'))->assertConflict();
});
