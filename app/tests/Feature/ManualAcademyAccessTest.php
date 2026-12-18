<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseVersion;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

function pilotAccessData(): array
{
    (new AcademyRolesSeeder)->run();
    $user = User::factory()->create()->refresh();
    $user->roles()->attach(Role::where('slug', 'user')->firstOrFail());
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published']);

    return [$user, $course];
}

it('requires an explicit access duration without writing a grant', function () {
    [$user, $course] = pilotAccessData();
    $this->artisan('academy:access', ['email' => $user->email, 'course' => $course->slug])->assertFailed();
    $this->assertDatabaseCount('academy_course_entitlements', 0);
});

it('creates an audited dated grant once and does not silently extend it', function () {
    [$user, $course] = pilotAccessData();
    $arguments = ['email' => $user->email, 'course' => $course->slug, '--until' => '2035-01-01T23:59:59+07:00'];
    $this->artisan('academy:access', $arguments)->assertSuccessful();
    $this->artisan('academy:access', [...$arguments, '--until' => '2036-01-01T23:59:59+07:00'])->assertSuccessful();
    $this->assertDatabaseCount('academy_course_entitlements', 1);
    $this->assertDatabaseHas('academy_course_entitlements', ['user_id' => $user->id, 'source_key' => 'console-pilot', 'expires_at' => '2035-01-01 16:59:59']);
    $this->assertDatabaseHas('user_activities', ['user_id' => $user->id, 'action' => 'academy.access.granted']);
});

it('revokes only the console grant and preserves separate purchase access', function () {
    [$user, $course] = pilotAccessData();
    $arguments = ['email' => $user->email, 'course' => $course->slug];
    $purchase = CourseEntitlement::factory()->create(['user_id' => $user->id, 'course_id' => $course->id, 'source_kind' => 'purchase']);
    $this->artisan('academy:access', [...$arguments, '--no-expiry' => true])->assertSuccessful();
    $this->artisan('academy:access', [...$arguments, '--revoke' => true])->assertSuccessful();
    expect(CourseEntitlement::where('source_key', 'console-pilot')->first()->revoked_at)->not->toBeNull();
    expect($purchase->fresh()->revoked_at)->toBeNull();
    $this->assertDatabaseCount('academy_course_entitlements', 2);
});

it('refuses invalid expiry and unpublished classes', function () {
    [$user, $course] = pilotAccessData();
    $this->artisan('academy:access', ['email' => $user->email, 'course' => $course->slug, '--until' => 'yesterday'])->assertFailed();
    $course->update(['status' => 'draft']);
    $this->artisan('academy:access', ['email' => $user->email, 'course' => $course->slug, '--no-expiry' => true])->assertFailed();
    $this->assertDatabaseCount('academy_course_entitlements', 0);
});
