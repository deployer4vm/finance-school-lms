<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function assignmentActor(string $role = 'user'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

it('tracks revisions privately and requires approval before the course completes', function (): void {
    Storage::fake('local');
    $instructor = assignmentActor('instructor');
    $unassigned = assignmentActor('instructor');
    $learner = assignmentActor();
    $course = Course::factory()->create(['status' => 'published', 'created_by' => $instructor->id]);
    $course->instructors()->attach($instructor->id);
    $version = CourseVersion::factory()->create([
        'course_id' => $course->id, 'workflow_status' => 'draft', 'published_at' => null,
        'completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => 'none'],
    ]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $lesson = Lesson::factory()->create(['course_module_id' => $module->id, 'type' => 'reading', 'body' => 'Pencatatan arus kas mingguan.', 'mandatory' => true]);
    $setup = route('backend.academy.practical.save', $course->public_id);
    $definition = ['version_id' => $version->id, 'enabled' => 1, 'title' => 'Latihan arus kas', 'instructions' => 'Susun laporan mingguan.', 'required' => 1];
    $this->actingAs($instructor)->put($setup, $definition)->assertSessionHasNoErrors()->assertRedirect();

    $version->update(['workflow_status' => 'published', 'published_at' => now()]);
    $this->put($setup, $definition)->assertConflict();

    $enrollment = Enrollment::factory()->create([
        'user_id' => $learner->id, 'course_id' => $course->id, 'course_version_id' => $version->id, 'status' => 'active',
    ]);
    CourseEntitlement::factory()->create([
        'user_id' => $learner->id, 'course_id' => $course->id, 'starts_at' => now(),
    ]);

    $assignmentPage = route('academy.practical.show', $enrollment->id);
    $submit = route('academy.practical.submit', $enrollment->id);
    $this->actingAs($learner)->get($assignmentPage)->assertOk()->assertSeeText('Latihan arus kas');
    $this->post(route('academy.learning.progress', [$enrollment->id, $lesson->id]), ['completed' => 1])->assertRedirect();
    expect($enrollment->refresh()->status)->toBe('in_progress');

    $this->post($submit, ['attachment' => UploadedFile::fake()->create('budget.pdf', 8, 'application/pdf'), 'previous_revision' => 0])->assertRedirect($assignmentPage);
    $assignment = $version->practicalAssignment()->sole();
    $first = $assignment->submissions()->sole();
    Storage::disk('local')->assertExists($first->file_path);
    $learnerDownload = route('academy.practical.download', [$enrollment->id, $first->id]);
    $adminDownload = route('backend.academy.practical.download', [$course->public_id, $first->id]);
    $this->get($learnerDownload)->assertDownload('assignment-1.pdf');
    $this->actingAs(assignmentActor())->get($learnerDownload)->assertNotFound();
    $this->actingAs($unassigned)->get($adminDownload)->assertNotFound();
    $this->actingAs($instructor)->get($adminDownload)->assertDownload('assignment-1.pdf');

    $review = fn ($item) => route('backend.academy.practical.review', [$course->public_id, $item->id]);
    $this->post($review($first), ['outcome' => 'changes_requested', 'feedback' => 'Lengkapi saldo awal.'])->assertRedirect();
    $this->actingAs($learner)->get($assignmentPage)->assertOk()->assertSeeText('Lengkapi saldo awal.');
    $this->post($submit, ['response' => 'Saldo awal 100.000.', 'previous_revision' => 0])->assertConflict();
    $this->post($submit, ['response' => 'Saldo awal 100.000.', 'previous_revision' => 1])->assertRedirect($assignmentPage);

    $second = $assignment->submissions()->latest('revision')->firstOrFail();
    $this->actingAs($instructor)->get(route('backend.academy.practical.show', $course->public_id))->assertOk()->assertSeeText('Saldo awal 100.000.');
    $this->post($review($first), ['outcome' => 'approved'])->assertConflict();
    $this->post($review($second), ['outcome' => 'approved'])->assertRedirect();
    expect($enrollment->refresh()->status)->toBe('completed')
        ->and($second->refresh()->reviewer_id)->toBe($instructor->id)
        ->and($first->refresh()->status)->toBe('changes_requested');
});

it('records rubric grades for each revision, enforces the minimum score, and notifies only the learner', function (): void {
    config(['synapps.apps.notifications.enabled' => true]);
    $author = assignmentActor('instructor');
    $learner = assignmentActor();
    $other = assignmentActor();
    $course = Course::factory()->create(['status' => 'published', 'created_by' => $author->id]);
    $version = CourseVersion::factory()->create([
        'course_id' => $course->id, 'workflow_status' => 'draft', 'published_at' => null,
        'completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => 'none'],
    ]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $lesson = Lesson::factory()->create([
        'course_module_id' => $module->id, 'type' => 'reading', 'body' => 'Catat pengeluaran keluarga.', 'mandatory' => true,
    ]);
    $setup = route('backend.academy.practical.save', $course->public_id);
    $editor = route('backend.academy.practical.show', $course->public_id);
    $settings = ['version_id' => $version->id, 'enabled' => 1, 'title' => 'Anggaran keluarga', 'instructions' => 'Rinci pengeluaran.', 'required' => 1, 'minimum_score' => 75];
    $rubric = [['label' => 'Kelengkapan', 'max_points' => 10], ['label' => 'Analisis', 'max_points' => 30]];

    $this->actingAs($author)->from($editor)->put($setup, $settings + ['rubric' => [['label' => 'Belum lengkap']]])
        ->assertSessionHasErrors('rubric.0');
    $this->put($setup, $settings + ['rubric' => [$rubric[0], ['label' => 'KELENGKAPAN', 'max_points' => 5]]])
        ->assertSessionHasErrors('rubric.1.label');
    $this->put($setup, $settings + ['rubric' => $rubric])->assertRedirect($editor)->assertSessionHasNoErrors();
    $version->update(['workflow_status' => 'published', 'published_at' => now()]);

    $enrollment = Enrollment::factory()->create(['user_id' => $learner->id, 'course_id' => $course->id, 'course_version_id' => $version->id]);
    CourseEntitlement::factory()->create(['user_id' => $learner->id, 'course_id' => $course->id, 'starts_at' => now()]);
    $show = route('academy.practical.show', $enrollment->id);
    $submit = route('academy.practical.submit', $enrollment->id);
    $this->actingAs($learner)->get($show)->assertOk()->assertSeeText('Grading rubric')->assertSeeText('Analisis');
    $this->post(route('academy.learning.progress', [$enrollment->id, $lesson->id]), ['completed' => 1])->assertRedirect();
    $this->post($submit, ['previous_revision' => 0, 'response' => 'Anggaran pertama'])->assertRedirect($show);
    $assignment = $version->practicalAssignment()->sole();
    $first = $assignment->submissions()->sole();
    $review = fn ($submission) => route('backend.academy.practical.review', [$course->public_id, $submission->id]);

    $this->actingAs($author)->get($editor.'?status=submitted')->assertOk()->assertSeeText('Rubric points');
    $this->from($editor)->post($review($first), ['outcome' => 'approved', 'rubric_scores' => [10, 31]])
        ->assertSessionHasErrors('rubric_scores.1');
    $this->post($review($first), ['outcome' => 'approved', 'rubric_scores' => [0 => 10, 5 => 20]])
        ->assertSessionHasErrors('rubric_scores');
    $this->post($review($first), ['outcome' => 'approved', 'rubric_scores' => [10, 19]])
        ->assertSessionHasErrors('score');
    expect($first->refresh()->status)->toBe('submitted')->and($learner->notifications()->count())->toBe(0);
    $this->post($review($first), [
        'outcome' => 'changes_requested', 'rubric_scores' => [0, 19], 'feedback' => 'Tambahkan kategori kebutuhan pokok.',
    ])->assertRedirect($editor);

    $this->actingAs($other)->get($show)->assertNotFound();
    $this->actingAs($learner)->get($show)->assertOk()->assertSeeText('Score 47 / 100')
        ->assertSeeText('0 / 10 points')->assertSeeText('Tambahkan kategori kebutuhan pokok.');
    $this->get(route('academy.learning.index'))->assertOk()->assertSeeText('Assignment changes requested');
    $this->post($submit, ['previous_revision' => 1, 'response' => 'Anggaran perbaikan'])->assertRedirect($show);
    $second = $assignment->submissions()->latest('revision')->firstOrFail();

    $this->actingAs($author)->post($review($second), ['outcome' => 'approved', 'rubric_scores' => [10, 20]])->assertRedirect($editor);
    expect($enrollment->refresh()->status)->toBe('completed')
        ->and($first->fresh()->score)->toBe(47)->and($second->fresh()->score)->toBe(75)
        ->and($second->fresh()->grading_details[1])->toBe(['label' => 'Analisis', 'max_points' => 30, 'earned_points' => 20])
        ->and($learner->notifications()->get()->pluck('data.title')->all())->toEqualCanonicalizing([
            'Assignment changes requested', 'Assignment approved', 'Course completed',
        ])
        ->and($other->notifications()->count())->toBe(0);
    $this->get($editor.'?status=submitted')->assertOk()->assertSeeText('No submissions match this status.');
    $this->actingAs($learner)->get($show)->assertOk()->assertSeeText('Score 75 / 100')->assertSeeText('Score 47 / 100');

    $this->actingAs($author)->post(route('backend.academy.courses.revision', $course->public_id), ['version_id' => $version->id])->assertRedirect();
    $draft = $course->latestVersion()->sole();
    expect($draft->practicalAssignment->minimum_score)->toBe(75)->and($draft->practicalAssignment->rubric)->toBe($rubric);
    expect($draft->practicalAssignment->submissions()->count())->toBe(0);
});

it('supports numeric scores without a rubric and accepts zero as a graded result', function (): void {
    $author = assignmentActor('instructor');
    $learner = assignmentActor();
    $course = Course::factory()->create(['status' => 'published', 'created_by' => $author->id]);
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'workflow_status' => 'published', 'published_at' => now()]);
    $assignment = $version->practicalAssignment()->create(['title' => 'Praktik', 'instructions' => 'Jelaskan hasilnya.', 'minimum_score' => 0]);
    $enrollment = Enrollment::factory()->create(['user_id' => $learner->id, 'course_id' => $course->id, 'course_version_id' => $version->id]);
    $submission = $assignment->submissions()->create(['enrollment_id' => $enrollment->id, 'revision' => 1, 'status' => 'submitted']);
    $review = route('backend.academy.practical.review', [$course->public_id, $submission->id]);

    $this->actingAs($author)->post($review, ['outcome' => 'approved'])->assertSessionHasErrors('score');
    $this->post($review, ['outcome' => 'approved', 'score' => 0])->assertRedirect();
    expect($submission->refresh()->score)->toBe(0)->and($submission->status)->toBe('approved');
});
