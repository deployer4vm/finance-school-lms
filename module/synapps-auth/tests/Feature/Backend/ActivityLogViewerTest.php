<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\ActivityLogViewer;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\UserService;

uses(RefreshDatabase::class);

it('falls back to a safe sort field instead of using an unrecognized sortField value', function () {
    $role = Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'activity_log')->readOnly())
        ->level(5)
        ->create(['slug' => 'admin']);

    $user = User::factory()->create();
    $user->roles()->attach($role);
    $this->actingAs($user);

    // paginate() skips the main SELECT entirely when the count is 0.
    $user->activities()->create([
        'action' => 'login',
        'module' => 'auth',
        'description' => 'Test activity',
    ]);

    DB::enableQueryLog();

    $component = Livewire::test(ActivityLogViewer::class)
        ->set('sortField', 'id`) UNION SELECT password,2,3 FROM users-- -');

    $component->activities;

    $activitiesQuery = collect(DB::getQueryLog())
        ->pluck('query')
        ->last(fn (string $query) => str_contains($query, 'from "user_activities"') && str_contains($query, 'order by'));

    expect($activitiesQuery)->toContain('order by "id" desc')
        ->and($activitiesQuery)->not->toContain('UNION SELECT');
});

function activityViewerAdmin(): User
{
    $role = Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'activity_log')->readOnly())
        ->level(5)
        ->create(['slug' => 'admin']);

    $user = User::factory()->create();
    $user->roles()->attach($role);

    return $user;
}

it('filters activities by source and shows the impersonator', function () {
    $admin = activityViewerAdmin();
    $dev = User::factory()->create(['name' => 'Dev Person']);

    $normal = $admin->activities()->create(['action' => 'login', 'module' => 'auth', 'description' => 'normal']);
    $impersonated = $admin->activities()->create([
        'action' => 'profile.updated', 'module' => 'auth', 'description' => 'impersonated', 'impersonator_id' => $dev->id,
    ]);

    $component = Livewire::actingAs($admin)->test(ActivityLogViewer::class);

    $component->assertSee(__('synauth::impersonation.via', ['name' => 'Dev Person']));

    $component->set('filterSource', 'impersonated');
    expect($component->activities->pluck('id')->all())->toBe([$impersonated->id]);

    $component->set('filterSource', 'normal');
    expect($component->activities->pluck('id')->all())->toBe([$normal->id]);

    $component->call('clearFilters')->assertSet('filterSource', null);
});

it('exports the impersonator in the CSV', function () {
    $admin = activityViewerAdmin();
    $dev = User::factory()->create(['name' => 'Dev Person']);
    $admin->activities()->create([
        'action' => 'profile.updated', 'module' => 'auth', 'description' => 'x', 'impersonator_id' => $dev->id,
    ]);

    Livewire::actingAs($admin)
        ->test(ActivityLogViewer::class)
        ->call('exportCsv')
        ->assertDispatched('download-csv', function (string $event, array $params) {
            $csv = base64_decode($params['content']);

            return str_contains($csv, __('synauth::activity.table.impersonated_by'))
                && str_contains($csv, 'Dev Person');
        });
});

it('searches users for the user filter through the Livewire method, not a separate HTTP route', function () {
    $role = Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'activity_log')->readOnly())
        ->level(5)
        ->create(['slug' => 'admin']);
    $user = User::factory()->create(['name' => 'Searchable Person']);
    $user->roles()->attach($role);
    $user->activities()->create(['action' => 'login', 'module' => 'auth', 'description' => 'Test activity']);
    $this->actingAs($user);

    // The adv-select calls searchUser() as a Livewire method (search-method="searchUser").
    $options = Livewire::test(ActivityLogViewer::class)->instance()->searchUser('Searchable', app(UserService::class));

    expect($options->pluck('value')->all())->toBe([$user->id]);

    // The old GET route sent a UserService as $search (TypeError, HTTP 500) and nothing used it.
    // Matched by name suffix: the backend route-name prefix is configurable, never hardcode it.
    $searchRoute = collect(Route::getRoutes()->getRoutes())
        ->first(fn ($route) => str_ends_with((string) $route->getName(), 'auth.activity_log.search_users'));

    expect($searchRoute)->toBeNull();
});
