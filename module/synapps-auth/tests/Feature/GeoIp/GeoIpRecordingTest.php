<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\AuthService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.geoip', true);
    Config::set('synapps.auth.geoip.online_lookup', true);
    Config::set('synapps.auth.security.ip_block_enabled', true);
    Http::fake(['ipinfo.io/*' => Http::response('SE')]);
    request()->server->set('REMOTE_ADDR', '89.160.20.112');

    // A throwaway storage folder: the app's own GeoLite2 file would answer before the online lookup
    $this->storage = sys_get_temp_dir().'/synauth-geoip-'.bin2hex(random_bytes(4));
    $this->app->useStoragePath($this->storage);
});

afterEach(function () {
    File::deleteDirectory($this->storage);
});

test('login attempts, activities and IP blocks store the request\'s country', function () {
    $user = User::factory()->create();
    $auth = app(AuthService::class);

    $auth->recordFailedAttempt($user->email, 'invalid_password', $user->id);
    $auth->recordSuccessfulAttempt($user->email, $user->id);
    $auth->logActivity($user->id, 'login', 'Signed in');

    expect(LoginAttempt::query()->pluck('country_code')->unique()->all())->toBe(['SE'])
        ->and(UserActivity::query()->where('action', 'login')->value('country_code'))->toBe('SE')
        ->and(BlockedIp::query()->where('ip_address', '89.160.20.112')->value('country_code'))->toBe('SE');
    Http::assertSentCount(1);
});

test('nothing is stored or looked up when GeoIP is off', function () {
    Config::set('synapps.auth.features.geoip', false);

    app(AuthService::class)->recordFailedAttempt('someone@example.com', 'invalid_password');

    expect(LoginAttempt::query()->value('country_code'))->toBeNull();
    Http::assertNothingSent();
});
