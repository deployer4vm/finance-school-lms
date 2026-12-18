<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Resources;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use VmEngine\Synapse\Contracts\ResourceAuthorizer;
use VmEngine\Synapse\Resources\Resource;

/**
 * Synapse resource permissions through synapps-auth: the same check as @canAccess ($user->can(),
 * never the Gate). The record is passed as the subject so ABAC conditions on a permission apply.
 */
final class CanAccessResourceAuthorizer implements ResourceAuthorizer
{
    public function allows(Resource $resource, string $action, ?Model $record = null): bool
    {
        $permission = $resource->permission($action);

        if ($permission === null) {
            return true;
        }

        $user = auth()->user();

        return $user instanceof Authorizable && $user->can($permission, $record);
    }
}
