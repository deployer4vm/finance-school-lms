<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;

trait HasUpdater
{
    protected static function bootHasUpdater(): void
    {
        static::updating(function ($model) {
            if (Auth::check() && ! $model->updated_by) {
                $model->updated_by = Auth::id();
            }
        });
    }

    /**
     * Get the user who last updated this model.
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        /** @var class-string<User> $userModel */
        $userModel = config('auth.providers.users.model');

        $relation = $this->belongsTo($userModel, 'updated_by');

        // Users are soft-deleted; attribution must survive that. Guarded because
        // the configured user model isn't guaranteed to use SoftDeletes.
        return in_array(SoftDeletes::class, class_uses_recursive($userModel), true)
            ? $relation->withTrashed()
            : $relation;
    }
}
