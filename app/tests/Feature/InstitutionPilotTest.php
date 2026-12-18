<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\Institution;
use SynApps\Modules\Academy\Services\CourseAccess;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function institutionUser(string $role = 'user'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

it('allocates bounded seats and scopes training progress to institution members', function (): void {
    $admin = institutionUser('admin');
    $manager = institutionUser();
    $otherManager = institutionUser();
    $learner = institutionUser();
    $second = institutionUser();
    $course = Course::factory()->create(['status' => 'published']);
    $version = CourseVersion::factory()->create([
        'course_id' => $course->id, 'title' => 'Anggaran Organisasi', 'published_at' => now(), 'workflow_status' => 'published',
    ]);

    $this->actingAs($admin)->post(route('backend.academy.institutions.store'), [
        'name' => 'Koperasi Contoh', 'slug' => 'koperasi-contoh', 'manager_email' => $manager->email,
    ])->assertSessionHasNoErrors()->assertRedirect();
    $institution = Institution::sole();
    $slug = $institution->slug;

    $this->get(route('backend.academy.institutions.index', ['edit' => $slug]))->assertOk()->assertSeeText('Koperasi Contoh');
    $this->post(route('backend.academy.institutions.store'), [
        'name' => 'Koperasi Lain', 'slug' => 'koperasi-lain', 'manager_email' => $otherManager->email,
    ])->assertRedirect();
    foreach ([$learner, $second] as $member) {
        $this->post(route('backend.academy.institutions.members', $slug), [
            'email' => $member->email, 'cohort' => 'Batch A',
        ])->assertRedirect();
    }

    $this->post(route('backend.academy.institutions.packages', $slug), [
        'course_id' => $course->id, 'capacity' => 1, 'due_date' => '2027-02-01',
    ])->assertRedirect();
    $package = $institution->packages()->sole();
    $assign = fn (User $member, string $action = 'allocate') => $this->post(route('backend.academy.institutions.seats', $slug), [
        'package_id' => $package->id, 'user_id' => $member->id, 'action' => $action,
    ]);

    $assign($otherManager)->assertNotFound();
    $assign($learner)->assertRedirect();
    $assign($learner)->assertRedirect();
    $assign($second)->assertConflict();

    $access = app(CourseAccess::class);
    expect($access->allows($learner, $course))->toBeTrue()
        ->and($access->allows($second, $course))->toBeFalse();
    $this->assertDatabaseCount('academy_institution_seats', 1);
    Enrollment::factory()->create(['user_id' => $learner->id, 'course_id' => $course->id, 'course_version_id' => $version->id, 'status' => 'completed']);

    $report = route('academy.institutions.report', $slug);
    $this->actingAs($manager)->get($report)->assertOk()->assertSeeText($learner->name)->assertSeeText('Completed');
    $this->actingAs($otherManager)->get($report)->assertNotFound();
    $this->actingAs($learner)->get($report)->assertOk()->assertSeeText('My Assigned Courses')->assertSee('2027-02-01')->assertDontSeeText($second->name);

    CourseEntitlement::factory()->create(['user_id' => $learner->id, 'course_id' => $course->id, 'source_kind' => 'manual', 'starts_at' => now()]);
    $this->actingAs($admin);
    $assign($learner, 'revoke')->assertRedirect();
    $assign($second)->assertRedirect();
    expect($access->allows($learner, $course))->toBeTrue()
        ->and($access->allows($second, $course))->toBeTrue();
});
