<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\AssessmentQuestion;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

function courseReviewStudent(array $attributes = []): User
{
    $learner = User::factory()->create($attributes);
    $learner->roles()->attach(Role::where('slug', 'user')->sole());

    return $learner->refresh();
}

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function completedReviewEnrollment(?User $learner = null): Enrollment
{
    $course = Course::factory()->create(['status' => 'published']);
    $version = CourseVersion::factory()->create([
        'course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published',
    ]);

    return Enrollment::factory()->create([
        'course_id' => $course->id, 'course_version_id' => $version->id,
        'user_id' => ($learner ?? courseReviewStudent())->id,
        'status' => 'completed', 'completed_at' => now(),
    ]);
}

it('requires the authenticated owner of a completed enrollment to review a course', function (): void {
    $enrollment = completedReviewEnrollment();
    $form = route('academy.course-reviews.show', $enrollment->id);
    $save = route('academy.course-reviews.save', $enrollment->id);
    $this->get($form)->assertRedirect(route('auth.login'));
    $this->actingAs(courseReviewStudent())->get($form)->assertNotFound();
    $this->put($save, ['rating' => 5])->assertNotFound();
    $this->actingAs($enrollment->user)->get($form)->assertOk()->assertSeeText('Review course');
    $enrollment->update(['status' => 'in_progress', 'completed_at' => null]);
    $this->put($save, ['rating' => 5])->assertForbidden();
    $this->assertDatabaseCount('academy_course_reviews', 0);
});

it('publishes anonymous ratings and shares comments only by choice', function (): void {
    $learner = courseReviewStudent(['name' => 'Private Student Name']);
    $enrollment = completedReviewEnrollment($learner);
    $save = route('academy.course-reviews.save', $enrollment->id);
    $catalog = route('academy.courses.show', $enrollment->course->slug);
    $this->actingAs($learner)->put($save, ['rating' => 6])->assertSessionHasErrors('rating');
    $this->put($save, ['rating' => 4, 'comment' => 'Private feedback'])->assertRedirect();
    $this->get($catalog)->assertOk()->assertSeeText('4.0 out of 5')->assertDontSeeText('Private feedback');
    $this->put($save, ['rating' => 5, 'comment' => 'Contoh anggaran <b>mudah dipahami</b>', 'share_comment' => 1])->assertRedirect();
    $this->assertDatabaseCount('academy_course_reviews', 1);
    $this->assertDatabaseHas('academy_course_reviews', ['course_id' => $enrollment->course_id, 'user_id' => $learner->id, 'rating' => 5]);
    auth()->logout();
    $this->get($catalog)->assertOk()->assertSeeText('5.0 out of 5')
        ->assertSee('&lt;b&gt;mudah dipahami&lt;/b&gt;', false)
        ->assertDontSee('<b>mudah dipahami</b>', false)
        ->assertDontSeeText($learner->email)->assertDontSeeText($learner->name);

    $this->actingAs($learner)->put($save, ['rating' => 5, 'comment' => 'Private again'])->assertRedirect();
    auth()->logout();
    $this->get($catalog)->assertOk()->assertDontSeeText('Private again')->assertDontSeeText('Contoh anggaran');
});

it('shows private review notes only to the authorized course team through the curriculum', function (): void {
    $enrollment = completedReviewEnrollment();
    $this->actingAs($enrollment->user)
        ->put(route('academy.course-reviews.save', $enrollment->id), ['rating' => 4, 'comment' => 'Private curriculum feedback'])
        ->assertRedirect();
    $instructor = User::factory()->create();
    $instructor->roles()->attach(Role::where('slug', 'instructor')->sole());
    $instructor->refresh();
    $url = route('backend.academy.courses.curriculum', $enrollment->course->public_id);
    $this->actingAs($instructor)->get($url)->assertNotFound();
    $enrollment->course->instructors()->attach($instructor);
    $this->get($url)->assertOk()->assertSeeText('Private curriculum feedback');
});

it('accepts any rating as the final completion step and applies the certificate policy afterward', function (string $policy): void {
    $author = User::factory()->create()->refresh();
    $author->roles()->attach(Role::where('slug', 'instructor')->sole());
    $reviewer = User::factory()->create()->refresh();
    $reviewer->roles()->attach(Role::where('slug', 'reviewer')->sole());
    $student = courseReviewStudent();
    $course = Course::factory()->create(['status' => 'published', 'created_by' => $author->id]);
    $course->reviewers()->attach($reviewer);
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'workflow_status' => 'draft']);
    $this->actingAs($author)->put(route('backend.academy.courses.policy', $course->public_id), [
        'version_id' => $version->id, 'type' => 'all_mandatory_lessons', 'certificate_policy' => $policy, 'review_required' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($version->refresh()->requiresCourseReview())->toBeTrue();
    $version->update(['workflow_status' => 'published', 'published_at' => now()]);

    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $lesson = Lesson::factory()->create([
        'course_module_id' => $module->id, 'type' => 'reading', 'body' => 'Contoh prioritas anggaran.', 'mandatory' => true,
    ]);
    $final = Assessment::factory()->create(['course_version_id' => $version->id]);
    $question = AssessmentQuestion::factory()->create(['assessment_id' => $final->id, 'correct_index' => 0]);
    $assignment = $version->practicalAssignment()->create(['title' => 'Anggaran', 'instructions' => 'Susun anggaran.', 'required' => true]);
    $enrollment = Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id, 'course_version_id' => $version->id]);
    CourseEntitlement::factory()->create(['user_id' => $student->id, 'course_id' => $course->id, 'starts_at' => now()]);
    $form = route('academy.course-reviews.show', $enrollment->id);
    $assessment = route('academy.assessment.show', $enrollment->id);
    $issue = route('backend.academy.courses.certificates.issue', [$course->public_id, $enrollment->id]);

    $this->actingAs($student)->get($form)->assertForbidden();
    $this->post(route('academy.learning.progress', [$enrollment->id, $lesson->id]), ['completed' => 1])->assertRedirect();
    $this->post(route('academy.assessment.start', $enrollment->id))->assertRedirect($assessment);
    $attempt = AssessmentAttempt::sole();
    $this->post(route('academy.assessment.submit', [$enrollment->id, $attempt->id]), ['answers' => [$question->id => 0]])->assertRedirect($assessment);
    $this->get($form)->assertForbidden();

    $this->post(route('academy.practical.submit', $enrollment->id), ['previous_revision' => 0, 'response' => 'Anggaran lengkap.'])->assertRedirect();
    $submission = $assignment->submissions()->sole();
    $this->actingAs($author)->post(route('backend.academy.practical.review', [$course->public_id, $submission->id]), ['outcome' => 'approved'])->assertRedirect();
    expect($enrollment->refresh()->status)->toBe('in_progress');
    $this->assertDatabaseCount('academy_certificates', 0);
    if ($policy === 'manual_review') {
        $this->actingAs($reviewer)->post($issue)->assertConflict();
    }

    $this->actingAs($student)->get($assessment)->assertOk()->assertSeeText('Submit course review to finish');
    $this->get(route('academy.learning.index'))->assertOk()->assertSeeText('Submit course review to finish');
    $this->get($form)->assertOk()->assertSeeText('Any rating counts.');
    $this->put(route('academy.course-reviews.save', $enrollment->id), ['rating' => 1])->assertRedirect($form);
    expect($enrollment->refresh()->status)->toBe('completed')->and($enrollment->completed_at)->not->toBeNull();
    if ($policy === 'manual_review') {
        $this->assertDatabaseCount('academy_certificates', 0);
        $this->actingAs($reviewer)->post($issue)->assertRedirect();
    }
    $this->assertDatabaseCount('academy_certificates', 1);
    $this->actingAs($student)->put(route('academy.course-reviews.save', $enrollment->id), ['rating' => 2])->assertRedirect($form);
    $this->assertDatabaseCount('academy_certificates', 1);
    $this->assertDatabaseCount('academy_course_reviews', 1);
})->with(['after_assessment', 'manual_review']);

it('shows rating aggregates in the catalog and limits the full feedback report to the course team', function (): void {
    $private = completedReviewEnrollment(courseReviewStudent(['name' => 'Private report identity']));
    $public = Enrollment::factory()->create([
        'course_id' => $private->course_id, 'course_version_id' => $private->course_version_id,
        'user_id' => courseReviewStudent()->id, 'status' => 'completed', 'completed_at' => now(),
    ]);
    foreach ([[$private, 1, 'Private report comment', 0], [$public, 4, 'Participated in the budgeting exercise', 1]] as [$enrollment, $rating, $comment, $share]) {
        $this->actingAs($enrollment->user)->put(route('academy.course-reviews.save', $enrollment->id), [
            'rating' => $rating, 'comment' => $comment, 'share_comment' => $share,
        ])->assertRedirect();
    }

    $report = route('backend.academy.courses.feedback', $private->course->public_id);
    $this->get(route('academy.courses.index'))->assertOk()->assertSeeText('2.5 out of 5')->assertSeeText('2 ratings')
        ->assertDontSeeText('Private report comment');
    $instructor = User::factory()->create()->refresh();
    $instructor->roles()->attach(Role::where('slug', 'instructor')->sole());
    $this->actingAs($instructor)->get($report)->assertNotFound();

    $private->course->instructors()->attach($instructor);
    $this->get($report.'?rating=1')->assertOk()->assertSeeText('2.5 out of 5')->assertSeeText('Private report comment')
        ->assertDontSeeText('Participated in the budgeting exercise')->assertDontSeeText('Private report identity');
    $this->get($report.'?rating=4')->assertOk()->assertSeeText('Participated in the budgeting exercise')
        ->assertDontSeeText('Private report comment');
});
