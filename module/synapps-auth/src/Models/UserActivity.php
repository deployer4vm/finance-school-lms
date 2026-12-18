<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use VmEngine\SynAuth\Database\Factories\UserActivityFactory;
use VmEngine\SynAuth\Traits\TenantAware;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $impersonator_id
 * @property string $action
 * @property string|null $module
 * @property string|null $feature
 * @property string|null $description
 * @property array<string, mixed>|null $metadata
 * @property string|null $ip_address
 * @property string|null $country_code
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class UserActivity extends Model
{
    /** @use HasFactory<UserActivityFactory> */
    use HasFactory;

    use TenantAware;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): UserActivityFactory
    {
        return UserActivityFactory::new();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'impersonator_id',
        'action',
        'module',
        'feature',
        'description',
        'metadata',
        'ip_address',
        'country_code',
        'user_agent',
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
            'impersonator_id' => 'integer',
            'metadata' => 'encrypted:array',
        ];
    }

    /**
     * Snapshot a model (plus any belongsTo/hasOne relations named in $relations)
     * into a plain array suitable for the metadata before/after fields.
     *
     * Deliberately limited to single-record relations — a hasMany/belongsToMany
     * here would let a caller accidentally dump an unbounded collection into
     * encrypted metadata.
     *
     * @param  list<string>  $relations
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException if a named relation isn't belongsTo/hasOne
     */
    public static function snapshot(Model $model, array $relations = []): array
    {
        foreach ($relations as $relation) {
            $related = $model->{$relation}();

            if (! $related instanceof BelongsTo && ! $related instanceof HasOne) {
                throw new \InvalidArgumentException(
                    'UserActivity::snapshot() only supports belongsTo/hasOne relations; '
                        ."\"{$relation}\" is ".get_class($related).'.'
                );
            }
        }

        return $model->loadMissing($relations)->toArray();
    }

    /**
     * Translated label for an activity action/feature key, falling back to the raw key.
     *
     * The keys themselves contain dots ("user.restored", "auth.users"), which
     * __('...labels.actions.user.restored') would traverse as nested segments and
     * never match — so the label map is read as an array instead.
     *
     * @param  'actions'|'features'  $group
     */
    public static function label(string $group, ?string $key): string
    {
        if ($key === null || $key === '') {
            return '';
        }

        $labels = __("synauth::activity.labels.{$group}");

        return is_array($labels) && is_string($labels[$key] ?? null) ? $labels[$key] : $key;
    }

    /**
     * Get the user for this activity.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the dev user who performed this activity while impersonating, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_id');
    }

    /**
     * Scope query to specific user.
     *
     * @param  Builder<UserActivity>  $query
     */
    #[Scope]
    public function forUser(Builder $query, int $userId): void
    {
        $query->where('user_id', $userId);
    }

    /**
     * Scope query to specific module.
     *
     * @param  Builder<UserActivity>  $query
     */
    #[Scope]
    public function forModule(Builder $query, string $module): void
    {
        $query->where('module', $module);
    }

    /**
     * Scope query to specific feature.
     *
     * @param  Builder<UserActivity>  $query
     */
    #[Scope]
    public function forFeature(Builder $query, string $feature): void
    {
        $query->where('feature', $feature);
    }

    /**
     * Scope query to specific action.
     *
     * @param  Builder<UserActivity>  $query
     */
    #[Scope]
    public function forAction(Builder $query, string $action): void
    {
        $query->where('action', $action);
    }

    /**
     * Scope query to recent activities.
     *
     * @param  Builder<UserActivity>  $query
     */
    #[Scope]
    public function recent(Builder $query, int $limit = 10): void
    {
        $query->latest()->limit($limit);
    }
}
