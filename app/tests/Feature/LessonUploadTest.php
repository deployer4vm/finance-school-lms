<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Services\CourseEditorialWorkflow;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

function uploadDraft(string $type = 'video'): array
{
    (new AcademyRolesSeeder)->run();
    $author = User::factory()->create()->refresh();
    $author->roles()->attach(Role::where('slug', 'instructor')->firstOrFail());
    $course = Course::factory()->create(['created_by' => $author->id]);
    $version = CourseVersion::factory()->create(['course_id' => $course->id])->refresh();
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $lesson = Lesson::factory()->create(['course_module_id' => $module->id, 'type' => $type, 'is_preview' => false]);
    $url = route('backend.academy.courses.lessons.upload', [$course->public_id, $module->id, $lesson->id]);

    return compact('author', 'course', 'version', 'module', 'lesson', 'url');
}

it('uploads a type matched file privately and exposes no raw storage path in the catalogue', function (string $type, string $name, string $mime) {
    Storage::fake('local');
    Storage::fake('public');
    $draft = uploadDraft($type);
    $this->actingAs($draft['author'])->post($draft['url'], ['version_id' => $draft['version']->id, 'material' => UploadedFile::fake()->create($name, 20, $mime), 'path' => '../public/unsafe'])->assertRedirect();
    $asset = $draft['lesson']->fresh()->asset;
    expect($asset->mime_type)->toBe($mime);
    expect($asset->created_by)->toBe($draft['author']->id);
    Storage::disk('local')->assertExists($asset->path);
    Storage::disk('public')->assertMissing($asset->path);
    $this->get(route('backend.academy.courses.curriculum', $draft['course']->public_id))->assertOk()->assertSeeText('Replace lesson file');
    $this->assertDatabaseHas('academy_lessons', ['id' => $draft['lesson']->id, 'asset_id' => $asset->id]);
    $draft['course']->update(['status' => 'published']);
    $draft['version']->update(['published_at' => now(), 'workflow_status' => 'published']);
    $this->followingRedirects()->get(route('academy.courses.show', $draft['course']->slug))->assertOk()->assertDontSee($asset->path)->assertDontSee($name);
    $this->get('/storage/'.$asset->path)->assertForbidden();
})->with([
    'video' => ['video', 'video.mp4', 'video/mp4'],
    'audio' => ['audio', 'audio.mp3', 'audio/mpeg'],
    'document' => ['document', 'materi.pdf', 'application/pdf'],
]);

it('refuses uploads from guests and other instructors', function () {
    Storage::fake('local');
    $draft = uploadDraft();
    $this->post($draft['url'], ['version_id' => $draft['version']->id])->assertRedirect(route('auth.login'));
    $outsider = User::factory()->create()->refresh();
    $outsider->roles()->attach(Role::where('slug', 'instructor')->firstOrFail());
    $this->actingAs($outsider)->post($draft['url'], ['version_id' => $draft['version']->id])->assertNotFound();
    $this->assertDatabaseCount('academy_lesson_assets', 0);
});

it('rejects wrong MIME types misleading extensions and oversized files', function (string $name, string $mime, int $size) {
    Storage::fake('local');
    $draft = uploadDraft();
    $this->actingAs($draft['author'])->post($draft['url'], ['version_id' => $draft['version']->id, 'material' => UploadedFile::fake()->create($name, $size, $mime)])->assertSessionHasErrors('material');
    $this->assertDatabaseCount('academy_lesson_assets', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with([
    'html disguised as video' => ['unsafe.mp4', 'text/html', 10],
    'mismatched extension' => ['unsafe.html', 'video/mp4', 10],
    'pdf on video lesson' => ['materi.pdf', 'application/pdf', 10],
    'size limit' => ['large.mp4', 'video/mp4', 102401],
]);

it('rejects cross course targets stale versions and uploads to locked lessons', function () {
    Storage::fake('local');
    $draft = uploadDraft();
    $other = uploadDraft();
    $target = route('backend.academy.courses.lessons.upload', [$draft['course']->public_id, $other['module']->id, $other['lesson']->id]);
    $this->actingAs($draft['author'])->post($target, ['version_id' => $draft['version']->id])->assertNotFound();
    $this->post($draft['url'], ['version_id' => $other['version']->id])->assertConflict();
    $draft['version']->update(['workflow_status' => 'in_review']);
    $this->post($draft['url'], ['version_id' => $draft['version']->id])->assertConflict();
    $this->assertDatabaseCount('academy_lesson_assets', 0);
});

it('replaces a revision file without deleting or changing the published asset', function () {
    Storage::fake('local');
    $draft = uploadDraft();
    $this->actingAs($draft['author'])->post($draft['url'], ['version_id' => $draft['version']->id, 'material' => UploadedFile::fake()->create('awal.mp4', 20, 'video/mp4')])->assertRedirect();
    $originalAsset = $draft['lesson']->fresh()->asset;
    $draft['version']->update(['published_at' => now(), 'workflow_status' => 'published']);
    $draft['course']->update(['status' => 'published']);
    $new = app(CourseEditorialWorkflow::class)->revision($draft['course'], $draft['version'], $draft['author']);
    $copy = $new->modules->first()->lessons->first();
    expect($copy->asset_id)->toBe($originalAsset->id);
    $this->post(route('backend.academy.courses.lessons.upload', [$draft['course']->public_id, $copy->course_module_id, $copy->id]), ['version_id' => $new->id, 'material' => UploadedFile::fake()->create('baru.mp4', 20, 'video/mp4')])->assertRedirect();
    expect($copy->fresh()->asset_id)->not->toBe($originalAsset->id);
    $this->assertDatabaseHas('academy_lessons', ['id' => $draft['lesson']->id, 'asset_id' => $originalAsset->id]);
    Storage::disk('local')->assertExists($originalAsset->path);
});

it('lets assigned reviewers inspect files while unrelated reviewers receive no access', function () {
    Storage::fake('local');
    $draft = uploadDraft();
    $this->actingAs($draft['author'])->post($draft['url'], ['version_id' => $draft['version']->id, 'material' => UploadedFile::fake()->create('materi.mp4', 20, 'video/mp4')])->assertRedirect();
    $reviewer = User::factory()->create()->refresh();
    $reviewer->roles()->attach(Role::where('slug', 'reviewer')->firstOrFail());
    $url = route('backend.academy.courses.lessons.media', [$draft['course']->public_id, $draft['module']->id, $draft['lesson']->id]);
    $this->actingAs($reviewer)->get($url)->assertNotFound();
    $draft['course']->reviewers()->attach($reviewer);
    $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('preserves an uploaded asset when editing metadata and detaches it when switching to reading', function () {
    Storage::fake('local');
    $draft = uploadDraft();
    $this->actingAs($draft['author'])->post($draft['url'], ['version_id' => $draft['version']->id, 'material' => UploadedFile::fake()->create('awal.mp4', 20, 'video/mp4')])->assertRedirect();
    $asset = $draft['lesson']->fresh()->asset;
    $url = route('backend.academy.courses.lessons.update', [$draft['course']->public_id, $draft['module']->id, $draft['lesson']->id]);
    $payload = ['version_id' => $draft['version']->id, 'title' => 'Video diperbarui', 'type' => 'video', 'position' => 1, 'mandatory' => 1, 'is_preview' => 0, 'media_source' => 'upload', 'asset_id' => 999];
    $this->put($url, $payload)->assertRedirect();
    $this->assertDatabaseHas('academy_lessons', ['id' => $draft['lesson']->id, 'asset_id' => $asset->id]);
    $this->put($url, [...$payload, 'type' => 'reading', 'body' => 'Bacaan baru'])->assertRedirect();
    $this->assertDatabaseHas('academy_lessons', ['id' => $draft['lesson']->id, 'asset_id' => null]);
    Storage::disk('local')->assertExists($asset->path);
});

it('requires an uploaded private media file before submission for review', function () {
    Storage::fake('local');
    $draft = uploadDraft();
    $draft['course']->instructors()->attach($draft['author']);
    $reviewer = User::factory()->create()->refresh();
    $reviewer->roles()->attach(Role::where('slug', 'reviewer')->firstOrFail());
    $draft['course']->reviewers()->attach($reviewer);
    $draft['version']->update(['overview' => 'Materi video', 'completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => 'none']]);
    $draft['lesson']->update(['mandatory' => true, 'config' => ['source_url' => 'https://media.example.test/ref.mp4']]);
    $url = route('backend.academy.courses.transition', $draft['course']->public_id);
    $payload = ['version_id' => $draft['version']->id, 'action' => 'submit'];
    $this->actingAs($draft['author'])->post($url, $payload)->assertSessionHasErrors('readiness');
    $this->post($draft['url'], ['version_id' => $draft['version']->id, 'material' => UploadedFile::fake()->create('materi.mp4', 20, 'video/mp4')])->assertRedirect();
    $this->post($url, $payload)->assertRedirect();
    $this->assertDatabaseHas('academy_course_versions', ['id' => $draft['version']->id, 'workflow_status' => 'in_review']);
});
