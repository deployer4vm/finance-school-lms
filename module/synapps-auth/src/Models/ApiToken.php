<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use VmEngine\SynAuth\Database\Factories\ApiTokenFactory;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * @property int $id
 * @property string $name
 * @property string $token
 * @property string $type
 * @property list<string>|null $abilities
 * @property list<string>|null $allowed_ips
 * @property string|null $device_id
 * @property string|null $signing_secret
 * @property Carbon|null $last_used_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $tokenable
 */
class ApiToken extends PersonalAccessToken
{
    /** @use HasFactory<ApiTokenFactory> */
    use HasFactory;

    use TenantAware;

    /**
     * Token type constants.
     */
    public const TYPE_ACCESS = 'access';

    public const TYPE_REFRESH = 'refresh';

    public const TYPE_TEMPORARY = 'temporary';

    public const TYPE_PERMANENT = 'permanent';

    public const TYPE_CLIENT = 'client';

    /**
     * The table associated with the model.
     */
    protected $table = 'api_tokens';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'tokenable_type',
        'tokenable_id',
        'name',
        'token',
        'type',
        'abilities',
        'device_id',
        'last_used_at',
        'expires_at',
        'allowed_ips',
        'signing_secret',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * Hides both the bearer token and the HMAC signing secret from JSON /
     * array output. The parent Sanctum class hides `token`; we extend this
     * to also hide `signing_secret` so the decrypted plaintext never leaks
     * through model serialization.
     */
    protected $hidden = [
        'token',
        'signing_secret',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'abilities' => 'json',
            'allowed_ips' => 'array',
            'signing_secret' => 'encrypted',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the device associated with this token.
     *
     * @return BelongsTo<ApiDevice, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(ApiDevice::class, 'device_id', 'device_id');
    }

    /**
     * Check if the token has expired.
     */
    public function isExpired(): bool
    {
        if ($this->expires_at === null) {
            return false;
        }

        return $this->expires_at->isPast();
    }

    /**
     * Check if the token is valid (not expired and user is active).
     */
    public function isValid(): bool
    {
        if ($this->isExpired()) {
            return false;
        }

        return $this->tokenable->isActive();
    }

    /**
     * Scope a query to only include tokens of a specific type.
     *
     * @param  Builder<ApiToken>  $query
     * @return Builder<ApiToken>
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include valid (non-expired) tokens.
     *
     * @param  Builder<ApiToken>  $query
     * @return Builder<ApiToken>
     */
    public function scopeValid(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
                ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Scope a query to only include expired tokens.
     *
     * @param  Builder<ApiToken>  $query
     * @return Builder<ApiToken>
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('expires_at', '<=', now());
    }

    /**
     * Scope a query to only include access tokens.
     *
     * @param  Builder<ApiToken>  $query
     * @return Builder<ApiToken>
     */
    public function scopeAccess(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_ACCESS);
    }

    /**
     * Scope a query to only include refresh tokens.
     *
     * @param  Builder<ApiToken>  $query
     * @return Builder<ApiToken>
     */
    public function scopeRefreshTokens(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_REFRESH);
    }

    /**
     * Scope a query to only include temporary tokens.
     *
     * @param  Builder<ApiToken>  $query
     * @return Builder<ApiToken>
     */
    public function scopeTemporary(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_TEMPORARY);
    }

    /**
     * Scope a query to only include permanent tokens.
     *
     * @param  Builder<ApiToken>  $query
     * @return Builder<ApiToken>
     */
    public function scopePermanent(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_PERMANENT);
    }

    /**
     * Scope a query to only include client (login-credential) tokens.
     *
     * @param  Builder<ApiToken>  $query
     * @return Builder<ApiToken>
     */
    public function scopeClient(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_CLIENT);
    }

    /**
     * Update the last used timestamp.
     */
    public function touchLastUsed(): void
    {
        $this->forceFill(['last_used_at' => now()])->save();
    }

    /**
     * Check if a given IP address is allowed by this token's whitelist.
     */
    public function isIpAllowed(string $ip): bool
    {
        if (empty($this->allowed_ips)) {
            return true;
        }

        foreach ($this->allowed_ips as $allowed) {
            if (str_contains($allowed, '/')) {
                if ($this->ipInCidr($ip, $allowed)) {
                    return true;
                }
            } elseif ($ip === $allowed) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if this token has IP restrictions.
     */
    public function hasIpRestriction(): bool
    {
        return ! empty($this->allowed_ips);
    }

    /**
     * Check if an IP address falls within a CIDR range.
     */
    private function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $mask] = explode('/', $cidr, 2);
        $mask = (int) $mask;

        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);

        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        $netmask = ~((1 << (32 - $mask)) - 1);

        return ($ipLong & $netmask) === ($subnetLong & $netmask);
    }

    /**
     * Generate a new random signing secret, store it encrypted, and return the plaintext.
     *
     * The plaintext is returned once so it can be shown to the user; subsequent
     * reads of the attribute will transparently decrypt and return the same value.
     */
    public function generateSigningSecret(): string
    {
        $secret = Str::random(64);
        $this->forceFill(['signing_secret' => $secret])->save();

        return $secret;
    }

    /**
     * Check whether this token has a signing secret configured.
     */
    public function hasSigningSecret(): bool
    {
        return ! empty($this->signing_secret);
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): ApiTokenFactory
    {
        return ApiTokenFactory::new();
    }
}
