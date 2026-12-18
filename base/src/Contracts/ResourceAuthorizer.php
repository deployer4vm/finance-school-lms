<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Contracts;

use Illuminate\Database\Eloquent\Model;
use VmEngine\Synapse\Resources\Resource;

/**
 * Decides whether the current user may run a resource action. An auth package (synapps-auth)
 * binds an implementation backed by its permission check; the package default fails closed.
 */
interface ResourceAuthorizer
{
    /** @param  'view'|'create'|'update'|'delete'  $action */
    public function allows(Resource $resource, string $action, ?Model $record = null): bool;
}
