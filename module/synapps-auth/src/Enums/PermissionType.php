<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Enums;

enum PermissionType: string
{
    case Allow = 'allow';
    case Deny = 'deny';
}
