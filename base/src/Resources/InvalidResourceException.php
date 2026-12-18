<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use InvalidArgumentException;

final class InvalidResourceException extends InvalidArgumentException
{
    public static function for(string $resourceClass, string $problem): self
    {
        return new self("Invalid resource {$resourceClass}: {$problem}");
    }
}
