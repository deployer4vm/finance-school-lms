<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Models\LearningPathVersion;
use SynApps\Modules\Commerce\Models\Offer;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;
use SynApps\Modules\Commerce\Services\CheckoutCatalog;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

function releaseActor(string $role): User
{
    $actor = User::factory()->create();
    $actor->roles()->attach(Role::where('slug', $role)->sole());

    return $actor->refresh();
}

it('reports blockers when a local configuration is presented as a paid production release', function (): void {
    $this->artisan('academy:release:check', ['--profile' => 'paid'])
        ->expectsOutputToContain('Production environment')
        ->expectsOutputToContain('Production payment mode')
        ->expectsOutputToContain('Release checks are blocked.')
        ->assertFailed();
    $this->artisan('academy:release:check', ['--profile' => 'invalid'])->assertFailed();
});

it('requires a free product that a new student can enroll in', function (): void {
    $course = Course::factory()->create(['status' => 'published']);
    $courseVersion = CourseVersion::factory()->create([
        'course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published',
    ]);
    $offer = Offer::create([
        'course_id' => $course->id, 'is_published' => true, 'amount_minor' => 0,
        'free_enrollment_closes_at' => now()->subDay(),
    ]);
    $catalog = app(CheckoutCatalog::class);
    expect($catalog->hasAvailableProduct(false))->toBeFalse();

    $path = LearningPath::factory()->create(['status' => 'published']);
    $version = LearningPathVersion::factory()->create(['learning_path_id' => $path->id, 'published_at' => now()]);
    Offer::create(['learning_path_id' => $path->id, 'is_published' => true, 'amount_minor' => 0]);
    expect($catalog->hasAvailableProduct(false))->toBeFalse();

    $version->courses()->attach($courseVersion->id, ['mandatory' => true, 'position' => 1]);
    expect($catalog->hasAvailableProduct(false))->toBeTrue();
    $course->update(['status' => 'archived']);
    expect($catalog->hasAvailableProduct(false))->toBeFalse();

    $course->update(['status' => 'published']);
    $offer->update(['free_enrollment_closes_at' => now()->addDay()]);
    expect($catalog->hasAvailableProduct(false))->toBeTrue();
    $this->assertDatabaseCount('commerce_orders', 0);
});

it('accepts a published paid subscription when it can be purchased through Payment Hub', function (): void {
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published']);
    $plan = SubscriptionPlan::create([
        'slug' => 'launch-plan', 'name' => 'Launch Plan', 'status' => 'published',
        'currency' => 'IDR', 'amount_minor' => 300001, 'period_days' => 30,
    ]);
    $catalog = app(CheckoutCatalog::class);
    expect($catalog->hasAvailableProduct(true))->toBeFalse();
    $plan->courses()->attach($course->id);
    expect($catalog->hasAvailableProduct(true))->toBeFalse();
    $plan->update(['amount_minor' => 300000]);
    expect($catalog->hasAvailableProduct(true))->toBeTrue()
        ->and($catalog->hasAvailableProduct(false))->toBeFalse();
    $this->assertDatabaseCount('commerce_orders', 0);
});

it('keeps demo account provisioning out of production', function (): void {
    $original = app()->environment();
    app()->instance('env', 'production');

    try {
        $this->artisan('academy:user', ['--defaults' => true])
            ->expectsOutput('Default accounts are limited to the local environment.')
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
    } finally {
        app()->instance('env', $original);
    }
});

it('exercises Developer, Owner, Teacher, and Student through their usual entry points', function (): void {
    (new AcademyRolesSeeder)->run();
    $developer = releaseActor('dev');
    $owner = releaseActor('super-admin');
    $teacher = releaseActor('instructor');
    $student = releaseActor('user');
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published']);
    $course->instructors()->attach($teacher->id);
    $otherCourse = Course::factory()->create();
    CourseVersion::factory()->create(['course_id' => $otherCourse->id]);

    $this->actingAs($developer)->get(route('backend.auth.roles.index'))->assertOk();
    expect($developer->isDev())->toBeTrue()->and($owner->isDev())->toBeFalse();
    $this->actingAs($owner)->get(route('backend.academy.delivery.index'))->assertOk()->assertSeeText('Delivery Setup');
    $this->get(route('backend.commerce.offers.index'))->assertOk()->assertSeeText('Offers and Plans');
    $this->actingAs($teacher)->get(route('backend.academy.courses.curriculum', $course->public_id))->assertOk();
    $this->get(route('backend.academy.courses.curriculum', $otherCourse->public_id))->assertNotFound();
    $this->get(route('backend.commerce.orders.index'))->assertForbidden();
    $this->actingAs($student)->get(route('academy.courses.show', $course->slug))->assertOk();
    $this->get(route('academy.learning.index'))->assertOk()->assertSeeText('My Learning');
    $this->get(route('backend.academy.delivery.index'))->assertRedirect();
});
