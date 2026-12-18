<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseAccessCode;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Lesson;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function accessCodeActor(string $role): User
{
    $user = User::factory()->create()->refresh();
    $user->roles()->attach(Role::where('slug', $role)->sole());

    return $user;
}

function accessCodeCourse(): Course
{
    $course = Course::factory()->create(['status' => 'published']);
    $version = CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published']);
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    Lesson::factory()->create(['course_module_id' => $module->id, 'type' => 'reading', 'body' => 'Contoh anggaran.', 'mandatory' => true]);

    return $course;
}

it('lets an administrator issue a one-time access code and one student redeem it without storing the secret', function (): void {
    $this->freezeTime();
    $admin = accessCodeActor('admin');
    $student = accessCodeActor('user');
    $other = accessCodeActor('user');
    $course = accessCodeCourse();
    $differentCourse = accessCodeCourse();
    $issue = route('backend.academy.courses.access-codes.store', $course->public_id);
    $index = route('backend.academy.courses.access-codes.index', $course->public_id);
    $redeem = route('academy.courses.access-codes.redeem', $course->slug);
    $show = route('academy.courses.show', $course->slug);
    $start = route('academy.learning.start', $course->slug);

    $this->post($redeem, ['access_code' => str_repeat('0', 32)])->assertRedirect(route('auth.login'));
    $this->actingAs(accessCodeActor('instructor'))->post($issue, ['label' => 'Pilot', 'redeem_days' => 7, 'access_days' => 30])->assertForbidden();
    $issued = $this->actingAs($admin)->post($issue, ['label' => 'Pilot', 'redeem_days' => 7, 'access_days' => 30]);
    $issued->assertCreated()->assertSeeText('Access code issued');
    expect($issued->headers->get('Cache-Control'))->toContain('no-store');
    $secret = $issued->viewData('secret');
    $code = CourseAccessCode::sole();
    expect($secret)->toMatch('/\A[A-F0-9]{8}(?:-[A-F0-9]{8}){3}\z/')
        ->and($code->code_hash)->toBe(hash('sha256', strtolower(str_replace('-', '', $secret))))
        ->and($code->toArray())->not->toHaveKey('code_hash');
    $this->get($index)->assertOk()->assertSeeText('Pilot')->assertSeeText('Ready')->assertDontSee($secret);
    $this->assertDatabaseCount('academy_course_entitlements', 0);

    $this->actingAs($student)->post($start)->assertForbidden();
    $this->get($show)->assertOk()->assertSeeText('Redeem access code');
    $this->post(route('academy.courses.access-codes.redeem', $differentCourse->slug), ['access_code' => $secret])
        ->assertSessionHasErrorsIn('accessCode', 'access_code');
    expect(session()->getOldInput('access_code'))->toBeNull();
    $this->post($redeem, ['access_code' => strtolower(str_replace('-', ' ', $secret))])
        ->assertRedirect($show)->assertSessionHas('status', 'Course access activated.');
    $grant = CourseEntitlement::sole();
    expect($grant->user_id)->toBe($student->id)->and($grant->course_id)->toBe($course->id)
        ->and($grant->expires_at->toDateTimeString())->toBe(now()->addDays(30)->toDateTimeString());
    $this->post($start)->assertRedirect();
    $enrollment = Enrollment::sole();
    $this->post($redeem, ['access_code' => $secret])->assertSessionHas('status', 'Course access activated.');
    $this->actingAs($other)->post($redeem, ['access_code' => $secret])->assertSessionHasErrorsIn('accessCode', 'access_code');
    $this->assertDatabaseCount('academy_course_entitlements', 1);

    $independentGrant = CourseEntitlement::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $revoke = route('backend.academy.courses.access-codes.revoke', [$course->public_id, $code->id]);
    $this->actingAs($admin)->get($index)->assertOk()->assertSeeText('Redeemed')->assertDontSee($secret);
    $this->post($revoke)->assertRedirect($index);
    $this->post($revoke)->assertRedirect($index);
    expect($grant->fresh()->revoked_at)->not->toBeNull()
        ->and($independentGrant->fresh()->revoked_at)->toBeNull()
        ->and($enrollment->fresh()->id)->toBe($enrollment->id);
    $audit = UserActivity::where('action', 'like', 'academy.course_access_code.%')->get();
    expect($audit->pluck('action')->sort()->values()->all())->toBe([
        'academy.course_access_code.issued', 'academy.course_access_code.redeemed', 'academy.course_access_code.revoked',
    ])->and($audit->toJson())->not->toContain($secret);
    $this->actingAs($student)->post($redeem, ['access_code' => $secret])->assertSessionHasErrorsIn('accessCode', 'access_code');
    $this->get(route('academy.learning.player', $enrollment->id))->assertOk();
});

it('expires unused codes independently of the access period and scopes revocation to the selected course', function (): void {
    $this->freezeTime();
    $admin = accessCodeActor('admin');
    $student = accessCodeActor('user');
    $course = accessCodeCourse();
    $elsewhere = accessCodeCourse();
    $newCode = fn (string $label) => $this->actingAs($admin)->post(route('backend.academy.courses.access-codes.store', $course->public_id), [
        'label' => $label, 'redeem_days' => 1, 'access_days' => 2,
    ])->assertCreated()->viewData('secret');

    $used = $newCode('Used');
    $unused = $newCode('Unused');
    $usedId = CourseAccessCode::where('label', 'Used')->sole()->id;
    $this->post(route('backend.academy.courses.access-codes.revoke', [$elsewhere->public_id, $usedId]))->assertNotFound();

    $redeem = route('academy.courses.access-codes.redeem', $course->slug);
    $start = route('academy.learning.start', $course->slug);
    $this->actingAs($student)->post($redeem, ['access_code' => $used])->assertSessionHas('status', 'Course access activated.');
    $this->travel(1)->day();
    $this->post($redeem, ['access_code' => $unused])->assertSessionHasErrorsIn('accessCode', 'access_code');
    expect(CourseAccessCode::where('label', 'Unused')->sole()->status())->toBe('Expired');
    $this->post($start)->assertRedirect();

    $this->travel(1)->day();
    $this->post($start)->assertForbidden();
    $this->post($redeem, ['access_code' => $used])->assertSessionHasErrorsIn('accessCode', 'access_code');
    $this->assertDatabaseCount('academy_course_entitlements', 1);
});
