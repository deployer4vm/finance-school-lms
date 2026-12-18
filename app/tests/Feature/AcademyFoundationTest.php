<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseModule;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\Enrollment;
use SynApps\Modules\Academy\Models\LearningPathVersion;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Services\CourseAccess;
use SynApps\Modules\Commerce\Models\Subscription;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\AuthService;
use VmEngine\SynAuth\Services\UserService;

it('seeds academy roles repeatedly without creating accounts or resetting permissions', function () {
    Role::factory()->dev()->create(['name' => 'Super Admin']);
    $this->seed(AcademyRolesSeeder::class);
    $admin = Role::where('slug', 'admin')->firstOrFail();
    $admin->rolePermissions()->where('module_slug', 'fm')->update(['can_read' => false]);

    $this->seed(AcademyRolesSeeder::class);

    $this->assertDatabaseCount('roles', 7);
    expect(Role::where('slug', 'dev')->sole()->only(['name', 'level']))->toBe(['name' => 'WebDev', 'level' => 0]);
    expect(Role::where('slug', 'super-admin')->sole()->only(['name', 'level']))->toBe(['name' => 'Super Admin', 'level' => 1]);
    expect($admin->fresh()->only(['name', 'level']))->toBe(['name' => 'Platform Admin', 'level' => 5]);
    $this->assertDatabaseCount('users', 0);
    expect($admin->fresh()->hasPermission('fm', 'manage', 'read'))->toBeFalse();
    expect(Role::where('slug', 'user')->firstOrFail()->can_access_backend)->toBeFalse();
});

it('gives only WebDev the developer bypass and scopes role assignment by level', function () {
    $this->seed(AcademyRolesSeeder::class);
    $users = [];
    foreach (['dev', 'super-admin', 'admin'] as $slug) {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $slug)->sole());
        $users[$slug] = $user;
    }

    $service = app(UserService::class);
    expect($service->getAvailableRolesForUser($users['dev'])->pluck('slug')->all())->toContain('dev', 'super-admin', 'admin');
    expect($service->getAvailableRolesForUser($users['super-admin'])->pluck('slug')->all())->toContain('admin')->not->toContain('dev');
    expect($service->getAvailableRolesForUser($users['admin'])->pluck('slug')->all())->not->toContain('dev', 'super-admin');

    expect($users['dev']->can('auth.settings.update'))->toBeTrue();
    expect($users['super-admin']->can('auth.settings.update'))->toBeFalse();
    expect($users['super-admin']->can('academy.assignments.update'))->toBeTrue();
});

it('registers public users as students even when a role is supplied', function () {
    $this->seed(AcademyRolesSeeder::class);
    Notification::fake();

    $result = app(AuthService::class)->register([
        'name' => 'Peserta', 'email' => 'student@example.test',
        'password' => 'A-test-password-123!', 'role' => 'dev', 'role_id' => 1,
    ]);

    expect($result['success'])->toBeTrue();
    $student = User::where('email', 'student@example.test')->firstOrFail();
    expect($student->roles->pluck('slug')->all())->toBe(['user']);
    expect($student->canAccessBackend())->toBeFalse();
});

it('lets the seeded platform administrator open the CMS without developer bypass', function () {
    $this->seed(AcademyRolesSeeder::class);
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

    $this->actingAs($user)->get(route('backend.cms.page.index'))->assertOk();

    expect($user->isDev())->toBeFalse();
});

it('provisions a new admin with a hashed password and an audit event', function () {
    $this->artisan('academy:admin', ['email' => 'Admin@example.test', '--name' => 'Academy Admin'])
        ->expectsQuestion('Password administrator (minimal 12 karakter)', 'A-strong-admin-password!')
        ->expectsQuestion('Ulangi password administrator', 'A-strong-admin-password!')
        ->assertSuccessful();

    $admin = User::where('email', 'admin@example.test')->firstOrFail();
    expect(Hash::check('A-strong-admin-password!', $admin->password))->toBeTrue();
    expect($admin->roles->pluck('slug')->all())->toBe(['admin']);
    expect($admin->two_factor_enabled)->toBeTrue();
    expect($admin->email_verified_at)->toBeNull();
    $this->assertDatabaseHas('user_activities', ['user_id' => $admin->id, 'action' => 'academy.admin.created']);
    expect(json_encode(UserActivity::firstOrFail()->metadata))->not->toContain('password');
});

it('refuses to promote or reset an existing account', function () {
    $existing = User::factory()->create(['email' => 'Existing@Example.test']);
    $password = $existing->password;

    $this->artisan('academy:admin', ['email' => $existing->email, '--name' => 'Other Name'])->assertFailed();

    expect($existing->fresh()->password)->toBe($password);
    expect($existing->fresh()->roles)->toHaveCount(0);
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('user_activities', 0);
});

it('refuses unattended admin creation', function () {
    $this->artisan('academy:admin', ['email' => 'new@example.test', '--name' => 'Admin', '--no-interaction' => true])->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

it('rejects weak or mismatched admin passwords without creating accounts', function (string $password, string $confirmation) {
    $this->artisan('academy:admin', ['email' => 'new@example.test', '--name' => 'Admin'])
        ->expectsQuestion('Password administrator (minimal 12 karakter)', $password)
        ->expectsQuestion('Ulangi password administrator', $confirmation)->assertFailed();

    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('user_activities', 0);
})->with(['short' => ['short', 'short'], 'mismatch' => ['Long-enough-password!', 'Different-password!']]);

it('stores course content and path courses in their configured order', function () {
    $version = CourseVersion::factory()->create();
    $module = CourseModule::factory()->create(['course_version_id' => $version->id]);
    $later = Lesson::factory()->create(['course_module_id' => $module->id, 'position' => 2]);
    $first = Lesson::factory()->create(['course_module_id' => $module->id, 'position' => 1, 'is_preview' => true]);
    $path = LearningPathVersion::factory()->create();
    $other = CourseVersion::factory()->create();
    $path->courses()->attach($other, ['position' => 2, 'mandatory' => true]);
    $path->courses()->attach($version, ['position' => 1, 'mandatory' => true]);

    expect($module->lessons->pluck('id')->all())->toBe([$first->id, $later->id]);
    expect($path->courses->pluck('id')->all())->toBe([$version->id, $other->id]);
    expect($first->is_preview)->toBeTrue();
});

it('keeps an enrollment pinned to its original curriculum version', function () {
    $enrollment = Enrollment::factory()->create();
    $original = $enrollment->version;

    CourseVersion::factory()->create(['course_id' => $enrollment->course_id, 'version' => 2]);

    expect($enrollment->fresh()->version->id)->toBe($original->id);
});

it('rejects enrolling with a version belonging to a different course', function () {
    $version = CourseVersion::factory()->create();
    $other = Course::factory()->create();

    expect(fn () => Enrollment::factory()->create(['course_id' => $other->id, 'course_version_id' => $version->id]))->toThrow(QueryException::class);
});

it('rejects a second current enrollment for the same student and course', function () {
    $enrollment = Enrollment::factory()->create();

    expect(fn () => Enrollment::factory()->create([
        'user_id' => $enrollment->user_id, 'course_id' => $enrollment->course_id,
        'course_version_id' => $enrollment->course_version_id,
    ]))->toThrow(QueryException::class);
});

it('preserves cancelled enrollment history when enrolling again', function () {
    $enrollment = Enrollment::factory()->create(['status' => 'cancelled']);

    Enrollment::factory()->create([
        'user_id' => $enrollment->user_id, 'course_id' => $enrollment->course_id,
        'course_version_id' => $enrollment->course_version_id,
    ]);

    expect($enrollment->fresh()->active_slot)->toBeNull();
    $this->assertDatabaseCount('academy_enrollments', 2);
});

it('denies access without a grant', function () {
    $user = User::factory()->create();
    $course = Course::factory()->create();

    expect(app(CourseAccess::class)->allows($user, $course))->toBeFalse();
});

it('denies access for inactive or banned students despite a valid grant', function (int $status) {
    $user = User::factory()->create(['status' => $status]);
    $grant = CourseEntitlement::factory()->create(['user_id' => $user->id]);

    expect(app(CourseAccess::class)->allows($user, $grant->course))->toBeFalse();
})->with([User::STATUS_INACTIVE, User::STATUS_BANNED]);

it('allows a valid direct or learning path purchase', function (string $kind) {
    $grant = CourseEntitlement::factory()->create(['source_kind' => $kind]);

    expect(app(CourseAccess::class)->allows(User::findOrFail($grant->user_id), $grant->course))->toBeTrue();
})->with(['purchase', 'learning_path', 'free', 'manual']);

it('denies revoked expired and future grants', function (string $case) {
    $this->travelTo(now()->startOfSecond());
    $attributes = match ($case) {
        'revoked' => ['revoked_at' => now()],
        'expired' => ['expires_at' => now()],
        'future' => ['starts_at' => now()->addSecond()],
    };
    $grant = CourseEntitlement::factory()->create($attributes);

    expect(app(CourseAccess::class)->allows(User::findOrFail($grant->user_id), $grant->course))->toBeFalse();
})->with(['revoked', 'expired', 'future']);

it('does not share access across students or courses', function () {
    $grant = CourseEntitlement::factory()->create();

    expect(app(CourseAccess::class)->allows(User::factory()->create(), $grant->course))->toBeFalse();
    expect(app(CourseAccess::class)->allows(User::findOrFail($grant->user_id), Course::factory()->create()))->toBeFalse();
});

it('requires an active subscription inside its server-side period', function (string $status, string $window, bool $allowed) {
    $this->travelTo(now()->startOfSecond());
    $subscription = Subscription::factory()->create([
        'status' => $status,
        'starts_at' => $window === 'future' ? now()->addDay() : now()->subDay(),
        'period_end' => $window === 'expired' ? now() : now()->addDays(2),
    ]);
    $grant = CourseEntitlement::factory()->create([
        'user_id' => $subscription->user_id, 'source_kind' => 'subscription',
        'subscription_id' => $subscription->id,
    ]);

    expect(app(CourseAccess::class)->allows($subscription->user, $grant->course))->toBe($allowed);
})->with([
    'active' => ['active', 'current', true],
    'pending' => ['pending', 'current', false],
    'cancelled' => ['cancelled', 'current', false],
    'expired status' => ['expired', 'current', false],
    'period boundary' => ['active', 'expired', false],
    'future start' => ['active', 'future', false],
]);

it('denies subscription grants that have no subscription', function () {
    $grant = CourseEntitlement::factory()->create(['source_kind' => 'subscription']);

    expect(app(CourseAccess::class)->allows(User::findOrFail($grant->user_id), $grant->course))->toBeFalse();
});

it('keeps an active subscription accessible until its scheduled cancellation date', function () {
    $subscription = Subscription::factory()->create(['status' => 'active', 'cancel_at_period_end' => true]);
    $grant = CourseEntitlement::factory()->create([
        'user_id' => $subscription->user_id, 'source_kind' => 'subscription', 'subscription_id' => $subscription->id,
    ]);

    expect(app(CourseAccess::class)->allows($subscription->user, $grant->course))->toBeTrue();
});

it('rejects attaching another students subscription to an access grant', function () {
    $subscription = Subscription::factory()->create();

    expect(fn () => CourseEntitlement::factory()->create([
        'source_kind' => 'subscription', 'subscription_id' => $subscription->id,
    ]))->toThrow(QueryException::class);
});

it('keeps purchased access and enrollment history after subscription expiry', function () {
    $this->travelTo(now()->startOfSecond());
    $subscription = Subscription::factory()->create(['status' => 'active', 'period_end' => now()->addDay()]);
    $enrollment = Enrollment::factory()->create(['user_id' => $subscription->user_id]);
    CourseEntitlement::factory()->create([
        'user_id' => $subscription->user_id, 'course_id' => $enrollment->course_id,
        'source_kind' => 'subscription', 'subscription_id' => $subscription->id,
    ]);
    CourseEntitlement::factory()->create([
        'user_id' => $subscription->user_id, 'course_id' => $enrollment->course_id, 'source_kind' => 'purchase',
    ]);

    $this->travel(2)->days();

    expect(app(CourseAccess::class)->allows($subscription->user, $enrollment->course))->toBeTrue();
    $this->assertModelExists($enrollment);
    $this->assertDatabaseCount('academy_course_entitlements', 2);
});

it('rejects empty or reversed subscription periods', function (int $offset) {
    $this->travelTo(now()->startOfSecond());

    expect(fn () => Subscription::factory()->create(['starts_at' => now(), 'period_end' => now()->addSeconds($offset)]))
        ->toThrow(ValidationException::class);
})->with([0, -1]);
