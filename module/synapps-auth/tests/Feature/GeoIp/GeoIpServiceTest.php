<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use VmEngine\SynAuth\Services\GeoIpService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.geoip', true);
    Config::set('synapps.auth.geoip.cloudflare_header', false);
    Config::set('synapps.auth.geoip.online_lookup', false);

    // Point storage at a throwaway folder so no test touches the app's real GeoIP file
    $this->storage = sys_get_temp_dir().'/synauth-geoip-'.bin2hex(random_bytes(4));
    $this->app->useStoragePath($this->storage);
    Http::preventStrayRequests();
});

afterEach(function () {
    File::deleteDirectory($this->storage);
});

/**
 * Put MaxMind's official test database (tests/Fixtures) where GeoIpService looks for the real one.
 */
function installGeoIpFixture(): void
{
    $path = app(GeoIpService::class)->databasePath();
    File::ensureDirectoryExists(dirname($path));
    File::copy(__DIR__.'/../../Fixtures/GeoIP2-Country-Test.mmdb', $path);
}

test('nothing is looked up when GeoIP is off, or for a private or invalid IP', function () {
    installGeoIpFixture();
    $service = app(GeoIpService::class);

    expect($service->countryFor('10.0.0.5'))->toBeNull()
        ->and($service->countryFor('127.0.0.1'))->toBeNull()
        ->and($service->countryFor('not-an-ip'))->toBeNull()
        ->and($service->countryFor(null))->toBeNull();

    Config::set('synapps.auth.features.geoip', false);

    expect(app(GeoIpService::class)->countryFor('81.2.69.160'))->toBeNull();
});

test('the MaxMind file answers first', function () {
    installGeoIpFixture();
    Config::set('synapps.auth.geoip.cloudflare_header', true);
    Config::set('synapps.auth.geoip.online_lookup', true);
    request()->server->set('REMOTE_ADDR', '81.2.69.160');
    request()->headers->set('CF-IPCountry', 'ID');

    expect(app(GeoIpService::class)->countryFor('81.2.69.160'))->toBe('GB');
    Http::assertNothingSent();
});

test('without a MaxMind file the Cloudflare header is used, only when trusted and only for the request IP', function () {
    request()->server->set('REMOTE_ADDR', '81.2.69.160');
    request()->headers->set('CF-IPCountry', 'id');

    expect(app(GeoIpService::class)->countryFor('81.2.69.160'))->toBeNull();

    Config::set('synapps.auth.geoip.cloudflare_header', true);
    $this->app->forgetScopedInstances();
    $service = app(GeoIpService::class);

    expect($service->countryFor('81.2.69.160'))->toBe('ID')
        ->and($service->countryFor('89.160.20.112'))->toBeNull();
});

test('Cloudflare\'s unknown and Tor codes are ignored', function (string $header) {
    Config::set('synapps.auth.geoip.cloudflare_header', true);
    request()->server->set('REMOTE_ADDR', '81.2.69.160');
    request()->headers->set('CF-IPCountry', $header);

    expect(app(GeoIpService::class)->countryFor('81.2.69.160'))->toBeNull();
})->with(['XX', 'T1']);

test('the online lookup is the last resort and is cached per IP', function () {
    Config::set('synapps.auth.geoip.online_lookup', true);
    Http::fake(['ipinfo.io/*' => Http::response("SE\n")]);

    expect(app(GeoIpService::class)->countryFor('89.160.20.112'))->toBe('SE');

    // a new request (fresh scoped service) still hits the cache, not ipinfo
    $this->app->forgetScopedInstances();
    expect(app(GeoIpService::class)->countryFor('89.160.20.112'))->toBe('SE');

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === 'https://ipinfo.io/89.160.20.112/country');
});

test('a failed online lookup gives no country and is not retried right away', function () {
    Config::set('synapps.auth.geoip.online_lookup', true);
    Http::fake(['ipinfo.io/*' => Http::response('Too Many Requests', 429)]);

    expect(app(GeoIpService::class)->countryFor('89.160.20.112'))->toBeNull();
    $this->app->forgetScopedInstances();
    expect(app(GeoIpService::class)->countryFor('89.160.20.112'))->toBeNull();

    Http::assertSentCount(1);
});
