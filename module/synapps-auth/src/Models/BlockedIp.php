<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use VmEngine\SynAuth\Services\GeoIpService;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * Per-IP failed login counter and temporary block, independent of user accounts.
 *
 * @property int $id
 * @property string $ip_address
 * @property string|null $country_code
 * @property int $failed_attempts
 * @property Carbon|null $last_failed_at
 * @property Carbon|null $blocked_until
 */
class BlockedIp extends Model
{
    use TenantAware;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ip_address',
        'country_code',
        'failed_attempts',
        'last_failed_at',
        'blocked_until',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'failed_attempts' => 'integer',
            'last_failed_at' => 'datetime',
            'blocked_until' => 'datetime',
        ];
    }

    public static function isEnabled(): bool
    {
        return (bool) config('synapps.auth.security.ip_block_enabled', true);
    }

    /**
     * The active block for the given IP, or null when not blocked (or the feature is off).
     */
    public static function activeFor(?string $ip): ?self
    {
        if ($ip === null || ! self::isEnabled()) {
            return null;
        }

        return self::query()
            ->where('ip_address', $ip)
            ->where('blocked_until', '>', now())
            ->first();
    }

    /**
     * Whether failed sign-ins from the IP should carry a warning that more failures will block it:
     * the IP has failed at least max_login_attempts times within the block window and is not blocked
     * yet. The account limit is used so the warning appears from the failure that would lock an
     * account, while depending only on the IP, never on which account was tried.
     */
    public static function isNearBlock(?string $ip): bool
    {
        if ($ip === null || ! self::isEnabled()) {
            return false;
        }

        $window = (int) config('synapps.auth.security.ip_block_duration_minutes', 30);

        return self::query()
            ->where('ip_address', $ip)
            ->where('failed_attempts', '>=', (int) config('synapps.auth.security.max_login_attempts', 5))
            ->where('last_failed_at', '>=', now()->subMinutes($window))
            ->where(fn ($query) => $query->whereNull('blocked_until')->orWhere('blocked_until', '<=', now()))
            ->exists();
    }

    /**
     * Count one failed login from the IP; block it once the configured limit is reached.
     *
     * The counter restarts when the previous failure is older than the block duration,
     * so occasional typos from a shared (NAT) IP never accumulate into a block.
     *
     * @return bool true when this failure triggered a new block
     */
    public static function registerFailure(?string $ip): bool
    {
        if ($ip === null || ! self::isEnabled()) {
            return false;
        }

        $maxAttempts = (int) config('synapps.auth.security.max_ip_login_attempts', 20);
        $duration = (int) config('synapps.auth.security.ip_block_duration_minutes', 30);

        $record = self::createOrFirst(['ip_address' => $ip], ['country_code' => app(GeoIpService::class)->countryFor($ip)]);

        if ($record->last_failed_at !== null && $record->last_failed_at->lt(now()->subMinutes($duration))) {
            $record->update(['failed_attempts' => 0, 'blocked_until' => null]);
        }

        $record->increment('failed_attempts', 1, ['last_failed_at' => now()]);

        if ($record->failed_attempts >= $maxAttempts && ! $record->blocked_until?->isFuture()) {
            $record->update(['blocked_until' => now()->addMinutes($duration)]);

            return true;
        }

        return false;
    }
}
