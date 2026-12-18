<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\AssessmentQuestion;
use SynApps\Modules\Academy\Models\Certificate;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Commerce\Models\Offer;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

it('lets a student discover a free course and earn a verifiable certificate', function (): void {
    (new AcademyRolesSeeder)->run();
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', 'user')->firstOrFail());
    $user->refresh();
    $course = Course::factory()->create(['status' => 'published']);
    $version = CourseVersion::factory()->create([
        'course_id' => $course->id, 'title' => 'Anggaran Bulanan', 'published_at' => now(), 'workflow_status' => 'published',
        'completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => 'after_assessment'],
    ]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $lesson = Lesson::factory()->create([
        'course_module_id' => $module->id, 'type' => 'reading', 'body' => 'Pisahkan pengeluaran rutin.', 'mandatory' => true,
    ]);
    $assessment = Assessment::factory()->create(['course_version_id' => $version->id]);
    $question = AssessmentQuestion::factory()->create(['assessment_id' => $assessment->id, 'correct_index' => 1]);
    Offer::create(['course_id' => $course->id, 'is_published' => true, 'amount_minor' => 0]);

    $this->followingRedirects()->get(route('home.landing'))->assertOk();
    $this->get(route('academy.courses.index'))->assertOk()->assertSeeText($version->title);
    $this->actingAs($user)->post(route('commerce.checkout.store', ['course', $course->slug]))->assertRedirect();
    $this->post(route('academy.learning.start', $course->slug))->assertRedirect();
    $enrollment = Enrollment::sole();
    $this->get(route('academy.learning.player', [$enrollment->id, $lesson->id]))
        ->assertOk()->assertSeeText($lesson->body);
    $this->post(route('academy.learning.progress', [$enrollment->id, $lesson->id]), ['completed' => 1])->assertRedirect();

    $this->post(route('academy.assessment.start', $enrollment->id))->assertRedirect();
    $attempt = AssessmentAttempt::sole();
    $this->post(route('academy.assessment.submit', [$enrollment->id, $attempt->id]), ['answers' => [$question->id => 1]])->assertRedirect();
    expect($enrollment->refresh()->status)->toBe('completed');

    $certificate = Certificate::sole();
    $this->get(route('academy.certificates.index'))->assertOk()->assertSeeText($version->title);
    auth()->logout();
    $this->followingRedirects()->get(route('academy.certificates.verify', $certificate->verification_token))
        ->assertOk()->assertSeeText($certificate->number)->assertDontSeeText($user->email);
});
