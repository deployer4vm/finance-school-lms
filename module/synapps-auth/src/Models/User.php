<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use VmEngine\Synapse\Traits\WithDeleteToken;
use VmEngine\SynAuth\Database\Factories\UserFactory;
use VmEngine\SynAuth\Notifications\SendOtpCode;
use VmEngine\SynAuth\Notifications\VerifyEmail;
use VmEngine\SynAuth\Services\PermissionResolver;
use VmEngine\SynAuth\Services\PermissionResult;
use VmEngine\SynAuth\Traits\HasExtensibleFields;
use VmEngine\SynAuth\Traits\LoadsExtensionTraits;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $username
 * @property string|null $avatar
 * @property string $password
 * @property string|null $pending_email
 * @property string|null $email_change_token
 * @property Carbon|null $email_change_requested_at
 * @property Carbon|CarbonImmutable|null $email_verified_at
 * @property string|null $two_factor_secret
 * @property bool $two_factor_enabled
 * @property Carbon|null $two_factor_verified_at
 * @property Carbon|null $last_2fa_at
 * @property string|null $totp_secret
 * @property bool $totp_enabled
 * @property Carbon|null $totp_activated_at
 * @property array<int, string>|null $totp_backup_codes
 * @property array<int, string>|null $totp_backup_codes_used
 * @property Carbon|null $blocked_until
 * @property int $failed_login_attempts
 * @property Carbon|null $last_failed_login_at
 * @property int $status
 * @property Carbon|null $status_changed_at
 * @property int|null $status_changed_by
 * @property string|null $status_reason
 * @property bool $is_api_user
 * @property bool $password_change_required
 * @property Carbon|CarbonImmutable|null $invited_at set while an emailed invitation is pending (InvitationService)
 * @property Carbon|CarbonImmutable|null $password_changed_at
 * @property bool $password_expiry_enabled
 * @property int|null $password_expiry_days
 * @property string|null $employee_code
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Role> $roles
 * @property-read string $avatar_url
 * @property-read string $initials
 *
 * @mixin Builder<User>
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasExtensibleFields;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use LoadsExtensionTraits;
    use Notifiable;
    use SoftDeletes;
    use TenantAware;
    use WithDeleteToken;

    /**
     * User status constants.
     */
    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_BANNED = 2;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'avatar',
        'password',
        'pending_email',
        'email_change_token',
        'email_change_requested_at',
        'two_factor_secret',
        'two_factor_enabled',
        'two_factor_verified_at',
        'totp_secret',
        'totp_enabled',
        'totp_activated_at',
        'totp_backup_codes',
        'totp_backup_codes_used',
        'blocked_until',
        'failed_login_attempts',
        'last_failed_login_at',
        'status',
        'status_changed_at',
        'status_changed_by',
        'status_reason',
        'is_api_user',
        'password_change_required',
        'password_expiry_enabled',
        'password_expiry_days',
    ];

    /**
     * In-memory defaults mirroring DB column defaults, so a freshly created
     * instance never writes NULL back on a later update().
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'password_change_required' => false,
        'password_expiry_enabled' => false,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'totp_secret',
        'totp_backup_codes',
        'email_change_token',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'avatar_url',
        'initials',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'email_change_requested_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'two_factor_verified_at' => 'datetime',
            'last_2fa_at' => 'datetime',
            'totp_enabled' => 'boolean',
            'totp_activated_at' => 'datetime',
            'totp_backup_codes' => 'array',
            'totp_backup_codes_used' => 'array',
            'blocked_until' => 'datetime',
            'failed_login_attempts' => 'integer',
            'last_failed_login_at' => 'datetime',
            'status' => 'integer',
            'status_changed_at' => 'datetime',
            'is_api_user' => 'boolean',
            'password_change_required' => 'boolean',
            'invited_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'password_expiry_enabled' => 'boolean',
            'password_expiry_days' => 'integer',
        ];
    }

    /**
     * Get the roles that belong to the user.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withTimestamps();
    }

    /**
     * Get the login attempts for the user.
     *
     * @return HasMany<LoginAttempt, $this>
     */
    public function loginAttempts(): HasMany
    {
        return $this->hasMany(LoginAttempt::class);
    }

    /**
     * Get the activities for the user.
     *
     * @return HasMany<UserActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(UserActivity::class);
    }

    /**
     * Passkeys (WebAuthn credentials) the user can sign in with.
     *
     * @return HasMany<Passkey, $this>
     */
    public function passkeys(): HasMany
    {
        return $this->hasMany(Passkey::class);
    }

    /**
     * Get the user who changed this user's status.
     *
     * @return BelongsTo<User, $this>
     */
    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    public function highestRole(): ?Role
    {
        return once(fn () => $this->roles->sortBy('level')->first());
    }

    /**
     * Check if user has a specific role.
     */
    public function hasRole(string $roleSlug): bool
    {
        return $this->roles()->where('slug', $roleSlug)->exists();
    }

    /**
     * Check if user has any of the given roles (pipe-separated OR), e.g. 'admin|editor'.
     */
    public function hasAnyRole(string $roles): bool
    {
        foreach (explode('|', $roles) as $role) {
            if ($this->hasRole(trim($role))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get all roles for the user.
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        /** @var list<string> $slugs */
        $slugs = $this->roles()->pluck('slug')->toArray();

        return $slugs;
    }

    public function isDev(): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('slug', 'dev');
        }

        return $this->hasRole('dev');
    }

    /**
     * Check if user can access the frontend.
     * Returns true if ANY assigned role grants frontend access, or user is dev.
     */
    public function canAccessFrontend(): bool
    {
        $this->loadMissing('roles');

        if ($this->isDev()) {
            return true;
        }

        return $this->roles->contains(fn (Role $role) => $role->canAccessFrontend());
    }

    /**
     * Check if user can access the backend admin area.
     * Returns true if ANY assigned role grants backend access, or user is dev.
     */
    public function canAccessBackend(): bool
    {
        $this->loadMissing('roles');

        if ($this->isDev()) {
            return true;
        }

        return $this->roles->contains(fn (Role $role) => $role->canAccessBackend());
    }

    /**
     * Check if user can perform an action on a module feature.
     *
     * Supports combining abilities with '|' (OR) and '&' (AND); '&' binds
     * tighter than '|', so 'a&b|c' means (a AND b) OR c.
     *
     * @param  string  $abilities  Format: "module.feature.action" or "module.feature.subfeature.action"
     * @param  mixed  $arguments  Optional subject to evaluate row-level conditions against
     *                            (e.g. $user->can('blog.posts.update', $post)); omit for no subject.
     */
    public function can($abilities = null, $arguments = []): bool
    {
        if (is_null($abilities)) {
            return true;
        }

        $subject = $arguments === [] ? null : $arguments;

        foreach (explode('|', $abilities) as $group) {
            $allGranted = true;

            foreach (explode('&', $group) as $ability) {
                if (! $this->resolvePermission(trim($ability), $subject)->allowed) {
                    $allGranted = false;

                    break;
                }
            }

            if ($allGranted) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve a single "module.feature.action" ability (no '&'/'|' combinators)
     * against direct user-level allow/deny grants and role permissions.
     */
    public function resolvePermission(string $ability, mixed $subject = null): PermissionResult
    {
        $abilityArray = explode('.', $ability);

        $subFeature = null;
        $action = 'read';
        if (count($abilityArray) === 2) {
            [$module, $feature] = $abilityArray;
        } elseif (count($abilityArray) === 3) {
            [$module, $feature, $action] = $abilityArray;
            if (in_array($action, ['create', 'read', 'update', 'delete'], true) === false) {
                // If the third part is not an action, treat it as subFeature
                $subFeature = $action;
                $action = 'read';
            }
        } elseif (count($abilityArray) === 4) {
            [$module, $feature, $subFeature, $action] = $abilityArray;
        } else {
            return new PermissionResult(false, 'invalid_ability_format', 'default_deny');
        }

        return app(PermissionResolver::class)->resolve($this, $module, $feature, $subFeature, $action, $subject);
    }

    /**
     * Check if user is currently blocked.
     */
    public function isBlocked(): bool
    {
        if ($this->blocked_until === null) {
            return false;
        }

        return $this->blocked_until->isFuture();
    }

    /**
     * Block the user for a specified number of minutes.
     */
    public function block(int $minutes): void
    {
        $this->update([
            'blocked_until' => now()->addMinutes($minutes),
        ]);
    }

    /**
     * Unblock the user.
     */
    public function unblock(): void
    {
        $this->update([
            'blocked_until' => null,
            'failed_login_attempts' => 0,
        ]);
    }

    /**
     * Count one failed sign-in. The count restarts when the previous failure is older than the
     * block duration, or predates failure times being recorded, so a lock that has ended or typos
     * spread over months never add up to a new lock (the same rule as BlockedIp::registerFailure).
     */
    public function incrementFailedAttempts(): void
    {
        $window = (int) config('synapps.auth.security.block_duration_minutes', 30);

        if ($this->failed_login_attempts > 0
            && ($this->last_failed_login_at === null || $this->last_failed_login_at->lt(now()->subMinutes($window)))) {
            $this->update(['failed_login_attempts' => 0]);
        }

        $this->increment('failed_login_attempts', 1, ['last_failed_login_at' => now()]);
    }

    /**
     * Reset failed login attempts.
     */
    public function resetFailedAttempts(): void
    {
        $this->update([
            'failed_login_attempts' => 0,
            'last_failed_login_at' => null,
        ]);
    }

    /**
     * Set the user's password.
     */
    public function setPasswordAttribute(string $value): void
    {
        $this->attributes['password'] = Hash::needsRehash($value) ? Hash::make($value) : $value;
    }

    /**
     * Set the username attribute (stored as lowercase).
     */
    public function setUsernameAttribute(?string $value): void
    {
        $this->attributes['username'] = $value ? strtolower($value) : null;
    }

    /**
     * Scope a query to find user by username (case-insensitive).
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeByUsername(Builder $query, string $username): Builder
    {
        return $query->whereRaw('LOWER(username) = ?', [strtolower($username)]);
    }

    /**
     * Send the email verification notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmail);
    }

    /**
     * Get the email address for password reset.
     */
    public function getEmailForPasswordReset(): string
    {
        return $this->email;
    }

    /**
     * Check if user is active.
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if user is inactive.
     */
    public function isInactive(): bool
    {
        return $this->status === self::STATUS_INACTIVE;
    }

    /**
     * Check if user is banned.
     */
    public function isBanned(): bool
    {
        return $this->status === self::STATUS_BANNED;
    }

    /**
     * Activate the user.
     */
    public function activate(?int $actorId = null): void
    {
        $this->update([
            'status' => self::STATUS_ACTIVE,
            'status_changed_at' => now(),
            'status_changed_by' => $actorId,
            'status_reason' => null,
        ]);
    }

    /**
     * Deactivate the user.
     */
    public function deactivate(?int $actorId = null, ?string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_INACTIVE,
            'status_changed_at' => now(),
            'status_changed_by' => $actorId,
            'status_reason' => $reason,
        ]);
    }

    /**
     * Ban the user.
     */
    public function ban(?int $actorId = null, ?string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_BANNED,
            'status_changed_at' => now(),
            'status_changed_by' => $actorId,
            'status_reason' => $reason,
        ]);
    }

    /**
     * Scope a query to only include active users.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include inactive users.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_INACTIVE);
    }

    /**
     * Scope a query to only include banned users.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeBanned(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_BANNED);
    }

    /**
     * Scope a query to only include API users.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeApiUsers(Builder $query): Builder
    {
        return $query->where('is_api_user', true);
    }

    /**
     * Scope a query to only include regular (non-API) users.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeRegularUsers(Builder $query): Builder
    {
        return $query->where('is_api_user', false);
    }

    /**
     * Check if user is an API user.
     */
    public function isApiUser(): bool
    {
        return $this->is_api_user;
    }

    /**
     * Scope a query to filter by status.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeByStatus(Builder $query, int $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Check if OTP has expired.
     */
    public function isOtpExpired(): bool
    {
        if (! $this->two_factor_verified_at) {
            return true;
        }

        return $this->two_factor_verified_at->isPast();
    }

    /**
     * Clear OTP code and expiry.
     */
    public function clearOtp(): void
    {
        $this->update([
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
        ]);
    }

    /**
     * Generate and send OTP code.
     */
    public function generateOtp(): string
    {
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpExpiry = config('synapps.auth.security.otp_expiry_minutes', 10);

        $this->update([
            'two_factor_secret' => Hash::make($otpCode),
            'two_factor_verified_at' => now()->addMinutes($otpExpiry),
        ]);

        $this->notify(new SendOtpCode($otpCode, $otpExpiry));

        return $otpCode;
    }

    /**
     * Get avatar URL (default or custom).
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            // If avatar starts with http/https, it's an external URL
            if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
                return $this->avatar;
            }

            // Otherwise, it's a local file
            return asset('storage/'.$this->avatar);
        }

        // Generate default avatar using UI Avatars
        return $this->generateDefaultAvatar();
    }

    /**
     * Generate default avatar URL based on user's name.
     */
    public function generateDefaultAvatar(): string
    {
        $name = urlencode($this->name ?? $this->username ?? 'User');
        $background = 'f0f0f0'; // Light gray background
        $color = '333333'; // Dark gray text
        $size = 200;

        return "https://ui-avatars.com/api/?name={$name}&background={$background}&color={$color}&size={$size}&bold=true";
    }

    /**
     * Get user initials for avatar.
     */
    public function getInitialsAttribute(): string
    {
        $name = $this->name ?? $this->username ?? 'U';
        $words = explode(' ', $name);

        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1).substr($words[1], 0, 1));
        }

        return strtoupper(substr($name, 0, 2));
    }

    /**
     * Get the API tokens for the user.
     *
     * @return HasMany<ApiToken, $this>
     */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class, 'tokenable_id')
            ->where('tokenable_type', self::class);
    }

    /**
     * Get the API 2FA sessions for the user.
     *
     * @return HasMany<Api2faSession, $this>
     */
    public function api2faSessions(): HasMany
    {
        return $this->hasMany(Api2faSession::class);
    }

    /**
     * Get the API devices for the user.
     *
     * @return HasMany<ApiDevice, $this>
     */
    public function apiDevices(): HasMany
    {
        return $this->hasMany(ApiDevice::class);
    }

    /**
     * Revoke all API tokens for the user.
     */
    public function revokeAllApiTokens(): void
    {
        $this->apiTokens()->delete();
    }

    /**
     * Revoke API tokens by device ID.
     */
    public function revokeApiTokensByDevice(string $deviceId): void
    {
        $this->apiTokens()->where('device_id', $deviceId)->delete();
    }

    /**
     * Check if TOTP is enabled for this user.
     */
    public function hasTotpEnabled(): bool
    {
        return $this->totp_enabled && ! empty($this->totp_secret);
    }

    /**
     * Check if email OTP is enabled for this user.
     */
    public function hasEmailOtpEnabled(): bool
    {
        return $this->two_factor_enabled;
    }

    /**
     * Check if ANY 2FA method is enabled.
     */
    public function has2FAEnabled(): bool
    {
        return $this->hasTotpEnabled() || $this->hasEmailOtpEnabled();
    }

    /**
     * Get the active 2FA method for this user.
     *
     * @return string 'totp', 'email', or 'none'
     */
    public function get2FAMethod(): string
    {
        if ($this->hasTotpEnabled()) {
            return 'totp';
        }

        if ($this->hasEmailOtpEnabled()) {
            return 'email';
        }

        return 'none';
    }

    /**
     * Get the number of available (unused) backup codes.
     */
    public function getAvailableBackupCodesCount(): int
    {
        if (! $this->totp_backup_codes) {
            return 0;
        }

        $usedCodes = $this->totp_backup_codes_used ?? [];

        return count($this->totp_backup_codes) - count($usedCodes);
    }

    /**
     * Disable TOTP and clear all related data.
     */
    public function disableTotp(): void
    {
        $this->update([
            'totp_secret' => null,
            'totp_enabled' => false,
            'totp_activated_at' => null,
            'totp_backup_codes' => null,
            'totp_backup_codes_used' => null,
        ]);
    }

    /**
     * Days a password stays valid for this user, or null when it never expires.
     * Per-user expiry wins (its own days, else the global days); otherwise the
     * global setting applies.
     */
    public function passwordExpiryDays(): ?int
    {
        $globalDays = (int) config('synapps.auth.password.expiry.days', 90);

        if ($this->password_expiry_enabled) {
            return $this->password_expiry_days ?? $globalDays;
        }

        return config('synapps.auth.password.expiry.enabled', false) ? $globalDays : null;
    }

    public function passwordExpired(): bool
    {
        $days = $this->passwordExpiryDays();

        return $days !== null
            && $this->password_changed_at !== null
            && $this->password_changed_at->copy()->addDays($days)->isPast();
    }

    /**
     * Whether the user must set a new password before continuing: an admin
     * flagged a temporary password, or the password expired.
     */
    public function mustChangePassword(): bool
    {
        return $this->password_change_required || $this->passwordExpired();
    }

    /**
     * Stamp password_changed_at on password changes; anonymize username/email
     * on soft delete (freeing them for reuse), and reverse that anonymization
     * when the user is restored.
     */
    protected static function booted(): void
    {
        // Start the expiry clock whenever the password is set or changed, whatever the code path
        static::saving(function (User $user) {
            if ($user->isDirty('password')) {
                $user->password_changed_at = now();
            }
        });

        static::deleting(function (User $user) {
            if ($user->isForceDeleting()) {
                return;
            }

            $token = Str::lower(Str::random(8));

            $user->forceFill([
                'username' => $user->username ? "{$user->username}_deleted_{$token}" : null,
                'email' => "deleted_{$token}_{$user->email}",
            ])->saveQuietly();
        });

        static::restoring(function (User $user) {
            $user->forceFill([
                'username' => $user->username ? preg_replace('/_deleted_[a-z0-9]{8}$/', '', $user->username) : null,
                'email' => preg_replace('/^deleted_[a-z0-9]{8}_/', '', $user->email),
            ])->saveQuietly();
        });
    }
}
