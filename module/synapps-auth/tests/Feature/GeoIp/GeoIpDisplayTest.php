<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\LoginAttemptsList;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\GeoIpService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.geoip', true);
});

test('the country component shows the flag and the name in the app language', function () {
    expect(Blade::render('<x-synauth-country code="ID" />'))->toContain('🇮🇩')->toContain('Indonesia')
        ->and(trim(Blade::render('<x-synauth-country :code="null" />')))->toBe('')
        ->and(trim(Blade::render('<x-synauth-country code="nope" />')))->toBe('');
});

test('login attempts show the country and can be filtered by it', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'login_attempts')->readOnly())
        ->level(5)
        ->create(['slug' => 'admin']));
    $this->actingAs($admin);

    LoginAttempt::query()->create(['email' => 'a@example.com', 'ip_address' => '89.160.20.112', 'country_code' => 'SE', 'successful' => false, 'failure_reason' => 'invalid_password', 'attempted_at' => now()]);
    LoginAttempt::query()->create(['email' => 'b@example.com', 'ip_address' => '81.2.69.160', 'country_code' => 'GB', 'successful' => false, 'failure_reason' => 'invalid_password', 'attempted_at' => now()]);

    Livewire::test(LoginAttemptsList::class)
        ->assertSee('Sweden')->assertSee('United Kingdom')
        ->set('filterCountry', 'SE')
        ->assertSee('a@example.com')->assertDontSee('b@example.com');
});

test('the MaxMind credit shows only when its data is in use', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'login_attempts')->readOnly())
        ->level(5)
        ->create(['slug' => 'admin']));
    $this->actingAs($admin);
    $storage = sys_get_temp_dir().'/synauth-geoip-'.bin2hex(random_bytes(4));
    $this->app->useStoragePath($storage);

    Livewire::test(LoginAttemptsList::class)->assertDontSee('GeoLite2');

    File::ensureDirectoryExists(dirname(app(GeoIpService::class)->databasePath()));
    File::put(app(GeoIpService::class)->databasePath(), 'placeholder');

    Livewire::test(LoginAttemptsList::class)->assertSee('GeoLite2');
    File::deleteDirectory($storage);
});
