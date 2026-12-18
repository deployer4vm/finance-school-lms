<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\BlockedLoginsList;
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

function blockedLoginsUser(string $permissionState = 'readUpdate'): User
{
    $role = Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'blocked_logins')->{$permissionState}())
        ->level(5)
        ->create();

    $user = User::factory()->create();
    $user->roles()->attach($role);

    return $user;
}

function blockedIpRow(): BlockedIp
{
    return BlockedIp::create(['ip_address' => '10.0.0.1', 'failed_attempts' => 20, 'last_failed_at' => now(), 'blocked_until' => now()->addMinutes(10)]);
}

it('gates the page route with the blocked_logins read permission', function () {
    $middleware = Route::getRoutes()->getByName(backend_route('auth.blocked_logins.index', nameOnly: true))->gatherMiddleware();

    expect($middleware)->toContain('can-access:auth.blocked_logins.read')
        ->not->toContain('can-access:auth.activity_log.read');
});

it('forbids unblocking an ip without the blocked_logins update permission', function () {
    $this->actingAs(blockedLoginsUser('readOnly'));
    $blocked = blockedIpRow();

    Livewire::test(BlockedLoginsList::class)
        ->call('unblockIp', $blocked->id)
        ->assertForbidden();

    expect(BlockedIp::count())->toBe(1);
});

it('forbids unblocking a user or resetting attempts without the blocked_logins update permission', function () {
    $this->actingAs(blockedLoginsUser('readOnly'));
    $blockedUser = User::factory()->create(['blocked_until' => now()->addHour(), 'failed_login_attempts' => 5]);

    Livewire::test(BlockedLoginsList::class)->call('unblockUser', $blockedUser->id)->assertForbidden();
    Livewire::test(BlockedLoginsList::class)->call('resetFailedAttempts', $blockedUser->id)->assertForbidden();

    expect($blockedUser->fresh()->failed_login_attempts)->toBe(5)
        ->and($blockedUser->fresh()->isBlocked())->toBeTrue();
});

it('falls back to a safe sort field instead of using an unrecognized sortField value', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // paginate() skips the main SELECT entirely when the count is 0, so at least
    // one row matching the base filter (blocked or has failed attempts) is required.
    User::factory()->create(['failed_login_attempts' => 1]);

    DB::enableQueryLog();

    $component = Livewire::test(BlockedLoginsList::class)
        ->set('sortField', 'id`) UNION SELECT password,2,3 FROM users-- -');

    $component->users;

    $usersQuery = collect(DB::getQueryLog())
        ->pluck('query')
        ->last(fn (string $query) => str_contains($query, 'from "users"') && str_contains($query, 'order by'));

    expect($usersQuery)->toContain('order by "id" desc')
        ->and($usersQuery)->not->toContain('UNION SELECT');
});

it('still applies the blocked_until special-case ordering after validation', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $blockedUser = User::factory()->create([
        'blocked_until' => now()->addHour(),
        'failed_login_attempts' => 3,
    ]);

    $component = Livewire::test(BlockedLoginsList::class)
        ->set('sortField', 'blocked_until');

    $ids = $component->users->pluck('id')->all();

    expect($ids)->toContain($blockedUser->id);
});

it('lists only currently blocked ips', function () {
    $this->actingAs(User::factory()->create());

    BlockedIp::create(['ip_address' => '10.0.0.1', 'failed_attempts' => 20, 'last_failed_at' => now(), 'blocked_until' => now()->addMinutes(10)]);
    BlockedIp::create(['ip_address' => '10.0.0.2', 'failed_attempts' => 20, 'last_failed_at' => now()->subHour(), 'blocked_until' => now()->subMinutes(5)]);
    BlockedIp::create(['ip_address' => '10.0.0.3', 'failed_attempts' => 2, 'last_failed_at' => now()]);

    $ips = Livewire::test(BlockedLoginsList::class)->instance()->blockedIps->pluck('ip_address')->all();

    expect($ips)->toBe(['10.0.0.1']);
});

it('unblocks an ip and logs the activity', function () {
    $admin = blockedLoginsUser();
    $this->actingAs($admin);

    $blocked = blockedIpRow();

    Livewire::test(BlockedLoginsList::class)
        ->call('unblockIp', $blocked->id)
        ->assertDispatched('notify')
        ->assertSee(__('synauth::blocked_logins.no_blocked_ips'));

    expect(BlockedIp::count())->toBe(0)
        ->and($admin->activities()->where('action', 'ip.unblocked')->exists())->toBeTrue();
});

it('hides the unblock and reset actions from read-only users', function () {
    User::factory()->create(['blocked_until' => now()->addHour(), 'failed_login_attempts' => 5]);
    User::factory()->create(['failed_login_attempts' => 2]);
    blockedIpRow();

    Livewire::actingAs(blockedLoginsUser('readOnly'))->test(BlockedLoginsList::class)
        ->assertDontSeeHtml('wire:click="unblockUser(')
        ->assertDontSeeHtml('wire:click="resetFailedAttempts(')
        ->assertDontSeeHtml('wire:click="unblockIp(');

    Livewire::actingAs(blockedLoginsUser())->test(BlockedLoginsList::class)
        ->assertSeeHtml('wire:click="unblockUser(')
        ->assertSeeHtml('wire:click="resetFailedAttempts(')
        ->assertSeeHtml('wire:click="unblockIp(');
});
