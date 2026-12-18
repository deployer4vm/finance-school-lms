<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

function editorialActor(string $role): User
{
    (new AcademyRolesSeeder)->run();
    $actor = User::factory()->create();
    $actor->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $actor->refresh();
}

function editorialDraft(): array
{
    $author = editorialActor('instructor');
    $reviewer = editorialActor('reviewer');
    $course = Course::factory()->create(['created_by' => $author->id]);
    $course->instructors()->attach($author);
    $course->reviewers()->attach($reviewer);
    $version = CourseVersion::factory()->create([
        'course_id' => $course->id, 'title' => 'Dasar Keuangan', 'overview' => 'Belajar anggaran keluarga.',
        'completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => 'none'],
    ])->refresh();
    $module = CourseModule::factory()->create(['course_version_id' => $version->id, 'title' => 'Anggaran', 'position' => 1]);
    $lesson = Lesson::factory()->create(['course_module_id' => $module->id, 'title' => 'Menyusun anggaran', 'type' => 'reading', 'body' => 'Isi privat yang dilindungi', 'mandatory' => true, 'is_preview' => false]);

    return compact('author', 'reviewer', 'course', 'version', 'module', 'lesson');
}

function editorialRoute(string $name, array $draft, array $extra = []): string
{
    return route('backend.academy.courses.'.$name, [$draft['course']->public_id, ...$extra]);
}

it('keeps the formatted reading separate from its plain text and clears stale formatting on a plain edit', function (): void {
    config(['purifier.cachePath' => sys_get_temp_dir()]);
    $draft = editorialDraft();
    $route = editorialRoute('lessons.update', $draft, [$draft['module']->id, $draft['lesson']->id]);
    $data = [
        'version_id' => $draft['version']->id, 'title' => 'Anggaran', 'type' => 'reading',
        'position' => 1, 'mandatory' => true, 'is_preview' => true, 'body' => 'Anggaran bulanan',
    ];

    $this->actingAs($draft['author'])->put($route, [
        ...$data, 'body_html' => '<p class="sample"><strong>Anggaran</strong> bulanan</p>',
    ])->assertRedirect();

    $draft['lesson']->refresh();
    expect($draft['lesson']->body)->toBe('Anggaran bulanan')
        ->and($draft['lesson']->body_html)->toBe('<p><strong>Anggaran</strong> bulanan</p>');

    $this->put($route, $data)->assertRedirect();
    expect($draft['lesson']->fresh()->body_html)->toBe('<p><strong>Anggaran</strong> bulanan</p>');

    $this->put($route, [...$data, 'body' => 'Pengeluaran < pemasukan'])->assertRedirect();
    expect($draft['lesson']->fresh()->body)->toBe('Pengeluaran < pemasukan')
        ->and($draft['lesson']->fresh()->body_html)->toBeNull();
});

it('lets the assigned instructor enable ordered lessons on a draft', function (): void {
    $draft = editorialDraft();
    $policy = editorialRoute('policy', $draft);
    $this->actingAs($draft['author'])->get(editorialRoute('curriculum', $draft))->assertOk()->assertSeeText('Unlock lessons in order');
    $this->put($policy, [
        'version_id' => $draft['version']->id, 'type' => 'all_mandatory_lessons',
        'certificate_policy' => 'none', 'ordered_lessons' => '1',
    ])->assertRedirect();
    expect($draft['version']->fresh()->completion_rules['ordered_lessons'])->toBeTrue();
});

it('renders the curriculum and restricts reviewer visibility to assigned classes', function () {
    $draft = editorialDraft();
    $this->actingAs($draft['author'])->get(editorialRoute('curriculum', $draft))->assertOk()->assertSee('Menyusun anggaran')->assertSee('Add module');
    $this->actingAs($draft['reviewer'])->get(editorialRoute('curriculum', $draft))->assertOk()->assertDontSee('Add lesson to');
    $this->actingAs(editorialActor('reviewer'))->get(editorialRoute('curriculum', $draft))->assertNotFound();
});

it('lists only assigned pending reviews and allows administrators to see every pending course', function () {
    $assigned = editorialDraft();
    $assigned['version']->update(['title' => 'Assigned pending course', 'workflow_status' => 'in_review']);
    $unassigned = editorialDraft();
    $unassigned['version']->update(['title' => 'Other pending course', 'workflow_status' => 'in_review']);
    $done = editorialDraft();
    $done['course']->reviewers()->attach($assigned['reviewer']);
    $done['version']->update(['title' => 'Already approved course', 'workflow_status' => 'approved']);
    $queue = route('backend.academy.review.index');

    $this->get($queue)->assertRedirect(route('auth.login'));
    $this->actingAs($assigned['author'])->get($queue)->assertForbidden();
    $this->actingAs($assigned['reviewer'])->get($queue)->assertOk()
        ->assertSeeText('Assigned pending course')->assertDontSeeText('Other pending course')
        ->assertDontSeeText('Already approved course');
    $this->get(route('backend.academy.review.index', ['course' => $unassigned['course']->public_id]))->assertNotFound();
    $this->get(route('backend.home.dashboard'))->assertOk()
        ->assertSeeText('Assigned pending course')->assertDontSeeText('Other pending course');

    $this->actingAs(editorialActor('admin'))->get($queue)->assertOk()
        ->assertSeeText('Assigned pending course')->assertSeeText('Other pending course')
        ->assertDontSeeText('Already approved course');

    $this->actingAs($assigned['reviewer'])->post(editorialRoute('transition', $assigned), [
        'version_id' => $assigned['version']->id,
        'action' => 'request_changes',
        'note' => 'Please clarify the pilot example.',
        'return_to_queue' => 1,
    ])->assertRedirect($queue);
    $this->get($queue)->assertOk()->assertDontSeeText('Assigned pending course');
    $this->get(route('backend.home.dashboard'))->assertOk()->assertSeeText('Changes requested');
});

it('requires authentication for editorial writes', function () {
    $draft = editorialDraft();
    $this->post(editorialRoute('modules.store', $draft), ['version_id' => $draft['version']->id, 'title' => 'Baru', 'position' => 2])->assertRedirect(route('auth.login'));
});

it('creates updates reorders and removes draft curriculum within its own course', function () {
    $draft = editorialDraft();
    $versionId = $draft['version']->id;
    $this->actingAs($draft['author'])->post(editorialRoute('modules.store', $draft), ['version_id' => $versionId, 'title' => 'Tabungan', 'position' => 2, 'course_version_id' => 999])->assertRedirect();
    $module = $draft['version']->modules()->where('title', 'Tabungan')->firstOrFail();
    $this->put(editorialRoute('modules.update', $draft, [$module->id]), ['version_id' => $versionId, 'title' => 'Dana darurat', 'position' => 0])->assertRedirect();
    $this->assertDatabaseHas('academy_course_modules', ['id' => $module->id, 'course_version_id' => $versionId, 'position' => 0, 'title' => 'Dana darurat']);
    $this->post(editorialRoute('lessons.store', $draft, [$module->id]), ['version_id' => $versionId, 'title' => 'Preview', 'position' => 0, 'type' => 'reading', 'body' => 'Coba belajar', 'mandatory' => 1, 'is_preview' => 1, 'config' => ['unsafe' => 'ignored']])->assertRedirect();
    $lesson = $module->lessons()->firstOrFail();
    $this->assertDatabaseHas('academy_lessons', ['id' => $lesson->id, 'is_preview' => true, 'config' => null]);
    $this->put(editorialRoute('lessons.update', $draft, [$module->id, $lesson->id]), ['version_id' => $versionId, 'title' => 'Video anggaran', 'position' => 3, 'type' => 'video', 'source_url' => 'https://media.example.test/anggaran.mp4', 'mandatory' => 1, 'is_preview' => 0])->assertRedirect();
    expect($lesson->fresh()->config)->toBe(['source_url' => 'https://media.example.test/anggaran.mp4']);
    $this->delete(editorialRoute('modules.delete', $draft, [$module->id]), ['version_id' => $versionId])->assertSessionHasErrors('module');
    $this->delete(editorialRoute('lessons.delete', $draft, [$module->id, $lesson->id]), ['version_id' => $versionId])->assertRedirect();
    $this->delete(editorialRoute('modules.delete', $draft, [$module->id]), ['version_id' => $versionId])->assertRedirect();
    $this->assertDatabaseMissing('academy_lessons', ['id' => $lesson->id]);
    $this->assertDatabaseMissing('academy_course_modules', ['id' => $module->id]);
});

it('rejects cross course and cross module identifiers', function () {
    $draft = editorialDraft();
    $other = editorialDraft();
    $this->actingAs($draft['author'])->put(editorialRoute('modules.update', $draft, [$other['module']->id]), ['version_id' => $draft['version']->id, 'title' => 'Serangan', 'position' => 0])->assertNotFound();
    $this->delete(editorialRoute('lessons.delete', $draft, [$draft['module']->id, $other['lesson']->id]), ['version_id' => $draft['version']->id])->assertNotFound();
    $this->post(editorialRoute('modules.store', $other), ['version_id' => $other['version']->id, 'title' => 'Serangan', 'position' => 0])->assertNotFound();
    $this->assertDatabaseHas('academy_lessons', ['id' => $other['lesson']->id]);
});

it('validates material content and rejects unsupported previews', function (array $changes, string $field) {
    $draft = editorialDraft();
    $payload = array_replace(['version_id' => $draft['version']->id, 'title' => 'Materi', 'position' => 0, 'type' => 'reading', 'body' => 'Bacaan', 'mandatory' => 1, 'is_preview' => 0], $changes);
    $this->actingAs($draft['author'])->post(editorialRoute('lessons.store', $draft, [$draft['module']->id]), $payload)->assertSessionHasErrors($field);
    $this->assertDatabaseCount('academy_lessons', 1);
})->with([
    'empty reading' => [['body' => ''], 'body'],
    'missing source' => [['type' => 'video'], 'source_url'],
    'unsafe scheme' => [['type' => 'document', 'source_url' => 'javascript:alert(1)'], 'source_url'],
    'unsupported quiz' => [['type' => 'quiz'], 'type'],
    'video preview' => [['type' => 'video', 'source_url' => 'https://media.example.test/video', 'is_preview' => 1], 'is_preview'],
    'invalid position' => [['position' => -1], 'position'],
]);

it('requires publication readiness before locking a draft', function (string $missing) {
    $draft = editorialDraft();
    match ($missing) {
        'overview' => $draft['version']->update(['overview' => null]),
        'policy' => $draft['version']->update(['completion_rules' => null]),
        'instructor' => $draft['course']->instructors()->detach(),
        'reviewer' => $draft['course']->reviewers()->detach(),
        'body' => $draft['lesson']->update(['body' => '']),
        'mandatory' => $draft['lesson']->update(['mandatory' => false]),
    };
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), ['version_id' => $draft['version']->id, 'action' => 'submit'])->assertSessionHasErrors('readiness');
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'workflow_status' => 'draft', 'submitted_by' => null]);
    $this->assertDatabaseCount('academy_course_workflow_events', 0);
})->with(['overview', 'policy', 'instructor', 'reviewer', 'body', 'mandatory']);

it('publishes only after independent review and records every transition', function () {
    $this->freezeTime();
    $draft = editorialDraft();
    $publisher = editorialActor('admin');
    $payload = ['version_id' => $draft['version']->id];
    $this->actingAs($publisher)->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'publish'])->assertConflict();
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'submit'])->assertRedirect();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'workflow_status' => 'in_review', 'submitted_by' => $draft['author']->id]);
    $this->post(editorialRoute('modules.store', $draft), [...$payload, 'title' => 'Tidak boleh', 'position' => 2])->assertConflict();
    $this->put(editorialRoute('update', $draft), ['title' => 'Tidak boleh', 'slug' => $draft['course']->slug])->assertConflict();
    $this->actingAs($draft['reviewer'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'approve', 'note' => 'Materi sesuai.'])->assertRedirect();
    $this->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'publish'])->assertForbidden();
    $this->actingAs($publisher)->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'publish'])->assertRedirect();
    $this->assertDatabaseHas('academy_courses', ['id' => $draft['course']->id, 'status' => 'published']);
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'workflow_status' => 'published', 'reviewed_by' => $draft['reviewer']->id]);
    $this->assertDatabaseCount('academy_course_workflow_events', 3);
    $this->followingRedirects()->get(route('academy.courses.show', $draft['course']->slug))->assertOk()->assertSee('Dasar Keuangan')->assertDontSee('Isi privat yang dilindungi');
    $this->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'publish'])->assertConflict();
    $this->assertDatabaseCount('academy_course_workflow_events', 3);
});

it('returns a draft for corrections with required reviewer notes and clears approval on resubmission', function () {
    $draft = editorialDraft();
    $payload = ['version_id' => $draft['version']->id];
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'submit'])->assertRedirect();
    $this->actingAs($draft['reviewer'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'request_changes'])->assertSessionHasErrors('note');
    $this->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'request_changes', 'note' => 'Perjelas contoh anggaran.'])->assertRedirect();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'workflow_status' => 'draft', 'review_note' => 'Perjelas contoh anggaran.']);
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'submit'])->assertRedirect();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'workflow_status' => 'in_review', 'reviewed_by' => null, 'review_note' => null]);
    $this->assertDatabaseHas('academy_course_workflow_events', ['action' => 'request_changes', 'note' => 'Perjelas contoh anggaran.']);
});

it('rejects unassigned and self reviewers even when they possess review permission', function () {
    $draft = editorialDraft();
    $payload = ['version_id' => $draft['version']->id];
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'submit'])->assertRedirect();
    $outsider = editorialActor('reviewer');
    $this->actingAs($outsider)->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'approve'])->assertNotFound();
    $draft['author']->roles()->attach(Role::where('slug', 'reviewer')->firstOrFail());
    $draft['course']->reviewers()->attach($draft['author']);
    $this->actingAs($draft['author']->fresh())->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'approve'])->assertForbidden();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'workflow_status' => 'in_review']);
});

it('blocks publication when the approving reviewer becomes inactive', function () {
    $draft = editorialDraft();
    $payload = ['version_id' => $draft['version']->id];
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'submit'])->assertRedirect();
    $this->actingAs($draft['reviewer'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'approve'])->assertRedirect();
    $draft['reviewer']->update(['status' => User::STATUS_INACTIVE]);
    $this->actingAs(editorialActor('admin'))->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'publish'])->assertConflict();
    $this->assertDatabaseHas('academy_courses', ['id' => $draft['course']->id, 'status' => 'draft']);
});

it('creates an isolated revision and preserves the public version and enrollment pin', function () {
    $draft = editorialDraft();
    $draft['course']->update(['status' => 'published']);
    $draft['version']->update([
        'published_at' => now(), 'workflow_status' => 'published', 'difficulty' => 'beginner',
        'estimated_minutes' => 45, 'learning_outcomes' => 'Membedakan kebutuhan dan keinginan.',
    ]);
    $enrollment = Enrollment::factory()->create(['course_id' => $draft['course']->id, 'course_version_id' => $draft['version']->id]);
    $this->actingAs($draft['author'])->post(editorialRoute('revision', $draft), ['version_id' => $draft['version']->id])->assertRedirect();
    $revision = $draft['course']->versions()->where('version', 2)->firstOrFail();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $revision->id, 'workflow_status' => 'draft', 'published_at' => null, 'reviewed_by' => null, 'estimated_minutes' => 45]);
    $this->assertDatabaseHas('academy_enrollments', ['id' => $enrollment->id, 'course_version_id' => $draft['version']->id]);
    expect($revision->modules->first()->id)->not->toBe($draft['module']->id);
    expect($revision->modules->first()->lessons->first()->body)->toBe('Isi privat yang dilindungi');
    $this->put(editorialRoute('update', $draft), [
        'version_id' => $revision->id, 'title' => 'Judul revisi tersembunyi', 'overview' => 'Revisi',
        'slug' => $draft['course']->slug, 'learning_outcomes' => 'Target belajar tersembunyi',
    ])->assertRedirect();
    $this->post(editorialRoute('modules.store', $draft), ['version_id' => $draft['version']->id, 'title' => 'Stale', 'position' => 2])->assertConflict();
    $this->post(editorialRoute('revision', $draft), ['version_id' => $revision->id])->assertConflict();
    $this->followingRedirects()->get(route('academy.courses.show', $draft['course']->slug))
        ->assertOk()->assertSeeText('Dasar Keuangan')->assertSeeText('45 min')->assertSeeText('Membedakan kebutuhan dan keinginan.')
        ->assertDontSeeText('Judul revisi tersembunyi')->assertDontSeeText('Target belajar tersembunyi');
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'title' => 'Dasar Keuangan']);
});

it('allows only administrators to assign active qualified and independent contributors', function () {
    $draft = editorialDraft();
    $payload = ['version_id' => $draft['version']->id, 'instructor_ids' => [$draft['author']->id], 'reviewer_ids' => [$draft['reviewer']->id]];
    $this->actingAs($draft['author'])->put(editorialRoute('assignments', $draft), $payload)->assertForbidden();
    $this->actingAs(editorialActor('admin'))->put(editorialRoute('assignments', $draft), $payload)->assertRedirect();
    $unqualified = editorialActor('finance');
    $this->put(editorialRoute('assignments', $draft), [...$payload, 'reviewer_ids' => [$unqualified->id]])->assertSessionHasErrors('reviewer_ids');
    $this->put(editorialRoute('assignments', $draft), [...$payload, 'reviewer_ids' => [$draft['author']->id]])->assertSessionHasErrors('reviewer_ids');
    $this->assertDatabaseHas('academy_course_reviewers', ['course_id' => $draft['course']->id, 'user_id' => $draft['reviewer']->id]);
});

it('escapes lesson text and review notes on the editorial page', function () {
    $draft = editorialDraft();
    $draft['lesson']->update(['title' => '<script>unsafeTitle()</script>', 'body' => '<script>unsafeBody()</script>']);
    $draft['version']->update(['review_note' => '<script>unsafeNote()</script>']);
    $this->actingAs($draft['author'])->get(editorialRoute('curriculum', $draft))->assertOk()->assertDontSee('<script>unsafeTitle()', false)->assertDontSee('<script>unsafeBody()', false)->assertDontSee('<script>unsafeNote()', false)->assertSee('&lt;script&gt;unsafeTitle()', false);
});

it('withdraws approved content for editing and requires a new review', function () {
    $draft = editorialDraft();
    $payload = ['version_id' => $draft['version']->id];
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'submit'])->assertRedirect();
    $this->actingAs($draft['reviewer'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'approve'])->assertRedirect();
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'withdraw', 'note' => 'Perbarui sumber bacaan.'])->assertRedirect();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'workflow_status' => 'draft', 'reviewed_by' => null]);
    $this->actingAs(editorialActor('admin'))->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'publish'])->assertConflict();
    $this->assertDatabaseHas('academy_course_workflow_events', ['action' => 'withdraw', 'note' => 'Perbarui sumber bacaan.']);
});

it('lets administrators inspect contributor choices and prevents editing archived courses', function () {
    $draft = editorialDraft();
    $admin = editorialActor('admin');
    $response = $this->actingAs($admin)->get(editorialRoute('curriculum', $draft))->assertOk()->assertSee('Save assignments')->assertSee($draft['reviewer']->name);
    if ($capturePath = getenv('ACADEMY_UI_CAPTURE_PATH')) {
        file_put_contents($capturePath, $response->getContent());
    }
    $draft['course']->update(['status' => 'archived']);
    $this->post(editorialRoute('modules.store', $draft), ['version_id' => $draft['version']->id, 'title' => 'Arsip', 'position' => 0])->assertConflict();
    $this->assertDatabaseCount('academy_course_modules', 1);
});

it('freezes assignments and policy while review is in progress', function () {
    $draft = editorialDraft();
    $payload = ['version_id' => $draft['version']->id];
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), [...$payload, 'action' => 'submit'])->assertRedirect();
    $this->put(editorialRoute('policy', $draft), [...$payload, 'type' => 'all_mandatory_lessons', 'certificate_policy' => 'manual_review'])->assertConflict();
    $this->actingAs(editorialActor('admin'))->put(editorialRoute('assignments', $draft), [...$payload, 'instructor_ids' => [$draft['author']->id], 'reviewer_ids' => [$draft['reviewer']->id]])->assertConflict();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'workflow_status' => 'in_review']);
});

it('saves explicit class policies and refuses incomplete or invented certificate rules', function () {
    $draft = editorialDraft();
    $payload = ['version_id' => $draft['version']->id];
    $this->actingAs($draft['author'])->put(editorialRoute('policy', $draft), [...$payload, 'type' => 'all_mandatory_lessons', 'certificate_policy' => 'manual_review'])->assertRedirect();
    expect($draft['version']->fresh()->completion_rules)->toBe(['type' => 'all_mandatory_lessons', 'certificate_policy' => 'manual_review']);
    $this->put(editorialRoute('policy', $draft), [...$payload, 'type' => 'all_mandatory_lessons', 'certificate_policy' => 'automatic'])->assertSessionHasErrors('certificate_policy');
});

it('publishes a reviewed revision without moving existing students to the new version', function () {
    $draft = editorialDraft();
    $admin = editorialActor('admin');
    $oldId = $draft['version']->id;
    $this->actingAs($draft['author'])->post(editorialRoute('transition', $draft), ['version_id' => $oldId, 'action' => 'submit'])->assertRedirect();
    $this->actingAs($draft['reviewer'])->post(editorialRoute('transition', $draft), ['version_id' => $oldId, 'action' => 'approve'])->assertRedirect();
    $this->actingAs($admin)->post(editorialRoute('transition', $draft), ['version_id' => $oldId, 'action' => 'publish'])->assertRedirect();
    $enrollment = Enrollment::factory()->create(['course_id' => $draft['course']->id, 'course_version_id' => $oldId]);
    $this->actingAs($draft['author'])->post(editorialRoute('revision', $draft), ['version_id' => $oldId])->assertRedirect();
    $new = $draft['course']->versions()->where('version', 2)->firstOrFail();
    $this->put(editorialRoute('update', $draft), ['version_id' => $new->id, 'title' => 'Keuangan versi baru', 'overview' => 'Panduan terbaru', 'slug' => $draft['course']->slug])->assertRedirect();
    $lesson = $new->modules->first()->lessons->first();
    $this->put(editorialRoute('lessons.update', $draft, [$lesson->course_module_id, $lesson->id]), ['version_id' => $new->id, 'title' => 'Preview terbaru', 'type' => 'reading', 'position' => 0, 'body' => 'Isi preview baru', 'mandatory' => 1, 'is_preview' => 1])->assertRedirect();
    $this->post(editorialRoute('transition', $draft), ['version_id' => $new->id, 'action' => 'submit'])->assertRedirect();
    $this->actingAs($draft['reviewer'])->post(editorialRoute('transition', $draft), ['version_id' => $new->id, 'action' => 'approve'])->assertRedirect();
    $this->actingAs($admin)->post(editorialRoute('transition', $draft), ['version_id' => $new->id, 'action' => 'publish'])->assertRedirect();
    $this->followingRedirects()->get(route('academy.courses.show', $draft['course']->slug))->assertOk()->assertSee('Keuangan versi baru')->assertSee('Isi preview baru')->assertDontSee('Isi privat yang dilindungi');
    $this->assertDatabaseHas('academy_enrollments', ['id' => $enrollment->id, 'course_version_id' => $oldId]);
    $this->assertDatabaseHas('academy_lessons', ['id' => $draft['lesson']->id, 'body' => 'Isi privat yang dilindungi', 'is_preview' => false]);
});
