<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\Certificate;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function participantReportUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes)->refresh();
    $user->roles()->attach(Role::where('slug', $role)->sole());

    return $user;
}

function participantReportAttempt(Enrollment $enrollment, Assessment $assessment, int $number, int $score, bool $passed = false, string $status = 'submitted'): void
{
    AssessmentAttempt::factory()->create([
        'enrollment_id' => $enrollment->id, 'assessment_id' => $assessment->id, 'attempt_number' => $number,
        'score_basis_points' => $score, 'status' => $status, 'passed' => $passed,
    ]);
}

it('reports scores and required progress for the pinned course version and protects the participant list and export', function (): void {
    $instructor = participantReportUser('instructor');
    $course = Course::factory()->create(['status' => 'published']);
    $course->instructors()->attach($instructor);
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'version' => 1, 'published_at' => now()]);
    $otherVersion = CourseVersion::factory()->create(['course_id' => $course->id, 'version' => 2, 'published_at' => now()]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $mandatory = Lesson::factory()->create(['course_module_id' => $module->id, 'mandatory' => true]);
    Lesson::factory()->create(['course_module_id' => $module->id, 'mandatory' => true, 'position' => 2]);
    $optional = Lesson::factory()->create(['course_module_id' => $module->id, 'mandatory' => false, 'position' => 3]);

    $student = participantReportUser('user', ['name' => 'Student Anggaran']);
    $enrollment = Enrollment::factory()->create([
        'user_id' => $student->id, 'course_id' => $course->id, 'course_version_id' => $version->id, 'status' => 'in_progress',
    ]);
    foreach ([$mandatory, $optional] as $lesson) {
        DB::table('academy_lesson_progress')->insert([
            'enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id, 'started_at' => now(), 'last_seen_at' => now(), 'completed_at' => now(),
        ]);
    }

    $pretest = Assessment::factory()->create(['course_version_id' => $version->id, 'kind' => Assessment::PRETEST]);
    $final = Assessment::factory()->create(['course_version_id' => $version->id, 'kind' => Assessment::FINAL, 'score_policy' => Assessment::LATEST]);
    $quiz = Assessment::factory()->create([
        'course_version_id' => $version->id, 'kind' => Assessment::MODULE, 'course_module_id' => $module->id, 'required_for_completion' => true,
    ]);
    $unrelatedAssessment = Assessment::factory()->create(['course_version_id' => $otherVersion->id, 'kind' => Assessment::FINAL]);
    participantReportAttempt($enrollment, $pretest, 1, 2000);
    participantReportAttempt($enrollment, $final, 1, 6500);
    participantReportAttempt($enrollment, $final, 2, 4000);
    participantReportAttempt($enrollment, $unrelatedAssessment, 1, 9999);
    participantReportAttempt($enrollment, $quiz, 1, 10000, true);

    $assignment = $version->practicalAssignment()->create(['title' => 'Praktik', 'instructions' => 'Buat anggaran.']);
    $assignment->submissions()->create(['enrollment_id' => $enrollment->id, 'revision' => 1, 'status' => 'changes_requested', 'score' => 30]);
    $assignment->submissions()->create(['enrollment_id' => $enrollment->id, 'revision' => 2, 'status' => 'submitted']);
    Certificate::factory()->create(['enrollment_id' => $enrollment->id, 'revoked_at' => now()]);
    $page = route('backend.academy.courses.participants.index', $course->public_id);
    $export = route('backend.academy.courses.participants.export', $course->public_id);

    $this->get($page)->assertRedirect(route('auth.login'));
    $this->actingAs($student)->get($page)->assertRedirect();
    $this->actingAs(participantReportUser('instructor'))->get($page)->assertNotFound();
    $this->get($export)->assertNotFound();
    $this->actingAs($instructor)->get($page)->assertOk()->assertSeeText('Student Anggaran')
        ->assertSeeText('1 / 2 lessons')->assertSeeText('1 / 1 quizzes')->assertSeeText('20.00%')
        ->assertSeeText('40.00%')->assertSeeText('20.00 pp')->assertSeeText('Submitted')->assertSeeText('Revoked')
        ->assertDontSeeText('99.99%')->assertDontSeeText('30 / 100')->assertDontSeeText($student->email);

    $final->update(['score_policy' => Assessment::BEST]);
    $this->get($page)->assertOk()->assertSeeText('65.00%')->assertSeeText('45.00 pp');
});

it('applies the same course filters to the page and CSV and escapes spreadsheet formulas in names', function (): void {
    $owner = participantReportUser('instructor');
    $course = Course::factory()->create(['created_by' => $owner->id]);
    $version = CourseVersion::factory()->create(['course_id' => $course->id]);
    $new = CourseVersion::factory()->create(['course_id' => $course->id, 'version' => 2]);
    $outside = CourseVersion::factory()->create();
    $learner = participantReportUser('user', ['name' => '=Budget Participant']);
    foreach ([
        [$learner, $version, 'completed', '2026-11-10 12:00:00'],
        [participantReportUser('user', ['name' => 'Budget Other Version']), $new, 'completed', '2026-11-10 12:00:00'],
        [participantReportUser('user', ['name' => 'Budget Other Status']), $version, 'active', '2026-11-10 12:00:00'],
        [participantReportUser('user', ['name' => 'Budget Outside Range']), $version, 'completed', '2026-11-11 00:00:00'],
    ] as [$student, $courseVersion, $status, $date]) {
        Enrollment::factory()->create([
            'course_id' => $course->id, 'course_version_id' => $courseVersion->id, 'user_id' => $student->id,
            'status' => $status, 'created_at' => $date,
        ]);
    }

    $params = ['publicId' => $course->public_id, 'q' => 'Budget', 'version' => $version->id, 'status' => 'completed', 'from' => '2026-11-10', 'to' => '2026-11-10'];
    $page = route('backend.academy.courses.participants.index', $params);
    $export = route('backend.academy.courses.participants.export', $params);
    $this->actingAs($owner)->get($page)->assertOk()->assertSeeText('1 enrollment')->assertSeeText('=Budget Participant')
        ->assertDontSeeText('Budget Other Version')->assertDontSeeText('Budget Other Status')->assertDontSeeText('Budget Outside Range');

    $response = $this->get($export)->assertOk()->assertDownload($course->slug.'-participants.csv');
    $content = $response->streamedContent();
    expect($content)->toContain("'=Budget Participant")->not->toContain($learner->email)
        ->not->toContain('Budget Other Version')->not->toContain('Budget Other Status')->not->toContain('Budget Outside Range');
    expect(substr_count(trim($content), "\n"))->toBe(1);
    $this->from($page)->get(route('backend.academy.courses.participants.export', array_replace($params, ['version' => $outside->id])))
        ->assertSessionHasErrors('version');
    $this->from($page)->get(route('backend.academy.courses.participants.index', array_replace($params, ['to' => '2026-11-09'])))
        ->assertSessionHasErrors('to');
});
