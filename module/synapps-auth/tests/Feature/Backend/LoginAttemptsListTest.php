<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\LoginAttemptsList;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->allowedRole = Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'login_attempts')->readOnly())
        ->level(5)
        ->create(['slug' => 'admin']);

    $this->deniedRole = Role::factory()->level(10)->create(['slug' => 'user']);

    $this->allowedUser = User::factory()->create();
    $this->allowedUser->roles()->attach($this->allowedRole);

    $this->deniedUser = User::factory()->create();
    $this->deniedUser->roles()->attach($this->deniedRole);
});

it('redirects an actor without the login_attempts permission', function () {
    $this->actingAs($this->deniedUser);

    Livewire::test(LoginAttemptsList::class)
        ->assertRedirect();
});

it('shows only failed attempts, never successful ones', function () {
    $this->actingAs($this->allowedUser);

    LoginAttempt::factory()->create([
        'email' => 'failed@example.com',
        'successful' => false,
        'failure_reason' => 'invalid_password',
        'attempted_at' => now(),
    ]);

    LoginAttempt::factory()->create([
        'email' => 'succeeded@example.com',
        'successful' => true,
        'failure_reason' => null,
        'attempted_at' => now(),
    ]);

    $component = Livewire::test(LoginAttemptsList::class);

    $emails = $component->attempts->pluck('email')->all();

    expect($emails)->toContain('failed@example.com')
        ->and($emails)->not->toContain('succeeded@example.com');
});

it('filters by reason', function () {
    $this->actingAs($this->allowedUser);

    LoginAttempt::factory()->create([
        'email' => 'a@example.com',
        'successful' => false,
        'failure_reason' => 'invalid_password',
        'attempted_at' => now(),
    ]);

    LoginAttempt::factory()->create([
        'email' => 'b@example.com',
        'successful' => false,
        'failure_reason' => 'account_banned',
        'attempted_at' => now(),
    ]);

    $component = Livewire::test(LoginAttemptsList::class)
        ->set('filterReason', 'account_banned');

    $emails = $component->attempts->pluck('email')->all();

    expect($emails)->toBe(['b@example.com']);
});

it('filters by search across email and ip address', function () {
    $this->actingAs($this->allowedUser);

    LoginAttempt::factory()->create([
        'email' => 'findme@example.com',
        'ip_address' => '10.0.0.1',
        'successful' => false,
        'failure_reason' => 'invalid_password',
        'attempted_at' => now(),
    ]);

    LoginAttempt::factory()->create([
        'email' => 'other@example.com',
        'ip_address' => '10.0.0.2',
        'successful' => false,
        'failure_reason' => 'invalid_password',
        'attempted_at' => now(),
    ]);

    $component = Livewire::test(LoginAttemptsList::class)
        ->set('search', 'findme');

    $emails = $component->attempts->pluck('email')->all();

    expect($emails)->toBe(['findme@example.com']);
});

it('falls back to a safe sort field instead of using an unrecognized sortField value', function () {
    $this->actingAs($this->allowedUser);

    // paginate() skips the main SELECT entirely when the count is 0.
    LoginAttempt::factory()->create([
        'email' => 'someone@example.com',
        'successful' => false,
        'failure_reason' => 'invalid_password',
        'attempted_at' => now(),
    ]);

    DB::enableQueryLog();

    $component = Livewire::test(LoginAttemptsList::class)
        ->set('sortField', 'id`) UNION SELECT password,2,3 FROM users-- -');

    $component->attempts;

    $attemptsQuery = collect(DB::getQueryLog())
        ->pluck('query')
        ->last(fn (string $query) => str_contains($query, 'from "login_attempts"') && str_contains($query, 'order by'));

    expect($attemptsQuery)->toContain('order by "id" desc')
        ->and($attemptsQuery)->not->toContain('UNION SELECT');
});
