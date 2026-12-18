<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * @property Carbon $created_at
 */
class PasswordResetToken extends Model
{
    /** @use HasFactory<Factory<PasswordResetToken>> */
    use HasFactory;

    use TenantAware;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'password_reset_tokens';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'email';

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'token',
        'created_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the user associated with this password reset token.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

    /**
     * Check if the token has expired.
     */
    public function isExpired(): bool
    {
        $expiryMinutes = config('auth.passwords.users.expire', 60);

        return $this->created_at->addMinutes($expiryMinutes)->isPast();
    }

    /**
     * Scope a query to only include expired tokens.
     *
     * @param  Builder<PasswordResetToken>  $query
     * @return Builder<PasswordResetToken>
     */
    public function scopeExpired(Builder $query): Builder
    {
        $expiryMinutes = config('auth.passwords.users.expire', 60);

        return $query->where('created_at', '<=', now()->subMinutes($expiryMinutes));
    }

    /**
     * Delete expired tokens.
     */
    public static function deleteExpired(): int
    {
        return static::expired()->delete();
    }

    /**
     * Find token by email and token string.
     */
    public static function findByEmailAndToken(string $email, string $token): ?self
    {
        $record = static::where('email', $email)->first();

        if (! $record) {
            return null;
        }

        // Verify token hash matches
        if (! Hash::check($token, $record->token)) {
            return null;
        }

        return $record;
    }
}
