<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\Assessment;
use SynApps\Modules\Academy\Models\AssessmentAttempt;
use SynApps\Modules\Academy\Models\AssessmentQuestion;
use SynApps\Modules\Academy\Models\Certificate;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Models\QuestionBankItem;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

function examActor(string $role): User
{
    (new AcademyRolesSeeder)->run();
    $user = User::factory()->create()->refresh();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user;
}

function examFixture(string $policy = 'after_assessment', bool $completedMaterials = true): array
{
    $student = examActor('user');
    $author = examActor('instructor');
    $reviewer = examActor('reviewer');
    $course = Course::factory()->create(['status' => 'published', 'created_by' => $author->id]);
    $course->instructors()->attach($author);
    $course->reviewers()->attach($reviewer);
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published', 'title' => 'Keuangan Keluarga', 'overview' => 'Menyusun anggaran.', 'completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => $policy]]);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $lesson = Lesson::factory()->create(['course_module_id' => $module->id, 'type' => 'reading', 'body' => 'Materi anggaran', 'mandatory' => true]);
    $enrollment = Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id, 'course_version_id' => $version->id]);
    $grant = CourseEntitlement::factory()->create(['user_id' => $student->id, 'course_id' => $course->id, 'source_kind' => 'manual', 'starts_at' => now()->subDay(), 'subscription_id' => null]);
    $assessment = Assessment::factory()->create(['course_version_id' => $version->id, 'passing_percentage' => 75]);
    $q1 = AssessmentQuestion::factory()->create(['assessment_id' => $assessment->id, 'prompt' => 'Tujuan anggaran?', 'correct_index' => 0, 'position' => 0]);
    $q2 = AssessmentQuestion::factory()->create(['assessment_id' => $assessment->id, 'prompt' => 'Pilih pengeluaran wajib.', 'choices' => ['Hiburan', 'Hadiah', 'Kebutuhan pokok', 'Liburan'], 'correct_index' => 2, 'position' => 1]);
    if ($completedMaterials) {
        DB::table('academy_lesson_progress')->insert(['enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id, 'started_at' => now(), 'last_seen_at' => now(), 'completed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }

    return compact('student', 'author', 'reviewer', 'course', 'version', 'module', 'lesson', 'enrollment', 'grant', 'assessment', 'q1', 'q2');
}

function beginExam($test, array $fixture): AssessmentAttempt
{
    $test->actingAs($fixture['student'])->post(route('academy.assessment.start', $fixture['enrollment']->id))->assertRedirect();

    return AssessmentAttempt::where('enrollment_id', $fixture['enrollment']->id)->orderByDesc('id')->firstOrFail();
}

function submitExam($test, array $fixture, AssessmentAttempt $attempt, bool $pass = true)
{
    return $test->post(route('academy.assessment.submit', [$fixture['enrollment']->id, $attempt->id]), ['answers' => [$fixture['q1']->id => $pass ? 0 : 1, $fixture['q2']->id => 2], 'passed' => true, 'score_basis_points' => 10000]);
}

it('records one diagnostic pretest before lessons without completing the course or qualifying for a certificate', function (): void {
    $f = examFixture(completedMaterials: false);
    $enrollment = $f['enrollment'];
    $pretest = $f['version']->assessments()->create([
        'kind' => Assessment::PRETEST, 'title' => 'Pretest Anggaran', 'passing_percentage' => 1,
        'max_attempts' => 1, 'cooldown_minutes' => 0, 'time_limit_minutes' => null, 'score_policy' => 'best',
    ]);
    $question = AssessmentQuestion::factory()->create([
        'assessment_id' => $pretest->id, 'prompt' => 'Berapa saldo awal?', 'correct_index' => 0, 'position' => 1,
    ]);
    $start = route('academy.pretest.start', $enrollment->id);
    $show = route('academy.pretest.show', $enrollment->id);

    $this->post($start)->assertRedirect(route('auth.login'));
    $this->actingAs(examActor('user'))->get($show)->assertNotFound();
    $this->actingAs($f['student'])->get(route('academy.learning.player', $enrollment->id))->assertOk()->assertSeeText('Pretest');
    $this->get($show)->assertOk()->assertSeeText('Start pretest')->assertDontSeeText('Berapa saldo awal?');
    $this->post($start)->assertRedirect($show);
    $this->post($start)->assertRedirect($show);
    $attempt = AssessmentAttempt::sole();
    $this->get($show)->assertOk()->assertSeeText('Berapa saldo awal?')->assertDontSee('correct_index');
    $this->post(route('academy.assessment.submit', [$enrollment->id, $attempt->id]), ['answers' => [$question->id => 0]])->assertNotFound();

    $submit = route('academy.pretest.submit', [$enrollment->id, $attempt->id]);
    $this->post($submit, ['answers' => [$question->id => 0]])->assertRedirect($show);
    $this->post($submit, ['answers' => [$question->id => 2]])->assertRedirect($show);
    $this->get($show)->assertOk()->assertSeeText('Pretest submitted.')->assertSeeText('Score 100.00')->assertDontSeeText('Assessment passed.');
    $this->post($start)->assertConflict();
    $this->post(route('academy.assessment.start', $enrollment->id))->assertConflict();
    $this->assertDatabaseHas('academy_assessment_attempts', [
        'id' => $attempt->id, 'assessment_id' => $pretest->id, 'score_basis_points' => 10000, 'passed' => false,
    ]);
    expect($enrollment->fresh()->status)->toBe($enrollment->status);
    $this->assertDatabaseCount('academy_certificates', 0);
    $this->actingAs($f['author'])->get(route('backend.academy.courses.pretest', $f['course']->public_id))
        ->assertOk()->assertSeeText('1 submission')->assertSeeText('100.00 out of 100');
});

it('lets the assigned instructor author a pretest independently from a final assessment', function (): void {
    $f = examFixture();
    $version = $f['version'];
    $course = $f['course'];
    $version->update(['published_at' => null, 'workflow_status' => 'draft']);
    $settings = route('backend.academy.courses.pretest.settings', $course->public_id);
    $addQuestion = route('backend.academy.courses.pretest.questions.store', $course->public_id);

    $payload = ['version_id' => $version->id, 'title' => 'Pretest Dasar', 'timer_mode' => 'untimed', 'max_attempts' => 20];
    $this->actingAs(examActor('instructor'))->put($settings, $payload)->assertNotFound();
    $this->actingAs($f['author'])->put($settings, $payload)->assertRedirect(route('backend.academy.courses.pretest', $course->public_id));
    expect($version->pretest()->sole()->max_attempts)->toBe(1)
        ->and($version->assessment()->sole()->id)->toBe($f['assessment']->id);
    $questionPayload = ['version_id' => $version->id, 'prompt' => 'Bedakan kebutuhan dan keinginan.', 'choices' => ['Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D'], 'correct_index' => 2, 'position' => 0];
    $this->post($addQuestion, $questionPayload)->assertRedirect();
    $wrongRoute = route('backend.academy.courses.questions.update', [$course->public_id, $version->pretest()->sole()->questions()->sole()->id]);
    $this->put($wrongRoute, $questionPayload)->assertNotFound();
    $this->get(route('backend.academy.courses.pretest', $course->public_id))->assertOk()->assertSeeText('Bedakan kebutuhan dan keinginan.');
    $version->update(['published_at' => now(), 'workflow_status' => 'published']);
    $this->put($settings, $payload)->assertConflict();
});

it('copies pretest questions into a new course revision without moving learner history', function (): void {
    $f = examFixture(completedMaterials: false);
    $pretest = Assessment::factory()->create(['course_version_id' => $f['version']->id, 'kind' => Assessment::PRETEST, 'max_attempts' => 1]);
    $question = AssessmentQuestion::factory()->create(['assessment_id' => $pretest->id, 'prompt' => 'Pertanyaan diagnostik']);
    $this->actingAs($f['student'])->post(route('academy.pretest.start', $f['enrollment']->id))->assertRedirect();
    $this->actingAs($f['author'])->post(route('backend.academy.courses.revision', $f['course']->public_id), ['version_id' => $f['version']->id])->assertRedirect();

    $revision = $f['course']->latestVersion()->sole();
    $copy = $revision->pretest()->sole();
    expect($revision->workflow_status)->toBe('draft')
        ->and($copy->questions()->sole()->prompt)->toBe($question->prompt)
        ->and($copy->id)->not->toBe($pretest->id)
        ->and(AssessmentAttempt::sole()->assessment_id)->toBe($pretest->id)
        ->and($f['enrollment']->fresh()->course_version_id)->toBe($f['version']->id);
});

it('unlocks an ordered course after its required module quiz and awards XP once', function (): void {
    $f = examFixture(completedMaterials: false);
    $f['version']->update(['completion_rules' => $f['version']->completion_rules + ['ordered_lessons' => true]]);
    $f['module']->update(['position' => 1]);
    $next = CourseModule::factory()->create(['course_version_id' => $f['version']->id, 'position' => 2]);
    $nextLesson = Lesson::factory()->create(['course_module_id' => $next->id, 'type' => 'reading', 'body' => 'Materi kedua', 'mandatory' => true]);
    $quiz = Assessment::factory()->create([
        'course_version_id' => $f['version']->id, 'course_module_id' => $f['module']->id, 'kind' => Assessment::MODULE,
        'required_for_completion' => true, 'passing_percentage' => 75, 'max_attempts' => 2, 'cooldown_minutes' => 0,
    ]);
    $question = AssessmentQuestion::factory()->create([
        'assessment_id' => $quiz->id, 'prompt' => 'Apa fungsi anggaran?', 'correct_index' => 0,
        'explanation' => 'Anggaran membantu merencanakan penggunaan pendapatan.',
    ]);
    $params = [$f['enrollment']->id, $f['module']->id];
    $start = route('academy.module-quiz.start', $params);
    $show = route('academy.module-quiz.show', $params);
    $later = route('academy.learning.player', [$f['enrollment']->id, $nextLesson->id]);
    $this->post($start)->assertRedirect(route('auth.login'));
    $this->actingAs($f['student'])->get($show)->assertOk()->assertDontSeeText('Apa fungsi anggaran?');
    $this->post($start)->assertConflict();
    $this->postJson(route('academy.learning.progress', [$f['enrollment']->id, $f['lesson']->id]), ['completed' => true])->assertOk();
    $this->get($later)->assertForbidden();
    $this->post($start)->assertRedirect($show);
    $this->post($start)->assertRedirect($show);
    $first = AssessmentAttempt::sole();
    $this->get($show)->assertOk()->assertSeeText('Apa fungsi anggaran?')->assertDontSeeText($question->explanation);
    $this->post(route('academy.assessment.submit', [$f['enrollment']->id, $first->id]), ['answers' => [$question->id => 0]])->assertNotFound();
    $this->post(route('academy.module-quiz.submit', [...$params, $first->id]), ['answers' => [$question->id => 1]])->assertRedirect($show);
    $this->get($show)->assertOk()->assertDontSeeText('Correct answer:')->assertDontSeeText($question->explanation);

    $this->post($start)->assertRedirect($show);
    $second = AssessmentAttempt::where('assessment_id', $quiz->id)->where('attempt_number', 2)->sole();
    $submit = route('academy.module-quiz.submit', [...$params, $second->id]);
    $this->post($submit, ['answers' => [$question->id => 0]])->assertRedirect($show);
    $this->post($submit, ['answers' => [$question->id => 1]])->assertRedirect($show);
    $this->get($show)->assertOk()->assertSeeText('Module quiz passed.')->assertSeeText($question->explanation);
    $this->get($later)->assertOk();
    $this->post($start)->assertConflict();
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $second->id, 'score_basis_points' => 10000, 'passed' => true]);
    $this->get(route('academy.achievements.show'))->assertOk()
        ->assertViewHas('summary', fn (array $summary) => $summary['module_quizzes'] === 1 && $summary['xp'] === 25);
    $this->assertDatabaseCount('academy_certificates', 0);
});

it('requires all required module quizzes before the final assessment even without ordered lessons', function (): void {
    $f = examFixture();
    $quiz = Assessment::factory()->create([
        'course_version_id' => $f['version']->id, 'course_module_id' => $f['module']->id,
        'kind' => Assessment::MODULE, 'required_for_completion' => true,
    ]);
    $question = AssessmentQuestion::factory()->create(['assessment_id' => $quiz->id, 'correct_index' => 0]);
    $final = route('academy.assessment.start', $f['enrollment']->id);
    $params = [$f['enrollment']->id, $f['module']->id];
    $this->actingAs($f['student'])->post($final)->assertConflict();
    $this->post(route('academy.module-quiz.start', $params))->assertRedirect();
    $attempt = AssessmentAttempt::sole();
    $this->post(route('academy.module-quiz.submit', [...$params, $attempt->id]), ['answers' => [$question->id => 0]])->assertRedirect();
    $this->post($final)->assertRedirect();
    $this->assertDatabaseCount('academy_certificates', 0);
});

it('keeps an optional module quiz available without requiring it for course completion', function (): void {
    $f = examFixture(completedMaterials: false);
    $f['assessment']->questions()->delete();
    $f['assessment']->delete();
    $f['version']->update(['completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => 'none']]);
    $quiz = Assessment::factory()->create([
        'course_version_id' => $f['version']->id, 'course_module_id' => $f['module']->id,
        'kind' => Assessment::MODULE, 'required_for_completion' => false,
    ]);
    AssessmentQuestion::factory()->create(['assessment_id' => $quiz->id, 'correct_index' => 0]);

    $this->actingAs($f['student'])->postJson(route('academy.learning.progress', [$f['enrollment']->id, $f['lesson']->id]), ['completed' => true])->assertOk();
    expect($f['enrollment']->fresh()->status)->toBe('completed');
    $this->get(route('academy.module-quiz.show', [$f['enrollment']->id, $f['module']->id]))
        ->assertOk()->assertSeeText('Optional practice.')->assertSeeText('Start quiz');
});

it('lets an assigned instructor author independent quizzes per draft module', function (): void {
    $f = examFixture();
    $f['version']->update(['published_at' => null, 'workflow_status' => 'draft']);
    $next = CourseModule::factory()->create(['course_version_id' => $f['version']->id]);
    $course = $f['course']->public_id;
    $payload = [
        'version_id' => $f['version']->id, 'title' => 'Quiz Modul Anggaran', 'timer_mode' => 'untimed',
        'passing_percentage' => 80, 'max_attempts' => 2, 'cooldown_minutes' => 0, 'score_policy' => 'best',
        'required_for_completion' => 1,
    ];
    $params = [$course, $f['module']->id];
    $settings = route('backend.academy.courses.module-quiz.settings', $params);
    $this->actingAs(examActor('instructor'))->put($settings, $payload)->assertNotFound();
    $this->actingAs($f['author'])->put($settings, $payload)->assertRedirect(route('backend.academy.courses.module-quiz', $params));
    $this->put(route('backend.academy.courses.module-quiz.settings', [$course, $next->id]), $payload)->assertRedirect();
    $this->assertDatabaseCount('academy_assessments', 3);
    $question = [
        'version_id' => $f['version']->id, 'prompt' => 'Apa tujuan anggaran?', 'choices' => ['Rencana', 'Hadiah', 'Sewa', 'Utang'],
        'correct_index' => 0, 'position' => 1, 'explanation' => 'Anggaran adalah rencana.',
    ];
    $this->post(route('backend.academy.courses.module-quiz.questions.store', $params), $question)->assertRedirect();
    $created = AssessmentQuestion::where('prompt', $question['prompt'])->sole();
    $this->put(route('backend.academy.courses.module-quiz.questions.update', [$course, $next->id, $created->id]), $question)->assertNotFound();
    $this->get(route('backend.academy.courses.module-quiz', $params))->assertOk()->assertSeeText($question['explanation']);
    $f['version']->update(['published_at' => now(), 'workflow_status' => 'published']);
    $this->put($settings, $payload)->assertConflict();

    $this->post(route('backend.academy.courses.revision', $course), ['version_id' => $f['version']->id])->assertRedirect();
    $revision = $f['course']->latestVersion()->sole();
    $copy = $revision->assessments()->where('kind', Assessment::MODULE)->whereHas('questions')->sole();
    expect($copy->course_module_id)->not->toBe($f['module']->id)
        ->and($revision->modules()->whereKey($copy->course_module_id)->exists())->toBeTrue()
        ->and($copy->questions()->sole()->explanation)->toBe($question['explanation']);
});

it('requires login and complete mandatory materials before starting', function () {
    $f = examFixture(completedMaterials: false);
    $url = route('academy.assessment.start', $f['enrollment']->id);
    $this->post($url)->assertRedirect(route('auth.login'));
    $this->actingAs($f['student'])->post($url)->assertConflict();
    $this->assertDatabaseCount('academy_assessment_attempts', 0);
});

it('returns the same unfinished attempt and never sends answer keys or private snapshots', function () {
    $f = examFixture();
    $attempt = beginExam($this, $f);
    $this->post(route('academy.assessment.start', $f['enrollment']->id))->assertRedirect();
    $response = $this->get(route('academy.assessment.show', $f['enrollment']->id))->assertOk()->assertSee('Tujuan anggaran?')->assertDontSee('correct_index')->assertViewHas('attempt', fn ($value) => ! array_key_exists('snapshot', $value));
    if ($path = getenv('ACADEMY_EXAM_CAPTURE_PATH')) {
        file_put_contents($path, $response->getContent());
    }
    $this->assertDatabaseCount('academy_assessment_attempts', 1);
    expect($attempt->snapshot['questions'][0]['correct_index'])->toBe(0);
});

it('grades server side and issues one certificate after a passing attempt', function () {
    $f = examFixture();
    $attempt = beginExam($this, $f);
    submitExam($this, $f, $attempt)->assertRedirect();
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'passed' => true, 'score_basis_points' => 10000]);
    $this->assertDatabaseHas('academy_enrollments', ['id' => $f['enrollment']->id, 'status' => 'completed']);
    $certificate = Certificate::where('enrollment_id', $f['enrollment']->id)->firstOrFail();
    expect($certificate->student_name)->toBe($f['student']->name);
    submitExam($this, $f, $attempt, false)->assertRedirect();
    $this->assertDatabaseCount('academy_certificates', 1);
    $this->assertDatabaseCount('academy_certificate_events', 1);
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'score_basis_points' => 10000]);
    $this->post(route('academy.assessment.start', $f['enrollment']->id))->assertConflict();
});

it('ignores fabricated passing grades and respects retry limits', function () {
    $f = examFixture();
    $f['assessment']->update(['max_attempts' => 1]);
    $attempt = beginExam($this, $f);
    submitExam($this, $f, $attempt, false)->assertRedirect();
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'passed' => false, 'score_basis_points' => 5000]);
    $this->assertDatabaseCount('academy_certificates', 0);
    $this->post(route('academy.assessment.start', $f['enrollment']->id))->assertConflict();
});

it('enforces retry cooldown and lets a later passing attempt satisfy the best score policy', function () {
    $this->freezeTime();
    $f = examFixture();
    $f['assessment']->update(['cooldown_minutes' => 10]);
    submitExam($this, $f, beginExam($this, $f), false)->assertRedirect();
    $this->post(route('academy.assessment.start', $f['enrollment']->id))->assertConflict();
    $this->travel(10)->minutes();
    $second = beginExam($this, $f);
    expect($second->attempt_number)->toBe(2);
    submitExam($this, $f, $second)->assertRedirect();
    $this->assertDatabaseCount('academy_certificates', 1);
});

it('expires a timed attempt at the exact server deadline despite correct submitted answers', function () {
    $this->freezeTime();
    $f = examFixture();
    $f['assessment']->update(['time_limit_minutes' => 1]);
    $attempt = beginExam($this, $f);
    $this->get(route('academy.assessment.show', $f['enrollment']->id))->assertOk()->assertSee('data-assessment-clock', false)->assertSee('Time limit');
    $this->travel(60)->seconds();
    submitExam($this, $f, $attempt)->assertRedirect();
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'status' => 'expired', 'passed' => false, 'score_basis_points' => 0]);
    $this->assertDatabaseCount('academy_certificates', 0);
});

it('uses immutable question and threshold snapshots when grading', function () {
    $f = examFixture();
    $attempt = beginExam($this, $f);
    $f['q1']->update(['correct_index' => 3]);
    $f['assessment']->update(['passing_percentage' => 100]);
    submitExam($this, $f, $attempt)->assertRedirect();
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'passed' => true]);
});

it('rejects incomplete or foreign answer identifiers without consuming the current attempt', function () {
    $f = examFixture();
    $attempt = beginExam($this, $f);
    $url = route('academy.assessment.submit', [$f['enrollment']->id, $attempt->id]);
    $this->post($url, ['answers' => [$f['q1']->id => 0]])->assertSessionHasErrors('answers');
    $this->post($url, ['answers' => [$f['q1']->id => 0, 999999 => 2]])->assertSessionHasErrors('answers.'.$f['q2']->id);
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'status' => 'in_progress']);
    $this->assertDatabaseCount('academy_certificates', 0);
});

it('isolates participants and checks current entitlement on start and submission', function () {
    $f = examFixture();
    $attempt = beginExam($this, $f);
    $this->actingAs(examActor('user'))->get(route('academy.assessment.show', $f['enrollment']->id))->assertNotFound();
    $this->post(route('academy.assessment.submit', [$f['enrollment']->id, $attempt->id]), [])->assertNotFound();
    $f['grant']->update(['expires_at' => now()->subSecond()]);
    $this->actingAs($f['student'])->post(route('academy.assessment.start', $f['enrollment']->id))->assertForbidden();
    submitExam($this, $f, $attempt)->assertForbidden();
    $this->assertDatabaseCount('academy_certificates', 0);
});

it('requires passing assessment before completion and keeps later heartbeat updates completed after passing', function () {
    $f = examFixture();
    $this->actingAs($f['student'])->postJson(route('academy.learning.progress', [$f['enrollment']->id, $f['lesson']->id]), ['completed' => true])->assertOk();
    $this->assertDatabaseHas('academy_enrollments', ['id' => $f['enrollment']->id, 'status' => 'in_progress']);
    submitExam($this, $f, beginExam($this, $f))->assertRedirect();
    $this->postJson(route('academy.learning.progress', [$f['enrollment']->id, $f['lesson']->id]), ['completed' => false])->assertOk();
    $this->assertDatabaseHas('academy_enrollments', ['id' => $f['enrollment']->id, 'status' => 'completed']);
});

it('issues nothing for the no certificate policy and waits for independent review under manual policy', function (string $policy) {
    $f = examFixture($policy);
    submitExam($this, $f, beginExam($this, $f))->assertRedirect();
    $this->assertDatabaseCount('academy_certificates', 0);
    $url = route('backend.academy.courses.certificates.issue', [$f['course']->public_id, $f['enrollment']->id]);
    if ($policy === 'none') {
        $this->actingAs($f['reviewer'])->post($url)->assertForbidden();
    } else {
        $this->actingAs($f['reviewer'])->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();
        $this->assertDatabaseCount('academy_certificates', 1);
        $this->assertDatabaseHas('academy_certificates', ['issued_by' => $f['reviewer']->id]);
    }
})->with(['none', 'manual_review']);

it('denies manual certification before passing and by unassigned reviewers', function () {
    $f = examFixture('manual_review');
    $url = route('backend.academy.courses.certificates.issue', [$f['course']->public_id, $f['enrollment']->id]);
    $this->actingAs($f['reviewer'])->post($url)->assertConflict();
    $this->actingAs(examActor('reviewer'))->post($url)->assertNotFound();
    $this->assertDatabaseCount('academy_certificates', 0);
});

it('keeps certificate snapshots and owner access after learning entitlement expires', function () {
    $f = examFixture();
    submitExam($this, $f, beginExam($this, $f))->assertRedirect();
    $certificate = Certificate::firstOrFail();
    $originalName = $certificate->student_name;
    $f['student']->update(['name' => 'Nama baru']);
    $f['version']->update(['title' => 'Judul baru']);
    $f['grant']->update(['expires_at' => now()->subSecond()]);
    $response = $this->get(route('academy.certificates.show', $certificate->public_id))->assertOk()->assertSee($originalName)->assertSee('Keuangan Keluarga')->assertDontSee('Judul baru')->assertSee('Print or save PDF');
    if ($path = getenv('ACADEMY_CERTIFICATE_CAPTURE_PATH')) {
        file_put_contents($path, $response->getContent());
    }
    $this->get(route('academy.certificates.index'))->assertOk()->assertSee($certificate->number);
    $this->actingAs(examActor('user'))->get(route('academy.certificates.show', $certificate->public_id))->assertNotFound();
});

it('verifies certificates publicly without names emails or private scores and reflects revocation', function () {
    $f = examFixture();
    submitExam($this, $f, beginExam($this, $f))->assertRedirect();
    $certificate = Certificate::firstOrFail();
    $verify = route('academy.certificates.verify', $certificate->verification_token);
    $this->get($verify)->assertOk()->assertSee('Certificate is valid')->assertDontSee($f['student']->name)->assertDontSee($f['student']->email)->assertDontSee('score_basis_points');
    $admin = examActor('admin');
    $url = route('backend.academy.courses.certificates.revoke', [$f['course']->public_id, $f['enrollment']->id]);
    $this->actingAs($admin)->post($url, [])->assertSessionHasErrors('reason');
    $this->post($url, ['reason' => 'Dokumen dibatalkan setelah pemeriksaan.'])->assertRedirect();
    $this->post($url, ['reason' => 'Ulang'])->assertRedirect();
    $this->get($verify)->assertOk()->assertSee('Certificate revoked')->assertDontSee('Dokumen dibatalkan');
    $this->assertDatabaseCount('academy_certificate_events', 2);
    $this->get(route('academy.certificates.verify', str_repeat('x', 64)))->assertNotFound();
});

it('lets authors configure draft assessments but protects published versions and cross course question ids', function () {
    $f = examFixture();
    $f['course']->update(['status' => 'draft']);
    $f['version']->update(['published_at' => null, 'workflow_status' => 'draft']);
    $url = route('backend.academy.courses.assessment.settings', $f['course']->public_id);
    $this->actingAs($f['author'])->get(route('backend.academy.courses.assessment', $f['course']->public_id))->assertOk()->assertSee('Correct answer');
    $payload = ['version_id' => $f['version']->id, 'title' => 'Ujian akhir', 'passing_percentage' => 80, 'max_attempts' => 3, 'cooldown_minutes' => 5, 'timer_mode' => 'timed', 'time_limit_minutes' => 15, 'score_policy' => 'best'];
    $this->put($url, $payload)->assertRedirect();
    $this->assertDatabaseHas('academy_assessments', ['id' => $f['assessment']->id, 'passing_percentage' => 80, 'time_limit_minutes' => 15]);
    $other = AssessmentQuestion::factory()->create();
    $this->delete(route('backend.academy.courses.questions.delete', [$f['course']->public_id, $other->id]), ['version_id' => $f['version']->id])->assertNotFound();
    $f['version']->update(['workflow_status' => 'in_review']);
    $this->put($url, $payload)->assertConflict();
});

it('does not round a failing fractional score up to the passing threshold', function () {
    $f = examFixture();
    $f['assessment']->update(['passing_percentage' => 67]);
    $third = AssessmentQuestion::factory()->create(['assessment_id' => $f['assessment']->id, 'position' => 2]);
    $attempt = beginExam($this, $f);
    $this->post(route('academy.assessment.submit', [$f['enrollment']->id, $attempt->id]), ['answers' => [$f['q1']->id => 0, $f['q2']->id => 2, $third->id => 1]])->assertRedirect();
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'passed' => false, 'score_basis_points' => 6666]);
    $this->assertDatabaseCount('academy_certificates', 0);
});

it('counts expired attempts toward the limit when the participant starts again', function () {
    $this->freezeTime();
    $f = examFixture();
    $f['assessment']->update(['time_limit_minutes' => 1, 'max_attempts' => 1]);
    $attempt = beginExam($this, $f);
    $this->travel(2)->minutes();
    $this->post(route('academy.assessment.start', $f['enrollment']->id))->assertRedirect();
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'status' => 'expired', 'passed' => false]);
    $this->post(route('academy.assessment.start', $f['enrollment']->id))->assertConflict();
});

it('clones evaluation configuration and questions into a revision without moving old attempts', function () {
    $f = examFixture();
    $attempt = beginExam($this, $f);
    $this->actingAs($f['author'])->post(route('backend.academy.courses.revision', $f['course']->public_id), ['version_id' => $f['version']->id])->assertRedirect();
    $revision = $f['course']->versions()->where('version', 2)->firstOrFail();
    expect($revision->assessment->id)->not->toBe($f['assessment']->id);
    expect($revision->assessment->questions->count())->toBe(2);
    $revision->assessment->questions->first()->update(['correct_index' => 3]);
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'assessment_id' => $f['assessment']->id]);
    $this->actingAs($f['student']);
    submitExam($this, $f, $attempt)->assertRedirect();
    $this->assertDatabaseHas('academy_certificates', ['enrollment_id' => $f['enrollment']->id, 'course_version' => 1]);
});

it('validates four distinct choices and a supported answer index on author requests', function () {
    $f = examFixture();
    $f['version']->update(['published_at' => null, 'workflow_status' => 'draft']);
    $url = route('backend.academy.courses.questions.store', $f['course']->public_id);
    $payload = ['version_id' => $f['version']->id, 'prompt' => 'Soal baru', 'choices' => ['A', 'B', 'C', 'D'], 'correct_index' => 1, 'position' => 2];
    $this->actingAs($f['author'])->post($url, [...$payload, 'choices' => ['A', 'A', 'C', 'D']])->assertSessionHasErrors('choices.0');
    $this->post($url, [...$payload, 'correct_index' => 4])->assertSessionHasErrors('correct_index');
    $this->post($url, [...$payload, 'assessment_id' => 999])->assertRedirect();
    $this->assertDatabaseHas('academy_assessment_questions', ['assessment_id' => $f['assessment']->id, 'prompt' => 'Soal baru']);
});

it('requires an assessment with questions for automatic certificate publication policy', function () {
    $f = examFixture();
    $f['version']->update(['published_at' => null, 'workflow_status' => 'draft']);
    $f['assessment']->questions()->delete();
    $this->actingAs($f['author'])->post(route('backend.academy.courses.transition', $f['course']->public_id), ['version_id' => $f['version']->id, 'action' => 'submit'])->assertSessionHasErrors('assessment');
    $f['assessment']->delete();
    $this->post(route('backend.academy.courses.transition', $f['course']->public_id), ['version_id' => $f['version']->id, 'action' => 'submit'])->assertSessionHasErrors('assessment');
});

it('rejects attempts from another enrollment even when both belong to the same participant', function () {
    $f = examFixture();
    $attempt = beginExam($this, $f);
    $other = Enrollment::factory()->create(['user_id' => $f['student']->id]);
    $foreign = AssessmentAttempt::factory()->create(['enrollment_id' => $other->id]);
    $this->post(route('academy.assessment.submit', [$f['enrollment']->id, $foreign->id]), ['answers' => []])->assertNotFound();
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $attempt->id, 'status' => 'in_progress']);
});

it('prevents self review and reviewer revocation, and never resurrects a revoked certificate', function () {
    $f = examFixture('manual_review');
    submitExam($this, $f, beginExam($this, $f))->assertRedirect();
    $f['student']->roles()->attach(Role::where('slug', 'reviewer')->firstOrFail());
    $f['course']->reviewers()->attach($f['student']);
    $url = route('backend.academy.courses.certificates.issue', [$f['course']->public_id, $f['enrollment']->id]);
    $this->actingAs($f['student']->fresh())->post($url)->assertForbidden();
    $this->actingAs($f['reviewer'])->post($url)->assertRedirect();
    $revoke = route('backend.academy.courses.certificates.revoke', [$f['course']->public_id, $f['enrollment']->id]);
    $this->post($revoke, ['reason' => 'Ditolak'])->assertForbidden();
    $this->actingAs(examActor('admin'))->post($revoke, ['reason' => 'Koreksi resmi'])->assertRedirect();
    $this->actingAs($f['reviewer'])->post($url)->assertRedirect();
    expect(Certificate::firstOrFail()->revoked_at)->not->toBeNull();
    $this->assertDatabaseCount('academy_certificates', 1);
});

it('escapes certificate names and makes minimum verification available to guests', function () {
    $f = examFixture();
    $f['student']->update(['name' => '<script>unsafeOwner()</script>']);
    submitExam($this, $f, beginExam($this, $f))->assertRedirect();
    $certificate = Certificate::firstOrFail();
    $this->get(route('academy.certificates.show', $certificate->public_id))->assertOk()->assertSee('&lt;script&gt;unsafeOwner()', false)->assertDontSee('<script>unsafeOwner()', false);
    $this->app['auth']->guard()->logout();
    $this->followingRedirects()->get(route('academy.certificates.verify', $certificate->verification_token))->assertOk()->assertSee($certificate->number)->assertDontSee('unsafeOwner');
});

it('renders the graduates page only for assigned certificate reviewers', function () {
    $f = examFixture('manual_review');
    $url = route('backend.academy.courses.graduates', $f['course']->public_id);
    $this->actingAs($f['reviewer'])->get($url)->assertOk()->assertSee($f['student']->name);
    $this->actingAs(examActor('reviewer'))->get($url)->assertNotFound();
});

it('escapes question content in the participant form', function () {
    $f = examFixture();
    $f['q1']->update(['prompt' => '<script>unsafeQuestion()</script>', 'choices' => ['<img src=x onerror=unsafeChoice()>', 'B', 'C', 'D']]);
    beginExam($this, $f);
    $this->get(route('academy.assessment.show', $f['enrollment']->id))->assertOk()->assertSee('&lt;script&gt;unsafeQuestion()', false)->assertDontSee('<script>unsafeQuestion()', false)->assertDontSee('<img src=x onerror=unsafeChoice()>', false);
});

it('starts a new allowed attempt after expiring the previous one without losing history', function () {
    $this->freezeTime();
    $f = examFixture();
    $f['assessment']->update(['time_limit_minutes' => 1, 'max_attempts' => 2]);
    $first = beginExam($this, $f);
    $this->travel(2)->minutes();
    $second = beginExam($this, $f);
    expect($second->attempt_number)->toBe(2);
    $this->assertDatabaseHas('academy_assessment_attempts', ['id' => $first->id, 'status' => 'expired']);
    $this->assertDatabaseCount('academy_assessment_attempts', 2);
});

it('removes a draft evaluation and keeps the automatic certificate publication gate closed', function () {
    $f = examFixture();
    $f['version']->update(['published_at' => null, 'workflow_status' => 'draft']);
    $this->actingAs($f['author'])->delete(route('backend.academy.courses.assessment.remove', $f['course']->public_id), ['version_id' => $f['version']->id])->assertRedirect();
    $this->assertDatabaseCount('academy_assessments', 0);
    $this->assertDatabaseCount('academy_assessment_questions', 0);
    $this->post(route('backend.academy.courses.transition', $f['course']->public_id), ['version_id' => $f['version']->id, 'action' => 'submit'])->assertSessionHasErrors('assessment');
});

it('keeps a random draw and question weights fixed through retries to open the same attempt', function (): void {
    $f = examFixture('none');
    $assessment = $f['assessment'];
    $f['q1']->update(['points' => 4]);
    $f['q2']->update(['points' => 1]);
    $assessment->update(['question_mode' => Assessment::RANDOM, 'questions_per_attempt' => 2, 'passing_percentage' => 80]);
    $attempt = beginExam($this, $f);
    $snapshot = $attempt->snapshot;
    $url = route('academy.assessment.show', $f['enrollment']->id);

    expect(array_column($snapshot['questions'], 'id'))->toEqualCanonicalizing([$f['q1']->id, $f['q2']->id]);
    $f['q1']->update(['points' => 1, 'correct_index' => 1]);
    $again = beginExam($this, $f);
    expect($again->id)->toBe($attempt->id)->and($again->snapshot)->toBe($snapshot);
    $this->get($url)->assertOk()->assertSeeText('4 points')->assertDontSee('correct_index');
    $this->post(route('academy.assessment.submit', [$f['enrollment']->id, $attempt->id]), [
        'answers' => [$f['q1']->id => 0, $f['q2']->id => 0],
    ])->assertRedirect($url);
    $this->assertDatabaseHas('academy_assessment_attempts', [
        'id' => $attempt->id, 'correct_count' => 1, 'score_basis_points' => 8000, 'passed' => true,
    ]);
});

it('samples only the requested number of questions and validates answers against the draw', function (): void {
    $f = examFixture('none');
    $ids = [$f['q1']->id, $f['q2']->id];
    $f['assessment']->update(['question_mode' => Assessment::RANDOM, 'questions_per_attempt' => 1]);
    $attempt = beginExam($this, $f);
    $question = $attempt->snapshot['questions'][0];
    $excluded = collect($ids)->first(fn (int $id) => $id !== $question['id']);
    $url = route('academy.assessment.show', $f['enrollment']->id);
    $submit = route('academy.assessment.submit', [$f['enrollment']->id, $attempt->id]);

    expect($attempt->snapshot['questions'])->toHaveCount(1);
    $this->get($url)->assertOk()->assertSee('name="answers['.$question['id'].']"', false)
        ->assertDontSee('name="answers['.$excluded.']"', false);
    $this->from($url)->post($submit, ['answers' => [$excluded => 0]])->assertSessionHasErrors('answers.'.$question['id']);
    expect($attempt->fresh()->status)->toBe('in_progress');
    $this->post($submit, ['answers' => [$question['id'] => $question['correct_index']]])->assertRedirect($url);
    expect($attempt->fresh()->passed)->toBeTrue();
});

it('validates the final question pool, draws from the pinned version, and copies settings to new revisions', function (): void {
    $f = examFixture('none');
    $version = $f['version'];
    $course = $f['course'];
    $version->update(['workflow_status' => 'draft', 'published_at' => null]);
    $settings = route('backend.academy.courses.assessment.settings', $course->public_id);
    $editor = route('backend.academy.courses.assessment', $course->public_id);
    $payload = [
        'version_id' => $version->id, 'title' => 'Evaluasi gabungan', 'timer_mode' => 'untimed', 'passing_percentage' => 75,
        'max_attempts' => 2, 'cooldown_minutes' => 0, 'score_policy' => 'latest', 'question_mode' => 'module_pool',
    ];
    $this->actingAs($f['author'])->get($editor)->assertOk()->assertSeeText('Draw from Module Quizzes');
    $this->from($editor)->put($settings, $payload)->assertSessionHasErrors('questions_per_attempt');
    $this->put($settings, $payload + ['questions_per_attempt' => 2])->assertRedirect($editor);

    $moduleQuiz = $version->assessments()->create([
        'kind' => Assessment::MODULE, 'title' => 'Kuis Anggaran', 'course_module_id' => $f['module']->id,
        'passing_percentage' => 70, 'max_attempts' => 2, 'cooldown_minutes' => 0, 'score_policy' => 'best',
    ]);
    $moduleSettings = route('backend.academy.courses.module-quiz.settings', [$course->public_id, $f['module']->id]);
    $this->put($moduleSettings, $payload + ['questions_per_attempt' => 2])->assertSessionHasErrors('question_mode');
    $sharedItem = QuestionBankItem::create([
        'owner_id' => $f['author']->id, 'prompt' => 'Soal yang muncul di dua modul.',
        'choices' => ['A', 'B', 'C', 'D'], 'correct_index' => 0,
    ]);
    $heavy = AssessmentQuestion::factory()->create(['assessment_id' => $moduleQuiz->id, 'points' => 5, 'bank_item_id' => $sharedItem->id]);
    $secondModule = CourseModule::factory()->create(['course_version_id' => $version->id]);
    Lesson::factory()->create(['course_module_id' => $secondModule->id, 'type' => 'reading', 'body' => 'Bacaan opsional.', 'mandatory' => false]);
    $duplicateQuiz = Assessment::factory()->create([
        'course_version_id' => $version->id, 'kind' => Assessment::MODULE, 'course_module_id' => $secondModule->id,
    ]);
    AssessmentQuestion::factory()->create(['assessment_id' => $duplicateQuiz->id, 'bank_item_id' => $sharedItem->id]);
    $workflow = route('backend.academy.courses.transition', $course->public_id);
    $this->post($workflow, ['version_id' => $version->id, 'action' => 'submit'])->assertSessionHasErrors('assessment');
    $light = AssessmentQuestion::factory()->create(['assessment_id' => $moduleQuiz->id, 'points' => 1]);
    $version->update(['workflow_status' => 'published', 'published_at' => now()]);
    $this->post(route('backend.academy.courses.revision', $course->public_id), ['version_id' => $version->id])->assertRedirect();
    $revision = $course->latestVersion()->sole();
    $revisionFinal = $revision->assessment()->sole();
    $revisionModule = $revision->assessments()->where('kind', Assessment::MODULE)->where('title', 'Kuis Anggaran')->sole();
    expect($revisionFinal->question_mode)->toBe(Assessment::MODULE_POOL)
        ->and($revisionFinal->questions_per_attempt)->toBe(2)
        ->and($revisionModule->questions->pluck('points')->all())->toBe([5, 1]);

    $attempt = beginExam($this, $f);
    expect(array_column($attempt->snapshot['questions'], 'id'))->toEqualCanonicalizing([$heavy->id, $light->id]);
    $incorrect = ($light->correct_index + 1) % 4;
    $this->post(route('academy.assessment.submit', [$f['enrollment']->id, $attempt->id]), [
        'answers' => [$heavy->id => $heavy->correct_index, $light->id => $incorrect],
    ])->assertRedirect();
    $this->assertDatabaseHas('academy_assessment_attempts', [
        'id' => $attempt->id, 'score_basis_points' => 8333, 'passed' => true,
    ]);
});

it('shows the configured recorded score while keeping both attempts in the history', function (string $policy, string $label, int $score): void {
    $f = examFixture('none');
    $f['assessment']->update(['score_policy' => $policy, 'question_mode' => Assessment::SHUFFLED]);
    $first = beginExam($this, $f);
    $ids = array_column($first->snapshot['questions'], 'id');
    expect($ids)->toEqualCanonicalizing([$f['q1']->id, $f['q2']->id]);
    submitExam($this, $f, $first, false)->assertRedirect();
    $second = beginExam($this, $f);
    $this->post(route('academy.assessment.submit', [$f['enrollment']->id, $second->id]), [
        'answers' => [$f['q1']->id => 1, $f['q2']->id => 1],
    ])->assertRedirect();

    $this->get(route('academy.assessment.show', $f['enrollment']->id))->assertOk()
        ->assertSeeText($label)->assertViewHas('recordedScore', $score)
        ->assertSeeText('Attempt 1')->assertSeeText('Attempt 2');
})->with([
    'best' => ['best', 'Best score', 5000],
    'latest' => ['latest', 'Latest score', 0],
]);
