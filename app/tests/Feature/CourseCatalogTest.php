<?php

declare(strict_types=1);

use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Models\LearningPathVersion;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;

it('renders an honest empty public catalogue', function () {
    $this->followingRedirects()->get(route('academy.courses.index'))->assertOk()->assertSee('No courses yet');
});

it('shows the latest released version and excludes drafts future releases and archived classes', function () {
    $this->freezeTime();
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create(['course_id' => $course->id, 'version' => 1, 'title' => 'Judul lama', 'published_at' => now()->subDay()]);
    CourseVersion::factory()->create(['course_id' => $course->id, 'version' => 2, 'title' => 'Anggaran keluarga', 'published_at' => now()]);
    CourseVersion::factory()->create(['course_id' => $course->id, 'version' => 3, 'title' => 'Belum dirilis', 'published_at' => now()->addDay()]);
    CourseVersion::factory()->create(['course_id' => $course->id, 'version' => 4, 'title' => 'Draft revisi']);
    $draft = Course::factory()->create();
    CourseVersion::factory()->create(['course_id' => $draft->id, 'title' => 'Draft tersembunyi', 'published_at' => now()]);
    $archived = Course::factory()->create(['status' => 'archived']);
    CourseVersion::factory()->create(['course_id' => $archived->id, 'title' => 'Kelas arsip', 'published_at' => now()]);

    $this->followingRedirects()->get(route('academy.courses.index'))->assertOk()->assertSee('Anggaran keluarga')->assertDontSee('Judul lama')->assertDontSee('Belum dirilis')->assertDontSee('Draft revisi')->assertDontSee('Draft tersembunyi')->assertDontSee('Kelas arsip');
    $this->get(route('academy.courses.show', $course->slug))->assertOk()->assertSee('Anggaran keluarga')->assertDontSee('Belum dirilis');
    $this->get(route('academy.courses.show', $draft->slug))->assertNotFound();
    $this->get(route('academy.courses.show', $archived->slug))->assertNotFound();
});

it('renders only reading previews without exposing protected bodies configurations or draft versions', function () {
    $course = Course::factory()->create(['status' => 'published']);
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now()]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    Lesson::factory()->create(['course_module_id' => $module->id, 'title' => 'Materi gratis', 'type' => 'reading', 'is_preview' => true, 'body' => '<script>previewUnsafe()</script>', 'config' => ['private_url' => 'private-config-token']]);
    Lesson::factory()->create(['course_module_id' => $module->id, 'title' => 'Materi berbayar', 'type' => 'reading', 'is_preview' => false, 'body' => 'protected-body-token']);
    Lesson::factory()->create(['course_module_id' => $module->id, 'title' => 'Video', 'type' => 'video', 'is_preview' => true, 'body' => 'private-video-token']);

    $this->followingRedirects()->get(route('academy.courses.show', $course->slug))->assertOk()->assertSee('Materi berbayar')->assertSee('&lt;script&gt;previewUnsafe()', false)->assertDontSee('<script>previewUnsafe()', false)->assertDontSee('protected-body-token')->assertDontSee('private-config-token')->assertDontSee('private-video-token');
});

it('opens only public reading lessons on the latest released version of the requested course', function () {
    $course = Course::factory()->create(['status' => 'published']);
    $release = CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now(), 'version' => 2]);
    $mod = CourseModule::factory()->create(['course_version_id' => $release->id]);
    $preview = Lesson::factory()->create(['course_module_id' => $mod->id, 'type' => 'reading', 'is_preview' => true, 'body' => 'Susun anggaran keluarga sesuai pemasukan bulanan.']);
    $private = Lesson::factory()->create(['course_module_id' => $mod->id, 'type' => 'reading', 'is_preview' => false]);
    $video = Lesson::factory()->create(['course_module_id' => $mod->id, 'type' => 'video', 'is_preview' => true]);
    $older = CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now()->subDay(), 'version' => 1]);
    $draft = CourseVersion::factory()->create(['course_id' => $course->id, 'version' => 3]);
    $other = CourseVersion::factory()->create(['published_at' => now()]);

    app()->setLocale('id');
    $this->followingRedirects()->get(route('academy.courses.preview', [$course->slug, $preview->id]))
        ->assertOk()->assertSeeText('Back to course')->assertSeeText('Susun anggaran keluarga sesuai pemasukan bulanan.');

    foreach ([$older, $draft, $other] as $version) {
        $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
        $lesson = Lesson::factory()->create(['course_module_id' => $module->id, 'type' => 'reading', 'is_preview' => true]);
        $this->get(route('academy.courses.preview', [$course->slug, $lesson->id]))->assertNotFound();
    }

    foreach ([$private, $video] as $lesson) {
        $this->get(route('academy.courses.preview', [$course->slug, $lesson->id]))->assertNotFound();
    }
});

it('lists released learning paths and plans without exposing draft records', function () {
    $path = LearningPath::factory()->create(['status' => 'published']);
    $release = LearningPathVersion::factory()->create(['learning_path_id' => $path->id, 'version' => 1, 'published_at' => now(), 'title' => 'Published path example']);
    LearningPathVersion::factory()->create(['learning_path_id' => $path->id, 'version' => 2, 'title' => 'Hidden path draft']);
    $course = Course::factory()->create(['status' => 'published']);
    $public = CourseVersion::factory()->create(['course_id' => $course->id, 'title' => 'Published path course', 'published_at' => now()]);
    $draft = CourseVersion::factory()->create(['course_id' => $course->id, 'version' => 2, 'title' => 'Hidden path course']);
    $release->courses()->attach([$public->id => ['position' => 1], $draft->id => ['position' => 2]]);
    SubscriptionPlan::factory()->create(['status' => 'published', 'name' => 'Published plan example']);
    SubscriptionPlan::factory()->create(['name' => 'Hidden plan draft']);

    $this->followingRedirects()->get(route('academy.paths.index'))->assertOk()
        ->assertSeeText('Published path example')->assertSeeText('Published path course')
        ->assertDontSeeText('Hidden path draft')->assertDontSeeText('Hidden path course');
    $this->followingRedirects()->get(route('academy.plans.index'))->assertOk()
        ->assertSeeText('Published plan example')->assertDontSeeText('Hidden plan draft');
});

it('searches current published titles and provides a no result state', function () {
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create(['course_id' => $course->id, 'title' => 'Anggaran keluarga', 'published_at' => now()]);

    $this->followingRedirects()->get(route('academy.courses.index', ['q' => 'Anggaran']))->assertOk()->assertSee('Anggaran keluarga');
    $this->get(route('academy.courses.index', ['q' => 'Investasi']))->assertOk()->assertSee('No matching courses')->assertDontSee('Anggaran keluarga');
});
