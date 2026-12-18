<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use MaxMind\Db\Reader;
use Throwable;

/**
 * Country of an IP address for the security logs, as an ISO 3166-1 alpha-2 code ("ID").
 *
 * Lookup order: the MaxMind GeoLite2-Country file (synauth:geoip-update), then Cloudflare's
 * CF-IPCountry header (only when geoip.cloudflare_header says the app is behind Cloudflare, and
 * only for the current request's IP), then ipinfo.io (only when geoip.online_lookup is on;
 * cached per IP). Private/reserved IPs are never looked up, and a failure is just "unknown".
 * Bound as scoped: one request looks each IP up once.
 */
class GeoIpService
{
    private const string DATABASE_FILE = 'app/geoip/GeoLite2-Country.mmdb';

    private const string ONLINE_URL = 'https://ipinfo.io/%s/country';

    private const int ONLINE_TIMEOUT_SECONDS = 2;

    private const int ONLINE_CACHE_DAYS = 30;

    private const int ONLINE_FAILURE_CACHE_MINUTES = 60;

    /** @var array<string, string|null> */
    private array $resolved = [];

    private ?Reader $reader = null;

    public function isEnabled(): bool
    {
        return (bool) config('synapps.auth.features.geoip', false);
    }

    public function databasePath(): string
    {
        return storage_path(self::DATABASE_FILE);
    }

    public function hasDatabase(): bool
    {
        return is_file($this->databasePath());
    }

    public function countryFor(?string $ip): ?string
    {
        if (! $this->isEnabled() || $ip === null
            || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return null;
        }

        if (! array_key_exists($ip, $this->resolved)) {
            $this->resolved[$ip] = $this->fromDatabase($ip) ?? $this->fromCloudflare($ip) ?? $this->fromOnline($ip);
        }

        return $this->resolved[$ip];
    }

    private function fromDatabase(string $ip): ?string
    {
        if (! $this->hasDatabase()) {
            return null;
        }

        try {
            $this->reader ??= new Reader($this->databasePath());
            $record = $this->reader->get($ip);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        if (! is_array($record)) {
            return null;
        }

        $code = $record['country']['iso_code'] ?? $record['registered_country']['iso_code'] ?? null;

        return $this->normalise(is_string($code) ? $code : null);
    }

    private function fromCloudflare(string $ip): ?string
    {
        if (! config('synapps.auth.geoip.cloudflare_header', false) || request()->ip() !== $ip) {
            return null;
        }

        return $this->normalise(request()->header('CF-IPCountry'));
    }

    private function fromOnline(string $ip): ?string
    {
        if (! config('synapps.auth.geoip.online_lookup', false)) {
            return null;
        }

        $cacheKey = 'synauth.geoip.'.$ip;
        $cached = Cache::get($cacheKey);

        if (is_string($cached)) {
            return $cached === '' ? null : $cached;
        }

        try {
            $response = Http::timeout(self::ONLINE_TIMEOUT_SECONDS)->get(sprintf(self::ONLINE_URL, rawurlencode($ip)));
            $code = $response->successful() ? $this->normalise(trim($response->body())) : null;
        } catch (Throwable $exception) {
            Log::debug('GeoIP online lookup failed', ['ip' => $ip, 'reason' => $exception->getMessage()]);
            $code = null;
        }

        // An empty string marks a failure so a burst from one IP costs one call per hour
        Cache::put(
            $cacheKey,
            $code ?? '',
            $code === null ? now()->addMinutes(self::ONLINE_FAILURE_CACHE_MINUTES) : now()->addDays(self::ONLINE_CACHE_DAYS),
        );

        return $code;
    }

    /**
     * Two capital letters, or null. Drops Cloudflare's "XX" (unknown) and "T1" (Tor).
     */
    private function normalise(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return preg_match('/^[A-Z]{2}$/', $code) === 1 && $code !== 'XX' ? $code : null;
    }
}
