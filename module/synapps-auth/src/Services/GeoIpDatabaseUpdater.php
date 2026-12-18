<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use MaxMind\Db\Reader;
use PharData;
use RuntimeException;
use Throwable;

/**
 * Downloads MaxMind's GeoLite2-Country database (account ID + licence key from auth.json, which
 * reads them from .env via env::) and swaps it in. Any failure leaves the current file untouched.
 */
class GeoIpDatabaseUpdater
{
    private const string DOWNLOAD_URL = 'https://download.maxmind.com/geoip/databases/GeoLite2-Country/download?suffix=tar.gz';

    private const string DATABASE_NAME = 'GeoLite2-Country.mmdb';

    public function __construct(private GeoIpService $geoIp) {}

    public function hasCredentials(): bool
    {
        return $this->accountId() !== '' && $this->licenseKey() !== '';
    }

    /**
     * @throws RuntimeException with a message meant for the console
     */
    public function update(): void
    {
        if (! $this->hasCredentials()) {
            throw new RuntimeException('Set MAXMIND_ACCOUNT_ID and MAXMIND_LICENSE_KEY in .env, then run php artisan synapps:config.');
        }

        $target = $this->geoIp->databasePath();
        $work = dirname($target).'/download-'.Str::random(8);
        File::ensureDirectoryExists($work);

        try {
            $response = Http::timeout(120)
                ->withBasicAuth($this->accountId(), $this->licenseKey())
                ->get(self::DOWNLOAD_URL);

            if (! $response->successful()) {
                throw new RuntimeException("MaxMind refused the download (HTTP {$response->status()}). Check the account ID and licence key.");
            }

            File::put($work.'/GeoLite2-Country.tar.gz', $response->body());
            (new PharData($work.'/GeoLite2-Country.tar.gz'))->extractTo($work, null, true);

            $database = collect(File::allFiles($work))->first(fn ($file): bool => $file->getFilename() === self::DATABASE_NAME);

            if ($database === null) {
                throw new RuntimeException('The download did not contain '.self::DATABASE_NAME.'.');
            }

            // Opening it validates the file before it replaces the current one
            (new Reader($database->getPathname()))->close();

            File::move($database->getPathname(), $target);
        } catch (RuntimeException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new RuntimeException('The GeoLite2 download could not be unpacked: '.$exception->getMessage(), 0, $exception);
        } finally {
            File::deleteDirectory($work);
        }
    }

    private function accountId(): string
    {
        return trim((string) config('synapps.auth.geoip.maxmind.account_id', ''));
    }

    private function licenseKey(): string
    {
        return trim((string) config('synapps.auth.geoip.maxmind.license_key', ''));
    }
}
