<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use VmEngine\SynAuth\Database\Factories\ApiDeviceFactory;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * @property int $id
 * @property int $user_id
 * @property string $device_id
 * @property string $device_name
 * @property string|null $device_type
 * @property string|null $platform
 * @property string|null $os_version
 * @property string|null $app_version
 * @property string $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $last_active_at
 * @property bool $is_trusted
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ApiDevice extends Model
{
    /** @use HasFactory<ApiDeviceFactory> */
    use HasFactory;

    use TenantAware;

    /**
     * The table associated with the model.
     */
    protected $table = 'api_devices';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'device_id',
        'device_name',
        'device_type',
        'platform',
        'os_version',
        'app_version',
        'ip_address',
        'user_agent',
        'last_active_at',
        'is_trusted',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'last_active_at' => 'datetime',
            'is_trusted' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the device.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all tokens associated with this device.
     *
     * @return HasMany<ApiToken, $this>
     */
    public function tokens(): HasMany
    {
        return $this->hasMany(ApiToken::class, 'device_id', 'device_id');
    }

    /**
     * Revoke all tokens for this device.
     */
    public function revokeAllTokens(): void
    {
        $this->tokens()->delete();
    }

    /**
     * Update the last active timestamp.
     */
    public function updateLastActive(): void
    {
        $this->forceFill(['last_active_at' => now()])->save();
    }

    /**
     * Find or create a device for a user.
     *
     * @param  array<string, mixed>  $deviceInfo
     */
    public static function findOrCreateDevice(User $user, array $deviceInfo): self
    {
        $deviceId = $deviceInfo['device_id'] ?? null;

        if ($deviceId) {
            $device = static::where('device_id', $deviceId)
                ->where('user_id', $user->id)
                ->first();

            if ($device) {
                // Update existing device info
                $device->update([
                    'device_name' => $deviceInfo['device_name'] ?? $device->device_name,
                    'device_type' => $deviceInfo['device_type'] ?? $device->device_type,
                    'platform' => $deviceInfo['platform'] ?? $device->platform,
                    'os_version' => $deviceInfo['os_version'] ?? $device->os_version,
                    'app_version' => $deviceInfo['app_version'] ?? $device->app_version,
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'last_active_at' => now(),
                ]);

                return $device;
            }
        }

        // Create new device
        return static::create([
            'user_id' => $user->id,
            'device_id' => $deviceId ?? static::generateDeviceId(),
            'device_name' => $deviceInfo['device_name'] ?? 'Unknown Device',
            'device_type' => $deviceInfo['device_type'] ?? null,
            'platform' => $deviceInfo['platform'] ?? null,
            'os_version' => $deviceInfo['os_version'] ?? null,
            'app_version' => $deviceInfo['app_version'] ?? null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'last_active_at' => now(),
        ]);
    }

    /**
     * Generate a unique device ID.
     */
    protected static function generateDeviceId(): string
    {
        return Str::random(64);
    }

    /**
     * Scope a query to only include inactive devices.
     *
     * @param  Builder<ApiDevice>  $query
     * @return Builder<ApiDevice>
     */
    public function scopeInactive(Builder $query, int $days = 30): Builder
    {
        return $query->where('last_active_at', '<=', now()->subDays($days));
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): ApiDeviceFactory
    {
        return ApiDeviceFactory::new();
    }
}
