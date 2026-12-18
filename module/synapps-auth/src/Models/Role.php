<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use VmEngine\Synapse\Traits\WithDeleteToken;
use VmEngine\SynAuth\Database\Factories\RoleFactory;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $level
 * @property int|null $based_on_id
 * @property string|null $description
 * @property bool $can_access_frontend
 * @property bool $can_access_backend
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read self|null $basedOn
 * @property-read Collection<int, RolePermission> $rolePermissions
 *
 * @mixin Builder<Role>
 */
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    use TenantAware;
    use WithDeleteToken;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): RoleFactory
    {
        return RoleFactory::new();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'level',
        'based_on_id',
        'description',
        'can_access_frontend',
        'can_access_backend',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'based_on_id' => 'integer',
            'can_access_frontend' => 'boolean',
            'can_access_backend' => 'boolean',
        ];
    }

    /**
     * Get the users that belong to the role.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user')
            ->withTimestamps();
    }

    /**
     * Get the role permissions for this role.
     *
     * @return HasMany<RolePermission, $this>
     */
    public function rolePermissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    /**
     * Alias for rolePermissions() for convenience.
     *
     * @return HasMany<RolePermission, $this>
     */
    public function permissions(): HasMany
    {
        return $this->rolePermissions();
    }

    /**
     * Get the role this role is based on.
     *
     * @return BelongsTo<Role, $this>
     */
    public function basedOn(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'based_on_id');
    }

    /**
     * Get the roles based on this role.
     *
     * @return HasMany<Role, $this>
     */
    public function derivedRoles(): HasMany
    {
        return $this->hasMany(Role::class, 'based_on_id');
    }

    /**
     * Check if this role is higher level than another role.
     * Lower level numbers mean higher privilege (dev = 0 is highest).
     */
    public function isHigherThan(Role|string $role): bool
    {
        if (is_string($role)) {
            $role = Role::where('slug', $role)->first();
        }

        return $this->level < $role->level;
    }

    /**
     * Check if this role is the dev role.
     */
    public function isDev(): bool
    {
        return $this->slug === 'dev' && $this->level === 0;
    }

    /**
     * Check if this role can access the frontend.
     * Dev role (level 0) always has access regardless of stored value.
     */
    public function canAccessFrontend(): bool
    {
        if ($this->isDev()) {
            return true;
        }

        return (bool) $this->can_access_frontend;
    }

    /**
     * Check if this role can access the backend admin area.
     * Dev role (level 0) always has access regardless of stored value.
     */
    public function canAccessBackend(): bool
    {
        if ($this->isDev()) {
            return true;
        }

        return (bool) $this->can_access_backend;
    }

    /**
     * Check if this role has permission for a specific action.
     */
    public function hasPermission(
        string $module,
        string $feature,
        string $action,
        ?string $subFeature = null
    ): bool {
        // Check current role's permissions
        $hasPermission = RolePermission::checkPermission(
            $this->id,
            $module,
            $feature,
            $action,
            $subFeature
        );

        // If found, return true
        if ($hasPermission) {
            return true;
        }

        // If this role is based on another, check inherited permissions
        if ($this->based_on_id && $this->basedOn) {
            return $this->basedOn->hasPermission($module, $feature, $action, $subFeature);
        }

        return false;
    }

    /**
     * Get all permissions including inherited from based_on role.
     *
     * @return Collection<int, RolePermission>
     */
    public function getAllPermissions(): Collection
    {
        $permissions = $this->rolePermissions;

        // If this role is based on another, include those permissions
        if ($this->based_on_id && $this->basedOn) {
            $inheritedPermissions = $this->basedOn->getAllPermissions();
            $permissions = $permissions->merge($inheritedPermissions)
                ->unique(function ($permission) {
                    return $permission->module_slug.'.'.$permission->feature_slug
                        .($permission->sub_feature_slug
                            ? '.'.$permission->sub_feature_slug : '');
                });
        }

        return $permissions;
    }
}
