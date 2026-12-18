<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Support\Carbon;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\DailyQuiz;
use SynApps\Modules\Academy\Models\DailyQuizAttempt;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Models\SponsorshipProgram;
use SynApps\Modules\Academy\Services\CourseAccess;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function growthUser(string $role = 'user'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

function growthCourse(): CourseVersion
{
    $course = Course::factory()->create(['status' => 'published']);

    return CourseVersion::factory()->create([
        'course_id' => $course->id, 'title' => 'Pengantar Anggaran', 'published_at' => now(), 'workflow_status' => 'published',
        'completion_rules' => ['type' => 'all_mandatory_lessons', 'certificate_policy' => 'none'],
    ]);
}

it('schedules a daily quiz in WIB and shows feedback only after the first answer', function (): void {
    $this->travelTo(Carbon::parse('2026-12-10 16:59:00', 'UTC'));
    $admin = growthUser('admin');
    $learner = growthUser();
    $otherLearner = growthUser();
    $day = '2026-12-11';
    $save = route('backend.academy.quizzes.save');
    $dashboard = route('academy.achievements.show');

    $data = [
        'quiz_date' => $day, 'question' => 'Apa kegunaan anggaran?', 'choices' => ['Opsi pertama', 'Opsi kedua', 'Opsi ketiga', 'Opsi keempat'],
        'correct_index' => 1, 'explanation' => 'Penjelasan khusus setelah menjawab.', 'is_published' => 1,
    ];
    $this->actingAs(growthUser('instructor'))->post($save, $data)->assertForbidden();
    $this->actingAs($admin)->post($save, $data)->assertSessionHasNoErrors()->assertRedirect();
    $this->get(route('backend.academy.quizzes.index', ['date' => $day]))->assertOk()->assertSeeText('Daily Quizzes');
    $quiz = DailyQuiz::sole();
    $answer = route('academy.achievements.answer', $quiz->id);

    $this->actingAs($learner)->get($dashboard)->assertOk()->assertSeeText('No quiz scheduled for today.');
    $this->post($answer, ['answer' => 1])->assertNotFound();

    $this->travel(2)->minutes();
    $this->get($dashboard)->assertOk()->assertSeeText($quiz->question)->assertDontSeeText($data['explanation']);
    $this->post($answer, ['answer' => 1, 'is_correct' => false])->assertRedirect($dashboard);
    $this->post($answer, ['answer' => 0])->assertRedirect($dashboard);
    $attempt = DailyQuizAttempt::sole();
    expect($attempt->answer_index)->toBe(1)->and($attempt->is_correct)->toBeTrue();
    $this->get($dashboard)->assertOk()->assertSeeText($data['explanation'])->assertViewHas('summary', fn ($summary) => $summary['xp'] === 15);

    $this->actingAs($otherLearner)->get($dashboard)->assertOk()->assertDontSeeText($data['explanation'])
        ->assertViewHas('summary', fn ($summary) => $summary['xp'] === 0);
    $this->post($answer, ['answer' => 0, 'is_correct' => true])->assertRedirect($dashboard);
    $this->post($answer, ['answer' => 1])->assertRedirect($dashboard);
    $this->get($dashboard)->assertOk()->assertSeeText('Incorrect')->assertViewHas('summary', fn ($summary) => $summary['xp'] === 0 && $summary['streak'] === 1);
    $this->assertDatabaseCount('academy_daily_quiz_attempts', 2);
    $this->actingAs($admin)->post($save, array_replace($data, ['question' => 'Attempted change']))->assertConflict();
});

it('counts authenticated course completions once and computes consecutive days by WIB', function (): void {
    $this->travelTo(Carbon::parse('2026-12-10 16:59:00', 'UTC'));
    $learner = growthUser();
    $course = growthCourse();
    $module = CourseModule::factory()->create(['course_version_id' => $course->id]);
    $first = Lesson::factory()->create(['course_module_id' => $module->id, 'type' => 'reading', 'body' => 'Materi pertama.', 'mandatory' => true]);
    $second = Lesson::factory()->create(['course_module_id' => $module->id, 'type' => 'reading', 'body' => 'Materi kedua.', 'mandatory' => true]);
    $enrollment = Enrollment::factory()->create([
        'user_id' => $learner->id, 'course_id' => $course->course_id, 'course_version_id' => $course->id,
    ]);
    CourseEntitlement::factory()->create(['user_id' => $learner->id, 'course_id' => $course->course_id, 'starts_at' => now()]);
    $complete = fn (Lesson $lesson) => $this->post(route('academy.learning.progress', [$enrollment->id, $lesson->id]), ['completed' => 1]);
    $this->actingAs($learner);
    $complete($first)->assertRedirect();
    $complete($first)->assertRedirect();

    $this->travel(2)->minutes();
    $complete($second)->assertRedirect();
    $complete($first)->assertRedirect();
    $dashboard = route('academy.achievements.show');
    $this->get($dashboard)->assertOk()->assertSeeText('First Lesson')->assertSeeText('Course Graduate')
        ->assertViewHas('summary', fn ($summary) => $summary['xp'] === 70 && $summary['streak'] === 2 && $summary['lessons'] === 2);

    $this->travel(1)->day();
    $this->get($dashboard)->assertViewHas('summary', fn ($summary) => $summary['streak'] === 2);
    $this->travel(1)->day();
    $this->get($dashboard)->assertViewHas('summary', fn ($summary) => $summary['streak'] === 0);
});

it('keeps sponsored allocations private and revokes only program access', function (): void {
    $admin = growthUser('admin');
    $learner = growthUser();
    $other = growthUser();
    $course = growthCourse();
    $store = route('backend.academy.sponsorship.store');
    $public = route('academy.sponsorship.report');
    $mine = route('academy.sponsorship.mine');

    $setup = [
        'course_id' => $course->course_id, 'title' => 'Kelas Bersponsor', 'sponsor_reference' => 'Confidential Sponsor Reference',
        'capacity' => 1, 'access_days' => 30, 'show_public_report' => 1, 'status' => 'active',
    ];
    $this->actingAs(growthUser('instructor'))->post($store, $setup)->assertForbidden();
    $this->actingAs($admin)->post($store, $setup)->assertSessionHasNoErrors()->assertRedirect();
    $program = SponsorshipProgram::sole();
    $this->get(route('backend.academy.sponsorship.index', ['program' => $program->public_id]))->assertOk()->assertSeeText('Access Allocations');

    $awardRoute = route('backend.academy.sponsorship.award', $program->public_id);
    $this->post($awardRoute, ['email' => $learner->email])->assertRedirect();
    $this->post($awardRoute, ['email' => $learner->email])->assertRedirect();
    $this->post($awardRoute, ['email' => $other->email])->assertConflict();
    $this->assertDatabaseCount('academy_sponsorship_awards', 1);
    $award = $program->awards()->sole();
    $access = app(CourseAccess::class);
    expect($access->allows($learner, $course->course))->toBeTrue()->and($award->ends_at->gt($award->awarded_at))->toBeTrue();

    $this->actingAs($learner)->get($mine)->assertOk()->assertSeeText($program->title)->assertDontSeeText($setup['sponsor_reference']);
    $this->actingAs($other)->get($mine)->assertOk()->assertDontSeeText($program->title);
    auth()->logout();
    $this->get($public)->assertOk()->assertSeeText($program->title)->assertDontSeeText($setup['sponsor_reference'])
        ->assertDontSeeText($learner->name)->assertDontSeeText($learner->email)
        ->assertViewHas('programs', fn ($programs) => (int) $programs->first()->awards_count === 1);

    CourseEntitlement::factory()->create(['user_id' => $learner->id, 'course_id' => $course->course_id, 'starts_at' => now()]);
    $revoke = route('backend.academy.sponsorship.revoke', [$program->public_id, $award->id]);
    $this->actingAs($admin)->post($revoke)->assertRedirect();
    $this->post($revoke)->assertRedirect();
    expect($access->allows($learner, $course->course))->toBeTrue();
    $this->assertDatabaseHas('academy_course_entitlements', ['source_key' => $award->sourceKey(), 'revoked_at' => $award->refresh()->revoked_at]);
    $this->actingAs($learner)->get($mine)->assertOk()->assertSeeText('Revoked');
});

it('hides draft sponsorships and keeps prior awards usable after a program closes until expiry', function (): void {
    $admin = growthUser('admin');
    $learner = growthUser();
    $other = growthUser();
    $course = growthCourse();
    $this->actingAs($admin)->post(route('backend.academy.sponsorship.store'), [
        'course_id' => $course->course_id, 'title' => 'Internal Pilot Program', 'capacity' => 2, 'access_days' => 1,
        'show_public_report' => 1, 'status' => 'draft',
    ])->assertRedirect();
    $program = SponsorshipProgram::sole();
    $award = route('backend.academy.sponsorship.award', $program->public_id);
    $update = route('backend.academy.sponsorship.update', $program->public_id);
    $this->post($award, ['email' => $learner->email])->assertConflict();
    $this->get(route('academy.sponsorship.report'))->assertOk()->assertDontSeeText($program->title);

    $data = ['title' => $program->title, 'capacity' => 2, 'access_days' => 1, 'show_public_report' => 1];
    $this->put($update, $data + ['status' => 'active'])->assertSessionHasNoErrors()->assertRedirect();
    $this->post($award, ['email' => $learner->email])->assertRedirect();
    $this->put($update, $data + ['status' => 'closed'])->assertSessionHasNoErrors()->assertRedirect();
    $this->post($award, ['email' => $other->email])->assertConflict();
    expect(app(CourseAccess::class)->allows($learner, $course->course))->toBeTrue();
    $this->travelTo($program->awards()->sole()->ends_at);
    expect(app(CourseAccess::class)->allows($learner, $course->course))->toBeFalse();
    $this->actingAs($learner)->get(route('academy.sponsorship.mine'))->assertOk()->assertSeeText('Expired');
});
