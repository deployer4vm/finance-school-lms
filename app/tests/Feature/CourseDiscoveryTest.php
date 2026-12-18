<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Models\LearningPathVersion;
use VmEngine\SynAuth\Livewire\ForgotPassword;
use VmEngine\SynAuth\Livewire\Register;
use VmEngine\SynAuth\Livewire\ResetPassword as ResetPasswordForm;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Notifications\ResetPassword;
use VmEngine\SynAuth\Notifications\VerifyEmail;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function discoveryStudent(): User
{
    $student = User::factory()->create();
    $student->roles()->attach(Role::where('slug', 'user')->firstOrFail());

    return $student->refresh();
}

function discoveryCourse(string $title, string $category, string $difficulty): CourseVersion
{
    $course = Course::factory()->create(['status' => 'published']);

    return CourseVersion::factory()->create([
        'course_id' => $course->id, 'title' => $title, 'category' => $category, 'difficulty' => $difficulty,
        'workflow_status' => 'published', 'published_at' => now(),
    ]);
}

it('registers and verifies a student and lets the account recover its password', function (): void {
    Notification::fake();
    $password = 'Qe7!Am4$Zu9';
    $email = 'learner-signup@example.test';
    $this->get(route('auth.register'))->assertOk();

    Livewire::test(Register::class)
        ->set('name', 'Demo Learner')
        ->set('email', $email)
        ->set('password', $password)
        ->set('password_confirmation', $password)
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('auth.login'));

    $learner = User::where('email', $email)->firstOrFail();
    expect($learner->roles()->pluck('slug')->all())->toBe(['user'])
        ->and($learner->hasVerifiedEmail())->toBeFalse()
        ->and($learner->canAccessBackend())->toBeFalse();
    $verify = Notification::sent($learner, VerifyEmail::class)->sole()->toMail($learner)->actionUrl;
    $this->get($verify)->assertRedirect();
    expect($learner->refresh()->hasVerifiedEmail())->toBeTrue();

    Livewire::test(ForgotPassword::class)->set('credential', $email)->call('sendResetLink')->assertHasNoErrors();
    $reset = Notification::sent($learner, ResetPassword::class)->sole();
    $newPassword = 'Fy9!Vq3$Xb8';
    Livewire::test(ResetPasswordForm::class, ['token' => $reset->token, 'email' => $email])
        ->set('password', $newPassword)
        ->set('password_confirmation', $newPassword)
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('auth.login'));
    expect(Hash::check($newPassword, $learner->refresh()->password))->toBeTrue();
});

it('filters published courses by category and level and keeps bookmarks private', function (): void {
    $first = discoveryCourse('Anggaran Bulanan', 'Keuangan Pribadi', 'beginner');
    $second = discoveryCourse('Dana Darurat', 'Keuangan Pribadi', 'intermediate');
    CourseVersion::factory()->create(['course_id' => $first->course_id, 'version' => $first->version + 1, 'title' => 'Draft Hanya Admin', 'published_at' => null]);

    $this->get(route('academy.courses.index', ['category' => 'Keuangan Pribadi', 'difficulty' => 'beginner']))
        ->assertOk()->assertSeeText($first->title)->assertDontSeeText($second->title)->assertDontSeeText('Draft Hanya Admin');

    $owner = discoveryStudent();
    $slug = $first->course->slug;
    $this->actingAs($owner)->post(route('academy.bookmarks.store', $slug))->assertRedirect();
    $this->post(route('academy.bookmarks.store', $slug))->assertRedirect();
    $this->assertDatabaseCount('academy_course_bookmarks', 1);
    $this->get(route('academy.bookmarks.index'))->assertOk()->assertSeeText($first->title);
    $this->actingAs(discoveryStudent())->get(route('academy.bookmarks.index'))->assertOk()->assertDontSeeText($first->title);
    $this->actingAs($owner)->delete(route('academy.bookmarks.destroy', $slug))->assertRedirect();
    $this->assertDatabaseCount('academy_course_bookmarks', 0);
});

it('requires earlier mandatory courses when a path version enables ordered progress', function (): void {
    $first = discoveryCourse('Dasar Anggaran', 'Perencanaan', 'beginner');
    $second = discoveryCourse('Simulasi Arus Kas', 'Perencanaan', 'beginner');
    $path = LearningPath::factory()->create(['status' => 'published']);
    $version = LearningPathVersion::factory()->create([
        'learning_path_id' => $path->id, 'title' => 'Jalur Perencanaan', 'published_at' => now(),
        'ordered_progress' => true, 'category' => 'Perencanaan', 'difficulty' => 'beginner',
    ]);
    $version->courses()->attach($first->id, ['position' => 1, 'mandatory' => true]);
    $version->courses()->attach($second->id, ['position' => 2, 'mandatory' => true]);

    $learner = discoveryStudent();
    foreach ([$first, $second] as $course) {
        CourseEntitlement::factory()->create(['user_id' => $learner->id, 'course_id' => $course->course_id, 'starts_at' => now()]);
    }

    $this->get(route('academy.paths.index', ['category' => 'Perencanaan', 'difficulty' => 'advanced']))->assertOk()->assertDontSeeText($version->title);
    $this->get(route('academy.paths.index', ['category' => 'Perencanaan', 'difficulty' => 'beginner']))->assertOk()->assertSeeText($version->title);
    $this->actingAs($learner)->post(route('academy.paths.enroll', $path->slug))->assertRedirect();
    $step = route('academy.paths.open', [$path->public_id, $second->id]);
    $this->post($step)->assertForbidden();
    Enrollment::factory()->create(['user_id' => $learner->id, 'course_id' => $first->course_id,
        'course_version_id' => $first->id, 'status' => 'completed', 'completed_at' => now()]);
    $this->post($step)->assertRedirect();
});
