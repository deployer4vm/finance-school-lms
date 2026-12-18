<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

function courseManager(string $role = 'admin'): User
{
    (new AcademyRolesSeeder)->run();
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

it('requires login for course management', function () {
    $this->get(route('backend.academy.courses.index'))->assertRedirect(route('auth.login'));
});

it('creates a draft owned by the actor and ignores publication and ownership input', function () {
    $user = courseManager('instructor');
    $this->actingAs($user)->post(route('backend.academy.courses.store'), [
        'title' => 'Dasar Keuangan', 'slug' => 'dasar-keuangan', 'overview' => 'Belajar menyusun anggaran.',
        'status' => 'published', 'created_by' => 999, 'published_at' => now()->toISOString(), 'version' => 8,
    ])->assertRedirect();

    $this->assertDatabaseHas('academy_courses', ['slug' => 'dasar-keuangan', 'created_by' => $user->id, 'status' => 'draft']);
    $this->assertDatabaseHas('academy_course_versions', ['title' => 'Dasar Keuangan', 'version' => 1, 'published_at' => null]);
});

it('renders course list and draft form for an administrator', function (string $route) {
    $this->actingAs(courseManager())->get(route($route))->assertOk();
})->with(['backend.academy.courses.index', 'backend.academy.courses.create']);

it('validates and saves draft course catalog details without clearing omitted fields', function () {
    $this->actingAs(courseManager());
    $store = route('backend.academy.courses.store');
    $identity = ['title' => 'Anggaran keluarga', 'slug' => 'anggaran-keluarga'];
    $this->post($store, $identity + ['difficulty' => 'impossible', 'estimated_minutes' => 0])
        ->assertSessionHasErrors(['difficulty', 'estimated_minutes']);

    $details = [
        'category' => 'Keuangan pribadi', 'difficulty' => 'beginner', 'estimated_minutes' => 90,
        'learning_outcomes' => 'Menyusun anggaran keluarga.', 'target_audience' => 'Keluarga muda',
        'prerequisites' => 'Bawa catatan pengeluaran bulanan.',
    ];
    $this->post($store, $identity + $details)->assertRedirect();
    $course = Course::where('slug', $identity['slug'])->sole();
    $this->get(route('backend.academy.courses.edit', $course->public_id))
        ->assertOk()->assertSeeText('Learning outcomes')->assertSeeText($details['learning_outcomes']);
    $this->put(route('backend.academy.courses.update', $course->public_id), $identity + ['estimated_minutes' => 120])
        ->assertRedirect();

    $this->assertDatabaseHas('academy_course_versions', array_replace($details, ['course_id' => $course->id, 'estimated_minutes' => 120]));
});

it('allows Super Admin to manage Academy records without the developer bypass', function () {
    $superAdmin = courseManager('super-admin');
    $course = Course::factory()->create();
    CourseVersion::factory()->create(['course_id' => $course->id, 'title' => 'A different instructor course']);

    $this->actingAs($superAdmin)->get(route('backend.academy.courses.index'))->assertSeeText('A different instructor course');
    $this->get(route('backend.academy.paths.index'))->assertOk()->assertSeeText('Learning Paths');
    $this->get(route('backend.academy.courses.curriculum', $course->public_id))->assertSeeText('Assignments');
});

it('refuses backend roles without course permission', function (string $role) {
    $this->actingAs(courseManager($role))->post(route('backend.academy.courses.store'), ['title' => 'X', 'slug' => 'x'])->assertForbidden();
    $this->assertDatabaseCount('academy_courses', 0);
})->with(['reviewer', 'finance']);

it('hides unrelated courses from instructors and prevents direct editing', function () {
    $user = courseManager('instructor');
    $course = Course::factory()->create();
    CourseVersion::factory()->create(['course_id' => $course->id, 'title' => 'Kelas rahasia pengajar lain']);

    $this->actingAs($user)->get(route('backend.academy.courses.index'))->assertOk()->assertDontSee('Kelas rahasia pengajar lain');
    $this->get(route('backend.academy.courses.edit', $course->public_id))->assertNotFound();
    $this->put(route('backend.academy.courses.update', $course->public_id), ['title' => 'Diubah', 'slug' => 'diubah'])->assertNotFound();
    $this->assertDatabaseHas('academy_course_versions', ['course_id' => $course->id, 'title' => 'Kelas rahasia pengajar lain']);
});

it('filters scoped courses by a search term and the latest workflow stage', function () {
    $user = courseManager('instructor');
    $matching = Course::factory()->create(['created_by' => $user->id]);
    CourseVersion::factory()->create(['course_id' => $matching->id, 'title' => 'Household budget']);
    $changed = Course::factory()->create(['created_by' => $user->id]);
    CourseVersion::factory()->create(['course_id' => $changed->id, 'title' => 'Budget previous draft']);
    CourseVersion::factory()->create(['course_id' => $changed->id, 'version' => 2, 'title' => 'Budget under review', 'workflow_status' => 'in_review']);
    $unrelated = Course::factory()->create();
    CourseVersion::factory()->create(['course_id' => $unrelated->id, 'title' => 'Budget private course']);

    $this->actingAs($user)->get(route('backend.academy.courses.index', ['q' => 'Budget', 'status' => 'draft']))
        ->assertOk()->assertSeeText('Household budget')->assertDontSeeText('Budget under review')->assertDontSeeText('Budget private course');
});

it('allows an assigned instructor to update a draft without changing its version', function () {
    $user = courseManager('instructor');
    $course = Course::factory()->create();
    $course->instructors()->attach($user);
    $version = CourseVersion::factory()->create(['course_id' => $course->id]);

    $this->actingAs($user)->get(route('backend.academy.courses.index'))->assertOk()->assertSee($version->title);
    $this->get(route('backend.academy.courses.edit', $course->public_id))->assertOk();
    $this->put(route('backend.academy.courses.update', $course->public_id), ['title' => 'Anggaran keluarga', 'slug' => $course->slug])->assertRedirect();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $version->id, 'title' => 'Anggaran keluarga', 'version' => 1]);
    $this->assertDatabaseCount('academy_course_versions', 1);
});

it('protects a published version even if its course is marked draft', function () {
    $user = courseManager();
    $course = Course::factory()->create();
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'title' => 'Versi terbit', 'published_at' => now()]);

    $this->actingAs($user)->put(route('backend.academy.courses.update', $course->public_id), ['title' => 'Diubah', 'slug' => $course->slug])->assertConflict();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $version->id, 'title' => 'Versi terbit']);
});

it('validates draft input without creating partial records', function (array $payload, array $errors) {
    $this->actingAs(courseManager())->post(route('backend.academy.courses.store'), $payload)->assertSessionHasErrors($errors);
    $this->assertDatabaseCount('academy_courses', 0);
    $this->assertDatabaseCount('academy_course_versions', 0);
})->with([
    'required' => [[], ['title', 'slug']],
    'slug format' => [['title' => 'Kelas', 'slug' => '../Kelas'], ['slug']],
    'title limit' => [['title' => str_repeat('a', 256), 'slug' => 'kelas'], ['title']],
    'overview limit' => [['title' => 'Kelas', 'slug' => 'kelas', 'overview' => str_repeat('a', 10001)], ['overview']],
]);

it('rejects duplicate course addresses', function () {
    $course = Course::factory()->create(['slug' => 'kelas-sama']);
    $this->actingAs(courseManager())->post(route('backend.academy.courses.store'), ['title' => 'Kelas baru', 'slug' => 'kelas-sama'])->assertSessionHasErrors('slug');
    $this->assertDatabaseCount('academy_courses', 1);
});

it('rejects an inactive manager even when its role grants course permissions', function () {
    $user = courseManager();
    $user->update(['status' => User::STATUS_INACTIVE]);

    $this->actingAs($user)->post(route('backend.academy.courses.store'), ['title' => 'Kelas', 'slug' => 'kelas'])->assertForbidden();
    $this->assertDatabaseCount('academy_courses', 0);
});
