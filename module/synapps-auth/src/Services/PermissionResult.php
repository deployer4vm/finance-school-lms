<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

final class PermissionResult
{
    public function __construct(
        public readonly bool $allowed,
        public readonly string $reason,
        public readonly string $source,
        public readonly ?int $matchedId = null,
    ) {}
}
