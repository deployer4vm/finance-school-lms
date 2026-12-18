<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use VmEngine\SynAuth\Database\Factories\LoginAttemptFactory;
use VmEngine\SynAuth\Traits\TenantAware;

class LoginAttempt extends Model
{
    /** @use HasFactory<LoginAttemptFactory> */
    use HasFactory;

    use TenantAware;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): LoginAttemptFactory
    {
        return LoginAttemptFactory::new();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'user_id',
        'ip_address',
        'country_code',
        'user_agent',
        'successful',
        'failure_reason',
        'attempted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'successful' => 'boolean',
            'attempted_at' => 'datetime',
        ];
    }

    /**
     * Get the user for this login attempt.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope query to specific email.
     *
     * @param  Builder<LoginAttempt>  $query
     */
    #[Scope]
    public function forEmail(Builder $query, string $email): void
    {
        $query->where('email', $email);
    }

    /**
     * Scope query to failed attempts.
     *
     * @param  Builder<LoginAttempt>  $query
     */
    #[Scope]
    public function failed(Builder $query): void
    {
        $query->where('successful', false);
    }

    /**
     * Scope query to successful attempts.
     *
     * @param  Builder<LoginAttempt>  $query
     */
    #[Scope]
    public function successful(Builder $query): void
    {
        $query->where('successful', true);
    }

    /**
     * Scope query to recent attempts within specified minutes.
     *
     * @param  Builder<LoginAttempt>  $query
     */
    #[Scope]
    public function recent(Builder $query, int $minutes = 30): void
    {
        $query->where('attempted_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Scope query to specific IP address.
     *
     * @param  Builder<LoginAttempt>  $query
     */
    #[Scope]
    public function fromIp(Builder $query, string $ipAddress): void
    {
        $query->where('ip_address', $ipAddress);
    }
}
