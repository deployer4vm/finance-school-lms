<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\SynAuth\Livewire\Backend\UserList;
use VmEngine\SynAuth\Livewire\Profile\ActivityLog;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\ImpersonationService;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->dev = User::factory()->create(['name' => 'Dev Person']);
    $this->dev->roles()->attach(Role::factory()->dev()->create());

    $this->client = User::factory()->create(['name' => 'Client Person']);
    $this->client->roles()->attach(Role::factory()->user()->create());
});

// =====================================================
// Logging
// =====================================================

test('activity logged outside impersonation has no impersonator', function () {
    SynAuth::logActivity($this->client->id, 'profile.updated', 'Updated');

    expect(UserActivity::latest('id')->first()->impersonator_id)->toBeNull();
});

test('activity logged while impersonating records the impersonator automatically', function () {
    session()->put(ImpersonationService::SESSION_KEY, $this->dev->id);

    log_activity()->user($this->client->id)->action('profile.updated')->log();

    $activity = UserActivity::latest('id')->first();

    expect($activity->user_id)->toBe($this->client->id)
        ->and($activity->impersonator_id)->toBe($this->dev->id)
        ->and($activity->impersonator->is($this->dev))->toBeTrue();
});

test('deleting the impersonator keeps the log and nulls the reference', function () {
    session()->put(ImpersonationService::SESSION_KEY, $this->dev->id);
    SynAuth::logActivity($this->client->id, 'profile.updated', 'Updated');
    session()->forget(ImpersonationService::SESSION_KEY);

    $this->dev->forceDelete();

    expect(UserActivity::latest('id')->first()->impersonator_id)->toBeNull();
});

// =====================================================
// Service
// =====================================================

test('dev can impersonate a non-dev user', function () {
    $this->actingAs($this->dev);
    $service = app(ImpersonationService::class);

    $service->start($this->dev, $this->client);

    expect(Auth::id())->toBe($this->client->id)
        ->and($service->isImpersonating())->toBeTrue()
        ->and($service->impersonator()->is($this->dev))->toBeTrue();

    $start = UserActivity::where('action', 'impersonate.start')->sole();
    expect($start->user_id)->toBe($this->dev->id)
        ->and($start->impersonator_id)->toBeNull()
        ->and($start->metadata['after']['id'])->toBe($this->client->id);
});

test('impersonation is refused for disallowed pairs', function (string $actorKey, string $targetKey) {
    $service = app(ImpersonationService::class);

    expect($service->canImpersonate($this->{$actorKey}, $this->{$targetKey}))->toBeFalse()
        ->and(fn () => $service->start($this->{$actorKey}, $this->{$targetKey}))
        ->toThrow(AuthorizationException::class);
})->with([
    'non-dev actor' => ['client', 'dev'],
    'self' => ['dev', 'dev'],
]);

test('a dev cannot impersonate another dev', function () {
    $otherDev = User::factory()->create();
    $otherDev->roles()->attach(Role::where('slug', 'dev')->first());

    expect(app(ImpersonationService::class)->canImpersonate($this->dev, $otherDev))->toBeFalse();
});

test('cannot start a second impersonation while impersonating', function () {
    session()->put(ImpersonationService::SESSION_KEY, $this->dev->id);

    expect(app(ImpersonationService::class)->canImpersonate($this->dev, $this->client))->toBeFalse();
});

test('stop restores the dev and logs the stop against the dev', function () {
    $this->actingAs($this->dev);
    $service = app(ImpersonationService::class);
    $service->start($this->dev, $this->client);

    $service->stop();

    expect(Auth::id())->toBe($this->dev->id)
        ->and($service->isImpersonating())->toBeFalse();

    $stop = UserActivity::where('action', 'impersonate.stop')->sole();
    expect($stop->user_id)->toBe($this->dev->id)
        ->and($stop->impersonator_id)->toBeNull()
        ->and($stop->metadata['after']['id'])->toBe($this->client->id);
});

test('impersonating blade directive reflects the session', function () {
    $template = '@impersonating yes @else no @endimpersonating';

    expect(trim(Blade::render($template)))->toBe('no');

    session()->put(ImpersonationService::SESSION_KEY, $this->dev->id);

    expect(trim(Blade::render($template)))->toBe('yes');
});

// =====================================================
// Blocked routes
// =====================================================

test('profile, 2FA and password change are blocked while impersonating', function (string $routeName) {
    $this->actingAs($this->client)
        ->withSession([ImpersonationService::SESSION_KEY => $this->dev->id])
        ->get(route($routeName))
        ->assertForbidden();
})->with([
    'auth.profile.edit',
    'auth.profile.security',
    'auth.profile.activity',
    'auth.settings.two-factor',
    'auth.password.change',
]);

test('profile stays reachable without impersonation', function () {
    $this->actingAs($this->client)
        ->get(route('auth.profile.edit'))
        ->assertOk();
});

test('forced password change does not redirect while impersonating', function () {
    $this->client->update(['password_change_required' => true]);

    $this->actingAs($this->client)
        ->get(route('auth.profile.edit'))
        ->assertRedirect(route('auth.password.change'));

    // Impersonating: the redirect is skipped; the profile 403 proves the request got past it.
    $this->actingAs($this->client)
        ->withSession([ImpersonationService::SESSION_KEY => $this->dev->id])
        ->get(route('auth.profile.edit'))
        ->assertForbidden();
});

// =====================================================
// Stop route / logout
// =====================================================

test('stop route returns the dev to the users list', function () {
    $this->actingAs($this->client)
        ->withSession([ImpersonationService::SESSION_KEY => $this->dev->id])
        ->post(route('auth.impersonate.stop'))
        ->assertRedirect(backend_route('auth.users.index'));

    expect(Auth::id())->toBe($this->dev->id)
        ->and(session()->has(ImpersonationService::SESSION_KEY))->toBeFalse();
});

test('stop route without impersonation just redirects home', function () {
    $this->actingAs($this->client)
        ->post(route('auth.impersonate.stop'))
        ->assertRedirect('/');

    expect(Auth::id())->toBe($this->client->id);
});

test('stop route logs out when the impersonating dev no longer exists', function () {
    $this->actingAs($this->client)
        ->withSession([ImpersonationService::SESSION_KEY => 999999])
        ->post(route('auth.impersonate.stop'))
        ->assertRedirect(route(config('synapps.auth.routes.after_logout', 'auth.login')));

    $this->assertGuest();
});

test('logout while impersonating ends the whole session', function () {
    $this->actingAs($this->client)
        ->withSession([ImpersonationService::SESSION_KEY => $this->dev->id])
        ->post(route('auth.logout.frontend'));

    $this->assertGuest();
    expect(session()->has(ImpersonationService::SESSION_KEY))->toBeFalse()
        ->and(UserActivity::where('action', 'logout')->sole()->impersonator_id)->toBe($this->dev->id);
});

// =====================================================
// Users list
// =====================================================

test('dev can impersonate from the users list', function () {
    Livewire::actingAs($this->dev)
        ->test(UserList::class)
        ->call('impersonate', $this->client->id)
        ->assertRedirect('/');

    expect(Auth::id())->toBe($this->client->id)
        ->and(session(ImpersonationService::SESSION_KEY))->toBe($this->dev->id);
});

test('users list refuses to impersonate a dev', function () {
    $otherDev = User::factory()->create();
    $otherDev->roles()->attach(Role::where('slug', 'dev')->first());

    Livewire::actingAs($this->dev)
        ->test(UserList::class)
        ->call('impersonate', $otherDev->id)
        ->assertNoRedirect()
        ->assertDispatched('notify');

    expect(Auth::id())->toBe($this->dev->id);
});

test('impersonate button shows only for impersonatable users', function () {
    Livewire::actingAs($this->dev)
        ->test(UserList::class)
        ->assertSeeHtml('data-user-id="'.$this->client->id.'"')
        ->assertDontSeeHtml('data-user-id="'.$this->dev->id.'"');
});

// =====================================================
// Banner
// =====================================================

test('banner renders only while impersonating', function () {
    $this->actingAs($this->client);

    expect(trim(Blade::render('<x-synauth::impersonation-banner />')))->toBe('');

    session()->put(ImpersonationService::SESSION_KEY, $this->dev->id);
    $html = Blade::render('<x-synauth::impersonation-banner />');

    expect($html)->toContain('Client Person')
        ->and($html)->toContain(route('auth.impersonate.stop'));
});

// =====================================================
// Client's own activity page
// =====================================================

test('client sees impersonated entries marked as performed by support', function () {
    $this->client->activities()->create([
        'action' => 'profile.updated', 'module' => 'auth', 'description' => 'x', 'impersonator_id' => $this->dev->id,
    ]);

    Livewire::actingAs($this->client)
        ->test(ActivityLog::class)
        ->assertSee(__('synauth::impersonation.performed_by_support'))
        ->assertDontSee('Dev Person');
});
