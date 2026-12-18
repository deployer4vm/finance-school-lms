<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Models\LearningPathEnrollment;
use SynApps\Modules\Academy\Models\LearningPathVersion;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Notifications\LearningPathReviewNotification;
use SynApps\Modules\Academy\Services\CourseAccess;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function () {
    (new AcademyRolesSeeder)->run();
});

function pathUser(string $role = 'user'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

function pathCourse(string $title): CourseVersion
{
    $course = Course::factory()->create(['status' => 'published']);
    $version = CourseVersion::factory()->create([
        'course_id' => $course->id, 'title' => $title, 'published_at' => now(), 'workflow_status' => 'published',
        'completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => 'none'],
    ]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    Lesson::factory()->create(['course_module_id' => $module->id, 'type' => 'reading', 'body' => 'Bacaan kelas.', 'mandatory' => true]);

    return $version;
}

function publishedPath(CourseVersion $required, ?CourseVersion $optional = null): LearningPath
{
    $path = LearningPath::factory()->create(['status' => 'published']);
    $version = LearningPathVersion::factory()->create(['learning_path_id' => $path->id, 'title' => 'Fondasi Keuangan', 'published_at' => now()]);
    $version->courses()->attach($required->id, ['position' => 1, 'mandatory' => true]);
    if ($optional) {
        $version->courses()->attach($optional->id, ['position' => 2, 'mandatory' => false]);
    }

    return $path;
}

function givePathCourseAccess(User $learner, CourseVersion $course): CourseEntitlement
{
    return CourseEntitlement::factory()->create([
        'user_id' => $learner->id, 'course_id' => $course->course_id, 'source_kind' => 'manual', 'source_key' => 'pilot',
        'starts_at' => now(), 'expires_at' => null,
    ]);
}

it('lets an administrator order courses and release a path while its revision stays private', function () {
    $admin = pathUser('admin');
    $first = pathCourse('Anggaran keluarga');
    $second = pathCourse('Dana darurat');

    $this->actingAs($admin)->post(route('backend.academy.paths.store'), [
        'title' => 'Fondasi keuangan', 'slug' => 'fondasi-keuangan', 'category' => 'Keuangan pribadi',
        'difficulty' => 'beginner', 'estimated_minutes' => 180, 'prerequisites' => 'Siapkan catatan anggaran.',
    ])->assertRedirect();
    $path = LearningPath::where('slug', 'fondasi-keuangan')->firstOrFail();
    $version = $path->versions()->sole();
    $editor = route('backend.academy.paths.edit', $path->public_id);
    $transition = route('backend.academy.paths.transition', $path->public_id);

    $this->get($editor)->assertSeeText('Course sequence');
    $this->from($editor)->post($transition, ['version_id' => $version->id, 'action' => 'publish'])->assertSessionHasErrors('courses');
    $this->put(route('backend.academy.paths.update', $path->public_id), [
        'version_id' => $version->id, 'title' => $version->title, 'learning_outcomes' => 'Menyusun rencana dana darurat.',
        'courses' => [
            ['version_id' => $first->id, 'position' => 20, 'mandatory' => '0'],
            ['version_id' => $second->id, 'position' => 10, 'mandatory' => '1'],
        ],
    ])->assertRedirect($editor);
    $this->post($transition, ['version_id' => $version->id, 'action' => 'publish'])->assertRedirect($editor);
    $this->followingRedirects()->get(route('academy.paths.show', $path->slug))
        ->assertSeeInOrder(['Dana darurat', 'Anggaran keluarga'])->assertSeeText('Beginner')->assertSeeText('180 min')
        ->assertSeeText('Siapkan catatan anggaran.')->assertSeeText('Menyusun rencana dana darurat.');
    expect($version->courses()->get()->map(fn (CourseVersion $course) => (bool) $course->pivot->mandatory)->all())->toBe([true, false]);

    $this->post($transition, ['version_id' => $version->id, 'action' => 'revise'])->assertRedirect($editor);
    $draft = $path->versions()->where('version', 2)->sole();
    expect($draft->courses()->get()->modelKeys())->toBe([$second->id, $first->id]);
    expect($draft->category)->toBe('Keuangan pribadi')->and($draft->estimated_minutes)->toBe(180);
    $draft->update(['title' => 'Private revision', 'learning_outcomes' => 'Target khusus revisi']);
    $this->get(route('academy.paths.show', $path->slug))->assertDontSeeText('Private revision')->assertDontSeeText('Target khusus revisi');
    $this->put(route('backend.academy.paths.update', $path->public_id), [
        'version_id' => $version->id, 'title' => 'Stale edit',
    ])->assertConflict();
});

it('refuses draft courses, duplicate course identities, and edits to paths owned by another author', function () {
    $path = LearningPath::factory()->create();
    $draft = LearningPathVersion::factory()->create(['learning_path_id' => $path->id]);
    $published = pathCourse('Kelas publik');
    $otherVersion = CourseVersion::factory()->create(['course_id' => $published->course_id, 'version' => 2, 'published_at' => now()]);
    $hidden = CourseVersion::factory()->create();
    $route = route('backend.academy.paths.update', $path->public_id);
    $base = ['version_id' => $draft->id, 'title' => 'Updated'];

    $this->actingAs(pathUser('instructor'))->put($route, $base)->assertNotFound();
    $this->actingAs(pathUser('admin'))->from(route('backend.academy.paths.edit', $path->public_id))
        ->put($route, [...$base, 'new_course' => $hidden->id])->assertSessionHasErrors('courses');
    $this->put($route, [...$base, 'courses' => [
        ['version_id' => $published->id, 'position' => 1],
        ['version_id' => $otherVersion->id, 'position' => 2],
    ]])->assertSessionHasErrors('courses');
    $this->assertDatabaseCount('academy_learning_path_courses', 0);
    $this->get(route('academy.paths.show', $path->slug))->assertNotFound();
});

it('starts once with existing course access and completes a path through the real learning player', function () {
    $course = pathCourse('Kelas wajib pertama');
    $optional = pathCourse('Kelas opsional');
    $outsidePath = pathCourse('Kelas di luar jalur');
    $path = publishedPath($course, $optional);
    $learner = pathUser();
    $enroll = route('academy.paths.enroll', $path->slug);
    $track = route('academy.paths.track', $path->public_id);
    $open = route('academy.paths.open', [$path->public_id, $course->id]);

    $this->post($enroll)->assertRedirect(route('auth.login'));
    $this->actingAs($learner)->post($enroll)->assertForbidden();
    givePathCourseAccess($learner, $course);
    givePathCourseAccess($learner, $outsidePath);
    $this->post($enroll)->assertRedirect($track);
    $this->post($enroll)->assertRedirect($track);
    $this->assertDatabaseCount('academy_learning_path_enrollments', 1);
    $this->get($track)->assertSeeText('0 / 1 required courses')->assertSeeText('Locked');
    $this->post(route('academy.paths.open', [$path->public_id, $outsidePath->id]))->assertNotFound();
    $this->post(route('academy.paths.open', [$path->public_id, $optional->id]))->assertForbidden();

    $nextRelease = CourseVersion::factory()->create(['course_id' => $course->course_id, 'version' => 2, 'published_at' => now()]);
    $this->post($open)->assertRedirect();
    $courseEnrollment = Enrollment::where('user_id', $learner->id)->sole();
    expect($courseEnrollment->course_version_id)->toBe($course->id)->not->toBe($nextRelease->id);
    $player = route('academy.learning.player', ['enrollmentId' => $courseEnrollment->id, 'path' => $path->public_id]);
    $this->get($player)->assertSeeText('Back to learning path');
    $lesson = $course->modules()->firstOrFail()->lessons()->firstOrFail();
    $this->post(route('academy.learning.progress', [$courseEnrollment->id, $lesson->id, 'path' => $path->public_id]), ['completed' => '1'])
        ->assertRedirect(route('academy.learning.player', [$courseEnrollment->id, $lesson->id, 'path' => $path->public_id]));
    $this->get($track)->assertSeeText('1 / 1 required courses')->assertSeeText('100%')->assertSeeText('Locked');
    $this->get(route('academy.paths.mine'))->assertSeeText('Fondasi Keuangan');

    $this->actingAs(pathUser())->get($track)->assertNotFound();
    $this->post($open)->assertNotFound();
});

it('pins a learner to the enrolled path version across publication and archiving', function () {
    $oldCourse = pathCourse('Kelas versi pertama');
    $newCourse = pathCourse('Kelas versi baru');
    $path = publishedPath($oldCourse);
    $old = $path->versions()->sole();
    $learner = pathUser();
    givePathCourseAccess($learner, $oldCourse);
    $this->actingAs($learner)->post(route('academy.paths.enroll', $path->slug))->assertRedirect();
    $this->freezeTime();
    $new = $path->versions()->create(['version' => 2, 'title' => 'Jalur versi terbaru', 'published_at' => now()]);
    $new->courses()->attach($newCourse->id, ['position' => 1, 'mandatory' => true]);

    $catalog = route('academy.paths.show', $path->slug);
    $track = route('academy.paths.track', $path->public_id);
    $this->get($catalog)->assertSeeText('Jalur versi terbaru')->assertDontSeeText('Kelas versi pertama');
    $this->get($track)->assertSeeText('Kelas versi pertama')->assertDontSeeText('Kelas versi baru');
    expect(LearningPathEnrollment::sole()->learning_path_version_id)->toBe($old->id);

    $transition = route('backend.academy.paths.transition', $path->public_id);
    $admin = pathUser('admin');
    $this->actingAs($admin)->post($transition, ['action' => 'archive', 'version_id' => $new->id])->assertRedirect();
    $this->actingAs($learner)->get($catalog)->assertNotFound();
    $this->get($track)->assertSeeText('Kelas versi pertama');
    $this->actingAs($admin)->post($transition, ['action' => 'restore', 'version_id' => $new->id])->assertRedirect();
    $this->get($catalog)->assertSeeText('Jalur versi terbaru');
});

it('grants every course with an expiry and revokes only access provided by that path', function () {
    $this->freezeTime();
    $first = pathCourse('Anggaran');
    $second = pathCourse('Latihan');
    $path = publishedPath($first, $second);
    $learner = pathUser();
    givePathCourseAccess($learner, $first);
    $access = app(CourseAccess::class);
    $route = route('backend.academy.paths.access', $path->public_id);
    $admin = pathUser('admin');
    $through = now('Asia/Jakarta')->addDay()->toDateString();

    $this->actingAs($admin)->post($route, ['action' => 'grant', 'email' => $learner->email, 'through' => $through])->assertRedirect();
    $this->post($route, ['action' => 'grant', 'email' => $learner->email, 'through' => $through])->assertRedirect();
    $this->assertDatabaseCount('academy_learning_path_enrollments', 1);
    expect(CourseEntitlement::where('source_kind', 'learning_path')->count())->toBe(2);
    expect($access->allows($learner, $second->course))->toBeTrue();
    $this->travel(3)->days();
    expect($access->allows($learner, $second->course))->toBeFalse();

    $this->post($route, ['action' => 'grant', 'email' => $learner->email])->assertRedirect();
    expect($access->allows($learner, $second->course))->toBeTrue();
    $this->post($route, ['action' => 'revoke', 'email' => $learner->email])->assertRedirect();
    expect($access->allows($learner, $first->course))->toBeTrue();
    expect($access->allows($learner, $second->course))->toBeFalse();
    $this->actingAs($learner)->get(route('academy.paths.track', $path->public_id))->assertSeeText('Locked');
});

it('gates instructor proposals on approval and keeps the previous Learning Path public while a revision is in review', function (): void {
    $instructor = pathUser('instructor');
    $other = pathUser('instructor');
    $admin = pathUser('admin');
    $student = pathUser();
    config(['synapps.apps.notifications.enabled' => true]);
    $course = pathCourse('Menyiapkan dana darurat');
    $course->course->instructors()->attach($instructor);
    $unassigned = pathCourse('Kelas publik milik instruktur lain');
    $index = route('backend.academy.paths.index');
    $store = route('backend.academy.paths.store');

    $this->get($index)->assertRedirect(route('auth.login'));
    $this->actingAs($student)->get($index)->assertRedirect();
    $this->actingAs($instructor)->get($index)->assertOk()->assertSeeText('New learning path');
    $this->post($store, ['slug' => 'jalur-dana-darurat', 'title' => 'Jalur Dana Darurat', 'requires_review' => 0])
        ->assertRedirect();
    $path = LearningPath::where('slug', 'jalur-dana-darurat')->sole();
    $version = $path->versions()->sole();
    $editor = route('backend.academy.paths.edit', $path->public_id);
    $update = route('backend.academy.paths.update', $path->public_id);
    $transition = route('backend.academy.paths.transition', $path->public_id);
    $publicPath = route('academy.paths.show', $path->slug);
    $firstVersion = ['version_id' => $version->id];
    $contents = $firstVersion + ['title' => $version->title];

    expect($path->created_by)->toBe($instructor->id)->and($version->requires_review)->toBeTrue();
    $this->actingAs($other)->get($index)->assertOk()->assertDontSeeText($version->title);
    $this->get($editor)->assertNotFound();
    $this->post($transition, $firstVersion + ['action' => 'submit'])->assertNotFound();

    $this->actingAs($instructor)->get($editor)->assertOk()->assertSeeText($course->title)->assertDontSeeText($unassigned->title);
    $this->from($editor)->post($transition, $firstVersion + ['action' => 'submit'])->assertSessionHasErrors('courses');
    $this->put($update, $contents + ['new_course' => $unassigned->id, 'new_course_mandatory' => 1])->assertSessionHasErrors('courses');
    $this->put($update, $contents + ['new_course' => $course->id, 'new_course_mandatory' => 1])->assertRedirect($editor);
    $this->post($transition, $firstVersion + ['action' => 'publish'])->assertForbidden();

    $this->actingAs($admin)->post($transition, $firstVersion + ['action' => 'publish'])->assertConflict();
    $this->actingAs($instructor)->post($transition, $firstVersion + ['action' => 'submit'])->assertRedirect($editor);
    $this->get($editor)->assertOk()->assertSeeText('In review')->assertSeeText('Withdraw submission')->assertDontSeeText('Save draft');
    $this->put($update, $contents)->assertConflict();
    $this->post($transition, $firstVersion + ['action' => 'approve', 'review_round' => 1])->assertForbidden();
    $this->post(route('backend.academy.paths.access', $path->public_id), ['action' => 'grant', 'email' => $student->email])->assertForbidden();

    $this->actingAs($admin)->get($index.'?status=in_review')->assertOk()->assertSeeText($version->title);
    $this->get($editor)->assertOk()->assertSeeText('Approve version');
    $this->post($transition, $firstVersion + ['action' => 'publish'])->assertConflict();
    $this->from($editor)->post($transition, $firstVersion + ['action' => 'request_changes', 'review_round' => 1])->assertSessionHasErrors('review_note');
    $this->post($transition, $firstVersion + ['action' => 'request_changes', 'review_round' => 1, 'review_note' => 'Tambahkan tujuan belajar.'])
        ->assertRedirect($editor);

    $this->actingAs($instructor)->get($editor)->assertOk()->assertSeeText('Changes requested')->assertSeeText('Tambahkan tujuan belajar.');
    $this->put($update, $contents + ['learning_outcomes' => 'Susun target tabungan.', 'courses' => [
        ['version_id' => $course->id, 'position' => 1, 'mandatory' => 1],
    ]])->assertRedirect($editor);
    $this->post($transition, $firstVersion + ['action' => 'submit'])->assertRedirect($editor);
    $this->post($transition, $firstVersion + ['action' => 'withdraw'])->assertRedirect($editor);
    $this->post($transition, $firstVersion + ['action' => 'submit'])->assertRedirect($editor);

    $this->actingAs($admin)->post($transition, $firstVersion + ['action' => 'approve', 'review_round' => 2])->assertConflict();
    $this->post($transition, $firstVersion + ['action' => 'approve', 'review_round' => 3])->assertRedirect($editor);
    expect($version->fresh()->reviewed_by)->toBe($admin->id);
    $this->get($editor)->assertOk()->assertSeeText('Publish path')->assertDontSeeText('Save draft');
    $this->get($publicPath)->assertNotFound();
    $this->post($transition, $firstVersion + ['action' => 'publish'])->assertRedirect($editor);

    $this->actingAs($student)->get($publicPath)->assertOk()->assertSeeText('Susun target tabungan.');
    $alerts = $instructor->notifications()->where('type', LearningPathReviewNotification::class)->get()->pluck('data');
    expect($alerts->pluck('title')->sort()->values()->all())
        ->toBe(['Changes requested.', 'Learning path approved.', 'Learning path version published.'])
        ->and($alerts->pluck('url')->unique()->all())->toBe([route('backend.academy.paths.edit', $path->public_id, absolute: false)])
        ->and($other->notifications()->count())->toBe(0);
    $this->actingAs($instructor)->post($transition, $firstVersion + ['action' => 'revise'])->assertRedirect($editor);
    $revision = $path->latestVersion()->sole();
    expect($revision->requires_review)->toBeTrue()->and($revision->courses()->count())->toBe(1);
    $this->put($update, ['version_id' => $revision->id, 'title' => 'Rencana dana darurat lanjutan', 'courses' => [
        ['version_id' => $course->id, 'position' => 1, 'mandatory' => 1],
    ]])->assertRedirect($editor);
    $this->post($transition, ['version_id' => $revision->id, 'action' => 'submit'])->assertRedirect($editor);
    $this->actingAs($student)->get($publicPath)->assertOk()->assertSeeText('Susun target tabungan.')
        ->assertDontSeeText('Rencana dana darurat lanjutan');
});
