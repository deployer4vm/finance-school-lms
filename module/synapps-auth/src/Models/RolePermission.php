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
use VmEngine\SynAuth\Database\Factories\RolePermissionFactory;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * @property int $id
 * @property int $role_id
 * @property string $module_slug
 * @property string $feature_slug
 * @property string|null $sub_feature_slug
 * @property array<string, mixed>|null $condition
 * @property bool $can_create
 * @property bool $can_read
 * @property bool $can_update
 * @property bool $can_delete
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<RolePermission>
 */
#[UseFactory(RolePermissionFactory::class)]
class RolePermission extends Model
{
    /** @use HasFactory<RolePermissionFactory> */
    use HasFactory;

    use TenantAware;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'role_permissions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'role_id',
        'module_slug',
        'feature_slug',
        'sub_feature_slug',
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
            'role_id' => 'integer',
            'condition' => 'array',
            'can_create' => 'boolean',
            'can_read' => 'boolean',
            'can_update' => 'boolean',
            'can_delete' => 'boolean',
        ];
    }

    /**
     * Get the role that owns this permission.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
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
     * Get available actions for this permission.
     *
     * @return list<string>
     */
    public function getAvailableActions(): array
    {
        $actions = [];

        if ($this->can_create) {
            $actions[] = 'create';
        }

        if ($this->can_read) {
            $actions[] = 'read';
        }

        if ($this->can_update) {
            $actions[] = 'update';
        }

        if ($this->can_delete) {
            $actions[] = 'delete';
        }

        return $actions;
    }

    /**
     * Check if permission allows a specific action.
     */
    public function allows(string $action): bool
    {
        return match ($action) {
            'create' => $this->can_create,
            'read' => $this->can_read,
            'update' => $this->can_update,
            'delete' => $this->can_delete,
            default => false,
        };
    }

    /**
     * Scope query to specific role.
     *
     * @param  Builder<RolePermission>  $query
     */
    #[Scope]
    public function forRole(Builder $query, int $roleId): void
    {
        $query->where('role_id', $roleId);
    }

    /**
     * Scope query to module.
     *
     * @param  Builder<RolePermission>  $query
     */
    #[Scope]
    public function forModule(Builder $query, string $module): void
    {
        $query->where('module_slug', $module);
    }

    /**
     * Scope query to feature.
     *
     * @param  Builder<RolePermission>  $query
     */
    #[Scope]
    public function forFeature(Builder $query, string $feature): void
    {
        $query->where('feature_slug', $feature);
    }

    /**
     * Scope query to specific action.
     *
     * @param  Builder<RolePermission>  $query
     */
    #[Scope]
    public function withAction(Builder $query, string $action): void
    {
        $query->where('can_'.$action, true);
    }

    /**
     * Check if role has permission for specific module, feature, and action.
     */
    public static function checkPermission(
        int $roleId,
        string $module,
        string $feature,
        string $action,
        ?string $subFeature = null
    ): bool {
        return static::where('role_id', $roleId)
            ->where('module_slug', $module)
            ->where('feature_slug', $feature)
            ->where('sub_feature_slug', $subFeature)
            ->where('can_'.$action, true)
            ->exists();
    }
}
