<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use Illuminate\Database\Eloquent\Model;
use VmEngine\Synapse\Contracts\ResourceAuthorizer;

/** Default: a resource that declares an acl is denied until an auth package binds a real authorizer. */
final class FailClosedResourceAuthorizer implements ResourceAuthorizer
{
    public function allows(Resource $resource, string $action, ?Model $record = null): bool
    {
        return $resource->acl() === null;
    }
}
