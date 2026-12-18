<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use VmEngine\SynAuth\Services\GeoIpDatabaseUpdater;
use VmEngine\SynAuth\Services\GeoIpService;

beforeEach(function () {
    Config::set('synapps.auth.features.geoip', true);
    Config::set('synapps.auth.geoip.maxmind.account_id', '123456');
    Config::set('synapps.auth.geoip.maxmind.license_key', 'test-licence-key');

    // Throwaway storage: the updater must never touch the app's real GeoIP file
    $this->storage = sys_get_temp_dir().'/synauth-geoip-'.bin2hex(random_bytes(4));
    $this->app->useStoragePath($this->storage);
    Http::preventStrayRequests();
});

afterEach(function () {
    File::deleteDirectory($this->storage);
});

/**
 * A .tar.gz shaped like MaxMind's download: GeoLite2-Country_<date>/GeoLite2-Country.mmdb.
 */
function geoLiteArchive(string $storage, bool $withDatabase = true): string
{
    File::ensureDirectoryExists($storage.'/archive');
    $tar = new PharData($storage.'/archive/GeoLite2-Country.tar');
    $withDatabase
        ? $tar->addFile(__DIR__.'/../../Fixtures/GeoIP2-Country-Test.mmdb', 'GeoLite2-Country_20261117/GeoLite2-Country.mmdb')
        : $tar->addFromString('GeoLite2-Country_20261117/README.txt', 'no database here');
    $tar->compress(Phar::GZ);

    return (string) file_get_contents($storage.'/archive/GeoLite2-Country.tar.gz');
}

test('downloads the GeoLite2 file with the account credentials and puts it in place', function () {
    Http::fake(['download.maxmind.com/*' => Http::response(geoLiteArchive($this->storage))]);

    app(GeoIpDatabaseUpdater::class)->update();

    expect(app(GeoIpService::class)->hasDatabase())->toBeTrue()
        ->and(app(GeoIpService::class)->countryFor('81.2.69.160'))->toBe('GB')
        ->and(File::directories(dirname(app(GeoIpService::class)->databasePath())))->toBe([]);
    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://download.maxmind.com/geoip/databases/GeoLite2-Country/download')
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('123456:test-licence-key')));
});

test('refuses to run without credentials', function () {
    Config::set('synapps.auth.geoip.maxmind.license_key', null);

    app(GeoIpDatabaseUpdater::class)->update();
})->throws(RuntimeException::class, 'MAXMIND_LICENSE_KEY');

test('a rejected download keeps the current file', function () {
    // First download succeeds, the next one is refused
    Http::fake(['download.maxmind.com/*' => Http::sequence()
        ->push(geoLiteArchive($this->storage))
        ->push('Unauthorized', 401)]);
    app(GeoIpDatabaseUpdater::class)->update();
    $before = md5_file(app(GeoIpService::class)->databasePath());

    expect(fn () => app(GeoIpDatabaseUpdater::class)->update())->toThrow(RuntimeException::class, '401')
        ->and(md5_file(app(GeoIpService::class)->databasePath()))->toBe($before);
});

test('an archive without the database is refused', function () {
    Http::fake(['download.maxmind.com/*' => Http::response(geoLiteArchive($this->storage, withDatabase: false))]);

    expect(fn () => app(GeoIpDatabaseUpdater::class)->update())->toThrow(RuntimeException::class)
        ->and(app(GeoIpService::class)->hasDatabase())->toBeFalse();
});

test('the command reports a missing setup as a failure', function () {
    Config::set('synapps.auth.geoip.maxmind.account_id', '');

    $this->artisan('synauth:geoip-update')->assertFailed();
});
