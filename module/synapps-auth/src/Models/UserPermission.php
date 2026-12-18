<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use VmEngine\SynAuth\Database\Factories\UserPermissionFactory;
use VmEngine\SynAuth\Enums\PermissionType;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * @property int $id
 * @property int $user_id
 * @property PermissionType $type
 * @property string $module_slug
 * @property string $feature_slug
 * @property string|null $sub_feature_slug
 * @property Carbon|null $expires_at
 * @property array<string, mixed>|null $condition
 * @property bool $can_create
 * @property bool $can_read
 * @property bool $can_update
 * @property bool $can_delete
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 *
 * @mixin Builder<UserPermission>
 */
#[UseFactory(UserPermissionFactory::class)]
class UserPermission extends Model
{
    /** @use HasFactory<UserPermissionFactory> */
    use HasFactory;

    use TenantAware;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user_permissions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'type',
        'module_slug',
        'feature_slug',
        'sub_feature_slug',
        'expires_at',
        'condition',
        'can_create',
        'can_read',
        'can_update',
        'can_delete',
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
            'type' => PermissionType::class,
            'expires_at' => 'datetime',
            'condition' => 'array',
            'can_create' => 'boolean',
            'can_read' => 'boolean',
            'can_update' => 'boolean',
            'can_delete' => 'boolean',
        ];
    }

    /**
     * Get the user that owns this permission.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the full permission slug.
     */
    public function getFullSlug(): string
    {
        $slug = $this->module_slug.'.'.$this->feature_slug;

        if ($this->sub_feature_slug) {
            $slug .= '.'.$this->sub_feature_slug;
        }

        return $slug;
    }

    /**
     * Whether this permission row has expired and should no longer be considered.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Scope query to a specific user.
     *
     * @param  Builder<UserPermission>  $query
     */
    #[Scope]
    public function forUser(Builder $query, int $userId): void
    {
        $query->where('user_id', $userId);
    }
}
