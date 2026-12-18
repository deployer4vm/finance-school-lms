<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;

trait HasCreator
{
    protected static function bootHasCreator(): void
    {
        static::creating(function ($model) {
            if (Auth::check() && ! $model->created_by) {
                $model->created_by = Auth::id();
            }
        });
    }

    /**
     * Get the user who created this model.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        /** @var class-string<User> $userModel */
        $userModel = config('auth.providers.users.model');

        $relation = $this->belongsTo($userModel, 'created_by');

        // Users are soft-deleted; attribution must survive that. Guarded because
        // the configured user model isn't guaranteed to use SoftDeletes.
        return in_array(SoftDeletes::class, class_uses_recursive($userModel), true)
            ? $relation->withTrashed()
            : $relation;
    }
}
