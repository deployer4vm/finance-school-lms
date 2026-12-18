<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Database\Factories\Api2faSessionFactory;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * @property int $user_id
 * @property string $temp_token
 * @property string $otp_code
 * @property Carbon $otp_expires_at
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $device_name
 * @property string|null $device_id
 * @property Carbon|null $created_at
 * @property-read User $user
 */
class Api2faSession extends Model
{
    /** @use HasFactory<Api2faSessionFactory> */
    use HasFactory;

    use TenantAware;

    /**
     * The table associated with the model.
     */
    protected $table = 'api_2fa_sessions';

    /**
     * Disable automatic timestamps (we manually manage created_at).
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'temp_token',
        'otp_code',
        'otp_expires_at',
        'ip_address',
        'user_agent',
        'device_name',
        'device_id',
        'created_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'otp_expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the user associated with this 2FA session.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the OTP has expired.
     */
    public function isExpired(): bool
    {
        return $this->otp_expires_at->isPast();
    }

    /**
     * Verify the OTP code.
     */
    public function verifyOtp(string $code): bool
    {
        return Hash::check($code, $this->otp_code);
    }

    /**
     * Find session by hashed temporary token.
     */
    public static function findByTempToken(string $tempToken): ?self
    {
        $hashedToken = hash('sha256', $tempToken);

        return static::where('temp_token', $hashedToken)->first();
    }

    /**
     * Create a new 2FA session with hashed temp token.
     *
     * @param  array<string, mixed>  $deviceInfo
     */
    public static function createSession(User $user, string $tempToken, string $otpCode, array $deviceInfo): self
    {
        $hashedToken = hash('sha256', $tempToken);
        $otpExpiry = config('synapps.auth.api.tokens.temp_token_lifetime', 10);

        return static::create([
            'user_id' => $user->id,
            'temp_token' => $hashedToken,
            'otp_code' => Hash::make($otpCode),
            'otp_expires_at' => now()->addMinutes($otpExpiry),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'device_name' => $deviceInfo['device_name'] ?? null,
            'created_at' => now(),
        ]);
    }

    /**
     * Delete expired sessions.
     */
    public static function deleteExpired(): int
    {
        return static::where('otp_expires_at', '<=', now())->delete();
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): Api2faSessionFactory
    {
        return Api2faSessionFactory::new();
    }
}
